SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `koleksi_media`;
DROP TABLE IF EXISTS `php_sessions`;
DROP TABLE IF EXISTS `reset_sandi`;
DROP TABLE IF EXISTS `reservasi_tur`;
DROP TABLE IF EXISTS `koleksi_museum`;
DROP TABLE IF EXISTS `kategori_koleksi`;
DROP TABLE IF EXISTS `anggota`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `kategori_koleksi` (
  `id_kategori_koleksi` INT NOT NULL AUTO_INCREMENT,
  `nama_kategori`       VARCHAR(50) NOT NULL,
  `lokasi_galeri`       VARCHAR(60) NOT NULL,
  PRIMARY KEY (`id_kategori_koleksi`),
  UNIQUE KEY `uq_nama_kategori` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `koleksi_museum` (
  `id_koleksi`          INT NOT NULL AUTO_INCREMENT,
  `nomor_inventaris`    VARCHAR(30) NOT NULL,
  `judul_koleksi`       VARCHAR(150) NOT NULL,
  `seniman`             VARCHAR(100) NULL DEFAULT NULL,
  `tahun_karya`         VARCHAR(30) NULL DEFAULT NULL,
  `tahun_perolehan`     INT NULL DEFAULT NULL,
  `id_kategori_koleksi` INT NOT NULL,
  `lokasi_koleksi`      VARCHAR(80) NULL DEFAULT NULL,
  `deskripsi`           TEXT NULL,
  `gambar`              VARCHAR(255) NULL DEFAULT NULL,
  `tanggal_masuk`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_koleksi`),
  UNIQUE KEY `uq_nomor_inventaris` (`nomor_inventaris`),
  KEY `idx_tahun_perolehan` (`tahun_perolehan`),
  KEY `idx_id_kategori_koleksi` (`id_kategori_koleksi`),
  CONSTRAINT `fk_koleksi_kategori` FOREIGN KEY (`id_kategori_koleksi`)
    REFERENCES `kategori_koleksi` (`id_kategori_koleksi`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `anggota` (
  `id_anggota`       INT NOT NULL AUTO_INCREMENT,
  `username`         VARCHAR(20) NOT NULL,
  `email`            VARCHAR(100) NOT NULL,
  `password_hash`    VARCHAR(255) NOT NULL,
  `nama_lengkap`     VARCHAR(60) NOT NULL,
  `tanggal_lahir`    DATE NOT NULL,
  `kategori_anggota` ENUM('Pelajar / Mahasiswa','Umum','Peneliti') NOT NULL,
  `lembaga_asal`     VARCHAR(40) NOT NULL,
  `minat`            VARCHAR(150) NULL DEFAULT NULL,
  `alasan`           VARCHAR(300) NULL DEFAULT NULL,
  `peran`            ENUM('admin','kurator','anggota') NOT NULL DEFAULT 'anggota',
  `tanggal_daftar`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_anggota`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kategori_koleksi` (`id_kategori_koleksi`, `nama_kategori`, `lokasi_galeri`) VALUES
(1, 'Lukisan', 'Galeri Lukisan Lantai 1'),
(2, 'Patung', 'Galeri Patung Lantai 1'),
(3, 'Fotografi Sejarah', 'Galeri Arsip Lantai 2'),
(4, 'Arsip', 'Galeri Arsip Lantai 2');

INSERT INTO `koleksi_museum` (`id_koleksi`, `nomor_inventaris`, `judul_koleksi`, `tahun_perolehan`, `id_kategori_koleksi`, `seniman`, `tahun_karya`, `deskripsi`, `gambar`, `tanggal_masuk`) VALUES
(1, 'ZBM-ART-2026-001', 'Mona Lisa', 2026, 1, 'Leonardo da Vinci', '1503-1519', 'Potret setengah badan karya Leonardo da Vinci yang terkenal karena ekspresi misterius dan komposisinya yang halus.', 'gambar_koleksi.jpg', '2026-10-01 09:00:00'),
(2, 'ZBM-ART-2026-002', 'Statuette Balance', 2026, 2, 'Maestro Modern', 'Modern', 'Patung modern bertema keseimbangan, simbol visi museum antara tradisi dan teknologi.', 'seed_statuette_balance.jpg', '2026-10-01 09:15:00'),
(3, 'ZBM-ARS-2026-001', 'Arsip Pembukaan Museum', 2026, 3, 'Arsip Museum ZA Balance', '2026', 'Dokumentasi foto bersejarah pembukaan galeri pertama museum.', 'seed_arsip_pembukaan.jpg', '2026-10-01 09:30:00'),
(4, 'ZBM-ART-2024-003', 'The Starry Night', 2024, 1, 'Vincent van Gogh', '1889', 'Langit malam yang berputar di atas desa kecil, salah satu karya paling dikenal dari masa pasca-impresionisme.', 'seed_starry_night.jpg', '2026-10-02 10:00:00'),
(5, 'ZBM-ART-2023-004', 'Girl with a Pearl Earring', 2023, 1, 'Johannes Vermeer', 'sekitar 1665', 'Potret gadis dengan anting mutiara dan kain biru-kuning yang menjadi ikon seni Zaman Keemasan Belanda.', 'seed_girl_pearl_earring.jpg', '2026-10-02 10:15:00'),
(6, 'ZBM-ART-2022-005', 'The Thinker', 2022, 2, 'Auguste Rodin', '1880-1904', 'Patung perunggu sosok pria duduk merenung, awalnya bagian dari rancangan The Gates of Hell.', 'seed_the_thinker.jpg', '2026-10-02 10:30:00'),
(7, 'ZBM-ART-2019-006', 'Abstract Composition VII', 2019, 1, 'Wassily Kandinsky', '1913', 'Lukisan abstrak penuh warna dan bentuk dinamis yang dianggap puncak karya abstrak awal Kandinsky.', 'seed_composition_vii.jpg', '2026-10-03 08:45:00'),
(8, 'ZBM-ARS-2015-002', 'Foto Peresmian Galeri Seni Klasik', 2015, 3, 'Arsip Museum ZA Balance', '2015', 'Dokumentasi peresmian galeri seni klasik beserta para tamu undangan.', 'seed_peresmian_galeri.jpg', '2026-10-03 09:00:00'),
(9, 'ZBM-ARS-2012-003', 'Arsip Katalog Pameran Perdana', 2012, 4, 'Arsip Museum ZA Balance', '2012', 'Katalog cetak pameran perdana museum yang memuat daftar karya dan catatan kurator.', 'seed_katalog_pameran.jpg', '2026-10-03 09:20:00'),
(10, 'ZBM-ART-2008-007', 'Venus de Milo (Replika)', 2008, 2, 'Alexandros dari Antiokhia (atribusi)', 'abad ke-2 SM', 'Replika patung marmer dewi Aphrodite yang kehilangan kedua lengannya, ikon seni Yunani Helenistik.', 'seed_venus_de_milo.jpg', '2026-10-03 09:40:00'),
(11, 'ZBM-ART-2020-008', 'Ombak Besar di Kanagawa (The Great Wave off Kanagawa)', 2020, 1, 'Katsushika Hokusai', 'sekitar 1831', 'Gelombang laut raksasa mengancam tiga perahu nelayan dengan Gunung Fuji kecil di kejauhan; cetakan kayu ukiyo-e paling terkenal di dunia.', 'seed_great_wave.jpg', '2026-10-04 09:00:00'),
(12, 'ZBM-ART-2020-009', 'Impression, Sunrise', 2020, 1, 'Claude Monet', '1872', 'Pelabuhan Le Havre berkabut saat matahari terbit di atas laut; lukisan yang memberi nama aliran Impresionisme.', 'seed_impression_sunrise.jpg', '2026-10-04 09:10:00'),
(13, 'ZBM-ART-2019-010', 'Wanderer above the Sea of Fog', 2019, 1, 'Caspar David Friedrich', 'sekitar 1818', 'Sosok pengembara berdiri di puncak batu menatap lautan kabut, ikon seni Romantik Jerman.', 'seed_wanderer_sea_of_fog.jpg', '2026-10-04 09:20:00'),
(14, 'ZBM-ART-2018-011', 'The Birth of Venus', 2018, 1, 'Sandro Botticelli', 'sekitar 1485', 'Dewi Venus muncul dari laut di atas cangkang kerang, menggambarkan mitologi klasik dalam gaya Renaisans Florence.', 'seed_birth_of_venus.jpg', '2026-10-04 09:30:00'),
(15, 'ZBM-ART-2017-012', 'The Night Watch', 2017, 1, 'Rembrandt van Rijn', '1642', 'Potret kelompok milisi sipil Amsterdam dengan permainan cahaya dan bayangan yang dramatis.', 'seed_night_watch.jpg', '2026-10-04 09:40:00'),
(16, 'ZBM-ART-2016-013', 'The Scream', 2016, 1, 'Edvard Munch', '1893', 'Sosok menjerit di atas jembatan dengan langit merah, ungkapan kecemasan manusia modern.', 'seed_the_scream.jpg', '2026-10-04 09:50:00'),
(17, 'ZBM-ART-2016-014', 'Penangkapan Pangeran Diponegoro', 2016, 1, 'Raden Saleh', '1857', 'Penggambaran penangkapan Pangeran Diponegoro oleh pelukis pelopor seni modern Indonesia.', 'seed_penangkapan_diponegoro.jpg', '2026-10-04 10:00:00'),
(18, 'ZBM-ART-2015-015', 'Sunflowers', 2015, 1, 'Vincent van Gogh', '1888', 'Rangkaian bunga matahari dalam vas dengan sapuan cat tebal berwarna kuning.', 'seed_sunflowers.jpg', '2026-10-04 10:10:00'),
(19, 'ZBM-ART-2014-016', 'The Kiss', 2014, 1, 'Gustav Klimt', '1907-1908', 'Sepasang kekasih berpelukan berbalut ornamen emas, puncak periode emas Klimt.', 'seed_the_kiss.jpg', '2026-10-04 10:20:00'),
(20, 'ZBM-ART-2013-017', 'David', 2013, 2, 'Michelangelo Buonarroti', '1501-1504', 'Patung marmer setinggi sekitar lima meter yang menggambarkan Daud sebelum menghadapi Goliat.', 'seed_david.jpg', '2026-10-04 10:30:00'),
(21, 'ZBM-ART-2011-018', 'Winged Victory of Samothrace', 2011, 2, 'Seniman Yunani Kuno (tidak diketahui)', 'sekitar 190 SM', 'Patung marmer dewi kemenangan Nike yang berdiri di haluan kapal perang.', 'seed_winged_victory.jpg', '2026-10-04 10:40:00'),
(22, 'ZBM-ARS-2010-004', 'Foto Restorasi Lukisan Klasik', 2010, 3, 'Arsip Museum ZA Balance', '2010', 'Dokumentasi proses restorasi lukisan koleksi museum oleh tim konservator.', 'seed_restorasi_lukisan.jpg', '2026-10-04 10:50:00'),
(23, 'ZBM-ARS-2009-005', 'Arsip Surat Pendirian Museum', 2009, 4, 'Arsip Museum ZA Balance', '2009', 'Surat dan dokumen resmi pendirian Museum ZA Balance.', 'seed_surat_pendirian.jpg', '2026-10-04 11:00:00'),
(24, 'ZBM-ART-2006-019', 'Water Lilies', 2006, 1, 'Claude Monet', '1906', 'Kolam teratai di taman Giverny dengan pantulan langit di permukaan air.', 'seed_water_lilies.jpg', '2026-10-04 11:10:00'),
(25, 'ZBM-ART-2026-020', 'Kakak dan Adik', 2026, 1, 'Basoeki Abdullah', '1971', 'Lukisan realisme Indonesia karya maestro Basoeki Abdullah yang menggambarkan kehangatan kasih sayang serta keteguhan dua bersaudara dalam pencahayaan dramatis.', '804051fbfd84913c.png', CURRENT_TIMESTAMP),
(26, 'ZBM-ART-2026-021', 'Perburuan Banteng', 2026, 1, 'Raden Saleh', '1855', 'Lukisan beraliran Romantisme karya Raden Saleh yang menggambarkan ketegangan adegan perburuan banteng di alam terbuka Jawa dengan komposisi dramatis dan permainan cahaya gelap-terang.', 'seed_perburuan_banteng.jpg', '2026-10-05 09:00:00'),
(27, 'ZBM-ART-2026-022', 'Kebakaran Hutan (Boschbrand)', 2026, 1, 'Raden Saleh', '1849', 'Lukisan Romantisme kolosal karya Raden Saleh yang menggambarkan kepanikan satwa liar melarikan diri dari kobaran api hutan Jawa di tepi jurang dengan pencahayaan dramatis.', 'col_boschbrand.jpg', '2026-10-05 10:03:00'),
(28, 'ZBM-ART-2026-023', 'Badai di Lautan (A Storm)', 2026, 1, 'Raden Saleh', '1851', 'Karya bertema bahari karya Raden Saleh yang menampakkan kapal layar diterjang ombak besar dan langit badai gelap, mencerminkan keagungan sekaligus dahsyatnya alam.', 'col_raden_saleh_storm.jpg', '2026-10-05 11:06:00'),
(29, 'ZBM-ART-2026-024', 'Las Meninas', 2025, 1, 'Diego Velázquez', '1656', 'Mahakarya Barok Spanyol yang menampilkan Putri Margarita bersama para dayang istana serta sang pelukis sendiri dengan permainan perspektif cermin yang kompleks.', 'col_las_meninas.jpg', '2026-10-05 12:09:00'),
(30, 'ZBM-ART-2026-025', 'Sekolah Athena (The School of Athens)', 2025, 1, 'Raphael', '1509-1511', 'Fresko puncak Renaisans Tinggi yang menghimpun para filsuf klasik Yunani seperti Plato dan Aristoteles di bawah arsitektur megah bergaya perspektif linear sempurna.', 'col_school_of_athens.jpg', '2026-10-05 13:12:00'),
(31, 'ZBM-ART-2026-026', 'Potret Arnolfini (The Arnolfini Portrait)', 2025, 1, 'Jan van Eyck', '1434', 'Lukisan cat minyak Renaisans Utara yang terkenal karena ketajaman detail tekstur kain, simbolisme pernikahan, dan cermin cembung di dinding belakang ruangan.', 'col_arnolfini.jpg', '2026-10-05 14:15:00'),
(32, 'ZBM-ART-2026-027', 'Liberty Leading the People', 2025, 1, 'Eugène Delacroix', '1830', 'Lukisan ikonik Romantisme Prancis yang mengenang Revolusi Juli 1830 melalui sosok alegoris Kebebasan yang mengibarkan bendera triwarna di atas barikade.', 'col_liberty_leading.jpg', '2026-10-05 15:18:00'),
(33, 'ZBM-ART-2026-028', 'A Sunday Afternoon on the Island of La Grande Jatte', 2024, 1, 'Georges Seurat', '1884-1886', 'Karya pelopor teknik Pointilisme yang tersusun dari jutaan titik warna murni, menggambarkan warga Paris bersantai di tepi Sungai Seine pada sore hari.', 'col_grande_jatte.jpg', '2026-10-05 16:21:00'),
(34, 'ZBM-ART-2026-029', 'Rakit Medusa (The Raft of the Medusa)', 2024, 1, 'Théodore Géricault', '1818-1819', 'Lukisan monumental awal Romantisme yang merekam tragedi karamnya kapal fregat Méduse dengan komposisi piramidal penuh ketegangan dan emosi kemanusiaan.', 'col_raft_medusa.jpg', '2026-10-05 17:24:00'),
(35, 'ZBM-ART-2026-030', 'Café Terrace at Night', 2024, 1, 'Vincent van Gogh', '1888', 'Pemandangan teras kafe hangat bernuansa kuning keemasan di Arles yang kontras dengan langit malam biru berbintang tanpa menggunakan pigmen hitam.', 'col_cafe_terrace.jpg', '2026-10-05 18:27:00'),
(36, 'ZBM-ART-2026-031', 'Bunga Badam (Almond Blossoms)', 2024, 1, 'Vincent van Gogh', '1890', 'Cabang pohon badam yang bermekaran di bawah langit biru cerah, dilukis sebagai hadiah kelahiran keponakan Van Gogh dengan pengaruh estetika seni cetak kayu Jepang.', 'col_almond_blossoms.jpg', '2026-10-05 09:30:00'),
(37, 'ZBM-ART-2026-032', 'The Swing (Ayunan)', 2023, 1, 'Jean-Honoré Fragonard', '1767', 'Mahakarya gaya Rokoko Prancis yang memadukan rona pastel lembut, dedaunan taman rimbun, serta permainan cahaya lembut pada sosok bangsawan di atas ayunan.', 'col_the_swing.jpg', '2026-10-05 10:33:00'),
(38, 'ZBM-ART-2026-033', 'Napoleon Crossing the Alps', 2023, 1, 'Jacques-Louis David', '1801', 'Potret ekuestrian Neoklasik yang menggambarkan Napoleon Bonaparte menunggang kuda berjingkrak melintasi Pegunungan Alpen dengan jubah berkibar megah.', 'col_napoleon_alps.jpg', '2026-10-05 11:36:00'),
(39, 'ZBM-ART-2026-034', 'The Third of May 1808', 2023, 1, 'Francisco Goya', '1814', 'Karya anti-perang modern pertama yang menggugah nurani, menampilkan perlawanan rakyat Madrid menghadapi regu tembak dengan sorotan lentera yang dramatis.', 'col_third_of_may.jpg', '2026-10-05 12:39:00'),
(40, 'ZBM-ART-2026-035', 'Bal du moulin de la Galette', 2023, 1, 'Pierre-Auguste Renoir', '1876', 'Salah satu puncak aliran Impresionisme yang menangkap kegembiraan pesta dansa sore di Montmartre dengan kilauan cahaya matahari yang menembus pepohonan.', 'col_moulin_galette.jpg', '2026-10-05 13:42:00'),
(41, 'ZBM-ART-2026-036', 'Ophelia', 2022, 1, 'Sir John Everett Millais', '1851-1852', 'Lukisan Pre-Raphaelite yang menggambarkan tokoh Ophelia dari drama Hamlet terapung di sungai berhiaskan aneka flora simbolis dengan detail botani luar biasa.', 'col_ophelia.jpg', '2026-10-06 14:45:00'),
(42, 'ZBM-ART-2026-037', 'Menara Babel (The Tower of Babel)', 2022, 1, 'Pieter Bruegel the Elder', '1563', 'Panorama megah pembangunan menara raksasa yang terinspirasi arsitektur Koloseum Romawi, sarat detail kehidupan pekerja, kapal pelabuhan, dan kota abad ke-16.', 'col_tower_babel.jpg', '2026-10-06 15:48:00'),
(43, 'ZBM-ART-2026-038', 'Fuji Merah (Angin Sejuk, Pagi Cerah)', 2022, 1, 'Katsushika Hokusai', 'sekitar 1830', 'Cetakan balok kayu ukiyo-e dari seri Tiga Puluh Enam Pemandangan Gunung Fuji yang menampilkan lereng Fuji memerah tersapu cahaya fajar awal musim gugur.', 'col_red_fuji.jpg', '2026-10-06 16:51:00'),
(44, 'ZBM-ART-2026-039', 'The Fighting Temeraire', 2022, 1, 'J. M. W. Turner', '1839', 'Kapal perang layar legendaris HMS Temeraire ditarik kapal uap menuju pembongkaran di bawah cahaya senja keemasan, simbol peralihan era layar ke revolusi industri.', 'col_fighting_temeraire.jpg', '2026-10-06 17:54:00'),
(45, 'ZBM-PAT-2026-001', 'Arca Prajnaparamita (Replika)', 2026, 2, 'Pematung Kerajaan Singhasari', 'sekitar abad ke-13', 'Replika arca batu andesit masterpiece seni klasik Jawa Timur yang menggambarkan Dewi Kebijaksanaan dalam sikap padmasana dengan ukiran mahkota dan kain yang sangat halus.', 'col_prajnaparamita.jpg', '2026-10-06 18:57:00'),
(46, 'ZBM-PAT-2026-002', 'Pietà (Replika)', 2026, 2, 'Michelangelo Buonarroti', '1498-1499', 'Replika pahatan marmer Carrara Renaisans yang menampilkan komposisi piramidal penuh haru dengan lipatan jubah natural dan ekspresi ketenangan spiritual.', 'col_pieta.jpg', '2026-10-06 09:00:00'),
(47, 'ZBM-PAT-2026-003', 'Laocoön and His Sons (Replika)', 2025, 2, 'Agesander, Athenodoros & Polydoros', 'abad ke-1 SM', 'Replika kelompok patung marmer Helenistik yang menampilkan dinamika otot dan ekspresi dramatis pendeta Troya bersama kedua putranya.', 'col_laocoon.jpg', '2026-10-06 10:03:00'),
(48, 'ZBM-PAT-2026-004', 'Discobolus (Pelempar Cakram)', 2025, 2, 'Myron dari Eleutherae', 'sekitar 450 SM', 'Replika patung atlet Yunani Klasik yang membekukan momen puncak keseimbangan gerak sebelum melempar cakram dalam harmoni anatomi ideal.', 'col_discobolus.jpg', '2026-10-06 11:06:00'),
(49, 'ZBM-PAT-2026-005', 'Patung Dada Ratu Nefertiti (Replika)', 2025, 2, 'Thutmose', 'sekitar 1345 SM', 'Replika patung dada batu kapur berlapis stuko berwarna dari era Amarna Mesir Kuno yang menjadi simbol kesimetrisan dan keanggunan seni potret purba.', 'col_nefertiti.jpg', '2026-10-06 12:09:00'),
(50, 'ZBM-PAT-2026-006', 'Prajurit Pasukan Terakota (Replika)', 2024, 2, 'Pengrajin Dinasti Qin', 'sekitar 210 SM', 'Replika patung prajurit tanah liat bakar seukuran manusia asli dari kompleks makam Kaisar Qin Shi Huang dengan detail baju zirah dan raut wajah individual.', 'col_terracotta_warrior.jpg', '2026-10-06 13:12:00'),
(51, 'ZBM-PAT-2026-007', 'Apollo and Daphne (Replika)', 2024, 2, 'Gian Lorenzo Bernini', '1622-1625', 'Replika pahatan Barok marmer yang menangkap momen metamorfosis puitis ketika jari dan rambut nimfa Daphne berubah menjadi daun pohon salam.', 'col_apollo_daphne.jpg', '2026-10-06 14:15:00'),
(52, 'ZBM-PAT-2026-008', 'Psyche Revived by Cupid''s Kiss (Replika)', 2024, 2, 'Antonio Canova', '1787-1793', 'Replika mahakarya Neoklasik berbahan marmer putih yang menampilkan kelembutan gestur sayap dan lengkung tubuh dalam komposisi melingkar yang anggun.', 'col_psyche_cupid.jpg', '2026-10-06 15:18:00'),
(53, 'ZBM-PAT-2026-009', 'Kusir Perunggu Delphi (Charioteer)', 2023, 2, 'Pematung Yunani Klasik', 'sekitar 478 SM', 'Replika patung perunggu bergaya Klasik Awal yang memperingati kemenangan balap kereta di Pesta Olahraga Pitia dengan lipatan tunik menyerupai pilar Dorik.', 'col_charioteer_delphi.jpg', '2026-10-06 16:21:00'),
(54, 'ZBM-PAT-2026-010', 'Patung Dada Kaisar Marcus Aurelius', 2023, 2, 'Pematung Romawi Kuno', 'sekitar 170 M', 'Replika potret marmer Kaisar sekaligus filsuf Stoa Romawi dengan pahatan ikal rambut, janggut bertekstur dalam, dan tatapan reflektif.', 'col_marcus_aurelius.jpg', '2026-10-06 17:24:00'),
(55, 'ZBM-FOT-2026-001', 'Candi Borobudur Abad ke-19', 2026, 3, 'Isidore van Kinsbergen', '1873', 'Rekaman foto kolodion bersejarah karya perintis fotografi Hindia Belanda Isidore van Kinsbergen yang mendokumentasikan stupa dan teras Candi Borobudur sebelum pemugaran besar.', 'col_foto_borobudur.jpg', '2026-10-06 18:27:00'),
(56, 'ZBM-FOT-2026-002', 'Kompleks Candi Prambanan Tahun 1895', 2026, 3, 'Kassian Cephas', '1895', 'Foto dokumenter karya fotografer pribumi pertama Indonesia Kassian Cephas yang mengabadikan reruntuhan dan struktur utama Candi Siwa Prambanan pada akhir abad ke-19.', 'col_foto_prambanan.jpg', '2026-10-07 09:30:00'),
(57, 'ZBM-FOT-2026-003', 'Pemandangan dari Jendela di Le Gras', 2025, 3, 'Nicéphore Niépce', 'sekitar 1826', 'Heliografi tertua di dunia yang masih lestari, menjadi tonggak kelahiran teknologi fotografi kamera melalui pelat timah berlapis aspal Yudea.', 'col_le_gras.jpg', '2026-10-07 10:33:00'),
(58, 'ZBM-FOT-2026-004', 'Boulevard du Temple, Paris', 2025, 3, 'Louis Daguerre', '1838', 'Foto daguerreotype bersejarah dari jalanan Paris yang secara tak sengaja mengabadikan siluet manusia pertama dalam fotografi saat seseorang sedang menyemir sepatu.', 'col_boulevard_temple.jpg', '2026-10-07 11:36:00'),
(59, 'ZBM-FOT-2026-005', 'Pembangunan Menara Eiffel, Paris', 2025, 3, 'Louis-Émile Durandelle', '1888', 'Dokumentasi arsitektur besi tempa saat konstruksi tingkat kedua Menara Eiffel sedang berlangsung menjelang Pameran Dunia Paris 1889.', 'col_eiffel_construction.jpg', '2026-10-07 12:39:00'),
(60, 'ZBM-FOT-2026-006', 'Penerbangan Pertama Wright Bersaudara', 2024, 3, 'John T. Daniels', '1903', 'Foto ikonik detik-detik pesawat Wright Flyer mengudara selama 12 detik di bukit pasir Kitty Hawk, menandai dimulainya era penerbangan modern.', 'col_wright_flight.jpg', '2026-10-07 13:42:00'),
(61, 'ZBM-FOT-2026-007', 'Kali Besar & Kawasan Batavia Masa Lampau', 2024, 3, 'Woodbury & Page', 'sekitar 1875', 'Cetakan albumen bersejarah yang merekam aktivitas perahu kanal, jembatan gantung, dan deretan gedung niaga kolonial di sepanjang Kali Besar Batavia.', 'col_kali_besar.jpg', '2026-10-07 14:45:00'),
(62, 'ZBM-FOT-2026-008', 'Bangsal Keraton Yogyakarta Abad ke-19', 2024, 3, 'Kassian Cephas', 'sekitar 1890', 'Dokumentasi fotografi klasik istana Keraton Ngayogyakarta Hadiningrat karya Kassian Cephas yang menampilkan arsitektur pendopo tradisional Jawa.', 'col_keraton_jogja.jpg', '2026-10-07 15:48:00'),
(63, 'ZBM-FOT-2026-009', 'Stasiun Batavia Benedenstad (Jakarta Kota)', 2023, 3, 'Arsip Hindia Belanda / Tropenmuseum', 'sekitar 1929', 'Foto arsitektur Art Deco karya Frans Johan Louwrens Ghijsels sesaat setelah peresmian Stasiun Jakarta Kota sebagai simpul transportasi utama Nusantara.', 'col_stasiun_kota.jpg', '2026-10-07 16:51:00'),
(64, 'ZBM-ARS-2026-006', 'Peta Kuno Nusantara (Indiae Orientalis)', 2026, 4, 'Abraham Ortelius', '1570', 'Arsip kartografi klasik abad ke-16 karya Abraham Ortelius yang memetakan Kepulauan Nusantara, Jawa, Sumatra, Maluku, serta rute pelayaran rempah lengkap dengan ilustrasi kapal dan ornamen maritim.', 'col_peta_nusantara.jpg', '2026-10-07 17:54:00'),
(65, 'ZBM-ARS-2026-007', 'Manuskrip Anatomi Vitruvian Man', 2026, 4, 'Leonardo da Vinci', 'sekitar 1490', 'Folio gambar pena dan tinta di atas kertas karya Leonardo da Vinci yang memadukan ilmu anatomi, geometri lingkaran-persegi, serta catatan tulisan cermin khas Renaisans.', 'col_vitruvian_man.jpg', '2026-10-07 18:57:00'),
(66, 'ZBM-ARS-2026-008', 'Sketsa Mesin Terbang (Ornithopter)', 2025, 4, 'Leonardo da Vinci', 'sekitar 1488', 'Lembar manuskrip teknik dari buku catatan Leonardo da Vinci yang merancang mekanisme sayap kepak bertenaga manusia terinspirasi struktur anatomi burung.', 'col_ornithopter.jpg', '2026-10-07 09:00:00'),
(67, 'ZBM-ARS-2026-009', 'Prasasti Batu Rosetta (Rosetta Stone)', 2025, 4, 'Juru Tulis Dinasti Ptolemaik', '196 SM', 'Dokumentasi epigrafi dekrit tiga aksara (Hieroglif Mesir, Demotik, dan Yunani Kuno) yang menjadi kunci pembuka pembacaan aksara Mesir Kuno modern.', 'col_rosetta_stone.jpg', '2026-10-07 10:03:00'),
(68, 'ZBM-ARS-2026-010', 'Piagam Agung Magna Carta (Salinan 1215)', 2025, 4, 'Kanselir Kerajaan Inggris', '1215', 'Faksimile manuskrip perkamen beraksara Latin abad pertengahan yang menjadi fondasi historis prinsip supremasi hukum dan pembatasan kekuasaan absolut.', 'col_magna_carta.jpg', '2026-10-07 11:06:00'),
(69, 'ZBM-ARS-2026-011', 'Peta Dunia Fra Mauro (Mappa Mundi)', 2024, 4, 'Fra Mauro', 'sekitar 1450', 'Mahakarya kartografi Venesia abad ke-15 berorientasi selatan di atas dengan ribuan anotasi geografis termasuk catatan awal mengenai kepulauan Jawa dan Nusantara.', 'col_fra_mauro.jpg', '2026-10-07 12:09:00'),
(70, 'ZBM-ARS-2026-012', 'Naskah Lontar Kakawin Nusantara', 2024, 4, 'Pujangga Klasik Bali-Jawa', 'abad ke-19', 'Arsip manuskrip daun tal (lontar) beraksara Jawa-Bali yang diikat bilah kayu berukir, menyimpan syair sastra klasik, silsilah sejarah, serta kearifan lokal Nusantara.', 'col_lontar.jpg', '2026-10-07 13:12:00'),
(71, 'ZBM-ARS-2026-013', 'Peta Kota Batavia & Benteng Kasteel', 2024, 4, 'Joan Blaeu', 'sekitar 1650', 'Peta tata kota historis Batavia abad ke-17 yang merinci jaringan kanal, tembok pertahanan, benteng pelabuhan, serta pemukiman awal di pesisir utara Jawa.', 'col_peta_batavia.jpg', '2026-10-08 14:15:00');

UPDATE `koleksi_museum` k
JOIN `kategori_koleksi` c ON k.`id_kategori_koleksi` = c.`id_kategori_koleksi`
SET k.`lokasi_koleksi` = c.`lokasi_galeri`
WHERE k.`lokasi_koleksi` IS NULL;

INSERT INTO `anggota` (`username`, `email`, `password_hash`, `nama_lengkap`, `tanggal_lahir`, `kategori_anggota`, `lembaga_asal`, `peran`) VALUES
('admin_zabalance', 'admin@zabalance.id', 'y$LMnw9u4JA.tDSBkbJYyJ/e2T2TrmQpR1AwL1uXAI0aBzLbLiqwnbu', 'Admin Sistem ZA Balance', '1990-01-01', 'Umum', 'Perorangan / Umum', 'admin'),
('kurator_zabalance', 'kurator@zabalance.id', 'y$quigZR/TDk8/G/J1Pn4Ck.p0T/SAv0g4kCoFJQMXBAhPBxX7wWOpO', 'Kurator Museum ZA Balance', '1990-01-01', 'Umum', 'Perorangan / Umum', 'kurator'),
('pelajar_sekolah', 'pelajar@zabalance.id', 'y$y744OuBAm9GAbDs2.EBYc.m7j6xejXz9xKA57Hs20M7/NjfMceKNG', 'Raka Pratama (Pelajar SMA)', '2009-04-12', 'Pelajar / Mahasiswa', 'Sekolah', 'anggota'),
('mahasiswa_zabalance', 'mahasiswa@zabalance.id', 'y$zrBuXtfXMnIinlZIRpTSL.DaopBUDE9oVtmYMbTmDUq2G7vcYFuRK', 'Nadia Kusuma (Mahasiswa)', '2004-08-17', 'Pelajar / Mahasiswa', 'Perguruan Tinggi', 'anggota'),
('peneliti_zabalance', 'peneliti@zabalance.id', 'y$O1sScQdXRQUAisOMJtgnv.iOAnJtKJr0qUXV2wkbWd/IL9LMWOZt.', 'Dr. Dimas Mahendra', '1985-11-03', 'Peneliti', 'Lembaga Penelitian', 'anggota'),
('umum_zabalance', 'umum@zabalance.id', 'y/lfjrCFb2d8orGn36A.eePP4B/ZFyYw/nT7j0jKM/7DuP2KQvyJO', 'Siti Rahmawati', '1996-06-21', 'Umum', 'Perorangan / Umum', 'anggota'),
('komunitas_seni', 'komunitas@zabalance.id', 'yCHMHg7H2XwyCpZdZkNoyuMMfSAacETBb7Vcxwv.gVlRxrHSvhhg.', 'Bima Aditya (Komunitas Seni)', '1994-02-14', 'Umum', 'Komunitas Seni', 'anggota');

CREATE TABLE `reservasi_tur` (
  `id_reservasi`      INT NOT NULL AUTO_INCREMENT,
  `id_anggota`        INT NOT NULL,
  `kode_booking`      VARCHAR(24) NOT NULL,
  `kode_tiket`        VARCHAR(20) NULL DEFAULT NULL,
  `nama_pemesan`      VARCHAR(60) NOT NULL,
  `jenis_tur`         VARCHAR(50) NOT NULL,
  `kategori_pemesan`  VARCHAR(40) NOT NULL,
  `sesi_kunjungan`    VARCHAR(30) NOT NULL,
  `tanggal_kunjungan` DATE NOT NULL,
  `jumlah_peserta`    INT NOT NULL,
  `jumlah_pemandu`    INT NOT NULL,
  `harga_dasar`       INT NOT NULL,
  `biaya_tambahan`    INT NOT NULL DEFAULT 0,
  `persen_diskon`     INT NOT NULL DEFAULT 0,
  `nominal_diskon`    INT NOT NULL DEFAULT 0,
  `total_bayar`       INT NOT NULL,
  `status_bayar`      ENUM('menunggu','lunas') NOT NULL DEFAULT 'menunggu',
  `metode_bayar`      VARCHAR(50) NULL DEFAULT NULL,
  `kode_referensi`    VARCHAR(35) NULL DEFAULT NULL,
  `tanggal_pesan`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_bayar`     DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id_reservasi`),
  UNIQUE KEY `uq_kode_booking` (`kode_booking`),
  UNIQUE KEY `uq_kode_tiket` (`kode_tiket`),
  KEY `idx_anggota_status` (`id_anggota`, `status_bayar`),
  CONSTRAINT `fk_reservasi_anggota` FOREIGN KEY (`id_anggota`)
    REFERENCES `anggota` (`id_anggota`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reset_sandi` (
  `id_reset`        INT NOT NULL AUTO_INCREMENT,
  `id_anggota`      INT NOT NULL,
  `kode_pengajuan`  VARCHAR(22) NOT NULL,
  `alasan_reset`    VARCHAR(200) NULL DEFAULT NULL,
  `status`          ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `sandi_sementara` VARCHAR(32) NULL DEFAULT NULL,
  `sudah_diganti`   TINYINT(1) NOT NULL DEFAULT 0,
  `tanggal_ajuan`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_proses`  DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id_reset`),
  UNIQUE KEY `uq_kode_pengajuan` (`kode_pengajuan`),
  KEY `idx_reset_status` (`status`, `id_anggota`),
  CONSTRAINT `fk_reset_anggota` FOREIGN KEY (`id_anggota`)
    REFERENCES `anggota` (`id_anggota`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `php_sessions` (
  `id`         VARCHAR(128) NOT NULL,
  `data`       MEDIUMTEXT NOT NULL,
  `updated_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_updated_at` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `koleksi_media` (
  `nama_file`   VARCHAR(64) NOT NULL,
  `mime`        VARCHAR(50) NOT NULL,
  `data`        MEDIUMBLOB NOT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`nama_file`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
