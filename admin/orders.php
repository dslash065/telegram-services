<?php
$pageTitle = 'Manage Orders';
require_once __DIR__ . '/includes/header.php';

$db = getDB();
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';
    $orderId = (int)($_POST['order_id'] ?? 0);

    if (in_array($action, ['completed', 'processing', 'cancelled', 'pending']) && $orderId) {
        $stmt = $db->prepare("UPDATE orders SET status = ?, completed_at = IF(? = 'completed', NOW(), completed_at) WHERE id = ?");
        $stmt->execute([$action, $action, $orderId]);
        logAdminAction($admin['id'], 'Update order status', "Order #$orderId -> $action");

        // Notify user
        $stmt = $db->prepare("SELECT user_id, order_id FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $orderData = $stmt->fetch();
        if ($orderData) {
            $statusMsg = ['completed' => 'has been completed', 'processing' => 'is now being processed', 'cancelled' => 'has been cancelled', 'pending' => 'has been set to pending'];
            createNotification($orderData['user_id'], 'Order Update', 'Your order ' . $orderData['order_id'] . ' ' . ($statusMsg[$action] ?? ''), $action === 'completed' ? 'success' : ($action === 'cancelled' ? 'error' : 'info'), '/orders.php');
        }
        setFlash('success', 'Order status updated.');
        redirect('/admin/orders.php?' . http_build_query($_GET));
    }
}

// Export
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="orders_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Order ID', 'User', 'Service', 'Package', 'Telegram Link', 'Amount', 'Discount', 'Final', 'Coupon', 'Status', 'Payment', 'Date']);
    $rows = $db->query("SELECT o.*, u.username, s.name as service_name, sp.name as package_name FROM orders o JOIN users u ON o.user_id = u.id JOIN services s ON o.service_id = s.id JOIN service_packages sp ON o.package_id = sp.id ORDER BY o.created_at DESC")->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, [$r['order_id'], $r['username'], $r['service_name'], $r['package_name'], $r['telegram_link'], $r['amount'], $r['discount_amount'], $r['final_amount'], $r['coupon_code'] ?? '', $r['status'], $r['payment_status'], $r['created_at']]);
    }
    fclose($out);
    exit;
}

$where = "WHERE 1=1";
$params = [];
if ($search) {
    $where .= " AND (o.order_id LIKE ? OR u.username LIKE ? OR o.telegram_link LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($statusFilter) {
    $where .= " AND o.status = ?";
    $params[] = $statusFilter;
}

$stmt = $db->prepare("SELECT SQL_CALC_FOUND_ROWS o.*, u.username, s.name as service_name, sp.name as package_name FROM orders o JOIN users u ON o.user_id = u.id JOIN services s ON o.service_id = s.id JOIN service_packages sp ON o.package_id = sp.id $where ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$orders = $stmt->fetchAll();
$totalOrders = (int)$db->query("SELECT FOUND_ROWS()")->fetchColumn();
$totalPages = max(1, (int)ceil($totalOrders / $perPage));
?>

<!-- Filters -->
<div class="flex flex-col md:flex-row items-center justify-between gap-4 mb-6">
    <form method="GET" class="flex gap-2 flex-1 max-w-xl">
        <input type="text" name="search" value="<?= sanitize($search) ?>" class="input-glass flex-1" placeholder="Search orders...">
        <select name="status" class="input-glass w-40" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
            <option value="processing" <?= $statusFilter === 'processing' ? 'selected' : '' ?>>Processing</option>
            <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
            <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
        </select>
        <button type="submit" class="btn-neon px-4 py-2 text-sm"><i class="fas fa-search"></i></button>
    </form>
    <div class="flex gap-2">
        <a href="?export=1" class="btn-neon-outline px-4 py-2 text-sm"><i class="fas fa-download mr-1"></i>Export CSV</a>
        <span class="text-sm text-gray-400 self-center"><?= number_format($totalOrders) ?> orders</span>
    </div>
</div>

<!-- Orders Table -->
<div class="glass overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table-glass">
            <thead>
                <tr><th>Order ID</th><th>User</th><th>Service</th><th>Link</th><th>Amount</th><th>Status</th><th>Payment</th><th>Date</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td class="font-mono text-xs"><?= sanitize($order['order_id']) ?></td>
                    <td class="text-sm"><?= sanitize($order['username']) ?></td>
                    <td class="text-sm"><?= sanitize($order['service_name']) ?><br><span class="text-xs text-gray-500"><?= sanitize($order['package_name']) ?></span></td>
                    <td class="text-xs max-w-[120px] truncate"><a href="<?= sanitize($order['telegram_link']) ?>" target="_blank" class="text-primary-400 hover:underline"><?= sanitize($order['telegram_link']) ?></a></td>
                    <td class="font-medium">
                        <?= formatCurrency((float)$order['final_amount']) ?>
                        <?php if ((float)$order['discount_amount'] > 0): ?>
                            <span class="text-xs text-green-400 block">-<?= formatCurrency((float)$order['discount_amount']) ?></span>
                        <?php endif; ?>
                        <?php if ($order['coupon_code']): ?>
                            <span class="text-xs text-purple-400 block"><i class="fas fa-tag"></i> <?= sanitize($order['coupon_code']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= statusBadge($order['status']) ?></td>
                    <td><?= statusBadge($order['payment_status']) ?></td>
                    <td class="text-xs text-gray-500"><?= date('M j, Y H:i', strtotime($order['created_at'])) ?></td>
                    <td>
                        <div class="flex gap-1">
                            <?php foreach (['completed' => 'green', 'processing' => 'purple', 'cancelled' => 'red'] as $s => $c): ?>
                            <?php if ($order['status'] !== $s): ?>
                            <form method="POST" class="inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="<?= $s ?>">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <button type="submit" class="text-xs px-2 py-1 rounded bg-<?= $c ?>-500/20 text-<?= $c ?>-400 hover:bg-<?= $c ?>-500/30 transition-colors" title="Mark <?= $s ?>">
                                    <?= ucfirst($s) ?>
                                </button>
                            </form>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </td>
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
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="px-4 py-2 rounded-lg bg-white/5 border border-white/10 text-sm hover:bg-white/10">Prev</a>
    <?php endif; ?>
    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="w-10 h-10 rounded-lg flex items-center justify-center text-sm <?= $i === $page ? 'bg-primary-500 text-white' : 'bg-white/5 border border-white/10 hover:bg-white/10' ?>"><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($page < $totalPages): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="px-4 py-2 rounded-lg bg-white/5 border border-white/10 text-sm hover:bg-white/10">Next</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
