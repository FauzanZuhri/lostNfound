<?php
require_once '../includes/koneksi.php';

// Ambil data kategori dari database
$query_kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporkan Barang - Lost and Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_web.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <section class="report-section">
        <h2>Laporkan Barang</h2>
        <p class="subtitle">
            Isi formulir di bawah ini dengan lengkap untuk melaporkan barang yang hilang atau barang yang Anda temukan di sekolah.
        </p>

        <?php if ($is_logged_in): ?>
            <div class="alert-info">
                <span><?php echo icon('user', '', 18); ?></span>
                <div>
                    Melaporkan sebagai: <strong><?php echo htmlspecialchars($user_name); ?></strong> (<?php echo htmlspecialchars($user_role); ?>)
                </div>
            </div>
        <?php else: ?>
            <div class="alert-warning">
                <span><?php echo icon('info', '', 18); ?></span>
                <div>
                    <em>Anda belum masuk. <a href="../auth/login.php" style="color: var(--color-primary-dark); font-weight: 700; text-decoration: underline;">Masuk sekarang</a> agar laporan ini tercatat di akun Anda dan dapat Anda pantau di dasbor Aktivitas Saya.</em>
                </div>
            </div>
        <?php endif; ?>

        <form action="../actions/process_report.php" method="POST" enctype="multipart/form-data">
            <label for="item_status">Jenis Laporan *</label>
            <select id="item_status" name="item_status" required>
                <option value="">-- Pilih Jenis Laporan --</option>
                <option value="Hilang">Barang Hilang (Saya kehilangan barang)</option>
                <option value="Temuan">Barang Temuan (Saya menemukan barang)</option>
            </select>

            <label for="id_kategori">Kategori Barang *</label>
            <select id="id_kategori" name="id_kategori" required>
                <option value="">-- Pilih Kategori --</option>
                <?php while ($kat = mysqli_fetch_assoc($query_kategori)): ?>
                    <option value="<?php echo $kat['id_kategori']; ?>">
                        <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="item_name">Nama Barang *</label>
            <input
                type="text"
                id="item_name"
                name="item_name"
                placeholder="Contoh: Tempat Pensil Eiger Hitam, Botol Minum Tupperware"
                required
            >

            <label for="item_location">Lokasi Kejadian / Lokasi Penemuan *</label>
            <input
                type="text"
                id="item_location"
                name="item_location"
                placeholder="Contoh: Ruang Kelas X-A, Perpustakaan Lantai 2, Kantin Depan"
                required
            >

            <label for="item_date">Tanggal Kejadian / Ditemukan *</label>
            <input
                type="date"
                id="item_date"
                name="item_date"
                value="<?php echo date('Y-m-d'); ?>"
                required
            >

            <label for="item_description">Deskripsi Lengkap &amp; Ciri-Ciri *</label>
            <textarea
                id="item_description"
                name="item_description"
                placeholder="Jelaskan ciri spesifik barang: warna, merek, stiker, goresan, gantungan kunci, atau ciri khusus lainnya..."
                required
            ></textarea>

            <label for="item_image">Foto Barang (Opsional namun sangat disarankan)</label>
            <div class="upload-dropzone" id="dropzone" onclick="document.getElementById('item_image').click()">
                <input
                    type="file"
                    id="item_image"
                    name="item_image"
                    accept="image/jpeg,image/png,image/webp,image/gif"
                    style="display: none;"
                >
                <div class="upload-dropzone-inner" id="dropzone-prompt">
                    <div class="upload-icon-circle">
                        <?php echo icon('package', '', 22); ?>
                    </div>
                    <div class="upload-title">Klik atau Seret Foto ke Sini</div>
                    <div class="upload-hint">Format didukung: JPG, PNG, WEBP (Maksimal 3MB)</div>
                </div>

                <div class="upload-preview-wrap" id="preview-wrap">
                    <img id="image-preview" src="" alt="Pratinjau Foto">
                    <div class="upload-preview-meta">
                        <span id="preview-filename" style="max-width: 160px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></span>
                        <button type="button" class="btn-remove-preview" id="btn-remove-image">Hapus</button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-accent" style="width: 100%; justify-content: center; padding: 14px; font-size: 15px;">Kirim Laporan Sekarang</button>
        </form>
    </section>

    <script>
    const fileInput = document.getElementById('item_image');
    const dropzone = document.getElementById('dropzone');
    const promptEl = document.getElementById('dropzone-prompt');
    const previewWrap = document.getElementById('preview-wrap');
    const previewImg = document.getElementById('image-preview');
    const filenameEl = document.getElementById('preview-filename');
    const removeBtn = document.getElementById('btn-remove-image');

    fileInput.addEventListener('change', function(e) {
        handleFile(this.files[0]);
    });

    // Drag and drop handler
    ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.add('dragover');
        });
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('dragover');
        });
    });

    dropzone.addEventListener('drop', (e) => {
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            handleFile(files[0]);
        }
    });

    function handleFile(file) {
        if (!file) return;

        // Validasi ukuran (3MB = 3 * 1024 * 1024 bytes)
        if (file.size > 3 * 1024 * 1024) {
            alert('Ukuran file foto terlalu besar! Maksimal ukuran foto adalah 3MB.');
            resetUpload();
            return;
        }

        // Validasi format
        if (!file.type.match('image.*')) {
            alert('File yang dipilih harus berupa gambar (JPG, PNG, atau WEBP)!');
            resetUpload();
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            filenameEl.textContent = file.name;
            promptEl.style.display = 'none';
            previewWrap.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }

    removeBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        resetUpload();
    });

    function resetUpload() {
        fileInput.value = '';
        previewImg.src = '';
        filenameEl.textContent = '';
        previewWrap.style.display = 'none';
        promptEl.style.display = 'flex';
    }
    </script>

    <?php include '../includes/footer.php'; ?>
</body>
</html>

