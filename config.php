<?php
/**
 * Application Configuration
 * Telegram Services SaaS Platform
 */

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'telegram_services');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Settings
define('APP_NAME', 'TeleBoost');
define('APP_URL', 'http://localhost');
define('APP_VERSION', '1.0.0');
define('APP_CURRENCY', 'GHS');
define('APP_CURRENCY_SYMBOL', '₵');

// Paystack Configuration
define('PAYSTACK_PUBLIC_KEY', 'pk_test_xxxxxxxxxxxxxxxxxxxxx');
define('PAYSTACK_SECRET_KEY', 'sk_test_xxxxxxxxxxxxxxxxxxxxx');
define('PAYSTACK_WEBHOOK_SECRET', '');
define('PAYSTACK_CALLBACK_URL', APP_URL . '/payment-callback.php');

// Session Configuration
define('SESSION_LIFETIME', 86400); // 24 hours
define('SESSION_NAME', 'tgboost_session');
define('REMEMBER_ME_DURATION', 2592000); // 30 days

// Security
define('CSRF_TOKEN_NAME', '_csrf_token');
define('RATE_LIMIT_WINDOW', 900); // 15 minutes
define('RATE_LIMIT_MAX_ATTEMPTS', 5);
define('BCRYPT_COST', 12);

// Upload settings
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB

// Timezone
date_default_timezone_set('UTC');
