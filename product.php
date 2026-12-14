<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$slugParam = trim($_GET['slug'] ?? '');
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
    $stmt->execute([$id]);
} elseif ($slugParam !== '') {
    $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.slug = ?");
    $stmt->execute([$slugParam]);
} else {
    $stmt = null;
}
$product = $stmt ? $stmt->fetch() : false;

if (!$product) {
    header('Location: ' . assetUrl('shop.php'));
    exit;
}

// Handle Customer Review Submission
$reviewSuccess = '';
$reviewError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!verifyCsrf()) {
        $reviewError = 'Security session expired. Please refresh and try again.';
    } else {
        $revName = trim($_POST['reviewer_name'] ?? '');
        $revCity = trim($_POST['reviewer_city'] ?? '');
        $revRating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $revTitle = trim($_POST['review_title'] ?? '');
        $revText = trim($_POST['review_text'] ?? '');

        if ($revName === '' || $revText === '') {
            $reviewError = 'Please enter your name and review comment.';
        } else {
            $ins = $pdo->prepare("INSERT INTO product_reviews (product_id, reviewer_name, reviewer_city, rating, review_title, review_text) VALUES (?, ?, ?, ?, ?, ?)");
            $ins->execute([$product['id'], $revName, $revCity, $revRating, $revTitle, $revText]);

            // Update product average rating
            $avgStmt = $pdo->prepare("SELECT AVG(rating) FROM product_reviews WHERE product_id = ?");
            $avgStmt->execute([(int)$product['id']]);
            $avg = (int)round((float)$avgStmt->fetchColumn());
            if ($avg >= 1 && $avg <= 5) {
                $pdo->prepare("UPDATE products SET rating = ? WHERE id = ?")->execute([$avg, $product['id']]);
                $product['rating'] = $avg;
            }
            $reviewSuccess = 'Thank you for your review! Your feedback is now live on this product.';
        }
    }
}

// Fetch Product Reviews
$revStmt = $pdo->prepare("SELECT * FROM product_reviews WHERE product_id = ? ORDER BY id DESC");
$revStmt->execute([$product['id']]);
$reviews = $revStmt->fetchAll();
$reviewCount = count($reviews);
$avgRating = $reviewCount > 0 ? round(array_sum(array_column($reviews, 'rating')) / $reviewCount, 1) : (float)($product['rating'] ?: 5);

$effectivePrice = getEffectivePrice($product);
$regularPrice = (float)$product['price'];
$isSale = $effectivePrice < $regularPrice;
$sizes = array_values(array_filter(array_map('trim', explode(',', $product['sizes'] ?: 'Small,Medium,Large,XL,XXL'))));
$defaultSize = in_array('Medium', $sizes, true) ? 'Medium' : ($sizes[0] ?? 'Medium');

$gallery = [];
if (!empty($product['gallery_images'])) {
    $dec = json_decode($product['gallery_images'], true);
    if (is_array($dec)) $gallery = $dec;
}
if (!in_array($product['main_image'], $gallery, true)) array_unshift($gallery, $product['main_image']);

$relStmt = $pdo->prepare("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' AND p.id != ? ORDER BY (p.category_id = ?) DESC, p.is_best_seller DESC LIMIT 4");
$relStmt->execute([$product['id'], $product['category_id']]);
$relatedProducts = $relStmt->fetchAll();

$waList = getBoutiqueWhatsAppContacts();
$primaryWa = $waList[0]['intl'] ?? '923254724620';
$primaryWaDisplay = $waList[0]['display'] ?? '+92 325 4724620';
$waText = rawurlencode("Assalam-o-Alaikum StyleStudioByMKB! I would like to inquire about / order: " . $product['title'] . " (SKU: " . $product['sku'] . ") - Price: " . formatPrice($effectivePrice));

$isMto = !empty($product['is_made_to_order']);
$dispatchTimeline = $isMto
    ? '10–21 working days (individually hand-embellished and stitched to order — shipping worldwide)'
    : '2–5 working days (Ready to Ship — shipping worldwide)';

