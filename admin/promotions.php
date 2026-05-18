<?php
$pageTitle = 'Promotions';
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $discountType = $_POST['discount_type'] ?? 'percentage';
        $discountValue = (float)($_POST['discount_value'] ?? 0);
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';
        $bannerText = sanitize($_POST['banner_text'] ?? '');
        $bannerColor = sanitize($_POST['banner_color'] ?? '#6366f1');
        $isPopup = isset($_POST['is_popup']) ? 1 : 0;

        if ($name && $discountValue > 0 && $startDate && $endDate) {
            $stmt = $db->prepare("INSERT INTO promotions (name, description, discount_type, discount_value, start_date, end_date, banner_text, banner_color, is_popup, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$name, $description, $discountType, $discountValue, $startDate, $endDate, $bannerText, $bannerColor, $isPopup]);
            logAdminAction($admin['id'], 'Create promotion', "Name: $name");
            setFlash('success', 'Promotion created successfully.');
            redirect('/admin/promotions.php');
        }
    }

    if ($action === 'toggle') {
        $promoId = (int)($_POST['promo_id'] ?? 0);
        if ($promoId) {
            $stmt = $db->prepare("UPDATE promotions SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$promoId]);
            logAdminAction($admin['id'], 'Toggle promotion', "Promo #$promoId");
            setFlash('success', 'Promotion status updated.');
        }
        redirect('/admin/promotions.php');
    }

    if ($action === 'delete') {
        $promoId = (int)($_POST['promo_id'] ?? 0);
        if ($promoId) {
            $stmt = $db->prepare("DELETE FROM promotions WHERE id = ?");
            $stmt->execute([$promoId]);
            logAdminAction($admin['id'], 'Delete promotion', "Promo #$promoId");
            setFlash('success', 'Promotion deleted.');
        }
        redirect('/admin/promotions.php');
    }
}

$promotions = $db->query("SELECT * FROM promotions ORDER BY created_at DESC")->fetchAll();
?>

<!-- Create Promotion Form -->
<div class="glass p-6 mb-6">
    <h3 class="text-lg font-bold mb-4"><i class="fas fa-plus text-primary-400 mr-2"></i>Create New Promotion</h3>
    <form method="POST" class="space-y-4">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Name</label>
                <input type="text" name="name" class="input-glass" placeholder="e.g. Black Friday Sale" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Description</label>
                <input type="text" name="description" class="input-glass" placeholder="Short description">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Discount Type</label>
                <select name="discount_type" class="input-glass">
                    <option value="percentage">Percentage (%)</option>
                    <option value="fixed">Fixed Amount (<?= APP_CURRENCY_SYMBOL ?>)</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Discount Value</label>
                <input type="number" name="discount_value" class="input-glass" step="0.01" min="0" placeholder="e.g. 20" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Start Date</label>
                <input type="datetime-local" name="start_date" class="input-glass" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">End Date</label>
                <input type="datetime-local" name="end_date" class="input-glass" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Banner Text</label>
                <input type="text" name="banner_text" class="input-glass" placeholder="e.g. 🔥 Black Friday: 50% OFF!">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Banner Color</label>
                <input type="color" name="banner_color" value="#6366f1" class="input-glass h-[42px]">
            </div>
        </div>

        <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" name="is_popup" class="w-4 h-4 rounded border-white/20 bg-white/5">
            <span class="text-sm">Show as popup notification</span>
        </label>

        <button type="submit" class="btn-neon px-6 py-2.5 text-sm"><i class="fas fa-plus mr-2"></i><span>Create Promotion</span></button>
    </form>
</div>

<!-- Existing Promotions -->
<div class="glass overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table-glass">
            <thead>
                <tr><th>Name</th><th>Discount</th><th>Period</th><th>Banner</th><th>Popup</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($promotions as $promo): ?>
                <?php
                $now = time();
                $start = strtotime($promo['start_date']);
                $end = strtotime($promo['end_date']);
                $isExpired = $now > $end;
                $isUpcoming = $now < $start;
                ?>
                <tr>
                    <td>
                        <div class="font-medium"><?= sanitize($promo['name']) ?></div>
                        <div class="text-xs text-gray-500"><?= sanitize($promo['description']) ?></div>
                    </td>
                    <td class="font-bold text-primary-400">
                        <?= $promo['discount_type'] === 'percentage' ? $promo['discount_value'] . '%' : formatCurrency((float)$promo['discount_value']) ?>
                    </td>
                    <td class="text-xs">
                        <?= date('M j, Y', $start) ?><br>to <?= date('M j, Y', $end) ?>
                        <?php if ($isExpired): ?><br><span class="text-red-400">Expired</span><?php elseif ($isUpcoming): ?><br><span class="text-yellow-400">Upcoming</span><?php else: ?><br><span class="text-green-400">Active</span><?php endif; ?>
                    </td>
                    <td class="text-xs max-w-[150px] truncate"><?= sanitize($promo['banner_text'] ?: '-') ?></td>
                    <td><?= $promo['is_popup'] ? '<span class="text-green-400"><i class="fas fa-check"></i></span>' : '-' ?></td>
                    <td><?= $promo['is_active'] ? statusBadge('success') : statusBadge('cancelled') ?></td>
                    <td>
                        <div class="flex gap-1">
                            <form method="POST" class="inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="promo_id" value="<?= $promo['id'] ?>">
                                <button type="submit" class="text-xs px-2 py-1 rounded bg-blue-500/20 text-blue-400 hover:bg-blue-500/30"><?= $promo['is_active'] ? 'Disable' : 'Enable' ?></button>
                            </form>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this promotion?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="promo_id" value="<?= $promo['id'] ?>">
                                <button type="submit" class="text-xs px-2 py-1 rounded bg-red-500/20 text-red-400 hover:bg-red-500/30">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
