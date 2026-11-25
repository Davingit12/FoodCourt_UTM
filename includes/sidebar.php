<?php
/**
 * Sidebar Component
 * Sistem Informasi Terpadu Pengelolaan Food Court UTM
 */

$role = $currentUser['role'] ?? 'admin';
$currentScript = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!-- Sidebar Overlay for mobile -->
<div id="sidebarOverlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-30 hidden lg:hidden transition-opacity duration-300"></div>

<aside id="appSidebar" class="app-sidebar">
    <!-- Brand / Logo -->
    <div class="sidebar-brand">
        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-white p-1 shadow-md flex items-center justify-center shrink-0 overflow-hidden border border-amber-400/70 transition-transform duration-300 hover:scale-105">
            <img src="<?= $baseUrl ?>/assets/img/logo.png?v=<?= filemtime(__DIR__ . '/../assets/img/logo.png') ?>" alt="Logo Food Court UTM" class="w-full h-full object-contain">
        </div>
        <div class="min-w-0">
            <div class="font-bold text-base leading-tight tracking-tight text-white truncate">Food Court UTM</div>
            <div class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold text-amber-300 tracking-wider highlight-badge-glow">
                <?= $role === 'admin' ? 'ADMIN PUSAT' : 'TENANT PORTAL' ?>
            </div>
        </div>
    </div>

    <!-- Navigation Links -->
    <nav class="sidebar-nav" data-lenis-prevent>
        <?php if ($role === 'admin'): ?>
            <!-- Admin Menus -->
            <a href="<?= $baseUrl ?>/admin/index.php" class="nav-link-custom <?= ($currentDir === 'admin' && $currentScript === 'index.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-table-cells-large w-5 text-center"></i>
                <span>Dashboard</span>
            </a>

            <a href="<?= $baseUrl ?>/admin/tenant.php" class="nav-link-custom <?= ($currentDir === 'admin' && $currentScript === 'tenant.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-users-line w-5 text-center"></i>
                <span>Data Tenant</span>
            </a>

            <a href="<?= $baseUrl ?>/admin/tagihan.php" class="nav-link-custom <?= ($currentDir === 'admin' && $currentScript === 'tagihan.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-receipt w-5 text-center"></i>
                <span>Tagihan Sewa</span>
            </a>

            <a href="<?= $baseUrl ?>/admin/rekap.php" class="nav-link-custom <?= ($currentDir === 'admin' && $currentScript === 'rekap.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-column w-5 text-center"></i>
                <span>Rekap Penjualan</span>
            </a>

            <a href="<?= $baseUrl ?>/admin/laporan.php" class="nav-link-custom <?= ($currentDir === 'admin' && $currentScript === 'laporan.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-pie w-5 text-center"></i>
                <span>Laporan</span>
            </a>

            <a href="<?= $baseUrl ?>/admin/riwayat_sewa.php" class="nav-link-custom <?= ($currentDir === 'admin' && $currentScript === 'riwayat_sewa.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-clock-rotate-left w-5 text-center"></i>
                <span>Riwayat Pembayaran</span>
            </a>

            <a href="<?= $baseUrl ?>/admin/profil.php" class="nav-link-custom <?= ($currentDir === 'admin' && $currentScript === 'profil.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-gear w-5 text-center"></i>
                <span>Profil</span>
            </a>

        <?php else: ?>
            <?php $isTenantMenunggu = (($currentTenant['status'] ?? '') === 'Menunggu'); ?>
            <!-- Tenant Menus -->
            <a href="<?= $baseUrl ?>/tenant/index.php" class="nav-link-custom <?= ($currentDir === 'tenant' && $currentScript === 'index.php') ? 'active' : '' ?> <?= $isTenantMenunggu ? 'opacity-60' : '' ?>">
                <i class="fa-solid fa-table-cells-large w-5 text-center"></i>
                <span class="flex-1">Dashboard</span>
                <?php if ($isTenantMenunggu): ?><i class="fa-solid fa-lock text-[10px] text-amber-400"></i><?php endif; ?>
            </a>

            <a href="<?= $baseUrl ?>/tenant/kasir.php" class="nav-link-custom <?= ($currentDir === 'tenant' && $currentScript === 'kasir.php') ? 'active' : '' ?> <?= $isTenantMenunggu ? 'opacity-60' : '' ?>">
                <i class="fa-solid fa-cash-register w-5 text-center"></i>
                <span class="flex-1">Kasir</span>
                <?php if ($isTenantMenunggu): ?><i class="fa-solid fa-lock text-[10px] text-amber-400"></i><?php endif; ?>
            </a>

            <a href="<?= $baseUrl ?>/tenant/produk.php" class="nav-link-custom <?= ($currentDir === 'tenant' && $currentScript === 'produk.php') ? 'active' : '' ?> <?= $isTenantMenunggu ? 'opacity-60' : '' ?>">
                <i class="fa-solid fa-burger w-5 text-center"></i>
                <span class="flex-1">Produk & Menu</span>
                <?php if ($isTenantMenunggu): ?><i class="fa-solid fa-lock text-[10px] text-amber-400"></i><?php endif; ?>
            </a>

            <a href="<?= $baseUrl ?>/tenant/riwayat.php" class="nav-link-custom <?= ($currentDir === 'tenant' && $currentScript === 'riwayat.php') ? 'active' : '' ?> <?= $isTenantMenunggu ? 'opacity-60' : '' ?>">
                <i class="fa-solid fa-arrows-rotate w-5 text-center"></i>
                <span class="flex-1">Riwayat Transaksi</span>
                <?php if ($isTenantMenunggu): ?><i class="fa-solid fa-lock text-[10px] text-amber-400"></i><?php endif; ?>
            </a>

            <a href="<?= $baseUrl ?>/tenant/laporan.php" class="nav-link-custom <?= ($currentDir === 'tenant' && $currentScript === 'laporan.php') ? 'active' : '' ?> <?= $isTenantMenunggu ? 'opacity-60' : '' ?>">
                <i class="fa-solid fa-chart-line w-5 text-center"></i>
                <span class="flex-1">Laporan Penjualan</span>
                <?php if ($isTenantMenunggu): ?><i class="fa-solid fa-lock text-[10px] text-amber-400"></i><?php endif; ?>
            </a>

            <a href="<?= $baseUrl ?>/tenant/sewa.php" class="nav-link-custom <?= ($currentDir === 'tenant' && $currentScript === 'sewa.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-wallet w-5 text-center"></i>
                <span>Pembayaran Sewa</span>
            </a>

            <a href="<?= $baseUrl ?>/tenant/riwayat_sewa.php" class="nav-link-custom <?= ($currentDir === 'tenant' && $currentScript === 'riwayat_sewa.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-clock-rotate-left w-5 text-center"></i>
                <span>Riwayat Sewa</span>
            </a>

            <a href="<?= $baseUrl ?>/tenant/profil.php" class="nav-link-custom <?= ($currentDir === 'tenant' && $currentScript === 'profil.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-gear w-5 text-center"></i>
                <span>Profil</span>
            </a>
        <?php endif; ?>
    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <a href="<?= $baseUrl ?>/logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?')" class="flex items-center gap-3 text-slate-400 hover:text-white px-3 py-2 text-sm rounded-lg hover:bg-white/5 transition">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            <span>Keluar</span>
        </a>
    </div>
</aside>
