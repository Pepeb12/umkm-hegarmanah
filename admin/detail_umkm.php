<?php
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';

if (!isset($_GET['id'])) {
    header("Location: umkm.php");
    exit;
}

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT umkm.*, kategori.nama_kategori FROM umkm JOIN kategori ON umkm.kategori_id = kategori.id WHERE umkm.id = :id");
$stmt->bindParam(':id', $id);
$stmt->execute();
$umkm = $stmt->fetch();

if (!$umkm) {
    header("Location: umkm.php");
    exit;
}

// Ambil data user (email) pemilik UMKM ini
$stmtUser = $pdo->prepare("SELECT id, username FROM users WHERE id = :uid LIMIT 1");
$stmtUser->execute([':uid' => $umkm['user_id']]);
$pemilikUser = $stmtUser->fetch();

// Ambil daftar produk UMKM ini
$stmtProduk = $pdo->prepare("SELECT * FROM produk WHERE umkm_id = :id ORDER BY id DESC");
$stmtProduk->execute([':id' => $id]);
$produkList = $stmtProduk->fetchAll();

$msg_success = '';
$msg_error   = '';

// Proses ganti password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'])) {
    $new_password = trim($_POST['new_password']);
    if (strlen($new_password) < 6) {
        $msg_error = 'Password minimal 6 karakter!';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmtPwd = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
        $stmtPwd->execute([':password' => $hashed, ':id' => $umkm['user_id']]);
        $msg_success = 'Password berhasil diubah!';
    }
}

require_once '../includes/header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>

        <main class="col-md-8 ms-sm-auto col-lg-9 px-md-4 py-4 bg-transparent min-vh-100">
          <div style="background-color: var(--teal); color: white; border-radius: 2.5rem; padding: 2rem; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 4px solid white; min-height: 90vh;">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center mb-4 border-bottom border-light pb-3">
                <h1 class="h2 fw-normal text-white">Detail UMKM</h1>
                <a href="umkm.php" class="btn btn-light text-teal fw-bold">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white fw-bold">Detail Data Usaha</div>
                        <div class="card-body">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="30%">Nama Usaha</th>
                                    <td><?= htmlspecialchars($umkm['nama_usaha']) ?></td>
                                </tr>
                                <tr>
                                    <th>Nama Sesuai KTP</th>
                                    <td><?= htmlspecialchars($umkm['nama_ktp'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <th>NIK Sesuai KTP</th>
                                    <td><?= htmlspecialchars($umkm['nik'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <th>Nama Panggilan / Pemilik</th>
                                    <td><?= htmlspecialchars($umkm['nama_pemilik']) ?></td>
                                </tr>
                                <tr>
                                    <th>Kategori</th>
                                    <td><?= htmlspecialchars($umkm['nama_kategori']) ?></td>
                                </tr>
                                <tr>
                                    <th>No. HP</th>
                                    <td><?= htmlspecialchars($umkm['no_hp']) ?></td>
                                </tr>
                                <tr>
                                    <th>Alamat Lengkap</th>
                                    <td><?= htmlspecialchars($umkm['alamat']) ?>, <?= htmlspecialchars($umkm['dusun']) ?> RT <?= htmlspecialchars($umkm['rt']) ?>/RW <?= htmlspecialchars($umkm['rw']) ?></td>
                                </tr>
                                <tr>
                                    <th>Tanggal Berdiri</th>
                                    <td><?= htmlspecialchars($umkm['tanggal_berdiri']) ?></td>
                                </tr>
                                <tr>
                                    <th>Deskripsi</th>
                                    <td><?= nl2br(htmlspecialchars($umkm['deskripsi'])) ?></td>
                                </tr>
                                <?php if ($umkm['foto']): ?>
                                <tr>
                                    <th>Foto Usaha</th>
                                    <td>
                                        <img src="../uploads/umkm/<?= htmlspecialchars($umkm['foto']) ?>" alt="Foto Usaha" class="img-fluid rounded" style="max-height: 250px; cursor: pointer;" onclick="showImageModal(this.src)">
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Produk UMKM Card -->
            <div class="card shadow-sm border-0 mb-4 mt-4">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-box-seam me-2 text-teal"></i> Daftar Produk
                </div>
                <div class="card-body">
                    <?php if (count($produkList) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Foto</th>
                                        <th>Kode</th>
                                        <th>Nama Produk</th>
                                        <th>Harga</th>
                                        <th>Deskripsi Singkat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no=1; foreach($produkList as $p): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <?php if ($p['foto_produk']): ?>
                                                <img src="../uploads/produk/<?= htmlspecialchars($p['foto_produk']) ?>" alt="Foto" width="50" height="50" style="object-fit:cover; border-radius:4px; cursor:pointer;" onclick="showImageModal(this.src)">
                                            <?php else: ?>
                                                <span class="text-muted small">Tidak ada</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($p['kode_produk'] ?? '-') ?></span></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($p['nama_produk']) ?></td>
                                        <td class="text-teal fw-bold">Rp <?= number_format($p['harga'], 0, ',', '.') ?></td>
                                        <td><small class="text-muted"><?= htmlspecialchars($p['deskripsi'] ?? '-') ?></small></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox fs-1 text-muted mb-2 d-block"></i>
                            <p class="text-muted mb-0">UMKM ini belum menambahkan produk ke dalam katalog.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Reset Password Card -->
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-key-fill me-2 text-danger"></i> Reset Password Akun Pelaku
                </div>
                <div class="card-body">
                    <?php if ($msg_success): ?>
                        <div class="alert alert-success"><i class="bi bi-check-circle-fill me-2"></i><?= $msg_success ?></div>
                    <?php endif; ?>
                    <?php if ($msg_error): ?>
                        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= $msg_error ?></div>
                    <?php endif; ?>

                    <p class="text-muted mb-3">
                        Akun terdaftar: <strong><?= htmlspecialchars($pemilikUser['username'] ?? '-') ?></strong>
                    </p>

                    <form method="POST" action="" onsubmit="return confirm('Yakin ingin mengganti password akun ini?')">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Password Baru</label>
                                <input type="text" name="new_password" class="form-control" placeholder="Masukkan password baru (min. 6 karakter)" required>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-danger w-100">
                                    <i class="bi bi-key me-1"></i> Ganti Password
                                </button>
                            </div>
                        </div>
                    </form>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
