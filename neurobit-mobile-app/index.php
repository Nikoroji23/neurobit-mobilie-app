<?php
require_once 'config.php';

// Get featured products
$stmt = $pdo->query("SELECT * FROM products WHERE featured = 1 LIMIT 6");
$featuredProducts = $stmt->fetchAll();

// Get all categories with product counts
$stmt = $pdo->query("
    SELECT category, COUNT(*) as count 
    FROM products 
    GROUP BY category 
    ORDER BY count DESC
");
$categories = $stmt->fetchAll();

// Get flash message
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NeuroBit Labs - Next-Gen Microcontrollers for Makers & Innovators</title>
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
        <div class="cart-items" id="cartItems">
            <!-- Cart items loaded via AJAX -->
        </div>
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

        <!-- HERO SECTION -->
        <section class="hero">
            <div class="hero-content">
                <h1>Next-Gen Microcontrollers for Makers & Innovators</h1>
                <p>Discover high-performance processors, dev boards, and embedded solutions built for creators. From Arduino to Raspberry Pi, we have everything you need to bring your ideas to life.</p>
                <div class="hero-buttons">
                    <a href="#products" class="btn btn-primary btn-lg">
                        <i class="fas fa-shopping-bag"></i> Shop Now
                    </a>
                    <a href="#categories" class="btn btn-secondary btn-lg">
                        <i class="fas fa-th-large"></i> Explore Categories
                    </a>
                </div>
            </div>
            <img src="img/hero.jpg" alt="NeuroBit Labs Hero" class="hero-image">
        </section>
    </div>

    <!-- FEATURED CATEGORIES -->
    <section class="section section-light" id="categories">
        <div class="container">
            <div class="section-header">
                <h2>Featured Categories</h2>
                <p>Browse our wide selection of electronics components</p>
            </div>
            <div class="category-grid">
                <?php foreach ($categories as $cat): 
                    $icon = match($cat['category']) {
                        'Microcontrollers' => 'microchip',
                        'Sensors' => 'thermometer-half',
                        'Power' => 'bolt',
                        'Tools' => 'tools',
                        'Modules' => 'cube',
                        'Accessories' => 'plug',
                        default => 'box'
                    };
                ?>
                <a href="index.php?category=<?php echo urlencode($cat['category']); ?>" class="category-card">
                    <i class="fas fa-<?php echo $icon; ?>"></i>
                    <h3><?php echo htmlspecialchars($cat['category']); ?></h3>
                    <p><?php echo $cat['count']; ?> products</p>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- PRODUCTS SECTION -->
    <section class="section" id="products">
        <div class="container">
            <div class="section-header">
                <h2><?php echo isset($_GET['category']) ? htmlspecialchars($_GET['category']) : 'Best Sellers'; ?></h2>
                <p>Handpicked selection of our most popular products</p>
            </div>
            <div class="products-grid">
                <?php 
                if (isset($_GET['category'])) {
                    $stmt = $pdo->prepare("SELECT * FROM products WHERE category = ? ORDER BY id DESC");
                    $stmt->execute([$_GET['category']]);
                    $products = $stmt->fetchAll();
                } else {
                    $stmt = $pdo->query("SELECT * FROM products ORDER BY featured DESC, id DESC LIMIT 8");
                    $products = $stmt->fetchAll();
                }
                
                foreach ($products as $product): 
                ?>
                <div class="product-card">
                    <a href="product.php?id=<?php echo $product['id']; ?>" class="product-image">
                        <img src="img/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    </a>
                    <div class="product-info">
                        <span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span>
                        <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="product-price"><?php echo formatCurrency($product['price']); ?></p>
                        <div class="product-actions">
                            <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline btn-sm">View</a>
                            <?php if (isLoggedIn()): ?>
                            <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $product['id']; ?>)">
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
            
            <?php if (isset($_GET['category'])): ?>
            <div class="text-center mt-4">
                <a href="index.php#products" class="btn btn-secondary">View All Products</a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- WHY CHOOSE US -->
    <section class="section section-light">
        <div class="container">
            <div class="section-header">
                <h2>Why Choose NeuroBit Labs</h2>
                <p>We provide the best experience for makers and innovators</p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <i class="fas fa-shipping-fast"></i>
                    <h3>Fast Shipping</h3>
                    <p>Quick delivery nationwide with real-time tracking</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-shield-alt"></i>
                    <h3>Quality Guaranteed</h3>
                    <p>All products tested and verified for quality</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-headset"></i>
                    <h3>Expert Support</h3>
                    <p>Technical support from experienced engineers</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-undo"></i>
                    <h3>Easy Returns</h3>
                    <p>30-day hassle-free return policy</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA SECTION -->
    <section class="cta">
        <h2>Join the Neuro Community</h2>
        <p>Get exclusive deals, tutorials, and early access to new products</p>
        <div class="cta-buttons">
            <a href="index.php#products" class="btn btn-primary btn-lg">Shop Now</a>
            <a href="index.php?category=Microcontrollers" class="btn btn-secondary btn-lg">Explore Boards</a>
        </div>
        <form class="newsletter-form" id="newsletterForm">
            <input type="email" id="newsletterEmail" placeholder="Enter your email" required>
            <button type="submit" class="btn btn-primary">Subscribe</button>
        </form>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="index.php" class="logo">
                        <i class="fas fa-microchip"></i> NeuroBit Labs
                    </a>
                    <p>Powering the next generation of innovation with quality electronics and microcontrollers.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                <div class="footer-links">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="index.php#products">Shop</a></li>
                        <li><a href="index.php?category=Microcontrollers">Boards</a></li>
                        <li><a href="index.php?category=Sensors">Sensors</a></li>
                    </ul>
                </div>
                <div class="footer-links">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="#">Contact Us</a></li>
                        <li><a href="#">FAQs</a></li>
                        <li><a href="#">Shipping Info</a></li>
                        <li><a href="#">Returns</a></li>
                    </ul>
                </div>
                <div class="footer-contact">
                    <h4>Contact</h4>
                    <p><i class="fas fa-envelope"></i> support@neurobit.labs</p>
                    <p><i class="fas fa-phone"></i> +63 999 5801 096</p>
                    <p><i class="fas fa-map-marker-alt"></i> Loma De Gato, Marilao, Bulacan</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> NeuroBit Labs — Powering the Next Generation of Innovation.</p>
            </div>
        </div>
    </footer>

    <script>
    // Cart Functions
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
        
        // Toggle icon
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

    // Close mobile menu on window resize (if open)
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

    // Newsletter Form
    document.getElementById('newsletterForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const email = document.getElementById('newsletterEmail').value;
        
        fetch('ajax/newsletter.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `email=${encodeURIComponent(email)}`
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
            if (data.success) {
                document.getElementById('newsletterEmail').value = '';
            }
        });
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
