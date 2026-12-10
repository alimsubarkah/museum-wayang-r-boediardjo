-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 10 Des 2026 pada 20.15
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
-- Database: `db_glam_museumwayangrboediardjo`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `anggota`
--

CREATE TABLE `anggota` (
  `id_anggota` int(11) NOT NULL,
  `nama` varchar(60) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `username` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `tanggal_daftar` date NOT NULL,
  `masa_berlaku` date NOT NULL,
  `role` enum('admin','anggota') NOT NULL DEFAULT 'anggota'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `anggota`
--

INSERT INTO `anggota` (`id_anggota`, `nama`, `email`, `username`, `password_hash`, `tanggal_daftar`, `masa_berlaku`, `role`) VALUES
(1, 'Alim Rahmad Subarkah', NULL, 'alim', '$2y$10$5PK8PTj7XFefQnj5Ditay.1FmsG0rRzdGK7keoUzPl5ZcgZox3FSu', '2026-09-01', '2027-09-01', 'anggota'),
(2, 'Bagong Prasetyo', NULL, 'bagong', '$2y$10$xPjAns9LrDVjdSUJJ.48g.5yTJu5T9rDsLRb2GqQokVmHKSniVqFK', '2024-12-31', '2025-12-31', 'anggota'),
(3, 'Ucup Putra', NULL, 'ucup', '$2y$10$MsVojppOvnKTjrSFfMjLU.K72DXoI33t5/7BT0ShQyJOmtgtt9vU.', '2026-10-25', '2027-10-25', 'anggota'),
(4, 'Farrel Dilan', NULL, 'farrel', '$2y$10$hLT2StyTh4m6SE9fYGSPkOP/rzgPXZiBHg0gC24cPImudwmPpZ0uq', '2026-10-26', '2027-10-26', 'anggota'),
(5, 'Danendra Hazel', NULL, 'danen', '$2y$10$xQe1sG3DqvPE/wNp87.tle15sPhoQ8Y8IUkGIeX5fuWxyjSWI/Y/W', '2026-10-30', '2027-10-30', 'anggota'),
(6, 'Iqbal Ramadhan', NULL, 'iqbal', '$2y$10$suOIDMHxjHg/iCLL.mP8..S7UIjA5fO9w06Zdpw7Smb3q61fSxDnO', '2026-11-15', '2027-11-15', 'anggota'),
(7, 'Alim Rahmad Subarkah', 'alim.rahmad.2509117@students.um.ac.id', 'subarkah', '$2y$10$cMDRasVXF1m9PY5UdenJpeEnNlixPUe8y6IodOlh3FquPAs7eBUMO', '2026-11-22', '2027-11-22', 'admin');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `kode_kategori` varchar(20) NOT NULL,
  `nama_kategori` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `kode_kategori`, `nama_kategori`) VALUES
(1, 'kulit', 'Wayang Kulit Purwa'),
(2, 'golek', 'Wayang Golek'),
(3, 'topeng', 'Topeng'),
(4, 'batu', 'Wayang Batu');

-- --------------------------------------------------------

--
-- Struktur dari tabel `koleksi`
--

