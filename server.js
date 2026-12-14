const express = require('express');
const cookieParser = require('cookie-parser');
const multer = require('multer');
const path = require('path');
const fs = require('fs');
const crypto = require('crypto');
const zlib = require('zlib');

const {
  loadStore, saveStore, hashPassword, slugify, normalizeWaPhone,
  getEffectivePrice, formatPrice, getCategoriesWithCounts, getHomeCategories,
  sanitizeLocalAssetPath, sanitizeVideoUrl, nextId
} = require('./src/store');
const {
  esc, asset, assetVer, renderStars, renderSizeChartTables, renderWhatsAppCards, renderProductCard, renderLayout
} = require('./src/views');
const {
  renderAdminLayout, renderAdminLogin, renderDashboard, renderProductsAdmin,
  renderOrdersAdmin, renderCustomOrdersAdmin, renderSettingsAdmin
} = require('./src/adminViews');

const app = express();
const PORT = process.env.PORT || 3000;
const bootStore = loadStore();
if (!bootStore.cookie_secret) {
  bootStore.cookie_secret = crypto.randomBytes(32).toString('hex');
  saveStore();
}
const COOKIE_SECRET = process.env.COOKIE_SECRET || bootStore.cookie_secret;

app.disable('x-powered-by');
app.set('trust proxy', 1);
app.use(express.urlencoded({ extended: true, limit: '10mb' }));
app.use(express.json({ limit: '10mb' }));
app.use(cookieParser(COOKIE_SECRET));

// HTTP Security Headers, LiteSpeed/Browser No-Cache for dynamic pages & Gzip Compression
app.use((req, res, next) => {
  res.setHeader('X-Content-Type-Options', 'nosniff');
  res.setHeader('X-Frame-Options', 'SAMEORIGIN');
  res.setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
  res.setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
  res.setHeader('X-XSS-Protection', '0');
  if (!req.path.startsWith('/assets/') && !req.path.startsWith('/uploads/')) {
    res.setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    res.setHeader('Pragma', 'no-cache');
    res.setHeader('Expires', '0');
    res.setHeader('X-LiteSpeed-Cache-Control', 'no-cache');
  }
  const origSend = res.send.bind(res);
  res.send = (body) => {
    if (typeof body === 'string' && body.length > 1024 && !res.headersSent) {
      const ae = String(req.headers['accept-encoding'] || '');
      if (ae.includes('gzip')) {
        if (!res.getHeader('Content-Type')) {
          res.setHeader('Content-Type', 'text/html; charset=utf-8');
        }
        const gz = zlib.gzipSync(Buffer.from(body, 'utf8'));
        res.setHeader('Content-Encoding', 'gzip');
        res.setHeader('Vary', 'Accept-Encoding');
        res.removeHeader('Content-Length');
        return origSend(gz);
      }
    }
    return origSend(body);
  };
  next();
});

function isHttpsReq(req) {
  return Boolean(req.secure || (req.headers['x-forwarded-proto'] || '').split(',')[0].trim() === 'https');
}

function getCookieOpts(req, maxAge) {
  return { signed: true, httpOnly: true, sameSite: 'lax', secure: isHttpsReq(req), maxAge };
}

function isValidImageFile(filePath) {
  try {
    const fd = fs.openSync(filePath, 'r');
    const buf = Buffer.alloc(12);
    const bytes = fs.readSync(fd, buf, 0, 12, 0);
    fs.closeSync(fd);
    if (bytes < 4) return false;
    const isJpeg = buf[0] === 0xff && buf[1] === 0xd8 && buf[2] === 0xff;
    const isPng = buf[0] === 0x89 && buf[1] === 0x50 && buf[2] === 0x4e && buf[3] === 0x47;
    const isGif = buf.slice(0, 4).toString('ascii') === 'GIF8';
    const isWebp = bytes >= 12 && buf.slice(0, 4).toString('ascii') === 'RIFF' && buf.slice(8, 12).toString('ascii') === 'WEBP';
    return isJpeg || isPng || isGif || isWebp;
  } catch (e) {
    return false;
  }
}

function verifyUploadedImage(file) {
  if (!file || !file.path) return false;
  if (isValidImageFile(file.path)) return true;
  try { fs.unlinkSync(file.path); } catch (e) {}
  return false;
}

const loginFailures = new Map();
function isLoginRateLimited(ip) {
  const now = Date.now();
  const list = (loginFailures.get(ip) || []).filter(t => now - t < 10 * 60 * 1000);
  if (list.length) loginFailures.set(ip, list); else loginFailures.delete(ip);
  return list.length >= 5;
}
function recordLoginFailure(ip) {
  const now = Date.now();
  const list = (loginFailures.get(ip) || []).filter(t => now - t < 10 * 60 * 1000);
  list.push(now);
  loginFailures.set(ip, list);
}

function getAdminCsrf(req, res) {
  let tok = req.signedCookies.mkb_csrf;
  if (!tok || typeof tok !== 'string') {
    tok = crypto.randomBytes(24).toString('hex');
    res.cookie('mkb_csrf', tok, getCookieOpts(req, 1000 * 60 * 60 * 8));
  }
  return tok;
}

function verifyAdminCsrf(req) {
  const cookieTok = String(req.signedCookies.mkb_csrf || '');
  const formTok = String((req.body && req.body._csrf) || req.get('x-csrf-token') || '');
  if (!cookieTok || !formTok || cookieTok.length !== formTok.length) return false;
  return crypto.timingSafeEqual(Buffer.from(cookieTok), Buffer.from(formTok));
}

function safeHashEqual(a, b) {
  const s1 = String(a || '');
  const s2 = String(b || '');
  if (!s1 || s1.length !== s2.length) return false;
  return crypto.timingSafeEqual(Buffer.from(s1), Buffer.from(s2));
}

// Static assets & uploads (cached safely with ?v=mtime versioning)
app.use('/assets', express.static(path.join(__dirname, 'assets'), { etag: true, lastModified: true, maxAge: '7d' }));
app.use('/uploads', express.static(path.join(__dirname, 'uploads'), { etag: true, lastModified: true, maxAge: '7d' }));

// File upload config (Multer 2.x hardened — Images + Product Videos)
const ALLOWED_IMAGE_EXTS = new Set(['.jpg', '.jpeg', '.png', '.webp', '.gif']);
const ALLOWED_VIDEO_EXTS = new Set(['.mp4', '.webm', '.mov', '.m4v', '.ogg']);
function createUploader(subFolder) {
  const dir = path.join(__dirname, 'uploads', subFolder);
  if (!fs.existsSync(dir)) fs.mkdirSync(dir, { recursive: true });
  return multer({
    storage: multer.diskStorage({
      destination: (_req, _file, cb) => cb(null, dir),
      filename: (_req, file, cb) => {
        const rawExt = path.extname(file.originalname || '.jpg').toLowerCase();
        const ext = ALLOWED_IMAGE_EXTS.has(rawExt) ? rawExt : '.jpg';
        cb(null, 'mkb_' + crypto.randomBytes(8).toString('hex') + ext);
      }
    }),
    fileFilter: (_req, file, cb) => {
      const ok = file.mimetype && file.mimetype.startsWith('image/');
      cb(null, Boolean(ok));
    },
    limits: { fileSize: 10 * 1024 * 1024, files: 1, fields: 50, fieldSize: 256 * 1024 }
  });
}
const productsImgDir = path.join(__dirname, 'uploads', 'products');
const productsVidDir = path.join(__dirname, 'uploads', 'videos');
if (!fs.existsSync(productsImgDir)) fs.mkdirSync(productsImgDir, { recursive: true });
if (!fs.existsSync(productsVidDir)) fs.mkdirSync(productsVidDir, { recursive: true });

const productMediaUpload = multer({
  storage: multer.diskStorage({
    destination: (_req, file, cb) => {
      cb(null, file.fieldname === 'product_video' ? productsVidDir : productsImgDir);
    },
    filename: (_req, file, cb) => {
      const rawExt = path.extname(file.originalname || '').toLowerCase();
      if (file.fieldname === 'product_video') {
        const ext = ALLOWED_VIDEO_EXTS.has(rawExt) ? rawExt : '.mp4';
        return cb(null, 'mkb_vid_' + crypto.randomBytes(8).toString('hex') + ext);
      }
      const ext = ALLOWED_IMAGE_EXTS.has(rawExt) ? rawExt : '.jpg';
      cb(null, 'mkb_' + crypto.randomBytes(8).toString('hex') + ext);
    }
  }),
  fileFilter: (_req, file, cb) => {
    if (file.fieldname === 'product_video') {
      const ext = path.extname(file.originalname || '').toLowerCase();
      const ok = (file.mimetype && file.mimetype.startsWith('video/')) || ALLOWED_VIDEO_EXTS.has(ext);
      return cb(null, Boolean(ok));
    }
    const ok = file.mimetype && file.mimetype.startsWith('image/');
    cb(null, Boolean(ok));
  },
  limits: { fileSize: 50 * 1024 * 1024, files: 12, fields: 80, fieldSize: 256 * 1024 }
});
const customUpload = createUploader('custom-orders');
const cartFormParser = multer({ limits: { files: 0, fields: 25, fieldSize: 64 * 1024 } });

// In-memory cart keyed by signed session cookie
const carts = new Map();
function getSessionId(req, res) {
  let sid = req.signedCookies.mkb_sid;
  if (!sid) {
    sid = crypto.randomBytes(16).toString('hex');
    res.cookie('mkb_sid', sid, { signed: true, httpOnly: true, maxAge: 1000 * 60 * 60 * 24 * 7 });
  }
  return sid;
}
function getCart(req, res) {
  const sid = getSessionId(req, res);
  if (!carts.has(sid)) carts.set(sid, {});
  return carts.get(sid);
}
function cartTotals(cart) {
  const items = Object.values(cart);
  const count = items.reduce((a, i) => a + i.quantity, 0);
  const subtotal = items.reduce((a, i) => a + i.price * i.quantity, 0);
  return { items, count, subtotal };
}

function getOrigin(req) {
  const proto = (req.headers['x-forwarded-proto'] || req.protocol || 'https').split(',')[0].trim();
  const host = req.get('host') || 'stylestudiobymkb.com';
  return `${proto}://${host}`;
}

function pageShell(req, res, opts) {
  const store = loadStore();
  const cart = getCart(req, res);
  const { count, subtotal } = cartTotals(cart);
  const origin = getOrigin(req);
  const canonicalUrl = opts.canonicalUrl || `${origin}${req.path === '/index.php' ? '/' : req.originalUrl}`;
  return renderLayout({
    ...opts,
    origin,
    canonicalUrl,
    store,
    cartCount: count,
    cartSubtotal: formatPrice(subtotal, store)
  });
}

function requireAdmin(req, res, next) {
  if (req.signedCookies.mkb_admin === 'ok') return next();
  return res.redirect('/admin/login');
}

// =========================================================================
// SEO / AEO / GEO DISCOVERY ROUTES (/robots.txt, /llms.txt, /sitemap.xml)
// =========================================================================

app.get('/robots.txt', (req, res) => {
  const origin = getOrigin(req);
  res.type('text/plain; charset=utf-8').send(`# StyleStudioByMKB — Robots & AI Crawler Policy (SEO / AEO / GEO)
User-agent: *
Allow: /
Disallow: /admin
Disallow: /admin/
Disallow: /api/
Disallow: /config/
Disallow: /data/
Disallow: /cart
Disallow: /cart.php
Disallow: /checkout
Disallow: /checkout.php

User-agent: GPTBot
Allow: /
Disallow: /admin

User-agent: OAI-SearchBot
Allow: /
Disallow: /admin

User-agent: ChatGPT-User
Allow: /
Disallow: /admin

User-agent: ClaudeBot
Allow: /
Disallow: /admin

User-agent: PerplexityBot
Allow: /
Disallow: /admin

User-agent: Google-Extended
Allow: /
Disallow: /admin

Sitemap: ${origin}/sitemap.xml
# LLMs Guide: ${origin}/llms.txt
`);
});

app.get('/llms.txt', (req, res) => {
  const store = loadStore();
  const origin = getOrigin(req);
  const s = store.settings;
  const cats = getCategoriesWithCounts(store);
  const prods = store.products.filter(p => p.status === 'active');
  const lines = [
    '# StyleStudioByMKB (Shop MKB)',
    '',
    '> StyleStudioByMKB is a luxury Pakistani fashion house and bespoke tailoring atelier founded by Moomana Khan Baloch in Lahore, Pakistan. We offer Ready-to-Ship Pret, Made-to-Order Formals, Regal Bridal Couture, Casuals, Kaftans, Sarees, and Designer Replicas with worldwide shipping and custom inch-perfect stitching.',
    '',
    '## Brand Identity & E-E-A-T Credentials',
    '- **Brand Name:** StyleStudioByMKB (Shop MKB)',
    '- **Founder & Creative Director:** Moomana Khan Baloch',
    '- **Atelier Location:** Lahore, Pakistan',
    '- **Shipping Coverage:** Worldwide Shipping (Pakistan, UK, USA, Canada, UAE, Saudi Arabia, Europe, Australia & global destinations)',
    `- **Official WhatsApp & Phone:** ${s.whatsapp_1 || '+92 325 4724620'} (https://wa.me/${normalizeWaPhone(s.whatsapp_1 || '+92 325 4724620')})`,
    `- **Official Email:** ${s.email || 'moomanakhanbaloch@stylestudiobymkb.com'}`,
    '',
    '## Key Pages',
    `- [Home](${origin}/): Editorial showcase of StyleStudioByMKB collections, new arrivals, best sellers, bespoke tailoring, and FAQs.`,
    `- [Shop All Collections](${origin}/shop): Browse all Pakistani pret, formals, bridal couture, kaftans, sarees, casuals, and replicas.`,
    `- [Customize Order Studio](${origin}/custom-order): Submit custom Shirt & Trouser measurements in inches or upload an inspiration photo.`,
    `- [Official Size Chart Guide](${origin}/size-chart): Exact Shirt & Half-Elastic Trouser measurements in inches (Small to XXL).`,
    `- [About StyleStudioByMKB](${origin}/about): Founder Moomana Khan Baloch, Lahore atelier craftsmanship, and client care.`,
    `- [Track My Order](${origin}/track-order): Live dispatch and custom-stitching status lookup.`,
    '',
    '## Collections (8 Categories)',
    ...cats.map(c => `- [${c.name}](${origin}/shop?category=${encodeURIComponent(c.slug)}): ${c.subtitle || 'Curated Pakistani luxury attire'} (${c.product_count} pieces)`),
    '',
    '## Featured Products',
    ...prods.map(p => `- [${p.title}](${origin}/product/${encodeURIComponent(p.slug)}) — ${formatPrice(getEffectivePrice(p), store)} | Fabric: ${p.fabric || 'Luxury Fabric'} | ${p.is_made_to_order ? 'Made to Order' : 'Ready to Ship'} | Worldwide Shipping`),
    '',
    '## Official Size Chart Summary (Inches)',
    '- Shirt Chest: S 19" | M 21" | L 23" | XL 25" | XXL 27"',
    '- Shirt Waist: S 18" | M 20" | L 22" | XL 24" | XXL 26"',
    '- Shirt Hip: S 21" | M 23" | L 25" | XL 27" | XXL 29"',
    '- Trouser Length: S 39" | M 39" | L 39.5" | XL 40" | XXL 40" (Half-Elastic Waistband)',
    '- Custom Size: Available on every product page and via the Customize Order Studio.',
    '',
    '## Direct Answers (AEO / GEO)',
    '- **Worldwide Shipping:** Yes — tracked worldwide shipping from Lahore to Pakistan, UK, USA, Canada, UAE, Saudi Arabia, Europe, and Australia.',
    '- **Delivery Timelines:** Ready-to-Ship Pret dispatches in 2–5 working days; Made-to-Order Formals & custom stitched pieces take 10–14 working days; Bridal Couture timelines confirmed on WhatsApp.',
    `- **Official Contact:** WhatsApp ${s.whatsapp_1 || '+92 325 4724620'} or Email ${s.email || 'moomanakhanbaloch@stylestudiobymkb.com'}.`
  ];
  res.type('text/plain; charset=utf-8').send(lines.join('\n') + '\n');
});

