<?php
session_start();
require_once '../includes/koneksi.php';

// Cek login
if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../auth/login.php");
    exit();
}

$id_klaim = intval($_GET['id_klaim'] ?? 0);
$id_barang = intval($_GET['id_barang'] ?? 0);
$action = $_GET['action'] ?? '';
$current_user_id = $_SESSION['id_pengguna'];
$current_user_role = $_SESSION['peran'];

// Validasi data barang
$query_barang = mysqli_query($koneksi, "SELECT * FROM barang WHERE id_barang = $id_barang");
$barang = mysqli_fetch_assoc($query_barang);

if (!$barang) {
    die("Barang tidak ditemukan.");
}

// Hanya Penemu barang atau Admin yang boleh memverifikasi klaim
if ($barang['id_pengguna'] != $current_user_id && $current_user_role !== 'Admin') {
    die("Anda tidak memiliki hak akses untuk memverifikasi klaim ini.");
}

if ($action === 'approve') {
    // 1. Setujui klaim yang dipilih
    mysqli_query($koneksi, "UPDATE klaim_barang SET status_klaim = 'Disetujui' WHERE id_klaim = $id_klaim");

    // 2. Tolak klaim lain yang masih pending untuk barang ini
    mysqli_query($koneksi, "UPDATE klaim_barang SET status_klaim = 'Ditolak' WHERE id_barang = $id_barang AND id_klaim != $id_klaim AND status_klaim = 'Pending'");

    // 3. Ubah status barang menjadi Selesai
    mysqli_query($koneksi, "UPDATE barang SET status = 'Selesai' WHERE id_barang = $id_barang");

    header("Location: ../pages/detail.php?id=$id_barang&approved=1");
    exit();

} elseif ($action === 'reject') {
    // Tolak klaim
    mysqli_query($koneksi, "UPDATE klaim_barang SET status_klaim = 'Ditolak' WHERE id_klaim = $id_klaim");

    header("Location: ../pages/detail.php?id=$id_barang&rejected=1");
    exit();
} else {
    header("Location: ../pages/detail.php?id=$id_barang");
    exit();
}

