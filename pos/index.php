<?php
/**
 * Sistem Kasir (Point of Sale) Modern
 */
$page_title = 'Kasir Penjualan (POS)';
require_once __DIR__ . '/../includes/header.php';
// Both admin and kasir are allowed

// Fetch all available products with category
$stmt_prod = $pdo->query("SELECT p.*, c.name as category_name 
                          FROM products p 
                          LEFT JOIN categories c ON p.category_id = c.id 
                          ORDER BY p.name ASC");
$all_products = $stmt_prod->fetchAll();

// Fetch categories for filter tabs
$stmt_cat = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt_cat->fetchAll();
?>

<div class="row g-3">
    <!-- LEFT COLUMN: Product Catalog, Search & Filter -->
    <div class="col-lg-7 col-xl-8">
        <!-- Search and Quick Category Filter -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body p-3">
                <div class="row g-2 align-items-center">
                    <div class="col-md-7">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" id="posSearchInput" class="form-control" placeholder="Cari nama atau barcode/kode barang..." autofocus>
                            <button class="btn btn-outline-secondary" type="button" id="clearSearchBtn" title="Hapus"><i class="bi bi-x-lg"></i></button>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <select id="posCategoryFilter" class="form-select">
                            <option value="all">Semua Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id']; ?>"><?= htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product Grid / List -->
        <div class="card shadow-sm border-0" style="min-height: 520px;">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-2 px-3">
                <span class="small fw-bold text-dark"><i class="bi bi-grid-fill text-primary me-1"></i> Katalog Barang (<span id="visibleProductsCount"><?= count($all_products); ?></span> item)</span>
                <span class="small text-muted">Klik barang untuk menambahkan ke keranjang</span>
            </div>
            <div class="card-body p-3">
                <div class="row g-3" id="productGridContainer">
                    <?php foreach ($all_products as $p):
                        $is_service = ($p['unit'] === 'jasa');
                        $is_out = (!$is_service && $p['stock'] <= 0);
                    ?>
                        <div class="col-6 col-md-4 col-xl-3 product-item-card" 
                             data-id="<?= $p['id']; ?>"
                             data-code="<?= htmlspecialchars($p['code']); ?>"
                             data-name="<?= htmlspecialchars(strtolower($p['name'])); ?>"
                             data-category="<?= $p['category_id'] ?? '0'; ?>"
                             data-price="<?= $p['selling_price']; ?>"
                             data-stock="<?= $p['stock']; ?>"
                             data-unit="<?= htmlspecialchars($p['unit']); ?>">
                            <div class="card h-100 pos-product-card p-2 text-start position-relative <?= $is_out ? 'opacity-50' : ''; ?>" 
                                 onclick="addToCart(<?= htmlspecialchars(json_encode([
                                     'id' => (int)$p['id'],
                                     'code' => $p['code'],
                                     'name' => $p['name'],
                                     'price' => (float)$p['selling_price'],
                                     'stock' => (int)$p['stock'],
                                     'unit' => $p['unit']
                                 ])); ?>)">
                                
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-light text-primary border font-monospace" style="font-size: 0.7rem;"><?= htmlspecialchars($p['code']); ?></span>
                                    <?php if ($is_service): ?>
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info" style="font-size: 0.7rem;">Jasa</span>
                                    <?php else: ?>
                                        <span class="badge <?= $p['stock'] <= 0 ? 'bg-danger' : ($p['stock'] <= $p['min_stock'] ? 'bg-warning text-dark' : 'bg-success bg-opacity-10 text-success border border-success'); ?>" style="font-size: 0.7rem;">
                                            Stok: <?= $p['stock']; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="fw-semibold text-dark small text-truncate-2 mb-2" style="min-height: 38px; line-height: 1.25;">
                                    <?= htmlspecialchars($p['name']); ?>
                                </div>

                                <div class="mt-auto d-flex justify-content-between align-items-center">
                                    <strong class="text-primary fs-6"><?= rupiah($p['selling_price']); ?></strong>
                                    <button class="btn btn-sm btn-primary rounded-circle p-0 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;" <?= $is_out ? 'disabled' : ''; ?> title="Tambah">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="noProductMatch" class="text-center py-5 text-muted" style="display: none;">
                    <i class="bi bi-search fs-1 d-block mb-2 text-secondary"></i>
                    <p class="mb-0">Tidak ada produk yang cocok dengan pencarian.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT COLUMN: Shopping Cart & Checkout Panel -->
    <div class="col-lg-5 col-xl-4">
        <div class="pos-cart-panel shadow-sm">
            <!-- Header Cart -->
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light rounded-top">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-cart3 text-primary fs-5"></i>
                    <strong class="text-dark">Keranjang Belanja</strong>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearCart()" title="Kosongkan Keranjang">
                    <i class="bi bi-trash me-1"></i> Reset
                </button>
            </div>

            <!-- Customer Input -->
            <div class="p-3 border-bottom bg-white">
                <label class="form-label text-secondary mb-1" style="font-size: 0.75rem;">Nama Pelanggan</label>
                <input type="text" id="customerNameInput" class="form-control form-control-sm" placeholder="Umum / Nama Pembeli" value="Pelanggan Umum">
            </div>

            <!-- Cart Items List (Scrollable) -->
            <div class="pos-cart-items" id="cartItemsList">
                <div class="text-center py-5 text-muted" id="emptyCartMessage">
                    <i class="bi bi-cart-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                    <p class="small mb-0">Keranjang masih kosong.<br>Silakan pilih barang di katalog sebelah kiri.</p>
                </div>
            </div>

            <!-- Cart Footer (Calculations & Payment) -->
            <div class="pos-cart-footer">
                <!-- Total Amount -->
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-secondary fw-semibold">Total Tagihan:</span>
                    <span class="fs-4 fw-bold text-primary" id="totalAmountDisplay">Rp 0</span>
                </div>

                <!-- Payment Method -->
                <div class="mb-2">
                    <div class="d-flex gap-2">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="payment_method" id="payTunai" value="tunai" checked>
                            <label class="form-check-label small" for="payTunai">Tunai</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="payment_method" id="payQRIS" value="qris">
                            <label class="form-check-label small" for="payQRIS">QRIS</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="payment_method" id="payTransfer" value="transfer">
                            <label class="form-check-label small" for="payTransfer">Transfer</label>
                        </div>
                    </div>
                </div>

                <!-- Quick Cash Presets -->
                <div class="d-flex flex-wrap gap-1 mb-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 small" onclick="setCashExact()">Uang Pas</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 small" onclick="addCash(10000)">+10rb</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 small" onclick="addCash(20000)">+20rb</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 small" onclick="addCash(50000)">+50rb</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 small" onclick="addCash(100000)">+100rb</button>
                </div>

                <!-- Input Bayar & Kembalian -->
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label text-secondary mb-1 small">Bayar (Rp):</label>
                        <input type="number" id="paidAmountInput" class="form-control fw-bold fs-6" placeholder="0" min="0" oninput="calculateChange()">
                    </div>
                    <div class="col-6">
                        <label class="form-label text-secondary mb-1 small">Kembalian:</label>
                        <div class="form-control fw-bold fs-6 bg-light text-end text-success" id="changeAmountDisplay">
                            Rp 0
                        </div>
                    </div>
                </div>

                <!-- Process Button -->
                <button type="button" id="btnProcessTransaction" class="btn btn-primary w-100 py-2 fw-bold shadow-sm" onclick="processCheckout()" disabled>
                    <i class="bi bi-check-circle-fill me-1"></i> Simpan & Bayar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Success Checkout -->
