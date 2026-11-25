<?php
/**
 * Riwayat Transaksi Penjualan Tenant
 * Sesuai Desain Mockup Bab 3.5.12
 */

require_once __DIR__ . '/../includes/auth.php';
requireTenant();

$pageTitle = 'Riwayat Transaksi';
$pdo = getDBConnection();
$currentTenant = getCurrentTenant();
$tenantId = $currentTenant['id_tenant'] ?? 0;

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT tr.*, k.nama as nama_konsumen,
           (SELECT GROUP_CONCAT(CONCAT(p.nama_produk, ' × ', dt.jumlah) SEPARATOR ', ')
            FROM detail_transaksi dt 
            JOIN produk p ON dt.id_produk = p.id_produk 
            WHERE dt.id_transaksi = tr.id_transaksi) as items_summary
    FROM transaksi tr
    LEFT JOIN konsumen k ON tr.id_konsumen = k.id_konsumen
    WHERE tr.id_tenant = :t
";

if (!empty($search)) {
    $sql .= " AND (tr.no_order LIKE :q OR tr.metode_bayar LIKE :q) ";
}

$sql .= " ORDER BY tr.id_transaksi DESC";

$stmt = $pdo->prepare($sql);
if (!empty($search)) {
    $stmt->execute([':t' => $tenantId, ':q' => "%{$search}%"]);
} else {
    $stmt->execute([':t' => $tenantId]);
}
$transaksis = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Search Bar & Transaksi Baru Button (persis Bab 3.5.12) -->
<div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
    <form method="GET" class="w-full sm:w-80">
        <div class="relative">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari ID transaksi atau produk..." class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b] shadow-sm">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3.5 text-slate-400 text-xs"></i>
            <?php if (!empty($search)): ?>
                <a href="<?= $baseUrl ?>/tenant/riwayat.php" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs font-bold">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="flex items-center gap-2 w-full sm:w-auto">
        <button type="button" onclick="printSection('printReportArea')" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition">
            <i class="fa-solid fa-print"></i>
            <span>Cetak Rekap</span>
        </button>
        <a href="<?= $baseUrl ?>/tenant/kasir.php" class="flex-1 sm:flex-none btn-primary-custom justify-center">
            <i class="fa-solid fa-plus"></i>
            <span>Transaksi Baru</span>
        </a>
    </div>
</div>

<!-- Tabel Riwayat Transaksi (persis Bab 3.5.12) -->
<div class="custom-card overflow-hidden">
    <div class="p-6 border-b border-slate-100">
        <h3 class="font-bold text-slate-900 text-base">Riwayat Transaksi</h3>
        <p class="text-xs text-slate-400 mt-0.5">Transaksi penjualan yang tercatat.</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-700">
            <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 font-bold border-b border-slate-200">
                <tr>
                    <th class="py-3.5 px-6">ID</th>
                    <th class="py-3.5 px-6">WAKTU</th>
                    <th class="py-3.5 px-6">ITEM</th>
                    <th class="py-3.5 px-6">TOTAL</th>
                    <th class="py-3.5 px-6">PEMBAYARAN</th>
                    <th class="py-3.5 px-6 text-center">STATUS</th>
                    <th class="py-3.5 px-6 text-center">AKSI</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($transaksis)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-8 text-slate-400 text-sm">
                            Belum ada riwayat transaksi.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transaksis as $trx): ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6 font-bold text-slate-900 font-mono"><?= htmlspecialchars($trx['no_order']) ?></td>
                            <td class="py-4 px-6 text-slate-600 font-mono text-xs"><?= date('d M Y H:i', strtotime($trx['tanggal'])) ?></td>
                            <td class="py-4 px-6 text-slate-800 font-medium max-w-xs truncate" title="<?= htmlspecialchars($trx['items_summary'] ?? '-') ?>">
                                <?= htmlspecialchars($trx['items_summary'] ?? '-') ?>
                            </td>
                            <td class="py-4 px-6 font-bold text-slate-900 font-mono"><?= formatRupiah($trx['total_bayar']) ?></td>
                            <td class="py-4 px-6 text-slate-700 font-semibold">
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fa-solid <?= $trx['metode_bayar'] === 'QRIS' ? 'fa-qrcode text-blue-600' : 'fa-money-bill-wave text-emerald-600' ?>"></i>
                                    <span><?= htmlspecialchars($trx['metode_bayar']) ?></span>
                                </span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <span class="badge-status selesai"><?= htmlspecialchars($trx['status_bayar']) ?></span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <button onclick="viewDetail(<?= $trx['id_transaksi'] ?>)" class="btn-edit text-xs">
                                    <i class="fa-solid fa-eye mr-1"></i> Detail
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Detail Transaksi -->
<div id="modalTrxDetail" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <h3 class="font-bold text-slate-900 text-base">Detail Transaksi Penjualan</h3>
            <button onclick="closeModal('modalTrxDetail')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <div id="detailContent" class="text-sm">
            <div class="py-8 text-center text-slate-400">
                <i class="fa-solid fa-spinner fa-spin text-2xl"></i>
                <p class="mt-2 text-xs">Memuat data transaksi...</p>
            </div>
        </div>
    </div>
