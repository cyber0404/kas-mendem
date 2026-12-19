<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
require_once __DIR__ . '/config.php';
function keluar(array $data, int $kode = 200): void { http_response_code($kode); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
$rt = preg_replace('/\D/', '', (string)($_GET['rt'] ?? ''));
$rt = str_pad($rt, 3, '0', STR_PAD_LEFT);
if (!in_array($rt, ['015','016','017'], true)) keluar(['ok'=>false,'pesan'=>'RT tidak valid.'], 422);
$q = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) keluar(['ok'=>true,'rt'=>$rt,'hasil'=>[],'pesan'=>'Ketik minimal 2 huruf nama atau angka No KK.']);
if (mb_strlen($q) > 60) keluar(['ok'=>false,'pesan'=>'Kata pencarian terlalu panjang.'], 422);
$bulan = max(1, min(12, (int)($_GET['bulan'] ?? date('n'))));
$tahun = max(2020, min(2100, (int)($_GET['tahun'] ?? date('Y'))));
$namaBulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$periode = $namaBulan[$bulan] . ' ' . $tahun;
try {
    $tarif = 10000;
    try { $v = $pdo->query("SELECT nominal_iuran_default FROM pengaturan WHERE id=1")->fetchColumn(); if ($v !== false && (int)$v > 0) $tarif = (int)$v; } catch (Throwable $e) {}
    $like = '%' . str_replace(['\\','%','_'], ['\\\\','\\%','\\_'], $q) . '%';
    $st = $pdo->prepare("SELECT no_kk, nama_kepala, rt, created_at FROM kk WHERE status_warga='aktif' AND LPAD(TRIM(rt),3,'0')=? AND (nama_kepala LIKE ? OR no_kk LIKE ?) ORDER BY nama_kepala ASC LIMIT 8");
    $st->execute([$rt, $like, $like]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    $hasil = [];
    $sekarang = new DateTimeImmutable('first day of this month');
    $terpilih = new DateTimeImmutable(sprintf('%04d-%02d-01', $tahun, $bulan));
    foreach ($rows as $r) {
        $awalData = $terpilih;
        if (!empty($r['created_at'])) { $c = new DateTimeImmutable((string)$r['created_at']); $awalData = $c->modify('first day of this month')->setTime(0,0); }
        $stI = $pdo->prepare("SELECT bulan, tahun, nominal, tanggal_bayar FROM iuran_kas WHERE no_kk=? ORDER BY tahun, bulan");
        $stI->execute([$r['no_kk']]);
        $bayar = [];
        foreach ($stI->fetchAll(PDO::FETCH_ASSOC) as $i) $bayar[sprintf('%04d-%02d', (int)$i['tahun'], (int)$i['bulan'])] = $i;
        $riwayat = []; $bulanTunggakan = [];
        for ($k = 11; $k >= 0; $k--) {
            $d = $terpilih->modify('-' . $k . ' months'); $key = $d->format('Y-m');
            $label = $namaBulan[(int)$d->format('n')] . ' ' . $d->format('Y');
            if ($d < $awalData) { $riwayat[] = ['bulan'=>$label,'status'=>'belum-ada-data','label'=>'Belum ada data di sistem','tanggal'=>null,'nominal'=>null]; continue; }
            if ($d > $sekarang) { $riwayat[] = ['bulan'=>$label,'status'=>'belum-jatuh-tempo','label'=>'Belum jatuh tempo','tanggal'=>null,'nominal'=>null]; continue; }
            if (isset($bayar[$key])) { $tgl = $bayar[$key]['tanggal_bayar'] ? date('d-m-Y', strtotime((string)$bayar[$key]['tanggal_bayar'])) : null; $riwayat[] = ['bulan'=>$label,'status'=>'sudah','label'=>'Sudah Bayar','tanggal'=>$tgl,'nominal'=>(int)$bayar[$key]['nominal']]; }
            else { $riwayat[] = ['bulan'=>$label,'status'=>'belum','label'=>'Belum Bayar','tanggal'=>null,'nominal'=>null]; $bulanTunggakan[] = $label; }
        }
        $batas = $terpilih > $sekarang ? $sekarang : $terpilih;
        $totalBulanTunggakan = 0; $daftarTunggakan = [];
        if ($batas >= $awalData) {
            $d = $awalData;
            while ($d <= $batas) { $key = $d->format('Y-m'); if (!isset($bayar[$key])) { $totalBulanTunggakan++; $daftarTunggakan[] = $namaBulan[(int)$d->format('n')] . ' ' . $d->format('Y'); } $d = $d->modify('+1 month'); }
        }
        $keyTerpilih = $terpilih->format('Y-m');
        if ($terpilih < $awalData) { $status = 'belum-ada-data'; $statusLabel = 'Belum ada data di sistem'; $nominalPeriode = null; }
        elseif ($terpilih > $sekarang) { $status = 'belum-jatuh-tempo'; $statusLabel = 'Belum jatuh tempo'; $nominalPeriode = null; }
        elseif (isset($bayar[$keyTerpilih])) { $status = 'sudah'; $statusLabel = 'Sudah Bayar ke RT ' . $rt; $nominalPeriode = (int)$bayar[$keyTerpilih]['nominal']; }
        else { $status = 'belum'; $statusLabel = 'Belum Bayar'; $nominalPeriode = 0; }
        $noKk = preg_replace('/\D/', '', (string)$r['no_kk']);
        $mask = '•••• •••• •••• ' . substr($noKk, -4);
        $hasil[] = ['nama'=>(string)$r['nama_kepala'],'no_kk_mask'=>$mask,'rt'=>$rt,'periode'=>$periode,'status'=>$status,'status_label'=>$statusLabel,'nominal_periode'=>$nominalPeriode,'tarif'=>$tarif,'tunggakan'=>$totalBulanTunggakan * $tarif,'tunggakan_bulan'=>$totalBulanTunggakan,'daftar_tunggakan'=>array_slice($daftarTunggakan, -24),'riwayat'=>$riwayat];
    }
    keluar(['ok'=>true,'rt'=>$rt,'periode'=>$periode,'hasil'=>$hasil,'pesan'=>count($hasil) ? '' : 'Tidak ditemukan di RT ' . $rt . ' untuk pencarian tersebut.']);
} catch (Throwable $e) { keluar(['ok'=>false,'pesan'=>'Pencarian belum bisa dimuat. Coba lagi sebentar.'], 500); }