<div class="modal fade" id="modalTransactionSuccess" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content text-center p-4">
            <div class="mb-3 text-success">
                <i class="bi bi-check-circle-fill display-3"></i>
            </div>
            <h4 class="fw-bold mb-1">Transaksi Berhasil!</h4>
            <p class="text-secondary small mb-3">No. Faktur: <strong class="text-primary font-monospace" id="modalInvoiceNo">-</strong></p>

            <div class="card bg-light border-0 p-3 mb-3 text-start">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary">Total Belanja:</span>
                    <strong class="text-dark" id="modalTotalAmount">Rp 0</strong>
                </div>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary">Nominal Bayar:</span>
                    <span class="text-dark" id="modalPaidAmount">Rp 0</span>
                </div>
                <div class="d-flex justify-content-between small border-top pt-1 fw-bold">
                    <span class="text-success">Kembalian:</span>
                    <span class="text-success fs-6" id="modalChangeAmount">Rp 0</span>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="button" class="btn btn-primary fw-semibold py-2" id="btnPrintReceiptBtn" onclick="printReceiptPopup()">
                    <i class="bi bi-printer me-1"></i> Cetak Struk Pembayaran
                </button>
                <button type="button" class="btn btn-outline-secondary py-2" onclick="startNewTransaction()">
                    <i class="bi bi-arrow-repeat me-1"></i> Transaksi Baru
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// POS State
let cart = {}; // product_id -> {id, code, name, price, stock, unit, qty}
let currentReceiptUrl = '';

