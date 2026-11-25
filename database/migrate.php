<?php
/**
 * Database Migration & Reset CLI / Web Runner
 * Sistem Informasi Terpadu Pengelolaan Food Court UTM
 */

require_once __DIR__ . '/../config/app.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><title>Migrasi Database - Food Court UTM</title>";
echo "<link rel='icon' type='image/png' href='" . getBaseUrl() . "/assets/img/logo.png'>";
echo "<script src='https://cdn.tailwindcss.com'></script></head><body class='bg-slate-100 p-8 font-sans'>";
echo "<div class='max-w-xl mx-auto bg-white p-6 rounded-2xl shadow'>";
echo "<div class='flex items-center gap-3 mb-4 pb-3 border-b border-slate-100'>";
echo "<img src='" . getBaseUrl() . "/assets/img/logo.png' class='w-12 h-12 object-contain'>";
echo "<div><h2 class='text-lg font-bold text-slate-800 leading-tight'>Food Court UTM</h2><p class='text-xs text-slate-400'>Inisialisasi & Migrasi Database</p></div></div>";

try {
    $pdo = getDBConnection();
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    echo "<p class='text-sm text-emerald-600 mb-2 font-semibold'>&check; Driver Aktif: " . strtoupper($driver) . "</p>";

    // Reset data jika tombol ditekan
    if (isset($_GET['reset']) && $_GET['reset'] == '1') {
        if ($driver === 'sqlite') {
            unlink(SQLITE_FILE);
            echo "<p class='text-xs text-amber-600 mb-2'>File database SQLite berhasil di-reset.</p>";
            $pdo = getDBConnection();
        } else {
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
            $tables = ['laporan', 'pembayaran_sewa', 'tagihan_sewa', 'struk', 'detail_transaksi', 'transaksi', 'konsumen', 'produk', 'kategori', 'tenant', 'users'];
            foreach ($tables as $t) {
                $pdo->exec("DROP TABLE IF EXISTS `{$t}`;");
            }
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
            initDatabaseSchema($pdo);
            echo "<p class='text-xs text-amber-600 mb-2'>Database MySQL berhasil di-reset dan diisi ulang.</p>";
        }
    }

    $cntUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $cntTenants = $pdo->query("SELECT COUNT(*) FROM tenant")->fetchColumn();
    $cntProduk = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
    $cntTrx = $pdo->query("SELECT COUNT(*) FROM transaksi")->fetchColumn();

    echo "<div class='bg-slate-50 p-4 rounded-xl space-y-1 text-xs text-slate-700 mb-4'>";
    echo "<p>&bull; Total Pengguna: <strong>{$cntUsers}</strong></p>";
    echo "<p>&bull; Total Tenant: <strong>{$cntTenants}</strong></p>";
    echo "<p>&bull; Total Produk Menu: <strong>{$cntProduk}</strong></p>";
    echo "<p>&bull; Total Transaksi Demo: <strong>{$cntTrx}</strong></p>";
    echo "</div>";

    echo "<p class='text-sm text-slate-600 mb-4'>Database sudah siap digunakan! Silakan masuk ke aplikasi menggunakan akun Admin:</p>";
    echo "<div class='text-xs bg-blue-50 p-3 rounded-lg border border-blue-200 mb-4 text-blue-900'>";
    echo "<p><strong>Admin:</strong> admin / admin123</p>";
    echo "</div>";

    echo "<div class='flex flex-wrap gap-2'>";
    echo "<a href='" . getBaseUrl() . "/login.php' class='px-4 py-2 bg-blue-900 text-white rounded-lg text-xs font-bold'>Buka Halaman Login</a>";
    echo "<a href='?reset=1' onclick=\"return confirm('Yakin ingin membersihkan seluruh data transaksi, produk, tagihan, dan tenant? (Hanya akun Admin & Kategori yang dipertahankan)')\" class='px-4 py-2 bg-red-100 text-red-700 rounded-lg text-xs font-semibold'>Bersihkan Semua Data (Reset Kosong)</a>";
    echo "</div>";

} catch (Exception $e) {
    echo "<div class='p-3 bg-red-50 text-red-700 rounded-lg text-xs'>Terjadi kesalahan: " . htmlspecialchars($e->getMessage()) . "</div>";
}

echo "</div></body></html>";
