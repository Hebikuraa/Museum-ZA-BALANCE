<?php
/* media.php: Menyajikan gambar koleksi unggahan dari tabel koleksi_media (fallback lingkungan serverless/read-only) */
require_once __DIR__ . '/koneksi.php';

$f = isset($_GET['f']) ? (string)$_GET['f'] : '';
if (!preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $f)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

$petaMime = [
    'jpg'  => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
];

$disk = __DIR__ . '/uploads/' . $f;
if (is_file($disk)) {
    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($petaMime[$ext] ?? 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=31536000, immutable');
    readfile($disk);
    exit;
}

try {
    $st = db()->prepare('SELECT `mime`, `data` FROM `koleksi_media` WHERE `nama_file` = :n LIMIT 1');
    $st->execute([':n' => $f]);
    $row = $st->fetch();
} catch (Throwable $e) {
    $row = false;
}

if (!$row || empty($row['data'])) {
    http_response_code(404);
    exit('Gambar tidak ditemukan.');
}

$ext  = strtolower(pathinfo($f, PATHINFO_EXTENSION));
$mime = $petaMime[$ext] ?? 'application/octet-stream';
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=31536000, immutable');
header('Content-Length: ' . strlen($row['data']));
echo $row['data'];
