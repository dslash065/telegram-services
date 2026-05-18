<?php
$pageTitle = 'Profile Settings';
require_once __DIR__ . '/includes/functions.php';
initSession();
requireLogin();

$user = getCurrentUser();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid security token.';
    }

    $action = $_POST['action'] ?? 'profile';

    if ($action === 'profile') {
        $fullName = sanitize($_POST['full_name'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');

        if (empty($errors)) {
            $db = getDB();
            $stmt = $db->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
            $stmt->execute([$fullName, $phone, $user['id']]);
            setFlash('success', 'Profile updated successfully.');
            redirect('/profile.php');
        }
    }

    if ($action === 'password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (!password_verify($currentPassword, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        }
        if (strlen($newPassword) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
            $db = getDB();
            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hash, $user['id']]);
            setFlash('success', 'Password changed successfully.');
            redirect('/profile.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="py-8 px-4">
    <div class="max-w-3xl mx-auto">
        <h1 class="text-2xl md:text-3xl font-bold mb-8 gsap-fade-up">Profile <span class="gradient-text">Settings</span></h1>

        <?php if (!empty($errors)): ?>
            <div class="bg-red-500/10 border border-red-500/20 rounded-xl p-4 mb-6">
                <?php foreach ($errors as $error): ?>
                    <p class="text-red-400 text-sm"><i class="fas fa-exclamation-circle mr-2"></i><?= sanitize($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Profile Card -->
        <div class="glass p-6 mb-6 gsap-fade-up">
            <div class="flex items-center mb-6">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center text-2xl font-bold mr-4">
                    <?= strtoupper(substr($user['username'], 0, 1)) ?>
                </div>
                <div>
                    <h2 class="text-lg font-bold"><?= sanitize($user['full_name'] ?: $user['username']) ?></h2>
                    <p class="text-sm text-gray-400"><?= sanitize($user['email']) ?></p>
                    <p class="text-xs text-gray-500">Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
                </div>
            </div>
        </div>

        <!-- Update Profile -->
        <div class="glass p-6 mb-6 gsap-fade-up">
            <h3 class="text-lg font-bold mb-4 flex items-center"><i class="fas fa-user text-primary-400 mr-2"></i>Update Profile</h3>
            <form method="POST" class="space-y-4">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="profile">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Username</label>
                        <input type="text" class="input-glass" value="<?= sanitize($user['username']) ?>" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Email</label>
                        <input type="email" class="input-glass" value="<?= sanitize($user['email']) ?>" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Full Name</label>
                        <input type="text" name="full_name" class="input-glass" value="<?= sanitize($user['full_name']) ?>" placeholder="Your full name">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Phone</label>
                        <input type="tel" name="phone" class="input-glass" value="<?= sanitize($user['phone'] ?? '') ?>" placeholder="+233 XX XXX XXXX">
                    </div>
                </div>

                <button type="submit" class="btn-neon px-6 py-2.5 text-sm"><i class="fas fa-save mr-2"></i><span>Save Changes</span></button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="glass p-6 gsap-fade-up">
            <h3 class="text-lg font-bold mb-4 flex items-center"><i class="fas fa-lock text-primary-400 mr-2"></i>Change Password</h3>
            <form method="POST" class="space-y-4">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="password">

                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Current Password</label>
                    <input type="password" name="current_password" class="input-glass" required>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">New Password</label>
                        <input type="password" name="new_password" class="input-glass" required minlength="8">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="input-glass" required>
                    </div>
                </div>

                <button type="submit" class="btn-neon px-6 py-2.5 text-sm"><i class="fas fa-key mr-2"></i><span>Change Password</span></button>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
