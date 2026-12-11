        </main>
    </div>
</div>

<!-- Website Media Library Picker Modal -->
<div class="mkb-media-modal" id="mkbMediaLibraryModal" aria-hidden="true">
    <div class="mkb-media-dialog">
        <div class="mkb-media-header">
            <h3><i class="las la-images"></i> Website Media Library</h3>
            <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" id="mkbMediaCloseBtn">&times; Close</button>
        </div>
        <div class="mkb-media-toolbar">
            <div class="mkb-media-tabs" id="mkbMediaTabs">
                <button type="button" class="mkb-media-tab active" data-folder="all">All</button>
                <button type="button" class="mkb-media-tab" data-folder="products">Products</button>
                <button type="button" class="mkb-media-tab" data-folder="banners">Banners</button>
                <button type="button" class="mkb-media-tab" data-folder="categories">Categories</button>
                <button type="button" class="mkb-media-tab" data-folder="custom-orders">Custom Orders</button>
            </div>
            <input type="search" class="mkb-media-search" id="mkbMediaSearch" placeholder="Search filename (e.g. saree, lilac)...">
        </div>
        <div class="mkb-media-grid" id="mkbMediaGrid"></div>
        <div class="mkb-media-footer">
            <span class="text-muted" id="mkbMediaCountNote" style="font-size:12px;">Click a photo to select it from your website library.</span>
            <div style="display:flex;gap:8px;">
                <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" id="mkbMediaCancelBtn">Cancel</button>
                <button type="button" class="admin-btn admin-btn-primary admin-btn-sm" id="mkbMediaConfirmBtn">Use Selected Photo</button>
            </div>
        </div>
    </div>
</div>
<script>
window.MKB_MEDIA_LIBRARY = <?php echo json_encode(getWebsiteMediaLibrary(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
(function() {
    const modal = document.getElementById('mkbMediaLibraryModal');
    if (!modal || !Array.isArray(window.MKB_MEDIA_LIBRARY)) return;
    const grid = document.getElementById('mkbMediaGrid');
    const searchIn = document.getElementById('mkbMediaSearch');
    const tabsWrap = document.getElementById('mkbMediaTabs');
    const confirmBtn = document.getElementById('mkbMediaConfirmBtn');
    const noteEl = document.getElementById('mkbMediaCountNote');
    let activeFolder = 'all', activeMode = 'single', currentTrigger = null;
    let selectedPaths = new Set();

    function renderGrid() {
        const q = (searchIn.value || '').trim().toLowerCase();
        const items = window.MKB_MEDIA_LIBRARY.filter(it => {
            if (activeFolder !== 'all' && it.folder !== activeFolder) return false;
            if (q && !it.name.toLowerCase().includes(q) && !it.path.toLowerCase().includes(q)) return false;
            return true;
        });
        if (!items.length) {
            grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:35px;color:#64748b;">No matching photos found in Website Media Library.</div>';
            return;
        }
        grid.innerHTML = '';
        items.forEach(it => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mkb-media-item' + (selectedPaths.has(it.path) ? ' selected' : '');
            btn.innerHTML = `<div class="mkb-media-thumb"><img src="${it.url}" alt="" loading="lazy"></div><span class="mkb-media-folder-tag">${it.label}</span><span class="mkb-media-check"><i class="las la-check"></i></span><div class="mkb-media-meta" title="${it.path}">${it.name}</div>`;
            btn.addEventListener('click', () => {
                if (activeMode === 'single') {
                    selectedPaths = new Set([it.path]);
                } else {
                    if (selectedPaths.has(it.path)) selectedPaths.delete(it.path);
                    else selectedPaths.add(it.path);
                }
                renderGrid();
                updateConfirmLabel();
            });
            grid.appendChild(btn);
        });
    }

    function updateConfirmLabel() {
        const n = selectedPaths.size;
        confirmBtn.textContent = activeMode === 'multi'
            ? `Add Selected Photos (${n})`
            : (n ? 'Use Selected Photo' : 'Select a Photo');
        noteEl.textContent = activeMode === 'multi'
            ? 'Multi-select: click one or more photos to add to the product gallery.'
            : 'Single-select: click a photo from the website library.';
    }

    function closeModal() {
        modal.classList.remove('open');
    }

    function applySelection() {
        if (!currentTrigger || selectedPaths.size === 0) { closeModal(); return; }
        const paths = Array.from(selectedPaths);
        const byPath = new Map(window.MKB_MEDIA_LIBRARY.map(i => [i.path, i]));

        if (activeMode === 'single') {
            const picked = byPath.get(paths[0]);
            const inp = document.getElementById(currentTrigger.dataset.targetInput);
            const prev = document.getElementById(currentTrigger.dataset.targetPreview);
            const lbl = document.getElementById(currentTrigger.dataset.targetLabel);
            if (picked) {
                if (inp) inp.value = picked.path;
                if (prev) { prev.src = picked.url; prev.style.display = 'block'; }
                if (lbl) {
                    lbl.innerHTML = `<span class="mkb-lib-selected-pill"><i class="las la-images"></i> Library: <code>${picked.name}</code> <button type="button" class="mkb-lib-clear-btn" title="Clear selection">&times;</button></span>`;
                    lbl.querySelector('.mkb-lib-clear-btn')?.addEventListener('click', () => {
                        if (inp) inp.value = '';
                        lbl.innerHTML = '';
                    });
                }
            }
        } else {
            const listEl = document.getElementById(currentTrigger.dataset.galleryList);
            const fieldName = currentTrigger.dataset.galleryField || 'library_gallery[]';
            if (listEl) {
                paths.forEach(p => {
                    const item = byPath.get(p);
                    if (!item) return;
                    if (listEl.querySelector(`input[value="${p.replace(/"/g, '\\"')}"]`)) return;
                    const chip = document.createElement('div');
                    chip.className = 'mkb-lib-gal-chip';
                    chip.innerHTML = `<img src="${item.url}" alt=""><input type="hidden" name="${fieldName}" value="${item.path}"><button type="button" title="Remove">&times;</button>`;
                    chip.querySelector('button').addEventListener('click', () => chip.remove());
                    listEl.appendChild(chip);
                });
            }
        }
        closeModal();
    }

    document.querySelectorAll('.js-open-media-library').forEach(btn => {
        btn.addEventListener('click', () => {
            currentTrigger = btn;
            activeMode = btn.dataset.mode === 'multi' ? 'multi' : 'single';
            selectedPaths = new Set();
            if (activeMode === 'single' && btn.dataset.targetInput) {
                const cur = document.getElementById(btn.dataset.targetInput)?.value;
                if (cur) selectedPaths.add(cur);
            }
            activeFolder = btn.dataset.defaultFolder || 'all';
            tabsWrap.querySelectorAll('.mkb-media-tab').forEach(t => t.classList.toggle('active', t.dataset.folder === activeFolder));
            updateConfirmLabel();
            renderGrid();
            modal.classList.add('open');
        });
    });

    tabsWrap.querySelectorAll('.mkb-media-tab').forEach(t => t.addEventListener('click', () => {
        activeFolder = t.dataset.folder || 'all';
        tabsWrap.querySelectorAll('.mkb-media-tab').forEach(x => x.classList.toggle('active', x === t));
        renderGrid();
    }));
    searchIn.addEventListener('input', renderGrid);
    document.getElementById('mkbMediaCloseBtn').addEventListener('click', closeModal);
    document.getElementById('mkbMediaCancelBtn').addEventListener('click', closeModal);
    confirmBtn.addEventListener('click', applySelection);
    modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
})();
</script>
</body>
</html>
