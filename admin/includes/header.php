<?php
require_once __DIR__ . '/auth.php';
requireAdmin();
$admin = getCurrentAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' | ' : '' ?>Admin — <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { 50:'#eef2ff',100:'#e0e7ff',200:'#c7d2fe',300:'#a5b4fc',400:'#818cf8',500:'#6366f1',600:'#4f46e5',700:'#4338ca',800:'#3730a3',900:'#312e81' },
                        dark: { 50:'#f8fafc',100:'#f1f5f9',200:'#e2e8f0',300:'#cbd5e1',400:'#94a3b8',500:'#64748b',600:'#475569',700:'#334155',800:'#1e293b',900:'#0f172a',950:'#020617' }
                    },
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
</head>
<body class="bg-dark-950 text-white font-sans antialiased min-h-screen">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside id="admin-sidebar" class="admin-sidebar w-64 fixed inset-y-0 left-0 z-40 flex flex-col transition-transform duration-300 lg:translate-x-0 -translate-x-full">
            <div class="p-6 border-b border-white/5">
                <a href="/admin/" class="flex items-center space-x-2">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center">
                        <i class="fab fa-telegram text-white text-xl"></i>
                    </div>
                    <div>
                        <span class="text-lg font-bold bg-gradient-to-r from-primary-400 to-purple-400 bg-clip-text text-transparent"><?= APP_NAME ?></span>
                        <span class="block text-xs text-gray-500">Admin Panel</span>
                    </div>
                </a>
            </div>

            <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
                <?php
                $currentPage = basename($_SERVER['PHP_SELF'], '.php');
                $navItems = [
                    ['icon' => 'fa-tachometer-alt', 'label' => 'Dashboard', 'href' => '/admin/', 'page' => 'index'],
                    ['icon' => 'fa-users', 'label' => 'Users', 'href' => '/admin/users.php', 'page' => 'users'],
                    ['icon' => 'fa-shopping-bag', 'label' => 'Orders', 'href' => '/admin/orders.php', 'page' => 'orders'],
                    ['icon' => 'fa-credit-card', 'label' => 'Payments', 'href' => '/admin/payments.php', 'page' => 'payments'],
                    ['icon' => 'fa-box', 'label' => 'Services & Pricing', 'href' => '/admin/services.php', 'page' => 'services'],
                    ['icon' => 'fa-tags', 'label' => 'Promotions', 'href' => '/admin/promotions.php', 'page' => 'promotions'],
                    ['icon' => 'fa-ticket-alt', 'label' => 'Coupons', 'href' => '/admin/coupons.php', 'page' => 'coupons'],
                    ['icon' => 'fa-bullhorn', 'label' => 'Broadcasts', 'href' => '/admin/broadcasts.php', 'page' => 'broadcasts'],
                    ['icon' => 'fa-cog', 'label' => 'Settings', 'href' => '/admin/settings.php', 'page' => 'settings'],
                    ['icon' => 'fa-clipboard-list', 'label' => 'Activity Logs', 'href' => '/admin/logs.php', 'page' => 'logs'],
                ];
                foreach ($navItems as $item):
                ?>
                <a href="<?= $item['href'] ?>" class="flex items-center px-4 py-2.5 text-sm rounded-lg transition-colors <?= $currentPage === $item['page'] ? 'active' : 'text-gray-400 hover:bg-white/5 hover:text-white' ?>">
                    <i class="fas <?= $item['icon'] ?> w-5 mr-3 text-xs"></i>
                    <?= $item['label'] ?>
                </a>
                <?php endforeach; ?>
            </nav>

            <div class="p-4 border-t border-white/5">
                <div class="flex items-center space-x-3 px-3 py-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center text-xs font-bold">
                        <?= strtoupper(substr($admin['username'], 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium truncate"><?= sanitize($admin['username']) ?></p>
                        <p class="text-xs text-gray-500"><?= ucfirst(str_replace('_', ' ', $admin['role'])) ?></p>
                    </div>
                    <a href="/admin/logout.php" class="text-gray-400 hover:text-red-400 transition-colors" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 lg:ml-64">
            <!-- Top Bar -->
            <header class="sticky top-0 z-30 backdrop-blur-xl bg-dark-950/80 border-b border-white/5">
                <div class="flex items-center justify-between px-6 py-4">
                    <button onclick="document.getElementById('admin-sidebar').classList.toggle('-translate-x-full')" class="lg:hidden p-2 rounded-lg hover:bg-white/5">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="hidden lg:block">
                        <h2 class="text-lg font-bold"><?= isset($pageTitle) ? sanitize($pageTitle) : 'Dashboard' ?></h2>
                    </div>
                    <div class="flex items-center space-x-4">
                        <a href="/" target="_blank" class="text-xs text-gray-400 hover:text-white transition-colors"><i class="fas fa-external-link-alt mr-1"></i>View Site</a>
                        <a href="/admin/logout.php" class="text-sm text-gray-400 hover:text-red-400 transition-colors"><i class="fas fa-sign-out-alt mr-1"></i>Logout</a>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="p-6">
