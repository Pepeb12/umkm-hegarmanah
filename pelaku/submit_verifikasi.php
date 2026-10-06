<?php
session_start();
require_once '../koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pelaku') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Pastikan UMKM ada dan statusnya DRAFT atau DITOLAK
$stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = :user_id");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$umkm = $stmt->fetch();

if ($umkm && in_array($umkm['status'], ['DRAFT', 'DITOLAK'])) {
    $stmtUpdate = $pdo->prepare("UPDATE umkm SET status = 'MENUNGGU VERIFIKASI', alasan_penolakan = NULL WHERE user_id = :user_id");
    $stmtUpdate->bindParam(':user_id', $user_id);
    $stmtUpdate->execute();
}

header("Location: dashboard.php");
exit;
?>
