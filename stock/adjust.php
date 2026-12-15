<?php
/**
 * Penyesuaian Stok & Pengadaan (Restock)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);
$current_user = current_user();

$preselected_id = (int)($_GET['product_id'] ?? 0);

// Fetch products
$products = [];
try {
    $stmt = $pdo->query("SELECT id, code, name, stock, unit FROM products WHERE unit != 'jasa' ORDER BY name ASC");
    $products = $stmt->fetchAll();
} catch (Exception $e) {}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id   = (int)($_POST['product_id'] ?? 0);
    $type         = trim($_POST['type'] ?? ''); // 'masuk', 'keluar', 'penyesuaian'
    $quantity     = (int)($_POST['quantity'] ?? 0);
    $reference_no = trim($_POST['reference_no'] ?? '');
    $notes        = trim($_POST['notes'] ?? '');

    if ($product_id <= 0) {
        $errors[] = 'Silakan pilih barang yang akan disesuaikan.';
    }
    if (!in_array($type, ['masuk', 'keluar', 'penyesuaian'])) {
        $errors[] = 'Jenis mutasi tidak valid.';
    }
    if ($quantity <= 0 && $type !== 'penyesuaian') {
        $errors[] = 'Jumlah stok harus lebih dari 0.';
    }
    if ($quantity < 0 && $type === 'penyesuaian') {
        $errors[] = 'Jumlah stok fisik tidak boleh bernilai negatif.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Lock product row for update
            $stmt_cur = $pdo->prepare("SELECT id, name, stock, unit FROM products WHERE id = ? FOR UPDATE");
            $stmt_cur->execute([$product_id]);
            $prod = $stmt_cur->fetch();

            if (!$prod) {
                throw new Exception("Barang tidak ditemukan.");
            }

            $stock_before = (int)$prod['stock'];
            $stock_after = $stock_before;

            if ($type === 'masuk') {
                $stock_after = $stock_before + $quantity;
            } elseif ($type === 'keluar') {
                if ($quantity > $stock_before) {
                    throw new Exception("Jumlah stok keluar ({$quantity}) melebihi stok yang tersedia ({$stock_before})!");
                }
                $stock_after = $stock_before - $quantity;
            } elseif ($type === 'penyesuaian') {
                // In opname adjustment: the user inputted the actual physical stock
                $stock_after = $quantity;
                $quantity = abs($stock_after - $stock_before);
            }

            // Update product stock
            $stmt_up = $pdo->prepare("UPDATE products SET stock = ?, updated_at = NOW() WHERE id = ?");
            $stmt_up->execute([$stock_after, $product_id]);

            // Insert stock movement
            $stmt_mov = $pdo->prepare("INSERT INTO stock_movements (product_id, user_id, type, quantity, stock_before, stock_after, reference_no, notes) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt_mov->execute([$product_id, $current_user['id'], $type, $quantity, $stock_before, $stock_after, $reference_no, $notes]);

            $pdo->commit();

            flash_set('success', "Stok untuk barang '{$prod['name']}' berhasil diperbarui dari {$stock_before} menjadi {$stock_after} {$prod['unit']}.");
            header('Location: ' . BASE_URL . 'stock/movements.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

$page_title = 'Penyesuaian Stok Barang';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-1">Input Mutasi / Penyesuaian Stok</h4>
                <p class="text-secondary small mb-0">Catat penambahan stok baru dari supplier, koreksi stok opname, atau pengurangan barang rusak.</p>
            </div>
            <a href="<?= BASE_URL; ?>stock/movements.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-clock-history me-1"></i> Riwayat Mutasi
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
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pilih Barang <span class="text-danger">*</span></label>
                        <select name="product_id" id="selectProduct" class="form-select" required onchange="updateStockInfo()">
                            <option value="">-- Pilih Barang --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= $p['id']; ?>" 
                                        data-stock="<?= $p['stock']; ?>" 
                                        data-unit="<?= htmlspecialchars($p['unit']); ?>"
                                        <?= ($preselected_id == $p['id']) ? 'selected' : ''; ?>>
                                    [<?= htmlspecialchars($p['code']); ?>] <?= htmlspecialchars($p['name']); ?> (Sisa: <?= $p['stock']; ?> <?= htmlspecialchars($p['unit']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Current Stock Banner -->
                    <div class="alert alert-light border d-flex justify-content-between align-items-center p-3 mb-3 rounded d-none" id="stockInfoBanner">
                        <span class="small text-secondary">Stok Tercatat Saat Ini:</span>
                        <span class="fs-5 fw-bold text-primary" id="currentStockDisplay">0 pcs</span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jenis Penyesuaian <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="card p-2 text-center border cursor-pointer h-100" id="label-masuk">
                                    <input type="radio" name="type" value="masuk" class="form-check-input mx-auto mb-1" checked onchange="updateTypeHelp()">
                                    <strong class="text-success small d-block">Barang Masuk</strong>
                                    <span class="text-muted" style="font-size: 0.72rem;">Restock / Tambah stok</span>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <label class="card p-2 text-center border cursor-pointer h-100" id="label-keluar">
                                    <input type="radio" name="type" value="keluar" class="form-check-input mx-auto mb-1" onchange="updateTypeHelp()">
                                    <strong class="text-danger small d-block">Barang Keluar</strong>
                                    <span class="text-muted" style="font-size: 0.72rem;">Rusak / Kadaluarsa</span>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <label class="card p-2 text-center border cursor-pointer h-100" id="label-penyesuaian">
                                    <input type="radio" name="type" value="penyesuaian" class="form-check-input mx-auto mb-1" onchange="updateTypeHelp()">
                                    <strong class="text-info small d-block">Opname Fisik</strong>
                                    <span class="text-muted" style="font-size: 0.72rem;">Set angka riil stok</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold" id="qtyLabel">Jumlah Tambahan Stok Masuk <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" name="quantity" id="quantityInput" class="form-control form-control-lg fw-bold" min="1" placeholder="Masukkan jumlah unit" required>
                            <span class="input-group-text bg-light" id="unitDisplay">Unit</span>
                        </div>
                        <div class="form-text" id="qtyHelpText">Jumlah unit yang akan ditambahkan ke dalam sisa stok saat ini.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. Dokumen / Referensi (Opsional)</label>
                            <input type="text" name="reference_no" class="form-control" placeholder="Contoh: PO-2026-001, SJ-SUPPLIER">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Catatan / Keterangan</label>
                            <input type="text" name="notes" class="form-control" placeholder="Contoh: Pengiriman supplier PT Berkah">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="<?= BASE_URL; ?>products/index.php" class="btn btn-light border">Batal</a>
                        <button type="submit" class="btn btn-primary fw-semibold px-4">
                            <i class="bi bi-check-lg me-1"></i> Simpan Penyesuaian
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function updateStockInfo() {
    const sel = document.getElementById('selectProduct');
    const opt = sel.options[sel.selectedIndex];
    const banner = document.getElementById('stockInfoBanner');
    const display = document.getElementById('currentStockDisplay');
    const unitDisplay = document.getElementById('unitDisplay');

    if (opt && opt.value) {
        banner.classList.remove('d-none');
        display.innerText = opt.dataset.stock + ' ' + opt.dataset.unit;
        unitDisplay.innerText = opt.dataset.unit;
    } else {
        banner.classList.add('d-none');
        unitDisplay.innerText = 'Unit';
    }
}

function updateTypeHelp() {
    const type = document.querySelector('input[name="type"]:checked').value;
    const qtyLabel = document.getElementById('qtyLabel');
    const qtyHelp = document.getElementById('qtyHelpText');

    if (type === 'masuk') {
        qtyLabel.innerHTML = 'Jumlah Tambahan Stok Masuk <span class="text-danger">*</span>';
        qtyHelp.innerText = 'Jumlah unit yang akan ditambahkan ke dalam sisa stok saat ini.';
    } else if (type === 'keluar') {
        qtyLabel.innerHTML = 'Jumlah Stok Keluar (Pengurangan) <span class="text-danger">*</span>';
        qtyHelp.innerText = 'Jumlah unit yang akan dikurangkan dari stok saat ini.';
    } else {
        qtyLabel.innerHTML = 'Jumlah Total Stok Fisik Sebenarnya (Opname) <span class="text-danger">*</span>';
        qtyHelp.innerText = 'Sistem akan otomatis menghitung selisih dan menyesuaikan stok menjadi angka ini.';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    updateStockInfo();
    updateTypeHelp();
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
