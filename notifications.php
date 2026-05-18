<?php
$pageTitle = 'Notifications';
require_once __DIR__ . '/includes/functions.php';
initSession();
requireLogin();

$user = getCurrentUser();
$notifications = getUserNotifications($user['id'], 50);

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? OR is_global = 1");
    $stmt->execute([$user['id']]);
    setFlash('success', 'All notifications marked as read.');
    redirect('/notifications.php');
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="py-8 px-4">
    <div class="max-w-3xl mx-auto">
        <div class="flex items-center justify-between mb-8 gsap-fade-up">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold"><span class="gradient-text">Notifications</span></h1>
                <p class="text-gray-400 text-sm mt-1"><?= count($notifications) ?> notifications</p>
            </div>
            <a href="?mark_all_read=1" class="btn-neon-outline px-4 py-2 text-xs">
                <i class="fas fa-check-double mr-1"></i>Mark All Read
            </a>
        </div>

        <?php if (empty($notifications)): ?>
            <div class="glass p-16 text-center gsap-fade-up">
                <div class="w-20 h-20 rounded-2xl bg-white/5 flex items-center justify-center mx-auto mb-6"><i class="fas fa-bell-slash text-3xl text-gray-600"></i></div>
                <h3 class="text-xl font-bold mb-2">No notifications</h3>
                <p class="text-gray-400">You're all caught up!</p>
            </div>
        <?php else: ?>
            <div class="space-y-3 gsap-stagger">
                <?php foreach ($notifications as $notif): ?>
                <div class="glass p-5 <?= $notif['is_read'] ? 'opacity-60' : '' ?> hover:opacity-100 transition-opacity">
                    <div class="flex items-start">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center mr-4 flex-shrink-0
                            <?= $notif['type'] === 'success' ? 'bg-green-500/20 text-green-400' : '' ?>
                            <?= $notif['type'] === 'warning' ? 'bg-yellow-500/20 text-yellow-400' : '' ?>
                            <?= $notif['type'] === 'error' ? 'bg-red-500/20 text-red-400' : '' ?>
                            <?= $notif['type'] === 'info' ? 'bg-blue-500/20 text-blue-400' : '' ?>
                            <?= $notif['type'] === 'promo' ? 'bg-purple-500/20 text-purple-400' : '' ?>
                        ">
                            <i class="fas <?= $notif['type'] === 'success' ? 'fa-check-circle' : ($notif['type'] === 'error' ? 'fa-exclamation-circle' : ($notif['type'] === 'warning' ? 'fa-exclamation-triangle' : ($notif['type'] === 'promo' ? 'fa-gift' : 'fa-info-circle'))) ?>"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between mb-1">
                                <h4 class="text-sm font-semibold"><?= sanitize($notif['title']) ?></h4>
                                <span class="text-xs text-gray-500 flex-shrink-0 ml-2"><?= timeAgo($notif['created_at']) ?></span>
                            </div>
                            <p class="text-sm text-gray-400"><?= sanitize($notif['message']) ?></p>
                            <?php if ($notif['link']): ?>
                                <a href="<?= sanitize($notif['link']) ?>" class="text-xs text-primary-400 hover:text-primary-300 mt-2 inline-block">View details <i class="fas fa-arrow-right ml-1"></i></a>
                            <?php endif; ?>
                        </div>
                        <?php if (!$notif['is_read']): ?>
                            <div class="w-2 h-2 rounded-full bg-primary-500 ml-2 mt-2 flex-shrink-0"></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
