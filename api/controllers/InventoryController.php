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

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'migrate') {
    try {
        $pdo->exec("ALTER TABLE books 
            ADD COLUMN IF NOT EXISTS title_en VARCHAR(255) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS subtitle VARCHAR(255) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS category_id INT DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS genre VARCHAR(100) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS language VARCHAR(50) DEFAULT 'Bengali',
            ADD COLUMN IF NOT EXISTS author_en VARCHAR(255) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS co_author VARCHAR(255) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS publisher VARCHAR(255) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS publish_year VARCHAR(20) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS edition VARCHAR(50) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS format VARCHAR(50) DEFAULT 'Paperback',
            ADD COLUMN IF NOT EXISTS page_count INT DEFAULT 0,
            ADD COLUMN IF NOT EXISTS book_condition VARCHAR(50) DEFAULT 'New',
            ADD COLUMN IF NOT EXISTS shelf_location VARCHAR(100) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS rack_number VARCHAR(100) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS min_stock_level INT DEFAULT 0,
            ADD COLUMN IF NOT EXISTS is_borrowable TINYINT(1) DEFAULT 1,
            ADD COLUMN IF NOT EXISTS is_suggested TINYINT(1) DEFAULT 0,
            ADD COLUMN IF NOT EXISTS photo_2 VARCHAR(255) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS photo_3 VARCHAR(255) DEFAULT NULL
        ");
        echo json_encode(["success" => true, "message" => "Database schema updated!"]);
        exit;
    } catch (Exception $e) {
        echo json_encode(["success" => false, "error" => $e->getMessage()]);
        exit;
    }
}

/**
 * Folder where book/product images are stored. It must be the website's
 * admin/assets/book-images/ folder so the website and POS show the same images.
 * Set BOOK_IMAGES_DIR in .env when the website lives somewhere else on the server.
 */
function pos_image_dir()
{
    $dir = getenv('BOOK_IMAGES_DIR') ?: ($_ENV['BOOK_IMAGES_DIR'] ?? '');
    if ($dir === '') {
        $dir = __DIR__ . '/../../../ontomeel.com/admin/assets/book-images/';
    }
    return rtrim($dir, '/') . '/';
}

try {
    pc_ensure_supplier_schema($pdo);

    if ($action === 'getItems') {
        // Books (category name from categories table)
        $stmt_b = $pdo->query("SELECT b.*, COALESCE(c.name, b.item_type, 'Books') as category_name, COALESCE(c.name, b.item_type, 'Books') as item_type, 'books' as source_table, 'book' as product_kind
                               FROM books b
                               LEFT JOIN categories c ON b.category_id = c.id
                               WHERE b.is_active = 1");
        $books = $stmt_b->fetchAll(PDO::FETCH_ASSOC);

        // Other products mapped to the same structure
        $stmt_i = $pdo->query("SELECT i.id, i.item_name as title, COALESCE(c.name, 'General') as category_name, COALESCE(c.name, 'General') as item_type, i.item_type as category_id,
                                      i.quantity as stock_qty, i.sell_price, i.unit_cost as purchase_price, i.supplier_id, i.supplier_name, i.barcode as isbn, i.is_active,
                                      i.description, i.website, COALESCE(i.cover_image, '') as cover_image, '' as author, 'inventory_items' as source_table, 'item' as product_kind
                               FROM inventory_items i
                               LEFT JOIN categories c ON i.item_type = c.id
                               WHERE i.is_active = 1");
        $items = $stmt_i->fetchAll(PDO::FETCH_ASSOC);

        $allItems = array_merge($books, $items);
        usort($allItems, function($a, $b) { return $b['id'] <=> $a['id']; });

        echo json_encode(["success" => true, "items" => $allItems]);
    } elseif ($action === 'listCategories') {
        // Tree-ordered categories; is_book = "Books" or any sub-category of it
        echo json_encode(["success" => true, "categories" => pc_categories($pdo)]);
    } elseif ($action === 'listSuppliers') {
        echo json_encode(["success" => true, "suppliers" => pc_suppliers($pdo)]);
    } elseif ($action === 'addSupplier') {
        // Quick add from the product form's supplier dropdown
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $sup = pc_supplier_create($pdo, $data['name'] ?? '', $data['contact'] ?? '', 'en');
        echo json_encode(["success" => true, "supplier" => $sup]);
    } elseif ($action === 'downloadTemplate') {
        pc_csv_template_download(($_GET['type'] ?? 'books') === 'items' ? 'items' : 'books');
    } elseif ($action === 'addItem' || $action === 'updateItem') {
        // Same fields and rules as the website admin (api/shared/product_core.php).
        // Sent as multipart/form-data so images can be uploaded.
        $in   = $_POST;
        $id   = $action === 'updateItem' ? (int)($in['id'] ?? 0) : 0;
        $kind = ($in['product_kind'] ?? 'book') === 'item' ? 'item' : 'book';
        if ($action === 'updateItem') {
            if ($id <= 0) throw new Exception('Invalid ID.');
            $kind = ($in['source_table'] ?? 'books') === 'inventory_items' ? 'item' : 'book';
        }
        $dir = pos_image_dir();
        $uploaded = [];

        try {
            if ($kind === 'book') {
                $old = null;
                if ($id > 0) {
                    $st = $pdo->prepare("SELECT cover_image, photo_2, photo_3 FROM books WHERE id = ? AND is_active = 1");
                    $st->execute([$id]);
                    $old = $st->fetch(PDO::FETCH_ASSOC);
                    if (!$old) throw new Exception(pc_msg('not_found', 'en'));
                }
                $book = pc_book_validate($pdo, $in, $id, 'en');

                $images = [];
                foreach (['cover_image' => 'cover', 'photo_2' => 'photo2', 'photo_3' => 'photo3'] as $key => $prefix) {
                    if (isset($_FILES[$key]) && $_FILES[$key]['error'] === UPLOAD_ERR_OK) {
                        pc_ensure_dir($dir, 'en');
                        $images[$key] = pc_upload_image($key, $dir, $prefix);
                        if ($images[$key]) $uploaded[] = $images[$key];
                    }
                }
                $newId = pc_book_save($pdo, $book, $id, $images);
                if ($old) {
                    foreach ($images as $key => $name) {
                        if ($name && $old[$key] !== $name) pc_delete_image($dir, $old[$key]);
                    }
                }
                $msg = pc_msg($id ? 'book_updated' : 'book_added', 'en');
            } else {
                $old = null;
                if ($id > 0) {
                    $st = $pdo->prepare("SELECT cover_image FROM inventory_items WHERE id = ? AND is_active = 1");
                    $st->execute([$id]);
                    $old = $st->fetch(PDO::FETCH_ASSOC);
                    if (!$old) throw new Exception(pc_msg('not_found', 'en'));
                }
                $item = pc_item_validate($pdo, $in, $id, 'en');
                $cover = null;
                if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
                    pc_ensure_dir($dir, 'en');
                    $cover = pc_upload_image('cover_image', $dir, 'item');
                    if ($cover) $uploaded[] = $cover;
                }
                $newId = pc_item_save($pdo, $item, $id, $cover);
                if ($old && $cover && $old['cover_image'] !== $cover) pc_delete_image($dir, $old['cover_image']);
                $msg = pc_msg($id ? 'item_updated' : 'item_added', 'en');
            }
        } catch (Exception $e) {
            foreach ($uploaded as $f) pc_delete_image($dir, $f);
            echo json_encode(["success" => false, "error" => $e->getMessage()]);
            exit;
        }
        echo json_encode(["success" => true, "message" => $msg, "id" => $newId]);
    } elseif ($action === 'deleteItem') {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = (int) ($data['id'] ?? 0);
        $source = $data['source_table'] ?? 'books';

        if (!$id) {
            echo json_encode(["success" => false, "error" => "Invalid ID."]);
            exit;
        }

        if ($source === 'inventory_items') {
            $stmt = $pdo->prepare("UPDATE inventory_items SET is_active = 0 WHERE id = ?");
        } else {
            $stmt = $pdo->prepare("UPDATE books SET is_active = 0 WHERE id = ?");
        }
        $stmt->execute([$id]);
        echo json_encode(["success" => true, "message" => "Item deleted."]);
    } elseif ($action === 'restockItem') {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = (int) ($data['id'] ?? 0);
        $qty = (int) ($data['qty'] ?? 0);
        $source = $data['source_table'] ?? 'books';

        if (!$id || $qty < 1) {
            echo json_encode(["success" => false, "error" => "Invalid restock data."]);
            exit;
        }

        if ($source === 'inventory_items') {
            $stmt = $pdo->prepare("UPDATE inventory_items SET quantity = quantity + ? WHERE id = ? AND is_active = 1");
        } else {
            $stmt = $pdo->prepare("UPDATE books SET stock_qty = stock_qty + ? WHERE id = ? AND is_active = 1");
        }
        $stmt->execute([$qty, $id]);

        if ($stmt->rowCount() === 0) {
            echo json_encode(["success" => false, "error" => "Item not found or already inactive."]);
            exit;
        }
        echo json_encode(["success" => true, "message" => "Stock updated!"]);
    } else {
        echo json_encode(["success" => false, "error" => "Invalid action."]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
