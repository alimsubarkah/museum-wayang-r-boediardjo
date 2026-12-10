<?php
/*
 * tambah_koleksi.php : Formulir entri koleksi (Controller + form View)
 * - Hak akses        : khusus admin (wajib_admin)
 * - Metode POST       : data + upload gambar ditangkap, divalidasi, disanitasi
 * - Prepared statement: kueri INSERT INTO ke tabel koleksi (Model)
 */
session_start();
require_once 'service/database.php';
require_once 'service/auth.php';
wajib_admin($koneksi);   // hanya admin (role dicek ulang dari database)

$judul_halaman = 'Tambah Koleksi';
$menu_aktif    = 'tambah';
$tahun_ini     = (int) date('Y');

// Token CSRF agar formulir tidak dapat dikirim dari situs lain
csrf_token();

// Daftar kategori untuk drop-down (diambil dari tabel kategori)
$daftar_kategori = [];
$hasil_kat = mysqli_query($koneksi, 'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori');
while ($baris = mysqli_fetch_assoc($hasil_kat)) {
    $daftar_kategori[(int) $baris['id_kategori']] = $baris['nama_kategori'];
}

$nilai = ['nomor_inventaris' => '', 'judul_koleksi' => '', 'id_kategori' => '',
          'tahun_perolehan' => '', 'bahan' => '', 'gaya_daerah' => '', 'deskripsi' => '', 'tahukah_kamu' => ''];
