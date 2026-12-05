<?php
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';

// Pagination logic
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['q']) ? $_GET['q'] : '';
$katFilter = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$dusunFilter = isset($_GET['dusun']) ? $_GET['dusun'] : '';

$isVerifikasiPage = ($statusFilter === 'MENUNGGU VERIFIKASI');

// Ambil daftar kategori untuk filter
$stmtAllKat = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
$kategoriList = $stmtAllKat->fetchAll();

// Ambil daftar dusun yang unik sesuai halaman aktif
if ($isVerifikasiPage) {
    $stmtAllDusun = $pdo->query("SELECT DISTINCT dusun FROM umkm WHERE dusun != '' AND status = 'MENUNGGU VERIFIKASI' ORDER BY dusun ASC");
} else {
    $stmtAllDusun = $pdo->query("SELECT DISTINCT dusun FROM umkm WHERE dusun != '' AND status NOT IN ('MENUNGGU VERIFIKASI', 'DRAFT') ORDER BY dusun ASC");
}
$dusunList = $stmtAllDusun->fetchAll();

// Build Query Conditions
$conditions = [];
$params = [];

if ($isVerifikasiPage) {
    $conditions[] = "umkm.status = 'MENUNGGU VERIFIKASI'";
} else {
    $conditions[] = "umkm.status NOT IN ('MENUNGGU VERIFIKASI', 'DRAFT')";
    if ($statusFilter) {
        $conditions[] = "umkm.status = :status";
        $params[':status'] = $statusFilter;
    }
}

if ($search) {
    $conditions[] = "umkm.nama_usaha LIKE :search";
    $params[':search'] = "%$search%";
}
if ($katFilter) {
    $conditions[] = "umkm.kategori_id = :kategori";
    $params[':kategori'] = $katFilter;
}
if ($dusunFilter) {
    $conditions[] = "umkm.dusun = :dusun";
    $params[':dusun'] = $dusunFilter;
}

$whereClause = "";
if (count($conditions) > 0) {
    $whereClause = " WHERE " . implode(" AND ", $conditions);
}

// Menghitung total data
$countQuery = "SELECT COUNT(*) FROM umkm " . $whereClause;
$stmtCount = $pdo->prepare($countQuery);
foreach ($params as $key => $val) {
    $stmtCount->bindValue($key, $val);
}
$stmtCount->execute();
$total_data = $stmtCount->fetchColumn();
$total_pages = ceil($total_data / $limit);

// Ambil data umkm beserta nama kategori, terakhir_login, dan status_reset_password
$query = "
    SELECT umkm.*, kategori.nama_kategori, users.terakhir_login, users.status_reset_password 
    FROM umkm 
    JOIN kategori ON umkm.kategori_id = kategori.id 
    JOIN users ON umkm.user_id = users.id
    $whereClause
    ORDER BY (users.status_reset_password = 'PENDING') DESC, umkm.id DESC LIMIT :limit OFFSET :offset 
";

$stmt = $pdo->prepare($query);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$umkms = $stmt->fetchAll();

