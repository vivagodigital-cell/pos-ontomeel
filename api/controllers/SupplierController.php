<?php
// api/controllers/SupplierController.php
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

// books.supplier_id is added on first run (DDL must run outside any transaction)
try {
    pc_ensure_supplier_schema($pdo);
} catch (Exception $e) {
    error_log('Supplier schema check failed: ' . $e->getMessage());
}

$action = $_GET['action'] ?? '';

try {
    if ($action === 'listSuppliers') {
        $stmt = $pdo->query("SELECT * FROM suppliers ORDER BY name ASC");
        echo json_encode(['success' => true, 'suppliers' => $stmt->fetchAll()]);
    }
    elseif ($action === 'saveSupplier') {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? null;
        $name = trim($data['name'] ?? '');
        $contact = trim($data['contact'] ?? '');
        $email = trim($data['email'] ?? '');
        $address = trim($data['address'] ?? '');

        $name = trim(preg_replace('/\s+/u', ' ', $name));
        if (empty($name))
            throw new Exception("Supplier name is required.");

        // Same name twice splits one supplier's books, purchases and due into two records
        $dup = $pdo->prepare("SELECT id FROM suppliers WHERE LOWER(TRIM(name)) = LOWER(?) AND id != ? LIMIT 1");
        $dup->execute([$name, (int)$id]);
        if ($dup->fetchColumn()) {
            throw new Exception("A supplier named \"$name\" already exists.");
        }

        if ($id) {
            $oldStmt = $pdo->prepare("SELECT name FROM suppliers WHERE id = ?");
            $oldStmt->execute([$id]);
            $oldName = $oldStmt->fetchColumn();

            $stmt = $pdo->prepare("UPDATE suppliers SET name = ?, contact = ?, email = ?, address = ? WHERE id = ?");
            $stmt->execute([$name, $contact, $email, $address, $id]);

            // Keep purchases, books, and inventory in sync
            $pdo->prepare("UPDATE purchases SET supplier_name = ? WHERE supplier_id = ?")->execute([$name, $id]);
            $pdo->prepare("UPDATE books SET supplier_name = ? WHERE supplier_id = ?")->execute([$name, $id]);
            $pdo->prepare("UPDATE inventory_items SET supplier_name = ? WHERE supplier_id = ?")->execute([$name, $id]);
            if (!empty($oldName) && $oldName !== $name) {
                $pdo->prepare("UPDATE purchases SET supplier_name = ? WHERE supplier_name = ?")->execute([$name, $oldName]);
                $pdo->prepare("UPDATE books SET supplier_name = ? WHERE supplier_name = ?")->execute([$name, $oldName]);
                $pdo->prepare("UPDATE inventory_items SET supplier_name = ? WHERE supplier_name = ?")->execute([$name, $oldName]);
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact, email, address) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $contact, $email, $address]);
            $id = (int)$pdo->lastInsertId();
            // Link products that already carry this exact supplier name
            pc_link_suppliers_by_name($pdo);
        }
        echo json_encode(['success' => true, 'id' => (int)$id, 'name' => $name]);
    }
    elseif ($action === 'deleteSupplier') {
        $id = $_GET['id'] ?? null;
        if (!$id) throw new Exception("ID required.");
        $id = (int)$id;

        $sup = $pdo->prepare("SELECT name, total_due FROM suppliers WHERE id = ?");
        $sup->execute([$id]);
        $supRow = $sup->fetch();
        if (!$supRow) throw new Exception("Supplier not found.");

        $count = function ($sql, array $params) use ($pdo) {
            $st = $pdo->prepare($sql);
            $st->execute($params);
            return (int)$st->fetchColumn();
        };
        $reasons = [];
        $n = $count("SELECT COUNT(*) FROM purchases WHERE supplier_id = ?", [$id]);
        if ($n) $reasons[] = "$n purchase(s)";
        $n = $count("SELECT COUNT(*) FROM supplier_payments WHERE supplier_id = ?", [$id]);
        if ($n) $reasons[] = "$n payment(s)";
        if (abs((float)$supRow['total_due']) >= 0.01) $reasons[] = "due BDT " . number_format((float)$supRow['total_due'], 2);
        $n = $count("SELECT COUNT(*) FROM books WHERE is_active = 1 AND (supplier_id = ? OR supplier_name = ?)", [$id, $supRow['name']]);
        if ($n) $reasons[] = "$n book(s)";
        $n = $count("SELECT COUNT(*) FROM inventory_items WHERE is_active = 1 AND (supplier_id = ? OR supplier_name = ?)", [$id, $supRow['name']]);
        if ($n) $reasons[] = "$n product(s)";
        if ($reasons) {
            throw new Exception("Cannot delete \"{$supRow['name']}\": it has " . implode(', ', $reasons) . ". Its history must stay linked.");
        }

        $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
    }
    elseif ($action === 'listExternalBorrows') {
        $stmt = $pdo->query("SELECT * FROM external_borrows ORDER BY due_date ASC");
        echo json_encode(['success' => true, 'borrows' => $stmt->fetchAll()]);
    }
    elseif ($action === 'saveExternalBorrow') {
        $data = json_decode(file_get_contents('php://input'), true);
        $lib = $data['library_name'] ?? '';
        $title = $data['book_title'] ?? '';
        $author = $data['author'] ?? '';
        $borrow = $data['borrow_date'] ?? date('Y-m-d');
        $due = $data['due_date'] ?? '';

        if (empty($lib) || empty($title) || empty($due))
            throw new Exception("Required fields missing.");

        $stmt = $pdo->prepare("INSERT INTO external_borrows (library_name, book_title, author, borrow_date, due_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$lib, $title, $author, $borrow, $due]);
        echo json_encode(['success' => true]);
    }
    elseif ($action === 'getSupplierBooks') {
        // Combine purchase history and current inventory for a complete overview
        $sql = "SELECT supplier_name, SUM(item_count) as item_count, SUM(total_value) as inventory_value
                FROM (
                    -- 1. From Purchase Records (The primary source of procurement history)
                    SELECT COALESCE(s.name, p.supplier_name) as supplier_name, COUNT(DISTINCT pi.item_name) as item_count, SUM(pi.total_item_cost) as total_value
                    FROM purchase_items pi
                    JOIN purchases p ON pi.purchase_id = p.id
                    LEFT JOIN suppliers s ON p.supplier_id = s.id
                    WHERE (p.supplier_name IS NOT NULL AND p.supplier_name != '') OR p.supplier_id IS NOT NULL
                    GROUP BY COALESCE(s.name, p.supplier_name)

                    UNION ALL

                    -- 2. From Books table (To catch legacy data or items added via other means not in purchases)
                    SELECT b.supplier_name, COUNT(*) as item_count, SUM(COALESCE(b.purchase_price, 0) * COALESCE(b.stock_qty, 0)) as total_value 
                    FROM books b
                    WHERE b.supplier_name IS NOT NULL AND b.supplier_name != '' 
                    AND NOT EXISTS (
                        SELECT 1 FROM purchase_items pi 
                        JOIN purchases p ON pi.purchase_id = p.id 
                        LEFT JOIN suppliers s ON p.supplier_id = s.id
                        WHERE (p.supplier_name = b.supplier_name OR s.name = b.supplier_name)
                        AND (pi.isbn = b.isbn OR pi.item_name = b.title)
                    )
                    GROUP BY b.supplier_name
                    
                    UNION ALL

                    -- 3. From Inventory items
                    SELECT supplier_name, COUNT(*) as item_count, SUM(COALESCE(unit_cost, 0) * COALESCE(quantity, 0)) as total_value 
                    FROM inventory_items 
                    WHERE supplier_name IS NOT NULL AND supplier_name != ''
                    AND NOT EXISTS (
                        SELECT 1 FROM purchase_items pi 
                        JOIN purchases p ON pi.purchase_id = p.id 
                        LEFT JOIN suppliers s ON p.supplier_id = s.id
                        WHERE (p.supplier_name = supplier_name OR s.name = supplier_name)
                        AND pi.item_name = item_name
                    )
                    GROUP BY supplier_name
                ) as combined
                GROUP BY supplier_name 
                ORDER BY supplier_name ASC";
        $stmt = $pdo->query($sql);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    }
    elseif ($action === 'getBooksBySupplier') {
        $id = !empty($_GET['id']) ? intval($_GET['id']) : null;
        $name = trim($_GET['name'] ?? '');

        if (empty($name) && empty($id))
            throw new Exception("Supplier identifier is required.");

        $allNames = [];
        if (!empty($name)) {
            $allNames[] = $name;
        }

        $officialName = null;
        if ($id) {
            $supStmt = $pdo->prepare("SELECT name FROM suppliers WHERE id = ?");
            $supStmt->execute([$id]);
            $officialName = $supStmt->fetchColumn();
            if ($officialName) {
                $allNames[] = $officialName;
            }
            $pNameStmt = $pdo->prepare("SELECT DISTINCT supplier_name FROM purchases WHERE supplier_id = ? AND supplier_name IS NOT NULL AND supplier_name != ''");
            $pNameStmt->execute([$id]);
            $histNames = $pNameStmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($histNames as $hn) {
                $allNames[] = $hn;
            }
        } elseif (!empty($name)) {
            $sIdStmt = $pdo->prepare("SELECT id, name FROM suppliers WHERE name = ? OR TRIM(name) = ? OR name LIKE ?");
            $sIdStmt->execute([$name, $name, '%' . $name . '%']);
            $sRow = $sIdStmt->fetch();
            if ($sRow) {
                $id = $sRow['id'];
                $officialName = $sRow['name'];
                $allNames[] = $officialName;
                $pNameStmt = $pdo->prepare("SELECT DISTINCT supplier_name FROM purchases WHERE supplier_id = ? AND supplier_name IS NOT NULL AND supplier_name != ''");
                $pNameStmt->execute([$id]);
                $histNames = $pNameStmt->fetchAll(PDO::FETCH_COLUMN);
                foreach ($histNames as $hn) {
                    $allNames[] = $hn;
                }
            }
        }

        $allNames = array_values(array_unique(array_filter(array_map('trim', $allNames))));
        if (empty($allNames) && !empty($name)) {
            $allNames[] = $name;
        }

        // Auto-heal purchases supplier_name if official name is known
        if ($id && !empty($officialName)) {
            $pdo->prepare("UPDATE purchases SET supplier_name = ? WHERE supplier_id = ? AND (supplier_name != ? OR supplier_name IS NULL)")
                ->execute([$officialName, $id, $officialName]);
        }

        $namePlaceholders = implode(',', array_fill(0, count($allNames), '?'));
        
        if ($id) {
            $purchaseWhere = "(p.supplier_id = ? OR p.supplier_name IN ($namePlaceholders))";
            $purchaseParams = array_merge([$id], $allNames);
        } else {
            $purchaseWhere = "p.supplier_name IN ($namePlaceholders)";
            $purchaseParams = $allNames;
        }

        $booksWhere = "b.supplier_name IN ($namePlaceholders)";
        $invWhere = "i.supplier_name IN ($namePlaceholders)";
        $linkParams = $allNames;
        if ($id) {
            $booksWhere = "(b.supplier_id = ? OR b.supplier_name IN ($namePlaceholders))";
            $invWhere = "(i.supplier_id = ? OR i.supplier_name IN ($namePlaceholders))";
            $linkParams = array_merge([$id], $allNames);
        }

        $sql = "SELECT title, author, category_name, purchase_price, purchased_qty, stock_qty, total_value FROM (
                    -- 1. Items from Purchase History
                    SELECT 
                        (pi.item_name COLLATE utf8mb4_unicode_ci) as title, 
                        COALESCE(MAX(b.author), '') as author, 
                        COALESCE(MAX(c.name), MAX(p.category), 'General') as category_name, 
                        ROUND(AVG(pi.unit_cost), 2) as purchase_price, 
                        SUM(pi.quantity) as purchased_qty,
                        COALESCE(MAX(b.stock_qty), MAX(i.quantity), 0) as stock_qty,
                        SUM(pi.total_item_cost) as total_value 
                    FROM purchase_items pi
                    JOIN purchases p ON pi.purchase_id = p.id
                    LEFT JOIN books b ON ((pi.isbn COLLATE utf8mb4_unicode_ci = b.isbn COLLATE utf8mb4_unicode_ci AND pi.isbn != '') OR (pi.item_name COLLATE utf8mb4_unicode_ci = b.title COLLATE utf8mb4_unicode_ci AND (pi.isbn IS NULL OR pi.isbn = '')))
                    LEFT JOIN categories c ON b.category_id = c.id
                    LEFT JOIN inventory_items i ON (pi.item_name COLLATE utf8mb4_unicode_ci = i.item_name COLLATE utf8mb4_unicode_ci AND (pi.isbn COLLATE utf8mb4_unicode_ci = i.barcode COLLATE utf8mb4_unicode_ci OR pi.isbn IS NULL OR pi.isbn = ''))
                    WHERE $purchaseWhere
                    GROUP BY pi.item_name
                    
                    UNION ALL

                    -- 2. Legacy items from Books not in purchases
                    SELECT 
                        (b.title COLLATE utf8mb4_unicode_ci) as title, 
                        (b.author COLLATE utf8mb4_unicode_ci) as author, 
                        (COALESCE(c.name, 'Books') COLLATE utf8mb4_unicode_ci) as category_name, 
                        COALESCE(b.purchase_price, 0) as purchase_price, 
                        0 as purchased_qty,
                        COALESCE(b.stock_qty, 0) as stock_qty, 
                        (COALESCE(b.purchase_price, 0) * COALESCE(b.stock_qty, 0)) as total_value 
                    FROM books b
                    LEFT JOIN categories c ON b.category_id = c.id
                    WHERE $booksWhere
                    AND NOT EXISTS (
                        SELECT 1 FROM purchase_items pi 
                        JOIN purchases p ON pi.purchase_id = p.id 
                        WHERE $purchaseWhere
                        AND (pi.isbn COLLATE utf8mb4_unicode_ci = b.isbn COLLATE utf8mb4_unicode_ci OR pi.item_name COLLATE utf8mb4_unicode_ci = b.title COLLATE utf8mb4_unicode_ci)
                    )

                    UNION ALL

                    -- 3. Legacy items from Inventory Items
                    SELECT 
                        (i.item_name COLLATE utf8mb4_unicode_ci) as title, 
                        ('' COLLATE utf8mb4_unicode_ci) as author, 
                        (COALESCE(c.name, 'General') COLLATE utf8mb4_unicode_ci) as category_name, 
                        COALESCE(i.unit_cost, 0) as purchase_price, 
                        0 as purchased_qty,
                        COALESCE(i.quantity, 0) as stock_qty, 
                        (COALESCE(i.unit_cost, 0) * COALESCE(i.quantity, 0)) as total_value 
                    FROM inventory_items i 
                    LEFT JOIN categories c ON i.item_type = c.id
                    WHERE $invWhere
                    AND NOT EXISTS (
                        SELECT 1 FROM purchase_items pi 
                        JOIN purchases p ON pi.purchase_id = p.id 
                        WHERE $purchaseWhere 
                        AND pi.item_name COLLATE utf8mb4_unicode_ci = i.item_name COLLATE utf8mb4_unicode_ci
                    )
                ) as combined 
                ORDER BY title ASC";
        
        $params = array_merge(
            $purchaseParams,
            $linkParams,
            $purchaseParams,
            $linkParams,
            $purchaseParams
        );

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['success' => true, 'books' => $stmt->fetchAll()]);
    }
    elseif ($action === 'receiveInventory') {
        $data = json_decode(file_get_contents('php://input'), true);
        $supplierId = $data['supplierId'] ?? null;
        $title = $data['title'] ?? '';
        $author = $data['author'] ?? '';
        $qty = intval($data['qty'] ?? 0);
        $cost = floatval($data['cost'] ?? 0);
        $sale = floatval($data['sale'] ?? 0);
        $isbn = trim($data['isbn'] ?? '');

        if (empty($isbn)) {
            $isbn = date('ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        }

        if (!$supplierId || empty($title) || $qty <= 0)
            throw new Exception("Required data missing.");

        // 1. Get Supplier Name
        $stmt = $pdo->prepare("SELECT name FROM suppliers WHERE id = ?");
        $stmt->execute([$supplierId]);
        $supplier = $stmt->fetch();
        if (!$supplier)
            throw new Exception("Supplier not found.");

        $pdo->beginTransaction();
        try {
            // 2. Check if book exists (by title and author)
            $stmt = $pdo->prepare("SELECT id, stock_qty FROM books WHERE title = ? AND author = ?");
            $stmt->execute([$title, $author]);
            $existing = $stmt->fetch();

            // Get Category ID for 'Books'
            $getCat = $pdo->prepare("SELECT id FROM categories WHERE name = 'Books' OR slug = 'books'");
            $getCat->execute();
            $category_id = $getCat->fetchColumn();

            if ($existing) {
                // Update existing
                $newQty = $existing['stock_qty'] + $qty;
                $stmt = $pdo->prepare("UPDATE books SET stock_qty = ?, purchase_price = ?, sell_price = ?, supplier_id = ?, supplier_name = ? WHERE id = ?");
                $stmt->execute([$newQty, $cost, $sale, $supplierId, $supplier['name'], $existing['id']]);
            }
            else {
                // Insert new book into books table
                $stmt = $pdo->prepare("INSERT INTO books (title, author, isbn, stock_qty, purchase_price, sell_price, supplier_id, supplier_name, item_type, category_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Book', ?)");
                $stmt->execute([$title, $author, $isbn, $qty, $cost, $sale, $supplierId, $supplier['name'], $category_id]);
            }

            // 3. Create a Purchase Record for History
            $totalCost = $cost * $qty;
            $stmt = $pdo->prepare("INSERT INTO purchases 
                (supplier_id, supplier_name, category, total_amount, paid_amount, payment_method, payment_status, purchase_date, note)
                VALUES (?, ?, 'Books', ?, 0, 'Due', 'Unpaid', CURDATE(), 'Direct inventory collection')");
            $stmt->execute([$supplierId, $supplier['name'], $totalCost]);
            $purchaseId = $pdo->lastInsertId();

            $stmt = $pdo->prepare("INSERT INTO purchase_items (purchase_id, item_name, isbn, unit_cost, quantity, total_item_cost) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$purchaseId, $title, $isbn, $cost, $qty, $totalCost]);

            // 4. Update Supplier Due
            $stmt = $pdo->prepare("UPDATE suppliers SET total_due = total_due + ? WHERE id = ?");
            $stmt->execute([$totalCost, $supplierId]);

            $pdo->commit();
            echo json_encode(['success' => true]);
        }
        catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
    elseif ($action === 'recordPayment') {
        $data = json_decode(file_get_contents('php://input'), true);
        $supplierId = $data['supplierId'] ?? null;
        $amount = floatval($data['amount'] ?? 0);
        $method = $data['method'] ?? 'Cash';
        $notes = $data['notes'] ?? '';

        if (!$supplierId || $amount <= 0)
            throw new Exception("Invalid payment data.");

        $pdo->beginTransaction();
        try {
            // 1. Log Payment
            $stmt = $pdo->prepare("INSERT INTO supplier_payments (supplier_id, amount, method, notes) VALUES (?, ?, ?, ?)");
            $stmt->execute([$supplierId, $amount, $method, $notes]);

            // 2. Reduce Due
            $stmt = $pdo->prepare("UPDATE suppliers SET total_due = total_due - ? WHERE id = ?");
            $stmt->execute([$amount, $supplierId]);

            $pdo->commit();
            echo json_encode(['success' => true]);
        }
        catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
    elseif ($action === 'setupPurchaseTable') {
        // Master Purchase Summary table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `purchases` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `supplier_id` INT DEFAULT NULL,
            `supplier_name` VARCHAR(200) DEFAULT NULL,
            `category` VARCHAR(100) DEFAULT 'General',
            `total_amount` DECIMAL(12,2) DEFAULT 0.00,
            `paid_amount` DECIMAL(12,2) DEFAULT 0.00,
            `payment_status` ENUM('Unpaid','Partial','Paid') DEFAULT 'Unpaid',
            `payment_method` VARCHAR(50) DEFAULT 'Cash',
            `note` TEXT DEFAULT NULL,
            `purchase_date` DATE NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Purchase Items detail table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `purchase_items` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `purchase_id` INT NOT NULL,
            `item_name` VARCHAR(255) NOT NULL,
            `isbn` VARCHAR(100) DEFAULT NULL,
            `unit_cost` DECIMAL(12,2) DEFAULT 0.00,
            `quantity` INT DEFAULT 1,
            `total_item_cost` DECIMAL(12,2) DEFAULT 0.00,
            FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Dynamic categories table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `item_categories` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL UNIQUE,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Insert default categories if none exist in main categories table
        $count = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
        if ($count == 0) {
            $pdo->exec("INSERT INTO categories (name, slug) VALUES 
                ('Books', 'books'), 
                ('Stationery', 'stationery'), 
                ('Furniture', 'furniture'), 
                ('General', 'general')");
        }

        // Generic inventory items table (non-books)
        $pdo->exec("CREATE TABLE IF NOT EXISTS `inventory_items` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `item_name` VARCHAR(255) NOT NULL,
            `item_type` INT DEFAULT NULL,
            `quantity` INT DEFAULT 0,
            `unit_cost` DECIMAL(10,2) DEFAULT 0.00,
            `sell_price` DECIMAL(10,2) DEFAULT 0.00,
            `supplier_id` INT DEFAULT NULL,
            `supplier_name` VARCHAR(200) DEFAULT NULL,
            `barcode` VARCHAR(100) DEFAULT NULL,
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Supplier Payments table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `supplier_payments` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `supplier_id` INT NOT NULL,
            `amount` DECIMAL(12,2) NOT NULL,
            `method` VARCHAR(50) DEFAULT 'Cash',
            `notes` TEXT DEFAULT NULL,
            `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        echo json_encode(['success' => true, 'message' => 'Schema updated successfully!']);
    }
    elseif ($action === 'listCategories') {
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
        echo json_encode(['success' => true, 'categories' => $stmt->fetchAll()]);
    }
    elseif ($action === 'saveCategory') {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? null;
        $name = trim($data['name'] ?? '');
        if (empty($name)) throw new Exception("Category name is required.");

        // Generate slug from name
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

        if ($id) {
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
            $stmt->execute([$name, $slug, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
            $stmt->execute([$name, $slug]);
        }
        echo json_encode(['success' => true]);
    }
    elseif ($action === 'deleteCategory') {
        $id = $_GET['id'] ?? null;
        if (!$id) throw new Exception("ID missing.");
        
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
    }
    elseif ($action === 'savePurchaseRecord') {
        $data = json_decode(file_get_contents('php://input'), true);

        $id = $data['id'] ?? null;
        $supplierIdRaw = $data['supplier_id'] ?? null;
        $supplierId = ($supplierIdRaw && $supplierIdRaw !== '') ? intval($supplierIdRaw) : null;
        $category = $data['category'] ?? 'General';
        $purchaseDate = $data['purchase_date'] ?? date('Y-m-d');
        $payMethod = $data['payment_method'] ?? 'Cash';
        $paidAmount = floatval($data['paid_amount'] ?? 0);
        $note = $data['note'] ?? '';
        $items = $data['items'] ?? [];

        if (empty($items))
            throw new Exception("Please add at least one item.");

        $pdo->beginTransaction();
        try {
            // 0. If Editing, reverse old stock and due
            if ($id) {
                $stmt = $pdo->prepare("SELECT * FROM purchases WHERE id = ?");
                $stmt->execute([$id]);
                $oldP = $stmt->fetch();
                if ($oldP) {
                    // Reverse Supplier Due
                    if ($oldP['supplier_id']) {
                        $oldDue = floatval($oldP['total_amount']) - floatval($oldP['paid_amount']);
                        if ($oldDue > 0) {
                            $pdo->prepare("UPDATE suppliers SET total_due = GREATEST(0, total_due - ?) WHERE id = ?")->execute([$oldDue, $oldP['supplier_id']]);
                        }
                    }
                    // Reverse Stock
                    $stmt = $pdo->prepare("SELECT * FROM purchase_items WHERE purchase_id = ?");
                    $stmt->execute([$id]);
                    $oldItems = $stmt->fetchAll();
                    foreach ($oldItems as $oi) {
                        $pdo->prepare("UPDATE books SET stock_qty = GREATEST(0, stock_qty - ?) WHERE (isbn = ? AND isbn != '') OR (title = ? AND (isbn IS NULL OR isbn = ''))")
                            ->execute([$oi['quantity'], $oi['isbn'], $oi['item_name']]);
                        $pdo->prepare("UPDATE inventory_items SET quantity = GREATEST(0, quantity - ?) WHERE item_name = ?")
                            ->execute([$oi['quantity'], $oi['item_name']]);
                    }
                    // Clear old items
                    $pdo->prepare("DELETE FROM purchase_items WHERE purchase_id = ?")->execute([$id]);
                }
            }

            // 1. Calculate Grand Total
            $grandTotal = 0;
            foreach ($items as $item) {
                $grandTotal += (floatval($item['unit_cost']) * intval($item['quantity']));
            }

            // 2. Determine Payment Status
            $payStatus = 'Unpaid';
            if ($paidAmount >= $grandTotal) $payStatus = 'Paid';
            elseif ($paidAmount > 0) $payStatus = 'Partial';

            // 3. Resolve Supplier Name
            $supplierName = null;
            if ($supplierId) {
                $s = $pdo->prepare("SELECT name FROM suppliers WHERE id = ?");
                $s->execute([$supplierId]);
                $row = $s->fetch();
                $supplierName = $row ? $row['name'] : null;
            }

            // 4. Insert or Update Master Purchase Record
            if ($id) {
                $stmt = $pdo->prepare("UPDATE purchases SET supplier_id = ?, supplier_name = ?, category = ?, total_amount = ?, paid_amount = ?, payment_method = ?, payment_status = ?, purchase_date = ?, note = ? WHERE id = ?");
                $stmt->execute([$supplierId, $supplierName, $category, $grandTotal, $paidAmount, $payMethod, $payStatus, $purchaseDate, $note, $id]);
                $purchaseId = $id;
            } else {
                $stmt = $pdo->prepare("INSERT INTO purchases 
                    (supplier_id, supplier_name, category, total_amount, paid_amount, payment_method, payment_status, purchase_date, note)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$supplierId, $supplierName, $category, $grandTotal, $paidAmount, $payMethod, $payStatus, $purchaseDate, $note]);
                $purchaseId = $pdo->lastInsertId();
            }

            // 5. Process Items
            foreach ($items as $index => $item) {
                $p_name = trim($item['name'] ?? '');
                $p_isbn = trim($item['isbn'] ?? '');
                $p_author = trim($item['author'] ?? '');
                
                // Auto-generate SKU/Barcode if empty
                if (empty($p_isbn)) {
                    $p_isbn = date('ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
                    // Update the item object so step 7 uses the same ISBN
                    $items[$index]['isbn'] = $p_isbn; 
                }
                
                $p_cost = floatval($item['unit_cost'] ?? 0);
                $p_qty = intval($item['quantity'] ?? 1);
                $p_total = $p_cost * $p_qty;
                if (empty($p_name)) continue;

                // A. Insert into purchase_items
                $stmt = $pdo->prepare("INSERT INTO purchase_items (purchase_id, item_name, author, isbn, unit_cost, quantity, total_item_cost) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$purchaseId, $p_name, $p_author, $p_isbn, $p_cost, $p_qty, $p_total]);
            }

            // 6. Update Supplier Due if balance exists
            if ($supplierId && $grandTotal > $paidAmount) {
                $due = $grandTotal - $paidAmount;
                $pdo->prepare("UPDATE suppliers SET total_due = total_due + ? WHERE id = ?")->execute([$due, $supplierId]);
            }

            // 7. Update Stock if enabled
            $updateStock = (bool)($data['update_stock'] ?? true);
            if ($updateStock) {
                foreach ($items as $item) {
                    $p_name = trim($item['name'] ?? '');
                    $p_isbn = trim($item['isbn'] ?? ''); // This will now be the generated one if it was empty
                    $p_author = trim($item['author'] ?? '');
                    $p_cost = floatval($item['unit_cost'] ?? 0);
                    $p_qty = intval($item['quantity'] ?? 1);

                    // Re-resolve category ID for stock update
                    $getCat = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
                    $getCat->execute([$category]);
                    $category_id = $getCat->fetchColumn();
                    if (!$category_id) {
                        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $category)));
                        $insCat = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
                        $insCat->execute([$category, $slug]);
                        $category_id = $pdo->lastInsertId();
                    }

                    $catLower = strtolower($category);
                    if ($catLower === 'book' || $catLower === 'books' || str_contains($catLower, 'book')) {
                        $existing = null;
                        if (!empty($p_isbn)) {
                            $check = $pdo->prepare("SELECT id, stock_qty FROM books WHERE isbn = ?");
                            $check->execute([$p_isbn]);
                            $existing = $check->fetch();
                        }
                        if (!$existing && !empty($p_name)) {
                            $check = $pdo->prepare("SELECT id, stock_qty FROM books WHERE title = ? AND (isbn IS NULL OR isbn = '')");
                            $check->execute([$p_name]);
                            $existing = $check->fetch();
                        }
                        if ($existing) {
                            $newQty = $existing['stock_qty'] + $p_qty;
                            if (!empty($p_author)) {
                                $pdo->prepare("UPDATE books SET stock_qty = ?, purchase_price = ?, author = ?, supplier_id = ?, supplier_name = ?, item_type = ?, category_id = ? WHERE id = ?")
                                    ->execute([$newQty, $p_cost, $p_author, $supplierId, $supplierName, $category, $category_id, $existing['id']]);
                            } else {
                                $pdo->prepare("UPDATE books SET stock_qty = ?, purchase_price = ?, supplier_id = ?, supplier_name = ?, item_type = ?, category_id = ? WHERE id = ?")
                                    ->execute([$newQty, $p_cost, $supplierId, $supplierName, $category, $category_id, $existing['id']]);
                            }
                        } else {
                            $pdo->prepare("INSERT INTO books (title, author, isbn, item_type, category_id, stock_qty, purchase_price, sell_price, supplier_id, supplier_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                                ->execute([$p_name, $p_author ?: null, $p_isbn, $category, $category_id, $p_qty, $p_cost, $p_cost, $supplierId, $supplierName]);
                        }
                    } else {
                        $check = $pdo->prepare("SELECT id, quantity FROM inventory_items WHERE item_name = ?");
                        $check->execute([$p_name]);
                        $existing = $check->fetch();
                        if ($existing) {
                            $newQty = $existing['quantity'] + $p_qty;
                            $pdo->prepare("UPDATE inventory_items SET quantity = ?, unit_cost = ?, supplier_id = ?, supplier_name = ?, item_type = ? WHERE id = ?")
                                ->execute([$newQty, $p_cost, $supplierId, $supplierName, $category_id, $existing['id']]);
                        } else {
                            $pdo->prepare("INSERT INTO inventory_items (item_name, item_type, quantity, unit_cost, sell_price, supplier_id, supplier_name, barcode) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                                ->execute([$p_name, $category_id, $p_qty, $p_cost, $p_cost, $supplierId, $supplierName, $p_isbn]);
                        }
                    }
                }
            }

            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Multi-item purchase recorded!']);
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
    elseif ($action === 'listPurchaseRecords') {
        $supplierId = $_GET['supplier_id'] ?? null;
        if ($supplierId) {
            $stmt = $pdo->prepare("SELECT * FROM purchases WHERE supplier_id = ? ORDER BY purchase_date DESC, id DESC");
            $stmt->execute([$supplierId]);
        }
        else {
            $stmt = $pdo->query("SELECT * FROM purchases ORDER BY purchase_date DESC, id DESC");
        }
        echo json_encode(['success' => true, 'records' => $stmt->fetchAll()]);
    }
    elseif ($action === 'getPurchaseDetails') {
        $id = $_GET['id'] ?? null;
        if (!$id) throw new Exception("ID required.");

        $stmt = $pdo->prepare("SELECT * FROM purchases WHERE id = ?");
        $stmt->execute([$id]);
        $purchase = $stmt->fetch();

        $stmt = $pdo->prepare("SELECT * FROM purchase_items WHERE purchase_id = ?");
        $stmt->execute([$id]);
        $items = $stmt->fetchAll();

        echo json_encode(['success' => true, 'purchase' => $purchase, 'items' => $items]);
    }
    elseif ($action === 'deletePurchase') {
        $id = $_GET['id'] ?? null;
        if (!$id) throw new Exception("ID required.");

        $pdo->beginTransaction();
        try {
            // 1. Get the purchase record
            $stmt = $pdo->prepare("SELECT * FROM purchases WHERE id = ?");
            $stmt->execute([$id]);
            $purchase = $stmt->fetch();
            if (!$purchase) throw new Exception("Purchase record not found.");

            // 2. Get the items to reverse stock
            $stmt = $pdo->prepare("SELECT * FROM purchase_items WHERE purchase_id = ?");
            $stmt->execute([$id]);
            $items = $stmt->fetchAll();

            foreach ($items as $item) {
                $name = $item['item_name'];
                $isbn = $item['isbn'];
                $qty = $item['quantity'];

                // Attempt to reverse stock in books
                $stmt = $pdo->prepare("UPDATE books SET stock_qty = GREATEST(0, stock_qty - ?) WHERE (isbn = ? AND isbn != '') OR (title = ? AND (isbn IS NULL OR isbn = ''))");
                $stmt->execute([$qty, $isbn, $name]);

                // Attempt to reverse stock in inventory_items
                $stmt = $pdo->prepare("UPDATE inventory_items SET quantity = GREATEST(0, quantity - ?) WHERE item_name = ?");
                $stmt->execute([$qty, $name]);
            }

            // 3. Reverse Supplier Due
            if ($purchase['supplier_id']) {
                $dueAdded = floatval($purchase['total_amount']) - floatval($purchase['paid_amount']);
                if ($dueAdded > 0) {
                    $pdo->prepare("UPDATE suppliers SET total_due = GREATEST(0, total_due - ?) WHERE id = ?")
                        ->execute([$dueAdded, $purchase['supplier_id']]);
                }
            }

            // 4. Delete the record (FK will cascade to purchase_items)
            $pdo->prepare("DELETE FROM purchases WHERE id = ?")->execute([$id]);

            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
    elseif ($action === 'findItemBySku') {
        $sku = $_GET['sku'] ?? '';
        if (empty($sku)) throw new Exception("SKU required.");

        // Check books
        $stmt = $pdo->prepare("SELECT title as name, purchase_price as cost, 'book' as type FROM books WHERE isbn = ? LIMIT 1");
        $stmt->execute([$sku]);
        $item = $stmt->fetch();

        if (!$item) {
            // Check inventory_items
            $stmt = $pdo->prepare("SELECT item_name as name, unit_cost as cost, 'general' as type FROM inventory_items WHERE barcode = ? LIMIT 1");
            $stmt->execute([$sku]);
            $item = $stmt->fetch();
        }

        if ($item) {
            echo json_encode(['success' => true, 'item' => $item]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Item not found']);
        }
    }
    elseif ($action === 'listSupplierPayments') {
        $supplierId = $_GET['supplier_id'] ?? null;
        if (!$supplierId) throw new Exception("Supplier ID required.");

        $stmt = $pdo->prepare("SELECT * FROM supplier_payments WHERE supplier_id = ? ORDER BY payment_date DESC, id DESC");
        $stmt->execute([$supplierId]);
        echo json_encode(['success' => true, 'payments' => $stmt->fetchAll()]);
    }
    elseif ($action === 'deletePayment') {
        $id = $_GET['id'] ?? null;
        if (!$id) throw new Exception("ID required.");

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM supplier_payments WHERE id = ?");
            $stmt->execute([$id]);
            $pay = $stmt->fetch();
            if (!$pay) throw new Exception("Payment record not found.");

            $pdo->prepare("UPDATE suppliers SET total_due = total_due + ? WHERE id = ?")->execute([$pay['amount'], $pay['supplier_id']]);
            $pdo->prepare("DELETE FROM supplier_payments WHERE id = ?")->execute([$id]);

            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
