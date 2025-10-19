<?php
session_start();
require './src/functions.php';
$conn = connectDB();

// Proses login jika request adalah POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Set header untuk JSON
    header('Content-Type: application/json');

    // Ambil input dari form
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validasi input
    if (empty($username) || empty($password)) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Username dan password wajib diisi.'
        ]);
        exit;
    }

    // Batasi percobaan login dengan timeout 5 menit (5 kesempatan)
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['last_login_attempt'] = time();
        $_SESSION['is_locked'] = false;
    }

    // Cek apakah user sudah melebihi batas percobaan (TIDAK boleh lebih dari 5)
    if ($_SESSION['login_attempts'] >= 5 || $_SESSION['is_locked']) {
        // Cek apakah sudah lewat 5 menit (300 detik)
        $time_since_last_attempt = time() - $_SESSION['last_login_attempt'];

        if ($time_since_last_attempt < 300) { // 300 detik = 5 menit
            $remaining_time = 300 - $time_since_last_attempt;
            $minutes = floor($remaining_time / 60);
            $seconds = $remaining_time % 60;

            echo json_encode([
                'status' => 'locked',
                'message' => "Kesempatan habis! Coba lagi dalam {$minutes} menit {$seconds} detik.",
                'attempts_remaining' => 0,
                'is_locked' => true,
                'lock_time_remaining' => $remaining_time
            ]);
            exit;
        } else {
            // Reset percobaan login jika sudah lewat 5 menit
            $_SESSION['login_attempts'] = 0;
            $_SESSION['last_login_attempt'] = time();
            $_SESSION['is_locked'] = false;
        }
    }

    // Gunakan prepared statement untuk keamanan
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND status = 'aktif' LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // Verifikasi password
    if ($user && password_verify($password, $user['password'])) {
        // Reset percobaan login
        $_SESSION['login_attempts'] = 0;
        $_SESSION['last_login_attempt'] = time();
        $_SESSION['is_locked'] = false;

        // Set session
        $_SESSION['login'] = true;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['role'] = $user['role'];

        echo json_encode([
            'status' => 'success',
            'message' => 'Login berhasil!',
            'role' => $user['role'],
            'attempts_remaining' => 5,
            'is_locked' => false
        ]);
    } else {
        // Increment percobaan login dan update waktu terakhir
        $_SESSION['login_attempts']++;
        $_SESSION['last_login_attempt'] = time();

        // Hitung sisa percobaan (TIDAK boleh negatif) - sekarang 5 kesempatan
        $remaining_attempts = max(0, 5 - $_SESSION['login_attempts']);

        // Jika sudah mencapai batas maksimum
        if ($_SESSION['login_attempts'] >= 5) {
            $_SESSION['is_locked'] = true; // Set locked status
            $message = "Kesempatan habis! Akun terkunci sementara selama 5 menit.";
            $status = 'locked';
        } else {
            $message = "Username atau password salah. Sisa percobaan: {$remaining_attempts} kali.";
            $status = 'error';
        }

        echo json_encode([
            'status' => $status,
            'message' => $message,
            'attempts_remaining' => $remaining_attempts,
            'is_locked' => $_SESSION['is_locked']
        ]);
    }
    exit;
}

// Cek status locked saat halaman dimuat (untuk handle page refresh)
$isCurrentlyLocked = false;
$lockTimeRemaining = 0;

if (isset($_SESSION['is_locked']) && $_SESSION['is_locked']) {
    $time_since_last_attempt = time() - $_SESSION['last_login_attempt'];
    if ($time_since_last_attempt < 300) {
        $isCurrentlyLocked = true;
        $lockTimeRemaining = 300 - $time_since_last_attempt;
    } else {
        // Reset jika sudah lewat 5 menit
        $_SESSION['login_attempts'] = 0;
        $_SESSION['last_login_attempt'] = time();
        $_SESSION['is_locked'] = false;
    }
}

