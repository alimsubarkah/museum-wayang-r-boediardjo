<?php
/*
 * formulir.php : Formulir Pengajuan Kunjungan Riset (Terintegrasi MySQL)
 * Menyimpan data ke tabel `pengajuan_riset` dan relasi minat ke tabel `pengajuan_minat`.
 */
session_start();

// Proteksi halaman: pengunjung yang belum login dialihkan ke halaman masuk
if (!isset($_SESSION['username'])) {
    $_SESSION['flash'] = [
        'tipe'  => 'info',
        'pesan' => 'Anda harus login terlebih dahulu untuk mengakses formulir pengajuan kunjungan riset.',
    ];
    $id_tujuan = (int)($_GET['id'] ?? 0);
    $_SESSION['url_tujuan'] = 'formulir.php' . ($id_tujuan > 0 ? '?id=' . $id_tujuan : '');
    header('Location: layanan.php?aksi=masuk');
    exit;
}

$judul_halaman = 'Formulir Riset';
$menu_aktif    = 'formulir';

require_once 'service/database.php';
require_once 'service/auth.php';
csrf_token();

$hari_ini  = date('Y-m-d');
$batas_max = date('Y-m-d', strtotime('+1 year'));

// Pilihan untuk kontrol input
$daftar_kategori = [
    'pelajar'  => 'Pelajar / Mahasiswa',
    'peneliti' => 'Peneliti / Akademisi',
    'umum'     => 'Pengunjung Umum',
];
$daftar_lembaga = [
    'perguruan_tinggi'   => 'Perguruan Tinggi',
    'sekolah'            => 'Sekolah',
    'lembaga_penelitian' => 'Lembaga Penelitian',
    'komunitas_budaya'   => 'Komunitas Budaya / Sanggar',
    'lainnya'            => 'Lainnya',
];
$daftar_minat = [
    'kulit'  => 'Wayang Kulit Purwa',
    'golek'  => 'Wayang Golek',
    'topeng' => 'Topeng',
    'batu'   => 'Wayang Batu',
];

// Ambil pemetaan kode_kategori => id_kategori dari database untuk tabel pengajuan_minat
$peta_id_kategori = [];
$res_kat = mysqli_query($koneksi, 'SELECT id_kategori, kode_kategori FROM kategori');
while ($row_kat = mysqli_fetch_assoc($res_kat)) {
    $peta_id_kategori[$row_kat['kode_kategori']] = (int) $row_kat['id_kategori'];
}

// Nilai awal (auto-fill nama & email dari sesi akun, minat dari detail.php?id=)
$nilai = [
    'nama'      => $_SESSION['nama'] ?? '',
    'email'     => $_SESSION['email'] ?? '',
    'telepon'   => '',
    'tanggal'   => '',
    'kategori'  => '',
    'lembaga'   => '',
    'minat'     => [],
    'keperluan' => '',
    'setuju'    => '',
];

$id_koleksi = (int)($_GET['id'] ?? 0);
if ($id_koleksi > 0) {
    $stmt = mysqli_prepare($koneksi, 'SELECT kategori.kode_kategori FROM koleksi
        JOIN kategori ON koleksi.id_kategori_fk = kategori.id_kategori WHERE koleksi.id_koleksi = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id_koleksi);
    mysqli_stmt_execute($stmt);
    $baris = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($baris && isset($daftar_minat[$baris['kode_kategori']])) {
        $nilai['minat'] = [$baris['kode_kategori']];
    }
}

