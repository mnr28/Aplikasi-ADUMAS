-- phpMyAdmin SQL Dump
-- version 6.0.0-dev+20250718.d42db65a1e
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Apr 20, 2026 at 03:11 AM
-- Server version: 8.4.3
-- PHP Version: 8.4.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_ukk_adumas`
--

-- --------------------------------------------------------

--
-- Table structure for table `laporan`
--

CREATE TABLE `laporan` (
  `id_laporan` int NOT NULL,
  `periode` varchar(50) NOT NULL,
  `jumlah_pengaduan` int NOT NULL,
  `jumlah_selesai` int NOT NULL,
  `dibuat_oleh` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengaduan`
--

CREATE TABLE `pengaduan` (
  `id_pengaduan` int NOT NULL,
  `tgl_pengaduan` date NOT NULL,
  `id_user` int NOT NULL,
  `isi_laporan` text NOT NULL,
  `foto` varchar(255) NOT NULL,
  `lokasi` text,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `status` enum('0','proses','selesai') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengaduan`
--

INSERT INTO `pengaduan` (`id_pengaduan`, `tgl_pengaduan`, `id_user`, `isi_laporan`, `foto`, `lokasi`, `latitude`, `longitude`, `status`) VALUES
(14, '2026-04-13', 7, 'jalan rusak', '1776074573_jalan rusak.jpg', 'Koordinat: -6.809714, 107.922165', -6.80971400, 107.92216500, 'selesai'),
(17, '2026-04-16', 7, 'selokan rusak', '1776307589_selokan rusak.jpg', 'Koordinat: -6.809714, 107.922165', -6.80971400, 107.92216500, 'proses'),
(18, '2026-04-16', 7, 'pohon tumbang', '1776314623_pohon tumbang.jpg', 'Koordinat: -6.809713, 107.922144', -6.80971303, 107.92214412, 'selesai'),
(19, '2026-04-16', 3, 'jalan rusak parah banget', '1776318220_jalan rusak parah.jpg', 'Koordinat: -6.809714, 107.922165', -6.80971400, 107.92216500, 'proses'),
(20, '2026-04-20', 11, 'longsor', '1776652585_longsor.jpg', 'Koordinat: -6.835578, 107.923642', -6.83557753, 107.92364188, 'proses'),
(21, '2026-04-20', 11, 'banjir', '1776652622_banjir.jpg', 'Koordinat: -6.835566, 107.923641', -6.83556628, 107.92364082, 'selesai'),
(22, '2026-04-20', 11, 'jalan rusak', '1776653723_jalan rusak parah.jpg', 'Koordinat: -6.835865, 107.923721', -6.83586500, 107.92372100, '0');

-- --------------------------------------------------------

--
-- Table structure for table `tanggapan`
--

CREATE TABLE `tanggapan` (
  `id_tanggapan` int NOT NULL,
  `id_pengaduan` int NOT NULL,
  `tgl_tanggapan` date NOT NULL,
  `tanggapan` text NOT NULL,
  `id_petugas` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tanggapan`
--

INSERT INTO `tanggapan` (`id_tanggapan`, `id_pengaduan`, `tgl_tanggapan`, `tanggapan`, `id_petugas`) VALUES
(11, 14, '2026-04-16', 'Halo, dila.\r\n\r\nTerima kasih atas laporan yang telah Anda sampaikan terkait:\r\n\"jalan rusak\".\r\n\r\nLokasi kejadian yang Anda laporkan:\r\n\"Koordinat: -6.809714, 107.922165\".\r\n\r\nKami informasikan bahwa laporan Anda saat ini sedang dalam proses penanganan oleh petugas yang berwenang. Kami akan melakukan verifikasi serta tindak lanjut sesuai dengan prosedur yang berlaku.\r\n\r\nMohon menunggu informasi selanjutnya. Kami sangat menghargai partisipasi Anda dalam membantu meningkatkan kualitas pelayanan.\r\n\r\nHormat kami,\r\npetugas', 2),
(13, 17, '2026-04-16', 'Halo, dila 👋\r\n\r\n📌 Terima kasih atas laporan Anda terkait:\r\n\"selokan rusak\".\r\n\r\n📍 Lokasi:\r\n\"Koordinat: -6.809714, 107.922165\".\r\n\r\n🔄 Saat ini laporan Anda sedang dalam proses penanganan dan verifikasi lapangan.\r\n\r\n⏳ Mohon menunggu informasi lebih lanjut.\r\n\r\n📅 Waktu tanggapan: 16 April 2026 pukul 12.12\r\n\r\nHormat kami,\r\npetugas', 2),
(14, 18, '2026-04-16', 'Halo, dila 👋\r\n\r\n📌 Terima kasih atas laporan Anda terkait:\r\n\"pohon tumbang\".\r\n\r\n📍 Lokasi:\r\n\"Koordinat: -6.809713, 107.922144\".\r\n\r\n✅ Kami informasikan bahwa laporan Anda telah selesai ditindaklanjuti.\r\n\r\n🙏 Terima kasih atas partisipasi Anda.\r\n\r\n📅 Waktu penyelesaian: 16 April 2026 pukul 12.24\r\n\r\nHormat kami,\r\npetugas', 2),
(15, 19, '2026-04-18', 'Halo, masyarakat 👋\r\n\r\n📌 Terima kasih atas laporan Anda terkait:\r\n\"jalan rusak parah banget\".\r\n\r\n📍 Lokasi:\r\n\"Koordinat: -6.809714, 107.922165\".\r\n\r\n🔄 Saat ini laporan Anda sedang dalam proses penanganan dan verifikasi lapangan.\r\n\r\n⏳ Mohon menunggu informasi lebih lanjut.\r\n\r\n📅 Waktu tanggapan: 18 April 2026 pukul 12.30\r\n\r\nHormat kami,\r\npetugas', 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `foto` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(100) NOT NULL,
  `telp` varchar(15) NOT NULL,
  `role` enum('admin','petugas','masyarakat') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `foto`, `nama`, `username`, `password`, `telp`, `role`) VALUES
(1, '', 'admin', 'admin', 'admin', '08544352352', 'admin'),
(2, '', 'petugas', 'petugas', 'petugas', '08734345121', 'petugas'),
(3, '', 'masyarakat', 'masyarakat', 'masyarakat', '082346513641', 'masyarakat'),
(5, 'nr_1775442404.png', 'muhammad', 'nr', '12345', '08343424', 'masyarakat'),
(6, 'sep_1776044073.png', 'asep', 'sep', '12345', '08342423425', 'masyarakat'),
(7, 'dil_1776044882.jpg', 'dila', 'dil', '12345', '086475294', 'masyarakat'),
(8, 'asep_1776050431.png', 'asep', 'asep', '12345', '086141521', 'masyarakat'),
(9, 'ai_1776051066.jpg', 'ai', 'ai', '12345', '084346515', 'masyarakat'),
(10, '', 'nawal', 'nawal', '12345', '083715154515', 'masyarakat'),
(11, '', 'm.naufal.r', 'noval', '12345', '0823751531', 'masyarakat');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `laporan`
--
ALTER TABLE `laporan`
  ADD PRIMARY KEY (`id_laporan`),
  ADD UNIQUE KEY `dibuat_oleh` (`dibuat_oleh`);

--
-- Indexes for table `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD PRIMARY KEY (`id_pengaduan`),
  ADD KEY `idx_id_user` (`id_user`);

--
-- Indexes for table `tanggapan`
--
ALTER TABLE `tanggapan`
  ADD PRIMARY KEY (`id_tanggapan`),
  ADD UNIQUE KEY `id_pengaduan` (`id_pengaduan`,`id_petugas`),
  ADD KEY `id_petugas` (`id_petugas`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `laporan`
--
ALTER TABLE `laporan`
  MODIFY `id_laporan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengaduan`
--
ALTER TABLE `pengaduan`
  MODIFY `id_pengaduan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `tanggapan`
--
ALTER TABLE `tanggapan`
  MODIFY `id_tanggapan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `laporan`
--
ALTER TABLE `laporan`
  ADD CONSTRAINT `laporan_ibfk_1` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD CONSTRAINT `pengaduan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tanggapan`
--
ALTER TABLE `tanggapan`
  ADD CONSTRAINT `tanggapan_ibfk_1` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `tanggapan_ibfk_2` FOREIGN KEY (`id_pengaduan`) REFERENCES `pengaduan` (`id_pengaduan`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
