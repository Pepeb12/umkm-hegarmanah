CREATE DATABASE IF NOT EXISTS `umkm_hegarmanah`;
USE `umkm_hegarmanah`;

-- Tabel users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) DEFAULT 'admin',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Password untuk admin adalah: admin123
INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'sandi123', '$2y$10$sC6XAderK.LI7nkidkj7BOr.rvPiPrfO2yWTodhbamLhiQQiXfWlG', 'admin');

-- Tabel kategori
CREATE TABLE IF NOT EXISTS `kategori` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `kategori` (`id`, `nama_kategori`) VALUES
(1, 'Makanan'),
(2, 'Minuman'),
(3, 'Kerajinan'),
(4, 'Fashion'),
(5, 'Jasa'),
(6, 'Pertanian'),
(7, 'Perdagangan');

-- Tabel umkm
CREATE TABLE IF NOT EXISTS `umkm` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kategori_id` int(11) NOT NULL,
  `nama_usaha` varchar(150) NOT NULL,
  `nama_pemilik` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `alamat` text NOT NULL,
  `dusun` varchar(100) NOT NULL,
  `rt` varchar(5) DEFAULT NULL,
  `rw` varchar(5) DEFAULT NULL,
  `tanggal_berdiri` date DEFAULT NULL,
  `deskripsi` text NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kategori_id` (`kategori_id`),
  CONSTRAINT `umkm_ibfk_1` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `umkm` (`id`, `kategori_id`, `nama_usaha`, `nama_pemilik`, `no_hp`, `alamat`, `dusun`, `rt`, `rw`, `tanggal_berdiri`, `deskripsi`, `foto`) VALUES
(1, 1, 'Keripik Pisang Berkah', 'Ibu Siti', '081234567890', 'Jalan Raya Hegarmanah No. 10', 'Dusun I', '01', '03', '2018-01-01', 'Menjual aneka keripik pisang dengan berbagai rasa seperti manis, asin, dan cokelat.', NULL),
(2, 3, 'Anyaman Bambu Kreatif', 'Bapak Budi', '085678901234', 'Jalan Desa Gang Manggis', 'Dusun II', '02', '07', '2015-01-01', 'Produksi kerajinan anyaman bambu untuk peralatan rumah tangga dan hiasan.', NULL),
(3, 2, 'Kopi Seduh Hegar', 'Kang Asep', '082345678901', 'Dekat Balai Desa', 'Dusun I', '01', '03', '2020-01-01', 'Kedai kopi sederhana menyajikan kopi lokal asli dan berbagai minuman segar lainnya.', NULL),
(4, 5, 'Bengkel Motor Jaya', 'Pak Ujang', '081345678902', 'Jalan Poros Desa Hegarmanah', 'Dusun III', '01', '06', '2012-01-01', 'Melayani perbaikan sepeda motor, ganti oli, dan tambal ban.', NULL);
