<?php
session_start();
require_once '../includes/koneksi.php';

$id = intval($_GET['id'] ?? 0);
$current_user_id = $_SESSION['id_pengguna'] ?? null;
$current_user_role = $_SESSION['peran'] ?? null;

$query = "SELECT b.*, k.nama_kategori, p.nama_lengkap as nama_pelapor, p.kontak 
          FROM barang b 
          JOIN kategori k ON b.id_kategori = k.id_kategori 
          JOIN pengguna p ON b.id_pengguna = p.id_pengguna 
          WHERE b.id_barang = $id";
$result = mysqli_query($koneksi, $query);
$item = mysqli_fetch_assoc($result);

// Cek apakah user saat ini sudah pernah mengklaim barang ini
$user_claim = null;
if ($current_user_id && $item) {
    $q_check = mysqli_query($koneksi, "SELECT * FROM klaim_barang WHERE id_barang = $id AND id_pengklaim = $current_user_id");
    $user_claim = mysqli_fetch_assoc($q_check);
}

// Jika user adalah penemu barang atau admin, ambil semua klaim yang masuk
$all_claims = [];
$is_owner_or_admin = ($current_user_id && $item && ($item['id_pengguna'] == $current_user_id || $current_user_role === 'Admin'));

if ($is_owner_or_admin) {
    $q_all = mysqli_query($koneksi, "
        SELECT kb.*, p.nama_lengkap as nama_pengklaim, p.kontak as kontak_pengklaim 
        FROM klaim_barang kb 
        JOIN pengguna p ON kb.id_pengklaim = p.id_pengguna 
        WHERE kb.id_barang = $id 
        ORDER BY kb.tanggal_klaim DESC, kb.id_klaim DESC
    ");
    while ($row = mysqli_fetch_assoc($q_all)) {
        $all_claims[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $item ? htmlspecialchars($item['nama_barang']) : 'Barang Tidak Ditemukan'; ?> - Lost and Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_web.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <section class="result-section">
        <?php if (isset($_GET['approved'])): ?>
            <div class="alert-success">
                <span><?php echo icon('check-circle', '', 20); ?></span>
                <div>Klaim berhasil disetujui! Status barang kini telah ditandai sebagai <strong>Selesai</strong>.</div>
            </div>
        <?php elseif (isset($_GET['rejected'])): ?>
            <div class="alert-danger">
                <span><?php echo icon('info', '', 20); ?></span>
                <div>Klaim telah berhasil ditolak.</div>
            </div>
        <?php elseif (isset($_GET['resolved'])): ?>
            <div class="alert-success">
                <span><?php echo icon('check-circle', '', 20); ?></span>
                <div>Laporan berhasil diperbarui! Status barang kini telah ditandai sebagai <strong>Selesai</strong>.</div>
            </div>
        <?php endif; ?>

        <?php if ($item): ?>
            <div class="result-card">
                <div class="detail-layout">
                    <!-- Sisi Kiri: Gambar -->
                    <div>
                        <div class="result-image-box">
                            <?php 
                            $img_url = get_image_url($item['gambar'], '../');
                            $disk_path = __DIR__ . '/../assets/' . ltrim(str_replace('assets/', '', $item['gambar']), '/');
                            if (!empty($item['gambar']) && file_exists($disk_path)): 
                            ?>
                                <img src="<?php echo htmlspecialchars($img_url); ?>" alt="<?php echo htmlspecialchars($item['nama_barang']); ?>" class="result-image">
                            <?php else: ?>
                                <div class="item-placeholder-img" style="height: 100%;">
                                    <span class="item-placeholder-icon"><?php echo icon('package', '', 40); ?></span>
                                    <span>Tidak Ada Foto Barang</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div style="margin-top: 18px; text-align: center;">
                            <?php if ($item['status'] === 'Terbuka'): ?>
                                <span class="status-approved" style="font-size: 13px; padding: 5px 14px;">
                                    ● Status: Terbuka (Aktif)
                                </span>
                            <?php else: ?>
                                <span class="status-done" style="font-size: 13px; padding: 5px 14px; display: inline-flex; align-items: center; gap: 6px;">
                                    <?php echo icon('check', '', 14); ?> Status: Selesai (Sudah Dikembalikan)
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Sisi Kanan: Metadata & Informasi -->
                    <div class="detail-content">
                        <div class="badge-row" style="margin-bottom: 8px;">
                            <span class="badge-category"><?php echo htmlspecialchars($item['nama_kategori']); ?></span>
                            <?php if ($item['jenis_laporan'] === "Temuan"): ?>
                                <span class="status-found">Barang Temuan</span>
                            <?php else: ?>
                                <span class="status-lost">Barang Hilang</span>
                            <?php endif; ?>
                        </div>

                        <h3><?php echo htmlspecialchars($item['nama_barang']); ?></h3>

                        <table class="result-table">
                            <tr>
                                <th>Lokasi Kejadian</th>
                                <td><span style="display: inline-flex; align-items: center; gap: 5px;"><?php echo icon('pin', '', 14); ?> <?php echo htmlspecialchars($item['lokasi']); ?></span></td>
                            </tr>
                            <tr>
                                <th>Tanggal Lapor</th>
                                <td><span style="display: inline-flex; align-items: center; gap: 5px;"><?php echo icon('calendar', '', 14); ?> <?php echo date('d F Y', strtotime($item['tanggal'])); ?></span></td>
                            </tr>
                            <tr>
                                <th>Deskripsi &amp; Ciri</th>
                                <td><?php echo nl2br(htmlspecialchars($item['deskripsi'])); ?></td>
                            </tr>
                            <tr>
                                <th>Pelapor</th>
                                <td><span style="display: inline-flex; align-items: center; gap: 5px;"><?php echo icon('user', '', 14); ?> <?php echo htmlspecialchars($item['nama_pelapor']); ?></span></td>
                            </tr>
                            <?php if (!empty($item['kontak'])): ?>
                            <tr>
                                <th>Kontak Pelapor</th>
                                <td>
                                    <?php 
                                    $clean_phone = preg_replace('/[^0-9]/', '', $item['kontak']);
                                    if (str_starts_with($clean_phone, '0')) {
                                        $clean_phone = '62' . substr($clean_phone, 1);
                                    }
                                    ?>
                                    <a href="https://wa.me/<?php echo $clean_phone; ?>?text=Halo,%20saya%20terkait%20laporan%20barang%20<?php echo urlencode($item['nama_barang']); ?>%20di%20Lost%20and%20Found%20Sekolah" 
                                       target="_blank" 
                                       style="color: #1E6B47; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                                        <?php echo icon('whatsapp', '', 16); ?> Hubungi via WhatsApp (<?php echo htmlspecialchars($item['kontak']); ?>)
                                    </a>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </table>

                        <!-- SECTION KLAIM UNTUK BARANG TEMUAN -->
                        <?php if ($item['jenis_laporan'] === 'Temuan'): ?>
                            <div class="claim-box-cta">
                                <h4>Pencocokan &amp; Klaim Kepemilikan</h4>
                                
                                <?php if ($item['status'] === 'Selesai'): ?>
                                    <div class="alert-success" style="margin-bottom: 0;">
                                        <span><?php echo icon('check-circle', '', 20); ?></span>
                                        <div>Barang temuan ini telah berhasil dikembalikan kepada pemilik sahnya.</div>
                                    </div>

                                <?php elseif ($current_user_id && $item['id_pengguna'] == $current_user_id): ?>
                                    <p>
                                        Anda adalah penemu barang ini. Tinjau permohonan klaim dari siswa lain pada tabel di bawah.
                                    </p>

                                <?php elseif ($user_claim): ?>
                                    <div class="alert-info" style="margin-bottom: 0;">
                                        <span><?php echo icon('info', '', 20); ?></span>
                                        <div>
                                            Anda telah mengajukan klaim pada <strong><?php echo date('d M Y', strtotime($user_claim['tanggal_klaim'])); ?></strong>.<br>
                                            Status Pengajuan Anda: 
                                            <?php if ($user_claim['status_klaim'] === 'Pending'): ?>
                                                <span class="status-pending"><?php echo icon('alert', '', 12); ?> Menunggu Verifikasi</span>
                                            <?php elseif ($user_claim['status_klaim'] === 'Disetujui'): ?>
                                                <span class="status-approved"><?php echo icon('check', '', 12); ?> Disetujui</span>
                                            <?php else: ?>
                                                <span class="status-rejected"><?php echo icon('x', '', 12); ?> Ditolak</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                <?php else: ?>
                                    <p>
                                        Merasa barang ini adalah milik Anda yang hilang? Ajukan klaim sekarang dengan menyertakan bukti ciri-ciri khusus.
                                    </p>
                                    <?php if ($current_user_id): ?>
                                        <a href="klaim.php?id=<?php echo $item['id_barang']; ?>" class="btn-accent" style="display: inline-flex; align-items: center; gap: 8px;">
                                            <?php echo icon('plus', '', 16); ?> Ajukan Klaim Kepemilikan Ini
                                        </a>
                                    <?php else: ?>
                                        <a href="../auth/login.php" class="btn-primary">
                                            Masuk untuk Mengajukan Klaim
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <!-- SECTION STATUS UNTUK BARANG HILANG -->
                            <div class="claim-box-cta">
                                <h4>Status Laporan Barang Hilang</h4>
                                <?php if ($item['status'] === 'Selesai'): ?>
                                    <div class="alert-success" style="margin-bottom: 0;">
                                        <span><?php echo icon('check-circle', '', 20); ?></span>
                                        <div>Barang ini telah ditemukan kembali dan laporan telah ditandai <strong>Selesai</strong>.</div>
                                    </div>
                                <?php elseif ($is_owner_or_admin): ?>
                                    <p>Sudah menemukan kembali barang milik Anda ini? Anda dapat menutup laporan ini agar statusnya diperbarui.</p>
                                    <a href="../actions/selesaikan_laporan.php?id=<?php echo $item['id_barang']; ?>&from=detail" 
                                       onclick="return confirm('Apakah barang ini benar sudah Anda temukan kembali? Status laporan akan ditandai Selesai.')" 
                                       class="btn-primary" 
                                       style="background-color: #28634E; display: inline-flex; align-items: center; gap: 6px;">
                                        <?php echo icon('check', '', 14); ?> Tandai Sudah Ditemukan (Selesai)
                                    </a>
                                <?php else: ?>
                                    <div class="alert-info" style="margin-bottom: 0;">
                                        <span><?php echo icon('info', '', 18); ?></span>
                                        <div>Jika Anda menemukan barang ini atau memiliki informasi terkait, silakan hubungi kontak pelapor yang tertera di atas.</div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- SECTION DAFTAR KLAIM MASUK (KHUSUS PENEMU BARANG / ADMIN) -->
                <?php if ($is_owner_or_admin && $item['jenis_laporan'] === 'Temuan'): ?>
                    <div style="margin-top: 40px; padding-top: 24px; border-top: 1px solid var(--color-border);">
                        <h4 style="margin: 0 0 16px 0; font-size: 18px; color: var(--color-primary-dark);">
                            Daftar Pengajuan Klaim Masuk (<?php echo count($all_claims); ?>)
                        </h4>
                        
                        <?php if (count($all_claims) > 0): ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Nama Siswa</th>
                                            <th>Tanggal</th>
                                            <th>Bukti / Ciri Khusus</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($all_claims as $claim): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($claim['nama_pengklaim']); ?></strong><br>
                                                    <?php 
                                                    $wa = preg_replace('/[^0-9]/', '', $claim['kontak_pengklaim']);
                                                    if (str_starts_with($wa, '0')) $wa = '62' . substr($wa, 1);
                                                    ?>
                                                    <a href="https://wa.me/<?php echo $wa; ?>?text=Halo%20<?php echo urlencode($claim['nama_pengklaim']); ?>,%20mengenai%20klaim%20barang%20<?php echo urlencode($item['nama_barang']); ?>" target="_blank" style="font-size: 12px; color: #1E6B47; text-decoration: underline; display: inline-flex; align-items: center; gap: 4px;">
                                                        <?php echo icon('whatsapp', '', 13); ?> WhatsApp
                                                    </a>
                                                </td>
                                                <td style="font-size: 13px;"><?php echo date('d M Y', strtotime($claim['tanggal_klaim'])); ?></td>
                                                <td style="font-size: 13px; max-width: 250px;"><?php echo nl2br(htmlspecialchars($claim['catatan'])); ?></td>
                                                <td>
                                                    <?php if ($claim['status_klaim'] === 'Pending'): ?>
                                                        <span class="status-pending">Pending</span>
                                                    <?php elseif ($claim['status_klaim'] === 'Disetujui'): ?>
                                                        <span class="status-approved">Disetujui</span>
                                                    <?php else: ?>
                                                        <span class="status-rejected">Ditolak</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($claim['status_klaim'] === 'Pending' && $item['status'] === 'Terbuka'): ?>
                                                        <div style="display: flex; gap: 6px;">
                                                            <a href="../actions/proses_klaim.php?action=approve&id_klaim=<?php echo $claim['id_klaim']; ?>&id_barang=<?php echo $id; ?>" 
                                                               onclick="return confirm('Apakah Anda yakin menyetujui klaim ini? Status barang akan otomatis ditandai Selesai.')" 
                                                               class="btn-primary" 
                                                               style="padding: 6px 12px; font-size: 12px; background-color: #28634E;">
                                                               Setujui
                                                            </a>
                                                            <a href="../actions/proses_klaim.php?action=reject&id_klaim=<?php echo $claim['id_klaim']; ?>&id_barang=<?php echo $id; ?>" 
                                                               onclick="return confirm('Apakah Anda yakin menolak klaim ini?')" 
                                                               class="btn-accent" 
                                                               style="padding: 6px 12px; font-size: 12px;">
                                                               Tolak
                                                            </a>
                                                        </div>
                                                    <?php else: ?>
                                                        <span style="color: var(--color-text-faint); font-size: 13px;">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p style="color: var(--color-text-muted); font-size: 14px;">Belum ada siswa yang mengajukan klaim untuk barang temuan ini.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="btn-group" style="margin-top: 35px;">
                    <a href="../index.php" class="btn-secondary">← Kembali ke Beranda</a>
                    <a href="report.php" class="btn-accent">+ Laporkan Barang Lain</a>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon"><?php echo icon('alert', '', 44); ?></div>
                <h3>Barang Tidak Ditemukan</h3>
                <p>Data barang yang Anda cari tidak tersedia atau mungkin telah dihapus dari sistem.</p>
                <div class="btn-group">
                    <a href="../index.php" class="btn-primary">Kembali ke Beranda</a>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <?php include '../includes/footer.php'; ?>
</body>
</html>

