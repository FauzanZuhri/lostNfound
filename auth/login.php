<?php
session_start();
require_once '../includes/koneksi.php';

/**
 * Validasi path redirect internal agar aman dari Open Redirect.
 */
function get_safe_redirect($raw_redirect) {
    $raw_redirect = trim($raw_redirect ?? '');
    if ($raw_redirect === '') {
        return '';
    }
    // Tolak skema URL eksternal, protocol-relative, backslash, atau path traversal
    if (preg_match('#^(https?:)?//#i', $raw_redirect) || str_contains($raw_redirect, '..') || str_contains($raw_redirect, '\\')) {
        return '';
    }
    // Hanya izinkan path relatif ke halaman internal aplikasi
    if (!preg_match('#^(index\.php|pages/[a-zA-Z0-9_\-]+\.php(\?[a-zA-Z0-9_=&%\-]*)?)$#', $raw_redirect)) {
        return '';
    }
    return $raw_redirect;
}

$redirect = get_safe_redirect($_GET['redirect'] ?? $_POST['redirect'] ?? '');
$reason   = trim($_GET['reason'] ?? '');

// Jika sudah login, redirect sesuai target atau peran
if (isset($_SESSION['id_pengguna'])) {
    if ($redirect !== '') {
        header("Location: ../" . $redirect);
    } elseif (($_SESSION['peran'] ?? '') === 'Admin') {
        header("Location: ../admin/index.php");
    } else {
        header("Location: ../index.php");
    }
    exit();
}

$error = '';
$success = '';
$info_notice = '';

if (isset($_GET['registered'])) {
    $success = "Pendaftaran berhasil! Silakan masuk dengan akun Anda.";
}
if ($reason === 'report') {
    $info_notice = "Silakan masuk terlebih dahulu untuk melaporkan barang agar kontak WhatsApp dan status laporan terhubung ke akun Anda.";
} elseif ($reason === 'claim') {
    $info_notice = "Silakan masuk terlebih dahulu untuk mengajukan klaim kepemilikan barang.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = "Silakan masukkan username dan password!";
    } else {
        $stmt = mysqli_prepare($koneksi, "SELECT * FROM pengguna WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
            // Set session
            $_SESSION['id_pengguna'] = $user['id_pengguna'];
            $_SESSION['username']    = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['peran']       = $user['peran'];
            $_SESSION['kontak']      = $user['kontak'];

            if ($redirect !== '') {
                header("Location: ../" . $redirect);
            } elseif ($user['peran'] === 'Admin') {
                header("Location: ../admin/index.php");
            } else {
                header("Location: ../index.php");
            }
            exit();
        } else {
            $error = "Username atau password salah!";
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Lost and Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_web.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <section class="auth-section">
        <h2>Masuk ke Akun</h2>
        <p class="subtitle">Masuk untuk melaporkan barang atau mengajukan klaim barang temuan Anda</p>

        <?php if (!empty($error)): ?>
            <div class="alert-danger">
                <span><?php echo icon('alert', '', 20); ?></span>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert-success">
                <span><?php echo icon('check-circle', '', 20); ?></span>
                <div><?php echo htmlspecialchars($success); ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($info_notice)): ?>
            <div class="alert-info">
                <span><?php echo icon('info', '', 20); ?></span>
                <div><?php echo htmlspecialchars($info_notice); ?></div>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <?php if ($redirect !== ''): ?>
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
            <?php endif; ?>
            <label for="username">Username / NISN</label>
            <input type="text" id="username" name="username" placeholder="Masukkan username Anda..." required autofocus>

            <label for="password">Kata Sandi (Password)</label>
            <input type="password" id="password" name="password" placeholder="Masukkan password Anda..." required>

            <button type="submit" class="btn-accent">Masuk Sekarang</button>
        </form>

        <div style="margin-top: 24px; padding: 14px; background-color: var(--color-bg-base); border-radius: var(--radius-md); font-size: 13px; color: var(--color-text-muted); border: 1px solid var(--color-border);">
            <div style="display: flex; align-items: center; gap: 6px; font-weight: 700; color: var(--color-primary-dark); margin-bottom: 6px;">
                <?php echo icon('info', '', 16); ?> Akun Pengujian Demo:
            </div>
            • Akun Siswa: <code>siswa</code> / <code>siswa123</code><br>
            • Akun Admin: <code>admin</code> / <code>admin123</code>
        </div>

        <div class="auth-footer">
            Belum memiliki akun? <a href="register.php">Daftar akun baru di sini</a>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>
</body>
</html>

