<?php
session_start();
require '../src/functions.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Set timezone untuk konsistensi tanggal
date_default_timezone_set('Asia/Jakarta');

// Koneksi database
$conn = connectDB();

// Inisialisasi variabel filter
$kelasFilter = isset($_GET['kelas']) ? intval($_GET['kelas']) : '';

// Query untuk mendapatkan statistik dashboard berdasarkan role
$totalSiswa = $conn->query("SELECT COUNT(*) as total FROM siswa WHERE status = 'aktif'")->fetch_assoc()['total'];

$pelanggaranHariIni = $conn->query("SELECT COUNT(*) as total FROM pelanggaran WHERE DATE(tgl) = CURDATE()")->fetch_assoc()['total'];

$pelanggaranBulanIni = $conn->query("SELECT COUNT(*) as total FROM pelanggaran WHERE MONTH(tgl) = MONTH(CURDATE()) AND YEAR(tgl) = YEAR(CURDATE())")->fetch_assoc()['total'];

$totalJenisPelanggaran = $conn->query("SELECT COUNT(*) as total FROM jenis_pelanggaran")->fetch_assoc()['total'];

// QUERY KHUSUS UNTUK SISWA
if ($_SESSION['role'] === 'siswa') {
    // Dapatkan data siswa yang login
    $siswa_id = $_SESSION['user_id'];
    $querySiswa = "SELECT s.*, k.nama_kelas 
                   FROM siswa s 
                   JOIN kelas k ON s.kelas_id = k.id 
                   JOIN users u ON s.id = u.siswa_id 
                   WHERE u.id = $siswa_id";
    $resultSiswa = $conn->query($querySiswa);
    $siswaData = $resultSiswa->fetch_assoc();
    
    // Hitung total point pelanggaran siswa
    $queryPointSiswa = "SELECT COALESCE(SUM(j.point), 0) as total_point 
                        FROM pelanggaran p 
                        JOIN jenis_pelanggaran j ON p.jenis_id = j.id 
                        WHERE p.siswa_id = " . $siswaData['id'];
    $resultPointSiswa = $conn->query($queryPointSiswa);
    $totalPointSiswa = $resultPointSiswa->fetch_assoc()['total_point'];
    
    // Hitung sisa point (100 - total point)
    $sisaPoint = 100 - $totalPointSiswa;
    
    // Query pelanggaran untuk siswa ini
    $queryPelanggaranSiswa = "
        SELECT p.id, j.nama_pelanggaran, j.point, p.tgl, p.keterangan, u.nama_lengkap as nama_guru
        FROM pelanggaran p
        JOIN jenis_pelanggaran j ON p.jenis_id = j.id
        JOIN users u ON p.user_id = u.id
        WHERE p.siswa_id = " . $siswaData['id'] . "
        ORDER BY p.tgl DESC LIMIT 10
    ";
    $resultPelanggaranSiswa = $conn->query($queryPelanggaranSiswa);
}

// Query untuk pelanggaran terbaru dengan filter kelas (untuk admin/guru)
if ($_SESSION['role'] !== 'siswa') {
    $queryPelanggaranTerbaru = "
        SELECT p.id, s.nama_lengkap, k.nama_kelas, j.nama_pelanggaran, j.point, p.tgl, p.keterangan, u.nama_lengkap as nama_guru
        FROM pelanggaran p
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        JOIN jenis_pelanggaran j ON p.jenis_id = j.id
        JOIN users u ON p.user_id = u.id
        WHERE s.status = 'aktif'
    ";

    if (!empty($kelasFilter)) {
        $queryPelanggaranTerbaru .= " AND s.kelas_id = $kelasFilter";
    }

    $queryPelanggaranTerbaru .= " ORDER BY p.tgl DESC LIMIT 10";
    $resultPelanggaranTerbaru = $conn->query($queryPelanggaranTerbaru);
}