</div>

<script>
function viewDetail(idTrx) {
    openModal('modalTrxDetail');
    const container = document.getElementById('detailContent');
    container.innerHTML = `
        <div class="py-8 text-center text-slate-400">
            <i class="fa-solid fa-spinner fa-spin text-2xl"></i>
            <p class="mt-2 text-xs">Memuat data transaksi...</p>
        </div>
    `;

    fetch('<?= $baseUrl ?>/api/cetak_struk.php?id=' + idTrx)
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const d = res.data;
                let itemsList = '';
                d.items.forEach(it => {
                    itemsList += `
                        <div class="flex justify-between py-1.5 border-b border-slate-100 text-xs">
                            <span class="text-slate-700">${it.nama_produk} &times; ${it.jumlah}</span>
                            <span class="font-bold font-mono text-slate-900">Rp ${Number(it.subtotal).toLocaleString('id-ID')}</span>
                        </div>
                    `;
                });

                container.innerHTML = `
                    <div class="space-y-3">
                        <div class="bg-slate-50 p-3 rounded-xl space-y-1.5 text-xs text-slate-600">
                            <div class="flex justify-between"><span class="text-slate-400">No. Order:</span> <span class="font-bold font-mono text-slate-900">${d.no_order}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400">No. Antrian:</span> <span class="font-extrabold font-mono text-[#13325b]">#${d.no_antrian || '-'}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400">Tanggal:</span> <span>${d.tanggal}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400">Konsumen:</span> <span>${d.nama_konsumen}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400">Metode Bayar:</span> <span class="font-semibold text-slate-900">${d.metode_bayar}</span></div>
                            ${d.ref_qris ? (/\.(jpg|jpeg|png|webp)$/i.test(d.ref_qris)
                                ? `<div class="pt-2 border-t border-slate-200 mt-1"><span class="text-slate-400 block mb-1.5">Bukti Pembayaran QRIS:</span><a href="<?= $baseUrl ?>/assets/img/uploads/qris/${d.ref_qris}" target="_blank" class="block"><img src="<?= $baseUrl ?>/assets/img/uploads/qris/${d.ref_qris}" alt="Bukti QRIS" class="w-full max-h-44 object-cover rounded-lg border border-slate-200"></a></div>`
                                : `<div class="flex justify-between"><span class="text-slate-400">Ref QRIS:</span> <span class="font-mono">${d.ref_qris}</span></div>`) : ''}
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Daftar Menu</p>
                            ${itemsList}
                        </div>

                        <div class="pt-2 flex justify-between items-center text-base font-extrabold text-[#13325b]">
                            <span>Total Pembayaran:</span>
                            <span>Rp ${Number(d.total_bayar).toLocaleString('id-ID')}</span>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end">
                            <button type="button" onclick="printSection('detailContent')" class="btn-primary-custom text-xs no-print">
                                <i class="fa-solid fa-print"></i>
                                <span>Cetak Bukti</span>
                            </button>
                        </div>
                    </div>
                `;
            } else {
                container.innerHTML = `<p class="text-xs text-red-500 py-4">Gagal memuat detail transaksi.</p>`;
            }
        })
        .catch(err => {
            container.innerHTML = `<p class="text-xs text-red-500 py-4">Terjadi kesalahan koneksi.</p>`;
        });
}
</script>