$pageTitle = $product['title'];
$catLabel = $product['category_name'] ?: 'Pakistani Couture';
$fabricLabel = $product['fabric'] ?: 'Luxury Embroidered Fabric';
$pageMetaTitle = $product['title'] . ' — ' . $catLabel . ' | StyleStudioByMKB';
$pageDescription = mb_substr(trim(($product['short_description'] ?: $product['description'] ?: '') . ' Crafted in ' . $fabricLabel . ' by StyleStudioByMKB. Standard S–XXL & custom inch stitching available with worldwide shipping.'), 0, 160);
$pageKeywords = $product['title'] . ', ' . $catLabel . ', ' . $fabricLabel . ', StyleStudioByMKB, Pakistani luxury dress, custom stitching, worldwide shipping';
$pageOgType = 'product';
$pageOgImage = $product['main_image'];

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'stylestudiobymkb.com';
$baseOrigin = $scheme . '://' . $host . (BASE_URL ? rtrim(BASE_URL, '/') : '');
$productUrl = $baseOrigin . '/product.php?slug=' . urlencode($product['slug']);
$pageCanonical = $productUrl;

$schemaFaqs = [];
if (!empty($product['faqs_json'])) {
    $decF = json_decode($product['faqs_json'], true);
    if (is_array($decF)) {
        foreach ($decF as $f) {
            if (!empty($f['q']) && !empty($f['a'])) $schemaFaqs[] = ['q' => $f['q'], 'a' => $f['a']];
        }
    }
}
if (empty($schemaFaqs)) {
    $schemaFaqs = [
        ['q' => 'What is the delivery timeline for ' . $product['title'] . '?', 'a' => 'This piece dispatches in ' . $dispatchTimeline . ' with tracked worldwide shipping.'],
        ['q' => 'Can I customize the size, sleeve length, or measurements?', 'a' => 'Yes. Select Custom Size on this product page or use the Customize Order Studio to enter your exact Shirt and Trouser inches.'],
        ['q' => 'How should I care for ' . $fabricLabel . '?', 'a' => 'We recommend professional dry cleaning only and storing inside a breathable garment bag.']
    ];
}

$productSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product['title'],
    'sku' => $product['sku'],
    'image' => array_map(function($img) use ($baseOrigin) { return $baseOrigin . '/' . ltrim($img, '/'); }, $gallery),
    'description' => $product['description'] ?: $product['short_description'],
    'material' => $fabricLabel,
    'color' => $product['color'] ?: 'Assorted',
    'category' => $catLabel,
    'brand' => ['@type' => 'Brand', 'name' => 'StyleStudioByMKB'],
    'offers' => [
        '@type' => 'Offer',
        'url' => $productUrl,
        'priceCurrency' => 'PKR',
        'price' => number_format($effectivePrice, 0, '.', ''),
        'availability' => ((int)($product['stock'] ?? 0) > 0 ? 'https://schema.org/InStock' : 'https://schema.org/PreOrder'),
        'itemCondition' => 'https://schema.org/NewCondition',
        'seller' => ['@type' => 'Organization', 'name' => 'StyleStudioByMKB']
    ]
];
if ($reviewCount > 0) {
    $productSchema['aggregateRating'] = [
        '@type' => 'AggregateRating',
        'ratingValue' => number_format($avgRating, 1),
        'reviewCount' => $reviewCount,
        'bestRating' => '5',
        'worstRating' => '1'
    ];
    $productSchema['review'] = array_map(function($r) {
        return [
            '@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => $r['reviewer_name']],
            'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int)$r['rating'], 'bestRating' => '5'],
            'name' => $r['review_title'] ?: 'Verified StyleStudioByMKB Client Review',
            'reviewBody' => $r['review_text']
        ];
    }, array_slice($reviews, 0, 10));
}

$breadcrumbItems = [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseOrigin . '/'],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Shop', 'item' => $baseOrigin . '/shop.php']
];
if (!empty($product['category_name'])) {
    $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $product['category_name'], 'item' => $baseOrigin . '/shop.php?category=' . urlencode($product['category_slug'])];
    $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 4, 'name' => $product['title'], 'item' => $productUrl];
} else {
    $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $product['title'], 'item' => $productUrl];
}

