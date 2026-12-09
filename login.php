<?php
require 'koneksi.php';
if (pengguna()) {
    pindah(!empty($_GET['lanjut']) && $_GET['lanjut'] === 'layanan' ? 'layanan.php' : 'profil.php');
}

$lanjut = '';
if (isset($_GET['lanjut']) && $_GET['lanjut'] === 'layanan') {
    $lanjut = 'layanan';
} elseif (isset($_POST['lanjut']) && $_POST['lanjut'] === 'layanan') {
    $lanjut = 'layanan';
}

$err  = [];
$akun = isset($_GET['akun']) ? trim((string)$_GET['akun']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $akun = isset($_POST['akun']) ? trim((string)$_POST['akun']) : '';
    $pw   = isset($_POST['password']) ? (string)$_POST['password'] : '';

    if (!preg_match('/^[A-Za-z0-9._@+\-]{3,100}$/', $akun) || $pw === '' || strlen($pw) > 32) {
        $err[] = 'Email/username atau kata sandi salah.';
    } else {
        $st = db()->prepare('SELECT id_anggota, username, email, nama_lengkap, kategori_anggota, lembaga_asal, password_hash, peran FROM anggota WHERE username = :a OR email = :b LIMIT 1');
        $st->execute([':a' => $akun, ':b' => $akun]);
        $u = $st->fetch();
        if ($u && password_verify($pw, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['pengguna'] = [
                'id'               => (int)$u['id_anggota'],
                'username'         => $u['username'],
                'email'            => $u['email'],
                'nama'             => $u['nama_lengkap'],
                'kategori_anggota' => $u['kategori_anggota'],
                'lembaga_asal'     => $u['lembaga_asal'],
                'peran'            => $u['peran'],
            ];
            $peran_label = role_museum($_SESSION['pengguna']);
            flash('ok', 'Hi, ' . $u['nama_lengkap'] . '! Selamat datang kembali di Dashboard Museum ZA Balance (' . $peran_label . ').');
            if ($lanjut === 'layanan' || !empty($_SESSION['draft_reservasi'])) {
                pindah('layanan.php');
            }
            pindah('profil.php');
        }
        $err[] = 'Email/username atau kata sandi salah. Belum punya akun? Silakan daftar terlebih dahulu.';
    }
}

$judul   = 'Masuk Akun';
$halaman = 'login';
include 'layout/header.php';
?>
<main id="konten" class="auth">
 <div class="breadcrumb"><a href="index.php">Beranda</a> &gt; Masuk</div>
 <h2>Masuk ke Akun Museum</h2>
 <p style="margin-top:-6px;margin-bottom:16px;color:var(--muted);font-size:0.92em">Masuk menggunakan akun yang telah terdaftar untuk mengakses Dashboard Profil, Tiket Tur, dan Bukti Pembayaran.</p>
 <?php if ($err): ?><div class="notis" style="margin-top:0;margin-bottom:16px"><?php foreach ($err as $m) { echo h($m); } ?></div><?php endif; ?>
 <form class="form" action="login.php<?= $lanjut !== '' ? '?lanjut=' . h($lanjut) : '' ?>" method="POST">
  <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
  <?php if ($lanjut !== ''): ?><input type="hidden" name="lanjut" value="<?= h($lanjut) ?>"><?php endif; ?>
  <div class="f">
   <label class="l" for="akun">Email atau Username <span class="req">*</span></label>
   <input type="text" id="akun" name="akun" required minlength="3" maxlength="100" pattern="[A-Za-z0-9._@+\-]{3,100}" placeholder="Masukkan email atau username" autocomplete="username" value="<?= h($akun) ?>" title="Masukkan username atau alamat email terdaftar">
  </div>
  <div class="f">
   <label class="l" for="pw">Kata sandi <span class="req">*</span></label>
   <input type="password" id="pw" name="password" required minlength="8" maxlength="32" placeholder="Masukkan kata sandi" autocomplete="current-password">
  </div>
  <div class="f baris-opsi-login">
   <label class="agree"><input type="checkbox" id="lihat"> Tampilkan kata sandi</label>
   <a class="tautan-lupa" href="lupa_sandi.php">Lupa kata sandi?</a>
  </div>
  <button type="submit" class="btn alt block">Masuk</button>
 </form>
 <p class="alt-link">Pengguna baru? <a href="formulir.php<?= $lanjut !== '' ? '?lanjut=' . h($lanjut) : '' ?>">Daftar akun terlebih dahulu</a></p>
 <p class="alt-link"><a href="index.php">&larr; Kembali ke Beranda</a></p>
</main>
<script>document.getElementById('lihat').addEventListener('change',function(){document.getElementById('pw').type=this.checked?'text':'password'});</script>
<?php include 'layout/footer.php'; ?>
