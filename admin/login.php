<?php
require_once __DIR__ . '/../includes/functions.php';
if (isAdminLoggedIn()) {
    header('Location: ' . assetUrl('admin/index.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getDB();
    $ip = getClientIp();
    $cutoff = time() - 600; // 10-minute window
    $pdo->prepare("DELETE FROM login_attempts WHERE attempted_at < ?")->execute([$cutoff]);
    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at >= ?");
    $cntStmt->execute([$ip, $cutoff]);
    $recentFailures = (int)$cntStmt->fetchColumn();

    if (!verifyCsrf()) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif ($recentFailures >= 5) {
        $error = 'Too many failed sign-in attempts. Please wait 10 minutes before trying again.';
    } else {
        $user = trim($_POST['username'] ?? '');
        $pass = $_POST['password'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$user]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($pass, $admin['password_hash'])) {
            $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute([$ip]);
            session_regenerate_id(true);
            $_SESSION['mkb_admin_id'] = (int)$admin['id'];
            $_SESSION['mkb_admin_name'] = $admin['full_name'];
            $_SESSION['mkb_csrf'] = bin2hex(random_bytes(32));
            header('Location: ' . assetUrl('admin/index.php'));
            exit;
        }
        $pdo->prepare("INSERT INTO login_attempts (ip_address, attempted_at) VALUES (?, ?)")->execute([$ip, time()]);
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — StyleStudioByMKB</title>
    <link href="https://fonts.googleapis.com/css2?family=Albert+Sans:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="<?php echo htmlspecialchars(versionedUrl('assets/images/logo-original.jpg')); ?>" type="image/jpeg">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(versionedUrl('assets/css/admin.css')); ?>">
</head>
<body class="admin-login-body">
    <div class="admin-login-card">
        <div class="login-brand">
            <img src="<?php echo assetUrl('assets/images/logo.png'); ?>" alt="Style Studio by MKB" class="admin-login-logo">
        </div>
        <h2>Store Admin Panel</h2>
        <p class="login-sub">Sign in to manage products, categories, orders &amp; bespoke custom requests.</p>
        <?php if ($error): ?><div class="admin-alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="POST">
            <?php echo csrfField(); ?>
            <div class="admin-form-group"><label>Username</label><input type="text" name="username" required placeholder="Enter username" autocomplete="username"></div>
            <div class="admin-form-group"><label>Password</label><input type="password" name="password" required placeholder="Enter password" autocomplete="current-password"></div>
            <button type="submit" class="admin-btn admin-btn-primary admin-btn-full">Sign In</button>
        </form>
        <a href="<?php echo assetUrl('index.php'); ?>" class="back-to-store-link">&larr; Return to StyleStudioByMKB Storefront</a>
    </div>
</body>
</html>
