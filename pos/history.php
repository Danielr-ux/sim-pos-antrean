<?php
/**
 * Riwayat Transaksi Kasir
 */
$page_title = 'Riwayat Transaksi';
require_once __DIR__ . '/../includes/header.php';

// Filters
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$end_date   = $_GET['end_date'] ?? date('Y-m-d');
$search     = trim($_GET['search'] ?? '');
$method     = trim($_GET['method'] ?? '');

$query = "SELECT t.*, u.full_name as cashier_name 
          FROM transactions t 
          LEFT JOIN users u ON t.user_id = u.id 
          WHERE DATE(t.created_at) BETWEEN ? AND ?";
$params = [$start_date, $end_date];

if (!empty($search)) {
    $query .= " AND (t.invoice_no LIKE ? OR t.customer_name LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if (!empty($method)) {
    $query .= " AND t.payment_method = ?";
    $params[] = $method;
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Calculate totals for filtered transactions
$total_revenue = 0;
$total_tx_count = count($transactions);
foreach ($transactions as $t) {
    $total_revenue += $t['total_amount'];
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Riwayat Transaksi Penjualan</h4>
        <p class="text-secondary small mb-0">Daftar struk transaksi kasir, detail belanja barang, dan status pembayaran.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL; ?>pos/index.php" class="btn btn-primary fw-semibold shadow-sm">
            <i class="bi bi-cart-plus-fill me-1"></i> Buka Kasir (POS)
        </a>
    </div>
</div>

<!-- Summary Mini Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm border-0 p-3 bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small text-muted fw-semibold text-uppercase">Jumlah Transaksi Terfilter</span>
                    <h3 class="fw-bold text-dark mb-0 mt-1"><?= number_format($total_tx_count, 0, ',', '.'); ?></h3>
                </div>
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm border-0 p-3 bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small text-muted fw-semibold text-uppercase">Total Omset Penjualan</span>
                    <h3 class="fw-bold text-primary mb-0 mt-1"><?= rupiah($total_revenue); ?></h3>
                </div>
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="" class="row g-2 align-items-center">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($start_date); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($end_date); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Cari No Faktur / Pelanggan</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="TRX- / Nama pembeli..." value="<?= htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-secondary mb-1">Metode Bayar</label>
                <select name="method" class="form-select form-select-sm">
                    <option value="">-- Semua --</option>
                    <option value="tunai" <?= ($method === 'tunai') ? 'selected' : ''; ?>>Tunai</option>
                    <option value="qris" <?= ($method === 'qris') ? 'selected' : ''; ?>>QRIS</option>
                    <option value="transfer" <?= ($method === 'transfer') ? 'selected' : ''; ?>>Transfer</option>
                </select>
            </div>
            <div class="col-md-1 d-flex align-items-end pt-3">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-funnel"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Transactions Table -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-transparent py-3">
        <div class="fw-bold text-dark"><i class="bi bi-list-check text-primary me-2"></i>Daftar Transaksi</div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>No. Faktur</th>
                        <th>Waktu</th>
                        <th>Pelanggan</th>
                        <th>Kasir</th>
                        <th>Metode</th>
                        <th class="text-end">Total Belanja</th>
                        <th class="text-center" style="width: 130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                Tidak ada data transaksi yang sesuai pada periode ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($transactions as $tr): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <span class="fw-bold font-monospace text-primary"><?= htmlspecialchars($tr['invoice_no']); ?></span>
                                </td>
                                <td>
                                    <div class="small fw-semibold"><?= date('d/m/Y', strtotime($tr['created_at'])); ?></div>
                                    <div class="text-muted" style="font-size: 0.72rem;"><?= date('H:i:s', strtotime($tr['created_at'])); ?></div>
                                </td>
                                <td>
                                    <strong class="text-dark"><?= htmlspecialchars($tr['customer_name']); ?></strong>
                                </td>
                                <td>
                                    <span class="small text-secondary"><i class="bi bi-person me-1"></i><?= htmlspecialchars($tr['cashier_name'] ?? 'Kasir'); ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border text-uppercase" style="font-size: 0.72rem;"><?= htmlspecialchars($tr['payment_method']); ?></span>
                                </td>
                                <td class="text-end fw-bold text-primary">
                                    <?= rupiah($tr['total_amount']); ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= BASE_URL; ?>pos/receipt.php?id=<?= $tr['id']; ?>" target="_blank" class="btn btn-outline-secondary" title="Cetak Ulang Struk">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline-primary" title="Lihat Rincian Barang" onclick="viewDetail(<?= $tr['id']; ?>, '<?= htmlspecialchars($tr['invoice_no']); ?>')">
                                            <i class="bi bi-eye"></i>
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

<!-- Modal Detail Transaksi -->
<div class="modal fade" id="detailTransactionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Detail Transaksi: <span id="detailInvoiceTitle" class="text-primary font-monospace"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" id="detailModalBody">
                <div class="p-4 text-center">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                <a href="#" id="detailPrintLink" target="_blank" class="btn btn-primary fw-semibold">
                    <i class="bi bi-printer me-1"></i> Cetak Struk
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function viewDetail(id, invoiceNo) {
    document.getElementById('detailInvoiceTitle').innerText = invoiceNo;
    document.getElementById('detailPrintLink').href = `<?= BASE_URL; ?>pos/receipt.php?id=${id}`;

    const body = document.getElementById('detailModalBody');
    body.innerHTML = '<div class="p-5 text-center"><div class="spinner-border text-primary" role="status"></div><div class="small text-muted mt-2">Memuat rincian transaksi...</div></div>';

    new bootstrap.Modal(document.getElementById('detailTransactionModal')).show();

    fetch(`<?= BASE_URL; ?>pos/detail.php?id=${id}`)
        .then(res => res.text())
        .then(html => {
            body.innerHTML = html;
        })
        .catch(err => {
            body.innerHTML = '<div class="alert alert-danger m-3">Gagal memuat rincian transaksi.</div>';
        });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
