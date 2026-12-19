# Cara Instal Kas Mendem

## Instal Terminal — Satu Perintah (paling mudah)

Di terminal Debian/Ubuntu/STB (termasuk terminal CasaOS), jalankan satu perintah ini:

```bash
curl -fsSL https://raw.githubusercontent.com/cyber0404/kas-mendem/main/install.sh | sudo bash
```

Selesai. Skrip otomatis memasang Apache, PHP, dan MariaDB, mengambil kode ke `/var/www/html/kas-mendem`, membuat database `kas_mendem` beserta `config.php` (password database dibuat acak), membuat folder `uploads/slideshow` dan `uploads/sponsor`, lalu menampilkan alamatnya, contoh `http://192.168.1.10/kas-mendem/`.

Setelah terbuka: login sebagai `kadus`, segera ganti password, lalu lengkapi menu Pengaturan. Menjalankan perintah yang sama lagi aman untuk pembaruan: kode diperbarui, `config.php` dan database lama tidak diubah.

## Instal CasaOS

Di Debian/Ubuntu/STB:

```bash
curl -fsSL https://get.casaos.io | sudo bash
```

Buka `http://IP-STB`, buat akun CasaOS. Terminal CasaOS: ikon monitor, port 22, user `root`. Setelah masuk terminal, jalankan perintah satu baris di atas.

## Instal Manual / Docker

Syarat: PHP 8.2, MariaDB, Apache/Nginx, PDO MySQL, GD, mbstring, curl. Clone repo, buat database dan user, salin `config.example.php` menjadi `config.php`, isi database. Import schema bila ada, buat `uploads/slideshow` dan `uploads/sponsor` izin tulis. Aktifkan HTTPS, login `kadus`, ganti password, isi Pengaturan.

Backup database dan folder `uploads` berkala. Jangan commit `config.php`, data warga, token, atau password.

### Catatan Dockerfile (Docker / CasaOS)

Jangan memakai image polos `php:8.2-apache` untuk layanan web: image tersebut tidak berisi driver PDO MySQL, sehingga aplikasi berhenti dengan pesan `Koneksi database gagal: could not find driver`. Gunakan `Dockerfile` di repo ini (memasang `pdo_mysql` dan `mysqli` ke dalam image) agar driver tetap ada setiap container dibuat ulang:

```yaml
services:
  kas-warga-web:
    build: .
    image: kas-warga-web:php8.2-pdo-mysql
    volumes:
      - ./:/var/www/html
    # ports, environment, dan depends_on ke MariaDB sesuaikan dengan server masing-masing.
```

Lalu jalankan `docker compose up -d --build kas-warga-web` dan periksa `docker exec kas-warga-web php -m | grep -i pdo` harus menampilkan `pdo_mysql`. Jangan memasukkan `config.php`, password database, token, atau data warga ke image/repo; berkas tersebut sudah dikecualikan lewat `.gitignore` dan `.dockerignore`.

## Instal ulang terverifikasi 19 Desember 2026

1. Clone repo `cyber0404/kas-mendem` branch `main`.
2. Buat database MariaDB kosong dan user database khusus.
3. Import `skema.sql` (35 tabel, struktur saja, tanpa data warga) ke database kosong.
4. Salin `config.example.php` menjadi `config.php`, lalu isi `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` lewat environment atau ubah nilai default di `config.php`. Jangan commit `config.php`.
5. Docker/CasaOS: build image dari `Dockerfile` repo (PHP 8.2 Apache + `pdo_mysql` + `mysqli`), mount folder aplikasi ke `/var/www/html`, hubungkan ke jaringan MariaDB, dan pastikan `uploads/` dapat ditulis web server.
6. Buka halaman utama dan `login.php`; login akun awal `kadus`, segera ganti password, lalu lengkapi Pengaturan.
7. Pulihkan data produksi hanya dari backup terverifikasi: dump database + arsip file yang memuat `config.php` dan `uploads/`. Jangan restore ke produksi sebelum uji di database sementara.
