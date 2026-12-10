<?php
// layout/header.php : <head>, branding lembaga GLAM, dan menu navigasi (komponen berulang)
// Variabel yang dapat diisi oleh halaman pemanggil: $judul_halaman, $menu_aktif
$judul_halaman = $judul_halaman ?? 'Beranda';
$menu_aktif    = $menu_aktif ?? '';
$sudah_masuk   = isset($_SESSION['username']);

function kelas_menu($nama, $aktif, $tambahan = '') {
    $kelas = trim($tambahan . ($nama === $aktif ? ' aktif' : ''));
    return $kelas !== '' ? ' class="' . $kelas . '"' : '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul_halaman) ?> - Museum Wayang R. Boediardjo</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="bar">
            <h1>Museum Wayang R. Boediardjo<small>Sasana Guna Rasa</small></h1>
            <nav>
                <a href="index.php"<?= kelas_menu('beranda', $menu_aktif) ?>>Beranda</a>
                <a href="katalog.php"<?= kelas_menu('katalog', $menu_aktif) ?>>Katalog</a>
                <a href="formulir.php"<?= kelas_menu('formulir', $menu_aktif) ?>>Formulir Riset</a>
                <?php if ($sudah_masuk): ?>
                    <span class="salam">Halo, <?= htmlspecialchars($_SESSION['nama']) ?><?= ($_SESSION['role'] ?? '') === 'admin' ? ' (Admin)' : '' ?></span>
                    <a href="profil.php"<?= kelas_menu('profil', $menu_aktif) ?>>Akun Saya</a>
                    <a href="logout.php" class="masuk">Keluar</a>
                <?php else: ?>
                    <a href="layanan.php?aksi=masuk"<?= kelas_menu('masuk', $menu_aktif, 'masuk') ?>>Masuk</a>
                    <a href="layanan.php?aksi=daftar"<?= kelas_menu('daftar', $menu_aktif, 'daftar') ?>>Daftar</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>