// Query untuk leaderboard dengan filter kelas (untuk admin/guru)
if ($_SESSION['role'] !== 'siswa') {
    $queryLeaderboard = "
        SELECT s.id, s.nama_lengkap, k.nama_kelas, COALESCE(SUM(j.point), 0) as total_point
        FROM siswa s
        LEFT JOIN pelanggaran p ON s.id = p.siswa_id
        LEFT JOIN jenis_pelanggaran j ON p.jenis_id = j.id
        JOIN kelas k ON s.kelas_id = k.id
        WHERE s.status = 'aktif'
    ";

    if (!empty($kelasFilter)) {
        $queryLeaderboard .= " AND s.kelas_id = $kelasFilter";
    }

    $queryLeaderboard .= " GROUP BY s.id, s.nama_lengkap, k.nama_kelas
        ORDER BY total_point DESC
        LIMIT 5";

    $resultLeaderboard = $conn->query($queryLeaderboard);
}

// Query untuk statistik jenis pelanggaran dengan filter kelas (untuk admin/guru)
if ($_SESSION['role'] !== 'siswa') {
    $queryStatistikPelanggaran = "
        SELECT j.nama_pelanggaran, COUNT(p.id) as jumlah
        FROM jenis_pelanggaran j
        LEFT JOIN pelanggaran p ON j.id = p.jenis_id
        LEFT JOIN siswa s ON p.siswa_id = s.id
        WHERE 1=1
    ";

    if (!empty($kelasFilter)) {
        $queryStatistikPelanggaran .= " AND s.kelas_id = $kelasFilter";
    }

    $queryStatistikPelanggaran .= " GROUP BY j.id, j.nama_pelanggaran
        ORDER BY jumlah DESC";

    $resultStatistikPelanggaran = $conn->query($queryStatistikPelanggaran);
}

// Query untuk mendapatkan data kelas untuk filter (hanya admin/guru)
if ($_SESSION['role'] !== 'siswa') {
    $queryKelas = "SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas";
    $resultKelas = $conn->query($queryKelas);
}

// Fungsi untuk mendapatkan inisial nama
function getInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $word) {
        $initials .= strtoupper(substr($word, 0, 1));
    }
    return substr($initials, 0, 2);
}

// FUNGSI BARU: Untuk mendapatkan class badge berdasarkan point
function getPointBadgeClass($point) {
    if ($point <= 10) {
        return 'badge-point-ringan';
    } elseif ($point <= 20) {
        return 'badge-point-sedang';
    } else {
        return 'badge-point-berat';
    }
}

// FUNGSI BARU: Untuk mendapatkan icon berdasarkan point
function getPointIcon($point) {
    if ($point <= 10) {
        return 'fa-info-circle';
    } elseif ($point <= 20) {
        return 'fa-exclamation-triangle';
    } else {
        return 'fa-skull-crossbones';
    }
}