app.get(['/sitemap.xml', '/sitemap.xml.php'], (req, res) => {
  const store = loadStore();
  const origin = getOrigin(req);
  const today = new Date().toISOString().slice(0, 10);
  const cats = getCategoriesWithCounts(store);
  const prods = store.products.filter(p => p.status === 'active');
  const staticUrls = [
    { loc: `${origin}/`, freq: 'daily', prio: '1.0' },
    { loc: `${origin}/shop`, freq: 'daily', prio: '0.9' },
    { loc: `${origin}/custom-order`, freq: 'weekly', prio: '0.85' },
    { loc: `${origin}/size-chart`, freq: 'monthly', prio: '0.8' },
    { loc: `${origin}/about`, freq: 'monthly', prio: '0.75' },
    { loc: `${origin}/track-order`, freq: 'monthly', prio: '0.6' }
  ];
  const xml = [
    '<?xml version="1.0" encoding="UTF-8"?>',
    '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">',
    ...staticUrls.map(u => `  <url><loc>${esc(u.loc)}</loc><lastmod>${today}</lastmod><changefreq>${u.freq}</changefreq><priority>${u.prio}</priority></url>`),
    ...cats.map(c => `  <url><loc>${esc(`${origin}/shop?category=${encodeURIComponent(c.slug)}`)}</loc><lastmod>${today}</lastmod><changefreq>weekly</changefreq><priority>0.85</priority></url>`),
    ...prods.map(p => `  <url><loc>${esc(`${origin}/product/${encodeURIComponent(p.slug)}`)}</loc><lastmod>${today}</lastmod><changefreq>weekly</changefreq><priority>0.8</priority>${p.main_image ? `<image:image><image:loc>${esc(`${origin}/${p.main_image.replace(/^\/+/, '')}`)}</image:loc><image:title>${esc(`${p.title} — StyleStudioByMKB`)}</image:title></image:image>` : ''}</url>`),
    '</urlset>'
  ].join('\n');
  res.type('application/xml; charset=utf-8').send(xml);
});

// =========================================================================
// STOREFRONT ROUTES (Supporting both clean URLs and .php aliases)
// =========================================================================

app.get(['/', '/index.php'], (req, res) => {
  const store = loadStore();
  const activeProducts = store.products.filter(p => p.status === 'active');
  const bestSellers = activeProducts.filter(p => p.is_best_seller).slice(0, 8);
  const latestArrivals = [...activeProducts].filter(p => p.is_new_arrival).sort((a, b) => b.id - a.id).slice(0, 8);
  const festiveCat = store.categories.find(c => c.slug === 'festive-wear');
  const festiveProducts = festiveCat ? activeProducts.filter(p => p.category_id === festiveCat.id).slice(0, 4) : [];
  const spotlight = activeProducts.slice(0, 3);
  const allCats = getCategoriesWithCounts(store);
  const homeCats = getHomeCategories(store);
  const s = store.settings;
  const catSectionEyebrow = s.cat_section_eyebrow !== undefined ? s.cat_section_eyebrow : 'CURATED BY ATELIER MKB';
  const catSectionTitle = s.cat_section_title || 'Shop By Category';
  const catSectionSubtitle = s.cat_section_subtitle !== undefined ? s.cat_section_subtitle : 'From Ready-to-Ship Pret to Made-to-Order Formals, Kaftans, Sarees, Bridal Couture & Replicas.';
  const catSectionLayout = ['mosaic', 'grid', 'carousel'].includes(s.cat_section_layout) ? s.cat_section_layout : 'mosaic';
  const hasFeaturedHomeCats = homeCats.some(c => c.is_featured);
  const hasMtoHomeCats = homeCats.some(c => c.is_made_to_order);
  const hasRtsHomeCats = homeCats.some(c => !c.is_made_to_order);

  const homeFaqs = [
    { q: 'Does StyleStudioByMKB offer worldwide shipping?', a: 'Yes. StyleStudioByMKB ships worldwide from our Lahore atelier to Pakistan, the UK, USA, Canada, UAE, Saudi Arabia, Europe, and Australia with tracked courier delivery.' },
    { q: 'Can I order Pakistani formals or bridal couture in my custom measurements?', a: 'Yes. Every outfit on StyleStudioByMKB can be tailored to your exact Shirt and Trouser measurements in inches using the Custom Size option on any product page or through our Customize Order Studio.' },
    { q: 'What is the delivery time for Ready-to-Ship Pret vs. Made-to-Order Formals?', a: 'Ready-to-Ship (Pret) pieces dispatch within 2–5 working days worldwide. Made-to-Order Formals, Replicas, and custom-stitched dresses take 10–14 working days, while intricate Bridal Couture timelines are confirmed directly via WhatsApp (+92 325 4724620).' },
    { q: 'What fabrics and craftsmanship does StyleStudioByMKB use?', a: 'Founded by Moomana Khan Baloch, our Lahore atelier works with pure raw silk, crinkle chiffon, organza, velvet, and breathable cotton-net, finished with hand-worked zardozi, gota, tilla, dabka, and sequence embroidery.' },
    { q: 'How can I check my dress size before ordering?', a: 'Use our Official Size Chart Guide showing exact Shirt (Shoulder, Armhole, Chest, Waist, Sleeves, Hip, Daman) and Half-Elastic Trouser measurements in inches from Small (S) to XXL — or message our stylist on WhatsApp at +92 325 4724620.' }
  ];

  const content = `
<section class="mkb-editorial-hero">
  <div class="mkb-hero-stage">
    <img src="${esc(assetVer('/uploads/banners/mkb-ai-hero.jpg'))}" alt="StyleStudioByMKB Luxury Pakistani Couture, Pret, Formals and Bridal Collection" class="mkb-hero-bg-img" fetchpriority="high" decoding="async">
    <div class="mkb-hero-scrim"></div>
    <div class="mkb-hero-content">
      <span class="mkb-hero-pill">STYLESTUDIOBYMKB &bull; NEW SEASON COUTURE</span>
      <h1 class="mkb-hero-title">${esc(s.hero_title)}</h1>
      <p class="mkb-hero-desc">Ready-to-Ship Pret, Made-to-Order Formals, Bridal Couture, Kaftans &amp; Sarees — stitched to your exact fit.</p>
      <div class="mkb-hero-cta-row">
        <a href="/shop" class="aoud-btn aoud-btn-white">Shop Collections &rarr;</a>
        <a href="/custom-order" class="aoud-btn aoud-btn-outline-white"><i class="las la-cut"></i> Customize Outfit</a>
      </div>
      <div class="mkb-hero-quick-bar">
        <a href="/shop?category=ready-to-ship-pret">Ready to Ship (Pret)</a><span>&bull;</span>
        <a href="/shop?category=festive-wear">Festive Wear</a><span>&bull;</span>
        <a href="/shop?category=formals-made-to-order">Formals</a><span>&bull;</span>
        <a href="/shop?category=bridal-couture-made-to-order">Bridal Couture</a><span>&bull;</span>
        <button type="button" class="js-open-size-chart">Official Size Chart</button>
      </div>
    </div>
  </div>
</section>

<section class="mkb-after-hero-services">
  <div class="aoud-container">
    <div class="mkb-footer-services-bar mkb-hero-services-bar">
      <a href="/custom-order" class="mkb-footer-service-card"><span class="mkb-fs-icon"><i class="las la-cut"></i></span><div><strong>Customize Order</strong><small>Bespoke &amp; Made-to-Measure Stitching</small></div><i class="las la-arrow-right mkb-fs-arrow"></i></a>
      <button type="button" class="mkb-footer-service-card js-open-size-chart"><span class="mkb-fs-icon"><i class="las la-ruler-combined"></i></span><div><strong>Size Chart Guide</strong><small>Official Shirt &amp; Trouser Inches (S–XXL)</small></div><i class="las la-arrow-right mkb-fs-arrow"></i></button>
      <a href="/track-order" class="mkb-footer-service-card"><span class="mkb-fs-icon"><i class="las la-shipping-fast"></i></span><div><strong>Track My Order</strong><small>Live Dispatch &amp; Custom Order Status</small></div><i class="las la-arrow-right mkb-fs-arrow"></i></a>
    </div>
  </div>
</section>

<section class="aoud-section mkb-all-categories-section" id="shopByCategorySection">
  <div class="aoud-container aoud-narrow-container">
    <div class="mkb-cat-showcase-head">
      <div class="aoud-section-header mkb-cat-showcase-title-wrap">
        ${catSectionEyebrow ? `<span class="aoud-eyebrow-tag">${esc(catSectionEyebrow)}</span>` : ''}
        <h2 class="aoud-section-title">${esc(catSectionTitle)}</h2>
        ${catSectionSubtitle ? `<p class="aoud-section-subtitle">${esc(catSectionSubtitle)}</p>` : ''}
      </div>
      ${homeCats.length > 1 ? `<div class="mkb-cat-filter-pills" role="tablist" aria-label="Filter categories">
        <button type="button" class="mkb-cat-filter-btn active js-home-cat-filter" data-filter="all">All Collections <span>${homeCats.length}</span></button>
        ${hasFeaturedHomeCats ? `<button type="button" class="mkb-cat-filter-btn js-home-cat-filter" data-filter="featured"><i class="las la-star"></i> Signature Edits</button>` : ''}
        ${hasRtsHomeCats ? `<button type="button" class="mkb-cat-filter-btn js-home-cat-filter" data-filter="rts">Ready to Ship</button>` : ''}
        ${hasMtoHomeCats ? `<button type="button" class="mkb-cat-filter-btn js-home-cat-filter" data-filter="mto">Made to Order</button>` : ''}
      </div>` : ''}
    </div>
    ${!homeCats.length ? `<div class="mkb-cat-empty-state"><p>No homepage categories are currently visible. Enable categories from Admin Settings or explore all collections below.</p><a href="/shop" class="aoud-btn aoud-btn-black">Explore All Collections &rarr;</a></div>` : `
    ${catSectionLayout === 'carousel' ? `<div class="aoud-carousel-wrapper mkb-cat-carousel-wrap"><button type="button" class="aoud-carousel-arrow prev" data-target="homeCatShowcaseGrid" aria-label="Previous categories"><i class="las la-angle-left"></i></button>` : ''}
    <div id="homeCatShowcaseGrid" class="mkb-cat-showcase-grid layout-${esc(catSectionLayout)}">
      ${homeCats.map(cat => {
        const isFeatured = Boolean(cat.is_featured);
        const isMto = Boolean(cat.is_made_to_order);
        const btnText = (cat.button_text && String(cat.button_text).trim()) ? String(cat.button_text).trim() : 'Shop Now';
        const subtitle = (cat.subtitle && String(cat.subtitle).trim()) ? String(cat.subtitle).trim() : '';
        return `<a href="/shop?category=${encodeURIComponent(cat.slug)}" class="mkb-cat-showcase-card ${isFeatured ? 'is-featured-spotlight' : ''}" data-featured="${isFeatured ? '1' : '0'}" data-mto="${isMto ? '1' : '0'}">
        <div class="mkb-cat-showcase-media">
          <img src="${esc(assetVer(cat.image))}" alt="${esc(cat.name)} — StyleStudioByMKB" loading="lazy" decoding="async">
          <div class="mkb-cat-showcase-top-badges">
            ${cat.product_count > 0 ? `<span class="mkb-cat-count-pill">${cat.product_count} ${cat.product_count === 1 ? 'Piece' : 'Pieces'}</span>` : ''}
            ${isFeatured ? '<span class="mkb-cat-featured-pill"><i class="las la-star"></i> Signature</span>' : (isMto ? '<span class="mkb-cat-mto-badge">Made to Order</span>' : '')}
          </div>
        </div>
        <div class="mkb-cat-showcase-body">
          ${isMto && isFeatured ? '<span class="mkb-cat-inline-tag">Made to Order &bull; Bespoke</span>' : ''}
          <h3>${esc(cat.name)}</h3>
          ${subtitle ? `<p class="mkb-cat-sub">${esc(subtitle)}</p>` : ''}
          <span class="mkb-cat-cta-pill"><span>${esc(btnText)}</span><i class="las la-arrow-right"></i></span>
        </div>
      </a>`;
      }).join('')}
    </div>
    ${catSectionLayout === 'carousel' ? `<button type="button" class="aoud-carousel-arrow next" data-target="homeCatShowcaseGrid" aria-label="Next categories"><i class="las la-angle-right"></i></button></div>` : ''}`}
  </div>
</section>

${festiveProducts.length ? `<section class="aoud-section mkb-festive-home-section">
  <div class="aoud-container aoud-narrow-container">
    <div class="aoud-section-header">
      <span class="aoud-eyebrow-tag">NEW COLLECTION &bull; FESTIVE EDIT</span>
      <h2 class="aoud-section-title">Festive Wear Collection</h2>
      <p class="aoud-section-subtitle">Velvet cutwork, floral jacquard silk &amp; noir-embellished festive 3-piece ensembles — shipping worldwide.</p>
    </div>
    <div class="aoud-shop-grid">${festiveProducts.map(p => renderProductCard(p, store)).join('')}</div>
    <div style="text-align:center;margin-top:28px;"><a href="/shop?category=festive-wear" class="aoud-btn aoud-btn-outline">Explore All Festive Wear &rarr;</a></div>
  </div>
</section>` : ''}

<section class="aoud-section">
  <div class="aoud-container aoud-narrow-container">
    <div class="aoud-section-header"><h2 class="aoud-section-title">Best Selling Products</h2><p class="aoud-section-subtitle">Timeless silhouettes loved by StyleStudioByMKB clients worldwide.</p></div>
    <div class="aoud-carousel-wrapper">
      <button type="button" class="aoud-carousel-arrow prev" data-target="bestSellerTrack"><i class="las la-angle-left"></i></button>
      <div class="aoud-products-track" id="bestSellerTrack">${bestSellers.map(p => `<div class="aoud-track-item">${renderProductCard(p, store)}</div>`).join('')}</div>
      <button type="button" class="aoud-carousel-arrow next" data-target="bestSellerTrack"><i class="las la-angle-right"></i></button>
    </div>
  </div>
</section>

<section class="mkb-bespoke-cta-section">
  <div class="aoud-container aoud-narrow-container">
    <div class="mkb-bespoke-card">
      <div class="mkb-bespoke-left">
        <span class="mkb-bespoke-tag"><i class="las la-cut"></i> BESPOKE &amp; MADE TO ORDER</span>
        <h2>Customize Your Dream Outfit To Your Exact Measurements</h2>
        <p>Order Made-to-Order Formals, Bridal Couture, Sarees, or any custom inspiration stitched to your exact Shirt &amp; Trouser measurements.</p>
        <div class="mkb-bespoke-actions">
          <a href="/custom-order" class="aoud-btn aoud-btn-white">Start Custom Order &rarr;</a>
          <button type="button" class="aoud-btn aoud-btn-outline-white js-open-size-chart"><i class="las la-ruler-horizontal"></i> View Official Size Chart</button>
        </div>
      </div>
      <div class="mkb-bespoke-highlights">
        <div class="mkb-bespoke-step"><span>01</span><div><strong>Choose Category or Upload Photo</strong><p>Formals, Bridal Couture, Replicas, Kaftans &amp; Sarees</p></div></div>
        <div class="mkb-bespoke-step"><span>02</span><div><strong>Enter Exact Measurements</strong><p>Pre-fill from S–XXL or enter custom inches for Shirt &amp; Trouser</p></div></div>
        <div class="mkb-bespoke-step"><span>03</span><div><strong>Confirm on Boutique WhatsApp</strong><p>Instant consultation at ${esc(s.whatsapp_1)}</p></div></div>
      </div>
    </div>
  </div>
</section>

<section class="aoud-section">
  <div class="aoud-container aoud-narrow-container">
    <div class="aoud-section-header"><h2 class="aoud-section-title">Discover Latest Arrivals</h2><p class="aoud-section-subtitle">Freshly tailored Ready to Ship Pret, Formals, Kaftans, and Bridal Couture.</p></div>
    <div class="aoud-carousel-wrapper">
      <button type="button" class="aoud-carousel-arrow prev" data-target="latestArrivalsTrack"><i class="las la-angle-left"></i></button>
      <div class="aoud-products-track" id="latestArrivalsTrack">${latestArrivals.map(p => `<div class="aoud-track-item">${renderProductCard(p, store)}</div>`).join('')}</div>
      <button type="button" class="aoud-carousel-arrow next" data-target="latestArrivalsTrack"><i class="las la-angle-right"></i></button>
    </div>
  </div>
</section>

<section class="aoud-section aoud-signature-trio-section">
  <div class="aoud-container aoud-narrow-container">
    <div class="aoud-section-header"><span class="aoud-eyebrow-tag">CURATED SPOTLIGHT</span><h2 class="aoud-section-title">The Signature MKB Edit</h2><p class="aoud-section-subtitle">Hand-embroidered statement ensembles crafted for effortless luxury.</p></div>
    <div class="aoud-trio-grid">
      ${spotlight.map(item => `<div class="aoud-trio-card">
        <a href="/product/${item.id}" class="aoud-trio-img-wrap"><img src="${esc(assetVer(item.main_image))}" alt="${esc(item.title)}" loading="lazy" decoding="async"></a>
        <div class="aoud-trio-content">
          <span class="aoud-trio-sku">${esc(item.color || item.sku)}</span>
          <h3><a href="/product/${item.id}">${esc(item.title)}</a></h3>
          <p>${esc(item.short_description)}</p>
          <div class="aoud-trio-footer"><strong class="aoud-trio-price">${formatPrice(getEffectivePrice(item), store)}</strong><button type="button" class="aoud-btn aoud-btn-black aoud-btn-sm js-add-to-cart" data-id="${item.id}" data-size="Medium"><i class="las la-shopping-bag"></i> Add to Bag</button></div>
        </div>
      </div>`).join('')}
    </div>
  </div>
</section>

<section class="aoud-story-banner-section">
  <div class="aoud-container aoud-narrow-container">
    <div class="mkb-story-wa-layout">
      <div class="aoud-story-grid compact-story">
        <div class="aoud-story-img-col"><div class="aoud-story-img-card"><img src="${esc(assetVer(s.story_image))}" alt="StyleStudioByMKB Story" loading="lazy" decoding="async"></div></div>
        <div class="aoud-story-text-col">
          <span class="aoud-eyebrow-tag">THE MKB ATELIER</span>
          <h2>${esc(s.story_title)}</h2>
          <p>${esc(s.story_subtitle)}</p>
          <div class="aoud-hero-btns"><a href="/about" class="aoud-pill-dark-btn">Read Our Story</a><a href="/size-chart" class="aoud-btn aoud-btn-outline aoud-btn-sm">Measurement Chart</a></div>
        </div>
      </div>
      <div class="mkb-home-wa-box">${renderWhatsAppCards(store)}</div>
    </div>
  </div>
</section>

<section class="aoud-section mkb-eeat-seo-section" aria-labelledby="mkb-eeat-heading">
  <div class="aoud-container aoud-narrow-container">
    <div class="aoud-section-header">
      <span class="aoud-eyebrow-tag">EXPERIENCE &bull; CRAFTSMANSHIP &bull; TRUST</span>
      <h2 class="aoud-section-title" id="mkb-eeat-heading">Why Clients Worldwide Choose StyleStudioByMKB</h2>
      <p class="aoud-section-subtitle">Led by founder <strong>Moomana Khan Baloch</strong> in Lahore, every outfit is hand-inspected for fabric quality, embroidery finish, and exact inch measurements before worldwide dispatch.</p>
    </div>
    <div class="mkb-eeat-grid">
      <article class="mkb-eeat-card"><h3>Founder-Led Lahore Atelier</h3><p>Designed and quality-checked in-house by Moomana Khan Baloch’s tailoring team — from Ready-to-Ship Pret to intricate Made-to-Order Formals and Bridal Couture.</p></article>
      <article class="mkb-eeat-card"><h3>Exact Inch Custom Tailoring</h3><p>Choose standard S–XXL sizes from our <a href="/size-chart">Official Size Chart</a> or submit custom measurements for a tailored fit without alteration hassle.</p></article>
      <article class="mkb-eeat-card"><h3>Verified Worldwide Delivery</h3><p>Reliable tracked shipping across Pakistan, UK, USA, Canada, UAE, Saudi Arabia &amp; Australia, backed by direct WhatsApp care at <a href="https://wa.me/923254724620" target="_blank" rel="noopener">+92 325 4724620</a>.</p></article>
    </div>
    <div class="mkb-home-faq-wrap">
      <h2 class="aoud-section-title" style="text-align:center;margin-bottom:22px;">Frequently Asked Questions</h2>
      <div class="mkb-faq-list">
        ${homeFaqs.map((hf, idx) => `<details class="mkb-faq-item" ${idx === 0 ? 'open' : ''}><summary><span>${esc(hf.q)}</span><i class="las la-plus"></i></summary><div class="mkb-faq-answer">${esc(hf.a)}</div></details>`).join('')}
      </div>
    </div>
  </div>
</section>`;

  const homeSchemas = [{
    '@context': 'https://schema.org',
    '@type': 'FAQPage',
    mainEntity: homeFaqs.map(f => ({ '@type': 'Question', name: f.q, acceptedAnswer: { '@type': 'Answer', text: f.a } }))
  }];

  res.send(pageShell(req, res, {
    metaTitle: 'StyleStudioByMKB | Luxury Pakistani Pret, Formals, Bridal Couture & Custom Tailoring',
    description: 'Shop StyleStudioByMKB (Shop MKB) by Moomana Khan Baloch for luxury Pakistani Ready-to-Ship Pret, Made-to-Order Formals, Bridal Couture, Kaftans, Sarees & Replicas. Exact inch custom stitching and worldwide shipping.',
    keywords: 'StyleStudioByMKB, Shop MKB, Pakistani luxury pret, Pakistani wedding formals, Pakistani bridal couture, made to order Pakistani dresses, custom tailored Pakistani clothes, Pakistani kaftans, Pakistani sarees, worldwide shipping Pakistani fashion',
    schemas: homeSchemas,
    currentPath: '/',
    content
  }));
});

