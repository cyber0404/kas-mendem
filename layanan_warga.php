<?php
// Layanan warga: Posyandu Balita & Jadwal Ronda per RT.
// Data jadwal dikelola petugas; data balita hanya ditampilkan sebagai agregat.
if (!function_exists('lw_h')) {
function lw_h($v){return htmlspecialchars((string)($v??''),ENT_QUOTES,'UTF-8');}
function lw_rt_list(){return ['015','016','017'];}
function lw_hari_list(){return ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];}
function lw_hari_ini(){return lw_hari_list()[(int)date('N')-1];}
function lw_ensure_tables(PDO $pdo){
    $pdo->exec("CREATE TABLE IF NOT EXISTS posyandu_jadwal (id INT AUTO_INCREMENT PRIMARY KEY,tanggal DATE NOT NULL,jam_mulai TIME NULL,jam_selesai TIME NULL,tempat VARCHAR(160) NOT NULL DEFAULT '',rt VARCHAR(10) NOT NULL DEFAULT 'Semua',kegiatan VARCHAR(255) NOT NULL DEFAULT 'Penimbangan dan pemantauan tumbuh kembang balita',petugas VARCHAR(160) NOT NULL DEFAULT '',keterangan TEXT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_posyandu_tanggal(tanggal)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ronda_jadwal (id INT AUTO_INCREMENT PRIMARY KEY,rt VARCHAR(10) NOT NULL,hari VARCHAR(10) NOT NULL,jam_mulai TIME NULL,jam_selesai TIME NULL,petugas VARCHAR(255) NOT NULL DEFAULT '',titik_kumpul VARCHAR(160) NOT NULL DEFAULT '',keterangan TEXT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_ronda_rt_hari(rt,hari)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function lw_balita_stats(PDO $pdo){
    $out=['total'=>0,'laki'=>0,'perempuan'=>0,'per_rt'=>[],'kelompok'=>['0-11 bulan'=>0,'12-23 bulan'=>0,'24-59 bulan'=>0]];
    foreach(lw_rt_list() as $rt)$out['per_rt'][$rt]=0;
    try{
        $sql="SELECT LPAD(COALESCE(k.rt,''),3,'0') AS rt,a.jenis_kelamin AS jk,TIMESTAMPDIFF(MONTH,a.tgl_lahir,CURDATE()) AS umur_bulan FROM anggota_kk a LEFT JOIN kk k ON k.no_kk=a.no_kk AND (k.status_warga IS NULL OR k.status_warga='' OR LOWER(k.status_warga)='aktif') WHERE a.tgl_lahir IS NOT NULL AND TIMESTAMPDIFF(MONTH,a.tgl_lahir,CURDATE()) BETWEEN 0 AND 59";
        foreach($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r){
            $out['total']++;
            if(isset($out['per_rt'][$r['rt']]))$out['per_rt'][$r['rt']]++;
            if(strtoupper((string)$r['jk'])==='L')$out['laki']++;
            if(strtoupper((string)$r['jk'])==='P')$out['perempuan']++;
            $u=(int)$r['umur_bulan'];
            if($u<12)$out['kelompok']['0-11 bulan']++;
            elseif($u<24)$out['kelompok']['12-23 bulan']++;
            else $out['kelompok']['24-59 bulan']++;
        }
    }catch(Throwable $e){}
    return $out;
}
function lw_posyandu_upcoming(PDO $pdo,$limit=6){
    try{$st=$pdo->prepare("SELECT * FROM posyandu_jadwal WHERE tanggal>=CURDATE() ORDER BY tanggal ASC,jam_mulai ASC LIMIT ?");$st->bindValue(1,(int)$limit,PDO::PARAM_INT);$st->execute();return $st->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){return [];}
}
function lw_posyandu_all(PDO $pdo){
    try{return $pdo->query("SELECT * FROM posyandu_jadwal ORDER BY tanggal DESC,jam_mulai ASC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){return [];}
}
function lw_ronda_all(PDO $pdo){
    try{return $pdo->query("SELECT * FROM ronda_jadwal ORDER BY rt ASC,FIELD(hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'),jam_mulai ASC,id ASC")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){return [];}
}
function lw_ronda_malam_ini(PDO $pdo){
    $hari=lw_hari_ini();$out=[];foreach(lw_rt_list() as $rt)$out[$rt]=[];
    foreach(lw_ronda_all($pdo) as $r){if($r['hari']===$hari&&isset($out[$r['rt']]))$out[$r['rt']][]=$r;}
    return $out;
}
function lw_tanggal_id($tgl){
    if(!$tgl)return '-';
    $bulan=['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $t=strtotime($tgl);if(!$t)return (string)$tgl;
    return lw_hari_list()[(int)date('N',$t)-1].', '.date('j',$t).' '.$bulan[(int)date('n',$t)].' '.date('Y',$t);
}
function lw_jam($mulai,$selesai){
    $m=$mulai?substr((string)$mulai,0,5):'';$s=$selesai?substr((string)$selesai,0,5):'';
    if($m&&$s)return $m.'-'.$s.' WIB';
    if($m)return $m.' WIB';
    return 'Jam menyesuaikan pengumuman';
}
function lw_user(){return $_SESSION['user']??null;}
function lw_role(){$u=lw_user();return strtolower((string)($u['role']??''));}
function lw_can_manage(){return in_array(lw_role(),['kadus','rw','admin','rt'],true);}
function lw_can_manage_rt($rt){
    if(!lw_can_manage())return false;
    if(lw_role()!=='rt')return true;
    $u=lw_user();$milik=str_pad(preg_replace('/\D/','',(string)($u['wilayah_rt']??'')),3,'0',STR_PAD_LEFT);
    return $rt===$milik;
}
function lw_style(){
    echo '<style>.lw-wrap{max-width:1100px;margin:0 auto;padding:18px 14px 44px}.lw-hero{background:linear-gradient(135deg,#14532d,#0b3b4f);border:1px solid #ffffff2a;border-radius:20px;padding:26px 22px;margin:14px 0 18px;box-shadow:0 16px 40px #0006}.lw-hero h1{margin:0 0 8px;color:#ffd166;font-size:clamp(28px,5vw,44px);line-height:1.12}.lw-hero p{margin:0;color:#e5f4ec;line-height:1.65;max-width:820px}.lw-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px;margin:14px 0}.lw-grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px;margin:14px 0}.lw-card{background:#102a43;border:1px solid #ffffff24;border-radius:18px;padding:18px;box-shadow:0 10px 28px #0005}.lw-card h2,.lw-card h3{color:#ffd166;margin:0 0 12px}.lw-card p,.lw-card li{color:#dbeafe;line-height:1.65}.lw-big{font-size:42px;font-weight:900;color:#fff;line-height:1}.lw-muted{color:#a9c6de}.lw-badge{display:inline-block;background:#14532d;color:#fff;border-radius:999px;padding:4px 11px;font-weight:800;font-size:13px;margin:2px 4px 2px 0}.lw-badge.gold{background:#8a6d1f}.lw-tablewrap{overflow-x:auto}.lw-table{width:100%;border-collapse:collapse;min-width:640px}.lw-table th,.lw-table td{padding:11px 10px;border-bottom:1px solid #ffffff1f;text-align:left;vertical-align:top;color:#e5f4ec}.lw-table th{color:#ffd166;background:#0b2239}.lw-btn{display:inline-block;background:#15803d;color:#fff!important;text-decoration:none;border:0;border-radius:999px;padding:11px 18px;font-weight:900;cursor:pointer}.lw-btn.alt{background:#245b8f}.lw-btn.danger{background:#991b1b;padding:7px 13px}.lw-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px}.lw-form label{color:#dbeafe;font-weight:800;display:block}.lw-form input,.lw-form select,.lw-form textarea{width:100%;margin-top:6px;padding:11px;border-radius:12px;border:1px solid #ffffff33;background:#071b2e;color:#fff;box-sizing:border-box}.lw-wide{grid-column:1/-1}.lw-empty{border:1px dashed #ffd16688;border-radius:16px;padding:18px;color:#fde68a;background:#3a2d08;line-height:1.65}.lw-rt{border-top:4px solid #22c55e}.lw-tonight{outline:2px solid #ffd166}.lw-filter{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0}.lw-filter a{color:#fff;text-decoration:none;background:#245b8f;border-radius:999px;padding:9px 15px;font-weight:900}.lw-filter a.aktif{background:#15803d}@media(max-width:640px){.lw-wrap{padding:10px 10px 36px}.lw-hero{padding:20px 16px}.lw-table{min-width:560px}}</style>';
}
}
