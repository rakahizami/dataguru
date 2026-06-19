-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 26 Bulan Mei 2026 pada 06.26
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sekolah`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `guru`
--

CREATE TABLE `guru` (
  `id` int(11) NOT NULL,
  `nip` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `mata_pelajaran` varchar(50) NOT NULL,
  `no_hp` varchar(15) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `guru`
--

INSERT INTO `guru` (`id`, `nip`, `nama`, `mata_pelajaran`, `no_hp`, `deskripsi`, `foto`, `updated_at`) VALUES
(1, '19800101200501', 'Drs. Ahmad Subagja', 'Fisika', '081234567801', 'Drs. Ahmad Subagja merupakan guru Fisika berpengalaman dengan masa mengajar lebih dari 20 tahun. Beliau dikenal sebagai pengajar yang sabar dan mampu menyederhanakan konsep-konsep fisika yang kompleks menjadi mudah dipahami siswa. Aktif dalam berbagai seminar pendidikan sains tingkat nasional dan pernah meraih penghargaan Guru Berprestasi tingkat kabupaten.', NULL, '2026-04-30 06:54:35'),
(2, '19820315200802', 'Dra. Maria Ulfa', 'Biologi', '081234567802', 'Dra. Maria Ulfa adalah guru Biologi yang berdedikasi tinggi dalam mengembangkan minat siswa terhadap ilmu hayati. Beliau aktif membimbing ekstrakurikuler KIR (Karya Ilmiah Remaja) dan telah membawa tim sekolah meraih juara di olimpiade biologi tingkat provinsi selama tiga tahun berturut-turut. Dikenal ramah dan selalu menghadirkan metode pembelajaran berbasis eksperimen.', NULL, '2026-05-26 04:12:22'),
(3, '19850720201001', 'Bambang Wijaya, M.Kom', 'Informatika', '081234567803', 'Bambang Wijaya, M.Kom adalah guru Informatika yang mengikuti perkembangan teknologi dengan sangat antusias. Berlatar belakang S2 Ilmu Komputer, beliau aktif memperkenalkan pemrograman dan literasi digital kepada siswa sejak dini. Pernah menjadi narasumber workshop coding untuk guru-guru se-kabupaten dan memiliki sertifikasi internasional di bidang jaringan komputer.', NULL, '2026-04-30 06:54:35'),
(5, '19781130200301', 'Dr. Robertus Lim', 'Kimia', '081234567805', 'Dr. Robertus Lim merupakan guru Kimia dengan gelar doktoral di bidang kimia organik. Pengalaman penelitiannya di laboratorium universitas memberikan nuansa akademis yang kuat dalam setiap pembelajaran. Beliau dikenal tegas namun adil, dan selalu mendorong siswa untuk berpikir kritis. Beberapa karya ilmiahnya telah dipublikasikan di jurnal pendidikan sains nasional.', NULL, '2026-04-30 06:54:35'),
(6, '19920825201801', 'Eko Prasetyo, S.Pd', 'olahraga', '081234567806', 'Eko Prasetyo, S.Pd adalah guru Olahraga yang bersemangat dan penuh energi positif. Mantan atlet bulu tangkis tingkat daerah ini berhasil menularkan semangat berolahraga kepada para siswa. Di bawah bimbingannya, tim olahraga sekolah berhasil meraih berbagai medali dalam ajang POPDA. Beliau juga aktif mempromosikan gaya hidup sehat di lingkungan sekolah.', NULL, '2026-05-26 04:18:35'),
(7, '19870410201202', 'Dewi Lestari, M.Hum', 'Bahasa Indonesia', '081234567807', 'Dewi Lestari, M.Hum adalah guru Bahasa Indonesia yang memiliki kecintaan mendalam terhadap sastra dan budaya lokal. Berlatar belakang S2 Humaniora, beliau kerap mengintegrasikan karya sastra daerah dalam pembelajaran untuk menumbuhkan rasa cinta tanah air siswa. Aktif membimbing majalah dinding sekolah dan pernah menerbitkan kumpulan puisi karya siswa binaannya.', NULL, '2026-04-30 06:54:35'),
(8, '19830214200901', 'Hendra Kurniawan, S.T', 'Seni Budaya', '081234567808', 'Hendra Kurniawan, S.T membawa perspektif unik dalam pembelajaran Seni Budaya dengan latar belakang teknik yang dimilikinya. Beliau memadukan estetika seni dengan pendekatan sistematis sehingga siswa mampu mengapresiasi seni secara mendalam. Aktif berkolaborasi dengan komunitas seni lokal dan pernah menggelar pameran karya siswa yang mendapat perhatian luas dari masyarakat.', NULL, '2026-04-30 06:54:35'),
(9, '19940605202003', 'Lina Marlina, S.Pd', 'Ekonomi', '081234567809', 'Lina Marlina, S.Pd adalah guru Ekonomi muda yang inovatif dan dekat dengan para siswa. Beliau kerap menghadirkan studi kasus bisnis nyata dan simulasi pasar sederhana untuk membuat materi ekonomi terasa relevan dan menarik. Aktif membimbing koperasi siswa sekolah sebagai laboratorium ekonomi nyata, serta rajin mengikuti pelatihan peningkatan kompetensi guru.', NULL, '2026-04-30 06:54:35'),
(10, '19751212200101', 'Agus Setiawan, M.Si', 'Sejarah', '081234567810', 'Agus Setiawan, M.Si adalah guru Sejarah senior yang menjadi panutan di sekolah. Dengan pengalaman mengajar lebih dari 25 tahun, beliau memiliki cara bercerita yang khas sehingga pelajaran sejarah terasa hidup dan tidak membosankan. Aktif menulis artikel sejarah lokal dan pernah menjadi konsultan dalam pembuatan buku teks sejarah daerah. Sosok yang dihormati oleh seluruh warga sekolah.', NULL, '2026-04-30 06:54:35'),
(14, '19870410201202', 'muhammad putra sadewa', 'pramuka', '082166778899', 'guru  fropesional', '', '2026-05-26 04:17:35');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password`) VALUES
(1, 'admin', 'admin123'),
(3, 'Akhtar', 'karim12');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `guru`
--
ALTER TABLE `guru`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `guru`
--
ALTER TABLE `guru`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
