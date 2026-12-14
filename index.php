<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDB();

$bestSellers = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' AND p.is_best_seller = 1 ORDER BY p.id ASC LIMIT 8")->fetchAll();
$latestArrivals = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' AND p.is_new_arrival = 1 ORDER BY p.id DESC LIMIT 8")->fetchAll();
$festiveProducts = $pdo->query("SELECT p.*, c.name AS category_name FROM products p INNER JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' AND c.slug = 'festive-wear' ORDER BY p.id ASC LIMIT 4")->fetchAll();
$spotlight = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' ORDER BY p.id ASC LIMIT 3")->fetchAll();
$allCategories = getCategories();
$homeCategories = getHomeCategories();
$catSectionEyebrow = getSetting('cat_section_eyebrow', 'CURATED BY ATELIER MKB');
$catSectionTitle = getSetting('cat_section_title', 'Shop By Category');
$catSectionSubtitle = getSetting('cat_section_subtitle', 'From Ready-to-Ship Pret to Made-to-Order Formals, Kaftans, Sarees, Bridal Couture & Replicas.');
$catSectionLayout = getSetting('cat_section_layout', 'mosaic');
if (!in_array($catSectionLayout, ['mosaic', 'grid', 'carousel'], true)) {
    $catSectionLayout = 'mosaic';
}
$hasFeaturedHomeCats = count(array_filter($homeCategories, static fn($c) => !empty($c['is_featured']))) > 0;
$hasMtoHomeCats = count(array_filter($homeCategories, static fn($c) => !empty($c['is_made_to_order']))) > 0;
$hasRtsHomeCats = count(array_filter($homeCategories, static fn($c) => empty($c['is_made_to_order']))) > 0;

$heroTitle = getSetting('hero_title', 'Timeless Couture & Bespoke Luxury');
$heroSubtitle = getSetting('hero_subtitle', 'Explore ready-to-ship pret, made-to-order formals, regal bridal couture, kaftans, sarees, and bespoke custom tailoring.');
$heroBanner = versionedUrl(getSetting('hero_banner', 'uploads/banners/hero-banner.jpg'));
$storyTitle = getSetting('story_title', 'Handcrafted Silhouettes. Tailored To Your Exact Fit.');
$storySubtitle = getSetting('story_subtitle', 'Every StyleStudioByMKB ensemble is stitched with artisanal care and available in custom measurements.');
$storyImage = versionedUrl(getSetting('story_image', 'uploads/banners/spring-story.jpg'));

$homeFaqs = [
    [
        'q' => 'Does StyleStudioByMKB offer worldwide shipping?',
        'a' => 'Yes. StyleStudioByMKB ships worldwide from our Lahore atelier to Pakistan, the UK, USA, Canada, UAE, Saudi Arabia, Europe, and Australia with tracked courier delivery.'
    ],
    [
        'q' => 'Can I order Pakistani formals or bridal couture in my custom measurements?',
        'a' => 'Yes. Every outfit on StyleStudioByMKB can be tailored to your exact Shirt and Trouser measurements in inches using the Custom Size option on any product page or through our Customize Order Studio.'
    ],
    [
        'q' => 'What is the delivery time for Ready-to-Ship Pret vs. Made-to-Order Formals?',
        'a' => 'Ready-to-Ship (Pret) pieces dispatch within 2–5 working days worldwide. Made-to-Order Formals, Replicas, and custom-stitched dresses take 10–14 working days, while intricate Bridal Couture timelines are confirmed directly via WhatsApp (+92 325 4724620).'
    ],
    [
        'q' => 'What fabrics and craftsmanship does StyleStudioByMKB use?',
        'a' => 'Founded by Moomana Khan Baloch, our Lahore atelier works with pure raw silk, crinkle chiffon, organza, velvet, and breathable cotton-net, finished with hand-worked zardozi, gota, tilla, dabka, and sequence embroidery.'
    ],
    [
        'q' => 'How can I check my dress size before ordering?',
        'a' => 'Use our Official Size Chart Guide showing exact Shirt (Shoulder, Armhole, Chest, Waist, Sleeves, Hip, Daman) and Half-Elastic Trouser measurements in inches from Small (S) to XXL — or message our stylist on WhatsApp at +92 325 4724620.'
    ]
];

