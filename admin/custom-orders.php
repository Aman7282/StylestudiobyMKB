<?php
$pageTitle = 'Custom / Bespoke Orders';
require_once __DIR__ . '/includes/admin-header.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_custom'])) {
    if (!verifyCsrf()) {
        $msg = 'Security token mismatch. Please refresh and try again.';
    } else {
        $qPrice = $_POST['quoted_price'] !== '' ? (float)$_POST['quoted_price'] : null;
        $pdo->prepare("UPDATE custom_orders SET status=?, quoted_price=?, admin_notes=? WHERE id=?")
            ->execute([$_POST['status'], $qPrice, trim($_POST['admin_notes'] ?? ''), (int)$_POST['custom_id']]);
        $msg = 'Custom order updated.';
    }
}

$viewCo = null;
if (!empty($_GET['view'])) {
    $st = $pdo->prepare("SELECT * FROM custom_orders WHERE id = ?");
    $st->execute([(int)$_GET['view']]);
    $viewCo = $st->fetch();
}
$customOrders = $pdo->query("SELECT * FROM custom_orders ORDER BY id DESC")->fetchAll();
?>
<?php if ($msg): ?><div class="admin-alert success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

<?php if ($viewCo):
    $waPhone = normalizeWaPhone($viewCo['customer_phone']);
?>
<div class="admin-card mb-25">
    <div class="admin-card-header">
        <div>
            <img src="<?php echo assetUrl('assets/images/logo.png'); ?>" alt="Style Studio by MKB" class="admin-invoice-logo">
            <h2>Custom Order #<?php echo htmlspecialchars($viewCo['reference_number']); ?></h2>
        </div>
        <div class="header-actions-inline no-print">
            <button type="button" onclick="window.print()" class="admin-btn admin-btn-outline admin-btn-sm"><i class="las la-print"></i> Print Tailoring Sheet</button>
            <a href="<?php echo assetUrl('admin/custom-orders.php'); ?>" class="admin-btn admin-btn-outline admin-btn-sm">&larr; All Custom Orders</a>
        </div>
    </div>
    <div class="admin-order-detail-grid">
        <div>
            <div class="order-info-boxes mb-25">
                <div class="order-info-box">
                    <h4>Client</h4>
                    <p><strong><?php echo htmlspecialchars($viewCo['customer_name']); ?></strong></p>
                    <p><?php echo htmlspecialchars($viewCo['customer_phone']); ?> &bull; <?php echo htmlspecialchars($viewCo['customer_city']); ?></p>
                    <a href="https://wa.me/<?php echo htmlspecialchars($waPhone); ?>" target="_blank" class="admin-wa-btn no-print"><i class="lab la-whatsapp"></i> Send Quote on WhatsApp</a>
                </div>
                <div class="order-info-box">
                    <h4>Preferences</h4>
                    <p><strong>Category:</strong> <?php echo htmlspecialchars($viewCo['category_name']); ?></p>
                    <p><strong>Fabric:</strong> <?php echo htmlspecialchars($viewCo['fabric_preference'] ?: '—'); ?></p>
                    <p><strong>Color:</strong> <?php echo htmlspecialchars($viewCo['color_preference'] ?: '—'); ?></p>
                    <p><strong>Event Date:</strong> <?php echo htmlspecialchars($viewCo['event_date'] ?: '—'); ?></p>
                </div>
            </div>
            <div class="order-info-boxes mb-25">
                <div class="order-info-box">
                    <h4>1. Shirt Measurements (Inches)</h4>
                    <p>Shoulder: <strong><?php echo htmlspecialchars($viewCo['shoulder']); ?></strong> | Arm Hole: <strong><?php echo htmlspecialchars($viewCo['arm_hole']); ?></strong> | Chest: <strong><?php echo htmlspecialchars($viewCo['chest']); ?></strong> | Waist: <strong><?php echo htmlspecialchars($viewCo['waist']); ?></strong> | Sleeves: <strong><?php echo htmlspecialchars($viewCo['sleeves']); ?></strong> | Hip: <strong><?php echo htmlspecialchars($viewCo['hip']); ?></strong> | Daman: <strong><?php echo htmlspecialchars($viewCo['daman']); ?></strong> | Length: <strong><?php echo htmlspecialchars($viewCo['shirt_length']); ?></strong></p>
                </div>
                <div class="order-info-box">
                    <h4>2. Trouser Measurements (Inches)</h4>
                    <p>Belt: <strong><?php echo htmlspecialchars($viewCo['belt_lastic']); ?></strong> | Fly: <strong><?php echo htmlspecialchars($viewCo['fly']); ?></strong> | Thigh: <strong><?php echo htmlspecialchars($viewCo['thigh']); ?></strong> | Bottom: <strong><?php echo htmlspecialchars($viewCo['bottom']); ?></strong> | Length: <strong><?php echo htmlspecialchars($viewCo['trouser_length']); ?></strong> | Lastic: <strong><?php echo htmlspecialchars($viewCo['lastic_style']); ?></strong></p>
                </div>
            </div>
            <?php if (!empty($viewCo['customization_notes'])): ?><div class="customer-note-callout"><strong>Notes:</strong> <?php echo htmlspecialchars($viewCo['customization_notes']); ?></div><?php endif; ?>
        </div>
        <div class="order-status-Action-panel no-print">
            <h3>Quote &amp; Status</h3>
            <form method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="update_custom" value="1">
                <input type="hidden" name="custom_id" value="<?php echo (int)$viewCo['id']; ?>">
                <div class="admin-form-group"><label>Status</label><select name="status"><?php foreach (['Pending Review','Quoted','In Stitching','Ready','Shipped','Delivered','Cancelled'] as $st): ?><option value="<?php echo $st; ?>" <?php echo $viewCo['status'] === $st ? 'selected' : ''; ?>><?php echo $st; ?></option><?php endforeach; ?></select></div>
                <div class="admin-form-group"><label>Quoted Price (PKR)</label><input type="number" step="0.01" name="quoted_price" value="<?php echo htmlspecialchars($viewCo['quoted_price'] ?? ''); ?>"></div>
                <div class="admin-form-group"><label>Atelier Notes</label><textarea name="admin_notes" rows="3"><?php echo htmlspecialchars($viewCo['admin_notes'] ?? ''); ?></textarea></div>
                <button type="submit" class="admin-btn admin-btn-primary admin-btn-full">Update Custom Order</button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="admin-card">
    <div class="admin-card-header"><h2>Custom Order Requests (<?php echo count($customOrders); ?>)</h2></div>
    <div class="admin-table-responsive">
        <table class="admin-table">
            <thead><tr><th>Ref #</th><th>Client</th><th>Category</th><th>Quote</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($customOrders as $co): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($co['reference_number']); ?></strong></td>
                        <td><?php echo htmlspecialchars($co['customer_name']); ?><small class="d-block text-muted"><?php echo htmlspecialchars($co['customer_phone']); ?></small></td>
                        <td><?php echo htmlspecialchars($co['category_name']); ?></td>
                        <td><?php echo $co['quoted_price'] ? formatPrice($co['quoted_price']) : 'Pending'; ?></td>
                        <td><span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $co['status'])); ?>"><?php echo htmlspecialchars($co['status']); ?></span></td>
                        <td><a href="<?php echo assetUrl('admin/custom-orders.php?view=' . (int)$co['id']); ?>" class="admin-btn admin-btn-sm admin-btn-primary">Inspect</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