// Add to cart
function addToCart(product) {
    const isService = (product.unit === 'jasa');
    if (!isService && product.stock <= 0) {
        Swal.fire('Stok Habis', `Barang "${product.name}" sudah habis stoknya!`, 'warning');
        return;
    }

    if (cart[product.id]) {
        if (!isService && cart[product.id].qty + 1 > product.stock) {
            Swal.fire('Batas Stok', `Jumlah tidak dapat melebihi stok yang tersedia (${product.stock} ${product.unit}).`, 'warning');
            return;
        }
        cart[product.id].qty += 1;
    } else {
        cart[product.id] = {
            id: product.id,
            code: product.code,
            name: product.name,
            price: product.price,
            stock: product.stock,
            unit: product.unit,
            qty: 1
        };
    }

    renderCart();
}

// Update Qty
function updateCartQty(productId, newQty) {
    newQty = parseInt(newQty);
    if (isNaN(newQty) || newQty <= 0) {
        removeFromCart(productId);
        return;
    }

    const isService = (cart[productId].unit === 'jasa');
    if (!isService && newQty > cart[productId].stock) {
        Swal.fire('Batas Stok', `Maksimum stok tersedia: ${cart[productId].stock} ${cart[productId].unit}`, 'warning');
        newQty = cart[productId].stock;
    }

    cart[productId].qty = newQty;
    renderCart();
}

// Increment Qty
function changeQty(productId, delta) {
    if (!cart[productId]) return;
    const target = cart[productId].qty + delta;
    updateCartQty(productId, target);
}

// Remove from cart
function removeFromCart(productId) {
    delete cart[productId];
    renderCart();
}

// Clear cart
function clearCart() {
    cart = {};
    document.getElementById('paidAmountInput').value = '';
    renderCart();
}

// Format Rupiah
function formatRupiah(number) {
    return 'Rp ' + Number(number).toLocaleString('id-ID');
}

// Render Cart UI

