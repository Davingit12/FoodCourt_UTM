<?php
/**
 * Laporan Penjualan Keseluruhan (Admin)
 * Sesuai Desain Mockup Bab 3.5.7
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Laporan';
$pdo = getDBConnection();

// Rentang tanggal filter (default 30 hari terakhir atau sesuai GET)
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// 1. Total Penjualan, Cash, QRIS & Total Transaksi
$stmtSummary = $pdo->prepare("
    SELECT COUNT(*) as total_trx,
           COALESCE(SUM(total_bayar), 0) as total_omset,
           COALESCE(SUM(CASE WHEN metode_bayar = 'Cash' THEN total_bayar ELSE 0 END), 0) as omset_cash,
           COALESCE(SUM(CASE WHEN metode_bayar = 'QRIS' THEN total_bayar ELSE 0 END), 0) as omset_qris
    FROM transaksi 
    WHERE DATE(tanggal) BETWEEN ? AND ? AND status_bayar = 'Selesai'
");
$stmtSummary->execute([$startDate, $endDate]);
$summary = $stmtSummary->fetch();

$totalTrx = (int)($summary['total_trx'] ?? 0);
$totalOmset = (float)($summary['total_omset'] ?? 0);
$totalCash = (float)($summary['omset_cash'] ?? 0);
$totalQris = (float)($summary['omset_qris'] ?? 0);
$rataRata = $totalTrx > 0 ? ($totalOmset / $totalTrx) : 0;

// 2. Tenant Terlaris
$stmtTop = $pdo->prepare("
    SELECT t.nama_tenant, SUM(tr.total_bayar) as omset
    FROM transaksi tr
    JOIN tenant t ON tr.id_tenant = t.id_tenant
    WHERE DATE(tr.tanggal) BETWEEN ? AND ? AND tr.status_bayar = 'Selesai'
    GROUP BY t.id_tenant, t.nama_tenant
    ORDER BY omset DESC
    LIMIT 1
");
$stmtTop->execute([$startDate, $endDate]);
$topTenant = $stmtTop->fetch();
$namaTenantTerlaris = $topTenant['nama_tenant'] ?? '-';

// 3. Ringkasan Seluruh Tenant pada Periode Ini
$stmtPerTenant = $pdo->prepare("
    SELECT t.id_tenant, t.nama_tenant, t.lokasi_stand,
           COUNT(tr.id_transaksi) as count_trx,
           COALESCE(SUM(CASE WHEN tr.metode_bayar = 'Cash' THEN tr.total_bayar ELSE 0 END), 0) as sales_cash,
           COALESCE(SUM(CASE WHEN tr.metode_bayar = 'QRIS' THEN tr.total_bayar ELSE 0 END), 0) as sales_qris,
           COALESCE(SUM(tr.total_bayar), 0) as total_sales
    FROM tenant t
    LEFT JOIN transaksi tr ON t.id_tenant = tr.id_tenant AND DATE(tr.tanggal) BETWEEN ? AND ? AND tr.status_bayar = 'Selesai'
    GROUP BY t.id_tenant, t.nama_tenant, t.lokasi_stand
    ORDER BY total_sales DESC
");
$stmtPerTenant->execute([$startDate, $endDate]);
$tenantBreakdown = $stmtPerTenant->fetchAll();

// 4. Data Tren 7 Hari Terakhir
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

include __DIR__ . '/../includes/header.php';
?>

<!-- Filter Rentang Tanggal & Tombol Cetak (persis Bab 3.5.7) -->
<div class="no-print flex flex-col sm:flex-row items-center justify-between gap-4 mb-8">
    <form method="GET" class="flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-2">
            <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" class="px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#13325b] shadow-sm">
            <span class="text-xs text-slate-400 font-bold">s/d</span>
            <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" class="px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#13325b] shadow-sm">
        </div>
        <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl shadow-sm transition">
            Filter Periode
        </button>
    </form>

    <button type="button" onclick="printSection('printReportArea')" class="btn-primary-custom text-xs">
        <i class="fa-solid fa-file-export"></i>
        <span>Cetak / Ekspor</span>
    </button>
</div>

<!-- 4 Kotak Metrik Laporan (persis Bab 3.5.7) -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <!-- Total Penjualan -->
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Total Penjualan</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= formatRupiah($totalOmset) ?></h3>
        <p class="text-xs text-slate-400 mt-2">Ringkasan penjualan food court</p>
    </div>

    <!-- Total Transaksi -->
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Total Transaksi</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= $totalTrx ?></h3>
        <p class="text-xs text-slate-400 mt-2">Transaksi berhasil diproses</p>
    </div>

    <!-- Tenant Terlaris -->
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Tenant Terlaris</p>
        <h3 class="text-2xl font-extrabold text-slate-900 truncate" title="<?= htmlspecialchars($namaTenantTerlaris) ?>">
            <?= htmlspecialchars($namaTenantTerlaris) ?>
        </h3>
        <p class="text-xs text-slate-400 mt-2">Kontributor penjualan tertinggi</p>
    </div>

    <!-- Rata-rata Transaksi -->
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Rata-rata Transaksi</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= formatRupiah($rataRata) ?></h3>
        <p class="text-xs text-slate-400 mt-2">Nilai belanja per transaksi</p>
    </div>
</div>

<!-- Grid Grafik & Ringkasan Tenant (persis Bab 3.5.7) -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Kolom Grafik 7 Hari -->
    <div class="lg:col-span-2 custom-card p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-bold text-slate-900 text-lg">Grafik Penjualan 7 Hari</h3>
                <p class="text-xs text-slate-400">Visualisasi penjualan harian</p>
            </div>
            <span class="text-xs font-medium text-slate-500 px-2.5 py-1 bg-slate-100 rounded-lg">7 Hari Terakhir</span>
        </div>
        <div class="h-64">
            <canvas id="laporanChart"></canvas>
        </div>
    </div>

    <!-- Kolom Ringkasan Tenant -->
    <div class="custom-card p-6 flex flex-col justify-between">
        <div>
            <h3 class="font-bold text-slate-900 text-lg mb-1">Ringkasan Tenant</h3>
            <p class="text-xs text-slate-400 mb-6">Penjualan per tenant pada periode ini</p>

            <div class="divide-y divide-slate-100">
                <?php foreach ($tenantBreakdown as $tb): ?>
                    <div class="py-3 flex items-center justify-between">
                        <div>
                            <span class="font-semibold text-sm text-slate-800 block"><?= htmlspecialchars($tb['nama_tenant']) ?></span>
                            <span class="text-xs text-slate-400"><?= htmlspecialchars($tb['lokasi_stand']) ?> • <?= $tb['count_trx'] ?> trx</span>
                        </div>
                        <span class="font-bold text-sm text-slate-900"><?= formatRupiah($tb['total_sales']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="pt-6 border-t border-slate-100 mt-6 text-xs text-slate-400 flex items-center gap-2">
            <i class="fa-solid fa-file-lines text-amber-500"></i>
            <span>Dihasilkan resmi untuk evaluasi operasional UTM</span>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('laporanChart').getContext('2d');
    const labels = <?= json_encode($days) ?>;
    const data = <?= json_encode($salesData) ?>;

    const maxVal = Math.max(...data);
    const backgroundColors = data.map(v => (v === maxVal && v > 0) ? '#f59e0b' : '#2563eb');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Penjualan',
                data: data,
                backgroundColor: backgroundColors,
                borderRadius: 8,
                barThickness: 28,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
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
                    grid: { display: false }
                }
            }
        }
    });
});
</script>

<!-- Berkas Arsip Laporan Resmi (Hanya untuk Cetak) -->
<div id="printReportArea" class="hidden">
    <div class="text-black font-sans">
        <!-- Kop Surat Resmi -->
        <div class="flex items-center gap-4 border-b-4 border-double border-black pb-3 mb-5">
            <img src="<?= $baseUrl ?>/assets/img/logo.png?v=<?= filemtime(__DIR__ . '/../assets/img/logo.png') ?>" alt="Logo Food Court UTM" class="w-20 h-20 object-contain shrink-0">
            <div class="flex-1 text-center">
                <p class="text-xs font-semibold uppercase tracking-wider">Universitas Trunodjoyo Madura</p>
                <h1 class="text-lg font-extrabold uppercase tracking-wide">Pengelola Pusat Food Court UTM</h1>
                <p class="text-[11px]">Jl. Raya Telang, PO. Box 2 Kamal, Bangkalan - Madura 69162</p>
                <p class="text-[10px]">Sistem Informasi Terpadu Pengelolaan Food Court Universitas Trunodjoyo Madura</p>
            </div>
            <div class="w-16 shrink-0"></div>
        </div>

        <!-- Judul Dokumen -->
        <div class="text-center mb-5">
            <h2 class="text-sm font-bold uppercase underline">Laporan Penjualan Food Court UTM</h2>
            <p class="text-xs mt-1">Periode: <strong><?= formatTanggalSingkat($startDate) ?></strong> s/d <strong><?= formatTanggalSingkat($endDate) ?></strong></p>
        </div>

        <!-- Tabel Ringkasan -->
        <table class="w-full text-xs border-collapse border border-black mb-5">
            <tbody>
                <tr>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100 w-1/4">Total Penjualan</td>
                    <td class="border border-black px-3 py-1.5 font-bold font-mono"><?= formatRupiah($totalOmset) ?></td>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100 w-1/4">Total Transaksi</td>
                    <td class="border border-black px-3 py-1.5 font-bold"><?= number_format($totalTrx) ?> Transaksi</td>
                </tr>
                <tr>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100">Omset Tunai (Cash)</td>
                    <td class="border border-black px-3 py-1.5 font-mono"><?= formatRupiah($totalCash) ?></td>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100">Omset Non-Tunai (QRIS)</td>
                    <td class="border border-black px-3 py-1.5 font-mono"><?= formatRupiah($totalQris) ?></td>
                </tr>
                <tr>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100">Tenant Terlaris</td>
                    <td class="border border-black px-3 py-1.5 font-semibold"><?= htmlspecialchars($namaTenantTerlaris) ?></td>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100">Rata-rata Transaksi</td>
                    <td class="border border-black px-3 py-1.5 font-mono"><?= formatRupiah($rataRata) ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Tabel Rincian Per Tenant -->
        <table class="w-full text-xs border-collapse border border-black mb-6">
            <thead>
                <tr class="bg-gray-200">
                    <th class="border border-black px-2 py-2 text-center w-10">No</th>
                    <th class="border border-black px-3 py-2 text-left">Nama Tenant</th>
                    <th class="border border-black px-3 py-2 text-center">Lokasi Stand</th>
                    <th class="border border-black px-3 py-2 text-center">Jml Transaksi</th>
                    <th class="border border-black px-3 py-2 text-right">Tunai (Cash)</th>
                    <th class="border border-black px-3 py-2 text-right">QRIS</th>
                    <th class="border border-black px-3 py-2 text-right">Total Penjualan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tenantBreakdown)): ?>
                    <tr>
                        <td colspan="7" class="border border-black px-3 py-4 text-center">Belum ada data tenant terdaftar (0 data).</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($tenantBreakdown as $tb): ?>
                        <tr>
                            <td class="border border-black px-2 py-1.5 text-center"><?= $no++ ?></td>
                            <td class="border border-black px-3 py-1.5 font-semibold"><?= htmlspecialchars($tb['nama_tenant']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-center"><?= htmlspecialchars($tb['lokasi_stand']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-center"><?= number_format($tb['count_trx']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-right font-mono"><?= formatRupiah($tb['sales_cash']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-right font-mono"><?= formatRupiah($tb['sales_qris']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-right font-mono font-semibold"><?= formatRupiah($tb['total_sales']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="bg-gray-100 font-bold">
                    <td colspan="3" class="border border-black px-3 py-2 text-right">TOTAL KESELURUHAN</td>
                    <td class="border border-black px-3 py-2 text-center"><?= number_format($totalTrx) ?></td>
                    <td class="border border-black px-3 py-2 text-right font-mono"><?= formatRupiah($totalCash) ?></td>
                    <td class="border border-black px-3 py-2 text-right font-mono"><?= formatRupiah($totalQris) ?></td>
                    <td class="border border-black px-3 py-2 text-right font-mono"><?= formatRupiah($totalOmset) ?></td>
                </tr>
            </tfoot>
        </table>

        <!-- Tanda Tangan Pengesahan -->
        <div class="flex justify-between items-end text-xs mt-8">
            <div class="text-[11px] text-gray-600">
                <p>Dicetak pada: <?= formatTanggalIndo(date('Y-m-d H:i:s')) ?></p>
                <p>Dokumen arsip resmi sistem Food Court UTM.</p>
            </div>
            <div class="text-center w-56">
                <p>Bangkalan, <?= formatTanggalSingkat(date('Y-m-d')) ?></p>
                <p class="font-semibold mt-0.5">Mengetahui,<br>Admin Pengelola Food Court UTM</p>
                <div class="h-16"></div>
                <p class="font-bold border-t border-black pt-1"><?= htmlspecialchars($currentUser['nama'] ?? 'Admin Food Court UTM') ?></p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
