<?php
$pageTitle = 'Pricing';
require_once __DIR__ . '/includes/header.php';

$services = getServices();
?>

<section class="py-12 px-4">
    <div class="max-w-7xl mx-auto">
        <div class="text-center mb-16 gsap-fade-up">
            <span class="text-primary-400 text-sm font-semibold uppercase tracking-widest">Pricing</span>
            <h1 class="text-3xl md:text-5xl font-black mt-3 mb-4">Simple, <span class="gradient-text">Transparent</span> Pricing</h1>
            <p class="text-gray-400 max-w-xl mx-auto">No hidden fees. Choose the package that fits your needs and budget.</p>
        </div>

        <?php foreach ($services as $service): ?>
        <?php $packages = getPackagesByService($service['id']); ?>
        <?php $discount = getActiveDiscount($service['id']); ?>
        <div class="mb-16 gsap-fade-up">
            <div class="flex items-center mb-8">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-primary-500/20 to-purple-500/20 border border-primary-500/20 flex items-center justify-center mr-4">
                    <i class="<?= sanitize($service['icon']) ?> text-xl text-primary-400"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold"><?= sanitize($service['name']) ?></h2>
                    <p class="text-sm text-gray-400"><?= sanitize($service['description'] ?? '') ?></p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-<?= count($packages) > 3 ? '4' : count($packages) ?> gap-4 gsap-stagger">
                <?php foreach ($packages as $i => $pkg): ?>
                <?php $isPopular = ($i === 1); ?>
                <div class="pricing-card glass p-6 relative <?= $isPopular ? 'popular' : '' ?>">
                    <?php if ($isPopular): ?>
                    <div class="absolute -top-3 left-1/2 -translate-x-1/2 px-4 py-1 rounded-full bg-gradient-to-r from-primary-500 to-purple-500 text-xs font-bold text-white">POPULAR</div>
                    <?php endif; ?>
                    <?php if ($discount): ?>
                    <div class="absolute top-3 right-3 px-2 py-0.5 rounded-full bg-red-500/20 text-red-400 text-xs font-bold">-<?= (float)$discount['discount_value'] ?>%</div>
                    <?php endif; ?>

                    <div class="text-center mb-6">
                        <h3 class="text-lg font-bold mb-2"><?= sanitize($pkg['name']) ?></h3>
                        <div class="flex items-center justify-center gap-2">
                            <?php if ($discount): ?>
                                <?php $discountedPrice = (float)$pkg['price'] * (1 - (float)$discount['discount_value'] / 100); ?>
                                <span class="text-lg text-gray-500 line-through"><?= formatCurrency((float)$pkg['price']) ?></span>
                                <span class="text-3xl font-black gradient-text"><?= formatCurrency($discountedPrice) ?></span>
                            <?php else: ?>
                                <span class="text-3xl font-black gradient-text"><?= formatCurrency((float)$pkg['price']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <ul class="space-y-3 mb-6 text-sm text-gray-400">
                        <li class="flex items-center"><i class="fas fa-check text-green-400 mr-2 text-xs"></i><?= number_format($pkg['quantity']) ?> <?= sanitize($service['name']) ?></li>
                        <li class="flex items-center"><i class="fas fa-check text-green-400 mr-2 text-xs"></i>Fast delivery</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-400 mr-2 text-xs"></i>Real & active</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-400 mr-2 text-xs"></i>24/7 support</li>
                    </ul>

                    <a href="/order.php?service=<?= $service['id'] ?>&package=<?= $pkg['id'] ?>" class="btn-neon w-full py-3 text-sm <?= $isPopular ? '' : 'bg-gradient-to-r from-dark-700 to-dark-600' ?>">
                        <span>Get Started</span>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
