<?php
/**
 * Logout Handler
 */
require_once __DIR__ . '/config/app.php';

// Unset all session values
$_SESSION = [];

// Destroy session cookie if present
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Restart session just to set flash message
session_start();
flash_set('info', 'Anda telah berhasil keluar dari sistem.');

header('Location: ' . BASE_URL . 'login.php');
exit;
