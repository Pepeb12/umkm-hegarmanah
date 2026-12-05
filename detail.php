<?php
session_start();
require_once 'koneksi.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int) $_GET['id'];

// Ambil data umkm beserta nama kategorinya
$query = "
    SELECT umkm.*, kategori.nama_kategori, kategori.kode_kategori 
    FROM umkm 
    JOIN kategori ON umkm.kategori_id = kategori.id 
    WHERE umkm.id = :id AND umkm.status = 'TERVERIFIKASI'
";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$umkm = $stmt->fetch();

if (!$umkm) {
    header("Location: index.php");
    exit;
}

$rating_msg = '';
$rating_err = '';

// Proses Simpan Rating Usaha (Pengunjung UMKM)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating_umkm'])) {
    $nama_pengunjung = trim($_POST['nama_pengunjung'] ?? '');
    $rating_val = (int) ($_POST['rating_umkm'] ?? 0);
    $ulasan_umkm = trim($_POST['ulasan_umkm'] ?? '');

    if ($nama_pengunjung === '' || $rating_val < 1 || $rating_val > 5) {
        $rating_err = "Nama pengunjung dan pilihan bintang (1-5) wajib diisi!";
    } else {
        $stmtIns = $pdo->prepare("INSERT INTO rating_umkm (umkm_id, nama_pengunjung, rating, ulasan) VALUES (:umkm_id, :nama, :rating, :ulasan)");
        $stmtIns->execute([
            ':umkm_id' => $id,
            ':nama'    => $nama_pengunjung,
            ':rating'  => $rating_val,
            ':ulasan'  => $ulasan_umkm
        ]);
        header("Location: detail.php?id=" . $id . "&rated=umkm#informasi-usaha");
        exit;
    }
}

// Proses Simpan Rating Produk (Khusus Pengunjung yang Sudah Membeli)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating_produk'])) {
    $produk_id    = (int) ($_POST['produk_id'] ?? 0);
    $nama_pembeli = trim($_POST['nama_pembeli'] ?? '');
    $rating_prod  = (int) ($_POST['rating_produk'] ?? 0);
    $ulasan_prod  = trim($_POST['ulasan_produk'] ?? '');
    $sudah_beli   = isset($_POST['konfirmasi_beli']);

    if (!$sudah_beli) {
        $rating_err = "Anda harus mencentang konfirmasi bahwa sudah membeli produk ini.";
    } elseif ($produk_id <= 0 || $nama_pembeli === '' || $rating_prod < 1 || $rating_prod > 5) {
        $rating_err = "Nama pembeli dan jumlah bintang produk (1-5) wajib diisi!";
    } else {
        $stmtInsP = $pdo->prepare("INSERT INTO rating_produk (produk_id, umkm_id, nama_pembeli, rating, ulasan) VALUES (:produk_id, :umkm_id, :nama, :rating, :ulasan)");
        $stmtInsP->execute([
            ':produk_id' => $produk_id,
            ':umkm_id'   => $id,
            ':nama'      => $nama_pembeli,
            ':rating'    => $rating_prod,
            ':ulasan'    => $ulasan_prod
        ]);
        header("Location: detail.php?id=" . $id . "&rated=produk#katalog-produk");
        exit;
    }
}

if (isset($_GET['rated'])) {
    if ($_GET['rated'] === 'umkm') {
        $rating_msg = "Terima kasih! Rating Anda untuk usaha ini berhasil disimpan.";
    } elseif ($_GET['rated'] === 'produk') {
        $rating_msg = "Terima kasih! Ulasan & rating pembelian produk berhasil ditambahkan.";
    }
}

// Hitung Rata-rata Rating Usaha
$stmtAvgUmkm = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_rating FROM rating_umkm WHERE umkm_id = :id");
$stmtAvgUmkm->execute([':id' => $id]);
$statRatingUmkm = $stmtAvgUmkm->fetch();
$avgRatingUmkm  = $statRatingUmkm['avg_rating'] ? round($statRatingUmkm['avg_rating'], 1) : 0;
$totalRatingUmkm = (int) $statRatingUmkm['total_rating'];

// Ambil 5 ulasan usaha terbaru
$stmtListRatingUmkm = $pdo->prepare("SELECT * FROM rating_umkm WHERE umkm_id = :id ORDER BY id DESC LIMIT 5");
$stmtListRatingUmkm->execute([':id' => $id]);
$listRatingUmkm = $stmtListRatingUmkm->fetchAll();

