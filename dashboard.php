<?php
/**
 * Modern Dashboard
 * SIM POS & Manajemen Stok Bengkel
 */
$page_title = 'Dashboard Ringkasan';
require_once __DIR__ . '/includes/header.php';

// 1. Total Barang
$total_products = 0;
$stmt = $pdo->query("SELECT COUNT(*) FROM products");
$total_products = (int)$stmt->fetchColumn();

// 2. Total Stok Barang Tersedia
$total_stock = 0;
$stmt = $pdo->query("SELECT COALESCE(SUM(stock), 0) FROM products");
$total_stock = (int)$stmt->fetchColumn();

// 3. Jumlah Transaksi Hari Ini
$today_transactions_count = 0;
$stmt = $pdo->query("SELECT COUNT(*) FROM transactions WHERE DATE(created_at) = CURDATE()");
$today_transactions_count = (int)$stmt->fetchColumn();

// 4. Total Pendapatan Hari Ini
$today_revenue = 0;
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE DATE(created_at) = CURDATE()");
$today_revenue = (float)$stmt->fetchColumn();

// 5. Barang yang stoknya hampir habis (exclude jasa)
$low_stock_items = [];
$stmt = $pdo->query("SELECT p.*, c.name as category_name 
                     FROM products p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     WHERE p.stock <= p.min_stock AND p.unit != 'jasa'
                     ORDER BY p.stock ASC LIMIT 8");
$low_stock_items = $stmt->fetchAll();

// 6. Ringkasan Transaksi Terbaru
$recent_transactions = [];
$stmt = $pdo->query("SELECT t.*, u.full_name as cashier_name 
                     FROM transactions t 
                     LEFT JOIN users u ON t.user_id = u.id 
                     ORDER BY t.created_at DESC LIMIT 6");
$recent_transactions = $stmt->fetchAll();

// 8. Data Grafik Penjualan 7 Hari Terakhir (Chart.js)
$chart_days = [];
$chart_sales = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $date_label = date('d M', strtotime("-$i days"));
    $chart_days[] = $date_label;
    
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE DATE(created_at) = ?");
    $stmt->execute([$date]);
    $chart_sales[] = (float)$stmt->fetchColumn();
}
?>

<!-- Welcome Banner -->
<div class="card bg-primary text-white border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
    <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h4 class="fw-bold mb-1">Halo, <?= htmlspecialchars($current_user['full_name']); ?>!</h4>
            <p class="mb-0 text-white-50 small">Selamat datang di Sistem Informasi Manajemen Stok &amp; Kasir.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL; ?>pos/index.php" class="btn btn-light text-primary fw-semibold shadow-sm">
                <i class="bi bi-cart-plus-fill me-1"></i> Buka Kasir (POS)
            </a>
        </div>
    </div>
</div>

<!-- 4 Stat Cards (Key Metrics) -->
<div class="row g-3 mb-4">
    <!-- Total Barang -->
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100 shadow-sm">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="stat-label">Total Barang</span>
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-box-seam"></i>
                </div>
            </div>
            <div class="stat-value"><?= number_format($total_products, 0, ',', '.'); ?></div>
            <div class="small text-muted mt-1"><i class="bi bi-tag me-1"></i>Item terdaftar</div>
        </div>
    </div>

    <!-- Total Stok Tersedia -->
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100 shadow-sm">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="stat-label">Stok Tersedia</span>
                <div class="stat-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-boxes"></i>
                </div>
            </div>
            <div class="stat-value text-info"><?= number_format($total_stock, 0, ',', '.'); ?></div>
            <div class="small text-muted mt-1"><i class="bi bi-check2-circle me-1"></i>Unit barang ready</div>
        </div>
    </div>

    <!-- Transaksi Hari Ini -->
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100 shadow-sm">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="stat-label">Transaksi Hari Ini</span>
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-receipt-cutoff"></i>
                </div>
            </div>
            <div class="stat-value text-success"><?= number_format($today_transactions_count, 0, ',', '.'); ?></div>
            <div class="small text-muted mt-1"><i class="bi bi-arrow-up-right text-success me-1"></i>Struk tercetak</div>
        </div>
    </div>

    <!-- Pendapatan Hari Ini -->
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100 shadow-sm">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="stat-label">Pendapatan Hari Ini</span>
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
            <div class="stat-value text-primary fs-4"><?= rupiah($today_revenue); ?></div>
            <div class="small text-muted mt-1"><i class="bi bi-wallet2 me-1"></i>Omset hari ini</div>
        </div>
    </div>
</div>

<!-- Alert Banner jika ada stok hampir habis -->
<?php if (!empty($low_stock_items)): ?>
    <div class="alert alert-warning border-warning shadow-sm d-flex align-items-center justify-content-between mb-4 p-3 rounded-3" role="alert">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; flex-shrink: 0;">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            </div>
            <div>
                <strong class="d-block text-dark">Peringatan: Terdapat <?= count($low_stock_items); ?> barang dengan stok menipis/habis!</strong>
                <span class="small text-secondary">Segera lakukan pengadaan atau restock barang agar transaksi tidak terhambat.</span>
            </div>
        </div>
        <a href="<?= BASE_URL; ?>products/index.php" class="btn btn-warning btn-sm text-dark fw-semibold text-nowrap">
            <i class="bi bi-eye me-1"></i> Periksa Stok
        </a>
    </div>
<?php endif; ?>

<!-- Chart & Low Stock Section -->
<div class="row g-4 mb-4">
    <!-- Chart Penjualan 7 Hari -->
    <div class="col-lg-8">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
                <div class="fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-bar-chart-fill text-primary"></i> Tren Penjualan 7 Hari Terakhir
                </div>
                <span class="badge bg-light text-secondary border">Mingguan</span>
            </div>
            <div class="card-body">
                <div style="height: 280px; position: relative;">
                    <canvas id="salesTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Low Stock Items List -->
    <div class="col-lg-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
                <div class="fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-shield-exclamation text-warning"></i> Stok Menipis
                </div>
                <a href="<?= BASE_URL; ?>products/index.php" class="small text-decoration-none fw-semibold">Semua &rarr;</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($low_stock_items)): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-check2-circle text-success display-4 d-block mb-2"></i>
                        <p class="small mb-0">Semua persediaan barang aman di atas batas minimum.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($low_stock_items as $litem): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center p-3 border-0 border-bottom">
                                <div class="text-truncate me-2">
                                    <h6 class="mb-0 text-truncate fw-semibold small text-dark"><?= htmlspecialchars($litem['name']); ?></h6>
                                    <span class="text-muted" style="font-size: 0.75rem;">
                                        Kode: <?= htmlspecialchars($litem['code']); ?> | Min: <?= $litem['min_stock']; ?>
                                    </span>
                                </div>
                                <div class="text-end">
                                    <span class="badge <?= $litem['stock'] <= 0 ? 'badge-stock-habis' : 'badge-stock-menipis'; ?> px-2 py-1">
                                        <?= $litem['stock']; ?> <?= htmlspecialchars($litem['unit']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Ringkasan Transaksi Terbaru -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
        <div class="fw-bold text-dark d-flex align-items-center gap-2">
            <i class="bi bi-clock-history text-primary"></i> Transaksi Kasir Terbaru
        </div>
        <a href="<?= BASE_URL; ?>pos/history.php" class="btn btn-sm btn-outline-primary fw-semibold">
            <i class="bi bi-receipt me-1"></i> Lihat Semua Riwayat
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>No Faktur</th>
                        <th>Waktu Transaksi</th>
                        <th>Pelanggan</th>
                        <th>Kasir</th>
                        <th>Metode</th>
                        <th>Total Bayar</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_transactions)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada transaksi yang tercatat hari ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_transactions as $rt): ?>
                            <tr>
                                <td>
                                    <span class="fw-semibold text-primary font-monospace"><?= htmlspecialchars($rt['invoice_no']); ?></span>
                                </td>
                                <td>
                                    <span class="small text-secondary"><?= tanggal_indo($rt['created_at'], true); ?></span>
                                </td>
                                <td>
                                    <span class="fw-medium text-dark"><?= htmlspecialchars($rt['customer_name']); ?></span>
                                </td>
                                <td>
                                    <span class="small text-muted"><i class="bi bi-person me-1"></i><?= htmlspecialchars($rt['cashier_name'] ?? 'Kasir'); ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary text-uppercase" style="font-size: 0.7rem;">
                                        <?= htmlspecialchars($rt['payment_method']); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong class="text-dark"><?= rupiah($rt['total_amount']); ?></strong>
                                </td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL; ?>pos/receipt.php?id=<?= $rt['id']; ?>" target="_blank" class="btn btn-sm btn-light border text-primary" title="Cetak Struk">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart Script -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('salesTrendChart');
    if (!ctx) return;

    const labels = <?= json_encode($chart_days); ?>;
    const dataSales = <?= json_encode($chart_sales); ?>;

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: dataSales,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                borderWidth: 2.5,
                tension: 0.35,
                fill: true,
                pointBackgroundColor: '#2563eb',
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' Total: Rp ' + context.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        callback: function(value) {
                            if (value >= 1000000) return (value / 1000000) + ' Jt';
                            if (value >= 1000) return (value / 1000) + ' Rb';
                            return value;
                        }
                    }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
