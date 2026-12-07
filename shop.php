<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDB();

$categorySlug = trim($_GET['category'] ?? '');
$searchQuery = trim($_GET['q'] ?? '');
$saleOnly = !empty($_GET['sale']);
$sort = $_GET['sort'] ?? 'newest';

$categories = getCategories();
$activeCategory = null;
foreach ($categories as $cat) {
    if ($cat['slug'] === $categorySlug) {
        $activeCategory = $cat;
        break;
    }
}

$where = ["p.status = 'active'"];
$params = [];

if ($activeCategory) {
    if ($activeCategory['slug'] === 'new-arrivals') {
        $where[] = "(p.category_id = ? OR p.is_new_arrival = 1)";
    } else {
        $where[] = "p.category_id = ?";
    }
    $params[] = $activeCategory['id'];
}
if ($saleOnly) {
    $where[] = "p.is_sale = 1";
}
if ($searchQuery !== '') {
    $where[] = "(p.title LIKE ? OR p.sku LIKE ? OR p.color LIKE ? OR p.fabric LIKE ? OR p.description LIKE ? OR c.name LIKE ?)";
    $like = '%' . $searchQuery . '%';
    array_push($params, $like, $like, $like, $like, $like, $like);
}

$orderBy = "p.id ASC";
if ($sort === 'price_asc') $orderBy = "COALESCE(p.sale_price, p.price) ASC";
elseif ($sort === 'price_desc') $orderBy = "COALESCE(p.sale_price, p.price) DESC";
elseif ($sort === 'bestselling') $orderBy = "p.is_best_seller DESC, p.id ASC";

$sql = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE " . implode(' AND ', $where) . " ORDER BY $orderBy";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = $activeCategory ? $activeCategory['name'] : ($saleOnly ? 'Sale Edits' : ($searchQuery ? 'Search: ' . $searchQuery : 'Shop All Collections'));
$pageMetaTitle = $pageTitle . ' | StyleStudioByMKB — Luxury Pakistani Couture & Worldwide Shipping';
$pageDescription = $activeCategory
    ? 'Shop ' . $activeCategory['name'] . ' by StyleStudioByMKB. ' . ($activeCategory['subtitle'] ?: 'Hand-crafted Pakistani luxury attire with S–XXL sizing, custom inch stitching & worldwide delivery.')
    : 'Explore StyleStudioByMKB Ready-to-Ship Pret, Made-to-Order Formals, Bridal Couture, Casuals, Kaftans, Sarees & Replicas with exact custom stitching and worldwide shipping.';
$pageKeywords = $pageTitle . ', StyleStudioByMKB, Shop MKB, Pakistani luxury dresses, Pakistani wedding wear, custom stitched Pakistani outfits, worldwide shipping';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'stylestudiobymkb.com';
$baseOrigin = $scheme . '://' . $host . (BASE_URL ? rtrim(BASE_URL, '/') : '');
$pageSchemas = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $pageTitle . ' — StyleStudioByMKB',
        'description' => $pageDescription
    ],
    [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseOrigin . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $pageTitle, 'item' => $baseOrigin . '/shop.php' . ($categorySlug ? '?category=' . urlencode($categorySlug) : '')]
        ]
    ]
];
require_once __DIR__ . '/includes/header.php';
?>

<section class="aoud-page-header">
    <div class="aoud-container">
        <div class="aoud-breadcrumb"><a href="<?php echo assetUrl('index.php'); ?>">Home</a><span>/</span><span><?php echo htmlspecialchars($pageTitle); ?></span></div>
        <h1 class="aoud-page-title"><?php echo htmlspecialchars($pageTitle); ?></h1>
        <p class="aoud-page-subtitle"><?php echo htmlspecialchars($activeCategory['subtitle'] ?? 'Explore StyleStudioByMKB Pret, Formals, Casuals, Kaftans, Sarees, Bridal Couture & Replicas.'); ?></p>
    </div>
</section>

<section class="aoud-section aoud-shop-section">
    <div class="aoud-container">
        <div class="aoud-shop-toolbar">
            <div class="aoud-category-pills">
                <a href="<?php echo assetUrl('shop.php'); ?>" class="aoud-cat-pill <?php echo ($categorySlug === '' && !$saleOnly) ? 'active' : ''; ?>">All Collections</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?php echo assetUrl('shop.php?category=' . urlencode($cat['slug'])); ?>" class="aoud-cat-pill <?php echo $categorySlug === $cat['slug'] ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($cat['name']); ?> <span class="pill-count">(<?php echo (int)$cat['product_count']; ?>)</span>
                    </a>
                <?php endforeach; ?>
                <a href="<?php echo assetUrl('shop.php?sale=1'); ?>" class="aoud-cat-pill sale-pill <?php echo $saleOnly ? 'active' : ''; ?>">Sale Edits</a>
            </div>
            <div class="aoud-shop-sort">
                <span class="aoud-result-count">Showing <?php echo count($products); ?> ensembles</span>
                <form method="GET" action="<?php echo assetUrl('shop.php'); ?>" class="aoud-sort-form">
                    <?php if ($categorySlug): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($categorySlug); ?>"><?php endif; ?>
                    <?php if ($searchQuery): ?><input type="hidden" name="q" value="<?php echo htmlspecialchars($searchQuery); ?>"><?php endif; ?>
                    <?php if ($saleOnly): ?><input type="hidden" name="sale" value="1"><?php endif; ?>
                    <select name="sort" onchange="this.form.submit()">
                        <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Sort by: Featured</option>
                        <option value="bestselling" <?php echo $sort === 'bestselling' ? 'selected' : ''; ?>>Sort by: Best Selling</option>
                        <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                    </select>
                </form>
            </div>
        </div>

        <?php if ($activeCategory && !empty($activeCategory['is_made_to_order'])): ?>
            <div class="mkb-mto-banner">
                <div>
                    <strong><i class="las la-cut"></i> <?php echo htmlspecialchars($activeCategory['name']); ?> — Bespoke Tailoring Available</strong>
                    <p>Every piece in this collection can be stitched to standard S–XXL sizes or tailored to your exact custom measurements.</p>
                </div>
                <a href="<?php echo assetUrl('custom-order.php?category=' . urlencode($activeCategory['name'])); ?>" class="aoud-btn aoud-btn-black aoud-btn-sm">Place Custom Order &rarr;</a>
            </div>
        <?php endif; ?>

        <?php if (empty($products)): ?>
            <div class="aoud-empty-state">
                <i class="las la-shopping-bag"></i>
                <h3>No matching pieces found</h3>
                <p>Try another category or submit a custom bespoke order with your design idea.</p>
                <a href="<?php echo assetUrl('shop.php'); ?>" class="aoud-btn aoud-btn-black">View All Products</a>
            </div>
        <?php else: ?>
            <div class="aoud-shop-grid">
                <?php foreach ($products as $product) echo renderProductCard($product); ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
