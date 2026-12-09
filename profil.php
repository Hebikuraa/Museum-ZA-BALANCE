<?php
/* profil.php: Dashboard Profil Anggota/Kurator, Tiket Reservasi, Struk, Ubah Sandi, & Persetujuan Reset */
require_once 'koneksi.php';
require_once 'service/reservasi_helper.php';

wajib_login();
$pg = pengguna();

/* Ambil profil lengkap anggota dari MySQL */
$st_u = db()->prepare('SELECT * FROM anggota WHERE id_anggota = :id LIMIT 1');
$st_u->execute([':id' => (int)$pg['id']]);
$akun = $st_u->fetch();
if (!$akun) {
    unset($_SESSION['pengguna']);
    pindah('login.php');
}

$err_sandi = [];

/* Penanganan aksi POST di Dashboard Profil (Ubah Sandi & Persetujuan Reset Kurator) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi_profil = isset($_POST['aksi_profil']) ? (string)$_POST['aksi_profil'] : '';

    if ($aksi_profil === 'ubah_sandi') {
        $sandi_lama = isset($_POST['sandi_lama']) ? (string)$_POST['sandi_lama'] : '';
        $sandi_baru = isset($_POST['sandi_baru']) ? (string)$_POST['sandi_baru'] : '';
        $konfirmasi = isset($_POST['konfirmasi_baru']) ? (string)$_POST['konfirmasi_baru'] : '';

        if (!password_verify($sandi_lama, $akun['password_hash'])) {
            $err_sandi[] = 'Kata sandi saat ini tidak sesuai.';
        }
        if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,32}$/', $sandi_baru)) {
            $err_sandi[] = 'Kata sandi baru harus 8-32 karakter dan memuat kombinasi huruf serta angka.';
        }
        if ($sandi_baru !== $konfirmasi) {
            $err_sandi[] = 'Konfirmasi kata sandi baru tidak sama.';
        }
        if (!$err_sandi && password_verify($sandi_baru, $akun['password_hash'])) {
            $err_sandi[] = 'Kata sandi baru harus berbeda dari kata sandi yang sedang digunakan.';
        }

        if (!$err_sandi) {
            $hash_baru = password_hash($sandi_baru, PASSWORD_DEFAULT);
            db()->prepare('UPDATE anggota SET password_hash = :ph WHERE id_anggota = :id')
                ->execute([':ph' => $hash_baru, ':id' => (int)$akun['id_anggota']]);
            db()->prepare("UPDATE reset_sandi SET sudah_diganti = 1, sandi_sementara = NULL WHERE id_anggota = :id AND status = 'disetujui'")
                ->execute([':id' => (int)$akun['id_anggota']]);
            session_regenerate_id(true);
            flash('ok', 'Kata sandi akun Anda berhasil diperbarui secara permanen.');
            pindah('profil.php#keamanan-akun');
        }
    } elseif (($aksi_profil === 'setujui_reset' || $aksi_profil === 'tolak_reset') && adalah_admin()) {
        $id_reset = isset($_POST['id_reset']) ? (int)$_POST['id_reset'] : 0;
        $st_cek   = db()->prepare("SELECT r.*, a.username, a.nama_lengkap, a.peran
                                   FROM reset_sandi r
                                   JOIN anggota a ON r.id_anggota = a.id_anggota
                                   WHERE r.id_reset = :id AND r.status = 'menunggu' LIMIT 1");
        $st_cek->execute([':id' => $id_reset]);
        $req = $st_cek->fetch();

        if (!$req || in_array($req['peran'], ['admin', 'kurator'], true)) {
            flash('err', 'Pengajuan reset tidak ditemukan atau sudah diproses.');
            pindah('profil.php#pengajuan-reset');
        }

        if ($aksi_profil === 'tolak_reset') {
            db()->prepare("UPDATE reset_sandi SET status = 'ditolak', tanggal_proses = NOW() WHERE id_reset = :id")
                ->execute([':id' => $id_reset]);
            flash('ok', 'Pengajuan reset ' . $req['kode_pengajuan'] . ' (@' . $req['username'] . ') telah ditolak.');
            pindah('profil.php#pengajuan-reset');
        }

        $kustom = isset($_POST['sandi_sementara']) ? trim((string)$_POST['sandi_sementara']) : '';
        if ($kustom !== '' && !preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,32}$/', $kustom)) {
            flash('err', 'Sandi sementara kustom harus 8-32 karakter dan memuat huruf serta angka.');
            pindah('profil.php#pengajuan-reset');
        }
        $sandi_temp = $kustom !== '' ? $kustom : ('ZaB-' . random_int(100000, 999999));
        $hash_temp  = password_hash($sandi_temp, PASSWORD_DEFAULT);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE anggota SET password_hash = :ph WHERE id_anggota = :ida')
                ->execute([':ph' => $hash_temp, ':ida' => (int)$req['id_anggota']]);
            $pdo->prepare("UPDATE reset_sandi
                           SET status = 'disetujui', sandi_sementara = :ss, sudah_diganti = 0, tanggal_proses = NOW()
                           WHERE id_reset = :idr")
                ->execute([':ss' => $sandi_temp, ':idr' => $id_reset]);
            $pdo->commit();
            flash('ok', 'Pengajuan ' . $req['kode_pengajuan'] . ' (@' . $req['username'] . ') disetujui! Kata sandi sementara: ' . $sandi_temp);
        } catch (Exception $e) {
            $pdo->rollBack();
            flash('err', 'Gagal memproses persetujuan reset kata sandi.');
        }
        pindah('profil.php#pengajuan-reset');
    }
}

$peran_museum = role_museum([
    'peran'            => $akun['peran'],
    'kategori_anggota' => $akun['kategori_anggota'],
]);

/* Cek apakah pengguna sedang memakai kata sandi sementara hasil reset Kurator */
$st_tmp = db()->prepare("SELECT kode_pengajuan FROM reset_sandi WHERE id_anggota = :id AND status = 'disetujui' AND sudah_diganti = 0 LIMIT 1");
$st_tmp->execute([':id' => (int)$akun['id_anggota']]);
$pakai_sandi_sementara = $st_tmp->fetch();

