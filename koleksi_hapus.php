<?php
/* koleksi_hapus.php: Controller HAPUS (DELETE) koleksi dari database MySQL. Hanya admin, hanya POST. */
require_once 'koneksi.php';
include "service/database.php";

wajib_kelola_koleksi();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pindah('katalog.php');
}
cek_csrf();

$kembali = 'katalog.php';
if (!empty($_POST['kembali']) && is_string($_POST['kembali'])) {
    $calon = trim($_POST['kembali']);
    if (preg_match('/^(katalog|hapus_koleksi)\.php(\?[A-Za-z0-9=&_%+-]*)?$/', $calon)) {
        $kembali = $calon;
    }
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$stmt_cek = mysqli_prepare($koneksi, "SELECT nomor_inventaris, judul_koleksi, gambar FROM koleksi_museum WHERE id_koleksi = ?");
mysqli_stmt_bind_param($stmt_cek, "i", $id);
mysqli_stmt_execute($stmt_cek);
$res = mysqli_stmt_get_result($stmt_cek);
$r   = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt_cek);

if (!$r) {
    flash('err', 'Koleksi tidak ditemukan atau sudah dihapus dari database.');
    pindah($kembali);
}

$stmt_del = mysqli_prepare($koneksi, "DELETE FROM koleksi_museum WHERE id_koleksi = ?");
mysqli_stmt_bind_param($stmt_del, "i", $id);
$berhasil = mysqli_stmt_execute($stmt_del);
mysqli_stmt_close($stmt_del);

if ($berhasil) {
    hapus_file_gambar($r['gambar']);
    flash('ok', 'Koleksi "' . $r['judul_koleksi'] . '" (' . $r['nomor_inventaris'] . ') berhasil dihapus permanen dari database MySQL.');
} else {
    flash('err', 'Gagal menghapus koleksi dari database MySQL.');
}
pindah($kembali);
