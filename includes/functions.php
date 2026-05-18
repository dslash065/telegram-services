<?php
/**
 * Core Helper Functions
 */

require_once __DIR__ . '/db.php';

// ─── Sanitization & Security ────────────────────────────────────────────

function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function sanitizeEmail(string $email): string {
    return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
}

function generateCSRFToken(): string {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function verifyCSRFToken(string $token): bool {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

function csrfField(): string {
    $token = generateCSRFToken();
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . $token . '">';
}

function getClientIP(): string {
    $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $ip = explode(',', $_SERVER[$header])[0];
            return trim($ip);
        }
    }
    return '0.0.0.0';
}

// ─── Rate Limiting ──────────────────────────────────────────────────────

function checkRateLimit(string $action, int $maxAttempts = null, int $window = null): bool {
    $maxAttempts = $maxAttempts ?? RATE_LIMIT_MAX_ATTEMPTS;
    $window = $window ?? RATE_LIMIT_WINDOW;
    $ip = getClientIP();
    $db = getDB();

    $stmt = $db->prepare("DELETE FROM rate_limits WHERE TIMESTAMPDIFF(SECOND, first_attempt, NOW()) > ?");
    $stmt->execute([$window]);

    $stmt = $db->prepare("SELECT attempts, first_attempt FROM rate_limits WHERE ip_address = ? AND action = ?");
    $stmt->execute([$ip, $action]);
    $record = $stmt->fetch();

    if (!$record) {
        return true;
    }

    return $record['attempts'] < $maxAttempts;
}

function incrementRateLimit(string $action): void {
    $ip = getClientIP();
    $db = getDB();

    $stmt = $db->prepare(
        "INSERT INTO rate_limits (ip_address, action, attempts, first_attempt) 
         VALUES (?, ?, 1, NOW()) 
         ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = NOW()"
    );
    $stmt->execute([$ip, $action]);
}

function resetRateLimit(string $action): void {
    $ip = getClientIP();
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM rate_limits WHERE ip_address = ? AND action = ?");
    $stmt->execute([$ip, $action]);
}

// ─── User Functions ─────────────────────────────────────────────────────

function createUser(string $username, string $email, string $password, string $fullName = ''): ?int {
    $db = getDB();
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
    $stmt = $db->prepare(
        "INSERT INTO users (username, email, password, full_name) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$username, $email, $hash, $fullName]);
    return (int)$db->lastInsertId();
}

function getUserByEmail(string $email): ?array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function getUserByUsername(string $username): ?array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function getUserById(int $id): ?array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function updateUserLogin(int $userId): void {
    $db = getDB();
    $stmt = $db->prepare("UPDATE users SET last_login = NOW(), login_attempts = 0, locked_until = NULL WHERE id = ?");
    $stmt->execute([$userId]);
}

function incrementLoginAttempts(int $userId): void {
    $db = getDB();
    $stmt = $db->prepare(
        "UPDATE users SET login_attempts = login_attempts + 1, 
         locked_until = IF(login_attempts >= ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), locked_until) 
         WHERE id = ?"
    );
    $stmt->execute([RATE_LIMIT_MAX_ATTEMPTS, $userId]);
}

function isAccountLocked(array $user): bool {
    if (empty($user['locked_until'])) return false;
    return strtotime($user['locked_until']) > time();
}

// ─── Session Management ─────────────────────────────────────────────────

function initSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly'  => true,
            'samesite'  => 'Lax',
        ]);
        session_start();
    }
    if (empty($_SESSION['initiated'])) {
        session_regenerate_id(true);
        $_SESSION['initiated'] = true;
    }
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
}

function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;
    return getUserById((int)$_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: /login.php');
        exit;
    }
}

function loginUser(array $user, bool $remember = false): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['login_time'] = time();
    updateUserLogin($user['id']);

    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $hash = password_hash($token, PASSWORD_DEFAULT);
        $db = getDB();
        $stmt = $db->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $stmt->execute([$hash, $user['id']]);

        setcookie('remember_token', $token, [
            'expires'  => time() + REMEMBER_ME_DURATION,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly'  => true,
            'samesite'  => 'Lax',
        ]);
        setcookie('remember_user', (string)$user['id'], [
            'expires'  => time() + REMEMBER_ME_DURATION,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly'  => true,
            'samesite'  => 'Lax',
        ]);
    }
}

