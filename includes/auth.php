<?php
// includes/auth.php
session_start();

// Fungsi untuk mengecek apakah user sudah login sebagai admin
function checkAdminLogin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        // Jika belum login, arahkan ke halaman login
        header("Location: ../login.php");
        exit;
    }
}
?>
