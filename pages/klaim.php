<?php
session_start();
require_once '../includes/koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['id_pengguna'])) {
    $target_id = intval($_GET['id'] ?? 0);
    $redirect_url = $target_id > 0 ? "pages/klaim.php?id=" . $target_id : "index.php";
    header("Location: ../auth/login.php?redirect=" . urlencode($redirect_url) . "&reason=claim");
    exit();
}

$id_barang = intval($_GET['id'] ?? 0);
$id_pengguna = $_SESSION['id_pengguna'];

// Ambil data barang
$query_barang = mysqli_query($koneksi, "
    SELECT b.*, k.nama_kategori, p.nama_lengkap as nama_penemu 
    FROM barang b 
    JOIN kategori k ON b.id_kategori = k.id_kategori 
    JOIN pengguna p ON b.id_pengguna = p.id_pengguna 
    WHERE b.id_barang = $id_barang
");
$barang = mysqli_fetch_assoc($query_barang);

if (!$barang) {
    die("Barang tidak ditemukan.");
}

// Cek apakah barang adalah barang temuan dan status masih Terbuka
if ($barang['jenis_laporan'] !== 'Temuan') {
    die("Hanya barang temuan yang dapat diajukan klaim.");
}

if ($barang['status'] === 'Selesai') {
    die("Barang ini sudah selesai diklaim / diserahkan kepada pemiliknya.");
}

// Cek apakah penemu mencoba mengklaim barang yang dilaporkannya sendiri
if ($barang['id_pengguna'] == $id_pengguna) {
    die("Anda adalah penemu barang ini. Anda tidak dapat mengajukan klaim atas barang yang Anda laporkan sendiri.");
}

// Cek apakah user sudah pernah mengajukan klaim untuk barang ini
$query_cek_klaim = mysqli_query($koneksi, "SELECT * FROM klaim_barang WHERE id_barang = $id_barang AND id_pengklaim = $id_pengguna");
$klaim_sebelumnya = mysqli_fetch_assoc($query_cek_klaim);

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $catatan = trim($_POST['catatan'] ?? '');

    if (empty($catatan)) {
        $error = "Harap berikan penjelasan atau bukti kepemilikan yang valid!";
    } elseif ($klaim_sebelumnya) {
        $error = "Anda sudah pernah mengajukan klaim untuk barang ini!";
    } else {
        $tanggal_klaim = date('Y-m-d');
        $status_klaim = 'Pending';

        $stmt = mysqli_prepare($koneksi, "INSERT INTO klaim_barang (id_barang, id_pengklaim, tanggal_klaim, status_klaim, catatan) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iisss", $id_barang, $id_pengguna, $tanggal_klaim, $status_klaim, $catatan);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: my_reports.php?claim_success=1");
            exit();
        } else {
            $error = "Gagal mengajukan klaim: " . mysqli_error($koneksi);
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
    <title>Ajukan Klaim Barang - Lost and Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_web.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <section class="auth-section" style="max-width: 620px;">
        <h2>Formulir Klaim Kepemilikan</h2>
        <p class="subtitle">Buktikan bahwa barang temuan ini memang benar milik Anda</p>

        <?php if (!empty($error)): ?>
            <div class="alert-danger">
                <span><?php echo icon('alert', '', 20); ?></span>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>

        <?php if ($klaim_sebelumnya): ?>
            <div class="alert-warning">
                <span><?php echo icon('info', '', 20); ?></span>
                <div>
                    <strong>Anda sudah mengajukan klaim untuk barang ini sebelumnya.</strong><br>
                    Status Klaim: <strong><?php echo $klaim_sebelumnya['status_klaim']; ?></strong><br>
                    Tanggal Pengajuan: <?php echo date('d M Y', strtotime($klaim_sebelumnya['tanggal_klaim'])); ?>
                </div>
            </div>
            <div class="btn-group">
                <a href="my_reports.php" class="btn-primary">Lihat di Aktivitas Saya</a>
                <a href="detail.php?id=<?php echo $id_barang; ?>" class="btn-secondary">Kembali ke Detail Barang</a>
            </div>
        <?php else: ?>

            <div style="background-color: var(--color-bg-base); padding: 18px; border-radius: var(--radius-md); margin-bottom: 24px; border: 1px solid var(--color-border);">
                <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--color-text-muted); margin-bottom: 8px;">
                    Barang yang Diklaim:
                </div>
                <div style="font-size: 16px; font-weight: 800; color: var(--color-primary-dark); margin-bottom: 6px;">
                    <?php echo htmlspecialchars($barang['nama_barang']); ?>
                </div>
                <div style="font-size: 13px; color: var(--color-text-muted); display: flex; flex-direction: column; gap: 4px;">
                    <div><strong>Kategori:</strong> <?php echo htmlspecialchars($barang['nama_kategori']); ?></div>
                    <div><strong>Lokasi Ditemukan:</strong> <?php echo htmlspecialchars($barang['lokasi']); ?></div>
                    <div><strong>Tanggal Penemuan:</strong> <?php echo date('d M Y', strtotime($barang['tanggal'])); ?></div>
                </div>
            </div>

            <form action="klaim.php?id=<?php echo $id_barang; ?>" method="POST">
                <label for="catatan">Bukti Kepemilikan &amp; Ciri Rahasia *</label>
                <textarea 
                    id="catatan" 
                    name="catatan" 
                    placeholder="Sebutkan ciri-ciri rahasia atau spesifik yang hanya Anda ketahui untuk membuktikan kepemilikan Anda (contoh: isi di dalam dompet, wallpaper kunci HP, stiker atau goresan tertentu di bagian belakang, dll.)" 
                    required
                ></textarea>

                <div class="alert-info" style="margin-top: 18px; font-size: 13px;">
                    <span><?php echo icon('shield', '', 18); ?></span>
                    <div>
                        <em>Perhatian: Segala bentuk klaim palsu akan ditindaklanjuti sesuai peraturan tata tertib sekolah. Pastikan Anda hanya mengklaim barang yang benar-benar milik Anda.</em>
                    </div>
                </div>

                <button type="submit" class="btn-accent">Kirim Pengajuan Klaim Sekarang</button>
            </form>

            <div style="text-align: center; margin-top: 24px;">
                <a href="detail.php?id=<?php echo $id_barang; ?>" style="color: var(--color-text-muted); font-size: 14px; text-decoration: underline;">
                    ← Batal dan Kembali ke Detail Barang
                </a>
            </div>

        <?php endif; ?>
    </section>

    <?php include '../includes/footer.php'; ?>
</body>
</html>

