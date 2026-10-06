<?php
require_once '../includes/auth.php';
checkAdminLogin();
require_once '../koneksi.php';
require_once '../libs/fpdf/fpdf.php';

$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$katFilter = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$bulanFilter = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$tahunFilter = isset($_GET['tahun']) ? $_GET['tahun'] : '';

// Build Query Conditions
$conditions = [];
$params = [];

if ($statusFilter) {
    $conditions[] = "umkm.status = :status";
    $params[':status'] = $statusFilter;
}
if ($katFilter) {
    $conditions[] = "umkm.kategori_id = :kategori";
    $params[':kategori'] = $katFilter;
}
if ($bulanFilter) {
    $conditions[] = "MONTH(umkm.tanggal_berdiri) = :bulan";
    $params[':bulan'] = $bulanFilter;
}
if ($tahunFilter) {
    $conditions[] = "YEAR(umkm.tanggal_berdiri) = :tahun";
    $params[':tahun'] = $tahunFilter;
}

$whereClause = "";
if (count($conditions) > 0) {
    $whereClause = " WHERE " . implode(" AND ", $conditions);
}

$query = "
    SELECT umkm.*, kategori.nama_kategori, users.terakhir_login 
    FROM umkm 
    JOIN kategori ON umkm.kategori_id = kategori.id 
    JOIN users ON umkm.user_id = users.id
    $whereClause
    ORDER BY umkm.nama_usaha ASC 
";

$stmt = $pdo->prepare($query);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->execute();
$umkms = $stmt->fetchAll();

class PDF extends FPDF {
    function Header() {
        // Logo (x, y, width, height)
        if (file_exists('../assets/img/logo.png')) {
            // Lebar logo sekitar 20mm
            $this->Image('../assets/img/logo.png', 15, 10, 20);
        }
        
        // Geser ke kanan untuk teks agar tidak menabrak logo
        $this->SetX(40);
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 6, 'PEMERINTAH KABUPATEN SUMEDANG', 0, 1, 'C');
        
        $this->SetX(40);
        $this->Cell(0, 6, 'KECAMATAN JATINANGOR', 0, 1, 'C');
        
        $this->SetX(40);
        $this->SetFont('Arial', 'B', 18);
        $this->Cell(0, 8, 'DESA HEGARMANAH', 0, 1, 'C');
        
        $this->SetX(40);
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, 'Jln. Ir. Soekarno Nomor 230 Hegarmanah Kec. Jatinangor Kab. Sumedang', 0, 1, 'C');
        
        // Garis pemisah tebal
        $this->SetLineWidth(1);
        $this->Line(10, 38, 200, 38);
        $this->SetLineWidth(0.3);
        $this->Line(10, 39, 200, 39); // Garis tipis di bawahnya (opsional untuk gaya kop surat)
        
        $this->Ln(10);
        
        // Judul Laporan
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 8, 'LAPORAN DATA UMKM', 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 6, 'Tanggal Cetak: ' . date('d M Y'), 0, 1, 'C');
        $this->Ln(5);
        
        // Header Tabel
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(200, 200, 200);
        $this->Cell(10, 10, 'No', 1, 0, 'C', true);
        $this->Cell(45, 10, 'Nama Usaha', 1, 0, 'C', true);
        $this->Cell(30, 10, 'Pemilik', 1, 0, 'C', true);
        $this->Cell(20, 10, 'Kategori', 1, 0, 'C', true);
        $this->Cell(35, 10, 'Status', 1, 0, 'C', true);
        $this->Cell(25, 10, 'Keaktifan', 1, 0, 'C', true);
        $this->Cell(25, 10, 'Tgl Berdiri', 1, 1, 'C', true);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Halaman ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

$pdf = new PDF('P', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 10);

if (count($umkms) > 0) {
    $no = 1;
    foreach ($umkms as $u) {
        $inactive = (!empty($u['terakhir_login']) && strtotime($u['terakhir_login']) < strtotime('-1 year'));
        $keaktifan = $inactive ? 'Tidak Aktif' : 'Aktif';
        
        $pdf->Cell(10, 10, $no++, 1, 0, 'C');
        $pdf->Cell(45, 10, substr($u['nama_usaha'], 0, 22), 1, 0, 'L');
        $pdf->Cell(30, 10, substr($u['nama_pemilik'], 0, 14), 1, 0, 'L');
        $pdf->Cell(20, 10, substr($u['nama_kategori'], 0, 9), 1, 0, 'C');
        
        $statusText = $u['status'];
        if ($statusText === 'MENUNGGU VERIFIKASI') $statusText = 'MENGUNGGU'; // Shorten to fit
        $pdf->Cell(35, 10, substr($statusText, 0, 13), 1, 0, 'C');
        
        $pdf->Cell(25, 10, $keaktifan, 1, 0, 'C');
        $pdf->Cell(25, 10, date('d/m/y', strtotime($u['tanggal_berdiri'])), 1, 1, 'C');
    }
} else {
    $pdf->Cell(190, 10, 'Tidak ada data UMKM untuk laporan ini.', 1, 1, 'C');
}

// Force download
$pdf->Output('D', 'Laporan_UMKM.pdf');
?>
