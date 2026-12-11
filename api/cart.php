<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

$pdo = getDB();
$action = $_POST['action'] ?? $_GET['action'] ?? 'get';

function cartPayload(string $message = ''): array {
    $items = [];
    foreach (getCartItems() as $key => $item) {
        $items[] = [
            'cartKey' => $key,
            'productId' => (int)$item['product_id'],
            'title' => $item['title'],
            'sku' => $item['sku'] ?? '',
            'image' => $item['image'],
            'url' => $item['url'],
            'size' => $item['size'],
            'customMeasurements' => $item['custom_measurements'] ?? '',
            'price' => (float)$item['price'],
            'formattedPrice' => formatPrice($item['price']),
            'quantity' => (int)$item['quantity']
        ];
    }
    return [
        'success' => true,
        'message' => $message,
        'cartCount' => getCartCount(),
        'subtotal' => formatPrice(getCartSubtotal()),
        'items' => $items
    ];
}

if ($action === 'get') {
    echo json_encode(cartPayload());
    exit;
}

if ($action === 'add') {
    $id = (int)($_POST['productId'] ?? $_POST['product_id'] ?? 0);
    $size = substr(trim($_POST['size'] ?? 'Medium'), 0, 40) ?: 'Medium';
    $qty = max(1, min(50, (int)($_POST['quantity'] ?? 1)));
    $custom = substr(trim($_POST['customMeasurements'] ?? ''), 0, 1000);

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
    $stmt->execute([$id]);
    $prod = $stmt->fetch();
    if (!$prod) {
        echo json_encode(['success' => false, 'message' => 'Product not found.']);
        exit;
    }

    $key = $custom === '' ? ($id . '_' . $size) : ($id . '_' . $size . '_' . substr(md5($custom), 0, 8));
    if (!isset($_SESSION['mkb_cart'])) $_SESSION['mkb_cart'] = [];

    if (isset($_SESSION['mkb_cart'][$key])) {
        $_SESSION['mkb_cart'][$key]['quantity'] += $qty;
    } else {
        $_SESSION['mkb_cart'][$key] = [
            'product_id' => $id,
            'title' => $prod['title'],
            'sku' => $prod['sku'],
            'image' => assetUrl($prod['main_image']),
            'url' => assetUrl('product.php?id=' . $id),
            'size' => $size,
            'custom_measurements' => $custom,
            'price' => getEffectivePrice($prod),
            'quantity' => $qty
        ];
    }
    echo json_encode(cartPayload($prod['title'] . ' added to your shopping bag!'));
    exit;
}

if ($action === 'update') {
    $key = $_POST['cartKey'] ?? '';
    $qty = min(50, (int)($_POST['quantity'] ?? 1));
    if (isset($_SESSION['mkb_cart'][$key])) {
        if ($qty <= 0) unset($_SESSION['mkb_cart'][$key]);
        else $_SESSION['mkb_cart'][$key]['quantity'] = $qty;
    }
    echo json_encode(cartPayload('Shopping bag updated.'));
    exit;
}

if ($action === 'remove') {
    $key = $_POST['cartKey'] ?? '';
    unset($_SESSION['mkb_cart'][$key]);
    echo json_encode(cartPayload('Item removed from bag.'));
    exit;
}

if ($action === 'search') {
    $q = trim($_GET['q'] ?? '');
    if ($q === '') {
        $rows = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' ORDER BY p.id ASC LIMIT 8")->fetchAll();
    } else {
        $like = '%' . $q . '%';
        $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' AND (p.title LIKE ? OR p.sku LIKE ? OR p.color LIKE ? OR p.fabric LIKE ? OR c.name LIKE ?) ORDER BY p.id ASC LIMIT 8");
        $stmt->execute([$like, $like, $like, $like, $like]);
        $rows = $stmt->fetchAll();
    }
    $results = array_map(fn($p) => [
        'id' => (int)$p['id'],
        'title' => $p['title'],
        'category' => $p['category_name'] ?? '',
        'price' => formatPrice(getEffectivePrice($p)),
        'image' => assetUrl($p['main_image']),
        'url' => assetUrl('product.php?id=' . $p['id'])
    ], $rows);
    echo json_encode(['success' => true, 'results' => $results]);
    exit;
}

if ($action === 'newsletter') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO subscribers (email) VALUES (?)");
        $stmt->execute([$email]);
    } catch (Exception $e) {}
    echo json_encode(['success' => true, 'message' => 'Thank you for joining StyleStudioByMKB! Enjoy 15% off your first order.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action']);
