<?php
require_once 'config.php';
require_once __DIR__.'/keamanan.php';

$cfg = $pdo->query("SELECT * FROM pengaturan WHERE id = 1")->fetch();
$tahunPilih = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
$bulanPilih = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('n');

$listSlides = $pdo->query("SELECT * FROM slideshow_kegiatan WHERE COALESCE(tampil,1)=1 ORDER BY urutan ASC,tanggal_kegiatan DESC,id DESC")->fetchAll();

// Ringkasan Kependudukan KK
$jmlKKAktif     = (int)$pdo->query("SELECT COUNT(*) FROM kk WHERE status_warga='Aktif'")->fetchColumn();
$jmlKKPindah    = (int)$pdo->query("SELECT COUNT(*) FROM kk WHERE status_warga='Pindah'")->fetchColumn();
$jmlKKMeninggal = (int)$pdo->query("SELECT COUNT(*) FROM kk WHERE status_warga='Meninggal'")->fetchColumn();

$totalMasukAll  = (int)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas")->fetchColumn();
$totalKeluarAll = (int)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM pengeluaran")->fetchColumn();
$saldoKas       = $totalMasukAll - $totalKeluarAll;

$danaDiRT    = (int)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE tahun=$tahunPilih AND status_setor='Di RT'")->fetchColumn();
$danaDiRW    = (int)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE tahun=$tahunPilih AND status_setor='Disetor ke RW'")->fetchColumn();
$danaDiKadus = (int)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE tahun=$tahunPilih AND status_setor='Diterima Kadus/Lurah'")->fetchColumn();

$masukBulanan  = array_fill(1, 12, 0);
$keluarBulanan = array_fill(1, 12, 0);

$qMasuk = $pdo->prepare("SELECT bulan, SUM(nominal) as total FROM iuran_kas WHERE tahun = ? GROUP BY bulan");
$qMasuk->execute([$tahunPilih]);
foreach ($qMasuk as $r) $masukBulanan[(int)$r['bulan']] = (int)$r['total'];

$qKeluar = $pdo->prepare("SELECT MONTH(tanggal) as bln, SUM(nominal) as total FROM pengeluaran WHERE YEAR(tanggal) = ? GROUP BY MONTH(tanggal)");
$qKeluar->execute([$tahunPilih]);
foreach ($qKeluar as $r) $keluarBulanan[(int)$r['bln']] = (int)$r['total'];

$saldoKumulatifBulanan = [];
$runningSaldo = 0;
for ($b = 1; $b <= 12; $b++) {
    $runningSaldo += ($masukBulanan[$b] - $keluarBulanan[$b]);
    $saldoKumulatifBulanan[] = $runningSaldo;
}

$qKat = $pdo->prepare("SELECT kategori, SUM(nominal) as total FROM pengeluaran WHERE YEAR(tanggal) = ? GROUP BY kategori ORDER BY total DESC");
$qKat->execute([$tahunPilih]);
$katLabels = [];
$katTotals = [];
foreach ($qKat as $qk) {
    $katLabels[] = $qk['kategori'];
    $katTotals[] = (int)$qk['total'];
}
if (empty($katLabels)) {
    $katLabels = ['Belum Ada Pengeluaran'];
    $katTotals = [1];
}

$masukTriwulan = [
    $masukBulanan[1] + $masukBulanan[2] + $masukBulanan[3],
    $masukBulanan[4] + $masukBulanan[5] + $masukBulanan[6],
    $masukBulanan[7] + $masukBulanan[8] + $masukBulanan[9],
    $masukBulanan[10] + $masukBulanan[11] + $masukBulanan[12],
];
$keluarTriwulan = [
    $keluarBulanan[1] + $keluarBulanan[2] + $keluarBulanan[3],
    $keluarBulanan[4] + $keluarBulanan[5] + $keluarBulanan[6],
    $keluarBulanan[7] + $keluarBulanan[8] + $keluarBulanan[9],
    $keluarBulanan[10] + $keluarBulanan[11] + $keluarBulanan[12],
];

$tahunLabels = [];
$masukTahunan = [];
$keluarTahunan = [];
for ($t = $tahunPilih - 4; $t <= $tahunPilih; $t++) {
    $tahunLabels[] = (string)$t;
    $masukTahunan[]  = (int)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE tahun=$t")->fetchColumn();
    $keluarTahunan[] = (int)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM pengeluaran WHERE YEAR(tanggal)=$t")->fetchColumn();
}

