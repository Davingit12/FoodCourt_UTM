<?php
/**
 * Logout Handler
 * Sistem Informasi Terpadu Pengelolaan Food Court UTM
 */

require_once __DIR__ . '/includes/auth.php';

session_unset();
session_destroy();

session_start();
setFlash('success', 'Anda telah berhasil keluar dari sistem.');
header("Location: " . getBaseUrl() . "/login.php");
exit;
