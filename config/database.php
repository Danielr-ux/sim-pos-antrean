<?php
/**
 * Database Configuration (PDO)
 * SIM POS & Manajemen Stok Bengkel
 */

$db_host = '127.0.0.1';
$db_port = '3306';
$db_name = 'sim_pos_antrean';
$db_user = 'root';
$db_pass = '';
$db_charset = 'utf8mb4';

$dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset={$db_charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    // Calculate root path for setup redirect
    $current_script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $subdirs = ['pos', 'products', 'reports', 'settings', 'stock', 'users', 'config', 'includes', 'database', 'assets'];
    $base_path = $script_dir;
    foreach ($subdirs as $sub) {
        if (preg_match('#/' . preg_quote($sub, '#') . '(/.*)?$#i', $base_path)) {
            $base_path = preg_replace('#/' . preg_quote($sub, '#') . '(/.*)?$#i', '', $base_path);
            break;
        }
    }
    $base_path = rtrim($base_path, '/');
    $setup_url = ($base_path === '' ? '' : $base_path) . '/setup.php';

    // Check if error is database unknown (code 1049)
    if ($e->getCode() == 1049) {
        if ($current_script !== 'setup.php') {
            header('Location: ' . $setup_url);
            exit;
        }
    }
    
    // For other connection errors, render an informative modern error page
    $db_error = $e->getMessage();
    if ($current_script !== 'setup.php') {
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Koneksi Database Gagal - SIM POS</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
            <style>
                body { background-color: #0f172a; color: #f8fafc; font-family: system-ui, -apple-system, sans-serif; }
                .card { background-color: #1e293b; border: 1px solid #334155; border-radius: 12px; }
            </style>
        </head>
        <body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
            <div class="card p-4 shadow-lg text-center" style="max-width: 520px; width: 100%;">
                <div class="mb-3 text-warning">
                    <i class="bi bi-database-exclamation display-3"></i>
                </div>
                <h4 class="fw-bold mb-2">Koneksi Database Gagal</h4>
                <p class="text-secondary small mb-3">
                    Aplikasi belum dapat terhubung ke MySQL. Pastikan service <strong>MySQL</strong> di XAMPP Control Panel sudah berstatus <strong>Start</strong>.
                </p>
                <div class="alert alert-danger text-start small mb-3 p-2 font-monospace" style="word-break: break-all;">
                    <?= htmlspecialchars($db_error); ?>
                </div>
                <div class="d-grid gap-2">
                    <a href="<?= htmlspecialchars($setup_url); ?>" class="btn btn-primary fw-semibold">
                        <i class="bi bi-magic me-1"></i> Buka Setup / Inisialisasi Database Otomatis
                    </a>
                    <button onclick="window.location.reload();" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-clockwise me-1"></i> Coba Hubungkan Ulang
                    </button>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}
