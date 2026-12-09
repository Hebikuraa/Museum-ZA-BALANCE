<?php
/* service/config.php: Resolusi konfigurasi env/database, sesi cloud, dan jalur tulis untuk XAMPP & Vercel */

if (!function_exists('adalah_cloud_vercel')) {
    function adalah_cloud_vercel(): bool
    {
        return getenv('VERCEL') !== false && getenv('VERCEL') !== ''
            || (getenv('VERCEL_ENV') !== false && getenv('VERCEL_ENV') !== '')
            || (getenv('NOW_REGION') !== false && getenv('NOW_REGION') !== '');
    }
}

if (!function_exists('muat_env_lokal')) {
    function muat_env_lokal(): void
    {
        static $sudah = false;
        if ($sudah) {
            return;
        }
        $sudah = true;

        $envFile = dirname(__DIR__) . '/.env';
        if (!is_file($envFile) || !is_readable($envFile)) {
            return;
        }
        $lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            if ($k === '') {
                continue;
            }
            $v = trim($v);
            if (strlen($v) >= 2 && (($v[0] === '"' && $v[strlen($v) - 1] === '"') || ($v[0] === "'" && $v[strlen($v) - 1] === "'"))) {
                $v = substr($v, 1, -1);
            }
            if (getenv($k) === false && !isset($_ENV[$k]) && !isset($_SERVER[$k])) {
                $_ENV[$k] = $v;
                $_SERVER[$k] = $v;
                @putenv($k . '=' . $v);
            }
        }
    }
}

if (!function_exists('ambil_env_nilai')) {
    function ambil_env_nilai(array $kunci, $default = ''): string
    {
        muat_env_lokal();
        foreach ($kunci as $k) {
            if (array_key_exists($k, $_ENV)) {
                return (string)$_ENV[$k];
            }
            if (array_key_exists($k, $_SERVER)) {
                return (string)$_SERVER[$k];
            }
            $val = getenv($k);
            if ($val !== false) {
                return (string)$val;
            }
        }
        return (string)$default;
    }
}

if (!function_exists('siapkan_file_ssl_ca')) {
    function siapkan_file_ssl_ca(string $nilai): ?string
    {
        $nilai = trim($nilai);
        if ($nilai === '') {
            return null;
        }
        if (strpos($nilai, '-----BEGIN') !== false) {
            $isi = str_replace('\n', "\n", $nilai);
            $tmp = rtrim(sys_get_temp_dir(), '/\\') . '/zabalance_ca_' . substr(sha1($isi), 0, 12) . '.pem';
            if (!is_file($tmp)) {
                @file_put_contents($tmp, $isi);
            }
            return is_file($tmp) ? $tmp : null;
        }
        return is_file($nilai) ? $nilai : null;
    }
}

