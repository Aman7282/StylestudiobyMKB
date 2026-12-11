<?php
require_once __DIR__ . '/../config/db.php';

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
    $pdo = getDB();
    return $pdo->query("SELECT c.*, (
        SELECT COUNT(*) FROM products p
        WHERE p.status = 'active' AND (p.category_id = c.id OR (c.slug = 'new-arrivals' AND p.is_new_arrival = 1))
    ) AS product_count FROM categories c ORDER BY c.sort_order ASC, c.id ASC")->fetchAll();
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
    if (!isAdminLoggedIn()) {
        header('Location: ' . assetUrl('admin/login.php'));
        exit;
    }
}

function handleImageUpload(array $file, string $subFolder = 'products'): ?string {
    if (empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) return null;
    $targetDir = BASE_PATH . '/uploads/' . $subFolder;
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
    $filename = uniqid('mkb_', true) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $targetDir . '/' . $filename)) {
        return 'uploads/' . $subFolder . '/' . $filename;
    }
    return null;
}

function handleVideoUpload(array $file, string $subFolder = 'videos'): ?string {
    if (empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['mp4', 'webm', 'mov', 'm4v', 'ogg'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) return null;
    $targetDir = BASE_PATH . '/uploads/' . $subFolder;
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
    $filename = uniqid('mkb_vid_', true) . '.' . $ext;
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
    $img = htmlspecialchars(assetUrl($product['main_image']));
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
         data-formatted-price="{$priceAttr}" data-image="{$img}" data-url="{$url}"
         data-sku="{$sku}" data-sizes="{$sizes}" data-fabric="{$fabric}" data-desc="{$shortDesc}">
        <div class="aoud-product-thumb">
            {$badgeHtml}
            {$videoPill}
            <a href="{$url}" class="aoud-thumb-link"><img src="{$img}" alt="{$title}" loading="lazy"></a>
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
