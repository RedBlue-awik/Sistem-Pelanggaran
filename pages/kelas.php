<?php
session_start();
require '../src/functions.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Cek akses untuk siswa
$isSiswa = ($_SESSION['role'] === 'siswa');

// Handle semua request terkait kelas dan dapatkan data kelas
$kelasData = handleKelasRequests();

// Jika ini request AJAX, jangan render HTML
if (isset($_GET['ajax']) && $_GET['ajax'] == 'true') {
    exit();
}

// Ambil data unik untuk filter tingkat
$conn = connectDB();
$queryTingkat = "SELECT DISTINCT tingkat FROM kelas ORDER BY tingkat ASC";
$resultTingkat = $conn->query($queryTingkat);
$tingkatOptions = [];
if ($resultTingkat->num_rows > 0) {
    while ($row = $resultTingkat->fetch_assoc()) {
        $tingkatOptions[] = $row['tingkat'];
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
$conn->close();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <?php require '../src/template/headers.php' ?>
    <!-- DataTables CSS -->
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

        .loading-text {
            color: #6c757d;
            font-style: italic;
        }

        .filter-active {
            background-color: #e7f3ff !important;
            border-left: 4px solid var(--primary) !important;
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
    <div class="sidebar col-md-3 col-lg-2 d-md-block">
        <?php require '../src/template/sidebar.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar -->
        <?php require '../src/template/navbar.php'; ?>

        <!-- Data Kelas Content -->
        <div class="data-kelas-content my-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Data Kelas</h2>
                <?php if (!$isSiswa): ?>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahKelasModal">
                        <i class="fas fa-plus"></i> Tambah Kelas
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <!-- Notifikasi -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['success']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['error']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Filter dan Pencarian -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-filter me-2"></i>Filter Data Kelas</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <label for="filterTingkat" class="form-label">Filter Berdasarkan Tingkat</label>
                            <select class="form-select" id="filterTingkat">
                                <option value="">Semua Tingkat</option>
                                <?php foreach ($tingkatOptions as $tingkat): ?>
                                    <option value="<?php echo $tingkat; ?>">Kelas <?php echo $tingkat; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="filterJurusan" class="form-label">Filter Berdasarkan Jurusan</label>
                            <select class="form-select" id="filterJurusan">
                                <option value="">Semua Jurusan</option>
                                <?php foreach ($jurusanOptions as $jurusan): ?>
                                    <option value="<?php echo $jurusan; ?>"><?php echo $jurusan; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Data Kelas -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-list me-2"></i>Daftar Kelas
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="kelasTable" class="table table-hover table-striped nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th class="nowrap">No</th>
                                    <th class="nowrap">Nama Kelas</th>
                                    <th class="nowrap">Tingkat</th>
                                    <th class="nowrap">Jurusan</th>
                                    <th class="nowrap">Jumlah Siswa</th>
                                    <?php if (!$isSiswa): ?>
                                    <th class="nowrap">Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($kelasData)): ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($kelasData as $row): ?>
                                        <tr>
                                            <td class="nowrap"><?php echo $no++; ?></td>
                                            <td class="nowrap"><?php echo htmlspecialchars($row['nama_kelas']); ?></td>
                                            <td class="nowrap"><?php echo htmlspecialchars($row['tingkat']); ?></td>
                                            <td class="nowrap"><?php echo htmlspecialchars($row['jurusan']); ?></td>
                                            <td class="nowrap"><?php echo $row['jumlah_siswa']; ?></td>
                                            <?php if (!$isSiswa): ?>
                                            <td class="nowrap action-buttons">
                                                <button class="btn btn-sm btn-warning btn-edit-kelas" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editKelasModal" 
                                                        data-id="<?php echo $row['id']; ?>"
                                                        data-nama="<?php echo htmlspecialchars($row['nama_kelas']); ?>"
                                                        data-tingkat="<?php echo htmlspecialchars($row['tingkat']); ?>"
                                                        data-jurusan="<?php echo htmlspecialchars($row['jurusan']); ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger btn-hapus-kelas" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#hapusKelasModal" 
                                                        data-id="<?php echo $row['id']; ?>"
                                                        data-nama="<?php echo htmlspecialchars($row['nama_kelas']); ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="<?php echo $isSiswa ? '5' : '6'; ?>" class="text-center">Tidak ada data kelas</td>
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
    <!-- Modal Tambah Kelas -->
    <div class="modal fade" id="tambahKelasModal" tabindex="-1" aria-labelledby="tambahKelasModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tambahKelasModalLabel">Tambah Data Kelas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="formTambahKelas" method="post" action="">
                        <input type="hidden" name="action" value="tambah_kelas">
                        <div class="mb-3">
                            <label for="nama_kelas" class="form-label">Nama Kelas</label>
                            <input type="text" class="form-control" id="nama_kelas" name="nama_kelas" required>
                        </div>
                        <div class="mb-3">
                            <label for="tingkat" class="form-label">Tingkat</label>
                            <select class="form-select" id="tingkat" name="tingkat" required>
                                <option value="">Pilih Tingkat</option>
                                <option value="X">X</option>
                                <option value="XI">XI</option>
                                <option value="XII">XII</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="jurusan" class="form-label">Jurusan</label>
                            <input type="text" class="form-control" id="jurusan" name="jurusan" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="formTambahKelas" class="btn btn-primary">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Kelas -->
    <div class="modal fade" id="editKelasModal" tabindex="-1" aria-labelledby="editKelasModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editKelasModalLabel">Edit Data Kelas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Nama Kelas:</strong> <span id="editInfoNamaKelas" class="loading-text">Loading...</span> | 
                        <strong>Tingkat:</strong> <span id="editInfoTingkat" class="loading-text">Loading...</span> | 
                        <strong>Jurusan:</strong> <span id="editInfoJurusan" class="loading-text">Loading...</span>
                    </div>
                    
                    <div class="card mb-3">
                        <div class="card-body">
                            <h6 class="card-title">Statistik Kelas</h6>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge badge-primary">
                                        <i class="fas fa-users"></i>
                                        <span id="editJumlahSiswa">0</span> Siswa
                                    </span>
                                </div>
                                <div>
                                    <a href="#" id="editLihatSiswaLink" class="btn btn-sm btn-primary">
                                        <i class="fas fa-users"></i> Lihat Siswa
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <form id="formEditKelas" method="post" action="">
                        <input type="hidden" name="action" value="edit_kelas">
                        <input type="hidden" id="edit_id" name="id">
                        <div class="mb-3">
                            <label for="edit_nama_kelas" class="form-label">Nama Kelas</label>
                            <input type="text" class="form-control" id="edit_nama_kelas" name="nama_kelas" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_tingkat" class="form-label">Tingkat</label>
                            <select class="form-select" id="edit_tingkat" name="tingkat" required>
                                <option value="">Pilih Tingkat</option>
                                <option value="X">X</option>
                                <option value="XI">XI</option>
                                <option value="XII">XII</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_jurusan" class="form-label">Jurusan</label>
                            <input type="text" class="form-control" id="edit_jurusan" name="jurusan" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="formEditKelas" class="btn btn-primary">Update</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Hapus Kelas -->
    <div class="modal fade" id="hapusKelasModal" tabindex="-1" aria-labelledby="hapusKelasModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="hapusKelasModalLabel">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus data kelas: <strong id="hapusNamaKelas">Loading...</strong>?</p>
                    <p class="text-danger"><small>Peringatan: Jika kelas ini memiliki siswa, maka tidak dapat dihapus.</small></p>
                    <form id="formHapusKelas" method="post" action="">
                        <input type="hidden" name="action" value="hapus_kelas">
                        <input type="hidden" id="hapus_id" name="id">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="formHapusKelas" class="btn btn-danger">Hapus</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php require '../src/template/footers.php' ?>

    <!-- DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script>
        $(document).ready(function() {
            var table = $('#kelasTable').DataTable({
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
                columnDefs: [{
                        responsivePriority: 0,
                        targets: 1
                    }, // Nama Kelas
                    {
                        responsivePriority: 2,
                        targets: 2
                    }, // Tingkat
                    {
                        responsivePriority: 3,
                        targets: 3
                    } // Jurusan
                    <?php if (!$isSiswa): ?>,
                    {
                        responsivePriority: 1,
                        targets: 5
                    } // Aksi
                    <?php endif; ?>,
                    {
                        responsivePriority: -1,
                        targets: 0
                    } // No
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

            // Filter Tingkat
            $('#filterTingkat').on('change', function() {
                var selectedTingkat = this.value;
                if (selectedTingkat === '') {
                    table.column(2).search('').draw();
                } else {
                    table.column(2).search('^' + selectedTingkat + '$', true, false).draw();
                }
                
                updateActiveFilter();
            });
            
            // Filter Jurusan
            $('#filterJurusan').on('change', function() {
                var selectedJurusan = this.value;
                if (selectedJurusan === '') {
                    table.column(3).search('').draw();
                } else {
                    table.column(3).search('^' + selectedJurusan + '$', true, false).draw();
                }
                
                updateActiveFilter();
            });
            
            // Fungsi untuk update tampilan filter aktif
            function updateActiveFilter() {
                var tingkat = $('#filterTingkat').val();
                var jurusan = $('#filterJurusan').val();
                
                $('#filterTingkat').removeClass('filter-active');
                $('#filterJurusan').removeClass('filter-active');
                
                if (tingkat) {
                    $('#filterTingkat').addClass('filter-active');
                }
                if (jurusan) {
                    $('#filterJurusan').addClass('filter-active');
                }
            }
            
            <?php if (!$isSiswa): ?>
            // Edit Kelas
            $(document).on('click', '.btn-edit-kelas', function() {
                var id = $(this).data('id');
                var nama = $(this).data('nama');
                var tingkat = $(this).data('tingkat');
                var jurusan = $(this).data('jurusan');
                
                console.log('Edit Kelas - ID:', id, 'Nama:', nama);
                
                // Set nilai form langsung dari data attribute
                $('#edit_id').val(id);
                $('#edit_nama_kelas').val(nama);
                $('#edit_tingkat').val(tingkat);
                $('#edit_jurusan').val(jurusan);
                
                // Set info di header
                $('#editKelasModalLabel').html('Edit Data Kelas: ' + nama);
                $('#editInfoNamaKelas').text(nama).removeClass('loading-text');
                $('#editInfoTingkat').text(tingkat).removeClass('loading-text');
                $('#editInfoJurusan').text(jurusan).removeClass('loading-text');
                
                // Ambil data statistik via AJAX
                $.ajax({
                    url: '../src/functions.php?action=get_kelas_stats&id=' + id,
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            $('#editJumlahSiswa').text(response.jumlah_siswa);
                            $('#editLihatSiswaLink').attr('href', 'siswa.php?kelas_id=' + id);
                        } else {
                            $('#editJumlahSiswa').text('0');
                            console.error('Error:', response.error);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        $('#editJumlahSiswa').text('0');
                    }
                });
            });
            
            // Hapus Kelas
            $(document).on('click', '.btn-hapus-kelas', function() {
                var id = $(this).data('id');
                var nama = $(this).data('nama');
                
                console.log('Hapus Kelas - ID:', id, 'Nama:', nama);
                
                $('#hapus_id').val(id);
                $('#hapusNamaKelas').text(nama);
            });
            
            // Reset modal ketika ditutup
            $('#editKelasModal').on('hidden.bs.modal', function() {
                $('#formEditKelas')[0].reset();
                $('#editInfoNamaKelas').text('Loading...').addClass('loading-text');
                $('#editInfoTingkat').text('Loading...').addClass('loading-text');
                $('#editInfoJurusan').text('Loading...').addClass('loading-text');
                $('#editJumlahSiswa').text('0');
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>