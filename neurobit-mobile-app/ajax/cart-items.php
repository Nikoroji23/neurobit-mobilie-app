<?php
require_once '../config.php';

header('Content-Type: application/json');

$items = [];
$total = 0;
$count = 0;

if (isLoggedIn()) {
    // Get cart from database
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.price, p.image 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $items = $stmt->fetchAll();
    
    foreach ($items as $item) {
        $total += $item['price'] * $item['quantity'];
        $count += $item['quantity'];
    }
} else {
    // Get cart from session for guests
    if (isset($_SESSION['guest_cart']) && !empty($_SESSION['guest_cart'])) {
        foreach ($_SESSION['guest_cart'] as $productId => $cartItem) {
            $stmt = $pdo->prepare("SELECT id, name, price, image FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            
            if ($product) {
                $items[] = [
                    'product_id' => $productId,
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image' => $product['image'],
                    'quantity' => $cartItem['quantity']
                ];
                $total += $product['price'] * $cartItem['quantity'];
                $count += $cartItem['quantity'];
            }
        }
    }
}

echo json_encode([
    'success' => true,
    'items' => $items,
    'total' => $total,
    'count' => $count
]);
