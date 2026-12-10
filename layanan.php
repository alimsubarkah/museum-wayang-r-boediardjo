<?php
/*
 * layanan.php : Halaman Masuk (Login) & Daftar Anggota Baru
 *
 * Sumber akun: tabel `anggota` di MySQL, kolom:
 *   id_anggota, nama, email, username, password_hash, tanggal_daftar, masa_berlaku, role
 * Password disimpan dengan password_hash() dan diperiksa dengan password_verify().
 * Role ('admin' / 'anggota') dibaca dari database, tidak ditentukan dari username.
 */
session_start();
require_once 'service/database.php';
require_once 'service/auth.php';

$judul_halaman = 'Layanan Anggota';
$menu_aktif    = 'layanan';

$aksi  = $_GET['aksi'] ?? 'masuk';
$aksi  = in_array($aksi, ['daftar', 'keluar'], true) ? $aksi : 'masuk';
$pesan = '';
$tipe  = 'err';

// Logout lewat layanan.php?aksi=keluar (logout.php juga tersedia)
if ($aksi === 'keluar') {
    header('Location: logout.php');
    exit;
}

// Jika sudah login, tidak perlu membuka halaman masuk/daftar lagi
if (sudah_login()) {
    header('Location: index.php');
    exit;
}

$flash = ambil_flash();   // pesan dari halaman lain (mis. formulir.php); tampil sekali

$pesan_db = 'Terjadi kesalahan pada basis data. Pastikan tugas14_migrasi.sql sudah dijalankan di phpMyAdmin.';

// =========================================================================
// 1. PROSES PENDAFTARAN ANGGOTA BARU
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $aksi === 'daftar') {
    $nama       = trim($_POST['nama'] ?? '');
    $email      = strtolower(trim($_POST['email'] ?? ''));
    $username   = strtolower(trim($_POST['username'] ?? ''));
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($nama === '' || $email === '' || $username === '' || $password === '' || $konfirmasi === '') {
        $pesan = 'Semua kolom wajib diisi.';
    } elseif (mb_strlen($nama) < 3 || mb_strlen($nama) > 60) {
        $pesan = 'Nama lengkap harus 3-60 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $pesan = 'Format alamat email tidak valid.';
    } elseif (!preg_match('/^[a-z0-9_]{4,20}$/', $username)) {
        $pesan = 'Username 4-20 karakter: huruf kecil, angka, atau garis bawah.';
    } elseif (strlen($password) < 6) {
        $pesan = 'Password minimal terdiri dari 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $pesan = 'Konfirmasi password tidak cocok dengan password.';
    } else {
        try {
            // Cek username / email yang sudah dipakai
            $stmt = mysqli_prepare($koneksi, 'SELECT username, email FROM anggota WHERE username = ? OR email = ? LIMIT 1');
            mysqli_stmt_bind_param($stmt, 'ss', $username, $email);
            mysqli_stmt_execute($stmt);
            $ada = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if ($ada) {
                $pesan = (strcasecmp($ada['username'], $username) === 0)
                    ? 'Username sudah digunakan. Silakan pilih username lain.'
                    : 'Email sudah terdaftar. Silakan gunakan email lain.';
            } else {
                // Role SELALU 'anggota' untuk pendaftaran baru (tidak diambil dari formulir)
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO anggota (nama, email, username, password_hash, tanggal_daftar, masa_berlaku, role)
                     VALUES (?, ?, ?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'anggota')"
                );
                mysqli_stmt_bind_param($stmt, 'ssss', $nama, $email, $username, $hash);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $tipe  = 'ok';
                $pesan = 'Pendaftaran berhasil! Silakan masuk menggunakan akun baru Anda.';
                $aksi  = 'masuk';
                $_POST = [];
            }
        } catch (mysqli_sql_exception $e) {
            error_log('Daftar gagal: ' . $e->getMessage());
            $pesan = ((int) $e->getCode() === 1062)
                ? 'Username atau email sudah digunakan.'
                : $pesan_db;
        }
    }
}

