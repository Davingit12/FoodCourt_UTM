<?php
/**
 * API Endpoint: Simpan Transaksi Kasir
 * Sistem Informasi Terpadu Pengelolaan Food Court UTM
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

// Pastikan login dan memiliki sesi tenant yang valid
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Sesi login telah berakhir. Silakan login kembali.']);
    exit;
}

$currentUser = getCurrentUser();
$currentTenant = getCurrentTenant();

if ($currentUser['role'] !== 'tenant' || !$currentTenant || empty($currentTenant['id_tenant'])) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak: Hanya akun tenant yang dapat memproses transaksi kasir.']);
    exit;
}

refreshUserData();
$currentTenant = getCurrentTenant();
if (($currentTenant['status'] ?? '') !== 'Aktif') {
    echo json_encode(['success' => false, 'message' => 'Akun stand Anda belum aktif. Selesaikan pembayaran sewa pertama dan tunggu validasi Admin.']);
    exit;
}

// Gunakan identitas tenant resmi dari sesi login (bukan dari input browser)
$tenantId = (int)$currentTenant['id_tenant'];

// Mendukung multipart/form-data (upload foto bukti QRIS) maupun JSON
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'multipart/form-data') !== false) {
    $input = $_POST;
    if (isset($input['items']) && is_string($input['items'])) {
        $input['items'] = json_decode($input['items'], true);
    }
} else {
    $input = json_decode(file_get_contents('php://input'), true);
}

if (!$input || empty($input['items']) || !is_array($input['items'])) {
    echo json_encode(['success' => false, 'message' => 'Data pesanan kosong atau tidak valid']);
    exit;
}

$pdo = getDBConnection();

$namaKonsumen = trim($input['nama_konsumen'] ?? 'Umum');
if (empty($namaKonsumen)) {
    $namaKonsumen = 'Umum';
}

$metodeBayar = ($input['metode_bayar'] ?? '') === 'QRIS' ? 'QRIS' : 'Cash';
$rawNominalTunai = (float)($input['nominal_tunai'] ?? 0);
$refQris = trim($input['ref_qris'] ?? '');
$items = $input['items'];

try {
    $pdo->beginTransaction();

    // 1. Validasi dan hitung ulang seluruh item langsung dari database
    $calculatedTotal = 0.0;
    $receiptItems = [];
    $stockUpdates = [];

    $stmtCheckProd = $pdo->prepare("
        SELECT id_produk, nama_produk, harga, stok, status_menu 
        FROM produk 
        WHERE id_produk = ? AND id_tenant = ?
        LIMIT 1
    ");

    foreach ($items as $it) {
        $pId = (int)($it['id'] ?? 0);
        $qty = (int)($it['qty'] ?? 0);

        if ($pId <= 0 || $qty <= 0) {
            throw new Exception("Item pesanan tidak valid (kuantitas minimal 1).");
        }

        $stmtCheckProd->execute([$pId, $tenantId]);
        $prod = $stmtCheckProd->fetch();

        if (!$prod) {
            throw new Exception("Produk dengan ID {$pId} tidak ditemukan atau bukan milik tenant Anda.");
        }

        if ($prod['status_menu'] !== 'Tersedia') {
            throw new Exception("Produk \"{$prod['nama_produk']}\" saat ini berstatus habis/tidak tersedia.");
        }

        $realPrice = (float)$prod['harga'];
        $subtotal = $qty * $realPrice;
        $calculatedTotal += $subtotal;

        $receiptItems[] = [
            'id_produk' => $pId,
            'name' => $prod['nama_produk'],
            'qty' => $qty,
            'price' => $realPrice,
            'subtotal' => $subtotal
        ];

        $stockUpdates[] = [
            'id_produk' => $pId,
            'qty' => $qty
        ];
    }

    if ($calculatedTotal <= 0) {
        throw new Exception("Total pesanan tidak valid.");
    }

    // 2. Validasi Pembayaran
    if ($metodeBayar === 'Cash') {
        if ($rawNominalTunai < $calculatedTotal) {
            throw new Exception("Nominal uang tunai (Rp " . number_format($rawNominalTunai, 0, ',', '.') . ") kurang dari total belanja (Rp " . number_format($calculatedTotal, 0, ',', '.') . ").");
        }
        $nominalTunai = $rawNominalTunai;
        $kembalian = $nominalTunai - $calculatedTotal;
        $finalRefQris = null;
    } else {
        // QRIS: Uang pas sesuai total, wajib unggah/foto bukti pembayaran QRIS
        $nominalTunai = $calculatedTotal;
        $kembalian = 0.0;
        $finalRefQris = $refQris ?: null;

        if (isset($_FILES['bukti_qris']) && $_FILES['bukti_qris']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['bukti_qris'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("Terjadi kesalahan saat mengunggah foto bukti QRIS (Kode: {$file['error']}).");
            }

            if ($file['size'] > 5 * 1024 * 1024) {
                throw new Exception("Ukuran foto bukti QRIS terlalu besar (Maksimal 5 MB).");
            }

            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowedExts)) {
                throw new Exception("Format foto bukti QRIS tidak valid. Gunakan JPG, PNG, atau WEBP.");
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!in_array($mimeType, $allowedMimes)) {
                throw new Exception("File bukti pembayaran QRIS harus berupa gambar yang sah.");
            }

            $uploadDir = __DIR__ . '/../assets/img/uploads/qris/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $qrisFilename = 'qris_' . $tenantId . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $uploadDir . $qrisFilename)) {
                throw new Exception("Gagal menyimpan foto bukti QRIS ke server.");
            }
            $finalRefQris = $qrisFilename;
        } elseif (empty($finalRefQris)) {
            throw new Exception("Harap foto atau unggah bukti pembayaran QRIS dari pembeli.");
        }
    }

    // 3. Simpan Konsumen
    $stmtK = $pdo->prepare("INSERT INTO konsumen (nama) VALUES (?)");
    $stmtK->execute([$namaKonsumen]);
    $konsumenId = $pdo->lastInsertId();

    // 4. Generate No Order Unik & No Antrian Harian (reset ke 0/001 setiap ganti hari)
    $stmtCount = $pdo->query("SELECT COUNT(*) as cnt FROM transaksi");
    $cnt = ((int)$stmtCount->fetch()['cnt']) + 1001;
    $noOrder = "TRX-{$cnt}";

    $now = date('Y-m-d H:i:s');
    $todayDate = date('Y-m-d');
    $stmtQueue = $pdo->prepare("SELECT COUNT(*) as cnt FROM transaksi WHERE id_tenant = ? AND DATE(tanggal) = ?");
    $stmtQueue->execute([$tenantId, $todayDate]);
    $queueNum = ((int)$stmtQueue->fetch()['cnt']) + 1;
    $noAntrian = str_pad((string)$queueNum, 3, '0', STR_PAD_LEFT);

    // 5. Simpan Transaksi Utama dengan total yang dihitung server
    $stmtTrx = $pdo->prepare("
        INSERT INTO transaksi (id_tenant, id_konsumen, no_order, tanggal, total_bayar, metode_bayar, status_bayar, nominal_tunai, kembalian, ref_qris) 
        VALUES (?, ?, ?, ?, ?, ?, 'Selesai', ?, ?, ?)
    ");
    $stmtTrx->execute([$tenantId, $konsumenId, $noOrder, $now, $calculatedTotal, $metodeBayar, $nominalTunai, $kembalian, $finalRefQris]);
    $trxId = $pdo->lastInsertId();

    // 6. Simpan Detail Transaksi
    $stmtDetail = $pdo->prepare("
        INSERT INTO detail_transaksi (id_transaksi, id_produk, jumlah, harga_satuan, subtotal) 
        VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($receiptItems as $it) {
        $stmtDetail->execute([$trxId, $it['id_produk'], $it['qty'], $it['price'], $it['subtotal']]);
    }

    // 7. Simpan Data Struk
    $noStruk = "STRUK-" . $noOrder;
    $stmtStruk = $pdo->prepare("INSERT INTO struk (id_transaksi, no_struk, tgl_cetak) VALUES (?, ?, ?)");
    $stmtStruk->execute([$trxId, $noStruk, $now]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Transaksi berhasil diproses',
        'data' => [
            'id_transaksi' => $trxId,
            'no_order' => $noOrder,
            'no_struk' => $noStruk,
            'no_antrian' => $noAntrian,
            'tanggal' => date('d M Y H:i', strtotime($now)),
            'konsumen' => $namaKonsumen,
            'metode' => $metodeBayar,
            'total' => $calculatedTotal,
            'nominal_tunai' => $nominalTunai,
            'kembalian' => $kembalian,
            'ref_qris' => $finalRefQris,
            'items' => $receiptItems
        ]
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
