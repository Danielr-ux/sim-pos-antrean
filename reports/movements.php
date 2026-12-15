<?php
/**
 * Laporan Barang Masuk & Keluar (Mutasi Stok)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);

$page_title = 'Laporan Mutasi Stok';
require_once __DIR__ . '/../includes/header.php';

$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date   = $_GET['end_date'] ?? date('Y-m-d');
$type       = $_GET['type'] ?? '';
$product_id = !empty($_GET['product_id']) ? (int)$_GET['product_id'] : '';

// Fetch products list
$products_list = [];
try {
    $stmt_p = $pdo->query("SELECT id, code, name FROM products ORDER BY name ASC");
    $products_list = $stmt_p->fetchAll();
} catch (Exception $e) {}

// Query
$query = "SELECT sm.*, p.name as product_name, p.code as product_code, p.unit, u.full_name as user_name 
          FROM stock_movements sm 
          JOIN products p ON sm.product_id = p.id 
          LEFT JOIN users u ON sm.user_id = u.id 
          WHERE DATE(sm.created_at) BETWEEN ? AND ?";
$params = [$start_date, $end_date];

if (!empty($type)) {
    $query .= " AND sm.type = ?";
    $params[] = $type;
}

if (!empty($product_id)) {
    $query .= " AND sm.product_id = ?";
    $params[] = $product_id;
}

$query .= " ORDER BY sm.created_at ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$movements = $stmt->fetchAll();

// Aggregation
$total_in = 0;
$total_out = 0;
foreach ($movements as $m) {
    if ($m['type'] === 'masuk') {
        $total_in += $m['quantity'];
    } elseif ($m['type'] === 'keluar') {
        $total_out += $m['quantity'];
    }
}
?>

<?php include __DIR__ . '/../includes/report_tabs.php'; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Mutasi Barang Masuk & Keluar</h4>
        <p class="text-secondary small mb-0">Audit pergantian stok, barang masuk dari supplier, penjualan kasir, dan penyesuaian.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </button>
        <a href="<?= BASE_URL; ?>reports/export.php?type=movements&start_date=<?= $start_date; ?>&end_date=<?= $end_date; ?>" class="btn btn-success fw-semibold shadow-sm">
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
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-secondary mb-1">Jenis Mutasi</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">-- Semua --</option>
                    <option value="masuk" <?= ($type === 'masuk') ? 'selected' : ''; ?>>Barang Masuk</option>
                    <option value="keluar" <?= ($type === 'keluar') ? 'selected' : ''; ?>>Barang Keluar</option>
                    <option value="penyesuaian" <?= ($type === 'penyesuaian') ? 'selected' : ''; ?>>Penyesuaian</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Pilih Barang</label>
                <select name="product_id" class="form-select form-select-sm">
                    <option value="">-- Semua Barang --</option>
                    <?php foreach ($products_list as $pl): ?>
                        <option value="<?= $pl['id']; ?>" <?= ($product_id == $pl['id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($pl['name']); ?>
                        </option>
                    <?php endforeach; ?>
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
    <h5>LAPORAN MUTASI BARANG MASUK & KELUAR</h5>
    <div class="text-secondary small">Periode: <strong><?= tanggal_indo($start_date); ?> s/d <?= tanggal_indo($end_date); ?></strong> | Dicetak oleh: <?= htmlspecialchars($current_user['full_name']); ?></div>
</div>

<!-- Aggregation Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label text-success">Total Barang Masuk</span>
            <div class="stat-value text-success">+<?= number_format($total_in, 0, ',', '.'); ?> <span class="fs-6 fw-normal">unit</span></div>
            <small class="text-muted">Dari restock & stok awal</small>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label text-danger">Total Barang Keluar</span>
            <div class="stat-value text-danger">-<?= number_format($total_out, 0, ',', '.'); ?> <span class="fs-6 fw-normal">unit</span></div>
            <small class="text-muted">Penjualan kasir & afkir</small>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Total Aktivitas Mutasi</span>
            <div class="stat-value text-dark"><?= count($movements); ?> <span class="fs-6 fw-normal">transaksi</span></div>
            <small class="text-muted">Pencatatan pergerakan</small>
        </div>
    </div>
</div>

<!-- Table -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-transparent py-3">
        <div class="fw-bold text-dark"><i class="bi bi-arrow-left-right text-primary me-2"></i>Rincian Mutasi Stok</div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Tanggal & Jam</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th class="text-center">Jenis</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-center">Awal</th>
                        <th class="text-center">Akhir</th>
                        <th>No. Referensi</th>
                        <th>Petugas</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movements)): ?>
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">Tidak ada mutasi barang pada periode yang dipilih.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($movements as $m): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <div class="small fw-semibold"><?= date('d/m/Y', strtotime($m['created_at'])); ?></div>
                                    <div class="text-muted" style="font-size: 0.72rem;"><?= date('H:i', strtotime($m['created_at'])); ?></div>
                                </td>
                                <td><span class="badge bg-light text-secondary border font-monospace"><?= htmlspecialchars($m['product_code']); ?></span></td>
                                <td><strong class="text-dark"><?= htmlspecialchars($m['product_name']); ?></strong></td>
                                <td class="text-center">
                                    <?php if ($m['type'] === 'masuk'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success">Masuk</span>
                                    <?php elseif ($m['type'] === 'keluar'): ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Keluar</span>
                                    <?php else: ?>
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info">Penyesuaian</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center fw-bold">
                                    <?= ($m['type'] === 'masuk' ? '+' : ($m['type'] === 'keluar' ? '-' : '')) . $m['quantity']; ?> <?= htmlspecialchars($m['unit']); ?>
                                </td>
                                <td class="text-center text-muted"><?= $m['stock_before']; ?></td>
                                <td class="text-center fw-bold text-dark"><?= $m['stock_after']; ?></td>
                                <td><span class="small font-monospace"><?= htmlspecialchars($m['reference_no'] ?: '-'); ?></span></td>
                                <td class="small text-muted"><?= htmlspecialchars($m['user_name'] ?? 'Sistem'); ?></td>
                                <td class="small text-secondary"><?= htmlspecialchars($m['notes'] ?: '-'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
