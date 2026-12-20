<?php
require_once 'config.php';
require_once __DIR__.'/keamanan.php'; if($_SERVER['REQUEST_METHOD']==='POST' && array_intersect(['logout','verif_rw','verif_kadus','tolak','hapus_kk','hapus_user','hapus_slide','hapus_anggota','hapus_iuran','hapus_pengeluaran','hapus_bansos'],array_keys($_POST))) csrf_check();

if (isset($_POST['logout'])) {
    session_destroy();
    header('Location: rt.php');
    exit;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username=strtolower(trim($_POST['username']??'')); $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100), ip VARCHAR(45), attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_la (username,ip,attempted_at))"); $ip=$_SERVER['REMOTE_ADDR']??''; $la=$pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE username=? AND ip=? AND attempted_at>NOW()-INTERVAL 10 MINUTE"); $la->execute([$username,$ip]); if((int)$la->fetchColumn()>=5){ exit('Terlalu banyak percobaan login. Coba lagi 10 menit lagi. <a href="">Kembali</a>'); } $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'rt'");
    $stmt->execute([trim($_POST['username'])]);
    $u = $stmt->fetch();
    if ($u && password_verify($_POST['password'], $u['password'])) {
        session_regenerate_id(true); unset($u['password']); $_SESSION['user']=$u; $_SESSION['last_activity']=time();
    } else {
        $pdo->prepare('INSERT INTO login_attempts (username,ip) VALUES (?,?)')->execute([$username,$ip]); $msg = '<div class="alert alert-danger">Username atau password RT salah!</div>';
    }
}

$user = $_SESSION['user'] ?? null;
if ($user && $user['role'] !== 'rt') {
    $user = null;
}

