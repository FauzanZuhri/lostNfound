<?php
session_start();
require_once '../includes/koneksi.php';

$item_name = "";
$item_status = "";
$item_location = "";
$item_date = "";
$item_description = "";
$image_path = null;
$kategori_nama = "";
$success = false;
$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Mengambil & sanitasi data dari form
    $item_name = trim($_POST["item_name"] ?? "");
    $item_status = ($_POST["item_status"] === "Temuan") ? "Temuan" : "Hilang";
    $id_kategori = intval($_POST["id_kategori"] ?? 0);
    $item_location = trim($_POST["item_location"] ?? "");
    $item_date = trim($_POST["item_date"] ?? date("Y-m-d"));
    $item_description = trim($_POST["item_description"] ?? "");

    // Cek ID pengguna
    if (isset($_SESSION['id_pengguna'])) {
        $id_pengguna = $_SESSION['id_pengguna'];
    } else {
        $user_res = mysqli_query($koneksi, "SELECT id_pengguna FROM pengguna ORDER BY id_pengguna ASC LIMIT 1");
        $user_row = mysqli_fetch_assoc($user_res);
        $id_pengguna = $user_row ? intval($user_row['id_pengguna']) : 1;
    }

    // 2. Validasi input wajib
    if (empty($item_name) || empty($item_location) || empty($id_kategori)) {
        $error_message = "Harap lengkapi semua kolom yang wajib diisi!";
    } else {

        // 3. Memeriksa dan memproses upload gambar jika ada
        if (isset($_FILES["item_image"]) && $_FILES["item_image"]["error"] == 0) {
            $image_tmp = $_FILES["item_image"]["tmp_name"];
            $image_info = @getimagesize($image_tmp);

            if ($image_info !== false) {
                $mime = $image_info["mime"];
                $allowed_types = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/gif" => "gif",
                    "image/webp" => "webp"
                ];

                if (isset($allowed_types[$mime])) {
                    $folder_system = "../assets/uploads/";
                    if (!is_dir($folder_system)) {
                        mkdir($folder_system, 0755, true);
                    }

                    $extension = $allowed_types[$mime];
                    $image_name = bin2hex(random_bytes(8)) . "." . $extension;
                    $target_file = $folder_system . $image_name;

                    if (move_uploaded_file($image_tmp, $target_file)) {
                        $image_path = "uploads/" . $image_name;
                    }
                }
            }
        }

        // 4. Simpan ke database dengan Prepared Statement
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO barang (id_pengguna, id_kategori, nama_barang, deskripsi, lokasi, jenis_laporan, tanggal, gambar, status) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Terbuka')"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "iissssss",
                $id_pengguna,
                $id_kategori,
                $item_name,
                $item_description,
                $item_location,
                $item_status,
                $item_date,
                $image_path
            );

            if (mysqli_stmt_execute($stmt)) {
                $success = true;
                $inserted_id = mysqli_insert_id($koneksi);

                $kat_res = mysqli_query($koneksi, "SELECT nama_kategori FROM kategori WHERE id_kategori = $id_kategori");
                $kat_row = mysqli_fetch_assoc($kat_res);
                $kategori_nama = $kat_row ? $kat_row['nama_kategori'] : "-";
            } else {
                $error_message = "Gagal menyimpan data ke database: " . mysqli_error($koneksi);
            }
            mysqli_stmt_close($stmt);
        } else {
            $error_message = "Query statement gagal disiapkan: " . mysqli_error($koneksi);
        }
    }
} else {
    header("Location: ../pages/report.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Laporan - Lost and Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_web.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <section class="result-section">
        <?php if ($success): ?>
            <div class="result-card">
                <div style="text-align: center; margin-bottom: 24px;">
                    <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: var(--color-primary-light); color: var(--color-primary-dark); margin-bottom: 8px;">
                        <?php echo icon('check-circle', '', 36); ?>
                    </div>
                    <h2 style="color: var(--color-primary-dark); margin: 8px 0 4px 0; font-size: 24px;">Laporan Berhasil Diterbitkan!</h2>
                    <p style="color: var(--color-text-muted); margin: 0; font-size: 14px;">Laporan barang #<?php echo $inserted_id; ?> telah aktif dan dapat dicari oleh seluruh warga sekolah.</p>
                </div>

                <div class="detail-layout">
                    <?php if (!empty($image_path)): ?>
                        <div class="result-image-box">
                            <img src="<?php echo get_image_url($image_path, '../'); ?>" alt="Foto Barang" class="result-image">
                        </div>
                    <?php else: ?>
                        <div class="item-placeholder-img" style="border-radius: var(--radius-md); min-height: 200px;">
                            <span class="item-placeholder-icon"><?php echo icon('package', '', 40); ?></span>
                            <span>Tidak Ada Foto Barang</span>
                        </div>
                    <?php endif; ?>

                    <div>
                        <table class="result-table">
                            <tr>
                                <th>Jenis Laporan</th>
                                <td>
                                    <?php if ($item_status === "Temuan"): ?>
                                        <span class="status-found">Barang Temuan</span>
                                    <?php else: ?>
                                        <span class="status-lost">Barang Hilang</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Nama Barang</th>
                                <td><strong><?php echo htmlspecialchars($item_name); ?></strong></td>
                            </tr>
                            <tr>
                                <th>Kategori</th>
                                <td><span class="badge-category"><?php echo htmlspecialchars($kategori_nama); ?></span></td>
                            </tr>
                            <tr>
                                <th>Lokasi</th>
                                <td><?php echo htmlspecialchars($item_location); ?></td>
                            </tr>
                            <tr>
                                <th>Tanggal</th>
                                <td><?php echo date('d M Y', strtotime($item_date)); ?></td>
                            </tr>
                            <tr>
                                <th>Deskripsi</th>
                                <td><?php echo nl2br(htmlspecialchars($item_description)); ?></td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td><span class="status-approved">Terbuka (Aktif)</span></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="btn-group" style="margin-top: 30px;">
                    <a href="../pages/detail.php?id=<?php echo $inserted_id; ?>" class="btn-accent">Buka Halaman Detail Barang →</a>
                    <a href="../index.php" class="btn-primary">Kembali ke Beranda</a>
                    <a href="../pages/report.php" class="btn-secondary">Lapor Barang Lain</a>
                </div>
            </div>

        <?php else: ?>
            <div class="result-card" style="text-align: center;">
                <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #FDE8E8; color: var(--color-accent); margin-bottom: 8px;">
                    <?php echo icon('alert', '', 36); ?>
                </div>
                <h2 style="color: var(--color-accent); margin: 10px 0;">Laporan Gagal Disimpan</h2>
                <p style="color: var(--color-text-muted);"><?php echo htmlspecialchars($error_message); ?></p>
                <div class="btn-group" style="margin-top: 20px;">
                    <a href="../pages/report.php" class="btn-accent">Kembali ke Formulir</a>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <?php include '../includes/footer.php'; ?>
</body>
</html>

