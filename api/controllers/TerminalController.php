<?php
// api/controllers/TerminalController.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../shared/notification_helper.php';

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

try {
    if ($action === 'getBooks') {
        // Fetch books and join with categories for names
        $stmt_b = $pdo->query("SELECT b.id, b.title, b.author, b.isbn, b.sell_price, b.cover_image, b.stock_qty, c.name as category_name, 'Book' as item_type, 0 as _isInventory 
                               FROM books b 
                               LEFT JOIN categories c ON b.category_id = c.id
                               WHERE b.is_active = 1");
        $books = $stmt_b->fetchAll();

        // Fetch generic inventory items, mapping to product structure and joining categories
        $stmt_i = $pdo->query("SELECT i.id, i.item_name as title, '' as author, i.barcode as isbn, i.sell_price, '' as cover_image, i.quantity as stock_qty, c.name as category_name, 'Inventory' as item_type, 1 as _isInventory 
                               FROM inventory_items i 
                               LEFT JOIN categories c ON i.item_type = c.id
                               WHERE i.is_active = 1");
        $items = $stmt_i->fetchAll();

        $all = array_merge($books, $items);
        
        // Grouping to ensure unique items in Terminal display (optional but recommended)
        $grouped = [];
        foreach ($all as $itm) {
            $key = $itm['title'] . ($itm['isbn'] ?? '');
            if (!isset($grouped[$key])) {
                $grouped[$key] = $itm;
            } else {
                $grouped[$key]['stock_qty'] += $itm['stock_qty'];
            }
        }

        echo json_encode(array_values($grouped));
    }
    elseif ($action === 'getStockDeltas') {
        // High-performance lightweight endpoint for periodic POS terminal stock badge updates
        // Avoids re-fetching titles, authors, categories, base images on every polling tick
        $stmt_b = $pdo->query("SELECT id, stock_qty, 0 as _isInventory FROM books WHERE is_active = 1");
        $books = $stmt_b->fetchAll(PDO::FETCH_ASSOC);

        $stmt_i = $pdo->query("SELECT id, quantity as stock_qty, 1 as _isInventory FROM inventory_items WHERE is_active = 1");
        $items = $stmt_i->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'books' => $books,
            'items' => $items
        ]);
    }
    elseif ($action === 'searchMembers') {
        $query = $_GET['q'] ?? '';
        $stmt = $pdo->prepare("SELECT id, membership_id, full_name, acc_balance, email, phone, membership_plan, plan_expire_date FROM members WHERE full_name LIKE ? OR membership_id LIKE ? OR phone LIKE ? LIMIT 10");
        $stmt->execute(["%$query%", "%$query%", "%$query%"]);
        $members = $stmt->fetchAll();
        echo json_encode($members);
    }
    elseif ($action === 'searchBooks') {
        $q = trim($_GET['q'] ?? '');
        if (strlen($q) < 2) {
            echo json_encode([]);
            exit;
        }
        $stmt = $pdo->prepare("
            SELECT id, title, author, isbn, stock_qty, sell_price 
            FROM books 
            WHERE is_active = 1 
              AND is_borrowable = 1 
              AND (title LIKE ? OR isbn LIKE ? OR author LIKE ?) 
            ORDER BY stock_qty DESC, title ASC 
            LIMIT 15
        ");
        $sh = "%$q%";
        $stmt->execute([$sh, $sh, $sh]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
    elseif ($action === 'saveOrder') {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data || empty($data['items'])) {
            throw new Exception("Invalid order data.");
        }

        $pdo->beginTransaction();

        try {
            $invoice_no = 'OTM-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

            // Handle conditional order date (for backdating)
            $orderDateValue = !empty($data['orderDate']) ? $data['orderDate'] : date('Y-m-d H:i:s');

            // Insert into orders table
            $stmt = $pdo->prepare("INSERT INTO orders (invoice_no, member_id, subtotal, discount, total_amount, payment_status, payment_method, order_status, guest_name, guest_phone, guest_email, order_date, staff_id, staff_name, order_type) VALUES (?, ?, ?, ?, ?, 'Paid', ?, 'Delivered', ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $invoice_no,
                $data['memberId'] ?? null,
                $data['subtotal'] ?? ($data['total'] ?? 0),
                $data['discount'] ?? 0,
                $data['total'] ?? 0,
                $data['paymentMethod'] ?? 'Cash',
                $data['guestName'] ?? null,
                $data['guestPhone'] ?? null,
                $data['guestEmail'] ?? null,
                $orderDateValue,
                $data['staffId'] ?? null,
                $data['staffName'] ?? 'Admin',
                $data['orderType'] ?? 'Sale'
            ]);

            $order_id = $pdo->lastInsertId();

            // Group items to handle duplicates gracefully and respect quantities from frontend
            $groupedItems = [];
            foreach ($data['items'] as $item) {
                // Use composite key to avoid ID collisions between books and inventory
                $isInv = isset($item['_isInventory']) && $item['_isInventory'] == 1;
                $key = ($isInv ? 'inv_' : 'book_') . $item['id'];
                
                if (!isset($groupedItems[$key])) {
                    $groupedItems[$key] = $item;
                    $groupedItems[$key]['purchase_qty'] = 0;
                }
                $groupedItems[$key]['purchase_qty'] += (int)($item['qty'] ?? 1);
            }

            // Insert items and decrease stock
            foreach ($groupedItems as $item) {
                $price = $item['sell_price'] ?? $item['price'] ?? 0;
                $qty = $item['purchase_qty'];
                $total_price = $price * $qty;
                $item_type = $item['item_type'] ?? 'Book';
                $isInv = isset($item['_isInventory']) && $item['_isInventory'] == 1;

                // Insert order item
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, book_id, quantity, unit_price, total_price, item_type) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$order_id, $item['id'], $qty, $price, $total_price, $item_type]);

                // Update stock based on type
                if ($isInv) {
                    $stmt = $pdo->prepare("UPDATE inventory_items SET quantity = quantity - ? WHERE id = ?");
                } else {
                    $stmt = $pdo->prepare("UPDATE books SET stock_qty = stock_qty - ? WHERE id = ?");
                }
                $stmt->execute([$qty, $item['id']]);
            }

            // Record transaction for members OR handling Guest Email Notification
            if ($data['memberId']) {
                $stmt = $pdo->prepare("INSERT INTO transactions (member_id, amount, type, description, reference_id) VALUES (?, ?, 'Purchase', 'Book purchase at terminal', ?)");
                $stmt->execute([$data['memberId'], $data['total'], $invoice_no]);

                // Handle Member Wallet/Fund deduction if used in split payment
                $walletAmount = floatval($data['walletAmount'] ?? 0);
                if ($walletAmount > 0) {
                    // Re-verify balance using a row lock for safety
                    $stmt = $pdo->prepare("SELECT acc_balance FROM members WHERE id = ? FOR UPDATE");
                    $stmt->execute([$data['memberId']]);
                    $balance = $stmt->fetchColumn();

                    if ($balance < $walletAmount) {
                        throw new Exception("Insufficient member balance for fund allocation. Available: BDT $balance");
                    }

                    $stmt = $pdo->prepare("UPDATE members SET acc_balance = acc_balance - ? WHERE id = ?");
                    $stmt->execute([$walletAmount, $data['memberId']]);
                }

                // Send Email Notification for Members
                $mStmt = $pdo->prepare("SELECT full_name, email, phone FROM members WHERE id = ?");
                $mStmt->execute([$data['memberId']]);
                $member = $mStmt->fetch();

                if ($member && !empty($member['email'])) {
                    $notif_payload = [
                        'name' => $member['full_name'],
                        'invoice_no' => $invoice_no,
                        'amount' => $data['total'],
                        'address' => 'In-person purchase at POS Terminal'
                    ];
                    queueNotification($pdo, $member['email'], 'order_placed', $notif_payload);
                }

                // Prepare SMS Notification details for Member
                if ($member && !empty($member['phone'])) {
                    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
                    $host = $_SERVER['HTTP_HOST'] ?? 'ontomeel.com';
                    $baseUrl = getenv('BULKSMS_BASE_URL') ?: "$protocol://$host";
                    $link = $baseUrl . '/' . $invoice_no;
                    $sms_phone = $member['phone'];
                    $sms_message = "Thanks for your order. From Ontomeel. Click this link to see your invoice: $link";
                }
            }
            else {
                // Guest Email Notification
                if (!empty($data['guestEmail'])) {
                    $notif_payload = [
                        'name' => $data['guestName'] ?? 'Guest Customer',
                        'invoice_no' => $invoice_no,
                        'amount' => $data['total'] ?? 0,
                        'address' => 'In-person purchase at POS Terminal'
                    ];
                    queueNotification($pdo, $data['guestEmail'], 'order_placed', $notif_payload);
                }

                // Prepare Guest SMS Notification details
                if (!empty($data['guestPhone'])) {
                    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
                    $host = $_SERVER['HTTP_HOST'] ?? 'ontomeel.com';
                    $baseUrl = getenv('BULKSMS_BASE_URL') ?: "$protocol://$host";
                    $link = $baseUrl . '/' . $invoice_no;
                    $sms_phone = $data['guestPhone'];
                    $sms_message = "Thanks for your order. Click this link to see your invoice: $link";
                }
            }

            // CRITICAL OPTIMIZATION: Commit DB transaction first so locks are released immediately (<5ms)
            $pdo->commit();

            // Send SMS post-commit so any network latency or external gateway jitter never holds DB locks
            if (!empty($sms_phone) && !empty($sms_message)) {
                try {
                    $sms_result = send_sms_instantly($sms_phone, $sms_message);
                    if (!$sms_result['success']) {
                        error_log("Failed to send SMS to " . $sms_phone . ": " . json_encode($sms_result));
                    }
                } catch (\Throwable $ex) {
                    error_log("SMS Send Exception: " . $ex->getMessage());
                }
            }

            echo json_encode(['success' => true, 'invoice_no' => $invoice_no]);

        }
        catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
    elseif ($action === 'saveBorrow') {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data || empty($data['items']) || !$data['memberId']) {
            throw new Exception("Invalid borrow data.");
        }

        $pdo->beginTransaction();

        try {
            $booksList = [];
            foreach ($data['items'] as $item) {
                $qty = (int)($item['qty'] ?? 1);
                
                for ($i = 0; $i < $qty; $i++) {
                    // Verify stock again
                    $stmt = $pdo->prepare("SELECT stock_qty FROM books WHERE id = ? FOR UPDATE");
                    $stmt->execute([$item['id']]);
                    $stock = $stmt->fetchColumn();

                    if ($stock <= 0) {
                        throw new Exception("Book '{$item['title']}' is out of stock.");
                    }

                    // Insert into borrows table
                    $stmt = $pdo->prepare("INSERT INTO borrows (member_id, book_id, borrow_date, due_date, status) VALUES (?, ?, CURRENT_TIMESTAMP, ?, 'Active')");
                    $stmt->execute([
                        $data['memberId'],
                        $item['id'],
                        $data['dueDate']
                    ]);

                    // Update stock
                    $stmt = $pdo->prepare("UPDATE books SET stock_qty = stock_qty - 1 WHERE id = ?");
                    $stmt->execute([$item['id']]);
                }

                $bookTitleWithQty = $qty > 1 ? "{$item['title']} (x{$qty})" : $item['title'];
                $booksList[] = $bookTitleWithQty;
            }

            // Send Email Notification for Borrowing
            $mStmt = $pdo->prepare("SELECT full_name, email FROM members WHERE id = ?");
            $mStmt->execute([$data['memberId']]);
            $member = $mStmt->fetch();

            if ($member && !empty($member['email'])) {
                $notif_payload = [
                    'name' => $member['full_name'],
                    'invoice_no' => 'BORROW-' . date('Ymd'),
                    'book_title' => implode(", ", $booksList),
                    'due_date' => $data['dueDate']
                ];
                queueNotification($pdo, $member['email'], 'borrow_active', $notif_payload);
            }

            $pdo->commit();
            echo json_encode(['success' => true]);

        }
        catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
    elseif ($action === 'registerMember') {
        $data = json_decode(file_get_contents('php://input'), true);

        if (empty($data['full_name']) || empty($data['phone'])) {
            throw new Exception("Name and Phone are required.");
        }

        // Check if phone already exists
        $stmt = $pdo->prepare("SELECT id FROM members WHERE phone = ?");
        $stmt->execute([$data['phone']]);
        if ($stmt->fetch()) {
            throw new Exception("A member with this phone number already exists.");
        }

        // Generate Membership ID (OM-YYYY-XXXX format)
        $year = date('Y');
        $membership_id = 'OM-' . $year . '-' . strtoupper(substr(md5(uniqid()), -4));
        $temp_password = password_hash('123456', PASSWORD_DEFAULT); // Default temp password

        $stmt = $pdo->prepare("INSERT INTO members (membership_id, full_name, email, phone, password, membership_plan, acc_balance) VALUES (?, ?, ?, ?, ?, 'None', 0)");
        $stmt->execute([
            $membership_id,
            $data['full_name'],
            $data['email'] ?? '',
            $data['phone'],
            $temp_password
        ]);

        $memberId = $pdo->lastInsertId();

        // Send Welcome Email if email is provided
        if (!empty($data['email'])) {
            $notif_payload = [
                'name' => $data['full_name'],
                'invoice_no' => $membership_id, // Using this for ID display in email
                'amount' => 0,
                'address' => 'Temporary Password: 123456. Please change it after login.'
            ];
            // Reusing order_placed for now or we could add a new template, but order_placed is generic enough with name.
            // Better to use generic update
            queueNotification($pdo, $data['email'], 'account_created', $notif_payload);
        }

        echo json_encode([
            'success' => true,
            'member' => [
                'id' => $memberId,
                'membership_id' => $membership_id,
                'full_name' => $data['full_name'],
                'acc_balance' => 0,
                'email' => $data['email'] ?? '',
                'phone' => $data['phone'],
                'membership_plan' => 'None',
                'plan_expire_date' => null
            ]
        ]);
    }
    elseif ($action === 'getBorrowedBooks') {
        $memberId = $_GET['memberId'] ?? '';
        if (empty($memberId))
            throw new Exception("Member ID is required.");

        $stmt = $pdo->prepare("SELECT b.id as borrow_id, bk.id as book_id, bk.title, bk.author, b.borrow_date, b.due_date FROM borrows b JOIN books bk ON b.book_id = bk.id WHERE b.member_id = ? AND b.status = 'Active' ORDER BY b.borrow_date DESC");
        $stmt->execute([$memberId]);
        echo json_encode($stmt->fetchAll());
    }
    elseif ($action === 'returnBooks') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['borrowIds']))
            throw new Exception("No books selected for return.");

        $pdo->beginTransaction();
        try {
            foreach ($data['borrowIds'] as $borrowId) {
                // Get book_id and origin. POS borrows have no order_id and DID deduct stock.
                // Website borrow requests carry an order_id and never touched POS/admin stock.
                $stmt = $pdo->prepare("SELECT book_id, order_id FROM borrows WHERE id = ?");
                $stmt->execute([$borrowId]);
                $borrowRow = $stmt->fetch(PDO::FETCH_ASSOC);
                $bookId = $borrowRow['book_id'] ?? null;
                $isPosBorrow = empty($borrowRow['order_id']);

                // Update borrow record
                $stmt = $pdo->prepare("UPDATE borrows SET status = 'Returned', return_date = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$borrowId]);

                // Increase stock only for POS-origin borrows
                if ($isPosBorrow && $bookId) {
                    $stmt = $pdo->prepare("UPDATE books SET stock_qty = stock_qty + 1 WHERE id = ?");
                    $stmt->execute([$bookId]);
                }
            }
            $pdo->commit();
            echo json_encode(['success' => true]);
        }
        catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
    elseif ($action === 'getOrders') {
        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? '';
        $method = $_GET['method'] ?? '';
        $staff = $_GET['staff'] ?? '';
        $date_start = $_GET['dateStart'] ?? '';
        $date_end = $_GET['dateEnd'] ?? '';
        $sort = $_GET['sort'] ?? 'date_desc';

        $params = [];
        $query = "SELECT o.*, m.full_name as member_name, m.phone as member_phone, m.email as member_email,
                  (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count,
                  (SELECT COALESCE(bk.title, inv.item_name) FROM order_items oi 
                   LEFT JOIN books bk ON oi.book_id = bk.id AND (oi.item_type = 'Book' OR oi.item_type IS NULL)
                   LEFT JOIN inventory_items inv ON oi.book_id = inv.id AND (oi.item_type != 'Book')
                   WHERE oi.order_id = o.id LIMIT 1) as first_item
                  FROM orders o LEFT JOIN members m ON o.member_id = m.id WHERE 1=1";

        if (!empty($search)) {
            $query .= " AND (o.invoice_no LIKE ? OR m.full_name LIKE ? OR o.guest_name LIKE ? OR m.phone LIKE ? OR o.guest_phone LIKE ?)";
            $sh = "%$search%";
            array_push($params, $sh, $sh, $sh, $sh, $sh);
        }

        if (!empty($status)) {
            $query .= " AND o.payment_status = ?";
            $params[] = $status;
        }

        if (!empty($method)) {
            $query .= " AND o.payment_method LIKE ?";
            $params[] = "%$method%";
        }

        if (!empty($staff)) {
            $query .= " AND (o.staff_name LIKE ? OR o.staff_id = ?)";
            $params[] = "%$staff%";
            $params[] = $staff;
        }

        if (!empty($date_start)) {
            $query .= " AND o.order_date >= ?";
            $params[] = $date_start . ' 00:00:00';
        }

        if (!empty($date_end)) {
            $query .= " AND o.order_date <= ?";
            $params[] = $date_end . ' 23:59:59';
        }

        switch($sort) {
            case 'date_asc': $query .= " ORDER BY o.order_date ASC"; break;
            case 'amount_asc': $query .= " ORDER BY o.total_amount ASC"; break;
            case 'amount_desc': $query .= " ORDER BY o.total_amount DESC"; break;
            default: $query .= " ORDER BY o.order_date DESC"; break;
        }

        $query .= " LIMIT 100";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 1. Sales Summary for the filtered period
        $sumQuery = "SELECT 
            COUNT(DISTINCT o.id) as total_orders,
            COUNT(DISTINCT CASE WHEN o.payment_status = 'Paid' THEN o.id END) as paid_orders,
            COALESCE(SUM(CASE WHEN o.payment_status = 'Paid' THEN o.total_amount ELSE 0 END), 0) as total_sales,
            COALESCE(SUM(CASE WHEN o.payment_status = 'Paid' THEN o.discount ELSE 0 END), 0) as total_discount,
            COALESCE(SUM(CASE WHEN o.payment_status = 'Paid' THEN o.subtotal - o.discount ELSE 0 END), 0) as net_sales,
            COALESCE(SUM(CASE WHEN o.payment_status = 'Paid' THEN (
                SELECT COALESCE(SUM(oi.quantity * COALESCE(
                    CASE WHEN oi.item_type = 'Book' OR oi.item_type IS NULL THEN b.purchase_price ELSE inv.unit_cost END, 0)), 0)
                FROM order_items oi
                LEFT JOIN books b ON oi.book_id = b.id AND (oi.item_type = 'Book' OR oi.item_type IS NULL)
                LEFT JOIN inventory_items inv ON oi.book_id = inv.id AND (oi.item_type != 'Book')
                WHERE oi.order_id = o.id
            ) ELSE 0 END), 0) as total_cost
            FROM orders o LEFT JOIN members m ON o.member_id = m.id WHERE 1=1";
        
        $sumParams = [];
        if (!empty($search)) {
            $sumQuery .= " AND (o.invoice_no LIKE ? OR m.full_name LIKE ? OR o.guest_name LIKE ? OR m.phone LIKE ? OR o.guest_phone LIKE ?)";
            $sh = "%$search%";
            array_push($sumParams, $sh, $sh, $sh, $sh, $sh);
        }
        if (!empty($status)) {
            $sumQuery .= " AND o.payment_status = ?";
            $sumParams[] = $status;
        }
        if (!empty($method)) {
            $sumQuery .= " AND o.payment_method LIKE ?";
            $sumParams[] = "%$method%";
        }
        if (!empty($staff)) {
            $sumQuery .= " AND (o.staff_name LIKE ? OR o.staff_id = ?)";
            $sumParams[] = "%$staff%";
            $sumParams[] = $staff;
        }
        if (!empty($date_start)) {
            $sumQuery .= " AND o.order_date >= ?";
            $sumParams[] = $date_start . ' 00:00:00';
        }
        if (!empty($date_end)) {
            $sumQuery .= " AND o.order_date <= ?";
            $sumParams[] = $date_end . ' 23:59:59';
        }

        $sumStmt = $pdo->prepare($sumQuery);
        $sumStmt->execute($sumParams);
        $summary = $sumStmt->fetch(PDO::FETCH_ASSOC) ?: [
            'total_orders' => 0,
            'paid_orders' => 0,
            'total_sales' => 0,
            'total_discount' => 0,
            'net_sales' => 0,
            'total_cost' => 0
        ];
        // Yield (মুনাফা) = sale price after discount − purchase price
        $summary['total_yield'] = round((float)$summary['net_sales'] - (float)$summary['total_cost'], 2);

        // 2. Book-wise / Item-wise Sales Breakdown for the filtered period
        $bookQuery = "SELECT 
            COALESCE(b.title, inv.item_name, po.title, 'General Item') as title,
            COALESCE(b.author, po.author, '') as author,
            COALESCE(b.isbn, inv.barcode, '') as isbn,
            COALESCE(oi.item_type, 'Book') as item_type,
            SUM(oi.quantity) as total_qty,
            SUM(oi.total_price) as total_revenue,
            COUNT(DISTINCT o.id) as order_count,
            ROUND(SUM(oi.total_price) / SUM(oi.quantity), 2) as avg_price
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        LEFT JOIN members m ON o.member_id = m.id
        LEFT JOIN books b ON oi.book_id = b.id AND (oi.item_type = 'Book' OR oi.item_type IS NULL)
        LEFT JOIN inventory_items inv ON oi.book_id = inv.id AND (oi.item_type != 'Book')
        LEFT JOIN pre_orders po ON oi.preorder_id = po.id
        WHERE 1=1";

        $bookParams = [];
        if (!empty($search)) {
            $bookQuery .= " AND (o.invoice_no LIKE ? OR m.full_name LIKE ? OR o.guest_name LIKE ? OR m.phone LIKE ? OR o.guest_phone LIKE ? OR b.title LIKE ? OR inv.item_name LIKE ?)";
            $sh = "%$search%";
            array_push($bookParams, $sh, $sh, $sh, $sh, $sh, $sh, $sh);
        }
        if (!empty($status)) {
            $bookQuery .= " AND o.payment_status = ?";
            $bookParams[] = $status;
        } else {
            $bookQuery .= " AND o.payment_status = 'Paid'";
        }
        if (!empty($method)) {
            $bookQuery .= " AND o.payment_method LIKE ?";
            $bookParams[] = "%$method%";
        }
        if (!empty($staff)) {
            $bookQuery .= " AND (o.staff_name LIKE ? OR o.staff_id = ?)";
            $bookParams[] = "%$staff%";
            $bookParams[] = $staff;
        }
        if (!empty($date_start)) {
            $bookQuery .= " AND o.order_date >= ?";
            $bookParams[] = $date_start . ' 00:00:00';
        }
        if (!empty($date_end)) {
            $bookQuery .= " AND o.order_date <= ?";
            $bookParams[] = $date_end . ' 23:59:59';
        }

        $bookQuery .= " GROUP BY title, author, isbn, item_type ORDER BY total_qty DESC, total_revenue DESC";

        $bookStmt = $pdo->prepare($bookQuery);
        $bookStmt->execute($bookParams);
        $booksSold = $bookStmt->fetchAll(PDO::FETCH_ASSOC);

        $summary['total_items_sold'] = array_sum(array_column($booksSold, 'total_qty'));

        echo json_encode([
            'success' => true,
            'orders' => $orders,
            'summary' => $summary,
            'books_sold' => $booksSold
        ]);
    }
    elseif ($action === 'orderAction') {
        $data = json_decode(file_get_contents('php://input'), true);
        $orderId = $data['id'] ?? '';
        $type = $data['type'] ?? ''; // 'refund', 'cancel', 'delete'

        if (empty($orderId) || empty($type)) throw new Exception("Invalid parameters.");

        $pdo->beginTransaction();
        try {
            // Website invoices start with OM- and never deduct inventory.
            // Only POS-origin orders may restore stock on cancel/refund.
            $invoiceStmt = $pdo->prepare("SELECT invoice_no FROM orders WHERE id = ?");
            $invoiceStmt->execute([$orderId]);
            $invoiceNo = (string)$invoiceStmt->fetchColumn();
            $isWebsiteOrder = strpos($invoiceNo, 'OM-') === 0;

            if (!$isWebsiteOrder) {
                // Revert Stock for all destructive actions
                $stmt = $pdo->prepare("SELECT book_id, quantity, item_type FROM order_items WHERE order_id = ?");
                $stmt->execute([$orderId]);
                $items = $stmt->fetchAll();

                foreach ($items as $item) {
                    if ($item['item_type'] === 'Book' || empty($item['item_type'])) {
                        $stmt = $pdo->prepare("UPDATE books SET stock_qty = stock_qty + ? WHERE id = ?");
                        $stmt->execute([$item['quantity'], $item['book_id']]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE inventory_items SET quantity = quantity + ? WHERE id = ?");
                        $stmt->execute([$item['quantity'], $item['book_id']]);
                    }
                }
            }

            if ($type === 'refund' || $type === 'cancel') {
                $status = ($type === 'refund') ? 'Refunded' : 'Cancelled';
                // Update Order Status
                $stmt = $pdo->prepare("UPDATE orders SET payment_status = ?, order_status = ? WHERE id = ?");
                $stmt->execute([$status, $status, $orderId]);
            } 
            elseif ($type === 'delete') {
                // Delete items first
                $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
                $stmt->execute([$orderId]);
                // Delete order
                $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
                $stmt->execute([$orderId]);
            }

            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
    elseif ($action === 'getOrderDetails') {
        $orderId = $_GET['id'] ?? '';
        if (empty($orderId))
            throw new Exception("Order ID is required.");

        // Get order
        $stmt = $pdo->prepare("SELECT o.*, m.full_name as member_name, m.membership_id FROM orders o LEFT JOIN members m ON o.member_id = m.id WHERE o.id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order)
            throw new Exception("Order not found.");

        // Get items joined with both books and inventory items for the correct title
        $stmt = $pdo->prepare("SELECT oi.*, COALESCE(b.title, i.item_name) as book_title 
                              FROM order_items oi 
                              LEFT JOIN books b ON oi.book_id = b.id AND (oi.item_type = 'Book' OR oi.item_type IS NULL)
                              LEFT JOIN inventory_items i ON oi.book_id = i.id AND (oi.item_type != 'Book')
                              WHERE oi.order_id = ?");
        $stmt->execute([$orderId]);
        $items = $stmt->fetchAll();

        echo json_encode(['success' => true, 'order' => $order, 'items' => $items]);
    }
    elseif ($action === 'resendSMS') {
        $orderId = $_GET['id'] ?? '';
        if (empty($orderId)) throw new Exception("Order ID is required.");

        $stmt = $pdo->prepare("SELECT o.invoice_no, o.total_amount, m.phone as member_phone, o.guest_phone FROM orders o LEFT JOIN members m ON o.member_id = m.id WHERE o.id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order) throw new Exception("Order not found.");

        $phone = $order['member_phone'] ?: $order['guest_phone'];
        if (empty($phone)) throw new Exception("No phone number found for this order.");

        $invoice_no = $order['invoice_no'];
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'] ?? 'ontomeel.com';
        $baseUrl = getenv('BULKSMS_BASE_URL') ?: "$protocol://$host";
        $link = $baseUrl . '/' . $invoice_no;

        $sms_message = "Thanks for your order. From Ontomeel. Click this link to see your invoice: $link";

        $sms_result = send_sms_instantly($phone, $sms_message);
        echo json_encode($sms_result);
    }
}
catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