$pageSchemas = [
    $productSchema,
    [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $breadcrumbItems
    ],
    [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(function($f) {
            return ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]];
        }, $schemaFaqs)
    ]
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="aoud-container">
    <div class="aoud-breadcrumb aoud-product-breadcrumb">
        <a href="<?php echo assetUrl('index.php'); ?>">Home</a><span>/</span>
        <a href="<?php echo assetUrl('shop.php'); ?>">Shop</a>
        <?php if (!empty($product['category_name'])): ?>
            <span>/</span><a href="<?php echo assetUrl('shop.php?category=' . urlencode($product['category_slug'])); ?>"><?php echo htmlspecialchars($product['category_name']); ?></a>
        <?php endif; ?>
        <span>/</span><span><?php echo htmlspecialchars($product['title']); ?></span>
    </div>

    <div class="aoud-single-product-grid">
        <div class="aoud-product-gallery">
            <?php
            $videoSrc = '';
            if (!empty($product['video_url'])) {
                $videoSrc = (strpos($product['video_url'], 'http') === 0) ? $product['video_url'] : assetUrl($product['video_url']);
            }
            $showThumbs = count($gallery) > 1 || $videoSrc !== '';
            ?>
            <div class="aoud-main-image-box">
                <img src="<?php echo htmlspecialchars(versionedUrl($product['main_image'])); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>" id="mainProductImage" fetchpriority="high" decoding="async">
                <?php if ($videoSrc !== ''): ?>
                    <video id="mainProductVideo" src="<?php echo htmlspecialchars($videoSrc); ?>" poster="<?php echo htmlspecialchars(versionedUrl($product['main_image'])); ?>" controls playsinline preload="metadata" style="display:none;"></video>
                <?php endif; ?>
            </div>
            <?php if ($showThumbs): ?>
                <div class="aoud-gallery-thumbs">
                    <?php foreach ($gallery as $idx => $gImg): ?>
                        <button type="button" class="aoud-thumb-btn <?php echo $idx === 0 ? 'active' : ''; ?>" data-type="image" data-src="<?php echo htmlspecialchars(versionedUrl($gImg)); ?>">
                            <img src="<?php echo htmlspecialchars(versionedUrl($gImg)); ?>" alt="<?php echo htmlspecialchars($product['title']); ?> view <?php echo $idx + 1; ?>" loading="lazy" decoding="async">
                        </button>
                    <?php endforeach; ?>
                    <?php if ($videoSrc !== ''): ?>
                        <button type="button" class="aoud-thumb-btn mkb-video-thumb-btn" data-type="video" data-src="<?php echo htmlspecialchars($videoSrc); ?>" title="Watch Product Video">
                            <img src="<?php echo htmlspecialchars(versionedUrl($product['main_image'])); ?>" alt="<?php echo htmlspecialchars($product['title']); ?> Video" loading="lazy" decoding="async">
                            <span class="mkb-video-thumb-overlay"><i class="las la-play"></i><span>VIDEO</span></span>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="aoud-product-summary">
            <div class="aoud-summary-meta-top">
                <?php if (!empty($product['sku'])): ?><span class="aoud-sku-tag">SKU: <?php echo htmlspecialchars($product['sku']); ?></span><?php endif; ?>
                <?php if ($isMto): ?>
                    <span class="aoud-stock-badge mto-badge"><i class="las la-cut"></i> Made to Order (Bespoke)</span>
                <?php elseif ((int)$product['stock'] > 0): ?>
                    <span class="aoud-stock-badge in-stock"><i class="las la-check-circle"></i> Ready to Ship (<?php echo (int)$product['stock']; ?> available)</span>
                <?php else: ?>
                    <span class="aoud-stock-badge mto-badge">Made to Order</span>
                <?php endif; ?>
            </div>

            <h1 class="aoud-single-title"><?php echo htmlspecialchars($product['title']); ?></h1>

            <!-- Rating Summary Anchor -->
            <a href="#productReviews" class="mkb-rating-summary-link">
                <span class="aoud-stars">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="las la-star <?php echo $i <= round($avgRating) ? 'filled' : 'empty'; ?>"></i>
                    <?php endfor; ?>
                </span>
                <span class="mkb-rating-score"><?php echo number_format($avgRating, 1); ?></span>
                <span class="mkb-rating-count">(<?php echo $reviewCount; ?> <?php echo $reviewCount === 1 ? 'Review' : 'Reviews'; ?> &bull; Write a Review)</span>
            </a>

            <div class="aoud-single-price-row">
                <?php if ($isSale): ?><del class="aoud-old-price"><?php echo formatPrice($regularPrice); ?></del><?php endif; ?>
                <span class="aoud-current-price"><?php echo formatPrice($effectivePrice); ?></span>
            </div>

            <div class="aoud-single-short-desc"><p><?php echo nl2br(htmlspecialchars($product['short_description'] ?: $product['description'])); ?></p></div>

            <div class="aoud-specs-box">
                <?php if (!empty($product['fabric'])): ?><div class="aoud-spec-row"><span class="spec-label">Fabric:</span><span class="spec-val"><?php echo htmlspecialchars($product['fabric']); ?></span></div><?php endif; ?>
                <?php if (!empty($product['color'])): ?><div class="aoud-spec-row"><span class="spec-label">Color Palette:</span><span class="spec-val"><?php echo htmlspecialchars($product['color']); ?></span></div><?php endif; ?>
                <?php if (!empty($product['category_name'])): ?><div class="aoud-spec-row"><span class="spec-label">Category:</span><span class="spec-val"><?php echo htmlspecialchars($product['category_name']); ?></span></div><?php endif; ?>
            </div>

            <div class="aoud-size-selector-wrap">
                <div class="aoud-size-header">
                    <label>Select Size: <strong id="selectedSizeLabel"><?php echo htmlspecialchars($defaultSize); ?></strong></label>
                    <button type="button" class="aoud-size-guide-trigger js-open-size-chart"><i class="las la-ruler-horizontal"></i> Official Size Chart (Inches)</button>
                </div>
                <div class="aoud-size-pills" id="singleSizePills">
                    <?php foreach ($sizes as $sz): ?>
                        <button type="button" class="aoud-size-pill <?php echo $sz === $defaultSize ? 'active' : ''; ?>" data-size="<?php echo htmlspecialchars($sz); ?>"><?php echo htmlspecialchars($sz); ?></button>
                    <?php endforeach; ?>
                    <?php if (!empty($product['allow_custom_size'])): ?>
                        <button type="button" class="aoud-size-pill mkb-custom-size-pill" data-size="Custom"><i class="las la-cut"></i> Custom Size</button>
                    <?php endif; ?>
                </div>

                <?php if (!empty($product['allow_custom_size'])): ?>
                    <div class="mkb-inline-custom-box" id="inlineCustomSizeBox">
                        <div class="mkb-inline-custom-head">
                            <strong><i class="las la-ruler-combined"></i> Enter Your Custom Measurements (Inches)</strong>
                            <small>Leave blank to keep standard Medium measurements.</small>
                        </div>
                        <div class="mkb-inline-custom-grid">
                            <div><label>Shoulder</label><input type="text" id="cmShoulder" placeholder="e.g. 15"></div>
                            <div><label>Arm Hole</label><input type="text" id="cmArmHole" placeholder="e.g. 10"></div>
                            <div><label>Chest</label><input type="text" id="cmChest" placeholder="e.g. 21"></div>
                            <div><label>Waist</label><input type="text" id="cmWaist" placeholder="e.g. 20"></div>
                            <div><label>Sleeves</label><input type="text" id="cmSleeves" placeholder="e.g. 20"></div>
                            <div><label>Hip</label><input type="text" id="cmHip" placeholder="e.g. 23"></div>
                            <div><label>Daman</label><input type="text" id="cmDaman" placeholder="e.g. 25"></div>
                            <div><label>Trouser Belt</label><input type="text" id="cmBelt" placeholder="e.g. 24"></div>
                            <div><label>Trouser Length</label><input type="text" id="cmTrLength" placeholder="e.g. 39"></div>
                        </div>
                        <div class="mt-10"><input type="text" id="cmNotes" placeholder="Extra stitching notes (neckline, length, color tweak...)" class="mkb-inline-notes"></div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="aoud-purchase-actions">
                <div class="aoud-qty-box">
                    <button type="button" id="singleQtyMinus">-</button>
                    <input type="number" id="singleQtyInput" value="1" min="1" max="20">
                    <button type="button" id="singleQtyPlus">+</button>
                </div>
                <button type="button" class="aoud-btn aoud-btn-black aoud-add-main-btn" id="singleAddToCartBtn" data-id="<?php echo (int)$product['id']; ?>"><i class="las la-shopping-bag"></i> Add to Bag</button>
                <button type="button" class="aoud-btn aoud-btn-outline aoud-buy-now-btn" id="singleBuyNowBtn" data-id="<?php echo (int)$product['id']; ?>">Buy It Now</button>
            </div>

            <div class="mkb-product-extra-actions">
                <a href="<?php echo assetUrl('custom-order.php?product_id=' . (int)$product['id']); ?>" class="mkb-customize-outfit-btn"><i class="las la-cut"></i> Full Bespoke Customization (Color / Fabric / Measurements)</a>
                <a href="https://wa.me/<?php echo htmlspecialchars($primaryWa); ?>?text=<?php echo $waText; ?>" target="_blank" rel="noopener" class="aoud-whatsapp-order-btn"><i class="lab la-whatsapp"></i> Order or Inquire via Boutique WhatsApp (<?php echo htmlspecialchars($primaryWaDisplay); ?>)</a>
            </div>

            <div class="aoud-product-accordions">
                <details open><summary>Design &amp; Craftsmanship Details</summary><div class="details-body"><p><?php echo nl2br(htmlspecialchars($product['description'] ?: $product['short_description'])); ?></p></div></details>
                <details><summary>Official Measurement Chart (Inches)</summary><div class="details-body"><?php echo renderSizeChartTables(); ?></div></details>
            </div>
        </div>
    </div>

    <!-- Product FAQs Section (Custom Backend FAQs or Smart Defaults) -->
    <?php
    $customFaqs = [];
    if (!empty($product['faqs_json'])) {
        $decFaqs = json_decode($product['faqs_json'], true);
        if (is_array($decFaqs)) {
            foreach ($decFaqs as $fq) {
                if (!empty($fq['question']) && !empty($fq['answer'])) {
                    $customFaqs[] = $fq;
                }
            }
        }
    }
    ?>
    <section class="mkb-product-faq-section" id="productFaq">
        <div class="aoud-section-header">
            <span class="aoud-eyebrow-tag">HAVE QUESTIONS?</span>
            <h2 class="aoud-section-title">Frequently Asked Questions — <?php echo htmlspecialchars($product['title']); ?></h2>
            <p class="aoud-section-subtitle">Everything you need to know about sizing, custom tailoring, fabric care, and delivery.</p>
        </div>

        <div class="mkb-faq-list">
            <?php if (!empty($customFaqs)): ?>
                <?php foreach ($customFaqs as $idx => $fq): ?>
                    <details class="mkb-faq-item" <?php echo $idx === 0 ? 'open' : ''; ?>>
                        <summary>
                            <span><?php echo ($idx + 1) . '. ' . htmlspecialchars($fq['question']); ?></span>
                            <i class="las la-plus"></i>
                        </summary>
                        <div class="mkb-faq-answer">
                            <p><?php echo nl2br(htmlspecialchars($fq['answer'])); ?></p>
                        </div>
                    </details>
                <?php endforeach; ?>
            <?php else: ?>
                <details class="mkb-faq-item" open>
                    <summary>
                        <span>1. How long will it take to deliver <?php echo htmlspecialchars($product['title']); ?>?</span>
                        <i class="las la-plus"></i>
                    </summary>
                    <div class="mkb-faq-answer">
                        <p>Estimated dispatch time for <strong><?php echo htmlspecialchars($product['title']); ?></strong> (<?php echo htmlspecialchars($product['category_name'] ?? 'StyleStudioByMKB'); ?>) is <strong><?php echo $dispatchTimeline; ?></strong>. We offer express <strong>worldwide shipping</strong>, and urgent event delivery can be requested on WhatsApp at <strong><?php echo htmlspecialchars($primaryWaDisplay); ?></strong>.</p>
                    </div>
                </details>

                <details class="mkb-faq-item">
                    <summary>
                        <span>2. Can I customize the size, sleeve style, length, or color of this outfit?</span>
                        <i class="las la-plus"></i>
                    </summary>
                    <div class="mkb-faq-answer">
                        <p>Yes! Select the <strong>Custom Size</strong> pill right above to enter your exact Shirt &amp; Trouser measurements in inches, or use our <a href="<?php echo assetUrl('custom-order.php?product_id=' . (int)$product['id']); ?>">Customize Order Studio</a> for full color, neckline, sleeve, and dupatta customization.</p>
                    </div>
                </details>

                <details class="mkb-faq-item">
                    <summary>
                        <span>3. How do I choose the right standard size (Small to XXL)?</span>
                        <i class="las la-plus"></i>
                    </summary>
                    <div class="mkb-faq-answer">
                        <p>All standard sizes follow the <button type="button" class="mkb-inline-link js-open-size-chart">StyleStudioByMKB Official Size Chart</button> (measured flat in inches: Chest 19"–27", Waist 18"–26", Hip 21"–29", Trouser Length 39"–40" with Half Elastic). If you are between sizes, select <strong>Custom Size</strong> at no hassle.</p>
                    </div>
                </details>

                <details class="mkb-faq-item">
                    <summary>
                        <span>4. What fabric is used and how should I care for it?</span>
                        <i class="las la-plus"></i>
                    </summary>
                    <div class="mkb-faq-answer">
                        <p>This ensemble is crafted in <strong><?php echo htmlspecialchars($product['fabric'] ?: 'Pure Organza & Raw Silk'); ?></strong> (Palette: <strong><?php echo htmlspecialchars($product['color'] ?: 'Signature Studio Shade'); ?></strong>). To preserve delicate embroidery, gota, and beadwork, we recommend <strong>professional dry cleaning only</strong> and storing in a breathable muslin garment bag.</p>
                    </div>
                </details>

                <details class="mkb-faq-item">
                    <summary>
                        <span>5. What payment methods and exchange options are available?</span>
                        <i class="las la-plus"></i>
                    </summary>
                    <div class="mkb-faq-answer">
                        <p>We accept <strong>Cash on Delivery (COD)</strong> and <strong>Direct Bank Transfer / Raast</strong>. Standard Ready-to-Ship pieces are eligible for size exchange within 14 days if unworn with tags intact. For bespoke Made-to-Order pieces, our atelier confirms your measurements on WhatsApp (<strong><?php echo htmlspecialchars($primaryWaDisplay); ?></strong>) prior to stitching.</p>
                    </div>
                </details>
            <?php endif; ?>
        </div>
    </section>

    <!-- Customer Reviews & Submit Review Section -->
    <section class="mkb-reviews-section" id="productReviews">
        <div class="aoud-section-header">
            <span class="aoud-eyebrow-tag">CLIENT LOVE</span>
            <h2 class="aoud-section-title">Customer Reviews (<?php echo $reviewCount; ?>)</h2>
            <p class="aoud-section-subtitle">Share your experience with <strong><?php echo htmlspecialchars($product['title']); ?></strong> or read verified client feedback.</p>
        </div>

        <?php if ($reviewSuccess): ?>
            <div class="mkb-alert-success mb-20"><i class="las la-check-circle"></i> <?php echo htmlspecialchars($reviewSuccess); ?></div>
        <?php endif; ?>
        <?php if ($reviewError): ?>
            <div class="aoud-alert-error mb-20"><?php echo htmlspecialchars($reviewError); ?></div>
        <?php endif; ?>

        <div class="mkb-reviews-layout">
            <!-- Left: Rating Summary + Customer Reviews List -->
            <div class="mkb-reviews-list-col">
                <div class="mkb-review-score-banner">
                    <div class="mkb-big-score"><?php echo number_format($avgRating, 1); ?></div>
                    <div>
                        <div class="aoud-stars large">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="las la-star <?php echo $i <= round($avgRating) ? 'filled' : 'empty'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <p>Based on <strong><?php echo $reviewCount; ?></strong> customer <?php echo $reviewCount === 1 ? 'review' : 'reviews'; ?></p>
                    </div>
                </div>

                <?php if (empty($reviews)): ?>
                    <div class="mkb-no-reviews-box">
                        <i class="las la-star"></i>
                        <h4>Be the first to review <?php echo htmlspecialchars($product['title']); ?>!</h4>
                        <p>Tell other StyleStudioByMKB shoppers about the fabric, embroidery, and fit.</p>
                    </div>
                <?php else: ?>
                    <div class="mkb-reviews-cards">
                        <?php foreach ($reviews as $rev): ?>
                            <article class="mkb-review-card">
                                <div class="mkb-review-card-top">
                                    <div class="mkb-reviewer-meta">
                                        <span class="mkb-reviewer-avatar"><?php echo strtoupper(substr($rev['reviewer_name'], 0, 1)); ?></span>
                                        <div>
                                            <strong><?php echo htmlspecialchars($rev['reviewer_name']); ?></strong>
                                            <small>
                                                <?php if (!empty($rev['reviewer_city'])): echo htmlspecialchars($rev['reviewer_city']) . ' &bull; '; endif; ?>
                                                <?php echo date('M d, Y', strtotime($rev['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <span class="mkb-verified-pill"><i class="las la-check-circle"></i> Verified Client</span>
                                </div>
                                <div class="aoud-stars mt-10">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="las la-star <?php echo $i <= (int)$rev['rating'] ? 'filled' : 'empty'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <?php if (!empty($rev['review_title'])): ?>
                                    <h4 class="mkb-review-title"><?php echo htmlspecialchars($rev['review_title']); ?></h4>
                                <?php endif; ?>
                                <p class="mkb-review-body"><?php echo nl2br(htmlspecialchars($rev['review_text'])); ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Write a Review Form -->
            <div class="mkb-review-form-card">
                <h3><i class="las la-pen"></i> Write a Review</h3>
                <p class="mkb-review-form-sub">Loved your StyleStudioByMKB outfit? Rate it below!</p>

                <form method="POST" action="<?php echo assetUrl('product.php?id=' . (int)$product['id'] . '#productReviews'); ?>">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="submit_review" value="1">

                    <div class="aoud-form-group">
                        <label>Your Rating *</label>
                        <div class="mkb-star-picker" id="starPicker">
                            <input type="hidden" name="rating" id="reviewRatingInput" value="5">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <button type="button" class="mkb-star-pick-btn active" data-val="<?php echo $s; ?>" aria-label="<?php echo $s; ?> Stars">
                                    <i class="las la-star"></i>
                                </button>
                            <?php endfor; ?>
                            <span class="mkb-star-label" id="starPickerLabel">5 / 5 Excellent</span>
                        </div>
                    </div>

                    <div class="aoud-form-row">
                        <div class="aoud-form-group">
                            <label>Your Name *</label>
                            <input type="text" name="reviewer_name" required placeholder="e.g. Ayesha Khan">
                        </div>
                        <div class="aoud-form-group">
                            <label>City</label>
                            <input type="text" name="reviewer_city" placeholder="e.g. Lahore, Karachi">
                        </div>
                    </div>

                    <div class="aoud-form-group">
                        <label>Review Headline</label>
                        <input type="text" name="review_title" placeholder="e.g. Gorgeous fabric & perfect fitting!">
                    </div>

                    <div class="aoud-form-group">
                        <label>Your Review *</label>
                        <textarea name="review_text" rows="4" required placeholder="Share details about the color, embroidery, sizing, or delivery experience..."></textarea>
                    </div>

                    <button type="submit" class="aoud-btn aoud-btn-black aoud-btn-full">
                        <i class="las la-paper-plane"></i> Submit Review
                    </button>
                </form>
            </div>
        </div>
    </section>

    <?php if (!empty($relatedProducts)): ?>
        <section class="aoud-section aoud-related-section">
            <div class="aoud-section-header"><h2 class="aoud-section-title">You May Also Love</h2></div>
            <div class="aoud-shop-grid"><?php foreach ($relatedProducts as $rel) echo renderProductCard($rel); ?></div>
        </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
