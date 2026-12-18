(function(){
var K='kas-mendem-tema',valid=['terang','gelap','redup'];
function ambil(){try{var t=localStorage.getItem(K);return valid.indexOf(t)>=0?t:'redup';}catch(e){return 'redup';}}
var awal=ambil();
document.documentElement.setAttribute('data-tema',awal);
var p=location.pathname;
if(p==='/'||p.endsWith('/index.php')||p.endsWith('index.php'))document.documentElement.classList.add('tema-index');
var BG={terang:'#f4efe4',gelap:'#060d18',redup:'#0d2138'};
function sembunyiGaleri(){if(!document.documentElement.classList.contains('tema-index'))return;document.querySelectorAll('.ms-dots,.ms-thumbs').forEach(function(el){el.style.setProperty('display','none','important');});}
function terapkan(n){
 document.documentElement.setAttribute('data-tema',n);
 if(document.body){document.body.style.setProperty('background',BG[n],'important');document.body.style.setProperty('background-color',BG[n],'important');}
 document.documentElement.style.setProperty('background',BG[n],'important');
 document.querySelectorAll('body>div,body>main,body>section').forEach(function(el){
  if(el.id==='tema-pilih')return;
  var c=(el.className&&el.className.toString)?el.className.toString():'';
  if(/head|nav|drawer|menu|modal|wa-|float|offcanvas|toast/i.test(c))return;
  el.style.setProperty('background',BG[n],'important');el.style.setProperty('background-color',BG[n],'important');
 });
 if(n==='terang'){document.querySelectorAll('body *').forEach(function(el){if(el.closest&&el.closest('#tema-pilih,#shell-topbar,#shell-sidebar,nav,header'))return;var b=(el.style.backgroundColor||'')+(el.style.backgroundImage||'')+(el.style.background||'');if(/14, 36, 64|11, 34, 57|8, 24, 39|0e2440|0b2239/i.test(b)){el.style.removeProperty('background');el.style.removeProperty('background-color');el.style.removeProperty('background-image');el.style.removeProperty('color');}});}
 var CK={terang:'#fffdf6',gelap:'#0e1d31',redup:'#fbfbf8'},TK={terang:'#1c2b3a',gelap:'#eef3f8',redup:'#16283c'};
 document.querySelectorAll('.card,.modal-content,.list-group-item').forEach(function(el){el.style.setProperty('background',CK[n],'important');el.style.setProperty('background-color',CK[n],'important');el.style.setProperty('color',TK[n],'important');});
 var IB={terang:'#fffdf6',gelap:'#0e1d31',redup:'#122a44'},TB={terang:'#24384c',gelap:'#e6eef6',redup:'#dbe7f3'};
 document.querySelectorAll('input,select,textarea').forEach(function(el){if(el.type==='checkbox'||el.type==='radio'||el.type==='file')return;el.style.setProperty('background',IB[n],'important');el.style.setProperty('background-color',IB[n],'important');el.style.setProperty('color',TB[n],'important');});
 document.querySelectorAll('h1,h2,h3,h4,h5').forEach(function(el){if(el.closest&&el.closest('#shell-topbar,#shell-sidebar,nav,header,.hero-banner'))return;var c=(el.closest&&el.closest('.card,.modal-content'))?TK[n]:TB[n];el.style.setProperty('color',c,'important');});
 var MC={terang:'#16324f',gelap:'#ffd97a',redup:'#ffd97a'};
 document.querySelectorAll('.running,.marquee,.running-wrap,.running *, .marquee *, .running-wrap *').forEach(function(el){el.style.setProperty('color',MC[n],'important');el.style.setProperty('opacity','1','important');});
 document.querySelectorAll('#shell-topbar a,nav a').forEach(function(el){el.style.setProperty('display','inline-flex','important');el.style.setProperty('visibility','visible','important');el.style.setProperty('opacity','1','important');});
 if(n==='terang'){document.querySelectorAll('p,span,div,small,label').forEach(function(el){if(el.closest&&el.closest('#shell-topbar,#shell-sidebar,nav,header,.card,.modal-content,#tema-pilih'))return;var c=el.style.color;if(c==='rgb(219, 231, 243)'||c==='rgb(244, 247, 251)'||c==='rgb(255, 255, 255)'||c==='rgb(185, 201, 218)')el.style.setProperty('color','#33475e','important');});}
 sembunyiGaleri();
}
function tandai(n){document.querySelectorAll('#tema-pilih>button').forEach(function(b){b.classList.toggle('aktif',b.getAttribute('data-tema-pilih')===n);});}
document.addEventListener('click',function(ev){var b=ev.target.closest?ev.target.closest('#tema-pilih>button'):null;if(!b)return;var n=b.getAttribute('data-tema-pilih');try{localStorage.setItem(K,n);}catch(e){}terapkan(n);tandai(n);});
function pasang(){
 var t=ambil();terapkan(t);
 [300,800,1500,3000].forEach(function(ms){setTimeout(function(){terapkan(ambil());},ms);});setInterval(function(){terapkan(ambil());},2500);
 if(document.getElementById('tema-pilih')){tandai(t);return;}
 var d=document.createElement('div');d.id='tema-pilih';d.className='tema-melayang';d.setAttribute('aria-label','Pilih tema warna');
 [['terang','Terang'],['gelap','Gelap'],['redup','Redup']].forEach(function(x){
  var b=document.createElement('button');b.type='button';b.textContent=x[1];b.setAttribute('data-tema-pilih',x[0]);
  
  d.appendChild(b);
 });
 document.body.appendChild(d);tandai(t);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',pasang);else pasang();
window.addEventListener('load',function(){terapkan(ambil());});
})();
