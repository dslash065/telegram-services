<?php
$pageTitle = 'Activity Logs';
require_once __DIR__ . '/includes/header.php';

$db = getDB();
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;
$offset = ($page - 1) * $perPage;

$where = '';
$params = [];
if ($search) {
    $where = "WHERE l.action LIKE ? OR l.details LIKE ? OR a.username LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$stmt = $db->prepare("SELECT SQL_CALC_FOUND_ROWS l.*, a.username as admin_name 
    FROM admin_logs l 
    LEFT JOIN admin_users a ON l.admin_id = a.id 
    $where ORDER BY l.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$logs = $stmt->fetchAll();
$totalLogs = (int)$db->query("SELECT FOUND_ROWS()")->fetchColumn();
$totalPages = max(1, (int)ceil($totalLogs / $perPage));
?>

<!-- Search -->
<div class="flex flex-col md:flex-row items-center justify-between gap-4 mb-6">
    <form method="GET" class="flex gap-2 flex-1 max-w-md">
        <input type="text" name="search" value="<?= sanitize($search) ?>" class="input-glass flex-1" placeholder="Search logs...">
        <button type="submit" class="btn-neon px-4 py-2 text-sm"><i class="fas fa-search"></i></button>
    </form>
    <div class="text-sm text-gray-400"><?= number_format($totalLogs) ?> log entries</div>
</div>

<!-- Logs Table -->
<div class="glass overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table-glass">
            <thead>
                <tr><th>ID</th><th>Admin</th><th>Action</th><th>Details</th><th>IP Address</th><th>Date</th></tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td class="text-xs text-gray-500">#<?= $log['id'] ?></td>
                    <td class="text-sm font-medium"><?= sanitize($log['admin_name'] ?? 'System') ?></td>
                    <td>
                        <span class="text-xs px-2 py-1 rounded-full bg-primary-500/20 text-primary-400"><?= sanitize($log['action']) ?></span>
                    </td>
                    <td class="text-sm max-w-[300px] truncate text-gray-400"><?= sanitize($log['details'] ?? '-') ?></td>
                    <td class="text-xs font-mono text-gray-500"><?= sanitize($log['ip_address'] ?? '-') ?></td>
                    <td class="text-xs text-gray-500"><?= date('M j, Y H:i:s', strtotime($log['created_at'])) ?></td>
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
