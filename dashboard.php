<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/functions.php';
initSession();
requireLogin();

$user = getCurrentUser();
$stats = getUserStats($user['id']);
$recentOrders = getUserOrders($user['id'], 5);
$notifications = getUserNotifications($user['id'], 5);

require_once __DIR__ . '/includes/header.php';
?>

<section class="py-8 px-4">
    <div class="max-w-7xl mx-auto">
        <!-- Welcome Header -->
        <div class="mb-8 gsap-fade-up">
            <h1 class="text-2xl md:text-3xl font-bold">Welcome back, <span class="gradient-text"><?= sanitize($user['full_name'] ?: $user['username']) ?></span></h1>
            <p class="text-gray-400 mt-1">Here's an overview of your account activity</p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8 gsap-stagger">
            <div class="stat-card glass p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-primary-500/20 flex items-center justify-center">
                        <i class="fas fa-shopping-bag text-primary-400 text-lg"></i>
                    </div>
                    <span class="text-xs text-gray-500 uppercase">Total</span>
                </div>
                <div class="text-2xl font-bold" data-counter="<?= $stats['total_orders'] ?>">0</div>
                <p class="text-xs text-gray-400 mt-1">Total Orders</p>
            </div>
            <div class="stat-card glass p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-green-500/20 flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-400 text-lg"></i>
                    </div>
                    <span class="text-xs text-gray-500 uppercase">Done</span>
                </div>
                <div class="text-2xl font-bold" data-counter="<?= $stats['completed_orders'] ?>">0</div>
                <p class="text-xs text-gray-400 mt-1">Completed</p>
            </div>
            <div class="stat-card glass p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-yellow-500/20 flex items-center justify-center">
                        <i class="fas fa-clock text-yellow-400 text-lg"></i>
                    </div>
                    <span class="text-xs text-gray-500 uppercase">Active</span>
                </div>
                <div class="text-2xl font-bold" data-counter="<?= $stats['active_orders'] ?>">0</div>
                <p class="text-xs text-gray-400 mt-1">In Progress</p>
            </div>
            <div class="stat-card glass p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-purple-500/20 flex items-center justify-center">
                        <i class="fas fa-wallet text-purple-400 text-lg"></i>
                    </div>
                    <span class="text-xs text-gray-500 uppercase">Spent</span>
                </div>
                <div class="text-2xl font-bold"><?= formatCurrency($stats['total_spent']) ?></div>
                <p class="text-xs text-gray-400 mt-1">Total Spent</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Quick Actions -->
            <div class="glass p-6 gsap-fade-up">
                <h3 class="text-lg font-bold mb-4 flex items-center"><i class="fas fa-bolt text-primary-400 mr-2"></i>Quick Actions</h3>
                <div class="space-y-3">
                    <a href="/order.php?service=1" class="flex items-center p-3 rounded-xl bg-white/5 hover:bg-white/10 border border-white/5 hover:border-primary-500/20 transition-all group">
                        <div class="w-10 h-10 rounded-lg bg-primary-500/20 flex items-center justify-center mr-3 group-hover:scale-110 transition-transform"><i class="fas fa-users text-primary-400"></i></div>
                        <div><p class="text-sm font-medium">Buy Members</p><p class="text-xs text-gray-500">From <?= formatCurrency(10) ?></p></div>
                        <i class="fas fa-chevron-right ml-auto text-gray-600"></i>
                    </a>
                    <a href="/order.php?service=2" class="flex items-center p-3 rounded-xl bg-white/5 hover:bg-white/10 border border-white/5 hover:border-primary-500/20 transition-all group">
                        <div class="w-10 h-10 rounded-lg bg-blue-500/20 flex items-center justify-center mr-3 group-hover:scale-110 transition-transform"><i class="fas fa-eye text-blue-400"></i></div>
                        <div><p class="text-sm font-medium">Buy Views</p><p class="text-xs text-gray-500">From <?= formatCurrency(5) ?></p></div>
                        <i class="fas fa-chevron-right ml-auto text-gray-600"></i>
                    </a>
                    <a href="/order.php?service=3" class="flex items-center p-3 rounded-xl bg-white/5 hover:bg-white/10 border border-white/5 hover:border-primary-500/20 transition-all group">
                        <div class="w-10 h-10 rounded-lg bg-pink-500/20 flex items-center justify-center mr-3 group-hover:scale-110 transition-transform"><i class="fas fa-heart text-pink-400"></i></div>
                        <div><p class="text-sm font-medium">Buy Reactions</p><p class="text-xs text-gray-500">From <?= formatCurrency(20) ?></p></div>
                        <i class="fas fa-chevron-right ml-auto text-gray-600"></i>
                    </a>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="lg:col-span-2 glass p-6 gsap-fade-up">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold flex items-center"><i class="fas fa-history text-primary-400 mr-2"></i>Recent Orders</h3>
                    <a href="/orders.php" class="text-xs text-primary-400 hover:text-primary-300">View All</a>
                </div>

                <?php if (empty($recentOrders)): ?>
                    <div class="text-center py-12">
                        <div class="w-16 h-16 rounded-2xl bg-white/5 flex items-center justify-center mx-auto mb-4"><i class="fas fa-shopping-bag text-2xl text-gray-600"></i></div>
                        <p class="text-gray-500 mb-4">No orders yet</p>
                        <a href="/services.php" class="btn-neon px-6 py-2 text-sm"><span>Place Your First Order</span></a>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="table-glass w-full">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Service</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td class="font-mono text-xs"><?= sanitize($order['order_id']) ?></td>
                                    <td class="text-sm"><?= sanitize($order['service_name']) ?></td>
                                    <td class="text-sm font-medium"><?= formatCurrency((float)$order['final_amount']) ?></td>
                                    <td><?= statusBadge($order['status']) ?></td>
                                    <td class="text-xs text-gray-500"><?= timeAgo($order['created_at']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Notifications -->
        <div class="mt-6 glass p-6 gsap-fade-up">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold flex items-center"><i class="fas fa-bell text-primary-400 mr-2"></i>Notifications</h3>
                <a href="/notifications.php" class="text-xs text-primary-400 hover:text-primary-300">View All</a>
            </div>
            <?php if (empty($notifications)): ?>
                <p class="text-gray-500 text-sm text-center py-6">No notifications</p>
            <?php else: ?>
                <div class="space-y-2">
                    <?php foreach ($notifications as $notif): ?>
                    <div class="flex items-start p-3 rounded-xl <?= $notif['is_read'] ? 'bg-transparent' : 'bg-primary-500/5' ?> hover:bg-white/5 transition-colors">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 flex-shrink-0
                            <?= $notif['type'] === 'success' ? 'bg-green-500/20 text-green-400' : '' ?>
                            <?= $notif['type'] === 'warning' ? 'bg-yellow-500/20 text-yellow-400' : '' ?>
                            <?= $notif['type'] === 'error' ? 'bg-red-500/20 text-red-400' : '' ?>
                            <?= $notif['type'] === 'info' ? 'bg-blue-500/20 text-blue-400' : '' ?>
                            <?= $notif['type'] === 'promo' ? 'bg-purple-500/20 text-purple-400' : '' ?>
                        ">
                            <i class="fas fa-bell text-xs"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium"><?= sanitize($notif['title']) ?></p>
                            <p class="text-xs text-gray-400 mt-0.5 truncate"><?= sanitize($notif['message']) ?></p>
                        </div>
                        <span class="text-xs text-gray-600 ml-2 flex-shrink-0"><?= timeAgo($notif['created_at']) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