function checkRememberMe(): void {
    if (isLoggedIn()) return;
    if (empty($_COOKIE['remember_token']) || empty($_COOKIE['remember_user'])) return;

    $user = getUserById((int)$_COOKIE['remember_user']);
    if ($user && !empty($user['remember_token']) && password_verify($_COOKIE['remember_token'], $user['remember_token'])) {
        loginUser($user, true);
    }
}

function logoutUser(): void {
    if (isLoggedIn()) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    }
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    setcookie('remember_token', '', time() - 42000, '/');
    setcookie('remember_user', '', time() - 42000, '/');
    session_destroy();
}

// ─── Order Functions ────────────────────────────────────────────────────

function generateOrderId(): string {
    return 'TB-' . strtoupper(bin2hex(random_bytes(4))) . '-' . date('ymd');
}

function getServices(bool $activeOnly = true): array {
    $db = getDB();
    $sql = "SELECT * FROM services";
    if ($activeOnly) $sql .= " WHERE is_active = 1";
    $sql .= " ORDER BY sort_order ASC";
    return $db->query($sql)->fetchAll();
}

function getServiceById(int $id): ?array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM services WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getPackagesByService(int $serviceId, bool $activeOnly = true): array {
    $db = getDB();
    $sql = "SELECT * FROM service_packages WHERE service_id = ?";
    if ($activeOnly) $sql .= " AND is_active = 1";
    $sql .= " ORDER BY sort_order ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute([$serviceId]);
    return $stmt->fetchAll();
}

