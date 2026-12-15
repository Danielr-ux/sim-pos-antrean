<?php
/**
 * Hapus Barang
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

check_role(['admin']);

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    flash_set('danger', 'ID barang tidak valid.');
    header('Location: ' . BASE_URL . 'products/index.php');
    exit;
}

try {
    // Check if product exists
    $stmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product_name = $stmt->fetchColumn();

    if (!$product_name) {
        flash_set('danger', 'Barang tidak ditemukan.');
        header('Location: ' . BASE_URL . 'products/index.php');
        exit;
    }

    // Check if product has transaction history
    $stmt_trx = $pdo->prepare("SELECT COUNT(*) FROM transaction_details WHERE product_id = ?");
    $stmt_trx->execute([$id]);
    $trx_count = (int)$stmt_trx->fetchColumn();

    if ($trx_count > 0) {
        // Prevent deletion to preserve financial audit trail
        flash_set('warning', "Barang '{$product_name}' tidak dapat dihapus karena sudah memiliki {$trx_count} riwayat transaksi penjualan. Anda dapat mengubah jumlah stoknya menjadi 0 jika barang sudah tidak dijual.");
        header('Location: ' . BASE_URL . 'products/index.php');
        exit;
    }

    // Delete product (cascades to stock_movements)
    $stmt_del = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt_del->execute([$id]);

    flash_set('success', "Barang '{$product_name}' berhasil dihapus dari sistem.");
} catch (Exception $e) {
    flash_set('danger', 'Gagal menghapus barang: ' . $e->getMessage());
}

header('Location: ' . BASE_URL . 'products/index.php');
exit;
