<?php
// pelaku/includes/sidebar.php
$currentPage = basename($_SERVER['PHP_SELF']);

$namaPemilik = 'Panel UMKM';
$fotoProfilSidebar = '';

if (isset($_SESSION['user_id']) && isset($pdo)) {
    // Ambil nama pemilik dari UMKM
    $stmtUmkmSidebar = $pdo->prepare("SELECT nama_pemilik FROM umkm WHERE user_id = :user_id LIMIT 1");
    $stmtUmkmSidebar->execute([':user_id' => $_SESSION['user_id']]);
    $umkmDataSidebar = $stmtUmkmSidebar->fetch();
    
    // Ambil foto profil dari Users
    $stmtUserSidebar = $pdo->prepare("SELECT foto_profil FROM users WHERE id = :id LIMIT 1");
    $stmtUserSidebar->execute([':id' => $_SESSION['user_id']]);
    $userDataSidebar = $stmtUserSidebar->fetch();
    
    if ($userDataSidebar && !empty($userDataSidebar['foto_profil'])) {
        $fotoProfilSidebar = $userDataSidebar['foto_profil'];
    }
    if ($umkmDataSidebar && isset($umkmDataSidebar['nama_pemilik']) && trim($umkmDataSidebar['nama_pemilik']) !== '') {
        $namaPemilik = trim($umkmDataSidebar['nama_pemilik']);
    }
}
?>
<div class="col-md-4 col-lg-3 d-md-block sidebar collapse vh-100 p-0 text-white">
    <div class="sidebar-brand text-center py-4">
        <?php if (!empty($fotoProfilSidebar) && file_exists(__DIR__ . "/../../uploads/profil/" . $fotoProfilSidebar)): ?>
            <img src="../uploads/profil/<?= htmlspecialchars($fotoProfilSidebar) ?>" alt="Foto Profil" class="rounded-circle border border-2 border-white object-fit-cover shadow-sm zoomable-logo" style="width: 80px; height: 80px; margin-bottom: 15px; background: white;">
        <?php else: ?>
            <img src="../assets/img/logo.png" alt="Logo UMKM" class="zoomable-logo" style="height: 70px; margin-bottom: 15px;">
        <?php endif; ?>
        <h5 class="fw-bold mb-1 text-white"><?= htmlspecialchars($namaPemilik) ?></h5>
        <small class="fw-normal text-white-50"><?= htmlspecialchars($_SESSION['username']) ?></small>
    </div>
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage == 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage == 'profil_usaha.php' ? 'active' : '' ?>" href="profil_usaha.php">
                    <i class="bi bi-shop me-2"></i> Profil Usaha
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage == 'produk.php' ? 'active' : '' ?>" href="produk.php">
                    <i class="bi bi-box-seam me-2"></i> Produk Saya
                </a>
            </li>
            <li class="nav-item mt-4">
                <a class="nav-link text-white fw-bold" href="../logout.php">
                    <i class="bi bi-box-arrow-left me-2"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</div>
