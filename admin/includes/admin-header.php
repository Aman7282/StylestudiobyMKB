<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdminLogin();
$pdo = getDB();
$currentAdminPage = basename($_SERVER['PHP_SELF']);
$pendingOrdersCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('Pending', 'Processing')")->fetchColumn();
$pendingCustomCount = (int)$pdo->query("SELECT COUNT(*) FROM custom_orders WHERE status IN ('Pending Review', 'Quoted')")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle ?? 'Admin'); ?> — StyleStudioByMKB Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Albert+Sans:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://maxst.icons8.com/vue-static/landings/line-awesome/line-awesome/1.3.0/css/line-awesome.min.css">
    <link rel="icon" href="<?php echo htmlspecialchars(versionedUrl('assets/images/logo-original.jpg')); ?>" type="image/jpeg">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(versionedUrl('assets/css/admin.css')); ?>">
</head>
<body class="admin-body">
<div class="admin-layout">
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="admin-sidebar-brand">
            <a href="<?php echo assetUrl('admin/index.php'); ?>" class="admin-brand-logo-link">
                <img src="<?php echo assetUrl('assets/images/logo-white.png'); ?>" alt="Style Studio by MKB" class="admin-sidebar-logo">
                <span class="admin-sidebar-subtag">STORE ADMIN PANEL</span>
            </a>
            <button type="button" class="admin-sidebar-close" onclick="document.getElementById('adminSidebar').classList.remove('open')"><i class="las la-times"></i></button>
        </div>
        <nav class="admin-sidebar-nav">
            <a href="<?php echo assetUrl('admin/index.php'); ?>" class="admin-nav-link <?php echo $currentAdminPage === 'index.php' ? 'active' : ''; ?>"><i class="las la-chart-pie"></i><span>Dashboard</span></a>
            <a href="<?php echo assetUrl('admin/products.php'); ?>" class="admin-nav-link <?php echo $currentAdminPage === 'products.php' ? 'active' : ''; ?>"><i class="las la-tshirt"></i><span>Products &amp; Catalog</span></a>
            <a href="<?php echo assetUrl('admin/orders.php'); ?>" class="admin-nav-link <?php echo $currentAdminPage === 'orders.php' ? 'active' : ''; ?>"><i class="las la-shopping-bag"></i><span>Orders</span><?php if ($pendingOrdersCount > 0): ?><span class="admin-nav-badge"><?php echo $pendingOrdersCount; ?></span><?php endif; ?></a>
            <a href="<?php echo assetUrl('admin/custom-orders.php'); ?>" class="admin-nav-link <?php echo $currentAdminPage === 'custom-orders.php' ? 'active' : ''; ?>"><i class="las la-cut"></i><span>Custom Orders</span><?php if ($pendingCustomCount > 0): ?><span class="admin-nav-badge"><?php echo $pendingCustomCount; ?></span><?php endif; ?></a>
            <a href="<?php echo assetUrl('admin/settings.php'); ?>" class="admin-nav-link <?php echo $currentAdminPage === 'settings.php' ? 'active' : ''; ?>"><i class="las la-cog"></i><span>Categories &amp; Settings</span></a>
            <div class="admin-nav-divider"></div>
            <a href="<?php echo assetUrl('index.php'); ?>" target="_blank" class="admin-nav-link"><i class="las la-external-link-alt"></i><span>View Live Storefront</span></a>
            <a href="<?php echo assetUrl('admin/logout.php'); ?>" class="admin-nav-link logout-link"><i class="las la-sign-out-alt"></i><span>Logout</span></a>
        </nav>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar">
            <div class="topbar-left">
                <button type="button" class="admin-menu-toggle" onclick="document.getElementById('adminSidebar').classList.toggle('open')"><i class="las la-bars"></i></button>
                <h1 class="topbar-title"><?php echo htmlspecialchars($pageTitle ?? 'Dashboard'); ?></h1>
            </div>
            <div class="topbar-right">
                <a href="<?php echo assetUrl('admin/products.php?action=new'); ?>" class="admin-btn admin-btn-primary admin-btn-sm"><i class="las la-plus"></i> Add Product</a>
                <a href="<?php echo assetUrl('index.php'); ?>" target="_blank" class="admin-btn admin-btn-outline admin-btn-sm"><i class="las la-store"></i> Storefront</a>
            </div>
        </header>
        <main class="admin-content">
