<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDB();

$orderQuery = trim($_GET['order'] ?? '');
$foundOrder = null;
$orderItems = [];
$foundCustom = null;
$searchError = '';

if ($orderQuery !== '') {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? OR customer_phone = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$orderQuery, $orderQuery]);
    $foundOrder = $stmt->fetch();

    if ($foundOrder) {
        $st = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $st->execute([$foundOrder['id']]);
        $orderItems = $st->fetchAll();
    } else {
        $stC = $pdo->prepare("SELECT * FROM custom_orders WHERE reference_number = ? OR customer_phone = ? ORDER BY id DESC LIMIT 1");
        $stC->execute([$orderQuery, $orderQuery]);
        $foundCustom = $stC->fetch();
        if (!$foundCustom) {
            $searchError = 'No order found matching "' . htmlspecialchars($orderQuery) . '". Try MKB-1001, MKB-CUST-1001, or your phone number.';
        }
    }
}

$pageTitle = 'Track My Order';
$pageMetaTitle = 'Track Your Order — Live Dispatch & Custom Stitching Status | StyleStudioByMKB';
$pageDescription = 'Track your StyleStudioByMKB order or bespoke custom-stitching status online using your Order Number (MKB-1001), Custom Reference (MKB-CUST-1001), or phone number.';
$pageKeywords = 'track StyleStudioByMKB order, check Pakistani dress dispatch status, custom stitching order status, Shop MKB order tracking';
require_once __DIR__ . '/includes/header.php';
?>
<section class="aoud-page-header">
    <div class="aoud-container">
        <div class="aoud-breadcrumb"><a href="<?php echo assetUrl('index.php'); ?>">Home</a><span>/</span><span>Track My Order</span></div>
        <h1 class="aoud-page-title">Track Your Order</h1>
        <p class="aoud-page-subtitle">Enter your Order Number (MKB-1001), Custom Order Ref (MKB-CUST-1001), or Phone Number.</p>
    </div>
</section>

<section class="aoud-section">
    <div class="aoud-container aoud-narrow-container">
        <div class="aoud-track-box">
            <form method="GET" action="<?php echo assetUrl('track-order.php'); ?>" class="aoud-track-form">
                <input type="text" name="order" placeholder="Enter Order # (MKB-1001 / MKB-CUST-1001) or Phone" value="<?php echo htmlspecialchars($orderQuery); ?>" required>
                <button type="submit" class="aoud-btn aoud-btn-black">Track Order</button>
            </form>

            <?php if ($searchError): ?><div class="aoud-alert-error mt-20"><?php echo $searchError; ?></div><?php endif; ?>

            <?php if ($foundOrder):
                $steps = ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered'];
                $idx = array_search($foundOrder['order_status'], $steps, true);
                if ($idx === false) $idx = 0;
            ?>
                <div class="aoud-track-result">
                    <div class="track-header-row">
                        <div><span class="track-label">Order #</span><h3><?php echo htmlspecialchars($foundOrder['order_number']); ?></h3></div>
                        <div><span class="track-label">Status</span><strong><?php echo htmlspecialchars($foundOrder['order_status']); ?></strong></div>
                        <div><span class="track-label">Total</span><strong><?php echo formatPrice($foundOrder['total_amount']); ?></strong></div>
                    </div>
                    <div class="aoud-status-stepper">
                        <?php foreach ($steps as $i => $st): ?>
                            <div class="step-item <?php echo $i <= $idx ? 'completed' : ''; ?>"><div class="step-circle"><?php echo $i + 1; ?></div><span><?php echo $st; ?></span></div>
                        <?php endforeach; ?>
                    </div>
                    <div class="confirm-details-box mt-20">
                        <h4>Items</h4>
                        <?php foreach ($orderItems as $oi): ?>
                            <div class="confirm-item-row">
                                <span><?php echo htmlspecialchars($oi['product_title']); ?> (Size: <?php echo htmlspecialchars($oi['size']); ?>) &times; <?php echo (int)$oi['quantity']; ?></span>
                                <strong><?php echo formatPrice($oi['line_total']); ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php elseif ($foundCustom):
                $steps = ['Pending Review', 'Quoted', 'In Stitching', 'Ready', 'Shipped', 'Delivered'];
                $idx = array_search($foundCustom['status'], $steps, true);
                if ($idx === false) $idx = 0;
            ?>
                <div class="aoud-track-result">
                    <div class="track-header-row">
                        <div><span class="track-label">Custom Ref</span><h3><?php echo htmlspecialchars($foundCustom['reference_number']); ?></h3></div>
                        <div><span class="track-label">Atelier Status</span><strong><?php echo htmlspecialchars($foundCustom['status']); ?></strong></div>
                        <div><span class="track-label">Quote</span><strong><?php echo $foundCustom['quoted_price'] ? formatPrice($foundCustom['quoted_price']) : 'Pending Quote'; ?></strong></div>
                    </div>
                    <div class="aoud-status-stepper">
                        <?php foreach ($steps as $i => $st): ?>
                            <div class="step-item <?php echo $i <= $idx ? 'completed' : ''; ?>"><div class="step-circle"><?php echo $i + 1; ?></div><span><?php echo $st; ?></span></div>
                        <?php endforeach; ?>
                    </div>
                    <div class="confirm-details-box mt-20">
                        <h4>Bespoke Order Summary</h4>
                        <p><strong><?php echo htmlspecialchars($foundCustom['customer_name']); ?></strong> &mdash; <?php echo htmlspecialchars($foundCustom['category_name']); ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
