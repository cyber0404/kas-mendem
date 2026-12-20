<?php
$standalone=empty($GLOBALS['pdo']);if($standalone){require_once __DIR__.'/admin_layout.php';echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Statistik RT</title><link rel="stylesheet" href="app.css?v=20261216menu53"><link rel="stylesheet" href="tema.css?v=20261219temaatas10"><script src="tema.js?v=20261219temaatas10"></script></head><body><main><h1>Statistik RT</h1>';}

try{$pdo=$GLOBALS['pdo']??$pdo;
$base=['015','016','017'];$data=[];foreach($base as $r)$data[$r]=['rt'=>$r,'kk'=>0,'jiwa'=>0,'masuk'=>0,'sudah'=>0];
$q=$pdo->query("SELECT LPAD(CAST(k.rt AS UNSIGNED),3,'0') rt,COUNT(DISTINCT k.no_kk) kk,COUNT(a.id) jiwa FROM kk k LEFT JOIN anggota_kk a ON a.no_kk=k.no_kk WHERE k.status_warga='Aktif' OR k.status_warga IS NULL OR k.status_warga='' GROUP BY LPAD(CAST(k.rt AS UNSIGNED),3,'0')");
foreach($q as $r){if(!isset($data[$r['rt']]))$data[$r['rt']]=['rt'=>$r['rt'],'kk'=>0,'jiwa'=>0,'masuk'=>0,'sudah'=>0];$data[$r['rt']]['kk']=(int)$r['kk'];$data[$r['rt']]['jiwa']=(int)$r['jiwa'];}
$q=$pdo->prepare("SELECT LPAD(CAST(rt AS UNSIGNED),3,'0') rt,COALESCE(SUM(nominal),0) masuk,COUNT(DISTINCT no_kk) sudah FROM iuran_kas WHERE bulan=? AND tahun=? AND status_setor NOT LIKE 'Batal%' GROUP BY LPAD(CAST(rt AS UNSIGNED),3,'0')");$q->execute([(int)date('n'),(int)date('Y')]);
foreach($q as $r){if(!isset($data[$r['rt']]))$data[$r['rt']]=['rt'=>$r['rt'],'kk'=>0,'jiwa'=>0,'masuk'=>0,'sudah'=>0];$data[$r['rt']]['masuk']=(int)$r['masuk'];$data[$r['rt']]['sudah']=(int)$r['sudah'];}
ksort($data);
$uSrt=$_SESSION['user']??null; $tampilBonusSrt=in_array($uSrt['role']??'',['rt','admin','kadus','rw'],true); if(($uSrt['role']??'')==='rt'){$rtSayaSrt=str_pad((string)($uSrt['wilayah_rt']??''),3,'0',STR_PAD_LEFT); $data=array_filter($data,fn($k)=>$k===$rtSayaSrt,ARRAY_FILTER_USE_KEY); if(!$data)$data=[$rtSayaSrt=>['kk'=>0,'jiwa'=>0,'masuk'=>0,'sudah'=>0]];}$tot=array_sum(array_column($data,'kk'));$totjiwa=array_sum(array_column($data,'jiwa'));$totmasuk=array_sum(array_column($data,'masuk'));
echo '<section class="card"><h2>🏠 KK per RT Dusun Mendem</h2><p>Total KK aktif: <strong>'.$tot.' KK</strong> · Total jiwa: <strong>'.$totjiwa.'</strong> · Pemasukan periode: <strong>Rp'.number_format($totmasuk,0,',','.').'</strong>'.($tampilBonusSrt?' · Bonus RT (10%): <strong>Rp'.number_format($totmasuk*0.1,0,',','.').'</strong>':'').' · Periode '.date('m-Y').'</p><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px">';
foreach($data as $r){$belum=max(0,$r['kk']-$r['sudah']);echo '<div style="padding:16px;border-radius:16px;background:linear-gradient(145deg,var(--surface),var(--surface2));box-shadow:0 10px 22px #0002"><strong style="font-size:1.4rem">RT '.htmlspecialchars($r['rt']).'</strong><br><strong>'.$r['kk'].' KK</strong> · '.$r['jiwa'].' jiwa<br>Pemasukan: <strong>Rp'.number_format($r['masuk'],0,',','.').'</strong><br>'.($tampilBonusSrt?'Bonus RT (10%): <strong>Rp'.number_format($r['masuk']*0.1,0,',','.').'</strong><br>':'').'Sudah bayar: '.$r['sudah'].' KK · Belum: '.$belum.' KK</div>';}
echo '</div></section>';
}catch(Throwable $e){}

if(!empty($standalone))echo '</main><script src="shell.js?v=audit20261220"></script><script src="app.js?v=20261219l"></script><script src="drawer.js?v=20261216menu53"></script></body></html>';
