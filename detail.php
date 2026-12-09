<?php
require 'koneksi.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$st = db()->prepare('SELECT ' . KOLOM_KOLEKSI . DARI_KOLEKSI . ' WHERE k.id_koleksi = :id');
$st->execute([':id' => $id]);
$r = $st->fetch();
if (!$r) { http_response_code(404); }

$sejenis = [];
$sebelum = null;
$sesudah = null;
if ($r) {
    $st2 = db()->prepare('SELECT ' . KOLOM_KOLEKSI . DARI_KOLEKSI . ' WHERE k.id_kategori_koleksi = :kat AND k.id_koleksi <> :id ORDER BY k.tanggal_masuk DESC LIMIT 3');
    $st2->execute([':kat' => (int)$r['id_kategori_koleksi'], ':id' => $id]);
    $sejenis = $st2->fetchAll();

    $stPrev = db()->prepare('SELECT id_koleksi, judul_koleksi FROM koleksi_museum WHERE id_koleksi < :id ORDER BY id_koleksi DESC LIMIT 1');
    $stPrev->execute([':id' => $id]);
    $sebelum = $stPrev->fetch();

    $stNext = db()->prepare('SELECT id_koleksi, judul_koleksi FROM koleksi_museum WHERE id_koleksi > :id ORDER BY id_koleksi ASC LIMIT 1');
    $stNext->execute([':id' => $id]);
    $sesudah = $stNext->fetch();
}

$judul = $r ? $r['judul_koleksi'] : 'Koleksi tidak ditemukan'; $halaman = 'katalog';
include 'layout/header.php';
?>
<div class="wrap">
<aside aria-label="Navigasi cepat">
 <a class="back" href="katalog.php">&larr; Kembali ke Katalog</a>
 <h2>Navigasi Cepat</h2>
 <ul>
  <li><a href="index.php"><span>Beranda Museum</span></a></li>
  <li><a href="katalog.php"><span>Tabel Katalog</span></a></li>
  <li><a href="katalog.php?tampilan=kartu"><span>Galeri Kartu</span></a></li>
  <?php if ($r): ?>
  <li><a href="katalog.php?k=<?= (int)$r['id_kategori_koleksi'] ?>"><span>Kategori <?= h($r['nama_kategori']) ?></span></a></li>
  <?php endif; ?>
 </ul>
 <?php if ($r && bisa_kelola_koleksi()): ?>
 <h2>Kelola Koleksi</h2>
 <ul>
  <li><a href="koleksi_form.php?id=<?= (int)$r['id_koleksi'] ?>"><span>Edit Koleksi Ini</span></a></li>
  <li><a href="tambah_koleksi.php"><span>+ Tambah Koleksi Baru</span></a></li>
  <li><a href="hapus_koleksi.php"><span>Menu Hapus Koleksi</span></a></li>
 </ul>
 <?php endif; ?>
</aside>
<main id="konten">
<?php if (!$r): ?>
 <div class="breadcrumb"><a href="index.php">Beranda</a> &gt; <a href="katalog.php">Katalog Koleksi</a> &gt; Tidak ditemukan</div>
 <h2>Koleksi Tidak Ditemukan</h2>
 <p>Tautan tidak valid atau rekaman koleksi sudah dihapus dari basis data.</p>
 <div class="actions"><a class="btn alt" href="katalog.php">&larr; Kembali ke Katalog</a></div>