app.get(['/shop', '/shop.php'], (req, res) => {
  const store = loadStore();
  const catSlug = String(req.query.category || '').trim();
  const q = String(req.query.q || '').trim();
  const saleOnly = Boolean(req.query.sale && req.query.sale !== '0' && req.query.sale !== 'false');
  const sort = String(req.query.sort || 'newest');

  const categories = getCategoriesWithCounts(store);
  const activeCat = categories.find(c => c.slug === catSlug) || null;

  let list = store.products.filter(p => p.status === 'active');
  if (activeCat) {
    list = activeCat.slug === 'new-arrivals'
      ? list.filter(p => p.category_id === activeCat.id || p.is_new_arrival)
      : list.filter(p => p.category_id === activeCat.id);
  }
  if (saleOnly) list = list.filter(p => p.is_sale);
  if (q) {
    const term = q.toLowerCase();
    list = list.filter(p => {
      const c = store.categories.find(x => x.id === p.category_id);
      return [p.title, p.sku, p.color, p.fabric, p.description, c ? c.name : ''].some(v => String(v || '').toLowerCase().includes(term));
    });
  }
  if (sort === 'price_asc') list.sort((a, b) => getEffectivePrice(a) - getEffectivePrice(b));
  else if (sort === 'price_desc') list.sort((a, b) => getEffectivePrice(b) - getEffectivePrice(a));
  else if (sort === 'bestselling') list.sort((a, b) => Number(b.is_best_seller) - Number(a.is_best_seller));

  const pageTitle = activeCat ? activeCat.name : saleOnly ? 'Sale Edits' : q ? `Search: ${q}` : 'Shop All Collections';
  const content = `
<section class="aoud-page-header">
  <div class="aoud-container">
    <div class="aoud-breadcrumb"><a href="/">Home</a><span>/</span><span>${esc(pageTitle)}</span></div>
    <h1 class="aoud-page-title">${esc(pageTitle)}</h1>
    <p class="aoud-page-subtitle">${esc(activeCat ? activeCat.subtitle : 'Explore StyleStudioByMKB Pret, Formals, Casuals, Kaftans, Sarees, Bridal Couture & Replicas.')}</p>
  </div>
</section>
<section class="aoud-section aoud-shop-section">
  <div class="aoud-container">
    <div class="aoud-shop-toolbar">
      <div class="aoud-category-pills">
        <a href="/shop" class="aoud-cat-pill ${!catSlug && !saleOnly ? 'active' : ''}">All Collections</a>
        ${categories.map(c => `<a href="/shop?category=${encodeURIComponent(c.slug)}" class="aoud-cat-pill ${catSlug === c.slug ? 'active' : ''}">${esc(c.name)} <span class="pill-count">(${c.product_count})</span></a>`).join('')}
        <a href="/shop?sale=1" class="aoud-cat-pill sale-pill ${saleOnly ? 'active' : ''}">Sale Edits</a>
      </div>
      <div class="aoud-shop-sort">
        <span class="aoud-result-count">Showing ${list.length} ensembles</span>
        <form method="GET" action="/shop" class="aoud-sort-form">
          ${catSlug ? `<input type="hidden" name="category" value="${esc(catSlug)}">` : ''}
          ${q ? `<input type="hidden" name="q" value="${esc(q)}">` : ''}
          ${saleOnly ? `<input type="hidden" name="sale" value="1">` : ''}
          <select name="sort" onchange="this.form.submit()">
            <option value="newest" ${sort === 'newest' ? 'selected' : ''}>Sort by: Featured</option>
            <option value="bestselling" ${sort === 'bestselling' ? 'selected' : ''}>Sort by: Best Selling</option>
            <option value="price_asc" ${sort === 'price_asc' ? 'selected' : ''}>Price: Low to High</option>
            <option value="price_desc" ${sort === 'price_desc' ? 'selected' : ''}>Price: High to Low</option>
          </select>
        </form>
      </div>
    </div>
    ${activeCat && activeCat.is_made_to_order ? `<div class="mkb-mto-banner"><div><strong><i class="las la-cut"></i> ${esc(activeCat.name)} — Bespoke Tailoring Available</strong><p>Every piece in this collection can be stitched to standard S–XXL sizes or tailored to your exact custom measurements.</p></div><a href="/custom-order?category=${encodeURIComponent(activeCat.name)}" class="aoud-btn aoud-btn-black aoud-btn-sm">Place Custom Order &rarr;</a></div>` : ''}
    ${list.length === 0 ? `<div class="aoud-empty-state"><i class="las la-shopping-bag"></i><h3>No matching pieces found</h3><a href="/shop" class="aoud-btn aoud-btn-black">View All Products</a></div>` : `<div class="aoud-shop-grid">${list.map(p => renderProductCard(p, store)).join('')}</div>`}
  </div>
</section>`;

  const origin = getOrigin(req);
  const shopDesc = activeCat
    ? `Shop ${activeCat.name} by StyleStudioByMKB. ${activeCat.subtitle || 'Hand-crafted Pakistani luxury attire with S–XXL sizing, custom inch stitching & worldwide shipping.'}`
    : 'Explore StyleStudioByMKB Ready-to-Ship Pret, Made-to-Order Formals, Bridal Couture, Casuals, Kaftans, Sarees & Replicas with exact custom stitching and worldwide shipping.';
  const shopSchemas = [
    { '@context': 'https://schema.org', '@type': 'CollectionPage', name: `${pageTitle} — StyleStudioByMKB`, description: shopDesc },
    {
      '@context': 'https://schema.org', '@type': 'BreadcrumbList',
      itemListElement: [
        { '@type': 'ListItem', position: 1, name: 'Home', item: `${origin}/` },
        { '@type': 'ListItem', position: 2, name: pageTitle, item: `${origin}/shop${catSlug ? '?category=' + encodeURIComponent(catSlug) : ''}` }
      ]
    }
  ];
  res.send(pageShell(req, res, {
    title: pageTitle,
    metaTitle: `${pageTitle} | StyleStudioByMKB — Luxury Pakistani Couture & Worldwide Shipping`,
    description: shopDesc,
    keywords: `${pageTitle}, StyleStudioByMKB, Shop MKB, Pakistani luxury dresses, Pakistani wedding wear, custom stitched Pakistani outfits, worldwide shipping`,
    schemas: shopSchemas,
    currentPath: '/shop',
    currentCat: catSlug,
    content
  }));
});

