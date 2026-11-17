<?php
require_once 'auth_check.php';
require_once '../includes/koneksi.php';

// Statistik lengkap untuk dashboard
$total_barang = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM barang"))['c'] ?? 0;
$barang_terbuka = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM barang WHERE status = 'Terbuka'"))['c'] ?? 0;
$barang_selesai = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM barang WHERE status = 'Selesai'"))['c'] ?? 0;

$total_klaim = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM klaim_barang"))['c'] ?? 0;
$klaim_pending = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM klaim_barang WHERE status_klaim = 'Pending'"))['c'] ?? 0;

$total_pengguna = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM pengguna WHERE peran != 'Admin'"))['c'] ?? 0;
$total_kategori = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM kategori"))['c'] ?? 0;

// Ambil 5 laporan barang terbaru
$recent_reports = mysqli_query($koneksi, "
    SELECT b.*, k.nama_kategori, p.nama_lengkap 
    FROM barang b 
    JOIN kategori k ON b.id_kategori = k.id_kategori 
    JOIN pengguna p ON b.id_pengguna = p.id_pengguna 
    ORDER BY b.id_barang DESC LIMIT 5
");

// Ambil 5 klaim terbaru
$recent_claims = mysqli_query($koneksi, "
    SELECT kb.*, b.nama_barang, p.nama_lengkap as nama_pengklaim 
    FROM klaim_barang kb 
    JOIN barang b ON kb.id_barang = b.id_barang 
    JOIN pengguna p ON kb.id_pengklaim = p.id_pengguna 
    ORDER BY kb.id_klaim DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - Lost and Found</title>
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
                <h2>Pusat Kendali Admin</h2>
                <span class="admin-badge"><?php echo icon('shield', '', 13); ?> Administrator</span>
            </div>
            <p class="dashboard-meta">
                Kelola kategori barang, awasi seluruh laporan kehilangan &amp; temuan, serta moderasi pengguna sekolah.
            </p>
        </div>

        <!-- Kartu Statistik Utama -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_barang; ?></h3>
                <p>Total Semua Barang</p>
            </div>
            <div class="stat-card">
                <h3 style="color: var(--color-primary);"><?php echo $barang_terbuka; ?></h3>
                <p>Barang Aktif (Terbuka)</p>
            </div>
            <div class="stat-card">
                <h3 style="color: #28634E;"><?php echo $barang_selesai; ?></h3>
                <p>Barang Berhasil Kembali</p>
            </div>
            <div class="stat-card">
                <h3 style="color: var(--color-accent);"><?php echo $klaim_pending; ?></h3>
                <p>Klaim Perlu Verifikasi</p>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; margin-top: 10px;">
            <!-- Tabel Laporan Terbaru -->
            <div class="section-box">
                <div class="section-box-header">
                    <h3>Laporan Barang Terbaru</h3>
                    <a href="barang.php" class="btn-primary btn-sm">Lihat Semua →</a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Jenis</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($recent_reports) > 0): ?>
                                <?php while ($r = mysqli_fetch_assoc($recent_reports)): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($r['nama_barang']); ?></strong><br>
                                            <span style="font-size: 11px; color: var(--color-text-muted);">Oleh: <?php echo htmlspecialchars($r['nama_lengkap']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($r['jenis_laporan'] === 'Temuan'): ?>
                                                <span class="status-found" style="font-size: 10px;">Temuan</span>
                                            <?php else: ?>
                                                <span class="status-lost" style="font-size: 10px;">Hilang</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($r['status'] === 'Terbuka'): ?>
                                                <span class="status-approved" style="font-size: 10px;">Terbuka</span>
                                            <?php else: ?>
                                                <span class="status-done" style="font-size: 10px;">Selesai</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="../pages/detail.php?id=<?php echo $r['id_barang']; ?>" class="btn-primary btn-sm" target="_blank">Lihat</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" style="text-align: center; color: var(--color-text-muted);">Belum ada laporan barang.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tabel Klaim Terbaru -->
            <div class="section-box">
                <div class="section-box-header">
                    <h3>Pengajuan Klaim Terbaru</h3>
                    <a href="klaim.php" class="btn-primary btn-sm">Lihat Semua →</a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Pengklaim</th>
                                <th>Barang</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($recent_claims) > 0): ?>
                                <?php while ($c = mysqli_fetch_assoc($recent_claims)): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($c['nama_pengklaim']); ?></strong><br>
                                            <span style="font-size: 11px; color: var(--color-text-muted);"><?php echo date('d M Y', strtotime($c['tanggal_klaim'])); ?></span>
                                        </td>
                                        <td>
                                            <span style="font-size: 13px; font-weight: 600;"><?php echo htmlspecialchars($c['nama_barang']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($c['status_klaim'] === 'Pending'): ?>
                                                <span class="status-pending" style="font-size: 10px;">Pending</span>
                                            <?php elseif ($c['status_klaim'] === 'Disetujui'): ?>
                                                <span class="status-approved" style="font-size: 10px;">Disetujui</span>
                                            <?php else: ?>
                                                <span class="status-rejected" style="font-size: 10px;">Ditolak</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="../pages/detail.php?id=<?php echo $c['id_barang']; ?>" class="btn-primary btn-sm" target="_blank">Tinjau</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" style="text-align: center; color: var(--color-text-muted);">Belum ada pengajuan klaim.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
