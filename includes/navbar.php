<?php
// includes/navbar.php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg navbar-custom sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
            <img src="assets/img/logo.png" alt="Logo UMKM" style="height: 45px; margin-right: 10px;">
            <div class="d-flex flex-column lh-1">
                <span class="text-navy">UMKM Desa Hegarmanah</span>
                <span class="text-secondary fw-normal mt-1" style="font-size: 0.85rem;">Kecamatan Jatinangor</span>
            </div>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'index.php' ? 'active fw-bold' : '' ?>" href="index.php">Beranda</a>
                </li>
                <li class="nav-item"><a class="nav-link <?= $currentPage == 'daftar_umkm.php' ? 'active fw-bold' : '' ?>" href="daftar_umkm.php">UMKM Terdaftar</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage == 'tentang.php' ? 'active fw-bold' : '' ?>" href="tentang.php">Tentang</a></li>
            </ul>
            <ul class="navbar-nav">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="btn btn-orange rounded-pill px-4 ms-lg-2" href="admin/dashboard.php">Dashboard Admin</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="btn btn-orange rounded-pill px-4 ms-lg-2" href="pelaku/dashboard.php">Dashboard Pelaku</a>
                        </li>
                    <?php endif; ?>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-orange rounded-pill px-4 ms-lg-2" href="login.php">Login / Daftar</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

