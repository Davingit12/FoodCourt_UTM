<?php
/**
 * Root Index Router
 * Sistem Informasi Terpadu Pengelolaan Food Court UTM
 */

require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    $user = getCurrentUser();
    if ($user['role'] === 'admin') {
        header("Location: " . getBaseUrl() . "/admin/index.php");
        exit;
    } else {
        header("Location: " . getBaseUrl() . "/tenant/index.php");
        exit;
    }
} else {
    header("Location: " . getBaseUrl() . "/login.php");
    exit;
}
