<?php
/**
 * Manajemen Kategori Barang
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);

// Membuat kategori Umum jika belum tersedia
$stmt_umum = $pdo->prepare(
    "SELECT id FROM categories WHERE name = ? LIMIT 1"
);
$stmt_umum->execute(['Umum']);

if (!$stmt_umum->fetch()) {
    $stmt_insert = $pdo->prepare(
        "INSERT INTO categories (name, description)
         VALUES (?, ?)"
    );

    $stmt_insert->execute([
        'Umum',
        'Kategori umum untuk barang yang belum memiliki kategori khusus.'
    ]);
}


// Handle Add/Edit/Delete before rendering HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (!empty($name)) {
            $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            $stmt->execute([$name, $description]);
            flash_set('success', "Kategori '{$name}' berhasil ditambahkan.");
        } else {
            flash_set('danger', 'Nama kategori tidak boleh kosong.');
        }
        header('Location: ' . BASE_URL . 'products/categories.php');
        exit;
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($id > 0 && !empty($name)) {
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $description, $id]);
            flash_set('success', "Kategori '{$name}' berhasil diperbarui.");
        }
        header('Location: ' . BASE_URL . 'products/categories.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            flash_set('success', 'Kategori berhasil dihapus.');
        }
        header('Location: ' . BASE_URL . 'products/categories.php');
        exit;
    }
}

$page_title = 'Kategori Barang';
require_once __DIR__ . '/../includes/header.php';

// Fetch categories with product count
$stmt = $pdo->query("SELECT c.*, COUNT(p.id) as total_products 
                     FROM categories c 
                     LEFT JOIN products p ON c.id = p.category_id 
                     GROUP BY c.id 
                     ORDER BY c.name ASC");
$categories = $stmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Kategori Barang</h4>
        <p class="text-secondary small mb-0">Kelompokkan barang agar pencarian dan pengorganisasian stok lebih rapi.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL; ?>products/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Data Barang
        </a>
        <button type="button" class="btn btn-primary fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
        </button>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-transparent py-3">
                <div class="fw-bold text-dark"><i class="bi bi-tags text-primary me-2"></i>Daftar Kategori Terdaftar</div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 60px;">No</th>
                                <th>Nama Kategori</th>
                                <th>Deskripsi</th>
                                <th class="text-center">Jumlah Barang</th>
                                <th class="text-center" style="width: 120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Belum ada kategori yang ditambahkan.</td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($categories as $cat): ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td>
                                            <strong class="text-dark"><i class="bi bi-folder2-open text-primary me-1"></i><?= htmlspecialchars($cat['name']); ?></strong>
                                        </td>
                                        <td class="text-secondary small"><?= htmlspecialchars($cat['description'] ?: '-'); ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-primary border px-2 py-1"><?= $cat['total_products']; ?> Produk</span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-secondary" onclick="openEditModal(<?= $cat['id']; ?>, '<?= htmlspecialchars(addslashes($cat['name'])); ?>', '<?= htmlspecialchars(addslashes($cat['description'] ?? '')); ?>')">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-danger" onclick="confirmDeleteCat(<?= $cat['id']; ?>, '<?= htmlspecialchars(addslashes($cat['name'])); ?>')">
                                                    <i class="bi bi-trash"></i>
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
    </div>
</div>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="" class="modal-content">
            <input type="hidden" name="action" value="create">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Kategori Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="Contoh: Sembako, Elektronik, ATK" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi (Opsional)</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Keterangan singkat..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kategori -->
<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="" class="modal-content">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editCatId">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Kategori</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="editCatName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="description" id="editCatDesc" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Form Hidden for Delete -->
<form id="deleteCatForm" method="POST" action="" style="display:none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteCatId">
</form>

<script>
function openEditModal(id, name, desc) {
    document.getElementById('editCatId').value = id;
    document.getElementById('editCatName').value = name;
    document.getElementById('editCatDesc').value = desc;
    new bootstrap.Modal(document.getElementById('editCategoryModal')).show();
}

function confirmDeleteCat(id, name) {
    confirmAction(`Hapus kategori "${name}"? Barang di dalam kategori ini tidak akan terhapus, melainkan dikosongkan kategorinya.`, () => {
        document.getElementById('deleteCatId').value = id;
        document.getElementById('deleteCatForm').submit();
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
