<?php
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';

// Menghitung total UMKM (semua)
$stmtUmkm = $pdo->query("SELECT COUNT(*) FROM umkm");
$totalUmkm = $stmtUmkm->fetchColumn();

// Menghitung UMKM Menunggu Verifikasi
$stmtVerif = $pdo->query("SELECT COUNT(*) FROM umkm WHERE status = 'MENUNGGU VERIFIKASI'");
$totalVerif = $stmtVerif->fetchColumn();

// Menghitung total kategori
$stmtKat = $pdo->query("SELECT COUNT(*) FROM kategori");
$totalKategori = $stmtKat->fetchColumn();

// Menghitung UMKM Terverifikasi
$stmtTerverifikasi = $pdo->query("SELECT COUNT(*) FROM umkm WHERE status = 'TERVERIFIKASI'");
$totalTerverifikasi = $stmtTerverifikasi->fetchColumn();

// Menghitung UMKM Ditolak
$stmtDitolak = $pdo->query("SELECT COUNT(*) FROM umkm WHERE status = 'DITOLAK'");
$totalDitolak = $stmtDitolak->fetchColumn();

// Menghitung UMKM Nonaktif
$stmtNonaktif = $pdo->query("SELECT COUNT(*) FROM umkm WHERE status = 'NONAKTIF'");
$totalNonaktif = $stmtNonaktif->fetchColumn();

// Ambil Produk terbaru yang diupload UMKM (sebagai Aktivitas Terbaru)
$stmtProduk = $pdo->query("SELECT produk.nama_produk, produk.created_at, umkm.nama_usaha FROM produk LEFT JOIN umkm ON produk.umkm_id = umkm.id ORDER BY produk.id DESC LIMIT 5");
$latestProduk = $stmtProduk->fetchAll();

// Ambil UMKM terbaru
$stmtLatest = $pdo->query("SELECT nama_usaha, nama_pemilik, tanggal_berdiri FROM umkm ORDER BY id DESC LIMIT 5");
$latestUmkm = $stmtLatest->fetchAll();

// Data untuk grafik (Jumlah UMKM per Kategori)
$stmtChart = $pdo->query("SELECT kategori.nama_kategori, COUNT(umkm.id) as jumlah FROM kategori LEFT JOIN umkm ON kategori.id = umkm.kategori_id GROUP BY kategori.id");
$chartData = $stmtChart->fetchAll();
$chartLabels = [];
$chartValues = [];
foreach ($chartData as $row) {
    $chartLabels[] = $row['nama_kategori'] ? $row['nama_kategori'] : 'Tanpa Kategori';
    $chartValues[] = $row['jumlah'];
}

