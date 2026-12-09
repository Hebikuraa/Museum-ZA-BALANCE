<?php
// layout/header.php: <head>, unified sticky navbar, pencarian cepat, menu akun, dan flash notifikasi
require_once __DIR__ . '/../koneksi.php';
$judul      = isset($judul) ? $judul : 'Museum ZA Balance';
$halaman    = isset($halaman) ? $halaman : '';
$kelas_body = isset($kelas_body) ? $kelas_body : '';
$pg         = pengguna();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($judul) ?> — Museum ZA Balance</title>
<link rel="icon" type="image/png" href="logo_emblem.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body<?= $kelas_body !== '' ? ' class="' . h($kelas_body) . '"' : '' ?>>
<a class="skip" href="#konten">Lewati ke konten utama</a>
<header class="site-header">
 <div class="header-in">
  <a class="brand" href="index.php">
   <img class="logo-img" src="logo_emblem.png" alt="Logo Museum ZA Balance" width="46" height="46">
   <span class="brand-txt">
    <span class="brand-title">Museum ZA Balance</span>
    <span class="brand-sub">Digital Art &amp; Archive</span>
   </span>
  </a>

  <button class="nav-toggle" type="button" id="nav-toggle" aria-expanded="false" aria-controls="panel-nav" aria-label="Buka menu navigasi">
   <span></span><span></span><span></span>
  </button>

  <div class="panel-nav" id="panel-nav">
   <nav class="nav-utama" aria-label="Navigasi utama">
    <a href="index.php"<?= $halaman === 'home' ? ' aria-current="page"' : '' ?>>Beranda</a>
    <a href="katalog.php"<?= $halaman === 'katalog' ? ' aria-current="page"' : '' ?>>Katalog</a>
    <a href="layanan.php"<?= $halaman === 'layanan' ? ' aria-current="page"' : '' ?>>Reservasi Tur</a>
    <a href="about.php"<?= $halaman === 'about' ? ' aria-current="page"' : '' ?>>Tentang</a>
   </nav>

   <div class="header-aksi">
    <form class="search-top" action="katalog.php" role="search">
     <input type="search" name="q" value="<?= h((isset($_GET['q']) && is_string($_GET['q'])) ? $_GET['q'] : '') ?>" placeholder="Cari karya / seniman..." aria-label="Cari koleksi">
     <button type="submit" aria-label="Cari">Cari</button>
    </form>

    <div class="akun-grup">
     <?php if (bisa_kelola_koleksi()): ?>
     <a class="btn-nav emas<?= ($halaman === 'tambah_koleksi' || $halaman === 'koleksi_form') ? ' aktif' : '' ?>" href="tambah_koleksi.php">+ Koleksi</a>
     <a class="btn-nav bahaya<?= $halaman === 'hapus_koleksi' ? ' aktif' : '' ?>" href="hapus_koleksi.php">Hapus Koleksi</a>
     <?php endif; ?>

     <?php if ($pg): $peran_hdr = role_museum($pg); ?>
     <a class="profil-pill<?= $halaman === 'profil' ? ' aktif' : '' ?>" href="profil.php" title="Dashboard Profil — <?= h($pg['nama']) ?> (<?= h($peran_hdr) ?>)">
      <span class="profil-avatar" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($pg['nama'], 0, 1))) ?></span>
      <span class="profil-info">
       <span class="profil-nama"><?= h($pg['username']) ?></span>
       <span class="profil-peran"><?= h($peran_hdr) ?></span>
      </span>
     </a>
     <a class="btn-nav garis btn-keluar" href="logout.php">Keluar</a>
     <?php else: ?>
     <a class="btn-nav garis<?= $halaman === 'login' ? ' aktif' : '' ?>" href="login.php">Masuk</a>
     <a class="btn-nav emas<?= $halaman === 'formulir' ? ' aktif' : '' ?>" href="formulir.php">Daftar</a>
     <?php endif; ?>
    </div>
   </div>
  </div>
 </div>
</header>
<script>
(function(){
 var t=document.getElementById('nav-toggle'),p=document.getElementById('panel-nav');
 if(!t||!p)return;
 t.addEventListener('click',function(){
  var b=p.classList.toggle('buka');
  t.setAttribute('aria-expanded',b?'true':'false');
 });
})();
</script>
<?php if (isset($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
<div class="flash-luar">
 <div class="flash <?= h($f['jenis']) ?>" role="status">
  <span class="flash-isi"><?= h($f['teks']) ?></span>
  <button type="button" class="flash-tutup" onclick="this.closest('.flash-luar').remove()" aria-label="Tutup notifikasi">&times;</button>
 </div>
</div>
<?php endif; ?>
