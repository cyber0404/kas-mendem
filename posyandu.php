<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/keamanan.php';
sesi_aman();
require_once __DIR__.'/layanan_warga.php';
lw_ensure_tables($pdo);
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!lw_can_manage()){http_response_code(403);exit('Tidak berhak.');}
    csrf_check();
    $aksi=$_POST['aksi']??'';
    if($aksi==='tambah'){
        $rt=$_POST['rt']??'Semua';
        if(!in_array($rt,array_merge(['Semua'],lw_rt_list()),true))$rt='Semua';
        if(lw_role()==='rt'&&!lw_can_manage_rt($rt)){http_response_code(403);exit('RT hanya dapat mengelola wilayahnya.');}
        $tanggal=$_POST['tanggal']??'';
        if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$tanggal)){
            $st=$pdo->prepare("INSERT INTO posyandu_jadwal(tanggal,jam_mulai,jam_selesai,tempat,rt,kegiatan,petugas,keterangan) VALUES(?,?,?,?,?,?,?,?)");
            $st->execute([$tanggal,($_POST['jam_mulai']??'')?:null,($_POST['jam_selesai']??'')?:null,trim($_POST['tempat']??''),$rt,trim($_POST['kegiatan']??'Penimbangan dan pemantauan tumbuh kembang balita'),trim($_POST['petugas']??''),trim($_POST['keterangan']??'')]);
            header('Location: posyandu.php?ok=1');exit;
        }
        $msg='Tanggal jadwal belum benar.';
    }
    if($aksi==='hapus'){
        $id=(int)($_POST['id']??0);
        $st=$pdo->prepare("SELECT rt FROM posyandu_jadwal WHERE id=?");$st->execute([$id]);$row=$st->fetch(PDO::FETCH_ASSOC);
        if($row&&(lw_role()!=='rt'||lw_can_manage_rt($row['rt']))){
            $pdo->prepare("DELETE FROM posyandu_jadwal WHERE id=?")->execute([$id]);
        }
        header('Location: posyandu.php?ok=1');exit;
    }
}
$stats=lw_balita_stats($pdo);
$jadwal=lw_posyandu_upcoming($pdo,12);
$semua=lw_can_manage()?lw_posyandu_all($pdo):[];
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Posyandu Balita - Dusun Mendem</title><link rel="stylesheet" href="app.css?v=20261216menu54"><?php lw_style(); ?><link rel="stylesheet" href="tema.css?v=20261219temaatas10"><script src="tema.js?v=20261219temaatas10"></script></head><body>
<main class="lw-wrap">
<section class="lw-hero"><span class="lw-badge">KESEHATAN BALITA</span><h1>👶 Posyandu Balita Dusun Mendem</h1><p>Jadwal, data agregat balita per RT, dan panduan layanan posyandu. Nama anak tidak ditampilkan ke publik; halaman ini hanya menampilkan jumlah balita agar privasi keluarga tetap terjaga.</p></section>
<?php if(isset($_GET['ok'])): ?><div class="lw-card"><p>✅ Jadwal posyandu berhasil diperbarui.</p></div><?php endif; ?>
<?php if($msg): ?><div class="lw-empty"><?=lw_h($msg)?></div><?php endif; ?>
<section class="lw-grid" aria-label="Ringkasan balita">
<div class="lw-card"><div class="lw-big"><?=number_format($stats['total'],0,',','.')?></div><p><strong>Total balita 0-59 bulan</strong><br><span class="lw-muted">Berdasarkan tanggal lahir pada data penduduk.</span></p></div>
<?php foreach($stats['per_rt'] as $rt=>$jumlah): ?><div class="lw-card lw-rt"><div class="lw-big"><?=number_format($jumlah,0,',','.')?></div><p><strong>Balita RT <?=lw_h($rt)?></strong></p></div><?php endforeach; ?>
</section>
<section class="lw-grid2">
<div class="lw-card"><h2>Kelompok umur</h2><?php foreach($stats['kelompok'] as $label=>$jumlah): ?><p><span class="lw-badge gold"><?=lw_h($label)?></span> <strong><?=number_format($jumlah,0,',','.')?> anak</strong></p><?php endforeach; ?><p class="lw-muted">Laki-laki: <?=number_format($stats['laki'],0,',','.')?> · Perempuan: <?=number_format($stats['perempuan'],0,',','.')?></p></div>
<div class="lw-card"><h2>Yang perlu dibawa</h2><ul><li>Buku KIA / buku posyandu anak.</li><li>Kartu Keluarga bila baru pertama kali datang.</li><li>Catatan imunisasi dan obat/vitamin yang sedang dikonsumsi.</li><li>Datang sesuai jadwal RT agar antrean lebih tertib.</li></ul></div>
</section>
<section class="lw-card"><h2>📅 Jadwal Posyandu Berikutnya</h2>
<?php if(!$jadwal): ?><div class="lw-empty"><strong>Jadwal berikutnya belum diumumkan.</strong><br>Kader posyandu atau pengurus RT dapat masuk sebagai petugas lalu mengisi jadwal pada formulir di halaman ini. Warga tidak perlu menebak tanggal; pengumuman resmi akan tampil di sini dan di beranda.</div>
<?php else: ?><div class="lw-tablewrap"><table class="lw-table"><thead><tr><th>Tanggal</th><th>Jam</th><th>Wilayah</th><th>Tempat</th><th>Kegiatan</th><th>Petugas</th></tr></thead><tbody>
<?php foreach($jadwal as $j): ?><tr><td><strong><?=lw_h(lw_tanggal_id($j['tanggal']))?></strong><?php if($j['keterangan']): ?><br><span class="lw-muted"><?=lw_h($j['keterangan'])?></span><?php endif; ?></td><td><?=lw_h(lw_jam($j['jam_mulai'],$j['jam_selesai']))?></td><td><?= $j['rt']==='Semua'?'Semua RT':'RT '.lw_h($j['rt']) ?></td><td><?=lw_h($j['tempat']?:'Sesuai pengumuman kader')?></td><td><?=lw_h($j['kegiatan'])?></td><td><?=lw_h($j['petugas']?:'Kader posyandu')?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<section class="lw-grid">
<div class="lw-card"><h3>⚖️ Timbang & Ukur</h3><p>Berat badan, tinggi/panjang badan, dan lingkar kepala dicatat untuk memantau tumbuh kembang.</p></div>
<div class="lw-card"><h3>💉 Imunisasi</h3><p>Ikuti jadwal imunisasi dari petugas kesehatan dan bawa buku KIA agar riwayat anak lengkap.</p></div>
<div class="lw-card"><h3>🥣 PMT & Gizi</h3><p>Pemberian makanan tambahan dan penyuluhan gizi membantu mencegah stunting sejak dini.</p></div>
<div class="lw-card"><h3>🩺 Rujukan</h3><p>Anak sakit, berat tidak naik, atau perkembangan terlambat akan diarahkan ke puskesmas.</p></div>
</section>
<?php if(lw_can_manage()): ?>
<section class="lw-card"><h2>✏️ Kelola Jadwal Posyandu</h2><p class="lw-muted">Khusus petugas yang sudah login. Isi jadwal resmi dari kader/puskesmas; jangan mengisi tanggal perkiraan.</p>
<form method="post" class="lw-form"><?=csrf_field()?><input type="hidden" name="aksi" value="tambah">
<label>Tanggal<input type="date" name="tanggal" required></label>
<label>Jam mulai<input type="time" name="jam_mulai"></label>
<label>Jam selesai<input type="time" name="jam_selesai"></label>
<label>Wilayah<select name="rt"><option value="Semua">Semua RT</option><?php foreach(lw_rt_list() as $rt): ?><option value="<?=$rt?>">RT <?=$rt?></option><?php endforeach; ?></select></label>
<label>Tempat<input name="tempat" placeholder="Contoh: Posyandu / balai dusun"></label>
<label>Petugas/kader<input name="petugas" placeholder="Nama kader atau tim"></label>
<label class="lw-wide">Kegiatan<input name="kegiatan" value="Penimbangan dan pemantauan tumbuh kembang balita"></label>
<label class="lw-wide">Keterangan<textarea name="keterangan" rows="2" placeholder="Contoh: bawa buku KIA; pembagian PMT"></textarea></label>
<div class="lw-wide"><button class="lw-btn" type="submit">Simpan Jadwal</button></div></form>
<?php if($semua): ?><h3 style="margin-top:24px">Jadwal tersimpan</h3><div class="lw-tablewrap"><table class="lw-table"><thead><tr><th>Tanggal</th><th>Wilayah</th><th>Tempat</th><th>Aksi</th></tr></thead><tbody><?php foreach($semua as $j): ?><tr><td><?=lw_h(lw_tanggal_id($j['tanggal']))?></td><td><?= $j['rt']==='Semua'?'Semua RT':'RT '.lw_h($j['rt']) ?></td><td><?=lw_h($j['tempat'])?></td><td><form method="post" onsubmit="return confirm('Hapus jadwal ini?')"><?=csrf_field()?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?=(int)$j['id']?>"><button class="lw-btn danger" type="submit">Hapus</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php else: ?><section class="lw-card"><p>Petugas kader/RT dapat <a href="login.php">login</a> untuk mengisi atau memperbarui jadwal posyandu.</p></section><?php endif; ?>
<p><a class="lw-btn alt" href="index.php">← Kembali ke Beranda</a> <a class="lw-btn" href="ronda.php">Jadwal Ronda per RT →</a></p>
</main>
<footer style="text-align:center;padding:24px;color:#cbd5e1"><strong>Kas Warga Dusun Mendem</strong><br><em>Created by Cyber 004</em></footer>
<script src="shell.js?v=audit20261220"></script><script src="app.js?v=20261219l"></script><script src="drawer.js?v=20261216menu53"></script>
</body></html>
