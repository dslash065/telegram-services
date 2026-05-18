<?php
$pageTitle = 'Services & Pricing';
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_package') {
        $packageId = (int)($_POST['package_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($packageId && $price > 0) {
            $stmt = $db->prepare("UPDATE service_packages SET price = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$price, $isActive, $packageId]);
            logAdminAction($admin['id'], 'Update package price', "Package #$packageId -> $price");
            setFlash('success', 'Package updated successfully.');
        }
        redirect('/admin/services.php');
    }

    if ($action === 'toggle_service') {
        $serviceId = (int)($_POST['service_id'] ?? 0);
        if ($serviceId) {
            $stmt = $db->prepare("UPDATE services SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$serviceId]);
            logAdminAction($admin['id'], 'Toggle service', "Service #$serviceId");
            setFlash('success', 'Service status updated.');
        }
        redirect('/admin/services.php');
    }
}

$services = $db->query("SELECT * FROM services ORDER BY sort_order ASC")->fetchAll();
?>

<div class="space-y-6">
    <?php foreach ($services as $service): ?>
    <div class="glass p-6">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-primary-500/20 flex items-center justify-center">
                    <i class="fas <?= $service['icon'] ?? 'fa-box' ?> text-primary-400"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold"><?= sanitize($service['name']) ?></h3>
                    <p class="text-xs text-gray-400"><?= sanitize($service['slug']) ?></p>
                </div>
            </div>
            <form method="POST" class="inline">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="toggle_service">
                <input type="hidden" name="service_id" value="<?= $service['id'] ?>">
                <button type="submit" class="text-sm px-4 py-2 rounded-lg <?= $service['is_active'] ? 'bg-green-500/20 text-green-400' : 'bg-red-500/20 text-red-400' ?> hover:opacity-80 transition-opacity">
                    <?= $service['is_active'] ? 'Active' : 'Disabled' ?>
                </button>
            </form>
        </div>

        <?php
        $stmt = $db->prepare("SELECT * FROM service_packages WHERE service_id = ? ORDER BY sort_order ASC");
        $stmt->execute([$service['id']]);
        $packages = $stmt->fetchAll();
        ?>

        <div class="overflow-x-auto">
            <table class="table-glass">
                <thead>
                    <tr><th>Package</th><th>Quantity</th><th>Current Price</th><th>New Price</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($packages as $pkg): ?>
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="update_package">
                        <input type="hidden" name="package_id" value="<?= $pkg['id'] ?>">
                        <tr>
                            <td class="font-medium"><?= sanitize($pkg['name']) ?></td>
                            <td class="text-sm"><?= number_format($pkg['quantity']) ?></td>
                            <td class="font-bold text-primary-400"><?= formatCurrency((float)$pkg['price']) ?></td>
                            <td><input type="number" name="price" value="<?= $pkg['price'] ?>" step="0.01" min="0" class="input-glass w-28 text-sm"></td>
                            <td>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_active" <?= $pkg['is_active'] ? 'checked' : '' ?> class="w-4 h-4 rounded border-white/20 bg-white/5">
                                    <span class="text-xs"><?= $pkg['is_active'] ? 'Active' : 'Off' ?></span>
                                </label>
                            </td>
                            <td><button type="submit" class="btn-neon px-3 py-1.5 text-xs"><span>Update</span></button></td>
                        </tr>
                    </form>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
