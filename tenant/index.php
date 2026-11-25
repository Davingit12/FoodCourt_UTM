<?php
/**
 * Dashboard Tenant Portal Food Court UTM
 * Sesuai Desain Mockup Bab 3.5.9
 */

require_once __DIR__ . '/../includes/auth.php';
requireTenant();

$pageTitle = 'Dashboard';
$pdo = getDBConnection();
$currentTenant = getCurrentTenant();
$tenantId = $currentTenant['id_tenant'] ?? 0;

// 1. Penjualan Hari Ini
$today = date('Y-m-d');
$stmtSalesToday = $pdo->prepare("SELECT SUM(total_bayar) as total FROM transaksi WHERE id_tenant = ? AND DATE(tanggal) = ? AND status_bayar = 'Selesai'");
$stmtSalesToday->execute([$tenantId, $today]);
$salesToday = (float)($stmtSalesToday->fetch()['total'] ?? 0);

// 2. Jumlah Transaksi Hari Ini
$stmtTrxToday = $pdo->prepare("SELECT COUNT(*) as total FROM transaksi WHERE id_tenant = ? AND DATE(tanggal) = ? AND status_bayar = 'Selesai'");
$stmtTrxToday->execute([$tenantId, $today]);
$trxToday = (int)($stmtTrxToday->fetch()['total'] ?? 0);

// 3. Menu Aktif
$stmtMenu = $pdo->prepare("SELECT COUNT(*) as total FROM produk WHERE id_tenant = ? AND status_menu = 'Tersedia'");
$stmtMenu->execute([$tenantId]);
$menuAktif = (int)($stmtMenu->fetch()['total'] ?? 0);

// 4. Status Sewa Terkini (abaikan tagihan periode tahun depan yang belum masuk waktu bayar)
$limitShowDate = date('Y-m-d', strtotime('+30 days'));
$stmtSewa = $pdo->prepare("SELECT status, periode FROM tagihan_sewa WHERE id_tenant = ? AND (status IN ('Lunas', 'Menunggu Verifikasi') OR jatuh_tempo <= ?) ORDER BY id_tagihan DESC LIMIT 1");
$stmtSewa->execute([$tenantId, $limitShowDate]);
$sewaInfo = $stmtSewa->fetch();
$statusSewa = $sewaInfo['status'] ?? 'Lunas';

// Data Penjualan 7 Hari Terakhir Milik Tenant
$days = [];
$salesData = [];
$dayNamesIndo = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dayIndex = (int)date('w', strtotime($date));
    $days[] = $dayNamesIndo[$dayIndex];
    
    $stmtDay = $pdo->prepare("SELECT SUM(total_bayar) as total FROM transaksi WHERE id_tenant = ? AND DATE(tanggal) = ? AND status_bayar = 'Selesai'");
    $stmtDay->execute([$tenantId, $date]);
    $dayTotal = (float)($stmtDay->fetch()['total'] ?? 0);
    $salesData[] = $dayTotal;
}

include __DIR__ . '/../includes/header.php';
?>

<!-- Banner Selamat Datang Tenant (persis Bab 3.5.9) -->
<div class="bg-[#13325b] text-white p-5 sm:p-7 rounded-2xl mb-6 sm:mb-8 shadow-sm relative overflow-hidden">
    <div class="max-w-xl relative z-10">
        <h2 class="text-xl sm:text-2xl font-bold tracking-tight mb-1">Selamat Datang, <span class="highlight-motion"><?= htmlspecialchars($currentTenant['nama_tenant'] ?? 'Tenant') ?></span>!</h2>
        <p class="text-slate-300 text-xs sm:text-sm">Kelola menu, catat transaksi kasir, dan pantau penjualan usaha Anda.</p>
    </div>
</div>

