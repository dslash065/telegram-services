<?php
$pageTitle = 'Our Services';
require_once __DIR__ . '/includes/header.php';

$services = getServices();
?>

<section class="py-12 px-4">
    <div class="max-w-7xl mx-auto">
        <div class="text-center mb-16 gsap-fade-up">
            <span class="text-primary-400 text-sm font-semibold uppercase tracking-widest">Our Services</span>
            <h1 class="text-3xl md:text-5xl font-black mt-3 mb-4">Premium <span class="gradient-text">Telegram Services</span></h1>
            <p class="text-gray-400 max-w-xl mx-auto">Choose from our range of high-quality Telegram growth services. Fast delivery, real results, affordable prices.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 gsap-stagger">
            <?php foreach ($services as $service): ?>
            <?php $packages = getPackagesByService($service['id']); ?>
            <?php $discount = getActiveDiscount($service['id']); ?>
            <div class="service-card glass p-8 relative overflow-hidden group">
                <?php if ($discount): ?>
                <div class="absolute top-4 right-4 px-3 py-1 rounded-full bg-red-500/20 text-red-400 text-xs font-bold">
                    <i class="fas fa-fire mr-1"></i><?= (float)$discount['discount_value'] ?>% OFF
                </div>
                <?php endif; ?>

                <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-primary-500/20 to-purple-500/20 border border-primary-500/20 flex items-center justify-center mb-6 group-hover:scale-110 transition-transform duration-500">
                    <i class="<?= sanitize($service['icon']) ?> text-3xl text-primary-400"></i>
                </div>

                <h3 class="text-2xl font-bold mb-3"><?= sanitize($service['name']) ?></h3>
                <p class="text-gray-400 text-sm mb-6 leading-relaxed"><?= sanitize($service['description'] ?? '') ?></p>

                <!-- Packages List -->
                <div class="space-y-3 mb-6">
                    <?php foreach ($packages as $pkg): ?>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-white/5 border border-white/5">
                        <span class="text-sm"><?= sanitize($pkg['name']) ?></span>
                        <div>
                            <?php if ($discount): ?>
                                <?php $discountedPrice = (float)$pkg['price'] * (1 - (float)$discount['discount_value'] / 100); ?>
                                <span class="text-xs text-gray-500 line-through mr-2"><?= formatCurrency((float)$pkg['price']) ?></span>
                                <span class="text-sm font-bold text-green-400"><?= formatCurrency($discountedPrice) ?></span>
                            <?php else: ?>
                                <span class="text-sm font-bold text-primary-400"><?= formatCurrency((float)$pkg['price']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <a href="/order.php?service=<?= $service['id'] ?>" class="btn-neon w-full py-3">
                    <span>Order Now</span>
                    <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
