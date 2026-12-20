<?php
declare(strict_types=1);

function ambil_transaksi(int $id): array {
    $st = db()->prepare('SELECT t.*, k.nama AS kasir, d.nama AS dibatalkan_oleh_nama
                         FROM transaksi t JOIN pengguna k ON k.id = t.kasir_id
                         LEFT JOIN pengguna d ON d.id = t.dibatalkan_oleh WHERE t.id = ?');
    $st->execute([$id]);
    $t = $st->fetch();
    if (!$t) throw new ApiError(404, 'Transaksi tidak ditemukan.', 'TIDAK_DITEMUKAN');
    $it = db()->prepare('SELECT ti.barang_id, b.nama, b.kategori, ti.jumlah, ti.harga_satuan, ti.jumlah * ti.harga_satuan AS subtotal
                         FROM transaksi_item ti JOIN barang b ON b.id = ti.barang_id WHERE ti.transaksi_id = ? ORDER BY ti.id');
    $it->execute([$id]);
    $items = array_map(fn($r) => ['barang_id' => (int) $r['barang_id'], 'nama' => $r['nama'], 'kategori' => $r['kategori'],
        'jumlah' => (int) $r['jumlah'], 'harga_satuan' => (int) $r['harga_satuan'], 'subtotal' => (int) $r['subtotal']], $it->fetchAll());
    return ['id' => (int) $t['id'], 'waktu' => $t['waktu'], 'kasir' => $t['kasir'], 'total' => (int) $t['total'],
        'status' => $t['status'], 'dibatalkan_pada' => $t['dibatalkan_pada'], 'dibatalkan_oleh' => $t['dibatalkan_oleh_nama'],
        'alasan_batal' => $t['alasan_batal'], 'items' => $items];
}

function h_transaksi_buat(?array $u): void {
    $items = input()['items'] ?? null;
    if (!is_array($items) || count($items) === 0) {
        throw new ApiError(422, "Field 'items' wajib berupa daftar barang yang dijual.", 'VALIDASI');
    }
    if (count($items) > 50) throw new ApiError(422, 'Maksimal 50 baris barang per transaksi.', 'VALIDASI');
    $qty = [];
    foreach ($items as $i) {
        $id = is_array($i) ? to_int($i['barang_id'] ?? null) : null;
        $j = is_array($i) ? to_int($i['jumlah'] ?? null) : null;
        if ($id === null || $j === null || $j < 1) {
            throw new ApiError(422, "Setiap item wajib punya 'barang_id' dan 'jumlah' (bilangan bulat minimal 1).", 'VALIDASI');
        }
        $qty[$id] = ($qty[$id] ?? 0) + $j;
    }
    ksort($qty);
    $pdo = db();
    $pdo->beginTransaction();
    $tid = 0;
    try {
        $in = implode(',', array_fill(0, count($qty), '?'));
        $st = $pdo->prepare("SELECT id, nama, harga, stok FROM barang WHERE id IN ($in) ORDER BY id FOR UPDATE");
        $st->execute(array_keys($qty));
        $rows = [];
        foreach ($st->fetchAll() as $r) $rows[(int) $r['id']] = $r;
        $galat = []; $total = 0;
        foreach ($qty as $id => $j) {
            if (!isset($rows[$id])) { $galat[] = "Barang dengan id $id tidak ditemukan."; continue; }
            $r = $rows[$id]; $stok = (int) $r['stok'];
            if ($stok <= 0)      $galat[] = "{$r['nama']} habis dan tidak bisa dijual.";
            elseif ($j > $stok)  $galat[] = "Jumlah jual {$r['nama']} ($j) melebihi stok ($stok).";
            else                 $total += $j * (int) $r['harga'];
        }
        if ($galat) throw new ApiError(422, 'Transaksi ditolak: barang tidak valid atau stok tidak mencukupi.', 'TRANSAKSI_DITOLAK', ['detail' => $galat]);
        $pdo->prepare('INSERT INTO transaksi(kasir_id, total) VALUES(?, ?)')->execute([$u['id'], $total]);
        $tid = (int) $pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO transaksi_item(transaksi_id, barang_id, jumlah, harga_satuan) VALUES(?, ?, ?, ?)');
        $upd = $pdo->prepare('UPDATE barang SET stok = stok - ? WHERE id = ?');
        foreach ($qty as $id => $j) {
            $ins->execute([$tid, $id, $j, (int) $rows[$id]['harga']]);
            $upd->execute([$j, $id]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    respond(['sukses' => true, 'pesan' => 'Transaksi tersimpan dan stok berkurang otomatis.', 'data' => ambil_transaksi($tid)], 201);
}

function h_transaksi_list(?array $u): void {
    $w = ''; $p = [];
    if (qs('status') !== '') {
        if (!in_array(qs('status'), ['selesai', 'dibatalkan'], true)) throw new ApiError(422, "Query 'status' harus 'selesai' atau 'dibatalkan'.", 'VALIDASI');
        $w = 'WHERE t.status = ?'; $p[] = qs('status');
    }
    $limit = max(1, min(200, to_int(qs('limit')) ?? 50));
    $st = db()->prepare("SELECT t.id, t.waktu, t.total, t.status, t.dibatalkan_pada, t.alasan_batal, k.nama AS kasir
                         FROM transaksi t JOIN pengguna k ON k.id = t.kasir_id $w ORDER BY t.id DESC LIMIT $limit");
    $st->execute($p);
    $rows = array_map(fn($r) => ['id' => (int) $r['id'], 'waktu' => $r['waktu'], 'total' => (int) $r['total'], 'status' => $r['status'],
        'dibatalkan_pada' => $r['dibatalkan_pada'], 'alasan_batal' => $r['alasan_batal'], 'kasir' => $r['kasir']], $st->fetchAll());
    respond(['sukses' => true, 'jumlah' => count($rows), 'data' => $rows]);
}

function h_transaksi_detail(?array $u, int $id): void {
    respond(['sukses' => true, 'data' => ambil_transaksi($id)]);
}

function h_transaksi_batal(?array $u, int $id): void {
    $alasan = str_field(input(), 'alasan', 255, false);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id, status FROM transaksi WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $t = $st->fetch();
        if (!$t) throw new ApiError(404, 'Transaksi tidak ditemukan.', 'TIDAK_DITEMUKAN');
        if ($t['status'] === 'dibatalkan') throw new ApiError(409, 'Transaksi ini sudah dibatalkan sebelumnya.', 'SUDAH_DIBATALKAN');
        $st = $pdo->prepare('SELECT barang_id, jumlah FROM transaksi_item WHERE transaksi_id = ? ORDER BY barang_id');
        $st->execute([$id]);
        $upd = $pdo->prepare('UPDATE barang SET stok = stok + ? WHERE id = ?');
        foreach ($st->fetchAll() as $i) $upd->execute([(int) $i['jumlah'], (int) $i['barang_id']]);
        $pdo->prepare("UPDATE transaksi SET status = 'dibatalkan', dibatalkan_pada = NOW(), dibatalkan_oleh = ?, alasan_batal = ? WHERE id = ?")
            ->execute([$u['id'], $alasan, $id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    respond(['sukses' => true, 'pesan' => 'Transaksi dibatalkan, stok dikembalikan, catatan tetap tersimpan.', 'data' => ambil_transaksi($id)]);
}

function h_transaksi_hapus(?array $u, int $id): void {
    throw new ApiError(405, "Transaksi tidak dapat dihapus. Gunakan POST /api/transaksi/$id/batal.", 'TIDAK_BOLEH_HAPUS');
}
