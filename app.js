
(function(){const d=document;if(!d.body)return;const p=location.pathname;
const t=d.createElement('div');t.className='cyber-toast';t.setAttribute('role','status');d.body.appendChild(t);window.cyberToast=m=>{t.textContent=m;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),3500)};
document.body.classList.toggle('lansia',localStorage.cyberLansia==='1');if(localStorage.cyberTheme==='dark')d.body.classList.add('dark');document.getElementById('cyberBurger')?.addEventListener('click',()=>document.querySelector('.cyber-nav')?.classList.toggle('open'));document.querySelectorAll('.cyber-nav a').forEach(a=>{if(a.getAttribute('href')===p.split('/').pop())a.classList.add('active')});const th=d.getElementById('cyberTheme');if(th)th.onclick=()=>{d.body.classList.toggle('dark');document.body.classList.toggle('lansia',localStorage.cyberLansia==='1');localStorage.cyberTheme=d.body.classList.contains('dark')?'dark':'light'};
d.querySelectorAll('table').forEach(tb=>{if(tb.rows.length>6){const s=d.createElement('input');s.className='cyber-search';s.placeholder='🔎 Cari dalam tabel…';s.setAttribute('aria-label','Cari dalam tabel');tb.parentNode.insertBefore(s,tb);s.oninput=()=>{const q=s.value.toLowerCase();[...tb.rows].slice(1).forEach(r=>r.style.setProperty("display",r.textContent.toLowerCase().includes(q)?'':'none'),'important')}}});
d.querySelectorAll('form').forEach(f=>f.addEventListener('submit',e=>{const b=f.querySelector('button,input[type=submit]');if(b&&/hapus|batal|putuskan|restore/i.test(b.textContent||b.value||'')){if(!confirm('Yakin melanjutkan tindakan ini?'))e.preventDefault()}}));
if('serviceWorker' in navigator)navigator.serviceWorker.register('sw.js?v=20261216menu53').then(r=>r.update()).catch(()=>{});
})();

// chart3d elegant depth
(function(){function enhance(){if(!window.Chart)return;const plugin={id:'chart3d',beforeDatasetsDraw(c){const x=c.ctx;x.save();x.shadowColor='rgba(6,40,32,.35)';x.shadowBlur=18;x.shadowOffsetY=10},afterDatasetsDraw(c){const x=c.ctx;x.restore();c.data.datasets.forEach((ds,di)=>{const meta=c.getDatasetMeta(di);meta.data.forEach((el,i)=>{x.save();if(c.config.type==='bar'&&el.height>4){x.fillStyle='rgba(255,255,255,.45)';x.beginPath();x.moveTo(el.x-el.width/2,el.y);x.lineTo(el.x-el.width/2+10,el.y-10);x.lineTo(el.x+el.width/2+10,el.y-10);x.lineTo(el.x+el.width/2,el.y);x.closePath();x.fill();x.fillStyle='rgba(0,0,0,.18)';x.beginPath();x.moveTo(el.x+el.width/2,el.y);x.lineTo(el.x+el.width/2+10,el.y-10);x.lineTo(el.x+el.width/2+10,el.y+el.height-10);x.lineTo(el.x+el.width/2,el.y+el.height);x.closePath();x.fill()}if(c.config.type==='line'){x.fillStyle='#facc15';x.strokeStyle='#064e3b';x.lineWidth=3;x.beginPath();x.arc(el.x,el.y,6,0,7);x.fill();x.stroke()}x.restore()})});if(c.config.type==='doughnut'){const total=c.data.datasets[0].data.reduce((a,b)=>a+ +b,0);x.save();x.textAlign='center';x.fillStyle=document.body.classList.contains('dark')?'#fff':'#102033';x.font='900 20px Inter,Arial';x.fillText(total?'Rp'+total.toLocaleString('id-ID'):'Belum Ada',c.chartArea.left+c.chartArea.width/2,c.chartArea.top+c.chartArea.height/2-4);x.font='700 15px Inter,Arial';x.fillText(total?'Pengeluaran':'Pengeluaran • Rp0',c.chartArea.left+c.chartArea.width/2,c.chartArea.top+c.chartArea.height/2+22);x.restore()}}};Chart.register(plugin);Object.values(Chart.instances||{}).forEach(c=>{if(c.config.type==='doughnut'){const d=c.data.datasets[0].data;if(!d.length||d.every(v=>!+v)){c.data.labels=['Belum Ada Pengeluaran'];c.data.datasets[0].data=[1];c.data.datasets[0].backgroundColor=['#2a4a6b']}}c.options.animation={duration:900,easing:'easeOutQuart'};c.update()})}window.addEventListener('load',()=>setInterval(enhance,1200))})();
// Mega Menu berkelompok
// Shell Mendem: sidebar, topbar, kembali, bottom nav

