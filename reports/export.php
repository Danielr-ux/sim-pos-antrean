<?php
/**
 * Universal CSV / Excel Export Handler
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

check_role(['admin']);

$type = $_GET['type'] ?? '';

// Output CSV headers
header('Content-Type: text/csv; charset=utf-8');

// --------------------------------------------------------
// 1. Export Laporan Transaksi Periode
// --------------------------------------------------------
if ($type === 'transactions') {
    $start_date = $_GET['start_date'] ?? date('Y-m-d');
    $end_date = $_GET['end_date'] ?? date('Y-m-d');
    $user_id = !empty($_GET['user_id']) ? (int)$_GET['user_id'] : '';
    $method = trim($_GET['method'] ?? '');

    $filename = "Laporan_Transaksi_{$start_date}_sd_{$end_date}.csv";
    header("Content-Disposition: attachment; filename=\"{$filename}\"");

    $output = fopen('php://output', 'w');
    // Add UTF-8 BOM for Excel
    fputs($output, "\xEF\xBB\xBF");

    // CSV Header row
    fputcsv($output, ['No', 'No Faktur', 'Tanggal & Waktu', 'Kasir', 'Pelanggan', 'Metode Bayar', 'Total Item', 'Total Belanja (Rp)', 'Dibayar (Rp)', 'Kembalian (Rp)']);

    $query = "SELECT t.*, u.full_name as cashier_name 
              FROM transactions t 
              LEFT JOIN users u ON t.user_id = u.id 
              WHERE DATE(t.created_at) BETWEEN ? AND ?";
    $params = [$start_date, $end_date];

    if (!empty($user_id)) {
        $query .= " AND t.user_id = ?";
        $params[] = $user_id;
    }
    if (!empty($method)) {
        $query .= " AND t.payment_method = ?";
        $params[] = $method;
    }
    $query .= " ORDER BY t.created_at ASC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $no = 1;
    $total_sum = 0;
    foreach ($rows as $r) {
        $total_sum += $r['total_amount'];
        fputcsv($output, [
            $no++,
            $r['invoice_no'],
            $r['created_at'],
            $r['cashier_name'] ?? 'Kasir',
            $r['customer_name'],
            strtoupper($r['payment_method']),
            $r['total_items'],
            $r['total_amount'],
            $r['paid_amount'],
            $r['change_amount']
        ]);
    }

    fputcsv($output, ['', '', '', '', '', '', 'TOTAL OMSET', $total_sum, '', '']);
    fclose($output);
    exit;
}

// --------------------------------------------------------
// 2. Export Laporan Stok Barang
// --------------------------------------------------------
if ($type === 'stock') {
    $filename = "Laporan_Stok_Barang_" . date('Ymd') . ".csv";
    header("Content-Disposition: attachment; filename=\"{$filename}\"");

    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF");

    fputcsv($output, ['No', 'Kode Barang', 'Nama Barang', 'Kategori', 'Satuan', 'Harga Beli (Rp)', 'Harga Jual (Rp)', 'Stok Saat Ini', 'Batas Minimum', 'Total Nilai Modal (Rp)', 'Total Potensi Omset (Rp)']);

    $stmt = $pdo->query("SELECT p.*, c.name as category_name 
                         FROM products p 
                         LEFT JOIN categories c ON p.category_id = c.id 
                         ORDER BY p.name ASC");
    $rows = $stmt->fetchAll();

    $no = 1;
    $total_capital = 0;
    $total_potential = 0;
    foreach ($rows as $r) {
        $capital = $r['stock'] * $r['purchase_price'];
        $potential = $r['stock'] * $r['selling_price'];
        $total_capital += $capital;
        $total_potential += $potential;

        fputcsv($output, [
            $no++,
            $r['code'],
            $r['name'],
            $r['category_name'] ?? 'Umum',
            $r['unit'],
            $r['purchase_price'],
            $r['selling_price'],
            $r['stock'],
            $r['min_stock'],
            $capital,
            $potential
        ]);
    }

    fputcsv($output, ['', '', '', '', '', '', '', '', 'TOTAL ASET', $total_capital, $total_potential]);
    fclose($output);
    exit;
}

// --------------------------------------------------------
// 3. Export Laporan Mutasi Barang
// --------------------------------------------------------
if ($type === 'movements') {
    $start_date = $_GET['start_date'] ?? date('Y-m-d');
    $end_date = $_GET['end_date'] ?? date('Y-m-d');

    $filename = "Laporan_Mutasi_Stok_{$start_date}_sd_{$end_date}.csv";
    header("Content-Disposition: attachment; filename=\"{$filename}\"");

    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF");

    fputcsv($output, ['No', 'Tanggal', 'Kode Barang', 'Nama Barang', 'Jenis Mutasi', 'Jumlah', 'Stok Awal', 'Stok Akhir', 'No. Referensi', 'Petugas', 'Keterangan']);

    $stmt = $pdo->prepare("SELECT sm.*, p.name as product_name, p.code as product_code, p.unit, u.full_name as user_name 
                           FROM stock_movements sm 
                           JOIN products p ON sm.product_id = p.id 
                           LEFT JOIN users u ON sm.user_id = u.id 
                           WHERE DATE(sm.created_at) BETWEEN ? AND ? 
                           ORDER BY sm.created_at ASC");
    $stmt->execute([$start_date, $end_date]);
    $rows = $stmt->fetchAll();

    $no = 1;
    foreach ($rows as $r) {
        fputcsv($output, [
            $no++,
            $r['created_at'],
            $r['product_code'],
            $r['product_name'],
            strtoupper($r['type']),
            $r['quantity'] . ' ' . $r['unit'],
            $r['stock_before'],
            $r['stock_after'],
            $r['reference_no'] ?? '-',
            $r['user_name'] ?? 'Sistem',
            $r['notes'] ?? '-'
        ]);
    }
    fclose($output);
    exit;
}

// --------------------------------------------------------
// 4. Export Laporan Bulanan
// --------------------------------------------------------
if ($type === 'monthly') {
    $month = $_GET['month'] ?? date('m');
    $year  = $_GET['year'] ?? date('Y');

    $filename = "Laporan_Penjualan_Bulanan_{$year}_{$month}.csv";
    header("Content-Disposition: attachment; filename=\"{$filename}\"");

    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF");

    fputcsv($output, ['Tanggal', 'Jumlah Transaksi', 'Total Item Terjual', 'Total Omset Penjualan (Rp)', 'Total Estimasi Modal (Rp)', 'Estimasi Laba Kotor (Rp)']);

    $stmt = $pdo->prepare("SELECT t_sum.trx_date, t_sum.total_tx, t_sum.total_qty, t_sum.total_sales, COALESCE(c_sum.total_cost, 0) as total_cost
                           FROM (
                               SELECT DATE(created_at) as trx_date,
                                      COUNT(*) as total_tx,
                                      SUM(total_items) as total_qty,
                                      SUM(total_amount) as total_sales
                               FROM transactions
                               WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?
                               GROUP BY DATE(created_at)
                           ) t_sum
                           LEFT JOIN (
                               SELECT DATE(t.created_at) as trx_date,
                                      SUM(td.purchase_price * td.quantity) as total_cost
                               FROM transaction_details td
                               JOIN transactions t ON td.transaction_id = t.id
                               WHERE MONTH(t.created_at) = ? AND YEAR(t.created_at) = ?
                               GROUP BY DATE(t.created_at)
                           ) c_sum ON t_sum.trx_date = c_sum.trx_date
                           ORDER BY t_sum.trx_date ASC");
    $stmt->execute([$month, $year, $month, $year]);
    $rows = $stmt->fetchAll();

    $total_omset = 0;
    $total_cost = 0;
    $total_profit = 0;

    foreach ($rows as $r) {
        $profit = $r['total_sales'] - $r['total_cost'];
        $total_omset += $r['total_sales'];
        $total_cost += $r['total_cost'];
        $total_profit += $profit;

        fputcsv($output, [
            $r['trx_date'],
            $r['total_tx'],
            $r['total_qty'],
            $r['total_sales'],
            $r['total_cost'],
            $profit
        ]);
    }

    fputcsv($output, ['TOTAL', '', '', $total_omset, $total_cost, $total_profit]);
    fclose($output);
    exit;
}

echo "Tipe ekspor tidak didukung.";
