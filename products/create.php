<?php
/**
 * Tambah Barang Baru
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);
$current_user = current_user();

// Fetch categories
$categories = [];
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll();
} catch (Exception $e) {}

// Auto-generate code candidate
$default_code = 'BRG' . strtoupper(substr(uniqid(), -6));

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code           = strtoupper(trim($_POST['code'] ?? ''));
    $name           = trim($_POST['name'] ?? '');
    $category_id    = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $unit           = trim($_POST['unit'] ?? 'pcs');
    $purchase_price = (float)str_replace(['.', ','], ['', '.'], $_POST['purchase_price'] ?? 0);
    $selling_price  = (float)str_replace(['.', ','], ['', '.'], $_POST['selling_price'] ?? 0);
    $stock          = (int)($_POST['stock'] ?? 0);
    $min_stock      = (int)($_POST['min_stock'] ?? 5);

    // Validation
    if (empty($code)) {
        $errors[] = 'Kode barang wajib diisi.';
    }
    if (empty($name)) {
        $errors[] = 'Nama barang wajib diisi.';
    }
    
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

    if ($purchase_price < 0 || $selling_price < 0) {
        $errors[] = 'Harga beli dan harga jual tidak boleh bernilai negatif.';
    }
    if ($stock < 0) {
        $errors[] = 'Jumlah stok tidak boleh kurang dari 0.';
    }

    // Check code duplication
    if (empty($errors)) {
        $stmt_check = $pdo->prepare("SELECT id FROM products WHERE code = ? LIMIT 1");
        $stmt_check->execute([$code]);
        if ($stmt_check->fetch()) {
            $errors[] = "Kode barang '{$code}' sudah digunakan oleh produk lain. Gunakan kode lain.";
        }
    }

    // Process save using PDO transaction
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $sql = "INSERT INTO products (code, name, category_id, unit, purchase_price, selling_price, stock, min_stock) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$code, $name, $category_id, $unit, $purchase_price, $selling_price, $stock, $min_stock]);
            $product_id = $pdo->lastInsertId();

            // Record initial stock movement if stock > 0
            if ($stock > 0) {
                $sql_sm = "INSERT INTO stock_movements (product_id, user_id, type, quantity, stock_before, stock_after, reference_no, notes) 
                           VALUES (?, ?, 'masuk', ?, 0, ?, 'INIT-CREATE', 'Pencatatan stok awal barang baru')";
                $stmt_sm = $pdo->prepare($sql_sm);
                $stmt_sm->execute([$product_id, $current_user['id'], $stock, $stock]);
            }

            $pdo->commit();

            flash_set('success', "Barang '{$name}' berhasil ditambahkan ke inventaris!");
            header('Location: ' . BASE_URL . 'products/index.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan sistem saat menyimpan data: ' . $e->getMessage();
        }
    }
}

$page_title = 'Tambah Barang Baru';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-1">Tambah Barang Baru</h4>
                <p class="text-secondary small mb-0">Lengkapi formulir berikut untuk memasukkan produk baru ke dalam sistem.</p>
            </div>
            <a href="<?= BASE_URL; ?>products/index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
            </a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger shadow-sm mb-4">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Mohon periksa kembali input Anda:</div>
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
                            <div class="input-group">
                                <input type="text" name="code" id="productCode" class="form-control text-uppercase font-monospace" placeholder="BRG001" value="<?= htmlspecialchars($_POST['code'] ?? $default_code); ?>" required>
                                <button type="button" class="btn btn-outline-secondary" onclick="generateCode()" title="Buat Kode Acak">
                                    <i class="bi bi-arrow-repeat"></i> Auto
                                </button>
                            </div>
                            <div class="form-text">Dapat berupa kode barcode atau kode unik buatan.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">
    Kategori Barang <span class="text-danger">*</span>
</label>

<select name="category_id" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id']; ?>" <?= (($_POST['category_id'] ?? '') == $c['id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($c['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Barang Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Beras Ramos Super 5kg" value="<?= htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Harga Beli / Modal (Rp) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">Rp</span>
                                <input type="number" step="any" name="purchase_price" class="form-control" placeholder="0" value="<?= htmlspecialchars($_POST['purchase_price'] ?? '0'); ?>" required>
                            </div>
                            <div class="form-text">Harga pokok pembelian dari supplier.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Harga Jual Kasir (Rp) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">Rp</span>
                                <input type="number" step="any" name="selling_price" class="form-control" placeholder="0" value="<?= htmlspecialchars($_POST['selling_price'] ?? '0'); ?>" required>
                            </div>
                            <div class="form-text">Harga yang dikenakan kepada pelanggan.</div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Jumlah Stok Awal <span class="text-danger">*</span></label>
                            <input type="number" name="stock" class="form-control" min="0" value="<?= htmlspecialchars($_POST['stock'] ?? '0'); ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Satuan Barang <span class="text-danger">*</span></label>
                            <input type="text" name="unit" class="form-control" placeholder="pcs / box / kg / botol" value="<?= htmlspecialchars($_POST['unit'] ?? 'pcs'); ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Batas Minimum Peringatan</label>
                            <input type="number" name="min_stock" class="form-control" min="0" value="<?= htmlspecialchars($_POST['min_stock'] ?? '5'); ?>" required>
                            <div class="form-text">Muncul notifikasi jika stok &le; angka ini.</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="<?= BASE_URL; ?>products/index.php" class="btn btn-light border">Batal</a>
                        <button type="submit" class="btn btn-primary fw-semibold px-4">
                            <i class="bi bi-check-lg me-1"></i> Simpan Barang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function generateCode() {
    const random = Math.floor(1000 + Math.random() * 9000);
    document.getElementById('productCode').value = 'BRG' + random;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
