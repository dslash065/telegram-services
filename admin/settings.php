<?php
$pageTitle = 'Settings';
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_settings') {
        $settings = [
            'site_name' => sanitize($_POST['site_name'] ?? ''),
            'site_description' => sanitize($_POST['site_description'] ?? ''),
            'contact_email' => sanitize($_POST['contact_email'] ?? ''),
            'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0',
            'registration_enabled' => isset($_POST['registration_enabled']) ? '1' : '0',
            'paystack_public_key' => sanitize($_POST['paystack_public_key'] ?? ''),
            'homepage_banner_text' => sanitize($_POST['homepage_banner_text'] ?? ''),
            'homepage_banner_active' => isset($_POST['homepage_banner_active']) ? '1' : '0',
            'homepage_banner_link' => sanitize($_POST['homepage_banner_link'] ?? ''),
        ];

        foreach ($settings as $key => $value) {
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $value, $value]);
        }

        logAdminAction($admin['id'], 'Update settings', 'Site settings updated');
        setFlash('success', 'Settings updated successfully.');
        redirect('/admin/settings.php');
    }

    if ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (!password_verify($currentPassword, $admin['password'])) {
            setFlash('error', 'Current password is incorrect.');
        } elseif (strlen($newPassword) < 8) {
            setFlash('error', 'New password must be at least 8 characters.');
        } elseif ($newPassword !== $confirmPassword) {
            setFlash('error', 'Passwords do not match.');
        } else {
            $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
            $stmt = $db->prepare("UPDATE admin_users SET password = ? WHERE id = ?");
            $stmt->execute([$hash, $admin['id']]);
            logAdminAction($admin['id'], 'Change password', 'Admin password changed');
            setFlash('success', 'Password changed successfully.');
        }
        redirect('/admin/settings.php');
    }

    if ($action === 'create_admin') {
        $username = sanitize($_POST['admin_username'] ?? '');
        $email = sanitize($_POST['admin_email'] ?? '');
        $password = $_POST['admin_password'] ?? '';
        $role = $_POST['admin_role'] ?? 'moderator';

        if ($username && $email && strlen($password) >= 8) {
            $existing = $db->prepare("SELECT id FROM admin_users WHERE username = ? OR email = ?");
            $existing->execute([$username, $email]);
            if ($existing->fetch()) {
                setFlash('error', 'Admin username or email already exists.');
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
                $stmt = $db->prepare("INSERT INTO admin_users (username, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$username, $email, $hash, $role]);
                logAdminAction($admin['id'], 'Create admin', "Username: $username, Role: $role");
                setFlash('success', 'Admin user created.');
            }
        }
        redirect('/admin/settings.php');
    }
}

