<?php require 'admin_layout.php';csrf_check();if(!function_exists('csrf_token')){function csrf_token(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(16));return $_SESSION['csrf'];}function csrf_field(){return '<input type="hidden" name="csrf" value="'.csrf_token().'">';}function csrf_check(){}}if(($_SERVER['REQUEST_METHOD']??'')==='POST')csrf_check();
if(($_SERVER['REQUEST_METHOD']??'')==='POST'&&($_POST['aksi']??'')==='verif_semua_rt'){
 $rt=$_POST['rt']??'';$tahap=$_POST['tahap']??'';
 if($tahap==='rw')$st=$pdo->prepare("UPDATE iuran_kas SET status_setor='Disetor ke RW',tgl_verifikasi_rw=CURDATE() WHERE rt=? AND status_setor='Di RT'");
 else $st=$pdo->prepare("UPDATE iuran_kas SET status_setor='Diterima Kadus/Lurah',tgl_verifikasi_kadus=CURDATE() WHERE rt=? AND status_setor='Disetor ke RW'");
 $st->execute([$rt]);header('Location: verifikasi.php?ok=1');exit;}
admin_head('Verifikasi Setoran','verifikasi.php');
$rows=$pdo->query("SELECT i.*,k.nama_kepala FROM iuran_kas i LEFT JOIN kk k ON k.no_kk=i.no_kk ORDER BY i.rt,i.tanggal_bayar DESC,i.id DESC")->fetchAll();
$rts=['015','016','017'];

$ring=[];foreach($rts as $rt)$ring[$rt]=['belum'=>0,'belum_total'=>0,'rw'=>0,'rw_total'=>0,'sudah'=>0,'sudah_total'=>0];
foreach($rows as $r){$rt=str_pad((string)$r['rt'],3,'0',STR_PAD_LEFT);if(!isset($ring[$rt]))$ring[$rt]=['belum'=>0,'belum_total'=>0,'rw'=>0,'rw_total'=>0,'sudah'=>0,'sudah_total'=>0];
 if($r['status_setor']==='Di RT'){$ring[$rt]['belum']++;$ring[$rt]['belum_total']+=$r['nominal'];}
 elseif($r['status_setor']==='Disetor ke RW'){$ring[$rt]['rw']++;$ring[$rt]['rw_total']+=$r['nominal'];}
 elseif($r['status_setor']==='Diterima Kadus/Lurah'){$ring[$rt]['sudah']++;$ring[$rt]['sudah_total']+=$r['nominal'];}}
