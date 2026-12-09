<?php
/* lupa_sandi.php: Pengajuan Reset Kata Sandi ke Kurator/Admin & Cek Status Pengajuan */
require_once 'koneksi.php';
if (pengguna()) { pindah('profil.php#keamanan-akun'); }

function buat_kode_pengajuan_reset() {
    $alfabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $st = db()->prepare('SELECT COUNT(*) FROM reset_sandi WHERE kode_pengajuan = :k');
    do {
        $acak = '';
        for ($i = 0; $i < 4; $i++) { $acak .= $alfabet[random_int(0, 31)]; }
        $kode = 'RST-' . date('Ymd') . '-' . $acak;
        $st->execute([':k' => $kode]);
    } while ((int)$st->fetchColumn() > 0);
    return $kode;
}

$mode        = (isset($_GET['tab']) && $_GET['tab'] === 'cek') ? 'cek' : 'ajukan';
$akun_in     = '';
$lahir_in    = '';
$alasan_in   = '';
$err         = [];
$hasil_ajuan = null;
$hasil_cek   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi      = isset($_POST['aksi']) ? (string)$_POST['aksi'] : 'ajukan';
    $mode      = ($aksi === 'cek') ? 'cek' : 'ajukan';
    $akun_in   = isset($_POST['akun']) ? trim((string)$_POST['akun']) : '';
    $lahir_in  = isset($_POST['lahir']) ? trim((string)$_POST['lahir']) : '';
    $alasan_in = isset($_POST['alasan']) ? trim((string)$_POST['alasan']) : '';

    $dt = DateTime::createFromFormat('Y-m-d', $lahir_in);
    if (!preg_match('/^[A-Za-z0-9._@+\-]{3,100}$/', $akun_in)) {
        $err[] = 'Masukkan username atau email terdaftar yang valid.';
    }
    if (!$dt || $dt->format('Y-m-d') !== $lahir_in) {
        $err[] = 'Masukkan tanggal lahir sesuai data pendaftaran akun Anda.';
    }
    if ($aksi === 'ajukan' && mb_strlen($alasan_in) > 200) {
        $err[] = 'Catatan tambahan maksimal 200 karakter.';
    }

    if (!$err) {
        $st = db()->prepare('SELECT id_anggota, username, email, nama_lengkap, tanggal_lahir, peran
                             FROM anggota
                             WHERE (username = :a OR email = :b) AND tanggal_lahir = :l
                             LIMIT 1');
        $st->execute([':a' => $akun_in, ':b' => $akun_in, ':l' => $lahir_in]);
        $u = $st->fetch();

        if (!$u) {
            $err[] = 'Data tidak cocok. Pastikan username/email dan tanggal lahir sesuai dengan akun terdaftar.';
        } elseif (in_array($u['peran'], ['admin', 'kurator'], true)) {
            $err[] = 'Demi keamanan sistem, akun Admin Sistem dan Kurator Museum tidak dapat direset melalui formulir publik.';
        } elseif ($aksi === 'ajukan') {
            /* Cek apakah masih ada pengajuan berstatus menunggu untuk akun ini */
            $cek = db()->prepare("SELECT * FROM reset_sandi WHERE id_anggota = :id AND status = 'menunggu' ORDER BY id_reset DESC LIMIT 1");
            $cek->execute([':id' => (int)$u['id_anggota']]);
            $aktif = $cek->fetch();

            if ($aktif) {
                $hasil_ajuan = [
                    'baru'     => false,
                    'kode'     => $aktif['kode_pengajuan'],
                    'username' => $u['username'],
                    'nama'     => $u['nama_lengkap'],
                    'waktu'    => $aktif['tanggal_ajuan'],
                ];
            } else {
                $kode = buat_kode_pengajuan_reset();
                $ins  = db()->prepare("INSERT INTO reset_sandi (id_anggota, kode_pengajuan, alasan_reset, status)
                                       VALUES (:id, :kp, :al, 'menunggu')");
                $ins->execute([
                    ':id' => (int)$u['id_anggota'],
                    ':kp' => $kode,
                    ':al' => $alasan_in !== '' ? $alasan_in : 'Lupa kata sandi akun anggota',
                ]);
                $hasil_ajuan = [
                    'baru'     => true,
                    'kode'     => $kode,
                    'username' => $u['username'],
                    'nama'     => $u['nama_lengkap'],
                    'waktu'    => date('Y-m-d H:i:s'),
                ];
            }
        } else {
            /* Mode Cek Status Pengajuan Terakhir */
            $st_r = db()->prepare('SELECT * FROM reset_sandi WHERE id_anggota = :id ORDER BY id_reset DESC LIMIT 1');
            $st_r->execute([':id' => (int)$u['id_anggota']]);
            $row_r = $st_r->fetch();
            if (!$row_r) {
                $err[] = 'Belum ada pengajuan reset kata sandi untuk akun "' . $u['username'] . '". Silakan buat pengajuan terlebih dahulu.';
            } else {
                $hasil_cek = array_merge($row_r, [
                    'username' => $u['username'],
                    'nama'     => $u['nama_lengkap'],
                ]);
            }
        }
    }
}

$judul   = 'Lupa Kata Sandi';
$halaman = 'login';
include 'layout/header.php';
?>
<main id="konten" class="auth auth-lebar">
 <div class="breadcrumb"><a href="index.php">Beranda</a> &gt; <a href="login.php">Masuk</a> &gt; Lupa Kata Sandi</div>
 <h2>Bantuan Lupa Kata Sandi</h2>
 <p style="margin-top:-6px;margin-bottom:16px;color:var(--muted);font-size:0.92em">
  Ajukan permintaan reset kata sandi kepada <b>Kurator Museum</b>. Setelah disetujui di Dashboard Kurator, Anda akan memperoleh <b>Kata Sandi Sementara</b> untuk masuk dan mengganti sandi baru di Profil.
 </p>

 <div class="saklar-tampilan" role="tablist" aria-label="Pilih mode lupa sandi" style="margin-bottom:16px;width:100%;display:flex">
  <a href="lupa_sandi.php" class="<?= $mode === 'ajukan' ? 'aktif' : '' ?>" style="flex:1;text-align:center">1. Ajukan Reset Sandi</a>
  <a href="lupa_sandi.php?tab=cek" class="<?= $mode === 'cek' ? 'aktif' : '' ?>" style="flex:1;text-align:center">2. Cek Status &amp; Sandi Sementara</a>
 </div>

 <?php if ($err): ?>
 <div class="notis" style="margin-top:0;margin-bottom:16px"><ul><?php foreach ($err as $m) { echo '<li>' . h($m) . '</li>'; } ?></ul></div>
 <?php endif; ?>

 <?php if ($hasil_ajuan): ?>
 <div class="kotak-hasil-reset">
  <span class="lencana-status menunggu">MENUNGGU PERSETUJUAN KURATOR</span>
  <h3><?= $hasil_ajuan['baru'] ? 'Pengajuan Reset Berhasil Dikirim!' : 'Pengajuan Anda Masih Aktif' ?></h3>
  <p>Permintaan reset untuk akun <b>@<?= h($hasil_ajuan['username']) ?></b> (<?= h($hasil_ajuan['nama']) ?>) telah tercatat di sistem dan diteruskan ke Dashboard <b>Kurator Museum</b>.</p>
  <div class="kotak-va" style="text-align:center;margin:12px 0">
   <small style="display:block;font-size:0.62em;color:var(--muted);letter-spacing:1px">KODE PENGAJUAN</small>
   <code><?= h($hasil_ajuan['kode']) ?></code>
  </div>
  <p style="font-size:0.86em;color:var(--muted);margin-bottom:14px">Setelah Kurator menyetujui pengajuan ini di Dashboard Admin, buka tab <b>2. Cek Status &amp; Sandi Sementara</b> untuk melihat kata sandi sementara Anda.</p>
  <div class="actions">
   <a class="btn alt" href="lupa_sandi.php?tab=cek">Cek Status Pengajuan &rarr;</a>
   <a class="btn ghost" href="login.php">Kembali ke Login</a>
  </div>
 </div>
 <?php elseif ($hasil_cek): ?>
 <div class="kotak-hasil-reset">
  <?php if ($hasil_cek['status'] === 'menunggu'): ?>
   <span class="lencana-status menunggu">MENUNGGU PERSETUJUAN KURATOR</span>
   <h3>Pengajuan Sedang Diproses</h3>
   <p>Pengajuan <code><?= h($hasil_cek['kode_pengajuan']) ?></code> untuk akun <b>@<?= h($hasil_cek['username']) ?></b> yang dikirim pada <b><?= h(date('d-m-Y H:i', strtotime($hasil_cek['tanggal_ajuan']))) ?> WIB</b> saat ini sedang menunggu persetujuan Kurator Museum.</p>
  <?php elseif ($hasil_cek['status'] === 'disetujui'): ?>
   <span class="lencana-status lunas">DISETUJUI OLEH KURATOR</span>
   <h3>Reset Kata Sandi Disetujui!</h3>
   <?php if ((int)$hasil_cek['sudah_diganti'] === 1 || empty($hasil_cek['sandi_sementara'])): ?>
    <p>Kata sandi sementara dari pengajuan <code><?= h($hasil_cek['kode_pengajuan']) ?></code> sudah berhasil Anda perbarui menjadi kata sandi permanen.</p>
    <div class="actions" style="margin-top:12px">
     <a class="btn alt" href="login.php?akun=<?= rawurlencode($hasil_cek['username']) ?>">Masuk ke Akun &rarr;</a>
    </div>
   <?php else: ?>
    <p>Kurator Museum telah menyetujui pengajuan <code><?= h($hasil_cek['kode_pengajuan']) ?></code>. Gunakan <b>Kata Sandi Sementara</b> berikut untuk masuk, lalu segera ubah kata sandi Anda di <b>Dashboard Profil</b>:</p>
    <div class="kotak-va" style="text-align:center;margin:12px 0;background:#f4faf5;border-color:#81c784">
     <small style="display:block;font-size:0.62em;color:#1b5e20;letter-spacing:1px">KATA SANDI SEMENTARA ANDA</small>
     <code style="color:#1b5e20"><?= h($hasil_cek['sandi_sementara']) ?></code>
    </div>
    <div class="actions" style="margin-top:14px">
     <a class="btn alt" href="login.php?akun=<?= rawurlencode($hasil_cek['username']) ?>">Masuk Sekarang &rarr;</a>
    </div>
   <?php endif; ?>
  <?php else: ?>
   <span class="lencana-status bahaya-kecil">PENGAJUAN DITOLAK</span>
   <h3>Pengajuan Tidak Disetujui</h3>
   <p>Pengajuan <code><?= h($hasil_cek['kode_pengajuan']) ?></code> ditolak oleh Kurator pada <?= $hasil_cek['tanggal_proses'] ? h(date('d-m-Y H:i', strtotime($hasil_cek['tanggal_proses']))) . ' WIB' : '-' ?>. Anda dapat mengirim pengajuan baru dengan alasan yang jelas.</p>
   <div class="actions" style="margin-top:12px">
    <a class="btn alt" href="lupa_sandi.php">Buat Pengajuan Baru</a>
   </div>
  <?php endif; ?>
 </div>
 <?php endif; ?>

 <form class="form" action="lupa_sandi.php<?= $mode === 'cek' ? '?tab=cek' : '' ?>" method="POST">
  <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
  <input type="hidden" name="aksi" value="<?= h($mode) ?>">

  <div class="f">
   <label class="l" for="akun">Username atau Email Terdaftar <span class="req">*</span></label>
   <input type="text" id="akun" name="akun" required minlength="3" maxlength="100" placeholder="Contoh: budi_santoso atau nama@email.com" value="<?= h($akun_in) ?>" autocomplete="username">
  </div>
  <div class="f">
   <label class="l" for="lahir">Tanggal Lahir Terdaftar <span class="req">*</span> <em>verifikasi kepemilikan akun</em></label>
   <input type="date" id="lahir" name="lahir" required value="<?= h($lahir_in) ?>">
  </div>

  <?php if ($mode === 'ajukan'): ?>
  <div class="f">
   <label class="l" for="alasan">Keterangan / Alasan Pengajuan <em>opsional</em></label>
   <input type="text" id="alasan" name="alasan" maxlength="200" placeholder="Contoh: Lupa kata sandi akun anggota mahasiswa" value="<?= h($alasan_in) ?>">
  </div>
  <button type="submit" class="btn alt block">Kirim Pengajuan Reset ke Kurator</button>
  <?php else: ?>
  <button type="submit" class="btn alt block">Periksa Status &amp; Sandi Sementara</button>
  <?php endif; ?>
 </form>

 <p class="alt-link">Sudah ingat kata sandi? <a href="login.php">Kembali ke halaman Masuk</a></p>
</main>
<?php include 'layout/footer.php'; ?>
