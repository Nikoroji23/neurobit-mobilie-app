<?php
require_once 'config.php';

$productId = $_GET['id'] ?? 0;

if (!$productId) {
    redirect('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    setFlashMessage('error', 'Product not found');
    redirect('index.php');
}

// Get related products
$stmt = $pdo->prepare("SELECT * FROM products WHERE category = ? AND id != ? LIMIT 4");
$stmt->execute([$product['category'], $productId]);
$relatedProducts = $stmt->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - NeuroBit Labs</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Flash Messages -->
    <?php if ($flash): ?>
    <div class="flash-message flash-<?php echo $flash['type']; ?>" style="position: fixed; top: 20px; right: 20px; z-index: 9999; max-width: 400px;">
        <?php echo $flash['message']; ?>
    </div>
    <?php endif; ?>

    <!-- Cart Overlay -->
    <div class="cart-overlay" id="cartOverlay" onclick="closeCart()"></div>

    <!-- Mobile Nav Overlay -->
    <div class="nav-overlay" id="navOverlay" onclick="toggleMobileMenu()"></div>

    <!-- Cart Sidebar -->
    <aside class="cart-sidebar" id="cartSidebar">
        <div class="cart-header">
            <h3><i class="fas fa-shopping-cart"></i> Your Cart</h3>
            <button class="close-cart" onclick="closeCart()"><i class="fas fa-times"></i></button>
        </div>
        <div class="cart-items" id="cartItems"></div>
        <div class="cart-footer">
            <div class="cart-total">
                <span>Total:</span>
                <span class="cart-total-amount" id="cartTotal">₱0.00</span>
            </div>
            <a href="cart.php" class="btn btn-primary btn-block">View Cart</a>
            <a href="checkout.php" class="btn btn-secondary btn-block" style="margin-top: 10px;">Checkout</a>
        </div>
    </aside>

    <div class="container">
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
                <a href="index.php?category=Sensors">Sensors</a>
                <a href="index.php?category=Tools">Tools</a>
                <?php if (isLoggedIn()): ?>
                    <a href="profile.php">My Account</a>
                    <?php if (isAdmin()): ?>
                        <a href="admin/">Admin</a>
                    <?php endif; ?>
                    <a href="logout.php">Logout</a>
                    <!-- Cart only visible when logged in -->
                    <a href="javascript:void(0)" class="cart-link" onclick="openCart()">
                        <i class="fas fa-shopping-cart"></i>
                        Cart
                        <span class="cart-count" id="navCartCount"><?php echo getCartCount($pdo); ?></span>
                    </a>
                <?php else: ?>
                    <a href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </nav>

        <!-- PRODUCT DETAIL -->
        <section class="product-detail">
            <div class="product-detail-grid">
                <div class="product-detail-image">
                    <img src="img/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                </div>
                
                <div class="product-detail-info">
                    <span class="product-detail-category"><?php echo htmlspecialchars($product['category']); ?></span>
                    <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                    <p class="product-detail-price"><?php echo formatCurrency($product['price']); ?></p>
                    
                    <div class="product-detail-description">
                        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                    </div>
                    
                    <div class="product-detail-meta">
                        <div class="meta-item">
                            <i class="fas fa-box"></i>
                            <span><?php echo $product['stock']; ?> in stock</span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-truck"></i>
                            <span>Free shipping over ₱1000</span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-shield-alt"></i>
                            <span>30-day warranty</span>
                        </div>
                    </div>
                    
                    <div class="product-detail-actions">
                        <div class="quantity-selector">
                            <button onclick="updateQuantity(-1)">-</button>
                            <input type="number" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                            <button onclick="updateQuantity(1)">+</button>
                        </div>
                        <?php if (isLoggedIn()): ?>
                        <button class="btn btn-primary btn-lg" onclick="addToCartDetail(<?php echo $product['id']; ?>)">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <i class="fas fa-cart-plus"></i> Add
                            </button>
                            <?php else: ?>
                            <a href="login.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-sign-in-alt"></i> Login to Buy
                            </a>
                            <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- RELATED PRODUCTS -->
        <?php if (!empty($relatedProducts)): ?>
        <section class="section">
            <div class="section-header">
                <h2>Related Products</h2>
                <p>You might also like these</p>
            </div>
            <div class="products-grid">
                <?php foreach ($relatedProducts as $related): ?>
                <div class="product-card">
                    <a href="product.php?id=<?php echo $related['id']; ?>" class="product-image">
                        <img src="img/<?php echo htmlspecialchars($related['image']); ?>" alt="<?php echo htmlspecialchars($related['name']); ?>">
                    </a>
                    <div class="product-info">
                        <span class="product-category"><?php echo htmlspecialchars($related['category']); ?></span>
                        <h3 class="product-name"><?php echo htmlspecialchars($related['name']); ?></h3>
                        <p class="product-price"><?php echo formatCurrency($related['price']); ?></p>
                        <div class="product-actions">
                            <a href="product.php?id=<?php echo $related['id']; ?>" class="btn btn-outline btn-sm">View</a>
                            <?php if (isLoggedIn()): ?>
                            <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $related['id']; ?>)">
                                <i class="fas fa-cart-plus"></i> Add
                            </button>
                            <?php else: ?>
                            <a href="login.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-sign-in-alt"></i> Login to Buy
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> NeuroBit Labs — Powering the Next Generation of Innovation.</p>
        </div>
    </footer>

    <script>
    function updateQuantity(change) {
        const input = document.getElementById('quantity');
        const newValue = parseInt(input.value) + change;
        const max = parseInt(input.max);
        
        if (newValue >= 1 && newValue <= max) {
            input.value = newValue;
        }
    }

    function addToCartDetail() {
        const productId = <?php echo $productId; ?>;
        const quantity = parseInt(document.getElementById('quantity').value);
        addToCart(productId, quantity);
    }

    // Cart Functions (same as index)
    function openCart() {
        document.getElementById('cartSidebar').classList.add('open');
        document.getElementById('cartOverlay').classList.add('active');
        document.body.style.overflow = 'hidden';
        loadCartItems();
    }

    function closeCart() {
        document.getElementById('cartSidebar').classList.remove('open');
        document.getElementById('cartOverlay').classList.remove('active');
        document.body.style.overflow = '';
    }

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

    function loadCartItems() {
        fetch('ajax/cart-items.php')
            .then(response => response.json())
            .then(data => {
                const cartItems = document.getElementById('cartItems');
                const cartTotal = document.getElementById('cartTotal');
                
                if (data.items.length === 0) {
                    cartItems.innerHTML = `
                        <div class="cart-empty">
                            <i class="fas fa-shopping-cart"></i>
                            <p>Your cart is empty</p>
                            <a href="index.php#products" class="btn btn-primary btn-sm" style="margin-top: 20px;">Start Shopping</a>
                        </div>
                    `;
                } else {
                    cartItems.innerHTML = data.items.map(item => `
                        <div class="cart-item">
                            <div class="cart-item-image">
                                <img src="img/${item.image}" alt="${item.name}">
                            </div>
                            <div class="cart-item-details">
                                <div class="cart-item-name">${item.name}</div>
                                <div class="cart-item-price">₱${parseFloat(item.price).toLocaleString('en-US', {minimumFractionDigits: 2})}</div>
                                <div class="cart-item-actions">
                                    <button class="qty-btn" onclick="updateCartItem(${item.product_id}, -1)">-</button>
                                    <span class="cart-item-qty">${item.quantity}</span>
                                    <button class="qty-btn" onclick="updateCartItem(${item.product_id}, 1)">+</button>
                                    <span class="remove-item" onclick="removeCartItem(${item.product_id})">
                                        <i class="fas fa-trash"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    `).join('');
                }
                
                cartTotal.textContent = '₱' + parseFloat(data.total).toLocaleString('en-US', {minimumFractionDigits: 2});
                document.getElementById('navCartCount').textContent = data.count;
            });
    }

    function addToCart(productId, quantity = 1) {
        fetch('ajax/cart-add.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `product_id=${productId}&quantity=${quantity}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('navCartCount').textContent = data.count;
                openCart();
            } else {
                alert(data.message);
            }
        });
    }

    function updateCartItem(productId, change) {
        fetch('ajax/cart-update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `product_id=${productId}&change=${change}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadCartItems();
                document.getElementById('navCartCount').textContent = data.count;
            }
        });
    }

    function removeCartItem(productId) {
        fetch('ajax/cart-remove.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `product_id=${productId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadCartItems();
                document.getElementById('navCartCount').textContent = data.count;
            }
        });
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
