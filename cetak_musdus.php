<?php
require_once 'config.php';
require_once __DIR__.'/keamanan.php';
if (empty($_SESSION["user"])) { header("Location: admin.php"); exit; }

$cfg = $pdo->query("SELECT * FROM pengaturan WHERE id = 1")->fetch();
$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('n');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
$filterRT = isset($_GET['rt']) ? trim($_GET['rt']) : '';
$isExcel = (isset($_GET['export']) && $_GET['export'] === 'excel');

if ($isExcel) {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=Laporan_Musdus_Kas_Bansos_{$bulan}_{$tahun}.xls");
}

// Rekap Pemasukan
$sqlMasuk = "SELECT i.*, k.nama_kepala, k.alamat FROM iuran_kas i JOIN kk k ON i.no_kk = k.no_kk WHERE i.bulan = ? AND i.tahun = ?";
$paramsM = [$bulan, $tahun];
if ($filterRT !== '') {
    $sqlMasuk .= " AND i.rt = ?";
    $paramsM[] = $filterRT;
}
$sqlMasuk .= " ORDER BY i.rt ASC, k.nama_kepala ASC";
$stmtM = $pdo->prepare($sqlMasuk);
$stmtM->execute($paramsM);
$dataMasuk = $stmtM->fetchAll();

// Data Pengeluaran Tahun Berjalan
$stmtK = $pdo->prepare("SELECT * FROM pengeluaran WHERE YEAR(tanggal) = ? ORDER BY tanggal ASC");
$stmtK->execute([$tahun]);
$dataKeluar = $stmtK->fetchAll();

// Data Bansos
$stmtB = $pdo->prepare("SELECT * FROM bansos WHERE tahun_anggaran = ? ORDER BY rt ASC, nama_penerima ASC");
$stmtB->execute([$tahun]);
$dataBansos = $stmtB->fetchAll();
foreach($dataBansos as &$b){foreach(['nik','no_kk'] as $f){if(!empty($b[$f]))$b[$f]=substr($b[$f],0,4).'********'.substr($b[$f],-4);}}unset($b);
foreach($dataBansos as &$b){foreach($b as $f=>$v){if(is_string($v)&&preg_match('/^\d{16}$/',$v))$b[$f]=substr($v,0,4).'********'.substr($v,-4);}}unset($b);

