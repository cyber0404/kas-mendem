<?php ini_set("display_errors","0");ini_set("log_errors","1");
session_start();
date_default_timezone_set('Asia/Jakarta');

$db_host = getenv('DB_HOST') ?: 'kas-warga-db';
$db_name = getenv('DB_NAME') ?: 'db_kas_warga';
$db_user = getenv('DB_USER') ?: 'admin_desa';
$db_pass = getenv('DB_PASS') ?: 'GANTI_PASSWORD_DATABASE';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

try { foreach (['bansos','kk','iuran_kas','pengeluaran'] as $__t) { $__ada=$pdo->query("SHOW TABLES LIKE '".$__t."'")->fetchColumn(); if (!$__ada) error_log('[ALARM KAS MENDEM] Tabel inti hilang dan akan dibuat kosong: '.$__t); } } catch (Exception $__e) { error_log('[ALARM KAS MENDEM] Gagal memeriksa tabel inti: '.$__e->getMessage()); }
$pdo->exec("
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    jabatan VARCHAR(100) NOT NULL,
    role ENUM('rt', 'rw', 'kadus') NOT NULL,
    wilayah_rt VARCHAR(10) DEFAULT NULL,
    wilayah_rw VARCHAR(10) DEFAULT '01'
);

CREATE TABLE IF NOT EXISTS pengaturan (
    id INT PRIMARY KEY,
    nama_desa VARCHAR(100) DEFAULT 'DESA PANARAGAN',
    nama_dusun VARCHAR(100) DEFAULT 'DUSUN MENDEM',
    alamat_kantor VARCHAR(255) DEFAULT 'Dusun Mendem, Desa Panaragan, Kecamatan Cikoneng, Kabupaten Ciamis',
    nominal_iuran_default INT DEFAULT 10000,
    nama_rw VARCHAR(100) DEFAULT 'MAMAN',
    nama_kadus VARCHAR(100) DEFAULT 'Apep Angki',
    logo_file VARCHAR(255) DEFAULT NULL,
    running_text TEXT DEFAULT NULL,wa_admin VARCHAR(30) DEFAULT NULL,
    slogan_teks VARCHAR(255) DEFAULT 'PORTAL TRANSPARANSI PUBLIK WARGA',
    footer_teks VARCHAR(255) DEFAULT 'Sistem Transparansi Kas Warga & Bansos',
    credit_teks VARCHAR(255) DEFAULT ''
);

