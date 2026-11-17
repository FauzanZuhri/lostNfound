<?php
require_once __DIR__ . '/icons.php';

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_barang_hilang";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

/**
 * Helper untuk mendapatkan URL gambar yang valid dan aman di semua subfolder
 */
function get_image_url($raw_path, $base_path = './') {
    if (empty($raw_path)) {
        return null;
    }
    
    $clean = str_replace('\\', '/', trim($raw_path));
    
    if (str_starts_with($clean, 'assets/')) {
        return $base_path . $clean;
    }
    
    return $base_path . 'assets/' . $clean;
}
?>

