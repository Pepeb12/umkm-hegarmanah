<?php
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kategori = trim($_POST['nama_kategori']);

    if (empty($nama_kategori)) {
        $error = "Nama kategori wajib diisi!";
    } else {
        // Generate kode kategori
        $stmtId = $pdo->query("SELECT MAX(id) FROM kategori");
        $maxId = $stmtId->fetchColumn();
        $nextId = $maxId ? $maxId + 1 : 1;
        $kode_kategori = 'KAT-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori, kode_kategori) VALUES (:nama_kategori, :kode_kategori)");
        $stmt->bindParam(':nama_kategori', $nama_kategori);
        $stmt->bindParam(':kode_kategori', $kode_kategori);

        if ($stmt->execute()) {
            header("Location: kategori.php?msg=add_success");
            exit;
        } else {
            $error = "Terjadi kesalahan saat menyimpan data.";
        }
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
                <h1 class="h2 fw-normal text-white">Tambah Kategori</h1>
                <a href="kategori.php" class="btn btn-light text-teal fw-bold">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="card shadow-sm border-0" style="max-width: 600px;">
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="nama_kategori" class="form-label">Nama Kategori</label>
                            <input type="text" class="form-control" id="nama_kategori" name="nama_kategori" required>
                        </div>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-save"></i> Simpan
                        </button>
                    </form>
                </div>
            </div>
          </div>
        </main>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>