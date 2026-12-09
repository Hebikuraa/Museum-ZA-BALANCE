<?php
/* katalog.php: Ekstraksi Data Dinamis & Rendering Antarmuka (View Tier) */
require_once 'koneksi.php';
include "service/database.php";

$q        = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
$kat      = (isset($_GET['k']) && !is_array($_GET['k'])) ? (int)$_GET['k'] : 0;
$hal      = (isset($_GET['hal']) && !is_array($_GET['hal'])) ? max(1, (int)$_GET['hal']) : 1;
$tampilan = (isset($_GET['tampilan']) && is_string($_GET['tampilan']) && $_GET['tampilan'] === 'kartu') ? 'kartu' : 'tabel';
$urut     = (isset($_GET['urut']) && is_string($_GET['urut'])) ? $_GET['urut'] : 'terbaru';

$peta_urut = [
    'terbaru'    => 'k.tanggal_masuk DESC, k.id_koleksi DESC',
    'judul'      => 'k.judul_koleksi ASC, k.id_koleksi ASC',
    'tahun_baru' => 'k.tahun_perolehan DESC, k.id_koleksi DESC',
    'tahun_lama' => 'k.tahun_perolehan ASC, k.id_koleksi ASC',
];
if (!isset($peta_urut[$urut])) { $urut = 'terbaru'; }
$per = ($tampilan === 'tabel') ? 15 : 9;

function url_katalog(array $ubah = []) {
    global $q, $kat, $tampilan, $urut;
    $p = array_merge(['q' => $q, 'k' => $kat, 'hal' => 1, 'tampilan' => $tampilan, 'urut' => $urut], $ubah);
    $out = [];
    if ($p['q'] !== '')             { $out['q']        = $p['q']; }
    if ((int)$p['k'] > 0)           { $out['k']        = (int)$p['k']; }
    if ($p['tampilan'] === 'kartu') { $out['tampilan'] = 'kartu'; }
    if ($p['urut'] !== 'terbaru')   { $out['urut']     = $p['urut']; }
    if ((int)$p['hal'] > 1)         { $out['hal']      = (int)$p['hal']; }
    return 'katalog.php' . ($out ? '?' . http_build_query($out) : '');
}

/* Ambil daftar kategori beserta jumlah koleksi menggunakan mysqli_fetch_assoc */
$kategori = [];
$semua    = 0;
$nama_kat = '';
$sql_kat  = "SELECT c.id_kategori_koleksi, c.nama_kategori, COUNT(k.id_koleksi) AS jumlah
             FROM kategori_koleksi c
             LEFT JOIN koleksi_museum k ON k.id_kategori_koleksi = c.id_kategori_koleksi
             GROUP BY c.id_kategori_koleksi, c.nama_kategori
             ORDER BY c.nama_kategori ASC";
$res_kat  = mysqli_query($koneksi, $sql_kat);
while ($c = mysqli_fetch_assoc($res_kat)) {
    $kategori[] = $c;
    $semua += (int)$c['jumlah'];
    if ((int)$c['id_kategori_koleksi'] === $kat) {
        $nama_kat = $c['nama_kategori'];
    }
}

/* Susun klausa filter pencarian dan kategori menggunakan Prepared Statement */
$where  = [];
$types  = '';
$params = [];
if ($q !== '') {
    $like_param = '%' . addcslashes($q, '%_\\') . '%';
    $where[]    = "(k.judul_koleksi LIKE ? OR k.seniman LIKE ? OR k.deskripsi LIKE ? OR k.nomor_inventaris LIKE ? OR c.nama_kategori LIKE ? OR k.lokasi_koleksi LIKE ? OR c.lokasi_galeri LIKE ?)";
    $types     .= 'sssssss';
    for ($i_p = 0; $i_p < 7; $i_p++) {
        $params[] = $like_param;
    }
}
if ($kat > 0) {
    $where[]  = "k.id_kategori_koleksi = ?";
    $types   .= 'i';
    $params[] = (int)$kat;
}
$sqlW = $where ? ' WHERE ' . implode(' AND ', $where) : '';

/* Hitung total baris hasil filter untuk paginasi */
$stmt_hitung = mysqli_prepare($koneksi, 'SELECT COUNT(*) AS total' . DARI_KOLEKSI . $sqlW);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt_hitung, $types, ...$params);
}
mysqli_stmt_execute($stmt_hitung);
$res_hitung = mysqli_stmt_get_result($stmt_hitung);
$baris_tot  = $res_hitung ? mysqli_fetch_assoc($res_hitung) : null;
mysqli_stmt_close($stmt_hitung);

$total      = $baris_tot ? (int)$baris_tot['total'] : 0;
$jml_hal    = max(1, (int)ceil($total / $per));
$hal        = min($hal, $jml_hal);
$offset     = ($hal - 1) * $per;

