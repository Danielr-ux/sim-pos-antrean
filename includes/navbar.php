<?php
/**
 * Top Navbar Component
 */
// Fetch up to 5 low-stock items for notification preview (exclude services)
$low_stock_preview = [];
try {
    $stmt_lp = $pdo->query("SELECT id, name, stock, min_stock, unit FROM products WHERE stock <= min_stock AND unit != 'jasa' ORDER BY stock ASC LIMIT 5");
    $low_stock_preview = $stmt_lp->fetchAll();
} catch (Exception $e) {}
?>
<nav id="top-navbar" class="d-flex align-items-center justify-content-between">
    <!-- Left: Mobile Toggle & Page Info -->
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggleBtn" type="button">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="d-none d-sm-block">
            <h5 class="mb-0 fw-bold text-dark"><?= htmlspecialchars($page_title ?? 'Dashboard'); ?></h5>
        </div>
    </div>

    <!-- Right: Stock Alerts & User Dropdown -->
    <div class="d-flex align-items-center gap-3">
        <!-- Low Stock Notification Dropdown -->
        <div class="dropdown">
            <button class="btn btn-light btn-sm border position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Pemberitahuan Stok">
                <i class="bi bi-bell-fill text-secondary"></i>
                <?php if ($low_stock_count > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                        <?= $low_stock_count; ?>
                    </span>
                <?php endif; ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="width: 300px;">
                <li class="d-flex align-items-center justify-content-between px-2 py-1 mb-1 border-bottom">
                    <span class="fw-bold small">Stok Menipis</span>
                    <span class="badge bg-warning text-dark"><?= $low_stock_count; ?> item</span>
                </li>
                <?php if (empty($low_stock_preview)): ?>
                    <li class="px-2 py-3 text-center text-muted small">
                        <i class="bi bi-check-circle text-success fs-5 d-block mb-1"></i>
                        Semua stok barang dalam kondisi aman.
                    </li>
                <?php else: ?>
                    <?php foreach ($low_stock_preview as $lsp): ?>
                        <li>
                            <a class="dropdown-item rounded p-2 d-flex justify-content-between align-items-center" href="<?= BASE_URL; ?>products/edit.php?id=<?= $lsp['id']; ?>">
                                <div class="text-truncate me-2">
                                    <div class="small fw-semibold text-truncate"><?= htmlspecialchars($lsp['name']); ?></div>
                                    <span class="text-muted" style="font-size: 0.75rem;">Batas min: <?= $lsp['min_stock']; ?> <?= htmlspecialchars($lsp['unit']); ?></span>
                                </div>
                                <span class="badge <?= $lsp['stock'] <= 0 ? 'bg-danger' : 'bg-warning text-dark'; ?>">
                                    <?= $lsp['stock']; ?> <?= htmlspecialchars($lsp['unit']); ?>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <li class="border-top mt-1 pt-1 text-center">
                        <a href="<?= BASE_URL; ?>products/index.php" class="small text-decoration-none fw-semibold">Lihat Semua Data Barang &rarr;</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>

        <!-- User Profile Dropdown -->
        <div class="dropdown">
            <button class="btn btn-light btn-sm border d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 26px; height: 26px; font-size: 0.8rem;">
                    <?= strtoupper(substr($current_user['username'], 0, 1)); ?>
                </div>
                <span class="small fw-semibold d-none d-md-inline"><?= htmlspecialchars($current_user['full_name']); ?></span>
                <i class="bi bi-chevron-down small text-secondary"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2">
                <li class="px-2 py-1 text-muted small border-bottom mb-1">
                    Role: <strong class="text-primary"><?= strtoupper($current_user['role']); ?></strong>
                </li>
                <?php if ($current_user['role'] === 'admin'): ?>
                    <li><a class="dropdown-item rounded small py-2" href="<?= BASE_URL; ?>settings/index.php"><i class="bi bi-gear me-2"></i>Pengaturan</a></li>
                    <li><a class="dropdown-item rounded small py-2" href="<?= BASE_URL; ?>users/index.php"><i class="bi bi-people me-2"></i>Kelola User</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider my-1"></li>
                <li><a class="dropdown-item rounded small py-2 text-danger" href="<?= BASE_URL; ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
            </ul>
        </div>
    </div>
</nav>