// Ambil daftar produk untuk UMKM ini beserta rata-rata rating produknya
$stmtProduk = $pdo->prepare("
    SELECT produk.*, 
           COALESCE(AVG(rating_produk.rating), 0) AS avg_rating, 
           COUNT(rating_produk.id) AS total_rating
    FROM produk 
    LEFT JOIN rating_produk ON produk.id = rating_produk.produk_id
    WHERE produk.umkm_id = :id 
    GROUP BY produk.id
    ORDER BY produk.id DESC
");
$stmtProduk->execute([':id' => $id]);
$produkList = $stmtProduk->fetchAll();

// Format Nomor WhatsApp & Pesan Otomatis
$waUrl = '';
if (!empty($umkm['no_hp'])) {
    $cleanPhone = preg_replace('/[^0-9]/', '', $umkm['no_hp']);
    if (str_starts_with($cleanPhone, '0')) {
        $cleanPhone = '62' . substr($cleanPhone, 1);
    }
    $pesanOtomatis = "Halo " . $umkm['nama_usaha'] . ", saya melihat profil usaha Anda di website UMKM Desa Hegarmanah dan tertarik untuk bertanya/memesan produk Anda.";
    $waUrl = "https://wa.me/" . $cleanPhone . "?text=" . urlencode($pesanOtomatis);
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=2">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($umkm['nama_usaha']) ?> - UMKM Hegarmanah</title>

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
                        'float': 'float 6s ease-in-out infinite',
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
                        },
                        float: {
                            '0%, 100%': {
                                transform: 'translateY(0)'
                            },
                            '50%': {
                                transform: 'translateY(-10px)'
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
        /* Glassmorphism Classes */
        .glass {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        }

        .glass-dark {
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Dynamic Background Pattern */
        .bg-pattern {
            background-color: #FDE047 !important;
            background-image: url("assets/img/home-pattern.svg") !important;
            background-size: cover !important;
            background-attachment: fixed !important;
            background-position: center !important;
        }

        /* Image Hover Effects */
        .img-hover-zoom {
            overflow: hidden;
        }

        .img-hover-zoom img {
            transition: transform 0.5s ease;
        }

        .img-hover-zoom:hover img {
            transform: scale(1.05);
        }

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

        /* Modal specific styling */
        body.modal-open {
            overflow: hidden;
        }

        /* New Text Styling: Campuran Warna */
        body.bg-pattern {
            color: #111827 !important;
        }

        /* Judul Utama: Biru Tua */
        h1,
        h2,
        h3,
        .text-brand-navy,
        .display-4,
        .h1,
        .h2,
        .h3 {
            color: #123B5D !important;
        }

        /* Sub-judul: Hijau Tua */
        h4,
        h5,
        h6,
        .h4,
        .h5,
        .h6 {
            color: #14532D !important;
        }

        /* Teks paragraf: Hitam */
        p,
        span:not(.badge):not(.nav-link):not(.text-white),
        small,
        li,
        .text-slate-900,
        .text-slate-800,
        .text-slate-700,
        .text-slate-600,
        .text-slate-500,
        .text-gray-900,
        .text-gray-800,
        .text-gray-700,
        .text-gray-600,
        .text-gray-500,
        .text-gray-400,
        .text-muted,
        .text-black {
            color: #111827 !important;
        }

        /* Protect buttons & dark backgrounds */
        .btn,
        .btn span,
        .btn i,
        .btn-primary,
        .btn-success,
        .btn-white-text,
        .btn-white-text span {
            color: #ffffff !important;
        }

        .bg-brand-navy *,
        .bg-slate-900 * {
            color: #ffffff !important;
        }

        /* Star Rating Colors */
        .star-active {
            color: #f59e0b !important;
            fill: #f59e0b !important;
        }

        .star-inactive {
            color: #cbd5e1 !important;
            fill: none !important;
        }

        /* Navbar Text */
        .nav-link {
            color: #123B5D !important;
            font-weight: 800;
        }

        /* UMKM Card Protection */
        .group.relative h4 {
            color: #ffffff !important;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.8) !important;
        }

        .group.relative span,
        .group.relative p,
        .group.relative div {
            color: #ffffff !important;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.8) !important;
        }

        .group.relative .bg-brand-orange {
            color: #ffffff !important;
            text-shadow: none !important;
        }
    </style>
</head>

<body class="bg-pattern antialiased min-h-screen flex flex-col relative text-slate-700">

    <!-- Fixed Solid Navbar -->
    <nav class="fixed w-full z-50 top-0 bg-white border-b-2 border-brand-navy shadow-sm h-[74px] flex items-center transition-all duration-300">
        <div class="w-full max-w-7xl mx-auto px-6 flex justify-between items-center">
            <!-- Logo & Brand -->
            <a href="index.php" class="flex items-center gap-3 group">
                <img src="assets/img/logo.png" alt="Logo UMKM" class="h-10">
                <div class="flex flex-col leading-tight hidden sm:flex">
                    <span class="font-bold text-lg tracking-tight text-brand-navy">UMKM Desa Hegarmanah</span>
                    <span class="text-slate-500 text-xs">Kecamatan Jatinangor</span>
                </div>
            </a>

            <!-- Desktop Menu -->
            <div class="hidden md:flex items-center gap-8">
                <a href="index.php" class="text-sm font-bold text-slate-500 hover:text-brand-teal transition-colors">Beranda</a>
                <a href="daftar_umkm.php" class="text-sm font-bold text-brand-teal transition-colors relative">
                    UMKM Terdaftar
                    <span class="absolute -bottom-1 left-0 w-full h-0.5 bg-brand-teal rounded-full"></span>
                </a>
                <a href="tentang.php" class="text-sm font-bold text-slate-500 hover:text-brand-teal transition-colors">Tentang</a>
            </div>

            <!-- Auth Buttons -->
            <div class="hidden md:flex items-center gap-3">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?= $_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'pelaku/dashboard.php' ?>" class="bg-brand-navy hover:bg-slate-800 text-white text-sm font-bold py-2.5 px-6 rounded-xl transition-all shadow-lg shadow-brand-navy/30 btn-white-text">
                        Dashboard
                    </a>
                <?php else: ?>
                    <a href="login.php" class="text-sm font-bold text-brand-navy hover:text-brand-teal transition-colors px-2">Masuk</a>
                    <a href="register.php" class="bg-brand-teal hover:bg-teal-600 text-white text-sm font-bold py-2.5 px-6 rounded-xl transition-all shadow-lg shadow-brand-teal/30 transform hover:-translate-y-0.5 btn-white-text">
                        Daftar
                    </a>
                <?php endif; ?>
            </div>

            <!-- Mobile Menu Button -->
            <button class="md:hidden text-brand-navy p-2 focus:outline-none" id="mobileMenuBtn">
                <i data-lucide="menu" class="w-6 h-6"></i>
            </button>
        </div>

        <!-- Mobile Menu Panel -->
        <div class="md:hidden hidden absolute top-full left-0 w-full bg-white border-b-2 border-brand-navy p-4 flex-col gap-4 shadow-xl" id="mobileMenuPanel">
            <a href="index.php" class="text-sm font-bold text-slate-600 px-4 py-2 hover:bg-slate-100 rounded-lg">Beranda</a>
            <a href="daftar_umkm.php" class="text-sm font-bold text-brand-teal px-4 py-2 bg-slate-50 rounded-lg">UMKM Terdaftar</a>
            <a href="tentang.php" class="text-sm font-bold text-slate-600 px-4 py-2 hover:bg-slate-100 rounded-lg">Tentang</a>
            <hr class="border-slate-200">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?= $_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'pelaku/dashboard.php' ?>" class="bg-brand-navy text-white text-sm font-bold py-3 px-4 rounded-xl text-center btn-white-text">Dashboard</a>
            <?php else: ?>
                <a href="login.php" class="text-sm font-bold text-brand-navy px-4 py-2 text-center border-2 border-brand-navy rounded-xl">Masuk</a>
                <a href="register.php" class="bg-brand-teal text-white text-sm font-bold py-3 px-4 rounded-xl text-center btn-white-text">Daftar UMKM</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-grow pt-[74px] pb-0 w-full relative z-10">
        <div class="overflow-hidden flex flex-col shadow-2xl border-b-2 border-brand-navy bg-white min-h-[calc(100vh-74px)]">

            <!-- Breadcrumb / Back -->
            <div class="px-8 md:px-10 pt-6 pb-2">
                <a href="daftar_umkm.php" class="inline-flex items-center gap-2 text-brand-teal font-bold hover:text-teal-700 transition-colors bg-slate-50 hover:bg-slate-100 px-4 py-2 rounded-full shadow-sm border border-slate-200">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Direktori
                </a>
            </div>

            <?php if (!empty($rating_msg)): ?>
                <div class="mx-8 md:mx-10 mt-4 bg-teal-50 border border-teal-300 text-teal-900 px-5 py-3.5 rounded-2xl font-semibold flex items-center gap-2 shadow-sm">
                    <i data-lucide="check-circle-2" class="w-5 h-5 text-brand-teal shrink-0"></i>
                    <span><?= htmlspecialchars($rating_msg) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($rating_err)): ?>
                <div class="mx-8 md:mx-10 mt-4 bg-red-50 border border-red-300 text-red-900 px-5 py-3.5 rounded-2xl font-semibold flex items-center gap-2 shadow-sm">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-600 shrink-0"></i>
                    <span><?= htmlspecialchars($rating_err) ?></span>
                </div>
            <?php endif; ?>

            <!-- Hero Card -->
            <div class="px-8 md:px-10 pb-8 md:pb-10 pt-4 flex flex-col md:flex-row md:items-center justify-between gap-6 border-b-2 border-brand-teal/20 bg-white">
                <div>
                    <h1 class="text-4xl md:text-5xl font-black text-brand-navy mb-3 tracking-tight"><?= htmlspecialchars($umkm['nama_usaha']) ?></h1>
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="bg-brand-teal text-white text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider flex items-center gap-1" title="Kode Kategori">
                            <i data-lucide="tag" class="w-3 h-3"></i> <?= !empty($umkm['kode_kategori']) ? htmlspecialchars($umkm['kode_kategori']) . ' - ' : '' ?><?= htmlspecialchars($umkm['nama_kategori']) ?>
                        </span>
                        <span class="bg-slate-200 text-slate-700 text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1">
                            <i data-lucide="calendar" class="w-3 h-3"></i> Sejak <?= !empty($umkm['tanggal_berdiri']) ? date('Y', strtotime($umkm['tanggal_berdiri'])) : '-' ?>
                        </span>
                        <span class="bg-amber-100 border border-amber-300 text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1.5">
                            <i data-lucide="star" class="w-3.5 h-3.5 star-active"></i>
                            <?= $totalRatingUmkm > 0 ? $avgRatingUmkm . ' / 5.0 (' . $totalRatingUmkm . ' ulasan)' : 'Belum ada rating' ?>
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <?php if (!empty($umkm['link_gmaps'])): ?>
                        <a href="<?= htmlspecialchars($umkm['link_gmaps']) ?>" target="_blank" class="shrink-0 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 px-6 rounded-2xl shadow-lg shadow-blue-600/30 transform hover:-translate-y-1 transition-all flex items-center gap-2 btn-white-text">
                            <i data-lucide="map-pin" class="w-5 h-5"></i> Rute Maps
                        </a>
                    <?php endif; ?>
                    <?php if (!empty($waUrl)): ?>
                        <a href="<?= htmlspecialchars($waUrl) ?>" target="_blank" class="shrink-0 bg-[#25D366] hover:bg-[#1ebd5a] text-white font-bold py-3.5 px-6 rounded-2xl shadow-lg shadow-[#25D366]/30 transform hover:-translate-y-1 transition-all flex items-center gap-2 btn-white-text">
                            <i data-lucide="phone" class="w-5 h-5"></i> WhatsApp
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Bagian Atas: Katalog Produk -->
            <div id="katalog-produk" class="p-8 md:p-10 border-b-2 border-brand-teal/20">
                <?php if (count($produkList) > 0): ?>
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-3xl font-black text-brand-navy flex items-center gap-2">
                            <i data-lucide="package" class="w-8 h-8 text-brand-teal"></i> Katalog Produk
                        </h3>
                        <span class="bg-slate-200 text-slate-700 text-sm font-bold px-4 py-2 rounded-full"><?= count($produkList) ?> Produk</span>
                    </div>

                    <div class="grid lg:grid-cols-12 gap-8">
                        <!-- Produk Paling Kiri (Besar) -->
                        <?php
                        $p = $produkList[0];
                        $avgP = round((float)$p['avg_rating'], 1);
                        $totP = (int)$p['total_rating'];
                        ?>
                        <div class="lg:col-span-7 bg-white/60 rounded-[2rem] p-4 flex flex-col hover:shadow-2xl hover:border-brand-teal/50 transition-all h-full border border-slate-200 shadow-sm">
                            <div class="rounded-[1.5rem] overflow-hidden bg-slate-100 aspect-[4/3] relative mb-6 img-hover-zoom group cursor-pointer" onclick="openModal(this.querySelector('img').src)">
                                <?php if ($p['foto_produk'] && file_exists("uploads/produk/" . $p['foto_produk'])): ?>
                                    <img src="uploads/produk/<?= htmlspecialchars($p['foto_produk']) ?>" class="w-full h-full object-cover" alt="Foto Produk">
                                <?php else: ?>
                                    <img src="https://placehold.co/800x600?text=Produk" class="w-full h-full object-cover" alt="Default">
                                <?php endif; ?>
                                <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center backdrop-blur-[2px]">
                                    <i data-lucide="zoom-in" class="w-12 h-12 text-white"></i>
                                </div>
                            </div>
                            <div class="px-4 pb-4 flex-grow flex flex-col">
                                <h5 class="font-black text-brand-navy text-2xl mb-1 leading-tight"><?= htmlspecialchars($p['nama_produk']) ?></h5>
                                <p class="text-sm text-slate-500 mb-2 font-bold tracking-wide"><i data-lucide="hash" class="w-3 h-3 inline"></i> <?= htmlspecialchars($p['kode_produk'] ?? '-') ?></p>

                                <!-- Rating Produk Bintang -->
                                <div class="flex flex-wrap items-center gap-2 mb-3">
                                    <div class="flex items-center gap-0.5">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <i data-lucide="star" class="w-4 h-4 <?= ($s <= round($avgP)) ? 'star-active' : 'star-inactive' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="text-xs font-bold text-slate-600">
                                        <?= $totP > 0 ? "$avgP / 5.0 ($totP ulasan pembeli)" : "Belum ada ulasan pembeli" ?>
                                    </span>
                                </div>

                                <p class="text-brand-teal font-black text-2xl mb-4">Rp <?= number_format($p['harga'], 0, ',', '.') ?></p>

                                <?php if (!empty($p['deskripsi'])): ?>
                                    <p class="text-slate-700 text-base leading-relaxed line-clamp-3 font-medium mb-4">
                                        <?= htmlspecialchars($p['deskripsi']) ?>
                                    </p>
                                <?php endif; ?>

                                <div class="mt-auto pt-2">
                                    <button type="button" onclick="openProductRatingModal(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nama_produk'])) ?>')" class="inline-flex items-center gap-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow transition-all btn-white-text">
                                        <i data-lucide="star" class="w-4 h-4"></i> Beri Rating Produk (Pembeli)
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Produk Sebelah Kanan (Grid) -->
                        <?php if (count($produkList) > 1): ?>
                            <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-6 content-start">
                                <?php for ($i = 1; $i < count($produkList); $i++):
                                    $p = $produkList[$i];
                                    $avgP = round((float)$p['avg_rating'], 1);
                                    $totP = (int)$p['total_rating'];
                                ?>
                                    <div class="bg-white/60 rounded-[1.5rem] p-3 flex flex-col hover:shadow-xl hover:border-brand-teal/30 transition-all h-full border border-slate-200 shadow-sm">
                                        <div class="rounded-[1rem] overflow-hidden bg-slate-100 aspect-square relative mb-4 img-hover-zoom group cursor-pointer" onclick="openModal(this.querySelector('img').src)">
                                            <?php if ($p['foto_produk'] && file_exists("uploads/produk/" . $p['foto_produk'])): ?>
                                                <img src="uploads/produk/<?= htmlspecialchars($p['foto_produk']) ?>" class="w-full h-full object-cover" alt="Foto Produk">
                                            <?php else: ?>
                                                <img src="https://placehold.co/400x400?text=Produk" class="w-full h-full object-cover" alt="Default">
                                            <?php endif; ?>
                                            <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center backdrop-blur-[2px]">
                                                <i data-lucide="zoom-in" class="w-8 h-8 text-white"></i>
                                            </div>
                                        </div>
                                        <div class="px-2 pb-2 flex-grow flex flex-col">
                                            <h5 class="font-bold text-brand-navy text-base mb-1 leading-tight line-clamp-1"><?= htmlspecialchars($p['nama_produk']) ?></h5>
                                            <p class="text-xs text-slate-500 mb-1 font-bold tracking-wide flex items-center gap-1"><i data-lucide="hash" class="w-3 h-3"></i> <?= htmlspecialchars($p['kode_produk'] ?? '-') ?></p>

                                            <!-- Rating Produk Kecil -->
                                            <div class="flex items-center gap-1 mb-1.5">
                                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                                    <i data-lucide="star" class="w-3.5 h-3.5 <?= ($s <= round($avgP)) ? 'star-active' : 'star-inactive' ?>"></i>
                                                <?php endfor; ?>
                                                <span class="text-[11px] font-bold text-slate-600">(<?= $totP ?>)</span>
                                            </div>

                                            <p class="text-brand-teal font-black text-base mb-3">Rp <?= number_format($p['harga'], 0, ',', '.') ?></p>

                                            <button type="button" onclick="openProductRatingModal(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nama_produk'])) ?>')" class="mt-auto w-full inline-flex items-center justify-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-bold px-3 py-2 rounded-lg shadow transition-all btn-white-text">
                                                <i data-lucide="star" class="w-3.5 h-3.5"></i> Nilai Produk
                                            </button>
                                        </div>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="bg-white/40 rounded-[2rem] p-12 text-center border border-white/50">
                        <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="package-x" class="w-10 h-10 text-slate-400"></i>
                        </div>
                        <h4 class="text-xl font-bold text-brand-navy mb-2">Belum ada produk</h4>
                        <p class="text-slate-600 font-medium">UMKM ini belum menambahkan katalog produk</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Bagian Bawah: Informasi Usaha & Foto -->
            <div id="informasi-usaha" class="grid lg:grid-cols-12">

                <!-- Kiri: Informasi Usaha & Rating Usaha -->
                <div class="lg:col-span-7 p-8 md:p-10 border-b-2 lg:border-b-0 lg:border-r-2 border-brand-teal/20 bg-white/20">
                    <h3 class="text-xl font-black text-brand-navy mb-6 flex items-center gap-2">
                        <i data-lucide="info" class="w-5 h-5 text-brand-teal"></i> Informasi Usaha
                    </h3>

                    <ul class="space-y-4 mb-8">
                        <li class="flex items-start gap-4">
                            <div class="bg-white/60 p-2 rounded-lg text-slate-600 shrink-0 shadow-sm border border-slate-200"><i data-lucide="user" class="w-5 h-5"></i></div>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-0.5">Pemilik Usaha</p>
                                <p class="font-semibold text-brand-navy"><?= htmlspecialchars($umkm['nama_pemilik']) ?></p>
                            </div>
                        </li>
                        <li class="flex items-start gap-4">
                            <div class="bg-white/60 p-2 rounded-lg text-slate-600 shrink-0 shadow-sm border border-slate-200"><i data-lucide="phone" class="w-5 h-5"></i></div>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-0.5">Kontak</p>
                                <p class="font-semibold text-brand-navy"><?= htmlspecialchars($umkm['no_hp'] ?? '-') ?></p>
                            </div>
                        </li>
                        <li class="flex items-start gap-4">
                            <div class="bg-white/60 p-2 rounded-lg text-slate-600 shrink-0 shadow-sm border border-slate-200"><i data-lucide="map-pin" class="w-5 h-5"></i></div>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-0.5">Alamat Lengkap</p>
                                <p class="font-semibold text-brand-navy">
                                    <?= htmlspecialchars($umkm['dusun'] ?? '-') ?> (RW <?= htmlspecialchars($umkm['rw'] ?? '-') ?>)<br>
                                    <span class="text-slate-600 font-medium text-sm"><?= nl2br(htmlspecialchars($umkm['alamat'])) ?></span>
                                </p>
                            </div>
                        </li>
                        <!-- Rating Usaha dari Pengunjung -->
                        <li class="flex items-start gap-4">
                            <div class="bg-amber-50 p-2 rounded-lg text-amber-500 shrink-0 shadow-sm border border-amber-200"><i data-lucide="star" class="w-5 h-5 star-active"></i></div>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-0.5">Rating Usaha</p>
                                <div class="flex items-center gap-1.5">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <i data-lucide="star" class="w-5 h-5 <?= ($s <= round($avgRatingUmkm)) ? 'star-active' : 'star-inactive' ?>"></i>
                                    <?php endfor; ?>
                                    <span class="font-bold text-sm ml-1">
                                        <?= $totalRatingUmkm > 0 ? "$avgRatingUmkm / 5.0 ($totalRatingUmkm ulasan pengunjung)" : "Belum ada penilaian" ?>
                                    </span>
                                </div>
                            </div>
                        </li>
                    </ul>

                    <div class="relative overflow-hidden bg-slate-50 p-6 rounded-2xl border border-slate-200 mb-6">
                        <div class="absolute top-0 right-0 p-4 text-slate-300 opacity-30 pointer-events-none">
                            <i data-lucide="quote" class="w-16 h-16"></i>
                        </div>
                        <h3 class="text-lg font-black text-brand-navy mb-3 relative z-10">Tentang Usaha Kami</h3>
                        <div class="prose prose-slate max-w-none relative z-10">
                            <p class="text-slate-700 leading-relaxed font-medium">
                                <?= nl2br(htmlspecialchars($umkm['deskripsi'])) ?>
                            </p>
                        </div>
                    </div>

                    <!-- Form Beri Rating Usaha untuk Pengunjung -->
                    <div class="bg-slate-50 p-6 rounded-2xl border border-slate-200">
                        <h4 class="text-base font-black text-brand-navy mb-1 flex items-center gap-2">
                            <i data-lucide="star" class="w-5 h-5 star-active"></i> Beri Rating Usaha Ini
                        </h4>
                        <p class="text-xs text-slate-500 mb-4">Bagikan pengalaman Anda mengunjungi atau bertransaksi dengan UMKM ini.</p>

                        <form method="POST" action="" class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Bintang *</label>
                                <div class="flex items-center gap-1" id="umkmStarPicker">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <button type="button" onclick="setUmkmRating(<?= $i ?>)" class="p-1 focus:outline-none transition-transform hover:scale-110">
                                            <i data-lucide="star" data-star="<?= $i ?>" class="w-7 h-7 star-inactive"></i>
                                        </button>
                                    <?php endfor; ?>
                                </div>
                                <input type="hidden" name="rating_umkm" id="ratingUmkmInput" value="0" required>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div>
                                    <input type="text" name="nama_pengunjung" placeholder="Nama Anda *" required class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-xl focus:outline-none focus:border-brand-teal">
                                </div>
                                <div>
                                    <input type="text" name="ulasan_umkm" placeholder="Komentar singkat (opsional)" class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-xl focus:outline-none focus:border-brand-teal">
                                </div>
                            </div>
                            <button type="submit" name="submit_rating_umkm" class="bg-brand-teal hover:bg-teal-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl shadow transition-all btn-white-text">
                                Kirim Rating Usaha
                            </button>
                        </form>

                        <?php if (count($listRatingUmkm) > 0): ?>
                            <div class="mt-5 pt-4 border-t border-slate-200 space-y-2.5">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Ulasan Pengunjung Terbaru</p>
                                <?php foreach ($listRatingUmkm as $ru): ?>
                                    <div class="bg-white p-3 rounded-xl border border-slate-200 text-xs">
                                        <div class="flex items-center justify-between mb-1">
                                            <span class="font-bold"><?= htmlspecialchars($ru['nama_pengunjung']) ?></span>
                                            <div class="flex items-center gap-0.5">
                                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                                    <i data-lucide="star" class="w-3.5 h-3.5 <?= ($s <= (int)$ru['rating']) ? 'star-active' : 'star-inactive' ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <?php if (!empty($ru['ulasan'])): ?>
                                            <p class="text-slate-600 mb-0"><?= htmlspecialchars($ru['ulasan']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Kanan: Foto Utama -->
                <div class="lg:col-span-5 p-8 md:p-10 flex items-center justify-center bg-white/10">
                    <div class="rounded-[1.5rem] overflow-hidden bg-slate-100 aspect-[4/5] relative group img-hover-zoom cursor-pointer w-full shadow-lg border-4 border-white/60" onclick="openModal(this.querySelector('img').src)">
                        <?php if ($umkm['foto'] && file_exists("uploads/umkm/" . $umkm['foto'])): ?>
                            <img src="uploads/umkm/<?= htmlspecialchars($umkm['foto']) ?>" class="w-full h-full object-cover" alt="Foto UMKM">
                        <?php else: ?>
                            <img src="https://placehold.co/800x1000?text=Foto+UMKM" class="w-full h-full object-cover" alt="Default Foto">
                        <?php endif; ?>

                        <div class="absolute inset-0 bg-brand-navy/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center backdrop-blur-sm">
                            <i data-lucide="zoom-in" class="w-12 h-12 text-white"></i>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>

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
                        <li class="flex items-center gap-2 text-slate-500 font-medium">
                            <div class="w-2 h-2 rounded-full bg-brand-orange"></div> Dusun I
                        </li>
                        <li class="flex items-center gap-2 text-slate-500 font-medium">
                            <div class="w-2 h-2 rounded-full bg-brand-teal"></div> Dusun II
                        </li>
                        <li class="flex items-center gap-2 text-slate-500 font-medium">
                            <div class="w-2 h-2 rounded-full bg-blue-500"></div> Dusun III
                        </li>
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
                    © <?= date('Y') ?> Sistem Informasi UMKM Desa Hegarmanah. All rights reserved</p>
                <div class="text-slate-400 text-sm font-medium flex gap-4">
                    <a href="#" class="hover:text-brand-navy transition-colors">Privacy Policy</a>
                    <a href="#" class="hover:text-brand-navy transition-colors">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Modal Rating Produk (Khusus Pembeli) -->
    <div id="productRatingModal" class="fixed inset-0 z-[110] hidden bg-slate-900/75 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 md:p-8 shadow-2xl border border-slate-200 relative">
            <button type="button" onclick="closeProductRatingModal()" class="absolute top-5 right-5 text-slate-400 hover:text-slate-700 p-1">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
            <h4 class="text-xl font-black text-brand-navy mb-1">Beri Rating Produk</h4>
            <p class="text-sm font-bold text-brand-teal mb-4" id="modalProductName"></p>

            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="produk_id" id="modalProductId" value="">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Rating Bintang Produk *</label>
                    <div class="flex items-center gap-1" id="productStarPicker">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <button type="button" onclick="setProductRating(<?= $i ?>)" class="p-1 focus:outline-none transition-transform hover:scale-110">
                                <i data-lucide="star" data-pstar="<?= $i ?>" class="w-8 h-8 star-inactive"></i>
                            </button>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="rating_produk" id="ratingProductInput" value="0" required>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pembeli *</label>
                    <input type="text" name="nama_pembeli" required placeholder="Masukkan nama Anda" class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:border-brand-teal">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Ulasan Produk (Opsional)</label>
                    <textarea name="ulasan_produk" rows="2" placeholder="Bagaimana kualitas produk yang Anda beli?" class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:border-brand-teal resize-none"></textarea>
                </div>

                <label class="flex items-start gap-2.5 bg-amber-50 border border-amber-200 p-3 rounded-xl cursor-pointer">
                    <input type="checkbox" name="konfirmasi_beli" value="1" required class="mt-0.5 rounded text-brand-teal focus:ring-brand-teal">
                    <span class="text-xs font-semibold">Saya menyatakan bahwa saya benar-benar sudah membeli produk ini.</span>
                </label>

                <button type="submit" name="submit_rating_produk" class="w-full bg-brand-teal hover:bg-teal-600 text-white font-bold py-3 rounded-xl shadow-lg transition-all btn-white-text">
                    Simpan Rating Produk
                </button>
            </form>
        </div>
    </div>

    <!-- Custom Tailwind Image Modal -->
    <div id="imageModal" class="fixed inset-0 z-[100] hidden bg-slate-900/90 backdrop-blur-md flex items-center justify-center opacity-0 transition-opacity duration-300">
        <button onclick="closeModal()" class="absolute top-6 right-6 text-white/50 hover:text-white bg-white/10 hover:bg-white/20 p-2 rounded-full backdrop-blur-sm transition-all focus:outline-none">
            <i data-lucide="x" class="w-8 h-8"></i>
        </button>
        <div class="relative max-w-5xl w-full max-h-screen p-4 flex items-center justify-center transform scale-95 transition-transform duration-300" id="modalContent">
            <img id="modalImage" src="" alt="Zoomed" class="max-w-full max-h-[85vh] object-contain rounded-2xl shadow-2xl ring-1 ring-white/20">
        </div>
    </div>

    <!-- Initialization Scripts -->
    <script>
        lucide.createIcons();

        // Mobile Menu Toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenuPanel = document.getElementById('mobileMenuPanel');
        mobileMenuBtn.addEventListener('click', () => {
            mobileMenuPanel.classList.toggle('hidden');
            mobileMenuPanel.classList.toggle('flex');
        });

        // Rating Usaha Star Picker
        function setUmkmRating(val) {
            document.getElementById('ratingUmkmInput').value = val;
            const stars = document.querySelectorAll('#umkmStarPicker [data-star]');
            stars.forEach(star => {
                const sVal = parseInt(star.getAttribute('data-star'));
                if (sVal <= val) {
                    star.classList.remove('star-inactive');
                    star.classList.add('star-active');
                } else {
                    star.classList.remove('star-active');
                    star.classList.add('star-inactive');
                }
            });
        }

        // Modal Rating Produk
        const productRatingModal = document.getElementById('productRatingModal');

        function openProductRatingModal(produkId, produkName) {
            document.getElementById('modalProductId').value = produkId;
            document.getElementById('modalProductName').textContent = produkName;
            setProductRating(5);
            productRatingModal.classList.remove('hidden');
            document.body.classList.add('modal-open');
        }

        function closeProductRatingModal() {
            productRatingModal.classList.add('hidden');
            document.body.classList.remove('modal-open');
        }

        function setProductRating(val) {
            document.getElementById('ratingProductInput').value = val;
            const stars = document.querySelectorAll('#productStarPicker [data-pstar]');
            stars.forEach(star => {
                const sVal = parseInt(star.getAttribute('data-pstar'));
                if (sVal <= val) {
                    star.classList.remove('star-inactive');
                    star.classList.add('star-active');
                } else {
                    star.classList.remove('star-active');
                    star.classList.add('star-inactive');
                }
            });
        }

        // Modal Image Logic
        const modal = document.getElementById('imageModal');
        const modalContent = document.getElementById('modalContent');
        const modalImg = document.getElementById('modalImage');

        function openModal(src) {
            modalImg.src = src;
            modal.classList.remove('hidden');
            document.body.classList.add('modal-open');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                modalContent.classList.remove('scale-95');
                modalContent.classList.add('scale-100');
            }, 10);
        }

        function closeModal() {
            modal.classList.add('opacity-0');
            modalContent.classList.remove('scale-100');
            modalContent.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                document.body.classList.remove('modal-open');
                modalImg.src = '';
            }, 300);
        }

        modal.addEventListener('click', (e) => {
            if (e.target === modal || e.target === modalContent) {
                closeModal();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (!modal.classList.contains('hidden')) closeModal();
                if (!productRatingModal.classList.contains('hidden')) closeProductRatingModal();
            }
        });
    </script>
</body>

</html>