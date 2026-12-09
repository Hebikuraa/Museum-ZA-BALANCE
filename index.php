<?php
require 'koneksi.php';
$judul = 'Beranda'; $halaman = 'home'; $kelas_body = 'beranda';
$terbaru  = db()->query('SELECT ' . KOLOM_KOLEKSI . DARI_KOLEKSI . ' ORDER BY k.tanggal_masuk DESC, k.id_koleksi DESC LIMIT 6')->fetchAll();
$total    = (int)db()->query('SELECT COUNT(*) FROM koleksi_museum')->fetchColumn();
$kategori = db()->query('SELECT c.id_kategori_koleksi, c.nama_kategori, c.lokasi_galeri, COUNT(k.id_koleksi) AS jumlah
    FROM kategori_koleksi c LEFT JOIN koleksi_museum k ON k.id_kategori_koleksi = c.id_kategori_koleksi
    GROUP BY c.id_kategori_koleksi, c.nama_kategori, c.lokasi_galeri ORDER BY c.id_kategori_koleksi ASC')->fetchAll();
include 'layout/header.php';
?>
<section class="hero">
 <div class="hero-in">
  <div class="hero-txt">
   <?php if ($pg): ?>
   <div class="sapaan-beranda">
    <strong>Hi, <?= h($pg['nama']) ?>!</strong> Selamat datang kembali sebagai <b><?= h(role_museum($pg)) ?></b> &middot; <a href="profil.php">Buka Dashboard &rarr;</a>
   </div>
   <?php endif; ?>
   <span class="eyebrow">Repositori &amp; Pameran Digital GLAM</span>
   <h2>Keseimbangan seni klasik, modern &amp; teknologi digital</h2>
   <p>Jelajahi kurasi karya seni rupa dan arsip bersejarah Museum ZA Balance secara interaktif dengan pencatatan metadata standar lembaga budaya.</p>
   <div class="actions">
    <a class="btn alt" href="katalog.php">Jelajahi Katalog Koleksi &rarr;</a>
    <a class="btn ghost-hero" href="layanan.php">Reservasi Tur Pemandu</a>
   </div>
  </div>
  <figure class="gilt">
   <img src="gambar_koleksi.jpg" alt="Lukisan Mona Lisa karya Leonardo da Vinci">
   <figcaption>Mona Lisa &middot; Leonardo da Vinci (1503&ndash;1519)</figcaption>
  </figure>
 </div>
</section>

<main id="konten" class="beranda-main">
 <section class="stat-strip" aria-label="Ringkasan museum">
  <div class="stat-card">
   <span class="stat-angka"><?= $total ?> Karya</span>
   <span class="stat-label">Koleksi &amp; Arsip Terdigitalisasi</span>
  </div>
  <div class="stat-card">
   <span class="stat-angka"><?= count($kategori) ?> Ruang</span>
   <span class="stat-label">Kategori Kurasi Galeri</span>
  </div>
  <div class="stat-card">
   <span class="stat-angka">3 Sesi/Hari</span>
   <span class="stat-label">Layanan Tur Berpemandu</span>
  </div>
  <div class="stat-card">
   <span class="stat-angka">Standar GLAM</span>
   <span class="stat-label">Metadata Terstruktur &amp; Terbuka</span>
  </div>
 </section>

 <section class="seksi-beranda">
  <div class="kepala-seksi">
   <div>
    <h2>Jelajahi Berdasarkan Ruang Galeri</h2>
    <p>Pilih kategori koleksi untuk melihat daftar inventaris karya beserta lokasi ruang pamerannya.</p>
   </div>
   <a class="btn ghost" href="about.php">Profil Museum &rarr;</a>
  </div>
  <div class="kat-grid">
   <?php foreach ($kategori as $c): ?>
   <a class="kat-card" href="katalog.php?k=<?= (int)$c['id_kategori_koleksi'] ?>">
    <span class="kat-ikon" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($c['nama_kategori'], 0, 1))) ?></span>
    <h3><?= h($c['nama_kategori']) ?></h3>
    <p class="kat-lokasi"><?= h($c['lokasi_galeri']) ?></p>
    <span class="kat-jml"><?= (int)$c['jumlah'] ?> koleksi &rarr;</span>
   </a>
   <?php endforeach; ?>
  </div>
 </section>

 <section class="seksi-beranda">
  <div class="kepala-seksi">
   <div>
    <h2>Koleksi Terbaru di Basis Data</h2>
    <p>Enam akuisisi dan pencatatan karya paling mutakhir yang tersimpan pada sistem Museum ZA Balance.</p>
   </div>
   <a class="btn ghost" href="katalog.php?tampilan=kartu">Buka Galeri Kartu &rarr;</a>
  </div>
  <div class="grid">
   <?php foreach ($terbaru as $r) { echo kartu_koleksi($r); } ?>
  </div>
  <p class="lihat-semua">
   <a class="btn alt" href="katalog.php">Lihat Seluruh <?= $total ?> Koleksi di Katalog &rarr;</a>
  </p>
 </section>
</main>
<?php include 'layout/footer.php'; ?>
