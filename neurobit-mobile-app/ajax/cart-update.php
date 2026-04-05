<?php
require_once '../config.php';

header('Content-Type: application/json');

$productId = $_POST['product_id'] ?? 0;
$change = intval($_POST['change'] ?? 0);

if (!$productId) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (isLoggedIn()) {
    $userId = $_SESSION['user_id'];
    
    // Get current quantity
    $stmt = $pdo->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $item = $stmt->fetch();
    
    if ($item) {
        $newQuantity = $item['quantity'] + $change;
        
        if ($newQuantity <= 0) {
            // Remove item
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$userId, $productId]);
        } else {
            // Update quantity
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$newQuantity, $userId, $productId]);
        }
    }
} else {
    // Update session cart
    if (isset($_SESSION['guest_cart'][$productId])) {
        $newQuantity = $_SESSION['guest_cart'][$productId]['quantity'] + $change;
        
        if ($newQuantity <= 0) {
            unset($_SESSION['guest_cart'][$productId]);
        } else {
            $_SESSION['guest_cart'][$productId]['quantity'] = $newQuantity;
        }
    }
}

$count = getCartCount($pdo);

echo json_encode([
    'success' => true,
    'count' => $count
]);
