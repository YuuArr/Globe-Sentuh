-- Schema and learning content exported from the thesis server (personal data removed).

-- phpMyAdmin SQL Dump
-- version 4.6.6deb5
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Apr 28, 2026 at 05:14 AM
-- Server version: 10.3.36-MariaDB-0+deb10u2
-- PHP Version: 7.3.31-1~deb10u2

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `globef`
--

-- --------------------------------------------------------

--
-- Table structure for table `tb_detail_soal`
--

CREATE TABLE `tb_detail_soal` (
  `id_detail` int(11) NOT NULL,
  `id_riwayat` int(11) NOT NULL,
  `id_soal` int(11) NOT NULL,
  `jumlah_salah` int(11) NOT NULL DEFAULT 0,
  `status_akhir` enum('benar','salah_3_kali') NOT NULL,
  `poin_didapat` int(11) NOT NULL,
  `waktu_jawab` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- --------------------------------------------------------

--
-- Table structure for table `tb_guru`
--

CREATE TABLE `tb_guru` (
  `id_guru` int(11) NOT NULL,
  `nama_guru` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- --------------------------------------------------------

--
-- Table structure for table `tb_log_belajar`
--

CREATE TABLE `tb_log_belajar` (
  `id_log_belajar` int(11) NOT NULL,
  `rfid_tag` varchar(50) NOT NULL,
  `id_benua` int(11) NOT NULL,
  `waktu_akses` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- --------------------------------------------------------

--
-- Table structure for table `tb_materi_benua`
--

CREATE TABLE `tb_materi_benua` (
  `id_benua` int(11) NOT NULL,
  `nama_benua` varchar(50) NOT NULL,
  `pin_sensor` int(11) NOT NULL,
  `pin_led` int(11) NOT NULL,
  `deskripsi` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `tb_materi_benua`
--

INSERT INTO `tb_materi_benua` (`id_benua`, `nama_benua`, `pin_sensor`, `pin_led`, `deskripsi`) VALUES
(1, 'Asia', 5, 20, 'Benua Asia adalah benua terbesar dan memiliki penduduk paling banyak di dunia. Kawasan ini memiliki kondisi geografis yang sangat beragam, mulai dari daerah yang sangat panas hingga wilayah yang sangat dingin, seperti di Pegunungan Himalaya. Di Asia terdapat Gunung Everest, gunung tertinggi di dunia yang berada di perbatasan Nepal dan Tiongkok. Selain itu, Asia juga memiliki dataran tinggi, dataran rendah, gurun, serta hutan hujan tropis seperti yang ada di Indonesia. Secara geologis, Asia menjadi tempat bertemunya tiga jalur pegunungan besar dunia, yaitu Sirkum Mediterania, Sirkum Pasifik, dan jalur pegunungan Australia. Pertemuan jalur lempeng ini membuat beberapa negara di Asia sering mengalami gempa bumi, salah satunya negara Jepang. Asia juga merupakan rumah bagi banyak negara besar dan berpengaruh, misalnya Jepang, Cina, India, Korea, Arab Saudi, dan banyak lagi. Keberagaman geografis dan budaya membuat Asia memiliki kekayaan alam yang sangat besar, mulai dari hasil pertanian, perikanan, mineral, hingga energi. Letaknya yang luas juga menyebabkan Asia memiliki berbagai iklim dan cara hidup yang berbeda-beda. Karena itu, benua ini menjadi salah satu pusat perkembangan budaya, perdagangan, dan peradaban sejak ribuan tahun lalu.'),
(2, 'Eropa', 6, 21, 'Benua Eropa adalah satu-satunya benua yang tidak memiliki gurun. Sebagian besar wilayahnya beriklim subtropis, dengan empat musim yang jelas: panas, gugur, dingin, dan semi. Kondisi iklim ini membuat Eropa sangat cocok untuk pertanian, terutama gandum, jagung, kentang, dan buah-buahan. Selain pertanian, Eropa berkembang pesat dalam bidang industri dan teknologi, sehingga banyak negara di benua ini masuk kategori negara maju. Negara-negara seperti Inggris, Prancis, Italia, Jerman, Norwegia, dan Spanyol memiliki infrastruktur modern dan kualitas pendidikan yang tinggi. Salah satu kenampakan alam paling terkenal di Eropa adalah Pegunungan Alpen, yang dikenal dengan salju dan olahraga ski. Eropa juga memiliki sejarah panjang tentang kerajaan, seni, ilmu pengetahuan, dan budaya. Banyak penemuan ilmiah, karya seni klasik, serta nilai demokrasi modern lahir dari benua ini. Keberagaman budaya, arsitektur, dan bahasanya membuat Eropa menjadi salah satu tujuan wisata paling populer di dunia.'),
(3, 'Afrika', 13, 27, 'Benua Afrika merupakan benua dengan penduduk terbanyak kedua setelah Asia. Sebagian besar wilayah Afrika memiliki iklim tropis, sehingga banyak ditemukan padang rumput luas (savana) yang menjadi habitat berbagai hewan khas seperti singa, zebra, dan jerapah. Afrika juga dikenal memiliki Gurun Sahara, gurun paling luas di dunia, yang membuat beberapa negara di wilayah tersebut mengalami kekeringan dan kesulitan dalam pertanian. Afrika memiliki salah satu kenampakan alam terpenting di dunia, yaitu Sungai Nil, sungai terpanjang di Bumi. Daerah di sepanjang Sungai Nil menjadi pusat kehidupan masyarakat Mesir sejak ribuan tahun lalu. Selain itu, Afrika memiliki gunung-gunung tinggi seperti Kilimanjaro dan banyak danau besar, salah satunya Danau Victoria. Walaupun kaya akan sumber daya alam, banyak negara di Afrika masih menghadapi tantangan ekonomi. Faktor iklim kering, kekurangan air, serta beberapa konflik internal membuat perkembangan sosial-ekonominya terhambat. Namun, Afrika tetap memiliki potensi besar di bidang pertanian, peternakan, pariwisata, dan sumber daya mineral. Keberagaman budaya dan alamnya menjadikan Afrika salah satu benua paling unik di dunia.'),
(4, 'Amerika', 19, 22, 'Benua Amerika membentang panjang dari Kutub Utara hingga mendekati Kutub Selatan, sehingga memiliki hampir semua jenis iklim: tropis, subtropis, sedang, kering, hingga dingin. Karena bentuknya yang memanjang dari utara ke selatan, Amerika memiliki kekayaan alam yang sangat beragam. Di Amerika terdapat Sungai Amazon, sungai dengan aliran air terbesar di dunia; Pegunungan Andes, jajaran gunung terpanjang; serta Air Terjun Niagara dan Grand Canyon yang menjadi ikon wisata dunia. Amerika terbagi menjadi Amerika Utara, Amerika Tengah, dan Amerika Selatan. Di Amerika Utara terdapat negara maju seperti Amerika Serikat dan Kanada. Sementara di Amerika Selatan, terdapat negara Brasil, Argentina, Peru, dan banyak negara tropis lainnya. Kondisi geografis yang beragam membuat negara-negara di Amerika mampu mengembangkan pertanian, peternakan, industri, dan teknologi secara seimbang. Benua Amerika juga memiliki sejarah penting dalam pengembangan ilmu pengetahuan dan budaya global. Peradaban kuno seperti suku Maya dan Inca pernah berkembang di wilayah ini. Hingga sekarang, Amerika tetap menjadi salah satu pusat ekonomi dan teknologi dunia.'),
(5, 'Australia', 26, 23, 'Australia merupakan benua dengan wilayah paling kecil dan sering disebut sebagai benua pulau karena seluruh wilayahnya dikelilingi lautan. Benua ini juga dikenal sebagai benua paling rata, karena sebagian besar wilayahnya berupa dataran luas yang tidak terlalu tinggi dari permukaan laut. Kondisi geografis yang datar dan beriklim kering membuat Australia sangat cocok untuk peternakan domba dan sapi serta pertanian tertentu. Australia memiliki kenampakan alam terkenal, yaitu Great Barrier Reef, terumbu karang terbesar di dunia. Selain itu, Australia dihuni banyak hewan unik yang tidak ditemukan di tempat lain, seperti kangguru, koala, platypus, dan wombat. Sebagian wilayah Australia berupa gurun dan sabana, sementara bagian timurnya lebih subur dengan kota besar seperti Sydney dan Melbourne. Sebagai negara maju, Australia memiliki kualitas hidup tinggi, pendidikan yang baik, dan teknologi modern. Letaknya yang berada di belahan Bumi selatan membuat musim-musim di Australia berlawanan dengan negara-negara di belahan utara.'),
(6, 'Antartika', 16, 18, 'Antartika adalah benua yang seluruh wilayahnya tertutup es dan merupakan tempat paling dingin di Bumi. Suhu di Antartika dapat mencapai di bawah -50°C, sehingga benua ini tidak memiliki penduduk tetap. Tidak ada negara yang berada di Antartika, dan wilayah ini hanya digunakan untuk penelitian ilmiah oleh para peneliti dari berbagai negara. Karena kondisi alamnya yang ekstrem, Antartika menjadi salah satu tempat paling bersih dan paling sedikit disentuh manusia. Benua ini berfungsi sebagai penyeimbang iklim Bumi, karena lapisan esnya sangat penting untuk mengatur suhu global. Walaupun tertutup es, Antartika dikelilingi oleh laut yang kaya ikan dan organisme laut lainnya. Meskipun sulit dijangkau, Antartika sangat penting bagi ilmu pengetahuan. Para peneliti mempelajari perubahan iklim, pergerakan es, perkembangan kehidupan mikroorganisme ekstrem, dan kondisi lingkungan global dari benua ini.');

-- --------------------------------------------------------

--
-- Table structure for table `tb_riwayat_soal`
--

CREATE TABLE `tb_riwayat_soal` (
  `id_riwayat` int(11) NOT NULL,
  `rfid_tag` varchar(50) NOT NULL,
  `skor_total` int(11) NOT NULL,
  `waktu_selesai` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- --------------------------------------------------------

--
-- Table structure for table `tb_scan_rfid`
--

CREATE TABLE `tb_scan_rfid` (
  `id` int(11) NOT NULL DEFAULT 1,
  `rfid_tag` varchar(50) DEFAULT '',
  `status` enum('idle','menunggu','selesai') DEFAULT 'idle'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- --------------------------------------------------------

--
-- Table structure for table `tb_siswa`
--

CREATE TABLE `tb_siswa` (
  `rfid_tag` varchar(50) NOT NULL,
  `nis` varchar(20) NOT NULL,
  `nama_siswa` varchar(100) NOT NULL,
  `kelas` varchar(20) NOT NULL,
  `waktu_daftar` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- --------------------------------------------------------

--
-- Table structure for table `tb_soal`
--

CREATE TABLE `tb_soal` (
  `id_soal` int(11) NOT NULL,
  `id_benua` int(11) NOT NULL,
  `tingkat_kesulitan` int(11) NOT NULL,
  `tipe_jawaban` enum('sentuh','suara') NOT NULL,
  `teks_soal` text NOT NULL,
  `kunci_jawaban_suara` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `tb_soal`
--

INSERT INTO `tb_soal` (`id_soal`, `id_benua`, `tingkat_kesulitan`, `tipe_jawaban`, `teks_soal`, `kunci_jawaban_suara`) VALUES
(1, 1, 1, 'sentuh', 'Tunjukkan benua Asia pada globe.', NULL),
(2, 2, 1, 'sentuh', 'Tunjukkan benua Eropa pada globe.', NULL),
(3, 3, 1, 'sentuh', 'Tunjukkan benua Afrika pada globe.', NULL),
(4, 4, 1, 'sentuh', 'Tunjukkan benua Amerika pada globe.', NULL),
(5, 5, 1, 'sentuh', 'Tunjukkan benua Australia pada globe.', NULL),
(6, 6, 1, 'sentuh', 'Tunjukkan benua Antartika pada globe.', NULL),
(7, 1, 1, 'suara', 'Sebutkan satu negara di benua Asia.', 'indonesia'),
(8, 2, 1, 'suara', 'Sebutkan satu negara di benua Eropa.', 'inggris'),
(9, 3, 1, 'suara', 'Sebutkan satu negara di benua Afrika.', 'mesir'),
(10, 4, 1, 'suara', 'Sebutkan satu negara di benua Amerika.', 'amerika serikat'),
(11, 5, 1, 'suara', 'Sebutkan satu negara di benua Australia.', 'australia'),
(12, 6, 1, 'sentuh', 'Tunjukan Benua, yang tidak memiliki negara.', NULL),
(13, 1, 1, 'sentuh', 'Tunjukkan di benua mana negara Indonesia pada globe.', NULL),
(14, 2, 1, 'sentuh', 'Tunjukkan di benua mana negara Inggris pada globe.', NULL),
(15, 4, 1, 'sentuh', 'Tunjukkan di benua mana negara Brasil pada globe.', NULL),
(16, 3, 1, 'sentuh', 'Tunjukkan di benua mana negara Mesir pada globe.', NULL),
(17, 5, 1, 'sentuh', 'Tunjukkan di benua mana negara Australia pada globe.', NULL),
(18, 1, 2, 'suara', 'Apa nama gunung tertinggi di dunia.', 'everest'),
(19, 3, 2, 'suara', 'Apa nama sungai terpanjang di Afrika.', 'nil'),
(20, 3, 2, 'suara', 'Apa nama gurun terbesar di dunia.', 'sahara'),
(21, 4, 2, 'suara', 'Apa nama air terjun yang terkenal di Amerika.', 'niagara'),
(22, 5, 2, 'suara', 'Apa nama terumbu karang terbesar di Australia.', 'great barrier reef'),
(23, 3, 2, 'sentuh', 'Tunjukkan di benua mana Gurun Sahara pada globe.', NULL),
(24, 1, 2, 'sentuh', 'Tunjukkan di benua mana Gunung Everest pada globe.', NULL),
(25, 4, 2, 'sentuh', 'Tunjukkan di benua mana Sungai Amazon pada globe.', NULL),
(26, 1, 2, 'sentuh', 'Tunjukkan di benua mana Hutan Kalimantan pada globe.', NULL),
(27, 5, 2, 'sentuh', 'Tunjukkan di benua mana Great Barrier Reef pada globe.', NULL),
(28, 1, 2, 'suara', 'Sebutkan jumlah benua yang digunakan dalam bab ini.', '6'),
(29, 2, 2, 'suara', 'Sebutkan satu contoh negara yang memiliki empat musim.', 'jepang atau jerman'),
(30, 5, 2, 'suara', 'Negara apa yang terkenal dengan peternakannya.', 'selandia baru'),
(31, 2, 2, 'suara', 'Negara apa, yang memanfaatkan angin, sebagai energi.', 'denmark'),
(32, 1, 2, 'suara', 'Sebutkan negara yang sering dilanda gempa.', 'jepang'),
(33, 1, 3, 'suara', 'Apa nama lempeng yang membentuk dasar samudra.', 'lempeng samudra'),
(34, 1, 3, 'suara', 'Apa nama lempeng yang menjadi dasar daratan benua.', 'lempeng benua'),
(35, 2, 3, 'sentuh', 'Tunjukan benua yang tidak memiliki gurun.', NULL),
(36, 3, 3, 'suara', 'Apa iklim utama Benua Afrika.', 'tropis'),
(37, 3, 3, 'suara', 'Apa jenis kenampakan alam yang banyak terdapat di Afrika', 'padang rumput'),
(38, 1, 3, 'sentuh', 'Tunjukan benua dengan luas wilayah terbesar.', NULL),
(39, 4, 3, 'suara', 'Apa alasan Benua Amerika memiliki banyak jenis iklim.', 'panjang'),
(40, 5, 3, 'sentuh', 'Tunjukkan benua yang memiliki wilayah dataran paling rata.', NULL),
(41, 1, 3, 'suara', 'Pertemuan tiga jalur pegunungan besar dunia terjadi di negara mana.', 'indonesia'),
(42, 3, 3, 'sentuh', 'Tunjukan benua yang memiliki populasi terbanyak kedua setelah Asia.', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tb_detail_soal`
--
ALTER TABLE `tb_detail_soal`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_riwayat` (`id_riwayat`),
  ADD KEY `id_soal` (`id_soal`);

--
-- Indexes for table `tb_guru`
--
ALTER TABLE `tb_guru`
  ADD PRIMARY KEY (`id_guru`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `tb_log_belajar`
--
ALTER TABLE `tb_log_belajar`
  ADD PRIMARY KEY (`id_log_belajar`),
  ADD KEY `rfid_tag` (`rfid_tag`),
  ADD KEY `id_benua` (`id_benua`);

--
-- Indexes for table `tb_materi_benua`
--
ALTER TABLE `tb_materi_benua`
  ADD PRIMARY KEY (`id_benua`);

--
-- Indexes for table `tb_riwayat_soal`
--
ALTER TABLE `tb_riwayat_soal`
  ADD PRIMARY KEY (`id_riwayat`),
  ADD KEY `rfid_tag` (`rfid_tag`);

--
-- Indexes for table `tb_scan_rfid`
--
ALTER TABLE `tb_scan_rfid`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tb_siswa`
--
ALTER TABLE `tb_siswa`
  ADD PRIMARY KEY (`rfid_tag`);

--
-- Indexes for table `tb_soal`
--
ALTER TABLE `tb_soal`
  ADD PRIMARY KEY (`id_soal`),
  ADD KEY `id_benua` (`id_benua`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tb_detail_soal`
--
ALTER TABLE `tb_detail_soal`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;
--
-- AUTO_INCREMENT for table `tb_guru`
--
ALTER TABLE `tb_guru`
  MODIFY `id_guru` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;
--
-- AUTO_INCREMENT for table `tb_log_belajar`
--
ALTER TABLE `tb_log_belajar`
  MODIFY `id_log_belajar` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;
--
-- AUTO_INCREMENT for table `tb_materi_benua`
--
ALTER TABLE `tb_materi_benua`
  MODIFY `id_benua` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;
--
-- AUTO_INCREMENT for table `tb_riwayat_soal`
--
ALTER TABLE `tb_riwayat_soal`
  MODIFY `id_riwayat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;
--
-- AUTO_INCREMENT for table `tb_soal`
--
ALTER TABLE `tb_soal`
  MODIFY `id_soal` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;
--
-- Constraints for dumped tables
--

--
-- Constraints for table `tb_detail_soal`
--
ALTER TABLE `tb_detail_soal`
  ADD CONSTRAINT `tb_detail_soal_ibfk_1` FOREIGN KEY (`id_riwayat`) REFERENCES `tb_riwayat_soal` (`id_riwayat`) ON DELETE CASCADE,
  ADD CONSTRAINT `tb_detail_soal_ibfk_2` FOREIGN KEY (`id_soal`) REFERENCES `tb_soal` (`id_soal`) ON DELETE CASCADE;

--
-- Constraints for table `tb_log_belajar`
--
ALTER TABLE `tb_log_belajar`
  ADD CONSTRAINT `tb_log_belajar_ibfk_1` FOREIGN KEY (`rfid_tag`) REFERENCES `tb_siswa` (`rfid_tag`) ON DELETE CASCADE,
  ADD CONSTRAINT `tb_log_belajar_ibfk_2` FOREIGN KEY (`id_benua`) REFERENCES `tb_materi_benua` (`id_benua`) ON DELETE CASCADE;

--
-- Constraints for table `tb_riwayat_soal`
--
ALTER TABLE `tb_riwayat_soal`
  ADD CONSTRAINT `tb_riwayat_soal_ibfk_1` FOREIGN KEY (`rfid_tag`) REFERENCES `tb_siswa` (`rfid_tag`) ON DELETE CASCADE;

--
-- Constraints for table `tb_soal`
--
ALTER TABLE `tb_soal`
  ADD CONSTRAINT `tb_soal_ibfk_1` FOREIGN KEY (`id_benua`) REFERENCES `tb_materi_benua` (`id_benua`) ON DELETE CASCADE;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
