<?php
date_default_timezone_set("Asia/Jakarta");
function csrf_token(){ if(empty($_SESSION["csrf"])) $_SESSION["csrf"]=bin2hex(random_bytes(32)); return $_SESSION["csrf"]; }
function csrf_field(){ return "<input type=\"hidden\" name=\"csrf\" value=\"".htmlspecialchars(csrf_token(),ENT_QUOTES)."\">"; }
function csrf_check(){ if($_SERVER["REQUEST_METHOD"]==="POST" && (empty($_POST["csrf"]) || !hash_equals($_SESSION["csrf"]??"",$_POST["csrf"]))) { http_response_code(403); exit("Token keamanan tidak valid. Muat ulang halaman."); } }
function samarkan_nomor($s){ $s=preg_replace("/\D/","",(string)$s); if(strlen($s)<=6) return "***"; return substr($s,0,4).str_repeat("*",max(4,strlen($s)-6)).substr($s,-2); }
function sesi_aman(){ if(session_status()===PHP_SESSION_ACTIVE){ if(($_SESSION["user"]["role"]??"")!=="kadus" && !empty($_SESSION["last_activity"]) && time()-$_SESSION["last_activity"]>300){ session_unset(); session_destroy(); } else { $_SESSION["last_activity"]=time(); } } }
sesi_aman();
function upload_gambar_aman($tmp,$name,$size){ $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION)); if(!in_array($ext,["jpg","jpeg","png","webp"],true)) return false; if($size<=0||$size>3*1024*1024) return false; $info=@getimagesize($tmp); if($info===false) return false; $mime=$info["mime"]??""; if(!in_array($mime,["image/jpeg","image/png","image/webp"],true)) return false; return $ext; }

if(basename($_SERVER['SCRIPT_NAME']??'')==='keamanan.php'){require_once __DIR__.'/admin_layout.php';admin_head('Keamanan','keamanan');echo '<section class="card"><h2>Keamanan Mendem</h2><p>CSRF aktif di form admin. Sesi Kadus tidak idle logout, role lain timeout 5 menit. Upload gambar dibatasi jpg/png/webp maks 3MB. Nomor sensitif disamarkan di publik.</p><p><a class="btn" href="akun.php">Manajemen Akun</a> <a class="btn" href="backup.php">Backup</a> <a class="btn" href="admin.php">Dashboard</a></p></section>';admin_foot();}
