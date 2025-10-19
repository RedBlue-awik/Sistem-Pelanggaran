<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sistem Pelanggaran Siswa</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="icon" type="image/svg+xml" href='data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><!--!Font Awesome Free v7.1.0 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2025 Fonticons, Inc.--><path d="M64 192C28.7 192 0 220.7 0 256L0 512C0 547.3 28.7 576 64 576L340 576C329.5 561.4 321 545.3 314.9 528L224 528L224 440C224 417.9 241.9 400 264 400L312 400C313 400 313.9 400 314.9 400.1C341.2 325.5 412.4 272 496 272C524.6 272 551.6 278.2 576 289.4L576 256C576 220.7 547.3 192 512 192L448 192L320.1 76.9C301.8 60.5 274.1 60.5 255.9 76.9L128 192L64 192zM128 432C128 440.8 120.8 448 112 448L80 448C71.2 448 64 440.8 64 432L64 400C64 391.2 71.2 384 80 384L112 384C120.8 384 128 391.2 128 400L128 432zM112 320L80 320C71.2 320 64 312.8 64 304L64 272C64 263.2 71.2 256 80 256L112 256C120.8 256 128 263.2 128 272L128 304C128 312.8 120.8 320 112 320zM288 192C323.3 192 352 220.7 352 256C352 291.3 323.3 320 288 320C252.7 320 224 291.3 224 256C224 220.7 252.7 192 288 192zM496 608C575.5 608 640 543.5 640 464C640 384.5 575.5 320 496 320C416.5 320 352 384.5 352 464C352 543.5 416.5 608 496 608zM496 508C507 508 516 517 516 528C516 539 507 548 496 548C485 548 476 539 476 528C476 517 485 508 496 508zM496 368C504.8 368 512 375.2 512 384L512 464C512 472.8 504.8 480 496 480C487.2 480 480 472.8 480 464L480 384C480 375.2 487.2 368 496 368z"/></svg>'>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
<style>
    :root {
        --primary: #3b5998;
        --secondary: #8b9dc3;
        --accent: #dfe3ee;
        --danger: #dc3545;
        --success: #28a745;
        --warning: #ffc107;
        --info: #17a2b8;
    }

    body {
        background-color: #f8f9fa;
        font-family: 'Poppins', Tahoma, Geneva, Verdana, sans-serif;
    }

    .sidebar {
        background-color: var(--primary);
        color: white;
        min-height: 100vh;
        padding-top: 30px;
        position: fixed;
        left: 0;
        top: 0;
        width: 250px;
        transition: left 0.3s;
        z-index: 1040;
    }

    .sidebar.collapsed {
        left: -250px;
    }

    .sidebar a {
        color: white;
        padding: 15px 20px;
        display: block;
        text-decoration: none;
        transition: 0.3s;
    }

    .sidebar a:hover {
        background-color: var(--secondary);
    }

    .sidebar a.active {
        background-color: var(--secondary);
        border-left: 4px solid white;
    }

    .main-content {
        margin-left: 250px;
        padding: 20px;
        transition: margin-left 0.3s;
    }

    @media (max-width: 991.98px) {
        .sidebar {
            left: -250px;
        }

        .sidebar.show {
            left: 0;
        }

        .main-content {
            margin-left: 0;
        }

        .navbar-toggler {
            border: none;
            background: transparent;
            font-size: 1.5rem;
            color: var(--primary);
            display: block;
        }
    }

    .navbar {
        background-color: white;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .table th {
        background-color: var(--accent);
    }

    .table-striped>tbody>tr:nth-of-type(odd) {
        background-color: #f8f9fa !important;
    }

    .table-hover>tbody>tr:hover {
        background-color: #e9ecef !important;
    }

    /* Navbar Styles */
    .navbar {
        background-color: #fff;
        border-bottom: 1px solid rgba(0, 0, 0, .1);
        transition: all 0.3s ease;
    }

    .navbar-light .navbar-toggler {
        border: none;
        color: rgba(0, 0, 0, .5);
    }

    .navbar-light .navbar-toggler:focus {
        box-shadow: none;
    }

    /* User Dropdown Styles */
    .user-dropdown {
        padding: 8px 12px;
        border-radius: 8px;
        transition: all 0.3s ease;
        border: 1px solid transparent;
    }

    .user-dropdown:hover {
        background-color: rgba(0, 0, 0, .03);
        border-color: rgba(0, 0, 0, .1);
    }

    .user-dropdown::after {
        display: none;
    }

    .user-avatar {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background-color: #f8f9fa;
    }

    .user-avatar i {
        font-size: 24px;
        color: #6c757d;
    }

    .user-info {
        display: flex;
        flex-direction: column;
    }

    .user-name {
        font-weight: 600;
        color: #212529;
        line-height: 1.2;
    }

    .user-role {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Dropdown Menu Styles */
    .dropdown-menu {
        min-width: 280px;
        padding: 0;
        margin-top: 0.5rem;
        border-radius: 12px;
        overflow: hidden;
    }

    .dropdown-menu-animated {
        animation: dropdownOpen 0.3s ease-out;
        transform-origin: top right;
    }

    @keyframes dropdownOpen {
        0% {
            opacity: 0;
            transform: scale(0.95) translateY(-10px);
        }

        100% {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    .dropdown-header {
        padding: 15px 20px;
        background-color: #f8f9fa;
        border-bottom: 1px solid rgba(0, 0, 0, .05);
    }

    .dropdown-header h6 {
        font-size: 1rem;
        font-weight: 600;
    }

    .dropdown-header p {
        font-size: 0.8rem;
    }

    .dropdown-item {
        padding: 10px 20px;
        font-size: 0.9rem;
        color: #495057;
        transition: all 0.2s ease;
        border-left: 3px solid transparent;
    }

    .dropdown-item:hover {
        background-color: #f8f9fa;
        color: #212529;
        border-left-color: #0d6efd;
        padding-left: 25px;
    }

    .dropdown-item i {
        width: 20px;
        text-align: center;
    }

    .dropdown-divider {
        margin: 0;
        border-top: 1px solid rgba(0, 0, 0, .05);
    }

    .dropdown-item.text-danger {
        color: #dc3545;
    }

    .dropdown-item.text-danger:hover {
        background-color: rgba(220, 53, 69, 0.1);
        color: #dc3545;
        border-left-color: #dc3545;
    }

    /* Badge styles */
    .badge {
        font-size: 0.7rem;
        padding: 0.25rem 0.5rem;
    }

    /* Responsive adjustments */
    @media (max-width: 576px) {
        .user-info {
            display: none;
        }

        .dropdown-menu {
            min-width: 250px;
        }

        .dropdown-header {
            padding: 12px 15px;
        }

        .dropdown-header .avatar-lg {
            width: 40px;
            height: 40px;
        }

        .dropdown-header .avatar-lg i {
            font-size: 28px;
        }

        .dropdown-header h6 {
            font-size: 0.9rem;
        }

        .dropdown-header p {
            font-size: 0.75rem;
        }

        .dropdown-item {
            padding: 8px 15px;
            font-size: 0.85rem;
        }
    }
</style>