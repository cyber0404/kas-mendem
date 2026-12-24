<?php if(!function_exists('e')){function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}}
// CRUD lengkap KK - Mendem
$kmsg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
$ka=$_POST['aksi']??'';
try{
if($ka==='tambah_kk'||$ka==='edit_kk'){
$no=trim($_POST['no_kk']??'');
$nama=trim($_POST['nama_kepala']??'');
if($no===''||$nama==='')throw new Exception('No KK dan nama kepala wajib diisi.');
  $krt=str_pad(trim($_POST['rt']??''),3,'0',STR_PAD_LEFT);if(!in_array($krt,['015','016','017'],true))throw new Exception('RT hanya boleh 015, 016, atau 017 (RW 005).');
$v=[$no,$nama,trim($_POST['rt']??''),trim($_POST['rw']??'01'),
trim($_POST['alamat']??''),trim($_POST['kategori_ekonomi']??''),
trim($_POST['status_warga']??'Aktif'),
trim($_POST['keterangan_status']??''),
trim($_POST['no_wa']??''),trim($_POST['status_khusus']??'')];
  $v[2]=$krt;$v[3]='005';
  $pdo->beginTransaction();$members=[];foreach(($_POST['anggota_nama']??[]) as $i=>$an){$an=trim($an);if($an==='')continue;$nik=preg_replace('/\D/','',$_POST['anggota_nik'][$i]??'');if(strlen($nik)!==16)throw new Exception('NIK anggota '.$an.' harus 16 digit.');$members[]=[(int)($_POST['anggota_id'][$i]??0),$nik,$an,$_POST['anggota_hubungan'][$i]??'Kepala Keluarga',$_POST['anggota_jk'][$i]??'L',trim($_POST['anggota_tempat'][$i]??''),($_POST['anggota_tgl'][$i]??'')?:null,trim($_POST['anggota_pekerjaan'][$i]??''),trim($_POST['anggota_kawin'][$i]??''),$_POST['anggota_hidup'][$i]??'Hidup',trim($_POST['anggota_yatim'][$i]??''),!empty($_POST['anggota_hapus'][$i])];}
if($ka==='tambah_kk'){
$q=$pdo->prepare('INSERT INTO kk(no_kk,nama_kepala,rt,rw,alamat,kategori_ekonomi,status_warga,keterangan_status,no_wa,status_khusus) VALUES(?,?,?,?,?,?,?,?,?,?)');
$q->execute($v);$kmsg='KK ditambahkan.';
}else{
$old=trim($_POST['no_kk_lama']??$no);
$v[]=$old;
$q=$pdo->prepare('UPDATE kk SET no_kk=?,nama_kepala=?,rt=?,rw=?,alamat=?,kategori_ekonomi=?,status_warga=?,keterangan_status=?,no_wa=?,status_khusus=? WHERE no_kk=?');
$q->execute($v);
if($old!==$no){$u=$pdo->prepare('UPDATE anggota_kk SET no_kk=? WHERE no_kk=?');$u->execute([$no,$old]);}
$kmsg='KK diperbarui.';}foreach($members as $m){if($m[11]&&$m[0]){$pdo->prepare('DELETE FROM anggota_kk WHERE id=? AND no_kk=?')->execute([$m[0],$no]);continue;}if($m[11])continue;if($m[0]){$pdo->prepare('UPDATE anggota_kk SET no_kk=?,nik=?,nama_lengkap=?,hubungan=?,jenis_kelamin=?,tempat_lahir=?,tgl_lahir=?,pekerjaan=?,status_kawin=?,status_hidup=?,status_yatim=? WHERE id=?')->execute([$no,$m[1],$m[2],$m[3],$m[4],$m[5],$m[6],$m[7],$m[8],$m[9],$m[10],$m[0]]);}else{$pdo->prepare('INSERT INTO anggota_kk(no_kk,nik,nama_lengkap,hubungan,jenis_kelamin,tempat_lahir,tgl_lahir,pekerjaan,status_kawin,status_hidup,status_yatim)VALUES(?,?,?,?,?,?,?,?,?,?,?)')->execute([$no,$m[1],$m[2],$m[3],$m[4],$m[5],$m[6],$m[7],$m[8],$m[9],$m[10]]);}}$pdo->commit();$kmsg.=' Anggota tersimpan: '.count($members).'.';
}elseif($ka==='hapus_kk_crud'){
$no=trim($_POST['no_kk']??'');
$c=$pdo->prepare('SELECT COUNT(*) FROM anggota_kk WHERE no_kk=?');
$c->execute([$no]);
if($c->fetchColumn())throw new Exception('KK masih punya anggota. Hapus/pindah anggota dulu.');
$q=$pdo->prepare('DELETE FROM kk WHERE no_kk=?');
$q->execute([$no]);$kmsg='KK dihapus.';}
}catch(Throwable $e){$kmsg=($e instanceof PDOException)?'Data tidak bisa disimpan. Periksa isian lalu coba lagi.':$e->getMessage();error_log($e->getMessage());if($pdo->inTransaction())$pdo->rollBack();}}
$kedit=null;
if(!empty($_GET['edit_kk'])){
$q=$pdo->prepare('SELECT * FROM kk WHERE no_kk=?');
$q->execute([$_GET['edit_kk']]);
$kedit=$q->fetch()?:null;}
echo '<section class="card"><h2>Input KK + Anggota</h2>';
if($kmsg)echo '<p><strong>'.e($kmsg).'</strong></p>';
echo '<form method="post" class="form-grid">';
echo '<input type="hidden" name="aksi" value="'.($kedit?'edit_kk':'tambah_kk').'">';
if($kedit)echo '<input type="hidden" name="no_kk_lama" value="'.e($kedit['no_kk']).'">';
$kf=function($n,$l)use($kedit){
echo '<label>'.$l.' <input name="'.$n.'" value="'.e($_POST[$n]??($kedit[$n]??'')).'"></label>';};
$kf('no_kk','No KK');$kf('nama_kepala','Nama Kepala Keluarga');
echo '<label>RT <select name="rt" required>';foreach(['015','016','017'] as $o){$sel=(str_pad($kedit['rt']??'015',3,'0',STR_PAD_LEFT)===$o)?' selected':'';echo '<option'.$sel.'>'.$o.'</option>';}echo '</select></label><label>RW <input name="rw" value="005" readonly></label>';$kf('alamat','Alamat');
echo '<label>Kelas Ekonomi <select name="kategori_ekonomi">';
foreach(['Mampu','Menengah','Kurang Mampu'] as $o){
$sel=(($kedit['kategori_ekonomi']??'')===$o)?' selected':'';
echo '<option'.$sel.'>'.$o.'</option>';}
echo '</select></label>';
echo '<label>Status Warga <select name="status_warga">';
foreach(['Aktif','Meninggal','Pindah','Nonaktif'] as $o){
$sel=(($kedit['status_warga']??'Aktif')===$o)?' selected':'';
echo '<option'.$sel.'>'.$o.'</option>';}
echo '</select></label>';
$kf('keterangan_status','Keterangan Status');
$kf('no_wa','No WA');$kf('status_khusus','Status Khusus');

