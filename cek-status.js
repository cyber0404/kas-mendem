(function(){
'use strict';
if(window.__cekStatusSiap)return;window.__cekStatusSiap=true;
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
function rupiah(n){if(n==null)return '-';return 'Rp'+Number(n).toLocaleString('id-ID');}
function kartu(h){
var kelas=h.status==='sudah'?'cek-sudah':(h.status==='belum'?'cek-belum':'cek-netral');
var nominal=h.nominal_periode==null?'-':rupiah(h.nominal_periode);
var riwayat=(h.riwayat||[]).map(function(r){var kanan=r.status==='sudah'?(esc(r.tanggal||'-')+' · '+rupiah(r.nominal)):esc(r.label);return '<div class="cek-riwayat-baris cek-'+esc(r.status)+'"><span>'+esc(r.bulan)+'</span><strong>'+kanan+'</strong></div>';}).join('');
var tunggakan=h.tunggakan_bulan>0?('<p class="cek-tunggakan">Total tunggakan: <strong>'+rupiah(h.tunggakan)+'</strong> ('+h.tunggakan_bulan+' bulan'+(h.daftar_tunggakan&&h.daftar_tunggakan.length?': '+esc(h.daftar_tunggakan.join(', ')):'')+')</p>'):'<p class="cek-tunggakan">Total tunggakan: <strong>Rp0</strong></p>';
return '<article class="cek-hasil '+kelas+'"><button type="button" class="cek-hasil-tombol" aria-expanded="false"><span class="cek-hasil-utama"><strong class="cek-nama">'+esc(h.nama)+'</strong><span class="cek-meta">No KK '+esc(h.no_kk_mask)+' · RT '+esc(h.rt)+' · '+esc(h.periode)+'</span><span class="cek-status-besar">'+esc(h.status_label)+'</span><span class="cek-meta">Nominal periode ini: <strong>'+nominal+'</strong> · Iuran per bulan: '+rupiah(h.tarif)+'</span></span><span class="cek-panah" aria-hidden="true">▾</span></button><div class="cek-rincian" hidden>'+tunggakan+'<h4>Riwayat 12 bulan terakhir</h4><div class="cek-riwayat">'+riwayat+'</div><p class="cek-catatan">Bulan sebelum data KK masuk sistem ditandai “Belum ada data di sistem”, bukan tunggakan.</p></div></article>';
}
function bagian(kotak){return{input:kotak.querySelector('[data-cek-input]'),reset:kotak.querySelector('[data-cek-reset]'),hasil:kotak.querySelector('[data-cek-hasil]')};}
function cari(kotak){
var b=bagian(kotak),rt=kotak.getAttribute('data-cek-rt'),q=b.input.value.trim();
if(q.length<2){b.hasil.innerHTML='';b.reset.hidden=true;return;}
b.reset.hidden=false;
var saya=(kotak._cekUrutan=(kotak._cekUrutan||0)+1);
b.hasil.innerHTML='<p class="cek-pesan">Mencari di RT '+esc(rt)+'…</p>';
var url='cek_status_api.php?rt='+encodeURIComponent(rt)+'&q='+encodeURIComponent(q)+'&bulan='+encodeURIComponent(kotak.getAttribute('data-cek-bulan'))+'&tahun='+encodeURIComponent(kotak.getAttribute('data-cek-tahun'));
fetch(url,{headers:{'Accept':'application/json'},cache:'no-store'}).then(function(r){return r.json();}).then(function(d){
if(saya!==kotak._cekUrutan)return;
if(!d.ok){b.hasil.innerHTML='<p class="cek-pesan">'+esc(d.pesan||'Pencarian belum bisa dimuat.')+'</p>';return;}
if(!d.hasil||!d.hasil.length){b.hasil.innerHTML='<p class="cek-pesan">'+esc(d.pesan||('Tidak ditemukan di RT '+rt+'.'))+'</p>';return;}
b.hasil.innerHTML=d.hasil.map(kartu).join('');
}).catch(function(){if(saya===kotak._cekUrutan)b.hasil.innerHTML='<p class="cek-pesan">Pencarian belum bisa dimuat. Coba lagi sebentar.</p>';});
}
document.addEventListener('input',function(e){
if(!e.target.matches||!e.target.matches('[data-cek-input]'))return;
var kotak=e.target.closest('[data-cek-rt]');if(!kotak)return;
clearTimeout(kotak._cekTimer);kotak._cekTimer=setTimeout(function(){cari(kotak);},300);
});
document.addEventListener('keydown',function(e){
if(e.key==='Enter'&&e.target.matches&&e.target.matches('[data-cek-input]')){e.preventDefault();var kotak=e.target.closest('[data-cek-rt]');if(kotak){clearTimeout(kotak._cekTimer);cari(kotak);}}
});
document.addEventListener('click',function(e){
var tombol=e.target.closest?e.target.closest('[data-cek-cari],[data-cek-reset],.cek-hasil-tombol'):null;
if(!tombol)return;
if(tombol.classList.contains('cek-hasil-tombol')){
var rincian=tombol.parentElement.querySelector('.cek-rincian');var buka=tombol.getAttribute('aria-expanded')==='true';
tombol.setAttribute('aria-expanded',buka?'false':'true');rincian.hidden=buka;
var panah=tombol.querySelector('.cek-panah');if(panah)panah.textContent=buka?'▾':'▴';
return;
}
var kotak=tombol.closest('[data-cek-rt]');if(!kotak)return;
var b=bagian(kotak);
if(tombol.hasAttribute('data-cek-reset')){kotak._cekUrutan=(kotak._cekUrutan||0)+1;b.input.value='';b.hasil.innerHTML='';b.reset.hidden=true;b.input.focus();return;}
clearTimeout(kotak._cekTimer);cari(kotak);
});
})();
