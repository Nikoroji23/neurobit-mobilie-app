<?php
require_once 'config.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    setFlashMessage('warning', 'Please login to checkout');
    redirect('login.php?redirect=checkout.php');
}

// Get cart items
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.price, p.image, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cartItems = $stmt->fetchAll();

// Redirect if cart is empty
if (empty($cartItems)) {
    setFlashMessage('warning', 'Your cart is empty');
    redirect('index.php');
}

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Calculate totals
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$shipping = $subtotal >= 1000 ? 0 : 100;
$total = $subtotal + $shipping;

$error = '';

// Process checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shippingAddress = $_POST['shipping_address'] ?? '';
    $shippingCity = $_POST['shipping_city'] ?? '';
    $shippingPostal = $_POST['shipping_postal'] ?? '';
    $paymentMethod = $_POST['payment_method'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    if (empty($shippingAddress) || empty($shippingCity) || empty($shippingPostal) || empty($paymentMethod)) {
        $error = 'Please fill in all required fields';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Generate order number
            $orderNumber = 'NB-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
            
            // Create order
            $stmt = $pdo->prepare("
                INSERT INTO orders (user_id, order_number, total_amount, payment_method, shipping_address, shipping_city, shipping_postal_code, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION['user_id'],
                $orderNumber,
                $total,
                $paymentMethod,
                $shippingAddress,
                $shippingCity,
                $shippingPostal,
                $notes
            ]);
            
            $orderId = $pdo->lastInsertId();
            
            // Create order items
            $stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            foreach ($cartItems as $item) {
                $stmt->execute([
                    $orderId,
                    $item['product_id'],
                    $item['name'],
                    $item['price'],
                    $item['quantity'],
                    $item['price'] * $item['quantity']
                ]);
                
                // Update product stock
                $updateStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $updateStock->execute([$item['quantity'], $item['product_id']]);
            }
            
            // Clear cart
            $clearCart = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $clearCart->execute([$_SESSION['user_id']]);
            
            $pdo->commit();
            
            setFlashMessage('success', 'Order placed successfully! Your order number is: ' . $orderNumber);
            redirect('profile.php?tab=orders');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'An error occurred. Please try again.';
        }
    }
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - NeuroBit Labs</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Mobile Nav Overlay -->
    <div class="nav-overlay" id="navOverlay" onclick="toggleMobileMenu()"></div>

    <!-- Flash Messages -->
    <?php if ($flash): ?>
    <div class="flash-message flash-<?php echo $flash['type']; ?>" style="position: fixed; top: 20px; right: 20px; z-index: 9999; max-width: 400px;">
        <?php echo $flash['message']; ?>
    </div>
    <?php endif; ?>

    <div class="container">
        <!-- NAVBAR -->
        <nav class="navbar">
            <a href="index.php" class="logo">
                <i class="fas fa-microchip"></i> NeuroBit Labs
            </a>
            <button class="mobile-menu-toggle" onclick="toggleMobileMenu()" aria-label="Toggle menu">
                <i class="fas fa-bars" id="menuIcon"></i>
            </button>
            <div class="nav-links" id="navLinks">
                <a href="index.php#products">Shop</a>
                <a href="index.php?category=Microcontrollers">Boards</a>
                <a href="index.php?category=Microcontrollers">Processors</a>
                <a href="profile.php">My Account</a>
                <?php if (isAdmin()): ?>
                    <a href="admin/">Admin</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
                <a href="cart.php" class="cart-link">
                    <i class="fas fa-shopping-cart"></i>
                    Cart
                    <span class="cart-count"><?php echo count($cartItems); ?></span>
                </a>
            </div>
        </nav>

        <!-- CHECKOUT PAGE -->
        <section class="checkout-page">
            <h1><i class="fas fa-credit-card"></i> Checkout</h1>
            
            <?php if ($error): ?>
            <div class="flash-message flash-error" style="margin-bottom: 20px;">
                <?php echo $error; ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="checkout-grid">
                    <div>
                        <!-- Shipping Information -->
                        <div class="checkout-form">
                            <div class="form-section">
                                <h3><i class="fas fa-truck"></i> Shipping Information</h3>
                                
                                <div class="form-group">
                                    <label for="shipping_address">Shipping Address *</label>
                                    <textarea id="shipping_address" name="shipping_address" rows="3" required placeholder="Enter your full address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="shipping_city">City *</label>
                                        <input type="text" id="shipping_city" name="shipping_city" required placeholder="City" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label for="shipping_postal">Postal Code *</label>
                                        <input type="text" id="shipping_postal" name="shipping_postal" required placeholder="Postal Code" value="<?php echo htmlspecialchars($user['postal_code'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h3><i class="fas fa-money-bill-wave"></i> Payment Method</h3>
                                
                                <div class="payment-methods">
                                    <label class="payment-method">
                                        <input type="radio" name="payment_method" value="cod" required checked>
                                        <i class="fas fa-money-bill-wave fa-lg"></i>
                                        <div>
                                            <strong>Cash on Delivery</strong>
                                            <p style="font-size: 13px; color: var(--text-muted); margin: 0;">Pay when you receive</p>
                                        </div>
                                    </label>
                                    
                                    <label class="payment-method">
                                        <input type="radio" name="payment_method" value="gcash">
                                        <i class="fas fa-mobile-alt fa-lg"></i>
                                        <div>
                                            <strong>GCash</strong>
                                            <p style="font-size: 13px; color: var(--text-muted); margin: 0;">Pay via GCash e-wallet</p>
                                        </div>
                                    </label>
                                    
                                    <label class="payment-method">
                                        <input type="radio" name="payment_method" value="bank_transfer">
                                        <i class="fas fa-university fa-lg"></i>
                                        <div>
                                            <strong>Bank Transfer</strong>
                                            <p style="font-size: 13px; color: var(--text-muted); margin: 0;">Direct bank deposit</p>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h3><i class="fas fa-sticky-note"></i> Additional Notes</h3>
                                <div class="form-group">
                                    <textarea name="notes" rows="3" placeholder="Any special instructions (optional)"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Summary -->
                    <div class="checkout-summary">
                        <h3>Order Summary</h3>
                        
                        <div class="checkout-items">
                            <?php foreach ($cartItems as $item): ?>
                            <div class="checkout-item">
                                <img src="img/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <div class="checkout-item-info">
                                    <h5><?php echo htmlspecialchars($item['name']); ?></h5>
                                    <p><?php echo $item['quantity']; ?> x <?php echo formatCurrency($item['price']); ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span><?php echo formatCurrency($subtotal); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping</span>
                            <span><?php echo $shipping == 0 ? 'FREE' : formatCurrency($shipping); ?></span>
                        </div>
                        <div class="summary-row total">
                            <span>Total</span>
                            <span><?php echo formatCurrency($total); ?></span>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 20px;">
                            <i class="fas fa-check-circle"></i> Place Order
                        </button>
                        
                        <a href="cart.php" class="btn btn-outline btn-block" style="margin-top: 10px;">
                            <i class="fas fa-arrow-left"></i> Back to Cart
                        </a>
                    </div>
                </div>
            </form>
        </section>
    </div>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> NeuroBit Labs — Powering the Next Generation of Innovation.</p>
        </div>
    </footer>

    <script>
    // Mobile Menu Functions
    function toggleMobileMenu() {
        const navLinks = document.getElementById('navLinks');
        const navOverlay = document.getElementById('navOverlay');
        const menuIcon = document.getElementById('menuIcon');

        navLinks.classList.toggle('active');
        navOverlay.classList.toggle('active');

        if (navLinks.classList.contains('active')) {
            menuIcon.classList.remove('fa-bars');
            menuIcon.classList.add('fa-times');
            document.body.style.overflow = 'hidden';
        } else {
            menuIcon.classList.remove('fa-times');
            menuIcon.classList.add('fa-bars');
            document.body.style.overflow = '';
        }
    }

    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            const navLinks = document.getElementById('navLinks');
            const navOverlay = document.getElementById('navOverlay');
            const menuIcon = document.getElementById('menuIcon');

            if (navLinks.classList.contains('active')) {
                navLinks.classList.remove('active');
                navOverlay.classList.remove('active');
                menuIcon.classList.remove('fa-times');
                menuIcon.classList.add('fa-bars');
                document.body.style.overflow = '';
            }
        }
    });

    // Flash message auto-hide
    setTimeout(() => {
        const flash = document.querySelector('.flash-message');
        if (flash) {
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 300);
        }
    }, 5000);
    </script>
</body>
</html>
