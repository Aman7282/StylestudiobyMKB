<?php
$address = getSetting('address', 'StyleStudioByMKB Atelier, Lahore, Pakistan');
$email = getSetting('email', 'moomanakhanbaloch@stylestudiobymkb.com');
$phone = getSetting('phone', '+92 325 4724620');
$waList = getBoutiqueWhatsAppContacts();
$primaryWa = $waList[0]['intl'] ?? '923254724620';
$footerCats = getCategories();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
    </main>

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
            <!-- Prominent Footer Client Tools Bar: Customize Order, Size Chart Guide, Track My Order -->
            <div class="mkb-footer-services-bar">
                <a href="<?php echo assetUrl('custom-order.php'); ?>" class="mkb-footer-service-card">
                    <span class="mkb-fs-icon"><i class="las la-cut"></i></span>
                    <div>
                        <strong>Customize Order</strong>
                        <small>Bespoke &amp; Made-to-Measure Stitching</small>
                    </div>
                    <i class="las la-arrow-right mkb-fs-arrow"></i>
                </a>
                <button type="button" class="mkb-footer-service-card js-open-size-chart">
                    <span class="mkb-fs-icon"><i class="las la-ruler-combined"></i></span>
                    <div>
                        <strong>Size Chart Guide</strong>
                        <small>Official Shirt &amp; Trouser Inches (S–XXL)</small>
                    </div>
                    <i class="las la-arrow-right mkb-fs-arrow"></i>
                </button>
                <a href="<?php echo assetUrl('track-order.php'); ?>" class="mkb-footer-service-card">
                    <span class="mkb-fs-icon"><i class="las la-shipping-fast"></i></span>
                    <div>
                        <strong>Track My Order</strong>
                        <small>Live Dispatch &amp; Custom Order Status</small>
                    </div>
                    <i class="las la-arrow-right mkb-fs-arrow"></i>
                </a>
            </div>

            <div class="aoud-footer-grid">
                <div class="aoud-footer-col brand-col">
                    <a href="<?php echo assetUrl('index.php'); ?>" class="mkb-brand-logo footer-logo">
                        <img src="<?php echo htmlspecialchars(versionedUrl('assets/images/logo.png')); ?>" alt="Style Studio by MKB" class="mkb-site-logo footer" loading="lazy" decoding="async">
                    </a>
                    <ul class="aoud-contact-list mt-12">
                        <li><?php echo htmlspecialchars($address); ?></li>
                        <li><a href="mailto:<?php echo htmlspecialchars($email); ?>">Email: <?php echo htmlspecialchars($email); ?></a></li>
                        <li><a href="tel:<?php echo htmlspecialchars($phone); ?>">Phone: <?php echo htmlspecialchars($phone); ?></a></li>
                    </ul>
                    <div class="aoud-social-links mt-12">
                        <a href="#" aria-label="Instagram"><i class="lab la-instagram"></i></a>
                        <a href="#" aria-label="Facebook"><i class="lab la-facebook-f"></i></a>
                        <a href="#" aria-label="Pinterest"><i class="lab la-pinterest-p"></i></a>
                        <a href="https://wa.me/<?php echo htmlspecialchars($primaryWa); ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="lab la-whatsapp"></i></a>
                    </div>
                </div>

                <div class="aoud-footer-col">
                    <h4 class="aoud-footer-heading">Shop MKB Categories</h4>
                    <ul class="aoud-footer-links">
                        <?php foreach ($footerCats as $fc): ?>
                            <li><a href="<?php echo assetUrl('shop.php?category=' . urlencode($fc['slug'])); ?>"><?php echo htmlspecialchars($fc['name']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="aoud-footer-col">
                    <h4 class="aoud-footer-heading">Client Care &amp; Orders</h4>
                    <ul class="aoud-footer-links">
                        <li><a href="<?php echo assetUrl('custom-order.php'); ?>"><strong>Customize Order (Bespoke)</strong></a></li>
                        <li><a href="<?php echo assetUrl('size-chart.php'); ?>"><strong>Size Chart Guide</strong></a></li>
                        <li><a href="<?php echo assetUrl('track-order.php'); ?>"><strong>Track My Order</strong></a></li>
                        <li><a href="<?php echo assetUrl('about.php'); ?>">About StyleStudioByMKB</a></li>
                        <li><a href="<?php echo assetUrl('shop.php?sale=1'); ?>">Sale Edits</a></li>
                    </ul>
                </div>

                <div class="aoud-footer-col newsletter-col">
                    <h4 class="aoud-footer-heading">Join The Atelier List</h4>
                    <p class="aoud-newsletter-text">Enjoy 15% off your first Pret or Formal order when you subscribe to StyleStudioByMKB.</p>
                    <form class="aoud-newsletter-form" id="newsletterForm">
                        <input type="email" name="email" placeholder="Your email address" required>
                        <button type="submit">Subscribe</button>
                    </form>
                    <div class="aoud-newsletter-msg" id="newsletterMsg"></div>
                </div>
            </div>

            <div class="aoud-footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars(getSetting('site_name', 'StyleStudioByMKB')); ?>. All Rights Reserved.</p>
                <div class="aoud-footer-admin-shortcut">
                    <a href="<?php echo assetUrl('custom-order.php'); ?>">Customize Order</a>
                    <span>&bull;</span>
                    <a href="<?php echo assetUrl('size-chart.php'); ?>">Size Chart Guide</a>
                    <span>&bull;</span>
                    <a href="<?php echo assetUrl('track-order.php'); ?>">Track My Order</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Floating Boutique WhatsApp Assistance Button & Popover -->
    <div class="mkb-wa-floating-wrap">
        <div class="mkb-wa-popover" id="waPopover">
            <div class="mkb-wa-popover-top">
                <img src="<?php echo htmlspecialchars(versionedUrl('assets/images/logo-white.png')); ?>" alt="Style Studio by MKB" class="mkb-wa-popover-logo" loading="lazy" decoding="async">
                <button type="button" id="closeWaPopover" aria-label="Close"><i class="las la-times"></i></button>
            </div>
            <?php echo renderWhatsAppCards(); ?>
        </div>
        <button type="button" class="mkb-wa-float-btn" id="toggleWaPopover" aria-label="WhatsApp Us">
            <i class="lab la-whatsapp"></i>
            <span>WhatsApp Us</span>
        </button>
    </div>

    <!-- Official Size Chart Modal -->
    <div class="mkb-sizechart-modal" id="sizeChartModal">
        <div class="mkb-sizechart-dialog">
            <div class="mkb-sizechart-header">
                <div class="mkb-sizechart-title">
                    <span class="mkb-ruler-emoji"><i class="las la-ruler-combined"></i></span>
                    <h3>STYLESTUDIOBYMKB OFFICIAL SIZE CHART</h3>
                </div>
                <button type="button" class="mkb-modal-close-circle" id="closeSizeChartBtn" aria-label="Close"><i class="las la-times"></i></button>
            </div>
            <div class="mkb-sizechart-body">
                <?php echo renderSizeChartTables(); ?>
            </div>
        </div>
    </div>

    <!-- Mini Cart Drawer -->
    <div class="aoud-cart-drawer" id="cartDrawer">
        <div class="aoud-cart-drawer-header">
            <h3>Shopping Bag (<span id="drawerCartCount"><?php echo getCartCount(); ?></span>)</h3>
            <button type="button" class="aoud-drawer-close" id="closeCartBtn"><i class="las la-times"></i></button>
        </div>
        <div class="aoud-cart-drawer-body" id="cartDrawerItems"></div>
        <div class="aoud-cart-drawer-footer">
            <div class="aoud-cart-subtotal-row">
                <span>Subtotal</span>
                <strong id="drawerCartSubtotal"><?php echo formatPrice(getCartSubtotal()); ?></strong>
            </div>
            <p class="aoud-cart-note">Worldwide shipping options calculated at checkout.</p>
            <div class="aoud-cart-drawer-buttons">
                <a href="<?php echo assetUrl('cart.php'); ?>" class="aoud-btn aoud-btn-outline">View Bag</a>
                <a href="<?php echo assetUrl('checkout.php'); ?>" class="aoud-btn aoud-btn-black">Checkout Now</a>
            </div>
        </div>
    </div>

    <!-- Live Search Modal -->
    <div class="aoud-search-modal" id="searchModal">
        <button type="button" class="aoud-search-close" id="closeSearchBtn"><i class="las la-times"></i></button>
        <div class="aoud-search-container">
            <h3 class="aoud-search-heading">Search StyleStudioByMKB</h3>
            <form action="<?php echo assetUrl('shop.php'); ?>" method="GET" class="aoud-search-bar-form">
                <input type="text" name="q" id="liveSearchInput" placeholder="Search pret, formals, bridal, kaftans, sarees, replicas..." autocomplete="off">
                <button type="submit"><i class="las la-search"></i></button>
            </form>
            <div class="aoud-trending-keys">
                <span>Popular:</span>
                <a href="<?php echo assetUrl('shop.php?category=new-arrivals'); ?>">New Arrivals</a>
                <a href="<?php echo assetUrl('shop.php?category=ready-to-ship-pret'); ?>">Ready to Ship (Pret)</a>
                <a href="<?php echo assetUrl('shop.php?category=formals-made-to-order'); ?>">Formals</a>
                <a href="<?php echo assetUrl('shop.php?category=kaftans'); ?>">Kaftans</a>
                <a href="<?php echo assetUrl('shop.php?category=sarees'); ?>">Sarees</a>
                <a href="<?php echo assetUrl('shop.php?category=bridal-couture-made-to-order'); ?>">Bridal Couture</a>
                <a href="<?php echo assetUrl('shop.php?category=replicas'); ?>">Replicas</a>
            </div>
            <div class="aoud-search-results-grid" id="liveSearchResults"></div>
        </div>
    </div>

    <!-- Quick View Modal -->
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
                        <div class="aoud-size-header">
                            <label>Select Size:</label>
                            <button type="button" class="aoud-size-guide-trigger js-open-size-chart"><i class="las la-ruler-horizontal"></i> Size Chart</button>
                        </div>
                        <div class="aoud-size-pills" id="qvSizes"></div>
                    </div>
                    <div class="aoud-qv-actions">
                        <div class="aoud-qty-box">
                            <button type="button" id="qvQtyMinus">-</button>
                            <input type="number" id="qvQtyInput" value="1" min="1" max="20">
                            <button type="button" id="qvQtyPlus">+</button>
                        </div>
                        <button type="button" class="aoud-btn aoud-btn-black" id="qvAddToCartBtn"><i class="las la-shopping-bag"></i> Add to Bag</button>
                    </div>
                    <a href="#" id="qvFullLink" class="aoud-qv-full-link">View Full Details &amp; Custom Size &rarr;</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Sticky Bottom Bar -->
    <nav class="aoud-mobile-bottom-bar">
        <a href="<?php echo assetUrl('index.php'); ?>" class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>"><i class="las la-home"></i><span>Home</span></a>
        <a href="<?php echo assetUrl('shop.php'); ?>" class="<?php echo $currentPage === 'shop.php' ? 'active' : ''; ?>"><i class="las la-store-alt"></i><span>Shop</span></a>
        <a href="<?php echo assetUrl('custom-order.php'); ?>" class="<?php echo $currentPage === 'custom-order.php' ? 'active' : ''; ?>"><i class="las la-cut"></i><span>Customize</span></a>
        <button type="button" id="mobileCartTrigger" class="mobile-cart-btn">
            <i class="las la-shopping-bag"></i>
            <span class="mobile-badge" id="mobileCartCount"><?php echo getCartCount(); ?></span>
            <span>Bag</span>
        </button>
        <a href="<?php echo assetUrl('track-order.php'); ?>" class="<?php echo $currentPage === 'track-order.php' ? 'active' : ''; ?>"><i class="las la-shipping-fast"></i><span>Track</span></a>
    </nav>

    <div class="aoud-toast" id="aoudToast"></div>
    <script src="<?php echo htmlspecialchars(versionedUrl('assets/js/main.js')); ?>" defer></script>
</body>
</html>
