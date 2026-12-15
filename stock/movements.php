<?php
/**
 * Riwayat Mutasi Barang Masuk & Keluar (Kartu Stok)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);

$page_title = 'Riwayat Mutasi Stok';
require_once __DIR__ . '/../includes/header.php';

// Filters
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date   = $_GET['end_date'] ?? date('Y-m-d');
$type       = $_GET['type'] ?? '';
$product_id = !empty($_GET['product_id']) ? (int)$_GET['product_id'] : '';

// Fetch products for filter dropdown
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

$query .= " ORDER BY sm.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$movements = $stmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Riwayat Mutasi Stok Barang</h4>
        <p class="text-secondary small mb-0">Catatan lengkap keluar masuknya stok barang dari transaksi kasir, restock, maupun penyesuaian fisik.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL; ?>stock/adjust.php" class="btn btn-primary fw-semibold shadow-sm">
            <i class="bi bi-sliders me-1"></i> Input Mutasi / Restock
        </a>
    </div>
</div>

<!-- Filter Bar -->
<div class="card shadow-sm border-0 mb-4">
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
                    <option value="">-- Semua Jenis --</option>
                    <option value="masuk" <?= ($type === 'masuk') ? 'selected' : ''; ?>>Barang Masuk</option>
                    <option value="keluar" <?= ($type === 'keluar') ? 'selected' : ''; ?>>Barang Keluar</option>
                    <option value="penyesuaian" <?= ($type === 'penyesuaian') ? 'selected' : ''; ?>>Penyesuaian</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Filter Barang</label>
                <select name="product_id" class="form-select form-select-sm">
                    <option value="">-- Semua Barang --</option>
                    <?php foreach ($products_list as $pl): ?>
                        <option value="<?= $pl['id']; ?>" <?= ($product_id == $pl['id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($pl['code']); ?> - <?= htmlspecialchars($pl['name']); ?>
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

<!-- Table Card -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
        <div class="fw-bold text-dark">
            <i class="bi bi-clock-history text-primary me-2"></i>Daftar Mutasi (<?= count($movements); ?> catatan)
        </div>
        <a href="<?= BASE_URL; ?>reports/movements.php?start_date=<?= $start_date; ?>&end_date=<?= $end_date; ?>&type=<?= $type; ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-printer me-1"></i> Versi Cetak
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Waktu & Tanggal</th>
                        <th>Barang</th>
                        <th class="text-center">Jenis</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-center">Stok Awal</th>
                        <th class="text-center">Stok Akhir</th>
                        <th>No. Referensi</th>
                        <th>Petugas</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movements)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                Tidak ada data mutasi stok pada periode yang dipilih.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($movements as $m): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <div class="small fw-semibold"><?= date('d/m/Y', strtotime($m['created_at'])); ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;"><?= date('H:i:s', strtotime($m['created_at'])); ?></div>
                                </td>
                                <td>
                                    <strong class="text-dark d-block"><?= htmlspecialchars($m['product_name']); ?></strong>
                                    <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.72rem;"><?= htmlspecialchars($m['product_code']); ?></span>
                                </td>
                                <td class="text-center">
                                    <?php if ($m['type'] === 'masuk'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="bi bi-arrow-down-left me-1"></i>Masuk</span>
                                    <?php elseif ($m['type'] === 'keluar'): ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="bi bi-arrow-up-right me-1"></i>Keluar</span>
                                    <?php else: ?>
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info"><i class="bi bi-sliders me-1"></i>Penyesuaian</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center fw-bold fs-6">
                                    <?php if ($m['type'] === 'masuk'): ?>
                                        <span class="text-success">+<?= $m['quantity']; ?> <?= htmlspecialchars($m['unit']); ?></span>
                                    <?php elseif ($m['type'] === 'keluar'): ?>
                                        <span class="text-danger">-<?= $m['quantity']; ?> <?= htmlspecialchars($m['unit']); ?></span>
                                    <?php else: ?>
                                        <span class="text-primary"><?= $m['quantity']; ?> <?= htmlspecialchars($m['unit']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-muted"><?= $m['stock_before']; ?></td>
                                <td class="text-center fw-bold text-dark"><?= $m['stock_after']; ?></td>
                                <td>
                                    <span class="small font-monospace text-secondary"><?= htmlspecialchars($m['reference_no'] ?: '-'); ?></span>
                                </td>
                                <td>
                                    <span class="small text-muted"><i class="bi bi-person me-1"></i><?= htmlspecialchars($m['user_name'] ?? 'Sistem'); ?></span>
                                </td>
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
