<?php
$pageTitle = 'Coupon Codes';
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $discountType = $_POST['discount_type'] ?? 'percentage';
        $discountValue = (float)($_POST['discount_value'] ?? 0);
        $minOrder = (float)($_POST['min_order'] ?? 0);
        $maxUses = (int)($_POST['max_uses'] ?? 0);
        $expiresAt = $_POST['expires_at'] ?? '';

        if ($code && $discountValue > 0) {
            $existing = $db->prepare("SELECT id FROM coupons WHERE code = ?");
            $existing->execute([$code]);
            if ($existing->fetch()) {
                setFlash('error', 'Coupon code already exists.');
            } else {
                $stmt = $db->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_uses, expires_at, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([$code, $discountType, $discountValue, $minOrder, $maxUses ?: null, $expiresAt ?: null]);
                logAdminAction($admin['id'], 'Create coupon', "Code: $code");
                setFlash('success', 'Coupon created successfully.');
            }
        }
        redirect('/admin/coupons.php');
    }

    if ($action === 'toggle') {
        $couponId = (int)($_POST['coupon_id'] ?? 0);
        if ($couponId) {
            $stmt = $db->prepare("UPDATE coupons SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$couponId]);
            logAdminAction($admin['id'], 'Toggle coupon', "Coupon #$couponId");
            setFlash('success', 'Coupon status updated.');
        }
        redirect('/admin/coupons.php');
    }

    if ($action === 'delete') {
        $couponId = (int)($_POST['coupon_id'] ?? 0);
        if ($couponId) {
            $stmt = $db->prepare("DELETE FROM coupons WHERE id = ?");
            $stmt->execute([$couponId]);
            logAdminAction($admin['id'], 'Delete coupon', "Coupon #$couponId");
            setFlash('success', 'Coupon deleted.');
        }
        redirect('/admin/coupons.php');
    }
}

$coupons = $db->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();
?>

<!-- Create Coupon -->
<div class="glass p-6 mb-6">
    <h3 class="text-lg font-bold mb-4"><i class="fas fa-ticket-alt text-primary-400 mr-2"></i>Create New Coupon</h3>
    <form method="POST" class="space-y-4">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Coupon Code</label>
                <input type="text" name="code" class="input-glass uppercase" placeholder="e.g. SAVE20" required>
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
                <input type="number" name="discount_value" class="input-glass" step="0.01" min="0" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Min Order Amount</label>
                <input type="number" name="min_order" class="input-glass" step="0.01" min="0" value="0">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Max Uses (0 = unlimited)</label>
                <input type="number" name="max_uses" class="input-glass" min="0" value="0">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Expires At</label>
                <input type="datetime-local" name="expires_at" class="input-glass">
            </div>
        </div>

        <button type="submit" class="btn-neon px-6 py-2.5 text-sm"><i class="fas fa-plus mr-2"></i><span>Create Coupon</span></button>
    </form>
</div>

<!-- Existing Coupons -->
<div class="glass overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table-glass">
            <thead>
                <tr><th>Code</th><th>Discount</th><th>Min Order</th><th>Uses</th><th>Expires</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($coupons as $coupon): ?>
                <?php $isExpired = $coupon['expires_at'] && strtotime($coupon['expires_at']) < time(); ?>
                <tr class="<?= $isExpired ? 'opacity-50' : '' ?>">
                    <td class="font-mono font-bold text-primary-400"><?= sanitize($coupon['code']) ?></td>
                    <td class="font-medium">
                        <?= $coupon['discount_type'] === 'percentage' ? $coupon['discount_value'] . '%' : formatCurrency((float)$coupon['discount_value']) ?>
                    </td>
                    <td class="text-sm"><?= (float)$coupon['min_order_amount'] > 0 ? formatCurrency((float)$coupon['min_order_amount']) : '-' ?></td>
                    <td class="text-sm"><?= (int)$coupon['used_count'] ?> / <?= $coupon['max_uses'] ? $coupon['max_uses'] : '∞' ?></td>
                    <td class="text-xs">
                        <?= $coupon['expires_at'] ? date('M j, Y', strtotime($coupon['expires_at'])) : 'Never' ?>
                        <?php if ($isExpired): ?><br><span class="text-red-400">Expired</span><?php endif; ?>
                    </td>
                    <td><?= $coupon['is_active'] && !$isExpired ? statusBadge('success') : statusBadge('cancelled') ?></td>
                    <td>
                        <div class="flex gap-1">
                            <form method="POST" class="inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="coupon_id" value="<?= $coupon['id'] ?>">
                                <button type="submit" class="text-xs px-2 py-1 rounded bg-blue-500/20 text-blue-400 hover:bg-blue-500/30"><?= $coupon['is_active'] ? 'Disable' : 'Enable' ?></button>
                            </form>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this coupon?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="coupon_id" value="<?= $coupon['id'] ?>">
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