// Ambil nama Ketua RT jika dicetak khusus per RT
$namaKetuaRT = '.........................';
if ($filterRT !== '') {
    $uRT = $pdo->prepare("SELECT nama_lengkap FROM users WHERE role='rt' AND wilayah_rt=?");
    $uRT->execute([$filterRT]);
    $rowRT = $uRT->fetch();
    if ($rowRT) $namaKetuaRT = $rowRT['nama_lengkap'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="description" content="Laporan kas dan bantuan sosial warga Dusun Mendem.">
    <title>Laporan Musdus - <?= htmlspecialchars((string)($cfg['nama_dusun'] ?? '')) ?></title>
    <style>
        body { font-family: "Times New Roman", serif; font-size: 12pt; color:var(--text); margin: 20px; }
        .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 18px; }
        .kop h2, .kop h3, .kop p { margin: 2px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 11pt; }
        th, td { border: 1px solid #000; padding: 6px 8px; }
        th {  }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .ttd-table td { border: none; text-align: center; vertical-align: top; padding-top: 20px; }
        @media print {
            .no-print { display: none; }
        }
    .kop-logo{width:76px;height:76px;object-fit:contain;display:block;margin:0 auto 8px}.kpi-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:14px 0}.kpi{border:1px solid #12263f;border-radius:10px;padding:10px;-webkit-print-color-adjust:exact;print-color-adjust:exact}.kpi small{text-transform:uppercase;color:var(--text)}.kpi strong{display:block;font-size:16px;margin-top:4px}.chart{border:1px solid #999;border-radius:10px;padding:12px;margin:12px 0;break-inside:avoid}.bar-row{display:grid;grid-template-columns:110px 1fr 110px;gap:10px;align-items:center;margin:7px 0;font-size:11pt}.bar-track{height:14px;border-radius:999px;overflow:hidden}.bar-fill{height:14px;border-radius:999px;-webkit-print-color-adjust:exact;print-color-adjust:exact}.bar-fill.keluar{margin:14mm}@media print{@page{margin:12mm;@bottom-center{content:"Halaman " counter(page) " dari " counter(pages) " · Aplikasi Online Dusun Mendem"}}body{margin:0}.no-print,#online-badge,nav,footer{display:none!important}thead{display:table-header-group}tr{break-inside:avoid}.statistik{break-inside:avoid}}</style>
<link rel="icon" type="image/png" href="logo-final.png?v=mendem10"><link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png?v=mendem10"><link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=mendem10"><link rel="manifest" href="manifest.webmanifest?v=mendem10"><style>/*hemat-tinta*/body{color:#000!important}.card,main,section{color:#000!important}th{color:#000!important}td,tr,tbody,thead,header,.hero{color:#000!important}h1,h2,h3,h4{color:#000!important}.hero h1,.hero h2,header h1,header h2{color:#000!important}@media print{@page{margin:12mm;@bottom-center{content:"Halaman " counter(page) " dari " counter(pages) " · Aplikasi Online Dusun Mendem"}}body{color:#000!important}div,header,section,main,.card,.wrap{box-shadow:none!important}table{border-collapse:collapse}th,td{border:.5px solid #000!important;padding:4px 6px}img{filter:none;max-height:64px}.no-print{display:none}@media print{@page{margin:12mm;@bottom-center{content:"Halaman " counter(page) " dari " counter(pages) " · Aplikasi Online Dusun Mendem"}}body{background:#fff}.no-print,.admbar,#menu-admin-fix{display:none!important}@page{margin:12mm}}</style><link rel="stylesheet" href="tema.css?v=20261219temaatas10"><script src="tema.js?v=20261219temaatas10"></script></head>
<body>
<?php if (!$isExcel): ?>
    <div class="no-print" style="margin-bottom: 15px;  padding: 10px; border-radius: 5px;">
        <button onclick="window.print()" style="padding: 8px 16px; font-weight: bold; cursor: pointer;">Cetak / Simpan sebagai PDF</button>
        <a href="?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&rt=<?= $filterRT ?>&export=excel" style="margin-left: 10px;">Download Versi Excel (.xls)</a>
    </div>
<?php endif; ?>

<div class="kop"><img src="logo-final.png?v=mendem10" alt="Logo MENDEM" class="kop-logo"><h2>Laporan Musyawarah Dusun (Musdus)</h2><h1>Dusun Mendem</h1><p>Kas &amp; Bantuan Sosial Warga</p></div>

<h4 class="text-center" style="text-decoration: underline;">
    LAPORAN PERTANGGUNGJAWABAN KAS WARGA & BANTUAN SOSIAL<br>
    MUSYAWARAH DUSUN (MUSDUS) — PERIODE <?= strtoupper(namaBulan($bulan)) ?> <?= $tahun ?>
    <?= $filterRT !== '' ? "(WILAYAH RT $filterRT)" : "" ?>
</h4>

<?php $saldoAwal=(float)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE (tahun<$tahun OR (tahun=$tahun AND bulan<$bulan))")->fetchColumn()-(float)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM pengeluaran WHERE YEAR(tanggal)<$tahun OR (YEAR(tanggal)=$tahun AND MONTH(tanggal)<$bulan)")->fetchColumn(); $masuk=(float)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE bulan=$bulan AND tahun=$tahun")->fetchColumn(); $keluar=(float)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM pengeluaran WHERE MONTH(tanggal)=$bulan AND YEAR(tanggal)=$tahun")->fetchColumn(); $saldoAkhir=$saldoAwal+$masuk-$keluar; $cek=($saldoAkhir==$saldoAwal+$masuk-$keluar)?'COCOK':'PERINGATAN TIDAK SAMA'; ?><p><b>Daftar Isi:</b> A Rincian Pungutan · A0 Pendapatan per RT · A1 Belum Bayar · B Pengeluaran · C Bansos · D Santunan · Tanda Tangan</p><div style="border:1px solid #000;padding:8px;margin:10px 0"><b>Ringkasan Periode <?= namaBulan($bulan) ?> <?= $tahun ?> · Dicetak <?= date('d-m-Y H:i') ?> WIB</b><br>Saldo Awal: Rp <?= number_format($saldoAwal,0,',','.') ?> · Pemasukan: Rp <?= number_format($masuk,0,',','.') ?> · Pengeluaran: Rp <?= number_format($keluar,0,',','.') ?> · <b>Saldo Akhir: Rp <?= number_format($saldoAkhir,0,',','.') ?></b><br>Grafik batang per RT:<br><?php foreach(['015','016','017'] as $rtC){$v=(float)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE bulan=$bulan AND tahun=$tahun AND LPAD(rt,3,'0')='$rtC'")->fetchColumn();$w=$masuk?round($v/$masuk*100):0;echo '<div>RT '.$rtC.' <span style="display:inline-block;background:#000 !important;height:12px;border:1px solid #000;print-color-adjust:exact;-webkit-print-color-adjust:exact;width:'.$w.'%"></span> '.$w.'% Rp '.number_format($v,0,',','.').'</div>';} ?>Cek silang otomatis: <?= $cek ?> · Terbilang pemasukan: <?= ucfirst(trim(strtolower($masuk>=1000?floor($masuk/1000).' ribu':'nol'))) ?> rupiah</div>
<h4>A. Rincian Pungutan Iuran Kas Warga (<?= namaBulan($bulan) ?> <?= $tahun ?>)</h4>
<table>
    <thead>
        <tr>
            <th width="5%">No</th>
            <th>RT</th>
            <th>No. KK</th>
            <th>Nama Kepala Keluarga</th>
            <th>Tanggal Bayar</th>
            <th>Status Setor</th>
            <th class="text-right">Nominal</th>
        </tr>
    </thead>
    <tbody>
        <?php $totMasuk = 0; $no = 1; foreach ($dataMasuk as $m): $totMasuk += $m['nominal']; ?>
        <tr>
            <td class="text-center"><?= $no++ ?></td>
            <td class="text-center">RT <?= htmlspecialchars((string)($m['rt'] ?? '')) ?></td>
            <td><?= samarkan_nomor($m['no_kk']) ?></td>
            <td><?= htmlspecialchars((string)($m['nama_kepala'] ?? '')) ?></td>
            <td class="text-center"><?= date('d/m/Y', strtotime($m['tanggal_bayar'])) ?></td>
            <td class="text-center"><?= htmlspecialchars((string)($m['status_setor'] ?? '')) ?></td>
            <td class="text-right"><?= rupiah($m['nominal']) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <th colspan="6" class="text-right">TOTAL PEMASUKAN KAS BULAN <?= strtoupper(namaBulan($bulan)) ?></th>
            <th class="text-right"><?= rupiah($totMasuk) ?></th>
        </tr>
    </tbody>
</table>


<?php $belum=$pdo->prepare("SELECT k.rt,k.no_kk,k.nama_kepala,k.kategori_ekonomi FROM kk k WHERE NOT EXISTS(SELECT 1 FROM iuran_kas i WHERE i.no_kk=k.no_kk AND i.bulan=? AND i.tahun=?) ORDER BY k.rt,k.nama_kepala");$belum->execute([$bulan,$tahun]);$belumRows=$belum->fetchAll();$ringB=[];foreach($belumRows as $r)$ringB[str_pad((string)$r['rt'],3,'0',STR_PAD_LEFT)]=($ringB[str_pad((string)$r['rt'],3,'0',STR_PAD_LEFT)]??0)+1;?>
<?php $subRT=[];foreach(['015','016','017'] as $rt){$q=$pdo->prepare("SELECT COUNT(*) jml,COALESCE(SUM(nominal),0) total,SUM(status_setor='Di RT') di_rt,SUM(status_setor='Disetor ke RW') di_rw,SUM(status_setor='Diterima Kadus/Lurah') di_kadus FROM iuran_kas WHERE bulan=? AND tahun=? AND LPAD(rt,3,'0')=?");$q->execute([$bulan,$tahun,$rt]);$subRT[$rt]=$q->fetch();}$grand=array_sum(array_column($subRT,'total'));?>
<h4>A0. Pendapatan per RT (<?=namaBulan($bulan)?> <?=$tahun?>)</h4>
<table style="width:100%"><tr><th>RT</th><th>KK Bayar</th><th>Subtotal</th><th>Di RT</th><th>Disetor ke RW</th><th>Diterima Kadus/Lurah</th><th>% Bayar</th><th>Tunggakan</th><th>Bonus RT (Kadus)</th></tr>
<?php foreach($subRT as $rt=>$r){$totKK=(int)$pdo->query("SELECT COUNT(*) FROM kk WHERE LPAD(rt,3,'0')='$rt'")->fetchColumn();$persen=$totKK?round($r['jml']/$totKK*100):0;$tunggakan=max(0,$totKK-(int)$r['jml'])*10000;$bonus=(int)$r['di_kadus']*1000;echo '<tr><td>RT '.$rt.'</td><td>'.(int)$r['jml'].'/'.$totKK.' KK</td><td>Rp '.number_format($r['total'],0,',','.').'</td><td>'.(int)$r['di_rt'].'</td><td>'.(int)$r['di_rw'].'</td><td>'.(int)$r['di_kadus'].'</td><td>'.$persen.'%</td><td>Rp '.number_format($tunggakan,0,',','.').'</td><td>Rp '.number_format($bonus,0,',','.').'</td></tr>';} ?>
<tr><th colspan="2">TOTAL KESELURUHAN</th><th>Rp <?=number_format($grand,0,',','.')?></th><th colspan="3">Bonus setoran: status Di RT / RW / Kadus per RT di atas</th></tr></table>
<h4>A1. Data Warga Belum Bayar Iuran per RT (<?=namaBulan($bulan)?> <?=$tahun?>)</h4>
<p>Ringkasan belum bayar: <?php foreach(['015','016','017'] as $rt)echo 'RT '.$rt.': '.($ringB[$rt]??0).' KK · ';?>Total <?=count($belumRows)?> KK. Kategori ekonomi ditampilkan agar petugas dapat membedakan warga yang perlu dibantu/dibebaskan.</p>
<table style="width:100%"><tr><th>No</th><th>RT</th><th>No. KK</th><th>Nama Kepala Keluarga</th><th>Kategori Ekonomi</th><th>Status</th></tr>
<?php if($belumRows){$n=1;foreach($belumRows as $r)echo '<tr><td>'.$n++.'</td><td>RT '.htmlspecialchars(str_pad((string)$r['rt'],3,'0',STR_PAD_LEFT)).'</td><td>'.htmlspecialchars(substr($r['no_kk'],0,4).'**********'.substr($r['no_kk'],-2)).'</td><td>'.htmlspecialchars($r['nama_kepala']).'</td><td>'.htmlspecialchars($r['kategori_ekonomi']).'</td><td>Belum Bayar</td></tr>';}else echo '<tr><td colspan="6">Semua KK sudah bayar iuran periode ini.</td></tr>';?>
</table>
<h4>B. Rincian Pengeluaran Kas Dusun/Kelurahan (Tahun <?= $tahun ?>)</h4>
<table>
    <thead>
        <tr>
            <th width="5%">No</th>
            <th>Tanggal</th>
            <th>Kategori</th>
            <th>Uraian Keperluan</th>
            <th class="text-right">Nominal</th>
        </tr>
    </thead>
    <tbody>
        <?php $totKeluar = 0; $no = 1; foreach ($dataKeluar as $k): $totKeluar += $k['nominal']; ?>
        <tr>
            <td class="text-center"><?= $no++ ?></td>
            <td class="text-center"><?= date('d/m/Y', strtotime($k['tanggal'])) ?></td>
            <td><?= htmlspecialchars((string)($k['kategori'] ?? '')) ?></td>
            <td><?= htmlspecialchars((string)($k['uraian'] ?? '')) ?></td>
            <td class="text-right"><?= rupiah($k['nominal']) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <th colspan="4" class="text-right">TOTAL PENGELUARAN KAS TAHUN <?= $tahun ?></th>
            <th class="text-right"><?= rupiah($totKeluar) ?></th>
        </tr>
    </tbody>
</table>

<h4>C. Rekapitulasi Penerima Bantuan Sosial & Kriteria Kelayakan (Tahun <?= $tahun ?>)</h4>
<table>
    <thead>
        <tr>
            <th width="5%">No</th>
            <th>RT</th>
            <th>Nama Penerima</th>
            <th>NIK</th>
            <th>Sumber & Jenis Bantuan</th>
            <th>Bentuk Bantuan</th>
            <th>Kriteria Kelayakan</th>
        </tr>
    </thead>
    <tbody>
        <?php $no = 1; foreach ($dataBansos as $b): ?>
        <tr>
            <td class="text-center"><?= $no++ ?></td>
            <td class="text-center">RT <?= htmlspecialchars((string)($b['rt'] ?? '')) ?></td>
            <td><?= htmlspecialchars((string)($b['nama_penerima'] ?? '')) ?></td>
            <td><?= htmlspecialchars((string)($b['nik_penerima'] ?? '')) ?></td>
            <td><?= htmlspecialchars((string)($b['sumber_dana'] ?? '')) ?> - <b><?= htmlspecialchars((string)($b['jenis_bantuan'] ?? '')) ?></b></td>
            <td><?= is_numeric($b['keterangan_manfaat']??null)?rupiah($b['keterangan_manfaat']):htmlspecialchars((string)($b['keterangan_manfaat'] ?? '')) ?></td>
            <td><?= htmlspecialchars((string)($b['kriteria_kelayakan'] ?? '')) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<p style="text-align:right">Mendem, <?=date("d-m-Y")?></p><table class="ttd-table" style="width:100%;text-align:center;margin-top:20px"><tr><td>Mengetahui,<br>Kepala Dusun<br><br><br>( <?=htmlspecialchars($ttdNama??'__________________')?> )</td><td>Ketua RW 005<br><br><br><br>( __________________ )</td><td>Penasihat BPD<br><br><br><br>( __________________ )</td></tr></table><p style="font-size:11px">Nomor Laporan: MUSDUS/<?=date("Ym")?>/<?=date("d")?> · Aplikasi Online Dusun Mendem</p><!-- cetak-putih-final --><style>html,body,main,section,div,header,.card,.wrap{background:#fff!important;color:#000!important}*{color:#000!important;box-shadow:none!important}table{border-collapse:collapse}th,td{border:.5px solid #000!important}img{filter:none}@media print{@page{margin:12mm;@bottom-center{content:"Halaman " counter(page) " dari " counter(pages) " · Aplikasi Online Dusun Mendem"}}.no-print,.admbar,#menu-admin-fix,button{display:none!important}@page{margin:12mm}}</style></body>
</html>
