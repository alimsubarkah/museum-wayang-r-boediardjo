<?php
/*
 * detail.php : Detail satu koleksi (View), data dari MySQL berdasarkan ?id=
 * Dilengkapi fitur edukatif "TAHUKAH KAMU?" yang dapat diedit dari database.
 */
session_start();
require_once 'service/database.php';
require_once 'service/auth.php';
require_once 'service/gambar_koleksi.php';

$judul_halaman = 'Detail Koleksi';
$menu_aktif    = 'katalog';
$id = (int) ($_GET['id'] ?? 0);

// Cek apakah kolom tahukah_kamu sudah ada di database
$cek_kolom = mysqli_query($koneksi, "SHOW COLUMNS FROM koleksi LIKE 'tahukah_kamu'");
$punya_kolom_tk = ($cek_kolom && mysqli_num_rows($cek_kolom) > 0);
$kolom_tk_sql = $punya_kolom_tk ? ', koleksi.tahukah_kamu' : '';

$sql_dasar = 'SELECT koleksi.id_koleksi, koleksi.nomor_inventaris, koleksi.judul_koleksi,
                     kategori.nama_kategori, koleksi.tahun_perolehan,
                     koleksi.bahan, koleksi.gaya_daerah, koleksi.deskripsi, koleksi.gambar' . $kolom_tk_sql . '
              FROM koleksi
              JOIN kategori ON koleksi.id_kategori_fk = kategori.id_kategori';

