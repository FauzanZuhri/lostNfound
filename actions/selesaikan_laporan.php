<?php
session_start();
require_once '../includes/koneksi.php';

// Wajib login
if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../auth/login.php");
    exit();
}

$id_barang = intval($_GET['id'] ?? 0);
$from = $_GET['from'] ?? 'detail';
$current_user_id = $_SESSION['id_pengguna'];
$current_user_role = $_SESSION['peran'];

// Cari data barang
$q = mysqli_query($koneksi, "SELECT * FROM barang WHERE id_barang = $id_barang");
$barang = mysqli_fetch_assoc($q);

if (!$barang) {
    die("Barang tidak ditemukan.");
}

// Hanya pemilik barang atau Admin yang berhak menandai selesai
if ($barang['id_pengguna'] != $current_user_id && $current_user_role !== 'Admin') {
    die("Anda tidak memiliki izin untuk mengubah status laporan ini.");
}

// Update status menjadi Selesai
mysqli_query($koneksi, "UPDATE barang SET status = 'Selesai' WHERE id_barang = $id_barang");

if ($from === 'my_reports') {
    header("Location: ../pages/my_reports.php?resolved=1");
} else {
    header("Location: ../pages/detail.php?id=$id_barang&resolved=1");
}
exit();