$pageMetaTitle = 'StyleStudioByMKB | Luxury Pakistani Pret, Formals, Bridal Couture & Custom Tailoring';
$pageDescription = 'Shop StyleStudioByMKB (Shop MKB) by Moomana Khan Baloch for luxury Pakistani Ready-to-Ship Pret, Made-to-Order Formals, Bridal Couture, Kaftans, Sarees & Replicas. Exact inch custom stitching and worldwide shipping.';
$pageKeywords = 'StyleStudioByMKB, Shop MKB, Pakistani luxury pret, Pakistani wedding formals, Pakistani bridal couture, made to order Pakistani dresses, custom tailored Pakistani clothes, Pakistani kaftans, Pakistani sarees, worldwide shipping Pakistani fashion';
$pageOgImage = 'uploads/banners/mkb-ai-hero.jpg';
$pageSchemas = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(function($f) {
            return [
                '@type' => 'Question',
                'name' => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]
            ];
        }, $homeFaqs)
    ]
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="mkb-editorial-hero">
    <div class="mkb-hero-stage">
        <img src="<?php echo htmlspecialchars(versionedUrl('uploads/banners/mkb-ai-hero.jpg')); ?>" alt="StyleStudioByMKB Luxury Pakistani Couture, Pret, Formals and Bridal Collection" class="mkb-hero-bg-img" fetchpriority="high" decoding="async">
        <div class="mkb-hero-scrim"></div>
        <div class="mkb-hero-content">
            <span class="mkb-hero-pill">STYLESTUDIOBYMKB &bull; NEW SEASON COUTURE</span>
            <h1 class="mkb-hero-title"><?php echo htmlspecialchars($heroTitle); ?></h1>
            <p class="mkb-hero-desc">Ready-to-Ship Pret, Made-to-Order Formals, Bridal Couture, Kaftans &amp; Sarees — stitched to your exact fit.</p>
            <div class="mkb-hero-cta-row">
                <a href="<?php echo assetUrl('shop.php'); ?>" class="aoud-btn aoud-btn-white">Shop Collections &rarr;</a>
                <a href="<?php echo assetUrl('custom-order.php'); ?>" class="aoud-btn aoud-btn-outline-white"><i class="las la-cut"></i> Customize Outfit</a>
            </div>
            <div class="mkb-hero-quick-bar">
                <a href="<?php echo assetUrl('shop.php?category=ready-to-ship-pret'); ?>">Ready to Ship (Pret)</a>
                <span>&bull;</span>
                <a href="<?php echo assetUrl('shop.php?category=festive-wear'); ?>">Festive Wear</a>
                <span>&bull;</span>
                <a href="<?php echo assetUrl('shop.php?category=formals-made-to-order'); ?>">Formals</a>
                <span>&bull;</span>
                <a href="<?php echo assetUrl('shop.php?category=bridal-couture-made-to-order'); ?>">Bridal Couture</a>
                <span>&bull;</span>
                <button type="button" class="js-open-size-chart">Official Size Chart</button>
            </div>
        </div>
    </div>
</section>

