<?php
/**
 * Admin Authentication Functions
 */
require_once __DIR__ . '/../../includes/functions.php';

function initAdminSession(): void {
    initSession();
}

function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_id']) && $_SESSION['admin_id'] > 0;
}

function getAdminById(int $id): ?array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM admin_users WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getCurrentAdmin(): ?array {
    if (!isAdminLoggedIn()) return null;
    return getAdminById((int)$_SESSION['admin_id']);
}

function requireAdmin(): void {
    initAdminSession();
    if (!isAdminLoggedIn()) {
        header('Location: /admin/login.php');
        exit;
    }
}

function loginAdmin(array $admin): void {
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_role'] = $admin['role'];
    $_SESSION['admin_login_time'] = time();

    $db = getDB();
    $stmt = $db->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$admin['id']]);
}

function logoutAdmin(): void {
    unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['admin_role'], $_SESSION['admin_login_time']);
}

function logAdminAction(int $adminId, string $action, ?string $details = null): void {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->execute([$adminId, $action, $details, getClientIP()]);
}

// ─── Admin Dashboard Stats ─────────────────────────────────────

function getAdminStats(): array {
    $db = getDB();

    $totalUsers = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalOrders = (int)$db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $totalRevenue = (float)$db->query("SELECT COALESCE(SUM(final_amount), 0) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
    $pendingOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status IN ('paid','processing')")->fetchColumn();
    $todayOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $todayRevenue = (float)$db->query("SELECT COALESCE(SUM(final_amount), 0) FROM orders WHERE payment_status = 'paid' AND DATE(created_at) = CURDATE()")->fetchColumn();
    $newUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetchColumn();

    // Monthly revenue for chart (last 6 months)
    $monthlyRevenue = $db->query(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COALESCE(SUM(final_amount), 0) as revenue 
         FROM orders WHERE payment_status = 'paid' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) 
         GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY month ASC"
    )->fetchAll();

    // Orders by service
    $ordersByService = $db->query(
        "SELECT s.name, COUNT(o.id) as count FROM orders o JOIN services s ON o.service_id = s.id GROUP BY s.name"
    )->fetchAll();

    return [
        'total_users' => $totalUsers,
        'total_orders' => $totalOrders,
        'total_revenue' => $totalRevenue,
        'pending_orders' => $pendingOrders,
        'today_orders' => $todayOrders,
        'today_revenue' => $todayRevenue,
        'new_users' => $newUsers,
        'monthly_revenue' => $monthlyRevenue,
        'orders_by_service' => $ordersByService,
    ];
}
