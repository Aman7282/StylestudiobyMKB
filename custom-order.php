<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDB();

$categories = getCategories();
$catalogProducts = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' ORDER BY p.title ASC")->fetchAll();

$preProductId = (int)($_GET['product_id'] ?? 0);
$preCategory = trim($_GET['category'] ?? '');
$preProduct = null;
foreach ($catalogProducts as $cp) {
    if ((int)$cp['id'] === $preProductId) {
        $preProduct = $cp;
        if ($preCategory === '') $preCategory = $cp['category_name'] ?? '';
        break;
    }
}

$submittedOrder = null;
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_custom_order'])) {
    if (!verifyCsrf()) {
        $errorMsg = 'Security token expired. Please refresh and submit again.';
    } else {
        $custName = trim($_POST['customer_name'] ?? '');
        $custPhone = trim($_POST['customer_phone'] ?? '');
        $custCity = trim($_POST['customer_city'] ?? '');

        if ($custName === '' || $custPhone === '' || $custCity === '') {
            $errorMsg = 'Please fill in your Full Name, WhatsApp/Phone Number, and City.';
        } else {
            $prodId = !empty($_POST['product_id']) ? (int)$_POST['product_id'] : null;
            $prodTitle = '';
            $refImg = sanitizeLocalAssetPath($_POST['reference_image'] ?? '') ?: '';
            if ($prodId) {
                foreach ($catalogProducts as $cp) {
                    if ((int)$cp['id'] === $prodId) {
                        $prodTitle = $cp['title'];
                        if ($refImg === '') $refImg = $cp['main_image'];
                        break;
                    }
                }
            }
            if (!empty($_FILES['reference_image_file']['tmp_name'])) {
                $up = handleImageUpload($_FILES['reference_image_file'], 'custom-orders');
                if ($up) $refImg = $up;
            }

            $nextId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1001 FROM custom_orders")->fetchColumn();
            $refNo = 'MKB-CUST-' . $nextId;

            $stmt = $pdo->prepare("INSERT INTO custom_orders (
                reference_number, product_id, product_title, category_name, customer_name, customer_email,
                customer_phone, customer_city, customer_address, base_size, shoulder, arm_hole, chest, waist,
                sleeves, hip, daman, shirt_length, belt_lastic, fly, thigh, bottom, trouser_length, lastic_style,
                fabric_preference, color_preference, event_date, budget_range, customization_notes, reference_image
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([
                $refNo, $prodId, $prodTitle, trim($_POST['category_name'] ?? 'Formals (Made to Order)'),
                $custName, trim($_POST['customer_email'] ?? ''), $custPhone, $custCity, trim($_POST['customer_address'] ?? ''),
                trim($_POST['base_size'] ?? 'Custom'), trim($_POST['shoulder'] ?? ''), trim($_POST['arm_hole'] ?? ''),
                trim($_POST['chest'] ?? ''), trim($_POST['waist'] ?? ''), trim($_POST['sleeves'] ?? ''),
                trim($_POST['hip'] ?? ''), trim($_POST['daman'] ?? ''), trim($_POST['shirt_length'] ?? ''),
                trim($_POST['belt_lastic'] ?? ''), trim($_POST['fly'] ?? ''), trim($_POST['thigh'] ?? ''),
                trim($_POST['bottom'] ?? ''), trim($_POST['trouser_length'] ?? ''), trim($_POST['lastic_style'] ?? 'Half'),
                trim($_POST['fabric_preference'] ?? ''), trim($_POST['color_preference'] ?? ''),
                trim($_POST['event_date'] ?? ''), trim($_POST['budget_range'] ?? ''),
                trim($_POST['customization_notes'] ?? ''), $refImg
            ]);

            $newId = (int)$pdo->lastInsertId();
            $st2 = $pdo->prepare("SELECT * FROM custom_orders WHERE id = ?");
            $st2->execute([$newId]);
            $submittedOrder = $st2->fetch();
        }
    }
}

