<?php
/**
 * Edit Informasi Barang
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);
$current_user = current_user();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    flash_set('danger', 'ID barang tidak valid.');
    header('Location: ' . BASE_URL . 'products/index.php');
    exit;
}

// Fetch product
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    flash_set('danger', 'Data barang tidak ditemukan di sistem.');
    header('Location: ' . BASE_URL . 'products/index.php');
    exit;
}

// Fetch categories
$categories = [];
try {
    $stmt_cat = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $stmt_cat->fetchAll();
} catch (Exception $e) {}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code           = strtoupper(trim($_POST['code'] ?? ''));
    $name           = trim($_POST['name'] ?? '');
    $category_id    = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $unit           = trim($_POST['unit'] ?? 'pcs');
    $purchase_price = (float)str_replace(['.', ','], ['', '.'], $_POST['purchase_price'] ?? 0);
    $selling_price  = (float)str_replace(['.', ','], ['', '.'], $_POST['selling_price'] ?? 0);
    $new_stock      = (int)($_POST['stock'] ?? 0);
    $min_stock      = (int)($_POST['min_stock'] ?? 5);

    // Validation
    if (empty($code)) $errors[] = 'Kode barang wajib diisi.';
    if (empty($name)) $errors[] = 'Nama barang wajib diisi.';
    
// Validasi kategori wajib dipilih
if (empty($category_id)) {
    $errors[] = 'Kategori barang wajib dipilih.';
} else {
    $stmt_category = $pdo->prepare(
        "SELECT id FROM categories WHERE id = ? LIMIT 1"
    );
    $stmt_category->execute([$category_id]);

    if (!$stmt_category->fetch()) {
        $errors[] = 'Kategori yang dipilih tidak valid.';
    }
}

    if ($purchase_price < 0 || $selling_price < 0) $errors[] = 'Harga beli dan jual tidak boleh bernilai negatif.';
    if ($new_stock < 0) $errors[] = 'Stok barang tidak boleh negatif.';

    // Check duplicate code for another product
    if (empty($errors)) {
        $stmt_check = $pdo->prepare("SELECT id FROM products WHERE code = ? AND id != ? LIMIT 1");
        $stmt_check->execute([$code, $id]);
        if ($stmt_check->fetch()) {
            $errors[] = "Kode barang '{$code}' telah digunakan oleh barang lain.";
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $old_stock = (int)$product['stock'];
            $stock_diff = $new_stock - $old_stock;

            // Update product
            $sql = "UPDATE products 
                    SET code = ?, name = ?, category_id = ?, unit = ?, 
                        purchase_price = ?, selling_price = ?, stock = ?, min_stock = ?, updated_at = NOW() 
                    WHERE id = ?";
            $stmt_up = $pdo->prepare($sql);
            $stmt_up->execute([$code, $name, $category_id, $unit, $purchase_price, $selling_price, $new_stock, $min_stock, $id]);

            // If stock changed, record to stock_movements
            if ($stock_diff != 0) {
                $notes = "Penyesuaian stok saat edit data barang (Selisih: " . ($stock_diff > 0 ? "+{$stock_diff}" : "{$stock_diff}") . ")";
                
                $sql_sm = "INSERT INTO stock_movements (product_id, user_id, type, quantity, stock_before, stock_after, reference_no, notes) 
                           VALUES (?, ?, 'penyesuaian', ?, ?, ?, 'EDIT-SYNC', ?)";
                $stmt_sm = $pdo->prepare($sql_sm);
                $stmt_sm->execute([$id, $current_user['id'], abs($stock_diff), $old_stock, $new_stock, $notes]);
            }

            $pdo->commit();

            flash_set('success', "Informasi barang '{$name}' berhasil diperbarui.");
            header('Location: ' . BASE_URL . 'products/index.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal memperbarui data: ' . $e->getMessage();
        }
    }
}

$page_title = 'Edit Informasi Barang';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-1">Edit Data Barang</h4>
                <p class="text-secondary small mb-0">Ubah detail spesifikasi, harga, atau stok barang.</p>
            </div>
            <a href="<?= BASE_URL; ?>products/index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
            </a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger shadow-sm mb-4">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terjadi kesalahan:</div>
                <ul class="mb-0 small ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form method="POST" action="">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Kode Barang <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control text-uppercase font-monospace" value="<?= htmlspecialchars($_POST['code'] ?? $product['code']); ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">
    Kategori Barang <span class="text-danger">*</span>
</label>

<select name="category_id" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id']; ?>" <?= (($_POST['category_id'] ?? $product['category_id']) == $c['id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($c['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Barang Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($_POST['name'] ?? $product['name']); ?>" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Harga Beli / Modal (Rp) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">Rp</span>
                                <input type="number" step="any" name="purchase_price" class="form-control" value="<?= htmlspecialchars($_POST['purchase_price'] ?? $product['purchase_price']); ?>" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Harga Jual Kasir (Rp) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">Rp</span>
                                <input type="number" step="any" name="selling_price" class="form-control" value="<?= htmlspecialchars($_POST['selling_price'] ?? $product['selling_price']); ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Jumlah Stok Fisik <span class="text-danger">*</span></label>
                            <input type="number" name="stock" class="form-control fw-bold text-primary" min="0" value="<?= htmlspecialchars($_POST['stock'] ?? $product['stock']); ?>" required>
                            <div class="form-text">Perubahan angka akan dicatat ke riwayat mutasi stok.</div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Satuan Barang <span class="text-danger">*</span></label>
                            <input type="text" name="unit" class="form-control" value="<?= htmlspecialchars($_POST['unit'] ?? $product['unit']); ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Batas Minimum Peringatan</label>
                            <input type="number" name="min_stock" class="form-control" min="0" value="<?= htmlspecialchars($_POST['min_stock'] ?? $product['min_stock']); ?>" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="<?= BASE_URL; ?>products/index.php" class="btn btn-light border">Batal</a>
                        <button type="submit" class="btn btn-primary fw-semibold px-4">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