$galat  = [];
$sukses = (($_GET['status'] ?? '') === 'ok');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitasi: buang spasi berlebih; keluaran HTML selalu lewat htmlspecialchars()
    foreach ($nilai as $kunci => $v) {
        $nilai[$kunci] = trim($_POST[$kunci] ?? '');
    }
    $nilai['nomor_inventaris'] = strtoupper($nilai['nomor_inventaris']);

    // Validasi server
    if (!csrf_valid($_POST['csrf'] ?? '')) {
        $galat[] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }
    if (!preg_match('/^[A-Z0-9-]{3,20}$/', $nilai['nomor_inventaris'])) {
        $galat[] = 'Nomor inventaris 3-20 karakter: huruf, angka, atau tanda hubung (contoh: WK-016).';
    }
    if (mb_strlen($nilai['judul_koleksi']) < 3 || mb_strlen($nilai['judul_koleksi']) > 150) {
        $galat[] = 'Judul koleksi wajib diisi (3-150 karakter).';
    }
    if (!isset($daftar_kategori[(int) $nilai['id_kategori']])) {
        $galat[] = 'Pilih kategori dari daftar.';
    }
    if (!ctype_digit($nilai['tahun_perolehan']) || (int) $nilai['tahun_perolehan'] < 1901
        || (int) $nilai['tahun_perolehan'] > $tahun_ini) {
        $galat[] = 'Tahun perolehan harus berupa angka antara 1901 dan ' . $tahun_ini . '.';
    }
    if (mb_strlen($nilai['bahan']) > 60 || mb_strlen($nilai['gaya_daerah']) > 60) {
        $galat[] = 'Bahan dan gaya/daerah maksimal 60 karakter.';
    }
    if (mb_strlen($nilai['deskripsi']) > 300) {
        $galat[] = 'Deskripsi maksimal 300 karakter.';
    }
    if (mb_strlen($nilai['tahukah_kamu']) > 1000) {
        $galat[] = 'Teks Tahukah Kamu maksimal 1000 karakter.';
    }

    // Validasi upload gambar (opsional, maksimal 2MB, format JPG/PNG/WEBP)
    $ada_file_upload = isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE;
    $ekstensi_valid  = ['jpg', 'jpeg', 'png', 'webp'];
    $mime_valid      = ['image/jpeg', 'image/png', 'image/webp'];
    $ext_upload      = '';

    if ($ada_file_upload) {
        if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
            $galat[] = 'Gagal mengunggah gambar. Pastikan ukuran file tidak melebihi batas server.';
        } else {
            $ukuran = (int) $_FILES['gambar']['size'];
            $ext_upload = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($_FILES['gambar']['tmp_name']);

            if ($ukuran > 2 * 1024 * 1024) {
                $galat[] = 'Ukuran file gambar maksimal 2 MB.';
            } elseif (!in_array($ext_upload, $ekstensi_valid, true) || !in_array($mime, $mime_valid, true)) {
                $galat[] = 'Format gambar harus JPG, JPEG, PNG, atau WEBP.';
            }
        }
    }

    if (count($galat) === 0) {
        $nama_file_gambar = null;

        // Simpan file gambar ke folder images/ jika admin mengunggah gambar
        if ($ada_file_upload) {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $nilai['judul_koleksi']));
            $slug = trim($slug, '_');
            if ($slug === '') {
                $slug = 'koleksi_' . time();
            }
            $ext_simpan = ($ext_upload === 'jpeg') ? 'jpg' : $ext_upload;
            $nama_file_gambar = $slug . '.' . $ext_simpan;
            $tujuan_upload = __DIR__ . '/images/' . $nama_file_gambar;

            if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $tujuan_upload)) {
                $galat[] = 'Gagal menyimpan file gambar ke folder images/.';
            }
        }
    }

    if (count($galat) === 0) {
        // Cek apakah kolom 'gambar' dan 'tahukah_kamu' sudah ada di tabel koleksi
        $cek_kolom_gambar = mysqli_query($koneksi, "SHOW COLUMNS FROM koleksi LIKE 'gambar'");
        $punya_kolom_gambar = ($cek_kolom_gambar && mysqli_num_rows($cek_kolom_gambar) > 0);

        $cek_kolom_tk = mysqli_query($koneksi, "SHOW COLUMNS FROM koleksi LIKE 'tahukah_kamu'");
        $punya_kolom_tk = ($cek_kolom_tk && mysqli_num_rows($cek_kolom_tk) > 0);

        $id_kat  = (int) $nilai['id_kategori'];
        $tahun   = (int) $nilai['tahun_perolehan'];
        $bahan   = $nilai['bahan'] !== '' ? $nilai['bahan'] : null;
        $gaya    = $nilai['gaya_daerah'] !== '' ? $nilai['gaya_daerah'] : null;
        $desk    = $nilai['deskripsi'] !== '' ? $nilai['deskripsi'] : null;
        $tahukah = $nilai['tahukah_kamu'] !== '' ? $nilai['tahukah_kamu'] : null;

        $kolom_insert = ['nomor_inventaris', 'judul_koleksi', 'id_kategori_fk', 'tahun_perolehan', 'bahan', 'gaya_daerah', 'deskripsi'];
        $tanda_tanya  = ['?', '?', '?', '?', '?', '?', '?'];
        $tipe_bind    = 'ssiisss';
        $param_bind   = [$nilai['nomor_inventaris'], $nilai['judul_koleksi'], $id_kat, $tahun, $bahan, $gaya, $desk];

        if ($punya_kolom_gambar) {
            $kolom_insert[] = 'gambar';
            $tanda_tanya[]  = '?';
            $tipe_bind     .= 's';
            $param_bind[]   = $nama_file_gambar;
        }
        if ($punya_kolom_tk) {
            $kolom_insert[] = 'tahukah_kamu';
            $tanda_tanya[]  = '?';
            $tipe_bind     .= 's';
            $param_bind[]   = $tahukah;
        }

        $sql  = 'INSERT INTO koleksi (' . implode(', ', $kolom_insert) . ') VALUES (' . implode(', ', $tanda_tanya) . ')';
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, $tipe_bind, ...$param_bind);

        try {
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            // Post/Redirect/Get: mencegah data terkirim ganda saat halaman di-refresh
            header('Location: tambah_koleksi.php?status=ok');
            exit;
        } catch (mysqli_sql_exception $e) {
            if ((int) $e->getCode() === 1062) {   // duplikat nomor_inventaris (UNIQUE)
                $galat[] = 'Nomor inventaris ' . $nilai['nomor_inventaris'] . ' sudah terdaftar.';
            } else {
                $galat[] = 'Data gagal disimpan ke basis data.';
            }
        }
    }
}

include 'layout/header.php';
?>
<main>
<p class="krumb"><a href="index.php">Beranda</a> &rsaquo; <a href="katalog.php">Katalog</a> &rsaquo; Tambah Koleksi</p>
<div class="form-wrap lebar">
<section class="panel">
<h2>Tambah Data Koleksi</h2>
<p>Isi data koleksi baru. Data tersimpan di tabel <code>koleksi</code> dan langsung tampil di halaman katalog. Kolom bertanda <span class="wajib">*</span> wajib diisi.</p>

<?php if ($sukses): ?>
<div class="alert ok">Koleksi berhasil disimpan. <a href="katalog.php">Lihat di katalog</a>.</div>
<?php endif; ?>
<?php if (count($galat) > 0): ?>
<div class="alert err"><strong>Periksa kembali isian Anda:</strong>
<ul><?php foreach ($galat as $g): ?><li><?= htmlspecialchars($g) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form action="tambah_koleksi.php" method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">

