<?php
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['cart_action'] ?? '';
    $key = $_POST['cart_key'] ?? '';
    if ($act === 'update_qty' && isset($_SESSION['mkb_cart'][$key])) {
        $qty = (int)($_POST['quantity'] ?? 1);
        if ($qty <= 0) unset($_SESSION['mkb_cart'][$key]);
        else $_SESSION['mkb_cart'][$key]['quantity'] = $qty;
    } elseif ($act === 'remove_item') {
        unset($_SESSION['mkb_cart'][$key]);
    } elseif ($act === 'clear_cart') {
        $_SESSION['mkb_cart'] = [];
    }
    header('Location: ' . assetUrl('cart.php'));
    exit;
}

$cartItems = getCartItems();
$subtotal = getCartSubtotal();
$shippingFee = (float)getSetting('shipping_fee', '0');
$total = $subtotal + ($subtotal > 0 ? $shippingFee : 0);

$pageTitle = 'Shopping Bag';
$pageRobots = 'noindex, nofollow';
require_once __DIR__ . '/includes/header.php';
?>
<section class="aoud-page-header">
    <div class="aoud-container">
        <div class="aoud-breadcrumb"><a href="<?php echo assetUrl('index.php'); ?>">Home</a><span>/</span><span>Shopping Bag</span></div>
        <h1 class="aoud-page-title">Your Shopping Bag</h1>
    </div>
</section>

<section class="aoud-section">
    <div class="aoud-container">
        <?php if (empty($cartItems)): ?>
            <div class="aoud-empty-state">
                <i class="las la-shopping-bag"></i>
                <h3>Your shopping bag is currently empty</h3>
                <p>Explore our StyleStudioByMKB collections.</p>
                <a href="<?php echo assetUrl('shop.php'); ?>" class="aoud-btn aoud-btn-black">Continue Shopping</a>
            </div>
        <?php else: ?>
            <div class="aoud-cart-page-grid">
                <div class="aoud-cart-table-wrap">
                    <table class="aoud-cart-table">
                        <thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($cartItems as $key => $item): ?>
                                <tr>
                                    <td class="cart-prod-cell">
                                        <a href="<?php echo htmlspecialchars($item['url']); ?>" class="cart-prod-img"><img src="<?php echo htmlspecialchars($item['image']); ?>" alt=""></a>
                                        <div class="cart-prod-meta">
                                            <h4><a href="<?php echo htmlspecialchars($item['url']); ?>"><?php echo htmlspecialchars($item['title']); ?></a></h4>
                                            <span class="cart-meta-tag">Size: <strong><?php echo htmlspecialchars($item['size']); ?></strong></span>
                                            <?php if (!empty($item['custom_measurements'])): ?>
                                                <div class="mkb-custom-note-line"><?php echo htmlspecialchars($item['custom_measurements']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?php echo formatPrice($item['price']); ?></td>
                                    <td>
                                        <form method="POST" action="<?php echo assetUrl('cart.php'); ?>">
                                            <input type="hidden" name="cart_action" value="update_qty">
                                            <input type="hidden" name="cart_key" value="<?php echo htmlspecialchars($key); ?>">
                                            <div class="aoud-qty-box small">
                                                <button type="submit" name="quantity" value="<?php echo max(0, (int)$item['quantity'] - 1); ?>">-</button>
                                                <input type="number" value="<?php echo (int)$item['quantity']; ?>" readonly>
                                                <button type="submit" name="quantity" value="<?php echo (int)$item['quantity'] + 1; ?>">+</button>
                                            </div>
                                        </form>
                                    </td>
                                    <td><strong><?php echo formatPrice($item['price'] * $item['quantity']); ?></strong></td>
                                    <td>
                                        <form method="POST" action="<?php echo assetUrl('cart.php'); ?>">
                                            <input type="hidden" name="cart_action" value="remove_item">
                                            <input type="hidden" name="cart_key" value="<?php echo htmlspecialchars($key); ?>">
                                            <button type="submit" class="cart-remove-btn"><i class="las la-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="aoud-cart-bottom-bar">
                        <a href="<?php echo assetUrl('shop.php'); ?>" class="aoud-btn aoud-btn-outline">&larr; Continue Shopping</a>
                        <form method="POST" action="<?php echo assetUrl('cart.php'); ?>"><input type="hidden" name="cart_action" value="clear_cart"><button type="submit" class="aoud-text-btn">Clear Shopping Bag</button></form>
                    </div>
                </div>
                <div class="aoud-cart-summary-card">
                    <h3>Order Summary</h3>
                    <div class="summary-line"><span>Subtotal</span><strong><?php echo formatPrice($subtotal); ?></strong></div>
                    <div class="summary-line"><span>Shipping</span><span><?php echo $shippingFee > 0 ? formatPrice($shippingFee) : 'Complimentary (Free)'; ?></span></div>
                    <div class="summary-line total"><span>Total</span><strong><?php echo formatPrice($total); ?></strong></div>
                    <a href="<?php echo assetUrl('checkout.php'); ?>" class="aoud-btn aoud-btn-black aoud-btn-full">Proceed to Checkout &rarr;</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
