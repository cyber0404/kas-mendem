<?php if(empty($pdo)){require_once __DIR__.'/config.php';$pdo=$GLOBALS['pdo']??$pdo??null;}
try{$pdo=$GLOBALS['pdo']??$pdo;
$rowsB=$pdo->query('SELECT nama_penerima,jenis_bantuan,rt,rw,tahun_anggaran,keterangan_manfaat,sumber_dana FROM bansos ORDER BY tahun_anggaran DESC,jenis_bantuan,nama_penerima')->fetchAll(PDO::FETCH_ASSOC);
echo '<section class="card"><h2>🎁 Penerima Bantuan Sosial</h2><p>Transparansi penerima bansos Dusun Mendem. NIK/No.KK dan nomor WA tidak ditampilkan publik.</p>';
if(!$rowsB)echo '<p>Belum ada data penerima bansos.</p>';
foreach($rowsB as $rb){echo '<div style="border-bottom:1px solid #eee;padding:10px"><strong>'.htmlspecialchars((string)$rb['nama_penerima']).'</strong> — '.htmlspecialchars((string)$rb['jenis_bantuan']).' · RT '.htmlspecialchars((string)($rb['rt']??'-')).'/RW '.htmlspecialchars((string)($rb['rw']??'-')).' · Tahun '.htmlspecialchars((string)$rb['tahun_anggaran']).(!empty($rb['keterangan_manfaat'])?' · Manfaat: '.htmlspecialchars((string)$rb['keterangan_manfaat']):'').(!empty($rb['sumber_dana'])?' · Sumber: '.htmlspecialchars((string)$rb['sumber_dana']):'').'</div>';}
echo '</section>';
}catch(Throwable $e){}