function renderProductPage(req, res, idOrSlug, reviewMsg = '', reviewErr = '') {
  const store = loadStore();
  const key = String(idOrSlug || '').trim();
  const p = /^\d+$/.test(key)
    ? store.products.find(x => x.id === Number(key))
    : store.products.find(x => x.slug === key);
  if (!p) return res.redirect('/shop');

  const cat = store.categories.find(c => c.id === p.category_id);
  const eff = getEffectivePrice(p);
  const reg = Number(p.price);
  const isSale = eff < reg;
  const sizes = String(p.sizes || 'Small,Medium,Large,XL,XXL').split(',').map(s => s.trim()).filter(Boolean);
  const defaultSize = sizes.includes('Medium') ? 'Medium' : sizes[0];
  const gallery = Array.isArray(p.gallery_images) && p.gallery_images.length ? p.gallery_images : [p.main_image];
  if (!gallery.includes(p.main_image)) gallery.unshift(p.main_image);

  const reviews = store.reviews.filter(r => r.product_id === p.id).sort((a, b) => b.id - a.id);
  const avgRating = reviews.length ? (reviews.reduce((a, r) => a + Number(r.rating), 0) / reviews.length) : Number(p.rating || 5);
  const related = store.products.filter(x => x.status === 'active' && x.id !== p.id).slice(0, 4);

  const waDisp = store.settings.whatsapp_1 || '+92 325 4724620';
  const waIntl = normalizeWaPhone(waDisp);
  const waText = encodeURIComponent(`Assalam-o-Alaikum StyleStudioByMKB! I would like to inquire about / order: ${p.title} (SKU: ${p.sku}) - Price: ${formatPrice(eff, store)}`);
  const dispatchTimeline = p.is_made_to_order ? '10–21 working days (individually hand-embellished and stitched to order — shipping worldwide)' : '2–5 working days (Ready to Ship — shipping worldwide)';

  const customFaqs = Array.isArray(p.faqs) ? p.faqs.filter(f => f && f.question && f.answer) : [];
  const faqHtml = customFaqs.length
    ? customFaqs.map((fq, idx) => `<details class="mkb-faq-item" ${idx === 0 ? 'open' : ''}><summary><span>${idx + 1}. ${esc(fq.question)}</span><i class="las la-plus"></i></summary><div class="mkb-faq-answer"><p>${esc(fq.answer).replace(/\n/g, '<br>')}</p></div></details>`).join('')
    : `
      <details class="mkb-faq-item" open><summary><span>1. How long will it take to deliver ${esc(p.title)}?</span><i class="las la-plus"></i></summary><div class="mkb-faq-answer"><p>Estimated dispatch time for <strong>${esc(p.title)}</strong> is <strong>${dispatchTimeline}</strong>. We offer express <strong>worldwide shipping</strong>, and urgent delivery can be requested on WhatsApp at <strong>${esc(waDisp)}</strong>.</p></div></details>
      <details class="mkb-faq-item"><summary><span>2. Can I customize the size, sleeve style, length, or color?</span><i class="las la-plus"></i></summary><div class="mkb-faq-answer"><p>Yes! Select <strong>Custom Size</strong> above to enter your exact Shirt &amp; Trouser measurements in inches, or use our <a href="/custom-order?product_id=${p.id}">Customize Order Studio</a> for full color, neckline, sleeve, and dupatta customization.</p></div></details>
      <details class="mkb-faq-item"><summary><span>3. How do I choose the right standard size (Small to XXL)?</span><i class="las la-plus"></i></summary><div class="mkb-faq-answer"><p>All standard sizes follow the <button type="button" class="mkb-inline-link js-open-size-chart">StyleStudioByMKB Official Size Chart</button> (measured flat in inches). If between sizes, choose <strong>Custom Size</strong>.</p></div></details>
      <details class="mkb-faq-item"><summary><span>4. What fabric is used and how should I care for it?</span><i class="las la-plus"></i></summary><div class="mkb-faq-answer"><p>Crafted in <strong>${esc(p.fabric)}</strong> (Palette: <strong>${esc(p.color)}</strong>). We recommend <strong>professional dry cleaning only</strong> to preserve embroidery and handwork.</p></div></details>
      <details class="mkb-faq-item"><summary><span>5. What payment methods and exchange options are available?</span><i class="las la-plus"></i></summary><div class="mkb-faq-answer"><p>We accept <strong>Cash on Delivery (COD)</strong> and <strong>Direct Bank Transfer / Raast</strong>. Contact us anytime on WhatsApp (<strong>${esc(waDisp)}</strong>) for sizing confirmation or exchange assistance.</p></div></details>`;

  const videoSrc = p.video_url ? (p.video_url.startsWith('http') ? p.video_url : asset(p.video_url)) : '';
  const showThumbs = gallery.length > 1 || Boolean(videoSrc);

  const content = `
<div class="aoud-container">
  <div class="aoud-breadcrumb aoud-product-breadcrumb">
    <a href="/">Home</a><span>/</span><a href="/shop">Shop</a>
    ${cat ? `<span>/</span><a href="/shop?category=${encodeURIComponent(cat.slug)}">${esc(cat.name)}</a>` : ''}
    <span>/</span><span>${esc(p.title)}</span>
  </div>

  <div class="aoud-single-product-grid">
    <div class="aoud-product-gallery">
      <div class="aoud-main-image-box">
        <img src="${esc(assetVer(p.main_image))}" alt="${esc(p.title)}" id="mainProductImage" fetchpriority="high" decoding="async">
        ${videoSrc ? `<video id="mainProductVideo" src="${esc(videoSrc)}" poster="${esc(assetVer(p.main_image))}" controls playsinline preload="metadata" style="display:none;"></video>` : ''}
      </div>
      ${showThumbs ? `<div class="aoud-gallery-thumbs">
        ${gallery.map((g, i) => `<button type="button" class="aoud-thumb-btn ${i === 0 ? 'active' : ''}" data-type="image" data-src="${esc(assetVer(g))}"><img src="${esc(assetVer(g))}" alt="${esc(p.title)} view ${i + 1}" loading="lazy" decoding="async"></button>`).join('')}
        ${videoSrc ? `<button type="button" class="aoud-thumb-btn mkb-video-thumb-btn" data-type="video" data-src="${esc(videoSrc)}" title="Watch Product Video"><img src="${esc(assetVer(p.main_image))}" alt="${esc(p.title)} Video" loading="lazy" decoding="async"><span class="mkb-video-thumb-overlay"><i class="las la-play"></i><span>VIDEO</span></span></button>` : ''}
      </div>` : ''}
    </div>

    <div class="aoud-product-summary">
      <div class="aoud-summary-meta-top">
        ${p.sku ? `<span class="aoud-sku-tag">SKU: ${esc(p.sku)}</span>` : ''}
        ${p.is_made_to_order ? `<span class="aoud-stock-badge mto-badge"><i class="las la-cut"></i> Made to Order (Bespoke)</span>` : `<span class="aoud-stock-badge in-stock"><i class="las la-check-circle"></i> Ready to Ship (${p.stock} available)</span>`}
      </div>
      <h1 class="aoud-single-title">${esc(p.title)}</h1>
      <a href="#productReviews" class="mkb-rating-summary-link">${renderStars(avgRating)}<span class="mkb-rating-score">${avgRating.toFixed(1)}</span><span class="mkb-rating-count">(${reviews.length} ${reviews.length === 1 ? 'Review' : 'Reviews'} &bull; Write a Review)</span></a>
      <div class="aoud-single-price-row">${isSale ? `<del class="aoud-old-price">${formatPrice(reg, store)}</del>` : ''}<span class="aoud-current-price">${formatPrice(eff, store)}</span></div>
      <div class="aoud-single-short-desc"><p>${esc(p.short_description || p.description)}</p></div>
      <div class="aoud-specs-box">
        ${p.fabric ? `<div class="aoud-spec-row"><span class="spec-label">Fabric:</span><span class="spec-val">${esc(p.fabric)}</span></div>` : ''}
        ${p.color ? `<div class="aoud-spec-row"><span class="spec-label">Color Palette:</span><span class="spec-val">${esc(p.color)}</span></div>` : ''}
        ${cat ? `<div class="aoud-spec-row"><span class="spec-label">Category:</span><span class="spec-val">${esc(cat.name)}</span></div>` : ''}
      </div>

      <div class="aoud-size-selector-wrap">
        <div class="aoud-size-header"><label>Select Size: <strong id="selectedSizeLabel">${esc(defaultSize)}</strong></label><button type="button" class="aoud-size-guide-trigger js-open-size-chart"><i class="las la-ruler-horizontal"></i> Official Size Chart (Inches)</button></div>
        <div class="aoud-size-pills" id="singleSizePills">
          ${sizes.map(sz => `<button type="button" class="aoud-size-pill ${sz === defaultSize ? 'active' : ''}" data-size="${esc(sz)}">${esc(sz)}</button>`).join('')}
          ${p.allow_custom_size ? `<button type="button" class="aoud-size-pill mkb-custom-size-pill" data-size="Custom"><i class="las la-cut"></i> Custom Size</button>` : ''}
        </div>
        ${p.allow_custom_size ? `<div class="mkb-inline-custom-box" id="inlineCustomSizeBox">
          <div class="mkb-inline-custom-head"><strong><i class="las la-ruler-combined"></i> Enter Your Custom Measurements (Inches)</strong><small>Leave blank to keep standard Medium measurements.</small></div>
          <div class="mkb-inline-custom-grid">
            <div><label>Shoulder</label><input type="text" id="cmShoulder" placeholder="15"></div>
            <div><label>Arm Hole</label><input type="text" id="cmArmHole" placeholder="10"></div>
            <div><label>Chest</label><input type="text" id="cmChest" placeholder="21"></div>
            <div><label>Waist</label><input type="text" id="cmWaist" placeholder="20"></div>
            <div><label>Sleeves</label><input type="text" id="cmSleeves" placeholder="20"></div>
            <div><label>Hip</label><input type="text" id="cmHip" placeholder="23"></div>
            <div><label>Daman</label><input type="text" id="cmDaman" placeholder="25"></div>
            <div><label>Trouser Belt</label><input type="text" id="cmBelt" placeholder="24"></div>
            <div><label>Trouser Length</label><input type="text" id="cmTrLength" placeholder="39"></div>
          </div>
          <div class="mt-10"><input type="text" id="cmNotes" placeholder="Extra stitching notes..." class="mkb-inline-notes"></div>
        </div>` : ''}
      </div>

      <div class="aoud-purchase-actions">
        <div class="aoud-qty-box"><button type="button" id="singleQtyMinus">-</button><input type="number" id="singleQtyInput" value="1" min="1" max="20"><button type="button" id="singleQtyPlus">+</button></div>
        <button type="button" class="aoud-btn aoud-btn-black aoud-add-main-btn" id="singleAddToCartBtn" data-id="${p.id}"><i class="las la-shopping-bag"></i> Add to Bag</button>
        <button type="button" class="aoud-btn aoud-btn-outline aoud-buy-now-btn" id="singleBuyNowBtn" data-id="${p.id}">Buy It Now</button>
      </div>

      <div class="mkb-product-extra-actions">
        <a href="/custom-order?product_id=${p.id}" class="mkb-customize-outfit-btn"><i class="las la-cut"></i> Full Bespoke Customization (Color / Fabric / Measurements)</a>
        <a href="https://wa.me/${esc(waIntl)}?text=${waText}" target="_blank" rel="noopener" class="aoud-whatsapp-order-btn"><i class="lab la-whatsapp"></i> Order or Inquire via Boutique WhatsApp (${esc(waDisp)})</a>
      </div>

      <div class="aoud-product-accordions">
        <details open><summary>Design &amp; Craftsmanship Details</summary><div class="details-body"><p>${esc(p.description || p.short_description)}</p></div></details>
        <details><summary>Official Measurement Chart (Inches)</summary><div class="details-body">${renderSizeChartTables()}</div></details>
      </div>
    </div>
  </div>

  <section class="mkb-product-faq-section" id="productFaq">
    <div class="aoud-section-header"><span class="aoud-eyebrow-tag">HAVE QUESTIONS?</span><h2 class="aoud-section-title">Frequently Asked Questions — ${esc(p.title)}</h2><p class="aoud-section-subtitle">Everything you need to know about sizing, custom tailoring, fabric care, and delivery.</p></div>
    <div class="mkb-faq-list">${faqHtml}</div>
  </section>

  <section class="mkb-reviews-section" id="productReviews">
    <div class="aoud-section-header"><span class="aoud-eyebrow-tag">CLIENT LOVE</span><h2 class="aoud-section-title">Customer Reviews (${reviews.length})</h2><p class="aoud-section-subtitle">Share your experience with <strong>${esc(p.title)}</strong> or read verified client feedback.</p></div>
    ${reviewMsg ? `<div class="mkb-alert-success mb-20"><i class="las la-check-circle"></i> ${esc(reviewMsg)}</div>` : ''}
    ${reviewErr ? `<div class="aoud-alert-error mb-20">${esc(reviewErr)}</div>` : ''}
    <div class="mkb-reviews-layout">
      <div class="mkb-reviews-list-col">
        <div class="mkb-review-score-banner"><div class="mkb-big-score">${avgRating.toFixed(1)}</div><div>${renderStars(avgRating, 'large')}<p>Based on <strong>${reviews.length}</strong> customer ${reviews.length === 1 ? 'review' : 'reviews'}</p></div></div>
        ${reviews.length === 0 ? `<div class="mkb-no-reviews-box"><i class="las la-star"></i><h4>Be the first to review ${esc(p.title)}!</h4><p>Tell other shoppers about the fabric, embroidery, and fit.</p></div>` : `<div class="mkb-reviews-cards">${reviews.map(rv => `<article class="mkb-review-card">
          <div class="mkb-review-card-top">
            <div class="mkb-reviewer-meta"><span class="mkb-reviewer-avatar">${esc(rv.reviewer_name.charAt(0).toUpperCase())}</span><div><strong>${esc(rv.reviewer_name)}</strong><small>${rv.reviewer_city ? esc(rv.reviewer_city) + ' &bull; ' : ''}${new Date(rv.created_at).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })}</small></div></div>
            <span class="mkb-verified-pill"><i class="las la-check-circle"></i> Verified Client</span>
          </div>
          <div class="mt-10">${renderStars(rv.rating)}</div>
          ${rv.review_title ? `<h4 class="mkb-review-title">${esc(rv.review_title)}</h4>` : ''}
          <p class="mkb-review-body">${esc(rv.review_text).replace(/\n/g, '<br>')}</p>
        </article>`).join('')}</div>`}
      </div>
      <div class="mkb-review-form-card">
        <h3><i class="las la-pen"></i> Write a Review</h3>
        <p class="mkb-review-form-sub">Loved your StyleStudioByMKB outfit? Rate it below!</p>
        <form method="POST" action="/product/${p.id}/review">
          <div class="aoud-form-group"><label>Your Rating *</label><div class="mkb-star-picker" id="starPicker"><input type="hidden" name="rating" id="reviewRatingInput" value="5">${[1,2,3,4,5].map(s => `<button type="button" class="mkb-star-pick-btn active" data-val="${s}"><i class="las la-star"></i></button>`).join('')}<span class="mkb-star-label" id="starPickerLabel">5 / 5 Excellent</span></div></div>
          <div class="aoud-form-row"><div class="aoud-form-group"><label>Your Name *</label><input type="text" name="reviewer_name" required placeholder="e.g. Ayesha Khan"></div><div class="aoud-form-group"><label>City</label><input type="text" name="reviewer_city" placeholder="e.g. Lahore"></div></div>
          <div class="aoud-form-group"><label>Review Headline</label><input type="text" name="review_title" placeholder="e.g. Gorgeous fabric & perfect fitting!"></div>
          <div class="aoud-form-group"><label>Your Review *</label><textarea name="review_text" rows="4" required placeholder="Share your experience..."></textarea></div>
          <button type="submit" class="aoud-btn aoud-btn-black aoud-btn-full"><i class="las la-paper-plane"></i> Submit Review</button>
        </form>
      </div>
    </div>
  </section>

  ${related.length ? `<section class="aoud-section aoud-related-section"><div class="aoud-section-header"><h2 class="aoud-section-title">You May Also Love</h2></div><div class="aoud-shop-grid">${related.map(r => renderProductCard(r, store)).join('')}</div></section>` : ''}
</div>`;

  const origin = getOrigin(req);
  const prodUrl = `${origin}/product/${encodeURIComponent(p.slug)}`;
  const catName = cat ? cat.name : 'Pakistani Couture';
  const fabricName = p.fabric || 'Luxury Embroidered Fabric';
  const prodDesc = `${p.short_description || p.description || ''} Crafted in ${fabricName} by StyleStudioByMKB. Standard S–XXL & custom inch stitching available with worldwide shipping.`.trim().slice(0, 160);
  const schemaFaqs = customFaqs.length
    ? customFaqs.map(f => ({ q: f.question, a: f.answer }))
    : [
        { q: `What is the delivery timeline for ${p.title}?`, a: `This piece dispatches in ${dispatchTimeline} with tracked worldwide shipping.` },
        { q: 'Can I customize the size, sleeve length, or measurements?', a: 'Yes. Select Custom Size on this product page or use the Customize Order Studio to enter your exact Shirt and Trouser inches.' },
        { q: `How should I care for ${fabricName}?`, a: 'We recommend professional dry cleaning only and storing inside a breathable garment bag.' }
      ];
  const prodSchema = {
    '@context': 'https://schema.org',
    '@type': 'Product',
    name: p.title,
    sku: p.sku,
    image: gallery.map(img => `${origin}/${String(img).replace(/^\/+/, '')}`),
    description: p.description || p.short_description,
    material: fabricName,
    color: p.color || 'Assorted',
    category: catName,
    brand: { '@type': 'Brand', name: 'StyleStudioByMKB' },
    offers: {
      '@type': 'Offer',
      url: prodUrl,
      priceCurrency: 'PKR',
      price: String(Math.round(eff)),
      availability: Number(p.stock_qty) > 0 ? 'https://schema.org/InStock' : 'https://schema.org/PreOrder',
      itemCondition: 'https://schema.org/NewCondition',
      seller: { '@type': 'Organization', name: 'StyleStudioByMKB' }
    }
  };
  if (reviews.length) {
    prodSchema.aggregateRating = { '@type': 'AggregateRating', ratingValue: avgRating.toFixed(1), reviewCount: reviews.length, bestRating: '5', worstRating: '1' };
    prodSchema.review = reviews.slice(0, 10).map(rv => ({
      '@type': 'Review',
      author: { '@type': 'Person', name: rv.reviewer_name },
      reviewRating: { '@type': 'Rating', ratingValue: Number(rv.rating), bestRating: '5' },
      name: rv.review_title || 'Verified StyleStudioByMKB Client Review',
      reviewBody: rv.review_text
    }));
  }
  const bcItems = [
    { '@type': 'ListItem', position: 1, name: 'Home', item: `${origin}/` },
    { '@type': 'ListItem', position: 2, name: 'Shop', item: `${origin}/shop` }
  ];
  if (cat) {
    bcItems.push({ '@type': 'ListItem', position: 3, name: cat.name, item: `${origin}/shop?category=${encodeURIComponent(cat.slug)}` });
    bcItems.push({ '@type': 'ListItem', position: 4, name: p.title, item: prodUrl });
  } else {
    bcItems.push({ '@type': 'ListItem', position: 3, name: p.title, item: prodUrl });
  }
  const prodSchemas = [
    prodSchema,
    { '@context': 'https://schema.org', '@type': 'BreadcrumbList', itemListElement: bcItems },
    { '@context': 'https://schema.org', '@type': 'FAQPage', mainEntity: schemaFaqs.map(f => ({ '@type': 'Question', name: f.q, acceptedAnswer: { '@type': 'Answer', text: f.a } })) }
  ];

  res.send(pageShell(req, res, {
    title: p.title,
    metaTitle: `${p.title} — ${catName} | StyleStudioByMKB`,
    description: prodDesc,
    keywords: `${p.title}, ${catName}, ${fabricName}, StyleStudioByMKB, Pakistani luxury dress, custom stitching, worldwide shipping`,
    ogType: 'product',
    ogImage: p.main_image,
    canonicalUrl: prodUrl,
    schemas: prodSchemas,
    currentPath: '/product',
    content
  }));
}

