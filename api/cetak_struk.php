<?php
/**
 * API Detail Transaksi & Struk
 * Sistem Informasi Terpadu Pengelolaan Food Court UTM
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

// 1. Pemeriksaan sesi login (Autentikasi)
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu untuk mengakses data struk.']);
    exit;
}

$currentUser = getCurrentUser();
$currentTenant = getCurrentTenant();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID Transaksi tidak valid']);
    exit;
}

$pdo = getDBConnection();

// 2. Pembatasan Hak Akses (Otorisasi):
// Admin berhak melihat semua struk, Tenant hanya berhak melihat struk miliknya sendiri
if ($currentUser['role'] === 'admin') {
    $stmt = $pdo->prepare("
        SELECT tr.*, t.nama_tenant, t.lokasi_stand, k.nama as nama_konsumen, s.no_struk
        FROM transaksi tr
        JOIN tenant t ON tr.id_tenant = t.id_tenant
        LEFT JOIN konsumen k ON tr.id_konsumen = k.id_konsumen
        LEFT JOIN struk s ON tr.id_transaksi = s.id_transaksi
        WHERE tr.id_transaksi = ?
    ");
    $stmt->execute([$id]);
} else {
    $tenantId = (int)($currentTenant['id_tenant'] ?? 0);
    $stmt = $pdo->prepare("
        SELECT tr.*, t.nama_tenant, t.lokasi_stand, k.nama as nama_konsumen, s.no_struk
        FROM transaksi tr
        JOIN tenant t ON tr.id_tenant = t.id_tenant
        LEFT JOIN konsumen k ON tr.id_konsumen = k.id_konsumen
        LEFT JOIN struk s ON tr.id_transaksi = s.id_transaksi
        WHERE tr.id_transaksi = ? AND tr.id_tenant = ?
    ");
    $stmt->execute([$id, $tenantId]);
}

$trx = $stmt->fetch();

if (!$trx) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Transaksi tidak ditemukan atau Anda tidak memiliki hak akses untuk melihat struk ini.']);
    exit;
}

// Ambil item produk dalam transaksi
$stmtItems = $pdo->prepare("
    SELECT dt.*, p.nama_produk 
    FROM detail_transaksi dt
    JOIN produk p ON dt.id_produk = p.id_produk
    WHERE dt.id_transaksi = ?
");
$stmtItems->execute([$id]);
$items = $stmtItems->fetchAll();

$stmtQueue = $pdo->prepare("
    SELECT COUNT(*) as cnt 
    FROM transaksi 
    WHERE id_tenant = ? AND DATE(tanggal) = DATE(?) AND id_transaksi <= ?
");
$stmtQueue->execute([$trx['id_tenant'], $trx['tanggal'], $trx['id_transaksi']]);
$queueNum = (int)($stmtQueue->fetch()['cnt'] ?? 1);
$trx['no_antrian'] = str_pad((string)$queueNum, 3, '0', STR_PAD_LEFT);

$trx['items'] = $items;
$trx['tanggal'] = date('d M Y H:i', strtotime($trx['tanggal']));

echo json_encode(['success' => true, 'data' => $trx]);
