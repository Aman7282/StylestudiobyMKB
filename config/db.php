<?php
if (session_status() === PHP_SESSION_NONE) {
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
        initSchema($pdo, 'mysql');
    } catch (Exception $e) {
        $sqlitePath = BASE_PATH . '/config/stylestudiobymkb.sqlite';
        $pdo = new PDO("sqlite:" . $sqlitePath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        initSchema($pdo, 'sqlite');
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

    // Safe migration for existing databases: ensure products.faqs_json & products.video_url exist
    try {
        $pdo->exec("ALTER TABLE products ADD COLUMN faqs_json $textType");
    } catch (Exception $e) {}
    try {
        $pdo->exec("ALTER TABLE products ADD COLUMN video_url VARCHAR(255) DEFAULT ''");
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
            'story_image' => 'uploads/products/mkb-magenta-gharara.jpg',
            'shipping_fee' => '0',
            'announcement_text' => 'WORLDWIDE SHIPPING AVAILABLE • CUSTOM TAILORING & WHATSAPP ASSISTANCE: +92 325 4724620'
        ];
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($defaults as $k => $v) {
            $stmt->execute([$k, $v]);
        }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn() === 0) {
        $cats = [
            ['New Arrivals', 'new-arrivals', "Fresh Atelier Drops You'll Love", 'Shop New Arrivals', 'uploads/products/mkb-magenta-gharara.jpg', 1, 0, 1],
            ['Ready to Ship (Pret)', 'ready-to-ship-pret', 'Instant Luxury Pret Silhouettes', 'Explore Pret', 'uploads/products/mkb-teal-pret.jpg', 1, 0, 2],
            ['Festive Wear', 'festive-wear', 'Signature Velvet, Jacquard & Embellished Festive Ensembles', 'Shop Festive Wear', 'uploads/products/mkb-festive-navy-1.jpg', 1, 0, 3],
            ['Formals (Made to Order)', 'formals-made-to-order', 'Hand-Embellished Luxury Formals Crafted to Order', 'Order Formals', 'uploads/products/mkb-formal-lilac-1.jpg', 0, 1, 4],
            ['Casuals', 'casuals', 'Refined Everyday Elegance', 'Shop Casuals', 'uploads/products/mkb-black-resham.jpg', 0, 0, 5],
            ['Kaftans', 'kaftans', 'Effortless Draped Couture Kaftans', 'Explore Kaftans', 'uploads/products/mkb-champagne-kaftan.jpg', 0, 0, 6],
            ['Sarees', 'sarees', 'Signature Hand-Worked Drapes', 'Explore Sarees', 'uploads/products/mkb-black-saree.jpg', 0, 1, 7],
            ['Bridal Couture (Made to Order)', 'bridal-couture-made-to-order', 'Heirloom Bespoke Bridal Masterpieces', 'Explore Bridal', 'uploads/products/mkb-crimson-velvet.jpg', 0, 1, 8],
            ['Replicas', 'replicas', 'Master-Crafted Designer Inspired Edits', 'Shop Replicas', 'uploads/products/mkb-charcoal-chiffon.jpg', 0, 0, 9],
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
            // New Arrivals
            ['Rani Magenta Handwork Gharara', 'rani-magenta-handwork-gharara', 'MKB-NA-001', $catMap['new-arrivals'], 38500, null, 12, 'Small,Medium,Large,XL,XXL', 'Pure Tissue Silk & Hand-Embellished Organza Dupatta', 'Rani Magenta', 'Statement vibrant rani magenta ensemble adorned with delicate gold gota, mukesh motifs, and scalloped organza dupatta.', 'A show-stopping StyleStudioByMKB signature in deep festive rani pink, finished with intricate neckline handwork, bordered hemline, and flared gharara silhouette. Available in S–XXL and bespoke custom sizing.', 'uploads/products/mkb-magenta-gharara.jpg', json_encode(['uploads/products/mkb-magenta-gharara.jpg', 'uploads/products/mkb-rani-pink.jpg']), 1, 1, 0, 1, 1, 5],
            ['Rani Pink Gota & Kiran Festive Suit', 'rani-pink-gota-kiran-festive-suit', 'MKB-NA-002', $catMap['new-arrivals'], 24500, null, 16, 'Small,Medium,Large,XL,XXL', 'Pure Raw Silk with Antique Gold Gota & Kiran', 'Shocking Rani Pink', 'Vibrant rani pink raw silk shirt highlighted with layered antique gold gota patti sleeves and kiran lace borders.', 'Radiant, bold, and effortlessly festive—crafted in lustrous rani pink silk with signature gold gota bands on the sleeves and dupatta edging.', 'uploads/products/mkb-rani-pink.jpg', json_encode(['uploads/products/mkb-rani-pink.jpg', 'uploads/products/mkb-magenta-gharara.jpg']), 1, 1, 0, 0, 1, 5],

            // Ready to Ship (Pret)
            ['Peacock Teal Ombré Lace Pret', 'peacock-teal-ombre-lace-pret', 'MKB-PR-101', $catMap['ready-to-ship-pret'], 22500, null, 18, 'Small,Medium,Large,XL,XXL', 'Pure Silk Blend with Tonal Appliqué Lace', 'Peacock Teal', 'Rich jewel-toned peacock teal ready-to-ship pret featuring delicate neckline embroidery and scalloped lace daman.', 'Part of our Ready to Ship (Pret) edit, tailored for instant glamour with soft tonal embroidery and refined organza trim.', 'uploads/products/mkb-teal-pret.jpg', json_encode(['uploads/products/mkb-teal-pret.jpg']), 1, 1, 0, 0, 1, 5],
            ['Peach Rose Gold Tissue & Ivory Palazzo', 'peach-rose-gold-tissue-palazzo', 'MKB-PR-102', $catMap['ready-to-ship-pret'], 26000, 22900, 15, 'Small,Medium,Large,XL,XXL', 'Blush Peach Tissue Silk & Pure Raw Silk Palazzo', 'Blush Peach Gold', 'Luminous peach-gold short shirt with silver-gold pearl embroidery paired with fluid ivory raw silk wide-leg palazzo.', 'Feminine, luminous, and ready to wear for daytime dholkis, brunches, and festive soirées.', 'uploads/products/mkb-peach-tissue.jpg', json_encode(['uploads/products/mkb-peach-tissue.jpg']), 1, 1, 1, 0, 1, 5],

            // Formals (Made to Order) — Luxury Formal Collection
            ['Lilac Mauve Tissue Silk Embroidered Formal', 'lilac-mauve-tissue-silk-embroidered-formal', 'MKB-FM-201', $catMap['formals-made-to-order'], 42500, null, 12, 'Small,Medium,Large,XL,XXL', 'Pure Lilac Tissue Silk with Floral Appliqué & Scalloped Organza Dupatta', 'Lilac Mauve', 'Lustrous lilac mauve tissue silk formal kameez adorned with sage-lavender floral embroidery, button placket, scalloped daman & matching dupatta.', 'A graceful Luxury Formal crafted to order by StyleStudioByMKB in shimmering lilac mauve tissue silk, finished with dimensional lavender-and-sage floral motifs, covered sleeve buttons, scalloped organza hem, and a coordinated scalloped dupatta. Available in standard S–XXL or custom inch tailoring with worldwide shipping.', 'uploads/products/mkb-formal-lilac-1.jpg', json_encode(['uploads/products/mkb-formal-lilac-1.jpg', 'uploads/products/mkb-formal-lilac-2.jpg']), 1, 1, 0, 1, 1, 5],
            ['Champagne & Midnight Navy Ombré Zardozi Formal', 'champagne-midnight-navy-ombre-zardozi-formal', 'MKB-FM-202', $catMap['formals-made-to-order'], 46500, null, 10, 'Small,Medium,Large,XL,XXL', 'Hand-Dyed Ombré Pure Silk with Antique Gold Zardozi & Pearl Panel Trim', 'Champagne & Midnight Navy', 'Hand-dyed champagne to midnight navy ombré formal featuring antique gold zardozi neckline and cuffs, pearl panel piping, navy trouser & ombré dupatta.', 'One of StyleStudioByMKB’s signature Luxury Formals (Made to Order): a seamless champagne-beige to midnight-navy ombré panelled silhouette accented with hand-worked antique gold zardozi on the neckline and cuffs, delicate pearl-beaded panel borders, matching navy trouser, and an ombré chiffon dupatta. Stitched to S–XXL or your exact custom inches.', 'uploads/products/mkb-formal-ombre-1.jpg', json_encode(['uploads/products/mkb-formal-ombre-1.jpg', 'uploads/products/mkb-formal-ombre-2.jpg']), 1, 1, 0, 1, 1, 5],
            ['Crimson Red Flared Anarkali Peshwas Formal', 'crimson-red-flared-anarkali-peshwas-formal', 'MKB-FM-203', $catMap['formals-made-to-order'], 48500, null, 9, 'Small,Medium,Large,XL,XXL', 'Pure Crimson Silk Blend with Gold Zardozi Cuffs & Antique Gota Dupatta', 'Deep Crimson Red', 'Regal floor-length crimson red flared Anarkali peshwas finished with antique gold zardozi embroidered cuffs and a wide gota-bordered dupatta.', 'Timeless festive grandeur tailored to order in sumptuous deep crimson red. Designed with a sweeping multi-panel Anarkali flare, hand-embellished gold zardozi sleeve cuffs, and a luminous crimson dupatta edged in antique gold gota lace. Ideal for weddings, receptions, and formal soirées worldwide.', 'uploads/products/mkb-formal-crimson-1.jpg', json_encode(['uploads/products/mkb-formal-crimson-1.jpg', 'uploads/products/mkb-formal-crimson-2.jpg']), 1, 1, 0, 1, 1, 5],
            ['Ruby Magenta Raw Silk Scalloped Formal', 'ruby-magenta-raw-silk-scalloped-formal', 'MKB-FM-204', $catMap['formals-made-to-order'], 39500, null, 12, 'Small,Medium,Large,XL,XXL', 'Pure Ruby Magenta Raw Silk with Tonal Resham & Sequence Embroidery', 'Ruby Magenta', 'Luminous ruby magenta raw silk 3-piece formal featuring tonal hand-worked floral embroidery, scalloped neckline, sleeves & hem with matching dupatta.', 'Rich, feminine, and refined—crafted to order in lustrous ruby-magenta pure raw silk with intricate tonal resham and subtle sequence embroidery across the scalloped neckline, side chak borders, sleeve cuffs, and hemline. Completed with a matching raw silk trouser and tonal embroidered dupatta.', 'uploads/products/mkb-formal-magenta-1.jpg', json_encode(['uploads/products/mkb-formal-magenta-1.jpg', 'uploads/products/mkb-formal-magenta-2.jpg']), 1, 1, 0, 1, 1, 5],
            ['Deep Emerald Silk & French Lace Formal', 'deep-emerald-silk-french-lace-formal', 'MKB-FM-205', $catMap['formals-made-to-order'], 44500, null, 11, 'Small,Medium,Large,XL,XXL', 'Pure Deep Emerald Silk with Hand-Beaded Neckline & Full Chantilly Lace Dupatta', 'Deep Emerald Teal', 'Regal deep emerald silk formal shirt accented with a hand-beaded crystal neckline motif, heavy floral lace daman & cuffs, silk trouser & scalloped lace dupatta.', 'Tailored to order by StyleStudioByMKB in luminous deep emerald-teal pure silk, elevated with delicate pearl-and-crystal neckline handwork, wide tonal French lace borders on the hemline and sleeves, straight silk trousers, and a full floral lace dupatta edged in silver-pearl trim.', 'uploads/products/mkb-formal-emerald-1.jpg', json_encode(['uploads/products/mkb-formal-emerald-1.jpg']), 1, 1, 0, 1, 1, 5],

            // Casuals
            ['Obsidian White Resham Embroidered Pret', 'obsidian-white-resham-pret', 'MKB-CS-301', $catMap['casuals'], 14500, null, 22, 'Small,Medium,Large,XL,XXL', 'Premium Jet Black Cotton Silk with Ivory Threadwork', 'Jet Black & Ivory', 'Effortlessly chic black casual tunic featuring bold ivory botanical resham embroidery across the neckline and scattered floral bootis.', 'Breathable everyday boutique elegance tailored to our exact StyleStudioByMKB inch chart with comfortable half-elastic trousers.', 'uploads/products/mkb-black-resham.jpg', json_encode(['uploads/products/mkb-black-resham.jpg', 'uploads/products/mkb-noir-casual.jpg']), 1, 1, 0, 0, 1, 5],
            ['Midnight Noir Pinstripe Cuff Casual', 'midnight-noir-pinstripe-cuff-casual', 'MKB-CS-302', $catMap['casuals'], 13500, 11900, 20, 'Small,Medium,Large,XL,XXL', 'Soft Cambric Silk with Contrast Top-Stitch Cuffs', 'Midnight Black', 'Classic black everyday kurta accented with ivory keyhole neckline embroidery and modern pinstripe-stitched cuffs.', 'Smart, versatile, and tailored for effortless day-to-evening comfort.', 'uploads/products/mkb-noir-casual.jpg', json_encode(['uploads/products/mkb-noir-casual.jpg', 'uploads/products/mkb-black-resham.jpg']), 0, 1, 1, 0, 1, 5],

            // Kaftans
            ['Blush Champagne Cutwork Tassel Kaftan', 'blush-champagne-cutwork-kaftan', 'MKB-KF-401', $catMap['kaftans'], 29500, null, 14, 'Small,Medium,Large,XL,XXL', 'Blush Chantilly Cutwork Net with Beaded Bow & Fringe', 'Blush Champagne', 'Dreamy blush-champagne lace cutwork kaftan finished with a crystal-beaded neckline motif and delicate pearl tassel fringe.', 'Feminine, breezy, and effortlessly glamorous for evening dinners and resort festivities.', 'uploads/products/mkb-champagne-kaftan.jpg', json_encode(['uploads/products/mkb-champagne-kaftan.jpg']), 1, 1, 0, 0, 1, 5],
            ['Espresso Mahogany Organza Lace Kaftan', 'espresso-mahogany-organza-kaftan', 'MKB-KF-402', $catMap['kaftans'], 27500, 24500, 12, 'Small,Medium,Large,XL,XXL', 'Pure Mahogany Silk Organza with Tonal Guipure Lace', 'Espresso Mahogany', 'Fluid deep mahogany organza kaftan silhouette accented with tonal floral lace cuffs and draped sleeves.', 'Rich, understated evening luxury with effortless movement and custom length options.', 'uploads/products/mkb-espresso-kaftan.jpg', json_encode(['uploads/products/mkb-espresso-kaftan.jpg']), 0, 1, 1, 0, 1, 5],

            // Sarees
            ['Jet Black Satin Silk Beaded Saree', 'jet-black-satin-silk-saree', 'MKB-SR-501', $catMap['sarees'], 36000, null, 9, 'Small,Medium,Large,XL,XXL', 'Pure Fluid Satin Silk with Hand-Beaded Scallop Edge', 'Jet Black', 'Ultra-fluid jet black satin silk saree finished with hand-sewn tonal black beadwork along the border and custom-fitted blouse.', 'Timeless cocktail glamour draped in liquid satin silk, stitched to your exact blouse measurements.', 'uploads/products/mkb-black-saree.jpg', json_encode(['uploads/products/mkb-black-saree.jpg']), 1, 1, 0, 1, 1, 5],

            // Bridal Couture (Made to Order)
            ['Crimson Velvet Noir Embellished Bridal', 'crimson-velvet-noir-bridal', 'MKB-BR-601', $catMap['bridal-couture-made-to-order'], 95000, null, 5, 'Small,Medium,Large,XL,XXL', 'Pure Crimson Silk Velvet with Hand-Worked Black Crystal Motifs', 'Deep Crimson Red', 'Dramatic crimson red silk velvet bridal & reception ensemble embellished with dimensional noir crystal floral appliqués and matching flared skirt.', 'A bold, unforgettable Made-to-Order StyleStudioByMKB bridal creation stitched to your exact measurements with bespoke consultation via WhatsApp.', 'uploads/products/mkb-crimson-velvet.jpg', json_encode(['uploads/products/mkb-crimson-velvet.jpg']), 1, 1, 0, 1, 1, 5],

            // Replicas
            ['Charcoal Noir Embroidered Chiffon Replica', 'charcoal-noir-chiffon-replica', 'MKB-RP-701', $catMap['replicas'], 16500, 14500, 16, 'Small,Medium,Large,XL,XXL', 'Embroidered Crinkle Chiffon with Organza Cutwork Border', 'Charcoal Grey Noir', 'A+ master replica in slate charcoal chiffon featuring intricate floral threadwork, beaded V-neckline, and embroidered net dupatta.', 'Designer-inspired festive elegance stitched to StyleStudioByMKB boutique finishing standards with optional custom measurements.', 'uploads/products/mkb-charcoal-chiffon.jpg', json_encode(['uploads/products/mkb-charcoal-chiffon.jpg']), 1, 1, 1, 0, 1, 5],

            // Festive Wear
            ['Midnight Navy Velvet Cutwork Festive Suit', 'midnight-navy-velvet-cutwork-festive-suit', 'MKB-FW-301', $catMap['festive-wear'], 36500, null, 14, 'Small,Medium,Large,XL,XXL', 'Pure Midnight Navy Micro Silk Velvet with Cutwork Jaal & Scalloped Chiffon Dupatta', 'Midnight Navy Blue', 'Opulent midnight navy silk velvet 3-piece festive suit featuring periwinkle-blue cutwork embroidery along the panels, cuffs & scalloped daman with matching velvet trouser and chiffon dupatta.', 'Part of our signature Festive Wear collection—crafted in plush midnight navy silk velvet with intricate architectural cutwork embroidery down the side panels, sleeves, and scalloped hem, paired with tailored velvet trousers and a scalloped navy chiffon dupatta. Available in S–XXL and custom inches worldwide.', 'uploads/products/mkb-festive-navy-1.jpg', json_encode(['uploads/products/mkb-festive-navy-1.jpg', 'uploads/products/mkb-festive-navy-2.jpg']), 1, 1, 0, 0, 1, 5],
            ['Peacock Teal Jacquard & Scalloped Lace Festive Suit', 'peacock-teal-jacquard-scalloped-lace-festive-suit', 'MKB-FW-302', $catMap['festive-wear'], 32500, null, 15, 'Small,Medium,Large,XL,XXL', 'Lustrous Floral Self-Jacquard Silk with Tonal Guipure Lace & Embroidered Dupatta', 'Peacock Teal', 'Jewel-toned peacock teal self-jacquard silk 3-piece adorned with tonal guipure lace neckline & scalloped daman, covered sleeve buttons, straight trouser & embroidered dupatta.', 'Effortless festive poise in luminous peacock teal floral jacquard silk, elevated with intricate tonal lace applique on the neckline, sleeves, and scalloped hemline, finished with a coordinated lace-cornered dupatta and tailored silk trouser.', 'uploads/products/mkb-festive-teal-1.jpg', json_encode(['uploads/products/mkb-festive-teal-1.jpg', 'uploads/products/mkb-festive-teal-2.jpg']), 1, 1, 0, 0, 1, 5],
            ['Royal Plum Jacquard Silk & Lace Festive Suit', 'royal-plum-jacquard-silk-lace-festive-suit', 'MKB-FW-303', $catMap['festive-wear'], 33500, null, 14, 'Small,Medium,Large,XL,XXL', 'Rich Royal Plum Self-Jacquard Silk with Tonal Lace & Floral Embroidered Chiffon Dupatta', 'Royal Plum Aubergine', 'Regal deep plum floral self-jacquard silk 3-piece featuring ornate tonal lace neckline & scalloped border daman, matching jacquard trouser & floral embroidered chiffon dupatta.', 'Tailored for evening celebrations and festive gatherings in sumptuous royal plum silk jacquard, detailed with rich tonal lace applique along the neckline and hem, covered cuff buttons, matching straight jacquard trousers, and a delicate floral-embroidered chiffon dupatta.', 'uploads/products/mkb-festive-plum-1.jpg', json_encode(['uploads/products/mkb-festive-plum-1.jpg', 'uploads/products/mkb-festive-plum-2.jpg']), 1, 1, 0, 0, 1, 5],
            ['Crimson Silk Noir Crystal Festive Suit', 'crimson-silk-noir-crystal-festive-suit', 'MKB-FW-304', $catMap['festive-wear'], 34500, null, 13, 'Small,Medium,Large,XL,XXL', 'Pure Crimson Raw Silk with Hand-Worked Noir Crystal Appliqués & Pintuck Palazzo', 'Deep Crimson & Noir', 'Statement crimson raw silk festive 3-piece embellished with dimensional jet-black beaded floral motifs, tie-keyhole neckline, pintuck wide-leg trouser & beaded crimson dupatta.', 'Bold modern luxury in lustrous crimson red raw silk, highlighted with hand-embellished jet-black crystal floral appliqués across the shirt and sleeves, paired with tailored pintuck wide-leg trousers and a black-beaded crimson silk dupatta.', 'uploads/products/mkb-festive-crimson-1.jpg', json_encode(['uploads/products/mkb-festive-crimson-1.jpg', 'uploads/products/mkb-festive-crimson-2.jpg']), 1, 1, 0, 0, 1, 5],
        ];

        $stmt = $pdo->prepare("INSERT INTO products (
            title, slug, sku, category_id, price, sale_price, stock, sizes, fabric, color,
            short_description, description, main_image, gallery_images,
            is_best_seller, is_new_arrival, is_sale, is_made_to_order, allow_custom_size, rating
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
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

        $stmtOrder->execute(['MKB-1001', 'Ayesha Tariq', 'ayesha.tariq@example.com', '0300-8451290', 'House 42-B, Phase 5, DHA', 'Lahore', '54792', 'Cash on Delivery (COD)', 63000, 0, 63000, 'Processing', 'Unpaid', 'Please deliver before Friday evening.']);
        $oid1 = (int)$pdo->lastInsertId();
        $stmtItem->execute([$oid1, 1, 'Rani Magenta Handwork Gharara', 'MKB-NA-001', 'uploads/products/mkb-magenta-gharara.jpg', 'Medium', '', 38500, 1, 38500]);
        $stmtItem->execute([$oid1, 2, 'Rani Pink Gota & Kiran Festive Suit', 'MKB-NA-002', 'uploads/products/mkb-rani-pink.jpg', 'Small', '', 24500, 1, 24500]);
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
            'MKB-CUST-1001', 'Crimson Velvet Noir Embellished Bridal', 'Bridal Couture (Made to Order)', 'Hira Salman',
            'hira.salman@example.com', '0325-4724620', 'Lahore', 'Phase 5, DHA', 'Medium',
            '15', '10', '20.5', '19', '21', '23', '25', '46', '24', '14', '12', '6.5', '39.5', 'Half',
            'Pure Crimson Silk Velvet', 'Deep Crimson with Noir Crystal Work', '2027-01-15',
            'PKR 60,000 - 120,000', 'Full fitted sleeves and scalloped organza dupatta.',
            'uploads/products/mkb-crimson-velvet.jpg', 95000, 'In Stitching', 'Confirmed via WhatsApp.'
        ]);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM product_reviews")->fetchColumn() === 0) {
        $stmtRev = $pdo->prepare("INSERT INTO product_reviews (product_id, reviewer_name, reviewer_city, rating, review_title, review_text) VALUES (?, ?, ?, ?, ?, ?)");
        $seedReviews = [
            [1, 'Maham Siddiqui', 'Lahore', 5, 'Stunning color & handwork!', 'The rani magenta shade looks even richer in person. Got it stitched to my custom measurements and the fitting was spotless.'],
            [1, 'Sana Farooq', 'Islamabad', 5, 'Worth every rupee', 'Ordered for my sister’s dholki. The organza dupatta and gota finishing look genuinely couture.'],
            [2, 'Areeba Khan', 'Karachi', 5, 'Vibrant festive pink', 'Super comfortable raw silk and beautiful kiran detailing. Fast delivery and helpful WhatsApp guidance.'],
            [5, 'Hina Jawad', 'Lahore', 5, 'Dreamy lilac tissue silk!', 'The floral embroidery and scalloped organza daman look even more luxurious in person. Everyone asked where my formal was from!'],
            [6, 'Noor Fatima', 'Rawalpindi', 5, 'Stunning champagne-navy ombré', 'Used the official size chart for Medium and the zardozi neckline & ombré dye came out flawless.'],
            [14, 'Zoya Ahmed', 'Karachi', 5, 'Showstopper bridal velvet', 'Bespoke stitching was handled seamlessly over WhatsApp. Felt like royalty on my reception night.']
        ];
        foreach ($seedReviews as $rv) {
            $stmtRev->execute($rv);
        }
    }
}
