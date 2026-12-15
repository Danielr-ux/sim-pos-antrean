<?php
/**
 * Edit Pengguna
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);
$current_user = current_user();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    flash_set('danger', 'ID pengguna tidak valid.');
    header('Location: ' . BASE_URL . 'users/index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    flash_set('danger', 'Data pengguna tidak ditemukan.');
    header('Location: ' . BASE_URL . 'users/index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $role      = trim($_POST['role'] ?? 'kasir');
    $status    = trim($_POST['status'] ?? 'aktif');
    $password  = trim($_POST['password'] ?? '');

    if (empty($full_name)) $errors[] = 'Nama lengkap wajib diisi.';
    if (!in_array($role, ['admin', 'kasir'])) $errors[] = 'Role tidak valid.';

    // Safeguard: cannot demote or deactivate self
    if ($id == $current_user['id']) {
        if ($role !== 'admin') $errors[] = 'Anda tidak dapat mengubah role akun Anda sendiri.';
        if ($status !== 'aktif') $errors[] = 'Anda tidak dapat menonaktifkan akun Anda sendiri.';
    }

    if (!empty($password) && strlen($password) < 5) {
        $errors[] = 'Password baru minimal terdiri dari 5 karakter.';
    }

    if (empty($errors)) {
        try {
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt_up = $pdo->prepare("UPDATE users SET full_name = ?, role = ?, status = ?, password = ?, updated_at = NOW() WHERE id = ?");
                $stmt_up->execute([$full_name, $role, $status, $hash, $id]);
            } else {
                $stmt_up = $pdo->prepare("UPDATE users SET full_name = ?, role = ?, status = ?, updated_at = NOW() WHERE id = ?");
                $stmt_up->execute([$full_name, $role, $status, $id]);
            }

            flash_set('success', "Informasi pengguna '{$full_name}' berhasil diperbarui.");
            header('Location: ' . BASE_URL . 'users/index.php');
            exit;
        } catch (Exception $e) {
            $errors[] = 'Gagal menyimpan pembaruan: ' . $e->getMessage();
        }
    }
}

$page_title = 'Edit Pengguna';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-1">Edit Pengguna: <?= htmlspecialchars($user['username']); ?></h4>
                <p class="text-secondary small mb-0">Ubah hak akses atau reset password akun pengguna.</p>
            </div>
            <a href="<?= BASE_URL; ?>users/index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger shadow-sm mb-4">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terjadi kesalahan:</div>
                <ul class="mb-0 small ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Username Login</label>
                        <input type="text" class="form-control font-monospace bg-light" value="<?= htmlspecialchars($user['username']); ?>" disabled>
                        <div class="form-text">Username bersifat unik dan tidak dapat diubah.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap Petugas <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($_POST['full_name'] ?? $user['full_name']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Ganti Password (Opsional)</label>
                        <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah password">
                        <div class="form-text">Isi hanya jika ingin mereset password akun ini.</div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Hak Akses (Role) <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" <?= ($id == $current_user['id']) ? 'disabled' : ''; ?> required>
                                <option value="kasir" <?= (($_POST['role'] ?? $user['role']) === 'kasir') ? 'selected' : ''; ?>>Kasir (POS &amp; Transaksi)</option>
                                <option value="admin" <?= (($_POST['role'] ?? $user['role']) === 'admin') ? 'selected' : ''; ?>>Administrator (Akses Penuh)</option>
                            </select>
                            <?php if ($id == $current_user['id']): ?>
                                <input type="hidden" name="role" value="admin">
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Status Akun</label>
                            <select name="status" class="form-select" <?= ($id == $current_user['id']) ? 'disabled' : ''; ?> required>
                                <option value="aktif" <?= (($_POST['status'] ?? $user['status']) === 'aktif') ? 'selected' : ''; ?>>Aktif (Dapat Login)</option>
                                <option value="nonaktif" <?= (($_POST['status'] ?? $user['status']) === 'nonaktif') ? 'selected' : ''; ?>>Nonaktif (Diblokir)</option>
                            </select>
                            <?php if ($id == $current_user['id']): ?>
                                <input type="hidden" name="status" value="aktif">
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="<?= BASE_URL; ?>users/index.php" class="btn btn-light border">Batal</a>
                        <button type="submit" class="btn btn-primary fw-semibold px-4">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