// Jika user sudah login, redirect ke halaman yang sama untuk semua role
if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    header('Location: ./pages/index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Pelanggaran Siswa</title>
    <link rel="icon" type="image/svg+xml" href='data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><!--!Font Awesome Free v7.1.0 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2025 Fonticons, Inc.--><path d="M64 192C28.7 192 0 220.7 0 256L0 512C0 547.3 28.7 576 64 576L340 576C329.5 561.4 321 545.3 314.9 528L224 528L224 440C224 417.9 241.9 400 264 400L312 400C313 400 313.9 400 314.9 400.1C341.2 325.5 412.4 272 496 272C524.6 272 551.6 278.2 576 289.4L576 256C576 220.7 547.3 192 512 192L448 192L320.1 76.9C301.8 60.5 274.1 60.5 255.9 76.9L128 192L64 192zM128 432C128 440.8 120.8 448 112 448L80 448C71.2 448 64 440.8 64 432L64 400C64 391.2 71.2 384 80 384L112 384C120.8 384 128 391.2 128 400L128 432zM112 320L80 320C71.2 320 64 312.8 64 304L64 272C64 263.2 71.2 256 80 256L112 256C120.8 256 128 263.2 128 272L128 304C128 312.8 120.8 320 112 320zM288 192C323.3 192 352 220.7 352 256C352 291.3 323.3 320 288 320C252.7 320 224 291.3 224 256C224 220.7 252.7 192 288 192zM496 608C575.5 608 640 543.5 640 464C640 384.5 575.5 320 496 320C416.5 320 352 384.5 352 464C352 543.5 416.5 608 496 608zM496 508C507 508 516 517 516 528C516 539 507 548 496 548C485 548 476 539 476 528C476 517 485 508 496 508zM496 368C504.8 368 512 375.2 512 384L512 464C512 472.8 504.8 480 496 480C487.2 480 480 472.8 480 464L480 384C480 375.2 487.2 368 496 368z"/></svg>'>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #ecf0f1;
            --success: #27ae60;
            --danger: #e74c3c;
            --warning: #f39c12;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        /* Background animation */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image:
                radial-gradient(circle at 10% 20%, rgba(255, 255, 255, 0.05) 0%, transparent 20%),
                radial-gradient(circle at 90% 80%, rgba(255, 255, 255, 0.07) 0%, transparent 20%);
            animation: backgroundMove 20s ease-in-out infinite;
        }

        @keyframes backgroundMove {

            0%,
            100% {
                transform: translate(0, 0);
            }

            50% {
                transform: translate(-20px, -20px);
            }
        }

        .login-container {
            background-color: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
            z-index: 10;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }

        .login-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 28px 16px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .login-header::after {
            content: '';
            position: absolute;
            bottom: -20px;
            left: 0;
            width: 100%;
            height: 40px;
            background: white;
            border-radius: 50% 50% 0 0;
        }

        .login-header h2 {
            margin-bottom: 10px;
            font-weight: 700;
            font-size: 2rem;
            letter-spacing: 1px;
            position: relative;
            z-index: 1;
        }

        .login-header p {
            opacity: 0.9;
            margin-bottom: 0;
            font-size: 1rem;
            position: relative;
            z-index: 1;
        }

        .login-header i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            display: block;
            opacity: 0.9;
        }

        .login-body {
            padding: 22px 14px;
            position: relative;
        }

        .alert-container {
            position: absolute;
            top: -25px;
            left: 10px;
            right: 10px;
            z-index: 100;
        }

        .form-label {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 8px;
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group-text {
            background-color: var(--accent);
            border: 1px solid #ddd;
            border-right: none;
            color: var(--primary);
        }

        .form-control {
            border: 1px solid #ddd;
            border-left: none;
            padding: 12px 15px;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
        }

        .form-check-input {
            margin-top: 0.25rem;
        }

        .form-check-label {
            font-size: 0.95rem;
            color: #555;
        }

        .btn-login {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border: none;
            color: white;
            padding: 14px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1rem;
            letter-spacing: 0.5px;
            transition: all 0.4s ease;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
            margin-top: 10px;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .btn-login:disabled {
            background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .btn-login:active {
            transform: translateY(1px);
        }

        .btn-login:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 7px 20px rgba(52, 152, 219, 0.4);
            background: linear-gradient(135deg, #1a2530 0%, #2980b9 100%);
        }

        .btn-login::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
            z-index: -1;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .login-footer {
            text-align: center;
            padding: 20px;
            background-color: #f8f9fa;
            border-top: 1px solid #eee;
            font-size: 0.9rem;
            color: #666;
        }

        /* Alert styling */
        .alert {
            border-radius: 10px;
            padding: 12px 15px;
            margin-bottom: 0;
            border: none;
            font-size: 0.9rem;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .alert-success {
            background-color: rgba(39, 174, 96, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-danger {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .alert-warning {
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--warning);
            border-left: 4px solid var(--warning);
        }

        /* Floating particles animation */
        .particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 1;
        }

        .particle {
            position: absolute;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 15s infinite linear;
        }

        @keyframes float {
            0% {
                transform: translateY(100vh) translateX(0);
                opacity: 0;
            }

            10% {
                opacity: 1;
            }

            90% {
                opacity: 1;
            }

            100% {
                transform: translateY(-100vh) translateX(100px);
                opacity: 0;
            }
        }

        /* Password toggle button */
        .password-toggle {
            background-color: var(--accent);
            border: 1px solid #ddd;
            border-left: none;
            cursor: pointer;
            color: var(--primary);
        }

        /* Loading spinner */
        .spinner-border-sm {
            width: 1rem;
            height: 1rem;
        }

        /* Attempt counter styling */
        .attempt-counter {
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
            text-align: center;
            min-height: 20px;
        }

        .attempt-counter.danger {
            color: var(--danger);
            font-weight: 600;
        }

        /* Countdown timer styling */
        .countdown-timer {
            background-color: rgba(231, 76, 60, 0.1);
            border: 1px solid var(--danger);
            border-radius: 8px;
            padding: 10px;
            margin-top: 15px;
            text-align: center;
            font-size: 0.9rem;
            color: var(--danger);
        }

        .countdown-timer i {
            margin-right: 5px;
        }

        /* Responsive adjustments */
        @media (max-width: 576px) {
            body {
                padding: 10px;
            }

            .login-container {
                max-width: 80%;
            }

            .login-header {
                padding: 22px 12px;
            }

            .login-header h2 {
                font-size: 1.5rem;
                margin-bottom: 5px;
            }

            .login-header p {
                font-size: 0.9rem;
            }

            .login-header i {
                font-size: 1.8rem;
                margin-bottom: 10px;
            }

            .login-body {
                padding: 18px 12px;
            }

            .form-label {
                font-size: 0.9rem;
                margin-bottom: 5px;
            }

            .form-control {
                padding: 10px 12px;
                font-size: 0.9rem;
            }

            .input-group-text {
                padding: 10px;
            }

            .form-check-label {
                font-size: 0.85rem;
            }

            .btn-login {
                padding: 12px;
                font-size: 0.9rem;
            }

            .login-footer {
                padding: 15px;
                font-size: 0.8rem;
            }

            .alert {
                padding: 10px 12px;
                font-size: 0.85rem;
            }
        }
    </style>
</head>

<body>
    <!-- Floating particles background -->
    <div class="particles" id="particles"></div>

    <div class="login-container">
        <div class="login-header">
            <i class="fas fa-school"></i>
            <h2>SISPLANG</h2>
            <p>Sistem Pelanggaran Siswa</p>
        </div>

        <div class="login-body">
            <!-- Container untuk alert messages -->
            <div class="alert-container" id="alertContainer"></div>

            <form id="loginForm">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" class="form-control" id="username" placeholder="Masukkan username" value="" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" placeholder="Masukkan password" value="" required>
                        <span class="input-group-text password-toggle" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="rememberMe">
                    <label class="form-check-label" for="rememberMe">Ingat saya</label>
                </div>

                <div class="attempt-counter" id="attemptCounter"></div>
                <div class="countdown-timer" id="countdownTimer" style="display: none;"></div>

                <button type="submit" class="btn btn-login text-light w-100" id="loginButton">
                    <i class="fas fa-sign-in-alt me-2"></i> Masuk
                </button>
            </form>
        </div>

        <div class="login-footer">
            <p class="fw-semibold"><b>&copy;</b> <?= date('Y'); ?> Sistem Pelanggaran Sekolah</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Create floating particles
            const particlesContainer = document.getElementById('particles');
            const particleCount = 15;

            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';

                // Random size
                const size = Math.random() * 10 + 5;
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;

                // Random position
                particle.style.left = `${Math.random() * 100}%`;

                // Random animation delay and duration
                particle.style.animationDelay = `${Math.random() * 15}s`;
                particle.style.animationDuration = `${Math.random() * 15 + 15}s`;

                particlesContainer.appendChild(particle);
            }

            // Password toggle functionality
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');

            togglePassword.addEventListener('click', function() {
                // Toggle the type attribute
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);

                // Toggle the eye icon
                const icon = this.querySelector('i');
                if (type === 'password') {
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                } else {
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                }
            });

            const loginForm = document.getElementById('loginForm');
            const alertContainer = document.getElementById('alertContainer');
            const attemptCounter = document.getElementById('attemptCounter');
            const countdownTimer = document.getElementById('countdownTimer');
            const loginButton = document.getElementById('loginButton');

            // Track login attempts on client side - sekarang 5 kesempatan
            let clientAttempts = 0;
            let isLocked = false;
            let countdownInterval = null;

            // Check if account is already locked on page load
            const isCurrentlyLocked = <?= $isCurrentlyLocked ? 'true' : 'false' ?>;
            const lockTimeRemaining = <?= $lockTimeRemaining ?>;

            if (isCurrentlyLocked && lockTimeRemaining > 0) {
                isLocked = true;
                updateAttemptCounter(0);
                const minutes = Math.floor(lockTimeRemaining / 60);
                const seconds = lockTimeRemaining % 60;
                showCountdownTimer(minutes, seconds);
                loginButton.disabled = true;
                showAlert('danger', 'Akun terkunci sementara. Silakan tunggu.');
            }

            // Function to update attempt counter display - sekarang 5 kesempatan
            function updateAttemptCounter(attempts) {
                // Update client attempts from server response
                if (attempts !== undefined) {
                    clientAttempts = 5 - attempts;
                }

                const remaining = Math.max(0, 5 - clientAttempts);

                if (remaining > 0) {
                    attemptCounter.innerHTML = `<i class="fas fa-exclamation-triangle text-warning me-1"></i>Percobaan tersisa: ${remaining} kali`;
                    attemptCounter.className = 'attempt-counter';
                    if (remaining === 1) {
                        attemptCounter.classList.add('danger');
                    }
                } else {
                    attemptCounter.innerHTML = `<i class="fas fa-times-circle text-danger me-1"></i><strong>Kesempatan habis!</strong>`;
                    attemptCounter.className = 'attempt-counter danger';
                }
            }

            // Function to show countdown timer
            function showCountdownTimer(minutes, seconds) {
                let totalSeconds = minutes * 60 + seconds;

                countdownTimer.style.display = 'block';
                countdownTimer.innerHTML = `
                    <i class="fas fa-clock"></i>
                    <span id="countdownText">Tunggu ${minutes} menit ${seconds} detik</span>
                `;

                // Clear existing interval
                if (countdownInterval) {
                    clearInterval(countdownInterval);
                }

                // Start countdown
                countdownInterval = setInterval(() => {
                    totalSeconds--;

                    if (totalSeconds <= 0) {
                        clearInterval(countdownInterval);
                        countdownTimer.style.display = 'none';
                        isLocked = false;
                        clientAttempts = 0;
                        updateAttemptCounter(5); // Reset ke 5 kesempatan
                        loginButton.disabled = false;
                        showAlert('warning', 'Waktu tunggu telah berakhir. Silakan coba login kembali.');
                        return;
                    }

                    const mins = Math.floor(totalSeconds / 60);
                    const secs = totalSeconds % 60;
                    document.getElementById('countdownText').textContent = `Tunggu ${mins} menit ${secs} detik`;
                }, 1000);
            }

            // Function to show alert
            function showAlert(type, message, duration = 5000) {
                // Remove any existing alerts
                alertContainer.innerHTML = '';

                // Create alert element
                const alertDiv = document.createElement('div');
                alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
                alertDiv.innerHTML = `
                    <div class="d-flex align-items-center">
                        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'exclamation-circle'} me-2"></i>
                        <div>${message}</div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                `;

                // Add to alert container
                alertContainer.appendChild(alertDiv);

                // Auto remove after specified duration
                setTimeout(() => {
                    if (alertDiv.parentNode) {
                        const bsAlert = new bootstrap.Alert(alertDiv);
                        bsAlert.close();
                    }
                }, duration);
            }

            loginForm.addEventListener('submit', function(e) {
                e.preventDefault();

                // Jika terkunci, jangan proses
                if (isLocked) {
                    showAlert('danger', 'Akun terkunci sementara. Silakan tunggu.');
                    return;
                }

                const username = document.getElementById('username').value.trim();
                const password = document.getElementById('password').value;

                // Validasi sederhana
                if (!username || !password) {
                    showAlert('danger', 'Username dan password harus diisi');
                    return;
                }

                // Tampilkan loading
                const originalText = loginButton.innerHTML;
                loginButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
                loginButton.disabled = true;

                // Kirim data ke server menggunakan fetch API
                fetch(window.location.href, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `username=${encodeURIComponent(username)}&password=${encodeURIComponent(password)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showAlert('success', data.message);

                            // Redirect ke halaman yang sama untuk semua role
                            setTimeout(() => {
                                window.location.href = './pages/index.php';
                            }, 1500);
                        } else if (data.status === 'locked') {
                            // Account is locked
                            isLocked = true;
                            updateAttemptCounter(0);

                            // Show countdown timer if lock time remaining is provided
                            if (data.lock_time_remaining) {
                                const minutes = Math.floor(data.lock_time_remaining / 60);
                                const seconds = data.lock_time_remaining % 60;
                                showCountdownTimer(minutes, seconds);
                            }

                            showAlert('danger', data.message);
                            loginButton.disabled = true;
                        } else {
                            // Update attempt counter from server response
                            updateAttemptCounter(data.attempts_remaining);

                            showAlert('danger', data.message);
                            loginButton.innerHTML = originalText;
                            loginButton.disabled = false;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showAlert('danger', 'Terjadi kesalahan. Silakan coba lagi.');
                        loginButton.innerHTML = originalText;
                        loginButton.disabled = false;
                    });
            });
        });
    </script>
</body>

</html>