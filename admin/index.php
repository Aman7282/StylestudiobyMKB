<?php
$pageTitle = 'Store Overview & Dashboard';
require_once __DIR__ . '/includes/admin-header.php';

$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE order_status != 'Cancelled'")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalCustom = (int)$pdo->query("SELECT COUNT(*) FROM custom_orders")->fetchColumn();
$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$recentOrders = $pdo->query("SELECT * FROM orders ORDER BY id DESC LIMIT 6")->fetchAll();
$recentCustom = $pdo->query("SELECT * FROM custom_orders ORDER BY id DESC LIMIT 5")->fetchAll();
?>
<div class="admin-stats-grid">
    <div class="admin-stat-card"><div class="stat-icon revenue"><i class="las la-wallet"></i></div><div class="stat-info"><span>Total Revenue</span><h3><?php echo formatPrice($totalRevenue); ?></h3></div></div>
    <div class="admin-stat-card"><div class="stat-icon orders"><i class="las la-shopping-bag"></i></div><div class="stat-info"><span>Store Orders</span><h3><?php echo $totalOrders; ?></h3></div></div>
    <div class="admin-stat-card"><div class="stat-icon pending"><i class="las la-cut"></i></div><div class="stat-info"><span>Custom Orders</span><h3><?php echo $totalCustom; ?></h3></div></div>
    <div class="admin-stat-card"><div class="stat-icon products"><i class="las la-tshirt"></i></div><div class="stat-info"><span>Catalog Products</span><h3><?php echo $totalProducts; ?></h3></div></div>
</div>

<div class="admin-dashboard-grid">
    <div class="admin-card">
        <div class="admin-card-header"><h2>Recent Store Orders</h2><a href="<?php echo assetUrl('admin/orders.php'); ?>" class="admin-link-btn">Manage All &rarr;</a></div>
        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead><tr><th>Order #</th><th>Customer</th><th>City</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($recentOrders as $ord): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($ord['order_number']); ?></strong></td>
                            <td><div><?php echo htmlspecialchars($ord['customer_name']); ?></div><small class="text-muted"><?php echo htmlspecialchars($ord['customer_phone']); ?></small></td>
                            <td><?php echo htmlspecialchars($ord['customer_city']); ?></td>
                            <td><strong><?php echo formatPrice($ord['total_amount']); ?></strong></td>
                            <td><span class="status-badge status-<?php echo strtolower($ord['order_status']); ?>"><?php echo htmlspecialchars($ord['order_status']); ?></span></td>
                            <td><a href="<?php echo assetUrl('admin/orders.php?view=' . (int)$ord['id']); ?>" class="admin-btn admin-btn-sm admin-btn-outline">Manage</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card-header"><h2>Recent Custom Requests</h2><a href="<?php echo assetUrl('admin/custom-orders.php'); ?>" class="admin-link-btn">View All &rarr;</a></div>
        <div class="admin-mini-products">
            <?php foreach ($recentCustom as $co): ?>
                <div class="admin-mini-prod-item">
                    <?php if (!empty($co['reference_image'])): ?><img src="<?php echo htmlspecialchars(assetUrl($co['reference_image'])); ?>" alt=""><?php endif; ?>
                    <div class="mini-prod-meta"><h4><?php echo htmlspecialchars($co['reference_number'] . ' — ' . $co['customer_name']); ?></h4><span><?php echo htmlspecialchars($co['category_name'] . ' • ' . $co['status']); ?></span></div>
                    <a href="<?php echo assetUrl('admin/custom-orders.php?view=' . (int)$co['id']); ?>" class="admin-btn admin-btn-sm admin-btn-outline">Open</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
