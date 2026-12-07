<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'About StyleStudioByMKB';
require_once __DIR__ . '/includes/header.php';
?>
<section class="aoud-page-header">
    <div class="aoud-container">
        <div class="aoud-breadcrumb"><a href="<?php echo assetUrl('index.php'); ?>">Home</a><span>/</span><span>About Us</span></div>
        <h1 class="aoud-page-title">The House of StyleStudioByMKB</h1>
        <p class="aoud-page-subtitle">Bespoke Couture. Effortless Pret. Tailored To Perfection.</p>
    </div>
</section>

<section class="aoud-section">
    <div class="aoud-container aoud-narrow-container">
        <div class="aoud-story-grid">
            <div class="aoud-story-img-col"><div class="aoud-story-img-card"><img src="<?php echo assetUrl('uploads/products/mkb-magenta-gharara.jpg'); ?>" alt="StyleStudioByMKB"></div></div>
            <div class="aoud-story-text-col">
                <span class="aoud-eyebrow-tag">OUR ATELIER</span>
                <h2>Modern Pakistani Luxury &amp; Custom Tailoring</h2>
                <p><strong>StyleStudioByMKB (Shop MKB)</strong> curates Ready-to-Ship Pret, Casuals, Kaftans, Sarees, Replicas, and Made-to-Order Formals &amp; Bridal Couture.</p>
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
