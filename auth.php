<?php
// ============================================================
//  auth.php — Login / Register / Logout (JSON API)
// ============================================================
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

// ---- Helper: JSON response ----
function respond($ok, $msg = '', $extra = []) {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra));
    exit;
}

// ---- REGISTER ----
if ($action === 'register') {
    $data = json_decode(file_get_contents('php://input'), true);
    $name  = trim($data['full_name'] ?? '');
    $email = trim($data['email'] ?? '');
    $pass  = $data['password'] ?? '';
    $phone = trim($data['phone'] ?? '');

    if (!$name || !$email || !$pass)  respond(false, 'All fields are required.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(false, 'Invalid email address.');
    if (strlen($pass) < 6)            respond(false, 'Password must be at least 6 characters.');

    try {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            respond(false, 'Email already registered.');
        }

        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $stmt = $conn->prepare('INSERT INTO users (full_name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)');
        // Default role is user
        $stmt->execute([$name, $email, $hash, $phone, 'user']);
        respond(true, 'Registration successful!');
    } catch (Exception $e) {
        respond(false, 'Registration failed: ' . $e->getMessage());
    }
}

// ---- LOGIN ----
if ($action === 'login') {
    $data  = json_decode(file_get_contents('php://input'), true);
    $email = trim($data['email'] ?? '');
    $pass  = $data['password'] ?? '';

    if (!$email || !$pass) respond(false, 'Email and password are required.');

    try {
        $stmt = $conn->prepare('SELECT id, full_name, password, role FROM users WHERE email = ? AND status = "active"');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($pass, $user['password'])) {
            respond(false, 'Invalid email or password.');
        }

        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];

        respond(true, 'Login successful!', ['role' => $user['role'], 'name' => $user['full_name']]);
    } catch (Exception $e) {
        respond(false, 'Login failed: ' . $e->getMessage());
    }
}

// ---- LOGOUT ----
if ($action === 'logout') {
    session_destroy();
    respond(true, 'Logged out.');
}

// ---- SESSION CHECK ----
if ($action === 'check') {
    if (isset($_SESSION['user_id'])) {
        respond(true, '', ['user_id' => $_SESSION['user_id'], 'name' => $_SESSION['user_name'], 'role' => $_SESSION['user_role']]);
    }
    respond(false, 'Not logged in.');
}

respond(false, 'Unknown action.');
?>
