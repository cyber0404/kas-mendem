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
        $rt=$_POST['rt']??'';$hari=$_POST['hari']??'';
        if(!in_array($rt,lw_rt_list(),true)||!in_array($hari,lw_hari_list(),true)){$msg='RT atau hari belum benar.';}
        elseif(!lw_can_manage_rt($rt)){http_response_code(403);exit('RT hanya dapat mengelola wilayahnya.');}
        else{
            $st=$pdo->prepare("INSERT INTO ronda_jadwal(rt,hari,jam_mulai,jam_selesai,petugas,titik_kumpul,keterangan) VALUES(?,?,?,?,?,?,?)");
            $st->execute([$rt,$hari,($_POST['jam_mulai']??'')?:null,($_POST['jam_selesai']??'')?:null,trim($_POST['petugas']??''),trim($_POST['titik_kumpul']??''),trim($_POST['keterangan']??'')]);
            header('Location: ronda.php?rt='.$rt.'&ok=1');exit;
        }
    }
    if($aksi==='hapus'){
        $id=(int)($_POST['id']??0);
        $st=$pdo->prepare("SELECT rt FROM ronda_jadwal WHERE id=?");$st->execute([$id]);$row=$st->fetch(PDO::FETCH_ASSOC);
        if($row&&lw_can_manage_rt($row['rt']))$pdo->prepare("DELETE FROM ronda_jadwal WHERE id=?")->execute([$id]);
        header('Location: ronda.php?ok=1');exit;
    }
}
$filter=$_GET['rt']??'Semua';
if(!in_array($filter,array_merge(['Semua'],lw_rt_list()),true))$filter='Semua';
$semua=lw_ronda_all($pdo);
$malam=lw_ronda_malam_ini($pdo);
$perRt=[];foreach(lw_rt_list() as $rt){$perRt[$rt]=[];foreach(lw_hari_list() as $hari)$perRt[$rt][$hari]=[];}
foreach($semua as $r){if(isset($perRt[$r['rt']][$r['hari']]))$perRt[$r['rt']][$r['hari']][]=$r;}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Jadwal Ronda per RT - Dusun Mendem</title><link rel="stylesheet" href="app.css?v=20261216menu54"><?php lw_style(); ?><link rel="stylesheet" href="tema.css?v=20261219temaatas10"><script src="tema.js?v=20261219temaatas10"></script></head><body>
<main class="lw-wrap">
<section class="lw-hero"><span class="lw-badge">KEAMANAN LINGKUNGAN</span><h1>🛡️ Jadwal Ronda per RT</h1><p>Ronda malam RT 015, RT 016, dan RT 017 Dusun Mendem. Jadwal malam ini ditandai khusus agar warga mudah memeriksa petugas, jam, dan titik kumpul.</p></section>
<?php if(isset($_GET['ok'])): ?><div class="lw-card"><p>✅ Jadwal ronda berhasil diperbarui.</p></div><?php endif; ?>
<?php if($msg): ?><div class="lw-empty"><?=lw_h($msg)?></div><?php endif; ?>
<section class="lw-card lw-tonight"><h2>🌙 Ronda Malam Ini — <?=lw_h(lw_tanggal_id(date('Y-m-d')))?></h2>
<div class="lw-grid">
<?php foreach($malam as $rt=>$rows): ?><div class="lw-card lw-rt"><h3>RT <?=lw_h($rt)?></h3><?php if(!$rows): ?><p class="lw-muted">Jadwal malam ini belum diisi pengurus RT.</p><?php else: foreach($rows as $r): ?><p><strong><?=lw_h($r['petugas']?:'Petugas belum ditulis')?></strong><br><span class="lw-badge"><?=lw_h(lw_jam($r['jam_mulai'],$r['jam_selesai']))?></span><?php if($r['titik_kumpul']): ?><br><span class="lw-muted">Titik kumpul: <?=lw_h($r['titik_kumpul'])?></span><?php endif; ?><?php if($r['keterangan']): ?><br><span class="lw-muted"><?=lw_h($r['keterangan'])?></span><?php endif; ?></p><?php endforeach; endif; ?></div><?php endforeach; ?>
</div></section>
<nav class="lw-filter" aria-label="Filter RT"><a href="ronda.php" class="<?=$filter==='Semua'?'aktif':''?>">Semua RT</a><?php foreach(lw_rt_list() as $rt): ?><a href="ronda.php?rt=<?=$rt?>" class="<?=$filter===$rt?'aktif':''?>">RT <?=$rt?></a><?php endforeach; ?></nav>
<?php foreach($perRt as $rt=>$hariRows): if($filter!=='Semua'&&$filter!==$rt)continue; ?>
<section class="lw-card"><h2>Jadwal Mingguan RT <?=lw_h($rt)?></h2><div class="lw-tablewrap"><table class="lw-table"><thead><tr><th>Hari</th><th>Petugas Ronda</th><th>Jam</th><th>Titik Kumpul</th><th>Keterangan</th><?php if(lw_can_manage_rt($rt)): ?><th>Aksi</th><?php endif; ?></tr></thead><tbody>
<?php foreach($hariRows as $hari=>$rows): ?><tr<?= $hari===lw_hari_ini()?' class="lw-tonight"':'' ?>><td><strong><?=lw_h($hari)?></strong><?= $hari===lw_hari_ini()?' <span class="lw-badge gold">Malam ini</span>':'' ?></td><?php if(!$rows): ?><td colspan="4" class="lw-muted">Belum diisi</td><?php if(lw_can_manage_rt($rt)): ?><td></td><?php endif; ?><?php else: ?><td><?php foreach($rows as $r): ?><div><?=lw_h($r['petugas']?:'Petugas belum ditulis')?></div><?php endforeach; ?></td><td><?php foreach($rows as $r): ?><div><?=lw_h(lw_jam($r['jam_mulai'],$r['jam_selesai']))?></div><?php endforeach; ?></td><td><?php foreach($rows as $r): ?><div><?=lw_h($r['titik_kumpul']?:'-')?></div><?php endforeach; ?></td><td><?php foreach($rows as $r): ?><div><?=lw_h($r['keterangan']?:'-')?></div><?php endforeach; ?></td><?php if(lw_can_manage_rt($rt)): ?><td><?php foreach($rows as $r): ?><form method="post" onsubmit="return confirm('Hapus jadwal ronda ini?')" style="margin:3px 0"><?=csrf_field()?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button class="lw-btn danger" type="submit">Hapus</button></form><?php endforeach; ?></td><?php endif; ?><?php endif; ?></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endforeach; ?>
<section class="lw-grid">
<div class="lw-card"><h3>🔔 Tanda Bahaya</h3><p>Gunakan kentongan atau grup WhatsApp RT bila ada kejadian mencurigakan, kebakaran, atau warga membutuhkan pertolongan.</p></div>
<div class="lw-card"><h3>👋 Tamu Menginap</h3><p>Tamu yang menginap sebaiknya dilaporkan kepada pengurus RT setempat demi ketertiban lingkungan.</p></div>
<div class="lw-card"><h3>🔦 Keliling Bertahap</h3><p>Petugas dianjurkan berkeliling pada jam rawan dan memastikan lampu jalan serta rumah kosong terpantau.</p></div>
</section>
<?php if(lw_can_manage()): ?>
<section class="lw-card"><h2>✏️ Kelola Jadwal Ronda</h2><p class="lw-muted">Khusus petugas yang sudah login. Akun RT hanya dapat mengelola jadwal RT-nya; Kadus/RW dapat mengelola semua RT. Satu hari dapat diisi beberapa kelompok petugas.</p>
<form method="post" class="lw-form"><?=csrf_field()?><input type="hidden" name="aksi" value="tambah">
<label>RT<select name="rt" required><?php foreach(lw_rt_list() as $rt): if(!lw_can_manage_rt($rt))continue; ?><option value="<?=$rt?>"<?= $filter===$rt?' selected':'' ?>>RT <?=$rt?></option><?php endforeach; ?></select></label>
<label>Hari<select name="hari" required><?php foreach(lw_hari_list() as $hari): ?><option value="<?=$hari?>"<?= $hari===lw_hari_ini()?' selected':'' ?>><?=$hari?></option><?php endforeach; ?></select></label>
<label>Jam mulai<input type="time" name="jam_mulai" value="22:00"></label>
<label>Jam selesai<input type="time" name="jam_selesai" value="04:00"></label>
<label class="lw-wide">Nama petugas/kelompok<input name="petugas" required placeholder="Contoh: Kelompok 1 — nama-nama petugas"></label>
<label>Titik kumpul<input name="titik_kumpul" placeholder="Contoh: Pos ronda RT"></label>
<label>Keterangan<input name="keterangan" placeholder="Contoh: bawa senter dan kentongan"></label>
<div class="lw-wide"><button class="lw-btn" type="submit">Simpan Jadwal Ronda</button></div></form></section>
<?php else: ?><section class="lw-card"><p>Pengurus RT dapat <a href="login.php">login</a> untuk mengisi jadwal ronda wilayahnya.</p></section><?php endif; ?>
<p><a class="lw-btn alt" href="index.php">← Kembali ke Beranda</a> <a class="lw-btn" href="posyandu.php">Posyandu Balita →</a></p>
</main>
<footer style="text-align:center;padding:24px;color:#cbd5e1"><strong>Kas Warga Dusun Mendem</strong><br><em>Created by Cyber 004</em></footer>
<script src="shell.js?v=audit20261220"></script><script src="app.js?v=20261219l"></script><script src="drawer.js?v=20261216menu53"></script>
</body></html>