/* Eksekusi kueri SELECT utama dari tabel koleksi_museum dan kategori_koleksi */
$sql_koleksi  = 'SELECT ' . KOLOM_KOLEKSI . DARI_KOLEKSI . $sqlW
              . ' ORDER BY ' . $peta_urut[$urut]
              . ' LIMIT ? OFFSET ?';
$stmt_koleksi = mysqli_prepare($koneksi, $sql_koleksi);
$types_sel    = $types . 'ii';
$params_sel   = array_merge($params, [(int)$per, (int)$offset]);
mysqli_stmt_bind_param($stmt_koleksi, $types_sel, ...$params_sel);
mysqli_stmt_execute($stmt_koleksi);
$result       = mysqli_stmt_get_result($stmt_koleksi);

$judul   = 'Katalog Koleksi';
$halaman = 'katalog';
include 'layout/header.php';
?>
<div class="wrap">
<aside aria-label="Filter koleksi">
 <a class="back" href="index.php">&larr; Kembali ke Beranda</a>
 <h2>Filter Kategori</h2>
 <ul>
  <li><a href="<?= h(url_katalog(['k' => 0])) ?>" class="<?= $kat === 0 ? 'aktif' : '' ?>"><span>Semua Koleksi</span><span class="jml"><?= $semua ?></span></a></li>
  <?php foreach ($kategori as $c): ?>
  <li><a href="<?= h(url_katalog(['k' => (int)$c['id_kategori_koleksi']])) ?>" class="<?= (int)$c['id_kategori_koleksi'] === $kat ? 'aktif' : '' ?>"><span><?= h($c['nama_kategori']) ?></span><span class="jml"><?= (int)$c['jumlah'] ?></span></a></li>
  <?php endforeach; ?>
 </ul>
 <h2>Mode Tampilan</h2>
 <ul>
  <li><a href="<?= h(url_katalog(['tampilan' => 'tabel'])) ?>" class="<?= $tampilan === 'tabel' ? 'aktif' : '' ?>"><span>Tabel Metadata</span></a></li>
  <li><a href="<?= h(url_katalog(['tampilan' => 'kartu'])) ?>" class="<?= $tampilan === 'kartu' ? 'aktif' : '' ?>"><span>Galeri Kartu</span></a></li>
 </ul>
 <?php if (bisa_kelola_koleksi()): ?>
 <h2>Kelola Koleksi</h2>
 <ul>
  <li><a href="tambah_koleksi.php"><span>+ Tambah Koleksi</span></a></li>
  <li><a href="hapus_koleksi.php"><span>Menu Hapus Koleksi</span></a></li>
 </ul>
 <?php endif; ?>
