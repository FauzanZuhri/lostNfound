<?php
require_once 'auth_check.php';
require_once '../includes/koneksi.php';

$success = '';
$error = '';
$current_admin_id = $_SESSION['id_pengguna'];

if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// 1. Aksi Reset Password
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'reset_pass') {
    $id_pengguna = intval($_POST['id_pengguna'] ?? 0);
    $new_pass = trim($_POST['new_password'] ?? '');

    if (empty($new_pass) || strlen($new_pass) < 4) {
        $_SESSION['flash_error'] = "Kata sandi baru minimal harus 4 karakter!";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($koneksi, "UPDATE pengguna SET password = ? WHERE id_pengguna = ?");
        mysqli_stmt_bind_param($stmt, "si", $hashed, $id_pengguna);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['flash_success'] = "Kata sandi pengguna #$id_pengguna berhasil di-reset!";
        } else {
            $_SESSION['flash_error'] = "Gagal me-reset password: " . mysqli_error($koneksi);
        }
        mysqli_stmt_close($stmt);
    }
    header("Location: pengguna.php");
    exit();
}

// 2. Aksi Ubah Peran (Role)
if (isset($_GET['action']) && $_GET['action'] === 'change_role') {
    $id_pengguna = intval($_GET['id'] ?? 0);
    $new_role = $_GET['role'] ?? 'Siswa';
    if (!in_array($new_role, ['Siswa', 'Guru', 'Admin'])) {
        $new_role = 'Siswa';
    }

    if ($id_pengguna === $current_admin_id) {
        $_SESSION['flash_error'] = "Anda tidak dapat mengubah peran akun Anda sendiri!";
    } else {
        mysqli_query($koneksi, "UPDATE pengguna SET peran = '$new_role' WHERE id_pengguna = $id_pengguna");
        $_SESSION['flash_success'] = "Peran akun #$id_pengguna berhasil diubah menjadi $new_role.";
    }
    header("Location: pengguna.php");
    exit();
}

// 3. Aksi Hapus Pengguna
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id_pengguna = intval($_GET['id'] ?? 0);

    if ($id_pengguna === $current_admin_id) {
        $_SESSION['flash_error'] = "Anda tidak dapat menghapus akun Anda sendiri!";
    } else {
        // Hapus barang & klaim yang dibuat oleh user ini
        mysqli_query($koneksi, "DELETE FROM klaim_barang WHERE id_pengklaim = $id_pengguna");
        mysqli_query($koneksi, "DELETE FROM barang WHERE id_pengguna = $id_pengguna");
        mysqli_query($koneksi, "DELETE FROM pengguna WHERE id_pengguna = $id_pengguna");
        $_SESSION['flash_success'] = "Akun pengguna #$id_pengguna beserta seluruh data riwayatnya telah dihapus.";
    }
    header("Location: pengguna.php");
    exit();
}

// Pencarian Pengguna
$search = trim($_GET['q'] ?? '');
$where_search = "1=1";
if (!empty($search)) {
    $safe_q = mysqli_real_escape_string($koneksi, $search);
    $where_search = "(p.nama_lengkap LIKE '%$safe_q%' OR p.username LIKE '%$safe_q%' OR p.kontak LIKE '%$safe_q%')";
}

