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

// 1. Aksi Toggle Status Barang
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status') {
    $id_barang = intval($_GET['id'] ?? 0);
    $status_baru = ($_GET['status'] === 'Selesai') ? 'Selesai' : 'Terbuka';

    $update = mysqli_query($koneksi, "UPDATE barang SET status = '$status_baru' WHERE id_barang = $id_barang");
    if ($update) {
        $_SESSION['flash_success'] = "Status barang #$id_barang berhasil diubah menjadi $status_baru.";
    } else {
        $_SESSION['flash_error'] = "Gagal memperbarui status: " . mysqli_error($koneksi);
    }
    header("Location: barang.php");
    exit();
}

// 2. Aksi Hapus Laporan Barang
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id_barang = intval($_GET['id'] ?? 0);

    // Ambil data gambar untuk dihapus dari disk jika ada
    $q_img = mysqli_query($koneksi, "SELECT gambar FROM barang WHERE id_barang = $id_barang");
    $img_data = mysqli_fetch_assoc($q_img);
    if ($img_data && !empty($img_data['gambar'])) {
        $file_disk = __DIR__ . '/../assets/' . ltrim(str_replace('assets/', '', $img_data['gambar']), '/');
        if (file_exists($file_disk)) {
            @unlink($file_disk);
        }
    }

    // Hapus relasi klaim terlebih dahulu
    mysqli_query($koneksi, "DELETE FROM klaim_barang WHERE id_barang = $id_barang");

    // Hapus barang
    if (mysqli_query($koneksi, "DELETE FROM barang WHERE id_barang = $id_barang")) {
        $_SESSION['flash_success'] = "Laporan barang #$id_barang beserta riwayat klaimnya telah dihapus permanen.";
    } else {
        $_SESSION['flash_error'] = "Gagal menghapus barang: " . mysqli_error($koneksi);
    }
    header("Location: barang.php");
    exit();
}

// Filter & Paginasi
$search = trim($_GET['q'] ?? '');
$filter_jenis = $_GET['jenis'] ?? '';
$filter_status = $_GET['status'] ?? '';

$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$where_clauses = ["1=1"];
if (!empty($search)) {
    $safe_q = mysqli_real_escape_string($koneksi, $search);
    $where_clauses[] = "(b.nama_barang LIKE '%$safe_q%' OR b.lokasi LIKE '%$safe_q%' OR p.nama_lengkap LIKE '%$safe_q%')";
}
if (!empty($filter_jenis)) {
    $safe_j = mysqli_real_escape_string($koneksi, $filter_jenis);
    $where_clauses[] = "b.jenis_laporan = '$safe_j'";
}
if (!empty($filter_status)) {
    $safe_s = mysqli_real_escape_string($koneksi, $filter_status);
    $where_clauses[] = "b.status = '$safe_s'";
}

$where_sql = implode(' AND ', $where_clauses);

// Hitung total data
$total_items = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT COUNT(*) as c 
    FROM barang b 
    JOIN pengguna p ON b.id_pengguna = p.id_pengguna 
    WHERE $where_sql
"))['c'] ?? 0;
$total_pages = ceil($total_items / $limit);

