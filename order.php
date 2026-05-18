<?php
$pageTitle = 'Place Order';
require_once __DIR__ . '/includes/functions.php';
initSession();
requireLogin();

$user = getCurrentUser();
$services = getServices();
$selectedServiceId = isset($_GET['service']) ? (int)$_GET['service'] : 0;
$selectedPackageId = isset($_GET['package']) ? (int)$_GET['package'] : 0;
$selectedService = $selectedServiceId ? getServiceById($selectedServiceId) : null;
$packages = $selectedService ? getPackagesByService($selectedService['id']) : [];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid security token.';
    }

    $serviceId = (int)($_POST['service_id'] ?? 0);
    $packageId = (int)($_POST['package_id'] ?? 0);
    $telegramLink = trim($_POST['telegram_link'] ?? '');
    $couponCode = trim($_POST['coupon_code'] ?? '');

    $service = getServiceById($serviceId);
    $package = getPackageById($packageId);

    if (!$service || !$service['is_active']) {
        $errors[] = 'Invalid service selected.';
    }
    if (!$package || !$package['is_active'] || $package['service_id'] !== $serviceId) {
        $errors[] = 'Invalid package selected.';
    }

    if (empty($errors) && $service) {
        $validation = validateTelegramLink($telegramLink, $service['slug']);
        if (!$validation['valid']) {
            $errors[] = $validation['error'];
        } else {
            $telegramLink = $validation['link'];
        }
    }

    if (empty($errors) && $package) {
        $amount = (float)$package['price'];
        $discountAmount = 0;

        // Check active promotion
        $promo = getActiveDiscount($serviceId);
        if ($promo) {
            $promoDiscount = $amount * ((float)$promo['discount_value'] / 100);
            $discountAmount += $promoDiscount;
        }

        // Check coupon
        if (!empty($couponCode)) {
            $couponResult = validateCoupon($couponCode, $amount - $discountAmount);
            if ($couponResult['valid']) {
                $discountAmount += $couponResult['discount'];
            } else {
                $errors[] = $couponResult['error'];
            }
        }

        if (empty($errors)) {
            $finalAmount = max(0, $amount - $discountAmount);

            $orderId = createOrder(
                $user['id'], $serviceId, $packageId, $telegramLink,
                $package['quantity'], $amount, $discountAmount, $finalAmount,
                !empty($couponCode) ? strtoupper($couponCode) : null
            );

            if ($orderId) {
                if (!empty($couponCode)) {
                    useCoupon($couponCode);
                }

                // Get order DB id for payment
                $order = getOrderByOrderId($orderId);
                $reference = 'TB_' . $orderId . '_' . time();
                createPayment($user['id'], $order['id'], $reference, $finalAmount);

                // Store order info in session for payment
                $_SESSION['pending_payment'] = [
                    'order_id' => $orderId,
                    'reference' => $reference,
                    'amount' => $finalAmount,
                    'email' => $user['email'],
                ];

                redirect('/payment.php?ref=' . urlencode($reference));
            } else {
                $errors[] = 'Failed to create order. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="py-12 px-4">
    <div class="max-w-4xl mx-auto">
        <div class="text-center mb-12 gsap-fade-up">
            <h1 class="text-3xl md:text-4xl font-black mb-2">Place Your <span class="gradient-text">Order</span></h1>
            <p class="text-gray-400">Select a service and package to get started</p>
        </div>

        <!-- Warning Banner -->
        <div class="glass p-6 mb-8 border-l-4 border-yellow-500 gsap-fade-up">
            <div class="flex items-start">
                <i class="fas fa-exclamation-triangle text-yellow-400 mt-1 mr-3 text-lg"></i>
                <div>
                    <h4 class="font-bold text-yellow-400 mb-2">Before sending your Telegram link, make sure:</h4>
                    <ul class="text-sm text-gray-400 space-y-1">
                        <li class="flex items-center"><i class="fas fa-check text-yellow-500/60 mr-2 text-xs"></i>Your channel/group is public or accessible</li>
                        <li class="flex items-center"><i class="fas fa-check text-yellow-500/60 mr-2 text-xs"></i>Request to Join is turned OFF</li>
                        <li class="flex items-center"><i class="fas fa-check text-yellow-500/60 mr-2 text-xs"></i>Your Telegram post/channel can be viewed publicly</li>
                    </ul>
                </div>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="bg-red-500/10 border border-red-500/20 rounded-xl p-4 mb-6 gsap-fade-up">
                <?php foreach ($errors as $error): ?>
                    <p class="text-red-400 text-sm flex items-center mb-1"><i class="fas fa-exclamation-circle mr-2 text-xs"></i><?= sanitize($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="/order.php" id="order-form" class="space-y-6 gsap-fade-up">
            <?= csrfField() ?>

            <!-- Service Selection -->
            <div class="glass p-6">
                <h3 class="text-lg font-bold mb-4 flex items-center"><i class="fas fa-cog text-primary-400 mr-2"></i>Select Service</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <?php foreach ($services as $svc): ?>
                    <label class="cursor-pointer">
                        <input type="radio" name="service_id" value="<?= $svc['id'] ?>" class="hidden peer" <?= $selectedServiceId === (int)$svc['id'] ? 'checked' : '' ?> onchange="loadPackages(this.value)" required>
                        <div class="p-4 rounded-xl border border-white/10 peer-checked:border-primary-500/50 peer-checked:bg-primary-500/10 hover:bg-white/5 transition-all text-center">
                            <i class="<?= sanitize($svc['icon']) ?> text-2xl text-primary-400 mb-2"></i>
                            <p class="text-sm font-medium"><?= sanitize($svc['name']) ?></p>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Package Selection -->
            <div class="glass p-6" id="packages-section">
                <h3 class="text-lg font-bold mb-4 flex items-center"><i class="fas fa-box text-primary-400 mr-2"></i>Select Package</h3>
                <div id="packages-container" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <?php if (!empty($packages)): ?>
                        <?php foreach ($packages as $pkg): ?>
                        <?php $discount = getActiveDiscount($selectedServiceId); ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="package_id" value="<?= $pkg['id'] ?>" class="hidden peer" <?= $selectedPackageId === (int)$pkg['id'] ? 'checked' : '' ?> onchange="updatePrice()" required>
                            <div class="p-4 rounded-xl border border-white/10 peer-checked:border-primary-500/50 peer-checked:bg-primary-500/10 hover:bg-white/5 transition-all">
                                <div class="flex items-center justify-between">
                                    <span class="font-medium"><?= sanitize($pkg['name']) ?></span>
                                    <div>
                                        <?php if ($discount): ?>
                                            <?php $dp = (float)$pkg['price'] * (1 - (float)$discount['discount_value'] / 100); ?>
                                            <span class="text-xs text-gray-500 line-through mr-1"><?= formatCurrency((float)$pkg['price']) ?></span>
                                            <span class="font-bold text-green-400"><?= formatCurrency($dp) ?></span>
                                        <?php else: ?>
                                            <span class="font-bold text-primary-400" data-price="<?= $pkg['price'] ?>"><?= formatCurrency((float)$pkg['price']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-gray-500 text-sm col-span-2">Select a service to see available packages</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Telegram Link -->
            <div class="glass p-6">
                <h3 class="text-lg font-bold mb-4 flex items-center"><i class="fab fa-telegram text-primary-400 mr-2"></i>Telegram Link</h3>
                <input type="text" name="telegram_link" id="telegram-link" class="input-glass" placeholder="https://t.me/yourchannel or @yourchannel" required value="<?= sanitize($_POST['telegram_link'] ?? '') ?>">
                <p class="text-xs text-gray-500 mt-2" id="link-hint">Enter your Telegram channel/group link or @username</p>
                <div id="link-validation" class="mt-2 hidden"></div>
            </div>

            <!-- Coupon Code -->
            <div class="glass p-6">
                <h3 class="text-lg font-bold mb-4 flex items-center"><i class="fas fa-tag text-primary-400 mr-2"></i>Coupon Code (Optional)</h3>
                <div class="flex gap-3">
                    <input type="text" name="coupon_code" id="coupon-code" class="input-glass flex-1" placeholder="Enter coupon code">
                    <button type="button" onclick="applyCoupon()" class="btn-neon-outline px-6 whitespace-nowrap">Apply</button>
                </div>
                <div id="coupon-result" class="mt-2 hidden"></div>
            </div>

            <!-- Order Summary -->
            <div class="glass p-6" id="order-summary">
                <h3 class="text-lg font-bold mb-4 flex items-center"><i class="fas fa-receipt text-primary-400 mr-2"></i>Order Summary</h3>
                <div class="space-y-3 text-sm" id="summary-content">
                    <p class="text-gray-500 text-center py-4">Select a service and package to see summary</p>
                </div>
            </div>

            <!-- Submit -->
            <button type="submit" id="submit-btn" class="btn-neon w-full py-4 text-base">
                <i class="fas fa-lock mr-2"></i>
                <span>Proceed to Payment</span>
            </button>
        </form>
    </div>
</section>

<script>
// Service data for AJAX-free package loading
const servicesData = <?= json_encode(array_map(function($s) {
    $pkgs = getPackagesByService($s['id']);
    $disc = getActiveDiscount($s['id']);
    return [
        'id' => $s['id'],
        'slug' => $s['slug'],
        'packages' => $pkgs,
        'discount' => $disc
    ];
}, $services)) ?>;

function loadPackages(serviceId) {
    const container = document.getElementById('packages-container');
    const service = servicesData.find(s => s.id == serviceId);
    if (!service) return;

    let html = '';
    service.packages.forEach(pkg => {
        const price = parseFloat(pkg.price);
        let priceHtml;
        if (service.discount) {
            const dp = price * (1 - parseFloat(service.discount.discount_value) / 100);
            priceHtml = `<span class="text-xs text-gray-500 line-through mr-1"><?= APP_CURRENCY_SYMBOL ?>${price.toFixed(2)}</span><span class="font-bold text-green-400"><?= APP_CURRENCY_SYMBOL ?>${dp.toFixed(2)}</span>`;
        } else {
            priceHtml = `<span class="font-bold text-primary-400" data-price="${price}"><?= APP_CURRENCY_SYMBOL ?>${price.toFixed(2)}</span>`;
        }

        html += `
            <label class="cursor-pointer">
                <input type="radio" name="package_id" value="${pkg.id}" class="hidden peer" onchange="updatePrice()" required>
                <div class="p-4 rounded-xl border border-white/10 peer-checked:border-primary-500/50 peer-checked:bg-primary-500/10 hover:bg-white/5 transition-all">
                    <div class="flex items-center justify-between">
                        <span class="font-medium">${pkg.name}</span>
                        <div>${priceHtml}</div>
                    </div>
                </div>
            </label>
        `;
    });
    container.innerHTML = html;

    // Update link hint
    const hint = document.getElementById('link-hint');
    if (service.slug === 'telegram-members') {
        hint.textContent = 'Enter your Telegram channel/group link or @username';
    } else {
        hint.textContent = 'Enter your Telegram post link (e.g., https://t.me/channel/123)';
    }
}

function updatePrice() {
    // Summary updates handled by form
}

async function applyCoupon() {
    const code = document.getElementById('coupon-code').value.trim();
    const resultDiv = document.getElementById('coupon-result');
    if (!code) { resultDiv.classList.add('hidden'); return; }

    resultDiv.innerHTML = '<p class="text-gray-400 text-sm"><i class="fas fa-spinner fa-spin mr-1"></i>Validating...</p>';
    resultDiv.classList.remove('hidden');

    const result = await validateCoupon(code, 100);
    if (result.valid) {
        resultDiv.innerHTML = `<p class="text-green-400 text-sm"><i class="fas fa-check-circle mr-1"></i>Coupon applied! Discount: <?= APP_CURRENCY_SYMBOL ?>${result.discount.toFixed(2)}</p>`;
    } else {
        resultDiv.innerHTML = `<p class="text-red-400 text-sm"><i class="fas fa-times-circle mr-1"></i>${result.error}</p>`;
    }
}

// Validate Telegram link on blur
document.getElementById('telegram-link')?.addEventListener('blur', function() {
    const link = this.value.trim();
    const validationDiv = document.getElementById('link-validation');
    if (!link) { validationDiv.classList.add('hidden'); return; }

    const serviceRadio = document.querySelector('input[name="service_id"]:checked');
    if (!serviceRadio) return;

    const service = servicesData.find(s => s.id == serviceRadio.value);
    if (!service) return;

    let isValid = false;
    let error = '';

    if (service.slug === 'telegram-members') {
        isValid = /^(@[a-zA-Z][a-zA-Z0-9_]{4,31}|(https?:\/\/)?(www\.)?t\.me\/(\+[a-zA-Z0-9_-]+|[a-zA-Z][a-zA-Z0-9_]{4,31}))$/.test(link);
        error = 'Invalid link. Use @username or https://t.me/username';
    } else {
        isValid = /^(https?:\/\/)?(www\.)?t\.me\/[a-zA-Z][a-zA-Z0-9_]{4,31}\/[0-9]+$/.test(link);
        error = 'Invalid link. Use https://t.me/channel/postID';
    }

    validationDiv.classList.remove('hidden');
    if (isValid) {
        validationDiv.innerHTML = '<p class="text-green-400 text-sm"><i class="fas fa-check-circle mr-1"></i>Valid Telegram link</p>';
    } else {
        validationDiv.innerHTML = `<p class="text-red-400 text-sm"><i class="fas fa-times-circle mr-1"></i>${error}</p>`;
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
