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

// Aksi Admin pada Klaim
if (isset($_GET['action'])) {
    $id_klaim = intval($_GET['id_klaim'] ?? 0);
    $id_barang = intval($_GET['id_barang'] ?? 0);
    $action = $_GET['action'];

    if ($action === 'approve') {
        mysqli_query($koneksi, "UPDATE klaim_barang SET status_klaim = 'Disetujui' WHERE id_klaim = $id_klaim");
        mysqli_query($koneksi, "UPDATE klaim_barang SET status_klaim = 'Ditolak' WHERE id_barang = $id_barang AND id_klaim != $id_klaim AND status_klaim = 'Pending'");
        mysqli_query($koneksi, "UPDATE barang SET status = 'Selesai' WHERE id_barang = $id_barang");
        $_SESSION['flash_success'] = "Klaim #$id_klaim telah disetujui oleh Admin. Status barang otomatis menjadi Selesai.";
    } elseif ($action === 'reject') {
        mysqli_query($koneksi, "UPDATE klaim_barang SET status_klaim = 'Ditolak' WHERE id_klaim = $id_klaim");
        $_SESSION['flash_success'] = "Klaim #$id_klaim telah ditolak.";
    } elseif ($action === 'delete') {
        mysqli_query($koneksi, "DELETE FROM klaim_barang WHERE id_klaim = $id_klaim");
        $_SESSION['flash_success'] = "Data pengajuan klaim #$id_klaim berhasil dihapus.";
    }
    header("Location: klaim.php" . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
    exit();
}

// Filter Status
$filter_status = $_GET['status'] ?? '';
$where_clause = "1=1";
if (!empty($filter_status)) {
    $safe_st = mysqli_real_escape_string($koneksi, $filter_status);
    $where_clause = "kb.status_klaim = '$safe_st'";
}

$query_claims = mysqli_query($koneksi, "
    SELECT kb.*, b.nama_barang, b.status as status_barang, b.lokasi as lokasi_barang,
           p.nama_lengkap as nama_pengklaim, p.kontak as kontak_pengklaim,
           penemu.nama_lengkap as nama_penemu
    FROM klaim_barang kb 
    JOIN barang b ON kb.id_barang = b.id_barang 
    JOIN pengguna p ON kb.id_pengklaim = p.id_pengguna 
    LEFT JOIN pengguna penemu ON b.id_pengguna = penemu.id_pengguna 
    WHERE $where_clause 
    ORDER BY kb.id_klaim DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Klaim - Panel Admin</title>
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
                <h2>Kelola Pengajuan Klaim</h2>
                <span class="admin-badge"><?php echo icon('shield', '', 13); ?> Administrator</span>
            </div>
            <p class="dashboard-meta">Awasi seluruh klaim barang temuan di sekolah dan selesaikan sengketa kepemilikan.</p>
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

        <!-- Filter Status Klaim -->
        <div class="section-box" style="padding: 16px 20px; margin-bottom: 24px;">
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <span style="font-size: 13px; font-weight: 700; color: var(--color-text-muted);">Filter Status Klaim:</span>
                <a href="klaim.php" class="btn-sm <?php echo empty($filter_status) ? 'btn-primary' : 'btn-secondary'; ?>">Semua</a>
                <a href="klaim.php?status=Pending" class="btn-sm <?php echo ($filter_status === 'Pending') ? 'btn-primary' : 'btn-secondary'; ?>">Pending</a>
                <a href="klaim.php?status=Disetujui" class="btn-sm <?php echo ($filter_status === 'Disetujui') ? 'btn-primary' : 'btn-secondary'; ?>">Disetujui</a>
                <a href="klaim.php?status=Ditolak" class="btn-sm <?php echo ($filter_status === 'Ditolak') ? 'btn-primary' : 'btn-secondary'; ?>">Ditolak</a>
            </div>
        </div>

        <div class="section-box">
            <div class="section-box-header">
                <h3>Daftar Pengajuan Klaim (<?php echo mysqli_num_rows($query_claims); ?>)</h3>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Siswa Pengklaim</th>
                            <th>Barang Temuan</th>
                            <th>Tanggal Klaim</th>
                            <th>Bukti / Ciri Khusus</th>
                            <th>Status Klaim</th>
                            <th style="text-align: right;">Aksi Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($query_claims) > 0): ?>
                            <?php while ($c = mysqli_fetch_assoc($query_claims)): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($c['nama_pengklaim']); ?></strong><br>
                                        <?php 
                                        $wa = preg_replace('/[^0-9]/', '', $c['kontak_pengklaim']);
                                        if (str_starts_with($wa, '0')) $wa = '62' . substr($wa, 1);
                                        ?>
                                        <a href="https://wa.me/<?php echo $wa; ?>?text=Halo%20<?php echo urlencode($c['nama_pengklaim']); ?>,%20mengenai%20klaim%20barang%20<?php echo urlencode($c['nama_barang']); ?>" target="_blank" style="font-size: 12px; color: #1E6B47; text-decoration: underline; display: inline-flex; align-items: center; gap: 4px;">
                                            <?php echo icon('whatsapp', '', 12); ?> WA (<?php echo htmlspecialchars($c['kontak_pengklaim']); ?>)
                                        </a>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($c['nama_barang']); ?></strong><br>
                                        <span style="font-size: 11px; color: var(--color-text-muted);">Penemu: <?php echo htmlspecialchars($c['nama_penemu'] ?? '-'); ?></span><br>
                                        <a href="../pages/detail.php?id=<?php echo $c['id_barang']; ?>" target="_blank" style="font-size: 11px; color: var(--color-primary); text-decoration: underline;">
                                            Lihat Barang →
                                        </a>
                                    </td>
                                    <td style="font-size: 13px;">
                                        <div style="display: flex; align-items: center; gap: 4px;">
                                            <?php echo icon('calendar', '', 13); ?>
                                            <span><?php echo date('d M Y', strtotime($c['tanggal_klaim'])); ?></span>
                                        </div>
                                    </td>
                                    <td style="font-size: 13px; max-width: 250px;">
                                        <?php echo nl2br(htmlspecialchars($c['catatan'])); ?>
                                    </td>
                                    <td>
                                        <?php if ($c['status_klaim'] === 'Pending'): ?>
                                            <span class="status-pending" style="font-size: 11px;">Pending</span>
                                        <?php elseif ($c['status_klaim'] === 'Disetujui'): ?>
                                            <span class="status-approved" style="font-size: 11px;">Disetujui</span>
                                        <?php else: ?>
                                            <span class="status-rejected" style="font-size: 11px;">Ditolak</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: inline-flex; gap: 5px;">
                                            <?php if ($c['status_klaim'] === 'Pending' && $c['status_barang'] === 'Terbuka'): ?>
                                                <a href="klaim.php?action=approve&id_klaim=<?php echo $c['id_klaim']; ?>&id_barang=<?php echo $c['id_barang']; ?>" 
                                                   class="btn-primary btn-sm"
                                                   style="background-color: #28634E;"
                                                   onclick="return confirm('Setujui klaim ini? Status barang akan otomatis Selesai.')">
                                                    Setujui
                                                </a>
                                                <a href="klaim.php?action=reject&id_klaim=<?php echo $c['id_klaim']; ?>" 
                                                   class="btn-danger btn-sm"
                                                   onclick="return confirm('Tolak klaim kepemilikan ini?')">
                                                    Tolak
                                                </a>
                                            <?php endif; ?>
                                            <a href="klaim.php?action=delete&id_klaim=<?php echo $c['id_klaim']; ?>" 
                                               class="btn-secondary btn-sm"
                                               onclick="return confirm('Hapus data klaim ini dari riwayat?')">
                                                Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align: center; color: var(--color-text-muted); padding: 30px;">Tidak ada pengajuan klaim yang sesuai filter.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
