<?php
require_once __DIR__ . '/../config/db.php';

function sendSecurityHeaders(): void {
    if (PHP_SAPI === 'cli' || headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('X-XSS-Protection: 0');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('X-LiteSpeed-Cache-Control: no-cache');
}
sendSecurityHeaders();

function csrfToken(): string {
    if (empty($_SESSION['mkb_csrf']) || !is_string($_SESSION['mkb_csrf'])) {
        $_SESSION['mkb_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['mkb_csrf'];
}

function csrfField(): string {
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function verifyCsrf(): bool {
    $submitted = (string)($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $session = (string)($_SESSION['mkb_csrf'] ?? '');
    return $submitted !== '' && $session !== '' && hash_equals($session, $submitted);
}

function getClientIp(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return substr((string)$ip, 0, 64);
}

function sanitizeLocalAssetPath(string $rawPath): ?string {
    $clean = str_replace('\\', '/', trim($rawPath));
    $clean = ltrim(explode('?', $clean)[0], '/');
    if ($clean === '' || strpos($clean, '..') !== false || strpos($clean, "\0") !== false) {
        return null;
    }
    if (!preg_match('#^(uploads/[a-z0-9_-]+/|assets/images/)#i', $clean)) {
        return null;
    }
    if (!preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $clean)) {
        return null;
    }
    $fullPath = realpath(BASE_PATH . '/' . $clean);
    $uploadsRoot = realpath(BASE_PATH . '/uploads');
    $assetsRoot = realpath(BASE_PATH . '/assets/images');
    if ($fullPath === false || !is_file($fullPath)) {
        return null;
    }
    if (($uploadsRoot && str_starts_with($fullPath, $uploadsRoot)) || ($assetsRoot && str_starts_with($fullPath, $assetsRoot))) {
        return $clean;
    }
    return null;
}

function sanitizeVideoUrl(string $rawUrl): string {
    $u = trim($rawUrl);
    if ($u === '') return '';
    if (preg_match('#^https?://#i', $u)) {
        return filter_var($u, FILTER_VALIDATE_URL) ? $u : '';
    }
    $clean = ltrim(str_replace('\\', '/', $u), '/');
    if (strpos($clean, '..') === false && preg_match('#^uploads/videos/[a-z0-9._-]+\.(mp4|webm|mov|m4v|ogg)$#i', $clean)) {
        return $clean;
    }
    return '';
}

function getWebsiteMediaLibrary(): array {
    $folders = [
        'products' => 'Products',
        'banners' => 'Banners',
        'categories' => 'Categories',
        'custom-orders' => 'Custom Orders',
    ];
    $items = [];
    foreach ($folders as $folder => $label) {
        $dir = BASE_PATH . '/uploads/' . $folder;
        if (!is_dir($dir)) continue;
        $files = @scandir($dir);
        if (!is_array($files)) continue;
        foreach ($files as $f) {
            if ($f === '.' || $f === '..' || str_starts_with($f, '.')) continue;
            if (!preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $f)) continue;
            $full = $dir . '/' . $f;
            if (!is_file($full)) continue;
            $rel = 'uploads/' . $folder . '/' . $f;
            $mtime = (int)@filemtime($full);
            $items[] = [
                'path' => $rel,
                'url' => assetUrl($rel) . ($mtime > 0 ? '?v=' . $mtime : ''),
                'name' => $f,
                'folder' => $folder,
                'label' => $label,
                'mtime' => $mtime,
            ];
        }
    }
    usort($items, static fn($a, $b) => $b['mtime'] <=> $a['mtime']);
    return $items;
}

function getSettings(): array {
    static $settings = null;
    if ($settings !== null) return $settings;
    $pdo = getDB();
    $rows = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
    $settings = [];
    foreach ($rows as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
    return $settings;
}

function getSetting(string $key, string $default = ''): string {
    $s = getSettings();
    return isset($s[$key]) && $s[$key] !== '' ? $s[$key] : $default;
}

function formatPrice($amount): string {
    return getSetting('currency_symbol', '₨') . number_format((float)$amount, 2);
}

function getEffectivePrice(array $product): float {
    if (!empty($product['is_sale']) && !empty($product['sale_price']) && (float)$product['sale_price'] > 0 && (float)$product['sale_price'] < (float)$product['price']) {
        return (float)$product['sale_price'];
    }
    return (float)$product['price'];
}

function assetUrl(string $path): string {
    if (preg_match('#^https?://#i', $path)) return $path;
    $clean = ltrim($path, '/');
    return (BASE_URL ? BASE_URL . '/' : '') . $clean;
}

function versionedUrl(string $path): string {
    if (preg_match('#^https?://#i', $path)) return $path;
    static $mtimeCache = [];
    $clean = ltrim(explode('?', $path)[0], '/');
    if (!isset($mtimeCache[$clean])) {
        $full = BASE_PATH . '/' . $clean;
        $mtimeCache[$clean] = is_file($full) ? (int)@filemtime($full) : 0;
    }
    $url = assetUrl($clean);
    return $mtimeCache[$clean] > 0 ? ($url . '?v=' . $mtimeCache[$clean]) : $url;
}

function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = strtolower(trim($text, '-'));
    $text = preg_replace('~[^-\w]+~', '', $text);
    return $text ?: 'item-' . time();
}

function normalizeWaPhone(string $phone): string {
    $digits = preg_replace('/\D/', '', $phone);
    if (str_starts_with($digits, '0') && strlen($digits) === 11) {
        return '92' . substr($digits, 1);
    }
    return $digits;
}

function getBoutiqueWhatsAppContacts(): array {
    $num = trim(getSetting('whatsapp_1', '+92 325 4724620'));
    if ($num === '') $num = '+92 325 4724620';
    $lbl = getSetting('whatsapp_1_label', 'Official Boutique Styling & Orders');
    return [
        [
            'display' => $num,
            'label' => $lbl,
            'intl' => normalizeWaPhone($num)
        ]
    ];
}

function getCategories(): array {
    static $cachedCategories = null;
    if ($cachedCategories !== null) return $cachedCategories;
    $pdo = getDB();
    $cachedCategories = $pdo->query("SELECT c.*, (
        SELECT COUNT(*) FROM products p
        WHERE p.status = 'active' AND (p.category_id = c.id OR (c.slug = 'new-arrivals' AND p.is_new_arrival = 1))
    ) AS product_count FROM categories c ORDER BY c.sort_order ASC, c.id ASC")->fetchAll();
    return $cachedCategories;
}

function getHomeCategories(): array {
    $all = getCategories();
    $featuredOnly = getSetting('cat_featured_only', '0') === '1';
    $hideEmpty = getSetting('cat_hide_empty', '0') === '1';
    return array_values(array_filter($all, function ($c) use ($featuredOnly, $hideEmpty) {
        if (isset($c['show_on_home']) && (int)$c['show_on_home'] === 0) return false;
        if ($featuredOnly && empty($c['is_featured'])) return false;
        if ($hideEmpty && (int)$c['product_count'] === 0) return false;
        return true;
    }));
}

function getCartItems(): array {
    return $_SESSION['mkb_cart'] ?? [];
}

function getCartCount(): int {
    $count = 0;
    foreach (getCartItems() as $item) {
        $count += (int)$item['quantity'];
    }
    return $count;
}

function getCartSubtotal(): float {
    $total = 0.0;
    foreach (getCartItems() as $item) {
        $total += (float)$item['price'] * (int)$item['quantity'];
    }
    return $total;
}

function isAdminLoggedIn(): bool {
    return !empty($_SESSION['mkb_admin_id']);
}

function requireAdminLogin(): void {
    if (!headers_sent() && PHP_SAPI !== 'cli') {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
    if (!isAdminLoggedIn()) {
        header('Location: ' . assetUrl('admin/login.php'));
        exit;
    }
}

function handleImageUpload(array $file, string $subFolder = 'products'): ?string {
    if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
    if (!is_uploaded_file($file['tmp_name'])) return null;
    if (($file['size'] ?? 0) > 10 * 1024 * 1024) return null; // Max 10MB
    $subFolder = preg_replace('/[^a-z0-9_-]/i', '', $subFolder) ?: 'products';

    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) return null;

    $imgInfo = @getimagesize($file['tmp_name']);
    if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) return null;
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (empty($imgInfo['mime']) || !in_array($imgInfo['mime'], $allowedMimes, true)) return null;

    $targetDir = BASE_PATH . '/uploads/' . $subFolder;
    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
    $filename = 'mkb_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $targetDir . '/' . $filename)) {
        return 'uploads/' . $subFolder . '/' . $filename;
    }
    return null;
}

function handleVideoUpload(array $file, string $subFolder = 'videos'): ?string {
    if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
    if (!is_uploaded_file($file['tmp_name'])) return null;
    if (($file['size'] ?? 0) > 50 * 1024 * 1024) return null; // Max 50MB
    $subFolder = preg_replace('/[^a-z0-9_-]/i', '', $subFolder) ?: 'videos';

    $allowed = ['mp4', 'webm', 'mov', 'm4v', 'ogg'];
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) return null;

    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $fi ? finfo_file($fi, $file['tmp_name']) : '';
        if ($fi) finfo_close($fi);
        if ($mime && !str_starts_with($mime, 'video/') && $mime !== 'application/octet-stream') {
            return null;
        }
    }

    $targetDir = BASE_PATH . '/uploads/' . $subFolder;
    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
    $filename = 'mkb_vid_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $targetDir . '/' . $filename)) {
        return 'uploads/' . $subFolder . '/' . $filename;
    }
    return null;
}

