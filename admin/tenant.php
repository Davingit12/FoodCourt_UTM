<?php
/**
 * Kelola Data & Akun Tenant (Admin)
 * Sesuai Desain Mockup Bab 3.5.3
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Data Tenant';
$pdo = getDBConnection();

// Handle Actions (Tambah, Edit, Hapus)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $nama_tenant = trim($_POST['nama_tenant'] ?? '');
        $nama_pemilik = trim($_POST['nama_pemilik'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');
        $lokasi_stand = trim($_POST['lokasi_stand'] ?? '');
        $tarif_sewa = (float)($_POST['tarif_sewa'] ?? 12000000);
        // Tenant baru selalu berstatus Menunggu hingga pembayaran sewa pertama divalidasi admin
        $status = 'Menunggu';

        if (empty($nama_tenant) || empty($nama_pemilik) || empty($username) || empty($password)) {
            setFlash('danger', 'Semua kolom bertanda bintang wajib diisi.');
        } elseif ($tarif_sewa < 1000) {
            setFlash('danger', 'Tarif sewa tahunan minimal Rp 1.000.');
        } else {
            // Cek username
            $stmtCek = $pdo->prepare("SELECT id_user FROM users WHERE username = ?");
            $stmtCek->execute([$username]);
            if ($stmtCek->fetch()) {
                setFlash('danger', 'Username sudah digunakan, silakan pilih username lain.');
            } else {
                try {
                    $pdo->beginTransaction();
                    $hashPass = password_hash($password, PASSWORD_BCRYPT);
                    $stmtUser = $pdo->prepare("INSERT INTO users (nama, username, password, role, status, email) VALUES (?, ?, ?, 'tenant', 'aktif', ?)");
                    $email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $username)) . '@utm.ac.id';
                    $stmtUser->execute([$nama_tenant, $username, $hashPass, $email]);
                    $userId = $pdo->lastInsertId();

                    $stmtTenant = $pdo->prepare("INSERT INTO tenant (id_user, nama_tenant, nama_pemilik, no_hp, lokasi_stand, status) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmtTenant->execute([$userId, $nama_tenant, $nama_pemilik, $no_hp, $lokasi_stand, $status]);
                    $tenantIdNew = $pdo->lastInsertId();

                    // Otomatis buat 1 tagihan sewa tahunan (1 tahun)
                    $currentAdmin = getCurrentUser();
                    $adminId = $currentAdmin['id_user'] ?? null;
                    $tahunMulai = (int)date('Y');
                    $tahunSelesai = $tahunMulai + 1;
                    $periode = "Tahun {$tahunMulai} - {$tahunSelesai}";
                    $jatuhTempo = date('Y-m-d');
                    $ket = "Tagihan sewa tahunan ({$periode}) - Tahun Ke-1";

                    $stmtTagihan = $pdo->prepare("
                        INSERT INTO tagihan_sewa (id_tenant, id_admin, periode, jumlah_tagihan, jatuh_tempo, status, keterangan) 
                        VALUES (?, ?, ?, ?, ?, 'Belum Dibayar', ?)
                    ");
                    $stmtTagihan->execute([$tenantIdNew, $adminId, $periode, $tarif_sewa, $jatuhTempo, $ket]);

                    $pdo->commit();
                    setFlash('success', "Tenant {$nama_tenant} berhasil ditambahkan (Status: Menunggu Aktivasi) dan tagihan sewa 1 tahun ({$periode}) otomatis dibuat.");
                } catch (Exception $e) {
                    $pdo->rollBack();
                    setFlash('danger', 'Gagal menambahkan tenant: ' . $e->getMessage());
                }
            }
        }
        header("Location: " . getBaseUrl() . "/admin/tenant.php");
        exit;
    }

    if ($action === 'edit') {
        $id_tenant = (int)($_POST['id_tenant'] ?? 0);
        $nama_tenant = trim($_POST['nama_tenant'] ?? '');
        $nama_pemilik = trim($_POST['nama_pemilik'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');
        $lokasi_stand = trim($_POST['lokasi_stand'] ?? '');
        $status = $_POST['status'] ?? 'Aktif';
        $password = trim($_POST['password'] ?? '');

        try {
            $stmtGet = $pdo->prepare("SELECT id_user FROM tenant WHERE id_tenant = ?");
            $stmtGet->execute([$id_tenant]);
            $tenant = $stmtGet->fetch();

            if ($tenant) {
                $pdo->beginTransaction();
                $stmtUp = $pdo->prepare("UPDATE tenant SET nama_tenant = ?, nama_pemilik = ?, no_hp = ?, lokasi_stand = ?, status = ? WHERE id_tenant = ?");
                $stmtUp->execute([$nama_tenant, $nama_pemilik, $no_hp, $lokasi_stand, $status, $id_tenant]);

                $stmtUpUser = $pdo->prepare("UPDATE users SET nama = ?, status = ? WHERE id_user = ?");
                $statusUser = ($status === 'Aktif') ? 'aktif' : 'nonaktif';
                $stmtUpUser->execute([$nama_tenant, $statusUser, $tenant['id_user']]);

                if (!empty($password)) {
                    $hashPass = password_hash($password, PASSWORD_BCRYPT);
                    $stmtPass = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
                    $stmtPass->execute([$hashPass, $tenant['id_user']]);
                }

                $pdo->commit();
                setFlash('success', "Data tenant {$nama_tenant} berhasil diperbarui.");
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlash('danger', 'Gagal mengupdate tenant: ' . $e->getMessage());
        }
        header("Location: " . getBaseUrl() . "/admin/tenant.php");
        exit;
    }

    if ($action === 'hapus') {
        $id_tenant = (int)($_POST['id_tenant'] ?? 0);
        try {
            $stmtGet = $pdo->prepare("SELECT id_user FROM tenant WHERE id_tenant = ?");
            $stmtGet->execute([$id_tenant]);
            $tenant = $stmtGet->fetch();
            if ($tenant) {
                $stmtDel = $pdo->prepare("DELETE FROM users WHERE id_user = ?");
                $stmtDel->execute([$tenant['id_user']]);
                setFlash('success', 'Data tenant dan akun terkait berhasil dihapus.');
            }
        } catch (Exception $e) {
            setFlash('danger', 'Gagal menghapus tenant: ' . $e->getMessage());
        }
        header("Location: " . getBaseUrl() . "/admin/tenant.php");
        exit;
    }
}

// Sinkronkan status tenant yang tagihannya sudah Lunas agar otomatis Aktif
$pdo->exec("
    UPDATE tenant SET status = 'Aktif' 
    WHERE status = 'Menunggu' 
      AND id_tenant IN (SELECT DISTINCT id_tenant FROM tagihan_sewa WHERE status = 'Lunas')
");

// Pencarian
$search = trim($_GET['search'] ?? '');
if (!empty($search)) {
    $stmt = $pdo->prepare("
        SELECT t.*, u.username, u.email 
        FROM tenant t 
        JOIN users u ON t.id_user = u.id_user 
        WHERE t.nama_tenant LIKE ? OR t.nama_pemilik LIKE ? OR u.username LIKE ? 
        ORDER BY t.id_tenant ASC
    ");
    $term = "%{$search}%";
    $stmt->execute([$term, $term, $term]);
    $tenants = $stmt->fetchAll();
} else {
    $stmt = $pdo->query("
        SELECT t.*, u.username, u.email 
        FROM tenant t 
        JOIN users u ON t.id_user = u.id_user 
        ORDER BY t.id_tenant ASC
    ");
    $tenants = $stmt->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>

<!-- Search Bar & Tambah Button (persis Bab 3.5.3) -->
<div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
    <form method="GET" class="w-full sm:w-80">
        <div class="relative">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari tenant atau pemilik..." class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b] shadow-sm">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3.5 text-slate-400 text-xs"></i>
            <?php if (!empty($search)): ?>
                <a href="<?= $baseUrl ?>/admin/tenant.php" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs font-bold">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <button onclick="openModal('modalTambahTenant')" class="w-full sm:w-auto btn-primary-custom">
        <i class="fa-solid fa-plus"></i>
        <span>Tambah Tenant</span>
    </button>
</div>

<!-- Tabel Data Tenant (persis Bab 3.5.3) -->
<div class="custom-card overflow-hidden">
    <div class="p-6 border-b border-slate-100">
        <h3 class="font-bold text-slate-900 text-base">Data Tenant</h3>
        <p class="text-xs text-slate-400 mt-0.5">Tambah, ubah, atau hapus data tenant.</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-700">
            <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 font-bold border-b border-slate-200">
                <tr>
                    <th class="py-3.5 px-6">Nama Tenant</th>
                    <th class="py-3.5 px-6">Penanggung Jawab</th>
                    <th class="py-3.5 px-6">Username</th>
                    <th class="py-3.5 px-6">Telepon</th>
                    <th class="py-3.5 px-6">Lokasi Stand</th>
                    <th class="py-3.5 px-6 text-center">Status</th>
                    <th class="py-3.5 px-6 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($tenants)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-8 text-slate-400 text-sm">
                            Belum ada data tenant yang terdaftar.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tenants as $t): ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6 font-bold text-slate-900"><?= htmlspecialchars($t['nama_tenant']) ?></td>
                            <td class="py-4 px-6 text-slate-600"><?= htmlspecialchars($t['nama_pemilik']) ?></td>
                            <td class="py-4 px-6 font-mono text-xs text-slate-500"><?= htmlspecialchars($t['username']) ?></td>
                            <td class="py-4 px-6 text-slate-600"><?= htmlspecialchars($t['no_hp']) ?></td>
                            <td class="py-4 px-6 text-slate-600 font-medium"><?= htmlspecialchars($t['lokasi_stand']) ?></td>
                            <td class="py-4 px-6 text-center">
                                <?php
                                $statusClass = strtolower($t['status']) === 'aktif' ? 'aktif' : (strtolower($t['status']) === 'menunggu' ? 'menunggu' : 'nonaktif');
                                ?>
                                <span class="badge-status <?= $statusClass ?>"><?= htmlspecialchars($t['status']) ?></span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <div class="inline-flex items-center gap-2">
                                    <button onclick="editTenant(<?= htmlspecialchars(json_encode($t)) ?>)" class="btn-edit">
                                        Edit
                                    </button>
                                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tenant <?= htmlspecialchars($t['nama_tenant']) ?> beserta akunnya?');" class="inline">
                                        <input type="hidden" name="action" value="hapus">
                                        <input type="hidden" name="id_tenant" value="<?= $t['id_tenant'] ?>">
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

<!-- Modal Tambah Tenant -->
<div id="modalTambahTenant" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
            <h3 class="font-bold text-slate-900 text-lg">Tambah Tenant Baru</h3>
            <button onclick="closeModal('modalTambahTenant')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="action" value="tambah">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tenant / Stand *</label>
                <input type="text" name="nama_tenant" required placeholder="Contoh: Warung Madura Barokah" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pemilik / Penanggung Jawab *</label>
                <input type="text" name="nama_pemilik" required placeholder="Contoh: Achmad Fauzi" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Username Login *</label>
                    <input type="text" name="username" required placeholder="warungfauzi" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Password *</label>
                    <input type="password" name="password" required placeholder="Min 6 karakter" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon / WA</label>
                    <input type="text" name="no_hp" placeholder="08xxxxxxxxxx" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi Stand</label>
                    <input type="text" name="lokasi_stand" placeholder="Stand D-04" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tarif Sewa / Tahun (Rp) *</label>
                    <input type="number" name="tarif_sewa" required min="1000" value="12000000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Awal Akun</label>
                    <input type="text" value="Menunggu Pembayaran" disabled class="w-full px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-800">
                </div>
            </div>
            <p class="text-[11px] text-slate-500 bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                <i class="fa-solid fa-circle-info text-[#13325b] mr-1"></i>
                Sistem otomatis membuat <strong>tagihan sewa 1 tahun</strong>. Tagihan tahun berikutnya otomatis dibuat (+1 tahun) saat pembayaran disetujui Admin.
            </p>
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalTambahTenant')" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-sm font-semibold">Batal</button>
                <button type="submit" class="btn-primary-custom">Simpan Tenant</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Tenant -->
<div id="modalEditTenant" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
            <h3 class="font-bold text-slate-900 text-lg">Edit Data Tenant</h3>
            <button onclick="closeModal('modalEditTenant')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" id="edit_id_tenant" name="id_tenant">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tenant / Stand *</label>
                <input type="text" id="edit_nama_tenant" name="nama_tenant" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pemilik / Penanggung Jawab *</label>
                <input type="text" id="edit_nama_pemilik" name="nama_pemilik" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon / WA</label>
                    <input type="text" id="edit_no_hp" name="no_hp" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi Stand</label>
                    <input type="text" id="edit_lokasi_stand" name="lokasi_stand" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Operasional</label>
                    <select id="edit_status" name="status" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                        <option value="Aktif">Aktif</option>
                        <option value="Menunggu">Menunggu</option>
                        <option value="Nonaktif">Nonaktif</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ganti Password (Opsional)</label>
                    <input type="password" name="password" placeholder="Kosongkan jika tetap" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
            </div>
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalEditTenant')" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-sm font-semibold">Batal</button>
                <button type="submit" class="btn-primary-custom">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function editTenant(data) {
    document.getElementById('edit_id_tenant').value = data.id_tenant;
    document.getElementById('edit_nama_tenant').value = data.nama_tenant;
    document.getElementById('edit_nama_pemilik').value = data.nama_pemilik;
    document.getElementById('edit_no_hp').value = data.no_hp;
    document.getElementById('edit_lokasi_stand').value = data.lokasi_stand;
    document.getElementById('edit_status').value = data.status;
    openModal('modalEditTenant');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
