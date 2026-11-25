<?php
/**
 * Authentication & Authorization Middleware
 * Sistem Informasi Terpadu Pengelolaan Food Court UTM
 */

require_once __DIR__ . '/../config/app.php';

function isLoggedIn() {
    return isset($_SESSION['user']) && !empty($_SESSION['user']['id_user']);
}

function getCurrentUser() {
    return $_SESSION['user'] ?? null;
}

function getCurrentTenant() {
    return $_SESSION['tenant'] ?? null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: " . getBaseUrl() . "/login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['user']['role'] !== 'admin') {
        header("Location: " . getBaseUrl() . "/tenant/index.php");
        exit;
    }
}

function requireTenant() {
    requireLogin();
    if ($_SESSION['user']['role'] !== 'tenant') {
        header("Location: " . getBaseUrl() . "/admin/index.php");
        exit;
    }

    // Sinkronkan status tenant terbaru dari database (agar aktivasi oleh admin langsung terasa)
    refreshUserData();
    $tenant = getCurrentTenant();
    $tenantStatus = $tenant['status'] ?? 'Menunggu';

    if ($tenantStatus === 'Nonaktif') {
        setFlash('danger', 'Akun stand Anda sedang dinonaktifkan oleh Admin Pusat.');
        header("Location: " . getBaseUrl() . "/logout.php");
        exit;
    }

    // Jika status masih Menunggu (belum bayar & divalidasi sewa pertama),
    // hanya izinkan akses ke halaman sewa.php, riwayat_sewa.php, dan profil.php
    if ($tenantStatus === 'Menunggu') {
        $currentPage = basename($_SERVER['PHP_SELF'] ?? '');
        $allowedPages = ['sewa.php', 'riwayat_sewa.php', 'profil.php'];
        if (!in_array($currentPage, $allowedPages)) {
            setFlash('warning', 'Akun stand Anda belum aktif. Silakan bayar tagihan sewa pertama dan tunggu validasi Admin untuk mengaktifkan stand.');
            header("Location: " . getBaseUrl() . "/tenant/sewa.php");
            exit;
        }
    }
}

function refreshUserData() {
    if (!isLoggedIn()) return;
    $pdo = getDBConnection();
    $userId = $_SESSION['user']['id_user'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if ($user) {
        unset($user['password']);
        $_SESSION['user'] = $user;
    }

    if ($user && $user['role'] === 'tenant') {
        $stmtT = $pdo->prepare("SELECT * FROM tenant WHERE id_user = ?");
        $stmtT->execute([$userId]);
        $tenant = $stmtT->fetch();
        if ($tenant) {
            // Sinkronisasi otomatis: jika sudah ada tagihan Lunas tetapi status tenant masih Menunggu, aktifkan otomatis
            if (strtolower($tenant['status']) === 'menunggu') {
                $stmtCekLunas = $pdo->prepare("SELECT 1 FROM tagihan_sewa WHERE id_tenant = ? AND status = 'Lunas' LIMIT 1");
                $stmtCekLunas->execute([$tenant['id_tenant']]);
                if ($stmtCekLunas->fetch()) {
                    $pdo->prepare("UPDATE tenant SET status = 'Aktif' WHERE id_tenant = ?")->execute([$tenant['id_tenant']]);
                    $pdo->prepare("UPDATE users SET status = 'aktif' WHERE id_user = ?")->execute([$userId]);
                    $tenant['status'] = 'Aktif';
                }
            }
            $_SESSION['tenant'] = $tenant;
        }
    }
}
