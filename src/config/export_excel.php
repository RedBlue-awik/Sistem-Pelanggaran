<?php
// Export pelanggaran -> XLSX using PhpSpreadsheet
// Prasyarat: composer require phpoffice/phpspreadsheet
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

// Muat autoload composer dan fungsi aplikasi
$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    http_response_code(500);
    echo "Composer autoload not found. Jalankan 'composer install' di folder project (pastikan vendor ada di src/vendor).";
    exit;
}
require $autoload;

// Muat helper fungsi
require __DIR__ . '/../functions.php';

session_start();

// Hanya admin/guru boleh export
$role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? null;
if ($role === null || $role === 'siswa') {
	http_response_code(403);
	echo "Forbidden";
	exit;
}

// koneksi DB
$conn = connectDB();

// Ambil filter kelas jika ada
$kelasFilter = isset($_GET['kelas']) && is_numeric($_GET['kelas']) ? intval($_GET['kelas']) : null;

// Query data pelanggaran
$sql = "
SELECT p.id, s.nama_lengkap AS nama_siswa, s.nis AS nis, k.nama_kelas, j.nama_pelanggaran, j.point, p.tgl, p.keterangan, u.nama_lengkap AS pelapor
FROM pelanggaran p
JOIN siswa s ON p.siswa_id = s.id
JOIN kelas k ON s.kelas_id = k.id
JOIN jenis_pelanggaran j ON p.jenis_id = j.id
LEFT JOIN users u ON p.user_id = u.id
WHERE 1=1
";
if ($kelasFilter) {
	$sql .= " AND s.kelas_id = " . $kelasFilter;
}
$sql .= " ORDER BY p.tgl DESC";

$res = $conn->query($sql);

// Prepare spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Data Pelanggaran');

// Dokumen properties
$creator = $_SESSION['nama_lengkap'] ?? 'SISPLANG';
$spreadsheet->getProperties()
    ->setCreator($creator)
    ->setTitle('Laporan Pelanggaran')
    ->setSubject('Data Pelanggaran Siswa');

// Page setup
$sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
$sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);

// Judul
$sheet->mergeCells('A1:I1');
$sheet->setCellValue('A1', 'LAPORAN DATA PELANGGARAN SISWA');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// GANTI: jangan chaining setFillType()->getStartColor() — gunakan variabel intermediate
$fill = $sheet->getStyle('A1')->getFill();
$fill->setFillType(Fill::FILL_SOLID);
$fill->getStartColor()->setARGB('FF2E7D32');

$sheet->getRowDimension(1)->setRowHeight(26);

