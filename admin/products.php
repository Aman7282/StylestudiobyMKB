<?php
$pageTitle = 'Products & Catalog Management';
require_once __DIR__ . '/includes/admin-header.php';

$msg = '';
$errMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errMsg = 'Security token mismatch. Please refresh the page and try again.';
    } elseif (isset($_POST['save_product'])) {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $slug = slugify($title);
        $sku = trim($_POST['sku'] ?? '');
        $catId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $price = (float)($_POST['price'] ?? 0);
        $salePrice = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
        $stock = max(0, (int)($_POST['stock'] ?? 10));
        $sizes = trim($_POST['sizes'] ?? 'Small,Medium,Large,XL,XXL');
        $fabric = trim($_POST['fabric'] ?? '');
        $color = trim($_POST['color'] ?? '');
        $shortDesc = trim($_POST['short_description'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $isBest = !empty($_POST['is_best_seller']) ? 1 : 0;
        $isNew = !empty($_POST['is_new_arrival']) ? 1 : 0;
        $isSale = (!empty($_POST['is_sale']) || ($salePrice && $salePrice < $price)) ? 1 : 0;
        $isMto = !empty($_POST['is_made_to_order']) ? 1 : 0;
        $allowCustom = !empty($_POST['allow_custom_size']) ? 1 : 0;

        // Collect dynamic product FAQs from backend form
        $faqQuestions = $_POST['faq_q'] ?? [];
        $faqAnswers = $_POST['faq_a'] ?? [];
        $faqs = [];
        if (is_array($faqQuestions) && is_array($faqAnswers)) {
            for ($i = 0; $i < count($faqQuestions); $i++) {
                $q = trim((string)($faqQuestions[$i] ?? ''));
                $a = trim((string)($faqAnswers[$i] ?? ''));
                if ($q !== '' && $a !== '') {
                    $faqs[] = ['question' => $q, 'answer' => $a];
                }
            }
        }
        $faqsJson = json_encode($faqs, JSON_UNESCAPED_UNICODE);

        // Main photo priority: newly uploaded file > chosen website library photo > existing photo
        $existingSafe = sanitizeLocalAssetPath($_POST['existing_main_image'] ?? '') ?: 'uploads/products/mkb-formal-lilac-1.jpg';
        $libMainSafe = sanitizeLocalAssetPath($_POST['library_main_image'] ?? '');
        $mainImg = $libMainSafe ?: $existingSafe;
        if (!empty($_FILES['main_image']['tmp_name'])) {
            $up = handleImageUpload($_FILES['main_image'], 'products');
            if ($up) $mainImg = $up;
        }

        // Preserve existing gallery images (minus removed ones) + append chosen website library photos + newly uploaded gallery photos
        $existingGallery = [];
        if ($id > 0) {
            $gSt = $pdo->prepare("SELECT gallery_images, video_url FROM products WHERE id = ?");
            $gSt->execute([$id]);
            $prevRow = $gSt->fetch();
            if ($prevRow && !empty($prevRow['gallery_images'])) {
                $decG = json_decode($prevRow['gallery_images'], true);
                if (is_array($decG)) $existingGallery = $decG;
            }
            $videoUrl = $prevRow['video_url'] ?? '';
        } else {
            $videoUrl = '';
        }

        $removeGallery = is_array($_POST['remove_gallery'] ?? null) ? $_POST['remove_gallery'] : [];
        $galleryList = array_values(array_filter($existingGallery, function ($g) use ($removeGallery) {
            return !in_array($g, $removeGallery, true);
        }));
        array_unshift($galleryList, $mainImg);

        if (!empty($_POST['library_gallery']) && is_array($_POST['library_gallery'])) {
            foreach ($_POST['library_gallery'] as $libPath) {
                $safeG = sanitizeLocalAssetPath((string)$libPath);
                if ($safeG) $galleryList[] = $safeG;
            }
        }

        if (!empty($_FILES['gallery_images']['name']) && is_array($_FILES['gallery_images']['name'])) {
            $cnt = min(15, count($_FILES['gallery_images']['name']));
            for ($i = 0; $i < $cnt; $i++) {
                if (!empty($_FILES['gallery_images']['tmp_name'][$i])) {
                    $oneFile = [
                        'name' => $_FILES['gallery_images']['name'][$i],
                        'type' => $_FILES['gallery_images']['type'][$i],
                        'tmp_name' => $_FILES['gallery_images']['tmp_name'][$i],
                        'error' => $_FILES['gallery_images']['error'][$i],
                        'size' => $_FILES['gallery_images']['size'][$i]
                    ];
                    $upG = handleImageUpload($oneFile, 'products');
                    if ($upG) $galleryList[] = $upG;
                }
            }
        }
        $galleryJson = json_encode(array_values(array_unique($galleryList)));

        // Product video: uploaded file > pasted safe URL > existing (unless remove_video checked)
        if (!empty($_POST['remove_video'])) $videoUrl = '';
        if (!empty(trim($_POST['video_url'] ?? ''))) {
            $safeV = sanitizeVideoUrl($_POST['video_url']);
            if ($safeV !== '') $videoUrl = $safeV;
        }
        if (!empty($_FILES['product_video']['tmp_name'])) {
            $upV = handleVideoUpload($_FILES['product_video'], 'videos');
            if ($upV) $videoUrl = $upV;
        }

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE products SET title=?, slug=?, sku=?, category_id=?, price=?, sale_price=?, stock=?, sizes=?, fabric=?, color=?, short_description=?, description=?, main_image=?, gallery_images=?, video_url=?, faqs_json=?, is_best_seller=?, is_new_arrival=?, is_sale=?, is_made_to_order=?, allow_custom_size=? WHERE id=?");
            $stmt->execute([$title, $slug, $sku, $catId, $price, $salePrice, $stock, $sizes, $fabric, $color, $shortDesc, $desc, $mainImg, $galleryJson, $videoUrl, $faqsJson, $isBest, $isNew, $isSale, $isMto, $allowCustom, $id]);
            $msg = 'Product, gallery & video updated successfully.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (title, slug, sku, category_id, price, sale_price, stock, sizes, fabric, color, short_description, description, main_image, gallery_images, video_url, faqs_json, is_best_seller, is_new_arrival, is_sale, is_made_to_order, allow_custom_size) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $slug, $sku, $catId, $price, $salePrice, $stock, $sizes, $fabric, $color, $shortDesc, $desc, $mainImg, $galleryJson, $videoUrl, $faqsJson, $isBest, $isNew, $isSale, $isMto, $allowCustom]);
            $msg = 'Product, gallery & video published successfully.';
        }
    } elseif (isset($_POST['delete_id'])) {
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([(int)$_POST['delete_id']]);
        $msg = 'Product deleted.';
    }
}

