<?php
require_once '../includes/koneksi.php';

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$kategori_filter = isset($_GET['kategori']) ? intval($_GET['kategori']) : 0;
$limit = 8;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$query_kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

// Hitung total data untuk paginasi
$sql_count = "SELECT COUNT(*) as total FROM barang b WHERE b.status = 'Terbuka' AND b.jenis_laporan = 'Temuan' ";
if (!empty($search)) {
    $safe_search = mysqli_real_escape_string($koneksi, $search);
    $sql_count .= "AND (b.nama_barang LIKE '%$safe_search%' OR b.lokasi LIKE '%$safe_search%' OR b.deskripsi LIKE '%$safe_search%') ";
}
if ($kategori_filter > 0) {
    $sql_count .= "AND b.id_kategori = $kategori_filter ";
}
$count_res = mysqli_query($koneksi, $sql_count);
$total_items = mysqli_fetch_assoc($count_res)['total'] ?? 0;
$total_pages = ceil($total_items / $limit);

$sql = "SELECT b.*, k.nama_kategori 
        FROM barang b 
        JOIN kategori k ON b.id_kategori = k.id_kategori 
        WHERE b.status = 'Terbuka' AND b.jenis_laporan = 'Temuan' ";

if (!empty($search)) {
    $safe_search = mysqli_real_escape_string($koneksi, $search);
    $sql .= "AND (b.nama_barang LIKE '%$safe_search%' OR b.lokasi LIKE '%$safe_search%' OR b.deskripsi LIKE '%$safe_search%') ";
}

if ($kategori_filter > 0) {
    $sql .= "AND b.id_kategori = $kategori_filter ";
}

$sql .= "ORDER BY b.tanggal DESC, b.id_barang DESC LIMIT $limit OFFSET $offset";
$result_items = mysqli_query($koneksi, $sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Barang Temuan - Lost and Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_web.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <section class="section-header" style="margin-top: 40px;">
        <h2>Daftar Barang Temuan</h2>
        <p>Berikut adalah barang-barang yang ditemukan di lingkungan sekolah dan sedang menunggu pemilik aslinya untuk mengklaim.</p>
    </section>

    <section class="search-items" style="margin-top: 20px;">
        <form action="barang_ditemukan.php" method="GET" class="search-form-grid">
            <div class="search-input-wrap">
                <input 
                    type="text" 
                    name="q" 
                    placeholder="Cari nama barang temuan atau lokasi penemuan..." 
                    value="<?php echo htmlspecialchars($search); ?>"
                >
            </div>
            <div class="search-select-wrap">
                <select name="kategori">
                    <option value="0">Semua Kategori</option>
                    <?php 
                    mysqli_data_seek($query_kategori, 0);
                    while ($kat = mysqli_fetch_assoc($query_kategori)): 
                    ?>
                        <option value="<?php echo $kat['id_kategori']; ?>" <?php echo ($kategori_filter == $kat['id_kategori']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit">Cari</button>
                <?php if (!empty($search) || $kategori_filter > 0): ?>
                    <a href="barang_ditemukan.php" class="btn-reset">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <div class="item-container">
        <?php if ($result_items && mysqli_num_rows($result_items) > 0): ?>
            <?php while ($item = mysqli_fetch_assoc($result_items)): ?>
                <div class="item-card">
                    <div class="item-media-container">
                        <?php 
                        $img_url = get_image_url($item['gambar'], '../');
                        $disk_path = __DIR__ . '/../assets/' . ltrim(str_replace('assets/', '', $item['gambar']), '/');
                        if (!empty($item['gambar']) && file_exists($disk_path)): 
                        ?>
                            <img src="<?php echo htmlspecialchars($img_url); ?>" alt="<?php echo htmlspecialchars($item['nama_barang']); ?>">
                        <?php else: ?>
                            <div class="item-placeholder-img">
                                <span class="item-placeholder-icon"><?php echo icon('package', '', 32); ?></span>
                                <span>Tidak Ada Foto</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="item-card-body">
                        <div class="badge-row">
                            <span class="badge-category"><?php echo htmlspecialchars($item['nama_kategori']); ?></span>
                            <span class="status-found">Temuan</span>
                        </div>

                        <h3 class="item-title">
                            <?php echo htmlspecialchars($item['nama_barang']); ?>
                        </h3>

                        <div class="item-meta">
                            <div class="item-meta-item">
                                <span class="item-meta-icon"><?php echo icon('pin', '', 14); ?></span>
                                <span>Ditemukan di: <?php echo htmlspecialchars($item['lokasi']); ?></span>
                            </div>
                            <div class="item-meta-item">
                                <span class="item-meta-icon"><?php echo icon('calendar', '', 14); ?></span>
                                <span>Tanggal Temuan: <?php echo date('d M Y', strtotime($item['tanggal'])); ?></span>
                            </div>
                        </div>

                        <div class="item-card-footer">
                            <a href="detail.php?id=<?php echo $item['id_barang']; ?>" class="btn-details">Lihat Detail &amp; Klaim →</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon"><?php echo icon('package', '', 40); ?></div>
                <h3>Tidak Ada Laporan Barang Temuan</h3>
                <p>Saat ini belum ada barang temuan yang aktif sesuai pencarian Anda.</p>
                <a href="report.php" class="btn-accent">+ Laporkan Barang yang Anda Temukan</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($total_pages > 1): ?>
        <div class="pagination-wrap">
            <div class="pagination">
                <?php
                $query_params = $_GET;
                ?>
                <?php if ($page > 1): ?>
                    <?php $query_params['page'] = $page - 1; ?>
                    <a href="?<?php echo http_build_query($query_params); ?>" class="page-link">← Sebelumnya</a>
                <?php else: ?>
                    <span class="page-link disabled">← Sebelumnya</span>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php $query_params['page'] = $i; ?>
                    <a href="?<?php echo http_build_query($query_params); ?>" class="page-link <?php echo ($i == $page) ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <?php $query_params['page'] = $page + 1; ?>
                    <a href="?<?php echo http_build_query($query_params); ?>" class="page-link">Berikutnya →</a>
                <?php else: ?>
                    <span class="page-link disabled">Berikutnya →</span>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php include '../includes/footer.php'; ?>
</body>
</html>