$am=[];if($kedit){$st=$pdo->prepare('SELECT * FROM anggota_kk WHERE no_kk=? ORDER BY id');$st->execute([$kedit['no_kk']]);$am=$st->fetchAll();}if(!$am)$am=[[]];$ao=function($n,$opts,$v){echo '<select name="'.$n.'[]">';foreach($opts as $o)echo '<option'.($o===$v?' selected':'').'>'.e($o).'</option>';echo '</select>';};echo '<h3 style="grid-column:1/-1">Anggota KK</h3><div id="anggotaRows" style="grid-column:1/-1;display:grid;gap:12px">';foreach($am as $a){echo '<div class="anggota-row form-grid" style="border:1px solid #d4af37;padding:12px;border-radius:12px"><input type="hidden" name="anggota_id[]" value="'.(int)($a['id']??0).'"><label>Nama Anggota<input name="anggota_nama[]" value="'.e($a['nama_lengkap']??'').'"></label><label>NIK<input name="anggota_nik[]" maxlength="16" value="'.e($a['nik']??'').'"></label><label>Hubungan';$ao('anggota_hubungan',['Kepala Keluarga','Istri','Anak','Orang Tua','Famili Lain'],$a['hubungan']??'Kepala Keluarga');echo '</label><label>Jenis Kelamin';$ao('anggota_jk',['L','P'],$a['jenis_kelamin']??'L');echo '</label><label>Tempat Lahir<input name="anggota_tempat[]" value="'.e($a['tempat_lahir']??'').'"></label><label>Tanggal Lahir<input type="date" name="anggota_tgl[]" value="'.e($a['tgl_lahir']??'').'"></label><label>Pekerjaan<input name="anggota_pekerjaan[]" value="'.e($a['pekerjaan']??'').'"></label><label>Status Kawin';$ao('anggota_kawin',['','Belum Kawin','Kawin','Cerai Hidup','Cerai Mati','Janda','Duda'],$a['status_kawin']??'');echo '</label><label>Status Hidup';$ao('anggota_hidup',['Hidup','Meninggal','Pindah'],$a['status_hidup']??'Hidup');echo '</label><label>Status Yatim';$ao('anggota_yatim',['','Yatim','Piatu','Yatim Piatu'],$a['status_yatim']??'');echo '</label><label>Hapus Anggota<select name="anggota_hapus[]"><option value="0">Tidak</option><option value="1">Ya, Hapus</option></select></label><button type="button" class="btn" onclick="this.closest(\'.anggota-row\').remove()">Hapus Baris</button></div>';}echo '</div><button type="button" class="btn" id="tambahAnggota">+ Tambah Anggota</button><script>document.getElementById("tambahAnggota").onclick=function(){var r=document.querySelector(".anggota-row").cloneNode(true);r.querySelectorAll("input").forEach(function(x){x.value=""});r.querySelectorAll("select").forEach(function(x){x.selectedIndex=0});document.getElementById("anggotaRows").appendChild(r);};</script>';
echo '<button class="btn">'.($kedit?'Simpan KK + Anggota':'Tambah KK + Anggota').'</button>';
if($kedit)echo ' <a class="btn" href="kk.php">Batal Edit</a>';
echo '</form>';
echo '<h3>🏠 Daftar KK</h3><p>Menampilkan 3 KK sesuai urutan RT/No.KK. Ketik nama kepala keluarga untuk mencari KK lain, lalu klik hasilnya.</p>';
echo '<label>Cari nama kepala keluarga<input id="cariKK" type="search" oninput="kkCari(this)" placeholder="🔎 Ketik nama…" autocomplete="off"></label>';
echo '<div id="hasilKK" style="display:grid;gap:6px;margin:8px 0"></div><div id="daftarKK" style="display:grid;gap:10px">';
$rows=$pdo->query('SELECT k.*,(SELECT COUNT(*) FROM anggota_kk a WHERE a.no_kk=k.no_kk) jml FROM kk k ORDER BY k.rt,k.nama_kepala')->fetchAll();foreach(array_slice($rows,0,3) as $r){
 echo '<div class="kk-kartu" style="display:block!important;border:1px solid #1e4d7a;border-radius:12px;padding:12px"><b>'.e($r['nama_kepala']).'</b><br>No.KK: '.e($r['no_kk']).'<br>RT '.e($r['rt']).'/RW '.e($r['rw']).' · '.e($r['kategori_ekonomi']).' · '.e($r['status_warga']).' · '.(int)$r['jml'].' anggota';
 echo '<div style="display:flex;gap:8px;margin-top:8px"><a class="btn" href="kk.php?edit_kk='.urlencode($r['no_kk']).'">✏️ Edit</a>';
 echo '<form method="post" style="display:inline" class="confirm-delete">';
 if(function_exists('csrf_field'))echo csrf_field();
 echo '<input type="hidden" name="aksi" value="hapus_kk_crud"><input type="hidden" name="no_kk" value="'.e($r['no_kk']).'"><button class="btn">🗑️ Hapus</button></form></div></div>';
}
echo '</div><div id="detailKK"></div></section>';
$data=[];foreach($rows as $r)$data[]=['no_kk'=>$r['no_kk'],'nama'=>$r['nama_kepala'],'rt'=>$r['rt'],'rw'=>$r['rw'],'kelas'=>$r['kategori_ekonomi'],'status'=>$r['status_warga'],'jml'=>(int)$r['jml']];
$csrf=function_exists('csrf_token')?csrf_token():'';
echo '<script>var DATAKK='.json_encode($data).',CSRFKK='.json_encode($csrf).';
function kkEsc(t){var d=document.createElement("div");d.textContent=t==null?"":t;return d.innerHTML;}
function kkKartu(r){return "<div class=\\"kk-kartu\\" style=\\"display:block!important;border:1px solid #1e4d7a;border-radius:12px;padding:12px\\"><b>"+kkEsc(r.nama)+"</b><br>No.KK: "+kkEsc(r.no_kk)+"<br>RT "+kkEsc(r.rt)+"/RW "+kkEsc(r.rw)+" · "+kkEsc(r.kelas)+" · "+kkEsc(r.status)+" · "+r.jml+" anggota<div style=\\"display:flex;gap:8px;margin-top:8px\\"><a class=\\"btn\\" href=\\"kk.php?edit_kk="+encodeURIComponent(r.no_kk)+"\\">✏️ Edit</a><form method=\\"post\\" style=\\"display:inline\\" class=\\"confirm-delete\\" onsubmit=\"return confirm(this.dataset.msg)\" data-msg=\"Hapus KK ini?\">"+(CSRFKK?"<input type=\\"hidden\\" name=\\"csrf\\" value=\\""+kkEsc(CSRFKK)+"\\">":"")+"<input type=\\"hidden\\" name=\\"aksi\\" value=\\"hapus_kk_crud\\"><input type=\\"hidden\\" name=\\"no_kk\\" value=\\""+kkEsc(r.no_kk)+"\\"><button class=\\"btn\\">🗑️ Hapus</button></form></div></div>";}
window.kkCari=function(inp){var q=inp.value.trim().toLowerCase(),hasil=document.getElementById("hasilKK"),detail=document.getElementById("detailKK"),daftar=document.getElementById("daftarKK");detail.innerHTML="";if(!q){hasil.innerHTML="";daftar.style.display="grid";return;}var m=DATAKK.filter(function(r){return (r.nama+" "+r.no_kk).toLowerCase().indexOf(q)>-1;});hasil.innerHTML=m.length?m.map(function(r){return "<button type=\\"button\\" class=\\"btn\\" style=\\"text-align:left\\" onclick=\\"kkPilih("+DATAKK.indexOf(r)+")\\">👤 "+kkEsc(r.nama)+" · RT "+kkEsc(r.rt)+"/RW "+kkEsc(r.rw)+"</button>";}).join(""):"<p>Tidak ada KK dengan nama itu.</p>";};
window.kkPilih=function(i){var r=DATAKK[i];document.getElementById("daftarKK").style.display="none";document.getElementById("hasilKK").innerHTML="";document.getElementById("cariKK").value=r.nama;document.getElementById("detailKK").innerHTML="<h4>Hasil pencarian</h4>"+kkKartu(r)+"<p><button type=\\"button\\" class=\\"btn\\" onclick=\\"kkKembali()\\">↩️ Tampilkan 3 KK lagi</button></p>";};
window.kkKembali=function(){document.getElementById("detailKK").innerHTML="";var i=document.getElementById("cariKK");i.value="";document.getElementById("daftarKK").style.display="grid";i.focus();};
</script>';

echo '<script>document.addEventListener("submit",function(e){var f=e.target;if(f.classList&&f.classList.contains("confirm-delete")&&!f.dataset.ok){e.preventDefault();f.dataset.ok=1;var b=f.querySelector("button");if(b)b.textContent="Yakin Hapus?";}});</script>';
echo '<script>document.addEventListener("click",function(e){if(e.target.id==="tambahAnggota"){var r=document.querySelector(".anggota-row").cloneNode(true);r.querySelectorAll("input").forEach(function(x){x.value=""});r.querySelectorAll("select").forEach(function(x){x.selectedIndex=0});document.getElementById("anggotaRows").appendChild(r);}if(e.target.textContent.trim()==="Hapus Baris"){e.target.closest(".anggota-row").remove();}});</script>';
