<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/keamanan.php';
require_once __DIR__ . '/layanan_warga.php';

/*
 * Statistik Warga Dusun Mendem (publik).
 * Hanya menampilkan data agregat: tanpa nama, NIK, nomor WA, atau alamat perorangan.
 * Definisi aktif mengikuti data aplikasi: status kosong dianggap aktif
 * agar data lama yang belum dilengkapi statusnya tetap terhitung.
 */

$bulanNama = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
    7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
$bulan = filter_input(INPUT_GET, 'bulan', FILTER_VALIDATE_INT) ?: (int) date('n');
$tahun = filter_input(INPUT_GET, 'tahun', FILTER_VALIDATE_INT) ?: (int) date('Y');
$bulan = max(1, min(12, $bulan));
$tahun = max(2020, min(2100, $tahun));

function st_e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function st_rp($v): string { return 'Rp ' . number_format((float) $v, 0, ',', '.'); }
function st_pct(float $a, float $b): float { return $b > 0 ? round($a / $b * 100, 1) : 0.0; }
function st_num($v): string { return number_format((float) $v, 0, ',', '.'); }

$kkAktif = "(status_warga IS NULL OR status_warga='' OR LOWER(status_warga)='aktif')";
$wargaAktif = "(a.status_aktif IS NULL OR a.status_aktif='' OR LOWER(a.status_aktif)='aktif')"
    . " AND (a.status_hidup IS NULL OR a.status_hidup='' OR LOWER(a.status_hidup)='hidup')";

