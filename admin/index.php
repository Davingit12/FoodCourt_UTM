<?php
/**
 * Dashboard Admin Food Court UTM
 * Sesuai Desain Mockup Bab 3.5.2
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Dashboard';
$pdo = getDBConnection();

// 1. Total Tenant
$stmtTotalTenant = $pdo->query("SELECT COUNT(*) as total FROM tenant");
$totalTenant = $stmtTotalTenant->fetch()['total'] ?? 0;

// 2. Tenant Aktif
$stmtTenantAktif = $pdo->query("SELECT COUNT(*) as total FROM tenant WHERE status = 'Aktif'");
$tenantAktif = $stmtTenantAktif->fetch()['total'] ?? 0;

// 3. Penjualan Hari Ini (semua tenant)
$today = date('Y-m-d');
$stmtSalesToday = $pdo->prepare("SELECT SUM(total_bayar) as total FROM transaksi WHERE DATE(tanggal) = ? AND status_bayar = 'Selesai'");
$stmtSalesToday->execute([$today]);
$salesToday = $stmtSalesToday->fetch()['total'] ?? 0;

// 4. Tagihan Belum Lunas (yang sudah masuk waktu bayar <= 30 hari atau menunggu verifikasi)
$limitShowDate = date('Y-m-d', strtotime('+30 days'));
$stmtTagihanBelum = $pdo->prepare("SELECT COUNT(*) as total FROM tagihan_sewa WHERE status != 'Lunas' AND (status = 'Menunggu Verifikasi' OR jatuh_tempo <= ?)");
$stmtTagihanBelum->execute([$limitShowDate]);
$tagihanBelumLunas = $stmtTagihanBelum->fetch()['total'] ?? 0;

// Data Penjualan 7 Hari Terakhir untuk Grafik
$days = [];
$salesData = [];
$dayNamesIndo = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dayIndex = (int)date('w', strtotime($date));
    $days[] = $dayNamesIndo[$dayIndex];
    
    $stmtDay = $pdo->prepare("SELECT SUM(total_bayar) as total FROM transaksi WHERE DATE(tanggal) = ? AND status_bayar = 'Selesai'");
    $stmtDay->execute([$date]);
    $dayTotal = (float)($stmtDay->fetch()['total'] ?? 0);
    $salesData[] = $dayTotal;
}

// 5. Peringkat Tenant Paling Ramai (berdasarkan jumlah transaksi & omset)
$stmtBusiest = $pdo->query("
    SELECT t.id_tenant, t.nama_tenant, t.lokasi_stand, t.nama_pemilik,
           COUNT(tr.id_transaksi) as total_transaksi,
           COALESCE(SUM(tr.total_bayar), 0) as total_omset
    FROM tenant t
    LEFT JOIN transaksi tr ON t.id_tenant = tr.id_tenant AND tr.status_bayar = 'Selesai'
    GROUP BY t.id_tenant, t.nama_tenant, t.lokasi_stand, t.nama_pemilik
    ORDER BY total_transaksi DESC, total_omset DESC
    LIMIT 5
");
$busiestTenants = $stmtBusiest->fetchAll();
$topBusiest = (!empty($busiestTenants) && (int)$busiestTenants[0]['total_transaksi'] > 0) ? $busiestTenants[0] : null;
$maxTrxBusiest = !empty($busiestTenants) ? max(1, (int)$busiestTenants[0]['total_transaksi']) : 1;

include __DIR__ . '/../includes/header.php';
?>

<!-- Banner Selamat Datang (persis Bab 3.5.2) -->
<div class="bg-[#13325b] text-white p-5 sm:p-7 rounded-2xl mb-6 sm:mb-8 shadow-sm relative overflow-hidden">
    <div class="max-w-xl relative z-10">
        <h2 class="text-xl sm:text-2xl font-bold tracking-tight mb-1">Selamat Datang, <span class="highlight-motion">Admin Food Court UTM</span></h2>
        <p class="text-slate-300 text-xs sm:text-sm">Pantau aktivitas dan performa Food Court hari ini.</p>
    </div>
</div>

<!-- 4 Kotak Metrik -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <!-- Total Tenant -->
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Total Tenant</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= $totalTenant ?></h3>
        <p class="text-xs text-slate-400 mt-2">Ringkasan data food court</p>
    </div>

    <!-- Tenant Aktif -->
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Tenant Aktif</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= $tenantAktif ?></h3>
        <p class="text-xs text-slate-400 mt-2">Stand siap beroperasi</p>
    </div>

    <!-- Penjualan Hari Ini -->
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Penjualan Hari Ini</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= formatRupiah($salesToday) ?></h3>
        <p class="text-xs text-slate-400 mt-2">Total transaksi seluruh tenant</p>
    </div>

    <!-- Tagihan Belum Lunas -->
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Tagihan Belum Lunas</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= $tagihanBelumLunas ?></h3>
        <p class="text-xs text-slate-400 mt-2">Tagihan sewa tertunggak</p>
    </div>
</div>

<!-- Grid Grafik & Akses Cepat (persis Bab 3.5.2) -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Kolom Grafik 7 Hari -->
    <div class="lg:col-span-2 custom-card p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-bold text-slate-900 text-lg">Grafik Penjualan 7 Hari</h3>
                <p class="text-xs text-slate-400">Visualisasi tren penjualan seluruh tenant Food Court UTM</p>
            </div>
            <span class="text-xs font-medium text-slate-500 px-2.5 py-1 bg-slate-100 rounded-lg">7 Hari Terakhir</span>
        </div>
        <div class="h-64">
            <canvas id="salesChart"></canvas>
        </div>
    </div>

    <!-- Kolom Akses Cepat -->
    <div class="custom-card p-6 flex flex-col justify-between">
        <div>
            <h3 class="font-bold text-slate-900 text-lg mb-1">Akses Cepat</h3>
            <p class="text-xs text-slate-400 mb-6">Kelola operasional Food Court dengan cepat</p>

            <div class="space-y-3">
                <a href="<?= $baseUrl ?>/admin/tenant.php" class="w-full py-3 px-4 bg-[#13325b] hover:bg-[#0d2342] text-white rounded-xl font-semibold text-sm transition flex items-center justify-center gap-2 shadow-sm">
                    <i class="fa-solid fa-users-line"></i>
                    <span>Data Tenant</span>
                </a>

                <a href="<?= $baseUrl ?>/admin/tagihan.php" class="w-full py-3 px-4 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl font-semibold text-sm transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-file-invoice-dollar text-slate-600"></i>
                    <span>Tagihan &amp; Verifikasi Sewa</span>
                </a>

                <a href="<?= $baseUrl ?>/admin/rekap.php" class="w-full py-3 px-4 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl font-semibold text-sm transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-chart-column text-slate-600"></i>
                    <span>Lihat Rekap Penjualan</span>
                </a>
            </div>
        </div>

        <div class="pt-6 border-t border-slate-100 mt-6 text-xs text-slate-400 flex items-center gap-2">
            <i class="fa-solid fa-circle-info text-amber-500"></i>
            <span>Sistem terhubung aktif ke basis data Food Court UTM</span>
        </div>
    </div>
</div>

<!-- Kartu Tenant Paling Ramai -->
<div class="custom-card overflow-hidden mt-6">
    <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="font-bold text-slate-900 text-lg flex items-center gap-2">
                <i class="fa-solid fa-fire text-amber-500"></i>
                <span>Tenant Paling Ramai</span>
            </h3>
            <p class="text-xs text-slate-400 mt-0.5">Peringkat tenant berdasarkan jumlah transaksi pembelian terbanyak.</p>
        </div>

        <?php if ($topBusiest): ?>
            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-bold">
                <i class="fa-solid fa-trophy text-amber-500"></i>
                <span>Teramai #1: <?= htmlspecialchars($topBusiest['nama_tenant']) ?> (<?= number_format($topBusiest['total_transaksi']) ?> Transaksi)</span>
            </div>
        <?php endif; ?>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-700">
            <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 font-bold border-b border-slate-200">
                <tr>
                    <th class="py-3.5 px-6 w-16 text-center">Peringkat</th>
                    <th class="py-3.5 px-6">Tenant &amp; Stand</th>
                    <th class="py-3.5 px-6">Penanggung Jawab</th>
                    <th class="py-3.5 px-6">Tingkat Keramaian</th>
                    <th class="py-3.5 px-6 text-center">Total Transaksi</th>
                    <th class="py-3.5 px-6 text-right">Total Omset</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($busiestTenants)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-8 text-slate-400 text-sm">
                            Belum ada tenant terdaftar.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($busiestTenants as $idx => $bt):
                        $rank = $idx + 1;
                        $trxCount = (int)$bt['total_transaksi'];
                        $barPct = $trxCount > 0 ? round(($trxCount / $maxTrxBusiest) * 100) : 0;
                    ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6 text-center">
                                <?php if ($rank === 1 && $trxCount > 0): ?>
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-100 text-amber-700 font-extrabold text-xs border border-amber-300">#1</span>
                                <?php else: ?>
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-slate-100 text-slate-600 font-bold text-xs">#<?= $rank ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-6">
                                <span class="font-bold text-slate-900 block"><?= htmlspecialchars($bt['nama_tenant']) ?></span>
                                <span class="text-xs text-slate-400"><?= htmlspecialchars($bt['lokasi_stand']) ?></span>
                            </td>
                            <td class="py-4 px-6 text-slate-600 text-xs"><?= htmlspecialchars($bt['nama_pemilik']) ?></td>
                            <td class="py-4 px-6 w-48">
                                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                    <div class="<?= ($rank === 1 && $trxCount > 0) ? 'bg-amber-500' : 'bg-[#13325b]' ?> h-2 rounded-full" style="width: <?= $barPct ?>%"></div>
                                </div>
                            </td>
                            <td class="py-4 px-6 text-center font-bold text-slate-900">
                                <?= number_format($trxCount) ?> <span class="text-xs font-normal text-slate-400">trx</span>
                            </td>
                            <td class="py-4 px-6 text-right font-bold font-mono text-[#13325b]"><?= formatRupiah($bt['total_omset']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('salesChart').getContext('2d');
    const labels = <?= json_encode($days) ?>;
    const data = <?= json_encode($salesData) ?>;

    // Temukan index dengan penjualan tertinggi untuk warna kuning emas UTM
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
                            if (value >= 1000) {
                                return 'Rp ' + (value / 1000) + 'k';
                            }
                            return 'Rp ' + value;
                        },
                        font: { size: 11 }
                    },
                    grid: { color: '#f1f5f9' }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { weight: '600', size: 12 } }
                }
            }
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
