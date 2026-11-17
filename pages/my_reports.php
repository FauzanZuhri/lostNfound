<?php
session_start();
require_once '../includes/koneksi.php';

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['id_pengguna'];
$user_name = $_SESSION['nama_lengkap'];
$user_role = $_SESSION['peran'];

// 1. Ambil barang yang dilaporkan oleh user ini
$query_my_items = mysqli_query($koneksi, "
    SELECT b.*, k.nama_kategori,
           (SELECT COUNT(*) FROM klaim_barang kb WHERE kb.id_barang = b.id_barang) as total_klaim
    FROM barang b 
    JOIN kategori k ON b.id_kategori = k.id_kategori 
    WHERE b.id_pengguna = $user_id 
    ORDER BY b.id_barang DESC
");

// 2. Ambil pengajuan klaim oleh user ini
$query_my_claims = mysqli_query($koneksi, "
    SELECT kb.*, b.nama_barang, b.jenis_laporan, b.gambar, b.lokasi, b.status as status_barang 
    FROM klaim_barang kb 
    JOIN barang b ON kb.id_barang = b.id_barang 
    WHERE kb.id_pengklaim = $user_id 
    ORDER BY kb.id_klaim DESC
");

// 3. Jika Admin, hitung statistik sekolah
$stat_total_barang = 0;
$stat_total_klaim = 0;
$stat_selesai = 0;
if ($user_role === 'Admin') {
    $r1 = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM barang"));
    $stat_total_barang = $r1 ? $r1['c'] : 0;
    $r2 = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM klaim_barang"));
    $stat_total_klaim = $r2 ? $r2['c'] : 0;
    $r3 = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM barang WHERE status = 'Selesai'"));
    $stat_selesai = $r3 ? $r3['c'] : 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivitas Saya - Lost and Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_web.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container">
        <div class="dashboard-header">
            <h2>Aktivitas Pengguna</h2>
            <div class="dashboard-meta">
                Selamat datang kembali, <strong><?php echo htmlspecialchars($user_name); ?></strong> | 
                Peran: <span class="role-pill" style="background-color: var(--color-primary-subtle); color: var(--color-primary-dark);"><?php echo htmlspecialchars($user_role); ?></span> | 
                Kontak: <?php echo htmlspecialchars($_SESSION['kontak'] ?? '-'); ?>
            </div>
        </div>

        <?php if (isset($_GET['claim_success'])): ?>
            <div class="alert-success">
                <?php echo icon('sparkles', '', 18); ?>
                <div>Pengajuan klaim Anda telah berhasil dikirim! Silakan tunggu verifikasi dari penemu barang atau pihak sekolah.</div>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['resolved'])): ?>
            <div class="alert-success">
                <?php echo icon('check-circle', '', 18); ?>
                <div>Laporan barang berhasil ditandai sebagai <strong>Selesai</strong>. Senang barang Anda telah kembali!</div>
            </div>
        <?php endif; ?>

        <?php if ($user_role === 'Admin'): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo $stat_total_barang; ?></h3>
                    <p>Total Laporan Sekolah</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stat_total_klaim; ?></h3>
                    <p>Total Pengajuan Klaim</p>
                </div>
                <div class="stat-card">
                    <h3 style="color: #28634E;"><?php echo $stat_selesai; ?></h3>
                    <p>Barang Berhasil Kembali</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- 1. BARANG YANG DILAPORKAN OLEH SAYA -->
        <div class="section-box">
            <div class="section-box-header">
                <h3>Barang yang Saya Laporkan</h3>
                <a href="report.php" class="btn-accent" style="padding: 7px 16px; font-size: 13px;">+ Buat Laporan Baru</a>
            </div>

            <?php if (mysqli_num_rows($query_my_items) > 0): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Jenis</th>
                                <th>Tanggal</th>
                                <th>Lokasi</th>
                                <th>Status</th>
                                <th>Klaim Masuk</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($item = mysqli_fetch_assoc($query_my_items)): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($item['nama_barang']); ?></strong><br>
                                        <span class="badge-category" style="font-size: 10px;"><?php echo htmlspecialchars($item['nama_kategori']); ?></span>
                                    </td>
                                    <td>
                                        <?php if ($item['jenis_laporan'] === 'Temuan'): ?>
                                            <span class="status-found">Temuan</span>
                                        <?php else: ?>
                                            <span class="status-lost">Hilang</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 13px;"><?php echo date('d M Y', strtotime($item['tanggal'])); ?></td>
                                    <td style="font-size: 13px;"><?php echo htmlspecialchars($item['lokasi']); ?></td>
                                    <td>
                                        <?php if ($item['status'] === 'Terbuka'): ?>
                                            <span class="status-approved">Terbuka</span>
                                        <?php else: ?>
                                            <span class="status-done">Selesai</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($item['jenis_laporan'] === 'Temuan'): ?>
                                            <span style="background: var(--color-bg-base); padding: 4px 10px; border-radius: var(--radius-full); font-size: 12px; font-weight: 700; border: 1px solid var(--color-border);">
                                                <?php echo $item['total_klaim']; ?> klaim
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--color-text-faint); font-size: 12px;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                            <a href="detail.php?id=<?php echo $item['id_barang']; ?>" class="btn-primary" style="padding: 5px 10px; font-size: 12px;">
                                                Detail →
                                            </a>
                                            <?php if ($item['jenis_laporan'] === 'Hilang' && $item['status'] === 'Terbuka'): ?>
                                                <a href="../actions/selesaikan_laporan.php?id=<?php echo $item['id_barang']; ?>&from=my_reports" 
                                                   onclick="return confirm('Apakah barang ini sudah Anda temukan kembali? Status laporan akan ditandai Selesai.')" 
                                                   class="btn-secondary" 
                                                   style="padding: 5px 10px; font-size: 12px; background-color: #EBF5F0; color: #1E6B47; border: 1px solid #B8E0CD; display: inline-flex; align-items: center; gap: 4px;"
                                                   title="Tandai laporan ini sudah ditemukan">
                                                    <?php echo icon('check', '', 12); ?> Selesai
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state" style="padding: 40px 20px;">
                    <div class="empty-state-icon"><?php echo icon('clipboard', '', 36); ?></div>
                    <h3>Belum Ada Laporan</h3>
                    <p>Anda belum pernah melaporkan barang hilang atau barang temuan.</p>
                    <a href="report.php" class="btn-accent">+ Laporkan Barang Pertama Anda</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. KLAIM YANG DIAJUKAN OLEH SAYA -->
        <div class="section-box">
            <div class="section-box-header">
                <h3>Pengajuan Klaim Kepemilikan Saya</h3>
            </div>

            <?php if (mysqli_num_rows($query_my_claims) > 0): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Barang Temuan</th>
                                <th>Tanggal Klaim</th>
                                <th>Bukti / Catatan Saya</th>
                                <th>Status Klaim</th>
                                <th>Status Barang</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($claim = mysqli_fetch_assoc($query_my_claims)): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($claim['nama_barang']); ?></strong><br>
                                        <span style="font-size: 12px; color: var(--color-text-muted);">Lokasi: <?php echo htmlspecialchars($claim['lokasi']); ?></span>
                                    </td>
                                    <td style="font-size: 13px;"><?php echo date('d M Y', strtotime($claim['tanggal_klaim'])); ?></td>
                                    <td style="font-size: 13px; max-width: 260px;"><?php echo nl2br(htmlspecialchars($claim['catatan'])); ?></td>
                                    <td>
                                        <?php if ($claim['status_klaim'] === 'Pending'): ?>
                                            <span class="status-pending"><?php echo icon('alert', '', 12); ?> Menunggu Verifikasi</span>
                                        <?php elseif ($claim['status_klaim'] === 'Disetujui'): ?>
                                            <span class="status-approved"><?php echo icon('check', '', 12); ?> Disetujui</span>
                                        <?php else: ?>
                                            <span class="status-rejected"><?php echo icon('x', '', 12); ?> Ditolak</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($claim['status_barang'] === 'Terbuka'): ?>
                                            <span class="status-approved">Terbuka</span>
                                        <?php else: ?>
                                            <span class="status-done">Selesai</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="detail.php?id=<?php echo $claim['id_barang']; ?>" class="btn-primary" style="padding: 5px 12px; font-size: 12px;">
                                            Detail →
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state" style="padding: 40px 20px;">
                    <div class="empty-state-icon"><?php echo icon('search', '', 40); ?></div>
                    <h3>Belum Ada Pengajuan Klaim</h3>
                    <p>Anda belum pernah mengajukan klaim untuk barang temuan apapun.</p>
                    <a href="barang_ditemukan.php" class="btn-primary">Lihat Daftar Barang Temuan</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>

