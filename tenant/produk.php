<?php
/**
 * Kelola Produk & Menu Tenant
 * Sesuai Desain Mockup Bab 3.5.11
 */

require_once __DIR__ . '/../includes/auth.php';
requireTenant();

$pageTitle = 'Produk & Menu';
$pdo = getDBConnection();
$currentTenant = getCurrentTenant();
$tenantId = $currentTenant['id_tenant'] ?? 0;

// Handle CRUD
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $nama_produk = trim($_POST['nama_produk'] ?? '');
        $id_kategori = (int)($_POST['id_kategori'] ?? 1);
        $harga = (float)($_POST['harga'] ?? 0);
        $status_menu = $_POST['status_menu'] ?? 'Tersedia';

        // Handle foto upload jika ada
        $fotoName = null;
        if (!empty($_FILES['foto']['name'])) {
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $fotoName = 'prod_' . time() . '_' . rand(100, 999) . '.' . $ext;
                $target = __DIR__ . '/../assets/img/uploads/products/' . $fotoName;
                move_uploaded_file($_FILES['foto']['tmp_name'], $target);
            }
        }

        if (!empty($nama_produk) && $harga > 0) {
            try {
                $stmt = $pdo->prepare("INSERT INTO produk (id_tenant, id_kategori, nama_produk, harga, foto, status_menu) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$tenantId, $id_kategori, $nama_produk, $harga, $fotoName, $status_menu]);
                setFlash('success', "Menu {$nama_produk} berhasil ditambahkan.");
            } catch (Exception $e) {
                setFlash('danger', 'Gagal menambahkan produk: ' . $e->getMessage());
            }
        } else {
            setFlash('danger', 'Nama produk dan harga wajib diisi.');
        }
        header("Location: " . getBaseUrl() . "/tenant/produk.php");
        exit;
    }

    if ($action === 'edit') {
        $id_produk = (int)($_POST['id_produk'] ?? 0);
        $nama_produk = trim($_POST['nama_produk'] ?? '');
        $id_kategori = (int)($_POST['id_kategori'] ?? 1);
        $harga = (float)($_POST['harga'] ?? 0);
        $status_menu = $_POST['status_menu'] ?? 'Tersedia';

        try {
            $stmtCek = $pdo->prepare("SELECT foto FROM produk WHERE id_produk = ? AND id_tenant = ?");
            $stmtCek->execute([$id_produk, $tenantId]);
            $oldProd = $stmtCek->fetch();

            if ($oldProd) {
                $fotoName = $oldProd['foto'];
                if (!empty($_FILES['foto']['name'])) {
                    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                        $fotoName = 'prod_' . time() . '_' . rand(100, 999) . '.' . $ext;
                        $target = __DIR__ . '/../assets/img/uploads/products/' . $fotoName;
                        move_uploaded_file($_FILES['foto']['tmp_name'], $target);
                    }
                }

                $stmtUp = $pdo->prepare("UPDATE produk SET nama_produk = ?, id_kategori = ?, harga = ?, foto = ?, status_menu = ? WHERE id_produk = ? AND id_tenant = ?");
                $stmtUp->execute([$nama_produk, $id_kategori, $harga, $fotoName, $status_menu, $id_produk, $tenantId]);
                setFlash('success', "Menu {$nama_produk} berhasil diperbarui.");
            }
        } catch (Exception $e) {
            setFlash('danger', 'Gagal memperbarui produk: ' . $e->getMessage());
        }
        header("Location: " . getBaseUrl() . "/tenant/produk.php");
        exit;
    }

    if ($action === 'hapus') {
        $id_produk = (int)($_POST['id_produk'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM produk WHERE id_produk = ? AND id_tenant = ?");
            $stmt->execute([$id_produk, $tenantId]);
            setFlash('success', 'Produk berhasil dihapus dari daftar menu.');
        } catch (Exception $e) {
            setFlash('danger', 'Gagal menghapus produk: ' . $e->getMessage());
        }
        header("Location: " . getBaseUrl() . "/tenant/produk.php");
        exit;
    }
}

// Ambil kategori untuk dropdown
$kategoriList = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC")->fetchAll();

// Pencarian
$search = trim($_GET['search'] ?? '');
$sql = "
    SELECT p.*, k.nama_kategori 
    FROM produk p 
    JOIN kategori k ON p.id_kategori = k.id_kategori 
    WHERE p.id_tenant = :t
";
if (!empty($search)) {
    $sql .= " AND (p.nama_produk LIKE :q OR k.nama_kategori LIKE :q) ";
}
$sql .= " ORDER BY p.id_produk ASC";

$stmt = $pdo->prepare($sql);
if (!empty($search)) {
    $stmt->execute([':t' => $tenantId, ':q' => "%{$search}%"]);
} else {
    $stmt->execute([':t' => $tenantId]);
}
$produks = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Search Bar & Tambah Button (persis Bab 3.5.11) -->
<div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
    <form method="GET" class="w-full sm:w-80">
        <div class="relative">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari produk atau kategori..." class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b] shadow-sm">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3.5 text-slate-400 text-xs"></i>
            <?php if (!empty($search)): ?>
                <a href="<?= $baseUrl ?>/tenant/produk.php" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs font-bold">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <button onclick="openModal('modalTambahProduk')" class="w-full sm:w-auto btn-primary-custom">
        <i class="fa-solid fa-plus"></i>
        <span>Tambah Produk</span>
    </button>
