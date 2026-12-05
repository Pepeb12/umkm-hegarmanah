<?php
date_default_timezone_set('Asia/Jakarta');
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';

if (!isset($_GET['id'])) {
    header("Location: umkm.php");
    exit;
}

$id = (int) $_GET['id'];
$stmt = $pdo->prepare("SELECT umkm.*, kategori.nama_kategori FROM umkm JOIN kategori ON umkm.kategori_id = kategori.id WHERE umkm.id = :id");
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$umkm = $stmt->fetch();

if (!$umkm) {
    header("Location: umkm.php");
    exit;
}

// Ambil data user pemilik UMKM
$stmtUser = $pdo->prepare("
    SELECT id, username, status_reset_password, reset_token, reset_otp, reset_expires_at, reset_updated_at,
           (reset_expires_at >= NOW()) AS is_valid_time
    FROM users 
    WHERE id = :uid LIMIT 1
");
$stmtUser->execute([':uid' => $umkm['user_id']]);
$pemilikUser = $stmtUser->fetch();

// Ambil daftar produk UMKM ini
$stmtProduk = $pdo->prepare("SELECT * FROM produk WHERE umkm_id = :id ORDER BY id DESC");
$stmtProduk->execute([':id' => $id]);
$produkList = $stmtProduk->fetchAll();

$msg_success = '';
$msg_error   = '';
$autoOpenWa  = '';

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host     = $_SERVER['HTTP_HOST'];
$baseDir  = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');

// Proses Admin Mengirim Pemberitahuan Persetujuan & Tautan Verifikasi via WhatsApp (Berlaku 3 Menit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_wa_reset_notif'])) {
    if (empty($umkm['no_hp'])) {
        $msg_error = 'Nomor WhatsApp pelaku UMKM belum terdaftar pada profil usaha.';
    } else {
        $rawExistingOtp = preg_replace('/[^0-9]/', '', (string)($pemilikUser['reset_otp'] ?? ''));
        $hasValidToken  = !empty($pemilikUser['reset_token'])
            && strlen($rawExistingOtp) === 6
            && (int)($pemilikUser['is_valid_time'] ?? 0) === 1;

        if ($hasValidToken) {
            $token = $pemilikUser['reset_token'];
            $otp   = $rawExistingOtp;

            $stmtRefresh = $pdo->prepare("
                UPDATE users 
                SET status_reset_password = 'SENT',
                    reset_expires_at = DATE_ADD(NOW(), INTERVAL 3 MINUTE)
                WHERE id = :uid
            ");
            $stmtRefresh->execute([':uid' => $umkm['user_id']]);
        } else {
            $token = bin2hex(random_bytes(24));
            $otp   = (string)random_int(100000, 999999);

            $stmtUpd = $pdo->prepare("
                UPDATE users 
                SET status_reset_password = 'SENT',
                    reset_token = :token,
                    reset_otp = :otp,
                    reset_expires_at = DATE_ADD(NOW(), INTERVAL 3 MINUTE)
                WHERE id = :uid
            ");
            $stmtUpd->execute([
                ':token' => $token,
                ':otp'   => $otp,
                ':uid'   => $umkm['user_id']
            ]);
        }

        // Refresh data user
        $stmtUser->execute([':uid' => $umkm['user_id']]);
        $pemilikUser = $stmtUser->fetch();

        // Format nomor WA pemilik UMKM
        $waPemilik = preg_replace('/[^0-9]/', '', $umkm['no_hp']);
        if (str_starts_with($waPemilik, '0')) {
            $waPemilik = '62' . substr($waPemilik, 1);
        }

        $resetLink = $protocol . $host . $baseDir . "/reset_password.php?token=" . urlencode($token);
        $pesanWa = "Halo *{$umkm['nama_pemilik']}* ({$umkm['nama_usaha']}),\n\n"
            . "Kami dari *Admin UMKM Desa Hegarmanah* memberitahukan bahwa terdapat permintaan *Reset Password* untuk akun Anda ({$pemilikUser['username']}).\n\n"
            . "Silakan lakukan verifikasi dan buat password baru secara mandiri melalui tautan berikut:\n"
            . "{$resetLink}\n\n"
            . "Kode OTP Verifikasi: *{$otp}*\n"
            . "(Berlaku 3 menit. Abaikan pesan ini jika Anda tidak merasa meminta reset password.)";

        $autoOpenWa = "https://wa.me/" . $waPemilik . "?text=" . urlencode($pesanWa);
        $msg_success = 'Pemberitahuan reset password (berlaku 3 menit) siap dikirim ke WhatsApp pemilik UMKM.';
    }
}

$resetStatus = $pemilikUser['status_reset_password'] ?? 'NONE';

// Siapkan link WA manual jika status PENDING atau SENT
$manualWaUrl = '';
if (!empty($umkm['no_hp']) && !empty($pemilikUser['reset_token'])) {
    $waPemilik = preg_replace('/[^0-9]/', '', $umkm['no_hp']);
    if (str_starts_with($waPemilik, '0')) {
        $waPemilik = '62' . substr($waPemilik, 1);
    }
    $displayOtp = str_pad(preg_replace('/[^0-9]/', '', (string)($pemilikUser['reset_otp'] ?? '')), 6, '0', STR_PAD_LEFT);
    $resetLink  = $protocol . $host . $baseDir . "/reset_password.php?token=" . urlencode($pemilikUser['reset_token']);
    $pesanWa    = "Halo *{$umkm['nama_pemilik']}* ({$umkm['nama_usaha']}),\n\n"
        . "Kami dari *Admin UMKM Desa Hegarmanah* memberitahukan bahwa terdapat permintaan *Reset Password* untuk akun Anda ({$pemilikUser['username']}).\n\n"
        . "Silakan lakukan verifikasi dan buat password baru secara mandiri melalui tautan berikut:\n"
        . "{$resetLink}\n\n"
        . "Kode OTP Verifikasi: *{$displayOtp}*\n"
        . "(Berlaku 3 menit. Abaikan pesan ini jika Anda tidak merasa meminta reset password.)";
    $manualWaUrl = "https://wa.me/" . $waPemilik . "?text=" . urlencode($pesanWa);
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
                                        <th>Foto KTP</th>
                                        <td>
                                            <?php if (!empty($umkm['foto_ktp'])): ?>
                                                <img src="../uploads/ktp/<?= htmlspecialchars($umkm['foto_ktp']) ?>" alt="Foto KTP" class="img-fluid rounded" style="max-height: 250px; cursor: pointer;" onclick="showImageModal(this.src)">
                                            <?php else: ?>
                                                <span class="text-muted">Belum ada foto KTP yang diunggah</span>
                                            <?php endif; ?>
                                        </td>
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
                                        <th>No. HP / WhatsApp</th>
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
                                        <?php $no = 1;
                                        foreach ($produkList as $p): ?>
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

                <!-- Status & Pemberitahuan Reset Password -->
                <div class="card shadow-sm border-0 mt-4">
                    <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-shield-lock-fill me-2 text-teal"></i> Status Reset Password Akun UMKM</span>
                        <?php if ($resetStatus === 'COMPLETED'): ?>
                            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Password Berhasil Diperbarui</span>
                        <?php elseif ($resetStatus === 'PENDING'): ?>
                            <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-circle me-1"></i>Permintaan Reset Masuk</span>
                        <?php elseif ($resetStatus === 'SENT'): ?>
                            <span class="badge bg-info text-dark"><i class="bi bi-whatsapp me-1"></i>Pemberitahuan Terkirim</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Tidak Ada Permintaan</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if ($msg_success): ?>
                            <div class="alert alert-success"><i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($msg_success) ?></div>
                        <?php endif; ?>
                        <?php if ($msg_error): ?>
                            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($msg_error) ?></div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <p class="mb-1 text-muted">Email Akun: <strong><?= htmlspecialchars($pemilikUser['username'] ?? '-') ?></strong></p>
                            <p class="mb-0 text-muted">No. WhatsApp Terdaftar: <strong><?= htmlspecialchars($umkm['no_hp'] ?? '-') ?></strong></p>
                        </div>

                        <?php if ($resetStatus === 'COMPLETED'): ?>
                            <div class="alert alert-success border-0 mb-3">
                                <div class="fw-bold"><i class="bi bi-check-circle-fill me-2"></i>Status: Password Berhasil Diperbarui oleh Pemilik UMKM</div>
                                <?php if (!empty($pemilikUser['reset_updated_at'])): ?>
                                    <small class="d-block mt-1">Waktu pembaruan: <strong><?= date('d M Y, H:i', strtotime($pemilikUser['reset_updated_at'])) ?> WIB</strong></small>
                                <?php endif; ?>
                                <small class="d-block mt-1 text-muted">Demi keamanan privasi akun, password disimpan dalam bentuk terenkripsi (hashing) dan tidak ditampilkan kepada Admin.</small>
                            </div>

                            <form method="POST" action="" onsubmit="return confirm('Kirim ulang pemberitahuan verifikasi reset password baru ke WhatsApp pemilik UMKM?')">
                                <button type="submit" name="send_wa_reset_notif" class="btn btn-outline-success btn-sm fw-semibold">
                                    <i class="bi bi-whatsapp me-1"></i> Kirim Pemberitahuan Reset Baru via WhatsApp
                                </button>
                            </form>

                        <?php elseif ($resetStatus === 'PENDING' || $resetStatus === 'SENT'): ?>
                            <div class="alert <?= $resetStatus === 'PENDING' ? 'alert-warning' : 'alert-info' ?> border-0 mb-3">
                                <?php if ($resetStatus === 'PENDING'): ?>
                                    <strong><i class="bi bi-bell-fill me-1"></i> Pemilik UMKM telah mengajukan permintaan reset password.</strong><br>
                                    <small>Kirimkan pemberitahuan ke WhatsApp pemilik agar pemilik dapat melakukan verifikasi dan membuat password baru secara mandiri (berlaku 3 menit).</small>
                                <?php else: ?>
                                    <strong><i class="bi bi-whatsapp me-1"></i> Pemberitahuan & tautan verifikasi telah disiapkan untuk dikirim ke WhatsApp pemilik.</strong><br>
                                    <small>Menunggu pemilik UMKM menyelesaikan verifikasi dan membuat password baru secara mandiri (kode berlaku 3 menit).</small>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <form method="POST" action="">
                                    <button type="submit" name="send_wa_reset_notif" class="btn btn-success fw-bold">
                                        <i class="bi bi-whatsapp me-1"></i> Kirim Pemberitahuan Reset via WhatsApp
                                    </button>
                                </form>

                                <?php if (!empty($manualWaUrl)): ?>
                                    <a href="<?= htmlspecialchars($manualWaUrl) ?>" target="_blank" class="btn btn-outline-success fw-semibold">
                                        <i class="bi bi-box-arrow-up-right me-1"></i> Buka WhatsApp Sekarang
                                    </a>
                                <?php endif; ?>
                            </div>

                        <?php else: ?>
                            <p class="text-muted small mb-3">
                                Pemilik UMKM dapat mengajukan reset password melalui tombol <strong>Lupa Password</strong> di halaman login atau melalui <strong>Dashboard Pelaku</strong>. Admin hanya mengirimkan pemberitahuan verifikasi melalui WhatsApp (berlaku 3 menit) dan tidak dapat mengatur maupun melihat isi password pemilik.
                            </p>
                            <form method="POST" action="" onsubmit="return confirm('Kirim pemberitahuan persetujuan & tautan verifikasi reset password ke WhatsApp pemilik UMKM?')">
                                <button type="submit" name="send_wa_reset_notif" class="btn btn-success fw-semibold">
                                    <i class="bi bi-whatsapp me-1"></i> Kirim Pemberitahuan Reset via WhatsApp
                                </button>
                            </form>
                        <?php endif; ?>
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

    <?php if (!empty($autoOpenWa)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            window.open('<?= addslashes($autoOpenWa) ?>', '_blank');
        });
    <?php endif; ?>
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>