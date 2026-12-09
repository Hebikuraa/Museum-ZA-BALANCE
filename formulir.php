<?php
require 'koneksi.php';
if (pengguna()) { pindah('profil.php'); }

$lanjut = '';
if (isset($_GET['lanjut']) && $_GET['lanjut'] === 'layanan') {
    $lanjut = 'layanan';
} elseif (isset($_POST['lanjut']) && $_POST['lanjut'] === 'layanan') {
    $lanjut = 'layanan';
}

$in = [
    'username' => '',
    'email'    => '',
    'nama'     => '',
    'lahir'    => '',
    'kategori' => 'Pelajar / Mahasiswa',
    'lembaga'  => '',
    'minat'    => [],
    'alasan'   => '',
];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $in['nama']     = isset($_POST['nama']) ? trim((string)$_POST['nama']) : '';
    $in['username'] = isset($_POST['username']) ? trim((string)$_POST['username']) : '';
    $in['email']    = isset($_POST['email']) ? trim((string)$_POST['email']) : '';
    $in['lahir']    = isset($_POST['lahir']) ? trim((string)$_POST['lahir']) : '';
    $pw             = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $pc             = isset($_POST['konfirmasi']) ? (string)$_POST['konfirmasi'] : '';
    $in['kategori'] = isset($_POST['kategori']) ? (string)$_POST['kategori'] : '';
    $in['lembaga']  = isset($_POST['lembaga']) ? (string)$_POST['lembaga'] : '';
    $in['minat']    = array_values(array_intersect(
        array_map('strval', (array)(isset($_POST['minat']) ? $_POST['minat'] : [])),
        ['Lukisan', 'Patung', 'Fotografi Sejarah', 'Arsip']
    ));
    $in['alasan']   = isset($_POST['alasan']) ? trim((string)$_POST['alasan']) : '';

    if (!preg_match("/^[\p{L} .'\-]{3,60}$/u", $in['nama'])) {
        $err[] = 'Nama tidak valid (huruf, spasi, titik, tanda hubung; 3-60 karakter).';
    }
    if (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $in['username'])) {
        $err[] = 'Username tidak valid (4-20 karakter: huruf, angka, garis bawah).';
    }
    if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL) || strlen($in['email']) > 100) {
        $err[] = 'Format email tidak valid (maksimal 100 karakter).';
    }
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,32}$/', $pw)) {
        $err[] = 'Kata sandi harus 8-32 karakter dan memuat kombinasi huruf serta angka.';
    }
    if ($pw !== $pc) {
        $err[] = 'Konfirmasi kata sandi tidak sama.';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $in['lahir']);
    if (!$dt || $dt->format('Y-m-d') !== $in['lahir'] || $dt > new DateTime()) {
        $err[] = 'Tanggal lahir tidak valid.';
    }
    if (!in_array($in['kategori'], ['Pelajar / Mahasiswa', 'Umum', 'Peneliti'], true)) {
        $err[] = 'Pilih kategori keanggotaan museum.';
    }
    $daftar_lembaga = ['Sekolah', 'Perguruan Tinggi', 'Lembaga Penelitian', 'Komunitas Seni', 'Perorangan / Umum'];
    if (!in_array($in['lembaga'], $daftar_lembaga, true)) {
        $err[] = 'Pilih lembaga asal.';
    }
    if (mb_strlen($in['alasan']) > 300) {
        $err[] = 'Alasan bergabung maksimal 300 karakter.';
    }
    if (($_POST['setuju'] ?? '') !== 'ya') {
        $err[] = 'Pernyataan kebenaran data harus disetujui.';
    }

    if (!$err) {
        try {
            $st = db()->prepare('INSERT INTO anggota (username, email, password_hash, nama_lengkap, tanggal_lahir, kategori_anggota, lembaga_asal, minat, alasan, peran)
                VALUES (:u, :e, :p, :n, :l, :k, :la, :m, :a, :pr)');
            $st->execute([
                ':u'  => $in['username'],
                ':e'  => $in['email'],
                ':p'  => password_hash($pw, PASSWORD_DEFAULT),
                ':n'  => $in['nama'],
                ':l'  => $in['lahir'],
                ':k'  => $in['kategori'],
                ':la' => $in['lembaga'],
                ':m'  => $in['minat'] ? implode(', ', $in['minat']) : null,
                ':a'  => $in['alasan'] !== '' ? $in['alasan'] : null,
                ':pr' => 'anggota',
            ]);
            $role_baru = role_museum(['peran' => 'anggota', 'kategori_anggota' => $in['kategori']]);
            flash('ok', 'Pendaftaran berhasil disimpan! Akun "' . $in['username'] . '" (' . $role_baru . ') siap digunakan. Silakan masuk dengan kata sandi Anda.');
            $q_login = ['akun' => $in['username']];
            if ($lanjut !== '') { $q_login['lanjut'] = $lanjut; }
            pindah('login.php?' . http_build_query($q_login));
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $err[] = 'Username atau email tersebut sudah terdaftar di database. Silakan gunakan yang lain atau langsung Login.';
            } else {
                throw $ex;
            }
        }
    }
}