// Statistik UMKM Aktif vs Tidak Aktif (hanya menghitung UMKM yang sudah diverifikasi)
$stmtStat = $pdo->query("
    SELECT 
        SUM(CASE WHEN umkm.status != 'NONAKTIF' AND (users.terakhir_login >= DATE_SUB(NOW(), INTERVAL 1 YEAR) OR users.terakhir_login IS NULL) THEN 1 ELSE 0 END) as aktif,
        SUM(CASE WHEN umkm.status != 'NONAKTIF' AND users.terakhir_login < DATE_SUB(NOW(), INTERVAL 1 YEAR) THEN 1 ELSE 0 END) as tidak_aktif
    FROM umkm
    JOIN users ON umkm.user_id = users.id
    WHERE umkm.status NOT IN ('MENUNGGU VERIFIKASI', 'DRAFT', 'DITOLAK')
");
$stat = $stmtStat->fetch();
$aktif = $stat['aktif'] ?? 0;
$tidak_aktif = $stat['tidak_aktif'] ?? 0;

require_once '../includes/header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>

        <main class="col-md-8 ms-sm-auto col-lg-9 px-md-4 py-4 bg-transparent min-vh-100">
            <div style="background-color: var(--teal); color: white; border-radius: 2.5rem; padding: 2rem; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 4px solid white; min-height: 90vh;">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center mb-4 border-bottom border-light pb-3">
                    <h1 class="h2 fw-normal text-white"><?= $isVerifikasiPage ? 'Verifikasi Pendaftar UMKM' : 'Data UMKM' ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0"></div>
                </div>

                <?php if (isset($_GET['msg'])): ?>
                    <?php if ($_GET['msg'] == 'add_success'): ?>
                        <div class="alert alert-success">UMKM berhasil ditambahkan!</div>
                    <?php elseif ($_GET['msg'] == 'edit_success'): ?>
                        <div class="alert alert-success">UMKM berhasil diubah!</div>
                    <?php elseif ($_GET['msg'] == 'del_success'): ?>
                        <div class="alert alert-success">UMKM berhasil dihapus!</div>
                    <?php elseif ($_GET['msg'] == 'del_error'): ?>
                        <div class="alert alert-danger">UMKM gagal dihapus karena kesalahan sistem atau data masih terikat</div>
                    <?php elseif ($_GET['msg'] == 'status_success'): ?>
                        <div class="alert alert-success">Status UMKM berhasil diperbarui!</div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (!$isVerifikasiPage): ?>
                    <!-- Grafik UMKM Aktif & Tidak Aktif -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card shadow-sm border-0 h-100">
                                <div class="card-body d-flex flex-column align-items-center justify-content-center">
                                    <h6 class="text-center text-muted fw-bold mb-3">Statistik Keaktifan UMKM</h6>
                                    <div style="width: 150px; height: 150px; position: relative;">
                                        <canvas id="umkmChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="card shadow-sm border-0 h-100 bg-light">
                                <div class="card-body d-flex flex-column justify-content-center">
                                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-info-circle-fill text-teal me-2"></i>Informasi Keaktifan 1 Tahun</h5>
                                    <p class="text-secondary mb-0">
                                        UMKM dikategorikan <strong>Tidak Aktif</strong> apabila tidak melakukan <em>login</em> atau mengakses akunnya selama lebih dari <strong>1 tahun berturut-turut</strong>. Pada tabel di bawah, Anda akan melihat notifikasi khusus untuk UMKM tersebut, dan Anda memiliki wewenang untuk menonaktifkannya agar tidak muncul di halaman utama publik.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <!-- Form Filter & Pencarian -->
                        <form method="GET" action="umkm.php" class="row g-2 mb-4 align-items-center">
                            <?php if ($isVerifikasiPage): ?>
                                <input type="hidden" name="status" value="MENUNGGU VERIFIKASI">
                            <?php endif; ?>

                            <div class="<?= $isVerifikasiPage ? 'col-md-4' : 'col-md-3' ?>">
                                <input type="text" name="q" class="form-control" placeholder="Cari Nama Usaha..." value="<?= htmlspecialchars($search) ?>">
                            </div>

                            <?php if (!$isVerifikasiPage): ?>
                                <div class="col-md-2">
                                    <select name="status" class="form-select">
                                        <option value="">Semua Status</option>
                                        <option value="TERVERIFIKASI" <?= $statusFilter == 'TERVERIFIKASI' ? 'selected' : '' ?>>Terverifikasi</option>
                                        <option value="DITOLAK" <?= $statusFilter == 'DITOLAK' ? 'selected' : '' ?>>Ditolak</option>
                                        <option value="NONAKTIF" <?= $statusFilter == 'NONAKTIF' ? 'selected' : '' ?>>Nonaktif</option>
                                    </select>
                                </div>
                            <?php endif; ?>

                            <div class="<?= $isVerifikasiPage ? 'col-md-3' : 'col-md-2' ?>">
                                <select name="kategori" class="form-select">
                                    <option value="">Semua Kategori</option>
                                    <?php foreach ($kategoriList as $k): ?>
                                        <option value="<?= $k['id'] ?>" <?= $katFilter == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kategori']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <select name="dusun" class="form-select">
                                    <option value="">Semua Dusun</option>
                                    <?php foreach ($dusunList as $d): ?>
                                        <option value="<?= htmlspecialchars($d['dusun']) ?>" <?= $dusunFilter == $d['dusun'] ? 'selected' : '' ?>><?= htmlspecialchars($d['dusun']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-2 d-grid gap-2 d-md-block">
                                <button type="submit" class="btn btn-teal w-100"><i class="bi bi-search me-1"></i> Cari</button>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle">
                                <thead style="background-color: var(--navy); color: white;">
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="15%">Foto</th>
                                        <th>Nama Usaha</th>
                                        <th>Pemilik</th>
                                        <th>Kategori</th>
                                        <th>Status</th>
                                        <th>Dusun</th>
                                        <th>Tanggal Berdiri</th>
                                        <th width="20%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($umkms) > 0): ?>
                                        <?php $no = 1;
                                        foreach ($umkms as $u): ?>
                                            <?php $statusResetRow = $u['status_reset_password'] ?? 'NONE'; ?>
                                            <tr>
                                                <td><?= $no++ ?></td>
                                                <td>
                                                    <?php if ($u['foto'] && file_exists("../uploads/umkm/" . $u['foto'])): ?>
                                                        <img src="../uploads/umkm/<?= htmlspecialchars($u['foto']) ?>" alt="Foto" class="img-thumbnail" style="width: 80px; height: 80px; object-fit: cover; cursor: pointer;" onclick="showImageModal(this.src)">
                                                    <?php else: ?>
                                                        <img src="https://placehold.co/80x80?text=No+Image" alt="No Image" class="img-thumbnail">
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?= htmlspecialchars($u['nama_usaha']) ?>
                                                    <?php
                                                    $inactive = false;
                                                    if (!empty($u['terakhir_login']) && strtotime($u['terakhir_login']) < strtotime('-1 year')) {
                                                        $inactive = true;
                                                    }
                                                    ?>
                                                    <?php if ($inactive && $u['status'] !== 'NONAKTIF'): ?>
                                                        <br><span class="badge bg-danger mt-1 shadow-sm"><i class="bi bi-exclamation-triangle-fill"></i> Tidak aktif > 1 thn</span>
                                                    <?php endif; ?>
                                                    <?php if ($statusResetRow === 'PENDING'): ?>
                                                        <br><span class="badge bg-warning text-dark mt-1 shadow-sm"><i class="bi bi-key-fill"></i> Minta Reset Password</span>
                                                    <?php elseif ($statusResetRow === 'SENT'): ?>
                                                        <br><span class="badge bg-info text-dark mt-1 shadow-sm"><i class="bi bi-whatsapp"></i> Menunggu Reset Mandiri</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($u['nama_pemilik']) ?></td>
                                                <td><span class="badge bg-secondary"><?= htmlspecialchars($u['nama_kategori']) ?></span></td>
                                                <td>
                                                    <?php if ($u['status'] === 'MENUNGGU VERIFIKASI'): ?>
                                                        <span class="badge badge-orange">Perlu Verifikasi</span>
                                                    <?php elseif ($u['status'] === 'TERVERIFIKASI'): ?>
                                                        <span class="badge badge-teal">Terverifikasi</span>
                                                    <?php elseif ($u['status'] === 'DITOLAK'): ?>
                                                        <span class="badge badge-red">Ditolak</span>
                                                    <?php elseif ($u['status'] === 'NONAKTIF'): ?>
                                                        <span class="badge bg-dark">Nonaktif</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($u['dusun']) ?></td>
                                                <td><?= date('d M Y', strtotime($u['tanggal_berdiri'])) ?></td>
                                                <td>
                                                    <div class="d-flex gap-1">
                                                        <?php if ($u['status'] === 'MENUNGGU VERIFIKASI'): ?>
                                                            <a href="verifikasi_umkm.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-teal" title="Verifikasi">
                                                                <i class="bi bi-check-circle"></i> Verifikasi
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="detail_umkm.php?id=<?= $u['id'] ?>"
                                                                class="btn btn-sm btn-outline-teal position-relative"
                                                                title="<?= $statusResetRow === 'PENDING' ? 'Ada pengajuan Reset Password! Klik untuk kirim WA verifikasi' : ($statusResetRow === 'SENT' ? 'Pemberitahuan reset terkirim, menunggu pemilik' : 'Detail') ?>">
                                                                <i class="bi bi-eye"></i>
                                                                <?php if ($statusResetRow === 'PENDING'): ?>
                                                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-white" style="font-size: 0.65rem; z-index: 2;">
                                                                        !
                                                                    </span>
                                                                <?php elseif ($statusResetRow === 'SENT'): ?>
                                                                    <span class="position-absolute top-0 start-100 translate-middle p-1 bg-info border border-white rounded-circle" style="z-index: 2;"></span>
                                                                <?php endif; ?>
                                                            </a>
                                                        <?php endif; ?>
                                                        <a href="hapus_umkm.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus UMKM ini?');" title="Hapus">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                        <?php if ($u['status'] !== 'NONAKTIF'): ?>
                                                            <a href="toggle_status_umkm.php?id=<?= $u['id'] ?>&action=nonaktif" class="btn btn-sm btn-dark" onclick="return confirm('Yakin ingin menonaktifkan UMKM ini?');" title="Nonaktifkan">
                                                                <i class="bi bi-power"></i>
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="toggle_status_umkm.php?id=<?= $u['id'] ?>&action=aktif" class="btn btn-sm btn-success" onclick="return confirm('Yakin mengaktifkan kembali UMKM ini?');" title="Aktifkan">
                                                                <i class="bi bi-play-circle"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center">
                                                <?= $isVerifikasiPage ? 'Belum ada pendaftar UMKM yang menunggu verifikasi.' : 'Belum ada data UMKM terverifikasi.' ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Page navigation" class="mt-4">
                                <ul class="pagination justify-content-center">
                                    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                        <?php
                                        $prevQueryParams = $_GET;
                                        $prevQueryParams['page'] = $page - 1;
                                        ?>
                                        <a class="page-link" href="?<?= http_build_query($prevQueryParams) ?>" aria-label="Previous">
                                            <span aria-hidden="true">« Sebelumnya</span>
                                        </a>
                                    </li>
                                    <li class="page-item disabled">
                                        <span class="page-link">Halaman <?= $page ?> dari <?= $total_pages ?></span>
                                    </li>
                                    <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                                        <?php
                                        $nextQueryParams = $_GET;
                                        $nextQueryParams['page'] = $page + 1;
                                        ?>
                                        <a class="page-link" href="?<?= http_build_query($nextQueryParams) ?>" aria-label="Next">
                                            <span aria-hidden="true">Lanjut »</span>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Modal Foto UMKM -->
<div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 bg-transparent">
            <div class="modal-header border-0">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-0">
                <img id="modalImage" src="" class="img-fluid rounded shadow-lg" alt="Zoom Foto UMKM" style="max-height: 80vh;">
            </div>
        </div>
    </div>
</div>

<script>
    function showImageModal(src) {
        document.getElementById('modalImage').src = src;
        var imageModal = new bootstrap.Modal(document.getElementById('imageModal'));
        imageModal.show();
    }
</script>

<?php if (!$isVerifikasiPage): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('umkmChart');
            if (ctx) {
                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Aktif', 'Tidak Aktif (> 1 thn)'],
                        datasets: [{
                            data: [<?= $aktif ?>, <?= $tidak_aktif ?>],
                            backgroundColor: ['#0d9488', '#dc3545'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    boxWidth: 12,
                                    font: {
                                        size: 10
                                    }
                                }
                            }
                        },
                        cutout: '70%'
                    }
                });
            }
        });
    </script>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>