function renderSizeChartTables(): string {
    $customUrl = assetUrl('custom-order.php');
    return <<<HTML
<div class="mkb-size-chart-wrap">
    <div class="mkb-chart-section-label">
        <span class="mkb-chart-bar"></span>
        <h4>1. SHIRTS MEASUREMENTS (INCHES)</h4>
    </div>
    <div class="mkb-chart-table-scroll">
        <table class="mkb-official-table">
            <thead>
                <tr><th>MEASUREMENT</th><th>SMALL</th><th>MEDIUM</th><th>LARGE</th><th>XL</th><th>XXL</th></tr>
            </thead>
            <tbody>
                <tr><td>SHOULDER</td><td>14</td><td>15</td><td>16</td><td>16.5</td><td>17</td></tr>
                <tr><td>ARM HOLE</td><td>09</td><td>10</td><td>11</td><td>12</td><td>13</td></tr>
                <tr><td>CHEST</td><td>19</td><td>21</td><td>23</td><td>25</td><td>27</td></tr>
                <tr><td>WAIST</td><td>18</td><td>20</td><td>22</td><td>24</td><td>26</td></tr>
                <tr><td>SLEEVES</td><td>19</td><td>20</td><td>22</td><td>22</td><td>22</td></tr>
                <tr><td>HIP</td><td>21</td><td>23</td><td>25</td><td>27</td><td>29</td></tr>
                <tr><td>DAMAN</td><td>23</td><td>25</td><td>27</td><td>30</td><td>30</td></tr>
            </tbody>
        </table>
    </div>
    <div class="mkb-chart-section-label mt-24">
        <span class="mkb-chart-bar"></span>
        <h4>2. TROUSERS / BOTTOMS MEASUREMENTS (INCHES)</h4>
    </div>
    <div class="mkb-chart-table-scroll">
        <table class="mkb-official-table">
            <thead>
                <tr><th>MEASUREMENT</th><th>SMALL</th><th>MEDIUM</th><th>LARGE</th><th>XL</th><th>XXL</th></tr>
            </thead>
            <tbody>
                <tr><td>BELT (LASTIC)</td><td>22</td><td>24</td><td>26</td><td>30</td><td>30</td></tr>
                <tr><td>FLY</td><td>13</td><td>14</td><td>15</td><td>16</td><td>17</td></tr>
                <tr><td>THIGH</td><td>10</td><td>12</td><td>14</td><td>16</td><td>17</td></tr>
                <tr><td>BOTTOM</td><td>06</td><td>6.5</td><td>6.5</td><td>07</td><td>07</td></tr>
                <tr><td>LENGTH</td><td>39</td><td>39</td><td>39</td><td>40</td><td>40</td></tr>
                <tr><td>LASTIC STYLE</td><td>Half</td><td>Half</td><td>Half</td><td>Half</td><td>Half</td></tr>
            </tbody>
        </table>
    </div>
    <div class="mkb-chart-footer-cta">
        <p><i class="las la-ruler-combined"></i> Need tailored adjustments or made-to-measure stitching?</p>
        <a href="{$customUrl}" class="aoud-btn aoud-btn-black aoud-btn-sm"><i class="las la-cut"></i> Customize Your Order &rarr;</a>
    </div>
</div>
HTML;
}

