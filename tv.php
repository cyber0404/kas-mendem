<?php
/* Mode TV Dusun Mendem: khusus TV/desktop landscape 16:9, slide 12 detik, data real, refresh 5 menit. Tanpa menu, WhatsApp, tema, filter, NIK/No KK, bonus RT, setor Kadus. */
require __DIR__ . '/config.php';
date_default_timezone_set('Asia/Jakarta');
$now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$bulan = (int)$now->format('n'); $tahun = (int)$now->format('Y');
$namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$namaHari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$tanggalTeks = $namaHari[(int)$now->format('w')] . ', ' . $now->format('j') . ' ' . $namaBulan[$bulan] . ' ' . $tahun;
$hijri = '';
function hijriTeks($d){$a=intdiv(14-(int)$d->format('n'),12);$y=(int)$d->format('Y')+4800-$a;$mm=(int)$d->format('n')+12*$a-3;$jd=(int)$d->format('j')+intdiv(153*$mm+2,5)+365*$y+intdiv($y,4)-intdiv($y,100)+intdiv($y,400)-32045;$l=$jd-1948440+10632;$n=intdiv($l-1,10631);$l=$l-10631*$n+354;$j=intdiv(10985-$l,5316)*intdiv(50*$l,17719)+intdiv($l,5670)*intdiv(43*$l,15238);$l=$l-(intdiv(30-$j,15)*intdiv(17719*$j,50)+intdiv($j,16)*intdiv(15238*$j,43))+29;$m=intdiv(24*$l,709);$day=$l-intdiv(709*$m,24);$y=30*$n+$j-30;$nama=['','Muharam','Safar','Rabiulawal','Rabiulakhir','Jumadilawal','Jumadilakhir','Rajab','Syaban','Ramadan','Syawal','Zulkaidah','Zulhijah'];return $day.' '.$nama[$m].' '.$y.' H';} $hijri=hijriTeks($now);
function q1($pdo,$sql,$def=0){ try{ $v=$pdo->query($sql)->fetchColumn(); return $v===false?$def:$v; }catch(Throwable $e){ return $def; } }
function qa($pdo,$sql){ try{ return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC); }catch(Throwable $e){ return []; } }
function rp($n){ return 'Rp ' . number_format((float)$n,0,',','.'); }
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$atur = qa($pdo,"SELECT * FROM pengaturan LIMIT 1")[0] ?? [];
$logo='logo-final.png';