<!-- Quick Services Section Right After Hero (Customize Order, Size Chart Guide, Track My Order) -->
<section class="mkb-after-hero-services">
    <div class="aoud-container">
        <div class="mkb-footer-services-bar mkb-hero-services-bar">
            <a href="<?php echo assetUrl('custom-order.php'); ?>" class="mkb-footer-service-card">
                <span class="mkb-fs-icon"><i class="las la-cut"></i></span>
                <div>
                    <strong>Customize Order</strong>
                    <small>Bespoke &amp; Made-to-Measure Stitching</small>
                </div>
                <i class="las la-arrow-right mkb-fs-arrow"></i>
            </a>
            <button type="button" class="mkb-footer-service-card js-open-size-chart">
                <span class="mkb-fs-icon"><i class="las la-ruler-combined"></i></span>
                <div>
                    <strong>Size Chart Guide</strong>
                    <small>Official Shirt &amp; Trouser Inches (S–XXL)</small>
                </div>
                <i class="las la-arrow-right mkb-fs-arrow"></i>
            </button>
            <a href="<?php echo assetUrl('track-order.php'); ?>" class="mkb-footer-service-card">
                <span class="mkb-fs-icon"><i class="las la-shipping-fast"></i></span>
                <div>
                    <strong>Track My Order</strong>
                    <small>Live Dispatch &amp; Custom Order Status</small>
                </div>
                <i class="las la-arrow-right mkb-fs-arrow"></i>
            </a>
        </div>
    </div>
</section>

<section class="aoud-section mkb-all-categories-section" id="shopByCategorySection">
    <div class="aoud-container aoud-narrow-container">
        <div class="mkb-cat-showcase-head">
            <div class="aoud-section-header mkb-cat-showcase-title-wrap">
                <?php if ($catSectionEyebrow !== ''): ?>
                    <span class="aoud-eyebrow-tag"><?php echo htmlspecialchars($catSectionEyebrow); ?></span>
                <?php endif; ?>
                <h2 class="aoud-section-title"><?php echo htmlspecialchars($catSectionTitle); ?></h2>
                <?php if ($catSectionSubtitle !== ''): ?>
                    <p class="aoud-section-subtitle"><?php echo htmlspecialchars($catSectionSubtitle); ?></p>
                <?php endif; ?>
            </div>
            <?php if (count($homeCategories) > 1): ?>
            <div class="mkb-cat-filter-pills" role="tablist" aria-label="Filter categories">
                <button type="button" class="mkb-cat-filter-btn active js-home-cat-filter" data-filter="all">All Collections <span><?php echo count($homeCategories); ?></span></button>
                <?php if ($hasFeaturedHomeCats): ?>
                    <button type="button" class="mkb-cat-filter-btn js-home-cat-filter" data-filter="featured"><i class="las la-star"></i> Signature Edits</button>
                <?php endif; ?>
                <?php if ($hasRtsHomeCats): ?>
                    <button type="button" class="mkb-cat-filter-btn js-home-cat-filter" data-filter="rts">Ready to Ship</button>
                <?php endif; ?>
                <?php if ($hasMtoHomeCats): ?>
                    <button type="button" class="mkb-cat-filter-btn js-home-cat-filter" data-filter="mto">Made to Order</button>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <?php if (empty($homeCategories)): ?>
            <div class="mkb-cat-empty-state">
                <p>No homepage categories are currently visible. Enable categories from Admin Settings or explore all collections below.</p>
                <a href="<?php echo assetUrl('shop.php'); ?>" class="aoud-btn aoud-btn-black">Explore All Collections &rarr;</a>
            </div>
        <?php else: ?>
            <?php if ($catSectionLayout === 'carousel'): ?>
            <div class="aoud-carousel-wrapper mkb-cat-carousel-wrap">
                <button type="button" class="aoud-carousel-arrow prev" data-target="homeCatShowcaseGrid" aria-label="Previous categories"><i class="las la-angle-left"></i></button>
            <?php endif; ?>
            <div id="homeCatShowcaseGrid" class="mkb-cat-showcase-grid layout-<?php echo htmlspecialchars($catSectionLayout); ?>">
                <?php foreach ($homeCategories as $cat):
                    $isFeatured = !empty($cat['is_featured']);
                    $isMto = !empty($cat['is_made_to_order']);
                    $btnText = trim((string)($cat['button_text'] ?? '')) !== '' ? $cat['button_text'] : 'Shop Now';
                    $subtitle = trim((string)($cat['subtitle'] ?? ''));
                ?>
                    <a href="<?php echo assetUrl('shop.php?category=' . urlencode($cat['slug'])); ?>"
                       class="mkb-cat-showcase-card <?php echo $isFeatured ? 'is-featured-spotlight' : ''; ?>"
                       data-featured="<?php echo $isFeatured ? '1' : '0'; ?>"
                       data-mto="<?php echo $isMto ? '1' : '0'; ?>">
                        <div class="mkb-cat-showcase-media">
                            <img src="<?php echo htmlspecialchars(versionedUrl($cat['image'])); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?> — StyleStudioByMKB" loading="lazy" decoding="async">
                            <div class="mkb-cat-showcase-top-badges">
                                <?php if ((int)$cat['product_count'] > 0): ?>
                                    <span class="mkb-cat-count-pill"><?php echo (int)$cat['product_count']; ?> <?php echo (int)$cat['product_count'] === 1 ? 'Piece' : 'Pieces'; ?></span>
                                <?php endif; ?>
                                <?php if ($isFeatured): ?>
                                    <span class="mkb-cat-featured-pill"><i class="las la-star"></i> Signature</span>
                                <?php elseif ($isMto): ?>
                                    <span class="mkb-cat-mto-badge">Made to Order</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="mkb-cat-showcase-body">
                            <?php if ($isMto && $isFeatured): ?>
                                <span class="mkb-cat-inline-tag">Made to Order &bull; Bespoke</span>
                            <?php endif; ?>
                            <h3><?php echo htmlspecialchars($cat['name']); ?></h3>
                            <?php if ($subtitle !== ''): ?>
                                <p class="mkb-cat-sub"><?php echo htmlspecialchars($subtitle); ?></p>
                            <?php endif; ?>
                            <span class="mkb-cat-cta-pill">
                                <span><?php echo htmlspecialchars($btnText); ?></span>
                                <i class="las la-arrow-right"></i>
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if ($catSectionLayout === 'carousel'): ?>
                <button type="button" class="aoud-carousel-arrow next" data-target="homeCatShowcaseGrid" aria-label="Next categories"><i class="las la-angle-right"></i></button>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($festiveProducts)): ?>
