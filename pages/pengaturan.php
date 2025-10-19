<?php
session_start();
require '../src/functions.php';

// --- START CHANGES: login check, load/save role permissions to file ---
// Pastikan user login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Dapatkan data untuk ditampilkan
$allUsers = getAllUsers();
$systemInfo = getSystemInfo();

// lokasi file persistensi hak akses (global)
$permFile = __DIR__ . '/../data/role_permissions.json';

// DEFAULT ROLE PERMISSIONS
$defaultRolePermissions = [
    'admin' => [
        'dashboard' => 1,
        'data_siswa' => 1,
        'jenis_pelanggaran' => 1,
        'input_pelanggaran' => 1,
        'laporan' => 1,
        'pengaturan' => 1,
        'manajemen_user' => 1
    ],
    'guru' => [
        'dashboard' => 1,
        'data_siswa' => 1,
        'jenis_pelanggaran' => 1,
        'input_pelanggaran' => 1,
        'laporan' => 0,
        'pengaturan' => 0,
        'manajemen_user' => 0
    ],
    'siswa' => [
        'dashboard' => 1,
        'lihat_profil' => 1,
        'riwayat_pelanggaran' => 1,
        'edit_profil' => 1,
        'input_pelanggaran' => 0,
        'laporan' => 0,
        'pengaturan' => 0
    ]
];

// Muat role permissions dari file (global) jika ada, atau dari session, atau gunakan default
$rolePermissions = $defaultRolePermissions;
if (file_exists($permFile)) {
    $raw = @file_get_contents($permFile);
    $decoded = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $rolePermissions = array_merge($rolePermissions, $decoded);
    }
} elseif (isset($_SESSION['role_permissions']) && is_array($_SESSION['role_permissions'])) {
    // fallback session (untuk kompatibilitas)
    $rolePermissions = array_merge($rolePermissions, $_SESSION['role_permissions']);
}

// --- NEW: normalisasi struktur agar semua key ada dan mencegah "Undefined array key" ---
foreach ($defaultRolePermissions as $r => $perms) {
    if (!isset($rolePermissions[$r]) || !is_array($rolePermissions[$r])) {
        $rolePermissions[$r] = [];
    }
    foreach ($perms as $permKey => $permDefault) {
        if (!array_key_exists($permKey, $rolePermissions[$r])) {
            $rolePermissions[$r][$permKey] = $permDefault;
        }
    }
}

// Helper aman untuk mencetak atribut checked
function role_checked($role, $perm) {
    global $rolePermissions;
    return (!empty($rolePermissions[$role]) && !empty($rolePermissions[$role][$perm])) ? 'checked' : '';
}

// IDENTIFIKASI USER SAAT INI (dari session -> cari di $allUsers jika perlu)
$currentUser = null;
$currentRole = $_SESSION['user_role'] ?? null;
if (empty($currentRole) && isset($_SESSION['user_id'])) {
    foreach ($allUsers as $u) {
        if ((int)$u['id'] === (int)$_SESSION['user_id']) {
            $currentUser = $u;
            $currentRole = $u['role'] ?? null;
            break;
        }
    }
}

// Jika bukan admin dan tidak punya izin pengaturan -> redirect
if ($currentRole !== 'admin') {
    $canAccessSettings = $rolePermissions[$currentRole]['pengaturan'] ?? 0;
    if (!$canAccessSettings) {
        $_SESSION['error'] = 'Anda tidak memiliki izin untuk mengakses Pengaturan Sistem.';
        header('Location: ../index.php');
        exit();
    }
}

// HANDLER: GET untuk mengambil data user (dipanggil oleh JS)
if (isset($_GET['action']) && $_GET['action'] === 'get_user_data' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $found = null;
    foreach ($allUsers as $u) {
        if ((int)$u['id'] === $id) {
            $found = $u;
            break;
        }
    }
    header('Content-Type: application/json; charset=utf-8');
    if ($found) {
        echo json_encode($found);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'User not found']);
    }
    exit;
}

// HANDLER: POST untuk menyimpan pengaturan atau hak akses
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
	$action = $_POST['action'];


