<?php
/**
 * Rekap Penjualan Food Court UTM (Admin)
 * Sesuai Perancangan Bab 3.2.12 & 3.3.12
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Rekap Penjualan';
$pdo = getDBConnection();

$selectedBulan = $_GET['bulan'] ?? date('Y-m');
$startDate = $selectedBulan . '-01';
$endDate = date('Y-m-t', strtotime($startDate));

// Ambil rekap transaksi per tenant pada periode ini
$sql = "
    SELECT 
        t.id_tenant,
        t.nama_tenant,
        t.nama_pemilik,
        t.lokasi_stand,
        COUNT(tr.id_transaksi) as total_transaksi,
        COALESCE(SUM(tr.total_bayar), 0) as total_omset,
        COALESCE(SUM(CASE WHEN tr.metode_bayar = 'Cash' THEN tr.total_bayar ELSE 0 END), 0) as omset_cash,
        COALESCE(SUM(CASE WHEN tr.metode_bayar = 'QRIS' THEN tr.total_bayar ELSE 0 END), 0) as omset_qris
    FROM tenant t
    LEFT JOIN transaksi tr ON t.id_tenant = tr.id_tenant 
         AND DATE(tr.tanggal) BETWEEN :start AND :end 
         AND tr.status_bayar = 'Selesai'
    GROUP BY t.id_tenant, t.nama_tenant, t.nama_pemilik, t.lokasi_stand
    ORDER BY total_omset DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':start' => $startDate, ':end' => $endDate]);
$rekapTenant = $stmt->fetchAll();

// Hitung Grand Total Keseluruhan Food Court
$grandTotalOmset = 0;
$grandTotalTrx = 0;
$grandTotalCash = 0;
$grandTotalQris = 0;

foreach ($rekapTenant as $r) {
    $grandTotalOmset += (float)$r['total_omset'];
    $grandTotalTrx += (int)$r['total_transaksi'];
    $grandTotalCash += (float)$r['omset_cash'];
    $grandTotalQris += (float)$r['omset_qris'];
}

include __DIR__ . '/../includes/header.php';
?>

<!-- Header Toolbar & Periode Picker -->
<div class="no-print flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
    <form method="GET" class="flex items-center gap-3 w-full sm:w-auto">
        <label class="text-xs font-semibold text-slate-600">Pilih Periode Bulan:</label>
        <input type="month" name="bulan" value="<?= htmlspecialchars($selectedBulan) ?>" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#13325b] shadow-sm">
        <button type="submit" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl transition">
            Tampilkan
        </button>
    </form>

    <button type="button" onclick="printSection('printReportArea')" class="btn-primary-custom text-xs">
        <i class="fa-solid fa-print"></i>
        <span>Cetak Rekap Resmi</span>
    </button>
</div>

<!-- 4 Kotak Ringkasan Omset Food Court -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Total Omset Food Court</p>
        <h3 class="text-3xl font-extrabold text-[#13325b]"><?= formatRupiah($grandTotalOmset) ?></h3>
        <p class="text-xs text-slate-400 mt-2">Periode <?= date('F Y', strtotime($startDate)) ?></p>
    </div>

    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Total Transaksi</p>
        <h3 class="text-3xl font-extrabold text-slate-900"><?= number_format($grandTotalTrx) ?></h3>
        <p class="text-xs text-slate-400 mt-2">Dari seluruh pesanan konsumen</p>
    </div>

    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Omset Tunai (Cash)</p>
        <h3 class="text-3xl font-extrabold text-emerald-600"><?= formatRupiah($grandTotalCash) ?></h3>
        <p class="text-xs text-slate-400 mt-2">
            <?= $grandTotalOmset > 0 ? round(($grandTotalCash / $grandTotalOmset) * 100, 1) : 0 ?>% dari total
        </p>
    </div>

    <div class="custom-card p-6">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Omset Non-Tunai (QRIS)</p>
        <h3 class="text-3xl font-extrabold text-blue-600"><?= formatRupiah($grandTotalQris) ?></h3>
        <p class="text-xs text-slate-400 mt-2">
            <?= $grandTotalOmset > 0 ? round(($grandTotalQris / $grandTotalOmset) * 100, 1) : 0 ?>% dari total
        </p>
    </div>
</div>

<!-- Tabel Rekap Per Tenant -->
<div class="custom-card overflow-hidden">
    <div class="p-6 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h3 class="font-bold text-slate-900 text-base">Rekapitulasi Penjualan Per Tenant Food Court UTM</h3>
            <p class="text-xs text-slate-400 mt-0.5">Laporan agregasi omset dan performa bisnis untuk evaluasi pimpinan.</p>
        </div>
        <span class="text-xs px-3 py-1 bg-amber-50 text-amber-800 border border-amber-200 font-semibold rounded-lg">
            Periode: <?= date('F Y', strtotime($startDate)) ?>
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-700">
            <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 font-bold border-b border-slate-200">
                <tr>
                    <th class="py-3.5 px-6">Tenant & Lokasi</th>
                    <th class="py-3.5 px-6">Penanggung Jawab</th>
                    <th class="py-3.5 px-6 text-center">Jumlah Transaksi</th>
                    <th class="py-3.5 px-6 text-right">Penjualan Tunai</th>
                    <th class="py-3.5 px-6 text-right">Penjualan QRIS</th>
                    <th class="py-3.5 px-6 text-right">Total Omset</th>
                    <th class="py-3.5 px-6 text-center">Kontribusi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($rekapTenant)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-8 text-slate-400 text-sm">Belum ada data tenant.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rekapTenant as $r): 
                        $porsi = $grandTotalOmset > 0 ? round(($r['total_omset'] / $grandTotalOmset) * 100, 1) : 0;
                    ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6">
                                <span class="font-bold text-slate-900 block"><?= htmlspecialchars($r['nama_tenant']) ?></span>
                                <span class="text-xs text-slate-400"><?= htmlspecialchars($r['lokasi_stand']) ?></span>
                            </td>
                            <td class="py-4 px-6 text-slate-600"><?= htmlspecialchars($r['nama_pemilik']) ?></td>
                            <td class="py-4 px-6 text-center font-bold text-slate-800"><?= number_format($r['total_transaksi']) ?></td>
                            <td class="py-4 px-6 text-right text-slate-600 font-mono"><?= formatRupiah($r['omset_cash']) ?></td>
                            <td class="py-4 px-6 text-right text-slate-600 font-mono"><?= formatRupiah($r['omset_qris']) ?></td>
                            <td class="py-4 px-6 text-right font-extrabold text-slate-900 font-mono"><?= formatRupiah($r['total_omset']) ?></td>
                            <td class="py-4 px-6 text-center">
                                <span class="inline-block px-2.5 py-1 text-xs font-bold rounded-lg <?= $porsi > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' ?>">
                                    <?= $porsi ?>%
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot class="bg-slate-100/80 font-bold border-t-2 border-slate-300 text-slate-900">
                <tr>
                    <td colspan="2" class="py-4 px-6 text-base">TOTAL KESELURUHAN FOOD COURT</td>
                    <td class="py-4 px-6 text-center text-base"><?= number_format($grandTotalTrx) ?></td>
                    <td class="py-4 px-6 text-right font-mono"><?= formatRupiah($grandTotalCash) ?></td>
                    <td class="py-4 px-6 text-right font-mono"><?= formatRupiah($grandTotalQris) ?></td>
                    <td class="py-4 px-6 text-right font-mono text-base text-[#13325b]"><?= formatRupiah($grandTotalOmset) ?></td>
                    <td class="py-4 px-6 text-center text-xs"><?= $grandTotalOmset > 0 ? '100%' : '0%' ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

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
            <h2 class="text-sm font-bold uppercase underline">Laporan Rekapitulasi Penjualan Food Court UTM</h2>
            <p class="text-xs mt-1">Periode Bulan: <strong><?= date('F Y', strtotime($startDate)) ?></strong></p>
        </div>

        <!-- Tabel Ringkasan Eksekutif -->
        <table class="w-full text-xs border-collapse border border-black mb-5">
            <tbody>
                <tr>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100 w-1/3">Total Omset Food Court</td>
                    <td class="border border-black px-3 py-1.5 font-bold font-mono"><?= formatRupiah($grandTotalOmset) ?></td>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100 w-1/4">Total Transaksi</td>
                    <td class="border border-black px-3 py-1.5 font-bold"><?= number_format($grandTotalTrx) ?> Transaksi</td>
                </tr>
                <tr>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100">Omset Tunai (Cash)</td>
                    <td class="border border-black px-3 py-1.5 font-mono"><?= formatRupiah($grandTotalCash) ?> (<?= $grandTotalOmset > 0 ? round(($grandTotalCash / $grandTotalOmset) * 100, 1) : 0 ?>%)</td>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100">Omset Non-Tunai (QRIS)</td>
                    <td class="border border-black px-3 py-1.5 font-mono"><?= formatRupiah($grandTotalQris) ?> (<?= $grandTotalOmset > 0 ? round(($grandTotalQris / $grandTotalOmset) * 100, 1) : 0 ?>%)</td>
                </tr>
            </tbody>
        </table>

        <!-- Tabel Rincian Per Tenant -->
        <table class="w-full text-xs border-collapse border border-black mb-6">
            <thead>
                <tr class="bg-gray-200">
                    <th class="border border-black px-2 py-2 text-center w-8">No</th>
                    <th class="border border-black px-3 py-2 text-left">Nama Tenant</th>
                    <th class="border border-black px-2 py-2 text-center">Stand</th>
                    <th class="border border-black px-3 py-2 text-left">Penanggung Jawab</th>
                    <th class="border border-black px-2 py-2 text-center">Jml Trx</th>
                    <th class="border border-black px-3 py-2 text-right">Tunai (Cash)</th>
                    <th class="border border-black px-3 py-2 text-right">QRIS</th>
                    <th class="border border-black px-3 py-2 text-right">Total Omset</th>
                    <th class="border border-black px-2 py-2 text-center">Porsi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rekapTenant)): ?>
                    <tr>
                        <td colspan="9" class="border border-black px-3 py-4 text-center">Belum ada data tenant terdaftar.</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($rekapTenant as $r):
                        $porsi = $grandTotalOmset > 0 ? round(($r['total_omset'] / $grandTotalOmset) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td class="border border-black px-2 py-1.5 text-center"><?= $no++ ?></td>
                            <td class="border border-black px-3 py-1.5 font-semibold"><?= htmlspecialchars($r['nama_tenant']) ?></td>
                            <td class="border border-black px-2 py-1.5 text-center"><?= htmlspecialchars($r['lokasi_stand']) ?></td>
                            <td class="border border-black px-3 py-1.5"><?= htmlspecialchars($r['nama_pemilik']) ?></td>
                            <td class="border border-black px-2 py-1.5 text-center"><?= number_format($r['total_transaksi']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-right font-mono"><?= formatRupiah($r['omset_cash']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-right font-mono"><?= formatRupiah($r['omset_qris']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-right font-bold font-mono"><?= formatRupiah($r['total_omset']) ?></td>
                            <td class="border border-black px-2 py-1.5 text-center"><?= $porsi ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="bg-gray-100 font-bold">
                    <td colspan="4" class="border border-black px-3 py-2 text-right">TOTAL KESELURUHAN FOOD COURT</td>
                    <td class="border border-black px-2 py-2 text-center"><?= number_format($grandTotalTrx) ?></td>
                    <td class="border border-black px-3 py-2 text-right font-mono"><?= formatRupiah($grandTotalCash) ?></td>
                    <td class="border border-black px-3 py-2 text-right font-mono"><?= formatRupiah($grandTotalQris) ?></td>
                    <td class="border border-black px-3 py-2 text-right font-mono"><?= formatRupiah($grandTotalOmset) ?></td>
                    <td class="border border-black px-2 py-2 text-center"><?= $grandTotalOmset > 0 ? '100%' : '0%' ?></td>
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