if (!function_exists('konfigurasi_db')) {
    function konfigurasi_db(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        muat_env_lokal();
        $url = ambil_env_nilai(['DATABASE_URL', 'MYSQL_URL', 'MYSQL_PUBLIC_URL'], '');

        $cfg = [
            'host'               => 'localhost',
            'port'               => 3306,
            'name'               => 'db_glam_zabalance',
            'user'               => 'root',
            'pass'               => '',
            'ssl'                => false,
            'ssl_ca'             => null,
            'env_terkonfigurasi' => false,
        ];

        if ($url !== '' && preg_match('/^mysql2?:\/\//i', $url)) {
            $p = @parse_url($url);
            if (is_array($p) && !empty($p['host'])) {
                $cfg['host'] = $p['host'];
                $cfg['port'] = !empty($p['port']) ? (int)$p['port'] : 3306;
                $cfg['user'] = isset($p['user']) ? rawurldecode($p['user']) : 'root';
                $cfg['pass'] = isset($p['pass']) ? rawurldecode($p['pass']) : '';
                if (!empty($p['path']) && trim($p['path'], '/') !== '') {
                    $cfg['name'] = trim($p['path'], '/');
                }
                if (!empty($p['query'])) {
                    parse_str($p['query'], $q);
                    $mode = strtolower((string)($q['ssl-mode'] ?? $q['sslmode'] ?? $q['ssl'] ?? ''));
                    if (in_array($mode, ['required', 'require', 'verify_ca', 'verify_identity', 'true', '1'], true)) {
                        $cfg['ssl'] = true;
                    }
                }
                $cfg['env_terkonfigurasi'] = true;
            }
        }

        $envHost = ambil_env_nilai(['DB_HOST', 'MYSQLHOST'], '');
        $envPort = ambil_env_nilai(['DB_PORT', 'MYSQLPORT'], '');
        $envName = ambil_env_nilai(['DB_NAME', 'DB_NAMA', 'MYSQLDATABASE', 'MYSQL_DATABASE'], '');
        $envUser = ambil_env_nilai(['DB_USER', 'MYSQLUSER', 'MYSQL_USER'], '');
        $envPass = ambil_env_nilai(['DB_PASS', 'DB_PASSWORD', 'MYSQLPASSWORD', 'MYSQL_PASSWORD'], '__UNSET__');
        $envSsl  = strtolower(ambil_env_nilai(['DB_SSL'], ''));
        $envCa   = ambil_env_nilai(['DB_SSL_CA'], '');

        if ($envHost !== '') {
            $cfg['host'] = $envHost;
            $cfg['env_terkonfigurasi'] = true;
        }
        if ($envPort !== '' && (int)$envPort > 0) {
            $cfg['port'] = (int)$envPort;
        }
        if ($envName !== '') {
            $cfg['name'] = $envName;
        }
        if ($envUser !== '') {
            $cfg['user'] = $envUser;
        }
        if ($envPass !== '__UNSET__') {
            $cfg['pass'] = $envPass;
        }
        if ($envSsl !== '') {
            $cfg['ssl'] = in_array($envSsl, ['1', 'true', 'yes', 'required', 'require'], true);
        }
        if ($envCa !== '') {
            $caPath = siapkan_file_ssl_ca($envCa);
            if ($caPath !== null) {
                $cfg['ssl_ca'] = $caPath;
                $cfg['ssl'] = true;
            }
        }

        $cache = $cfg;
        return $cache;
    }
}

