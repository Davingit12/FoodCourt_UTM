<?php
/**
 * Profil Tenant
 * Sesuai Desain Mockup Bab 3.5.16
 */

require_once __DIR__ . '/../includes/auth.php';
requireTenant();

$pageTitle = 'Profil';
$pdo = getDBConnection();
$currentUser = getCurrentUser();
$currentTenant = getCurrentTenant();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $nama_tenant = trim($_POST['nama'] ?? '');
    $nama_pemilik = trim($_POST['nama_pemilik'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($nama_tenant) && !empty($username)) {
        // Cek username
        $stmtCek = $pdo->prepare("SELECT id_user FROM users WHERE username = ? AND id_user != ?");
        $stmtCek->execute([$username, $currentUser['id_user']]);
        if ($stmtCek->fetch()) {
            setFlash('danger', 'Username sudah dipakai oleh pengguna lain.');
        } else {
            try {
                $pdo->beginTransaction();

                if (!empty($password)) {
                    $hashPass = password_hash($password, PASSWORD_BCRYPT);
                    $stmtUser = $pdo->prepare("UPDATE users SET nama = ?, email = ?, username = ?, password = ? WHERE id_user = ?");
                    $stmtUser->execute([$nama_tenant, $email, $username, $hashPass, $currentUser['id_user']]);
                } else {
                    $stmtUser = $pdo->prepare("UPDATE users SET nama = ?, email = ?, username = ? WHERE id_user = ?");
                    $stmtUser->execute([$nama_tenant, $email, $username, $currentUser['id_user']]);
                }

                $stmtTenant = $pdo->prepare("UPDATE tenant SET nama_tenant = ?, nama_pemilik = ?, no_hp = ? WHERE id_user = ?");
                $stmtTenant->execute([$nama_tenant, $nama_pemilik, $no_hp, $currentUser['id_user']]);

                $pdo->commit();
                refreshUserData();
                setFlash('success', 'Profil tenant berhasil diperbarui.');
            } catch (Exception $e) {
                $pdo->rollBack();
                setFlash('danger', 'Gagal memperbarui profil: ' . $e->getMessage());
            }
        }
    } else {
        setFlash('danger', 'Nama tenant dan username wajib diisi.');
    }
    header("Location: " . getBaseUrl() . "/tenant/profil.php");
    exit;
}

$currentUser = getCurrentUser();
$currentTenant = getCurrentTenant();
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl">
    <div class="custom-card p-8">
        <div class="mb-6 pb-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-900 text-lg">Profil Pengguna</h3>
            <p class="text-xs text-slate-400 mt-0.5">Ubah informasi profil akun tenant.</p>
        </div>

        <form method="POST" action="" class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Stand / Tenant *</label>
                    <input type="text" name="nama" value="<?= htmlspecialchars($currentTenant['nama_tenant'] ?? $currentUser['nama']) ?>" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Role Pengguna</label>
                    <input type="text" value="Tenant" disabled class="w-full px-4 py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-sm text-slate-500 font-medium">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Pemilik / Penanggung Jawab</label>
                    <input type="text" name="nama_pemilik" value="<?= htmlspecialchars($currentTenant['nama_pemilik'] ?? '') ?>" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor HP / WhatsApp</label>
                    <input type="text" name="no_hp" value="<?= htmlspecialchars($currentTenant['no_hp'] ?? '') ?>" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email UTM</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>" placeholder="tenant@utm.ac.id" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Username Login *</label>
                    <input type="text" name="username" value="<?= htmlspecialchars($currentUser['username']) ?>" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Lokasi Stand</label>
                    <input type="text" value="<?= htmlspecialchars($currentTenant['lokasi_stand'] ?? '-') ?>" disabled class="w-full px-4 py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-sm text-slate-500 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Ganti Password (Opsional)</label>
                    <input type="password" name="password" placeholder="Kosongkan jika tetap" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <button type="submit" class="btn-primary-custom px-6 py-3">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Profil</span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
