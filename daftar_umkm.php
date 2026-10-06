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

// Limit Pagination
$limit = 12;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Menghitung total data khusus untuk search dan filter (diperlukan untuk pagination dinamis)
$countQuery = "
    SELECT COUNT(*) 
    FROM umkm 
    WHERE status = 'TERVERIFIKASI'
";
$countParams = [];

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$kategori_id = isset($_GET['kategori_id']) ? $_GET['kategori_id'] : '';
$dusun_filter = isset($_GET['dusun']) ? $_GET['dusun'] : '';

if (!empty($search)) {
    $countQuery .= " AND nama_usaha LIKE :search";
    $countParams[':search'] = "%$search%";
}

if (!empty($kategori_id)) {
    $countQuery .= " AND kategori_id = :kategori_id";
    $countParams[':kategori_id'] = $kategori_id;
}

if (!empty($dusun_filter)) {
    $countQuery .= " AND dusun = :dusun";
    $countParams[':dusun'] = $dusun_filter;
}

$stmtCountFiltered = $pdo->prepare($countQuery);
$stmtCountFiltered->execute($countParams);
$total_data = $stmtCountFiltered->fetchColumn();
$total_pages = ceil($total_data / $limit);

$query = "
    SELECT umkm.*, kategori.nama_kategori 
    FROM umkm 
    JOIN kategori ON umkm.kategori_id = kategori.id 
    WHERE umkm.status = 'TERVERIFIKASI'
";
$params = [];

if (!empty($search)) {
    $query .= " AND umkm.nama_usaha LIKE :search";
    $params[':search'] = "%$search%";
}

if (!empty($kategori_id)) {
    $query .= " AND umkm.kategori_id = :kategori_id";
    $params[':kategori_id'] = $kategori_id;
}

if (!empty($dusun_filter)) {
    $query .= " AND umkm.dusun = :dusun";
    $params[':dusun'] = $dusun_filter;
}

$query .= " ORDER BY umkm.id DESC LIMIT :limit OFFSET :offset";

$stmtUmkm = $pdo->prepare($query);

