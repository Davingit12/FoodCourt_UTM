<?php
/**
 * Profil Admin Food Court UTM
 * Sesuai Desain Mockup Bab 3.5.8
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Profil';
$pdo = getDBConnection();
$currentUser = getCurrentUser();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($nama) && !empty($username)) {
        // Cek username apakah dipakai orang lain
        $stmtCek = $pdo->prepare("SELECT id_user FROM users WHERE username = ? AND id_user != ?");
        $stmtCek->execute([$username, $currentUser['id_user']]);
        if ($stmtCek->fetch()) {
            setFlash('danger', 'Username sudah digunakan oleh akun lain.');
        } else {
            try {
                if (!empty($password)) {
                    $hashPass = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ?, username = ?, password = ? WHERE id_user = ?");
                    $stmt->execute([$nama, $email, $username, $hashPass, $currentUser['id_user']]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ?, username = ? WHERE id_user = ?");
                    $stmt->execute([$nama, $email, $username, $currentUser['id_user']]);
                }
                refreshUserData();
                setFlash('success', 'Profil admin berhasil diperbarui.');
            } catch (Exception $e) {
                setFlash('danger', 'Gagal memperbarui profil: ' . $e->getMessage());
            }
        }
    } else {
        setFlash('danger', 'Nama dan Username tidak boleh kosong.');
    }
    header("Location: " . getBaseUrl() . "/admin/profil.php");
    exit;
}

$currentUser = getCurrentUser();
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl">
    <div class="custom-card p-8">
        <div class="mb-6 pb-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-900 text-lg">Profil Pengguna</h3>
            <p class="text-xs text-slate-400 mt-0.5">Ubah informasi profil akun pengelola.</p>
        </div>

        <form method="POST" action="" class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap</label>
                    <input type="text" name="nama" value="<?= htmlspecialchars($currentUser['nama']) ?>" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Role Akses</label>
                    <input type="text" value="Administrator" disabled class="w-full px-4 py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-sm text-slate-500 font-medium">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email UTM</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>" placeholder="admin@utm.ac.id" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Username</label>
                    <input type="text" name="username" value="<?= htmlspecialchars($currentUser['username']) ?>" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Ganti Password (Opsional)</label>
                <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah password" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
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
