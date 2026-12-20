<?php
require_once 'config.php';
require_once __DIR__.'/keamanan.php'; if($_SERVER['REQUEST_METHOD']==='POST' && array_intersect(['logout','verif_rw','verif_kadus','tolak','hapus_kk','hapus_user','hapus_slide','hapus_anggota','hapus_iuran','hapus_pengeluaran','hapus_bansos'],array_keys($_POST))) csrf_check();

if (isset($_POST['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username=strtolower(trim($_POST['username']??'')); $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100), ip VARCHAR(45), attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_la (username,ip,attempted_at))"); $ip=$_SERVER['REMOTE_ADDR']??''; $la=$pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE username=? AND ip=? AND attempted_at>NOW()-INTERVAL 10 MINUTE"); $la->execute([$username,$ip]); if((int)$la->fetchColumn()>=5){ exit('Terlalu banyak percobaan login. Coba lagi 10 menit lagi. <a href="">Kembali</a>'); } $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role IN ('rw', 'kadus')");
    $stmt->execute([trim($_POST['username'])]);
    $u = $stmt->fetch();
    if ($u && password_verify($_POST['password'], $u['password'])) {
        session_regenerate_id(true); unset($u['password']); $_SESSION['user']=$u; $_SESSION['last_activity']=time();
    } else {
        $pdo->prepare('INSERT INTO login_attempts (username,ip) VALUES (?,?)')->execute([$username,$ip]); $msg = '<div class="alert alert-danger">Username atau password RW/Kadus salah!</div>';
    }
}

$user = $_SESSION['user'] ?? null;
if ($user && !in_array($user['role'], ['rw', 'kadus'])) {
    $user = null;
}

if ($user) {
    // Segarkan data user aktif dari DB
    $stMe = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stMe->execute([(int)$user['id']]);
    $freshMe = $stMe->fetch();
    if ($freshMe) {
        $user = $freshMe;
        unset($freshMe['password']); $_SESSION['user']=$freshMe;
    }

    // 0. Edit Profil / Nama & Jabatan Akun yang Sedang Login (Bisa Ganti Nama Kadus/RW Kapan Saja)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_profil_saya'])) {
        $namaBaru = trim($_POST['nama_saya']);
        $jabatanBaru = trim($_POST['jabatan_saya']);
        $pdo->prepare("UPDATE users SET nama_lengkap = ?, jabatan = ? WHERE id = ?")->execute([$namaBaru, $jabatanBaru, (int)$user['id']]);
        if ($user['role'] === 'kadus') {
            $pdo->prepare("UPDATE pengaturan SET nama_kadus = ? WHERE id = 1")->execute([$namaBaru]);
        } elseif ($user['role'] === 'rw') {
            $pdo->prepare("UPDATE pengaturan SET nama_rw = ? WHERE id = 1")->execute([$namaBaru]);
        }
        $stMe->execute([(int)$user['id']]);
        $user = $stMe->fetch();
        $_SESSION['user'] = $user;
        $msg = '<div class="alert alert-success">Nama & jabatan akun Anda berhasil diperbarui menjadi <b>' . htmlspecialchars((string)($namaBaru ?? '')) . '</b>!</div>';
    }

    // Edit Akun Petugas / Pimpinan Lainnya
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_akun_lain'])) {
        $idAkun = (int)$_POST['akun_id'];
        $namaAkun = trim($_POST['akun_nama']);
        $jabAkun = trim($_POST['akun_jabatan']);
        $pdo->prepare("UPDATE users SET nama_lengkap = ?, jabatan = ? WHERE id = ?")->execute([$namaAkun, $jabAkun, $idAkun]);
        $msg = '<div class="alert alert-success">Data akun petugas/pimpinan berhasil diperbarui!</div>';
    }

    // 1. Verifikasi Setoran Berjenjang
    if (isset($_POST['verif_rw'])) {
        $rtTarget = $_POST['verif_rw'];
        $bln = (int)($_POST['bulan'] ?? $_GET['bulan'] ?? date('n'));
        $thn = (int)($_POST['tahun'] ?? $_GET['tahun'] ?? date('Y'));
        $stmt = $pdo->prepare("UPDATE iuran_kas SET status_setor='Disetor ke RW', tgl_verifikasi_rw=CURDATE() WHERE rt=? AND bulan=? AND tahun=? AND status_setor='Di RT'");
        $stmt->execute([$rtTarget, $bln, $thn]);
        $msg = '<div class="alert alert-success">Setoran dari <b>RT ' . htmlspecialchars((string)($rtTarget ?? '')) . '</b> berhasil diverifikasi diterima oleh RW!</div>';
    }
    if (isset($_POST['verif_kadus'])) {
        $rtTarget = $_POST['verif_kadus'];
        $bln = (int)($_POST['bulan'] ?? $_GET['bulan'] ?? date('n'));
        $thn = (int)($_POST['tahun'] ?? $_GET['tahun'] ?? date('Y'));
        $stmt = $pdo->prepare("UPDATE iuran_kas SET status_setor='Diterima Kadus/Lurah', tgl_verifikasi_kadus=CURDATE() WHERE rt=? AND bulan=? AND tahun=? AND status_setor='Disetor ke RW'");
        $stmt->execute([$rtTarget, $bln, $thn]);
        $msg = '<div class="alert alert-success">Setoran <b>RT ' . htmlspecialchars((string)($rtTarget ?? '')) . '</b> dari RW telah diverifikasi diterima oleh Kepala Dusun / Lurah!</div>';
    }

    // 2. Input Pengeluaran Kas
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pengeluaran'])) {
        $kategori = (($_POST['kategori'] ?? '') === '__CUSTOM__') ? trim(($_POST['kategori_custom'] ?? '')) : (($_POST['kategori'] ?? '') !== '' ? $_POST['kategori'] : 'Lainnya');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['tanggal'] ?? '') || (int)($_POST['nominal'] ?? 0) <= 0 || trim($_POST['uraian'] ?? '') === '') { $msg = '<div class="alert alert-danger">Tanggal, uraian, dan nominal pengeluaran wajib diisi dengan benar.</div>'; } else {
        $namaFoto = null;
        if (!empty($_FILES['bukti_foto']['name'])) {
            $ext = upload_gambar_aman($_FILES['bukti_foto']['tmp_name'],$_FILES['bukti_foto']['name'],$_FILES['bukti_foto']['size']); if($ext===false){ $msg='<div class=\"alert alert-danger\">File ditolak: hanya gambar JPG/PNG/WebP maksimal 3 MB.</div>'; } else {
            $namaFoto = 'nota_' . time() . '_' . rand(100,999) . '.' . $ext;
            move_uploaded_file($_FILES['bukti_foto']['tmp_name'], __DIR__ . '/uploads/' . $namaFoto);
        }
    }
        $stmt = $pdo->prepare("INSERT INTO pengeluaran (tanggal, kategori, uraian, nominal, bukti_foto, diinput_oleh) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['tanggal'],
            $kategori,
            trim($_POST['uraian']),
            (int)$_POST['nominal'],
            $namaFoto,
            $user['nama_lengkap'] . ' (' . $user['jabatan'] . ')'
        ]);
        $msg = '<div class="alert alert-success">Pengeluaran kas kategori <b>' . htmlspecialchars((string)($kategori ?? '')) . '</b> berhasil disimpan!</div>';
    }
}
    // 3. Input KK & Paket Anggota Keluarga
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_kk_admin'])) {
        try {
            $pdo->beginTransaction();
            $no_kk = trim($_POST['no_kk']);
            $nama_kepala = trim($_POST['nama_kepala']); if($no_kk===''||$nama_kepala==='') throw new Exception('No. KK dan nama kepala keluarga wajib diisi.');
            $rt_kk = trim(($_POST['rt_kk'] ?? $_POST['rt_wilayah'] ?? ''));
            $alamat = trim($_POST['alamat']);
            $kategori_ek = in_array($_POST['kategori_ekonomi'] ?? '', ['Mampu','Menengah','Kurang Mampu','Miskin Ekstrem'], true) ? $_POST['kategori_ekonomi'] : 'Menengah';
            $status_warga = $_POST['status_warga'] ?? 'Aktif';
            $ket_status = trim($_POST['keterangan_status'] ?? '');

            $stmtKK = $pdo->prepare("INSERT INTO kk (no_kk, nama_kepala, rt, rw, alamat, kategori_ekonomi, status_warga, keterangan_status, no_wa) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtKK->execute([$no_kk, $nama_kepala, $rt_kk, $user['wilayah_rw'] ?? '01', $alamat, $kategori_ek, $status_warga, $ket_status ?: null, trim($_POST['no_wa'] ?? '') ?: null]);

            $niks = $_POST['nik'] ?? [];
            $namas = $_POST['nama_anggota'] ?? [];
            $hubs = $_POST['hubungan'] ?? [];
            $jks = $_POST['jk'] ?? [];
            $tgls = $_POST['tgl_lahir'] ?? [];
            $peks = $_POST['pekerjaan'] ?? [];

            $stmtAng = $pdo->prepare("INSERT INTO anggota_kk (no_kk, nik, nama_lengkap, hubungan, jenis_kelamin, tgl_lahir, pekerjaan) VALUES (?, ?, ?, ?, ?, ?, ?)");
            for ($i = 0; $i < count($niks); $i++) {
                if (trim($niks[$i]) !== '' && trim($namas[$i]) !== '') {
                    $tglVal = !empty($tgls[$i]) ? $tgls[$i] : null;
                    $stmtAng->execute([$no_kk, trim($niks[$i]), trim($namas[$i]), $hubs[$i], $jks[$i], $tglVal, trim($peks[$i])]);
                }
            }
            $pdo->commit();
            $msg = '<div class="alert alert-success">Data KK <b>' . htmlspecialchars((string)($no_kk ?? '')) . '</b> beserta anggota keluarga berhasil ditambahkan!</div>';
        } catch (Exception $e) {
    $msg = '<div class="alert alert-danger">Gagal menyimpan data. Periksa isian lalu coba lagi.</div>';
        }
    }

    // 4. Edit / Update Data KK & Status
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_kk'])) {
        $stmtUp = $pdo->prepare("UPDATE kk SET nama_kepala=?, rt=?, alamat=?, no_wa=?, kategori_ekonomi=?, status_warga=?, keterangan_status=? WHERE no_kk=?");
        $stmtUp->execute([
            trim($_POST['edit_nama_kepala']),
            trim($_POST['edit_rt']),
            trim($_POST['edit_alamat']), trim($_POST['edit_no_wa'] ?? ''),
            $_POST['edit_ekonomi'],
            $_POST['edit_status_warga'],
            trim($_POST['edit_ket_status']) ?: null,
            $_POST['edit_no_kk']
        ]);
        if ($_POST['edit_status_warga'] !== 'Aktif') {
            $stAng = $_POST['edit_status_warga'] === 'Meninggal' ? 'Meninggal' : 'Pindah';
            $pdo->prepare("UPDATE anggota_kk SET status_hidup=? WHERE no_kk=?")->execute([$stAng, $_POST['edit_no_kk']]);
        }
        $msg = '<div class="alert alert-success">Data KK <b>' . htmlspecialchars((string)($_POST['edit_no_kk'] ?? '')) . '</b> berhasil diperbarui!</div>';
    }

    // 5. Hapus KK
    if (isset($_POST['hapus_kk'])) {
        try{$pdo->prepare("DELETE FROM kk WHERE no_kk = ?")->execute([$_POST['hapus_kk']]);}catch(Exception $e){$msg='<div class="alert alert-danger">Data KK tidak bisa dihapus karena masih ada data terkait (iuran/anggota/bansos). Nonaktifkan status warga saja.</div>';}
        if(empty($msg)) $msg = '<div class="alert alert-warning">Data KK <b>' . htmlspecialchars((string)($_POST['hapus_kk'] ?? '')) . '</b> telah dihapus.</div>';
    }

    // 6. Update Status Per Anggota Keluarga atau Hapus Anggota
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status_anggota'])) {
        $pdo->prepare("UPDATE anggota_kk SET status_hidup = ? WHERE id = ?")->execute([$_POST['status_ang_baru'], (int)$_POST['ang_id_status']]);
        $msg = '<div class="alert alert-success">Status anggota keluarga diperbarui menjadi <b>' . htmlspecialchars((string)($_POST['status_ang_baru'] ?? '')) . '</b>!</div>';
    }
    if (isset($_POST['hapus_anggota'])) {
        $pdo->prepare("DELETE FROM anggota_kk WHERE id = ?")->execute([(int)$_POST['hapus_anggota']]);
        $msg = '<div class="alert alert-warning">Anggota keluarga berhasil dihapus.</div>';
    }

    // 7. Input Penerima Bansos
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_bansos'])) {
        $nikPenerima = $_POST['nik_penerima'];
        $stmtWarga = $pdo->prepare("SELECT a.*, k.rt FROM anggota_kk a JOIN kk k ON a.no_kk = k.no_kk WHERE a.nik = ?");
        $stmtWarga->execute([$nikPenerima]);
        $warga = $stmtWarga->fetch();
        if ($warga) {
            $stmtB = $pdo->prepare("INSERT INTO bansos (no_kk, nik_penerima, nama_penerima, rt, sumber_dana, jenis_bantuan, keterangan_manfaat, kriteria_kelayakan, tahun_anggaran) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtB->execute([
                $warga['no_kk'], $warga['nik'], $warga['nama_lengkap'], $warga['rt'],
                $_POST['sumber_dana'], $_POST['jenis_bantuan'], trim($_POST['keterangan_manfaat']),
                trim($_POST['kriteria_kelayakan']), (int)$_POST['tahun_anggaran']
            ]);
            $msg = '<div class="alert alert-success">Data penerima bansos <b>' . htmlspecialchars((string)($warga['nama_lengkap'] ?? '')) . '</b> berhasil dipublikasikan!</div>';
        }
    }

    // 8. Kelola Petugas: Tambah RT, Hapus Petugas, Ganti Password
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_rt'])) { if(strlen($_POST['rt_password']??'')<8){ $msg='<div class=\"alert alert-danger\">Kata sandi awal akun RT wajib minimal 8 karakter.</div>'; } else {
        try {
            $stmtRT = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, jabatan, role, wilayah_rt, wilayah_rw) VALUES (?, ?, ?, ?, 'rt', ?, ?)");
            $stmtRT->execute([
                strtolower(trim($_POST['rt_username'])),
                password_hash($_POST['rt_password'], PASSWORD_DEFAULT),
                trim($_POST['rt_nama']),
                'Ketua RT ' . trim($_POST['rt_wilayah']),
                trim($_POST['rt_wilayah']),
                $user['wilayah_rw'] ?? '01'
            ]);
            $msg = '<div class="alert alert-success">Akun petugas <b>RT ' . htmlspecialchars((string)($_POST['rt_wilayah'] ?? '')) . '</b> berhasil ditambahkan!</div>';
        } catch (Exception $e) {
            $msg = '<div class="alert alert-danger">Gagal menambah akun RT: username sudah dipakai.</div>';
        }
    }
}
    if (isset($_POST['hapus_user'])) {
        $idTarget = (int)$_POST['hapus_user'];
        if ($idTarget !== (int)$user['id']) {
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$idTarget]);
            $msg = '<div class="alert alert-warning">Akun petugas berhasil dihapus!</div>';
        } else {
            $msg = '<div class="alert alert-danger">Tidak bisa menghapus akun yang sedang dipakai login!</div>';
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ganti_pass'])) {
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($_POST['pass_baru'], PASSWORD_DEFAULT), (int)$_POST['target_user_id']]);
        $msg = '<div class="alert alert-success">Password akun berhasil diperbarui!</div>';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_slide'])) {
        $judulSlide = trim($_POST['judul_slide']);
        $ketSlide = trim($_POST['ket_slide']);
        $tglSlide = $_POST['tgl_slide'] ?: date('Y-m-d');

        if (!empty($_FILES['foto_slide']['name'][0])) {
            $jmlUpload = 0;
            foreach ($_FILES['foto_slide']['name'] as $idx => $fName) {
                if ($_FILES['foto_slide']['error'][$idx] === UPLOAD_ERR_OK) {
                    $ext = upload_gambar_aman($_FILES['foto_slide']['tmp_name'][$idx],$fName,$_FILES['foto_slide']['size'][$idx]); if($ext===false){ $msg='<div class=\"alert alert-danger\">File ditolak: hanya gambar JPG/PNG/WebP maksimal 3 MB.</div>'; continue; }
                    $newName = 'slide_' . time() . '_' . rand(100,999) . '_' . $idx . '.' . $ext;
                    if (move_uploaded_file($_FILES['foto_slide']['tmp_name'][$idx], __DIR__ . '/uploads/slideshow/' . $newName)) {
                        $pdo->prepare("INSERT INTO slideshow_kegiatan (judul, keterangan, tanggal_kegiatan, foto_file) VALUES (?, ?, ?, ?)")
                            ->execute([$judulSlide, $ketSlide, $tglSlide, $newName]);
                        $jmlUpload++;
                    }
                }
            }
            $msg = '<div class="alert alert-success">Berhasil mengunggah <b>' . $jmlUpload . ' foto</b> ke slideshow kegiatan!</div>';
        }
    }

    if (isset($_POST['hapus_slide'])) {
        $idSlide = (int)$_POST['hapus_slide'];
        $rowS = $pdo->prepare("SELECT foto_file FROM slideshow_kegiatan WHERE id = ?");
        $rowS->execute([$idSlide]);
        $sData = $rowS->fetch();
        if ($sData && strpos($sData['foto_file'], 'default_') !== 0) {
            @unlink(__DIR__ . '/uploads/slideshow/' . $sData['foto_file']);
        }
        $pdo->prepare("DELETE FROM slideshow_kegiatan WHERE id = ?")->execute([$idSlide]);
        $msg = '<div class="alert alert-warning">Foto slideshow berhasil dihapus!</div>';
    }

    // 10. Pengaturan Wilayah, Pejabat, Running Text, Slogan, Footer & Credit (Manual)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pengaturan'])) {
        $stmtCfg = $pdo->prepare("UPDATE pengaturan SET nama_desa=?, nama_dusun=?, alamat_kantor=?, nominal_iuran_default=?, nama_rw=?, nama_kadus=?, running_text=?, slogan_teks=?, footer_teks=?, credit_teks=? WHERE id=1");
        $stmtCfg->execute([
            trim($_POST['nama_desa']),
            trim($_POST['nama_dusun']),
            trim($_POST['alamat_kantor']),
            (int)$_POST['nominal_iuran_default'],
            trim($_POST['nama_rw']),
            trim($_POST['nama_kadus']),
            trim($_POST['running_text']),
            trim($_POST['slogan_teks']),
            trim($_POST['footer_teks']),
            trim($_POST['credit_teks'])
        ]);
        $msg = '<div class="alert alert-success">Pengaturan wilayah, slogan, footer, credit & running text berhasil disimpan!</div>';
    }

    $cfg = $pdo->query("SELECT * FROM pengaturan WHERE id = 1")->fetch();
