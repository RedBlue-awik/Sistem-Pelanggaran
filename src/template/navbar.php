<!-- Navbar Minimalis -->
<nav class="navbar navbar-expand-lg navbar-light mb-4 sticky-top shadow-sm">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        <div class="d-flex align-items-center ms-auto">
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" id="dropdownUser" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="position-relative">
                        <div class="avatar-sm bg-<?= $_SESSION['role'] === 'admin' ? 'danger' : ($_SESSION['role'] === 'guru' ? 'info' : 'success'); ?> rounded-circle d-flex align-items-center justify-content-center text-white fw-bold">
                            <?= strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                        </div>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                    <li class="dropdown-header p-3">
                        <div class="d-flex align-items-center">
                            <div class="avatar-md bg-<?= $_SESSION['role'] === 'admin' ? 'danger' : ($_SESSION['role'] === 'guru' ? 'info' : 'success'); ?> rounded-circle d-flex align-items-center justify-content-center text-white fw-bold me-3">
                                <?= strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                            </div>
                            <div>
                                <h6 class="mb-1"><?= $_SESSION['nama_lengkap']; ?></h6>
                                <p class="mb-1 small text-muted">@<?= $_SESSION['username']; ?></p>
                                <span class="badge bg-<?= $_SESSION['role'] === 'admin' ? 'danger' : ($_SESSION['role'] === 'guru' ? 'info' : 'success'); ?> small">
                                    <?= ucfirst($_SESSION['role']); ?>
                                </span>
                            </div>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item" href="../pages/notif.php">
                            <i class="fas fa-bell me-2 text-warning"></i>Peringatan
                        </a>
                    </li>
                    <?php if ($_SESSION['role'] === 'admin') : ?>
                        <li>
                            <a class="dropdown-item" href="../pages/pengaturan.php">
                                <i class="fas fa-cog me-2 text-secondary"></i>Pengaturan
                            </a>
                        </li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<style>
/* Avatar Sizes */
.avatar-sm {
    width: 32px;
    height: 32px;
    font-size: 0.875rem;
}

.avatar-md {
    width: 48px;
    height: 48px;
    font-size: 1.25rem;
}

/* Dropdown Styling */
.dropdown-menu {
    min-width: 250px;
    border-radius: 10px;
}

.dropdown-header {
    background: transparent;
}

.dropdown-item {
    padding: 0.5rem 1rem;
    border-radius: 6px;
    margin: 0 0.25rem;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
}

/* Badge Styling */
.badge {
    font-size: 0.7rem;
    padding: 0.25em 0.6em;
}

/* Responsive */
@media (max-width: 576px) {
    .avatar-sm {
        width: 36px;
        height: 36px;
    }
    
    .dropdown-menu {
        min-width: 220px;
    }
}

/* Color System */
.bg-danger { background-color: #dc3545 !important; }
.bg-info { background-color: #0dcaf0 !important; }
.bg-success { background-color: #198754 !important; }
</style>