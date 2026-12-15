<?php
/**
 * Shared Report Navigation Tabs
 */
$current_report = basename($_SERVER['PHP_SELF']);
$report_tabs = [
    'daily.php'        => ['label' => 'Penjualan Harian',  'icon' => 'bi-calendar2-day'],
    'monthly.php'      => ['label' => 'Penjualan Bulanan', 'icon' => 'bi-calendar2-month'],
    'stock.php'        => ['label' => 'Stok & Nilai Aset', 'icon' => 'bi-clipboard-data'],
    'movements.php'    => ['label' => 'Mutasi Stok',       'icon' => 'bi-arrow-left-right'],
    'transactions.php' => ['label' => 'Filter Transaksi',  'icon' => 'bi-funnel'],
];
?>
<ul class="nav nav-pills gap-2 mb-4 no-print">
    <?php foreach ($report_tabs as $file => $tab): ?>
        <li class="nav-item">
            <a class="nav-link <?= ($current_report === $file) ? 'active shadow-sm' : 'bg-white border text-secondary'; ?>"
               href="<?= BASE_URL; ?>reports/<?= $file; ?>">
                <i class="bi <?= $tab['icon']; ?> me-1"></i> <?= $tab['label']; ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
