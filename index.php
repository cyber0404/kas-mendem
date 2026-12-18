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
<head><link rel="stylesheet" href="tema.css?v=20261218tema32"><script src="tema.js?v=20261218tema32"></script>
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
                <li class="nav-item"><a class="nav-link active" href="analitik_kas.php">Analitik Kas</a></li>
                <li class="nav-item"><a class="nav-link" href="rekap_setoran.php">Rekap Pungutan &amp; Setoran</a></li>
                <li class="nav-item"><a class="nav-link" href="#cek-kk">Cek Iuran KK</a></li>
                <li class="nav-item"><a class="nav-link" href="rincian_pengeluaran.php">Rincian Pengeluaran</a></li>
                <li class="nav-item"><a class="nav-link text-warning fw-semibold" href="bansos_publik.php">Penerima Bantuan Sosial</a></li>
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
        <?php /*MENDEM-HOME-SLIDE*/ try{$hs=$pdo->query("SELECT judul,keterangan,foto_file FROM slideshow_kegiatan WHERE tampil=1 ORDER BY urutan ASC,tanggal_kegiatan DESC,id DESC LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$hs=[];} if($hs){echo '<section class="card mendem-home-slide"><h2>📸 Galeri Kegiatan Dusun</h2><style>body .ms-wrap .ms-dots,body .ms-wrap .ms-thumbs{display:none!important;visibility:hidden!important;height:0!important;overflow:hidden!important}.badge-periode{background:#0b2a4a!important;color:#ffd97a!important;border:1px solid #c9a227!important;font-weight:700}</style><div class="gal">';foreach($hs as $r){echo '<figure><img src="uploads/slideshow/'.htmlspecialchars($r['foto_file']).'" alt="'.htmlspecialchars($r['judul']).'"><figcaption><b>'.htmlspecialchars($r['judul']).'</b> '.htmlspecialchars($r['keterangan']??'').'</figcaption></figure>';}echo '</div></section>';} ?>
</form>
    <div class="card mb-4" id="cek-kk">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span><i class="bi bi-search"></i> Cek Status Pembayaran Kas Warga</span>
            <span class="badge badge-periode"><?= htmlspecialchars($namaBulan[$bulanPilih] ?? '') ?> <?= (int)$tahunPilih ?></span>
        </div>
        <div class="card-body">
            <p class="text-muted small mb-3">Status pembayaran kas warga per RT pada periode terpilih. Gunakan kotak cari di masing-masing RT untuk menyaring nama kepala KK atau No KK termasking di RT itu saja.</p>
            <?php foreach (['015','016','017'] as $rtCek):
                $rowsRT = array_values(array_filter($listWargaIuran, function($r) use ($rtCek){ return str_pad(trim((string)($r['rt'] ?? '')),3,'0',STR_PAD_LEFT) === $rtCek; }));
                usort($rowsRT, function($a,$b){ return strcasecmp((string)$a['nama_kepala'],(string)$b['nama_kepala']); });
                $cariRT = trim((string)($_GET['cari_rt'.$rtCek] ?? ''));
                $rowsTampil = $cariRT === '' ? $rowsRT : array_values(array_filter($rowsRT, function($r) use ($cariRT){ return stripos((string)$r['nama_kepala'],$cariRT)!==false || stripos(maskNomor($r['no_kk']),$cariRT)!==false; }));
                $sudahRT = count(array_filter($rowsRT, function($r){ return $r['nominal'] !== null; }));
                $belumRT = count($rowsRT) - $sudahRT;
                $paramLain = [];
                foreach (['015','016','017'] as $rtLain) { if ($rtLain !== $rtCek && trim((string)($_GET['cari_rt'.$rtLain] ?? '')) !== '') $paramLain['cari_rt'.$rtLain] = trim((string)$_GET['cari_rt'.$rtLain]); }
                if (isset($_GET['bulan'])) $paramLain['bulan'] = (int)$_GET['bulan'];
                if (isset($_GET['tahun'])) $paramLain['tahun'] = (int)$_GET['tahun'];
            ?>
            <section class="border rounded-3 p-3 mb-3" id="cek-rt-<?= $rtCek ?>" style="background:rgba(255,255,255,.35)">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <h3 class="h6 mb-0 fw-bold">RT <?= $rtCek ?> <span class="text-muted fw-normal">&middot; <?= count($rowsRT) ?> KK</span></h3>
                    <span class="small"><span class="badge text-bg-success">Sudah Bayar <?= $sudahRT ?></span> <span class="badge text-bg-danger">Belum Bayar <?= $belumRT ?></span></span>
                </div>
                <form method="get" action="index.php#cek-rt-<?= $rtCek ?>" class="d-flex gap-2 mb-2" role="search">
                    <?php foreach ($paramLain as $kParam => $vParam): ?><input type="hidden" name="<?= htmlspecialchars($kParam) ?>" value="<?= htmlspecialchars((string)$vParam) ?>"><?php endforeach; ?>
                    <input type="text" name="cari_rt<?= $rtCek ?>" class="form-control form-control-sm" placeholder="Cari nama kepala KK / No KK di RT <?= $rtCek ?>..." value="<?= htmlspecialchars($cariRT) ?>" aria-label="Cari di RT <?= $rtCek ?>">
                    <button class="btn btn-primary btn-sm flex-shrink-0" type="submit">Cari</button>
                    <?php if ($cariRT !== ''): ?><a class="btn btn-outline-secondary btn-sm flex-shrink-0" href="index.php<?= $paramLain ? '?'.htmlspecialchars(http_build_query($paramLain)) : '' ?>#cek-rt-<?= $rtCek ?>">Reset</a><?php endif; ?>
                </form>
                <div class="table-responsive" style="max-height:420px;overflow:auto">
                <table class="table table-sm table-striped align-middle mb-0">
                    <thead><tr><th>No KK</th><th>Kepala Keluarga</th><th>Kategori</th><th class="text-end">Nominal</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($rowsTampil as $w): ?>
                        <tr>
                            <td class="font-monospace"><?= htmlspecialchars(maskNomor($w['no_kk'])) ?></td>
                            <td><?= htmlspecialchars($w['nama_kepala']) ?></td>
                            <td><?= htmlspecialchars($w['kategori'] ?? '-') ?></td>
                            <td class="text-end"><?= $w['nominal'] !== null ? rupiah($w['nominal']) : '-' ?></td>
                            <td><?php if ($w['nominal'] !== null): ?><span class="badge text-bg-success">Sudah Bayar ke RT</span><?php if (!empty($w['status_setor']) && $w['status_setor'] !== 'Di RT'): ?> <span class="badge text-bg-info"><?= htmlspecialchars($w['status_setor']) ?></span><?php endif; ?><?php else: ?><span class="badge text-bg-danger">Belum Bayar</span><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rowsTampil): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Tidak ada KK di RT <?= $rtCek ?> yang cocok dengan pencarian &quot;<?= htmlspecialchars($cariRT) ?>&quot;. <a href="index.php<?= $paramLain ? '?'.htmlspecialchars(http_build_query($paramLain)) : '' ?>#cek-rt-<?= $rtCek ?>">Tampilkan semua RT <?= $rtCek ?></a></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </section>
            <?php endforeach; ?>
            <div class="text-muted small">Iuran kas warga: <?= rupiah((int)($cfg['nominal_iuran_default'] ?? 10000)) ?> per KK per bulan.</div>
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

</div>

</footer>

<script src="assets/bootstrap.bundle.min.js?v=8"></script>
<footer style="text-align:center;padding:24px 16px;color:#456"><div><small><em>Created by Cyber 004</em></small></div></footer><script src="app.js?v=20261218tema32" defer></script><script src="shell.js?v=20261218tema32"></script><script>/* Slideshow index autoplay tap next */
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
