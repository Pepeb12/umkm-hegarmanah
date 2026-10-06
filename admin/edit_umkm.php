<?php
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';

if (!isset($_GET['id'])) {
    header("Location: umkm.php");
    exit;
}

$id = $_GET['id'];

// Ambil data kategori
$stmtKat = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
$kategoris = $stmtKat->fetchAll();

// Ambil data UMKM
$stmt = $pdo->prepare("SELECT * FROM umkm WHERE id = :id");
$stmt->bindParam(':id', $id);
$stmt->execute();
$umkm = $stmt->fetch();

if (!$umkm) {
    header("Location: umkm.php");
    exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_usaha = $_POST['nama_usaha'];
    $nama_pemilik = $_POST['nama_pemilik'];
    $kategori_id = $_POST['kategori_id'];
    $no_hp = $_POST['no_hp'];
    $alamat = $_POST['alamat'];
    $dusun = $_POST['dusun'];
    $rt = $_POST['rt'];
    $rw = $_POST['rw'];
    $tanggal_berdiri = !empty($_POST['tanggal_berdiri']) ? $_POST['tanggal_berdiri'] : null;
    $deskripsi = $_POST['deskripsi'];
    $nik = $_POST['nik'];
    $nama_ktp = $_POST['nama_ktp'];
    $status = $_POST['status'];

    // Handle upload foto
    $foto = $umkm['foto'] ?? null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $filename = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = '../uploads/umkm/' . $new_filename;

            if (!is_dir('../uploads/umkm')) {
                mkdir('../uploads/umkm', 0777, true);
            }

            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                // Hapus foto lama jika ada
                if ($foto && file_exists('../uploads/umkm/' . $foto)) {
                    unlink('../uploads/umkm/' . $foto);
                }
                $foto = $new_filename;
            } else {
                $error = "Gagal mengunggah foto.";
            }
        } else {
            $error = "Format foto tidak diizinkan. Hanya JPG, PNG, WEBP.";
        }
    }

    if (empty($error)) {
        // Update
        $sql = "UPDATE umkm SET 
                kategori_id = :kategori_id, nama_usaha = :nama_usaha, nama_pemilik = :nama_pemilik, 
                no_hp = :no_hp, alamat = :alamat, dusun = :dusun, rt = :rt, rw = :rw, 
                tanggal_berdiri = :tanggal_berdiri, deskripsi = :deskripsi, foto = :foto,
                nik = :nik, nama_ktp = :nama_ktp, status = :status
                WHERE id = :id";
        $stmtUpdate = $pdo->prepare($sql);
        $stmtUpdate->execute([
            ':kategori_id' => $kategori_id,
            ':nama_usaha' => $nama_usaha,
            ':nama_pemilik' => $nama_pemilik,
            ':no_hp' => $no_hp,
            ':alamat' => $alamat,
            ':dusun' => $dusun,
            ':rt' => $rt,
            ':rw' => $rw,
            ':tanggal_berdiri' => $tanggal_berdiri,
            ':deskripsi' => $deskripsi,
            ':foto' => $foto,
            ':nik' => $nik,
            ':nama_ktp' => $nama_ktp,
            ':status' => $status,
            ':id' => $id
        ]);
        $success = "Data UMKM berhasil diperbarui.";

        // Refresh data
        $stmt->execute();
        $umkm = $stmt->fetch();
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
                <h1 class="h2 fw-normal text-white">Edit Data UMKM</h1>
                <a href="umkm.php" class="btn btn-light text-teal fw-bold">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">NIK Sesuai KTP *</label>
                                <input type="text" name="nik" class="form-control"
                                    value="<?= htmlspecialchars($umkm['nik'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nama Sesuai KTP *</label>
                                <input type="text" name="nama_ktp" class="form-control"
                                    value="<?= htmlspecialchars($umkm['nama_ktp'] ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Usaha *</label>
                                <input type="text" name="nama_usaha" class="form-control"
                                    value="<?= htmlspecialchars($umkm['nama_usaha'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nama Pemilik / Panggilan *</label>
                                <input type="text" name="nama_pemilik" class="form-control"
                                    value="<?= htmlspecialchars($umkm['nama_pemilik'] ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Kategori *</label>
                                <select name="kategori_id" class="form-select" required>
                                    <option value="">Pilih Kategori</option>
                                    <?php foreach ($kategoris as $k): ?>
                                        <option value="<?= $k['id'] ?>" <?= ($umkm['kategori_id'] ?? '') == $k['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($k['nama_kategori']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. HP/WhatsApp *</label>
                                <input type="text" name="no_hp" class="form-control"
                                    value="<?= htmlspecialchars($umkm['no_hp'] ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Alamat Lengkap *</label>
                            <textarea name="alamat" class="form-control" rows="2"
                                required><?= htmlspecialchars($umkm['alamat'] ?? '') ?></textarea>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Dusun *</label>
                                <select name="dusun" class="form-select" required>
                                    <option value="">Pilih Dusun</option>
                                    <?php
                                    $dusunList = ['Dusun I', 'Dusun II', 'Dusun III'];
                                    foreach ($dusunList as $d): ?>
                                        <option value="<?= $d ?>" <?= ($umkm['dusun'] ?? '') === $d ? 'selected' : '' ?>>
                                            <?= $d ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">RW *</label>
                                <select name="rw" class="form-select" required>
                                    <option value="">Pilih RW</option>
                                    <?php
                                    for ($i = 1; $i <= 14; $i++):
                                        $rwVal = str_pad($i, 2, '0', STR_PAD_LEFT);
                                        ?>
                                        <option value="<?= $rwVal ?>" <?= ($umkm['rw'] ?? '') === $rwVal ? 'selected' : '' ?>>
                                            RW <?= $rwVal ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">RT</label>
                                <input type="text" name="rt" class="form-control"
                                    value="<?= htmlspecialchars($umkm['rt'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Tanggal Berdiri</label>
                                <input type="date" name="tanggal_berdiri" class="form-control"
                                    value="<?= htmlspecialchars($umkm['tanggal_berdiri'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select" required>
                                    <option value="DRAFT" <?= $umkm['status'] === 'DRAFT' ? 'selected' : '' ?>>Draft
                                    </option>
                                    <option value="MENUNGGU VERIFIKASI" <?= $umkm['status'] === 'MENUNGGU VERIFIKASI' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                                    <option value="TERVERIFIKASI" <?= $umkm['status'] === 'TERVERIFIKASI' ? 'selected' : '' ?>>Terverifikasi</option>
                                    <option value="DITOLAK" <?= $umkm['status'] === 'DITOLAK' ? 'selected' : '' ?>>Ditolak
                                    </option>
                                    <option value="NONAKTIF" <?= $umkm['status'] === 'NONAKTIF' ? 'selected' : '' ?>>
                                        Nonaktif</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Foto Usaha</label>
                                <input type="file" name="foto" class="form-control"
                                    accept="image/jpeg,image/png,image/webp">
                                <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto</small>
                                <?php if (!empty($umkm['foto'])): ?>
                                    <div class="mt-2">
                                        <img src="../uploads/umkm/<?= htmlspecialchars($umkm['foto']) ?>" alt="Foto Usaha"
                                            class="img-thumbnail" style="max-height: 100px;">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Deskripsi Usaha *</label>
                            <textarea name="deskripsi" class="form-control" rows="4"
                                required><?= htmlspecialchars($umkm['deskripsi'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>

          </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>