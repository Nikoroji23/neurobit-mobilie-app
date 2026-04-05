<?php
require_once '../config.php';

header('Content-Type: application/json');

$productId = $_POST['product_id'] ?? 0;

if (!$productId) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (isLoggedIn()) {
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user_id'], $productId]);
} else {
    if (isset($_SESSION['guest_cart'][$productId])) {
        unset($_SESSION['guest_cart'][$productId]);
    }
}

$count = getCartCount($pdo);

echo json_encode([
    'success' => true,
    'count' => $count
]);
