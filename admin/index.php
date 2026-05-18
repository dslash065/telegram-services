<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
$stats = getAdminStats();
?>

<!-- Stats Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="stat-card glass p-6">
        <div class="flex items-center justify-between mb-3">
            <div class="w-12 h-12 rounded-xl bg-primary-500/20 flex items-center justify-center"><i class="fas fa-users text-primary-400"></i></div>
            <span class="text-xs px-2 py-1 rounded-full bg-green-500/20 text-green-400">+<?= $stats['new_users'] ?> today</span>
        </div>
        <div class="text-2xl font-bold"><?= number_format($stats['total_users']) ?></div>
        <p class="text-xs text-gray-400 mt-1">Total Users</p>
    </div>
    <div class="stat-card glass p-6">
        <div class="flex items-center justify-between mb-3">
            <div class="w-12 h-12 rounded-xl bg-blue-500/20 flex items-center justify-center"><i class="fas fa-shopping-bag text-blue-400"></i></div>
            <span class="text-xs px-2 py-1 rounded-full bg-blue-500/20 text-blue-400"><?= $stats['today_orders'] ?> today</span>
        </div>
        <div class="text-2xl font-bold"><?= number_format($stats['total_orders']) ?></div>
        <p class="text-xs text-gray-400 mt-1">Total Orders</p>
    </div>
    <div class="stat-card glass p-6">
        <div class="flex items-center justify-between mb-3">
            <div class="w-12 h-12 rounded-xl bg-green-500/20 flex items-center justify-center"><i class="fas fa-money-bill-wave text-green-400"></i></div>
            <span class="text-xs px-2 py-1 rounded-full bg-green-500/20 text-green-400"><?= formatCurrency($stats['today_revenue']) ?> today</span>
        </div>
        <div class="text-2xl font-bold"><?= formatCurrency($stats['total_revenue']) ?></div>
        <p class="text-xs text-gray-400 mt-1">Total Revenue</p>
    </div>
    <div class="stat-card glass p-6">
        <div class="flex items-center justify-between mb-3">
            <div class="w-12 h-12 rounded-xl bg-yellow-500/20 flex items-center justify-center"><i class="fas fa-clock text-yellow-400"></i></div>
        </div>
        <div class="text-2xl font-bold"><?= number_format($stats['pending_orders']) ?></div>
        <p class="text-xs text-gray-400 mt-1">Pending Orders</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Revenue Chart -->
    <div class="glass p-6">
        <h3 class="text-lg font-bold mb-4">Revenue (Last 6 Months)</h3>
        <div class="chart-container">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>

    <!-- Orders by Service -->
    <div class="glass p-6">
        <h3 class="text-lg font-bold mb-4">Orders by Service</h3>
        <div class="chart-container">
            <canvas id="serviceChart"></canvas>
        </div>
    </div>
</div>

<!-- Recent Orders -->
<div class="glass p-6 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-bold">Recent Orders</h3>
        <a href="/admin/orders.php" class="text-xs text-primary-400 hover:text-primary-300">View All</a>
    </div>
    <?php
    $db = getDB();
    $recentOrders = $db->query(
        "SELECT o.*, u.username, s.name as service_name, sp.name as package_name 
         FROM orders o 
         JOIN users u ON o.user_id = u.id 
         JOIN services s ON o.service_id = s.id 
         JOIN service_packages sp ON o.package_id = sp.id 
         ORDER BY o.created_at DESC LIMIT 10"
    )->fetchAll();
    ?>
    <div class="overflow-x-auto">
        <table class="table-glass">
            <thead>
                <tr><th>Order ID</th><th>User</th><th>Service</th><th>Amount</th><th>Status</th><th>Payment</th><th>Date</th></tr>
            </thead>
            <tbody>
                <?php foreach ($recentOrders as $order): ?>
                <tr>
                    <td class="font-mono text-xs"><?= sanitize($order['order_id']) ?></td>
                    <td class="text-sm"><?= sanitize($order['username']) ?></td>
                    <td class="text-sm"><?= sanitize($order['service_name']) ?></td>
                    <td class="font-medium"><?= formatCurrency((float)$order['final_amount']) ?></td>
                    <td><?= statusBadge($order['status']) ?></td>
                    <td><?= statusBadge($order['payment_status']) ?></td>
                    <td class="text-xs text-gray-500"><?= timeAgo($order['created_at']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Charts Script -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Revenue Chart
    const revenueData = <?= json_encode($stats['monthly_revenue']) ?>;
    const revenueCtx = document.getElementById('revenueChart');
    if (revenueCtx) {
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: revenueData.map(d => d.month),
                datasets: [{
                    label: 'Revenue (<?= APP_CURRENCY ?>)',
                    data: revenueData.map(d => parseFloat(d.revenue)),
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99,102,241,0.1)',
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#6366f1',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#64748b' } },
                    x: { grid: { display: false }, ticks: { color: '#64748b' } }
                }
            }
        });
    }

    // Service Chart
    const serviceData = <?= json_encode($stats['orders_by_service']) ?>;
    const serviceCtx = document.getElementById('serviceChart');
    if (serviceCtx) {
        new Chart(serviceCtx, {
            type: 'doughnut',
            data: {
                labels: serviceData.map(d => d.name),
                datasets: [{
                    data: serviceData.map(d => parseInt(d.count)),
                    backgroundColor: ['#6366f1', '#8b5cf6', '#ec4899'],
                    borderColor: '#020617',
                    borderWidth: 3,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { color: '#94a3b8', padding: 20 } } }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
