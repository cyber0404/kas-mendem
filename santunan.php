<?php require 'config.php';require '_santunan.php';santunan_ensure($pdo);
if(empty($_SESSION['user'])){header('Location: login.php');exit;}
$msg='';
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
 $aksi=$_POST['aksi']??'';
 if($aksi==='hapus'){$pdo->prepare('DELETE FROM santunan WHERE id=?')->execute([(int)$_POST['id']]);$msg='Penerima santunan dihapus.';}
 else{$nom=(float)preg_replace('/[^0-9]/','',$_POST['nominal']??'0');
  $data=[trim($_POST['no_kk']??''),trim($_POST['nama']??''),trim($_POST['nik']??''),trim($_POST['rt']??''),trim($_POST['rw']??'005'),trim($_POST['kategori']??''),trim($_POST['tahun_hijriah']??''),trim($_POST['periode']??'Syawal'),$nom,trim($_POST['sumber_custom']??'')!==''?trim($_POST['sumber_custom']):trim($_POST['sumber']??''),trim($_POST['status']??'Terdaftar'),trim($_POST['keterangan']??'')];
  if($aksi==='edit'){$data[]=(int)$_POST['id'];$pdo->prepare('UPDATE santunan SET no_kk=?,nama=?,nik=?,rt=?,rw=?,kategori=?,tahun_hijriah=?,periode=?,nominal=?,sumber=?,status=?,keterangan=? WHERE id=?')->execute($data);$msg='Santunan diperbarui.';}
  else{$pdo->prepare('INSERT INTO santunan(no_kk,nama,nik,rt,rw,kategori,tahun_hijriah,periode,nominal,sumber,status,keterangan) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')->execute($data);$msg='Penerima santunan ditambahkan.';}}
 header('Location: santunan.php?ok='.urlencode($msg));exit;}