// Render Cart UI
function renderCart() {
    const container = document.getElementById('cartItemsList');
    const totalDisplay = document.getElementById('totalAmountDisplay');
    const btnProcess = document.getElementById('btnProcessTransaction');

    const itemKeys = Object.keys(cart);

    // Jika keranjang kosong
    if (itemKeys.length === 0) {
        container.innerHTML = `
            <div class="text-center py-5 text-muted" id="emptyCartMessage">
                <i class="bi bi-cart-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                <p class="small mb-0">
                    Keranjang masih kosong.<br>
                    Silakan pilih barang di katalog sebelah kiri.
                </p>
            </div>
        `;

        totalDisplay.innerText = 'Rp 0';
        btnProcess.disabled = true;
        calculateChange();
        return;
    }

    let html = '';
    let grandTotal = 0;

    itemKeys.forEach(id => {
        const item = cart[id];
        const subtotal = item.price * item.qty;
        grandTotal += subtotal;

        html += `
            <div class="card p-2 mb-2 border-0 bg-light shadow-2xs">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <div class="text-truncate me-2">
                        <strong class="text-dark small d-block text-truncate">
                            ${item.name}
                        </strong>
                        <span class="text-muted" style="font-size: 0.72rem;">
                            ${formatRupiah(item.price)} / ${item.unit}
                        </span>
                    </div>

                    <button class="btn btn-sm btn-link text-danger p-0"
                        onclick="removeFromCart(${item.id})"
                        title="Hapus">
                        <i class="bi bi-x-circle"></i>
                    </button>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-1">
                    <div class="input-group input-group-sm" style="width: 110px;">
                        <button class="btn btn-outline-secondary"
                            type="button"
                            onclick="changeQty(${item.id}, -1)">-</button>

                        <input type="number"
                            class="form-control text-center p-0 fw-bold"
                            value="${item.qty}"
                            min="1"
                            ${item.unit !== 'jasa' ? `max="${item.stock}"` : ''}
                            onchange="updateCartQty(${item.id}, this.value)">

                        <button class="btn btn-outline-secondary"
                            type="button"
                            onclick="changeQty(${item.id}, 1)">+</button>
                    </div>

                    <span class="fw-bold text-primary small">
                        ${formatRupiah(subtotal)}
                    </span>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
    totalDisplay.innerText = formatRupiah(grandTotal);

    calculateChange();
}


    let html = '';
    let grandTotal = 0;

    itemKeys.forEach(id => {
        const item = cart[id];
        const subtotal = item.price * item.qty;
        grandTotal += subtotal;

        html += `
            <div class="card p-2 mb-2 border-0 bg-light shadow-2xs">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <div class="text-truncate me-2">
                        <strong class="text-dark small d-block text-truncate">${item.name}</strong>
                        <span class="text-muted" style="font-size: 0.72rem;">${formatRupiah(item.price)} / ${item.unit}</span>
                    </div>
                    <button class="btn btn-sm btn-link text-danger p-0" onclick="removeFromCart(${item.id})" title="Hapus"><i class="bi bi-x-circle"></i></button>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <div class="input-group input-group-sm" style="width: 110px;">
                        <button class="btn btn-outline-secondary" type="button" onclick="changeQty(${item.id}, -1)">-</button>
                        <input type="number" class="form-control text-center p-0 fw-bold" value="${item.qty}" min="1" ${item.unit !== 'jasa' ? `max="${item.stock}"` : ''} onchange="updateCartQty(${item.id}, this.value)">
                        <button class="btn btn-outline-secondary" type="button" onclick="changeQty(${item.id}, 1)">+</button>
                    </div>
                    <span class="fw-bold text-primary small">${formatRupiah(subtotal)}</span>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
    totalDisplay.innerText = formatRupiah(grandTotal);

    calculateChange();
}

// Calculate Change
function calculateChange() {
    const itemKeys = Object.keys(cart);
    let grandTotal = 0;
    itemKeys.forEach(id => { grandTotal += (cart[id].price * cart[id].qty); });

    const paidInput = document.getElementById('paidAmountInput');
    const changeDisplay = document.getElementById('changeAmountDisplay');
    const btnProcess = document.getElementById('btnProcessTransaction');

    const paid = parseFloat(paidInput.value) || 0;
    const change = paid - grandTotal;

    if (grandTotal > 0 && paid >= grandTotal) {
        changeDisplay.innerText = formatRupiah(change);
        changeDisplay.className = 'form-control fw-bold fs-6 bg-light text-end text-success';
        btnProcess.disabled = false;
    } else {
        changeDisplay.innerText = grandTotal > 0 && paid > 0 ? 'Kurang ' + formatRupiah(grandTotal - paid) : 'Rp 0';
        changeDisplay.className = 'form-control fw-bold fs-6 bg-light text-end ' + (paid > 0 && paid < grandTotal ? 'text-danger' : 'text-muted');
        btnProcess.disabled = true;
    }
}

// Quick Cash helpers
function setCashExact() {
    let grandTotal = 0;
    Object.keys(cart).forEach(id => { grandTotal += (cart[id].price * cart[id].qty); });
    document.getElementById('paidAmountInput').value = grandTotal;
    calculateChange();
}

function addCash(amount) {
    const current = parseFloat(document.getElementById('paidAmountInput').value) || 0;
    document.getElementById('paidAmountInput').value = current + amount;
    calculateChange();
}

// Filter and Search
const searchInput = document.getElementById('posSearchInput');
const categoryFilter = document.getElementById('posCategoryFilter');
const clearSearchBtn = document.getElementById('clearSearchBtn');

function filterProducts() {
    const term = searchInput.value.toLowerCase().trim();
    const cat = categoryFilter.value;
    const items = document.querySelectorAll('.product-item-card');
    let visibleCount = 0;

    items.forEach(el => {
        const name = el.dataset.name;
        const code = el.dataset.code.toLowerCase();
        const pCat = el.dataset.category;

        const matchSearch = term === '' || name.includes(term) || code.includes(term);
        const matchCat = cat === 'all' || pCat === cat;

        if (matchSearch && matchCat) {
            el.style.display = 'block';
            visibleCount++;
        } else {
            el.style.display = 'none';
        }
    });

    document.getElementById('visibleProductsCount').innerText = visibleCount;
    document.getElementById('noProductMatch').style.display = visibleCount === 0 ? 'block' : 'none';
}

searchInput.addEventListener('input', filterProducts);
categoryFilter.addEventListener('change', filterProducts);
clearSearchBtn.addEventListener('click', () => {
    searchInput.value = '';
    filterProducts();
});

// Process Checkout & AJAX
function processCheckout() {
    const itemKeys = Object.keys(cart);
    if (itemKeys.length === 0) {
        Swal.fire('Keranjang Kosong', 'Pilih minimal satu barang untuk bertransaksi.', 'warning');
        return;
    }

    let grandTotal = 0;
    const itemsPayload = [];
    itemKeys.forEach(id => {
        grandTotal += (cart[id].price * cart[id].qty);
        itemsPayload.push({
            id: cart[id].id,
            qty: cart[id].qty
        });
    });

    const paid = parseFloat(document.getElementById('paidAmountInput').value) || 0;
    if (paid < grandTotal) {
        Swal.fire('Pembayaran Kurang', `Total belanja: ${formatRupiah(grandTotal)}. Nominal bayar tidak boleh kurang.`, 'error');
        return;
    }

    const customerName = document.getElementById('customerNameInput').value.trim() || 'Pelanggan Umum';
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;

    const payload = {
        items: itemsPayload,
        customer_name: customerName,
        paid_amount: paid,
        payment_method: paymentMethod
    };

    // Disable button during process
    const btn = document.getElementById('btnProcessTransaction');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';

    fetch('<?= BASE_URL; ?>pos/process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Simpan & Bayar';
        btn.disabled = false;

        if (data.success) {
            currentReceiptUrl = data.receipt_url;
            document.getElementById('modalInvoiceNo').innerText = data.invoice_no;
            document.getElementById('modalTotalAmount').innerText = formatRupiah(data.total_amount);
            document.getElementById('modalPaidAmount').innerText = formatRupiah(data.paid_amount);
            document.getElementById('modalChangeAmount').innerText = formatRupiah(data.change_amount);

            // Show Success Modal
            const modal = new bootstrap.Modal(document.getElementById('modalTransactionSuccess'));
            modal.show();

            // Reset cart
            clearCart();
        } else {
            Swal.fire('Gagal Menyimpan', data.message || 'Terjadi kesalahan sistem.', 'error');
        }
    })
    .catch(err => {
        btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Simpan & Bayar';
        btn.disabled = false;
        Swal.fire('Error Jaringan', 'Gagal menghubungi server.', 'error');
    });
}

function printReceiptPopup() {
    if (currentReceiptUrl) {
        window.open(currentReceiptUrl, '_blank', 'width=420,height=600');
    }
}

function startNewTransaction() {
    bootstrap.Modal.getInstance(document.getElementById('modalTransactionSuccess')).hide();
    window.location.reload();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