<section class="aoud-section mkb-festive-home-section">
    <div class="aoud-container aoud-narrow-container">
        <div class="aoud-section-header">
            <span class="aoud-eyebrow-tag">NEW COLLECTION &bull; FESTIVE EDIT</span>
            <h2 class="aoud-section-title">Festive Wear Collection</h2>
            <p class="aoud-section-subtitle">Velvet cutwork, floral jacquard silk &amp; noir-embellished festive 3-piece ensembles — shipping worldwide.</p>
        </div>
        <div class="aoud-shop-grid">
            <?php foreach ($festiveProducts as $product): ?>
                <?php echo renderProductCard($product); ?>
            <?php endforeach; ?>
        </div>
        <div style="text-align:center;margin-top:28px;">
            <a href="<?php echo assetUrl('shop.php?category=festive-wear'); ?>" class="aoud-btn aoud-btn-outline">Explore All Festive Wear &rarr;</a>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="aoud-section">
    <div class="aoud-container aoud-narrow-container">
        <div class="aoud-section-header">
            <h2 class="aoud-section-title">Best Selling Products</h2>
            <p class="aoud-section-subtitle">Timeless silhouettes loved by StyleStudioByMKB clients worldwide.</p>
        </div>
        <div class="aoud-carousel-wrapper">
            <button type="button" class="aoud-carousel-arrow prev" data-target="bestSellerTrack"><i class="las la-angle-left"></i></button>
            <div class="aoud-products-track" id="bestSellerTrack">
                <?php foreach ($bestSellers as $product): ?>
                    <div class="aoud-track-item"><?php echo renderProductCard($product); ?></div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="aoud-carousel-arrow next" data-target="bestSellerTrack"><i class="las la-angle-right"></i></button>
        </div>
    </div>
</section>

