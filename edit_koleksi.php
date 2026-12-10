<?php
/*
 * edit_koleksi.php : Ubah data koleksi (khusus admin)
 * - Hak akses        : wajib_admin (role dicek ulang dari database)
 * - Metode POST      : validasi server + upload gambar (opsional) + prepared statement UPDATE
 */
session_start();
require_once 'service/database.php';
require_once 'service/auth.php';
require_once 'service/gambar_koleksi.php';
wajib_admin($koneksi);

$judul_halaman = 'Edit Koleksi';
$menu_aktif    = 'katalog';
$tahun_ini     = (int) date('Y');
csrf_token();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

// Cek apakah kolom tahukah_kamu dan gambar sudah ada di database
$cek_kolom_tk = mysqli_query($koneksi, "SHOW COLUMNS FROM koleksi LIKE 'tahukah_kamu'");
$punya_kolom_tk = ($cek_kolom_tk && mysqli_num_rows($cek_kolom_tk) > 0);

$cek_kolom_gbr = mysqli_query($koneksi, "SHOW COLUMNS FROM koleksi LIKE 'gambar'");
$punya_kolom_gbr = ($cek_kolom_gbr && mysqli_num_rows($cek_kolom_gbr) > 0);

$kolom_ekstra_sql = ($punya_kolom_tk ? ', tahukah_kamu' : '') . ($punya_kolom_gbr ? ', gambar' : '');

// Ambil data koleksi yang akan diedit
$stmt = mysqli_prepare($koneksi, 'SELECT id_koleksi, nomor_inventaris, judul_koleksi, id_kategori_fk, tahun_perolehan, bahan, gaya_daerah, deskripsi' . $kolom_ekstra_sql . ' FROM koleksi WHERE id_koleksi = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    set_flash('err', 'Koleksi yang akan diedit tidak ditemukan.');
    header('Location: katalog.php');
    exit;
}

// Daftar kategori untuk drop-down
$daftar_kategori = [];
$hasil_kat = mysqli_query($koneksi, 'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori');
while ($baris = mysqli_fetch_assoc($hasil_kat)) {
    $daftar_kategori[(int) $baris['id_kategori']] = $baris['nama_kategori'];
}

$nilai = [
    'nomor_inventaris' => $data['nomor_inventaris'],
    'judul_koleksi'    => $data['judul_koleksi'],
    'id_kategori'      => (string) $data['id_kategori_fk'],
    'tahun_perolehan'  => (string) $data['tahun_perolehan'],
    'bahan'            => (string) ($data['bahan'] ?? ''),
    'gaya_daerah'      => (string) ($data['gaya_daerah'] ?? ''),
    'deskripsi'        => (string) ($data['deskripsi'] ?? ''),
    'tahukah_kamu'     => (string) ($data['tahukah_kamu'] ?? ''),
];
$gambar_lama_db = (string) ($data['gambar'] ?? '');
$src_gambar_saat_ini = ambil_gambar_koleksi($data['judul_koleksi'], $gambar_lama_db);
$galat  = [];
$sukses = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($nilai as $kunci => $v) {
        $nilai[$kunci] = trim($_POST[$kunci] ?? '');
    }
    $nilai['nomor_inventaris'] = strtoupper($nilai['nomor_inventaris']);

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

    // Validasi upload gambar baru (opsional, maksimal 2MB, format JPG/PNG/WEBP)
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

    // Pertahankan nama file gambar lama jika admin tidak mengunggah gambar baru
    $nama_file_gambar = ($gambar_lama_db !== '') ? $gambar_lama_db : null;

    if (count($galat) === 0 && $ada_file_upload) {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $nilai['judul_koleksi']));
        $slug = trim($slug, '_');
        if ($slug === '') {
            $slug = 'koleksi_' . time();
        }
        $ext_simpan = ($ext_upload === 'jpeg') ? 'jpg' : $ext_upload;
        $nama_file_gambar = $slug . '.' . $ext_simpan;
        $tujuan_upload = __DIR__ . '/images/' . $nama_file_gambar;

        if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $tujuan_upload)) {
            $galat[] = 'Gagal menyimpan file gambar baru ke folder images/.';
        }
    }

    if (count($galat) === 0) {
        $id_kat  = (int) $nilai['id_kategori'];
        $tahun   = (int) $nilai['tahun_perolehan'];
        $bahan   = $nilai['bahan'] !== '' ? $nilai['bahan'] : null;
        $gaya    = $nilai['gaya_daerah'] !== '' ? $nilai['gaya_daerah'] : null;
        $desk    = $nilai['deskripsi'] !== '' ? $nilai['deskripsi'] : null;
        $tahukah = $nilai['tahukah_kamu'] !== '' ? $nilai['tahukah_kamu'] : null;

        $kolom_set = [
            'nomor_inventaris = ?',
            'judul_koleksi = ?',
            'id_kategori_fk = ?',
            'tahun_perolehan = ?',
            'bahan = ?',
            'gaya_daerah = ?',
            'deskripsi = ?'
        ];
        $tipe_bind  = 'ssiisss';
        $param_bind = [$nilai['nomor_inventaris'], $nilai['judul_koleksi'], $id_kat, $tahun, $bahan, $gaya, $desk];

        if ($punya_kolom_tk) {
            $kolom_set[]  = 'tahukah_kamu = ?';
            $tipe_bind   .= 's';
            $param_bind[] = $tahukah;
        }
        if ($punya_kolom_gbr) {
            $kolom_set[]  = 'gambar = ?';
            $tipe_bind   .= 's';
            $param_bind[] = $nama_file_gambar;
        }

        $tipe_bind   .= 'i';
        $param_bind[] = $id;

        $sql  = 'UPDATE koleksi SET ' . implode(', ', $kolom_set) . ' WHERE id_koleksi = ?';
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, $tipe_bind, ...$param_bind);

        try {
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('ok', 'Koleksi "' . $nilai['judul_koleksi'] . '" berhasil diperbarui.');
            header('Location: detail.php?id=' . $id);
            exit;
        } catch (mysqli_sql_exception $e) {
            if ((int) $e->getCode() === 1062) {   // duplikat nomor_inventaris (UNIQUE)
                $galat[] = 'Nomor inventaris ' . $nilai['nomor_inventaris'] . ' sudah dipakai koleksi lain.';
            } else {
                $galat[] = 'Data gagal disimpan ke basis data.';
            }
        }
    }
}

