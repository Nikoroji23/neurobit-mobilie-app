<?php
require_once '../config.php';

// Check if admin
if (!isAdmin()) {
    setFlashMessage('error', 'Access denied');
    redirect('../index.php');
}

// Get statistics
$stats = [];

// Total products
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
$stats['products'] = $stmt->fetch()['count'];

// Total orders
$stmt = $pdo->query("SELECT COUNT(*) as count FROM orders");
$stats['orders'] = $stmt->fetch()['count'];

// Total customers
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE is_admin = 0");
$stats['customers'] = $stmt->fetch()['count'];

// Total revenue
$stmt = $pdo->query("SELECT SUM(total_amount) as total FROM orders WHERE status != 'cancelled'");
$stats['revenue'] = $stmt->fetch()['total'] ?? 0;

// Low stock products
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE stock < 10 AND stock > 0");
$stats['low_stock'] = $stmt->fetch()['count'];

// Out of stock products
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE stock = 0");
$stats['out_of_stock'] = $stmt->fetch()['count'];

// Recent orders
$stmt = $pdo->query("
    SELECT o.*, u.email, u.first_name, u.last_name 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$recentOrders = $stmt->fetchAll();

// Sales data for chart (last 7 days)
$stmt = $pdo->query("
    SELECT DATE(created_at) as date, COUNT(*) as orders, SUM(total_amount) as revenue
    FROM orders 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    AND status != 'cancelled'
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");
$salesData = $stmt->fetchAll();

// Format for chart
$chartLabels = [];
$chartRevenue = [];
$chartOrders = [];

foreach ($salesData as $data) {
    $chartLabels[] = date('M j', strtotime($data['date']));
    $chartRevenue[] = (float)$data['revenue'];
    $chartOrders[] = (int)$data['orders'];
}

// Top selling products
$stmt = $pdo->query("
    SELECT p.name, p.image, SUM(oi.quantity) as total_sold
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status != 'cancelled'
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 5
");
$topProducts = $stmt->fetchAll();

// Low stock products list
$stmt = $pdo->query("
    SELECT * FROM products 
    WHERE stock < 10 
    ORDER BY stock ASC 
    LIMIT 5
");
$lowStockProducts = $stmt->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - NeuroBit Labs Admin</title>
    <link rel="stylesheet" href="admin-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="sidebar-header">
                <a href="../index.php" class="logo">
                    <i class="fas fa-microchip"></i>
                    <span>NeuroBit Labs</span>
                </a>
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
            
            <div class="admin-user">
                <div class="admin-avatar">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="admin-info">
                    <p class="admin-name"><?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Admin'); ?></p>
                    <p class="admin-role">Administrator</p>
                </div>
            </div>
            
            <nav class="admin-nav">
                <div class="nav-section">
                    <p class="nav-label">Main</p>
                    <ul>
                        <li><a href="index.php" class="active">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a></li>
                    </ul>
                </div>
                
                <div class="nav-section">
                    <p class="nav-label">Store</p>
                    <ul>
                        <li><a href="products.php">
                            <i class="fas fa-box"></i>
                            <span>Products</span>
                        </a></li>
                        <li><a href="inventory.php">
                            <i class="fas fa-warehouse"></i>
                            <span>Inventory</span>
                            <?php if ($stats['low_stock'] > 0): ?>
                            <span class="nav-badge"><?php echo $stats['low_stock']; ?></span>
                            <?php endif; ?>
                        </a></li>
                        <li><a href="orders.php">
                            <i class="fas fa-shopping-bag"></i>
                            <span>Orders</span>
                        </a></li>
                    </ul>
                </div>
                
                <div class="nav-section">
                    <p class="nav-label">Customers</p>
                    <ul>
                        <li><a href="customers.php">
                            <i class="fas fa-users"></i>
                            <span>Customers</span>
                        </a></li>
                    </ul>
                </div>
                
                <div class="nav-section">
                    <p class="nav-label">Settings</p>
                    <ul>
                        <li><a href="settings.php">
                            <i class="fas fa-cog"></i>
                            <span>Settings</span>
                        </a></li>
                        <li><a href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a></li>
                    </ul>
                </div>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="admin-main">
            <!-- Mobile Header -->
            <div class="mobile-header">
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <span class="mobile-title">Dashboard</span>
                <div></div>
            </div>
            
            <!-- Flash Messages -->
            <?php if ($flash): ?>
            <div class="toast toast-<?php echo $flash['type']; ?>" id="flashMessage">
                <i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <span><?php echo $flash['message']; ?></span>
                <button onclick="document.getElementById('flashMessage').remove()" class="toast-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <?php endif; ?>
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title">
                    <h1>Dashboard</h1>
                    <p>Welcome back, <?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Admin'); ?>! Here's what's happening.</p>
                </div>
                <div class="header-actions">
                    <a href="product-add.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Product
                    </a>
                </div>
            </div>
            
            <!-- Alert Banners -->
            <?php if ($stats['low_stock'] > 0): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Low Stock Alert!</strong> You have <?php echo $stats['low_stock']; ?> product(s) with low inventory. 
                    <a href="inventory.php?filter=low">View now</a>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($stats['out_of_stock'] > 0): ?>
            <div class="alert alert-danger">
                <i class="fas fa-times-circle"></i>
                <div>
                    <strong>Out of Stock!</strong> <?php echo $stats['out_of_stock']; ?> product(s) are completely out of stock. 
                    <a href="inventory.php?filter=out">Restock now</a>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card primary">
                    <div class="stat-icon">
                        <i class="fas fa-peso-sign"></i>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Total Revenue</p>
                        <p class="stat-value"><?php echo formatCurrency($stats['revenue']); ?></p>
                    </div>
                </div>
                <div class="stat-card success">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Total Orders</p>
                        <p class="stat-value"><?php echo number_format($stats['orders']); ?></p>
                    </div>
                </div>
                <div class="stat-card primary">
                    <div class="stat-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Products</p>
                        <p class="stat-value"><?php echo number_format($stats['products']); ?></p>
                    </div>
                </div>
                <div class="stat-card warning">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Customers</p>
                        <p class="stat-value"><?php echo number_format($stats['customers']); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 24px;">
                <!-- Sales Chart -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-chart-line"></i>
                            Sales Overview
                        </h3>
                        <select class="form-select" style="width: auto; font-size: 12px;">
                            <option>Last 7 Days</option>
                            <option>Last 30 Days</option>
                        </select>
                    </div>
                    <div class="card-body">
                        <div style="height: 300px;">
                            <canvas id="salesChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Top Products -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-fire"></i>
                            Top Products
                        </h3>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php foreach ($topProducts as $index => $product): ?>
                        <div style="display: flex; align-items: center; gap: 14px; padding: 14px 20px; border-bottom: 1px solid var(--border-color);">
                            <span style="width: 28px; height: 28px; background: <?php echo $index < 3 ? 'var(--primary-gradient)' : 'var(--bg-tertiary)'; ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; color: <?php echo $index < 3 ? 'white' : 'var(--text-muted)'; ?>;">
                                <?php echo $index + 1; ?>
                            </span>
                            <img src="../img/<?php echo htmlspecialchars($product['image']); ?>" alt="" style="width: 40px; height: 40px; object-fit: cover; border-radius: var(--radius-md);">
                            <div style="flex: 1; min-width: 0;">
                                <p style="font-weight: 500; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($product['name']); ?></p>
                                <p style="font-size: 12px; color: var(--text-muted);"><?php echo $product['total_sold']; ?> sold</p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Orders & Low Stock -->
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px;">
                <!-- Recent Orders -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-clock"></i>
                            Recent Orders
                        </h3>
                        <a href="orders.php" class="btn btn-secondary btn-sm">View All</a>
                    </div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): 
                                    $statusClass = match($order['status']) {
                                        'pending' => 'status-pending',
                                        'processing' => 'status-processing',
                                        'shipped' => 'status-shipped',
                                        'delivered' => 'status-delivered',
                                        'cancelled' => 'status-cancelled',
                                        default => 'status-pending'
                                    };
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '')); ?></td>
                                    <td><strong style="color: var(--accent-cyan);"><?php echo formatCurrency($order['total_amount']); ?></strong></td>
                                    <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Low Stock -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-exclamation-triangle"></i>
                            Low Stock Items
                        </h3>
                        <a href="inventory.php" class="btn btn-secondary btn-sm">Manage</a>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php foreach ($lowStockProducts as $product): ?>
                        <div style="display: flex; align-items: center; gap: 14px; padding: 14px 20px; border-bottom: 1px solid var(--border-color);">
                            <img src="../img/<?php echo htmlspecialchars($product['image']); ?>" alt="" style="width: 44px; height: 44px; object-fit: cover; border-radius: var(--radius-md);">
                            <div style="flex: 1; min-width: 0;">
                                <p style="font-weight: 500; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($product['name']); ?></p>
                                <p style="font-size: 12px; color: var(--text-muted);"><?php echo htmlspecialchars($product['category']); ?></p>
                            </div>
                            <span class="stock-badge <?php echo $product['stock'] == 0 ? 'stock-low' : 'stock-medium'; ?>" style="flex-shrink: 0;">
                                <?php echo $product['stock'] == 0 ? 'Out' : $product['stock'] . ' left'; ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($lowStockProducts)): ?>
                        <div style="padding: 40px; text-align: center; color: var(--text-muted);">
                            <i class="fas fa-check-circle" style="font-size: 48px; margin-bottom: 16px; color: var(--accent-green);"></i>
                            <p>All products are well stocked!</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    // Sidebar Toggle
    document.getElementById('sidebarToggle')?.addEventListener('click', function() {
        document.getElementById('adminSidebar').classList.toggle('collapsed');
    });
    
    document.getElementById('mobileMenuToggle')?.addEventListener('click', function() {
        document.getElementById('adminSidebar').classList.toggle('mobile-open');
    });
    
    // Sales Chart
    const ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chartLabels); ?>,
            datasets: [{
                label: 'Revenue (₱)',
                data: <?php echo json_encode($chartRevenue); ?>,
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                fill: true,
                tension: 0.4,
                borderWidth: 3
            }, {
                label: 'Orders',
                data: <?php echo json_encode($chartOrders); ?>,
                borderColor: '#06b6d4',
                backgroundColor: 'rgba(6, 182, 212, 0.1)',
                fill: true,
                tension: 0.4,
                borderWidth: 2,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index'
            },
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        color: '#94a3b8',
                        usePointStyle: true,
                        padding: 20
                    }
                }
            },
            scales: {
                x: {
                    ticks: {
                        color: '#64748b'
                    },
                    grid: {
                        color: 'rgba(99, 102, 241, 0.1)'
                    }
                },
                y: {
                    ticks: {
                        color: '#64748b',
                        callback: function(value) {
                            return '₱' + value.toLocaleString();
                        }
                    },
                    grid: {
                        color: 'rgba(99, 102, 241, 0.1)'
                    }
                },
                y1: {
                    position: 'right',
                    ticks: {
                        color: '#64748b'
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
    
    // Flash message auto-hide
    setTimeout(() => {
        const flash = document.getElementById('flashMessage');
        if (flash) {
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 300);
        }
    }, 4000);
    </script>
</body>
</html>
