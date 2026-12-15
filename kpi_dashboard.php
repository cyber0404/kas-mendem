<?php
// KPI Dashboard Kadus - Mendem
$kpiQ=function($sql)use($pdo){
try{return (int)$pdo->query($sql)->fetchColumn();}
catch(Throwable $e){return 0;}};
$kpi=[
[' Total KK',$kpiQ('SELECT COUNT(*) FROM kk'),'kk.php'],
[' Total Jiwa',$kpiQ("SELECT COUNT(*) FROM anggota_kk WHERE COALESCE(status_hidup,'Hidup')='Hidup'"),'anggota.php'],
[' Saldo Kas',rp(($masuk??0)-($keluar??0)),'laporan_desa.php'],
[' Pemasukan',rp($masuk??0),'pemasukan.php'],
[' Pengeluaran',rp($keluar??0),'pengeluaran.php'],
[' Verifikasi Menunggu',(int)($tugas??0),'verifikasi.php'],
[' Penerima Bansos',$kpiQ('SELECT COUNT(*) FROM bansos'),'bansos.php'],
[' Pengumuman Aktif',$kpiQ('SELECT COUNT(*) FROM pengumuman WHERE aktif=1'),'fitur.php'],
[' Galeri Tampil',$kpiQ('SELECT COUNT(*) FROM slideshow_kegiatan WHERE tampil=1'),'media.php'],
[' Sponsor Salat',$kpiQ('SELECT COUNT(*) FROM sponsor_salat WHERE tampil=1'),'salat.php'],
[' QRIS Tampil',$kpiQ('SELECT COUNT(*) FROM qris_donasi WHERE tampil=1'),'qris.php'],
];
echo '<style>.kpi-card,.kpi-card span{color:#eaf4ff!important}.kpi-card strong{color:#f4c542!important;font-size:22px}</style>';
echo '<button id="dash-menu" style="position:fixed;top:10px;left:10px;z-index:9999;background:#f4c542;color:#081827;font-weight:800;padding:10px 14px;border-radius:10px">☰ MENU</button><nav id="dash-nav" style="display:none;position:fixed;top:58px;left:10px;right:10px;z-index:9998;background:#0b2239;border:1px solid #f4c542;border-radius:12px;padding:12px;columns:2">';
foreach([['Dashboard','admin.php'],['Dashboard RT','rt.php'],['Verifikasi','verifikasi.php'],['Pemasukan','pemasukan.php'],['Pengeluaran','pengeluaran.php'],['Laporan','laporan_desa.php'],['Input KK','kk.php'],['Data Penduduk','anggota.php'],['Bansos','bansos.php'],['Kartu Iuran','kartu.php'],['WhatsApp','whatsapp.php'],['QRIS','qris.php'],['Salat','salat.php'],['Media','media.php'],['Fitur Lengkap','fitur.php'],['Akun','akun.php'],['Profil','profil.php'],['Pengaturan','pengaturan.php'],['Backup','backup.php'],['Keamanan','keamanan.php'],['Sistem','sistem.php'],['Pusat Layanan','pusat.php'],['Portal','index.php'],['TV','tv.php'],['Logout','logout.php']] as $m){echo '<a style="display:block;color:#eaf4ff;padding:8px" href="'.$m[1].'">'.$m[0].'</a>';}
echo '</nav><script>document.getElementById("dash-menu").onclick=function(){var n=document.getElementById("dash-nav");n.style.display=n.style.display==="none"?"block":"none";this.setAttribute("aria-expanded",n.style.display!=="none");};</script>';
echo '<style>button#dash-menu{display:none!important;background:#f4c542!important;color:#081827!important}nav#dash-nav.open{display:block!important;visibility:visible!important;opacity:1!important}nav#dash-nav a{color:#eaf4ff!important}section.card div.kpi-grid a.kpi-card,section.card div.kpi-grid a.kpi-card span{color:#eaf4ff!important}section.card div.kpi-grid a.kpi-card strong{color:#f4c542!important}</style><script>document.getElementById("dash-menu").onclick=function(){var n=document.getElementById("dash-nav");n.classList.toggle("open");this.setAttribute("aria-expanded",n.classList.contains("open"));};</script>';
echo '<section class="card dashboard-only">';
echo '<h2> KPI Dashboard Mendem</h2>';
echo '<div class="kpi-grid">';
foreach($kpi as $k){
echo '<a class="kpi-card" href="'.$k[2].'">';
echo '<span>'.$k[0].'</span>';
echo '<strong>'.$k[1].'</strong></a>';}
echo '</div></section>';
