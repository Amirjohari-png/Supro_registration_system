<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Aktifkan blok ini jika mahu menyekat akses terus ke admin_announcement.php tanpa login admin:
// if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
//     header('Location: auth.php');
//     exit;
// }

require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/announcement.php';