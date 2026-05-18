<?php
$pageTitle = 'Manage Users';
require_once __DIR__ . '/includes/header.php';

$db = getDB();
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($action === 'toggle_status' && $userId) {
        $stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$userId]);
        logAdminAction($admin['id'], 'Toggle user status', "User ID: $userId");
        setFlash('success', 'User status updated.');
        redirect('/admin/users.php?' . http_build_query($_GET));
    }
}

$where = '';
$params = [];
if ($search) {
    $where = "WHERE username LIKE ? OR email LIKE ? OR full_name LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$totalUsers = (int)$db->prepare("SELECT COUNT(*) FROM users $where")->execute($params) ? $db->query("SELECT FOUND_ROWS()")->fetchColumn() : 0;
$stmt = $db->prepare("SELECT SQL_CALC_FOUND_ROWS * FROM users $where ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params, [$perPage, $offset]));
$users = $stmt->fetchAll();
$totalUsers = (int)$db->query("SELECT FOUND_ROWS()")->fetchColumn();
$totalPages = max(1, (int)ceil($totalUsers / $perPage));
?>

<!-- Search -->
<div class="flex flex-col md:flex-row items-center justify-between gap-4 mb-6">
    <form method="GET" class="flex gap-2 flex-1 max-w-md">
        <input type="text" name="search" value="<?= sanitize($search) ?>" class="input-glass flex-1" placeholder="Search users...">
        <button type="submit" class="btn-neon px-4 py-2 text-sm"><i class="fas fa-search"></i></button>
    </form>
    <div class="text-sm text-gray-400"><?= number_format($totalUsers) ?> users</div>
</div>

<!-- Users Table -->
<div class="glass overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table-glass">
            <thead>
                <tr><th>ID</th><th>Username</th><th>Email</th><th>Full Name</th><th>Orders</th><th>Total Spent</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <?php
                $stmtO = $db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                $stmtO->execute([$u['id']]);
                $orderCount = $stmtO->fetchColumn();
                $stmtS = $db->prepare("SELECT COALESCE(SUM(final_amount),0) FROM orders WHERE user_id = ? AND payment_status='paid'");
                $stmtS->execute([$u['id']]);
                $spent = (float)$stmtS->fetchColumn();
                ?>
                <tr>
                    <td class="text-xs">#<?= $u['id'] ?></td>
                    <td class="font-medium"><?= sanitize($u['username']) ?></td>
                    <td class="text-sm"><?= sanitize($u['email']) ?></td>
                    <td class="text-sm"><?= sanitize($u['full_name'] ?: '-') ?></td>
                    <td class="text-sm"><?= $orderCount ?></td>
                    <td class="text-sm font-medium"><?= formatCurrency($spent) ?></td>
                    <td><?= $u['is_active'] ? statusBadge('success') : statusBadge('cancelled') ?></td>
                    <td class="text-xs text-gray-500"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <form method="POST" class="inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button type="submit" class="text-xs px-3 py-1 rounded-lg <?= $u['is_active'] ? 'bg-red-500/20 text-red-400 hover:bg-red-500/30' : 'bg-green-500/20 text-green-400 hover:bg-green-500/30' ?> transition-colors">
                                <?= $u['is_active'] ? 'Disable' : 'Enable' ?>
                            </button>
                        </form>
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
