<?php
// includes/sidebar.php
if (!isset($pdo)) {
    require_once __DIR__ . '/../koneksi.php';
}

$currentPage = basename($_SERVER['PHP_SELF']);

// Hitung jumlah UMKM yang menunggu verifikasi pendaftaran
$badgeVerifikasi = 0;
// Hitung jumlah UMKM yang mengajukan reset password (PENDING)
$badgeResetPassword = 0;

if (isset($pdo)) {
    $stmtBadge = $pdo->query("SELECT COUNT(*) FROM umkm WHERE status = 'MENUNGGU VERIFIKASI'");
    $badgeVerifikasi = (int) $stmtBadge->fetchColumn();

    $stmtResetBadge = $pdo->query("
        SELECT COUNT(*) 
        FROM umkm 
        JOIN users ON umkm.user_id = users.id 
        WHERE users.status_reset_password = 'PENDING' 
          AND umkm.status NOT IN ('MENUNGGU VERIFIKASI', 'DRAFT')
    ");
    $badgeResetPassword = (int) $stmtResetBadge->fetchColumn();
}
?>
<div class="col-md-4 col-lg-3 d-md-block sidebar collapse vh-100 p-0 text-white">
    <div class="sidebar-brand text-center py-4">
        <img src="../assets/img/logo.png" alt="Logo UMKM" style="height: 70px; margin-bottom: 15px;">
        <h5 class="fw-bold m-0 text-white">ADMIN</h5>
        <small class="fw-normal">UMKM Desa Hegarmanah</small>
    </div>
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage == 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage == 'kategori.php' ? 'active' : '' ?>" href="kategori.php">
                    <i class="bi bi-tags me-2"></i> Kategori
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage == 'umkm.php' ? 'active' : '' ?>" href="umkm.php">
                    <i class="bi bi-shop me-2"></i> Data UMKM
                    <?php if ($badgeResetPassword > 0): ?>
                        <span class="badge bg-danger rounded-pill float-end" title="<?= $badgeResetPassword ?> pengajuan reset password"><?= $badgeResetPassword ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= ($currentPage == 'umkm.php' && isset($_GET['status']) && $_GET['status'] === 'MENUNGGU VERIFIKASI') ? 'active' : '' ?>" href="umkm.php?status=MENUNGGU VERIFIKASI">
                    <i class="bi bi-clipboard-check me-2"></i> Verifikasi Pendaftar
                    <?php if ($badgeVerifikasi > 0): ?>
                        <span class="badge bg-orange rounded-pill float-end"><?= $badgeVerifikasi ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage == 'laporan.php' ? 'active' : '' ?>" href="laporan.php">
                    <i class="bi bi-file-earmark-bar-graph me-2"></i> Laporan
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