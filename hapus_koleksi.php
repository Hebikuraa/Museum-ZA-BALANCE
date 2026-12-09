<?php
/* hapus_koleksi.php: Menu Kelola & Hapus Data Koleksi (Metode POST + DELETE MySQL) */
require_once 'koneksi.php';
include "service/database.php";

/* Proteksi sesi: hanya Kurator Museum atau Admin Sistem yang dapat menghapus koleksi */
wajib_kelola_koleksi();

/* Proses permintaan penghapusan (satuan maupun terpilih/massal) via POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();

    $ids_mentah = [];
    if (isset($_POST['id_terpilih']) && is_array($_POST['id_terpilih'])) {
        $ids_mentah = $_POST['id_terpilih'];
    } elseif (isset($_POST['id_hapus'])) {
        $ids_mentah = [$_POST['id_hapus']];
    }

    $ids = [];
    foreach ($ids_mentah as $v) {
        $id_bersih = (int)$v;
        if ($id_bersih > 0) {
            $ids[$id_bersih] = $id_bersih;
        }
    }
    $ids = array_values($ids);

    if (!$ids) {
        flash('err', 'Pilih minimal satu koleksi yang ingin dihapus.');
    } else {
        $stmt_cek   = mysqli_prepare($koneksi, "SELECT id_koleksi, nomor_inventaris, judul_koleksi, gambar FROM koleksi_museum WHERE id_koleksi = ?");
        $stmt_hapus = mysqli_prepare($koneksi, "DELETE FROM koleksi_museum WHERE id_koleksi = ?");

        $terhapus = [];
        foreach ($ids as $id_target) {
            mysqli_stmt_bind_param($stmt_cek, "i", $id_target);
            mysqli_stmt_execute($stmt_cek);
            $res_cek = mysqli_stmt_get_result($stmt_cek);
            $data_kol = $res_cek ? mysqli_fetch_assoc($res_cek) : null;

            if ($data_kol) {
                mysqli_stmt_bind_param($stmt_hapus, "i", $id_target);
                if (mysqli_stmt_execute($stmt_hapus) && mysqli_stmt_affected_rows($stmt_hapus) > 0) {
                    hapus_file_gambar($data_kol['gambar']);
                    $terhapus[] = $data_kol;
                }
            }
        }
        mysqli_stmt_close($stmt_cek);
        mysqli_stmt_close($stmt_hapus);

        $jml_hapus = count($terhapus);
        if ($jml_hapus === 1) {
            $item = $terhapus[0];
            flash('ok', 'Koleksi "' . $item['judul_koleksi'] . '" (' . $item['nomor_inventaris'] . ') berhasil dihapus permanen dari database MySQL.');
        } elseif ($jml_hapus > 1) {
            flash('ok', $jml_hapus . ' koleksi terpilih berhasil dihapus permanen dari database MySQL.');
        } else {
            flash('err', 'Koleksi tidak ditemukan atau sudah terhapus dari database.');
        }
    }

    $balik_q = [];
    if (!empty($_POST['q_asal'])) { $balik_q['q'] = trim((string)$_POST['q_asal']); }
    if (!empty($_POST['k_asal']) && (int)$_POST['k_asal'] > 0) { $balik_q['k'] = (int)$_POST['k_asal']; }
    pindah('hapus_koleksi.php' . ($balik_q ? '?' . http_build_query($balik_q) : ''));
}

/* Filter pencarian dan kategori untuk menampilkan daftar koleksi */
$q   = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
$kat = (isset($_GET['k']) && !is_array($_GET['k'])) ? (int)$_GET['k'] : 0;

$kategori = [];
$semua    = 0;
$nama_kat = '';
$sql_kat  = "SELECT c.id_kategori_koleksi, c.nama_kategori, COUNT(k.id_koleksi) AS jumlah
             FROM kategori_koleksi c
             LEFT JOIN koleksi_museum k ON k.id_kategori_koleksi = c.id_kategori_koleksi
             GROUP BY c.id_kategori_koleksi, c.nama_kategori
             ORDER BY c.nama_kategori ASC";
$res_kat  = mysqli_query($koneksi, $sql_kat);
if ($res_kat) {
    while ($c = mysqli_fetch_assoc($res_kat)) {
        $kategori[] = $c;
        $semua += (int)$c['jumlah'];
        if ((int)$c['id_kategori_koleksi'] === $kat) {
            $nama_kat = $c['nama_kategori'];
        }
    }
}

