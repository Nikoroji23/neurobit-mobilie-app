<?php
require_once 'config.php';

// Get cart items
$cartItems = [];
$cartTotal = 0;

if (isLoggedIn()) {
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.price, p.image, p.stock, p.category 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cartItems = $stmt->fetchAll();
} else {
    if (isset($_SESSION['guest_cart']) && !empty($_SESSION['guest_cart'])) {
        foreach ($_SESSION['guest_cart'] as $productId => $cartItem) {
            $stmt = $pdo->prepare("SELECT id, name, price, image, stock, category FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            
            if ($product) {
                $cartItems[] = [
                    'product_id' => $productId,
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image' => $product['image'],
                    'stock' => $product['stock'],
                    'category' => $product['category'],
                    'quantity' => $cartItem['quantity']
                ];
            }
        }
    }
}

// Calculate totals
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$shipping = $subtotal >= 1000 ? 0 : 100;
$total = $subtotal + $shipping;

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - NeuroBit Labs</title>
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
                <?php if (isLoggedIn()): ?>
                    <a href="profile.php">My Account</a>
                    <?php if (isAdmin()): ?>
                        <a href="admin/">Admin</a>
                    <?php endif; ?>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                <?php endif; ?>
                <a href="cart.php" class="cart-link">
                    <i class="fas fa-shopping-cart"></i>
                    Cart
                    <span class="cart-count"><?php echo count($cartItems); ?></span>
                </a>
            </div>
        </nav>

        <!-- CART PAGE -->
        <section class="cart-page">
            <h1><i class="fas fa-shopping-cart"></i> Shopping Cart</h1>
            
            <?php if (empty($cartItems)): ?>
            <div class="text-center" style="padding: 80px 20px;">
                <i class="fas fa-shopping-cart" style="font-size: 80px; color: var(--dark-lighter); margin-bottom: 30px;"></i>
                <h2 style="margin-bottom: 16px;">Your cart is empty</h2>
                <p style="color: var(--text-muted); margin-bottom: 30px;">Looks like you haven't added any items yet.</p>
                <a href="index.php#products" class="btn btn-primary btn-lg">
                    <i class="fas fa-shopping-bag"></i> Start Shopping
                </a>
            </div>
            <?php else: ?>
            <div style="display: grid; grid-template-columns: 1fr 400px; gap: 40px;">
                <div>
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): 
                                $itemTotal = $item['price'] * $item['quantity'];
                            ?>
                            <tr data-product-id="<?php echo $item['product_id']; ?>">
                                <td>
                                    <div class="cart-product">
                                        <img src="img/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                        <div class="cart-product-info">
                                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                            <p><?php echo htmlspecialchars($item['category']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo formatCurrency($item['price']); ?></td>
                                <td>
                                    <div class="quantity-selector" style="height: 40px;">
                                        <button onclick="updateQuantity(<?php echo $item['product_id']; ?>, -1)" style="width: 36px; height: 36px;">-</button>
                                        <input type="number" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>" readonly style="width: 50px; height: 36px;">
                                        <button onclick="updateQuantity(<?php echo $item['product_id']; ?>, 1)" style="width: 36px; height: 36px;">+</button>
                                    </div>
                                </td>
                                <td class="item-total"><?php echo formatCurrency($itemTotal); ?></td>
                                <td>
                                    <button class="btn btn-danger btn-sm" onclick="removeItem(<?php echo $item['product_id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div style="margin-top: 20px;">
                        <a href="index.php#products" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Continue Shopping
                        </a>
                    </div>
                </div>
                
                <div class="cart-summary">
                    <h3>Order Summary</h3>
                    
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span id="subtotal"><?php echo formatCurrency($subtotal); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span id="shipping"><?php echo $shipping == 0 ? 'FREE' : formatCurrency($shipping); ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span id="total"><?php echo formatCurrency($total); ?></span>
                    </div>
                    
                    <?php if (!isLoggedIn()): ?>
                    <div class="flash-message flash-warning" style="margin: 20px 0;">
                        <i class="fas fa-info-circle"></i> Please <a href="login.php">login</a> or <a href="register.php">register</a> to checkout
                    </div>
                    <?php endif; ?>
                    
                    <a href="<?php echo isLoggedIn() ? 'checkout.php' : 'login.php?redirect=checkout.php'; ?>" class="btn btn-primary btn-block btn-lg" style="margin-top: 20px;">
                        <i class="fas fa-credit-card"></i> Proceed to Checkout
                    </a>
                    
                    <?php if ($subtotal < 1000): ?>
                    <p style="text-align: center; margin-top: 15px; color: var(--text-muted); font-size: 14px;">
                        <i class="fas fa-truck"></i> Add <?php echo formatCurrency(1000 - $subtotal); ?> more for free shipping!
                    </p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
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

    function updateQuantity(productId, change) {
        fetch('ajax/cart-update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `product_id=${productId}&change=${change}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        });
    }

    function removeItem(productId) {
        if (confirm('Are you sure you want to remove this item?')) {
            fetch('ajax/cart-remove.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `product_id=${productId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }
    }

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