if ($user) {
    $rtSaya = $user['wilayah_rt'];
    $cfg = $pdo->query("SELECT * FROM pengaturan WHERE id = 1")->fetch();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['input_iuran'])) { if((int)($_POST['nominal']??0)<=0||(int)($_POST['bulan']??0)<1||(int)($_POST['bulan']??0)>12||(int)($_POST['tahun']??0)<2020||(int)($_POST['tahun']??0)>(int)date('Y')+1){ $msg='<div class=\"alert alert-danger\">Nominal harus lebih dari 0 dan periode tidak wajar.</div>'; } else {
        try {
            $stmtIuran = $pdo->prepare("INSERT INTO iuran_kas (no_kk, rt, bulan, tahun, nominal, tanggal_bayar, petugas_rt, status_setor) VALUES (?, ?, ?, ?, ?, ?, ?, 'Di RT')");
            $stmtIuran->execute([
                $_POST['no_kk'],
                $rtSaya,
                (int)$_POST['bulan'],
                (int)$_POST['tahun'],
                (int)$_POST['nominal'],
                ($_POST['tanggal_bayar'] ?? '') ?:  date('Y-m-d'),
                $user['nama_lengkap']
            ]);
            $msg = '<div class="alert alert-success">Setoran kas bulanan warga berhasil dicatat!</div>';
        } catch (Exception $e) {
            $msg = '<div class="alert alert-warning">KK tersebut sudah membayar iuran untuk bulan & tahun yang dipilih.</div>';
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['input_massal'])) {
        $kkTerpilih = $_POST['kk_bayar'] ?? [];
        $blnM = (int)$_POST['bulan_m'];
        $thnM = (int)$_POST['tahun_m'];
        $nomM = (int)$_POST['nominal_m'];
        $tglM = $_POST['tanggal_bayar_m'] ?: date('Y-m-d');
        $suksesCount = 0;

        $stmtM = $pdo->prepare("INSERT IGNORE INTO iuran_kas (no_kk, rt, bulan, tahun, nominal, tanggal_bayar, petugas_rt, status_setor) VALUES (?, ?, ?, ?, ?, ?, ?, 'Di RT')");
        foreach ($kkTerpilih as $kkId) {
            $stmtM->execute([$kkId, $rtSaya, $blnM, $thnM, $nomM, $tglM, $user['nama_lengkap']]);
            if ($stmtM->rowCount() > 0) $suksesCount++;
        }
        $msg = '<div class="alert alert-success">Berhasil mencatat <b>' . $suksesCount . ' KK</b> membayar iuran ' . namaBulan($blnM) . ' ' . $thnM . '!</div>';
    }

    }
    $stmtListKK = $pdo->prepare("SELECT * FROM kk WHERE rt = ? ORDER BY nama_kepala ASC");
    $stmtListKK->execute([$rtSaya]);
    $daftarKK = $stmtListKK->fetchAll();

    $bulanFilter = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('n');
    $tahunFilter = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
    $stmtIuranList = $pdo->prepare("
        SELECT i.*, k.nama_kepala, k.alamat
        FROM iuran_kas i JOIN kk k ON i.no_kk = k.no_kk
        WHERE i.rt = ? AND i.bulan = ? AND i.tahun = ?
        ORDER BY i.tanggal_bayar DESC
    ");
    $stmtIuranList->execute([$rtSaya, $bulanFilter, $tahunFilter]);
    $daftarIuran = $stmtIuranList->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="Transparansi kas dan bantuan sosial warga Dusun Mendem."><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel Petugas RT <?= htmlspecialchars($rtSaya ?? '') ?></title>
    <link href="assets/bootstrap.min.css?v=8" rel="stylesheet">
<style>html{scroll-padding-top:90px}table{display:block;overflow-x:auto;-webkit-overflow-scrolling:touch}th,td{white-space:nowrap}@media(max-width:640px){body{font-size:15px}.btn,button{min-height:40px}}</style><link rel=icon href=logo-final.png?v=mendem200 type=image/svg+xml><link rel=stylesheet href=assets/polish.css?v=20261214alert><link rel="stylesheet" href="app.css?v=20261216menu53"><meta name="theme-color" content="#12263f"><style id="navy-audit">section,.card,main>div,.container>div{background:var(--surface)!important;color:var(--text)!important}section h2,.card h2{color:#d9b45b!important}table{width:100%!important}th,td{text-align:right}</style><link rel="icon" type="image/png" href="logo-final.png?v=mendem200"><link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png?v=mendem200"><link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=mendem200"><link rel="manifest" href="manifest.webmanifest?v=mendem200"><link rel="stylesheet" href="tema.css?v=20261219temaatas10"><script src="tema.js?v=20261219temaatas10"></script></head><body class="bg-light">


<div class="container py-3 py-md-4">
    <?= $msg ?>
    <?php if (!$user): ?>
        <div class="card shadow-sm mx-auto" style="max-width: 420px;">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3 text-center">Login Petugas</h5>
                <form method="POST"><?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Username RT</label>
                        <input type="text" name="username" autocomplete="username" class="form-control" placeholder="Contoh: rt015" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" autocomplete="current-password" class="form-control" placeholder="Kata sandi" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary w-100 fw-bold">Masuk ke Panel RT</button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3 g-md-4">
            <div class="col-lg-5">
                <div class="card shadow-sm border-0 mb-3 mb-md-4">
                    <div class="card-header bg-success text-white fw-bold">
                        Input Pungutan Kas Warga (RT <?= htmlspecialchars((string)($rtSaya ?? '')) ?>)
                    </div>
                    <div class="card-body">
                        <form method="POST"><?= csrf_field() ?>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Cari Nama / No. KK Cepat</label>
                                <input type="search" id="cariKKInput" class="form-control mb-2" placeholder="Ketik nama kepala keluarga atau No. KK..." autocomplete="off" oninput="filterKKDropdown()" onfocus="filterKKDropdown()"><div id="hasilCariKK" class="hasil-cari-kk" aria-live="polite"></div><div id="infoTerpilihKK" class="info-terpilih-kk"></div>
                                <select name="no_kk" id="selectKK" class="form-select select-kk-sembunyi" aria-hidden="true" tabindex="-1">
                                    <option value="">-- Pilih Warga / No. KK --</option>
                                    <?php foreach ($daftarKK as $k):
                                        $nonAktif = ($k['status_warga'] !== 'Aktif');
                                    ?>
                                        <option value="<?= $k['no_kk'] ?>" <?= $nonAktif ? 'disabled' : '' ?>>
                                            <?= htmlspecialchars((string)($k['nama_kepala'] ?? '')) ?> (<?= $k['no_kk'] ?>) - <?= $k['kategori_ekonomi'] ?><?= $nonAktif ? ' ['.$k['status_warga'].']' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Bulan Iuran</label>
                                    <select name="bulan" class="form-select">
                                        <?php for($b=1;$b<=12;$b++): ?>
                                            <option value="<?= $b ?>" <?= $b==date('n')?'selected':'' ?>><?= namaBulan($b) ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Tahun</label>
                                    <input type="number" name="tahun" class="form-control" value="<?= date('Y') ?>" required>
                                </div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Nominal (Rp)</label>
                                    <input type="number" name="nominal" class="form-control" value="<?= $cfg['nominal_iuran_default'] ?>" required>
                                    <small class="text-muted">Isi 0 jika bebas iuran (Miskin Ekstrem)</small>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Tanggal Bayar</label>
                                    <input type="date" name="tanggal_bayar" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                    <small class="text-muted">Otomatis hari ini, bisa diubah</small>
                                </div>
                            </div>
                            <button type="submit" name="input_iuran" class="btn btn-success w-100 fw-bold py-2">Simpan Pungutan Kas</button>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-header bg-info text-dark fw-bold d-flex justify-content-between align-items-center">
                        <span>Input Cepat Massal</span>
                        <button type="button" onclick="centangSemuaMassal()" class="btn btn-dark btn-sm py-0 px-2" style="font-size:11px;">Pilih Semua Aktif</button>
                    </div>
                    <div class="card-body">
                        <form method="POST"><?= csrf_field() ?>
                            <div class="row g-2 mb-2">
                                <div class="col-4">
                                    <select name="bulan_m" class="form-select form-select-sm">
                                        <?php for($b=1;$b<=12;$b++): ?>
                                            <option value="<?= $b ?>" <?= $b==date('n')?'selected':'' ?>><?= namaBulan($b) ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-4"><input type="number" name="tahun_m" class="form-control form-control-sm" value="<?= date('Y') ?>"></div>
                                <div class="col-4"><input type="number" name="nominal_m" class="form-control form-control-sm" value="<?= $cfg['nominal_iuran_default'] ?>"></div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-0">Tanggal Bayar</label>
                                <input type="date" name="tanggal_bayar_m" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                            </div>
                            <input type="text" id="cariMassal" class="form-control form-control-sm mb-2" placeholder="Cari nama warga..." onkeyup="filterMassal()">
                            <div class="border rounded p-2 mb-2 bg-white" style="max-height: 170px; overflow-y: auto;" id="listMassal">
                                <?php foreach ($daftarKK as $k):
                                    $nonAktif = ($k['status_warga'] !== 'Aktif');
                                ?>
                                    <div class="form-check small item-massal py-1" data-nama="<?= strtolower(htmlspecialchars((string)($k['nama_kepala'] ?? ''))) ?>">
                                        <input class="form-check-input chk-massal-aktif" type="checkbox" name="kk_bayar[]" value="<?= $k['no_kk'] ?>" id="chk_<?= $k['no_kk'] ?>" <?= $nonAktif ? 'disabled' : '' ?>>
                                        <label class="form-check-label" for="chk_<?= $k['no_kk'] ?>">
                                            <?= htmlspecialchars((string)($k['nama_kepala'] ?? '')) ?> <span class="text-muted">(<?= $k['kategori_ekonomi'] ?><?= $nonAktif ? ', '.$k['status_warga'] : '' ?>)</span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="submit" name="input_massal" class="btn btn-info w-100 fw-bold py-2">Simpan KK Tercentang</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card shadow-sm border-0 mb-3 mb-md-4">
                    <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
                        <span>Daftar KK Terdaftar di RT <?= htmlspecialchars((string)($rtSaya ?? '')) ?> (<?= count($daftarKK) ?> KK)</span>
                    </div>
                    <div class="card-body">
                        <input type="text" id="cariTabelKK" class="form-control form-control-sm mb-3" placeholder="Cari nama kepala keluarga / No. KK di RT <?= htmlspecialchars((string)($rtSaya ?? '')) ?>..." onkeyup="filterTabelKK()">
                        <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                            <table class="table table-sm table-bordered align-middle small mb-0" id="tabelKKRT">
                                <thead class="table-light">
                                    <tr><th>No. KK</th><th>Kepala Keluarga & Anggota</th><th>Ekonomi & Status</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($daftarKK)): ?>
                                        <tr><td colspan="3" class="text-center text-muted">Belum ada data KK di RT <?= htmlspecialchars((string)($rtSaya ?? '')) ?>. Silakan input lewat panel Admin.</td></tr>
                                    <?php else: foreach ($daftarKK as $k):
                                        $ang = $pdo->prepare("SELECT * FROM anggota_kk WHERE no_kk = ?");
                                        $ang->execute([$k['no_kk']]);
                                        $listAng = $ang->fetchAll();
                                        $badgeSt = $k['status_warga']=='Aktif'?'bg-success':($k['status_warga']=='Pindah'?'bg-warning text-dark':'bg-danger');
                                    ?>
                                        <tr class="baris-kk-rt">
                                            <td class="font-monospace"><?= $k['no_kk'] ?></td>
                                            <td>
                                                <b><?= htmlspecialchars((string)($k['nama_kepala'] ?? '')) ?></b> (<?= htmlspecialchars((string)($k['alamat'] ?? '')) ?>)
                                                <ul class="mb-0 ps-3 text-muted">
                                                    <?php foreach ($listAng as $a): ?>
                                                        <li><?= htmlspecialchars((string)($a['nama_lengkap'] ?? '')) ?> — <?= $a['hubungan'] ?> (NIK: <?= $a['nik'] ?>)</li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?= $k['kategori_ekonomi'] ?></span><br>
                                                <span class="badge <?= $badgeSt ?> mt-1"><?= $k['status_warga'] ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                        <span>Riwayat Pungutan (<?= namaBulan($bulanFilter) ?> <?= $tahunFilter ?>)</span>
                        <a href="cetak_musdus.php?rt=<?= $rtSaya ?>&bulan=<?= $bulanFilter ?>&tahun=<?= $tahunFilter ?>" target="_blank" class="btn btn-outline-dark btn-sm">Cetak Rekap RT</a>
                    </div>
                    <div class="card-body table-responsive p-2">
                        <table class="table table-sm table-bordered mb-0 small">
                            <thead class="table-light">
                                <tr><th>Kepala Keluarga</th><th>Tanggal</th><th>Nominal</th><th>Status Setor</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($daftarIuran)): ?>
                                    <tr><td colspan="4" class="text-center text-muted">Belum ada pungutan bulan ini.</td></tr>
                                <?php else: foreach ($daftarIuran as $ir): ?>
                                    <tr>
                                        <td><b><?= htmlspecialchars((string)($ir['nama_kepala'] ?? '')) ?></b><br><span class="text-muted"><?= $ir['no_kk'] ?></span></td>
                                        <td><?= date('d/m/Y', strtotime($ir['tanggal_bayar'])) ?></td>
                                        <td class="fw-bold"><?= rupiah($ir['nominal']) ?></td>
                                        <td><span class="badge bg-info text-dark"><?= $ir['status_setor'] ?></span></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
