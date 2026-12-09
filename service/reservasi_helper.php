<?php
/* service/reservasi_helper.php: Logika tarif, kode unik, generator SVG tiket barcode, & struk pembayaran */

const MIN_PESERTA          = 5;
const MIN_PESERTA_SEKOLAH  = 10;
const MAKS_PESERTA         = 30;
const KAPASITAS_PEMANDU    = 15;
const TAMBAHAN_AKHIR_PEKAN = 20;
const ROMBONGAN_MIN        = 20;
const DISKON_ROMBONGAN     = 10;
const HARI_TUTUP_MUSEUM    = 1; /* 1 = Senin (Museum buka Selasa - Minggu) */

const CODE39_MAP = [
    '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn', '4' => 'nnnwwnnnw',
    '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw', '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn',
    'A' => 'wnnnnwnnw', 'B' => 'nnwnnwnnw', 'C' => 'wnwnnwnnn', 'D' => 'nnnnwwnnw', 'E' => 'wnnnwwnnn',
    'F' => 'nnwnwwnnn', 'G' => 'nnnnnwwnw', 'H' => 'wnnnnwwnn', 'I' => 'nnwnnwwnn', 'J' => 'nnnnwwwnn',
    'K' => 'wnnnnnnww', 'L' => 'nnwnnnnww', 'M' => 'wnwnnnnwn', 'N' => 'nnnnwnnww', 'O' => 'wnnnwnnwn',
    'P' => 'nnwnwnnwn', 'Q' => 'nnnnnnwww', 'R' => 'wnnnnnwwn', 'S' => 'nnwnnnwwn', 'T' => 'nnnnwnwwn',
    'U' => 'wwnnnnnnw', 'V' => 'nwwnnnnnw', 'W' => 'wwwnnnnnn', 'X' => 'nwnnwnnnw', 'Y' => 'wwnnwnnnn',
    'Z' => 'nwwnwnnnn', '-' => 'nwnnnnwnw', '*' => 'nwnnwnwnn',
];

function daftar_tarif_tur() {
    return [
        'Tur Seni Klasik'        => 25000,
        'Tur Seni Modern'        => 25000,
        'Tur Lengkap Dua Galeri' => 40000,
    ];
}

function daftar_diskon_tur() {
    return [
        'Umum'                  => 0,
        'Mahasiswa / Komunitas' => 15,
        'Peneliti / Akademisi'  => 20,
        'Rombongan Sekolah'     => 30,
    ];
}

function minimum_peserta_kategori($kategori) {
    return ($kategori === 'Rombongan Sekolah') ? MIN_PESERTA_SEKOLAH : MIN_PESERTA;
}

function adalah_hari_tutup($tgl) {
    if (!tgl_valid($tgl)) { return false; }
    return (int)(new DateTime($tgl))->format('N') === HARI_TUTUP_MUSEUM;
}

function tanggal_kunjungan_default() {
    $ts = strtotime('next saturday');
    if ((int)date('N', $ts) === HARI_TUTUP_MUSEUM) {
        $ts = strtotime('+1 day', $ts);
    }
    return date('Y-m-d', $ts);
}

function kategori_tur_diizinkan(?array $pg) {
    $semua = array_keys(daftar_diskon_tur());
    if ($pg === null) {
        return $semua; /* Pengunjung belum login dapat melihat pratinjau; hak akhir divalidasi setelah login */
    }
    if (in_array($pg['peran'] ?? '', ['admin', 'kurator'], true)) {
        return $semua; /* Admin Sistem & Kurator Museum dapat memesan semua kategori */
    }
    $kat  = (string)($pg['kategori_anggota'] ?? 'Umum');
    $lemb = (string)($pg['lembaga_asal'] ?? 'Perorangan / Umum');

    if ($kat === 'Pelajar / Mahasiswa') {
        if ($lemb === 'Sekolah') {
            return ['Umum', 'Rombongan Sekolah'];
        }
        return ['Umum', 'Mahasiswa / Komunitas'];
    }
    if ($kat === 'Peneliti') {
        return ['Umum', 'Peneliti / Akademisi'];
    }
    /* Kategori Umum (Sahabat Museum) */
    if ($lemb === 'Komunitas Seni') {
        return ['Umum', 'Mahasiswa / Komunitas'];
    }
    return ['Umum'];
}

