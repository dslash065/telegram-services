<?php
$pageTitle = 'My Orders';
require_once __DIR__ . '/includes/functions.php';
initSession();
requireLogin();

$user = getCurrentUser();
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;
$totalOrders = getUserOrderCount($user['id']);
$totalPages = max(1, (int)ceil($totalOrders / $perPage));
$orders = getUserOrders($user['id'], $perPage, $offset);

require_once __DIR__ . '/includes/header.php';
?>

<section class="py-8 px-4">
    <div class="max-w-7xl mx-auto">
        <div class="flex items-center justify-between mb-8 gsap-fade-up">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold">My <span class="gradient-text">Orders</span></h1>
                <p class="text-gray-400 text-sm mt-1"><?= $totalOrders ?> total orders</p>
            </div>
            <a href="/services.php" class="btn-neon px-5 py-2.5 text-sm"><i class="fas fa-plus mr-2"></i><span>New Order</span></a>
        </div>

        <?php if (empty($orders)): ?>
            <div class="glass p-16 text-center gsap-fade-up">
                <div class="w-20 h-20 rounded-2xl bg-white/5 flex items-center justify-center mx-auto mb-6"><i class="fas fa-shopping-bag text-3xl text-gray-600"></i></div>
                <h3 class="text-xl font-bold mb-2">No orders yet</h3>
                <p class="text-gray-400 mb-6">Start by placing your first order</p>
                <a href="/services.php" class="btn-neon px-8 py-3"><span>Browse Services</span></a>
            </div>
        <?php else: ?>
            <!-- Orders Table -->
            <div class="glass overflow-hidden gsap-fade-up">
                <div class="overflow-x-auto">
                    <table class="table-glass">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Service</th>
                                <th>Package</th>
                                <th>Telegram Link</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td class="font-mono text-xs font-medium"><?= sanitize($order['order_id']) ?></td>
                                <td class="text-sm"><?= sanitize($order['service_name']) ?></td>
                                <td class="text-sm"><?= sanitize($order['package_name']) ?></td>
                                <td class="text-xs max-w-[150px] truncate"><a href="<?= sanitize($order['telegram_link']) ?>" target="_blank" class="text-primary-400 hover:text-primary-300"><?= sanitize($order['telegram_link']) ?></a></td>
                                <td class="font-medium">
                                    <?= formatCurrency((float)$order['final_amount']) ?>
                                    <?php if ((float)$order['discount_amount'] > 0): ?>
                                        <span class="text-xs text-green-400 block">-<?= formatCurrency((float)$order['discount_amount']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= statusBadge($order['status']) ?></td>
                                <td><?= statusBadge($order['payment_status']) ?></td>
                                <td class="text-xs text-gray-500"><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="flex items-center justify-center gap-2 mt-6">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>" class="px-4 py-2 rounded-lg bg-white/5 border border-white/10 text-sm hover:bg-white/10 transition-colors"><i class="fas fa-chevron-left mr-1"></i>Prev</a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?= $i ?>" class="w-10 h-10 rounded-lg flex items-center justify-center text-sm transition-colors <?= $i === $page ? 'bg-primary-500 text-white' : 'bg-white/5 border border-white/10 hover:bg-white/10' ?>"><?= $i ?></a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?>" class="px-4 py-2 rounded-lg bg-white/5 border border-white/10 text-sm hover:bg-white/10 transition-colors">Next<i class="fas fa-chevron-right ml-1"></i></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
