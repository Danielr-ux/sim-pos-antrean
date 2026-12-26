<?php
/**
 * POS Transaction Processor (Backend)
 * ACID PDO Transaction: validates stock, inserts transactions, 
 * transaction_details, updates product stock, records stock_movements
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

// Must be logged in (admin or kasir)
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Sesi login telah berakhir. Silakan login kembali.']);
    exit;
}

$current_user = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.']);
    exit;
}

// Read JSON input or POST form data
$raw_input = file_get_contents('php://input');
// Strip UTF-8 BOM if present
if (substr($raw_input, 0, 3) === "\xEF\xBB\xBF") {
    $raw_input = substr($raw_input, 3);
}
$data = json_decode($raw_input, true);

if (!$data) {
    $data = $_POST;
}

$items          = $data['items'] ?? [];
$customer_name  = trim($data['customer_name'] ?? 'Umum');
$paid_amount    = (float)($data['paid_amount'] ?? 0);

$payment_method = trim($data['payment_method'] ?? 'tunai');

// Metode pembayaran yang diperbolehkan
$allowed_methods = ['tunai', 'transfer'];

if (!in_array($payment_method, $allowed_methods, true)) {
    echo json_encode([
        'success' => false,
        'message' => 'Metode pembayaran tidak valid. Gunakan Tunai atau Transfer.'
    ]);
    exit;
}

$notes          = trim($data['notes'] ?? '');

if (empty($customer_name)) {
    $customer_name = 'Umum';
}

if (empty($items) || !is_array($items)) {
    echo json_encode(['success' => false, 'message' => 'Keranjang belanja masih kosong! Silakan pilih barang.']);
    exit;
}

try {
    $pdo->beginTransaction();

    $total_amount = 0;
    $total_items = 0;
    $validated_items = [];

    // 1. Validate each product and lock row for stock consistency
    foreach ($items as $item) {
        $product_id = (int)($item['id'] ?? 0);
        $qty = (int)($item['qty'] ?? 0);

        if ($product_id <= 0 || $qty <= 0) {
            throw new Exception("Data barang tidak valid.");
        }

        // Lock row with FOR UPDATE to prevent race conditions
        $stmt_p = $pdo->prepare("SELECT id, code, name, purchase_price, selling_price, stock, unit 
                                 FROM products 
                                 WHERE id = ? FOR UPDATE");
        $stmt_p->execute([$product_id]);
        $prod = $stmt_p->fetch();

        if (!$prod) {
            throw new Exception("Barang dengan ID {$product_id} tidak ditemukan.");
        }

        // Check stock availability for physical goods (services do not track stock)
        if ($prod['unit'] !== 'jasa' && $prod['stock'] < $qty) {
            throw new Exception("Stok untuk '{$prod['name']}' tidak mencukupi! Tersedia: {$prod['stock']} {$prod['unit']}, Permintaan: {$qty} {$prod['unit']}.");
        }

        $subtotal = $prod['selling_price'] * $qty;
        $total_amount += $subtotal;
        $total_items += $qty;

        $validated_items[] = [
            'product'  => $prod,
            'qty'      => $qty,
            'subtotal' => $subtotal
        ];
    }

    // 2. Validate Payment
    if ($paid_amount < $total_amount) {
        throw new Exception("Jumlah pembayaran kurang dari total belanja! Total: " . rupiah($total_amount) . ", Dibayar: " . rupiah($paid_amount));
    }

    $change_amount = $paid_amount - $total_amount;

    // 3. Generate Unique Invoice Number (e.g. TRX-YYYYMMDD-XXXX)
    $today_prefix = 'TRX-' . date('Ymd') . '-';
    $stmt_inv = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE invoice_no LIKE ?");
    $stmt_inv->execute([$today_prefix . '%']);
    $inv_sequence = (int)$stmt_inv->fetchColumn() + 1;
    $invoice_no = $today_prefix . str_pad($inv_sequence, 4, '0', STR_PAD_LEFT);

    // 4. Insert into transactions table
    $stmt_trans = $pdo->prepare("INSERT INTO transactions 
        (invoice_no, user_id, customer_name, total_items, total_amount, paid_amount, change_amount, payment_method, notes, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt_trans->execute([
        $invoice_no,
        $current_user['id'],
        $customer_name,
        $total_items,
        $total_amount,
        $paid_amount,
        $change_amount,
        $payment_method,
        $notes
    ]);
    $transaction_id = $pdo->lastInsertId();

    // 5. Insert transaction details & update product stock & record stock movement
    $stmt_det = $pdo->prepare("INSERT INTO transaction_details 
        (transaction_id, product_id, product_code, product_name, purchase_price, selling_price, quantity, subtotal) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt_up_stock = $pdo->prepare("UPDATE products SET stock = stock - ?, updated_at = NOW() WHERE id = ?");

    $stmt_sm = $pdo->prepare("INSERT INTO stock_movements 
        (product_id, user_id, type, quantity, stock_before, stock_after, reference_no, notes, created_at) 
        VALUES (?, ?, 'keluar', ?, ?, ?, ?, ?, NOW())");

    foreach ($validated_items as $v) {
        $p = $v['product'];
        $q = $v['qty'];
        $sub = $v['subtotal'];

        // Detail
        $stmt_det->execute([
            $transaction_id,
            $p['id'],
            $p['code'],
            $p['name'],
            $p['purchase_price'],
            $p['selling_price'],
            $q,
            $sub
        ]);

        // Decrement stock & record stock movement for physical goods
        if ($p['unit'] !== 'jasa') {
            $stmt_up_stock->execute([$q, $p['id']]);

            $stock_before = (int)$p['stock'];
            $stock_after = $stock_before - $q;
            $stmt_sm->execute([
                $p['id'],
                $current_user['id'],
                $q,
                $stock_before,
                $stock_after,
                $invoice_no,
                "Penjualan Kasir (Faktur: {$invoice_no})"
            ]);
        }
    }

    $pdo->commit();

    echo json_encode([
        'success'        => true,
        'message'        => 'Transaksi berhasil disimpan!',
        'transaction_id' => $transaction_id,
        'invoice_no'     => $invoice_no,
        'total_amount'   => $total_amount,
        'paid_amount'    => $paid_amount,
        'change_amount'  => $change_amount,
        'receipt_url'    => BASE_URL . 'pos/receipt.php?id=' . $transaction_id
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
