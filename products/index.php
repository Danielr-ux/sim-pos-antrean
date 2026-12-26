<?php
/**
 * Data Barang (Inventory Management)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);

$page_title = 'Data Stok Barang';
require_once __DIR__ . '/../includes/header.php';

// Filtering and Searching
$search = trim($_GET['search'] ?? '');
$category_filter = trim($_GET['category'] ?? '');
$stock_status = trim($_GET['status'] ?? '');

// Fetch Categories for Filter Dropdown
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

if (!empty($search)) {
    $query .= " AND (p.name LIKE ? OR p.code LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if (!empty($category_filter)) {
    $query .= " AND p.category_id = ?";
    $params[] = $category_filter;
}

if ($stock_status === 'habis') {
    $query .= " AND p.stock <= 0 AND p.unit != 'jasa'";
} elseif ($stock_status === 'menipis') {
    $query .= " AND p.stock > 0 AND p.stock <= p.min_stock AND p.unit != 'jasa'";
} elseif ($stock_status === 'cukup') {
    $query .= " AND (p.stock > p.min_stock OR p.unit = 'jasa')";
}


$query .= " ORDER BY p.created_at DESC, p.id DESC";


$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Stok Barang</h4>
        <p class="text-secondary small mb-0">Kelola informasi persediaan barang, harga jual/beli, dan pantau status stok.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL; ?>products/create.php" class="btn btn-primary fw-semibold shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Barang Baru
        </a>
        <a href="<?= BASE_URL; ?>products/categories.php" class="btn btn-outline-secondary">
            <i class="bi bi-tags me-1"></i> Kategori
        </a>
        <a href="<?= BASE_URL; ?>stock/adjust.php" class="btn btn-outline-primary">
            <i class="bi bi-sliders me-1"></i> Penyesuaian Stok
        </a>
    </div>
</div>

<!-- Filter and Search Bar -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="" class="row g-2 align-items-center">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Cari nama atau kode barang..." value="<?= htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="">-- Semua Kategori --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id']; ?>" <?= ($category_filter == $cat['id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">-- Semua Kondisi Stok --</option>
                    <option value="cukup" <?= ($stock_status === 'cukup') ? 'selected' : ''; ?>>Stok Cukup</option>
                    <option value="menipis" <?= ($stock_status === 'menipis') ? 'selected' : ''; ?>>Hampir Habis (Menipis)</option>
                    <option value="habis" <?= ($stock_status === 'habis') ? 'selected' : ''; ?>>Habis (0)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <?php if (!empty($search) || !empty($category_filter) || !empty($stock_status)): ?>
                    <a href="<?= BASE_URL; ?>products/index.php" class="btn btn-light border text-danger" title="Reset Filter">
                        <i class="bi bi-x-lg"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Products Table Card -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
        <div class="fw-bold text-dark">
            <i class="bi bi-boxes text-primary me-2"></i>Daftar Persediaan Barang (<?= count($products); ?> item)
        </div>
        <a href="<?= BASE_URL; ?>reports/stock.php" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-printer me-1"></i> Cetak Laporan Stok
        </a>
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
                        <th class="text-end">Harga Beli</th>
                        <th class="text-end">Harga Jual</th>
                        <th class="text-center">Sisa Stok</th>
                        <th>Satuan</th>
                        <th>Status</th>
                        <th class="text-center" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                Tidak ada data barang yang sesuai dengan filter atau kata kunci pencarian.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($products as $p): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <span class="badge bg-light text-primary border font-monospace"><?= htmlspecialchars($p['code']); ?></span>
                                </td>
                                <td>
                                    <strong class="text-dark d-block"><?= htmlspecialchars($p['name']); ?></strong>
                                    <small class="text-muted">Batas Min: <?= $p['min_stock']; ?> <?= htmlspecialchars($p['unit']); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($p['category_name'] ?? 'Umum'); ?></span>
                                </td>
                                <td class="text-end text-secondary small"><?= rupiah($p['purchase_price']); ?></td>
                                <td class="text-end fw-semibold text-primary"><?= rupiah($p['selling_price']); ?></td>
                                <td class="text-center">
                                    <?php if ($p['unit'] === 'jasa'): ?>
                                        <span class="text-muted">-</span>
                                    <?php else: ?>
                                        <span class="fs-6 fw-bold <?= $p['stock'] <= $p['min_stock'] ? 'text-danger' : 'text-dark'; ?>">
                                            <?= number_format($p['stock'], 0, ',', '.'); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($p['unit']); ?></td>
                                <td>
                                    <?php if ($p['unit'] === 'jasa'): ?>
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info px-2 py-1"><i class="bi bi-wrench me-1"></i>Jasa</span>
                                    <?php elseif ($p['stock'] <= 0): ?>
                                        <span class="badge badge-stock-habis px-2 py-1"><i class="bi bi-x-circle me-1"></i>Habis</span>
                                    <?php elseif ($p['stock'] <= $p['min_stock']): ?>
                                        <span class="badge badge-stock-menipis px-2 py-1"><i class="bi bi-exclamation-triangle me-1"></i>Menipis</span>
                                    <?php else: ?>
                                        <span class="badge badge-stock-cukup px-2 py-1"><i class="bi bi-check2 me-1"></i>Cukup</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= BASE_URL; ?>products/edit.php?id=<?= $p['id']; ?>" class="btn btn-outline-secondary" title="Edit Barang">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <a href="<?= BASE_URL; ?>stock/adjust.php?product_id=<?= $p['id']; ?>" class="btn btn-outline-info" title="Penyesuaian / Tambah Stok">
                                            <i class="bi bi-plus-slash-minus"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline-danger" title="Hapus Barang" onclick="confirmDelete(<?= $p['id']; ?>, '<?= htmlspecialchars(addslashes($p['name'])); ?>')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    confirmAction(`Apakah Anda yakin ingin menghapus barang "${name}"? Tindakan ini tidak dapat dibatalkan.`, () => {
        window.location.href = `<?= BASE_URL; ?>products/delete.php?id=${id}`;
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
