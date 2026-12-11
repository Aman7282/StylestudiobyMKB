<?php
$pageTitle = 'Categories, Boutique WhatsApp & Settings';
require_once __DIR__ . '/includes/admin-header.php';

$msg = '';
$errMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errMsg = 'Security token mismatch. Please refresh and try again.';
    } elseif (isset($_POST['save_settings']) && is_array($_POST['settings'] ?? null)) {
        $stmt = $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($_POST['settings'] as $k => $v) {
            $stmt->execute([$k, trim($v)]);
        }
        $msg = 'Settings & Boutique WhatsApp numbers saved.';
    } elseif (isset($_POST['save_home_cat_section'])) {
        $stmt = $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)");
        $layout = in_array($_POST['cat_section_layout'] ?? 'mosaic', ['mosaic', 'grid', 'carousel'], true) ? $_POST['cat_section_layout'] : 'mosaic';
        $updates = [
            'cat_section_eyebrow' => trim($_POST['cat_section_eyebrow'] ?? ''),
            'cat_section_title' => trim($_POST['cat_section_title'] ?? 'Shop By Category') ?: 'Shop By Category',
            'cat_section_subtitle' => trim($_POST['cat_section_subtitle'] ?? ''),
            'cat_section_layout' => $layout,
            'cat_featured_only' => !empty($_POST['cat_featured_only']) ? '1' : '0',
            'cat_hide_empty' => !empty($_POST['cat_hide_empty']) ? '1' : '0',
        ];
        foreach ($updates as $k => $v) {
            $stmt->execute([$k, $v]);
        }
        $msg = 'Homepage "Shop By Category" section settings updated.';
    } elseif (isset($_POST['save_category']) || isset($_POST['add_category'])) {
        $catId = (int)($_POST['cat_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        if ($name !== '') {
            $subtitle = trim($_POST['subtitle'] ?? '');
            $buttonText = trim($_POST['button_text'] ?? 'Shop Now') ?: 'Shop Now';
            $sortOrder = (int)($_POST['sort_order'] ?? 1);
            $showOnHome = !empty($_POST['show_on_home']) ? 1 : 0;
            $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
            $isMto = !empty($_POST['is_made_to_order']) ? 1 : 0;
            $libCatImg = sanitizeLocalAssetPath($_POST['cat_library_image'] ?? '');
            $uploadedImage = isset($_FILES['cat_image']) ? handleImageUpload($_FILES['cat_image'], 'categories') : null;

            if ($catId > 0) {
                $curStmt = $pdo->prepare("SELECT image FROM categories WHERE id = ?");
                $curStmt->execute([$catId]);
                $existingImg = $curStmt->fetchColumn() ?: 'uploads/products/mkb-formal-lilac-1.jpg';
                $finalImg = $uploadedImage ?: ($libCatImg ?: $existingImg);
                $pdo->prepare("UPDATE categories SET name = ?, subtitle = ?, button_text = ?, image = ?, is_featured = ?, is_made_to_order = ?, show_on_home = ?, sort_order = ? WHERE id = ?")
                    ->execute([$name, $subtitle, $buttonText, $finalImg, $isFeatured, $isMto, $showOnHome, $sortOrder, $catId]);
                $msg = 'Category "' . $name . '" updated.';
            } else {
                $baseSlug = slugify($name);
                $slug = $baseSlug;
                $chk = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = ?");
                $chk->execute([$slug]);
                if ((int)$chk->fetchColumn() > 0) {
                    $slug = $baseSlug . '-' . time();
                }
                $finalImg = $uploadedImage ?: ($libCatImg ?: 'uploads/products/mkb-formal-lilac-1.jpg');
                $pdo->prepare("INSERT INTO categories (name, slug, subtitle, button_text, image, is_featured, is_made_to_order, show_on_home, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$name, $slug, $subtitle, $buttonText, $finalImg, $isFeatured, $isMto, $showOnHome, $sortOrder]);
                $msg = 'Category "' . $name . '" added.';
            }
        }
    } elseif (isset($_POST['delete_cat_id'])) {
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([(int)$_POST['delete_cat_id']]);
        $msg = 'Category deleted.';
    } elseif (isset($_POST['change_password'])) {
        $curPass = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confPass = (string)($_POST['confirm_password'] ?? '');
        $adminId = (int)($_SESSION['mkb_admin_id'] ?? 0);
        $aStmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
        $aStmt->execute([$adminId]);
        $adm = $aStmt->fetch();
        if (!$adm || !password_verify($curPass, $adm['password_hash'])) {
            $errMsg = 'Current admin password is incorrect.';
        } elseif (strlen($newPass) < 8) {
            $errMsg = 'New password must be at least 8 characters long.';
        } elseif ($newPass !== $confPass) {
            $errMsg = 'New password and confirmation do not match.';
        } else {
            $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?")
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), $adminId]);
            session_regenerate_id(true);
            $msg = 'Admin password updated securely.';
        }
    }
}

