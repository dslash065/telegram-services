<?php
/**
 * Paystack Webhook Handler
 * Receives payment notifications from Paystack
 */
require_once __DIR__ . '/includes/functions.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

// Verify Paystack signature
$input = file_get_contents('php://input');

if (!PAYSTACK_WEBHOOK_SECRET) {
    error_log('Paystack webhook: No webhook secret configured. Rejecting request.');
    http_response_code(503);
    exit('Webhook not configured');
}

$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
$computedSignature = hash_hmac('sha512', $input, PAYSTACK_WEBHOOK_SECRET);
if (!hash_equals($computedSignature, $signature)) {
    error_log('Paystack webhook: Invalid signature');
    http_response_code(401);
    exit('Invalid signature');
}

$event = json_decode($input, true);
if (!$event || !isset($event['event'])) {
    http_response_code(400);
    exit('Invalid payload');
}

error_log('Paystack webhook event: ' . $event['event']);

if ($event['event'] === 'charge.success') {
    $data = $event['data'];
    $reference = $data['reference'] ?? '';

    if (empty($reference)) {
        http_response_code(400);
        exit('Missing reference');
    }

    $payment = getPaymentByReference($reference);
    if (!$payment) {
        error_log("Paystack webhook: Payment not found for reference: $reference");
        http_response_code(200);
        exit('OK');
    }

    if ($payment['status'] === 'success') {
        http_response_code(200);
        exit('Already processed');
    }

    // Verify payment amount matches
    $expectedAmount = (int)((float)$payment['amount'] * 100);
    $paidAmount = (int)$data['amount'];

    if ($paidAmount < $expectedAmount) {
        error_log("Paystack webhook: Amount mismatch. Expected: $expectedAmount, Got: $paidAmount");
        updatePaymentStatus($reference, 'failed', json_encode($data));
        http_response_code(200);
        exit('Amount mismatch');
    }

    // Mark payment as successful
    updatePaymentStatus($reference, 'success', json_encode($data));

    // Update order
    if ($payment['order_id']) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE orders SET status = 'paid', payment_status = 'paid', payment_reference = ? WHERE id = ?");
        $stmt->execute([$reference, $payment['order_id']]);

        // Get order details for notification
        $stmt = $db->prepare("SELECT order_id, user_id FROM orders WHERE id = ?");
        $stmt->execute([$payment['order_id']]);
        $order = $stmt->fetch();

        if ($order) {
            createNotification(
                $order['user_id'],
                'Payment Confirmed',
                'Payment for order ' . $order['order_id'] . ' has been confirmed via webhook.',
                'success',
                '/orders.php'
            );
        }
    }

    http_response_code(200);
    exit('OK');
}

http_response_code(200);
exit('OK');