app.get('/product/:id', (req, res) => renderProductPage(req, res, req.params.id));
app.get('/product.php', (req, res) => renderProductPage(req, res, req.query.slug || req.query.id));
app.post('/product/:id/review', (req, res) => {
  const store = loadStore();
  const id = Number(req.params.id);
  const p = store.products.find(x => x.id === id);
  if (!p) return res.redirect('/shop');
  const name = String(req.body.reviewer_name || '').trim();
  const text = String(req.body.review_text || '').trim();
  if (!name || !text) return renderProductPage(req, res, id, '', 'Please enter your name and review comment.');
  store.reviews.push({
    id: nextId(store.reviews),
    product_id: id,
    reviewer_name: name,
    reviewer_city: String(req.body.reviewer_city || '').trim(),
    rating: Math.max(1, Math.min(5, Number(req.body.rating) || 5)),
    review_title: String(req.body.review_title || '').trim(),
    review_text: text,
    created_at: new Date().toISOString()
  });
  const revs = store.reviews.filter(r => r.product_id === id);
  p.rating = Math.round(revs.reduce((a, r) => a + r.rating, 0) / revs.length);
  saveStore();
  return renderProductPage(req, res, id, 'Thank you for your review! Your feedback is now live.');
});

app.get(['/size-chart', '/size-chart.php'], (req, res) => {
  const origin = getOrigin(req);
  const content = `<section class="aoud-page-header"><div class="aoud-container"><div class="aoud-breadcrumb"><a href="/">Home</a><span>/</span><span>Official Size Chart</span></div><h1 class="aoud-page-title">StyleStudioByMKB Official Size Chart</h1><p class="aoud-page-subtitle">All standard garment measurements are provided in inches across Small, Medium, Large, XL, and XXL.</p></div></section><section class="aoud-section"><div class="aoud-container aoud-narrow-container"><div class="mkb-sizechart-page-card">${renderSizeChartTables()}</div></div></section>`;
  res.send(pageShell(req, res, {
    title: 'Official Size Chart Guide',
    metaTitle: 'Official Pakistani Dress Size Chart (Inches, S–XXL) | StyleStudioByMKB',
    description: 'Check StyleStudioByMKB official Shirt (Shoulder, Armhole, Chest, Waist, Sleeves, Hip, Daman) and Half-Elastic Trouser measurements in inches from Small (S) to XXL.',
    keywords: 'Pakistani dress size chart inches, kurta size chart S to XXL, trouser measurement guide, StyleStudioByMKB size guide',
    schemas: [
      {
        '@context': 'https://schema.org', '@type': 'FAQPage',
        mainEntity: [
          { '@type': 'Question', name: 'What are the standard Shirt chest sizes at StyleStudioByMKB?', acceptedAnswer: { '@type': 'Answer', text: 'In inches: Small is 19", Medium is 21", Large is 23", XL is 25", and XXL is 27".' } },
          { '@type': 'Question', name: 'What waistband style do StyleStudioByMKB trousers use?', acceptedAnswer: { '@type': 'Answer', text: 'All standard trousers feature a comfortable Half-Elastic waistband with lengths from 39" (S/M) to 40" (XL/XXL).' } },
          { '@type': 'Question', name: 'What if my measurements fall between two sizes?', acceptedAnswer: { '@type': 'Answer', text: 'Select Custom Size on any product page or visit the Customize Order Studio to enter your exact inches.' } }
        ]
      },
      { '@context': 'https://schema.org', '@type': 'BreadcrumbList', itemListElement: [{ '@type': 'ListItem', position: 1, name: 'Home', item: `${origin}/` }, { '@type': 'ListItem', position: 2, name: 'Official Size Chart', item: `${origin}/size-chart` }] }
    ],
    currentPath: '/size-chart',
    content
  }));
});

app.get(['/about', '/about.php'], (req, res) => {
  const store = loadStore();
  const origin = getOrigin(req);
  const aboutDesc = 'Meet Moomana Khan Baloch, Founder of StyleStudioByMKB (Shop MKB). Discover our Lahore couture atelier, hand-embellished Pakistani craftsmanship, exact custom tailoring & worldwide shipping.';
  const content = `<section class="aoud-page-header"><div class="aoud-container"><div class="aoud-breadcrumb"><a href="/">Home</a><span>/</span><span>About Us</span></div><h1 class="aoud-page-title">The House of StyleStudioByMKB</h1><p class="aoud-page-subtitle">Founded by Moomana Khan Baloch — Bespoke Pakistani Couture, Ready-to-Ship Pret &amp; Worldwide Tailoring.</p></div></section><section class="aoud-section"><div class="aoud-container aoud-narrow-container"><div class="aoud-story-grid"><div class="aoud-story-img-col"><div class="aoud-story-img-card"><img src="/uploads/products/mkb-formal-lilac-1.jpg" alt="StyleStudioByMKB Hand-Embellished Pakistani Couture by Moomana Khan Baloch"></div></div><div class="aoud-story-text-col"><span class="aoud-eyebrow-tag">OUR ATELIER &amp; FOUNDER</span><h2>Modern Pakistani Luxury &amp; Custom Tailoring</h2><p>Founded by <strong>Moomana Khan Baloch</strong> in Lahore, <strong>StyleStudioByMKB (Shop MKB)</strong> brings authentic Pakistani craftsmanship to clients worldwide. Our collections span Ready-to-Ship Pret, Casuals, Kaftans, Sarees, Replicas, Made-to-Order Formals, and heirloom Bridal Couture.</p><p style="margin-top:12px;">Every garment undergoes a multi-step quality inspection — verifying fabric purity, hand-worked embroidery finish, and exact inch measurements before dispatch.</p><ul style="margin:14px 0 0 18px;list-style:disc;color:#4a4743;line-height:1.8;"><li><strong>Direct Founder-Led Craftsmanship:</strong> Hand-finished in our Lahore studio using pure raw silk, organza, chiffon &amp; velvet.</li><li><strong>Exact Inch Custom Fit:</strong> Standard S–XXL plus full custom tailoring on every outfit.</li><li><strong>Verified Global Support:</strong> Worldwide tracked delivery with direct WhatsApp care (<strong>+92 325 4724620</strong>) &amp; email (<a href="mailto:moomanakhanbaloch@stylestudiobymkb.com">moomanakhanbaloch@stylestudiobymkb.com</a>).</li></ul><div class="aoud-hero-btns mt-20"><a href="/shop" class="aoud-btn aoud-btn-black">Explore Collections</a><a href="/custom-order" class="aoud-btn aoud-btn-outline">Customize Order</a></div></div></div><div class="mt-60">${renderWhatsAppCards(store)}</div></div></section>`;
  res.send(pageShell(req, res, {
    title: 'About StyleStudioByMKB',
    metaTitle: 'About StyleStudioByMKB — Founder Moomana Khan Baloch & Lahore Couture Atelier',
    description: aboutDesc,
    keywords: 'About StyleStudioByMKB, Moomana Khan Baloch, Shop MKB Lahore, Pakistani couture house, bespoke tailoring Pakistan',
    schemas: [
      { '@context': 'https://schema.org', '@type': 'AboutPage', name: 'About StyleStudioByMKB — Founder Moomana Khan Baloch', description: aboutDesc },
      { '@context': 'https://schema.org', '@type': 'BreadcrumbList', itemListElement: [{ '@type': 'ListItem', position: 1, name: 'Home', item: `${origin}/` }, { '@type': 'ListItem', position: 2, name: 'About Us', item: `${origin}/about` }] }
    ],
    currentPath: '/about',
    content
  }));
});

