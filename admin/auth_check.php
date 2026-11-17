<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_pengguna']) || ($_SESSION['peran'] ?? '') !== 'Admin') {
    header("Location: ../index.php");
    exit();
}
