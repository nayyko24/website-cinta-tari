# 💗 Andre & Tari — Arsip Cinta

PHP native + MySQL + Tailwind CSS v4. CSS sudah dikompilasi, jadi hosting tidak perlu Node.js.

## Kebutuhan
PHP 8.1+ (ekstensi pdo_mysql, curl, fileinfo, mbstring) dan MySQL 5.7+ / MariaDB 10.4+.

## Pasang di komputer (XAMPP / Laragon)
1. Salin folder `andre-tari` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Buat database `andre_tari` di phpMyAdmin.
3. Sesuaikan `config.php` (XAMPP default: user `root`, password kosong).
4. Buka `http://localhost/andre-tari/` lalu buat dua akun. Tabel dibuat otomatis.

## Pasang online (cPanel / hosting)
1. Unggah semua file (termasuk `.htaccess` dan `.user.ini` yang tersembunyi).
2. Buat database + user MySQL, isi di `config.php`.
3. Folder `storage` harus bisa ditulis (permission 755 atau 775).
4. Aktifkan HTTPS (SSL gratis) — wajib agar password dan foto kalian aman.
5. **Segera** buka website dan buat dua akun. Setelah itu pemasangan terkunci.

Di server Nginx, `.htaccess` tidak berlaku. Blokir sendiri:

    location ~ ^/(storage|includes)/ { deny all; }
    location ~ ^/(database\.sql|README\.md|package\.json|\.user\.ini)$ { deny all; }

## Mengaktifkan AI "Lumi"
1. Buat API key di https://aistudio.google.com
2. Tempel ke `'api_key'` di `config.php`.

Bisa diganti penyedia lain yang kompatibel format OpenAI lewat `base_url` dan `model`.
Jika muncul "nama model tidak ditemukan", ganti `model` dengan nama terbaru dari dokumentasi penyedia.
Isi curhat tidak terlihat oleh pasangan di website, tetapi dikirim ke penyedia AI untuk dijawab
dan tersimpan di database (pemilik hosting bisa membacanya). Kuota gratis punya batas dan
penyedia bisa memakai data kuota gratis untuk pengembangan produknya, jadi jangan tulis data sensitif.

## Catatan
- Foto/video disimpan di `storage/`. **Backup** folder itu dan database secara berkala.
- Format: JPG, PNG, WEBP, GIF, MP4, WEBM, MOV. Foto HEIC iPhone ubah dulu ke JPG.
- Video MOV/HEVC tertentu tidak bisa diputar di semua browser; MP4 (H.264) paling aman.
- Lupa password? Buat hash: `php -r "echo password_hash('passwordbaru', PASSWORD_DEFAULT);"`
  lalu tempel ke kolom `password_hash` di tabel `users`.
- Uji lokal tanpa Apache: `php -S localhost:8000 router.php`
- Ubah tampilan: `npm install && npm run build`

Ikon: Lucide (lisensi ISC).