$where  = [];
$types  = '';
$params = [];
if ($q !== '') {
    $like_param = '%' . addcslashes($q, '%_\\') . '%';
    $where[]    = "(k.judul_koleksi LIKE ? OR k.seniman LIKE ? OR k.nomor_inventaris LIKE ? OR c.nama_kategori LIKE ? OR k.lokasi_koleksi LIKE ? OR c.lokasi_galeri LIKE ?)";
    $types     .= 'ssssss';
    for ($i_p = 0; $i_p < 6; $i_p++) {
        $params[] = $like_param;
    }
}
if ($kat > 0) {
    $where[]  = "k.id_kategori_koleksi = ?";
    $types   .= 'i';
    $params[] = (int)$kat;
}
$sqlW = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$sql_daftar  = 'SELECT ' . KOLOM_KOLEKSI . DARI_KOLEKSI . $sqlW . ' ORDER BY k.tanggal_masuk DESC, k.id_koleksi DESC';
$stmt_daftar = mysqli_prepare($koneksi, $sql_daftar);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt_daftar, $types, ...$params);
}
mysqli_stmt_execute($stmt_daftar);
$result      = mysqli_stmt_get_result($stmt_daftar);
$total       = $result ? mysqli_num_rows($result) : 0;

function url_menu_hapus(array $ubah = []) {
    global $q, $kat;
    $p = array_merge(['q' => $q, 'k' => $kat], $ubah);
    $out = [];
    if ($p['q'] !== '')   { $out['q'] = $p['q']; }
    if ((int)$p['k'] > 0) { $out['k'] = (int)$p['k']; }
    return 'hapus_koleksi.php' . ($out ? '?' . http_build_query($out) : '');
}

$judul   = 'Hapus Koleksi';
$halaman = 'hapus_koleksi';
include 'layout/header.php';
?>
<div class="wrap">
<aside aria-label="Filter dan navigasi hapus">
 <a class="back" href="katalog.php">&larr; Kembali ke Katalog</a>
 <h2>Filter Kategori</h2>
 <ul>
  <li><a href="<?= h(url_menu_hapus(['k' => 0])) ?>" class="<?= $kat === 0 ? 'aktif' : '' ?>"><span>Semua Koleksi</span><span class="jml"><?= $semua ?></span></a></li>
  <?php foreach ($kategori as $c): ?>
  <li><a href="<?= h(url_menu_hapus(['k' => (int)$c['id_kategori_koleksi']])) ?>" class="<?= (int)$c['id_kategori_koleksi'] === $kat ? 'aktif' : '' ?>"><span><?= h($c['nama_kategori']) ?></span><span class="jml"><?= (int)$c['jumlah'] ?></span></a></li>
  <?php endforeach; ?>
 </ul>
 <h2>Kelola Admin</h2>
 <ul>
  <li><a href="tambah_koleksi.php"><span>+ Tambah Koleksi Baru</span></a></li>
  <li><a href="katalog.php"><span>Tabel Katalog</span></a></li>
  <li><a href="index.php"><span>Beranda</span></a></li>
 </ul>
</aside>

