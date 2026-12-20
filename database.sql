CREATE DATABASE IF NOT EXISTS koperasi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE koperasi;

CREATE TABLE IF NOT EXISTS pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  peran ENUM('pengurus','penjaga') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS token (
  token_hash CHAR(64) PRIMARY KEY,
  pengguna_id INT NOT NULL,
  kadaluarsa DATETIME NOT NULL,
  FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS barang (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE,
  kategori VARCHAR(50) NOT NULL,
  harga INT UNSIGNED NOT NULL,
  stok INT UNSIGNED NOT NULL DEFAULT 0,
  stok_minimum INT UNSIGNED NOT NULL DEFAULT 0,
  INDEX idx_kategori (kategori)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  kasir_id INT NOT NULL,
  total INT UNSIGNED NOT NULL,
  status ENUM('selesai','dibatalkan') NOT NULL DEFAULT 'selesai',
  dibatalkan_pada DATETIME NULL,
  dibatalkan_oleh INT NULL,
  alasan_batal VARCHAR(255) NULL,
  FOREIGN KEY (kasir_id) REFERENCES pengguna(id),
  FOREIGN KEY (dibatalkan_oleh) REFERENCES pengguna(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transaksi_item (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_id INT NOT NULL,
  barang_id INT NOT NULL,
  jumlah INT UNSIGNED NOT NULL,
  harga_satuan INT UNSIGNED NOT NULL,
  FOREIGN KEY (transaksi_id) REFERENCES transaksi(id),
  FOREIGN KEY (barang_id) REFERENCES barang(id),
  INDEX idx_barang (barang_id)
) ENGINE=InnoDB;

INSERT IGNORE INTO barang (nama, kategori, harga, stok, stok_minimum) VALUES
('Pulpen Hitam',            'alat tulis',             3000,  3,   5),
('Pensil 2B',               'alat tulis',             2500, 40,  10),
('Buku Tulis 38 Lembar',    'alat tulis',             4500, 25,  10),
('Kertas Folio (lembar)',   'alat tulis',              500, 70,  50),
('Penghapus',               'alat tulis',             2000, 30,   8),
('Roti Cokelat',            'makanan',                5000,  0,   6),
('Air Mineral 600 ml',      'makanan',                3500, 48,  12),
('Mie Gelas',               'makanan',                6000, 14,  10),
('Masker Medis',            'perlengkapan praktikum', 2000, 60,  20),
('Sarung Tangan Lateks',    'perlengkapan praktikum', 3000, 18,  10),
('Jangka',                  'perlengkapan praktikum',12000,  7,   3),
('Kalkulator Ilmiah',       'perlengkapan praktikum',95000,  4,   2);