include 'layout/header.php';
?>
<main>
<p class="krumb"><a href="index.php">Beranda</a> &rsaquo; <a href="katalog.php">Katalog</a> &rsaquo; Edit Koleksi</p>
<div class="form-wrap lebar">
<section class="panel">
<h2>Edit Data Koleksi</h2>
<p>Ubah data koleksi <strong><?= htmlspecialchars($data['judul_koleksi']) ?></strong>. Kolom bertanda <span class="wajib">*</span> wajib diisi.</p>

<?php if (count($galat) > 0): ?>
<div class="alert err"><strong>Periksa kembali isian Anda:</strong>
<ul><?php foreach ($galat as $g): ?><li><?= htmlspecialchars($g) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form action="edit_koleksi.php?id=<?= $id ?>" method="POST" enctype="multipart/form-data">
<input type="hidden" name="id" value="<?= $id ?>">
<input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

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
<?php foreach ($daftar_kategori as $id_k => $nama): ?>
<option value="<?= $id_k ?>" <?= (string) $id_k === $nilai['id_kategori'] ? 'selected' : '' ?>><?= htmlspecialchars($nama) ?></option>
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
<?php if ($src_gambar_saat_ini !== ''): ?>
<div id="wadah-gambar-lama" style="margin-bottom:10px; padding:10px; background:rgba(252,250,242,.8); border:1px solid var(--emas); border-radius:8px; text-align:center;">
    <img src="<?= htmlspecialchars($src_gambar_saat_ini) ?>" alt="Gambar Saat Ini" style="max-height:180px; max-width:100%; object-fit:contain; border-radius:6px;">
    <div style="margin-top:6px;"><small>Gambar saat ini. Biarkan kosong jika tidak ingin mengganti gambar.</small></div>
</div>
<?php endif; ?>
<input id="gambar" name="gambar" type="file" accept="image/jpeg,image/png,image/webp" onchange="pratinjauGambar(this)">
<small>Format JPG, PNG, atau WEBP (maks. 2 MB). Unggah file baru untuk mengganti gambar koleksi.</small>
<div id="wadah-pratinjau" style="display:none; margin-top:10px; padding:10px; background:rgba(252,250,242,.8); border:1px solid var(--emas); border-radius:8px; text-align:center;">
    <img id="img-pratinjau" src="" alt="Pratinjau Gambar Baru" style="max-height:180px; max-width:100%; object-fit:contain; border-radius:6px;">
    <div style="margin-top:6px;"><small>Pratinjau gambar baru yang akan disimpan.</small></div>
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
<button class="btn gelap" type="submit">Simpan Perubahan</button>
<a class="btn garis" href="detail.php?id=<?= $id ?>">Batal</a>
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