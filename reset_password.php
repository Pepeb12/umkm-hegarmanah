<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
require_once 'koneksi.php';

$error = '';
$verified_user = null;
$reset_done = false;

$token_param = trim($_GET['token'] ?? $_POST['token'] ?? '');
$email_param = trim($_GET['email'] ?? $_POST['email'] ?? '');
$otp_param   = preg_replace('/[^0-9]/', '', $_POST['otp'] ?? '');

// 1. Jika dibuka langsung lewat Tautan Reset dari WhatsApp (?token=...)
if (!empty($token_param)) {
    $stmtTok = $pdo->prepare("
        SELECT id, username, reset_token, reset_otp, status_reset_password, reset_expires_at,
               (reset_expires_at >= NOW()) AS is_valid_time
        FROM users 
        WHERE reset_token = :token AND role = 'pelaku' 
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmtTok->execute([':token' => $token_param]);
    $uTok = $stmtTok->fetch();

    if ($uTok && in_array($uTok['status_reset_password'], ['PENDING', 'SENT'], true)) {
        if ((int)($uTok['is_valid_time'] ?? 0) === 1) {
            $verified_user = $uTok;
        } else {
            $error = "Tautan verifikasi sudah kedaluwarsa (lebih dari 3 menit). Silakan ajukan ulang reset password.";
        }
    } else {
        $error = "Tautan reset password tidak valid atau sudah pernah digunakan.";
    }
}

// 2. Proses Verifikasi Manual via Email + Kode OTP 6 Digit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {
    $email_in = trim($_POST['email'] ?? '');
    $otp_in   = preg_replace('/[^0-9]/', '', $_POST['otp'] ?? '');

    if ($email_in === '' || $otp_in === '') {
        $error = "Email dan Kode OTP 6 digit wajib diisi!";
    } else {
        $stmtOtp = $pdo->prepare("
            SELECT id, username, reset_token, reset_otp, reset_expires_at, status_reset_password,
                   (reset_expires_at >= NOW()) AS is_valid_time
            FROM users 
            WHERE LOWER(TRIM(username)) = LOWER(:email) AND role = 'pelaku' 
            ORDER BY reset_expires_at DESC, id DESC
            LIMIT 1
        ");
        $stmtOtp->execute([':email' => $email_in]);
        $uOtp = $stmtOtp->fetch();

        // Pulihkan 6 digit penuh jika kolom database bertipe INT dan memotong nol di depan (misal 8044 -> 008044)
        $rawDbOtp = preg_replace('/[^0-9]/', '', (string)($uOtp['reset_otp'] ?? ''));
        $dbOtp    = $rawDbOtp !== '' ? str_pad($rawDbOtp, 6, '0', STR_PAD_LEFT) : '';

        if (!$uOtp || !in_array($uOtp['status_reset_password'], ['PENDING', 'SENT'], true)) {
            $error = "Tidak ditemukan permintaan reset password aktif untuk email tersebut.";
        } elseif ($dbOtp === '' || $dbOtp !== $otp_in) {
            $error = "Kode OTP tidak sesuai dengan kode terbaru di sistem. Pastikan memakai kode dari pesan WhatsApp paling akhir.";
        } elseif ((int)($uOtp['is_valid_time'] ?? 0) !== 1) {
            $error = "Kode OTP sudah kedaluwarsa (lebih dari 3 menit). Silakan ajukan ulang reset password.";
        } else {
            $verified_user = $uOtp;
        }
    }
}

// 3. Proses Pemilik Membuat Password Baru Secara Mandiri (Enkripsi Hashing)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_new_password'])) {
    $uid          = (int) ($_POST['user_id'] ?? 0);
    $verify_proof = trim($_POST['verify_proof'] ?? '');
    $new_pass     = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    $stmtCheck = $pdo->prepare("
        SELECT id, username, reset_token, reset_otp, reset_expires_at, status_reset_password,
               (reset_expires_at >= NOW()) AS is_valid_time
        FROM users 
        WHERE id = :id AND role = 'pelaku' 
        LIMIT 1
    ");
    $stmtCheck->execute([':id' => $uid]);
    $uSave = $stmtCheck->fetch();

    $rawSavedOtp = preg_replace('/[^0-9]/', '', (string)($uSave['reset_otp'] ?? ''));
    $savedOtpPad = $rawSavedOtp !== '' ? str_pad($rawSavedOtp, 6, '0', STR_PAD_LEFT) : '';

    $validProof = $uSave
        && in_array($uSave['status_reset_password'], ['PENDING', 'SENT'], true)
        && (int)($uSave['is_valid_time'] ?? 0) === 1
        && $verify_proof !== ''
        && (
            $verify_proof === ($uSave['reset_token'] ?? '') ||
            $verify_proof === $rawSavedOtp ||
            $verify_proof === $savedOtpPad
        );

    if (!$validProof) {
        $error = "Sesi verifikasi tidak valid atau telah kedaluwarsa (lebih dari 3 menit). Silakan ulangi proses verifikasi.";
    } elseif (strlen($new_pass) < 6) {
        $error = "Password baru minimal 6 karakter!";
        $verified_user = $uSave;
    } elseif ($new_pass !== $confirm_pass) {
        $error = "Konfirmasi password baru tidak cocok!";
        $verified_user = $uSave;
    } else {
        $hashedPassword = password_hash($new_pass, PASSWORD_DEFAULT);

        $stmtFinish = $pdo->prepare("
            UPDATE users 
            SET password = :password,
                status_reset_password = 'COMPLETED',
                reset_token = NULL,
                reset_otp = NULL,
                reset_expires_at = NULL,
                reset_updated_at = NOW()
            WHERE id = :id
        ");
        $stmtFinish->execute([
            ':password' => $hashedPassword,
            ':id'       => $uSave['id']
        ]);

        $reset_done = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=2">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi & Buat Password Baru - UMKM Desa Hegarmanah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif']
                    },
                    colors: {
                        brand: {
                            navy: '#0f172a',
                            teal: '#0d9488',
                            orange: '#f59e0b',
                            light: '#f8fafc'
                        }
                    }
                }
            }
        }
    </script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .bg-pattern {
            background-color: #FDE047 !important;
            background-image: url("assets/img/home-pattern.svg") !important;
            background-size: cover !important;
            background-attachment: fixed !important;
            background-position: center !important;
        }
    </style>
