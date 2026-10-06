<?php
session_start();
require_once '../koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pelaku') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil data umkm milik user ini untuk mendapatkan umkm_id
$stmt = $pdo->prepare("SELECT id FROM umkm WHERE user_id = :user_id");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$umkm = $stmt->fetch();

if (!$umkm) {
    // Jika belum mengisi profil, arahkan ke profil_usaha.php
    header("Location: profil_usaha.php");
    exit;
}

$umkm_id = $umkm['id'];
$success_msg = '';
$error_msg = '';
$target_dir = "../uploads/produk/";

// Create directory if not exists
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}

// Proses form tambah/edit/hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action === 'add' || $action === 'edit') {
            $nama_produk = trim($_POST['nama_produk']);
            $harga = str_replace(['.', ','], '', $_POST['harga']); // bersihkan format uang
            $deskripsi = trim($_POST['deskripsi']);
            $produk_id = isset($_POST['produk_id']) ? $_POST['produk_id'] : null;

            if (empty($nama_produk) || empty($harga)) {
                $error_msg = "Nama Produk dan Harga wajib diisi!";
            } else {
                $foto_name = '';

                // Handle file upload
                if (isset($_FILES['foto_produk']) && $_FILES['foto_produk']['error'] === UPLOAD_ERR_OK) {
                    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
                    if (in_array($_FILES['foto_produk']['type'], $allowedTypes) && $_FILES['foto_produk']['size'] <= 2 * 1024 * 1024) {
                        $foto_name = time() . '_' . basename($_FILES['foto_produk']['name']);
                        move_uploaded_file($_FILES['foto_produk']['tmp_name'], $target_dir . $foto_name);
                    } else {
                        $error_msg = "Format foto tidak valid atau lebih dari 2MB.";
                    }
                }

                if (empty($error_msg)) {
                    if ($action === 'add') {
                        // Generate kode produk
                        $stmtKat = $pdo->prepare("SELECT k.kode_kategori FROM umkm u JOIN kategori k ON u.kategori_id = k.id WHERE u.id = ?");
                        $stmtKat->execute([$umkm_id]);
                        $kode_kat = $stmtKat->fetchColumn();
                        if (!$kode_kat) $kode_kat = 'KAT-000';

                        // Generate urutan berdasarkan produk yang sudah ada di kategori ini
                        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM produk p JOIN umkm u ON p.umkm_id = u.id JOIN kategori k ON u.kategori_id = k.id WHERE k.kode_kategori = ?");
                        $stmtCount->execute([$kode_kat]);
                        $countProd = $stmtCount->fetchColumn() + 1;
                        $kode_produk = 'PRD-' . $kode_kat . '-' . str_pad($countProd, 4, '0', STR_PAD_LEFT);

                        $stmtInsert = $pdo->prepare("INSERT INTO produk (umkm_id, nama_produk, harga, deskripsi, foto_produk, kode_produk) VALUES (:umkm_id, :nama, :harga, :deskripsi, :foto, :kode_produk)");
                        $stmtInsert->execute([
                            ':umkm_id' => $umkm_id,
                            ':nama' => $nama_produk,
                            ':harga' => $harga,
                            ':deskripsi' => $deskripsi,
                            ':foto' => $foto_name,
                            ':kode_produk' => $kode_produk
                        ]);
                        $success_msg = "Produk berhasil ditambahkan.";
                    } elseif ($action === 'edit' && $produk_id) {
                        // Ambil foto lama
                        $stmtOldFoto = $pdo->prepare("SELECT foto_produk FROM produk WHERE id = :id AND umkm_id = :umkm_id");
                        $stmtOldFoto->execute([':id' => $produk_id, ':umkm_id' => $umkm_id]);
                        $oldFoto = $stmtOldFoto->fetchColumn();

                        if ($foto_name !== '') {
                            // Update dengan foto baru
                            $stmtUpdate = $pdo->prepare("UPDATE produk SET nama_produk = :nama, harga = :harga, deskripsi = :deskripsi, foto_produk = :foto WHERE id = :id AND umkm_id = :umkm_id");
                            $stmtUpdate->execute([
                                ':nama' => $nama_produk,
                                ':harga' => $harga,
                                ':deskripsi' => $deskripsi,
                                ':foto' => $foto_name,
                                ':id' => $produk_id,
                                ':umkm_id' => $umkm_id
                            ]);
                            // Hapus foto lama
                            if ($oldFoto && file_exists($target_dir . $oldFoto)) {
                                unlink($target_dir . $oldFoto);
                            }
                        } else {
                            // Update tanpa foto
                            $stmtUpdate = $pdo->prepare("UPDATE produk SET nama_produk = :nama, harga = :harga, deskripsi = :deskripsi WHERE id = :id AND umkm_id = :umkm_id");
                            $stmtUpdate->execute([
                                ':nama' => $nama_produk,
                                ':harga' => $harga,
                                ':deskripsi' => $deskripsi,
                                ':id' => $produk_id,
                                ':umkm_id' => $umkm_id
                            ]);
                        }
                        $success_msg = "Produk berhasil diperbarui.";
                    }
                }
            }
        } elseif ($action === 'delete') {
            $produk_id = $_POST['produk_id'];
            
            // Hapus foto
            $stmtFoto = $pdo->prepare("SELECT foto_produk FROM produk WHERE id = :id AND umkm_id = :umkm_id");
            $stmtFoto->execute([':id' => $produk_id, ':umkm_id' => $umkm_id]);
            $fotoToDelete = $stmtFoto->fetchColumn();
            
            if ($fotoToDelete && file_exists($target_dir . $fotoToDelete)) {
                unlink($target_dir . $fotoToDelete);
            }

            // Hapus data
            $stmtDel = $pdo->prepare("DELETE FROM produk WHERE id = :id AND umkm_id = :umkm_id");
            $stmtDel->execute([':id' => $produk_id, ':umkm_id' => $umkm_id]);
            $success_msg = "Produk berhasil dihapus.";
        }
    }
}

