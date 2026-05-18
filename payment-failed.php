<?php
$pageTitle = 'Payment Failed';
require_once __DIR__ . '/includes/functions.php';
initSession();
requireLogin();

$reference = $_GET['ref'] ?? '';

require_once __DIR__ . '/includes/header.php';
?>

<section class="min-h-[70vh] flex items-center justify-center px-4 py-20">
    <div class="max-w-md w-full gsap-scale">
        <div class="glass p-10 text-center">
            <div class="w-24 h-24 rounded-full bg-red-500/20 flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-times text-4xl text-red-400"></i>
            </div>
            <h1 class="text-3xl font-black mb-2">Payment Failed</h1>
            <p class="text-gray-400 mb-8">Your payment could not be processed. Please try again or use a different payment method.</p>

            <?php if ($reference): ?>
            <div class="bg-white/5 rounded-xl p-4 mb-6 text-sm">
                <span class="text-gray-400">Reference:</span>
                <span class="font-mono ml-2"><?= sanitize($reference) ?></span>
            </div>
            <?php endif; ?>

            <div class="flex flex-col sm:flex-row gap-3">
                <a href="/orders.php" class="btn-neon flex-1 py-3"><span>View Orders</span></a>
                <a href="/services.php" class="btn-neon-outline flex-1 py-3">Try Again</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