$settings = [];
foreach ($pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll() as $r) {
    $settings[$r['setting_key']] = $r['setting_value'];
}
$categories = getCategories();
$editCat = null;
if (!empty($_GET['edit_cat'])) {
    $eid = (int)$_GET['edit_cat'];
    foreach ($categories as $c) {
        if ((int)$c['id'] === $eid) {
            $editCat = $c;
            break;
        }
    }
}
?>
<?php if ($errMsg): ?><div class="admin-alert error"><?php echo htmlspecialchars($errMsg); ?></div><?php endif; ?>
<?php if ($msg): ?><div class="admin-alert success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

<div class="admin-dashboard-grid">
    <div class="admin-card">
        <div class="admin-card-header"><h2>Store &amp; Boutique WhatsApp Assistance</h2></div>
        <form method="POST">
            <?php echo csrfField(); ?>
            <input type="hidden" name="save_settings" value="1">
            <div class="admin-form-row-2">
                <div class="admin-form-group"><label>Website Name</label><input type="text" name="settings[site_name]" value="<?php echo htmlspecialchars($settings['site_name'] ?? 'StyleStudioByMKB'); ?>"></div>
                <div class="admin-form-group"><label>Shipping Fee (0 = Free)</label><input type="number" name="settings[shipping_fee]" value="<?php echo htmlspecialchars($settings['shipping_fee'] ?? '0'); ?>"></div>
            </div>
            <div class="admin-form-group"><label>Official WhatsApp &amp; Phone Number</label><input type="text" name="settings[whatsapp_1]" value="<?php echo htmlspecialchars($settings['whatsapp_1'] ?? '+92 325 4724620'); ?>"></div>
            <div class="admin-form-group"><label>WhatsApp Concierge Label</label><input type="text" name="settings[whatsapp_1_label]" value="<?php echo htmlspecialchars($settings['whatsapp_1_label'] ?? 'StyleStudioByMKB Official WhatsApp Concierge'); ?>"></div>
            <div class="admin-form-group"><label>Store Contact Phone</label><input type="text" name="settings[phone]" value="<?php echo htmlspecialchars($settings['phone'] ?? '+92 325 4724620'); ?>"></div>
            <div class="admin-form-group"><label>Hero Headline</label><input type="text" name="settings[hero_title]" value="<?php echo htmlspecialchars($settings['hero_title'] ?? ''); ?>"></div>
            <div class="admin-form-group"><label>Address</label><input type="text" name="settings[address]" value="<?php echo htmlspecialchars($settings['address'] ?? ''); ?>"></div>
            <button type="submit" class="admin-btn admin-btn-primary">Save Store Settings</button>
        </form>
    </div>

    <div class="admin-card">
        <div class="admin-card-header"><h2>Homepage "Shop By Category" Design</h2></div>
        <form method="POST">
            <?php echo csrfField(); ?>
            <input type="hidden" name="save_home_cat_section" value="1">
            <div class="admin-form-group"><label>Eyebrow Label (Above Title)</label><input type="text" name="cat_section_eyebrow" value="<?php echo htmlspecialchars($settings['cat_section_eyebrow'] ?? 'CURATED BY ATELIER MKB'); ?>" placeholder="CURATED BY ATELIER MKB"></div>
            <div class="admin-form-group"><label>Section Heading (H2)</label><input type="text" name="cat_section_title" value="<?php echo htmlspecialchars($settings['cat_section_title'] ?? 'Shop By Category'); ?>" required></div>
            <div class="admin-form-group"><label>Section Subtitle</label><textarea name="cat_section_subtitle" rows="2"><?php echo htmlspecialchars($settings['cat_section_subtitle'] ?? 'From Ready-to-Ship Pret to Made-to-Order Formals, Kaftans, Sarees, Bridal Couture & Replicas.'); ?></textarea></div>
            <div class="admin-form-group">
                <label>Homepage Display Layout</label>
                <?php $curLayout = $settings['cat_section_layout'] ?? 'mosaic'; ?>
                <select name="cat_section_layout">
                    <option value="mosaic" <?php echo $curLayout === 'mosaic' ? 'selected' : ''; ?>>Editorial Spotlight Mosaic (Featured Bento + Cards)</option>
                    <option value="grid" <?php echo $curLayout === 'grid' ? 'selected' : ''; ?>>Classic Uniform Grid (3 Columns Desktop / 2 Mobile)</option>
                    <option value="carousel" <?php echo $curLayout === 'carousel' ? 'selected' : ''; ?>>Interactive Slider Carousel</option>
                </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">
                <label class="admin-checkbox"><input type="checkbox" name="cat_featured_only" value="1" <?php echo ($settings['cat_featured_only'] ?? '0') === '1' ? 'checked' : ''; ?>> Show ONLY Featured Categories on Homepage</label>
                <label class="admin-checkbox"><input type="checkbox" name="cat_hide_empty" value="1" <?php echo ($settings['cat_hide_empty'] ?? '0') === '1' ? 'checked' : ''; ?>> Automatically hide categories with 0 products</label>
            </div>
            <button type="submit" class="admin-btn admin-btn-primary">Save Category Section Design</button>
        </form>
    </div>

    <div class="admin-card" style="grid-column: 1 / -1;">
        <div class="admin-card-header">
            <h2>Dynamic Homepage Categories (<?php echo count($categories); ?>)</h2>
            <?php if ($editCat): ?>
                <a href="settings.php" class="admin-btn admin-btn-sm">+ Add New Category Instead</a>
            <?php endif; ?>
        </div>

        <div style="overflow-x:auto;margin-bottom:28px;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Category &amp; Subtitle</th>
                        <th>CTA Button</th>
                        <th>Order</th>
                        <th>Homepage Visibility &amp; Badges</th>
                        <th>Products</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $c):
                        $cShowHome = !array_key_exists('show_on_home', $c) || (int)$c['show_on_home'] === 1;
                    ?>
                        <tr>
                            <td>
                                <img src="<?php echo htmlspecialchars(assetUrl($c['image'])); ?>" alt="" style="width:46px;height:60px;object-fit:cover;object-position:top;border-radius:8px;border:1px solid #e5e1d8;">
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($c['name']); ?></strong>
                                <?php if (!empty($c['subtitle'])): ?>
                                    <div style="font-size:12px;color:#666;max-width:260px;"><?php echo htmlspecialchars($c['subtitle']); ?></div>
                                <?php endif; ?>
                                <div style="font-size:11px;color:#999;">/shop.php?category=<?php echo htmlspecialchars($c['slug']); ?></div>
                            </td>
                            <td><span style="font-size:12px;padding:3px 9px;border-radius:999px;background:#f4f2ee;border:1px solid #e0dcd3;"><?php echo htmlspecialchars($c['button_text'] ?: 'Shop Now'); ?></span></td>
                            <td><strong>#<?php echo (int)$c['sort_order']; ?></strong></td>
                            <td>
                                <div style="display:flex;flex-wrap:wrap;gap:5px;">
                                    <?php if ($cShowHome): ?>
                                        <span style="font-size:11px;padding:2px 8px;border-radius:999px;background:#e6f4ea;color:#137333;font-weight:600;">Visible on Home</span>
                                    <?php else: ?>
                                        <span style="font-size:11px;padding:2px 8px;border-radius:999px;background:#f3f3f3;color:#777;">Hidden on Home</span>
                                    <?php endif; ?>
                                    <?php if (!empty($c['is_featured'])): ?>
                                        <span style="font-size:11px;padding:2px 8px;border-radius:999px;background:#161616;color:#f3dfba;font-weight:600;">★ Featured</span>
                                    <?php endif; ?>
                                    <?php if (!empty($c['is_made_to_order'])): ?>
                                        <span style="font-size:11px;padding:2px 8px;border-radius:999px;background:#f5efe4;color:#6b5229;">Made to Order</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo (int)$c['product_count']; ?></td>
                            <td>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <a href="settings.php?edit_cat=<?php echo (int)$c['id']; ?>#catEditorCard" class="admin-btn admin-btn-sm">Edit</a>
                                    <form method="POST" onsubmit="return confirm('Delete category?');">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="delete_cat_id" value="<?php echo (int)$c['id']; ?>">
                                        <button type="submit" class="admin-btn admin-btn-sm admin-btn-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div id="catEditorCard" style="background:#faf9f6;border:1px solid #e7e2d9;border-radius:14px;padding:20px;">
            <h3 style="margin:0 0 14px;font-size:17px;">
                <?php echo $editCat ? 'Edit Category: ' . htmlspecialchars($editCat['name']) : 'Add New Category'; ?>
            </h3>
            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                <input type="hidden" name="save_category" value="1">
                <input type="hidden" name="cat_id" value="<?php echo $editCat ? (int)$editCat['id'] : 0; ?>">
                <input type="hidden" name="cat_library_image" id="catLibraryImgInput" value="">
                <div class="admin-form-row-2">
                    <div class="admin-form-group"><label>Category Name *</label><input type="text" name="name" required value="<?php echo htmlspecialchars($editCat['name'] ?? ''); ?>" placeholder="e.g. Festive Wear"></div>
                    <div class="admin-form-group"><label>CTA Button Text</label><input type="text" name="button_text" value="<?php echo htmlspecialchars($editCat['button_text'] ?? 'Shop Now'); ?>" placeholder="e.g. Explore Festive"></div>
                </div>
                <div class="admin-form-row-2">
                    <div class="admin-form-group"><label>Editorial Subtitle</label><input type="text" name="subtitle" value="<?php echo htmlspecialchars($editCat['subtitle'] ?? ''); ?>" placeholder="Short catchy tagline for homepage card"></div>
                    <div class="admin-form-group"><label>Display Order (1 = First)</label><input type="number" name="sort_order" min="1" value="<?php echo htmlspecialchars((string)($editCat['sort_order'] ?? (count($categories) + 1))); ?>"></div>
                </div>
                <div class="admin-form-group">
                    <label>Category Showcase Photo (Portrait 3:4 recommended)</label>
                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
                        <img id="catImgPreview" src="<?php echo ($editCat && !empty($editCat['image'])) ? htmlspecialchars(assetUrl($editCat['image'])) : ''; ?>" alt="" style="width:54px;height:70px;object-fit:cover;object-position:top;border-radius:8px;border:1px solid #ddd;<?php echo (!$editCat || empty($editCat['image'])) ? 'display:none;' : ''; ?>">
                        <div>
                            <div id="catLibraryImgLabel"></div>
                            <button type="button" class="admin-btn admin-btn-outline admin-btn-sm js-open-media-library"
                                data-mode="single" data-default-folder="all"
                                data-target-input="catLibraryImgInput" data-target-preview="catImgPreview" data-target-label="catLibraryImgLabel">
                                <i class="las la-images"></i> Choose from Website Library
                            </button>
                        </div>
                    </div>
                    <input type="file" name="cat_image" accept="image/jpeg,image/png,image/webp,image/gif">
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:18px;margin:12px 0 18px;">
                    <label class="admin-checkbox"><input type="checkbox" name="show_on_home" value="1" <?php echo (!$editCat || !isset($editCat['show_on_home']) || (int)$editCat['show_on_home'] === 1) ? 'checked' : ''; ?>> Show on Homepage</label>
                    <label class="admin-checkbox"><input type="checkbox" name="is_featured" value="1" <?php echo ($editCat && !empty($editCat['is_featured'])) ? 'checked' : ''; ?>> Featured Spotlight (Larger Bento Card)</label>
                    <label class="admin-checkbox"><input type="checkbox" name="is_made_to_order" value="1" <?php echo ($editCat && !empty($editCat['is_made_to_order'])) ? 'checked' : ''; ?>> Made to Order Badge</label>
                </div>
                <div style="display:flex;gap:10px;align-items:center;">
                    <button type="submit" class="admin-btn admin-btn-primary"><?php echo $editCat ? 'Update Category' : 'Add Category'; ?></button>
                    <?php if ($editCat): ?>
                        <a href="settings.php" class="admin-btn">Cancel Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="admin-card" style="grid-column: 1 / -1;">
        <div class="admin-card-header"><h2><i class="las la-shield-alt"></i> Admin Security &amp; Password</h2></div>
        <form method="POST">
            <?php echo csrfField(); ?>
            <input type="hidden" name="change_password" value="1">
            <div class="admin-form-row-3">
                <div class="admin-form-group"><label>Current Password *</label><input type="password" name="current_password" required autocomplete="current-password"></div>
                <div class="admin-form-group"><label>New Password (Min 8 chars) *</label><input type="password" name="new_password" required minlength="8" autocomplete="new-password"></div>
                <div class="admin-form-group"><label>Confirm New Password *</label><input type="password" name="confirm_password" required minlength="8" autocomplete="new-password"></div>
            </div>
            <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm">Update Admin Password</button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
