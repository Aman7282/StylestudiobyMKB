<?php
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/xml; charset=UTF-8');

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'stylestudiobymkb.com';
$base = $scheme . '://' . $host . (BASE_URL ? rtrim(BASE_URL, '/') : '');
$today = date('Y-m-d');

$categories = getCategories();
$pdo = getDB();
$products = $pdo->query("SELECT slug, title, main_image FROM products WHERE status = 'active' ORDER BY id ASC")->fetchAll();

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
  <url>
    <loc><?php echo htmlspecialchars($base . '/'); ?></loc>
    <lastmod><?php echo $today; ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
  </url>
  <url>
    <loc><?php echo htmlspecialchars($base . '/shop.php'); ?></loc>
    <lastmod><?php echo $today; ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>0.9</priority>
  </url>
  <url>
    <loc><?php echo htmlspecialchars($base . '/custom-order.php'); ?></loc>
    <lastmod><?php echo $today; ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.85</priority>
  </url>
  <url>
    <loc><?php echo htmlspecialchars($base . '/size-chart.php'); ?></loc>
    <lastmod><?php echo $today; ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.8</priority>
  </url>
  <url>
    <loc><?php echo htmlspecialchars($base . '/about.php'); ?></loc>
    <lastmod><?php echo $today; ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.75</priority>
  </url>
  <url>
    <loc><?php echo htmlspecialchars($base . '/track-order.php'); ?></loc>
    <lastmod><?php echo $today; ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.6</priority>
  </url>
<?php foreach ($categories as $cat): ?>
  <url>
    <loc><?php echo htmlspecialchars($base . '/shop.php?category=' . urlencode($cat['slug'])); ?></loc>
    <lastmod><?php echo $today; ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.85</priority>
  </url>
<?php endforeach; ?>
<?php foreach ($products as $p): ?>
  <url>
    <loc><?php echo htmlspecialchars($base . '/product.php?slug=' . urlencode($p['slug'])); ?></loc>
    <lastmod><?php echo $today; ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
<?php if (!empty($p['main_image'])): ?>
    <image:image>
      <image:loc><?php echo htmlspecialchars($base . '/' . ltrim($p['main_image'], '/')); ?></image:loc>
      <image:title><?php echo htmlspecialchars($p['title'] . ' — StyleStudioByMKB'); ?></image:title>
    </image:image>
<?php endif; ?>
  </url>
<?php endforeach; ?>
</urlset>