// Ambil data barang
$query_items = mysqli_query($koneksi, "
    SELECT b.*, k.nama_kategori, p.nama_lengkap as nama_pelapor, p.kontak as kontak_pelapor,
           (SELECT COUNT(*) FROM klaim_barang kb WHERE kb.id_barang = b.id_barang) as total_klaim
    FROM barang b 
    JOIN kategori k ON b.id_kategori = k.id_kategori 
    JOIN pengguna p ON b.id_pengguna = p.id_pengguna 
    WHERE $where_sql 
    ORDER BY b.id_barang DESC 
    LIMIT $limit OFFSET $offset
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Semua Barang - Panel Admin</title>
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
                <h2>Kelola Semua Laporan Barang</h2>
                <span class="admin-badge"><?php echo icon('shield', '', 13); ?> Administrator</span>
            </div>
            <p class="dashboard-meta">Pantau seluruh laporan barang, ubah status penyelesaian, atau bersihkan laporan palsu.</p>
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

        <!-- Filter & Search Bar -->
        <div class="section-box" style="padding: 20px; margin-bottom: 24px;">
            <form action="barang.php" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
                <input 
                    type="text" 
                    name="q" 
                    placeholder="Cari nama barang, lokasi, atau nama pelapor..." 
                    value="<?php echo htmlspecialchars($search); ?>"
                    style="flex: 1; min-width: 220px;"
                >
                <select name="jenis" style="width: auto; min-width: 140px;">
                    <option value="">Semua Jenis</option>
                    <option value="Hilang" <?php echo ($filter_jenis === 'Hilang') ? 'selected' : ''; ?>>Barang Hilang</option>
                    <option value="Temuan" <?php echo ($filter_jenis === 'Temuan') ? 'selected' : ''; ?>>Barang Temuan</option>
                </select>
                <select name="status" style="width: auto; min-width: 140px;">
                    <option value="">Semua Status</option>
                    <option value="Terbuka" <?php echo ($filter_status === 'Terbuka') ? 'selected' : ''; ?>>Terbuka</option>
                    <option value="Selesai" <?php echo ($filter_status === 'Selesai') ? 'selected' : ''; ?>>Selesai</option>
                </select>
                <button type="submit" class="btn-primary" style="padding: 11px 18px;">Filter</button>
                <?php if (!empty($search) || !empty($filter_jenis) || !empty($filter_status)): ?>
                    <a href="barang.php" class="btn-reset">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Tabel Barang -->
        <div class="section-box">
            <div class="section-box-header">
                <h3>Total Laporan (<?php echo $total_items; ?>)</h3>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Pelapor</th>
                            <th>Jenis</th>
                            <th>Lokasi &amp; Tanggal</th>
                            <th>Status</th>
                            <th>Klaim</th>
                            <th style="text-align: right;">Aksi Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($query_items) > 0): ?>
                            <?php while ($b = mysqli_fetch_assoc($query_items)): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($b['nama_barang']); ?></strong><br>
                                        <span class="badge-category" style="font-size: 10px;"><?php echo htmlspecialchars($b['nama_kategori']); ?></span>
                                    </td>
                                    <td>
                                        <span style="font-size: 13px; font-weight: 600;"><?php echo htmlspecialchars($b['nama_pelapor']); ?></span><br>
                                        <span style="font-size: 11px; color: var(--color-text-muted);">Kontak: <?php echo htmlspecialchars($b['kontak_pelapor']); ?></span>
                                    </td>
                                    <td>
                                        <?php if ($b['jenis_laporan'] === 'Temuan'): ?>
                                            <span class="status-found" style="font-size: 11px;">Temuan</span>
                                        <?php else: ?>
                                            <span class="status-lost" style="font-size: 11px;">Hilang</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 13px;">
                                        <div style="display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                                            <?php echo icon('pin', '', 13); ?>
                                            <span><?php echo htmlspecialchars($b['lokasi']); ?></span>
                                        </div>
                                        <div style="display: flex; align-items: center; gap: 4px; color: var(--color-text-muted);">
                                            <?php echo icon('calendar', '', 13); ?>
                                            <span><?php echo date('d M Y', strtotime($b['tanggal'])); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($b['status'] === 'Terbuka'): ?>
                                            <span class="status-approved" style="font-size: 11px;">Terbuka</span>
                                        <?php else: ?>
                                            <span class="status-done" style="font-size: 11px;">Selesai</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php if ($b['jenis_laporan'] === 'Temuan'): ?>
                                            <span style="background: var(--color-bg-base); padding: 3px 8px; border-radius: var(--radius-full); font-size: 11px; font-weight: 700;">
                                                <?php echo $b['total_klaim']; ?> klaim
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--color-text-faint); font-size: 12px;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: inline-flex; gap: 6px; align-items: center;">
                                            <a href="../pages/detail.php?id=<?php echo $b['id_barang']; ?>" class="btn-secondary btn-sm" target="_blank" title="Lihat Tampilan Publik">
                                                Detail
                                            </a>

                                            <?php if ($b['status'] === 'Terbuka'): ?>
                                                <a href="barang.php?action=toggle_status&id=<?php echo $b['id_barang']; ?>&status=Selesai" 
                                                   class="btn-primary btn-sm" 
                                                   style="background-color: #28634E;"
                                                   onclick="return confirm('Tandai barang ini sebagai Selesai (sudah kembali ke pemilik)?')">
                                                    Tandai Selesai
                                                </a>
                                            <?php else: ?>
                                                <a href="barang.php?action=toggle_status&id=<?php echo $b['id_barang']; ?>&status=Terbuka" 
                                                   class="btn-secondary btn-sm"
                                                   onclick="return confirm('Buka kembali status laporan barang ini?')">
                                                    Buka Kembali
                                                </a>
                                            <?php endif; ?>

                                            <a href="barang.php?action=delete&id=<?php echo $b['id_barang']; ?>" 
                                               class="btn-danger btn-sm" 
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus laporan ini secara permanen?')">
                                                Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align: center; color: var(--color-text-muted); padding: 30px;">Tidak ada data barang yang sesuai filter.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Paginasi Tabel Barang -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination-wrap" style="margin-bottom: 10px;">
                    <div class="pagination">
                        <?php $params = $_GET; ?>
                        <?php if ($page > 1): ?>
                            <?php $params['page'] = $page - 1; ?>
                            <a href="?<?php echo http_build_query($params); ?>" class="page-link">←</a>
                        <?php else: ?>
                            <span class="page-link disabled">←</span>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php $params['page'] = $i; ?>
                            <a href="?<?php echo http_build_query($params); ?>" class="page-link <?php echo ($i == $page) ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <?php $params['page'] = $page + 1; ?>
                            <a href="?<?php echo http_build_query($params); ?>" class="page-link">→</a>
                        <?php else: ?>
                            <span class="page-link disabled">→</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
