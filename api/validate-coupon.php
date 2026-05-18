<?php
/**
 * API: Validate Coupon Code
 */
require_once __DIR__ . '/../includes/functions.php';
initSession();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['valid' => false, 'error' => 'Method not allowed'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$code = trim($input['code'] ?? '');
$amount = (float)($input['amount'] ?? 0);

if (empty($code)) {
    jsonResponse(['valid' => false, 'error' => 'Coupon code is required']);
}

$result = validateCoupon($code, $amount);
jsonResponse($result);