// Load settings
function getSetting(string $key, string $default = ''): string {
    global $db;
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

$adminUsers = $db->query("SELECT id, username, email, role, last_login, is_active, created_at FROM admin_users ORDER BY id ASC")->fetchAll();
?>

<!-- Site Settings -->
<div class="glass p-6 mb-6">
    <h3 class="text-lg font-bold mb-4"><i class="fas fa-cog text-primary-400 mr-2"></i>Site Settings</h3>
    <form method="POST" class="space-y-4">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="update_settings">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Site Name</label>
                <input type="text" name="site_name" class="input-glass" value="<?= sanitize(getSetting('site_name', APP_NAME)) ?>">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Contact Email</label>
                <input type="email" name="contact_email" class="input-glass" value="<?= sanitize(getSetting('contact_email')) ?>">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Site Description</label>
                <textarea name="site_description" class="input-glass" rows="2"><?= sanitize(getSetting('site_description')) ?></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Paystack Public Key</label>
                <input type="text" name="paystack_public_key" class="input-glass font-mono text-xs" value="<?= sanitize(getSetting('paystack_public_key', PAYSTACK_PUBLIC_KEY)) ?>">
            </div>
        </div>

        <div class="flex flex-wrap gap-6 pt-2">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="maintenance_mode" <?= getSetting('maintenance_mode') === '1' ? 'checked' : '' ?> class="w-4 h-4 rounded border-white/20 bg-white/5">
                <span class="text-sm">Maintenance Mode</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="registration_enabled" <?= getSetting('registration_enabled', '1') === '1' ? 'checked' : '' ?> class="w-4 h-4 rounded border-white/20 bg-white/5">
                <span class="text-sm">Registration Enabled</span>
            </label>
        </div>

        <h4 class="text-md font-bold pt-4">Homepage Banner</h4>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Banner Text</label>
                <input type="text" name="homepage_banner_text" class="input-glass" value="<?= sanitize(getSetting('homepage_banner_text')) ?>" placeholder="e.g. 🔥 Black Friday Sale: 50% OFF all services!">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Banner Link</label>
                <input type="text" name="homepage_banner_link" class="input-glass" value="<?= sanitize(getSetting('homepage_banner_link')) ?>" placeholder="/services.php">
            </div>
            <label class="flex items-center gap-2 cursor-pointer self-end pb-2">
                <input type="checkbox" name="homepage_banner_active" <?= getSetting('homepage_banner_active') === '1' ? 'checked' : '' ?> class="w-4 h-4 rounded border-white/20 bg-white/5">
                <span class="text-sm">Banner Active</span>
            </label>
        </div>

        <button type="submit" class="btn-neon px-6 py-2.5 text-sm"><i class="fas fa-save mr-2"></i><span>Save Settings</span></button>
    </form>
</div>

<!-- Change Admin Password -->
<div class="glass p-6 mb-6">
    <h3 class="text-lg font-bold mb-4"><i class="fas fa-lock text-primary-400 mr-2"></i>Change Admin Password</h3>
    <form method="POST" class="space-y-4">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="change_password">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Current Password</label>
                <input type="password" name="current_password" class="input-glass" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">New Password</label>
                <input type="password" name="new_password" class="input-glass" required minlength="8">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Confirm Password</label>
                <input type="password" name="confirm_password" class="input-glass" required>
            </div>
        </div>
        <button type="submit" class="btn-neon px-6 py-2.5 text-sm"><i class="fas fa-key mr-2"></i><span>Change Password</span></button>
    </form>
</div>

<!-- Admin Users -->
<div class="glass p-6 mb-6">
    <h3 class="text-lg font-bold mb-4"><i class="fas fa-user-shield text-primary-400 mr-2"></i>Admin Users</h3>

    <div class="overflow-x-auto mb-6">
        <table class="table-glass">
            <thead>
                <tr><th>Username</th><th>Email</th><th>Role</th><th>Last Login</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php foreach ($adminUsers as $au): ?>
                <tr>
                    <td class="font-medium"><?= sanitize($au['username']) ?></td>
                    <td class="text-sm"><?= sanitize($au['email']) ?></td>
                    <td class="text-sm"><?= ucfirst(str_replace('_', ' ', $au['role'])) ?></td>
                    <td class="text-xs text-gray-500"><?= $au['last_login'] ? date('M j, Y H:i', strtotime($au['last_login'])) : 'Never' ?></td>
                    <td><?= $au['is_active'] ? statusBadge('success') : statusBadge('cancelled') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h4 class="text-md font-bold mb-3">Add New Admin</h4>
    <form method="POST" class="space-y-4">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create_admin">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Username</label>
                <input type="text" name="admin_username" class="input-glass" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Email</label>
                <input type="email" name="admin_email" class="input-glass" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Password</label>
                <input type="password" name="admin_password" class="input-glass" required minlength="8">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Role</label>
                <select name="admin_role" class="input-glass">
                    <option value="super_admin">Super Admin</option>
                    <option value="moderator">Moderator</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn-neon px-6 py-2.5 text-sm"><i class="fas fa-user-plus mr-2"></i><span>Create Admin</span></button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
