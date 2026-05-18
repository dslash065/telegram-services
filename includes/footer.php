    </main>

    <!-- Footer -->
    <footer class="relative z-10 mt-20 border-t border-white/5 bg-dark-950/80 backdrop-blur-xl">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-12">
                <!-- Brand -->
                <div class="md:col-span-1">
                    <a href="/" class="flex items-center space-x-2 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center">
                            <i class="fab fa-telegram text-white text-xl"></i>
                        </div>
                        <span class="text-xl font-bold bg-gradient-to-r from-primary-400 to-purple-400 bg-clip-text text-transparent"><?= APP_NAME ?></span>
                    </a>
                    <p class="text-gray-400 text-sm leading-relaxed mb-6">Premium Telegram growth services. Boost your channels and groups with real engagement.</p>
                    <div class="flex space-x-3">
                        <a href="#" class="w-10 h-10 rounded-xl bg-white/5 hover:bg-primary-500/20 border border-white/10 flex items-center justify-center text-gray-400 hover:text-primary-400 transition-all duration-300"><i class="fab fa-telegram"></i></a>
                        <a href="#" class="w-10 h-10 rounded-xl bg-white/5 hover:bg-primary-500/20 border border-white/10 flex items-center justify-center text-gray-400 hover:text-primary-400 transition-all duration-300"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="w-10 h-10 rounded-xl bg-white/5 hover:bg-primary-500/20 border border-white/10 flex items-center justify-center text-gray-400 hover:text-primary-400 transition-all duration-300"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div>
                    <h4 class="text-sm font-semibold text-white uppercase tracking-wider mb-4">Services</h4>
                    <ul class="space-y-3">
                        <li><a href="/services.php" class="text-sm text-gray-400 hover:text-white transition-colors">Telegram Members</a></li>
                        <li><a href="/services.php" class="text-sm text-gray-400 hover:text-white transition-colors">Post Views</a></li>
                        <li><a href="/services.php" class="text-sm text-gray-400 hover:text-white transition-colors">Post Reactions</a></li>
                        <li><a href="/pricing.php" class="text-sm text-gray-400 hover:text-white transition-colors">Pricing</a></li>
                    </ul>
                </div>

                <!-- Account -->
                <div>
                    <h4 class="text-sm font-semibold text-white uppercase tracking-wider mb-4">Account</h4>
                    <ul class="space-y-3">
                        <li><a href="/dashboard.php" class="text-sm text-gray-400 hover:text-white transition-colors">Dashboard</a></li>
                        <li><a href="/orders.php" class="text-sm text-gray-400 hover:text-white transition-colors">My Orders</a></li>
                        <li><a href="/profile.php" class="text-sm text-gray-400 hover:text-white transition-colors">Profile Settings</a></li>
                        <li><a href="/signup.php" class="text-sm text-gray-400 hover:text-white transition-colors">Create Account</a></li>
                    </ul>
                </div>

                <!-- Support -->
                <div>
                    <h4 class="text-sm font-semibold text-white uppercase tracking-wider mb-4">Support</h4>
                    <ul class="space-y-3">
                        <li><a href="#" class="text-sm text-gray-400 hover:text-white transition-colors">Help Center</a></li>
                        <li><a href="#" class="text-sm text-gray-400 hover:text-white transition-colors">Contact Us</a></li>
                        <li><a href="#" class="text-sm text-gray-400 hover:text-white transition-colors">Terms of Service</a></li>
                        <li><a href="#" class="text-sm text-gray-400 hover:text-white transition-colors">Privacy Policy</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-12 pt-8 border-t border-white/5 flex flex-col md:flex-row items-center justify-between">
                <p class="text-sm text-gray-500">&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</p>
                <p class="text-sm text-gray-500 mt-2 md:mt-0">Made with <i class="fas fa-heart text-red-500"></i> for Telegram communities</p>
            </div>
        </div>
    </footer>

    <!-- Custom JS -->
    <script src="/assets/js/app.js"></script>
    <?php if (isset($extraJS)): ?>
        <?= $extraJS ?>
    <?php endif; ?>

    <script>
        // Auto-dismiss flash messages
        setTimeout(() => {
            document.querySelectorAll('.flash-message').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateX(100%)';
                setTimeout(() => el.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>
