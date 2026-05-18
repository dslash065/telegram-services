<?php
$pageTitle = 'Payment Logs';
require_once __DIR__ . '/includes/header.php';

$db = getDB();
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = "WHERE 1=1";
$params = [];
if ($search) {
    $where .= " AND (p.reference LIKE ? OR p.paystack_reference LIKE ? OR u.username LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($statusFilter) {
    $where .= " AND p.status = ?";
    $params[] = $statusFilter;
}

$stmt = $db->prepare("SELECT SQL_CALC_FOUND_ROWS p.*, u.username, o.order_id 
    FROM payments p 
    LEFT JOIN users u ON p.user_id = u.id 
    LEFT JOIN orders o ON p.order_id = o.id 
    $where ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$payments = $stmt->fetchAll();
$totalPayments = (int)$db->query("SELECT FOUND_ROWS()")->fetchColumn();
$totalPages = max(1, (int)ceil($totalPayments / $perPage));

$totalSuccess = (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='success'")->fetchColumn();
$totalPending = (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='pending'")->fetchColumn();
?>

<!-- Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="glass p-4 text-center">
        <p class="text-xs text-gray-400">Total Successful</p>
        <p class="text-xl font-bold text-green-400"><?= formatCurrency($totalSuccess) ?></p>
    </div>
    <div class="glass p-4 text-center">
        <p class="text-xs text-gray-400">Total Pending</p>
        <p class="text-xl font-bold text-yellow-400"><?= formatCurrency($totalPending) ?></p>
    </div>
    <div class="glass p-4 text-center">
        <p class="text-xs text-gray-400">Total Transactions</p>
        <p class="text-xl font-bold"><?= number_format($totalPayments) ?></p>
    </div>
</div>

<!-- Filters -->
<div class="flex flex-col md:flex-row items-center justify-between gap-4 mb-6">
    <form method="GET" class="flex gap-2 flex-1 max-w-md">
        <input type="text" name="search" value="<?= sanitize($search) ?>" class="input-glass flex-1" placeholder="Search payments...">
        <select name="status" class="input-glass w-36" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="success" <?= $statusFilter === 'success' ? 'selected' : '' ?>>Success</option>
            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="failed" <?= $statusFilter === 'failed' ? 'selected' : '' ?>>Failed</option>
        </select>
        <button type="submit" class="btn-neon px-4 py-2 text-sm"><i class="fas fa-search"></i></button>
    </form>
</div>

<!-- Payments Table -->
<div class="glass overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table-glass">
            <thead>
                <tr><th>Reference</th><th>User</th><th>Order</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th></tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                <tr>
                    <td class="font-mono text-xs"><?= sanitize($p['reference']) ?></td>
                    <td class="text-sm"><?= sanitize($p['username'] ?? 'N/A') ?></td>
                    <td class="text-xs font-mono"><?= sanitize($p['order_id'] ?? '-') ?></td>
                    <td class="font-medium"><?= formatCurrency((float)$p['amount']) ?></td>
                    <td class="text-xs uppercase"><?= sanitize($p['payment_method']) ?></td>
                    <td><?= statusBadge($p['status']) ?></td>
                    <td class="text-xs text-gray-500"><?= date('M j, Y H:i', strtotime($p['created_at'])) ?></td>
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
