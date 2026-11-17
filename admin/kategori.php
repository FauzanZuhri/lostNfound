<?php
require_once 'auth_check.php';
require_once '../includes/koneksi.php';

$success = '';
$error = '';

if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// 1. Proses Tambah Kategori
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'add') {
    $nama_kategori = trim($_POST['nama_kategori'] ?? '');
    if (empty($nama_kategori)) {
        $_SESSION['flash_error'] = "Nama kategori tidak boleh kosong!";
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO kategori (nama_kategori) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $nama_kategori);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['flash_success'] = "Kategori berhasil ditambahkan!";
        } else {
            $_SESSION['flash_error'] = "Gagal menambahkan kategori: " . mysqli_error($koneksi);
        }
        mysqli_stmt_close($stmt);
    }
    header("Location: kategori.php");
    exit();
}

// 2. Proses Edit Kategori
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id_kategori = intval($_POST['id_kategori'] ?? 0);
    $nama_kategori = trim($_POST['nama_kategori'] ?? '');
    if (empty($nama_kategori) || $id_kategori <= 0) {
        $_SESSION['flash_error'] = "Data kategori tidak valid!";
    } else {
        $stmt = mysqli_prepare($koneksi, "UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?");
        mysqli_stmt_bind_param($stmt, "si", $nama_kategori, $id_kategori);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['flash_success'] = "Nama kategori berhasil diperbarui!";
        } else {
            $_SESSION['flash_error'] = "Gagal memperbarui kategori: " . mysqli_error($koneksi);
        }
        mysqli_stmt_close($stmt);
    }
    header("Location: kategori.php");
    exit();
}

// 3. Proses Hapus Kategori
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id_kategori = intval($_GET['id'] ?? 0);
    // Cek apakah ada barang yang memakai kategori ini
    $check = mysqli_query($koneksi, "SELECT COUNT(*) as c FROM barang WHERE id_kategori = $id_kategori");
    $count = mysqli_fetch_assoc($check)['c'] ?? 0;

    if ($count > 0) {
        $_SESSION['flash_error'] = "Kategori tidak dapat dihapus karena masih digunakan oleh $count laporan barang!";
    } else {
        mysqli_query($koneksi, "DELETE FROM kategori WHERE id_kategori = $id_kategori");
        $_SESSION['flash_success'] = "Kategori berhasil dihapus!";
    }
    header("Location: kategori.php");
    exit();
}

// Ambil daftar kategori beserta jumlah barang
$query_kategori = mysqli_query($koneksi, "
    SELECT k.*, 
           (SELECT COUNT(*) FROM barang b WHERE b.id_kategori = k.id_kategori) as jumlah_barang 
    FROM kategori k 
    ORDER BY k.nama_kategori ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Panel Admin</title>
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
                <h2>Kelola Kategori Barang</h2>
                <span class="admin-badge"><?php echo icon('shield', '', 13); ?> Administrator</span>
            </div>
            <p class="dashboard-meta">Tambah, ubah nama, atau hapus kategori barang di sistem sekolah.</p>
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

        <div style="display: grid; grid-template-columns: 320px 1fr; gap: 24px; align-items: start;">
            <!-- Form Tambah Kategori -->
            <div class="section-box" style="margin-bottom: 0;">
                <h3 style="margin-top: 0; font-size: 18px; color: var(--color-primary-dark); margin-bottom: 16px;">
                    + Tambah Kategori
                </h3>
                <form action="kategori.php" method="POST">
                    <input type="hidden" name="action" value="add">
                    <label for="nama_kategori">Nama Kategori Baru *</label>
                    <input 
                        type="text" 
                        id="nama_kategori" 
                        name="nama_kategori" 
                        placeholder="Contoh: Kunci, Dokumen, Jaket" 
                        required
                    >
                    <button type="submit" class="btn-accent" style="margin-top: 16px;">Simpan Kategori</button>
                </form>
            </div>

            <!-- Tabel Daftar Kategori -->
            <div class="section-box" style="margin-bottom: 0;">
                <div class="section-box-header">
                    <h3>Daftar Kategori Aktif (<?php echo mysqli_num_rows($query_kategori); ?>)</h3>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 60px;">ID</th>
                                <th>Nama Kategori</th>
                                <th style="text-align: center;">Jumlah Barang</th>
                                <th style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($kat = mysqli_fetch_assoc($query_kategori)): ?>
                                <tr>
                                    <td>#<?php echo $kat['id_kategori']; ?></td>
                                    <td>
                                        <form action="kategori.php" method="POST" style="display: flex; gap: 6px; align-items: center;">
                                            <input type="hidden" name="action" value="edit">
                                            <input type="hidden" name="id_kategori" value="<?php echo $kat['id_kategori']; ?>">
                                            <input 
                                                type="text" 
                                                name="nama_kategori" 
                                                value="<?php echo htmlspecialchars($kat['nama_kategori']); ?>" 
                                                required 
                                                style="padding: 6px 10px; font-size: 13px; max-width: 200px;"
                                            >
                                            <button type="submit" class="btn-secondary btn-sm" title="Simpan Perubahan">Ubah</button>
                                        </form>
                                    </td>
                                    <td style="text-align: center;">
                                        <span class="badge-category"><?php echo $kat['jumlah_barang']; ?> barang</span>
                                    </td>
                                    <td style="text-align: right;">
                                        <?php if ($kat['jumlah_barang'] == 0): ?>
                                            <a href="kategori.php?action=delete&id=<?php echo $kat['id_kategori']; ?>" 
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus kategori ini?')" 
                                               class="btn-danger btn-sm">
                                               Hapus
                                            </a>
                                        <?php else: ?>
                                            <button class="btn-secondary btn-sm" disabled style="opacity: 0.5;" title="Kategori ini sedang digunakan oleh laporan barang">
                                                Terkunci
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
