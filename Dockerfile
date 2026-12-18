# Image web Kas Mendem.
# PENTING: image polos php:8.2-apache TIDAK berisi driver PDO MySQL,
# sehingga aplikasi gagal dengan pesan "Koneksi database gagal: could not find driver".
# Ekstensi pdo_mysql (dan mysqli) harus dipasang di image seperti di bawah ini,
# bukan manual di dalam container berjalan, agar tidak hilang saat container dibuat ulang.
FROM php:8.2-apache
RUN docker-php-ext-install pdo_mysql mysqli
