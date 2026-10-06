<?php
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';

$error = '';

if (!isset($_GET['id'])) {
    header("Location: kategori.php");
    exit;
}

$id = $_GET['id'];

// Ambil data kategori yang ada
$stmt = $pdo->prepare("SELECT * FROM kategori WHERE id = :id");
$stmt->bindParam(':id', $id);
$stmt->execute();
$kategori = $stmt->fetch();

if (!$kategori) {
    header("Location: kategori.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kategori = trim($_POST['nama_kategori']);

    if (empty($nama_kategori)) {
        $error = "Nama kategori wajib diisi!";
    } else {
        $updateStmt = $pdo->prepare("UPDATE kategori SET nama_kategori = :nama_kategori WHERE id = :id");
        $updateStmt->bindParam(':nama_kategori', $nama_kategori);
        $updateStmt->bindParam(':id', $id);
        
        if ($updateStmt->execute()) {
            header("Location: kategori.php?msg=edit_success");
            exit;
        } else {
            $error = "Terjadi kesalahan saat mengupdate data.";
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
                <h1 class="h2 fw-normal text-white">Edit Kategori</h1>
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
                            <input type="text" class="form-control" id="nama_kategori" name="nama_kategori" value="<?= htmlspecialchars($kategori['nama_kategori']) ?>" required>
                        </div>
                        <button type="submit" class="btn btn-warning text-white">
                            <i class="bi bi-save"></i> Update
                        </button>
                    </form>
                </div>
            </div>
          </div>
        </main>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