function kategori_tur_default(?array $pg) {
    if ($pg === null || in_array($pg['peran'] ?? '', ['admin', 'kurator'], true)) {
        return 'Umum';
    }
    $diizinkan = kategori_tur_diizinkan($pg);
    foreach (['Rombongan Sekolah', 'Peneliti / Akademisi', 'Mahasiswa / Komunitas'] as $prioritas) {
        if (in_array($prioritas, $diizinkan, true)) {
            return $prioritas;
        }
    }
    return 'Umum';
}

function alasan_terkunci_kategori($kategori) {
    $peta = [
        'Mahasiswa / Komunitas' => 'Khusus Mahasiswa / Komunitas Seni',
        'Peneliti / Akademisi'  => 'Khusus Role Peneliti',
        'Rombongan Sekolah'     => 'Khusus Pelajar (Asal Sekolah)',
    ];
    return $peta[$kategori] ?? 'Tidak tersedia untuk role akun Anda';
}

function syarat_verifikasi_kategori($kategori) {
    $peta = [
        'Mahasiswa / Komunitas' => 'Wajib menunjukkan KTM atau Kartu Anggota Komunitas Seni saat check-in di loket museum.',
        'Peneliti / Akademisi'  => 'Wajib menunjukkan Kartu Peneliti atau Surat Tugas Akademik saat check-in di loket museum.',
        'Rombongan Sekolah'     => 'Wajib menunjukkan Kartu Pelajar atau Surat Pengantar resmi sekolah (min. ' . MIN_PESERTA_SEKOLAH . ' peserta) saat check-in di loket museum.',
    ];
    return $peta[$kategori] ?? '';
}

function daftar_sesi_tur() {
    return ['Pagi (09.00)', 'Siang (13.00)', 'Sore (15.00)'];
}

function daftar_metode_bayar() {
    return [
        'QRIS Museum ZA Balance' => [
            'grup'  => 'QRIS Instan',
            'label' => 'QRIS Museum ZA Balance',
            'sub'   => 'Mendukung semua Mobile Banking & E-Wallet',
            'tipe'  => 'qris',
            'va'    => '',
        ],
        'BCA Virtual Account' => [
            'grup'  => 'Virtual Account Bank',
            'label' => 'BCA Virtual Account',
            'sub'   => 'Verifikasi otomatis BCA Mobile / myBCA',
            'tipe'  => 'va',
            'va'    => '8801',
        ],
        'Mandiri Virtual Account' => [
            'grup'  => 'Virtual Account Bank',
            'label' => 'Mandiri Virtual Account',
            'sub'   => 'Verifikasi otomatis Livin\' by Mandiri',
            'tipe'  => 'va',
            'va'    => '8902',
        ],
        'BNI Virtual Account' => [
            'grup'  => 'Virtual Account Bank',
            'label' => 'BNI Virtual Account',
            'sub'   => 'Verifikasi otomatis BNI Mobile / wondr',
            'tipe'  => 'va',
            'va'    => '8810',
        ],
        'GoPay' => [
            'grup'  => 'Dompet Digital (E-Wallet)',
            'label' => 'GoPay',
            'sub'   => 'Pembayaran saldo GoPay instan',
            'tipe'  => 'ewallet',
            'va'    => '',
        ],
        'DANA' => [
            'grup'  => 'Dompet Digital (E-Wallet)',
            'label' => 'DANA',
            'sub'   => 'Pembayaran saldo DANA instan',
            'tipe'  => 'ewallet',
            'va'    => '',
        ],
        'OVO' => [
            'grup'  => 'Dompet Digital (E-Wallet)',
            'label' => 'OVO',
            'sub'   => 'Pembayaran OVO Cash instan',
            'tipe'  => 'ewallet',
            'va'    => '',
        ],
    ];
}

