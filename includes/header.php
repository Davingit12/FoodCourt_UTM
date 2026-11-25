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

// Ambil notifikasi tagihan jatuh tempo (lewat jatuh tempo atau <= 30 hari lagi)
$dueAlerts = [];
$overdueCount = 0;
try {
    $pdoHeader = getDBConnection();
    $limitDueDate = date('Y-m-d', strtotime('+30 days'));
    $todayHeader = date('Y-m-d');

    if (($currentUser['role'] ?? '') === 'admin') {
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
    } elseif (($currentUser['role'] ?? '') === 'tenant' && !empty($currentTenant['id_tenant'])) {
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
}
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
        <header class="app-header flex items-center justify-between px-6 bg-white border-b border-slate-200">
            <div class="flex items-center gap-4">
                <button id="sidebarToggle" class="lg:hidden text-slate-600 hover:text-slate-900 focus:outline-none p-2 rounded-lg hover:bg-slate-100">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight"><?= htmlspecialchars($pageTitle) ?></h1>
                    <p class="text-xs text-slate-400">Food Court Management System • Universitas Trunodjoyo Madura</p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <!-- Notifikasi Jatuh Tempo Sewa -->
                <div class="relative" id="notifWrapper">
                    <button type="button" id="notifBellBtn" onclick="toggleNotifDropdown()" class="relative p-2.5 rounded-xl text-slate-600 hover:text-[#13325b] hover:bg-slate-100 transition focus:outline-none" title="Notifikasi Jatuh Tempo Sewa">
                        <i class="fa-solid fa-bell text-lg"></i>
                        <?php if (count($dueAlerts) > 0): ?>
                            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full <?= $overdueCount > 0 ? 'bg-red-600' : 'bg-amber-500' ?> text-white text-[10px] font-bold flex items-center justify-center shadow">
                                <?= count($dueAlerts) ?>
                            </span>
                        <?php endif; ?>
                    </button>

                    <div id="notifDropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-slate-200 z-50 overflow-hidden">
                        <div class="px-4 py-3 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                            <span class="font-bold text-xs text-slate-800">Notifikasi Jatuh Tempo Sewa</span>
                            <span class="text-[11px] font-semibold <?= $overdueCount > 0 ? 'text-red-600' : 'text-amber-600' ?>">
                                <?= count($dueAlerts) ?> Tagihan
                            </span>
                        </div>
                        <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                            <?php if (empty($dueAlerts)): ?>
                                <div class="p-6 text-center text-xs text-slate-400">
                                    <i class="fa-solid fa-circle-check text-emerald-500 text-xl mb-1.5 block"></i>
                                    Tidak ada tagihan jatuh tempo dalam 30 hari ke depan.
                                </div>
                            <?php else: ?>
                                <?php foreach ($dueAlerts as $da):
                                    $targetLink = (($currentUser['role'] ?? '') === 'admin') ? "{$baseUrl}/admin/tagihan.php" : "{$baseUrl}/tenant/sewa.php";
                                    $dDays = $da['diff_days'];
                                    if ($dDays < 0) {
                                        $badgeText = 'Terlambat ' . abs($dDays) . ' hari';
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

                <a href="<?= $baseUrl ?>/logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?')" class="text-sm font-semibold text-slate-600 hover:text-red-600 flex items-center gap-2 py-2 px-3 rounded-lg hover:bg-red-50 transition">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>Keluar</span>
                </a>
            </div>
        </header>

        <!-- Main Body -->
        <main class="main-body flex-1 admin-pattern-bg">
            <?php if (!empty($dueAlerts)):
                $alertLink = (($currentUser['role'] ?? '') === 'admin') ? "{$baseUrl}/admin/tagihan.php" : "{$baseUrl}/tenant/sewa.php";
                $isOverdue = $overdueCount > 0;
            ?>
                <div class="no-print mb-5 p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3 <?= $isOverdue ? 'bg-red-50 border-red-200 text-red-900' : 'bg-amber-50 border-amber-200 text-amber-900' ?> shadow-sm">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-bell text-lg <?= $isOverdue ? 'text-red-600' : 'text-amber-600' ?>"></i>
                        <div class="text-xs sm:text-sm">
                            <span class="font-bold">Pengingat Jatuh Tempo Sewa:</span>
                            Terdapat <strong><?= count($dueAlerts) ?> tagihan sewa</strong>
                            <?= $overdueCount > 0 ? "(<strong>{$overdueCount} sudah lewat jatuh tempo</strong>)" : "yang segera jatuh tempo" ?>.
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
