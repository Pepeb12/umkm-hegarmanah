# Sistem Informasi UMKM Desa Hegarmanah

Dokumen ini berisi rangkuman fitur dan fungsionalitas yang telah berhasil dikembangkan pada Sistem Informasi UMKM Desa Hegarmanah. Rangkuman ini ditujukan sebagai panduan untuk melanjutkan pengembangan (development) di masa mendatang.

---

## 1. Halaman Publik (Frontend / Pengunjung)
*   **Beranda (`index.php`)**: Tampilan elegan dengan nuansa hijau modern, Hero section, deskripsi visi misi desa, dan *Preview* (pratinjau) yang menampilkan 6 UMKM terbaru.
*   **Kumpulan UMKM (`daftar_umkm.php`)**: Halaman khusus yang menampilkan seluruh UMKM yang terdaftar di Desa Hegarmanah. Dilengkapi fitur **Pencarian (Search)**, **Filter berdasarkan Kategori**, dan sistem halaman (Pagination).
*   **Detail UMKM (`detail.php`)**: Halaman profil spesifik ketika sebuah UMKM diklik. Menampilkan data lengkap (nama pemilik, tanggal berdiri, kontak WhatsApp, deskripsi, dan dusun/RT/RW). 
*   **Katalog Produk**: Pada halaman detail, otomatis memunculkan seluruh daftar produk yang dijual oleh UMKM tersebut (lengkap dengan foto, nama, dan harga).

## 2. Sistem Autentikasi (Login & Register)
*   **Pendaftaran (`register.php`)**: 
    *   Penggunaan Email diwajibkan menggunakan **Gmail**.
    *   Validasi Password ketat (minimal 8 karakter, huruf besar, huruf kecil, dan angka).
    *   Validasi **NIK mutlak 16 digit angka**.
    *   Kolom input *Tanggal Berdiri*, *Deskripsi*, dan *Foto Profil* diwajibkan saat awal pendaftaran.
    *   Menggunakan *Inline Validation* (pesan error muncul tepat di bawah form).
    *   Fitur "Lihat Password" (ikon mata).
*   **Login (`login.php`)**: 
    *   Sistem tab (UMKM dan ADMIN) yang bersih dari sisa *autofill* saat berpindah tab.
    *   Proteksi Login: **Akun UMKM yang baru mendaftar tidak bisa login** dan akan ditahan sistem hingga Admin memberikan status "Terverifikasi".

## 3. Panel Dasbor Pelaku UMKM (`/pelaku/`)
*   **Profil Usaha**: Modul untuk mengubah atau memperbarui identitas dan informasi UMKM.
*   **Manajemen Produk (CRUD) (`produk.php`)**:
    *   Fitur untuk UMKM menambah/mengunggah katalog produk (Nama, Harga Rupiah, Deskripsi, dan Foto maksimal 2MB).
    *   Aksi *Edit* dan *Hapus* (Delete) produk dan fotonya dari server (`uploads/produk/`).

## 4. Panel Dasbor Admin (`/admin/`)
*   **Akun Super Admin**: Login menggunakan `admin@gmail.com` (password: `admin123`).
*   **Verifikasi UMKM**: Dasbor untuk Admin memeriksa pendaftar baru, serta memberikan keputusan untuk Verifikasi, Tolak, atau Nonaktifkan.
*   **Manajemen Data**: Admin memiliki kontrol penuh untuk mengubah data, menambahkan kategori usaha, serta menghapus data UMKM secara permanen jika diperlukan.

## 5. Struktur Database Induk
Sistem ini telah menggunakan relasi *Foreign Key* dengan sistem penghapusan berantai (*Cascade Delete*) pada tabel-tabel utama:
1.  `users`: Menyimpan informasi login dan *role* (admin/pelaku).
2.  `kategori`: Referensi jenis-jenis usaha.
3.  `umkm`: Menyimpan biodata UMKM, NIK, alamat, status verifikasi, dengan FK ke tabel `users` dan `kategori`.
4.  `produk`: Menyimpan daftar barang/jasa, dengan FK ke tabel `umkm`.

## 6. Peningkatan Desain UI/UX & Tipografi (Versi Terbaru)
Sistem kini menerapkan gaya desain **modern dan elegan** yang jauh dari kesan kaku:
*   **Tipografi Global**: Hierarki font, ketebalan (font-weight), kontras warna teks (menggunakan `#263238` untuk legibilitas maksimal), serta *line-height* telah distandardisasi di `style.css` untuk kenyamanan membaca.
*   **Global Animated Background**: Penerapan motif batik/geometris SVG transparan (15%) yang berputar lambat (durasi 60 detik) sebagai background statis (fixed) yang tidak memberatkan kinerja web.
*   **Glassmorphism**: Komponen seperti Header, Seksi Informasi, dan Kartu UMKM di halaman publik kini menggunakan gaya kaca tembus pandang (`backdrop-filter: blur`) agar berpadu dinamis dengan animasi latar belakang.
*   **Redesign Kartu UMKM (`daftar_umkm.php`)**: Kartu tampil lebih premium dengan informasi foto yang proporsional, Lencana (Badge) kategori absolut, sistem rating visual (5-Bintang statis), ringkasan deskripsi usaha yang terpotong otomatis, dan efek bayangan interaktif saat kursor diarahkan (Hover).
*   **Navigasi & Tata Letak Beranda**: Desain asimetris untuk fitur "UMKM Unggulan", kategori bentuk tab (*pills*), alur kerja vertikal "Cara Bergabung", dan form pencarian membulat (*rounded-pill*).

---
*Dokumen ini dibuat secara otomatis pada checkpoint terakhir pengembangan untuk mempermudah serah terima atau kelanjutan coding proyek ke tahap berikutnya.*