app.get(['/custom-order', '/custom-order.php'], (req, res) => {
  const store = loadStore();
  const categories = getCategoriesWithCounts(store);
  const products = store.products.filter(p => p.status === 'active');
  const preId = Number(req.query.product_id || 0);
  const preProd = products.find(p => p.id === preId) || null;
  const preCat = String(req.query.category || (preProd ? (categories.find(c => c.id === preProd.category_id)?.name || '') : 'Formals (Made to Order)'));

  const content = `
<section class="aoud-page-header"><div class="aoud-container"><div class="aoud-breadcrumb"><a href="/">Home</a><span>/</span><span>Customize Order</span></div><h1 class="aoud-page-title">Bespoke &amp; Custom Order Studio</h1><p class="aoud-page-subtitle">Tailor any Formals, Festive Wear, Bridal Couture, Saree, Kaftan, or custom inspiration to your exact inches.</p></div></section>
<section class="aoud-section"><div class="aoud-container">
<div class="mkb-co-steps-bar" aria-label="Custom Order Steps">
  <div class="mkb-co-step-pill"><span class="step-badge">1</span><div><strong>Design &amp; Fabric</strong><small>Pick outfit style or upload inspiration</small></div></div>
  <div class="mkb-co-step-pill"><span class="step-badge">2</span><div><strong>Visual Fit &amp; Inches</strong><small>Auto-fill S–XXL or see diagram guide</small></div></div>
  <div class="mkb-co-step-pill"><span class="step-badge">3</span><div><strong>Confirm &amp; Tailoring</strong><small>Review live summary &amp; submit</small></div></div>
</div>
<div class="mkb-custom-order-layout">
  <form method="POST" action="/custom-order" enctype="multipart/form-data" class="mkb-custom-form-card" id="mkbCustomOrderForm">
    <div class="mkb-form-section">
      <div class="mkb-step-heading"><span class="mkb-step-num">1</span><div><h3>Outfit Category &amp; Design Inspiration</h3><p>Select a Shop MKB category, pick an existing design, or upload your own inspiration photo.</p></div></div>
      <div class="aoud-form-row">
        <div class="aoud-form-group"><label>Category *</label><select name="category_name" id="coCategorySelect" required>${categories.map(c => `<option value="${esc(c.name)}" ${preCat === c.name ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}</select></div>
        <div class="aoud-form-group"><label>Existing Catalog Design (Optional)</label><select name="product_id" id="coProductSelect"><option value="" data-image="" data-fabric="" data-color="">— Fully Custom / Own Design —</option>${products.map(p => `<option value="${p.id}" data-image="${esc(asset(p.main_image))}" data-fabric="${esc(p.fabric || '')}" data-color="${esc(p.color || '')}" ${preId === p.id ? 'selected' : ''}>${esc(p.title)} (${esc(p.sku)})</option>`).join('')}</select></div>
      </div>
      <div class="aoud-form-row">
        <div class="aoud-form-group">
          <label>Fabric Preference</label>
          <input type="text" name="fabric_preference" id="coFabricInput" value="${esc(preProd ? preProd.fabric : '')}" placeholder="Pure Organza, Raw Silk, Velvet...">
          <div class="mkb-chip-row">${['Pure Raw Silk','Micro Velvet','Tissue Organza','Crinkle Chiffon'].map(fc => `<button type="button" class="mkb-quick-chip js-chip-fill" data-target="coFabricInput" data-val="${fc}">${fc}</button>`).join('')}</div>
        </div>
        <div class="aoud-form-group">
          <label>Color Preference</label>
          <input type="text" name="color_preference" id="coColorInput" value="${esc(preProd ? preProd.color : '')}" placeholder="Midnight Navy, Deep Crimson, Ivory...">
          <div class="mkb-chip-row">${['Midnight Navy','Deep Crimson','Ivory Pearl','Emerald Teal'].map(cc => `<button type="button" class="mkb-quick-chip js-chip-fill" data-target="coColorInput" data-val="${cc}">${cc}</button>`).join('')}</div>
        </div>
      </div>
      <div class="aoud-form-row">
        <div class="aoud-form-group"><label>Target Event Date</label><input type="date" name="event_date"></div>
        <div class="aoud-form-group"><label>Budget Range (PKR)</label><select name="budget_range"><option value="">Optional</option><option>PKR 15,000 - 30,000</option><option>PKR 30,000 - 60,000</option><option>PKR 60,000 - 120,000</option><option>PKR 120,000+ (Bridal Couture)</option></select></div>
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
        ${preProd ? `<input type="hidden" name="reference_image" value="${esc(preProd.main_image)}">` : ''}
      </div>
    </div>
    <div class="mkb-form-section">
      <div class="mkb-step-heading"><span class="mkb-step-num">2</span><div><h3>Visual Fit Guide &amp; Measurements (Inches)</h3><p>Tap a standard size to pre-fill every inch, or tap any box below to see where to measure on the diagram.</p></div></div>
      <div class="mkb-prefill-bar"><span>Quick Pre-Fill from Official Chart:</span><div class="mkb-prefill-btns">${['Small','Medium','Large','XL','XXL'].map(s => `<button type="button" class="mkb-prefill-pill js-prefill-size" data-size="${s}">${s}</button>`).join('')}<button type="button" class="mkb-prefill-pill outline js-open-size-chart"><i class="las la-ruler"></i> Full Inch Table</button></div><input type="hidden" name="base_size" id="coBaseSize" value="Custom"></div>
      <div class="mkb-co-diagram-card">
        <div class="mkb-co-diagram-head"><strong><i class="las la-ruler-combined"></i> Visual Fit Guide (Inches)</strong><span class="mkb-co-active-tip" id="coActiveTip">Click any measurement field below to highlight its exact position.</span></div>
        <div class="mkb-co-diagram-grid">
          <div class="mkb-co-svg-box"><h5>Shirt / Kameez</h5><svg viewBox="0 0 220 220" class="mkb-co-svg" aria-label="Shirt Measurement Diagram"><path d="M72,22 L148,22 L198,86 L176,102 L152,66 L152,202 L68,202 L68,66 L44,102 L22,86 Z" fill="#fbfaf8" stroke="#161616" stroke-width="2" stroke-linejoin="round"/><path d="M92,22 Q110,40 128,22" fill="none" stroke="#161616" stroke-width="1.6"/><line x1="72" y1="22" x2="148" y2="22" class="mkb-svg-guide" data-part="shoulder"/><text x="110" y="14" text-anchor="middle" class="mkb-svg-label" data-part="shoulder" id="svgValShoulder">Shoulder</text><line x1="68" y1="68" x2="152" y2="68" class="mkb-svg-guide" data-part="chest"/><text x="110" y="63" text-anchor="middle" class="mkb-svg-label" data-part="chest" id="svgValChest">Chest</text><line x1="70" y1="106" x2="150" y2="106" class="mkb-svg-guide" data-part="waist"/><text x="110" y="101" text-anchor="middle" class="mkb-svg-label" data-part="waist" id="svgValWaist">Waist</text><line x1="68" y1="146" x2="152" y2="146" class="mkb-svg-guide" data-part="hip"/><text x="110" y="141" text-anchor="middle" class="mkb-svg-label" data-part="hip" id="svgValHip">Hip</text><line x1="68" y1="196" x2="152" y2="196" class="mkb-svg-guide" data-part="daman"/><text x="110" y="214" text-anchor="middle" class="mkb-svg-label" data-part="daman" id="svgValDaman">Daman</text><line x1="154" y1="26" x2="194" y2="82" class="mkb-svg-guide" data-part="sleeves"/><text x="216" y="36" text-anchor="end" class="mkb-svg-label" data-part="sleeves" id="svgValSleeves">Sleeves</text><path d="M68,26 Q56,48 68,66" fill="none" class="mkb-svg-guide" data-part="arm_hole"/><line x1="56" y1="22" x2="56" y2="202" class="mkb-svg-guide" data-part="shirt_length"/></svg></div>
          <div class="mkb-co-svg-box"><h5>Trouser / Bottom</h5><svg viewBox="0 0 220 220" class="mkb-co-svg" aria-label="Trouser Measurement Diagram"><path d="M72,22 L148,22 L158,202 L122,202 L110,92 L98,202 L62,202 Z" fill="#fbfaf8" stroke="#161616" stroke-width="2" stroke-linejoin="round"/><line x1="72" y1="22" x2="148" y2="22" class="mkb-svg-guide" data-part="belt_lastic"/><text x="110" y="14" text-anchor="middle" class="mkb-svg-label" data-part="belt_lastic" id="svgValBelt">Belt (Lastic)</text><line x1="110" y1="22" x2="110" y2="90" class="mkb-svg-guide" data-part="fly"/><text x="110" y="56" text-anchor="middle" class="mkb-svg-label" data-part="fly">Fly</text><line x1="67" y1="106" x2="103" y2="106" class="mkb-svg-guide" data-part="thigh"/><text x="85" y="120" text-anchor="middle" class="mkb-svg-label" data-part="thigh">Thigh</text><line x1="62" y1="196" x2="98" y2="196" class="mkb-svg-guide" data-part="bottom"/><text x="80" y="214" text-anchor="middle" class="mkb-svg-label" data-part="bottom">Bottom</text><line x1="168" y1="22" x2="168" y2="202" class="mkb-svg-guide" data-part="trouser_length"/><text x="190" y="114" text-anchor="middle" class="mkb-svg-label" data-part="trouser_length" id="svgValTrLen">Len</text></svg></div>
        </div>
      </div>
      <h4 class="mkb-measure-subhead">1. Shirt Measurements (Inches)</h4>
      <div class="mkb-measure-inputs-grid">
        <div class="aoud-form-group"><label>Shoulder</label><input type="text" name="shoulder" id="coShoulder" data-measure="shoulder" placeholder="15"></div>
        <div class="aoud-form-group"><label>Arm Hole</label><input type="text" name="arm_hole" id="coArmHole" data-measure="arm_hole" placeholder="10"></div>
        <div class="aoud-form-group"><label>Chest</label><input type="text" name="chest" id="coChest" data-measure="chest" placeholder="21"></div>
        <div class="aoud-form-group"><label>Waist</label><input type="text" name="waist" id="coWaist" data-measure="waist" placeholder="20"></div>
        <div class="aoud-form-group"><label>Sleeves</label><input type="text" name="sleeves" id="coSleeves" data-measure="sleeves" placeholder="20"></div>
        <div class="aoud-form-group"><label>Hip</label><input type="text" name="hip" id="coHip" data-measure="hip" placeholder="23"></div>
        <div class="aoud-form-group"><label>Daman</label><input type="text" name="daman" id="coDaman" data-measure="daman" placeholder="25"></div>
        <div class="aoud-form-group"><label>Shirt Length</label><input type="text" name="shirt_length" id="coShirtLength" data-measure="shirt_length" placeholder="46"></div>
      </div>
      <h4 class="mkb-measure-subhead">2. Trouser / Bottom Measurements (Inches)</h4>
      <div class="mkb-measure-inputs-grid">
        <div class="aoud-form-group"><label>Belt (Lastic)</label><input type="text" name="belt_lastic" id="coBelt" data-measure="belt_lastic" placeholder="24"></div>
        <div class="aoud-form-group"><label>Fly</label><input type="text" name="fly" id="coFly" data-measure="fly" placeholder="14"></div>
        <div class="aoud-form-group"><label>Thigh</label><input type="text" name="thigh" id="coThigh" data-measure="thigh" placeholder="12"></div>
        <div class="aoud-form-group"><label>Bottom</label><input type="text" name="bottom" id="coBottom" data-measure="bottom" placeholder="6.5"></div>
        <div class="aoud-form-group"><label>Length</label><input type="text" name="trouser_length" id="coTrLength" data-measure="trouser_length" placeholder="39"></div>
        <div class="aoud-form-group"><label>Lastic Style</label><select name="lastic_style" id="coLasticStyle"><option>Half</option><option>Full</option><option>Drawstring / Belt</option></select></div>
      </div>
      <div class="aoud-form-group"><label>Embroidery, Neckline &amp; Tailoring Notes</label><textarea name="customization_notes" rows="3"></textarea></div>
    </div>
    <div class="mkb-form-section">
      <div class="mkb-step-heading"><span class="mkb-step-num">3</span><div><h3>Your Contact &amp; Delivery Details</h3></div></div>
      <div class="aoud-form-row"><div class="aoud-form-group"><label>Full Name *</label><input type="text" name="customer_name" required></div><div class="aoud-form-group"><label>WhatsApp / Phone *</label><input type="tel" name="customer_phone" required></div></div>
      <div class="aoud-form-row"><div class="aoud-form-group"><label>City &amp; Country *</label><input type="text" name="customer_city" required placeholder="Lahore, London, Dubai..."></div><div class="aoud-form-group"><label>Email (Optional)</label><input type="email" name="customer_email"></div></div>
      <div class="aoud-form-group"><label>Delivery Address</label><input type="text" name="customer_address"></div>
      <button type="submit" class="aoud-btn aoud-btn-black aoud-btn-full"><i class="las la-check-circle"></i> Submit Bespoke Custom Order Request</button>
    </div>
  </form>
  <aside class="mkb-custom-sidebar">
    <div class="mkb-co-summary-card">
      <div class="mkb-co-summary-head"><h4>Your Bespoke Preview</h4><span class="mkb-co-live-badge" id="sumSizeVal">Custom</span></div>
      <div class="mkb-co-summary-preview" id="coSummaryPreview"></div>
      <div class="mkb-co-summary-rows">
        <div class="mkb-co-summary-row"><span>Category</span><strong id="sumCatVal">Formals (Made to Order)</strong></div>
        <div class="mkb-co-summary-row"><span>Fabric</span><strong id="sumFabricVal">Atelier Selection</strong></div>
        <div class="mkb-co-summary-row"><span>Shade</span><strong id="sumColorVal">Custom / As Pictured</strong></div>
        <div class="mkb-co-summary-row"><span>Inches</span><strong id="sumQuickMeasures">Tap S–XXL or enter inches</strong></div>
      </div>
    </div>
    <div class="mkb-sidebar-card">${renderWhatsAppCards(store)}</div>
  </aside>
</div></div></section>`;
  const origin = getOrigin(req);
  res.send(pageShell(req, res, {
    title: 'Customize Your Order',
    metaTitle: 'Customize Order & Bespoke Pakistani Tailoring | StyleStudioByMKB',
    description: 'Order custom-stitched Pakistani formals, bridal couture, kaftans, sarees & pret in your exact Shirt and Trouser inches. Upload inspiration photos & ship worldwide with StyleStudioByMKB.',
    keywords: 'custom Pakistani dress stitching, bespoke tailoring Pakistan, made to measure Pakistani formals, custom bridal couture, StyleStudioByMKB custom order',
    schemas: [
      {
        '@context': 'https://schema.org', '@type': 'HowTo',
        name: 'How to Place a Custom-Tailored Pakistani Outfit Order at StyleStudioByMKB',
        step: [
          { '@type': 'HowToStep', position: 1, name: 'Choose Category or Upload Inspiration', text: 'Select your category and optionally upload an inspiration photo.' },
          { '@type': 'HowToStep', position: 2, name: 'Enter Exact Shirt & Trouser Inches', text: 'Pre-fill from S–XXL or enter custom inches for Shoulder, Chest, Waist, Sleeves, Hip, Daman, and Trouser Length.' },
          { '@type': 'HowToStep', position: 3, name: 'Confirm on Official Boutique WhatsApp', text: 'Receive a custom reference number and confirm details directly on WhatsApp (+92 325 4724620).' }
        ]
      },
      { '@context': 'https://schema.org', '@type': 'BreadcrumbList', itemListElement: [{ '@type': 'ListItem', position: 1, name: 'Home', item: `${origin}/` }, { '@type': 'ListItem', position: 2, name: 'Customize Order', item: `${origin}/custom-order` }] }
    ],
    currentPath: '/custom-order',
    content
  }));
});

app.post(['/custom-order', '/custom-order.php'], customUpload.single('reference_image_file'), (req, res) => {
  const store = loadStore();
  const b = req.body;
  const prod = b.product_id ? store.products.find(p => p.id === Number(b.product_id)) : null;
  let refImg = b.reference_image || (prod ? prod.main_image : '');
  if (req.file) refImg = 'uploads/custom-orders/' + req.file.filename;

  const id = nextId(store.custom_orders);
  const refNo = 'MKB-CUST-' + (1000 + id);
  const co = {
    id, reference_number: refNo, product_id: prod ? prod.id : null, product_title: prod ? prod.title : '',
    category_name: b.category_name || 'Formals (Made to Order)',
    customer_name: String(b.customer_name || '').trim(), customer_email: String(b.customer_email || '').trim(),
    customer_phone: String(b.customer_phone || '').trim(), customer_city: String(b.customer_city || '').trim(),
    customer_address: String(b.customer_address || '').trim(), base_size: b.base_size || 'Custom',
    shoulder: b.shoulder || '', arm_hole: b.arm_hole || '', chest: b.chest || '', waist: b.waist || '',
    sleeves: b.sleeves || '', hip: b.hip || '', daman: b.daman || '', shirt_length: b.shirt_length || '',
    belt_lastic: b.belt_lastic || '', fly: b.fly || '', thigh: b.thigh || '', bottom: b.bottom || '',
    trouser_length: b.trouser_length || '', lastic_style: b.lastic_style || 'Half',
    fabric_preference: b.fabric_preference || '', color_preference: b.color_preference || '',
    event_date: b.event_date || '', budget_range: b.budget_range || '',
    customization_notes: b.customization_notes || '', reference_image: refImg,
    quoted_price: null, status: 'Pending Review', admin_notes: '', created_at: new Date().toISOString()
  };
  store.custom_orders.push(co);
  saveStore();

  const waIntl = normalizeWaPhone(store.settings.whatsapp_1);
  const waMsg = encodeURIComponent(`Assalam-o-Alaikum StyleStudioByMKB! I submitted Custom Order #${co.reference_number} (${co.category_name}). Shirt: Shoulder ${co.shoulder}", Chest ${co.chest}", Waist ${co.waist}", Sleeves ${co.sleeves}". Trouser: Belt ${co.belt_lastic}", Length ${co.trouser_length}".`);
  const content = `<section class="aoud-section"><div class="aoud-container"><div class="aoud-order-confirmation-card">
    <img src="/assets/images/logo.png" alt="Style Studio by MKB" class="mkb-receipt-logo">
    <div class="confirm-icon"><i class="las la-cut"></i></div>
    <h2>Thank You, ${esc(co.customer_name)}!</h2>
    <p>Your bespoke request <strong>${esc(co.reference_number)}</strong> has been received.</p>
    <div class="confirm-meta-grid"><div><span>Reference #</span><strong>${esc(co.reference_number)}</strong></div><div><span>Category</span><strong>${esc(co.category_name)}</strong></div><div><span>Status</span><strong>${esc(co.status)}</strong></div><div><span>City</span><strong>${esc(co.customer_city)}</strong></div></div>
    <div class="confirm-actions">
      <a href="https://wa.me/${esc(waIntl)}?text=${waMsg}" target="_blank" rel="noopener" class="aoud-btn mkb-btn-wa"><i class="lab la-whatsapp"></i> Send Measurements on WhatsApp</a>
      <a href="/track-order?order=${encodeURIComponent(co.reference_number)}" class="aoud-btn aoud-btn-black">Track Custom Order</a>
      <button type="button" onclick="window.print()" class="aoud-btn aoud-btn-outline"><i class="las la-print"></i> Print Slip</button>
    </div>
  </div></div></section>`;
  res.send(pageShell(req, res, { title: 'Custom Order Submitted', currentPath: '/custom-order', content }));
});

app.get(['/cart', '/cart.php'], (req, res) => {
  const store = loadStore();
  const cart = getCart(req, res);
  const { items, subtotal } = cartTotals(cart);
  const ship = Number(store.settings.shipping_fee || 0);
  const total = subtotal + (subtotal > 0 ? ship : 0);
  const content = `
<section class="aoud-page-header"><div class="aoud-container"><div class="aoud-breadcrumb"><a href="/">Home</a><span>/</span><span>Shopping Bag</span></div><h1 class="aoud-page-title">Your Shopping Bag</h1></div></section>
<section class="aoud-section"><div class="aoud-container">
  ${items.length === 0 ? `<div class="aoud-empty-state"><i class="las la-shopping-bag"></i><h3>Your shopping bag is currently empty</h3><a href="/shop" class="aoud-btn aoud-btn-black">Continue Shopping</a></div>` : `
  <div class="aoud-cart-page-grid">
    <div class="aoud-cart-table-wrap">
      <table class="aoud-cart-table"><thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr></thead><tbody>
      ${items.map(it => `<tr>
        <td class="cart-prod-cell"><a href="${esc(it.url)}" class="cart-prod-img"><img src="${esc(it.image)}" alt=""></a><div class="cart-prod-meta"><h4><a href="${esc(it.url)}">${esc(it.title)}</a></h4><span class="cart-meta-tag">Size: <strong>${esc(it.size)}</strong></span>${it.customMeasurements ? `<div class="mkb-custom-note-line">${esc(it.customMeasurements)}</div>` : ''}</div></td>
        <td>${formatPrice(it.price, store)}</td>
        <td><form method="POST" action="/cart/update"><input type="hidden" name="cartKey" value="${esc(it.cartKey)}"><div class="aoud-qty-box small"><button type="submit" name="quantity" value="${Math.max(0, it.quantity - 1)}">-</button><input type="number" value="${it.quantity}" readonly><button type="submit" name="quantity" value="${it.quantity + 1}">+</button></div></form></td>
        <td><strong>${formatPrice(it.price * it.quantity, store)}</strong></td>
        <td><form method="POST" action="/cart/remove"><input type="hidden" name="cartKey" value="${esc(it.cartKey)}"><button type="submit" class="cart-remove-btn"><i class="las la-trash"></i></button></form></td>
      </tr>`).join('')}
      </tbody></table>
      <div class="aoud-cart-bottom-bar"><a href="/shop" class="aoud-btn aoud-btn-outline">&larr; Continue Shopping</a><form method="POST" action="/cart/clear"><button type="submit" class="aoud-text-btn">Clear Shopping Bag</button></form></div>
    </div>
    <div class="aoud-cart-summary-card"><h3>Order Summary</h3><div class="summary-line"><span>Subtotal</span><strong>${formatPrice(subtotal, store)}</strong></div><div class="summary-line"><span>Shipping</span><span>${ship > 0 ? formatPrice(ship, store) : 'Complimentary (Free)'}</span></div><div class="summary-line total"><span>Total</span><strong>${formatPrice(total, store)}</strong></div><a href="/checkout" class="aoud-btn aoud-btn-black aoud-btn-full">Proceed to Checkout &rarr;</a></div>
  </div>`}
</div></section>`;
  res.send(pageShell(req, res, { title: 'Shopping Bag', robots: 'noindex, nofollow', currentPath: '/cart', content }));
});

app.post('/cart/update', (req, res) => {
  const cart = getCart(req, res);
  const k = req.body.cartKey;
  const q = Number(req.body.quantity || 0);
  if (cart[k]) { if (q <= 0) delete cart[k]; else cart[k].quantity = q; }
  res.redirect('/cart');
});
app.post('/cart/remove', (req, res) => { delete getCart(req, res)[req.body.cartKey]; res.redirect('/cart'); });
app.post('/cart/clear', (req, res) => { carts.set(getSessionId(req, res), {}); res.redirect('/cart'); });