/* Ambil seluruh reservasi milik akun yang sedang login */
$st_res = db()->prepare('SELECT * FROM reservasi_tur WHERE id_anggota = :id ORDER BY id_reservasi DESC');
$st_res->execute([':id' => (int)$akun['id_anggota']]);
$daftar_reservasi = $st_res->fetchAll();

$jml_lunas     = 0;
$jml_menunggu  = 0;
$total_belanja = 0;
foreach ($daftar_reservasi as $rv) {
    if ($rv['status_bayar'] === 'lunas') {
        $jml_lunas++;
        $total_belanja += (int)$rv['total_bayar'];
    } else {
        $jml_menunggu++;
    }
}

/* Khusus Kurator / Admin: ambil pengajuan reset kata sandi & rekap seluruh reservasi pengunjung */
$daftar_reset       = [];
$jml_reset_menunggu = 0;
$semua_transaksi    = [];
$jadwal_tur_kurator = [];
$admin_tot_lunas    = 0;
$admin_tot_menunggu = 0;
$admin_pendapatan   = 0;

if (adalah_admin()) {
    $daftar_reset = db()->query("SELECT r.*, a.username, a.email, a.nama_lengkap, a.kategori_anggota, a.lembaga_asal
                                 FROM reset_sandi r
                                 JOIN anggota a ON r.id_anggota = a.id_anggota
                                 ORDER BY FIELD(r.status, 'menunggu', 'disetujui', 'ditolak'), r.id_reset DESC")->fetchAll();
    foreach ($daftar_reset as $dr) {
        if ($dr['status'] === 'menunggu') { $jml_reset_menunggu++; }
    }

    $semua_transaksi = db()->query('SELECT r.*, a.username, a.email, a.nama_lengkap AS nama_akun, a.kategori_anggota, a.peran
                                    FROM reservasi_tur r
                                    JOIN anggota a ON r.id_anggota = a.id_anggota
                                    ORDER BY r.id_reservasi DESC')->fetchAll();
    foreach ($semua_transaksi as $tr) {
        if ($tr['status_bayar'] === 'lunas') {
            $admin_tot_lunas++;
            $admin_pendapatan += (int)$tr['total_bayar'];
        } else {
            $admin_tot_menunggu++;
        }
    }
} elseif (adalah_kurator()) {
    $jadwal_tur_kurator = db()->query("SELECT nama_pemesan, jenis_tur, kategori_pemesan, sesi_kunjungan, tanggal_kunjungan, jumlah_peserta, jumlah_pemandu, status_bayar
                                       FROM reservasi_tur
                                       WHERE status_bayar = 'lunas'
                                       ORDER BY tanggal_kunjungan ASC, id_reservasi DESC")->fetchAll();
}

$judul   = 'Dashboard Profil';
$halaman = 'profil';
include 'layout/header.php';
?>
<div class="wrap">
<aside aria-label="Menu dashboard profil">
 <a class="back" href="index.php">&larr; Kembali ke Beranda</a>
 <h2>Menu Dashboard</h2>
 <ul>
  <li><a href="#info-profil"><span>Identitas &amp; Role Museum</span></a></li>
  <li><a href="#tiket-saya"><span>Tiket Tur Saya</span><span class="jml"><?= $jml_lunas ?></span></a></li>
  <li><a href="#riwayat-pembayaran"><span>Riwayat &amp; Bukti Struk</span><span class="jml"><?= count($daftar_reservasi) ?></span></a></li>
  <li><a href="#keamanan-akun"><span>Ubah Kata Sandi</span></a></li>
  <?php if (adalah_admin()): ?>
  <li><a href="#pengajuan-reset"><span>Persetujuan Reset Sandi</span><span class="jml"><?= $jml_reset_menunggu ?></span></a></li>
  <li><a href="#rekap-pengunjung"><span>Rekap Transaksi Pengunjung</span><span class="jml"><?= count($semua_transaksi) ?></span></a></li>
  <?php elseif (adalah_kurator()): ?>
  <li><a href="#jadwal-kurator"><span>Jadwal Kunjungan Tur</span><span class="jml"><?= count($jadwal_tur_kurator) ?></span></a></li>
  <?php endif; ?>
 </ul>
 <h2>Aksi Cepat</h2>
 <ul>
  <li><a href="layanan.php"><span>+ Reservasi Tur Baru</span></a></li>
  <li><a href="katalog.php"><span>Jelajahi Katalog Koleksi</span></a></li>
  <?php if (bisa_kelola_koleksi()): ?>
  <li><a href="tambah_koleksi.php"><span>+ Tambah Koleksi Museum</span></a></li>
  <li><a href="hapus_koleksi.php"><span>Menu Hapus Koleksi</span></a></li>
  <?php endif; ?>
  <li><a href="logout.php"><span>Keluar Akun</span></a></li>
 </ul>
</aside>

<main id="konten">
 <div class="breadcrumb"><a href="index.php">Beranda</a> &gt; Dashboard Profil</div>

 <?php if ($pakai_sandi_sementara): ?>
 <div class="info-akun-tur" style="background:#fff9e6;border-color:#e6c45c;border-left-color:#c79100">
  <b>Peringatan Keamanan:</b> Anda masuk menggunakan <b>Kata Sandi Sementara</b> dari pengajuan <code><?= h($pakai_sandi_sementara['kode_pengajuan']) ?></code>. Segera buat kata sandi baru Anda pada bagian <a href="#keamanan-akun"><b>Ubah Kata Sandi &darr;</b></a>.
 </div>
 <?php endif; ?>

 <?php if (adalah_admin() && $jml_reset_menunggu > 0): ?>
 <div class="info-akun-tur" style="background:#fff8ed;border-color:#e2b525;border-left-color:#14120e">
  Terdapat <b><?= $jml_reset_menunggu ?> pengajuan lupa kata sandi</b> anggota yang menunggu persetujuan Admin Sistem. <a href="#pengajuan-reset"><b>Tinjau &amp; Setujui Sekarang &darr;</b></a>
 </div>
 <?php endif; ?>

 <section class="profil-hero" id="info-profil" aria-label="Identitas anggota museum">
  <div class="profil-kiri">
   <div class="profil-besar-avatar" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($akun['nama_lengkap'], 0, 1))) ?></div>
   <div>
    <span class="lencana-role <?= bisa_kelola_koleksi() ? 'kurator' : '' ?>"><?= h($peran_museum) ?></span>
    <h2>Hi, <?= h($akun['nama_lengkap']) ?>!</h2>
    <p class="sapaan-dash">
     <?php if (adalah_admin()): ?>
      Selamat datang di Dashboard Admin Sistem Museum ZA Balance. Kelola otorisasi reset kata sandi anggota, pantau rekap transaksi &amp; keuangan pengunjung, serta awasi seluruh katalog koleksi di sini.
     <?php elseif (adalah_kurator()): ?>
      Selamat datang di Dashboard Kurator Museum ZA Balance. Fokus kelola katalog karya seni &amp; arsip, atur letak lantai galeri pameran, serta pantau jadwal rombongan tur yang akan berkunjung.
     <?php else: ?>
      Selamat datang di Dashboard Museum ZA Balance. Pantau tiket reservasi tur Anda, unduh bukti pembayaran resmi, serta kelola keamanan akun Anda di sini.
     <?php endif; ?>
    </p>
    <p class="profil-meta">@<?= h($akun['username']) ?> &middot; <?= h($akun['email']) ?></p>
    <p class="profil-sub">
     Kategori: <b><?= h($akun['kategori_anggota']) ?></b> &middot;
     Instansi: <b><?= h($akun['lembaga_asal']) ?></b> &middot;
     Bergabung: <b><?= h(date('d-m-Y', strtotime($akun['tanggal_daftar']))) ?></b>
     <?php if (!empty($akun['minat'])): ?>
     <br>Minat Koleksi: <b><?= h($akun['minat']) ?></b>
     <?php endif; ?>
    </p>
   </div>
  </div>
  <div class="profil-aksi">
   <?php if (bisa_kelola_koleksi()): ?>
   <a class="btn alt" href="katalog.php">Kelola Koleksi &amp; Lantai</a>
   <a class="btn ghost-terang" href="tambah_koleksi.php">+ Tambah Koleksi</a>
   <?php else: ?>
   <a class="btn alt" href="layanan.php">+ Pesan Reservasi Tur</a>
   <?php endif; ?>
  </div>
 </section>

 <section class="dash-stat-grid" aria-label="Ringkasan aktivitas akun">
  <div class="dash-stat">
   <span>Role Keanggotaan</span>
   <strong><?= h($peran_museum) ?></strong>
  </div>
  <div class="dash-stat">
   <span>Tiket Resmi Aktif</span>
   <strong><?= $jml_lunas ?> Tiket</strong>
  </div>
  <div class="dash-stat">
   <span>Menunggu Pembayaran</span>
   <strong><?= $jml_menunggu ?> Pesanan</strong>
  </div>
  <div class="dash-stat">
   <span>Total Pembayaran Lunas</span>
   <strong><?= h(rupiah($total_belanja)) ?></strong>
  </div>
 </section>

 <section class="dash-seksi" id="tiket-saya" aria-label="Daftar tiket reservasi saya">
  <div class="kepala-seksi">
   <div>
    <h2>Tiket Tur &amp; Reservasi Saya</h2>
    <p>Setiap reservasi yang telah dibayar otomatis menampilkan tiket resmi berbarcode yang siap diunduh (PNG) atau dicetak.</p>
   </div>
  </div>

  <?php if (!$daftar_reservasi): ?>
  <div class="kosong">
   <p style="margin:0 0 14px">Anda belum memiliki reservasi atau tiket tur pemandu.</p>
   <a class="btn alt" href="layanan.php">Buat Reservasi Tur Pertama &rarr;</a>
  </div>
  <?php else: ?>
   <?php foreach ($daftar_reservasi as $rv):
    $id_rv    = (int)$rv['id_reservasi'];
    $is_lunas = ($rv['status_bayar'] === 'lunas');
    $svg_id   = 'dash-tiket-svg-' . $id_rv;
    $cetak_id = 'dash-cetak-tiket-' . $id_rv;
    $struk_id = 'dash-struk-' . $id_rv;
   ?>
   <article class="kartu-tiket-dash" id="reservasi-<?= $id_rv ?>">
    <div class="kepala-tiket-dash">
     <div>
      <span class="lencana-status <?= $is_lunas ? 'lunas' : 'menunggu' ?>">
       <?= $is_lunas ? 'LUNAS &middot; TIKET TERBIT' : 'MENUNGGU PEMBAYARAN' ?>
      </span>
      <h3><?= h($rv['jenis_tur']) ?> &mdash; <?= h(format_tanggal_indo($rv['tanggal_kunjungan'])) ?></h3>
      <p class="sub-tiket-dash">
       Booking: <code><?= h($rv['kode_booking']) ?></code> &middot;
       Sesi: <b><?= h($rv['sesi_kunjungan']) ?></b> &middot;
       Peserta: <b><?= (int)$rv['jumlah_peserta'] ?> orang (<?= (int)$rv['jumlah_pemandu'] ?> pemandu)</b> &middot;
       Total: <b><?= h(rupiah($rv['total_bayar'])) ?></b>
      </p>
     </div>
     <div class="actions">
      <?php if (!$is_lunas): ?>
      <a class="btn alt" href="pembayaran.php?id=<?= $id_rv ?>">Bayar Sekarang &rarr;</a>
      <?php else: ?>
      <button type="button" class="btn alt btn-aksi-unduh-svg" data-svg="<?= h($svg_id) ?>" data-nama="Tiket-<?= h($rv['kode_tiket']) ?>.png" data-w="1800" data-h="700">Unduh Tiket (PNG)</button>
      <button type="button" class="btn btn-aksi-cetak-elemen" data-target="<?= h($cetak_id) ?>">Cetak Tiket</button>
      <?php endif; ?>
     </div>
    </div>

    <?php if ($is_lunas): ?>
     <div id="<?= h($cetak_id) ?>" class="wadah-tiket-svg" style="margin-top:14px">
      <?= tiket_reservasi_svg($rv, $svg_id) ?>
     </div>
     <details class="lipat-struk">
      <summary>Lihat Bukti Pembayaran / Struk Resmi (<?= h($rv['kode_referensi']) ?>)</summary>
      <div style="margin-top:14px">
       <?= struk_pembayaran_html($rv, $struk_id) ?>
      </div>
     </details>
    <?php else: ?>
     <p class="catatan-menunggu">Tiket berbarcode belum terbit karena pembayaran belum diselesaikan. Klik <b>Bayar Sekarang</b> untuk memilih metode pembayaran dan menerbitkan tiket.</p>
    <?php endif; ?>
   </article>
   <?php endforeach; ?>
  <?php endif; ?>
 </section>

 <section class="dash-seksi" id="riwayat-pembayaran" aria-label="Riwayat pembayaran dan bukti struk">
  <h2>Riwayat Pembayaran &amp; Bukti Struk</h2>
  <p>Daftar lengkap riwayat pemesanan, metode pembayaran, waktu pelunasan, serta akses cepat bukti struk pembayaran Anda.</p>

  <?php if (!$daftar_reservasi): ?>
  <div class="kosong">Belum ada riwayat transaksi pembayaran pada akun ini.</div>
  <?php else: ?>
  <div class="tabel-wrap">
   <table class="tabel-katalog">
    <thead>
     <tr>
      <th scope="col">No</th>
      <th scope="col">Kode Booking / Ref</th>
      <th scope="col">Tur &amp; Jadwal</th>
      <th scope="col">Metode &amp; Waktu Bayar</th>
      <th scope="col">Nominal</th>
      <th scope="col">Status</th>
      <th scope="col">Tiket &amp; Struk</th>
     </tr>
    </thead>
    <tbody>
     <?php $no = 1; foreach ($daftar_reservasi as $rv):
      $id_rv    = (int)$rv['id_reservasi'];
      $is_lunas = ($rv['status_bayar'] === 'lunas');
     ?>
     <tr>
      <td><?= $no++ ?></td>
      <td>
       <code><?= h($rv['kode_booking']) ?></code>
       <?php if ($is_lunas): ?>
       <span class="sub-lokasi">Ref: <?= h($rv['kode_referensi']) ?></span>
       <span class="sub-lokasi">Tiket: <b><?= h($rv['kode_tiket']) ?></b></span>
       <?php endif; ?>
      </td>
      <td>
       <b><?= h($rv['jenis_tur']) ?></b>
       <span class="sub-lokasi"><?= h(format_tanggal_indo($rv['tanggal_kunjungan'])) ?> &middot; <?= h($rv['sesi_kunjungan']) ?></span>
       <span class="sub-lokasi"><?= (int)$rv['jumlah_peserta'] ?> peserta (<?= h($rv['kategori_pemesan']) ?>)</span>
      </td>
      <td>
       <?php if ($is_lunas): ?>
       <b><?= h($rv['metode_bayar']) ?></b>
       <span class="sub-lokasi"><?= h(date('d-m-Y H:i', strtotime($rv['tanggal_bayar']))) ?> WIB</span>
       <?php else: ?>
       <span class="sub-lokasi">Belum dipilih</span>
       <?php endif; ?>
      </td>
      <td><b><?= h(rupiah($rv['total_bayar'])) ?></b></td>
      <td>
       <span class="lencana-status <?= $is_lunas ? 'lunas' : 'menunggu' ?>"><?= $is_lunas ? 'LUNAS' : 'Menunggu' ?></span>
      </td>
      <td class="aksi-tabel">
       <?php if ($is_lunas): ?>
       <a class="btn-kecil alt" href="pembayaran.php?id=<?= $id_rv ?>#bukti-struk">Struk &amp; Tiket</a>
       <button type="button" class="btn-kecil btn-aksi-cetak-elemen" data-target="dash-struk-<?= $id_rv ?>">Cetak Struk</button>
       <?php else: ?>
       <a class="btn-kecil alt" href="pembayaran.php?id=<?= $id_rv ?>">Bayar &rarr;</a>
       <?php endif; ?>
      </td>
     </tr>
     <?php endforeach; ?>
    </tbody>
   </table>
  </div>
  <?php endif; ?>
 </section>

 <section class="dash-seksi" id="keamanan-akun" aria-label="Keamanan akun dan ubah kata sandi">
  <h2>Keamanan Akun &amp; Ubah Kata Sandi</h2>
  <p>Perbarui kata sandi akun Anda kapan saja (termasuk mengganti kata sandi sementara hasil reset menjadi kata sandi pilihan sendiri).</p>

  <?php if ($err_sandi): ?>
  <div class="notis" style="margin-top:0;margin-bottom:14px"><ul><?php foreach ($err_sandi as $es) { echo '<li>' . h($es) . '</li>'; } ?></ul></div>
  <?php endif; ?>

  <form class="form" action="profil.php#keamanan-akun" method="POST" style="margin-top:12px">
   <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
   <input type="hidden" name="aksi_profil" value="ubah_sandi">
   <div class="f">
    <label class="l" for="sandi_lama">Kata Sandi Saat Ini <?= $pakai_sandi_sementara ? '<em>(masukkan kata sandi sementara Anda)</em>' : '' ?> <span class="req">*</span></label>
    <input type="password" id="sandi_lama" name="sandi_lama" required minlength="8" maxlength="32" placeholder="Masukkan kata sandi aktif saat ini" autocomplete="current-password">
   </div>
   <div class="row">
    <div class="f">
     <label class="l" for="sandi_baru">Kata Sandi Baru <span class="req">*</span> <em>8&ndash;32 karakter, huruf &amp; angka</em></label>
     <input type="password" id="sandi_baru" name="sandi_baru" required minlength="8" maxlength="32" pattern="(?=.*[A-Za-z])(?=.*\d).{8,32}" placeholder="Minimal 8 karakter huruf &amp; angka" autocomplete="new-password">
    </div>
    <div class="f">
     <label class="l" for="konfirmasi_baru">Ulangi Kata Sandi Baru <span class="req">*</span></label>
     <input type="password" id="konfirmasi_baru" name="konfirmasi_baru" required minlength="8" maxlength="32" placeholder="Ulangi kata sandi baru" autocomplete="new-password">
    </div>
   </div>
   <div class="f">
    <label class="agree"><input type="checkbox" id="lihat-ubah"> Tampilkan kata sandi</label>
   </div>
   <div class="actions">
    <button type="submit" class="btn alt">Simpan Kata Sandi Baru</button>
   </div>
  </form>
  <script>
  (function(){
   var l=document.getElementById('sandi_lama'),b=document.getElementById('sandi_baru'),k=document.getElementById('konfirmasi_baru'),ck=document.getElementById('lihat-ubah');
   function v(){if(k)k.setCustomValidity(k.value&&k.value!==b.value?'Konfirmasi kata sandi baru tidak sama':'');}
   if(b&&k){b.addEventListener('input',v);k.addEventListener('input',v);}
   if(ck){ck.addEventListener('change',function(){var t=this.checked?'text':'password';l.type=t;b.type=t;k.type=t;});}
  })();
  </script>
 </section>

 <?php if (adalah_admin()): ?>
 <section class="dash-seksi panel-kurator" id="pengajuan-reset" aria-label="Persetujuan pengajuan lupa kata sandi">
  <span class="eyebrow" style="margin-bottom:8px">Otorisasi Khusus Admin Sistem</span>
  <h2>Persetujuan Reset Kata Sandi Anggota</h2>
  <p>Tinjau permintaan lupa kata sandi dari anggota terdaftar. Saat disetujui, sistem memperbarui database dengan <b>Kata Sandi Sementara</b> (otomatis atau kustom) agar anggota dapat kembali masuk.</p>

  <?php if (!$daftar_reset): ?>
  <div class="kosong">Belum ada pengajuan lupa kata sandi dari anggota.</div>
  <?php else: ?>
  <div class="tabel-wrap">
   <table class="tabel-katalog">
    <thead>
     <tr>
      <th scope="col">Kode Pengajuan</th>
      <th scope="col">Anggota Pemohon</th>
      <th scope="col">Alasan &amp; Waktu Ajuan</th>
      <th scope="col">Status / Sandi Sementara</th>
      <th scope="col">Aksi Admin</th>
     </tr>
    </thead>
    <tbody>
     <?php foreach ($daftar_reset as $dr):
      $st_dr   = $dr['status'];
      $role_dr = role_museum(['peran' => 'anggota', 'kategori_anggota' => $dr['kategori_anggota']]);
     ?>
     <tr>
      <td>
       <code><?= h($dr['kode_pengajuan']) ?></code>
      </td>
      <td>
       <b><?= h($dr['nama_lengkap']) ?></b>
       <span class="sub-lokasi">@<?= h($dr['username']) ?> &middot; <?= h($role_dr) ?></span>
       <span class="sub-lokasi"><?= h($dr['email']) ?></span>
      </td>
      <td>
       <?= h($dr['alasan_reset'] ?: '-') ?>
       <span class="sub-lokasi">Diajukan: <?= h(date('d-m-Y H:i', strtotime($dr['tanggal_ajuan']))) ?> WIB</span>
      </td>
      <td>
       <?php if ($st_dr === 'menunggu'): ?>
        <span class="lencana-status menunggu">Menunggu Persetujuan</span>
       <?php elseif ($st_dr === 'disetujui'): ?>
        <span class="lencana-status lunas">Disetujui</span>
        <?php if ((int)$dr['sudah_diganti'] === 1 || empty($dr['sandi_sementara'])): ?>
         <span class="sub-lokasi">Sandi telah diganti mandiri oleh anggota</span>
        <?php else: ?>
         <span class="sub-lokasi">Sandi Sementara: <code><?= h($dr['sandi_sementara']) ?></code></span>
        <?php endif; ?>
       <?php else: ?>
        <span class="lencana-status bahaya-kecil">Ditolak</span>
       <?php endif; ?>
      </td>
      <td class="aksi-tabel">
       <?php if ($st_dr === 'menunggu'): ?>
        <form class="form-setujui-reset" method="post" action="profil.php#pengajuan-reset">
         <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
         <input type="hidden" name="id_reset" value="<?= (int)$dr['id_reset'] ?>">
         <input type="text" name="sandi_sementara" class="input-sandi-kecil" minlength="8" maxlength="32" pattern="(?=.*[A-Za-z])(?=.*\d).{8,32}" placeholder="Kosong = otomatis" title="Opsional: isi sandi sementara kustom (8-32 karakter huruf & angka), atau kosongkan untuk otomatis">
         <button type="submit" name="aksi_profil" value="setujui_reset" class="btn-kecil alt">Setujui</button>
         <button type="submit" name="aksi_profil" value="tolak_reset" class="btn-kecil danger" formnovalidate onclick="return confirm('Tolak pengajuan reset sandi ini?')">Tolak</button>
        </form>
       <?php else: ?>
        <span class="sub-lokasi">Diproses <?= $dr['tanggal_proses'] ? h(date('d-m-Y H:i', strtotime($dr['tanggal_proses']))) : '-' ?></span>
       <?php endif; ?>
      </td>
     </tr>
     <?php endforeach; ?>
    </tbody>
   </table>
  </div>
  <?php endif; ?>
 </section>

 <section class="dash-seksi panel-kurator" id="rekap-pengunjung" aria-label="Pantauan seluruh reservasi pengunjung">
  <span class="eyebrow" style="margin-bottom:8px">Panel Khusus Admin Sistem</span>
  <h2>Rekap Seluruh Reservasi &amp; Transaksi Pengunjung</h2>
  <p>Pantau seluruh tiket tur dan riwayat pembayaran dari semua akun anggota yang terdaftar di basis data MySQL.</p>

  <div class="dash-stat-grid" style="margin:18px 0 22px">
   <div class="dash-stat">
    <span>Total Semua Pesanan</span>
    <strong><?= count($semua_transaksi) ?> Reservasi</strong>
   </div>
   <div class="dash-stat">
    <span>Tiket Lunas Terbit</span>
    <strong><?= $admin_tot_lunas ?> Tiket</strong>
   </div>
   <div class="dash-stat">
    <span>Menunggu Pembayaran</span>
    <strong><?= $admin_tot_menunggu ?> Pesanan</strong>
   </div>
   <div class="dash-stat">
    <span>Total Pendapatan Lunas</span>
    <strong><?= h(rupiah($admin_pendapatan)) ?></strong>
   </div>
  </div>

  <?php if (!$semua_transaksi): ?>
  <div class="kosong">Belum ada transaksi reservasi pengunjung di database.</div>
  <?php else: ?>
  <div class="tabel-wrap">
   <table class="tabel-katalog">
    <thead>
     <tr>
      <th scope="col">No</th>
      <th scope="col">Pengunjung &amp; Role</th>
      <th scope="col">Kode Tiket / Ref</th>
      <th scope="col">Layanan Tur &amp; Jadwal</th>
      <th scope="col">Metode Bayar</th>
      <th scope="col">Total</th>
      <th scope="col">Status</th>
      <th scope="col">Aksi</th>
     </tr>
    </thead>
    <tbody>
     <?php $na = 1; foreach ($semua_transaksi as $tr):
      $lunas_tr = ($tr['status_bayar'] === 'lunas');
      $role_tr  = role_museum(['peran' => $tr['peran'], 'kategori_anggota' => $tr['kategori_anggota']]);
     ?>
     <tr>
      <td><?= $na++ ?></td>
      <td>
       <b><?= h($tr['nama_pemesan']) ?></b>
       <span class="sub-lokasi">@<?= h($tr['username']) ?> &middot; <?= h($role_tr) ?></span>
      </td>
      <td>
       <code><?= h($lunas_tr ? $tr['kode_tiket'] : $tr['kode_booking']) ?></code>
       <?php if ($lunas_tr): ?><span class="sub-lokasi"><?= h($tr['kode_referensi']) ?></span><?php endif; ?>
      </td>
      <td>
       <b><?= h($tr['jenis_tur']) ?></b>
       <span class="sub-lokasi"><?= h(format_tanggal_indo($tr['tanggal_kunjungan'])) ?> &middot; <?= (int)$tr['jumlah_peserta'] ?> org</span>
      </td>
      <td>
       <?= $lunas_tr ? h($tr['metode_bayar']) : '<span class="sub-lokasi">-</span>' ?>
       <?php if ($lunas_tr && $tr['tanggal_bayar']): ?><span class="sub-lokasi"><?= h(date('d-m-Y H:i', strtotime($tr['tanggal_bayar']))) ?></span><?php endif; ?>
      </td>
      <td><b><?= h(rupiah($tr['total_bayar'])) ?></b></td>
      <td><span class="lencana-status <?= $lunas_tr ? 'lunas' : 'menunggu' ?>"><?= $lunas_tr ? 'LUNAS' : 'Menunggu' ?></span></td>
      <td class="aksi-tabel">
       <a class="btn-kecil alt" href="pembayaran.php?id=<?= (int)$tr['id_reservasi'] ?>">Cek Tiket &amp; Struk</a>
      </td>
     </tr>
     <?php endforeach; ?>
    </tbody>
   </table>
  </div>
  <?php endif; ?>
 </section>
 <?php elseif (adalah_kurator()): ?>
 <section class="dash-seksi panel-kurator" id="jadwal-kurator" aria-label="Jadwal kunjungan tur untuk Kurator">
  <span class="eyebrow" style="margin-bottom:8px">Panel Khusus Kurator Museum</span>
  <h2>Jadwal Kunjungan Tur Terjadwal</h2>
  <p>Daftar rombongan tur yang sudah lunas untuk membantu persiapan pemandu dan ruang galeri (tanpa data keuangan/administrasi akun).</p>
  <?php if (!$jadwal_tur_kurator): ?>
  <div class="kosong">Belum ada jadwal rombongan tur berstatus lunas saat ini.</div>
  <?php else: ?>
  <div class="tabel-wrap">
   <table class="tabel-katalog">
    <thead>
     <tr>
      <th scope="col">No</th>
      <th scope="col">Tanggal &amp; Sesi</th>
      <th scope="col">Jenis Tur</th>
      <th scope="col">Koordinator &amp; Kategori</th>
      <th scope="col">Peserta &amp; Pemandu</th>
     </tr>
    </thead>
    <tbody>
     <?php $nk = 1; foreach ($jadwal_tur_kurator as $jk): ?>
     <tr>
      <td><?= $nk++ ?></td>
      <td>
       <b><?= h(format_tanggal_indo($jk['tanggal_kunjungan'])) ?></b>
       <span class="sub-lokasi"><?= h($jk['sesi_kunjungan']) ?></span>
      </td>
      <td><b><?= h($jk['jenis_tur']) ?></b></td>
      <td>
       <?= h($jk['nama_pemesan']) ?>
       <span class="sub-lokasi"><?= h($jk['kategori_pemesan']) ?></span>
      </td>
      <td>
       <b><?= (int)$jk['jumlah_peserta'] ?> peserta</b>
       <span class="sub-lokasi"><?= (int)$jk['jumlah_pemandu'] ?> pemandu (<?= h(pembagian_grup_pemandu($jk['jumlah_peserta'], $jk['jumlah_pemandu'])) ?>)</span>
      </td>
     </tr>
     <?php endforeach; ?>
    </tbody>
   </table>
  </div>
  <?php endif; ?>
 </section>
 <?php endif; ?>

 <?= script_cetak_dan_unduh_dokumen() ?>
</main>
</div>
<?php include 'layout/footer.php'; ?>