// Binding params manual karena LIMIT/OFFSET tidak bisa dipassing lewat execute array jika pakai string type
foreach ($params as $key => $value) {
    $stmtUmkm->bindValue($key, $value);
}
$stmtUmkm->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmtUmkm->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmtUmkm->execute();
$umkms = $stmtUmkm->fetchAll();
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=2">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UMKM Terdaftar Desa Hegarmanah</title>
    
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

    <!-- 1. Floating Navbar -->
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
            <a href="daftar_umkm.php" class="text-brand-teal font-bold transition-colors">UMKM Terdaftar</a>
            <a href="tentang.php" class="hover:text-brand-teal transition-colors">Tentang</a>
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

    <!-- Hero Header -->
    <header class="pt-32 pb-8 px-6 relative z-10 text-center">
        <div class="max-w-3xl mx-auto">
            <h1 class="text-4xl lg:text-5xl font-extrabold mb-4" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">UMKM Terdaftar Desa Hegarmanah</h1>
            <p class="text-lg font-semibold mb-4" style="color: #ffffff !important; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">Jelajahi berbagai usaha lokal menarik karya warga Desa Hegarmanah</p>
        </div>
    </header>

    <!-- Search & Filter Form -->
    <div class="relative z-20 px-6 max-w-4xl mx-auto w-full mb-10">
        <form action="daftar_umkm.php" method="GET" class="glass bg-white/80 rounded-[2rem] sm:rounded-full p-2 flex flex-col sm:flex-row gap-2 shadow-xl shadow-slate-200/50 border border-white/60">
                <div class="relative flex-grow flex items-center">
                    <i data-lucide="search" class="w-5 h-5 text-slate-400 absolute left-4"></i>
                    <input type="text" name="search" class="w-full bg-transparent border-0 py-3 pl-12 pr-4 text-slate-700 placeholder-slate-400 focus:ring-0 focus:outline-none" placeholder="Cari nama usaha..." value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <div class="h-8 w-px bg-slate-300 hidden sm:block self-center"></div>
                
                <div class="relative sm:w-48 flex items-center shrink-0">
                    <i data-lucide="list-filter" class="w-5 h-5 text-slate-400 absolute left-4"></i>
                    <select name="kategori_id" class="w-full bg-transparent border-0 py-3 pl-12 pr-8 text-slate-700 focus:ring-0 focus:outline-none appearance-none cursor-pointer truncate">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($kategoris as $kat): ?>
                            <option value="<?= $kat['id'] ?>" <?= ($kategori_id == $kat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kat['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="h-8 w-px bg-slate-300 hidden md:block self-center"></div>

                <div class="relative sm:w-56 flex items-center shrink-0">
                    <i data-lucide="map-pin" class="w-5 h-5 text-slate-400 absolute left-4"></i>
                    <select name="dusun" class="w-full bg-transparent border-0 py-3 pl-12 pr-8 text-slate-700 focus:ring-0 focus:outline-none appearance-none cursor-pointer truncate">
                        <option value="">Semua Wilayah</option>
                        <option value="Dusun I" <?= ($dusun_filter === 'Dusun I') ? 'selected' : '' ?>>Dusun I (Sukamanah, Gentramanah, Hegarmanah, Sukamaju, Sukanegla, Mekarasih)</option>
                        <option value="Dusun II" <?= ($dusun_filter === 'Dusun II') ? 'selected' : '' ?>>Dusun II (Cisaladah, Margamulya, Neglasari, Margamekar, Panorama)</option>
                        <option value="Dusun III" <?= ($dusun_filter === 'Dusun III') ? 'selected' : '' ?>>Dusun III (Sukawening, Cikuda, Margalaksana)</option>
                    </select>
                </div>
                
                <button type="submit" class="bg-brand-teal hover:bg-teal-500 text-white px-8 py-3 rounded-full font-bold shadow-md hover:shadow-lg transition-all sm:w-auto w-full">
                    Cari
                </button>
        </form>
    </div>

    <main class="flex-grow max-w-7xl mx-auto px-6 pb-24 w-full">
        <?php if (count($umkms) > 0): ?>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($umkms as $u): ?>
                    <!-- UMKM Card -->
                    <div class="group relative rounded-3xl overflow-hidden shadow-xl hover:shadow-2xl transition-all duration-500 flex flex-col h-[450px]">
                        <img src="<?= (!empty($u['foto']) ? (strpos($u['foto'], 'http') === 0 ? $u['foto'] : (file_exists('uploads/umkm/'.$u['foto']) ? 'uploads/umkm/'.htmlspecialchars($u['foto']) : 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=800')) : 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=800') ?>" class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-105" alt="<?= htmlspecialchars($u['nama_usaha']) ?>">
                        
                        <div class="absolute inset-0 bg-gradient-to-t from-brand-navy/95 via-brand-navy/40 to-transparent"></div>
                        
                        <!-- Top Badge -->
                        <div class="absolute top-4 left-4">
                            <span class="inline-block bg-brand-orange text-white text-xs font-bold px-3 py-1.5 rounded-full uppercase tracking-wider shadow-md">
                                <?= htmlspecialchars($u['nama_kategori']) ?>
                            </span>
                        </div>

                        <!-- Content Bottom -->
                        <div class="absolute bottom-0 left-0 right-0 p-6 flex flex-col justify-end">
                            <h4 class="text-2xl font-extrabold text-white mb-2 leading-tight"><?= htmlspecialchars($u['nama_usaha']) ?></h4>
                            <div class="flex items-start gap-2 text-slate-300 mb-3">
                                <i data-lucide="map-pin" class="w-4 h-4 text-brand-orange mt-0.5 shrink-0"></i>
                                <div class="flex flex-col">
                                    <span class="text-sm font-medium">
                                        <?= htmlspecialchars($u['dusun']) ?> 
                                        <?php if(!empty($u['rt'])) echo "RT " . htmlspecialchars($u['rt']); ?> 
                                        <?php if(!empty($u['rw'])) echo "RW " . htmlspecialchars($u['rw']); ?>
                                    </span>
                                    <?php if(!empty($u['alamat'])): ?>
                                        <span class="text-xs text-slate-400 mt-0.5 line-clamp-1"><?= htmlspecialchars($u['alamat']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <p class="text-slate-300 text-sm mb-5 line-clamp-2">
                                <?= htmlspecialchars($u['deskripsi'] ?? 'Jelajahi produk dan layanan unggulan dari usaha lokal kami ini. Mendukung pertumbuhan ekonomi desa.') ?>
                            </p>
                            <div class="flex gap-2">
                                <a href="detail.php?id=<?= $u['id'] ?>" class="flex-grow bg-brand-teal hover:bg-teal-500 text-white text-center px-4 py-3 rounded-full font-semibold shadow-xl shadow-teal-500/30 transition-all hover:scale-105 flex items-center justify-center gap-2">
                                    <i data-lucide="eye" class="w-4 h-4"></i> Lihat Produk
                                </a>
                                <?php if (!empty($u['link_gmaps'])): ?>
                                <a href="<?= htmlspecialchars($u['link_gmaps']) ?>" target="_blank" class="shrink-0 bg-blue-600 hover:bg-blue-700 text-white px-4 py-3 rounded-full shadow-xl shadow-blue-600/30 transition-all hover:scale-105 flex items-center justify-center" title="Buka Rute Map">
                                    <i data-lucide="map-pin" class="w-5 h-5"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="flex justify-center mt-12 gap-2">
                    <?php
                    $qparams = $_GET;
                    unset($qparams['page']);
                    $qstring = http_build_query($qparams);
                    $qprefix = !empty($qstring) ? '&' . $qstring : '';
                    ?>
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?><?= $qprefix ?>" class="px-4 h-10 flex items-center justify-center gap-2 rounded-full glass font-bold text-brand-teal hover:bg-brand-teal hover:text-white transition-colors shadow-sm">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i> Sebelumnya
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?= $i ?><?= $qprefix ?>" class="w-10 h-10 flex items-center justify-center rounded-full font-bold transition-colors shadow-sm <?= ($page == $i) ? 'bg-brand-teal text-white shadow-lg' : 'glass text-slate-600 hover:bg-brand-teal hover:text-white' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?><?= $qprefix ?>" class="px-4 h-10 flex items-center justify-center gap-2 rounded-full glass font-bold text-brand-teal hover:bg-brand-teal hover:text-white transition-colors shadow-sm">
                            Lanjut <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="glass border border-slate-200 rounded-3xl p-12 text-center shadow-sm max-w-2xl mx-auto">
                <div class="bg-slate-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="search-x" class="w-10 h-10 text-slate-400"></i>
                </div>
                <h3 class="text-2xl font-bold text-brand-navy mb-2">UMKM Tidak Ditemukan</h3>
                <p class="text-slate-500">Kami tidak menemukan data UMKM yang cocok dengan pencarian Anda. Silakan coba kata kunci atau kategori lain</p>
            </div>
        <?php endif; ?>
    </main>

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
</body>
</html>
