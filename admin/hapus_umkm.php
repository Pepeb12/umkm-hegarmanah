<?php
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Ambil data foto dan nama usaha untuk dihapus dan dilog
    $stmt = $pdo->prepare("SELECT foto, nama_usaha FROM umkm WHERE id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $umkm = $stmt->fetch();

    if ($umkm) {
        // Hapus file foto jika ada
        if ($umkm['foto'] && file_exists("../uploads/umkm/" . $umkm['foto'])) {
            @unlink("../uploads/umkm/" . $umkm['foto']);
        }

        try {
            // Hapus data dari database
            $stmtDel = $pdo->prepare("DELETE FROM umkm WHERE id = :id");
            $stmtDel->bindParam(':id', $id);
            $stmtDel->execute();

            // Log aktivitas
            $aktivitas = "Menghapus UMKM: " . $umkm['nama_usaha'];
            $stmtLog = $pdo->prepare("INSERT INTO log_aktivitas (user_id, aktivitas) VALUES (:user_id, :aktivitas)");
            $stmtLog->execute([':user_id' => $_SESSION['user_id'], ':aktivitas' => $aktivitas]);

            header("Location: umkm.php?msg=del_success");
            exit;
        } catch (PDOException $e) {
            // Jika gagal hapus karena alasan tertentu
            header("Location: umkm.php?msg=del_error");
            exit;
        }
    }
} else {
    header("Location: umkm.php");
    exit;
}
