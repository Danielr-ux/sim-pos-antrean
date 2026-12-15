<?php
/**
 * Laporan Stok Barang & Penilaian Nilai Aset
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);

$page_title = 'Laporan Stok & Nilai Aset';
require_once __DIR__ . '/../includes/header.php';

// Filters
$category_filter = trim($_GET['category'] ?? '');
$status_filter   = trim($_GET['status'] ?? '');

// Fetch Categories
$categories = [];
try {
    $stmt_cat = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $stmt_cat->fetchAll();
} catch (Exception $e) {}

// Build Query
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE 1=1";
$params = [];

if (!empty($category_filter)) {
    $query .= " AND p.category_id = ?";
    $params[] = $category_filter;
}

if ($status_filter === 'habis') {
    $query .= " AND p.stock <= 0 AND p.unit != 'jasa'";
} elseif ($status_filter === 'menipis') {
    $query .= " AND p.stock > 0 AND p.stock <= p.min_stock AND p.unit != 'jasa'";
} elseif ($status_filter === 'cukup') {
    $query .= " AND (p.stock > p.min_stock OR p.unit = 'jasa')";
}

$query .= " ORDER BY p.name ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Calculations
$total_items = count($products);
$total_units = 0;
$total_capital = 0;
$total_potential_sales = 0;

foreach ($products as $p) {
    $total_units += $p['stock'];
    $total_capital += ($p['stock'] * $p['purchase_price']);
    $total_potential_sales += ($p['stock'] * $p['selling_price']);
}

$total_potential_profit = $total_potential_sales - $total_capital;
?>

<?php include __DIR__ . '/../includes/report_tabs.php'; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Persediaan & Nilai Aset</h4>
        <p class="text-secondary small mb-0">Analisis kondisi stok fisik, nilai modal tertanam pada barang, dan potensi laba kotor.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </button>
        <a href="<?= BASE_URL; ?>reports/export.php?type=stock" class="btn btn-success fw-semibold shadow-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor Excel (CSV)
        </a>
    </div>
</div>

<!-- Filter Bar -->
<div class="card shadow-sm border-0 mb-4 no-print">
    <div class="card-body p-3">
        <form method="GET" action="" class="row g-2 align-items-center">
            <div class="col-md-4">
                <select name="category" class="form-select form-select-sm">
                    <option value="">-- Semua Kategori --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id']; ?>" <?= ($category_filter == $cat['id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- Semua Status Persediaan --</option>
                    <option value="cukup" <?= ($status_filter === 'cukup') ? 'selected' : ''; ?>>Stok Cukup</option>
                    <option value="menipis" <?= ($status_filter === 'menipis') ? 'selected' : ''; ?>>Hampir Habis (Menipis)</option>
                    <option value="habis" <?= ($status_filter === 'habis') ? 'selected' : ''; ?>>Stok Habis (0)</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Printable Header -->
<div class="d-none d-print-block mb-4 text-center border-bottom pb-3">
    <h3 class="fw-bold mb-1"><?= strtoupper(htmlspecialchars($app_store_name)); ?></h3>
    <h5>LAPORAN NILAI PERSEDIAAN STOK BARANG & ASET</h5>
    <div class="text-secondary small">Dicetak oleh: <?= htmlspecialchars($current_user['full_name']); ?> pada <?= date('d/m/Y H:i'); ?> WIB</div>
</div>

<!-- Asset Metrics Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Total Variasi Item</span>
            <div class="stat-value text-dark"><?= number_format($total_items, 0, ',', '.'); ?></div>
            <small class="text-muted">Barang terdaftar</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Total Unit Fisik</span>
            <div class="stat-value text-info"><?= number_format($total_units, 0, ',', '.'); ?></div>
            <small class="text-muted">Semua kuantiti barang</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label">Total Nilai Modal (Aset)</span>
            <div class="stat-value text-primary fs-5"><?= rupiah($total_capital); ?></div>
            <small class="text-muted">Investasi modal pokok</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card border-0 shadow-sm p-3">
            <span class="stat-label text-success">Potensi Omset Jual</span>
            <div class="stat-value text-success fs-5"><?= rupiah($total_potential_sales); ?></div>
            <small class="text-muted">Jika seluruh stok habis</small>
        </div>
    </div>
</div>

<!-- Table of Stock -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-transparent py-3">
        <div class="fw-bold text-dark"><i class="bi bi-boxes text-primary me-2"></i>Rincian Nilai Persediaan per Barang</div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th class="text-center">Sisa Stok</th>
                        <th class="text-end">Harga Beli</th>
                        <th class="text-end">Harga Jual</th>
                        <th class="text-end">Total Nilai Modal</th>
                        <th class="text-end">Potensi Omset</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">Tidak ada data barang yang sesuai.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($products as $p): 
                            $cap = $p['stock'] * $p['purchase_price'];
                            $pot = $p['stock'] * $p['selling_price'];
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><span class="badge bg-light text-primary border font-monospace"><?= htmlspecialchars($p['code']); ?></span></td>
                                <td>
                                    <strong class="text-dark d-block"><?= htmlspecialchars($p['name']); ?></strong>
                                    <small class="text-muted">Satuan: <?= htmlspecialchars($p['unit']); ?></small>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($p['category_name'] ?? 'Umum'); ?></span></td>
                                <td class="text-center fw-bold fs-6 <?= ($p['unit'] !== 'jasa' && $p['stock'] <= $p['min_stock']) ? 'text-danger' : 'text-dark'; ?>">
                                    <?= $p['unit'] === 'jasa' ? '-' : number_format($p['stock'], 0, ',', '.'); ?>
                                </td>
                                <td class="text-end text-muted small"><?= rupiah($p['purchase_price']); ?></td>
                                <td class="text-end fw-semibold"><?= rupiah($p['selling_price']); ?></td>
                                <td class="text-end text-dark"><?= rupiah($cap); ?></td>
                                <td class="text-end text-primary fw-semibold"><?= rupiah($pot); ?></td>
                                <td>
                                    <?php if ($p['unit'] === 'jasa'): ?>
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info">Jasa</span>
                                    <?php elseif ($p['stock'] <= 0): ?>
                                        <span class="badge badge-stock-habis">Habis</span>
                                    <?php elseif ($p['stock'] <= $p['min_stock']): ?>
                                        <span class="badge badge-stock-menipis">Menipis</span>
                                    <?php else: ?>
                                        <span class="badge badge-stock-cukup">Cukup</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($products)): ?>
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="4" class="text-end">TOTAL KESELURUHAN:</td>
                            <td class="text-center"><?= number_format($total_units, 0, ',', '.'); ?></td>
                            <td colspan="2"></td>
                            <td class="text-end text-dark"><?= rupiah($total_capital); ?></td>
                            <td class="text-end text-primary"><?= rupiah($total_potential_sales); ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
