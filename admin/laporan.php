<?php
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';

$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$katFilter = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$bulanFilter = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$tahunFilter = isset($_GET['tahun']) ? $_GET['tahun'] : '';

// Ambil daftar kategori untuk filter
$stmtAllKat = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
$kategoriList = $stmtAllKat->fetchAll();

// Build Query Conditions
$conditions = [];
$params = [];

if ($statusFilter) {
    $conditions[] = "umkm.status = :status";
    $params[':status'] = $statusFilter;
}
if ($katFilter) {
    $conditions[] = "umkm.kategori_id = :kategori";
    $params[':kategori'] = $katFilter;
}
if ($bulanFilter) {
    $conditions[] = "MONTH(umkm.tanggal_berdiri) = :bulan";
    $params[':bulan'] = $bulanFilter;
}
if ($tahunFilter) {
    $conditions[] = "YEAR(umkm.tanggal_berdiri) = :tahun";
    $params[':tahun'] = $tahunFilter;
}

$whereClause = "";
if (count($conditions) > 0) {
    $whereClause = " WHERE " . implode(" AND ", $conditions);
}

$query = "
    SELECT umkm.*, kategori.nama_kategori, users.terakhir_login 
    FROM umkm 
    JOIN kategori ON umkm.kategori_id = kategori.id 
    JOIN users ON umkm.user_id = users.id
    $whereClause
    ORDER BY umkm.nama_usaha ASC 
";

$stmt = $pdo->prepare($query);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->execute();
$umkms = $stmt->fetchAll();

require_once '../includes/header.php';
?>
<style>
    @media print {
        .sidebar, .navbar, .btn, .card-header, form, footer {
            display: none !important;
        }
        .col-md-9 {
            width: 100% !important;
            flex: 0 0 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        body {
            background-color: white !important;
        }
    }
</style>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>

        <main class="col-md-8 ms-sm-auto col-lg-9 px-md-4 py-4 bg-transparent min-vh-100">
          <div style="background-color: var(--teal); color: white; border-radius: 2.5rem; padding: 2rem; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 4px solid white; min-height: 90vh;">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center mb-4 border-bottom border-light pb-3 d-print-none">
                <h1 class="h2 fw-normal text-white">Laporan Data UMKM</h1>
                <a href="cetak_laporan.php?<?= http_build_query($_GET) ?>" class="btn btn-light text-teal fw-bold"><i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF</a>
            </div>

            <!-- Header untuk Print -->
            <div class="d-none d-print-block text-center mb-4">
                <h3>Laporan Data UMKM Desa Hegarmanah</h3>
                <p>Tanggal Cetak: <?= date('d M Y') ?></p>
                <hr>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <form method="GET" action="laporan.php" class="row g-2 mb-4 align-items-center d-print-none">
                        <div class="col-sm-6 col-md-auto flex-grow-1">
                            <select name="status" class="form-select form-select-sm">
                                <option value="">Semua Status</option>
                                <option value="TERVERIFIKASI" <?= $statusFilter == 'TERVERIFIKASI' ? 'selected' : '' ?>>Terverifikasi</option>
                                <option value="MENUNGGU VERIFIKASI" <?= $statusFilter == 'MENUNGGU VERIFIKASI' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                                <option value="DITOLAK" <?= $statusFilter == 'DITOLAK' ? 'selected' : '' ?>>Ditolak</option>
                                <option value="NONAKTIF" <?= $statusFilter == 'NONAKTIF' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-sm-6 col-md-auto flex-grow-1">
                            <select name="kategori" class="form-select form-select-sm">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($kategoriList as $k): ?>
                                    <option value="<?= $k['id'] ?>" <?= $katFilter == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kategori']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-6 col-md-auto flex-grow-1">
                            <select name="bulan" class="form-select form-select-sm">
                                <option value="">Semua Bulan</option>
                                <?php 
                                $bulanIndo = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                                for ($i=1; $i<=12; $i++): 
                                ?>
                                    <option value="<?= $i ?>" <?= $bulanFilter == $i ? 'selected' : '' ?>><?= $bulanIndo[$i-1] ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-sm-6 col-md-auto flex-grow-1">
                            <select name="tahun" class="form-select form-select-sm">
                                <option value="">Semua Tahun</option>
                                <?php 
                                $currentYear = date('Y');
                                for ($i=$currentYear; $i>=2020; $i--): 
                                ?>
                                    <option value="<?= $i ?>" <?= $tahunFilter == $i ? 'selected' : '' ?>><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-auto">
                            <button type="submit" class="btn btn-sm btn-teal w-100 px-4"><i class="bi bi-filter me-1"></i> Filter</button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="text-nowrap" style="background-color: var(--navy); color: white;">
                                <tr>
                                    <th width="5%">No</th>
                                    <th>Nama Usaha</th>
                                    <th>Pemilik</th>
                                    <th>No HP</th>
                                    <th>Kategori</th>
                                    <th>Status</th>
                                    <th>Keaktifan</th>
                                    <th>Alamat / Dusun</th>
                                    <th>Tgl Berdiri</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($umkms) > 0): ?>
                                    <?php $no = 1; foreach ($umkms as $u): ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td><?= htmlspecialchars($u['nama_usaha']) ?></td>
                                            <td><?= htmlspecialchars($u['nama_pemilik']) ?></td>
                                            <td><?= htmlspecialchars($u['no_hp']) ?></td>
                                            <td><?= htmlspecialchars($u['nama_kategori']) ?></td>
                                            <td><?= htmlspecialchars($u['status']) ?></td>
                                            <td>
                                                <?php 
                                                    $inactive = false;
                                                    if (!empty($u['terakhir_login']) && strtotime($u['terakhir_login']) < strtotime('-1 year')) {
                                                        $inactive = true;
                                                    }
                                                    if ($inactive) {
                                                        echo '<span class="badge bg-danger">Tidak Aktif</span>';
                                                    } else {
                                                        echo '<span class="badge bg-success">Aktif</span>';
                                                    }
                                                ?>
                                            </td>
                                            <td><?= htmlspecialchars($u['alamat']) ?>, <?= htmlspecialchars($u['dusun']) ?></td>
                                            <td><?= date('d/m/Y', strtotime($u['tanggal_berdiri'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center">Tidak ada data UMKM untuk laporan ini</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
          </div>
        </main>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