$galat  = [];
$sukses = (($_GET['status'] ?? '') === 'ok');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nilai['nama']      = trim($_POST['nama'] ?? '');
    $nilai['email']     = trim($_POST['email'] ?? '');
    $nilai['telepon']   = trim($_POST['telepon'] ?? '');
    $nilai['tanggal']   = $_POST['tanggal'] ?? '';
    $nilai['kategori']  = $_POST['kategori'] ?? '';
    $nilai['lembaga']   = $_POST['lembaga'] ?? '';
    $nilai['minat']     = is_array($_POST['minat'] ?? null) ? $_POST['minat'] : [];
    $nilai['keperluan'] = trim($_POST['keperluan'] ?? '');
    $nilai['setuju']    = $_POST['setuju'] ?? '';

    // Validasi sisi server
    if (!csrf_valid($_POST['csrf'] ?? '')) {
        $galat[] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }
    if ($nilai['nama'] === '' || !preg_match("/^[A-Za-z .']{3,60}$/", $nilai['nama'])) {
        $galat[] = 'Nama lengkap wajib diisi (3-60 karakter, hanya huruf, spasi, titik, atau apostrof).';
    }
    if (!filter_var($nilai['email'], FILTER_VALIDATE_EMAIL)) {
        $galat[] = 'Format email tidak valid.';
    }
    if (!preg_match('/^08[0-9]{8,11}$/', $nilai['telepon'])) {
        $galat[] = 'Nomor telepon harus diawali 08 dan terdiri dari 10-13 digit.';
    }
    $tgl = DateTime::createFromFormat('Y-m-d', $nilai['tanggal']);
    if (!$tgl || $tgl->format('Y-m-d') !== $nilai['tanggal']) {
        $galat[] = 'Tanggal kunjungan wajib diisi dengan format yang benar.';
    } elseif ($nilai['tanggal'] < $hari_ini || $nilai['tanggal'] > $batas_max) {
        $galat[] = 'Tanggal kunjungan harus antara hari ini dan satu tahun ke depan.';
    }
    if (!isset($daftar_kategori[$nilai['kategori']])) {
        $galat[] = 'Pilih salah satu kategori pengunjung.';
    }
    if (!isset($daftar_lembaga[$nilai['lembaga']])) {
        $galat[] = 'Pilih asal lembaga dari daftar.';
    }
    $nilai['minat'] = array_values(array_intersect($nilai['minat'], array_keys($daftar_minat)));
    if (count($nilai['minat']) === 0) {
        $galat[] = 'Pilih minimal satu minat koleksi.';
    }
    if (mb_strlen($nilai['keperluan']) > 300) {
        $galat[] = 'Keperluan riset maksimal 300 karakter.';
    }
    if ($nilai['setuju'] !== 'ya') {
        $galat[] = 'Anda harus menyetujui ketentuan kunjungan.';
    }

    if (count($galat) === 0) {
        $id_anggota = isset($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : null;
        $keperluan  = $nilai['keperluan'] !== '' ? $nilai['keperluan'] : null;

        mysqli_begin_transaction($koneksi);
        try {
            // 1. Simpan data utama ke tabel pengajuan_riset
            $sql_riset = 'INSERT INTO pengajuan_riset 
                          (id_anggota, nama, email, telepon, tanggal_kunjungan, kategori_pengunjung, asal_lembaga, keperluan)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
            $stmt_riset = mysqli_prepare($koneksi, $sql_riset);
            mysqli_stmt_bind_param(
                $stmt_riset,
                'isssssss',
                $id_anggota,
                $nilai['nama'],
                $nilai['email'],
                $nilai['telepon'],
                $nilai['tanggal'],
                $nilai['kategori'],
                $nilai['lembaga'],
                $keperluan
            );
            mysqli_stmt_execute($stmt_riset);
            $id_pengajuan_baru = (int) mysqli_insert_id($koneksi);
            mysqli_stmt_close($stmt_riset);

            // 2. Simpan setiap minat kategori ke tabel pengajuan_minat
            $sql_minat  = 'INSERT INTO pengajuan_minat (id_pengajuan, id_kategori) VALUES (?, ?)';
            $stmt_minat = mysqli_prepare($koneksi, $sql_minat);
            foreach ($nilai['minat'] as $kode_minat) {
                if (isset($peta_id_kategori[$kode_minat])) {
                    $id_kat = $peta_id_kategori[$kode_minat];
                    mysqli_stmt_bind_param($stmt_minat, 'ii', $id_pengajuan_baru, $id_kat);
                    mysqli_stmt_execute($stmt_minat);
                }
            }
            mysqli_stmt_close($stmt_minat);

            mysqli_commit($koneksi);

            // Post/Redirect/Get agar tidak terkirim ganda saat halaman di-refresh
            header('Location: formulir.php?status=ok');
            exit;
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($koneksi);
            error_log('Gagal menyimpan pengajuan riset: ' . $e->getMessage());
            $galat[] = 'Terjadi kesalahan saat menyimpan pengajuan ke database: ' . $e->getMessage();
        }
    }
}

include 'layout/header.php';
?>
<main>
<p class="krumb"><a href="index.php">Beranda</a> &rsaquo; Formulir Pengajuan Kunjungan Riset</p>
<div class="form-wrap lebar">
<section class="panel">
<h2>Formulir Pengajuan Kunjungan Riset</h2>
<p>Isi data berikut untuk mengajukan kunjungan riset ke koleksi Museum Wayang R. Boediardjo. Kolom bertanda <span class="wajib">*</span> wajib diisi.</p>

<?php if ($sukses): ?>
<div class="alert ok">Pengajuan berhasil dikirim dan tersimpan di database. Petugas museum akan menghubungi Anda melalui email atau telepon.</div>
<?php endif; ?>
<?php if (count($galat) > 0): ?>
<div class="alert err"><strong>Periksa kembali isian Anda:</strong>
<ul><?php foreach ($galat as $g): ?><li><?= htmlspecialchars($g) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form action="formulir.php" method="POST">
<input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