const semuaOpsiKK = Array.from(document.getElementById('selectKK')?.options || []).slice(1).map(opt => ({val:opt.value,txt:opt.text,dis:opt.disabled,nama:opt.dataset.nama||opt.text,kategori:opt.dataset.kategori||''}));
function pilihKK(item){
 const sel=document.getElementById('selectKK'),inp=document.getElementById('cariKKInput'),info=document.getElementById('infoTerpilihKK'),hasil=document.getElementById('hasilCariKK');
 if(!sel||!item) return; sel.value=item.val; if(inp) inp.value=item.nama;
 if(info) info.textContent='Terpilih: '+item.nama+' - No. KK '+item.val+(item.kategori?' - '+item.kategori:'');
 if(hasil) hasil.innerHTML='';
 const nom=document.querySelector('input[name="nominal"]');
 if(nom){ if(!nom.dataset.default) nom.dataset.default=nom.value; nom.value=/ekstrem/i.test(item.kategori)?0:nom.dataset.default; }
 sel.dispatchEvent(new Event('change',{bubbles:true}));
}
function filterKKDropdown(){
 const inp=document.getElementById('cariKKInput'); let hasil=document.getElementById('hasilCariKK'); if(!inp) return; if(!hasil){hasil=document.createElement('div');hasil.id='hasilCariKK';hasil.className='hasil-cari-kk';inp.after(hasil);}
 const sel=document.getElementById('selectKK'); const terpilih=semuaOpsiKK.find(o=>sel&&o.val===sel.value);
 if(terpilih&&inp.value!==terpilih.nama){ sel.value=''; const info=document.getElementById('infoTerpilihKK'); if(info) info.textContent=''; const nom=document.querySelector('input[name="nominal"]'); if(nom&&nom.dataset.default) nom.value=nom.dataset.default; }
 const q=inp.value.trim().toLowerCase();
 const cocok=semuaOpsiKK.filter(o=>!q||o.txt.toLowerCase().includes(q)||o.val.toLowerCase().includes(q));
 hasil.innerHTML='';
 if(!cocok.length){ hasil.innerHTML='<div class="hasil-cari-kosong">Tidak ada warga yang cocok. Periksa ejaan nama/No. KK.</div>'; return; }
 cocok.slice(0,20).forEach(o=>{ const b=document.createElement('button'); b.type='button'; b.textContent=o.txt; b.disabled=o.dis; b.onclick=()=>pilihKK(o); hasil.appendChild(b); });
}
document.getElementById('cariKKInput')?.addEventListener('input',filterKKDropdown);
document.getElementById('cariKKInput')?.addEventListener('focus',filterKKDropdown);
document.getElementById('cariMassal')?.addEventListener('input',filterMassal);
document.getElementById('selectKK')?.closest('form')?.addEventListener('submit',function(e){ if(!document.getElementById('selectKK').value){ e.preventDefault(); alert('Pilih warga dari hasil pencarian dulu.'); document.getElementById('cariKKInput')?.focus(); } });
function filterMassal() {
    const q = document.getElementById('cariMassal').value.toLowerCase();
    document.querySelectorAll('.item-massal').forEach(el => {
        el.style.display = el.dataset.nama.includes(q) ? '' : 'none';
    });
}

function centangSemuaMassal() {
    document.querySelectorAll('.chk-massal-aktif:not(:disabled)').forEach(chk => {
        if (chk.closest('.item-massal').style.display !== 'none') {
            chk.checked = true;
        }
    });
}

function filterTabelKK() {
    const q = document.getElementById('cariTabelKK').value.toLowerCase();
    document.querySelectorAll('.baris-kk-rt').forEach(tr => {
        tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
}
</script>
<?php include __DIR__.'/statistik_rt.php';?><footer style="text-align:center;padding:24px 16px;color:#456"><div><small><em>Created by Cyber 004</em></small></div></footer><script src="app.js?v=20261219l" defer></script><script src="shell.js?v=audit20261220"></script><?php include 'admin_shell.php'; include 'wa_float.php'; ?><script src="drawer.js?v=20261216menu53"></script></body>
</html>
