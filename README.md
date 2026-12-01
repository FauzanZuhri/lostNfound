# 🏫 Lost & Found Sekolah

Platform terpadu berbasis web untuk melaporkan, mencari, dan mengklaim barang hilang maupun barang temuan di lingkungan sekolah secara transparan, aman, dan terorganisir.

---

## ✨ Fitur Utama

### 👤 Pengalaman Pengguna (Siswa & Warga Sekolah)
* **Katalog & Pencarian Cepat**: Filter pencarian real-time berdasarkan kata kunci nama barang, lokasi, kategori, serta jenis laporan (*Barang Hilang* atau *Barang Temuan*).
* **Paginasi Teratur**: Menampilkan 8 barang per halaman untuk mempermudah penjelajahan.
* **Formulir Lapor Interaktif**:
  * Area unggah *drag-and-drop*.
  * *Live Image Preview* seketika saat foto dipilih beserta nama file.
  * Validasi otomatis di sisi browser (maksimal 3MB, format JPG/PNG/WEBP).
* **Sistem Klaim Kepemilikan**: Siswa yang merasa memiliki barang temuan dapat mengajukan klaim dengan menyertakan bukti ciri rahasia/khusus.
* **Integrasi WhatsApp Langsung**: Tombol komunikasi langsung ke kontak WhatsApp penemu/pelapor dengan format pesan otomatis.
* **Dasbor Aktivitas Saya**:
  * Pantau status seluruh laporan yang dibuat.
  * Pantau status verifikasi klaim yang diajukan (*Pending*, *Disetujui*, *Ditolak*).
  * **Fitur Self-Service**: Pelapor barang hilang dapat langsung menandai laporannya sebagai **"Selesai / Sudah Ditemukan"** secara mandiri.
* **Dropdown Profil Ringkas**: Navigasi bersih dengan menu profil `[ 🟢 Nama Siswa ▾ ]` yang responsif dan mendukung navigasi keyboard (`Escape` key).

### 🛡️ Portal Khusus Administrator (`/admin`)
* **Bilah Navigasi Terisolasi**: Header bernuansa *dark forest* eksklusif yang memisahkan navigasi admin dari tampilan umum siswa.
* **Dashboard Statistik Real-time**: Ringkasan total barang, barang aktif, barang kembali, dan klaim pending.
* **Badge Notifikasi Klaim**: Indikator counter dinamis pada menu **Kelola Klaim** jika terdapat klaim baru yang menunggu verifikasi.
* **Manajemen Lengkap**:
  * **Kelola Kategori**: Tambah, ubah nama, dan hapus kategori dengan proteksi relasi data barang.
  * **Kelola Semua Barang**: Filter pencarian, tinjau detail, ubah status laporan, dan hapus laporan palsu.
  * **Kelola Klaim**: Selesaikan sengketa kepemilikan dengan menyetujui atau menolak klaim siswa.
  * **Kelola Pengguna**: Moderasi akun, ubah peran (*Siswa* / *Admin*), dan reset kata sandi pengguna.
* **Resiliensi Transaksi (Post-Redirect-Get)**: Menghindari eksekusi database berulang saat halaman di-*refresh*.

### 🎨 Desain UI/UX & Craftsmanship
* **Palet Warna Alami (*Nature-Inspired*)**: *Deep Forest Green* (`#1E4D3B`), *Warm Terracotta* (`#B84A39`), dan *Soft Cream* (`#FAF7F2`).
* **Sistem Ikon Vektor SVG Internal**: Bebas dari emoji default OS dan tanpa ketergantungan CDN eksternal.
* **100% Responsif**: Tata letak adaptif pada layar Ponsel (`< 480px`), Tablet (`< 768px`), hingga Desktop.

---

## 📁 Struktur Direktori

