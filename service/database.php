<?php
/*
 * service/database.php : Modul koneksi basis data terpusat (Database Tier)
 * Dipanggil oleh halaman lain dengan: require_once 'service/database.php';
 */
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';                                   // bawaan XAMPP: kosong
$db_name = 'db_glam_museumwayangrboediardjo';

// Laporkan kesalahan MySQL sebagai exception agar dapat ditangkap try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
    mysqli_set_charset($koneksi, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die('Koneksi basis data gagal: ' . htmlspecialchars(mysqli_connect_error() ?: $e->getMessage())
        . '. Pastikan MySQL pada XAMPP sudah aktif dan nama basis data benar.');
}
