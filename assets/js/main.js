/* StyleStudioByMKB — XAMPP Storefront Interactive JS */
document.addEventListener('DOMContentLoaded', () => {
    const apiUrl = window.MKB_CONFIG?.apiUrl || 'api/cart.php';
    const checkoutUrl = window.MKB_CONFIG?.checkoutUrl || 'checkout.php';

    const backdrop = document.getElementById('mobileBackdrop');
    const mainNav = document.getElementById('mainNav');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileMenuClose = document.getElementById('mobileMenuClose');
    const cartDrawer = document.getElementById('cartDrawer');
    const openCartBtn = document.getElementById('openCartBtn');
    const mobileCartTrigger = document.getElementById('mobileCartTrigger');
    const closeCartBtn = document.getElementById('closeCartBtn');
    const searchModal = document.getElementById('searchModal');
    const openSearchBtn = document.getElementById('openSearchBtn');
    const closeSearchBtn = document.getElementById('closeSearchBtn');
    const liveSearchInput = document.getElementById('liveSearchInput');
    const liveSearchResults = document.getElementById('liveSearchResults');
    const quickViewModal = document.getElementById('quickViewModal');
    const closeQuickViewBtn = document.getElementById('closeQuickViewBtn');
    const sizeChartModal = document.getElementById('sizeChartModal');
    const closeSizeChartBtn = document.getElementById('closeSizeChartBtn');
    const waPopover = document.getElementById('waPopover');
    const toggleWaPopover = document.getElementById('toggleWaPopover');
    const closeWaPopover = document.getElementById('closeWaPopover');

    const OFFICIAL_SIZE_CHART = {
        Small:  { shoulder: '14', armHole: '09', chest: '19', waist: '18', sleeves: '19', hip: '21', daman: '23', belt: '22', fly: '13', thigh: '10', bottom: '06',  trLength: '39', lastic: 'Half' },
        Medium: { shoulder: '15', armHole: '10', chest: '21', waist: '20', sleeves: '20', hip: '23', daman: '25', belt: '24', fly: '14', thigh: '12', bottom: '6.5', trLength: '39', lastic: 'Half' },
        Large:  { shoulder: '16', armHole: '11', chest: '23', waist: '22', sleeves: '22', hip: '25', daman: '27', belt: '26', fly: '15', thigh: '14', bottom: '6.5', trLength: '39', lastic: 'Half' },
        XL:     { shoulder: '16.5', armHole: '12', chest: '25', waist: '24', sleeves: '22', hip: '27', daman: '30', belt: '30', fly: '16', thigh: '16', bottom: '07', trLength: '40', lastic: 'Half' },
        XXL:    { shoulder: '17', armHole: '13', chest: '27', waist: '26', sleeves: '22', hip: '29', daman: '30', belt: '30', fly: '17', thigh: '17', bottom: '07', trLength: '40', lastic: 'Half' }
    };

    const siteHeader = document.getElementById('siteHeader');
    window.addEventListener('scroll', () => { if (siteHeader) siteHeader.classList.toggle('scrolled', window.scrollY > 20); });

    function escHtml(v) {
        return String(v ?? '').replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
    }

    function showToast(message) {
        const toast = document.getElementById('aoudToast');
        if (!toast) return;
        toast.innerHTML = `<i class="las la-check-circle"></i> ${escHtml(message)}`;
        toast.classList.add('show');
        clearTimeout(window._mkbToastTimer);
        window._mkbToastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
    }

    function toggleMobileMenu(show) {
        if (!mainNav) return;
        mainNav.classList.toggle('open', show);
        if (backdrop) backdrop.classList.toggle('open', show);
    }
    if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', () => toggleMobileMenu(true));
    if (mobileMenuClose) mobileMenuClose.addEventListener('click', () => toggleMobileMenu(false));

    function toggleSizeChart(show) {
        if (!sizeChartModal) return;
        sizeChartModal.classList.toggle('open', show);
        if (show) toggleMobileMenu(false);
    }
    document.querySelectorAll('.js-open-size-chart').forEach(btn => btn.addEventListener('click', (e) => { e.preventDefault(); toggleSizeChart(true); }));
    if (closeSizeChartBtn) closeSizeChartBtn.addEventListener('click', () => toggleSizeChart(false));
    if (sizeChartModal) sizeChartModal.addEventListener('click', (e) => { if (e.target === sizeChartModal) toggleSizeChart(false); });

    if (toggleWaPopover && waPopover) toggleWaPopover.addEventListener('click', () => waPopover.classList.toggle('open'));
    if (closeWaPopover && waPopover) closeWaPopover.addEventListener('click', () => waPopover.classList.remove('open'));

    function toggleCartDrawer(show) {
        if (!cartDrawer) return;
        cartDrawer.classList.toggle('open', show);
        if (backdrop) backdrop.classList.toggle('open', show);
        if (show) fetchCartState();
    }
    if (openCartBtn) openCartBtn.addEventListener('click', () => toggleCartDrawer(true));
    if (mobileCartTrigger) mobileCartTrigger.addEventListener('click', () => toggleCartDrawer(true));
    if (closeCartBtn) closeCartBtn.addEventListener('click', () => toggleCartDrawer(false));
    if (backdrop) backdrop.addEventListener('click', () => { toggleMobileMenu(false); toggleCartDrawer(false); });

    function renderMiniCart(data) {
        const hb = document.getElementById('headerCartCount');
        const mb = document.getElementById('mobileCartCount');
        const dc = document.getElementById('drawerCartCount');
        const ds = document.getElementById('drawerCartSubtotal');
        const container = document.getElementById('cartDrawerItems');
        if (hb) hb.textContent = data.cartCount || 0;
        if (mb) mb.textContent = data.cartCount || 0;
        if (dc) dc.textContent = data.cartCount || 0;
        if (ds) ds.textContent = data.subtotal || '₨0.00';
        if (!container) return;

        if (!data.items || data.items.length === 0) {
            container.innerHTML = `<div style="text-align:center; padding:45px 15px; color:#777;"><i class="las la-shopping-bag" style="font-size:44px; margin-bottom:10px; display:block;"></i><p>No ensembles in your bag yet.</p></div>`;
            return;
        }
        container.innerHTML = data.items.map(item => `
            <div class="drawer-item">
                <a href="${escHtml(item.url)}"><img src="${escHtml(item.image)}" alt="${escHtml(item.title)}"></a>
                <div class="drawer-item-info">
                    <h4><a href="${escHtml(item.url)}">${escHtml(item.title)}</a></h4>
                    <div class="drawer-item-meta">Size: <strong>${escHtml(item.size)}</strong> &bull; ${escHtml(item.formattedPrice)}</div>
                    ${item.customMeasurements ? `<div class="mkb-custom-note-line">${escHtml(item.customMeasurements)}</div>` : ''}
                    <div class="drawer-item-bottom" style="margin-top:8px;">
                        <div class="aoud-qty-box small">
                            <button type="button" class="js-drawer-qty" data-key="${escHtml(item.cartKey)}" data-qty="${item.quantity - 1}">-</button>
                            <input type="number" value="${item.quantity}" readonly>
                            <button type="button" class="js-drawer-qty" data-key="${escHtml(item.cartKey)}" data-qty="${item.quantity + 1}">+</button>
                        </div>
                        <button type="button" class="drawer-remove-btn js-drawer-remove" data-key="${escHtml(item.cartKey)}"><i class="las la-trash"></i></button>
                    </div>
                </div>
            </div>`).join('');
        container.querySelectorAll('.js-drawer-qty').forEach(b => b.addEventListener('click', () => updateCartItem(b.dataset.key, parseInt(b.dataset.qty, 10))));
        container.querySelectorAll('.js-drawer-remove').forEach(b => b.addEventListener('click', () => removeCartItem(b.dataset.key)));
    }

    function fetchCartState() { fetch(`${apiUrl}?action=get`).then(r => r.json()).then(d => { if (d.success) renderMiniCart(d); }).catch(() => {}); }
    function addToCart(productId, size = 'Medium', quantity = 1, openDrawer = true, customMeasurements = '') {
        const fd = new FormData();
        fd.append('action', 'add'); fd.append('productId', productId); fd.append('size', size); fd.append('quantity', quantity);
        if (customMeasurements) fd.append('customMeasurements', customMeasurements);
        return fetch(apiUrl, { method: 'POST', body: fd }).then(r => r.json()).then(d => {
            if (d.success) { renderMiniCart(d); showToast(d.message || 'Added to bag!'); if (openDrawer) toggleCartDrawer(true); }
            return d;
        });
    }
    function updateCartItem(cartKey, quantity) {
        const fd = new FormData(); fd.append('action', 'update'); fd.append('cartKey', cartKey); fd.append('quantity', quantity);
        fetch(apiUrl, { method: 'POST', body: fd }).then(r => r.json()).then(d => { if (d.success) renderMiniCart(d); });
    }
    function removeCartItem(cartKey) {
        const fd = new FormData(); fd.append('action', 'remove'); fd.append('cartKey', cartKey);
        fetch(apiUrl, { method: 'POST', body: fd }).then(r => r.json()).then(d => { if (d.success) renderMiniCart(d); });
    }

    document.querySelectorAll('.js-add-to-cart').forEach(btn => btn.addEventListener('click', (e) => { e.preventDefault(); addToCart(btn.dataset.id, btn.dataset.size || 'Medium', 1, true); }));
    document.querySelectorAll('.js-wishlist-btn').forEach(btn => btn.addEventListener('click', (e) => { e.preventDefault(); btn.classList.toggle('active'); const i = btn.querySelector('i'); if (i) i.className = btn.classList.contains('active') ? 'las la-heart' : 'lar la-heart'; if (btn.classList.contains('active')) showToast('Saved to Wishlist'); }));
    document.querySelectorAll('.aoud-carousel-arrow').forEach(arrow => arrow.addEventListener('click', () => { const t = document.getElementById(arrow.dataset.target); if (!t) return; const w = t.querySelector('.aoud-track-item, .mkb-cat-showcase-card')?.offsetWidth || 280; t.scrollBy({ left: (arrow.classList.contains('next') ? 1 : -1) * (w + 24), behavior: 'smooth' }); }));

    let currentQvProductId = null, currentQvSize = 'Medium';
    document.querySelectorAll('.js-quickview-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const card = btn.closest('.aoud-product-card');
            if (!card || !quickViewModal) return;
            currentQvProductId = card.dataset.id;
            document.getElementById('qvImage').src = card.dataset.image;
            document.getElementById('qvTitle').textContent = card.dataset.title;
            document.getElementById('qvSku').textContent = card.dataset.sku ? `SKU: ${card.dataset.sku}` : '';
            document.getElementById('qvPrice').innerHTML = card.dataset.formattedPrice;
            document.getElementById('qvDesc').textContent = card.dataset.desc || '';
            document.getElementById('qvFabric').textContent = card.dataset.fabric || '';
            document.getElementById('qvFullLink').href = card.dataset.url;
            document.getElementById('qvQtyInput').value = 1;
            const sizes = (card.dataset.sizes || 'Small,Medium,Large,XL,XXL').split(',').map(s => s.trim()).filter(Boolean);
            currentQvSize = sizes.includes('Medium') ? 'Medium' : sizes[0];
            const sc = document.getElementById('qvSizes');
            sc.innerHTML = sizes.map(sz => `<button type="button" class="aoud-size-pill ${sz === currentQvSize ? 'active' : ''}" data-size="${sz}">${sz}</button>`).join('');
            sc.querySelectorAll('.aoud-size-pill').forEach(pill => pill.addEventListener('click', () => { sc.querySelectorAll('.aoud-size-pill').forEach(p => p.classList.remove('active')); pill.classList.add('active'); currentQvSize = pill.dataset.size; }));
            quickViewModal.classList.add('open');
        });
    });
    if (closeQuickViewBtn) closeQuickViewBtn.addEventListener('click', () => quickViewModal.classList.remove('open'));
    if (quickViewModal) quickViewModal.addEventListener('click', (e) => { if (e.target === quickViewModal) quickViewModal.classList.remove('open'); });
    const qvQtyMinus = document.getElementById('qvQtyMinus'), qvQtyPlus = document.getElementById('qvQtyPlus'), qvQtyInput = document.getElementById('qvQtyInput'), qvAddBtn = document.getElementById('qvAddToCartBtn');
    if (qvQtyMinus && qvQtyInput) qvQtyMinus.addEventListener('click', () => qvQtyInput.value = Math.max(1, (parseInt(qvQtyInput.value, 10) || 1) - 1));
    if (qvQtyPlus && qvQtyInput) qvQtyPlus.addEventListener('click', () => qvQtyInput.value = (parseInt(qvQtyInput.value, 10) || 1) + 1);
    if (qvAddBtn) qvAddBtn.addEventListener('click', () => { if (!currentQvProductId) return; quickViewModal.classList.remove('open'); addToCart(currentQvProductId, currentQvSize, Math.max(1, parseInt(qvQtyInput.value, 10) || 1), true); });

    const mainProductImage = document.getElementById('mainProductImage');
    const mainProductVideo = document.getElementById('mainProductVideo');
    document.querySelectorAll('.aoud-thumb-btn').forEach(t => t.addEventListener('click', () => {
        document.querySelectorAll('.aoud-thumb-btn').forEach(x => x.classList.remove('active'));
        t.classList.add('active');
        if (t.dataset.type === 'video' && mainProductVideo) {
            if (mainProductImage) mainProductImage.style.display = 'none';
            mainProductVideo.style.display = 'block';
            if (t.dataset.src && mainProductVideo.getAttribute('src') !== t.dataset.src) {
                mainProductVideo.setAttribute('src', t.dataset.src);
            }
            mainProductVideo.play().catch(() => {});
        } else {
            if (mainProductVideo) {
                mainProductVideo.pause();
                mainProductVideo.style.display = 'none';
            }
            if (mainProductImage) {
                mainProductImage.style.display = 'block';
                mainProductImage.src = t.dataset.src;
            }
        }
    }));

    let selectedSingleSize = document.getElementById('selectedSizeLabel')?.textContent || 'Medium';
    const singleSizePills = document.getElementById('singleSizePills');
    const inlineCustomBox = document.getElementById('inlineCustomSizeBox');
    if (singleSizePills) {
        singleSizePills.querySelectorAll('.aoud-size-pill').forEach(pill => pill.addEventListener('click', () => {
            singleSizePills.querySelectorAll('.aoud-size-pill').forEach(p => p.classList.remove('active'));
            pill.classList.add('active');
            selectedSingleSize = pill.dataset.size;
            const lbl = document.getElementById('selectedSizeLabel');
            if (lbl) lbl.textContent = selectedSingleSize;
            if (inlineCustomBox) inlineCustomBox.classList.toggle('open', selectedSingleSize === 'Custom');
        }));
    }

    function collectInlineCustomMeasurements() {
        if (selectedSingleSize !== 'Custom') return '';
        const parts = [];
        [['Shoulder', 'cmShoulder'], ['ArmHole', 'cmArmHole'], ['Chest', 'cmChest'], ['Waist', 'cmWaist'], ['Sleeves', 'cmSleeves'], ['Hip', 'cmHip'], ['Daman', 'cmDaman'], ['Belt', 'cmBelt'], ['TrouserLen', 'cmTrLength']]
            .forEach(([l, id]) => { const v = document.getElementById(id)?.value?.trim(); if (v) parts.push(`${l}: ${v}"`); });
        const notes = document.getElementById('cmNotes')?.value?.trim();
        if (notes) parts.push(`Notes: ${notes}`);
        return parts.length ? parts.join(', ') : 'Custom Measurements (Confirm via WhatsApp)';
    }

    const sMinus = document.getElementById('singleQtyMinus'), sPlus = document.getElementById('singleQtyPlus'), sInput = document.getElementById('singleQtyInput'), sAdd = document.getElementById('singleAddToCartBtn'), sBuy = document.getElementById('singleBuyNowBtn');
    if (sMinus && sInput) sMinus.addEventListener('click', () => sInput.value = Math.max(1, (parseInt(sInput.value, 10) || 1) - 1));
    if (sPlus && sInput) sPlus.addEventListener('click', () => sInput.value = (parseInt(sInput.value, 10) || 1) + 1);
    if (sAdd) sAdd.addEventListener('click', () => addToCart(sAdd.dataset.id, selectedSingleSize, Math.max(1, parseInt(sInput?.value || '1', 10)), true, collectInlineCustomMeasurements()));
    if (sBuy) sBuy.addEventListener('click', () => addToCart(sBuy.dataset.id, selectedSingleSize, Math.max(1, parseInt(sInput?.value || '1', 10)), false, collectInlineCustomMeasurements()).then(() => { window.location.href = checkoutUrl; }));

    document.querySelectorAll('.js-prefill-size').forEach(btn => {
        btn.addEventListener('click', () => {
            const d = OFFICIAL_SIZE_CHART[btn.dataset.size];
            if (!d) return;
            document.querySelectorAll('.js-prefill-size').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const set = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
            set('coBaseSize', btn.dataset.size); set('coShoulder', d.shoulder); set('coArmHole', d.armHole); set('coChest', d.chest);
            set('coWaist', d.waist); set('coSleeves', d.sleeves); set('coHip', d.hip); set('coDaman', d.daman);
            set('coBelt', d.belt); set('coFly', d.fly); set('coThigh', d.thigh); set('coBottom', d.bottom); set('coTrLength', d.trLength); set('coLasticStyle', d.lastic);
            if (!document.getElementById('coShirtLength')?.value) set('coShirtLength', '46');
            window.dispatchEvent(new CustomEvent('mkb:customOrderUpdated'));
            showToast(`Pre-filled ${btn.dataset.size} measurements from Official Size Chart!`);
        });
    });

    // Interactive Visual Custom Order Studio (Diagram highlights, Upload preview & Live Sidebar Summary)
    (function initCustomOrderStudio() {
        const form = document.getElementById('mkbCustomOrderForm');
        if (!form) return;

        const tips = {
            shoulder: 'Shoulder: Measure straight across the back from shoulder bone to shoulder bone.',
            arm_hole: 'Arm Hole: Measure curved loop around the armhole seam.',
            chest: 'Chest: Measure flat across front from armpit to armpit seam.',
            waist: 'Waist: Measure across the narrowest point of the kameez waist.',
            sleeves: 'Sleeves: Measure from shoulder tip down to wrist edge.',
            hip: 'Hip: Measure flat across the widest hip line above side slits.',
            daman: 'Daman: Measure straight across the bottom hem width.',
            shirt_length: 'Shirt Length: Measure from highest shoulder point straight down to hem.',
            belt_lastic: 'Belt (Lastic): Half-elastic trouser waist width (in inches).',
            fly: 'Fly: Measure from top waistband down to crotch curve.',
            thigh: 'Thigh: Measure flat across trouser thigh width.',
            bottom: 'Bottom: Trouser ankle/mohri flat width.',
            trouser_length: 'Trouser Length: Outer seam from top waistband to bottom hem.'
        };

        const tipBox = document.getElementById('coActiveTip');
        const catSel = document.getElementById('coCategorySelect');
        const prodSel = document.getElementById('coProductSelect');
        const fabIn = document.getElementById('coFabricInput');
        const colIn = document.getElementById('coColorInput');
        const fileIn = document.getElementById('coFileInput');
        const sumImgBox = document.getElementById('coSummaryPreview');
        const upThumb = document.getElementById('coUploadThumb');
        let uploadedPreviewUrl = '';

        function updateVisualStudio() {
            const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val || '—'; };
            setText('sumCatVal', catSel?.value || 'Formals (Made to Order)');
            setText('sumSizeVal', document.getElementById('coBaseSize')?.value || 'Custom');
            setText('sumFabricVal', fabIn?.value?.trim() || 'Atelier Selection');
            setText('sumColorVal', colIn?.value?.trim() || 'Custom / As Pictured');

            const sh = document.getElementById('coChest')?.value?.trim();
            const wa = document.getElementById('coWaist')?.value?.trim();
            const sl = document.getElementById('coSleeves')?.value?.trim();
            const ln = document.getElementById('coShirtLength')?.value?.trim();
            setText('sumQuickMeasures', (sh || wa || ln) ? `Chest ${sh || '—'}" • Waist ${wa || '—'}" • Sleeves ${sl || '—'}" • Len ${ln || '—'}"` : 'Tap S–XXL or enter inches');

            // Update SVG measurement value labels
            const svgMap = {
                coShoulder: ['svgValShoulder', 'Shoulder'],
                coChest: ['svgValChest', 'Chest'],
                coWaist: ['svgValWaist', 'Waist'],
                coHip: ['svgValHip', 'Hip'],
                coDaman: ['svgValDaman', 'Daman'],
                coSleeves: ['svgValSleeves', 'Sleeves'],
                coBelt: ['svgValBelt', 'Belt'],
                coTrLength: ['svgValTrLen', 'Len']
            };
            Object.entries(svgMap).forEach(([inputId, [svgId, label]]) => {
                const v = document.getElementById(inputId)?.value?.trim();
                const el = document.getElementById(svgId);
                if (el) el.textContent = v ? `${label}: ${v}"` : label;
            });

            // Sync preview image (uploaded image > selected catalog product > placeholder)
            const optImg = prodSel?.selectedOptions?.[0]?.dataset?.image || '';
            const previewSrc = uploadedPreviewUrl || optImg;
            if (sumImgBox) {
                sumImgBox.innerHTML = previewSrc
                    ? `<img src="${previewSrc}" alt="Selected Custom Design Preview">`
                    : `<div><i class="las la-cut" style="font-size:34px;display:block;margin-bottom:6px;"></i><small style="font-size:12px;">Upload inspiration photo or choose a catalog design</small></div>`;
            }
            if (upThumb) {
                upThumb.innerHTML = previewSrc ? `<img src="${previewSrc}" alt="Preview">` : `<i class="las la-image"></i>`;
            }
        }

        form.querySelectorAll('[data-measure]').forEach(inp => {
            const key = inp.dataset.measure;
            const activate = () => {
                form.querySelectorAll('.aoud-form-group').forEach(g => g.classList.remove('is-focused-measure'));
                inp.closest('.aoud-form-group')?.classList.add('is-focused-measure');
                document.querySelectorAll('.mkb-svg-guide, .mkb-svg-label').forEach(s => s.classList.toggle('active', s.dataset.part === key));
                if (tipBox && tips[key]) tipBox.textContent = tips[key];
            };
            inp.addEventListener('focus', activate);
            inp.addEventListener('mouseenter', activate);
            inp.addEventListener('input', updateVisualStudio);
        });

        document.querySelectorAll('.js-chip-fill').forEach(chip => {
            chip.addEventListener('click', () => {
                const target = document.getElementById(chip.dataset.target);
                if (target) {
                    target.value = chip.dataset.val;
                    updateVisualStudio();
                }
            });
        });

        if (prodSel) {
            prodSel.addEventListener('change', () => {
                const opt = prodSel.selectedOptions[0];
                if (opt && opt.value) {
                    if (fabIn && opt.dataset.fabric) fabIn.value = opt.dataset.fabric;
                    if (colIn && opt.dataset.color) colIn.value = opt.dataset.color;
                }
                updateVisualStudio();
            });
        }
        [catSel, fabIn, colIn].forEach(el => el && el.addEventListener('input', updateVisualStudio));
        if (catSel) catSel.addEventListener('change', updateVisualStudio);

        if (fileIn) {
            fileIn.addEventListener('change', () => {
                const f = fileIn.files?.[0];
                if (f) {
                    uploadedPreviewUrl = URL.createObjectURL(f);
                    updateVisualStudio();
                }
            });
        }

        window.addEventListener('mkb:customOrderUpdated', updateVisualStudio);
        updateVisualStudio();
    })();

    function openSearchModal() { if (!searchModal) return; searchModal.classList.add('open'); if (liveSearchInput) { liveSearchInput.focus(); performLiveSearch(liveSearchInput.value); } }
    if (openSearchBtn) openSearchBtn.addEventListener('click', openSearchModal);
    if (closeSearchBtn) closeSearchBtn.addEventListener('click', () => searchModal.classList.remove('open'));
    function performLiveSearch(q) {
        if (!liveSearchResults) return;
        fetch(`${apiUrl}?action=search&q=${encodeURIComponent(q)}`).then(r => r.json()).then(d => {
            if (!d.results || d.results.length === 0) { liveSearchResults.innerHTML = `<p style="grid-column:1/-1; text-align:center; color:#777;">No matching products found.</p>`; return; }
            liveSearchResults.innerHTML = d.results.map(item => `<a href="${escHtml(item.url)}" class="aoud-product-card"><div class="aoud-product-thumb"><img src="${escHtml(item.image)}" alt="${escHtml(item.title)}"></div><div class="aoud-product-info"><span class="mkb-card-cat">${escHtml(item.category)}</span><h3 class="aoud-product-title">${escHtml(item.title)}</h3><div class="aoud-product-price">${escHtml(item.price)}</div></div></a>`).join('');
        });
    }
    if (liveSearchInput) { let t; liveSearchInput.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => performLiveSearch(liveSearchInput.value), 220); }); }

    const nf = document.getElementById('newsletterForm');
    if (nf) nf.addEventListener('submit', (e) => { e.preventDefault(); const fd = new FormData(nf); fd.append('action', 'newsletter'); fetch(apiUrl, { method: 'POST', body: fd }).then(r => r.json()).then(d => { const m = document.getElementById('newsletterMsg'); if (m) m.textContent = d.message || ''; if (d.success) nf.reset(); }); });

    fetchCartState();
});


