<?php
require_once __DIR__ . '/../includes/functions.php';
unset($_SESSION['mkb_admin_id'], $_SESSION['mkb_admin_name']);
header('Location: ' . assetUrl('admin/login.php'));
exit;
