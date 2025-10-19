<?php
session_start();
require '../src/functions.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Cek akses untuk siswa
$isSiswa = ($_SESSION['role'] === 'siswa');
$isGuru = ($_SESSION['role'] === 'guru');
$isAdmin = ($_SESSION['role'] === 'admin');

// Handle request untuk mendapatkan data laporan
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'get_laporan_data':
            getLaporanData();
            break;
        case 'get_siswa_bermasalah':
            getSiswaBermasalahData();
            break;
        case 'get_statistik_data':
            getStatistikData();
            break;
        case 'get_chart_data':
            getChartData();
            break;
    }
}

// Fungsi untuk mendapatkan data laporan berdasarkan filter
function getLaporanData()
{
    global $isSiswa;
    
    $conn = connectDB();

    // Ambil parameter filter
    $periode = $_GET['periode'] ?? 'bulan-ini';
    $kelas = $_GET['kelas'] ?? '';
    $jurusan = $_GET['jurusan'] ?? '';
    $dari_tanggal = $_GET['dari_tanggal'] ?? '';
    $sampai_tanggal = $_GET['sampai_tanggal'] ?? '';

    // Query dasar
    $query = "
        SELECT p.*, s.nis, s.nama_lengkap, k.tingkat, k.jurusan, k.nama_kelas, 
               j.nama_pelanggaran, j.point, u.nama_lengkap as nama_pelapor
        FROM pelanggaran p
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        JOIN jenis_pelanggaran j ON p.jenis_id = j.id
        JOIN users u ON p.user_id = u.id
        WHERE s.status = 'aktif'
    ";

    // Jika siswa, hanya tampilkan data dirinya sendiri
    if ($isSiswa) {
        $query .= " AND p.siswa_id = ?";
    }

    $params = [];
    $param_types = "";

    // Jika siswa, tambahkan parameter user_id
    if ($isSiswa) {
        $params[] = $_SESSION['siswa_id'];
        $param_types .= "i";
    }

    // Filter periode
    if ($periode !== 'custom') {
        switch ($periode) {
            case 'hari-ini':
                $query .= " AND DATE(p.tgl) = CURDATE()";
                break;
            case 'minggu-ini':
                $query .= " AND YEARWEEK(p.tgl, 1) = YEARWEEK(CURDATE(), 1)";
                break;
            case 'bulan-ini':
                $query .= " AND MONTH(p.tgl) = MONTH(CURDATE()) AND YEAR(p.tgl) = YEAR(CURDATE())";
                break;
            case 'semester-ini':
                $current_month = date('n');
                $semester = ($current_month >= 1 && $current_month <= 6) ? 1 : 2;
                $query .= " AND ((MONTH(p.tgl) BETWEEN 1 AND 6 AND ? = 1) OR (MONTH(p.tgl) BETWEEN 7 AND 12 AND ? = 2))";
                $params[] = $semester;
                $params[] = $semester;
                $param_types .= "ii";
                break;
            case 'tahun-ini':
                $query .= " AND YEAR(p.tgl) = YEAR(CURDATE())";
                break;
        }
    } else {
        // Filter custom date range
        if (!empty($dari_tanggal) && !empty($sampai_tanggal)) {
            $query .= " AND DATE(p.tgl) BETWEEN ? AND ?";
            $params[] = $dari_tanggal;
            $params[] = $sampai_tanggal;
            $param_types .= "ss";
        }
    }

    // Filter kelas (hanya untuk admin/guru)
    if (!empty($kelas) && !$isSiswa) {
        $query .= " AND k.tingkat = ?";
        $params[] = $kelas;
        $param_types .= "s";
    }

    // Filter jurusan (hanya untuk admin/guru)
    if (!empty($jurusan) && !$isSiswa) {
        $query .= " AND k.jurusan = ?";
        $params[] = $jurusan;
        $param_types .= "s";
    }

    $query .= " ORDER BY p.tgl DESC";

    $stmt = $conn->prepare($query);

    // Bind parameters jika ada
    if (!empty($params)) {
        $stmt->bind_param($param_types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $row['tgl_formatted'] = date('d M Y H:i', strtotime($row['tgl']));
        $row['point_class'] = getPointClass($row['point']);
        $data[] = $row;
    }

    $stmt->close();
    $conn->close();

    header('Content-Type: application/json');
    echo json_encode(['data' => $data]);
    exit();
}

// Fungsi untuk mendapatkan data siswa bermasalah
function getSiswaBermasalahData()
{
    global $isSiswa;
    
    $conn = connectDB();

    // Ambil parameter filter
    $periode = $_GET['periode'] ?? 'bulan-ini';
    $kelas = $_GET['kelas'] ?? '';
    $jurusan = $_GET['jurusan'] ?? '';
    $dari_tanggal = $_GET['dari_tanggal'] ?? '';
    $sampai_tanggal = $_GET['sampai_tanggal'] ?? '';

    $query = "
        SELECT s.id, s.nis, s.nama_lengkap, k.tingkat, k.jurusan, k.nama_kelas,
               COALESCE(SUM(j.point), 0) as total_point,
               COUNT(p.id) as jumlah_pelanggaran,
               CASE 
                   WHEN COALESCE(SUM(j.point), 0) >= 75 THEN 'Tinggi'
                   WHEN COALESCE(SUM(j.point), 0) >= 50 THEN 'Sedang'
                   ELSE 'Rendah'
               END as level_risiko
        FROM siswa s
        JOIN kelas k ON s.kelas_id = k.id
        LEFT JOIN pelanggaran p ON s.id = p.siswa_id
        LEFT JOIN jenis_pelanggaran j ON p.jenis_id = j.id
        WHERE s.status = 'aktif'
    ";

    // Jika siswa, hanya tampilkan data dirinya sendiri
    if ($isSiswa) {
        $query .= " AND s.id = ?";
    }

    $params = [];
    $param_types = "";

    // Jika siswa, tambahkan parameter user_id
    if ($isSiswa) {
        $params[] = $_SESSION['siswa_id'];
        $param_types .= "i";
    }

    // Filter periode untuk pelanggaran
    if ($periode !== 'custom') {
        switch ($periode) {
            case 'hari-ini':
                $query .= " AND DATE(p.tgl) = CURDATE()";
                break;
            case 'minggu-ini':
                $query .= " AND YEARWEEK(p.tgl, 1) = YEARWEEK(CURDATE(), 1)";
                break;
            case 'bulan-ini':
                $query .= " AND MONTH(p.tgl) = MONTH(CURDATE()) AND YEAR(p.tgl) = YEAR(CURDATE())";
                break;
            case 'semester-ini':
                $current_month = date('n');
                $semester = ($current_month >= 1 && $current_month <= 6) ? 1 : 2;
                $query .= " AND ((MONTH(p.tgl) BETWEEN 1 AND 6 AND ? = 1) OR (MONTH(p.tgl) BETWEEN 7 AND 12 AND ? = 2))";
                $params[] = $semester;
                $params[] = $semester;
                $param_types .= "ii";
                break;
            case 'tahun-ini':
                $query .= " AND YEAR(p.tgl) = YEAR(CURDATE())";
                break;
        }
    } else {
        // Filter custom date range
        if (!empty($dari_tanggal) && !empty($sampai_tanggal)) {
            $query .= " AND DATE(p.tgl) BETWEEN ? AND ?";
            $params[] = $dari_tanggal;
            $params[] = $sampai_tanggal;
            $param_types .= "ss";
        }
    }

    // Filter kelas (hanya untuk admin/guru)
    if (!empty($kelas) && !$isSiswa) {
        $query .= " AND k.tingkat = ?";
        $params[] = $kelas;
        $param_types .= "s";
    }

    // Filter jurusan (hanya untuk admin/guru)
    if (!empty($jurusan) && !$isSiswa) {
        $query .= " AND k.jurusan = ?";
        $params[] = $jurusan;
        $param_types .= "s";
    }

    $query .= " GROUP BY s.id, s.nis, s.nama_lengkap, k.tingkat, k.jurusan, k.nama_kelas
                HAVING total_point > 0
                ORDER BY total_point DESC, jumlah_pelanggaran DESC";

    $stmt = $conn->prepare($query);

    // Bind parameters jika ada
    if (!empty($params)) {
        $stmt->bind_param($param_types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $row['risk_class'] = getRiskClass($row['level_risiko']);
        $data[] = $row;
    }

    $stmt->close();
    $conn->close();

    header('Content-Type: application/json');
    echo json_encode(['data' => $data]);
    exit();
}

// Fungsi untuk mendapatkan data statistik
function getStatistikData()
{
    global $isSiswa;
    
    $conn = connectDB();

    $periode = $_GET['periode'] ?? 'bulan-ini';
    $kelas = $_GET['kelas'] ?? '';
    $jurusan = $_GET['jurusan'] ?? '';
    $dari_tanggal = $_GET['dari_tanggal'] ?? '';
    $sampai_tanggal = $_GET['sampai_tanggal'] ?? '';

    $stats = [];

    // Query untuk statistik dasar
    $query_base = "
        SELECT 
            COUNT(p.id) as total_pelanggaran,
            COUNT(DISTINCT p.siswa_id) as siswa_melanggar,
            COUNT(DISTINCT p.jenis_id) as jenis_pelanggaran,
            SUM(CASE WHEN COALESCE(point_total.total_point, 0) >= 75 THEN 1 ELSE 0 END) as siswa_berisiko_tinggi
        FROM pelanggaran p
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        LEFT JOIN (
            SELECT siswa_id, SUM(j.point) as total_point
            FROM pelanggaran p
            JOIN jenis_pelanggaran j ON p.jenis_id = j.id
            GROUP BY siswa_id
        ) point_total ON p.siswa_id = point_total.siswa_id
        WHERE s.status = 'aktif'
    ";

    // Jika siswa, hanya tampilkan data dirinya sendiri
    if ($isSiswa) {
        $query_base .= " AND p.siswa_id = ?";
    }

    $params = [];
    $param_types = "";

    // Jika siswa, tambahkan parameter user_id
    if ($isSiswa) {
        $params[] = $_SESSION['siswa_id'];
        $param_types .= "i";
    }

    // Filter periode
    if ($periode !== 'custom') {
        switch ($periode) {
            case 'hari-ini':
                $query_base .= " AND DATE(p.tgl) = CURDATE()";
                break;
            case 'minggu-ini':
                $query_base .= " AND YEARWEEK(p.tgl, 1) = YEARWEEK(CURDATE(), 1)";
                break;
            case 'bulan-ini':
                $query_base .= " AND MONTH(p.tgl) = MONTH(CURDATE()) AND YEAR(p.tgl) = YEAR(CURDATE())";
                break;
            case 'semester-ini':
                $current_month = date('n');
                $semester = ($current_month >= 1 && $current_month <= 6) ? 1 : 2;
                $query_base .= " AND ((MONTH(p.tgl) BETWEEN 1 AND 6 AND ? = 1) OR (MONTH(p.tgl) BETWEEN 7 AND 12 AND ? = 2))";
                $params[] = $semester;
                $params[] = $semester;
                $param_types .= "ii";
                break;
            case 'tahun-ini':
                $query_base .= " AND YEAR(p.tgl) = YEAR(CURDATE())";
                break;
        }
    } else {
        if (!empty($dari_tanggal) && !empty($sampai_tanggal)) {
            $query_base .= " AND DATE(p.tgl) BETWEEN ? AND ?";
            $params[] = $dari_tanggal;
            $params[] = $sampai_tanggal;
            $param_types .= "ss";
        }
    }

    // Filter kelas (hanya untuk admin/guru)
    if (!empty($kelas) && !$isSiswa) {
        $query_base .= " AND k.tingkat = ?";
        $params[] = $kelas;
        $param_types .= "s";
    }

    // Filter jurusan (hanya untuk admin/guru)
    if (!empty($jurusan) && !$isSiswa) {
        $query_base .= " AND k.jurusan = ?";
        $params[] = $jurusan;
        $param_types .= "s";
    }

    $stmt = $conn->prepare($query_base);
    if (!empty($params)) {
        $stmt->bind_param($param_types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();

    // Data untuk chart trend (7 hari terakhir)
    $query_trend = "
        SELECT DATE(tgl) as tanggal, COUNT(*) as jumlah
        FROM pelanggaran p
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        WHERE s.status = 'aktif' AND p.tgl >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ";

    $trend_params = [];
    $trend_param_types = "";

    if ($isSiswa) {
        $query_trend .= " AND p.siswa_id = ?";
        $trend_params[] = $_SESSION['siswa_id'];
        $trend_param_types .= "i";
    }

    if (!empty($kelas) && !$isSiswa) {
        $query_trend .= " AND k.tingkat = ?";
        $trend_params[] = $kelas;
        $trend_param_types .= "s";
    }
    if (!empty($jurusan) && !$isSiswa) {
        $query_trend .= " AND k.jurusan = ?";
        $trend_params[] = $jurusan;
        $trend_param_types .= "s";
    }

    $query_trend .= " GROUP BY DATE(tgl) ORDER BY tanggal";

    $stmt_trend = $conn->prepare($query_trend);
    if (!empty($trend_params)) {
        $stmt_trend->bind_param($trend_param_types, ...$trend_params);
    }

    $stmt_trend->execute();
    $result_trend = $stmt_trend->get_result();
    $trend_data = [];
    while ($row = $result_trend->fetch_assoc()) {
        $trend_data[] = $row;
    }
    $stmt_trend->close();

    // Data distribusi pelanggaran berdasarkan kategori
    $query_distribusi = "
        SELECT 
            COUNT(CASE WHEN j.point <= 10 THEN 1 END) as ringan,
            COUNT(CASE WHEN j.point > 10 AND j.point <= 20 THEN 1 END) as sedang,
            COUNT(CASE WHEN j.point > 20 THEN 1 END) as berat
        FROM pelanggaran p
        JOIN jenis_pelanggaran j ON p.jenis_id = j.id
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        WHERE s.status = 'aktif'
    ";

    $distribusi_params = [];
    $distribusi_param_types = "";

    if ($isSiswa) {
        $query_distribusi .= " AND p.siswa_id = ?";
        $distribusi_params[] = $_SESSION['siswa_id'];
        $distribusi_param_types .= "i";
    }

    // Tambahkan filter yang sama
    if ($periode !== 'custom') {
        switch ($periode) {
            case 'hari-ini':
                $query_distribusi .= " AND DATE(p.tgl) = CURDATE()";
                break;
            case 'minggu-ini':
                $query_distribusi .= " AND YEARWEEK(p.tgl, 1) = YEARWEEK(CURDATE(), 1)";
                break;
            case 'bulan-ini':
                $query_distribusi .= " AND MONTH(p.tgl) = MONTH(CURDATE()) AND YEAR(p.tgl) = YEAR(CURDATE())";
                break;
            case 'semester-ini':
                $current_month = date('n');
                $semester = ($current_month >= 1 && $current_month <= 6) ? 1 : 2;
                $query_distribusi .= " AND ((MONTH(p.tgl) BETWEEN 1 AND 6 AND ? = 1) OR (MONTH(p.tgl) BETWEEN 7 AND 12 AND ? = 2))";
                $distribusi_params[] = $semester;
                $distribusi_params[] = $semester;
                $distribusi_param_types .= "ii";
                break;
            case 'tahun-ini':
                $query_distribusi .= " AND YEAR(p.tgl) = YEAR(CURDATE())";
                break;
        }
    } else {
        if (!empty($dari_tanggal) && !empty($sampai_tanggal)) {
            $query_distribusi .= " AND DATE(p.tgl) BETWEEN ? AND ?";
            $distribusi_params[] = $dari_tanggal;
            $distribusi_params[] = $sampai_tanggal;
            $distribusi_param_types .= "ss";
        }
    }

    if (!empty($kelas) && !$isSiswa) {
        $query_distribusi .= " AND k.tingkat = ?";
        $distribusi_params[] = $kelas;
        $distribusi_param_types .= "s";
    }
    if (!empty($jurusan) && !$isSiswa) {
        $query_distribusi .= " AND k.jurusan = ?";
        $distribusi_params[] = $jurusan;
        $distribusi_param_types .= "s";
    }

    $stmt_distribusi = $conn->prepare($query_distribusi);
    if (!empty($distribusi_params)) {
        $stmt_distribusi->bind_param($distribusi_param_types, ...$distribusi_params);
    }
    $stmt_distribusi->execute();
    $result_distribusi = $stmt_distribusi->get_result();
    $distribusi_data = $result_distribusi->fetch_assoc();
    $stmt_distribusi->close();

    $conn->close();

    $response = [
        'stats' => $stats ?: [
            'total_pelanggaran' => 0,
            'siswa_melanggar' => 0,
            'jenis_pelanggaran' => 0,
            'siswa_berisiko_tinggi' => 0
        ],
        'trend_data' => $trend_data,
        'distribusi_data' => $distribusi_data ?: ['ringan' => 0, 'sedang' => 0, 'berat' => 0]
    ];

    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// Fungsi baru untuk mendapatkan data chart yang lebih lengkap
function getChartData()
{
    global $isSiswa;
    
    $conn = connectDB();
    
    $periode = $_GET['periode'] ?? 'bulan-ini';
    $kelas = $_GET['kelas'] ?? '';
    $jurusan = $_GET['jurusan'] ?? '';

    $response = [];

    // Data untuk chart bulanan (12 bulan terakhir)
    $query_monthly = "
        SELECT 
            MONTH(p.tgl) as bulan,
            YEAR(p.tgl) as tahun,
            COUNT(*) as jumlah
        FROM pelanggaran p
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        WHERE s.status = 'aktif' 
        AND p.tgl >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    ";

    if ($isSiswa) {
        $query_monthly .= " AND p.siswa_id = ?";
    }

    if (!empty($kelas) && !$isSiswa) {
        $query_monthly .= " AND k.tingkat = ?";
    }
    if (!empty($jurusan) && !$isSiswa) {
        $query_monthly .= " AND k.jurusan = ?";
    }

    $query_monthly .= " GROUP BY YEAR(p.tgl), MONTH(p.tgl) ORDER BY tahun, bulan";

    $stmt_monthly = $conn->prepare($query_monthly);
    
    if ($isSiswa) {
        $stmt_monthly->bind_param("i", $_SESSION['siswa_id']);
    } elseif (!empty($kelas) && !empty($jurusan)) {
        $stmt_monthly->bind_param("ss", $kelas, $jurusan);
    } elseif (!empty($kelas)) {
        $stmt_monthly->bind_param("s", $kelas);
    } elseif (!empty($jurusan)) {
        $stmt_monthly->bind_param("s", $jurusan);
    }

    $stmt_monthly->execute();
    $result_monthly = $stmt_monthly->get_result();
    $monthly_data = [];
    while ($row = $result_monthly->fetch_assoc()) {
        $monthly_data[] = $row;
    }
    $stmt_monthly->close();

    // Data untuk chart jenis kelamin
    $query_gender = "
        SELECT 
            s.jenis_kelamin,
            COUNT(*) as jumlah
        FROM pelanggaran p
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        WHERE s.status = 'aktif'
    ";

    if ($isSiswa) {
        $query_gender .= " AND p.siswa_id = ?";
    }

    if (!empty($kelas) && !$isSiswa) {
        $query_gender .= " AND k.tingkat = ?";
    }
    if (!empty($jurusan) && !$isSiswa) {
        $query_gender .= " AND k.jurusan = ?";
    }

    $query_gender .= " GROUP BY s.jenis_kelamin";

    $stmt_gender = $conn->prepare($query_gender);
    
    if ($isSiswa) {
        $stmt_gender->bind_param("i", $_SESSION['siswa_id']);
    } elseif (!empty($kelas) && !empty($jurusan)) {
        $stmt_gender->bind_param("ss", $kelas, $jurusan);
    } elseif (!empty($kelas)) {
        $stmt_gender->bind_param("s", $kelas);
    } elseif (!empty($jurusan)) {
        $stmt_gender->bind_param("s", $jurusan);
    }

    $stmt_gender->execute();
    $result_gender = $stmt_gender->get_result();
    $gender_data = [];
    while ($row = $result_gender->fetch_assoc()) {
        $gender_data[] = $row;
    }
    $stmt_gender->close();

    // Data untuk chart jurusan (hanya untuk admin/guru)
    $query_major = [];
    if (!$isSiswa) {
        $query_major = "
            SELECT 
                k.jurusan,
                COUNT(*) as jumlah
            FROM pelanggaran p
            JOIN siswa s ON p.siswa_id = s.id
            JOIN kelas k ON s.kelas_id = k.id
            WHERE s.status = 'aktif'
        ";

        if (!empty($kelas)) {
            $query_major .= " AND k.tingkat = ?";
        }

        $query_major .= " GROUP BY k.jurusan ORDER BY jumlah DESC";

        $stmt_major = $conn->prepare($query_major);
        
        if (!empty($kelas)) {
            $stmt_major->bind_param("s", $kelas);
        }

        $stmt_major->execute();
        $result_major = $stmt_major->get_result();
        $major_data = [];
        while ($row = $result_major->fetch_assoc()) {
            $major_data[] = $row;
        }
        $stmt_major->close();
    }

    $conn->close();

    $response = [
        'monthly_data' => $monthly_data,
        'gender_data' => $gender_data,
        'major_data' => $major_data ?? []
    ];

    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// Helper function untuk class point
function getPointClass($point)
{
    if ($point <= 10) return 'bg-success';
    if ($point <= 20) return 'bg-warning';
    return 'bg-danger';
}

// Helper function untuk class risiko
function getRiskClass($risk)
{
    switch ($risk) {
        case 'Tinggi':
            return 'badge-risk-high';
        case 'Sedang':
            return 'badge-risk-medium';
        default:
            return 'badge-risk-low';
    }
}

// Ambil statistik awal untuk overview
$stats = getOverviewStats($isSiswa);

// --------------------
// Server-side fetch untuk tabel & chart (baru)
// --------------------

// Ambil filter dari GET (dipakai untuk render server-side)
$filterPeriode = $_GET['periode'] ?? 'bulan-ini';
$filterKelas = $_GET['kelas'] ?? '';
$filterJurusan = $_GET['jurusan'] ?? '';
$filterDari = $_GET['dari_tanggal'] ?? '';
$filterSampai = $_GET['sampai_tanggal'] ?? '';

// Helper: prepare filter array
$filters = [
    'periode' => $filterPeriode,
    'kelas' => $filterKelas,
    'jurusan' => $filterJurusan,
    'dari_tanggal' => $filterDari,
    'sampai_tanggal' => $filterSampai
];

// Ambil data laporan server-side (mengembalikan array)
function fetchLaporanArray($filters, $isSiswa) {
    $conn = connectDB();
    // ...gunakan query mirip getLaporanData tapi kembalikan array tanpa exit...
    $periode = $filters['periode'];
    $kelas = $filters['kelas'];
    $jurusan = $filters['jurusan'];
    $dari_tanggal = $filters['dari_tanggal'];
    $sampai_tanggal = $filters['sampai_tanggal'];

    $query = "
        SELECT p.*, s.nis, s.nama_lengkap, s.jenis_kelamin, k.tingkat, k.jurusan, k.nama_kelas, 
               j.nama_pelanggaran, j.point, u.nama_lengkap as nama_pelapor
        FROM pelanggaran p
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        JOIN jenis_pelanggaran j ON p.jenis_id = j.id
        JOIN users u ON p.user_id = u.id
        WHERE s.status = 'aktif'
    ";

    $params = [];
    $types = "";

    if ($isSiswa) {
        $query .= " AND p.siswa_id = ?";
        $params[] = $_SESSION['siswa_id']; $types .= "i";
    }

    if ($periode !== 'custom') {
        switch ($periode) {
            case 'hari-ini': $query .= " AND DATE(p.tgl) = CURDATE()"; break;
            case 'minggu-ini': $query .= " AND YEARWEEK(p.tgl,1)=YEARWEEK(CURDATE(),1)"; break;
            case 'bulan-ini': $query .= " AND MONTH(p.tgl)=MONTH(CURDATE()) AND YEAR(p.tgl)=YEAR(CURDATE())"; break;
            case 'semester-ini':
                $current_month = date('n');
                $semester = ($current_month >=1 && $current_month<=6)?1:2;
                $query .= " AND ((MONTH(p.tgl) BETWEEN 1 AND 6 AND ? = 1) OR (MONTH(p.tgl) BETWEEN 7 AND 12 AND ? = 2))";
                $params[] = $semester; $params[] = $semester; $types .= "ii";
                break;
            case 'tahun-ini': $query .= " AND YEAR(p.tgl)=YEAR(CURDATE())"; break;
        }
    } else {
        if (!empty($dari_tanggal) && !empty($sampai_tanggal)) {
            $query .= " AND DATE(p.tgl) BETWEEN ? AND ?";
            $params[] = $dari_tanggal; $params[] = $sampai_tanggal; $types .= "ss";
        }
    }

    if (!empty($kelas) && !$isSiswa) { $query .= " AND k.tingkat = ?"; $params[] = $kelas; $types .= "s"; }
    if (!empty($jurusan) && !$isSiswa) { $query .= " AND k.jurusan = ?"; $params[] = $jurusan; $types .= "s"; }

    $query .= " ORDER BY p.tgl DESC";

    $stmt = $conn->prepare($query);
    if (!empty($params)) { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $res = $stmt->get_result();
    $data = [];
    while ($row = $res->fetch_assoc()) {
        $row['tgl_formatted'] = date('d M Y H:i', strtotime($row['tgl']));
        $row['point_class'] = getPointClass($row['point']);
        // tambahkan sisa poin/status jika perlu
        $row['sisa_poin'] = hitungSisaPoin($row['siswa_id']);
        $row['sisa_poin_class'] = getStatusByPoin($row['sisa_poin'])['class'];
        $data[] = $row;
    }
    $stmt->close();
    $conn->close();
    return $data;
}

// Ambil data siswa bermasalah server-side
function fetchSiswaBermasalahArray($filters, $isSiswa) {
    $conn = connectDB();
    $periode = $filters['periode'];
    $kelas = $filters['kelas'];
    $jurusan = $filters['jurusan'];
    $dari_tanggal = $filters['dari_tanggal'];
    $sampai_tanggal = $filters['sampai_tanggal'];

    $query = "
        SELECT s.id, s.nis, s.nama_lengkap, k.tingkat, k.jurusan, k.nama_kelas,
               COALESCE(SUM(j.point), 0) as total_point,
               COUNT(p.id) as jumlah_pelanggaran,
               CASE 
                   WHEN COALESCE(SUM(j.point), 0) >= 75 THEN 'Tinggi'
                   WHEN COALESCE(SUM(j.point), 0) >= 50 THEN 'Sedang'
                   ELSE 'Rendah'
               END as level_risiko
        FROM siswa s
        JOIN kelas k ON s.kelas_id = k.id
        LEFT JOIN pelanggaran p ON s.id = p.siswa_id
        LEFT JOIN jenis_pelanggaran j ON p.jenis_id = j.id
        WHERE s.status = 'aktif'
    ";

    $params = []; $types = "";
    if ($isSiswa) { $query .= " AND s.id = ?"; $params[] = $_SESSION['siswa_id']; $types .= "i"; }

    if ($periode !== 'custom') {
        switch ($periode) {
            case 'hari-ini': $query .= " AND DATE(p.tgl) = CURDATE()"; break;
            case 'minggu-ini': $query .= " AND YEARWEEK(p.tgl,1)=YEARWEEK(CURDATE(),1)"; break;
            case 'bulan-ini': $query .= " AND MONTH(p.tgl)=MONTH(CURDATE()) AND YEAR(p.tgl)=YEAR(CURDATE())"; break;
            case 'semester-ini':
                $current_month = date('n');
                $semester = ($current_month >=1 && $current_month<=6)?1:2;
                $query .= " AND ((MONTH(p.tgl) BETWEEN 1 AND 6 AND ? = 1) OR (MONTH(p.tgl) BETWEEN 7 AND 12 AND ? = 2))";
                $params[] = $semester; $params[] = $semester; $types .= "ii";
                break;
            case 'tahun-ini': $query .= " AND YEAR(p.tgl)=YEAR(CURDATE())"; break;
        }
    } else {
        if (!empty($dari_tanggal) && !empty($sampai_tanggal)) {
            $query .= " AND DATE(p.tgl) BETWEEN ? AND ?"; $params[] = $dari_tanggal; $params[] = $sampai_tanggal; $types .= "ss";
        }
    }

    if (!empty($kelas) && !$isSiswa) { $query .= " AND k.tingkat = ?"; $params[] = $kelas; $types .= "s"; }
    if (!empty($jurusan) && !$isSiswa) { $query .= " AND k.jurusan = ?"; $params[] = $jurusan; $types .= "s"; }

    $query .= " GROUP BY s.id, s.nis, s.nama_lengkap, k.tingkat, k.jurusan, k.nama_kelas
                HAVING total_point > 0
                ORDER BY total_point DESC, jumlah_pelanggaran DESC";

    $stmt = $conn->prepare($query);
    if (!empty($params)) { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $res = $stmt->get_result();
    $data = [];
    while ($row = $res->fetch_assoc()) {
        $row['risk_class'] = getRiskClass($row['level_risiko']);
        $data[] = $row;
    }
    $stmt->close();
    $conn->close();
    return $data;
}

// Ambil data chart (server-side) dan kembalikan array untuk embed JS
function fetchChartData($filters, $isSiswa) {
    $conn = connectDB();
    $periode = $filters['periode'];
    $kelas = $filters['kelas'];
    $jurusan = $filters['jurusan'];

    // monthly 12 bulan
    $query_monthly = "
        SELECT MONTH(p.tgl) as bulan, YEAR(p.tgl) as tahun, COUNT(*) as jumlah
        FROM pelanggaran p
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        WHERE s.status = 'aktif' AND p.tgl >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    ";
    $params = []; $types = "";
    if ($isSiswa) { $query_monthly .= " AND p.siswa_id = ?"; $params[] = $_SESSION['siswa_id']; $types .= "i"; }
    if (!empty($kelas) && !$isSiswa) { $query_monthly .= " AND k.tingkat = ?"; $params[] = $kelas; $types .= "s"; }
    if (!empty($jurusan) && !$isSiswa) { $query_monthly .= " AND k.jurusan = ?"; $params[] = $jurusan; $types .= "s"; }
    $query_monthly .= " GROUP BY YEAR(p.tgl), MONTH(p.tgl) ORDER BY tahun, bulan";

    $stmt = $conn->prepare($query_monthly);
    if (!empty($params)) { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $res = $stmt->get_result();
    $monthly = [];
    while ($r = $res->fetch_assoc()) $monthly[] = $r;
    $stmt->close();

    // gender
    $query_gender = "
        SELECT s.jenis_kelamin, COUNT(*) as jumlah
        FROM pelanggaran p
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        WHERE s.status = 'aktif'
    ";
    $params = []; $types = "";
    if ($isSiswa) { $query_gender .= " AND p.siswa_id = ?"; $params[] = $_SESSION['siswa_id']; $types .= "i"; }
    if (!empty($kelas) && !$isSiswa) { $query_gender .= " AND k.tingkat = ?"; $params[] = $kelas; $types .= "s"; }
    if (!empty($jurusan) && !$isSiswa) { $query_gender .= " AND k.jurusan = ?"; $params[] = $jurusan; $types .= "s"; }
    $query_gender .= " GROUP BY s.jenis_kelamin";
    $stmt = $conn->prepare($query_gender);
    if (!empty($params)) { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $res = $stmt->get_result();
    $gender = [];
    while ($r = $res->fetch_assoc()) $gender[] = $r;
    $stmt->close();

    // major
    $major = [];
    if (!$isSiswa) {
        $query_major = "
            SELECT k.jurusan, COUNT(*) as jumlah
            FROM pelanggaran p
            JOIN siswa s ON p.siswa_id = s.id
            JOIN kelas k ON s.kelas_id = k.id
            WHERE s.status = 'aktif'
        ";
        if (!empty($kelas)) { $query_major .= " AND k.tingkat = ?"; $params = [$kelas]; $types = "s"; }
        $query_major .= " GROUP BY k.jurusan ORDER BY jumlah DESC";
        $stmt = $conn->prepare($query_major);
        if (!empty($params) && !empty($types)) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) $major[] = $r;
        $stmt->close();
    }

    $conn->close();
    return ['monthly' => $monthly, 'gender' => $gender, 'major' => $major];
}

// FUNGSI BARU: Ambil statistik (tanpa exit) agar bisa di-embed ke halaman
function fetchStatistikArray($filters, $isSiswa) {
    $conn = connectDB();
    $periode = $filters['periode'];
    $kelas = $filters['kelas'];
    $jurusan = $filters['jurusan'];
    $dari_tanggal = $filters['dari_tanggal'];
    $sampai_tanggal = $filters['sampai_tanggal'];

    // stats dasar (sama seperti getStatistikData tapi kembalikan array)
    $query_base = "
        SELECT 
            COUNT(p.id) as total_pelanggaran,
            COUNT(DISTINCT p.siswa_id) as siswa_melanggar,
            COUNT(DISTINCT p.jenis_id) as jenis_pelanggaran,
            SUM(CASE WHEN COALESCE(point_total.total_point, 0) >= 75 THEN 1 ELSE 0 END) as siswa_berisiko_tinggi
        FROM pelanggaran p
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        LEFT JOIN (
            SELECT siswa_id, SUM(j.point) as total_point
            FROM pelanggaran p
            JOIN jenis_pelanggaran j ON p.jenis_id = j.id
            GROUP BY siswa_id
        ) point_total ON p.siswa_id = point_total.siswa_id
        WHERE s.status = 'aktif'
    ";

    $params = []; $types = "";
    if ($isSiswa) {
        $siswa_id = $_SESSION['siswa_id'] ?? null;
        if ($siswa_id) { $query_base .= " AND p.siswa_id = ?"; $params[] = $siswa_id; $types .= "i"; }
    }

    if ($periode !== 'custom') {
        switch ($periode) {
            case 'hari-ini': $query_base .= " AND DATE(p.tgl) = CURDATE()"; break;
            case 'minggu-ini': $query_base .= " AND YEARWEEK(p.tgl,1)=YEARWEEK(CURDATE(),1)"; break;
            case 'bulan-ini': $query_base .= " AND MONTH(p.tgl)=MONTH(CURDATE()) AND YEAR(p.tgl)=YEAR(CURDATE())"; break;
            case 'semester-ini':
                $m = date('n'); $sem = ($m >=1 && $m<=6)?1:2;
                $query_base .= " AND ((MONTH(p.tgl) BETWEEN 1 AND 6 AND ? = 1) OR (MONTH(p.tgl) BETWEEN 7 AND 12 AND ? = 2))";
                $params[]=$sem;$params[]=$sem;$types.="ii";
                break;
            case 'tahun-ini': $query_base .= " AND YEAR(p.tgl)=YEAR(CURDATE())"; break;
        }
    } else {
        if (!empty($dari_tanggal) && !empty($sampai_tanggal)) { $query_base .= " AND DATE(p.tgl) BETWEEN ? AND ?"; $params[]=$dari_tanggal; $params[]=$sampai_tanggal; $types.="ss"; }
    }

    if (!empty($kelas) && !$isSiswa) { $query_base .= " AND k.tingkat = ?"; $params[]=$kelas; $types.="s"; }
    if (!empty($jurusan) && !$isSiswa) { $query_base .= " AND k.jurusan = ?"; $params[]=$jurusan; $types.="s"; }

    $stmt = $conn->prepare($query_base);
    if ($stmt && !empty($params)) $stmt->bind_param($types, ...$params);
    if ($stmt) { $stmt->execute(); $res = $stmt->get_result(); $stats = $res->fetch_assoc(); $stmt->close(); } else { $stats = null; }

    // Trend 7 hari
    $query_trend = "
        SELECT DATE(p.tgl) as tanggal, COUNT(*) as jumlah
        FROM pelanggaran p
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        WHERE s.status = 'aktif' AND p.tgl >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ";
    $trend_params = []; $trend_types = "";
    if ($isSiswa) { $query_trend .= " AND p.siswa_id = ?"; $trend_params[] = $_SESSION['siswa_id']; $trend_types .= "i"; }
    if (!empty($kelas) && !$isSiswa) { $query_trend .= " AND k.tingkat = ?"; $trend_params[] = $kelas; $trend_types .= "s"; }
    if (!empty($jurusan) && !$isSiswa) { $query_trend .= " AND k.jurusan = ?"; $trend_params[] = $jurusan; $trend_types .= "s"; }
    $query_trend .= " GROUP BY DATE(p.tgl) ORDER BY tanggal";
    $stmt = $conn->prepare($query_trend);
    if ($stmt && !empty($trend_params)) $stmt->bind_param($trend_types, ...$trend_params);
    $trend_data = [];
    if ($stmt) { $stmt->execute(); $r = $stmt->get_result(); while($row=$r->fetch_assoc()) $trend_data[]=$row; $stmt->close(); }

    // Distribusi
    $query_distribusi = "
        SELECT 
            COUNT(CASE WHEN j.point <= 10 THEN 1 END) as ringan,
            COUNT(CASE WHEN j.point > 10 AND j.point <= 20 THEN 1 END) as sedang,
            COUNT(CASE WHEN j.point > 20 THEN 1 END) as berat
        FROM pelanggaran p
        JOIN jenis_pelanggaran j ON p.jenis_id = j.id
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        WHERE s.status = 'aktif'
    ";
    $dist_params=[];$dist_types="";
    if ($isSiswa) { $query_distribusi .= " AND p.siswa_id = ?"; $dist_params[] = $_SESSION['siswa_id']; $dist_types .= "i"; }
    if ($periode !== 'custom') {
        switch ($periode) {
            case 'hari-ini': $query_distribusi .= " AND DATE(p.tgl)=CURDATE()"; break;
            case 'minggu-ini': $query_distribusi .= " AND YEARWEEK(p.tgl,1)=YEARWEEK(CURDATE(),1)"; break;
            case 'bulan-ini': $query_distribusi .= " AND MONTH(p.tgl)=MONTH(CURDATE()) AND YEAR(p.tgl)=YEAR(CURDATE())"; break;
            case 'semester-ini':
                $m = date('n'); $sem = ($m>=1 && $m<=6)?1:2;
                $query_distribusi .= " AND ((MONTH(p.tgl) BETWEEN 1 AND 6 AND ? = 1) OR (MONTH(p.tgl) BETWEEN 7 AND 12 AND ? = 2))";
                $dist_params[]=$sem;$dist_params[]=$sem;$dist_types.="ii";
                break;
            case 'tahun-ini': $query_distribusi .= " AND YEAR(p.tgl)=YEAR(CURDATE())"; break;
        }
    } else {
        if (!empty($dari_tanggal) && !empty($sampai_tanggal)) { $query_distribusi .= " AND DATE(p.tgl) BETWEEN ? AND ?"; $dist_params[]=$dari_tanggal; $dist_params[]=$sampai_tanggal; $dist_types.="ss"; }
    }
    if (!empty($kelas) && !$isSiswa) { $query_distribusi .= " AND k.tingkat = ?"; $dist_params[]=$kelas; $dist_types.="s"; }
    if (!empty($jurusan) && !$isSiswa) { $query_distribusi .= " AND k.jurusan = ?"; $dist_params[]=$jurusan; $dist_types.="s"; }

    $stmt = $conn->prepare($query_distribusi);
    if ($stmt && !empty($dist_params)) $stmt->bind_param($dist_types, ...$dist_params);
    $distribusi = ['ringan'=>0,'sedang'=>0,'berat'=>0];
    if ($stmt) { $stmt->execute(); $r = $stmt->get_result(); $row = $r->fetch_assoc(); if($row) $distribusi = $row; $stmt->close(); }

    $conn->close();

    return [
        'stats' => $stats ?: ['total_pelanggaran'=>0,'siswa_melanggar'=>0,'jenis_pelanggaran'=>0,'siswa_berisiko_tinggi'=>0],
        'trend_data' => $trend_data,
        'distribusi_data' => $distribusi
    ];
}

// Ambil data opsi tingkat/jurusan dari tabel kelas agar select tergantung tabel kelas
$conn = connectDB();
$tingkatOptions = []; $jurusanOptions = [];
$res = $conn->query("SELECT DISTINCT tingkat FROM kelas ORDER BY FIELD(tingkat,'X','XI','XII'), tingkat ASC");
if ($res) { while ($r = $res->fetch_assoc()) $tingkatOptions[] = $r['tingkat']; $res->close(); }
$res = $conn->query("SELECT DISTINCT jurusan FROM kelas ORDER BY jurusan ASC");
if ($res) { while ($r = $res->fetch_assoc()) $jurusanOptions[] = $r['jurusan']; $res->close(); }
$conn->close();

// Panggil fetch untuk render halaman
//$laporanData = fetchLaporanArray($filters, $isSiswa);
//$siswaBermasalahData = fetchSiswaBermasalahArray($filters, $isSiswa);
$chartData = fetchChartData($filters, $isSiswa);
$statistikData = fetchStatistikArray($filters, $isSiswa);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php require '../src/template/headers.php'; ?>
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <style>
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            border: none;
        }

        .card-header {
            background-color: var(--primary);
            color: white;
            border-radius: 10px 10px 0 0 !important;
        }

        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background-color: #2d4373;
            border-color: #2d4373;
        }

        .table th {
            background-color: var(--accent);
        }

        .stats-card {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
            color: white;
            margin-bottom: 20px;
            transition: transform 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-5px);
        }

        .stats-card-1 {
            background: linear-gradient(135deg, #3b5998 0%, #8b9dc3 100%);
        }

        .stats-card-2 {
            background: linear-gradient(135deg, #ff7e5f 0%, #feb47b 100%);
        }

        .stats-card-3 {
            background: linear-gradient(135deg, #00c6ff 0%, #0072ff 100%);
        }

        .stats-card-4 {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 0;
        }

        .stats-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }

        .report-filter {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .nav-pills .nav-link.active {
            background-color: var(--primary);
        }

        .nav-pills .nav-link {
            color: #495057;
        }

        .badge-risk-low {
            background-color: #28a745;
        }

        .badge-risk-medium {
            background-color: #ffc107;
            color: #212529;
        }

        .badge-risk-high {
            background-color: #dc3545;
        }

        .export-buttons .btn {
            margin-left: 10px;
        }

        .access-denied {
            background-color: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 3rem;
            text-align: center;
            margin: 2rem 0;
        }

        .access-denied i {
            font-size: 4rem;
            color: #6c757d;
            margin-bottom: 1.5rem;
        }

        .access-denied h3 {
            color: #6c757d;
            margin-bottom: 1rem;
        }

        .access-denied p {
            color: #6c757d;
            font-size: 1.1rem;
        }

        /* DataTables Custom Styling */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            margin-top: 15px;
            margin-bottom: 15px;
        }

        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            padding: 6px 12px;
            border-radius: 4px;
            border: 1px solid #ddd;
        }

        .table-striped>tbody>tr:nth-of-type(odd) {
            background-color: #f8f9fa !important;
        }

        .table-hover>tbody>tr:hover {
            background-color: #e9ecef !important;
        }

        /* Loading spinner */
        .loading-spinner {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .spinner-border {
            width: 3rem;
            height: 3rem;
        }

        /* Responsive improvements */
        @media (max-width: 768px) {
            .stats-card {
                margin-bottom: 15px;
            }

            .stats-number {
                font-size: 2rem;
            }

            .export-buttons .btn {
                margin-bottom: 5px;
                margin-left: 0;
            }

            .report-filter .row>div {
                margin-bottom: 10px;
            }
        }

        .nowrap {
            white-space: nowrap;
        }
        
        .filter-disabled {
            opacity: 0.6;
            pointer-events: none;
        }

        /* Perbaikan untuk DataTables responsive */
        table.dataTable.dtr-inline.collapsed>tbody>tr>td.dtr-control:before,
        table.dataTable.dtr-inline.collapsed>tbody>tr>th.dtr-control:before {
            background-color: var(--primary);
            border-radius: 50%;
            line-height: 1;
            color: white;
            content: '+';
            font-family: 'Courier New', Courier, monospace;
            display: inline-block;
            height: 1em;
            width: 1em;
            text-align: center;
            vertical-align: middle;
        }

        table.dataTable.dtr-inline.collapsed>tbody>tr.parent>td.dtr-control:before,
        table.dataTable.dtr-inline.collapsed>tbody>tr.parent>th.dtr-control:before {
            content: '-';
            background-color: var(--primary);
        }

        /* Style untuk child row */
        .childTable th, .childTable td {
            padding: 5px 5px !important;
            vertical-align: middle !important;
        }

        .childTable th {
            background-color: transparent !important;
        }

        /* Style untuk badge point di child row */
        .childTable .badge-point {
            font-size: 0.875rem !important;
            margin: 0 !important;
            display: inline-block !important;
        }

        .childTable .badge-point-hijau {
            background-color: #28a745 !important;
        }

        .childTable .badge-point-kuning {
            background-color: #ffc107 !important;
            color: #212529 !important;
        }

        .childTable .badge-point-orange {
            background-color: #fd7e14 !important;
            color: white !important;
        }

        .childTable .badge-point-merah {
            background-color: #dc3545 !important;
        }

        /* Style untuk badge risiko di child row */
        .childTable .badge-risk-low {
            background-color: #28a745 !important;
        }

        .childTable .badge-risk-medium {
            background-color: #ffc107 !important;
            color: #212529 !important;
        }

        .childTable .badge-risk-high {
            background-color: #dc3545 !important;
        }

        /* Style untuk tombol di child row */
        .childTable .btn {
            margin: 2px !important;
            padding: 0.25rem 0.5rem !important;
            font-size: 0.875rem !important;
            line-height: 1.5 !important;
            border-radius: 0.2rem !important;
            display: inline-block !important;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <?php require '../src/template/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar -->
        <?php require '../src/template/navbar.php'; ?>

        <!-- Laporan Content -->
        <div class="laporan-content">
            <h2 class="mb-4">Laporan Pelanggaran Siswa</h2>

            <?php if ($isSiswa): ?>
                <!-- Tampilan untuk Siswa (Akses Terbatas) -->
                <div class="access-denied">
                    <i class="fas fa-eye"></i>
                    <h3>Mode Lihat Saja</h3>
                    <p>Anda hanya dapat melihat laporan pelanggaran pribadi. Fitur ekspor dan filter terbatas tidak tersedia.</p>
                </div>
            <?php endif; ?>

            <!-- Filter Laporan -->
            <form method="get" id="filterForm">
            <div class="report-filter <?php echo $isSiswa ? 'filter-disabled' : ''; ?>">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Kelas</label>
                        <select class="form-select" id="filterKelas" name="kelas" <?php echo $isSiswa ? 'disabled' : ''; ?>>
                            <option value="">Semua Kelas</option>
                            <?php foreach ($tingkatOptions as $t): $sel = ($filterKelas === $t) ? 'selected' : ''; ?>
                                <option value="<?php echo htmlspecialchars($t); ?>" <?php echo $sel; ?>>Kelas <?php echo htmlspecialchars($t); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Jurusan</label>
                        <select class="form-select" id="filterJurusan" name="jurusan" <?php echo $isSiswa ? 'disabled' : ''; ?>>
                            <option value="">Semua Jurusan</option>
                            <?php foreach ($jurusanOptions as $j): $sel = ($filterJurusan === $j) ? 'selected' : ''; ?>
                                <option value="<?php echo htmlspecialchars($j); ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($j); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3 align-self-end">
                        <button type="submit" class="btn btn-primary w-100" id="terapkanFilter" <?php echo $isSiswa ? 'disabled' : ''; ?>>
                            <i class="fas fa-filter"></i> Terapkan
                        </button>
                    </div>
                </div>
            </div>
            </form>

            <!-- Loading Spinner -->
            <div class="loading-spinner" id="loadingSpinner">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Memuat data...</p>
            </div>

            <!-- Tab Navigasi -->
            <ul class="nav nav-pills mb-4" id="reportTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="overview-tab" data-bs-toggle="pill" data-bs-target="#overview" type="button" role="tab">Overview</button>
                </li>
                 <?php if (!$isSiswa): ?>
                     <li class="nav-item" role="presentation">
                         <button class="nav-link" id="statistik-tab" data-bs-toggle="pill" data-bs-target="#statistik" type="button" role="tab">Statistik</button>
                     </li>
                 <?php endif; ?>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="reportTabsContent">
                <!-- Tab Overview -->
                <div class="tab-pane fade show active" id="overview" role="tabpanel">
                    <div class="row" id="overviewStats">
                        <div class="col-md-3">
                            <div class="stats-card stats-card-1">
                                <div class="stats-number"><?php echo $statistikData['stats']['total_pelanggaran']; ?></div>
                                <div class="stats-label">Total Pelanggaran</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stats-card stats-card-2">
                                <div class="stats-number"><?php echo $statistikData['stats']['siswa_melanggar']; ?></div>
                                <div class="stats-label">Siswa Melanggar</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stats-card stats-card-3">
                                <div class="stats-number"><?php echo $statistikData['stats']['jenis_pelanggaran']; ?></div>
                                <div class="stats-label">Jenis Pelanggaran</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stats-card stats-card-4">
                                <div class="stats-number"><?php echo $statistikData['stats']['siswa_berisiko_tinggi']; ?></div>
                                <div class="stats-label">Siswa Berisiko Tinggi</div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Trend Pelanggaran 7 Hari Terakhir</h5>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="trendChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!$isSiswa): ?>
                    <!-- Tab Statistik: Monthly + Donut (Gender) -->
                    <div class="tab-pane fade" id="statistik" role="tabpanel">
                        <h4 class="mb-4">Statistik Pelanggaran</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">Pelanggaran per Bulan (12 Bulan Terakhir)</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="chart-container">
                                            <canvas id="monthlyChart"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">Perbandingan Jenis Kelamin</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="chart-container">
                                            <canvas id="genderChart"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php require '../src/template/footers.php'; ?>

    <!-- Scripts: tetap gunakan Chart.js & DataTables init non-AJAX -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
    $(function(){
         // Chart data embed dari PHP
         const chartData = <?php echo json_encode($chartData, JSON_HEX_TAG); ?>;
         const statistikData = <?php echo json_encode($statistikData, JSON_HEX_TAG); ?>;

         // Inisialisasi monthly chart (bar) - gunakan data dari PHP
         (function initMonthly(){
             if (!chartData.monthly) return;
             const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
             const labels = [], values = [];
             // prepare 12 bulan terakhir
             const now = new Date();
             for (let i=11;i>=0;i--){
                 const d = new Date(now.getFullYear(), now.getMonth()-i, 1);
                 labels.push(months[d.getMonth()] + ' ' + d.getFullYear());
                 const found = chartData.monthly.find(m => parseInt(m.bulan) === (d.getMonth()+1) && parseInt(m.tahun) === d.getFullYear());
                 values.push(found ? parseInt(found.jumlah,10) : 0);
             }
             const ctx = document.getElementById('monthlyChart') && document.getElementById('monthlyChart').getContext('2d');
             if (!ctx) return;
             new Chart(ctx, {
                 type: 'bar',
                 data: { labels: labels, datasets: [{ label: 'Jumlah Pelanggaran', data: values, backgroundColor: '#3b5998' }] },
                 options: { responsive:true, maintainAspectRatio:false, scales:{ y:{ beginAtZero:true, suggestedMin:0, ticks:{ stepSize:1 } } } }
             });
         })();
        
        // Gender chart (donut) - kembalikan donut chart di statistik
        (function initGender(){
            const g = chartData.gender || [];
            const maleObj = g.find(x => String(x.jenis_kelamin) === 'L');
            const femaleObj = g.find(x => String(x.jenis_kelamin) === 'P');
            const male = maleObj ? parseInt(maleObj.jumlah,10) : 0;
            const female = femaleObj ? parseInt(femaleObj.jumlah,10) : 0;
            const ctxG = document.getElementById('genderChart') && document.getElementById('genderChart').getContext('2d');
            if (!ctxG) return;
            new Chart(ctxG, {
                type: 'doughnut',
                data: { labels:['Laki-laki','Perempuan'], datasets:[{ data:[male,female], backgroundColor:['#3b5998','#8b9dc3'] }] },
                options: { responsive:true, maintainAspectRatio:false }
            });
        })();
 
         // Trend Chart (7 hari) menggunakan statistikData.trend_data
         (function initTrend(){
             const trend = statistikData.trend_data || [];
             const labels = [], values = [];
             for (let i = 6; i >= 0; i--) {
                 const d = new Date();
                 d.setDate(d.getDate() - i);
                 const iso = d.toISOString().split('T')[0];
                 const label = d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
                 labels.push(label);
                 const found = trend.find(t => t.tanggal === iso);
                 values.push(found ? parseInt(found.jumlah,10) : 0);
             }
             const ctx = document.getElementById('trendChart') && document.getElementById('trendChart').getContext('2d');
             if (!ctx) return;
             new Chart(ctx, {
                 type: 'line',
                 data: { labels: labels, datasets: [{ label: 'Jumlah Pelanggaran', data: values, borderColor: '#3b5998', backgroundColor: 'rgba(59,89,152,0.1)', tension:0.3, fill:true }] },
                 options: { responsive:true, maintainAspectRatio:false, scales:{ y:{ beginAtZero:true, ticks:{ stepSize:1 } } } }
             });
         })();
     });
     </script>
 </body>
 </html>