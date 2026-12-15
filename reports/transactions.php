<?php
/**
 * Laporan Transaksi Berdasarkan Tanggal & Kasir
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);

$page_title = 'Laporan Transaksi Periode';
require_once __DIR__ . '/../includes/header.php';

$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date   = $_GET['end_date'] ?? date('Y-m-d');
$user_id    = !empty($_GET['user_id']) ? (int)$_GET['user_id'] : '';
$method     = trim($_GET['method'] ?? '');

// Fetch cashiers list
$cashiers = [];
try {
    $stmt_c = $pdo->query("SELECT id, username, full_name FROM users ORDER BY full_name ASC");
    $cashiers = $stmt_c->fetchAll();
} catch (Exception $e) {}

// Query transactions
$query = "SELECT t.*, u.full_name as cashier_name 
          FROM transactions t 
          LEFT JOIN users u ON t.user_id = u.id 
          WHERE DATE(t.created_at) BETWEEN ? AND ?";
$params = [$start_date, $end_date];

if (!empty($user_id)) {
    $query .= " AND t.user_id = ?";
    $params[] = $user_id;
}
if (!empty($method)) {
    $query .= " AND t.payment_method = ?";
    $params[] = $method;
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Aggregation
$total_tx = count($transactions);
$total_omset = 0;
$total_items = 0;
foreach ($transactions as $t) {
    $total_omset += $t['total_amount'];
    $total_items += $t['total_items'];
}
$avg_basket = $total_tx > 0 ? ($total_omset / $total_tx) : 0;
?>

<?php include __DIR__ . '/../includes/report_tabs.php'; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Transaksi Berdasarkan Tanggal</h4>
        <p class="text-secondary small mb-0">Filter transaksi penjualan berdasarkan rentang tanggal, petugas kasir, dan cara bayar.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </button>
        <a href="<?= BASE_URL; ?>reports/export.php?type=transactions&start_date=<?= $start_date; ?>&end_date=<?= $end_date; ?>&user_id=<?= $user_id; ?>&method=<?= $method; ?>" class="btn btn-success fw-semibold shadow-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor Excel (CSV)
        </a>
    </div>
</div>

<!-- Filter Bar -->
<div class="card shadow-sm border-0 mb-4 no-print">
    <div class="card-body p-3">
        <form method="GET" action="" class="row g-2 align-items-center">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($start_date); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($end_date); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Pilih Kasir</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">-- Semua Kasir --</option>
                    <?php foreach ($cashiers as $c): ?>
                        <option value="<?= $c['id']; ?>" <?= ($user_id == $c['id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($c['full_name']); ?> (<?= $c['username']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-secondary mb-1">Metode Bayar</label>
                <select name="method" class="form-select form-select-sm">
                    <option value="">-- Semua --</option>
                    <option value="tunai" <?= ($method === 'tunai') ? 'selected' : ''; ?>>Tunai</option>
                    <option value="qris" <?= ($method === 'qris') ? 'selected' : ''; ?>>QRIS</option>
                    <option value="transfer" <?= ($method === 'transfer') ? 'selected' : ''; ?>>Transfer</option>
                </select>
            </div>
            <div class="col-md-1 d-flex align-items-end pt-3">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-funnel"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Printable Header -->
<div class="d-none d-print-block mb-4 text-center border-bottom pb-3">
    <h3 class="fw-bold mb-1"><?= strtoupper(htmlspecialchars($app_store_name)); ?></h3>
    <h5>LAPORAN TRANSAKSI PENJUALAN</h5>
    <div class="text-secondary small">Periode: <strong><?= tanggal_indo($start_date); ?> s/d <?= tanggal_indo($end_date); ?></strong> | Dicetak oleh: <?= htmlspecialchars($current_user['full_name']); ?></div>
</div>

<!-- Summary Metrics -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Total Transaksi</span>
            <div class="stat-value text-dark"><?= number_format($total_tx, 0, ',', '.'); ?></div>
            <small class="text-muted">Struk berhasil</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Total Item Terjual</span>
            <div class="stat-value text-info"><?= number_format($total_items, 0, ',', '.'); ?></div>
            <small class="text-muted">Unit barang</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Total Omset Periode</span>
            <div class="stat-value text-primary fs-4"><?= rupiah($total_omset); ?></div>
            <small class="text-muted">Akumulasi pendapatan</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label text-secondary">Rata-rata per Struk</span>
            <div class="stat-value text-secondary fs-5"><?= rupiah($avg_basket); ?></div>
            <small class="text-muted">Average Basket Value</small>
        </div>
    </div>
</div>

<!-- Transactions Table -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-transparent py-3">
        <div class="fw-bold text-dark"><i class="bi bi-receipt text-primary me-2"></i>Daftar Transaksi</div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>No. Faktur</th>
                        <th>Waktu & Tanggal</th>
                        <th>Kasir</th>
                        <th>Pelanggan</th>
                        <th>Metode</th>
                        <th class="text-center">Total Item</th>
                        <th class="text-end">Total Belanja</th>
                        <th class="text-center no-print" style="width: 80px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">Tidak ada data transaksi yang cocok pada periode ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($transactions as $t): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><span class="font-monospace text-primary fw-bold"><?= htmlspecialchars($t['invoice_no']); ?></span></td>
                                <td><?= tanggal_indo($t['created_at'], true); ?></td>
                                <td><?= htmlspecialchars($t['cashier_name'] ?? 'Kasir'); ?></td>
                                <td><?= htmlspecialchars($t['customer_name']); ?></td>
                                <td><span class="badge bg-light text-dark border text-uppercase" style="font-size: 0.72rem;"><?= htmlspecialchars($t['payment_method']); ?></span></td>
                                <td class="text-center"><?= $t['total_items']; ?></td>
                                <td class="text-end fw-bold text-primary"><?= rupiah($t['total_amount']); ?></td>
                                <td class="text-center no-print">
                                    <a href="<?= BASE_URL; ?>pos/receipt.php?id=<?= $t['id']; ?>" target="_blank" class="btn btn-sm btn-light border text-primary" title="Cetak Struk">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($transactions)): ?>
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="6" class="text-end">TOTAL KESELURUHAN:</td>
                            <td class="text-center"><?= number_format($total_items, 0, ',', '.'); ?></td>
                            <td class="text-end text-primary fs-6"><?= rupiah($total_omset); ?></td>
                            <td class="no-print"></td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
