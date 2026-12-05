<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
require_once 'koneksi.php';

$error = '';
$success_data = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $error = "Alamat email wajib diisi!";
    } else {
        $stmt = $pdo->prepare("
            SELECT users.id AS user_id, users.username, umkm.nama_usaha, umkm.nama_pemilik, umkm.no_hp 
            FROM users 
            LEFT JOIN umkm ON users.id = umkm.user_id 
            WHERE LOWER(TRIM(users.username)) = LOWER(:email) AND users.role = 'pelaku' 
            LIMIT 1
        ");
        $stmt->execute([':email' => $email]);
        $account = $stmt->fetch();

        if (!$account) {
            $error = "Email tidak ditemukan atau tidak terdaftar sebagai akun pelaku UMKM.";
        } else {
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
                ':uid'   => $account['user_id']
            ]);

            $rawHp = $account['no_hp'] ?? '';
            $maskedHp = strlen($rawHp) > 6
                ? substr($rawHp, 0, 4) . str_repeat('*', strlen($rawHp) - 7) . substr($rawHp, -3)
                : ($rawHp ?: 'Belum diisi');

            $namaUsaha   = $account['nama_usaha'] ?: 'Pelaku UMKM';
            $namaPemilik = $account['nama_pemilik'] ?: $email;

            $pesanAdmin = "Halo Admin UMKM Desa Hegarmanah,\nSaya *{$namaPemilik}* (Usaha: *{$namaUsaha}*, Email: {$email}) mengajukan permintaan *Reset Password*.\nMohon kirimkan pemberitahuan & tautan/kode OTP verifikasi ke nomor WhatsApp terdaftar saya.";
            $waAdminUrl = "https://wa.me/6283816061669?text=" . urlencode($pesanAdmin);

            $success_data = [
                'email'        => $email,
                'nama_usaha'   => $namaUsaha,
                'masked_hp'    => $maskedHp,
                'wa_admin_url' => $waAdminUrl
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=2">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - UMKM Desa Hegarmanah</title>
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
            <div class="w-16 h-16 bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <i data-lucide="key-round" class="w-8 h-8"></i>
            </div>
            <h1 class="text-2xl font-extrabold text-brand-navy">Permintaan Reset Password</h1>
            <p class="text-slate-500 text-sm mt-1">Ajukan reset sandi akun UMKM Desa Hegarmanah</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="mb-5 bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm font-semibold flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success_data): ?>
            <div class="bg-teal-50 border border-teal-200 rounded-2xl p-5 mb-6 text-sm text-slate-700 space-y-2">
                <p class="font-bold text-teal-800 flex items-center gap-2">
                    <i data-lucide="check-circle-2" class="w-5 h-5 text-brand-teal shrink-0"></i> Permintaan Reset Password Tercatat!
                </p>
                <p>Akun: <strong><?= htmlspecialchars($success_data['email']) ?></strong> (<?= htmlspecialchars($success_data['nama_usaha']) ?>)</p>
                <p>No. WhatsApp Terdaftar: <strong><?= htmlspecialchars($success_data['masked_hp']) ?></strong></p>
                <p class="text-xs text-slate-600 pt-1">
                    <strong>Langkah selanjutnya:</strong> Beri tahu Admin melalui WhatsApp agar Admin mengirimkan pemberitahuan beserta tautan & kode OTP verifikasi ke nomor WhatsApp terdaftar Anda (kode berlaku <strong>3 menit</strong> sejak dikirim Admin).
                </p>
            </div>

            <div class="space-y-3 mb-6">
                <a href="<?= htmlspecialchars($success_data['wa_admin_url']) ?>" target="_blank"
                    class="w-full flex items-center justify-center gap-2 bg-[#25D366] hover:bg-[#1ebd5a] text-white font-bold py-3.5 px-4 rounded-xl shadow-lg transition-all">
                    <i data-lucide="message-circle" class="w-5 h-5"></i> 1. Konfirmasi ke WhatsApp Admin
                </a>

                <a href="reset_password.php?email=<?= urlencode($success_data['email']) ?>"
                    class="w-full flex items-center justify-center gap-2 bg-brand-navy hover:bg-slate-800 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg transition-all">
                    <i data-lucide="shield-check" class="w-5 h-5"></i> 2. Masukkan Kode OTP & Sandi Baru
                </a>
            </div>
        <?php else: ?>
            <form method="POST" action="" class="space-y-5 mb-6">
                <div>
                    <label for="email" class="block text-sm font-bold text-brand-navy mb-2">Alamat Email Terdaftar</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="mail" class="w-5 h-5 text-slate-400"></i>
                        </div>
                        <input type="email" name="email" id="email" required
                            placeholder="contoh@gmail.com"
                            class="block w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none">
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-brand-teal hover:bg-teal-600 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg shadow-brand-teal/30 transition-all">
                    Ajukan Permintaan Reset Password
                </button>
            </form>

            <div class="text-center mb-4">
                <a href="reset_password.php" class="text-xs font-bold text-brand-teal hover:underline">
                    Sudah menerima kode OTP dari WhatsApp? Verifikasi di sini →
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