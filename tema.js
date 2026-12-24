/* Kas Mendem - tema bersama. Default Redup, pilihan tersimpan, diterapkan sebelum body dirender. */
(function(){
'use strict';
var K='kas-mendem-tema';
var PILIHAN=['terang','gelap','redup'];
function baca(){try{var t=localStorage.getItem(K);return PILIHAN.indexOf(t)>=0?t:'redup';}catch(e){return 'redup';}}
function terapkan(t,simpan){
if(PILIHAN.indexOf(t)<0)t='redup';
document.documentElement.setAttribute('data-tema',t);
document.documentElement.style.colorScheme=(t==='terang'?'light':'dark');var meta=document.querySelector('meta[name="theme-color"]');if(meta)meta.setAttribute('content',t==='terang'?'#f4f1e8':(t==='gelap'?'#07111f':'#1b2d44'));
if(document.body){document.body.classList.remove('gelap','terang','redup','dark','light');document.body.classList.add(t);}
if(simpan){try{localStorage.setItem(K,t);}catch(e){}}
var tombol=document.querySelectorAll('.mq-tema-picker button[data-tema]');
for(var i=0;i<tombol.length;i++)tombol[i].setAttribute('aria-pressed',tombol[i].getAttribute('data-tema')===t?'true':'false');
var shell=document.querySelectorAll('.shell-theme,[data-shell-theme]');
for(var j=0;j<shell.length;j++){shell[j].setAttribute('aria-label','Tema saat ini: '+t+'. Ketuk untuk mengganti tema');shell[j].setAttribute('title','Tema: '+t);}
try{document.dispatchEvent(new CustomEvent('kas-tema-berubah',{detail:{tema:t}}));}catch(e){}
return t;
}
var awal=baca();
terapkan(awal,false);
window.KasTema={get:function(){return document.documentElement.getAttribute('data-tema')||baca();},set:function(t){return terapkan(t,true);},berikut:function(){var urut=['terang','redup','gelap'];var kini=window.KasTema.get();return terapkan(urut[(urut.indexOf(kini)+1)%urut.length],true);}};
function buatPemilih(){
terapkan(baca(),false);
if(document.querySelector('.mq-tema-picker'))return;
if(/cetak|print|tv\.php/i.test(location.pathname))return;
var wrap=document.createElement('div');
wrap.className='mq-tema-picker';wrap.setAttribute('role','group');wrap.setAttribute('aria-label','Pilih tema warna');
[['terang','Terang'],['gelap','Gelap'],['redup','Redup']].forEach(function(p){
var b=document.createElement('button');b.type='button';b.textContent=p[1];b.setAttribute('data-tema',p[0]);
b.setAttribute('aria-pressed',window.KasTema.get()===p[0]?'true':'false');
b.addEventListener('click',function(){terapkan(p[0],true);});
wrap.appendChild(b);
});
document.body.appendChild(wrap);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',buatPemilih);else buatPemilih();
document.addEventListener('click',function(e){var b=e.target.closest?e.target.closest('button[data-tema]'):null;if(b){terapkan(b.getAttribute('data-tema'),true);}});
window.addEventListener('storage',function(e){if(e.key===K)terapkan(baca(),false);});
})();
;/* Pemilih tema ikon kecil di atas 20261219 */
(function(){function ubah(){
var p=document.querySelector('.mq-tema-picker');
if(!p||p.dataset.atas)return;p.dataset.atas='1';
var btns=[].slice.call(p.querySelectorAll('button[data-tema]'));
var menu=document.createElement('div');menu.className='mq-tema-menu';
menu.setAttribute('role','menu');
['terang','redup','gelap'].forEach(function(n){
var b=btns.filter(function(x){return x.dataset.tema===n;})[0];
if(b){b.textContent=(n==='terang'?'\u2600 Terang':n==='redup'?'\u25d0 Redup':'\u263e Gelap');menu.appendChild(b);}});
var ikon=document.createElement('button');ikon.type='button';
ikon.className='mq-tema-ikon';ikon.textContent='\u25d0';
ikon.setAttribute('aria-label','Pilih tema warna');
ikon.setAttribute('aria-haspopup','true');
ikon.setAttribute('aria-expanded','false');
p.innerHTML='';p.appendChild(ikon);p.appendChild(menu);
function tutup(){p.classList.remove('buka');ikon.setAttribute('aria-expanded','false');}
ikon.addEventListener('click',function(e){e.stopPropagation();
ikon.setAttribute('aria-expanded',p.classList.toggle('buka')?'true':'false');});
menu.addEventListener('click',tutup);
document.addEventListener('click',function(e){if(!p.contains(e.target))tutup();});
document.addEventListener('keydown',function(e){if(e.key==='Escape')tutup();});
var st=document.createElement('style');st.id='mq-tema-atas-style';
st.textContent='.mq-tema-picker{position:fixed!important;top:10px!important;right:10px!important;left:auto!important;bottom:auto!important;z-index:9999!important;display:flex!important;flex-direction:column!important;align-items:flex-end!important;gap:6px!important;background:transparent!important;border:0!important;padding:0!important;box-shadow:none!important}'+'.mq-tema-ikon{width:40px;height:40px;border-radius:999px;border:1px solid rgba(255,255,255,.35);background:rgba(8,47,41,.92);color:#fff;font-size:20px;line-height:1;cursor:pointer;box-shadow:0 4px 14px rgba(0,0,0,.28);display:grid;place-items:center;padding:0}'+'.mq-tema-menu{display:none;flex-direction:column;gap:4px;background:rgba(8,47,41,.96);border:1px solid rgba(255,255,255,.25);border-radius:14px;padding:6px;box-shadow:0 10px 28px rgba(0,0,0,.32)}'+'.mq-tema-picker.buka .mq-tema-menu{display:flex}'+'.mq-tema-menu button{border:0;border-radius:10px;padding:9px 14px;background:transparent;color:#fff;font-weight:800;cursor:pointer;text-align:left;white-space:nowrap}'+'.mq-tema-menu button[aria-pressed="true"]{background:#c4901a;color:#fff}'+'.mq-tema-menu button:focus-visible,.mq-tema-ikon:focus-visible{outline:3px solid #f2c94c;outline-offset:2px}'+'nav.navbar,body>header,.shell-top{padding-right:60px!important;box-sizing:border-box}'+'@media(max-width:768px){.mq-tema-picker{top:8px!important;right:8px!important}.mq-tema-ikon{width:38px;height:38px}}';
document.head.appendChild(st);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ubah);else ubah();
setTimeout(ubah,800);})();
;/* Ikon tema tegas, ruang navbar kanan */
(function(){var st=document.createElement('style');
st.textContent='.mq-tema-picker>.mq-tema-ikon{width:40px!important;height:40px!important;min-width:40px!important;min-height:40px!important;background:#082f29!important;color:#fff!important;border:1px solid rgba(255,255,255,.4)!important;border-radius:999px!important;font-size:20px!important;line-height:40px!important;text-align:center!important;padding:0!important;cursor:pointer!important;box-shadow:0 4px 14px rgba(0,0,0,.3)!important}'+'.mq-tema-picker>.mq-tema-menu{display:none!important;flex-direction:column!important;gap:4px!important;background:#082f29!important;border-radius:14px!important;padding:6px!important}'+'.mq-tema-picker.buka>.mq-tema-menu{display:flex!important}'+'.mq-tema-menu>button{padding:9px 14px!important;color:#fff!important;background:transparent!important;border:0!important;text-align:left!important;white-space:nowrap!important}'+'.mq-tema-menu>button[aria-pressed="true"]{background:#c4901a!important}'+'.navbar,header,nav,.shell-top{padding-right:64px!important;box-sizing:border-box!important}';
(document.head||document.documentElement).appendChild(st);})();
;/* Delegasi ikon tema: tahan body.innerHTML shell */
document.addEventListener('click',function(e){
var ikon=e.target.closest?e.target.closest('.mq-tema-ikon'):null;
var p=document.querySelector('.mq-tema-picker');if(!p)return;
if(ikon){var buka=p.classList.toggle('buka');
ikon.setAttribute('aria-expanded',buka?'true':'false');return;}
if(!p.contains(e.target)){p.classList.remove('buka');
var i=p.querySelector('.mq-tema-ikon');
if(i)i.setAttribute('aria-expanded','false');}});
;/* Warna menu tema kontras */
(function(){var st=document.createElement('style');
st.textContent='html[data-tema] .mq-tema-picker .mq-tema-menu button{color:#fff!important;background:transparent!important}'+'html[data-tema] .mq-tema-picker .mq-tema-menu button[aria-pressed="true"]{background:#c4901a!important;color:#fff!important}'+'html[data-tema] .mq-tema-picker>.mq-tema-ikon{background:#082f29!important;color:#fff!important}';
(document.head||document.documentElement).appendChild(st);})();
;/* Picker tema ringkas, menu absolut */
(function(){var st=document.createElement('style');
st.textContent='html[data-tema] .mq-tema-picker{height:48px!important;max-height:48px!important;width:48px!important;overflow:visible!important}'+'html[data-tema] .mq-tema-picker>.mq-tema-menu{position:absolute!important;top:52px!important;right:0!important}';
(document.head||document.documentElement).appendChild(st);})();
;/* Tombol menu tema 44px */
(function(){var st=document.createElement('style');
st.textContent='html[data-tema] .mq-tema-picker>.mq-tema-menu{height:auto!important;max-height:160px!important}'+'html[data-tema] .mq-tema-picker .mq-tema-menu button{height:44px!important;max-height:44px!important;min-height:44px!important;flex:0 0 44px!important;padding:0 14px!important}';
(document.head||document.documentElement).appendChild(st);})();
;/* Dropdown tema HP ringkas, desktop tidak diubah */
(function(){var st=document.createElement('style');
st.textContent='@media(max-width:768px){html[data-tema] .mq-tema-picker>.mq-tema-menu{width:160px!important;min-width:160px!important;max-width:160px!important;height:auto!important;max-height:152px!important;padding:6px!important;gap:4px!important;box-sizing:border-box!important}html[data-tema] .mq-tema-picker .mq-tema-menu button{display:flex!important;align-items:center!important;gap:8px!important;width:100%!important;height:44px!important;min-height:44px!important;max-height:44px!important;flex:0 0 44px!important;padding:0 12px!important;font-size:15px!important;line-height:44px!important;box-sizing:border-box!important}}'+'@media(min-width:769px){html[data-tema] .mq-tema-picker>.mq-tema-menu{height:auto!important;max-height:none!important}html[data-tema] .mq-tema-picker .mq-tema-menu button{height:auto!important;min-height:0!important;max-height:none!important;flex:initial!important}}';
(document.head||document.documentElement).appendChild(st);})();
;/* Dropdown HP ringkas inline, desktop tidak diubah */
(function(){function ringkas(){
if(window.innerWidth>768)return;
var m=document.querySelector('.mq-tema-menu');if(!m)return;
[['width','160px'],['min-width','160px'],['max-width','160px'],['height','auto'],['max-height','152px'],['padding','6px'],['gap','4px'],['box-sizing','border-box']].forEach(function(p){m.style.setProperty(p[0],p[1],'important');});
[].forEach.call(m.querySelectorAll('button'),function(b){
[['display','flex'],['align-items','center'],['gap','8px'],['width','100%'],['height','44px'],['min-height','44px'],['max-height','44px'],['flex','0 0 44px'],['padding','0 12px'],['font-size','15px'],['line-height','44px'],['box-sizing','border-box']].forEach(function(p){b.style.setProperty(p[0],p[1],'important');});});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ringkas);else ringkas();
setTimeout(ringkas,900);setTimeout(ringkas,2200);
document.addEventListener('click',function(e){if(e.target.closest&&e.target.closest('.mq-tema-ikon'))setTimeout(ringkas,0);});})();
;/* Paksa dropdown HP ringkas berkala, desktop tidak diubah */
(function(){function paksa(){
if(!window.matchMedia('(max-width:768px)').matches)return;
document.querySelectorAll('.mq-tema-menu').forEach(function(m){
m.style.cssText+=';width:160px!important;min-width:160px!important;max-width:160px!important;height:auto!important;min-height:0!important;max-height:152px!important;padding:6px!important;gap:4px!important;box-sizing:border-box!important';
m.querySelectorAll('button').forEach(function(b){b.style.cssText+=';display:flex!important;align-items:center!important;gap:8px!important;width:100%!important;height:44px!important;min-height:44px!important;max-height:44px!important;flex:0 0 44px!important;padding:0 12px!important;font-size:15px!important;line-height:44px!important;box-sizing:border-box!important';});});}
var n=0;var iv=setInterval(function(){paksa();if(++n>20)clearInterval(iv);},500);
document.addEventListener('click',function(){setTimeout(paksa,0);setTimeout(paksa,300);});})();
/*audit20261224*/(function(){function f(){var n=document.querySelector('nav');if(n&&!n.querySelector('a[href*=rincian_pengeluaran]')){var a=document.createElement('a');a.href='rincian_pengeluaran.php';a.textContent='Rincian Pengeluaran';var b=n.querySelector('a[href*=bansos]');if(b)n.insertBefore(a,b);else n.appendChild(a);}document.querySelectorAll('.article-card').forEach(function(c){if(c.textContent.trim().length<30)c.style.display='none';});if(/murotal/.test(location.pathname))document.body.style.paddingBottom='170px';}document.addEventListener('DOMContentLoaded',f);setInterval(f,2000);addEventListener('scroll',function(){var m=document.querySelector('.mq-tema-menu');if(m)m.style.display='none';},{passive:true});})();
/*audit2-20261224*/(function(){function f(){if(/salat/.test(location.pathname)){var d=new Date(),s=('0'+d.getDate()).slice(-2)+'/'+('0'+(d.getMonth()+1)).slice(-2)+'/'+d.getFullYear();document.querySelectorAll('tr').forEach(function(r){if(r.textContent.indexOf(s)>=0&&r.cells[1]){var h=r.cells[1].textContent.trim().replace('Raj.','Rajab').replace('Jum. Akhir','Jumadil Akhir');document.querySelectorAll('h1,h2,p,div').forEach(function(e){if(e.children.length===0&&/\d+ [A-Za-z. ]+1448 H/.test(e.textContent))e.textContent=e.textContent.replace(/\d+ [A-Za-z. ]+1448 H/,h);});}});}var s=document.createElement('style');s.textContent='header,.topbar,.admin-bar{display:flex;flex-wrap:wrap;align-items:center;gap:8px}a[href*=logout]{margin-left:auto;white-space:nowrap}';document.head.appendChild(s);}document.addEventListener('DOMContentLoaded',f);setTimeout(f,800);setTimeout(f,2500);})();
/*audit3*/(function(){function f(){if(!/salat/.test(location.pathname))return;var d=new Date(),s=('0'+d.getDate()).slice(-2)+'/'+('0'+(d.getMonth()+1)).slice(-2)+'/'+d.getFullYear(),h='';document.querySelectorAll('tr').forEach(function(r){if(r.textContent.indexOf(s)>=0&&r.cells[1]&&/1448/.test(r.cells[1].textContent))h=r.cells[1].textContent.trim().replace('Raj.','Rajab');});if(!h)return;var w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT),n;while(n=w.nextNode()){if(/\d+ Rajab 1448 H/.test(n.nodeValue)&&n.parentElement.tagName!=='TD')n.nodeValue=n.nodeValue.replace(/\d+ Rajab 1448 H/,h);}}setInterval(f,1000);})();
/*audit4*/(function(){var s=document.createElement('style');s.textContent='select{max-width:420px!important}@media(min-width:900px){form{display:grid;grid-template-columns:1fr 1fr;gap:10px 16px;align-items:start}form textarea,form button,form h2,form h3{grid-column:1/-1}}.card,.panel{min-height:0!important}';document.head.appendChild(s);function m(){var w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT),n;while(n=w.nextNode()){if(/\b\d{16}\b/.test(n.nodeValue))n.nodeValue=n.nodeValue.replace(/\b(\d{4})\d{8}(\d{4})\b/g,'$1********$2');}}document.addEventListener('DOMContentLoaded',m);setInterval(m,2000);})();
/*audit5-hp*/(function(){var s=document.createElement('style');s.textContent='@media(max-width:900px){.slide-caption,.caption,.galeri-caption{white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important;max-width:calc(100vw - 120px)!important;font-size:15px!important}.slide-counter,.counter,.galeri-counter{right:64px!important;max-width:60px!important}.wa-float,a[href*=wa\.me]{bottom:76px!important;right:12px!important;width:48px!important;height:48px!important}body{padding-bottom:96px!important}}';document.head.appendChild(s);function f(){if(/murotal/.test(location.pathname))document.body.style.paddingBottom='220px';var w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT),n;while(n=w.nextNode()){if(/Sumber cache/.test(n.nodeValue))n.nodeValue=n.nodeValue.replace(/Sumber cache hari ini jam [0-9:]+/,'Data jadwal hari ini');}fetch('auth_status.php',{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){var ok=j&&(j.login||j.logged_in||j.user||j.username||j.role);if(!ok)document.querySelectorAll('a[href*=logout]').forEach(function(a){a.style.display='none';});}).catch(function(){});}document.addEventListener('DOMContentLoaded',f);setTimeout(f,1200);})();
