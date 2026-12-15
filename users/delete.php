<?php
/**
 * Hapus Pengguna (Admin Only)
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

if ($id == $current_user['id']) {
    flash_set('danger', 'Anda tidak dapat menghapus akun Anda sendiri.');
    header('Location: ' . BASE_URL . 'users/index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT username, full_name FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if (!$user) {
        flash_set('danger', 'Pengguna tidak ditemukan.');
        header('Location: ' . BASE_URL . 'users/index.php');
        exit;
    }

    $stmt_del = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt_del->execute([$id]);

    flash_set('success', "Akun pengguna '{$user['full_name']}' ({$user['username']}) berhasil dihapus.");
} catch (Exception $e) {
    flash_set('danger', 'Gagal menghapus pengguna: ' . $e->getMessage());
}

header('Location: ' . BASE_URL . 'users/index.php');
exit;