$pageTitle = $submittedOrder ? 'Custom Order Submitted — ' . $submittedOrder['reference_number'] : 'Customize Your Order';
$pageMetaTitle = 'Customize Order & Bespoke Pakistani Tailoring | StyleStudioByMKB';
$pageDescription = 'Order custom-stitched Pakistani formals, bridal couture, kaftans, sarees & pret in your exact Shirt and Trouser inches. Upload inspiration photos & ship worldwide with StyleStudioByMKB.';
$pageKeywords = 'custom Pakistani dress stitching, bespoke tailoring Pakistan, made to measure Pakistani formals, custom bridal couture, StyleStudioByMKB custom order';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'stylestudiobymkb.com';
$baseOrigin = $scheme . '://' . $host . (BASE_URL ? rtrim(BASE_URL, '/') : '');
$pageSchemas = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'HowTo',
        'name' => 'How to Place a Custom-Tailored Pakistani Outfit Order at StyleStudioByMKB',
        'description' => 'Three simple steps to order bespoke stitched Pakistani formals, bridal couture, or pret in your exact inch measurements.',
        'step' => [
            ['@type' => 'HowToStep', 'position' => 1, 'name' => 'Choose Category or Upload Inspiration', 'text' => 'Select your desired category (Formals, Bridal Couture, Pret, Kaftans, Sarees, Replicas) and optionally upload a design inspiration photo.'],
            ['@type' => 'HowToStep', 'position' => 2, 'name' => 'Enter Exact Shirt & Trouser Inches', 'text' => 'Pre-fill from S–XXL or enter exact measurements in inches for Shoulder, Chest, Waist, Sleeves, Hip, Daman, and Trouser Length.'],
            ['@type' => 'HowToStep', 'position' => 3, 'name' => 'Confirm on Official Boutique WhatsApp', 'text' => 'Receive a custom reference number (MKB-CUST-xxxx) and confirm fabric, shade, and worldwide dispatch directly on WhatsApp (+92 325 4724620).']
        ]
    ],
    [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseOrigin . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Customize Order', 'item' => $baseOrigin . '/custom-order.php']
        ]
    ]
];
require_once __DIR__ . '/includes/header.php';
?>

<section class="aoud-page-header">
    <div class="aoud-container">
        <div class="aoud-breadcrumb"><a href="<?php echo assetUrl('index.php'); ?>">Home</a><span>/</span><span>Customize Order</span></div>
        <h1 class="aoud-page-title">Bespoke &amp; Custom Order Studio</h1>
        <p class="aoud-page-subtitle">Tailor any Formals, Bridal Couture, Saree, Kaftan, Pret, or custom inspiration to your exact inches.</p>
    </div>
</section>