$judul   = 'Daftar Akun Anggota';
$halaman = 'formulir';
include 'layout/header.php';
$daftar_lembaga_opsi = ['Sekolah', 'Perguruan Tinggi', 'Lembaga Penelitian', 'Komunitas Seni', 'Perorangan / Umum'];
?>
<div class="wrap">
<aside aria-label="Panduan pengisian">
 <a class="back" href="index.php">&larr; Kembali ke Beranda</a>
 <h2>Peran Anggota Museum</h2>
 <ul class="tips">
  <li><b>Anggota Pelajar</b>: Pelajar &amp; Mahasiswa</li>
  <li><b>Peneliti</b>: Akademisi &amp; Riset Arsip</li>
  <li><b>Sahabat Museum</b>: Pengunjung Umum</li>
 </ul>
 <h2>Pintasan</h2>
 <ul>
  <li><a href="login.php<?= $lanjut !== '' ? '?lanjut=' . h($lanjut) : '' ?>"><span>Sudah Punya Akun? Masuk</span></a></li>
  <li><a href="layanan.php"><span>Reservasi Tur Pemandu</span></a></li>
  <li><a href="katalog.php"><span>Lihat Katalog</span></a></li>
 </ul>
</aside>
<main id="konten">
 <div class="breadcrumb"><a href="index.php">Beranda</a> &gt; Daftar Anggota</div>
 <h2>Pendaftaran Akun Anggota Museum</h2>
 <p>Daftarkan akun Anda untuk mendapatkan <b>Role Keanggotaan Museum</b>, memesan <b>Reservasi Tur Pemandu</b>, serta menyimpan tiket dan riwayat struk pembayaran di <b>Dashboard Profil</b>.</p>

 <?php if ($err): ?>
 <div class="notis" style="margin-top:0"><b>Pendaftaran belum bisa diproses:</b><ul><?php foreach ($err as $m) { echo '<li>' . h($m) . '</li>'; } ?></ul></div>
 <?php endif; ?>

 <form class="form" action="formulir.php<?= $lanjut !== '' ? '?lanjut=' . h($lanjut) : '' ?>" method="POST">
  <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
  <?php if ($lanjut !== ''): ?><input type="hidden" name="lanjut" value="<?= h($lanjut) ?>"><?php endif; ?>

  <fieldset>
   <legend>1. Informasi Akun Login</legend>
   <div class="row">
    <div class="f">
     <label class="l" for="username">Username <span class="req">*</span> <em>4&ndash;20 karakter</em></label>
     <input type="text" id="username" name="username" required minlength="4" maxlength="20" pattern="[A-Za-z0-9_]{4,20}" placeholder="Contoh: budi_santoso" value="<?= h($in['username']) ?>" autocomplete="username" title="4-20 karakter: huruf, angka, dan garis bawah">
    </div>
    <div class="f">
     <label class="l" for="email">Email <span class="req">*</span> <em>bisa dipakai login</em></label>
     <input type="email" id="email" name="email" required maxlength="100" placeholder="nama@email.com" value="<?= h($in['email']) ?>" autocomplete="email">
    </div>
   </div>
   <div class="row">
    <div class="f">
     <label class="l" for="password">Kata sandi <span class="req">*</span> <em>8&ndash;32 karakter, huruf &amp; angka</em></label>
     <input type="password" id="password" name="password" required minlength="8" maxlength="32" pattern="(?=.*[A-Za-z])(?=.*\d).{8,32}" placeholder="Minimal 8 karakter huruf &amp; angka" autocomplete="new-password" title="8-32 karakter, minimal memuat huruf dan angka">
    </div>
    <div class="f">
     <label class="l" for="konfirmasi">Konfirmasi kata sandi <span class="req">*</span></label>
     <input type="password" id="konfirmasi" name="konfirmasi" required minlength="8" maxlength="32" placeholder="Ulangi kata sandi" autocomplete="new-password">
    </div>
   </div>
   <div class="f">
    <label class="agree"><input type="checkbox" id="lihat-daftar"> Tampilkan kata sandi</label>
   </div>
  </fieldset>

  <fieldset>
   <legend>2. Data Pribadi</legend>
   <div class="row">
    <div class="f">
     <label class="l" for="nama">Nama lengkap <span class="req">*</span></label>
     <input type="text" id="nama" name="nama" required minlength="3" maxlength="60" pattern="[A-Za-z .'\-]{3,60}" placeholder="Contoh: Budi Santoso" value="<?= h($in['nama']) ?>" autocomplete="name" title="Huruf, spasi, titik, tanda hubung, dan apostrof (3-60 karakter)">
    </div>
    <div class="f">
     <label class="l" for="lahir">Tanggal lahir <span class="req">*</span></label>
     <input type="date" id="lahir" name="lahir" required min="1920-01-01" value="<?= h($in['lahir']) ?>">
    </div>
   </div>
  </fieldset>

  <fieldset>
   <legend>3. Kategori &amp; Role Keanggotaan Museum</legend>
   <div class="f">
    <span class="l" id="lbl-kat">Pilih kategori keanggotaan <span class="req">*</span> <em>menentukan Role pada profil Anda</em></span>
    <div class="choices" role="radiogroup" aria-labelledby="lbl-kat">
     <label><input type="radio" name="kategori" value="Pelajar / Mahasiswa"<?= $in['kategori'] === 'Pelajar / Mahasiswa' ? ' checked' : '' ?> required> Pelajar / Mahasiswa (Anggota Pelajar)</label>
     <label><input type="radio" name="kategori" value="Umum"<?= $in['kategori'] === 'Umum' ? ' checked' : '' ?>> Umum (Sahabat Museum)</label>
     <label><input type="radio" name="kategori" value="Peneliti"<?= $in['kategori'] === 'Peneliti' ? ' checked' : '' ?>> Peneliti</label>
    </div>
   </div>
   <div class="f">
    <label class="l" for="lembaga">Lembaga / Instansi asal <span class="req">*</span></label>
    <select id="lembaga" name="lembaga" required>
     <option value="">-- Pilih lembaga asal --</option>
     <?php foreach ($daftar_lembaga_opsi as $lb): ?>
     <option value="<?= h($lb) ?>"<?= $in['lembaga'] === $lb ? ' selected' : '' ?>><?= h($lb) ?></option>
     <?php endforeach; ?>
    </select>
   </div>
  </fieldset>

  <fieldset>
   <legend>4. Minat Koleksi</legend>
   <div class="f">
    <span class="l" id="lbl-minat">Pilih satu atau lebih (opsional)</span>
    <div class="choices" role="group" aria-labelledby="lbl-minat">
     <?php foreach (['Lukisan', 'Patung', 'Fotografi Sejarah', 'Arsip'] as $mn): ?>
     <label><input type="checkbox" name="minat[]" value="<?= h($mn) ?>"<?= in_array($mn, $in['minat'], true) ? ' checked' : '' ?>> <?= h($mn) ?></label>
     <?php endforeach; ?>
    </div>
   </div>
   <div class="f">
    <label class="l" for="alasan">Alasan bergabung (opsional)</label>
    <textarea id="alasan" name="alasan" rows="3" maxlength="300" placeholder="Ceritakan singkat ketertarikan Anda pada koleksi museum (maks. 300 karakter)"><?= h($in['alasan']) ?></textarea>
   </div>
   <div class="f">
    <label class="agree"><input type="checkbox" name="setuju" value="ya" required> Saya menyatakan data pendaftaran di atas benar. <span class="req">*</span></label>
   </div>
  </fieldset>

  <div class="actions">
   <button type="submit" class="btn alt">Daftar &amp; Simpan Akun</button>
   <a class="btn ghost" href="login.php<?= $lanjut !== '' ? '?lanjut=' . h($lanjut) : '' ?>">Ke Halaman Login</a>
  </div>
 </form>
 <p class="alt-link">Sudah punya akun? <a href="login.php<?= $lanjut !== '' ? '?lanjut=' . h($lanjut) : '' ?>">Masuk di sini</a></p>
</main>
</div>
<script>
document.getElementById('lahir').max=new Date().toISOString().slice(0,10);
var p=document.getElementById('password'),c=document.getElementById('konfirmasi'),ld=document.getElementById('lihat-daftar');
function cek(){c.setCustomValidity(c.value&&c.value!==p.value?'Kata sandi tidak sama':'')}
p.addEventListener('input',cek);c.addEventListener('input',cek);
if(ld){ld.addEventListener('change',function(){var t=this.checked?'text':'password';p.type=t;c.type=t;});}
</script>
<?php include 'layout/footer.php'; ?>
