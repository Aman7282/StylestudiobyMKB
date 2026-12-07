<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Official Size Chart Guide';
$pageMetaTitle = 'Official Pakistani Dress Size Chart (Inches, S–XXL) | StyleStudioByMKB';
$pageDescription = 'Check StyleStudioByMKB official Shirt (Shoulder, Armhole, Chest, Waist, Sleeves, Hip, Daman) and Half-Elastic Trouser measurements in inches from Small (S) to XXL.';
$pageKeywords = 'Pakistani dress size chart inches, kurta size chart S to XXL, trouser measurement guide, StyleStudioByMKB size guide, Pakistani clothes sizing';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'stylestudiobymkb.com';
$baseOrigin = $scheme . '://' . $host . (BASE_URL ? rtrim(BASE_URL, '/') : '');
$pageSchemas = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => [
            ['@type' => 'Question', 'name' => 'What are the standard Shirt chest sizes at StyleStudioByMKB?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'In inches: Small is 19", Medium is 21", Large is 23", XL is 25", and XXL is 27".']],
            ['@type' => 'Question', 'name' => 'What waistband style do StyleStudioByMKB trousers use?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'All standard trousers feature a comfortable Half-Elastic (Half Lastic) waistband with lengths from 39" (S/M) to 40" (XL/XXL).']],
            ['@type' => 'Question', 'name' => 'What if my measurements fall between two sizes?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Select Custom Size on any product page or visit the Customize Order Studio to enter your exact inches at no guesswork.']]
        ]
    ],
    [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseOrigin . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Official Size Chart', 'item' => $baseOrigin . '/size-chart.php']
        ]
    ]
];
require_once __DIR__ . '/includes/header.php';
?>

<section class="aoud-page-header">
    <div class="aoud-container">
        <div class="aoud-breadcrumb"><a href="<?php echo assetUrl('index.php'); ?>">Home</a><span>/</span><span>Official Size Chart</span></div>
        <h1 class="aoud-page-title">StyleStudioByMKB Official Size Chart</h1>
        <p class="aoud-page-subtitle">All standard garment measurements are provided in inches across Small, Medium, Large, XL, and XXL.</p>
    </div>
</section>

<section class="aoud-section">
    <div class="aoud-container aoud-narrow-container">
        <div class="mkb-sizechart-page-card">
            <?php echo renderSizeChartTables(); ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
