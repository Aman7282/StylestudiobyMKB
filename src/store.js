const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

const DATA_DIR = path.join(__dirname, '..', 'data');
const DATA_FILE = path.join(DATA_DIR, 'store.json');

function hashPassword(password) {
  const salt = 'mkb_atelier_2026_salt';
  return crypto.scryptSync(String(password), salt, 32).toString('hex');
}

function slugify(text) {
  return (String(text || '').toLowerCase().trim()
    .replace(/[^a-z0-9\s-]/g, '')
    .replace(/[\s-]+/g, '-')
    .replace(/^-+|-+$/g, '')) || ('item-' + Date.now());
}

function normalizeWaPhone(phone) {
  const digits = String(phone || '').replace(/\D/g, '');
  if (digits.startsWith('0') && digits.length === 11) return '92' + digits.slice(1);
  return digits || '923254724620';
}

function createInitialData() {
  const now = new Date().toISOString();
  return {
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
      hero_subtitle: 'Discover signature Ready-to-Ship Pret, festive Made-to-Order Formals, Regal Bridal Couture, Kaftans, Sarees & bespoke tailoring by StyleStudioByMKB.',
      hero_banner: 'uploads/banners/mkb-hero.jpg',
      story_title: 'Handcrafted Silhouettes. Tailored To Your Exact Fit.',
      story_subtitle: 'From vibrant festive ghararas and jewel-toned velvets to fluid kaftans and sarees, every StyleStudioByMKB piece is stitched with love and available in custom measurements.',
      story_image: 'uploads/products/mkb-magenta-gharara.jpg',
      shipping_fee: '0',
      announcement_text: 'WORLDWIDE SHIPPING AVAILABLE • CUSTOM TAILORING & WHATSAPP ASSISTANCE: +92 325 4724620'
    },
    categories: [
      { id: 1, name: 'New Arrivals', slug: 'new-arrivals', subtitle: "Fresh Atelier Drops You'll Love", button_text: 'Shop New Arrivals', image: 'uploads/products/mkb-magenta-gharara.jpg', is_featured: true, is_made_to_order: false, sort_order: 1 },
      { id: 2, name: 'Ready to Ship (Pret)', slug: 'ready-to-ship-pret', subtitle: 'Instant Luxury Pret Silhouettes', button_text: 'Explore Pret', image: 'uploads/products/mkb-teal-pret.jpg', is_featured: true, is_made_to_order: false, sort_order: 2 },
      { id: 9, name: 'Festive Wear', slug: 'festive-wear', subtitle: 'Signature Velvet, Jacquard & Embellished Festive Ensembles', button_text: 'Shop Festive Wear', image: 'uploads/products/mkb-festive-navy-1.jpg', is_featured: true, is_made_to_order: false, sort_order: 3 },
      { id: 3, name: 'Formals (Made to Order)', slug: 'formals-made-to-order', subtitle: 'Hand-Embellished Luxury Formals Crafted to Order', button_text: 'Order Formals', image: 'uploads/products/mkb-formal-lilac-1.jpg', is_featured: false, is_made_to_order: true, sort_order: 4 },
      { id: 4, name: 'Casuals', slug: 'casuals', subtitle: 'Refined Everyday Elegance', button_text: 'Shop Casuals', image: 'uploads/products/mkb-black-resham.jpg', is_featured: false, is_made_to_order: false, sort_order: 5 },
      { id: 5, name: 'Kaftans', slug: 'kaftans', subtitle: 'Effortless Draped Couture Kaftans', button_text: 'Explore Kaftans', image: 'uploads/products/mkb-champagne-kaftan.jpg', is_featured: false, is_made_to_order: false, sort_order: 6 },
      { id: 6, name: 'Sarees', slug: 'sarees', subtitle: 'Signature Hand-Worked Drapes', button_text: 'Explore Sarees', image: 'uploads/products/mkb-black-saree.jpg', is_featured: false, is_made_to_order: true, sort_order: 7 },
      { id: 7, name: 'Bridal Couture (Made to Order)', slug: 'bridal-couture-made-to-order', subtitle: 'Heirloom Bespoke Bridal Masterpieces', button_text: 'Explore Bridal', image: 'uploads/products/mkb-crimson-velvet.jpg', is_featured: false, is_made_to_order: true, sort_order: 8 },
      { id: 8, name: 'Replicas', slug: 'replicas', subtitle: 'Master-Crafted Designer Inspired Edits', button_text: 'Shop Replicas', image: 'uploads/products/mkb-charcoal-chiffon.jpg', is_featured: false, is_made_to_order: false, sort_order: 9 }
    ],
    products: [
      { id: 1, title: 'Rani Magenta Handwork Gharara', slug: 'rani-magenta-handwork-gharara', sku: 'MKB-NA-001', category_id: 1, price: 38500, sale_price: null, stock: 12, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Pure Tissue Silk & Hand-Embellished Organza Dupatta', color: 'Rani Magenta', short_description: 'Statement vibrant rani magenta ensemble adorned with delicate gold gota, mukesh motifs, and scalloped organza dupatta.', description: 'A show-stopping StyleStudioByMKB signature in deep festive rani pink, finished with intricate neckline handwork, bordered hemline, and flared gharara silhouette. Available in S–XXL and bespoke custom sizing.', main_image: 'uploads/products/mkb-magenta-gharara.jpg', gallery_images: ['uploads/products/mkb-magenta-gharara.jpg', 'uploads/products/mkb-rani-pink.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 2, title: 'Rani Pink Gota & Kiran Festive Suit', slug: 'rani-pink-gota-kiran-festive-suit', sku: 'MKB-NA-002', category_id: 1, price: 24500, sale_price: null, stock: 16, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Pure Raw Silk with Antique Gold Gota & Kiran', color: 'Shocking Rani Pink', short_description: 'Vibrant rani pink raw silk shirt highlighted with layered antique gold gota patti sleeves and kiran lace borders.', description: 'Radiant, bold, and effortlessly festive—crafted in lustrous rani pink silk with signature gold gota bands on the sleeves and dupatta edging.', main_image: 'uploads/products/mkb-rani-pink.jpg', gallery_images: ['uploads/products/mkb-rani-pink.jpg', 'uploads/products/mkb-magenta-gharara.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 3, title: 'Peacock Teal Ombré Lace Pret', slug: 'peacock-teal-ombre-lace-pret', sku: 'MKB-PR-101', category_id: 2, price: 22500, sale_price: null, stock: 18, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Pure Silk Blend with Tonal Appliqué Lace', color: 'Peacock Teal', short_description: 'Rich jewel-toned peacock teal ready-to-ship pret featuring delicate neckline embroidery and scalloped lace daman.', description: 'Part of our Ready to Ship (Pret) edit, tailored for instant glamour with soft tonal embroidery and refined organza trim.', main_image: 'uploads/products/mkb-teal-pret.jpg', gallery_images: ['uploads/products/mkb-teal-pret.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 4, title: 'Peach Rose Gold Tissue & Ivory Palazzo', slug: 'peach-rose-gold-tissue-palazzo', sku: 'MKB-PR-102', category_id: 2, price: 26000, sale_price: 22900, stock: 15, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Blush Peach Tissue Silk & Pure Raw Silk Palazzo', color: 'Blush Peach Gold', short_description: 'Luminous peach-gold short shirt with silver-gold pearl embroidery paired with fluid ivory raw silk wide-leg palazzo.', description: 'Feminine, luminous, and ready to wear for daytime dholkis, brunches, and festive soirées.', main_image: 'uploads/products/mkb-peach-tissue.jpg', gallery_images: ['uploads/products/mkb-peach-tissue.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: true, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 5, title: 'Lilac Mauve Tissue Silk Embroidered Formal', slug: 'lilac-mauve-tissue-silk-embroidered-formal', sku: 'MKB-FM-201', category_id: 3, price: 42500, sale_price: null, stock: 12, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Pure Lilac Tissue Silk with Floral Appliqué & Scalloped Organza Dupatta', color: 'Lilac Mauve', short_description: 'Lustrous lilac mauve tissue silk formal kameez adorned with sage-lavender floral embroidery, button placket, scalloped daman & matching dupatta.', description: 'A graceful Luxury Formal crafted to order by StyleStudioByMKB in shimmering lilac mauve tissue silk, finished with dimensional lavender-and-sage floral motifs, covered sleeve buttons, scalloped organza hem, and a coordinated scalloped dupatta. Available in standard S–XXL or custom inch tailoring with worldwide shipping.', main_image: 'uploads/products/mkb-formal-lilac-1.jpg', gallery_images: ['uploads/products/mkb-formal-lilac-1.jpg', 'uploads/products/mkb-formal-lilac-2.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 6, title: 'Champagne & Midnight Navy Ombré Zardozi Formal', slug: 'champagne-midnight-navy-ombre-zardozi-formal', sku: 'MKB-FM-202', category_id: 3, price: 46500, sale_price: null, stock: 10, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Hand-Dyed Ombré Pure Silk with Antique Gold Zardozi & Pearl Panel Trim', color: 'Champagne & Midnight Navy', short_description: 'Hand-dyed champagne to midnight navy ombré formal featuring antique gold zardozi neckline and cuffs, pearl panel piping, navy trouser & ombré dupatta.', description: 'One of StyleStudioByMKB’s signature Luxury Formals (Made to Order): a seamless champagne-beige to midnight-navy ombré panelled silhouette accented with hand-worked antique gold zardozi on the neckline and cuffs, delicate pearl-beaded panel borders, matching navy trouser, and an ombré chiffon dupatta. Stitched to S–XXL or your exact custom inches.', main_image: 'uploads/products/mkb-formal-ombre-1.jpg', gallery_images: ['uploads/products/mkb-formal-ombre-1.jpg', 'uploads/products/mkb-formal-ombre-2.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 7, title: 'Crimson Red Flared Anarkali Peshwas Formal', slug: 'crimson-red-flared-anarkali-peshwas-formal', sku: 'MKB-FM-203', category_id: 3, price: 48500, sale_price: null, stock: 9, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Pure Crimson Silk Blend with Gold Zardozi Cuffs & Antique Gota Dupatta', color: 'Deep Crimson Red', short_description: 'Regal floor-length crimson red flared Anarkali peshwas finished with antique gold zardozi embroidered cuffs and a wide gota-bordered dupatta.', description: 'Timeless festive grandeur tailored to order in sumptuous deep crimson red. Designed with a sweeping multi-panel Anarkali flare, hand-embellished gold zardozi sleeve cuffs, and a luminous crimson dupatta edged in antique gold gota lace. Ideal for weddings, receptions, and formal soirées worldwide.', main_image: 'uploads/products/mkb-formal-crimson-1.jpg', gallery_images: ['uploads/products/mkb-formal-crimson-1.jpg', 'uploads/products/mkb-formal-crimson-2.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 8, title: 'Ruby Magenta Raw Silk Scalloped Formal', slug: 'ruby-magenta-raw-silk-scalloped-formal', sku: 'MKB-FM-204', category_id: 3, price: 39500, sale_price: null, stock: 12, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Pure Ruby Magenta Raw Silk with Tonal Resham & Sequence Embroidery', color: 'Ruby Magenta', short_description: 'Luminous ruby magenta raw silk 3-piece formal featuring tonal hand-worked floral embroidery, scalloped neckline, sleeves & hem with matching dupatta.', description: 'Rich, feminine, and refined—crafted to order in lustrous ruby-magenta pure raw silk with intricate tonal resham and subtle sequence embroidery across the scalloped neckline, side chak borders, sleeve cuffs, and hemline. Completed with a matching raw silk trouser and tonal embroidered dupatta.', main_image: 'uploads/products/mkb-formal-magenta-1.jpg', gallery_images: ['uploads/products/mkb-formal-magenta-1.jpg', 'uploads/products/mkb-formal-magenta-2.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 9, title: 'Obsidian White Resham Embroidered Pret', slug: 'obsidian-white-resham-pret', sku: 'MKB-CS-301', category_id: 4, price: 14500, sale_price: null, stock: 22, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Premium Jet Black Cotton Silk with Ivory Threadwork', color: 'Jet Black & Ivory', short_description: 'Effortlessly chic black casual tunic featuring bold ivory botanical resham embroidery across the neckline and scattered floral bootis.', description: 'Breathable everyday boutique elegance tailored to our exact StyleStudioByMKB inch chart with comfortable half-elastic trousers.', main_image: 'uploads/products/mkb-black-resham.jpg', gallery_images: ['uploads/products/mkb-black-resham.jpg', 'uploads/products/mkb-noir-casual.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 10, title: 'Midnight Noir Pinstripe Cuff Casual', slug: 'midnight-noir-pinstripe-cuff-casual', sku: 'MKB-CS-302', category_id: 4, price: 13500, sale_price: 11900, stock: 20, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Soft Cambric Silk with Contrast Top-Stitch Cuffs', color: 'Midnight Black', short_description: 'Classic black everyday kurta accented with ivory keyhole neckline embroidery and modern pinstripe-stitched cuffs.', description: 'Smart, versatile, and tailored for effortless day-to-evening comfort.', main_image: 'uploads/products/mkb-noir-casual.jpg', gallery_images: ['uploads/products/mkb-noir-casual.jpg', 'uploads/products/mkb-black-resham.jpg'], faqs: [], is_best_seller: false, is_new_arrival: true, is_sale: true, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 11, title: 'Blush Champagne Cutwork Tassel Kaftan', slug: 'blush-champagne-cutwork-kaftan', sku: 'MKB-KF-401', category_id: 5, price: 29500, sale_price: null, stock: 14, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Blush Chantilly Cutwork Net with Beaded Bow & Fringe', color: 'Blush Champagne', short_description: 'Dreamy blush-champagne lace cutwork kaftan finished with a crystal-beaded neckline motif and delicate pearl tassel fringe.', description: 'Feminine, breezy, and effortlessly glamorous for evening dinners and resort festivities.', main_image: 'uploads/products/mkb-champagne-kaftan.jpg', gallery_images: ['uploads/products/mkb-champagne-kaftan.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 12, title: 'Espresso Mahogany Organza Lace Kaftan', slug: 'espresso-mahogany-organza-kaftan', sku: 'MKB-KF-402', category_id: 5, price: 27500, sale_price: 24500, stock: 12, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Pure Mahogany Silk Organza with Tonal Guipure Lace', color: 'Espresso Mahogany', short_description: 'Fluid deep mahogany organza kaftan silhouette accented with tonal floral lace cuffs and draped sleeves.', description: 'Rich, understated evening luxury with effortless movement and custom length options.', main_image: 'uploads/products/mkb-espresso-kaftan.jpg', gallery_images: ['uploads/products/mkb-espresso-kaftan.jpg'], faqs: [], is_best_seller: false, is_new_arrival: true, is_sale: true, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 13, title: 'Jet Black Satin Silk Beaded Saree', slug: 'jet-black-satin-silk-saree', sku: 'MKB-SR-501', category_id: 6, price: 36000, sale_price: null, stock: 9, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Pure Fluid Satin Silk with Hand-Beaded Scallop Edge', color: 'Jet Black', short_description: 'Ultra-fluid jet black satin silk saree finished with hand-sewn tonal black beadwork along the border and custom-fitted blouse.', description: 'Timeless cocktail glamour draped in liquid satin silk, stitched to your exact blouse measurements.', main_image: 'uploads/products/mkb-black-saree.jpg', gallery_images: ['uploads/products/mkb-black-saree.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 14, title: 'Crimson Velvet Noir Embellished Bridal', slug: 'crimson-velvet-noir-bridal', sku: 'MKB-BR-601', category_id: 7, price: 95000, sale_price: null, stock: 5, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Pure Crimson Silk Velvet with Hand-Worked Black Crystal Motifs', color: 'Deep Crimson Red', short_description: 'Dramatic crimson red silk velvet bridal & reception ensemble embellished with dimensional noir crystal floral appliqués and matching flared skirt.', description: 'A bold, unforgettable Made-to-Order StyleStudioByMKB bridal creation stitched to your exact measurements with bespoke consultation via WhatsApp.', main_image: 'uploads/products/mkb-crimson-velvet.jpg', gallery_images: ['uploads/products/mkb-crimson-velvet.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 15, title: 'Charcoal Noir Embroidered Chiffon Replica', slug: 'charcoal-noir-chiffon-replica', sku: 'MKB-RP-701', category_id: 8, price: 16500, sale_price: 14500, stock: 16, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Embroidered Crinkle Chiffon with Organza Cutwork Border', color: 'Charcoal Grey Noir', short_description: 'A+ master replica in slate charcoal chiffon featuring intricate floral threadwork, beaded V-neckline, and embroidered net dupatta.', description: 'Designer-inspired festive elegance stitched to StyleStudioByMKB boutique finishing standards with optional custom measurements.', main_image: 'uploads/products/mkb-charcoal-chiffon.jpg', gallery_images: ['uploads/products/mkb-charcoal-chiffon.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: true, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 16, title: 'Deep Emerald Silk & French Lace Formal', slug: 'deep-emerald-silk-french-lace-formal', sku: 'MKB-FM-205', category_id: 3, price: 44500, sale_price: null, stock: 11, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Pure Deep Emerald Silk with Hand-Beaded Neckline & Full Chantilly Lace Dupatta', color: 'Deep Emerald Teal', short_description: 'Regal deep emerald silk formal shirt accented with a hand-beaded crystal neckline motif, heavy floral lace daman & cuffs, silk trouser & scalloped lace dupatta.', description: 'Tailored to order by StyleStudioByMKB in luminous deep emerald-teal pure silk, elevated with delicate pearl-and-crystal neckline handwork, wide tonal French lace borders on the hemline and sleeves, straight silk trousers, and a full floral lace dupatta edged in silver-pearl trim.', main_image: 'uploads/products/mkb-formal-emerald-1.jpg', gallery_images: ['uploads/products/mkb-formal-emerald-1.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: true, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 17, title: 'Midnight Navy Velvet Cutwork Festive Suit', slug: 'midnight-navy-velvet-cutwork-festive-suit', sku: 'MKB-FW-301', category_id: 9, price: 36500, sale_price: null, stock: 14, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Pure Midnight Navy Micro Silk Velvet with Cutwork Jaal & Scalloped Chiffon Dupatta', color: 'Midnight Navy Blue', short_description: 'Opulent midnight navy silk velvet 3-piece festive suit featuring periwinkle-blue cutwork embroidery along the panels, cuffs & scalloped daman with matching velvet trouser and chiffon dupatta.', description: 'Part of our signature Festive Wear collection—crafted in plush midnight navy silk velvet with intricate architectural cutwork embroidery down the side panels, sleeves, and scalloped hem, paired with tailored velvet trousers and a scalloped navy chiffon dupatta. Available in S–XXL and custom inches worldwide.', main_image: 'uploads/products/mkb-festive-navy-1.jpg', gallery_images: ['uploads/products/mkb-festive-navy-1.jpg', 'uploads/products/mkb-festive-navy-2.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 18, title: 'Peacock Teal Jacquard & Scalloped Lace Festive Suit', slug: 'peacock-teal-jacquard-scalloped-lace-festive-suit', sku: 'MKB-FW-302', category_id: 9, price: 32500, sale_price: null, stock: 15, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Lustrous Floral Self-Jacquard Silk with Tonal Guipure Lace & Embroidered Dupatta', color: 'Peacock Teal', short_description: 'Jewel-toned peacock teal self-jacquard silk 3-piece adorned with tonal guipure lace neckline & scalloped daman, covered sleeve buttons, straight trouser & embroidered dupatta.', description: 'Effortless festive poise in luminous peacock teal floral jacquard silk, elevated with intricate tonal lace applique on the neckline, sleeves, and scalloped hemline, finished with a coordinated lace-cornered dupatta and tailored silk trouser.', main_image: 'uploads/products/mkb-festive-teal-1.jpg', gallery_images: ['uploads/products/mkb-festive-teal-1.jpg', 'uploads/products/mkb-festive-teal-2.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 19, title: 'Royal Plum Jacquard Silk & Lace Festive Suit', slug: 'royal-plum-jacquard-silk-lace-festive-suit', sku: 'MKB-FW-303', category_id: 9, price: 33500, sale_price: null, stock: 14, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Rich Royal Plum Self-Jacquard Silk with Tonal Lace & Floral Embroidered Chiffon Dupatta', color: 'Royal Plum Aubergine', short_description: 'Regal deep plum floral self-jacquard silk 3-piece featuring ornate tonal lace neckline & scalloped border daman, matching jacquard trouser & floral embroidered chiffon dupatta.', description: 'Tailored for evening celebrations and festive gatherings in sumptuous royal plum silk jacquard, detailed with rich tonal lace applique along the neckline and hem, covered cuff buttons, matching straight jacquard trousers, and a delicate floral-embroidered chiffon dupatta.', main_image: 'uploads/products/mkb-festive-plum-1.jpg', gallery_images: ['uploads/products/mkb-festive-plum-1.jpg', 'uploads/products/mkb-festive-plum-2.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active' },
      { id: 20, title: 'Crimson Silk Noir Crystal Festive Suit', slug: 'crimson-silk-noir-crystal-festive-suit', sku: 'MKB-FW-304', category_id: 9, price: 34500, sale_price: null, stock: 13, sizes: 'Small,Medium,Large,XL,XXL', fabric: 'Pure Crimson Raw Silk with Hand-Worked Noir Crystal Appliqués & Pintuck Palazzo', color: 'Deep Crimson & Noir', short_description: 'Statement crimson raw silk festive 3-piece embellished with dimensional jet-black beaded floral motifs, tie-keyhole neckline, pintuck wide-leg trouser & beaded crimson dupatta.', description: 'Bold modern luxury in lustrous crimson red raw silk, highlighted with hand-embellished jet-black crystal floral appliqués across the shirt and sleeves, paired with tailored pintuck wide-leg trousers and a black-beaded crimson silk dupatta.', main_image: 'uploads/products/mkb-festive-crimson-1.jpg', gallery_images: ['uploads/products/mkb-festive-crimson-1.jpg', 'uploads/products/mkb-festive-crimson-2.jpg'], faqs: [], is_best_seller: true, is_new_arrival: true, is_sale: false, is_made_to_order: false, allow_custom_size: true, rating: 5, status: 'active' }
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
        subtotal: 63000,
        shipping_fee: 0,
        total_amount: 63000,
        order_status: 'Processing',
        payment_status: 'Unpaid',
        customer_notes: 'Please deliver before Friday evening.',
        admin_notes: '',
        created_at: now,
        items: [
          { product_id: 1, product_title: 'Rani Magenta Handwork Gharara', product_sku: 'MKB-NA-001', product_image: 'uploads/products/mkb-magenta-gharara.jpg', size: 'Medium', custom_measurements: '', price: 38500, quantity: 1, line_total: 38500 },
          { product_id: 2, product_title: 'Rani Pink Gota & Kiran Festive Suit', product_sku: 'MKB-NA-002', product_image: 'uploads/products/mkb-rani-pink.jpg', size: 'Small', custom_measurements: '', price: 24500, quantity: 1, line_total: 24500 }
        ]
      }
    ],
    custom_orders: [
      {
        id: 1,
        reference_number: 'MKB-CUST-1001',
        product_id: 14,
        product_title: 'Crimson Velvet Noir Embellished Bridal',
        category_name: 'Bridal Couture (Made to Order)',
        customer_name: 'Hira Salman',
        customer_email: 'hira.salman@example.com',
        customer_phone: '+92 325 4724620',
        customer_city: 'Lahore',
        customer_address: 'Phase 5, DHA',
        base_size: 'Medium',
        shoulder: '15', arm_hole: '10', chest: '20.5', waist: '19', sleeves: '21', hip: '23', daman: '25', shirt_length: '46',
        belt_lastic: '24', fly: '14', thigh: '12', bottom: '6.5', trouser_length: '39.5', lastic_style: 'Half',
        fabric_preference: 'Pure Crimson Silk Velvet',
        color_preference: 'Deep Crimson with Noir Crystal Work',
        event_date: '2027-01-15',
        budget_range: 'PKR 60,000 - 120,000',
        customization_notes: 'Full fitted sleeves and scalloped organza dupatta.',
        reference_image: 'uploads/products/mkb-crimson-velvet.jpg',
        quoted_price: 95000,
        status: 'In Stitching',
        admin_notes: 'Confirmed via WhatsApp.',
        created_at: now
      }
    ],
    reviews: [
      { id: 1, product_id: 1, reviewer_name: 'Maham Siddiqui', reviewer_city: 'Lahore', rating: 5, review_title: 'Stunning color & handwork!', review_text: 'The rani magenta shade looks even richer in person. Got it stitched to my custom measurements and the fitting was spotless.', created_at: now },
      { id: 2, product_id: 1, reviewer_name: 'Sana Farooq', reviewer_city: 'Islamabad', rating: 5, review_title: 'Worth every rupee', review_text: "Ordered for my sister's dholki. The organza dupatta and gota finishing look genuinely couture.", created_at: now },
      { id: 3, product_id: 2, reviewer_name: 'Areeba Khan', reviewer_city: 'Karachi', rating: 5, review_title: 'Vibrant festive pink', review_text: 'Super comfortable raw silk and beautiful kiran detailing. Fast delivery and helpful WhatsApp guidance.', created_at: now },
      { id: 4, product_id: 5, reviewer_name: 'Hina Jawad', reviewer_city: 'Lahore', rating: 5, review_title: 'Dreamy lilac tissue silk!', review_text: 'The floral embroidery and scalloped organza daman look even more luxurious in person. Everyone asked where my formal was from!', created_at: now },
      { id: 5, product_id: 6, reviewer_name: 'Noor Fatima', reviewer_city: 'Rawalpindi', rating: 5, review_title: 'Stunning champagne-navy ombré', review_text: 'Used the official size chart for Medium and the zardozi neckline & ombré dye came out flawless.', created_at: now },
      { id: 6, product_id: 14, reviewer_name: 'Zoya Ahmed', reviewer_city: 'Karachi', rating: 5, review_title: 'Showstopper bridal velvet', review_text: 'Bespoke stitching was handled seamlessly over WhatsApp. Felt like royalty on my reception night.', created_at: now }
    ],
    subscribers: []
  };
}