<div class="field">
<label for="nomor_inventaris">Nomor Inventaris <span class="wajib">*</span></label>
<input id="nomor_inventaris" name="nomor_inventaris" type="text" required maxlength="20"
       pattern="[A-Za-z0-9\-]{3,20}" placeholder="Contoh: WK-016"
       value="<?= htmlspecialchars($nilai['nomor_inventaris']) ?>">
<small>Harus unik. Huruf, angka, atau tanda hubung.</small>
</div>

<div class="field">
<label for="judul_koleksi">Judul Koleksi <span class="wajib">*</span></label>
<input id="judul_koleksi" name="judul_koleksi" type="text" required minlength="3" maxlength="150"
       placeholder="Contoh: Wayang Kulit Werkudara" value="<?= htmlspecialchars($nilai['judul_koleksi']) ?>">
</div>

<div class="field">
<label for="id_kategori">Kategori <span class="wajib">*</span></label>
<select id="id_kategori" name="id_kategori" required>
<option value="">-- Pilih kategori --</option>
<?php foreach ($daftar_kategori as $id => $nama): ?>
<option value="<?= $id ?>" <?= (string) $id === $nilai['id_kategori'] ? 'selected' : '' ?>><?= htmlspecialchars($nama) ?></option>
<?php endforeach; ?>
</select>
</div>

<div class="field">
<label for="tahun_perolehan">Tahun Perolehan <span class="wajib">*</span></label>
<input id="tahun_perolehan" name="tahun_perolehan" type="number" required min="1901" max="<?= $tahun_ini ?>"
       placeholder="<?= $tahun_ini ?>" value="<?= htmlspecialchars($nilai['tahun_perolehan']) ?>">
</div>

<div class="field">
<label for="gambar">Gambar Koleksi (opsional)</label>
<input id="gambar" name="gambar" type="file" accept="image/jpeg,image/png,image/webp" onchange="pratinjauGambar(this)">
<small>Format JPG, PNG, atau WEBP (maks. 2 MB). Otomatis tampil di kartu katalog dan detail koleksi.</small>
<div id="wadah-pratinjau" style="display:none; margin-top:10px; padding:10px; background:rgba(252,250,242,.8); border:1px solid var(--emas); border-radius:8px; text-align:center;">
    <img id="img-pratinjau" src="" alt="Pratinjau Gambar" style="max-height:180px; max-width:100%; object-fit:contain; border-radius:6px;">
</div>
</div>

<div class="field">
<label for="bahan">Bahan (opsional)</label>
<input id="bahan" name="bahan" type="text" maxlength="60" placeholder="Contoh: Kulit dan tanduk kerbau"
       value="<?= htmlspecialchars($nilai['bahan']) ?>">
</div>

<div class="field">
<label for="gaya_daerah">Gaya / Daerah (opsional)</label>
<input id="gaya_daerah" name="gaya_daerah" type="text" maxlength="60" placeholder="Contoh: Surakarta / Jawa Tengah"
       value="<?= htmlspecialchars($nilai['gaya_daerah']) ?>">
</div>

<div class="field">
<label for="deskripsi">Deskripsi (opsional)</label>
<textarea id="deskripsi" name="deskripsi" rows="3" maxlength="300"
          placeholder="Deskripsi singkat koleksi untuk kartu katalog (maks. 300 karakter)"><?= htmlspecialchars($nilai['deskripsi']) ?></textarea>
</div>

<div class="field">
<label for="tahukah_kamu">Tahukah Kamu? / Informasi Edukatif (opsional)</label>
<textarea id="tahukah_kamu" name="tahukah_kamu" rows="4" maxlength="1000"
          placeholder="Fakta menarik atau informasi edukatif yang tampil di kotak Tahukah Kamu pada halaman detail koleksi"><?= htmlspecialchars($nilai['tahukah_kamu']) ?></textarea>
<small>Tampil di bagian "TAHUKAH KAMU?" pada halaman Detail Koleksi.</small>
</div>

<div class="aksi">
<button class="btn gelap" type="submit">Simpan Koleksi</button>
<a class="btn garis" href="katalog.php">Batal</a>
</div>
</form>
</section>
</div>
</main>

<script>
function pratinjauGambar(input) {
    const wadah = document.getElementById('wadah-pratinjau');
    const img   = document.getElementById('img-pratinjau');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            wadah.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        wadah.style.display = 'none';
        img.src = '';
    }
}
</script>
<?php include 'layout/footer.php'; ?>