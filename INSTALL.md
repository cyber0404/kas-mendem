# Cara Instal Ulang Kas Mendem

## Instal CasaOS
Di Debian/Ubuntu/STB: curl -fsSL https://get.casaos.io | sudo bash
Buka http://IP-STB, buat akun CasaOS.
Terminal CasaOS ikon monitor, port 22, user root.

## Instal Terminal / Docker
Syarat PHP 8.2, MariaDB, Apache/Nginx, PDO MySQL, GD, mbstring, curl.
Clone repo, buat database dan user, salin config.example.php menjadi config.php, isi database.
Import schema bila ada, buat uploads/slideshow dan uploads/sponsor izin tulis.
Aktifkan HTTPS, login kadus, ganti password, isi Pengaturan.
Backup database dan uploads berkala.
Jangan commit config.php, data warga, token, password.
