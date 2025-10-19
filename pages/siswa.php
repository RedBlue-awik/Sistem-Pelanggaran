<?php
session_start();
require '../src/functions.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Cek akses untuk siswa - hanya bisa melihat, tidak bisa edit/tambah/hapus
$isSiswa = ($_SESSION['role'] === 'siswa');

// Handle request untuk mendapatkan data siswa
if (isset($_GET['get_siswa_data'])) {
    $siswa_id = $_GET['get_siswa_data'];
    getSiswaDataForEdit($siswa_id);
}

// Handle request untuk mendapatkan riwayat pelanggaran
if (isset($_GET['get_riwayat_pelanggaran'])) {
    $siswa_id = $_GET['get_riwayat_pelanggaran'];
    getRiwayatPelanggaranJSON($siswa_id);
}

// Handle request untuk mendapatkan data user siswa
if (isset($_GET['get_user_siswa'])) {
    $siswa_id = $_GET['get_user_siswa'];
    getUserSiswaData($siswa_id);
}

// Handle request untuk menambah pelanggaran - HANYA ADMIN/GURU
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'tambah_pelanggaran') {
    if ($isSiswa) {
        $_SESSION['error'] = "Anda tidak memiliki akses untuk menambah pelanggaran.";
        header("Location: siswa.php");
        exit();
    }
    
    $data = [
        'siswa_id' => $_POST['siswa_id'],
        'jenis_id' => $_POST['jenis_id'],
        'keterangan' => $_POST['keterangan']
    ];

    $result = prosesTambahPelanggaran($data);

    if ($result['status'] === 'success') {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }

    header("Location: siswa.php");
    exit();
}

// Handle request untuk edit akun siswa - HANYA ADMIN/GURU
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'edit_akun_siswa') {
    if ($isSiswa) {
        $_SESSION['error'] = "Anda tidak memiliki akses untuk mengedit akun siswa.";
        header("Location: siswa.php");
        exit();
    }
    
    $data = [
        'user_id' => $_POST['user_id'],
        'username' => $_POST['username'],
        'password' => $_POST['password'],
        'siswa_id' => $_POST['siswa_id']
    ];

    $result = editAkunSiswa($data);

    if ($result['status'] === 'success') {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }

    header("Location: siswa.php");
    exit();
}

// Handle request untuk tambah siswa - HANYA ADMIN/GURU
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'tambah_siswa') {
    if ($isSiswa) {
        $_SESSION['error'] = "Anda tidak memiliki akses untuk menambah siswa.";
        header("Location: siswa.php");
        exit();
    }
    
    $data = [
        'nis' => $_POST['nis'],
        'nama_lengkap' => $_POST['nama_lengkap'],
        'jenis_kelamin' => $_POST['jenis_kelamin'],
        'kelas_id' => $_POST['kelas_id'],
        'username' => $_POST['username'],
        'password' => $_POST['password']
    ];
    
    $result = prosesTambahSiswa($data);
    
    if ($result['status'] === 'success') {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }
    
    header("Location: siswa.php");
    exit();
}

// Handle request untuk edit siswa - HANYA ADMIN/GURU
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'edit_siswa') {
    if ($isSiswa) {
        $_SESSION['error'] = "Anda tidak memiliki akses untuk mengedit data siswa.";
        header("Location: siswa.php");
        exit();
    }
    
    $data = [
        'id' => $_POST['id'],
        'nis' => $_POST['nis'],
        'nama_lengkap' => $_POST['nama_lengkap'],
        'jenis_kelamin' => $_POST['jenis_kelamin'],
        'kelas_id' => $_POST['kelas_id']
    ];
    
    $result = prosesEditSiswa($data);
    
    if ($result['status'] === 'success') {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }
    
    header("Location: siswa.php");
    exit();
}

// Handle request untuk hapus siswa - HANYA ADMIN/GURU
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'hapus_siswa') {
    if ($isSiswa) {
        $_SESSION['error'] = "Anda tidak memiliki akses untuk menghapus siswa.";
        header("Location: siswa.php");
        exit();
    }
    
    $id = $_POST['id'];
    $result = prosesHapusSiswa($id);
    
    if ($result['status'] === 'success') {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }
    
    header("Location: siswa.php");
    exit();
}

// Ambil semua data siswa untuk ditampilkan di tabel
$siswaData = getAllSiswa();

