<?php
/* koleksi_form.php: TAMBAH (CREATE) dan UBAH (UPDATE) data koleksi. Khusus Kurator & Admin. */
require 'koneksi.php';
wajib_kelola_koleksi();

$id   = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);
$edit = $id > 0;
$kategori = db()->query('SELECT id_kategori_koleksi, nama_kategori, lokasi_galeri FROM kategori_koleksi ORDER BY nama_kategori')->fetchAll();
$daftar_lantai = daftar_lantai_museum();

$d = ['nomor_inventaris' => '', 'judul_koleksi' => '', 'seniman' => '', 'tahun_karya' => '', 'tahun_perolehan' => date('Y'),
      'id_kategori_koleksi' => '', 'lantai_koleksi' => 'Lantai 1', 'ruang_koleksi' => '', 'deskripsi' => '', 'gambar' => null];
if ($edit) {
    $st = db()->prepare("SELECT k.nomor_inventaris, k.judul_koleksi, k.seniman, k.tahun_karya, k.tahun_perolehan, k.id_kategori_koleksi,
        COALESCE(NULLIF(k.lokasi_koleksi, ''), c.lokasi_galeri) AS lokasi_aktif, k.deskripsi, k.gambar
        FROM koleksi_museum k
        JOIN kategori_koleksi c ON k.id_kategori_koleksi = c.id_kategori_koleksi
        WHERE k.id_koleksi = :id");
    $st->execute([':id' => $id]);
    $row = $st->fetch();
    if (!$row) { flash('err', 'Koleksi tidak ditemukan.'); pindah('katalog.php'); }
    $urai_lok = urai_lokasi_koleksi($row['lokasi_aktif']);
    $d = array_merge($d, $row, [
        'lantai_koleksi' => $urai_lok['lantai'],
        'ruang_koleksi'  => $urai_lok['ruang'],
    ]);
}

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $in = [];
    foreach (['nomor_inventaris', 'judul_koleksi', 'seniman', 'tahun_karya', 'tahun_perolehan', 'id_kategori_koleksi', 'lantai_koleksi', 'ruang_koleksi', 'deskripsi'] as $k) {
        $in[$k] = isset($_POST[$k]) ? trim((string)$_POST[$k]) : '';
    }
    $in['ruang_koleksi'] = trim(strip_tags($in['ruang_koleksi']));
    if (!preg_match('/^[A-Za-z0-9]+(-[A-Za-z0-9]+){1,5}$/', $in['nomor_inventaris']) || strlen($in['nomor_inventaris']) > 30) {
        $err[] = 'Nomor inventaris tidak valid. Contoh format: ZBM-ART-2026-001 (maksimal 30 karakter).';
    }
    if ($in['judul_koleksi'] === '' || mb_strlen($in['judul_koleksi']) > 150) { $err[] = 'Judul wajib diisi (maksimal 150 karakter).'; }
    if (mb_strlen($in['seniman']) > 100)     { $err[] = 'Nama seniman maksimal 100 karakter.'; }
    if (mb_strlen($in['tahun_karya']) > 30)  { $err[] = 'Tahun karya maksimal 30 karakter.'; }
    if (!in_array($in['lantai_koleksi'], $daftar_lantai, true)) { $err[] = 'Pilih lantai letak koleksi yang valid.'; }
    if (mb_strlen($in['ruang_koleksi']) > 55) { $err[] = 'Nama ruang / galeri maksimal 55 karakter.'; }
    if (mb_strlen($in['deskripsi']) > 1000)  { $err[] = 'Deskripsi maksimal 1000 karakter.'; }
    $lokasiFinal = gabung_lokasi_koleksi($in['lantai_koleksi'], $in['ruang_koleksi']);
    $thn = null;
    if ($in['tahun_perolehan'] !== '') {
        $thn = filter_var($in['tahun_perolehan'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => (int)date('Y')]]);
        if ($thn === false) { $err[] = 'Tahun perolehan harus angka antara 1000 dan ' . date('Y') . '.'; }
    }
    $cek = db()->prepare('SELECT COUNT(*) FROM kategori_koleksi WHERE id_kategori_koleksi = :i');
    $cek->execute([':i' => (int)$in['id_kategori_koleksi']]);
    if ((int)$cek->fetchColumn() === 0) { $err[] = 'Pilih kategori yang valid.'; }

    /* Unggah gambar (opsional) */
    $ekstensi = null;
    $f = isset($_FILES['gambar']) ? $_FILES['gambar'] : null;
    if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($f['error'] !== UPLOAD_ERR_OK)            { $err[] = 'Gambar gagal diunggah (kode ' . (int)$f['error'] . ').'; }
        elseif ($f['size'] > 2 * 1024 * 1024)         { $err[] = 'Ukuran gambar maksimal 2 MB.'; }
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            $peta = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($peta[$mime]) || !@getimagesize($f['tmp_name'])) { $err[] = 'Gambar harus berformat JPG, PNG, atau WebP.'; }
            else { $ekstensi = $peta[$mime]; }
        }
    }

    if (!$err) {
        $namaBaru = null;
        if ($ekstensi !== null) {
            $pesan_up = null;
            $namaBaru = simpan_file_gambar($f, $ekstensi, $pesan_up);
            if ($namaBaru === null) {
                $err[] = $pesan_up ?: 'Gambar gagal disimpan di folder uploads.';
            }
        }
    }

    if (!$err) {
        $gambarLama  = $d['gambar'];
        $gambarFinal = $edit ? $gambarLama : null;
        if ($namaBaru !== null)                              { $gambarFinal = $namaBaru; }
        elseif ($edit && !empty($_POST['hapus_gambar']))     { $gambarFinal = null; }
        $nilai = [
            ':nomor' => $in['nomor_inventaris'], ':judul' => $in['judul_koleksi'],
            ':seniman' => $in['seniman'] !== '' ? $in['seniman'] : null,
            ':tkarya'  => $in['tahun_karya'] !== '' ? $in['tahun_karya'] : null,
            ':tperol'  => $thn, ':kat' => (int)$in['id_kategori_koleksi'],
            ':lokasi'  => $lokasiFinal,
            ':desk'    => $in['deskripsi'] !== '' ? $in['deskripsi'] : null,
            ':gambar'  => $gambarFinal,
        ];
        try {
            if ($edit) {
                $nilai[':id'] = $id;
                db()->prepare('UPDATE koleksi_museum SET nomor_inventaris = :nomor, judul_koleksi = :judul, seniman = :seniman, tahun_karya = :tkarya,
                    tahun_perolehan = :tperol, id_kategori_koleksi = :kat, lokasi_koleksi = :lokasi, deskripsi = :desk, gambar = :gambar WHERE id_koleksi = :id')->execute($nilai);
                $idTujuan = $id;
                flash('ok', 'Koleksi "' . $in['judul_koleksi'] . '" berhasil diperbarui (Letak: ' . $lokasiFinal . ').');
            } else {
                db()->prepare('INSERT INTO koleksi_museum (nomor_inventaris, judul_koleksi, seniman, tahun_karya, tahun_perolehan, id_kategori_koleksi, lokasi_koleksi, deskripsi, gambar)
                    VALUES (:nomor, :judul, :seniman, :tkarya, :tperol, :kat, :lokasi, :desk, :gambar)')->execute($nilai);
                $idTujuan = (int)db()->lastInsertId();
                flash('ok', 'Koleksi "' . $in['judul_koleksi'] . '" berhasil ditambahkan di ' . $lokasiFinal . '.');
            }
            if ($edit && $gambarLama !== $gambarFinal) { hapus_file_gambar($gambarLama); }
            pindah('detail.php?id=' . $idTujuan);
        } catch (PDOException $ex) {
            hapus_file_gambar($namaBaru);
            if ($ex->getCode() === '23000') { $err[] = 'Nomor inventaris sudah dipakai koleksi lain. Gunakan nomor yang berbeda.'; }
            else { throw $ex; }
        }
    }
    $d = array_merge($d, $in);
}

$judul = $edit ? 'Edit Koleksi' : 'Tambah Koleksi'; $halaman = 'koleksi_form';
include 'layout/header.php';
?>
<div class="wrap">
<aside aria-label="Navigasi cepat">
 <a class="back" href="<?= $edit ? 'detail.php?id=' . $id : 'katalog.php' ?>">&larr; <?= $edit ? 'Kembali ke Detail' : 'Kembali ke Katalog' ?></a>
 <h2>Pintasan</h2>
 <ul>
  <li><a href="katalog.php"><span>Katalog Koleksi</span></a></li>
  <li><a href="hapus_koleksi.php"><span>Menu Hapus Koleksi</span></a></li>
  <li><a href="index.php"><span>Beranda</span></a></li>
 </ul>
</aside>
<main id="konten">
 <div class="breadcrumb"><a href="index.php">Home</a> &gt; <a href="katalog.php">Katalog Koleksi</a> &gt; <?= $edit ? 'Edit' : 'Tambah' ?></div>
 <h2><?= $edit ? 'Edit Koleksi' : 'Tambah Koleksi Baru' ?></h2>
 <p><?= $edit ? 'Ubah data koleksi, lalu simpan. Perubahan langsung tersimpan di database.' : 'Isi data koleksi. Setelah disimpan, koleksi langsung muncul di katalog dan tersimpan di database.' ?></p>
 <?php if ($err): ?>
 <div class="notis"><b>Data belum bisa disimpan:</b><ul><?php foreach ($err as $m) { echo '<li>' . h($m) . '</li>'; } ?></ul></div>
 <?php endif; ?>
 <form class="form" method="post" action="koleksi_form.php<?= $edit ? '?id=' . $id : '' ?>" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
  <div class="row">
   <div class="f">
    <label class="l" for="nomor">Nomor inventaris <span class="req">*</span> <em>contoh ZBM-ART-2026-001</em></label>
    <input type="text" id="nomor" name="nomor_inventaris" required maxlength="30" pattern="[A-Za-z0-9]+(-[A-Za-z0-9]+){1,5}" value="<?= h($d['nomor_inventaris']) ?>">
   </div>
   <div class="f">
    <label class="l" for="kat">Kategori <span class="req">*</span></label>
    <select id="kat" name="id_kategori_koleksi" required>
     <option value="">-- Pilih kategori --</option>
     <?php foreach ($kategori as $c): $uk = urai_lokasi_koleksi($c['lokasi_galeri']); ?>
     <option value="<?= (int)$c['id_kategori_koleksi'] ?>" data-lantai="<?= h($uk['lantai']) ?>" data-ruang="<?= h($uk['ruang']) ?>"<?= (int)$d['id_kategori_koleksi'] === (int)$c['id_kategori_koleksi'] ? ' selected' : '' ?>><?= h($c['nama_kategori']) ?></option>
     <?php endforeach; ?>
    </select>
   </div>
  </div>
  <div class="row">
   <div class="f">
    <label class="l" for="lantai_koleksi">Lantai Koleksi <span class="req">*</span> <em>ubah letak lantai pameran</em></label>
    <select id="lantai_koleksi" name="lantai_koleksi" required>
     <?php foreach ($daftar_lantai as $lt): ?>
     <option value="<?= h($lt) ?>"<?= $d['lantai_koleksi'] === $lt ? ' selected' : '' ?>><?= h($lt) ?></option>
     <?php endforeach; ?>
    </select>
   </div>
   <div class="f">
    <label class="l" for="ruang_koleksi">Nama Ruang / Galeri <em>opsional, maks. 55 karakter</em></label>
    <input type="text" id="ruang_koleksi" name="ruang_koleksi" list="daftar-ruang-galeri" maxlength="55" placeholder="Contoh: Galeri Lukisan" value="<?= h($d['ruang_koleksi']) ?>">
    <datalist id="daftar-ruang-galeri">
     <option value="Galeri Lukisan">
     <option value="Galeri Patung">
     <option value="Galeri Arsip">
     <option value="Galeri Fotografi Sejarah">
     <option value="Galeri Pameran Khusus">
     <option value="Ruang Pamer Utama">
    </datalist>
   </div>
  </div>
  <p class="note" style="margin-top:-6px;margin-bottom:16px">Letak koleksi yang akan ditampilkan: <b id="pratinjau-letak"><?= h(gabung_lokasi_koleksi($d['lantai_koleksi'], $d['ruang_koleksi'])) ?></b></p>
  <div class="f">
   <label class="l" for="judul">Judul koleksi <span class="req">*</span> <em>maksimal 150 karakter</em></label>
   <input type="text" id="judul" name="judul_koleksi" required maxlength="150" value="<?= h($d['judul_koleksi']) ?>">
  </div>
  <div class="row">
   <div class="f">
    <label class="l" for="seniman">Seniman</label>
    <input type="text" id="seniman" name="seniman" maxlength="100" value="<?= h($d['seniman']) ?>">
   </div>
   <div class="f">
    <label class="l" for="tkarya">Tahun karya <em>mis. 1889 atau c. 1665</em></label>
    <input type="text" id="tkarya" name="tahun_karya" maxlength="30" value="<?= h($d['tahun_karya']) ?>">
   </div>
  </div>
  <div class="f">
   <label class="l" for="tperol">Tahun perolehan <em>tahun koleksi masuk museum</em></label>
   <input type="number" id="tperol" name="tahun_perolehan" min="1000" max="<?= date('Y') ?>" value="<?= h($d['tahun_perolehan']) ?>">
  </div>
  <div class="f">
   <label class="l" for="desk">Deskripsi <em>maksimal 1000 karakter</em></label>
   <textarea id="desk" name="deskripsi" rows="4" maxlength="1000"><?= h($d['deskripsi']) ?></textarea>
  </div>
  <div class="f">
   <label class="l" for="gambar">Gambar <em>JPG, PNG, atau WebP, maksimal 2 MB (opsional)</em></label>
   <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
   <?php if ($edit && url_gambar($d['gambar'])): ?>
   <p class="note">Gambar saat ini: <a href="<?= h(url_gambar($d['gambar'])) ?>" target="_blank" rel="noopener">lihat</a></p>
   <label class="agree"><input type="checkbox" name="hapus_gambar" value="1"> Hapus gambar saat ini</label>
   <?php endif; ?>
  </div>
  <div class="actions">
   <button type="submit" class="btn alt"><?= $edit ? 'Simpan Perubahan' : 'Simpan Koleksi' ?></button>
   <a class="btn" href="<?= $edit ? 'detail.php?id=' . $id : 'katalog.php' ?>">Batal</a>
  </div>
 </form>
 <script>
 (function(){
  var kat = document.getElementById('kat');
  var lt  = document.getElementById('lantai_koleksi');
  var rg  = document.getElementById('ruang_koleksi');
  var pv  = document.getElementById('pratinjau-letak');
  var isEdit = <?= $edit ? 'true' : 'false' ?>;
  var diubahManual = isEdit;
  function perbaruiPratinjau(){
   if(!lt||!rg||!pv) return;
   var r = rg.value.trim().replace(/^[-·,\s]+|[-·,\s]+$/g, '');
   var l = lt.value.trim();
   pv.textContent = !r ? l : (r.toLowerCase().indexOf(l.toLowerCase()) !== -1 ? r : r + ' ' + l);
  }
  if(lt) lt.addEventListener('change', function(){ diubahManual = true; perbaruiPratinjau(); });
  if(rg) rg.addEventListener('input', function(){ diubahManual = true; perbaruiPratinjau(); });
  if(kat && !isEdit){
   kat.addEventListener('change', function(){
    var opt = kat.options[kat.selectedIndex];
    if(!opt || diubahManual) return;
    if(opt.getAttribute('data-lantai')) lt.value = opt.getAttribute('data-lantai');
    if(opt.getAttribute('data-ruang') !== null) rg.value = opt.getAttribute('data-ruang');
    perbaruiPratinjau();
   });
  }
 })();
 </script>
 <?php if ($edit): ?>
 <div class="zona-bahaya">
  <div>
   <strong>Hapus Koleksi Ini dari Database</strong>
   <p>Menghapus permanen rekaman <b><?= h($d['judul_koleksi']) ?></b> (<code><?= h($d['nomor_inventaris']) ?></code>) dari tabel MySQL beserta gambar unggahannya.</p>
  </div>
  <form class="form-inline" method="post" action="koleksi_hapus.php" data-judul="<?= h($d['judul_koleksi']) ?>" onsubmit="return confirm('Hapus permanen koleksi \x22' + this.getAttribute('data-judul') + '\x22 dari database MySQL?')">
   <input type="hidden" name="id" value="<?= $id ?>">
   <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
   <button type="submit" class="btn danger">Hapus Koleksi</button>
  </form>
 </div>
 <?php endif; ?>
</main>
</div>
<?php include 'layout/footer.php'; ?>
