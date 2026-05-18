<?php
$pageTitle = 'Reset Password';
require_once __DIR__ . '/includes/functions.php';
initSession();

$token = $_GET['token'] ?? '';
$errors = [];
$success = false;

if (empty($token)) {
    redirect('/forgot-password.php');
}

// Verify token
$db = getDB();
$stmt = $db->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_token_expires > NOW() LIMIT 1");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('error', 'Invalid or expired reset link. Please request a new one.');
    redirect('/forgot-password.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid security token.';
    }

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $stmt = $db->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE id = ?");
        $stmt->execute([$hash, $user['id']]);

        createNotification($user['id'], 'Password Reset', 'Your password has been reset successfully.', 'success');

        setFlash('success', 'Password reset successfully! You can now login.');
        redirect('/login.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="min-h-[70vh] flex items-center justify-center px-4 py-20">
    <div class="w-full max-w-md gsap-scale">
        <div class="glass p-8 md:p-10">
            <div class="text-center mb-8">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-key text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold">Reset Password</h1>
                <p class="text-gray-400 text-sm mt-1">Enter your new password</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="bg-red-500/10 border border-red-500/20 rounded-xl p-4 mb-6">
                    <?php foreach ($errors as $error): ?>
                        <p class="text-red-400 text-sm"><i class="fas fa-exclamation-circle mr-2"></i><?= sanitize($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <?= csrfField() ?>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">New Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500"><i class="fas fa-lock"></i></span>
                        <input type="password" name="password" class="input-glass pl-10" placeholder="Min. 8 characters" required minlength="8">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Confirm Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500"><i class="fas fa-lock"></i></span>
                        <input type="password" name="confirm_password" class="input-glass pl-10" placeholder="Repeat password" required>
                    </div>
                </div>
                <button type="submit" class="btn-neon w-full py-3.5"><i class="fas fa-check mr-2"></i><span>Reset Password</span></button>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
