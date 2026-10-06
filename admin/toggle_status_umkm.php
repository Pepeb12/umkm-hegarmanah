<?php
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';

if (isset($_GET['id']) && isset($_GET['action'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];

    // Cek status saat ini
    $stmtCheck = $pdo->prepare("SELECT status FROM umkm WHERE id = :id");
    $stmtCheck->execute([':id' => $id]);
    $umkm = $stmtCheck->fetch();

    if ($umkm) {
        $new_status = $umkm['status'];
        
        if ($action === 'nonaktif') {
            $new_status = 'NONAKTIF';
        } elseif ($action === 'aktif') {
            // Kita kembalikan ke TERVERIFIKASI jika diaktifkan (karena sebelumnya asumsi sudah terverifikasi)
            $new_status = 'TERVERIFIKASI'; 
        }

        $stmt = $pdo->prepare("UPDATE umkm SET status = :status WHERE id = :id");
        if ($stmt->execute([':status' => $new_status, ':id' => $id])) {
            header("Location: umkm.php?msg=status_success");
            exit;
        }
    }
}

header("Location: umkm.php");
exit;
?>
