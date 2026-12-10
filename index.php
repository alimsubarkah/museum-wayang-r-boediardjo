<?php
session_start();
$judul_halaman = 'Beranda';
$menu_aktif = 'beranda';
$nama_pengunjung = $_SESSION['nama'] ?? '';
include 'layout/header.php';
?>

<main>
    <section class="hero">
        <h2>Selamat Datang di Museum Wayang R. Boediardjo</h2>
        <?php if ($nama_pengunjung !== ''): ?>
            <p><strong>Halo, <?= htmlspecialchars($nama_pengunjung) ?>!</strong> Selamat menjelajahi koleksi wayang kami.</p>
        <?php else: ?>
            <p>Melalui platform digital ini, kami berkomitmen menghadirkan katalog koleksi wayang dan melestarikan arsip pertunjukan agar dapat dinikmati masyarakat luas. <a href="layanan.php?aksi=daftar" style="color:var(--emas)">Daftar sebagai anggota</a> untuk layanan lebih lengkap.</p>
        <?php endif; ?>
    </section>

    <h2 class="judul">Profil Museum</h2>
    <div class="dua">
        <article class="panel">
            <div style="margin-bottom: 14px; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(62, 39, 22, 0.2);">
                <img src="images/museum.jpg" alt="Bangunan Museum Wayang R. Boediardjo" style="width: 100%; height: auto; max-height: 230px; object-fit: cover; display: block;">
            </div>

            <h3>Museum Wayang Sasana Guna Rasa</h3>
            <p>Museum Wayang R. Boediardjo atau Museum Wayang Sasana Guna Rasa adalah museum wayang yang terletak di Pondok Tingal, Kecamatan Borobudur, Kabupaten Magelang, Jawa Tengah.</p>
            <p style="margin-top:10px">Museum ini didirikan oleh Boediardjo pada 1992 dan diresmikan pada 10 November 2001 oleh Sri Redjeki Boediardjo. Pengelolaannya dilakukan oleh keluarga mantan Menteri Penerangan RI, R. Boediardjo.</p>
            <p style="margin-top:10px"><small>Sumber: Wikipedia, &ldquo;Museum Wayang R. Boediardjo&rdquo;.</small></p>
        </article>
        <article class="panel">
            <h3>Informasi Singkat</h3>
            <table>
                <tr><th>Nama lain</th><td>Museum Wayang Sasana Guna Rasa</td></tr>
                <tr><th>Lokasi</th><td>Pondok Tingal, Borobudur, Magelang, Jawa Tengah</td></tr>
                <tr><th>Pendiri</th><td>Boediardjo</td></tr>
                <tr><th>Didirikan</th><td>1992</td></tr>
                <tr><th>Diresmikan</th><td>10 November 2001</td></tr>
                <tr><th>Pengelola</th><td>Keluarga R. Boediardjo</td></tr>
            </table>
            <div class="aksi"><a class="btn" href="katalog.php">Jelajahi Katalog Koleksi &rarr;</a></div>
        </article>
    </div>
</main>

<?php include 'layout/footer.php'; ?>