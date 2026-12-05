<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
require_once '../koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if (($_SESSION['role'] ?? '') === 'admin') {
    header("Location: ../admin/dashboard.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'pelaku') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$reset_notif = '';

// Ambil data umkm milik user ini
$stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = :user_id");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$umkm = $stmt->fetch();

// Proses Pemilik UMKM Meminta Reset Password dari Dashboard (Berlaku 3 Menit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['minta_reset_dashboard'])) {
    $token = bin2hex(random_bytes(24));
    $otp   = (string)random_int(100000, 999999);

    $stmtUpd = $pdo->prepare("
        UPDATE users 
        SET status_reset_password = 'PENDING',
            reset_token = :token,
            reset_otp = :otp,
            reset_expires_at = DATE_ADD(NOW(), INTERVAL 3 MINUTE)
        WHERE id = :uid
    ");
    $stmtUpd->execute([
        ':token' => $token,
        ':otp'   => $otp,
        ':uid'   => $user_id
    ]);

    $reset_notif = 'Permintaan reset password berhasil diajukan! Silakan konfirmasi ke WhatsApp Admin agar dikirimkan tautan/kode OTP verifikasi (berlaku 3 menit).';
}

// Ambil status reset password & username user ini
$stmtUser = $pdo->prepare("SELECT username, status_reset_password, reset_updated_at FROM users WHERE id = :uid");
$stmtUser->execute([':uid' => $user_id]);
$userRow = $stmtUser->fetch();
$statusReset = $userRow['status_reset_password'] ?? 'NONE';

// Siapkan URL WhatsApp Admin (+62 838-1606-1669)
$namaPemilik = $umkm['nama_pemilik'] ?? $userRow['username'];
$namaUsaha   = $umkm['nama_usaha'] ?? 'UMKM Desa Hegarmanah';
$pesanWaAdmin = "Halo Admin UMKM Desa Hegarmanah,\nSaya *{$namaPemilik}* (Usaha: *{$namaUsaha}*, Email: {$userRow['username']}) mengajukan permintaan *Reset Password* melalui Dashboard.\nMohon kirimkan pemberitahuan & kode OTP verifikasi ke nomor WhatsApp terdaftar saya.";
$waAdminLink  = "https://wa.me/6283816061669?text=" . urlencode($pesanWaAdmin);

// Hitung kelengkapan profil
$kelengkapan = 0;
$total_fields = 10;
$fields_to_check = ['nama_usaha', 'nama_pemilik', 'no_hp', 'alamat', 'dusun', 'rt', 'rw', 'tanggal_berdiri', 'deskripsi', 'foto'];

if ($umkm) {
    $filled_fields = 0;
    foreach ($fields_to_check as $field) {
        if (!empty($umkm[$field])) {
            $filled_fields++;
        }
    }
    $kelengkapan = round(($filled_fields / $total_fields) * 100);
}

// Hitung statistik jika UMKM sudah ada
$jml_produk = 0;
$jml_foto = 0;
$dilihat = 0;
if ($umkm) {
    $stmtProd = $pdo->prepare("SELECT COUNT(*) FROM produk WHERE umkm_id = :umkm_id");
    $stmtProd->execute([':umkm_id' => $umkm['id']]);
    $jml_produk = $stmtProd->fetchColumn();

    $stmtFoto = $pdo->prepare("SELECT COUNT(*) FROM produk WHERE umkm_id = :umkm_id AND foto_produk IS NOT NULL AND foto_produk != ''");
    $stmtFoto->execute([':umkm_id' => $umkm['id']]);
    $jml_foto = $stmtFoto->fetchColumn();

    if (!empty($umkm['foto'])) {
        $jml_foto++;
    }

    $dilihat = isset($umkm['dilihat']) ? $umkm['dilihat'] : 0;
}

require_once 'includes/header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once 'includes/sidebar.php'; ?>

        <main class="col-md-8 ms-sm-auto col-lg-9 px-md-4 py-4 bg-transparent min-vh-100">
            <div style="background-color: var(--teal); color: white; border-radius: 2.5rem; padding: 2rem; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 4px solid white; min-height: 90vh;">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center mb-4 border-bottom border-light pb-3">
                    <h1 class="h2 fw-normal text-white">Dashboard UMKM</h1>
                </div>

                <?php if (!empty($reset_notif)): ?>
                    <div class="alert alert-info border-0 shadow-sm fw-semibold">
                        <i class="bi bi-info-circle-fill me-2"></i><?= htmlspecialchars($reset_notif) ?>
                    </div>
                <?php endif; ?>

                <!-- Kartu Keamanan Akun & Pengajuan Reset Password -->
                <div class="card border-0 shadow-sm mb-4 bg-white text-dark">
                    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <h6 class="fw-bold text-navy mb-1"><i class="bi bi-key-fill me-2 text-warning"></i>Keamanan Akun & Reset Password</h6>
                            <?php if ($statusReset === 'PENDING'): ?>
                                <p class="mb-0 small text-muted">Status: <span class="badge bg-warning text-dark">Menunggu Verifikasi</span> — Silakan hubungi Admin via WhatsApp untuk menerima tautan/kode OTP verifikasi (berlaku 3 menit).</p>
                            <?php elseif ($statusReset === 'SENT'): ?>
                                <p class="mb-0 small text-success fw-semibold">Status: <span class="badge bg-info text-dark">Pemberitahuan Terkirim</span> — Silakan cek pesan WhatsApp dari Admin untuk verifikasi & membuat password baru (berlaku 3 menit).</p>
                            <?php elseif ($statusReset === 'COMPLETED'): ?>
                                <p class="mb-0 small text-success fw-semibold">Status: <span class="badge bg-success">Password Diperbarui</span> — Kata sandi Anda telah berhasil diperbarui secara terenkripsi.</p>
                            <?php else: ?>
                                <p class="mb-0 small text-muted">Ingin mengganti kata sandi akun Anda? Ajukan reset password untuk mendapatkan verifikasi melalui WhatsApp.</p>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($statusReset === 'PENDING' || $statusReset === 'SENT'): ?>
                                <a href="<?= htmlspecialchars($waAdminLink) ?>" target="_blank" class="btn btn-success btn-sm fw-bold">
                                    <i class="bi bi-whatsapp me-1"></i> Hubungi Admin
                                </a>
                                <a href="../reset_password.php?email=<?= urlencode($userRow['username']) ?>" class="btn btn-navy btn-sm fw-bold text-white" style="background-color: var(--navy);">
                                    <i class="bi bi-shield-check me-1"></i> Verifikasi & Buat Password Baru
                                </a>
                            <?php else: ?>
                                <form method="POST" action="" onsubmit="return confirm('Ajukan permintaan reset password untuk akun Anda?')">
                                    <button type="submit" name="minta_reset_dashboard" class="btn btn-outline-warning text-dark btn-sm fw-bold">
                                        <i class="bi bi-arrow-repeat me-1"></i> Ajukan Reset Password
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if (!$umkm): ?>
                    <div class="alert alert-warning border-0">
                        <h4 class="alert-heading fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Selamat Datang!</h4>
                        <p>Anda belum melengkapi data profil UMKM Anda. Silakan isi data UMKM Anda terlebih dahulu agar dapat diverifikasi dan ditampilkan di halaman publik</p>
                        <hr>
                        <a href="profil_usaha.php" class="btn btn-teal fw-bold">Isi Data UMKM Sekarang <i class="bi bi-arrow-right ms-1"></i></a>
                    </div>
                <?php else: ?>
                    <!-- Status Bar -->
                    <div class="card border-0 mb-4">
                        <div class="card-body d-flex align-items-center justify-content-between flex-wrap">
                            <div>
                                <h5 class="mb-1 text-muted">Status Usaha:
                                    <?php if ($umkm['status'] === 'DRAFT'): ?>
                                        <span class="badge bg-secondary">DRAFT</span>
                                    <?php elseif ($umkm['status'] === 'MENUNGGU VERIFIKASI'): ?>
                                        <span class="badge badge-orange">MENUNGGU VERIFIKASI</span>
                                    <?php elseif ($umkm['status'] === 'TERVERIFIKASI'): ?>
                                        <span class="badge badge-teal"><i class="bi bi-check-circle me-1"></i>TERVERIFIKASI</span>
                                    <?php elseif ($umkm['status'] === 'DITOLAK'): ?>
                                        <span class="badge badge-red">DITOLAK</span>
                                    <?php elseif ($umkm['status'] === 'NONAKTIF'): ?>
                                        <span class="badge bg-dark">NONAKTIF</span>
                                    <?php endif; ?>
                                </h5>
                                <?php if ($umkm['status'] === 'TERVERIFIKASI'): ?>
                                    <p class="mb-0 text-teal fw-bold">Usaha Anda telah tampil di halaman publik</p>
                                <?php elseif ($umkm['status'] === 'DRAFT'): ?>
                                    <p class="mb-0">Data Anda masih draft. Pastikan lengkap sebelum kirim verifikasi</p>
                                <?php elseif ($umkm['status'] === 'MENUNGGU VERIFIKASI'): ?>
                                    <p class="mb-0">Data sedang ditinjau oleh Admin. Harap bersabar</p>
                                <?php elseif ($umkm['status'] === 'DITOLAK'): ?>
                                    <p class="mb-1 text-red">Pendaftaran ditolak karena: <strong><?= htmlspecialchars($umkm['alasan_penolakan']) ?></strong></p>
                                    <a href="profil_usaha.php" class="btn btn-sm btn-orange">Perbaiki Data</a>
                                <?php endif; ?>
                            </div>
                            <?php if ($umkm['status'] === 'DRAFT' || $umkm['status'] === 'DITOLAK'): ?>
                                <div class="mt-3 mt-md-0">
                                    <a href="submit_verifikasi.php" class="btn btn-teal" onclick="return confirm('Kirim data untuk diverifikasi? Pastikan data sudah benar.')">
                                        <i class="bi bi-send-fill me-1"></i> Kirim Verifikasi
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Statistik -->
                    <div class="row g-0 mb-4 bg-white rounded shadow-sm border overflow-hidden">
                        <div class="col-md-4">
                            <div class="card h-100 bg-white border-0 rounded-0 border-0 border-end border-bottom" style="border-left: 4px solid var(--navy) !important;">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title text-uppercase text-muted">Produk</h6>
                                            <h2 class="display-4 fw-bold mb-0 text-navy"><?= $jml_produk ?></h2>
                                        </div>
                                        <div class="stat-icon navy flex-shrink-0">
                                            <i class="bi bi-box-seam"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent border-top-0 d-flex align-items-center justify-content-between">
                                    <a class="small text-navy stretched-link text-decoration-none fw-bold" href="produk.php">Lihat Detail</a>
                                    <div class="small text-navy"><i class="bi bi-chevron-right"></i></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100 bg-white border-0 rounded-0 border-0 border-end border-bottom" style="border-left: 4px solid var(--teal) !important;">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title text-uppercase text-muted">Foto</h6>
                                            <h2 class="display-4 fw-bold mb-0 text-teal"><?= $jml_foto ?></h2>
                                        </div>
                                        <div class="stat-icon teal flex-shrink-0">
                                            <i class="bi bi-image"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent border-top-0 d-flex align-items-center justify-content-between">
                                    <a class="small text-teal stretched-link text-decoration-none fw-bold" href="profil_usaha.php">Lihat Detail</a>
                                    <div class="small text-teal"><i class="bi bi-chevron-right"></i></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100 bg-white border-0 rounded-0 border-0 border-end border-bottom" style="border-left: 4px solid var(--orange) !important;">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title text-uppercase text-muted">Dilihat</h6>
                                            <h2 class="display-4 fw-bold mb-0 text-orange"><?= $dilihat ?></h2>
                                        </div>
                                        <div class="stat-icon orange flex-shrink-0">
                                            <i class="bi bi-eye-fill"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent border-top-0 d-flex align-items-center justify-content-between">
                                    <span class="small text-orange fw-bold">Statistik Kunjungan</span>
                                    <div class="small text-orange"><i class="bi bi-graph-up"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Profil Usaha & Foto -->
                    <div class="row">
                        <div class="col-md-7">
                            <div class="card border-0 rounded-0 h-100 border-end border-bottom">
                                <div class="card-header bg-white fw-bold py-3">
                                    <i class="bi bi-shop me-2 text-navy"></i> Profil Usaha
                                </div>
                                <div class="card-body">
                                    <table class="table table-borderless mb-4">
                                        <tr>
                                            <th width="30%" class="text-navy text-uppercase">Nama Usaha</th>
                                            <td class="fw-bold"><?= htmlspecialchars($umkm['nama_usaha'] ?: '-') ?></td>
                                        </tr>
                                        <tr>
                                            <th class="text-navy text-uppercase">Pemilik</th>
                                            <td><?= htmlspecialchars($umkm['nama_pemilik'] ?: '-') ?></td>
                                        </tr>
                                        <tr>
                                            <th class="text-navy text-uppercase">No. HP</th>
                                            <td><?= htmlspecialchars($umkm['no_hp'] ?: '-') ?></td>
                                        </tr>
                                        <tr>
                                            <th class="text-navy text-uppercase">Alamat</th>
                                            <td><?= htmlspecialchars($umkm['alamat'] ?: '-') ?> <?= !empty($umkm['dusun']) ? ', ' . htmlspecialchars($umkm['dusun']) : '' ?></td>
                                        </tr>
                                    </table>

                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="fw-bold text-muted">Kelengkapan Data:</span>
                                            <span class="fw-bold"><?= $kelengkapan ?>%</span>
                                        </div>
                                        <div class="progress" style="height: 10px;">
                                            <div class="progress-bar <?= $kelengkapan == 100 ? 'bg-teal' : 'bg-orange' ?>" role="progressbar" style="width: <?= $kelengkapan ?>%" aria-valuenow="<?= $kelengkapan ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>

                                    <a href="profil_usaha.php" class="btn btn-outline-navy w-100">
                                        <i class="bi bi-pencil-square me-1"></i> Lengkapi/Ubah Profil
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="card border-0 rounded-0 h-100 border-end border-bottom">
                                <div class="card-header bg-white fw-bold py-3">
                                    <i class="bi bi-camera me-2 text-teal"></i> Foto Usaha
                                </div>
                                <div class="card-body text-center d-flex flex-column justify-content-center align-items-center">
                                    <?php if (!empty($umkm['foto']) && file_exists("../uploads/umkm/" . $umkm['foto'])): ?>
                                        <a href="#" data-bs-toggle="modal" data-bs-target="#fotoModal">
                                            <img src="../uploads/umkm/<?= htmlspecialchars($umkm['foto']) ?>" class="img-fluid rounded mb-3 shadow-sm" style="max-height: 200px; object-fit: cover; width: 100%; cursor: pointer;" alt="Foto Usaha">
                                        </a>

                                        <!-- Modal Preview Foto -->
                                        <div class="modal fade" id="fotoModal" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header border-0">
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body text-center p-0">
                                                        <img src="../uploads/umkm/<?= htmlspecialchars($umkm['foto']) ?>" class="img-fluid w-100" alt="Foto Usaha">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="bg-transparent rounded d-flex flex-column justify-content-center align-items-center mb-3 w-100" style="height: 200px; border: 2px dashed #ccc;">
                                            <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                            <p class="text-muted mt-2 mb-0">Belum ada foto</p>
                                        </div>
                                    <?php endif; ?>

                                    <form action="upload_foto_inline.php" method="POST" enctype="multipart/form-data" id="form-upload-inline" class="w-100">
                                        <input type="file" name="foto_usaha_inline" id="foto_usaha_inline" class="d-none" accept="image/jpeg,image/png,image/webp" onchange="document.getElementById('form-upload-inline').submit();">
                                        <button type="button" class="btn btn-outline-secondary w-100 fw-medium" onclick="document.getElementById('foto_usaha_inline').click()">
                                            <i class="bi bi-upload me-1"></i> Ganti Foto
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>