CREATE TABLE `koleksi` (
  `id_koleksi` int(11) NOT NULL,
  `nomor_inventaris` varchar(20) NOT NULL,
  `judul_koleksi` varchar(150) NOT NULL,
  `id_kategori_fk` int(11) NOT NULL,
  `tahun_perolehan` year(4) NOT NULL,
  `bahan` varchar(60) DEFAULT NULL,
  `gaya_daerah` varchar(60) DEFAULT NULL,
  `deskripsi` varchar(300) DEFAULT NULL,
  `gambar` varchar(150) DEFAULT NULL,
  `tahukah_kamu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `koleksi`
--

INSERT INTO `koleksi` (`id_koleksi`, `nomor_inventaris`, `judul_koleksi`, `id_kategori_fk`, `tahun_perolehan`, `bahan`, `gaya_daerah`, `deskripsi`, `gambar`, `tahukah_kamu`) VALUES
(1, 'MWB-WB-001', 'Relief Wayang Batu Ramayana', 4, '1995', 'Batu andesit', 'Jawa Tengah', 'Relief pahatan batu yang menggambarkan epos Ramayana.', 'relief_wayang_batu_ramayana.jpg', 'Kisah Ramayana tidak hanya diwujudkan melalui pertunjukan wayang, tetapi juga dipahat dalam bentuk relief batu. Salah satu contohnya dapat ditemukan pada relief bertema Ramayana di Candi Panataran.'),
(2, 'MWB-TP-002', 'Topeng Patih', 3, '1998', 'Kayu', 'Malang / Jawa Timur', 'Topeng karakter Patih dalam pertunjukan Wayang Topeng Malang.', 'topeng_patih.jpg', 'Topeng Patih merupakan tokoh penting dalam Wayang Topeng Malang. Tari Topeng Patih menjadi salah satu tarian pembuka dan menggambarkan nilai perilaku serta budi luhur.'),
(3, 'MWB-TP-003', 'Topeng Bapang', 3, '1998', 'Kayu', 'Malang / Jawa Timur', 'Topeng berhidung panjang dengan karakter jenaka dan gagah.', 'topeng_bapang.jpg', 'Bapang atau Bapang Jayasentika merupakan salah satu karakter dalam Wayang Topeng Malang. Ciri khasnya antara lain wajah merah, mata lebar, dan hidung panjang yang memperkuat kesan gagah serta berkarakter kuat.'),
(4, 'MWB-TP-004', 'Topeng Klana', 3, '1999', 'Kayu', 'Malang / Jawa Timur', 'Topeng merah melambangkan karakter raja yang tegas dan penuh semangat.', 'topeng_klana.jpg', 'Klana merupakan tokoh penting dalam Wayang Topeng Malang yang dikenal sebagai raja dari negeri seberang. Karakternya digambarkan ambisius dan memiliki gerak serta ekspresi yang kuat.'),
(5, 'MWB-TP-005', 'Topeng Panji Malangan', 3, '2000', 'Kayu', 'Malang / Jawa Timur', 'Topeng tokoh utama Raden Panji Asmarabangun berwarna hijau lembut.', 'topeng_panji_malangan.jpg', 'Topeng Panji Malangan berkaitan dengan kisah Panji yang menjadi salah satu dasar cerita Wayang Topeng Malang. Tokoh Panji dikenal sebagai karakter yang halus, setia, jujur, dan berbudi luhur.'),
(6, 'MWB-WG-006', 'Wayang Golek Rahwana', 2, '2001', 'Kayu', 'Sunda / Jawa Barat', 'Wayang golek tokoh Rahwana, raja Alengka dalam kisah Ramayana.', 'wayang_golek_rahwana.jpg', 'Rahwana merupakan tokoh antagonis dalam kisah Ramayana yang dikenal sebagai raja Alengka. Dalam cerita, penculikan Dewi Sinta menjadi salah satu peristiwa yang memicu perang besar melawan Rama.'),
(7, 'MWB-WG-007', 'Wayang Golek Dewi Sinta', 2, '2001', 'Kayu', 'Sunda / Jawa Barat', 'Wayang golek tokoh Dewi Sinta dengan busana tradisional Sunda.', 'wayang_golek_dewi_sinta.jpg', 'Dewi Sinta merupakan salah satu tokoh sentral dalam kisah Ramayana. Ia dikenal sebagai figur yang menggambarkan kesetiaan, pengorbanan, keberanian, dan kesucian.'),
(8, 'MWB-WG-008', 'Wayang Golek Rama', 2, '2002', 'Kayu', 'Sunda / Jawa Barat', 'Wayang golek tokoh Sri Rama dengan mahkota dan busana kebesaran.', 'wayang_golek_rama.jpg', 'Rama merupakan tokoh utama dalam kisah Ramayana yang dikenal sebagai sosok baik, setia, berani, dan bijaksana. Kisahnya juga tidak terlepas dari perjuangannya menyelamatkan Dewi Sinta dari Rahwana.'),
(9, 'MWB-WG-009', 'Wayang Golek Cepot', 2, '2002', 'Kayu', 'Sunda / Jawa Barat', 'Tokoh punakawan Cepot (Astrajingga) yang jenaka dari tanah Pasundan.', 'wayang_golek_cepot.jpg', 'Cepot merupakan tokoh wayang golek yang terkenal dengan sifat humorisnya. Melalui candaan dan tingkah lakunya, Cepot juga sering digunakan untuk menyampaikan nasihat, kritik, dan pesan kepada penonton.'),
(10, 'MWB-WK-010', 'Wayang Kulit Bima', 1, '2004', 'Kulit dan tanduk kerbau', 'Surakarta / Jawa Tengah', 'Ksatria Pandawa kedua yang gagah berani dan berwatak jujur.', 'wayang_kulit_bima.jpg', 'Bima dikenal sebagai salah satu Pandawa yang memiliki tubuh gagah, keberanian, kejujuran, dan sifat pantang menyerah. Ia juga dikenal sebagai panglima perang dan kesatria yang kuat.'),
(11, 'MWB-WK-011', 'Wayang Kulit Kresna', 1, '2005', 'Kulit dan tanduk kerbau', 'Surakarta / Jawa Tengah', 'Raja Dwarawati yang bijaksana dan penasihat utama para Pandawa.', 'wayang_kulit_kresna.jpg', 'Kresna dikenal sebagai tokoh yang cerdas dan mampu memberikan solusi dalam menghadapi persoalan. Ia sering menjadi penasihat dan tumpuan Pandawa ketika menghadapi masalah sulit.'),
(12, 'MWB-WK-012', 'Wayang Kulit Semar', 1, '2006', 'Kulit dan tanduk kerbau', 'Surakarta / Jawa Tengah', 'Pamong sekaligus penasihat spiritual para ksatria Pandawa.', 'wayang_kulit_semar.jpg', 'Semar merupakan salah satu tokoh Punakawan yang dikenal sebagai pengasuh dan pembimbing para kesatria. Di balik sifatnya yang jenaka, Semar membawa nilai keteladanan dan nasihat.'),
(13, 'MWB-WK-013', 'Wayang Kulit Gatotkaca', 1, '2008', 'Kulit dan tanduk kerbau', 'Surakarta / Jawa Tengah', 'Putra Bima yang dikenal berotot kawat bertulang besi.', 'wayang_kulit_gatotkaca.jpg', 'Gatotkaca dikenal sebagai kesatria yang gagah perkasa dan dalam wayang kulit Purwa gaya Surakarta digambarkan sebagai seorang raja muda. Bentuk busana dan atributnya turut menunjukkan kedudukan tokoh tersebut.'),
(14, 'MWB-WK-014', 'Wayang Kulit Arjuna', 1, '2010', 'Kulit dan tanduk kerbau', 'Yogyakarta', 'Penengah Pandawa berparas halus dengan tatahan gaya Yogyakarta.', 'wayang_kulit_arjuna_gaya_yogyakarta.jpg', 'Arjuna merupakan salah satu Pandawa yang dikenal berparas rupawan, berbudi luhur, dan memiliki sifat halus. Wayang kulit Arjuna gaya Yogyakarta juga memiliki perbedaan bentuk atribut dan proporsi dibandingkan gaya Surakarta.'),
(15, 'MWB-WB-015', 'Arca Batu Punakawan', 4, '2012', 'Batu', 'Jawa', 'Relief batu yang menggambarkan empat sekawan Punakawan.', 'arca_batu_punakawan.jpg', 'Punakawan merupakan kelompok tokoh pendamping para kesatria. Semar, Gareng, Petruk, dan Bagong tidak hanya berfungsi sebagai penghibur, tetapi juga dapat berperan sebagai penasihat dan pembimbing.');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengajuan_minat`
--

CREATE TABLE `pengajuan_minat` (
  `id_pengajuan` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengajuan_minat`
--

INSERT INTO `pengajuan_minat` (`id_pengajuan`, `id_kategori`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4);

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengajuan_riset`
--

CREATE TABLE `pengajuan_riset` (
  `id_pengajuan` int(11) NOT NULL,
  `id_anggota` int(11) DEFAULT NULL,
  `nama` varchar(60) NOT NULL,
  `email` varchar(100) NOT NULL,
  `telepon` varchar(15) NOT NULL,
  `tanggal_kunjungan` date NOT NULL,
  `kategori_pengunjung` varchar(30) NOT NULL,
  `asal_lembaga` varchar(50) NOT NULL,
  `keperluan` varchar(300) DEFAULT NULL,
  `diajukan_pada` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengajuan_riset`
--

INSERT INTO `pengajuan_riset` (`id_pengajuan`, `id_anggota`, `nama`, `email`, `telepon`, `tanggal_kunjungan`, `kategori_pengunjung`, `asal_lembaga`, `keperluan`, `diajukan_pada`) VALUES
(1, 7, 'Alim Rahmad Subarkah', 'alim.rahmad.2509117@students.um.ac.id', '089677722750', '2026-12-12', 'pelajar', 'perguruan_tinggi', NULL, '2026-12-10 17:54:26');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `anggota`
--
ALTER TABLE `anggota`
  ADD PRIMARY KEY (`id_anggota`),
  ADD UNIQUE KEY `uq_username` (`username`),
  ADD UNIQUE KEY `uq_email` (`email`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `uq_kode_kategori` (`kode_kategori`);

--
-- Indeks untuk tabel `koleksi`
--
ALTER TABLE `koleksi`
  ADD PRIMARY KEY (`id_koleksi`),
  ADD UNIQUE KEY `uq_nomor_inventaris` (`nomor_inventaris`),
  ADD KEY `fk_koleksi_kategori` (`id_kategori_fk`);

--
-- Indeks untuk tabel `pengajuan_minat`
--
ALTER TABLE `pengajuan_minat`
  ADD PRIMARY KEY (`id_pengajuan`,`id_kategori`),
  ADD KEY `fk_minat_kategori` (`id_kategori`);

--
-- Indeks untuk tabel `pengajuan_riset`
--
ALTER TABLE `pengajuan_riset`
  ADD PRIMARY KEY (`id_pengajuan`),
  ADD KEY `fk_riset_anggota` (`id_anggota`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `anggota`
--
ALTER TABLE `anggota`
  MODIFY `id_anggota` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `koleksi`
--
ALTER TABLE `koleksi`
  MODIFY `id_koleksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT untuk tabel `pengajuan_riset`
--
ALTER TABLE `pengajuan_riset`
  MODIFY `id_pengajuan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `koleksi`
--
ALTER TABLE `koleksi`
  ADD CONSTRAINT `fk_koleksi_kategori` FOREIGN KEY (`id_kategori_fk`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengajuan_minat`
--
ALTER TABLE `pengajuan_minat`
  ADD CONSTRAINT `fk_minat_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_minat_pengajuan` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan_riset` (`id_pengajuan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengajuan_riset`
--
ALTER TABLE `pengajuan_riset`
  ADD CONSTRAINT `fk_riset_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
