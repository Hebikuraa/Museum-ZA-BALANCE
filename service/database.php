<?php
/* service/database.php: Modul koneksi basis data MySQL terpusat (Database Tier Bridge) */
require_once __DIR__ . '/config.php';

$__dbCfg       = konfigurasi_db();
$hostname      = $__dbCfg['host'];
$username      = $__dbCfg['user'];
$password      = $__dbCfg['pass'];
$database_name = $__dbCfg['name'];
$port          = (int)$__dbCfg['port'];

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $koneksi = mysqli_init();
    $ok      = false;

    if ($koneksi instanceof mysqli) {
        mysqli_options($koneksi, MYSQLI_OPT_CONNECT_TIMEOUT, 8);
        $flags = 0;

        if ($__dbCfg['ssl']) {
            $ca = $__dbCfg['ssl_ca'];
            if ($ca !== null) {
                mysqli_ssl_set($koneksi, null, null, $ca, null, null);
                $flags = MYSQLI_CLIENT_SSL;
            } else {
                $sysCa = cari_system_ssl_ca();
                if ($sysCa !== null) {
                    mysqli_ssl_set($koneksi, null, null, $sysCa, null, null);
                } else {
                    mysqli_ssl_set($koneksi, null, null, null, null, 'DEFAULT');
                }
                if (defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
                    mysqli_options($koneksi, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
                }
                $flags = MYSQLI_CLIENT_SSL
                    | (defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT') ? MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT : 0);
            }
        }

        $ok = @mysqli_real_connect($koneksi, $hostname, $username, $password, $database_name, $port, null, $flags);
    }

    if (!$ok) {
        http_response_code(500);
        if (adalah_cloud_vercel() || $__dbCfg['env_terkonfigurasi']) {
            die(pesan_error_database_html());
        }
        die("Koneksi ke basis data gagal: " . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8'));
    }

    mysqli_set_charset($koneksi, "utf8mb4");
}
?>
