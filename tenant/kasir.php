<?php
/**
 * Kasir POS Tenant Food Court UTM
 * Sesuai Desain Mockup Bab 3.5.10
 */

require_once __DIR__ . '/../includes/auth.php';
requireTenant();

$pageTitle = 'Kasir';
$pdo = getDBConnection();
$currentTenant = getCurrentTenant();
$tenantId = $currentTenant['id_tenant'] ?? 0;

// Ambil daftar produk tenant yang berstatus "Tersedia"
$stmt = $pdo->prepare("
    SELECT p.*, k.nama_kategori 
    FROM produk p 
    JOIN kategori k ON p.id_kategori = k.id_kategori 
    WHERE p.id_tenant = ? AND p.status_menu = 'Tersedia' 
    ORDER BY k.nama_kategori ASC, p.nama_produk ASC
");
$stmt->execute([$tenantId]);
$produks = $stmt->fetchAll();

// Kategori untuk tab filter
$kategoriList = [];
foreach ($produks as $p) {
    if (!in_array($p['nama_kategori'], $kategoriList)) {
        $kategoriList[] = $p['nama_kategori'];
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Kolom Kiri: Menu Kasir (8 Kolom) -->
    <div class="lg:col-span-7 xl:col-span-8 space-y-4">
        <div class="custom-card p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
                <div>
                    <h3 class="font-bold text-slate-900 text-lg">Kasir Tenant</h3>
                    <p class="text-xs text-slate-400">Klik menu untuk menambahkan ke keranjang.</p>
                </div>

                <!-- Filter Kategori & Search -->
                <div class="flex items-center gap-2">
                    <div class="relative w-44">
                        <input type="text" id="menuSearch" onkeyup="filterMenu()" placeholder="Cari menu..." class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-1 focus:ring-[#13325b]">
                        <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2 text-slate-400 text-xs"></i>
                    </div>
                </div>
            </div>

            <!-- Tab Kategori -->
            <div class="flex items-center gap-2 overflow-x-auto pb-2 mb-4 scrollbar-none">
                <button type="button" onclick="filterCategory('all', this)" class="cat-pill active px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#13325b] text-white whitespace-nowrap transition">
                    Semua
                </button>
                <?php foreach ($kategoriList as $cat): ?>
                    <button type="button" onclick="filterCategory('<?= htmlspecialchars($cat) ?>', this)" class="cat-pill px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 whitespace-nowrap transition">
                        <?= htmlspecialchars($cat) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Grid Menu Cards (persis Bab 3.5.10) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-2 gap-4" id="menuContainer">
                <?php if (empty($produks)): ?>
                    <div class="col-span-2 py-12 text-center text-slate-400 text-sm">
                        <i class="fa-solid fa-bowl-food text-4xl mb-2 text-slate-300"></i>
                        <p>Belum ada produk yang aktif. Silakan tambahkan di menu <a href="produk.php" class="text-blue-600 underline">Produk & Menu</a>.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($produks as $p): ?>
                        <div class="menu-item border border-slate-200/80 rounded-2xl p-4 hover:border-slate-300 hover:shadow-md transition bg-white flex flex-col justify-between"
                             data-id="<?= $p['id_produk'] ?>"
                             data-name="<?= htmlspecialchars(strtolower($p['nama_produk'])) ?>"
                             data-category="<?= htmlspecialchars($p['nama_kategori']) ?>">
                            
                            <div class="flex items-center gap-3 mb-3">
                                <div class="w-14 h-14 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-2xl shrink-0 overflow-hidden">
                                    <?php if ($p['foto'] && file_exists(__DIR__ . '/../assets/img/uploads/products/' . $p['foto'])): ?>
                                        <img src="<?= $baseUrl ?>/assets/img/uploads/products/<?= htmlspecialchars($p['foto']) ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <?php if (strtolower($p['nama_kategori']) === 'minuman'): ?>
                                            🧋
                                        <?php elseif (strpos(strtolower($p['nama_produk']), 'mie') !== false): ?>
                                            🍜
                                        <?php elseif (strpos(strtolower($p['nama_produk']), 'kopi') !== false): ?>
                                            ☕
                                        <?php else: ?>
                                            🍛
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h4 class="font-bold text-slate-900 text-sm truncate"><?= htmlspecialchars($p['nama_produk']) ?></h4>
                                    <span class="text-xs text-slate-400 font-medium"><?= htmlspecialchars($p['nama_kategori']) ?></span>
                                    <p class="font-bold text-[#13325b] text-sm mt-0.5"><?= formatRupiah($p['harga']) ?></p>
                                </div>
                            </div>

                            <button type="button" onclick="addToCart(<?= $p['id_produk'] ?>, '<?= htmlspecialchars(addslashes($p['nama_produk'])) ?>', <?= $p['harga'] ?>)" class="w-full py-2 bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-xs rounded-xl border border-slate-200 hover:border-slate-300 transition flex items-center justify-center gap-1.5 shadow-2xs">
                                <i class="fa-solid fa-plus text-xs"></i>
                                <span>Tambahkan</span>
                            </button>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Keranjang Pesanan (persis Bab 3.5.10) -->
    <div class="lg:col-span-5 xl:col-span-4">
        <div class="custom-card p-6 sticky top-24">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Keranjang</h3>
                    <p class="text-xs text-slate-400">Pesanan saat ini</p>
                </div>
                <button type="button" onclick="clearCart()" class="text-xs text-slate-400 hover:text-red-600 transition font-medium">
                    <i class="fa-solid fa-trash-can mr-1"></i> Reset
                </button>
            </div>

            <!-- List Item Keranjang -->
            <div id="cartItemsContainer" class="space-y-3 min-h-[140px] max-h-72 overflow-y-auto pr-1">
                <div id="emptyCartNotice" class="text-center py-10 text-slate-400 text-xs">
                    <i class="fa-solid fa-cart-shopping text-2xl mb-2 text-slate-300"></i>
                    <p>Keranjang masih kosong.</p>
                    <p class="text-[11px] text-slate-400">Pilih menu di sisi kiri untuk memulai.</p>
                </div>
            </div>

            <!-- Ringkasan & Form Bayar -->
            <div class="pt-4 border-t border-slate-100 mt-4 space-y-4">
                <div class="flex items-center justify-between text-base">
                    <span class="font-semibold text-slate-700">Total</span>
                    <span id="cartTotalText" class="font-extrabold text-xl text-slate-900">Rp 0</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pembayaran</label>
                    <select id="metodeBayar" onchange="toggleMetode()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#13325b] bg-white">
                        <option value="Cash">Cash (Tunai)</option>
                        <option value="QRIS">QRIS</option>
                    </select>
                </div>

                <!-- Input Tunai (Khusus Cash) -->
                <div id="cashInputGroup" class="space-y-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Uang Tunai Diterima (Rp)</label>
                        <input type="number" id="nominalTunai" oninput="calculateKembalian()" placeholder="Contoh: 50000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#13325b]">
                    </div>
                    <div class="flex items-center justify-between text-xs text-slate-600 bg-slate-50 p-2.5 rounded-xl">
                        <span>Kembalian:</span>
                        <span id="kembalianText" class="font-bold text-slate-900 font-mono">Rp 0</span>
                    </div>
                </div>

                <!-- Foto Bukti Pembayaran QRIS (Kamera Langsung, tanpa barcode) -->
                <div id="qrisInputGroup" class="hidden p-3.5 bg-blue-50/80 border border-blue-200 rounded-xl text-xs space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-blue-900"><i class="fa-solid fa-camera mr-1"></i> Bukti Pembayaran QRIS</span>
                        <span class="text-[10px] bg-blue-200 text-blue-800 px-2 py-0.5 rounded font-semibold">Wajib Foto</span>
                    </div>
                    <p class="text-blue-700 text-[11px] leading-relaxed">Foto langsung bukti pembayaran QRIS dari ponsel pembeli menggunakan kamera.</p>
                    <button type="button" onclick="openQrisCamera()" class="w-full py-2.5 px-3 bg-[#13325b] hover:bg-[#0d2342] text-white rounded-xl font-semibold text-xs transition flex items-center justify-center gap-2 shadow-sm">
                        <i class="fa-solid fa-camera"></i>
                        <span id="btnCameraLabel">Buka Kamera &amp; Foto Bukti</span>
                    </button>
                    <div id="qrisPreviewWrapper" class="hidden pt-1 space-y-1.5">
                        <img id="qrisPreviewImg" src="" alt="Preview Bukti QRIS" class="w-full max-h-36 object-cover rounded-lg border border-blue-200">
                        <p class="text-[11px] text-emerald-700 font-semibold flex items-center gap-1">
                            <i class="fa-solid fa-circle-check"></i> Foto bukti siap dikirim
                        </p>
                    </div>
                </div>

                <!-- Nama Pemesan (Optional) -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Konsumen (Opsional)</label>
                    <input type="text" id="namaKonsumen" placeholder="Umum / Mahasiswa" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-1 focus:ring-[#13325b]">
                </div>

                <!-- Action Buttons (persis Bab 3.5.10) -->
                <div class="space-y-2 pt-2">
                    <button type="button" id="btnProses" onclick="submitOrder()" class="w-full py-3.5 px-4 bg-[#13325b] hover:bg-[#0d2342] text-white rounded-xl font-bold text-sm shadow-md hover:shadow-lg transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-check"></i>
                        <span>Proses Pembayaran</span>
                    </button>

                    <button type="button" onclick="clearCart()" class="w-full py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold text-xs transition">
                        Kosongkan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Struk Bukti Transaksi (Thermal Receipt) -->
<div id="modalStruk" class="fixed inset-0 bg-slate-900/70 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4 no-print">
            <h3 class="font-bold text-slate-900 text-base">Bukti Transaksi Selesai</h3>
            <button onclick="closeModal('modalStruk')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- Tampilan Struk Kasir Thermal -->
        <div id="thermalReceipt" class="thermal-receipt text-xs leading-relaxed">
            <div class="text-center pb-3 border-b border-dashed border-slate-400 mb-3">
                <img src="<?= $baseUrl ?>/assets/img/logo.png?v=<?= filemtime(__DIR__ . '/../assets/img/logo.png') ?>" alt="Logo Food Court UTM" class="w-20 h-20 mx-auto mb-2 object-contain">
                <h2 class="font-bold text-base tracking-wider uppercase"><?= htmlspecialchars($currentTenant['nama_tenant'] ?? 'Food Court UTM') ?></h2>
                <p class="text-[11px]">FOOD COURT UTM - <?= htmlspecialchars($currentTenant['lokasi_stand'] ?? '') ?></p>
                <p class="text-[10px] text-slate-600">Universitas Trunodjoyo Madura</p>
            </div>

            <!-- Nomor Antrian Harian -->
            <div class="text-center py-2 mb-3 border-b border-dashed border-slate-400">
                <p class="text-[10px] uppercase tracking-widest text-slate-600">Nomor Antrian</p>
                <div id="strukAntrian" class="text-3xl font-extrabold tracking-wider leading-tight">001</div>
            </div>

            <div class="space-y-1 mb-3 text-[11px]">
                <div class="flex justify-between">
                    <span>No. Struk:</span>
                    <span id="strukNo" class="font-bold"></span>
                </div>
                <div class="flex justify-between">
                    <span>Tanggal:</span>
                    <span id="strukTanggal"></span>
                </div>
                <div class="flex justify-between">
                    <span>Konsumen:</span>
                    <span id="strukKonsumen"></span>
                </div>
                <div class="flex justify-between">
                    <span>Metode:</span>
                    <span id="strukMetode" class="font-bold"></span>
                </div>
            </div>

            <div class="border-t border-b border-dashed border-slate-400 py-2 mb-2 space-y-1" id="strukItemsList">
                <!-- Diisi JS -->
            </div>

            <div class="space-y-1 text-[11px] pt-1">
                <div class="flex justify-between text-sm font-bold">
                    <span>TOTAL:</span>
                    <span id="strukTotal"></span>
                </div>
                <div class="flex justify-between" id="strukTunaiRow">
                    <span>Tunai:</span>
                    <span id="strukTunai"></span>
                </div>
                <div class="flex justify-between" id="strukKembaliRow">
                    <span>Kembali:</span>
                    <span id="strukKembali"></span>
                </div>
                <div class="flex justify-between hidden" id="strukRefQrisRow">
                    <span>Ref QRIS:</span>
                    <span id="strukRefQris" class="font-mono text-[10px]"></span>
                </div>
            </div>

            <div class="text-center pt-4 border-t border-dashed border-slate-400 mt-3 text-[10px] text-slate-600">
                <p>Terima kasih atas kunjungan Anda!</p>
                <p>Selamat menikmati hidangan kami 😊</p>
            </div>
        </div>

        <!-- Pilihan Ukuran Kertas Thermal & Tombol Cetak -->
        <div class="pt-4 space-y-2.5 no-print">
            <div class="flex items-center justify-between text-xs bg-slate-50 px-3 py-2 rounded-xl border border-slate-200">
                <span class="font-semibold text-slate-600"><i class="fa-solid fa-scroll mr-1 text-slate-400"></i> Ukuran Kertas Struk:</span>
                <select id="thermalPaperSize" onchange="updateThermalPreviewWidth()" class="bg-white border border-slate-200 rounded-lg px-2 py-1 text-xs font-bold text-slate-800 focus:outline-none">
                    <option value="58mm" selected>Thermal 58mm (Kantin)</option>
                    <option value="80mm">Thermal 80mm (Lebar)</option>
                </select>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" onclick="printSection('thermalReceipt')" class="flex-1 py-2.5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition">
                    <i class="fa-solid fa-print"></i>
                    <span>Cetak Struk</span>
                </button>
                <button type="button" onclick="closeModal('modalStruk')" class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition">
                    <span>Pesanan Baru</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Kamera Foto Bukti Pembayaran QRIS -->
<div id="modalKameraQris" class="fixed inset-0 bg-slate-900/75 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl relative">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <div>
                <h3 class="font-bold text-slate-900 text-base">Foto Bukti Pembayaran QRIS</h3>
                <p class="text-[11px] text-slate-400">Arahkan kamera ke layar bukti transfer pembeli</p>
            </div>
            <button type="button" onclick="closeQrisCamera()" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div class="relative bg-slate-900 rounded-xl overflow-hidden aspect-[4/3] mb-4 flex items-center justify-center">
            <video id="qrisCameraVideo" autoplay playsinline class="w-full h-full object-cover"></video>
            <img id="qrisCapturedImg" src="" alt="Hasil Foto" class="hidden w-full h-full object-cover">
            <canvas id="qrisCameraCanvas" class="hidden"></canvas>
            <div id="qrisCameraError" class="hidden p-4 text-center text-xs text-red-200"></div>
        </div>

        <div id="cameraControlsLive" class="flex items-center gap-2">
            <button type="button" onclick="captureQrisPhoto()" class="flex-1 py-3 bg-[#13325b] hover:bg-[#0d2342] text-white rounded-xl font-bold text-xs flex items-center justify-center gap-2 transition">
                <i class="fa-solid fa-camera"></i>
                <span>Ambil Foto</span>
            </button>
            <button type="button" onclick="closeQrisCamera()" class="px-4 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold text-xs transition">
                Batal
            </button>
        </div>

        <div id="cameraControlsConfirm" class="hidden flex items-center gap-2">
            <button type="button" onclick="retakeQrisPhoto()" class="flex-1 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold text-xs flex items-center justify-center gap-1.5 transition">
                <i class="fa-solid fa-rotate-left"></i>
                <span>Foto Ulang</span>
            </button>
            <button type="button" onclick="confirmCapturedQris()" class="flex-1 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs flex items-center justify-center gap-1.5 transition">
                <i class="fa-solid fa-check"></i>
                <span>Gunakan Foto</span>
            </button>
        </div>
    </div>
</div>

<script>
let cart = [];

function addToCart(id, name, price) {
    const existing = cart.find(item => item.id === id);
    if (existing) {
        existing.qty += 1;
    } else {
        cart.push({ id, name, price, qty: 1 });
    }
    renderCart();
}

function updateQty(id, delta) {
    const item = cart.find(i => i.id === id);
    if (!item) return;
    item.qty += delta;
    if (item.qty <= 0) {
        cart = cart.filter(i => i.id !== id);
    }
    renderCart();
}

function clearCart() {
    cart = [];
    document.getElementById('nominalTunai').value = '';
    renderCart();
}

function renderCart() {
    const container = document.getElementById('cartItemsContainer');
    const emptyNotice = document.getElementById('emptyCartNotice');
    const totalText = document.getElementById('cartTotalText');

    if (cart.length === 0) {
        container.innerHTML = `
            <div id="emptyCartNotice" class="text-center py-10 text-slate-400 text-xs">
                <i class="fa-solid fa-cart-shopping text-2xl mb-2 text-slate-300"></i>
                <p>Keranjang masih kosong.</p>
                <p class="text-[11px] text-slate-400">Pilih menu di sisi kiri untuk memulai.</p>
            </div>
        `;
        totalText.innerText = 'Rp 0';
        calculateKembalian();
        return;
    }

    let total = 0;
    let html = '';

    cart.forEach(item => {
        const subtotal = item.price * item.qty;
        total += subtotal;
        html += `
            <div class="flex items-center justify-between p-2.5 bg-slate-50/80 rounded-xl border border-slate-100">
                <div class="min-w-0 flex-1 pr-2">
                    <p class="font-bold text-xs text-slate-800 truncate">${item.name}</p>
                    <p class="text-[11px] text-slate-400">Rp ${item.price.toLocaleString('id-ID')} &times; ${item.qty}</p>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" onclick="updateQty(${item.id}, -1)" class="w-6 h-6 rounded-md bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 flex items-center justify-center text-xs font-bold transition">
                        -
                    </button>
                    <span class="w-5 text-center text-xs font-bold text-slate-900">${item.qty}</span>
                    <button type="button" onclick="updateQty(${item.id}, 1)" class="w-6 h-6 rounded-md bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 flex items-center justify-center text-xs font-bold transition">
                        +
                    </button>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
    totalText.innerText = 'Rp ' + total.toLocaleString('id-ID');
    calculateKembalian();
}

function toggleMetode() {
    const metode = document.getElementById('metodeBayar').value;
    const cashGroup = document.getElementById('cashInputGroup');
    const qrisGroup = document.getElementById('qrisInputGroup');

    if (metode === 'Cash') {
        cashGroup.classList.remove('hidden');
        qrisGroup.classList.add('hidden');
    } else {
        cashGroup.classList.add('hidden');
        qrisGroup.classList.remove('hidden');
    }
}

function calculateKembalian() {
    const total = cart.reduce((acc, item) => acc + (item.price * item.qty), 0);
    const nominal = parseFloat(document.getElementById('nominalTunai').value) || 0;
    const kembalian = nominal - total;
    const kembalianText = document.getElementById('kembalianText');

    if (kembalian >= 0) {
        kembalianText.innerText = 'Rp ' + kembalian.toLocaleString('id-ID');
        kembalianText.className = 'font-bold text-emerald-600 font-mono';
    } else {
        kembalianText.innerText = '- Rp ' + Math.abs(kembalian).toLocaleString('id-ID');
        kembalianText.className = 'font-bold text-red-600 font-mono';
    }
}

let qrisStream = null;
let qrisCapturedBlob = null;
let qrisTempBlob = null;

async function openQrisCamera() {
    openModal('modalKameraQris');
    const video = document.getElementById('qrisCameraVideo');
    const capturedImg = document.getElementById('qrisCapturedImg');
    const errBox = document.getElementById('qrisCameraError');
    const liveCtrl = document.getElementById('cameraControlsLive');
    const confirmCtrl = document.getElementById('cameraControlsConfirm');

    video.classList.remove('hidden');
    capturedImg.classList.add('hidden');
    errBox.classList.add('hidden');
    liveCtrl.classList.remove('hidden');
    confirmCtrl.classList.add('hidden');

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        errBox.innerText = 'Browser atau perangkat tidak mendukung akses kamera langsung. Pastikan mengakses via localhost atau HTTPS.';
        errBox.classList.remove('hidden');
        video.classList.add('hidden');
        return;
    }

    try {
        stopQrisStream();
        qrisStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: 'environment' } },
            audio: false
        });
        video.srcObject = qrisStream;
    } catch (err) {
        errBox.innerText = 'Gagal mengakses kamera: ' + (err.message || 'Izin kamera ditolak atau kamera tidak ditemukan.');
        errBox.classList.remove('hidden');
        video.classList.add('hidden');
    }
}

function stopQrisStream() {
    if (qrisStream) {
        qrisStream.getTracks().forEach(track => track.stop());
        qrisStream = null;
    }
}

function captureQrisPhoto() {
    const video = document.getElementById('qrisCameraVideo');
    const canvas = document.getElementById('qrisCameraCanvas');
    const capturedImg = document.getElementById('qrisCapturedImg');

    if (!video.videoWidth || !video.videoHeight) {
        alert('Kamera belum siap, tunggu sebentar.');
        return;
    }

    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

    canvas.toBlob(function(blob) {
        qrisTempBlob = blob;
        capturedImg.src = URL.createObjectURL(blob);
        capturedImg.classList.remove('hidden');
        video.classList.add('hidden');
        document.getElementById('cameraControlsLive').classList.add('hidden');
        document.getElementById('cameraControlsConfirm').classList.remove('hidden');
        stopQrisStream();
    }, 'image/jpeg', 0.85);
}

function retakeQrisPhoto() {
    qrisTempBlob = null;
    openQrisCamera();
}

function confirmCapturedQris() {
    if (!qrisTempBlob) return;
    qrisCapturedBlob = qrisTempBlob;
    const previewUrl = URL.createObjectURL(qrisCapturedBlob);
    document.getElementById('qrisPreviewImg').src = previewUrl;
    document.getElementById('qrisPreviewWrapper').classList.remove('hidden');
    document.getElementById('btnCameraLabel').innerText = 'Foto Ulang Bukti QRIS';
    closeQrisCamera();
}

function closeQrisCamera() {
    stopQrisStream();
    closeModal('modalKameraQris');
}

function resetQrisPhoto() {
    qrisCapturedBlob = null;
    qrisTempBlob = null;
    document.getElementById('qrisPreviewImg').src = '';
    document.getElementById('qrisPreviewWrapper').classList.add('hidden');
    document.getElementById('btnCameraLabel').innerText = 'Buka Kamera & Foto Bukti';
}

function submitOrder() {
    if (cart.length === 0) {
        alert('Keranjang belanja masih kosong!');
        return;
    }

    const total = cart.reduce((acc, item) => acc + (item.price * item.qty), 0);
    const metode = document.getElementById('metodeBayar').value;

    if (metode === 'Cash') {
        const nominal = parseFloat(document.getElementById('nominalTunai').value) || 0;
        if (nominal < total) {
            alert('Nominal uang tunai kurang dari total belanja (Rp ' + total.toLocaleString('id-ID') + ')!');
            return;
        }
        executeTransaction(total, metode, nominal, nominal - total, null);
    } else {
        if (!qrisCapturedBlob) {
            alert('Harap foto bukti pembayaran QRIS dari pembeli menggunakan kamera terlebih dahulu!');
            openQrisCamera();
            return;
        }
        executeTransaction(total, 'QRIS', total, 0, qrisCapturedBlob);
    }
}

function executeTransaction(total, metode, nominal, kembalian, buktiQrisBlob) {
    const btnProses = document.getElementById('btnProses');
    btnProses.disabled = true;
    btnProses.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Menyimpan...';

    const formData = new FormData();
    formData.append('tenant_id', <?= $tenantId ?>);
    formData.append('nama_konsumen', document.getElementById('namaKonsumen').value.trim() || 'Umum');
    formData.append('metode_bayar', metode);
    formData.append('total_bayar', total);
    formData.append('nominal_tunai', nominal);
    formData.append('kembalian', kembalian);
    formData.append('items', JSON.stringify(cart));
    if (buktiQrisBlob) {
        formData.append('bukti_qris', buktiQrisBlob, 'bukti_qris_' + Date.now() + '.jpg');
    }

    fetch('<?= $baseUrl ?>/api/kasir_order.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        btnProses.disabled = false;
        btnProses.innerHTML = '<i class="fa-solid fa-check"></i><span>Proses Pembayaran</span>';

        if (res.success) {
            // Tampilkan Struk
            showReceipt(res.data);
            clearCart();
            resetQrisPhoto();
        } else {
            alert('Gagal memproses transaksi: ' + (res.message || 'Kesalahan sistem'));
        }
    })
    .catch(err => {
        btnProses.disabled = false;
        btnProses.innerHTML = '<i class="fa-solid fa-check"></i><span>Proses Pembayaran</span>';
        alert('Terjadi kesalahan jaringan atau server.');
    });
}

function updateThermalPreviewWidth() {
    const sel = document.getElementById('thermalPaperSize');
    const rec = document.getElementById('thermalReceipt');
    if (sel && rec) {
        rec.style.width = sel.value === '80mm' ? '300px' : '240px';
    }
}

function showReceipt(data) {
    updateThermalPreviewWidth();
    document.getElementById('strukAntrian').innerText = data.no_antrian || '-';
    document.getElementById('strukNo').innerText = data.no_order;
    document.getElementById('strukTanggal').innerText = data.tanggal;
    document.getElementById('strukKonsumen').innerText = data.konsumen;
    document.getElementById('strukMetode').innerText = data.metode;
    document.getElementById('strukTotal').innerText = 'Rp ' + Number(data.total).toLocaleString('id-ID');

    const tunaiRow = document.getElementById('strukTunaiRow');
    const kembaliRow = document.getElementById('strukKembaliRow');
    const qrisRow = document.getElementById('strukRefQrisRow');

    if (data.metode === 'Cash') {
        tunaiRow.classList.remove('hidden');
        kembaliRow.classList.remove('hidden');
        qrisRow.classList.add('hidden');
        document.getElementById('strukTunai').innerText = 'Rp ' + Number(data.nominal_tunai).toLocaleString('id-ID');
        document.getElementById('strukKembali').innerText = 'Rp ' + Number(data.kembalian).toLocaleString('id-ID');
    } else {
        tunaiRow.classList.add('hidden');
        kembaliRow.classList.add('hidden');
        qrisRow.classList.remove('hidden');
        document.getElementById('strukRefQris').innerText = data.ref_qris || '-';
    }

    const itemsContainer = document.getElementById('strukItemsList');
    let itemsHtml = '';
    data.items.forEach(it => {
        itemsHtml += `
            <div class="flex justify-between">
                <span>${it.name} &times; ${it.qty}</span>
                <span class="font-mono">Rp ${Number(it.subtotal).toLocaleString('id-ID')}</span>
            </div>
        `;
    });
    itemsContainer.innerHTML = itemsHtml;

    openModal('modalStruk');
}

// Filter Menu & Kategori
function filterCategory(cat, btn) {
    document.querySelectorAll('.cat-pill').forEach(b => {
        b.className = 'cat-pill px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 whitespace-nowrap transition';
    });
    btn.className = 'cat-pill active px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#13325b] text-white whitespace-nowrap transition';

    const items = document.querySelectorAll('.menu-item');
    items.forEach(it => {
        const itemCat = it.getAttribute('data-category');
        if (cat === 'all' || itemCat === cat) {
            it.classList.remove('hidden');
        } else {
            it.classList.add('hidden');
        }
    });
}

function filterMenu() {
    const q = document.getElementById('menuSearch').value.toLowerCase().trim();
    const items = document.querySelectorAll('.menu-item');
    items.forEach(it => {
        const name = it.getAttribute('data-name');
        if (name.includes(q)) {
            it.classList.remove('hidden');
        } else {
            it.classList.add('hidden');
        }
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
