<?php
declare(strict_types=1);

function fmt_barang(array $r): array {
    $stok = (int) $r['stok'];
    $min = (int) $r['stok_minimum'];
    return [
        'id' => (int) $r['id'],
        'nama' => $r['nama'],
        'kategori' => $r['kategori'],
        'harga' => (int) $r['harga'],
        'stok' => $stok,
        'stok_minimum' => $min,
        'status' => $stok <= 0 ? 'habis' : ($stok <= $min ? 'hampir habis' : 'tersedia'),
        'bisa_dijual' => $stok > 0,
    ];
}

function ambil_barang(int $id): array {
    $st = db()->prepare('SELECT * FROM barang WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) throw new ApiError(404, 'Barang tidak ditemukan.', 'TIDAK_DITEMUKAN');
    return fmt_barang($r);
}

function h_barang_list(?array $u): void {
    $w = []; $p = [];
    if (qs('q') !== '')        { $w[] = 'nama LIKE ?';     $p[] = like(qs('q')); }
    if (qs('kategori') !== '') { $w[] = 'kategori LIKE ?'; $p[] = like(qs('kategori')); }
    $st = db()->prepare('SELECT * FROM barang' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY nama');
    $st->execute($p);
    $rows = array_map('fmt_barang', $st->fetchAll());
    respond(['sukses' => true, 'jumlah' => count($rows), 'data' => $rows]);
}

function h_barang_hampir(?array $u): void {
    $rows = array_map('fmt_barang', db()->query('SELECT * FROM barang WHERE stok <= stok_minimum ORDER BY stok, nama')->fetchAll());
    respond(['sukses' => true, 'jumlah' => count($rows), 'data' => $rows]);
}

function h_barang_detail(?array $u, int $id): void {
    respond(['sukses' => true, 'data' => ambil_barang($id)]);
}

function simpan_barang_atau_duplikat(callable $fn): void {
    try { $fn(); }
    catch (PDOException $e) {
        if ($e->getCode() === '23000') throw new ApiError(409, 'Barang dengan nama itu sudah ada.', 'NAMA_SUDAH_ADA');
        throw $e;
    }
}

function h_barang_buat(?array $u): void {
    $b = input();
    $nama = str_field($b, 'nama', 100);
    $kat = str_field($b, 'kategori', 50);
    $harga = int_field($b, 'harga', 1);
    $stok = int_field($b, 'stok', 0);
    $min = int_field($b, 'stok_minimum', 0);
    $id = 0;
    simpan_barang_atau_duplikat(function () use ($nama, $kat, $harga, $stok, $min, &$id) {
        db()->prepare('INSERT INTO barang(nama, kategori, harga, stok, stok_minimum) VALUES(?, ?, ?, ?, ?)')
            ->execute([$nama, $kat, $harga, $stok, $min]);
        $id = (int) db()->lastInsertId();
    });
    respond(['sukses' => true, 'pesan' => 'Barang ditambahkan.', 'data' => ambil_barang($id)], 201);
}

function h_barang_ubah(?array $u, int $id): void {
    $cur = ambil_barang($id);
    $b = input();
    if (!array_intersect(['nama', 'kategori', 'harga', 'stok', 'stok_minimum'], array_keys($b))) {
        throw new ApiError(422, 'Kirim minimal satu field: nama, kategori, harga, stok, stok_minimum.', 'VALIDASI');
    }
    $nama = array_key_exists('nama', $b) ? str_field($b, 'nama', 100) : $cur['nama'];
    $kat = array_key_exists('kategori', $b) ? str_field($b, 'kategori', 50) : $cur['kategori'];
    $harga = array_key_exists('harga', $b) ? int_field($b, 'harga', 1) : $cur['harga'];
    $stok = array_key_exists('stok', $b) ? int_field($b, 'stok', 0) : $cur['stok'];
    $min = array_key_exists('stok_minimum', $b) ? int_field($b, 'stok_minimum', 0) : $cur['stok_minimum'];
    simpan_barang_atau_duplikat(function () use ($id, $nama, $kat, $harga, $stok, $min) {
        db()->prepare('UPDATE barang SET nama = ?, kategori = ?, harga = ?, stok = ?, stok_minimum = ? WHERE id = ?')
            ->execute([$nama, $kat, $harga, $stok, $min, $id]);
    });
    respond(['sukses' => true, 'pesan' => 'Barang diperbarui.', 'data' => ambil_barang($id)]);
}

function h_barang_riwayat(?array $u, int $id): void {
    $barang = ambil_barang($id);
    $st = db()->prepare('SELECT t.id AS transaksi_id, t.waktu, ti.jumlah, ti.harga_satuan, t.status,
                                t.dibatalkan_pada, t.alasan_batal, k.nama AS kasir
                         FROM transaksi_item ti
                         JOIN transaksi t ON t.id = ti.transaksi_id
                         JOIN pengguna k ON k.id = t.kasir_id
                         WHERE ti.barang_id = ?
                         ORDER BY t.waktu DESC, ti.id DESC');
    $st->execute([$id]);
    $terjual = 0; $batal = 0; $data = [];
    foreach ($st->fetchAll() as $r) {
        $j = (int) $r['jumlah'];
        if ($r['status'] === 'dibatalkan') $batal += $j; else $terjual += $j;
        $data[] = ['transaksi_id' => (int) $r['transaksi_id'], 'waktu' => $r['waktu'], 'jumlah' => $j,
                   'harga_satuan' => (int) $r['harga_satuan'], 'status' => $r['status'],
                   'dibatalkan_pada' => $r['dibatalkan_pada'], 'alasan_batal' => $r['alasan_batal'], 'kasir' => $r['kasir']];
    }
    respond(['sukses' => true, 'barang' => $barang,
             'ringkasan' => ['total_terjual' => $terjual, 'total_dibatalkan' => $batal], 'data' => $data]);
}
