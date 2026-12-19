/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `anggaran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `anggaran` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tahun` int(11) DEFAULT NULL,
  `kategori` varchar(150) DEFAULT NULL,
  `nominal` decimal(15,2) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `anggota_kk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `anggota_kk` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_kk` varchar(20) NOT NULL,
  `nik` varchar(20) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `hubungan` enum('Kepala Keluarga','Istri','Anak','Orang Tua','Famili Lain') NOT NULL,
  `jenis_kelamin` enum('L','P') NOT NULL,
  `tgl_lahir` date DEFAULT NULL,
  `pekerjaan` varchar(100) DEFAULT '-',
  `status_hidup` enum('Hidup','Pindah','Meninggal') DEFAULT 'Hidup',
  `status_yatim` varchar(30) DEFAULT '',
  `alasan_bantuan` text DEFAULT NULL,
  `prioritas_bantuan` varchar(20) DEFAULT '',
  `tempat_lahir` varchar(100) DEFAULT '',
  `status_kawin` varchar(30) DEFAULT NULL,
  `agama` varchar(40) DEFAULT NULL,
  `pendidikan` varchar(60) DEFAULT NULL,
  `status_aktif` varchar(20) DEFAULT 'Aktif',
  `alamat` varchar(255) DEFAULT NULL,
  `no_wa` varchar(32) DEFAULT NULL,
  `kategori_ekonomi` varchar(60) DEFAULT NULL,
  `status_disabilitas` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nik` (`nik`),
  KEY `no_kk` (`no_kk`),
  CONSTRAINT `anggota_kk_ibfk_1` FOREIGN KEY (`no_kk`) REFERENCES `kk` (`no_kk`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `api_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `api_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `token_hash` varchar(64) DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `arsip_musdus`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `arsip_musdus` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bulan` int(11) DEFAULT NULL,
  `tahun` int(11) DEFAULT NULL,
  `judul` varchar(200) DEFAULT NULL,
  `isi` text DEFAULT NULL,
  `oleh` varchar(100) DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bansos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bansos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_kk` varchar(20) NOT NULL,
  `nik_penerima` varchar(20) NOT NULL,
  `nama_penerima` varchar(100) NOT NULL,
  `rt` varchar(10) NOT NULL,
  `sumber_dana` varchar(100) DEFAULT NULL,
  `jenis_bantuan` varchar(100) DEFAULT NULL,
  `keterangan_manfaat` varchar(255) NOT NULL,
  `kriteria_kelayakan` varchar(100) DEFAULT NULL,
  `tahun_anggaran` int(11) NOT NULL,
  `status_penerima` enum('Aktif','Selesai / Dialihkan') DEFAULT 'Aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `alasan_status` text DEFAULT NULL,
  `tanggal_update_status` date DEFAULT NULL,
  `nominal` decimal(14,2) DEFAULT 0.00,
  `periode` varchar(60) DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `no_kk` (`no_kk`),
  CONSTRAINT `bansos_ibfk_1` FOREIGN KEY (`no_kk`) REFERENCES `kk` (`no_kk`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dusun`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dusun` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) DEFAULT NULL,
  `aktif` tinyint(4) DEFAULT 0,
  `dibuat_pada` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `inventaris`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventaris` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(200) DEFAULT NULL,
  `jumlah` int(11) DEFAULT 0,
  `kondisi` varchar(100) DEFAULT NULL,
  `lokasi` varchar(200) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `iuran_kas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `iuran_kas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_kk` varchar(20) NOT NULL,
  `rt` varchar(10) NOT NULL,
  `bulan` int(11) NOT NULL,
  `tahun` int(11) NOT NULL,
  `nominal` int(11) NOT NULL,
  `tanggal_bayar` date NOT NULL,
  `petugas_rt` varchar(100) NOT NULL,
  `status_setor` enum('Di RT','Disetor ke RW','Diterima Kadus/Lurah') DEFAULT 'Di RT',
  `tgl_verifikasi_rw` date DEFAULT NULL,
  `tgl_verifikasi_kadus` date DEFAULT NULL,
  `metode_bayar` varchar(30) DEFAULT 'tunai',
  `pos_dana_id` int(11) DEFAULT NULL,
  `status_khusus` varchar(100) DEFAULT NULL,
  `kode_verifikasi` varchar(20) DEFAULT NULL,
  `tarif_snapshot` int(11) DEFAULT 10000,
  `persen_rt_snapshot` int(11) DEFAULT 10,
  `bonus_rt_snapshot` int(11) DEFAULT 1000,
  `setor_kadus_snapshot` int(11) DEFAULT 9000,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unik_kk_bulan` (`no_kk`,`bulan`,`tahun`),
  CONSTRAINT `iuran_kas_ibfk_1` FOREIGN KEY (`no_kk`) REFERENCES `kk` (`no_kk`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 /*!50003 TRIGGER trg_kode_iuran_insert BEFORE INSERT ON iuran_kas FOR EACH ROW BEGIN IF NEW.kode_verifikasi IS NULL OR NEW.kode_verifikasi='' THEN SET NEW.kode_verifikasi=CONCAT('KW-',DATE_FORMAT(NOW(),'%y%m%d'),'-',UPPER(SUBSTRING(MD5(CONCAT(NOW(),RAND(),NEW.no_kk)),1,6))); END IF; END 
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 /*!50003 TRIGGER trg_wa_iuran_insert AFTER INSERT ON iuran_kas FOR EACH ROW BEGIN DECLARE v_no VARCHAR(30); DECLARE v_nama VARCHAR(150); DECLARE v_tpl TEXT; DECLARE v_pesan TEXT; SELECT no_wa,nama_kepala INTO v_no,v_nama FROM kk WHERE no_kk=NEW.no_kk LIMIT 1; IF v_no IS NOT NULL AND v_no<>'' THEN SELECT tpl_iuran INTO v_tpl FROM wa_web_config WHERE id=1; IF v_tpl IS NULL OR v_tpl='' THEN SET v_tpl='Pembayaran kas {nama} periode {periode} sebesar {nominal} diterima. Kode: {kode}'; END IF; SET v_pesan=REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(v_tpl,'{status}',COALESCE(NEW.status_setor,'Diterima')),'{portal}','mendem.gobes.my.id'),'{nama}',COALESCE(v_nama,'')),'{periode}',CONCAT(ELT(NEW.bulan,'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'),' ',NEW.tahun)),'{nominal}',CONCAT('Rp',FORMAT(NEW.nominal,0,'id_ID'))),'{kode}',COALESCE(NEW.kode_verifikasi,'')),'{dusun}','Mendem'),'{rt}',COALESCE(NEW.rt,'')),'{tanggal}',DATE_FORMAT(NEW.tanggal_bayar,'%d-%m-%Y')); INSERT IGNORE INTO wa_antrean(no_kk,no_wa,pesan,status_kirim,dedupe_key,transaksi_id,jadwal_kirim) VALUES(NEW.no_kk,CASE WHEN LEFT(REGEXP_REPLACE(v_no,'[^0-9]',''),1)='0' THEN CONCAT('62',SUBSTRING(REGEXP_REPLACE(v_no,'[^0-9]',''),2)) WHEN LEFT(REGEXP_REPLACE(v_no,'[^0-9]',''),1)='8' THEN CONCAT('62',REGEXP_REPLACE(v_no,'[^0-9]','')) ELSE REGEXP_REPLACE(v_no,'[^0-9]','') END,v_pesan,'Menunggu',CONCAT('iuran-',NEW.id),NEW.id,NOW()); END IF; END 
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `kk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kk` (
  `no_kk` varchar(20) NOT NULL,
  `nama_kepala` varchar(100) NOT NULL,
  `rt` varchar(10) NOT NULL,
  `rw` varchar(10) NOT NULL DEFAULT '01',
  `alamat` varchar(255) NOT NULL,
  `kategori_ekonomi` enum('Mampu','Menengah','Kurang Mampu','Miskin Ekstrem') DEFAULT 'Menengah',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `status_warga` enum('Aktif','Pindah','Meninggal') DEFAULT 'Aktif',
  `keterangan_status` varchar(255) DEFAULT NULL,
  `no_wa` varchar(25) DEFAULT NULL,
  `status_khusus` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`no_kk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `log_riwayat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `log_riwayat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `aktor_nama` varchar(100) NOT NULL,
  `aktor_role` varchar(20) NOT NULL,
  `aksi` varchar(100) NOT NULL,
  `target` varchar(120) NOT NULL,
  `detail` text DEFAULT NULL,
  `waktu` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `attempted_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `online_pengunjung`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `online_pengunjung` (
  `sesi_hash` char(64) NOT NULL,
  `terakhir` int(11) NOT NULL,
  `halaman` varchar(80) NOT NULL DEFAULT '',
  PRIMARY KEY (`sesi_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `penduduk_audit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `penduduk_audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `waktu` datetime DEFAULT current_timestamp(),
  `aktor` varchar(80) DEFAULT NULL,
  `aksi` varchar(60) DEFAULT NULL,
  `target` varchar(120) DEFAULT NULL,
  `detail` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pengaturan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengaturan` (
  `id` int(11) NOT NULL,
  `nama_desa` varchar(100) DEFAULT 'DESA SUKAMAJU',
  `nama_dusun` varchar(100) DEFAULT 'DUSUN KRAJAN RW 01',
  `alamat_kantor` varchar(255) DEFAULT 'Jl. Raya Desa No. 01, Kec. Ciawi, Kab. Tasikmalaya',
  `nominal_iuran_default` int(11) DEFAULT 10000,
  `nama_rw` varchar(100) DEFAULT 'H. Ahmad Suryana',
  `nama_kadus` varchar(100) DEFAULT 'Dedi Kurniawan, S.IP',
  `logo_file` varchar(255) DEFAULT NULL,
  `running_text` text DEFAULT NULL,
  `slogan_teks` varchar(255) DEFAULT 'PORTAL TRANSPARANSI PUBLIK WARGA',
  `footer_teks` varchar(255) DEFAULT 'Sistem Transparansi Kas Warga & Bansos',
  `credit_teks` varchar(255) DEFAULT 'Dikembangkan untuk Pelayanan & Transparansi Warga',
  `wa_admin` varchar(32) DEFAULT '',
  `kontak_rt015` varchar(32) DEFAULT '',
  `kontak_rt016` varchar(32) DEFAULT '',
  `kontak_rt017` varchar(32) DEFAULT '',
  `kontak_rw005` varchar(32) DEFAULT '',
  `kontak_damkar` varchar(32) DEFAULT '',
  `kontak_polsek` varchar(32) DEFAULT '',
  `kontak_koramil` varchar(32) DEFAULT '',
  `kontak_kades` varchar(32) DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pengeluaran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengeluaran` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `kategori` varchar(100) NOT NULL,
  `uraian` text NOT NULL,
  `nominal` int(11) NOT NULL,
  `bukti_foto` varchar(255) DEFAULT NULL,
  `diinput_oleh` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `foto_nota` varchar(255) DEFAULT NULL,
  `pos_dana_id` int(11) DEFAULT NULL,
  `status_persetujuan` varchar(30) DEFAULT 'menunggu',
  `disetujui_oleh` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pengumuman`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengumuman` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(200) DEFAULT NULL,
  `isi` text DEFAULT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `aktif` tinyint(4) DEFAULT 1,
  `oleh` varchar(100) DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pengunjung_online`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengunjung_online` (
  `id` varchar(64) NOT NULL,
  `waktu` int(11) DEFAULT NULL,
  `halaman` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `periode_kunci`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `periode_kunci` (
  `bulan` tinyint(4) NOT NULL,
  `tahun` smallint(6) NOT NULL,
  `terkunci` tinyint(4) DEFAULT 0,
  `alasan` varchar(255) DEFAULT NULL,
  `oleh` varchar(100) DEFAULT NULL,
  `waktu` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`bulan`,`tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pos_dana`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pos_dana` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `aktif` tinyint(4) DEFAULT 1,
  `dibuat_pada` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `posyandu_jadwal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `posyandu_jadwal` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL,
  `tempat` varchar(160) NOT NULL DEFAULT '',
  `rt` varchar(10) NOT NULL DEFAULT 'Semua',
  `kegiatan` varchar(255) NOT NULL DEFAULT 'Penimbangan dan pemantauan tumbuh kembang balita',
  `petugas` varchar(160) NOT NULL DEFAULT '',
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_posyandu_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qris_donasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qris_donasi` (
  `id` int(11) NOT NULL,
  `judul` varchar(150) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `file` varchar(255) DEFAULT NULL,
  `tampil` tinyint(4) DEFAULT 1,
  `diperbarui` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `rab_kegiatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rab_kegiatan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(200) DEFAULT NULL,
  `anggaran` decimal(15,2) DEFAULT 0.00,
  `realisasi` decimal(15,2) DEFAULT 0.00,
  `status` varchar(50) DEFAULT 'rencana',
  `foto_sebelum` varchar(255) DEFAULT NULL,
  `foto_sesudah` varchar(255) DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `ronda_jadwal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ronda_jadwal` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `rt` varchar(10) NOT NULL,
  `hari` varchar(10) NOT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL,
  `petugas` varchar(255) NOT NULL DEFAULT '',
  `titik_kumpul` varchar(160) NOT NULL DEFAULT '',
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ronda_rt_hari` (`rt`,`hari`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `salat_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `salat_config` (
  `id` int(11) NOT NULL,
  `kota_id` varchar(10) DEFAULT NULL,
  `kota_nama` varchar(100) DEFAULT NULL,
  `koreksi` int(11) DEFAULT 0,
  `tampil` tinyint(4) DEFAULT 1,
  `suara` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `santunan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `santunan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_kk` varchar(32) DEFAULT NULL,
  `nama` varchar(120) DEFAULT NULL,
  `nik` varchar(32) DEFAULT NULL,
  `rt` varchar(8) DEFAULT NULL,
  `rw` varchar(8) DEFAULT NULL,
  `kategori` varchar(60) DEFAULT NULL,
  `tahun_hijriah` varchar(20) DEFAULT NULL,
  `periode` varchar(60) DEFAULT NULL,
  `nominal` decimal(14,2) DEFAULT 0.00,
  `sumber` varchar(100) DEFAULT NULL,
  `status` varchar(40) DEFAULT 'Terdaftar',
  `keterangan` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `serah_terima`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `serah_terima` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dari_pejabat` varchar(150) DEFAULT NULL,
  `ke_pejabat` varchar(150) DEFAULT NULL,
  `jabatan` varchar(100) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `checklist` text DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `slideshow_kegiatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `slideshow_kegiatan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(150) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `tanggal_kegiatan` date DEFAULT NULL,
  `foto_file` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `tampil` tinyint(4) DEFAULT 1,
  `urutan` int(11) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sponsor_salat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sponsor_salat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(150) DEFAULT NULL,
  `teks` text DEFAULT NULL,
  `kontak` varchar(100) DEFAULT NULL,
  `tampil` tinyint(4) DEFAULT 1,
  `urutan` int(11) DEFAULT 99,
  `logo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tutup_buku`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tutup_buku` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bulan` int(11) DEFAULT NULL,
  `tahun` int(11) DEFAULT NULL,
  `total_masuk` decimal(15,2) DEFAULT 0.00,
  `total_keluar` decimal(15,2) DEFAULT 0.00,
  `saldo` decimal(15,2) DEFAULT 0.00,
  `jumlah_kk` int(11) DEFAULT 0,
  `snapshot` mediumtext DEFAULT NULL,
  `oleh` varchar(100) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tutup_buku` (`bulan`,`tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `jabatan` varchar(100) NOT NULL,
  `role` enum('rt','rw','kadus') NOT NULL,
  `wilayah_rt` varchar(10) DEFAULT NULL,
  `wilayah_rw` varchar(10) DEFAULT '01',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `usulan_warga`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usulan_warga` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(150) DEFAULT NULL,
  `kontak` varchar(100) DEFAULT NULL,
  `judul` varchar(200) DEFAULT NULL,
  `isi` text DEFAULT NULL,
  `status` varchar(30) DEFAULT 'baru',
  `dibuat_pada` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `wa_antrean`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wa_antrean` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_kk` varchar(20) DEFAULT NULL,
  `no_wa` varchar(25) NOT NULL,
  `nama_warga` varchar(120) NOT NULL,
  `jenis_pesan` varchar(50) NOT NULL,
  `pesan` text NOT NULL,
  `status_kirim` enum('Menunggu','Terkirim','Gagal') DEFAULT 'Menunggu',
  `respon_gateway` text DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT current_timestamp(),
  `dikirim_pada` datetime DEFAULT NULL,
  `transaksi_id` int(11) DEFAULT NULL,
  `dedupe_key` varchar(120) DEFAULT NULL,
  `percobaan` int(11) DEFAULT 0,
  `jadwal_kirim` timestamp NULL DEFAULT NULL,
  `diperbarui` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wa_dedupe` (`dedupe_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `wa_bot_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wa_bot_config` (
  `id` int(11) NOT NULL,
  `gateway_url` varchar(255) DEFAULT '',
  `api_token` varchar(255) DEFAULT '',
  `sender_number` varchar(30) DEFAULT '',
  `delay_seconds` int(11) DEFAULT 15,
  `notif_iuran_aktif` tinyint(1) DEFAULT 1,
  `notif_verif_aktif` tinyint(1) DEFAULT 1,
  `reminder_aktif` tinyint(1) DEFAULT 0,
  `reminder_day` int(11) DEFAULT 5,
  `last_reminder_ym` varchar(10) DEFAULT NULL,
  `tpl_iuran` text DEFAULT NULL,
  `tpl_verif_rw` text DEFAULT NULL,
  `tpl_verif_kadus` text DEFAULT NULL,
  `tpl_reminder` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `wa_gateway_status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wa_gateway_status` (
  `id` int(11) NOT NULL,
  `status` varchar(50) DEFAULT 'terputus',
  `nomor` varchar(30) DEFAULT NULL,
  `qr_data` mediumtext DEFAULT NULL,
  `perintah` varchar(50) DEFAULT NULL,
  `error_terakhir` text DEFAULT NULL,
  `diperbarui` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `wa_web_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wa_web_config` (
  `id` int(11) NOT NULL,
  `delay_seconds` int(11) DEFAULT 15,
  `notif_iuran_aktif` tinyint(1) DEFAULT 1,
  `notif_verif_aktif` tinyint(1) DEFAULT 1,
  `reminder_aktif` tinyint(1) DEFAULT 0,
  `reminder_day` int(11) DEFAULT 5,
  `last_reminder_ym` varchar(10) DEFAULT NULL,
  `tpl_iuran` text DEFAULT NULL,
  `tpl_verif_rw` text DEFAULT NULL,
  `tpl_verif_kadus` text DEFAULT NULL,
  `tpl_reminder` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

