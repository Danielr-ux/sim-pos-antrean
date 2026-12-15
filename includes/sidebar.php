<?php
/**
 * Sidebar Navigation Component
 */
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir  = basename(dirname($_SERVER['PHP_SELF']));
?>
<aside id="sidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <i class="bi bi-box-seam-fill"></i>
        </div>
        <div class="d-flex flex-column text-truncate">
            <span class="fw-bold fs-6 text-white text-truncate"><?= htmlspecialchars($app_store_name); ?></span>
            <span class="text-secondary" style="font-size: 0.72rem;">Sistem Stok &amp; Kasir POS</span>
        </div>
    </div>

    <!-- Menu Links -->
    <div class="sidebar-menu">
        <div class="menu-category-title">Menu Utama</div>

        <a href="<?= BASE_URL; ?>dashboard.php" class="sidebar-nav-link <?= ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>

        <a href="<?= BASE_URL; ?>pos/index.php" class="sidebar-nav-link <?= ($current_dir === 'pos' && $current_page === 'index.php') ? 'active' : ''; ?>">
            <i class="bi bi-calculator-fill"></i>
            <span>Kasir (POS)</span>
        </a>

        <a href="<?= BASE_URL; ?>pos/history.php" class="sidebar-nav-link <?= ($current_dir === 'pos' && $current_page === 'history.php') ? 'active' : ''; ?>">
            <i class="bi bi-receipt"></i>
            <span>Riwayat Transaksi</span>
        </a>

        <?php if ($current_user['role'] === 'admin'): ?>
            <div class="menu-category-title">Inventori</div>

            <a href="<?= BASE_URL; ?>products/index.php" class="sidebar-nav-link <?= ($current_dir === 'products' && in_array($current_page, ['index.php', 'create.php', 'edit.php'])) ? 'active' : ''; ?>">
                <i class="bi bi-box2-fill"></i>
                <span>Data Barang</span>
                <?php if ($low_stock_count > 0): ?>
                    <span class="badge bg-warning text-dark sidebar-badge"><?= $low_stock_count; ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= BASE_URL; ?>products/categories.php" class="sidebar-nav-link <?= ($current_dir === 'products' && $current_page === 'categories.php') ? 'active' : ''; ?>">
                <i class="bi bi-tags-fill"></i>
                <span>Kategori Barang</span>
            </a>

            <a href="<?= BASE_URL; ?>stock/movements.php" class="sidebar-nav-link <?= ($current_dir === 'stock') ? 'active' : ''; ?>">
                <i class="bi bi-arrow-left-right"></i>
                <span>Riwayat &amp; Mutasi Stok</span>
            </a>

            <div class="menu-category-title">Laporan &amp; Sistem</div>

            <a href="<?= BASE_URL; ?>reports/daily.php" class="sidebar-nav-link <?= ($current_dir === 'reports') ? 'active' : ''; ?>">
                <i class="bi bi-file-earmark-bar-graph-fill"></i>
                <span>Laporan</span>
            </a>

            <a href="<?= BASE_URL; ?>users/index.php" class="sidebar-nav-link <?= ($current_dir === 'users') ? 'active' : ''; ?>">
                <i class="bi bi-people-fill"></i>
                <span>Pengguna</span>
            </a>

            <a href="<?= BASE_URL; ?>settings/index.php" class="sidebar-nav-link <?= ($current_dir === 'settings') ? 'active' : ''; ?>">
                <i class="bi bi-gear-fill"></i>
                <span>Pengaturan Toko</span>
            </a>
        <?php endif; ?>
    </div>

    <!-- Footer Profile & Logout -->
    <div class="sidebar-footer d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2 overflow-hidden">
            <div class="rounded-circle bg-primary bg-opacity-25 text-primary d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; flex-shrink: 0;">
                <i class="bi bi-person-fill"></i>
            </div>
            <div class="text-truncate">
                <div class="text-white small fw-semibold text-truncate"><?= htmlspecialchars($current_user['full_name']); ?></div>
                <span class="badge <?= $current_user['role'] === 'admin' ? 'bg-primary' : 'bg-success'; ?>" style="font-size: 0.65rem;">
                    <?= strtoupper($current_user['role']); ?>
                </span>
            </div>
        </div>
        <a href="<?= BASE_URL; ?>logout.php" class="btn btn-sm btn-outline-danger p-1 px-2" title="Keluar">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</aside>