$categories = getCategories();
$editProd = null;
$editFaqs = [];
if (!empty($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $st->execute([(int)$_GET['edit']]);
    $editProd = $st->fetch();
    if ($editProd && !empty($editProd['faqs_json'])) {
        $dec = json_decode($editProd['faqs_json'], true);
        if (is_array($dec)) $editFaqs = $dec;
    }
}
$showForm = (isset($_GET['action']) && $_GET['action'] === 'new') || $editProd;
$products = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
?>
<?php if ($errMsg): ?><div class="admin-alert error"><?php echo htmlspecialchars($errMsg); ?></div><?php endif; ?>
<?php if ($msg): ?><div class="admin-alert success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

<?php if ($showForm): ?>
<div class="admin-card mb-25">
    <div class="admin-card-header"><h2><?php echo $editProd ? 'Edit Product & FAQs' : 'Add New Product'; ?></h2><a href="<?php echo assetUrl('admin/products.php'); ?>" class="admin-btn admin-btn-outline admin-btn-sm">&larr; Back to List</a></div>
    <form method="POST" enctype="multipart/form-data">
        <?php echo csrfField(); ?>
        <input type="hidden" name="save_product" value="1">
        <input type="hidden" name="id" value="<?php echo (int)($editProd['id'] ?? 0); ?>">
        <input type="hidden" name="existing_main_image" value="<?php echo htmlspecialchars($editProd['main_image'] ?? 'uploads/products/mkb-formal-lilac-1.jpg'); ?>">
        <input type="hidden" name="library_main_image" id="libraryMainImgInput" value="">
        <div class="admin-form-grid-2">
            <div>
                <div class="admin-form-group"><label>Product Title *</label><input type="text" name="title" required value="<?php echo htmlspecialchars($editProd['title'] ?? ''); ?>" placeholder="e.g. Royal Rose Tissue Formal"></div>
                <div class="admin-form-row-2">
                    <div class="admin-form-group"><label>Category *</label><select name="category_id" required><?php foreach ($categories as $c): ?><option value="<?php echo (int)$c['id']; ?>" <?php echo ((int)($editProd['category_id'] ?? 0) === (int)$c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option><?php endforeach; ?></select></div>
                    <div class="admin-form-group"><label>SKU</label><input type="text" name="sku" value="<?php echo htmlspecialchars($editProd['sku'] ?? ''); ?>" placeholder="e.g. MKB-FM-210"></div>
                </div>
                <div class="admin-form-row-3">
                    <div class="admin-form-group"><label>Price (PKR) *</label><input type="number" step="0.01" name="price" required value="<?php echo htmlspecialchars($editProd['price'] ?? ''); ?>"></div>
                    <div class="admin-form-group"><label>Sale Price</label><input type="number" step="0.01" name="sale_price" value="<?php echo htmlspecialchars($editProd['sale_price'] ?? ''); ?>"></div>
                    <div class="admin-form-group"><label>Stock</label><input type="number" name="stock" value="<?php echo (int)($editProd['stock'] ?? 15); ?>"></div>
                </div>
                <div class="admin-form-row-2">
                    <div class="admin-form-group"><label>Sizes</label><input type="text" name="sizes" value="<?php echo htmlspecialchars($editProd['sizes'] ?? 'Small,Medium,Large,XL,XXL'); ?>"></div>
                    <div class="admin-form-group"><label>Color</label><input type="text" name="color" value="<?php echo htmlspecialchars($editProd['color'] ?? ''); ?>"></div>
                </div>
                <div class="admin-form-group"><label>Fabric</label><input type="text" name="fabric" value="<?php echo htmlspecialchars($editProd['fabric'] ?? 'Pure Organza & Raw Silk'); ?>"></div>
                <div class="admin-form-group"><label>Short Description</label><textarea name="short_description" rows="2"><?php echo htmlspecialchars($editProd['short_description'] ?? ''); ?></textarea></div>
                <div class="admin-form-group"><label>Full Description</label><textarea name="description" rows="3"><?php echo htmlspecialchars($editProd['description'] ?? ''); ?></textarea></div>

                <!-- Dynamic Product FAQ Builder -->
                <div class="admin-flags-box mt-20">
                    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
                        <div>
                            <span class="flags-heading" style="margin-bottom:2px;"><i class="las la-question-circle"></i> Product FAQ Section (Optional)</span>
                            <small class="text-muted">Add custom questions &amp; answers for this product. If left blank, default boutique FAQs are shown.</small>
                        </div>
                        <div style="display:flex; gap:6px;">
                            <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" id="loadDefaultFaqsBtn">Pre-fill Starter FAQs</button>
                            <button type="button" class="admin-btn admin-btn-primary admin-btn-sm" id="addFaqRowBtn">+ Add FAQ</button>
                        </div>
                    </div>

                    <div id="faqBuilderList" style="display:flex; flex-direction:column; gap:12px;">
                        <?php
                        $rowsToRender = !empty($editFaqs) ? $editFaqs : [['question' => '', 'answer' => '']];
                        foreach ($rowsToRender as $fq):
                        ?>
                        <div class="admin-faq-row" style="background:#fff; border:1px solid #cbd5e1; border-radius:10px; padding:12px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                <strong style="font-size:12px; color:#475569;">FAQ Item</strong>
                                <button type="button" class="admin-btn admin-btn-danger admin-btn-sm js-remove-faq" style="padding:3px 8px; font-size:11px;">Remove</button>
                            </div>
                            <div class="admin-form-group" style="margin-bottom:8px;">
                                <input type="text" name="faq_q[]" placeholder="Question (e.g. What is the delivery time for this outfit?)" value="<?php echo htmlspecialchars($fq['question'] ?? ''); ?>">
                            </div>
                            <div class="admin-form-group" style="margin-bottom:0;">
                                <textarea name="faq_a[]" rows="2" placeholder="Answer..."><?php echo htmlspecialchars($fq['answer'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div>
                <div class="admin-upload-box mb-25">
                    <span class="upload-box-label">Main Product Photo</span>
                    <div class="image-preview-area">
                        <img id="mainImgPreview" src="<?php echo htmlspecialchars(assetUrl($editProd['main_image'] ?? 'uploads/products/mkb-formal-lilac-1.jpg')); ?>" alt="" style="<?php echo empty($editProd['main_image']) ? 'display:none;' : ''; ?>">
                    </div>
                    <div id="libraryMainImgLabel"></div>
                    <div class="mkb-lib-actions-row">
                        <button type="button" class="admin-btn admin-btn-outline admin-btn-sm js-open-media-library"
                            data-mode="single" data-default-folder="products"
                            data-target-input="libraryMainImgInput" data-target-preview="mainImgPreview" data-target-label="libraryMainImgLabel">
                            <i class="las la-images"></i> Choose from Website Library
                        </button>
                    </div>
                    <div style="margin-top:8px;">
                        <small class="text-muted" style="display:block;margin-bottom:4px;">Or upload a new photo from your device:</small>
                        <input type="file" name="main_image" accept="image/jpeg,image/png,image/webp,image/gif">
                    </div>
                </div>
                <div class="admin-upload-box mb-25">
                    <span class="upload-box-label">Product Gallery Photos (Multiple)</span>
                    <?php
                    $editGal = !empty($editProd['gallery_images']) ? json_decode($editProd['gallery_images'], true) : [];
                    if (is_array($editGal) && count($editGal) > 0): ?>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
                            <?php foreach ($editGal as $gItem): ?>
                                <label style="display:flex;flex-direction:column;align-items:center;gap:4px;font-size:11px;cursor:pointer;">
                                    <img src="<?php echo htmlspecialchars(assetUrl($gItem)); ?>" alt="" style="width:54px;height:72px;object-fit:cover;border-radius:6px;border:1px solid #cbd5e1;">
                                    <span><input type="checkbox" name="remove_gallery[]" value="<?php echo htmlspecialchars($gItem); ?>"> Remove</span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div id="libraryGallerySelectedWrap" class="mkb-lib-gallery-chips"></div>
                    <div class="mkb-lib-actions-row" style="margin-bottom:8px;">
                        <button type="button" class="admin-btn admin-btn-outline admin-btn-sm js-open-media-library"
                            data-mode="multi" data-default-folder="products"
                            data-gallery-list="libraryGallerySelectedWrap" data-gallery-field="library_gallery[]">
                            <i class="las la-images"></i> + Add from Website Library
                        </button>
                    </div>
                    <input type="file" name="gallery_images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                    <small class="text-muted" style="display:block;margin-top:6px;">Select photos from Website Media Library or upload multiple extra angle / detail photos.</small>
                </div>
                <div class="admin-upload-box mb-25">
                    <span class="upload-box-label"><i class="las la-video"></i> Product Video (Gallery Option)</span>
                    <?php if (!empty($editProd['video_url'])):
                        $vPreview = (strpos($editProd['video_url'], 'http') === 0) ? $editProd['video_url'] : assetUrl($editProd['video_url']);
                    ?>
                        <div style="margin-bottom:10px;">
                            <video src="<?php echo htmlspecialchars($vPreview); ?>" controls playsinline style="width:100%;max-height:210px;border-radius:8px;background:#111;"></video>
                            <label class="admin-checkbox" style="margin-top:6px;"><input type="checkbox" name="remove_video" value="1"> Remove current video</label>
                        </div>
                    <?php endif; ?>
                    <input type="file" name="product_video" accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov">
                    <div class="admin-form-group" style="margin-top:10px;margin-bottom:0;">
                        <label style="font-size:12px;">Or Paste Direct Video URL (.mp4 / .webm)</label>
                        <input type="url" name="video_url" value="<?php echo htmlspecialchars((!empty($editProd['video_url']) && strpos($editProd['video_url'], 'http') === 0) ? $editProd['video_url'] : ''); ?>" placeholder="https://.../dress-video.mp4">
                    </div>
                    <small class="text-muted" style="display:block;margin-top:6px;">Upload MP4, WebM or MOV. Appears inside the product gallery with a Play button!</small>
                </div>
                <div class="admin-flags-box mb-25">
                    <span class="flags-heading">Display &amp; Tailoring Options</span>
                    <label class="admin-checkbox"><input type="checkbox" name="is_best_seller" value="1" <?php echo !empty($editProd['is_best_seller']) ? 'checked' : ''; ?>> Best Seller</label>
                    <label class="admin-checkbox"><input type="checkbox" name="is_new_arrival" value="1" <?php echo ($editProd ? !empty($editProd['is_new_arrival']) : true) ? 'checked' : ''; ?>> New Arrival</label>
                    <label class="admin-checkbox"><input type="checkbox" name="is_made_to_order" value="1" <?php echo !empty($editProd['is_made_to_order']) ? 'checked' : ''; ?>> Made to Order</label>
                    <label class="admin-checkbox"><input type="checkbox" name="allow_custom_size" value="1" <?php echo ($editProd ? !empty($editProd['allow_custom_size']) : true) ? 'checked' : ''; ?>> Allow Custom Size</label>
                    <label class="admin-checkbox"><input type="checkbox" name="is_sale" value="1" <?php echo !empty($editProd['is_sale']) ? 'checked' : ''; ?>> On Sale</label>
                </div>
                <button type="submit" class="admin-btn admin-btn-primary admin-btn-full">Save Product</button>
            </div>
        </div>
    </form>
</div>

<script>
(function() {
    const list = document.getElementById('faqBuilderList');
    const addBtn = document.getElementById('addFaqRowBtn');
    const starterBtn = document.getElementById('loadDefaultFaqsBtn');
    if (!list) return;

    function createRow(q = '', a = '') {
        const div = document.createElement('div');
        div.className = 'admin-faq-row';
        div.style.cssText = 'background:#fff; border:1px solid #cbd5e1; border-radius:10px; padding:12px;';
        div.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                <strong style="font-size:12px; color:#475569;">FAQ Item</strong>
                <button type="button" class="admin-btn admin-btn-danger admin-btn-sm js-remove-faq" style="padding:3px 8px; font-size:11px;">Remove</button>
            </div>
            <div class="admin-form-group" style="margin-bottom:8px;">
                <input type="text" name="faq_q[]" placeholder="Question (e.g. Can I customize sleeve length?)" value="${q.replace(/"/g, '&quot;')}">
            </div>
            <div class="admin-form-group" style="margin-bottom:0;">
                <textarea name="faq_a[]" rows="2" placeholder="Answer...">${a}</textarea>
            </div>`;
        div.querySelector('.js-remove-faq').addEventListener('click', () => div.remove());
        return div;
    }

    list.querySelectorAll('.js-remove-faq').forEach(btn => {
        btn.addEventListener('click', () => btn.closest('.admin-faq-row').remove());
    });

    if (addBtn) {
        addBtn.addEventListener('click', () => list.appendChild(createRow()));
    }

    if (starterBtn) {
        starterBtn.addEventListener('click', () => {
            list.innerHTML = '';
            const starters = [
                ['What is the delivery timeline for this outfit?', 'Ready-to-ship pieces dispatch in 2–4 working days; made-to-order / custom stitched pieces take 10–14 working days with worldwide shipping.'],
                ['Can I order this in custom measurements or another color?', 'Yes! Select Custom Size on this product page or message our Boutique WhatsApp (+92 325 4724620) for custom sizing and color options.'],
                ['How should I care for the fabric and embroidery?', 'We recommend professional dry cleaning only and storing the outfit in a breathable garment bag.']
            ];
            starters.forEach(([q, a]) => list.appendChild(createRow(q, a)));
        });
    }
})();
</script>
<?php endif; ?>

<div class="admin-card">
    <div class="admin-card-header"><h2>All Products (<?php echo count($products); ?>)</h2><a href="<?php echo assetUrl('admin/products.php?action=new'); ?>" class="admin-btn admin-btn-primary admin-btn-sm">+ Add New Product</a></div>
    <div class="admin-table-responsive">
        <table class="admin-table">
            <thead><tr><th>Photo</th><th>Product</th><th>Category</th><th>Price</th><th>FAQs</th><th>Stock</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($products as $p):
                    $pFaqs = !empty($p['faqs_json']) ? json_decode($p['faqs_json'], true) : [];
                    $faqCnt = is_array($pFaqs) ? count($pFaqs) : 0;
                ?>
                    <tr>
                        <td><img src="<?php echo htmlspecialchars(assetUrl($p['main_image'])); ?>" alt="" class="admin-table-thumb"></td>
                        <td><strong><?php echo htmlspecialchars($p['title']); ?></strong><?php if (!empty($p['video_url'])): ?> <span class="size-badge" style="background:#161616;color:#fff;margin-left:4px;"><i class="las la-play"></i> Video</span><?php endif; ?><small class="d-block text-muted"><?php echo htmlspecialchars($p['sku']); ?></small></td>
                        <td><?php echo htmlspecialchars($p['category_name'] ?? '—'); ?></td>
                        <td><strong><?php echo formatPrice(getEffectivePrice($p)); ?></strong></td>
                        <td><span class="size-badge"><?php echo $faqCnt > 0 ? $faqCnt . ' Custom' : 'Default'; ?></span></td>
                        <td><span class="stock-pill <?php echo (int)$p['stock'] > 3 ? 'ok' : 'low'; ?>"><?php echo (int)$p['stock']; ?></span></td>
                        <td>
                            <div class="table-action-btns">
                                <a href="<?php echo assetUrl('admin/products.php?edit=' . (int)$p['id']); ?>" class="admin-btn admin-btn-sm admin-btn-outline">Edit</a>
                                <form method="POST" onsubmit="return confirm('Delete product?');"><?php echo csrfField(); ?><input type="hidden" name="delete_id" value="<?php echo (int)$p['id']; ?>"><button type="submit" class="admin-btn admin-btn-sm admin-btn-danger">Delete</button></form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
