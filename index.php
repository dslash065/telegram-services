<?php
$pageTitle = 'Premium Telegram Growth Services';
$pageDescription = 'Boost your Telegram channels and groups with real members, views, and reactions. Premium SaaS platform for Telegram growth.';
require_once __DIR__ . '/includes/header.php';

$services = getServices();
$homepagePromos = getHomepagePromotions();
?>

    <!-- Hero Section -->
    <section class="relative min-h-screen flex items-center justify-center overflow-hidden px-4">
        <!-- Gradient Orbs -->
        <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-primary-600/20 rounded-full blur-3xl animate-pulse-slow"></div>
        <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-purple-600/20 rounded-full blur-3xl animate-pulse-slow" style="animation-delay: -1.5s;"></div>

        <div class="max-w-6xl mx-auto text-center relative z-10">
            <!-- Badge -->
            <div class="inline-flex items-center px-4 py-2 rounded-full bg-primary-500/10 border border-primary-500/20 text-primary-400 text-sm font-medium mb-8 gsap-fade-up">
                <span class="w-2 h-2 bg-primary-400 rounded-full mr-2 animate-pulse"></span>
                #1 Telegram Growth Platform
            </div>

            <!-- Headline -->
            <h1 class="text-4xl sm:text-5xl md:text-7xl font-black leading-tight mb-6 gsap-fade-up">
                Supercharge Your<br>
                <span class="gradient-text">Telegram Growth</span>
            </h1>

            <p class="text-lg md:text-xl text-gray-400 max-w-2xl mx-auto mb-10 leading-relaxed gsap-fade-up">
                Get real members, views, and reactions for your Telegram channels and groups. Trusted by thousands of communities worldwide.
            </p>

            <!-- CTA Buttons -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4 mb-16 gsap-fade-up">
                <a href="/services.php" class="btn-neon px-8 py-4 text-base">
                    <i class="fas fa-rocket mr-2"></i>
                    <span>Get Started Now</span>
                </a>
                <a href="/pricing.php" class="btn-neon-outline px-8 py-4 text-base">
                    <i class="fas fa-tag mr-2"></i>
                    View Pricing
                </a>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 max-w-3xl mx-auto gsap-stagger">
                <div class="glass p-6 text-center">
                    <div class="text-2xl md:text-3xl font-black text-white mb-1" data-counter="50000" data-suffix="+">0</div>
                    <div class="text-xs text-gray-400 uppercase tracking-wider">Members Delivered</div>
                </div>
                <div class="glass p-6 text-center">
                    <div class="text-2xl md:text-3xl font-black text-white mb-1" data-counter="2500" data-suffix="+">0</div>
                    <div class="text-xs text-gray-400 uppercase tracking-wider">Happy Clients</div>
                </div>
                <div class="glass p-6 text-center">
                    <div class="text-2xl md:text-3xl font-black text-white mb-1" data-counter="99" data-suffix="%">0</div>
                    <div class="text-xs text-gray-400 uppercase tracking-wider">Success Rate</div>
                </div>
                <div class="glass p-6 text-center">
                    <div class="text-2xl md:text-3xl font-black text-white mb-1" data-counter="24" data-suffix="/7">0</div>
                    <div class="text-xs text-gray-400 uppercase tracking-wider">Support</div>
                </div>
            </div>
        </div>

        <!-- Floating Telegram Icons -->
        <div class="absolute top-20 left-10 text-primary-500/20 text-6xl float-element hidden md:block"><i class="fab fa-telegram"></i></div>
        <div class="absolute top-40 right-20 text-purple-500/20 text-4xl float-element hidden md:block"><i class="fab fa-telegram"></i></div>
        <div class="absolute bottom-40 left-20 text-primary-500/15 text-5xl float-element hidden md:block"><i class="fab fa-telegram"></i></div>
        <div class="absolute bottom-20 right-10 text-purple-500/15 text-7xl float-element hidden md:block"><i class="fab fa-telegram"></i></div>
    </section>

    <!-- Promo Banners -->
    <?php if (!empty($homepagePromos)): ?>
    <section class="py-8 px-4">
        <div class="max-w-7xl mx-auto">
            <?php foreach ($homepagePromos as $promo): ?>
            <div class="glass p-6 md:p-8 mb-4 relative overflow-hidden gsap-fade-up">
                <div class="absolute inset-0 bg-gradient-to-r from-primary-600/10 to-purple-600/10"></div>
                <div class="relative flex flex-col md:flex-row items-center justify-between gap-4">
                    <div>
                        <div class="inline-flex items-center px-3 py-1 rounded-full bg-red-500/20 text-red-400 text-xs font-bold mb-2">
                            <i class="fas fa-fire mr-1"></i> LIMITED OFFER
                        </div>
                        <h3 class="text-xl md:text-2xl font-bold"><?= sanitize($promo['title']) ?></h3>
                        <p class="text-gray-400 text-sm mt-1"><?= sanitize($promo['description'] ?? '') ?></p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-3xl font-black bg-gradient-to-r from-primary-400 to-purple-400 bg-clip-text text-transparent">
                            <?= (float)$promo['discount_value'] ?>% OFF
                        </div>
                        <div class="flex gap-2" data-countdown="<?= $promo['expires_at'] ?>"></div>
                    </div>
                    <a href="/services.php" class="btn-neon px-6 py-3 whitespace-nowrap"><span>Shop Now</span></a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Services Section -->
    <section class="py-20 px-4" id="services">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-16 gsap-fade-up">
                <span class="text-primary-400 text-sm font-semibold uppercase tracking-widest">Our Services</span>
                <h2 class="text-3xl md:text-5xl font-black mt-3 mb-4">Grow Your <span class="gradient-text">Telegram</span> Presence</h2>
                <p class="text-gray-400 max-w-xl mx-auto">Choose from our range of premium Telegram growth services. Fast delivery, real results.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 gsap-stagger">
                <?php foreach ($services as $service): ?>
                <?php $packages = getPackagesByService($service['id']); ?>
                <div class="service-card glass glass-hover p-8 text-center group">
                    <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-primary-500/20 to-purple-500/20 border border-primary-500/20 flex items-center justify-center mx-auto mb-6 group-hover:scale-110 transition-transform duration-500">
                        <i class="<?= sanitize($service['icon']) ?> text-3xl text-primary-400"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3"><?= sanitize($service['name']) ?></h3>
                    <p class="text-gray-400 text-sm mb-6 leading-relaxed"><?= sanitize($service['description'] ?? '') ?></p>
                    <div class="text-sm text-gray-500 mb-6">
                        Starting from <span class="text-primary-400 font-bold"><?= formatCurrency((float)($packages[0]['price'] ?? 0)) ?></span>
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

    <!-- How It Works -->
    <section class="py-20 px-4 relative">
        <div class="absolute inset-0 bg-gradient-to-b from-transparent via-primary-950/20 to-transparent"></div>
        <div class="max-w-7xl mx-auto relative">
            <div class="text-center mb-16 gsap-fade-up">
                <span class="text-primary-400 text-sm font-semibold uppercase tracking-widest">Simple Process</span>
                <h2 class="text-3xl md:text-5xl font-black mt-3 mb-4">How It <span class="gradient-text">Works</span></h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 gsap-stagger">
                <div class="text-center group">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center mx-auto mb-4 text-2xl font-black group-hover:scale-110 transition-transform duration-300">1</div>
                    <h4 class="font-bold mb-2">Choose Service</h4>
                    <p class="text-sm text-gray-400">Select from Members, Views, or Reactions</p>
                </div>
                <div class="text-center group">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center mx-auto mb-4 text-2xl font-black group-hover:scale-110 transition-transform duration-300">2</div>
                    <h4 class="font-bold mb-2">Select Package</h4>
                    <p class="text-sm text-gray-400">Pick the quantity that fits your needs</p>
                </div>
                <div class="text-center group">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center mx-auto mb-4 text-2xl font-black group-hover:scale-110 transition-transform duration-300">3</div>
                    <h4 class="font-bold mb-2">Make Payment</h4>
                    <p class="text-sm text-gray-400">Pay securely via Paystack</p>
                </div>
                <div class="text-center group">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-green-500 to-emerald-600 flex items-center justify-center mx-auto mb-4 text-2xl font-black group-hover:scale-110 transition-transform duration-300">
                        <i class="fas fa-check"></i>
                    </div>
                    <h4 class="font-bold mb-2">Get Results</h4>
                    <p class="text-sm text-gray-400">Watch your Telegram grow instantly</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="py-20 px-4">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-16 gsap-fade-up">
                <span class="text-primary-400 text-sm font-semibold uppercase tracking-widest">Testimonials</span>
                <h2 class="text-3xl md:text-5xl font-black mt-3 mb-4">What Our <span class="gradient-text">Clients Say</span></h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 gsap-stagger">
                <div class="glass p-8">
                    <div class="flex items-center mb-4">
                        <div class="flex text-yellow-400 text-sm"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                    </div>
                    <p class="text-gray-300 text-sm leading-relaxed mb-6">"Amazing service! Got 5,000 members in just 24 hours. My channel growth has been incredible since using TeleBoost."</p>
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center font-bold text-sm">AK</div>
                        <div class="ml-3">
                            <p class="text-sm font-semibold">Alex K.</p>
                            <p class="text-xs text-gray-500">Channel Owner</p>
                        </div>
                    </div>
                </div>
                <div class="glass p-8">
                    <div class="flex items-center mb-4">
                        <div class="flex text-yellow-400 text-sm"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                    </div>
                    <p class="text-gray-300 text-sm leading-relaxed mb-6">"The views and reactions service boosted my post engagement by 300%. Fast delivery and great support team."</p>
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-green-500 to-emerald-600 flex items-center justify-center font-bold text-sm">SM</div>
                        <div class="ml-3">
                            <p class="text-sm font-semibold">Sarah M.</p>
                            <p class="text-xs text-gray-500">Community Manager</p>
                        </div>
                    </div>
                </div>
                <div class="glass p-8">
                    <div class="flex items-center mb-4">
                        <div class="flex text-yellow-400 text-sm"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i></div>
                    </div>
                    <p class="text-gray-300 text-sm leading-relaxed mb-6">"Best Telegram growth service I've used. Affordable pricing and the members are real and active. Highly recommend!"</p>
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-orange-500 to-red-600 flex items-center justify-center font-bold text-sm">DL</div>
                        <div class="ml-3">
                            <p class="text-sm font-semibold">David L.</p>
                            <p class="text-xs text-gray-500">Business Owner</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20 px-4">
        <div class="max-w-4xl mx-auto gsap-scale">
            <div class="glass p-12 md:p-16 text-center relative overflow-hidden">
                <div class="absolute inset-0 bg-gradient-to-br from-primary-600/10 to-purple-600/10"></div>
                <div class="absolute top-0 right-0 w-64 h-64 bg-primary-500/10 rounded-full blur-3xl"></div>
                <div class="absolute bottom-0 left-0 w-64 h-64 bg-purple-500/10 rounded-full blur-3xl"></div>
                <div class="relative">
                    <h2 class="text-3xl md:text-4xl font-black mb-4">Ready to <span class="gradient-text">Boost</span> Your Telegram?</h2>
                    <p class="text-gray-400 mb-8 max-w-lg mx-auto">Join thousands of satisfied customers who have grown their Telegram presence with our premium services.</p>
                    <a href="/services.php" class="btn-neon px-10 py-4 text-base">
                        <i class="fas fa-rocket mr-2"></i>
                        <span>Start Growing Today</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
