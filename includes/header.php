<?php
/**
 * Header Include
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

// Ensure user is logged in
check_login();

$current_user = current_user();
$page_title = $page_title ?? 'Dashboard';

// Fetch low stock count for notification badge (exclude services)
$low_stock_count = 0;
try {
    $stmt_low = $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= min_stock AND unit != 'jasa'");
    $low_stock_count = (int)$stmt_low->fetchColumn();
} catch (Exception $e) {}

// Fetch store name
$app_store_name = get_setting($pdo, 'store_name', APP_NAME);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title); ?> - <?= htmlspecialchars($app_store_name); ?></title>
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
    
    <!-- SweetAlert2 (for interactive confirmation modals) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL; ?>assets/css/style.css">
</head>
<body>

<div id="app-layout">
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar Component -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- Main Wrapper -->
    <div id="main-wrapper">
        <!-- Top Navbar Component -->
        <?php include __DIR__ . '/navbar.php'; ?>

        <!-- Content Body Container -->
        <div class="content-body">
            <!-- Flash Message Display -->
            <?php $flash = flash_get(); ?>
            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type']; ?> alert-dismissible fade show d-flex align-items-center shadow-sm mb-4" role="alert">
                    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : ($flash['type'] === 'danger' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill'); ?> fs-5 me-2"></i>
                    <div><?= $flash['message']; ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
