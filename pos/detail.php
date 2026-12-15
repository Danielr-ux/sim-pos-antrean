<?php
/**
 * Transaction Detail Partial View for Modal
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

check_login();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    echo '<div class="alert alert-danger m-3">ID tidak valid.</div>';
    exit;
}

// Fetch transaction
$stmt = $pdo->prepare("SELECT t.*, u.full_name as cashier_name 
                       FROM transactions t 
                       LEFT JOIN users u ON t.user_id = u.id 
                       WHERE t.id = ? LIMIT 1");
$stmt->execute([$id]);
$trx = $stmt->fetch();

if (!$trx) {
    echo '<div class="alert alert-danger m-3">Data transaksi tidak ditemukan.</div>';
    exit;
}

// Fetch items
$stmt_items = $pdo->prepare("SELECT * FROM transaction_details WHERE transaction_id = ? ORDER BY id ASC");
$stmt_items->execute([$id]);
$items = $stmt_items->fetchAll();

$is_admin = is_admin();
$total_profit = 0;
?>

<div class="p-4 border-bottom bg-light">
    <div class="row g-3">
        <div class="col-sm-6 col-md-3">
            <span class="text-muted small d-block">No Faktur</span>
            <strong class="font-monospace text-primary"><?= htmlspecialchars($trx['invoice_no']); ?></strong>
        </div>
        <div class="col-sm-6 col-md-3">
            <span class="text-muted small d-block">Tanggal Transaksi</span>
            <span class="fw-semibold text-dark"><?= tanggal_indo($trx['created_at'], true); ?></span>
        </div>
        <div class="col-sm-6 col-md-3">
            <span class="text-muted small d-block">Kasir Bertugas</span>
            <span class="fw-semibold text-dark"><?= htmlspecialchars($trx['cashier_name'] ?? 'Kasir'); ?></span>
        </div>
        <div class="col-sm-6 col-md-3">
            <span class="text-muted small d-block">Pelanggan</span>
            <span class="fw-semibold text-dark"><?= htmlspecialchars($trx['customer_name']); ?></span>
        </div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <th style="width: 40px;">No</th>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th class="text-end">Harga Satuan</th>
                <th class="text-center">Jumlah</th>
                <th class="text-end">Subtotal</th>
                <?php if ($is_admin): ?>
                    <th class="text-end">Estimasi Laba</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($items as $it): 
                $profit_item = ($it['selling_price'] - $it['purchase_price']) * $it['quantity'];
                $total_profit += $profit_item;
            ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><span class="badge bg-light text-secondary border font-monospace"><?= htmlspecialchars($it['product_code']); ?></span></td>
                    <td><strong class="text-dark"><?= htmlspecialchars($it['product_name']); ?></strong></td>
                    <td class="text-end text-muted"><?= rupiah($it['selling_price']); ?></td>
                    <td class="text-center fw-bold"><?= $it['quantity']; ?></td>
                    <td class="text-end fw-semibold text-primary"><?= rupiah($it['subtotal']); ?></td>
                    <?php if ($is_admin): ?>
                        <td class="text-end text-success small">+<?= rupiah($profit_item); ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot class="table-light">
            <tr>
                <td colspan="5" class="text-end fw-bold">TOTAL BELANJA:</td>
                <td class="text-end fw-bold fs-6 text-primary"><?= rupiah($trx['total_amount']); ?></td>
                <?php if ($is_admin): ?>
                    <td class="text-end fw-bold text-success">+<?= rupiah($total_profit); ?></td>
                <?php endif; ?>
            </tr>
            <tr>
                <td colspan="5" class="text-end text-muted">Nominal Pembayaran (<?= strtoupper($trx['payment_method']); ?>):</td>
                <td class="text-end fw-semibold"><?= rupiah($trx['paid_amount']); ?></td>
                <?php if ($is_admin): ?><td></td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="5" class="text-end text-muted">Uang Kembalian:</td>
                <td class="text-end fw-bold text-success"><?= rupiah($trx['change_amount']); ?></td>
                <?php if ($is_admin): ?><td></td><?php endif; ?>
            </tr>
        </tfoot>
    </table>
</div>
