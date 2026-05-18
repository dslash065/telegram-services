<?php
$pageTitle = 'Payment Successful';
require_once __DIR__ . '/includes/functions.php';
initSession();
requireLogin();

$reference = $_GET['ref'] ?? '';
$payment = $reference ? getPaymentByReference($reference) : null;
$order = null;
if ($payment && $payment['order_id']) {
    $db = getDB();
    $stmt = $db->prepare("SELECT o.*, s.name as service_name, sp.name as package_name FROM orders o JOIN services s ON o.service_id = s.id JOIN service_packages sp ON o.package_id = sp.id WHERE o.id = ?");
    $stmt->execute([$payment['order_id']]);
    $order = $stmt->fetch();
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="min-h-[70vh] flex items-center justify-center px-4 py-20">
    <div class="max-w-md w-full gsap-scale">
        <div class="glass p-10 text-center">
            <div class="w-24 h-24 rounded-full bg-green-500/20 flex items-center justify-center mx-auto mb-6 animate-glow" style="--glow-color: rgba(34,197,94,0.5);">
                <i class="fas fa-check text-4xl text-green-400"></i>
            </div>
            <h1 class="text-3xl font-black mb-2">Payment Successful!</h1>
            <p class="text-gray-400 mb-8">Your order has been confirmed and is being processed.</p>

            <?php if ($order): ?>
            <div class="bg-white/5 rounded-xl p-5 mb-6 text-left space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-gray-400">Order ID</span><span class="font-mono"><?= sanitize($order['order_id']) ?></span></div>
                <div class="flex justify-between"><span class="text-gray-400">Service</span><span><?= sanitize($order['service_name']) ?></span></div>
                <div class="flex justify-between"><span class="text-gray-400">Package</span><span><?= sanitize($order['package_name']) ?></span></div>
                <div class="flex justify-between"><span class="text-gray-400">Amount Paid</span><span class="font-bold text-green-400"><?= formatCurrency((float)$order['final_amount']) ?></span></div>
                <div class="flex justify-between"><span class="text-gray-400">Status</span><?= statusBadge('paid') ?></div>
            </div>
            <?php endif; ?>

            <div class="flex flex-col sm:flex-row gap-3">
                <a href="/orders.php" class="btn-neon flex-1 py-3"><span>View Orders</span></a>
                <a href="/services.php" class="btn-neon-outline flex-1 py-3">Order More</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
