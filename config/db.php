<?php
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('BASE_PATH', dirname(__DIR__));

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$scriptDir = preg_replace('#/(admin|api|includes|config)$#', '', $scriptDir);
$baseUrl = rtrim($scriptDir, '/');
define('BASE_URL', $baseUrl === '' ? '' : $baseUrl);

function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $credsFile = __DIR__ . '/db-credentials.php';
    $creds = file_exists($credsFile) ? require $credsFile : [];
    $dbHost = $creds['host'] ?? '127.0.0.1';
    $dbName = $creds['name'] ?? 'stylestudiobymkb';
    $dbUser = $creds['user'] ?? 'root';
    $dbPass = $creds['pass'] ?? '';

    try {
        if ($dbUser === 'root') {
            $pdo = new PDO("mysql:host=$dbHost;charset=utf8mb4", $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$dbName`");
        } else {
            // Hostinger / Shared hosting: connect directly to pre-created MySQL database
            $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }
        $schemaReady = false;
        try {
            $schemaReady = ($pdo->query("SELECT setting_value FROM settings WHERE setting_key = '_schema_v'")->fetchColumn() === '8');
        } catch (Exception $e) {
            $schemaReady = false;
        }
        if (!$schemaReady) {
            initSchema($pdo, 'mysql');
            $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES ('_schema_v', '8')")->execute();
        }
    } catch (Exception $e) {
        $sqlitePath = BASE_PATH . '/config/stylestudiobymkb.sqlite';
        $pdo = new PDO("sqlite:" . $sqlitePath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $schemaReady = false;
        try {
            $schemaReady = ($pdo->query("SELECT setting_value FROM settings WHERE setting_key = '_schema_v'")->fetchColumn() === '8');
        } catch (Exception $e2) {
            $schemaReady = false;
        }
        if (!$schemaReady) {
            initSchema($pdo, 'sqlite');
            $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES ('_schema_v', '8')")->execute();
        }
    }

    return $pdo;
}

function initSchema(PDO $pdo, string $driver): void {
    $autoInc = $driver === 'mysql' ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $textType = $driver === 'mysql' ? 'LONGTEXT' : 'TEXT';

    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id $autoInc,
        username VARCHAR(100) NOT NULL UNIQUE,
        email VARCHAR(150) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        full_name VARCHAR(150) DEFAULT 'StyleStudioByMKB Admin',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id $autoInc,
        name VARCHAR(150) NOT NULL,
        slug VARCHAR(150) NOT NULL UNIQUE,
        subtitle VARCHAR(255) DEFAULT '',
        button_text VARCHAR(100) DEFAULT 'Shop Now',
        image VARCHAR(255) DEFAULT '',
        is_featured TINYINT(1) DEFAULT 0,
        is_made_to_order TINYINT(1) DEFAULT 0,
        show_on_home TINYINT(1) DEFAULT 1,
        sort_order INT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id $autoInc,
        title VARCHAR(255) NOT NULL,
        slug VARCHAR(255) NOT NULL,
        sku VARCHAR(100) DEFAULT '',
        category_id INT DEFAULT NULL,
        price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        sale_price DECIMAL(12,2) DEFAULT NULL,
        stock INT NOT NULL DEFAULT 15,
        sizes VARCHAR(255) DEFAULT 'Small,Medium,Large,XL,XXL',
        fabric VARCHAR(255) DEFAULT 'Pure Organza & Raw Silk',
        color VARCHAR(100) DEFAULT '',
        short_description $textType,
        description $textType,
        main_image VARCHAR(255) NOT NULL,
        gallery_images $textType,
        faqs_json $textType,
        is_best_seller TINYINT(1) DEFAULT 0,
        is_new_arrival TINYINT(1) DEFAULT 1,
        is_sale TINYINT(1) DEFAULT 0,
        is_made_to_order TINYINT(1) DEFAULT 0,
        allow_custom_size TINYINT(1) DEFAULT 1,
        rating TINYINT DEFAULT 5,
        status VARCHAR(30) DEFAULT 'active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id $autoInc,
        order_number VARCHAR(50) NOT NULL UNIQUE,
        customer_name VARCHAR(150) NOT NULL,
        customer_email VARCHAR(150) DEFAULT '',
        customer_phone VARCHAR(60) NOT NULL,
        customer_address $textType NOT NULL,
        customer_city VARCHAR(100) NOT NULL,
        customer_postal VARCHAR(40) DEFAULT '',
        payment_method VARCHAR(60) DEFAULT 'Cash on Delivery (COD)',
        subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        shipping_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        order_status VARCHAR(50) DEFAULT 'Pending',
        payment_status VARCHAR(50) DEFAULT 'Unpaid',
        customer_notes $textType,
        admin_notes $textType,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id $autoInc,
        order_id INT NOT NULL,
        product_id INT DEFAULT NULL,
        product_title VARCHAR(255) NOT NULL,
        product_sku VARCHAR(100) DEFAULT '',
        product_image VARCHAR(255) DEFAULT '',
        size VARCHAR(50) DEFAULT 'Medium',
        custom_measurements $textType,
        price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        quantity INT NOT NULL DEFAULT 1,
        line_total DECIMAL(12,2) NOT NULL DEFAULT 0.00
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS custom_orders (
        id $autoInc,
        reference_number VARCHAR(50) NOT NULL UNIQUE,
        product_id INT DEFAULT NULL,
        product_title VARCHAR(255) DEFAULT '',
        category_name VARCHAR(150) NOT NULL,
        customer_name VARCHAR(150) NOT NULL,
        customer_email VARCHAR(150) DEFAULT '',
        customer_phone VARCHAR(60) NOT NULL,
        customer_city VARCHAR(100) NOT NULL,
        customer_address $textType,
        base_size VARCHAR(30) DEFAULT 'Custom',
        shoulder VARCHAR(20) DEFAULT '',
        arm_hole VARCHAR(20) DEFAULT '',
        chest VARCHAR(20) DEFAULT '',
        waist VARCHAR(20) DEFAULT '',
        sleeves VARCHAR(20) DEFAULT '',
        hip VARCHAR(20) DEFAULT '',
        daman VARCHAR(20) DEFAULT '',
        shirt_length VARCHAR(20) DEFAULT '',
        belt_lastic VARCHAR(20) DEFAULT '',
        fly VARCHAR(20) DEFAULT '',
        thigh VARCHAR(20) DEFAULT '',
        bottom VARCHAR(20) DEFAULT '',
        trouser_length VARCHAR(20) DEFAULT '',
        lastic_style VARCHAR(30) DEFAULT 'Half',
        fabric_preference VARCHAR(150) DEFAULT '',
        color_preference VARCHAR(100) DEFAULT '',
        event_date VARCHAR(50) DEFAULT '',
        budget_range VARCHAR(100) DEFAULT '',
        customization_notes $textType,
        reference_image VARCHAR(255) DEFAULT '',
        quoted_price DECIMAL(12,2) DEFAULT NULL,
        status VARCHAR(50) DEFAULT 'Pending Review',
        admin_notes $textType,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value $textType
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS subscribers (
        id $autoInc,
        email VARCHAR(180) NOT NULL UNIQUE,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS product_reviews (
        id $autoInc,
        product_id INT NOT NULL,
        reviewer_name VARCHAR(120) NOT NULL,
        reviewer_city VARCHAR(100) DEFAULT '',
        rating TINYINT NOT NULL DEFAULT 5,
        review_title VARCHAR(200) DEFAULT '',
        review_text $textType NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id $autoInc,
        ip_address VARCHAR(64) NOT NULL,
        attempted_at INT NOT NULL
    )");

    // Safe migration for existing databases: ensure products.faqs_json, products.video_url & categories.show_on_home exist
    try {
        $pdo->exec("ALTER TABLE products ADD COLUMN faqs_json $textType");
    } catch (Exception $e) {}
    try {
        $pdo->exec("ALTER TABLE products ADD COLUMN video_url VARCHAR(255) DEFAULT ''");
    } catch (Exception $e) {}
    try {
        $pdo->exec("ALTER TABLE categories ADD COLUMN show_on_home TINYINT(1) DEFAULT 1");
    } catch (Exception $e) {}

    seedInitialData($pdo);
}

function seedInitialData(PDO $pdo): void {
    if ((int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn() === 0) {
        $stmt = $pdo->prepare("INSERT INTO admins (username, email, password_hash, full_name) VALUES (?, ?, ?, ?)");
        $stmt->execute(['admin', 'moomanakhanbaloch@stylestudiobymkb.com', password_hash('admin123', PASSWORD_DEFAULT), 'StyleStudioByMKB Admin']);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM settings")->fetchColumn() === 0) {
        $defaults = [
            'site_name' => 'StyleStudioByMKB',
            'site_tagline' => 'Bespoke Couture. Effortless Pret. Tailored To Perfection.',
            'currency_symbol' => '₨',
            'email' => 'moomanakhanbaloch@stylestudiobymkb.com',
            'phone' => '+92 325 4724620',
            'whatsapp_1' => '+92 325 4724620',
            'whatsapp_1_label' => 'StyleStudioByMKB Official WhatsApp Concierge',
            'address' => 'StyleStudioByMKB Atelier, Lahore, Pakistan',
            'hero_title' => 'Bold Luxury. Effortless Feminine Grace.',
            'hero_subtitle' => 'Discover signature Ready-to-Ship Pret, festive Made-to-Order Formals, Regal Bridal Couture, Kaftans, Sarees & bespoke tailoring by StyleStudioByMKB.',
            'hero_banner' => 'uploads/banners/mkb-hero.jpg',
            'story_title' => 'Handcrafted Silhouettes. Tailored To Your Exact Fit.',
            'story_subtitle' => 'From vibrant festive ghararas and jewel-toned velvets to fluid kaftans and sarees, every StyleStudioByMKB piece is stitched with love and available in custom measurements.',
            'story_image' => 'uploads/products/mkb-formal-lilac-1.jpg',
            'shipping_fee' => '0',
            'announcement_text' => 'WORLDWIDE SHIPPING AVAILABLE • CUSTOM TAILORING & WHATSAPP ASSISTANCE: +92 325 4724620',
            'cat_section_eyebrow' => 'CURATED ATELIER EDITS',
            'cat_section_title' => 'Shop By Category',
            'cat_section_subtitle' => 'From Ready-to-Ship Pret & Festive Wear to Made-to-Order Formals, Casuals, Kaftans & Bridal Couture.',
            'cat_section_layout' => 'mosaic',
            'cat_hide_empty' => '0',
            'cat_featured_only' => '0'
        ];
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($defaults as $k => $v) {
            $stmt->execute([$k, $v]);
        }
    }

    // Ensure dynamic Shop By Category settings exist even on upgraded databases
    $catSectionDefaults = [
        'cat_section_eyebrow' => 'CURATED ATELIER EDITS',
        'cat_section_title' => 'Shop By Category',
        'cat_section_subtitle' => 'From Ready-to-Ship Pret & Festive Wear to Made-to-Order Formals, Casuals, Kaftans & Bridal Couture.',
        'cat_section_layout' => 'mosaic',
        'cat_hide_empty' => '0',
        'cat_featured_only' => '0'
    ];
    $catOptStmt = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($catSectionDefaults as $k => $v) {
        $catOptStmt->execute([$k, $v]);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn() === 0) {
        $cats = [
            ['New Arrivals', 'new-arrivals', 'Fresh Atelier Drops You\'ll Love', 'Shop New Arrivals', 'uploads/products/mkb-festive-midnight-slit-1.jpg', 1, 0, 1],
            ['Ready to Ship (Pret)', 'ready-to-ship-pret', 'Instant Luxury Pret Silhouettes', 'Explore Pret', 'uploads/products/mkb-festive-teal-1.jpg', 1, 0, 2],
            ['Festive Wear', 'festive-wear', 'Signature Velvet, Jacquard, Silk & Embroidered Festive Ensembles', 'Shop Festive Wear', 'uploads/products/mkb-festive-navy-1.jpg', 1, 0, 3],
            ['Formals (Made to Order)', 'formals-made-to-order', 'Hand-Embellished Luxury Formals Crafted to Order', 'Order Formals', 'uploads/products/mkb-formal-lilac-1.jpg', 0, 1, 4],
            ['Casuals', 'casuals', 'Refined Everyday Elegance', 'Shop Casuals', 'uploads/products/mkb-casual-slate-silk.jpg', 0, 0, 5],
            ['Kaftans', 'kaftans', 'Effortless Draped Couture Kaftans', 'Explore Kaftans', 'uploads/products/mkb-festive-emerald-velvet-1.jpg', 0, 0, 6],
            ['Sarees', 'sarees', 'Signature Hand-Worked Drapes', 'Explore Sarees', 'uploads/products/mkb-saree-gold-velvet.jpg', 0, 1, 7],
            ['Bridal Couture (Made to Order)', 'bridal-couture-made-to-order', 'Heirloom Bespoke Bridal Masterpieces', 'Explore Bridal', 'uploads/products/mkb-formal-crimson-1.jpg', 0, 1, 8],
            ['Replicas', 'replicas', 'Master-Crafted Designer Inspired Edits', 'Shop Replicas', 'uploads/products/mkb-formal-ombre-1.jpg', 0, 0, 9],
        ];
        $stmt = $pdo->prepare("INSERT INTO categories (name, slug, subtitle, button_text, image, is_featured, is_made_to_order, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($cats as $c) {
            $stmt->execute($c);
        }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn() === 0) {
        $rows = $pdo->query("SELECT id, slug FROM categories")->fetchAll();
        $catMap = [];
        foreach ($rows as $r) {
            $catMap[$r['slug']] = (int)$r['id'];
        }

        $products = [
            ['Lilac Mauve Tissue Silk Embroidered Formal', 'lilac-mauve-tissue-silk-embroidered-formal', 'MKB-FM-201', $catMap['formals-made-to-order'], 42500, null, 12, 'Small,Medium,Large,XL,XXL', 'Pure Lilac Tissue Silk with Floral Appliqué & Scalloped Organza Dupatta', 'Lilac Mauve', 'Lustrous lilac mauve tissue silk formal kameez adorned with sage-lavender floral embroidery, button placket, scalloped daman & matching dupatta.', 'A graceful Luxury Formal crafted to order by StyleStudioByMKB in shimmering lilac mauve tissue silk, finished with dimensional lavender-and-sage floral motifs, covered sleeve buttons, scalloped organza hem, and a coordinated scalloped dupatta. Available in standard S–XXL or custom inch tailoring with worldwide shipping.', 'uploads/products/mkb-formal-lilac-1.jpg', '["uploads/products/mkb-formal-lilac-1.jpg","uploads/products/mkb-formal-lilac-2.jpg"]', '[{"question":"What fabric and embroidery are used in Lilac Mauve Tissue Silk Embroidered Formal?","answer":"Lilac Mauve Tissue Silk Embroidered Formal is crafted in Pure Lilac Tissue Silk with Floral Appliqué & Scalloped Organza Dupatta (Lilac Mauve) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Lilac Mauve Tissue Silk Embroidered Formal in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Lilac Mauve Tissue Silk Embroidered Formal?","answer":"This made-to-order ensemble is tailored fresh to your measurements and dispatches in 10–14 working days with tracked worldwide shipping (Pakistan, UK, USA, Canada, UAE, Saudi Arabia, Europe & Australia)."}]', 1, 1, 0, 1, 1, 5],
            ['Champagne & Midnight Navy Ombré Zardozi Formal', 'champagne-midnight-navy-ombre-zardozi-formal', 'MKB-FM-202', $catMap['formals-made-to-order'], 46500, null, 10, 'Small,Medium,Large,XL,XXL', 'Hand-Dyed Ombré Pure Silk with Antique Gold Zardozi & Pearl Panel Trim', 'Champagne & Midnight Navy', 'Hand-dyed champagne to midnight navy ombré formal featuring antique gold zardozi neckline and cuffs, pearl panel piping, navy trouser & ombré dupatta.', 'One of StyleStudioByMKB’s signature Luxury Formals (Made to Order): a seamless champagne-beige to midnight-navy ombré panelled silhouette accented with hand-worked antique gold zardozi on the neckline and cuffs, delicate pearl-beaded panel borders, matching navy trouser, and an ombré chiffon dupatta. Stitched to S–XXL or your exact custom inches.', 'uploads/products/mkb-formal-ombre-1.jpg', '["uploads/products/mkb-formal-ombre-1.jpg","uploads/products/mkb-formal-ombre-2.jpg"]', '[{"question":"What fabric and embroidery are used in Champagne & Midnight Navy Ombré Zardozi Formal?","answer":"Champagne & Midnight Navy Ombré Zardozi Formal is crafted in Hand-Dyed Ombré Pure Silk with Antique Gold Zardozi & Pearl Panel Trim (Champagne & Midnight Navy) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Champagne & Midnight Navy Ombré Zardozi Formal in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Champagne & Midnight Navy Ombré Zardozi Formal?","answer":"This made-to-order ensemble is tailored fresh to your measurements and dispatches in 10–14 working days with tracked worldwide shipping (Pakistan, UK, USA, Canada, UAE, Saudi Arabia, Europe & Australia)."}]', 1, 1, 0, 1, 1, 5],
            ['Crimson Red Flared Anarkali Peshwas Formal', 'crimson-red-flared-anarkali-peshwas-formal', 'MKB-FM-203', $catMap['formals-made-to-order'], 48500, null, 9, 'Small,Medium,Large,XL,XXL', 'Pure Crimson Silk Blend with Gold Zardozi Cuffs & Antique Gota Dupatta', 'Deep Crimson Red', 'Regal floor-length crimson red flared Anarkali peshwas finished with antique gold zardozi embroidered cuffs and a wide gota-bordered dupatta.', 'Timeless festive grandeur tailored to order in sumptuous deep crimson red. Designed with a sweeping multi-panel Anarkali flare, hand-embellished gold zardozi sleeve cuffs, and a luminous crimson dupatta edged in antique gold gota lace. Ideal for weddings, receptions, and formal soirées worldwide.', 'uploads/products/mkb-formal-crimson-1.jpg', '["uploads/products/mkb-formal-crimson-1.jpg","uploads/products/mkb-formal-crimson-2.jpg"]', '[{"question":"What fabric and embroidery are used in Crimson Red Flared Anarkali Peshwas Formal?","answer":"Crimson Red Flared Anarkali Peshwas Formal is crafted in Pure Crimson Silk Blend with Gold Zardozi Cuffs & Antique Gota Dupatta (Deep Crimson Red) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Crimson Red Flared Anarkali Peshwas Formal in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Crimson Red Flared Anarkali Peshwas Formal?","answer":"This made-to-order ensemble is tailored fresh to your measurements and dispatches in 10–14 working days with tracked worldwide shipping (Pakistan, UK, USA, Canada, UAE, Saudi Arabia, Europe & Australia)."}]', 1, 1, 0, 1, 1, 5],
            ['Ruby Magenta Raw Silk Scalloped Formal', 'ruby-magenta-raw-silk-scalloped-formal', 'MKB-FM-204', $catMap['formals-made-to-order'], 39500, null, 12, 'Small,Medium,Large,XL,XXL', 'Pure Ruby Magenta Raw Silk with Tonal Resham & Sequence Embroidery', 'Ruby Magenta', 'Luminous ruby magenta raw silk 3-piece formal featuring tonal hand-worked floral embroidery, scalloped neckline, sleeves & hem with matching dupatta.', 'Rich, feminine, and refined—crafted to order in lustrous ruby-magenta pure raw silk with intricate tonal resham and subtle sequence embroidery across the scalloped neckline, side chak borders, sleeve cuffs, and hemline. Completed with a matching raw silk trouser and tonal embroidered dupatta.', 'uploads/products/mkb-formal-magenta-1.jpg', '["uploads/products/mkb-formal-magenta-1.jpg","uploads/products/mkb-formal-magenta-2.jpg"]', '[{"question":"What fabric and embroidery are used in Ruby Magenta Raw Silk Scalloped Formal?","answer":"Ruby Magenta Raw Silk Scalloped Formal is crafted in Pure Ruby Magenta Raw Silk with Tonal Resham & Sequence Embroidery (Ruby Magenta) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Ruby Magenta Raw Silk Scalloped Formal in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Ruby Magenta Raw Silk Scalloped Formal?","answer":"This made-to-order ensemble is tailored fresh to your measurements and dispatches in 10–14 working days with tracked worldwide shipping (Pakistan, UK, USA, Canada, UAE, Saudi Arabia, Europe & Australia)."}]', 1, 1, 0, 1, 1, 5],
            ['Deep Emerald Silk & French Lace Formal', 'deep-emerald-silk-french-lace-formal', 'MKB-FM-205', $catMap['formals-made-to-order'], 44500, null, 11, 'Small,Medium,Large,XL,XXL', 'Pure Deep Emerald Silk with Hand-Beaded Neckline & Full Chantilly Lace Dupatta', 'Deep Emerald Teal', 'Regal deep emerald silk formal shirt accented with a hand-beaded crystal neckline motif, heavy floral lace daman & cuffs, silk trouser & scalloped lace dupatta.', 'Tailored to order by StyleStudioByMKB in luminous deep emerald-teal pure silk, elevated with delicate pearl-and-crystal neckline handwork, wide tonal French lace borders on the hemline and sleeves, straight silk trousers, and a full floral lace dupatta edged in silver-pearl trim.', 'uploads/products/mkb-formal-emerald-1.jpg', '["uploads/products/mkb-formal-emerald-1.jpg"]', '[{"question":"What fabric and embroidery are used in Deep Emerald Silk & French Lace Formal?","answer":"Deep Emerald Silk & French Lace Formal is crafted in Pure Deep Emerald Silk with Hand-Beaded Neckline & Full Chantilly Lace Dupatta (Deep Emerald Teal) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Deep Emerald Silk & French Lace Formal in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Deep Emerald Silk & French Lace Formal?","answer":"This made-to-order ensemble is tailored fresh to your measurements and dispatches in 10–14 working days with tracked worldwide shipping (Pakistan, UK, USA, Canada, UAE, Saudi Arabia, Europe & Australia)."}]', 1, 1, 0, 1, 1, 5],
            ['Midnight Navy Velvet Cutwork Festive Suit', 'midnight-navy-velvet-cutwork-festive-suit', 'MKB-FW-301', $catMap['festive-wear'], 36500, null, 14, 'Small,Medium,Large,XL,XXL', 'Pure Midnight Navy Micro Silk Velvet with Cutwork Jaal & Scalloped Chiffon Dupatta', 'Midnight Navy Blue', 'Opulent midnight navy silk velvet 3-piece festive suit featuring periwinkle-blue cutwork embroidery along the panels, cuffs & scalloped daman with matching velvet trouser and chiffon dupatta.', 'Part of our signature Festive Wear collection—crafted in plush midnight navy silk velvet with intricate architectural cutwork embroidery down the side panels, sleeves, and scalloped hem, paired with tailored velvet trousers and a scalloped navy chiffon dupatta. Available in S–XXL and custom inches worldwide.', 'uploads/products/mkb-festive-navy-1.jpg', '["uploads/products/mkb-festive-navy-1.jpg","uploads/products/mkb-festive-navy-2.jpg"]', '[{"question":"What fabric and embroidery are used in Midnight Navy Velvet Cutwork Festive Suit?","answer":"Midnight Navy Velvet Cutwork Festive Suit is crafted in Pure Midnight Navy Micro Silk Velvet with Cutwork Jaal & Scalloped Chiffon Dupatta (Midnight Navy Blue) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Midnight Navy Velvet Cutwork Festive Suit in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Midnight Navy Velvet Cutwork Festive Suit?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 1, 1, 0, 0, 1, 5],
            ['Peacock Teal Jacquard & Scalloped Lace Festive Suit', 'peacock-teal-jacquard-scalloped-lace-festive-suit', 'MKB-FW-302', $catMap['festive-wear'], 32500, null, 15, 'Small,Medium,Large,XL,XXL', 'Lustrous Floral Self-Jacquard Silk with Tonal Guipure Lace & Embroidered Dupatta', 'Peacock Teal', 'Jewel-toned peacock teal self-jacquard silk 3-piece adorned with tonal guipure lace neckline & scalloped daman, covered sleeve buttons, straight trouser & embroidered dupatta.', 'Effortless festive poise in luminous peacock teal floral jacquard silk, elevated with intricate tonal lace applique on the neckline, sleeves, and scalloped hemline, finished with a coordinated lace-cornered dupatta and tailored silk trouser.', 'uploads/products/mkb-festive-teal-2.jpg', '["uploads/products/mkb-festive-teal-2.jpg","uploads/products/mkb-festive-teal-1.jpg"]', '[{"question":"What fabric and embroidery are used in Peacock Teal Jacquard & Scalloped Lace Festive Suit?","answer":"Peacock Teal Jacquard & Scalloped Lace Festive Suit is crafted in Lustrous Floral Self-Jacquard Silk with Tonal Guipure Lace & Embroidered Dupatta (Peacock Teal) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Peacock Teal Jacquard & Scalloped Lace Festive Suit in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Peacock Teal Jacquard & Scalloped Lace Festive Suit?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 1, 1, 0, 0, 1, 5],
            ['Royal Plum Jacquard Silk & Lace Festive Suit', 'royal-plum-jacquard-silk-lace-festive-suit', 'MKB-FW-303', $catMap['festive-wear'], 33500, null, 14, 'Small,Medium,Large,XL,XXL', 'Rich Royal Plum Self-Jacquard Silk with Tonal Lace & Floral Embroidered Chiffon Dupatta', 'Royal Plum Aubergine', 'Regal deep plum floral self-jacquard silk 3-piece featuring ornate tonal lace neckline & scalloped border daman, matching jacquard trouser & floral embroidered chiffon dupatta.', 'Tailored for evening celebrations and festive gatherings in sumptuous royal plum silk jacquard, detailed with rich tonal lace applique along the neckline and hem, covered cuff buttons, matching straight jacquard trousers, and a delicate floral-embroidered chiffon dupatta.', 'uploads/products/mkb-festive-plum-1.jpg', '["uploads/products/mkb-festive-plum-1.jpg","uploads/products/mkb-festive-plum-2.jpg"]', '[{"question":"What fabric and embroidery are used in Royal Plum Jacquard Silk & Lace Festive Suit?","answer":"Royal Plum Jacquard Silk & Lace Festive Suit is crafted in Rich Royal Plum Self-Jacquard Silk with Tonal Lace & Floral Embroidered Chiffon Dupatta (Royal Plum Aubergine) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Royal Plum Jacquard Silk & Lace Festive Suit in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Royal Plum Jacquard Silk & Lace Festive Suit?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 1, 1, 0, 0, 1, 5],
            ['Crimson Silk Noir Crystal Festive Suit', 'crimson-silk-noir-crystal-festive-suit', 'MKB-FW-304', $catMap['festive-wear'], 34500, null, 13, 'Small,Medium,Large,XL,XXL', 'Pure Crimson Raw Silk with Hand-Worked Noir Crystal Appliqués & Pintuck Palazzo', 'Deep Crimson & Noir', 'Statement crimson raw silk festive 3-piece embellished with dimensional jet-black beaded floral motifs, tie-keyhole neckline, pintuck wide-leg trouser & beaded crimson dupatta.', 'Bold modern luxury in lustrous crimson red raw silk, highlighted with hand-embellished jet-black crystal floral appliqués across the shirt and sleeves, paired with tailored pintuck wide-leg trousers and a black-beaded crimson silk dupatta.', 'uploads/products/mkb-festive-crimson-1.jpg', '["uploads/products/mkb-festive-crimson-1.jpg","uploads/products/mkb-festive-crimson-2.jpg"]', '[{"question":"What fabric and embroidery are used in Crimson Silk Noir Crystal Festive Suit?","answer":"Crimson Silk Noir Crystal Festive Suit is crafted in Pure Crimson Raw Silk with Hand-Worked Noir Crystal Appliqués & Pintuck Palazzo (Deep Crimson & Noir) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Crimson Silk Noir Crystal Festive Suit in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Crimson Silk Noir Crystal Festive Suit?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 1, 1, 0, 0, 1, 5],
            ['Olive Sage Net Open-Front Gown with Crimson Velvet Dupatta', 'olive-sage-net-open-front-gown-crimson-velvet-dupatta', 'MKB-FW-305', $catMap['festive-wear'], 49500, null, 10, 'Small,Medium,Large,XL,XXL', 'Embroidered Olive Net Open Gown, Jamawar Inner & Crimson Velvet-Bordered Net Dupatta', 'Olive Sage & Crimson', 'Heirloom olive sage net open-front festive gown richly worked with blush-gold floral dabka & resham embroidery, brocade inner & crimson velvet-edged dupatta.', 'An unforgettable Pakistani festive wear statement by StyleStudioByMKB: a floor-length olive sage net open-front gown adorned with intricate floral resham, pearl, and zardozi work along the bodice, centre slit, and hemline, layered over a woven jamawar inner and completed with a crimson velvet-trimmed embroidered net dupatta.', 'uploads/products/mkb-festive-olive-gown-1.jpg', '["uploads/products/mkb-festive-olive-gown-1.jpg","uploads/products/mkb-festive-olive-gown-2.jpg"]', '[{"question":"What fabric and embroidery are used in Olive Sage Net Open-Front Gown with Crimson Velvet Dupatta?","answer":"Olive Sage Net Open-Front Gown with Crimson Velvet Dupatta is crafted in Embroidered Olive Net Open Gown, Jamawar Inner & Crimson Velvet-Bordered Net Dupatta (Olive Sage & Crimson) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Olive Sage Net Open-Front Gown with Crimson Velvet Dupatta in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Olive Sage Net Open-Front Gown with Crimson Velvet Dupatta?","answer":"This made-to-order ensemble is tailored fresh to your measurements and dispatches in 10–14 working days with tracked worldwide shipping (Pakistan, UK, USA, Canada, UAE, Saudi Arabia, Europe & Australia)."}]', 1, 1, 0, 1, 1, 5],
            ['Deep Emerald Velvet Zardozi Couture Kaftan', 'deep-emerald-velvet-zardozi-couture-kaftan', 'MKB-KF-401', $catMap['kaftans'], 45000, null, 12, 'Small,Medium,Large,XL,XXL', 'Pure Deep Emerald Micro Silk Velvet with Antique Gold & Pearl Zardozi', 'Deep Emerald Green', 'Sumptuous deep emerald green silk velvet couture kaftan-cut ensemble accented with antique gold zardozi embroidery along the neckline, sleeves, cuffs, and side slits.', 'Classic luxury kaftan glamour crafted by StyleStudioByMKB artisans in plush deep emerald green micro silk velvet. Hand-embellished with antique gold and ivory zardozi along the V-neckline, flowing sleeves, and side slits, paired with matching velvet trousers and a tonal emerald chiffon dupatta. Available in S–XXL and custom inch sizing with worldwide shipping.', 'uploads/products/mkb-festive-emerald-velvet-1.jpg', '["uploads/products/mkb-festive-emerald-velvet-1.jpg"]', '[{"question":"What fabric and embroidery are used in Deep Emerald Velvet Zardozi Couture Kaftan?","answer":"Deep Emerald Velvet Zardozi Couture Kaftan is crafted in Pure Deep Emerald Micro Silk Velvet with Antique Gold & Pearl Zardozi (Deep Emerald Green) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Deep Emerald Velvet Zardozi Couture Kaftan in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Deep Emerald Velvet Zardozi Couture Kaftan?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 1, 1, 0, 0, 1, 5],
            ['Midnight Ink Silk Front-Slit Zardozi Festive Suit', 'midnight-ink-silk-front-slit-zardozi-festive-suit', 'MKB-FW-307', $catMap['festive-wear'], 64000, null, 11, 'Small,Medium,Large,XL,XXL', 'Pure Midnight Ink Raw Silk with Bronze-Gold Zardozi & Copper-Trimmed Dupatta', 'Midnight Ink & Antique Gold', 'Regal midnight ink blue panelled front-slit silk kameez hand-worked with copper-gold zardozi along the V-neckline, vertical panels & hem, paired with straight trouser and bronze-bordered dupatta.', 'Refined evening glamour in deep midnight ink pure silk, featuring elongated vertical zardozi panels, hand-embellished cuffs, and an ornate front-slit hemline that creates a flattering tall silhouette. Finished with matching straight silk trousers and a midnight dupatta edged in warm bronze silk.', 'uploads/products/mkb-festive-midnight-slit-2.jpg', '["uploads/products/mkb-festive-midnight-slit-2.jpg","uploads/products/mkb-festive-midnight-slit-1.jpg"]', '[{"question":"What fabric and embroidery are used in Midnight Ink Silk Front-Slit Zardozi Festive Suit?","answer":"Midnight Ink Silk Front-Slit Zardozi Festive Suit is crafted in Pure Midnight Ink Raw Silk with Bronze-Gold Zardozi & Copper-Trimmed Dupatta (Midnight Ink & Antique Gold) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Midnight Ink Silk Front-Slit Zardozi Festive Suit in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Midnight Ink Silk Front-Slit Zardozi Festive Suit?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 1, 1, 0, 0, 1, 5],
            ['Royal Aubergine Silk Peshwas with Embroidered Velvet Shawl', 'royal-aubergine-silk-peshwas-embroidered-velvet-shawl', 'MKB-FW-308', $catMap['festive-wear'], 52500, null, 8, 'Small,Medium,Large,XL,XXL', 'Pure Aubergine Raw Silk Flared Peshwas with Hand-Worked Micro Velvet Shawl', 'Royal Aubergine Plum', 'Opulent floor-length aubergine raw silk flared peshwas with covered button bodice and pearl neckline, paired with a rich plum velvet shawl featuring heavy silver-gold zardozi pallus.', 'Designed for winter weddings and formal evening receptions, this StyleStudioByMKB masterpiece pairs a gracefully flared royal aubergine raw silk peshwas with a statement deep-plum velvet shawl richly embroidered with metallic floral borders and scattered pearl spray.', 'uploads/products/mkb-festive-aubergine-peshwas-1.jpg', '["uploads/products/mkb-festive-aubergine-peshwas-1.jpg"]', '[{"question":"What fabric and embroidery are used in Royal Aubergine Silk Peshwas with Embroidered Velvet Shawl?","answer":"Royal Aubergine Silk Peshwas with Embroidered Velvet Shawl is crafted in Pure Aubergine Raw Silk Flared Peshwas with Hand-Worked Micro Velvet Shawl (Royal Aubergine Plum) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Royal Aubergine Silk Peshwas with Embroidered Velvet Shawl in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Royal Aubergine Silk Peshwas with Embroidered Velvet Shawl?","answer":"This made-to-order ensemble is tailored fresh to your measurements and dispatches in 10–14 working days with tracked worldwide shipping (Pakistan, UK, USA, Canada, UAE, Saudi Arabia, Europe & Australia)."}]', 1, 1, 0, 1, 1, 5],
            ['Dusty Mauve Blush Silk Silver Crystal Festive Suit', 'dusty-mauve-blush-silk-silver-crystal-festive-suit', 'MKB-FW-309', $catMap['festive-wear'], 39500, null, 12, 'Small,Medium,Large,XL,XXL', 'Pure Dusty Blush Raw Silk with Hand-Worked Silver Crystal & Cutdana Embroidery', 'Dusty Mauve Blush', 'Ethereal dusty mauve-blush pure silk 3-piece festive suit embellished with shimmering silver crystal & pearl embroidery across the neckline, scalloped daman & coordinated silk dupatta.', 'Soft, luminous, and effortlessly chic—tailored in fluid dusty mauve-blush raw silk adorned with hand-stitched silver crystal, nakshi, and sequence medallions across the neckline and wide embellished hemline, paired with a silver-trimmed matching dupatta and straight silk trousers.', 'uploads/products/mkb-festive-dusty-mauve-1.jpg', '["uploads/products/mkb-festive-dusty-mauve-1.jpg","uploads/products/mkb-festive-dusty-mauve-2.jpg"]', '[{"question":"What fabric and embroidery are used in Dusty Mauve Blush Silk Silver Crystal Festive Suit?","answer":"Dusty Mauve Blush Silk Silver Crystal Festive Suit is crafted in Pure Dusty Blush Raw Silk with Hand-Worked Silver Crystal & Cutdana Embroidery (Dusty Mauve Blush) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Dusty Mauve Blush Silk Silver Crystal Festive Suit in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Dusty Mauve Blush Silk Silver Crystal Festive Suit?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 1, 1, 0, 0, 1, 5],
            ['Peach Silk Ivory Resham Suit with Sage Organza Dupatta', 'peach-silk-ivory-resham-suit-sage-organza-dupatta', 'MKB-FW-310', $catMap['festive-wear'], 34500, null, 14, 'Small,Medium,Large,XL,XXL', 'Soft Peach Pure Silk with Ivory Botanical Resham & Contrast Sage Organza Dupatta', 'Soft Peach & Pistachio Sage', 'Fresh daytime festive peach silk 3-piece featuring lush ivory botanical resham embroidery on the neckline, sage-bordered cuffs & daman, and a sheer pistachio-sage organza dupatta.', 'Perfect for daytime nikahs, Eid lunches, and spring festive events—crafted in soft peach pure silk with crisp ivory floral resham threadwork along the V-neckline, contrast sage-green embroidered hem and cuffs, and a delicate scalloped pistachio organza dupatta.', 'uploads/products/mkb-festive-peach-sage-1.jpg', '["uploads/products/mkb-festive-peach-sage-1.jpg","uploads/products/mkb-festive-peach-sage-2.jpg"]', '[{"question":"What fabric and embroidery are used in Peach Silk Ivory Resham Suit with Sage Organza Dupatta?","answer":"Peach Silk Ivory Resham Suit with Sage Organza Dupatta is crafted in Soft Peach Pure Silk with Ivory Botanical Resham & Contrast Sage Organza Dupatta (Soft Peach & Pistachio Sage) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Peach Silk Ivory Resham Suit with Sage Organza Dupatta in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Peach Silk Ivory Resham Suit with Sage Organza Dupatta?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 0, 1, 0, 0, 1, 5],
            ['Warm Taupe Chiffon Jet-Black Cutdana Festive Suit', 'warm-taupe-chiffon-jet-black-cutdana-festive-suit', 'MKB-FW-311', $catMap['festive-wear'], 35500, null, 13, 'Small,Medium,Large,XL,XXL', 'Pure Crinkle Chiffon with Hand-Worked Jet-Black Crystal Cutdana & Fringe Cuffs', 'Warm Taupe & Jet Black', 'Contemporary warm taupe-mocha pure chiffon 3-piece adorned with dramatic cascading jet-black crystal cutdana botanical motifs, beaded neckline & matching chiffon dupatta.', 'Modern editorial elegance in warm taupe-sand pure chiffon, showcasing sculptural hand-sewn jet-black glass bead and cutdana floral branches flowing down the front, accented with delicate black beaded neckline trim, fringed cuffs, and a black-edged taupe chiffon dupatta.', 'uploads/products/mkb-festive-taupe-black-1.jpg', '["uploads/products/mkb-festive-taupe-black-1.jpg","uploads/products/mkb-festive-taupe-black-2.jpg"]', '[{"question":"What fabric and embroidery are used in Warm Taupe Chiffon Jet-Black Cutdana Festive Suit?","answer":"Warm Taupe Chiffon Jet-Black Cutdana Festive Suit is crafted in Pure Crinkle Chiffon with Hand-Worked Jet-Black Crystal Cutdana & Fringe Cuffs (Warm Taupe & Jet Black) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Warm Taupe Chiffon Jet-Black Cutdana Festive Suit in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Warm Taupe Chiffon Jet-Black Cutdana Festive Suit?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 1, 1, 0, 0, 1, 5],
            ['Royal Navy Chiffon Silver Starburst & Jeweled Placket Suit', 'royal-navy-chiffon-silver-starburst-jeweled-placket-suit', 'MKB-FW-312', $catMap['festive-wear'], 36500, null, 12, 'Small,Medium,Large,XL,XXL', 'Pure Royal Navy Chiffon with Silver Pearl Starburst Embroidery & Crystal Buttons', 'Royal Navy & Silver', 'Graceful royal navy blue pure chiffon 3-piece accented with five oversized crystal statement placket buttons, radiant silver pearl starburst hem embroidery & silver-edged chiffon dupatta.', 'Effortless evening glamour in fluid royal navy chiffon featuring a sheer V-collar placket lined with five sparkling crystal statement buttons, hand-worked silver pearl and sequence starburst motifs along the scalloped hemline, and a silver-finished flowing chiffon dupatta.', 'uploads/products/mkb-festive-navy-starburst-1.jpg', '["uploads/products/mkb-festive-navy-starburst-1.jpg"]', '[{"question":"What fabric and embroidery are used in Royal Navy Chiffon Silver Starburst & Jeweled Placket Suit?","answer":"Royal Navy Chiffon Silver Starburst & Jeweled Placket Suit is crafted in Pure Royal Navy Chiffon with Silver Pearl Starburst Embroidery & Crystal Buttons (Royal Navy & Silver) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Royal Navy Chiffon Silver Starburst & Jeweled Placket Suit in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Royal Navy Chiffon Silver Starburst & Jeweled Placket Suit?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 0, 1, 0, 0, 1, 5],
            ['Blush Pink & Ivory Ombré Sequin Gharara Festive Suit', 'blush-pink-ivory-ombre-sequin-gharara-festive-suit', 'MKB-FW-313', $catMap['festive-wear'], 34000, null, 11, 'Small,Medium,Large,XL,XXL', 'Embroidered Sequin Net Shirt with Hand-Dyed Blush-to-Ivory Ombré Flared Gharara', 'Blush Rose Pink & Ivory', 'Playful festive blush pink all-over sequin & gold-jaal short shirt paired with a luminous blush-to-ivory ombré flared gharara and matching ombré dupatta.', 'Made for dholkis, sangeets, and joyful wedding evenings: a shimmering rose-blush embroidered shirt with delicate pearl-tassel hem paired with a dreamy hand-dyed blush-to-cream ombré wide-leg gharara finished in champagne silk edging.', 'uploads/products/mkb-festive-pink-gharara-1.jpg', '["uploads/products/mkb-festive-pink-gharara-1.jpg"]', '[{"question":"What fabric and embroidery are used in Blush Pink & Ivory Ombré Sequin Gharara Festive Suit?","answer":"Blush Pink & Ivory Ombré Sequin Gharara Festive Suit is crafted in Embroidered Sequin Net Shirt with Hand-Dyed Blush-to-Ivory Ombré Flared Gharara (Blush Rose Pink & Ivory) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Blush Pink & Ivory Ombré Sequin Gharara Festive Suit in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Blush Pink & Ivory Ombré Sequin Gharara Festive Suit?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 0, 1, 0, 0, 1, 5],
            ['Ivory Pearl Silk Multi-Hued Botanical Festive Suit', 'ivory-pearl-silk-multi-hued-botanical-festive-suit', 'MKB-FW-314', $catMap['festive-wear'], 35000, null, 14, 'Small,Medium,Large,XL,XXL', 'Pure Ivory Pearl Silk with Pastel Botanical Resham Embroidery & Cutwork Culottes', 'Ivory Pearl & Pastel Multi', 'Luminous ivory pearl silk festive kurta delicately embroidered with pastel floral & botanical resham vines along the neckline and panels, paired with scalloped cutwork wide trousers.', 'Crisp, timeless luxury in luminous ivory pearl silk—adorned with fine multi-hued pastel floral resham embroidery cascading down the neckline, shoulders, and side panels, finished with airy scalloped cutwork trousers and a matching organza dupatta.', 'uploads/products/mkb-festive-ivory-pearl-1.jpg', '["uploads/products/mkb-festive-ivory-pearl-1.jpg"]', '[{"question":"What fabric and embroidery are used in Ivory Pearl Silk Multi-Hued Botanical Festive Suit?","answer":"Ivory Pearl Silk Multi-Hued Botanical Festive Suit is crafted in Pure Ivory Pearl Silk with Pastel Botanical Resham Embroidery & Cutwork Culottes (Ivory Pearl & Pastel Multi) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Ivory Pearl Silk Multi-Hued Botanical Festive Suit in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Ivory Pearl Silk Multi-Hued Botanical Festive Suit?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 1, 1, 0, 0, 1, 5],
            ['Slate Charcoal Raw Silk Cutwork Lace Casual Suit', 'slate-charcoal-raw-silk-cutwork-lace-casual-suit', 'MKB-CS-301', $catMap['casuals'], 18000, null, 18, 'Small,Medium,Large,XL,XXL', 'Lustrous Slate Charcoal Pure Silk with Tonal French Cutwork Lace Cuffs & Trouser Hem', 'Slate Charcoal Grey', 'Effortlessly chic slate charcoal silk 2-piece casual suit with notched mandarin neckline, tonal floral lace flared cuffs & wide-leg matching trouser.', 'Designed by StyleStudioByMKB for elevated everyday wear, dinners, and daytime gatherings—crafted in lustrous slate charcoal silk featuring a tailored notched collar placket, delicate tonal floral lace borders on the bell sleeves, and matching wide-leg trousers finished with scalloped cutwork hems. Available in S–XXL or bespoke custom inches with worldwide shipping.', 'uploads/products/mkb-casual-slate-silk.jpg', '["uploads/products/mkb-casual-slate-silk.jpg"]', '[{"question":"What fabric and embroidery are used in Slate Charcoal Raw Silk Cutwork Lace Casual Suit?","answer":"Slate Charcoal Raw Silk Cutwork Lace Casual Suit is crafted in Lustrous Slate Charcoal Pure Silk with Tonal French Cutwork Lace Cuffs & Trouser Hem (Slate Charcoal Grey) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Slate Charcoal Raw Silk Cutwork Lace Casual Suit in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Slate Charcoal Raw Silk Cutwork Lace Casual Suit?","answer":"Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days."}]', 1, 1, 0, 0, 1, 5],
            ['Antique Gold Jamawar Saree with Pearl-Edged Velvet Blouse', 'antique-gold-jamawar-saree-pearl-velvet-blouse', 'MKB-SR-501', $catMap['sarees'], 42000, null, 10, 'Small,Medium,Large,XL,XXL', 'Hand-Woven Antique Gold Botanical Jamawar Silk Saree with Pearl-Trimmed Pure Velvet Blouse & Matching Potli', 'Antique Gold & Jet Black Velvet', 'Regal antique gold woven jamawar luxury saree paired with a square-neck pearl-beaded black velvet blouse and matching gold potli bag.', 'An opulent Made-to-Order statement saree by StyleStudioByMKB pairing a six-yard antique gold self-woven floral jamawar silk drape with a tailored black micro silk velvet square-neck blouse finished in luminous hand-stitched pearl borders and a coordinating jamawar potli. Available in standard S–XXL blouse sizing or bespoke custom measurements with worldwide shipping.', 'uploads/products/mkb-saree-gold-velvet.jpg', '["uploads/products/mkb-saree-gold-velvet.jpg"]', '[{"question":"What fabric and embroidery are used in Antique Gold Jamawar Saree with Pearl-Edged Velvet Blouse?","answer":"Antique Gold Jamawar Saree with Pearl-Edged Velvet Blouse is crafted in Hand-Woven Antique Gold Botanical Jamawar Silk Saree with Pearl-Trimmed Pure Velvet Blouse & Matching Potli (Antique Gold & Jet Black Velvet) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Antique Gold Jamawar Saree with Pearl-Edged Velvet Blouse in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Antique Gold Jamawar Saree with Pearl-Edged Velvet Blouse?","answer":"This made-to-order ensemble is tailored fresh to your measurements and dispatches in 10–14 working days with tracked worldwide shipping (Pakistan, UK, USA, Canada, UAE, Saudi Arabia, Europe & Australia)."}]', 1, 1, 0, 1, 1, 5],
            ['Mint Pistachio Floral Resham & Sequin Embroidered Saree', 'mint-pistachio-floral-resham-sequin-saree', 'MKB-SR-502', $catMap['sarees'], 42000, null, 10, 'Small,Medium,Large,XL,XXL', 'Pure Mint Pistachio Chiffon-Net with All-Over Tonal Botanical Resham & Light-Catching Sequin Jaal Embroidery', 'Mint Pistachio Green', 'Ethereal mint pistachio hand-embroidered designer saree featuring all-over botanical resham jaal, scalloped pallu borders & tailored full-sleeve blouse.', 'Timeless Pakistani luxury saree artistry crafted to order by StyleStudioByMKB in fresh mint pistachio chiffon-net, richly embellished edge-to-edge with intricate tonal botanical resham threadwork and micro-sequin shimmer. Paired with a coordinated hand-embroidered full-sleeve blouse and finished scalloped fall, tailored to S–XXL or your custom inches and shipped worldwide.', 'uploads/products/mkb-saree-mint-emerald.jpg', '["uploads/products/mkb-saree-mint-emerald.jpg"]', '[{"question":"What fabric and embroidery are used in Mint Pistachio Floral Resham & Sequin Embroidered Saree?","answer":"Mint Pistachio Floral Resham & Sequin Embroidered Saree is crafted in Pure Mint Pistachio Chiffon-Net with All-Over Tonal Botanical Resham & Light-Catching Sequin Jaal Embroidery (Mint Pistachio Green) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only."},{"question":"Can I order Mint Pistachio Floral Resham & Sequin Embroidered Saree in custom measurements or another color?","answer":"Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments."},{"question":"How long does worldwide delivery take for Mint Pistachio Floral Resham & Sequin Embroidered Saree?","answer":"This made-to-order ensemble is tailored fresh to your measurements and dispatches in 10–14 working days with tracked worldwide shipping (Pakistan, UK, USA, Canada, UAE, Saudi Arabia, Europe & Australia)."}]', 1, 1, 0, 1, 1, 5],
        ];

        $stmt = $pdo->prepare("INSERT INTO products (
            title, slug, sku, category_id, price, sale_price, stock, sizes, fabric, color,
            short_description, description, main_image, gallery_images, faqs_json,
            is_best_seller, is_new_arrival, is_sale, is_made_to_order, allow_custom_size, rating
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($products as $p) {
            $stmt->execute($p);
        }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn() === 0) {
        $stmtOrder = $pdo->prepare("INSERT INTO orders (
            order_number, customer_name, customer_email, customer_phone,
            customer_address, customer_city, customer_postal, payment_method,
            subtotal, shipping_fee, total_amount, order_status, payment_status, customer_notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtItem = $pdo->prepare("INSERT INTO order_items (
            order_id, product_id, product_title, product_sku, product_image, size, custom_measurements, price, quantity, line_total
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmtOrder->execute(['MKB-1001', 'Ayesha Tariq', 'ayesha.tariq@example.com', '0300-8451290', 'House 42-B, Phase 5, DHA', 'Lahore', '54792', 'Cash on Delivery (COD)', 79000, 0, 79000, 'Processing', 'Unpaid', 'Please deliver before Friday evening.']);
        $oid1 = (int)$pdo->lastInsertId();
        $stmtItem->execute([$oid1, 1, 'Lilac Mauve Tissue Silk Embroidered Formal', 'MKB-FM-201', 'uploads/products/mkb-formal-lilac-1.jpg', 'Medium', '', 42500, 1, 42500]);
        $stmtItem->execute([$oid1, 6, 'Midnight Navy Velvet Cutwork Festive Suit', 'MKB-FW-301', 'uploads/products/mkb-festive-navy-1.jpg', 'Small', '', 36500, 1, 36500]);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM custom_orders")->fetchColumn() === 0) {
        $stmtCo = $pdo->prepare("INSERT INTO custom_orders (
            reference_number, product_title, category_name, customer_name, customer_email, customer_phone,
            customer_city, customer_address, base_size, shoulder, arm_hole, chest, waist, sleeves, hip, daman,
            shirt_length, belt_lastic, fly, thigh, bottom, trouser_length, lastic_style,
            fabric_preference, color_preference, event_date, budget_range, customization_notes,
            reference_image, quoted_price, status, admin_notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtCo->execute([
            'MKB-CUST-1001', 'Crimson Red Flared Anarkali Peshwas Formal', 'Formals (Made to Order)', 'Hira Salman',
            'hira.salman@example.com', '0325-4724620', 'Lahore', 'Phase 5, DHA', 'Medium',
            '15', '10', '20.5', '19', '21', '23', '25', '46', '24', '14', '12', '6.5', '39.5', 'Half',
            'Pure Crimson Silk Blend', 'Deep Crimson with Antique Gold Gota', '2027-01-15',
            'PKR 30,000 - 60,000', 'Full fitted sleeves and wide gota dupatta.',
            'uploads/products/mkb-formal-crimson-1.jpg', 48500, 'In Stitching', 'Confirmed via WhatsApp.'
        ]);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM product_reviews")->fetchColumn() === 0) {
        $stmtRev = $pdo->prepare("INSERT INTO product_reviews (product_id, reviewer_name, reviewer_city, rating, review_title, review_text) VALUES (?, ?, ?, ?, ?, ?)");
        $seedReviews = [
            [1, 'Hina Jawad', 'Lahore', 5, 'Dreamy lilac tissue silk!', 'The floral embroidery and scalloped organza daman look even more luxurious in person. Everyone asked where my formal was from!'],
            [2, 'Noor Fatima', 'Rawalpindi', 5, 'Stunning champagne-navy ombré', 'Used the official size chart for Medium and the zardozi neckline & ombré dye came out flawless.'],
            [6, 'Maham Siddiqui', 'Lahore', 5, 'Rich velvet cutwork!', 'The midnight navy velvet is plush and the cutwork border looks truly designer. Fast worldwide shipping too.'],
            [12, 'Sana Farooq', 'Islamabad', 5, 'Regal zardozi finish', 'The front-slit silhouette and bronze-gold zardozi are spotless. Custom tailoring fit me like a dream.']
        ];
        foreach ($seedReviews as $rv) {
            $stmtRev->execute($rv);
        }
    }
}
