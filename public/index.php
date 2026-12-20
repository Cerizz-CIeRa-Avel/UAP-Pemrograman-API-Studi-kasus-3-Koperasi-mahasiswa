<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (!preg_match('#/api(/.*)?$#', $path, $m)) {      // selain /api => tampilkan halaman web
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/app.html');
    exit;
}

require __DIR__ . '/../src/core.php';
require __DIR__ . '/../src/barang.php';
require __DIR__ . '/../src/transaksi.php';
require __DIR__ . '/../src/ai.php';

$route = rtrim($m[1] ?? '/', '/');
if ($route === '') $route = '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// [metode, pola, fungsi, perlu login]
$routes = [
    ['POST',   '#^/login$#',                  'h_login',            false],
    ['POST',   '#^/logout$#',                 'h_logout',           true],
    ['GET',    '#^/me$#',                     'h_me',               true],
    ['GET',    '#^/barang$#',                 'h_barang_list',      true],
    ['POST',   '#^/barang$#',                 'h_barang_buat',      true],
    ['GET',    '#^/barang/hampir-habis$#',    'h_barang_hampir',    true],
    ['GET',    '#^/barang/(\d+)$#',           'h_barang_detail',    true],
    ['PUT',    '#^/barang/(\d+)$#',           'h_barang_ubah',      true],
    ['GET',    '#^/barang/(\d+)/riwayat$#',   'h_barang_riwayat',   true],
    ['POST',   '#^/transaksi$#',              'h_transaksi_buat',   true],
    ['GET',    '#^/transaksi$#',              'h_transaksi_list',   true],
    ['GET',    '#^/transaksi/(\d+)$#',        'h_transaksi_detail', true],
    ['POST',   '#^/transaksi/(\d+)/batal$#',  'h_transaksi_batal',  true],
    ['DELETE', '#^/transaksi/(\d+)$#',        'h_transaksi_hapus',  true],
    ['POST',   '#^/ai/saran$#',               'h_ai_saran',         true],
];

try {
    $allowed = [];
    foreach ($routes as [$rm, $re, $fn, $login]) {
        if (!preg_match($re, $route, $mm)) continue;
        if ($rm !== $method) { $allowed[] = $rm; continue; }
        $user = $login ? auth() : null;
        $fn($user, ...array_map('intval', array_slice($mm, 1)));
        exit;
    }
    if ($allowed) {
        header('Allow: ' . implode(', ', array_unique($allowed)));
        throw new ApiError(405, 'Metode HTTP tidak diizinkan untuk endpoint ini.', 'METODE_TIDAK_DIIZINKAN');
    }
    throw new ApiError(404, 'Endpoint tidak ditemukan.', 'ENDPOINT_TIDAK_ADA');
} catch (ApiError $e) {
    respond(['sukses' => false, 'kode' => $e->kode, 'pesan' => $e->getMessage()] + $e->extra, $e->status);
} catch (PDOException $e) {
    error_log('DB: ' . $e->getMessage());
    respond(['sukses' => false, 'kode' => 'DB_ERROR', 'pesan' => 'Basis data bermasalah. Pastikan MySQL menyala dan database.sql sudah diimpor.'], 500);
} catch (Throwable $e) {
    error_log('ERR: ' . $e->getMessage());
    respond(['sukses' => false, 'kode' => 'SERVER_ERROR', 'pesan' => 'Terjadi kesalahan di server.'], 500);
}
