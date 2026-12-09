<?php
/* koneksi.php: koneksi basis data, pengelolaan sesi, dan fungsi komponen antarmuka */
if (defined('ZABALANCE_KONEKSI_LOADED')) { return; }
define('ZABALANCE_KONEKSI_LOADED', true);

require_once __DIR__ . '/service/config.php';
if (adalah_cloud_vercel()) { @date_default_timezone_set('Asia/Jakarta'); }
mulai_sesi_zabalance();

$__dbCfg = konfigurasi_db();
if (!defined('DB_HOST')) { define('DB_HOST', $__dbCfg['host']); }
if (!defined('DB_NAMA')) { define('DB_NAMA', $__dbCfg['name']); }
if (!defined('DB_USER')) { define('DB_USER', $__dbCfg['user']); }
if (!defined('DB_PASS')) { define('DB_PASS', $__dbCfg['pass']); }

const KOLOM_KOLEKSI = "k.id_koleksi, k.nomor_inventaris, k.judul_koleksi, k.seniman, k.tahun_karya, k.tahun_perolehan, k.lokasi_koleksi, k.deskripsi, k.gambar, k.tanggal_masuk, k.id_kategori_koleksi, c.nama_kategori, COALESCE(NULLIF(k.lokasi_koleksi, ''), c.lokasi_galeri) AS lokasi_galeri";
const DARI_KOLEKSI  = ' FROM koleksi_museum k JOIN kategori_koleksi c ON k.id_kategori_koleksi = c.id_kategori_koleksi ';

function daftar_lantai_museum() {
    return ['Lantai 1', 'Lantai 2', 'Lantai 3', 'Lantai 4', 'Lantai Dasar', 'Ruang Penyimpanan'];
}
function urai_lokasi_koleksi($lokasi) {
    $teks = trim((string)$lokasi);
    if ($teks === '') {
        return ['lantai' => 'Lantai 1', 'ruang' => ''];
    }
    foreach (daftar_lantai_museum() as $lt) {
        $pola = '/^(.*?)(?:\s*[-·,]\s*|\s+)?(' . preg_quote($lt, '/') . ')$/iu';
        if (preg_match($pola, $teks, $m)) {
            return ['lantai' => $lt, 'ruang' => trim($m[1], " \t\n\r\0\x0B-·,")];
        }
    }
    return ['lantai' => 'Lantai 1', 'ruang' => $teks];
}
function gabung_lokasi_koleksi($lantai, $ruang) {
    $lt = trim((string)$lantai);
    $rg = trim(preg_replace('/\s+/u', ' ', (string)$ruang), " -·,");
    if ($rg === '') { return $lt; }
    if (stripos($rg, $lt) !== false) { return $rg; }
    return $rg . ' ' . $lt;
}

function db() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = buat_pdo_koneksi();
        } catch (PDOException $ex) {
            http_response_code(500);
            exit(pesan_error_database_html());
        }
    }
    return $pdo;
}

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function pindah($url) {
    if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
    header('Location: ' . $url);
    exit;
}
function flash($jenis, $teks) { $_SESSION['flash'] = ['jenis' => $jenis, 'teks' => $teks]; }