<!-- 4 Kotak Metrik Tenant (persis Bab 3.5.9) -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <!-- Penjualan Hari Ini -->
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Penjualan Hari Ini</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= formatRupiah($salesToday) ?></h3>
        <p class="text-xs text-slate-400 mt-2">Ringkasan transaksi stand</p>
    </div>

    <!-- Jumlah Transaksi -->
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Jumlah Transaksi</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= $trxToday ?></h3>
        <p class="text-xs text-slate-400 mt-2">Pesanan hari ini</p>
    </div>

    <!-- Menu Aktif -->
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Menu Aktif</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= $menuAktif ?></h3>
        <p class="text-xs text-slate-400 mt-2">Item siap dipesan</p>
    </div>

    <!-- Status Sewa -->
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Status Sewa</p>
        <h3 class="text-2xl font-extrabold text-slate-900 truncate">
            <?= htmlspecialchars($statusSewa) ?>
        </h3>
        <p class="text-xs text-slate-400 mt-2">
            <?= !empty($sewaInfo['periode']) ? 'Periode ' . htmlspecialchars($sewaInfo['periode']) : 'Stand aktif' ?>
        </p>
    </div>
</div>

<!-- Grid Grafik & Akses Cepat (persis Bab 3.5.9) -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Kolom Grafik 7 Hari -->
    <div class="lg:col-span-2 custom-card p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-bold text-slate-900 text-lg">Grafik Penjualan 7 Hari</h3>
                <p class="text-xs text-slate-400">Visualisasi omset harian toko Anda</p>
            </div>
            <span class="text-xs font-medium text-slate-500 px-2.5 py-1 bg-slate-100 rounded-lg">7 Hari Terakhir</span>
        </div>
        <div class="h-64">
            <canvas id="tenantChart"></canvas>
        </div>
    </div>

    <!-- Kolom Akses Cepat (persis Bab 3.5.9) -->
    <div class="custom-card p-6 flex flex-col justify-between">
        <div>
            <h3 class="font-bold text-slate-900 text-lg mb-1">Akses Cepat</h3>
            <p class="text-xs text-slate-400 mb-6">Kelola operasional tenant</p>

            <div class="space-y-3">
                <a href="<?= $baseUrl ?>/tenant/kasir.php" class="w-full py-3 px-4 bg-[#13325b] hover:bg-[#0d2342] text-white rounded-xl font-semibold text-sm transition flex items-center justify-center gap-2 shadow-sm">
                    <i class="fa-solid fa-cash-register"></i>
                    <span>Buka Kasir</span>
                </a>

                <a href="<?= $baseUrl ?>/tenant/produk.php" class="w-full py-3 px-4 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl font-semibold text-sm transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-burger text-slate-600"></i>
                    <span>Kelola Menu</span>
                </a>

                <a href="<?= $baseUrl ?>/tenant/sewa.php" class="w-full py-3 px-4 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl font-semibold text-sm transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-wallet text-slate-600"></i>
                    <span>Pembayaran Sewa</span>
                </a>
            </div>
        </div>

        <div class="pt-6 border-t border-slate-100 mt-6 text-xs text-slate-400 flex items-center gap-2">
            <i class="fa-solid fa-store text-amber-500"></i>
            <span>Lokasi: <?= htmlspecialchars($currentTenant['lokasi_stand'] ?? '-') ?></span>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('tenantChart').getContext('2d');
    const labels = <?= json_encode($days) ?>;
    const data = <?= json_encode($salesData) ?>;

    const maxVal = Math.max(...data);
    const backgroundColors = data.map(v => (v === maxVal && v > 0) ? '#f59e0b' : '#2563eb');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Penjualan (Rp)',
                data: data,
                backgroundColor: backgroundColors,
                borderRadius: 8,
                barThickness: 28,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Total: Rp ' + context.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + (value >= 1000 ? (value / 1000) + 'k' : value);
                        }
                    },
                    grid: { color: '#f1f5f9' }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { weight: '600' } }
                }
            }
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