function renderWhatsAppCards(): string {
    $contacts = getBoutiqueWhatsAppContacts();
    $msg = rawurlencode("Assalam-o-Alaikum StyleStudioByMKB! I need boutique styling & order assistance.");
    $cards = '';
    foreach ($contacts as $c) {
        $disp = htmlspecialchars($c['display']);
        $lbl = htmlspecialchars($c['label']);
        $intl = htmlspecialchars($c['intl']);
        $cards .= <<<HTML
        <a href="https://wa.me/{$intl}?text={$msg}" target="_blank" rel="noopener" class="mkb-wa-number-card">
            <div class="mkb-wa-card-left">
                <span class="mkb-wa-phone-icon"><i class="las la-mobile"></i></span>
                <div class="mkb-wa-card-text">
                    <strong>{$disp}</strong>
                    <small>{$lbl}</small>
                </div>
            </div>
            <span class="mkb-wa-chat-pill">CHAT &rarr;</span>
        </a>
HTML;
    }
    return <<<HTML
<div class="mkb-wa-assist-block">
    <div class="mkb-wa-assist-header">
        <span class="mkb-wa-bubble-icon"><i class="las la-comment-dots"></i></span>
        <span>BOUTIQUE WHATSAPP ASSISTANCE</span>
    </div>
    <div class="mkb-wa-cards-list">{$cards}</div>
    <p class="mkb-wa-assist-caption">Tap any number to open WhatsApp chat instantly with our styling &amp; order team.</p>
</div>
HTML;
}

