<?php
/**
 * Manajemen Pengguna (Admin Only)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);

$page_title = 'Manajemen Pengguna';
require_once __DIR__ . '/../includes/header.php';

// Fetch users
$stmt = $pdo->query("SELECT * FROM users ORDER BY role ASC, full_name ASC");
$users = $stmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Akun Pengguna</h4>
        <p class="text-secondary small mb-0">Kelola akun administrator dan kasir beserta hak akses penggunaan sistem.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL; ?>users/create.php" class="btn btn-primary fw-semibold shadow-sm">
            <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna Baru
        </a>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-transparent py-3">
        <div class="fw-bold text-dark"><i class="bi bi-people text-primary me-2"></i>Daftar Pengguna Terdaftar (<?= count($users); ?>)</div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Pengguna</th>
                        <th>Username</th>
                        <th>Hak Akses (Role)</th>
                        <th>Status</th>
                        <th>Terdaftar Sejak</th>
                        <th class="text-center" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($users as $u): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary fw-bold d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                        <?= strtoupper(substr($u['username'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <strong class="text-dark d-block"><?= htmlspecialchars($u['full_name']); ?></strong>
                                        <?php if ($u['id'] == $current_user['id']): ?>
                                            <span class="badge bg-secondary" style="font-size: 0.65rem;">Akun Anda</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><span class="font-monospace text-secondary fw-semibold"><?= htmlspecialchars($u['username']); ?></span></td>
                            <td>
                                <?php if ($u['role'] === 'admin'): ?>
                                    <span class="badge bg-primary px-2 py-1"><i class="bi bi-shield-lock-fill me-1"></i>ADMINISTRATOR</span>
                                <?php else: ?>
                                    <span class="badge bg-success px-2 py-1"><i class="bi bi-calculator-fill me-1"></i>KASIR</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['status'] === 'aktif'): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= date('d/m/Y', strtotime($u['created_at'])); ?></td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL; ?>users/edit.php?id=<?= $u['id']; ?>" class="btn btn-outline-secondary" title="Edit Pengguna">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if ($u['id'] != $current_user['id']): ?>
                                        <button type="button" class="btn btn-outline-danger" title="Hapus Pengguna" onclick="confirmDeleteUser(<?= $u['id']; ?>, '<?= htmlspecialchars(addslashes($u['full_name'])); ?>')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function confirmDeleteUser(id, name) {
    confirmAction(`Apakah Anda yakin ingin menghapus akun pengguna "${name}"?`, () => {
        window.location.href = `<?= BASE_URL; ?>users/delete.php?id=${id}`;
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
