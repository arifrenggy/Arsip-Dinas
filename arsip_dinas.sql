-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2026 at 12:06 AM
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
-- Database: `arsip_dinas`
--

-- --------------------------------------------------------

--
-- Table structure for table `berkas`
--

CREATE TABLE `berkas` (
  `id` int(11) NOT NULL,
  `surat_dari` varchar(255) DEFAULT NULL,
  `nomor_surat` varchar(120) DEFAULT NULL,
  `nomor` varchar(100) NOT NULL,
  `kode_klasifikasi` varchar(30) DEFAULT NULL,
  `judul` varchar(255) NOT NULL,
  `tanggal_surat` date DEFAULT NULL,
  `hal` text DEFAULT NULL,
  `diterima_tanggal` date DEFAULT NULL,
  `nomor_agenda` varchar(120) DEFAULT NULL,
  `sifat` varchar(50) DEFAULT NULL,
  `diteruskan_kepada` varchar(150) DEFAULT NULL,
  `tanggal_terima` date DEFAULT NULL,
  `asal_tujuan` varchar(255) DEFAULT NULL,
  `balas_surat_id` int(11) DEFAULT NULL,
  `sifat_surat` enum('Biasa','Penting','Segera','Rahasia') NOT NULL DEFAULT 'Biasa',
  `status_surat` enum('Baru','Disposisi','Diproses','Selesai') NOT NULL DEFAULT 'Baru',
  `kategori` varchar(80) NOT NULL,
  `tahun` smallint(6) NOT NULL,
  `lokasi_fisik` varchar(150) DEFAULT NULL,
  `retensi_tahun` tinyint(4) NOT NULL DEFAULT 5,
  `status_arsip` enum('Aktif','Inaktif','Musnah') NOT NULL DEFAULT 'Aktif',
  `keterangan` text DEFAULT NULL,
  `nama_file` varchar(100) DEFAULT NULL,
  `nama_asli` varchar(255) DEFAULT NULL,
  `dibuat` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `berkas`
--

INSERT INTO `berkas` (`id`, `surat_dari`, `nomor_surat`, `nomor`, `kode_klasifikasi`, `judul`, `tanggal_surat`, `hal`, `diterima_tanggal`, `nomor_agenda`, `sifat`, `diteruskan_kepada`, `tanggal_terima`, `asal_tujuan`, `balas_surat_id`, `sifat_surat`, `status_surat`, `kategori`, `tahun`, `lokasi_fisik`, `retensi_tahun`, `status_arsip`, `keterangan`, `nama_file`, `nama_asli`, `dibuat`) VALUES
(13, 'UNDANGAN MONEV SD', 'B-400-8.007/DPKO/ST/2026', 'B-400-8.007/DPKO/ST/2026', NULL, 'UNDANGAN MONEV SD', '2026-05-28', 'SURAT PENTING', '2026-12-07', '002/SM/ 2027', 'Rahasia', 'Kabid Pembinaan GTK', NULL, NULL, NULL, 'Biasa', 'Baru', 'Rahasia', 2026, 'Kabid Pembinaan GTK', 5, 'Aktif', 'SURAT PENTING', 'ded86c0cc2c0f81b7a410000.png', 'Logo_Universitas_Kristen_Wira_Wacana_Sumba.png', '2026-12-07 04:24:26'),
(14, 'Bupati Sumba Timur', 'B-400-8.007/DPKO/ST/2025', 'B-400-8.007/DPKO/ST/2025', NULL, 'Bupati Sumba Timur', '2025-11-12', 'Undangan', '2026-12-07', '003/SM/ 2027', 'Segera', 'Kabid Pembinaan SMP', NULL, NULL, NULL, 'Biasa', 'Baru', 'Segera', 2025, 'Kabid Pembinaan SMP', 5, 'Aktif', 'Undangan', '5fa41a5e99ff6506506dbc5d.png', '1.png', '2026-12-07 04:25:49'),
(15, 'Bupati Sumba Timur', 'B-400-8.007/DPKO/ST/2025', 'B-400-8.007/DPKO/ST/2025', NULL, 'Bupati Sumba Timur', '0004-02-14', 'Undangan', '2025-12-07', '003/SM/ 2027', 'Segera', 'Sekretaris', NULL, NULL, NULL, 'Biasa', 'Baru', 'Segera', 4, 'Sekretaris', 5, 'Aktif', 'Undangan', 'ac29d0f578c781ad88e19555.png', '2.png', '2026-12-07 04:44:31'),
(16, 'Rektor Unkriswina Sumba', '421.121.DIKDIS', '421.121.DIKDIS', NULL, 'Rektor Unkriswina Sumba', '2026-02-11', 'Undangan', '2026-10-07', '002/SM/ 2026', 'Segera', 'Kabid Pembinaan SD', NULL, NULL, NULL, 'Biasa', 'Baru', 'Segera', 2026, 'Kabid Pembinaan SD', 5, 'Aktif', 'Undangan', 'e94bbe9e77ea733a0a724db9.png', '3.png', '2026-12-07 04:46:21'),
(17, 'Rektor Unkriswina Sumba', '421.121.DIKDIS', '421.121.DIKDIS', NULL, 'Rektor Unkriswina Sumba', '2026-12-02', 'Undangan', '2026-11-07', '002/SM/ 2026', 'Segera', 'Kabid Pembinaan PAUD dan PNF', NULL, NULL, NULL, 'Biasa', 'Baru', 'Segera', 2026, 'Kabid Pembinaan PAUD dan PNF', 5, 'Aktif', 'Undangan', '77e52d8604f47af3fb31b228.png', '6.png', '2026-12-07 04:47:51'),
(18, 'Kepala Sekolah SMA N 1 Waingapu', '421.121.SEK', '421.121.SEK', NULL, 'Kepala Sekolah SMA N 1 Waingapu', '2026-11-07', 'Rapat Bimtek', '2026-12-06', '005/SM/2026', 'Sangat Segera', 'Kabid Pembinaan GTK', NULL, NULL, NULL, 'Biasa', 'Baru', 'Sangat Segera', 2026, 'Kabid Pembinaan GTK', 5, 'Aktif', 'Rapat Bimtek', NULL, NULL, '2026-12-07 12:37:30'),
(19, 'Febriyanti Day mbati S.Kom', '421.121.DIKDIS', '421.121.DIKDIS', NULL, 'Febriyanti Day mbati S.Kom', '2026-12-01', 'Undangan Wisuda', '2026-12-07', '006/SM/ 2027', 'Segera', 'Kabid Pembinaan GTK', NULL, NULL, NULL, 'Biasa', 'Baru', 'Segera', 2026, 'Kabid Pembinaan GTK', 5, 'Aktif', 'Undangan Wisuda', NULL, NULL, '2026-12-07 13:40:37');

-- --------------------------------------------------------

--
-- Table structure for table `disposisi`
--

CREATE TABLE `disposisi` (
  `id` int(11) NOT NULL,
  `berkas_id` int(11) NOT NULL,
  `dari_user_id` int(11) NOT NULL,
  `tujuan_bidang` varchar(100) NOT NULL,
  `instruksi` text NOT NULL,
  `batas_waktu` date DEFAULT NULL,
  `status_tindak_lanjut` enum('Menunggu','Diproses','Selesai') NOT NULL DEFAULT 'Menunggu',
  `catatan_hasil` text DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `selesai_pada` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `nama_user` varchar(100) NOT NULL,
  `role_user` varchar(30) NOT NULL,
  `aksi` varchar(60) NOT NULL,
  `keterangan` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id`, `user_id`, `nama_user`, `role_user`, `aksi`, `keterangan`, `ip_address`, `dibuat_pada`) VALUES
(1, 1, 'Administrator', 'admin_umum', 'HAPUS_SURAT', 'Menghapus arsip nomor 86483 (undangan nikah)', '::1', '2026-11-27 15:36:58'),
(2, 1, 'Administrator', 'admin_umum', 'HAPUS_SURAT', 'Menghapus arsip nomor 72936015 (undangan rapat)', '::1', '2026-11-27 15:37:03'),
(3, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-11-27 15:37:32'),
(4, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-11-27 15:41:18'),
(5, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-11-29 15:56:54'),
(6, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-11-29 15:59:48'),
(7, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-11-29 16:13:25'),
(8, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-11-29 16:14:03'),
(9, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-11-29 17:10:53'),
(10, 1, 'Administrator', 'admin_umum', 'KIRIM_DISPOSISI', 'Meneruskan disposisi surat 2 ke Bidang Pembinaan GTK (Guru & Tenaga Kependidikan)', '::1', '2026-11-29 17:18:45'),
(11, 1, 'Administrator', 'admin_umum', 'SELESAI_DISPOSISI', 'Menyelesaikan tindak lanjut surat 2', '::1', '2026-11-29 17:19:11'),
(12, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-11-29 17:23:32'),
(13, 1, 'Administrator', 'admin_umum', 'GANTI_PASSWORD', 'Memperbarui password akun sendiri', '::1', '2026-11-29 17:24:29'),
(14, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-11-29 17:24:42'),
(15, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-11-29 17:24:51'),
(16, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-12-02 09:35:56'),
(17, 1, 'Administrator', 'staf', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-12-02 10:46:27'),
(18, 1, 'Administrator', 'admin_umum', 'HAPUS_SURAT', 'Menghapus arsip nomor 1 (Surat Rencana Kerja Pegawai)', '::1', '2026-12-02 10:56:55'),
(19, 1, 'Administrator', 'admin_umum', 'REGISTRASI_SURAT', 'Mencatat SK / Keputusan baru nomor 2828282828 (Undangan Rapat)', '::1', '2026-12-02 11:00:35'),
(20, 1, 'Administrator', 'admin_umum', 'UBAH_SURAT', 'Mengubah data surat 2828282828 (Undangan Rapat)', '::1', '2026-12-02 11:02:10'),
(21, 1, 'Administrator', 'admin_umum', 'UBAH_SURAT', 'Mengubah data surat 141414141414 / 002 / Disdik-ST / XII / 2026 (Undangan Rapat)', '::1', '2026-12-02 11:02:33'),
(22, 1, 'Administrator', 'admin_umum', 'HAPUS_SURAT', 'Menghapus arsip nomor 2 (Assesment)', '::1', '2026-12-02 11:02:53'),
(23, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-12-02 11:03:57'),
(24, 1, 'Administrator', 'admin_umum', 'REGISTRASI_SURAT', 'Mencatat Surat Keluar baru nomor 420 / 002 / Disdik-ST / XII / 2026 (Undangan Pernikahannnnnnnnnnnnnnnnn)', '::1', '2026-12-02 12:13:48'),
(25, 1, 'Administrator', 'admin_umum', 'UNDUH_FILE', 'Mengunduh lampiran surat 420 / 002 / Disdik-ST / XII / 2026 (Undangan Pernikahannnnnnnnnnnnnnnnn)', '::1', '2026-12-02 12:14:02'),
(26, 1, 'Administrator', 'admin_umum', 'UNDUH_FILE', 'Mengunduh lampiran surat 420 / 002 / Disdik-ST / XII / 2026 (Undangan Pernikahannnnnnnnnnnnnnnnn)', '::1', '2026-12-02 12:15:27'),
(27, 1, 'Administrator', 'admin_umum', 'UBAH_SURAT', 'Mengubah data surat 141414141414 / 002 / Disdik-ST / XII / 2026 (Undangan Rapat)', '::1', '2026-12-02 12:22:21'),
(28, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-12-02 12:27:29'),
(29, 1, 'Administrator', 'admin_umum', 'UNDUH_FILE', 'Mengunduh lampiran surat 420 / 002 / Disdik-ST / XII / 2026 (Undangan Pernikahannnnnnnnnnnnnnnnn)', '::1', '2026-12-02 12:27:49'),
(30, 1, 'Administrator', 'admin_umum', 'UNDUH_FILE', 'Mengunduh lampiran surat 420 / 002 / Disdik-ST / XII / 2026 (Undangan Pernikahannnnnnnnnnnnnnnnn)', '::1', '2026-12-02 12:27:54'),
(31, 1, 'Administrator', 'admin_umum', 'UNDUH_FILE', 'Mengunduh lampiran surat 420 / 002 / Disdik-ST / XII / 2026 (Undangan Pernikahannnnnnnnnnnnnnnnn)', '::1', '2026-12-02 12:28:11'),
(32, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-12-02 12:38:01'),
(33, 1, 'Administrator', 'admin_umum', 'UNDUH_FILE', 'Mengunduh lampiran surat 420 / 002 / Disdik-ST / XII / 2026 (Undangan Pernikahannnnnnnnnnnnnnnnn)', '::1', '2026-12-02 12:40:43'),
(34, 1, 'Administrator', 'admin_umum', 'KIRIM_DISPOSISI', 'Meneruskan disposisi surat 420 / 002 / Disdik-ST / XII / 2026 ke Bidang Pembinaan GTK (Guru & Tenaga Kependidikan)', '::1', '2026-12-02 12:42:28'),
(35, 1, 'Administrator', 'admin_umum', 'KIRIM_DISPOSISI', 'Meneruskan disposisi surat 141414141414 / 002 / Disdik-ST / XII / 2026 ke Bidang Pembinaan GTK (Guru & Tenaga Kependidikan)', '::1', '2026-12-02 12:44:19'),
(36, 1, 'Administrator', 'admin_umum', 'SELESAI_DISPOSISI', 'Menyelesaikan tindak lanjut surat 141414141414 / 002 / Disdik-ST / XII / 2026', '::1', '2026-12-02 12:45:43'),
(37, 1, 'Administrator', 'admin_umum', 'SELESAI_DISPOSISI', 'Menyelesaikan tindak lanjut surat 420 / 002 / Disdik-ST / XII / 2026', '::1', '2026-12-02 12:47:01'),
(38, 1, 'Administrator', 'staf', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-12-02 19:16:43'),
(39, 1, 'Administrator', 'admin_umum', 'LOGOUT', 'Keluar dari sistem persuratan', '::1', '2026-12-02 19:32:15');

-- --------------------------------------------------------

--
-- Table structure for table `master_instansi`
--

CREATE TABLE `master_instansi` (
  `id` int(11) NOT NULL,
  `nama_instansi` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `master_instansi`
--

INSERT INTO `master_instansi` (`id`, `nama_instansi`) VALUES
(7, 'BGP Provinsi NTT'),
(3, 'BKAD Kab. Sumba Timur'),
(2, 'BKPSDM Kab. Sumba Timur'),
(6, 'BPMP Provinsi NTT'),
(23, 'Dari keluarga yang berbahagiaaaaaaaaaaa'),
(5, 'Dinas Pendidikan dan Kebudayaan Prov. NTT'),
(4, 'Inspektorat Daerah Kab. Sumba Timur'),
(10, 'SD Inpres Kamalaputi'),
(11, 'SD Inpres Kambajawa'),
(8, 'SDN 1 Waingapu'),
(9, 'SDN 2 Waingapu'),
(12, 'SDN Matawai'),
(1, 'Sekretariat Daerah Kab. Sumba Timur'),
(17, 'SMPN 1 Kanatang'),
(16, 'SMPN 1 Lewa'),
(18, 'SMPN 1 Pandawai'),
(13, 'SMPN 1 Waingapu'),
(14, 'SMPN 2 Waingapu'),
(15, 'SMPN 3 Waingapu'),
(19, 'TK Negeri Pembina Waingapu');

-- --------------------------------------------------------

--
-- Table structure for table `surat`
--

CREATE TABLE `surat` (
  `id` int(11) NOT NULL,
  `jenis` enum('Surat Masuk','Surat Keluar') NOT NULL,
  `no_agenda` varchar(50) NOT NULL,
  `no_surat` varchar(100) NOT NULL,
  `tgl_surat` date NOT NULL,
  `tgl_catat` date NOT NULL,
  `pengirim_tujuan` varchar(150) NOT NULL,
  `perihal` varchar(255) NOT NULL,
  `sifat` varchar(50) DEFAULT 'Biasa',
  `disposisi_ket` text DEFAULT NULL,
  `lokasi_fisik` varchar(150) DEFAULT NULL,
  `nama_file` varchar(255) DEFAULT NULL,
  `nama_asli` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `surat`
--

INSERT INTO `surat` (`id`, `jenis`, `no_agenda`, `no_surat`, `tgl_surat`, `tgl_catat`, `pengirim_tujuan`, `perihal`, `sifat`, `disposisi_ket`, `lokasi_fisik`, `nama_file`, `nama_asli`, `created_at`) VALUES
(2, 'Surat Keluar', '01.1/123/14', '421.2/181/DISDIK/ 123', '2026-12-04', '2026-12-04', 'Bupati Sumba Timur/SMA N 1 Waingapu', 'Undangan Rapat Koordinasi Pendidikan', 'Penting', 'Disposisi Kepala Dinas', 'Ordner Surat Masuk Lemari 1 Rak 6', 'surat_8869032c8e768d62d0d5.png', '3.png', '2026-12-04 09:16:02'),
(3, 'Surat Masuk', '001/SM/2026', '422.2/181/DISDIK/ 123', '2026-12-07', '2026-12-07', 'Kepala Dinas Pendidikan/ Kepala Rektor Unkriswina SUMBA', 'Undangan Penarikan Mahasiswa Magang', 'Biasa', '', 'Lemari B', 'surat_bb2d30a2cc2836c62d1b.png', '4.png', '2026-12-07 02:11:26'),
(4, 'Surat Masuk', '001/SM/2026', '412.2/181/DISDIK/ 123', '2026-11-07', '2026-12-07', 'Kepala Dinas Pendidikan/ Kepala Rektor Unkriswina SUMBA', 'Undangan Penarikan Mahasiswa Magang', 'Biasa', '', 'Lemari B', NULL, NULL, '2026-12-07 13:25:55'),
(5, 'Surat Masuk', '001', '412.2/181/DISDIK/ 123', '2026-11-27', '2026-12-07', 'Febriyanti Day Mbati S.Kom', 'Undangan Wisuda', 'Biasa', '', 'Lemari 1', NULL, NULL, '2026-12-07 13:33:09');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `role` enum('admin_umum','pimpinan','kabid','staf') NOT NULL DEFAULT 'admin_umum',
  `bidang` varchar(100) DEFAULT 'Sekretariat / Umum'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `nama`, `role`, `bidang`) VALUES
(1, 'admin', '$2y$10$djPZCVIhl/9lkgpEUYZL...t.Nlz9wVVIg.Kg2r4QWE7PYJS5MGLq', 'Administrator', 'admin_umum', 'Sekretariat / Umum');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `berkas`
--
ALTER TABLE `berkas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kategori` (`kategori`),
  ADD KEY `tahun` (`tahun`);
ALTER TABLE `berkas` ADD FULLTEXT KEY `ft_cari` (`nomor`,`judul`,`keterangan`,`lokasi_fisik`);

--
-- Indexes for table `disposisi`
--
ALTER TABLE `disposisi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_disposisi_berkas` (`berkas_id`),
  ADD KEY `fk_disposisi_user` (`dari_user_id`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_waktu` (`dibuat_pada`);

--
-- Indexes for table `master_instansi`
--
ALTER TABLE `master_instansi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_instansi` (`nama_instansi`);

--
-- Indexes for table `surat`
--
ALTER TABLE `surat`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `berkas`
--
ALTER TABLE `berkas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `disposisi`
--
ALTER TABLE `disposisi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `master_instansi`
--
ALTER TABLE `master_instansi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `surat`
--
ALTER TABLE `surat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `disposisi`
--
ALTER TABLE `disposisi`
  ADD CONSTRAINT `fk_disposisi_berkas` FOREIGN KEY (`berkas_id`) REFERENCES `berkas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_disposisi_user` FOREIGN KEY (`dari_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
