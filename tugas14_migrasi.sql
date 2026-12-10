-- =====================================================================
-- tugas14_migrasi.sql : Tugas 14 - Login/Daftar berbasis MySQL + Role
-- Database: db_glam_museumwayangrboediardjo
--
-- AMAN dijalankan berulang kali: tidak ada DROP, tidak ada DELETE,
-- tidak menyentuh tabel koleksi/kategori, dan tidak menimpa password.
-- Jalankan di phpMyAdmin: pilih database > tab SQL > tempel > Kirim.
-- =====================================================================
USE db_glam_museumwayangrboediardjo;

-- ---------------------------------------------------------------------
-- LANGKAH 1. Pastikan tabel anggota ada.
-- Jika sudah ada, perintah ini TIDAK mengubah apa pun.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS anggota (
    id_anggota     INT          NOT NULL AUTO_INCREMENT,
    nama           VARCHAR(60)  NOT NULL,
    email          VARCHAR(100) NULL,
    username       VARCHAR(20)  NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    tanggal_daftar DATE         NOT NULL,
    masa_berlaku   DATE         NOT NULL,
    role           ENUM('admin','anggota') NOT NULL DEFAULT 'anggota',
    PRIMARY KEY (id_anggota),
    UNIQUE KEY uq_username (username),
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- LANGKAH 2. Tambah kolom email (hanya jika belum ada).
-- ---------------------------------------------------------------------
SET @ada := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'anggota' AND COLUMN_NAME = 'email');
SET @sql := IF(@ada = 0,
    'ALTER TABLE anggota ADD COLUMN email VARCHAR(100) NULL',
    'SELECT ''kolom email sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- LANGKAH 3. Tambah kolom role (hanya jika belum ada).
-- Semua akun yang sudah ada otomatis berstatus 'anggota'.
-- ---------------------------------------------------------------------
SET @ada := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'anggota' AND COLUMN_NAME = 'role');
SET @sql := IF(@ada = 0,
    'ALTER TABLE anggota ADD COLUMN role ENUM(''admin'',''anggota'') NOT NULL DEFAULT ''anggota''',
    'SELECT ''kolom role sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- LANGKAH 4. Indeks UNIQUE pada email (hanya jika belum ada).
-- Nilai NULL boleh berulang, jadi akun lama tanpa email tidak bermasalah.
-- ---------------------------------------------------------------------
SET @ada := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'anggota'
               AND COLUMN_NAME = 'email' AND NON_UNIQUE = 0);
SET @sql := IF(@ada = 0,
    'ALTER TABLE anggota ADD UNIQUE KEY uq_email (email)',
    'SELECT ''indeks unik email sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- LANGKAH 5. Pindahkan 7 akun dari data/anggota.json ke MySQL.
-- Hash password dibawa apa adanya (tidak ada password yang diubah).
-- Akun yang username-nya sudah ada di MySQL dilewati.
-- ---------------------------------------------------------------------
INSERT INTO anggota (nama, username, password_hash, tanggal_daftar, masa_berlaku, role)
SELECT t.nama, t.username, t.password_hash, t.tanggal_daftar, t.masa_berlaku, 'anggota'
FROM (
    SELECT 'Alim Rahmad Subarkah' AS nama, 'alim' AS username, '$2y$10$5PK8PTj7XFefQnj5Ditay.1FmsG0rRzdGK7keoUzPl5ZcgZox3FSu' AS password_hash, '2026-09-01' AS tanggal_daftar, '2027-09-01' AS masa_berlaku
    UNION ALL
    SELECT 'Bagong Prasetyo' AS nama, 'bagong' AS username, '$2y$10$xPjAns9LrDVjdSUJJ.48g.5yTJu5T9rDsLRb2GqQokVmHKSniVqFK' AS password_hash, '2024-12-31' AS tanggal_daftar, '2025-12-31' AS masa_berlaku
    UNION ALL
    SELECT 'Ucup Putra' AS nama, 'ucup' AS username, '$2y$10$MsVojppOvnKTjrSFfMjLU.K72DXoI33t5/7BT0ShQyJOmtgtt9vU.' AS password_hash, '2026-10-25' AS tanggal_daftar, '2027-10-25' AS masa_berlaku
    UNION ALL
    SELECT 'Farrel Dilan' AS nama, 'farrel' AS username, '$2y$10$hLT2StyTh4m6SE9fYGSPkOP/rzgPXZiBHg0gC24cPImudwmPpZ0uq' AS password_hash, '2026-10-26' AS tanggal_daftar, '2027-10-26' AS masa_berlaku
    UNION ALL
    SELECT 'Danendra Hazel' AS nama, 'danen' AS username, '$2y$10$xQe1sG3DqvPE/wNp87.tle15sPhoQ8Y8IUkGIeX5fuWxyjSWI/Y/W' AS password_hash, '2026-10-30' AS tanggal_daftar, '2027-10-30' AS masa_berlaku
    UNION ALL
    SELECT 'Iqbal Ramadhan' AS nama, 'iqbal' AS username, '$2y$10$suOIDMHxjHg/iCLL.mP8..S7UIjA5fO9w06Zdpw7Smb3q61fSxDnO' AS password_hash, '2026-11-15' AS tanggal_daftar, '2027-11-15' AS masa_berlaku
    UNION ALL
    SELECT 'Alim Rahmad Subarkah' AS nama, 'subarkah' AS username, '$2y$10$Jpg1DdXvRTC0EjXEbg6N6.gHkFMHzCG0tq5Yq915Fk3lhw0yxuRIK' AS password_hash, '2026-11-22' AS tanggal_daftar, '2027-11-22' AS masa_berlaku
) AS t
WHERE NOT EXISTS (SELECT 1 FROM anggota a WHERE a.username = t.username);

-- ---------------------------------------------------------------------
-- LANGKAH 6. Jadikan akun subarkah sebagai admin.
-- Role disimpan di database; PHP hanya membaca kolom role.
-- ---------------------------------------------------------------------
UPDATE anggota SET role = 'admin' WHERE username = 'subarkah';

-- ---------------------------------------------------------------------
-- LANGKAH 7. Pemeriksaan hasil (password tidak ditampilkan, hanya
-- awalan hash; '$2y$10$' berarti sudah berupa hash bcrypt).
-- ---------------------------------------------------------------------
SELECT id_anggota, nama, username, email, role,
       LEFT(password_hash, 7) AS awalan_hash, tanggal_daftar, masa_berlaku
FROM anggota
ORDER BY id_anggota;

-- ---------------------------------------------------------------------
-- OPSIONAL (jalankan HANYA jika login subarkah / subarkah123 gagal
-- padahal akun subarkah sudah muncul di hasil di atas).
-- Hash di bawah adalah hash bcrypt dari password subarkah123
-- (diambil dari data/anggota.json dan sudah diverifikasi cocok).
-- Hapus tanda "-- " di depan baris UPDATE lalu jalankan.
-- ---------------------------------------------------------------------
-- UPDATE anggota SET password_hash = '$2y$10$Jpg1DdXvRTC0EjXEbg6N6.gHkFMHzCG0tq5Yq915Fk3lhw0yxuRIK' WHERE username = 'subarkah';
