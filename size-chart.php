<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Official Size Chart Guide';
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
