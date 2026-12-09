<?php
/* tambah_koleksi.php: Controller & View Formulir Entri Data Koleksi (Metode POST + INSERT MySQL) */
require_once 'koneksi.php';
include "service/database.php";

/* Proteksi sesi: hanya Kurator Museum atau Admin Sistem yang dapat menambah koleksi */
wajib_kelola_koleksi();

/* Ambil daftar kategori dari basis data untuk elemen <select> */
$kategori = [];
$sql_kategori = "SELECT id_kategori_koleksi, nama_kategori, lokasi_galeri FROM kategori_koleksi ORDER BY id_kategori_koleksi ASC";
$res_kategori = mysqli_query($koneksi, $sql_kategori);
if ($res_kategori) {
    while ($baris_kat = mysqli_fetch_assoc($res_kategori)) {
        $kategori[] = $baris_kat;
    }
}

$daftar_lantai = daftar_lantai_museum();
$data = [
    'nomor_inventaris'    => '',
    'judul_koleksi'       => '',
    'seniman'             => '',
    'tahun_karya'         => '',
    'tahun_perolehan'     => date('Y'),
    'id_kategori_koleksi' => '',
    'lantai_koleksi'      => 'Lantai 1',
    'ruang_koleksi'       => '',
    'deskripsi'           => '',
];
$err = [];

