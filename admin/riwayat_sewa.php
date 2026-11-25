<?php
/**
 * Riwayat Pembayaran Sewa (Admin)
 * Sesuai Desain Mockup Bab 3.5.6
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Riwayat Pembayaran';
$pdo = getDBConnection();

// Filter status / pencarian
$filterStatus = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT ts.id_tagihan, ts.periode, ts.jumlah_tagihan, ts.status, ts.jatuh_tempo, ts.keterangan,
           t.nama_tenant, t.lokasi_stand, t.nama_pemilik, t.no_hp,
           ps.id_pembayaran, ps.jumlah_bayar, ps.metode_bayar, ps.tgl_bayar, ps.bukti_bayar, ps.status_verifikasi, ps.catatan as catatan_bayar
    FROM tagihan_sewa ts
    JOIN tenant t ON ts.id_tenant = t.id_tenant
    LEFT JOIN pembayaran_sewa ps ON ps.id_pembayaran = (
        SELECT MAX(ps2.id_pembayaran)
        FROM pembayaran_sewa ps2
        WHERE ps2.id_tagihan = ts.id_tagihan
    )
    WHERE 1=1
";

$params = [];
if (!empty($filterStatus)) {
    $sql .= " AND ts.status = ? ";
    $params[] = $filterStatus;
}
if (!empty($search)) {
    $sql .= " AND (t.nama_tenant LIKE ? OR ts.periode LIKE ?) ";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$sql .= " ORDER BY ts.id_tagihan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$riwayatList = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Filter Bar -->
<div class="no-print flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
    <form method="GET" class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
        <div class="relative w-full sm:w-64">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari tenant atau periode..." class="w-full pl-9 pr-3 py-2 bg-white border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#13325b]">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
        </div>

        <select name="status" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#13325b]">
            <option value="">Semua Status</option>
            <option value="Belum Dibayar" <?= $filterStatus === 'Belum Dibayar' ? 'selected' : '' ?>>Belum Dibayar</option>
            <option value="Menunggu Verifikasi" <?= $filterStatus === 'Menunggu Verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
            <option value="Lunas" <?= $filterStatus === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
            <option value="Ditolak" <?= $filterStatus === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
        </select>

        <?php if (!empty($search) || !empty($filterStatus)): ?>
            <a href="<?= $baseUrl ?>/admin/riwayat_sewa.php" class="text-xs text-slate-500 hover:text-slate-800 font-semibold underline">Reset</a>
        <?php endif; ?>
    </form>

    <button type="button" onclick="printSection('printReportArea')" class="btn-primary-custom text-xs">
        <i class="fa-solid fa-print"></i>
        <span>Cetak Riwayat</span>
    </button>
</div>

<!-- Card Riwayat Pembayaran Sewa (persis Bab 3.5.6) -->
<div class="custom-card overflow-hidden">
    <div class="p-6 border-b border-slate-100">
        <h3 class="font-bold text-slate-900 text-base">Riwayat Pembayaran Sewa</h3>
        <p class="text-xs text-slate-400 mt-0.5">Arsip seluruh tagihan dan status pembayaran sewa tenant Food Court UTM.</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-700">
            <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 font-bold border-b border-slate-200">
                <tr>
                    <th class="py-3.5 px-6">Tenant</th>
                    <th class="py-3.5 px-6">Periode</th>
                    <th class="py-3.5 px-6">Jumlah</th>
                    <th class="py-3.5 px-6">Metode</th>
                    <th class="py-3.5 px-6">Tanggal</th>
                    <th class="py-3.5 px-6 text-center">Status</th>
                    <th class="py-3.5 px-6 text-center">Struk Bukti</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($riwayatList)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-8 text-slate-400 text-sm">
                            Tidak ditemukan data pembayaran sewa.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatList as $r): ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6 font-bold text-slate-900"><?= htmlspecialchars($r['nama_tenant']) ?></td>
                            <td class="py-4 px-6 text-slate-600 font-medium"><?= htmlspecialchars($r['periode']) ?></td>
                            <td class="py-4 px-6 font-bold text-slate-900"><?= formatRupiah($r['jumlah_tagihan']) ?></td>
                            <td class="py-4 px-6 text-slate-600"><?= $r['metode_bayar'] ? htmlspecialchars($r['metode_bayar']) : '-' ?></td>
                            <td class="py-4 px-6 text-slate-600 font-mono text-xs"><?= $r['tgl_bayar'] ? formatTanggalSingkat($r['tgl_bayar']) : '-' ?></td>
                            <td class="py-4 px-6 text-center">
                                <?php
                                $statusSlug = strtolower(str_replace(' ', '-', $r['status']));
                                ?>
                                <span class="badge-status <?= $statusSlug ?>"><?= htmlspecialchars($r['status']) ?></span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <?php if (!empty($r['id_pembayaran']) || $r['status'] === 'Lunas'): ?>
                                    <button type="button" onclick="showStrukSewa(<?= htmlspecialchars(json_encode($r)) ?>)" class="px-3 py-1.5 bg-[#13325b] hover:bg-[#0d2342] text-white text-xs font-semibold rounded-lg shadow-sm transition inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-receipt"></i>
                                        <span>Struk Bukti</span>
                                    </button>
                                <?php else: ?>
                                    <span class="text-slate-400 text-xs italic">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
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
            <h2 class="text-sm font-bold uppercase underline">Laporan Riwayat Pembayaran Sewa Tenant</h2>
            <p class="text-xs mt-1">
                Filter Status: <strong><?= !empty($filterStatus) ? htmlspecialchars($filterStatus) : 'Semua Status' ?></strong>
                <?= !empty($search) ? ' • Pencarian: "' . htmlspecialchars($search) . '"' : '' ?>
            </p>
        </div>

        <!-- Tabel Data Riwayat Sewa -->
        <?php
        $totalNominalTagihan = 0;
        foreach ($riwayatList as $item) {
            $totalNominalTagihan += (float)$item['jumlah_tagihan'];
        }
        ?>
        <table class="w-full text-xs border-collapse border border-black mb-6">
            <thead>
                <tr class="bg-gray-200">
                    <th class="border border-black px-2 py-2 text-center w-8">No</th>
                    <th class="border border-black px-3 py-2 text-left">Tenant</th>
                    <th class="border border-black px-2 py-2 text-center">Stand</th>
                    <th class="border border-black px-3 py-2 text-left">Periode</th>
                    <th class="border border-black px-3 py-2 text-right">Jumlah Tagihan</th>
                    <th class="border border-black px-3 py-2 text-left">Metode Bayar</th>
                    <th class="border border-black px-2 py-2 text-center">Tgl Bayar</th>
                    <th class="border border-black px-2 py-2 text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatList)): ?>
                    <tr>
                        <td colspan="8" class="border border-black px-3 py-4 text-center">Tidak ada data riwayat pembayaran sewa (0 data).</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($riwayatList as $r): ?>
                        <tr>
                            <td class="border border-black px-2 py-1.5 text-center"><?= $no++ ?></td>
                            <td class="border border-black px-3 py-1.5 font-semibold"><?= htmlspecialchars($r['nama_tenant']) ?></td>
                            <td class="border border-black px-2 py-1.5 text-center"><?= htmlspecialchars($r['lokasi_stand']) ?></td>
                            <td class="border border-black px-3 py-1.5"><?= htmlspecialchars($r['periode']) ?></td>
                            <td class="border border-black px-3 py-1.5 text-right font-mono"><?= formatRupiah($r['jumlah_tagihan']) ?></td>
                            <td class="border border-black px-3 py-1.5"><?= $r['metode_bayar'] ? htmlspecialchars($r['metode_bayar']) : '-' ?></td>
                            <td class="border border-black px-2 py-1.5 text-center"><?= $r['tgl_bayar'] ? formatTanggalSingkat($r['tgl_bayar']) : '-' ?></td>
                            <td class="border border-black px-2 py-1.5 text-center font-semibold"><?= htmlspecialchars($r['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="bg-gray-100 font-bold">
                    <td colspan="4" class="border border-black px-3 py-2 text-right">TOTAL TAGIHAN SEWA (<?= count($riwayatList) ?> DATA)</td>
                    <td class="border border-black px-3 py-2 text-right font-mono"><?= formatRupiah($totalNominalTagihan) ?></td>
                    <td colspan="3" class="border border-black px-3 py-2"></td>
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

<!-- Modal Struk Bukti Pembayaran Sewa -->
<div id="modalStrukSewa" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4 no-print">
            <h3 class="font-bold text-slate-900 text-base">Struk Bukti Pembayaran Sewa</h3>
            <button type="button" onclick="closeModal('modalStrukSewa')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div id="printableStrukSewa" class="bg-white text-slate-900">
            <div class="flex items-center gap-3 pb-4 border-b-2 border-dashed border-slate-300 mb-4">
                <img src="<?= $baseUrl ?>/assets/img/logo.png?v=<?= filemtime(__DIR__ . '/../assets/img/logo.png') ?>" alt="Logo Food Court UTM" class="w-16 h-16 object-contain shrink-0">
                <div>
                    <h4 class="font-extrabold text-sm uppercase tracking-tight text-slate-900">Food Court UTM</h4>
                    <p class="text-[11px] text-slate-600">Universitas Trunodjoyo Madura</p>
                    <p class="text-[10px] font-semibold text-[#13325b] uppercase mt-0.5">Bukti Pembayaran Sewa Stand</p>
                </div>
            </div>

            <div class="space-y-2 text-xs mb-4">
                <div class="flex justify-between">
                    <span class="text-slate-500">No. Referensi:</span>
                    <span id="strukSewaRef" class="font-bold font-mono text-slate-900"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Nama Tenant:</span>
                    <span id="strukSewaTenant" class="font-bold text-slate-900"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Pemilik:</span>
                    <span id="strukSewaPemilik" class="text-slate-800"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Periode Sewa:</span>
                    <span id="strukSewaPeriode" class="font-semibold text-slate-900"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Jatuh Tempo:</span>
                    <span id="strukSewaTempo" class="font-mono text-slate-700"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Metode Bayar:</span>
                    <span id="strukSewaMetode" class="font-semibold text-slate-800"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Tanggal Bayar:</span>
                    <span id="strukSewaTglBayar" class="font-mono text-slate-700"></span>
                </div>
            </div>

            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 flex items-center justify-between mb-4">
                <span class="text-xs font-semibold text-slate-600">Total Dibayar:</span>
                <span id="strukSewaJumlah" class="text-base font-extrabold font-mono text-[#13325b]"></span>
            </div>

            <div class="flex items-center justify-between text-xs pb-3 border-b border-dashed border-slate-300 mb-3">
                <span class="text-slate-500">Status Pembayaran:</span>
                <span id="strukSewaStatus" class="font-bold text-emerald-700"></span>
            </div>

            <div class="text-[11px] text-slate-600 mb-3">
                <span class="font-semibold">Catatan:</span> <span id="strukSewaCatatan">-</span>
            </div>

            <div id="strukSewaBuktiWrap" class="hidden no-print mb-2"></div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2 no-print">
            <button type="button" onclick="closeModal('modalStrukSewa')" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-semibold">Tutup</button>
            <button type="button" onclick="printSection('printableStrukSewa')" class="btn-primary-custom text-xs">
                <i class="fa-solid fa-print"></i>
                <span>Cetak Struk Bukti</span>
            </button>
        </div>
    </div>
</div>

<script>
function showStrukSewa(data) {
    const refId = data.id_pembayaran ? ('SEWA-' + String(data.id_pembayaran).padStart(4, '0')) : ('TAG-' + String(data.id_tagihan).padStart(4, '0'));
    document.getElementById('strukSewaRef').innerText = refId;
    document.getElementById('strukSewaTenant').innerText = data.nama_tenant + ' (' + (data.lokasi_stand || '-') + ')';
    document.getElementById('strukSewaPemilik').innerText = data.nama_pemilik || '-';
    document.getElementById('strukSewaPeriode').innerText = data.periode || '-';
    document.getElementById('strukSewaTempo').innerText = data.jatuh_tempo || '-';
    document.getElementById('strukSewaMetode').innerText = data.metode_bayar || (data.status === 'Lunas' ? 'Dikonfirmasi Admin' : '-');
    document.getElementById('strukSewaTglBayar').innerText = data.tgl_bayar || '-';
    document.getElementById('strukSewaJumlah').innerText = 'Rp ' + Number(data.jumlah_bayar || data.jumlah_tagihan).toLocaleString('id-ID');
    document.getElementById('strukSewaStatus').innerText = data.status + (data.status_verifikasi ? ' (' + data.status_verifikasi + ')' : '');
    document.getElementById('strukSewaCatatan').innerText = data.catatan_bayar || data.keterangan || '-';

    const buktiWrap = document.getElementById('strukSewaBuktiWrap');
    if (data.bukti_bayar) {
        buktiWrap.classList.remove('hidden');
        buktiWrap.innerHTML = `<a href="<?= $baseUrl ?>/assets/img/uploads/sewa/${data.bukti_bayar}" target="_blank" class="text-xs text-blue-600 hover:underline font-semibold inline-flex items-center gap-1"><i class="fa-solid fa-paperclip"></i> Lihat Lampiran Bukti Transfer</a>`;
    } else {
        buktiWrap.classList.add('hidden');
        buktiWrap.innerHTML = '';
    }

    openModal('modalStrukSewa');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
