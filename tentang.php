<?php
session_start();
require_once 'koneksi.php';
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=2">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Website UMKM</title>
    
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
                    },
                    keyframes: {
                        float: {
                            '0%, 100%': { transform: 'translateY(0)' },
                            '50%': { transform: 'translateY(-20px)' },
                        },
                        pulseGlow: {
                            '0%, 100%': { opacity: 1, filter: 'drop-shadow(0 0 15px rgba(245,158,11,0.6))' },
                            '50%': { opacity: .7, filter: 'drop-shadow(0 0 5px rgba(245,158,11,0.2))' },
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
    </style>
</head>
<body class="bg-pattern text-slate-800 antialiased relative min-h-screen flex flex-col">

    <!-- 1. Floating Navbar (Using previous header logic) -->
    <nav class="fixed top-4 left-1/2 -translate-x-1/2 w-[95%] max-w-6xl bg-white rounded-full px-6 py-3 flex justify-between items-center z-50 shadow-lg shadow-slate-200/50 transition-all duration-300">
        <a href="index.php" class="flex items-center gap-3 group">
            <img src="assets/img/logo.png" alt="Logo UMKM" class="h-11">
            <div class="flex flex-col leading-tight hidden sm:flex">
                <span class="font-bold text-lg tracking-tight text-brand-navy">UMKM Desa Hegarmanah</span>
                <span class="text-black text-xs">Kecamatan Jatinangor</span>
            </div>
        </a>
        
        <div class="hidden md:flex items-center gap-8 font-medium text-black">
            <a href="index.php" class="hover:text-brand-teal transition-colors">Beranda</a>
            <a href="daftar_umkm.php" class="hover:text-brand-teal transition-colors">UMKM Terdaftar</a>
            <a href="tentang.php" class="text-brand-teal font-bold transition-colors">Tentang</a>
        </div>
        
        <div>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="admin/dashboard.php" class="bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-black px-5 py-2.5 rounded-full font-semibold shadow-lg shadow-orange-500/30 transform hover:-translate-y-0.5 transition-all text-sm sm:text-base">
                        Dashboard Admin
                    </a>
                <?php else: ?>
                    <a href="pelaku/dashboard.php" class="bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-black px-5 py-2.5 rounded-full font-semibold shadow-lg shadow-orange-500/30 transform hover:-translate-y-0.5 transition-all text-sm sm:text-base">
                        Dashboard Pelaku
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="login.php" class="bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-black px-5 sm:px-6 py-2.5 rounded-full font-semibold shadow-lg shadow-orange-500/30 transform hover:-translate-y-0.5 transition-all flex items-center gap-2 text-sm sm:text-base">
                    <i data-lucide="user-circle" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Login / Daftar</span>
                    <span class="sm:hidden">Login</span>
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- HEADER -->
    <section class="pt-32 pb-16 px-6 text-center">
        <div class="max-w-4xl mx-auto bg-brand-teal p-8 lg:p-12 rounded-[2.5rem] shadow-2xl border-4 border-white">
            <h2 class="text-4xl lg:text-5xl font-black mb-4" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">Tentang Website UMKM</h2>
            <p class="font-medium text-lg leading-relaxed" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">Kenali lebih dekat inovasi digitalisasi UMKM di Desa Hegarmanah dan panduan lengkap untuk bergabung bersama kami</p>
        </div>
    </section>

    <!-- PROFIL DESA -->
    <section class="py-16 max-w-7xl mx-auto px-6">
        <div class="grid lg:grid-cols-2 gap-16 items-stretch">
            <!-- Floating Image Frame -->
            <div class="relative order-2 lg:order-1 h-full min-h-[350px]">
                <div class="absolute -inset-4 bg-gradient-to-r from-blue-300 to-teal-300 rounded-[2.5rem] filter blur-xl opacity-50 animate-pulse"></div>
                <div class="relative glass rounded-[2rem] p-3 shadow-2xl h-full flex flex-col">
                    <img src="assets/img/hegarmanah.jpg" alt="Desa Hegarmanah" class="w-full h-full object-cover rounded-3xl flex-1 cursor-pointer transition-transform duration-300 hover:scale-[1.02]" onclick="openLightbox(this.src)" title="Klik untuk perbesar">
                </div>
            </div>

            <!-- Content -->
            <div class="order-1 lg:order-2 bg-brand-teal p-8 lg:p-12 rounded-[2.5rem] shadow-2xl border-4 border-white">
                <h6 class="font-extrabold uppercase tracking-widest mb-3 flex items-center gap-2" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">
                    <i data-lucide="landmark" class="w-5 h-5"></i> Profil
                </h6>
                <h3 class="text-4xl lg:text-5xl font-black mb-6 leading-tight" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">Profil Desa Hegarmanah</h3>
                <p class="text-lg font-medium mb-4 leading-relaxed" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">
                    Desa Hegarmanah merupakan salah satu desa yang terletak di Kecamatan Jatinangor, Kabupaten Sumedang, Jawa Barat. Secara geografis dan demografis, desa ini berada di kawasan yang sangat strategis karena berbatasan langsung dengan pusat pendidikan tinggi (kampus-kampus besar) dan pemukiman warga yang padat</p>
                <p class="text-lg font-medium leading-relaxed" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">
                    Secara administratif, Desa Hegarmanah terbagi ke dalam tiga wilayah dusun utama. Potensi ekonomi warga sangat beragam, mulai dari sektor kuliner, kriya, jasa, hingga perdagangan umum. Dengan semangat gotong royong dan inovasi, Desa Hegarmanah terus berbenah menjadi desa yang mandiri dan berdaya saing secara digital</p>
            </div>
        </div>
    </section>
    
    <!-- LATAR BELAKANG -->
    <section class="py-16 max-w-7xl mx-auto px-6">
        <div class="glass rounded-3xl p-10 lg:p-16 text-center shadow-2xl relative overflow-hidden">
            <div class="absolute top-0 right-0 w-64 h-64 bg-teal-200 rounded-full mix-blend-multiply filter blur-3xl opacity-30"></div>
            <div class="absolute bottom-0 left-0 w-64 h-64 bg-orange-200 rounded-full mix-blend-multiply filter blur-3xl opacity-30"></div>
            
            <div class="relative z-10 max-w-4xl mx-auto">
                <h3 class="text-3xl font-black text-brand-navy mb-6">Latar Belakang</h3>
                <p class="text-lg text-black font-medium mb-6 leading-relaxed">
                    Website UMKM Desa Hegarmanah, Kecamatan Jatinangor, Kabupaten Sumedang ini dibuat sebagai upaya strategis pemerintah desa dalam melakukan digitalisasi pendataan dan perluasan promosi potensi ekonomi lokal desa. Mengingat posisi Desa Hegarmanah yang sangat strategis karena berbatasan langsung dengan area kawasan pendidikan (kampus) dan pemukiman yang padat, keberadaan website ini dinilai sangat penting</p>
                <p class="text-lg text-black font-medium leading-relaxed">
                    Website ini bertujuan untuk membantu para pelaku Usaha Mikro, Kecil, dan Menengah (UMKM) agar produk dan jasanya lebih mudah dijangkau dan dikenal oleh masyarakat luas secara online, memudahkan aparatur desa dalam melakukan pemetaan dan pembinaan UMKM, serta membuka peluang pasar yang lebih kompetitif demi mendongkrak kesejahteraan warga Desa Hegarmanah</p>
            </div>
        </div>
    </section>

    <!-- INFO SECTION (Persyaratan & Manfaat) -->
    <section class="py-16 max-w-7xl mx-auto px-6">
        <div class="grid lg:grid-cols-2 gap-12">
            <!-- Persyaratan -->
            <div class="glass rounded-3xl p-10 shadow-lg">
                <h4 class="text-2xl font-black text-brand-navy mb-6 flex items-center gap-3">
                    <i data-lucide="clipboard-list" class="w-8 h-8 text-brand-teal"></i>
                    Persyaratan Pendaftaran
                </h4>
                <ul class="space-y-4">
                    <li class="flex items-start gap-4 text-black font-medium leading-relaxed">
                        <i data-lucide="check-circle-2" class="w-6 h-6 text-brand-orange shrink-0 mt-0.5"></i>
                        Warga Negara Indonesia (WNI) yang berdomisili atau memiliki tempat operasional usaha di wilayah administrasi Desa Hegarmanah</li>
                    <li class="flex items-start gap-4 text-black font-medium leading-relaxed">
                        <i data-lucide="check-circle-2" class="w-6 h-6 text-brand-orange shrink-0 mt-0.5"></i>
                        Memiliki dan melampirkan salinan Kartu Tanda Penduduk (KTP) dan Kartu Keluarga (KK) yang masih berlaku</li>
                    <li class="flex items-start gap-4 text-black font-medium leading-relaxed">
                        <i data-lucide="check-circle-2" class="w-6 h-6 text-brand-orange shrink-0 mt-0.5"></i>
                        Usaha nyata dan telah berjalan secara aktif</li>
                    <li class="flex items-start gap-4 text-black font-medium leading-relaxed">
                        <i data-lucide="check-circle-2" class="w-6 h-6 text-brand-orange shrink-0 mt-0.5"></i>
                        Memiliki dokumentasi/foto produk, jasa, atau tempat fisik usaha yang jelas</li>
                    <li class="flex items-start gap-4 text-black font-medium leading-relaxed">
                        <i data-lucide="check-circle-2" class="w-6 h-6 text-brand-orange shrink-0 mt-0.5"></i>
                        Bersedia mengisi formulir pendaftaran UMKM yang disediakan oleh pihak desa secara jujur dan bertanggung jawab</li>
                </ul>
            </div>
            
            <!-- Manfaat -->
            <div class="bg-gradient-to-br from-brand-navy to-slate-800 text-white rounded-3xl p-10 shadow-2xl relative overflow-hidden">
                <div class="absolute -top-10 -right-10 w-48 h-48 bg-teal-500 rounded-full mix-blend-screen filter blur-3xl opacity-20"></div>
                
                <h4 class="text-2xl font-black mb-6 flex items-center gap-3 relative z-10" style="color: #ffffff !important;">
                    <i data-lucide="gift" class="w-8 h-8 text-brand-teal"></i>
                    Manfaat Bergabung
                </h4>
                <ul class="space-y-6 relative z-10">
                    <li class="flex items-start gap-4 leading-relaxed">
                        <div class="bg-teal-500/20 p-2 rounded-full text-brand-teal shrink-0">
                            <i data-lucide="globe-2" class="w-5 h-5"></i>
                        </div>
                        <span style="color: #ffffff !important;">Promosi online gratis di portal resmi desa yang dapat diakses publik</span>
                    </li>
                    <li class="flex items-start gap-4 leading-relaxed">
                        <div class="bg-teal-500/20 p-2 rounded-full text-brand-teal shrink-0">
                            <i data-lucide="trending-up" class="w-5 h-5"></i>
                        </div>
                        <span style="color: #ffffff !important;">Meningkatkan jangkauan pasar dan potensi konsumen baru</span>
                    </li>
                    <li class="flex items-start gap-4 leading-relaxed">
                        <div class="bg-teal-500/20 p-2 rounded-full text-brand-teal shrink-0">
                            <i data-lucide="award" class="w-5 h-5"></i>
                        </div>
                        <span style="color: #ffffff !important;">Menjadi prioritas saat ada program bantuan, pelatihan, atau pembinaan UMKM dari pemerintah desa/pusat</span>
                    </li>
                    <li class="flex items-start gap-4 leading-relaxed">
                        <div class="bg-teal-500/20 p-2 rounded-full text-brand-teal shrink-0">
                            <i data-lucide="database" class="w-5 h-5"></i>
                        </div>
                        <span style="color: #ffffff !important;">Terintegrasi dalam database ekonomi desa secara legal</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <!-- PROSEDUR PENDAFTARAN -->
    <section class="py-24 border-y border-white/20 mt-8" style="background-color: rgba(20, 83, 45, 0.85);">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center max-w-2xl mx-auto mb-20">
                <h2 class="text-4xl font-black mb-4" style="color: #ffffff !important;">Prosedur Pendaftaran Online</h2>
                <p class="font-bold text-lg" style="color: #ffffff !important;">Langkah mudah untuk mendigitalisasi usaha Anda di Desa Hegarmanah</p>
            </div>
            
            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8 relative mb-12">
                <!-- Connector Line (Desktop) -->
                <div class="hidden lg:block absolute top-12 left-[10%] right-[10%] h-1 bg-gradient-to-r from-brand-teal via-brand-orange to-brand-teal opacity-30 rounded-full"></div>
                
                <!-- Step 1 -->
                <div class="relative text-center group">
                    <div class="w-24 h-24 mx-auto glass rounded-full flex items-center justify-center mb-6 relative z-10 shadow-lg group-hover:scale-110 transition-transform duration-300 border-2 border-white">
                        <div class="absolute inset-0 bg-brand-teal opacity-10 rounded-full"></div>
                        <i data-lucide="file-text" class="w-10 h-10 text-brand-teal"></i>
                        <div class="absolute -top-2 -right-2 w-8 h-8 bg-brand-navy text-white font-bold rounded-full flex items-center justify-center border-2 border-white shadow-sm">1</div>
                    </div>
                    <h5 class="text-xl font-bold mb-2" style="color: #ffffff !important;">Persiapan Data</h5>
                    <p class="font-bold text-sm leading-relaxed" style="color: #ffffff !important;">Siapkan data KTP, KK, detail alamat, serta foto produk atau tempat fisik usaha Anda</p>
                </div>
                
                <!-- Step 2 -->
                <div class="relative text-center group">
                    <div class="w-24 h-24 mx-auto glass rounded-full flex items-center justify-center mb-6 relative z-10 shadow-lg group-hover:scale-110 transition-transform duration-300 border-2 border-white">
                        <div class="absolute inset-0 bg-brand-orange opacity-10 rounded-full"></div>
                        <i data-lucide="mouse-pointer-click" class="w-10 h-10 text-brand-orange"></i>
                        <div class="absolute -top-2 -right-2 w-8 h-8 bg-brand-navy text-white font-bold rounded-full flex items-center justify-center border-2 border-white shadow-sm">2</div>
                    </div>
                    <h5 class="text-xl font-bold mb-2" style="color: #ffffff !important;">Buka Registrasi</h5>
                    <p class="font-bold text-sm leading-relaxed" style="color: #ffffff !important;">Akses halaman pendaftaran melalui tombol Daftar di website ini</p>
                </div>
                
                <!-- Step 3 -->
                <div class="relative text-center group">
                    <div class="w-24 h-24 mx-auto glass rounded-full flex items-center justify-center mb-6 relative z-10 shadow-lg group-hover:scale-110 transition-transform duration-300 border-2 border-white">
                        <div class="absolute inset-0 bg-brand-teal opacity-10 rounded-full"></div>
                        <i data-lucide="form-input" class="w-10 h-10 text-brand-teal"></i>
                        <div class="absolute -top-2 -right-2 w-8 h-8 bg-brand-navy text-white font-bold rounded-full flex items-center justify-center border-2 border-white shadow-sm">3</div>
                    </div>
                    <h5 class="text-xl font-bold mb-2" style="color: #ffffff !important;">Isi Formulir</h5>
                    <p class="font-bold text-sm leading-relaxed" style="color: #ffffff !important;">Lengkapi seluruh isian seperti Email, NIK, dan identitas usaha Anda</p>
                </div>
                
                <!-- Step 4 -->
                <div class="relative text-center group">
                    <div class="w-24 h-24 mx-auto glass rounded-full flex items-center justify-center mb-6 relative z-10 shadow-lg group-hover:scale-110 transition-transform duration-300 border-2 border-white">
                        <div class="absolute inset-0 bg-brand-orange opacity-10 rounded-full"></div>
                        <i data-lucide="badge-check" class="w-10 h-10 text-brand-orange"></i>
                        <div class="absolute -top-2 -right-2 w-8 h-8 bg-brand-navy text-white font-bold rounded-full flex items-center justify-center border-2 border-white shadow-sm">4</div>
                    </div>
                    <h5 class="text-xl font-bold mb-2" style="color: #ffffff !important;">Tunggu Verifikasi</h5>
                    <p class="font-bold text-sm leading-relaxed" style="color: #ffffff !important;">Admin desa akan memeriksa. Jika valid, usaha akan tampil di direktori</p>
                </div>
            </div>
            
            <div class="text-center">
                <a href="register.php" class="inline-flex bg-brand-teal hover:bg-teal-500 text-white px-8 py-4 rounded-full font-bold shadow-xl transition-all hover:-translate-y-1 items-center gap-2">
                    Daftar UMKM Sekarang <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Clean Footer -->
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
                    <p class="text-black leading-relaxed mb-6">
                        Platform digitalisasi UMKM resmi Desa Hegarmanah, Kecamatan Jatinangor, Sumedang. Menghubungkan potensi lokal dengan pasar yang lebih luas</p>
                    <div class="flex gap-3">
                        <a href="#" class="bg-slate-100 hover:bg-brand-teal hover:text-black text-black p-3 rounded-full transition-colors"><i data-lucide="facebook" class="w-5 h-5"></i></a>
                        <a href="#" class="bg-slate-100 hover:bg-brand-teal hover:text-black text-black p-3 rounded-full transition-colors"><i data-lucide="instagram" class="w-5 h-5"></i></a>
                        <a href="#" class="bg-slate-100 hover:bg-brand-teal hover:text-black text-black p-3 rounded-full transition-colors"><i data-lucide="youtube" class="w-5 h-5"></i></a>
                    </div>
                </div>
                
                <!-- Links -->
                <div>
                    <h6 class="font-bold text-brand-navy uppercase tracking-widest text-sm mb-6">Tautan Cepat</h6>
                    <ul class="space-y-4">
                        <li><a href="index.php" class="text-black hover:text-brand-teal font-medium transition-colors">Beranda</a></li>
                        <li><a href="daftar_umkm.php" class="text-black hover:text-brand-teal font-medium transition-colors">Direktori UMKM</a></li>
                        <li><a href="tentang.php" class="text-black hover:text-brand-teal font-medium transition-colors">Tentang Desa</a></li>
                        <li><a href="login.php" class="text-black hover:text-brand-teal font-medium transition-colors">Login / Daftar</a></li>
                    </ul>
                </div>
                
                <!-- Dusun -->
                <div>
                    <h6 class="font-bold text-brand-navy uppercase tracking-widest text-sm mb-6">Wilayah Desa</h6>
                    <ul class="space-y-4">
                        <li class="flex items-center gap-2 text-black font-medium"><div class="w-2 h-2 rounded-full bg-brand-orange"></div> Dusun I</li>
                        <li class="flex items-center gap-2 text-black font-medium"><div class="w-2 h-2 rounded-full bg-brand-teal"></div> Dusun II</li>
                        <li class="flex items-center gap-2 text-black font-medium"><div class="w-2 h-2 rounded-full bg-blue-500"></div> Dusun III</li>
                    </ul>
                </div>
                
                <!-- Contact -->
                <div>
                    <h6 class="font-bold text-brand-navy uppercase tracking-widest text-sm mb-6">Kontak Kami</h6>
                    <ul class="space-y-4">
                        <li class="flex items-start gap-3">
                            <i data-lucide="map-pin" class="w-5 h-5 text-brand-teal shrink-0 mt-0.5"></i>
                            <span class="text-black font-medium leading-relaxed">Kantor Kepala Desa Hegarmanah, Jl. Ir. Soekarno No. 230, Jatinangor, Sumedang</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i data-lucide="mail" class="w-5 h-5 text-brand-teal shrink-0"></i>
                            <span class="text-black font-medium">info@hegarmanah.desa.id</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i data-lucide="phone" class="w-5 h-5 text-brand-teal shrink-0"></i>
                            <span class="text-black font-medium">(022) 1234567</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-slate-200 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
                <p class="text-black text-sm font-medium">
                    &copy; <?= date('Y') ?> Sistem Informasi UMKM Desa Hegarmanah. All rights reserved</p>
                <div class="text-black text-sm font-medium flex gap-4">
                    <a href="#" class="hover:text-brand-navy transition-colors">Privacy Policy</a>
                    <a href="#" class="hover:text-brand-navy transition-colors">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Initialize Lucide Icons -->
    <script>
        lucide.createIcons();
    </script>
<!-- Lightbox Modal -->
<div id="lightboxModal" onclick="closeLightbox()" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.85); z-index:9999; justify-content:center; align-items:center; cursor:zoom-out; backdrop-filter:blur(8px);">
    <div style="position:relative; max-width:90vw; max-height:90vh;" onclick="event.stopPropagation()">
        <img id="lightboxImg" src="" alt="Foto Desa Hegarmanah" style="max-width:90vw; max-height:85vh; border-radius:1.5rem; box-shadow:0 25px 60px rgba(0,0,0,0.5); object-fit:contain; display:block;">
        <button onclick="closeLightbox()" style="position:absolute; top:-18px; right:-18px; background:white; border:none; border-radius:50%; width:40px; height:40px; font-size:20px; font-weight:bold; cursor:pointer; box-shadow:0 4px 12px rgba(0,0,0,0.3); color:#333; display:flex; align-items:center; justify-content:center; line-height:1;">&times;</button>
    </div>
</div>

<script>
function openLightbox(src) {
    document.getElementById('lightboxImg').src = src;
    const modal = document.getElementById('lightboxModal');
    modal.style.display = 'flex';
    modal.style.opacity = '0';
    setTimeout(() => { modal.style.transition = 'opacity 0.3s ease'; modal.style.opacity = '1'; }, 10);
    document.body.style.overflow = 'hidden';
}
function closeLightbox() {
    const modal = document.getElementById('lightboxModal');
    modal.style.opacity = '0';
    setTimeout(() => { modal.style.display = 'none'; modal.style.transition = ''; }, 300);
    document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeLightbox();
});
</script>
</body>
</html>