// Jika request form biasa untuk role permissions (fallback)
    if ($action === 'save_role_permissions' && !empty($_POST)) {
        $newPerms = $rolePermissions; // base current
        foreach ($_POST as $key => $val) {
            if (strpos($key, '__') !== false) {
                list($role, $perm) = explode('__', $key, 2);
                $newPerms[$role][$perm] = $val ? 1 : 0;
            }
        }
        // simpan ke file global dan session
        @mkdir(dirname($permFile), 0755, true);
        @file_put_contents($permFile, json_encode($newPerms, JSON_PRETTY_PRINT));
        $_SESSION['role_permissions'] = $newPerms;
        $_SESSION['success'] = 'Hak akses berhasil disimpan.';
        header('Location: '.$_SERVER['PHP_SELF']);
        exit;
    }
}

// HANDLER JSON: save_role_permissions via application/json
if (isset($_GET['action']) && $_GET['action'] === 'save_role_permissions' && strtoupper($_SERVER['REQUEST_METHOD']) === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
        // sanitize dan pastikan struktur
        foreach (['admin','guru','siswa'] as $r) {
            if (!isset($data[$r]) || !is_array($data[$r])) $data[$r] = $rolePermissions[$r] ?? [];
            foreach ($data[$r] as $k => $v) {
                $data[$r][$k] = $v ? 1 : 0;
            }
        }
        // simpan ke file global dan session
        @mkdir(dirname($permFile), 0755, true);
        @file_put_contents($permFile, json_encode($data, JSON_PRETTY_PRINT));
        $_SESSION['role_permissions'] = $data;
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'ok', 'message' => 'Hak akses disimpan']);
        exit;
    } else {
        header('Content-Type: application/json; charset=utf-8', true, 400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON']);
        exit;
    }
}
// --- END CHANGES ---
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <?php require '../src/template/headers.php'; ?>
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

        .search-box {
            max-width: 300px;
        }

        .category-badge {
            font-size: 0.8rem;
            padding: 0.35em 0.65em;
            color: white !important;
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

        .btn-success {
            background-color: #28a745 !important;
            border-color: #28a745 !important;
            color: white !important;
        }

        .btn-success:hover {
            background-color: #218838 !important;
            border-color: #1e7e34 !important;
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

        /* Style untuk badge di child row */
        .childTable .badge {
            font-size: 0.875rem !important;
            margin: 0 !important;
            display: inline-block !important;
        }

        /* Style untuk role badge */
        .role-badge {
            font-size: 0.8rem;
            padding: 0.35em 0.65em;
        }

        .badge-admin {
            background-color: var(--primary);
        }

        .badge-guru {
            background-color: var(--success);
        }

        .badge-siswa {
            background-color: var(--info);
        }

        .status-badge {
            font-size: 0.8rem;
            padding: 0.35em 0.65em;
        }

        .badge-active {
            background-color: var(--success);
        }

        .badge-inactive {
            background-color: var(--secondary);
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

        /* Nav pills styling */
        .nav-pills .nav-link.active {
            background-color: var(--primary);
        }

        .nav-pills .nav-link {
            color: #495057;
        }

        .settings-section {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .permission-item {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .permission-item:last-child {
            border-bottom: none;
        }

        .action-buttons .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        .system-info-card {
            background: linear-gradient(135deg, #3b5998 0%, #8b9dc3 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .table th {
            background-color: var(--accent);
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

        <!-- Pengaturan Content -->
        <div class="pengaturan-content">
            <h2 class="mb-4">Pengaturan</h2>

            <!-- Notifikasi -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert" data-auto-dismiss="3000">
                    <?= $_SESSION['success']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert" data-auto-dismiss="3000">
                    <?= $_SESSION['error']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Tab Navigasi -->
            <ul class="nav nav-pills mb-4" id="settingsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="users-tab" data-bs-toggle="pill" data-bs-target="#users" type="button" role="tab">Manajemen Pengguna</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="roles-tab" data-bs-toggle="pill" data-bs-target="#roles" type="button" role="tab">Hak Akses</button>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="settingsTabsContent">
                <!-- Tab Manajemen Pengguna -->
                <div class="tab-pane fade show active" id="users" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4>Manajemen Pengguna</h4>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahUserModal">
                            <i class="fas fa-plus"></i> Tambah Pengguna
                        </button>
                    </div>

                    <!-- Filter dan Pencarian -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <select class="form-select" id="filterStatus">
                                        <option value="">Semua Status</option>
                                        <option value="Aktif">Aktif</option>
                                        <option value="Nonaktif">Nonaktif</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <select class="form-select" id="filterRole">
                                        <option value="">Semua Role</option>
                                        <option value="admin">Admin</option>
                                        <option value="guru">Guru</option>
                                        <option value="siswa">Siswa</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-outline-secondary w-100" id="resetFilters">
                                        <i class="fas fa-refresh me-2"></i>Reset Filter
                                    </button>
                                </div>
                                <div class="col-md-3 text-md-end">
                                    <div class="form-text">
                                        Total: <strong id="totalUsers"><?= count($allUsers) ?></strong> pengguna
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tabel Data Pengguna -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Daftar Pengguna</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($allUsers)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-users"></i>
                                    <h5>Belum ada pengguna</h5>
                                    <p>Mulai dengan menambahkan pengguna pertama</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table id="usersTable" class="table table-hover table-striped nowrap" style="width:100%">
                                        <thead>
                                            <tr>
                                                <th class="nowrap">No</th>
                                                <th class="nowrap">Username</th>
                                                <th class="nowrap">Nama Lengkap</th>
                                                <th class="nowrap">Role</th>
                                                <th class="nowrap">Status</th>
                                                <th class="nowrap">Tanggal Dibuat</th>
                                                <th class="nowrap">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($allUsers as $index => $user): ?>
                                                <tr>
                                                    <td class="nowrap"><?= $index + 1; ?></td>
                                                    <td class="nowrap"><?= htmlspecialchars($user['username']); ?></td>
                                                    <td class="nowrap"><?= htmlspecialchars($user['nama_lengkap']); ?></td>
                                                    <td class="nowrap">
                                                        <?php 
                                                        $badge_class = '';
                                                        switch ($user['role']) {
                                                            case 'admin':
                                                                $badge_class = 'badge-admin';
                                                                break;
                                                            case 'guru':
                                                                $badge_class = 'badge-guru';
                                                                break;
                                                            case 'siswa':
                                                                $badge_class = 'badge-siswa';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="badge role-badge <?= $badge_class; ?>">
                                                            <?= ucfirst($user['role']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="nowrap">
                                                        <span class="badge status-badge <?= $user['status'] == 'aktif' ? 'badge-active' : 'badge-inactive'; ?>">
                                                            <?= $user['status'] == 'aktif' ? 'Aktif' : 'Nonaktif'; ?>
                                                        </span>
                                                    </td>
                                                    <td class="nowrap"><?= date('d M Y', strtotime($user['created_at'])); ?></td>
                                                    <td class="nowrap action-buttons">
                                                        <button class="btn btn-sm btn-info" onclick="viewUser(<?= $user['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-warning" onclick="editUser(<?= $user['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <?php if ($user['status'] == 'aktif'): ?>
                                                            <button class="btn btn-sm btn-danger" onclick="toggleStatus(<?= $user['id']; ?>, 'nonaktif')">
                                                                <i class="fas fa-ban"></i>
                                                            </button>
                                                        <?php else: ?>
                                                            <button class="btn btn-sm btn-success" onclick="toggleStatus(<?= $user['id']; ?>, 'aktif')">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                            <button class="btn btn-sm btn-danger" onclick="deleteUser(<?= $user['id']; ?>)">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Tab Hak Akses -->
                <div class="tab-pane fade" id="roles" role="tabpanel">
                    <h4 class="mb-4">Hak Akses Pengguna</h4>

                    <!-- Tombol simpan global untuk semua role -->
                    <div class="d-flex justify-content-end mb-3">
                        <button class="btn btn-primary" id="saveRoleBtn">
                            <i class="fas fa-save me-2"></i> Simpan Perubahan Hak Akses
                        </button>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="settings-section">
                                <h5 class="mb-3">Role Admin</h5>
                                <p class="text-muted">Administrator memiliki akses penuh ke semua fitur sistem</p>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="admin" data-perm="dashboard" type="checkbox" id="adminDashboard" <?= role_checked('admin','dashboard'); ?>>
                                        <label class="form-check-label" for="adminDashboard">Akses Dashboard</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="admin" data-perm="data_siswa" type="checkbox" id="adminDataSiswa" <?= role_checked('admin','data_siswa'); ?>>
                                        <label class="form-check-label" for="adminDataSiswa">Kelola Data Siswa</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="admin" data-perm="jenis_pelanggaran" type="checkbox" id="adminJenisPelanggaran" <?= role_checked('admin','jenis_pelanggaran'); ?>>
                                        <label class="form-check-label" for="adminJenisPelanggaran">Kelola Jenis Pelanggaran</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="admin" data-perm="input_pelanggaran" type="checkbox" id="adminInputPelanggaran" <?= role_checked('admin','input_pelanggaran'); ?>>
                                        <label class="form-check-label" for="adminInputPelanggaran">Input Pelanggaran</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="admin" data-perm="laporan" type="checkbox" id="adminLaporan" <?= role_checked('admin','laporan'); ?>>
                                        <label class="form-check-label" for="adminLaporan">Akses Laporan</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="admin" data-perm="pengaturan" type="checkbox" id="adminPengaturan" <?= role_checked('admin','pengaturan'); ?>>
                                        <label class="form-check-label" for="adminPengaturan">Pengaturan Sistem</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="admin" data-perm="manajemen_user" type="checkbox" id="adminManajemenUser" <?= role_checked('admin','manajemen_user'); ?>>
                                        <label class="form-check-label" for="adminManajemenUser">Manajemen Pengguna</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="settings-section">
                                <h5 class="mb-3">Role Guru</h5>
                                <p class="text-muted">Atur hak akses untuk pengguna dengan role Guru</p>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="guru" data-perm="dashboard" type="checkbox" id="guruDashboard" <?= role_checked('guru','dashboard'); ?>>
                                        <label class="form-check-label" for="guruDashboard">Akses Dashboard</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="guru" data-perm="data_siswa" type="checkbox" id="guruDataSiswa" <?= role_checked('guru','data_siswa'); ?>>
                                        <label class="form-check-label" for="guruDataSiswa">Lihat Data Siswa</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="guru" data-perm="jenis_pelanggaran" type="checkbox" id="guruJenisPelanggaran" <?= role_checked('guru','jenis_pelanggaran'); ?>>
                                        <label class="form-check-label" for="guruJenisPelanggaran">Lihat Jenis Pelanggaran</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="guru" data-perm="input_pelanggaran" type="checkbox" id="guruInputPelanggaran" <?= role_checked('guru','input_pelanggaran'); ?>>
                                        <label class="form-check-label" for="guruInputPelanggaran">Input Pelanggaran</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="guru" data-perm="laporan" type="checkbox" id="guruLaporan" <?= role_checked('guru','laporan'); ?>>
                                        <label class="form-check-label" for="guruLaporan">Akses Laporan</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="guru" data-perm="pengaturan" type="checkbox" id="guruPengaturan" <?= role_checked('guru','pengaturan'); ?>>
                                        <label class="form-check-label" for="guruPengaturan">Pengaturan Sistem</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="guru" data-perm="manajemen_user" type="checkbox" id="guruManajemenUser" <?= role_checked('guru','manajemen_user'); ?>>
                                        <label class="form-check-label" for="guruManajemenUser">Manajemen Pengguna</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="settings-section">
                                <h5 class="mb-3">Role Siswa</h5>
                                <p class="text-muted">Hak akses untuk pengguna dengan role Siswa</p>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="siswa" data-perm="dashboard" type="checkbox" id="siswaDashboard" <?= role_checked('siswa','dashboard'); ?>>
                                        <label class="form-check-label" for="siswaDashboard">Akses Dashboard</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="siswa" data-perm="lihat_profil" type="checkbox" id="siswaLihatProfil" <?= role_checked('siswa','lihat_profil'); ?>>
                                        <label class="form-check-label" for="siswaLihatProfil">Lihat Profil Sendiri</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="siswa" data-perm="riwayat_pelanggaran" type="checkbox" id="siswaRiwayatPelanggaran" <?= role_checked('siswa','riwayat_pelanggaran'); ?>>
                                        <label class="form-check-label" for="siswaRiwayatPelanggaran">Lihat Riwayat Pelanggaran</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="siswa" data-perm="edit_profil" type="checkbox" id="siswaEditProfil" <?= role_checked('siswa','edit_profil'); ?>>
                                        <label class="form-check-label" for="siswaEditProfil">Edit Profil Sendiri</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="siswa" data-perm="input_pelanggaran" type="checkbox" id="siswaInputPelanggaran" <?= role_checked('siswa','input_pelanggaran'); ?>>
                                        <label class="form-check-label" for="siswaInputPelanggaran">Input Pelanggaran</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="siswa" data-perm="laporan" type="checkbox" id="siswaLaporan" <?= role_checked('siswa','laporan'); ?>>
                                        <label class="form-check-label" for="siswaLaporan">Akses Laporan</label>
                                    </div>
                                </div>

                                <div class="permission-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input role-checkbox" data-role="siswa" data-perm="pengaturan" type="checkbox" id="siswaPengaturan" <?= role_checked('siswa','pengaturan'); ?>>
                                        <label class="form-check-label" for="siswaPengaturan">Pengaturan Sistem</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Pengguna -->
    <div class="modal fade" id="tambahUserModal" tabindex="-1" aria-labelledby="tambahUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tambahUserModalLabel">Tambah Pengguna Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="tambah_user">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" required>
                        </div>

                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>

                        <div class="mb-3">
                            <label for="role" class="form-label">Role</label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="">Pilih Role</option>
                                <option value="admin">Admin</option>
                                <option value="guru">Guru</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="password-toggle">
                                <input type="password" class="form-control" id="password" name="password" required>
                                <span class="toggle-icon"><i class="fas fa-eye"></i></span>
                            </div>
                            <div class="form-text">Minimal 8 karakter</div>
                        </div>

                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Konfirmasi Password</label>
                            <div class="password-toggle">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <span class="toggle-icon"><i class="fas fa-eye"></i></span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Pengguna -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">Edit Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="edit_user">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Username:</strong> <span id="editCurrentUsername"></span> |
                            <strong>Role:</strong> <span id="editCurrentRole"></span>
                        </div>

                        <div class="mb-3">
                            <label for="edit_nama_lengkap" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="edit_nama_lengkap" name="nama_lengkap" required>
                        </div>

                        <div class="mb-3">
                            <label for="edit_username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="edit_username" name="username" required>
                        </div>

                        <div class="mb-3">
                            <label for="edit_role" class="form-label">Role</label>
                            <select class="form-select" id="edit_role" name="role" required>
                                <option value="">Pilih Role</option>
                                <option value="admin">Admin</option>
                                <option value="guru">Guru</option>
                                <option value="siswa">Siswa</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="edit_password" class="form-label">Password Baru (Opsional)</label>
                            <div class="password-toggle">
                                <input type="password" class="form-control" id="edit_password" name="password">
                                <span class="toggle-icon"><i class="fas fa-eye"></i></span>
                            </div>
                            <div class="form-text">Kosongkan jika tidak ingin mengubah password</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Detail Pengguna -->
    <div class="modal fade" id="detailUserModal" tabindex="-1" aria-labelledby="detailUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detailUserModalLabel">Detail Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="user-avatar mx-auto mb-3 bg-primary d-flex align-items-center justify-content-center text-white" style="width: 80px; height: 80px; font-size: 2rem;">
                            <i class="fas fa-user"></i>
                        </div>
                        <h4 id="detail_nama_lengkap"></h4>
                        <span class="badge role-badge" id="detail_role_badge"></span>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="40%"><strong>Username</strong></td>
                                    <td width="60%">: <span id="detail_username"></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Role</strong></td>
                                    <td>: <span id="detail_role"></span></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="40%"><strong>Status</strong></td>
                                    <td width="60%">: <span id="detail_status"></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Dibuat</strong></td>
                                    <td>: <span id="detail_created_at"></span></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="card-title mb-0">Informasi Tambahan</h6>
                        </div>
                        <div class="card-body">
                            <div id="detail_additional_info">
                                <!-- Informasi tambahan berdasarkan role -->
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-warning" id="btnEditFromDetail">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                </div>
            </div>
        </div>
    </div>

    <?php require '../src/template/footers.php'; ?>

    <!-- DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <!-- SweetAlert JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.min.js"></script>
    <script>
        $(document).ready(function() {
            // Auto-hide alerts
            $('.alert[data-auto-dismiss]').each(function() {
                var alert = $(this);
                var delay = parseInt(alert.data('auto-dismiss')) || 3000;
                setTimeout(function() {
                    alert.addClass('fade-out');
                    setTimeout(function() { alert.remove(); }, 500);
                }, delay);
            });

            $('.alert .btn-close').on('click', function() {
                var alert = $(this).closest('.alert');
                alert.addClass('fade-out');
                setTimeout(function() { alert.remove(); }, 500);
            });

            // Inisialisasi DataTable untuk user list jika ada
            if ($('#usersTable').length) {
                var table = $('#usersTable').DataTable({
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
                    order: [[0, 'asc']],
                    columnDefs: [
                        { responsivePriority: 0, targets: 2 }, // Nama Lengkap
                        { responsivePriority: 2, targets: 1 }, // Username
                        { responsivePriority: 3, targets: 3 }, // Role
                        { responsivePriority: 4, targets: 4 }, // Status
                        { responsivePriority: 5, targets: 5 }, // Tanggal Dibuat
                        { responsivePriority: 1, targets: 6 }, // Aksi
                        { responsivePriority: -1, targets: 0 } // No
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

                $('#filterStatus').on('change', function() {
                    table.column(4).search(this.value).draw();
                });
                $('#filterRole').on('change', function() {
                    table.column(3).search(this.value).draw();
                });
                $('#resetFilters').on('click', function() {
                    $('#filterStatus').val('');
                    $('#filterRole').val('');
                    table.columns().search('').draw();
                });
            }

            // Toggle password visibility
            $(document).on('click', '.toggle-icon', function(e) {
                e.preventDefault();
                var $icon = $(this).find('i');
                var $input = $(this).closest('.password-toggle').find('input');
                if ($input.attr('type') === 'password') {
                    $input.attr('type', 'text');
                    $icon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    $input.attr('type', 'password');
                    $icon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });

            // Validate tambah user modal passwords (if present)
            if (document.getElementById('tambahUserModal')) {
                document.getElementById('tambahUserModal').addEventListener('shown.bs.modal', function() {
                    var password = document.getElementById('password');
                    var confirmPassword = document.getElementById('confirm_password');
                    if (password && confirmPassword) {
                        confirmPassword.addEventListener('input', function() {
                            if (password.value !== confirmPassword.value) confirmPassword.setCustomValidity('Password tidak sesuai');
                            else confirmPassword.setCustomValidity('');
                        });
                    }
                });
            }

            // Ambil data user via AJAX dan tampilkan modal detail / edit
            window.viewUser = function(userId) {
                fetch('?action=get_user_data&id=' + encodeURIComponent(userId))
                    .then(function(res) { return res.json(); })
                    .then(function(user) {
                        $('#detail_nama_lengkap').text(user.nama_lengkap || '');
                        $('#detail_username').text(user.username || '');
                        $('#detail_role').text(user.role ? (user.role.charAt(0).toUpperCase() + user.role.slice(1)) : '');
                        $('#detail_status').text(user.status === 'aktif' ? 'Aktif' : 'Nonaktif');
                        $('#detail_created_at').text(user.created_at ? new Date(user.created_at).toLocaleDateString('id-ID', { day:'numeric', month:'long', year:'numeric' }) : '');

                        var badgeClass = '';
                        if (user.role === 'admin') badgeClass = 'badge-admin';
                        else if (user.role === 'guru') badgeClass = 'badge-guru';
                        else if (user.role === 'siswa') badgeClass = 'badge-siswa';
                        $('#detail_role_badge').removeClass().addClass('badge role-badge ' + badgeClass).text(user.role ? (user.role.charAt(0).toUpperCase() + user.role.slice(1)) : '');

                        var additionalInfo = '';
                        if (user.role === 'siswa' && user.nis) {
                            additionalInfo = '<p><strong>NIS:</strong> ' + user.nis + '</p><p><strong>Role:</strong> Siswa</p>';
                        } else {
                            additionalInfo = '<p><strong>Role:</strong> ' + (user.role ? (user.role.charAt(0).toUpperCase() + user.role.slice(1)) : '') + '</p><p><strong>Tipe Akun:</strong> Akun Manual</p>';
                        }
                        $('#detail_additional_info').html(additionalInfo);
                        $('#btnEditFromDetail').data('user-id', userId);
                        var detailModal = new bootstrap.Modal(document.getElementById('detailUserModal'));
                        detailModal.show();
                    }).catch(function(err){
                        console.error(err);
                        Swal.fire({ icon:'error', title:'Gagal', text:'Terjadi kesalahan saat mengambil data pengguna' });
                    });
            };

            $('#btnEditFromDetail').on('click', function() {
                var userId = $(this).data('user-id');
                $('#detailUserModal').modal('hide');
                setTimeout(function(){ editUser(userId); }, 500);
            });

            window.editUser = function(userId) {
                fetch('?action=get_user_data&id=' + encodeURIComponent(userId))
                    .then(function(res){ return res.json(); })
                    .then(function(user){
                        $('#edit_id').val(user.id || '');
                        $('#edit_nama_lengkap').val(user.nama_lengkap || '');
                        $('#edit_username').val(user.username || '');
                        $('#edit_role').val(user.role || '');
                        $('#editCurrentUsername').text(user.username || '');
                        $('#editCurrentRole').text(user.role ? (user.role.charAt(0).toUpperCase() + user.role.slice(1)) : '');
                        var editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
                        editModal.show();
                    }).catch(function(err){
                        console.error(err);
                        Swal.fire({ icon:'error', title:'Gagal', text:'Terjadi kesalahan saat mengambil data pengguna' });
                    });
            };

            // Change user status
            window.toggleStatus = function(userId, status) {
                var actionText = status === 'aktif' ? 'mengaktifkan' : 'menonaktifkan';
                Swal.fire({
                    title: 'Konfirmasi',
                    text: 'Apakah Anda yakin ingin ' + actionText + ' pengguna ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Ya, lanjutkan!',
                    cancelButtonText: 'Batal'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        var form = document.createElement('form');
                        form.method = 'POST';
                        form.style.display = 'none';
                        var a = document.createElement('input'); a.type='hidden'; a.name='action'; a.value='toggle_user_status'; form.appendChild(a);
                        var b = document.createElement('input'); b.type='hidden'; b.name='id'; b.value=userId; form.appendChild(b);
                        var c = document.createElement('input'); c.type='hidden'; c.name='status'; c.value=status; form.appendChild(c);
                        document.body.appendChild(form);
                        form.submit();
                    }
                });
            };

            // Delete user
            window.deleteUser = function(userId) {
                Swal.fire({
                    title: 'Konfirmasi Hapus',
                    text: 'Apakah Anda yakin ingin menghapus pengguna ini? Tindakan ini tidak dapat dibatalkan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        var form = document.createElement('form');
                        form.method = 'POST';
                        form.style.display = 'none';
                        var a = document.createElement('input'); a.type='hidden'; a.name='action'; a.value='hapus_user'; form.appendChild(a);
                        var b = document.createElement('input'); b.type='hidden'; b.name='id'; b.value=userId; form.appendChild(b);
                        document.body.appendChild(form);
                        form.submit();
                    }
                });
            };

            // Save role permissions (send JSON)
            function saveRolePermissions() {
                var perms = { admin: {}, guru: {}, siswa: {} };
                $('[data-role]').each(function() {
                    var role = $(this).data('role');
                    var perm = $(this).data('perm');
                    if (!role || !perm) return;
                    var checked = $(this).is(':checked') ? 1 : 0;
                    if (!perms[role]) perms[role] = {};
                    perms[role][perm] = checked;
                });

                fetch('?action=save_role_permissions', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(perms)
                }).then(function(res){ return res.json(); })
                .then(function(data){
                    if (data && data.status === 'ok') {
                        Swal.fire({ icon:'success', title:'Berhasil', text: data.message || 'Hak akses berhasil disimpan', timer:1500, showConfirmButton:false });
                    } else {
                        Swal.fire({ icon:'error', title:'Gagal', text: data.message || 'Gagal menyimpan hak akses' });
                    }
                }).catch(function(err){
                    console.error(err);
                    Swal.fire({ icon:'error', title:'Gagal', text:'Terjadi kesalahan komunikasi' });
                });
            }

            $('#saveRoleBtn').on('click', function(e){
                e.preventDefault();
                saveRolePermissions();
            });

            // Debug log for permission checkbox changes
            document.querySelectorAll('#roles .form-check-input:not(:disabled)').forEach(function(checkbox){
                checkbox.addEventListener('change', function() {
                    console.log('Pengubahan hak akses: ' + this.id + ' = ' + this.checked);
                });
            });
        });
    </script>
</body>
</html>