<?php
/*
 * profil.php : Profil Saya (ubah nama & email) dan Ubah Password.
 * Username tidak dapat diubah. Password tidak pernah ditampilkan.
 */
session_start();
require_once 'service/database.php';
require_once 'service/auth.php';
wajib_login('');

$judul_halaman = 'Profil Saya';
$menu_aktif    = 'profil';
$id_user       = (int) $_SESSION['id_user'];

// Ambil data akun dari database (tanpa kolom password_hash)
$stmt = mysqli_prepare($koneksi, 'SELECT nama, email, username, role, tanggal_daftar FROM anggota WHERE id_anggota = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$akun) {   // akun sudah tidak ada di database
    session_unset();
    session_destroy();
    header('Location: layanan.php?aksi=masuk');
    exit;
}

$galat_profil = [];
$galat_pass   = [];
$nilai = ['nama' => $akun['nama'], 'email' => $akun['email'] ?? ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = $_POST['form'] ?? '';

    if (!csrf_valid($_POST['csrf'] ?? '')) {
        $galat_profil[] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
        $galat_pass     = $galat_profil;
    } elseif ($form === 'profil') {
        // ---------- Simpan perubahan profil ----------
        $nilai['nama']  = trim($_POST['nama'] ?? '');
        $nilai['email'] = strtolower(trim($_POST['email'] ?? ''));

        if (mb_strlen($nilai['nama']) < 3 || mb_strlen($nilai['nama']) > 60) {
            $galat_profil[] = 'Nama lengkap harus 3-60 karakter.';
        }
        if (!filter_var($nilai['email'], FILTER_VALIDATE_EMAIL) || strlen($nilai['email']) > 100) {
            $galat_profil[] = 'Format email tidak valid.';
        }

        if (!$galat_profil) {
            try {
                // Email tidak boleh dipakai akun lain
                $stmt = mysqli_prepare($koneksi, 'SELECT id_anggota FROM anggota WHERE email = ? AND id_anggota <> ? LIMIT 1');
                mysqli_stmt_bind_param($stmt, 'si', $nilai['email'], $id_user);
                mysqli_stmt_execute($stmt);
                $dipakai = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);

                if ($dipakai) {
                    $galat_profil[] = 'Email tersebut sudah dipakai akun lain.';
                } else {
                    $stmt = mysqli_prepare($koneksi, 'UPDATE anggota SET nama = ?, email = ? WHERE id_anggota = ?');
                    mysqli_stmt_bind_param($stmt, 'ssi', $nilai['nama'], $nilai['email'], $id_user);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    $_SESSION['nama']  = $nilai['nama'];
                    $_SESSION['email'] = $nilai['email'];
                    set_flash('ok', 'Profil berhasil diperbarui.');
                    header('Location: profil.php');
                    exit;
                }
            } catch (mysqli_sql_exception $e) {
                error_log('Update profil gagal: ' . $e->getMessage());
                $galat_profil[] = ((int) $e->getCode() === 1062)
                    ? 'Email tersebut sudah dipakai akun lain.'
                    : 'Profil gagal disimpan. Pastikan tugas14_migrasi.sql sudah dijalankan.';
            }
        }
    } elseif ($form === 'password') {
        // ---------- Ubah password ----------
        $lama    = $_POST['password_lama'] ?? '';
        $baru    = $_POST['password_baru'] ?? '';
        $konfirm = $_POST['konfirmasi_baru'] ?? '';

        if ($lama === '' || $baru === '' || $konfirm === '') {
            $galat_pass[] = 'Semua kolom password wajib diisi.';
        } elseif (strlen($baru) < 6) {
            $galat_pass[] = 'Password baru minimal 6 karakter.';
        } elseif ($baru !== $konfirm) {
            $galat_pass[] = 'Konfirmasi password baru tidak cocok.';
        } elseif ($baru === $lama) {
            $galat_pass[] = 'Password baru tidak boleh sama dengan password lama.';
        } else {
            try {
                $stmt = mysqli_prepare($koneksi, 'SELECT password_hash FROM anggota WHERE id_anggota = ? LIMIT 1');
                mysqli_stmt_bind_param($stmt, 'i', $id_user);
                mysqli_stmt_execute($stmt);
                $baris = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);

                if (!$baris || !password_verify($lama, $baris['password_hash'])) {
                    $galat_pass[] = 'Password lama salah.';
                } else {
                    $hash = password_hash($baru, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($koneksi, 'UPDATE anggota SET password_hash = ? WHERE id_anggota = ?');
                    mysqli_stmt_bind_param($stmt, 'si', $hash, $id_user);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    session_regenerate_id(true);
                    set_flash('ok', 'Password berhasil diubah.');
                    header('Location: profil.php');
                    exit;
                }
            } catch (mysqli_sql_exception $e) {
                error_log('Ubah password gagal: ' . $e->getMessage());
                $galat_pass[] = 'Password gagal diubah. Coba lagi.';
            }
        }
    }
}

