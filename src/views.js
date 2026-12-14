const fs = require('fs');
const path = require('path');
const { getEffectivePrice, formatPrice, getCategoriesWithCounts, normalizeWaPhone } = require('./store');

const ROOT_DIR = path.join(__dirname, '..');
const mtimeCache = new Map();

function esc(val) {
  return String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function asset(p) {
  if (!p) return '/uploads/products/mkb-formal-lilac-1.jpg';
  if (/^https?:\/\//i.test(p)) return p;
  return '/' + String(p).replace(/^\/+/, '');
}

function assetVer(p) {
  const url = asset(p);
  if (/^https?:\/\//i.test(url)) return url;
  const rel = url.split('?')[0].replace(/^\/+/, '');
  const now = Date.now();
  const hit = mtimeCache.get(rel);
  let mtime = 0;
  if (hit && now - hit.ts < 5000) {
    mtime = hit.mtime;
  } else {
    try {
      const st = fs.statSync(path.join(ROOT_DIR, rel));
      if (st.isFile()) mtime = Math.floor(st.mtimeMs / 1000);
    } catch (e) {}
    mtimeCache.set(rel, { ts: now, mtime });
  }
  return mtime > 0 ? `${url.split('?')[0]}?v=${mtime}` : url;
}

function renderStars(rating, extraClass = '') {
  const r = Math.max(1, Math.min(5, Math.round(Number(rating) || 5)));
  let html = `<div class="aoud-stars ${extraClass}">`;
  for (let i = 1; i <= 5; i++) {
    html += `<i class="las la-star ${i <= r ? 'filled' : 'empty'}"></i>`;
  }
  return html + '</div>';
}

function renderSizeChartTables() {
  return `
<div class="mkb-size-chart-wrap">
  <div class="mkb-chart-section-label"><span class="mkb-chart-bar"></span><h4>1. SHIRTS MEASUREMENTS (INCHES)</h4></div>
  <div class="mkb-chart-table-scroll">
    <table class="mkb-official-table">
      <thead><tr><th>MEASUREMENT</th><th>SMALL</th><th>MEDIUM</th><th>LARGE</th><th>XL</th><th>XXL</th></tr></thead>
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
  <div class="mkb-chart-section-label mt-24"><span class="mkb-chart-bar"></span><h4>2. TROUSERS / BOTTOMS MEASUREMENTS (INCHES)</h4></div>
  <div class="mkb-chart-table-scroll">
    <table class="mkb-official-table">
      <thead><tr><th>MEASUREMENT</th><th>SMALL</th><th>MEDIUM</th><th>LARGE</th><th>XL</th><th>XXL</th></tr></thead>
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
    <a href="/custom-order" class="aoud-btn aoud-btn-black aoud-btn-sm"><i class="las la-cut"></i> Customize Your Order &rarr;</a>
  </div>
</div>`;
}

function renderWhatsAppCards(store) {
  const num = store.settings.whatsapp_1 || '+92 325 4724620';
  const lbl = store.settings.whatsapp_1_label || 'StyleStudioByMKB Official WhatsApp Concierge';
  const intl = normalizeWaPhone(num);
  const msg = encodeURIComponent('Assalam-o-Alaikum StyleStudioByMKB! I need boutique styling & order assistance.');
  return `
<div class="mkb-wa-assist-block">
  <div class="mkb-wa-assist-header">
    <span class="mkb-wa-bubble-icon"><i class="las la-comment-dots"></i></span>
    <span>BOUTIQUE WHATSAPP ASSISTANCE</span>
  </div>
  <div class="mkb-wa-cards-list">
    <a href="https://wa.me/${esc(intl)}?text=${msg}" target="_blank" rel="noopener" class="mkb-wa-number-card">
      <div class="mkb-wa-card-left">
        <span class="mkb-wa-phone-icon"><i class="las la-mobile"></i></span>
        <div class="mkb-wa-card-text">
          <strong>${esc(num)}</strong>
          <small>${esc(lbl)}</small>
        </div>
      </div>
      <span class="mkb-wa-chat-pill">CHAT &rarr;</span>
    </a>
  </div>
  <p class="mkb-wa-assist-caption">Tap to open WhatsApp chat instantly with our styling &amp; order team.</p>
</div>`;
}

function renderProductCard(product, store) {
  const eff = getEffectivePrice(product);
  const reg = Number(product.price);
  const isSale = eff < reg;
  const url = `/product/${product.id}`;
  const img = asset(product.main_image);
  const imgVer = assetVer(product.main_image);
  const cat = store.categories.find(c => c.id === product.category_id);
  let badge = '';
  if (isSale) {
    const pct = Math.round(((reg - eff) / reg) * 100);
    badge = `<span class="aoud-badge sale">-${pct}%</span>`;
  } else if (product.is_made_to_order) {
    badge = `<span class="aoud-badge mto">Made to Order</span>`;
  } else if (product.is_new_arrival) {
    badge = `<span class="aoud-badge new">New</span>`;
  }
  const priceHtml = isSale
    ? `<del>${formatPrice(reg, store)}</del> <span>${formatPrice(eff, store)}</span>`
    : `<span>${formatPrice(eff, store)}</span>`;

  const videoPill = product.video_url ? `<span class="mkb-video-pill"><i class="las la-play"></i> Video</span>` : '';

  return `
  <div class="aoud-product-card"
       data-id="${product.id}" data-title="${esc(product.title)}" data-price="${eff}"
       data-formatted-price="${esc(priceHtml)}" data-image="${esc(img)}" data-url="${url}"
       data-sku="${esc(product.sku)}" data-sizes="${esc(product.sizes || 'Small,Medium,Large,XL,XXL')}"
       data-fabric="${esc(product.fabric)}" data-desc="${esc(product.short_description)}">
    <div class="aoud-product-thumb">
      ${badge}
      ${videoPill}
      <a href="${url}" class="aoud-thumb-link"><img src="${esc(imgVer)}" alt="${esc(product.title)}" loading="lazy" decoding="async"></a>
      <div class="aoud-card-actions-top">
        <button type="button" class="aoud-icon-btn js-wishlist-btn" data-id="${product.id}" title="Wishlist"><i class="lar la-heart"></i></button>
        <button type="button" class="aoud-icon-btn js-quickview-btn" data-id="${product.id}" title="Quick View"><i class="las la-eye"></i></button>
      </div>
      <button type="button" class="aoud-add-bag-btn js-add-to-cart" data-id="${product.id}" data-size="Medium" title="Add to Bag"><i class="las la-shopping-bag"></i></button>
    </div>
    <div class="aoud-product-info">
      ${cat ? `<span class="mkb-card-cat">${esc(cat.name)}</span>` : ''}
      <h3 class="aoud-product-title"><a href="${url}">${esc(product.title)}</a></h3>
      <div class="aoud-product-price">${priceHtml}</div>
      ${renderStars(product.rating)}
    </div>
  </div>`;
}

function safeJsonLd(obj) {
  return JSON.stringify(obj).replace(/</g, '\\u003c');
}

function renderLayout({ title, metaTitle, description, keywords, robots = 'index, follow, max-image-preview:large, max-snippet:-1', ogType = 'website', ogImage = '/uploads/banners/mkb-ai-hero.jpg', canonicalUrl, origin = 'https://stylestudiobymkb.com', schemas = [], store, cartCount, cartSubtotal, currentPath = '/', currentCat = '', content }) {
  const s = store.settings;
  const siteName = s.site_name || 'StyleStudioByMKB';
  const siteEmail = s.email || 'moomanakhanbaloch@stylestudiobymkb.com';
  const waNum = s.whatsapp_1 || '+92 325 4724620';
  const primaryWa = normalizeWaPhone(waNum);
  const categories = getCategoriesWithCounts(store);

  const fullTitle = metaTitle || (title ? `${title} | ${siteName}` : `${siteName} — Luxury Pakistani Pret, Formals, Bridal Couture & Custom Tailoring`);
  const fullDesc = description || 'Shop StyleStudioByMKB (Shop MKB) by Moomana Khan Baloch for luxury Pakistani Ready-to-Ship Pret, Made-to-Order Formals, Bridal Couture, Kaftans, Sarees & Replicas with custom stitching and worldwide shipping.';
  const fullKeys = keywords || 'StyleStudioByMKB, Shop MKB, Pakistani luxury pret, Pakistani formals made to order, Pakistani bridal couture, bespoke tailoring Pakistan, custom stitched dresses, Pakistani kaftans, Pakistani sarees, worldwide shipping Pakistani clothes';
  const fullCanonical = canonicalUrl || `${origin}${currentPath}`;
  const fullOgImage = ogImage && ogImage.startsWith('http') ? ogImage : `${origin}/${String(ogImage || 'uploads/banners/mkb-ai-hero.jpg').replace(/^\/+/, '')}`;

  const globalSchema = {
    '@context': 'https://schema.org',
    '@graph': [
      {
        '@type': 'Organization',
        '@id': `${origin}/#organization`,
        name: siteName,
        alternateName: 'Shop MKB',
        url: `${origin}/`,
        logo: `${origin}/assets/images/logo-original.jpg`,
        email: siteEmail,
        telephone: waNum,
        founder: { '@type': 'Person', name: 'Moomana Khan Baloch', jobTitle: 'Founder & Creative Director' },
        contactPoint: {
          '@type': 'ContactPoint',
          telephone: waNum,
          email: siteEmail,
          contactType: 'customer service',
          areaServed: 'Worldwide',
          availableLanguage: ['English', 'Urdu']
        }
      },
      {
        '@type': 'ClothingStore',
        '@id': `${origin}/#store`,
        name: siteName,
        image: `${origin}/uploads/banners/mkb-ai-hero.jpg`,
        url: `${origin}/`,
        telephone: waNum,
        email: siteEmail,
        priceRange: 'PKR',
        address: { '@type': 'PostalAddress', addressLocality: 'Lahore', addressRegion: 'Punjab', addressCountry: 'PK' },
        areaServed: 'Worldwide',
        parentOrganization: { '@id': `${origin}/#organization` }
      },
      {
        '@type': 'WebSite',
        '@id': `${origin}/#website`,
        url: `${origin}/`,
        name: siteName,
        description: 'Luxury Pakistani Pret, Made-to-Order Formals, Bridal Couture, Kaftans, Sarees & Bespoke Tailoring with Worldwide Shipping.',
        publisher: { '@id': `${origin}/#organization` },
        potentialAction: {
          '@type': 'SearchAction',
          target: `${origin}/shop?q={search_term_string}`,
          'query-input': 'required name=search_term_string'
        }
      }
    ]
  };

  const schemaScripts = [globalSchema, ...(Array.isArray(schemas) ? schemas : [])]
    .map(sc => `  <script type="application/ld+json">${safeJsonLd(sc)}</script>`)
    .join('\n');

  const catNavLinks = categories.map(c =>
    `<a href="/shop?category=${encodeURIComponent(c.slug)}" class="mkb-cat-nav-link ${currentCat === c.slug ? 'active' : ''}">${esc(c.name)}</a>`
  ).join('');

  const drawerCatLinks = categories.map(c =>
    `<li><a href="/shop?category=${encodeURIComponent(c.slug)}" class="${currentCat === c.slug ? 'active' : ''}"><span>${esc(c.name)}</span><i class="las la-angle-right"></i></a></li>`
  ).join('');

  const footerCatLinks = categories.map(c =>
    `<li><a href="/shop?category=${encodeURIComponent(c.slug)}">${esc(c.name)}</a></li>`
  ).join('');

  return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>${esc(fullTitle)}</title>
  <meta name="description" content="${esc(fullDesc)}">
  <meta name="keywords" content="${esc(fullKeys)}">
  <meta name="author" content="Moomana Khan Baloch — StyleStudioByMKB">
  <meta name="robots" content="${esc(robots)}">
  <meta name="google-site-verification" content="6j9xTnW9o6NsLP9jyDwrj0cw0w8NBWHg4fw7DuyaZ1I" />
  <!-- Google Tag Manager -->
  <script async src="https://www.googletagmanager.com/gtm.js?id=GTM-TCRWCDPP"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
  </script>
  <link rel="canonical" href="${esc(fullCanonical)}">
  <meta property="og:site_name" content="${esc(siteName)}">
  <meta property="og:locale" content="en_US">
  <meta property="og:type" content="${esc(ogType)}">
  <meta property="og:title" content="${esc(fullTitle)}">
  <meta property="og:description" content="${esc(fullDesc)}">
  <meta property="og:url" content="${esc(fullCanonical)}">
  <meta property="og:image" content="${esc(fullOgImage)}">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="${esc(fullTitle)}">
  <meta name="twitter:description" content="${esc(fullDesc)}">
  <meta name="twitter:image" content="${esc(fullOgImage)}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="dns-prefetch" href="https://www.googletagmanager.com">
  ${currentPath === '/' ? `<link rel="preload" as="image" href="${esc(assetVer('/uploads/banners/mkb-ai-hero.jpg'))}" fetchpriority="high">` : ''}
  <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Albert+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Poppins:wght@400;500;600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
  <link rel="preload" as="style" href="https://maxst.icons8.com/vue-static/landings/line-awesome/line-awesome/1.3.0/css/line-awesome.min.css" onload="this.onload=null;this.rel='stylesheet'">
  <noscript>
    <link href="https://fonts.googleapis.com/css2?family=Albert+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://maxst.icons8.com/vue-static/landings/line-awesome/line-awesome/1.3.0/css/line-awesome.min.css">
  </noscript>
  <link rel="icon" href="${esc(assetVer('/assets/images/logo-original.jpg'))}" type="image/jpeg">
  <link rel="stylesheet" href="${esc(assetVer('/assets/css/style.css'))}">
${schemaScripts}
  <script>
    window.MKB_CONFIG = {
      baseUrl: "",
      apiUrl: "/api/cart",
      checkoutUrl: "/checkout",
      currency: ${JSON.stringify(s.currency_symbol || '₨')}
    };
  </script>
</head>
<body>
  <div class="mkb-announcement-bar"><div class="aoud-container"><span>${esc(s.announcement_text)}</span></div></div>

  <header class="aoud-header mkb-header-v2" id="siteHeader">
    <div class="mkb-header-top-row">
      <div class="mkb-header-left-slot">
        <button type="button" class="aoud-mobile-toggle" id="mobileMenuBtn" aria-label="Open Menu"><i class="las la-bars"></i></button>
        <a href="/shop" class="mkb-header-desktop-link ${currentPath === '/shop' && !currentCat ? 'active' : ''}"><i class="las la-store-alt"></i> Shop All</a>
      </div>
      <div class="mkb-header-center-logo">
        <a href="/" class="mkb-brand-logo" aria-label="Style Studio by MKB Home"><img src="${esc(assetVer('/assets/images/logo.png'))}" alt="Style Studio by MKB" class="mkb-site-logo" decoding="async"></a>
      </div>
      <div class="aoud-header-actions">
        <button type="button" class="aoud-action-icon" id="openSearchBtn" title="Search"><i class="las la-search"></i></button>
        <a href="/admin" class="aoud-action-icon mkb-hide-xs" title="Admin Panel"><i class="las la-user-shield"></i></a>
        <button type="button" class="aoud-action-icon aoud-cart-trigger" id="openCartBtn" title="Shopping Bag">
          <i class="las la-shopping-bag"></i>
          <span class="aoud-cart-badge" id="headerCartCount">${cartCount}</span>
        </button>
      </div>
    </div>
    <nav class="mkb-category-main-nav" aria-label="Main Categories">
      <div class="mkb-category-main-scroll">
        <a href="/" class="mkb-cat-nav-link ${currentPath === '/' ? 'active' : ''}">Home</a>
        ${catNavLinks}
      </div>
    </nav>
  </header>

  <aside class="mkb-mobile-drawer" id="mainNav" aria-label="Mobile Navigation">
    <div class="mkb-drawer-head">
      <a href="/" class="mkb-brand-logo compact"><img src="/assets/images/logo.png" alt="Style Studio by MKB" class="mkb-site-logo compact"></a>
      <button type="button" class="aoud-mobile-close" id="mobileMenuClose"><i class="las la-times"></i></button>
    </div>
    <div class="mkb-drawer-body">
      <div class="mkb-drawer-section-label">SHOP MKB CATEGORIES</div>
      <ul class="mkb-drawer-links">
        <li><a href="/" class="${currentPath === '/' ? 'active' : ''}">Home</a></li>
        <li><a href="/shop" class="${currentPath === '/shop' && !currentCat ? 'active' : ''}">All Collections</a></li>
        ${drawerCatLinks}
      </ul>
      <div class="mkb-drawer-section-label mt-20">ATELIER SERVICES</div>
      <ul class="mkb-drawer-links services">
        <li><a href="/custom-order"><i class="las la-cut"></i> Customize Order (Made to Measure)</a></li>
        <li><button type="button" class="mkb-drawer-btn js-open-size-chart"><i class="las la-ruler-horizontal"></i> Size Chart Guide</button></li>
        <li><a href="/track-order"><i class="las la-shipping-fast"></i> Track My Order</a></li>
        <li><a href="/about"><i class="las la-info-circle"></i> About StyleStudioByMKB</a></li>
      </ul>
      <div class="mkb-drawer-wa-wrap">${renderWhatsAppCards(store)}</div>
    </div>
  </aside>

  <div class="aoud-backdrop" id="mobileBackdrop"></div>
  <main>${content}</main>

  <section class="aoud-features-section">
    <div class="aoud-container">
      <div class="aoud-features-grid">
        <div class="aoud-feature-card"><div class="aoud-feature-icon"><i class="las la-globe"></i></div><h4>Worldwide Shipping</h4><p>Express international &amp; local delivery worldwide</p></div>
        <div class="aoud-feature-card"><div class="aoud-feature-icon"><i class="las la-cut"></i></div><h4>Custom Tailoring</h4><p>Made-to-measure stitching to your exact fit</p></div>
        <div class="aoud-feature-card"><div class="aoud-feature-icon"><i class="las la-credit-card"></i></div><h4>Flexible Payment</h4><p>Cash on Delivery &amp; Direct Bank Transfer</p></div>
        <div class="aoud-feature-card"><div class="aoud-feature-icon"><i class="lab la-whatsapp"></i></div><h4>Boutique WhatsApp Care</h4><p>Instant styling &amp; order support</p></div>
      </div>
    </div>
  </section>

  <footer class="aoud-footer">
    <div class="aoud-container">
      <div class="mkb-footer-services-bar">
        <a href="/custom-order" class="mkb-footer-service-card"><span class="mkb-fs-icon"><i class="las la-cut"></i></span><div><strong>Customize Order</strong><small>Bespoke &amp; Made-to-Measure Stitching</small></div><i class="las la-arrow-right mkb-fs-arrow"></i></a>
        <button type="button" class="mkb-footer-service-card js-open-size-chart"><span class="mkb-fs-icon"><i class="las la-ruler-combined"></i></span><div><strong>Size Chart Guide</strong><small>Official Shirt &amp; Trouser Inches (S–XXL)</small></div><i class="las la-arrow-right mkb-fs-arrow"></i></button>
        <a href="/track-order" class="mkb-footer-service-card"><span class="mkb-fs-icon"><i class="las la-shipping-fast"></i></span><div><strong>Track My Order</strong><small>Live Dispatch &amp; Custom Order Status</small></div><i class="las la-arrow-right mkb-fs-arrow"></i></a>
      </div>

      <div class="aoud-footer-grid">
        <div class="aoud-footer-col brand-col">
          <a href="/" class="mkb-brand-logo footer-logo"><img src="${esc(assetVer('/assets/images/logo.png'))}" alt="Style Studio by MKB" class="mkb-site-logo footer" loading="lazy" decoding="async"></a>
          <ul class="aoud-contact-list mt-12">
            <li>${esc(s.address)}</li>
            <li><a href="mailto:${esc(s.email)}">Email: ${esc(s.email)}</a></li>
            <li><a href="tel:${esc(s.phone)}">Phone: ${esc(s.phone)}</a></li>
          </ul>
          <div class="aoud-social-links mt-12">
            <a href="#" aria-label="Instagram"><i class="lab la-instagram"></i></a>
            <a href="#" aria-label="Facebook"><i class="lab la-facebook-f"></i></a>
            <a href="#" aria-label="Pinterest"><i class="lab la-pinterest-p"></i></a>
            <a href="https://wa.me/${esc(primaryWa)}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="lab la-whatsapp"></i></a>
          </div>
        </div>
        <div class="aoud-footer-col"><h4 class="aoud-footer-heading">Shop MKB Categories</h4><ul class="aoud-footer-links">${footerCatLinks}</ul></div>
        <div class="aoud-footer-col">
          <h4 class="aoud-footer-heading">Client Care &amp; Orders</h4>
          <ul class="aoud-footer-links">
            <li><a href="/custom-order"><strong>Customize Order (Bespoke)</strong></a></li>
            <li><a href="/size-chart"><strong>Size Chart Guide</strong></a></li>
            <li><a href="/track-order"><strong>Track My Order</strong></a></li>
            <li><a href="/about">About StyleStudioByMKB</a></li>
            <li><a href="/shop?sale=1">Sale Edits</a></li>
          </ul>
        </div>
        <div class="aoud-footer-col newsletter-col">
          <h4 class="aoud-footer-heading">Join The Atelier List</h4>
          <p class="aoud-newsletter-text">Enjoy 15% off your first Pret or Formal order when you subscribe to StyleStudioByMKB.</p>
          <form class="aoud-newsletter-form" id="newsletterForm"><input type="email" name="email" placeholder="Your email address" required><button type="submit">Subscribe</button></form>
          <div class="aoud-newsletter-msg" id="newsletterMsg"></div>
        </div>
      </div>

      <div class="aoud-footer-bottom">
        <p>&copy; ${new Date().getFullYear()} ${esc(siteName)}. All Rights Reserved.</p>
        <div class="aoud-footer-admin-shortcut">
          <a href="/custom-order">Customize Order</a><span>&bull;</span>
          <a href="/size-chart">Size Chart Guide</a><span>&bull;</span>
          <a href="/track-order">Track My Order</a>
        </div>
      </div>
    </div>
  </footer>

  <div class="mkb-wa-floating-wrap">
    <div class="mkb-wa-popover" id="waPopover">
      <div class="mkb-wa-popover-top">
        <img src="/assets/images/logo-white.png" alt="Style Studio by MKB" class="mkb-wa-popover-logo">
        <button type="button" id="closeWaPopover"><i class="las la-times"></i></button>
      </div>
      ${renderWhatsAppCards(store)}
    </div>
    <button type="button" class="mkb-wa-float-btn" id="toggleWaPopover" aria-label="WhatsApp Us"><i class="lab la-whatsapp"></i><span>WhatsApp Us</span></button>
  </div>

  <div class="mkb-sizechart-modal" id="sizeChartModal">
    <div class="mkb-sizechart-dialog">
      <div class="mkb-sizechart-header">
        <div class="mkb-sizechart-title"><span class="mkb-ruler-emoji"><i class="las la-ruler-combined"></i></span><h3>STYLESTUDIOBYMKB OFFICIAL SIZE CHART</h3></div>
        <button type="button" class="mkb-modal-close-circle" id="closeSizeChartBtn"><i class="las la-times"></i></button>
      </div>
      <div class="mkb-sizechart-body">${renderSizeChartTables()}</div>
    </div>
  </div>

  <div class="aoud-cart-drawer" id="cartDrawer">
    <div class="aoud-cart-drawer-header"><h3>Shopping Bag (<span id="drawerCartCount">${cartCount}</span>)</h3><button type="button" class="aoud-drawer-close" id="closeCartBtn"><i class="las la-times"></i></button></div>
    <div class="aoud-cart-drawer-body" id="cartDrawerItems"></div>
    <div class="aoud-cart-drawer-footer">
      <div class="aoud-cart-subtotal-row"><span>Subtotal</span><strong id="drawerCartSubtotal">${cartSubtotal}</strong></div>
      <p class="aoud-cart-note">Worldwide shipping options calculated at checkout.</p>
      <div class="aoud-cart-drawer-buttons"><a href="/cart" class="aoud-btn aoud-btn-outline">View Bag</a><a href="/checkout" class="aoud-btn aoud-btn-black">Checkout Now</a></div>
    </div>
  </div>

  <div class="aoud-search-modal" id="searchModal">
    <button type="button" class="aoud-search-close" id="closeSearchBtn"><i class="las la-times"></i></button>
    <div class="aoud-search-container">
      <h3 class="aoud-search-heading">Search StyleStudioByMKB</h3>
      <form action="/shop" method="GET" class="aoud-search-bar-form"><input type="text" name="q" id="liveSearchInput" placeholder="Search pret, formals, bridal, kaftans, sarees, replicas..." autocomplete="off"><button type="submit"><i class="las la-search"></i></button></form>
      <div class="aoud-trending-keys"><span>Popular:</span><a href="/shop?category=new-arrivals">New Arrivals</a><a href="/shop?category=ready-to-ship-pret">Ready to Ship (Pret)</a><a href="/shop?category=formals-made-to-order">Formals</a><a href="/shop?category=kaftans">Kaftans</a><a href="/shop?category=sarees">Sarees</a><a href="/shop?category=bridal-couture-made-to-order">Bridal Couture</a><a href="/shop?category=replicas">Replicas</a></div>
      <div class="aoud-search-results-grid" id="liveSearchResults"></div>
    </div>
  </div>

  <div class="aoud-quickview-modal" id="quickViewModal">
    <div class="aoud-quickview-dialog">
      <button type="button" class="aoud-qv-close" id="closeQuickViewBtn"><i class="las la-times"></i></button>
      <div class="aoud-qv-grid">
        <div class="aoud-qv-image"><img src="" alt="" id="qvImage"></div>
        <div class="aoud-qv-details">
          <span class="aoud-qv-sku" id="qvSku"></span>
          <h2 class="aoud-qv-title" id="qvTitle"></h2>
          <div class="aoud-qv-price" id="qvPrice"></div>
          <p class="aoud-qv-desc" id="qvDesc"></p>
          <div class="aoud-qv-fabric"><strong>Fabric:</strong> <span id="qvFabric"></span></div>
          <div class="aoud-qv-sizes-wrap">
            <div class="aoud-size-header"><label>Select Size:</label><button type="button" class="aoud-size-guide-trigger js-open-size-chart"><i class="las la-ruler-horizontal"></i> Size Chart</button></div>
            <div class="aoud-size-pills" id="qvSizes"></div>
          </div>
          <div class="aoud-qv-actions">
            <div class="aoud-qty-box"><button type="button" id="qvQtyMinus">-</button><input type="number" id="qvQtyInput" value="1" min="1" max="20"><button type="button" id="qvQtyPlus">+</button></div>
            <button type="button" class="aoud-btn aoud-btn-black" id="qvAddToCartBtn"><i class="las la-shopping-bag"></i> Add to Bag</button>
          </div>
          <a href="#" id="qvFullLink" class="aoud-qv-full-link">View Full Details &amp; Custom Size &rarr;</a>
        </div>
      </div>
    </div>
  </div>

  <nav class="aoud-mobile-bottom-bar">
    <a href="/" class="${currentPath === '/' ? 'active' : ''}"><i class="las la-home"></i><span>Home</span></a>
    <a href="/shop" class="${currentPath === '/shop' ? 'active' : ''}"><i class="las la-store-alt"></i><span>Shop</span></a>
    <a href="/custom-order" class="${currentPath === '/custom-order' ? 'active' : ''}"><i class="las la-cut"></i><span>Customize</span></a>
    <button type="button" id="mobileCartTrigger" class="mobile-cart-btn"><i class="las la-shopping-bag"></i><span class="mobile-badge" id="mobileCartCount">${cartCount}</span><span>Bag</span></button>
    <a href="/track-order" class="${currentPath === '/track-order' ? 'active' : ''}"><i class="las la-shipping-fast"></i><span>Track</span></a>
  </nav>

  <div class="aoud-toast" id="aoudToast"></div>
  <script src="${esc(assetVer('/assets/js/main.js'))}" defer></script>
</body>
</html>`;
}

module.exports = { esc, asset, assetVer, renderStars, renderSizeChartTables, renderWhatsAppCards, renderProductCard, renderLayout };
