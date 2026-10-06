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

if (!$umkm || $umkm['status'] !== 'MENUNGGU VERIFIKASI') {
    header("Location: umkm.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action']; // 'terima' atau 'tolak'
    
    if ($action === 'terima') {
        $stmtUpdate = $pdo->prepare("UPDATE umkm SET status = 'TERVERIFIKASI', alasan_penolakan = NULL WHERE id = :id");
        $stmtUpdate->bindParam(':id', $id);
        $stmtUpdate->execute();
        
        // Log aktivitas
        $aktivitas = "Memverifikasi UMKM: " . $umkm['nama_usaha'];
        $stmtLog = $pdo->prepare("INSERT INTO log_aktivitas (user_id, aktivitas) VALUES (:user_id, :aktivitas)");
        $stmtLog->execute([':user_id' => $_SESSION['user_id'], ':aktivitas' => $aktivitas]);

        header("Location: umkm.php?msg=edit_success");
        exit;
    } elseif ($action === 'tolak') {
        $alasan = $_POST['alasan_penolakan'];
        $stmtUpdate = $pdo->prepare("UPDATE umkm SET status = 'DITOLAK', alasan_penolakan = :alasan WHERE id = :id");
        $stmtUpdate->bindParam(':alasan', $alasan);
        $stmtUpdate->bindParam(':id', $id);
        $stmtUpdate->execute();
        
        // Log aktivitas
        $aktivitas = "Menolak UMKM: " . $umkm['nama_usaha'];
        $stmtLog = $pdo->prepare("INSERT INTO log_aktivitas (user_id, aktivitas) VALUES (:user_id, :aktivitas)");
        $stmtLog->execute([':user_id' => $_SESSION['user_id'], ':aktivitas' => $aktivitas]);

        header("Location: umkm.php?msg=edit_success");
        exit;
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
                <h1 class="h2 fw-normal text-white">Verifikasi UMKM</h1>
                <a href="umkm.php" class="btn btn-light text-teal fw-bold">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div> 
            <div class="row">
                <div class="col-md-8">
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
                
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 border-top border-primary border-3">
                        <div class="card-body">
                            <h5 class="fw-bold mb-3">Tindakan Verifikasi</h5>
                            
                            <!-- Form Terima -->
                            <form method="POST" action="" class="mb-3">
                                <input type="hidden" name="action" value="terima">
                                <button type="submit" class="btn btn-success w-100" onclick="return confirm('Anda yakin ingin MENYETUJUI pendaftaran ini?')">
                                    <i class="bi bi-check-circle me-1"></i> Terima & Verifikasi
                                </button>
                            </form>
                            
                            <hr>
                            
                            <!-- Form Tolak -->
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="tolak">
                                <div class="mb-3">
                                    <label class="form-label fw-bold text-danger">Atau Tolak Pendaftaran</label>
                                    <textarea name="alasan_penolakan" class="form-control" rows="3" placeholder="Tuliskan alasan penolakan agar pelaku dapat memperbaiki datanya..." required></textarea>
                                </div>
                                <button type="submit" class="btn btn-danger w-100" onclick="return confirm('Anda yakin ingin MENOLAK pendaftaran ini?')">
                                    <i class="bi bi-x-circle me-1"></i> Tolak
                                </button>
                            </form>
                            
                        </div>
                    </div>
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
