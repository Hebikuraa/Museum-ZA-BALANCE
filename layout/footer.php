<footer class="site-footer">
 <div class="footer-grid">
  <div class="footer-col">
   <div class="footer-brand">
    <img class="logo-img kecil" src="logo_emblem.png" alt="Logo Museum ZA Balance" width="38" height="38">
    <strong>Museum ZA Balance</strong>
   </div>
   <p>Platform repositori dan pameran digital yang memadukan pelestarian seni klasik, karya modern, serta arsip bersejarah berstandar metadata GLAM.</p>
  </div>
  <div class="footer-col">
   <h3>Jelajahi Menu</h3>
   <ul>
    <li><a href="index.php">Beranda Museum</a></li>
    <li><a href="katalog.php">Tabel Katalog Koleksi</a></li>
    <li><a href="katalog.php?tampilan=kartu">Galeri Kartu Visual</a></li>
    <li><a href="layanan.php">Reservasi Tur Pemandu</a></li>
    <li><a href="about.php">Profil &amp; Visi Digital</a></li>
   </ul>
  </div>
  <div class="footer-col">
   <h3>Informasi Kunjungan</h3>
   <ul>
    <li>Selasa &ndash; Minggu: 09.00 &ndash; 17.00 WIB</li>
    <li>Lantai 1: Galeri Lukisan &amp; Galeri Patung</li>
    <li>Lantai 2: Galeri Fotografi &amp; Arsip Sejarah</li>
    <li> Sesi Tur: Pagi (09.00), Siang (13.00), Sore (15.00)</li>
   </ul>
  </div>
 </div>
 <div class="footer-bottom">
  <p>&copy; <?= date('Y') ?> Museum ZA Balance &middot; Created by: Iam Permana Putra Hendrik &ndash; NIM: 250911729841</p>
 </div>
</footer>
<div class="bg-sorot-galeri" aria-hidden="true"></div>
<canvas id="kanvas-debu-emas" aria-hidden="true"></canvas>
<script>
(function(){
 if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
 var c = document.getElementById('kanvas-debu-emas');
 if (!c || !c.getContext) return;
 var ctx = c.getContext('2d');
 var w = 0, h = 0, dpr = 1, rafId = 0, aktif = true;
 var jml = window.innerWidth < 768 ? 16 : 28;
 var butir = [];

 function ukuran() {
  dpr = Math.min(window.devicePixelRatio || 1, 1.5);
  w = window.innerWidth;
  h = window.innerHeight;
  c.width = Math.floor(w * dpr);
  c.height = Math.floor(h * dpr);
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
 }

 function buatButir(acakY) {
  return {
   x: Math.random() * w,
   y: acakY ? Math.random() * h : h + 12,
   r: 0.9 + Math.random() * 1.9,
   vy: 0.18 + Math.random() * 0.36,
   amp: 0.15 + Math.random() * 0.35,
   fase: Math.random() * Math.PI * 2,
   kecFase: 0.008 + Math.random() * 0.014,
   alfa: 0.18 + Math.random() * 0.34
  };
 }

 ukuran();
 for (var i = 0; i < jml; i++) { butir.push(buatButir(true)); }

 function gambar() {
  if (!aktif) return;
  ctx.clearRect(0, 0, w, h);
  for (var i = 0; i < butir.length; i++) {
   var p = butir[i];
   p.fase += p.kecFase;
   p.y -= p.vy;
   p.x += Math.sin(p.fase) * p.amp;
   if (p.y < -14) {
    butir[i] = buatButir(false);
    continue;
   }
   if (p.x < -10) p.x = w + 10;
   if (p.x > w + 10) p.x = -10;

   var kelip = p.alfa * (0.65 + 0.35 * Math.sin(p.fase * 1.7));
   ctx.beginPath();
   ctx.arc(p.x, p.y, p.r * 2.6, 0, Math.PI * 2);
   ctx.fillStyle = 'rgba(226, 181, 37, ' + (kelip * 0.22).toFixed(3) + ')';
   ctx.fill();

   ctx.beginPath();
   ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
   ctx.fillStyle = 'rgba(245, 212, 108, ' + kelip.toFixed(3) + ')';
   ctx.fill();
  }
  rafId = requestAnimationFrame(gambar);
 }

 window.addEventListener('resize', ukuran, { passive: true });
 document.addEventListener('visibilitychange', function(){
  if (document.hidden) {
   aktif = false;
   if (rafId) cancelAnimationFrame(rafId);
  } else if (!aktif) {
   aktif = true;
   rafId = requestAnimationFrame(gambar);
  }
 });
 rafId = requestAnimationFrame(gambar);
})();
</script>
</body>
</html>
