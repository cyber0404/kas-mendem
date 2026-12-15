<?php
function santunan_ensure($pdo){try{$pdo->exec("CREATE TABLE IF NOT EXISTS santunan(id INT AUTO_INCREMENT PRIMARY KEY,no_kk VARCHAR(32),nama VARCHAR(120),nik VARCHAR(32),rt VARCHAR(8),rw VARCHAR(8),kategori VARCHAR(60),tahun_hijriah VARCHAR(20),periode VARCHAR(60),nominal DECIMAL(14,2) DEFAULT 0,sumber VARCHAR(100),status VARCHAR(40) DEFAULT 'Terdaftar',keterangan TEXT,created_at DATETIME DEFAULT CURRENT_TIMESTAMP)");}catch(Throwable $e){}try{$pdo->exec("ALTER TABLE anggota_kk ADD COLUMN status_disabilitas VARCHAR(60)");}catch(Throwable $e){}}
function santunan_kandidat($pdo){santunan_ensure($pdo);$rows=$pdo->query("SELECT a.id,a.no_kk,a.nama_lengkap,a.nik,k.rt,k.rw,a.jenis_kelamin,a.tgl_lahir,a.status_yatim,a.status_kawin,a.status_disabilitas,k.kategori_ekonomi FROM anggota_kk a JOIN kk k ON k.no_kk=a.no_kk WHERE a.status_hidup='Hidup' ORDER BY k.rt,a.nama_lengkap")->fetchAll();$out=[];
foreach($rows as $r){$umur=null;if(!empty($r['tgl_lahir'])&&$r['tgl_lahir']!=='0000-00-00')$umur=(new DateTime($r['tgl_lahir']))->diff(new DateTime())->y;$kat=[];
if($umur!==null&&$umur>=60)$kat[]='Lansia';
if(!empty($r['status_yatim'])&&strtolower($r['status_yatim'])!=='tidak')$kat[]='Anak Yatim';
if(!empty($r['status_disabilitas'])&&strtolower($r['status_disabilitas'])!=='tidak')$kat[]='Penyandang Disabilitas';
if(strtoupper((string)$r['jenis_kelamin'])==='P'&&in_array($r['status_kawin'],['Janda','Cerai Mati'],true))$kat[]='Janda';
if($kat){$r['umur']=$umur;$r['kategori_saran']=$kat;$out[]=$r;}}return $out;}
function santunan_publik_html($pdo){santunan_ensure($pdo);try{$rows=$pdo->query('SELECT * FROM santunan ORDER BY tahun_hijriah DESC,rt,nama')->fetchAll();}catch(Throwable $e){$rows=[];}
$ring=['Lansia'=>0,'Anak Yatim'=>0,'Penyandang Disabilitas'=>0,'Janda'=>0];$total=0;foreach($rows as $r){if(isset($ring[$r['kategori']]))$ring[$r['kategori']]++;$total+=(float)$r['nominal'];}
$h='<section class="card" id="santunan-halal-bihalal"><h2>🤲 Santunan Sosial Halal Bihalal</h2><p>Santunan tahunan bulan Syawal untuk Lansia, Anak Yatim, Penyandang Disabilitas, dan Janda.</p>';
$h.='<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px">';foreach($ring as $k=>$v)$h.='<div style="border:1px solid #1e4d7a;border-radius:12px;padding:12px"><b>'.htmlspecialchars($k).'</b><br>'.$v.' penerima</div>';
$h.='<div style="border:1px solid #1e4d7a;border-radius:12px;padding:12px"><b>Total Santunan</b><br>Rp'.number_format($total,0,',','.').'</div></div>';
$h.='<label style="display:block;margin-top:12px">🔎 Cari penerima santunan<input type="search" placeholder="Ketik nama / kategori / RT…" oninput="santunanCari(this)" style="width:100%"></label>';
if($rows){$h.='<div id="santunan-daftar" style="display:grid;gap:8px;margin-top:10px">';foreach($rows as $r)$h.='<div class="santunan-item" style="border:1px solid #1e4d7a;border-radius:10px;padding:10px">🤲 <b>'.htmlspecialchars($r['nama']).'</b> · '.htmlspecialchars($r['kategori']).' · RT '.htmlspecialchars(str_pad((string)$r['rt'],3,'0',STR_PAD_LEFT)).' · Syawal '.htmlspecialchars($r['tahun_hijriah']).' H · '.htmlspecialchars($r['status']).'</div>';$h.='</div>';}
else $h.='<p>Belum ada penerima santunan terdaftar.</p>';
$h.='<script>window.santunanCari=function(inp){var q=inp.value.toLowerCase();document.querySelectorAll(".santunan-item").forEach(function(el){el.style.display=el.textContent.toLowerCase().indexOf(q)>-1?"":"none";});};</script></section>';return $h;}
