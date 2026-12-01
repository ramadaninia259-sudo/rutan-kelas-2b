-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 07:38 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `rutan_kelas_2b`
--

-- --------------------------------------------------------

--
-- Table structure for table `masa_penahanan`
--

CREATE TABLE `masa_penahanan` (
  `id_masa` int(11) NOT NULL,
  `id_tahanan` int(11) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_akhir` date NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `masa_penahanan`
--

INSERT INTO `masa_penahanan` (`id_masa`, `id_tahanan`, `tanggal_mulai`, `tanggal_akhir`, `keterangan`, `created_at`) VALUES
(1, 3, '2026-11-18', '2027-01-06', '', '2026-11-29 15:06:36'),
(2, 4, '2026-10-09', '2026-10-25', 'tahanan sementara', '2026-11-30 07:31:53'),
(3, 5, '2026-11-14', '2026-11-16', 'sebentar lagi bebas', '2026-11-30 07:38:17'),
(4, 4, '2026-11-14', '2026-11-30', 'sebentar lagi bebas', '2026-11-30 07:39:28'),
(5, 4, '2026-11-14', '2026-12-01', 'sebentar lagi bebas', '2026-11-30 10:11:58'),
(6, 5, '2026-11-30', '2026-12-05', 'tahanan sementara', '2026-11-30 11:20:34'),
(7, 3, '2026-11-30', '2026-12-03', 'tahanan sementara', '2026-11-30 11:21:12'),
(8, 6, '2026-11-30', '2026-11-30', 'keluar hari ini', '2026-11-30 11:26:20'),
(9, 7, '2026-11-30', '2026-12-10', 'tahanan sementara', '2026-11-30 11:39:47'),
(10, 6, '2026-12-01', '2026-12-02', 'akan keluar', '2026-11-30 11:50:44'),
(11, 8, '2026-11-30', '2026-12-04', 'tahanan sementara', '2026-11-30 12:01:47'),
(12, 9, '2026-11-30', '2026-12-12', 'tahanan sementara', '2026-11-30 12:05:24');

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` int(11) NOT NULL,
  `id_tahanan` int(11) NOT NULL,
  `pesan` text NOT NULL,
  `tanggal_notifikasi` datetime DEFAULT current_timestamp(),
  `status` enum('belum_dibaca','dibaca') DEFAULT 'belum_dibaca'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id_notifikasi`, `id_tahanan`, `pesan`, `tanggal_notifikasi`, `status`) VALUES
(1, 4, 'PRIORITAS TINGGI|Masa penahanan akan berakhir dalam 1 hari.|Tanggal akhir: 01-12-2026', '2026-11-30 22:13:58', 'dibaca'),
(2, 6, 'PRIORITAS TINGGI|Masa penahanan akan berakhir dalam 2 hari.|Tanggal akhir: 02-12-2026', '2026-11-30 22:13:58', 'dibaca'),
(3, 3, 'PRIORITAS TINGGI|Masa penahanan akan berakhir dalam 2 hari.|Tanggal akhir: 03-12-2026', '2026-12-01 07:40:14', 'belum_dibaca'),
(4, 4, 'KELUAR HARI INI|Masa penahanan berakhir hari ini. Segera lakukan pemeriksaan.|Tanggal akhir: 01-12-2026', '2026-12-01 07:40:14', 'dibaca'),
(5, 6, 'PRIORITAS TINGGI|Masa penahanan akan berakhir dalam 1 hari.|Tanggal akhir: 02-12-2026', '2026-12-01 07:40:14', 'belum_dibaca'),
(6, 4, 'KELUAR HARI INI|Masa penahanan berakhir hari ini.|Tanggal akhir: 01-12-2026', '2026-12-01 08:05:09', 'belum_dibaca');

-- --------------------------------------------------------

--
-- Table structure for table `tahanan`
--

CREATE TABLE `tahanan` (
  `id_tahanan` int(11) NOT NULL,
  `kode_tahanan` varchar(30) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `nomor_registrasi` varchar(50) DEFAULT NULL,
  `tanggal_masuk` date NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `tempat_lahir` varchar(100) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `nik` varchar(30) DEFAULT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') DEFAULT NULL,
  `kebangsaan` varchar(100) DEFAULT NULL,
  `perkara` text DEFAULT NULL,
  `pidana` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tahanan`
--

INSERT INTO `tahanan` (`id_tahanan`, `kode_tahanan`, `nama`, `nomor_registrasi`, `tanggal_masuk`, `keterangan`, `created_at`, `tempat_lahir`, `tanggal_lahir`, `alamat`, `nik`, `jenis_kelamin`, `kebangsaan`, `perkara`, `pidana`) VALUES
(3, '005', 'iyeng', '87071', '2026-11-18', 'tahanan sementara', '2026-11-29 14:44:41', 'surabaya', '1999-06-02', 'jl.surga', '123456789', 'Laki-laki', 'tkw', 'maling ayam', ''),
(4, '006', 'atun', '090909', '2026-10-09', 'tahanan sementara', '2026-11-30 07:17:31', 'medan', '2005-02-18', 'jl.neraka', '1234567', 'Perempuan', 'tkw', 'berantam di umum', ''),
(5, '0002', 'utomo', '020202', '2026-11-14', 'tahanan sementara', '2026-11-30 07:36:23', 'tanjung pinang', '2003-04-16', 'jl.bunga', '1234', 'Laki-laki', 'tkw', 'tilang motor', ''),
(6, '003', 'ester', '030303', '2026-11-30', 'tahanan sementara', '2026-11-30 11:23:54', 'riau', '2005-06-19', 'jl.kembang', '123456789', 'Perempuan', 'tkw', 'pencurian kayu', ''),
(7, '004', 'nova', '040404', '2026-11-30', 'tahanan sementara', '2026-11-30 11:39:47', 'mandoge', '2005-04-02', 'jl.sawit', '12345678', 'Perempuan', 'tkw', 'pengelapan dana', ''),
(8, '007', 'sugino', '0707', '2026-11-30', 'tahanan sementara', '2026-11-30 12:01:47', 'bandung', '1985-08-17', 'jl.bangkai', '12345678', 'Laki-laki', 'tkw', 'pengelapan dana', ''),
(9, '008', 'agus', '0808', '2026-11-30', 'tahanan sementara', '2026-11-30 12:05:24', 'siantar', '1996-06-14', 'jl.teratai', '12345678', 'Laki-laki', 'tkw', 'penipuan ditelepon', '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','petugas') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'Administrator', 'admin', '$2y$10$pF/UBqzkDHcYiOG.a7DZQ.qiUzMFEPKmF9gDOGTAuxRYjnKkNle9C', 'admin', '2026-11-29 13:57:56'),
(3, 'yosuah.', 'petugas', '$2y$10$ac9Kb7dyZA0LCWVgiR4xDOsNuKJiS4Q2TlF/x0rujswua0AzOE8hS', 'petugas', '2026-12-01 00:13:40');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `masa_penahanan`
--
ALTER TABLE `masa_penahanan`
  ADD PRIMARY KEY (`id_masa`),
  ADD KEY `id_tahanan` (`id_tahanan`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `id_tahanan` (`id_tahanan`);

--
-- Indexes for table `tahanan`
--
ALTER TABLE `tahanan`
  ADD PRIMARY KEY (`id_tahanan`),
  ADD UNIQUE KEY `kode_tahanan` (`kode_tahanan`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `masa_penahanan`
--
ALTER TABLE `masa_penahanan`
  MODIFY `id_masa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tahanan`
--
ALTER TABLE `tahanan`
  MODIFY `id_tahanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `masa_penahanan`
--
ALTER TABLE `masa_penahanan`
  ADD CONSTRAINT `masa_penahanan_ibfk_1` FOREIGN KEY (`id_tahanan`) REFERENCES `tahanan` (`id_tahanan`) ON DELETE CASCADE;

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`id_tahanan`) REFERENCES `tahanan` (`id_tahanan`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