<main id="konten">
 <div class="breadcrumb"><a href="index.php">Beranda</a> &gt; <a href="katalog.php">Katalog Koleksi</a> &gt; Hapus Koleksi</div>
 <h2>Menu Hapus Koleksi Museum</h2>
 <p>Pilih koleksi yang ingin dihapus secara permanen. Setiap penghapusan langsung menjalankan perintah <code>DELETE</code> pada tabel <code>koleksi_museum</code> di database MySQL beserta berkas gambar unggahannya.</p>

 <div class="bar-katalog">
  <form class="search" action="hapus_koleksi.php" role="search">
   <input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari judul, seniman, atau no. inventaris..." aria-label="Cari koleksi untuk dihapus">
   <?php if ($kat > 0): ?><input type="hidden" name="k" value="<?= $kat ?>"><?php endif; ?>
   <button type="submit">Cari</button>
  </form>
  <div class="aksi-bar">
   <?php if ($q !== '' || $kat > 0): ?>
   <a class="btn ghost" href="hapus_koleksi.php">Reset Filter</a>
   <?php endif; ?>
   <a class="btn alt" href="tambah_koleksi.php">+ Tambah Koleksi</a>
  </div>
 </div>

 <p class="note" aria-live="polite">Menampilkan <b><?= $total ?></b> koleksi<?= $q !== '' ? ' untuk pencarian &ldquo;' . h($q) . '&rdquo;' : '' ?><?= $nama_kat !== '' ? ' pada kategori <b>' . h($nama_kat) . '</b>' : '' ?>.</p>

 <?php if ($result && $total > 0): ?>
 <form method="post" action="hapus_koleksi.php" id="form-hapus-massal">
  <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
  <input type="hidden" name="q_asal" value="<?= h($q) ?>">
  <input type="hidden" name="k_asal" value="<?= $kat ?>">

  <div class="bar-hapus">
   <label class="agree">
    <input type="checkbox" id="pilih-semua">
    <span>Pilih semua yang tampil (<b><?= $total ?></b>)</span>
   </label>
   <button type="submit" class="btn danger" id="btn-hapus-terpilih" disabled>Hapus Koleksi Terpilih (<span id="jml-terpilih">0</span>)</button>
  </div>

  <div class="tabel-wrap">
   <table class="tabel-katalog tabel-hapus">
    <thead>
     <tr>
      <th scope="col" aria-label="Pilih">Pilih</th>
      <th scope="col">No. Inventaris</th>
      <th scope="col">Judul Koleksi</th>
      <th scope="col">Seniman</th>
      <th scope="col">Kategori &amp; Letak</th>
      <th scope="col">Tahun</th>
      <th scope="col">Aksi Hapus</th>
     </tr>
    </thead>
    <tbody>
     <?php while ($row = mysqli_fetch_assoc($result)):
         $id_kol = (int)$row['id_koleksi'];
         $mini   = url_gambar($row['gambar']);
     ?>
     <tr>
      <td>
       <input type="checkbox" class="cek-hapus" name="id_terpilih[]" value="<?= $id_kol ?>" aria-label="Pilih <?= h($row['judul_koleksi']) ?>">
      </td>
      <td><code><?= h($row['nomor_inventaris']) ?></code></td>
      <td>
       <div class="sel-karya">
        <?php if ($mini): ?>
        <img class="mini-thumb" src="<?= h($mini) ?>" alt="" loading="lazy">
        <?php else: ?>
        <span class="mini-thumb huruf" style="--h:<?= warna_hue($row['judul_koleksi']) ?>" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($row['judul_koleksi'], 0, 1))) ?></span>
        <?php endif; ?>
        <div>
         <a class="tautan-judul" href="detail.php?id=<?= $id_kol ?>"><?= h($row['judul_koleksi']) ?></a>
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
       <a class="btn-kecil ghost" href="detail.php?id=<?= $id_kol ?>">Detail</a>
       <a class="btn-kecil" href="koleksi_form.php?id=<?= $id_kol ?>">Edit</a>
       <button type="submit" name="id_hapus" value="<?= $id_kol ?>" class="btn-kecil danger btn-hapus-satu" data-judul="<?= h($row['judul_koleksi']) ?>" data-nomor="<?= h($row['nomor_inventaris']) ?>">Hapus</button>
      </td>
     </tr>
     <?php endwhile; ?>
    </tbody>
   </table>
  </div>
 </form>

 <script>
 (function(){
  var form = document.getElementById('form-hapus-massal');
  var semua = document.getElementById('pilih-semua');
  var ceks = Array.prototype.slice.call(document.querySelectorAll('.cek-hapus'));
  var btnMassal = document.getElementById('btn-hapus-terpilih');
  var spanJml = document.getElementById('jml-terpilih');
  var klikSatu = null;

  function segarkan() {
   var aktif = ceks.filter(function(c){ return c.checked; }).length;
   spanJml.textContent = aktif;
   btnMassal.disabled = aktif === 0;
   if (semua) {
    semua.checked = ceks.length > 0 && aktif === ceks.length;
    semua.indeterminate = aktif > 0 && aktif < ceks.length;
   }
  }

  if (semua) {
   semua.addEventListener('change', function(){
    ceks.forEach(function(c){ c.checked = semua.checked; });
    segarkan();
   });
  }
  ceks.forEach(function(c){ c.addEventListener('change', segarkan); });

  document.querySelectorAll('.btn-hapus-satu').forEach(function(b){
   b.addEventListener('click', function(){ klikSatu = b; });
  });
  if (btnMassal) {
   btnMassal.addEventListener('click', function(){ klikSatu = null; });
  }

  if (form) {
   form.addEventListener('submit', function(e){
    if (klikSatu) {
     var j = klikSatu.getAttribute('data-judul') || '';
     var n = klikSatu.getAttribute('data-nomor') || '';
     var okSatu = confirm('Hapus permanen koleksi "' + j + '" (' + n + ') dari database MySQL?');
     if (!okSatu) {
      e.preventDefault();
      klikSatu = null;
      return;
     }
     /* Pastikan penghapusan satuan tidak ikut menghapus checkbox lain */
     ceks.forEach(function(c){ c.checked = false; });
     klikSatu = null;
    } else {
     var jml = ceks.filter(function(c){ return c.checked; }).length;
     if (jml === 0 || !confirm('Hapus permanen ' + jml + ' koleksi terpilih dari database MySQL? Tindakan ini tidak dapat dibatalkan.')) {
      e.preventDefault();
     }
    }
   });
  }
 })();
 </script>
 <?php else: ?>
 <div class="kosong">Tidak ada koleksi yang cocok dengan pencarian. <a class="tautan-judul" href="hapus_koleksi.php">Tampilkan semua koleksi</a></div>
 <?php endif; ?>
</main>
</div>
<?php include 'layout/footer.php'; ?>
