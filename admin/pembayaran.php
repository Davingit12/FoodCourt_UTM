<?php
/**
 * Verifikasi Pembayaran Sewa Tenant (Admin)
 * Sesuai Desain Mockup Bab 3.5.5
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

// Fitur Verifikasi Pembayaran sudah digabung ke halaman Tagihan Sewa agar tidak double
header("Location: " . getBaseUrl() . "/admin/tagihan.php");
exit;

$pageTitle = 'Pembayaran Sewa';
$pdo = getDBConnection();
$currentUser = getCurrentUser();

// Handle Verifikasi (Setujui / Tolak)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    $id_pembayaran = (int)($_POST['id_pembayaran'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');

    if ($id_pembayaran > 0) {
        $stmtP = $pdo->prepare("SELECT * FROM pembayaran_sewa WHERE id_pembayaran = ?");
        $stmtP->execute([$id_pembayaran]);
        $pembayaran = $stmtP->fetch();

        if ($pembayaran) {
            $now = date('Y-m-d H:i:s');
            if ($action === 'setujui') {
                try {
                    $pdo->beginTransaction();
                    $stmtUpP = $pdo->prepare("UPDATE pembayaran_sewa SET status_verifikasi = 'Disetujui', id_verifikator = ?, tgl_verifikasi = ?, catatan = ? WHERE id_pembayaran = ?");
                    $stmtUpP->execute([$currentUser['id_user'], $now, $catatan ?: 'Pembayaran telah diverifikasi dan disetujui.', $id_pembayaran]);

                    $stmtUpT = $pdo->prepare("UPDATE tagihan_sewa SET status = 'Lunas' WHERE id_tagihan = ?");
                    $stmtUpT->execute([$pembayaran['id_tagihan']]);

                    // Otomatis aktifkan akun tenant jika sebelumnya masih berstatus "Menunggu"
                    $stmtGetT = $pdo->prepare("
                        SELECT ts.id_tenant, ts.jumlah_tagihan, ts.jatuh_tempo, t.id_user, t.status 
                        FROM tagihan_sewa ts 
                        JOIN tenant t ON ts.id_tenant = t.id_tenant 
                        WHERE ts.id_tagihan = ?
                    ");
                    $stmtGetT->execute([$pembayaran['id_tagihan']]);
                    $tenantRow = $stmtGetT->fetch();

                    $activatedMsg = '';
                    $nextBillMsg = '';
                    if ($tenantRow) {
                        if ($tenantRow['status'] === 'Menunggu') {
                            $pdo->prepare("UPDATE tenant SET status = 'Aktif' WHERE id_tenant = ?")->execute([$tenantRow['id_tenant']]);
                            $pdo->prepare("UPDATE users SET status = 'aktif' WHERE id_user = ?")->execute([$tenantRow['id_user']]);
                            $activatedMsg = ' Akun tenant otomatis DIAKTIFKAN.';
                        }

                        // Otomatis buat tagihan sewa tahun berikutnya (jatuh tempo +1 tahun)
                        $baseDue = !empty($tenantRow['jatuh_tempo']) ? strtotime($tenantRow['jatuh_tempo']) : time();
                        $nextDueDate = date('Y-m-d', strtotime('+1 year', $baseDue));
                        $nextStartYear = (int)date('Y', strtotime($nextDueDate));
                        $nextEndYear = $nextStartYear + 1;
                        $nextPeriode = "Tahun {$nextStartYear} - {$nextEndYear}";

                        $stmtCekNext = $pdo->prepare("SELECT id_tagihan FROM tagihan_sewa WHERE id_tenant = ? AND (jatuh_tempo = ? OR periode = ?) LIMIT 1");
                        $stmtCekNext->execute([$tenantRow['id_tenant'], $nextDueDate, $nextPeriode]);
                        if (!$stmtCekNext->fetch()) {
                            $stmtNextBill = $pdo->prepare("
                                INSERT INTO tagihan_sewa (id_tenant, id_admin, periode, jumlah_tagihan, jatuh_tempo, status, keterangan) 
                                VALUES (?, ?, ?, ?, ?, 'Belum Dibayar', ?)
                            ");
                            $stmtNextBill->execute([
                                $tenantRow['id_tenant'],
                                $currentUser['id_user'],
                                $nextPeriode,
                                $tenantRow['jumlah_tagihan'],
                                $nextDueDate,
                                "Tagihan sewa tahunan otomatis ({$nextPeriode})"
                            ]);
                            $nextBillMsg = " Tagihan tahun berikutnya ({$nextPeriode}, jatuh tempo {$nextDueDate}) otomatis dibuat.";
                        }
                    }

                    $pdo->commit();
                    setFlash('success', 'Pembayaran sewa telah disetujui. Status tagihan kini LUNAS.' . $activatedMsg . $nextBillMsg);
                } catch (Exception $e) {
                    $pdo->rollBack();
                    setFlash('danger', 'Gagal memverifikasi pembayaran: ' . $e->getMessage());
                }
            } elseif ($action === 'tolak') {
                try {
                    $pdo->beginTransaction();
                    $stmtUpP = $pdo->prepare("UPDATE pembayaran_sewa SET status_verifikasi = 'Ditolak', id_verifikator = ?, tgl_verifikasi = ?, catatan = ? WHERE id_pembayaran = ?");
                    $stmtUpP->execute([$currentUser['id_user'], $now, $catatan ?: 'Bukti pembayaran tidak sesuai atau tidak valid.', $id_pembayaran]);

                    $stmtUpT = $pdo->prepare("UPDATE tagihan_sewa SET status = 'Belum Dibayar' WHERE id_tagihan = ?");
                    $stmtUpT->execute([$pembayaran['id_tagihan']]);

                    $pdo->commit();
                    setFlash('warning', 'Pembayaran sewa telah ditolak. Tenant diminta untuk melakukan pembayaran ulang.');
                } catch (Exception $e) {
                    $pdo->rollBack();
                    setFlash('danger', 'Gagal memproses penolakan: ' . $e->getMessage());
                }
            }
        }
    }
    header("Location: " . getBaseUrl() . "/admin/pembayaran.php");
    exit;
}

// Ambil pembayaran yang berstatus "Menunggu Verifikasi"
$sql = "
    SELECT ps.*, ts.periode, ts.jumlah_tagihan, ts.jatuh_tempo, t.nama_tenant, t.lokasi_stand, t.nama_pemilik, t.no_hp
    FROM pembayaran_sewa ps
    JOIN tagihan_sewa ts ON ps.id_tagihan = ts.id_tagihan
    JOIN tenant t ON ts.id_tenant = t.id_tenant
    WHERE ps.status_verifikasi = 'Menunggu Verifikasi'
    ORDER BY ps.tgl_bayar DESC
";
$pembayaranPending = $pdo->query($sql)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Card Pembayaran Sewa Menunggu Verifikasi (persis Bab 3.5.5) -->
<div class="custom-card overflow-hidden mb-8">
    <div class="p-6 border-b border-slate-100">
        <h3 class="font-bold text-slate-900 text-base">Pembayaran Sewa Menunggu Verifikasi</h3>
        <p class="text-xs text-slate-400 mt-0.5">Setujui atau tolak pembayaran tenant.</p>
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
                    <th class="py-3.5 px-6 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($pembayaranPending)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-10 text-slate-400 text-sm">
                            <i class="fa-solid fa-check-circle text-emerald-500 text-2xl block mb-2"></i>
                            Tidak ada pembayaran sewa yang menunggu verifikasi saat ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pembayaranPending as $p): ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6 font-bold text-slate-900"><?= htmlspecialchars($p['nama_tenant']) ?></td>
                            <td class="py-4 px-6 text-slate-600 font-medium"><?= htmlspecialchars($p['periode']) ?></td>
                            <td class="py-4 px-6 font-bold text-slate-900"><?= formatRupiah($p['jumlah_bayar']) ?></td>
                            <td class="py-4 px-6 text-slate-600"><?= htmlspecialchars($p['metode_bayar']) ?></td>
                            <td class="py-4 px-6 text-slate-600 font-mono text-xs"><?= formatTanggalSingkat($p['tgl_bayar']) ?></td>
                            <td class="py-4 px-6 text-center">
                                <span class="badge-status menunggu-verifikasi"><?= htmlspecialchars($p['status_verifikasi']) ?></span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <button onclick="detailVerifikasi(<?= htmlspecialchars(json_encode($p)) ?>)" class="px-4 py-2 bg-[#13325b] hover:bg-[#0d2342] text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                    Lihat Detail
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Detail Verifikasi -->
<div id="modalVerifikasi" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
            <h3 class="font-bold text-slate-900 text-lg">Detail Verifikasi Sewa</h3>
            <button onclick="closeModal('modalVerifikasi')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div class="space-y-4 text-sm">
            <div class="p-4 bg-slate-50 rounded-xl space-y-2 border border-slate-100">
                <div class="flex justify-between">
                    <span class="text-slate-500 text-xs">Nama Tenant:</span>
                    <span id="verif_tenant" class="font-bold text-slate-800"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500 text-xs">Penanggung Jawab:</span>
                    <span id="verif_pemilik" class="font-semibold text-slate-700"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500 text-xs">Periode Sewa:</span>
                    <span id="verif_periode" class="font-semibold text-slate-800"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500 text-xs">Jumlah Pembayaran:</span>
                    <span id="verif_jumlah" class="font-extrabold text-[#13325b]"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500 text-xs">Metode & Tanggal:</span>
                    <span id="verif_metode" class="text-slate-600"></span>
                </div>
            </div>

            <!-- Bukti Transfer Preview -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Bukti Pembayaran / Transfer:</label>
                <div id="verif_bukti_container" class="p-3 bg-slate-100 rounded-xl text-center border border-dashed border-slate-300">
                    <div id="verif_bukti_preview" class="max-h-48 overflow-hidden rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-file-invoice text-slate-400 text-4xl py-6"></i>
                    </div>
                </div>
            </div>

            <!-- Form Aksi -->
            <form method="POST" action="" id="formVerifikasi" class="space-y-3 pt-2">
                <input type="hidden" id="verif_id_pembayaran" name="id_pembayaran">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Verifikator</label>
                    <input type="text" name="catatan" placeholder="Contoh: Bukti transfer valid & dana telah masuk kas UTM" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="printSection('printableVerifikasiSewa')" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-semibold rounded-xl transition flex items-center gap-1.5">
                        <i class="fa-solid fa-print"></i>
                        <span>Cetak Laporan</span>
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="submit" name="action" value="tolak" onclick="return confirm('Apakah Anda yakin ingin menolak pembayaran ini?')" class="px-4 py-2.5 bg-red-50 hover:bg-red-100 text-red-700 text-sm font-semibold rounded-xl transition">
                            <i class="fa-solid fa-xmark mr-1"></i> Tolak Pembayaran
                        </button>
                        <button type="submit" name="action" value="setujui" onclick="return confirm('Apakah Anda yakin ingin menyetujui pembayaran ini?')" class="btn-primary-custom">
                            <i class="fa-solid fa-check mr-1"></i> Setujui & Lunas
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Dokumen Cetak Laporan Tagihan & Verifikasi Sewa (Tersembunyi di layar, tampil saat dicetak) -->
<div id="printableVerifikasiSewa" class="hidden max-w-2xl mx-auto bg-white text-slate-900 p-8">
    <div class="flex items-center justify-between border-b-2 border-slate-800 pb-4 mb-6">
        <div class="flex items-center gap-3">
            <img src="<?= $baseUrl ?>/assets/img/logo.png?v=<?= filemtime(__DIR__ . '/../assets/img/logo.png') ?>" alt="Logo Food Court UTM" class="w-20 h-20 object-contain">
            <div>
                <h2 class="text-lg font-extrabold uppercase tracking-tight">Food Court UTM</h2>
                <p class="text-xs text-slate-600">Universitas Trunodjoyo Madura</p>
                <p class="text-[11px] text-slate-500">Laporan Tagihan &amp; Verifikasi Pembayaran Sewa Tenant</p>
            </div>
        </div>
        <div class="text-right text-xs text-slate-600">
            <p class="font-bold text-slate-900" id="print_no_ref"></p>
            <p id="print_tgl_cetak"></p>
        </div>
    </div>

    <table class="w-full text-sm border border-slate-300 mb-6">
        <tbody>
            <tr class="border-b border-slate-200">
                <td class="py-2.5 px-4 bg-slate-50 font-semibold w-1/3">Nama Tenant / Stand</td>
                <td class="py-2.5 px-4 font-bold" id="print_tenant"></td>
            </tr>
            <tr class="border-b border-slate-200">
                <td class="py-2.5 px-4 bg-slate-50 font-semibold">Penanggung Jawab</td>
                <td class="py-2.5 px-4" id="print_pemilik"></td>
            </tr>
            <tr class="border-b border-slate-200">
                <td class="py-2.5 px-4 bg-slate-50 font-semibold">Periode Tagihan</td>
                <td class="py-2.5 px-4 font-semibold" id="print_periode"></td>
            </tr>
            <tr class="border-b border-slate-200">
                <td class="py-2.5 px-4 bg-slate-50 font-semibold">Jatuh Tempo</td>
                <td class="py-2.5 px-4" id="print_jatuh_tempo"></td>
            </tr>
            <tr class="border-b border-slate-200">
                <td class="py-2.5 px-4 bg-slate-50 font-semibold">Nominal Tagihan</td>
                <td class="py-2.5 px-4 font-mono" id="print_tagihan"></td>
            </tr>
            <tr class="border-b border-slate-200">
                <td class="py-2.5 px-4 bg-slate-50 font-semibold">Jumlah Dibayar</td>
                <td class="py-2.5 px-4 font-bold font-mono text-[#13325b]" id="print_jumlah"></td>
            </tr>
            <tr class="border-b border-slate-200">
                <td class="py-2.5 px-4 bg-slate-50 font-semibold">Metode &amp; Tgl Bayar</td>
                <td class="py-2.5 px-4" id="print_metode"></td>
            </tr>
            <tr class="border-b border-slate-200">
                <td class="py-2.5 px-4 bg-slate-50 font-semibold">Status Verifikasi</td>
                <td class="py-2.5 px-4 font-bold" id="print_status"></td>
            </tr>
            <tr>
                <td class="py-2.5 px-4 bg-slate-50 font-semibold">Catatan</td>
                <td class="py-2.5 px-4" id="print_catatan"></td>
            </tr>
        </tbody>
    </table>

    <div class="flex justify-end mt-10 text-xs text-center">
        <div class="w-48">
            <p class="mb-14">Mengetahui,<br><strong>Admin Pengelola Food Court UTM</strong></p>
            <p class="border-t border-slate-400 pt-1 font-semibold"><?= htmlspecialchars($currentUser['nama'] ?? 'Admin Pusat') ?></p>
        </div>
    </div>
</div>

<script>
function detailVerifikasi(data) {
    document.getElementById('verif_id_pembayaran').value = data.id_pembayaran;
    document.getElementById('verif_tenant').innerText = data.nama_tenant + ' (' + data.lokasi_stand + ')';
    document.getElementById('verif_pemilik').innerText = data.nama_pemilik + ' (' + data.no_hp + ')';
    document.getElementById('verif_periode').innerText = data.periode;
    document.getElementById('verif_jumlah').innerText = 'Rp ' + Number(data.jumlah_bayar).toLocaleString('id-ID');
    document.getElementById('verif_metode').innerText = data.metode_bayar + ' • ' + data.tgl_bayar;

    // Isi data untuk cetak laporan tagihan sewa
    document.getElementById('print_no_ref').innerText = 'No. Ref: SEWA-' + String(data.id_pembayaran).padStart(4, '0');
    document.getElementById('print_tgl_cetak').innerText = 'Dicetak: ' + new Date().toLocaleDateString('id-ID');
    document.getElementById('print_tenant').innerText = data.nama_tenant + ' (' + data.lokasi_stand + ')';
    document.getElementById('print_pemilik').innerText = data.nama_pemilik + ' • ' + data.no_hp;
    document.getElementById('print_periode').innerText = data.periode;
    document.getElementById('print_jatuh_tempo').innerText = data.jatuh_tempo || '-';
    document.getElementById('print_tagihan').innerText = 'Rp ' + Number(data.jumlah_tagihan).toLocaleString('id-ID');
    document.getElementById('print_jumlah').innerText = 'Rp ' + Number(data.jumlah_bayar).toLocaleString('id-ID');
    document.getElementById('print_metode').innerText = data.metode_bayar + ' (' + data.tgl_bayar + ')';
    document.getElementById('print_status').innerText = data.status_verifikasi;
    document.getElementById('print_catatan').innerText = data.catatan || '-';

    const preview = document.getElementById('verif_bukti_preview');
    if (data.bukti_bayar) {
        preview.innerHTML = `<a href="<?= $baseUrl ?>/assets/img/uploads/sewa/${data.bukti_bayar}" target="_blank" class="text-xs text-blue-600 hover:underline flex items-center gap-1 font-semibold p-3"><i class="fa-solid fa-paperclip"></i> Lihat File Bukti Transfer (${data.bukti_bayar})</a>`;
    } else {
        preview.innerHTML = `<span class="text-xs text-slate-400 py-3 block">Tenant melampirkan konfirmasi pembayaran langsung (Slip fisik/Manual).</span>`;
    }

    openModal('modalVerifikasi');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