<section class="mkb-bespoke-cta-section">
    <div class="aoud-container aoud-narrow-container">
        <div class="mkb-bespoke-card">
            <div class="mkb-bespoke-left">
                <span class="mkb-bespoke-tag"><i class="las la-cut"></i> BESPOKE &amp; MADE TO ORDER</span>
                <h2>Customize Your Dream Outfit To Your Exact Measurements</h2>
                <p>Order Made-to-Order Formals, Bridal Couture, Sarees, or any custom inspiration stitched to your exact Shirt &amp; Trouser measurements.</p>
                <div class="mkb-bespoke-actions">
                    <a href="<?php echo assetUrl('custom-order.php'); ?>" class="aoud-btn aoud-btn-white">Start Custom Order &rarr;</a>
                    <button type="button" class="aoud-btn aoud-btn-outline-white js-open-size-chart"><i class="las la-ruler-horizontal"></i> View Official Size Chart</button>
                </div>
            </div>
            <div class="mkb-bespoke-highlights">
                <div class="mkb-bespoke-step"><span>01</span><div><strong>Choose Category or Upload Photo</strong><p>Formals, Bridal Couture, Replicas, Kaftans &amp; Sarees</p></div></div>
                <div class="mkb-bespoke-step"><span>02</span><div><strong>Enter Exact Measurements</strong><p>Pre-fill from S–XXL or enter custom inches for Shirt &amp; Trouser</p></div></div>
                <div class="mkb-bespoke-step"><span>03</span><div><strong>Confirm on Boutique WhatsApp</strong><p>Instant consultation with our styling &amp; tailoring team</p></div></div>
            </div>
        </div>
    </div>
</section>

<section class="aoud-section">
    <div class="aoud-container aoud-narrow-container">
        <div class="aoud-section-header">
            <h2 class="aoud-section-title">Discover Latest Arrivals</h2>
            <p class="aoud-section-subtitle">Freshly tailored Ready to Ship Pret, Formals, Kaftans, and Bridal Couture.</p>
        </div>
        <div class="aoud-carousel-wrapper">
            <button type="button" class="aoud-carousel-arrow prev" data-target="latestArrivalsTrack"><i class="las la-angle-left"></i></button>
            <div class="aoud-products-track" id="latestArrivalsTrack">
                <?php foreach ($latestArrivals as $product): ?>
                    <div class="aoud-track-item"><?php echo renderProductCard($product); ?></div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="aoud-carousel-arrow next" data-target="latestArrivalsTrack"><i class="las la-angle-right"></i></button>
        </div>
    </div>
</section>

<section class="aoud-section aoud-signature-trio-section">
    <div class="aoud-container aoud-narrow-container">
        <div class="aoud-section-header">
            <span class="aoud-eyebrow-tag">CURATED SPOTLIGHT</span>
            <h2 class="aoud-section-title">The Signature MKB Edit</h2>
            <p class="aoud-section-subtitle">Hand-embroidered statement ensembles crafted for effortless luxury.</p>
        </div>
        <div class="aoud-trio-grid">
            <?php foreach ($spotlight as $item): ?>
                <div class="aoud-trio-card">
                    <a href="<?php echo assetUrl('product.php?id=' . (int)$item['id']); ?>" class="aoud-trio-img-wrap">
                        <img src="<?php echo htmlspecialchars(versionedUrl($item['main_image'])); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" loading="lazy" decoding="async">
                    </a>
                    <div class="aoud-trio-content">
                        <span class="aoud-trio-sku"><?php echo htmlspecialchars($item['color'] ?: $item['sku']); ?></span>
                        <h3><a href="<?php echo assetUrl('product.php?id=' . (int)$item['id']); ?>"><?php echo htmlspecialchars($item['title']); ?></a></h3>
                        <p><?php echo htmlspecialchars($item['short_description']); ?></p>
                        <div class="aoud-trio-footer">
                            <strong class="aoud-trio-price"><?php echo formatPrice(getEffectivePrice($item)); ?></strong>
                            <button type="button" class="aoud-btn aoud-btn-black aoud-btn-sm js-add-to-cart" data-id="<?php echo (int)$item['id']; ?>" data-size="Medium"><i class="las la-shopping-bag"></i> Add to Bag</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="aoud-story-banner-section">
    <div class="aoud-container aoud-narrow-container">
        <div class="mkb-story-wa-layout">
            <div class="aoud-story-grid compact-story">
                <div class="aoud-story-img-col">
                    <div class="aoud-story-img-card"><img src="<?php echo htmlspecialchars($storyImage); ?>" alt="StyleStudioByMKB Story" loading="lazy" decoding="async"></div>
                </div>
                <div class="aoud-story-text-col">
                    <span class="aoud-eyebrow-tag">THE MKB ATELIER</span>
                    <h2><?php echo htmlspecialchars($storyTitle); ?></h2>
                    <p><?php echo htmlspecialchars($storySubtitle); ?></p>
                    <div class="aoud-hero-btns">
                        <a href="<?php echo assetUrl('about.php'); ?>" class="aoud-pill-dark-btn">Read Our Story</a>
                        <a href="<?php echo assetUrl('size-chart.php'); ?>" class="aoud-btn aoud-btn-outline aoud-btn-sm">Measurement Chart</a>
                    </div>
                </div>
            </div>
            <div class="mkb-home-wa-box"><?php echo renderWhatsAppCards(); ?></div>
        </div>
    </div>
