<?php
session_start();
require_once 'koneksi.php';

// Ambil total UMKM
$stmtTotal = $pdo->query("SELECT COUNT(*) FROM umkm WHERE status = 'TERVERIFIKASI'");
$totalUmkm = $stmtTotal->fetchColumn();

// Ambil total Kategori
$stmtKat = $pdo->query("SELECT COUNT(*) FROM kategori");
$totalKategori = $stmtKat->fetchColumn();

// Ambil daftar kategori untuk filter
$stmtListKat = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
$kategoris = $stmtListKat->fetchAll();

// Get 6 UMKM Unggulan (Featured)
$stmtFeatured = $pdo->query("
    SELECT umkm.*, kategori.nama_kategori 
    FROM umkm 
    JOIN kategori ON umkm.kategori_id = kategori.id 
    WHERE umkm.status = 'TERVERIFIKASI'
    ORDER BY umkm.id DESC LIMIT 6
");
$featuredUmkms = $stmtFeatured->fetchAll();
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=2">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UMKM Desa Hegarmanah</title>
    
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
                        'float-slow': 'float 6s ease-in-out infinite',
                        'float-medium': 'float 4s ease-in-out infinite',
                        'float-fast': 'float 3s ease-in-out infinite',
                        'pulse-glow': 'pulseGlow 2s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                        'ken-burns': 'kenBurns 25s ease-out infinite alternate',
                    },
                    keyframes: {
                        float: {
                            '0%, 100%': { transform: 'translateY(0)' },
                            '50%': { transform: 'translateY(-20px)' },
                        },
                        pulseGlow: {
                            '0%, 100%': { opacity: 1, filter: 'drop-shadow(0 0 15px rgba(245,158,11,0.6))' },
                            '50%': { opacity: .7, filter: 'drop-shadow(0 0 5px rgba(245,158,11,0.2))' },
                        },
                        kenBurns: {
                            '0%': { transform: 'scale(1.2) translateX(8%)' },
                            '100%': { transform: 'scale(1) translateX(0%)' },
                        },
                        marquee: {
                            '0%': { transform: 'translateX(0)' },
                            '100%': { transform: 'translateX(-50%)' }
                        },
                        marqueeReverse: {
                            '0%': { transform: 'translateX(-50%)' },
                            '100%': { transform: 'translateX(0)' }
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
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #64748b; }
        
        /* Glassmorphism Utilities */
        .glass {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
        .glass-dark {
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        /* Dynamic Background Pattern for Public Pages */
        .bg-pattern {
            background-color: #FDE047 !important;
            background-image: url("assets/img/home-pattern.svg") !important;
            background-size: cover !important;
            background-attachment: fixed !important;
            background-position: center !important;
        }

                        /* New Text Styling: Campuran Warna */
        body.bg-pattern { color: #111827 !important; } /* Hitam/Gelap */
        
        /* Judul Utama: Biru Tua */
        h1, h2, h3, .text-brand-navy, .display-4, .h1, .h2, .h3 {
            color: #123B5D !important;
        }
        
        /* Sub-judul: Hijau Tua */
        h4, h5, h6, .h4, .h5, .h6 {
            color: #14532D !important;
        }
        
        /* Teks paragraf: Hitam */
        p, span:not(.badge):not(.nav-link), small, li, .text-slate-900, .text-slate-800, .text-slate-700, .text-slate-600, .text-slate-500, .text-gray-900, .text-gray-800, .text-gray-700, .text-gray-600, .text-gray-500, .text-gray-400, .text-muted, .text-black {
            color: #111827 !important;
        }

        /* Protect buttons & dark backgrounds */
        .btn, .btn span, .btn i, .btn-primary, .btn-success {
            color: #ffffff !important;
        }
        .bg-brand-navy *, .bg-slate-900 * {
            color: #ffffff !important;
        }
        
        /* Navbar Text */
        .nav-link { color: #123B5D !important; font-weight: 800; }
    
        /* UMKM Card Protection (Latar belakang overlay gelap) */
        .group.relative h4 { color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.8) !important; }
        .group.relative span, .group.relative p, .group.relative div { color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.8) !important; }
        .group.relative .bg-brand-orange { color: #ffffff !important; text-shadow: none !important; }
        
        /* Marquee Animation */
        .animate-marquee-ltr {
            animation: marqueeReverse 40s linear infinite;
        }
        .animate-marquee-rtl {
            animation: marquee 40s linear infinite;
        }
        
        /* Hero section is now contained within a teal box, so custom text classes are removed */
        @keyframes movePatternBg {
            0% { background-position: 0 0; }
            100% { background-position: 100px 100px; }
        }
        .animate-pattern-bg {
            animation: movePatternBg 5s linear infinite;
        }
    </style>
</head>
<body class="bg-pattern text-slate-800 antialiased relative overflow-x-hidden">

    <!-- 1. Floating Navbar (Using previous header logic) -->
    <nav class="fixed top-4 left-1/2 -translate-x-1/2 w-[95%] max-w-6xl bg-white rounded-full px-6 py-3 flex justify-between items-center z-50 shadow-lg shadow-slate-200/50 transition-all duration-300">
        <a href="index.php" class="flex items-center gap-3 group">
            <img src="assets/img/logo.png" alt="Logo UMKM" class="h-11">
            <div class="flex flex-col leading-tight hidden sm:flex">
                <span class="font-bold text-lg tracking-tight text-brand-navy">UMKM Desa Hegarmanah</span>
                <span class="text-slate-500 text-xs">Kecamatan Jatinangor</span>
            </div>
        </a>
        
        <div class="hidden md:flex items-center gap-8 font-medium text-slate-600">
            <a href="index.php" class="text-brand-teal font-bold transition-colors">Beranda</a>
            <a href="daftar_umkm.php" class="hover:text-brand-teal transition-colors">UMKM Terdaftar</a>
            <a href="tentang.php" class="hover:text-brand-teal transition-colors">Tentang</a>
        </div>
        
        <div>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="admin/dashboard.php" class="bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-white px-5 py-2.5 rounded-full font-semibold shadow-lg shadow-orange-500/30 transform hover:-translate-y-0.5 transition-all text-sm sm:text-base">
                        Dashboard Admin
                    </a>
                <?php else: ?>
                    <a href="pelaku/dashboard.php" class="bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-white px-5 py-2.5 rounded-full font-semibold shadow-lg shadow-orange-500/30 transform hover:-translate-y-0.5 transition-all text-sm sm:text-base">
                        Dashboard Pelaku
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="login.php" class="bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-white px-5 sm:px-6 py-2.5 rounded-full font-semibold shadow-lg shadow-orange-500/30 transform hover:-translate-y-0.5 transition-all flex items-center gap-2 text-sm sm:text-base">
                    <i data-lucide="user-circle" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Login / Daftar</span>
                    <span class="sm:hidden">Login</span>
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- 2. Hero Section -->
    <main class="relative pt-20 pb-16 lg:pt-24 lg:pb-24 px-6 max-w-7xl mx-auto overflow-hidden">
        <div class="grid lg:grid-cols-2 gap-12 items-center">
            
            <!-- Hero Text -->
            <div class="relative z-10 text-center lg:text-left bg-brand-teal p-8 lg:p-12 rounded-[2.5rem] shadow-2xl">
                
                <h1 class="text-5xl lg:text-6xl font-extrabold leading-tight tracking-tight mb-6 mt-4 drop-shadow-md" style="color: #ffffff !important;">
                    Pusat Digitalisasi <br/>
                    UMKM Hegarmanah
                </h1>
                
                <p class="text-lg lg:text-xl font-medium mb-10 max-w-xl mx-auto lg:mx-0 leading-relaxed" style="color: #ffffff !important;">
                    Platform website resmi bagi pelaku usaha di Desa Hegarmanah, Kecamatan Jatinangor. Wadah kolaborasi dan promosi untuk mewujudkan ekonomi desa yang mandiri dan berdaya saing tinggi</p>
                
                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                    <a href="daftar_umkm.php" class="bg-white hover:bg-slate-100 text-brand-teal px-8 py-4 rounded-full font-bold shadow-xl shadow-teal-900/30 flex items-center justify-center gap-2 transition-all hover:scale-105 text-lg">
                        Eksplorasi UMKM <i data-lucide="arrow-right" class="w-5 h-5"></i>
                    </a>
                    <a href="login.php" class="bg-brand-orange hover:bg-orange-600 text-white px-8 py-4 rounded-full font-bold shadow-xl shadow-orange-500/30 flex items-center justify-center gap-2 transition-all hover:scale-105 text-lg">
                        Gabung UMKM <i data-lucide="rocket" class="w-5 h-5"></i>
                    </a>
                </div>
            </div>
            
            <!-- Hero Anti-Gravity Floating Cards (Slider) -->
            <div class="relative h-[540px] hidden lg:block ml-4">
                <!-- Background decorative elements -->
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] bg-teal-200 rounded-full mix-blend-multiply filter blur-3xl opacity-50 animate-pulse"></div>
                <div class="absolute top-1/2 left-1/4 w-[400px] h-[400px] bg-orange-200 rounded-full mix-blend-multiply filter blur-3xl opacity-50 animate-pulse" style="animation-delay: 2s;"></div>
                
                <!-- Main Mockup Image Slider -->
                <div class="absolute top-0 left-0 right-0 bottom-0 glass rounded-3xl p-3 shadow-2xl z-10 border border-white/60 group">
                    <div id="heroSlider" class="relative w-full h-full rounded-2xl overflow-hidden">
                        <?php 
                        // Jika tidak ada data UMKM unggulan, gunakan default
                        if(count($featuredUmkms) == 0) {
                            $featuredUmkms = [
                                ['nama_usaha' => 'Produk UMKM Desa', 'nama_kategori' => 'Lokal', 'foto' => 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=800']
                            ];
                        }
                        
                        foreach($featuredUmkms as $index => $u): 
                            $foto = !empty($u['foto']) ? (strpos($u['foto'], 'http') === 0 ? $u['foto'] : (file_exists('uploads/umkm/'.$u['foto']) ? 'uploads/umkm/'.htmlspecialchars($u['foto']) : 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=800')) : 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=800';
                        ?>
                            <div class="absolute inset-0 transition-opacity duration-1000 ease-in-out <?= $index === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0' ?>" data-slide="<?= $index ?>">
                                <img src="<?= $foto ?>" alt="<?= htmlspecialchars($u['nama_usaha']) ?>" class="w-full h-full object-cover transform transition-transform duration-[10s] group-hover:scale-110">
                                <div class="absolute inset-0 bg-gradient-to-t from-brand-navy/90 via-transparent to-transparent"></div>
                                <div class="absolute bottom-0 left-0 right-0 p-8 text-white transform translate-y-4 group-hover:translate-y-0 transition-transform duration-500">
                                    <span class="inline-block bg-brand-teal text-white text-sm font-bold px-4 py-1.5 rounded-full mb-3 uppercase tracking-wider shadow-lg"><?= htmlspecialchars($u['nama_kategori']) ?></span>
                                    <h3 class="text-4xl font-extrabold mb-2 line-clamp-2 drop-shadow-md text-white !text-white"><?= htmlspecialchars($u['nama_usaha']) ?></h3>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
        </div>
    </main>

    <!-- 3. Counter / Statistik -->
    <section class="max-w-7xl mx-auto px-6 relative z-20 -mt-10 lg:-mt-20">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Stat 1 -->
            <div class="glass p-8 rounded-3xl flex items-center gap-6 shadow-xl shadow-slate-200/50 hover:-translate-y-2 transition-transform duration-300">
                <div class="bg-gradient-to-br from-teal-400 to-teal-600 p-4 rounded-2xl shadow-lg shadow-teal-500/40 text-white">
                    <i data-lucide="store" class="w-8 h-8"></i>
                </div>
                <div>
                    <h3 class="text-4xl font-extrabold text-brand-navy mb-1"><?= $totalUmkm ?>+</h3>
                    <p class="text-sm font-semibold text-slate-500 uppercase tracking-widest">UMKM Terdaftar</p>
                </div>
            </div>
            
            <!-- Stat 2 -->
            <div class="glass p-8 rounded-3xl flex items-center gap-6 shadow-xl shadow-slate-200/50 hover:-translate-y-2 transition-transform duration-300">
                <div class="bg-gradient-to-br from-orange-400 to-orange-600 p-4 rounded-2xl shadow-lg shadow-orange-500/40 text-white">
                    <i data-lucide="tags" class="w-8 h-8"></i>
                </div>
                <div>
                    <h3 class="text-4xl font-extrabold text-brand-navy mb-1"><?= $totalKategori ?></h3>
                    <p class="text-sm font-semibold text-slate-500 uppercase tracking-widest">Kategori Usaha</p>
                </div>
            </div>
            
            <!-- Stat 3 -->
            <div class="glass p-8 rounded-3xl flex items-center gap-6 shadow-xl shadow-slate-200/50 hover:-translate-y-2 transition-transform duration-300">
                <div class="bg-gradient-to-br from-blue-400 to-blue-600 p-4 rounded-2xl shadow-lg shadow-blue-500/40 text-white">
                    <i data-lucide="activity" class="w-8 h-8"></i>
                </div>
                <div>
                    <h3 class="text-4xl font-extrabold text-brand-navy mb-1">98%</h3>
                    <p class="text-sm font-semibold text-slate-500 uppercase tracking-widest">Tingkat Keaktifan</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Kategori UMKM -->
    <section class="py-16 max-w-7xl mx-auto px-6">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <h2 class="text-4xl font-extrabold mb-4" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">Jelajahi Berdasarkan Kategori</h2>
            <p class="font-medium text-lg" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">Temukan layanan dan produk sesuai kebutuhan Anda dengan mudah</p>
        </div>
        
        <div class="flex flex-wrap justify-center gap-4">
            <?php 
            $icons = ['shopping-bag', 'coffee', 'wrench', 'heart', 'shopping-cart', 'palette', 'scissors'];
            foreach ($kategoris as $index => $kat): 
                $icon = $icons[$index % count($icons)];
            ?>
                <a href="daftar_umkm.php?kategori_id=<?= $kat['id'] ?>" class="group bg-white px-6 py-4 rounded-full flex items-center gap-3 hover:bg-brand-teal hover:text-white transition-all duration-300 shadow-md hover:shadow-xl hover:shadow-teal-500/30 hover:-translate-y-1">
                    <div class="bg-white p-2 rounded-full text-brand-orange group-hover:text-brand-teal transition-colors shadow-sm">
                        <i data-lucide="<?= $icon ?>" class="w-5 h-5"></i>
                    </div>
                    <span class="font-bold text-slate-700 group-hover:text-white"><?= htmlspecialchars($kat['nama_kategori']) ?></span>
                </a>
            <?php endforeach; ?>
            <a href="daftar_umkm.php" class="group bg-brand-navy text-white px-8 py-4 rounded-full flex items-center gap-3 hover:bg-slate-800 transition-all duration-300 shadow-md hover:shadow-xl hover:-translate-y-1 font-bold">
                Lihat Semua <i data-lucide="arrow-right" class="w-5 h-5 group-hover:translate-x-1 transition-transform"></i>
            </a>
        </div>
    </section>

    <!-- 5. UMKM Unggulan -->
    <section class="py-10 bg-white/50 backdrop-blur-sm border-y border-white/50">
        <div class="max-w-7xl mx-auto px-6">
            <div class="flex flex-col md:flex-row justify-between items-end mb-8 gap-6">
                <div>
                    <h2 class="text-4xl font-extrabold mb-4" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">UMKM Unggulan</h2>
                    <p class="font-medium text-lg" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">Usaha lokal pilihan yang wajib Anda ketahui</p>
                </div>
                <a href="daftar_umkm.php" class="hidden md:inline-flex bg-white border-2 border-brand-teal text-brand-teal hover:bg-brand-teal hover:text-white px-8 py-3 rounded-full font-bold shadow-lg transition-colors items-center gap-2">
                    Lihat Semua UMKM <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
            </div>

            <?php if (count($featuredUmkms) >= 1): ?>
            <div class="grid lg:grid-cols-12 gap-6">
                
                <!-- Sisi Kiri: 2 Foto Besar -->
                <div class="lg:col-span-6 flex flex-col gap-6">
                    <?php for($i=0; $i<2; $i++): ?>
                        <?php if (isset($featuredUmkms[$i])): $u = $featuredUmkms[$i]; ?>
                        <div class="group relative rounded-3xl overflow-hidden shadow-xl hover:shadow-2xl transition-all duration-500 h-[300px] flex flex-col">
                            <img src="<?= (!empty($u['foto']) ? (strpos($u['foto'], 'http') === 0 ? $u['foto'] : (file_exists('uploads/umkm/'.$u['foto']) ? 'uploads/umkm/'.htmlspecialchars($u['foto']) : 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=800')) : 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=800') ?>" class="w-full h-full object-cover animate-ken-burns absolute inset-0" alt="<?= htmlspecialchars($u['nama_usaha']) ?>">
                            
                            <div class="absolute inset-0 bg-gradient-to-t from-brand-navy/95 via-brand-navy/40 to-transparent"></div>
                            
                            <div class="relative mt-auto p-8 z-10">
                                <span class="inline-block bg-brand-teal text-white text-xs font-bold px-3 py-1.5 rounded-full mb-3 uppercase tracking-wider shadow-md"><?= htmlspecialchars($u['nama_kategori']) ?></span>
                                <h4 class="text-3xl font-extrabold text-white mb-2 line-clamp-1"><?= htmlspecialchars($u['nama_usaha']) ?></h4>
                                <div class="flex items-center justify-between mt-3">
                                    <div class="flex items-center gap-2 text-slate-300">
                                        <i data-lucide="map-pin" class="w-5 h-5 text-brand-orange"></i>
                                        <span class="text-base font-medium line-clamp-1"><?= htmlspecialchars($u['dusun']) ?></span>
                                    </div>
                                    <a href="detail.php?id=<?= $u['id'] ?>" class="bg-white/20 hover:bg-brand-teal text-white p-3 rounded-full backdrop-blur-sm transition-colors shrink-0">
                                        <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <!-- Slot Kosong -->
                        <div class="group relative rounded-3xl overflow-hidden bg-slate-100/50 shadow-sm border border-slate-200 h-[300px] flex items-center justify-center">
                            <div class="text-center text-slate-400 p-6">
                                <i data-lucide="store" class="w-12 h-12 mx-auto mb-3 opacity-30"></i>
                                <p class="font-semibold text-sm uppercase tracking-widest text-slate-500">Slot UMKM</p>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>

                <!-- Sisi Kanan: 4 Foto Kecil -->
                <div class="lg:col-span-6 grid grid-cols-2 gap-6">
                    <?php for($i=2; $i<6; $i++): ?>
                        <?php if (isset($featuredUmkms[$i])): $u = $featuredUmkms[$i]; ?>
                        <div class="group relative rounded-3xl overflow-hidden shadow-xl hover:shadow-2xl transition-all duration-500 h-[300px] flex flex-col">
                            <img src="<?= (!empty($u['foto']) ? (strpos($u['foto'], 'http') === 0 ? $u['foto'] : (file_exists('uploads/umkm/'.$u['foto']) ? 'uploads/umkm/'.htmlspecialchars($u['foto']) : 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=800')) : 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=800') ?>" class="w-full h-full object-cover animate-ken-burns absolute inset-0" alt="<?= htmlspecialchars($u['nama_usaha']) ?>">
                            
                            <div class="absolute inset-0 bg-gradient-to-t from-brand-navy/95 via-brand-navy/40 to-transparent"></div>
                            
                            <div class="relative mt-auto p-5 z-10">
                                <span class="inline-block bg-brand-teal text-white text-[10px] font-bold px-2.5 py-1 rounded-full mb-2 uppercase tracking-wider shadow-md"><?= htmlspecialchars($u['nama_kategori']) ?></span>
                                <h4 class="text-xl font-extrabold text-white mb-1 line-clamp-1"><?= htmlspecialchars($u['nama_usaha']) ?></h4>
                                <div class="flex items-center justify-between mt-2">
                                    <div class="flex items-center gap-1.5 text-slate-300">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-brand-orange"></i>
                                        <span class="text-sm font-medium line-clamp-1"><?= htmlspecialchars($u['dusun']) ?></span>
                                    </div>
                                    <a href="detail.php?id=<?= $u['id'] ?>" class="bg-brand-teal hover:bg-teal-500 text-white px-4 py-2 rounded-full text-xs font-bold backdrop-blur-sm transition-colors shrink-0 shadow-md">
                                        Lihat Produk
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <!-- Slot Kosong -->
                        <div class="group relative rounded-3xl overflow-hidden bg-slate-100/50 shadow-sm border border-slate-200 h-[300px] flex items-center justify-center">
                            <div class="text-center text-slate-400 p-4">
                                <i data-lucide="image" class="w-8 h-8 mx-auto mb-2 opacity-30"></i>
                                <p class="font-medium text-xs uppercase tracking-widest text-slate-500">Tersedia</p>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>

            </div>
            
            <div class="mt-8 text-center">
                <a href="daftar_umkm.php" class="inline-flex bg-white border-2 border-brand-teal text-brand-teal hover:bg-brand-teal hover:text-white px-8 py-3 rounded-full font-bold shadow-lg transition-colors items-center gap-2 justify-center">
                    Lihat Semua UMKM <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
            </div>
            <?php else: ?>
                <div class="bg-white/80 border border-slate-200 rounded-3xl p-8 text-center shadow-sm">
                    <p class="text-slate-500 font-medium">Belum cukup data UMKM untuk ditampilkan di sini</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 6. Profil Ekonomi Hegarmanah -->
    <section class="py-16 max-w-7xl mx-auto px-6">
        <div class="grid lg:grid-cols-2 gap-16 items-stretch">
            <!-- Floating Image Frame -->
            <div class="relative order-2 lg:order-1 h-full min-h-[400px]">
                <div class="absolute -inset-4 bg-gradient-to-r from-orange-300 to-teal-300 rounded-[2.5rem] filter blur-xl opacity-50 animate-pulse"></div>
                <div class="relative glass rounded-[2rem] p-3 shadow-2xl h-full flex flex-col">
                    <?php
                    // Buat daftar slide dari semua UMKM unggulan
                    $tentangSlides = [];
                    foreach ($featuredUmkms as $u) {
                        $img = 'assets/img/hegarmanah.jpg'; // default
                        if (!empty($u['foto']) && file_exists('uploads/umkm/' . $u['foto'])) {
                            $img = 'uploads/umkm/' . htmlspecialchars($u['foto']);
                        }
                        $tentangSlides[] = [
                            'img'     => $img,
                            'name'    => htmlspecialchars($u['nama_usaha']),
                            'address' => htmlspecialchars($u['alamat']),
                        ];
                    }
                    // Jika tidak ada UMKM, pakai default desa
                    if (empty($tentangSlides)) {
                        $tentangSlides[] = [
                            'img'     => 'assets/img/hegarmanah.jpg',
                            'name'    => 'Desa Hegarmanah',
                            'address' => 'Pusat Aktivitas Ekonomi',
                        ];
                    }
                    ?>
                    <!-- Slideshow Tentang Desa -->
                    <div id="tentangSlider" class="relative w-full h-full rounded-3xl overflow-hidden flex-1" style="min-height:300px;">
                        <?php foreach ($tentangSlides as $idx => $slide): ?>
                        <div class="tentang-slide absolute inset-0 transition-opacity duration-1000 <?= $idx === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0' ?>">
                            <img src="<?= $slide['img'] ?>" alt="<?= $slide['name'] ?>" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/90 via-slate-900/40 to-transparent"></div>
                            <div class="absolute bottom-0 left-0 right-0 p-6 lg:p-8" style="color: #ffffff !important;">
                                <span class="bg-brand-orange text-xs lg:text-sm font-bold px-3 py-1 rounded-full mb-3 inline-block shadow-lg" style="color: #ffffff !important;">UMKM Desa</span>
                                <h3 class="text-2xl lg:text-3xl font-black mb-2 drop-shadow-md" style="color: #ffffff !important; text-shadow: 1px 1px 4px rgba(0,0,0,0.6);"><?= $slide['name'] ?></h3>
                                <p class="text-sm lg:text-base flex items-start gap-2 drop-shadow-md" style="color: #ffffff !important;">
                                    <i data-lucide="map-pin" class="w-5 h-5 shrink-0 mt-0.5 text-brand-orange"></i>
                                    <span class="line-clamp-2" style="color: #ffffff !important;"><?= $slide['address'] ?></span>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="order-1 lg:order-2 bg-brand-teal p-8 lg:p-12 rounded-[2.5rem] shadow-2xl border-4 border-white">
                <h6 class="font-extrabold uppercase tracking-widest mb-3 flex items-center gap-2" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">
                    <i data-lucide="info" class="w-5 h-5"></i> Tentang Desa
                </h6>
                <h2 class="text-4xl lg:text-5xl font-black leading-tight mb-6" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">Pusat Aktivitas Ekonomi yang Berkembang Pesat</h2>
                <p class="text-lg font-medium mb-8 leading-relaxed" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">
                    Desa Hegarmanah terletak di Kecamatan Jatinangor, Kabupaten Sumedang. Berbatasan langsung dengan kawasan pendidikan tinggi, desa ini memiliki ekosistem ekonomi yang sangat hidup dan mandiri</p>
                
                <ul class="space-y-4 mb-10">
                    <li class="flex items-start gap-4 p-4 bg-brand-orange rounded-2xl hover:-translate-y-1 transition-transform border border-white/20 shadow-md">
                        <div class="bg-white p-2 rounded-full text-brand-orange mt-0.5 shrink-0 shadow-sm">
                            <i data-lucide="check" class="w-5 h-5"></i>
                        </div>
                        <span class="font-medium" style="color: #ffffff !important;">Potensi lokal yang beragam dan autentik</span>
                    </li>
                    <li class="flex items-start gap-4 p-4 bg-brand-orange rounded-2xl hover:-translate-y-1 transition-transform border border-white/20 shadow-md">
                        <div class="bg-white p-2 rounded-full text-brand-orange mt-0.5 shrink-0 shadow-sm">
                            <i data-lucide="check" class="w-5 h-5"></i>
                        </div>
                        <span class="font-medium" style="color: #ffffff !important;">Mendukung digitalisasi untuk menjangkau pasar lebih luas</span>
                    </li>
                    <li class="flex items-start gap-4 p-4 bg-brand-orange rounded-2xl hover:-translate-y-1 transition-transform border border-white/20 shadow-md">
                        <div class="bg-white p-2 rounded-full text-brand-orange mt-0.5 shrink-0 shadow-sm">
                            <i data-lucide="check" class="w-5 h-5"></i>
                        </div>
                        <span class="font-medium" style="color: #ffffff !important;">Komunitas pelaku usaha yang saling mendukung</span>
                    </li>
                </ul>
                
                <a href="tentang.php" class="inline-flex bg-white hover:bg-slate-100 text-brand-teal px-8 py-4 rounded-full font-bold shadow-xl transition-all hover:-translate-y-1 items-center gap-2">
                    Pelajari Profil Desa <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- 7. 4 Langkah "Cara Bergabung" -->
    <section class="py-16 border-y border-white/20 relative animate-pattern-bg" style="background-color: rgba(20, 83, 45, 0.85); background-image: repeating-linear-gradient(45deg, rgba(253,224,71,0.15) 0, rgba(253,224,71,0.15) 2px, transparent 2px, transparent 10px);">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center max-w-2xl mx-auto mb-16">
                <h2 class="text-4xl font-black mb-4" style="color: #ffffff !important;">Cara Bergabung Menjadi Mitra UMKM</h2>
                <p class="font-bold text-lg" style="color: #ffffff !important;">Langkah mudah untuk mendigitalisasi usaha Anda di Desa Hegarmanah</p>
            </div>
            
            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8 relative">
                <!-- Connector Line (Desktop) -->
                <div class="hidden lg:block absolute top-12 left-[10%] right-[10%] h-1 bg-gradient-to-r from-brand-teal via-brand-orange to-brand-teal opacity-30 rounded-full"></div>
                
                <!-- Step 1 -->
                <div class="relative text-center group">
                    <div class="w-24 h-24 mx-auto glass rounded-full flex items-center justify-center mb-6 relative z-10 shadow-lg group-hover:scale-110 transition-transform duration-300 border-2 border-white">
                        <div class="absolute inset-0 bg-brand-teal opacity-10 rounded-full"></div>
                        <i data-lucide="user-plus" class="w-10 h-10 text-brand-teal"></i>
                        <!-- Step Number -->
                        <div class="absolute -top-2 -right-2 w-8 h-8 bg-brand-navy text-white font-bold rounded-full flex items-center justify-center border-2 border-white shadow-sm">1</div>
                    </div>
                    <h5 class="text-xl font-bold mb-2" style="color: #ffffff !important;">Buat Akun</h5>
                    <p class="font-bold text-sm" style="color: #ffffff !important;">Daftarkan diri menggunakan email Anda di portal ini</p>
                </div>
                
                <!-- Step 2 -->
                <div class="relative text-center group">
                    <div class="w-24 h-24 mx-auto glass rounded-full flex items-center justify-center mb-6 relative z-10 shadow-lg group-hover:scale-110 transition-transform duration-300 border-2 border-white">
                        <div class="absolute inset-0 bg-brand-orange opacity-10 rounded-full"></div>
                        <i data-lucide="layout-dashboard" class="w-10 h-10 text-brand-orange"></i>
                        <div class="absolute -top-2 -right-2 w-8 h-8 bg-brand-navy text-white font-bold rounded-full flex items-center justify-center border-2 border-white shadow-sm">2</div>
                    </div>
                    <h5 class="text-xl font-bold mb-2" style="color: #ffffff !important;">Isi Profil</h5>
                    <p class="font-bold text-sm" style="color: #ffffff !important;">Lengkapi data usaha, alamat, kontak, dan unggah foto</p>
                </div>
                
                <!-- Step 3 -->
                <div class="relative text-center group">
                    <div class="w-24 h-24 mx-auto glass rounded-full flex items-center justify-center mb-6 relative z-10 shadow-lg group-hover:scale-110 transition-transform duration-300 border-2 border-white">
                        <div class="absolute inset-0 bg-brand-teal opacity-10 rounded-full"></div>
                        <i data-lucide="shield-check" class="w-10 h-10 text-brand-teal"></i>
                        <div class="absolute -top-2 -right-2 w-8 h-8 bg-brand-navy text-white font-bold rounded-full flex items-center justify-center border-2 border-white shadow-sm">3</div>
                    </div>
                    <h5 class="text-xl font-bold mb-2" style="color: #ffffff !important;">Verifikasi</h5>
                    <p class="font-bold text-sm" style="color: #ffffff !important;">Admin desa akan meninjau dan memverifikasi data Anda</p>
                </div>
                
                <!-- Step 4 -->
                <div class="relative text-center group">
                    <div class="w-24 h-24 mx-auto glass rounded-full flex items-center justify-center mb-6 relative z-10 shadow-lg group-hover:scale-110 transition-transform duration-300 border-2 border-white">
                        <div class="absolute inset-0 bg-brand-orange opacity-10 rounded-full"></div>
                        <i data-lucide="globe-2" class="w-10 h-10 text-brand-orange"></i>
                        <div class="absolute -top-2 -right-2 w-8 h-8 bg-brand-navy text-white font-bold rounded-full flex items-center justify-center border-2 border-white shadow-sm">4</div>
                    </div>
                    <h5 class="text-xl font-bold mb-2" style="color: #ffffff !important;">Go Digital!</h5>
                    <p class="font-bold text-sm" style="color: #ffffff !important;">Usaha Anda resmi tampil di direktori publik desa</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 8. Lokasi & Peta Hegarmanah -->
    <section class="py-16 max-w-7xl mx-auto px-6">
        <div class="grid lg:grid-cols-12 gap-12 items-center">
            <!-- Text Content -->
            <div class="lg:col-span-5 bg-brand-teal p-8 lg:p-12 rounded-[2.5rem] shadow-2xl border-4 border-white">
                <div class="bg-white text-brand-teal w-16 h-16 rounded-2xl flex items-center justify-center mb-6 shadow-sm">
                    <i data-lucide="map-pin" class="w-8 h-8"></i>
                </div>
                <h3 class="text-4xl font-black leading-tight mb-6" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">Temukan UMKM di Sekitar Hegarmanah</h3>
                <p class="font-medium text-lg leading-relaxed mb-8" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">
                    Desa kami berada di lokasi strategis. Gunakan peta berikut untuk menavigasi dan menemukan sentra-sentra ekonomi lokal yang tersebar di Dusun I, II, dan III secara akurat</p>
                <a href="daftar_umkm.php" class="inline-flex bg-white hover:bg-slate-100 text-brand-teal px-8 py-4 rounded-full font-bold shadow-xl transition-all items-center gap-2 border-0">
                    <i data-lucide="search" class="w-5 h-5"></i> Jelajahi Direktori
                </a>
            </div>
            
            <!-- Map Embedded in 3D Frame -->
            <div class="lg:col-span-7">
                <div class="relative rounded-[2.5rem] p-4 glass shadow-2xl border border-white/50 transform hover:scale-[1.02] transition-transform duration-500">
                    <div class="overflow-hidden rounded-[2rem] shadow-inner bg-slate-100">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15843.080531580193!2d107.76674390000001!3d-6.918073899999999!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e68c4a9a08a49c9%3A0xc3cf230559cefb1e!2sHegarmanah%2C%20Kec.%20Jatinangor%2C%20Kabupaten%20Sumedang%2C%20Jawa%20Barat!5e0!3m2!1sid!2sid!4v1700000000000!5m2!1sid!2sid" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="w-full"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 9. Banner CTA & Footer -->
    <div class="max-w-7xl mx-auto px-6 mb-8">
        <!-- CTA Banner -->
        <div class="relative overflow-hidden rounded-[3rem] bg-[#0f172a] text-center py-16 px-6 shadow-2xl border border-white/20" style="background-image: url('assets/img/cta-pattern.svg'); background-size: cover; background-position: center;">
            <!-- Ambient glows -->
            <div class="absolute top-0 left-0 w-64 h-64 bg-blue-500 rounded-full mix-blend-screen filter blur-[100px] opacity-40"></div>
            <div class="absolute bottom-0 right-0 w-64 h-64 bg-cyan-500 rounded-full mix-blend-screen filter blur-[100px] opacity-30"></div>
            
            <div class="relative z-10 max-w-2xl mx-auto">
                <h2 class="text-4xl lg:text-5xl font-black mb-6 drop-shadow-md" style="color: #fde047 !important;">Punya Usaha di Desa Hegarmanah?</h2>
                <p class="text-lg mb-10 font-medium drop-shadow-md" style="color: #ffffff !important;">Jadilah bagian dari digitalisasi desa. Promosikan usaha Anda dan jangkau lebih banyak pelanggan sekarang juga</p>
                <a href="login.php" class="inline-flex bg-gradient-to-r from-orange-400 to-orange-600 hover:from-orange-500 hover:to-orange-700 text-white px-10 py-4 rounded-full font-extrabold shadow-xl shadow-orange-900/50 hover:-translate-y-1 transition-all items-center gap-2 text-lg">
                    Daftar Sekarang <i data-lucide="arrow-up-right" class="w-6 h-6"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Clean Footer -->
    <footer class="bg-white border-t border-slate-200 pt-16 pb-8 mt-8">
        <div class="max-w-7xl mx-auto px-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 mb-10">
                <!-- Brand -->
                <div class="lg:col-span-1">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="bg-brand-navy text-white p-2.5 rounded-xl">
                            <i data-lucide="store" class="w-6 h-6"></i>
                        </div>
                        <span class="font-black text-2xl tracking-tight text-brand-navy">Hegarmanah</span>
                    </div>
                    <p class="text-slate-500 leading-relaxed mb-6">
                        Platform digitalisasi UMKM resmi Desa Hegarmanah, Kecamatan Jatinangor, Sumedang. Menghubungkan potensi lokal dengan pasar yang lebih luas</p>
                    <div class="flex gap-3">
                        <a href="#" class="bg-slate-100 hover:bg-brand-teal hover:text-white text-slate-400 p-3 rounded-full transition-colors"><i data-lucide="facebook" class="w-5 h-5"></i></a>
                        <a href="#" class="bg-slate-100 hover:bg-brand-teal hover:text-white text-slate-400 p-3 rounded-full transition-colors"><i data-lucide="instagram" class="w-5 h-5"></i></a>
                        <a href="#" class="bg-slate-100 hover:bg-brand-teal hover:text-white text-slate-400 p-3 rounded-full transition-colors"><i data-lucide="youtube" class="w-5 h-5"></i></a>
                    </div>
                </div>
                
                <!-- Links -->
                <div>
                    <h6 class="font-bold text-brand-navy uppercase tracking-widest text-sm mb-6">Tautan Cepat</h6>
                    <ul class="space-y-4">
                        <li><a href="index.php" class="text-slate-500 hover:text-brand-teal font-medium transition-colors">Beranda</a></li>
                        <li><a href="daftar_umkm.php" class="text-slate-500 hover:text-brand-teal font-medium transition-colors">Direktori UMKM</a></li>
                        <li><a href="tentang.php" class="text-slate-500 hover:text-brand-teal font-medium transition-colors">Tentang Desa</a></li>
                        <li><a href="login.php" class="text-slate-500 hover:text-brand-teal font-medium transition-colors">Login / Daftar</a></li>
                    </ul>
                </div>
                
                <!-- Dusun -->
                <div>
                    <h6 class="font-bold text-brand-navy uppercase tracking-widest text-sm mb-6">Wilayah Desa</h6>
                    <ul class="space-y-4">
                        <li class="flex items-center gap-2 text-slate-500 font-medium"><div class="w-2 h-2 rounded-full bg-brand-orange"></div> Dusun I</li>
                        <li class="flex items-center gap-2 text-slate-500 font-medium"><div class="w-2 h-2 rounded-full bg-brand-teal"></div> Dusun II</li>
                        <li class="flex items-center gap-2 text-slate-500 font-medium"><div class="w-2 h-2 rounded-full bg-blue-500"></div> Dusun III</li>
                    </ul>
                </div>
                
                <!-- Contact -->
                <div>
                    <h6 class="font-bold text-brand-navy uppercase tracking-widest text-sm mb-6">Kontak Kami</h6>
                    <ul class="space-y-4">
                        <li class="flex items-start gap-3">
                            <i data-lucide="map-pin" class="w-5 h-5 text-brand-teal shrink-0 mt-0.5"></i>
                            <span class="text-slate-500 font-medium leading-relaxed">Kantor Kepala Desa Hegarmanah, Jl. Ir. Soekarno No. 230, Jatinangor, Sumedang</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i data-lucide="mail" class="w-5 h-5 text-brand-teal shrink-0"></i>
                            <span class="text-slate-500 font-medium">info@hegarmanah.desa.id</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i data-lucide="phone" class="w-5 h-5 text-brand-teal shrink-0"></i>
                            <span class="text-slate-500 font-medium">(022) 1234567</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-slate-200 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
                <p class="text-slate-400 text-sm font-medium">
                    &copy; <?= date('Y') ?> Sistem Informasi UMKM Desa Hegarmanah. All rights reserved</p>
                <div class="text-slate-400 text-sm font-medium flex gap-4">
                    <a href="#" class="hover:text-brand-navy transition-colors">Privacy Policy</a>
                    <a href="#" class="hover:text-brand-navy transition-colors">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Initialize Lucide Icons & Slider -->
    <script>
        lucide.createIcons();
        
        // Hero Slider Logic
        document.addEventListener('DOMContentLoaded', () => {
            const slides = document.querySelectorAll('#heroSlider [data-slide]');
            if(slides.length > 1) {
                let currentSlide = 0;
                setInterval(() => {
                    slides[currentSlide].classList.remove('opacity-100', 'z-10');
                    slides[currentSlide].classList.add('opacity-0', 'z-0');
                    
                    currentSlide = (currentSlide + 1) % slides.length;
                    
                    slides[currentSlide].classList.remove('opacity-0', 'z-0');
                    slides[currentSlide].classList.add('opacity-100', 'z-10');
                }, 4000); // Change image every 4 seconds
            }
        });

        // Tentang Desa Slideshow
        (function() {
            const slides = document.querySelectorAll('.tentang-slide');
            if (slides.length > 1) {
                let current = 0;
                setInterval(() => {
                    slides[current].classList.remove('opacity-100', 'z-10');
                    slides[current].classList.add('opacity-0', 'z-0');
                    current = (current + 1) % slides.length;
                    slides[current].classList.remove('opacity-0', 'z-0');
                    slides[current].classList.add('opacity-100', 'z-10');
                    lucide.createIcons();
                }, 2000);
            }
        })();
    </script>
</body>
</html>