// Interactive 5-Star Review Picker on Product Pages
document.addEventListener('DOMContentLoaded', () => {
    const picker = document.getElementById('starPicker');
    if (picker) {
        const input = document.getElementById('reviewRatingInput');
        const label = document.getElementById('starPickerLabel');
        const labels = { 1: '1 / 5 Poor', 2: '2 / 5 Fair', 3: '3 / 5 Good', 4: '4 / 5 Very Good', 5: '5 / 5 Excellent' };
        const btns = picker.querySelectorAll('.mkb-star-pick-btn');
        btns.forEach(btn => {
            btn.addEventListener('click', () => {
                const val = parseInt(btn.dataset.val, 10) || 5;
                if (input) input.value = val;
                if (label) label.textContent = labels[val] || `${val} / 5`;
                btns.forEach(b => b.classList.toggle('active', parseInt(b.dataset.val, 10) <= val));
            });
        });
    }

    // Dynamic Homepage "Shop By Category" Interactive Filter Pills
    const homeCatGrid = document.getElementById('homeCatShowcaseGrid');
    const filterButtons = document.querySelectorAll('.js-home-cat-filter');
    if (homeCatGrid && filterButtons.length) {
        const cards = Array.from(homeCatGrid.querySelectorAll('.mkb-cat-showcase-card'));
        filterButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const mode = btn.dataset.filter || 'all';
                filterButtons.forEach(b => b.classList.toggle('active', b === btn));
                homeCatGrid.classList.toggle('is-filtering', mode !== 'all');
                cards.forEach(card => {
                    const isFeatured = card.dataset.featured === '1';
                    const isMto = card.dataset.mto === '1';
                    const visible =
                        mode === 'all' ||
                        (mode === 'featured' && isFeatured) ||
                        (mode === 'mto' && isMto) ||
                        (mode === 'rts' && !isMto);
                    card.classList.toggle('is-hidden-by-filter', !visible);
                });
            });
        });
    }
});