</section>

<!-- E-E-A-T Atelier Authority & AEO/GEO Direct-Answer FAQs -->
<section class="aoud-section mkb-eeat-seo-section" aria-labelledby="mkb-eeat-heading">
    <div class="aoud-container aoud-narrow-container">
        <div class="aoud-section-header">
            <span class="aoud-eyebrow-tag">EXPERIENCE &bull; CRAFTSMANSHIP &bull; TRUST</span>
            <h2 class="aoud-section-title" id="mkb-eeat-heading">Why Clients Worldwide Choose StyleStudioByMKB</h2>
            <p class="aoud-section-subtitle">Led by founder <strong>Moomana Khan Baloch</strong> in Lahore, every outfit is hand-inspected for fabric quality, embroidery finish, and exact inch measurements before worldwide dispatch.</p>
        </div>
        <div class="mkb-eeat-grid">
            <article class="mkb-eeat-card">
                <h3>Founder-Led Lahore Atelier</h3>
                <p>Designed and quality-checked in-house by Moomana Khan Baloch’s tailoring team — from Ready-to-Ship Pret to intricate Made-to-Order Formals and Bridal Couture.</p>
            </article>
            <article class="mkb-eeat-card">
                <h3>Exact Inch Custom Tailoring</h3>
                <p>Choose standard S–XXL sizes from our <a href="<?php echo assetUrl('size-chart.php'); ?>">Official Size Chart</a> or submit custom measurements for a tailored fit without alteration hassle.</p>
            </article>
            <article class="mkb-eeat-card">
                <h3>Verified Worldwide Delivery</h3>
                <p>Reliable tracked shipping across Pakistan, UK, USA, Canada, UAE, Saudi Arabia &amp; Australia, backed by direct WhatsApp care at <a href="https://wa.me/923254724620" target="_blank" rel="noopener">+92 325 4724620</a>.</p>
            </article>
        </div>

        <div class="mkb-home-faq-wrap">
            <h2 class="aoud-section-title" style="text-align:center;margin-bottom:22px;">Frequently Asked Questions</h2>
            <div class="mkb-faq-list">
                <?php foreach ($homeFaqs as $idx => $hf): ?>
                    <details class="mkb-faq-item" <?php echo $idx === 0 ? 'open' : ''; ?>>
                        <summary>
                            <span><?php echo htmlspecialchars($hf['q']); ?></span>
                            <i class="las la-plus"></i>
                        </summary>
                        <div class="mkb-faq-answer"><?php echo htmlspecialchars($hf['a']); ?></div>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
