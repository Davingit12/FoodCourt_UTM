<?php
/**
 * Pembayaran Sewa Tenant
 * Sesuai Desain Mockup Bab 3.5.14
 */

require_once __DIR__ . '/../includes/auth.php';
requireTenant();

$pageTitle = 'Pembayaran Sewa';
$pdo = getDBConnection();
$currentTenant = getCurrentTenant();
$tenantId = $currentTenant['id_tenant'] ?? 0;

// Handle Submit Pembayaran
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $id_tagihan = (int)($_POST['id_tagihan'] ?? 0);
    $jumlah_bayar = (float)($_POST['jumlah_bayar'] ?? 0);
    $metode_bayar = trim($_POST['metode_bayar'] ?? 'Transfer');
    $catatan = trim($_POST['catatan'] ?? '');

    // 1. Validasi Kepemilikan Tagihan SEBELUM memproses apapun
    $stmtCheck = $pdo->prepare("SELECT * FROM tagihan_sewa WHERE id_tagihan = ? AND id_tenant = ?");
    $stmtCheck->execute([$id_tagihan, $tenantId]);
    $tagihan = $stmtCheck->fetch();

    if (!$tagihan) {
        setFlash('danger', 'Tagihan tidak valid atau bukan milik stand Anda.');
        header("Location: " . getBaseUrl() . "/tenant/sewa.php");
        exit;
    }

    if ($tagihan['status'] === 'Lunas') {
        setFlash('warning', 'Tagihan untuk periode ' . htmlspecialchars($tagihan['periode']) . ' sudah LUNAS.');
        header("Location: " . getBaseUrl() . "/tenant/sewa.php");
        exit;
    }

    if ($jumlah_bayar <= 0) {
        setFlash('danger', 'Nominal jumlah pembayaran harus lebih besar dari 0.');
        header("Location: " . getBaseUrl() . "/tenant/sewa.php");
        exit;
    }

    // 2. Validasi Ketat Upload Bukti Pembayaran
    $buktiName = null;
    if (isset($_FILES['bukti_bayar']) && $_FILES['bukti_bayar']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['bukti_bayar'];

        // Cek status error upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            setFlash('danger', 'Terjadi kesalahan saat mengunggah file bukti pembayaran (Kode Error: ' . $file['error'] . ').');
            header("Location: " . getBaseUrl() . "/tenant/sewa.php");
            exit;
        }

        // Batasi ukuran file (maksimal 5 MB)
        $maxSizeBytes = 5 * 1024 * 1024;
        if ($file['size'] > $maxSizeBytes) {
            setFlash('danger', 'Ukuran file bukti pembayaran terlalu besar (Maksimal 5 MB).');
            header("Location: " . getBaseUrl() . "/tenant/sewa.php");
            exit;
        }

        // Validasi ekstensi file
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
        if (!in_array($ext, $allowedExts)) {
            setFlash('danger', 'Format file bukti tidak valid. Hanya diperbolehkan file gambar (JPG, JPEG, PNG) atau PDF.');
            header("Location: " . getBaseUrl() . "/tenant/sewa.php");
            exit;
        }

        // Validasi MIME type sebenarnya
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimes = ['image/jpeg', 'image/png', 'application/pdf'];
        if (!in_array($mimeType, $allowedMimes)) {
            setFlash('danger', 'Konten file bukti pembayaran tidak valid atau tidak sesuai dengan format yang diizinkan.');
            header("Location: " . getBaseUrl() . "/tenant/sewa.php");
            exit;
        }

        // Pastikan folder tujuan tersedia
        $uploadDir = __DIR__ . '/../assets/img/uploads/sewa/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Buat nama file unik dan aman
        $buktiName = 'sewa_' . $tenantId . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = $uploadDir . $buktiName;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            setFlash('danger', 'Gagal menyimpan file bukti pembayaran ke server.');
            header("Location: " . getBaseUrl() . "/tenant/sewa.php");
            exit;
        }
    }

    // 3. Simpan Pembayaran Sewa dan Perbarui Status Tagihan
    try {
        $pdo->beginTransaction();

        $now = date('Y-m-d H:i:s');
        $stmtBayar = $pdo->prepare("
            INSERT INTO pembayaran_sewa (id_tagihan, tgl_bayar, jumlah_bayar, metode_bayar, bukti_bayar, status_verifikasi, catatan) 
            VALUES (?, ?, ?, ?, ?, 'Menunggu Verifikasi', ?)
        ");
        $stmtBayar->execute([$id_tagihan, $now, $jumlah_bayar, $metode_bayar, $buktiName, $catatan]);

        // Update status tagihan ke Menunggu Verifikasi
        $stmtUp = $pdo->prepare("UPDATE tagihan_sewa SET status = 'Menunggu Verifikasi' WHERE id_tagihan = ? AND id_tenant = ?");
        $stmtUp->execute([$id_tagihan, $tenantId]);

        $pdo->commit();
        setFlash('success', 'Pembayaran sewa periode ' . htmlspecialchars($tagihan['periode']) . ' berhasil dikirim! Menunggu verifikasi oleh Admin Pusat.');
    } catch (Exception $e) {
        $pdo->rollBack();
        // Hapus file yang sempat diupload jika transaksi DB gagal
        if ($buktiName && file_exists(__DIR__ . '/../assets/img/uploads/sewa/' . $buktiName)) {
            @unlink(__DIR__ . '/../assets/img/uploads/sewa/' . $buktiName);
        }
        setFlash('danger', 'Gagal memproses pembayaran: ' . $e->getMessage());
    }

    header("Location: " . getBaseUrl() . "/tenant/sewa.php");
    exit;
}

