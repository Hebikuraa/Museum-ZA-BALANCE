<?php $judul='Tentang Museum'; $halaman='about'; include 'layout/header.php'; ?>
<div class="wrap">
<aside aria-label="Navigasi tentang museum">
 <a class="back" href="index.php">&larr; Kembali ke Beranda</a>
 <h2>Daftar Isi Profil</h2>
 <ul>
  <li><a href="#sejarah"><span>Visi &amp; Misi</span></a></li>
  <li><a href="#nilai"><span>Nilai Kuratorial</span></a></li>
  <li><a href="#ruang"><span>Denah Ruang Galeri</span></a></li>
  <li><a href="#client-server"><span>Arsitektur Digital</span></a></li>
 </ul>
</aside>
<main id="konten">
 <div class="breadcrumb"><a href="index.php">Beranda</a> &gt; Tentang Museum</div>
 <h2>Tentang Museum ZA Balance</h2>
 <p><b>Museum ZA Balance</b> mempresentasikan harmoni antara pelestarian warisan seni klasik, eksplorasi karya seni modern, dan pemanfaatan teknologi sistem informasi. Seluruh artefak serta arsip dikurasi dengan standar metadata GLAM (<i>Galleries, Libraries, Archives, and Museums</i>) agar mudah ditelusuri oleh masyarakat umum, pelajar, peneliti sejarah, maupun kurator.</p>

 <section id="sejarah" class="about-seksi">
  <h2>Visi &amp; Misi Lembaga</h2>
  <div class="galeri-lantai">
   <div class="lantai-box">
    <h3>Visi Digitalisasi</h3>
    <p>Menjadi museum seni digital rujukan yang menghadirkan pengalaman apresiasi budaya secara inklusif, terstruktur, dan berkelanjutan melalui keseimbangan koleksi fisik dan repositori informasi modern.</p>
   </div>
   <div class="lantai-box">
    <h3>Misi Utama</h3>
    <p>Menyajikan metadata karya yang akurat, memperluas akses pembelajaran sejarah seni rupa lintas generasi, serta menjaga keamanan inventaris arsip melalui pengelolaan basis data relasional.</p>
   </div>
  </div>
 </section>

 <section id="nilai" class="about-seksi">
  <h2>Nilai Utama Kuratorial</h2>
  <div class="grid">
   <article class="card" style="padding:22px">
    <span class="tag" style="margin:0 0 10px">Keseimbangan</span>
    <h3 style="margin:0 0 8px">Koleksi &amp; Konteks</h3>
    <p class="desc" style="margin:0">Setiap lukisan, patung, dan arsip disajikan berdampingan dengan riwayat penciptaan, seniman, tahun perolehan, dan lokasi ruang pamerannya.</p>
   </article>
   <article class="card" style="padding:22px">
    <span class="tag" style="margin:0 0 10px">Aksesibilitas</span>
    <h3 style="margin:0 0 8px">Terbuka untuk Semua</h3>
    <p class="desc" style="margin:0">Pengunjung dapat mencari koleksi secara instan, beralih antara tampilan tabel metadata dan galeri visual, serta memesan tur berpemandu daring.</p>
   </article>
   <article class="card" style="padding:22px">
    <span class="tag" style="margin:0 0 10px">Keberlanjutan</span>
    <h3 style="margin:0 0 8px">Preservasi Digital</h3>
    <p class="desc" style="margin:0">Pencatatan nomor inventaris unik dan penyimpanan terpusat mencegah duplikasi sekaligus melindungi rekaman sejarah jangka panjang.</p>
   </article>
  </div>
 </section>

 <section id="ruang" class="about-seksi">
  <h2>Pembagian Ruang &amp; Galeri Koleksi</h2>
  <p>Koleksi Museum ZA Balance dikelompokkan ke dalam empat bidang kurasi yang tersebar pada dua lantai gedung pameran utama:</p>
  <div class="galeri-lantai">
   <div class="lantai-box">
    <h3>Lantai 1 &mdash; Seni Rupa Murni</h3>
    <p><b>Galeri Lukisan &amp; Galeri Patung:</b> Menampilkan mahakarya lukisan klasik Renaisans, Impresionisme, realisme Indonesia, hingga patung marmer dan perunggu modern.</p>
   </div>
   <div class="lantai-box">
    <h3>Lantai 2 &mdash; Dokumentasi &amp; Khazanah</h3>
    <p><b>Galeri Arsip &amp; Fotografi Sejarah:</b> Menyimpan rekaman fotografis pendirian museum, dokumentasi konservasi karya, katalog pameran perdana, dan naskah kelembagaan.</p>
   </div>
  </div>
 </section>

 <section id="client-server" class="about-seksi">
  <h2>Arsitektur Sistem 3-Tier &amp; Katalog Digital</h2>
  <p>Situs ini dibangun di atas arsitektur tiga lapisan (<i>Presentation Tier</i> HTML/CSS, <i>Application Tier</i> Apache/PHP Native, dan <i>Database Tier</i> MySQL <code>db_glam_zabalance</code>) dengan pemisahan peran <i>Model-View-Controller</i> (MVC) serta proteksi sesi kurator admin.</p>
  <div class="actions" style="margin-top:20px">
   <a class="btn alt" href="katalog.php">Buka Katalog Koleksi &rarr;</a>
   <a class="btn ghost" href="layanan.php">Pesan Tur Pemandu</a>
  </div>
 </section>
</main>
</div>
<?php include 'layout/footer.php'; ?>
