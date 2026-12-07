<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'About StyleStudioByMKB';
$pageMetaTitle = 'About StyleStudioByMKB — Founder Moomana Khan Baloch & Lahore Couture Atelier';
$pageDescription = 'Meet Moomana Khan Baloch, Founder of StyleStudioByMKB (Shop MKB). Discover our Lahore couture atelier, hand-embellished Pakistani craftsmanship, exact custom tailoring & worldwide shipping.';
$pageKeywords = 'About StyleStudioByMKB, Moomana Khan Baloch, Shop MKB Lahore, Pakistani couture house, bespoke tailoring Pakistan, luxury Pakistani fashion brand';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'stylestudiobymkb.com';
$baseOrigin = $scheme . '://' . $host . (BASE_URL ? rtrim(BASE_URL, '/') : '');
$pageSchemas = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'AboutPage',
        'name' => 'About StyleStudioByMKB — Founder Moomana Khan Baloch',
        'description' => $pageDescription,
        'mainEntity' => [
            '@type' => 'Organization',
            'name' => 'StyleStudioByMKB',
            'founder' => ['@type' => 'Person', 'name' => 'Moomana Khan Baloch'],
            'email' => 'moomanakhanbaloch@stylestudiobymkb.com',
            'telephone' => '+92 325 4724620'
        ]
    ],
    [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseOrigin . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'About Us', 'item' => $baseOrigin . '/about.php']
        ]
    ]
];
require_once __DIR__ . '/includes/header.php';
?>
<section class="aoud-page-header">
    <div class="aoud-container">
        <div class="aoud-breadcrumb"><a href="<?php echo assetUrl('index.php'); ?>">Home</a><span>/</span><span>About Us</span></div>
        <h1 class="aoud-page-title">The House of StyleStudioByMKB</h1>
        <p class="aoud-page-subtitle">Founded by Moomana Khan Baloch — Bespoke Pakistani Couture, Ready-to-Ship Pret &amp; Worldwide Tailoring.</p>
    </div>
</section>

<section class="aoud-section">
    <div class="aoud-container aoud-narrow-container">
        <div class="aoud-story-grid">
            <div class="aoud-story-img-col"><div class="aoud-story-img-card"><img src="<?php echo assetUrl('uploads/products/mkb-magenta-gharara.jpg'); ?>" alt="StyleStudioByMKB Hand-Embellished Pakistani Couture by Moomana Khan Baloch"></div></div>
            <div class="aoud-story-text-col">
                <span class="aoud-eyebrow-tag">OUR ATELIER &amp; FOUNDER</span>
                <h2>Modern Pakistani Luxury &amp; Custom Tailoring</h2>
                <p>Founded by <strong>Moomana Khan Baloch</strong> in Lahore, <strong>StyleStudioByMKB (Shop MKB)</strong> brings authentic Pakistani craftsmanship to clients worldwide. Our collections span Ready-to-Ship Pret, Casuals, Kaftans, Sarees, Replicas, Made-to-Order Formals, and heirloom Bridal Couture.</p>
                <p style="margin-top:12px;">Every garment undergoes a multi-step quality inspection — verifying fabric purity, hand-worked embroidery finish, and exact inch measurements against your selected size or custom chart before dispatch.</p>
                <ul style="margin:14px 0 0 18px;list-style:disc;color:#4a4743;line-height:1.8;">
                    <li><strong>Direct Founder-Led Craftsmanship:</strong> Hand-finished in our Lahore studio using pure raw silk, organza, chiffon &amp; velvet.</li>
                    <li><strong>Exact Inch Custom Fit:</strong> Standard S–XXL plus full custom tailoring on every outfit.</li>
                    <li><strong>Verified Global Support:</strong> Worldwide tracked delivery with direct WhatsApp care (<strong>+92 325 4724620</strong>) &amp; email (<a href="mailto:moomanakhanbaloch@stylestudiobymkb.com">moomanakhanbaloch@stylestudiobymkb.com</a>).</li>
                </ul>
                <div class="aoud-hero-btns mt-20">
                    <a href="<?php echo assetUrl('shop.php'); ?>" class="aoud-btn aoud-btn-black">Explore Collections</a>
                    <a href="<?php echo assetUrl('custom-order.php'); ?>" class="aoud-btn aoud-btn-outline">Customize Order</a>
                </div>
            </div>
        </div>
        <div class="mt-60"><?php echo renderWhatsAppCards(); ?></div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