<section class="aoud-section">
    <div class="aoud-container">
        <?php if ($submittedOrder):
            $waList = getBoutiqueWhatsAppContacts();
            $primaryWa = $waList[0]['intl'] ?? '923254724620';
            $waSum = "Assalam-o-Alaikum StyleStudioByMKB! I submitted Custom Order #" . $submittedOrder['reference_number'] . " (" . $submittedOrder['category_name'] . "). Shirt: Shoulder " . $submittedOrder['shoulder'] . "\", Chest " . $submittedOrder['chest'] . "\", Waist " . $submittedOrder['waist'] . "\", Sleeves " . $submittedOrder['sleeves'] . "\". Trouser: Belt " . $submittedOrder['belt_lastic'] . "\", Length " . $submittedOrder['trouser_length'] . "\".";
        ?>
            <div class="aoud-order-confirmation-card">
                <img src="<?php echo assetUrl('assets/images/logo.png'); ?>" alt="Style Studio by MKB" class="mkb-receipt-logo">
                <div class="confirm-icon"><i class="las la-cut"></i></div>
                <h2>Thank You, <?php echo htmlspecialchars($submittedOrder['customer_name']); ?>!</h2>
                <p>Your bespoke request <strong><?php echo htmlspecialchars($submittedOrder['reference_number']); ?></strong> has been saved in our StyleStudioByMKB Atelier.</p>
                <div class="confirm-meta-grid">
                    <div><span>Reference #</span><strong><?php echo htmlspecialchars($submittedOrder['reference_number']); ?></strong></div>
                    <div><span>Category</span><strong><?php echo htmlspecialchars($submittedOrder['category_name']); ?></strong></div>
                    <div><span>Status</span><strong><?php echo htmlspecialchars($submittedOrder['status']); ?></strong></div>
                    <div><span>City</span><strong><?php echo htmlspecialchars($submittedOrder['customer_city']); ?></strong></div>
                </div>
                <div class="confirm-details-box">
                    <h4>Shirt Measurements (Inches)</h4>
                    <p>Shoulder: <strong><?php echo htmlspecialchars($submittedOrder['shoulder'] ?: '—'); ?></strong> &bull; Arm Hole: <strong><?php echo htmlspecialchars($submittedOrder['arm_hole'] ?: '—'); ?></strong> &bull; Chest: <strong><?php echo htmlspecialchars($submittedOrder['chest'] ?: '—'); ?></strong> &bull; Waist: <strong><?php echo htmlspecialchars($submittedOrder['waist'] ?: '—'); ?></strong> &bull; Sleeves: <strong><?php echo htmlspecialchars($submittedOrder['sleeves'] ?: '—'); ?></strong> &bull; Hip: <strong><?php echo htmlspecialchars($submittedOrder['hip'] ?: '—'); ?></strong> &bull; Daman: <strong><?php echo htmlspecialchars($submittedOrder['daman'] ?: '—'); ?></strong></p>
                    <h4>Trouser Measurements (Inches)</h4>
                    <p>Belt: <strong><?php echo htmlspecialchars($submittedOrder['belt_lastic'] ?: '—'); ?></strong> &bull; Fly: <strong><?php echo htmlspecialchars($submittedOrder['fly'] ?: '—'); ?></strong> &bull; Thigh: <strong><?php echo htmlspecialchars($submittedOrder['thigh'] ?: '—'); ?></strong> &bull; Bottom: <strong><?php echo htmlspecialchars($submittedOrder['bottom'] ?: '—'); ?></strong> &bull; Length: <strong><?php echo htmlspecialchars($submittedOrder['trouser_length'] ?: '—'); ?></strong> &bull; Lastic: <strong><?php echo htmlspecialchars($submittedOrder['lastic_style']); ?></strong></p>
                </div>
                <div class="confirm-actions">
                    <a href="https://wa.me/<?php echo htmlspecialchars($primaryWa); ?>?text=<?php echo rawurlencode($waSum); ?>" target="_blank" rel="noopener" class="aoud-btn mkb-btn-wa"><i class="lab la-whatsapp"></i> Send Measurements on WhatsApp</a>
                    <a href="<?php echo assetUrl('track-order.php?order=' . urlencode($submittedOrder['reference_number'])); ?>" class="aoud-btn aoud-btn-black">Track Custom Order</a>
                    <button type="button" onclick="window.print()" class="aoud-btn aoud-btn-outline"><i class="las la-print"></i> Print Slip</button>
                </div>
            </div>
        <?php else: ?>
            <?php if ($errorMsg): ?><div class="aoud-alert-error"><?php echo htmlspecialchars($errorMsg); ?></div><?php endif; ?>
            <div class="mkb-co-steps-bar" aria-label="Custom Order Steps">
                <div class="mkb-co-step-pill"><span class="step-badge">1</span><div><strong>Design &amp; Fabric</strong><small>Pick outfit style or upload inspiration</small></div></div>
                <div class="mkb-co-step-pill"><span class="step-badge">2</span><div><strong>Visual Fit &amp; Inches</strong><small>Auto-fill S–XXL or see diagram guide</small></div></div>
                <div class="mkb-co-step-pill"><span class="step-badge">3</span><div><strong>Confirm &amp; Tailoring</strong><small>Review live summary &amp; submit</small></div></div>
            </div>
            <div class="mkb-custom-order-layout">
                <form method="POST" action="<?php echo assetUrl('custom-order.php'); ?>" enctype="multipart/form-data" class="mkb-custom-form-card" id="mkbCustomOrderForm">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="submit_custom_order" value="1">
                    <div class="mkb-form-section">
                        <div class="mkb-step-heading"><span class="mkb-step-num">1</span><div><h3>Outfit Category &amp; Design Inspiration</h3><p>Select a Shop MKB category, pick an existing design, or upload your own inspiration photo.</p></div></div>
                        <div class="aoud-form-row">
                            <div class="aoud-form-group">
                                <label>Category *</label>
                                <select name="category_name" id="coCategorySelect" required>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat['name']); ?>" <?php echo ($preCategory ?: 'Formals (Made to Order)') === $cat['name'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="aoud-form-group">
                                <label>Existing Catalog Design (Optional)</label>
                                <select name="product_id" id="coProductSelect">
                                    <option value="" data-image="" data-fabric="" data-color="">— Fully Custom / Own Design —</option>
                                    <?php foreach ($catalogProducts as $cp): ?>
                                        <option value="<?php echo (int)$cp['id']; ?>" data-image="<?php echo htmlspecialchars(assetUrl($cp['main_image'])); ?>" data-fabric="<?php echo htmlspecialchars($cp['fabric'] ?? ''); ?>" data-color="<?php echo htmlspecialchars($cp['color'] ?? ''); ?>" <?php echo $preProductId === (int)$cp['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cp['title'] . ' (' . $cp['sku'] . ')'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="aoud-form-row">
                            <div class="aoud-form-group">
                                <label>Fabric Preference</label>
                                <input type="text" name="fabric_preference" id="coFabricInput" placeholder="e.g. Pure Organza, Raw Silk, Velvet" value="<?php echo htmlspecialchars($preProduct['fabric'] ?? ''); ?>">
                                <div class="mkb-chip-row">
                                    <?php foreach (['Pure Raw Silk', 'Micro Velvet', 'Tissue Organza', 'Crinkle Chiffon'] as $fc): ?>
                                        <button type="button" class="mkb-quick-chip js-chip-fill" data-target="coFabricInput" data-val="<?php echo $fc; ?>"><?php echo $fc; ?></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="aoud-form-group">
                                <label>Color Preference</label>
                                <input type="text" name="color_preference" id="coColorInput" placeholder="e.g. Midnight Navy, Deep Emerald, Ivory" value="<?php echo htmlspecialchars($preProduct['color'] ?? ''); ?>">
                                <div class="mkb-chip-row">
                                    <?php foreach (['Midnight Navy', 'Deep Crimson', 'Ivory Pearl', 'Emerald Teal'] as $cc): ?>
                                        <button type="button" class="mkb-quick-chip js-chip-fill" data-target="coColorInput" data-val="<?php echo $cc; ?>"><?php echo $cc; ?></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <div class="aoud-form-row">
                            <div class="aoud-form-group"><label>Target Event / Delivery Date</label><input type="date" name="event_date"></div>
                            <div class="aoud-form-group">
                                <label>Estimated Budget Range (PKR)</label>
                                <select name="budget_range">
                                    <option value="">Select Budget Range (Optional)</option>
                                    <option value="PKR 15,000 - 30,000">PKR 15,000 - 30,000</option>
                                    <option value="PKR 30,000 - 60,000">PKR 30,000 - 60,000</option>
                                    <option value="PKR 60,000 - 120,000">PKR 60,000 - 120,000</option>
                                    <option value="PKR 120,000+ (Bridal Couture)">PKR 120,000+ (Bridal Couture)</option>
                                </select>
                            </div>
                        </div>
                        <div class="aoud-form-group">
                            <label>Upload Reference / Inspiration Photo (Optional)</label>
                            <div class="mkb-co-upload-zone">
                                <div class="mkb-co-upload-thumb" id="coUploadThumb"><i class="las la-image"></i></div>
                                <div class="mkb-co-upload-meta">
                                    <input type="file" name="reference_image_file" id="coFileInput" accept="image/*" class="mkb-file-input">
                                    <small>Instant preview updates in the sidebar — share any outfit photo, neck style, or color sample.</small>
                                </div>
                            </div>
                            <?php if ($preProduct): ?><input type="hidden" name="reference_image" value="<?php echo htmlspecialchars($preProduct['main_image']); ?>"><?php endif; ?>
                        </div>
                    </div>

                    <div class="mkb-form-section">
                        <div class="mkb-step-heading"><span class="mkb-step-num">2</span><div><h3>Visual Fit Guide &amp; Measurements (Inches)</h3><p>Tap a standard size to pre-fill every inch, or tap any box below to see where to measure on the diagram.</p></div></div>
                        <div class="mkb-prefill-bar">
                            <span>Quick Pre-Fill from Official Chart:</span>
                            <div class="mkb-prefill-btns">
                                <button type="button" class="mkb-prefill-pill js-prefill-size" data-size="Small">Small</button>
                                <button type="button" class="mkb-prefill-pill js-prefill-size" data-size="Medium">Medium</button>
                                <button type="button" class="mkb-prefill-pill js-prefill-size" data-size="Large">Large</button>
                                <button type="button" class="mkb-prefill-pill js-prefill-size" data-size="XL">XL</button>
                                <button type="button" class="mkb-prefill-pill js-prefill-size" data-size="XXL">XXL</button>
                                <button type="button" class="mkb-prefill-pill outline js-open-size-chart"><i class="las la-ruler"></i> Full Inch Table</button>
                            </div>
                            <input type="hidden" name="base_size" id="coBaseSize" value="Custom">
                        </div>

                        <!-- Interactive Visual Shirt & Trouser Diagram -->
                        <div class="mkb-co-diagram-card">
                            <div class="mkb-co-diagram-head">
                                <strong><i class="las la-ruler-combined"></i> Visual Fit Guide (Inches)</strong>
                                <span class="mkb-co-active-tip" id="coActiveTip">Click any measurement field below to highlight its exact position.</span>
                            </div>
                            <div class="mkb-co-diagram-grid">
                                <div class="mkb-co-svg-box">
                                    <h5>Shirt / Kameez</h5>
                                    <svg viewBox="0 0 220 220" class="mkb-co-svg" aria-label="Shirt Measurement Diagram">
                                        <path d="M72,22 L148,22 L198,86 L176,102 L152,66 L152,202 L68,202 L68,66 L44,102 L22,86 Z" fill="#fbfaf8" stroke="#161616" stroke-width="2" stroke-linejoin="round"/>
                                        <path d="M92,22 Q110,40 128,22" fill="none" stroke="#161616" stroke-width="1.6"/>
                                        <line x1="72" y1="22" x2="148" y2="22" class="mkb-svg-guide" data-part="shoulder"/>
                                        <text x="110" y="14" text-anchor="middle" class="mkb-svg-label" data-part="shoulder" id="svgValShoulder">Shoulder</text>
                                        <line x1="68" y1="68" x2="152" y2="68" class="mkb-svg-guide" data-part="chest"/>
                                        <text x="110" y="63" text-anchor="middle" class="mkb-svg-label" data-part="chest" id="svgValChest">Chest</text>
                                        <line x1="70" y1="106" x2="150" y2="106" class="mkb-svg-guide" data-part="waist"/>
                                        <text x="110" y="101" text-anchor="middle" class="mkb-svg-label" data-part="waist" id="svgValWaist">Waist</text>
                                        <line x1="68" y1="146" x2="152" y2="146" class="mkb-svg-guide" data-part="hip"/>
                                        <text x="110" y="141" text-anchor="middle" class="mkb-svg-label" data-part="hip" id="svgValHip">Hip</text>
                                        <line x1="68" y1="196" x2="152" y2="196" class="mkb-svg-guide" data-part="daman"/>
                                        <text x="110" y="214" text-anchor="middle" class="mkb-svg-label" data-part="daman" id="svgValDaman">Daman</text>
                                        <line x1="154" y1="26" x2="194" y2="82" class="mkb-svg-guide" data-part="sleeves"/>
                                        <text x="216" y="36" text-anchor="end" class="mkb-svg-label" data-part="sleeves" id="svgValSleeves">Sleeves</text>
                                        <path d="M68,26 Q56,48 68,66" fill="none" class="mkb-svg-guide" data-part="arm_hole"/>
                                        <line x1="56" y1="22" x2="56" y2="202" class="mkb-svg-guide" data-part="shirt_length"/>
                                    </svg>
                                </div>
                                <div class="mkb-co-svg-box">
                                    <h5>Trouser / Bottom</h5>
                                    <svg viewBox="0 0 220 220" class="mkb-co-svg" aria-label="Trouser Measurement Diagram">
                                        <path d="M72,22 L148,22 L158,202 L122,202 L110,92 L98,202 L62,202 Z" fill="#fbfaf8" stroke="#161616" stroke-width="2" stroke-linejoin="round"/>
                                        <line x1="72" y1="22" x2="148" y2="22" class="mkb-svg-guide" data-part="belt_lastic"/>
                                        <text x="110" y="14" text-anchor="middle" class="mkb-svg-label" data-part="belt_lastic" id="svgValBelt">Belt (Lastic)</text>
                                        <line x1="110" y1="22" x2="110" y2="90" class="mkb-svg-guide" data-part="fly"/>
                                        <text x="110" y="56" text-anchor="middle" class="mkb-svg-label" data-part="fly">Fly</text>
                                        <line x1="67" y1="106" x2="103" y2="106" class="mkb-svg-guide" data-part="thigh"/>
                                        <text x="85" y="120" text-anchor="middle" class="mkb-svg-label" data-part="thigh">Thigh</text>
                                        <line x1="62" y1="196" x2="98" y2="196" class="mkb-svg-guide" data-part="bottom"/>
                                        <text x="80" y="214" text-anchor="middle" class="mkb-svg-label" data-part="bottom">Bottom</text>
                                        <line x1="168" y1="22" x2="168" y2="202" class="mkb-svg-guide" data-part="trouser_length"/>
                                        <text x="190" y="114" text-anchor="middle" class="mkb-svg-label" data-part="trouser_length" id="svgValTrLen">Len</text>
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <h4 class="mkb-measure-subhead">1. Shirt Measurements (Inches)</h4>
                        <div class="mkb-measure-inputs-grid">
                            <div class="aoud-form-group"><label>Shoulder</label><input type="text" name="shoulder" id="coShoulder" data-measure="shoulder" placeholder="e.g. 15"></div>
                            <div class="aoud-form-group"><label>Arm Hole</label><input type="text" name="arm_hole" id="coArmHole" data-measure="arm_hole" placeholder="e.g. 10"></div>
                            <div class="aoud-form-group"><label>Chest</label><input type="text" name="chest" id="coChest" data-measure="chest" placeholder="e.g. 21"></div>
                            <div class="aoud-form-group"><label>Waist</label><input type="text" name="waist" id="coWaist" data-measure="waist" placeholder="e.g. 20"></div>
                            <div class="aoud-form-group"><label>Sleeves</label><input type="text" name="sleeves" id="coSleeves" data-measure="sleeves" placeholder="e.g. 20"></div>
                            <div class="aoud-form-group"><label>Hip</label><input type="text" name="hip" id="coHip" data-measure="hip" placeholder="e.g. 23"></div>
                            <div class="aoud-form-group"><label>Daman</label><input type="text" name="daman" id="coDaman" data-measure="daman" placeholder="e.g. 25"></div>
                            <div class="aoud-form-group"><label>Shirt Length</label><input type="text" name="shirt_length" id="coShirtLength" data-measure="shirt_length" placeholder="e.g. 46"></div>
                        </div>

                        <h4 class="mkb-measure-subhead">2. Trouser / Bottom Measurements (Inches)</h4>
                        <div class="mkb-measure-inputs-grid">
                            <div class="aoud-form-group"><label>Belt (Lastic)</label><input type="text" name="belt_lastic" id="coBelt" data-measure="belt_lastic" placeholder="e.g. 24"></div>
                            <div class="aoud-form-group"><label>Fly</label><input type="text" name="fly" id="coFly" data-measure="fly" placeholder="e.g. 14"></div>
                            <div class="aoud-form-group"><label>Thigh</label><input type="text" name="thigh" id="coThigh" data-measure="thigh" placeholder="e.g. 12"></div>
                            <div class="aoud-form-group"><label>Bottom</label><input type="text" name="bottom" id="coBottom" data-measure="bottom" placeholder="e.g. 6.5"></div>
                            <div class="aoud-form-group"><label>Length</label><input type="text" name="trouser_length" id="coTrLength" data-measure="trouser_length" placeholder="e.g. 39"></div>
                            <div class="aoud-form-group"><label>Lastic Style</label><select name="lastic_style" id="coLasticStyle"><option value="Half">Half</option><option value="Full">Full</option><option value="Drawstring / Belt">Drawstring / Belt</option></select></div>
                        </div>

                        <div class="aoud-form-group"><label>Embroidery, Neckline &amp; Tailoring Notes</label><textarea name="customization_notes" rows="3" placeholder="Any special stitching, lining, sleeve, or dupatta requests..."></textarea></div>
                    </div>

                    <div class="mkb-form-section">
                        <div class="mkb-step-heading"><span class="mkb-step-num">3</span><div><h3>Your Contact &amp; Delivery Details</h3><p>Our team will review and confirm quote &amp; worldwide dispatch timeline via WhatsApp.</p></div></div>
                        <div class="aoud-form-row">
                            <div class="aoud-form-group"><label>Full Name *</label><input type="text" name="customer_name" required placeholder="Your full name"></div>
                            <div class="aoud-form-group"><label>WhatsApp / Phone Number *</label><input type="tel" name="customer_phone" required placeholder="e.g. +92 325 4724620"></div>
                        </div>
                        <div class="aoud-form-row">
                            <div class="aoud-form-group"><label>City &amp; Country *</label><input type="text" name="customer_city" required placeholder="Lahore, London, Dubai, New York..."></div>
                            <div class="aoud-form-group"><label>Email (Optional)</label><input type="email" name="customer_email" placeholder="you@example.com"></div>
                        </div>
                        <div class="aoud-form-group"><label>Delivery Address</label><input type="text" name="customer_address" placeholder="House #, Street, Area"></div>
                        <button type="submit" class="aoud-btn aoud-btn-black aoud-btn-full"><i class="las la-check-circle"></i> Submit Bespoke Custom Order Request</button>
                    </div>
                </form>

                <aside class="mkb-custom-sidebar">
                    <div class="mkb-co-summary-card">
                        <div class="mkb-co-summary-head">
                            <h4>Your Bespoke Preview</h4>
                            <span class="mkb-co-live-badge" id="sumSizeVal">Custom</span>
                        </div>
                        <div class="mkb-co-summary-preview" id="coSummaryPreview"></div>
                        <div class="mkb-co-summary-rows">
                            <div class="mkb-co-summary-row"><span>Category</span><strong id="sumCatVal">Formals (Made to Order)</strong></div>
                            <div class="mkb-co-summary-row"><span>Fabric</span><strong id="sumFabricVal">Atelier Selection</strong></div>
                            <div class="mkb-co-summary-row"><span>Shade</span><strong id="sumColorVal">Custom / As Pictured</strong></div>
                            <div class="mkb-co-summary-row"><span>Inches</span><strong id="sumQuickMeasures">Tap S–XXL or enter inches</strong></div>
                        </div>
                    </div>
                    <div class="mkb-sidebar-card"><?php echo renderWhatsAppCards(); ?></div>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