if (!function_exists('cari_system_ssl_ca')) {
    function cari_system_ssl_ca(): ?string
    {
        foreach ([
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
            '/etc/ssl/cert.pem',
        ] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }
}

if (!function_exists('buat_pdo_koneksi')) {
    function buat_pdo_koneksi(): PDO
    {
        $cfg = konfigurasi_db();
        $dsn = 'mysql:host=' . $cfg['host']
             . ';port=' . (int)$cfg['port']
             . ';dbname=' . $cfg['name']
             . ';charset=utf8mb4';

        $opsi = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 8,
        ];

        if ($cfg['ssl']) {
            if ($cfg['ssl_ca'] !== null) {
                $opsi[PDO::MYSQL_ATTR_SSL_CA] = $cfg['ssl_ca'];
                $opsi[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
            } else {
                $sysCa = cari_system_ssl_ca();
                if ($sysCa !== null) {
                    $opsi[PDO::MYSQL_ATTR_SSL_CA] = $sysCa;
                } else {
                    $opsi[PDO::MYSQL_ATTR_SSL_CIPHER] = 'DEFAULT';
                }
                $opsi[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }
        }

        return new PDO($dsn, $cfg['user'], $cfg['pass'], $opsi);
    }
}

if (!function_exists('pesan_error_database_html')) {
    function pesan_error_database_html(): string
    {
        $cfg = konfigurasi_db();
        if (adalah_cloud_vercel() || $cfg['env_terkonfigurasi']) {
            $detail = $cfg['env_terkonfigurasi']
                ? 'Periksa kredensial <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_NAME</code>, <code>DB_USER</code>, <code>DB_PASS</code> (atau <code>DATABASE_URL</code>) serta status SSL pada Environment Variables, dan pastikan berkas <code>database_cloud.sql</code> sudah diimpor ke database MySQL tujuan.'
                : 'Aplikasi berjalan di lingkungan cloud tanpa koneksi database. Tambahkan Environment Variables <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_NAME</code>, <code>DB_USER</code>, <code>DB_PASS</code> (atau <code>DATABASE_URL</code>) di pengaturan proyek Vercel lalu impor <code>database_cloud.sql</code> ke MySQL cloud Anda.';

            return '<!DOCTYPE html><html lang="id"><meta charset="utf-8"><title>Database belum terhubung</title>'
                 . '<body style="font-family:Arial,sans-serif;max-width:600px;margin:60px auto;line-height:1.6;padding:0 16px">'
                 . '<h2>Database Cloud Belum Terhubung</h2><p>' . $detail . '</p></body></html>';
        }

        return '<!DOCTYPE html><html lang="id"><meta charset="utf-8"><title>Database belum terhubung</title>'
             . '<body style="font-family:Arial,sans-serif;max-width:560px;margin:60px auto;line-height:1.6">'
             . '<h2>Database belum terhubung</h2><p>Pastikan <b>MySQL</b> di XAMPP sudah aktif dan berkas '
             . '<code>database.sql</code> sudah diimpor ke database <code>' . htmlspecialchars($cfg['name'], ENT_QUOTES, 'UTF-8') . '</code>.</p></body></html>';
    }
}

if (!function_exists('pakai_sesi_database')) {
    function pakai_sesi_database(): bool
    {
        $driver = strtolower(ambil_env_nilai(['SESSION_DRIVER'], ''));
        if ($driver === 'file') {
            return false;
        }
        return $driver === 'db' || adalah_cloud_vercel();
    }
}

if (!class_exists('ZabalanceSessionHandler')) {
    class ZabalanceSessionHandler implements SessionHandlerInterface
    {
        private ?PDO $pdo = null;
        private bool $tableChecked = false;
        private bool $dbAvailable = true;

        private function conn(): ?PDO
        {
            if (!$this->dbAvailable) {
                return null;
            }
            if ($this->pdo === null) {
                try {
                    $this->pdo = buat_pdo_koneksi();
                    if (!$this->tableChecked) {
                        $this->pdo->exec(
                            'CREATE TABLE IF NOT EXISTS `php_sessions` (
                                `id` VARCHAR(128) NOT NULL,
                                `data` MEDIUMTEXT NOT NULL,
                                `updated_at` INT UNSIGNED NOT NULL,
                                PRIMARY KEY (`id`),
                                KEY `idx_updated_at` (`updated_at`)
                            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
                        );
                        $this->tableChecked = true;
                    }
                } catch (Throwable $e) {
                    $this->dbAvailable = false;
                    $this->pdo = null;
                    return null;
                }
            }
            return $this->pdo;
        }

        public function open(string $path, string $name): bool
        {
            return true;
        }

        public function close(): bool
        {
            return true;
        }

        public function read(string $id): string|false
        {
            $pdo = $this->conn();
            if ($pdo === null) {
                return '';
            }
            try {
                $st = $pdo->prepare('SELECT `data` FROM `php_sessions` WHERE `id` = :id LIMIT 1');
                $st->execute([':id' => $id]);
                $val = $st->fetchColumn();
                return is_string($val) ? $val : '';
            } catch (Throwable $e) {
                return '';
            }
        }

        public function write(string $id, string $data): bool
        {
            $pdo = $this->conn();
            if ($pdo === null) {
                return true;
            }
            try {
                $st = $pdo->prepare(
                    'INSERT INTO `php_sessions` (`id`, `data`, `updated_at`)
                     VALUES (:id, :data, :ts)
                     ON DUPLICATE KEY UPDATE `data` = VALUES(`data`), `updated_at` = VALUES(`updated_at`)'
                );
                return $st->execute([':id' => $id, ':data' => $data, ':ts' => time()]);
            } catch (Throwable $e) {
                return true;
            }
        }

        public function destroy(string $id): bool
        {
            $pdo = $this->conn();
            if ($pdo === null) {
                return true;
            }
            try {
                $st = $pdo->prepare('DELETE FROM `php_sessions` WHERE `id` = :id');
                return $st->execute([':id' => $id]);
            } catch (Throwable $e) {
                return true;
            }
        }

        public function gc(int $max_lifetime): int|false
        {
            $pdo = $this->conn();
            if ($pdo === null) {
                return 0;
            }
            try {
                $st = $pdo->prepare('DELETE FROM `php_sessions` WHERE `updated_at` < :batas');
                $st->execute([':batas' => time() - $max_lifetime]);
                return $st->rowCount();
            } catch (Throwable $e) {
                return 0;
            }
        }
    }
}

if (!function_exists('mulai_sesi_zabalance')) {
    function mulai_sesi_zabalance(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        if (pakai_sesi_database()) {
            $handler = new ZabalanceSessionHandler();
            session_set_save_handler($handler, true);
        }
        @ini_set('session.use_strict_mode', '1');
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,
                'secure'   => $isHttps,
                'samesite' => 'Lax',
            ]);
        }
        session_start();
    }
}
