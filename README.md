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