<?php else: $img = url_gambar($r['gambar']); ?>
 <div class="breadcrumb"><a href="index.php">Beranda</a> &gt; <a href="katalog.php">Katalog Koleksi</a> &gt; <?= h($r['judul_koleksi']) ?></div>
 <div class="detail">
  <div>
   <div class="frame" id="frame">
    <?php if ($img): ?>
    <img id="gambar-utama" src="<?= h($img) ?>" alt="<?= h($r['judul_koleksi']) ?>" tabindex="0">
    <?php else: ?>
    <div class="ph art" style="--h:<?= warna_hue($r['judul_koleksi']) ?>" aria-hidden="true"><span><?= h(mb_strtoupper(mb_substr($r['judul_koleksi'], 0, 1))) ?></span></div>
    <?php endif; ?>
   </div>
   <p class="hint"><?= $img ? 'Klik gambar untuk pratinjau layar penuh' . (strpos((string)$r['gambar'], 'seed_') === 0 ? ' &middot; ilustrasi visual' : '') : 'Foto belum tersedia' ?></p>
  </div>
  <div>
   <span class="eyebrow"><?= h($r['nama_kategori']) ?> &middot; <?= h($r['lokasi_galeri']) ?></span>
   <h2><?= h($r['judul_koleksi']) ?></h2>
   <p class="sub"><?= h($r['seniman'] ? $r['seniman'] : 'Seniman tidak diketahui') ?><?= $r['tahun_karya'] ? ' (' . h($r['tahun_karya']) . ')' : '' ?></p>
   <p><?= $r['deskripsi'] ? nl2br(h($r['deskripsi'])) : 'Deskripsi kuratorial belum diisi.' ?></p>
  </div>
 </div>

 <h2>Informasi Koleksi</h2>
 <table>
  <tr><th scope="row">No. Inventaris</th><td><code><?= h($r['nomor_inventaris']) ?></code></td></tr>
  <tr><th scope="row">Judul Koleksi</th><td><?= h($r['judul_koleksi']) ?></td></tr>
  <tr><th scope="row">Seniman / Pencipta</th><td><?= h($r['seniman'] ?: '-') ?></td></tr>
  <tr><th scope="row">Tahun Karya</th><td><?= h($r['tahun_karya'] ?: '-') ?></td></tr>
  <tr><th scope="row">Tahun Perolehan</th><td><?= h($r['tahun_perolehan'] ?: '-') ?></td></tr>
  <tr><th scope="row">Kategori</th><td><?= h($r['nama_kategori']) ?></td></tr>
  <tr><th scope="row">Letak / Lokasi Koleksi</th><td><b><?= h($r['lokasi_galeri']) ?></b></td></tr>
  <tr><th scope="row">Tanggal Masuk Basis Data</th><td><?= h(date('d-m-Y H:i', strtotime($r['tanggal_masuk']))) ?> WIB</td></tr>
 </table>

 <div class="actions">
  <a class="btn alt" href="katalog.php">&larr; Kembali ke Katalog</a>
  <a class="btn ghost" href="index.php">Beranda</a>
  <?php if (bisa_kelola_koleksi()): ?>
  <a class="btn" href="koleksi_form.php?id=<?= (int)$r['id_koleksi'] ?>">Edit Koleksi</a>
  <form class="form-inline" method="post" action="koleksi_hapus.php" data-judul="<?= h($r['judul_koleksi']) ?>" onsubmit="return confirm('Hapus permanen koleksi \x22' + this.getAttribute('data-judul') + '\x22 dari database MySQL?')">
   <input type="hidden" name="id" value="<?= (int)$r['id_koleksi'] ?>">
   <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
   <button type="submit" class="btn danger">Hapus Koleksi</button>
  </form>
  <?php endif; ?>
 </div>

 <?php if ($sebelum || $sesudah): ?>
 <div class="nav-sebelum-sesudah">
  <?php if ($sebelum): ?>
  <a class="btn ghost" href="detail.php?id=<?= (int)$sebelum['id_koleksi'] ?>">&larr; <?= h(mb_strimwidth($sebelum['judul_koleksi'], 0, 32, '...')) ?></a>
  <?php else: ?><span></span><?php endif; ?>
  <?php if ($sesudah): ?>
  <a class="btn ghost" href="detail.php?id=<?= (int)$sesudah['id_koleksi'] ?>"><?= h(mb_strimwidth($sesudah['judul_koleksi'], 0, 32, '...')) ?> &rarr;</a>
  <?php endif; ?>
 </div>
 <?php endif; ?>

 <?php if ($sejenis): ?>
 <section style="margin-top:32px">
  <h2>Koleksi Sejenis (Kategori <?= h($r['nama_kategori']) ?>)</h2>
  <div class="grid">
   <?php foreach ($sejenis as $s) { echo kartu_koleksi($s); } ?>
  </div>
 </section>
 <?php endif; ?>

 <?php if ($img): ?>
 <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Pratinjau gambar layar penuh">
  <button type="button" class="lightbox-tutup" id="lb-tutup" aria-label="Tutup pratinjau">&times;</button>
  <img src="<?= h($img) ?>" alt="<?= h($r['judul_koleksi']) ?>">
  <div class="lightbox-cap"><?= h($r['judul_koleksi']) ?><?= $r['seniman'] ? ' &mdash; ' . h($r['seniman']) : '' ?></div>
 </div>
 <script>
 (function(){
  var im=document.getElementById('gambar-utama'),lb=document.getElementById('lightbox'),bt=document.getElementById('lb-tutup');
  if(!im||!lb)return;
  function buka(){lb.classList.add('buka');}
  function tutup(){lb.classList.remove('buka');}
  im.addEventListener('click',buka);
  im.addEventListener('keydown',function(e){if(e.key==='Enter')buka();});
  bt.addEventListener('click',tutup);
  lb.addEventListener('click',function(e){if(e.target===lb)tutup();});
  document.addEventListener('keydown',function(e){if(e.key==='Escape')tutup();});
 })();
 </script>
 <?php endif; ?>
<?php endif; ?>
</main>
</div>
<?php include 'layout/footer.php'; ?>
