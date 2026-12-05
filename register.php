<?php
session_start();
require_once 'koneksi.php';

// Jika user sudah login
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: pelaku/dashboard.php");
    }
    exit;
}

// Ambil daftar kategori
$stmtKat = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
$kategoris = $stmtKat->fetchAll();

$errors = [];
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['email_daftar'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $nama_pemilik = trim($_POST['nama_pemilik']);
    $nama_usaha = trim($_POST['nama_usaha']);
    $kategori_id = $_POST['kategori_id'];
    $no_hp = trim($_POST['no_hp']);
    $dusun = $_POST['dusun'];
    $rw = $_POST['rw'];
    $alamat = trim($_POST['alamat']);
    $link_gmaps = trim($_POST['link_gmaps'] ?? '');
    $nik = trim($_POST['nik'] ?? '');
    $nama_ktp = trim($_POST['nama_ktp'] ?? '');
    $tanggal_berdiri = trim($_POST['tanggal_berdiri'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if (empty($username)) {
        $errors['email'] = "Gmail wajib diisi!";
    } elseif (!filter_var($username, FILTER_VALIDATE_EMAIL) || !str_ends_with(strtolower($username), '@gmail.com')) {
        $errors['email'] = "Pendaftaran wajib menggunakan alamat email Gmail (berakhiran @gmail.com).";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        if ($stmt->fetch()) {
            $errors['email'] = "Email ini sudah didaftarkan, silakan gunakan Gmail yang lain.";
        }
    }

    if (empty($password)) {
        $errors['password'] = "Password wajib diisi!";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
        $errors['password'] = "Password harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, serta angka.";
    }

    if (empty($confirm_password)) {
        $errors['confirm_password'] = "Konfirmasi password wajib diisi!";
    } elseif ($password !== $confirm_password) {
        $errors['confirm_password'] = "Konfirmasi password tidak cocok.";
    }

    if (empty($nama_pemilik)) $errors['nama_pemilik'] = "Nama Pemilik wajib diisi!";
    if (empty($nama_usaha)) $errors['nama_usaha'] = "Nama Usaha wajib diisi!";
    if (empty($kategori_id)) $errors['kategori_id'] = "Kategori Usaha wajib diisi!";
    if (empty($no_hp)) $errors['no_hp'] = "No. HP wajib diisi!";
    if (empty($dusun)) $errors['dusun'] = "Dusun wajib diisi!";
    if (empty($rw)) $errors['rw'] = "RW wajib diisi!";
    if (empty($alamat)) $errors['alamat'] = "Alamat wajib diisi!";
    if (empty($nik)) {
        $errors['nik'] = "NIK wajib diisi!";
    } elseif (!preg_match('/^[0-9]{16}$/', $nik)) {
        $errors['nik'] = "NIK harus terdiri dari tepat 16 angka.";
    }
    if (empty($nama_ktp)) $errors['nama_ktp'] = "Nama Sesuai KTP wajib diisi!";
    if (empty($tanggal_berdiri)) $errors['tanggal_berdiri'] = "Tanggal Berdiri wajib diisi!";
    if (empty($deskripsi)) $errors['deskripsi'] = "Deskripsi wajib diisi!";

    // Validasi Foto Profil Usaha
    $foto_name = '';
    if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        $errors['foto'] = "Foto profil usaha wajib diunggah!";
    } else {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
        if (!in_array($_FILES['foto']['type'], $allowedTypes)) {
            $errors['foto'] = "Format foto harus JPG atau PNG.";
        } elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024) { // 2MB
            $errors['foto'] = "Ukuran foto maksimal 2MB.";
        }
    }

    // Validasi Foto KTP
    $foto_ktp_name = '';
    if (!isset($_FILES['foto_ktp']) || $_FILES['foto_ktp']['error'] !== UPLOAD_ERR_OK) {
        $errors['foto_ktp'] = "Foto KTP wajib diunggah!";
    } else {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
        if (!in_array($_FILES['foto_ktp']['type'], $allowedTypes)) {
            $errors['foto_ktp'] = "Format foto KTP harus JPG atau PNG.";
        } elseif ($_FILES['foto_ktp']['size'] > 2 * 1024 * 1024) { // 2MB
            $errors['foto_ktp'] = "Ukuran foto KTP maksimal 2MB.";
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Insert User
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'pelaku';

            $stmtUser = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (:username, :password, :role)");
            $stmtUser->execute([
                ':username' => $username,
                ':password' => $hashed_password,
                ':role' => $role
            ]);
            $user_id = $pdo->lastInsertId();

            // Proses Upload Foto Profil Usaha
            $foto_name = time() . '_' . basename($_FILES['foto']['name']);
            $target_dir = "uploads/umkm/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            move_uploaded_file($_FILES['foto']['tmp_name'], $target_dir . $foto_name);

            // Proses Upload Foto KTP
            $foto_ktp_name = time() . '_ktp_' . basename($_FILES['foto_ktp']['name']);
            $target_dir_ktp = "uploads/ktp/";
            if (!is_dir($target_dir_ktp)) {
                mkdir($target_dir_ktp, 0777, true);
            }
            move_uploaded_file($_FILES['foto_ktp']['tmp_name'], $target_dir_ktp . $foto_ktp_name);

            // Insert UMKM
            $stmtUmkm = $pdo->prepare("INSERT INTO umkm (user_id, kategori_id, nama_usaha, nama_pemilik, no_hp, alamat, link_gmaps, dusun, rw, deskripsi, status, nik, nama_ktp, foto_ktp, tanggal_berdiri, foto) 
                                       VALUES (:user_id, :kategori_id, :nama_usaha, :nama_pemilik, :no_hp, :alamat, :link_gmaps, :dusun, :rw, :deskripsi, 'MENUNGGU VERIFIKASI', :nik, :nama_ktp, :foto_ktp, :tanggal_berdiri, :foto)");
            $stmtUmkm->execute([
                ':user_id' => $user_id,
                ':kategori_id' => $kategori_id,
                ':nama_usaha' => $nama_usaha,
                ':nama_pemilik' => $nama_pemilik,
                ':no_hp' => $no_hp,
                ':alamat' => $alamat,
                ':link_gmaps' => $link_gmaps,
                ':dusun' => $dusun,
                ':rw' => $rw,
                ':deskripsi' => $deskripsi,
                ':nik' => $nik,
                ':nama_ktp' => $nama_ktp,
                ':foto_ktp' => $foto_ktp_name,
                ':tanggal_berdiri' => $tanggal_berdiri,
                ':foto' => $foto_name
            ]);

            $pdo->commit();
            $success_msg = "Registrasi berhasil! Silakan login untuk melengkapi profil UMKM Anda.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors['general'] = "Terjadi kesalahan sistem. Gagal mendaftar.";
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
    <title>Daftar Pelaku UMKM - Desa Hegarmanah</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            navy: '#0f172a',
                            teal: '#0d9488',
                            orange: '#f59e0b',
                            light: '#f8fafc'
                        }
                    },
                    animation: {
                        'blob': 'blob 7s infinite',
                    },
                    keyframes: {
                        blob: {
                            '0%': {
                                transform: 'translate(0px, 0px) scale(1)'
                            },
                            '33%': {
                                transform: 'translate(30px, -50px) scale(1.1)'
                            },
                            '66%': {
                                transform: 'translate(-20px, 20px) scale(0.9)'
                            },
                            '100%': {
                                transform: 'translate(0px, 0px) scale(1)'
                            },
                        }
                    }
                }
            }
        }
    </script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        ::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #64748b;
        }

        /* Glassmorphism */
        .glass {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        /* Dynamic Background Pattern for Public Pages */
        .bg-pattern {
            background-color: #FDE047 !important;
            background-image: url("assets/img/home-pattern.svg") !important;
            background-size: cover !important;
            background-attachment: fixed !important;
            background-position: center !important;
        }

        /* Dashed File Upload */
        .file-upload-wrapper {
            position: relative;
            width: 100%;
            height: 120px;
            border: 2px dashed #cbd5e1;
            border-radius: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            background-color: rgba(255, 255, 255, 0.5);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .file-upload-wrapper:hover,
        .file-upload-wrapper.dragover {
            border-color: #0d9488;
            background-color: rgba(13, 148, 136, 0.05);
        }

        .file-upload-input {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
    </style>
</head>

<body class="bg-pattern antialiased min-h-screen py-6 px-4 md:py-10 md:px-8 relative overflow-x-hidden">

    <!-- Floating Background Blobs -->
    <div class="fixed top-0 left-0 w-[500px] h-[500px] bg-brand-teal rounded-full mix-blend-multiply filter blur-[100px] opacity-30 animate-blob pointer-events-none"></div>
    <div class="fixed top-0 right-0 w-[500px] h-[500px] bg-brand-orange rounded-full mix-blend-multiply filter blur-[100px] opacity-30 animate-blob animation-delay-2000 pointer-events-none"></div>

    <div class="w-full max-w-6xl mx-auto bg-white rounded-[2rem] lg:rounded-[2.5rem] relative z-10 overflow-hidden flex flex-col lg:flex-row mt-4 md:mt-0 border border-slate-200">

        <!-- Left Panel: Notice -->
        <div class="lg:w-2/5 bg-gradient-to-br from-brand-navy to-slate-900 p-8 lg:p-12 text-white relative flex flex-col justify-between overflow-hidden">
            <!-- Decorative Elements -->
            <div class="absolute -top-24 -right-24 w-64 h-64 bg-teal-500 rounded-full mix-blend-screen filter blur-3xl opacity-20"></div>
            <div class="absolute bottom-0 left-0 w-full h-full bg-[url('https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=800')] bg-cover bg-center opacity-10 mix-blend-overlay"></div>

            <div class="relative z-10">
                <a href="index.php" class="inline-flex items-center gap-3 mb-12 hover:opacity-80 transition-opacity">
                    <div class="bg-white p-1.5 rounded-lg shadow-sm flex items-center justify-center">
                        <img src="assets/img/logo.png" alt="Logo" class="w-10 h-10 object-contain">
                    </div>
                    <span class="font-bold text-xl tracking-tight">UMKM Desa<br>Hegarmanah</span>
                </a>

                <h3 class="text-3xl font-black mb-6 leading-tight">Ketentuan<br>Pendaftaran</h3>

                <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-2xl p-6 mb-8">
                    <p class="text-sm leading-relaxed text-teal-100 mb-0 font-medium">
                        Pelaku UMKM HARUS berdomisili atau memiliki tempat usaha di wilayah <strong class="text-white text-base">Desa Hegarmanah, Kecamatan Jatinangor</strong>
                    </p>
                </div>

                <ul class="space-y-4 mb-12">
                    <li class="flex items-center gap-3 text-slate-300">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-brand-teal"></i> Pendaftaran 100% gratis
                    </li>
                    <li class="flex items-center gap-3 text-slate-300">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-brand-teal"></i> Data diverifikasi admin desa
                    </li>
                    <li class="flex items-center gap-3 text-slate-300">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-brand-teal"></i> Usaha dipromosikan ke publik
                    </li>
                </ul>
            </div>

            <div class="relative z-10">
                <p class="text-slate-400 text-sm mb-3">Sudah punya akun terdaftar?</p>
                <a href="login.php" class="inline-block bg-white/10 hover:bg-white/20 border border-white/20 text-white font-bold py-3 px-8 rounded-full transition-all">
                    Masuk ke Dashboard
                </a>
            </div>
        </div>

        <!-- Right Panel: Form -->
        <div class="lg:w-3/5 p-6 md:p-10 lg:p-12 lg:h-[85vh] overflow-y-auto">
            <h2 class="text-3xl font-black text-brand-navy mb-2">Daftar UMKM</h2>
            <p class="text-slate-500 mb-8">Lengkapi data identitas usaha Anda di bawah ini</p>

            <?php if (!empty($success_msg)): ?>
                <div class="bg-teal-50 border border-teal-200 rounded-2xl p-8 text-center mb-8">
                    <div class="w-16 h-16 bg-teal-100 text-brand-teal rounded-full flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="check" class="w-8 h-8"></i>
                    </div>
                    <h5 class="text-xl font-bold text-teal-900 mb-2">Pendaftaran Berhasil!</h5>
                    <p class="text-teal-700 mb-6"><?= htmlspecialchars($success_msg) ?></p>
                    <a href="login.php" class="inline-block bg-brand-teal hover:bg-teal-600 text-white font-bold py-3 px-8 rounded-full transition-all shadow-lg shadow-teal-500/30">
                        Masuk ke Akun
                    </a>
                </div>
            <?php else: ?>
                <?php if (isset($errors['general'])): ?>
                    <div class="bg-red-50 border border-red-200 text-red-600 rounded-xl p-4 mb-6 flex items-start gap-3">
                        <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <p class="text-sm font-medium"><?= htmlspecialchars($errors['general']) ?></p>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" autocomplete="off" enctype="multipart/form-data">

                    <!-- Akun Login Section -->
                    <div class="mb-10">
                        <h6 class="text-sm font-bold text-brand-teal uppercase tracking-widest mb-4 flex items-center gap-2">
                            <i data-lucide="user" class="w-4 h-4"></i> Informasi Akun Login
                        </h6>
                        <div class="space-y-5">
                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-2">Alamat Gmail *</label>
                                <input type="email" name="email_daftar" class="block w-full px-4 py-3 bg-white/50 border <?= isset($errors['email']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all placeholder-slate-400" placeholder="contoh@gmail.com" value="<?= isset($_POST['email_daftar']) ? htmlspecialchars($_POST['email_daftar']) : '' ?>" autocomplete="new-password">
                                <?php if (isset($errors['email'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['email'] ?></p><?php endif; ?>
                            </div>

                            <div class="grid md:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Password *</label>
                                    <div class="relative">
                                        <input type="password" name="password" id="password" class="block w-full pl-4 pr-12 py-3 bg-white/50 border <?= isset($errors['password']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all" autocomplete="new-password">
                                        <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none">
                                            <i data-lucide="eye" id="eyeIcon" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                    <?php if (isset($errors['password'])): ?>
                                        <p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['password'] ?></p>
                                    <?php else: ?>
                                        <p class="mt-1 text-xs text-slate-400">Min. 8 karakter, huruf besar, kecil & angka</p>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Konfirmasi Password *</label>
                                    <div class="relative">
                                        <input type="password" name="confirm_password" id="confirm_password" class="block w-full pl-4 pr-12 py-3 bg-white/50 border <?= isset($errors['confirm_password']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all" autocomplete="new-password">
                                        <button type="button" id="toggleConfirmPassword" class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none">
                                            <i data-lucide="eye" id="eyeIconConfirm" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                    <?php if (isset($errors['confirm_password'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['confirm_password'] ?></p><?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Identitas UMKM Section -->
                    <div class="mb-10">
                        <h6 class="text-sm font-bold text-brand-orange uppercase tracking-widest mb-4 flex items-center gap-2">
                            <i data-lucide="store" class="w-4 h-4"></i> Identitas Usaha & Pemilik
                        </h6>
                        <div class="space-y-5">

                            <div class="grid md:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">NIK KTP *</label>
                                    <input type="text" name="nik" maxlength="16" class="block w-full px-4 py-3 bg-white/50 border <?= isset($errors['nik']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all" value="<?= isset($_POST['nik']) ? htmlspecialchars($_POST['nik']) : '' ?>">
                                    <?php if (isset($errors['nik'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['nik'] ?></p><?php endif; ?>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Nama Sesuai KTP *</label>
                                    <input type="text" name="nama_ktp" class="block w-full px-4 py-3 bg-white/50 border <?= isset($errors['nama_ktp']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all" value="<?= isset($_POST['nama_ktp']) ? htmlspecialchars($_POST['nama_ktp']) : '' ?>">
                                    <?php if (isset($errors['nama_ktp'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['nama_ktp'] ?></p><?php endif; ?>
                                </div>
                            </div>

                            <div class="grid md:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Nama Pemilik/Panggilan *</label>
                                    <input type="text" name="nama_pemilik" class="block w-full px-4 py-3 bg-white/50 border <?= isset($errors['nama_pemilik']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all" value="<?= isset($_POST['nama_pemilik']) ? htmlspecialchars($_POST['nama_pemilik']) : '' ?>">
                                    <?php if (isset($errors['nama_pemilik'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['nama_pemilik'] ?></p><?php endif; ?>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">No. HP / WhatsApp *</label>
                                    <input type="text" name="no_hp" class="block w-full px-4 py-3 bg-white/50 border <?= isset($errors['no_hp']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all" value="<?= isset($_POST['no_hp']) ? htmlspecialchars($_POST['no_hp']) : '' ?>">
                                    <?php if (isset($errors['no_hp'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['no_hp'] ?></p><?php endif; ?>
                                </div>
                            </div>

                            <div class="grid md:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Nama Usaha *</label>
                                    <input type="text" name="nama_usaha" class="block w-full px-4 py-3 bg-white/50 border <?= isset($errors['nama_usaha']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all" value="<?= isset($_POST['nama_usaha']) ? htmlspecialchars($_POST['nama_usaha']) : '' ?>">
                                    <?php if (isset($errors['nama_usaha'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['nama_usaha'] ?></p><?php endif; ?>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Kategori *</label>
                                    <select name="kategori_id" class="block w-full px-4 py-3 bg-white/50 border <?= isset($errors['kategori_id']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all appearance-none cursor-pointer">
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($kategoris as $k): ?>
                                            <option value="<?= $k['id'] ?>" <?= (isset($_POST['kategori_id']) && $_POST['kategori_id'] == $k['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($k['nama_kategori']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (isset($errors['kategori_id'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['kategori_id'] ?></p><?php endif; ?>
                                </div>
                            </div>

                            <div class="grid md:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Tanggal Berdiri *</label>
                                    <input type="date" name="tanggal_berdiri" class="block w-full px-4 py-3 bg-white/50 border <?= isset($errors['tanggal_berdiri']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all text-slate-600" value="<?= isset($_POST['tanggal_berdiri']) ? htmlspecialchars($_POST['tanggal_berdiri']) : '' ?>">
                                    <?php if (isset($errors['tanggal_berdiri'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['tanggal_berdiri'] ?></p><?php endif; ?>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Foto Profil Usaha *</label>
                                    <div class="file-upload-wrapper <?= isset($errors['foto']) ? 'border-red-500' : '' ?>" id="dropZone">
                                        <i data-lucide="image-plus" class="w-8 h-8 text-slate-400 mb-2"></i>
                                        <span class="text-sm text-slate-500 font-medium px-2 text-center" id="fileName">Klik atau seret foto ke sini (JPG/PNG maks 2MB)</span>
                                        <input type="file" name="foto" accept="image/jpeg, image/png, image/jpg" class="file-upload-input" id="fileInput">
                                    </div>
                                    <?php if (isset($errors['foto'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['foto'] ?></p><?php endif; ?>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-2">Foto KTP *</label>
                                <div class="file-upload-wrapper <?= isset($errors['foto_ktp']) ? 'border-red-500' : '' ?>" id="dropZoneKtp">
                                    <i data-lucide="id-card" class="w-8 h-8 text-slate-400 mb-2"></i>
                                    <span class="text-sm text-slate-500 font-medium px-2 text-center" id="fileNameKtp">Klik atau seret foto KTP ke sini (JPG/PNG maks 2MB)</span>
                                    <input type="file" name="foto_ktp" accept="image/jpeg, image/png, image/jpg" class="file-upload-input" id="fileInputKtp">
                                </div>
                                <?php if (isset($errors['foto_ktp'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['foto_ktp'] ?></p><?php endif; ?>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-2">Deskripsi Singkat Usaha *</label>
                                <textarea name="deskripsi" rows="3" class="block w-full px-4 py-3 bg-white/50 border <?= isset($errors['deskripsi']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all resize-none" placeholder="Ceritakan keunggulan produk/layanan Anda..."><?= isset($_POST['deskripsi']) ? htmlspecialchars($_POST['deskripsi']) : '' ?></textarea>
                                <?php if (isset($errors['deskripsi'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['deskripsi'] ?></p><?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Alamat Section -->
                    <div class="mb-10">
                        <h6 class="text-sm font-bold text-slate-700 uppercase tracking-widest mb-4 flex items-center gap-2">
                            <i data-lucide="map-pin" class="w-4 h-4"></i> Lokasi Usaha
                        </h6>
                        <div class="grid md:grid-cols-3 gap-5 mb-5">
                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-2">Dusun *</label>
                                <select name="dusun" class="block w-full px-4 py-3 bg-white/50 border <?= isset($errors['dusun']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all appearance-none cursor-pointer">
                                    <option value="">-- Pilih --</option>
                                    <?php
                                    $dusunList = ['Dusun I', 'Dusun II', 'Dusun III'];
                                    foreach ($dusunList as $d) {
                                        $selected = (isset($_POST['dusun']) && $_POST['dusun'] === $d) ? 'selected' : '';
                                        echo "<option value=\"$d\" $selected>$d</option>";
                                    }
                                    ?>
                                </select>
                                <?php if (isset($errors['dusun'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['dusun'] ?></p><?php endif; ?>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-2">RW *</label>
                                <select name="rw" class="block w-full px-4 py-3 bg-white/50 border <?= isset($errors['rw']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all appearance-none cursor-pointer">
                                    <option value="">-- Pilih --</option>
                                    <?php
                                    for ($i = 1; $i <= 14; $i++) {
                                        $rwVal = str_pad($i, 2, '0', STR_PAD_LEFT);
                                        $selected = (isset($_POST['rw']) && $_POST['rw'] === $rwVal) ? 'selected' : '';
                                        echo "<option value=\"$rwVal\" $selected>RW $rwVal</option>";
                                    }
                                    ?>
                                </select>
                                <?php if (isset($errors['rw'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['rw'] ?></p><?php endif; ?>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-2">Jalan / Patokan *</label>
                                <input type="text" name="alamat" class="block w-full px-4 py-3 bg-white/50 border <?= isset($errors['alamat']) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all" value="<?= isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : '' ?>" placeholder="Cth: Depan Balai Desa">
                                <?php if (isset($errors['alamat'])): ?><p class="mt-1 text-sm text-red-500 font-medium"><?= $errors['alamat'] ?></p><?php endif; ?>
                            </div>
                        </div>
                        <div class="mb-5">
                            <label class="block text-sm font-bold text-slate-700 mb-2">Link Google Maps <span class="text-xs font-normal text-slate-400">(Opsional)</span></label>
                            <input type="url" name="link_gmaps" class="block w-full px-4 py-3 bg-white/50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all" value="<?= isset($_POST['link_gmaps']) ? htmlspecialchars($_POST['link_gmaps']) : '' ?>" placeholder="Cth: https://maps.app.goo.gl/...">
                            <p class="mt-1 text-xs text-slate-500">Buka lokasi usaha di Google Maps, klik <b>Bagikan</b> > <b>Salin Link</b>.</p>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-brand-teal hover:bg-teal-600 text-white font-black py-4 px-6 rounded-xl shadow-xl shadow-brand-teal/30 transform hover:-translate-y-1 transition-all flex items-center justify-center gap-2 text-lg">
                        <i data-lucide="rocket" class="w-5 h-5"></i> Kirim Pendaftaran
                    </button>

                    <div class="text-center mt-6">
                        <a href="index.php" class="text-sm font-bold text-slate-400 hover:text-brand-navy transition-colors">
                            « Kembali ke Beranda
                        </a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Initialize Lucide Icons & Logic -->
    <script>
        lucide.createIcons();

        // Toggle Password Function
        function setupTogglePassword(inputId, btnId, iconId) {
            const btn = document.getElementById(btnId);
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);

            if (btn && input && icon) {
                btn.addEventListener('click', function() {
                    const isPassword = input.getAttribute('type') === 'password';
                    input.setAttribute('type', isPassword ? 'text' : 'password');

                    if (isPassword) {
                        icon.setAttribute('data-lucide', 'eye-off');
                    } else {
                        icon.setAttribute('data-lucide', 'eye');
                    }
                    lucide.createIcons();
                });
            }
        }

        setupTogglePassword('password', 'togglePassword', 'eyeIcon');
        setupTogglePassword('confirm_password', 'toggleConfirmPassword', 'eyeIconConfirm');

        // File upload UI update - Foto Profil Usaha
        const fileInput = document.getElementById('fileInput');
        const fileName = document.getElementById('fileName');
        const dropZone = document.getElementById('dropZone');

        if (fileInput && fileName) {
            fileInput.addEventListener('change', function(e) {
                if (e.target.files.length > 0) {
                    fileName.textContent = e.target.files[0].name;
                    fileName.classList.add('text-brand-teal', 'font-bold');
                    dropZone.style.borderColor = '#0d9488';
                    dropZone.style.backgroundColor = 'rgba(13, 148, 136, 0.05)';
                } else {
                    fileName.textContent = 'Klik atau seret foto ke sini (JPG/PNG maks 2MB)';
                    fileName.classList.remove('text-brand-teal', 'font-bold');
                    dropZone.style.borderColor = '#cbd5e1';
                    dropZone.style.backgroundColor = 'rgba(255,255,255,0.5)';
                }
            });
        }

        // File upload UI update - Foto KTP
        const fileInputKtp = document.getElementById('fileInputKtp');
        const fileNameKtp = document.getElementById('fileNameKtp');
        const dropZoneKtp = document.getElementById('dropZoneKtp');

        if (fileInputKtp && fileNameKtp) {
            fileInputKtp.addEventListener('change', function(e) {
                if (e.target.files.length > 0) {
                    fileNameKtp.textContent = e.target.files[0].name;
                    fileNameKtp.classList.add('text-brand-teal', 'font-bold');
                    dropZoneKtp.style.borderColor = '#0d9488';
                    dropZoneKtp.style.backgroundColor = 'rgba(13, 148, 136, 0.05)';
                } else {
                    fileNameKtp.textContent = 'Klik atau seret foto KTP ke sini (JPG/PNG maks 2MB)';
                    fileNameKtp.classList.remove('text-brand-teal', 'font-bold');
                    dropZoneKtp.style.borderColor = '#cbd5e1';
                    dropZoneKtp.style.backgroundColor = 'rgba(255,255,255,0.5)';
                }
            });
        }
    </script>
</body>

</html>