// normalisasi RT
document.addEventListener('DOMContentLoaded',()=>{document.querySelectorAll('td,span,div').forEach(e=>{if(e.children.length===0)e.textContent=e.textContent.replace(/RT (15|16|17)\b/g,'RT 0$1').replace(/RW 5\b/g,'RW 005')})});
document.addEventListener('DOMContentLoaded',function(){document.querySelectorAll('table').forEach(function(t){var h=[].map.call(t.querySelectorAll('thead th'),function(x){return x.textContent.trim()});t.querySelectorAll('tbody tr').forEach(function(r){[].forEach.call(r.children,function(c,i){if(h[i])c.setAttribute('data-label',h[i])})})})});
(function(){function labels(){var fb=[['RT','Total KK','Sudah Bayar','Total Pungutan','Di RT','Di RW','Di Kadus'],['RT','No. KK','Nama Kepala KK','Kategori','Nominal','Status'],['Tanggal','Uraian','Kategori','Nominal','Bukti'],['RT','Nama Penerima','Identitas Bantuan','Jenis Bantuan','Nominal','Keterangan','Tahun']];document.querySelectorAll('table').forEach(function(t,ti){var h=[].map.call(t.querySelectorAll('thead th'),function(x){return x.textContent.trim()}).filter(Boolean);if(h.length<2)h=fb[ti]||h;t.querySelectorAll('tbody tr').forEach(function(r){[].forEach.call(r.children,function(c,i){if(h[i]&&!c.hasAttribute('colspan'))c.setAttribute('data-label',h[i])})})})}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',labels);else labels();setTimeout(labels,600)})();

;(function(){function fix(){document.querySelectorAll('a[href$="kk.php"]').forEach(a=>{if(a.textContent.includes('KK')&&!a.textContent.includes('Input'))a.textContent=a.textContent.replace(/KK\s*$/,'Input KK');});document.querySelectorAll('a[href$="anggota.php"]').forEach(a=>{if(a.textContent.includes('Penduduk')&&!a.textContent.includes('Data'))a.textContent=a.textContent.replace(/Penduduk\s*$/,'Data Penduduk');});var s=document.createElement('style');s.textContent='main table tr td,main table tbody tr:nth-child(even) td{background:#0b2239!important;color:#eaf4ff!important}main table tr:nth-child(even) td{background:#102f4d!important}';document.head.appendChild(s);}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fix);else fix();setTimeout(fix,800);})();

/*MENDEM-FIX-20261215 label tables, dedupe search, badge safe*/
document.addEventListener('DOMContentLoaded',function(){
 document.querySelectorAll('table').forEach(function(t){
  var heads=[].map.call(t.querySelectorAll('thead th'),function(x){return x.textContent.trim()});
  if(!heads.length){var fr=t.querySelector('tr');if(fr)heads=[].map.call(fr.querySelectorAll('th'),function(x){return x.textContent.trim()})}
  t.querySelectorAll('tbody tr,tfoot tr').forEach(function(r){[].forEach.call(r.children,function(c,i){if(c.tagName==='TD'&&heads[i])c.setAttribute('data-label',heads[i])})});
 });
 var searches=document.querySelectorAll('.table-search');
 var own=document.querySelector('input[placeholder*="Cari dalam tabel"],input#q,input[name="q"]');
 if(own&&searches.length)searches.forEach(function(x){x.remove()});
 document.querySelectorAll('body *').forEach(function(el){var st=getComputedStyle(el);if(st.position==='fixed'&&/online/i.test(el.textContent||'')&&(el.textContent||'').length<80){el.style.maxWidth='calc(100vw - 24px)';el.style.right='12px';el.style.bottom='12px';el.style.zIndex='999'}});
});
/*MENDEM-FIX6 menu closed on phone*/document.addEventListener('DOMContentLoaded',function(){var s=document.getElementById('shell-sidebar');if(s)s.classList.remove('buka')});

/*MENDEM-SLIDE-20261215 slideshow + pusat tools*/
function mendemSlideInit(){
 Promise.race([fetch('gallery_settings.json',{cache:'no-store'}).then(function(r){return r.json()}).catch(function(){return{durasi:4,jumlah:12}}),new Promise(function(res){setTimeout(function(){res({durasi:4,jumlah:12})},1200)})]).then(function(cfg){initSlides(cfg)});
 function initSlides(cfg){
  var dur=Math.max(2,Math.min(30,parseInt(cfg.durasi)||4))*1000;
  var limit=Math.max(1,Math.min(50,parseInt(cfg.jumlah)||12));
  var containers=[];
  document.querySelectorAll('.gal,.carousel-inner').forEach(function(c){containers.push(c)});
  containers.forEach(function(box){
   if(box.dataset.msDone)return;
   var items=[];
   box.querySelectorAll('img').forEach(function(img){
    var fig=img.closest('figure,.carousel-item');
    var cap='';
    if(fig){var fc=fig.querySelector('figcaption,h5,.carousel-caption');if(fc)cap=fc.textContent.trim()}
    if(!cap)cap=img.alt||'Kegiatan warga Mendem';
    items.push({src:img.getAttribute('src'),cap:cap});
   });
   items=items.filter(function(x){return x.src}).slice(0,limit);
   if(items.length<1)return;
   box.dataset.msDone='1';
   var reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
   box.className='mendem-slide';box.setAttribute('role','region');box.setAttribute('aria-label','Galeri foto kegiatan');
   box.innerHTML='<div class="ms-stage"></div><button type="button" class="ms-btn ms-prev" aria-label="Foto sebelumnya">&#8249;</button><button type="button" class="ms-btn ms-next" aria-label="Foto berikutnya">&#8250;</button><div class="ms-count" aria-live="polite"></div><div class="ms-dots" aria-label="Pilih foto"></div><div class="ms-thumbs" aria-label="Thumbnail foto"></div>';
   var stage=box.querySelector('.ms-stage'),dots=box.querySelector('.ms-dots'),thumbs=box.querySelector('.ms-thumbs'),count=box.querySelector('.ms-count');
   items.forEach(function(it,i){
    var img=document.createElement('img');img.src=it.src;img.alt=it.cap;img.loading=i?'lazy':'eager';stage.appendChild(img);
    var cap=document.createElement('div');cap.className='ms-cap';cap.innerHTML='<b></b>';cap.querySelector('b').textContent=it.cap;cap.style.display='none';stage.appendChild(cap);
    var d=document.createElement('button');d.type='button';d.className='ms-dot';d.setAttribute('aria-label','Foto '+(i+1));d.onclick=function(){go(i);restart()};dots.appendChild(d);
    var t=document.createElement('button');t.type='button';t.setAttribute('aria-label','Lihat foto '+(i+1)+': '+it.cap);t.innerHTML='<img loading="lazy" alt="">';t.querySelector('img').src=it.src;t.onclick=function(){go(i);restart()};thumbs.appendChild(t);
   });
   var idx=0,timer=null;
   function go(i){idx=(i+items.length)%items.length;
    stage.querySelectorAll('img').forEach(function(x,j){x.classList.toggle('aktif',j===idx)});
    stage.querySelectorAll('.ms-cap').forEach(function(x,j){x.style.display=j===idx?'block':'none'});
    dots.querySelectorAll('.ms-dot').forEach(function(x,j){x.classList.toggle('aktif',j===idx)});
    thumbs.querySelectorAll('button').forEach(function(x,j){x.classList.toggle('aktif',j===idx);});
    count.textContent=(idx+1)+' / '+items.length;
   }
   function restart(){if(timer)clearInterval(timer);if(!reduced&&items.length>1)timer=setInterval(function(){if(document.hidden)return;var r=box.getBoundingClientRect();if(r.bottom<0||r.top>innerHeight)return;go(idx+1)},dur)}
   box.querySelector('.ms-prev').onclick=function(){go(idx-1);restart()};
   box.querySelector('.ms-next').onclick=function(){go(idx+1);restart()};
   stage.addEventListener('click',function(){go(idx+1);restart()});
   var sx=null;stage.addEventListener('touchstart',function(e){sx=e.touches[0].clientX},{passive:true});
   stage.addEventListener('touchend',function(e){if(sx===null)return;var dx=e.changedTouches[0].clientX-sx;if(Math.abs(dx)>40){go(idx+(dx<0?1:-1));restart()}sx=null},{passive:true});
   box.addEventListener('mouseenter',function(){if(timer)clearInterval(timer)});
   box.addEventListener('mouseleave',restart);
   box.addEventListener('focusin',function(){if(timer)clearInterval(timer)});
   box.addEventListener('focusout',restart);
   go(0);restart();
  });
 }
 // Pusat: pintasan + filter kartu (fitur nyata, tanpa dummy)
 if(/pusat\.php/.test(location.pathname)){
  var mains=document.querySelectorAll('main');var main=mains[mains.length-1];if(main&&!document.querySelector('.pusat-tools')){
   var tools=document.createElement('div');tools.className='pusat-tools';
   tools.innerHTML='<nav class="pusat-shortcuts" aria-label="Pintasan layanan"><a href="transparansi.php">Transparansi Kas</a><a href="salat.php">Jadwal Salat</a><a href="qris.php">QRIS Donasi</a><a href="info_dusun.php">Info Dusun</a><a href="tv.php">Mode TV</a><a href="index.php">Beranda</a></nav><div class="pusat-filter"><label for="pusat-cari"><b>Cari layanan</b></label><input id="pusat-cari" type="search" placeholder="Contoh: galeri, donasi, status, kontak" aria-label="Cari layanan di halaman ini"><span id="pusat-hasil" aria-live="polite"></span></div>';
   var firstCard=main.querySelector('.card');
   if(firstCard)main.insertBefore(tools,firstCard);else main.prepend(tools);
   var input=tools.querySelector('#pusat-cari'),hasil=tools.querySelector('#pusat-hasil');
   input.addEventListener('input',function(){
    var q=input.value.trim().toLowerCase(),n=0;
    main.querySelectorAll(':scope > .card, :scope > section.card').forEach(function(c){var show=!q||c.textContent.toLowerCase().indexOf(q)>=0;c.style.display=show?'':'none';if(show)n++});
    hasil.textContent=q?n+' bagian ditemukan':'Menampilkan semua bagian';
   });hasil.textContent='Menampilkan semua bagian';
  }
 }
}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mendemSlideInit);else mendemSlideInit();
/*MENDEM-PUSAT-TOOLS-FALLBACK*/setTimeout(function(){if(!/pusat\.php/.test(location.pathname)||document.querySelector('.pusat-tools'))return;var h=document.querySelector('h1');if(!h)return;var tools=document.createElement('div');tools.className='pusat-tools';tools.innerHTML='<nav class="pusat-shortcuts" aria-label="Pintasan layanan"><a href="transparansi.php">Transparansi Kas</a><a href="salat.php">Jadwal Salat</a><a href="qris.php">QRIS Donasi</a><a href="info_dusun.php">Info Dusun</a><a href="tv.php">Mode TV</a><a href="index.php">Beranda</a></nav><div class="pusat-filter"><label for="pusat-cari"><b>Cari layanan</b></label><input id="pusat-cari" type="search" placeholder="Contoh: galeri, donasi, status, kontak" aria-label="Cari layanan di halaman ini"><span id="pusat-hasil" aria-live="polite">Menampilkan semua bagian</span></div>';h.after(tools);var input=tools.querySelector('#pusat-cari'),hasil=tools.querySelector('#pusat-hasil');input.addEventListener('input',function(){var q=input.value.trim().toLowerCase(),n=0;document.querySelectorAll('main .card,main section').forEach(function(c){var show=!q||c.textContent.toLowerCase().indexOf(q)>=0;c.style.display=show?'':'none';if(show)n++});hasil.textContent=q?n+' bagian ditemukan':'Menampilkan semua bagian'});},600);
/*MENDEM-REMAIN-20261215 date default, fitur search, admin search, lansia/hemat, pwa, dashboard tools, duplicate warn*/
(function(){
 function ready(fn){if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fn);else fn()}
 ready(function(){
  var today=new Date().toISOString().slice(0,10);
  document.querySelectorAll('input[type=date]').forEach(function(i){if(!i.value)i.value=today});
  // Info/Beranda/TV gallery containers
  document.querySelectorAll('figure').forEach(function(f){var p=f.parentElement;if(p&&p.querySelectorAll('figure').length>1&&p.querySelector('img[src*=slideshow]'))p.classList.add('gal')});
  if(window.mendemSlideInit)mendemSlideInit();
  // Mode lansia/hemat data
  var btn=document.createElement('button');btn.id='mode-lansia-btn';btn.type='button';btn.textContent='Mode Lansia/Hemat';btn.setAttribute('aria-label','Aktifkan mode lansia dan hemat data');
  function applyMode(on){document.body.classList.toggle('mode-lansia',on);document.body.classList.toggle('mode-hemat',on);btn.textContent=on?'Mode Normal':'Mode Lansia/Hemat';try{localStorage.setItem('mendem-lansia',on?'1':'0')}catch(e){}}
  btn.onclick=function(){applyMode(!document.body.classList.contains('mode-lansia'))};document.body.appendChild(btn);
  try{if(localStorage.getItem('mendem-lansia')==='1')applyMode(true)}catch(e){}
  // PWA install (only when browser offers it, no dummy)
  var deferred=null;window.addEventListener('beforeinstallprompt',function(e){e.preventDefault();deferred=e;var b=document.createElement('button');b.type='button';b.textContent='Pasang Aplikasi';b.className='btn';b.style.cssText='position:fixed;left:12px;bottom:72px;z-index:1002;border-radius:999px;padding:10px 16px;background:#0f766e;color:#fff;border:0;font-weight:700';b.onclick=function(){if(deferred){deferred.prompt();deferred=null;b.remove()}};document.body.appendChild(b)});
  // Admin global search datalist + navigate
  var features={'dashboard':'admin.php','rt':'rt.php','verifikasi':'verifikasi.php','pemasukan':'pemasukan.php','pengeluaran':'pengeluaran.php','laporan':'laporan_desa.php','musdus':'cetak_musdus.php','statistik':'statistik_rt.php','koreksi':'koreksi.php','kk':'kk.php','anggota':'anggota.php','bansos':'bansos.php','rekomendasi':'rekomendasi.php','kartu':'kartu.php','whatsapp':'whatsapp.php','qris':'qris.php','salat':'salat.php','media':'media.php','galeri':'media.php','fitur':'fitur.php','akun':'akun.php','profil':'profil.php','pengaturan':'pengaturan.php','backup':'backup.php','keamanan':'keamanan.php','sistem':'sistem.php','pusat':'pusat.php','info':'info_dusun.php','tv':'tv.php'};
  document.querySelectorAll('#shell-topbar input[type=search]').forEach(function(inp){inp.setAttribute('list','mendem-admin-features');var dl=document.createElement('datalist');dl.id='mendem-admin-features';Object.keys(features).forEach(function(k){var o=document.createElement('option');o.value=k;dl.appendChild(o)});document.body.appendChild(dl);inp.addEventListener('keydown',function(e){if(e.key==='Enter'){var q=inp.value.trim().toLowerCase();for(var k in features){if(q.indexOf(k)>=0){location.href=features[k];break}}}})});
  // Fitur compact + search filter
  if(/fitur\.php/.test(location.pathname)){
   var h=document.querySelector('h1');
   if(h&&!document.querySelector('.fitur-filter')){var d=document.createElement('div');d.className='pusat-filter fitur-filter';d.innerHTML='<label for="fitur-cari"><b>Cari fitur/modul</b></label><input id="fitur-cari" type="search" placeholder="Contoh: inventaris, arsip, usulan, audit" aria-label="Cari fitur"><span id="fitur-hasil" aria-live="polite">Menampilkan semua modul</span>';h.after(d);var inp=d.querySelector('#fitur-cari'),out=d.querySelector('#fitur-hasil');inp.addEventListener('input',function(){var q=inp.value.trim().toLowerCase(),n=0;document.querySelectorAll('main .card,main section').forEach(function(c){var show=!q||c.textContent.toLowerCase().indexOf(q)>=0;c.style.display=show?'':'none';if(show)n++});out.textContent=q?n+' modul ditemukan':'Menampilkan semua modul'})}
  }
  // Dashboard quick actions + alerts + calendar (real page data text only)
  if(/admin\.php/.test(location.pathname)){
   var main=document.querySelector('main');
   if(main&&!document.querySelector('.mendem-tools')){
    var txt=document.body.textContent;var alerts=[];
    if(/Verifikasi Menunggu\s*[1-9]/.test(txt))alerts.push('Ada verifikasi pembayaran pending.');
    if(/Tunggakan Bulan Ini\s*Rp[1-9]/.test(txt))alerts.push('Ada tunggakan iuran bulan ini.');
    if(/Belum Lengkap\s*[1-9]/.test(txt))alerts.push('Ada data warga belum lengkap.');
    var now=new Date(),y=now.getFullYear(),m=now.getMonth(),first=new Date(y,m,1).getDay(),days=new Date(y,m+1,0).getDate(),cells='';
    for(var i=0;i<first;i++)cells+='<td></td>';
    for(var d=1;d<=days;d++){cells+='<td class="'+(d===now.getDate()?'today':'')+'">'+d+'</td>';if((first+d)%7===0)cells+='</tr><tr>'}
    var tools=document.createElement('div');tools.className='mendem-tools';
    tools.innerHTML='<nav class="mendem-quick" aria-label="Aksi cepat admin"><a href="pemasukan.php">+ Pemasukan</a><a href="pengeluaran.php">+ Pengeluaran</a><a href="verifikasi.php">Verifikasi</a><a href="kk.php">Data KK</a><a href="media.php">Media/Galeri</a><a href="backup.php">Backup</a></nav>'+(alerts.length?'<div class="mendem-alert" role="alert">Perhatian: '+alerts.join(' ')+'</div>':'<div class="mendem-alert">Tidak ada peringatan mendesak dari ringkasan dashboard.</div>')+'<div class="mendem-cal"><b>Kalender '+now.toLocaleDateString('id-ID',{month:'long',year:'numeric'})+'</b><p>Hari ini ditandai. Iuran/agenda mengikuti pengumuman portal dan Mode TV.</p><table><tr><th>Min</th><th>Sen</th><th>Sel</th><th>Rab</th><th>Kam</th><th>Jum</th><th>Sab</th></tr><tr>'+cells+'</tr></table></div>';
    var h1=main.querySelector('h1');if(h1)h1.after(tools);else main.prepend(tools);
   }
  }
  // Duplicate KK/NIK warning from visible table text
  document.querySelectorAll('form').forEach(function(form){form.addEventListener('submit',function(e){var vals=[].map.call(form.querySelectorAll('input'),function(i){return i.value.trim()}).filter(function(v){return /^\d{16}$/.test(v)});var body=document.body.textContent;for(var i=0;i<vals.length;i++){if(body.split(vals[i]).length>2){if(!confirm('Nomor '+vals[i]+' sudah ada di halaman ini. Tetap simpan?')){e.preventDefault();return}}}})});
 });
})();
/*MENDEM-EXTRA-20261215 rekonsiliasi tanda tangan kontak darurat bantuan kelengkapan*/
(function(){function ready(fn){if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fn);else fn()}ready(function(){
 var path=location.pathname,main=document.querySelector('main')||document.querySelector('.container')||document.body;
 function rp(t){var m=t.match(/Rp\s*([\d.]+)/);return m?parseInt(m[1].replace(/\./g,''),10):null}
 if(/laporan_desa|transparansi/.test(path)&&!document.querySelector('.mendem-rekon')){
  var txt=document.body.textContent;
  var d=document.createElement('div');d.className='card mendem-rekon';d.innerHTML='<h2>Cek Rekonsiliasi & Pengesahan</h2><p>Periksa: Pemasukan dikurangi Pengeluaran harus sama dengan Saldo pada ringkasan di atas. Jika selisih, gunakan menu Koreksi (beralasan) agar riwayat tetap terbaca.</p><p style="text-align:right">Mendem, '+new Date().toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric'})+'<br><br><b><u>Apep Angki</u></b><br>Kepala Dusun Mendem</p><p><button class="btn" onclick="window.print()">Cetak Laporan per RT / Pengesahan</button></p>';main.appendChild(d);
 }
 if(false &&!document.querySelector('.mendem-darurat')){
  var e=document.createElement('section');e.className='card mendem-darurat';e.innerHTML='<h2>Kontak Darurat & Bantuan Cepat</h2><div class="mendem-quick"><a href="tel:112">Darurat 112</a><a href="info_dusun.php">Kontak Perangkat Dusun</a><a href="qris.php">Donasi QRIS</a><a href="fitur.php">Usulan/Bantuan Warga</a></div><p>Kontak perangkat mengikuti data Profil/Info Dusun. Jadwal ronda/kegiatan dan lapak/bank sampah dicatat lewat Agenda & Usulan Warga (moderasi admin), tidak dibuat dummy.</p>';(document.querySelector("main")||document.querySelector(".container")||document.body).appendChild(e);
 }
 if(/anggota|statistik_rt/.test(path)&&!document.querySelector('.mendem-lengkap')){
  var t=document.body.textContent;var inc=(t.match(/belum lengkap/gi)||[]).length;
  var c=document.createElement('div');c.className='card mendem-lengkap';c.innerHTML='<h2>Kelengkapan Data per RT</h2><p>Indikator belum lengkap pada halaman ini: <b>'+inc+'</b> penanda. Lengkapi NIK, tanggal lahir, dan status anggota lewat Data KK/Anggota; duplikat NIK/KK diperingatkan sebelum simpan.</p>';main.appendChild(c);
 }
})})();
/*MENDEM-PUBLIK-20261215 pin agenda arsip bantuan kembali atas terakhir diperbarui cek iuran donasi*/
(function(){function ready(fn){if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fn);else fn()}ready(function(){
 var main=document.querySelector('main')||document.body;
 // Back to top + last updated
 if(!document.querySelector('.mendem-top')){var b=document.createElement('button');b.type='button';b.className='mendem-top';b.textContent='↑ Atas';b.setAttribute('aria-label','Kembali ke atas');b.style.cssText='position:fixed;right:12px;bottom:72px;z-index:1002;border-radius:999px;padding:10px 14px;background:#14532d;color:#fff;border:0;font-weight:700';b.onclick=function(){window.scrollTo({top:0,behavior:'smooth'})};document.body.appendChild(b)}
 var foot=document.querySelector('footer');
 if(foot&&!document.querySelector('.mendem-updated')){var u=document.createElement('p');u.className='mendem-updated';u.textContent='Terakhir diperbarui: '+new Date(document.lastModified||Date.now()).toLocaleString('id-ID');foot.appendChild(u)}
 // Pin important announcement + archive expired agenda (mark only, no delete)
 document.querySelectorAll('h2,h3').forEach(function(h){if(/pengumuman/i.test(h.textContent)&&!h.dataset.pin){h.dataset.pin='1';h.textContent='📌 '+h.textContent.trim()+' (Penting)'}});
 document.querySelectorAll('li,article,.card').forEach(function(el){var m=el.textContent.match(/(\d{4})-(\d{2})-(\d{2})/);if(m&&/agenda|kegiatan|ronda/i.test(el.textContent)){var d=new Date(m[0]);if(d<new Date(new Date().toDateString())){el.style.opacity='.65';if(!/arsip/i.test(el.textContent))el.insertAdjacentHTML('beforeend',' <b>[Arsip/selesai]</b>')}}});
 if(/pusat|info_dusun|transparansi|qris/.test(location.pathname)&&!document.querySelector('.mendem-bantuan')){
  var s=document.createElement('section');s.className='card mendem-bantuan';s.innerHTML='<h2>Bantuan Sederhana</h2><ul><li><b>Cek iuran mandiri:</b> buka Kartu Iuran/QR dari admin, jangan bagikan NIK.</li><li><b>Pencarian warga publik:</b> hanya layanan/agenda, tanpa NIK/KK.</li><li><b>Donasi:</b> lewat QRIS, tercatat di Transparansi Kas.</li><li><b>Unduh laporan publik:</b> buka Transparansi lalu Cetak/Simpan PDF.</li><li><b>Galeri:</b> ketuk foto untuk foto berikutnya, gunakan panah/titik/thumbnail.</li></ul><div class="mendem-quick"><a href="kartu.php">Cek Iuran/Kartu</a><a href="transparansi.php">Laporan Publik</a><a href="qris.php">Donasi QRIS</a><a href="pusat.php">Pusat Layanan</a></div>';main.appendChild(s);
 }
})})();
/*MENDEM-AMAN-20261215 draft confirm font kontras notifikasi periode*/
(function(){function ready(fn){if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fn);else fn()}ready(function(){
 setTimeout(function(){if(window.mendemSlideInit)mendemSlideInit()},600);
 // Font size + contrast controls
 var wrap=document.createElement('div');wrap.className='mendem-fontctl';wrap.style.cssText='position:fixed;left:12px;bottom:124px;z-index:1002;display:flex;gap:6px';
 var size=parseInt(localStorage.getItem('mendem-font')||'17',10);
 function setSize(){document.documentElement.style.fontSize=size+'px';localStorage.setItem('mendem-font',size)}
 setSize();
 [['A-',function(){size=Math.max(14,size-1);setSize()}],['A+',function(){size=Math.min(24,size+1);setSize()}],['Kontras',function(){document.body.classList.toggle('mode-kontras');localStorage.setItem('mendem-kontras',document.body.classList.contains('mode-kontras')?'1':'0')}]].forEach(function(x){var b=document.createElement('button');b.type='button';b.textContent=x[0];b.style.cssText='border-radius:999px;padding:8px 12px;background:#14532d;color:#fff;border:0;font-weight:700';b.onclick=x[1];wrap.appendChild(b)});
 document.body.appendChild(wrap);
 if(localStorage.getItem('mendem-kontras')==='1')document.body.classList.add('mode-kontras');
 // Confirm before delete (clear wording)
 document.addEventListener('click',function(e){var a=e.target.closest('a,button');if(!a)return;var t=(a.textContent+' '+(a.href||'')).toLowerCase();if(/hapus|delete/.test(t)&&!a.dataset.confirmed){if(!confirm('Yakin menghapus data ini? Tindakan ini dicatat di riwayat. Gunakan Koreksi bila transaksi kas.')){e.preventDefault();e.stopPropagation()}}},true);
 // Draft autosave long forms (no password/file)
 document.querySelectorAll('form').forEach(function(form,fi){var fields=[].filter.call(form.querySelectorAll('input,textarea,select'),function(i){return i.name&&!/password|file|hidden|submit/.test(i.type)});if(fields.length<3)return;var key='mendem-draft-'+location.pathname+'-'+fi;try{var saved=JSON.parse(localStorage.getItem(key)||'{}');fields.forEach(function(i){if(saved[i.name]&&!i.value)i.value=saved[i.name]})}catch(e){}form.addEventListener('input',function(){var o={};fields.forEach(function(i){o[i.name]=i.value});try{localStorage.setItem(key,JSON.stringify(o))}catch(e){}});form.addEventListener('submit',function(){try{localStorage.removeItem(key)}catch(e){}})});
 // Admin notification opt-in (browser only, real alerts on dashboard)
 if(/admin\.php/.test(location.pathname)&&'Notification' in window&&Notification.permission==='default'){var nb=document.createElement('button');nb.type='button';nb.textContent='Aktifkan Notifikasi Saldo/Agenda';nb.className='btn';nb.onclick=function(){Notification.requestPermission()};var m=document.querySelector('main');if(m)m.prepend(nb)}
 // Period quick links on reports
 if(/laporan|transparansi|statistik/.test(location.pathname)&&!document.querySelector('.mendem-periode')){var d=new Date();var p=document.createElement('p');p.className='mendem-periode';p.innerHTML='<b>Periode cepat:</b> <a href="?bulan='+(d.getMonth()+1)+'&tahun='+d.getFullYear()+'">Bulan ini</a> · <a href="?tahun='+d.getFullYear()+'">Tahun ini</a> · <a href="laporan_desa.php">Laporan per RT siap cetak</a>';var h=document.querySelector('h1');if(h)h.after(p)}
})})();
/*MENDEM-TAMBAHAN-20261215 menu publik ronda lapak peta kategori*/
(function(){function ready(fn){if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fn);else fn()}ready(function(){
 document.querySelectorAll('#shell-sidebar nav,#shell-sidebar').forEach(function(n){if(!n.querySelector('a[href="tambahan.php"]')){var a=document.createElement('a');a.href='tambahan.php';a.textContent='🧩 Fitur Tambahan';n.appendChild(a)}});
 if(/pusat|info_dusun/.test(location.pathname)){
  fetch('tambahan_publik.json?t='+Date.now()).then(function(r){return r.json()}).then(function(d){
   var main=document.querySelector('main');if(!main||document.querySelector('.mendem-tambahan-publik'))return;
   var s=document.createElement('section');s.className='card mendem-tambahan-publik';var html='<h2>Ronda, Lapak & Peta Dusun</h2>';
   s.innerHTML=html;main.appendChild(s);
  }).catch(function(){});
 }
})})();
(function(){function r(fn){if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fn);else fn()}r(function(){var d=new Date();d.setMinutes(d.getMinutes()-d.getTimezoneOffset());var v=d.toISOString().slice(0,16);document.querySelectorAll('input[type=datetime-local]').forEach(function(i){if(!i.value)i.value=v})})})();
/*MENDEM-FLOATFIX move a11y controls into sidebar, fix index carousel*/
(function(){function ready(fn){if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fn);else fn()}ready(function(){
 setTimeout(function(){
  var side=document.querySelector('#shell-sidebar');
  var mode=document.querySelector('#mode-lansia-btn');
  var font=document.querySelector('.mendem-fontctl');
  if(side&&mode){mode.style.cssText='position:static;display:block;width:100%;margin:10px 0';mode.style.display='block';side.appendChild(mode)}
  if(side&&font){font.style.position='static';side.appendChild(font)}
  document.querySelectorAll('.mendem-top').forEach(function(b){b.remove()});
  // Index Bootstrap carousel -> shared slideshow fallback
  var car=document.querySelector('#carouselKegiatan .carousel-inner');
  if(car&&!car.querySelector('.ms-stage')){car.classList.add('gal');if(window.mendemSlideInit)mendemSlideInit()}
 },800);
})})();
/*MENDEM-SLIDEFIX2 independent slideshow*/
(function(){function build(){
 document.querySelectorAll('button').forEach(function(b){if(/Pasang Aplikasi/.test(b.textContent)){var side=document.querySelector('#shell-sidebar');if(side){b.style.cssText='position:static;display:block;width:100%;margin:10px 0';side.appendChild(b)}else b.remove()}});
 document.querySelectorAll('.gal,.carousel-inner').forEach(function(box){
  if(box.querySelector('.ms-stage2'))return;
  var imgs=[].slice.call(box.querySelectorAll('img')).filter(function(i){return /slideshow|uploads/.test(i.src)});
  if(imgs.length<1)return;
  var items=imgs.map(function(img){var fig=img.closest('figure,.carousel-item');var cap=fig?fig.querySelector('figcaption,.carousel-caption'):null;return{src:img.src,alt:img.alt||'Kegiatan',cap:cap?cap.textContent.trim():(img.alt||'Kegiatan')}});
  box.innerHTML='';box.classList.add('ms-wrap');
  var stage=document.createElement('div');stage.className='ms-stage ms-stage2';stage.setAttribute('role','region');stage.setAttribute('aria-label','Slideshow galeri kegiatan');
  var img=document.createElement('img');img.alt=items[0].alt;stage.appendChild(img);
  var cap=document.createElement('div');cap.className='ms-cap';stage.appendChild(cap);
  var count=document.createElement('div');count.className='ms-count';count.setAttribute('aria-live','polite');stage.appendChild(count);
  var prev=document.createElement('button');prev.type='button';prev.className='ms-btn ms-prev';prev.textContent='‹';prev.setAttribute('aria-label','Foto sebelumnya');stage.appendChild(prev);
  var next=document.createElement('button');next.type='button';next.className='ms-btn ms-next';next.textContent='›';next.setAttribute('aria-label','Foto berikutnya');stage.appendChild(next);
  box.appendChild(stage);
  var dots=document.createElement('div');dots.className='ms-dots';box.appendChild(dots);
  var thumbs=document.createElement('div');thumbs.className='ms-thumbs';box.appendChild(thumbs);
  var idx=0,timer=null;
  function show(n){idx=(n+items.length)%items.length;img.src=items[idx].src;img.alt=items[idx].alt;cap.textContent=items[idx].cap;count.textContent=(idx+1)+'/'+items.length;[].forEach.call(dots.children,function(d,i){d.classList.toggle('on',i===idx)});[].forEach.call(thumbs.children,function(d,i){d.classList.toggle('on',i===idx)})}
  items.forEach(function(it,i){var d=document.createElement('button');d.type='button';d.className='ms-dot';d.setAttribute('aria-label','Foto '+(i+1));d.onclick=function(e){e.stopPropagation();show(i);restart()};dots.appendChild(d);var t=document.createElement('button');t.type='button';t.className='ms-thumb';t.innerHTML='<img loading="lazy" src="'+it.src+'" alt="'+it.alt+'">';t.onclick=function(){show(i);restart()};thumbs.appendChild(t)});
  function restart(){clearInterval(timer);if(!window.matchMedia('(prefers-reduced-motion: reduce)').matches)timer=setInterval(function(){if(document.hidden)return;var r=box.getBoundingClientRect();if(r.bottom<0||r.top>innerHeight)return;show(idx+1)},4000)}
  prev.onclick=function(e){e.stopPropagation();show(idx-1);restart()};next.onclick=function(e){e.stopPropagation();show(idx+1);restart()};
  stage.addEventListener('click',function(){show(idx+1);restart()});
  var sx=null;stage.addEventListener('touchstart',function(e){sx=e.touches[0].clientX},{passive:true});stage.addEventListener('touchend',function(e){if(sx===null)return;var dx=e.changedTouches[0].clientX-sx;if(Math.abs(dx)>40)show(idx+(dx<0?1:-1));sx=null;restart()},{passive:true});
  show(0);restart();
 });
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',function(){setTimeout(build,300)});else setTimeout(build,300);
setTimeout(build,1500);
})();
/*MENDEM-KKACC anggota accordion one open*/
(function(){function ready(fn){if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fn);else fn()}ready(function(){
 if(!/anggota\.php/.test(location.pathname))return;
 var details=[].slice.call(document.querySelectorAll('details'));
 details.forEach(function(d){
  var sum=d.querySelector('summary');
  if(sum&&/anggota|RT 0/.test(sum.textContent)){d.classList.add('kk-acc');d.removeAttribute('open');
   // wrap body content
   var body=document.createElement('div');body.className='kk-body';
   [].slice.call(d.childNodes).forEach(function(n){if(n!==sum)body.appendChild(n)});
   d.appendChild(body);
   d.addEventListener('toggle',function(){if(d.open)details.forEach(function(o){if(o!==d&&o.classList.contains('kk-acc'))o.removeAttribute('open')})});
  }
 });
 // Collapse long member CRUD table behind a toggle, search/filter stays visible above
 var heads=[].slice.call(document.querySelectorAll('h2,h3'));
 var target=heads.filter(function(h){return /Daftar Penduduk \(Edit/.test(h.textContent)})[0];
 if(target&&!document.querySelector('.kk-toggle-all')){
  var btn=document.createElement('button');btn.type='button';btn.className='btn kk-toggle-all';btn.textContent='Tampilkan Semua Anggota (Edit/Hapus)';
  var wrap=document.createElement('div');wrap.className='kk-all-wrap';wrap.style.display='none';
  target.parentNode.insertBefore(btn,target);
  var node=target;var nodes=[];
  while(node){var next=node.nextSibling;nodes.push(node);node=next;if(node&&node.nodeType===1&&/^(H2|FOOTER)$/.test(node.tagName))break}
  nodes.forEach(function(n){wrap.appendChild(n)});
  btn.after(wrap);
  btn.onclick=function(){var show=wrap.style.display==='none';wrap.style.display=show?'':'none';btn.textContent=show?'Sembunyikan Semua Anggota':'Tampilkan Semua Anggota (Edit/Hapus)'};
 }
})})();
(function(){function ready(fn){if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fn);else fn()}ready(function(){if(!/anggota\.php/.test(location.pathname))return;document.querySelectorAll('details.kk-acc>summary').forEach(function(sum){sum.addEventListener('click',function(){var d=sum.parentElement;document.querySelectorAll('details.kk-acc').forEach(function(o){if(o!==d)o.removeAttribute('open')})})})})})();
/*MENDEM-KKACC3 table to cards one open capture*/
(function(){function ready(fn){if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fn);else fn()}ready(function(){if(!/anggota\.php/.test(location.pathname))return;
 setTimeout(function(){
  document.querySelectorAll('details.kk-acc').forEach(function(d){
   d.querySelectorAll('table').forEach(function(table){
    var heads=[].map.call(table.querySelectorAll('thead th,tr:first-child th'),function(th){return th.textContent.trim()});
    var wrap=document.createElement('div');
    table.querySelectorAll('tbody tr').forEach(function(tr){if(tr.querySelector('th'))return;
     var card=document.createElement('div');card.style.cssText='background:#0f355e;border-radius:12px;margin:10px 0;padding:12px;color:#f8fafc';
     [].forEach.call(tr.children,function(td,i){var p=document.createElement('p');p.style.cssText='margin:6px 0;overflow-wrap:anywhere';p.innerHTML='<b style="opacity:.75;font-size:12px;display:block">'+(heads[i]||'')+'</b>'+td.innerHTML;card.appendChild(p)});
     wrap.appendChild(card);
    });
    table.replaceWith(wrap);
   });
  });
 },500);
 document.addEventListener('click',function(e){var sum=e.target.closest('details.kk-acc>summary');if(!sum)return;var d=sum.parentElement;document.querySelectorAll('details.kk-acc').forEach(function(o){if(o!==d)o.removeAttribute('open')})},true);
})})();
/*MENDEM-PENDUDUK-SIMPLE*/
(function(){function jalan(){var kk=document.getElementById('data-per-kk');if(!kk||kk.dataset.simple)return;kk.dataset.simple=1;
function lipat(el,judul,buka){if(!el||el.closest('.fold-simple'))return null;var d=document.createElement('details');d.className='fold-simple';if(buka)d.open=true;var s=document.createElement('summary');s.textContent=judul;var isi=document.createElement('div');isi.className='fold-isi';el.parentNode.insertBefore(d,el);d.appendChild(s);d.appendChild(isi);isi.appendChild(el);return d;}
function seksi(teks){var hs=document.querySelectorAll('h2');for(var i=0;i<hs.length;i++){if(hs[i].textContent.indexOf(teks)>-1)return hs[i].closest('section')||hs[i].parentElement;}return null;}
var stat=seksi('Statistik Kelompok Umur');if(stat&&kk.parentNode===stat.parentNode)stat.parentNode.insertBefore(kk,stat);
lipat(stat,'📊 Statistik & Donat',false);
var forms=document.querySelectorAll('form');for(var i=0;i<forms.length;i++){if(forms[i].textContent.indexOf('Per halaman')>-1){lipat(forms[i].closest('section')||forms[i],'🔎 Filter Lanjutan',false);break;}}
lipat(seksi('CRUD Data Penduduk'),'➕ Tambah / Edit Penduduk',location.search.indexOf('edit_id')>-1);
var daftar=seksi('Daftar KK Berurutan');if(daftar){var tabel=daftar.nextElementSibling;var d=lipat(daftar,'🗂️ Daftar & Tabel Lengkap',false);if(d&&tabel&&tabel.querySelector&&tabel.querySelector('table'))d.querySelector('.fold-isi').appendChild(tabel);}
kk.querySelectorAll('.kk-item').forEach(function(d){d.addEventListener('toggle',function(){if(d.open)kk.querySelectorAll('.kk-item').forEach(function(o){if(o!==d)o.open=false;});});});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',function(){setTimeout(jalan,850);});else setTimeout(jalan,850);})();
;/*MENDEM-INDEXFIX*/document.addEventListener("DOMContentLoaded",function(){function findTable(el){var ts=document.querySelectorAll("table");for(var i=0;i<ts.length;i++){if(el.compareDocumentPosition(ts[i])&4)return ts[i]}return ts[0]}function filter(el){var t=findTable(el),q=(el.value||"").toLowerCase(),j=document.getElementById("filterJenis"),jv=j?j.value.toLowerCase():"";if(!t)return;Array.from(t.querySelectorAll("tbody tr")).forEach(function(r){var x=r.textContent.toLowerCase();r.style.setProperty("display",(!q||x.indexOf(q)>-1)&&(!jv||x.indexOf(jv)>-1)?"":"none","important")})}document.querySelectorAll(".cyber-search").forEach(function(c){var s=c.parentElement;for(var i=0;i<5&&s;i++){if(s.querySelector("input[name^=cari],input[name=q]")){c.remove();return}s=s.parentElement}});document.querySelectorAll("input[name^=cari]").forEach(function(el){el.addEventListener("input",function(){filter(el)});var f=el.closest("form");if(f)f.addEventListener("submit",function(e){e.preventDefault();filter(el)})});var j=document.getElementById("filterJenis");if(j)j.addEventListener("change",function(){var c=document.querySelector("input[name=cari_bansos]");filter(c||j)});document.querySelectorAll("select[name=bulan],select[name=tahun]").forEach(function(s){s.addEventListener("change",function(){if(s.form)s.form.submit()})});document.querySelectorAll("input[type=file]").forEach(function(inp){inp.addEventListener("change",function(){var old=inp.parentElement.querySelector(".upload-preview");if(old)old.remove();if(!inp.files.length)return;var d=document.createElement("div");d.className="upload-preview";Array.from(inp.files).forEach(function(f){if(f.type.indexOf("image")===0){var im=document.createElement("img");im.src=URL.createObjectURL(f);im.alt="Pratinjau";d.appendChild(im)}});inp.insertAdjacentElement("afterend",d)})});var sp=document.querySelectorAll("img[src*=sponsor]");if(sp.length){var p=sp[0].parentElement;while(p&&p.querySelectorAll("img[src*=sponsor]").length<sp.length)p=p.parentElement;if(p){p.classList.add("sponsor-grid");p.dataset.count=Math.min(sp.length,10)}}});document.addEventListener("DOMContentLoaded",()=>{document.querySelectorAll("div.small.text-truncate").forEach(e=>{if(/\.(jpe?g|png|webp|gif)$/i.test(e.textContent.trim()))e.textContent="Foto Slideshow"});document.querySelectorAll("img[src*=slideshow]").forEach(i=>{if(!i.alt)i.alt="Foto slideshow"})});document.addEventListener("DOMContentLoaded",()=>{document.querySelectorAll("p").forEach(e=>{if(/^slide_[0-9]+\.(jpe?g|png|webp|gif)$/i.test(e.textContent.trim()))e.textContent="Foto Galeri"});document.querySelectorAll("button[name=hapus]").forEach(b=>{b.textContent="Hapus Foto";b.setAttribute("aria-label","Hapus Foto")})});document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('#shell-menu');if(!b)return;e.preventDefault();e.stopPropagation();var n=document.getElementById('shell-sidebar');if(!n){n=document.createElement('nav');n.id='shell-sidebar';n.innerHTML='<a href="index.php">Beranda</a><a href="admin.php">Dashboard Kadus</a><a href="rt.php">Panel RT</a><a href="salat.php">Jadwal Salat</a><a href="murotal.php">Murotal Al-Quran</a><a href="qris.php">QRIS Donasi</a><a href="logout.php">Logout</a>';document.body.appendChild(n);}var open=n.classList.toggle('buka');n.style.display=open?'block':'none';b.setAttribute('aria-expanded',open);},true);document.addEventListener('click',function(e){var a=e.target.closest('a[aria-label="WhatsApp Kepala Dusun"]');if(!a)return;var s=a.querySelector('span');if(s&&!a.classList.contains('wa-open')){e.preventDefault();a.classList.add('wa-open');s.style.display='block';}});
document.addEventListener('DOMContentLoaded',function(){var a=document.querySelector('a[aria-label="WhatsApp Kepala Dusun"]');if(a){var s=a.querySelector('span');if(s)s.style.display='none';}});
