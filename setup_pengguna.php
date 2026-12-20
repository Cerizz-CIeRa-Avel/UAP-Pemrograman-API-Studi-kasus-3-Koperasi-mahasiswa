<?php
// Jalankan sekali setelah database.sql:  php setup_pengguna.php
// Ganti kata sandi bawaan ini sebelum dipakai sungguhan.
require __DIR__ . '/src/core.php';
$akun = [
    ['pengurus1', 'pengurus123', 'Pengurus Koperasi', 'pengurus'],
    ['penjaga1',  'penjaga123',  'Penjaga Koperasi',  'penjaga'],
];
$st = db()->prepare('INSERT INTO pengguna(username,password_hash,nama,peran) VALUES(?,?,?,?)
    ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), nama=VALUES(nama), peran=VALUES(peran)');
foreach ($akun as [$u, $p, $n, $r]) {
    $st->execute([$u, password_hash($p, PASSWORD_DEFAULT), $n, $r]);
    echo "Akun $u siap dipakai (kata sandi: $p)\n";
}
