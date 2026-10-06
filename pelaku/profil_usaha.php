<?php
session_start();
require_once '../koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pelaku') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil data kategori
$stmtKat = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
$kategoris = $stmtKat->fetchAll();

// Cek apakah user sudah punya data UMKM
$stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = :user_id");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$umkm = $stmt->fetch();

// Ambil data user (pemilik)
$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmtUser->execute([':id' => $user_id]);
$user_data = $stmtUser->fetch();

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
    $link_gmaps = !empty($_POST['link_gmaps']) ? trim($_POST['link_gmaps']) : null;
    $deskripsi = $_POST['deskripsi'];

    // NIK dan Nama KTP tidak diizinkan diubah jika sudah ada
    $nik = !empty($umkm['nik']) ? $umkm['nik'] : $_POST['nik'];
    $nama_ktp = !empty($umkm['nama_ktp']) ? $umkm['nama_ktp'] : $_POST['nama_ktp'];

    // Handle upload foto usaha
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

    // Handle upload foto profil
    $foto_profil = $user_data['foto_profil'] ?? null;
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $filename = $_FILES['foto_profil']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '_profil.' . $ext;
            $upload_path = '../uploads/profil/' . $new_filename;

            if (!is_dir('../uploads/profil')) {
                mkdir('../uploads/profil', 0777, true);
            }

            if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $upload_path)) {
                if ($foto_profil && file_exists('../uploads/profil/' . $foto_profil)) {
                    unlink('../uploads/profil/' . $foto_profil);
                }
                $foto_profil = $new_filename;

                // Update tabel users
                $stmtUserUpdate = $pdo->prepare("UPDATE users SET foto_profil = :foto_profil WHERE id = :id");
                $stmtUserUpdate->execute([
                    ':foto_profil' => $foto_profil,
                    ':id' => $user_id
                ]);
            } else {
                $error = "Gagal mengunggah foto profil.";
            }
        } else {
            $error = "Format foto profil tidak diizinkan. Hanya JPG, PNG, WEBP.";
        }
    }

    if (empty($error)) {
        if ($umkm) {
            // Update
            // Jika statusnya DITOLAK, kita kembalikan ke DRAFT agar bisa diajukan ulang
            // Jika status lainnya (DRAFT, MENUNGGU, TERVERIFIKASI), biarkan saja statusnya
            $new_status = ($umkm['status'] === 'DITOLAK') ? 'DRAFT' : $umkm['status'];

            $sql = "UPDATE umkm SET 
                    kategori_id = :kategori_id, nama_usaha = :nama_usaha, nama_pemilik = :nama_pemilik, 
                    no_hp = :no_hp, alamat = :alamat, link_gmaps = :link_gmaps, dusun = :dusun, rt = :rt, rw = :rw, 
                    tanggal_berdiri = :tanggal_berdiri, deskripsi = :deskripsi, foto = :foto,
                    nik = :nik, nama_ktp = :nama_ktp,
                    status = :status
                    WHERE user_id = :user_id";
            $stmtUpdate = $pdo->prepare($sql);
            $stmtUpdate->execute([
                ':kategori_id' => $kategori_id,
                ':nama_usaha' => $nama_usaha,
                ':nama_pemilik' => $nama_pemilik,
                ':no_hp' => $no_hp,
                ':alamat' => $alamat,
                ':link_gmaps' => $link_gmaps,
                ':dusun' => $dusun,
                ':rt' => $rt,
                ':rw' => $rw,
                ':tanggal_berdiri' => $tanggal_berdiri,
                ':deskripsi' => $deskripsi,
                ':foto' => $foto,
                ':nik' => $nik,
                ':nama_ktp' => $nama_ktp,
                ':status' => $new_status,
                ':user_id' => $user_id
            ]);
            $success = "Data usaha berhasil diperbarui.";
        } else {
            // Insert
            $sql = "INSERT INTO umkm (user_id, kategori_id, nama_usaha, nama_pemilik, no_hp, alamat, link_gmaps, dusun, rt, rw, tanggal_berdiri, deskripsi, foto, nik, nama_ktp, status) 
                    VALUES (:user_id, :kategori_id, :nama_usaha, :nama_pemilik, :no_hp, :alamat, :link_gmaps, :dusun, :rt, :rw, :tanggal_berdiri, :deskripsi, :foto, :nik, :nama_ktp, 'DRAFT')";
            $stmtInsert = $pdo->prepare($sql);
            $stmtInsert->execute([
                ':user_id' => $user_id,
                ':kategori_id' => $kategori_id,
                ':nama_usaha' => $nama_usaha,
                ':nama_pemilik' => $nama_pemilik,
                ':no_hp' => $no_hp,
                ':alamat' => $alamat,
                ':link_gmaps' => $link_gmaps,
                ':dusun' => $dusun,
                ':rt' => $rt,
                ':rw' => $rw,
                ':tanggal_berdiri' => $tanggal_berdiri,
                ':deskripsi' => $deskripsi,
                ':foto' => $foto,
                ':nik' => $nik,
                ':nama_ktp' => $nama_ktp
            ]);
            $success = "Data usaha berhasil disimpan.";
        }
        // Refresh data
        $stmt->execute();
        $umkm = $stmt->fetch();
        $stmtUser->execute([':id' => $user_id]);
        $user_data = $stmtUser->fetch();
    }
}

