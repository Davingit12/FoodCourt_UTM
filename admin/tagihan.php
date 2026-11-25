<?php
/**
 * Kelola Tagihan Sewa Tenant (Admin)
 * Sesuai Desain Mockup Bab 3.5.4
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Tagihan Sewa';
$pdo = getDBConnection();
$currentUser = getCurrentUser();

// Helper: aktifkan akun tenant & buat tagihan tahun berikutnya (+1 tahun) saat tagihan Lunas
function activateTenantAndCreateNextBill(PDO $pdo, int $id_tagihan, ?int $adminId): array {
    $stmtGetT = $pdo->prepare("
        SELECT ts.id_tenant, ts.jumlah_tagihan, ts.jatuh_tempo, t.id_user, t.status 
        FROM tagihan_sewa ts 
        JOIN tenant t ON ts.id_tenant = t.id_tenant 
        WHERE ts.id_tagihan = ?
    ");
    $stmtGetT->execute([$id_tagihan]);
    $tenantRow = $stmtGetT->fetch();

    $activatedMsg = '';
    $nextBillMsg = '';
    if ($tenantRow) {
        if (strtolower($tenantRow['status']) !== 'aktif') {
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
                $adminId,
                $nextPeriode,
                $tenantRow['jumlah_tagihan'],
                $nextDueDate,
                "Tagihan sewa tahunan otomatis ({$nextPeriode})"
            ]);
            $nextBillMsg = " Tagihan tahun berikutnya ({$nextPeriode}, jatuh tempo {$nextDueDate}) otomatis dibuat.";
        }
    }
    return [$activatedMsg, $nextBillMsg];
}

// Handle Form POST (Edit, Hapus, & Verifikasi Pembayaran)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'edit') {
        $id_tagihan = (int)($_POST['id_tagihan'] ?? 0);
        $periode = trim($_POST['periode'] ?? '');
        $jumlah_tagihan = (float)($_POST['jumlah_tagihan'] ?? 0);
        $jatuh_tempo = $_POST['jatuh_tempo'] ?? '';
        $status = $_POST['status'] ?? 'Belum Dibayar';
        $keterangan = trim($_POST['keterangan'] ?? '');

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE tagihan_sewa SET periode = ?, jumlah_tagihan = ?, jatuh_tempo = ?, status = ?, keterangan = ? WHERE id_tagihan = ?");
            $stmt->execute([$periode, $jumlah_tagihan, $jatuh_tempo, $status, $keterangan, $id_tagihan]);

            $extraMsg = '';
            if ($status === 'Lunas') {
                // Sinkronkan pembayaran yang menunggu verifikasi menjadi Disetujui
                $pdo->prepare("UPDATE pembayaran_sewa SET status_verifikasi = 'Disetujui', id_verifikator = ?, tgl_verifikasi = ? WHERE id_tagihan = ? AND status_verifikasi = 'Menunggu Verifikasi'")
                    ->execute([$currentUser['id_user'], date('Y-m-d H:i:s'), $id_tagihan]);
                [$activatedMsg, $nextBillMsg] = activateTenantAndCreateNextBill($pdo, $id_tagihan, $currentUser['id_user']);
                $extraMsg = $activatedMsg . $nextBillMsg;
            }

            $pdo->commit();
            setFlash('success', 'Tagihan sewa berhasil diperbarui.' . $extraMsg);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlash('danger', 'Gagal memperbarui tagihan: ' . $e->getMessage());
        }
        header("Location: " . getBaseUrl() . "/admin/tagihan.php");
        exit;
    }

    if ($action === 'hapus') {
        $id_tagihan = (int)($_POST['id_tagihan'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM tagihan_sewa WHERE id_tagihan = ?");
            $stmt->execute([$id_tagihan]);
            setFlash('success', 'Tagihan sewa berhasil dihapus.');
        } catch (Exception $e) {
            setFlash('danger', 'Gagal menghapus tagihan: ' . $e->getMessage());
        }
        header("Location: " . getBaseUrl() . "/admin/tagihan.php");
        exit;
    }

    if ($action === 'setujui' || $action === 'tolak') {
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

                        [$activatedMsg, $nextBillMsg] = activateTenantAndCreateNextBill($pdo, (int)$pembayaran['id_tagihan'], $currentUser['id_user']);

                        $pdo->commit();
                        setFlash('success', 'Pembayaran sewa telah disetujui. Status tagihan kini LUNAS.' . $activatedMsg . $nextBillMsg);
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        setFlash('danger', 'Gagal memverifikasi pembayaran: ' . $e->getMessage());
                    }
                } else {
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
        header("Location: " . getBaseUrl() . "/admin/tagihan.php");
        exit;
    }
}

// Pencarian tagihan beserta data pembayaran terbarunya
// Tagihan Belum Dibayar/Ditolak periode mendatang (> 30 hari lagi) disembunyikan sampai mendekati waktu bayar
$search = trim($_GET['search'] ?? '');
$limitShowDate = date('Y-m-d', strtotime('+30 days'));
$sql = "
    SELECT ts.*, t.nama_tenant, t.lokasi_stand, t.nama_pemilik, t.no_hp,
           ps.id_pembayaran, ps.tgl_bayar, ps.jumlah_bayar, ps.metode_bayar, ps.bukti_bayar, ps.status_verifikasi, ps.catatan as catatan_bayar
    FROM tagihan_sewa ts 
    JOIN tenant t ON ts.id_tenant = t.id_tenant
    LEFT JOIN pembayaran_sewa ps ON ps.id_pembayaran = (
        SELECT MAX(ps2.id_pembayaran)
        FROM pembayaran_sewa ps2
        WHERE ps2.id_tagihan = ts.id_tagihan
    )
    WHERE (ts.status IN ('Lunas', 'Menunggu Verifikasi') OR ts.jatuh_tempo <= :limitDate)
";
$params = [':limitDate' => $limitShowDate];
if (!empty($search)) {
    $sql .= " AND (t.nama_tenant LIKE :q OR ts.periode LIKE :q) ";
    $params[':q'] = "%{$search}%";
}
$sql .= " ORDER BY ts.id_tagihan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tagihanList = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Search Bar & Info Tagihan Otomatis -->
<div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
    <form method="GET" class="w-full sm:w-80">
        <div class="relative">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari tenant atau periode..." class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b] shadow-sm">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3.5 text-slate-400 text-xs"></i>
            <?php if (!empty($search)): ?>
                <a href="<?= $baseUrl ?>/admin/tagihan.php" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs font-bold">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="text-xs text-slate-600 bg-blue-50 border border-blue-200 px-3.5 py-2 rounded-xl flex items-center gap-2">
        <i class="fa-solid fa-calendar-check text-[#13325b]"></i>
        <span>Tagihan periode berikutnya baru tampil saat mendekati waktu bayar (&le; 30 hari sebelum jatuh tempo).</span>
    </div>
</div>

<!-- Tabel Tagihan Sewa Tenant -->
<div class="custom-card overflow-hidden">
    <div class="p-6 border-b border-slate-100">
        <h3 class="font-bold text-slate-900 text-base">Tagihan Sewa Tenant</h3>
        <p class="text-xs text-slate-400 mt-0.5">Kelola periode, jumlah, dan status tagihan.</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-700">
            <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 font-bold border-b border-slate-200">
                <tr>
                    <th class="py-3.5 px-6">Tenant</th>
                    <th class="py-3.5 px-6">Periode</th>
                    <th class="py-3.5 px-6">Jumlah</th>
                    <th class="py-3.5 px-6">Jatuh Tempo</th>
                    <th class="py-3.5 px-6 text-center">Status</th>
                    <th class="py-3.5 px-6 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($tagihanList)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-8 text-slate-400 text-sm">
                            Belum ada tagihan sewa yang dibuat.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tagihanList as $tg): ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6">
                                <span class="font-bold text-slate-900 block"><?= htmlspecialchars($tg['nama_tenant']) ?></span>
                                <span class="text-xs text-slate-400"><?= htmlspecialchars($tg['lokasi_stand']) ?></span>
                            </td>
                            <td class="py-4 px-6 text-slate-700 font-medium"><?= htmlspecialchars($tg['periode']) ?></td>
                            <td class="py-4 px-6 font-bold text-slate-900"><?= formatRupiah($tg['jumlah_tagihan']) ?></td>
                            <td class="py-4 px-6 text-slate-600 font-mono text-xs">
                                <div><?= htmlspecialchars($tg['jatuh_tempo']) ?></div>
                                <?php if ($tg['status'] !== 'Lunas' && $tg['status'] !== 'Menunggu Verifikasi'):
                                    $todayTs = strtotime(date('Y-m-d'));
                                    $dueTs = strtotime($tg['jatuh_tempo']);
                                    $diffDays = (int)round(($dueTs - $todayTs) / 86400);
                                    if ($diffDays < 0): ?>
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-red-100 text-red-700 text-[10px] font-bold">
                                            Terlambat <?= abs($diffDays) ?> hari
                                        </span>
                                    <?php elseif ($diffDays === 0): ?>
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                            Jatuh Tempo Hari Ini
                                        </span>
                                    <?php elseif ($diffDays <= 30): ?>
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-semibold">
                                            <?= $diffDays ?> hari lagi
                                        </span>
                                    <?php endif;
                                endif; ?>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <?php
                                $statusSlug = strtolower(str_replace(' ', '-', $tg['status']));
                                ?>
                                <span class="badge-status <?= $statusSlug ?>"><?= htmlspecialchars($tg['status']) ?></span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-2">
                                    <?php if (!empty($tg['id_pembayaran'])): ?>
                                        <?php if ($tg['status'] === 'Menunggu Verifikasi' || $tg['status_verifikasi'] === 'Menunggu Verifikasi'): ?>
                                            <button type="button" onclick="detailVerifikasi(<?= htmlspecialchars(json_encode($tg)) ?>)" class="px-3 py-1.5 bg-[#13325b] hover:bg-[#0d2342] text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                                <i class="fa-solid fa-clipboard-check mr-1"></i> Verifikasi
                                            </button>
                                        <?php else: ?>
                                            <button type="button" onclick="detailVerifikasi(<?= htmlspecialchars(json_encode($tg)) ?>)" class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold rounded-lg transition">
                                                <i class="fa-solid fa-file-invoice-dollar mr-1"></i> Cek Bukti
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <button onclick="editTagihan(<?= htmlspecialchars(json_encode($tg)) ?>)" class="btn-edit">
                                        Edit
                                    </button>
                                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tagihan sewa ini?');" class="inline">
                                        <input type="hidden" name="action" value="hapus">
                                        <input type="hidden" name="id_tagihan" value="<?= $tg['id_tagihan'] ?>">
                                        <button type="submit" class="btn-delete">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit Tagihan -->
<div id="modalEditTagihan" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
            <h3 class="font-bold text-slate-900 text-lg">Edit Tagihan Sewa</h3>
            <button onclick="closeModal('modalEditTagihan')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" id="edit_id_tagihan" name="id_tagihan">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tenant</label>
                <input type="text" id="edit_tenant_name" disabled class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-sm text-slate-600 font-semibold">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Periode Sewa *</label>
                    <input type="text" id="edit_periode" name="periode" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah (Rp) *</label>
                    <input type="number" id="edit_jumlah" name="jumlah_tagihan" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jatuh Tempo *</label>
                    <input type="date" id="edit_tempo" name="jatuh_tempo" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Tagihan</label>
                    <select id="edit_status" name="status" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                        <option value="Belum Dibayar">Belum Dibayar</option>
                        <option value="Menunggu Verifikasi">Menunggu Verifikasi</option>
                        <option value="Lunas">Lunas</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan</label>
                <input type="text" id="edit_keterangan" name="keterangan" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
            </div>
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalEditTagihan')" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-sm font-semibold">Batal</button>
                <button type="submit" class="btn-primary-custom">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function editTagihan(data) {
    document.getElementById('edit_id_tagihan').value = data.id_tagihan;
    document.getElementById('edit_tenant_name').value = data.nama_tenant + ' (' + data.lokasi_stand + ')';
    document.getElementById('edit_periode').value = data.periode;
    document.getElementById('edit_jumlah').value = data.jumlah_tagihan;
    document.getElementById('edit_tempo').value = data.jatuh_tempo;
    document.getElementById('edit_status').value = data.status;
    document.getElementById('edit_keterangan').value = data.keterangan || '';
    openModal('modalEditTagihan');
}

function detailVerifikasi(data) {
    document.getElementById('verif_id_pembayaran').value = data.id_pembayaran;
    document.getElementById('verif_tenant').innerText = data.nama_tenant + ' (' + data.lokasi_stand + ')';
    document.getElementById('verif_pemilik').innerText = (data.nama_pemilik || '-') + (data.no_hp ? ' (' + data.no_hp + ')' : '');
    document.getElementById('verif_periode').innerText = data.periode;
    document.getElementById('verif_jumlah').innerText = 'Rp ' + Number(data.jumlah_bayar || data.jumlah_tagihan).toLocaleString('id-ID');
    document.getElementById('verif_metode').innerText = (data.metode_bayar || '-') + ' • ' + (data.tgl_bayar || '-');

    const aksiWrap = document.getElementById('verif_aksi_buttons');
    const catatanInput = document.getElementById('verif_catatan_input');
    if (data.status === 'Menunggu Verifikasi' || data.status_verifikasi === 'Menunggu Verifikasi') {
        aksiWrap.classList.remove('hidden');
        catatanInput.disabled = false;
        catatanInput.value = '';
    } else {
        aksiWrap.classList.add('hidden');
        catatanInput.disabled = true;
        catatanInput.value = data.catatan_bayar || 'Sudah diverifikasi';
    }

    document.getElementById('print_no_ref').innerText = 'No. Ref: SEWA-' + String(data.id_pembayaran).padStart(4, '0');
    document.getElementById('print_tgl_cetak').innerText = 'Dicetak: ' + new Date().toLocaleDateString('id-ID');
    document.getElementById('print_tenant').innerText = data.nama_tenant + ' (' + data.lokasi_stand + ')';
    document.getElementById('print_pemilik').innerText = (data.nama_pemilik || '-') + (data.no_hp ? ' • ' + data.no_hp : '');
    document.getElementById('print_periode').innerText = data.periode;
    document.getElementById('print_jatuh_tempo').innerText = data.jatuh_tempo || '-';
    document.getElementById('print_tagihan').innerText = 'Rp ' + Number(data.jumlah_tagihan).toLocaleString('id-ID');
    document.getElementById('print_jumlah').innerText = 'Rp ' + Number(data.jumlah_bayar || data.jumlah_tagihan).toLocaleString('id-ID');
    document.getElementById('print_metode').innerText = (data.metode_bayar || '-') + ' (' + (data.tgl_bayar || '-') + ')';
    document.getElementById('print_status').innerText = data.status_verifikasi || data.status;
    document.getElementById('print_catatan').innerText = data.catatan_bayar || '-';

    const preview = document.getElementById('verif_bukti_preview');
    if (data.bukti_bayar) {
        preview.innerHTML = `<a href="<?= $baseUrl ?>/assets/img/uploads/sewa/${data.bukti_bayar}" target="_blank" class="text-xs text-blue-600 hover:underline flex items-center gap-1 font-semibold p-3"><i class="fa-solid fa-paperclip"></i> Lihat File Bukti Transfer (${data.bukti_bayar})</a>`;
    } else {
        preview.innerHTML = `<span class="text-xs text-slate-400 py-3 block">Tenant melampirkan konfirmasi pembayaran langsung (Slip fisik/Manual).</span>`;
    }

    openModal('modalVerifikasi');
}
</script>

<!-- Modal Detail & Verifikasi Pembayaran Sewa -->
<div id="modalVerifikasi" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
            <h3 class="font-bold text-slate-900 text-lg">Detail Verifikasi Pembayaran Sewa</h3>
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
                    <span class="text-slate-500 text-xs">Metode &amp; Tanggal:</span>
                    <span id="verif_metode" class="text-slate-600"></span>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Bukti Pembayaran / Transfer:</label>
                <div class="p-3 bg-slate-100 rounded-xl text-center border border-dashed border-slate-300">
                    <div id="verif_bukti_preview" class="max-h-48 overflow-hidden rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-file-invoice text-slate-400 text-4xl py-6"></i>
                    </div>
                </div>
            </div>

            <form method="POST" action="" class="space-y-3 pt-2">
                <input type="hidden" id="verif_id_pembayaran" name="id_pembayaran">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Verifikator</label>
                    <input type="text" id="verif_catatan_input" name="catatan" placeholder="Contoh: Bukti transfer valid & dana telah masuk kas UTM" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="printSection('printableVerifikasiSewa')" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-semibold rounded-xl transition flex items-center gap-1.5">
                        <i class="fa-solid fa-print"></i>
                        <span>Cetak Laporan</span>
                    </button>
                    <div id="verif_aksi_buttons" class="flex items-center gap-2">
                        <button type="submit" name="action" value="tolak" onclick="return confirm('Apakah Anda yakin ingin menolak pembayaran ini?')" class="px-4 py-2.5 bg-red-50 hover:bg-red-100 text-red-700 text-sm font-semibold rounded-xl transition">
                            <i class="fa-solid fa-xmark mr-1"></i> Tolak
                        </button>
                        <button type="submit" name="action" value="setujui" onclick="return confirm('Apakah Anda yakin ingin menyetujui pembayaran ini?')" class="btn-primary-custom">
                            <i class="fa-solid fa-check mr-1"></i> Setujui &amp; Lunas
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Dokumen Cetak Laporan Tagihan & Verifikasi Sewa -->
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
            <tr class="border-b border-slate-200"><td class="py-2.5 px-4 bg-slate-50 font-semibold w-1/3">Nama Tenant / Stand</td><td class="py-2.5 px-4 font-bold" id="print_tenant"></td></tr>
            <tr class="border-b border-slate-200"><td class="py-2.5 px-4 bg-slate-50 font-semibold">Penanggung Jawab</td><td class="py-2.5 px-4" id="print_pemilik"></td></tr>
            <tr class="border-b border-slate-200"><td class="py-2.5 px-4 bg-slate-50 font-semibold">Periode Tagihan</td><td class="py-2.5 px-4 font-semibold" id="print_periode"></td></tr>
            <tr class="border-b border-slate-200"><td class="py-2.5 px-4 bg-slate-50 font-semibold">Jatuh Tempo</td><td class="py-2.5 px-4" id="print_jatuh_tempo"></td></tr>
            <tr class="border-b border-slate-200"><td class="py-2.5 px-4 bg-slate-50 font-semibold">Nominal Tagihan</td><td class="py-2.5 px-4 font-mono" id="print_tagihan"></td></tr>
            <tr class="border-b border-slate-200"><td class="py-2.5 px-4 bg-slate-50 font-semibold">Jumlah Dibayar</td><td class="py-2.5 px-4 font-bold font-mono text-[#13325b]" id="print_jumlah"></td></tr>
            <tr class="border-b border-slate-200"><td class="py-2.5 px-4 bg-slate-50 font-semibold">Metode &amp; Tgl Bayar</td><td class="py-2.5 px-4" id="print_metode"></td></tr>
            <tr class="border-b border-slate-200"><td class="py-2.5 px-4 bg-slate-50 font-semibold">Status Verifikasi</td><td class="py-2.5 px-4 font-bold" id="print_status"></td></tr>
            <tr><td class="py-2.5 px-4 bg-slate-50 font-semibold">Catatan</td><td class="py-2.5 px-4" id="print_catatan"></td></tr>
        </tbody>
    </table>

    <div class="flex justify-end mt-10 text-xs text-center">
        <div class="w-48">
            <p class="mb-14">Mengetahui,<br><strong>Admin Pengelola Food Court UTM</strong></p>
            <p class="border-t border-slate-400 pt-1 font-semibold"><?= htmlspecialchars($currentUser['nama'] ?? 'Admin Pusat') ?></p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
