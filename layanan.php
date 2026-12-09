<?php
/* layanan.php: Formulir Reservasi Tur Pemandu -> Lanjut ke Halaman Pembayaran & Dashboard Profil */
require_once 'koneksi.php';
require_once 'service/reservasi_helper.php';

$pg_aktif           = pengguna();
$tarif              = daftar_tarif_tur();
$diskon             = daftar_diskon_tur();
$sesi               = daftar_sesi_tur();
$kategori_diizinkan = kategori_tur_diizinkan($pg_aktif);

$nama_pemesan   = $pg_aktif ? $pg_aktif['nama'] : '';
$jenis          = 'Tur Seni Klasik';
$kategori       = kategori_tur_default($pg_aktif);
$sesi_pilih     = $sesi[0];
$jumlah_peserta = max(10, minimum_peserta_kategori($kategori));
$tgl_kunjungan  = tanggal_kunjungan_default();
$info_draft     = false;
$info_sesuai_role = '';

if (!empty($_SESSION['draft_reservasi']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $dr = $_SESSION['draft_reservasi'];
    unset($_SESSION['draft_reservasi']);
    $nama_pemesan   = $dr['nama'] !== '' ? $dr['nama'] : $nama_pemesan;
    $jenis          = isset($tarif[$dr['jenis']]) ? $dr['jenis'] : $jenis;
    $kat_draft      = isset($diskon[$dr['kategori']]) ? $dr['kategori'] : $kategori;
    if ($pg_aktif && !in_array($kat_draft, $kategori_diizinkan, true)) {
        $kategori = kategori_tur_default($pg_aktif);
        $info_sesuai_role = 'Pilihan kategori "' . $kat_draft . '" pada draf Anda disesuaikan otomatis ke "' . $kategori
            . '" sesuai hak akses role akun Anda (' . role_museum($pg_aktif) . ' · ' . ($pg_aktif['lembaga_asal'] ?? 'Umum') . ').';
    } else {
        $kategori = $kat_draft;
    }
    $sesi_pilih     = in_array($dr['sesi'], $sesi, true) ? $dr['sesi'] : $sesi_pilih;
    $jumlah_peserta = max(minimum_peserta_kategori($kategori), min(MAKS_PESERTA, (int)$dr['peserta']));
    $tgl_kunjungan  = (tgl_valid($dr['tanggal']) && !adalah_hari_tutup($dr['tanggal'])) ? $dr['tanggal'] : $tgl_kunjungan;
    $info_draft     = true;
}

$err   = [];
$hasil = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $nama_pemesan  = (isset($_POST['nama']) && is_string($_POST['nama'])) ? trim($_POST['nama']) : '';
    $jenis         = (isset($_POST['jenis']) && is_string($_POST['jenis'])) ? $_POST['jenis'] : '';
    $kategori      = (isset($_POST['kategori']) && is_string($_POST['kategori'])) ? $_POST['kategori'] : '';
    $sesi_pilih    = (isset($_POST['sesi']) && is_string($_POST['sesi'])) ? $_POST['sesi'] : '';
    $tgl_kunjungan = (isset($_POST['tanggal']) && is_string($_POST['tanggal'])) ? $_POST['tanggal'] : '';
    $p = filter_var($_POST['peserta'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);

    if (!preg_match("/^[\p{L} .'\-]{3,60}$/u", $nama_pemesan)) {
        $err[] = 'Nama tidak valid (huruf, spasi, titik, tanda hubung; 3-60 karakter).';
    }
    if (!isset($tarif[$jenis])) {
        $err[] = 'Pilih jenis tur yang valid.';
    }
    if (!isset($diskon[$kategori])) {
        $err[] = 'Pilih kategori pemesan yang valid.';
        $kategori = kategori_tur_default($pg_aktif);
    } elseif ($pg_aktif && !in_array($kategori, $kategori_diizinkan, true)) {
        $err[] = 'Kategori pemesan "' . $kategori . '" tidak tersedia untuk role akun Anda ('
               . role_museum($pg_aktif) . ' · ' . ($pg_aktif['lembaga_asal'] ?? 'Umum')
               . '). ' . alasan_terkunci_kategori($kategori) . '.';
        $kategori = kategori_tur_default($pg_aktif);
    }

    if (!in_array($sesi_pilih, $sesi, true)) {
        $err[] = 'Pilih sesi kunjungan yang valid.';
    }

    $min_kat = minimum_peserta_kategori($kategori);
    if ($p === false) {
        $err[] = 'Jumlah peserta harus berupa angka ' . $min_kat . ' hingga ' . MAKS_PESERTA . ' orang.';
    } else {
        $jumlah_peserta = $p;
        if ($jumlah_peserta < $min_kat || $jumlah_peserta > MAKS_PESERTA) {
            $err[] = 'Untuk kategori ' . $kategori . ', jumlah peserta wajib antara ' . $min_kat . ' hingga ' . MAKS_PESERTA . ' orang.';
        }
    }

    if (!tgl_valid($tgl_kunjungan)) {
        $err[] = 'Tanggal kunjungan tidak valid.';
    } elseif ($tgl_kunjungan < date('Y-m-d')) {
        $err[] = 'Tanggal kunjungan tidak boleh sebelum hari ini.';
    } elseif (adalah_hari_tutup($tgl_kunjungan)) {
        $err[] = 'Museum ZA Balance tutup setiap hari Senin. Silakan pilih hari Selasa hingga Minggu (09.00–17.00 WIB).';
    }

    if (!$err) {
        $hasil = hitung_reservasi($tgl_kunjungan, $jenis, $kategori, $jumlah_peserta);
        if ($hasil['diterima']) {
            if (!$pg_aktif) {
                $_SESSION['draft_reservasi'] = [
                    'nama'     => $nama_pemesan,
                    'jenis'    => $jenis,
                    'kategori' => $kategori,
                    'sesi'     => $sesi_pilih,
                    'peserta'  => $jumlah_peserta,
                    'tanggal'  => $tgl_kunjungan,
                ];
                flash('ok', 'Data reservasi Anda disimpan sementara. Silakan Masuk atau Daftar akun terlebih dahulu agar pembayaran & tiket otomatis masuk ke Dashboard Profil Anda.');
                pindah('login.php?lanjut=layanan');
            }

            $kode_booking = buat_kode_booking();
            $ins = db()->prepare("INSERT INTO reservasi_tur
                (id_anggota, kode_booking, nama_pemesan, jenis_tur, kategori_pemesan, sesi_kunjungan, tanggal_kunjungan,
                 jumlah_peserta, jumlah_pemandu, harga_dasar, biaya_tambahan, persen_diskon, nominal_diskon, total_bayar, status_bayar)
                VALUES (:ida, :kb, :nm, :jt, :kp, :sk, :tk, :jp, :jpd, :hd, :bt, :pd, :nd, :tb, 'menunggu')");
            $ins->execute([
                ':ida' => (int)$pg_aktif['id'],
                ':kb'  => $kode_booking,
                ':nm'  => $nama_pemesan,
                ':jt'  => $jenis,
                ':kp'  => $kategori,
                ':sk'  => $sesi_pilih,
                ':tk'  => $tgl_kunjungan,
                ':jp'  => $jumlah_peserta,
                ':jpd' => $hasil['pemandu'],
                ':hd'  => $hasil['dasar'],
                ':bt'  => $hasil['tambahan'],
                ':pd'  => $hasil['persen'],
                ':nd'  => $hasil['potongan'],
                ':tb'  => $hasil['total'],
            ]);
            $id_baru = (int)db()->lastInsertId();
            pindah('pembayaran.php?id=' . $id_baru);
        }
    }
}

$peta_syarat = [];
$peta_min    = [];
foreach (array_keys($diskon) as $k_item) {
    $peta_syarat[$k_item] = syarat_verifikasi_kategori($k_item);
    $peta_min[$k_item]    = minimum_peserta_kategori($k_item);
}

$judul   = 'Reservasi Tur Pemandu';
$halaman = 'layanan';
include 'layout/header.php';
?>
<div class="wrap">
<aside aria-label="Aturan tarif">
 <a class="back" href="index.php">&larr; Kembali ke Beranda</a>
 <h2>Aturan Tarif &amp; Kuota</h2>
 <ul class="tips">
  <?php foreach ($tarif as $j => $t): ?>
  <li><?= h($j) ?>: <b><?= h(rupiah($t)) ?></b></li>
  <?php endforeach; ?>
  <?php foreach ($diskon as $k => $d): ?>
  <li>Diskon <?= h($k) ?>: <b><?= $d ?>%</b><?= $k === 'Rombongan Sekolah' ? ' <em>(min. ' . MIN_PESERTA_SEKOLAH . ' org)</em>' : '' ?></li>
  <?php endforeach; ?>
  <li>Kuota umum: <b><?= MIN_PESERTA ?>&ndash;<?= MAKS_PESERTA ?> peserta</b></li>
  <li>Rasio: <b>1 pemandu / <?= KAPASITAS_PEMANDU ?> org</b></li>
  <li>Jadwal buka: <b>Selasa&ndash;Minggu</b> <em>(Senin tutup)</em></li>
  <li>Akhir pekan: <b>+<?= TAMBAHAN_AKHIR_PEKAN ?>%</b></li>
  <li>Rombongan &ge; <?= ROMBONGAN_MIN ?>: <b>diskon +<?= DISKON_ROMBONGAN ?>%</b></li>
 </ul>
 <?php if ($pg_aktif): ?>
 <h2>Tiket Anda</h2>
 <ul>
  <li><a href="profil.php#tiket-saya"><span>Buka Tiket di Dashboard</span></a></li>
  <li><a href="profil.php#riwayat-pembayaran"><span>Riwayat &amp; Struk Bayar</span></a></li>
 </ul>
 <?php endif; ?>
</aside>

<main id="konten">
 <div class="breadcrumb"><a href="index.php">Beranda</a> &gt; Reservasi Tur</div>

 <div class="alur-langkah" aria-label="Tahapan reservasi">
  <div class="langkah aktif"><span>1</span> Isi Reservasi</div>
  <div class="langkah"><span>2</span> Pembayaran</div>
  <div class="langkah"><span>3</span> Tiket &amp; Struk di Profil</div>
 </div>

 <h2>Reservasi Tur Pemandu</h2>
 <p>Pesan kunjungan tur berpemandu kurator Museum ZA Balance. Setelah mengisi jadwal dan menekan <b>Lanjut ke Pembayaran</b>, pilih metode pembayaran untuk menerbitkan <b>Tiket Resmi</b> dan <b>Struk</b> di <b>Dashboard Profil</b> Anda.</p>

 <?php if ($info_sesuai_role !== ''): ?>
 <div class="notis" style="margin-top:0;margin-bottom:14px">
  <b>Penyesuaian Hak Akses Role:</b> <?= h($info_sesuai_role) ?>
 </div>
 <?php endif; ?>

 <?php if ($info_draft): ?>
 <div class="info-akun-tur ok">
  Pilihan reservasi Anda telah dimuat kembali ke formulir di bawah. Silakan periksa kembali lalu klik <b>Lanjut ke Pembayaran &rarr;</b> untuk melanjutkan transaksi.
 </div>
 <?php elseif (!$pg_aktif): ?>
 <div class="info-akun-tur">
  Silakan <a href="login.php?lanjut=layanan"><b>Login</b></a> atau <a href="formulir.php?lanjut=layanan"><b>Daftar</b></a> terlebih dahulu untuk melanjutkan pembayaran. <em>Catatan: pilihan diskon khusus (Mahasiswa/Komunitas, Peneliti, Rombongan Sekolah) mengikuti role akun Anda saat login.</em>
 </div>
 <?php else: ?>
 <div class="info-akun-tur ok">
  Terhubung sebagai <b><?= h($pg_aktif['nama']) ?></b> (<b><?= h(role_museum($pg_aktif)) ?></b> &middot; <?= h($pg_aktif['lembaga_asal'] ?? 'Umum') ?>) &mdash; hak diskon kategori pemesan disesuaikan otomatis dengan role akun Anda.
 </div>
 <?php endif; ?>

 <?php if ($err): ?>
 <div class="notis" style="margin-top:0;margin-bottom:16px"><b>Data belum valid:</b><ul><?php foreach ($err as $m) { echo '<li>' . h($m) . '</li>'; } ?></ul></div>
 <?php elseif ($hasil && !$hasil['diterima']): ?>
 <div class="notis" style="margin-top:0;margin-bottom:16px"><b>Reservasi ditolak.</b> <?= h($hasil['status']) ?>.</div>
 <?php endif; ?>

 <form class="form" id="form-tur" action="layanan.php" method="POST">
  <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
  <div class="f">
   <label class="l" for="nama">Nama Pemesan / Koordinator Rombongan <span class="req">*</span></label>
   <input type="text" id="nama" name="nama" required minlength="3" maxlength="60" pattern="[A-Za-z .'\-]{3,60}" placeholder="Contoh: Budi Santoso" value="<?= h($nama_pemesan) ?>">
  </div>
  <div class="row">
   <div class="f">
    <label class="l" for="jenis">Jenis Tur <span class="req">*</span></label>
    <select id="jenis" name="jenis" required>
     <?php foreach (array_keys($tarif) as $j): ?>
     <option<?= $j === $jenis ? ' selected' : '' ?>><?= h($j) ?></option>
     <?php endforeach; ?>
    </select>
   </div>
   <div class="f">
    <label class="l" for="sesi">Sesi Kunjungan <span class="req">*</span></label>
    <select id="sesi" name="sesi" required>
     <?php foreach ($sesi as $s): ?>
     <option<?= $s === $sesi_pilih ? ' selected' : '' ?>><?= h($s) ?></option>
     <?php endforeach; ?>
    </select>
   </div>
  </div>
  <div class="f">
   <span class="l" id="lbl-kat">Kategori Pemesan <span class="req">*</span> <em>mengikuti hak akses role akun</em></span>
   <div class="choices choices-role" role="radiogroup" aria-labelledby="lbl-kat">
    <?php foreach ($diskon as $k => $pct_d):
        $boleh = in_array($k, $kategori_diizinkan, true);
        $alasan_kunci = !$boleh ? alasan_terkunci_kategori($k) : '';
        $min_k = minimum_peserta_kategori($k);
    ?>
    <label class="<?= !$boleh ? 'opsi-terkunci' : '' ?>"<?= !$boleh ? ' title="' . h($alasan_kunci) . '" aria-disabled="true"' : '' ?>>
     <input type="radio" name="kategori" value="<?= h($k) ?>"<?= ($boleh && $k === $kategori) ? ' checked' : '' ?><?= !$boleh ? ' disabled' : ' required' ?>>
     <span class="opsi-teks">
      <span><?= h($k) ?></span>
      <?php if ($pct_d > 0): ?>
      <span class="badge-diskon">-<?= (int)$pct_d ?>%<?= $min_k > MIN_PESERTA ? ' · min ' . $min_k . ' org' : '' ?></span>
      <?php endif; ?>
      <?php if (!$boleh): ?>
      <span class="badge-kunci">&#128274; <?= h($alasan_kunci) ?></span>
      <?php endif; ?>
     </span>
    </label>
    <?php endforeach; ?>
   </div>
   <div class="catatan-verifikasi" id="info-verifikasi-loket" style="<?= syarat_verifikasi_kategori($kategori) === '' ? 'display:none' : '' ?>" aria-live="polite">
    <b>Verifikasi Loket:</b> <span id="teks-verifikasi-loket"><?= h(syarat_verifikasi_kategori($kategori)) ?></span>
   </div>
  </div>
  <div class="row">
   <div class="f">
    <label class="l" for="peserta">Jumlah Peserta <span class="req">*</span> <em id="hint-kuota"><?= minimum_peserta_kategori($kategori) ?>&ndash;<?= MAKS_PESERTA ?> orang</em></label>
    <input type="number" id="peserta" name="peserta" required min="<?= minimum_peserta_kategori($kategori) ?>" max="<?= MAKS_PESERTA ?>" value="<?= h($jumlah_peserta) ?>">
   </div>
   <div class="f">
    <label class="l" for="tanggal">Tanggal Kunjungan <span class="req">*</span> <em>Selasa&ndash;Minggu (Senin tutup)</em></label>
    <input type="date" id="tanggal" name="tanggal" required min="<?= date('Y-m-d') ?>" value="<?= h($tgl_kunjungan) ?>">
   </div>
  </div>

  <div class="estimasi-box" id="estimasi-box" aria-live="polite">
   <div>
    <strong id="est-judul">Estimasi Biaya Real-Time</strong>
    <small id="est-rincian">Memuat perhitungan...</small>
   </div>
   <div class="estimasi-total" id="est-total">-</div>
  </div>

  <div class="actions" style="margin-top:20px">
   <button type="submit" class="btn alt" id="btn-lanjut-bayar">Lanjut ke Pembayaran &rarr;</button>
   <?php if ($pg_aktif): ?>
   <a class="btn ghost" href="profil.php">Lihat Tiket Saya</a>
   <?php else: ?>
   <a class="btn ghost" href="index.php">Batal</a>
   <?php endif; ?>
  </div>
 </form>
</main>
</div>
<script>
(function(){
 var tarif=<?= json_encode($tarif) ?>,
     diskon=<?= json_encode($diskon) ?>,
     syarat=<?= json_encode($peta_syarat) ?>,
     minKat=<?= json_encode($peta_min) ?>;
 var f=document.getElementById('form-tur'),
     elR=document.getElementById('est-rincian'),
     elT=document.getElementById('est-total'),
     elP=document.getElementById('peserta'),
     elHint=document.getElementById('hint-kuota'),
     elTgl=document.getElementById('tanggal'),
     elBoxVer=document.getElementById('info-verifikasi-loket'),
     elTxtVer=document.getElementById('teks-verifikasi-loket'),
     btnSub=document.getElementById('btn-lanjut-bayar');

 function rp(n){return 'Rp '+Math.round(n).toLocaleString('id-ID');}

 function hitung(){
  var j=document.getElementById('jenis').value,
      rk=f.querySelector('input[name="kategori"]:checked'),
      k=rk?rk.value:'Umum',
      minP=minKat[k]||5,
      p=parseInt(elP.value||'0',10),
      t=elTgl.value;

  elP.min=minP;
  if(elHint){
   elHint.textContent=minP+'–30 orang'+(minP>5?' (khusus '+k+')':'');
  }

  var msgVer=syarat[k]||'';
  if(elBoxVer && elTxtVer){
   elBoxVer.style.display=msgVer?'block':'none';
   elTxtVer.textContent=msgVer;
  }

  var d=t?new Date(t+'T00:00:00'):new Date(), day=d.getDay();
  if(t && day===1){
   elTgl.setCustomValidity('Museum ZA Balance tutup setiap hari Senin. Pilih hari Selasa hingga Minggu.');
   elR.textContent='Museum tutup setiap hari Senin. Silakan pilih tanggal kunjungan antara hari Selasa hingga Minggu (09.00–17.00 WIB).';
   elT.textContent='Tutup (Senin)';
   if(btnSub) btnSub.disabled=true;
   return;
  } else {
   elTgl.setCustomValidity('');
   if(btnSub) btnSub.disabled=false;
  }

  if(p<minP||p>30){
   elR.textContent='Kuota peserta kategori '+k+' wajib antara '+minP+' hingga 30 orang per reservasi.';
   elT.textContent='Di Luar Kuota';
   return;
  }

  var wk=(day===0||day===6);
  var dasar=p*(tarif[j]||25000), tam=wk?dasar*0.2:0, pct=(diskon[k]||0)+(p>=20?10:0);
  var sub=dasar+tam, tot=sub-(sub*pct/100), pmd=Math.ceil(p/15);
  elR.textContent=p+' peserta · '+pmd+' pemandu · '+(wk?'Akhir pekan (+20%)':'Hari biasa')+' · Diskon '+pct+'%';
  elT.textContent=rp(tot);
 }
 f.addEventListener('input',hitung);
 f.addEventListener('change',hitung);
 hitung();
})();
</script>
<?php include 'layout/footer.php'; ?>
