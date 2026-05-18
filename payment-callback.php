<?php
/**
 * Payment Callback — Verifies Paystack payment after redirect
 */
require_once __DIR__ . '/includes/functions.php';
initSession();
requireLogin();

$reference = $_GET['reference'] ?? '';
$user = getCurrentUser();

if (empty($reference)) {
    setFlash('error', 'Invalid payment reference.');
    redirect('/orders.php');
}

$payment = getPaymentByReference($reference);
if (!$payment) {
    setFlash('error', 'Payment record not found.');
    redirect('/orders.php');
}

if ($payment['user_id'] !== $user['id']) {
    setFlash('error', 'Unauthorized.');
    redirect('/orders.php');
}

if ($payment['status'] === 'success') {
    setFlash('success', 'Payment already verified!');
    redirect('/payment-success.php?ref=' . urlencode($reference));
}

// Verify with Paystack
$result = verifyPaystackPayment($reference);

if ($result && isset($result['status']) && $result['status'] === true && $result['data']['status'] === 'success') {
    $db = getDB();

    updatePaymentStatus($reference, 'success', json_encode($result['data']));

    // Update order status
    if ($payment['order_id']) {
        $stmt = $db->prepare("UPDATE orders SET status = 'paid', payment_status = 'paid', payment_reference = ? WHERE id = ?");
        $stmt->execute([$reference, $payment['order_id']]);

        $stmt = $db->prepare("SELECT order_id FROM orders WHERE id = ?");
        $stmt->execute([$payment['order_id']]);
        $orderRow = $stmt->fetch();

        createNotification(
            $user['id'],
            'Payment Successful',
            'Your payment for order ' . ($orderRow['order_id'] ?? '') . ' has been confirmed. We are processing your order.',
            'success',
            '/orders.php'
        );
    }

    unset($_SESSION['pending_payment']);
    redirect('/payment-success.php?ref=' . urlencode($reference));
} else {
    updatePaymentStatus($reference, 'failed', json_encode($result ?? []));

    if ($payment['order_id']) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ?");
        $stmt->execute([$payment['order_id']]);
    }

    redirect('/payment-failed.php?ref=' . urlencode($reference));
}
