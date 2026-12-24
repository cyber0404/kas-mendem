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
foreach ($qMasuk as $r) $masukBulanan[is_numeric($r['bulan'])?(int)$r['bulan']:(array_search($r['bulan'],['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'])+1)] = (int)$r['total'];

$qKeluar = $pdo->prepare("SELECT MONTH(tanggal) as bln, SUM(nominal) as total FROM pengeluaran WHERE YEAR(tanggal) = ? GROUP BY MONTH(tanggal)");
$qKeluar->execute([$tahunPilih]);
foreach ($qKeluar as $r) $keluarBulanan[(int)$r['bln']] = (int)$r['total'];

$masukPeriode=$masukBulanan[$bulanPilih]??0;$keluarPeriode=$keluarBulanan[$bulanPilih]??0;$saldoKumulatifBulanan=[];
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
    <title>Analitik Kas - Dusun Mendem</title>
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
<style>html{scroll-padding-top:90px}table{display:block;overflow-x:auto;-webkit-overflow-scrolling:touch}th,td{white-space:nowrap}@media(max-width:640px){body{font-size:15px}.btn,button{min-height:40px}}</style><link rel=icon href=logo-final.png?v=mendem10 type=image/svg+xml><link rel=stylesheet href=assets/polish.css?v=20261214alert><link rel="stylesheet" href="app.css?v=20261216menu53"><meta name="theme-color" content="#12263f"><link rel="icon" type="image/png" href="logo-final.png?v=mendem10"><link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png?v=mendem10"><link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=mendem10"><link rel="manifest" href="manifest.webmanifest?v=mendem10"><style>.tab-content{min-height:340px}.tab-pane canvas{height:320px!important;max-height:320px}</style><link rel="stylesheet" href="tema.css?v=20261219temaatas10"><script src="tema.js?v=20261219temaatas10"></script></head><body class="bg-light">


<div class="hero"><div class="container"><span class="hero-badge">KAS &amp; TRANSPARANSI</span><h1>Analitik Kas</h1><p>Analitik pemasukan dan pengeluaran Kas Warga, komposisi pengeluaran per kategori, dan tren saldo kas bulanan.</p></div></div>
<div class="container my-4">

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

    <?php $mp=$pdo->prepare("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE bulan=? AND tahun=?"); $mp->execute([['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$bulanPilih],$tahunPilih]); $masukPeriode=$mp->fetchColumn(); $kp=$pdo->prepare("SELECT COALESCE(SUM(nominal),0) FROM pengeluaran WHERE MONTH(tanggal)=? AND YEAR(tanggal)=?"); $kp->execute([$bulanPilih,$tahunPilih]); $keluarPeriode=$kp->fetchColumn(); ?><div class="alert alert-info text-center" style="color:#123">Periode terpilih: pemasukan <strong><?= rupiah((float)$masukPeriode) ?></strong> &middot; pengeluaran <strong><?= rupiah((float)$keluarPeriode) ?></strong> (kartu di atas adalah kumulatif)</div><div id="analitik" class="card shadow-sm border-0 mb-4">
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
                <div class="tab-pane fade" id="tab-triwulan"><canvas id="chartTriwulan" height="90" style="display:none"></canvas><?php $mx=max(1,max($masukTriwulan)); foreach(['Triwulan I (Jan-Mar)','Triwulan II (Apr-Jun)','Triwulan III (Jul-Sep)','Triwulan IV (Okt-Des)'] as $i=>$lab): ?><div style="margin:14px 8px;text-align:left"><div><?= $lab ?>: <b>Rp <?= number_format($masukTriwulan[$i],0,',','.') ?></b> masuk · Rp <?= number_format($keluarTriwulan[$i],0,',','.') ?> keluar</div><div style="height:26px;background:rgba(255,255,255,.12);border-radius:6px;overflow:hidden"><div style="height:100%;width:<?= round($masukTriwulan[$i]/$mx*100) ?>%;background:#24507e"></div></div></div><?php endforeach; ?><p class="text-center mt-2">Triwulan IV (Okt-Des): pemasukan Rp <?= number_format($masukTriwulan[3]??0,0,',','.') ?> · pengeluaran Rp <?= number_format($keluarTriwulan[3]??0,0,',','.') ?></p></div>
                <div class="tab-pane fade" id="tab-tahunan"><canvas id="chartTahunan" height="90" style="display:none"></canvas><?php $mx=max(1,array_sum($masukBulanan)); ?><div style="margin:14px 8px;text-align:left"><div>Tahun <?= $tahunPilih ?? date("Y") ?>: <b>Rp <?= number_format(array_sum($masukBulanan),0,',','.') ?></b> masuk · Rp <?= number_format(array_sum($keluarBulanan),0,',','.') ?> keluar</div><div style="height:26px;background:rgba(255,255,255,.12);border-radius:6px;overflow:hidden"><div style="height:100%;width:100%;background:#24507e"></div></div></div><p class="text-center mt-2">Tahun <?= $tahunPilih ?? date("Y") ?>: pemasukan Rp <?= number_format(array_sum($masukBulanan),0,',','.') ?> · pengeluaran Rp <?= number_format(array_sum($keluarBulanan),0,',','.') ?></p></div>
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
<script>document.querySelectorAll('[data-bs-toggle="pill"]').forEach(function(b){b.addEventListener('shown.bs.tab',function(){setTimeout(function(){['chartBulanan','chartTriwulan','chartTahunan','chartDonatKategori','chartTrenSaldo'].forEach(function(id){var c=window.Chart&&Chart.getChart(id);if(c){c.resize();c.update();};});});});</script>
<footer style="text-align:center;padding:24px 16px;color:#456"><div><small><em>Created by Cyber 004</em></small></div></footer><script src="shell.js?v=audit20261220"></script><script src="app.js?v=20261219l" defer></script><script>/* Slideshow index autoplay tap next */
<script><?php include 'admin_shell.php'; include 'wa_float.php'; ?></script><script src="drawer.js?v=20261218pindah5"></script></body>
</html>