echo '<section class="card"><h2>✅ Verifikasi Setoran</h2>';
if(isset($_GET['ok']))echo '<p style="background:#14532d;padding:10px;border-radius:10px">✅ Verifikasi tersimpan.</p>';
echo '<p>Alur: <b>Di RT</b> → verifikasi setor ke <b>RW</b> → verifikasi diterima <b>Kadus/Lurah</b>. Terpisah per RT agar tidak tertukar.</p>';
echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:10px">';
foreach($ring as $rt=>$s)echo '<div style="border:1px solid #1e4d7a;border-radius:12px;padding:12px"><b>RT '.$rt.'</b><br>⏳ Di RT: '.$s['belum'].' setoran · '.rp($s['belum_total']).'<br>🟡 Di RW: '.$s['rw'].' setoran · '.rp($s['rw_total']).'<br>✅ Sudah Kadus: '.$s['sudah'].' setoran · '.rp($s['sudah_total']).'</div>';
echo '</div><label style="display:block;margin-top:12px">Cari nama kepala keluarga<input id="cariVerif" type="search" placeholder="🔎 Ketik nama…" autocomplete="off" oninput="verifCari(this)" style="width:100%"></label><p id="verifInfo"></p></section>';
foreach($ring as $rt=>$s){
 echo '<section class="card verif-rt" data-rt="'.$rt.'"><h3>🏠 RT '.$rt.'</h3>';
 echo '<div style="display:flex;gap:8px;flex-wrap:wrap;margin:8px 0">';
 if($s['belum'])echo '<form method="post" onsubmit="return verifConfirm(this)" data-msg="Verifikasi SEMUA '.$s['belum'].' setoran RT '.$rt.' tahap setor ke RW, total '.rp($s['belum_total']).'?">'.csrf_field().'<input type="hidden" name="aksi" value="verif_semua_rt"><input type="hidden" name="rt" value="'.$rt.'"><input type="hidden" name="tahap" value="rw"><button class="btn">✅ Verifikasi Semua RT '.$rt.' → RW ('.$s['belum'].')</button></form>';
 if($s['rw'])echo '<form method="post" onsubmit="return verifConfirm(this)" data-msg="Verifikasi SEMUA '.$s['rw'].' setoran RT '.$rt.' diterima Kadus/Lurah, total '.rp($s['rw_total']).'?">'.csrf_field().'<input type="hidden" name="aksi" value="verif_semua_rt"><input type="hidden" name="rt" value="'.$rt.'"><input type="hidden" name="tahap" value="kadus"><button class="btn">✅ Verifikasi Semua RT '.$rt.' → Kadus ('.$s['rw'].')</button></form>';
 echo '</div><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px">';
 foreach(['belum'=>'⏳ Belum Verifikasi','sudah'=>'✅ Sudah Verifikasi'] as $kol=>$judul){
  echo '<div><h4>'.$judul.'</h4>';$ada=0;
  foreach($rows as $r){if(str_pad((string)$r['rt'],3,'0',STR_PAD_LEFT)!==$rt)continue;$sudah=$r['status_setor']==='Diterima Kadus/Lurah';if(($kol==='sudah')!==$sudah)continue;if(!$sudah&&!in_array($r['status_setor'],['Di RT','Disetor ke RW'],true))continue;$ada++;
   echo '<article class="verif-item" data-nama="'.h(strtolower(($r['nama_kepala']??'').' rt '.$rt)).'" style="border:1px solid #1e4d7a;border-radius:12px;padding:12px;margin-bottom:8px"><b>'.h($r['nama_kepala']??'-').'</b> <span>RT '.$rt.'</span><br>'.rp($r['nominal']).' · '.h($r['bulan']).'/'.h($r['tahun']).' · '.h($r['tanggal_bayar']).'<br>Status: <b>'.h($r['status_setor']).'</b>';
   if($r['status_setor']==='Di RT')echo '<form method="post" action="admin.php" onsubmit="return verifConfirm(this)" data-msg="Verifikasi setoran ini disetor ke RW?" style="margin-top:8px">'.csrf_field().'<input type="hidden" name="verif_rw" value="'.$rt.'"><input type="hidden" name="bulan" value="'.h($r['bulan']).'"><input type="hidden" name="tahun" value="'.h($r['tahun']).'"><button class="btn">✅ Verifikasi: Setor ke RW</button></form>';
   elseif($r['status_setor']==='Disetor ke RW')echo '<form method="post" action="admin.php" onsubmit="return verifConfirm(this)" data-msg="Verifikasi setoran ini diterima Kadus/Lurah?" style="margin-top:8px">'.csrf_field().'<input type="hidden" name="verif_kadus" value="'.$rt.'"><input type="hidden" name="bulan" value="'.h($r['bulan']).'"><input type="hidden" name="tahun" value="'.h($r['tahun']).'"><button class="btn">✅ Verifikasi: Terima Kadus/Lurah</button></form>';
   else echo '<br><small>Terverifikasi Kadus: '.h($r['tgl_verifikasi_kadus']??'-').'</small>';
   echo '</article>';}
  if(!$ada)echo '<p>Tidak ada setoran.</p>';
  echo '</div>';}
 echo '</div></section>';}
echo '<section class="card"><h3>🕘 Riwayat Verifikasi Terakhir</h3>';$n=0;
foreach($rows as $r){if($r['status_setor']!=='Diterima Kadus/Lurah')continue;if(++$n>10)break;echo '<p>✅ '.h($r['nama_kepala']??'-').' · RT '.h(str_pad((string)$r['rt'],3,'0',STR_PAD_LEFT)).' · '.rp($r['nominal']).' · '.h($r['bulan']).'/'.h($r['tahun']).' · Kadus '.h($r['tgl_verifikasi_kadus']??'-').'</p>';}
if(!$n)echo '<p>Belum ada riwayat verifikasi Kadus.</p>';
echo '</section>';
echo '<script>window.verifConfirm=function(f){if(f.dataset.yakin)return true;f.dataset.yakin="1";var b=f.querySelector("button");b.dataset.asli=b.textContent;b.textContent="⚠️ Yakin? "+f.dataset.msg+" Klik lagi untuk verifikasi.";b.style.background="#b45309";setTimeout(function(){delete f.dataset.yakin;b.textContent=b.dataset.asli;b.style.background="";},6000);return false;};window.verifCari=function(inp){var q=inp.value.trim().toLowerCase(),tampil=0;document.querySelectorAll(".verif-item").forEach(function(el){var ok=!q||el.dataset.nama.indexOf(q)>-1;el.style.display=ok?"block":"none";if(ok)tampil++;});document.getElementById("verifInfo").textContent=q?("Ditemukan "+tampil+" setoran dengan nama itu."):"";};</script>';
admin_foot();
