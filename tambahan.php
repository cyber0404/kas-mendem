<?php require_once __DIR__.'/admin_layout.php';
$file=__DIR__.'/tambahan_data.json';
$data=file_exists($file)?json_decode(file_get_contents($file),true):[];
if(!is_array($data))$data=[];
foreach(['wa','arsip','peta','ronda','lapak','kategori','sampah'] as $k)if(empty($data[$k])||!is_array($data[$k]))$data[$k]=[];
function simpan($file,$data){file_put_contents($file,json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));$pub=['peta'=>$data['peta'],'ronda'=>$data['ronda'],'lapak'=>array_values(array_filter($data['lapak'],function($l){return ($l['status']??'')==='tampil';})),'kategori'=>$data['kategori']];file_put_contents(__DIR__.'/tambahan_publik.json',json_encode($pub,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));}
$msg='';
// Proses terjadwal saat halaman dibuka (tanpa cron eksternal)
$now=time();
foreach($data['wa'] as &$w){if(($w['status']??'')==='terjadwal'&&strtotime($w['waktu']??'')<=$now){$w['status']='siap kirim - menunggu gateway WA terhubung';$msg='WA terjadwal jatuh tempo dipindah ke siap kirim. ';}}
unset($w);
foreach($data['arsip'] as &$a){if(($a['status']??'')==='aktif'&&strtotime($a['berikutnya']??'')<=$now){
 try{$tot=$pdo->query("SELECT (SELECT COUNT(*) FROM kk) kk,(SELECT COUNT(*) FROM anggota) jiwa,(SELECT COALESCE(SUM(nominal),0) FROM pemasukan) masuk,(SELECT COALESCE(SUM(nominal),0) FROM pengeluaran) keluar")->fetch(PDO::FETCH_ASSOC);}catch(Throwable $e){$tot=[];}
 @mkdir(__DIR__.'/arsip',0775,true);$fn='arsip/laporan-'.date('Ymd-His').'.json';file_put_contents(__DIR__.'/'.$fn,json_encode(['dibuat'=>date('c'),'ringkasan'=>$tot],JSON_PRETTY_PRINT));
 $a['terakhir']=$fn;$a['berikutnya']=date('Y-m-d H:i:s',strtotime('+'.max(1,(int)$a['hari']).' days'));$msg.='Arsip laporan dibuat: '.$fn.'. ';
}}
unset($a);simpan($file,$data);
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$aksi=$_POST['aksi']??'';$id=uniqid();
 if($aksi==='wa')$data['wa'][]=['id'=>$id,'tujuan'=>trim($_POST['tujuan']),'pesan'=>trim($_POST['pesan']),'waktu'=>$_POST['waktu'],'status'=>'terjadwal'];
 if($aksi==='arsip')$data['arsip'][]=['id'=>$id,'nama'=>trim($_POST['nama']),'hari'=>max(1,(int)$_POST['hari']),'berikutnya'=>$_POST['berikutnya'],'status'=>'aktif','terakhir'=>'-'];
 if($aksi==='peta')$data['peta'][]=['id'=>$id,'nama'=>trim($_POST['nama']),'jenis'=>$_POST['jenis'],'lokasi'=>trim($_POST['lokasi']),'x'=>max(0,min(100,(int)$_POST['x'])),'y'=>max(0,min(100,(int)$_POST['y']))];
 if($aksi==='ronda')$data['ronda'][]=['id'=>$id,'hari'=>$_POST['hari'],'petugas'=>trim($_POST['petugas']),'keterangan'=>trim($_POST['keterangan'])];
 if($aksi==='lapak')$data['lapak'][]=['id'=>$id,'jenis'=>$_POST['jenis'],'judul'=>trim($_POST['judul']),'pemilik'=>trim($_POST['pemilik']),'keterangan'=>trim($_POST['keterangan']),'status'=>'menunggu moderasi'];
 if($aksi==='setujui')foreach($data['lapak'] as &$l)if($l['id']===$_POST['id'])$l['status']='tampil';
 if($aksi==='kategori')$data['kategori'][(string)(int)$_POST['foto_id']]=trim($_POST['kategori']);
 if($aksi==='hapus'){$jenis=$_POST['jenis'];foreach($data[$jenis] as $i=>$item)if(($item['id']??'')===$_POST['id']){$data['sampah'][]=['jenis'=>$jenis,'item'=>$item,'dihapus'=>date('c')];unset($data[$jenis][$i]);$data[$jenis]=array_values($data[$jenis]);}}
 if($aksi==='undo'&&$data['sampah']){$last=array_pop($data['sampah']);$data[$last['jenis']][]=$last['item'];$msg='Undo berhasil: data dikembalikan.';}
 simpan($file,$data);header('Location: tambahan.php?msg='.urlencode($msg?:'Tersimpan'));exit;
}
admin_head('Fitur Tambahan','tambahan');
if(isset($_GET['msg']))echo '<div class="card" role="status">'.h($_GET['msg']).'</div>';
if($msg)echo '<div class="card" role="status">'.h($msg).'</div>';
$csrf=csrf_field();
function daftar($judul,$items,$jenis,$csrf){echo '<div class="card"><h2>'.h($judul).'</h2>';if(!$items)echo '<p>Belum ada data.</p>';foreach($items as $it){echo '<p>';foreach($it as $k=>$v)if($k!=='id')echo '<b>'.h($k).':</b> '.h(is_scalar($v)?$v:json_encode($v)).' · ';echo '<form method="post" style="display:inline">'.$csrf.'<input type="hidden" name="aksi" value="hapus"><input type="hidden" name="jenis" value="'.h($jenis).'"><input type="hidden" name="id" value="'.h($it['id']??'').'"><button>Hapus</button></form></p>';}echo '</div>';}
echo '<main><h1>🧩 Fitur Tambahan Mendem</h1><p>WA terjadwal, arsip laporan terjadwal, peta perangkat, ronda, bank sampah/lapak moderasi, kategori galeri, dan undo singkat. Proses terjadwal berjalan saat halaman admin dibuka.</p>';
if($data['sampah'])echo '<form method="post" class="card">'.$csrf.'<input type="hidden" name="aksi" value="undo"><button>↩ Undo hapus terakhir</button> <span>'.count($data['sampah']).' data di tempat sampah sementara</span></form>';
echo '<section class="card"><h2>📲 WA Terjadwal</h2><form method="post">'.$csrf.'<input type="hidden" name="aksi" value="wa"><label>Tujuan (nama/grup)<input name="tujuan" required></label><label>Pesan<textarea name="pesan" required></textarea></label><label>Waktu kirim<input type="datetime-local" name="waktu" value="'.date('Y-m-d\TH:i').'" required></label><button>Jadwalkan WA</button></form><p>Gateway WA saat ini menunggu scan QR; pesan jatuh tempo menjadi “siap kirim”, tidak dikirim diam-diam.</p></section>';
daftar('Antrean WA Terjadwal',$data['wa'],'wa',$csrf);
echo '<section class="card"><h2>🗄 Arsip Laporan Terjadwal</h2><form method="post">'.$csrf.'<input type="hidden" name="aksi" value="arsip"><label>Nama arsip<input name="nama" required></label><label>Setiap (hari)<input type="number" name="hari" value="7" min="1" required></label><label>Jadwal berikutnya<input type="datetime-local" name="berikutnya" value="'.date('Y-m-d\TH:i').'" required></label><button>Aktifkan Arsip Terjadwal</button></form></section>';
daftar('Jadwal Arsip Laporan',$data['arsip'],'arsip',$csrf);
echo '<section class="card"><h2>🗺 Peta Perangkat / ODP Dusun</h2><div style="position:relative;height:260px;background:#dcfce7;border-radius:16px;overflow:hidden">';
foreach($data['peta'] as $p)echo '<span title="'.h($p['nama'].' - '.$p['lokasi']).'" style="position:absolute;left:'.(int)$p['x'].'%;top:'.(int)$p['y'].'%;transform:translate(-50%,-50%);background:#14532d;color:#fff;border-radius:999px;padding:4px 8px;font-size:12px">📍'.h($p['nama']).'</span>';
echo '</div><form method="post">'.$csrf.'<input type="hidden" name="aksi" value="peta"><label>Nama titik<input name="nama" required placeholder="ODP / Pos RT / Masjid"></label><label>Jenis<select name="jenis"><option>ODP</option><option>Perangkat</option><option>Fasilitas</option></select></label><label>Lokasi<input name="lokasi" required></label><label>Posisi X %<input type="number" name="x" value="50" min="0" max="100"></label><label>Posisi Y %<input type="number" name="y" value="50" min="0" max="100"></label><button>Tambah Titik Peta</button></form></section>';
daftar('Titik Peta',$data['peta'],'peta',$csrf);
echo '<section class="card"><h2>🌙 Jadwal Ronda / Kegiatan</h2><form method="post">'.$csrf.'<input type="hidden" name="aksi" value="ronda"><label>Hari<select name="hari"><option>Senin</option><option>Selasa</option><option>Rabu</option><option>Kamis</option><option>Jumat</option><option>Sabtu</option><option>Minggu</option></select></label><label>Petugas<input name="petugas" required></label><label>Keterangan<input name="keterangan"></label><button>Tambah Jadwal Ronda</button></form></section>';
daftar('Jadwal Ronda',$data['ronda'],'ronda',$csrf);
echo '<section class="card"><h2>♻ Bank Sampah / Lapak Warga (Moderasi)</h2><form method="post">'.$csrf.'<input type="hidden" name="aksi" value="lapak"><label>Jenis<select name="jenis"><option>Bank Sampah</option><option>Lapak Warga</option></select></label><label>Judul<input name="judul" required></label><label>Pemilik<input name="pemilik" required></label><label>Keterangan<textarea name="keterangan"></textarea></label><button>Kirim untuk Moderasi</button></form>';
foreach($data['lapak'] as $l){echo '<p><b>'.h($l['judul']).'</b> ('.h($l['jenis']).') - '.h($l['status']);if($l['status']!=='tampil')echo ' <form method="post" style="display:inline">'.$csrf.'<input type="hidden" name="aksi" value="setujui"><input type="hidden" name="id" value="'.h($l['id']).'"><button>Setujui / Tampilkan</button></form>';echo '</p>';}
echo '</section>';
echo '<section class="card"><h2>🖼 Kategori Galeri</h2>';
try{$fotos=$pdo->query('SELECT id,judul FROM slideshow_kegiatan ORDER BY urutan,id')->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$fotos=[];}
foreach($fotos as $f){echo '<form method="post"><p><b>'.h($f['judul']).'</b> kategori: '.h($data['kategori'][(string)$f['id']]??'Kegiatan').'</p>'.$csrf.'<input type="hidden" name="aksi" value="kategori"><input type="hidden" name="foto_id" value="'.(int)$f['id'].'"><label>Kategori<select name="kategori"><option>Kegiatan</option><option>Kerja Bakti</option><option>Keagamaan</option><option>Pembangunan</option><option>Umum</option></select></label><button>Simpan Kategori</button></form>';}
echo '<p>Kategori dipakai sebagai label filter pada slideshow publik.</p></section>';
echo '</main>';admin_foot();