$pemasukan = (float)q1($pdo,"SELECT COALESCE(SUM(nominal),0) FROM iuran_kas");
$pengeluaran = (float)q1($pdo,"SELECT COALESCE(SUM(nominal),0) FROM pengeluaran");
$saldo = $pemasukan - $pengeluaran;
$kkAktif = (int)q1($pdo,"SELECT COUNT(*) FROM kk WHERE status_warga='Aktif'");
$posDana = qa($pdo,"SELECT p.nama AS nama_pos,(SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE (pos_dana_id=p.id OR (pos_dana_id IS NULL AND p.id=(SELECT MIN(id) FROM pos_dana))))-(SELECT COALESCE(SUM(nominal),0) FROM pengeluaran WHERE (pos_dana_id=p.id OR (pos_dana_id IS NULL AND p.id=(SELECT MIN(id) FROM pos_dana)))) AS saldo FROM pos_dana p WHERE p.aktif=1 ORDER BY p.id");
$tren = array_fill(1,12,0);
foreach(qa($pdo,"SELECT bulan,SUM(nominal) s FROM iuran_kas WHERE tahun=$tahun GROUP BY bulan") as $r) $tren[(int)$r['bulan']]=(float)$r['s'];
$trenMax = max(1,max($tren));
$rtList=[];
foreach(['015','016','017'] as $rt){
  $kk=(int)q1($pdo,"SELECT COUNT(*) FROM kk WHERE status_warga='Aktif' AND rt='$rt'");
  $bayar=(int)q1($pdo,"SELECT COUNT(DISTINCT no_kk) FROM iuran_kas WHERE rt='$rt' AND bulan=$bulan AND tahun=$tahun");
  $jml=(float)q1($pdo,"SELECT COALESCE(SUM(nominal),0) FROM iuran_kas WHERE rt='$rt' AND bulan=$bulan AND tahun=$tahun");
  $rtList[]=['rt'=>$rt,'kk'=>$kk,'bayar'=>$bayar,'jml'=>$jml,'pct'=>$kk?round($bayar*100/$kk,1):0];
}
$totBayar=array_sum(array_column($rtList,'bayar')); $totPct=$kkAktif?round($totBayar*100/$kkAktif,1):0;
$wargaAktif="status_hidup='Hidup' AND status_aktif='Aktif'";
$jiwa=(int)q1($pdo,"SELECT COUNT(*) FROM anggota_kk WHERE $wargaAktif");
$laki=(int)q1($pdo,"SELECT COUNT(*) FROM anggota_kk WHERE $wargaAktif AND UPPER(jenis_kelamin)='L'");
$perempuan=(int)q1($pdo,"SELECT COUNT(*) FROM anggota_kk WHERE $wargaAktif AND UPPER(jenis_kelamin)='P'");
$balita=(int)q1($pdo,"SELECT COUNT(*) FROM anggota_kk WHERE $wargaAktif AND tgl_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE())<5");
$lansia=(int)q1($pdo,"SELECT COUNT(*) FROM anggota_kk WHERE $wargaAktif AND tgl_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE())>=60");
$foto=qa($pdo,"SELECT judul,foto_file AS file FROM slideshow_kegiatan WHERE tampil=1 ORDER BY urutan,id");
$qris=qa($pdo,"SELECT judul,file,deskripsi AS keterangan FROM qris_donasi WHERE tampil=1 ORDER BY id LIMIT 1")[0] ?? null;
$ronda=qa($pdo,"SELECT hari,jam_mulai,jam_selesai,rt,petugas,titik_kumpul FROM ronda_jadwal ORDER BY id LIMIT 7");
$posyandu=qa($pdo,"SELECT * FROM posyandu_jadwal ORDER BY id LIMIT 4");
$pengumuman=qa($pdo,"SELECT judul,isi FROM pengumuman WHERE aktif=1 ORDER BY id DESC LIMIT 3");
$bansos=(int)q1($pdo,"SELECT COUNT(*) FROM bansos");
$sponsor=qa($pdo,"SELECT nama FROM sponsor_salat ORDER BY id LIMIT 3");
$salat=[]; $kotaNama='KAB. CIAMIS';
$cfg=qa($pdo,"SELECT kota_id,kota_nama,koreksi FROM salat_config LIMIT 1")[0] ?? ['kota_id'=>1205,'kota_nama'=>'KAB. CIAMIS','koreksi'=>0];
$kotaNama=$cfg['kota_nama'] ?: $kotaNama; $koreksi=(int)($cfg['koreksi']??0);
$cache=__DIR__.'/uploads/cache/salat_'.(int)$cfg['kota_id'].'_'.$now->format('Ym').'.json';
$data=null; if(is_file($cache)) $data=json_decode(file_get_contents($cache),true);
if(empty($data['data']['jadwal'])){
  $url='https://api.myquran.com/v2/sholat/jadwal/'.(int)$cfg['kota_id'].'/'.$tahun.'/'.$bulan;
  $raw=@file_get_contents($url,false,stream_context_create(['http'=>['timeout'=>8]]));
  if($raw){ $data=json_decode($raw,true); if(!empty($data['data']['jadwal'])){ @mkdir(dirname($cache),0775,true); @file_put_contents($cache,$raw); } }
}
foreach(($data['data']['jadwal']??[]) as $j){ if(strpos($j['tanggal']??'',$now->format('d/m/Y'))!==false){ foreach(['imsak'=>'Imsak','subuh'=>'Subuh','terbit'=>'Terbit','dhuha'=>'Duha','dzuhur'=>'Zuhur','ashar'=>'Asar','maghrib'=>'Magrib','isya'=>'Isya'] as $k=>$label){ if(!empty($j[$k])) $salat[]=['nama'=>$label,'jam'=>date('H:i',strtotime($j[$k])+$koreksi*60)]; } break; } }
$ticker=[];
if(!empty($atur['running_text'])) $ticker[]=$atur['running_text'];
foreach($pengumuman as $p) $ticker[]='Pengumuman: '.$p['judul'].(!empty($p['isi'])?' - '.$p['isi']:'');
if($bansos>0) $ticker[]='Penerima bantuan sosial tercatat: '.$bansos.' orang.';
foreach($sponsor as $s) if(!empty($s['nama'])) $ticker[]='Didukung oleh '.$s['nama'].'.';
$ticker[]='Saldo kas '.rp($saldo).' - Pemasukan '.rp($pemasukan).' - Pengeluaran '.rp($pengeluaran).' - KK aktif '.$kkAktif.'.';
$ticker[]='Iuran '.$namaBulan[$bulan].' '.$tahun.': '.$totBayar.' dari '.$kkAktif.' KK ('.str_replace('.',',',(string)$totPct).'%). Terima kasih kepada warga yang telah membayar.';
$tickerTeks=implode('  •  ',$ticker);
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mode TV Kas Warga Mendem</title><link rel="icon" href="<?=esc($logo)?>">
<style>@font-face{font-family:'Amiri Quran';src:url(fonts/amiri-quran.woff2) format('woff2');font-display:swap}@font-face{font-family:'Scheherazade New';src:url(fonts/scheherazade-new.woff2) format('woff2');font-display:swap}
*{box-sizing:border-box;margin:0;padding:0}html,body{height:100%;overflow:hidden;background:#04101f}
body{font-family:Arial,Helvetica,sans-serif;color:#fff;display:flex;align-items:center;justify-content:center}
#stage{position:relative;width:min(100vw,177.78vh);height:min(100vh,56.25vw);container-type:size;overflow:hidden;background:radial-gradient(120% 120% at 20% 0%,#14532d 0%,#0b2a4a 45%,#04101f 100%);padding:2.2cqh 3.5cqw}
header{height:12.5cqh;display:flex;align-items:center;gap:2cqw;border-bottom:.35cqh solid #f5c542;padding-bottom:2cqh}
header img{height:11cqh;width:11cqh;object-fit:contain;background:#fff;border-radius:2cqh;padding:.6cqh}
.brand h1{font-size:4.6cqh;white-space:nowrap;letter-spacing:.1cqw}.brand p{font-size:2.1cqh;white-space:nowrap;color:#cfe3ff}
.clock{margin-left:auto;text-align:right}.clock .time{font-size:6cqh;white-space:nowrap;font-weight:800;line-height:1}.clock .date{font-size:2.2cqh;white-space:nowrap;color:#ffe9a8}
#fsBtn{font-size:2.8cqh;font-weight:700;padding:1.6cqh 1.6cqw;border:.3cqh solid #f5c542;border-radius:1.6cqh;background:#f5c542;color:#04101f;cursor:pointer;white-space:nowrap}
#slides{position:relative;height:72cqh}.slide{position:absolute;inset:0;padding:2.2cqh 0;opacity:0;visibility:hidden;transition:opacity .8s ease;overflow:hidden}
.slide.active{opacity:1;visibility:visible}.slide h2{font-size:6.4cqh;margin-bottom:2.5cqh}.slide h2 span{color:#f5c542}
.grid{display:grid;gap:2.2cqh}.kpi{grid-template-columns:repeat(4,1fr)}.card{background:rgba(255,255,255,.09);border:.25cqh solid rgba(255,255,255,.18);border-radius:2.2cqh;padding:2.6cqh}
.card .label{font-size:2.7cqh;color:#cfe3ff;text-transform:uppercase;letter-spacing:.08cqw}.card .value{font-size:5.6cqh;white-space:nowrap;font-weight:800;margin-top:1cqh}.card .sub{font-size:2.6cqh;color:#ffe9a8;margin-top:.8cqh}
.row{display:flex;gap:2.2cqh;margin-top:2.6cqh}.row .card{flex:1}.pos{display:flex;justify-content:space-between;font-size:3cqh;padding:.7cqh 0;border-bottom:.2cqh solid rgba(255,255,255,.15)}
.tren{display:flex;align-items:flex-end;gap:.7cqw;height:13cqh;margin-top:2cqh}.tren div{flex:1;height:100%;display:flex;flex-direction:column;justify-content:flex-end;text-align:center;font-size:2.2cqh;color:#cfe3ff}.tren i{display:block;background:#22c55e;border-radius:.8cqh .8cqh 0 0;min-height:.6cqh;margin-bottom:.8cqh}
.rt{grid-template-columns:repeat(3,1fr)}.rt .value{font-size:9cqh}.bar{height:3.2cqh;background:rgba(255,255,255,.15);border-radius:2cqh;overflow:hidden;margin:2cqh 0}.bar i{display:block;height:100%;background:linear-gradient(90deg,#22c55e,#f5c542)}
.names{display:grid;grid-template-columns:repeat(3,1fr);gap:2.2cqh}.names .card{font-size:4.2cqh;font-weight:700;text-align:center}.names small{display:block;font-size:2.7cqh;color:#ffe9a8;margin-top:1cqh}
.salat{grid-template-columns:repeat(4,1fr)}.salat .value{font-size:6cqh}.salat .card.next{border-color:#f5c542;background:rgba(245,197,66,.18)}
.countdown{font-size:5cqh;margin-top:2.6cqh}.countdown b{color:#f5c542}
.foto{position:relative;height:58cqh;border-radius:2.5cqh;overflow:hidden}.foto img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0;transition:opacity 1s}.foto img.on{opacity:1}
.foto figcaption{position:absolute;left:0;right:0;bottom:0;padding:3cqh;font-size:4.5cqh;font-weight:800;background:linear-gradient(transparent,rgba(0,0,0,.75))}
.qris{display:flex;gap:4cqw;align-items:center}.qris img{height:54cqh;width:54cqh;object-fit:contain;background:#fff;border-radius:2.5cqh;padding:2cqh}.qris p{font-size:4cqh;line-height:1.5}
.hadits{text-align:center;padding-top:4cqh}.arab{font-family:'Amiri Quran','Scheherazade New',serif;font-size:8.5cqh;line-height:2.1;direction:rtl;unicode-bidi:isolate}.arti{font-size:4.2cqh;line-height:1.6;margin-top:3cqh}.sumber{font-size:3cqh;color:#ffe9a8;margin-top:2.5cqh}
.ticker{height:6.5cqh;overflow:hidden;border-top:.35cqh solid #f5c542;display:flex;align-items:center;white-space:nowrap}
.ticker span{display:inline-block;padding-left:100%;font-size:3.6cqh;animation:jalan 45s linear infinite}@keyframes jalan{to{transform:translateX(-100%)}}
.credit{position:absolute;right:3.5cqw;bottom:7.4cqh;font-size:2.1cqh;font-style:italic;color:rgba(255,255,255,.65)}
:fullscreen #stage{width:100vw;height:100vh}:fullscreen body{background:#04101f}</style></head><body><main id="stage">
<header><img src="<?=esc($logo)?>" alt="Logo Mendem"><div class="brand"><h1>DUSUN MENDEM</h1><p>Desa Panaragan, Kecamatan Cikoneng, Kabupaten Ciamis</p></div>
<div class="clock"><div class="time" id="clock">--.--.--</div><div class="date"><?=esc($tanggalTeks)?><?php if($hijri): ?> • <?=esc($hijri)?><?php endif; ?></div></div>
<button id="fsBtn" type="button">⛶ Layar Penuh</button></header><section id="slides">
<article class="slide active"><h2>Ringkasan <span>Kas Warga</span></h2><div class="grid kpi">
<div class="card"><div class="label">Saldo Kas</div><div class="value"><?=rp($saldo)?></div><div class="sub">Kumulatif</div></div>
<div class="card"><div class="label">Pemasukan</div><div class="value"><?=rp($pemasukan)?></div><div class="sub">Kumulatif</div></div>
<div class="card"><div class="label">Pengeluaran</div><div class="value"><?=rp($pengeluaran)?></div><div class="sub">Kumulatif</div></div>
<div class="card"><div class="label">KK Aktif</div><div class="value"><?=$kkAktif?></div><div class="sub">RT 015, 016, 017</div></div></div>
<div class="row"><div class="card"><div class="label">Pos Dana</div><?php foreach($posDana as $p): ?><div class="pos"><span><?=esc($p['nama_pos'])?></span><b><?=rp($p['saldo'])?></b></div><?php endforeach; ?></div>
<div class="card"><div class="label">Tren Pemasukan <?=$tahun?></div><div class="tren"><?php foreach($tren as $m=>$v): ?><div><i style="height:<?=max(4,round($v*100/$trenMax))?>%"></i><?=substr($namaBulan[$m],0,3)?></div><?php endforeach; ?></div></div></div></article>
<article class="slide"><h2>Iuran per RT <span><?=esc($namaBulan[$bulan].' '.$tahun)?></span></h2><div class="grid rt">
<?php foreach($rtList as $r): ?><div class="card"><div class="label">RT <?=$r['rt']?> • <?=$r['kk']?> KK</div><div class="value"><?=str_replace('.',',',(string)$r['pct'])?>%</div><div class="bar"><i style="width:<?=$r['pct']?>%"></i></div><div class="sub"><?=$r['bayar']?> dari <?=$r['kk']?> KK • <?=rp($r['jml'])?><?php if($r['pct']>=100): ?> • 🏆 Tuntas, terima kasih!<?php endif; ?></div></div><?php endforeach; ?>
</div><p class="countdown">Total Dusun: <b><?=str_replace('.',',',(string)$totPct)?>%</b> • <?=$totBayar?> dari <?=$kkAktif?> KK sudah membayar. Apresiasi untuk RT yang tuntas 100%; mari saling mengingatkan dengan ramah.</p></article>
<article class="slide"><h2>Ranking Iuran <span>per RT</span></h2><?php $ranking=$rtList;usort($ranking,function($a,$b){return $b['pct']<=>$a['pct'];}); ?><div class="grid rt"><?php foreach($ranking as $i=>$r): ?><div class="card"><div class="label">Peringkat <?=$i+1?> • RT <?=$r['rt']?></div><div class="value"><?=str_replace('.',',',(string)$r['pct'])?>%</div><div class="bar"><i style="width:<?=$r['pct']?>%"></i></div><div class="sub"><?=$r['bayar']?> dari <?=$r['kk']?> KK<?php if($r['pct']>=100): ?> • Tuntas, terima kasih!<?php endif; ?></div></div><?php endforeach; ?></div><p class="countdown">Terima kasih kepada seluruh warga. Ranking ini per RT, tanpa menampilkan nama pembayar.</p></article>
<article class="slide"><h2>Jadwal Salat <span><?=esc($kotaNama)?></span></h2>
<?php if($salat): ?><div class="grid salat"><?php foreach($salat as $s): ?><div class="card" data-prayer="<?=esc($s['nama'])?>"><div class="label"><?=esc($s['nama'])?></div><div class="value"><?=esc($s['jam'])?></div><div class="sub">WIB</div></div><?php endforeach; ?></div><p class="countdown" id="nextPrayer">Memuat hitung mundur…</p>
<?php else: ?><p class="countdown">Jadwal salat belum tersedia dari sumber data. Silakan cek kembali nanti.</p><?php endif; ?></article>
<?php if($foto): ?><article class="slide"><h2>Foto <span>Kegiatan</span></h2><figure class="foto">
<?php foreach($foto as $i=>$f): $src=strpos($f['file'],'/')===false?'uploads/slideshow/'.$f['file']:$f['file']; ?><img class="<?=$i===0?'on':''?>" src="<?=esc($src)?>" alt="<?=esc($f['judul'])?>" data-title="<?=esc($f['judul'])?>"><?php endforeach; ?><figcaption id="fotoTitle"><?=esc($foto[0]['judul'])?></figcaption></figure></article><?php endif; ?>
<article class="slide"><h2>Statistik <span>Warga</span></h2><div class="grid kpi">
<div class="card"><div class="label">KK Aktif</div><div class="value"><?=$kkAktif?></div><div class="sub">3 RT</div></div><div class="card"><div class="label">Total Jiwa</div><div class="value"><?=$jiwa?></div><div class="sub"><?=$laki?> laki-laki • <?=$perempuan?> perempuan</div></div>
<div class="card"><div class="label">Balita</div><div class="value"><?=$balita?></div><div class="sub">Usia di bawah 5 tahun</div></div><div class="card"><div class="label">Lansia</div><div class="value"><?=$lansia?></div><div class="sub">Usia 60 tahun ke atas</div></div></div>
<p class="countdown">Partisipasi iuran <?=esc($namaBulan[$bulan].' '.$tahun)?>: <b><?=str_replace('.',',',(string)$totPct)?>%</b> • <?=$totBayar?> dari <?=$kkAktif?> KK. Data agregat, tanpa nama/NIK perorangan.</p></article>
<?php if($posyandu): ?><article class="slide"><h2>Jadwal <span>Posyandu</span></h2><div class="grid kpi"><?php foreach($posyandu as $p): ?><div class="card"><div class="label"><?=esc($p['judul']??$p['nama']??'Posyandu')?></div><div class="value" style="font-size:4.5cqh"><?=esc($p['tanggal']??$p['hari']??'')?></div><div class="sub"><?=esc(trim(($p['jam']??'').' '.($p['lokasi']??'')))?></div></div><?php endforeach; ?></div></article><?php endif; ?>
<?php if($ronda): ?><article class="slide"><h2>Jadwal <span>Ronda</span></h2><div class="grid salat"><?php foreach($ronda as $r): ?><div class="card"><div class="label"><?=esc($r['hari'])?> • RT <?=esc($r['rt'])?></div><div class="value" style="font-size:4.5cqh"><?=esc(substr($r['jam_mulai'],0,5))?>–<?=esc(substr($r['jam_selesai'],0,5))?></div><div class="sub"><?=esc($r['petugas'])?><?php if($r['titik_kumpul']): ?> • <?=esc($r['titik_kumpul'])?><?php endif; ?></div></div><?php endforeach; ?></div></article><?php endif; ?>
<?php if($qris): $qsrc=strpos($qris['file'],'/')===false?'uploads/'.$qris['file']:$qris['file']; ?><article class="slide"><h2>QRIS <span>Donasi</span></h2><div class="qris"><img src="<?=esc($qsrc)?>" alt="QRIS Donasi Dusun Mendem"><p><?=esc($qris['judul'])?><br><?=esc($qris['keterangan']?:'Scan QRIS untuk sedekah/donasi sukarela. Jazakumullah khairan.')?></p></div></article><?php endif; ?>
<article class="slide"><div class="hadits"><h2>Hadits <span>Pilihan</span></h2>
<p class="arab">إِنَّمَا الْأَعْمَالُ بِالنِّيَّاتِ، وَإِنَّمَا لِكُلِّ امْرِئٍ مَا نَوَىٰ</p>
<p class="arti">“Sesungguhnya setiap amal tergantung pada niatnya, dan sesungguhnya setiap orang hanya mendapatkan apa yang ia niatkan.”</p>
<p class="sumber">HR. Bukhari dan Muslim</p></div></article></section>
<div class="credit">Created by Cyber 004</div><footer class="ticker"><span id="tickerText"><?=esc($tickerTeks)?></span></footer></main>
<script>var prayers=<?=json_encode($salat)?>;
function jakartaNow(){return new Date(new Date().toLocaleString('en-US',{timeZone:'Asia/Jakarta'}));}
function pad(n){return String(n).padStart(2,'0');}
function tick(){var n=jakartaNow();document.getElementById('clock').textContent=pad(n.getHours())+'.'+pad(n.getMinutes())+'.'+pad(n.getSeconds())+' WIB';
var el=document.getElementById('nextPrayer');if(el&&prayers.length){var best=null;prayers.forEach(function(p){var a=p.jam.split(':');var t=new Date(n);t.setHours(+a[0],+a[1],0,0);if(t>n&&(!best||t<best.t))best={p:p,t:t};});
document.querySelectorAll('[data-prayer]').forEach(function(c){c.classList.toggle('next',!!best&&c.dataset.prayer===best.p.nama);});
if(best){var d=Math.floor((best.t-n)/1000);el.innerHTML='Berikutnya <b>'+best.p.nama+' '+best.p.jam+' WIB</b> • '+pad(Math.floor(d/3600))+':'+pad(Math.floor(d%3600/60))+':'+pad(d%60);}else{el.textContent='Semua waktu salat hari ini telah lewat.';}}}
tick();setInterval(tick,1000);
var cur=0;function slides(){return document.querySelectorAll('.slide');}
function show(i){var s=slides();if(!s.length)return;cur=((i%s.length)+s.length)%s.length;s.forEach(function(x,j){x.classList.toggle('active',j===cur);});}
setInterval(function(){show(cur+1);},12000);
var fotoCur=0;setInterval(function(){var imgs=document.querySelectorAll('.foto img');if(imgs.length<2)return;imgs[fotoCur].classList.remove('on');fotoCur=(fotoCur+1)%imgs.length;imgs[fotoCur].classList.add('on');var t=document.getElementById('fotoTitle');if(t)t.textContent=imgs[fotoCur].dataset.title||'';},4000);
var fsBtn=document.getElementById('fsBtn');
function fsLabel(){fsBtn.textContent=document.fullscreenElement?'⛶ Keluar Layar Penuh':'⛶ Layar Penuh';}
fsBtn.addEventListener('click',function(){if(document.fullscreenElement){document.exitFullscreen().catch(function(){});}else{var pr=document.documentElement.requestFullscreen();if(pr&&pr.catch)pr.catch(function(){fsBtn.textContent='Fullscreen ditolak browser - tekan F11';setTimeout(fsLabel,3000);});}});
document.addEventListener('fullscreenchange',fsLabel);fsLabel();
setInterval(function(){fetch(location.href,{cache:'no-store'}).then(function(r){return r.text();}).then(function(html){
var doc=new DOMParser().parseFromString(html,'text/html');var ns=doc.getElementById('slides');var nt=doc.getElementById('tickerText');
if(ns){document.getElementById('slides').innerHTML=ns.innerHTML;show(cur);fotoCur=0;}
if(nt)document.getElementById('tickerText').textContent=nt.textContent;
var m=html.match(/var prayers=(\[.*?\]);/);if(m){try{prayers=JSON.parse(m[1]);}catch(e){}}tick();
}).catch(function(){});},300000);
</script></body></html>
