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
