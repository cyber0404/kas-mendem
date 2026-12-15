<?php require 'config.php'; header('Content-Type: application/json'); header('Cache-Control: no-store');
$vid=$_GET['vid']??($_COOKIE['vid']??''); if(!preg_match('/^[a-zA-Z0-9_-]{16,64}$/',(string)$vid)){$vid=bin2hex(random_bytes(16));}
setcookie('vid',$vid,['expires'=>time()+31536000,'path'=>'/','secure'=>true,'httponly'=>false,'samesite'=>'Lax']);
$id=substr(hash('sha256',$vid),0,32); $page=substr($_GET['page']??'',0,120);
try{$pdo->exec("CREATE TABLE IF NOT EXISTS pengunjung_online(id VARCHAR(64) PRIMARY KEY,waktu INT,halaman VARCHAR(255))");
$pdo->prepare("INSERT INTO pengunjung_online(id,waktu,halaman) VALUES(?,?,?) ON DUPLICATE KEY UPDATE waktu=VALUES(waktu),halaman=VALUES(halaman)")->execute([$id,time(),$page]);
$pdo->prepare("DELETE FROM pengunjung_online WHERE waktu<?")->execute([time()-60]);
$n=(int)$pdo->query("SELECT COUNT(*) FROM pengunjung_online WHERE waktu>=".(time()-60))->fetchColumn();
}catch(Throwable $e){$n=0;}
echo json_encode(['online'=>$n,'expiry'=>60,'heartbeat'=>20,'server_time'=>time()]);