function st_one(PDO $pdo, string $sql, array $p = []): array {
    $s = $pdo->prepare($sql); $s->execute($p);
    return $s->fetch(PDO::FETCH_ASSOC) ?: [];
}
function st_all(PDO $pdo, string $sql, array $p = []): array {
    $s = $pdo->prepare($sql); $s->execute($p);
    return $s->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

try {
    $ringkas = st_one($pdo, "SELECT
        (SELECT COUNT(*) FROM kk WHERE $kkAktif) AS kk,
        (SELECT COUNT(*) FROM anggota_kk a WHERE $wargaAktif) AS jiwa,
        (SELECT COUNT(DISTINCT rt) FROM kk WHERE $kkAktif AND rt IS NOT NULL AND rt<>'') AS rt,
        (SELECT COUNT(*) FROM anggota_kk a WHERE $wargaAktif AND UPPER(a.jenis_kelamin)='L') AS laki,
        (SELECT COUNT(*) FROM anggota_kk a WHERE $wargaAktif AND UPPER(a.jenis_kelamin)='P') AS perempuan,
        (SELECT COUNT(*) FROM anggota_kk a WHERE $wargaAktif AND a.tgl_lahir IS NOT NULL AND a.tgl_lahir<>'0000-00-00') AS umur_terisi,
        (SELECT COALESCE(SUM(nominal),0) FROM iuran_kas) AS kas_masuk,
        (SELECT COALESCE(SUM(nominal),0) FROM pengeluaran) AS kas_keluar");

    $iuranPeriode = st_one($pdo, "SELECT COUNT(DISTINCT no_kk) AS kk_bayar,
        COUNT(*) AS transaksi, COALESCE(SUM(nominal),0) AS total
        FROM iuran_kas WHERE bulan=? AND tahun=?", [$bulan, $tahun]);

    $umur = st_all($pdo, "SELECT label, total FROM (
        SELECT 1 urut,'0–4 th (Balita)' label, COUNT(*) total FROM anggota_kk a WHERE $wargaAktif AND a.tgl_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR,a.tgl_lahir,CURDATE()) BETWEEN 0 AND 4
        UNION ALL SELECT 2,'5–12 th (Anak)', COUNT(*) FROM anggota_kk a WHERE $wargaAktif AND a.tgl_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR,a.tgl_lahir,CURDATE()) BETWEEN 5 AND 12
        UNION ALL SELECT 3,'13–18 th (Remaja)', COUNT(*) FROM anggota_kk a WHERE $wargaAktif AND a.tgl_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR,a.tgl_lahir,CURDATE()) BETWEEN 13 AND 18
        UNION ALL SELECT 4,'19–25 th (Pemuda)', COUNT(*) FROM anggota_kk a WHERE $wargaAktif AND a.tgl_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR,a.tgl_lahir,CURDATE()) BETWEEN 19 AND 25
        UNION ALL SELECT 5,'26–45 th (Dewasa)', COUNT(*) FROM anggota_kk a WHERE $wargaAktif AND a.tgl_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR,a.tgl_lahir,CURDATE()) BETWEEN 26 AND 45
        UNION ALL SELECT 6,'46–59 th', COUNT(*) FROM anggota_kk a WHERE $wargaAktif AND a.tgl_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR,a.tgl_lahir,CURDATE()) BETWEEN 46 AND 59
        UNION ALL SELECT 7,'60 th ke atas (Lansia)', COUNT(*) FROM anggota_kk a WHERE $wargaAktif AND a.tgl_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR,a.tgl_lahir,CURDATE()) >= 60
        UNION ALL SELECT 8,'Tanggal lahir belum terisi', COUNT(*) FROM anggota_kk a WHERE $wargaAktif AND (a.tgl_lahir IS NULL OR a.tgl_lahir='0000-00-00')
    ) x ORDER BY urut");

    $pekerjaan = st_all($pdo, "SELECT COALESCE(NULLIF(TRIM(a.pekerjaan),''),'Belum terisi') AS label,
        COUNT(*) AS total FROM anggota_kk a WHERE $wargaAktif
        GROUP BY label ORDER BY total DESC, label ASC LIMIT 8");
    $pendidikan = st_all($pdo, "SELECT COALESCE(NULLIF(TRIM(a.pendidikan),''),'Belum terisi') AS label,
        COUNT(*) AS total FROM anggota_kk a WHERE $wargaAktif
        GROUP BY label ORDER BY total DESC, label ASC");
    $statusKawin = st_all($pdo, "SELECT COALESCE(NULLIF(TRIM(a.status_kawin),''),'Belum terisi') AS label,
        COUNT(*) AS total FROM anggota_kk a WHERE $wargaAktif
        GROUP BY label ORDER BY total DESC, label ASC");
    $kategoriEkonomi = st_all($pdo, "SELECT COALESCE(NULLIF(TRIM(kategori_ekonomi),''),'Belum terisi') AS label,
        COUNT(*) AS total FROM kk WHERE $kkAktif
        GROUP BY label ORDER BY total DESC, label ASC");

    $perRt = st_all($pdo, "SELECT k.rt,
        COUNT(DISTINCT k.no_kk) AS kk,
        COUNT(DISTINCT a.id) AS jiwa,
        COUNT(DISTINCT CASE WHEN UPPER(a.jenis_kelamin)='L' THEN a.id END) AS laki,
        COUNT(DISTINCT CASE WHEN UPPER(a.jenis_kelamin)='P' THEN a.id END) AS perempuan,
        COUNT(DISTINCT CASE WHEN a.tgl_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR,a.tgl_lahir,CURDATE()) BETWEEN 0 AND 4 THEN a.id END) AS balita,
        COUNT(DISTINCT CASE WHEN a.tgl_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR,a.tgl_lahir,CURDATE()) >= 60 THEN a.id END) AS lansia,
        COUNT(DISTINCT i.no_kk) AS kk_bayar,
        COALESCE(SUM(DISTINCT i.nominal),0) AS iuran_total
        FROM kk k
        LEFT JOIN anggota_kk a ON a.no_kk=k.no_kk AND $wargaAktif
        LEFT JOIN iuran_kas i ON i.no_kk=k.no_kk AND i.bulan=? AND i.tahun=?
        WHERE " . str_replace('status_warga', 'k.status_warga', $kkAktif) . "
        GROUP BY k.rt ORDER BY k.rt ASC", [$bulan, $tahun]);
    // SUM(DISTINCT nominal) di atas dapat mengecilkan total bila nominal antar-KK sama;
    // total iuran per RT yang benar diambil terpisah di bawah ini.
    $iuranRt = [];
    foreach (st_all($pdo, "SELECT rt, COALESCE(SUM(nominal),0) AS total FROM iuran_kas
        WHERE bulan=? AND tahun=? GROUP BY rt", [$bulan, $tahun]) as $r) {
        $iuranRt[(string) $r['rt']] = (float) $r['total'];
    }
    foreach ($perRt as &$r) { $r['iuran_total'] = $iuranRt[(string) $r['rt']] ?? 0; }
    unset($r);

    $iuranBulanan = array_fill(1, 12, 0.0);
    foreach (st_all($pdo, "SELECT bulan, COALESCE(SUM(nominal),0) AS total FROM iuran_kas
        WHERE tahun=? GROUP BY bulan", [$tahun]) as $r) {
        $iuranBulanan[(int) $r['bulan']] = (float) $r['total'];
    }
    $pengeluaranKategori = st_all($pdo, "SELECT COALESCE(NULLIF(TRIM(kategori),''),'Lainnya') AS label,
        COALESCE(SUM(nominal),0) AS total FROM pengeluaran
        WHERE YEAR(tanggal)=? GROUP BY label ORDER BY total DESC LIMIT 8", [$tahun]);

    $bansos = st_one($pdo, "SELECT COUNT(*) AS penerima, COUNT(DISTINCT no_kk) AS kk,
        COALESCE(SUM(nominal),0) AS total FROM bansos");
    $bansosJenis = st_all($pdo, "SELECT COALESCE(NULLIF(TRIM(jenis_bantuan),''),'Belum terisi') AS label,
        COUNT(*) AS total FROM bansos GROUP BY label ORDER BY total DESC");
    $santunan = st_one($pdo, "SELECT COUNT(*) AS penerima, COALESCE(SUM(nominal),0) AS total FROM santunan");

    $lengkap = st_one($pdo, "SELECT
        SUM(a.tgl_lahir IS NOT NULL AND a.tgl_lahir<>'0000-00-00') AS tgl_lahir,
        SUM(a.pekerjaan IS NOT NULL AND TRIM(a.pekerjaan)<>'') AS pekerjaan,
        SUM(a.pendidikan IS NOT NULL AND TRIM(a.pendidikan)<>'') AS pendidikan,
        SUM(a.status_kawin IS NOT NULL AND TRIM(a.status_kawin)<>'') AS status_kawin,
        SUM(a.jenis_kelamin IS NOT NULL AND TRIM(a.jenis_kelamin)<>'') AS jenis_kelamin
        FROM anggota_kk a WHERE $wargaAktif");
    $lengkapKk = st_one($pdo, "SELECT
        SUM(no_wa IS NOT NULL AND TRIM(no_wa)<>'') AS no_wa,
        SUM(kategori_ekonomi IS NOT NULL AND TRIM(kategori_ekonomi)<>'') AS kategori_ekonomi
        FROM kk WHERE $kkAktif");

    $tahunOpsi = array_map('intval', array_column(
        st_all($pdo, "SELECT DISTINCT tahun FROM iuran_kas ORDER BY tahun DESC"), 'tahun'));
    if (!in_array((int) date('Y'), $tahunOpsi, true)) { array_unshift($tahunOpsi, (int) date('Y')); }
    if (!in_array($tahun, $tahunOpsi, true)) { $tahunOpsi[] = $tahun; sort($tahunOpsi); $tahunOpsi = array_reverse($tahunOpsi); }
} catch (Throwable $ex) {
    error_log('statistik.php: ' . $ex->getMessage());
    http_response_code(500);
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Statistik Warga</title>'
        . '<body style="font-family:system-ui;background:var(--nav-bg);color:#fff;padding:2rem">'
        . '<h1>Statistik belum dapat dimuat</h1><p>Silakan coba lagi beberapa saat. '
        . 'Bila tetap gagal, hubungi petugas dusun.</p><p><a style="color:#ffd166" href="index.php">Kembali ke Beranda</a></p>';
    exit;
}

$totalKk = (int) ($ringkas['kk'] ?? 0);
$totalJiwa = (int) ($ringkas['jiwa'] ?? 0);
$saldoKas = (float) ($ringkas['kas_masuk'] ?? 0) - (float) ($ringkas['kas_keluar'] ?? 0);
$partisipasi = st_pct((float) ($iuranPeriode['kk_bayar'] ?? 0), (float) $totalKk);
$umurMap = [];
foreach ($umur as $u) { $umurMap[$u['label']] = (int) $u['total']; }
$balita = $umurMap['0–4 th (Balita)'] ?? 0;
$lansia = $umurMap['60 th ke atas (Lansia)'] ?? 0;
$periodeLabel = $bulanNama[$bulan] . ' ' . $tahun;

$kelengkapan = [
    ['Tanggal lahir warga', (int) ($lengkap['tgl_lahir'] ?? 0), $totalJiwa],
    ['Pekerjaan warga', (int) ($lengkap['pekerjaan'] ?? 0), $totalJiwa],
    ['Pendidikan warga', (int) ($lengkap['pendidikan'] ?? 0), $totalJiwa],
    ['Status perkawinan', (int) ($lengkap['status_kawin'] ?? 0), $totalJiwa],
    ['Jenis kelamin', (int) ($lengkap['jenis_kelamin'] ?? 0), $totalJiwa],
    ['Nomor WA kepala KK', (int) ($lengkapKk['no_wa'] ?? 0), $totalKk],
    ['Kategori ekonomi KK', (int) ($lengkapKk['kategori_ekonomi'] ?? 0), $totalKk],
];

/* Rekomendasi otomatis dari data terkini (bukan teks statis). */
$rekomendasi = [];
if ($totalKk > 0 && $partisipasi < 100) {
    $belum = $totalKk - (int) $iuranPeriode['kk_bayar'];
    $rekomendasi[] = ['💰', 'Tingkatkan partisipasi iuran ' . $periodeLabel,
        'Baru ' . st_num($iuranPeriode['kk_bayar']) . ' dari ' . st_num($totalKk) . ' KK ('
        . number_format($partisipasi, 1, ',', '.') . '%) yang tercatat membayar; '
        . st_num($belum) . ' KK belum tercatat. Prioritaskan pengingat ramah lewat RT dan WA, '
        . 'lalu umumkan rekapnya di portal agar transparan.'];
} elseif ($totalKk > 0) {
    $rekomendasi[] = ['✅', 'Partisipasi iuran ' . $periodeLabel . ' tuntas',
        'Seluruh ' . st_num($totalKk) . ' KK aktif sudah tercatat membayar. Pertahankan dengan '
        . 'pengingat awal bulan dan publikasi rekap tepat waktu.'];
}
$rtTerendah = null;
foreach ($perRt as $r) {
    if ((int) $r['kk'] >= 3) {
        $p = st_pct((float) $r['kk_bayar'], (float) $r['kk']);
        if ($rtTerendah === null || $p < $rtTerendah[1]) { $rtTerendah = [$r['rt'], $p]; }
    }
}
if ($rtTerendah !== null && $rtTerendah[1] < $partisipasi) {
    $rekomendasi[] = ['📍', 'Dampingi RT ' . $rtTerendah[0],
        'Partisipasi iurannya (' . number_format($rtTerendah[1], 1, ',', '.')
        . '%) berada di bawah rata-rata dusun pada ' . $periodeLabel
        . '. Cek kendalanya: jadwal penarikan, nominal, atau pencatatan yang terlambat.'];
}
foreach ($kelengkapan as [$nama, $terisi, $total]) {
    if ($total > 0 && st_pct((float) $terisi, (float) $total) < 80) {
        $rekomendasi[] = ['🗂️', 'Lengkapi data ' . strtolower($nama),
            'Baru ' . st_num($terisi) . ' dari ' . st_num($total) . ' ('
            . number_format(st_pct((float) $terisi, (float) $total), 1, ',', '.')
            . '%) yang terisi. Data ini menentukan ketepatan statistik umur, bantuan, dan layanan warga.'];
        break;
    }
}
if ($balita > 0 || $lansia > 0) {
    $rekomendasi[] = ['🩺', 'Sesuaikan layanan Posyandu',
        'Tercatat ' . st_num($balita) . ' balita dan ' . st_num($lansia)
        . ' lansia. Gunakan angka ini untuk menyiapkan jadwal, kader, PMT, dan kunjungan rumah '
        . 'bagi yang berhalangan hadir.'];
}
if ((int) ($bansos['penerima'] ?? 0) === 0) {
    $rekomendasi[] = ['🤝', 'Mulai pendataan penerima bantuan',
        'Belum ada penerima bansos yang tercatat di sistem. Petakan KK berdasarkan kategori ekonomi '
        . 'dan verifikasi lapangan agar penyaluran berikutnya tepat sasaran dan dapat diaudit.'];
}
$rekomendasi[] = ['🧾', 'Jaga saldo dan bukti kas',
    'Saldo kas kumulatif saat ini ' . st_rp($saldoKas) . '. Setiap pengeluaran sebaiknya disertai '
    . 'bukti/foto nota dan persetujuan, lalu direkap bulanan di halaman transparansi.'];

function st_bars(array $rows, float $denominator, string $satuan = 'jiwa'): void {
    if (!$rows) { echo '<p class="stat-empty">Belum ada data tercatat.</p>'; return; }
    $max = max(array_map(fn($r) => (float) $r['total'], $rows)) ?: 1;
    foreach ($rows as $r) {
        $v = (float) $r['total'];
        $lebar = max(2, round($v / $max * 100));
        echo '<div class="stat-bar-row"><span class="stat-bar-label">' . st_e($r['label']) . '</span>'
            . '<span class="stat-bar-track" role="img" aria-label="' . st_e($r['label']) . ': '
            . st_num($v) . ' ' . st_e($satuan) . '"><span class="stat-bar-fill" style="width:'
            . $lebar . '%"></span></span><strong>' . st_num($v) . '</strong>'
            . '<small>' . number_format(st_pct($v, $denominator), 1, ',', '.') . '%</small></div>';
    }
}

function st_columns(array $rows, bool $rupiah = false): void {
    $max = max(array_map(fn($r) => (float) $r['total'], $rows) ?: [1]) ?: 1;
    echo '<div class="stat-columns" role="img" aria-label="Grafik batang">';
    foreach ($rows as $r) {
        $v = (float) $r['total'];
        $h = $v > 0 ? max(4, round($v / $max * 100)) : 0;
        $label = preg_replace('/ th.*$/', '', (string) $r['label']);
        echo '<div class="stat-col"><strong>' . ($rupiah ? ($v >= 1000 ? st_num($v / 1000) . 'rb' : st_rp($v)) : st_num($v)) . '</strong>'
            . '<span class="stat-col-track"><span class="stat-col-fill" style="height:' . $h . '%"></span></span>'
            . '<small>' . st_e($label) . '</small></div>';
    }
    echo '</div>';
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Statistik Warga - Dusun Mendem</title>
<meta name="description" content="Statistik agregat warga Dusun Mendem: KK, jiwa, kelompok umur, per RT, iuran kas, dan bantuan.">
<link rel="stylesheet" href="app.css?v=20261218statistik1">
<style>
.stat-wrap{max-width:1180px;margin:0 auto;padding:18px 14px 44px}
.stat-hero{background:linear-gradient(135deg,#0b3b2e,var(--nav-bg) 65%);border:1px solid #c9a227;border-radius:22px;padding:26px 22px;color:#fff}
.stat-hero h1{margin:.1em 0;font-size:clamp(1.7rem,4vw,2.6rem)}
.stat-hero p{margin:.35em 0;color:#dbe7f5;max-width:760px;line-height:1.55}
.stat-filter{display:flex;flex-wrap:wrap;gap:10px;align-items:end;margin-top:16px}
.stat-filter label{font-size:.85rem;color:#dbe7f5;display:grid;gap:4px}
.stat-filter select,.stat-filter button{padding:10px 14px;border-radius:10px;border:1px solid #c9a227;font:inherit}
.stat-filter button{background:#c9a227;color:var(--nav-bg);font-weight:700;cursor:pointer}
.stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin:16px 0}
.stat-card,.stat-panel{background:#0d2138;border:1px solid rgba(201,162,39,.45);border-radius:18px;padding:18px;color:#eef4fb}
.stat-card small{color:#b9c9dc;text-transform:uppercase;letter-spacing:.04em}
.stat-card strong{display:block;font-size:1.9rem;margin:.15em 0;color:#ffd166}
.stat-card span{color:#dbe7f5;font-size:.92rem;line-height:1.45}
.stat-cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:14px;margin:14px 0}
.stat-panel h2{margin:.1em 0 .35em;font-size:1.25rem}
.stat-panel>p{color:#b9c9dc;line-height:1.5;margin:.2em 0 1em}
.stat-bar-row{display:grid;grid-template-columns:minmax(120px,1.2fr) 2fr auto 58px;gap:10px;align-items:center;margin:9px 0;font-size:.94rem}
.stat-bar-track{background:rgba(255,255,255,.12);border-radius:99px;height:14px;overflow:hidden}
.stat-bar-fill{display:block;height:100%;background:linear-gradient(90deg,#1db954,#ffd166);border-radius:99px}
.stat-bar-row small{color:#b9c9dc;text-align:right}
.stat-table{width:100%;border-collapse:collapse;font-size:.94rem}
.stat-table th,.stat-table td{padding:9px 8px;border-bottom:1px solid rgba(255,255,255,.12);text-align:right;white-space:nowrap}
.stat-table th:first-child,.stat-table td:first-child{text-align:left}
.stat-table tfoot td{font-weight:800;color:#ffd166}
.stat-scroll{overflow-x:auto}
.stat-rec{display:grid;gap:10px}
.stat-rec article{background:rgba(255,255,255,.06);border-left:4px solid #ffd166;border-radius:12px;padding:13px 15px}
.stat-rec h3{margin:.1em 0 .3em;font-size:1.02rem}.stat-rec p{margin:0;color:#dbe7f5;line-height:1.55}
.stat-empty{color:#b9c9dc}.stat-note{color:#93a9c2;font-size:.88rem;line-height:1.55}
.stat-columns{display:flex;align-items:stretch;gap:6px;height:240px;margin:8px 0 14px}.stat-col{flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;min-width:0}.stat-col strong{font-size:.78rem;color:#ffd166;white-space:nowrap}.stat-col-track{flex:1;width:100%;max-width:44px;display:flex;align-items:flex-end;background:rgba(255,255,255,.08);border-radius:8px 8px 0 0;overflow:hidden}.stat-col-fill{display:block;width:100%;background:linear-gradient(180deg,#ffd166,#1db954);border-radius:8px 8px 0 0}.stat-col small{color:#b9c9dc;font-size:.72rem;text-align:center;line-height:1.25;min-height:2.2em}
@media print{.stat-filter,.stat-print{display:none}body{background:#fff}.stat-card,.stat-panel,.stat-hero{break-inside:avoid}}
</style>
<link rel="stylesheet" href="tema.css?v=20261219temaatas10"><script src="tema.js?v=20261219temaatas10"></script></head>
<body>
<main class="stat-wrap">
  <section class="stat-hero">
    <small>📊 Portal Transparansi Dusun Mendem</small>
    <h1>Statistik Warga</h1>
    <p>Ringkasan agregat kependudukan, iuran kas, dan bantuan untuk perencanaan dusun. Halaman ini tidak menampilkan nama, NIK, nomor WA, atau alamat perorangan. Data diambil langsung dari sistem pada <?= st_e(date('d-m-Y H:i')) ?> WIB.</p>
    <form class="stat-filter" method="get" action="statistik.php">
      <label>Periode iuran
        <select name="bulan">
          <?php foreach ($bulanNama as $n => $nama): ?>
          <option value="<?= $n ?>"<?= $n === $bulan ? ' selected' : '' ?>><?= st_e($nama) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Tahun
        <select name="tahun">
          <?php foreach ($tahunOpsi as $y): ?>
          <option value="<?= $y ?>"<?= $y === $tahun ? ' selected' : '' ?>><?= $y ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button type="submit">Tampilkan</button>
      <button type="button" class="stat-print" onclick="window.print()">🖨️ Cetak</button>
    </form>
  </section>

  <section class="stat-grid" aria-label="Ringkasan utama">
    <article class="stat-card"><small>Kepala Keluarga Aktif</small><strong><?= st_num($totalKk) ?></strong><span>tersebar di <?= st_num($ringkas['rt'] ?? 0) ?> RT</span></article>
    <article class="stat-card"><small>Total Jiwa Tercatat</small><strong><?= st_num($totalJiwa) ?></strong><span><?= st_num($ringkas['laki'] ?? 0) ?> laki-laki · <?= st_num($ringkas['perempuan'] ?? 0) ?> perempuan</span></article>
    <article class="stat-card"><small>Rata-rata Jiwa / KK</small><strong><?= $totalKk ? number_format($totalJiwa / $totalKk, 1, ',', '.') : '0' ?></strong><span>berdasarkan anggota KK yang tercatat</span></article>
    <article class="stat-card"><small>Partisipasi Iuran <?= st_e($periodeLabel) ?></small><strong><?= number_format($partisipasi, 1, ',', '.') ?>%</strong><span><?= st_num($iuranPeriode['kk_bayar'] ?? 0) ?> dari <?= st_num($totalKk) ?> KK · <?= st_rp($iuranPeriode['total'] ?? 0) ?></span></article>
    <article class="stat-card"><small>Saldo Kas Kumulatif</small><strong><?= st_rp($saldoKas) ?></strong><span>masuk <?= st_rp($ringkas['kas_masuk'] ?? 0) ?> · keluar <?= st_rp($ringkas['kas_keluar'] ?? 0) ?></span></article>
    <article class="stat-card"><small>Balita &amp; Lansia</small><strong><?= st_num($balita + $lansia) ?></strong><span><?= st_num($balita) ?> balita · <?= st_num($lansia) ?> lansia untuk layanan Posyandu</span></article>
  </section>

  <section class="stat-panel">
    <h2>💡 Rekomendasi Berdasarkan Data</h2>
    <p>Rekomendasi berikut dihitung otomatis dari data terbaru dan periode yang dipilih, sehingga berubah mengikuti kondisi dusun.</p>
    <div class="stat-rec">
      <?php foreach ($rekomendasi as [$ikon, $judul, $isi]): ?>
      <article><h3><?= st_e($ikon) ?> <?= st_e($judul) ?></h3><p><?= st_e($isi) ?></p></article>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="stat-cols">
    <section class="stat-panel">
      <h2>👥 Kelompok Umur</h2>
      <p>Kelengkapan tanggal lahir <?= number_format(st_pct((float) ($ringkas['umur_terisi'] ?? 0), (float) $totalJiwa), 1, ',', '.') ?>% dari total jiwa.</p>
      <?php st_columns($umur); ?>
      <?php st_bars($umur, (float) $totalJiwa); ?>
    </section>
    <section class="stat-panel">
      <h2>🧑‍🤝‍🧑 Komposisi Warga</h2>
      <p>Jenis kelamin warga aktif yang tercatat.</p>
      <?php st_bars([
        ['label' => 'Laki-laki', 'total' => (int) ($ringkas['laki'] ?? 0)],
        ['label' => 'Perempuan', 'total' => (int) ($ringkas['perempuan'] ?? 0)],
        ['label' => 'Belum terisi', 'total' => max(0, $totalJiwa - (int) ($ringkas['laki'] ?? 0) - (int) ($ringkas['perempuan'] ?? 0))],
      ], (float) $totalJiwa); ?>
      <h2 style="margin-top:1.2em">💼 Pekerjaan Terbanyak</h2>
      <?php st_bars($pekerjaan, (float) $totalJiwa); ?>
    </section>
  </div>

  <div class="stat-cols">
    <section class="stat-panel"><h2>🎓 Pendidikan</h2><?php st_bars($pendidikan, (float) $totalJiwa); ?></section>
    <section class="stat-panel"><h2>💍 Status Perkawinan</h2><?php st_bars($statusKawin, (float) $totalJiwa); ?></section>
    <section class="stat-panel"><h2>🏠 Kategori Ekonomi KK</h2><p>Dasar awal pemetaan bantuan; tetap perlu verifikasi lapangan.</p><?php st_bars($kategoriEkonomi, (float) $totalKk, 'KK'); ?></section>
  </div>

  <section class="stat-panel">
    <h2>📍 Statistik per RT</h2>
    <p>Partisipasi iuran dihitung dari KK yang tercatat membayar pada <?= st_e($periodeLabel) ?>.</p>
    <div class="stat-scroll"><table class="stat-table">
      <caption class="stat-note" style="text-align:left;padding-bottom:8px">Jumlah KK, jiwa, dan iuran menurut RT</caption>
      <thead><tr><th>RT</th><th>KK</th><th>Jiwa</th><th>Laki-laki</th><th>Perempuan</th><th>Balita</th><th>Lansia</th><th>KK Bayar Iuran</th><th>Partisipasi</th><th>Iuran Periode Ini</th></tr></thead>
      <tbody>
      <?php if (!$perRt): ?><tr><td colspan="10" style="text-align:left">Belum ada data RT tercatat.</td></tr><?php endif; ?>
      <?php foreach ($perRt as $r): ?>
        <tr>
          <td><strong>RT <?= st_e($r['rt'] ?: '-') ?></strong></td>
          <td><?= st_num($r['kk']) ?></td><td><?= st_num($r['jiwa']) ?></td>
          <td><?= st_num($r['laki']) ?></td><td><?= st_num($r['perempuan']) ?></td>
          <td><?= st_num($r['balita']) ?></td><td><?= st_num($r['lansia']) ?></td>
          <td><?= st_num($r['kk_bayar']) ?></td>
          <td><?= number_format(st_pct((float) $r['kk_bayar'], (float) $r['kk']), 1, ',', '.') ?>%</td>
          <td><?= st_rp($r['iuran_total']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td>Total Dusun</td><td><?= st_num($totalKk) ?></td><td><?= st_num($totalJiwa) ?></td>
        <td><?= st_num($ringkas['laki'] ?? 0) ?></td><td><?= st_num($ringkas['perempuan'] ?? 0) ?></td>
        <td><?= st_num($balita) ?></td><td><?= st_num($lansia) ?></td>
        <td><?= st_num($iuranPeriode['kk_bayar'] ?? 0) ?></td>
        <td><?= number_format($partisipasi, 1, ',', '.') ?>%</td>
        <td><?= st_rp($iuranPeriode['total'] ?? 0) ?></td></tr></tfoot>
    </table></div>
  </section>

  <div class="stat-cols">
    <section class="stat-panel">
      <h2>💰 Iuran Kas per Bulan <?= $tahun ?></h2>
      <p>Total iuran yang tercatat setiap bulan pada tahun terpilih.</p>
      <?php $rowsIuran=[]; foreach ($iuranBulanan as $n=>$v) { $rowsIuran[]=['label'=>substr($bulanNama[$n],0,3),'total'=>$v]; } st_columns($rowsIuran, true); ?>
      <?php
        $rows = [];
        foreach ($iuranBulanan as $n => $v) { $rows[] = ['label' => $bulanNama[$n], 'total' => $v]; }
        $totalTahun = array_sum($iuranBulanan);
        foreach ($rows as $r) {
            echo '<div class="stat-bar-row"><span class="stat-bar-label">' . st_e($r['label']) . '</span>'
                . '<span class="stat-bar-track"><span class="stat-bar-fill" style="width:'
                . ($totalTahun > 0 ? max(2, round($r['total'] / max($iuranBulanan ?: [1]) * 100)) : 2)
                . '%"></span></span><strong>' . st_rp($r['total']) . '</strong><small>'
                . number_format(st_pct((float) $r['total'], (float) $totalTahun), 1, ',', '.') . '%</small></div>';
        }
      ?>
    </section>
    <section class="stat-panel">
      <h2>🧾 Pengeluaran per Kategori <?= $tahun ?></h2>
      <p>Pengeluaran kas yang tercatat pada tahun terpilih, dari yang terbesar.</p>
      <?php if (!$pengeluaranKategori): ?><p class="stat-empty">Belum ada pengeluaran tercatat pada <?= $tahun ?>.</p>
      <?php else: $totalKeluarTahun = array_sum(array_column($pengeluaranKategori, 'total')); ?>
        <?php foreach ($pengeluaranKategori as $r): ?>
        <div class="stat-bar-row"><span class="stat-bar-label"><?= st_e($r['label']) ?></span>
          <span class="stat-bar-track"><span class="stat-bar-fill" style="width:<?= max(2, round($r['total'] / max(array_column($pengeluaranKategori, 'total')) * 100)) ?>%"></span></span>
          <strong><?= st_rp($r['total']) ?></strong><small><?= number_format(st_pct((float) $r['total'], (float) $totalKeluarTahun), 1, ',', '.') ?>%</small></div>
        <?php endforeach; ?>
      <?php endif; ?>
      <h2 style="margin-top:1.2em">🤝 Bantuan &amp; Santunan</h2>
      <p>Penerima bansos tercatat: <strong><?= st_num($bansos['penerima'] ?? 0) ?></strong> orang dari <?= st_num($bansos['kk'] ?? 0) ?> KK (<?= st_rp($bansos['total'] ?? 0) ?>).<br>
      Santunan tercatat: <strong><?= st_num($santunan['penerima'] ?? 0) ?></strong> penerima (<?= st_rp($santunan['total'] ?? 0) ?>).</p>
      <?php st_bars($bansosJenis, (float) ($bansos['penerima'] ?? 0), 'penerima'); ?>
    </section>
  </div>

  <section class="stat-panel">
    <h2>🗂️ Kelengkapan Data</h2>
    <p>Semakin lengkap data, semakin tepat statistik dan penyaluran bantuan. Persentase berikut menunjukkan data yang sudah terisi.</p>
    <?php foreach ($kelengkapan as [$nama, $terisi, $total]): $p = st_pct((float) $terisi, (float) $total); ?>
    <div class="stat-bar-row"><span class="stat-bar-label"><?= st_e($nama) ?></span>
      <span class="stat-bar-track" role="img" aria-label="<?= st_e($nama) ?> terisi <?= number_format($p, 1, ',', '.') ?> persen">
      <span class="stat-bar-fill" style="width:<?= max(2, round($p)) ?>%"></span></span>
      <strong><?= st_num($terisi) ?>/<?= st_num($total) ?></strong><small><?= number_format($p, 1, ',', '.') ?>%</small></div>
    <?php endforeach; ?>
    <p class="stat-note">Catatan: jiwa dihitung dari anggota KK berstatus aktif/hidup; KK dihitung dari KK berstatus aktif. Kategori “Belum terisi” ditampilkan apa adanya agar petugas tahu data yang perlu dilengkapi, bukan disembunyikan.</p>
  </section>
</main>
<script src="shell.js?v=audit20261220"></script>
</body>
</html>
