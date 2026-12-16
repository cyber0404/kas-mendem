<?php
function wa_normalisasi($no){$d=preg_replace('/\D+/','',(string)$no);if(str_starts_with($d,'0'))$d='62'.substr($d,1);elseif(str_starts_with($d,'8'))$d='62'.$d;return $d;}
function wa_valid($no){$d=wa_normalisasi($no);return (bool)preg_match('/^62\d{8,13}$/',$d);}
function wa_mask($no){$d=(string)$no;return strlen($d)>7?substr($d,0,5).'****'.substr($d,-3):$d;}
function wa_footer(){echo '<footer style="text-align:center;padding:24px 16px;color:#456;font-family:system-ui,sans-serif"><div>Dikembangkan untuk pelayanan transparansi warga</div><div><small><em>Created by Cyber 004</em></small></div></footer>';}
function wa_template_default(){return "Assalamu'alaikum {nama}, pembayaran kas Dusun {dusun} periode {periode} sebesar {nominal} telah kami terima pada {tanggal}. Kode verifikasi: {kode}. Terima kasih.";}
function wa_antre($pdo,$no,$pesan,$dedupe=null,$transaksiId=null){$n=wa_normalisasi($no);if(!wa_valid($n))return false;$st=$pdo->prepare("INSERT IGNORE INTO wa_antrean(no_wa,pesan,status_kirim,dedupe_key,transaksi_id,jadwal_kirim) VALUES(?,?,'Menunggu',?,?,NOW())");$st->execute([$n,$pesan,$dedupe,$transaksiId]);return $st->rowCount()>0;}
