-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 15 Bulan Mei 2026 pada 04.12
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
-- Database: `perpustakaan`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `buku`
--

CREATE TABLE `buku` (
  `id` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `penulis` varchar(255) NOT NULL,
  `file_pdf` varchar(255) NOT NULL,
  `jumlah_baca` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `kategori` varchar(100) DEFAULT '',
  `cover` varchar(255) DEFAULT '',
  `stok` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `buku`
--

INSERT INTO `buku` (`id`, `judul`, `penulis`, `file_pdf`, `jumlah_baca`, `created_at`, `kategori`, `cover`, `stok`) VALUES
(16, 'Bahasa Indonesia', 'Heny Marwati dan K. Waskitaningtyas', 'pdf_69eb8206d9cc64.12957260.pdf', 1, '2026-04-24 21:45:26', 'Pelajaran', 'cover_69eb8206d9f273.73661929.jpg', 20),
(17, 'Matematika Kelas XI', 'Dicky Susanto, dkk', 'pdf_69eb82e969ff51.60087645.pdf', 0, '2026-04-24 21:49:13', 'Pelajaran', 'cover_69eb82e96a4c05.82224323.jpg', 20),
(18, 'Pengembangan Gim Kelas XII', 'Rini Melati, Muhammad Ardhan Fadlurrahman', 'pdf_69f062aa1ed0a.pdf', 2, '2026-04-24 21:53:40', 'Pelajaran', 'cover_69eb83f442f335.40260635.jpg', 20),
(20, 'Apa Itu', 'Laksmi Manohara', 'pdf_69f051a079f51.pdf', 12, '2026-04-24 22:01:05', 'Fiksi', 'cover_69f062e0b53b53.55071714.jpg', 69);

-- --------------------------------------------------------

--
-- Struktur dari tabel `kunjungan`
--

CREATE TABLE `kunjungan` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `jurusan` varchar(100) DEFAULT 'Umum',
  `kelas` varchar(20) NOT NULL DEFAULT '',
  `role` varchar(20) DEFAULT NULL,
  `tgl_kunjung` date NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kunjungan`
--

INSERT INTO `kunjungan` (`id`, `user_id`, `username`, `jurusan`, `kelas`, `role`, `tgl_kunjung`, `created_at`) VALUES
(10, 1, 'admin', 'Admin', '', 'admin', '2026-04-26', '2026-04-26 18:38:03'),
(11, 1, 'admin', 'Admin', '', 'admin', '2026-04-27', '2026-04-27 08:25:59'),
(12, 49, 'dayat', 'TKJ', 'XI', 'siswa', '2026-04-27', '2026-04-27 08:34:07'),
(13, 1, 'admin', 'Admin', '', 'admin', '2026-04-28', '2026-04-28 06:40:15'),
(14, 49, 'dayat', 'TKJ', 'XI', 'siswa', '2026-04-28', '2026-04-28 09:18:05'),
(15, 44, 'Korawati', 'Guru Mata Pelajaran', '', 'guru', '2026-04-28', '2026-04-28 09:18:22'),
(16, 1, 'admin', 'Admin', '', 'admin', '2026-04-29', '2026-04-29 10:46:20'),
(17, 49, 'dayat', 'TKJ', 'XI', 'siswa', '2026-04-29', '2026-04-29 10:47:04'),
(18, 1, 'admin', 'Admin', '', 'admin', '2026-05-01', '2026-05-01 12:24:11'),
(19, 1, 'admin', 'Admin', '', 'admin', '2026-05-04', '2026-05-04 13:10:40'),
(20, 49, 'dayat', 'TKJ', 'XI', 'siswa', '2026-05-04', '2026-05-04 13:20:24'),
(21, 1, 'admin', 'Admin', '', 'admin', '2026-05-15', '2026-05-15 08:45:35'),
(22, 49, 'dayat', 'TKJ', 'XI', 'siswa', '2026-05-15', '2026-05-15 08:46:43'),
(23, 44, 'Korawati', 'Guru Mata Pelajaran', '', 'guru', '2026-05-15', '2026-05-15 09:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `log_stok`
--

CREATE TABLE `log_stok` (
  `id` int(11) NOT NULL,
  `buku_id` int(11) NOT NULL,
  `judul_buku` varchar(255) DEFAULT NULL,
  `perubahan` int(11) NOT NULL COMMENT '+N tambah, -N kurang',
  `keterangan` varchar(100) DEFAULT NULL,
  `oleh` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `log_stok`
--

INSERT INTO `log_stok` (`id`, `buku_id`, `judul_buku`, `perubahan`, `keterangan`, `oleh`, `created_at`) VALUES
(24, 54, 'Akuntansi Dasar untuk SMK', 1, 'Penambahan stok +1', 'admin', '2026-04-28 07:07:24'),
(25, 20, 'Apa Itu', 10, 'Stok diset ke 20 oleh admin', 'admin', '2026-04-28 07:07:54'),
(26, 18, 'Pengembangan Gim Kelas XII', 10, 'Penambahan stok +10', 'admin', '2026-04-28 07:08:40'),
(27, 17, 'Matematika Kelas XI', 11, 'Stok diset ke 20 oleh admin', 'admin', '2026-04-28 09:19:00'),
(28, 16, 'Bahasa Indonesia', 11, 'Stok diset ke 20 oleh admin', 'admin', '2026-04-28 09:19:09'),
(29, 20, 'Apa Itu', -1, 'Dipinjam oleh Korawati (guru)', 'Korawati', '2026-04-28 09:34:58'),
(30, 20, 'Apa Itu', 1, 'Dikembalikan (dikembalikan)', 'Korawati', '2026-04-28 09:35:04'),
(31, 20, 'Apa Itu', -1, 'Dipinjam oleh Korawati (guru)', 'Korawati', '2026-04-28 09:40:04'),
(32, 20, 'Apa Itu', 1, 'Dikembalikan (dikembalikan)', 'Korawati', '2026-04-28 09:40:08'),
(33, 20, 'Apa Itu', 30, 'Penambahan stok +30', 'admin', '2026-04-28 13:13:23'),
(34, 20, 'Apa Itu', 10, 'Penambahan stok +10', 'admin', '2026-04-28 14:32:47'),
(35, 20, 'Apa Itu', 10, 'Penambahan stok +10', 'admin', '2026-05-04 13:11:39'),
(36, 20, 'Apa Itu', -1, 'Dipinjam oleh dayat (siswa)', 'dayat', '2026-05-04 13:21:39'),
(37, 20, 'Apa Itu', -1, 'Dipinjam oleh dayat (siswa)', 'dayat', '2026-05-15 09:11:54'),
(38, 20, 'Apa Itu', 1, 'Dikembalikan (dikembalikan)', 'dayat', '2026-05-15 09:11:57');

-- --------------------------------------------------------

--
-- Struktur dari tabel `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `role` enum('guru','siswa') NOT NULL,
  `buku_id` int(11) NOT NULL,
  `judul_buku` varchar(255) NOT NULL,
  `kategori_buku` varchar(100) DEFAULT '',
  `tgl_pinjam` datetime DEFAULT current_timestamp(),
  `tgl_kembali` date NOT NULL COMMENT 'Batas tanggal pengembalian',
  `tgl_kembali_aktual` datetime DEFAULT NULL COMMENT 'Tanggal benar-benar dikembalikan',
  `status` enum('dipinjam','dikembalikan','terlambat') DEFAULT 'dipinjam'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `peminjaman`
--

INSERT INTO `peminjaman` (`id`, `user_id`, `username`, `role`, `buku_id`, `judul_buku`, `kategori_buku`, `tgl_pinjam`, `tgl_kembali`, `tgl_kembali_aktual`, `status`) VALUES
(22, 44, 'Korawati', 'guru', 20, 'Apa Itu', 'Fiksi', '2026-04-28 09:34:58', '2026-05-05', '2026-04-28 09:35:04', 'dikembalikan'),
(23, 44, 'Korawati', 'guru', 20, 'Apa Itu', 'Fiksi', '2026-04-28 09:40:04', '2026-05-05', '2026-04-28 09:40:08', 'dikembalikan'),
(24, 49, 'dayat', 'siswa', 20, 'Apa Itu', 'Fiksi', '2026-05-04 13:21:39', '2026-05-11', NULL, 'terlambat'),
(25, 49, 'dayat', 'siswa', 20, 'Apa Itu', 'Fiksi', '2026-05-15 09:11:54', '2026-05-22', '2026-05-15 09:11:57', 'dikembalikan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `role` enum('admin','guru','siswa') DEFAULT NULL,
  `jurusan` varchar(100) DEFAULT 'Umum',
  `kelas` varchar(20) NOT NULL DEFAULT '',
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `role`, `jurusan`, `kelas`, `username`, `password`) VALUES
(1, 'admin', 'Admin', '', 'admin', '14012010'),
(44, 'guru', 'Guru Mata Pelajaran', '', 'Korawati', '$2y$10$I7JZRa8pnt7a5wVuClsnEOWQn5Y9feam45Kwy9H6r4eIn5IsQ2wrS'),
(45, 'guru', 'Guru Mata Pelajaran', '', 'Ety', '$2y$10$YPo1nJUot.KdQTH8x9fuL.Jo36CjSvNc/S6sphh8xrzdh68WD1P96'),
(46, 'guru', 'Ketua Jurusan', '', 'Arie', '$2y$10$0PElf0JR8VqVFpsQX8IwH.4slPfGJrxkdRRcVZg0qc4Ia0T88jDCC'),
(49, 'siswa', 'TKJ', 'XI', 'dayat', '$2y$10$B6FtEPHHsDIpOm5K7t04fuKEwgdKMu6bGdEl8KjwOR0H/lPHyJ9Ju'),
(81, 'siswa', 'TKJ', 'XI TKJ', 'micha alfidita', '$2y$10$9Ovdp8FJSGLsN3Gek17Dc.ZzhXaZDltzpXn8NwQfjBfg8QEZmqlMa');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `kunjungan`
--
ALTER TABLE `kunjungan`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `log_stok`
--
ALTER TABLE `log_stok`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_peminjaman_user` (`user_id`),
  ADD KEY `idx_peminjaman_status` (`status`),
  ADD KEY `idx_peminjaman_buku` (`buku_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `buku`
--
ALTER TABLE `buku`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT untuk tabel `kunjungan`
--
ALTER TABLE `kunjungan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT untuk tabel `log_stok`
--
ALTER TABLE `log_stok`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `peminjaman_ibfk_2` FOREIGN KEY (`buku_id`) REFERENCES `buku` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- ============================================================
-- UPDATE SCHEMA v2 — Fitur Tambahan
-- ============================================================

-- Kolom baru di tabel buku
ALTER TABLE `buku`
  ADD COLUMN IF NOT EXISTS `isbn` VARCHAR(20) DEFAULT '',
  ADD COLUMN IF NOT EXISTS `tahun_terbit` YEAR DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `penerbit` VARCHAR(200) DEFAULT '';

-- Kolom denda di tabel peminjaman
ALTER TABLE `peminjaman`
  ADD COLUMN IF NOT EXISTS `denda` INT DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `denda_lunas` TINYINT DEFAULT 0;

-- Tabel ulasan/rating
CREATE TABLE IF NOT EXISTS `ulasan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `buku_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `role` varchar(20) NOT NULL,
  `rating` tinyint(4) NOT NULL DEFAULT 5,
  `komentar` text DEFAULT '',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_buku` (`buku_id`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel favorit/bookmark
CREATE TABLE IF NOT EXISTS `favorit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `buku_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_fav` (`user_id`, `buku_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
