<?php
// ============================================================
//  products.php — Product CRUD API (JSON) with SQLite/PDO
// ============================================================
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$action = $_GET['action'] ?? 'list';

function respond($ok, $msg = '', $extra = []) {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra));
    exit;
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// ============================================================
//  LIST / SEARCH products
// ============================================================
if ($action === 'list') {
    try {
        $where  = [];
        $params = [];

        // Administrators see all products, regular users only see active ones
        if (!isAdmin()) {
            $where[] = 'm.status = ?';
            $params[] = 'active';
        }

        if (!empty($_GET['q'])) {
            $q = '%' . $_GET['q'] . '%';
            $where[] = '(m.name LIKE ? OR m.description LIKE ? OR m.manufacturer LIKE ?)';
            $params  = array_merge($params, [$q, $q, $q]);
        }
        if (!empty($_GET['category_id'])) {
            $where[] = 'm.category_id = ?';
            $params[] = (int)$_GET['category_id'];
        }

        $sql = 'SELECT m.*, c.name AS category_name
                FROM medicines m LEFT JOIN categories c ON m.category_id = c.id';
        
        if (count($where) > 0) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        
        $sql .= ' ORDER BY m.created_at DESC';

        $rows = pdo_fetch_all($conn, $sql, $params);
        respond(true, '', ['products' => $rows]);
    } catch (Exception $e) {
        respond(false, 'Database error: ' . $e->getMessage());
    }
}

// ============================================================
//  GET single product
// ============================================================
if ($action === 'get') {
    try {
        $id = (int)($_GET['id'] ?? 0);
        $sql = 'SELECT m.*, c.name AS category_name
                 FROM medicines m LEFT JOIN categories c ON m.category_id = c.id
                 WHERE m.id = ?';
        $row = pdo_fetch_one($conn, $sql, [$id]);
        $row ? respond(true, '', ['product' => $row]) : respond(false, 'Product not found.');
    } catch (Exception $e) {
        respond(false, 'Database error: ' . $e->getMessage());
    }
}

// ============================================================
//  CATEGORIES
// ============================================================
if ($action === 'categories') {
    try {
        $rows = pdo_fetch_all($conn, 'SELECT * FROM categories ORDER BY name');
        respond(true, '', ['categories' => $rows]);
    } catch (Exception $e) {
        respond(false, 'Database error: ' . $e->getMessage());
    }
}

// ============================================================
//  CREATE (admin only)
// ============================================================
if ($action === 'create') {
    if (!isAdmin()) respond(false, 'Unauthorised.');
    try {
        $data = json_decode(file_get_contents('php://input'), true);

        $name   = trim($data['name']   ?? '');
        $price  = (float)($data['price'] ?? 0);
        $stock  = (int)($data['stock']   ?? 0);
        if (!$name || $price <= 0) respond(false, 'Name and valid price are required.');

        $sale    = !empty($data['sale_price'])   ? (float)$data['sale_price']   : null;
        $cat_id  = !empty($data['category_id'])  ? (int)$data['category_id']    : null;
        $desc    = trim($data['description']     ?? '');
        $mfr     = trim($data['manufacturer']   ?? '');
        $dosage  = trim($data['dosage']          ?? '');
        $rx      = (int)($data['requires_prescription'] ?? 0);
        $img     = trim($data['image']           ?? 'default.png');

        $sql = 'INSERT INTO medicines (name,description,price,sale_price,stock,category_id,manufacturer,dosage,requires_prescription,image)
                 VALUES (?,?,?,?,?,?,?,?,?,?)';
        $stmt = $conn->prepare($sql);
        $stmt->execute([$name, $desc, $price, $sale, $stock, $cat_id, $mfr, $dosage, $rx, $img]);
        respond(true, 'Product added!', ['id' => $conn->lastInsertId()]);
    } catch (Exception $e) {
        respond(false, 'Failed to add product: ' . $e->getMessage());
    }
}

// ============================================================
//  UPDATE (admin only)
// ============================================================
if ($action === 'update') {
    if (!isAdmin()) respond(false, 'Unauthorised.');
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        $id   = (int)($data['id'] ?? 0);
        if (!$id) respond(false, 'Invalid product ID.');

        $name   = trim($data['name']   ?? '');
        $price  = (float)($data['price'] ?? 0);
        if (!$name || $price <= 0) respond(false, 'Name and valid price required.');

        $sale    = !empty($data['sale_price'])   ? (float)$data['sale_price']   : null;
        $stock   = (int)($data['stock']          ?? 0);
        $cat_id  = !empty($data['category_id'])  ? (int)$data['category_id']    : null;
        $desc    = trim($data['description']     ?? '');
        $mfr     = trim($data['manufacturer']   ?? '');
        $dosage  = trim($data['dosage']          ?? '');
        $rx      = (int)($data['requires_prescription'] ?? 0);
        $img     = trim($data['image']           ?? 'default.png');
        $status  = in_array($data['status'] ?? '', ['active','inactive']) ? $data['status'] : 'active';

        $sql = 'UPDATE medicines SET name=?,description=?,price=?,sale_price=?,stock=?,category_id=?,
                 manufacturer=?,dosage=?,requires_prescription=?,image=?,status=? WHERE id=?';
        pdo_execute($conn, $sql, [$name, $desc, $price, $sale, $stock, $cat_id, $mfr, $dosage, $rx, $img, $status, $id]);
        respond(true, 'Product updated!');
    } catch (Exception $e) {
        respond(false, 'Update failed: ' . $e->getMessage());
    }
}

// ============================================================
//  DELETE (admin only)
// ============================================================
if ($action === 'delete') {
    if (!isAdmin()) respond(false, 'Unauthorised.');
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        $id   = (int)($data['id'] ?? 0);
        if (!$id) respond(false, 'Invalid ID.');

        pdo_execute($conn, 'DELETE FROM medicines WHERE id = ?', [$id]);
        respond(true, 'Product deleted.');
    } catch (Exception $e) {
        respond(false, 'Delete failed: ' . $e->getMessage());
    }
}

respond(false, 'Unknown action.');
?>