<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDB();

$cartItems = getCartItems();
$subtotal = getCartSubtotal();
$shippingFee = (float)getSetting('shipping_fee', '0');
$total = $subtotal + ($subtotal > 0 ? $shippingFee : 0);

$orderPlaced = null;
$orderItemsPlaced = [];
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    if (!verifyCsrf()) {
        $errorMsg = 'Security token expired. Please refresh and try placing your order again.';
    } elseif (empty($cartItems)) {
        $errorMsg = 'Your shopping bag is empty.';
    } else {
        $name = trim($_POST['customer_name'] ?? '');
        $email = trim($_POST['customer_email'] ?? '');
        $phone = trim($_POST['customer_phone'] ?? '');
        $address = trim($_POST['customer_address'] ?? '');
        $city = trim($_POST['customer_city'] ?? '');
        $postal = trim($_POST['customer_postal'] ?? '');
        $paymentMethod = $_POST['payment_method'] ?? 'Cash on Delivery (COD)';
        $notes = trim($_POST['customer_notes'] ?? '');

        if ($name === '' || $phone === '' || $address === '' || $city === '') {
            $errorMsg = 'Please fill in all required shipping fields.';
        } else {
            $nextId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1001 FROM orders")->fetchColumn();
            $orderNumber = 'MKB-' . $nextId;

            $stmt = $pdo->prepare("INSERT INTO orders (order_number, customer_name, customer_email, customer_phone, customer_address, customer_city, customer_postal, payment_method, subtotal, shipping_fee, total_amount, order_status, payment_status, customer_notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'Unpaid', ?)");
            $stmt->execute([$orderNumber, $name, $email, $phone, $address, $city, $postal, $paymentMethod, $subtotal, $shippingFee, $total, $notes]);
            $orderId = (int)$pdo->lastInsertId();

            $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_title, product_sku, product_image, size, custom_measurements, price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtStock = $pdo->prepare("UPDATE products SET stock = CASE WHEN stock >= ? THEN stock - ? ELSE 0 END WHERE id = ?");

            foreach ($cartItems as $item) {
                $relImg = str_replace(BASE_URL . '/', '', $item['image']);
                $stmtItem->execute([$orderId, (int)$item['product_id'], $item['title'], $item['sku'] ?? '', $relImg, $item['size'] ?? 'Medium', $item['custom_measurements'] ?? '', (float)$item['price'], (int)$item['quantity'], (float)$item['price'] * (int)$item['quantity']]);
                $stmtStock->execute([(int)$item['quantity'], (int)$item['quantity'], (int)$item['product_id']]);
            }

            $_SESSION['mkb_cart'] = [];
            $st1 = $pdo->prepare("SELECT * FROM orders WHERE id = ?"); $st1->execute([$orderId]); $orderPlaced = $st1->fetch();
            $st2 = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?"); $st2->execute([$orderId]); $orderItemsPlaced = $st2->fetchAll();
        }
    }
}

$pageTitle = $orderPlaced ? 'Order Confirmed — ' . $orderPlaced['order_number'] : 'Secure Checkout';
$pageRobots = 'noindex, nofollow';
require_once __DIR__ . '/includes/header.php';
?>

<section class="aoud-page-header">
    <div class="aoud-container">
        <div class="aoud-breadcrumb"><a href="<?php echo assetUrl('index.php'); ?>">Home</a><span>/</span><span><?php echo $orderPlaced ? 'Order Confirmation' : 'Checkout'; ?></span></div>
        <h1 class="aoud-page-title"><?php echo $orderPlaced ? 'Thank You For Your Order' : 'Secure Checkout'; ?></h1>
    </div>
</section>

