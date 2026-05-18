<?php
$pageTitle = 'Login';
require_once __DIR__ . '/includes/functions.php';
initSession();

if (isLoggedIn()) { redirect('/dashboard.php'); }

$errors = [];
$old = ['email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    }

    if (!checkRateLimit('login', 10)) {
        $errors[] = 'Too many login attempts. Please wait 15 minutes.';
    }

    $email = sanitizeEmail($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    $old['email'] = $email;

    if (empty($errors)) {
        if (empty($email) || empty($password)) {
            $errors[] = 'Email and password are required.';
        }
    }

    if (empty($errors)) {
        incrementRateLimit('login');
        $user = getUserByEmail($email);

        if (!$user) {
            $errors[] = 'Invalid email or password.';
        } elseif (!$user['is_active']) {
            $errors[] = 'Your account has been deactivated. Contact support.';
        } elseif (isAccountLocked($user)) {
            $errors[] = 'Account temporarily locked due to too many failed attempts. Try again later.';
        } elseif (!password_verify($password, $user['password'])) {
            incrementLoginAttempts($user['id']);
            $errors[] = 'Invalid email or password.';
        } else {
            resetRateLimit('login');
            loginUser($user, $remember);
            $redirectTo = $_SESSION['redirect_after_login'] ?? '/dashboard.php';
            unset($_SESSION['redirect_after_login']);
            setFlash('success', 'Welcome back, ' . $user['username'] . '!');
            redirect($redirectTo);
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="min-h-screen flex items-center justify-center px-4 py-20">
    <div class="absolute top-1/3 left-1/4 w-96 h-96 bg-primary-600/10 rounded-full blur-3xl"></div>
    <div class="absolute bottom-1/3 right-1/4 w-96 h-96 bg-purple-600/10 rounded-full blur-3xl"></div>

    <div class="w-full max-w-md relative gsap-fade-up">
        <div class="glass p-8 md:p-10">
            <div class="text-center mb-8">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-sign-in-alt text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold">Welcome Back</h1>
                <p class="text-gray-400 text-sm mt-1">Login to your <?= APP_NAME ?> account</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="bg-red-500/10 border border-red-500/20 rounded-xl p-4 mb-6">
                    <?php foreach ($errors as $error): ?>
                        <p class="text-red-400 text-sm flex items-center"><i class="fas fa-exclamation-circle mr-2 text-xs"></i><?= sanitize($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/login.php" class="space-y-4">
                <?= csrfField() ?>

                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Email</label>
                    <input type="email" name="email" value="<?= sanitize($old['email']) ?>" class="input-glass" placeholder="john@example.com" required>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Password</label>
                    <input type="password" name="password" class="input-glass" placeholder="Enter your password" required>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center text-sm text-gray-400 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-gray-600 bg-dark-800 text-primary-500 focus:ring-primary-500 mr-2">
                        Remember me
                    </label>
                    <a href="/forgot-password.php" class="text-sm text-primary-400 hover:text-primary-300">Forgot password?</a>
                </div>

                <button type="submit" class="btn-neon w-full py-3.5 mt-2">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    <span>Login</span>
                </button>
            </form>

            <p class="text-center text-sm text-gray-400 mt-6">
                Don't have an account? <a href="/signup.php" class="text-primary-400 hover:text-primary-300 font-medium">Sign Up</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
