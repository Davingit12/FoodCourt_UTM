<?php
/**
 * Laporan Penjualan Tenant
 * Sesuai Desain Mockup Bab 3.5.13
 */

require_once __DIR__ . '/../includes/auth.php';
requireTenant();

$pageTitle = 'Laporan Penjualan';
$pdo = getDBConnection();
$currentTenant = getCurrentTenant();
$tenantId = $currentTenant['id_tenant'] ?? 0;

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// 1. Total Penjualan, Cash, QRIS & Total Transaksi Tenant
$stmtSummary = $pdo->prepare("
    SELECT COUNT(*) as total_trx,
           COALESCE(SUM(total_bayar), 0) as total_omset,
           COALESCE(SUM(CASE WHEN metode_bayar = 'Cash' THEN total_bayar ELSE 0 END), 0) as omset_cash,
           COALESCE(SUM(CASE WHEN metode_bayar = 'QRIS' THEN total_bayar ELSE 0 END), 0) as omset_qris
    FROM transaksi 
    WHERE id_tenant = ? AND DATE(tanggal) BETWEEN ? AND ? AND status_bayar = 'Selesai'
");
$stmtSummary->execute([$tenantId, $startDate, $endDate]);
$summary = $stmtSummary->fetch();

$totalTrx = (int)($summary['total_trx'] ?? 0);
$totalOmset = (float)($summary['total_omset'] ?? 0);
$omsetCash = (float)($summary['omset_cash'] ?? 0);
$omsetQris = (float)($summary['omset_qris'] ?? 0);
$rataRata = $totalTrx > 0 ? ($totalOmset / $totalTrx) : 0;

// Rincian Transaksi Tenant pada Periode Ini (untuk transparansi rekapan cetak)
$stmtTrxList = $pdo->prepare("
    SELECT tr.no_order, tr.tanggal, tr.metode_bayar, tr.total_bayar, k.nama as nama_konsumen,
           (SELECT GROUP_CONCAT(CONCAT(p.nama_produk, ' x', dt.jumlah) SEPARATOR ', ')
            FROM detail_transaksi dt
            JOIN produk p ON dt.id_produk = p.id_produk
            WHERE dt.id_transaksi = tr.id_transaksi) as items_summary
    FROM transaksi tr
    LEFT JOIN konsumen k ON tr.id_konsumen = k.id_konsumen
    WHERE tr.id_tenant = ? AND DATE(tr.tanggal) BETWEEN ? AND ? AND tr.status_bayar = 'Selesai'
    ORDER BY tr.tanggal DESC, tr.id_transaksi DESC
");
$stmtTrxList->execute([$tenantId, $startDate, $endDate]);
$trxListPeriod = $stmtTrxList->fetchAll();

// 2. Menu Terlaris Tenant
$stmtTopMenu = $pdo->prepare("
    SELECT p.nama_produk, SUM(dt.jumlah) as total_qty, SUM(dt.subtotal) as total_sales
    FROM detail_transaksi dt
    JOIN transaksi tr ON dt.id_transaksi = tr.id_transaksi
    JOIN produk p ON dt.id_produk = p.id_produk
    WHERE tr.id_tenant = ? AND DATE(tr.tanggal) BETWEEN ? AND ? AND tr.status_bayar = 'Selesai'
    GROUP BY p.id_produk, p.nama_produk
    ORDER BY total_qty DESC
    LIMIT 1
");
$stmtTopMenu->execute([$tenantId, $startDate, $endDate]);
$topMenu = $stmtTopMenu->fetch();
$namaMenuTerlaris = $topMenu['nama_produk'] ?? '-';

// 3. Breakdown Penjualan Seluruh Menu Tenant
$stmtBreakdown = $pdo->prepare("
    SELECT p.nama_produk, k.nama_kategori,
           COALESCE(SUM(dt.jumlah), 0) as total_qty,
           COALESCE(SUM(dt.subtotal), 0) as total_sales
    FROM produk p
    JOIN kategori k ON p.id_kategori = k.id_kategori
    LEFT JOIN (
        SELECT dt.* 
        FROM detail_transaksi dt
        JOIN transaksi tr ON dt.id_transaksi = tr.id_transaksi
        WHERE tr.id_tenant = ? AND DATE(tr.tanggal) BETWEEN ? AND ? AND tr.status_bayar = 'Selesai'
    ) dt ON p.id_produk = dt.id_produk
    WHERE p.id_tenant = ?
    GROUP BY p.id_produk, p.nama_produk, k.nama_kategori
    ORDER BY total_sales DESC
");
$stmtBreakdown->execute([$tenantId, $startDate, $endDate, $tenantId]);
$menuBreakdown = $stmtBreakdown->fetchAll();

// 4. Data Tren 7 Hari Terakhir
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

<!-- Filter Rentang Tanggal & Tombol Cetak (persis Bab 3.5.13) -->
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

<!-- 4 Kotak Metrik Laporan Tenant (persis Bab 3.5.13) -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Total Penjualan</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= formatRupiah($totalOmset) ?></h3>
        <p class="text-xs text-slate-400 mt-2">Ringkasan data stand</p>
    </div>

    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Total Transaksi</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= $totalTrx ?></h3>
        <p class="text-xs text-slate-400 mt-2">Pesanan berhasil diproses</p>
    </div>

    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Menu Terlaris</p>
        <h3 class="text-2xl font-extrabold text-slate-900 truncate" title="<?= htmlspecialchars($namaMenuTerlaris) ?>">
            <?= htmlspecialchars($namaMenuTerlaris) ?>
        </h3>
        <p class="text-xs text-slate-400 mt-2">Paling banyak dipesan</p>
    </div>

    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Rata-rata Transaksi</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= formatRupiah($rataRata) ?></h3>
        <p class="text-xs text-slate-400 mt-2">Rata-rata belanja per struk</p>
    </div>
</div>

<!-- Grid Grafik 7 Hari & Ringkasan Menu -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 custom-card p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-bold text-slate-900 text-lg">Grafik Penjualan 7 Hari</h3>
                <p class="text-xs text-slate-400">Visualisasi tren omset toko</p>
            </div>
            <span class="text-xs font-medium text-slate-500 px-2.5 py-1 bg-slate-100 rounded-lg">7 Hari Terakhir</span>
        </div>
        <div class="h-64">
            <canvas id="tenantLaporanChart"></canvas>
        </div>
    </div>

    <div class="custom-card p-6 flex flex-col justify-between">
        <div>
            <h3 class="font-bold text-slate-900 text-lg mb-1">Performa Menu</h3>
            <p class="text-xs text-slate-400 mb-6">Penjualan per item pada periode ini</p>

            <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto pr-1">
                <?php foreach ($menuBreakdown as $mb): ?>
                    <div class="py-2.5 flex items-center justify-between">
                        <div class="min-w-0 flex-1 pr-2">
                            <span class="font-semibold text-xs text-slate-800 block truncate"><?= htmlspecialchars($mb['nama_produk']) ?></span>
                            <span class="text-[11px] text-slate-400"><?= $mb['total_qty'] ?> porsi terjual</span>
                        </div>
                        <span class="font-bold text-xs text-slate-900 shrink-0"><?= formatRupiah($mb['total_sales']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 mt-4 text-xs text-slate-400 flex items-center gap-2">
            <i class="fa-solid fa-utensils text-amber-500"></i>
            <span>Stand: <?= htmlspecialchars($currentTenant['nama_tenant'] ?? '') ?></span>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('tenantLaporanChart').getContext('2d');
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

<!-- Berkas Arsip Laporan Resmi Tenant (Hanya untuk Cetak) -->
<div id="printReportArea" class="hidden">
    <div class="text-black font-sans">
        <!-- Kop Surat Resmi -->
        <div class="flex items-center gap-4 border-b-4 border-double border-black pb-3 mb-5">
            <img src="<?= $baseUrl ?>/assets/img/logo.png?v=<?= filemtime(__DIR__ . '/../assets/img/logo.png') ?>" alt="Logo Food Court UTM" class="w-20 h-20 object-contain shrink-0">
            <div class="flex-1 text-center">
                <p class="text-xs font-semibold uppercase tracking-wider">Food Court Universitas Trunodjoyo Madura</p>
                <h1 class="text-lg font-extrabold uppercase tracking-wide"><?= htmlspecialchars($currentTenant['nama_tenant'] ?? 'Tenant Food Court UTM') ?></h1>
                <p class="text-[11px]">Stand: <?= htmlspecialchars($currentTenant['lokasi_stand'] ?? '-') ?> • Pemilik: <?= htmlspecialchars($currentTenant['nama_pemilik'] ?? '-') ?></p>
                <p class="text-[10px]">Jl. Raya Telang, PO. Box 2 Kamal, Bangkalan - Madura 69162</p>
            </div>
            <div class="w-16 shrink-0"></div>
        </div>

        <!-- Judul Dokumen -->
        <div class="text-center mb-5">
            <h2 class="text-sm font-bold uppercase underline">Laporan Penjualan Tenant</h2>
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
                    <td class="border border-black px-3 py-1.5 font-mono"><?= formatRupiah($omsetCash) ?></td>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100">Omset Non-Tunai (QRIS)</td>
                    <td class="border border-black px-3 py-1.5 font-mono"><?= formatRupiah($omsetQris) ?></td>
                </tr>
                <tr>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100">Menu Terlaris</td>
                    <td class="border border-black px-3 py-1.5 font-semibold"><?= htmlspecialchars($namaMenuTerlaris) ?></td>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100">Rata-rata Transaksi</td>
                    <td class="border border-black px-3 py-1.5 font-mono"><?= formatRupiah($rataRata) ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Tabel Performa Menu -->
        <?php
        $totalPorsiAll = 0;
        foreach ($menuBreakdown as $mbItem) {
            $totalPorsiAll += (int)$mbItem['total_qty'];
        }
        ?>
        <h3 class="text-xs font-bold uppercase mb-2">A. Rekapitulasi Penjualan Per Menu</h3>
        <table class="w-full text-xs border-collapse border border-black mb-5">
            <thead>
                <tr class="bg-gray-200">
                    <th class="border border-black px-2 py-2 text-center w-10">No</th>
                    <th class="border border-black px-3 py-2 text-left">Nama Menu / Produk</th>
                    <th class="border border-black px-3 py-2 text-left">Kategori</th>
                    <th class="border border-black px-3 py-2 text-center">Terjual (Porsi)</th>
                    <th class="border border-black px-3 py-2 text-right">Total Penjualan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($menuBreakdown)): ?>
                    <tr>
                        <td colspan="5" class="border border-black px-3 py-4 text-center">Belum ada produk menu terdaftar (0 data).</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($menuBreakdown as $mb): ?>
                        <tr>
                            <td class="border border-black px-2 py-1.5 text-center"><?= $no++ ?></td>
                            <td class="border border-black px-3 py-1.5 font-semibold"><?= htmlspecialchars($mb['nama_produk']) ?></td>
                            <td class="border border-black px-3 py-1.5"><?= htmlspecialchars($mb['nama_kategori']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-center"><?= number_format($mb['total_qty']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-right font-mono font-semibold"><?= formatRupiah($mb['total_sales']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="bg-gray-100 font-bold">
                    <td colspan="3" class="border border-black px-3 py-2 text-right">TOTAL PENJUALAN MENU</td>
                    <td class="border border-black px-3 py-2 text-center"><?= number_format($totalPorsiAll) ?></td>
                    <td class="border border-black px-3 py-2 text-right font-mono"><?= formatRupiah($totalOmset) ?></td>
                </tr>
            </tfoot>
        </table>

        <!-- Tabel Rincian Rekapan Transaksi -->
        <h3 class="text-xs font-bold uppercase mb-2">B. Rincian Transaksi Penjualan (Transparansi Rekapan)</h3>
        <table class="w-full text-xs border-collapse border border-black mb-6">
            <thead>
                <tr class="bg-gray-200">
                    <th class="border border-black px-2 py-2 text-center w-8">No</th>
                    <th class="border border-black px-2 py-2 text-left">No. Order</th>
                    <th class="border border-black px-2 py-2 text-center">Waktu</th>
                    <th class="border border-black px-2 py-2 text-left">Konsumen</th>
                    <th class="border border-black px-3 py-2 text-left">Item Pesanan</th>
                    <th class="border border-black px-2 py-2 text-center">Metode</th>
                    <th class="border border-black px-3 py-2 text-right">Total Bayar</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($trxListPeriod)): ?>
                    <tr>
                        <td colspan="7" class="border border-black px-3 py-4 text-center">Tidak ada transaksi pada periode ini (0 transaksi).</td>
                    </tr>
                <?php else: ?>
                    <?php $noTrx = 1; foreach ($trxListPeriod as $tr): ?>
                        <tr>
                            <td class="border border-black px-2 py-1.5 text-center"><?= $noTrx++ ?></td>
                            <td class="border border-black px-2 py-1.5 font-mono font-semibold"><?= htmlspecialchars($tr['no_order']) ?></td>
                            <td class="border border-black px-2 py-1.5 text-center"><?= date('d/m/Y H:i', strtotime($tr['tanggal'])) ?></td>
                            <td class="border border-black px-2 py-1.5"><?= htmlspecialchars($tr['nama_konsumen'] ?? 'Umum') ?></td>
                            <td class="border border-black px-3 py-1.5"><?= htmlspecialchars($tr['items_summary'] ?? '-') ?></td>
                            <td class="border border-black px-2 py-1.5 text-center"><?= htmlspecialchars($tr['metode_bayar']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-right font-mono font-semibold"><?= formatRupiah($tr['total_bayar']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="bg-gray-100 font-bold">
                    <td colspan="6" class="border border-black px-3 py-2 text-right">TOTAL KESELURUHAN (<?= number_format($totalTrx) ?> TRANSAKSI)</td>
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
                <p class="font-semibold mt-0.5">Penanggung Jawab Tenant,<br><?= htmlspecialchars($currentTenant['nama_tenant'] ?? 'Tenant') ?></p>
                <div class="h-16"></div>
                <p class="font-bold border-t border-black pt-1"><?= htmlspecialchars($currentTenant['nama_pemilik'] ?? ($currentUser['nama'] ?? 'Pemilik')) ?></p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