let cached = null;

const CATALOG_VERSION = 3;

function loadStore() {
  if (cached) return cached;
  try {
    if (!fs.existsSync(DATA_DIR)) fs.mkdirSync(DATA_DIR, { recursive: true });
    if (fs.existsSync(DATA_FILE)) {
      cached = JSON.parse(fs.readFileSync(DATA_FILE, 'utf8'));
      const curVer = cached.catalog_version || 1;
      if (curVer < CATALOG_VERSION) {
        const fresh = createInitialData();
        if (curVer < 2) {
          const freshFormals = fresh.products.filter(p => p.category_id === 3);
          const freshFormalIds = new Set(freshFormals.map(p => p.id));
          cached.products = cached.products.filter(p => p.category_id !== 3 && !freshFormalIds.has(p.id));
          cached.products.push(...freshFormals);
        }
        if (curVer < 3) {
          // Ensure Festive Wear category exists right after Ready to Ship (Pret)
          const festiveCat = fresh.categories.find(c => c.slug === 'festive-wear');
          if (festiveCat && !cached.categories.some(c => c.slug === 'festive-wear')) {
            cached.categories.push(festiveCat);
          }
          const orderMap = new Map(fresh.categories.map(c => [c.slug, c.sort_order]));
          cached.categories.forEach(c => {
            if (orderMap.has(c.slug)) c.sort_order = orderMap.get(c.slug);
          });
          const fCat = cached.categories.find(c => c.slug === 'formals-made-to-order' || c.id === 3);
          if (fCat) fCat.image = 'uploads/products/mkb-formal-lilac-1.jpg';
          const freshFestive = fresh.products.filter(p => p.category_id === 9);
          const existingIds = new Set(cached.products.map(p => p.id));
          freshFestive.forEach(fp => { if (!existingIds.has(fp.id)) cached.products.push(fp); });
        }
        cached.products.sort((a, b) => a.id - b.id);
        cached.settings.email = fresh.settings.email;
        cached.settings.announcement_text = fresh.settings.announcement_text;
        cached.catalog_version = CATALOG_VERSION;
        saveStore();
      }
      return cached;
    }
  } catch (e) {}
  cached = createInitialData();
  cached.catalog_version = CATALOG_VERSION;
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
      product_count: s.products.filter(p => p.status === 'active' && p.category_id === c.id).length
    }));
}

function nextId(list) {
  return list.reduce((max, item) => Math.max(max, Number(item.id) || 0), 0) + 1;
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
  nextId
};
