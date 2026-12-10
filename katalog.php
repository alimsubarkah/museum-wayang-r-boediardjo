<?php
/*
 * katalog.php : Katalog koleksi ringkasan (5 koleksi terbaru)
 * dengan filter dropdown Kategori & Tahun yang sejajar dengan tombol Terapkan Filter.
 */
session_start();
require_once 'service/database.php';
require_once 'service/auth.php';
require_once 'service/gambar_koleksi.php';

$judul_halaman = 'Katalog';
$menu_aktif = 'katalog';

$kata_kunci = trim($_GET['q'] ?? '');
$filter_kat = (int) ($_GET['kategori'] ?? 0);
$filter_thn = (int) ($_GET['tahun'] ?? 0);

// Ambil daftar kategori yang tersedia dari database
$daftar_kategori = [];
$res_kat = mysqli_query($koneksi, 'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori');
while ($row_k = mysqli_fetch_assoc($res_kat)) {
    $daftar_kategori[] = $row_k;
}

// Ambil seluruh tahun perolehan unik dari database (terbaru ke terlama)
$daftar_tahun = [];
$res_thn = mysqli_query($koneksi, 'SELECT DISTINCT tahun_perolehan FROM koleksi WHERE tahun_perolehan IS NOT NULL ORDER BY tahun_perolehan DESC');
while ($row_t = mysqli_fetch_assoc($res_thn)) {
    $daftar_tahun[] = (int) $row_t['tahun_perolehan'];
}

$ada_filter_aktif = ($kata_kunci !== '' || $filter_kat > 0 || $filter_thn > 0);

// Susun kueri SELECT dengan filter pencarian, kategori, dan tahun
$sql = 'SELECT koleksi.id_koleksi, koleksi.nomor_inventaris, koleksi.judul_koleksi,
               kategori.nama_kategori, koleksi.tahun_perolehan,
               koleksi.bahan, koleksi.gaya_daerah, koleksi.deskripsi, koleksi.gambar
        FROM koleksi
        JOIN kategori ON koleksi.id_kategori_fk = kategori.id_kategori';

$kondisi = [];
$tipe = '';
$param = [];

if ($kata_kunci !== '') {
    $kondisi[] = '(koleksi.judul_koleksi LIKE ? OR kategori.nama_kategori LIKE ? OR koleksi.bahan LIKE ? OR koleksi.gaya_daerah LIKE ?)';
    $tipe .= 'ssss';
    $pola = '%' . $kata_kunci . '%';
    array_push($param, $pola, $pola, $pola, $pola);
}
if ($filter_kat > 0) {
    $kondisi[] = 'koleksi.id_kategori_fk = ?';
    $tipe .= 'i';
    $param[] = $filter_kat;
}
if ($filter_thn > 0) {
    $kondisi[] = 'koleksi.tahun_perolehan = ?';
    $tipe .= 'i';
    $param[] = $filter_thn;
}

if (!empty($kondisi)) {
    $sql .= ' WHERE ' . implode(' AND ', $kondisi);
}
$batas = $ada_filter_aktif ? 100 : 5;
$sql .= ' ORDER BY koleksi.tahun_perolehan DESC, koleksi.id_koleksi DESC LIMIT ' . $batas;

$stmt = mysqli_prepare($koneksi, $sql);
if (!empty($param)) {
    mysqli_stmt_bind_param($stmt, $tipe, ...$param);
}
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$jumlah = mysqli_num_rows($hasil);

