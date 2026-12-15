<?php
/**
 * Authentication and Authorization Guard
 */

require_once __DIR__ . '/app.php';

function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function current_user() {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'        => $_SESSION['user_id'] ?? null,
        'username'  => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['role'] ?? 'kasir',
    ];
}

function check_login() {
    if (!is_logged_in()) {
        flash_set('warning', 'Silakan login terlebih dahulu untuk mengakses sistem.');
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

function check_role($allowed_roles = ['admin']) {
    check_login();
    $user = current_user();
    
    if (!is_array($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    
    if (!in_array($user['role'], $allowed_roles)) {
        // Render 403 Access Denied page
        http_response_code(403);
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Akses Ditolak - <?= APP_NAME; ?></title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
            <style>
                body { background-color: #0f172a; color: #f8fafc; font-family: system-ui, -apple-system, sans-serif; }
                .card { background-color: #1e293b; border: 1px solid #334155; border-radius: 12px; }
            </style>
        </head>
        <body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
            <div class="card p-4 shadow-lg text-center" style="max-width: 480px; width: 100%;">
                <div class="mb-3 text-danger">
                    <i class="bi bi-shield-slash display-2"></i>
                </div>
                <h4 class="fw-bold mb-2">Akses Ditolak (403)</h4>
                <p class="text-secondary small mb-4">
                    Maaf, akun Anda dengan hak akses <strong><?= strtoupper(htmlspecialchars($user['role'])); ?></strong> tidak memiliki izin untuk membuka halaman ini.
                </p>
                <div class="d-grid gap-2">
                    <a href="<?= BASE_URL; ?>dashboard.php" class="btn btn-primary fw-semibold">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}

function is_admin() {
    $user = current_user();
    return $user && $user['role'] === 'admin';
}
