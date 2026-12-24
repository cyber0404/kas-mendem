<?php
require "config.php";
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec("CREATE TABLE IF NOT EXISTS api_tokens(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,token_hash VARCHAR(64),expires_at DATETIME,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
$pdo->exec("CREATE TABLE IF NOT EXISTS api_audit_log(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,aksi VARCHAR(80),target VARCHAR(120),alasan TEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
function out($d,$c=200){http_response_code($c);echo json_encode($d,JSON_UNESCAPED_UNICODE);exit;}
function bad($m,$c=400){out(["error"=>$m],$c);}
$raw=file_get_contents("php://input"); $in=json_decode($raw,true); if(!is_array($in)) $in=$_POST?:[];
$act=$_GET["action"]??($in["action"]??"");
$q=function($s,$p=[])use($pdo){$st=$pdo->prepare($s);$st->execute($p);return $st->fetchAll(PDO::FETCH_ASSOC);};
$one=function($s,$p=[])use($pdo){$st=$pdo->prepare($s);$st->execute($p);return $st->fetchColumn();};
$row=function($s,$p=[])use($pdo){$st=$pdo->prepare($s);$st->execute($p);return $st->fetch(PDO::FETCH_ASSOC);};
try{
if($act==="login"){
  $u=$row("SELECT * FROM users WHERE username=?",[trim($in["username"]??"")]);
  if(!$u||!in_array($u["role"],["kadus","rt"],true)||!password_verify($in["password"]??"",$u["password"])) bad("Login gagal",401);
  $tok=bin2hex(random_bytes(32));
  $pdo->prepare("INSERT INTO api_tokens(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 DAY))")->execute([$u["id"],hash("sha256",$tok)]);
  out(["token"=>$tok,"nama"=>$u["nama_lengkap"],"role"=>$u["role"],"rt"=>$u["wilayah_rt"],"rw"=>"005"]);
}
$h=$_SERVER["HTTP_AUTHORIZATION"]??($_SERVER["HTTP_X_API_TOKEN"]??"");
$tok=preg_match("/Bearer\s+(.+)/",$h,$m)?trim($m[1]):trim($h);
if(!$tok) bad("Unauthorized",401);
$me=$row("SELECT u.* FROM api_tokens t JOIN users u ON u.id=t.user_id WHERE t.token_hash=? AND t.expires_at>NOW() AND u.role IN ('kadus','rt')",[hash("sha256",$tok)]);
if(!$me) bad("Unauthorized",401);
$isKadus=$me["role"]==="kadus"; $myRt=$me["wilayah_rt"]?str_pad(preg_replace('/\D/','',$me["wilayah_rt"]),3,'0',STR_PAD_LEFT):null;
$audit=function($aksi,$target,$alasan="")use($pdo,$me){try{$pdo->prepare("INSERT INTO api_audit_log(user_id,aksi,target,alasan) VALUES(?,?,?,?)")->execute([$me["id"],$aksi,(string)$target,$alasan]);}catch(Exception $e){}};
$validRt=function($rt)use($isKadus,$myRt){$rt=str_pad(preg_replace('/\D/','',(string)$rt),3,'0',STR_PAD_LEFT); if(!in_array($rt,["015","016","017"],true)) bad("RT harus 015, 016, atau 017"); if(!$isKadus&&$rt!==$myRt) bad("Di luar wilayah RT Anda",403); return $rt;};
$scopeRt=function($alias="")use($isKadus,$myRt){return $isKadus?["",[]]:[" AND {$alias}rt=?",[$myRt]];};
$needAlasan=function()use($in){$a=trim($in["alasan"]??""); if(strlen($a)<3) bad("Alasan wajib diisi"); return $a;};
$posInt=function($v,$label){$n=(int)$v; if($n<=0) bad("$label harus lebih dari 0"); return $n;};

if($act==="me") out(["nama"=>$me["nama_lengkap"],"role"=>$me["role"],"rt"=>$myRt,"rw"=>"005"]);
if($act==="logout"){$pdo->prepare("DELETE FROM api_tokens WHERE token_hash=?")->execute([hash("sha256",$tok)]);out(["ok"=>true]);}
if($act==="dashboard"){
  [$w,$p]=$scopeRt(); $bulan=(int)date("n"); $tahun=(int)date("Y");
  $kk=(int)$one("SELECT COUNT(*) FROM kk WHERE status_warga='Aktif'$w",$p);
  $sudah=(int)$one("SELECT COUNT(DISTINCT i.no_kk) FROM iuran_kas i JOIN kk k ON k.no_kk=i.no_kk WHERE i.bulan=? AND i.tahun=?".($isKadus?"":" AND k.rt=?"),$isKadus?[$bulan,$tahun]:[$bulan,$tahun,$myRt]);
  out(["kk"=>$kk,"penduduk"=>(int)$one("SELECT COUNT(*) FROM anggota_kk a JOIN kk k ON k.no_kk=a.no_kk WHERE 1=1".($isKadus?"":" AND k.rt=?"),$isKadus?[]:[$myRt]),
  "masuk_bulan"=>(int)$one("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE bulan=? AND tahun=?$w",array_merge([$bulan,$tahun],$p)),
  "keluar_bulan"=>$isKadus?(int)$one("SELECT COALESCE(SUM(nominal),0) FROM pengeluaran WHERE MONTH(tanggal)=? AND YEAR(tanggal)=? AND status_persetujuan='disetujui'",[$bulan,$tahun]):0,
  "saldo"=>(int)$one("SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE 1=1$w",$p)-($isKadus?(int)$one("SELECT COALESCE(SUM(nominal),0) FROM pengeluaran WHERE status_persetujuan='disetujui'"):0),
  "sudah_bayar"=>$sudah,"belum_bayar"=>max(0,$kk-$sudah),
  "pending"=>(int)$one("SELECT COUNT(*) FROM iuran_kas WHERE status_setor='Di RT'$w",$p)+(int)$one("SELECT COUNT(*) FROM pengeluaran WHERE status_persetujuan IN ('menunggu','pending')"),
  "bulan"=>$bulan,"tahun"=>$tahun]);
}
if($act==="kk"){
  $cari="%".trim($_GET["q"]??"")."%"; $rt=$_GET["rt"]??""; $w="";$p=[$cari,$cari];
  if($rt!==""){$w.=" AND rt=?";$p[]=$validRt($rt);} elseif(!$isKadus){$w.=" AND rt=?";$p[]=$myRt;}
  out($q("SELECT no_kk,nama_kepala,rt,rw,alamat,no_wa,status_warga FROM kk WHERE (nama_kepala LIKE ? OR no_kk LIKE ?)$w ORDER BY rt,nama_kepala LIMIT 200",$p));
}
if($act==="penduduk"){
  $cari="%".trim($_GET["q"]??"")."%"; $rt=$_GET["rt"]??""; $w="";$p=[$cari];
  if($rt!==""){$w.=" AND k.rt=?";$p[]=$validRt($rt);} elseif(!$isKadus){$w.=" AND k.rt=?";$p[]=$myRt;}
  out($q("SELECT a.id,a.no_kk,a.nama_lengkap,a.jenis_kelamin,a.hubungan,a.status_hidup,k.nama_kepala,k.rt FROM anggota_kk a JOIN kk k ON k.no_kk=a.no_kk WHERE a.nama_lengkap LIKE ?$w ORDER BY a.nama_lengkap LIMIT 300",$p));
}
if($act==="pemasukan"){[$w,$p]=$scopeRt("i.");$cari="%".trim($_GET["q"]??"")."%";out($q("SELECT i.id,i.no_kk,i.tanggal_bayar,i.bulan,i.tahun,i.nominal,i.metode_bayar,i.status_setor,k.nama_kepala,i.rt,i.tarif_snapshot,i.bonus_rt_snapshot,i.setor_kadus_snapshot FROM iuran_kas i LEFT JOIN kk k ON k.no_kk=i.no_kk WHERE k.nama_kepala LIKE ?$w ORDER BY i.id DESC LIMIT 200",array_merge([$cari],$p)));}
if($act==="pengeluaran"){ $cari="%".trim($_GET["q"]??"")."%"; out($q("SELECT id,tanggal,kategori,uraian,nominal,status_persetujuan,diinput_oleh FROM pengeluaran WHERE uraian LIKE ? OR kategori LIKE ? ORDER BY id DESC LIMIT 200",[$cari,$cari]));}
if($act==="bansos"){[$w,$p]=$scopeRt();$cari="%".trim($_GET["q"]??"")."%";out($q("SELECT id,no_kk,nama_penerima,rt,jenis_bantuan,sumber_dana,keterangan_manfaat,tahun_anggaran,status_penerima,nominal,periode FROM bansos WHERE nama_penerima LIKE ?$w ORDER BY id DESC LIMIT 200",array_merge([$cari],$p)));}
if($act==="pengumuman") out($q("SELECT id,judul,isi,tanggal_mulai,tanggal_selesai,aktif,oleh FROM pengumuman ORDER BY id DESC LIMIT 100"));
if($act==="media") out($q("SELECT id,judul,keterangan,foto_file AS nama_file,urutan,tampil FROM slideshow_kegiatan ORDER BY urutan,id LIMIT 100"));
if($act==="verifikasi"){
  [$w,$p]=$scopeRt("i.");
  out(["iuran"=>$q("SELECT i.id,i.no_kk,i.bulan,i.tahun,i.nominal,i.status_setor,k.nama_kepala,i.rt FROM iuran_kas i LEFT JOIN kk k ON k.no_kk=i.no_kk WHERE i.status_setor='Di RT'$w ORDER BY i.id DESC LIMIT 100",$p),
  "pengeluaran"=>$q("SELECT id,tanggal,kategori,uraian,nominal,status_persetujuan FROM pengeluaran WHERE status_persetujuan IN ('menunggu','pending') ORDER BY id DESC LIMIT 100")]);
}
if($act==="tambah_pemasukan"||$act==="edit_pemasukan"){
  $kk=$row("SELECT * FROM kk WHERE no_kk=?",[$in["no_kk"]??""]); if(!$kk) bad("KK tidak ditemukan",404);
  $rt=$validRt($kk["rt"]); $bulan=(int)($in["bulan"]??date("n")); $tahun=(int)($in["tahun"]??date("Y"));
  if($bulan<1||$bulan>12||$tahun<2020||$tahun>2100) bad("Bulan/tahun tidak valid");
  $metode=in_array($in["metode"]??"tunai",["tunai","transfer","qris"],true)?$in["metode"]:"tunai";
  try{
    if($act==="tambah_pemasukan"){
      $pdo->prepare("INSERT INTO iuran_kas(no_kk,rt,bulan,tahun,nominal,tanggal_bayar,petugas_rt,status_setor,metode_bayar,tarif_snapshot,persen_rt_snapshot,bonus_rt_snapshot,setor_kadus_snapshot) VALUES(?,?,?,?,10000,CURDATE(),?,'Di RT',?,10000,10,1000,9000)")
      ->execute([$kk["no_kk"],$rt,$bulan,$tahun,$me["nama_lengkap"],$metode]); $id=$pdo->lastInsertId(); $audit($act,$id);
    }else{
      $alasan=$needAlasan(); $id=$posInt($in["id"]??0,"ID");
      $pdo->prepare("UPDATE iuran_kas SET no_kk=?,rt=?,bulan=?,tahun=?,nominal=10000,metode_bayar=?,tarif_snapshot=10000,persen_rt_snapshot=10,bonus_rt_snapshot=1000,setor_kadus_snapshot=9000 WHERE id=?")
      ->execute([$kk["no_kk"],$rt,$bulan,$tahun,$metode,$id]); $audit($act,$id,$alasan);
    }
  }catch(PDOException $e){ if($e->getCode()==23000) bad("Iuran KK bulan ini sudah ada",409); throw $e; }
  out(["ok"=>true,"id"=>(int)$id,"nominal"=>10000,"bonus_rt"=>1000,"setor_kadus"=>9000]);
}
if($act==="hapus_pemasukan"){$alasan=$needAlasan();$id=$posInt($in["id"]??0,"ID");if(!$isKadus)bad("Hanya Kadus",403);$pdo->prepare("DELETE FROM iuran_kas WHERE id=?")->execute([$id]);$audit($act,$id,$alasan);out(["ok"=>true]);}
if($act==="tambah_pengeluaran"||$act==="edit_pengeluaran"){
  $nominal=$posInt($in["nominal"]??$in["jumlah"]??0,"Nominal"); $kategori=trim($in["kategori"]??"Umum"); $uraian=trim($in["uraian"]??$in["deskripsi"]??"");
  if($uraian==="") bad("Uraian wajib diisi");
  if($act==="tambah_pengeluaran"){$pdo->prepare("INSERT INTO pengeluaran(tanggal,kategori,uraian,nominal,diinput_oleh,status_persetujuan) VALUES(CURDATE(),?,?,?,?,?)")->execute([$kategori,$uraian,$nominal,$me["nama_lengkap"],$isKadus?"disetujui":"menunggu"]);$id=$pdo->lastInsertId();$audit($act,$id);}
  else{$alasan=$needAlasan();$id=$posInt($in["id"]??0,"ID");$pdo->prepare("UPDATE pengeluaran SET kategori=?,uraian=?,nominal=? WHERE id=?")->execute([$kategori,$uraian,$nominal,$id]);$audit($act,$id,$alasan);}
  out(["ok"=>true,"id"=>(int)$id]);
}
if($act==="hapus_pengeluaran"){$alasan=$needAlasan();if(!$isKadus)bad("Hanya Kadus",403);$id=$posInt($in["id"]??0,"ID");$pdo->prepare("DELETE FROM pengeluaran WHERE id=?")->execute([$id]);$audit($act,$id,$alasan);out(["ok"=>true]);}
if($act==="tambah_bansos"||$act==="edit_bansos"){
  $kk=$row("SELECT * FROM kk WHERE no_kk=?",[$in["no_kk"]??""]); if(!$kk) bad("KK tidak ditemukan",404); $rt=$validRt($kk["rt"]);
  $nama=trim($in["nama_penerima"]??$kk["nama_kepala"]); $jenis=trim($in["jenis_bantuan"]??""); if($jenis==="")bad("Jenis bantuan wajib diisi");
  $nik=preg_replace('/\D/','',$in["nik_penerima"]??""); if(strlen($nik)!==16)bad("NIK penerima harus 16 digit");
  $vals=[$kk["no_kk"],$nik,$nama,$rt,trim($in["sumber_dana"]??""),$jenis,trim($in["keterangan_manfaat"]??$jenis),trim($in["kriteria_kelayakan"]??""),(int)($in["tahun_anggaran"]??date("Y")),(int)($in["nominal"]??0),trim($in["periode"]??"")];
  if($act==="tambah_bansos"){$pdo->prepare("INSERT INTO bansos(no_kk,nik_penerima,nama_penerima,rt,sumber_dana,jenis_bantuan,keterangan_manfaat,kriteria_kelayakan,tahun_anggaran,nominal,periode) VALUES(?,?,?,?,?,?,?,?,?,?,?)")->execute($vals);$id=$pdo->lastInsertId();$audit($act,$id);}
  else{$alasan=$needAlasan();$id=$posInt($in["id"]??0,"ID");$vals[]=$id;$pdo->prepare("UPDATE bansos SET no_kk=?,nik_penerima=?,nama_penerima=?,rt=?,sumber_dana=?,jenis_bantuan=?,keterangan_manfaat=?,kriteria_kelayakan=?,tahun_anggaran=?,nominal=?,periode=? WHERE id=?")->execute($vals);$audit($act,$id,$alasan);}
  out(["ok"=>true,"id"=>(int)$id]);
}
if($act==="hapus_bansos"){$alasan=$needAlasan();if(!$isKadus)bad("Hanya Kadus",403);$id=$posInt($in["id"]??0,"ID");$pdo->prepare("DELETE FROM bansos WHERE id=?")->execute([$id]);$audit($act,$id,$alasan);out(["ok"=>true]);}
if($act==="tambah_pengumuman"||$act==="edit_pengumuman"){
  $judul=trim($in["judul"]??"");$isi=trim($in["isi"]??"");if($judul===""||$isi==="")bad("Judul dan isi wajib diisi");
  if($act==="tambah_pengumuman"){$pdo->prepare("INSERT INTO pengumuman(judul,isi,tanggal_mulai,tanggal_selesai,aktif,oleh) VALUES(?,?,CURDATE(),DATE_ADD(CURDATE(),INTERVAL 30 DAY),1,?)")->execute([$judul,$isi,$me["nama_lengkap"]]);$id=$pdo->lastInsertId();$audit($act,$id);}
  else{$alasan=$needAlasan();$id=$posInt($in["id"]??0,"ID");$pdo->prepare("UPDATE pengumuman SET judul=?,isi=? WHERE id=?")->execute([$judul,$isi,$id]);$audit($act,$id,$alasan);}
  out(["ok"=>true,"id"=>(int)$id]);
}
if($act==="hapus_pengumuman"){$alasan=$needAlasan();if(!$isKadus)bad("Hanya Kadus",403);$id=$posInt($in["id"]??0,"ID");$pdo->prepare("DELETE FROM pengumuman WHERE id=?")->execute([$id]);$audit($act,$id,$alasan);out(["ok"=>true]);}
if($act==="tambah_kk"||$act==="edit_kk"){
  if(!$isKadus)bad("Hanya Kadus",403);$no=preg_replace('/\D/','',$in["no_kk"]??"");if(strlen($no)!==16)bad("No. KK harus 16 digit");
  $rt=$validRt($in["rt"]??"");$nama=trim($in["nama_kepala"]??"");$alamat=trim($in["alamat"]??"");if($nama===""||$alamat==="")bad("Nama kepala dan alamat wajib diisi");
  try{
    if($act==="tambah_kk"){$pdo->prepare("INSERT INTO kk(no_kk,nama_kepala,rt,rw,alamat,no_wa) VALUES(?,?,?,'005',?,?)")->execute([$no,$nama,$rt,$alamat,trim($in["no_wa"]??"")]);$audit($act,$no);}
    else{$alasan=$needAlasan();$pdo->prepare("UPDATE kk SET nama_kepala=?,rt=?,rw='005',alamat=?,no_wa=? WHERE no_kk=?")->execute([$nama,$rt,$alamat,trim($in["no_wa"]??""),$no]);$audit($act,$no,$alasan);}
  }catch(PDOException $e){if($e->getCode()==23000)bad("No. KK sudah ada",409);throw $e;}
  out(["ok"=>true,"no_kk"=>$no]);
}
if($act==="hapus_kk"){$alasan=$needAlasan();if(!$isKadus)bad("Hanya Kadus",403);$no=$in["no_kk"]??"";$pdo->prepare("DELETE FROM kk WHERE no_kk=?")->execute([$no]);$audit($act,$no,$alasan);out(["ok"=>true]);}
if($act==="tambah_penduduk"||$act==="edit_penduduk"){
  $kk=$row("SELECT * FROM kk WHERE no_kk=?",[$in["no_kk"]??""]);if(!$kk)bad("KK tidak ditemukan",404);$validRt($kk["rt"]);
  $nik=preg_replace('/\D/','',$in["nik"]??"");if(strlen($nik)!==16)bad("NIK harus 16 digit");
  $nama=trim($in["nama_lengkap"]??"");if($nama==="")bad("Nama wajib diisi");
  $jk=in_array($in["jenis_kelamin"]??"L",["L","P"],true)?$in["jenis_kelamin"]:"L";
  $hub=in_array($in["hubungan"]??"Kepala Keluarga",["Kepala Keluarga","Istri","Anak","Orang Tua","Famili Lain"],true)?$in["hubungan"]:"Famili Lain";
  try{
    if($act==="tambah_penduduk"){$pdo->prepare("INSERT INTO anggota_kk(no_kk,nik,nama_lengkap,hubungan,jenis_kelamin) VALUES(?,?,?,?,?)")->execute([$kk["no_kk"],$nik,$nama,$hub,$jk]);$id=$pdo->lastInsertId();$audit($act,$id);}
    else{$alasan=$needAlasan();$id=$posInt($in["id"]??0,"ID");$pdo->prepare("UPDATE anggota_kk SET no_kk=?,nik=?,nama_lengkap=?,hubungan=?,jenis_kelamin=? WHERE id=?")->execute([$kk["no_kk"],$nik,$nama,$hub,$jk,$id]);$audit($act,$id,$alasan);}
  }catch(PDOException $e){if($e->getCode()==23000)bad("NIK sudah ada",409);throw $e;}
  out(["ok"=>true,"id"=>(int)$id]);
}
if($act==="hapus_penduduk"){$alasan=$needAlasan();if(!$isKadus)bad("Hanya Kadus",403);$id=$posInt($in["id"]??0,"ID");$pdo->prepare("DELETE FROM anggota_kk WHERE id=?")->execute([$id]);$audit($act,$id,$alasan);out(["ok"=>true]);}
if($act==="verifikasi_aksi"){
  if(!$isKadus)bad("Hanya Kadus yang memverifikasi",403);$id=$posInt($in["id"]??0,"ID");$setuju=!empty($in["setuju"]);
  if(($in["jenis"]??"pengeluaran")==="iuran"){$pdo->prepare("UPDATE iuran_kas SET status_setor=?,tgl_verifikasi_kadus=CURDATE() WHERE id=?")->execute([$setuju?"Diterima Kadus/Lurah":"Di RT",$id]);}
  else{$pdo->prepare("UPDATE pengeluaran SET status_persetujuan=?,disetujui_oleh=? WHERE id=?")->execute([$setuju?"disetujui":"ditolak",$me["nama_lengkap"],$id]);}
  $audit($act,$id,$setuju?"setuju":"tolak");out(["ok"=>true]);
}
if($act==="upload_media"){
  if(empty($_FILES["foto"])||$_FILES["foto"]["error"]!==UPLOAD_ERR_OK)bad("Foto tidak terkirim");
  if($_FILES["foto"]["size"]>8*1024*1024)bad("Foto maksimal 8 MB");
  $mime=mime_content_type($_FILES["foto"]["tmp_name"]);$map=["image/jpeg"=>"jpg","image/png"=>"png","image/webp"=>"webp"];
  if(!isset($map[$mime]))bad("Format foto tidak didukung");
  if(!is_dir("uploads/slideshow"))mkdir("uploads/slideshow",0775,true);
  $fn="slide_".time()."_".bin2hex(random_bytes(4)).".".$map[$mime];
  if(!move_uploaded_file($_FILES["foto"]["tmp_name"],"uploads/slideshow/".$fn))bad("Upload gagal",500);
  $pdo->prepare("INSERT INTO slideshow_kegiatan(judul,keterangan,foto_file,tampil) VALUES(?,?,?,1)")->execute([trim($_POST["judul"]??"Foto Galeri"),trim($_POST["keterangan"]??""),$fn]);
  $audit($act,$fn);out(["ok"=>true,"file"=>$fn]);
}
if($act==="hapus_media"){$alasan=$needAlasan();if(!$isKadus)bad("Hanya Kadus",403);$id=$posInt($in["id"]??0,"ID");$m=$row("SELECT foto_file FROM slideshow_kegiatan WHERE id=?",[$id]);$pdo->prepare("DELETE FROM slideshow_kegiatan WHERE id=?")->execute([$id]);if($m&&basename($m["foto_file"])===$m["foto_file"])@unlink("uploads/slideshow/".$m["foto_file"]);$audit($act,$id,$alasan);out(["ok"=>true]);}
bad("Action tidak dikenal",404);
}catch(PDOException $e){error_log("api_admin: ".$e->getMessage());bad("Terjadi kesalahan server",500);}
