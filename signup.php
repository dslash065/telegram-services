<?php
$pageTitle = 'Create Account';
require_once __DIR__ . '/includes/functions.php';
initSession();

if (isLoggedIn()) { redirect('/dashboard.php'); }

$errors = [];
$old = ['username' => '', 'email' => '', 'full_name' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    }

    if (!checkRateLimit('signup')) {
        $errors[] = 'Too many attempts. Please wait 15 minutes.';
    }

    $username = trim($_POST['username'] ?? '');
    $email = sanitizeEmail($_POST['email'] ?? '');
    $fullName = sanitize($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $old = ['username' => $username, 'email' => $email, 'full_name' => $fullName];

    if (empty($errors)) {
        if (strlen($username) < 3 || strlen($username) > 50) {
            $errors[] = 'Username must be 3-50 characters.';
        }
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'Username can only contain letters, numbers, and underscores.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Passwords do not match.';
        }
        if (getUserByUsername($username)) {
            $errors[] = 'Username is already taken.';
        }
        if (getUserByEmail($email)) {
            $errors[] = 'Email is already registered.';
        }
    }

    if (empty($errors)) {
        incrementRateLimit('signup');
        $userId = createUser($username, $email, $password, $fullName);
        if ($userId) {
            createNotification($userId, 'Welcome to ' . APP_NAME . '!', 'Your account has been created successfully. Start exploring our services!', 'success', '/services.php');
            $user = getUserById($userId);
            loginUser($user);
            setFlash('success', 'Account created successfully! Welcome to ' . APP_NAME . '!');
            redirect('/dashboard.php');
        } else {
            $errors[] = 'Failed to create account. Please try again.';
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
                    <i class="fas fa-user-plus text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold">Create Account</h1>
                <p class="text-gray-400 text-sm mt-1">Join <?= APP_NAME ?> and start growing</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="bg-red-500/10 border border-red-500/20 rounded-xl p-4 mb-6">
                    <?php foreach ($errors as $error): ?>
                        <p class="text-red-400 text-sm flex items-center"><i class="fas fa-exclamation-circle mr-2 text-xs"></i><?= sanitize($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/signup.php" class="space-y-4">
                <?= csrfField() ?>

                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Full Name</label>
                    <input type="text" name="full_name" value="<?= sanitize($old['full_name']) ?>" class="input-glass" placeholder="John Doe">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Username <span class="text-red-400">*</span></label>
                    <input type="text" name="username" value="<?= sanitize($old['username']) ?>" class="input-glass" placeholder="johndoe" required>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Email <span class="text-red-400">*</span></label>
                    <input type="email" name="email" value="<?= sanitize($old['email']) ?>" class="input-glass" placeholder="john@example.com" required>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Password <span class="text-red-400">*</span></label>
                    <input type="password" name="password" class="input-glass" placeholder="Min. 8 characters" required minlength="8">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Confirm Password <span class="text-red-400">*</span></label>
                    <input type="password" name="password_confirm" class="input-glass" placeholder="Repeat password" required>
                </div>

                <button type="submit" class="btn-neon w-full py-3.5 mt-2">
                    <i class="fas fa-user-plus mr-2"></i>
                    <span>Create Account</span>
                </button>
            </form>

            <p class="text-center text-sm text-gray-400 mt-6">
                Already have an account? <a href="/login.php" class="text-primary-400 hover:text-primary-300 font-medium">Login</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
