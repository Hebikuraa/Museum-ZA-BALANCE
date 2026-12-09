<?php
/* api/index.php: Front-controller router untuk deployment Vercel (vercel-php) */

chdir(dirname(__DIR__));

$__vercelRawUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$__vercelPath   = parse_url($__vercelRawUri, PHP_URL_PATH);
$__vercelPath   = is_string($__vercelPath) ? ltrim($__vercelPath, '/') : '';

if ($__vercelPath === '') {
    $__vercelPath = 'index.php';
}

$__vercelAllowed = [
    'index.php',
    'about.php',
    'katalog.php',
    'detail.php',
    'layanan.php',
    'pembayaran.php',
    'login.php',
    'logout.php',
    'formulir.php',
    'lupa_sandi.php',
    'profil.php',
    'tambah_koleksi.php',
    'hapus_koleksi.php',
    'koleksi_form.php',
    'koleksi_hapus.php',
    'media.php',
];

if (!in_array($__vercelPath, $__vercelAllowed, true) && in_array($__vercelPath . '.php', $__vercelAllowed, true)) {
    $__vercelPath .= '.php';
}

if (!in_array($__vercelPath, $__vercelAllowed, true) || !is_file(dirname(__DIR__) . '/' . $__vercelPath)) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="id"><meta charset="utf-8"><title>404 — Halaman Tidak Ditemukan</title>'
       . '<body style="font-family:Arial,sans-serif;max-width:540px;margin:60px auto;line-height:1.6">'
       . '<h2>Halaman Tidak Ditemukan</h2><p>Tautan yang Anda buka tidak tersedia di Museum ZA Balance.</p>'
       . '<p><a href="index.php">Kembali ke Beranda</a></p></body></html>';
    exit;
}

$_SERVER['SCRIPT_NAME'] = '/' . $__vercelPath;
$_SERVER['PHP_SELF']    = '/' . $__vercelPath;

/* Pastikan sesi cloud dan konfigurasi siap sebelum skrip halaman memanggil session_start() */
require_once dirname(__DIR__) . '/service/config.php';
if (adalah_cloud_vercel()) {
    @date_default_timezone_set('Asia/Jakarta');
}
mulai_sesi_zabalance();

$__vercelTarget = dirname(__DIR__) . '/' . $__vercelPath;
unset($__vercelRawUri, $__vercelPath, $__vercelAllowed);

require $__vercelTarget;
