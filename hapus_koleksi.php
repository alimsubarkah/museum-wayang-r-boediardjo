<?php
/*
 * hapus_koleksi.php : Hapus koleksi (khusus admin, hanya metode POST)
 * Urutan pemeriksaan: admin -> metode POST -> token CSRF -> prepared statement DELETE
 */
session_start();
require_once 'service/database.php';
require_once 'service/auth.php';
wajib_admin($koneksi);   // bukan admin: dialihkan ke katalog, tidak ada data yang dihapus

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('err', 'Penghapusan koleksi hanya dapat dilakukan lewat tombol Hapus.');
    header('Location: katalog.php');
    exit;
}
if (!csrf_valid($_POST['csrf'] ?? '')) {
    set_flash('err', 'Sesi tidak valid. Koleksi tidak dihapus, silakan coba lagi.');
    header('Location: katalog.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('err', 'Koleksi tidak valid.');
    header('Location: katalog.php');
    exit;
}

try {
    // Ambil judul dulu agar pesan konfirmasi menyebut nama koleksi
    $stmt = mysqli_prepare($koneksi, 'SELECT judul_koleksi FROM koleksi WHERE id_koleksi = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $baris = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$baris) {
        set_flash('err', 'Koleksi tidak ditemukan atau sudah dihapus.');
    } else {
        $stmt = mysqli_prepare($koneksi, 'DELETE FROM koleksi WHERE id_koleksi = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        set_flash('ok', 'Koleksi "' . $baris['judul_koleksi'] . '" berhasil dihapus.');
    }
} catch (mysqli_sql_exception $e) {
    error_log('Hapus koleksi gagal: ' . $e->getMessage());
    set_flash('err', 'Koleksi gagal dihapus.');
}

header('Location: katalog.php');
exit;
