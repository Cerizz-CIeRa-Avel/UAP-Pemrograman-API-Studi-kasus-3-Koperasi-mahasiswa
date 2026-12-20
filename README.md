# Koperasi Mahasiswa (PHP + MySQL)

## Menjalankan
1. Nyalakan MySQL, lalu impor skema: `mysql -u root < database.sql`
2. (Jika perlu) sesuaikan DB di `config.php` atau lewat environment variable `DB_HOST/DB_NAME/DB_USER/DB_PASS`.
3. Buat akun: `php setup_pengguna.php` (pengurus1 / pengurus123, penjaga1 / penjaga123).
4. Isi AI: salin `config.local.example.php` menjadi `config.local.php`, isi `key` dan `model`.
   Alternatif: `OMNI_API_KEY` dan `OMNI_MODEL` sebagai environment variable.
5. Jalankan: `php -S localhost:8000 -t public public/index.php`, lalu buka http://localhost:8000
   (Apache/XAMPP: arahkan DocumentRoot ke folder `public`; `.htaccess` sudah disiapkan.)

Saat mengumpulkan, hapus `config.local.php`. API key hanya dibaca di sisi server (`src/ai.php`), tidak pernah dikirim ke browser.

## Pengujian
Impor `Koperasi_API.postman_collection.json` ke Postman, jalankan "Login pengurus" lebih dulu (token tersimpan otomatis).


## Menjalankan dengan Laragon

Cara ini tidak memakai `php -S`, karena Apache dan MySQL bawaan Laragon yang menjalankan aplikasi.

1. Taruh folder proyek di `C:\laragon\www\koperasi`.
2. Buka Laragon, klik **Start All** (pastikan webservernya Apache, karena `.htaccess` tidak dibaca Nginx).
3. Klik **Terminal** di Laragon, lalu jalankan:
   ```
   cd C:\laragon\www\koperasi
   mysql -u root < database.sql
   php setup_pengguna.php
   ```
   Pengaturan database bawaan `config.php` (host `127.0.0.1`, user `root`, password kosong) sudah sama dengan Laragon.
4. Salin `config.local.example.php` menjadi `config.local.php`, lalu isi `key` dan `model` AI.
5. Buka http://koperasi.test (alamat otomatis dari nama folder). Jika tidak terbuka, pakai http://localhost/koperasi/ (garis miring di akhir wajib ada).
6. Login dengan `pengurus1` / `pengurus123`.

File `.htaccess` di folder utama mengarahkan semua permintaan ke folder `public`, sehingga `config.php`, `src/`, dan `database.sql` tidak bisa dibuka dari browser.

Untuk Postman, ubah variabel `base_url` pada koleksi menjadi `http://koperasi.test`.

Jika ada masalah:
- **404 pada `/api/...`**: `mod_rewrite` belum aktif atau webserver bukan Apache.
- **"Basis data bermasalah"**: MySQL belum menyala atau `database.sql` belum diimpor.
- **Login selalu gagal**: `php setup_pengguna.php` belum dijalankan.
- **AI membalas 503**: `config.local.php` belum diisi `key` dan `model`, atau AI sedang tidak bisa dihubungi. Penjualan manual tetap bisa dipakai.

Untuk mematikan server, klik **Stop All** di Laragon. Data tetap tersimpan di MySQL.
