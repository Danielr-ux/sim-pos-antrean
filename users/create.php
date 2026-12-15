<?php
/**
 * Tambah Pengguna Baru
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = strtolower(trim($_POST['username'] ?? ''));
    $password  = trim($_POST['password'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $role      = trim($_POST['role'] ?? 'kasir');
    $status    = trim($_POST['status'] ?? 'aktif');

    // Validation
    if (empty($username)) $errors[] = 'Username wajib diisi.';
    if (empty($password)) $errors[] = 'Password wajib diisi.';
    if (strlen($password) < 5) $errors[] = 'Password minimal terdiri dari 5 karakter.';
    if (empty($full_name)) $errors[] = 'Nama lengkap wajib diisi.';
    if (!in_array($role, ['admin', 'kasir'])) $errors[] = 'Role pengguna tidak valid.';

    // Check duplicate username
    if (empty($errors)) {
        $stmt_c = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $stmt_c->execute([$username]);
        if ($stmt_c->fetch()) {
            $errors[] = "Username '{$username}' sudah digunakan. Silakan pilih username lain.";
        }
    }

    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role, status, created_at) 
                                   VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$username, $hashed_password, $full_name, $role, $status]);

            flash_set('success', "Pengguna '{$full_name}' ({$username}) berhasil didaftarkan.");
            header('Location: ' . BASE_URL . 'users/index.php');
            exit;
        } catch (Exception $e) {
            $errors[] = 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
}

$page_title = 'Tambah Pengguna Baru';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-1">Tambah Pengguna Baru</h4>
                <p class="text-secondary small mb-0">Daftarkan akun administrator atau kasir baru ke dalam sistem.</p>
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
                        <label class="form-label small fw-semibold">Nama Lengkap Petugas <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" placeholder="Contoh: Siti Rahmawati" value="<?= htmlspecialchars($_POST['full_name'] ?? ''); ?>" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Username Login <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control font-monospace" placeholder="Contoh: sitir" value="<?= htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                        <div class="form-text">Gunakan huruf kecil tanpa spasi.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 5 karakter" required>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Hak Akses (Role) <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" required>
                                <option value="kasir" <?= (($_POST['role'] ?? '') === 'kasir') ? 'selected' : ''; ?>>Kasir (POS &amp; Transaksi)</option>
                                <option value="admin" <?= (($_POST['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>Administrator (Akses Penuh)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Status Akun</label>
                            <select name="status" class="form-select" required>
                                <option value="aktif" <?= (($_POST['status'] ?? '') === 'aktif') ? 'selected' : ''; ?>>Aktif (Dapat Login)</option>
                                <option value="nonaktif" <?= (($_POST['status'] ?? '') === 'nonaktif') ? 'selected' : ''; ?>>Nonaktif (Diblokir)</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="<?= BASE_URL; ?>users/index.php" class="btn btn-light border">Batal</a>
                        <button type="submit" class="btn btn-primary fw-semibold px-4">
                            <i class="bi bi-check-lg me-1"></i> Simpan Pengguna
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