// Ambil daftar produk
$stmtProduk = $pdo->prepare("SELECT * FROM produk WHERE umkm_id = :umkm_id ORDER BY id DESC");
$stmtProduk->execute([':umkm_id' => $umkm_id]);
$produkList = $stmtProduk->fetchAll();

require_once 'includes/header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once 'includes/sidebar.php'; ?>

        <main class="col-md-8 ms-sm-auto col-lg-9 px-md-4 py-4 bg-transparent min-vh-100">
          <div style="background-color: var(--teal); color: white; border-radius: 2.5rem; padding: 2rem; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 4px solid white; min-height: 90vh;">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center mb-4 border-bottom border-light pb-3">
                <h1 class="h2 fw-normal text-white">Produk Saya</h1>
                <button type="button" class="btn btn-light text-teal fw-bold" data-bs-toggle="modal" data-bs-target="#produkModal" onclick="resetForm()">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Produk Baru
                </button>
            </div>

            <?php if ($success_msg): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <?= htmlspecialchars($success_msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if ($error_msg): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($error_msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background-color: var(--navy); color: white;">
                                <tr>
                                    <th>No</th>
                                    <th>Kode Produk</th>
                                    <th>Foto</th>
                                    <th>Nama Produk</th>
                                    <th>Harga</th>
                                    <th>Deskripsi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($produkList) > 0): ?>
                                    <?php $no = 1; foreach ($produkList as $p): ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($p['kode_produk'] ?? '-') ?></span></td>
                                            <td>
                                                <?php if ($p['foto_produk']): ?>
                                                    <img src="../uploads/produk/<?= htmlspecialchars($p['foto_produk']) ?>" alt="Foto" width="50" height="50" class="rounded object-fit-cover">
                                                <?php else: ?>
                                                    <div class="bg-secondary text-white rounded d-flex align-items-center justify-content-center" style="width:50px; height:50px;"><i class="bi bi-image"></i></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-bold"><?= htmlspecialchars($p['nama_produk']) ?></td>
                                            <td>Rp <?= number_format($p['harga'], 0, ',', '.') ?></td>
                                            <td><small class="text-muted"><?= htmlspecialchars(substr($p['deskripsi'], 0, 50)) ?><?= strlen($p['deskripsi']) > 50 ? '...' : '' ?></small></td>
                                            <td>
                                                <button class="btn btn-sm btn-teal" onclick="editProduk(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nama_produk'])) ?>', '<?= $p['harga'] ?>', '<?= htmlspecialchars(addslashes($p['deskripsi'])) ?>')">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus produk ini?');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="produk_id" value="<?= $p['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">Belum ada produk yang ditambahkan</td>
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

<!-- Modal Produk -->
<div class="modal fade" id="produkModal" tabindex="-1" aria-labelledby="produkModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" enctype="multipart/form-data">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="produkModalLabel">Tambah Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="produk_id" id="produkId" value="">
                    
                    <div class="mb-3">
                        <label class="form-label">Nama Produk *</label>
                        <input type="text" class="form-control" name="nama_produk" id="namaProduk" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Harga (Rp) *</label>
                        <input type="number" class="form-control" name="harga" id="hargaProduk" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" id="deskripsiProduk" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Foto Produk <span id="fotoRequiredLabel" class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="foto_produk" accept="image/jpeg, image/png">
                        <div class="form-text">Biarkan kosong jika tidak ingin mengubah foto (saat edit).</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-navy">Simpan Produk</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('produkModalLabel').innerText = 'Tambah Produk';
    document.getElementById('formAction').value = 'add';
    document.getElementById('produkId').value = '';
    document.getElementById('namaProduk').value = '';
    document.getElementById('hargaProduk').value = '';
    document.getElementById('deskripsiProduk').value = '';
    document.getElementById('fotoRequiredLabel').style.display = 'inline';
}

function editProduk(id, nama, harga, deskripsi) {
    document.getElementById('produkModalLabel').innerText = 'Edit Produk';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('produkId').value = id;
    document.getElementById('namaProduk').value = nama;
    document.getElementById('hargaProduk').value = harga;
    document.getElementById('deskripsiProduk').value = deskripsi;
    document.getElementById('fotoRequiredLabel').style.display = 'none';
    
    var modal = new bootstrap.Modal(document.getElementById('produkModal'));
    modal.show();
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