include 'layout/header.php';
?>
<main>
    <p class="krumb"><a href="index.php">Beranda</a> &rsaquo; Katalog Koleksi</p>
    <h2>Katalog Koleksi Wayang</h2>
    <p>Pilih salah satu koleksi untuk melihat metadata lengkapnya.</p>

    <form class="cari terang" action="katalog.php" method="get">
        <?php if ($filter_kat > 0): ?><input type="hidden" name="kategori" value="<?= $filter_kat ?>"><?php endif; ?>
        <?php if ($filter_thn > 0): ?><input type="hidden" name="tahun" value="<?= $filter_thn ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= htmlspecialchars($kata_kunci) ?>"
            placeholder="Cari judul, kategori, bahan, atau gaya koleksi..." aria-label="Cari koleksi">
        <button class="btn" type="submit">Cari</button>
        <button class="btn gelap" type="button" onclick="toggleFilter()">&#9776;
            Filter<?= ($filter_kat > 0 || $filter_thn > 0) ? ' (Aktif)' : '' ?></button>
    </form>

    <!-- Panel Filter Dropdown Kategori & Tahun -->
    <div id="panel-filter" class="panel-filter<?= ($filter_kat > 0 || $filter_thn > 0) ? ' buka' : '' ?>">
        <h3 class="judul-panel-filter">Filter Koleksi</h3>
        <form class="form-filter-dropdown" action="katalog.php" method="get">
            <?php if ($kata_kunci !== ''): ?>
                <input type="hidden" name="q" value="<?= htmlspecialchars($kata_kunci) ?>">
            <?php endif; ?>

            <div class="baris-dropdown">
                <div class="kolom-dropdown">
                    <label for="filter-kategori">Kategori</label>
                    <select id="filter-kategori" name="kategori">
                        <option value="0" <?= $filter_kat === 0 ? ' selected' : '' ?>>Semua Kategori</option>
                        <?php foreach ($daftar_kategori as $kat): ?>
                            <option value="<?= (int) $kat['id_kategori'] ?>" <?= $filter_kat === (int) $kat['id_kategori'] ? ' selected' : '' ?>>
                                <?= htmlspecialchars($kat['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="kolom-dropdown">
                    <label for="filter-tahun">Tahun</label>
                    <select id="filter-tahun" name="tahun">
                        <option value="0" <?= $filter_thn === 0 ? ' selected' : '' ?>>Semua Tahun</option>
                        <?php foreach ($daftar_tahun as $thn): ?>
                            <option value="<?= $thn ?>" <?= $filter_thn === $thn ? ' selected' : '' ?>>
                                <?= $thn ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="aksi-filter-dropdown">
                    <button class="btn" type="submit">Terapkan Filter</button>
                </div>
            </div>
        </form>
    </div>

    <?php if ($ada_filter_aktif): ?>
        <div class="alert info">
            Menampilkan hasil filter/pencarian
            <?php if ($kata_kunci !== ''): ?> kata kunci
                <strong>"<?= htmlspecialchars($kata_kunci) ?>"</strong><?php endif; ?>
            &mdash; <a href="katalog.php">Reset semua filter</a>
        </div>
    <?php endif; ?>

    <?php if ($flash = ambil_flash()): ?>
        <div class="alert <?= htmlspecialchars($flash['tipe']) ?>"><?= htmlspecialchars($flash['pesan']) ?></div>
    <?php endif; ?>
    <?php if (adalah_admin()): ?>
        <p style="margin:12px 0"><a class="btn gelap" href="tambah_koleksi.php">+ Tambah Koleksi</a></p>
    <?php endif; ?>

    <h2 class="judul">Daftar Koleksi (<?= $jumlah ?>)</h2>
    <?php if ($jumlah === 0): ?>
        <div class="alert err">Tidak ada koleksi yang sesuai dengan filter atau pencarian Anda.</div>
    <?php else: ?>
        <div class="grid lima">
            <?php while ($row = mysqli_fetch_assoc($hasil)):
                $deskripsi_ringkas = trim($row['deskripsi'] ?? '');
                if ($deskripsi_ringkas === '') {
                    $bahan_txt = $row['bahan'] ?: 'Koleksi tradisional';
                    $gaya_txt = $row['gaya_daerah'] ?: 'Nusantara';
                    $deskripsi_ringkas = $bahan_txt . ', ' . $gaya_txt . ' (' . $row['tahun_perolehan'] . ').';
                }
                ?>
                <article class="kartu">
                    <?php $src_foto = ambil_gambar_koleksi($row['judul_koleksi'], $row['gambar'] ?? ''); ?>
                    <div class="foto">
                        <?php if ($src_foto !== ''): ?>
                            <img src="<?= htmlspecialchars($src_foto) ?>" alt="<?= htmlspecialchars($row['judul_koleksi']) ?>"
                                loading="lazy">
                        <?php else: ?>
                            <div>
                                <svg viewBox="0 0 64 64" fill="none" stroke="#C9A66B" stroke-width="2.5">
                                    <circle cx="32" cy="14" r="8" />
                                    <path d="M32 22v20M20 30h24M32 42l-10 18M32 42l10 18" />
                                </svg><br>
                                <?= htmlspecialchars($row['judul_koleksi']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="isi">
                        <span class="tag"><?= htmlspecialchars($row['nama_kategori']) ?></span>
                        <h3><?= htmlspecialchars($row['judul_koleksi']) ?></h3>
                        <p><?= htmlspecialchars($deskripsi_ringkas) ?></p>
                        <a class="btn" href="detail.php?id=<?= (int) $row['id_koleksi'] ?>">Detail Koleksi</a>
                        <?php if (adalah_admin()): ?>
                            <div class="aksi-admin">
                                <a class="btn garis" href="edit_koleksi.php?id=<?= (int) $row['id_koleksi'] ?>">Edit</a>
                                <form action="hapus_koleksi.php" method="POST"
                                    onsubmit="return confirm(<?= htmlspecialchars(json_encode('Hapus koleksi "' . $row['judul_koleksi'] . '"? Tindakan ini tidak dapat dibatalkan.'), ENT_QUOTES) ?>);">
                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $row['id_koleksi'] ?>">
                                    <button class="btn bahaya" type="submit">Hapus</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>

        <?php if (!$ada_filter_aktif): ?>
            <div class="tengah-aksi">
                <a class="btn" href="semua_koleksi.php">Lihat Semua Koleksi &rarr;</a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    <?php mysqli_stmt_close($stmt); ?>
</main>

<script>
    function toggleFilter() {
        document.getElementById('panel-filter').classList.toggle('buka');
    }
</script>
<?php include 'layout/footer.php'; ?>