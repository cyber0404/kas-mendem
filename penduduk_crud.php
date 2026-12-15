<?php
// CRUD lengkap Data Penduduk - Mendem
try{$pdo->exec('ALTER TABLE anggota_kk ADD COLUMN status_kawin VARCHAR(30) DEFAULT ""');}catch(Throwable $e){}
if(!function_exists('e')){function e($s){return h($s);}}
if($_SERVER['REQUEST_METHOD']==='POST'&&$isK){
$pa=$_POST['aksi']??'';
try{
if($pa==='tambah_penduduk'||$pa==='edit_penduduk'){
$no=trim($_POST['no_kk']??'');
$nik=preg_replace('/\D/','',$_POST['nik']??'');
$nama=trim($_POST['nama_lengkap']??'');
if($no===''||$nama==='')throw new Exception('No KK dan nama wajib diisi.');
if(strlen($nik)!==16)throw new Exception('NIK harus 16 digit atau kosong.');
$ck=$pdo->prepare('SELECT COUNT(*) FROM kk WHERE no_kk=?');
$ck->execute([$no]);
if(!$ck->fetchColumn())throw new Exception('No KK tidak ditemukan. Tambah KK dulu.');
$v=[$no,$nik,$nama,trim($_POST['hubungan']??''),
trim($_POST['jenis_kelamin']??''),
($_POST['tgl_lahir']??'')?:null,
trim($_POST['tempat_lahir']??''),
trim($_POST['pekerjaan']??''),
trim($_POST['status_hidup']??'Hidup'),
trim($_POST['status_yatim']??''),trim($_POST['status_kawin']??'')];
if($pa==='tambah_penduduk'){
$q=$pdo->prepare('INSERT INTO anggota_kk(no_kk,nik,nama_lengkap,hubungan,jenis_kelamin,tgl_lahir,tempat_lahir,pekerjaan,status_hidup,status_yatim,status_kawin) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
$q->execute($v);$msg='Penduduk ditambahkan.';
}else{
$v[]=(int)($_POST['id']??0);
$q=$pdo->prepare('UPDATE anggota_kk SET no_kk=?,nik=?,nama_lengkap=?,hubungan=?,jenis_kelamin=?,tgl_lahir=?,tempat_lahir=?,pekerjaan=?,status_hidup=?,status_yatim=?,status_kawin=? WHERE id=?');
$q->execute($v);$msg='Penduduk diperbarui.';}
}elseif($pa==='hapus_penduduk'){
$q=$pdo->prepare('DELETE FROM anggota_kk WHERE id=?');
$q->execute([(int)($_POST['id']??0)]);
$msg='Penduduk dihapus.';}
}catch(Throwable $e){$msg=$e->getMessage();}}
$edit=null;
if(!empty($_GET['edit_id'])){
$q=$pdo->prepare('SELECT * FROM anggota_kk WHERE id=?');
$q->execute([(int)$_GET['edit_id']]);
$edit=$q->fetch()?:null;}
$kks=$pdo->query('SELECT no_kk,nama_kepala,rt FROM kk ORDER BY rt,nama_kepala')->fetchAll();
echo '<section class="card"><h2>CRUD Data Penduduk</h2>';
if($msg)echo '<p><strong>'.e($msg).'</strong></p>';
echo '<form method="post" class="form-grid">';
if(function_exists('csrf_field'))echo csrf_field();
echo '<input type="hidden" name="aksi" value="'.($edit?'edit_penduduk':'tambah_penduduk').'">';
if($edit)echo '<input type="hidden" name="id" value="'.(int)$edit['id'].'">';
echo '<label>No KK <select name="no_kk" required>';
foreach($kks as $k){
$sel=($edit&&$edit['no_kk']===$k['no_kk'])?' selected':'';
echo '<option value="'.e($k['no_kk']).'"'.$sel.'>'.e($k['no_kk'].' - '.$k['nama_kepala'].' RT '.$k['rt']).'</option>';}
echo '</select></label>';
$f=function($n,$l,$t='text')use($edit){
echo '<label>'.$l.' <input type="'.$t.'" name="'.$n.'" value="'.e($edit[$n]??'').'"></label>';};
$f('nik','NIK');$f('nama_lengkap','Nama Lengkap');
echo '<label>Hubungan Keluarga <select name="hubungan">';foreach(['Kepala Keluarga','Istri','Anak','Orang Tua','Famili Lain'] as $o){$sel=(($edit['hubungan']??'')===$o)?' selected':'';echo '<option'.$sel.'>'.$o.'</option>';}echo '</select></label>';
echo '<label>Jenis Kelamin <select name="jenis_kelamin">';
foreach(['L'=>'Laki-laki','P'=>'Perempuan'] as $ov=>$o){
$sel=(($edit['jenis_kelamin']??'')===$ov)?' selected':'';
echo '<option value="'.$ov.'"'.$sel.'>'.$o.'</option>';}
echo '</select></label>';
$f('tempat_lahir','Tempat Lahir');
$f('tgl_lahir','Tanggal Lahir','date');
$f('pekerjaan','Pekerjaan');
echo '<label>Status Kawin <select name="status_kawin">';
foreach(['','Belum Kawin','Kawin','Cerai Hidup','Cerai Mati','Janda','Duda'] as $o){
$sel=(($edit['status_kawin']??'')===$o)?' selected':'';
echo '<option value="'.$o.'"'.$sel.'>'.($o?:'-').'</option>';}
echo '</select></label>';
echo '<label>Status Hidup <select name="status_hidup">';
foreach(['Hidup','Meninggal','Pindah'] as $o){
$sel=(($edit['status_hidup']??'Hidup')===$o)?' selected':'';
echo '<option'.$sel.'>'.$o.'</option>';}
echo '</select></label>';
echo '<label>Status Yatim <select name="status_yatim">';
foreach(['','Yatim','Piatu','Yatim Piatu'] as $o){
$sel=(($edit['status_yatim']??'')===$o)?' selected':'';
echo '<option value="'.$o.'"'.$sel.'>'.($o?:'-').'</option>';}
echo '</select></label>';
echo '<button class="btn">'.($edit?'Simpan Perubahan':'Tambah Penduduk').'</button>';
if($edit)echo ' <a class="btn" href="anggota.php">Batal Edit</a>';
echo '</form>';
echo '<h3>Daftar Penduduk (Edit / Hapus)</h3>';
echo '<div class="table-wrap"><table><tr><th>Nama</th><th>KK / RT</th><th>Hubungan</th><th>Status Kawin</th><th>Pekerjaan</th><th>Status</th><th>Aksi</th></tr>';
$rows=$pdo->query('SELECT a.*,k.rt,k.kategori_ekonomi FROM anggota_kk a LEFT JOIN kk k ON k.no_kk=a.no_kk ORDER BY k.rt,a.nama_lengkap')->fetchAll();
foreach($rows as $r){
echo '<tr><td>'.e($r['nama_lengkap']).'</td>';
echo '<td>'.e($r['no_kk']).' / RT '.e($r['rt']).'<br>'.e($r['kategori_ekonomi']).'</td>';
echo '<td>'.e($r['hubungan']).'</td>';
echo '<td>'.e($r['status_kawin']??'').'</td>';
echo '<td>'.e($r['pekerjaan']).'</td>';
echo '<td>'.e($r['status_hidup']).' '.e($r['status_yatim']).'</td>';
echo '<td><a class="btn" href="anggota.php?edit_id='.(int)$r['id'].'">Edit</a> ';
echo '<form method="post" style="display:inline" class="confirm-delete">';
  if(function_exists('csrf_field'))echo csrf_field();echo '<script>document.addEventListener("submit",function(e){var f=e.target;if(f.classList&&f.classList.contains("confirm-delete")&&!f.dataset.ok){e.preventDefault();f.dataset.ok=1;var b=f.querySelector("button");if(b)b.textContent="Yakin Hapus?";}});</script>';
echo '<input type="hidden" name="aksi" value="hapus_penduduk">';
echo '<input type="hidden" name="id" value="'.(int)$r['id'].'">';
echo '<button class="btn">Hapus</button></form></td></tr>';}
echo '</table></div></section>';

echo '<script>document.addEventListener("input",function(e){if(e.target.id!=="cariPenduduk")return;var q=e.target.value.toLowerCase();document.querySelectorAll(".kk-item").forEach(function(d){var ok=d.textContent.toLowerCase().includes(q);d.style.display=ok?"":"none";if(q&&ok)d.open=true;});});</script>';