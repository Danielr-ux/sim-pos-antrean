<?php
/**
 * Auto-Installer & Database Initializer
 * SIM POS & Manajemen Stok Bengkel
 */

$db_host = '127.0.0.1';
$db_port = '3306';
$db_user = 'root';
$db_pass = '';
$db_name = 'sim_pos_antrean';

$message = '';
$status = '';
$executed_queries = 0;

if (isset($_POST['install'])) {
    try {
        // Connect to MySQL server without selecting database
        $pdo_server = new PDO("mysql:host={$db_host};port={$db_port};charset=utf8mb4", $db_user, $db_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => true
        ]);
        
        // Read database.sql file
        $sql_file = __DIR__ . '/database/database.sql';
        if (!file_exists($sql_file)) {
            throw new Exception("File database/database.sql tidak ditemukan!");
        }
        
        $sql_content = file_get_contents($sql_file);
        
        // Try executing as multi-query, fallback to splitting if needed
        try {
            $pdo_server->exec($sql_content);
        } catch (PDOException $pe) {
            // Split by semicolon ignoring comments
            $queries = explode(";\n", $sql_content);
            foreach ($queries as $q) {
                $q = trim($q);
                if (!empty($q)) {
                    $pdo_server->exec($q);
                }
            }
        }
        
        $status = 'success';
        $message = "Database `{$db_name}` dan seluruh tabel beserta data awal berhasil dibuat dan diimpor secara otomatis!";
    } catch (Exception $e) {
        $status = 'danger';
        $message = "Gagal melakukan instalasi: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup & Inisialisasi Database - SIM POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, sans-serif;
            padding: 20px;
        }
        .setup-card {
            background-color: #1e293b;
            border: 1px solid #334155;
            border-radius: 16px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            max-width: 600px;
            width: 100%;
        }
        .step-badge {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            background: #2563eb;
            color: #fff;
        }
    </style>
</head>
<body>

<div class="setup-card p-4 p-md-5">
    <div class="text-center mb-4">
        <div class="d-inline-flex p-3 rounded-circle bg-primary bg-opacity-10 text-primary mb-3">
            <i class="bi bi-database-fill-gear display-5"></i>
        </div>
        <h3 class="fw-bold mb-1">Inisialisasi Database</h3>
        <p class="text-secondary small">Sistem Informasi Manajemen Stok & Kasir POS</p>
    </div>

    <?php if ($status === 'success'): ?>
        <div class="alert alert-success d-flex align-items-center mb-4 p-3 border-0 bg-success bg-opacity-25 text-success-emphasis">
            <i class="bi bi-check-circle-fill fs-3 me-3 text-success"></i>
            <div>
                <h6 class="fw-bold mb-1">Instalasi Berhasil!</h6>
                <div class="small"><?= htmlspecialchars($message); ?></div>
            </div>
        </div>

        <div class="card bg-dark bg-opacity-50 border-secondary mb-4">
            <div class="card-body p-3">
                <h6 class="text-info fw-semibold mb-2"><i class="bi bi-info-circle me-1"></i> Akun Pengguna Bawaan (Default):</h6>
                <ul class="list-unstyled small mb-0">
                    <li class="mb-1"><strong>Administrator:</strong> Username: <code class="text-warning">admin</code> | Password: <code class="text-warning">admin123</code></li>
                    <li><strong>Kasir:</strong> Username: <code class="text-warning">kasir</code> | Password: <code class="text-warning">kasir123</code></li>
                </ul>
            </div>
        </div>

        <div class="d-grid gap-2">
            <a href="login.php" class="btn btn-primary py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Halaman Login
            </a>
            <a href="index.php" class="btn btn-outline-light py-2">
                <i class="bi bi-house-door me-1"></i> Buka Halaman Utama
            </a>
        </div>

    <?php else: ?>

        <?php if ($status === 'danger'): ?>
            <div class="alert alert-danger d-flex align-items-center mb-4 p-3 border-0 bg-danger bg-opacity-25 text-danger-emphasis">
                <i class="bi bi-exclamation-triangle-fill fs-3 me-3 text-danger"></i>
                <div>
                    <h6 class="fw-bold mb-1">Instalasi Gagal</h6>
                    <div class="small"><?= htmlspecialchars($message); ?></div>
                </div>
            </div>
        <?php endif; ?>

        <div class="border border-secondary rounded p-3 mb-4 bg-dark bg-opacity-25 small text-secondary">
            <div class="fw-semibold text-light mb-2">Konfigurasi Database Target:</div>
            <div class="row g-2">
                <div class="col-6">Host: <strong><?= $db_host; ?></strong></div>
                <div class="col-6">Port: <strong><?= $db_port; ?></strong></div>
                <div class="col-6">User: <strong><?= $db_user; ?></strong></div>
                <div class="col-6">Database: <strong><?= $db_name; ?></strong></div>
            </div>
        </div>

        <p class="small text-secondary mb-4">
            Klik tombol di bawah ini untuk membuat database <code><?= $db_name; ?></code> secara otomatis beserta tabel produk, kategori, transaksi, dan data awal bawaan.
        </p>

        <form method="POST">
            <button type="submit" name="install" class="btn btn-primary w-100 py-2 fw-semibold">
                <i class="bi bi-play-circle-fill me-1"></i> Mulai Inisialisasi Database Otomatis
            </button>
        </form>

        <div class="text-center mt-3">
            <span class="text-secondary small">Atau impor manual file <code class="text-info">database/database.sql</code> via phpMyAdmin.</span>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
