<?php
/**
 * Riwayat Sewa Tenant
 * Sesuai Desain Mockup Bab 3.5.15
 */

require_once __DIR__ . '/../includes/auth.php';
requireTenant();

$pageTitle = 'Riwayat Sewa';
$pdo = getDBConnection();
$currentTenant = getCurrentTenant();
$tenantId = $currentTenant['id_tenant'] ?? 0;

$stmt = $pdo->prepare("
    SELECT ts.*, ps.id_pembayaran, ps.jumlah_bayar, ps.metode_bayar, ps.tgl_bayar, ps.bukti_bayar, ps.status_verifikasi, ps.catatan as catatan_bayar
    FROM tagihan_sewa ts
    LEFT JOIN pembayaran_sewa ps ON ps.id_pembayaran = (
        SELECT MAX(ps2.id_pembayaran)
        FROM pembayaran_sewa ps2
        WHERE ps2.id_tagihan = ts.id_tagihan
    )
    WHERE ts.id_tenant = ?
    ORDER BY ts.id_tagihan DESC
");
$stmt->execute([$tenantId]);
$riwayatSewa = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Card Riwayat Sewa (persis Bab 3.5.15) -->
<div class="custom-card overflow-hidden">
    <div class="p-6 border-b border-slate-100">
        <h3 class="font-bold text-slate-900 text-base">Riwayat Sewa</h3>
        <p class="text-xs text-slate-400 mt-0.5">Catatan seluruh kewajiban dan struk bukti pembayaran sewa stand Anda.</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-700">
            <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 font-bold border-b border-slate-200">
                <tr>
                    <th class="py-3.5 px-6">PERIODE</th>
                    <th class="py-3.5 px-6">JUMLAH</th>
                    <th class="py-3.5 px-6">JATUH TEMPO</th>
                    <th class="py-3.5 px-6">METODE</th>
                    <th class="py-3.5 px-6">TGL BAYAR</th>
                    <th class="py-3.5 px-6 text-center">STATUS SEWA</th>
                    <th class="py-3.5 px-6 text-center">VERIFIKASI ADMIN</th>
                    <th class="py-3.5 px-6 text-center">STRUK BUKTI</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($riwayatSewa)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-8 text-slate-400 text-sm">
                            Belum ada catatan tagihan sewa.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatSewa as $r): ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6 font-bold text-slate-900"><?= htmlspecialchars($r['periode']) ?></td>
                            <td class="py-4 px-6 font-bold text-slate-900 font-mono"><?= formatRupiah($r['jumlah_tagihan']) ?></td>
                            <td class="py-4 px-6 text-slate-600 font-mono text-xs"><?= formatTanggalSingkat($r['jatuh_tempo']) ?></td>
                            <td class="py-4 px-6 text-slate-700 text-xs">
                                <?= !empty($r['metode_bayar']) ? htmlspecialchars($r['metode_bayar']) : '<span class="text-slate-400 italic">Belum bayar</span>' ?>
                            </td>
                            <td class="py-4 px-6 text-slate-600 font-mono text-xs">
                                <?= !empty($r['tgl_bayar']) ? formatTanggalSingkat($r['tgl_bayar']) : '-' ?>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <?php
                                $statusSlug = strtolower(str_replace(' ', '-', $r['status']));
                                ?>
                                <span class="badge-status <?= $statusSlug ?>"><?= htmlspecialchars($r['status']) ?></span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <?php if (!empty($r['status_verifikasi'])): ?>
                                    <?php if ($r['status_verifikasi'] === 'Disetujui'): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="fa-solid fa-check"></i> Disetujui
                                        </span>
                                    <?php elseif ($r['status_verifikasi'] === 'Menunggu Verifikasi'): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            <i class="fa-solid fa-hourglass-half"></i> Menunggu Verifikasi
                                        </span>
                                    <?php elseif ($r['status_verifikasi'] === 'Ditolak'): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200">
                                            <i class="fa-solid fa-xmark"></i> Ditolak
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-slate-400 text-xs italic">-</span>
                                <?php endif; ?>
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
                    <span class="font-bold text-slate-900"><?= htmlspecialchars($currentTenant['nama_tenant'] ?? '-') ?> (<?= htmlspecialchars($currentTenant['lokasi_stand'] ?? '-') ?>)</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Pemilik:</span>
                    <span class="text-slate-800"><?= htmlspecialchars($currentTenant['nama_pemilik'] ?? '-') ?></span>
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

            <div id="strukSewaCatatanWrap" class="text-[11px] text-slate-600 mb-3">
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
