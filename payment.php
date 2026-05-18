<?php
$pageTitle = 'Payment';
require_once __DIR__ . '/includes/functions.php';
initSession();
requireLogin();

$user = getCurrentUser();
$reference = $_GET['ref'] ?? '';
$pendingPayment = $_SESSION['pending_payment'] ?? null;

if (!$pendingPayment || $pendingPayment['reference'] !== $reference) {
    setFlash('error', 'Invalid payment session.');
    redirect('/orders.php');
}

$order = getOrderByOrderId($pendingPayment['order_id']);
if (!$order) {
    setFlash('error', 'Order not found.');
    redirect('/orders.php');
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="py-12 px-4">
    <div class="max-w-lg mx-auto gsap-fade-up">
        <div class="glass p-8 md:p-10 text-center">
            <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-credit-card text-3xl"></i>
            </div>
            <h1 class="text-2xl font-bold mb-2">Complete Payment</h1>
            <p class="text-gray-400 text-sm mb-8">You're about to pay for your order</p>

            <!-- Order Details -->
            <div class="bg-white/5 rounded-xl p-5 mb-6 text-left space-y-3">
                <div class="flex justify-between text-sm">
                    <span class="text-gray-400">Order ID</span>
                    <span class="font-mono font-medium"><?= sanitize($order['order_id']) ?></span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-400">Service</span>
                    <span class="font-medium"><?= sanitize($order['service_name']) ?></span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-400">Package</span>
                    <span class="font-medium"><?= sanitize($order['package_name']) ?></span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-400">Telegram Link</span>
                    <span class="font-medium text-xs truncate max-w-[180px]"><?= sanitize($order['telegram_link']) ?></span>
                </div>
                <?php if ((float)$order['discount_amount'] > 0): ?>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-400">Subtotal</span>
                    <span><?= formatCurrency((float)$order['amount']) ?></span>
                </div>
                <div class="flex justify-between text-sm text-green-400">
                    <span>Discount</span>
                    <span>-<?= formatCurrency((float)$order['discount_amount']) ?></span>
                </div>
                <?php endif; ?>
                <div class="border-t border-white/10 pt-3 flex justify-between">
                    <span class="font-bold">Total</span>
                    <span class="text-xl font-black gradient-text"><?= formatCurrency((float)$order['final_amount']) ?></span>
                </div>
            </div>

            <!-- Paystack Button -->
            <button type="button" id="pay-btn" onclick="payWithPaystack()" class="btn-neon w-full py-4 text-base mb-4">
                <i class="fas fa-lock mr-2"></i>
                <span>Pay <?= formatCurrency((float)$order['final_amount']) ?></span>
            </button>

            <p class="text-xs text-gray-500 flex items-center justify-center">
                <i class="fas fa-shield-alt mr-1"></i>
                Secured by Paystack
            </p>

            <a href="/orders.php" class="inline-block mt-4 text-sm text-gray-400 hover:text-white">Cancel</a>
        </div>
    </div>
</section>

<script src="https://js.paystack.co/v1/inline.js"></script>
<script>
function payWithPaystack() {
    const btn = document.getElementById('pay-btn');
    showLoading(btn);

    const handler = PaystackPop.setup({
        key: '<?= PAYSTACK_PUBLIC_KEY ?>',
        email: '<?= sanitize($user['email']) ?>',
        amount: <?= (int)((float)$order['final_amount'] * 100) ?>,
        currency: '<?= APP_CURRENCY ?>',
        ref: '<?= sanitize($pendingPayment['reference']) ?>',
        metadata: {
            order_id: '<?= sanitize($order['order_id']) ?>',
            user_id: <?= $user['id'] ?>,
            custom_fields: [
                { display_name: "Order ID", variable_name: "order_id", value: "<?= sanitize($order['order_id']) ?>" }
            ]
        },
        callback: function(response) {
            window.location.href = '/payment-callback.php?reference=' + encodeURIComponent(response.reference);
        },
        onClose: function() {
            hideLoading(btn);
            showToast('Payment cancelled. You can try again.', 'warning');
        }
    });
    handler.openIframe();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
