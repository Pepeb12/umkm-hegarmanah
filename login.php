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

$username_err = '';
$password_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username)) {
        $username_err = "Email wajib diisi!";
    }
    if (empty($password)) {
        $password_err = "Password wajib diisi!";
    }

    if (empty($username_err) && empty($password_err)) {
        // Ambil data user dari database
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $user = $stmt->fetch();

        if ($user) {
            // Verifikasi password
            if (password_verify($password, $user['password'])) {
                $role_type = isset($_POST['role_type']) ? $_POST['role_type'] : 'pelaku';
                if ($user['role'] !== $role_type) {
                    $username_err = "Akun Anda tidak memiliki hak akses sebagai " . ($role_type === 'admin' ? "ADMIN" : "UMKM") . "!";
                } else {
                    $can_login = true;

                    if ($user['role'] === 'pelaku') {
                        $stmtUmkm = $pdo->prepare("SELECT status FROM umkm WHERE user_id = :user_id LIMIT 1");
                        $stmtUmkm->bindParam(':user_id', $user['id']);
                        $stmtUmkm->execute();
                        $umkmData = $stmtUmkm->fetch();

                        if (!$umkmData) {
                            // Akun baru, belum mengisi profil / belum diproses admin
                            $can_login = false;
                            $username_err = "⚠️ Akun Anda belum diverifikasi oleh Admin. Silakan tunggu proses verifikasi atau hubungi Admin Desa Hegarmanah.";
                        } elseif ($umkmData['status'] === 'MENUNGGU VERIFIKASI') {
                            $can_login = false;
                            $username_err = "⏳ Akun Anda sedang menunggu verifikasi oleh Admin. Harap bersabar, kami akan segera memproses pendaftaran Anda.";
                        } elseif ($umkmData['status'] === 'DITOLAK') {
                            $can_login = false;
                            $username_err = "❌ Pendaftaran UMKM Anda ditolak oleh Admin. Silakan hubungi Admin Desa Hegarmanah untuk informasi lebih lanjut.";
                        } elseif ($umkmData['status'] === 'DRAFT') {
                            $can_login = false;
                            $username_err = "📝 Profil UMKM Anda masih dalam status Draft dan belum diverifikasi. Silakan hubungi Admin Desa Hegarmanah.";
                        } elseif ($umkmData['status'] === 'NONAKTIF') {
                            $can_login = false;
                            $username_err = "🚫 Akun UMKM Anda dinonaktifkan oleh Admin. Silakan hubungi Admin Desa Hegarmanah untuk informasi lebih lanjut.";
                        }
                    }

                    if ($can_login) {
                        // Update terakhir_login
                        $stmtUpdateLogin = $pdo->prepare("UPDATE users SET terakhir_login = NOW() WHERE id = :id");
                        $stmtUpdateLogin->execute([':id' => $user['id']]);

                        // Set session
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['role'] = $user['role'];

                        // Redirect sesuai role
                        if ($user['role'] === 'admin') {
                            header("Location: admin/dashboard.php");
                        } else {
                            header("Location: pelaku/dashboard.php");
                        }
                        exit;
                    }
                }
            } else {
                $password_err = "Password tidak sesuai!";
            }
        } else {
            $username_err = "Alamat email belum terdaftar di sistem kami!";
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
    <title>Login - UMKM Desa Hegarmanah</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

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
                            '0%': { transform: 'translate(0px, 0px) scale(1)' },
                            '33%': { transform: 'translate(30px, -50px) scale(1.1)' },
                            '66%': { transform: 'translate(-20px, 20px) scale(0.9)' },
                            '100%': { transform: 'translate(0px, 0px) scale(1)' },
                        }
                    }
                }
            }
        }
    </script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        /* Glassmorphism */
        .glass {
            background: rgba(255, 255, 255, 0.75);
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

        /* Segmented Control Animation */
        .role-indicator {
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        input[type="radio"]:checked+label {
            color: #fff;
        }
    </style>
</head>

<body class="bg-pattern antialiased min-h-screen flex items-center justify-center p-6 relative overflow-x-hidden">

    <!-- Card -->
    <div class="bg-white w-full max-w-md rounded-[2.5rem] p-6 sm:p-10 relative z-10 my-10">

        <!-- Header -->
        <div class="text-center mb-8">
            <div class="w-24 h-24 flex items-center justify-center mx-auto mb-4">
                <img src="assets/img/logo.png" alt="Logo"
                    class="w-full h-full object-contain drop-shadow-md mix-blend-multiply">
            </div>
            <p class="text-brand-navy font-bold text-lg">Website UMKM Desa Hegarmanah</p>
            <p class="text-brand-navy/70 text-sm font-medium mt-1">Kecamatan Jatinangor</p>
        </div>

        <!-- Custom Segmented Control for Role -->
        <div class="relative bg-slate-200/50 rounded-full p-1 mb-8 flex" id="roleTabs">
            <!-- Background Indicator -->
            <div class="absolute top-1 left-1 bottom-1 w-[calc(50%-4px)] bg-brand-navy rounded-full shadow-md role-indicator"
                id="roleIndicator"></div>

            <label
                class="relative w-1/2 text-center py-2.5 text-sm font-bold text-white cursor-pointer z-10 transition-colors"
                id="labelUmkm">
                <input type="radio" name="role_selector" value="pelaku" class="hidden" checked
                    onchange="switchRole('pelaku')">
                <i data-lucide="store" class="inline-block w-4 h-4 mr-1 -mt-1"></i> UMKM
            </label>

            <label
                class="relative w-1/2 text-center py-2.5 text-sm font-bold text-brand-navy hover:text-slate-700 cursor-pointer z-10 transition-colors"
                id="labelAdmin">
                <input type="radio" name="role_selector" value="admin" class="hidden" <?= (isset($_POST['role_type']) && $_POST['role_type'] === 'admin') ? 'checked' : '' ?> onchange="switchRole('admin')">
                <i data-lucide="shield-check" class="inline-block w-4 h-4 mr-1 -mt-1"></i> ADMIN
            </label>
        </div>

        <form method="POST" action="" autocomplete="off" novalidate id="loginForm">
            <!-- Hidden Role Input to hold the selected value -->
            <input type="hidden" name="role_type" id="role_type"
                value="<?= isset($_POST['role_type']) ? htmlspecialchars($_POST['role_type']) : 'pelaku' ?>">

            <!-- Email Input -->
            <div class="mb-5">
                <label for="username" class="block text-sm font-bold text-brand-navy mb-2">Alamat Gmail</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i data-lucide="mail"
                            class="w-5 h-5 text-slate-400 group-focus-within:text-brand-teal transition-colors"></i>
                    </div>
                    <input type="email" name="username" id="username"
                        class="block w-full pl-11 pr-4 py-3 bg-white/50 border <?= !empty($username_err) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all placeholder-slate-400"
                        placeholder="contoh@gmail.com" required autofocus autocomplete="new-password"
                        value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                </div>
                <?php if (!empty($username_err)): ?>
                    <p class="mt-2 text-sm text-red-500 flex items-center gap-1 font-medium"><i data-lucide="alert-circle"
                            class="w-4 h-4"></i> <?= htmlspecialchars($username_err) ?></p>
                <?php endif; ?>
            </div>

            <!-- Password Input -->
            <div class="mb-8">
                <label for="password" class="block text-sm font-bold text-brand-navy mb-2">Kata Sandi</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i data-lucide="lock"
                            class="w-5 h-5 text-slate-400 group-focus-within:text-brand-teal transition-colors"></i>
                    </div>
                    <input type="password" name="password" id="password"
                        class="block w-full pl-11 pr-12 py-3 bg-white/50 border <?= !empty($password_err) ? 'border-red-500' : 'border-slate-200' ?> rounded-xl focus:ring-2 focus:ring-brand-teal/50 focus:border-brand-teal focus:outline-none transition-all placeholder-slate-400"
                        placeholder="••••••••" required autocomplete="new-password">
                    <button type="button" id="togglePassword"
                        class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none">
                        <i data-lucide="eye" id="eyeIcon" class="w-5 h-5"></i>
                    </button>
                </div>
                <?php if (!empty($password_err)): ?>
                    <p class="mt-2 text-sm text-red-500 flex items-center gap-1 font-medium"><i data-lucide="alert-circle"
                            class="w-4 h-4"></i> <?= htmlspecialchars($password_err) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit"
                class="w-full bg-brand-navy hover:bg-slate-800 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg shadow-brand-navy/30 transform hover:-translate-y-1 transition-all mb-6">
                Masuk
            </button>
        </form>

        <div class="text-center border-t border-slate-300 pt-6">
            <p class="text-brand-navy text-sm font-medium mb-3">Belum punya akun?</p>
            <a href="register.php"
                class="w-full flex items-center justify-center gap-2 bg-white hover:bg-slate-50 text-brand-teal border-2 border-brand-teal/20 hover:border-brand-teal font-bold py-3 px-4 rounded-xl transform hover:-translate-y-1 transition-all mb-4">
                <i data-lucide="user-plus" class="w-5 h-5"></i> Daftar Akun UMKM Baru
            </a>

            <!-- Lupa Password -->
            <a href="https://wa.me/628316061669?text=Halo%20Admin%20UMKM%20Desa%20Hegarmanah%2C%20saya%20lupa%20password%20akun%20saya.%20Mohon%20bantuannya."
                target="_blank"
                class="w-full flex items-center justify-center gap-2 bg-green-50 hover:bg-green-100 text-green-600 border-2 border-green-200 hover:border-green-400 font-bold py-3 px-4 rounded-xl transform hover:-translate-y-1 transition-all mb-6">
                <i data-lucide="message-circle" class="w-5 h-5"></i> Lupa Password? Hubungi Admin
            </a>

            <a href="index.php"
                class="inline-flex items-center text-sm font-bold text-slate-700 hover:text-brand-navy transition-colors gap-1">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Beranda
            </a>
        </div>
    </div>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php if (!empty($username_err) || !empty($password_err)): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Masuk',
                    text: '<?= htmlspecialchars(!empty($username_err) ? $username_err : $password_err) ?>',
                    confirmButtonColor: '#0f172a'
                });
            });
        </script>
    <?php endif; ?>

    <!-- Initialize Lucide Icons -->
    <script>
        lucide.createIcons();

        // Toggle Password Logic
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');

        togglePassword.addEventListener('click', function () {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');

            // Update icon
            if (isPassword) {
                eyeIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                eyeIcon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        });

        // Switch Role Logic (Segmented Control)
        function switchRole(role) {
            const indicator = document.getElementById('roleIndicator');
            const hiddenInput = document.getElementById('role_type');
            const labelUmkm = document.getElementById('labelUmkm');
            const labelAdmin = document.getElementById('labelAdmin');

            hiddenInput.value = role;

            // Clear errors when switching tabs
            document.getElementById('username').value = '';
            document.getElementById('password').value = '';
            const errorMsgs = document.querySelectorAll('.text-red-500');
            errorMsgs.forEach(el => el.remove());
            const errorBorders = document.querySelectorAll('.border-red-500');
            errorBorders.forEach(el => {
                el.classList.remove('border-red-500');
                el.classList.add('border-slate-200');
            });

            if (role === 'admin') {
                indicator.style.transform = 'translateX(100%)';
                labelUmkm.classList.remove('text-white');
                labelUmkm.classList.add('text-brand-navy');
                labelAdmin.classList.remove('text-brand-navy');
                labelAdmin.classList.add('text-white');
            } else {
                indicator.style.transform = 'translateX(0)';
                labelUmkm.classList.remove('text-brand-navy');
                labelUmkm.classList.add('text-white');
                labelAdmin.classList.remove('text-white');
                labelAdmin.classList.add('text-brand-navy');
            }
        }

        // Initialize indicator position on page load
        document.addEventListener('DOMContentLoaded', () => {
            const currentRole = document.getElementById('role_type').value;
            switchRole(currentRole);
        });
    </script>
</body>

</html>