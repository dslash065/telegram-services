<?php
$pageTitle = 'Broadcasts';
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = sanitize($_POST['title'] ?? '');
        $message = sanitize($_POST['message'] ?? '');
        $type = $_POST['type'] ?? 'info';
        $link = sanitize($_POST['link'] ?? '');

        if ($title && $message) {
            // Insert broadcast record
            $stmt = $db->prepare("INSERT INTO broadcasts (admin_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$admin['id'], $title, $message, $type, $link]);

            // Send notification to all active users
            $users = $db->query("SELECT id FROM users WHERE is_active = 1")->fetchAll();
            $notifStmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, link, is_global) VALUES (?, ?, ?, ?, ?, 1)");
            foreach ($users as $u) {
                $notifStmt->execute([$u['id'], $title, $message, $type, $link]);
            }

            logAdminAction($admin['id'], 'Send broadcast', "Title: $title, Sent to " . count($users) . " users");
            setFlash('success', 'Broadcast sent to ' . count($users) . ' users.');
            redirect('/admin/broadcasts.php');
        }
    }

    if ($action === 'delete') {
        $broadcastId = (int)($_POST['broadcast_id'] ?? 0);
        if ($broadcastId) {
            $stmt = $db->prepare("DELETE FROM broadcasts WHERE id = ?");
            $stmt->execute([$broadcastId]);
            logAdminAction($admin['id'], 'Delete broadcast', "Broadcast #$broadcastId");
            setFlash('success', 'Broadcast deleted.');
        }
        redirect('/admin/broadcasts.php');
    }
}

$broadcasts = $db->query("SELECT b.*, a.username as admin_name FROM broadcasts b LEFT JOIN admin_users a ON b.admin_id = a.id ORDER BY b.created_at DESC LIMIT 50")->fetchAll();
?>

<!-- Create Broadcast -->
<div class="glass p-6 mb-6">
    <h3 class="text-lg font-bold mb-4"><i class="fas fa-bullhorn text-primary-400 mr-2"></i>Send Broadcast to All Users</h3>
    <form method="POST" class="space-y-4">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Title</label>
                <input type="text" name="title" class="input-glass" placeholder="Notification title" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Type</label>
                <select name="type" class="input-glass">
                    <option value="info">Info</option>
                    <option value="success">Success</option>
                    <option value="warning">Warning</option>
                    <option value="promo">Promo</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1.5">Message</label>
            <textarea name="message" class="input-glass" rows="3" placeholder="Write your broadcast message..." required></textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1.5">Link (optional)</label>
            <input type="text" name="link" class="input-glass" placeholder="e.g. /services.php">
        </div>

        <button type="submit" class="btn-neon px-6 py-2.5 text-sm" onclick="return confirm('Send this broadcast to all users?')">
            <i class="fas fa-paper-plane mr-2"></i><span>Send Broadcast</span>
        </button>
    </form>
</div>

<!-- Past Broadcasts -->
<div class="glass overflow-hidden">
    <h3 class="text-lg font-bold p-6 pb-4">Past Broadcasts</h3>
    <div class="overflow-x-auto">
        <table class="table-glass">
            <thead>
                <tr><th>Title</th><th>Message</th><th>Type</th><th>Sent By</th><th>Date</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($broadcasts as $bc): ?>
                <tr>
                    <td class="font-medium"><?= sanitize($bc['title']) ?></td>
                    <td class="text-sm max-w-[200px] truncate"><?= sanitize($bc['message']) ?></td>
                    <td><?= statusBadge($bc['type']) ?></td>
                    <td class="text-sm"><?= sanitize($bc['admin_name'] ?? 'System') ?></td>
                    <td class="text-xs text-gray-500"><?= date('M j, Y H:i', strtotime($bc['created_at'])) ?></td>
                    <td>
                        <form method="POST" class="inline" onsubmit="return confirm('Delete this broadcast?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="broadcast_id" value="<?= $bc['id'] ?>">
                            <button type="submit" class="text-xs px-2 py-1 rounded bg-red-500/20 text-red-400 hover:bg-red-500/30">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