</div>

<!-- Grid Cards Produk & Menu (persis Bab 3.5.11) -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
    <?php if (empty($produks)): ?>
        <div class="col-span-full custom-card py-16 px-6 text-center text-slate-400">
            <div class="w-16 h-16 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-box-open text-3xl text-slate-300"></i>
            </div>
            <p class="text-base font-semibold text-slate-700">Belum ada produk yang ditemukan.</p>
            <p class="text-xs text-slate-400 mt-1">Gunakan tombol "+ Tambah Produk" di atas untuk menambahkan menu baru.</p>
        </div>
    <?php else: ?>
        <?php foreach ($produks as $p): ?>
            <div class="custom-card overflow-hidden hover:shadow-md transition flex flex-col justify-between">
                <!-- Foto / Icon Placeholder Banner -->
                <div class="h-36 bg-slate-100 flex items-center justify-center border-b border-slate-100 relative overflow-hidden">
                    <?php if ($p['foto'] && file_exists(__DIR__ . '/../assets/img/uploads/products/' . $p['foto'])): ?>
                        <img src="<?= $baseUrl ?>/assets/img/uploads/products/<?= htmlspecialchars($p['foto']) ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="text-4xl">
                            <?php if (strtolower($p['nama_kategori']) === 'minuman'): ?>
                                🧋
                            <?php elseif (strpos(strtolower($p['nama_produk']), 'mie') !== false): ?>
                                🍜
                            <?php elseif (strpos(strtolower($p['nama_produk']), 'kopi') !== false): ?>
                                ☕
                            <?php else: ?>
                                🍛
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Detail Body -->
                <div class="p-5 flex-1 flex flex-col justify-between">
                    <div>
                        <h4 class="font-bold text-slate-900 text-base mb-1"><?= htmlspecialchars($p['nama_produk']) ?></h4>
                        <div class="flex items-center gap-2 mb-3">
                            <span class="text-xs text-slate-500 font-medium"><?= htmlspecialchars($p['nama_kategori']) ?></span>
                            <span class="text-slate-300">&bull;</span>
                            <span class="badge-status <?= strtolower($p['status_menu']) === 'tersedia' ? 'tersedia' : 'habis' ?>">
                                <?= htmlspecialchars($p['status_menu']) ?>
                            </span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <span class="font-extrabold text-base text-[#13325b]"><?= formatRupiah($p['harga']) ?></span>
                        <div class="inline-flex items-center gap-2">
                            <button onclick="editProduk(<?= htmlspecialchars(json_encode($p)) ?>)" class="btn-edit">
                                Edit
                            </button>
                            <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus produk <?= htmlspecialchars($p['nama_produk']) ?>?');" class="inline">
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id_produk" value="<?= $p['id_produk'] ?>">
                                <button type="submit" class="btn-delete">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal Tambah Produk -->
<div id="modalTambahProduk" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
            <h3 class="font-bold text-slate-900 text-lg">Tambah Menu / Produk Baru</h3>
            <button onclick="closeModal('modalTambahProduk')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="action" value="tambah">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Produk / Makanan *</label>
                <input type="text" name="nama_produk" required placeholder="Contoh: Nasi Bebek Madura" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                    <select name="id_kategori" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                        <?php foreach ($kategoriList as $k): ?>
                            <option value="<?= $k['id_kategori'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Harga (Rp) *</label>
                    <input type="number" name="harga" required placeholder="15000" min="500" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Ketersediaan</label>
                <select name="status_menu" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                    <option value="Tersedia">Tersedia</option>
                    <option value="Habis">Habis</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Menu (Opsional)</label>
                <input type="file" name="foto" accept="image/*" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
            </div>
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalTambahProduk')" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-sm font-semibold">Batal</button>
                <button type="submit" class="btn-primary-custom">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Produk -->
<div id="modalEditProduk" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
            <h3 class="font-bold text-slate-900 text-lg">Edit Menu / Produk</h3>
            <button onclick="closeModal('modalEditProduk')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" id="edit_id_produk" name="id_produk">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Produk / Makanan *</label>
                <input type="text" id="edit_nama_produk" name="nama_produk" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                    <select id="edit_id_kategori" name="id_kategori" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                        <?php foreach ($kategoriList as $k): ?>
                            <option value="<?= $k['id_kategori'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Harga (Rp) *</label>
                    <input type="number" id="edit_harga" name="harga" required min="500" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Ketersediaan</label>
                <select id="edit_status_menu" name="status_menu" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                    <option value="Tersedia">Tersedia</option>
                    <option value="Habis">Habis</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ganti Foto Menu (Opsional)</label>
                <input type="file" name="foto" accept="image/*" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
            </div>
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalEditProduk')" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-sm font-semibold">Batal</button>
                <button type="submit" class="btn-primary-custom">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function editProduk(data) {
    document.getElementById('edit_id_produk').value = data.id_produk;
    document.getElementById('edit_nama_produk').value = data.nama_produk;
    document.getElementById('edit_id_kategori').value = data.id_kategori;
    document.getElementById('edit_harga').value = data.harga;
    document.getElementById('edit_status_menu').value = data.status_menu;
    openModal('modalEditProduk');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
