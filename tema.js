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