function rupiah($n) {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function tgl_valid($s) {
    $d = DateTime::createFromFormat('Y-m-d', (string)$s);
    return $d && $d->format('Y-m-d') === $s;
}

function format_tanggal_indo($ymd) {
    $hari_id = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $ts = strtotime((string)$ymd);
    if (!$ts) { return (string)$ymd; }
    return $hari_id[(int)date('N', $ts)] . ', ' . date('d-m-Y', $ts);
}

function pembagian_grup_pemandu($jumlah_peserta, $jumlah_pemandu) {
    $sisa = (int)$jumlah_peserta;
    $daftar = [];
    for ($i = 1; $i <= (int)$jumlah_pemandu; $i++) {
        $isi = min(KAPASITAS_PEMANDU, $sisa);
        $daftar[] = $isi;
        $sisa -= $isi;
    }
    return implode(' + ', $daftar) . ' peserta';
}

function hitung_reservasi($tgl, $jenis, $kategori, $peserta) {
    $tarif  = daftar_tarif_tur();
    $diskon = daftar_diskon_tur();
    $tarif_per_orang = $tarif[$jenis];
    $persen_diskon   = $diskon[$kategori];
    $min_peserta     = minimum_peserta_kategori($kategori);
    $hari_ke         = (int)(new DateTime($tgl))->format('N');
    $hari_tutup      = ($hari_ke === HARI_TUTUP_MUSEUM);
    $akhir_pekan     = ($hari_ke >= 6);
    $jumlah_pemandu  = (int)ceil($peserta / KAPASITAS_PEMANDU);
    $harga_dasar     = (int)($peserta * $tarif_per_orang);
    $tambahan = 0; $potongan = 0; $total = 0; $diterima = false;

    if ($hari_tutup) {
        $status = 'Ditolak: Museum tutup setiap hari Senin (jadwal buka Selasa–Minggu, 09.00–17.00 WIB)';
        $jumlah_pemandu = 0;
    } elseif ($peserta < $min_peserta) {
        $status = 'Ditolak: jumlah peserta kategori ' . $kategori . ' minimal ' . $min_peserta . ' orang';
        $jumlah_pemandu = 0;
    } elseif ($peserta > MAKS_PESERTA) {
        $status = 'Ditolak: melebihi kapasitas maksimum ' . MAKS_PESERTA . ' orang';
        $jumlah_pemandu = 0;
    } else {
        if ($akhir_pekan) { $tambahan = (int)round($harga_dasar * TAMBAHAN_AKHIR_PEKAN / 100); }
        if ($peserta >= ROMBONGAN_MIN) { $persen_diskon += DISKON_ROMBONGAN; }
        $subtotal = $harga_dasar + $tambahan;
        $potongan = (int)round($subtotal * $persen_diskon / 100);
        $total    = $subtotal - $potongan;
        $status   = 'Reservasi valid';
        $diterima = true;
    }
    return [
        'tarif'       => $tarif_per_orang,
        'min_peserta' => $min_peserta,
        'hari'        => $hari_tutup ? 'Tutup (Senin)' : ($akhir_pekan ? 'Akhir pekan (+20%)' : 'Hari biasa'),
        'pemandu'     => $jumlah_pemandu,
        'dasar'       => $harga_dasar,
        'tambahan'    => $tambahan,
        'persen'      => $persen_diskon,
        'potongan'    => $potongan,
        'total'       => $total,
        'status'      => $status,
        'diterima'    => $diterima,
    ];
}

function buat_kode_booking() {
    $alfabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $st = db()->prepare('SELECT COUNT(*) FROM reservasi_tur WHERE kode_booking = :k');
    do {
        $acak = '';
        for ($i = 0; $i < 5; $i++) { $acak .= $alfabet[random_int(0, 31)]; }
        $kode = 'INV-' . date('Ymd') . '-' . $acak;
        $st->execute([':k' => $kode]);
    } while ((int)$st->fetchColumn() > 0);
    return $kode;
}

function buat_kode_referensi() {
    return 'PAY-ZB-' . date('Ymd') . '-' . random_int(100000, 999999);
}

function buat_kode_tiket_unik($catatan = '') {
    $alfabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $st = db()->prepare('SELECT COUNT(*) FROM reservasi_tur WHERE kode_tiket = :k');
    do {
        $acak = '';
        for ($i = 0; $i < 8; $i++) { $acak .= $alfabet[random_int(0, 31)]; }
        $kode = 'ZB-' . $acak;
        $st->execute([':k' => $kode]);
    } while ((int)$st->fetchColumn() > 0);

    $root = dirname(__DIR__);
    $dir  = is_writable($root) ? ($root . '/data') : (rtrim(sys_get_temp_dir(), '/\\') . '/zabalance_data');
    $file = $dir . '/tiket.txt';
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    if (is_writable($root) && is_dir($dir) && !is_file($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    }
    if ($catatan !== '') {
        @file_put_contents($file, $kode . '|' . date('c') . '|' . str_replace(['|', "\r", "\n"], ' ', $catatan) . "\n", FILE_APPEND | LOCK_EX);
    }
    return $kode;
}

function barcode39_svg($teks, $cx, $y, $tinggi, $lebar) {
    $rasio = 2.5;
    $bersih = preg_replace('/[^0-9A-Z\-]/', '', strtoupper((string)$teks));
    $data  = '*' . $bersih . '*';
    $total = strlen($data) - 1;
    foreach (str_split($data) as $ch) {
        foreach (str_split(CODE39_MAP[$ch]) as $el) { $total += ($el === 'w') ? $rasio : 1; }
    }
    $m = $lebar / $total;
    $x = $cx - $lebar / 2;
    $svg = '';
    foreach (str_split($data) as $ch) {
        foreach (str_split(CODE39_MAP[$ch]) as $i => $el) {
            $w = (($el === 'w') ? $rasio : 1) * $m;
            if ($i % 2 === 0) { $svg .= sprintf('<rect x="%.3F" y="%d" width="%.3F" height="%d" fill="#000"/>', $x, $y, $w, $tinggi); }
            $x += $w;
        }
        $x += $m;
    }
    return $svg;
}

function tiket_reservasi_svg(array $r, $svgId = '') {
    $id_attr = $svgId !== '' ? ' id="' . h($svgId) . '"' : '';
    $kode    = (string)$r['kode_tiket'];
    $tgl_str = format_tanggal_indo($r['tanggal_kunjungan']);
    $peserta = (int)$r['jumlah_peserta'] . ' orang (' . (int)$r['jumlah_pemandu'] . ' pemandu)';
    $grup    = pembagian_grup_pemandu($r['jumlah_peserta'], $r['jumlah_pemandu']);
    $total   = rupiah($r['total_bayar']);
    $metode  = $r['metode_bayar'] ? $r['metode_bayar'] : 'Terverifikasi';

    $f = 'Arial,Helvetica,sans-serif';
    $lv = function($x, $y, $label, $nilai) use ($f) {
        return '<text x="' . $x . '" y="' . $y . '" font-family="' . $f . '" font-size="11" font-weight="bold" letter-spacing="1.4" fill="#5a5646">' . h($label) . '</text>'
             . '<text x="' . $x . '" y="' . ($y + 21) . '" font-family="' . $f . '" font-size="18" font-weight="bold" fill="#111">' . h($nilai) . '</text>';
    };

    $s  = '<svg' . $id_attr . ' class="tiket-svg-el" xmlns="http://www.w3.org/2000/svg" width="900" height="350" viewBox="0 0 900 350" role="img" aria-label="Tiket resmi ' . h($kode) . '">';
    $s .= '<rect x="1" y="1" width="898" height="348" rx="18" fill="#faf6ea" stroke="#14120e" stroke-width="2"/>';
    $s .= '<path d="M1 19A18 18 0 0 1 19 1H881A18 18 0 0 1 899 19V66H1Z" fill="#e2b525"/><rect x="1" y="66" width="898" height="4" fill="#14120e"/>';
    $s .= '<circle cx="44" cy="34" r="20" fill="#14120e"/><text x="44" y="40" text-anchor="middle" font-family="Georgia,serif" font-size="16" font-weight="bold" fill="#e2b525">ZB</text>';
    $s .= '<text x="76" y="43" font-family="Georgia,serif" font-size="25" font-weight="bold" fill="#14120e">MUSEUM ZA BALANCE</text>';
    $s .= '<rect x="748" y="19" width="128" height="30" rx="15" fill="#1b5e20"/><text x="812" y="39" text-anchor="middle" font-family="' . $f . '" font-size="12" font-weight="bold" letter-spacing="1.5" fill="#fff">LUNAS · RESMI</text>';
    $s .= '<line x1="620" y1="84" x2="620" y2="334" stroke="#8a7f5a" stroke-width="2" stroke-dasharray="6 6"/>';
    $s .= $lv(32, 102, 'PEMESAN', mb_strimwidth($r['nama_pemesan'], 0, 24, '...')) . $lv(326, 102, 'TANGGAL KUNJUNGAN', $tgl_str);
    $s .= $lv(32, 160, 'JENIS TUR', $r['jenis_tur'])                                . $lv(326, 160, 'SESI KUNJUNGAN', $r['sesi_kunjungan']);
    $s .= $lv(32, 218, 'KUOTA & PEMANDU', $peserta)                                 . $lv(326, 218, 'KATEGORI', $r['kategori_pemesan']);
    $syarat_loket = syarat_verifikasi_kategori($r['kategori_pemesan']);
    $s .= '<text x="32" y="259" font-family="' . $f . '" font-size="11.5" fill="#5a5646">Pembagian grup: ' . h($grup) . ' · Metode: ' . h($metode) . '</text>';
    if ($syarat_loket !== '') {
        $s .= '<text x="32" y="274" font-family="' . $f . '" font-size="10.5" font-weight="bold" fill="#8c5a00">* ' . h(mb_strimwidth($syarat_loket, 0, 86, '...')) . '</text>';
    }
    $s .= '<rect x="32" y="282" width="560" height="2" fill="#e2dac5"/>';
    $s .= '<text x="32" y="311" font-family="' . $f . '" font-size="11" font-weight="bold" letter-spacing="1.5" fill="#5a5646">TOTAL DIBAYAR</text>';
    $s .= '<text x="155" y="316" font-family="Georgia,serif" font-size="27" font-weight="bold" fill="#111">' . h($total) . '</text>';
    $s .= '<text x="592" y="312" text-anchor="end" font-family="Courier New,monospace" font-size="11" fill="#5a5646">' . h($r['kode_booking']) . '</text>';
    $s .= '<text x="760" y="102" text-anchor="middle" font-family="' . $f . '" font-size="11" font-weight="bold" letter-spacing="1.5" fill="#5a5646">KODE TIKET MASUK</text>';
    $s .= '<rect x="632" y="112" width="256" height="112" rx="6" fill="#fff" stroke="#ded6c3"/>' . barcode39_svg($kode, 760, 122, 92, 216);
    $s .= '<text x="760" y="250" text-anchor="middle" font-family="Courier New,monospace" font-size="18" font-weight="bold" fill="#111">' . h($kode) . '</text>';
    $s .= '<text x="760" y="278" text-anchor="middle" font-family="' . $f . '" font-size="11" fill="#5a5646">Tunjukkan tiket ini di loket museum</text>';
    $s .= '<text x="760" y="296" text-anchor="middle" font-family="' . $f . '" font-size="11" fill="#5a5646">Ref: ' . h((string)$r['kode_referensi']) . '</text>';
    return $s . '</svg>';
}

function struk_pembayaran_svg(array $r, $svgId = '') {
    $id_attr = $svgId !== '' ? ' id="' . h($svgId) . '"' : '';
    $f = 'Arial,Helvetica,sans-serif';
    $waktu_bayar = $r['tanggal_bayar'] ? date('d-m-Y H:i:s', strtotime($r['tanggal_bayar'])) . ' WIB' : '-';
    $tgl_tur     = format_tanggal_indo($r['tanggal_kunjungan']);
    $baris_item  = [
        ['No. Referensi',     (string)$r['kode_referensi']],
        ['Kode Booking',      (string)$r['kode_booking']],
        ['Kode Tiket',        (string)$r['kode_tiket']],
        ['Waktu Pembayaran',  $waktu_bayar],
        ['Metode Pembayaran', (string)$r['metode_bayar']],
        ['Nama Pemesan',      (string)$r['nama_pemesan']],
        ['Jenis Layanan',     (string)$r['jenis_tur']],
        ['Jadwal Kunjungan',  $tgl_tur . ' · ' . $r['sesi_kunjungan']],
        ['Jumlah Peserta',    (int)$r['jumlah_peserta'] . ' orang (' . (int)$r['jumlah_pemandu'] . ' pemandu)'],
        ['Harga Dasar',       rupiah($r['harga_dasar'])],
        ['Biaya Akhir Pekan', rupiah($r['biaya_tambahan'])],
        ['Potongan Diskon',   (int)$r['persen_diskon'] . '% (-' . rupiah($r['nominal_diskon']) . ')'],
    ];

    $s  = '<svg' . $id_attr . ' xmlns="http://www.w3.org/2000/svg" width="680" height="780" viewBox="0 0 680 780" role="img" aria-label="Struk pembayaran ' . h((string)$r['kode_referensi']) . '">';
    $s .= '<rect x="1" y="1" width="678" height="778" rx="16" fill="#fcfaf4" stroke="#14120e" stroke-width="2"/>';
    $s .= '<path d="M1 17A16 16 0 0 1 17 1H663A16 16 0 0 1 679 17V92H1Z" fill="#14120e"/>';
    $s .= '<text x="340" y="42" text-anchor="middle" font-family="Georgia,serif" font-size="24" font-weight="bold" fill="#e2b525">MUSEUM ZA BALANCE</text>';
    $s .= '<text x="340" y="68" text-anchor="middle" font-family="' . $f . '" font-size="12" font-weight="bold" letter-spacing="2" fill="#f5f1e6">BUKTI PEMBAYARAN RESMI (STRUK)</text>';
    $s .= '<rect x="250" y="112" width="180" height="32" rx="16" fill="#ebf7ee" stroke="#2e7d32" stroke-width="1.5"/>';
    $s .= '<text x="340" y="133" text-anchor="middle" font-family="' . $f . '" font-size="13" font-weight="bold" fill="#1b5e20">STATUS: LUNAS</text>';

    $y = 180;
    foreach ($baris_item as $idx => $it) {
        if ($idx === 5 || $idx === 9) {
            $s .= '<line x1="40" y1="' . ($y - 18) . '" x2="640" y2="' . ($y - 18) . '" stroke="#d8cfb8" stroke-dasharray="5 5"/>';
            $y += 10;
        }
        $s .= '<text x="44" y="' . $y . '" font-family="' . $f . '" font-size="14" fill="#625d4d">' . h($it[0]) . '</text>';
        $s .= '<text x="636" y="' . $y . '" text-anchor="end" font-family="' . $f . '" font-size="14" font-weight="bold" fill="#14120e">' . h($it[1]) . '</text>';
        $y += 34;
    }

    $s .= '<rect x="36" y="' . ($y + 4) . '" width="608" height="62" rx="10" fill="#f8efd2" stroke="#e2b525" stroke-width="1.5"/>';
    $s .= '<text x="56" y="' . ($y + 41) . '" font-family="' . $f . '" font-size="15" font-weight="bold" fill="#14120e">TOTAL PEMBAYARAN</text>';
    $s .= '<text x="624" y="' . ($y + 43) . '" text-anchor="end" font-family="Georgia,serif" font-size="24" font-weight="bold" fill="#14120e">' . h(rupiah($r['total_bayar'])) . '</text>';
    $s .= '<text x="340" y="736" text-anchor="middle" font-family="' . $f . '" font-size="12" fill="#625d4d">Terima kasih atas kunjungan Anda di Museum ZA Balance.</text>';
    $s .= '<text x="340" y="756" text-anchor="middle" font-family="' . $f . '" font-size="11" fill="#8a826e">Dokumen digital sah — diterbitkan otomatis oleh Sistem Reservasi GLAM</text>';
    return $s . '</svg>';
}

function struk_pembayaran_html(array $r, $id_unik = '') {
    $id_dom = $id_unik !== '' ? $id_unik : 'struk-' . (int)$r['id_reservasi'];
    $svg_id = 'svg-' . $id_dom;
    $waktu  = $r['tanggal_bayar'] ? date('d-m-Y H:i:s', strtotime($r['tanggal_bayar'])) . ' WIB' : '-';
    $kode_r = (string)$r['kode_referensi'];

    ob_start();
    ?>
    <div class="struk-bungkus" id="wrap-<?= h($id_dom) ?>">
     <div class="struk-kartu" id="<?= h($id_dom) ?>">
      <div class="struk-kepala">
       <div>
        <strong>MUSEUM ZA BALANCE</strong>
        <span>Bukti Pembayaran &amp; Kwitansi Digital Resmi</span>
       </div>
       <span class="lencana-status lunas">LUNAS</span>
      </div>
      <div class="struk-grid">
       <div><span>No. Referensi</span><b><code><?= h($kode_r) ?></code></b></div>
       <div><span>Kode Booking</span><b><code><?= h($r['kode_booking']) ?></code></b></div>
       <div><span>Kode Tiket Masuk</span><b><code><?= h($r['kode_tiket']) ?></code></b></div>
       <div><span>Waktu Pembayaran</span><b><?= h($waktu) ?></b></div>
       <div><span>Metode Pembayaran</span><b><?= h($r['metode_bayar']) ?></b></div>
       <div><span>Nama Pemesan</span><b><?= h($r['nama_pemesan']) ?></b></div>
      </div>
      <hr class="struk-garis">
      <div class="struk-rincian">
       <div class="baris-struk"><span><?= h($r['jenis_tur']) ?> (<?= (int)$r['jumlah_peserta'] ?> peserta &middot; <?= h($r['sesi_kunjungan']) ?>)</span><b><?= h(rupiah($r['harga_dasar'])) ?></b></div>
       <div class="baris-struk"><span>Jadwal Kunjungan: <?= h(format_tanggal_indo($r['tanggal_kunjungan'])) ?></span><b><?= (int)$r['jumlah_pemandu'] ?> pemandu</b></div>
       <?php if ((int)$r['biaya_tambahan'] > 0): ?>
       <div class="baris-struk"><span>Tambahan Akhir Pekan (+20%)</span><b><?= h(rupiah($r['biaya_tambahan'])) ?></b></div>
       <?php endif; ?>
       <?php if ((int)$r['nominal_diskon'] > 0): ?>
       <div class="baris-struk"><span>Diskon (<?= (int)$r['persen_diskon'] ?>% &middot; <?= h($r['kategori_pemesan']) ?>)</span><b>- <?= h(rupiah($r['nominal_diskon'])) ?></b></div>
       <?php endif; ?>
      </div>
      <div class="struk-total">
       <span>TOTAL DIBAYAR</span>
       <strong><?= h(rupiah($r['total_bayar'])) ?></strong>
      </div>
      <p class="struk-kaki">Bukti pembayaran sah Museum ZA Balance &middot; Simpan struk ini sebagai arsip transaksi Anda.</p>
     </div>
     <div class="svg-tersembunyi" aria-hidden="true"><?= struk_pembayaran_svg($r, $svg_id) ?></div>
     <div class="actions" style="margin-top:14px">
      <button type="button" class="btn alt btn-aksi-unduh-svg" data-svg="<?= h($svg_id) ?>" data-nama="Struk-<?= h($kode_r) ?>.png" data-w="1360" data-h="1560">Unduh Struk (PNG)</button>
      <button type="button" class="btn ghost btn-aksi-cetak-elemen" data-target="<?= h($id_dom) ?>">Cetak Struk</button>
     </div>
    </div>
    <?php
    return ob_get_clean();
}

function qris_demo_svg($teks_seed) {
    $n = 21;
    $grid = array_fill(0, $n, array_fill(0, $n, 0));
    $finder = function($r0, $c0) use (&$grid) {
        for ($r = 0; $r < 7; $r++) {
            for ($c = 0; $c < 7; $c++) {
                $tepi = ($r === 0 || $r === 6 || $c === 0 || $c === 6);
                $inti = ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                $grid[$r0 + $r][$c0 + $c] = ($tepi || $inti) ? 1 : 2;
            }
        }
    };
    $finder(0, 0);
    $finder(0, 14);
    $finder(14, 0);
    $hash = crc32((string)$teks_seed);
    for ($r = 0; $r < $n; $r++) {
        for ($c = 0; $c < $n; $c++) {
            if ($grid[$r][$c] !== 0) { continue; }
            if ($r === 7 || $c === 7) { $grid[$r][$c] = 2; continue; }
            $bit = crc32($hash . ':' . $r . ':' . $c) & 1;
            $grid[$r][$c] = $bit ? 1 : 2;
        }
    }
    $sz = 8; $pad = 12; $dim = $n * $sz + $pad * 2;
    $s = '<svg xmlns="http://www.w3.org/2000/svg" width="184" height="184" viewBox="0 0 ' . $dim . ' ' . $dim . '" aria-label="Kode QRIS Simulasi">';
    $s .= '<rect width="' . $dim . '" height="' . $dim . '" rx="10" fill="#fff" stroke="#d5ceba"/>';
    for ($r = 0; $r < $n; $r++) {
        for ($c = 0; $c < $n; $c++) {
            if ($grid[$r][$c] === 1) {
                $s .= '<rect x="' . ($pad + $c * $sz) . '" y="' . ($pad + $r * $sz) . '" width="' . $sz . '" height="' . $sz . '" fill="#14120e"/>';
            }
        }
    }
    return $s . '</svg>';
}

function script_cetak_dan_unduh_dokumen() {
    static $sudah = false;
    if ($sudah) { return ''; }
    $sudah = true;
    return <<<'HTML'
<div id="area-cetak-khusus" class="area-cetak-khusus" aria-hidden="true"></div>
<script>
(function(){
 function simpanBerkas(href, nama) {
  var a = document.createElement('a');
  a.href = href;
  a.download = nama;
  document.body.appendChild(a);
  a.click();
  a.remove();
 }

 document.addEventListener('click', function(e){
  var btnUnduh = e.target.closest('.btn-aksi-unduh-svg');
  if (btnUnduh) {
   var idSvg = btnUnduh.getAttribute('data-svg');
   var svg = document.getElementById(idSvg);
   if (!svg) return;
   var nama = btnUnduh.getAttribute('data-nama') || 'Dokumen-Museum.png';
   var w = parseInt(btnUnduh.getAttribute('data-w') || '1800', 10);
   var h = parseInt(btnUnduh.getAttribute('data-h') || '700', 10);
   var xml = new XMLSerializer().serializeToString(svg);
   var url = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(xml);
   var img = new Image();
   img.onload = function(){
    var c = document.createElement('canvas');
    c.width = w;
    c.height = h;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, w, h);
    ctx.drawImage(img, 0, 0, w, h);
    try {
     c.toBlob(function(b){
      if (b) { simpanBerkas(URL.createObjectURL(b), nama); }
      else { simpanBerkas(url, nama.replace(/\.png$/i, '.svg')); }
     }, 'image/png');
    } catch (err) {
     simpanBerkas(url, nama.replace(/\.png$/i, '.svg'));
    }
   };
   img.onerror = function(){ simpanBerkas(url, nama.replace(/\.png$/i, '.svg')); };
   img.src = url;
   return;
  }

  var btnCetak = e.target.closest('.btn-aksi-cetak-elemen');
  if (btnCetak) {
   var idTarget = btnCetak.getAttribute('data-target');
   var sumber = document.getElementById(idTarget);
   var wadah = document.getElementById('area-cetak-khusus');
   if (!sumber || !wadah) return;
   wadah.innerHTML = '';
   wadah.appendChild(sumber.cloneNode(true));
   document.body.classList.add('mode-cetak-khusus');
   setTimeout(function(){
    window.print();
    document.body.classList.remove('mode-cetak-khusus');
    wadah.innerHTML = '';
   }, 60);
  }
 });
})();
</script>
HTML;
}
