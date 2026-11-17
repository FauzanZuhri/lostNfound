<?php
session_start();
require_once '../includes/koneksi.php';

if (isset($_SESSION['id_pengguna'])) {
    header("Location: ../index.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username     = trim($_POST['username'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $kontak       = trim($_POST['kontak'] ?? '');
    $password     = trim($_POST['password'] ?? '');

    if (empty($username) || empty($nama_lengkap) || empty($kontak) || empty($password)) {
        $error = "Semua kolom wajib diisi!";
    } elseif (strlen($password) < 4) {
        $error = "Password minimal harus 4 karakter!";
    } else {
        // Cek apakah username sudah dipakai
        $stmt_check = mysqli_prepare($koneksi, "SELECT id_pengguna FROM pengguna WHERE username = ?");
        mysqli_stmt_bind_param($stmt_check, "s", $username);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $error = "Username atau NISN sudah terdaftar. Silakan gunakan yang lain!";
        } else {
            // Hash password & simpan
            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
            $peran = "Siswa";

            $stmt_insert = mysqli_prepare($koneksi, "INSERT INTO pengguna (username, password, nama_lengkap, peran, kontak) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_insert, "sssss", $username, $hashed_pass, $nama_lengkap, $peran, $kontak);

            if (mysqli_stmt_execute($stmt_insert)) {
                header("Location: login.php?registered=1");
                exit();
            } else {
                $error = "Pendaftaran gagal: " . mysqli_error($koneksi);
            }
            mysqli_stmt_close($stmt_insert);
        }
        mysqli_stmt_close($stmt_check);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Lost and Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_web.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <section class="auth-section">
        <h2>Daftar Akun Siswa</h2>
        <p class="subtitle">Buat akun untuk melacak laporan Anda dan mengajukan klaim barang di sekolah</p>

        <?php if (!empty($error)): ?>
            <div class="alert-danger">
                <span><?php echo icon('alert', '', 20); ?></span>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <label for="nama_lengkap">Nama Lengkap *</label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Contoh: Muhammad Rayhan" required>

            <label for="username">Username / NISN *</label>
            <input type="text" id="username" name="username" placeholder="Contoh: 12345 atau rayhan" required>

            <label for="kontak">No. WhatsApp / HP Aktif *</label>
            <input type="text" id="kontak" name="kontak" placeholder="Contoh: 081234567890" required>

            <label for="password">Kata Sandi (Password) *</label>
            <input type="password" id="password" name="password" placeholder="Minimal 4 karakter..." required>

            <button type="submit" class="btn-accent">Daftar Akun Baru</button>
        </form>

        <div class="auth-footer">
            Sudah memiliki akun? <a href="login.php">Masuk di sini</a>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>
</body>
</html>

