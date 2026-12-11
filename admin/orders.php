<?php
$pageTitle = 'Order Management';
require_once __DIR__ . '/includes/admin-header.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    if (!verifyCsrf()) {
        $msg = 'Security token mismatch. Please refresh and try again.';
    } else {
        $pdo->prepare("UPDATE orders SET order_status=?, payment_status=?, admin_notes=? WHERE id=?")
            ->execute([$_POST['order_status'], $_POST['payment_status'], trim($_POST['admin_notes'] ?? ''), (int)$_POST['order_id']]);
        $msg = 'Order updated.';
    }
}

$viewOrder = null;
$viewItems = [];
if (!empty($_GET['view'])) {
    $st = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $st->execute([(int)$_GET['view']]);
    $viewOrder = $st->fetch();
    if ($viewOrder) {
        $si = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $si->execute([$viewOrder['id']]);
        $viewItems = $si->fetchAll();
    }
}
$orders = $pdo->query("SELECT * FROM orders ORDER BY id DESC")->fetchAll();
?>
<?php if ($msg): ?><div class="admin-alert success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

<?php if ($viewOrder):
    $waPhone = normalizeWaPhone($viewOrder['customer_phone']);
?>
<div class="admin-card mb-25">
    <div class="admin-card-header">
        <div>
            <img src="<?php echo assetUrl('assets/images/logo.png'); ?>" alt="Style Studio by MKB" class="admin-invoice-logo">
            <h2>Order #<?php echo htmlspecialchars($viewOrder['order_number']); ?></h2>
        </div>
        <div class="header-actions-inline no-print">
            <button type="button" onclick="window.print()" class="admin-btn admin-btn-outline admin-btn-sm"><i class="las la-print"></i> Print Invoice</button>
            <a href="<?php echo assetUrl('admin/orders.php'); ?>" class="admin-btn admin-btn-outline admin-btn-sm">&larr; All Orders</a>
        </div>
    </div>
    <div class="admin-order-detail-grid">
        <div>
            <div class="order-info-boxes mb-25">
                <div class="order-info-box">
                    <h4>Customer</h4>
                    <p><strong><?php echo htmlspecialchars($viewOrder['customer_name']); ?></strong></p>
                    <p><?php echo htmlspecialchars($viewOrder['customer_phone']); ?></p>
                    <a href="https://wa.me/<?php echo htmlspecialchars($waPhone); ?>" target="_blank" class="admin-wa-btn no-print"><i class="lab la-whatsapp"></i> WhatsApp Customer</a>
                </div>
                <div class="order-info-box">
                    <h4>Shipping &amp; Payment</h4>
                    <p><?php echo htmlspecialchars($viewOrder['customer_address'] . ', ' . $viewOrder['customer_city']); ?></p>
                    <p class="mt-10"><strong><?php echo htmlspecialchars($viewOrder['payment_method']); ?></strong> (<?php echo htmlspecialchars($viewOrder['payment_status']); ?>)</p>
                </div>
            </div>
            <table class="admin-table">
                <thead><tr><th>Product</th><th>Size / Custom</th><th>Qty</th><th>Total</th></tr></thead>
                <tbody>
                    <?php foreach ($viewItems as $it): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($it['product_title']); ?></strong></td>
                            <td><span class="size-badge"><?php echo htmlspecialchars($it['size']); ?></span><?php if (!empty($it['custom_measurements'])): ?><div class="customer-note-callout"><?php echo htmlspecialchars($it['custom_measurements']); ?></div><?php endif; ?></td>
                            <td><?php echo (int)$it['quantity']; ?></td>
                            <td><strong><?php echo formatPrice($it['line_total']); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="order-status-Action-panel no-print">
            <h3>Update Status</h3>
            <form method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="update_order" value="1">
                <input type="hidden" name="order_id" value="<?php echo (int)$viewOrder['id']; ?>">
                <div class="admin-form-group"><label>Order Status</label><select name="order_status"><?php foreach (['Pending','Confirmed','Processing','Shipped','Delivered','Cancelled'] as $st): ?><option value="<?php echo $st; ?>" <?php echo $viewOrder['order_status'] === $st ? 'selected' : ''; ?>><?php echo $st; ?></option><?php endforeach; ?></select></div>
                <div class="admin-form-group"><label>Payment Status</label><select name="payment_status"><?php foreach (['Unpaid','Paid','Advance Paid','Refunded'] as $ps): ?><option value="<?php echo $ps; ?>" <?php echo $viewOrder['payment_status'] === $ps ? 'selected' : ''; ?>><?php echo $ps; ?></option><?php endforeach; ?></select></div>
                <div class="admin-form-group"><label>Admin Notes</label><textarea name="admin_notes" rows="3"><?php echo htmlspecialchars($viewOrder['admin_notes'] ?? ''); ?></textarea></div>
                <button type="submit" class="admin-btn admin-btn-primary admin-btn-full">Save Changes</button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="admin-card">
    <div class="admin-card-header"><h2>All Orders (<?php echo count($orders); ?>)</h2></div>
    <div class="admin-table-responsive">
        <table class="admin-table">
            <thead><tr><th>Order #</th><th>Customer</th><th>City</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($o['order_number']); ?></strong></td>
                        <td><?php echo htmlspecialchars($o['customer_name']); ?><small class="d-block text-muted"><?php echo htmlspecialchars($o['customer_phone']); ?></small></td>
                        <td><?php echo htmlspecialchars($o['customer_city']); ?></td>
                        <td><strong><?php echo formatPrice($o['total_amount']); ?></strong></td>
                        <td><span class="status-badge status-<?php echo strtolower($o['order_status']); ?>"><?php echo htmlspecialchars($o['order_status']); ?></span></td>
                        <td><a href="<?php echo assetUrl('admin/orders.php?view=' . (int)$o['id']); ?>" class="admin-btn admin-btn-sm admin-btn-primary">Manage</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