$flash = ambil_flash();

include 'layout/header.php';
?>
<main>
<p class="krumb"><a href="index.php">Beranda</a> &rsaquo; Profil Saya</p>
<div class="form-wrap lebar">

<?php if ($flash): ?>
<div class="alert <?= htmlspecialchars($flash['tipe']) ?>"><?= htmlspecialchars($flash['pesan']) ?></div>
<?php endif; ?>

<section class="panel">
<h2>Profil Saya</h2>
<table>
<tr><th>Hak akses</th><td><?= $akun['role'] === 'admin' ? 'Admin' : 'Anggota' ?></td></tr>
<tr><th>Terdaftar sejak</th><td><?= htmlspecialchars($akun['tanggal_daftar']) ?></td></tr>
</table>

<?php if ($galat_profil): ?>
<div class="alert err"><strong>Periksa kembali isian Anda:</strong>
<ul><?php foreach ($galat_profil as $g): ?><li><?= htmlspecialchars($g) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form action="profil.php" method="POST">
<input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
<input type="hidden" name="form" value="profil">

<div class="field">
<label for="nama">Nama Lengkap <span class="wajib">*</span></label>
<input id="nama" name="nama" type="text" required minlength="3" maxlength="60" value="<?= htmlspecialchars($nilai['nama']) ?>">
</div>

<div class="field">
<label for="email">Email <span class="wajib">*</span></label>
<input id="email" name="email" type="email" required maxlength="100" value="<?= htmlspecialchars($nilai['email']) ?>">
</div>

<div class="field">
<label for="username">Username</label>
<input id="username" type="text" value="<?= htmlspecialchars($akun['username']) ?>" readonly disabled>
<small>Username tidak dapat diubah.</small>
</div>

<div class="aksi"><button class="btn gelap" type="submit">Simpan Perubahan</button></div>
</form>
</section>

<section class="panel" style="margin-top:20px">
<h2>Ubah Password</h2>

<?php if ($galat_pass): ?>
<div class="alert err"><strong>Password belum diubah:</strong>
<ul><?php foreach ($galat_pass as $g): ?><li><?= htmlspecialchars($g) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form action="profil.php" method="POST" autocomplete="off">
<input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
<input type="hidden" name="form" value="password">

<div class="field">
<label for="password_lama">Password Lama <span class="wajib">*</span></label>
<div style="position: relative; display: flex; align-items: center;">
<input id="password_lama" name="password_lama" type="password" required autocomplete="current-password" style="padding-right: 42px;">
<button type="button" onclick="togglePassword('password_lama', this)" aria-label="Lihat atau sembunyikan password" title="Lihat / Sembunyikan Password" style="position: absolute; right: 10px; background: none; border: none; cursor: pointer; color: var(--jati-gelap); display: flex; align-items: center; padding: 4px;">
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
</button>
</div>
</div>

<div class="field">
<label for="password_baru">Password Baru <span class="wajib">*</span></label>
<div style="position: relative; display: flex; align-items: center;">
<input id="password_baru" name="password_baru" type="password" required minlength="6" autocomplete="new-password" style="padding-right: 42px;">
<button type="button" onclick="togglePassword('password_baru', this)" aria-label="Lihat atau sembunyikan password" title="Lihat / Sembunyikan Password" style="position: absolute; right: 10px; background: none; border: none; cursor: pointer; color: var(--jati-gelap); display: flex; align-items: center; padding: 4px;">
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
</button>
</div>
<small>Minimal 6 karakter.</small>
</div>

<div class="field">
<label for="konfirmasi_baru">Konfirmasi Password Baru <span class="wajib">*</span></label>
<div style="position: relative; display: flex; align-items: center;">
<input id="konfirmasi_baru" name="konfirmasi_baru" type="password" required minlength="6" autocomplete="new-password" style="padding-right: 42px;">
<button type="button" onclick="togglePassword('konfirmasi_baru', this)" aria-label="Lihat atau sembunyikan password" title="Lihat / Sembunyikan Password" style="position: absolute; right: 10px; background: none; border: none; cursor: pointer; color: var(--jati-gelap); display: flex; align-items: center; padding: 4px;">
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
</button>
</div>
</div>

<div class="aksi"><button class="btn gelap" type="submit">Ubah Password</button></div>
</form>
</section>

</div>
</main>
<script>
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
    } else {
        input.type = 'password';
        btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';
    }
}
</script>
<?php include 'layout/footer.php'; ?>