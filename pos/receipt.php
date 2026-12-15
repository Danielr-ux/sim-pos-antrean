<?php
/**
 * Printable Thermal Receipt
 * Formatted for standard 58mm / 80mm POS printers
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

check_login();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    die("ID transaksi tidak valid.");
}

// Fetch transaction
$stmt = $pdo->prepare("SELECT t.*, u.full_name as cashier_name 
                       FROM transactions t 
                       LEFT JOIN users u ON t.user_id = u.id 
                       WHERE t.id = ? LIMIT 1");
$stmt->execute([$id]);
$trx = $stmt->fetch();

if (!$trx) {
    die("Data transaksi tidak ditemukan.");
}

// Fetch transaction details
$stmt_det = $pdo->prepare("SELECT * FROM transaction_details WHERE transaction_id = ? ORDER BY id ASC");
$stmt_det->execute([$id]);
$details = $stmt_det->fetchAll();

// Store Settings
$store_name = get_setting($pdo, 'store_name', APP_NAME);
$store_address = get_setting($pdo, 'store_address', 'Jl. Merdeka No. 45, Jakarta');
$store_phone = get_setting($pdo, 'store_phone', '0812-3456-7890');
$receipt_footer = get_setting($pdo, 'receipt_footer', "Terima kasih atas kunjungan Anda!\nBarang yang sudah dibeli tidak dapat ditukar.");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran - <?= htmlspecialchars($trx['invoice_no']); ?></title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            background: #f1f5f9;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .receipt-card {
            background: #fff;
            width: 78mm;
            padding: 5mm;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .fs-title { font-size: 15px; font-weight: bold; }
        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }
        .double-divider {
            border-top: 1px double #000;
            margin: 6px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            padding: 2px 0;
            vertical-align: top;
        }
        .item-name {
            display: block;
            font-weight: bold;
        }
        .item-detail {
            font-size: 11px;
            color: #333;
        }
        .btn-print-toolbar {
            margin-bottom: 15px;
            display: flex;
            gap: 10px;
        }
        .btn {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-family: sans-serif;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }
        .btn-outline {
            background: transparent;
            color: #475569;
            border: 1px solid #94a3b8;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .btn-print-toolbar {
                display: none !important;
            }
            .receipt-card {
                width: 100%;
                border: none;
                box-shadow: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>

<div class="btn-print-toolbar">
    <button class="btn" onclick="window.print()">
        <span style="font-size: 15px;">🖨️</span> Cetak Struk (Print)
    </button>
    <a href="<?= BASE_URL; ?>pos/index.php" class="btn btn-outline">
        &larr; Kembali ke Kasir
    </a>
</div>

<div class="receipt-card" id="receipt-print-area">
    <!-- Header -->
    <div class="text-center">
        <div class="fs-title"><?= strtoupper(htmlspecialchars($store_name)); ?></div>
        <div><?= htmlspecialchars($store_address); ?></div>
        <div>Telp: <?= htmlspecialchars($store_phone); ?></div>
    </div>

    <div class="divider"></div>

    <!-- Info Faktur -->
    <table>
        <tr>
            <td>No Faktur</td>
            <td class="text-end fw-bold"><?= htmlspecialchars($trx['invoice_no']); ?></td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td class="text-end"><?= date('d/m/Y H:i', strtotime($trx['created_at'])); ?></td>
        </tr>
        <tr>
            <td>Kasir</td>
            <td class="text-end"><?= htmlspecialchars($trx['cashier_name'] ?? 'Kasir'); ?></td>
        </tr>
        <tr>
            <td>Pelanggan</td>
            <td class="text-end"><?= htmlspecialchars($trx['customer_name']); ?></td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- Items List -->
    <table>
        <tbody>
            <?php foreach ($details as $d): ?>
                <tr>
                    <td colspan="2">
                        <span class="item-name"><?= htmlspecialchars($d['product_name']); ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="item-detail">
                        <?= $d['quantity']; ?> x <?= number_format($d['selling_price'], 0, ',', '.'); ?>
                    </td>
                    <td class="text-end fw-bold">
                        <?= number_format($d['subtotal'], 0, ',', '.'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="divider"></div>

    <!-- Totals -->
    <table>
        <tr>
            <td class="fw-bold">TOTAL BELANJA</td>
            <td class="text-end fw-bold fs-title">Rp <?= number_format($trx['total_amount'], 0, ',', '.'); ?></td>
        </tr>
        <tr>
            <td>Metode Bayar</td>
            <td class="text-end"><?= strtoupper($trx['payment_method']); ?></td>
        </tr>
        <tr>
            <td>Bayar (Cash/Nominal)</td>
            <td class="text-end">Rp <?= number_format($trx['paid_amount'], 0, ',', '.'); ?></td>
        </tr>
        <tr>
            <td class="fw-bold">KEMBALIAN</td>
            <td class="text-end fw-bold">Rp <?= number_format($trx['change_amount'], 0, ',', '.'); ?></td>
        </tr>
    </table>

    <div class="double-divider"></div>

    <!-- Footer Greetings -->
    <div class="text-center" style="font-size: 11px; white-space: pre-line; margin-top: 5px;">
        <?= htmlspecialchars($receipt_footer); ?>
    </div>
</div>

<script>
// Auto print if opened directly with ?autoprint=1
if (window.location.search.includes('autoprint=1')) {
    window.onload = function() {
        window.print();
    };
}
</script>

</body>
</html>
