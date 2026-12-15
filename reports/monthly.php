<?php
/**
 * Laporan Penjualan Bulanan
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);

$page_title = 'Laporan Penjualan Bulanan';
require_once __DIR__ . '/../includes/header.php';

$selected_month = (int)($_GET['month'] ?? date('m'));
$selected_year  = (int)($_GET['year'] ?? date('Y'));

$bulan_nama = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Fetch grouped daily data for the selected month without join multiplication
$stmt = $pdo->prepare("SELECT t_sum.trx_date, t_sum.total_tx, t_sum.total_qty, t_sum.total_sales, COALESCE(c_sum.total_cost, 0) as total_cost
                       FROM (
                           SELECT DATE(created_at) as trx_date,
                                  COUNT(*) as total_tx,
                                  SUM(total_items) as total_qty,
                                  SUM(total_amount) as total_sales
                           FROM transactions
                           WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?
                           GROUP BY DATE(created_at)
                       ) t_sum
                       LEFT JOIN (
                           SELECT DATE(t.created_at) as trx_date,
                                  SUM(td.purchase_price * td.quantity) as total_cost
                           FROM transaction_details td
                           JOIN transactions t ON td.transaction_id = t.id
                           WHERE MONTH(t.created_at) = ? AND YEAR(t.created_at) = ?
                           GROUP BY DATE(t.created_at)
                       ) c_sum ON t_sum.trx_date = c_sum.trx_date
                       ORDER BY t_sum.trx_date ASC");
$stmt->execute([$selected_month, $selected_year, $selected_month, $selected_year]);
$daily_records = $stmt->fetchAll();

// Calculate Monthly Totals
$grand_tx = 0;
$grand_qty = 0;
$grand_sales = 0;
$grand_cost = 0;
$grand_profit = 0;

foreach ($daily_records as $dr) {
    $grand_tx += $dr['total_tx'];
    $grand_qty += $dr['total_qty'];
    $grand_sales += $dr['total_sales'];
    $grand_cost += $dr['total_cost'];
    $grand_profit += ($dr['total_sales'] - $dr['total_cost']);
}
?>

<?php include __DIR__ . '/../includes/report_tabs.php'; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Penjualan Bulanan</h4>
        <p class="text-secondary small mb-0">Akumulasi penjualan, omset, dan laba kotor harian selama 1 bulan kalender.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak Dokumen
        </button>
        <a href="<?= BASE_URL; ?>reports/export.php?type=monthly&month=<?= $selected_month; ?>&year=<?= $selected_year; ?>" class="btn btn-success fw-semibold shadow-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor Excel (CSV)
        </a>
    </div>
</div>

<!-- Month & Year Selector -->
<div class="card shadow-sm border-0 mb-4 no-print">
    <div class="card-body p-3">
        <form method="GET" action="" class="row g-2 align-items-center">
            <div class="col-auto">
                <label class="form-label small fw-semibold text-secondary mb-0">Pilih Periode Bulan:</label>
            </div>
            <div class="col-auto">
                <select name="month" class="form-select form-select-sm">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m; ?>" <?= ($selected_month == $m) ? 'selected' : ''; ?>>
                            <?= $bulan_nama[$m]; ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-auto">
                <select name="year" class="form-select form-select-sm">
                    <?php for ($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
                        <option value="<?= $y; ?>" <?= ($selected_year == $y) ? 'selected' : ''; ?>><?= $y; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-filter me-1"></i> Tampilkan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Printable Header -->
<div class="d-none d-print-block mb-4 text-center border-bottom pb-3">
    <h3 class="fw-bold mb-1"><?= strtoupper(htmlspecialchars($app_store_name)); ?></h3>
    <h5>LAPORAN PENJUALAN BULAN <?= strtoupper($bulan_nama[$selected_month]); ?> <?= $selected_year; ?></h5>
    <div class="text-secondary small">Dicetak oleh: <?= htmlspecialchars($current_user['full_name']); ?> pada <?= date('d/m/Y H:i'); ?> WIB</div>
</div>

<!-- Monthly Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Total Transaksi</span>
            <div class="stat-value text-dark"><?= number_format($grand_tx, 0, ',', '.'); ?></div>
            <small class="text-muted">Bulan <?= $bulan_nama[$selected_month]; ?></small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Total Item Terjual</span>
            <div class="stat-value text-info"><?= number_format($grand_qty, 0, ',', '.'); ?></div>
            <small class="text-muted">Unit barang</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Total Omset Bulanan</span>
            <div class="stat-value text-primary fs-4"><?= rupiah($grand_sales); ?></div>
            <small class="text-muted">Penjualan kotor</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label text-success">Estimasi Laba Kotor</span>
            <div class="stat-value text-success fs-4">+<?= rupiah($grand_profit); ?></div>
            <small class="text-muted">Omset - Modal pokok</small>
        </div>
    </div>
</div>

<!-- Daily Records Table -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-transparent py-3">
        <div class="fw-bold text-dark"><i class="bi bi-calendar3 text-primary me-2"></i>Rincian Harian Bulan <?= $bulan_nama[$selected_month]; ?> <?= $selected_year; ?></div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Tanggal</th>
                        <th class="text-center">Jml Transaksi</th>
                        <th class="text-center">Item Terjual</th>
                        <th class="text-end">Omset Penjualan</th>
                        <th class="text-end">Estimasi Modal</th>
                        <th class="text-end">Estimasi Laba Kotor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daily_records)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                Tidak ada data transaksi penjualan pada bulan <?= $bulan_nama[$selected_month]; ?> <?= $selected_year; ?>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($daily_records as $dr): 
                            $profit = $dr['total_sales'] - $dr['total_cost'];
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><strong class="text-dark"><?= tanggal_indo($dr['trx_date']); ?></strong></td>
                                <td class="text-center"><?= number_format($dr['total_tx'], 0, ',', '.'); ?></td>
                                <td class="text-center"><?= number_format($dr['total_qty'], 0, ',', '.'); ?></td>
                                <td class="text-end fw-semibold text-primary"><?= rupiah($dr['total_sales']); ?></td>
                                <td class="text-end text-muted small"><?= rupiah($dr['total_cost']); ?></td>
                                <td class="text-end fw-bold text-success">+<?= rupiah($profit); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($daily_records)): ?>
                    <tfoot class="table-light">
                        <tr class="fw-bold fs-6">
                            <td colspan="2" class="text-end">TOTAL AKUMULASI:</td>
                            <td class="text-center"><?= number_format($grand_tx, 0, ',', '.'); ?></td>
                            <td class="text-center"><?= number_format($grand_qty, 0, ',', '.'); ?></td>
                            <td class="text-end text-primary"><?= rupiah($grand_sales); ?></td>
                            <td class="text-end text-muted small"><?= rupiah($grand_cost); ?></td>
                            <td class="text-end text-success">+<?= rupiah($grand_profit); ?></td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