// Subtitle (filter & timestamp)
$subRow = 2;
$infoParts = [];
if ($kelasFilter) {
    $kelasInfo = $conn->query("SELECT nama_kelas FROM kelas WHERE id = $kelasFilter")->fetch_assoc();
    $infoParts[] = 'Filter: ' . ($kelasInfo['nama_kelas'] ?? 'Kelas Tidak Diketahui');
}
$infoParts[] = 'Dibuat pada: ' . date('d-m-Y H:i:s');
$sheet->mergeCells("A{$subRow}:I{$subRow}");
$sheet->setCellValue("A{$subRow}", implode(' | ', $infoParts));
$sheet->getStyle("A{$subRow}")->getFont()->setItalic(true)->getColor()->setARGB('FF1B5E20');
$sheet->getStyle("A{$subRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getRowDimension($subRow)->setRowHeight(18);

// Header tabel di row 4 (beri 1 baris spasi)
$startRow = 4;
$headers = ['No', 'Nama Siswa', 'NIS', 'Kelas', 'Jenis Pelanggaran', 'Point', 'Tanggal', 'Keterangan', 'Pelapor'];
$colLetters = range('A','I');
foreach ($headers as $i => $h) {
    $col = $colLetters[$i];
    $sheet->setCellValue($col . $startRow, $h);
}

// Styling header: hijau, putih
$sheet->getStyle("A{$startRow}:I{$startRow}")->getFont()->setBold(true)->getColor()->setARGB('FFFFFF');
$headerFill = $sheet->getStyle("A{$startRow}:I{$startRow}")->getFill();
$headerFill->setFillType(Fill::FILL_SOLID);
$headerFill->getStartColor()->setARGB('2C3E50');
$sheet->getStyle("A{$startRow}:I{$startRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
$sheet->getRowDimension($startRow)->setRowHeight(20);

// Column widths (tune)
$sheet->getColumnDimension('A')->setWidth(6);
$sheet->getColumnDimension('B')->setWidth(28);
$sheet->getColumnDimension('C')->setWidth(12);
$sheet->getColumnDimension('D')->setWidth(12);
$sheet->getColumnDimension('E')->setWidth(34);
$sheet->getColumnDimension('F')->setWidth(10);
$sheet->getColumnDimension('G')->setWidth(18);
$sheet->getColumnDimension('H')->setWidth(48);
$sheet->getColumnDimension('I')->setWidth(20);

// Isi data: gunakan No berurutan (1..n)
$rowNum = $startRow + 1;
$no = 1;
if ($res && $res->num_rows > 0) {
    while ($r = $res->fetch_assoc()) {
        // No urut
        $sheet->setCellValue('A'.$rowNum, $no);
        $sheet->setCellValue('B'.$rowNum, $r['nama_siswa']);
        $sheet->setCellValue('C'.$rowNum, $r['nis']);
        $sheet->setCellValue('D'.$rowNum, $r['nama_kelas']);
        $sheet->setCellValue('E'.$rowNum, $r['nama_pelanggaran']);
        $sheet->setCellValue('F'.$rowNum, $r['point']);
        // Tanggal: simpan sebagai tanggal Excel
        $phpTs = strtotime($r['tgl']);
        if ($phpTs && $phpTs > 0) {
            $excelDate = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($phpTs);
            $sheet->setCellValue('G'.$rowNum, $excelDate);
            $sheet->getStyle('G'.$rowNum)->getNumberFormat()->setFormatCode('dd-mm-yyyy hh:mm');
        } else {
            $sheet->setCellValue('G'.$rowNum, '-');
        }
        // Keterangan fallback
        $keterangan = trim((string)$r['keterangan']);
        if ($keterangan === '') $keterangan = 'Tidak Ada Keterangan';
        $sheet->setCellValue('H'.$rowNum, $keterangan);
        $sheet->setCellValue('I'.$rowNum, $r['pelapor'] ?: '-');

        // Row style: subtle alternating fill and borders
        $sheet->getStyle('A'.$rowNum.':I'.$rowNum)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('BDC3C7');
        $fillColor = ($rowNum % 2 == 0) ? 'ECF0F1' : 'FFFFFF';
        $rowFill = $sheet->getStyle('A'.$rowNum.':I'.$rowNum)->getFill();
        $rowFill->setFillType(Fill::FILL_SOLID);
        $rowFill->getStartColor()->setARGB($fillColor);

        $rowNum++;
        $no++;
    }

    // Baris total point (letakkan di bawah)
    $sheet->setCellValue('E'.$rowNum, 'TOTAL POINT:');
    $sheet->setCellValue('F'.$rowNum, '=SUM(F'.($startRow+1).':F'.($rowNum-1).')');
    $sheet->getStyle('E'.$rowNum.':F'.$rowNum)->getFont()->setBold(true);
    // GANTI: jangan chaining setFillType()->setStartColor(...) yang salah
    $totalFill = $sheet->getStyle('E'.$rowNum.':F'.$rowNum)->getFill();
    $totalFill->setFillType(Fill::FILL_SOLID);
    $totalFill->getStartColor()->setARGB('FFF39C12'); // gunakan ARGB (FF + hex)
} else {
    // Tidak ada data
    $sheet->mergeCells('A'.($startRow+1).':I'.($startRow+1));
    $sheet->setCellValue('A'.($startRow+1), 'Tidak ada data pelanggaran');
    $sheet->getStyle('A'.($startRow+1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $rowNum = $startRow + 2;
}

// Wrap text untuk Keterangan
$sheet->getStyle("H".($startRow+1).":H".($rowNum))->getAlignment()->setWrapText(true);

// Alignments
$sheet->getStyle("A".($startRow+1).":A".($rowNum))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("F".($startRow+1).":F".($rowNum))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("G".($startRow+1).":G".($rowNum))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("B".($startRow+1).":E".($rowNum))->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

// Freeze header row and enable autofilter
$sheet->freezePane('A'.($startRow+1));
$sheet->setAutoFilter("A{$startRow}:I".($rowNum-1));

// Finalize & output
$filename = 'Laporan_Pelanggaran_' . date('Y_His') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Cache-Control: max-age=0');
header('Expires: 0');
header('Pragma: no-cache');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;