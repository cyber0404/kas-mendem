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
    <title>Rekap Pungutan &amp; Setoran - Dusun Mendem</title>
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
<style>html{scroll-padding-top:90px}table{display:block;overflow-x:auto;-webkit-overflow-scrolling:touch}th,td{white-space:nowrap}@media(max-width:640px){body{font-size:15px}.btn,button{min-height:40px}}</style><link rel=icon href=logo-final.png?v=mendem10 type=image/svg+xml><link rel=stylesheet href=assets/polish.css?v=20261214alert><link rel="stylesheet" href="app.css?v=20261216menu53"><meta name="theme-color" content="#12263f"><link rel="icon" type="image/png" href="logo-final.png?v=mendem10"><link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png?v=mendem10"><link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=mendem10"><link rel="manifest" href="manifest.webmanifest?v=mendem10"><link rel="stylesheet" href="tema.css?v=20261219temaatas10"><script src="tema.js?v=20261219temaatas10"></script></head><body class="bg-light">


<div class="hero"><div class="container"><span class="hero-badge">KAS &amp; TRANSPARANSI</span><h1>Rekap Pungutan &amp; Setoran</h1><p>Rekap pungutan dan alur setoran RT ke RW ke Kadus per periode.</p></div></div>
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
                </tbody><tfoot><tr class="table-primary fw-bold"><td>TOTAL</td><td><?php $tk=array_sum(array_column($listRekapRT,'jml_kk')); echo $tk; ?> KK</td><td><?php echo array_sum(array_column($listRekapRT,'kk_bayar')); ?> / <?php echo $tk; ?> KK</td><td>Rp <?php echo number_format(array_sum(array_column($listRekapRT,'total_pungutan')),0,',','.'); ?></td><td>Rp <?php echo number_format(array_sum(array_column($listRekapRT,'posisi_rt')),0,',','.'); ?></td><td>Rp <?php echo number_format(array_sum(array_column($listRekapRT,'posisi_rw')),0,',','.'); ?></td><td>Rp <?php echo number_format(array_sum(array_column($listRekapRT,'posisi_kadus')),0,',','.'); ?></td></tr></tfoot>

            </table>
        </div>
    </div>

</div>

</footer>

<script src="assets/bootstrap.bundle.min.js?v=8"></script>
<footer style="text-align:center;padding:24px 16px;color:#456"><div><small><em>Created by Cyber 004</em></small></div></footer><script src="shell.js?v=audit20261220"></script><script src="app.js?v=20261219l" defer></script><script>/* Slideshow index autoplay tap next */
<script><?php include 'admin_shell.php'; include 'wa_float.php'; ?></script><script src="drawer.js?v=20261218pindah5"></script></body>
</html>