// =========================================================================
// 2. PROSES MASUK (LOGIN)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $aksi === 'masuk') {
    $login_user = trim($_POST['username'] ?? '');
    $login_pass = $_POST['password'] ?? '';

    if ($login_user === '' || $login_pass === '') {
        $pesan = 'Username/Email dan Password wajib diisi.';
    } else {
        try {
            $stmt = mysqli_prepare(
                $koneksi,
                'SELECT id_anggota, nama, email, username, password_hash, role
                 FROM anggota WHERE username = ? OR email = ? LIMIT 1'
            );
            mysqli_stmt_bind_param($stmt, 'ss', $login_user, $login_user);
            mysqli_stmt_execute($stmt);
            $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if ($user && password_verify($login_pass, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['id_user']  = (int) $user['id_anggota'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama']     = $user['nama'];
                $_SESSION['email']    = $user['email'] ?? '';
                $_SESSION['role']     = $user['role'];

                // Kembali ke halaman yang dituju sebelum login (hanya formulir.php yang diizinkan)
                $tujuan = $_SESSION['url_tujuan'] ?? '';
                unset($_SESSION['url_tujuan']);
                if (!preg_match('/^formulir\.php(\?id=[0-9]+)?$/', $tujuan)) {
                    $tujuan = 'index.php';
                }
                header('Location: ' . $tujuan);
                exit;
            }
            $pesan = 'Username atau Password salah.';
        } catch (mysqli_sql_exception $e) {
            error_log('Login gagal: ' . $e->getMessage());
            $pesan = $pesan_db;
        }
    }
}

include 'layout/header.php';
?>

<main>
    <div class="panel form-wrap">
        <?php if ($flash): ?>
            <div class="alert <?= htmlspecialchars($flash['tipe']) ?>"><?= htmlspecialchars($flash['pesan']) ?></div>
        <?php endif; ?>
        <?php if ($pesan !== ''): ?>
            <div class="alert <?= htmlspecialchars($tipe) ?>"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <?php if ($aksi === 'daftar'): ?>
            <h2>Daftar Anggota Baru</h2>
            <p style="margin-bottom: 14px; font-size: .92rem;">Buat akun pengunjung untuk layanan museum.</p>

            <form method="POST" action="layanan.php?aksi=daftar">
                <div class="field">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" required value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div style="position: relative; display: flex; align-items: center;">
                        <input type="password" id="password" name="password" minlength="6" required style="padding-right: 42px;">
                        <button type="button" onclick="togglePassword('password', this)" aria-label="Lihat atau sembunyikan password" title="Lihat / Sembunyikan Password" style="position: absolute; right: 10px; background: none; border: none; cursor: pointer; color: var(--jati-gelap); display: flex; align-items: center; padding: 4px;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                    <small>Minimal 6 karakter.</small>
                </div>

                <div class="field">
                    <label for="konfirmasi_password">Konfirmasi Password</label>
                    <div style="position: relative; display: flex; align-items: center;">
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="6" required style="padding-right: 42px;">
                        <button type="button" onclick="togglePassword('konfirmasi_password', this)" aria-label="Lihat atau sembunyikan konfirmasi password" title="Lihat / Sembunyikan Password" style="position: absolute; right: 10px; background: none; border: none; cursor: pointer; color: var(--jati-gelap); display: flex; align-items: center; padding: 4px;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn gelap" style="width: 100%; margin-top: 8px;">Daftar Sekarang</button>
            </form>

            <p style="margin-top: 16px; font-size: .92rem;">Sudah punya akun? <a href="layanan.php?aksi=masuk">Masuk di sini.</a></p>

        <?php else: ?>
            <h2>Masuk Anggota</h2>
            <p style="margin-bottom: 14px; font-size: .92rem;">Masuk menggunakan akun pengunjung museum Anda.</p>

            <form method="POST" action="layanan.php?aksi=masuk">
                <div class="field">
                    <label for="login_username">Username atau Email</label>
                    <input type="text" id="login_username" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>

                <div class="field">
                    <label for="login_password">Password</label>
                    <div style="position: relative; display: flex; align-items: center;">
                        <input type="password" id="login_password" name="password" required style="padding-right: 42px;">
                        <button type="button" onclick="togglePassword('login_password', this)" aria-label="Lihat atau sembunyikan password" title="Lihat / Sembunyikan Password" style="position: absolute; right: 10px; background: none; border: none; cursor: pointer; color: var(--jati-gelap); display: flex; align-items: center; padding: 4px;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn gelap" style="width: 100%; margin-top: 8px;">Masuk</button>
            </form>

            <p style="margin-top: 16px; font-size: .92rem;">Belum punya akun? <a href="layanan.php?aksi=daftar">Daftar di sini.</a></p>
        <?php endif; ?>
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