```text
lostNfound/
├── actions/                  # Handler aksi backend & mutasi data
│   ├── process_report.php    # Pemrosesan simpan laporan barang baru & upload foto
│   ├── proses_klaim.php      # Verifikasi persetujuan / penolakan klaim
│   └── selesaikan_laporan.php# Self-service penutupan laporan oleh pelapor
├── admin/                    # Portal manajemen administrator
│   ├── auth_check.php        # Middleware verifikasi hak akses admin
│   ├── index.php             # Dashboard utama & statistik ringkasan
│   ├── barang.php            # Manajemen seluruh laporan barang
│   ├── kategori.php          # Manajemen kategori barang
│   ├── klaim.php             # Verifikasi & penyelesaian klaim masuk
│   └── pengguna.php          # Moderasi akun pengguna & reset password
├── assets/                   # Aset statis & media
│   ├── css/
│   │   └── style_web.css     # Stylesheet utama & responsive breakpoints
│   └── uploads/              # Folder penyimpanan berkas foto barang
├── auth/                     # Autentikasi pengguna
│   ├── login.php             # Halaman masuk (login)
│   ├── register.php          # Halaman pendaftaran akun siswa baru
│   └── logout.php            # Pembersihan sesi autentikasi
├── database/                 # Berkas skema & data awal database
│   └── dbbaranghilang.sql    # Skrip SQL pembuatan tabel dan data demo
├── includes/                 # Komponen modular aplikasi
│   ├── admin_navbar.php      # Header & bilah navigasi eksklusif admin
│   ├── footer.php            # Footer standar situs
│   ├── icons.php             # Generator helper SVG vector icons terpadu
│   ├── koneksi.php           # Konfigurasi koneksi MySQL & helper URL gambar
│   └── navbar.php            # Header publik/siswa dengan dropdown profil
├── pages/                    # Halaman publik & antarmuka siswa
│   ├── barang_ditemukan.php  # Katalog barang temuan + filter & paginasi
│   ├── barang_hilang.php     # Katalog barang hilang + filter & paginasi
│   ├── detail.php            # Halaman detail barang, kontak WA, & form klaim
│   ├── klaim.php             # Formulir pengajuan klaim bukti kepemilikan
│   ├── my_reports.php        # Dasbor aktivitas laporan & klaim siswa
│   └── report.php            # Formulir pelaporan barang baru
├── .gitignore                # Berkas pengecualian Git
├── index.php                 # Halaman beranda utama
└── README.md                 # Dokumentasi proyek
```

---

## 🚀 Panduan Instalasi & Menjalankan Lokal

### Prasyarat Sistem
* Web Server (XAMPP / WampServer / Laragon)
* PHP versi **7.4** atau **8.x**
* Database **MySQL / MariaDB**
* Web Browser modern (Chrome, Firefox, Edge, Safari)

### Langkah Instalasi
1. **Clone Repositori**:
   Tempatkan folder proyek ke dalam direktori `htdocs` server web Anda:
   ```bash
   cd C:/xampp/htdocs
   git clone https://github.com/FauzanZuhri/lostNfound.git
   ```

2. **Setup Database**:
   * Buka browser dan akses **phpMyAdmin** (`http://localhost/phpmyadmin`).
   * Buat database baru bernama: `db_barang_hilang`.
   * Pilih database tersebut, lalu klik tab **Import**.
   * Pilih berkas `database/dbbaranghilang.sql` dari folder proyek, kemudian klik **Import / Go**.

3. **Konfigurasi Koneksi (Jika Diperlukan)**:
   Buka berkas `includes/koneksi.php` dan sesuaikan kredensial MySQL Anda (secara default XAMPP menggunakan `root` tanpa kata sandi):
   ```php
   $host = "localhost";
   $user = "root";
   $pass = "";
   $db   = "db_barang_hilang";
   ```

4. **Akses Aplikasi Melalui Browser**:
   * Buka browser dan arahkan ke alamat:
     ```text
     http://localhost/lostNfound/
     ```

---

## 🔑 Akun Demo Pengujian

Aplikasi telah dilengkapi dengan data akun demo untuk mempermudah evaluasi:

| Peran | Username | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin` | `admin123` | Akses penuh ke portal `/admin` (kelola data, kategori, klaim, pengguna) |
| **Siswa** | `siswa` | `siswa123` | Akses lapor barang, ajukan klaim, dan pantau dasbor *Aktivitas Saya* |

---

## 🛠️ Teknologi yang Digunakan

* **Backend**: PHP Native (Procedural + MySQLi)
* **Database**: MySQL / MariaDB
* **Frontend**: Semantic HTML5, Vanilla JavaScript (ES6+), CSS3 (Flexbox, CSS Grid, Custom Properties/CSS Variables)
* **Tipografi**: [Plus Jakarta Sans](https://fonts.google.com/specimen/Plus+Jakarta+Sans) (Google Fonts)
* **Iconography**: Custom Inline SVG Icons

---

## 📄 Lisensi

Proyek ini dibuat untuk keperluan pendidikan, manajemen sekolah, dan pengembangan portofolio sistem informasi. Silakan gunakan dan sesuaikan sesuai kebutuhan lingkungan sekolah Anda.