/* Penanganan pengiriman formulir dengan metode POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();

    /* Sanitasi masukan pengguna (trim + pembersihan tag HTML; parameter SQL diamankan via Prepared Statement) */
    foreach (array_keys($data) as $kolom) {
        $mentah = (isset($_POST[$kolom]) && is_string($_POST[$kolom])) ? trim($_POST[$kolom]) : '';
        $data[$kolom] = strip_tags($mentah);
    }

    /* Validasi format masukan sesuai aturan bisnis GLAM */
    if (!preg_match('/^[A-Za-z0-9]+(-[A-Za-z0-9]+){1,5}$/', $data['nomor_inventaris']) || strlen($data['nomor_inventaris']) > 30) {
        $err[] = 'Nomor inventaris tidak valid. Contoh format: ZBM-ART-2026-020 (maksimal 30 karakter).';
    }
    if ($data['judul_koleksi'] === '' || mb_strlen($data['judul_koleksi']) > 150) {
        $err[] = 'Judul koleksi wajib diisi (maksimal 150 karakter).';
    }
    if (mb_strlen($data['seniman']) > 100) {
        $err[] = 'Nama seniman maksimal 100 karakter.';
    }
    if (mb_strlen($data['tahun_karya']) > 30) {
        $err[] = 'Tahun karya maksimal 30 karakter.';
    }
    if (!in_array($data['lantai_koleksi'], $daftar_lantai, true)) {
        $err[] = 'Pilih lantai letak koleksi yang valid.';
    }
    if (mb_strlen($data['ruang_koleksi']) > 55) {
        $err[] = 'Nama ruang / galeri maksimal 55 karakter.';
    }
    if (mb_strlen($data['deskripsi']) > 1000) {
        $err[] = 'Deskripsi maksimal 1000 karakter.';
    }

    $tahun_perolehan = null;
    if ($data['tahun_perolehan'] !== '') {
        $tahun_perolehan = filter_var(
            $data['tahun_perolehan'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1000, 'max_range' => (int)date('Y')]]
        );
        if ($tahun_perolehan === false) {
            $err[] = 'Tahun perolehan harus berupa angka tahun antara 1000 hingga ' . date('Y') . '.';
        }
    }

    $id_kategori = (int)$data['id_kategori_koleksi'];
    $kategori_valid = false;
    foreach ($kategori as $k) {
        if ((int)$k['id_kategori_koleksi'] === $id_kategori) {
            $kategori_valid = true;
            break;
        }
    }
    if (!$kategori_valid) {
        $err[] = 'Pilih kategori koleksi yang valid.';
    }

    /* Unggah berkas gambar ilustrasi koleksi (opsional) */
    $ekstensi = null;
    $f = isset($_FILES['gambar']) ? $_FILES['gambar'] : null;
    if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $err[] = 'Gambar gagal diunggah (kode ' . (int)$f['error'] . ').';
        } elseif ($f['size'] > 2 * 1024 * 1024) {
            $err[] = 'Ukuran gambar maksimal 2 MB.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            $peta = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($peta[$mime]) || !@getimagesize($f['tmp_name'])) {
                $err[] = 'Gambar harus berformat JPG, PNG, atau WebP.';
            } else {
                $ekstensi = $peta[$mime];
            }
        }
    }

    $nama_gambar = null;
    if (!$err && $ekstensi !== null) {
        $pesan_up    = null;
        $nama_gambar = simpan_file_gambar($f, $ekstensi, $pesan_up);
        if ($nama_gambar === null) {
            $err[] = $pesan_up ?: 'Gambar gagal disimpan ke folder uploads.';
        }
    }

    /* Eksekusi kueri INSERT INTO ke tabel koleksi_museum */
    if (!$err) {
        $nomor_simpan   = $data['nomor_inventaris'];
        $judul_simpan   = $data['judul_koleksi'];
        $seniman_simpan = $data['seniman'] !== '' ? $data['seniman'] : null;
        $tkarya_simpan  = $data['tahun_karya'] !== '' ? $data['tahun_karya'] : null;
        $lokasi_simpan  = gabung_lokasi_koleksi($data['lantai_koleksi'], $data['ruang_koleksi']);
        $desk_simpan    = $data['deskripsi'] !== '' ? $data['deskripsi'] : null;

        $sql_insert = "INSERT INTO koleksi_museum
                       (nomor_inventaris, judul_koleksi, seniman, tahun_karya, tahun_perolehan, id_kategori_koleksi, lokasi_koleksi, deskripsi, gambar)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $sql_insert);
        mysqli_stmt_bind_param(
            $stmt,
            "ssssiisss",
            $nomor_simpan,
            $judul_simpan,
            $seniman_simpan,
            $tkarya_simpan,
            $tahun_perolehan,
            $id_kategori,
            $lokasi_simpan,
            $desk_simpan,
            $nama_gambar
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            flash('ok', 'Koleksi "' . $judul_simpan . '" (' . $nomor_simpan . ') berhasil disimpan di ' . $lokasi_simpan . '.');
            pindah('katalog.php');
        } else {
            hapus_file_gambar($nama_gambar);
            if (mysqli_stmt_errno($stmt) === 1062) {
                $err[] = 'Nomor inventaris "' . $data['nomor_inventaris'] . '" sudah terdaftar. Gunakan nomor inventaris lain.';
            } else {
                $err[] = 'Gagal menyimpan data koleksi ke MySQL.';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

$judul   = 'Tambah Koleksi';
$halaman = 'tambah_koleksi';
include 'layout/header.php';
?>
<div class="wrap">
<aside aria-label="Navigasi cepat">
 <a class="back" href="katalog.php">&larr; Kembali ke Katalog</a>
 <h2>Pintasan</h2>
 <ul>
  <li><a href="katalog.php"><span>Tabel Katalog Koleksi</span></a></li>
  <li><a href="katalog.php?tampilan=kartu"><span>Galeri Kartu Koleksi</span></a></li>
  <li><a href="hapus_koleksi.php"><span>Menu Hapus Koleksi</span></a></li>
  <li><a href="index.php"><span>Beranda</span></a></li>
 </ul>
</aside>
<main id="konten">
 <div class="breadcrumb"><a href="index.php">Home</a> &gt; <a href="katalog.php">Katalog Koleksi</a> &gt; Tambah Koleksi</div>
 <h2>Formulir Tambah Koleksi Baru</h2>
 <p>Masukkan metadata koleksi sesuai standar GLAM. Data dikirim melalui metode <code>POST</code> dan langsung disimpan ke tabel <code>koleksi_museum</code> pada MySQL.</p>

 <?php if ($err): ?>
 <div class="notis" style="margin-top:0">
  <b>Data belum dapat disimpan:</b>
  <ul><?php foreach ($err as $pesan) { echo '<li>' . h($pesan) . '</li>'; } ?></ul>
 </div>
 <?php endif; ?>

 <form class="form" action="tambah_koleksi.php" method="POST" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
  <div class="row">
   <div class="f">
    <label class="l" for="nomor">Nomor Inventaris <span class="req">*</span> <em>contoh ZBM-ART-2026-020</em></label>
    <input type="text" id="nomor" name="nomor_inventaris" required maxlength="30" pattern="[A-Za-z0-9]+(-[A-Za-z0-9]+){1,5}" placeholder="ZBM-ART-2026-020" value="<?= h($data['nomor_inventaris']) ?>">
   </div>
   <div class="f">
    <label class="l" for="kat">Kategori Koleksi <span class="req">*</span></label>
    <select id="kat" name="id_kategori_koleksi" required>
     <option value="">-- Pilih kategori --</option>
     <?php foreach ($kategori as $c): $uk = urai_lokasi_koleksi($c['lokasi_galeri']); ?>
     <option value="<?= (int)$c['id_kategori_koleksi'] ?>" data-lantai="<?= h($uk['lantai']) ?>" data-ruang="<?= h($uk['ruang']) ?>"<?= (int)$data['id_kategori_koleksi'] === (int)$c['id_kategori_koleksi'] ? ' selected' : '' ?>><?= h($c['nama_kategori']) ?> (Default: <?= h($c['lokasi_galeri']) ?>)</option>
     <?php endforeach; ?>
    </select>
   </div>
  </div>
  <div class="row">
   <div class="f">
    <label class="l" for="lantai_koleksi">Lantai Koleksi <span class="req">*</span> <em>letak lantai pameran</em></label>
    <select id="lantai_koleksi" name="lantai_koleksi" required>
     <?php foreach ($daftar_lantai as $lt): ?>
     <option value="<?= h($lt) ?>"<?= $data['lantai_koleksi'] === $lt ? ' selected' : '' ?>><?= h($lt) ?></option>
     <?php endforeach; ?>
    </select>
   </div>
   <div class="f">
    <label class="l" for="ruang_koleksi">Nama Ruang / Galeri <em>opsional, maks. 55 karakter</em></label>
    <input type="text" id="ruang_koleksi" name="ruang_koleksi" list="daftar-ruang-tambah" maxlength="55" placeholder="Contoh: Galeri Lukisan" value="<?= h($data['ruang_koleksi']) ?>">
    <datalist id="daftar-ruang-tambah">
     <option value="Galeri Lukisan">
     <option value="Galeri Patung">
     <option value="Galeri Arsip">
     <option value="Galeri Fotografi Sejarah">
     <option value="Galeri Pameran Khusus">
     <option value="Ruang Pamer Utama">
    </datalist>
   </div>
  </div>
  <p class="note" style="margin-top:-6px;margin-bottom:16px">Letak koleksi yang akan disimpan: <b id="pratinjau-letak-tambah"><?= h(gabung_lokasi_koleksi($data['lantai_koleksi'], $data['ruang_koleksi'])) ?></b></p>
  <div class="f">
   <label class="l" for="judul">Judul Koleksi <span class="req">*</span> <em>maksimal 150 karakter</em></label>
   <input type="text" id="judul" name="judul_koleksi" required maxlength="150" placeholder="Masukkan judul karya atau arsip" value="<?= h($data['judul_koleksi']) ?>">
  </div>
  <div class="row">
   <div class="f">
    <label class="l" for="seniman">Seniman / Pencipta</label>
    <input type="text" id="seniman" name="seniman" maxlength="100" placeholder="Contoh: Basoeki Abdullah" value="<?= h($data['seniman']) ?>">
   </div>
   <div class="f">
    <label class="l" for="tkarya">Tahun Karya <em>mis. 1971 atau sekitar 1831</em></label>
    <input type="text" id="tkarya" name="tahun_karya" maxlength="30" placeholder="Contoh: 1971" value="<?= h($data['tahun_karya']) ?>">
   </div>
  </div>
  <div class="f">
   <label class="l" for="tperol">Tahun Perolehan <span class="req">*</span> <em>tahun masuk koleksi museum</em></label>
   <input type="number" id="tperol" name="tahun_perolehan" required min="1000" max="<?= date('Y') ?>" value="<?= h($data['tahun_perolehan']) ?>">
  </div>
  <div class="f">
   <label class="l" for="desk">Deskripsi Koleksi <em>maksimal 1000 karakter</em></label>
   <textarea id="desk" name="deskripsi" rows="4" maxlength="1000" placeholder="Tuliskan deskripsi visual, sejarah singkat, atau nilai budaya karya..."><?= h($data['deskripsi']) ?></textarea>
  </div>
  <div class="f">
   <label class="l" for="gambar">Gambar Koleksi <em>JPG, PNG, atau WebP, maks. 2 MB (opsional)</em></label>
   <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
  </div>
  <div class="actions">
   <button type="submit" class="btn alt">Simpan ke Database</button>
   <a class="btn" href="katalog.php">Batal</a>
  </div>
 </form>
 <script>
 (function(){
  var kat = document.getElementById('kat');
  var lt  = document.getElementById('lantai_koleksi');
  var rg  = document.getElementById('ruang_koleksi');
  var pv  = document.getElementById('pratinjau-letak-tambah');
  var diubahManual = false;
  function perbarui(){
   if(!lt||!rg||!pv) return;
   var r = rg.value.trim().replace(/^[-·,\s]+|[-·,\s]+$/g, '');
   var l = lt.value.trim();
   pv.textContent = !r ? l : (r.toLowerCase().indexOf(l.toLowerCase()) !== -1 ? r : r + ' ' + l);
  }
  if(lt) lt.addEventListener('change', function(){ diubahManual = true; perbarui(); });
  if(rg) rg.addEventListener('input', function(){ diubahManual = true; perbarui(); });
  if(kat){
   kat.addEventListener('change', function(){
    var opt = kat.options[kat.selectedIndex];
    if(!opt || diubahManual) return;
    if(opt.getAttribute('data-lantai')) lt.value = opt.getAttribute('data-lantai');
    if(opt.getAttribute('data-ruang') !== null) rg.value = opt.getAttribute('data-ruang');
    perbarui();
   });
  }
 })();
 </script>
</main>
</div>
<?php include 'layout/footer.php'; ?>
