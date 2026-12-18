<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../shared/product_core.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized access. Please log in.']);
    exit;
}

/**
 * Product Import Controller
 * Bulk import of books (import_type=books) or other products (import_type=items) from CSV.
 * Uses the same templates and rules as the website admin (api/shared/product_core.php).
 *
 * GET  ?action=template&type=books|items  -> download CSV template
 * POST csv_file + import_type             -> import
 */

if (($_GET['action'] ?? '') === 'template') {
    pc_csv_template_download(($_GET['type'] ?? 'books') === 'items' ? 'items' : 'books');
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST allowed']);
    exit;
}

if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$ext = strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION));
if ($ext !== 'csv' && $ext !== 'txt') {
    echo json_encode(['success' => false, 'message' => 'Only .csv files are supported.']);
    exit;
}

// Same image folder as the website (see pos_image_dir() in InventoryController.php)
$imageDir = getenv('BOOK_IMAGES_DIR') ?: ($_ENV['BOOK_IMAGES_DIR'] ?? '');
if ($imageDir === '') {
    $imageDir = __DIR__ . '/../../../ontomeel.com/admin/assets/book-images/';
}
$imageDir = rtrim($imageDir, '/') . '/';
if (!is_dir($imageDir)) {
    @mkdir($imageDir, 0775, true); // image columns are skipped when the folder is not writable
}

$type = ($_POST['import_type'] ?? 'books') === 'items' ? 'items' : 'books';

try {
    echo json_encode(pc_csv_import($pdo, $_FILES['csv_file']['tmp_name'], $type, $imageDir, 'en'));
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