$cfg = $pdo->query('SELECT * FROM pengaturan WHERE id = 1')->fetch() ?: [];
    $blnPilih = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('n');
    $thnPilih = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');

    $stmtSetor = $pdo->prepare("
        SELECT rt,
               COALESCE(SUM(CASE WHEN status_setor='Di RT' THEN nominal ELSE 0 END),0) as di_rt,
               COALESCE(SUM(CASE WHEN status_setor='Disetor ke RW' THEN nominal ELSE 0 END),0) as di_rw,
               COALESCE(SUM(CASE WHEN status_setor='Diterima Kadus/Lurah' THEN nominal ELSE 0 END),0) as di_kadus
        FROM iuran_kas WHERE bulan=? AND tahun=? GROUP BY LPAD(CAST(rt AS UNSIGNED),3,'0') ORDER BY LPAD(CAST(rt AS UNSIGNED),3,'0') ASC
    ");
    $stmtSetor->execute([$blnPilih, $thnPilih]);
    $listSetor = $stmtSetor->fetchAll();

    $listWarga = $pdo->query("SELECT a.nik, a.nama_lengkap, a.hubungan, k.rt, k.kategori_ekonomi FROM anggota_kk a JOIN kk k ON a.no_kk=k.no_kk WHERE k.status_warga='Aktif' AND a.status_hidup='Hidup' ORDER BY k.rt ASC, a.nama_lengkap ASC")->fetchAll();
    $listUsers = $pdo->query("SELECT id, username, nama_lengkap, jabatan, role, wilayah_rt FROM users ORDER BY role ASC, wilayah_rt ASC")->fetchAll();
    $listKKAll = $pdo->query("SELECT * FROM kk ORDER BY rt ASC, rw ASC, no_kk ASC")->fetchAll();
    $listSlides = $pdo->query("SELECT * FROM slideshow_kegiatan ORDER BY id DESC")->fetchAll();

    $kkEdit = null;
    if (isset($_GET['edit_kk'])) {
        $stE = $pdo->prepare("SELECT * FROM kk WHERE no_kk = ?");
        $stE->execute([$_GET['edit_kk']]);
        $kkEdit = $stE->fetch();
    }
}
?>
<?php if(($_SERVER['REQUEST_METHOD']??'GET')==='GET' && empty($_GET['modul'])){require __DIR__.'/admin_layout.php';admin_head('📊 Dashboard Kadus','admin.php');$masuk=$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE status_setor NOT LIKE 'Batal%'")->fetchColumn();$keluar=$pdo->query('SELECT COALESCE(SUM(nominal),0) FROM pengeluaran')->fetchColumn();$tugas=$pdo->query("SELECT COUNT(*) FROM iuran_kas WHERE status_setor LIKE 'Di RT%'")->fetchColumn();include __DIR__.'/kpi_dashboard.php';echo '<section class="card dashboard-only"><h2>Ringkasan Kas</h2><p>Saldo: <strong>'.rp($masuk-$keluar).'</strong> · Pemasukan: '.rp($masuk).' · Pengeluaran: '.rp($keluar).'</p><p>Tugas verifikasi menunggu: <strong>'.$tugas.'</strong> — <a href="verifikasi.php">Buka Verifikasi</a></p></section>';include __DIR__.'/statistik_umur.php';admin_foot();exit;} ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="Transparansi kas dan bantuan sosial warga Dusun Mendem."><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin RW & Kepala Dusun / Lurah</title>
    <link href="assets/bootstrap.min.css?v=8" rel="stylesheet">
<style>html{scroll-padding-top:90px}table{display:block;overflow-x:auto;-webkit-overflow-scrolling:touch}th,td{white-space:nowrap}@media(max-width:640px){body{font-size:15px}.btn,button{min-height:40px}}</style><link rel=icon href=logo-final.png?v=mendem10 type=image/svg+xml><link rel=stylesheet href=assets/polish.css?v=20261214alert><link rel="stylesheet" href="app.css?v=20261216menu53"><meta name="theme-color" content="#12263f"><style id="navy-audit">section,.card,main>div,.container>div{background:var(--surface)!important;color:var(--text)!important}section h2,.card h2{color:#d9b45b!important}table{width:100%!important}th,td{text-align:right}</style><link rel="icon" type="image/png" href="logo-final.png?v=mendem10"><link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png?v=mendem10"><link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=mendem10"><link rel="manifest" href="manifest.webmanifest?v=mendem10"><link rel="stylesheet" href="tema.css?v=20261219temaatas10"><script src="tema.js?v=20261219temaatas10"></script></head><body class="bg-light"><div id="menu-admin-ssr" style="display:flex !important;flex-wrap:wrap;gap:8px;padding:10px 14px;background:var(--surface);position:relative;z-index:99999;visibility:visible !important;opacity:1 !important"><a href="admin.php">Dashboard</a><a href="verifikasi.php">Verifikasi</a><a href="media.php">Media</a><a href="pemasukan.php">Pemasukan</a><a href="pengeluaran.php">Pengeluaran</a><a href="laporan_desa.php">Laporan</a><a href="statistik_rt.php">Statistik RT</a><a href="koreksi.php">Koreksi</a><a href="kk.php">Data KK</a><a href="anggota.php">Penduduk</a><a href="bansos.php">Bansos</a><a href="rekomendasi.php">Rekomendasi</a><a href="kartu.php">Kartu</a><a href="whatsapp.php">WhatsApp</a><a href="qris.php">QRIS</a><a href="salat.php">Salat</a><a href="murotal.php">Murotal</a><a href="fitur.php">Fitur</a><a href="cetak_musdus.php">Musdus</a><a href="akun.php">Akun</a><a href="profil.php">Profil</a><a href="pengaturan.php">Pengaturan</a><a href="backup.php">Backup</a><a href="keamanan.php">Keamanan</a><a href="sistem.php">Sistem</a><a href="rt.php">Panel RT</a><a href="index.php">Beranda</a><a href="logout.php">Logout</a></div><style>#menu-admin-ssr a{color:var(--text);background:var(--surface2);padding:9px 13px;border-radius:999px;text-decoration:none;font-weight:700;font-size:14px}</style>


<div class="container py-4">
    <?= $msg ?>
    <?php if (!$user): ?>
        <div class="card shadow-sm mx-auto" style="max-width: 420px;">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3 text-center">Login RW / Kepala Dusun / Lurah</h5>
                <form method="POST"><?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" autocomplete="username" class="form-control" placeholder="rw01 atau kadus" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" autocomplete="current-password" class="form-control" placeholder="Kata sandi" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-warning w-100 fw-bold">Masuk Dashboard Pimpinan</button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <!-- Edit Nama & Jabatan Akun yang Sedang Login -->
        <div class="card shadow-sm border-0 mb-4 border-start border-primary border-4">
            <div class="card-header bg-white fw-bold">Profil Akun Aktif Anda (Edit Nama & Jabatan)</div>
            <div class="card-body">
                <form method="POST" class="row g-2 align-items-end"><?= csrf_field() ?>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Nama Lengkap Anda</label>
                        <input type="text" name="nama_saya" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($user['nama_lengkap'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Jabatan</label>
                        <input type="text" name="jabatan_saya" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($user['jabatan'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" name="edit_profil_saya" class="btn btn-primary btn-sm w-100 fw-bold">Simpan Nama</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 1. Verifikasi Setoran Berjenjang -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>Verifikasi Alur Setoran Kas: RT → RW → Kepala Dusun/Lurah (<?= namaBulan($blnPilih) ?> <?= $thnPilih ?>)</span>
                <form method="GET" class="d-flex gap-1">
                    <select name="bulan" class="form-select form-select-sm">
                        <?php for($b=1;$b<=12;$b++): ?>
                            <option value="<?= $b ?>" <?= $b==$blnPilih?'selected':'' ?>><?= namaBulan($b) ?></option>
                        <?php endfor; ?>
                    </select>
                    <input type="number" name="tahun" class="form-control form-control-sm" style="width:85px" value="<?= $thnPilih ?>">
                    <button class="btn btn-light btn-sm fw-bold">Cek</button>
                </form>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Wilayah</th>
                            <th class="text-end">Terkumpul di RT</th>
                            <th class="text-end">Sudah di RW</th>
                            <th class="text-end">Sudah di Kadus/Lurah</th>
                            <th class="text-center">Aksi Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($listSetor)): ?>
                            <tr><td colspan="5" class="text-center text-muted">Belum ada data setoran bulan ini.</td></tr>
                        <?php else: foreach ($listSetor as $s): ?>
                            <tr>
                                <td class="fw-bold">RT <?= htmlspecialchars((string)($s['rt'] ?? '')) ?></td>
                                <td class="text-end text-warning fw-bold"><?= rupiah($s['di_rt']) ?></td>
                                <td class="text-end text-primary fw-bold"><?= rupiah($s['di_rw']) ?></td>
                                <td class="text-end text-success fw-bold"><?= rupiah($s['di_kadus']) ?></td>
                                <td class="text-center">
                                    <?php if ($s['di_rt'] > 0): ?>
                                        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="verif_rw" value="<?= $s['rt'] ?>"><input type="hidden" name="bulan" value="<?= $blnPilih ?>"><input type="hidden" name="tahun" value="<?= $thnPilih ?>"><button type="submit" class="btn btn-primary btn-sm"> sudah diterima oleh RW?')">Terima Setoran ke RW</button></form>
                                    <?php endif; ?>
                                    <?php if ($s['di_rw'] > 0): ?>
                                        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="verif_kadus" value="<?= $s['rt'] ?>"><input type="hidden" name="bulan" value="<?= $blnPilih ?>"><input type="hidden" name="tahun" value="<?= $thnPilih ?>"><button type="submit" class="btn btn-success btn-sm"> sudah diterima Kadus/Lurah?')">Setor & Terima di Kadus</button></form>
                                    <?php endif; ?>
                                    <?php if ($s['di_rt'] == 0 && $s['di_rw'] == 0): ?>
                                        <span class="badge bg-success">Lunas Disetor ke Kadus/Lurah</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. Pengeluaran Kas & Penerima Bansos -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-danger text-white fw-bold">Input Pengeluaran Kas Rinci</div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data"><?= csrf_field() ?>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Tanggal Pengeluaran</label>
                                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Kategori</label>
                                    <select name="kategori" id="katSelect" class="form-select" onchange="toggleCustomKat()">
                                        <option value="Infrastruktur & Kerja Bakti">Infrastruktur & Kerja Bakti</option>
                                        <option value="Santunan Sosial & Kematian">Santunan Sosial & Kematian</option>
                                        <option value="Kebersihan & Penerangan Jalan">Kebersihan & Penerangan Jalan</option>
                                        <option value="Operasional Poskamling / Keamanan">Operasional Poskamling / Keamanan</option>
                                        <option value="Kegiatan Keamanan Lainnya">Kegiatan Keamanan Lainnya</option>
                                        <option value="PHBN">PHBN (Peringatan Hari Besar Nasional)</option>
                                        <option value="PHBI">PHBI (Peringatan Hari Besar Islam)</option>
                                        <option value="Guru Ngaji">Guru Ngaji</option>
                                        <option value="Kegiatan Musdus / Rapat Warga">Kegiatan Musdus / Rapat Warga</option>
                                        <option value="__CUSTOM__">+ Kategori Lainnya (Ketik Sendiri)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-2 d-none" id="wrapCustomKat">
                                <label class="form-label small fw-bold">Nama Kategori Baru</label>
                                <input type="text" name="kategori_custom" id="inputCustomKat" class="form-control" placeholder="Ketik nama kategori...">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Uraian Rinci Belanja / Penggunaan Dana</label>
                                <textarea name="uraian" class="form-control" rows="2" placeholder="Contoh: Honor guru ngaji / Pembelian konsumsi PHBI / Lampu poskamling" required></textarea>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Nominal Pengeluaran (Rp)</label>
                                    <input type="number" name="nominal" class="form-control" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Upload Foto Nota (Opsional)</label>
                                    <input type="file" name="bukti_foto" class="form-control" accept="image/*">
                                </div>
                            </div>
                            <button type="submit" name="simpan_pengeluaran" class="btn btn-danger w-100 fw-bold">Simpan Pengeluaran Kas</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-warning text-dark fw-bold">Input Warga Penerima Bantuan Sosial</div>
                    <div class="card-body">
                        <form method="POST"><?= csrf_field() ?>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Pilih Warga Penerima (Dari Data KK Aktif)</label>
                                <select name="nik_penerima" class="form-select" required>
                                    <option value="">-- Pilih Nama Warga / NIK --</option>
                                    <?php foreach ($listWarga as $w): ?>
                                        <option value="<?= $w['nik'] ?>">RT <?= $w['rt'] ?> - <?= htmlspecialchars((string)($w['nama_lengkap'] ?? '')) ?> (<?= $w['kategori_ekonomi'] ?> | NIK: <?= $w['nik'] ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Sumber Anggaran</label>
                                    <select name="sumber_dana" class="form-select">
                                        <option value="Dana Desa">1. Bersumber dari Dana Desa</option>
                                        <option value="Program Bansos Pusat/Daerah">2. Program Bansos Difasilitasi Desa</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Jenis Bantuan</label>
                                    <select name="jenis_bantuan" class="form-select">
                                        <optgroup label="1. Bersumber dari Dana Desa">
                                            <option value="BLT Dana Desa">BLT Dana Desa</option>
                                            <option value="Padat Karya Tunai Desa (PKTD)">Padat Karya Tunai Desa (PKTD)</option>
                                            <option value="Dukungan Usaha & Ekonomi Produktif">Dukungan Usaha & Ekonomi Produktif</option>
                                            <option value="Ketahanan Pangan & Kesehatan Dasar">Ketahanan Pangan & Kesehatan Dasar</option>
                                        </optgroup>
                                        <optgroup label="2. Program Bansos Difasilitasi Desa">
                                            <option value="PKH (Program Keluarga Harapan)">PKH (Program Keluarga Harapan)</option>
                                            <option value="BPNT / Bantuan Sembako">BPNT / Bantuan Sembako</option>
                                            <option value="PBI-JK / KIS PBI (BPJS Gratis)">PBI-JK / KIS PBI (BPJS Gratis)</option>
                                        </optgroup>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-8">
                                    <label class="form-label small fw-bold">Bentuk / Nominal Bantuan</label>
                                    <input type="text" name="keterangan_manfaat" class="form-control" placeholder="Misal: Tunai Rp 300.000/bln atau Beras 10 Kg" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-bold">Tahun</label>
                                    <input type="number" name="tahun_anggaran" class="form-control" value="<?= date('Y') ?>" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Alasan & Kriteria Kelayakan (Wajib Jelas agar Bebas Fitnah)</label>
                                <textarea name="kriteria_kelayakan" class="form-control" rows="2" placeholder="Contoh: Lansia tunggal tidak mampu bekerja, rumah bilik, dan belum pernah menerima PKH/BPNT" required></textarea>
                            </div>
                            <button type="submit" name="simpan_bansos" class="btn btn-warning w-100 fw-bold">Publikasikan Penerima Bansos</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Kelola Data KK & Anggota Keluarga -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-dark text-white fw-bold">Kelola Data KK & Anggota Keluarga (Input, Edit Status Pindah / Meninggal, Hapus)</div>
            <div class="card-body">
                <?php if ($kkEdit): ?>
                    <div class="alert alert-info border">
                        <h6 class="fw-bold">Edit KK: <?= htmlspecialchars((string)($kkEdit['no_kk'] ?? '')) ?></h6>
                        <form method="POST" class="row g-2"><?= csrf_field() ?>
                            <input type="hidden" name="edit_no_kk" value="<?= htmlspecialchars((string)($kkEdit['no_kk'] ?? '')) ?>">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Nama Kepala Keluarga</label>
                                <input type="text" name="edit_nama_kepala" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($kkEdit['nama_kepala'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">RT</label>
                                <input type="text" name="edit_rt" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($kkEdit['rt'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Alamat</label>
                                <input type="text" name="edit_alamat" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($kkEdit['alamat'] ?? '')) ?><div class="col-md-3"><label class="form-label small fw-bold">No. WhatsApp Kepala Keluarga</label><input type="text" name="edit_no_wa" class="form-control form-control-sm" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($kkEdit['no_wa'] ?? '') ?>"></div>" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Ekonomi</label>
                                <select name="edit_ekonomi" class="form-select form-select-sm">
                                    <?php foreach (['Mampu','Menengah','Kurang Mampu','Miskin Ekstrem'] as $ek): ?>
                                        <option value="<?= $ek ?>" <?= $kkEdit['kategori_ekonomi']==$ek?'selected':'' ?>><?= $ek ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Status Warga</label>
                                <select name="edit_status_warga" class="form-select form-select-sm">
                                    <?php foreach (['Aktif','Pindah','Meninggal'] as $sw): ?>
                                        <option value="<?= $sw ?>" <?= $kkEdit['status_warga']==$sw?'selected':'' ?>><?= $sw ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-bold">Keterangan Pindah / Meninggal / Catatan</label>
                                <input type="text" name="edit_ket_status" class="form-control form-control-sm" value="<?= htmlspecialchars($kkEdit['keterangan_status'] ?? '') ?>" placeholder="Contoh: Pindah ke luar kota / Meninggal tgl 12 Nov 2026">
                            </div>
                            <div class="col-md-4 d-flex align-items-end gap-2">
                                <button type="submit" name="update_kk" class="btn btn-primary btn-sm fw-bold">Simpan Perubahan</button>
                                <a href="admin.php" class="btn btn-secondary btn-sm">Batal</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <form method="POST" class="border rounded p-3 mb-4 bg-white"><?= csrf_field() ?>
                    <h6 class="fw-bold mb-2">+ Input KK Baru & Paket Anggota Keluarga</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">No. KK (16 digit)</label>
                            <input type="text" name="no_kk" class="form-control form-control-sm" maxlength="16" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Nama Kepala Keluarga</label>
                            <input type="text" name="nama_kepala" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold">Wilayah RT</label>
                            <input type="text" name="rt_kk" class="form-control form-control-sm" placeholder="Contoh: 015" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold">Ekonomi</label>
                            <select name="kategori_ekonomi" class="form-select form-select-sm">
                                <option value="Mampu">Mampu</option>
                                <option value="Menengah" selected>Menengah</option>
                                <option value="Kurang Mampu">Kurang Mampu</option>
                                <option value="Miskin Ekstrem">Miskin Ekstrem</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold">Status KK</label>
                            <select name="status_warga" class="form-select form-select-sm">
                                <option value="Aktif" selected>Aktif</option>
                                <option value="Pindah">Pindah</option>
                                <option value="Meninggal">Meninggal</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-bold">Alamat / Blok</label>
                            <input type="text" name="alamat" class="form-control form-control-sm" required><div class="col-md-3"><label class="form-label small fw-bold">No. WhatsApp Kepala Keluarga</label><input type="text" name="no_wa" class="form-control form-control-sm" placeholder="08xxxxxxxxxx"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Keterangan Status (Jika Pindah/Meninggal)</label>
                            <input type="text" name="keterangan_status" class="form-control form-control-sm" placeholder="Opsional">
                        </div>
                    </div>

                    <div class="small fw-bold mb-1">Anggota Keluarga dalam 1 KK:</div>
                    <div id="wadah-anggota-admin">
                        <div class="row g-2 mb-2">
                            <div class="col-md-3"><input type="text" name="nik[]" class="form-control form-control-sm" maxlength="16" placeholder="NIK (16 digit)" required></div>
                            <div class="col-md-3"><input type="text" name="nama_anggota[]" class="form-control form-control-sm" placeholder="Nama Lengkap" required></div>
                            <div class="col-md-2">
                                <select name="hubungan[]" class="form-select form-select-sm">
                                    <option value="Kepala Keluarga">Kepala Keluarga</option>
                                    <option value="Istri">Istri</option>
                                    <option value="Anak">Anak</option>
                                    <option value="Orang Tua">Orang Tua</option>
                                    <option value="Famili Lain">Famili Lain</option>
                                </select>
                            </div>
                            <div class="col-md-1">
                                <select name="jk[]" class="form-select form-select-sm"><option value="L">L</option><option value="P">P</option></select>
                            </div>
                            <div class="col-md-1"><input type="date" name="tgl_lahir[]" class="form-control form-control-sm"></div>
                            <div class="col-md-2"><input type="text" name="pekerjaan[]" class="form-control form-control-sm" placeholder="Pekerjaan"></div>
                        </div>
                    </div>
                    <button type="button" onclick="tambahAnggotaAdmin()" class="btn btn-outline-primary btn-sm me-2">+ Tambah Anggota</button>
                    <button type="submit" name="simpan_kk_admin" class="btn btn-dark btn-sm fw-bold">Simpan KK & Anggota</button>
                </form>

                <input type="text" id="cariKKAdmin" class="form-control form-control-sm mb-2" placeholder="Cari cepat nama kepala KK, No. KK, RT, atau anggota..." onkeyup="filterKKAdmin()">
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-bordered align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>RT / No. KK</th>
                                <th>Kepala Keluarga & Anggota</th>
                                <th>Status</th>
                                <th class="text-center">Aksi KK</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($listKKAll as $k):
                                $ang = $pdo->prepare("SELECT * FROM anggota_kk WHERE no_kk = ?");
                                $ang->execute([$k['no_kk']]);
                                $listAng = $ang->fetchAll();
                                $badgeSt = $k['status_warga']=='Aktif'?'bg-success':($k['status_warga']=='Pindah'?'bg-warning text-dark':'bg-danger');
                            ?>
                            <tr class="baris-kk-admin">
                                <td><b>RT <?= htmlspecialchars((string)($k['rt'] ?? '')) ?></b><br><span class="font-monospace"><?= htmlspecialchars((string)($k['no_kk'] ?? '')) ?></span></td>
                                <td>
                                    <b><?= htmlspecialchars((string)($k['nama_kepala'] ?? '')) ?></b> (<?= htmlspecialchars((string)($k['alamat'] ?? '')) ?>) - <span class="badge bg-light text-dark border"><?= $k['kategori_ekonomi'] ?></span>
                                    <?php if (!empty($k['keterangan_status'])): ?>
                                        <div class="text-danger fst-italic">Ket: <?= htmlspecialchars((string)($k['keterangan_status'] ?? '')) ?></div>
                                    <?php endif; ?>
                                    <ul class="mb-0 ps-3 mt-1">
                                        <?php foreach ($listAng as $a): ?>
                                            <li class="mb-1">
                                                <?= htmlspecialchars((string)($a['nama_lengkap'] ?? '')) ?> (<?= $a['hubungan'] ?> | NIK: <?= $a['nik'] ?>)
                                                <form method="POST" class="d-inline-flex align-items-center gap-1 ms-1"><?= csrf_field() ?>
                                                    <input type="hidden" name="ang_id_status" value="<?= $a['id'] ?>">
                                                    <select name="status_ang_baru" class="form-select form-select-sm py-0 px-1" style="width:auto;font-size:11px;">
                                                        <?php foreach (['Hidup','Pindah','Meninggal'] as $sh): ?>
                                                            <option value="<?= $sh ?>" <?= $a['status_hidup']==$sh?'selected':'' ?>><?= $sh ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" name="update_status_anggota" class="btn btn-outline-secondary btn-sm py-0 px-1" style="font-size:11px;">Set</button>
                                                </form>
                                                <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="hapus_anggota" value="<?= $a['id'] ?>"><button type="submit" class="text-danger ms-1">[x]</button></form>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                                <td><span class="badge <?= $badgeSt ?>"><?= $k['status_warga'] ?></span></td>
                                <td class="text-center">
                                    <a href="?edit_kk=<?= urlencode($k['no_kk']) ?>" class="btn btn-outline-primary btn-sm py-0 px-2 mb-1">Edit</a>
                                    <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="hapus_kk" value="<?= urlencode($k['no_kk']) ?>"><button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2"> beserta seluruh anggotanya?')">Hapus</button></form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 4. Daftar Petugas & Manajemen Akun -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-secondary text-white fw-bold">Daftar Petugas & Manajemen Akun</div>
            <div class="card-body">
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-bordered align-middle small mb-0">
                        <thead class="table-light">
                            <tr><th>Jabatan</th><th>Nama Petugas</th><th>Username</th><th>Wilayah RT</th><th class="text-center">Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($listUsers as $lu): ?>
                            <tr>
                                <td class="fw-bold"><?= htmlspecialchars((string)($lu['jabatan'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string)($lu['nama_lengkap'] ?? '')) ?></td>
                                <td class="font-monospace">@<?= htmlspecialchars((string)($lu['username'] ?? '')) ?></td>
                                <td><?= $lu['wilayah_rt'] ? 'RT '.htmlspecialchars((string)($lu['wilayah_rt'] ?? '')) : 'Wilayah RW/Dusun' ?></td>
                                <td class="text-center">
                                    <?php if ((int)$lu['id'] !== (int)$user['id']): ?>
                                        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="hapus_user" value="<?= $lu['id'] ?>"><button type="submit" class="btn btn-danger btn-sm py-0 px-2">?')">Hapus</button></form>
                                    <?php else: ?>
                                        <span class="text-muted">Akun Aktif</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="row g-4">
                    <div class="col-lg-6">
                        <h6 class="fw-bold">Tambah Akun Petugas RT Baru</h6>
                        <form method="POST" class="row g-2"><?= csrf_field() ?>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Nomor Wilayah RT</label>
                                <input type="text" name="rt_wilayah" class="form-control form-control-sm" placeholder="Contoh: 016" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Nama Ketua RT</label>
                                <input type="text" name="rt_nama" class="form-control form-control-sm" placeholder="Nama lengkap" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Username Login</label>
                                <input type="text" name="rt_username" class="form-control form-control-sm" placeholder="Contoh: rt016" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Password Awal</label>
                                <input type="password" name="rt_password" class="form-control form-control-sm" placeholder="Minimal 8 karakter" minlength="8" required>
                            </div>
                            <div class="col-12 mt-2">
                                <button type="submit" name="tambah_rt" class="btn btn-secondary btn-sm w-100 fw-bold">+ Tambah Akun RT</button>
                            </div>
                        </form>
                    </div>
                    <div class="col-lg-6">
                        <h6 class="fw-bold">Ganti Password Akun Petugas / Pimpinan</h6>
                        <form method="POST" class="row g-2"><?= csrf_field() ?>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Pilih Akun</label>
                                <select name="target_user_id" class="form-select form-select-sm" required>
                                    <?php foreach ($listUsers as $lu): ?>
                                        <option value="<?= $lu['id'] ?>"><?= htmlspecialchars((string)($lu['jabatan'] ?? '')) ?> - <?= htmlspecialchars((string)($lu['nama_lengkap'] ?? '')) ?> (@<?= htmlspecialchars((string)($lu['username'] ?? '')) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Password Baru</label>
                                <input type="password" name="pass_baru" class="form-control form-control-sm" placeholder="Masukkan password baru" required>
                            </div>
                            <div class="col-12 mt-2">
                                <button type="submit" name="ganti_pass" class="btn btn-outline-dark btn-sm w-100 fw-bold">Perbarui Password</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Upload Logo / Icon & Slideshow -->
        <div class="row g-4 mb-4">
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-info text-dark fw-bold">Logo Final Mendem</div>
                    <div class="card-body">
                        
                            <div class="text-center mb-3">
                                <img src="logo-final.png?v=mendem10" style="max-height: 90px;" class="img-thumbnail">
                            </div>
                        
                        
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-info text-dark fw-bold">Upload Foto Slideshow Kegiatan (Bergeser Tiap 4 Detik di Index)</div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data" class="row g-2 mb-3"><?= csrf_field() ?>
                            <div class="col-md-5">
                                <label class="form-label small fw-bold">Judul Kegiatan</label>
                                <input type="text" name="judul_slide" class="form-control form-control-sm" placeholder="Contoh: Kerja Bakti Bersih Dusun" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Tanggal Kegiatan</label>
                                <input type="date" name="tgl_slide" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Foto (Bisa Pilih Banyak)</label>
                                <input type="file" name="foto_slide[]" class="form-control form-control-sm" accept="image/*" multiple required>
                            </div>
                            <div class="col-md-9">
                                <input type="text" name="ket_slide" class="form-control form-control-sm" placeholder="Keterangan singkat kegiatan...">
                            </div>
                            <div class="col-md-3">
                                <button type="submit" name="upload_slide" class="btn btn-primary btn-sm w-100 fw-bold">+ Upload Slideshow</button>
                            </div>
                        </form>

                        <div class="row g-2" style="max-height: 190px; overflow-y: auto;">
                            <?php foreach ($listSlides as $sl): ?>
                                <div class="col-6 col-md-3">
                                    <div class="border rounded p-1 bg-white text-center">
                                        <img src="uploads/slideshow/<?= htmlspecialchars((string)($sl['foto_file'] ?? '')) ?>" style="height: 65px; width: 100%; object-fit: cover;" class="rounded mb-1">
                                        <div class="small text-truncate fw-semibold"><?= htmlspecialchars((string)($sl['judul'] ?? '')) ?></div>
                                        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="hapus_slide" value="<?= $sl['id'] ?>"><button type="submit" class="text-danger small">Hapus</button></form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. Pengaturan Wilayah, Pejabat, Running Text, Slogan, Footer & Credit (Manual) -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white fw-bold">Pengaturan Wilayah, Pejabat, Running Text, Slogan, Footer & Credit</div>
            <div class="card-body">
                <form method="POST" class="row g-2"><?= csrf_field() ?>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Nama Desa / Kelurahan</label>
                        <input type="text" name="nama_desa" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($cfg['nama_desa'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Nama Dusun / Wilayah RW</label>
                        <input type="text" name="nama_dusun" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($cfg['nama_dusun'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Nominal Iuran Default / KK (Rp)</label>
                        <input type="number" name="nominal_iuran_default" class="form-control form-control-sm" value="<?= $cfg['nominal_iuran_default'] ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Alamat Kantor Dusun / Desa</label>
                        <input type="text" name="alamat_kantor" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($cfg['alamat_kantor'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Nama Ketua RW (Penandatangan)</label>
                        <input type="text" name="nama_rw" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($cfg['nama_rw'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Nama Kepala Dusun / Lurah (Penandatangan)</label>
                        <input type="text" name="nama_kadus" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($cfg['nama_kadus'] ?? '')) ?>" required>
                    </div>

                    <div class="col-12 mt-2">
                        <label class="form-label small fw-bold">Teks Running Text (Berjalan Lambat di Atas Slideshow)</label>
                        <textarea name="running_text" class="form-control form-control-sm" rows="2" placeholder="Ketik pengumuman atau informasi berjalan untuk warga..."><?= htmlspecialchars($cfg['running_text'] ?? '') ?></textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Slogan / Badge Portal (Manual)</label>
                        <input type="text" name="slogan_teks" class="form-control form-control-sm" value="<?= htmlspecialchars($cfg['slogan_teks'] ?? '') ?>" placeholder="Contoh: KAS TERBUKA, WARGA PERCAYA">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Teks Footer (Manual)</label>
                        <input type="text" name="footer_teks" class="form-control form-control-sm" value="<?= htmlspecialchars($cfg['footer_teks'] ?? '') ?>" placeholder="Contoh: Hak Cipta Pemerintah Dusun / Desa">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Teks Credit (Manual)</label>
                        <input type="text" name="credit_teks" class="form-control form-control-sm" value="<?= htmlspecialchars($cfg['credit_teks'] ?? '') ?>" placeholder="Contoh: Tim Pengabdian / Pengelola Sistem">
                    </div>

                    <div class="col-12 mt-3">
                        <button type="submit" name="simpan_pengaturan" class="btn btn-dark fw-bold">Simpan Semua Pengaturan</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleCustomKat() {
    const sel = document.getElementById('katSelect').value;
    const wrap = document.getElementById('wrapCustomKat');
    const inp = document.getElementById('inputCustomKat');
    if (sel === '__CUSTOM__') {
        wrap.classList.remove('d-none');
        inp.required = true;
    } else {
        wrap.classList.add('d-none');
        inp.required = false;
    }
}

function tambahAnggotaAdmin() {
    const html = `
    <div class="row g-2 mb-2">
        <div class="col-md-3"><input type="text" name="nik[]" class="form-control form-control-sm" maxlength="16" placeholder="NIK (16 digit)"></div>
        <div class="col-md-3"><input type="text" name="nama_anggota[]" class="form-control form-control-sm" placeholder="Nama Lengkap"></div>
        <div class="col-md-2">
            <select name="hubungan[]" class="form-select form-select-sm">
                <option value="Istri">Istri</option>
                <option value="Anak" selected>Anak</option>
                <option value="Orang Tua">Orang Tua</option>
                <option value="Famili Lain">Famili Lain</option>
            </select>
        </div>
        <div class="col-md-1"><select name="jk[]" class="form-select form-select-sm"><option value="L">L</option><option value="P">P</option></select></div>
        <div class="col-md-1"><input type="date" name="tgl_lahir[]" class="form-control form-control-sm"></div>
        <div class="col-md-2"><input type="text" name="pekerjaan[]" class="form-control form-control-sm" placeholder="Pekerjaan"></div>
    </div>`;
    document.getElementById('wadah-anggota-admin').insertAdjacentHTML('beforeend', html);
}

function filterKKAdmin() {
    const q = document.getElementById('cariKKAdmin').value.toLowerCase();
    document.querySelectorAll('.baris-kk-admin').forEach(tr => {
        tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
}
</script>
<?php include __DIR__.'/statistik_rt.php';?><footer style="text-align:center;padding:24px 16px;color:#456"><div><small><em>Created by Cyber 004</em></small></div></footer><script src="app.js?v=20261219l" defer></script><script src="shell.js?v=audit20261220"></script><script src="drawer.js?v=20261216menu53"></script><script>(function(){var L=[["Dashboard Kadus","admin.php"],["Verifikasi Setoran","verifikasi.php"],["Media & Galeri","media.php"],["Pemasukan / Iuran","pemasukan.php"],["Pengeluaran","pengeluaran.php"],["Laporan Kas","laporan_desa.php"],["Statistik RT","statistik_rt.php"],["Koreksi & Batal","koreksi.php"],["Data KK","kk.php"],["Data Penduduk","anggota.php"],["Kelola Bansos","bansos.php"],["Rekomendasi","rekomendasi.php"],["Kartu","kartu.php"],["WhatsApp","whatsapp.php"],["QRIS Donasi","qris.php"],["Jadwal Salat","salat.php"],["Murotal Al-Quran","murotal.php"],["Fitur","fitur.php"],["Cetak Musdus","cetak_musdus.php"],["Akun","akun.php"],["Profil","profil.php"],["Pengaturan","pengaturan.php"],["Backup","backup.php"],["Keamanan","keamanan.php"],["Sistem","sistem.php"],["Panel RT","rt.php"],["Beranda","index.php"],["Logout","logout.php"]];function panel(){var p=document.getElementById("menu-admin");if(p)return p;p=document.createElement("nav");p.id="menu-admin";p.style.cssText="position:fixed;top:64px;left:8px;width:min(88vw,340px);max-height:calc(100dvh - 80px);overflow:auto;background:var(--surface);color:#fff;z-index:999999;border-radius:16px;padding:14px;box-shadow:0 20px 60px rgba(0,0,0,.6);display:none";p.innerHTML="<b>MENU ADMIN</b>"+L.map(function(x){return '<a href="'+x[1]+'" style="display:block;color:var(--text);text-decoration:none;padding:11px 12px;border-radius:10px;font-weight:600">'+x[0]+"</a>"}).join("");document.body.appendChild(p);return p}document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("button");if(b&&b.textContent.indexOf("MENU")>=0){var p=panel();p.style.display=p.style.display==="block"?"none":"block"}},true);})();
</script><script src="menu_inline.js?v=20261216menu53"></script></body>
  <style>.kpi-card,.kpi-card *{color:#eaf4ff!important}.kpi-card strong{color:#f4c542!important}</style><button id="shell-menu" style="position:fixed;top:10px;left:10px;z-index:9999;background:#f4c542;color:#081827;font-weight:800;padding:10px 14px;border-radius:10px">☰ MENU</button><nav id="shell-sidebar" style="display:none;position:fixed;top:58px;left:10px;right:10px;z-index:9998;background:var(--surface);border:1px solid #f4c542;border-radius:12px;padding:12px;columns:2"><a style="display:block;color:#eaf4ff;padding:8px" href="admin.php">Dashboard</a><a style="display:block;color:#eaf4ff;padding:8px" href="kk.php">Input KK</a><a style="display:block;color:#eaf4ff;padding:8px" href="anggota.php">Data Penduduk</a><a style="display:block;color:#eaf4ff;padding:8px" href="verifikasi.php">Verifikasi</a><a style="display:block;color:#eaf4ff;padding:8px" href="pemasukan.php">Pemasukan</a><a style="display:block;color:#eaf4ff;padding:8px" href="pengeluaran.php">Pengeluaran</a><a style="display:block;color:#eaf4ff;padding:8px" href="bansos.php">Bansos</a><a style="display:block;color:#eaf4ff;padding:8px" href="media.php">Media</a><a style="display:block;color:#eaf4ff;padding:8px" href="qris.php">QRIS</a><a style="display:block;color:#eaf4ff;padding:8px" href="salat.php">Salat</a><a style="display:block;color:#eaf4ff;padding:8px" href="fitur.php">Fitur Lengkap</a><a style="display:block;color:#eaf4ff;padding:8px" href="akun.php">Akun</a><a style="display:block;color:#eaf4ff;padding:8px" href="pusat.php">Pusat Layanan</a><a style="display:block;color:#eaf4ff;padding:8px" href="index.php">Portal</a><a style="display:block;color:#eaf4ff;padding:8px" href="tv.php">TV</a><a style="display:block;color:#eaf4ff;padding:8px" href="logout.php">Logout</a></nav><script>document.getElementById('shell-menu').onclick=function(){var n=document.getElementById('shell-sidebar');n.style.display=n.style.display==='none'?'block':'none';this.setAttribute('aria-expanded',n.style.display!=='none');};</script>
</html>

<script src="shell.js?v=audit20261220"></script>