require_once 'includes/header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once 'includes/sidebar.php'; ?>

        <main class="col-md-8 ms-sm-auto col-lg-9 px-md-4 py-4 bg-transparent min-vh-100">
            <div
                style="background-color: var(--teal); color: white; border-radius: 2.5rem; padding: 2rem; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 4px solid white; min-height: 90vh;">
                <div
                    class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center mb-4 border-bottom border-light pb-3">
                    <h1 class="h2 fw-normal text-white">Profil Usaha</h1>
                    <?php if ($umkm && in_array($umkm['status'], ['DRAFT', 'DITOLAK'])): ?>
                        <a href="submit_verifikasi.php" class="btn btn-teal"
                            onclick="return confirm('Apakah Anda yakin data sudah lengkap dan ingin diverifikasi?')">
                            <i class="bi bi-send me-1"></i> Kirim Verifikasi
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i> <?= $success ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold py-3">
                        <i class="bi bi-pencil-square me-2 text-navy"></i> Form Profil Usaha
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="row mb-4 align-items-center border-bottom pb-4">
                                <div class="col-md-4 text-center">
                                    <label class="form-label fw-semibold fs-6 mb-3"><i
                                            class="bi bi-person-bounding-box text-teal me-2"></i>Foto Profil
                                        Pemilik</label>
                                    <div class="card border rounded-3 shadow-sm mx-auto" style="width: 180px;">
                                        <div class="card-body text-center p-0 position-relative">
                                            <?php if (!empty($user_data['foto_profil']) && file_exists("../uploads/profil/" . $user_data['foto_profil'])): ?>
                                                <img id="preview_profil"
                                                    src="../uploads/profil/<?= htmlspecialchars($user_data['foto_profil']) ?>"
                                                    alt="Foto Profil" class="img-fluid rounded-top"
                                                    style="height: 180px; width: 100%; object-fit: cover;">
                                            <?php else: ?>
                                                <div id="preview_placeholder_profil"
                                                    class="bg-transparent rounded-top d-flex flex-column align-items-center justify-content-center text-muted"
                                                    style="height: 180px;">
                                                    <i class="bi bi-person fs-1 text-secondary mb-2"></i>
                                                    <span>Belum ada foto</span>
                                                </div>
                                                <img id="preview_profil" src="#" alt="Preview"
                                                    class="img-fluid rounded-top d-none"
                                                    style="height: 180px; width: 100%; object-fit: cover;">
                                            <?php endif; ?>
                                        </div>
                                        <div class="card-footer bg-white border-top-0 p-2">
                                            <input type="file" name="foto_profil" id="foto_profil_upload" class="d-none"
                                                accept="image/jpeg,image/png,image/webp"
                                                onchange="previewImageProfil(this)">
                                            <button type="button"
                                                class="btn btn-sm btn-outline-secondary w-100 fw-medium text-dark rounded-3"
                                                onclick="document.getElementById('foto_profil_upload').click()">
                                                <i class="bi bi-upload me-1 text-primary"></i> Ganti Profil
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">NIK Sesuai KTP <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="nik"
                                            class="form-control <?= !empty($umkm['nik']) ? 'bg-transparent' : '' ?>"
                                            value="<?= htmlspecialchars($umkm['nik'] ?? '') ?>" required
                                            <?= !empty($umkm['nik']) ? 'readonly' : '' ?>
                                            placeholder="Masukkan 16 digit NIK">
                                        <?php if (!empty($umkm['nik'])): ?>
                                            <small class="text-danger"><i class="bi bi-lock-fill me-1"></i>NIK tidak dapat
                                                diubah</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nama Sesuai KTP <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="nama_ktp"
                                            class="form-control <?= !empty($umkm['nama_ktp']) ? 'bg-transparent' : '' ?>"
                                            value="<?= htmlspecialchars($umkm['nama_ktp'] ?? '') ?>" required
                                            <?= !empty($umkm['nama_ktp']) ? 'readonly' : '' ?>
                                            placeholder="Masukkan nama lengkap">
                                        <?php if (!empty($umkm['nama_ktp'])): ?>
                                            <small class="text-danger"><i class="bi bi-lock-fill me-1"></i>Nama KTP tidak
                                                dapat diubah</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <hr class="mb-4">

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Nama Usaha <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="nama_usaha" class="form-control"
                                        value="<?= htmlspecialchars($umkm['nama_usaha'] ?? '') ?>" required
                                        placeholder="Contoh: Keripik Pisang Berkah">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Nama Pemilik / Panggilan <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="nama_pemilik" class="form-control"
                                        value="<?= htmlspecialchars($umkm['nama_pemilik'] ?? '') ?>" required
                                        placeholder="Contoh: Ibu Siti">
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Kategori <span
                                            class="text-danger">*</span></label>
                                    <select name="kategori_id" class="form-select" required>
                                        <option value="">-- Pilih Kategori --</option>
                                        <?php foreach ($kategoris as $k): ?>
                                            <option value="<?= $k['id'] ?>" <?= ($umkm['kategori_id'] ?? '') == $k['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($k['nama_kategori']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">No. HP/WhatsApp <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="no_hp" class="form-control"
                                        value="<?= htmlspecialchars($umkm['no_hp'] ?? '') ?>" required
                                        placeholder="Contoh: 081234567890">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Alamat Lengkap <span
                                        class="text-danger">*</span></label>
                                <textarea name="alamat" class="form-control" rows="2" required
                                    placeholder="Nama Jalan / Patokan rumah"><?= htmlspecialchars($umkm['alamat'] ?? '') ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Link Google Maps <small class="text-muted">(Opsional)</small></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="bi bi-geo-alt-fill text-danger"></i></span>
                                    <input type="url" name="link_gmaps" class="form-control" placeholder="Contoh: https://maps.app.goo.gl/..." value="<?= htmlspecialchars($umkm['link_gmaps'] ?? '') ?>">
                                </div>
                                <small class="text-muted">Buka lokasi usaha di Google Maps, klik Bagikan > Salin Link.</small>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Dusun <span
                                            class="text-danger">*</span></label>
                                    <select name="dusun" class="form-select" required>
                                        <option value="">-- Pilih Dusun --</option>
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
                                    <label class="form-label fw-semibold">RW <span class="text-danger">*</span></label>
                                    <select name="rw" class="form-select" required>
                                        <option value="">-- Pilih RW --</option>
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
                                    <label class="form-label fw-semibold">RT</label>
                                    <input type="text" name="rt" class="form-control"
                                        value="<?= htmlspecialchars($umkm['rt'] ?? '') ?>" placeholder="Contoh: 01">
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Tanggal Berdiri</label>
                                    <input type="date" name="tanggal_berdiri" class="form-control"
                                        value="<?= htmlspecialchars($umkm['tanggal_berdiri'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold fs-6 mb-3"><i
                                            class="bi bi-camera text-teal me-2"></i>Foto Usaha</label>

                                    <div class="card border rounded-3 shadow-sm">
                                        <div class="card-body text-center p-0 position-relative">
                                            <?php if (!empty($umkm['foto']) && file_exists("../uploads/umkm/" . $umkm['foto'])): ?>
                                                <img id="preview_foto"
                                                    src="../uploads/umkm/<?= htmlspecialchars($umkm['foto']) ?>"
                                                    alt="Foto Usaha" class="img-fluid rounded-top"
                                                    style="height: 180px; width: 100%; object-fit: cover;">
                                            <?php else: ?>
                                                <div id="preview_placeholder"
                                                    class="bg-transparent rounded-top d-flex flex-column align-items-center justify-content-center text-muted"
                                                    style="height: 180px;">
                                                    <i class="bi bi-image fs-1 text-secondary mb-2"></i>
                                                    <span>Belum ada foto</span>
                                                </div>
                                                <img id="preview_foto" src="#" alt="Preview"
                                                    class="img-fluid rounded-top d-none"
                                                    style="height: 180px; width: 100%; object-fit: cover;">
                                            <?php endif; ?>
                                        </div>
                                        <div class="card-footer bg-white border-top-0 p-3">
                                            <input type="file" name="foto" id="foto_upload" class="d-none"
                                                accept="image/jpeg,image/png,image/webp" onchange="previewImage(this)">
                                            <button type="button"
                                                class="btn btn-outline-secondary w-100 py-2 fw-medium text-dark rounded-3"
                                                onclick="document.getElementById('foto_upload').click()">
                                                <i class="bi bi-upload me-2 text-primary"></i> Ganti Foto
                                            </button>
                                            <small class="text-muted d-block mt-2 text-center">Format: JPG, PNG, WEBP.
                                                (Max 2MB)</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Deskripsi Usaha <span
                                        class="text-danger">*</span></label>
                                <textarea name="deskripsi" class="form-control" rows="4" required
                                    placeholder="Ceritakan secara singkat tentang usaha Anda..."><?= htmlspecialchars($umkm['deskripsi'] ?? '') ?></textarea>
                            </div>

                            <hr>

                            <button type="submit" class="btn btn-navy px-4 py-2">
                                <i class="bi bi-save me-2"></i> Simpan Perubahan
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function previewImageProfil(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function (e) {
                var img = document.getElementById('preview_profil');
                if (img) {
                    img.src = e.target.result;
                    img.classList.remove('d-none');
                }
                var placeholder = document.getElementById('preview_placeholder_profil');
                if (placeholder) {
                    placeholder.classList.add('d-none');
                }
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function (e) {
                var img = document.getElementById('preview_foto');
                if (img) {
                    img.src = e.target.result;
                    img.classList.remove('d-none');
                }
                var placeholder = document.getElementById('preview_placeholder');
                if (placeholder) {
                    placeholder.classList.add('d-none');
                }
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
</body>

</html>