function pengguna() {
    if (!isset($_SESSION['pengguna'])) { return null; }
    if (!isset($_SESSION['pengguna']['kategori_anggota']) || !isset($_SESSION['pengguna']['email']) || !isset($_SESSION['pengguna']['lembaga_asal'])) {
        $st = db()->prepare('SELECT username, email, nama_lengkap, kategori_anggota, lembaga_asal, peran FROM anggota WHERE id_anggota = :id LIMIT 1');
        $st->execute([':id' => (int)$_SESSION['pengguna']['id']]);
        $row = $st->fetch();
        if (!$row) {
            unset($_SESSION['pengguna']);
            return null;
        }
        $_SESSION['pengguna']['username']         = $row['username'];
        $_SESSION['pengguna']['email']            = $row['email'];
        $_SESSION['pengguna']['nama']             = $row['nama_lengkap'];
        $_SESSION['pengguna']['kategori_anggota'] = $row['kategori_anggota'];
        $_SESSION['pengguna']['lembaga_asal']     = $row['lembaga_asal'];
        $_SESSION['pengguna']['peran']            = $row['peran'];
    }
    return $_SESSION['pengguna'];
}
function role_museum(?array $p = null) {
    if ($p === null) { $p = pengguna(); }
    if (!$p) { return 'Pengunjung'; }
    if (($p['peran'] ?? '') === 'admin')   { return 'Admin Sistem'; }
    if (($p['peran'] ?? '') === 'kurator') { return 'Kurator Museum'; }
    $kat = $p['kategori_anggota'] ?? '';
    if ($kat === 'Pelajar / Mahasiswa') { return 'Anggota Pelajar'; }
    if ($kat === 'Peneliti')            { return 'Peneliti'; }
    return 'Sahabat Museum';
}
function adalah_admin()        { $p = pengguna(); return $p !== null && $p['peran'] === 'admin'; }
function adalah_kurator()      { $p = pengguna(); return $p !== null && $p['peran'] === 'kurator'; }
function bisa_kelola_koleksi() { $p = pengguna(); return $p !== null && in_array($p['peran'], ['admin', 'kurator'], true); }
function wajib_login($lanjut = '') {
    if (!pengguna()) {
        flash('err', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
        pindah('login.php' . ($lanjut !== '' ? '?lanjut=' . rawurlencode($lanjut) : ''));
    }
}
function wajib_admin() {
    if (!adalah_admin()) { flash('err', 'Halaman ini hanya untuk Admin Sistem. Silakan login sebagai admin.'); pindah('login.php'); }
}
function wajib_kelola_koleksi() {
    if (!bisa_kelola_koleksi()) { flash('err', 'Halaman ini hanya untuk Kurator Museum atau Admin Sistem. Silakan login terlebih dahulu.'); pindah('login.php'); }
}

function token_csrf() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function cek_csrf() {
    $t = isset($_POST['csrf']) ? $_POST['csrf'] : '';
    $s = isset($_SESSION['csrf']) ? $_SESSION['csrf'] : '';
    if (!is_string($t) || $s === '' || !hash_equals($s, $t)) {
        http_response_code(400);
        exit('Permintaan tidak valid (token keamanan salah). Kembali, muat ulang halaman, lalu coba lagi.');
    }
}

function pastikan_tabel_media() {
    static $sudah = false;
    if ($sudah) { return; }
    db()->exec(
        'CREATE TABLE IF NOT EXISTS `koleksi_media` (
            `nama_file` VARCHAR(64) NOT NULL,
            `mime` VARCHAR(50) NOT NULL,
            `data` MEDIUMBLOB NOT NULL,
            `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`nama_file`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $sudah = true;
}
function media_db_ada($g) {
    static $daftar = null;
    if ($daftar === null) {
        $daftar = [];
        try {
            $rows = db()->query('SELECT `nama_file` FROM `koleksi_media`')->fetchAll(PDO::FETCH_COLUMN);
            if (is_array($rows)) {
                foreach ($rows as $nf) { $daftar[(string)$nf] = true; }
            }
        } catch (Throwable $e) {
            $daftar = [];
        }
    }
    return isset($daftar[(string)$g]);
}
function simpan_file_gambar(array $f, $ekstensi, &$pesanError = null) {
    $nama = bin2hex(random_bytes(8)) . '.' . $ekstensi;
    $dir  = __DIR__ . '/uploads';
    $bisaTulis = (is_dir($dir) && is_writable($dir))
        || (!is_dir($dir) && is_writable(__DIR__) && @mkdir($dir, 0775, true));

    if ($bisaTulis && @move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) {
        return $nama;
    }

    $bin = @file_get_contents($f['tmp_name']);
    if ($bin !== false && $bin !== '') {
        $petaMime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $mime = $petaMime[$ekstensi] ?? 'application/octet-stream';
        try {
            pastikan_tabel_media();
            $st = db()->prepare('INSERT INTO `koleksi_media` (`nama_file`, `mime`, `data`) VALUES (:n, :m, :d)');
            $st->bindValue(':n', $nama, PDO::PARAM_STR);
            $st->bindValue(':m', $mime, PDO::PARAM_STR);
            $st->bindValue(':d', $bin, PDO::PARAM_LOB);
            $st->execute();
            return $nama;
        } catch (Throwable $e) {
            $pesanError = 'Gambar gagal disimpan ke basis data media.';
            return null;
        }
    }

    $pesanError = 'Gambar gagal disimpan ke folder uploads.';
    return null;
}
function url_gambar($g) {
    if (!$g) { return null; }
    $p = ($g === 'gambar_koleksi.jpg') ? $g : 'uploads/' . $g;
    if (is_file(__DIR__ . '/' . $p)) {
        return $p;
    }
    if (preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', (string)$g) && media_db_ada($g)) {
        return 'media.php?f=' . rawurlencode($g);
    }
    return null;
}
function hapus_file_gambar($g) {
    if ($g && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $g)) {
        $p = __DIR__ . '/uploads/' . $g;
        if (is_file($p) && is_writable($p)) { @unlink($p); }
        try {
            db()->prepare('DELETE FROM `koleksi_media` WHERE `nama_file` = :n')->execute([':n' => $g]);
        } catch (Throwable $e) {
            /* Abaikan jika tabel koleksi_media belum dibuat */
        }
    }
}
function warna_hue($s) { return crc32((string)$s) % 360; }

function kartu_koleksi(array $r) {
    $id_kol = (int)$r['id_koleksi'];
    $img    = url_gambar($r['gambar']);
    if ($img) {
        $thumb = '<a class="thumb-link" href="detail.php?id=' . $id_kol . '"><img class="thumb" src="' . h($img) . '" alt="' . h($r['judul_koleksi']) . '"></a>';
    } else {
        $thumb = '<a class="thumb-link" href="detail.php?id=' . $id_kol . '"><div class="thumb art" style="--h:' . warna_hue($r['judul_koleksi']) . '" aria-hidden="true"><span>'
               . h(mb_strtoupper(mb_substr($r['judul_koleksi'], 0, 1))) . '</span></div></a>';
    }
    $oleh = $r['seniman'] ? $r['seniman'] : 'Seniman tidak diketahui';
    if (!empty($r['tahun_karya'])) { $oleh .= ' · ' . $r['tahun_karya']; }
    $o  = '<article class="card">' . $thumb;
    $o .= '<div class="meta-atas-kartu"><span class="tag">' . h($r['nama_kategori']) . '</span>';
    if (!empty($r['tahun_perolehan'])) {
        $o .= '<span class="kode-kecil">' . h($r['tahun_perolehan']) . '</span>';
    }
    $o .= '</div>';
    $o .= '<h3><a href="detail.php?id=' . $id_kol . '">' . h($r['judul_koleksi']) . '</a></h3>';
    $o .= '<p class="by">' . h($oleh) . '</p>';
    if (!empty($r['lokasi_galeri'])) {
        $o .= '<p class="lokasi-kartu">Letak: <b>' . h($r['lokasi_galeri']) . '</b></p>';
    }
    $o .= '<p class="desc">' . h(mb_strimwidth((string)$r['deskripsi'], 0, 105, '...')) . '</p>';
    $o .= '<div class="aksi-kartu"><a class="btn alt" href="detail.php?id=' . $id_kol . '">Lihat Detail</a>';
    if (bisa_kelola_koleksi()) {
        $o .= '<a class="btn ghost" href="koleksi_form.php?id=' . $id_kol . '">Edit</a>';
        $o .= '<form method="post" action="koleksi_hapus.php" data-judul="' . h($r['judul_koleksi']) . '" onsubmit="return confirm(\'Hapus permanen koleksi \\x22\' + this.getAttribute(\'data-judul\') + \'\\x22 dari database MySQL?\')">'
            . '<input type="hidden" name="id" value="' . $id_kol . '">'
            . '<input type="hidden" name="csrf" value="' . h(token_csrf()) . '">'
            . '<button type="submit" class="btn danger">Hapus</button></form>';
    }
    return $o . '</div></article>';
}
