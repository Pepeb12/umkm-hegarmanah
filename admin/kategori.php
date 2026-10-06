<?php
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';

// Ambil data kategori
$stmt = $pdo->query("SELECT * FROM kategori ORDER BY id DESC");
$kategoris = $stmt->fetchAll();

require_once '../includes/header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>

        <main class="col-md-8 ms-sm-auto col-lg-9 px-md-4 py-4 bg-transparent min-vh-100">
          <div style="background-color: var(--teal); color: white; border-radius: 2.5rem; padding: 2rem; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 4px solid white; min-height: 90vh;">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center mb-4 border-bottom border-light pb-3">
                <h1 class="h2 fw-normal text-white">Data Kategori</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="tambah_kategori.php" class="btn btn-light text-teal fw-bold">
                        <i class="bi bi-plus-lg"></i> Tambah Kategori
                    </a>
                </div>
            </div>

            <?php if (isset($_GET['msg'])): ?>
                <?php if ($_GET['msg'] == 'add_success'): ?>
                    <div class="alert alert-success">Kategori berhasil ditambahkan!</div>
                <?php elseif ($_GET['msg'] == 'edit_success'): ?>
                    <div class="alert alert-success">Kategori berhasil diubah!</div>
                <?php elseif ($_GET['msg'] == 'del_success'): ?>
                    <div class="alert alert-success">Kategori berhasil dihapus!</div>
                <?php elseif ($_GET['msg'] == 'del_error'): ?>
                    <div class="alert alert-danger">Kategori gagal dihapus karena masih digunakan oleh UMKM!</div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead style="background-color: var(--navy); color: white;">
                                <tr>
                                    <th width="5%">No</th>
                                    <th>Kode Kategori</th>
                                    <th>Nama Kategori</th>
                                    <th width="20%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($kategoris) > 0): ?>
                                    <?php $no = 1;
                                    foreach ($kategoris as $kategori): ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($kategori['kode_kategori'] ?? '-') ?></span></td>
                                            <td><?= htmlspecialchars($kategori['nama_kategori']) ?></td>
                                            <td>
                                                <a href="edit_kategori.php?id=<?= $kategori['id'] ?>"
                                                    class="btn btn-sm btn-warning">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a>
                                                <a href="hapus_kategori.php?id=<?= $kategori['id'] ?>"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Apakah Anda yakin ingin menghapus kategori ini?');">
                                                    <i class="bi bi-trash"></i> Hapus
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center">Belum ada data kategori</td>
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