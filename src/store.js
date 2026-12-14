const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

const DATA_DIR = path.join(__dirname, '..', 'data');
const DATA_FILE = path.join(DATA_DIR, 'store.json');
const ROOT_DIR = path.join(__dirname, '..');
const CATALOG_VERSION = 7;

function hashPassword(pwd) {
  return crypto.createHash('sha256').update('mkb_salt_2026:' + String(pwd)).digest('hex');
}

function slugify(str) {
  return String(str || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'item';
}

function normalizeWaPhone(num) {
  let d = String(num || '').replace(/\D+/g, '');
  if (d.startsWith('0')) d = '92' + d.slice(1);
  if (!d.startsWith('92') && d.length === 10) d = '92' + d;
  return d || '923254724620';
}

function buildFestiveFaqs(title, fabric, color, isMto = false) {
  return [
    {
      question: `What fabric and embroidery are used in ${title}?`,
      answer: `${title} is crafted in ${fabric} (${color}) by StyleStudioByMKB artisans in Lahore. For long-lasting sheen and embroidery protection, we recommend professional dry cleaning only.`
    },
    {
      question: `Can I order ${title} in custom measurements or another color?`,
      answer: `Yes! Select Custom Size right on this product page to enter your exact Shirt and Trouser measurements in inches, or visit our Customize Order Studio / WhatsApp (+92 325 4724620) for custom neckline, sleeve length, or shade adjustments.`
    },
    {
      question: `How long does worldwide delivery take for ${title}?`,
      answer: isMto
        ? `This made-to-order ensemble is tailored fresh to your measurements and dispatches in 10–14 working days with tracked worldwide shipping (Pakistan, UK, USA, Canada, UAE, Saudi Arabia, Europe & Australia).`
        : `Standard sizes (Small to XXL) dispatch in 3–6 working days with tracked worldwide shipping; custom-stitched orders dispatch in 10–14 working days.`
    }
  ];
}

function createInitialData() {
  const now = new Date().toISOString();
  return {
    catalog_version: CATALOG_VERSION,
    admins: [
      { id: 1, username: 'admin', email: 'moomanakhanbaloch@stylestudiobymkb.com', full_name: 'StyleStudioByMKB Admin', password_hash: hashPassword('admin123') }
    ],
    settings: {
      site_name: 'StyleStudioByMKB',
      site_tagline: 'Bespoke Couture. Effortless Pret. Tailored To Perfection.',
      currency_symbol: '₨',
      email: 'moomanakhanbaloch@stylestudiobymkb.com',
      phone: '+92 325 4724620',
      whatsapp_1: '+92 325 4724620',
      whatsapp_1_label: 'StyleStudioByMKB Official WhatsApp Concierge',
      address: 'StyleStudioByMKB Atelier, Lahore, Pakistan',
      hero_title: 'Bold Luxury. Effortless Feminine Grace.',
      hero_subtitle: 'Discover signature Ready-to-Ship Pret, Festive Wear, Made-to-Order Formals, Regal Bridal Couture, Kaftans & Sarees by StyleStudioByMKB.',
      hero_banner: 'uploads/banners/mkb-ai-hero.jpg',
      story_title: 'Handcrafted Silhouettes. Tailored To Your Exact Fit.',
      story_subtitle: 'From opulent velvet cutwork and floral jacquard silk to zardozi formals and ombré couture, every StyleStudioByMKB piece is stitched with precision and shipped worldwide.',
      story_image: 'uploads/products/mkb-formal-lilac-1.jpg',
      shipping_fee: '0',
      announcement_text: 'WORLDWIDE SHIPPING AVAILABLE • CUSTOM TAILORING & WHATSAPP ASSISTANCE: +92 325 4724620',
      cat_section_eyebrow: 'CURATED ATELIER EDITS',
      cat_section_title: 'Shop By Category',
      cat_section_subtitle: 'From Ready-to-Ship Pret & Festive Wear to Made-to-Order Formals, Casuals, Kaftans & Bridal Couture.',
      cat_section_layout: 'mosaic',
      cat_hide_empty: '0',
      cat_featured_only: '0'
    },
    categories: [
      { id: 1, name: 'New Arrivals', slug: 'new-arrivals', subtitle: "Fresh Atelier Drops You'll Love", button_text: 'Shop New Arrivals', image: 'uploads/products/mkb-festive-midnight-slit-1.jpg', is_featured: true, is_made_to_order: false, show_on_home: true, sort_order: 1 },
      { id: 2, name: 'Ready to Ship (Pret)', slug: 'ready-to-ship-pret', subtitle: 'Instant Luxury Pret Silhouettes', button_text: 'Explore Pret', image: 'uploads/products/mkb-festive-teal-1.jpg', is_featured: true, is_made_to_order: false, show_on_home: true, sort_order: 2 },
      { id: 9, name: 'Festive Wear', slug: 'festive-wear', subtitle: 'Signature Velvet, Jacquard, Silk & Embroidered Festive Ensembles', button_text: 'Shop Festive Wear', image: 'uploads/products/mkb-festive-navy-1.jpg', is_featured: true, is_made_to_order: false, show_on_home: true, sort_order: 3 },
      { id: 3, name: 'Formals (Made to Order)', slug: 'formals-made-to-order', subtitle: 'Hand-Embellished Luxury Formals Crafted to Order', button_text: 'Order Formals', image: 'uploads/products/mkb-formal-lilac-1.jpg', is_featured: true, is_made_to_order: true, show_on_home: true, sort_order: 4 },
      { id: 4, name: 'Casuals', slug: 'casuals', subtitle: 'Refined Everyday Elegance', button_text: 'Shop Casuals', image: 'uploads/products/mkb-casual-slate-silk.jpg', is_featured: false, is_made_to_order: false, show_on_home: true, sort_order: 5 },
      { id: 5, name: 'Kaftans', slug: 'kaftans', subtitle: 'Effortless Draped Couture Kaftans', button_text: 'Explore Kaftans', image: 'uploads/products/mkb-festive-emerald-velvet-1.jpg', is_featured: false, is_made_to_order: false, show_on_home: true, sort_order: 6 },
      { id: 6, name: 'Sarees', slug: 'sarees', subtitle: 'Signature Hand-Worked Drapes', button_text: 'Explore Sarees', image: 'uploads/products/mkb-saree-gold-velvet.jpg', is_featured: false, is_made_to_order: true, show_on_home: true, sort_order: 7 },
      { id: 7, name: 'Bridal Couture (Made to Order)', slug: 'bridal-couture-made-to-order', subtitle: 'Heirloom Bespoke Bridal Masterpieces', button_text: 'Explore Bridal', image: 'uploads/products/mkb-formal-crimson-1.jpg', is_featured: false, is_made_to_order: true, show_on_home: true, sort_order: 8 },
      { id: 8, name: 'Replicas', slug: 'replicas', subtitle: 'Master-Crafted Designer Inspired Edits', button_text: 'Shop Replicas', image: 'uploads/products/mkb-formal-ombre-1.jpg', is_featured: false, is_made_to_order: false, show_on_home: true, sort_order: 9 }
    ],
    products: [
      // Formals (Made to Order) — 5 HD Studio Outfits
      {
        id: 5, title: 'Lilac Mauve Tissue Silk Embroidered Formal', slug: 'lilac-mauve-tissue-silk-embroidered-formal', sku: 'MKB-FM-201', category_id: 3, price: 42500, sale_price: null, stock: 12, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Lilac Tissue Silk with Floral Appliqué & Scalloped Organza Dupatta', color: 'Lilac Mauve',
        short_description: 'Lustrous lilac mauve tissue silk formal kameez adorned with sage-lavender floral embroidery, button placket, scalloped daman & matching dupatta.',
        description: 'A graceful Luxury Formal crafted to order by StyleStudioByMKB in shimmering lilac mauve tissue silk, finished with dimensional lavender-and-sage floral motifs, covered sleeve buttons, scalloped organza hem, and a coordinated scalloped dupatta. Available in standard S–XXL or custom inch tailoring with worldwide shipping.',
        main_image: 'uploads/products/mkb-formal-lilac-1.jpg', gallery_images: ['uploads/products/mkb-formal-lilac-1.jpg', 'uploads/products/mkb-formal-lilac-2.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Lilac Mauve Tissue Silk Embroidered Formal', 'Pure Lilac Tissue Silk with Floral Appliqué & Scalloped Organza Dupatta', 'Lilac Mauve', true),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 6, title: 'Champagne & Midnight Navy Ombré Zardozi Formal', slug: 'champagne-midnight-navy-ombre-zardozi-formal', sku: 'MKB-FM-202', category_id: 3, price: 46500, sale_price: null, stock: 10, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Hand-Dyed Ombré Pure Silk with Antique Gold Zardozi & Pearl Panel Trim', color: 'Champagne & Midnight Navy',
        short_description: 'Hand-dyed champagne to midnight navy ombré formal featuring antique gold zardozi neckline and cuffs, pearl panel piping, navy trouser & ombré dupatta.',
        description: 'One of StyleStudioByMKB’s signature Luxury Formals (Made to Order): a seamless champagne-beige to midnight-navy ombré panelled silhouette accented with hand-worked antique gold zardozi on the neckline and cuffs, delicate pearl-beaded panel borders, matching navy trouser, and an ombré chiffon dupatta. Stitched to S–XXL or your exact custom inches.',
        main_image: 'uploads/products/mkb-formal-ombre-1.jpg', gallery_images: ['uploads/products/mkb-formal-ombre-1.jpg', 'uploads/products/mkb-formal-ombre-2.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Champagne & Midnight Navy Ombré Zardozi Formal', 'Hand-Dyed Ombré Pure Silk with Antique Gold Zardozi & Pearl Panel Trim', 'Champagne & Midnight Navy', true),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 7, title: 'Crimson Red Flared Anarkali Peshwas Formal', slug: 'crimson-red-flared-anarkali-peshwas-formal', sku: 'MKB-FM-203', category_id: 3, price: 48500, sale_price: null, stock: 9, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Crimson Silk Blend with Gold Zardozi Cuffs & Antique Gota Dupatta', color: 'Deep Crimson Red',
        short_description: 'Regal floor-length crimson red flared Anarkali peshwas finished with antique gold zardozi embroidered cuffs and a wide gota-bordered dupatta.',
        description: 'Timeless festive grandeur tailored to order in sumptuous deep crimson red. Designed with a sweeping multi-panel Anarkali flare, hand-embellished gold zardozi sleeve cuffs, and a luminous crimson dupatta edged in antique gold gota lace. Ideal for weddings, receptions, and formal soirées worldwide.',
        main_image: 'uploads/products/mkb-formal-crimson-1.jpg', gallery_images: ['uploads/products/mkb-formal-crimson-1.jpg', 'uploads/products/mkb-formal-crimson-2.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Crimson Red Flared Anarkali Peshwas Formal', 'Pure Crimson Silk Blend with Gold Zardozi Cuffs & Antique Gota Dupatta', 'Deep Crimson Red', true),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 8, title: 'Ruby Magenta Raw Silk Scalloped Formal', slug: 'ruby-magenta-raw-silk-scalloped-formal', sku: 'MKB-FM-204', category_id: 3, price: 39500, sale_price: null, stock: 12, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Ruby Magenta Raw Silk with Tonal Resham & Sequence Embroidery', color: 'Ruby Magenta',
        short_description: 'Luminous ruby magenta raw silk 3-piece formal featuring tonal hand-worked floral embroidery, scalloped neckline, sleeves & hem with matching dupatta.',
        description: 'Rich, feminine, and refined—crafted to order in lustrous ruby-magenta pure raw silk with intricate tonal resham and subtle sequence embroidery across the scalloped neckline, side chak borders, sleeve cuffs, and hemline. Completed with a matching raw silk trouser and tonal embroidered dupatta.',
        main_image: 'uploads/products/mkb-formal-magenta-1.jpg', gallery_images: ['uploads/products/mkb-formal-magenta-1.jpg', 'uploads/products/mkb-formal-magenta-2.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Ruby Magenta Raw Silk Scalloped Formal', 'Pure Ruby Magenta Raw Silk with Tonal Resham & Sequence Embroidery', 'Ruby Magenta', true),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 16, title: 'Deep Emerald Silk & French Lace Formal', slug: 'deep-emerald-silk-french-lace-formal', sku: 'MKB-FM-205', category_id: 3, price: 44500, sale_price: null, stock: 11, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Deep Emerald Silk with Hand-Beaded Neckline & Full Chantilly Lace Dupatta', color: 'Deep Emerald Teal',
        short_description: 'Regal deep emerald silk formal shirt accented with a hand-beaded crystal neckline motif, heavy floral lace daman & cuffs, silk trouser & scalloped lace dupatta.',
        description: 'Tailored to order by StyleStudioByMKB in luminous deep emerald-teal pure silk, elevated with delicate pearl-and-crystal neckline handwork, wide tonal French lace borders on the hemline and sleeves, straight silk trousers, and a full floral lace dupatta edged in silver-pearl trim.',
        main_image: 'uploads/products/mkb-formal-emerald-1.jpg', gallery_images: ['uploads/products/mkb-formal-emerald-1.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Deep Emerald Silk & French Lace Formal', 'Pure Deep Emerald Silk with Hand-Beaded Neckline & Full Chantilly Lace Dupatta', 'Deep Emerald Teal', true),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active'
      },

      // Festive Wear — 14 Sharp HD Outfits (with SEO Titles, Descriptions & Custom Product FAQs)
      {
        id: 17, title: 'Midnight Navy Velvet Cutwork Festive Suit', slug: 'midnight-navy-velvet-cutwork-festive-suit', sku: 'MKB-FW-301', category_id: 9, price: 36500, sale_price: null, stock: 14, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Midnight Navy Micro Silk Velvet with Cutwork Jaal & Scalloped Chiffon Dupatta', color: 'Midnight Navy Blue',
        short_description: 'Opulent midnight navy silk velvet 3-piece festive suit featuring periwinkle-blue cutwork embroidery along the panels, cuffs & scalloped daman with matching velvet trouser and chiffon dupatta.',
        description: 'Part of our signature Festive Wear collection—crafted in plush midnight navy silk velvet with intricate architectural cutwork embroidery down the side panels, sleeves, and scalloped hem, paired with tailored velvet trousers and a scalloped navy chiffon dupatta. Available in S–XXL and custom inches worldwide.',
        main_image: 'uploads/products/mkb-festive-navy-1.jpg', gallery_images: ['uploads/products/mkb-festive-navy-1.jpg', 'uploads/products/mkb-festive-navy-2.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Midnight Navy Velvet Cutwork Festive Suit', 'Pure Midnight Navy Micro Silk Velvet with Cutwork Jaal & Scalloped Chiffon Dupatta', 'Midnight Navy Blue'),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 18, title: 'Peacock Teal Jacquard & Scalloped Lace Festive Suit', slug: 'peacock-teal-jacquard-scalloped-lace-festive-suit', sku: 'MKB-FW-302', category_id: 9, price: 32500, sale_price: null, stock: 15, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Lustrous Floral Self-Jacquard Silk with Tonal Guipure Lace & Embroidered Dupatta', color: 'Peacock Teal',
        short_description: 'Jewel-toned peacock teal self-jacquard silk 3-piece adorned with tonal guipure lace neckline & scalloped daman, covered sleeve buttons, straight trouser & embroidered dupatta.',
        description: 'Effortless festive poise in luminous peacock teal floral jacquard silk, elevated with intricate tonal lace applique on the neckline, sleeves, and scalloped hemline, finished with a coordinated lace-cornered dupatta and tailored silk trouser.',
        main_image: 'uploads/products/mkb-festive-teal-2.jpg', gallery_images: ['uploads/products/mkb-festive-teal-2.jpg', 'uploads/products/mkb-festive-teal-1.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Peacock Teal Jacquard & Scalloped Lace Festive Suit', 'Lustrous Floral Self-Jacquard Silk with Tonal Guipure Lace & Embroidered Dupatta', 'Peacock Teal'),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 19, title: 'Royal Plum Jacquard Silk & Lace Festive Suit', slug: 'royal-plum-jacquard-silk-lace-festive-suit', sku: 'MKB-FW-303', category_id: 9, price: 33500, sale_price: null, stock: 14, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Rich Royal Plum Self-Jacquard Silk with Tonal Lace & Floral Embroidered Chiffon Dupatta', color: 'Royal Plum Aubergine',
        short_description: 'Regal deep plum floral self-jacquard silk 3-piece featuring ornate tonal lace neckline & scalloped border daman, matching jacquard trouser & floral embroidered chiffon dupatta.',
        description: 'Tailored for evening celebrations and festive gatherings in sumptuous royal plum silk jacquard, detailed with rich tonal lace applique along the neckline and hem, covered cuff buttons, matching straight jacquard trousers, and a delicate floral-embroidered chiffon dupatta.',
        main_image: 'uploads/products/mkb-festive-plum-1.jpg', gallery_images: ['uploads/products/mkb-festive-plum-1.jpg', 'uploads/products/mkb-festive-plum-2.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Royal Plum Jacquard Silk & Lace Festive Suit', 'Rich Royal Plum Self-Jacquard Silk with Tonal Lace & Floral Embroidered Chiffon Dupatta', 'Royal Plum Aubergine'),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 20, title: 'Crimson Silk Noir Crystal Festive Suit', slug: 'crimson-silk-noir-crystal-festive-suit', sku: 'MKB-FW-304', category_id: 9, price: 34500, sale_price: null, stock: 13, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Crimson Raw Silk with Hand-Worked Noir Crystal Appliqués & Pintuck Palazzo', color: 'Deep Crimson & Noir',
        short_description: 'Statement crimson raw silk festive 3-piece embellished with dimensional jet-black beaded floral motifs, tie-keyhole neckline, pintuck wide-leg trouser & beaded crimson dupatta.',
        description: 'Bold modern luxury in lustrous crimson red raw silk, highlighted with hand-embellished jet-black crystal floral appliqués across the shirt and sleeves, paired with tailored pintuck wide-leg trousers and a black-beaded crimson silk dupatta.',
        main_image: 'uploads/products/mkb-festive-crimson-1.jpg', gallery_images: ['uploads/products/mkb-festive-crimson-1.jpg', 'uploads/products/mkb-festive-crimson-2.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Crimson Silk Noir Crystal Festive Suit', 'Pure Crimson Raw Silk with Hand-Worked Noir Crystal Appliqués & Pintuck Palazzo', 'Deep Crimson & Noir'),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 21, title: 'Olive Sage Net Open-Front Gown with Crimson Velvet Dupatta', slug: 'olive-sage-net-open-front-gown-crimson-velvet-dupatta', sku: 'MKB-FW-305', category_id: 9, price: 49500, sale_price: null, stock: 10, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Embroidered Olive Net Open Gown, Jamawar Inner & Crimson Velvet-Bordered Net Dupatta', color: 'Olive Sage & Crimson',
        short_description: 'Heirloom olive sage net open-front festive gown richly worked with blush-gold floral dabka & resham embroidery, brocade inner & crimson velvet-edged dupatta.',
        description: 'An unforgettable Pakistani festive wear statement by StyleStudioByMKB: a floor-length olive sage net open-front gown adorned with intricate floral resham, pearl, and zardozi work along the bodice, centre slit, and hemline, layered over a woven jamawar inner and completed with a crimson velvet-trimmed embroidered net dupatta.',
        main_image: 'uploads/products/mkb-festive-olive-gown-1.jpg', gallery_images: ['uploads/products/mkb-festive-olive-gown-1.jpg', 'uploads/products/mkb-festive-olive-gown-2.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Olive Sage Net Open-Front Gown with Crimson Velvet Dupatta', 'Embroidered Olive Net Open Gown, Jamawar Inner & Crimson Velvet-Bordered Net Dupatta', 'Olive Sage & Crimson', true),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 22, title: 'Deep Emerald Velvet Zardozi Couture Kaftan', slug: 'deep-emerald-velvet-zardozi-couture-kaftan', sku: 'MKB-KF-401', category_id: 5, price: 45000, sale_price: null, stock: 12, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Deep Emerald Micro Silk Velvet with Antique Gold & Pearl Zardozi', color: 'Deep Emerald Green',
        short_description: 'Sumptuous deep emerald green silk velvet couture kaftan-cut ensemble accented with antique gold zardozi embroidery along the neckline, sleeves, cuffs, and side slits.',
        description: 'Classic luxury kaftan glamour crafted by StyleStudioByMKB artisans in plush deep emerald green micro silk velvet. Hand-embellished with antique gold and ivory zardozi along the V-neckline, flowing sleeves, and side slits, paired with matching velvet trousers and a tonal emerald chiffon dupatta. Available in S–XXL and custom inch sizing with worldwide shipping.',
        main_image: 'uploads/products/mkb-festive-emerald-velvet-1.jpg', gallery_images: ['uploads/products/mkb-festive-emerald-velvet-1.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Deep Emerald Velvet Zardozi Couture Kaftan', 'Pure Deep Emerald Micro Silk Velvet with Antique Gold & Pearl Zardozi', 'Deep Emerald Green'),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 23, title: 'Midnight Ink Silk Front-Slit Zardozi Festive Suit', slug: 'midnight-ink-silk-front-slit-zardozi-festive-suit', sku: 'MKB-FW-307', category_id: 9, price: 64000, sale_price: null, stock: 11, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Midnight Ink Raw Silk with Bronze-Gold Zardozi & Copper-Trimmed Dupatta', color: 'Midnight Ink & Antique Gold',
        short_description: 'Regal midnight ink blue panelled front-slit silk kameez hand-worked with copper-gold zardozi along the V-neckline, vertical panels & hem, paired with straight trouser and bronze-bordered dupatta.',
        description: 'Refined evening glamour in deep midnight ink pure silk, featuring elongated vertical zardozi panels, hand-embellished cuffs, and an ornate front-slit hemline that creates a flattering tall silhouette. Finished with matching straight silk trousers and a midnight dupatta edged in warm bronze silk.',
        main_image: 'uploads/products/mkb-festive-midnight-slit-2.jpg', gallery_images: ['uploads/products/mkb-festive-midnight-slit-2.jpg', 'uploads/products/mkb-festive-midnight-slit-1.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Midnight Ink Silk Front-Slit Zardozi Festive Suit', 'Pure Midnight Ink Raw Silk with Bronze-Gold Zardozi & Copper-Trimmed Dupatta', 'Midnight Ink & Antique Gold'),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 24, title: 'Royal Aubergine Silk Peshwas with Embroidered Velvet Shawl', slug: 'royal-aubergine-silk-peshwas-embroidered-velvet-shawl', sku: 'MKB-FW-308', category_id: 9, price: 52500, sale_price: null, stock: 8, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Aubergine Raw Silk Flared Peshwas with Hand-Worked Micro Velvet Shawl', color: 'Royal Aubergine Plum',
        short_description: 'Opulent floor-length aubergine raw silk flared peshwas with covered button bodice and pearl neckline, paired with a rich plum velvet shawl featuring heavy silver-gold zardozi pallus.',
        description: 'Designed for winter weddings and formal evening receptions, this StyleStudioByMKB masterpiece pairs a gracefully flared royal aubergine raw silk peshwas with a statement deep-plum velvet shawl richly embroidered with metallic floral borders and scattered pearl spray.',
        main_image: 'uploads/products/mkb-festive-aubergine-peshwas-1.jpg', gallery_images: ['uploads/products/mkb-festive-aubergine-peshwas-1.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Royal Aubergine Silk Peshwas with Embroidered Velvet Shawl', 'Pure Aubergine Raw Silk Flared Peshwas with Hand-Worked Micro Velvet Shawl', 'Royal Aubergine Plum', true),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 25, title: 'Dusty Mauve Blush Silk Silver Crystal Festive Suit', slug: 'dusty-mauve-blush-silk-silver-crystal-festive-suit', sku: 'MKB-FW-309', category_id: 9, price: 39500, sale_price: null, stock: 12, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Dusty Blush Raw Silk with Hand-Worked Silver Crystal & Cutdana Embroidery', color: 'Dusty Mauve Blush',
        short_description: 'Ethereal dusty mauve-blush pure silk 3-piece festive suit embellished with shimmering silver crystal & pearl embroidery across the neckline, scalloped daman & coordinated silk dupatta.',
        description: 'Soft, luminous, and effortlessly chic—tailored in fluid dusty mauve-blush raw silk adorned with hand-stitched silver crystal, nakshi, and sequence medallions across the neckline and wide embellished hemline, paired with a silver-trimmed matching dupatta and straight silk trousers.',
        main_image: 'uploads/products/mkb-festive-dusty-mauve-1.jpg', gallery_images: ['uploads/products/mkb-festive-dusty-mauve-1.jpg', 'uploads/products/mkb-festive-dusty-mauve-2.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Dusty Mauve Blush Silk Silver Crystal Festive Suit', 'Pure Dusty Blush Raw Silk with Hand-Worked Silver Crystal & Cutdana Embroidery', 'Dusty Mauve Blush'),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 26, title: 'Peach Silk Ivory Resham Suit with Sage Organza Dupatta', slug: 'peach-silk-ivory-resham-suit-sage-organza-dupatta', sku: 'MKB-FW-310', category_id: 9, price: 34500, sale_price: null, stock: 14, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Soft Peach Pure Silk with Ivory Botanical Resham & Contrast Sage Organza Dupatta', color: 'Soft Peach & Pistachio Sage',
        short_description: 'Fresh daytime festive peach silk 3-piece featuring lush ivory botanical resham embroidery on the neckline, sage-bordered cuffs & daman, and a sheer pistachio-sage organza dupatta.',
        description: 'Perfect for daytime nikahs, Eid lunches, and spring festive events—crafted in soft peach pure silk with crisp ivory floral resham threadwork along the V-neckline, contrast sage-green embroidered hem and cuffs, and a delicate scalloped pistachio organza dupatta.',
        main_image: 'uploads/products/mkb-festive-peach-sage-1.jpg', gallery_images: ['uploads/products/mkb-festive-peach-sage-1.jpg', 'uploads/products/mkb-festive-peach-sage-2.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Peach Silk Ivory Resham Suit with Sage Organza Dupatta', 'Soft Peach Pure Silk with Ivory Botanical Resham & Contrast Sage Organza Dupatta', 'Soft Peach & Pistachio Sage'),
        is_best_seller: false, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 27, title: 'Warm Taupe Chiffon Jet-Black Cutdana Festive Suit', slug: 'warm-taupe-chiffon-jet-black-cutdana-festive-suit', sku: 'MKB-FW-311', category_id: 9, price: 35500, sale_price: null, stock: 13, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Crinkle Chiffon with Hand-Worked Jet-Black Crystal Cutdana & Fringe Cuffs', color: 'Warm Taupe & Jet Black',
        short_description: 'Contemporary warm taupe-mocha pure chiffon 3-piece adorned with dramatic cascading jet-black crystal cutdana botanical motifs, beaded neckline & matching chiffon dupatta.',
        description: 'Modern editorial elegance in warm taupe-sand pure chiffon, showcasing sculptural hand-sewn jet-black glass bead and cutdana floral branches flowing down the front, accented with delicate black beaded neckline trim, fringed cuffs, and a black-edged taupe chiffon dupatta.',
        main_image: 'uploads/products/mkb-festive-taupe-black-1.jpg', gallery_images: ['uploads/products/mkb-festive-taupe-black-1.jpg', 'uploads/products/mkb-festive-taupe-black-2.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Warm Taupe Chiffon Jet-Black Cutdana Festive Suit', 'Pure Crinkle Chiffon with Hand-Worked Jet-Black Crystal Cutdana & Fringe Cuffs', 'Warm Taupe & Jet Black'),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 28, title: 'Royal Navy Chiffon Silver Starburst & Jeweled Placket Suit', slug: 'royal-navy-chiffon-silver-starburst-jeweled-placket-suit', sku: 'MKB-FW-312', category_id: 9, price: 36500, sale_price: null, stock: 12, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Royal Navy Chiffon with Silver Pearl Starburst Embroidery & Crystal Buttons', color: 'Royal Navy & Silver',
        short_description: 'Graceful royal navy blue pure chiffon 3-piece accented with five oversized crystal statement placket buttons, radiant silver pearl starburst hem embroidery & silver-edged chiffon dupatta.',
        description: 'Effortless evening glamour in fluid royal navy chiffon featuring a sheer V-collar placket lined with five sparkling crystal statement buttons, hand-worked silver pearl and sequence starburst motifs along the scalloped hemline, and a silver-finished flowing chiffon dupatta.',
        main_image: 'uploads/products/mkb-festive-navy-starburst-1.jpg', gallery_images: ['uploads/products/mkb-festive-navy-starburst-1.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Royal Navy Chiffon Silver Starburst & Jeweled Placket Suit', 'Pure Royal Navy Chiffon with Silver Pearl Starburst Embroidery & Crystal Buttons', 'Royal Navy & Silver'),
        is_best_seller: false, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 29, title: 'Blush Pink & Ivory Ombré Sequin Gharara Festive Suit', slug: 'blush-pink-ivory-ombre-sequin-gharara-festive-suit', sku: 'MKB-FW-313', category_id: 9, price: 34000, sale_price: null, stock: 11, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Embroidered Sequin Net Shirt with Hand-Dyed Blush-to-Ivory Ombré Flared Gharara', color: 'Blush Rose Pink & Ivory',
        short_description: 'Playful festive blush pink all-over sequin & gold-jaal short shirt paired with a luminous blush-to-ivory ombré flared gharara and matching ombré dupatta.',
        description: 'Made for dholkis, sangeets, and joyful wedding evenings: a shimmering rose-blush embroidered shirt with delicate pearl-tassel hem paired with a dreamy hand-dyed blush-to-cream ombré wide-leg gharara finished in champagne silk edging.',
        main_image: 'uploads/products/mkb-festive-pink-gharara-1.jpg', gallery_images: ['uploads/products/mkb-festive-pink-gharara-1.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Blush Pink & Ivory Ombré Sequin Gharara Festive Suit', 'Embroidered Sequin Net Shirt with Hand-Dyed Blush-to-Ivory Ombré Flared Gharara', 'Blush Rose Pink & Ivory'),
        is_best_seller: false, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 30, title: 'Ivory Pearl Silk Multi-Hued Botanical Festive Suit', slug: 'ivory-pearl-silk-multi-hued-botanical-festive-suit', sku: 'MKB-FW-314', category_id: 9, price: 35000, sale_price: null, stock: 14, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Ivory Pearl Silk with Pastel Botanical Resham Embroidery & Cutwork Culottes', color: 'Ivory Pearl & Pastel Multi',
        short_description: 'Luminous ivory pearl silk festive kurta delicately embroidered with pastel floral & botanical resham vines along the neckline and panels, paired with scalloped cutwork wide trousers.',
        description: 'Crisp, timeless luxury in luminous ivory pearl silk—adorned with fine multi-hued pastel floral resham embroidery cascading down the neckline, shoulders, and side panels, finished with airy scalloped cutwork trousers and a matching organza dupatta.',
        main_image: 'uploads/products/mkb-festive-ivory-pearl-1.jpg', gallery_images: ['uploads/products/mkb-festive-ivory-pearl-1.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Ivory Pearl Silk Multi-Hued Botanical Festive Suit', 'Pure Ivory Pearl Silk with Pastel Botanical Resham Embroidery & Cutwork Culottes', 'Ivory Pearl & Pastel Multi'),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 31, title: 'Slate Charcoal Raw Silk Cutwork Lace Casual Suit', slug: 'slate-charcoal-raw-silk-cutwork-lace-casual-suit', sku: 'MKB-CS-301', category_id: 4, price: 18000, sale_price: null, stock: 18, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Lustrous Slate Charcoal Pure Silk with Tonal French Cutwork Lace Cuffs & Trouser Hem', color: 'Slate Charcoal Grey',
        short_description: 'Effortlessly chic slate charcoal silk 2-piece casual suit with notched mandarin neckline, tonal floral lace flared cuffs & wide-leg matching trouser.',
        description: 'Designed by StyleStudioByMKB for elevated everyday wear, dinners, and daytime gatherings—crafted in lustrous slate charcoal silk featuring a tailored notched collar placket, delicate tonal floral lace borders on the bell sleeves, and matching wide-leg trousers finished with scalloped cutwork hems. Available in S–XXL or bespoke custom inches with worldwide shipping.',
        main_image: 'uploads/products/mkb-casual-slate-silk.jpg', gallery_images: ['uploads/products/mkb-casual-slate-silk.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Slate Charcoal Raw Silk Cutwork Lace Casual Suit', 'Lustrous Slate Charcoal Pure Silk with Tonal French Cutwork Lace Cuffs & Trouser Hem', 'Slate Charcoal Grey'),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 32, title: 'Antique Gold Jamawar Saree with Pearl-Edged Velvet Blouse', slug: 'antique-gold-jamawar-saree-pearl-velvet-blouse', sku: 'MKB-SR-501', category_id: 6, price: 42000, sale_price: null, stock: 10, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Hand-Woven Antique Gold Botanical Jamawar Silk Saree with Pearl-Trimmed Pure Velvet Blouse & Matching Potli', color: 'Antique Gold & Jet Black Velvet',
        short_description: 'Regal antique gold woven jamawar luxury saree paired with a square-neck pearl-beaded black velvet blouse and matching gold potli bag.',
        description: 'An opulent Made-to-Order statement saree by StyleStudioByMKB pairing a six-yard antique gold self-woven floral jamawar silk drape with a tailored black micro silk velvet square-neck blouse finished in luminous hand-stitched pearl borders and a coordinating jamawar potli. Available in standard S–XXL blouse sizing or bespoke custom measurements with worldwide shipping.',
        main_image: 'uploads/products/mkb-saree-gold-velvet.jpg', gallery_images: ['uploads/products/mkb-saree-gold-velvet.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Antique Gold Jamawar Saree with Pearl-Edged Velvet Blouse', 'Hand-Woven Antique Gold Botanical Jamawar Silk Saree with Pearl-Trimmed Pure Velvet Blouse & Matching Potli', 'Antique Gold & Jet Black Velvet', true),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active'
      },
      {
        id: 33, title: 'Mint Pistachio Floral Resham & Sequin Embroidered Saree', slug: 'mint-pistachio-floral-resham-sequin-saree', sku: 'MKB-SR-502', category_id: 6, price: 42000, sale_price: null, stock: 10, sizes: 'Small,Medium,Large,XL,XXL',
        fabric: 'Pure Mint Pistachio Chiffon-Net with All-Over Tonal Botanical Resham & Light-Catching Sequin Jaal Embroidery', color: 'Mint Pistachio Green',
        short_description: 'Ethereal mint pistachio hand-embroidered designer saree featuring all-over botanical resham jaal, scalloped pallu borders & tailored full-sleeve blouse.',
        description: 'Timeless Pakistani luxury saree artistry crafted to order by StyleStudioByMKB in fresh mint pistachio chiffon-net, richly embellished edge-to-edge with intricate tonal botanical resham threadwork and micro-sequin shimmer. Paired with a coordinated hand-embroidered full-sleeve blouse and finished scalloped fall, tailored to S–XXL or your custom inches and shipped worldwide.',
        main_image: 'uploads/products/mkb-saree-mint-emerald.jpg', gallery_images: ['uploads/products/mkb-saree-mint-emerald.jpg'], video_url: '',
        faqs: buildFestiveFaqs('Mint Pistachio Floral Resham & Sequin Embroidered Saree', 'Pure Mint Pistachio Chiffon-Net with All-Over Tonal Botanical Resham & Light-Catching Sequin Jaal Embroidery', 'Mint Pistachio Green', true),
        is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active'
      }
    ],
    orders: [
      {
        id: 1,
        order_number: 'MKB-1001',
        customer_name: 'Ayesha Tariq',
        customer_email: 'ayesha.tariq@example.com',
        customer_phone: '0300-8451290',
        customer_address: 'House 42-B, Phase 5, DHA',
        customer_city: 'Lahore',
        customer_postal: '54792',
        payment_method: 'Cash on Delivery (COD)',
        subtotal: 79000,
        shipping_fee: 0,
        total_amount: 79000,
        order_status: 'Processing',
        payment_status: 'Unpaid',
        customer_notes: 'Please deliver before Friday evening.',
        admin_notes: '',
        created_at: now,
        items: [
          { product_id: 5, product_title: 'Lilac Mauve Tissue Silk Embroidered Formal', product_sku: 'MKB-FM-201', product_image: 'uploads/products/mkb-formal-lilac-1.jpg', size: 'Medium', custom_measurements: '', price: 42500, quantity: 1, line_total: 42500 },
          { product_id: 17, product_title: 'Midnight Navy Velvet Cutwork Festive Suit', product_sku: 'MKB-FW-301', product_image: 'uploads/products/mkb-festive-navy-1.jpg', size: 'Small', custom_measurements: '', price: 36500, quantity: 1, line_total: 36500 }
        ]
      }
    ],
    custom_orders: [
      {
        id: 1,
        reference_number: 'MKB-CUST-1001',
        product_id: 7,
        product_title: 'Crimson Red Flared Anarkali Peshwas Formal',
        category_name: 'Formals (Made to Order)',
        customer_name: 'Hira Salman',
        customer_email: 'hira.salman@example.com',
        customer_phone: '+92 325 4724620',
        customer_city: 'Lahore',
        customer_address: 'Phase 5, DHA',
        base_size: 'Medium',
        shoulder: '15', arm_hole: '10', chest: '20.5', waist: '19', sleeves: '21', hip: '23', daman: '25', shirt_length: '46',
        belt_lastic: '24', fly: '14', thigh: '12', bottom: '6.5', trouser_length: '39.5', lastic_style: 'Half',
        fabric_preference: 'Pure Crimson Silk Blend',
        color_preference: 'Deep Crimson with Antique Gold Gota',
        event_date: '2027-01-15',
        budget_range: 'PKR 30,000 - 60,000',
        customization_notes: 'Full fitted sleeves and wide gota dupatta.',
        reference_image: 'uploads/products/mkb-formal-crimson-1.jpg',
        quoted_price: 48500,
        status: 'In Stitching',
        admin_notes: 'Confirmed via WhatsApp.',
        created_at: now
      }
    ],
    reviews: [
      { id: 1, product_id: 5, reviewer_name: 'Hina Jawad', reviewer_city: 'Lahore', rating: 5, review_title: 'Dreamy lilac tissue silk!', review_text: 'The floral embroidery and scalloped organza daman look even more luxurious in person. Everyone asked where my formal was from!', created_at: now },
      { id: 2, product_id: 6, reviewer_name: 'Noor Fatima', reviewer_city: 'Rawalpindi', rating: 5, review_title: 'Stunning champagne-navy ombré', review_text: 'Used the official size chart for Medium and the zardozi neckline & ombré dye came out flawless.', created_at: now },
      { id: 3, product_id: 17, reviewer_name: 'Maham Siddiqui', reviewer_city: 'Lahore', rating: 5, review_title: 'Rich velvet cutwork!', review_text: 'The midnight navy velvet is plush and the cutwork border looks truly designer. Fast worldwide shipping too.', created_at: now },
      { id: 4, product_id: 23, reviewer_name: 'Sana Farooq', reviewer_city: 'Islamabad', rating: 5, review_title: 'Regal zardozi finish', review_text: 'The front-slit silhouette and bronze-gold zardozi are spotless. Custom tailoring fit me like a dream.', created_at: now }
    ],
    subscribers: []
  };
}

let cached = null;

function loadStore() {
  if (cached) return cached;
  try {
    if (!fs.existsSync(DATA_DIR)) fs.mkdirSync(DATA_DIR, { recursive: true });
    if (fs.existsSync(DATA_FILE)) {
      cached = JSON.parse(fs.readFileSync(DATA_FILE, 'utf8'));
      const curVer = cached.catalog_version || 1;
      if (curVer < CATALOG_VERSION) {
        const fresh = createInitialData();
        // NEVER overwrite existing products, images, or user edits — only seed if empty and backfill missing fields
        if (!Array.isArray(cached.products) || cached.products.length === 0) {
          cached.products = fresh.products;
        }
        if (!Array.isArray(cached.categories) || cached.categories.length === 0) {
          cached.categories = fresh.categories;
        } else {
          const freshCatMap = new Map(fresh.categories.map(c => [c.slug, c]));
          cached.categories = cached.categories.map(c => {
            const def = freshCatMap.get(c.slug);
            return {
              ...c,
              button_text: c.button_text || (def && def.button_text) || 'Shop Now',
              show_on_home: c.show_on_home === undefined ? true : c.show_on_home,
              is_featured: c.is_featured === undefined ? Boolean(def && def.is_featured) : c.is_featured
            };
          });
          fresh.categories.forEach(fc => {
            if (!cached.categories.some(c => c.slug === fc.slug)) cached.categories.push(fc);
          });
        }
        cached.settings = cached.settings || {};
        ['cat_section_eyebrow', 'cat_section_title', 'cat_section_subtitle', 'cat_section_layout', 'cat_hide_empty', 'cat_featured_only'].forEach(k => {
          if (cached.settings[k] === undefined) cached.settings[k] = fresh.settings[k];
        });
        cached.catalog_version = CATALOG_VERSION;
        saveStore();
      }
      return cached;
    }
  } catch (e) {}
  cached = createInitialData();
  saveStore();
  return cached;
}

function saveStore() {
  if (!cached) return;
  try {
    if (!fs.existsSync(DATA_DIR)) fs.mkdirSync(DATA_DIR, { recursive: true });
    fs.writeFileSync(DATA_FILE, JSON.stringify(cached, null, 2), 'utf8');
  } catch (e) {
    console.error('Save warning:', e.message);
  }
}

function getEffectivePrice(p) {
  if (p.is_sale && p.sale_price && Number(p.sale_price) > 0 && Number(p.sale_price) < Number(p.price)) {
    return Number(p.sale_price);
  }
  return Number(p.price || 0);
}

function formatPrice(amount, store) {
  const sym = (store || loadStore()).settings.currency_symbol || '₨';
  return sym + Number(amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function getCategoriesWithCounts(store) {
  const s = store || loadStore();
  return [...s.categories]
    .sort((a, b) => (a.sort_order || 0) - (b.sort_order || 0) || a.id - b.id)
    .map(c => ({
      ...c,
      product_count: c.slug === 'new-arrivals'
        ? s.products.filter(p => p.status === 'active' && (p.category_id === c.id || p.is_new_arrival)).length
        : s.products.filter(p => p.status === 'active' && p.category_id === c.id).length
    }));
}

function getHomeCategories(store) {
  const s = store || loadStore();
  const featuredOnly = String(s.settings.cat_featured_only || '0') === '1';
  const hideEmpty = String(s.settings.cat_hide_empty || '0') === '1';
  return getCategoriesWithCounts(s).filter(c => {
    if (c.show_on_home === false) return false;
    if (featuredOnly && !c.is_featured) return false;
    if (hideEmpty && c.product_count === 0) return false;
    return true;
  });
}

function nextId(list) {
  return list.reduce((max, item) => Math.max(max, Number(item.id) || 0), 0) + 1;
}

function sanitizeLocalAssetPath(rawPath) {
  const clean = String(rawPath || '').replace(/\\/g, '/').split('?')[0].trim().replace(/^\/+/, '');
  if (!clean || clean.includes('..') || clean.includes('\0')) return null;
  if (!/^(uploads\/[a-z0-9_-]+\/|assets\/images\/)/i.test(clean)) return null;
  if (!/\.(jpg|jpeg|png|webp|gif)$/i.test(clean)) return null;
  try {
    const resolved = path.resolve(ROOT_DIR, clean);
    const uploadsRoot = path.resolve(ROOT_DIR, 'uploads');
    const assetsRoot = path.resolve(ROOT_DIR, 'assets', 'images');
    if (!resolved.startsWith(uploadsRoot + path.sep) && !resolved.startsWith(assetsRoot + path.sep)) return null;
    if (fs.statSync(resolved).isFile()) return clean;
  } catch (e) {}
  return null;
}

function sanitizeVideoUrl(rawUrl) {
  const u = String(rawUrl || '').trim();
  if (!u) return '';
  if (/^https?:\/\//i.test(u)) return u;
  const clean = u.replace(/\\/g, '/').replace(/^\/+/, '');
  if (!clean.includes('..') && /^uploads\/videos\/[a-z0-9._-]+\.(mp4|webm|mov|m4v|ogg)$/i.test(clean)) return clean;
  return '';
}

function getWebsiteMediaLibrary() {
  const folders = [
    ['products', 'Products'],
    ['banners', 'Banners'],
    ['categories', 'Categories'],
    ['custom-orders', 'Custom Orders']
  ];
  const items = [];
  for (const [folder, label] of folders) {
    const dir = path.join(ROOT_DIR, 'uploads', folder);
    if (!fs.existsSync(dir)) continue;
    let names = [];
    try { names = fs.readdirSync(dir); } catch (e) { continue; }
    for (const name of names) {
      if (!name || name.startsWith('.')) continue;
      if (!/\.(jpg|jpeg|png|webp|gif)$/i.test(name)) continue;
      const full = path.join(dir, name);
      try {
        const st = fs.statSync(full);
        if (!st.isFile()) continue;
        const rel = `uploads/${folder}/${name}`;
        const mtimeSec = Math.floor((st.mtimeMs || 0) / 1000);
        items.push({ path: rel, url: '/' + rel + (mtimeSec > 0 ? `?v=${mtimeSec}` : ''), name, folder, label, mtime: st.mtimeMs || 0 });
      } catch (e) {}
    }
  }
  items.sort((a, b) => b.mtime - a.mtime);
  return items;
}

module.exports = {
  loadStore,
  saveStore,
  hashPassword,
  slugify,
  normalizeWaPhone,
  getEffectivePrice,
  formatPrice,
  getCategoriesWithCounts,
  getHomeCategories,
  sanitizeLocalAssetPath,
  sanitizeVideoUrl,
  getWebsiteMediaLibrary,
  nextId
};