</head>

<body class="bg-pattern antialiased min-h-screen flex items-center justify-center p-6">

    <div class="bg-white w-full max-w-md rounded-[2.5rem] p-6 sm:p-10 shadow-2xl">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-teal-100 text-brand-teal rounded-2xl flex items-center justify-center mx-auto mb-4">
                <i data-lucide="shield-check" class="w-8 h-8"></i>
            </div>
            <h1 class="text-2xl font-extrabold text-brand-navy">
                <?= $reset_done ? 'Password Diperbarui!' : ($verified_user ? 'Buat Password Baru' : 'Verifikasi Reset Password') ?>
            </h1>
            <p class="text-slate-500 text-sm mt-1">
                <?= $reset_done
                    ? 'Kata sandi Anda telah disimpan secara terenkripsi.'
                    : ($verified_user
                        ? 'Masukkan password baru secara mandiri untuk akun Anda.'
                        : 'Masukkan Email dan Kode OTP 6 digit dari pesan WhatsApp (berlaku 3 menit).') ?>
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="mb-5 bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm font-semibold flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($reset_done): ?>
            <div class="bg-teal-50 border border-teal-200 rounded-2xl p-5 mb-6 text-center space-y-2">
                <i data-lucide="check-circle-2" class="w-12 h-12 text-brand-teal mx-auto"></i>
                <p class="font-bold text-teal-900">Pembaruan Password Berhasil</p>
                <p class="text-xs text-slate-600">Password baru Anda telah dienkripsi dengan aman. Silakan login menggunakan password baru Anda.</p>
            </div>

            <a href="login.php" class="w-full block text-center bg-brand-navy hover:bg-slate-800 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg transition-all">
                Masuk ke Akun Sekarang
            </a>

        <?php elseif ($verified_user): ?>
            <?php
            $rawOtpProof    = preg_replace('/[^0-9]/', '', (string)($verified_user['reset_otp'] ?? ''));
            $paddedOtpProof = $rawOtpProof !== '' ? str_pad($rawOtpProof, 6, '0', STR_PAD_LEFT) : '';
            $verifyProofVal = !empty($verified_user['reset_token'])
                ? $verified_user['reset_token']
                : $paddedOtpProof;
            ?>
            <div class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 mb-5 text-xs font-semibold text-slate-700 flex items-center gap-2">
                <i data-lucide="user-check" class="w-4 h-4 text-brand-teal shrink-0"></i>
                <span>Akun Terverifikasi: <strong><?= htmlspecialchars($verified_user['username']) ?></strong></span>
            </div>

            <form method="POST" action="" class="space-y-4 mb-6">
                <input type="hidden" name="user_id" value="<?= (int)$verified_user['id'] ?>">
                <input type="hidden" name="verify_proof" value="<?= htmlspecialchars($verifyProofVal) ?>">

                <div>
                    <label class="block text-sm font-bold text-brand-navy mb-1.5">Password Baru (Minimal 6 karakter)</label>
                    <input type="password" name="new_password" required minlength="6" placeholder="Masukkan password baru"
                        class="block w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none">
                </div>

                <div>
                    <label class="block text-sm font-bold text-brand-navy mb-1.5">Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" required minlength="6" placeholder="Ulangi password baru"
                        class="block w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none">
                </div>

                <button type="submit" name="save_new_password"
                    class="w-full bg-brand-teal hover:bg-teal-600 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg shadow-brand-teal/30 transition-all">
                    Simpan Password Baru
                </button>
            </form>

        <?php else: ?>
            <form method="POST" action="" class="space-y-4 mb-6">
                <div>
                    <label class="block text-sm font-bold text-brand-navy mb-1.5">Alamat Email Terdaftar</label>
                    <input type="email" name="email" required value="<?= htmlspecialchars($email_param) ?>" placeholder="contoh@gmail.com"
                        class="block w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none">
                </div>

                <div>
                    <label class="block text-sm font-bold text-brand-navy mb-1.5">Kode OTP (6 Digit - Berlaku 3 Menit)</label>
                    <input type="text" name="otp" required maxlength="6" pattern="[0-9]{6}" value="<?= htmlspecialchars($otp_param) ?>" placeholder="Contoh: 482910"
                        class="block w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl tracking-widest font-bold text-center text-lg focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none">
                </div>

                <button type="submit" name="verify_otp"
                    class="w-full bg-brand-navy hover:bg-slate-800 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg transition-all">
                    Verifikasi Kode OTP
                </button>
            </form>

            <div class="text-center mb-4">
                <a href="lupa_password.php" class="text-xs font-bold text-amber-600 hover:underline">
                    Kode OTP kedaluwarsa atau belum punya kode? Ajukan ulang reset password
                </a>
            </div>
        <?php endif; ?>

        <div class="text-center border-t border-slate-200 pt-5">
            <a href="login.php" class="inline-flex items-center text-sm font-bold text-slate-700 hover:text-brand-navy gap-1">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Halaman Login
            </a>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>

</html>