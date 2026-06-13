<?php
// ============================================================
//  cart.php — Cart API (JSON) using PDO/SQLite
// ============================================================
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$action = $_GET['action'] ?? 'list';

function respond($ok, $msg = '', $extra = []) {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra));
    exit;
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        respond(false, 'Please log in to continue.');
    }
}

$user_id = $_SESSION['user_id'] ?? 0;

// ---- COUNT ----
if ($action === 'count') {
    if (!$user_id) respond(true, '', ['count' => 0]);
    try {
        $stmt = $conn->prepare('SELECT SUM(quantity) AS cnt FROM cart WHERE user_id = ?');
        $stmt->execute([$user_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        respond(true, '', ['count' => (int)($row['cnt'] ?? 0)]);
    } catch (Exception $e) {
        respond(false, 'Error: ' . $e->getMessage());
    }
}

// ---- LIST ----
if ($action === 'list') {
    requireLogin();
    try {
        $stmt = $conn->prepare(
            'SELECT c.id, c.quantity, m.id AS medicine_id, m.name, m.price, m.sale_price,
                    m.image, m.manufacturer
             FROM cart c JOIN medicines m ON c.medicine_id = m.id
             WHERE c.user_id = ?');
        $stmt->execute([$user_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total = array_reduce($items, function($carry, $item) {
            return $carry + ($item['sale_price'] ?? $item['price']) * $item['quantity'];
        }, 0);

        respond(true, '', [
            'items' => $items, 
            'total' => round($total, 2),
            'subtotal' => round($total, 2),
            'discount' => 0.00
        ]);
    } catch (Exception $e) {
        respond(false, 'Error listing cart: ' . $e->getMessage());
    }
}

// ---- ADD ----
if ($action === 'add') {
    requireLogin();
    $data = json_decode(file_get_contents('php://input'), true);
    $mid  = (int)($data['medicine_id'] ?? 0);
    $qty  = max(1, (int)($data['quantity'] ?? 1));

    if (!$mid) respond(false, 'Invalid product.');

    try {
        // Check stock
        $stmt = $conn->prepare('SELECT stock FROM medicines WHERE id = ? AND status = "active"');
        $stmt->execute([$mid]);
        $med = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$med) respond(false, 'Product not found.');
        if ($med['stock'] < $qty) respond(false, 'Insufficient stock.');

        $stmt = $conn->prepare(
            'INSERT INTO cart (user_id, medicine_id, quantity) VALUES (?, ?, ?)
             ON CONFLICT(user_id, medicine_id) DO UPDATE SET quantity = quantity + excluded.quantity');
        $stmt->execute([$user_id, $mid, $qty]);
        respond(true, 'Added to cart!');
    } catch (Exception $e) {
        respond(false, 'Could not add to cart: ' . $e->getMessage());
    }
}

// ---- UPDATE ----
if ($action === 'update') {
    requireLogin();
    $data = json_decode(file_get_contents('php://input'), true);
    $mid  = (int)($data['medicine_id'] ?? 0);
    $qty  = max(1, (int)($data['quantity'] ?? 1));

    try {
        $stmt = $conn->prepare('UPDATE cart SET quantity = ? WHERE user_id = ? AND medicine_id = ?');
        $stmt->execute([$qty, $user_id, $mid]);
        respond(true, 'Cart updated.');
    } catch (Exception $e) {
        respond(false, 'Update failed: ' . $e->getMessage());
    }
}

// ---- REMOVE ----
if ($action === 'remove') {
    requireLogin();
    $data = json_decode(file_get_contents('php://input'), true);
    $mid  = (int)($data['medicine_id'] ?? 0);

    try {
        $stmt = $conn->prepare('DELETE FROM cart WHERE user_id = ? AND medicine_id = ?');
        $stmt->execute([$user_id, $mid]);
        respond(true, 'Removed.');
    } catch (Exception $e) {
        respond(false, 'Remove failed: ' . $e->getMessage());
    }
}

// ---- CLEAR ----
if ($action === 'clear') {
    requireLogin();
    try {
        $stmt = $conn->prepare('DELETE FROM cart WHERE user_id = ?');
        $stmt->execute([$user_id]);
        respond(true, 'Cart cleared.');
    } catch (Exception $e) {
        respond(false, 'Failed: ' . $e->getMessage());
    }
}

respond(false, 'Unknown action.');
?>
