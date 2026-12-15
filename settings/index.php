<?php
/**
 * Pengaturan Profil Toko & Sistem
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
check_role(['admin']);

$settings_keys = [
    'store_name'       => 'BENGKEL IVAN JAYA MOTOR',
    'store_address'    => 'Jl. R Soepeno, Dusun 1, Karang Nangka, Kedungbanteng, Banyumas',
    'store_phone'      => '0813-278-4112',
    'store_email'      => 'bengkel.ivanjaya@gmail.com',
    'receipt_footer'   => "Terima kasih telah servis di Bengkel Ivan Jaya Motor!\nPeriksa kembali kendaraan Anda sebelum meninggalkan bengkel.",
    'min_stock_alert'  => '5',
    'currency_symbol'  => 'Rp '
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt_up = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) 
                                 VALUES (?, ?) 
                                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");

        foreach ($settings_keys as $k => $default) {
            $val = trim($_POST[$k] ?? $default);
            $stmt_up->execute([$k, $val]);
        }

        flash_set('success', 'Pengaturan toko dan sistem berhasil disimpan.');
        header('Location: ' . BASE_URL . 'settings/index.php');
        exit;
    } catch (Exception $e) {
        flash_set('danger', 'Gagal menyimpan pengaturan: ' . $e->getMessage());
    }
}

// Fetch current values
$current_settings = [];
foreach ($settings_keys as $k => $default) {
    $current_settings[$k] = get_setting($pdo, $k, $default);
}

$page_title = 'Pengaturan Toko & Sistem';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-1">Pengaturan Profil Toko & Sistem</h4>
                <p class="text-secondary small mb-0">Sesuaikan identitas bisnis, informasi kontak, dan format nota struk thermal kasir.</p>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-transparent py-3">
                <div class="fw-bold text-dark"><i class="bi bi-shop text-primary me-2"></i>Informasi Identitas Toko</div>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Toko / Usaha <span class="text-danger">*</span></label>
                        <input type="text" name="store_name" class="form-control" value="<?= htmlspecialchars($current_settings['store_name']); ?>" required>
                        <div class="form-text">Nama ini akan tercantum pada judul sistem dan header struk kasir.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alamat Lengkap Toko</label>
                        <textarea name="store_address" class="form-control" rows="2"><?= htmlspecialchars($current_settings['store_address']); ?></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nomor Telepon / WhatsApp</label>
                            <input type="text" name="store_phone" class="form-control" value="<?= htmlspecialchars($current_settings['store_phone']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email Usaha</label>
                            <input type="email" name="store_email" class="form-control" value="<?= htmlspecialchars($current_settings['store_email']); ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Pesan / Catatan Kaki Struk (Receipt Footer)</label>
                        <textarea name="receipt_footer" class="form-control font-monospace" rows="3"><?= htmlspecialchars($current_settings['receipt_footer']); ?></textarea>
                        <div class="form-text">Pesan ucapan atau ketentuan retur barang yang dicetak di bagian paling bawah struk kasir.</div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <button type="submit" class="btn btn-primary fw-semibold px-4">
                            <i class="bi bi-save me-1"></i> Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