<section class="aoud-section">
    <div class="aoud-container">
        <?php if ($orderPlaced):
            $waList = getBoutiqueWhatsAppContacts();
            $primaryWa = $waList[0]['intl'] ?? '923254724620';
            $waMsg = rawurlencode("Assalam-o-Alaikum StyleStudioByMKB! I placed Order #" . $orderPlaced['order_number'] . " (" . formatPrice($orderPlaced['total_amount']) . "). Please confirm.");
        ?>
            <div class="aoud-order-confirmation-card">
                <img src="<?php echo assetUrl('assets/images/logo.png'); ?>" alt="Style Studio by MKB" class="mkb-receipt-logo">
                <div class="confirm-icon"><i class="las la-check-circle"></i></div>
                <h2>Order Successfully Placed!</h2>
                <p>Your order <strong><?php echo htmlspecialchars($orderPlaced['order_number']); ?></strong> has been received.</p>
                <div class="confirm-meta-grid">
                    <div><span>Order #</span><strong><?php echo htmlspecialchars($orderPlaced['order_number']); ?></strong></div>
                    <div><span>Date</span><strong><?php echo date('M d, Y', strtotime($orderPlaced['created_at'])); ?></strong></div>
                    <div><span>Payment</span><strong><?php echo htmlspecialchars($orderPlaced['payment_method']); ?></strong></div>
                    <div><span>Total</span><strong><?php echo formatPrice($orderPlaced['total_amount']); ?></strong></div>
                </div>
                <div class="confirm-details-box">
                    <h4>Shipping To</h4>
                    <p><strong><?php echo htmlspecialchars($orderPlaced['customer_name']); ?></strong><br><?php echo htmlspecialchars($orderPlaced['customer_address'] . ', ' . $orderPlaced['customer_city']); ?><br>Phone: <?php echo htmlspecialchars($orderPlaced['customer_phone']); ?></p>
                    <h4>Ordered Items</h4>
                    <div class="confirm-items-list">
                        <?php foreach ($orderItemsPlaced as $oi): ?>
                            <div class="confirm-item-row">
                                <div>
                                    <span><?php echo htmlspecialchars($oi['product_title']); ?> (Size: <?php echo htmlspecialchars($oi['size']); ?>) &times; <?php echo (int)$oi['quantity']; ?></span>
                                    <?php if (!empty($oi['custom_measurements'])): ?><div class="mkb-custom-note-line"><?php echo htmlspecialchars($oi['custom_measurements']); ?></div><?php endif; ?>
                                </div>
                                <strong><?php echo formatPrice($oi['line_total']); ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="confirm-actions">
                    <a href="<?php echo assetUrl('track-order.php?order=' . urlencode($orderPlaced['order_number'])); ?>" class="aoud-btn aoud-btn-black">Track Order Status</a>
                    <a href="https://wa.me/<?php echo htmlspecialchars($primaryWa); ?>?text=<?php echo $waMsg; ?>" target="_blank" rel="noopener" class="aoud-btn mkb-btn-wa"><i class="lab la-whatsapp"></i> Confirm on WhatsApp</a>
                    <button type="button" onclick="window.print()" class="aoud-btn aoud-btn-outline"><i class="las la-print"></i> Print Invoice</button>
                </div>
            </div>
        <?php elseif (empty($cartItems)): ?>
            <div class="aoud-empty-state"><i class="las la-shopping-bag"></i><h3>Your bag is empty</h3><a href="<?php echo assetUrl('shop.php'); ?>" class="aoud-btn aoud-btn-black">Explore Collections</a></div>
        <?php else: ?>
            <?php if ($errorMsg): ?><div class="aoud-alert-error"><?php echo htmlspecialchars($errorMsg); ?></div><?php endif; ?>
            <form method="POST" action="<?php echo assetUrl('checkout.php'); ?>" class="aoud-checkout-grid">
                <?php echo csrfField(); ?>
                <div class="aoud-checkout-form-col">
                    <h3>Billing &amp; Shipping Information</h3>
                    <div class="aoud-form-row">
                        <div class="aoud-form-group"><label>Full Name *</label><input type="text" name="customer_name" required></div>
                        <div class="aoud-form-group"><label>Phone / WhatsApp *</label><input type="tel" name="customer_phone" required></div>
                    </div>
                    <div class="aoud-form-group"><label>Email (Optional)</label><input type="email" name="customer_email"></div>
                    <div class="aoud-form-group"><label>Complete Street Address *</label><input type="text" name="customer_address" required></div>
                    <div class="aoud-form-row">
                        <div class="aoud-form-group"><label>City *</label><input type="text" name="customer_city" required></div>
                        <div class="aoud-form-group"><label>Postal Code</label><input type="text" name="customer_postal"></div>
                    </div>
                    <div class="aoud-form-group"><label>Tailoring / Delivery Notes</label><textarea name="customer_notes" rows="3"></textarea></div>
                    <h3 class="mt-30">Payment Method</h3>
                    <div class="aoud-payment-options">
                        <label class="aoud-payment-card"><input type="radio" name="payment_method" value="Cash on Delivery (COD)" checked><div class="payment-card-body"><strong>Cash on Delivery (COD)</strong><p>Pay in cash at your doorstep.</p></div></label>
                        <label class="aoud-payment-card"><input type="radio" name="payment_method" value="Bank Transfer / IBFT"><div class="payment-card-body"><strong>Direct Bank Transfer / Raast</strong><p>Our Boutique WhatsApp team will share bank details.</p></div></label>
                    </div>
                </div>
                <div class="aoud-checkout-summary-col">
                    <div class="aoud-cart-summary-card">
                        <h3>Your Order</h3>
                        <div class="checkout-items-preview">
                            <?php foreach ($cartItems as $item): ?>
                                <div class="checkout-item-line">
                                    <div class="chk-item-left"><img src="<?php echo htmlspecialchars($item['image']); ?>" alt=""><div><h5><?php echo htmlspecialchars($item['title']); ?></h5><span>Size: <?php echo htmlspecialchars($item['size']); ?> &times; <?php echo (int)$item['quantity']; ?></span></div></div>
                                    <strong><?php echo formatPrice($item['price'] * $item['quantity']); ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="summary-line"><span>Subtotal</span><strong><?php echo formatPrice($subtotal); ?></strong></div>
                        <div class="summary-line"><span>Shipping</span><span><?php echo $shippingFee > 0 ? formatPrice($shippingFee) : 'Worldwide Shipping'; ?></span></div>
                        <div class="summary-line total"><span>Total</span><strong><?php echo formatPrice($total); ?></strong></div>
                        <button type="submit" name="place_order" value="1" class="aoud-btn aoud-btn-black aoud-btn-full">Complete Order &mdash; <?php echo formatPrice($total); ?></button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
