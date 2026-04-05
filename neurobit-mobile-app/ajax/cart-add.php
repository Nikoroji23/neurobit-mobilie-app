<?php
require_once '../config.php';

header('Content-Type: application/json');

$productId = $_POST['product_id'] ?? 0;
$quantity = intval($_POST['quantity'] ?? 1);

if (!$productId || $quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// Check if product exists
$stmt = $pdo->prepare("SELECT id, stock FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found']);
    exit;
}

if (isLoggedIn()) {
    // Add to database cart
    $userId = $_SESSION['user_id'];
    
    // Check if item already in cart
    $stmt = $pdo->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $newQuantity = $existing['quantity'] + $quantity;
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$newQuantity, $userId, $productId]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $productId, $quantity]);
    }
} else {
    // Add to session cart for guests
    if (!isset($_SESSION['guest_cart'])) {
        $_SESSION['guest_cart'] = [];
    }
    
    if (isset($_SESSION['guest_cart'][$productId])) {
        $_SESSION['guest_cart'][$productId]['quantity'] += $quantity;
    } else {
        $_SESSION['guest_cart'][$productId] = ['quantity' => $quantity];
    }
}

// Get updated cart count
$count = getCartCount($pdo);

echo json_encode([
    'success' => true,
    'message' => 'Product added to cart',
    'count' => $count
]);
