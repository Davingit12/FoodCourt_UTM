<?php
/**
 * Header Component
 * Sistem Informasi Terpadu Pengelolaan Food Court UTM
 */

require_once __DIR__ . '/auth.php';
$currentUser = getCurrentUser();
$currentTenant = getCurrentTenant();
$baseUrl = getBaseUrl();
$pageTitle = $pageTitle ?? 'Dashboard';

// Ambil notifikasi pembayaran sewa (sudah bayar / menunggu verifikasi) & tagihan menunggak / jatuh tempo
$dueAlerts = [];
$paidPendingAlerts = [];
$overdueCount = 0;
try {
    $pdoHeader = getDBConnection();
    $limitDueDate = date('Y-m-d', strtotime('+30 days'));
    $todayHeader = date('Y-m-d');

    if (($currentUser['role'] ?? '') === 'admin') {
        // 1. Tagihan yang menunggak atau segera jatuh tempo
        $stmtDue = $pdoHeader->prepare("
            SELECT ts.id_tagihan, ts.periode, ts.jumlah_tagihan, ts.jatuh_tempo, ts.status,
                   t.nama_tenant, t.lokasi_stand
            FROM tagihan_sewa ts
            JOIN tenant t ON ts.id_tenant = t.id_tenant
            WHERE ts.status IN ('Belum Dibayar', 'Ditolak') AND ts.jatuh_tempo <= ?
            ORDER BY ts.jatuh_tempo ASC
        ");
        $stmtDue->execute([$limitDueDate]);
        $dueAlerts = $stmtDue->fetchAll();

        // 2. Tenant yang sudah bayar (menunggu verifikasi Admin)
        $stmtPaid = $pdoHeader->query("
            SELECT ts.id_tagihan, ts.periode, ts.jumlah_tagihan, ts.jatuh_tempo, ts.status,
                   t.nama_tenant, t.lokasi_stand,
                   MAX(ps.tgl_bayar) as tgl_bayar
            FROM tagihan_sewa ts
            JOIN tenant t ON ts.id_tenant = t.id_tenant
            LEFT JOIN pembayaran_sewa ps ON ts.id_tagihan = ps.id_tagihan
            WHERE ts.status = 'Menunggu Verifikasi'
            GROUP BY ts.id_tagihan, ts.periode, ts.jumlah_tagihan, ts.jatuh_tempo, ts.status, t.nama_tenant, t.lokasi_stand
            ORDER BY tgl_bayar DESC, ts.id_tagihan DESC
        ");
        $paidPendingAlerts = $stmtPaid->fetchAll();
    } elseif (($currentUser['role'] ?? '') === 'tenant' && !empty($currentTenant['id_tenant'])) {
        // 1. Tagihan tenant yang menunggak atau segera jatuh tempo
        $stmtDue = $pdoHeader->prepare("
            SELECT ts.id_tagihan, ts.periode, ts.jumlah_tagihan, ts.jatuh_tempo, ts.status,
                   t.nama_tenant, t.lokasi_stand
            FROM tagihan_sewa ts
            JOIN tenant t ON ts.id_tenant = t.id_tenant
            WHERE ts.id_tenant = ? AND ts.status IN ('Belum Dibayar', 'Ditolak') AND ts.jatuh_tempo <= ?
            ORDER BY ts.jatuh_tempo ASC
        ");
        $stmtDue->execute([$currentTenant['id_tenant'], $limitDueDate]);
        $dueAlerts = $stmtDue->fetchAll();

        // 2. Pembayaran tenant yang sudah dikirim (menunggu verifikasi)
        $stmtPaid = $pdoHeader->prepare("
            SELECT ts.id_tagihan, ts.periode, ts.jumlah_tagihan, ts.jatuh_tempo, ts.status,
                   t.nama_tenant, t.lokasi_stand,
                   MAX(ps.tgl_bayar) as tgl_bayar
            FROM tagihan_sewa ts
            JOIN tenant t ON ts.id_tenant = t.id_tenant
            LEFT JOIN pembayaran_sewa ps ON ts.id_tagihan = ps.id_tagihan
            WHERE ts.id_tenant = ? AND ts.status = 'Menunggu Verifikasi'
            GROUP BY ts.id_tagihan, ts.periode, ts.jumlah_tagihan, ts.jatuh_tempo, ts.status, t.nama_tenant, t.lokasi_stand
            ORDER BY tgl_bayar DESC, ts.id_tagihan DESC
        ");
        $stmtPaid->execute([$currentTenant['id_tenant']]);
        $paidPendingAlerts = $stmtPaid->fetchAll();
    }

    foreach ($dueAlerts as &$da) {
        $diff = (int)round((strtotime($da['jatuh_tempo']) - strtotime($todayHeader)) / 86400);
        $da['diff_days'] = $diff;
        if ($diff < 0) {
            $overdueCount++;
        }
    }
    unset($da);
} catch (Exception $e) {
    $dueAlerts = [];
    $paidPendingAlerts = [];
}
$totalNotifCount = count($paidPendingAlerts) + count($dueAlerts);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - Food Court UTM</title>
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Favicon Logo Food Court UTM -->
    <link rel="icon" type="image/png" href="<?= $baseUrl ?>/assets/img/logo.png">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            navy: '#0f2b48',
                            navyLight: '#163d66',
                            navyDark: '#0a1e33',
                            yellow: '#f59e0b',
                            yellowLight: '#fef3c7'
                        }
                    }
                }
            }
        }
    </script>
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Lenis Smooth Scroll CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/lenis@1.1.18/dist/lenis.css">
    <!-- Custom Style -->
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen">

