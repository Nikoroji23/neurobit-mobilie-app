<?php
require_once '../config.php';

// Check if admin
if (!isAdmin()) {
    setFlashMessage('error', 'Access denied');
    redirect('../index.php');
}

// Handle status update
if (isset($_POST['update_status'])) {
    $orderId = $_POST['order_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $orderId]);
    setFlashMessage('success', 'Order status updated');
    redirect('orders.php');
}

// Filter and search
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

// Build query
$query = "
    SELECT o.*, u.email, u.first_name, u.last_name 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE 1=1
";
$params = [];

if ($search) {
    $query .= " AND (o.order_number LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($statusFilter) {
    $query .= " AND o.status = ?";
    $params[] = $statusFilter;
}

if ($dateFrom) {
    $query .= " AND DATE(o.created_at) >= ?";
    $params[] = $dateFrom;
}

if ($dateTo) {
    $query .= " AND DATE(o.created_at) <= ?";
    $params[] = $dateTo;
}

$query .= " ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Pagination
$page = $_GET['page'] ?? 1;
$perPage = 10;
$totalOrders = count($orders);
$totalPages = ceil($totalOrders / $perPage);
$offset = ($page - 1) * $perPage;
$orders = array_slice($orders, $offset, $perPage);

// Get order stats
$stats = [];
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
$statusCounts = $stmt->fetchAll();
foreach ($statusCounts as $sc) {
    $stats[$sc['status']] = $sc['count'];
}
$stats['all'] = array_sum($stats);

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - NeuroBit Labs Admin</title>
    <link rel="stylesheet" href="admin-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
                        <li><a href="index.php">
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
                        </a></li>
                        <li><a href="orders.php" class="active">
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

        <!-- Sidebar Overlay (Mobile) -->
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

        <!-- Main Content -->
        <main class="admin-main">
            <!-- Mobile Header -->
            <div class="mobile-header">
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <span class="mobile-title">Orders</span>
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
                    <h1>Orders</h1>
                    <p>Manage customer orders and track status</p>
                </div>
            </div>
            
            <!-- Quick Filter Cards -->
            <div class="filter-cards">
                <a href="orders.php" class="filter-card <?php echo $statusFilter === '' ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i>
                    <span>All Orders</span>
                    <strong><?php echo $stats['all'] ?? 0; ?></strong>
                </a>
                <a href="orders.php?status=pending" class="filter-card <?php echo $statusFilter === 'pending' ? 'active' : ''; ?>">
                    <i class="fas fa-clock" style="color: var(--accent-yellow);"></i>
                    <span>Pending</span>
                    <strong><?php echo $stats['pending'] ?? 0; ?></strong>
                </a>
                <a href="orders.php?status=processing" class="filter-card <?php echo $statusFilter === 'processing' ? 'active' : ''; ?>">
                    <i class="fas fa-cog" style="color: var(--primary-light);"></i>
                    <span>Processing</span>
                    <strong><?php echo $stats['processing'] ?? 0; ?></strong>
                </a>
                <a href="orders.php?status=shipped" class="filter-card <?php echo $statusFilter === 'shipped' ? 'active' : ''; ?>">
                    <i class="fas fa-shipping-fast" style="color: var(--accent-cyan);"></i>
                    <span>Shipped</span>
                    <strong><?php echo $stats['shipped'] ?? 0; ?></strong>
                </a>
                <a href="orders.php?status=delivered" class="filter-card <?php echo $statusFilter === 'delivered' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle" style="color: var(--accent-green);"></i>
                    <span>Delivered</span>
                    <strong><?php echo $stats['delivered'] ?? 0; ?></strong>
                </a>
            </div>
            
            <!-- Filter Bar -->
            <form method="GET" action="" class="filter-bar">
                <div class="search-input">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search orders..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <input type="date" name="date_from" class="form-select" style="width: auto;" value="<?php echo $dateFrom; ?>">
                <input type="date" name="date_to" class="form-select" style="width: auto;" value="<?php echo $dateTo; ?>">
                <input type="hidden" name="status" value="<?php echo $statusFilter; ?>">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <?php if ($search || $dateFrom || $dateTo): ?>
                <a href="orders.php?status=<?php echo $statusFilter; ?>" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </form>
            
            <!-- Orders Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-shopping-bag"></i>
                        Order List
                    </h3>
                    <span style="color: var(--text-muted); font-size: 14px;"><?php echo $totalOrders; ?> orders</span>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): 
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
                                <td>
                                    <div class="product-info">
                                        <h4><?php echo htmlspecialchars(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '')); ?></h4>
                                        <span><?php echo htmlspecialchars($order['email']); ?></span>
                                    </div>
                                </td>
                                <td><strong style="color: var(--accent-cyan);"><?php echo formatCurrency($order['total_amount']); ?></strong></td>
                                <td>
                                    <form method="POST" action="" style="display: flex; gap: 8px; align-items: center;">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <select name="status" class="form-select" onchange="this.form.submit()" style="min-width: 130px; font-size: 12px; padding: 8px 32px 8px 12px;">
                                            <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                            <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                            <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                            <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                        <button type="submit" name="update_status" style="display: none;"></button>
                                    </form>
                                </td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></td>
                                <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="order-view.php?id=<?php echo $order['id']; ?>" class="action-btn" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $statusFilter; ?>&date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php else: ?>
                    <span class="disabled"><i class="fas fa-chevron-left"></i></span>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == $page): ?>
                        <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $statusFilter; ?>&date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $statusFilter; ?>&date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php else: ?>
                    <span class="disabled"><i class="fas fa-chevron-right"></i></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
    // Mobile Sidebar Toggle
    function toggleSidebar() {
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.getElementById('sidebarOverlay');

        sidebar.classList.toggle('mobile-open');
        overlay.classList.toggle('active');

        if (sidebar.classList.contains('mobile-open')) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
    }

    window.addEventListener('resize', function() {
        if (window.innerWidth > 1024) {
            const sidebar = document.getElementById('adminSidebar');
            const overlay = document.getElementById('sidebarOverlay');

            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    });

    document.getElementById('mobileMenuToggle').addEventListener('click', toggleSidebar);

    // Desktop Sidebar Toggle
    document.getElementById('sidebarToggle')?.addEventListener('click', function() {
        document.getElementById('adminSidebar').classList.toggle('collapsed');
    });
    
    document.getElementById('mobileMenuToggle')?.addEventListener('click', function() {
        document.getElementById('adminSidebar').classList.toggle('mobile-open');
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
