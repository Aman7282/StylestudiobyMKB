<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Admin session required.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!verifyCsrf()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Security token expired. Please refresh and try again.']);
    exit;
}

$rawPath = (string)($_POST['path'] ?? '');
$safePath = sanitizeLocalAssetPath($rawPath);
if ($safePath === null || !str_starts_with($safePath, 'uploads/')) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid media library photo path.']);
    exit;
}

$fullPath = realpath(BASE_PATH . '/' . $safePath);
$uploadsRoot = realpath(BASE_PATH . '/uploads');
if ($fullPath === false || !$uploadsRoot || !str_starts_with($fullPath, $uploadsRoot) || !is_file($fullPath)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Photo file not found.']);
    exit;
}

if (@unlink($fullPath)) {
    echo json_encode(['success' => true, 'deleted' => $safePath, 'message' => 'Photo deleted from website library.']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to delete photo file.']);
}
