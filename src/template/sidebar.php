<?php
$current = basename($_SERVER['PHP_SELF']);

// Tentukan role saat ini (cari dari session)
$role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? null;

// Lokasi file permission
$permFile = __DIR__ . '/../../data/role_permissions.json';

// Default (should match default di pengaturan)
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

// Muat permissions (global) dan normalisasi
$rolePermissions = $defaultRolePermissions;
if ($role && file_exists($permFile)) {
    $raw = @file_get_contents($permFile);
    $decoded = @json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        // gabungkan aman: pastikan setiap role punya key yang ada di default
        foreach ($defaultRolePermissions as $r => $perms) {
            if (!isset($decoded[$r]) || !is_array($decoded[$r])) {
                $decoded[$r] = [];
            }
            foreach ($perms as $k => $v) {
                if (!array_key_exists($k, $decoded[$r])) {
                    $decoded[$r][$k] = $v;
                }
            }
        }
        $rolePermissions = array_merge($rolePermissions, $decoded);
    }
}

// helper: cek permission dengan fallback aman
function has_perm($role, $perm, $rolePermissions, $default = false) {
    if (!$role) return $default;
    return !empty($rolePermissions[$role][$perm]) ? true : false;
}

// Tentukan visibilitas item berdasarkan permission
$showReport = has_perm($role, 'laporan', $rolePermissions, ($role === 'admin'));
$showSettings = has_perm($role, 'pengaturan', $rolePermissions, ($role === 'admin'));
?>
<!-- Sidebar -->
 <div class="sidebar col-md-3 col-lg-2 d-md-block" id="sidebar">
     <div class="text-center mb-4">
         <h4><i class="fas fa-school"></i> SISPLANG</h4>
         <p>Sistem Pelanggaran Siswa</p>
     </div>

     <!-- Menu umum (ditampilkan untuk semua role yang login) -->
     <a href="index.php" class="<?= $current == 'index.php' ? 'active' : '' ?>"><i class="fas fa-home"></i> Dashboard</a>
     <a href="siswa.php" class="<?= $current == 'siswa.php' ? 'active' : '' ?>"><i class="fas fa-users"></i> Data Siswa</a>
     <a href="jenisPelanggaran.php" class="<?= $current == 'jenisPelanggaran.php' ? 'active' : '' ?>"><i class="fas fa-exclamation-triangle"></i> Jenis Pelanggaran</a>
     <a href="kelas.php" class="<?= $current == 'kelas.php' ? 'active' : '' ?>"><i class="fa-solid fa-book-bookmark"></i> Input Kelas</a>

     <!-- Menu berbasis permission -->
     <?php if ($showReport): ?>
     <a href="laporan.php" class="<?= $current == 'laporan.php' ? 'active' : '' ?>"><i class="fas fa-chart-bar"></i> Laporan</a>
     <?php endif; ?>

     <?php if ($showSettings): ?>
     <a href="pengaturan.php" class="<?= $current == 'pengaturan.php' ? 'active' : '' ?>"><i class="fas fa-cog"></i> Pengaturan</a>
     <?php endif; ?>

     <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
 </div>