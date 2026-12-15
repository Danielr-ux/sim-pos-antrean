<?php
/**
 * Application Settings and Core Helpers
 */

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Dynamic Base URL detection
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

// Detect known submodules so base path is always accurate regardless of folder name
$subdirs = ['pos', 'products', 'reports', 'settings', 'stock', 'users', 'config', 'includes', 'database', 'assets'];
$base_path = $script_dir;
foreach ($subdirs as $sub) {
    if (preg_match('#/' . preg_quote($sub, '#') . '(/.*)?$#i', $base_path)) {
        $base_path = preg_replace('#/' . preg_quote($sub, '#') . '(/.*)?$#i', '', $base_path);
        break;
    }
}
$base_path = rtrim($base_path, '/');

define('BASE_URL', rtrim($protocol . $host . $base_path, '/') . '/');
define('APP_NAME', 'SIMPOS BENGKEL');
define('APP_VERSION', '1.1.0');

/**
 * Format currency to Indonesian Rupiah
 */
function rupiah($nominal) {
    return 'Rp ' . number_format((float)$nominal, 0, ',', '.');
}

/**
 * Format Indonesian Date
 */
function tanggal_indo($datetime, $with_time = false) {
    if (!$datetime || $datetime === '0000-00-00 00:00:00') return '-';
    
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $time_obj = strtotime($datetime);
    $hari = date('d', $time_obj);
    $bln = (int)date('m', $time_obj);
    $thn = date('Y', $time_obj);
    
    $result = $hari . ' ' . $bulan[$bln] . ' ' . $thn;
    
    if ($with_time) {
        $result .= ' ' . date('H:i', $time_obj);
    }
    
    return $result;
}

/**
 * Flash message helpers
 */
function flash_set($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

function flash_get() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Sanitize string input
 */
function sanitize($data) {
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Get setting value from database
 */
function get_setting($pdo, $key, $default = '') {
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $default;
    } catch (Exception $e) {
        return $default;
    }
}
