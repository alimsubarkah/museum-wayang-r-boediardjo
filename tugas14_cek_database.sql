-- =====================================================================
-- tugas14_cek_database.sql : HANYA MEMBACA, tidak mengubah apa pun.
-- Jalankan dulu sebelum migrasi, lalu bandingkan hasilnya dengan
-- penjelasan di jawaban. Jalankan satu per satu atau sekaligus.
-- =====================================================================
USE db_glam_museumwayangrboediardjo;

-- 1. Tabel apa saja yang ada
SHOW TABLES;

-- 2. Kolom tabel anggota (nama kolom, tipe, boleh NULL, kunci, default)
SHOW COLUMNS FROM anggota;

-- 2b. Indeks tabel anggota (harus ada PRIMARY dan username yang unik)
SHOW INDEX FROM anggota;

-- 3. Siapa saja yang sudah ada di tabel anggota (tanpa password)
SELECT id_anggota, nama, username FROM anggota;

-- 4. Jumlah data koleksi dan kategori (harus 15 dan 4)
SELECT (SELECT COUNT(*) FROM koleksi)  AS jumlah_koleksi,
       (SELECT COUNT(*) FROM kategori) AS jumlah_kategori;
