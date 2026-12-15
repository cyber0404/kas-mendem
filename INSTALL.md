# Cara Instal Ulang Kas Mendem

Syarat: PHP 8.2, MariaDB/MySQL, Apache/Nginx, ekstensi PDO MySQL, GD, mbstring, curl.

1. Clone/download repo.
2. Buat database dan user database.
3. Salin config.example.php menjadi config.php, isi host, nama database, user, password.
4. Import schema.sql bila tersedia, atau jalankan aplikasi sekali agar tabel dibuat otomatis.
5. Buat folder uploads/slideshow dan uploads/sponsor, beri izin tulis web server.
6. Aktifkan HTTPS.
7. Login admin kadus, ganti password, isi Pengaturan, kontak, QRIS, sponsor.
8. Backup database dan uploads berkala.

Troubleshooting: cek config.php, izin uploads, ekstensi PHP, log Apache/PHP, versi PHP.

Keamanan: jangan commit config.php, data warga, token, password, backup database ke repo publik.
