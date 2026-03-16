<?php
// Database configuration for Bukidnon Parole and Probation Office No.1 Inventory System

define('DB_HOST', 'localhost');
define('DB_USER', 'root'); // Default XAMPP MySQL user
define('DB_PASS', '');     // Default XAMPP MySQL password (empty)
define('DB_NAME', 'parole_inventory');

// Singleton database connection
function getDBConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die("Database connection failed: " . $conn->connect_error);
        }
        $conn->set_charset("utf8mb4");
    }
    return $conn;
}

// Sanitize input
function sanitizeInput($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

// Hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Log user activity
function logActivity($userId, $action, $details = '') {
    $conn = getDBConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $stmt = $conn->prepare("INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $userId, $action, $details, $ip);
    $stmt->execute();
    $stmt->close();
    // ❌ DO NOT close $conn here
}

// Handle database errors gracefully
function handleDatabaseError($error, $query = '') {
    error_log("Database Error: " . $error . " | Query: " . $query);
    return '<div class="alert alert-danger">A database error occurred. Please try again later.</div>';
}

// Display user-friendly error message
function displayError($message) {
    return '<div class="alert alert-danger">' . htmlspecialchars($message) . '</div>';
}

// Display success message
function displaySuccess($message) {
    return '<div class="alert alert-success">' . htmlspecialchars($message) . '</div>';
}

// Safe database query execution
function safeQuery($conn, $query, $params = [], $types = '') {
    try {
        if (!empty($params)) {
            $stmt = $conn->prepare($query);
            if ($stmt === false) {
                throw new Exception($conn->error);
            }
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            return $result;
        } else {
            $result = $conn->query($query);
            if ($result === false) {
                throw new Exception($conn->error);
            }
            return $result;
        }
    } catch (Exception $e) {
        return handleDatabaseError($e->getMessage(), $query);
    }
}

// Get user role
function getUserRole($userId) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    // ❌ DO NOT close $conn here!
    return $user ? $user['role'] : null;
}

// Check if user has permission (role-based)
function hasPermission($userId, $requiredRole) {
    $userRole = getUserRole($userId);
    $roleHierarchy = [
        'Staff Viewing' => 1,
        'Staff Main' => 2,
        'Admin' => 3
    ];

    return isset($roleHierarchy[$userRole]) && $roleHierarchy[$userRole] >= $roleHierarchy[$requiredRole];
}

// Redirect to another URL and stop execution
function redirect($url) {
    header('Location: ' . $url);
    exit();
}

// Require user to be logged in, otherwise redirect to login page
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('index.php');
    }
}

// Get current logged in user data
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    return getUserById($_SESSION['user_id']);
}

function getUserById($userId) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, username, email, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    return $user;
}
?>