<div class="flex min-h-screen">
    <!-- Sidebar Included -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Wrapper -->
    <div class="app-content flex-1 flex flex-col">
        <!-- Topbar / Header -->
        <header class="app-header flex items-center justify-between gap-3 bg-white border-b border-slate-200">
            <div class="flex items-center gap-3 min-w-0">
                <button id="sidebarToggle" aria-label="Buka menu navigasi" class="lg:hidden text-slate-600 hover:text-slate-900 focus:outline-none p-2 rounded-lg hover:bg-slate-100 active:scale-95 transition shrink-0">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-xl font-bold text-slate-900 tracking-tight truncate">
                        <span class="highlight-motion-dark"><?= htmlspecialchars($pageTitle) ?></span>
                    </h1>
                    <p class="hidden sm:block text-xs text-slate-400 truncate">Food Court Management System • Universitas Trunodjoyo Madura</p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-4 shrink-0">
                <!-- Notifikasi Pembayaran & Tunggakan Sewa -->
                <div class="relative" id="notifWrapper">
                    <button type="button" id="notifBellBtn" onclick="toggleNotifDropdown()" class="relative p-2 sm:p-2.5 rounded-xl text-slate-600 hover:text-[#13325b] hover:bg-slate-100 active:scale-95 transition focus:outline-none" title="Notifikasi Pembayaran & Jatuh Tempo Sewa">
                        <i class="fa-solid fa-bell text-lg"></i>
                        <?php if ($totalNotifCount > 0): ?>
                            <span class="bell-badge-pulse absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full <?= $overdueCount > 0 ? 'bg-red-600' : (count($paidPendingAlerts) > 0 ? 'bg-emerald-600' : 'bg-amber-500') ?> text-white text-[10px] font-bold flex items-center justify-center shadow">
                                <?= $totalNotifCount ?>
                            </span>
                        <?php endif; ?>
                    </button>

                    <div id="notifDropdown" data-lenis-prevent class="hidden absolute right-0 mt-2 w-[calc(100vw-2rem)] max-w-sm sm:w-96 bg-white rounded-2xl shadow-xl border border-slate-200 z-50 overflow-hidden modal-animate-panel">
                        <div class="px-4 py-3 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                            <span class="font-bold text-xs text-slate-800">Notifikasi Sewa &amp; Pembayaran</span>
                            <span class="text-[11px] font-semibold <?= $overdueCount > 0 ? 'text-red-600' : (count($paidPendingAlerts) > 0 ? 'text-emerald-600' : 'text-amber-600') ?>">
                                <?= $totalNotifCount ?> Notifikasi
                            </span>
                        </div>
                        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                            <?php if ($totalNotifCount === 0): ?>
                                <div class="p-6 text-center text-xs text-slate-400">
                                    <i class="fa-solid fa-circle-check text-emerald-500 text-xl mb-1.5 block"></i>
                                    Tidak ada pembayaran menunggu verifikasi atau tagihan menunggak.
                                </div>
                            <?php else: ?>
                                <?php if (!empty($paidPendingAlerts)): ?>
                                    <div class="px-3.5 py-1.5 bg-emerald-50/70 text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                                        Sudah Bayar (Menunggu Verifikasi)
                                    </div>
                                    <?php foreach ($paidPendingAlerts as $pa):
                                        $paidLink = (($currentUser['role'] ?? '') === 'admin') ? "{$baseUrl}/admin/tagihan.php" : "{$baseUrl}/tenant/sewa.php";
                                    ?>
                                        <a href="<?= $paidLink ?>" class="block p-3.5 hover:bg-emerald-50/40 transition">
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <p class="font-bold text-xs text-slate-800"><?= htmlspecialchars($pa['nama_tenant']) ?> (<?= htmlspecialchars($pa['lokasi_stand']) ?>)</p>
                                                    <p class="text-[11px] text-slate-500 mt-0.5"><?= htmlspecialchars($pa['periode']) ?> • <?= formatRupiah($pa['jumlah_tagihan']) ?></p>
                                                    <?php if (!empty($pa['tgl_bayar'])): ?>
                                                        <p class="text-[10px] text-slate-400 mt-0.5 font-mono">Dibayar: <?= formatTanggalSingkat($pa['tgl_bayar']) ?></p>
                                                    <?php endif; ?>
                                                </div>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold shrink-0 bg-emerald-100 text-emerald-700">Sudah Bayar</span>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <?php if (!empty($dueAlerts)): ?>
                                    <div class="px-3.5 py-1.5 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                        Menunggak &amp; Jatuh Tempo
                                    </div>
                                    <?php foreach ($dueAlerts as $da):
                                        $targetLink = (($currentUser['role'] ?? '') === 'admin') ? "{$baseUrl}/admin/tagihan.php" : "{$baseUrl}/tenant/sewa.php";
                                        $dDays = $da['diff_days'];
                                        if ($dDays < 0) {
                                            $badgeText = 'Menunggak ' . abs($dDays) . ' hari';
                                            $badgeCls = 'bg-red-100 text-red-700';
                                        } elseif ($dDays === 0) {
                                            $badgeText = 'Jatuh Tempo Hari Ini';
                                            $badgeCls = 'bg-amber-100 text-amber-800';
                                        } else {
                                            $badgeText = $dDays . ' hari lagi';
                                            $badgeCls = 'bg-amber-50 text-amber-700';
                                        }
                                    ?>
                                        <a href="<?= $targetLink ?>" class="block p-3.5 hover:bg-slate-50 transition">
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <p class="font-bold text-xs text-slate-800"><?= htmlspecialchars($da['nama_tenant']) ?> (<?= htmlspecialchars($da['lokasi_stand']) ?>)</p>
                                                    <p class="text-[11px] text-slate-500 mt-0.5"><?= htmlspecialchars($da['periode']) ?> • <?= formatRupiah($da['jumlah_tagihan']) ?></p>
                                                    <p class="text-[10px] text-slate-400 mt-0.5 font-mono">Jatuh tempo: <?= formatTanggalSingkat($da['jatuh_tempo']) ?></p>
                                                </div>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold shrink-0 <?= $badgeCls ?>"><?= $badgeText ?></span>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="text-right hidden sm:block">
                    <p class="text-sm font-semibold text-slate-800">
                        <?= htmlspecialchars($currentUser['role'] === 'admin' ? 'Admin Food Court UTM' : ($currentTenant['nama_tenant'] ?? $currentUser['nama'])) ?>
                    </p>
                    <span class="inline-block text-xs font-medium px-2 py-0.5 rounded <?= $currentUser['role'] === 'admin' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' ?>">
                        <?= htmlspecialchars(strtoupper($currentUser['role'])) ?>
                    </span>
                </div>

                <a href="<?= $baseUrl ?>/logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?')" class="text-xs sm:text-sm font-semibold text-slate-600 hover:text-red-600 flex items-center gap-1.5 sm:gap-2 py-2 px-2.5 sm:px-3 rounded-lg hover:bg-red-50 active:scale-95 transition">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span class="hidden sm:inline">Keluar</span>
                </a>
            </div>
        </header>

        <!-- Main Body -->
        <main class="main-body flex-1 admin-pattern-bg">
            <?php if (!empty($paidPendingAlerts)):
                $paidBannerLink = (($currentUser['role'] ?? '') === 'admin') ? "{$baseUrl}/admin/tagihan.php" : "{$baseUrl}/tenant/sewa.php";
                $paidNames = array_map(fn($item) => htmlspecialchars($item['nama_tenant']), array_slice($paidPendingAlerts, 0, 3));
                $paidNamesText = implode(', ', $paidNames) . (count($paidPendingAlerts) > 3 ? ', dll.' : '');
            ?>
                <div class="no-print mb-4 p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-emerald-50 border-emerald-200 text-emerald-900 shadow-sm motion-reveal is-visible">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-money-check-dollar text-lg text-emerald-600"></i>
                        <div class="text-xs sm:text-sm">
                            <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                                <span class="font-bold">Pembayaran Sewa Masuk:</span>
                                Terdapat <strong><?= count($paidPendingAlerts) ?> tenant sudah bayar</strong> (<?= $paidNamesText ?>) dan menunggu verifikasi Anda.
                            <?php else: ?>
                                <span class="font-bold">Pembayaran Terkirim:</span>
                                Pembayaran sewa Anda (<strong><?= count($paidPendingAlerts) ?> tagihan</strong>) sudah diterima dan sedang menunggu verifikasi Admin.
                            <?php endif; ?>
                        </div>
                    </div>
                    <a href="<?= $paidBannerLink ?>" class="px-3.5 py-1.5 rounded-lg text-xs font-bold shrink-0 text-center bg-emerald-600 hover:bg-emerald-700 text-white transition">
                        <?= (($currentUser['role'] ?? '') === 'admin') ? 'Verifikasi Sekarang' : 'Lihat Status' ?>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (!empty($dueAlerts)):
                $alertLink = (($currentUser['role'] ?? '') === 'admin') ? "{$baseUrl}/admin/tagihan.php" : "{$baseUrl}/tenant/sewa.php";
                $isOverdue = $overdueCount > 0;
            ?>
                <div class="no-print mb-5 p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3 <?= $isOverdue ? 'bg-red-50 border-red-200 text-red-900' : 'bg-amber-50 border-amber-200 text-amber-900' ?> shadow-sm motion-reveal is-visible">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-bell text-lg <?= $isOverdue ? 'text-red-600' : 'text-amber-600' ?>"></i>
                        <div class="text-xs sm:text-sm">
                            <span class="font-bold"><?= $isOverdue ? 'Peringatan Tunggakan Sewa:' : 'Pengingat Jatuh Tempo Sewa:' ?></span>
                            Terdapat <strong><?= count($dueAlerts) ?> tagihan sewa</strong>
                            <?= $overdueCount > 0 ? "(<strong>{$overdueCount} menunggak lewat jatuh tempo</strong>)" : "yang segera jatuh tempo" ?>.
                        </div>
                    </div>
                    <a href="<?= $alertLink ?>" class="px-3.5 py-1.5 rounded-lg text-xs font-bold shrink-0 text-center <?= $isOverdue ? 'bg-red-600 hover:bg-red-700 text-white' : 'bg-amber-500 hover:bg-amber-600 text-white' ?> transition">
                        <?= (($currentUser['role'] ?? '') === 'admin') ? 'Lihat Tagihan' : 'Bayar Sekarang' ?>
                    </a>
                </div>
            <?php endif; ?>
            <?php
            $flash = getFlash();
            if ($flash):
                $bgColor = $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 
                          ($flash['type'] === 'danger' ? 'bg-red-50 border-red-300 text-red-800' : 'bg-amber-50 border-amber-300 text-amber-800');
                $icon = $flash['type'] === 'success' ? 'fa-circle-check text-emerald-600' : 
                       ($flash['type'] === 'danger' ? 'fa-circle-exclamation text-red-600' : 'fa-triangle-exclamation text-amber-600');
            ?>
                <div class="mb-6 p-4 rounded-xl border flex items-center gap-3 <?= $bgColor ?> shadow-sm">
                    <i class="fa-solid <?= $icon ?> text-xl"></i>
                    <div class="text-sm font-medium flex-1"><?= htmlspecialchars($flash['message']) ?></div>
                    <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600 text-sm">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            <?php endif; ?>
