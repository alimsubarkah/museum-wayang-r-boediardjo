-- =====================================================================
-- tugas13_migrasi.sql : Tugas Terstruktur 13 (Alim Rahmad Subarkah, 250911726451)
-- Melengkapi tabel koleksi (dari Tugas 12) dengan kolom yang dipakai
-- halaman detail.php: bahan, gaya_daerah, deskripsi.
-- Jalankan SEKALI di tab SQL phpMyAdmin pada database proyek.
-- =====================================================================
USE db_glam_museumwayangrboediardjo;

ALTER TABLE koleksi
    ADD COLUMN bahan        VARCHAR(60)  NULL AFTER tahun_perolehan,
    ADD COLUMN gaya_daerah  VARCHAR(60)  NULL AFTER bahan,
    ADD COLUMN deskripsi    VARCHAR(300) NULL AFTER gaya_daerah;

-- Isi awal kolom baru untuk 15 data sampel Tugas 12
UPDATE koleksi
JOIN kategori ON koleksi.id_kategori_fk = kategori.id_kategori
SET koleksi.bahan = CASE kategori.kode_kategori
        WHEN 'kulit'  THEN 'Kulit dan tanduk kerbau'
        WHEN 'golek'  THEN 'Kayu'
        WHEN 'topeng' THEN 'Kayu'
        WHEN 'batu'   THEN 'Batu'
    END,
    koleksi.gaya_daerah = CASE kategori.kode_kategori
        WHEN 'kulit'  THEN 'Surakarta / Jawa Tengah'
        WHEN 'golek'  THEN 'Sunda / Jawa Barat'
        WHEN 'topeng' THEN 'Malang / Jawa Timur'
        WHEN 'batu'   THEN 'Jawa'
    END,
    koleksi.deskripsi = CONCAT('Koleksi ', kategori.nama_kategori,
        ' Museum Wayang R. Boediardjo, diperoleh tahun ', koleksi.tahun_perolehan, '.')
WHERE koleksi.bahan IS NULL;