function renderProductCard(array $product): string {
    $id = (int)$product['id'];
    $title = htmlspecialchars($product['title']);
    $rawImg = assetUrl($product['main_image']);
    $imgSrc = htmlspecialchars(versionedUrl($product['main_image']));
    $imgClean = htmlspecialchars($rawImg);
    $url = assetUrl('product.php?id=' . $id);
    $effectivePrice = getEffectivePrice($product);
    $regularPrice = (float)$product['price'];
    $isSale = $effectivePrice < $regularPrice;
    $rating = max(1, min(5, (int)($product['rating'] ?? 5)));
    $sizes = htmlspecialchars($product['sizes'] ?? 'Small,Medium,Large,XL,XXL');
    $sku = htmlspecialchars($product['sku'] ?? '');
    $shortDesc = htmlspecialchars($product['short_description'] ?? '');
    $fabric = htmlspecialchars($product['fabric'] ?? '');
    $catName = !empty($product['category_name']) ? '<span class="mkb-card-cat">' . htmlspecialchars($product['category_name']) . '</span>' : '';

    $starsHtml = '<div class="aoud-stars">';
    for ($i = 1; $i <= 5; $i++) {
        $starsHtml .= '<i class="las la-star ' . ($i <= $rating ? 'filled' : 'empty') . '"></i>';
    }
    $starsHtml .= '</div>';

    $badgeHtml = '';
    if ($isSale) {
        $pct = round((($regularPrice - $effectivePrice) / $regularPrice) * 100);
        $badgeHtml = '<span class="aoud-badge sale">-' . $pct . '%</span>';
    } elseif (!empty($product['is_made_to_order'])) {
        $badgeHtml = '<span class="aoud-badge mto">Made to Order</span>';
    } elseif (!empty($product['is_new_arrival'])) {
        $badgeHtml = '<span class="aoud-badge new">New</span>';
    }

    $priceHtml = $isSale
        ? '<del>' . formatPrice($regularPrice) . '</del> <span>' . formatPrice($effectivePrice) . '</span>'
        : '<span>' . formatPrice($effectivePrice) . '</span>';
    $priceAttr = htmlspecialchars($priceHtml, ENT_QUOTES);

    $videoPill = !empty($product['video_url']) ? '<span class="mkb-video-pill"><i class="las la-play"></i> Video</span>' : '';

    return <<<HTML
    <div class="aoud-product-card"
         data-id="{$id}" data-title="{$title}" data-price="{$effectivePrice}"
         data-formatted-price="{$priceAttr}" data-image="{$imgClean}" data-url="{$url}"
         data-sku="{$sku}" data-sizes="{$sizes}" data-fabric="{$fabric}" data-desc="{$shortDesc}">
        <div class="aoud-product-thumb">
            {$badgeHtml}
            {$videoPill}
            <a href="{$url}" class="aoud-thumb-link"><img src="{$imgSrc}" alt="{$title}" loading="lazy" decoding="async"></a>
            <div class="aoud-card-actions-top">
                <button type="button" class="aoud-icon-btn js-wishlist-btn" data-id="{$id}" title="Wishlist"><i class="lar la-heart"></i></button>
                <button type="button" class="aoud-icon-btn js-quickview-btn" data-id="{$id}" title="Quick View"><i class="las la-eye"></i></button>
            </div>
            <button type="button" class="aoud-add-bag-btn js-add-to-cart" data-id="{$id}" data-size="Medium" title="Add to Bag"><i class="las la-shopping-bag"></i></button>
        </div>
        <div class="aoud-product-info">
            {$catName}
            <h3 class="aoud-product-title"><a href="{$url}">{$title}</a></h3>
            <div class="aoud-product-price">{$priceHtml}</div>
            {$starsHtml}
        </div>
    </div>
HTML;
}
