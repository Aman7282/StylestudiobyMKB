const { esc, asset, assetVer } = require('./views');
const { formatPrice, getEffectivePrice, getCategoriesWithCounts, getWebsiteMediaLibrary, normalizeWaPhone } = require('./store');

function csrfInput(token) {
  return token ? `<input type="hidden" name="_csrf" value="${esc(token)}">` : '';
}

function renderAdminLayout({ title, active, store, flash, errorFlash, csrfToken, content }) {
  const pendingOrders = store.orders.filter(o => o.order_status === 'Pending' || o.order_status === 'Processing').length;
  const pendingCustom = store.custom_orders.filter(c => c.status === 'Pending Review' || c.status === 'Quoted').length;
  const mediaJson = JSON.stringify(getWebsiteMediaLibrary()).replace(/</g, '\\u003c');

  return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>${esc(title)} — StyleStudioByMKB Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Albert+Sans:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://maxst.icons8.com/vue-static/landings/line-awesome/line-awesome/1.3.0/css/line-awesome.min.css">
  <link rel="icon" href="${esc(assetVer('/assets/images/logo-original.jpg'))}" type="image/jpeg">
  <link rel="stylesheet" href="${esc(assetVer('/assets/css/admin.css'))}">
</head>
<body class="admin-body">
<div class="admin-layout">
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="admin-sidebar-brand">
      <a href="/admin" class="admin-brand-logo-link">
        <img src="/assets/images/logo-white.png" alt="Style Studio by MKB" class="admin-sidebar-logo">
        <span class="admin-sidebar-subtag">STORE ADMIN PANEL</span>
      </a>
      <button type="button" class="admin-sidebar-close" onclick="document.getElementById('adminSidebar').classList.remove('open')"><i class="las la-times"></i></button>
    </div>
    <nav class="admin-sidebar-nav">
      <a href="/admin" class="admin-nav-link ${active === 'dashboard' ? 'active' : ''}"><i class="las la-chart-pie"></i><span>Dashboard</span></a>
      <a href="/admin/products" class="admin-nav-link ${active === 'products' ? 'active' : ''}"><i class="las la-tshirt"></i><span>Products &amp; Catalog</span></a>
      <a href="/admin/orders" class="admin-nav-link ${active === 'orders' ? 'active' : ''}"><i class="las la-shopping-bag"></i><span>Orders</span>${pendingOrders ? `<span class="admin-nav-badge">${pendingOrders}</span>` : ''}</a>
      <a href="/admin/custom-orders" class="admin-nav-link ${active === 'custom' ? 'active' : ''}"><i class="las la-cut"></i><span>Custom Orders</span>${pendingCustom ? `<span class="admin-nav-badge">${pendingCustom}</span>` : ''}</a>
      <a href="/admin/settings" class="admin-nav-link ${active === 'settings' ? 'active' : ''}"><i class="las la-cog"></i><span>Categories &amp; Settings</span></a>
      <div class="admin-nav-divider"></div>
      <a href="/" target="_blank" class="admin-nav-link"><i class="las la-external-link-alt"></i><span>View Live Storefront</span></a>
      <a href="/admin/logout" class="admin-nav-link logout-link"><i class="las la-sign-out-alt"></i><span>Logout</span></a>
    </nav>
  </aside>
  <div class="admin-main">
    <header class="admin-topbar">
      <div class="topbar-left">
        <button type="button" class="admin-menu-toggle" onclick="document.getElementById('adminSidebar').classList.toggle('open')"><i class="las la-bars"></i></button>
        <h1 class="topbar-title">${esc(title)}</h1>
      </div>
      <div class="topbar-right">
        <a href="/admin/products?action=new" class="admin-btn admin-btn-primary admin-btn-sm"><i class="las la-plus"></i> Add Product</a>
        <a href="/" target="_blank" class="admin-btn admin-btn-outline admin-btn-sm"><i class="las la-store"></i> Storefront</a>
      </div>
    </header>
    <main class="admin-content">
      ${errorFlash ? `<div class="admin-alert error">${esc(errorFlash)}</div>` : ''}
      ${flash ? `<div class="admin-alert success">${esc(flash)}</div>` : ''}
      ${content}
    </main>
  </div>
</div>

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
window.MKB_MEDIA_LIBRARY = ${mediaJson};
window.MKB_CSRF_TOKEN = ${JSON.stringify(csrfToken || '')};
window.MKB_MEDIA_DELETE_URL = '/admin/api/media/delete';
(function(){
  const modal=document.getElementById('mkbMediaLibraryModal');
  if(!modal||!Array.isArray(window.MKB_MEDIA_LIBRARY))return;
  const grid=document.getElementById('mkbMediaGrid'),searchIn=document.getElementById('mkbMediaSearch'),tabsWrap=document.getElementById('mkbMediaTabs'),confirmBtn=document.getElementById('mkbMediaConfirmBtn'),noteEl=document.getElementById('mkbMediaCountNote');
  let activeFolder='all',activeMode='single',currentTrigger=null,selectedPaths=new Set();
  const escHtml=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  function renderGrid(){
    const q=(searchIn.value||'').trim().toLowerCase();
    const items=window.MKB_MEDIA_LIBRARY.filter(it=>(activeFolder==='all'||it.folder===activeFolder)&&(!q||it.name.toLowerCase().includes(q)||it.path.toLowerCase().includes(q)));
    if(!items.length){grid.innerHTML='<div style="grid-column:1/-1;text-align:center;padding:35px;color:#64748b;">No matching photos found in Website Media Library.</div>';return;}
    grid.innerHTML='';
    items.forEach(it=>{
      const card=document.createElement('div');
      card.className='mkb-media-item'+(selectedPaths.has(it.path)?' selected':'');
      card.setAttribute('role','button');card.tabIndex=0;
      card.innerHTML='<div class="mkb-media-thumb"><img src="'+escHtml(it.url)+'" alt="'+escHtml(it.name)+'" loading="lazy"><span class="mkb-media-folder-tag">'+escHtml(it.label)+'</span><span class="mkb-media-check"><i class="las la-check"></i></span></div><div class="mkb-media-meta-row"><div class="mkb-media-meta" title="'+escHtml(it.path)+'">'+escHtml(it.name)+'</div><button type="button" class="mkb-media-del-btn" title="Delete photo from website"><i class="las la-trash"></i></button></div>';
      card.addEventListener('click',e=>{
        if(e.target.closest('.mkb-media-del-btn'))return;
        if(activeMode==='single'){selectedPaths=new Set([it.path]);}else{selectedPaths.has(it.path)?selectedPaths.delete(it.path):selectedPaths.add(it.path);}
        renderGrid();updateConfirmLabel();
      });
      card.addEventListener('dblclick',e=>{
        if(e.target.closest('.mkb-media-del-btn'))return;
        if(activeMode==='single'){selectedPaths=new Set([it.path]);applySelection();}
      });
      const delBtn=card.querySelector('.mkb-media-del-btn');
      delBtn.addEventListener('click',async e=>{
        e.stopPropagation();
        if(!confirm('Permanently delete "'+it.name+'" from Website Media Library?'))return;
        delBtn.disabled=true;
        try{
          const res=await fetch(window.MKB_MEDIA_DELETE_URL,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':window.MKB_CSRF_TOKEN},body:JSON.stringify({path:it.path,_csrf:window.MKB_CSRF_TOKEN})});
          const data=await res.json();
          if(!res.ok||!data.success){alert(data.message||'Could not delete photo.');delBtn.disabled=false;return;}
          window.MKB_MEDIA_LIBRARY=window.MKB_MEDIA_LIBRARY.filter(x=>x.path!==it.path);
          selectedPaths.delete(it.path);
          noteEl.textContent='Deleted "'+it.name+'" from website library.';
          renderGrid();updateConfirmLabel();
        }catch(err){alert('Error deleting photo.');delBtn.disabled=false;}
      });
      grid.appendChild(card);
    });
  }
  function updateConfirmLabel(){const n=selectedPaths.size;confirmBtn.textContent=activeMode==='multi'?('Add Selected Photos ('+n+')'):(n?'Use Selected Photo':'Select a Photo');noteEl.textContent=activeMode==='multi'?'Multi-select: click one or more photos to add to the product gallery.':'Single-select: click a photo from the website library.';}
  function closeModal(){modal.classList.remove('open');}
  function applySelection(){
    if(!currentTrigger||!selectedPaths.size){closeModal();return;}
    const paths=Array.from(selectedPaths),byPath=new Map(window.MKB_MEDIA_LIBRARY.map(i=>[i.path,i]));
    if(activeMode==='single'){
      const picked=byPath.get(paths[0]),inp=document.getElementById(currentTrigger.dataset.targetInput),prev=document.getElementById(currentTrigger.dataset.targetPreview),lbl=document.getElementById(currentTrigger.dataset.targetLabel);
      if(picked){
        if(inp)inp.value=picked.path;
        if(prev){prev.src=picked.url;prev.style.display='block';}
        if(lbl){lbl.innerHTML='<span class="mkb-lib-selected-pill"><i class="las la-images"></i> Library: <code>'+escHtml(picked.name)+'</code> <button type="button" class="mkb-lib-clear-btn" title="Clear">&times;</button></span>';lbl.querySelector('.mkb-lib-clear-btn')?.addEventListener('click',()=>{if(inp)inp.value='';lbl.innerHTML='';});}
      }
    }else{
      const listEl=document.getElementById(currentTrigger.dataset.galleryList),fieldName=currentTrigger.dataset.galleryField||'library_gallery';
      if(listEl){paths.forEach(p=>{const it=byPath.get(p);if(!it)return;if(listEl.querySelector('input[value="'+p.replace(/"/g,'\\"')+'"]'))return;const chip=document.createElement('div');chip.className='mkb-lib-gal-chip';chip.innerHTML='<img src="'+escHtml(it.url)+'" alt=""><input type="hidden" name="'+escHtml(fieldName)+'" value="'+escHtml(it.path)+'"><button type="button" title="Remove">&times;</button>';chip.querySelector('button').addEventListener('click',()=>chip.remove());listEl.appendChild(chip);});}
    }
    closeModal();
  }
  document.querySelectorAll('.js-open-media-library').forEach(btn=>btn.addEventListener('click',()=>{
    currentTrigger=btn;activeMode=btn.dataset.mode==='multi'?'multi':'single';selectedPaths=new Set();
    if(activeMode==='single'&&btn.dataset.targetInput){const cur=document.getElementById(btn.dataset.targetInput)?.value;if(cur)selectedPaths.add(cur);}
    activeFolder=btn.dataset.defaultFolder||'all';tabsWrap.querySelectorAll('.mkb-media-tab').forEach(t=>t.classList.toggle('active',t.dataset.folder===activeFolder));
    updateConfirmLabel();renderGrid();modal.classList.add('open');
  }));
  tabsWrap.querySelectorAll('.mkb-media-tab').forEach(t=>t.addEventListener('click',()=>{activeFolder=t.dataset.folder||'all';tabsWrap.querySelectorAll('.mkb-media-tab').forEach(x=>x.classList.toggle('active',x===t));renderGrid();}));
  searchIn.addEventListener('input',renderGrid);
  document.getElementById('mkbMediaCloseBtn').addEventListener('click',closeModal);
  document.getElementById('mkbMediaCancelBtn').addEventListener('click',closeModal);
  confirmBtn.addEventListener('click',applySelection);
  modal.addEventListener('click',e=>{if(e.target===modal)closeModal();});
})();
</script>
</body>
</html>`;
}

function renderAdminLogin(error = '', csrfToken = '') {
  return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — StyleStudioByMKB</title>
  <link href="https://fonts.googleapis.com/css2?family=Albert+Sans:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="icon" href="${esc(assetVer('/assets/images/logo-original.jpg'))}" type="image/jpeg">
  <link rel="stylesheet" href="${esc(assetVer('/assets/css/admin.css'))}">
</head>
<body class="admin-login-body">
  <div class="admin-login-card">
    <div class="login-brand"><img src="/assets/images/logo.png" alt="Style Studio by MKB" class="admin-login-logo"></div>
    <h2>Store Admin Panel</h2>
    <p class="login-sub">Sign in to manage products, FAQs, categories, orders &amp; custom requests.</p>
    ${error ? `<div class="admin-alert error">${esc(error)}</div>` : ''}
    <form method="POST" action="/admin/login">
      ${csrfInput(csrfToken)}
      <div class="admin-form-group"><label>Username</label><input type="text" name="username" required placeholder="Enter username" autocomplete="username"></div>
      <div class="admin-form-group"><label>Password</label><input type="password" name="password" required placeholder="Enter password" autocomplete="current-password"></div>
      <button type="submit" class="admin-btn admin-btn-primary admin-btn-full">Sign In</button>
    </form>
    <a href="/" class="back-to-store-link">&larr; Return to StyleStudioByMKB Storefront</a>
  </div>
</body>
</html>`;
}

function renderDashboard(store) {
  const rev = store.orders.filter(o => o.order_status !== 'Cancelled').reduce((a, o) => a + Number(o.total_amount || 0), 0);
  const recentOrders = [...store.orders].sort((a, b) => b.id - a.id).slice(0, 6);
  const recentCustom = [...store.custom_orders].sort((a, b) => b.id - a.id).slice(0, 5);
  return `
<div class="admin-stats-grid">
  <div class="admin-stat-card"><div class="stat-icon revenue"><i class="las la-wallet"></i></div><div class="stat-info"><span>Total Revenue</span><h3>${formatPrice(rev, store)}</h3></div></div>
  <div class="admin-stat-card"><div class="stat-icon orders"><i class="las la-shopping-bag"></i></div><div class="stat-info"><span>Store Orders</span><h3>${store.orders.length}</h3></div></div>
  <div class="admin-stat-card"><div class="stat-icon pending"><i class="las la-cut"></i></div><div class="stat-info"><span>Custom Orders</span><h3>${store.custom_orders.length}</h3></div></div>
  <div class="admin-stat-card"><div class="stat-icon products"><i class="las la-tshirt"></i></div><div class="stat-info"><span>Catalog Products</span><h3>${store.products.length}</h3></div></div>
</div>
<div class="admin-dashboard-grid">
  <div class="admin-card">
    <div class="admin-card-header"><h2>Recent Store Orders</h2><a href="/admin/orders" class="admin-link-btn">Manage All &rarr;</a></div>
    <div class="admin-table-responsive"><table class="admin-table">
      <thead><tr><th>Order #</th><th>Customer</th><th>City</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>${recentOrders.map(o => `<tr>
        <td><strong>${esc(o.order_number)}</strong></td>
        <td><div>${esc(o.customer_name)}</div><small class="text-muted">${esc(o.customer_phone)}</small></td>
        <td>${esc(o.customer_city)}</td>
        <td><strong>${formatPrice(o.total_amount, store)}</strong></td>
        <td><span class="status-badge status-${esc(o.order_status).toLowerCase()}">${esc(o.order_status)}</span></td>
        <td><a href="/admin/orders?view=${o.id}" class="admin-btn admin-btn-sm admin-btn-outline">Manage</a></td>
      </tr>`).join('')}</tbody>
    </table></div>
  </div>
  <div class="admin-card">
    <div class="admin-card-header"><h2>Recent Custom Requests</h2><a href="/admin/custom-orders" class="admin-link-btn">View All &rarr;</a></div>
    <div class="admin-mini-products">${recentCustom.map(co => `<div class="admin-mini-prod-item">
      ${co.reference_image ? `<img src="${esc(asset(co.reference_image))}" alt="">` : ''}
      <div class="mini-prod-meta"><h4>${esc(co.reference_number)} &mdash; ${esc(co.customer_name)}</h4><span>${esc(co.category_name)} &bull; ${esc(co.status)}</span></div>
      <a href="/admin/custom-orders?view=${co.id}" class="admin-btn admin-btn-sm admin-btn-outline">Open</a>
    </div>`).join('')}</div>
  </div>
</div>`;
}

function renderProductsAdmin(store, editProd, showForm, csrfToken = '') {
  const categories = getCategoriesWithCounts(store);
  const products = [...store.products].sort((a, b) => b.id - a.id);
  const editFaqs = (editProd && Array.isArray(editProd.faqs) && editProd.faqs.length) ? editProd.faqs : [{ question: '', answer: '' }];

  let formHtml = '';
  if (showForm) {
    formHtml = `
<div class="admin-card mb-25">
  <div class="admin-card-header"><h2>${editProd ? 'Edit Product &amp; FAQs' : 'Add New Product'}</h2><a href="/admin/products" class="admin-btn admin-btn-outline admin-btn-sm">&larr; Back to List</a></div>
  <form method="POST" action="/admin/products/save" enctype="multipart/form-data">
    ${csrfInput(csrfToken)}
    <input type="hidden" name="id" value="${editProd ? editProd.id : 0}">
    <input type="hidden" name="existing_main_image" value="${esc(editProd ? editProd.main_image : 'uploads/products/mkb-formal-lilac-1.jpg')}">
    <input type="hidden" name="library_main_image" id="libraryMainImgInput" value="">
    <div class="admin-form-grid-2">
      <div>
        <div class="admin-form-group"><label>Product Title *</label><input type="text" name="title" required value="${esc(editProd ? editProd.title : '')}" placeholder="e.g. Royal Rose Tissue Formal"></div>
        <div class="admin-form-row-2">
          <div class="admin-form-group"><label>Category *</label><select name="category_id" required>${categories.map(c => `<option value="${c.id}" ${editProd && editProd.category_id === c.id ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}</select></div>
          <div class="admin-form-group"><label>SKU</label><input type="text" name="sku" value="${esc(editProd ? editProd.sku : '')}" placeholder="e.g. MKB-FM-210"></div>
        </div>
        <div class="admin-form-row-3">
          <div class="admin-form-group"><label>Price (PKR) *</label><input type="number" step="0.01" name="price" required value="${editProd ? editProd.price : ''}"></div>
          <div class="admin-form-group"><label>Sale Price</label><input type="number" step="0.01" name="sale_price" value="${editProd && editProd.sale_price ? editProd.sale_price : ''}"></div>
          <div class="admin-form-group"><label>Stock</label><input type="number" name="stock" value="${editProd ? editProd.stock : 15}"></div>
        </div>
        <div class="admin-form-row-2">
          <div class="admin-form-group"><label>Sizes</label><input type="text" name="sizes" value="${esc(editProd ? editProd.sizes : 'Small,Medium,Large,XL,XXL')}"></div>
          <div class="admin-form-group"><label>Color</label><input type="text" name="color" value="${esc(editProd ? editProd.color : '')}"></div>
        </div>
        <div class="admin-form-group"><label>Fabric</label><input type="text" name="fabric" value="${esc(editProd ? editProd.fabric : 'Pure Organza & Raw Silk')}"></div>
        <div class="admin-form-group"><label>Short Description</label><textarea name="short_description" rows="2">${esc(editProd ? editProd.short_description : '')}</textarea></div>
        <div class="admin-form-group"><label>Full Description</label><textarea name="description" rows="3">${esc(editProd ? editProd.description : '')}</textarea></div>
        <div class="admin-flags-box mt-20">
          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
            <div><span class="flags-heading" style="margin-bottom:2px;"><i class="las la-question-circle"></i> Product FAQ Section (Optional)</span><small class="text-muted">Add custom questions &amp; answers for this product.</small></div>
            <div style="display:flex;gap:6px;"><button type="button" class="admin-btn admin-btn-outline admin-btn-sm" id="loadDefaultFaqsBtn">Pre-fill Starter FAQs</button><button type="button" class="admin-btn admin-btn-primary admin-btn-sm" id="addFaqRowBtn">+ Add FAQ</button></div>
          </div>
          <div id="faqBuilderList" style="display:flex;flex-direction:column;gap:12px;">
            ${editFaqs.map(fq => `<div class="admin-faq-row" style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:12px;">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;"><strong style="font-size:12px;color:#475569;">FAQ Item</strong><button type="button" class="admin-btn admin-btn-danger admin-btn-sm js-remove-faq" style="padding:3px 8px;font-size:11px;">Remove</button></div>
              <div class="admin-form-group" style="margin-bottom:8px;"><input type="text" name="faq_q" placeholder="Question..." value="${esc(fq.question)}"></div>
              <div class="admin-form-group" style="margin-bottom:0;"><textarea name="faq_a" rows="2" placeholder="Answer...">${esc(fq.answer)}</textarea></div>
            </div>`).join('')}
          </div>
        </div>
      </div>
      <div>
        <div class="admin-upload-box mb-25">
          <span class="upload-box-label">Main Product Photo</span>
          <div class="image-preview-area"><img id="mainImgPreview" src="${esc(asset(editProd ? editProd.main_image : 'uploads/products/mkb-formal-lilac-1.jpg'))}" alt="" style="${editProd && editProd.main_image ? '' : 'display:none;'}"></div>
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
          ${editProd && Array.isArray(editProd.gallery_images) && editProd.gallery_images.length ? `<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;">${editProd.gallery_images.map(g => `<label style="display:flex;flex-direction:column;align-items:center;gap:4px;font-size:11px;cursor:pointer;"><img src="${esc(asset(g))}" alt="" style="width:54px;height:72px;object-fit:cover;border-radius:6px;border:1px solid #cbd5e1;"><span><input type="checkbox" name="remove_gallery" value="${esc(g)}"> Remove</span></label>`).join('')}</div>` : ''}
          <div id="libraryGallerySelectedWrap" class="mkb-lib-gallery-chips"></div>
          <div class="mkb-lib-actions-row" style="margin-bottom:8px;">
            <button type="button" class="admin-btn admin-btn-outline admin-btn-sm js-open-media-library"
              data-mode="multi" data-default-folder="products"
              data-gallery-list="libraryGallerySelectedWrap" data-gallery-field="library_gallery">
              <i class="las la-images"></i> + Add from Website Library
            </button>
          </div>
          <input type="file" name="gallery_images" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
          <small class="text-muted" style="display:block;margin-top:6px;">Select from Website Library or upload up to 10 extra angle / detail photos.</small>
        </div>
        <div class="admin-upload-box mb-25">
          <span class="upload-box-label"><i class="las la-video"></i> Product Video (Gallery Option)</span>
          ${editProd && editProd.video_url ? `<div style="margin-bottom:10px;"><video src="${esc(editProd.video_url.startsWith('http') ? editProd.video_url : asset(editProd.video_url))}" controls playsinline style="width:100%;max-height:210px;border-radius:8px;background:#111;"></video><label class="admin-checkbox" style="margin-top:6px;"><input type="checkbox" name="remove_video" value="1"> Remove current video</label></div>` : ''}
          <input type="file" name="product_video" accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov">
          <div class="admin-form-group" style="margin-top:10px;margin-bottom:0;">
            <label style="font-size:12px;">Or Paste Direct Video URL (.mp4 / .webm)</label>
            <input type="url" name="video_url" value="${esc(editProd && editProd.video_url && editProd.video_url.startsWith('http') ? editProd.video_url : '')}" placeholder="https://.../dress-video.mp4">
          </div>
          <small class="text-muted" style="display:block;margin-top:6px;">Upload MP4, WebM or MOV (up to 50MB). Shows right inside the product gallery!</small>
        </div>
        <div class="admin-flags-box mb-25">
          <span class="flags-heading">Display &amp; Tailoring Options</span>
          <label class="admin-checkbox"><input type="checkbox" name="is_best_seller" value="1" ${editProd && editProd.is_best_seller ? 'checked' : ''}> Best Seller</label>
          <label class="admin-checkbox"><input type="checkbox" name="is_new_arrival" value="1" ${!editProd || editProd.is_new_arrival ? 'checked' : ''}> New Arrival</label>
          <label class="admin-checkbox"><input type="checkbox" name="is_made_to_order" value="1" ${editProd && editProd.is_made_to_order ? 'checked' : ''}> Made to Order</label>
          <label class="admin-checkbox"><input type="checkbox" name="allow_custom_size" value="1" ${!editProd || editProd.allow_custom_size ? 'checked' : ''}> Allow Custom Size</label>
          <label class="admin-checkbox"><input type="checkbox" name="is_sale" value="1" ${editProd && editProd.is_sale ? 'checked' : ''}> On Sale</label>
        </div>
        <button type="submit" class="admin-btn admin-btn-primary admin-btn-full">Save Product</button>
      </div>
    </div>
  </form>
</div>
<script>
(function(){
  const list=document.getElementById('faqBuilderList'),addBtn=document.getElementById('addFaqRowBtn'),starterBtn=document.getElementById('loadDefaultFaqsBtn');
  if(!list)return;
  function mkRow(q='',a=''){
    const d=document.createElement('div');d.className='admin-faq-row';d.style.cssText='background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:12px;';
    d.innerHTML='<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;"><strong style="font-size:12px;color:#475569;">FAQ Item</strong><button type="button" class="admin-btn admin-btn-danger admin-btn-sm js-remove-faq" style="padding:3px 8px;font-size:11px;">Remove</button></div><div class="admin-form-group" style="margin-bottom:8px;"><input type="text" name="faq_q" placeholder="Question..." value="'+q.replace(/"/g,'&quot;')+'"></div><div class="admin-form-group" style="margin-bottom:0;"><textarea name="faq_a" rows="2" placeholder="Answer...">'+a+'</textarea></div>';
    d.querySelector('.js-remove-faq').addEventListener('click',()=>d.remove());return d;
  }
  list.querySelectorAll('.js-remove-faq').forEach(b=>b.addEventListener('click',()=>b.closest('.admin-faq-row').remove()));
  if(addBtn)addBtn.addEventListener('click',()=>list.appendChild(mkRow()));
  if(starterBtn)starterBtn.addEventListener('click',()=>{list.innerHTML='';[['What is the delivery timeline for this outfit?','Ready-to-ship pieces dispatch in 2–4 working days; made-to-order pieces take 10–14 working days with worldwide shipping.'],['Can I order this in custom measurements or another color?','Yes! Select Custom Size on this product page or WhatsApp us at +92 325 4724620.'],['How should I care for the fabric and embroidery?','We recommend professional dry cleaning only and storing in a breathable garment bag.']].forEach(([q,a])=>list.appendChild(mkRow(q,a)));});
})();
</script>`;
  }

  return `${formHtml}
<div class="admin-card">
  <div class="admin-card-header"><h2>All Products (${products.length})</h2><a href="/admin/products?action=new" class="admin-btn admin-btn-primary admin-btn-sm">+ Add New Product</a></div>
  <div class="admin-table-responsive"><table class="admin-table">
    <thead><tr><th>Photo</th><th>Product</th><th>Category</th><th>Price</th><th>FAQs</th><th>Stock</th><th>Actions</th></tr></thead>
    <tbody>${products.map(p => {
      const cat = store.categories.find(c => c.id === p.category_id);
      const faqCnt = Array.isArray(p.faqs) ? p.faqs.length : 0;
      return `<tr>
        <td><img src="${esc(asset(p.main_image))}" alt="" class="admin-table-thumb"></td>
        <td><strong>${esc(p.title)}</strong>${p.video_url ? ` <span class="size-badge" style="background:#161616;color:#fff;margin-left:4px;"><i class="las la-play"></i> Video</span>` : ''}<small class="d-block text-muted">${esc(p.sku)}</small></td>
        <td>${esc(cat ? cat.name : '—')}</td>
        <td><strong>${formatPrice(getEffectivePrice(p), store)}</strong></td>
        <td><span class="size-badge">${faqCnt > 0 ? faqCnt + ' Custom' : 'Default'}</span></td>
        <td><span class="stock-pill ${p.stock > 3 ? 'ok' : 'low'}">${p.stock}</span></td>
        <td><div class="table-action-btns"><a href="/admin/products?edit=${p.id}" class="admin-btn admin-btn-sm admin-btn-outline">Edit</a><form method="POST" action="/admin/products/delete/${p.id}" onsubmit="return confirm('Delete product?');">${csrfInput(csrfToken)}<button type="submit" class="admin-btn admin-btn-sm admin-btn-danger">Delete</button></form></div></td>
      </tr>`;
    }).join('')}</tbody>
  </table></div>
</div>`;
}

function renderOrdersAdmin(store, viewOrder, csrfToken = '') {
  let detailHtml = '';
  if (viewOrder) {
    const waPhone = normalizeWaPhone(viewOrder.customer_phone);
    detailHtml = `
<div class="admin-card mb-25">
  <div class="admin-card-header">
    <div><img src="/assets/images/logo.png" alt="Style Studio by MKB" class="admin-invoice-logo"><h2>Order #${esc(viewOrder.order_number)}</h2></div>
    <div class="header-actions-inline no-print"><button type="button" onclick="window.print()" class="admin-btn admin-btn-outline admin-btn-sm"><i class="las la-print"></i> Print Invoice</button><a href="/admin/orders" class="admin-btn admin-btn-outline admin-btn-sm">&larr; All Orders</a></div>
  </div>
  <div class="admin-order-detail-grid">
    <div>
      <div class="order-info-boxes mb-25">
        <div class="order-info-box"><h4>Customer</h4><p><strong>${esc(viewOrder.customer_name)}</strong></p><p>${esc(viewOrder.customer_phone)}</p><a href="https://wa.me/${esc(waPhone)}" target="_blank" class="admin-wa-btn no-print"><i class="lab la-whatsapp"></i> WhatsApp Customer</a></div>
        <div class="order-info-box"><h4>Shipping &amp; Payment</h4><p>${esc(viewOrder.customer_address)}, ${esc(viewOrder.customer_city)}</p><p class="mt-10"><strong>${esc(viewOrder.payment_method)}</strong> (${esc(viewOrder.payment_status)})</p></div>
      </div>
      <table class="admin-table">
        <thead><tr><th>Product</th><th>Size / Custom</th><th>Qty</th><th>Total</th></tr></thead>
        <tbody>${(viewOrder.items || []).map(it => `<tr><td><strong>${esc(it.product_title)}</strong></td><td><span class="size-badge">${esc(it.size)}</span>${it.custom_measurements ? `<div class="customer-note-callout">${esc(it.custom_measurements)}</div>` : ''}</td><td>${it.quantity}</td><td><strong>${formatPrice(it.line_total, store)}</strong></td></tr>`).join('')}</tbody>
      </table>
    </div>
    <div class="order-status-Action-panel no-print">
      <h3>Update Status</h3>
      <form method="POST" action="/admin/orders/update/${viewOrder.id}">
        ${csrfInput(csrfToken)}
        <div class="admin-form-group"><label>Order Status</label><select name="order_status">${['Pending','Confirmed','Processing','Shipped','Delivered','Cancelled'].map(st => `<option value="${st}" ${viewOrder.order_status === st ? 'selected' : ''}>${st}</option>`).join('')}</select></div>
        <div class="admin-form-group"><label>Payment Status</label><select name="payment_status">${['Unpaid','Paid','Advance Paid','Refunded'].map(ps => `<option value="${ps}" ${viewOrder.payment_status === ps ? 'selected' : ''}>${ps}</option>`).join('')}</select></div>
        <div class="admin-form-group"><label>Admin Notes</label><textarea name="admin_notes" rows="3">${esc(viewOrder.admin_notes || '')}</textarea></div>
        <button type="submit" class="admin-btn admin-btn-primary admin-btn-full">Save Changes</button>
      </form>
    </div>
  </div>
</div>`;
  }
  const orders = [...store.orders].sort((a, b) => b.id - a.id);
  return `${detailHtml}
<div class="admin-card">
  <div class="admin-card-header"><h2>All Orders (${orders.length})</h2></div>
  <div class="admin-table-responsive"><table class="admin-table">
    <thead><tr><th>Order #</th><th>Customer</th><th>City</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>${orders.map(o => `<tr>
      <td><strong>${esc(o.order_number)}</strong></td>
      <td>${esc(o.customer_name)}<small class="d-block text-muted">${esc(o.customer_phone)}</small></td>
      <td>${esc(o.customer_city)}</td>
      <td><strong>${formatPrice(o.total_amount, store)}</strong></td>
      <td><span class="status-badge status-${esc(o.order_status).toLowerCase()}">${esc(o.order_status)}</span></td>
      <td><a href="/admin/orders?view=${o.id}" class="admin-btn admin-btn-sm admin-btn-primary">Manage</a></td>
    </tr>`).join('')}</tbody>
  </table></div>
</div>`;
}

function renderCustomOrdersAdmin(store, viewCo, csrfToken = '') {
  let detailHtml = '';
  if (viewCo) {
    const waPhone = normalizeWaPhone(viewCo.customer_phone);
    detailHtml = `
<div class="admin-card mb-25">
  <div class="admin-card-header">
    <div><img src="/assets/images/logo.png" alt="Style Studio by MKB" class="admin-invoice-logo"><h2>Custom Order #${esc(viewCo.reference_number)}</h2></div>
    <div class="header-actions-inline no-print"><button type="button" onclick="window.print()" class="admin-btn admin-btn-outline admin-btn-sm"><i class="las la-print"></i> Print Tailoring Sheet</button><a href="/admin/custom-orders" class="admin-btn admin-btn-outline admin-btn-sm">&larr; All Custom Orders</a></div>
  </div>
  <div class="admin-order-detail-grid">
    <div>
      <div class="order-info-boxes mb-25">
        <div class="order-info-box"><h4>Client</h4><p><strong>${esc(viewCo.customer_name)}</strong></p><p>${esc(viewCo.customer_phone)} &bull; ${esc(viewCo.customer_city)}</p><a href="https://wa.me/${esc(waPhone)}" target="_blank" class="admin-wa-btn no-print"><i class="lab la-whatsapp"></i> WhatsApp Quote</a></div>
        <div class="order-info-box"><h4>Preferences</h4><p><strong>Category:</strong> ${esc(viewCo.category_name)}</p><p><strong>Fabric:</strong> ${esc(viewCo.fabric_preference || '—')}</p><p><strong>Color:</strong> ${esc(viewCo.color_preference || '—')}</p><p><strong>Event:</strong> ${esc(viewCo.event_date || '—')}</p></div>
      </div>
      <div class="order-info-boxes mb-25">
        <div class="order-info-box"><h4>1. Shirt Measurements (Inches)</h4><p>Shoulder: <strong>${esc(viewCo.shoulder)}</strong> | Arm Hole: <strong>${esc(viewCo.arm_hole)}</strong> | Chest: <strong>${esc(viewCo.chest)}</strong> | Waist: <strong>${esc(viewCo.waist)}</strong> | Sleeves: <strong>${esc(viewCo.sleeves)}</strong> | Hip: <strong>${esc(viewCo.hip)}</strong> | Daman: <strong>${esc(viewCo.daman)}</strong> | Len: <strong>${esc(viewCo.shirt_length)}</strong></p></div>
        <div class="order-info-box"><h4>2. Trouser Measurements (Inches)</h4><p>Belt: <strong>${esc(viewCo.belt_lastic)}</strong> | Fly: <strong>${esc(viewCo.fly)}</strong> | Thigh: <strong>${esc(viewCo.thigh)}</strong> | Bottom: <strong>${esc(viewCo.bottom)}</strong> | Len: <strong>${esc(viewCo.trouser_length)}</strong> | Lastic: <strong>${esc(viewCo.lastic_style)}</strong></p></div>
      </div>
      ${viewCo.customization_notes ? `<div class="customer-note-callout"><strong>Notes:</strong> ${esc(viewCo.customization_notes)}</div>` : ''}
    </div>
    <div class="order-status-Action-panel no-print">
      <h3>Quote &amp; Status</h3>
      <form method="POST" action="/admin/custom-orders/update/${viewCo.id}">
        ${csrfInput(csrfToken)}
        <div class="admin-form-group"><label>Status</label><select name="status">${['Pending Review','Quoted','In Stitching','Ready','Shipped','Delivered','Cancelled'].map(st => `<option value="${st}" ${viewCo.status === st ? 'selected' : ''}>${st}</option>`).join('')}</select></div>
        <div class="admin-form-group"><label>Quoted Price (PKR)</label><input type="number" step="0.01" name="quoted_price" value="${viewCo.quoted_price || ''}"></div>
        <div class="admin-form-group"><label>Atelier Notes</label><textarea name="admin_notes" rows="3">${esc(viewCo.admin_notes || '')}</textarea></div>
        <button type="submit" class="admin-btn admin-btn-primary admin-btn-full">Update Custom Order</button>
      </form>
    </div>
  </div>
</div>`;
  }
  const list = [...store.custom_orders].sort((a, b) => b.id - a.id);
  return `${detailHtml}
<div class="admin-card">
  <div class="admin-card-header"><h2>Custom Order Requests (${list.length})</h2></div>
  <div class="admin-table-responsive"><table class="admin-table">
    <thead><tr><th>Ref #</th><th>Client</th><th>Category</th><th>Quote</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>${list.map(co => `<tr>
      <td><strong>${esc(co.reference_number)}</strong></td>
      <td>${esc(co.customer_name)}<small class="d-block text-muted">${esc(co.customer_phone)}</small></td>
      <td>${esc(co.category_name)}</td>
      <td>${co.quoted_price ? formatPrice(co.quoted_price, store) : 'Pending'}</td>
      <td><span class="status-badge status-${esc(co.status).toLowerCase().replace(/\s+/g, '-')}">${esc(co.status)}</span></td>
      <td><a href="/admin/custom-orders?view=${co.id}" class="admin-btn admin-btn-sm admin-btn-primary">Inspect</a></td>
    </tr>`).join('')}</tbody>
  </table></div>
</div>`;
}

function renderSettingsAdmin(store, editCat = null, csrfToken = '') {
  const s = store.settings;
  const categories = getCategoriesWithCounts(store);
  const curLayout = s.cat_section_layout || 'mosaic';
  return `
<div class="admin-dashboard-grid">
  <div class="admin-card">
    <div class="admin-card-header"><h2>Store &amp; Boutique WhatsApp Settings</h2></div>
    <form method="POST" action="/admin/settings/save">
      ${csrfInput(csrfToken)}
      <div class="admin-form-row-2">
        <div class="admin-form-group"><label>Website Name</label><input type="text" name="site_name" value="${esc(s.site_name)}"></div>
        <div class="admin-form-group"><label>Shipping Fee (0 = Free)</label><input type="number" name="shipping_fee" value="${esc(s.shipping_fee || '0')}"></div>
      </div>
      <div class="admin-form-group"><label>Official WhatsApp &amp; Phone Number</label><input type="text" name="whatsapp_1" value="${esc(s.whatsapp_1 || '+92 325 4724620')}"></div>
      <div class="admin-form-group"><label>WhatsApp Concierge Label</label><input type="text" name="whatsapp_1_label" value="${esc(s.whatsapp_1_label || '')}"></div>
      <div class="admin-form-group"><label>Store Contact Phone</label><input type="text" name="phone" value="${esc(s.phone || '+92 325 4724620')}"></div>
      <div class="admin-form-group"><label>Hero Headline</label><input type="text" name="hero_title" value="${esc(s.hero_title || '')}"></div>
      <div class="admin-form-group"><label>Address</label><input type="text" name="address" value="${esc(s.address || '')}"></div>
      <button type="submit" class="admin-btn admin-btn-primary">Save Store Settings</button>
    </form>
  </div>

  <div class="admin-card">
    <div class="admin-card-header"><h2>Homepage "Shop By Category" Design</h2></div>
    <form method="POST" action="/admin/settings/save-cat-section">
      ${csrfInput(csrfToken)}
      <div class="admin-form-group"><label>Eyebrow Label (Above Title)</label><input type="text" name="cat_section_eyebrow" value="${esc(s.cat_section_eyebrow !== undefined ? s.cat_section_eyebrow : 'CURATED BY ATELIER MKB')}" placeholder="CURATED BY ATELIER MKB"></div>
      <div class="admin-form-group"><label>Section Heading (H2)</label><input type="text" name="cat_section_title" value="${esc(s.cat_section_title || 'Shop By Category')}" required></div>
      <div class="admin-form-group"><label>Section Subtitle</label><textarea name="cat_section_subtitle" rows="2">${esc(s.cat_section_subtitle !== undefined ? s.cat_section_subtitle : 'From Ready-to-Ship Pret to Made-to-Order Formals, Kaftans, Sarees, Bridal Couture & Replicas.')}</textarea></div>
      <div class="admin-form-group">
        <label>Homepage Display Layout</label>
        <select name="cat_section_layout">
          <option value="mosaic" ${curLayout === 'mosaic' ? 'selected' : ''}>Editorial Spotlight Mosaic (Featured Bento + Cards)</option>
          <option value="grid" ${curLayout === 'grid' ? 'selected' : ''}>Classic Uniform Grid (3 Columns Desktop / 2 Mobile)</option>
          <option value="carousel" ${curLayout === 'carousel' ? 'selected' : ''}>Interactive Slider Carousel</option>
        </select>
      </div>
      <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">
        <label class="admin-checkbox"><input type="checkbox" name="cat_featured_only" value="1" ${String(s.cat_featured_only || '0') === '1' ? 'checked' : ''}> Show ONLY Featured Categories on Homepage</label>
        <label class="admin-checkbox"><input type="checkbox" name="cat_hide_empty" value="1" ${String(s.cat_hide_empty || '0') === '1' ? 'checked' : ''}> Automatically hide categories with 0 products</label>
      </div>
      <button type="submit" class="admin-btn admin-btn-primary">Save Category Section Design</button>
    </form>
  </div>

  <div class="admin-card" style="grid-column: 1 / -1;">
    <div class="admin-card-header">
      <h2>Dynamic Homepage Categories (${categories.length})</h2>
      ${editCat ? '<a href="/admin/settings" class="admin-btn admin-btn-sm">+ Add New Category Instead</a>' : ''}
    </div>
    <div style="overflow-x:auto;margin-bottom:28px;">
      <table class="admin-table">
        <thead>
          <tr><th>Photo</th><th>Category &amp; Subtitle</th><th>CTA Button</th><th>Order</th><th>Homepage Visibility &amp; Badges</th><th>Products</th><th>Actions</th></tr>
        </thead>
        <tbody>
          ${categories.map(c => {
            const showHome = c.show_on_home !== false;
            return `<tr>
              <td><img src="${esc(asset(c.image))}" alt="" style="width:46px;height:60px;object-fit:cover;object-position:top;border-radius:8px;border:1px solid #e5e1d8;"></td>
              <td>
                <strong>${esc(c.name)}</strong>
                ${c.subtitle ? `<div style="font-size:12px;color:#666;max-width:260px;">${esc(c.subtitle)}</div>` : ''}
                <div style="font-size:11px;color:#999;">/shop?category=${esc(c.slug)}</div>
              </td>
              <td><span style="font-size:12px;padding:3px 9px;border-radius:999px;background:#f4f2ee;border:1px solid #e0dcd3;">${esc(c.button_text || 'Shop Now')}</span></td>
              <td><strong>#${c.sort_order}</strong></td>
              <td>
                <div style="display:flex;flex-wrap:wrap;gap:5px;">
                  ${showHome ? '<span style="font-size:11px;padding:2px 8px;border-radius:999px;background:#e6f4ea;color:#137333;font-weight:600;">Visible on Home</span>' : '<span style="font-size:11px;padding:2px 8px;border-radius:999px;background:#f3f3f3;color:#777;">Hidden on Home</span>'}
                  ${c.is_featured ? '<span style="font-size:11px;padding:2px 8px;border-radius:999px;background:#161616;color:#f3dfba;font-weight:600;">★ Featured</span>' : ''}
                  ${c.is_made_to_order ? '<span style="font-size:11px;padding:2px 8px;border-radius:999px;background:#f5efe4;color:#6b5229;">Made to Order</span>' : ''}
                </div>
              </td>
              <td>${c.product_count}</td>
              <td>
                <div style="display:flex;gap:6px;align-items:center;">
                  <a href="/admin/settings?edit_cat=${c.id}#catEditorCard" class="admin-btn admin-btn-sm">Edit</a>
                  <form method="POST" action="/admin/settings/delete-category/${c.id}" onsubmit="return confirm('Delete category?');">${csrfInput(csrfToken)}<button type="submit" class="admin-btn admin-btn-sm admin-btn-danger">Delete</button></form>
                </div>
              </td>
            </tr>`;
          }).join('')}
        </tbody>
      </table>
    </div>

    <div id="catEditorCard" style="background:#faf9f6;border:1px solid #e7e2d9;border-radius:14px;padding:20px;">
      <h3 style="margin:0 0 14px;font-size:17px;">${editCat ? 'Edit Category: ' + esc(editCat.name) : 'Add New Category'}</h3>
      <form method="POST" action="/admin/settings/save-category" enctype="multipart/form-data">
        ${csrfInput(csrfToken)}
        <input type="hidden" name="cat_id" value="${editCat ? editCat.id : 0}">
        <input type="hidden" name="cat_library_image" id="catLibraryImgInput" value="">
        <div class="admin-form-row-2">
          <div class="admin-form-group"><label>Category Name *</label><input type="text" name="name" required value="${editCat ? esc(editCat.name) : ''}" placeholder="e.g. Festive Wear"></div>
          <div class="admin-form-group"><label>CTA Button Text</label><input type="text" name="button_text" value="${editCat ? esc(editCat.button_text || 'Shop Now') : 'Shop Now'}" placeholder="e.g. Explore Festive"></div>
        </div>
        <div class="admin-form-row-2">
          <div class="admin-form-group"><label>Editorial Subtitle</label><input type="text" name="subtitle" value="${editCat ? esc(editCat.subtitle || '') : ''}" placeholder="Short catchy tagline for homepage card"></div>
          <div class="admin-form-group"><label>Display Order (1 = First)</label><input type="number" name="sort_order" min="1" value="${editCat ? editCat.sort_order : categories.length + 1}"></div>
        </div>
        <div class="admin-form-group">
          <label>Category Showcase Photo (Portrait 3:4 recommended)</label>
          <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
            <img id="catImgPreview" src="${editCat && editCat.image ? esc(asset(editCat.image)) : ''}" alt="" style="width:54px;height:70px;object-fit:cover;object-position:top;border-radius:8px;border:1px solid #ddd;${editCat && editCat.image ? '' : 'display:none;'}">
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
          <label class="admin-checkbox"><input type="checkbox" name="show_on_home" value="1" ${!editCat || editCat.show_on_home !== false ? 'checked' : ''}> Show on Homepage</label>
          <label class="admin-checkbox"><input type="checkbox" name="is_featured" value="1" ${editCat && editCat.is_featured ? 'checked' : ''}> Featured Spotlight (Larger Bento Card)</label>
          <label class="admin-checkbox"><input type="checkbox" name="is_made_to_order" value="1" ${editCat && editCat.is_made_to_order ? 'checked' : ''}> Made to Order Badge</label>
        </div>
        <div style="display:flex;gap:10px;align-items:center;">
          <button type="submit" class="admin-btn admin-btn-primary">${editCat ? 'Update Category' : 'Add Category'}</button>
          ${editCat ? '<a href="/admin/settings" class="admin-btn">Cancel Edit</a>' : ''}
        </div>
      </form>
    </div>
  </div>

  <div class="admin-card" style="grid-column: 1 / -1;">
    <div class="admin-card-header"><h2><i class="las la-shield-alt"></i> Admin Security &amp; Password</h2></div>
    <form method="POST" action="/admin/settings/change-password">
      ${csrfInput(csrfToken)}
      <div class="admin-form-row-3">
        <div class="admin-form-group"><label>Current Password *</label><input type="password" name="current_password" required autocomplete="current-password"></div>
        <div class="admin-form-group"><label>New Password (Min 8 chars) *</label><input type="password" name="new_password" required minlength="8" autocomplete="new-password"></div>
        <div class="admin-form-group"><label>Confirm New Password *</label><input type="password" name="confirm_password" required minlength="8" autocomplete="new-password"></div>
      </div>
      <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm">Update Admin Password</button>
    </form>
  </div>
</div>`;
}

module.exports = { renderAdminLayout, renderAdminLogin, renderDashboard, renderProductsAdmin, renderOrdersAdmin, renderCustomOrdersAdmin, renderSettingsAdmin };
