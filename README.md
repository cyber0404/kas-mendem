# Kas Mendem

Aplikasi Online Dusun Mendem untuk umum agar bermanfaat.

## Fitur
- Kas warga, iuran RT, verifikasi setoran, cetak Musdus
- Data KK/Penduduk, Bansos, Santunan Halal Bihalal
- Jadwal Salat, sponsor, Murotal Al-Quran 114 surat
- Kontak darurat, QRIS, galeri, laporan

## Instalasi
1. Butuh PHP 8+, MySQL/MariaDB, web server.
2. Salin file ke document root.
3. Buat database, salin config.example.php menjadi config.php, isi kredensial Anda sendiri.
4. Import skema.sql (35 tabel, tanpa data), lalu login kadus dan segera ganti password.
5. Pastikan folder uploads dapat ditulis web server.
6. Akses index.php, login admin, isi Pengaturan.

## Keamanan
Jangan commit config.php, data warga, foto pribadi, token, atau password. Repo ini tanpa rahasia dan tanpa data warga.

## Screenshot / Tampilan

![Beranda HP 390x844](docs/screenshots/index-390x844.png)

![Analitik HP 390x844](docs/screenshots/analitik-390x844.png)

![Salat HP 390x844](docs/screenshots/salat-390x844.png)

![Murotal HP 390x844](docs/screenshots/murotal-390x844.png)

![Beranda landscape 844x390](docs/screenshots/index-844x390.png)

## Unduh APK Android

[Unduh Dusun Mendem v1.1.0 APK](https://github.com/cyber0404/kas-mendem/releases/download/v1.1.0/Dusun-Mendem-v1.1.0.apk) — Android 7+, WebView mendem.gobes.my.id.


[Unduh Dusun Mendem v1.2.0 APK](https://github.com/cyber0404/kas-mendem/releases/download/v1.2.0/Dusun-Mendem-v1.2.0.apk) — Android 7+, notifikasi update otomatis.


[Unduh Admin Mendem v1.0.0 APK](https://github.com/cyber0404/kas-mendem/releases/download/admin-v1.0.0/Admin-Mendem-v1.0.0.apk) — APK native khusus Kadus/RT: dashboard, input/edit/hapus iuran/pengeluaran/bansos/pengumuman/foto, verifikasi setoran, Data KK/Penduduk per RT, notifikasi update otomatis. Android 7+.
