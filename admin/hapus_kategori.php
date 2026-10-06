<?php
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM kategori WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        header("Location: kategori.php?msg=del_success");
        exit;
    } catch (PDOException $e) {
        // Jika gagal karena constraint key (masih dipakai di umkm)
        header("Location: kategori.php?msg=del_error");
        exit;
    }
} else {
    header("Location: kategori.php");
    exit;
}
