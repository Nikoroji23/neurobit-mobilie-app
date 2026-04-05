<?php
require_once 'config.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    setFlashMessage('warning', 'Please login to view your profile');
    redirect('login.php?redirect=profile.php');
}

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Get user's orders
$stmt = $pdo->prepare("
    SELECT * FROM orders 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

// Handle profile update
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $firstName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $city = $_POST['city'] ?? '';
    $postalCode = $_POST['postal_code'] ?? '';
    
    try {
        $stmt = $pdo->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, phone = ?, address = ?, city = ?, postal_code = ? 
            WHERE id = ?
        ");
        $stmt->execute([$firstName, $lastName, $phone, $address, $city, $postalCode, $_SESSION['user_id']]);
        
        $_SESSION['user_name'] = $firstName . ' ' . $lastName;
        $success = 'Profile updated successfully!';
        
        // Refresh user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    } catch (Exception $e) {
        $error = 'Failed to update profile. Please try again.';
    }
}

$flash = getFlashMessage();
$activeTab = $_GET['tab'] ?? 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - NeuroBit Labs</title>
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

    <div class="container">
        <!-- NAVBAR -->
        <nav class="navbar">
            <a href="index.php" class="logo">
                <i class="fas fa-microchip"></i> NeuroBit Labs
            </a>
            <div class="nav-links">
                <a href="index.php#products">Shop</a>
                <a href="index.php?category=Microcontrollers">Boards</a>
                <a href="index.php?category=Microcontrollers">Processors</a>
                <a href="profile.php" class="active">My Account</a>
                <?php if (isAdmin()): ?>
                    <a href="admin/">Admin</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
                <a href="cart.php" class="cart-link">
                    <i class="fas fa-shopping-cart"></i>
                    Cart
                    <span class="cart-count"><?php echo getCartCount($pdo); ?></span>
                </a>
            </div>
        </nav>

        <!-- PROFILE PAGE -->
        <section class="profile-page">
            <div class="profile-grid">
                <!-- Sidebar -->
                <div class="profile-sidebar">
                    <div class="profile-avatar">
                        <div style="width: 100px; height: 100px; border-radius: 50%; background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; font-size: 40px; color: white;">
                            <i class="fas fa-user"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h3>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    
                    <ul class="profile-nav">
                        <li>
                            <a href="?tab=profile" class="<?php echo $activeTab === 'profile' ? 'active' : ''; ?>">
                                <i class="fas fa-user"></i> Profile
                            </a>
                        </li>
                        <li>
                            <a href="?tab=orders" class="<?php echo $activeTab === 'orders' ? 'active' : ''; ?>">
                                <i class="fas fa-shopping-bag"></i> My Orders
                            </a>
                        </li>
                        <li>
                            <a href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- Content -->
                <div class="profile-content">
                    <?php if ($activeTab === 'profile'): ?>
                        <h2><i class="fas fa-user-edit"></i> Edit Profile</h2>
                        
                        <?php if ($success): ?>
                        <div class="flash-message flash-success" style="margin-bottom: 20px;">
                            <?php echo $success; ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                        <div class="flash-message flash-error" style="margin-bottom: 20px;">
                            <?php echo $error; ?>
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="first_name">First Name</label>
                                    <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="last_name">Last Name</label>
                                    <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled style="background: var(--dark-lighter); color: var(--text-muted);">
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="09XX XXX XXXX">
                            </div>
                            
                            <div class="form-group">
                                <label for="address">Address</label>
                                <textarea id="address" name="address" rows="3" placeholder="Your full address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="city">City</label>
                                    <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="postal_code">Postal Code</label>
                                    <input type="text" id="postal_code" name="postal_code" value="<?php echo htmlspecialchars($user['postal_code'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                        </form>
                        
                    <?php elseif ($activeTab === 'orders'): ?>
                        <h2><i class="fas fa-shopping-bag"></i> My Orders</h2>
                        
                        <?php if (empty($orders)): ?>
                        <div class="text-center" style="padding: 60px 20px;">
                            <i class="fas fa-shopping-bag" style="font-size: 60px; color: var(--dark-lighter); margin-bottom: 20px;"></i>
                            <h3 style="margin-bottom: 16px;">No orders yet</h3>
                            <p style="color: var(--text-muted); margin-bottom: 30px;">Start shopping to see your orders here.</p>
                            <a href="index.php#products" class="btn btn-primary">
                                <i class="fas fa-shopping-bag"></i> Start Shopping
                            </a>
                        </div>
                        <?php else: ?>
                        <div class="orders-list">
                            <?php foreach ($orders as $order): 
                                // Get order items
                                $stmt = $pdo->prepare("
                                    SELECT * FROM order_items WHERE order_id = ?
                                ");
                                $stmt->execute([$order['id']]);
                                $orderItems = $stmt->fetchAll();
                                
                                $statusClass = match($order['status']) {
                                    'pending' => 'status-pending',
                                    'processing' => 'status-processing',
                                    'shipped' => 'status-shipped',
                                    'delivered' => 'status-delivered',
                                    'cancelled' => 'status-cancelled',
                                    default => 'status-pending'
                                };
                            ?>
                            <div class="order-card">
                                <div class="order-header">
                                    <div>
                                        <div class="order-number"><?php echo htmlspecialchars($order['order_number']); ?></div>
                                        <div class="order-date"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></div>
                                    </div>
                                    <span class="order-status <?php echo $statusClass; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </div>
                                
                                <div class="order-items">
                                    <?php foreach ($orderItems as $item): ?>
                                    <div class="order-item">
                                        <div style="width: 50px; height: 50px; background: var(--dark-light); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-microchip"></i>
                                        </div>
                                        <div class="order-item-info">
                                            <h5><?php echo htmlspecialchars($item['product_name']); ?></h5>
                                            <p><?php echo $item['quantity']; ?> x <?php echo formatCurrency($item['product_price']); ?></p>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <div class="order-total">
                                    Total: <?php echo formatCurrency($order['total_amount']); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> NeuroBit Labs — Powering the Next Generation of Innovation.</p>
        </div>
    </footer>

    <script>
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