// Ambil tagihan yang belum lunas dan sudah masuk waktu bayar (<= 30 hari sebelum jatuh tempo atau sedang menunggu verifikasi)
$limitShowDate = date('Y-m-d', strtotime('+30 days'));
$stmtTagihan = $pdo->prepare("
    SELECT * FROM tagihan_sewa 
    WHERE id_tenant = ? AND status != 'Lunas' AND (status = 'Menunggu Verifikasi' OR jatuh_tempo <= ?)
    ORDER BY jatuh_tempo ASC
");
$stmtTagihan->execute([$tenantId, $limitShowDate]);
$tagihanAktif = $stmtTagihan->fetchAll();

// Ambil status pembayaran sewa terakhir jika sedang menunggu verifikasi
$stmtPending = $pdo->prepare("
    SELECT ps.*, ts.periode 
    FROM pembayaran_sewa ps
    JOIN tagihan_sewa ts ON ps.id_tagihan = ts.id_tagihan
    WHERE ts.id_tenant = ? AND ps.status_verifikasi = 'Menunggu Verifikasi'
    ORDER BY ps.id_pembayaran DESC
");
$stmtPending->execute([$tenantId]);
$pembayaranPending = $stmtPending->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<?php if (($currentTenant['status'] ?? '') === 'Menunggu'): ?>
    <div class="mb-6 p-5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 flex items-start gap-3.5 shadow-sm">
        <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-lock text-lg"></i>
        </div>
        <div>
            <h4 class="font-bold text-sm">Akun Stand Belum Aktif (Menunggu Pembayaran Sewa Pertama)</h4>
            <p class="text-xs text-amber-800 mt-1 leading-relaxed">
                Silakan pilih tagihan sewa pertama Anda di bawah ini, lakukan transfer, dan unggah bukti pembayarannya.
                Menu <strong>Dashboard, Kasir, Produk &amp; Menu, dan Laporan</strong> akan otomatis aktif setelah pembayaran divalidasi oleh Admin Pusat.
            </p>
        </div>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Kolom Kiri: Form Pembayaran (7 Kolom) -->
    <div class="lg:col-span-7 space-y-6">
        <div class="custom-card p-6">
            <div class="pb-4 border-b border-slate-100 mb-5">
                <h3 class="font-bold text-slate-900 text-lg">Kirim Pembayaran Sewa</h3>
                <p class="text-xs text-slate-400 mt-0.5">Pilih tagihan sewa stand Anda dan unggah bukti transfer.</p>
            </div>

            <?php if (empty($tagihanAktif)): ?>
                <div class="p-6 bg-emerald-50 border border-emerald-200 rounded-2xl text-center text-emerald-800">
                    <i class="fa-solid fa-circle-check text-3xl mb-2 text-emerald-600"></i>
                    <h4 class="font-bold text-base">Seluruh Tagihan Sewa Telah Lunas!</h4>
                    <p class="text-xs text-emerald-700 mt-1">Tidak ada tagihan tertunggak untuk stand <?= htmlspecialchars($currentTenant['nama_tenant'] ?? '') ?>.</p>
                </div>
            <?php else: ?>
                <form method="POST" action="" enctype="multipart/form-data" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Tagihan Sewa *</label>
                        <select name="id_tagihan" id="selectTagihan" onchange="updateNominalTagihan()" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b] bg-white">
                            <option value="">-- Pilih Periode Tagihan --</option>
                            <?php foreach ($tagihanAktif as $tg): ?>
                                <option value="<?= $tg['id_tagihan'] ?>" data-jumlah="<?= $tg['jumlah_tagihan'] ?>" data-status="<?= $tg['status'] ?>">
                                    Periode <?= htmlspecialchars($tg['periode']) ?> - <?= formatRupiah($tg['jumlah_tagihan']) ?> (<?= htmlspecialchars($tg['status']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jumlah Pembayaran (Rp) *</label>
                            <input type="number" name="jumlah_bayar" id="inputJumlahBayar" required min="1000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b] font-bold text-slate-900">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Metode Pembayaran</label>
                            <select name="metode_bayar" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b] bg-white">
                                <option value="Transfer BSI (Bank Syariah Indonesia)">Transfer BSI (Bank Syariah Indonesia)</option>
                                <option value="Transfer Bank Mandiri">Transfer Bank Mandiri</option>
                                <option value="Transfer BRI">Transfer BRI</option>
                                <option value="Tunai ke Pengelola">Tunai ke Pengelola Pusat</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Unggah Bukti Transfer / Resi (JPG/PNG/PDF)</label>
                        <input type="file" name="bukti_bayar" accept="image/*,.pdf" class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan / Keterangan</label>
                        <input type="text" name="catatan" placeholder="Contoh: Pembayaran sewa via BSI a.n. Siti Aminah" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                    </div>

                    <div class="pt-3">
                        <button type="submit" class="btn-primary-custom w-full justify-center py-3">
                            <i class="fa-solid fa-paper-plane"></i>
                            <span>Kirim Pembayaran Sewa</span>
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Kolom Kanan: Rekening Resmi UTM & Status Menunggu (5 Kolom) -->
    <div class="lg:col-span-5 space-y-6">
        <!-- Info Rekening Resmi Pengelola UTM -->
        <div class="custom-card p-6 bg-gradient-to-br from-white to-slate-50">
            <h4 class="font-bold text-slate-900 text-sm mb-1 flex items-center gap-2">
                <i class="fa-solid fa-building-columns text-amber-500"></i>
                <span>Rekening Resmi Food Court UTM</span>
            </h4>
            <p class="text-xs text-slate-400 mb-4">Silakan transfer sewa stand ke nomor rekening berikut:</p>

            <div class="space-y-3 text-xs">
                <div class="p-3 bg-white rounded-xl border border-slate-200 flex items-center justify-between">
                    <div>
                        <p class="font-bold text-slate-800">Bank Syariah Indonesia (BSI)</p>
                        <p class="font-mono text-slate-600 mt-0.5">7123-4567-890</p>
                        <p class="text-[10px] text-slate-400">a.n. Rekening Pengelola Food Court UTM</p>
                    </div>
                    <span class="px-2 py-1 bg-emerald-100 text-emerald-800 text-[10px] font-bold rounded">Utama</span>
                </div>

                <div class="p-3 bg-white rounded-xl border border-slate-200 flex items-center justify-between">
                    <div>
                        <p class="font-bold text-slate-800">Bank Mandiri</p>
                        <p class="font-mono text-slate-600 mt-0.5">140-00-1928374-1</p>
                        <p class="text-[10px] text-slate-400">a.n. Universitas Trunodjoyo Madura</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pembayaran Menunggu Verifikasi -->
        <?php if (!empty($pembayaranPending)): ?>
            <div class="custom-card p-6 border-amber-200 bg-amber-50/50">
                <h4 class="font-bold text-amber-900 text-sm mb-1 flex items-center gap-2">
                    <i class="fa-solid fa-clock text-amber-600"></i>
                    <span>Menunggu Verifikasi Admin</span>
                </h4>
                <p class="text-xs text-amber-700 mb-3">Pembayaran yang baru Anda ajukan sedang ditinjau.</p>

                <div class="space-y-2">
                    <?php foreach ($pembayaranPending as $pp): ?>
                        <div class="p-3 bg-white rounded-xl border border-amber-200 text-xs">
                            <div class="flex justify-between font-bold text-slate-800">
                                <span>Periode <?= htmlspecialchars($pp['periode']) ?></span>
                                <span class="text-[#13325b]"><?= formatRupiah($pp['jumlah_bayar']) ?></span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1">
                                <?= formatTanggalSingkat($pp['tgl_bayar']) ?> • <?= htmlspecialchars($pp['metode_bayar']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function updateNominalTagihan() {
    const sel = document.getElementById('selectTagihan');
    const opt = sel.options[sel.selectedIndex];
    const jumlah = opt.getAttribute('data-jumlah');
    if (jumlah) {
        document.getElementById('inputJumlahBayar').value = jumlah;
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
