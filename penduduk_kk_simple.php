<?php
// MENDEM-PENDUDUK-SIMPLE: kepala ringkas dropdown, anggota satu kartu bersih.
$kosong='<span class="belum">Belum terdata</span>';
$tampil=function($v)use($kosong){$v=trim((string)$v);return ($v!==''&&$v!=='-')?e($v):$kosong;};
$umur=function($tgl){if(!$tgl||$tgl==='0000-00-00')return null;try{return (new DateTime($tgl))->diff(new DateTime('today'))->y;}catch(Exception $ex){return null;}};
$tglId=function($tgl){if(!$tgl||$tgl==='0000-00-00')return ''; $b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];$p=explode('-',(string)$tgl);if(count($p)!==3)return (string)$tgl;return (int)$p[2].' '.$b[max(0,min(11,(int)$p[1]-1))].' '.$p[0];};
$jk=function($v){$v=strtoupper(trim((string)$v));if($v==='L'||strpos($v,'LAKI')===0)return 'Laki-laki';if($v==='P'||strpos($v,'PEREMPUAN')===0)return 'Perempuan';return $v;};
$inisial=function($n){$n=trim((string)$n);return $n!==''?strtoupper(mb_substr($n,0,1)):'?';};
$kkList=$pdo->query("SELECT k.*,(SELECT COUNT(*) FROM anggota_kk a WHERE a.no_kk=k.no_kk) jml FROM kk k ORDER BY k.no_kk")->fetchAll();
$totalJiwa=0;foreach($kkList as $k)$totalJiwa+=(int)$k['jml'];
echo '<section class="card kk-simple" id="data-per-kk">';
echo '<div class="kk-head"><h2>👨‍👩‍👧 Data Penduduk</h2><p class="kk-sub">'.count($kkList).' KK · '.$totalJiwa.' jiwa — ketuk nama kepala untuk melihat anggota.</p></div>';
echo '<label class="kk-search"><span>🔎 Cari</span><input id="cariPenduduk" type="search" placeholder="Nama kepala, anggota, atau RT…" autocomplete="off"></label>';
echo '<p id="kkHasil" class="kk-hasil" aria-live="polite"></p>';
foreach($kkList as $k){
 $st=$pdo->prepare("SELECT * FROM anggota_kk WHERE no_kk=? ORDER BY id");$st->execute([$k['no_kk']]);$anggota=$st->fetchAll();
 echo '<details class="kk-item kk-acc">';
 echo '<summary><span class="kk-ava">'.e($inisial($k['nama_kepala'])).'</span><span class="kk-main"><strong>'.e($k['nama_kepala']).'</strong><small>RT '.e($k['rt']).'/RW '.e($k['rw']).' · '.(int)$k['jml'].' anggota</small></span>';
 if(trim((string)$k['status_warga'])!=='')echo '<span class="kk-chip">'.e($k['status_warga']).'</span>';
 echo '<span class="kk-chev" aria-hidden="true">›</span></summary>';
 echo '<div class="kk-body">';
 echo '<dl class="kk-info">';
 echo '<div><dt>Alamat</dt><dd>'.$tampil($k['alamat']).'</dd></div>';
 echo '<div><dt>No. KK</dt><dd class="mono">'.$tampil($k['no_kk']).'</dd></div>';
 echo '<div><dt>Ekonomi</dt><dd>'.$tampil($k['kategori_ekonomi']).'</dd></div>';
 echo '<div><dt>No. WA</dt><dd>'.$tampil($k['no_wa']).'</dd></div>';
 echo '</dl>';
 if(trim((string)$k['keterangan_status'])!=='')echo '<p class="kk-note">'.e($k['keterangan_status']).'</p>';
 echo '<h3 class="kk-anggota-judul">Anggota ('.count($anggota).')</h3>';
 if(!$anggota)echo '<p class="belum">Belum ada anggota terdata.</p>';
 foreach($anggota as $a){
  $u=$umur($a['tgl_lahir']);
  $ringkas=array_filter([trim((string)$a['hubungan']),$jk($a['jenis_kelamin']),$u!==null?$u.' tahun':'',trim((string)$a['status_hidup'])]);
  $lahir=trim((string)$a['tempat_lahir']);$tgl=$tglId($a['tgl_lahir']);
  $lahirTxt=$lahir!==''&&$tgl!==''?$lahir.', '.$tgl:($lahir!==''?$lahir:$tgl);
  echo '<article class="anggota-card">';
  echo '<header><link rel="stylesheet" href="tema.css?v=20261218tema32"><script src="tema.js?v=20261218tema32"></script><span class="anggota-ava">'.e($inisial($a['nama_lengkap'])).'</span><div class="anggota-nama"><strong>'.e($a['nama_lengkap']).'</strong><small>'.e(implode(' · ',$ringkas)).'</small></div></header>';
  echo '<dl class="anggota-grid">';
  echo '<div><dt>Pekerjaan</dt><dd>'.$tampil($a['pekerjaan']).'</dd></div>';
  echo '<div><dt>Lahir</dt><dd>'.$tampil($lahirTxt).'</dd></div>';
  echo '<div><dt>Status Kawin</dt><dd>'.$tampil($a['status_kawin']).'</dd></div>';
  echo '<div><dt>Yatim</dt><dd>'.$tampil($a['status_yatim']).'</dd></div>';
  echo '</dl>';
  echo '<details class="anggota-extra"><summary>Detail tambahan</summary><dl class="anggota-grid">';
  echo '<div><dt>NIK</dt><dd class="mono">'.$tampil($a['nik']).'</dd></div>';
  echo '<div><dt>Hubungan</dt><dd>'.$tampil($a['hubungan']).'</dd></div>';
  echo '<div><dt>Jenis Kelamin</dt><dd>'.$tampil($jk($a['jenis_kelamin'])).'</dd></div>';
  echo '<div><dt>Status Hidup</dt><dd>'.$tampil($a['status_hidup']).'</dd></div>';
  echo '</dl></details>';
  echo '<div class="anggota-actions"><a class="btn-kecil" href="anggota.php?edit_id='.(int)$a['id'].'">✏️ Edit</a>';
  echo '<form method="post" class="confirm-delete" style="display:inline">';
  if(function_exists('csrf_field'))echo csrf_field();
  echo '<input type="hidden" name="aksi" value="hapus_penduduk"><input type="hidden" name="id" value="'.(int)$a['id'].'"><button class="btn-kecil btn-hapus" type="submit">🗑️ Hapus</button></form></div>';
  echo '</article>';
 }
 echo '</div></details>';
}
echo '</section>';
echo '<script>(function(){var i=document.getElementById("cariPenduduk");if(!i)return;var h=document.getElementById("kkHasil");i.addEventListener("input",function(){var q=i.value.trim().toLowerCase();var n=0;document.querySelectorAll(".kk-simple .kk-item").forEach(function(d){var cocok=!q||d.textContent.toLowerCase().indexOf(q)>-1;d.style.display=cocok?"":"none";if(cocok)n++;if(q&&cocok)d.open=true;if(!q)d.open=false;});h.textContent=q?(n?"Ditemukan "+n+" KK":"Tidak ada KK yang cocok."):"";});})();</script>';
