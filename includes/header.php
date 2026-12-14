<?php
require_once __DIR__ . '/functions.php';
$siteName = getSetting('site_name', 'StyleStudioByMKB');
$siteEmail = getSetting('email', 'moomanakhanbaloch@stylestudiobymkb.com');
$sitePhone = getSetting('phone', '+92 325 4724620');
$announcement = getSetting('announcement_text', 'WORLDWIDE SHIPPING AVAILABLE • CUSTOM TAILORING & BOUTIQUE WHATSAPP ASSISTANCE: +92 325 4724620');
$currentPage = basename($_SERVER['PHP_SELF']);
$currentCat = $_GET['category'] ?? '';
$categories = getCategories();
$cartCount = getCartCount();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'stylestudiobymkb.com';
$origin = $scheme . '://' . $host . (BASE_URL ? rtrim(BASE_URL, '/') : '');
$reqUri = $_SERVER['REQUEST_URI'] ?? '/';
$canonicalUrl = isset($pageCanonical) ? $pageCanonical : ($scheme . '://' . $host . $reqUri);
$metaTitle = isset($pageMetaTitle) ? $pageMetaTitle : (isset($pageTitle) ? $pageTitle . ' | ' . $siteName : $siteName . ' — Luxury Pakistani Pret, Formals, Bridal Couture & Custom Tailoring');
$metaDescription = isset($pageDescription) ? $pageDescription : 'Shop StyleStudioByMKB (Shop MKB) by Moomana Khan Baloch for luxury Pakistani Ready-to-Ship Pret, Made-to-Order Formals, Bridal Couture, Kaftans, Sarees & Replicas with custom stitching and worldwide shipping.';
$metaKeywords = isset($pageKeywords) ? $pageKeywords : 'StyleStudioByMKB, Shop MKB, Pakistani luxury pret, Pakistani formals made to order, Pakistani bridal couture, bespoke tailoring Pakistan, custom stitched dresses, Pakistani kaftans, Pakistani sarees, worldwide shipping Pakistani clothes';
$metaRobots = isset($pageRobots) ? $pageRobots : 'index, follow, max-image-preview:large, max-snippet:-1';
$ogType = isset($pageOgType) ? $pageOgType : 'website';
$ogImage = isset($pageOgImage) ? $pageOgImage : ($origin . '/uploads/banners/mkb-ai-hero.jpg');
if ($ogImage && strpos($ogImage, 'http') !== 0) {
    $ogImage = $origin . '/' . ltrim($ogImage, '/');
}

$globalGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Organization',
            '@id' => $origin . '/#organization',
            'name' => $siteName,
            'alternateName' => 'Shop MKB',
            'url' => $origin . '/',
            'logo' => $origin . '/assets/images/logo-original.jpg',
            'email' => $siteEmail,
            'telephone' => $sitePhone,
            'founder' => [
                '@type' => 'Person',
                'name' => 'Moomana Khan Baloch',
                'jobTitle' => 'Founder & Creative Director'
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'telephone' => $sitePhone,
                'email' => $siteEmail,
                'contactType' => 'customer service',
                'areaServed' => 'Worldwide',
                'availableLanguage' => ['English', 'Urdu']
            ]
        ],
        [
            '@type' => 'ClothingStore',
            '@id' => $origin . '/#store',
            'name' => $siteName,
            'image' => $origin . '/uploads/banners/mkb-ai-hero.jpg',
            'url' => $origin . '/',
            'telephone' => $sitePhone,
            'email' => $siteEmail,
            'priceRange' => 'PKR',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Lahore',
                'addressRegion' => 'Punjab',
                'addressCountry' => 'PK'
            ],
            'areaServed' => 'Worldwide',
            'parentOrganization' => ['@id' => $origin . '/#organization']
        ],
        [
            '@type' => 'WebSite',
            '@id' => $origin . '/#website',
            'url' => $origin . '/',
            'name' => $siteName,
            'description' => 'Luxury Pakistani Pret, Made-to-Order Formals, Bridal Couture, Kaftans, Sarees & Bespoke Tailoring with Worldwide Shipping.',
            'publisher' => ['@id' => $origin . '/#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $origin . '/shop.php?q={search_term_string}',
                'query-input' => 'required name=search_term_string'
            ]
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($metaTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($metaKeywords); ?>">
    <meta name="author" content="Moomana Khan Baloch — StyleStudioByMKB">
    <meta name="robots" content="<?php echo htmlspecialchars($metaRobots); ?>">
    <meta name="google-site-verification" content="6j9xTnW9o6NsLP9jyDwrj0cw0w8NBWHg4fw7DuyaZ1I" />
    <!-- Google Tag Manager -->
    <script async src="https://www.googletagmanager.com/gtm.js?id=GTM-TCRWCDPP"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
    </script>
    <link rel="canonical" href="<?php echo htmlspecialchars($canonicalUrl); ?>">
    <meta property="og:site_name" content="<?php echo htmlspecialchars($siteName); ?>">
    <meta property="og:locale" content="en_US">
    <meta property="og:type" content="<?php echo htmlspecialchars($ogType); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($metaTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($canonicalUrl); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($ogImage); ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($metaTitle); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($ogImage); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://www.googletagmanager.com">
    <?php if ($currentPage === 'index.php'): ?>
    <link rel="preload" as="image" href="<?php echo htmlspecialchars(versionedUrl('uploads/banners/mkb-ai-hero.jpg')); ?>" fetchpriority="high">
    <?php endif; ?>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Albert+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Poppins:wght@400;500;600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" as="style" href="https://maxst.icons8.com/vue-static/landings/line-awesome/line-awesome/1.3.0/css/line-awesome.min.css" onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Albert+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://maxst.icons8.com/vue-static/landings/line-awesome/line-awesome/1.3.0/css/line-awesome.min.css">
    </noscript>
    <link rel="icon" href="<?php echo htmlspecialchars(versionedUrl('assets/images/logo-original.jpg')); ?>" type="image/jpeg">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(versionedUrl('assets/css/style.css')); ?>">
    <script type="application/ld+json"><?php echo json_encode($globalGraph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
    <?php if (!empty($pageSchemas) && is_array($pageSchemas)): foreach ($pageSchemas as $schemaObj): ?>
    <script type="application/ld+json"><?php echo json_encode($schemaObj, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
    <?php endforeach; endif; ?>
    <script>
        window.MKB_CONFIG = {
            baseUrl: <?php echo json_encode(BASE_URL); ?>,
            apiUrl: <?php echo json_encode(assetUrl('api/cart.php')); ?>,
            checkoutUrl: <?php echo json_encode(assetUrl('checkout.php')); ?>,
            currency: <?php echo json_encode(getSetting('currency_symbol', '₨')); ?>
        };
    </script>
</head>
<body>
    <!-- Top Announcement Bar -->
    <div class="mkb-announcement-bar">
        <div class="aoud-container">
            <span><?php echo htmlspecialchars($announcement); ?></span>
        </div>
    </div>

    <!-- Clean 2-Tier Luxury Header (Brand Row + All Categories Main Menu) -->
    <header class="aoud-header mkb-header-v2" id="siteHeader">
        <!-- Tier 1: Hamburger / Quick Shop + Centered Logo + Actions -->
        <div class="mkb-header-top-row">
            <div class="mkb-header-left-slot">
                <button type="button" class="aoud-mobile-toggle" id="mobileMenuBtn" aria-label="Open Menu">
                    <i class="las la-bars"></i>
                </button>
                <a href="<?php echo assetUrl('shop.php'); ?>" class="mkb-header-desktop-link <?php echo ($currentPage === 'shop.php' && $currentCat === '') ? 'active' : ''; ?>">
                    <i class="las la-store-alt"></i> Shop All
                </a>
            </div>

            <div class="mkb-header-center-logo">
                <a href="<?php echo assetUrl('index.php'); ?>" class="mkb-brand-logo" aria-label="Style Studio by MKB Home">
                    <img src="<?php echo htmlspecialchars(versionedUrl('assets/images/logo.png')); ?>" alt="Style Studio by MKB" class="mkb-site-logo" decoding="async">
                </a>
            </div>

            <div class="aoud-header-actions">
                <button type="button" class="aoud-action-icon" id="openSearchBtn" title="Search" aria-label="Search">
                    <i class="las la-search"></i>
                </button>
                <a href="<?php echo assetUrl('admin/index.php'); ?>" class="aoud-action-icon mkb-hide-xs" title="Admin Panel" aria-label="Admin Panel">
                    <i class="las la-user-shield"></i>
                </a>
                <button type="button" class="aoud-action-icon aoud-cart-trigger" id="openCartBtn" title="Shopping Bag" aria-label="Shopping Bag">
                    <i class="las la-shopping-bag"></i>
                    <span class="aoud-cart-badge" id="headerCartCount"><?php echo $cartCount; ?></span>
                </button>
            </div>
        </div>

        <!-- Tier 2: Desktop Main Menu = All Categories with Clean Spacing -->
        <nav class="mkb-category-main-nav" aria-label="Main Categories">
            <div class="mkb-category-main-scroll">
                <a href="<?php echo assetUrl('index.php'); ?>" class="mkb-cat-nav-link <?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">
                    Home
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?php echo assetUrl('shop.php?category=' . urlencode($cat['slug'])); ?>"
                       class="mkb-cat-nav-link <?php echo $currentCat === $cat['slug'] ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </nav>
    </header>

    <!-- Slide-Out Mobile Navigation Drawer (Categories + Services + Boutique WhatsApp Assistance) -->
    <aside class="mkb-mobile-drawer" id="mainNav" aria-label="Mobile Navigation">
        <div class="mkb-drawer-head">
            <a href="<?php echo assetUrl('index.php'); ?>" class="mkb-brand-logo compact">
                <img src="<?php echo assetUrl('assets/images/logo.png'); ?>" alt="Style Studio by MKB" class="mkb-site-logo compact">
            </a>
            <button type="button" class="aoud-mobile-close" id="mobileMenuClose" aria-label="Close Menu">
                <i class="las la-times"></i>
            </button>
        </div>

        <div class="mkb-drawer-body">
            <div class="mkb-drawer-section-label">SHOP MKB CATEGORIES</div>
            <ul class="mkb-drawer-links">
                <li><a href="<?php echo assetUrl('index.php'); ?>" class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">Home</a></li>
                <li><a href="<?php echo assetUrl('shop.php'); ?>" class="<?php echo ($currentPage === 'shop.php' && $currentCat === '') ? 'active' : ''; ?>">All Collections</a></li>
                <?php foreach ($categories as $cat): ?>
                    <li>
                        <a href="<?php echo assetUrl('shop.php?category=' . urlencode($cat['slug'])); ?>" class="<?php echo $currentCat === $cat['slug'] ? 'active' : ''; ?>">
                            <span><?php echo htmlspecialchars($cat['name']); ?></span>
                            <i class="las la-angle-right"></i>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="mkb-drawer-section-label mt-20">ATELIER SERVICES</div>
            <ul class="mkb-drawer-links services">
                <li><a href="<?php echo assetUrl('custom-order.php'); ?>"><i class="las la-cut"></i> Customize Order (Made to Measure)</a></li>
                <li><button type="button" class="mkb-drawer-btn js-open-size-chart"><i class="las la-ruler-horizontal"></i> Size Chart Guide</button></li>
                <li><a href="<?php echo assetUrl('track-order.php'); ?>"><i class="las la-shipping-fast"></i> Track My Order</a></li>
                <li><a href="<?php echo assetUrl('about.php'); ?>"><i class="las la-info-circle"></i> About StyleStudioByMKB</a></li>
            </ul>

            <div class="mkb-drawer-wa-wrap">
                <?php echo renderWhatsAppCards(); ?>
            </div>
        </div>
    </aside>

    <div class="aoud-backdrop" id="mobileBackdrop"></div>
    <main>