$k = null;
if ($id > 0) {
    $stmt = mysqli_prepare($koneksi, $sql_dasar . ' WHERE koleksi.id_koleksi = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $k = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}
if (!$k) {
    $k = mysqli_fetch_assoc(mysqli_query($koneksi, $sql_dasar . ' ORDER BY koleksi.id_koleksi LIMIT 1'));
}

// Data cadangan berdasarkan Judul maupun Nomor Inventaris asli database
$data_tahukah_kamu = [
    'Relief Wayang Batu Ramayana' => 'Kisah Ramayana tidak hanya diwujudkan melalui pertunjukan wayang, tetapi juga dipahat dalam bentuk relief batu. Salah satu contohnya dapat ditemukan pada relief bertema Ramayana di Candi Panataran.',
    'Topeng Patih' => 'Topeng Patih merupakan tokoh penting dalam Wayang Topeng Malang. Tari Topeng Patih menjadi salah satu tarian pembuka dan menggambarkan nilai perilaku serta budi luhur.',
    'Topeng Bapang' => 'Bapang atau Bapang Jayasentika merupakan salah satu karakter dalam Wayang Topeng Malang. Ciri khasnya antara lain wajah merah, mata lebar, dan hidung panjang yang memperkuat kesan gagah serta berkarakter kuat.',
    'Topeng Klana' => 'Klana merupakan tokoh penting dalam Wayang Topeng Malang yang dikenal sebagai raja dari negeri seberang. Karakternya digambarkan ambisius dan memiliki gerak serta ekspresi yang kuat.',
    'Topeng Panji Malangan' => 'Topeng Panji Malangan berkaitan dengan kisah Panji yang menjadi salah satu dasar cerita Wayang Topeng Malang. Tokoh Panji dikenal sebagai karakter yang halus, setia, jujur, dan berbudi luhur.',
    'Wayang Golek Rahwana' => 'Rahwana merupakan tokoh antagonis dalam kisah Ramayana yang dikenal sebagai raja Alengka. Dalam cerita, penculikan Dewi Sinta menjadi salah satu peristiwa yang memicu perang besar melawan Rama.',
    'Wayang Golek Dewi Sinta' => 'Dewi Sinta merupakan salah satu tokoh sentral dalam kisah Ramayana. Ia dikenal sebagai figur yang menggambarkan kesetiaan, pengorbanan, keberanian, dan kesucian.',
    'Wayang Golek Rama' => 'Rama merupakan tokoh utama dalam kisah Ramayana yang dikenal sebagai sosok baik, setia, berani, dan bijaksana. Kisahnya juga tidak terlepas dari perjuangannya menyelamatkan Dewi Sinta dari Rahwana.',
    'Wayang Golek Cepot' => 'Cepot merupakan tokoh wayang golek yang terkenal dengan sifat humorisnya. Melalui candaan dan tingkah lakunya, Cepot juga sering digunakan untuk menyampaikan nasihat, kritik, dan pesan kepada penonton.',
    'Wayang Kulit Bima' => 'Bima dikenal sebagai salah satu Pandawa yang memiliki tubuh gagah, keberanian, kejujuran, dan sifat pantang menyerah. Ia juga dikenal sebagai panglima perang dan kesatria yang kuat.',
    'Wayang Kulit Kresna' => 'Kresna dikenal sebagai tokoh yang cerdas dan mampu memberikan solusi dalam menghadapi persoalan. Ia sering menjadi penasihat dan tumpuan Pandawa ketika menghadapi masalah sulit.',
    'Wayang Kulit Semar' => 'Semar merupakan salah satu tokoh Punakawan yang dikenal sebagai pengasuh dan pembimbing para kesatria. Di balik sifatnya yang jenaka, Semar membawa nilai keteladanan dan nasihat.',
    'Wayang Kulit Gatotkaca' => 'Gatotkaca dikenal sebagai kesatria yang gagah perkasa dan dalam wayang kulit Purwa gaya Surakarta digambarkan sebagai seorang raja muda. Bentuk busana dan atributnya turut menunjukkan kedudukan tokoh tersebut.',
    'Wayang Kulit Arjuna Gaya Yogyakarta' => 'Arjuna merupakan salah satu Pandawa yang dikenal berparas rupawan, berbudi luhur, dan memiliki sifat halus. Wayang kulit Arjuna gaya Yogyakarta juga memiliki perbedaan bentuk atribut dan proporsi dibandingkan gaya Surakarta.',
    'Arca Batu Punakawan' => 'Punakawan merupakan kelompok tokoh pendamping para kesatria. Semar, Gareng, Petruk, dan Bagong tidak hanya berfungsi sebagai penghibur, tetapi juga dapat berperan sebagai penasihat dan pembimbing.',
];

$data_tahukah_by_inv = [
    'MWB-WB-001' => $data_tahukah_kamu['Relief Wayang Batu Ramayana'],
    'MWB-TP-002' => $data_tahukah_kamu['Topeng Patih'],
    'MWB-TP-003' => $data_tahukah_kamu['Topeng Bapang'],
    'MWB-TP-004' => $data_tahukah_kamu['Topeng Klana'],
    'MWB-TP-005' => $data_tahukah_kamu['Topeng Panji Malangan'],
    'MWB-WG-006' => $data_tahukah_kamu['Wayang Golek Rahwana'],
    'MWB-WG-007' => $data_tahukah_kamu['Wayang Golek Dewi Sinta'],
    'MWB-WG-008' => $data_tahukah_kamu['Wayang Golek Rama'],
    'MWB-WG-009' => $data_tahukah_kamu['Wayang Golek Cepot'],
    'MWB-WK-010' => $data_tahukah_kamu['Wayang Kulit Bima'],
    'MWB-WK-011' => $data_tahukah_kamu['Wayang Kulit Kresna'],
    'MWB-WK-012' => $data_tahukah_kamu['Wayang Kulit Semar'],
    'MWB-WK-013' => $data_tahukah_kamu['Wayang Kulit Gatotkaca'],
    'MWB-WK-014' => $data_tahukah_kamu['Wayang Kulit Arjuna Gaya Yogyakarta'],
    'MWB-WB-015' => $data_tahukah_kamu['Arca Batu Punakawan'],
];

include 'layout/header.php';
?>
<main>
<?php if ($flash = ambil_flash()): ?>
<div class="alert <?= htmlspecialchars($flash['tipe']) ?>"><?= htmlspecialchars($flash['pesan']) ?></div>
<?php endif; ?>
<?php if (!$k): ?>
<div class="alert err">Belum ada data koleksi. <a href="katalog.php">Kembali ke katalog</a>.</div>
<?php else:
    $id         = (int) $k['id_koleksi'];
    $judul_item = trim($k['judul_koleksi']);
    $no_inv     = strtoupper(trim($k['nomor_inventaris'] ?? ''));
    $src_foto   = ambil_gambar_koleksi($judul_item, $k['gambar'] ?? '');

    // Prioritaskan kolom tahukah_kamu dari database, lalu cadangan judul, lalu nomor inventaris
    $isi_db = trim($k['tahukah_kamu'] ?? '');
    if ($isi_db !== '') {
        $teks_edukatif = $isi_db;
    } else {
        $teks_edukatif = $data_tahukah_kamu[$judul_item]
            ?? ($data_tahukah_by_inv[$no_inv] ?? ($k['deskripsi'] ?? 'Koleksi warisan budaya Nusantara di Museum Wayang R. Boediardjo.'));
    }
?>
<p class="krumb"><a href="index.php">Beranda</a> &rsaquo; <a href="katalog.php">Katalog</a> &rsaquo; <?= htmlspecialchars($k['judul_koleksi']) ?></p>

<div class="dua">
    <section class="panel">
        <div class="foto besar">
            <?php if ($src_foto !== ''): ?>
                <img src="<?= htmlspecialchars($src_foto) ?>" alt="<?= htmlspecialchars($k['judul_koleksi']) ?>">
            <?php else: ?>
                <div>
                    <svg viewBox="0 0 64 64" fill="none" stroke="#C9A66B" stroke-width="2.5"><circle cx="32" cy="14" r="8"/><path d="M32 22v20M20 30h24M32 42l-10 18M32 42l10 18"/></svg><br>
                    <?= htmlspecialchars($k['judul_koleksi']) ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="info-edukatif">
            <h4>&#128161; TAHUKAH KAMU?</h4>
            <p><?= htmlspecialchars($teks_edukatif) ?></p>
        </div>
    </section>

    <section class="panel">
        <h3><?= htmlspecialchars($k['judul_koleksi']) ?></h3>
        <table>
            <tr><th>No. Inventaris</th><td><?= htmlspecialchars($k['nomor_inventaris']) ?></td></tr>
            <tr><th>Kategori</th><td><?= htmlspecialchars($k['nama_kategori']) ?></td></tr>
            <tr><th>Bahan</th><td><?= htmlspecialchars($k['bahan'] ?? '-') ?></td></tr>
            <tr><th>Gaya / Daerah</th><td><?= htmlspecialchars($k['gaya_daerah'] ?? '-') ?></td></tr>
            <tr><th>Tahun Didapat</th><td><?= htmlspecialchars($k['tahun_perolehan']) ?></td></tr>
        </table>
        <?php if (adalah_admin()): ?>
        <div class="aksi-admin detail-aksi">
            <a class="btn garis" href="edit_koleksi.php?id=<?= $id ?>">Edit Koleksi</a>
            <form action="hapus_koleksi.php" method="POST"
                  onsubmit="return confirm(<?= htmlspecialchars(json_encode('Hapus koleksi "' . $k['judul_koleksi'] . '"? Tindakan ini tidak dapat dibatalkan.'), ENT_QUOTES) ?>);">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">
                <button class="btn bahaya" type="submit">Hapus Koleksi</button>
            </form>
        </div>
        <?php endif; ?>
    </section>
</div>
<?php endif; ?>
</main>
<?php include 'layout/footer.php'; ?>