require_once '../includes/header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>

        <main class="col-md-8 ms-sm-auto col-lg-9 px-md-4 py-4 bg-transparent min-vh-100">
          <div style="background-color: var(--teal); color: white; border-radius: 2.5rem; padding: 2rem; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 4px solid white; min-height: 90vh;">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center mb-4 border-bottom border-light pb-3">
                <h1 class="h2 fw-normal text-white">Dashboard</h1>
            </div>

            <?php if ($totalVerif > 0): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <strong>Perhatian!</strong> Ada <strong><?= $totalVerif ?></strong> UMKM yang menunggu verifikasi.
                <a href="umkm.php?status=MENUNGGU VERIFIKASI" class="alert-link">Lihat sekarang</a>.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>

            <div class="row g-0 mb-4 bg-white rounded shadow-sm border overflow-hidden">
                <div class="col-md-12 col-lg-4">
                    <div class="card border-0 rounded-0 h-100 border-end border-bottom">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-0 fw-bold"><i class="bi bi-pie-chart me-2"></i> UMKM per Kategori</h5>
                        </div>
                        <div class="card-body d-flex align-items-center justify-content-center" style="position: relative; height:200px;">
                            <canvas id="umkmChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-md-12 col-lg-8">
                    <div class="row g-0 h-100">
                        <div class="col-md-4 col-lg-4">
                            <div class="card h-100 bg-white border-0 rounded-0 border-0 border-end border-bottom" style="border-left: 4px solid var(--navy) !important;">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title text-uppercase text-muted">Total UMKM</h6>
                                            <h2 class="display-4 fw-bold mb-0 text-navy"><?= $totalUmkm ?></h2>
                                        </div>
                                        <div class="stat-icon navy flex-shrink-0">
                                            <i class="bi bi-shop"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent border-top-0 d-flex align-items-center justify-content-between">
                                    <a class="small text-navy stretched-link text-decoration-none fw-bold" href="umkm.php">Lihat Detail</a>
                                    <div class="small text-navy"><i class="bi bi-chevron-right"></i></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 col-lg-4">
                            <div class="card h-100 bg-white border-0 rounded-0 border-0 border-end border-bottom" style="border-left: 4px solid var(--orange) !important;">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title text-uppercase text-muted">Perlu Verifikasi</h6>
                                            <h2 class="display-4 fw-bold mb-0 text-orange"><?= $totalVerif ?></h2>
                                        </div>
                                        <div class="stat-icon orange flex-shrink-0">
                                            <i class="bi bi-clock-history"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent border-top-0 d-flex align-items-center justify-content-between">
                                    <a class="small text-orange stretched-link text-decoration-none fw-bold" href="umkm.php?status=MENUNGGU VERIFIKASI">Lihat Detail</a>
                                    <div class="small text-orange"><i class="bi bi-chevron-right"></i></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 col-lg-4">
                            <div class="card h-100 bg-white border-0 rounded-0 border-0 border-end border-bottom" style="border-left: 4px solid var(--teal) !important;">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title text-uppercase text-muted">Total Kategori</h6>
                                            <h2 class="display-4 fw-bold mb-0 text-teal"><?= $totalKategori ?></h2>
                                        </div>
                                        <div class="stat-icon teal flex-shrink-0">
                                            <i class="bi bi-tags"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent border-top-0 d-flex align-items-center justify-content-between">
                                    <a class="small text-teal stretched-link text-decoration-none fw-bold" href="kategori.php">Lihat Detail</a>
                                    <div class="small text-teal"><i class="bi bi-chevron-right"></i></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 col-lg-4">
                            <div class="card h-100 bg-white border-0 rounded-0 border-0 border-end border-bottom" style="border-left: 4px solid var(--green) !important;">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title text-uppercase text-muted">Terverifikasi</h6>
                                            <h2 class="display-4 fw-bold mb-0 text-success"><?= $totalTerverifikasi ?></h2>
                                        </div>
                                        <div class="stat-icon flex-shrink-0" style="background-color: rgba(46, 155, 98, 0.1); color: var(--green);">
                                            <i class="bi bi-check-circle"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent border-top-0 d-flex align-items-center justify-content-between">
                                    <a class="small text-success stretched-link text-decoration-none fw-bold" href="umkm.php?status=TERVERIFIKASI">Lihat Detail</a>
                                    <div class="small text-success"><i class="bi bi-chevron-right"></i></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 col-lg-4">
                            <div class="card h-100 bg-white border-0 rounded-0 border-0 border-end border-bottom" style="border-left: 4px solid var(--red) !important;">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title text-uppercase text-muted">Ditolak</h6>
                                            <h2 class="display-4 fw-bold mb-0 text-danger"><?= $totalDitolak ?></h2>
                                        </div>
                                        <div class="stat-icon flex-shrink-0" style="background-color: rgba(217, 83, 79, 0.1); color: var(--red);">
                                            <i class="bi bi-x-circle"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent border-top-0 d-flex align-items-center justify-content-between">
                                    <a class="small text-danger stretched-link text-decoration-none fw-bold" href="umkm.php?status=DITOLAK">Lihat Detail</a>
                                    <div class="small text-danger"><i class="bi bi-chevron-right"></i></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 col-lg-4">
                            <div class="card h-100 bg-white border-0 rounded-0 border-0 border-end border-bottom" style="border-left: 4px solid var(--gray-text) !important;">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title text-uppercase text-muted">Nonaktif</h6>
                                            <h2 class="display-4 fw-bold mb-0 text-muted"><?= $totalNonaktif ?></h2>
                                        </div>
                                        <div class="stat-icon flex-shrink-0" style="background-color: rgba(100, 116, 139, 0.1); color: var(--gray-text);">
                                            <i class="bi bi-dash-circle"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent border-top-0 d-flex align-items-center justify-content-between">
                                    <a class="small text-muted stretched-link text-decoration-none fw-bold" href="umkm.php?status=NONAKTIF">Lihat Detail</a>
                                    <div class="small text-muted"><i class="bi bi-chevron-right"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-0 bg-white rounded shadow-sm border overflow-hidden">
                <div class="col-md-6">
                    <div class="card border-0 rounded-0 h-100 border-end border-bottom">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2"></i> UMKM Terbaru Didaftarkan</h5>
                        </div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush">
                                <?php if (count($latestUmkm) > 0): ?>
                                    <?php foreach ($latestUmkm as $u): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                                            <div>
                                                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($u['nama_usaha']) ?></h6>
                                                <small class="text-muted">Pemilik: <?= htmlspecialchars($u['nama_pemilik']) ?></small>
                                            </div>
                                            <span class="badge bg-secondary rounded-pill">Sejak <?= date('d M Y', strtotime($u['tanggal_berdiri'])) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="list-group-item text-center text-muted p-3">Belum ada data UMKM.</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card border-0 rounded-0 h-100 border-end border-bottom">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-0 fw-bold"><i class="bi bi-box-seam me-2"></i> Produk Terbaru Diupload</h5>
                        </div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush">
                                <?php if (count($latestProduk) > 0): ?>
                                    <?php foreach ($latestProduk as $p): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                                            <div>
                                                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($p['nama_produk']) ?></h6>
                                                <small class="text-muted">UMKM: <?= htmlspecialchars($p['nama_usaha'] ?? 'Tidak Diketahui') ?></small>
                                            </div>
                                            <span class="badge bg-transparent text-dark border"><?= date('d M H:i', strtotime($p['created_at'])) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="list-group-item text-center text-muted p-3">Belum ada produk yang diupload</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const ctx = document.getElementById('umkmChart');
                    new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: <?= json_encode($chartLabels) ?>,
                            datasets: [{
                                label: 'Jumlah UMKM',
                                data: <?= json_encode($chartValues) ?>,
                                backgroundColor: [
                                    '#0d6efd', '#198754', '#dc3545', '#ffc107', '#0dcaf0', '#6f42c1', '#d63384', '#fd7e14', '#20c997'
                                ],
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                }
                            }
                        }
                    });
                });
            </script>
          </div>
        </main>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