// FUNGSI BARU: Untuk mendapatkan level risiko berdasarkan point
function getRiskLevel($point) {
    if ($point >= 90) {
        return ['level' => 'Sangat Baik', 'class' => 'text-success', 'icon' => 'fa-smile'];
    } elseif ($point >= 70) {
        return ['level' => 'Baik', 'class' => 'text-success', 'icon' => 'fa-smile'];
    } elseif ($point >= 50) {
        return ['level' => 'Cukup', 'class' => 'text-warning', 'icon' => 'fa-meh'];
    } elseif ($point >= 30) {
        return ['level' => 'Kurang', 'class' => 'text-warning', 'icon' => 'fa-frown'];
    } else {
        return ['level' => 'Sangat Kurang', 'class' => 'text-danger', 'icon' => 'fa-sad-tear'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <?php include '../src/template/headers.php' ?>

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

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
            padding: 12px 15px;
        }

        .stats-card {
            text-align: center;
            padding: 20px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .stats-label {
            color: #6c757d;
            font-size: 0.9rem;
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

        /* Hilangkan warna th pada child table responsive */
        .childTable th {
            background-color: transparent !important;
        }

        /* Badge point styles */
        .badge-point {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            color: white;
        }

        .badge-point-ringan {
            background-color: #28a745;
        }

        .badge-point-sedang {
            background-color: #ffc107;
            color: #212529;
        }

        .badge-point-berat {
            background-color: #dc3545;
        }

        /* Leaderboard Styles */
        .leaderboard {
            padding: 0;
            list-style-type: none;
            margin: 0;
        }

        .leaderboard-item {
            display: flex;
            align-items: center;
            padding: 10px;
            margin-bottom: 8px;
            border-radius: 8px;
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
        }

        .leaderboard-item:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .leaderboard-rank {
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-weight: bold;
            font-size: 0.85rem;
            margin-right: 12px;
            flex-shrink: 0;
        }

        .rank-1 {
            background: linear-gradient(135deg, #FFD700, #FFA500);
            color: #333;
            box-shadow: 0 2px 5px rgba(255, 215, 0, 0.5);
        }

        .rank-2 {
            background: linear-gradient(135deg, #C0C0C0, #A9A9A9);
            color: #333;
            box-shadow: 0 2px 5px rgba(192, 192, 192, 0.5);
        }

        .rank-3 {
            background: linear-gradient(135deg, #CD7F32, #A0522D);
            color: #fff;
            box-shadow: 0 2px 5px rgba(205, 127, 50, 0.5);
        }

        .rank-other {
            background-color: var(--accent);
            color: var(--primary);
        }

        .leaderboard-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.9rem;
            margin-right: 12px;
            flex-shrink: 0;
        }

        .leaderboard-info {
            flex-grow: 1;
            min-width: 0;
        }

        .leaderboard-name {
            font-weight: 600;
            margin-bottom: 2px;
            font-size: 0.95rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .leaderboard-class {
            font-size: 0.8rem;
            color: #6c757d;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .leaderboard-points {
            position: absolute;
            top: 8px;
            right: 10px;
            font-weight: bold;
            font-size: 0.85rem;
            color: var(--danger);
            background-color: rgba(220, 53, 69, 0.1);
            padding: 2px 6px;
            border-radius: 10px;
        }

        /* DataTables Custom Styling */
        .dataTables_wrapper .dataTables_filter {
            text-align: right;
            margin-top: 22px;
            margin-bottom: 15px;
            margin-left: 12px;
            margin-right: 12px;
        }

        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 8px 18px;
            margin-left: 10px;
            font-size: 1rem;
            min-width: 120px;
        }

        .dataTables_wrapper .dataTables_length {
            margin-top: 22px;
            margin-bottom: 10px;
            margin-left: 12px;
            margin-right: 12px;
        }

        .dataTables_wrapper .dataTables_length select {
            padding: 8px 18px;
            border-radius: 4px;
            border: 1px solid #ddd;
            margin-left: 8px;
            margin-right: 8px;
            font-size: 1rem;
            min-width: 70px;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 4px !important;
            margin: 0 2px !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: var(--primary) !important;
            border: 1px solid var(--primary) !important;
            color: white !important;
        }

        .dataTables_wrapper .dataTables_info {
            margin-top: 15px;
            font-size: 0.9rem;
            color: #6c757d;
        }

        /* Filter Section */
        .filter-section {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .filter-label {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .select2-container .select2-selection--single {
            height: 38px;
            line-height: 38px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 12px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
        }

        /* Stats icons */
        .stats-icon {
            font-size: 1.5rem;
            color: var(--secondary);
            margin-bottom: 10px;
        }

        /* Card body padding adjustment */
        .card-body {
            padding: 15px;
        }

        /* Modal styles */
        .modal-header {
            background-color: var(--primary);
            color: white;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        /* Progress bar styles */
        .progress {
            height: 8px;
            border-radius: 4px;
        }

        .progress-bar {
            border-radius: 4px;
        }

        /* Student Dashboard Styles */
        .student-profile {
            text-align: center;
            padding: 20px;
        }

        .student-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: bold;
            margin: 0 auto 15px;
        }

        .student-name {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .student-class {
            color: #6c757d;
            margin-bottom: 15px;
        }

        .point-display {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            margin: 20px 0;
        }

        .point-number {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .point-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .risk-level {
            text-align: center;
            padding: 15px;
        }

        .risk-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .risk-text {
            font-size: 1.2rem;
            font-weight: 600;
        }

        /* Style untuk DataTables responsive */
        table.dataTable.dtr-inline.collapsed>tbody>tr>td:first-child:before,
        table.dataTable.dtr-inline.collapsed>tbody>tr>th:first-child:before,
        table.dataTable.dtr-column>tbody>tr>td.control:before,
        table.dataTable.dtr-column>tbody>tr>th.control:before {
            background-color: #6c757d !important;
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

        table.dataTable.dtr-inline.collapsed>tbody>tr.parent>td:first-child:before,
        table.dataTable.dtr-inline.collapsed>tbody>tr.parent>th:first-child:before,
        table.dataTable.dtr-column>tbody>tr.parent>td.control:before,
        table.dataTable.dtr-column>tbody>tr.parent>th.control:before {
            content: '-';
            background-color: #6c757d !important;
        }

        /* Style untuk child row saat responsive */
        .childTable .badge-point {
            margin: 0 !important;
            display: inline-block !important;
        }

        /* Responsive adjustments */
        @media (max-width: 575.98px) {
            .stats-number {
                font-size: 1.5rem;
            }

            .card-header h5 {
                font-size: 1rem;
            }

            .leaderboard-item {
                padding: 8px;
                margin-bottom: 6px;
            }

            .leaderboard-avatar {
                width: 32px;
                height: 32px;
                font-size: 0.8rem;
            }

            .leaderboard-rank {
                width: 24px;
                height: 24px;
                font-size: 0.75rem;
            }

            .leaderboard-name {
                font-size: 0.9rem;
            }

            .leaderboard-class {
                font-size: 0.75rem;
            }

            .leaderboard-points {
                font-size: 0.8rem;
                top: 6px;
                right: 8px;
            }

            .dataTables_wrapper .dataTables_filter {
                text-align: left;
                margin-bottom: 10px;
            }

            .filter-section {
                padding: 10px;
            }

            .point-number {
                font-size: 2rem;
            }

            .student-avatar {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>
    <?php include '../src/template/sidebar.php' ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">

        <?php include '../src/template/navbar.php' ?>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <h2 class="mb-4">Dashboard 
                <?php if ($_SESSION['role'] === 'siswa'): ?>
                    - Siswa
                <?php elseif ($_SESSION['role'] === 'guru'): ?>
                    - Guru
                <?php else: ?>
                    - Administrator
                <?php endif; ?>
            </h2>

            <!-- DASHBOARD SISWA -->
            <?php if ($_SESSION['role'] === 'siswa'): ?>
                
                <!-- Student Profile -->
                <div class="row">
                    <div class="col-12 col-md-4">
                        <div class="card student-profile">
                            <div class="student-avatar">
                                <?php echo getInitials($siswaData['nama_lengkap']); ?>
                            </div>
                            <div class="student-name"><?php echo htmlspecialchars($siswaData['nama_lengkap']); ?></div>
                            <div class="student-class"><?php echo htmlspecialchars($siswaData['nama_kelas']); ?></div>
                            <div class="student-nis">NIS: <?php echo htmlspecialchars($siswaData['nis']); ?></div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="card point-display">
                            <div class="point-number"><?php echo $sisaPoint; ?></div>
                            <div class="point-label">Sisa Point</div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="card risk-level">
                            <?php 
                            $riskInfo = getRiskLevel($sisaPoint);
                            ?>
                            <div class="risk-icon <?php echo $riskInfo['class']; ?>">
                                <i class="fas <?php echo $riskInfo['icon']; ?>"></i>
                            </div>
                            <div class="risk-text <?php echo $riskInfo['class']; ?>">
                                <?php echo $riskInfo['level']; ?>
                            </div>
                            <div class="text-muted mt-2">Status Perilaku</div>
                        </div>
                    </div>
                </div>

                <!-- Pelanggaran Siswa -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Riwayat Pelanggaran Saya</h5>
                                <span class="badge bg-light text-dark">Total Point: <?php echo $totalPointSiswa; ?></span>
                            </div>
                            <div class="card-body">
                                <?php if ($resultPelanggaranSiswa->num_rows > 0): ?>
                                    <div class="table-responsive">
                                        <table id="pelanggaranSiswaTable" class="table table-hover table-striped responsive nowrap" style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>Jenis Pelanggaran</th>
                                                    <th>Point</th>
                                                    <th>Tanggal</th>
                                                    <th>Keterangan</th>
                                                    <th>Dilaporkan Oleh</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($row = $resultPelanggaranSiswa->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($row['nama_pelanggaran']); ?></td>
                                                        <td>
                                                            <span class="badge-point <?php echo getPointBadgeClass($row['point']); ?>">
                                                                <i class="fas <?php echo getPointIcon($row['point']); ?>"></i>
                                                                <?php echo $row['point']; ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo date('d M Y', strtotime($row['tgl'])); ?></td>
                                                        <td><?php echo htmlspecialchars($row['keterangan'] ?: '-'); ?></td>
                                                        <td><?php echo htmlspecialchars($row['nama_guru']); ?></td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                                        <h5>Tidak Ada Pelanggaran</h5>
                                        <p class="text-muted">Anda tidak memiliki riwayat pelanggaran. Pertahankan!</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            <!-- DASHBOARD ADMIN/GURU -->
            <?php else: ?>

                <!-- Filter Section -->
                <div class="filter-section">
                    <div class="row align-items-end">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <div class="filter-label">Filter berdasarkan Kelas</div>
                            <select id="kelasFilter" class="form-select">
                                <option value="">Semua Kelas</option>
                                <?php 
                                if ($resultKelas->num_rows > 0):
                                    while ($row = $resultKelas->fetch_assoc()):
                                        $selected = (!empty($kelasFilter) && $kelasFilter == $row['id']) ? 'selected' : '';
                                ?>
                                    <option value="<?php echo $row['id']; ?>" <?php echo $selected; ?>>
                                        <?php echo htmlspecialchars($row['nama_kelas']); ?>
                                    </option>
                                <?php 
                                    endwhile;
                                endif;
                                ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button id="resetFilter" class="btn btn-outline-secondary w-100">Reset Filter</button>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="card stats-card h-100">
                            <div class="stats-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stats-number"><?php echo number_format($totalSiswa, 0, ',', '.'); ?></div>
                            <div class="stats-label">Total Siswa</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card stats-card h-100">
                            <div class="stats-icon">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="stats-number"><?php echo number_format($pelanggaranHariIni, 0, ',', '.'); ?></div>
                            <div class="stats-label">Pelanggaran Hari Ini</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card stats-card h-100">
                            <div class="stats-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="stats-number"><?php echo number_format($pelanggaranBulanIni, 0, ',', '.'); ?></div>
                            <div class="stats-label">Pelanggaran Bulan Ini</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card stats-card h-100">
                            <div class="stats-icon">
                                <i class="fas fa-list"></i>
                            </div>
                            <div class="stats-number"><?php echo number_format($totalJenisPelanggaran, 0, ',', '.'); ?></div>
                            <div class="stats-label">Jenis Pelanggaran</div>
                        </div>
                    </div>
                </div>

                <!-- Recent Violations -->
                <div class="row mt-4 g-3">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Pelanggaran Terbaru</h5>
                                <span class="badge bg-light text-dark">Update <?php echo date('d M Y'); ?></span>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="pelanggaranTable" class="table table-hover table-striped responsive nowrap" style="width:100%">
                                        <thead>
                                            <tr>
                                                <th>Nama Siswa</th>
                                                <th>Kelas</th>
                                                <th>Jenis Pelanggaran</th>
                                                <th>Point</th>
                                                <th>Tanggal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($resultPelanggaranTerbaru->num_rows > 0): ?>
                                                <?php while ($row = $resultPelanggaranTerbaru->fetch_assoc()): ?>
                                                    <tr data-keterangan="<?php echo htmlspecialchars($row['keterangan']); ?>" data-guru="<?php echo htmlspecialchars($row['nama_guru']); ?>">
                                                        <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                                                        <td><?php echo htmlspecialchars($row['nama_kelas']); ?></td>
                                                        <td><?php echo htmlspecialchars($row['nama_pelanggaran']); ?></td>
                                                        <td>
                                                            <span class="badge-point <?php echo getPointBadgeClass($row['point']); ?>">
                                                                <i class="fas <?php echo getPointIcon($row['point']); ?>"></i>
                                                                <?php echo $row['point']; ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo date('d M Y', strtotime($row['tgl'])); ?></td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="5" class="text-center">Tidak ada data pelanggaran</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="d-flex justify-content-between mt-3">
                                    <a href="siswa.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                                    <button id="exportData" class="btn btn-sm btn-success">Export Data</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Leaderboard -->
                <div class="row g-3">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Leaderboard Pelanggaran</h5>
                            </div>
                            <div class="card-body">
                                <ul class="leaderboard">
                                    <?php if ($resultLeaderboard->num_rows > 0): ?>
                                        <?php $rank = 1; ?>
                                        <?php while ($row = $resultLeaderboard->fetch_assoc()): ?>
                                            <li class="leaderboard-item">
                                                <div class="leaderboard-rank <?php echo $rank <= 3 ? 'rank-'.$rank : 'rank-other'; ?>"><?php echo $rank; ?></div>
                                                <div class="leaderboard-avatar"><?php echo getInitials($row['nama_lengkap']); ?></div>
                                                <div class="leaderboard-info">
                                                    <div class="leaderboard-name"><?php echo htmlspecialchars($row['nama_lengkap']); ?></div>
                                                    <div class="leaderboard-class"><?php echo htmlspecialchars($row['nama_kelas']); ?></div>
                                                </div>
                                                <div class="leaderboard-points"><?php echo $row['total_point']; ?> pts</div>
                                            </li>
                                            <?php $rank++; ?>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <li class="leaderboard-item">
                                            <div class="text-center w-100">Tidak ada data leaderboard</div>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Violation Types -->
                <div class="row mt-4 g-3">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Statistik Jenis Pelanggaran</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-12 col-md-7">
                                        <canvas id="violationChart" height="200"></canvas>
                                    </div>
                                    <div class="col-12 col-md-5">
                                        <div class="mt-3">
                                            <?php 
                                            // Ambil total pelanggaran untuk perhitungan persentase
                                            $totalPelanggaran = 0;
                                            $statistikData = [];
                                            
                                            if ($resultStatistikPelanggaran->num_rows > 0) {
                                                while ($row = $resultStatistikPelanggaran->fetch_assoc()) {
                                                    $statistikData[] = $row;
                                                    $totalPelanggaran += $row['jumlah'];
                                                }
                                            }
                                            
                                            // Warna untuk progress bar
                                            $progressColors = ['bg-success', 'bg-info', 'bg-warning', 'bg-danger', 'bg-secondary'];
                                            $colorIndex = 0;
                                            
                                            foreach ($statistikData as $statistik):
                                                $persentase = $totalPelanggaran > 0 ? ($statistik['jumlah'] / $totalPelanggaran) * 100 : 0;
                                            ?>
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span><?php echo htmlspecialchars($statistik['nama_pelanggaran']); ?></span>
                                                    <strong><?php echo $statistik['jumlah']; ?> kasus</strong>
                                                </div>
                                                <div class="progress mb-3">
                                                    <div class="progress-bar <?php echo $progressColors[$colorIndex % count($progressColors)]; ?>" 
                                                         role="progressbar" 
                                                         style="width: <?php echo $persentase; ?>%"
                                                         aria-valuenow="<?php echo $persentase; ?>" 
                                                         aria-valuemin="0" 
                                                         aria-valuemax="100">
                                                    </div>
                                                </div>
                                                <?php $colorIndex++; ?>
                                            <?php endforeach; ?>
                                            
                                            <?php if (empty($statistikData)): ?>
                                                <div class="text-center">Tidak ada data statistik</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php endif; ?>

        </div>
    </div>

    <!-- Modal for violation details -->
    <div class="modal fade" id="violationDetailModal" tabindex="-1" aria-labelledby="violationDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="violationDetailModalLabel">Detail Pelanggaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <strong>Keterangan:</strong>
                        <p id="modalKeterangan" class="mt-2"></p>
                    </div>
                    <div class="mb-3">
                        <strong>Dilaporkan oleh:</strong>
                        <p id="modalGuru" class="mt-2"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <?php include '../src/template/footers.php' ?>

    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <!-- DataTables Responsive -->
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
    
    <!-- SweetAlert JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.min.js"></script>

    <script>
        $(document).ready(function() {
            <?php if ($_SESSION['role'] === 'siswa'): ?>
                // Inisialisasi DataTables untuk siswa
                var tableSiswa = $('#pelanggaranSiswaTable').DataTable({
                    paging: true,
                    searching: true,
                    ordering: true,
                    info: true,
                    lengthMenu: [5, 10, 25, 50],
                    responsive: {
                        details: {
                            display: $.fn.dataTable.Responsive.display.childTable,
                            type: 'column',
                            target: 'td',
                            renderer: function(api, rowIdx, columns) {
                                var data = $('<table class="table table-bordered mb-0 childTable"/>');
                                $.each(columns, function(i, col) {
                                    if (col.hidden) {
                                        $('<tr/>')
                                            .append('<th>' + col.title + '</th>')
                                            .append('<td>' + col.data + '</td>')
                                            .appendTo(data);
                                    }
                                });
                                return data.children().length ? data : false;
                            }
                        }
                    },
                    columnDefs: [
                        {
                            responsivePriority: 1,
                            targets: 0
                        }, // Jenis Pelanggaran
                        {
                            responsivePriority: 2,
                            targets: 1
                        }, // Point
                        {
                            responsivePriority: 3,
                            targets: 2
                        }, // Tanggal
                        {
                            responsivePriority: 4,
                            targets: 3
                        }, // Keterangan
                        {
                            responsivePriority: 5,
                            targets: 4
                        } // Dilaporkan Oleh
                    ],
                    order: [
                        [2, 'desc'] // Urutkan berdasarkan tanggal terbaru
                    ],
                    language: {
                        sProcessing: "Sedang memproses...",
                        sLengthMenu: "Tampilkan _MENU_ data",
                        sZeroRecords: "Tidak ditemukan data yang sesuai",
                        sInfo: "Tampilkan _START_ sampai _END_ dari _TOTAL_ data",
                        sInfoEmpty: "Tampilkan 0 sampai 0 dari 0 data",
                        sInfoFiltered: "(disaring dari _MAX_ data keseluruhan)",
                        sSearch: "Cari:",
                        oPaginate: {
                            sFirst: "Pertama",
                            sPrevious: "<-",
                            sNext: "->",
                            sLast: "Terakhir"
                        }
                    }
                });

            <?php else: ?>
                // Inisialisasi Select2
                $('#kelasFilter').select2({
                    placeholder: "Pilih kelas",
                    allowClear: true
                });

                // Inisialisasi DataTables untuk admin/guru
                var table = $('#pelanggaranTable').DataTable({
                    paging: true,
                    searching: true,
                    ordering: true,
                    info: true,
                    lengthMenu: [5, 10, 25, 50],
                    responsive: {
                        details: {
                            display: $.fn.dataTable.Responsive.display.childTable,
                            type: 'column',
                            target: 'td',
                            renderer: function(api, rowIdx, columns) {
                                var data = $('<table class="table table-bordered mb-0 childTable"/>');
                                $.each(columns, function(i, col) {
                                    if (col.hidden) {
                                        $('<tr/>')
                                            .append('<th>' + col.title + '</th>')
                                            .append('<td>' + col.data + '</td>')
                                            .appendTo(data);
                                    }
                                });
                                return data.children().length ? data : false;
                            }
                        }
                    },
                    columnDefs: [
                        {
                            responsivePriority: 1,
                            targets: 0
                        }, // Nama Siswa
                        {
                            responsivePriority: 2,
                            targets: 1
                        }, // Kelas
                        {
                            responsivePriority: 3,
                            targets: 2
                        }, // Jenis Pelanggaran
                        {
                            responsivePriority: 4,
                            targets: 3
                        }, // Point
                        {
                            responsivePriority: 5,
                            targets: 4
                        } // Tanggal
                    ],
                    order: [
                        [4, 'desc'] // Urutkan berdasarkan tanggal terbaru
                    ],
                    language: {
                        sProcessing: "Sedang memproses...",
                        sLengthMenu: "Tampilkan _MENU_ data",
                        sZeroRecords: "Tidak ditemukan data yang sesuai",
                        sInfo: "Tampilkan _START_ sampai _END_ dari _TOTAL_ data",
                        sInfoEmpty: "Tampilkan 0 sampai 0 dari 0 data",
                        sInfoFiltered: "(disaring dari _MAX_ data keseluruhan)",
                        sSearch: "Cari:",
                        oPaginate: {
                            sFirst: "Pertama",
                            sPrevious: "<-",
                            sNext: "->",
                            sLast: "Terakhir"
                        }
                    }
                });

                // Event handler untuk menampilkan detail pelanggaran
                $('#pelanggaranTable tbody').on('click', 'tr', function() {
                    var keterangan = $(this).data('keterangan');
                    var guru = $(this).data('guru');
                    
                    if (keterangan || guru) {
                        $('#modalKeterangan').text(keterangan || 'Tidak ada keterangan');
                        $('#modalGuru').text(guru || 'Tidak diketahui');
                        $('#violationDetailModal').modal('show');
                    }
                });

                // Filter berdasarkan kelas
                $('#kelasFilter').on('change', function() {
                    var kelasId = $(this).val();
                    if (kelasId) {
                        window.location.href = '?kelas=' + kelasId;
                    } else {
                        window.location.href = '?';
                    }
                });

                // Reset filter
                $('#resetFilter').on('click', function() {
                    $('#kelasFilter').val(null).trigger('change');
                    window.location.href = '?';
                });

                // Export data
                $('#exportData').off('click').on('click', function() {
                    var kelasId = $('#kelasFilter').val() || '';
                    var params = kelasId ? '?kelas=' + encodeURIComponent(kelasId) : '';
                    // file export berada di src/config
                    window.location.href = '../src/config/export_excel.php' + params;
                });
            <?php endif; ?>
        });

        // Chart.js untuk grafik pelanggaran
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($_SESSION['role'] !== 'siswa'): ?>
                const ctx = document.getElementById('violationChart').getContext('2d');
                
                const chartLabels = <?php echo json_encode(array_column($statistikData, 'nama_pelanggaran')); ?>;
                const chartData = <?php echo json_encode(array_column($statistikData, 'jumlah')); ?>;
                
                if (chartLabels.length > 0 && chartData.length > 0) {
                    const violationChart = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: chartLabels,
                            datasets: [{
                                label: 'Jumlah Pelanggaran',
                                data: chartData,
                                backgroundColor: [
                                    'rgba(75, 192, 192, 0.7)',
                                    'rgba(54, 162, 235, 0.7)',
                                    'rgba(255, 206, 86, 0.7)',
                                    'rgba(255, 99, 132, 0.7)',
                                    'rgba(153, 102, 255, 0.7)'
                                ],
                                borderColor: [
                                    'rgba(75, 192, 192, 1)',
                                    'rgba(54, 162, 235, 1)',
                                    'rgba(255, 206, 86, 1)',
                                    'rgba(255, 99, 132, 1)',
                                    'rgba(153, 102, 255, 1)'
                                ],
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            }
                        }
                    });
                } else {
                    // Jika tidak ada data, tampilkan pesan
                    ctx.font = '16px Arial';
                    ctx.fillStyle = '#6c757d';
                    ctx.textAlign = 'center';
                    ctx.fillText('Tidak ada data untuk ditampilkan', ctx.canvas.width / 2, ctx.canvas.height / 2);
                }
            <?php endif; ?>
        });
    </script>

</body>

</html>