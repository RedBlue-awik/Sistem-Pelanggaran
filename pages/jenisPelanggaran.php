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

// Handle request untuk mendapatkan data jenis pelanggaran
if (isset($_GET['get_jenis_data'])) {
    $jenis_id = $_GET['get_jenis_data'];
    getJenisPelanggaranDataForEdit($jenis_id);
}

// Handle request untuk tambah jenis pelanggaran - HANYA ADMIN/GURU
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'tambah_jenisPelanggaran') {
    if ($isSiswa) {
        $_SESSION['error'] = "Anda tidak memiliki akses untuk menambah jenis pelanggaran.";
        header("Location: jenisPelanggaran.php");
        exit();
    }
    
    $data = [
        'nama_pelanggaran' => $_POST['nama_pelanggaran'],
        'deskripsi' => $_POST['deskripsi'],
        'point' => $_POST['point'],
        'sanksi' => $_POST['sanksi']
    ];

    $result = prosesTambahJenisPelanggaran($data);

    if ($result['status'] === 'success') {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }

    header("Location: jenisPelanggaran.php");
    exit();
}

// Handle request untuk edit jenis pelanggaran - HANYA ADMIN/GURU
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'edit_jenisPelanggaran') {
    if ($isSiswa) {
        $_SESSION['error'] = "Anda tidak memiliki akses untuk mengedit jenis pelanggaran.";
        header("Location: jenisPelanggaran.php");
        exit();
    }
    
    $data = [
        'id' => $_POST['id'],
        'nama_pelanggaran' => $_POST['nama_pelanggaran'],
        'deskripsi' => $_POST['deskripsi'],
        'point' => $_POST['point'],
        'sanksi' => $_POST['sanksi']
    ];

    $result = prosesEditJenisPelanggaran($data);

    if ($result['status'] === 'success') {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }

    header("Location: jenisPelanggaran.php");
    exit();
}

// Handle request untuk hapus jenis pelanggaran - HANYA ADMIN/GURU
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'hapus_jenisPelanggaran') {
    if ($isSiswa) {
        $_SESSION['error'] = "Anda tidak memiliki akses untuk menghapus jenis pelanggaran.";
        header("Location: jenisPelanggaran.php");
        exit();
    }
    
    $id = $_POST['id'];
    $result = prosesHapusJenisPelanggaran($id);

    if ($result['status'] === 'success') {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }

    header("Location: jenisPelanggaran.php");
    exit();
}

