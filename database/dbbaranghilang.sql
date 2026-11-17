-- 1. Buat Database
CREATE DATABASE IF NOT EXISTS db_barang_hilang;
USE db_barang_hilang;

-- 2. Tabel Pengguna
CREATE TABLE pengguna (
    id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    peran ENUM('Admin', 'Siswa') DEFAULT 'Siswa',
    kontak VARCHAR(20) NOT NULL
);

-- 3. Tabel Kategori Barang
CREATE TABLE kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL
);

-- 4. Tabel Terpadu: Laporan Barang (Hilang & Temuan)
CREATE TABLE barang (
    id_barang INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    id_kategori INT NOT NULL,
    nama_barang VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    lokasi VARCHAR(100) NOT NULL,
    jenis_laporan ENUM('Hilang', 'Temuan') NOT NULL,
    tanggal DATE NOT NULL,
    gambar VARCHAR(255) DEFAULT NULL,
    status ENUM('Terbuka', 'Selesai') DEFAULT 'Terbuka',
    CONSTRAINT fk_barang_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE CASCADE,
    CONSTRAINT fk_barang_kategori FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE CASCADE
);

-- 5. Tabel Klaim Barang
CREATE TABLE klaim_barang (
    id_klaim INT AUTO_INCREMENT PRIMARY KEY,
    id_barang INT NOT NULL,
    id_pengklaim INT NOT NULL,
    tanggal_klaim DATE NOT NULL,
    status_klaim ENUM('Pending', 'Disetujui', 'Ditolak') DEFAULT 'Pending',
    catatan TEXT,
    CONSTRAINT fk_klaim_barang FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE CASCADE,
    CONSTRAINT fk_klaim_pengguna FOREIGN KEY (id_pengklaim) REFERENCES pengguna(id_pengguna) ON DELETE CASCADE
);

-- 6. Data Awal (Kategori & Pengguna Default)
INSERT INTO kategori (nama_kategori) VALUES 
('Elektronik'),
('Pakaian & Aksesoris'),
('Alat Tulis & Buku'),
('Dompet & Tas'),
('Kunci & Kartu'),
('Lain-lain');

-- Password default: admin123 dan siswa123
INSERT INTO pengguna (username, password, nama_lengkap, peran, kontak) VALUES 
('admin', '$2y$10$wO9XQ8LqYI02Vre3.tqL0O/T08.38U3B7gYFw8N6cM37Wl/p74uQG', 'Administrator Sekolah', 'Admin', '081234567890'),
('siswa', '$2y$10$h97i3vN5uDq4GqDcfyqB6OMy1m0K9VdI.Qn8Ea10x1d1i/Nl7M3C2', 'Siswa / Pengguna Umum', 'Siswa', '089876543210');

-- 7. Data Sampel Barang
INSERT INTO barang (id_pengguna, id_kategori, nama_barang, deskripsi, lokasi, jenis_laporan, tanggal, gambar, status) VALUES
(2, 6, 'Water Bottle (Tupperware)', 'Botol minum warna biru tertinggal di atas meja.', 'Classroom X', 'Temuan', CURDATE(), 'images/botol_minum.jpeg', 'Terbuka'),
(2, 4, 'Black Backpack (Tas Hitam)', 'Tas ransel hitam merk Eiger, kondisi masih bagus.', 'School Yard', 'Temuan', CURDATE(), 'images/tas_hitam.jpeg', 'Terbuka'),
(2, 2, 'Black Hoodie', 'Hoodie hitam polos ukuran L tertinggal di kursi.', 'School Hall', 'Temuan', CURDATE(), 'images/hoddie_hitam.jpeg', 'Terbuka'),
(2, 3, 'Pencil Case (Tempat Pensil)', 'Tempat pensil motif kotak-kotak isi pulpen dan penggaris.', 'Library', 'Temuan', CURDATE(), 'images/tempat_pencil.jpeg', 'Terbuka');

