<?php
/**
 * Modern Login Page
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    header('Location: ' . BASE_URL . 'dashboard.php');
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error_message = 'Silakan masukkan username dan password.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] !== 'aktif') {
                    $error_message = 'Akun Anda dinonaktifkan. Silakan hubungi administrator.';
                } else {
                    // Set session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role'];

                    flash_set('success', 'Selamat datang kembali, ' . htmlspecialchars($user['full_name']) . '!');
                    header('Location: ' . BASE_URL . 'dashboard.php');
                    exit;
                }
            } else {
                $error_message = 'Username atau password yang Anda masukkan salah.';
            }
        } catch (Exception $e) {
            $error_message = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}

$store_name = get_setting($pdo, 'store_name', APP_NAME);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Sistem - <?= htmlspecialchars($store_name); ?></title>
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            padding: 20px;
        }
        .login-card {
            background-color: #ffffff;
            border-radius: 16px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
            max-width: 440px;
            width: 100%;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .login-header {
            background: #0f172a;
            color: #ffffff;
            padding: 2.5rem 2rem 2rem 2rem;
            text-align: center;
            position: relative;
        }
        .login-brand-icon {
            width: 58px;
            height: 58px;
            border-radius: 14px;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.85rem;
            color: #fff;
            margin-bottom: 1rem;
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.4);
        }
        .login-body {
            padding: 2.25rem 2rem 2rem 2rem;
        }
        .form-control {
            border-radius: 8px;
            padding: 0.7rem 0.9rem;
            font-size: 0.95rem;
            border-color: #cbd5e1;
        }
        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .btn-primary {
            background-color: #2563eb;
            border-color: #2563eb;
            border-radius: 8px;
            padding: 0.75rem;
            font-weight: 600;
        }
        .btn-primary:hover {
            background-color: #1d4ed8;
            border-color: #1d4ed8;
        }
        .demo-chip {
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.78rem;
        }
        .demo-chip:hover {
            background-color: #e2e8f0 !important;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <div class="login-brand-icon">
            <i class="bi bi-box-seam-fill"></i>
        </div>
        <h4 class="fw-bold mb-1"><?= htmlspecialchars($store_name); ?></h4>
        <p class="text-secondary small mb-0">Sistem Informasi Manajemen Stok & Kasir</p>
    </div>

    <div class="login-body">
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger py-2 px-3 small d-flex align-items-center mb-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div><?= htmlspecialchars($error_message); ?></div>
            </div>
        <?php endif; ?>

        <?php $flash = flash_get(); ?>
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type']; ?> py-2 px-3 small d-flex align-items-center mb-3" role="alert">
                <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                <div><?= $flash['message']; ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label for="username" class="form-label small fw-semibold text-secondary">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" id="username" name="username" placeholder="Masukkan username" required autofocus value="<?= htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label small fw-semibold text-secondary">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control border-start-0 border-end-0 ps-0" id="password" name="password" placeholder="Masukkan password" required>
                    <button class="btn btn-light border border-start-0 text-muted" type="button" id="togglePasswordBtn">
                        <i class="bi bi-eye" id="togglePasswordIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 shadow-sm mb-4">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
            </button>
        </form>

        <!-- Demo Account Quick Fill Helper -->
        <div class="border-top pt-3 text-center">
            <span class="text-muted small d-block mb-2">Akun Demo Cepat:</span>
            <div class="d-flex justify-content-center gap-2">
                <button type="button" class="btn btn-light border btn-sm demo-chip" onclick="fillDemo('admin', 'admin123')">
                    <i class="bi bi-shield-lock-fill text-primary me-1"></i> Admin
                </button>
                <button type="button" class="btn btn-light border btn-sm demo-chip" onclick="fillDemo('kasir', 'kasir123')">
                    <i class="bi bi-calculator-fill text-success me-1"></i> Kasir
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Toggle Password visibility
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('togglePasswordIcon');

    toggleBtn.addEventListener('click', () => {
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleIcon.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            toggleIcon.classList.replace('bi-eye-slash', 'bi-eye');
        }
    });

    // Fill demo credentials
    function fillDemo(user, pass) {
        document.getElementById('username').value = user;
        document.getElementById('password').value = pass;
    }
</script>

</body>
</html>