// Ambil semua data jenis pelanggaran
$jenisPelanggaranData = getAllJenisPelanggaran();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <?php require '../src/template/headers.php'; ?>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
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
            font-size: 0.85rem;
            padding: 4px 10px !important;
            border-radius: 10px;
            min-width: 28px;
            font-weight: 600;
            display: inline-block;
            text-align: center;
        }

        .badge-point-merah {
            background-color: #dc3545 !important;
        }

        .badge-point-kuning {
            background-color: #ffc107 !important;
            color: #212529 !important;
        }

        .badge-point-hijau {
            background-color: #28a745 !important;
        }

        /* Tambahan: kelas untuk mapping point yang digunakan oleh functions.php */
        .badge-point-orange {
            background-color: #fd7e14 !important; /* orange */
            color: #fff !important;
        }

        .badge-point-biru {
            background-color: #0d6efd !important; /* blue */
            color: #fff !important;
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
        .btn-danger {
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

        /* Style khusus untuk mode responsive DataTables */
        table.dataTable.dtr-inline.collapsed>tbody>tr>td:first-child:before,
        table.dataTable.dtr-inline.collapsed>tbody>tr>th:first-child:before,
        table.dataTable.dtr-column>tbody>tr>td.control:before,
        table.dataTable.dtr-column>tbody>tr>th.control:before {
            background-color: var(--primary) !important;
        }

        /* Style untuk child row saat responsive */
        .childTable .btn-info,
        .childTable .btn-warning,
        .childTable .btn-danger {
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
        .btn-info:active,
        .btn-warning:active,
        .btn-danger:active {
            box-shadow: none !important;
            opacity: 1 !important;
        }

        /* Style untuk badge point di child row */
        .childTable .badge-point {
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

        /* Style untuk badge kategori di child row */
        .childTable .category-badge {
            margin: 0 !important;
            display: inline-block !important;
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

        .btn-disabled {
            opacity: 0.6 !important;
            cursor: not-allowed !important;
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

        <!-- Jenis Pelanggaran Content -->
        <div class="jenis-pelanggaran-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Jenis Pelanggaran</h2>
                <?php if (!$isSiswa): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahPelanggaranModal">
                    <i class="fas fa-plus"></i> Tambah Jenis Pelanggaran
                </button>
                <?php endif; ?>
            </div>

            <!-- Notifikasi -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert" data-auto-dismiss="5000">
                    <?php echo $_SESSION['success']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert" data-auto-dismiss="5000">
                    <?php echo $_SESSION['error']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Filter dan Pencarian -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <select class="form-select" id="filterKategori">
                                <option value="">Semua Kategori</option>
                                <option value="ringan">Pelanggaran Ringan</option>
                                <option value="sedang">Pelanggaran Sedang</option>
                                <option value="berat">Pelanggaran Berat</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Daftar Jenis Pelanggaran -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Daftar Jenis Pelanggaran</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="jenisPelanggaranTable" class="table table-hover table-striped" style="width:100%">
                            <thead>
                                <tr>
                                    <th class="text-nowrap">No</th>
                                    <th>Jenis Pelanggaran</th>
                                    <th class="text-nowrap">Point</th>
                                    <th class="text-nowrap">Kategori</th>
                                    <?php if (!$isSiswa): ?>
                                    <th class="text-nowrap">Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($jenisPelanggaranData)): ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($jenisPelanggaranData as $jenis): ?>
                                        <tr>
                                            <td class="text-nowrap"><?php echo $no++; ?></td>
                                            <td><?php echo htmlspecialchars($jenis['nama_pelanggaran']); ?></td>
                                            <td class="text-nowrap">
                                                <span class="badge-point <?php echo getBadgeClassPoint($jenis['point']); ?>">
                                                    <?php echo $jenis['point']; ?>
                                                </span>
                                            </td>
                                            <td class="text-nowrap">
                                                <span class="badge <?php echo getBadgeClassKategori($jenis['kategori']); ?> category-badge">
                                                    <?php echo getLabelKategori($jenis['kategori']); ?>
                                                </span>
                                            </td>
                                            <?php if (!$isSiswa): ?>
                                            <td class="text-nowrap">
                                                <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#detailPelanggaranModal" data-id="<?php echo $jenis['id']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editPelanggaranModal" data-id="<?php echo $jenis['id']; ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#hapusPelanggaranModal" data-id="<?php echo $jenis['id']; ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="<?php echo $isSiswa ? '4' : '5'; ?>" class="text-center">Tidak ada data jenis pelanggaran</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (!$isSiswa): ?>
    <!-- Modal Tambah Pelanggaran -->
    <div class="modal fade" id="tambahPelanggaranModal" tabindex="-1" aria-labelledby="tambahPelanggaranModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tambahPelanggaranModalLabel">Tambah Jenis Pelanggaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="formTambahPelanggaran" method="post" action="jenisPelanggaran.php">
                        <input type="hidden" name="action" value="tambah_jenisPelanggaran">
                        <div class="mb-3">
                            <label for="nama_pelanggaran" class="form-label">Jenis Pelanggaran</label>
                            <input type="text" class="form-control" id="nama_pelanggaran" name="nama_pelanggaran" required>
                        </div>
                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="point" class="form-label">Point</label>
                            <input type="number" class="form-control" id="point" name="point" min="1" max="100" required>
                            <div class="form-text">Point akan menentukan kategori secara otomatis</div>
                        </div>
                        <div class="mb-3">
                            <label for="sanksi" class="form-label">Sanksi</label>
                            <textarea class="form-control" id="sanksi" name="sanksi" rows="3" required></textarea>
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

    <!-- Modal Edit Pelanggaran -->
    <div class="modal fade" id="editPelanggaranModal" tabindex="-1" aria-labelledby="editPelanggaranModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPelanggaranModalLabel">Edit Jenis Pelanggaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditPelanggaran" method="post" action="jenisPelanggaran.php">
                        <input type="hidden" name="action" value="edit_jenisPelanggaran">
                        <input type="hidden" id="edit_id" name="id">
                        <div class="mb-3">
                            <label for="edit_nama_pelanggaran" class="form-label">Jenis Pelanggaran</label>
                            <input type="text" class="form-control" id="edit_nama_pelanggaran" name="nama_pelanggaran" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_deskripsi" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="edit_deskripsi" name="deskripsi" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="edit_point" class="form-label">Point</label>
                            <input type="number" class="form-control" id="edit_point" name="point" min="1" max="100" required>
                            <div class="form-text">Point akan menentukan kategori secara otomatis</div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_sanksi" class="form-label">Sanksi</label>
                            <textarea class="form-control" id="edit_sanksi" name="sanksi" rows="3" required></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="formEditPelanggaran" class="btn btn-primary">Update</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail Pelanggaran -->
    <div class="modal fade" id="detailPelanggaranModal" tabindex="-1" aria-labelledby="detailPelanggaranModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detailPelanggaranModalLabel">Detail Jenis Pelanggaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="detailContent">
                        <!-- Data akan diisi melalui AJAX -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Hapus Pelanggaran -->
    <div class="modal fade" id="hapusPelanggaranModal" tabindex="-1" aria-labelledby="hapusPelanggaranModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="hapusPelanggaranModalLabel">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus jenis pelanggaran ini?</p>
                    <p class="text-danger"><small>Data yang sudah dihapus tidak dapat dikembalikan.</small></p>
                    <form id="formHapusPelanggaran" method="post" action="jenisPelanggaran.php">
                        <input type="hidden" name="action" value="hapus_jenisPelanggaran">
                        <input type="hidden" id="hapus_id" name="id">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="formHapusPelanggaran" class="btn btn-danger">Hapus</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php require '../src/template/footers.php'; ?>

    <!-- DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            // Auto-hide alerts setelah 5 detik
            $('.alert[data-auto-dismiss]').each(function() {
                var alert = $(this);
                var delay = alert.data('auto-dismiss') || 5000;
                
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
            var table = $('#jenisPelanggaranTable').DataTable({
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
                                    var row = $('<tr/>');
                                    row.append('<th>' + col.title + '</th>');

                                    if (col.title === 'Aksi') {
                                        var actionCell = $('<td class="text-nowrap"/>');
                                        actionCell.html(col.data);
                                        row.append(actionCell);
                                    } else {
                                        row.append('<td>' + col.data + '</td>');
                                    }

                                    row.appendTo(data);
                                }
                            });

                            return data.children().length ? data : false;
                        }
                    }
                },
                columnDefs: [{
                        responsivePriority: 0,
                        targets: 1
                    }, {
                        responsivePriority: 2,
                        targets: 2
                    }, {
                        responsivePriority: 3,
                        targets: 3
                    }
                    <?php if (!$isSiswa): ?>,
                    {
                        responsivePriority: 1,
                        targets: 4
                    }
                    <?php endif; ?>,
                    {
                        responsivePriority: -1,
                        targets: 0
                    }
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

            // Filter Kategori
            $('#filterKategori').on('change', function() {
                table.column(3).search(this.value).draw();
            });

            <?php if (!$isSiswa): ?>
            // Edit Pelanggaran Modal
            $('#editPelanggaranModal').on('show.bs.modal', function(e) {
                var id = $(e.relatedTarget).data('id');

                // Ambil data jenis pelanggaran berdasarkan ID
                $.ajax({
                    url: 'jenisPelanggaran.php?get_jenis_data=' + id,
                    type: 'GET',
                    dataType: 'json',
                    success: function(jenis) {
                        if (jenis.error) {
                            alert('Gagal mengambil data: ' + jenis.error);
                            return;
                        }
                        
                        $('#edit_id').val(jenis.id);
                        $('#edit_nama_pelanggaran').val(jenis.nama_pelanggaran);
                        $('#edit_deskripsi').val(jenis.deskripsi);
                        $('#edit_point').val(jenis.point);
                        $('#edit_sanksi').val(jenis.sanksi);
                    },
                    error: function(xhr, status, error) {
                        alert('Terjadi kesalahan saat mengambil data: ' + error);
                    }
                });
            });

            // Detail Pelanggaran Modal
            $('#detailPelanggaranModal').on('show.bs.modal', function(e) {
                var id = $(e.relatedTarget).data('id');

                // Ambil data jenis pelanggaran berdasarkan ID
                $.ajax({
                    url: 'jenisPelanggaran.php?get_jenis_data=' + id,
                    type: 'GET',
                    dataType: 'json',
                    success: function(jenis) {
                        if (jenis.error) {
                            $('#detailContent').html('<p>Gagal memuat data: ' + jenis.error + '</p>');
                            return;
                        }
                        
                        // Konsisten dengan fungsi PHP: <=10 -> Ringan, 11-29 -> Sedang, >=30 -> Berat
                        var kategoriLabel = jenis.point <= 10 ? 'Pelanggaran Ringan' :
                                           jenis.point <= 29 ? 'Pelanggaran Sedang' : 'Pelanggaran Berat';
                        
                        var badgeClass = jenis.point <= 10 ? 'bg-success' :
                                        jenis.point <= 29 ? 'bg-warning' : 'bg-danger';
                        
                        // Konsisten dengan getBadgeClassPoint di src/functions.php:
                        // <=10 -> merah, 11-29 -> orange, 30-49 -> kuning, 50-69 -> biru, >=70 -> hijau
                        var pointClass = '';
                        if (jenis.point <= 10) { pointClass = 'badge-point-merah'; }
                        else if (jenis.point <= 29) { pointClass = 'badge-point-orange'; }
                        else if (jenis.point <= 49) { pointClass = 'badge-point-kuning'; }
                        else if (jenis.point <= 69) { pointClass = 'badge-point-biru'; }
                        else { pointClass = 'badge-point-hijau'; }

                        var html = '<div class="mb-3">' +
                                    '<strong>Jenis Pelanggaran:</strong>' +
                                    '<p>' + jenis.nama_pelanggaran + '</p>' +
                                   '</div>' +
                                   '<div class="mb-3">' +
                                    '<strong>Kategori:</strong>' +
                                    '<p><span class="badge ' + badgeClass + '">' + kategoriLabel + '</span></p>' +
                                   '</div>' +
                                   '<div class="mb-3">' +
                                    '<strong>Point:</strong>' +
                                    '<p><span class="badge-point ' + pointClass + '">' + jenis.point + '</span></p>' +
                                   '</div>';
                        
                        if (jenis.deskripsi) {
                            html += '<div class="mb-3">' +
                                     '<strong>Deskripsi:</strong>' +
                                     '<p>' + jenis.deskripsi + '</p>' +
                                    '</div>';
                        }
                        
                        html += '<div class="mb-3">' +
                                 '<strong>Sanksi:</strong>' +
                                 '<p>' + (jenis.sanksi || '-') + '</p>' +
                                '</div>';

                        $('#detailContent').html(html);
                    },
                    error: function(xhr, status, error) {
                        $('#detailContent').html('<p>Terjadi kesalahan saat memuat data: ' + error + '</p>');
                    }
                });
            });

            // Hapus Pelanggaran Modal
            $('#hapusPelanggaranModal').on('show.bs.modal', function(e) {
                var id = $(e.relatedTarget).data('id');
                $('#hapus_id').val(id);
            });
            <?php endif; ?>

            // Client-side validation for point fields (tambah & edit)
            $('#formTambahPelanggaran').on('submit', function(e) {
                var point = parseInt($('#point').val(), 10);
                if (isNaN(point) || point < 1 || point > 100) {
                    e.preventDefault();
                    alert('Nilai point harus integer antara 1 sampai 100.');
                    $('#point').focus();
                    return false;
                }
            });

            $('#formEditPelanggaran').on('submit', function(e) {
                var point = parseInt($('#edit_point').val(), 10);
                if (isNaN(point) || point < 1 || point > 100) {
                    e.preventDefault();
                    alert('Nilai point harus integer antara 1 sampai 100.');
                    $('#edit_point').focus();
                    return false;
                }
            });
        });
    </script>
</body>
</html>