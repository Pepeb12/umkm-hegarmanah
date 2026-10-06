<?php
// config/database.php

$host = 'localhost';
$dbname = 'umkm_hegarmanah';
$username = 'root'; // Sesuaikan jika menggunakan password
$password = '';

try {
    // Membuat koneksi PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Set mode error PDO ke Exception agar mudah menangkap error
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set default fetch mode ke FETCH_ASSOC
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Jika gagal terkoneksi, tampilkan pesan error
    die("Koneksi database gagal: " . $e->getMessage());
}
?>