<!-- Berkas Arsip Rekap Riwayat Transaksi Tenant (Hanya untuk Cetak) -->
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

        <div class="text-center mb-5">
            <h2 class="text-sm font-bold uppercase underline">Laporan Rekapitulasi Riwayat Transaksi Tenant</h2>
            <?php if (!empty($search)): ?>
                <p class="text-xs mt-1">Filter Pencarian: "<strong><?= htmlspecialchars($search) ?></strong>"</p>
            <?php endif; ?>
        </div>

        <?php
        $rCash = 0; $rQris = 0; $rTotal = 0;
        foreach ($transaksis as $tItem) {
            if ($tItem['status_bayar'] === 'Selesai') {
                $rTotal += (float)$tItem['total_bayar'];
                if ($tItem['metode_bayar'] === 'QRIS') $rQris += (float)$tItem['total_bayar'];
                else $rCash += (float)$tItem['total_bayar'];
            }
        }
        ?>
        <table class="w-full text-xs border-collapse border border-black mb-5">
            <tbody>
                <tr>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100 w-1/4">Total Transaksi</td>
                    <td class="border border-black px-3 py-1.5 font-bold"><?= count($transaksis) ?> Transaksi</td>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100 w-1/4">Total Omset</td>
                    <td class="border border-black px-3 py-1.5 font-bold font-mono"><?= formatRupiah($rTotal) ?></td>
                </tr>
                <tr>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100">Tunai (Cash)</td>
                    <td class="border border-black px-3 py-1.5 font-mono"><?= formatRupiah($rCash) ?></td>
                    <td class="border border-black px-3 py-1.5 font-semibold bg-gray-100">Non-Tunai (QRIS)</td>
                    <td class="border border-black px-3 py-1.5 font-mono"><?= formatRupiah($rQris) ?></td>
                </tr>
            </tbody>
        </table>

        <table class="w-full text-xs border-collapse border border-black mb-6">
            <thead>
                <tr class="bg-gray-200">
                    <th class="border border-black px-2 py-2 text-center w-8">No</th>
                    <th class="border border-black px-2 py-2 text-left">ID Order</th>
                    <th class="border border-black px-2 py-2 text-center">Waktu</th>
                    <th class="border border-black px-3 py-2 text-left">Item Pesanan</th>
                    <th class="border border-black px-2 py-2 text-center">Metode</th>
                    <th class="border border-black px-2 py-2 text-center">Status</th>
                    <th class="border border-black px-3 py-2 text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transaksis)): ?>
                    <tr>
                        <td colspan="7" class="border border-black px-3 py-4 text-center">Belum ada riwayat transaksi (0 transaksi).</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($transaksis as $trx): ?>
                        <tr>
                            <td class="border border-black px-2 py-1.5 text-center"><?= $no++ ?></td>
                            <td class="border border-black px-2 py-1.5 font-mono font-semibold"><?= htmlspecialchars($trx['no_order']) ?></td>
                            <td class="border border-black px-2 py-1.5 text-center"><?= date('d/m/Y H:i', strtotime($trx['tanggal'])) ?></td>
                            <td class="border border-black px-3 py-1.5"><?= htmlspecialchars($trx['items_summary'] ?? '-') ?></td>
                            <td class="border border-black px-2 py-1.5 text-center"><?= htmlspecialchars($trx['metode_bayar']) ?></td>
                            <td class="border border-black px-2 py-1.5 text-center"><?= htmlspecialchars($trx['status_bayar']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-right font-mono font-semibold"><?= formatRupiah($trx['total_bayar']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="bg-gray-100 font-bold">
                    <td colspan="6" class="border border-black px-3 py-2 text-right">TOTAL KESELURUHAN (<?= count($transaksis) ?> DATA)</td>
                    <td class="border border-black px-3 py-2 text-right font-mono"><?= formatRupiah($rTotal) ?></td>
                </tr>
            </tfoot>
        </table>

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
