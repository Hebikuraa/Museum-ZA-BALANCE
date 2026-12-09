<?php
/* pembayaran.php: Halaman Checkout & Simulasi Pembayaran Reservasi Tur Museum ZA Balance */
require_once 'koneksi.php';
require_once 'service/reservasi_helper.php';

wajib_login();
$pg = pengguna();

$id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);
if ($id <= 0) {
    flash('err', 'Data reservasi tidak ditemukan.');
    pindah('profil.php');
}

$st = db()->prepare('SELECT r.*, a.username, a.email, a.nama_lengkap AS nama_akun
                     FROM reservasi_tur r
                     JOIN anggota a ON r.id_anggota = a.id_anggota
                     WHERE r.id_reservasi = :id LIMIT 1');
$st->execute([':id' => $id]);
$r = $st->fetch();

if (!$r || ((int)$r['id_anggota'] !== (int)$pg['id'] && !adalah_admin())) {
    flash('err', 'Anda tidak memiliki akses ke halaman pembayaran tersebut.');
    pindah('profil.php');
}

$daftar_metode = daftar_metode_bayar();
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = isset($_POST['aksi']) ? (string)$_POST['aksi'] : 'bayar';

    if ($aksi === 'batal' && $r['status_bayar'] === 'menunggu') {
        db()->prepare("DELETE FROM reservasi_tur WHERE id_reservasi = :id AND status_bayar = 'menunggu'")
            ->execute([':id' => $id]);
        flash('ok', 'Reservasi ' . $r['kode_booking'] . ' berhasil dibatalkan.');
        pindah('profil.php');
    }

    if ($aksi === 'bayar') {
        if ($r['status_bayar'] === 'lunas') {
            pindah('pembayaran.php?id=' . $id);
        }
        $metode = isset($_POST['metode_bayar']) ? trim((string)$_POST['metode_bayar']) : '';
        if (!isset($daftar_metode[$metode])) {
            $err[] = 'Pilih salah satu metode pembayaran terlebih dahulu.';
        } else {
            $catatan_log = $r['nama_pemesan'] . ' / ' . $r['jenis_tur'] . ' / ' . $r['tanggal_kunjungan'] . ' / ' . $r['jumlah_peserta'] . ' org / ' . $r['total_bayar'];
            $kode_tiket  = buat_kode_tiket_unik($catatan_log);
            $kode_ref    = buat_kode_referensi();

            $upd = db()->prepare("UPDATE reservasi_tur
                                  SET status_bayar = 'lunas',
                                      kode_tiket = :kt,
                                      metode_bayar = :mb,
                                      kode_referensi = :kr,
                                      tanggal_bayar = NOW()
                                  WHERE id_reservasi = :id AND status_bayar = 'menunggu'");
            $upd->execute([
                ':kt' => $kode_tiket,
                ':mb' => $metode,
                ':kr' => $kode_ref,
                ':id' => $id,
            ]);

            flash('ok', 'Pembayaran berhasil! Tiket resmi (' . $kode_tiket . ') dan struk bukti pembayaran telah diterbitkan serta disimpan di Dashboard Profil Anda.');
            pindah('pembayaran.php?id=' . $id . '&terbit=1');
        }
    }
}

$lunas   = ($r['status_bayar'] === 'lunas');
$judul   = $lunas ? 'Tiket & Bukti Pembayaran' : 'Pembayaran Reservasi Tur';
$halaman = 'layanan';
include 'layout/header.php';

/* Kelompokkan metode pembayaran untuk tampilan rapi */
$grup_metode = [];
foreach ($daftar_metode as $kunci => $info) {
    $grup_metode[$info['grup']][$kunci] = $info;
}
$nomor_va_suffix = str_pad((string)((int)$r['id_reservasi'] + 20260000), 10, '0', STR_PAD_LEFT);
?>
<div class="wrap">
<aside aria-label="Navigasi pembayaran">
 <a class="back" href="profil.php">&larr; Ke Dashboard Profil</a>
 <h2>Status Transaksi</h2>
 <ul class="tips">
  <li>Kode Booking: <b><?= h($r['kode_booking']) ?></b></li>
  <li>Status: <b><?= $lunas ? 'LUNAS' : 'Menunggu Pembayaran' ?></b></li>
  <?php if ($lunas): ?>
  <li>Kode Tiket: <b><?= h($r['kode_tiket']) ?></b></li>
  <?php endif; ?>
  <li>Total: <b><?= h(rupiah($r['total_bayar'])) ?></b></li>
 </ul>
 <h2>Pintasan</h2>
 <ul>
  <li><a href="profil.php"><span>Tiket &amp; Riwayat Saya</span></a></li>
  <li><a href="layanan.php"><span>Buat Reservasi Baru</span></a></li>
  <li><a href="katalog.php"><span>Katalog Koleksi</span></a></li>
 </ul>
</aside>

<main id="konten">
 <div class="breadcrumb"><a href="index.php">Beranda</a> &gt; <a href="layanan.php">Reservasi Tur</a> &gt; <?= $lunas ? 'Tiket &amp; Bukti Pembayaran' : 'Pembayaran' ?></div>

 <div class="alur-langkah" aria-label="Tahapan reservasi">
  <div class="langkah selesai"><span>1</span> Isi Reservasi</div>
  <div class="langkah <?= $lunas ? 'selesai' : 'aktif' ?>"><span>2</span> Pembayaran</div>
  <div class="langkah <?= $lunas ? 'aktif selesai' : '' ?>"><span>3</span> Tiket &amp; Struk Terbit</div>
 </div>

 <?php if (!$lunas): ?>
  <h2>Pembayaran Reservasi Tur (Mode Demo)</h2>
  <p>Pilih metode pembayaran simulasi di bawah ini. Tiket resmi berbarcode akan <b>otomatis terbit</b> dan masuk ke <b>Dashboard Profil</b> segera setelah Anda menekan tombol <b>Bayar Sekarang</b>.</p>

  <?php if ($err): ?>
  <div class="notis" style="margin-top:0;margin-bottom:16px"><ul><?php foreach ($err as $m) { echo '<li>' . h($m) . '</li>'; } ?></ul></div>
  <?php endif; ?>

  <div class="checkout-grid">
   <section class="ringkasan-tagihan" aria-label="Ringkasan pesanan">
    <h3>Ringkasan Pesanan Tur</h3>
    <div class="baris-info"><span>Kode Booking</span><code><?= h($r['kode_booking']) ?></code></div>
    <div class="baris-info"><span>Nama Pemesan</span><b><?= h($r['nama_pemesan']) ?></b></div>
    <div class="baris-info"><span>Jenis Tur</span><b><?= h($r['jenis_tur']) ?></b></div>
    <div class="baris-info"><span>Tanggal Kunjungan</span><b><?= h(format_tanggal_indo($r['tanggal_kunjungan'])) ?></b></div>
    <div class="baris-info"><span>Sesi</span><b><?= h($r['sesi_kunjungan']) ?></b></div>
    <div class="baris-info"><span>Peserta &amp; Pemandu</span><b><?= (int)$r['jumlah_peserta'] ?> org (<?= (int)$r['jumlah_pemandu'] ?> pemandu)</b></div>
    <div class="baris-info"><span>Kategori</span><b><?= h($r['kategori_pemesan']) ?></b></div>
    <?php $syarat_cek = syarat_verifikasi_kategori($r['kategori_pemesan']); if ($syarat_cek !== ''): ?>
    <div class="catatan-verifikasi" style="margin:10px 0 6px">
     <b>Verifikasi Loket:</b> <?= h($syarat_cek) ?>
    </div>
    <?php endif; ?>
    <hr class="struk-garis">
    <div class="baris-info"><span>Harga Dasar</span><span><?= h(rupiah($r['harga_dasar'])) ?></span></div>
    <?php if ((int)$r['biaya_tambahan'] > 0): ?>
    <div class="baris-info"><span>Tambahan Akhir Pekan (+20%)</span><span><?= h(rupiah($r['biaya_tambahan'])) ?></span></div>
    <?php endif; ?>
    <?php if ((int)$r['nominal_diskon'] > 0): ?>
    <div class="baris-info"><span>Potongan Diskon (<?= (int)$r['persen_diskon'] ?>%)</span><span>- <?= h(rupiah($r['nominal_diskon'])) ?></span></div>
    <?php endif; ?>
    <div class="total-tagihan-box">
     <span>Total Tagihan</span>
     <strong><?= h(rupiah($r['total_bayar'])) ?></strong>
    </div>
   </section>

   <section class="panel-metode" aria-label="Pilihan metode pembayaran">
    <form method="post" action="pembayaran.php?id=<?= $id ?>" id="form-bayar">
     <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
     <input type="hidden" name="id" value="<?= $id ?>">
     <input type="hidden" name="aksi" value="bayar">

     <h3>Pilih Metode Pembayaran Sementara (Demo)</h3>
     <?php $pertama = true; foreach ($grup_metode as $nama_grup => $items): ?>
     <div class="grup-bayar">
      <div class="judul-grup-bayar"><?= h($nama_grup) ?></div>
      <div class="opsi-bayar-list">
       <?php foreach ($items as $kunci => $m): ?>
       <label class="kartu-metode">
        <input type="radio" name="metode_bayar" value="<?= h($kunci) ?>" data-tipe="<?= h($m['tipe']) ?>" data-va="<?= h($m['va'] . ' ' . substr($nomor_va_suffix, 0, 4) . ' ' . substr($nomor_va_suffix, 4)) ?>" data-label="<?= h($m['label']) ?>"<?= $pertama ? ' checked' : '' ?> required>
        <span class="isi-metode">
         <strong><?= h($m['label']) ?></strong>
         <small><?= h($m['sub']) ?></small>
        </span>
       </label>
       <?php $pertama = false; endforeach; ?>
      </div>
     </div>
     <?php endforeach; ?>

     <div class="simulasi-instruksi" id="kotak-instruksi">
      <div id="sim-qris" class="sim-panel">
       <div class="qris-flex">
        <div class="qris-kotak"><?= qris_demo_svg($r['kode_booking']) ?></div>
        <div>
         <span class="lencana-demo">SIMULASI QRIS DEMO</span>
         <h4>MUSEUM ZA BALANCE &mdash; GLAM</h4>
         <p>NMID: ID2026000<?= (int)$r['id_reservasi'] ?>ZBM</p>
         <p>Nominal otomatis: <b><?= h(rupiah($r['total_bayar'])) ?></b></p>
         <small>Untuk keperluan demo, langsung klik tombol <b>Bayar Sekarang</b> di bawah untuk mengonfirmasi pembayaran dan menerbitkan tiket.</small>
        </div>
       </div>
      </div>

      <div id="sim-va" class="sim-panel" style="display:none">
       <span class="lencana-demo">SIMULASI VIRTUAL ACCOUNT DEMO</span>
       <h4 id="judul-va">Virtual Account</h4>
       <div class="kotak-va">
        <code id="nomor-va">-</code>
       </div>
       <small>Nomor Virtual Account simulasi di atas terhubung ke tagihan <b><?= h(rupiah($r['total_bayar'])) ?></b>. Klik <b>Bayar Sekarang</b> untuk menyelesaikan simulasi transfer.</small>
      </div>

      <div id="sim-ewallet" class="sim-panel" style="display:none">
       <span class="lencana-demo">SIMULASI E-WALLET DEMO</span>
       <h4 id="judul-ewallet">Dompet Digital</h4>
       <p style="margin:6px 0">Tagihan sebesar <b><?= h(rupiah($r['total_bayar'])) ?></b> siap didebit secara instan pada mode demo.</p>
       <small>Klik <b>Bayar Sekarang</b> untuk menyetujui pembayaran dan menampilkan tiket resmi Anda.</small>
      </div>
     </div>

     <div class="actions" style="margin-top:20px">
      <button type="submit" class="btn alt" style="flex:1;padding:13px 24px;font-size:1em">Bayar Sekarang &mdash; <?= h(rupiah($r['total_bayar'])) ?></button>
      <a class="btn ghost" href="profil.php">Bayar Nanti</a>
     </div>
    </form>

    <form method="post" action="pembayaran.php?id=<?= $id ?>" onsubmit="return confirm('Batalkan pesanan reservasi yang belum dibayar ini?')" style="margin-top:12px;text-align:right">
     <input type="hidden" name="csrf" value="<?= h(token_csrf()) ?>">
     <input type="hidden" name="id" value="<?= $id ?>">
     <input type="hidden" name="aksi" value="batal">
     <button type="submit" class="tautan-batal">Batalkan reservasi ini</button>
    </form>
   </section>
  </div>

  <script>
  (function(){
   var radios = document.querySelectorAll('input[name="metode_bayar"]');
   var pQris = document.getElementById('sim-qris');
   var pVa = document.getElementById('sim-va');
   var pEw = document.getElementById('sim-ewallet');
   var jVa = document.getElementById('judul-va');
   var nVa = document.getElementById('nomor-va');
   var jEw = document.getElementById('judul-ewallet');

   function perbaruiPanel(){
    var r = document.querySelector('input[name="metode_bayar"]:checked');
    if (!r) return;
    var tipe = r.getAttribute('data-tipe');
    pQris.style.display = tipe === 'qris' ? 'block' : 'none';
    pVa.style.display   = tipe === 'va' ? 'block' : 'none';
    pEw.style.display   = tipe === 'ewallet' ? 'block' : 'none';
    if (tipe === 'va') {
     jVa.textContent = r.getAttribute('data-label') || 'Virtual Account';
     nVa.textContent = r.getAttribute('data-va') || '-';
    } else if (tipe === 'ewallet') {
     jEw.textContent = 'Pembayaran Instan ' + (r.getAttribute('data-label') || '');
    }
   }
   radios.forEach(function(el){ el.addEventListener('change', perbaruiPanel); });
   perbaruiPanel();
  })();
  </script>

 <?php else:
  $svg_tiket_id = 'tiket-svg-' . (int)$r['id_reservasi'];
  $box_tiket_id = 'cetak-tiket-' . (int)$r['id_reservasi'];
 ?>
  <div class="sukses-banner">
   <div>
    <strong>Pembayaran Lunas &middot; Tiket Resmi Telah Terbit!</strong>
    <p>Tiket tur dan struk bukti pembayaran ini telah tersimpan permanen di <b>Dashboard Profil</b> akun <b><?= h($r['nama_akun']) ?></b>.</p>
   </div>
   <a class="btn alt" href="profil.php">Buka Dashboard Profil &rarr;</a>
  </div>

  <section class="tiket-wrap" aria-label="Tiket resmi berbarcode">
   <h2>Tiket Resmi Tur Pemandu</h2>
   <?php $syarat_tiket = syarat_verifikasi_kategori($r['kategori_pemesan']); if ($syarat_tiket !== ''): ?>
   <div class="catatan-verifikasi" style="margin-bottom:14px">
    <b>Persyaratan Check-In Tarif Diskon:</b> <?= h($syarat_tiket) ?>
   </div>
   <?php endif; ?>
   <div id="<?= h($box_tiket_id) ?>" class="wadah-tiket-svg">
    <?= tiket_reservasi_svg($r, $svg_tiket_id) ?>
   </div>
   <div class="actions">
    <button type="button" class="btn alt btn-aksi-unduh-svg" data-svg="<?= h($svg_tiket_id) ?>" data-nama="Tiket-<?= h($r['kode_tiket']) ?>.png" data-w="1800" data-h="700">Unduh Tiket (PNG)</button>
    <button type="button" class="btn btn-aksi-cetak-elemen" data-target="<?= h($box_tiket_id) ?>">Cetak Tiket</button>
    <a class="btn ghost" href="profil.php#riwayat-pembayaran">Lihat di Riwayat Dashboard</a>
   </div>
  </section>

  <section style="margin-top:38px" id="bukti-struk" aria-label="Bukti pembayaran">
   <h2>Bukti Pembayaran / Struk Resmi</h2>
   <?= struk_pembayaran_html($r, 'struk-bayar-' . (int)$r['id_reservasi']) ?>
  </section>

  <?= script_cetak_dan_unduh_dokumen() ?>
 <?php endif; ?>
</main>
</div>
<?php include 'layout/footer.php'; ?>