$query_users = mysqli_query($koneksi, "
    SELECT p.*,
           (SELECT COUNT(*) FROM barang b WHERE b.id_pengguna = p.id_pengguna) as total_lapor,
           (SELECT COUNT(*) FROM klaim_barang kb WHERE kb.id_pengklaim = p.id_pengguna) as total_klaim
    FROM pengguna p 
    WHERE $where_search 
    ORDER BY p.id_pengguna DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - Panel Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_web.css">
</head>
<body>
    <?php include '../includes/admin_navbar.php'; ?>

    <div class="container">
        <div class="dashboard-header">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                <h2>Kelola Pengguna Sekolah</h2>
                <span class="admin-badge"><?php echo icon('shield', '', 13); ?> Administrator</span>
            </div>
            <p class="dashboard-meta">Daftar akun siswa, guru, dan admin. Kelola peran serta reset kata sandi akun.</p>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert-success">
                <?php echo icon('check-circle', '', 18); ?>
                <div><?php echo htmlspecialchars($success); ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert-danger">
                <?php echo icon('alert', '', 18); ?>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>

        <!-- Search Bar Pengguna -->
        <div class="section-box" style="padding: 16px 20px; margin-bottom: 24px;">
            <form action="pengguna.php" method="GET" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <input 
                    type="text" 
                    name="q" 
                    placeholder="Cari nama siswa/guru, username/NISN, atau nomor kontak..." 
                    value="<?php echo htmlspecialchars($search); ?>"
                    style="flex: 1; min-width: 250px;"
                >
                <button type="submit" class="btn-primary" style="padding: 11px 18px;">Cari Akun</button>
                <?php if (!empty($search)): ?>
                    <a href="pengguna.php" class="btn-reset">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="section-box">
            <div class="section-box-header">
                <h3>Daftar Pengguna Terdaftar (<?php echo mysqli_num_rows($query_users); ?>)</h3>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Lengkap</th>
                            <th>Username / NISN</th>
                            <th>Kontak / WhatsApp</th>
                            <th>Peran (Role)</th>
                            <th style="text-align: center;">Aktivitas</th>
                            <th style="text-align: right;">Aksi Akun</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($u = mysqli_fetch_assoc($query_users)): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($u['nama_lengkap']); ?></strong>
                                    <?php if ($u['id_pengguna'] == $current_admin_id): ?>
                                        <span class="badge-category" style="background-color: #FDF3E3; color: #9A5B13; font-size: 10px;">Akun Anda</span>
                                    <?php endif; ?>
                                </td>
                                <td><code><?php echo htmlspecialchars($u['username']); ?></code></td>
                                <td><?php echo htmlspecialchars($u['kontak']); ?></td>
                                <td>
                                    <?php if ($u['id_pengguna'] == $current_admin_id): ?>
                                        <span class="admin-badge">Admin</span>
                                    <?php else: ?>
                                        <select onchange="if(confirm('Ubah peran pengguna ini?')) { window.location.href='pengguna.php?action=change_role&id=<?php echo $u['id_pengguna']; ?>&role=' + this.value; }" style="padding: 4px 8px; font-size: 12px; border-radius: var(--radius-sm); border: 1px solid var(--color-border);">
                                            <option value="Siswa" <?php echo ($u['peran'] === 'Siswa') ? 'selected' : ''; ?>>Siswa</option>
                                            <option value="Guru" <?php echo ($u['peran'] === 'Guru') ? 'selected' : ''; ?>>Guru</option>
                                            <option value="Admin" <?php echo ($u['peran'] === 'Admin') ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center; font-size: 12px; color: var(--color-text-muted);">
                                    <?php echo $u['total_lapor']; ?> lapor | <?php echo $u['total_klaim']; ?> klaim
                                </td>
                                <td style="text-align: right;">
                                    <?php if ($u['id_pengguna'] != $current_admin_id): ?>
                                        <div style="display: inline-flex; gap: 6px; align-items: center;">
                                            <!-- Form Inline Reset Password -->
                                            <form action="pengguna.php" method="POST" style="display: inline-flex; gap: 4px;" onsubmit="return confirm('Reset kata sandi pengguna ini?')">
                                                <input type="hidden" name="action" value="reset_pass">
                                                <input type="hidden" name="id_pengguna" value="<?php echo $u['id_pengguna']; ?>">
                                                <input 
                                                    type="text" 
                                                    name="new_password" 
                                                    placeholder="Pass Baru" 
                                                    required 
                                                    style="width: 90px; padding: 4px 8px; font-size: 12px;"
                                                >
                                                <button type="submit" class="btn-secondary btn-sm" title="Reset Password">Reset</button>
                                            </form>

                                            <a href="pengguna.php?action=delete&id=<?php echo $u['id_pengguna']; ?>" 
                                               class="btn-danger btn-sm" 
                                               onclick="return confirm('Hapus akun ini beserta seluruh laporannya?')">
                                                Hapus
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span style="font-size: 12px; color: var(--color-text-faint);">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