$rekapRT = $pdo->prepare("
    SELECT k.rt,
           COUNT(DISTINCT k.no_kk) as jml_kk,
           COUNT(i.id) as kk_bayar,
           COALESCE(SUM(i.nominal),0) as total_pungutan,
           COALESCE(SUM(CASE WHEN i.status_setor='Di RT' THEN i.nominal ELSE 0 END),0) as posisi_rt,
           COALESCE(SUM(CASE WHEN i.status_setor='Disetor ke RW' THEN i.nominal ELSE 0 END),0) as posisi_rw,
           COALESCE(SUM(CASE WHEN i.status_setor='Diterima Kadus/Lurah' THEN i.nominal ELSE 0 END),0) as posisi_kadus
    FROM kk k
    LEFT JOIN iuran_kas i ON k.no_kk = i.no_kk AND i.bulan = ? AND i.tahun = ?
    GROUP BY LPAD(CAST(k.rt AS UNSIGNED),3,'0') ORDER BY LPAD(CAST(k.rt AS UNSIGNED),3,'0') ASC
");
$rekapRT->execute([$bulanPilih, $tahunPilih]);
$listRekapRT = $rekapRT->fetchAll();

$cariKK = trim($_GET['cari_kk'] ?? '');
$stmtWargaIuran = $pdo->prepare("
    SELECT k.no_kk, k.nama_kepala, k.rt, k.kategori_ekonomi, k.status_warga, k.keterangan_status,
           i.nominal, i.tanggal_bayar, i.status_setor
    FROM kk k
    LEFT JOIN iuran_kas i ON k.no_kk = i.no_kk AND i.bulan = ? AND i.tahun = ?
    WHERE (? = '' OR k.nama_kepala LIKE ? OR k.no_kk LIKE ? OR k.rt LIKE ?)
    ORDER BY k.rt ASC, k.nama_kepala ASC
");
$stmtWargaIuran->execute([$bulanPilih, $tahunPilih, $cariKK, "%$cariKK%", "%$cariKK%", "%$cariKK%"]);
$listWargaIuran = $stmtWargaIuran->fetchAll();

$stmtKeluarList = $pdo->prepare("SELECT * FROM pengeluaran WHERE YEAR(tanggal) = ? ORDER BY tanggal DESC, id DESC");
$stmtKeluarList->execute([$tahunPilih]);
$listPengeluaran = $stmtKeluarList->fetchAll();

$cariBansos = trim($_GET['cari_bansos'] ?? '');
$filterJenis = trim($_GET['jenis_bansos'] ?? '');
$sqlBansos = "SELECT b.*, k.alamat FROM bansos b JOIN kk k ON b.no_kk = k.no_kk WHERE 1=1";
$paramsBansos = [];
if ($cariBansos !== '') {
    $sqlBansos .= " AND (b.nama_penerima LIKE ? OR b.rt LIKE ? OR b.kriteria_kelayakan LIKE ?)";
    $paramsBansos[] = "%$cariBansos%";
    $paramsBansos[] = "%$cariBansos%";
    $paramsBansos[] = "%$cariBansos%";
}
if ($filterJenis !== '') {
    $sqlBansos .= " AND b.jenis_bantuan = ?";
    $paramsBansos[] = $filterJenis;
}
$sqlBansos .= " ORDER BY b.rt ASC, b.nama_penerima ASC";
$stmtBansos = $pdo->prepare($sqlBansos);
$stmtBansos->execute($paramsBansos);
$listBansos = $stmtBansos->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="Transparansi kas dan bantuan sosial warga Dusun Mendem."><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Transparansi Kas & Bansos - <?= htmlspecialchars((string)($cfg['nama_dusun'] ?? '')) ?></title>
    <link href="assets/bootstrap.min.css?v=8" rel="stylesheet">
    <script defer src="assets/chart.umd.js?v=8"></script>
    <style>
        .hero-banner { background: linear-gradient(135deg, #12263f 0%, #24507e 100%); color: white; }
        .card-stat { border-left: 4px solid; }
        .slide-img { height: 340px; object-fit: cover; width: 100%; }
        @media (max-width: 768px) {
            .slide-img { height: 220px; }
            .carousel-caption h5 { font-size: 0.95rem; }
            .carousel-caption p { font-size: 0.75rem; }
        }
        /* Running Text Lambat di Atas Slideshow */
        .running-wrap {
            background: #111827;
            color: #fbbf24;
            overflow: hidden;
            white-space: nowrap;
            border-bottom: 2px solid #f59e0b;
            padding: 6px 0;
        }
        .running-track {
            display: inline-block;
            padding-left: 100%;
            animation: jalanLambat 36s linear infinite;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .running-wrap:hover .running-track {
            animation-play-state: paused;
        }
        @keyframes jalanLambat {
            0% { transform: translate3d(0, 0, 0); }
            100% { transform: translate3d(-100%, 0, 0); }
        }
    </style>
<style>html{scroll-padding-top:90px}table{display:block;overflow-x:auto;-webkit-overflow-scrolling:touch}th,td{white-space:nowrap}@media(max-width:640px){body{font-size:15px}.btn,button{min-height:40px}}</style><link rel=icon href=logo-final.png?v=mendem10 type=image/svg+xml><link rel=stylesheet href=assets/polish.css?v=20261214alert><link rel="stylesheet" href="app.css?v=20261216menu53"><meta name="theme-color" content="#12263f"><link rel="icon" type="image/png" href="logo-final.png?v=mendem10"><link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png?v=mendem10"><link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=mendem10"><link rel="manifest" href="manifest.webmanifest?v=mendem10"></head><body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <img src="logo-final.png?v=mendem10" height="30" alt="Logo Dusun Mendem" class="rounded">
            <span><?= htmlspecialchars((string)($cfg['nama_desa'] ?? '')) ?></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link active" href="#analitik">Analitik Kas</a></li>
                <li class="nav-item"><a class="nav-link" href="#setoran-rt">Alur Setoran</a></li>
                <li class="nav-item"><a class="nav-link" href="#cek-kk">Cek Iuran KK</a></li>
                <li class="nav-item"><a class="nav-link" href="#pengeluaran">Pengeluaran</a></li>
                <li class="nav-item"><a class="nav-link text-warning fw-semibold" href="#bansos">Penerima Bansos</a></li>
            </ul>
            <div class="d-flex gap-2 mt-2 mt-lg-0">
                <a href="login.php" class="btn-login">🔐 Login Petugas</a>
            </div>
        </div>
    </div>
</nav>

<!-- Running Text Berjalan Lambat di Atas Slideshow -->
<?php if (!empty($cfg['running_text'])): ?>
<div class="running-wrap" title="Arahkan kursor untuk menjeda teks">
    <div class="running-track"><?= htmlspecialchars((string)($cfg['running_text'] ?? '')) ?></div>
</div>
<?php endif; ?>

<!-- Slideshow Kegiatan (Bergeser Otomatis Tiap 4 Detik) -->
<div id="carouselKegiatan" class="carousel slide shadow-sm" data-bs-ride="carousel" data-bs-interval="4000">
    <div class="carousel-indicators">
        <?php foreach ($listSlides as $idx => $s): ?>
            <button type="button" data-bs-target="#carouselKegiatan" data-bs-slide-to="<?= $idx ?>" class="<?= $idx===0?'active':'' ?>"></button>
        <?php endforeach; ?>
    </div>
    <div class="carousel-inner">
        <?php foreach ($listSlides as $idx => $s): ?>
            <div class="carousel-item <?= $idx===0?'active':'' ?>" data-bs-interval="4000">
                <img src="uploads/slideshow/<?= htmlspecialchars((string)($s['foto_file'] ?? '')) ?>" class="d-block slide-img" loading="lazy" decoding="async" alt="<?= htmlspecialchars(trim((string)($s['judul']??''))!==''?$s['judul']:'Kegiatan Warga Mendem') ?>">
                <div class="carousel-caption d-block bg-dark bg-opacity-75 rounded p-2 px-3">
                    <h5 class="fw-bold mb-1"><?= htmlspecialchars(trim((string)($s['judul']??''))!==''?$s['judul']:'Kegiatan Warga Mendem') ?></h5>
                    <p class="small mb-0"><?= htmlspecialchars(trim((string)($s['keterangan']??''))!==''?$s['keterangan']:'Dokumentasi kegiatan warga Dusun Mendem') ?> <?= !empty($s['tanggal_kegiatan']) ? '('.date('d/m/Y', strtotime($s['tanggal_kegiatan'])).')' : '' ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#carouselKegiatan" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#carouselKegiatan" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
    </button>
</div>

<!-- Header Identitas Dusun, Slogan Manual & Tombol Cetak -->
<div class="hero-banner py-3 mb-4 shadow-sm">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <span class="badge bg-warning text-dark mb-1"><?= htmlspecialchars($cfg['slogan_teks'] ?: 'PORTAL TRANSPARANSI PUBLIK WARGA') ?></span>
                <h3 class="fw-bold mb-1"><?= htmlspecialchars((string)($cfg['nama_dusun'] ?? '')) ?> — <?= htmlspecialchars((string)($cfg['nama_desa'] ?? '')) ?></h3>
                <p class="mb-0 small opacity-75"><?= htmlspecialchars(str_contains((string)($cfg['alamat_kantor']??''),'Ponorogo')?'Dusun Mendem, Desa Panaragan, Kecamatan Cikoneng, Kabupaten Ciamis':(string)($cfg['alamat_kantor']??'')) ?></p>
            </div>
            <div class="col-md-4 text-md-end mt-2 mt-md-0">
                <div class="btn-group">
                    <a href="cetak_musdus.php?bulan=<?= $bulanPilih ?>&tahun=<?= $tahunPilih ?>" target="_blank" class="btn btn-light btn-sm fw-bold">Cetak PDF Musdus</a>
                    <a href="cetak_musdus.php?bulan=<?= $bulanPilih ?>&tahun=<?= $tahunPilih ?>&export=excel" class="btn btn-success btn-sm fw-bold">Export Excel (.xls)</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">
    <form method="GET" class="row g-2 align-items-center mb-4 bg-white p-3 rounded shadow-sm">
        <?php /*MENDEM-HOME-SLIDE*/ try{$hs=$pdo->query("SELECT judul,keterangan,foto_file FROM slideshow_kegiatan WHERE tampil=1 ORDER BY urutan ASC,tanggal_kegiatan DESC,id DESC LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$hs=[];} if($hs){echo '<section class="card mendem-home-slide"><h2>📸 Galeri Kegiatan Dusun</h2><div class="gal">';foreach($hs as $r){echo '<figure><img src="uploads/slideshow/'.htmlspecialchars($r['foto_file']).'" alt="'.htmlspecialchars($r['judul']).'"><figcaption><b>'.htmlspecialchars($r['judul']).'</b> '.htmlspecialchars($r['keterangan']??'').'</figcaption></figure>';}echo '</div></section>';} ?>
</form>
    <?php require_once __DIR__.'/layanan_warga.php'; lw_ensure_tables($pdo); $lwStats=lw_balita_stats($pdo); $lwNext=lw_posyandu_upcoming($pdo,1); $lwNext=$lwNext?$lwNext[0]:null; $lwMalam=lw_ronda_malam_ini($pdo); ?>
<style>.mendem-layanan{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin:22px 0}.mendem-layanan article{background:linear-gradient(145deg,#123c2a,#102a43);border:1px solid #ffffff2a;border-radius:20px;padding:22px;box-shadow:0 14px 34px #0006;color:#e5f4ec}.mendem-layanan h2{color:#ffd166;margin:6px 0 10px;font-size:clamp(24px,4vw,34px)}.mendem-layanan p{line-height:1.65;color:#dbeafe}.mendem-layanan .angka{font-size:42px;font-weight:900;color:#fff;line-height:1}.mendem-layanan .label{display:inline-block;background:#15803d;color:#fff;border-radius:999px;padding:4px 11px;font-weight:900;font-size:13px}.mendem-layanan .tombol{display:inline-block;margin-top:12px;background:#15803d;color:#fff!important;text-decoration:none;border-radius:999px;padding:11px 18px;font-weight:900}.mendem-layanan ul{margin:10px 0;padding-left:20px;line-height:1.75;color:#dbeafe}</style>
<section class="mendem-layanan" aria-label="Posyandu Balita dan Jadwal Ronda">
<article><span class="label">KESEHATAN BALITA</span><h2>👶 Posyandu Balita</h2><div class="angka"><?=number_format($lwStats['total'],0,',','.')?> <small style="font-size:18px">balita</small></div><p>RT 015: <strong><?=$lwStats['per_rt']['015']?></strong> · RT 016: <strong><?=$lwStats['per_rt']['016']?></strong> · RT 017: <strong><?=$lwStats['per_rt']['017']?></strong><br><?php if($lwNext): ?>Jadwal berikutnya: <strong><?=lw_h(lw_tanggal_id($lwNext['tanggal']))?></strong>, <?=lw_h(lw_jam($lwNext['jam_mulai'],$lwNext['jam_selesai']))?><?php if($lwNext['tempat']): ?> di <?=lw_h($lwNext['tempat'])?><?php endif; ?>.<?php else: ?>Jadwal berikutnya <strong>belum diumumkan</strong> kader posyandu.<?php endif; ?></p><a class="tombol" href="posyandu.php">Lihat Posyandu Balita →</a></article>
<article><span class="label">KEAMANAN LINGKUNGAN</span><h2>🛡️ Jadwal Ronda per RT</h2><p><strong>Malam ini — <?=lw_h(lw_hari_ini())?></strong></p><ul><?php foreach($lwMalam as $lwRt=>$lwRows): ?><li>RT <?=lw_h($lwRt)?>: <?php if($lwRows): ?><?=lw_h(implode('; ',array_map(function($r){return $r['petugas']?:'Petugas belum ditulis';},$lwRows)))?><?php else: ?><span style="color:#fde68a">belum diisi</span><?php endif; ?></li><?php endforeach; ?></ul><a class="tombol" href="ronda.php">Lihat Jadwal Ronda →</a></article>
</section>
<div id="cek-kk" class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold">Cek Status Pembayaran Kas Warga (<?= namaBulan($bulanPilih) ?> <?= $tahunPilih ?>)</span>
            <form method="GET" action="#cek-kk" class="d-flex gap-2">
                <input type="hidden" name="bulan" value="<?= $bulanPilih ?>">
                <input type="hidden" name="tahun" value="<?= $tahunPilih ?>">
                <input type="text" name="cari_kk" class="form-control form-control-sm" placeholder="Cari nama kepala KK / RT..." value="<?= htmlspecialchars((string)($cariKK ?? '')) ?>">
                <button class="btn btn-primary btn-sm">Cari</button>
            </form>
        </div>
        <div class="card-body table-responsive" style="max-height: 360px; overflow-y: auto;">
            <table class="table table-sm table-bordered table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>RT</th>
                        <th>No. KK</th>
                        <th>Kepala Keluarga</th>
                        <th>Kondisi & Status</th>
                        <th class="text-end">Nominal</th>
                        <th class="text-center">Status Bulan Ini</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($listWargaIuran)): ?>
                        <tr><td colspan="6" class="text-center text-muted">Data KK tidak ditemukan.</td></tr>
                    <?php else: foreach ($listWargaIuran as $wi):
                        $sudahCatat = ($wi['nominal'] !== null);
                    ?>
                        <tr>
                            <td class="text-center fw-bold">RT <?= htmlspecialchars((string)($wi['rt'] ?? '')) ?></td>
                            <td class="font-monospace"><?= maskNomor($wi['no_kk']) ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars((string)($wi['nama_kepala'] ?? '')) ?></td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= htmlspecialchars((string)($wi['kategori_ekonomi'] ?? '')) ?></span>
                                <?php if ($wi['status_warga'] !== 'Aktif'): ?>
                                    <span class="badge bg-danger"><?= htmlspecialchars((string)($wi['status_warga'] ?? '')) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-bold"><?= $sudahCatat ? rupiah($wi['nominal']) : '-' ?></td>
                            <td class="text-center">
                                <?php if ($sudahCatat): ?>
                                    <span class="badge bg-success">Sudah Bayar ke RT<?php if (($wi['status_setor'] ?? '') !== 'Di RT' && !empty($wi['status_setor'])): ?> (<?= htmlspecialchars((string)$wi['status_setor']) ?>)<?php endif; ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Belum Bayar</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<form method="GET" class="row g-2 align-items-center mb-4 bg-white p-3 rounded shadow-sm">
<div class="col-12 col-sm-auto fw-bold text-secondary">Filter Periode Laporan:</div>
        <div class="col-6 col-sm-auto">
            <select name="bulan" class="form-select form-select-sm">
                <?php for($b=1;$b<=12;$b++): ?>
                    <option value="<?= $b ?>" <?= $b==$bulanPilih?'selected':'' ?>><?= namaBulan($b) ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-6 col-sm-auto">
            <select name="tahun" class="form-select form-select-sm">
                <?php for($t=date('Y')-2;$t<=date('Y')+1;$t++): ?>
                    <option value="<?= $t ?>" <?= $t==$tahunPilih?'selected':'' ?>>Tahun <?= $t ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-12 col-sm-auto"><button type="submit" class="btn btn-primary btn-sm w-100">Tampilkan</button></div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm border-0 card-stat h-100" style="border-color: #24507e !important;">
                <div class="card-body">
                    <small class="text-muted fw-bold">TOTAL PEMASUKAN KAS (KUMULATIF)</small>
                    <h4 class="fw-bold text-success mt-1 mb-0"><?= rupiah($totalMasukAll) ?></h4>
                    <small class="text-muted">Akumulasi pungutan warga</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 card-stat h-100" style="border-color: #dc3545 !important;">
                <div class="card-body">
                    <small class="text-muted fw-bold">TOTAL PENGELUARAN KAS (KUMULATIF)</small>
                    <h4 class="fw-bold text-danger mt-1 mb-0"><?= rupiah($totalKeluarAll) ?></h4>
                    <small class="text-muted">Belanja operasional & sosial</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 card-stat h-100" style="border-color: #0d6efd !important;">
                <div class="card-body">
                    <small class="text-muted fw-bold">SALDO KAS KUMULATIF SAAT INI</small>
                    <h4 class="fw-bold text-primary mt-1 mb-0"><?= rupiah($saldoKas) ?></h4>
                    <small class="text-muted">KK Aktif: <b><?= $jmlKKAktif ?></b> | Pindah: <b><?= $jmlKKPindah ?></b> | Wafat: <b><?= $jmlKKMeninggal ?></b></small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 card-stat h-100" style="border-color: #fd7e14 !important;">
                <div class="card-body">
                    <small class="text-muted fw-bold">POSISI DANA TAHUN <?= $tahunPilih ?></small>
                    <div class="small mt-1">
                        <div>Di RT: <b><?= rupiah($danaDiRT) ?></b></div>
                        <div>Di RW: <b><?= rupiah($danaDiRW) ?></b></div>
                        <div class="text-success">Di Kadus/Lurah: <b><?= rupiah($danaDiKadus) ?></b></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php $mp=$pdo->prepare("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE bulan=? AND tahun=?"); $mp->execute([$bulanPilih,$tahunPilih]); $masukPeriode=$mp->fetchColumn(); $kp=$pdo->prepare("SELECT COALESCE(SUM(nominal),0) FROM pengeluaran WHERE MONTH(tanggal)=? AND YEAR(tanggal)=?"); $kp->execute([$bulanPilih,$tahunPilih]); $keluarPeriode=$kp->fetchColumn(); ?><div class="alert alert-info text-center">Periode terpilih: pemasukan <strong><?= rupiah($masukPeriode) ?></strong> &middot; pengeluaran <strong><?= rupiah($keluarPeriode) ?></strong> (kartu di atas adalah kumulatif)</div><div id="analitik" class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold">Analitik Pemasukan & Pengeluaran Kas Warga</span>
            <ul class="nav nav-pills nav-sm" role="tablist">
                <li class="nav-item"><button class="nav-link active py-1 px-3" data-bs-toggle="pill" data-bs-target="#tab-bulanan" type="button">Bulanan (<?= $tahunPilih ?>)</button></li>
                <li class="nav-item"><button class="nav-link py-1 px-3" data-bs-toggle="pill" data-bs-target="#tab-triwulan" type="button">3 Bulanan / Triwulan</button></li>
                <li class="nav-item"><button class="nav-link py-1 px-3" data-bs-toggle="pill" data-bs-target="#tab-tahunan" type="button">Tahunan</button></li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab-bulanan"><canvas id="chartBulanan" height="90"></canvas><div class="chart-fallback" aria-label="Grafik pemasukan bulanan"><?php $mx=max(1,max($masukBulanan));$bl=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];foreach($masukBulanan as $i=>$v):?><div class="col"><div><?=($v?'Rp'.number_format($v,0,',','.'):'')?></div><div class="bar" style="height:<?=max(3,$v/$mx*150)?>px"></div><div><?=$bl[$i-1]?></div></div><?php endforeach;?></div></div>
                <div class="tab-pane fade" id="tab-triwulan"><canvas id="chartTriwulan" height="90"></canvas></div>
                <div class="tab-pane fade" id="tab-tahunan"><canvas id="chartTahunan" height="90"></canvas></div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-bold">Komposisi Pengeluaran per Kategori (Donat <?= $tahunPilih ?>)</div>
                <div class="card-body d-flex justify-content-center align-items-center">
                    <canvas id="chartDonatKategori" style="max-height: 260px;"></canvas><div class="donat-kosong"><div>Belum Ada Pengeluaran<br>Rp0</div></div>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-bold">Grafik Tren Pertumbuhan Saldo Kas Bulanan (<?= $tahunPilih ?>)</div>
                <div class="card-body d-flex align-items-center">
                    <canvas id="chartTrenSaldo" height="125"></canvas><div class="chart-fallback" aria-label="Grafik tren saldo"><?php $mx=max(1,max($saldoKumulatifBulanan));$bl=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];foreach($saldoKumulatifBulanan as $i=>$v):?><div class="col"><div><?=($v?'Rp'.number_format($v,0,',','.'):'')?></div><div class="bar" style="height:<?=max(3,$v/$mx*150)?>px"></div><div><?=$bl[$i]?></div></div><?php endforeach;?></div>
                </div>
            </div>
        </div>
    </div>

    <div id="setoran-rt" class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-bold">Rekap Pungutan & Alur Setoran RT → RW → Kadus (<?= namaBulan($bulanPilih) ?> <?= $tahunPilih ?>)</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Wilayah RT</th>
                        <th class="text-center">Total KK</th>
                        <th class="text-center">KK Tercatat</th>
                        <th class="text-end">Total Terkumpul</th>
                        <th class="text-end">Masih di RT</th>
                        <th class="text-end">Disetor ke RW</th>
                        <th class="text-end">Diterima Kadus/Lurah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($listRekapRT)): ?>
                        <tr><td colspan="7" class="text-center text-muted">Belum ada data KK terdaftar.</td></tr>
                    <?php else: foreach ($listRekapRT as $r): ?>
                        <tr>
                            <td class="fw-bold">RT <?= htmlspecialchars((string)($r['rt'] ?? '')) ?></td>
                            <td class="text-center"><?= $r['jml_kk'] ?> KK</td>
                            <td class="text-center"><span class="badge bg-info text-dark"><?= $r['kk_bayar'] ?> / <?= $r['jml_kk'] ?> KK</span></td>
                            <td class="text-end fw-bold"><?= rupiah($r['total_pungutan']) ?></td>
                            <td class="text-end text-warning fw-semibold"><?= rupiah($r['posisi_rt']) ?></td>
                            <td class="text-end text-primary fw-semibold"><?= rupiah($r['posisi_rw']) ?></td>
                            <td class="text-end text-success fw-bold"><?= rupiah($r['posisi_kadus']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="pengeluaran" class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-bold">Rincian Penggunaan / Pengeluaran Kas Tahun <?= $tahunPilih ?></div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Kategori</th>
                        <th>Uraian Rinci Keperluan</th>
                        <th class="text-end">Nominal</th>
                        <th class="text-center">Bukti Nota</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($listPengeluaran)): ?>
                        <tr><td colspan="6" class="text-center text-muted">Belum ada catatan pengeluaran pada tahun <?= $tahunPilih ?>.</td></tr>
                    <?php else: foreach ($listPengeluaran as $p): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($p['tanggal'])) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars((string)($p['kategori'] ?? '')) ?></span></td>
                            <td><?= nl2br(htmlspecialchars((string)($p['uraian'] ?? ''))) ?></td>
                            <td class="text-end fw-bold text-danger"><?= rupiah($p['nominal']) ?></td>
                            <td class="text-center">
                                <?php if (!empty($p['bukti_foto'])): ?>
                                    <a href="uploads/<?= htmlspecialchars((string)($p['bukti_foto'] ?? '')) ?>" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Nota</a>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= htmlspecialchars((string)($p['diinput_oleh'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="bansos" class="card shadow-sm border-0 border-top border-warning border-4">
        <div class="card-header bg-white">
            <div class="row align-items-center g-2">
                <div class="col-md-5">
                    <h5 class="fw-bold mb-0">Transparansi Daftar Penerima Bantuan Sosial</h5>
                    <small class="text-muted">Terbuka untuk seluruh warga agar tepat sasaran & bebas prasangka</small>
                </div>
                <div class="col-md-7">
                    <form method="GET" action="#bansos" class="row g-2 justify-content-md-end">
                        <input type="hidden" name="bulan" value="<?= $bulanPilih ?>">
                        <input type="hidden" name="tahun" value="<?= $tahunPilih ?>">
                        <div class="col-sm-5">
                            <select name="jenis_bansos" class="form-select form-select-sm">
                                <option value="">-- Semua Jenis Bantuan --</option>
                                <optgroup label="1. Bersumber dari Dana Desa">
                                    <option value="BLT Dana Desa" <?= $filterJenis=='BLT Dana Desa'?'selected':'' ?>>BLT Dana Desa</option>
                                    <option value="Padat Karya Tunai Desa (PKTD)" <?= $filterJenis=='Padat Karya Tunai Desa (PKTD)'?'selected':'' ?>>Padat Karya Tunai Desa (PKTD)</option>
                                    <option value="Dukungan Usaha & Ekonomi Produktif" <?= $filterJenis=='Dukungan Usaha & Ekonomi Produktif'?'selected':'' ?>>Dukungan Usaha & Ekonomi Produktif</option>
                                    <option value="Ketahanan Pangan & Kesehatan Dasar" <?= $filterJenis=='Ketahanan Pangan & Kesehatan Dasar'?'selected':'' ?>>Ketahanan Pangan & Kesehatan Dasar</option>
                                </optgroup>
                                <optgroup label="2. Program Bansos Difasilitasi Desa">
                                    <option value="PKH (Program Keluarga Harapan)" <?= $filterJenis=='PKH (Program Keluarga Harapan)'?'selected':'' ?>>PKH (Program Keluarga Harapan)</option>
                                    <option value="BPNT / Bantuan Sembako" <?= $filterJenis=='BPNT / Bantuan Sembako'?'selected':'' ?>>BPNT / Bantuan Sembako</option>
                                    <option value="PBI-JK / KIS PBI (BPJS Gratis)" <?= $filterJenis=='PBI-JK / KIS PBI (BPJS Gratis)'?'selected':'' ?>>PBI-JK / KIS PBI (BPJS Gratis)</option>
                                </optgroup>
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <input type="text" name="cari_bansos" class="form-control form-control-sm" placeholder="Cari nama / RT..." value="<?= htmlspecialchars((string)($cariBansos ?? '')) ?>">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-warning btn-sm fw-bold">Cari</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>RT</th>
                        <th>Nama Penerima</th>
                        <th>No. KK / NIK</th>
                        <th>Sumber & Jenis Bantuan</th>
                        <th>Bentuk Manfaat</th>
                        <th>Alasan / Kriteria Kelayakan</th>
                        <th class="text-center">Tahun</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($listBansos)): ?>
                        <tr><td colspan="7" class="text-center text-muted">Belum ada data penerima bantuan yang ditampilkan.</td></tr>
                    <?php else: foreach ($listBansos as $b): ?>
                        <tr>
                            <td class="fw-bold text-center">RT <?= htmlspecialchars((string)($b['rt'] ?? '')) ?></td>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars((string)($b['nama_penerima'] ?? '')) ?></div>
                                <small class="text-muted"><?= htmlspecialchars((string)($b['alamat'] ?? '')) ?></small>
                            </td>
                            <td class="small font-monospace">
                                KK: <?= maskNomor($b['no_kk']) ?><br>
                                NIK: <?= maskNomor($b['nik_penerima']) ?>
                            </td>
                            <td>
                                <span class="badge <?= $b['sumber_dana']=='Dana Desa'?'bg-primary':'bg-info text-dark' ?>"><?= htmlspecialchars((string)($b['sumber_dana'] ?? '')) ?></span>
                                <div class="fw-semibold mt-1"><?= htmlspecialchars((string)($b['jenis_bantuan'] ?? '')) ?></div>
                            </td>
                            <td><?= is_numeric(trim($b['keterangan_manfaat'])) ? 'Rp '.number_format((float)$b['keterangan_manfaat'],0,',','.') : htmlspecialchars((string)($b['keterangan_manfaat'] ?? '')) ?></td>
                            <td class="small"><?= nl2br(htmlspecialchars((string)($b['kriteria_kelayakan'] ?? ''))) ?></td>
                            <td class="text-center"><span class="badge bg-success"><?= $b['tahun_anggaran'] ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</footer>

<script src="assets/bootstrap.bundle.min.js?v=8"></script>
<script>
document.addEventListener('DOMContentLoaded',function(){const labelBulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

new Chart(document.getElementById('chartBulanan'), {
    type: 'bar',
    data: {
        labels: labelBulan,
        datasets: [
            { label: 'Pemasukan Kas (Rp)', data: <?= json_encode(array_values($masukBulanan)) ?>, backgroundColor: '#24507e' },
            { label: 'Pengeluaran Kas (Rp)', data: <?= json_encode(array_values($keluarBulanan)) ?>, backgroundColor: '#dc3545' }
        ]
    }
});

new Chart(document.getElementById('chartTriwulan'), {
    type: 'bar',
    data: {
        labels: ['Triwulan I (Jan-Mar)', 'Triwulan II (Apr-Jun)', 'Triwulan III (Jul-Sep)', 'Triwulan IV (Okt-Des)'],
        datasets: [
            { label: 'Pemasukan 3 Bulanan (Rp)', data: <?= json_encode($masukTriwulan) ?>, backgroundColor: '#0d6efd' },
            { label: 'Pengeluaran 3 Bulanan (Rp)', data: <?= json_encode($keluarTriwulan) ?>, backgroundColor: '#fd7e14' }
        ]
    }
});

new Chart(document.getElementById('chartTahunan'), {
    type: 'line',
    data: {
        labels: <?= json_encode($tahunLabels) ?>,
        datasets: [
            { label: 'Pemasukan Tahunan (Rp)', data: <?= json_encode($masukTahunan) ?>, borderColor: '#24507e', tension: 0.2, fill: false },
            { label: 'Pengeluaran Tahunan (Rp)', data: <?= json_encode($keluarTahunan) ?>, borderColor: '#dc3545', tension: 0.2, fill: false }
        ]
    }
});

new Chart(document.getElementById('chartDonatKategori'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($katLabels) ?>,
        datasets: [{
            data: <?= json_encode($katTotals) ?>,
            backgroundColor: ['#0d6efd', '#24507e', '#ffc107', '#dc3545', '#6f42c1', '#20c997', '#fd7e14', '#6c757d']
        }]
    },
    options: { plugins: { legend: { position: 'bottom' } } }
});

new Chart(document.getElementById('chartTrenSaldo'), {
    type: 'line',
    data: {
        labels: labelBulan,
        datasets: [{
            label: 'Akumulasi Saldo Kas (Rp)',
            data: <?= json_encode($saldoKumulatifBulanan) ?>,
            borderColor: '#12263f',
            backgroundColor: 'rgba(13, 110, 253, 0.15)',
            fill: true,
            tension: 0.3
        }]
    }
});
});</script>
<footer style="text-align:center;padding:24px 16px;color:#456"><div><small><em>Created by Cyber 004</em></small></div></footer><script src="app.js?v=20261216noa11y" defer></script><script src="shell.js?v=20261216menufix4"></script><script>/* Slideshow index autoplay tap next */
(function(){function init(){var el=document.getElementById("carouselKegiatan");if(!el||el.dataset.slideOn)return;var items=Array.prototype.slice.call(el.querySelectorAll(".carousel-item"));if(items.length<2)return;el.dataset.slideOn="1";el.removeAttribute("data-bs-ride");var i=0;items.forEach(function(x,k){if(x.classList.contains("active"))i=k;});var inds=Array.prototype.slice.call(el.querySelectorAll(".carousel-indicators button"));var timer=null;
function show(n){i=((n%items.length)+items.length)%items.length;items.forEach(function(x,k){x.classList.toggle("active",k===i);x.style.display=k===i?"block":"none";});inds.forEach(function(b,k){b.classList.toggle("active",k===i);});}
function restart(){if(timer)clearInterval(timer);timer=setInterval(function(){show(i+1);},3500);}
function next(){show(i+1);restart();}
el.addEventListener("click",function(e){if(e.target.closest(".carousel-control-prev")){show(i-1);restart();return;}if(e.target.closest(".carousel-indicators"))return;next();});
inds.forEach(function(b,k){b.removeAttribute("data-bs-slide-to");b.removeAttribute("data-bs-target");b.addEventListener("click",function(e){e.preventDefault();e.stopPropagation();show(k);restart();});});
var inner=el.querySelector(".carousel-inner");if(inner){inner.style.cursor="pointer";inner.title="Ketuk untuk slide berikutnya";}
show(i);restart();}if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",init);else init();})();
</script><?php include 'admin_shell.php'; include 'wa_float.php'; ?><script src="drawer.js?v=20261216menu53"></script></body>
</html>
