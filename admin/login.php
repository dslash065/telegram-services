<?php
$pageTitle = 'Admin Login';
require_once __DIR__ . '/includes/auth.php';
initAdminSession();

if (isAdminLoggedIn()) { redirect('/admin/'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid security token.';
    }
    if (!checkRateLimit('admin_login', 5)) {
        $errors[] = 'Too many attempts. Please wait 15 minutes.';
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($errors)) {
        incrementRateLimit('admin_login');
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM admin_users WHERE username = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            resetRateLimit('admin_login');
            loginAdmin($admin);
            logAdminAction($admin['id'], 'Login', 'Admin logged in');
            redirect('/admin/');
        } else {
            $errors[] = 'Invalid credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-dark-950 text-white font-sans antialiased min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-md">
        <div class="glass p-8 md:p-10">
            <div class="text-center mb-8">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-shield-alt text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold">Admin Login</h1>
                <p class="text-gray-400 text-sm mt-1"><?= APP_NAME ?> Administration</p>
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
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Username</label>
                    <input type="text" name="username" class="input-glass" placeholder="admin" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Password</label>
                    <input type="password" name="password" class="input-glass" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn-neon w-full py-3.5">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    <span>Login</span>
                </button>
            </form>
            <p class="text-center text-xs text-gray-500 mt-6"><a href="/" class="hover:text-gray-300">&larr; Back to site</a></p>
        </div>
    </div>
</body>
</html>
