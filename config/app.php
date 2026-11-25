<?php
/**
 * Application Settings & Helper Functions
 * Sistem Informasi Terpadu Pengelolaan Food Court UTM
 */

require_once __DIR__ . '/database.php';

define('APP_NAME', 'Food Court UTM');
define('APP_TITLE', 'Sistem Informasi Terpadu Pengelolaan Food Court UTM');
define('APP_SUBTITLE', 'Universitas Trunodjoyo Madura');
define('APP_YEAR', '2026');

// Base URL helper
function getBaseUrl() {
    if (php_sapi_name() === 'cli') {
        return 'http://localhost:8000';
    }

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $script = str_replace('\\', '/', $script);
    $dir = dirname($script);
    
    // Normalize subfolder
    $subfolders = ['/admin', '/tenant', '/api', '/database'];
    foreach ($subfolders as $sub) {
        if (substr($dir, -strlen($sub)) === $sub) {
            $dir = substr($dir, 0, -strlen($sub));
            break;
        }
    }
    
    $dir = rtrim($dir, '/\\');
    return $protocol . $host . $dir;
}

// Format Rupiah
function formatRupiah($nominal) {
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

// Format Tanggal Indonesia
function formatTanggalIndo($datetime) {
    if (!$datetime) return '-';
    $timestamp = strtotime($datetime);
    $bulanIndo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $d = date('d', $timestamp);
    $m = (int)date('m', $timestamp);
    $y = date('Y', $timestamp);
    $time = date('H:i', $timestamp);
    return "$d {$bulanIndo[$m]} $y ($time)";
}

function formatTanggalSingkat($date) {
    if (!$date) return '-';
    $timestamp = strtotime($date);
    $bulanIndo = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    $d = date('d', $timestamp);
    $m = (int)date('m', $timestamp);
    $y = date('Y', $timestamp);
    return "$d {$bulanIndo[$m]} $y";
}

// Flash Message Helpers
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