<!-- 1. Text box -->
<div class="field">
<label for="nama">Nama Lengkap <span class="wajib">*</span></label>
<input id="nama" name="nama" type="text" required minlength="3" maxlength="60"
       pattern="[A-Za-z .']{3,60}" placeholder="Contoh: Alim Rahmad Subarkah"
       title="3-60 karakter: huruf, spasi, titik, atau apostrof" value="<?= htmlspecialchars($nilai['nama']) ?>" autocomplete="name">
<small>Hanya huruf, spasi, titik, atau apostrof.</small>
</div>

<!-- 2. Format-specific text box: email -->
<div class="field">
<label for="email">Email <span class="wajib">*</span></label>
<input id="email" name="email" type="email" required placeholder="nama@contoh.ac.id"
       value="<?= htmlspecialchars($nilai['email']) ?>" autocomplete="email">
</div>

<!-- 2b. Format-specific text box: telepon dengan pattern -->
<div class="field">
<label for="telepon">Nomor Telepon / WhatsApp <span class="wajib">*</span></label>
<input id="telepon" name="telepon" type="tel" required pattern="08[0-9]{8,11}" inputmode="numeric"
       placeholder="081234567890" title="Diawali 08, total 10-13 digit angka"
       value="<?= htmlspecialchars($nilai['telepon']) ?>" autocomplete="tel">
<small>Diawali 08, total 10-13 digit.</small>
</div>

<!-- 2c. Format-specific text box: date -->
<div class="field">
<label for="tanggal">Tanggal Kunjungan <span class="wajib">*</span></label>
<input id="tanggal" name="tanggal" type="date" required min="<?= $hari_ini ?>" max="<?= $batas_max ?>"
       value="<?= htmlspecialchars($nilai['tanggal']) ?>">
<small>Pilih tanggal dari hari ini sampai satu tahun ke depan.</small>
</div>

<!-- 3. Radio button -->
<fieldset class="field">
<legend>Kategori Pengunjung <span class="wajib">*</span></legend>
<div class="opsi">
<?php $n = 0; foreach ($daftar_kategori as $kode => $label): $n++; ?>
<label><input type="radio" name="kategori" value="<?= $kode ?>" <?= $n === 1 ? 'required' : '' ?> <?= $nilai['kategori'] === $kode ? 'checked' : '' ?>> <?= $label ?></label>
<?php endforeach; ?>
</div>
</fieldset>

<!-- 5. Drop-down selection list -->
<div class="field">
<label for="lembaga">Asal Lembaga <span class="wajib">*</span></label>
<select id="lembaga" name="lembaga" required>
<option value="">-- Pilih asal lembaga --</option>
<?php foreach ($daftar_lembaga as $kode => $label): ?>
<option value="<?= $kode ?>" <?= $nilai['lembaga'] === $kode ? 'selected' : '' ?>><?= $label ?></option>
<?php endforeach; ?>
</select>
</div>

<!-- 4. Check box (pilihan jamak) -->
<fieldset class="field">
<legend>Minat Kategori Koleksi <span class="wajib">*</span></legend>
<div class="opsi">
<?php foreach ($daftar_minat as $kode => $label): ?>
<label><input type="checkbox" name="minat[]" value="<?= $kode ?>" <?= in_array($kode, $nilai['minat'], true) ? 'checked' : '' ?>> <?= $label ?></label>
<?php endforeach; ?>
</div>
<small>Pilih minimal satu (dicek ulang di server).</small>
</fieldset>

<!-- Textarea opsional -->
<div class="field">
<label for="keperluan">Keperluan Riset (opsional)</label>
<textarea id="keperluan" name="keperluan" rows="4" maxlength="300" placeholder="Jelaskan singkat topik riset Anda (maks. 300 karakter)"><?= htmlspecialchars($nilai['keperluan']) ?></textarea>
</div>

<!-- Check box tunggal: persetujuan -->
<div class="field">
<div class="opsi"><label><input type="checkbox" name="setuju" value="ya" required <?= $nilai['setuju'] === 'ya' ? 'checked' : '' ?>> Saya menyetujui ketentuan kunjungan dan penggunaan koleksi museum. <span class="wajib">*</span></label></div>
</div>

<!-- 6. Command button -->
<div class="aksi">
<button class="btn gelap" type="submit">Kirim Pengajuan</button>
<button class="btn garis" type="reset">Atur Ulang</button>
</div>
</form>
</section>
</div>
</main>
<?php include 'layout/footer.php'; ?>