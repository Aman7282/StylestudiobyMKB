<?php
$pageTitle = 'Categories, Boutique WhatsApp & Settings';
require_once __DIR__ . '/includes/admin-header.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_settings']) && is_array($_POST['settings'] ?? null)) {
        $stmt = $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($_POST['settings'] as $k => $v) {
            $stmt->execute([$k, trim($v)]);
        }
        $msg = 'Settings & Boutique WhatsApp numbers saved.';
    } elseif (isset($_POST['add_category'])) {
        $name = trim($_POST['name'] ?? '');
        if ($name !== '') {
            $slug = slugify($name);
            $pdo->prepare("INSERT INTO categories (name, slug, subtitle, image, is_made_to_order, sort_order) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$name, $slug, trim($_POST['subtitle'] ?? ''), 'uploads/banners/cat-eid-edits-1.jpg', !empty($_POST['is_made_to_order']) ? 1 : 0, (int)($_POST['sort_order'] ?? 9)]);
            $msg = 'Category added.';
        }
    } elseif (isset($_POST['delete_cat_id'])) {
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([(int)$_POST['delete_cat_id']]);
        $msg = 'Category deleted.';
    }
}

$settings = [];
foreach ($pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll() as $r) {
    $settings[$r['setting_key']] = $r['setting_value'];
}
$categories = getCategories();
?>
<?php if ($msg): ?><div class="admin-alert success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

<div class="admin-dashboard-grid">
    <div class="admin-card">
        <div class="admin-card-header"><h2>Store &amp; Boutique WhatsApp Assistance</h2></div>
        <form method="POST">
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
            <button type="submit" class="admin-btn admin-btn-primary">Save Settings</button>
        </form>
    </div>

    <div class="admin-card">
        <div class="admin-card-header"><h2>Shop MKB Categories (<?php echo count($categories); ?>)</h2></div>
        <table class="admin-table mb-25">
            <thead><tr><th>Name</th><th>Products</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($c['name']); ?></strong></td>
                        <td><?php echo (int)$c['product_count']; ?></td>
                        <td><form method="POST" onsubmit="return confirm('Delete category?');"><input type="hidden" name="delete_cat_id" value="<?php echo (int)$c['id']; ?>"><button type="submit" class="admin-btn admin-btn-sm admin-btn-danger">Delete</button></form></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <form method="POST">
            <input type="hidden" name="add_category" value="1">
            <div class="admin-form-group"><label>Add Category</label><input type="text" name="name" required placeholder="Category Name"></div>
            <div class="admin-form-group"><label>Subtitle</label><input type="text" name="subtitle" placeholder="Short description"></div>
            <label class="admin-checkbox"><input type="checkbox" name="is_made_to_order" value="1"> Made to Order</label>
            <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm mt-10">Add Category</button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
