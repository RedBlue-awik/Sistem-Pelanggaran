-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 19 Okt 2025 pada 01.35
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
-- Database: `sisplang_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `jenis_pelanggaran`
--

CREATE TABLE `jenis_pelanggaran` (
  `id` int(11) NOT NULL,
  `nama_pelanggaran` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `point` int(11) NOT NULL,
  `sanksi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `jenis_pelanggaran`
--

INSERT INTO `jenis_pelanggaran` (`id`, `nama_pelanggaran`, `deskripsi`, `point`, `sanksi`) VALUES
(1, 'Telat', 'telat masuk', 5, 'bersih bersih lapangan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kelas`
--

CREATE TABLE `kelas` (
  `id` int(11) NOT NULL,
  `nama_kelas` varchar(20) NOT NULL,
  `tingkat` enum('X','XI','XII') NOT NULL,
  `jurusan` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kelas`
--

INSERT INTO `kelas` (`id`, `nama_kelas`, `tingkat`, `jurusan`) VALUES
(1, 'XI RPL', 'XI', 'RPL'),
(2, 'X RPL', 'X', 'RPL');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pelanggaran`
--

CREATE TABLE `pelanggaran` (
  `id` int(11) NOT NULL,
  `siswa_id` int(11) NOT NULL,
  `jenis_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `tgl` datetime NOT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pelanggaran`
--

INSERT INTO `pelanggaran` (`id`, `siswa_id`, `jenis_id`, `user_id`, `tgl`, `keterangan`) VALUES
(1, 5, 1, 1, '2025-10-12 15:44:31', 'telat masuk 10 menit\r\n');

-- --------------------------------------------------------

--
-- Struktur dari tabel `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `settings`
--

INSERT INTO `settings` (`id`, `name`, `value`, `created_at`, `updated_at`) VALUES
(1, 'school_name', 'SMK MAMBA\'UL IHSAN', '2025-10-15 15:05:35', '2025-10-15 15:05:35'),
(2, 'school_address', 'BANYURIP', '2025-10-15 15:05:35', '2025-10-15 15:05:35'),
(3, 'school_phone', '(021) 1234567', '2025-10-15 15:05:35', '2025-10-15 15:05:35'),
(4, 'school_email', 'info@sman1contoh.sch.id', '2025-10-15 15:05:35', '2025-10-15 15:05:35'),
(5, 'school_website', 'www.sman1contoh.sch.id', '2025-10-15 15:05:35', '2025-10-15 15:05:35'),
(6, 'tahun_ajaran', NULL, '2025-10-15 15:05:35', '2025-10-15 15:05:35'),
(7, 'semester', NULL, '2025-10-15 15:05:35', '2025-10-15 15:05:35'),
(8, 'point_maksimal', NULL, '2025-10-15 15:05:35', '2025-10-15 15:05:35'),
(9, 'reset_point', NULL, '2025-10-15 15:05:35', '2025-10-15 15:05:35'),
(10, 'notifikasi_email', '0', '2025-10-15 15:05:35', '2025-10-15 15:05:35'),
(11, 'notifikasi_whatsapp', '0', '2025-10-15 15:05:35', '2025-10-15 15:05:35');

-- --------------------------------------------------------

--
-- Struktur dari tabel `siswa`
--

CREATE TABLE `siswa` (
  `id` int(11) NOT NULL,
  `nis` varchar(20) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `jenis_kelamin` enum('L','P') NOT NULL,
  `kelas_id` int(11) NOT NULL,
  `status` enum('aktif','lulus','pindah') DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `siswa`
--

INSERT INTO `siswa` (`id`, `nis`, `nama_lengkap`, `jenis_kelamin`, `kelas_id`, `status`) VALUES
(5, '123456789', 'awik', 'L', 1, 'aktif');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('admin','guru','siswa') NOT NULL DEFAULT 'siswa',
  `siswa_id` int(11) DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `role`, `siswa_id`, `status`, `created_at`) VALUES
(1, 'admin', '$2b$10$k4rc1tB.piNmVv6TgxrQ2.ad3iJQnvlPveY.v0vGqGpQDOMn5CZ32', 'Administrator Sistem', 'admin', NULL, 'aktif', '2025-10-10 22:35:49'),
(6, 'awik', '$2y$10$62xD47NzRa3EB6KkYlRh2ey98ggamG0zV8DfYzhOrMJS4lTuoGUGO', 'awik', 'siswa', 5, 'aktif', '2025-10-11 07:27:25'),
(8, 'guru', '$2y$10$JGlRmRcIItXgTNxF5wWz7eJHgzc6tM7kO1OcWPbj9DkzweVSmI9wC', 'guru', 'guru', NULL, 'aktif', '2025-10-16 06:36:07');

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `view_total_point`
-- (Lihat di bawah untuk tampilan aktual)
--
CREATE TABLE `view_total_point` (
`siswa_id` int(11)
,`nis` varchar(20)
,`nama_lengkap` varchar(100)
,`nama_kelas` varchar(20)
,`total_point` decimal(33,0)
,`level_risiko` varchar(13)
);

-- --------------------------------------------------------

--
-- Struktur untuk view `view_total_point`
--
DROP TABLE IF EXISTS `view_total_point`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_total_point`  AS SELECT `s`.`id` AS `siswa_id`, `s`.`nis` AS `nis`, `s`.`nama_lengkap` AS `nama_lengkap`, `k`.`nama_kelas` AS `nama_kelas`, 100 - coalesce(sum(`j`.`point`),0) AS `total_point`, CASE WHEN 100 - coalesce(sum(`j`.`point`),0) >= 90 THEN 'Sangat Baik' WHEN 100 - coalesce(sum(`j`.`point`),0) >= 70 THEN 'Baik' WHEN 100 - coalesce(sum(`j`.`point`),0) >= 50 THEN 'Cukup' WHEN 100 - coalesce(sum(`j`.`point`),0) >= 30 THEN 'Kurang' ELSE 'Sangat Kurang' END AS `level_risiko` FROM (((`siswa` `s` left join `pelanggaran` `p` on(`p`.`siswa_id` = `s`.`id`)) left join `jenis_pelanggaran` `j` on(`p`.`jenis_id` = `j`.`id`)) left join `kelas` `k` on(`s`.`kelas_id` = `k`.`id`)) GROUP BY `s`.`id`, `s`.`nis`, `s`.`nama_lengkap`, `k`.`nama_kelas` ;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `jenis_pelanggaran`
--
ALTER TABLE `jenis_pelanggaran`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pelanggaran`
--
ALTER TABLE `pelanggaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pelanggaran_ibfk_1` (`siswa_id`),
  ADD KEY `pelanggaran_ibfk_2` (`jenis_id`),
  ADD KEY `pelanggaran_ibfk_3` (`user_id`);

--
-- Indeks untuk tabel `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeks untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nis` (`nis`),
  ADD KEY `siswa_ibfk_1` (`kelas_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `fk_user_siswa` (`siswa_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `jenis_pelanggaran`
--
ALTER TABLE `jenis_pelanggaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `pelanggaran`
--
ALTER TABLE `pelanggaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `pelanggaran`
--
ALTER TABLE `pelanggaran`
  ADD CONSTRAINT `pelanggaran_ibfk_1` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pelanggaran_ibfk_2` FOREIGN KEY (`jenis_id`) REFERENCES `jenis_pelanggaran` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pelanggaran_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD CONSTRAINT `siswa_ibfk_1` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_user_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