CREATE TABLE IF NOT EXISTS kk (
    no_kk VARCHAR(20) PRIMARY KEY,
    nama_kepala VARCHAR(100) NOT NULL,
    rt VARCHAR(10) NOT NULL,
    rw VARCHAR(10) NOT NULL DEFAULT '01',
    alamat VARCHAR(255) NOT NULL,
    kategori_ekonomi ENUM('Mampu', 'Menengah', 'Kurang Mampu', 'Miskin Ekstrem') DEFAULT 'Menengah',
    status_warga ENUM('Aktif', 'Pindah', 'Meninggal') DEFAULT 'Aktif',
    keterangan_status VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS anggota_kk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_kk VARCHAR(20) NOT NULL,
    nik VARCHAR(20) UNIQUE NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    hubungan ENUM('Kepala Keluarga', 'Istri', 'Anak', 'Orang Tua', 'Famili Lain') NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    tgl_lahir DATE DEFAULT NULL,
    pekerjaan VARCHAR(100) DEFAULT '-',
    status_hidup ENUM('Hidup', 'Pindah', 'Meninggal') DEFAULT 'Hidup',
    FOREIGN KEY (no_kk) REFERENCES kk(no_kk) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS iuran_kas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_kk VARCHAR(20) NOT NULL,
    rt VARCHAR(10) NOT NULL,
    bulan INT NOT NULL,
    tahun INT NOT NULL,
    nominal INT NOT NULL,
    tanggal_bayar DATE NOT NULL,
    petugas_rt VARCHAR(100) NOT NULL,
    status_setor ENUM('Di RT', 'Disetor ke RW', 'Diterima Kadus/Lurah') DEFAULT 'Di RT',
    tgl_verifikasi_rw DATE DEFAULT NULL,
    tgl_verifikasi_kadus DATE DEFAULT NULL,
    UNIQUE KEY unik_kk_bulan (no_kk, bulan, tahun),
    FOREIGN KEY (no_kk) REFERENCES kk(no_kk) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS pengeluaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    kategori VARCHAR(100) NOT NULL,
    uraian TEXT NOT NULL,
    nominal INT NOT NULL,
    bukti_foto VARCHAR(255) DEFAULT NULL,
    diinput_oleh VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS bansos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_kk VARCHAR(20) NOT NULL,
    nik_penerima VARCHAR(20) NOT NULL,
    nama_penerima VARCHAR(100) NOT NULL,
    rt VARCHAR(10) NOT NULL,
    sumber_dana ENUM('Dana Desa', 'Program Bansos Pusat/Daerah') NOT NULL,
    jenis_bantuan VARCHAR(100) NOT NULL,
    keterangan_manfaat VARCHAR(255) NOT NULL,
    kriteria_kelayakan TEXT NOT NULL,
    tahun_anggaran INT NOT NULL,
    status_penerima ENUM('Aktif', 'Selesai / Dialihkan') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (no_kk) REFERENCES kk(no_kk) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS slideshow_kegiatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    keterangan VARCHAR(255) DEFAULT NULL,
    tanggal_kegiatan DATE DEFAULT NULL,
    foto_file VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
");

// Tambah kolom baru jika tabel pengaturan sudah ada sebelumnya
try { $pdo->exec("ALTER TABLE pengaturan ADD COLUMN running_text TEXT DEFAULT NULL"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE pengaturan ADD COLUMN slogan_teks VARCHAR(255) DEFAULT 'PORTAL TRANSPARANSI PUBLIK WARGA'"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE pengaturan ADD COLUMN footer_teks VARCHAR(255) DEFAULT 'Sistem Transparansi Kas Warga & Bansos'"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE pengaturan ADD COLUMN credit_teks VARCHAR(255) DEFAULT ''"); } catch (Exception $e) {}

// Bersihkan nama lama jika masih ada pada akun default kadus
$pdo->prepare("UPDATE users SET nama_lengkap = 'Apep Angki' WHERE username = 'kadus' AND nama_lengkap LIKE 'Dedi%'")->execute();

$cekCfg = $pdo->query("SELECT COUNT(*) FROM pengaturan WHERE id = 1")->fetchColumn();
if ($cekCfg == 0) {
    $pdo->exec("INSERT INTO pengaturan (id, running_text) VALUES (1, 'Selamat datang di Portal Transparansi Kas Warga & Bantuan Sosial — Mari wujudkan pengelolaan iuran, kegiatan PHBN/PHBI, keamanan, dan bantuan sosial yang terbuka, tertib, dan amanah.')");
} else {
    $pdo->exec("UPDATE pengaturan SET running_text = COALESCE(NULLIF(running_text, ''), 'Selamat datang di Portal Transparansi Kas Warga & Bantuan Sosial — Mari wujudkan pengelolaan iuran, kegiatan PHBN/PHBI, keamanan, dan bantuan sosial yang terbuka, tertib, dan amanah.') WHERE id = 1");
}

$cekUser = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($cekUser == 0) {
    $passDefault = password_hash('123456', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, jabatan, role, wilayah_rt, wilayah_rw) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute(['rt015', $passDefault, 'Ketua RT 015', 'Ketua RT 015', 'rt', '015', '01']);
    $stmt->execute(['rw01', $passDefault, 'MAMAN', 'Ketua RW 01', 'rw', NULL, '01']);
    $stmt->execute(['kadus', $passDefault, 'Apep Angki', 'Kepala Dusun / Lurah', 'kadus', NULL, '01']);
}

$cekSlide = $pdo->query("SELECT COUNT(*) FROM slideshow_kegiatan")->fetchColumn();
if ($cekSlide == 0) {
    $defaults = [
        ['Kerja Bakti & Bersih Lingkungan', 'Gotong royong warga menjaga kebersihan saluran & jalan dusun', date('Y-m-d'), 'default_1.svg'],
        ['Rapat Musyawarah Dusun (Musdus)', 'Transparansi pengelolaan kas warga dan program pembangunan', date('Y-m-d'), 'default_2.svg'],
        ['Penyaluran Bantuan Sosial Warga', 'Penyerahan bantuan tepat sasaran kepada warga yang berhak', date('Y-m-d'), 'default_3.svg'],
        ['Kegiatan PHBN / PHBI & Keamanan', 'Syiar keagamaan, peringatan hari besar, dan ronda warga', date('Y-m-d'), 'default_4.svg'],
    ];
    $svgs = [
        'default_1.svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="420"><rect width="1200" height="420" fill="#24507e"/><text x="50%" y="46%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="Arial,sans-serif" font-size="38" font-weight="bold">GOTONG ROYONG & KERJA BAKTI WARGA</text><text x="50%" y="58%" dominant-baseline="middle" text-anchor="middle" fill="#e9ecef" font-family="Arial,sans-serif" font-size="22">Kebersihan & Infrastruktur Lingkungan Dusun</text></svg>',
        'default_2.svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="420"><rect width="1200" height="420" fill="#0d6efd"/><text x="50%" y="46%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="Arial,sans-serif" font-size="38" font-weight="bold">MUSYAWARAH DUSUN (MUSDUS) TRANSPARAN</text><text x="50%" y="58%" dominant-baseline="middle" text-anchor="middle" fill="#e9ecef" font-family="Arial,sans-serif" font-size="22">Laporan Pemasukan, Pengeluaran & Pertanggungjawaban Kas</text></svg>',
        'default_3.svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="420"><rect width="1200" height="420" fill="#d97706"/><text x="50%" y="46%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="Arial,sans-serif" font-size="38" font-weight="bold">TRANSPARANSI BANTUAN SOSIAL WARGA</text><text x="50%" y="58%" dominant-baseline="middle" text-anchor="middle" fill="#fff3cd" font-family="Arial,sans-serif" font-size="22">Data Penerima & Kriteria Kelayakan Terbuka untuk Publik</text></svg>',
        'default_4.svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="420"><rect width="1200" height="420" fill="#212529"/><text x="50%" y="46%" dominant-baseline="middle" text-anchor="middle" fill="#ffc107" font-family="Arial,sans-serif" font-size="38" font-weight="bold">PHBN, PHBI, GURU NGAJI & KEAMANAN</text><text x="50%" y="58%" dominant-baseline="middle" text-anchor="middle" fill="#dee2e6" font-family="Arial,sans-serif" font-size="22">Syiar Islam, Hari Besar Nasional & Poskamling Warga</text></svg>',
    ];
    foreach ($svgs as $fname => $svgContent) {
        file_put_contents(__DIR__ . '/uploads/slideshow/' . $fname, $svgContent);
    }
    $insS = $pdo->prepare("INSERT INTO slideshow_kegiatan (judul, keterangan, tanggal_kegiatan, foto_file) VALUES (?, ?, ?, ?)");
    foreach ($defaults as $d) {
        $insS->execute($d);
    }
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function namaBulan($b) {
    $list = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $list[(int)$b] ?? '-';
}

function maskNomor($num) {
    if (strlen($num) < 10) return $num;
    return substr($num, 0, 6) . '******' . substr($num, -4);
}
?>