function getPackageById(int $id): ?array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM service_packages WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function createOrder(int $userId, int $serviceId, int $packageId, string $telegramLink, int $quantity, float $amount, float $discountAmount, float $finalAmount, ?string $couponCode = null): ?string {
    $db = getDB();
    $orderId = generateOrderId();
    $stmt = $db->prepare(
        "INSERT INTO orders (order_id, user_id, service_id, package_id, telegram_link, quantity, amount, discount_amount, final_amount, coupon_code) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$orderId, $userId, $serviceId, $packageId, $telegramLink, $quantity, $amount, $discountAmount, $finalAmount, $couponCode]);
    return $orderId;
}

function getOrderByOrderId(string $orderId): ?array {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT o.*, s.name as service_name, sp.name as package_name 
         FROM orders o 
         JOIN services s ON o.service_id = s.id 
         JOIN service_packages sp ON o.package_id = sp.id 
         WHERE o.order_id = ? LIMIT 1"
    );
    $stmt->execute([$orderId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getUserOrders(int $userId, int $limit = 20, int $offset = 0): array {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT o.*, s.name as service_name, sp.name as package_name 
         FROM orders o 
         JOIN services s ON o.service_id = s.id 
         JOIN service_packages sp ON o.package_id = sp.id 
         WHERE o.user_id = ? 
         ORDER BY o.created_at DESC 
         LIMIT ? OFFSET ?"
    );
    $stmt->execute([$userId, $limit, $offset]);
    return $stmt->fetchAll();
}

function getUserOrderCount(int $userId): int {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function getUserTotalSpent(int $userId): float {
    $db = getDB();
    $stmt = $db->prepare("SELECT COALESCE(SUM(final_amount), 0) FROM orders WHERE user_id = ? AND payment_status = 'paid'");
    $stmt->execute([$userId]);
    return (float)$stmt->fetchColumn();
}

// ─── Telegram Link Validation ───────────────────────────────────────────

function validateTelegramLink(string $link, string $serviceSlug): array {
    $link = trim($link);

    if (empty($link)) {
        return ['valid' => false, 'error' => 'Telegram link is required'];
    }

    if ($serviceSlug === 'telegram-members') {
        // Accept: @username, t.me/username, https://t.me/username, t.me/+inviteCode
        if (preg_match('/^@([a-zA-Z][a-zA-Z0-9_]{4,31})$/', $link)) {
            return ['valid' => true, 'link' => 'https://t.me/' . ltrim($link, '@')];
        }
        if (preg_match('/^(https?:\/\/)?(www\.)?t\.me\/(\+[a-zA-Z0-9_-]+|[a-zA-Z][a-zA-Z0-9_]{4,31})$/', $link)) {
            if (strpos($link, 'http') !== 0) $link = 'https://' . $link;
            return ['valid' => true, 'link' => $link];
        }
        return ['valid' => false, 'error' => 'Invalid Telegram channel/group link. Use @username or https://t.me/username'];
    }

    if ($serviceSlug === 'telegram-views' || $serviceSlug === 'telegram-reactions') {
        // Accept: t.me/channel/123, https://t.me/channel/123
        if (preg_match('/^(https?:\/\/)?(www\.)?t\.me\/[a-zA-Z][a-zA-Z0-9_]{4,31}\/[0-9]+$/', $link)) {
            if (strpos($link, 'http') !== 0) $link = 'https://' . $link;
            return ['valid' => true, 'link' => $link];
        }
        return ['valid' => false, 'error' => 'Invalid Telegram post link. Use format: https://t.me/channel/postID'];
    }

    return ['valid' => false, 'error' => 'Unknown service type'];
}

// ─── Payment Functions ──────────────────────────────────────────────────

function createPayment(int $userId, int $orderId, string $reference, float $amount): int {
    $db = getDB();
    $stmt = $db->prepare(
        "INSERT INTO payments (user_id, order_id, reference, amount) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$userId, $orderId, $reference, $amount]);
    return (int)$db->lastInsertId();
}

function getPaymentByReference(string $reference): ?array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM payments WHERE reference = ? LIMIT 1");
    $stmt->execute([$reference]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function updatePaymentStatus(string $reference, string $status, ?string $gatewayResponse = null): void {
    $db = getDB();
    $stmt = $db->prepare(
        "UPDATE payments SET status = ?, gateway_response = ?, paid_at = IF(? = 'success', NOW(), paid_at) WHERE reference = ?"
    );
    $stmt->execute([$status, $gatewayResponse, $status, $reference]);
}

function verifyPaystackPayment(string $reference): ?array {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => "https://api.paystack.co/transaction/verify/" . rawurlencode($reference),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
            "Cache-Control: no-cache",
        ],
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    if ($response === false) return null;
    $result = json_decode($response, true);
    return $result;
}

// ─── Coupon Functions ───────────────────────────────────────────────────

function validateCoupon(string $code, float $orderAmount): array {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1"
    );
    $stmt->execute([strtoupper($code)]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        return ['valid' => false, 'error' => 'Invalid or expired coupon code'];
    }

    if ($coupon['max_uses'] !== null && $coupon['used_count'] >= $coupon['max_uses']) {
        return ['valid' => false, 'error' => 'Coupon has reached maximum usage'];
    }

    if ($coupon['min_order_amount'] && $orderAmount < (float)$coupon['min_order_amount']) {
        return ['valid' => false, 'error' => 'Minimum order amount of ' . APP_CURRENCY_SYMBOL . $coupon['min_order_amount'] . ' required'];
    }

    $discount = 0;
    if ($coupon['type'] === 'percentage') {
        $discount = $orderAmount * ($coupon['discount_value'] / 100);
        if ($coupon['max_discount'] && $discount > (float)$coupon['max_discount']) {
            $discount = (float)$coupon['max_discount'];
        }
    } else {
        $discount = (float)$coupon['discount_value'];
    }

    return [
        'valid' => true,
        'coupon' => $coupon,
        'discount' => round($discount, 2),
    ];
}

function useCoupon(string $code): void {
    $db = getDB();
    $stmt = $db->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE code = ?");
    $stmt->execute([strtoupper($code)]);
}

// ─── Promotion Functions ────────────────────────────────────────────────

function getActivePromotions(): array {
    $db = getDB();
    return $db->query(
        "SELECT * FROM promotions WHERE is_active = 1 AND starts_at <= NOW() AND expires_at > NOW() ORDER BY created_at DESC"
    )->fetchAll();
}

function getHomepagePromotions(): array {
    $db = getDB();
    return $db->query(
        "SELECT * FROM promotions WHERE is_active = 1 AND show_on_homepage = 1 AND starts_at <= NOW() AND expires_at > NOW() ORDER BY created_at DESC LIMIT 5"
    )->fetchAll();
}

function getPopupPromotion(): ?array {
    $db = getDB();
    $stmt = $db->query(
        "SELECT * FROM promotions WHERE is_active = 1 AND is_popup = 1 AND starts_at <= NOW() AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1"
    );
    $row = $stmt->fetch();
    return $row ?: null;
}

function getActiveDiscount(int $serviceId = null): ?array {
    $db = getDB();
    $sql = "SELECT * FROM promotions WHERE is_active = 1 AND starts_at <= NOW() AND expires_at > NOW()";
    $params = [];
    if ($serviceId) {
        $sql .= " AND (applies_to_service IS NULL OR applies_to_service = ?)";
        $params[] = $serviceId;
    }
    $sql .= " ORDER BY discount_value DESC LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

// ─── Notification Functions ─────────────────────────────────────────────

function createNotification(int $userId, string $title, string $message, string $type = 'info', ?string $link = null): void {
    $db = getDB();
    $stmt = $db->prepare(
        "INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$userId, $title, $message, $type, $link]);
}

function getUserNotifications(int $userId, int $limit = 20): array {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT * FROM notifications WHERE (user_id = ? OR is_global = 1) ORDER BY created_at DESC LIMIT ?"
    );
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}

function getUnreadNotificationCount(int $userId): int {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM notifications WHERE (user_id = ? OR is_global = 1) AND is_read = 0"
    );
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function markNotificationRead(int $notificationId, int $userId): void {
    $db = getDB();
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND (user_id = ? OR is_global = 1)");
    $stmt->execute([$notificationId, $userId]);
}

// ─── Broadcast Functions ────────────────────────────────────────────────

function getActiveBroadcasts(): array {
    $db = getDB();
    return $db->query(
        "SELECT * FROM broadcasts WHERE is_active = 1 AND (starts_at IS NULL OR starts_at <= NOW()) AND (expires_at IS NULL OR expires_at > NOW()) ORDER BY created_at DESC LIMIT 5"
    )->fetchAll();
}

// ─── Settings Functions ─────────────────────────────────────────────────

function getSetting(string $key, ?string $default = null): ?string {
    $db = getDB();
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? $val : $default;
}

function updateSetting(string $key, string $value, string $group = 'general'): void {
    $db = getDB();
    $stmt = $db->prepare(
        "INSERT INTO settings (setting_key, setting_value, setting_group) VALUES (?, ?, ?) 
         ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()"
    );
    $stmt->execute([$key, $value, $group, $value]);
}

// ─── Dashboard Stats ────────────────────────────────────────────────────

function getUserStats(int $userId): array {
    $db = getDB();

    $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
    $stmt->execute([$userId]);
    $totalOrders = (int)$stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'completed'");
    $stmt->execute([$userId]);
    $completedOrders = (int)$stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status IN ('pending','processing','paid')");
    $stmt->execute([$userId]);
    $activeOrders = (int)$stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COALESCE(SUM(final_amount), 0) FROM orders WHERE user_id = ? AND payment_status = 'paid'");
    $stmt->execute([$userId]);
    $totalSpent = (float)$stmt->fetchColumn();

    return [
        'total_orders' => $totalOrders,
        'completed_orders' => $completedOrders,
        'active_orders' => $activeOrders,
        'total_spent' => $totalSpent,
    ];
}

// ─── Utility ────────────────────────────────────────────────────────────

function formatCurrency(float $amount): string {
    return APP_CURRENCY_SYMBOL . number_format($amount, 2);
}

function timeAgo(string $datetime): string {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash'][$type] = $message;
}

function getFlash(string $type): ?string {
    if (isset($_SESSION['flash'][$type])) {
        $msg = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $msg;
    }
    return null;
}

function statusBadge(string $status): string {
    $colors = [
        'pending'    => 'bg-yellow-500/20 text-yellow-400',
        'paid'       => 'bg-blue-500/20 text-blue-400',
        'processing' => 'bg-purple-500/20 text-purple-400',
        'completed'  => 'bg-green-500/20 text-green-400',
        'cancelled'  => 'bg-red-500/20 text-red-400',
        'refunded'   => 'bg-gray-500/20 text-gray-400',
        'unpaid'     => 'bg-yellow-500/20 text-yellow-400',
        'failed'     => 'bg-red-500/20 text-red-400',
        'success'    => 'bg-green-500/20 text-green-400',
    ];
    $class = $colors[$status] ?? 'bg-gray-500/20 text-gray-400';
    return '<span class="px-3 py-1 rounded-full text-xs font-semibold ' . $class . '">' . ucfirst($status) . '</span>';
}