// Ambil data unik untuk filter kelas
$conn = connectDB();
$queryKelas = "SELECT DISTINCT tingkat FROM kelas ORDER BY tingkat ASC";
$resultKelas = $conn->query($queryKelas);
$kelasOptions = [];
if ($resultKelas->num_rows > 0) {
    while ($row = $resultKelas->fetch_assoc()) {
        $kelasOptions[] = $row['tingkat'];
    }
}

// Ambil data unik untuk filter jurusan
$queryJurusan = "SELECT DISTINCT jurusan FROM kelas ORDER BY jurusan ASC";
$resultJurusan = $conn->query($queryJurusan);
$jurusanOptions = [];
if ($resultJurusan->num_rows > 0) {
    while ($row = $resultJurusan->fetch_assoc()) {
        $jurusanOptions[] = $row['jurusan'];
    }
}

// Ambil data jenis pelanggaran untuk dropdown
$jenisPelanggaranData = getAllJenisPelanggaran();
$conn->close();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <?php require '../src/template/headers.php' ?>
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
    <!-- SweetAlert CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

        .badge-point {
            color: white !important;
            font-size: 0.875rem !important;
            padding: 5px 8px !important;
            border-radius: 10px;
            min-width: 5px;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            margin-bottom: 5px;
        }

        .badge-point-hijau {
            background-color: #28a745 !important;
        }

        .badge-point-biru {
            background-color: #007bff !important;
        }

        .badge-point-kuning {
            background-color: #ffc107 !important;
            color: #212529 !important;
        }

        .badge-point-orange {
            background-color: #fd7e14 !important;
            color: white !important;
        }

        .badge-point-merah {
            background-color: #dc3545 !important;
        }

        .search-box {
            max-width: 300px;
        }

        .category-badge {
            font-size: 0.8rem;
            padding: 0.35em 0.65em;
            color: white !important;
        }

        .violation-category {
            font-weight: 600;
            color: var(--primary);
            margin-top: 1.5rem;
            margin-bottom: 0.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--accent);
        }

        .pagination {
            margin-bottom: 0;
        }

        .childTable th,td {
            padding: 5px 5px !important;
            vertical-align: middle !important;
        }

        .childTable th {
            background-color: transparent !important;
        }

        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            margin-top: 22px;
            margin-bottom: 15px;
            margin-left: 12px;
            margin-right: 12px;
        }

        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            padding: 8px 18px;
            border-radius: 4px;
            border: 1px solid #ddd;
            font-size: 1rem;
        }

        .table-striped>tbody>tr:nth-of-type(odd) {
            background-color: #f8f9fa !important;
        }

        .table-hover>tbody>tr:hover {
            background-color: #e9ecef !important;
        }

        /* Perbaikan untuk tombol aksi */
        .btn-info,
        .btn-warning,
        .btn-danger,
        .btn-secondary {
            opacity: 1 !important;
            background-color: inherit !important;
            border-color: inherit !important;
            color: inherit !important;
            transition: all 0.2s ease-in-out !important;
        }

        .btn-info {
            background-color: #17a2b8 !important;
            border-color: #17a2b8 !important;
            color: white !important;
        }

        .btn-info:hover {
            background-color: #138496 !important;
            border-color: #117a8b !important;
            color: white !important;
        }

        .btn-warning {
            background-color: #ffc107 !important;
            border-color: #ffc107 !important;
            color: #212529 !important;
        }

        .btn-warning:hover {
            background-color: #e0a800 !important;
            border-color: #d39e00 !important;
            color: #212529 !important;
        }

        .btn-danger {
            background-color: #dc3545 !important;
            border-color: #dc3545 !important;
            color: white !important;
        }

        .btn-danger:hover {
            background-color: #c82333 !important;
            border-color: #bd2130 !important;
            color: white !important;
        }

        .btn-secondary {
            background-color: #6c757d !important;
            border-color: #6c757d !important;
            color: white !important;
        }

        .btn-secondary:hover {
            background-color: #5a6268 !important;
            border-color: #545b62 !important;
            color: white !important;
        }

        /* Style khusus untuk mode responsive DataTables */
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
        .childTable .btn-info,
        .childTable .btn-warning,
        .childTable .btn-danger,
        .childTable .btn-secondary {
            margin: 2px !important;
            padding: 0.25rem 0.5rem !important;
            font-size: 0.875rem !important;
            line-height: 1.5 !important;
            border-radius: 0.2rem !important;
            display: inline-block !important;
        }

        /* Pastikan tidak ada efek transparansi saat fokus */
        .btn-info:focus,
        .btn-warning:focus,
        .btn-danger:focus,
        .btn-secondary:focus,
        .btn-info:active,
        .btn-warning:active,
        .btn-danger:active,
        .btn-secondary:active {
            box-shadow: none !important;
            opacity: 1 !important;
        }

        /* Style untuk badge point di child row */
        .childTable .badge-point {
            font-size: 0.875rem !important;
            margin: 0 !important;
            display: inline-block !important;
        }

        .childTable .badge-point-merah {
            background-color: #dc3545 !important;
        }

        .childTable .badge-point-kuning {
            background-color: #ffc107 !important;
            color: #212529 !important;
        }

        .childTable .badge-point-hijau {
            background-color: #28a745 !important;
        }

        .childTable .badge-point-orange {
            background-color: #fd7e14 !important;
            color: white !important;
        }

        /* Style untuk badge kategori di child row */
        .childTable .category-badge {
            margin: 0 !important;
            display: inline-block !important;
        }

        /* PERBAIKAN: Style untuk password visibility toggle */
        .password-toggle {
            position: relative;
            display: block;
        }

        .password-toggle input {
            padding-right: 45px;
            width: 100%;
        }

        .password-toggle .toggle-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6c757d;
            z-index: 5;
            background: white;
            padding: 8px;
            border-radius: 4px;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .password-toggle .toggle-icon:hover {
            color: #495057;
            background: #f8f9fa;
        }

        /* Pastikan input tidak tertutup */
        .password-toggle input:focus {
            z-index: 2;
        }

        /* Style untuk auto-hide alerts */
        .alert {
            transition: all 0.5s ease-in-out;
        }

        .alert.fade-out {
            opacity: 0;
            transform: translateY(-20px);
            margin-bottom: 0;
            padding-top: 0;
            padding-bottom: 0;
            height: 0;
            overflow: hidden;
        }

        /* Style untuk disabled buttons */
        .btn-disabled {
            opacity: 0.5 !important;
            cursor: not-allowed !important;
        }

        .access-denied {
            background-color: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            margin: 2rem 0;
        }

        .access-denied i {
            font-size: 3rem;
            color: #6c757d;
            margin-bottom: 1rem;
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-md-block">
        <?php require '../src/template/sidebar.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar -->
        <?php require '../src/template/navbar.php'; ?>

        <!-- Data Siswa Content -->
        <div class="data-siswa-content my-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Data Siswa</h2>
                <?php if (!$isSiswa): ?>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahSiswaModal">
                        <i class="fas fa-plus"></i> Tambah Siswa
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <!-- Notifikasi -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert" data-auto-dismiss="3000">
                    <?php echo $_SESSION['success']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert" data-auto-dismiss="3000">
                    <?php echo $_SESSION['error']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Filter dan Pencarian -->
            <div class="card mb-4" style="margin-top: 2rem;">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <select class="form-select" id="filterKelas">
                                <option value="">Semua Kelas</option>
                                <?php foreach ($kelasOptions as $kelas): ?>
                                    <option value="<?php echo $kelas; ?>">Kelas <?php echo $kelas; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="filterJurusan">
                                <option value="">Semua Jurusan</option>
                                <?php foreach ($jurusanOptions as $jurusan): ?>
                                    <option value="<?php echo $jurusan; ?>"><?php echo $jurusan; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="filterJK">
                                <option value="">Semua Jenis Kelamin</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="filterStatus">
                                <option value="">Semua Status</option>
                                <option value="Sangat Baik">Sangat Baik</option>
                                <option value="Baik">Baik</option>
                                <option value="Cukup">Cukup</option>
                                <option value="Kurang">Kurang</option>
                                <option value="Sangat Kurang">Sangat Kurang</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Data Siswa -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Daftar Siswa</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="siswaTable" class="table table-hover table-striped nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th class="nowrap">No</th>
                                    <th class="nowrap">NIS</th>
                                    <th class="nowrap">Nama Siswa</th>
                                    <th class="nowrap">Kelas</th>
                                    <th class="nowrap">Jurusan</th>
                                    <th class="nowrap">Jenis Kelamin</th>
                                    <th class="nowrap">Poin</th>
                                    <th class="nowrap">Status</th>
                                    <?php if (!$isSiswa): ?>
                                    <th class="nowrap">Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($siswaData)): ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($siswaData as $row): ?>
                                        <tr>
                                            <td class="nowrap"><?php echo $no++; ?></td>
                                            <td class="nowrap"><?php echo $row['nis']; ?></td>
                                            <td class="nowrap"><?php echo $row['nama_lengkap']; ?></td>
                                            <td class="nowrap"><?php echo $row['tingkat']; ?></td>
                                            <td class="nowrap"><?php echo $row['jurusan']; ?></td>
                                            <td class="nowrap"><?php echo getJenisKelamin($row['jenis_kelamin']); ?></td>
                                            <td class="nowrap">
                                                <span class="badge-point <?php echo $row['status_class']; ?>">
                                                    <?php echo $row['sisa_poin']; ?> Poin
                                                </span>
                                            </td>
                                            <td class="nowrap">
                                                <?php echo $row['status_text']; ?>
                                            </td>
                                            <?php if (!$isSiswa): ?>
                                            <td class="nowrap action-buttons">
                                                <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#detailSiswaModal" data-id="<?php echo $row['id']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editSiswaModal" data-id="<?php echo $row['id']; ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#tambahPelanggaranModal" data-siswa-id="<?php echo $row['id']; ?>" data-siswa-name="<?php echo $row['nama_lengkap']; ?>">
                                                    <i class="fas fa-exclamation-triangle"></i>
                                                </button>
                                                <button class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#editAkunSiswaModal" data-id="<?php echo $row['id']; ?>">
                                                    <i class="fas fa-user-cog"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#hapusSiswaModal" data-id="<?php echo $row['id']; ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="<?php echo $isSiswa ? '8' : '9'; ?>" class="text-center">Tidak ada data siswa</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Siswa - HANYA UNTUK ADMIN/GURU -->
    <?php if (!$isSiswa): ?>
    <div class="modal fade" id="tambahSiswaModal" tabindex="-1" aria-labelledby="tambahSiswaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tambahSiswaModalLabel">Tambah Data Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="formTambahSiswa" method="post" action="siswa.php">
                        <input type="hidden" name="action" value="tambah_siswa">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nis" class="form-label">NIS</label>
                                <input type="text" class="form-control" id="nis" name="nis" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="nama" class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" id="nama" name="nama_lengkap" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="kelas" class="form-label">Kelas</label>
                                <select class="form-select" id="kelas" name="kelas_id" required>
                                    <option value="">Pilih Kelas</option>
                                    <?php
                                    $kelasData = getAllKelas();
                                    foreach ($kelasData as $kelas):
                                    ?>
                                        <option value="<?php echo $kelas['id']; ?>"><?php echo $kelas['nama_kelas']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="jenisKelamin" class="form-label">Jenis Kelamin</label>
                                <select class="form-select" id="jenisKelamin" name="jenis_kelamin" required>
                                    <option value="">Pilih Jenis Kelamin</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <h6 class="mb-3">Akun Login Siswa</h6>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                                <small class="text-muted">Username yang akan digunakan untuk login</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="password-toggle">
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <span class="toggle-icon"><i class="fas fa-eye"></i></span>
                                </div>
                                <small class="text-muted">Password yang akan digunakan untuk login</small>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="formTambahSiswa" class="btn btn-primary">Simpan</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal Edit Siswa - HANYA UNTUK ADMIN/GURU -->
    <?php if (!$isSiswa): ?>
    <div class="modal fade" id="editSiswaModal" tabindex="-1" aria-labelledby="editSiswaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editSiswaModalLabel">Edit Data Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>NIS:</strong> <span id="editInfoNis"></span> |
                        <strong>Kelas:</strong> <span id="editInfoKelas"></span>
                    </div>

                    <div class="card mb-3">
                        <div class="card-body">
                            <h6 class="card-title">Statistik Pelanggaran</h6>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge-point" id="editSisaPoinBadge">
                                        Poin: <span id="editSisaPoin">0</span>
                                    </span>
                                    <div class="level-risk mt-2" id="editLevelRisk">Tidak Ada</div>
                                    <small class="text-muted">Total Pelanggaran: <span id="editTotalPelanggaran">0</span> Poin</small>
                                </div>
                                <div>
                                    <a href="#" id="editTambahPelanggaranLink" class="btn btn-sm btn-danger">
                                        <i class="fas fa-plus"></i> Tambah Pelanggaran
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <form id="formEditSiswa" method="post" action="siswa.php">
                        <input type="hidden" name="action" value="edit_siswa">
                        <input type="hidden" id="edit_id" name="id">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_nis" class="form-label">NIS</label>
                                <input type="text" class="form-control" id="edit_nis" name="nis" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_nama" class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" id="edit_nama" name="nama_lengkap" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="edit_kelas" class="form-label">Kelas</label>
                                <select class="form-select" id="edit_kelas" name="kelas_id" required>
                                    <option value="">Pilih Kelas</option>
                                    <?php
                                    $kelasData = getAllKelas();
                                    foreach ($kelasData as $kelas):
                                    ?>
                                        <option value="<?php echo $kelas['id']; ?>"><?php echo $kelas['nama_kelas']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="edit_jenisKelamin" class="form-label">Jenis Kelamin</label>
                                <select class="form-select" id="edit_jenisKelamin" name="jenis_kelamin" required>
                                    <option value="">Pilih Jenis Kelamin</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="formEditSiswa" class="btn btn-primary">Update</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal Edit Akun Siswa - HANYA UNTUK ADMIN/GURU -->
    <?php if (!$isSiswa): ?>
    <div class="modal fade" id="editAkunSiswaModal" tabindex="-1" aria-labelledby="editAkunSiswaModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editAkunSiswaModalLabel">Edit Akun Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Siswa:</strong> <span id="editAkunNamaSiswa"></span> |
                        <strong>NIS:</strong> <span id="editAkunNis"></span>
                    </div>

                    <form id="formEditAkunSiswa" method="post" action="siswa.php">
                        <input type="hidden" name="action" value="edit_akun_siswa">
                        <input type="hidden" id="edit_user_id" name="user_id">
                        <input type="hidden" id="edit_siswa_id" name="siswa_id">
                        
                        <div class="mb-3">
                            <label for="edit_username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="edit_username" name="username" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_password" class="form-label">Password <small class="text-muted">(Kosongkan jika tidak ingin mengubah password)</small></label>
                            <div class="password-toggle">
                                <input type="password" class="form-control" id="edit_password" name="password">
                                <span class="toggle-icon"><i class="fas fa-eye"></i></span>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="formEditAkunSiswa" class="btn btn-primary">Update</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal Hapus Siswa - HANYA UNTUK ADMIN/GURU -->
    <?php if (!$isSiswa): ?>
    <div class="modal fade" id="hapusSiswaModal" tabindex="-1" aria-labelledby="hapusSiswaModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="hapusSiswaModalLabel">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus data siswa ini?</p>
                    <p class="text-danger"><small>Data akan dihapus permanen termasuk akun login dan riwayat pelanggaran.</small></p>
                    <form id="formHapusSiswa" method="post" action="siswa.php">
                        <input type="hidden" name="action" value="hapus_siswa">
                        <input type="hidden" id="hapus_id" name="id">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="formHapusSiswa" class="btn btn-danger">Hapus Permanen</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal Tambah Pelanggaran - HANYA UNTUK ADMIN/GURU -->
    <?php if (!$isSiswa): ?>
    <div class="modal fade" id="tambahPelanggaranModal" tabindex="-1" aria-labelledby="tambahPelanggaranModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tambahPelanggaranModalLabel">Tambah Pelanggaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="formTambahPelanggaran" method="post" action="siswa.php">
                        <input type="hidden" name="action" value="tambah_pelanggaran">
                        <input type="hidden" id="siswa_id" name="siswa_id">

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Siswa:</strong> <span id="nama_siswa"></span> |
                            <strong>NIS:</strong> <span id="nis_siswa"></span>
                        </div>

                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="jenis_id" class="form-label">Jenis Pelanggaran</label>
                                <select class="form-select" id="jenis_id" name="jenis_id" required>
                                    <option value="">Pilih Jenis Pelanggaran</option>
                                    <?php foreach ($jenisPelanggaranData as $jenis): ?>
                                        <option value="<?php echo $jenis['id']; ?>" data-point="<?php echo $jenis['point']; ?>">
                                            <?php echo $jenis['nama_pelanggaran']; ?> (Poin: <?php echo $jenis['point']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="keterangan" class="form-label">Keterangan</label>
                                <textarea class="form-control" id="keterangan" name="keterangan" rows="3"></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="formTambahPelanggaran" class="btn btn-primary">Simpan</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal Detail Siswa - TERSEDIA UNTUK SEMUA ROLE -->
    <div class="modal fade" id="detailSiswaModal" tabindex="-1" aria-labelledby="detailSiswaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detailSiswaModalLabel">Detail Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="30%"><strong>NIS</strong></td>
                                    <td width="70%">: <span id="detail_nis"></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Nama Lengkap</strong></td>
                                    <td>: <span id="detail_nama"></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Kelas</strong></td>
                                    <td>: <span id="detail_kelas"></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Jenis Kelamin</strong></td>
                                    <td>: <span id="detail_jk"></span></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="30%"><strong>Poin</strong></td>
                                    <td width="70%">: <span id="detail_sisa_poin" class="badge-point">100</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Total Pelanggaran</strong></td>
                                    <td>: <span id="detail_poin_pelanggaran" class="badge-point badge-point-merah">0 Poin</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Status</strong></td>
                                    <td>: <span id="detail_status">Sangat Baik</span></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0">Riwayat Pelanggaran</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped" id="riwayatPelanggaranTable">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Jenis Pelanggaran</th>
                                            <th>Poin</th>
                                            <th>Keterangan</th>
                                            <th>Dilaporkan Oleh</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Data akan diisi melalui AJAX -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <?php if (!$isSiswa): ?>
                    <button type="button" class="btn btn-danger" id="btnTambahPelanggaran">
                        <i class="fas fa-plus"></i> Tambah Pelanggaran
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php require '../src/template/footers.php' ?>

    <!-- DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <!-- SweetAlert JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.min.js"></script>
    <script>
        $(document).ready(function() {
            // Auto-hide alerts setelah 5 detik
            $('.alert[data-auto-dismiss]').each(function() {
                var alert = $(this);
                var delay = alert.data('auto-dismiss') || 3000; // Default 5 detik
                
                setTimeout(function() {
                    alert.addClass('fade-out');
                    setTimeout(function() {
                        alert.remove();
                    }, 500);
                }, delay);
            });

            // Juga tambahkan fungsi untuk close manual
            $('.alert .btn-close').on('click', function() {
                var alert = $(this).closest('.alert');
                alert.addClass('fade-out');
                setTimeout(function() {
                    alert.remove();
                }, 500);
            });

            // Inisialisasi DataTable
            var table = $('#siswaTable').DataTable({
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
                        responsivePriority: 0,
                        targets: 2
                    }, // Nama Siswa
                    {
                        responsivePriority: 2,
                        targets: 1
                    }, // NIS
                    {
                        responsivePriority: 3,
                        targets: 3
                    }, // Kelas
                    {
                        responsivePriority: 4,
                        targets: 4
                    }, // Jurusan
                    {
                        responsivePriority: 5,
                        targets: 5
                    }, // Jenis Kelamin
                    {
                        responsivePriority: 6,
                        targets: 6
                    } // Poin
                    <?php if (!$isSiswa): ?>,
                    {
                        responsivePriority: 1,
                        targets: 8
                    } // Aksi
                    <?php endif; ?>,
                    {
                        responsivePriority: -1,
                        targets: 0
                    }, // No
                    {
                        responsivePriority: -1,
                        targets: 7
                    } // Status
                ],
                order: [
                    [0, 'asc']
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

            // Filter Kelas
            $('#filterKelas').on('change', function() {
                table.column(3).search(this.value).draw();
            });
            // Filter Jurusan
            $('#filterJurusan').on('change', function() {
                table.column(4).search(this.value).draw();
            });
            // Filter Jenis Kelamin
            $('#filterJK').on('change', function() {
                table.column(5).search(this.value).draw();
            });
            // Filter Status
            $('#filterStatus').on('change', function() {
                table.column(7).search(this.value).draw();
            });

            // PERBAIKAN: Toggle password visibility
            $(document).on('click', '.toggle-icon', function(e) {
                e.preventDefault();
                var toggleIcon = $(this);
                var input = toggleIcon.closest('.password-toggle').find('input');
                var icon = toggleIcon.find('i');
                
                if (input.attr('type') === 'password') {
                    input.attr('type', 'text');
                    icon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    input.attr('type', 'password');
                    icon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });

            <?php if (!$isSiswa): ?>
            // Tambah Pelanggaran Modal
            $('#tambahPelanggaranModal').on('show.bs.modal', function(e) {
                var siswaId = $(e.relatedTarget).data('siswa-id');
                var siswaName = $(e.relatedTarget).data('siswa-name');

                if (siswaId && siswaName) {
                    $('#siswa_id').val(siswaId);
                    $('#nama_siswa').text(siswaName);

                    // Ambil data siswa untuk mendapatkan NIS
                    $.ajax({
                        url: 'siswa.php?get_siswa_data=' + siswaId,
                        type: 'GET',
                        dataType: 'json',
                        success: function(siswa) {
                            if (siswa.error) {
                                $('#nis_siswa').text('-');
                                console.error(siswa.error);
                            } else {
                                $('#nis_siswa').text(siswa.nis);
                            }
                        },
                        error: function(xhr, status, error) {
                            $('#nis_siswa').text('-');
                            console.error('AJAX Error: ' + status + error);
                        }
                    });
                } else {
                    $('#siswa_id').val('');
                    $('#nama_siswa').text('');
                    $('#nis_siswa').text('');
                }
            });

            // Edit Siswa
            $('#editSiswaModal').on('show.bs.modal', function(e) {
                var id = $(e.relatedTarget).data('id');

                // Ambil data siswa berdasarkan ID
                $.ajax({
                    url: 'siswa.php?get_siswa_data=' + id,
                    type: 'GET',
                    dataType: 'json',
                    success: function(siswa) {
                        if (siswa.error) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: siswa.error,
                                confirmButtonText: 'OK'
                            });
                            return;
                        }
                        
                        $('#edit_id').val(siswa.id);
                        $('#edit_nis').val(siswa.nis);
                        $('#edit_nama').val(siswa.nama_lengkap);
                        $('#edit_kelas').val(siswa.kelas_id);
                        $('#edit_jenisKelamin').val(siswa.jenis_kelamin);

                        // Tambahkan informasi siswa di header modal dan info box
                        $('#editSiswaModalLabel').html('Edit Data Siswa: ' + siswa.nama_lengkap);
                        $('#editInfoNis').text(siswa.nis);
                        $('#editInfoKelas').text(siswa.tingkat + ' ' + siswa.jurusan);

                        // Update statistik pelanggaran dengan perhitungan yang benar
                        $('#editSisaPoin').text(siswa.sisa_poin);
                        $('#editTotalPelanggaran').text(siswa.total_poin_pelanggaran);
                        $('#editLevelRisk').text(siswa.status_text);

                        // Update badge class
                        $('#editSisaPoinBadge').removeClass('badge-point-hijau badge-point-biru badge-point-kuning badge-point-orange badge-point-merah');
                        $('#editSisaPoinBadge').addClass(siswa.status_class);

                        // Update link tambah pelanggaran
                        $('#editTambahPelanggaranLink').attr('href', 'tambah_pelanggaran.php?siswa_id=' + siswa.id);
                    },
                    error: function(xhr, status, error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Terjadi kesalahan saat mengambil data siswa: ' + error,
                            confirmButtonText: 'OK'
                        });
                        console.error('AJAX Error: ' + status + error);
                    }
                });
            });

            // Edit Akun Siswa
            $('#editAkunSiswaModal').on('show.bs.modal', function(e) {
                var id = $(e.relatedTarget).data('id');

                // Ambil data siswa berdasarkan ID
                $.ajax({
                    url: 'siswa.php?get_user_siswa=' + id,
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        if (data.error) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: data.error,
                                confirmButtonText: 'OK'
                            });
                            return;
                        }
                        
                        $('#edit_user_id').val(data.user_id);
                        $('#edit_siswa_id').val(data.siswa_id);
                        $('#edit_username').val(data.username);
                        $('#edit_password').val('');
                        
                        // Tambahkan informasi siswa di header modal
                        $('#editAkunSiswaModalLabel').html('Edit Akun Siswa: ' + data.nama_lengkap);
                        $('#editAkunNamaSiswa').text(data.nama_lengkap);
                        $('#editAkunNis').text(data.nis);
                    },
                    error: function(xhr, status, error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Terjadi kesalahan saat mengambil data siswa: ' + error,
                            confirmButtonText: 'OK'
                        });
                        console.error('AJAX Error: ' + status + error);
                    }
                });
            });
            <?php endif; ?>

            // Detail Siswa Modal - TERSEDIA UNTUK SEMUA ROLE
            $('#detailSiswaModal').on('show.bs.modal', function(e) {
                var id = $(e.relatedTarget).data('id');

                // Ambil data siswa berdasarkan ID
                $.ajax({
                    url: 'siswa.php?get_siswa_data=' + id,
                    type: 'GET',
                    dataType: 'json',
                    success: function(siswa) {
                        if (siswa.error) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: siswa.error,
                                confirmButtonText: 'OK'
                            });
                            return;
                        }
                        
                        $('#detail_nis').text(siswa.nis);
                        $('#detail_nama').text(siswa.nama_lengkap);
                        $('#detail_kelas').text(siswa.tingkat + ' ' + siswa.jurusan);
                        $('#detail_jk').text(siswa.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan');

                        // Update informasi poin dengan perhitungan yang benar
                        $('#detail_poin_pelanggaran').text(siswa.total_poin_pelanggaran + ' Poin');
                        $('#detail_sisa_poin').text(siswa.sisa_poin);
                        $('#detail_status').text(siswa.status_text);

                        // Update badge class untuk sisa poin
                        $('#detail_sisa_poin').removeClass('badge-point-hijau badge-point-biru badge-point-kuning badge-point-orange badge-point-merah');
                        $('#detail_sisa_poin').addClass(siswa.status_class);

                        <?php if (!$isSiswa): ?>
                        // Set button tambah pelanggaran hanya untuk admin/guru
                        $('#btnTambahPelanggaran').data('siswa-id', siswa.id);
                        $('#btnTambahPelanggaran').data('siswa-name', siswa.nama_lengkap);
                        <?php endif; ?>

                        // Ambil riwayat pelanggaran
                        $.ajax({
                            url: 'siswa.php?get_riwayat_pelanggaran=' + id,
                            type: 'GET',
                            dataType: 'json',
                            success: function(data) {
                                var tbody = $('#riwayatPelanggaranTable tbody');
                                tbody.empty();

                                if (data.length > 0) {
                                    $.each(data, function(i, pelanggaran) {
                                        var row = '<tr>' +
                                            '<td>' + pelanggaran.tgl + '</td>' +
                                            '<td>' + pelanggaran.nama_pelanggaran + '</td>' +
                                            '<td><span class="badge-point badge-point-merah">' + pelanggaran.point + '</span></td>' +
                                            '<td>' + (pelanggaran.keterangan || '-') + '</td>' +
                                            '<td>' + pelanggaran.nama_guru + '</td>' +
                                            '</tr>';
                                        tbody.append(row);
                                    });
                                } else {
                                    tbody.append('<tr><td colspan="5" class="text-center">Tidak ada riwayat pelanggaran</td></tr>');
                                }
                            },
                            error: function(xhr, status, error) {
                                var tbody = $('#riwayatPelanggaranTable tbody');
                                tbody.empty();
                                tbody.append('<tr><td colspan="5" class="text-center">Gagal memuat data: ' + error + '</td></tr>');
                            }
                        });
                    },
                    error: function(xhr, status, error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Terjadi kesalahan saat mengambil data siswa: ' + error,
                            confirmButtonText: 'OK'
                        });
                        console.error('AJAX Error: ' + status + error);
                    }
                });
            });

            <?php if (!$isSiswa): ?>
            // Button tambah pelanggaran dari modal detail
            $('#btnTambahPelanggaran').on('click', function() {
                var siswaId = $(this).data('siswa-id');
                var siswaName = $(this).data('siswa-name');

                // Tutup modal detail
                $('#detailSiswaModal').modal('hide');

                // Buka modal tambah pelanggaran
                setTimeout(function() {
                    $('#tambahPelanggaranModal').modal('show');
                    $('#siswa_id').val(siswaId);
                    $('#nama_siswa').text(siswaName);

                    // Ambil data siswa untuk mendapatkan NIS
                    $.ajax({
                        url: 'siswa.php?get_siswa_data=' + siswaId,
                        type: 'GET',
                        dataType: 'json',
                        success: function(siswa) {
                            if (siswa.error) {
                                $('#nis_siswa').text('-');
                                console.error(siswa.error);
                            } else {
                                $('#nis_siswa').text(siswa.nis);
                            }
                        },
                        error: function(xhr, status, error) {
                            $('#nis_siswa').text('-');
                            console.error('AJAX Error: ' + status + error);
                        }
                    });
                }, 500);
            });

            // Hapus Siswa
            $('#hapusSiswaModal').on('show.bs.modal', function(e) {
                var id = $(e.relatedTarget).data('id');
                $('#hapus_id').val(id);
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>