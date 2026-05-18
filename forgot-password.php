<?php
$pageTitle = 'Forgot Password';
require_once __DIR__ . '/includes/functions.php';
initSession();

if (isLoggedIn()) { redirect('/dashboard.php'); }

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid security token.';
    }
    if (!checkRateLimit('forgot_password', 3)) {
        $errors[] = 'Too many attempts. Please wait 15 minutes.';
    }

    $email = sanitizeEmail($_POST['email'] ?? '');

    if (empty($errors)) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
    }

    if (empty($errors)) {
        incrementRateLimit('forgot_password');
        $user = getUserByEmail($email);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $db = getDB();
            $stmt = $db->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?");
            $stmt->execute([password_hash($token, PASSWORD_DEFAULT), $expires, $user['id']]);
            // In production, send email with reset link containing $token
        }
        $success = true;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="min-h-screen flex items-center justify-center px-4 py-20">
    <div class="absolute top-1/3 left-1/4 w-96 h-96 bg-primary-600/10 rounded-full blur-3xl"></div>

    <div class="w-full max-w-md relative gsap-fade-up">
        <div class="glass p-8 md:p-10">
            <div class="text-center mb-8">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-key text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold">Forgot Password</h1>
                <p class="text-gray-400 text-sm mt-1">Enter your email to reset your password</p>
            </div>

            <?php if ($success): ?>
                <div class="bg-green-500/10 border border-green-500/20 rounded-xl p-6 text-center">
                    <i class="fas fa-check-circle text-green-400 text-3xl mb-3"></i>
                    <p class="text-green-400 font-medium">If an account exists with that email, you will receive a password reset link.</p>
                    <a href="/login.php" class="inline-block mt-4 text-sm text-primary-400 hover:text-primary-300">Back to Login</a>
                </div>
            <?php else: ?>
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
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Email Address</label>
                        <input type="email" name="email" class="input-glass" placeholder="john@example.com" required>
                    </div>
                    <button type="submit" class="btn-neon w-full py-3.5">
                        <i class="fas fa-paper-plane mr-2"></i>
                        <span>Send Reset Link</span>
                    </button>
                </form>

                <p class="text-center text-sm text-gray-400 mt-6">
                    Remember your password? <a href="/login.php" class="text-primary-400 hover:text-primary-300 font-medium">Login</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