</aside>
<main id="konten">
 <div class="breadcrumb"><a href="index.php">Beranda</a> &gt; Katalog Koleksi</div>
 <h2>Katalog Koleksi Museum</h2>
 <div class="bar-katalog">
  <form class="search" action="katalog.php" role="search">
   <input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari judul, seniman, atau no. inventaris..." aria-label="Cari di katalog">
   <?php if ($kat > 0): ?><input type="hidden" name="k" value="<?= $kat ?>"><?php endif; ?>
   <?php if ($tampilan === 'kartu'): ?><input type="hidden" name="tampilan" value="kartu"><?php endif; ?>
   <?php if ($urut !== 'terbaru'): ?><input type="hidden" name="urut" value="<?= h($urut) ?>"><?php endif; ?>
   <button type="submit">Cari</button>
  </form>
  <div class="aksi-bar">
   <form action="katalog.php" method="get" aria-label="Urutkan koleksi">
    <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= h($q) ?>"><?php endif; ?>
    <?php if ($kat > 0): ?><input type="hidden" name="k" value="<?= $kat ?>"><?php endif; ?>
    <?php if ($tampilan === 'kartu'): ?><input type="hidden" name="tampilan" value="kartu"><?php endif; ?>
    <select class="urut-select" name="urut" aria-label="Urutkan berdasarkan" onchange="this.form.submit()">
     <option value="terbaru"<?= $urut === 'terbaru' ? ' selected' : '' ?>>Urut: Terbaru</option>
     <option value="judul"<?= $urut === 'judul' ? ' selected' : '' ?>>Urut: Judul A&ndash;Z</option>
     <option value="tahun_baru"<?= $urut === 'tahun_baru' ? ' selected' : '' ?>>Tahun Perolehan &darr;</option>
     <option value="tahun_lama"<?= $urut === 'tahun_lama' ? ' selected' : '' ?>>Tahun Perolehan &uarr;</option>
    </select>
   </form>
   <div class="saklar-tampilan" role="group" aria-label="Pilih tampilan katalog">
    <a href="<?= h(url_katalog(['tampilan' => 'tabel'])) ?>" class="<?= $tampilan === 'tabel' ? 'aktif' : '' ?>">Tabel</a>
    <a href="<?= h(url_katalog(['tampilan' => 'kartu'])) ?>" class="<?= $tampilan === 'kartu' ? 'aktif' : '' ?>">Kartu</a>
   </div>
   <?php if (bisa_kelola_koleksi()): ?>
   <a class="btn alt" href="tambah_koleksi.php">+ Tambah Koleksi</a>
   <a class="btn danger" href="hapus_koleksi.php">Menu Hapus</a>
   <?php endif; ?>
  </div>
 </div>
 <p class="note" aria-live="polite">Menampilkan <b><?= $total ?></b> koleksi<?= $q !== '' ? ' untuk pencarian &ldquo;' . h($q) . '&rdquo;' : '' ?><?= $nama_kat !== '' ? ' pada kategori <b>' . h($nama_kat) . '</b>' : '' ?>.</p>

 <?php if ($result && $total > 0): ?>
  <?php if ($tampilan === 'tabel'): ?>
  <div class="tabel-wrap">
   <table class="tabel-katalog">
    <thead>
     <tr>
      <th scope="col">No</th>
      <th scope="col">No. Inventaris</th>
      <th scope="col">Judul Koleksi</th>
      <th scope="col">Seniman</th>
      <th scope="col">Kategori &amp; Letak</th>
      <th scope="col">Tahun</th>
      <th scope="col">Aksi</th>
     </tr>
    </thead>
    <tbody>
     <?php
     $no = $offset + 1;
     while ($row = mysqli_fetch_assoc($result)):
         $mini = url_gambar($row['gambar']);
     ?>
     <tr>
      <td><?= $no++ ?></td>
      <td><code><?= h($row['nomor_inventaris']) ?></code></td>
      <td>
       <div class="sel-karya">
        <?php if ($mini): ?>
        <img class="mini-thumb" src="<?= h($mini) ?>" alt="" loading="lazy">
        <?php else: ?>
        <span class="mini-thumb huruf" style="--h:<?= warna_hue($row['judul_koleksi']) ?>" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($row['judul_koleksi'], 0, 1))) ?></span>
        <?php endif; ?>
        <div>
         <a class="tautan-judul" href="detail.php?id=<?= (int)$row['id_koleksi'] ?>"><?= h($row['judul_koleksi']) ?></a>
         <?php if (!empty($row['tahun_karya'])): ?><span class="sub-lokasi">Karya: <?= h($row['tahun_karya']) ?></span><?php endif; ?>
        </div>
       </div>
      </td>
      <td><?= h($row['seniman'] ? $row['seniman'] : '-') ?></td>
      <td>
       <span class="tag"><?= h($row['nama_kategori']) ?></span>
       <span class="sub-lokasi"><?= h($row['lokasi_galeri']) ?></span>
      </td>
      <td><?= h($row['tahun_perolehan'] ? $row['tahun_perolehan'] : '-') ?></td>
      <td class="aksi-tabel">
       <a class="btn-kecil alt" href="detail.php?id=<?= (int)$row['id_koleksi'] ?>">Detail</a>
       <?php if (bisa_kelola_koleksi()): ?>
       <a class="btn-kecil" href="koleksi_form.php?id=<?= (int)$row['id_koleksi'] ?>">Edit</a>
       <form class="form-inline" method="post" action="koleksi_hapus.php" data-judul="<?= h($row['judul_koleksi']) ?>" onsubmit="return confirm('Hapus permanen koleksi \x22' + this.getAttribute('data-judul') + '\x22 dari database MySQL?')">
        <input type="hidden" name="id" value="<?= (int)$row['id_koleksi'] ?>">
        <input type="hidden" name="kembali" value="<?= h(url_katalog(['hal' => $hal])) ?>">
        <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
        <button type="submit" class="btn-kecil danger">Hapus</button>
       </form>
       <?php endif; ?>
      </td>
     </tr>
     <?php endwhile; ?>
    </tbody>
   </table>
  </div>
  <?php else: ?>
  <div class="grid">
   <?php while ($row = mysqli_fetch_assoc($result)) { echo kartu_koleksi($row); } ?>
  </div>
  <?php endif; ?>

  <?php if ($jml_hal > 1): ?>
  <nav class="halaman" aria-label="Halaman katalog">
   <?php if ($hal > 1): ?><a href="<?= h(url_katalog(['hal' => $hal - 1])) ?>">&larr; Sebelumnya</a><?php endif; ?>
   <?php for ($i = 1; $i <= $jml_hal; $i++): ?>
   <a href="<?= h(url_katalog(['hal' => $i])) ?>"<?= $i === $hal ? ' class="aktif" aria-current="page"' : '' ?>><?= $i ?></a>
   <?php endfor; ?>
   <?php if ($hal < $jml_hal): ?><a href="<?= h(url_katalog(['hal' => $hal + 1])) ?>">Berikutnya &rarr;</a><?php endif; ?>
  </nav>
  <?php endif; ?>
 <?php else: ?>
  <div class="kosong">Tidak ada koleksi yang cocok dengan kriteria pencarian. <a class="tautan-judul" href="katalog.php">Reset filter katalog</a></div>
 <?php endif; ?>
</main>
</div>
<?php include 'layout/footer.php'; ?>
