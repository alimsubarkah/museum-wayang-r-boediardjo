<?php
/*
 * service/auth.php : Fungsi bantu autentikasi, hak akses (role), CSRF, dan flash message.
 * Dipanggil sesudah session_start() dan service/database.php.
 *
 * Session yang diisi saat login berhasil (layanan.php):
 *   $_SESSION['id_user'], ['username'], ['nama'], ['email'], ['role']
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function sudah_login(): bool
{
    return isset($_SESSION['id_user'], $_SESSION['username']);
}

function adalah_admin(): bool
{
    return sudah_login() && ($_SESSION['role'] ?? '') === 'admin';
}

/* ----- Flash message: tampil sekali lalu hilang ----- */
function set_flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambil_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ----- CSRF ----- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_valid($token): bool
{
    return !empty($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
}

/* ----- Pembatasan halaman ----- */
function wajib_login(string $url_tujuan = ''): void
{
    if (!sudah_login()) {
        set_flash('info', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        if ($url_tujuan !== '') {
            $_SESSION['url_tujuan'] = $url_tujuan;
        }
        header('Location: layanan.php?aksi=masuk');
        exit;
    }
}

/*
 * Hanya admin. Role dicek ULANG dari database (bukan hanya dari session),
 * sehingga perubahan role di database langsung berlaku.
 */
function wajib_admin(mysqli $koneksi): void
{
    wajib_login();

    $stmt = mysqli_prepare($koneksi, 'SELECT role FROM anggota WHERE id_anggota = ? LIMIT 1');
    $id = (int) $_SESSION['id_user'];
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $baris = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $role = $baris['role'] ?? 'anggota';
    $_SESSION['role'] = $role;

    if ($role !== 'admin') {
        set_flash('err', 'Akses ditolak. Fitur ini hanya dapat digunakan oleh admin.');
        header('Location: katalog.php');
        exit;
    }
}
