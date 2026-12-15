<?php
/**
 * Laporan Penjualan Harian
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);

$page_title = 'Laporan Penjualan Harian';
require_once __DIR__ . '/../includes/header.php';

$selected_date = $_GET['date'] ?? date('Y-m-d');

// 1. Fetch Summary for Selected Date (separate aggregate queries to avoid join multiplication)
$stmt_sum = $pdo->prepare("SELECT 
    COUNT(*) as total_tx,
    COALESCE(SUM(total_items), 0) as total_items_sold,
    COALESCE(SUM(total_amount), 0) as total_revenue
FROM transactions
WHERE DATE(created_at) = ?");
$stmt_sum->execute([$selected_date]);
$summary = $stmt_sum->fetch();

$stmt_cogs = $pdo->prepare("SELECT COALESCE(SUM(td.purchase_price * td.quantity), 0)
                            FROM transaction_details td
                            JOIN transactions t ON td.transaction_id = t.id
                            WHERE DATE(t.created_at) = ?");
$stmt_cogs->execute([$selected_date]);

$total_revenue = (float)$summary['total_revenue'];
$total_cogs    = (float)$stmt_cogs->fetchColumn();
$gross_profit  = $total_revenue - $total_cogs;

// 2. Fetch Transactions List for the Day
$stmt_tx = $pdo->prepare("SELECT t.*, u.full_name as cashier_name 
                          FROM transactions t 
                          LEFT JOIN users u ON t.user_id = u.id 
                          WHERE DATE(t.created_at) = ? 
                          ORDER BY t.created_at ASC");
$stmt_tx->execute([$selected_date]);
$transactions = $stmt_tx->fetchAll();

// 3. Fetch Top Sold Items on this Day
$stmt_top = $pdo->prepare("SELECT product_name, product_code, SUM(quantity) as qty_sold, SUM(subtotal) as total_sales,
                                  SUM((selling_price - purchase_price) * quantity) as profit
                           FROM transaction_details td
                           JOIN transactions t ON td.transaction_id = t.id
                           WHERE DATE(t.created_at) = ?
                           GROUP BY product_id, product_name, product_code
                           ORDER BY qty_sold DESC");
$stmt_top->execute([$selected_date]);
$top_items = $stmt_top->fetchAll();
?>

<?php include __DIR__ . '/../includes/report_tabs.php'; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Penjualan Harian</h4>
        <p class="text-secondary small mb-0">Rekapitulasi omset, laba kotor, dan rincian transaksi kasir per hari.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak Dokumen
        </button>
        <a href="<?= BASE_URL; ?>reports/export.php?type=transactions&start_date=<?= $selected_date; ?>&end_date=<?= $selected_date; ?>" class="btn btn-success fw-semibold shadow-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor Excel (CSV)
        </a>
    </div>
</div>

<!-- Date Picker Filter -->
<div class="card shadow-sm border-0 mb-4 no-print">
    <div class="card-body p-3">
        <form method="GET" action="" class="row g-2 align-items-center">
            <div class="col-auto">
                <label class="form-label small fw-semibold text-secondary mb-0">Pilih Tanggal Laporan:</label>
            </div>
            <div class="col-auto">
                <input type="date" name="date" class="form-control form-control-sm" value="<?= htmlspecialchars($selected_date); ?>" max="<?= date('Y-m-d'); ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-calendar-check me-1"></i> Tampilkan
                </button>
                <a href="<?= BASE_URL; ?>reports/daily.php" class="btn btn-light btn-sm border ms-1">Hari Ini</a>
            </div>
        </form>
    </div>
</div>

<!-- Printable Header (Visible only when printing) -->
<div class="d-none d-print-block mb-4 text-center border-bottom pb-3">
    <h3 class="fw-bold mb-1"><?= strtoupper(htmlspecialchars($app_store_name)); ?></h3>
    <h5>LAPORAN PENJUALAN HARIAN</h5>
    <div class="text-secondary small">Tanggal: <strong><?= tanggal_indo($selected_date); ?></strong> | Dicetak oleh: <?= htmlspecialchars($current_user['full_name']); ?> pada <?= date('d/m/Y H:i'); ?> WIB</div>
</div>

<!-- 4 Key Metrics Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Total Transaksi</span>
            <div class="stat-value text-dark"><?= number_format($summary['total_tx'], 0, ',', '.'); ?></div>
            <small class="text-muted">Struk diterbitkan</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Barang Terjual</span>
            <div class="stat-value text-info"><?= number_format($summary['total_items_sold'], 0, ',', '.'); ?></div>
            <small class="text-muted">Total unit item</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Total Omset Penjualan</span>
            <div class="stat-value text-primary fs-4"><?= rupiah($total_revenue); ?></div>
            <small class="text-muted">Gross Revenue</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label text-success">Estimasi Laba Kotor</span>
            <div class="stat-value text-success fs-4">+<?= rupiah($gross_profit); ?></div>
            <small class="text-muted">Omset dikurangi modal pokok</small>
        </div>
    </div>
</div>

<!-- Top Products Sold Table -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-transparent py-3">
        <div class="fw-bold text-dark"><i class="bi bi-bar-chart-steps text-primary me-2"></i>Rekap Barang Terjual Tanggal <?= tanggal_indo($selected_date); ?></div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th class="text-center">Qty Terjual</th>
                        <th class="text-end">Total Penjualan</th>
                        <th class="text-end">Laba Kotor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($top_items)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Belum ada barang yang terjual pada tanggal ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($top_items as $ti): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><span class="badge bg-light text-secondary border font-monospace"><?= htmlspecialchars($ti['product_code']); ?></span></td>
                                <td><strong class="text-dark"><?= htmlspecialchars($ti['product_name']); ?></strong></td>
                                <td class="text-center fw-bold fs-6"><?= number_format($ti['qty_sold'], 0, ',', '.'); ?></td>
                                <td class="text-end fw-semibold text-primary"><?= rupiah($ti['total_sales']); ?></td>
                                <td class="text-end fw-semibold text-success">+<?= rupiah($ti['profit']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Transactions Breakdown Table -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-transparent py-3">
        <div class="fw-bold text-dark"><i class="bi bi-receipt text-primary me-2"></i>Daftar Struk Transaksi</div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>No. Faktur</th>
                        <th>Jam</th>
                        <th>Kasir</th>
                        <th>Pelanggan</th>
                        <th>Metode</th>
                        <th>Item</th>
                        <th class="text-end">Total Belanja</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Tidak ada transaksi pada tanggal ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($transactions as $t): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><span class="font-monospace text-primary fw-bold"><?= htmlspecialchars($t['invoice_no']); ?></span></td>
                                <td><?= date('H:i:s', strtotime($t['created_at'])); ?></td>
                                <td><?= htmlspecialchars($t['cashier_name'] ?? 'Kasir'); ?></td>
                                <td><?= htmlspecialchars($t['customer_name']); ?></td>
                                <td><span class="badge bg-light text-dark border text-uppercase" style="font-size: 0.7rem;"><?= htmlspecialchars($t['payment_method']); ?></span></td>
                                <td><?= $t['total_items']; ?></td>
                                <td class="text-end fw-bold"><?= rupiah($t['total_amount']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