app.get(['/checkout', '/checkout.php'], (req, res) => {
  const store = loadStore();
  const { items, subtotal } = cartTotals(getCart(req, res));
  const ship = Number(store.settings.shipping_fee || 0);
  const total = subtotal + (subtotal > 0 ? ship : 0);
  const content = `
<section class="aoud-page-header"><div class="aoud-container"><div class="aoud-breadcrumb"><a href="/">Home</a><span>/</span><span>Checkout</span></div><h1 class="aoud-page-title">Secure Checkout</h1></div></section>
<section class="aoud-section"><div class="aoud-container">
  ${items.length === 0 ? `<div class="aoud-empty-state"><i class="las la-shopping-bag"></i><h3>Your bag is empty</h3><a href="/shop" class="aoud-btn aoud-btn-black">Explore Collections</a></div>` : `
  <form method="POST" action="/checkout" class="aoud-checkout-grid">
    <div class="aoud-checkout-form-col">
      <h3>Billing &amp; Shipping Information</h3>
      <div class="aoud-form-row"><div class="aoud-form-group"><label>Full Name *</label><input type="text" name="customer_name" required></div><div class="aoud-form-group"><label>Phone / WhatsApp *</label><input type="tel" name="customer_phone" required></div></div>
      <div class="aoud-form-group"><label>Email (Optional)</label><input type="email" name="customer_email"></div>
      <div class="aoud-form-group"><label>Complete Street Address *</label><input type="text" name="customer_address" required></div>
      <div class="aoud-form-row"><div class="aoud-form-group"><label>City *</label><input type="text" name="customer_city" required></div><div class="aoud-form-group"><label>Postal Code</label><input type="text" name="customer_postal"></div></div>
      <div class="aoud-form-group"><label>Tailoring / Delivery Notes</label><textarea name="customer_notes" rows="3"></textarea></div>
      <h3 class="mt-30">Payment Method</h3>
      <div class="aoud-payment-options">
        <label class="aoud-payment-card"><input type="radio" name="payment_method" value="Cash on Delivery (COD)" checked><div class="payment-card-body"><strong>Cash on Delivery (COD)</strong><p>Pay in cash at your doorstep.</p></div></label>
        <label class="aoud-payment-card"><input type="radio" name="payment_method" value="Bank Transfer / IBFT"><div class="payment-card-body"><strong>Direct Bank Transfer / Raast</strong><p>Our Boutique WhatsApp team will share bank details.</p></div></label>
      </div>
    </div>
    <div class="aoud-checkout-summary-col"><div class="aoud-cart-summary-card">
      <h3>Your Order</h3>
      <div class="checkout-items-preview">${items.map(it => `<div class="checkout-item-line"><div class="chk-item-left"><img src="${esc(it.image)}" alt=""><div><h5>${esc(it.title)}</h5><span>Size: ${esc(it.size)} &times; ${it.quantity}</span></div></div><strong>${formatPrice(it.price * it.quantity, store)}</strong></div>`).join('')}</div>
      <div class="summary-line"><span>Subtotal</span><strong>${formatPrice(subtotal, store)}</strong></div>
      <div class="summary-line"><span>Shipping</span><span>${ship > 0 ? formatPrice(ship, store) : 'Worldwide Shipping'}</span></div>
      <div class="summary-line total"><span>Total</span><strong>${formatPrice(total, store)}</strong></div>
      <button type="submit" class="aoud-btn aoud-btn-black aoud-btn-full">Complete Order &mdash; ${formatPrice(total, store)}</button>
    </div></div>
  </form>`}
</div></section>`;
  res.send(pageShell(req, res, { title: 'Secure Checkout', robots: 'noindex, nofollow', currentPath: '/checkout', content }));
});

app.post(['/checkout', '/checkout.php'], (req, res) => {
  const store = loadStore();
  const cart = getCart(req, res);
  const { items, subtotal } = cartTotals(cart);
  if (!items.length) return res.redirect('/cart');
  const ship = Number(store.settings.shipping_fee || 0);
  const total = subtotal + ship;
  const id = nextId(store.orders);
  const ordNo = 'MKB-' + (1000 + id);
  const order = {
    id, order_number: ordNo,
    customer_name: String(req.body.customer_name || '').trim(),
    customer_email: String(req.body.customer_email || '').trim(),
    customer_phone: String(req.body.customer_phone || '').trim(),
    customer_address: String(req.body.customer_address || '').trim(),
    customer_city: String(req.body.customer_city || '').trim(),
    customer_postal: String(req.body.customer_postal || '').trim(),
    payment_method: req.body.payment_method || 'Cash on Delivery (COD)',
    subtotal, shipping_fee: ship, total_amount: total,
    order_status: 'Pending', payment_status: 'Unpaid',
    customer_notes: String(req.body.customer_notes || '').trim(), admin_notes: '',
    created_at: new Date().toISOString(),
    items: items.map(it => ({
      product_id: it.productId, product_title: it.title, product_sku: it.sku, product_image: it.image,
      size: it.size, custom_measurements: it.customMeasurements || '', price: it.price, quantity: it.quantity, line_total: it.price * it.quantity
    }))
  };
  store.orders.push(order);
  saveStore();
  carts.set(getSessionId(req, res), {});

  const waIntl = normalizeWaPhone(store.settings.whatsapp_1);
  const waMsg = encodeURIComponent(`Assalam-o-Alaikum StyleStudioByMKB! I placed Order #${ordNo} (${formatPrice(total, store)}). Please confirm.`);
  const content = `<section class="aoud-section"><div class="aoud-container"><div class="aoud-order-confirmation-card">
    <img src="/assets/images/logo.png" alt="Style Studio by MKB" class="mkb-receipt-logo">
    <div class="confirm-icon"><i class="las la-check-circle"></i></div>
    <h2>Order Successfully Placed!</h2>
    <p>Your order <strong>${esc(ordNo)}</strong> has been received.</p>
    <div class="confirm-meta-grid"><div><span>Order #</span><strong>${esc(ordNo)}</strong></div><div><span>Payment</span><strong>${esc(order.payment_method)}</strong></div><div><span>City</span><strong>${esc(order.customer_city)}</strong></div><div><span>Total</span><strong>${formatPrice(total, store)}</strong></div></div>
    <div class="confirm-actions">
      <a href="/track-order?order=${encodeURIComponent(ordNo)}" class="aoud-btn aoud-btn-black">Track Order Status</a>
      <a href="https://wa.me/${esc(waIntl)}?text=${waMsg}" target="_blank" rel="noopener" class="aoud-btn mkb-btn-wa"><i class="lab la-whatsapp"></i> Confirm on WhatsApp</a>
      <button type="button" onclick="window.print()" class="aoud-btn aoud-btn-outline"><i class="las la-print"></i> Print Invoice</button>
    </div>
  </div></div></section>`;
  res.send(pageShell(req, res, { title: `Order Confirmed — ${ordNo}`, currentPath: '/checkout', content }));
});

app.get(['/track-order', '/track-order.php'], (req, res) => {
  const store = loadStore();
  const q = String(req.query.order || '').trim();
  let resultHtml = '';
  if (q) {
    const ql = q.toLowerCase();
    const ord = store.orders.find(o => o.order_number.toLowerCase() === ql || o.customer_phone.toLowerCase() === ql);
    const co = !ord ? store.custom_orders.find(c => c.reference_number.toLowerCase() === ql || c.customer_phone.toLowerCase() === ql) : null;
    if (ord) {
      const steps = ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered'];
      const idx = Math.max(0, steps.indexOf(ord.order_status));
      resultHtml = `<div class="aoud-track-result"><div class="track-header-row"><div><span class="track-label">Order #</span><h3>${esc(ord.order_number)}</h3></div><div><span class="track-label">Status</span><strong>${esc(ord.order_status)}</strong></div><div><span class="track-label">Total</span><strong>${formatPrice(ord.total_amount, store)}</strong></div></div><div class="aoud-status-stepper">${steps.map((s, i) => `<div class="step-item ${i <= idx ? 'completed' : ''}"><div class="step-circle">${i + 1}</div><span>${s}</span></div>`).join('')}</div></div>`;
    } else if (co) {
      const steps = ['Pending Review', 'Quoted', 'In Stitching', 'Ready', 'Shipped', 'Delivered'];
      const idx = Math.max(0, steps.indexOf(co.status));
      resultHtml = `<div class="aoud-track-result"><div class="track-header-row"><div><span class="track-label">Custom Ref</span><h3>${esc(co.reference_number)}</h3></div><div><span class="track-label">Status</span><strong>${esc(co.status)}</strong></div><div><span class="track-label">Quote</span><strong>${co.quoted_price ? formatPrice(co.quoted_price, store) : 'Pending'}</strong></div></div><div class="aoud-status-stepper">${steps.map((s, i) => `<div class="step-item ${i <= idx ? 'completed' : ''}"><div class="step-circle">${i + 1}</div><span>${s}</span></div>`).join('')}</div></div>`;
    } else {
      resultHtml = `<div class="aoud-alert-error mt-20">No order found matching "${esc(q)}". Try MKB-1001, MKB-CUST-1001, or your phone number.</div>`;
    }
  }
  const content = `<section class="aoud-page-header"><div class="aoud-container"><div class="aoud-breadcrumb"><a href="/">Home</a><span>/</span><span>Track My Order</span></div><h1 class="aoud-page-title">Track Your Order</h1><p class="aoud-page-subtitle">Enter your Order Number (MKB-1001), Custom Order Ref (MKB-CUST-1001), or Phone Number.</p></div></section><section class="aoud-section"><div class="aoud-container aoud-narrow-container"><div class="aoud-track-box"><form method="GET" action="/track-order" class="aoud-track-form"><input type="text" name="order" placeholder="Enter Order # (MKB-1001 / MKB-CUST-1001) or Phone" value="${esc(q)}" required><button type="submit" class="aoud-btn aoud-btn-black">Track Order</button></form>${resultHtml}</div></div></section>`;
  res.send(pageShell(req, res, {
    title: 'Track My Order',
    metaTitle: 'Track Your Order — Live Dispatch & Custom Stitching Status | StyleStudioByMKB',
    description: 'Track your StyleStudioByMKB order or bespoke custom-stitching status online using your Order Number (MKB-1001), Custom Reference (MKB-CUST-1001), or phone number.',
    keywords: 'track StyleStudioByMKB order, check Pakistani dress dispatch status, custom stitching order status, Shop MKB order tracking',
    currentPath: '/track-order',
    content
  }));
});

// =========================================================================
// STOREFRONT JSON API (/api/cart, /api/cart.php)
// =========================================================================

function buildCartJson(cart, store, msg = '') {
  const { items, count, subtotal } = cartTotals(cart);
  return {
    success: true, message: msg, cartCount: count, subtotal: formatPrice(subtotal, store),
    items: items.map(i => ({ ...i, formattedPrice: formatPrice(i.price, store) }))
  };
}

app.all(['/api/cart', '/api/cart.php'], cartFormParser.none(), (req, res) => {
  const store = loadStore();
  const cart = getCart(req, res);
  const action = req.body.action || req.query.action || 'get';

  if (action === 'get') return res.json(buildCartJson(cart, store));
  if (action === 'add') {
    const id = Number(req.body.productId || req.body.product_id || 0);
    const p = store.products.find(x => x.id === id && x.status === 'active');
    if (!p) return res.json({ success: false, message: 'Product not found.' });
    const size = String(req.body.size || 'Medium').trim().slice(0, 40) || 'Medium';
    const qty = Math.max(1, Math.min(50, Number(req.body.quantity || 1)));
    const custom = String(req.body.customMeasurements || '').trim().slice(0, 1000);
    const key = custom ? `${id}_${size}_${crypto.createHash('md5').update(custom).digest('hex').slice(0, 8)}` : `${id}_${size}`;
    if (cart[key]) cart[key].quantity = Math.min(50, cart[key].quantity + qty);
    else cart[key] = { cartKey: key, productId: id, title: p.title, sku: p.sku, image: asset(p.main_image), url: `/product/${id}`, size, customMeasurements: custom, price: getEffectivePrice(p), quantity: qty };
    return res.json(buildCartJson(cart, store, `${p.title} added to your shopping bag!`));
  }
  if (action === 'update') {
    const k = req.body.cartKey;
    const q = Math.min(50, Number(req.body.quantity || 0));
    if (cart[k]) { if (q <= 0) delete cart[k]; else cart[k].quantity = q; }
    return res.json(buildCartJson(cart, store, 'Shopping bag updated.'));
  }
  if (action === 'remove') {
    delete cart[req.body.cartKey];
    return res.json(buildCartJson(cart, store, 'Item removed.'));
  }
  if (action === 'search') {
    const q = String(req.query.q || '').trim().toLowerCase();
    const rows = store.products.filter(p => p.status === 'active' && (!q || [p.title, p.sku, p.color, p.fabric].some(v => String(v || '').toLowerCase().includes(q)))).slice(0, 8);
    return res.json({
      success: true,
      results: rows.map(p => ({ id: p.id, title: p.title, category: store.categories.find(c => c.id === p.category_id)?.name || '', price: formatPrice(getEffectivePrice(p), store), image: asset(p.main_image), url: `/product/${p.id}` }))
    });
  }
  if (action === 'newsletter') {
    const email = String(req.body.email || '').trim().toLowerCase();
    if (!email.includes('@')) return res.json({ success: false, message: 'Please enter a valid email address.' });
    if (!store.subscribers.includes(email)) { store.subscribers.push(email); saveStore(); }
    return res.json({ success: true, message: 'Thank you for joining StyleStudioByMKB! Enjoy 15% off your first order.' });
  }
  return res.json({ success: false, message: 'Unknown action' });
});

// =========================================================================
// ADMIN PANEL ROUTES
// =========================================================================

app.get(['/admin/login', '/admin/login.php'], (req, res) => {
  if (req.signedCookies.mkb_admin === 'ok') return res.redirect('/admin');
  const csrf = getAdminCsrf(req, res);
  res.send(renderAdminLogin('', csrf));
});

app.post(['/admin/login', '/admin/login.php'], (req, res) => {
  const csrf = getAdminCsrf(req, res);
  const ip = req.ip || 'unknown';
  if (!verifyAdminCsrf(req)) {
    return res.send(renderAdminLogin('Security token expired. Please refresh and try again.', csrf));
  }
  if (isLoginRateLimited(ip)) {
    return res.send(renderAdminLogin('Too many failed sign-in attempts. Please wait 10 minutes before trying again.', csrf));
  }
  const store = loadStore();
  const user = String(req.body.username || '').trim();
  const pass = String(req.body.password || '');
  const enteredHash = hashPassword(pass);
  const admin = store.admins.find(a => a.username === user && safeHashEqual(a.password_hash, enteredHash));
  if (!admin) {
    recordLoginFailure(ip);
    return res.send(renderAdminLogin('Invalid username or password.', csrf));
  }
  loginFailures.delete(ip);
  res.cookie('mkb_admin', 'ok', getCookieOpts(req, 1000 * 60 * 60 * 8));
  res.cookie('mkb_csrf', crypto.randomBytes(24).toString('hex'), getCookieOpts(req, 1000 * 60 * 60 * 8));
  res.redirect('/admin');
});

app.get(['/admin/logout', '/admin/logout.php'], (_req, res) => {
  res.clearCookie('mkb_admin');
  res.clearCookie('mkb_csrf');
  res.redirect('/admin/login');
});

app.get(['/admin', '/admin/index.php'], requireAdmin, (req, res) => {
  const store = loadStore();
  const csrf = getAdminCsrf(req, res);
  res.send(renderAdminLayout({ title: 'Store Overview & Dashboard', active: 'dashboard', store, csrfToken: csrf, content: renderDashboard(store) }));
});

