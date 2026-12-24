<?php
/* Update aplikasi dari GitHub: hanya file kode. Database, config.php, uploads tidak disentuh. */
require __DIR__.'/config.php'; require __DIR__.'/keamanan.php';
if(session_status()!==PHP_SESSION_ACTIVE) session_start();
$user=$_SESSION['user']??null;
if(!$user){header('Location: login.php');exit;}
if(($user['role']??'')!=='kadus'){http_response_code(403);exit('Khusus admin kadus.');}
function esc($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
$repo='cyber0404/kas-mendem';
$cur=is_file(__DIR__.'/.version')?trim(file_get_contents(__DIR__.'/.version')):'';

function httpGet($url){$c=stream_context_create(['http'=>['timeout'=>20,'header'=>"User-Agent: Kas-Mendem-Update\r\nAccept: application/vnd.github+json\r\n"]]);return @file_get_contents($url,false,$c);}
$api=json_decode(httpGet('https://api.github.com/repos/'.$repo.'/commits/main')?:'',true);
$remote=$api['sha']??''; $remoteMsg=$api['commit']['message']??'';
$ada=$remote && $cur && $remote!==$cur; $hasil=''; $perluSkema=false;
function listFiles($dir,$base=''){$out=[];foreach(scandir($dir)?:[] as $f){if($f==='.'||$f==='..')continue;$rel=$base?$base.'/'.$f:$f;$p=$dir.'/'.$f;if(is_dir($p))$out=array_merge($out,listFiles($p,$rel));else $out[]=$rel;}return $out;}
function skipFile($rel){return $rel==='config.php'||$rel==='.version'||strpos($rel,'uploads/')===0||preg_match('/\.(sql|db|sqlite)$/i',$rel);}
if($_SERVER['REQUEST_METHOD']==='POST'){
csrf_check();
if(empty($_POST['konfirmasi'])){$hasil='Konfirmasi belum dicentang. Update dibatalkan.';}
elseif(!$remote){$hasil='Gagal menghubungi GitHub. Tidak ada perubahan.';}
elseif(!$ada){$hasil='Sudah versi terbaru ('.substr($remote,0,7).'). Tidak ada update.';}
else{
$lock=fopen(sys_get_temp_dir().'/kas-update.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){$hasil='Update sedang berjalan. Tunggu selesai.';}
else{
set_time_limit(180);
$hashData=function(){$h=hash_file('sha256',__DIR__.'/config.php');foreach(listFiles(__DIR__.'/uploads') as $r)$h=hash('sha256',$h.$r.hash_file('sha256',__DIR__.'/uploads/'.$r));return $h;};
$hashSebelum=$hashData();
$tmp=sys_get_temp_dir().'/kas-update-'.time();mkdir($tmp,0775,true);
$tar=httpGet('https://codeload.github.com/'.$repo.'/tar.gz/'.$remote);
if(!$tar){$hasil='Unduhan gagal. Tidak ada perubahan.';}
else{
file_put_contents($tmp.'/code.tgz',$tar);
exec('tar -xzf '.escapeshellarg($tmp.'/code.tgz').' -C '.escapeshellarg($tmp).' 2>&1',$o,$rc);
$dirs=glob($tmp.'/*',GLOB_ONLYDIR); $src=$dirs[0]??'';
if($rc!==0||!$src||!is_file($src.'/index.php')){$hasil='Paket update tidak valid. Tidak ada perubahan.';}
else{
$files=listFiles($src); $skema=false;
foreach($files as $rel){if(preg_match('/\.sql$/i',$rel)&&is_file(__DIR__.'/'.$rel)&&@file_get_contents($src.'/'.$rel)!=@file_get_contents(__DIR__.'/'.$rel))$skema=true;}
foreach($files as $rel){if(substr($rel,-4)==='.php'&&$rel!=='update.php'&&$rel!=='config.example.php'){$isi=(string)@file_get_contents($src.'/'.$rel);$lama=(string)@file_get_contents(__DIR__.'/'.$rel);$pat='/ALTER TABLE|DROP TABLE|CREATE TABLE/i';if(preg_match_all($pat,$isi)>preg_match_all($pat,$lama))$skema=true;}}
if($skema && empty($_POST['setuju_skema'])){$perluSkema=true;$hasil='Update mengandung perubahan skema database. Belum ada perubahan. Centang persetujuan khusus skema di bawah, lalu pencet Update lagi bila Imam menyetujui.';}
else{
$lintOk=true;foreach($files as $rel){if(substr($rel,-4)==='.php'&&!skipFile($rel)){exec('php -l '.escapeshellarg($src.'/'.$rel).' 2>&1',$o,$rc2);if($rc2!==0)$lintOk=false;}}
if(!$lintOk){$hasil='Berkas PHP baru tidak lolos lint. Tidak ada perubahan.';}
else{
$backup=$tmp.'/backup';mkdir($backup,0775,true);$baru=[];$diganti=[];
foreach($files as $rel){if(skipFile($rel))continue;$dest=__DIR__.'/'.$rel;
if(is_file($dest)){@mkdir(dirname($backup.'/'.$rel),0775,true);copy($dest,$backup.'/'.$rel);$diganti[]=$rel;}else $baru[]=$rel;}
foreach($files as $rel){if(skipFile($rel))continue;$dest=__DIR__.'/'.$rel;@mkdir(dirname($dest),0775,true);copy($src.'/'.$rel,$dest);}
$cek1=httpGet('https://mendem.gobes.my.id/');$cek2=httpGet('https://mendem.gobes.my.id/tv.php');
$ok=$cek1&&strpos($cek1,'MENDEM')!==false&&$cek2&&strpos($cek2,'Mode TV')!==false&&$hashData()===$hashSebelum;
if(!$ok){foreach($diganti as $rel)copy($backup.'/'.$rel,__DIR__.'/'.$rel);foreach($baru as $rel)@unlink(__DIR__.'/'.$rel);$hasil='Verifikasi gagal. Rollback otomatis selesai, kode lama dipulihkan.';}
else{file_put_contents(__DIR__.'/.version',$remote."\n");$cur=$remote;$ada=false;$hasil='Update berhasil ke '.substr($remote,0,7).'. Halaman utama dan TV terverifikasi, config/uploads tidak berubah.';}
}}}}}}
file_put_contents(__DIR__.'/.update.log',date('Y-m-d H:i:s').' '.($user['username']??'kadus').' '.$hasil."\n",FILE_APPEND);
}
;$log=is_file(__DIR__.'/.update.log')?array_slice(file(__DIR__.'/.update.log'),-10):[];
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Update Aplikasi - Kas Mendem</title>
<link rel="stylesheet" href="app.css"><script src="tema.js" defer></script><style>body{font-family:Arial,sans-serif;max-width:760px;margin:40px auto;padding:20px;line-height:1.6}.card{border:1px solid #ddd;border-radius:14px;padding:22px}button{background:#14532d;color:#fff;border:0;padding:13px 22px;border-radius:10px;font-size:17px;cursor:pointer}code{background:#f1f5f9;padding:2px 6px;border-radius:6px}.ok{background:#dcfce7;padding:12px;border-radius:10px}pre{background:#0f172a;color:#e2e8f0;padding:14px;border-radius:10px;overflow:hidden;white-space:pre-wrap;overflow-wrap:anywhere}</style></head><body><div class="card">
<h1>Update Aplikasi</h1><p><a href="admin.php">← Kembali ke Admin</a></p>
<?php if($hasil): ?><p class="ok"><?=esc($hasil)?></p><?php endif; ?>
<p>Versi terpasang: <code><?=esc($cur?substr($cur,0,7):'belum tercatat')?></code><br>Versi GitHub: <code><?=esc($remote?substr($remote,0,7):'tidak terhubung')?></code> <?=esc($remoteMsg)?></p>
<?php if($ada): ?><p><b>Ada update baru.</b> Update hanya file kode; config.php dan uploads tidak disentuh. Bila update membawa perubahan skema database, update berhenti dulu dan hanya jalan sesudah Kadus mencentang persetujuan khusus skema.</p><?php if($perluSkema): ?><p style="background:#fef3c7;border:1px solid #f59e0b;padding:12px;border-radius:10px"><b>Peringatan skema database:</b> update ini menambah/mengubah struktur database (misalnya tabel baru untuk audit). Data lama tidak dihapus oleh updater, tetapi migrasi dari kode baru akan berjalan saat fitur dipakai. Centang persetujuan khusus di bawah hanya bila Imam menyetujui.</p><?php endif; ?>
<form method="post"><?=csrf_field()?>
<label><input type="checkbox" name="konfirmasi" value="1" required> Saya paham dan ingin update sekarang.</label><br><br><label><input type="checkbox" name="setuju_skema" value="1"> Saya menyetujui perubahan skema database bila update ini membawanya.</label><br><br><button type="submit">Update sekarang</button></form>
<?php else: ?><p><b>Sudah versi terbaru.</b> Tidak ada update.</p><?php endif; ?>
<h2>Log Update</h2><pre><?=esc(implode('',$log)?:'Belum ada log.')?></pre></div></body></html>

