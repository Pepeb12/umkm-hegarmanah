<?php
session_start();
require_once '../koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pelaku') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_usaha_inline']) && $_FILES['foto_usaha_inline']['error'] === 0) {
    // Ambil data umkm milik user ini
    $stmt = $pdo->prepare("SELECT id, foto FROM umkm WHERE user_id = :user_id");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $umkm = $stmt->fetch();

    if ($umkm) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $filename = $_FILES['foto_usaha_inline']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = '../uploads/umkm/' . $new_filename;
            
            if (!is_dir('../uploads/umkm')) {
                mkdir('../uploads/umkm', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['foto_usaha_inline']['tmp_name'], $upload_path)) {
                // Hapus foto lama jika ada
                $foto_lama = $umkm['foto'];
                if ($foto_lama && file_exists('../uploads/umkm/' . $foto_lama)) {
                    unlink('../uploads/umkm/' . $foto_lama);
                }
                
                // Update tabel umkm
                $stmtUpdate = $pdo->prepare("UPDATE umkm SET foto = :foto WHERE id = :id");
                $stmtUpdate->execute([':foto' => $new_filename, ':id' => $umkm['id']]);
                
                $_SESSION['success_msg'] = "Foto usaha berhasil diperbarui.";
            } else {
                $_SESSION['error_msg'] = "Gagal mengunggah foto.";
            }
        } else {
            $_SESSION['error_msg'] = "Format foto tidak diizinkan. Hanya JPG, PNG, WEBP.";
        }
    } else {
        $_SESSION['error_msg'] = "Data UMKM belum dibuat. Silakan lengkapi profil usaha terlebih dahulu.";
    }
}

header("Location: dashboard.php");
exit;
?>
