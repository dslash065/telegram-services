<?php
require_once __DIR__ . '/includes/auth.php';
initAdminSession();
if (isAdminLoggedIn()) {
    logAdminAction($_SESSION['admin_id'], 'Logout', 'Admin logged out');
    logoutAdmin();
}
header('Location: /admin/login.php');
exit;
