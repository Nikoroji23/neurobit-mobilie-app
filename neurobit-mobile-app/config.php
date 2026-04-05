<?php
// NeuroBit Labs - Database Configuration
// Database name: neurodata

session_start();

// Database connection settings
$host = 'localhost';
$dbname = 'neurodata';
$username = 'root';      // Default XAMPP username
$password = '';          // Default XAMPP password (empty)

// Create database connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Helper function to check if user is admin
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

// Helper function to redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Helper function to format currency
function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

// Helper function to display flash messages
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Get cart count for current user
function getCartCount($pdo, $userId = null) {
    if (!$userId && !isLoggedIn()) {
        // For guests, check localStorage via session
        if (isset($_SESSION['guest_cart'])) {
            return array_sum(array_column($_SESSION['guest_cart'], 'quantity'));
        }
        return 0;
    }
    
    if (!$userId) {
        $userId = $_SESSION['user_id'];
    }
    
    $stmt = $pdo->prepare("SELECT SUM(quantity) as count FROM cart WHERE user_id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result['count'] ?? 0;
}

// Get cart total for current user
function getCartTotal($pdo, $userId = null) {
    if (!$userId && !isLoggedIn()) {
        if (isset($_SESSION['guest_cart'])) {
            $total = 0;
            foreach ($_SESSION['guest_cart'] as $item) {
                $total += $item['price'] * $item['quantity'];
            }
            return $total;
        }
        return 0;
    }
    
    if (!$userId) {
        $userId = $_SESSION['user_id'];
    }
    
    $stmt = $pdo->prepare("
        SELECT SUM(c.quantity * p.price) as total 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}
