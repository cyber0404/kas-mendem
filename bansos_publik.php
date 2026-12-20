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
    <title>Penerima Bantuan Sosial - Dusun Mendem</title>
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


<div class="hero"><div class="container"><span class="hero-badge">KAS &amp; TRANSPARANSI</span><h1>Penerima Bantuan Sosial</h1><p>Transparansi daftar penerima bantuan sosial. Saring jenis bantuan atau ketik nama/RT, hasil langsung tersaring.</p></div></div>
<div class="container my-4">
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
<script>(function(){var s=document.querySelector('select[name="jenis_bantuan"]'),q=document.querySelector('input[name="cari_bansos"]');if(!q)return;function f(){var j=(s?s.value:'').toLowerCase(),t=q.value.toLowerCase().trim();document.querySelectorAll('#bansos tbody tr').forEach(function(r){var x=r.textContent.toLowerCase();r.style.display=(!j||x.indexOf(j)>-1)&&(!t||x.indexOf(t)>-1)?'':'none';});}q.addEventListener('input',f);if(s)s.addEventListener('change',f);})();</script>
<footer style="text-align:center;padding:24px 16px;color:#456"><div><small><em>Created by Cyber 004</em></small></div></footer><script src="shell.js?v=audit20261220"></script><script src="app.js?v=20261219l" defer></script><script>/* Slideshow index autoplay tap next */
<script><?php include 'admin_shell.php'; include 'wa_float.php'; ?></script><script src="drawer.js?v=20261218pindah5"></script></body>
</html>
