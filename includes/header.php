<?php
require_once __DIR__ . '/functions.php';
initSession();
checkRememberMe();
$currentUser = getCurrentUser();
$unreadCount = $currentUser ? getUnreadNotificationCount($currentUser['id']) : 0;
$activeBroadcasts = getActiveBroadcasts();
$popupPromo = getPopupPromotion();
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' | ' : '' ?><?= APP_NAME ?></title>
    <meta name="description" content="<?= isset($pageDescription) ? sanitize($pageDescription) : 'Premium Telegram Growth Services - Members, Views & Reactions' ?>">
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { 50:'#eef2ff',100:'#e0e7ff',200:'#c7d2fe',300:'#a5b4fc',400:'#818cf8',500:'#6366f1',600:'#4f46e5',700:'#4338ca',800:'#3730a3',900:'#312e81' },
                        dark: { 50:'#f8fafc',100:'#f1f5f9',200:'#e2e8f0',300:'#cbd5e1',400:'#94a3b8',500:'#64748b',600:'#475569',700:'#334155',800:'#1e293b',900:'#0f172a',950:'#020617' }
                    },
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                    animation: {
                        'float': 'float 6s ease-in-out infinite',
                        'glow': 'glow 2s ease-in-out infinite alternate',
                        'slide-up': 'slideUp 0.5s ease-out',
                        'fade-in': 'fadeIn 0.5s ease-out',
                        'pulse-slow': 'pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                    },
                    keyframes: {
                        float: { '0%, 100%': { transform: 'translateY(0px)' }, '50%': { transform: 'translateY(-20px)' } },
                        glow: { '0%': { boxShadow: '0 0 5px rgba(99,102,241,0.5), 0 0 20px rgba(99,102,241,0.2)' }, '100%': { boxShadow: '0 0 20px rgba(99,102,241,0.8), 0 0 60px rgba(99,102,241,0.4)' } },
                        slideUp: { '0%': { opacity: '0', transform: 'translateY(20px)' }, '100%': { opacity: '1', transform: 'translateY(0)' } },
                        fadeIn: { '0%': { opacity: '0' }, '100%': { opacity: '1' } },
                    }
                }
            }
        }
    </script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- GSAP -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
    
    <!-- Three.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    
    <!-- Custom Styles -->
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-dark-950 text-white font-sans antialiased min-h-screen overflow-x-hidden">
    
    <!-- Particle Background Canvas -->
    <canvas id="particles-canvas" class="fixed inset-0 pointer-events-none z-0"></canvas>
    
    <!-- Three.js Background -->
    <div id="three-bg" class="fixed inset-0 pointer-events-none z-0"></div>

    <!-- Navigation -->
    <nav id="main-nav" class="fixed top-0 left-0 right-0 z-50 transition-all duration-300">
        <div class="backdrop-blur-xl bg-dark-950/70 border-b border-white/5">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16 md:h-20">
                    <!-- Logo -->
                    <a href="/" class="flex items-center space-x-2 group">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center transform group-hover:scale-110 transition-transform duration-300">
                            <i class="fab fa-telegram text-white text-xl"></i>
                        </div>
                        <span class="text-xl font-bold bg-gradient-to-r from-primary-400 to-purple-400 bg-clip-text text-transparent"><?= APP_NAME ?></span>
                    </a>

                    <!-- Desktop Menu -->
                    <div class="hidden md:flex items-center space-x-1">
                        <a href="/" class="nav-link px-4 py-2 rounded-lg text-sm font-medium text-gray-300 hover:text-white hover:bg-white/5 transition-all duration-200">Home</a>
                        <a href="/services.php" class="nav-link px-4 py-2 rounded-lg text-sm font-medium text-gray-300 hover:text-white hover:bg-white/5 transition-all duration-200">Services</a>
                        <a href="/pricing.php" class="nav-link px-4 py-2 rounded-lg text-sm font-medium text-gray-300 hover:text-white hover:bg-white/5 transition-all duration-200">Pricing</a>
                        <?php if ($currentUser): ?>
                            <a href="/dashboard.php" class="nav-link px-4 py-2 rounded-lg text-sm font-medium text-gray-300 hover:text-white hover:bg-white/5 transition-all duration-200">Dashboard</a>
                            <div class="relative ml-2" x-data="{ open: false }">
                                <button onclick="toggleUserMenu()" class="flex items-center space-x-2 px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 transition-all duration-200">
                                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center text-sm font-bold">
                                        <?= strtoupper(substr($currentUser['username'], 0, 1)) ?>
                                    </div>
                                    <span class="text-sm font-medium"><?= sanitize($currentUser['username']) ?></span>
                                    <?php if ($unreadCount > 0): ?>
                                        <span class="w-5 h-5 bg-red-500 rounded-full text-xs flex items-center justify-center"><?= $unreadCount ?></span>
                                    <?php endif; ?>
                                    <i class="fas fa-chevron-down text-xs text-gray-400"></i>
                                </button>
                                <div id="user-menu" class="hidden absolute right-0 mt-2 w-56 rounded-xl bg-dark-800/95 backdrop-blur-xl border border-white/10 shadow-2xl overflow-hidden">
                                    <div class="p-3 border-b border-white/5">
                                        <p class="text-sm font-semibold"><?= sanitize($currentUser['full_name'] ?: $currentUser['username']) ?></p>
                                        <p class="text-xs text-gray-400"><?= sanitize($currentUser['email']) ?></p>
                                    </div>
                                    <div class="py-1">
                                        <a href="/dashboard.php" class="flex items-center px-4 py-2 text-sm text-gray-300 hover:bg-white/5 hover:text-white"><i class="fas fa-tachometer-alt w-5 mr-2"></i>Dashboard</a>
                                        <a href="/orders.php" class="flex items-center px-4 py-2 text-sm text-gray-300 hover:bg-white/5 hover:text-white"><i class="fas fa-shopping-bag w-5 mr-2"></i>My Orders</a>
                                        <a href="/profile.php" class="flex items-center px-4 py-2 text-sm text-gray-300 hover:bg-white/5 hover:text-white"><i class="fas fa-user w-5 mr-2"></i>Profile</a>
                                        <a href="/notifications.php" class="flex items-center px-4 py-2 text-sm text-gray-300 hover:bg-white/5 hover:text-white">
                                            <i class="fas fa-bell w-5 mr-2"></i>Notifications
                                            <?php if ($unreadCount > 0): ?>
                                                <span class="ml-auto bg-red-500 text-xs px-2 py-0.5 rounded-full"><?= $unreadCount ?></span>
                                            <?php endif; ?>
                                        </a>
                                    </div>
                                    <div class="border-t border-white/5 py-1">
                                        <a href="/logout.php" class="flex items-center px-4 py-2 text-sm text-red-400 hover:bg-red-500/10"><i class="fas fa-sign-out-alt w-5 mr-2"></i>Logout</a>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="/login.php" class="ml-2 px-5 py-2.5 rounded-xl text-sm font-medium text-gray-300 hover:text-white border border-white/10 hover:border-white/20 transition-all duration-200">Login</a>
                            <a href="/signup.php" class="ml-1 px-5 py-2.5 rounded-xl text-sm font-semibold bg-gradient-to-r from-primary-600 to-purple-600 hover:from-primary-500 hover:to-purple-500 text-white shadow-lg shadow-primary-500/25 hover:shadow-primary-500/40 transition-all duration-300">Get Started</a>
                        <?php endif; ?>
                    </div>

                    <!-- Mobile Menu Button -->
                    <button onclick="toggleMobileMenu()" class="md:hidden p-2 rounded-lg hover:bg-white/5 transition-colors" id="mobile-menu-btn">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="hidden md:hidden backdrop-blur-xl bg-dark-950/95 border-b border-white/5">
            <div class="px-4 py-4 space-y-2">
                <a href="/" class="block px-4 py-3 rounded-xl text-gray-300 hover:bg-white/5 hover:text-white transition-all">Home</a>
                <a href="/services.php" class="block px-4 py-3 rounded-xl text-gray-300 hover:bg-white/5 hover:text-white transition-all">Services</a>
                <a href="/pricing.php" class="block px-4 py-3 rounded-xl text-gray-300 hover:bg-white/5 hover:text-white transition-all">Pricing</a>
                <?php if ($currentUser): ?>
                    <a href="/dashboard.php" class="block px-4 py-3 rounded-xl text-gray-300 hover:bg-white/5 hover:text-white transition-all">Dashboard</a>
                    <a href="/orders.php" class="block px-4 py-3 rounded-xl text-gray-300 hover:bg-white/5 hover:text-white transition-all">My Orders</a>
                    <a href="/profile.php" class="block px-4 py-3 rounded-xl text-gray-300 hover:bg-white/5 hover:text-white transition-all">Profile</a>
                    <a href="/notifications.php" class="block px-4 py-3 rounded-xl text-gray-300 hover:bg-white/5 hover:text-white transition-all">
                        Notifications <?php if ($unreadCount > 0): ?><span class="bg-red-500 text-xs px-2 py-0.5 rounded-full ml-1"><?= $unreadCount ?></span><?php endif; ?>
                    </a>
                    <a href="/logout.php" class="block px-4 py-3 rounded-xl text-red-400 hover:bg-red-500/10 transition-all">Logout</a>
                <?php else: ?>
                    <div class="pt-2 flex space-x-2">
                        <a href="/login.php" class="flex-1 text-center px-4 py-3 rounded-xl border border-white/10 text-gray-300 hover:bg-white/5 transition-all">Login</a>
                        <a href="/signup.php" class="flex-1 text-center px-4 py-3 rounded-xl bg-gradient-to-r from-primary-600 to-purple-600 text-white font-semibold transition-all">Get Started</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Flash Messages -->
    <?php foreach (['success', 'error', 'warning', 'info'] as $flashType): ?>
        <?php $flashMsg = getFlash($flashType); ?>
        <?php if ($flashMsg): ?>
            <div class="fixed top-24 right-4 z-[60] animate-slide-up flash-message" data-type="<?= $flashType ?>">
                <div class="px-6 py-4 rounded-xl backdrop-blur-xl border shadow-2xl max-w-sm
                    <?= $flashType === 'success' ? 'bg-green-500/10 border-green-500/20 text-green-400' : '' ?>
                    <?= $flashType === 'error' ? 'bg-red-500/10 border-red-500/20 text-red-400' : '' ?>
                    <?= $flashType === 'warning' ? 'bg-yellow-500/10 border-yellow-500/20 text-yellow-400' : '' ?>
                    <?= $flashType === 'info' ? 'bg-blue-500/10 border-blue-500/20 text-blue-400' : '' ?>
                ">
                    <div class="flex items-start space-x-3">
                        <i class="fas <?= $flashType === 'success' ? 'fa-check-circle' : ($flashType === 'error' ? 'fa-exclamation-circle' : ($flashType === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle')) ?> mt-0.5"></i>
                        <p class="text-sm font-medium"><?= sanitize($flashMsg) ?></p>
                        <button onclick="this.closest('.flash-message').remove()" class="ml-auto text-current opacity-50 hover:opacity-100"><i class="fas fa-times"></i></button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <!-- Promo Popup -->
    <?php if ($popupPromo && !isset($_SESSION['promo_popup_dismissed'])): ?>
    <div id="promo-popup" class="fixed inset-0 z-[70] flex items-center justify-center p-4 hidden">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="dismissPromoPopup()"></div>
        <div class="relative bg-dark-800/95 backdrop-blur-xl border border-white/10 rounded-2xl p-8 max-w-md w-full shadow-2xl animate-slide-up">
            <button onclick="dismissPromoPopup()" class="absolute top-4 right-4 text-gray-400 hover:text-white"><i class="fas fa-times text-lg"></i></button>
            <div class="text-center">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-primary-500 to-purple-600 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-fire text-2xl"></i>
                </div>
                <h3 class="text-2xl font-bold mb-2"><?= sanitize($popupPromo['title']) ?></h3>
                <p class="text-gray-400 mb-4"><?= sanitize($popupPromo['description'] ?? '') ?></p>
                <div class="text-4xl font-black bg-gradient-to-r from-primary-400 to-purple-400 bg-clip-text text-transparent mb-4">
                    <?= (float)$popupPromo['discount_value'] ?>% OFF
                </div>
                <p class="text-sm text-gray-500 mb-6">Expires: <?= date('M j, Y', strtotime($popupPromo['expires_at'])) ?></p>
                <a href="/services.php" class="inline-block w-full py-3 rounded-xl bg-gradient-to-r from-primary-600 to-purple-600 text-white font-semibold hover:shadow-lg hover:shadow-primary-500/25 transition-all duration-300">Shop Now</a>
            </div>
        </div>
    </div>
    <script>
        setTimeout(() => { document.getElementById('promo-popup').classList.remove('hidden'); }, 2000);
        function dismissPromoPopup() { 
            document.getElementById('promo-popup').classList.add('hidden');
            fetch('/api/dismiss-promo.php', { method: 'POST' });
        }
    </script>
    <?php endif; ?>

    <!-- Main Content -->
    <main class="relative z-10 pt-16 md:pt-20">