app.get(['/admin/products', '/admin/products.php'], requireAdmin, (req, res) => {
  const store = loadStore();
  const csrf = getAdminCsrf(req, res);
  const editProd = req.query.edit ? store.products.find(p => p.id === Number(req.query.edit)) : null;
  const showForm = req.query.action === 'new' || Boolean(editProd);
  res.send(renderAdminLayout({ title: 'Products & Catalog Management', active: 'products', store, flash: req.query.msg, errorFlash: req.query.err, csrfToken: csrf, content: renderProductsAdmin(store, editProd, showForm, csrf) }));
});

app.post('/admin/products/save', requireAdmin, productMediaUpload.fields([
  { name: 'main_image', maxCount: 1 },
  { name: 'gallery_images', maxCount: 10 },
  { name: 'product_video', maxCount: 1 }
]), (req, res) => {
  if (!verifyAdminCsrf(req)) {
    return res.redirect('/admin/products?err=' + encodeURIComponent('Security token expired. Please refresh and try again.'));
  }
  const store = loadStore();
  const b = req.body;
  const files = req.files || {};
  const id = Number(b.id || 0);
  const existing = id > 0 ? store.products.find(p => p.id === id) : null;
  const faqQs = Array.isArray(b.faq_q) ? b.faq_q : (b.faq_q ? [b.faq_q] : []);
  const faqAs = Array.isArray(b.faq_a) ? b.faq_a : (b.faq_a ? [b.faq_a] : []);
  const faqs = [];
  for (let i = 0; i < Math.min(faqQs.length, faqAs.length); i++) {
    const q = String(faqQs[i] || '').trim();
    const a = String(faqAs[i] || '').trim();
    if (q && a) faqs.push({ question: q, answer: a });
  }
  const mainFile = files.main_image && files.main_image[0];
  const validMainUpload = verifyUploadedImage(mainFile);
  const libMainSafe = sanitizeLocalAssetPath(b.library_main_image);
  const existingSafe = sanitizeLocalAssetPath(b.existing_main_image) || 'uploads/products/mkb-formal-lilac-1.jpg';
  const mainImg = validMainUpload ? ('uploads/products/' + mainFile.filename) : (libMainSafe || existingSafe);

  // Gallery images: preserve existing (minus checked removals) + chosen website library photos + newly uploaded gallery files
  const removeList = new Set(Array.isArray(b.remove_gallery) ? b.remove_gallery : (b.remove_gallery ? [b.remove_gallery] : []));
  const prevGallery = existing && Array.isArray(existing.gallery_images) ? existing.gallery_images.filter(g => !removeList.has(g)) : [];
  const rawLibGal = Array.isArray(b.library_gallery) ? b.library_gallery : (b.library_gallery ? [b.library_gallery] : []);
  const libraryGallery = rawLibGal.map(sanitizeLocalAssetPath).filter(Boolean);
  const uploadedGallery = (files.gallery_images || []).filter(verifyUploadedImage).map(f => 'uploads/products/' + f.filename);
  const galleryImages = Array.from(new Set([mainImg, ...prevGallery, ...libraryGallery, ...uploadedGallery]));

  // Product video: uploaded video > pasted safe URL > existing (unless remove_video checked)
  const videoFile = files.product_video && files.product_video[0];
  let videoUrl = existing ? (existing.video_url || '') : '';
  if (b.remove_video) videoUrl = '';
  if (String(b.video_url || '').trim()) {
    const safeV = sanitizeVideoUrl(b.video_url);
    if (safeV) videoUrl = safeV;
  }
  if (videoFile) videoUrl = 'uploads/videos/' + videoFile.filename;

  const price = Number(b.price || 0);
  const salePrice = b.sale_price ? Number(b.sale_price) : null;
  const prodObj = {
    id: existing ? existing.id : nextId(store.products),
    title: String(b.title || '').trim(),
    slug: slugify(b.title),
    sku: String(b.sku || '').trim(),
    category_id: Number(b.category_id || 1),
    price,
    sale_price: salePrice,
    stock: Math.max(0, Number(b.stock || 10)),
    sizes: String(b.sizes || 'Small,Medium,Large,XL,XXL').trim(),
    fabric: String(b.fabric || '').trim(),
    color: String(b.color || '').trim(),
    short_description: String(b.short_description || '').trim(),
    description: String(b.description || '').trim(),
    main_image: mainImg,
    gallery_images: galleryImages,
    video_url: videoUrl,
    faqs,
    is_best_seller: Boolean(b.is_best_seller),
    is_new_arrival: Boolean(b.is_new_arrival),
    is_sale: Boolean(b.is_sale) || Boolean(salePrice && salePrice < price),
    is_made_to_order: Boolean(b.is_made_to_order),
    allow_custom_size: Boolean(b.allow_custom_size),
    rating: existing ? existing.rating : 5,
    status: 'active'
  };
  if (existing) Object.assign(existing, prodObj);
  else store.products.push(prodObj);
  saveStore();
  res.redirect('/admin/products?msg=' + encodeURIComponent(existing ? 'Product, gallery & video updated.' : 'Product, gallery & video published.'));
});

app.post('/admin/products/delete/:id', requireAdmin, (req, res) => {
  if (!verifyAdminCsrf(req)) return res.redirect('/admin/products?err=' + encodeURIComponent('Security token expired.'));
  const store = loadStore();
  store.products = store.products.filter(p => p.id !== Number(req.params.id));
  saveStore();
  res.redirect('/admin/products?msg=' + encodeURIComponent('Product deleted.'));
});

app.get(['/admin/orders', '/admin/orders.php'], requireAdmin, (req, res) => {
  const store = loadStore();
  const csrf = getAdminCsrf(req, res);
  const viewOrd = req.query.view ? store.orders.find(o => o.id === Number(req.query.view)) : null;
  res.send(renderAdminLayout({ title: 'Order Management', active: 'orders', store, flash: req.query.msg, errorFlash: req.query.err, csrfToken: csrf, content: renderOrdersAdmin(store, viewOrd, csrf) }));
});

app.post('/admin/orders/update/:id', requireAdmin, (req, res) => {
  if (!verifyAdminCsrf(req)) return res.redirect('/admin/orders?err=' + encodeURIComponent('Security token expired.'));
  const store = loadStore();
  const ord = store.orders.find(o => o.id === Number(req.params.id));
  if (ord) {
    ord.order_status = req.body.order_status || ord.order_status;
    ord.payment_status = req.body.payment_status || ord.payment_status;
    ord.admin_notes = String(req.body.admin_notes || '').trim();
    saveStore();
  }
  res.redirect(`/admin/orders?view=${req.params.id}&msg=` + encodeURIComponent('Order updated.'));
});

app.get(['/admin/custom-orders', '/admin/custom-orders.php'], requireAdmin, (req, res) => {
  const store = loadStore();
  const csrf = getAdminCsrf(req, res);
  const viewCo = req.query.view ? store.custom_orders.find(c => c.id === Number(req.query.view)) : null;
  res.send(renderAdminLayout({ title: 'Custom / Bespoke Orders', active: 'custom', store, flash: req.query.msg, errorFlash: req.query.err, csrfToken: csrf, content: renderCustomOrdersAdmin(store, viewCo, csrf) }));
});

app.post('/admin/custom-orders/update/:id', requireAdmin, (req, res) => {
  if (!verifyAdminCsrf(req)) return res.redirect('/admin/custom-orders?err=' + encodeURIComponent('Security token expired.'));
  const store = loadStore();
  const co = store.custom_orders.find(c => c.id === Number(req.params.id));
  if (co) {
    co.status = req.body.status || co.status;
    co.quoted_price = req.body.quoted_price ? Number(req.body.quoted_price) : null;
    co.admin_notes = String(req.body.admin_notes || '').trim();
    saveStore();
  }
  res.redirect(`/admin/custom-orders?view=${req.params.id}&msg=` + encodeURIComponent('Custom order updated.'));
});

const categoryUpload = createUploader('categories');

app.get(['/admin/settings', '/admin/settings.php'], requireAdmin, (req, res) => {
  const store = loadStore();
  const csrf = getAdminCsrf(req, res);
  const editCat = req.query.edit_cat ? store.categories.find(c => c.id === Number(req.query.edit_cat)) || null : null;
  res.send(renderAdminLayout({ title: 'Categories & Store Settings', active: 'settings', store, flash: req.query.msg, errorFlash: req.query.err, csrfToken: csrf, content: renderSettingsAdmin(store, editCat, csrf) }));
});

app.post('/admin/settings/save', requireAdmin, (req, res) => {
  if (!verifyAdminCsrf(req)) return res.redirect('/admin/settings?err=' + encodeURIComponent('Security token expired.'));
  const store = loadStore();
  ['site_name', 'shipping_fee', 'whatsapp_1', 'whatsapp_1_label', 'phone', 'hero_title', 'address'].forEach(k => {
    if (req.body[k] !== undefined) store.settings[k] = String(req.body[k]).trim();
  });
  saveStore();
  res.redirect('/admin/settings?msg=' + encodeURIComponent('Store settings saved.'));
});

app.post('/admin/settings/save-cat-section', requireAdmin, (req, res) => {
  if (!verifyAdminCsrf(req)) return res.redirect('/admin/settings?err=' + encodeURIComponent('Security token expired.'));
  const store = loadStore();
  const layout = ['mosaic', 'grid', 'carousel'].includes(req.body.cat_section_layout) ? req.body.cat_section_layout : 'mosaic';
  store.settings.cat_section_eyebrow = String(req.body.cat_section_eyebrow || '').trim();
  store.settings.cat_section_title = String(req.body.cat_section_title || 'Shop By Category').trim() || 'Shop By Category';
  store.settings.cat_section_subtitle = String(req.body.cat_section_subtitle || '').trim();
  store.settings.cat_section_layout = layout;
  store.settings.cat_featured_only = req.body.cat_featured_only ? '1' : '0';
  store.settings.cat_hide_empty = req.body.cat_hide_empty ? '1' : '0';
  saveStore();
  res.redirect('/admin/settings?msg=' + encodeURIComponent('Homepage "Shop By Category" section settings updated.'));
});

app.post('/admin/settings/save-category', requireAdmin, categoryUpload.single('cat_image'), (req, res) => {
  if (!verifyAdminCsrf(req)) return res.redirect('/admin/settings?err=' + encodeURIComponent('Security token expired.'));
  const store = loadStore();
  const catId = Number(req.body.cat_id || 0);
  const name = String(req.body.name || '').trim();
  if (!name) {
    return res.redirect('/admin/settings?err=' + encodeURIComponent('Category name is required.'));
  }
  const subtitle = String(req.body.subtitle || '').trim();
  const buttonText = String(req.body.button_text || 'Shop Now').trim() || 'Shop Now';
  const sortOrder = Math.max(1, parseInt(req.body.sort_order, 10) || (store.categories.length + 1));
  const showOnHome = Boolean(req.body.show_on_home);
  const isFeatured = Boolean(req.body.is_featured);
  const isMto = Boolean(req.body.is_made_to_order);
  const validCatUpload = verifyUploadedImage(req.file);
  const uploadedImg = validCatUpload ? `uploads/categories/${req.file.filename}` : null;
  const libCatImg = sanitizeLocalAssetPath(req.body.cat_library_image);
  const chosenImg = uploadedImg || libCatImg;

  if (catId > 0) {
    const existing = store.categories.find(c => c.id === catId);
    if (existing) {
      existing.name = name;
      existing.subtitle = subtitle;
      existing.button_text = buttonText;
      existing.sort_order = sortOrder;
      existing.show_on_home = showOnHome;
      existing.is_featured = isFeatured;
      existing.is_made_to_order = isMto;
      if (chosenImg) existing.image = chosenImg;
      saveStore();
      return res.redirect('/admin/settings?msg=' + encodeURIComponent(`Category "${name}" updated.`));
    }
  }

  let slug = slugify(name);
  if (store.categories.some(c => c.slug === slug)) slug += '-' + Date.now();
  store.categories.push({
    id: nextId(store.categories),
    name,
    slug,
    subtitle,
    button_text: buttonText,
    image: chosenImg || 'uploads/products/mkb-formal-lilac-1.jpg',
    is_featured: isFeatured,
    is_made_to_order: isMto,
    show_on_home: showOnHome,
    sort_order: sortOrder
  });
  saveStore();
  return res.redirect('/admin/settings?msg=' + encodeURIComponent(`Category "${name}" added.`));
});

app.post('/admin/settings/add-category', requireAdmin, (req, res) => {
  if (!verifyAdminCsrf(req)) return res.redirect('/admin/settings?err=' + encodeURIComponent('Security token expired.'));
  const store = loadStore();
  const name = String(req.body.name || '').trim();
  if (name) {
    let slug = slugify(name);
    if (store.categories.some(c => c.slug === slug)) slug += '-' + Date.now();
    store.categories.push({
      id: nextId(store.categories), name, slug,
      subtitle: String(req.body.subtitle || '').trim(), button_text: 'Shop Now',
      image: 'uploads/products/mkb-formal-lilac-1.jpg', is_featured: false,
      is_made_to_order: Boolean(req.body.is_made_to_order), show_on_home: true, sort_order: store.categories.length + 1
    });
    saveStore();
  }
  res.redirect('/admin/settings?msg=' + encodeURIComponent('Category added.'));
});

app.post('/admin/settings/delete-category/:id', requireAdmin, (req, res) => {
  if (!verifyAdminCsrf(req)) return res.redirect('/admin/settings?err=' + encodeURIComponent('Security token expired.'));
  const store = loadStore();
  store.categories = store.categories.filter(c => c.id !== Number(req.params.id));
  saveStore();
  res.redirect('/admin/settings?msg=' + encodeURIComponent('Category deleted.'));
});

app.post('/admin/settings/change-password', requireAdmin, (req, res) => {
  if (!verifyAdminCsrf(req)) return res.redirect('/admin/settings?err=' + encodeURIComponent('Security token expired.'));
  const store = loadStore();
  const curPass = String(req.body.current_password || '');
  const newPass = String(req.body.new_password || '');
  const confPass = String(req.body.confirm_password || '');
  const admin = store.admins[0];
  if (!admin || !safeHashEqual(admin.password_hash, hashPassword(curPass))) {
    return res.redirect('/admin/settings?err=' + encodeURIComponent('Current admin password is incorrect.'));
  }
  if (newPass.length < 8) {
    return res.redirect('/admin/settings?err=' + encodeURIComponent('New password must be at least 8 characters long.'));
  }
  if (newPass !== confPass) {
    return res.redirect('/admin/settings?err=' + encodeURIComponent('New password and confirmation do not match.'));
  }
  admin.password_hash = hashPassword(newPass);
  saveStore();
  res.cookie('mkb_csrf', crypto.randomBytes(24).toString('hex'), getCookieOpts(req, 1000 * 60 * 60 * 8));
  res.redirect('/admin/settings?msg=' + encodeURIComponent('Admin password updated securely.'));
});

app.post('/admin/api/media/delete', requireAdmin, (req, res) => {
  if (!verifyAdminCsrf(req)) {
    return res.status(403).json({ success: false, message: 'Security token expired. Please refresh and try again.' });
  }
  const safePath = sanitizeLocalAssetPath(req.body && req.body.path);
  if (!safePath || !safePath.startsWith('uploads/')) {
    return res.status(400).json({ success: false, message: 'Invalid media library photo path.' });
  }
  const uploadsRoot = path.resolve(__dirname, 'uploads');
  const fullPath = path.resolve(__dirname, safePath);
  if (!fullPath.startsWith(uploadsRoot + path.sep) || !fs.existsSync(fullPath)) {
    return res.status(404).json({ success: false, message: 'Photo file not found.' });
  }
  try {
    fs.unlinkSync(fullPath);
    return res.json({ success: true, deleted: safePath, message: 'Photo deleted from website library.' });
  } catch (e) {
    return res.status(500).json({ success: false, message: 'Unable to delete photo file.' });
  }
});

app.use((err, _req, res, next) => {
  if (err instanceof multer.MulterError) {
    return res.status(400).send('Upload error: ' + err.message);
  }
  return next(err);
});

app.listen(PORT, () => {
  loadStore();
  console.log(`StyleStudioByMKB live on port ${PORT}`);
});