$rows=$pdo->query('SELECT * FROM santunan ORDER BY tahun_hijriah DESC,rt,nama')->fetchAll();
$kandidat=santunan_kandidat($pdo);
$edit=null;if(isset($_GET['edit']))foreach($rows as $r)if((int)$r['id']===(int)$_GET['edit'])$edit=$r;
function sel($name,$val,$opts){echo '<select name="'.$name.'">';foreach($opts as $o)echo '<option'.($o===$val?' selected':'').'>'.htmlspecialchars($o).'</option>';echo '</select>';}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Santunan Halal Bihalal Mendem</title><link rel="stylesheet" href="app.css?v=20261216menu53"><link rel="stylesheet" href="tema.css?v=20261219temaatas10"><script src="tema.js?v=20261219temaatas10"></script></head><body>
<main class="wrap"><section class="card"><h1>🤲 Santunan Sosial Halal Bihalal</h1><p>Santunan tahunan bulan Syawal untuk Lansia, Anak Yatim, Penyandang Disabilitas, dan Janda. Tampil otomatis di index.</p>
<?php if(isset($_GET['ok']))echo '<p style="background:#14532d;padding:10px;border-radius:10px">✅ '.htmlspecialchars($_GET['ok']).'</p>';?>
<h2><?= $edit?'✏️ Edit Penerima':'➕ Tambah Penerima' ?></h2>
<form method="post" style="display:grid;gap:8px">
<input type="hidden" name="aksi" value="<?= $edit?'edit':'tambah' ?>"><?php if($edit)echo '<input type="hidden" name="id" value="'.(int)$edit['id'].'">';?>
<label>Nama<input name="nama" required value="<?= htmlspecialchars($edit['nama']??'') ?>"></label>
<label>No KK<input name="no_kk" value="<?= htmlspecialchars($edit['no_kk']??'') ?>"></label>
<label>NIK<input name="nik" value="<?= htmlspecialchars($edit['nik']??'') ?>"></label>
<label>RT<?php sel('rt',$edit['rt']??'015',['015','016','017','099']);?></label>
<label>Kategori<?php sel('kategori',$edit['kategori']??'Lansia',['Lansia','Anak Yatim','Penyandang Disabilitas','Janda','Lainnya']);?></label>
<label>Tahun Hijriah<input name="tahun_hijriah" placeholder="1447" value="<?= htmlspecialchars($edit['tahun_hijriah']??'1447') ?>"></label>
<label>Periode<input name="periode" value="<?= htmlspecialchars($edit['periode']??'Syawal') ?>"></label>
<label>Nominal (Rp)<input name="nominal" type="number" value="<?= htmlspecialchars($edit['nominal']??'0') ?>"></label>
<label>Sumber<?php sel('sumber',$edit['sumber']??'Kas Dusun',['Kas Warga','Kepemudaan','Donatur','Dana Desa','Lainnya']);?></label>
<label>Status<?php sel('status',$edit['status']??'Terdaftar',['Terdaftar','Sudah Diterima','Belum Diterima']);?></label>
<label>Sumber custom (manual)<input name="sumber_custom" placeholder="Contoh: Kepemudaan RT 015 / Kas Warga"></label>
<label>Keterangan custom<input name="keterangan" value="<?= htmlspecialchars($edit['keterangan']??'') ?>"></label>
<button class="btn">💾 Simpan Santunan</button></form></section>
<section class="card"><h2>⭐ Rekomendasi Otomatis dari Data KK</h2><p>Diambil otomatis: lansia umur 60+, anak yatim/piatu, penyandang disabilitas, dan janda.</p>
<?php if($kandidat)foreach($kandidat as $k){echo '<form method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;border:1px solid #1e4d7a;border-radius:10px;padding:10px;margin:6px 0">';
echo '<span style="flex:1;min-width:200px"><b>'.htmlspecialchars($k['nama_lengkap']).'</b> · RT '.htmlspecialchars(str_pad((string)$k['rt'],3,'0',STR_PAD_LEFT)).($k['umur']!==null?' · '.$k['umur'].' tahun':'').' · '.htmlspecialchars(implode(', ',$k['kategori_saran'])).'</span>';
foreach(['aksi'=>'tambah','nama'=>$k['nama_lengkap'],'no_kk'=>$k['no_kk'],'nik'=>$k['nik'],'rt'=>str_pad((string)$k['rt'],3,'0',STR_PAD_LEFT),'rw'=>$k['rw'],'kategori'=>$k['kategori_saran'][0],'tahun_hijriah'=>'1447','periode'=>'Syawal','nominal'=>'0','sumber'=>'Kas Dusun','status'=>'Terdaftar','keterangan'=>'Rekomendasi otomatis'] as $n=>$v)echo '<input type="hidden" name="'.$n.'" value="'.htmlspecialchars($v).'">';
echo '<button class="btn">➕ Tambah ke Santunan</button></form>';}else echo '<p>Belum ada kandidat otomatis. Lengkapi tanggal lahir, status yatim, disabilitas, dan status kawin di Data Penduduk.</p>';?>
</section>
<section class="card"><h2>📋 Daftar Penerima Santunan</h2>
<label>🔎 Cari penerima<input type="search" placeholder="Ketik nama / kategori / RT…" oninput="document.querySelectorAll('.santunan-row').forEach(function(el){el.style.display=el.textContent.toLowerCase().indexOf(this.value.toLowerCase())>-1?'':'none';}.bind(this))" style="width:100%"></label>
<?php if($rows)foreach($rows as $r){echo '<div class="santunan-row" style="border:1px solid #1e4d7a;border-radius:10px;padding:10px;margin:8px 0"><b>'.htmlspecialchars($r['nama']).'</b> · '.htmlspecialchars($r['kategori']).' · RT '.htmlspecialchars(str_pad((string)$r['rt'],3,'0',STR_PAD_LEFT)).' · Syawal '.htmlspecialchars($r['tahun_hijriah']).' H · Rp'.number_format((float)$r['nominal'],0,',','.').' · '.htmlspecialchars($r['status']);
echo ' <a class="btn" href="santunan.php?edit='.(int)$r['id'].'">✏️ Edit</a> <form method="post" style="display:inline" onsubmit="return confirm(\'Hapus penerima ini?\')"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn" style="background:#b91c1c">🗑️ Hapus</button></form></div>';}else echo '<p>Belum ada penerima.</p>';?>
</section></main><script src="shell.js?v=audit20261220"></script><script src="drawer.js?v=20261216menu53"></script></body></html>
