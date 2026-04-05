<?php
require_once '../config.php';

// Check if admin
if (!isAdmin()) {
    setFlashMessage('error', 'Access denied');
    redirect('../index.php');
}

// Handle customer actions
if (isset($_POST['action'])) {
    $customerId = $_POST['customer_id'] ?? 0;
    
    if ($_POST['action'] === 'toggle_status') {
        $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$customerId]);
        setFlashMessage('success', 'Customer status updated');
    }
    
    redirect('customers.php');
}

// Search and filter
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

$query = "
    SELECT u.*, 
           COUNT(DISTINCT o.id) as total_orders,
           COALESCE(SUM(o.total_amount), 0) as total_spent
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id AND o.status != 'cancelled'
    WHERE u.is_admin = 0
";
$params = [];

if ($search) {
    $query .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status !== '') {
    $query .= " AND u.is_active = ?";
    $params[] = $status;
}

$query .= " GROUP BY u.id ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$customers = $stmt->fetchAll();

// Pagination
$page = $_GET['page'] ?? 1;
$perPage = 10;
$totalCustomers = count($customers);
$totalPages = ceil($totalCustomers / $perPage);
$offset = ($page - 1) * $perPage;
$customers = array_slice($customers, $offset, $perPage);

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - NeuroBit Labs Admin</title>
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
                        <li><a href="orders.php">
                            <i class="fas fa-shopping-bag"></i>
                            <span>Orders</span>
                        </a></li>
                    </ul>
                </div>
                
                <div class="nav-section">
                    <p class="nav-label">Customers</p>
                    <ul>
                        <li><a href="customers.php" class="active">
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
                <span class="mobile-title">Customers</span>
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
                    <h1>Customers</h1>
                    <p>Manage your customer accounts</p>
                </div>
            </div>
            
            <!-- Filter Bar -->
            <form method="GET" action="" class="filter-bar">
                <div class="search-input">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search customers by name or email..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <select name="status" class="form-select" style="width: auto; min-width: 130px;">
                    <option value="">All Status</option>
                    <option value="1" <?php echo $status === '1' ? 'selected' : ''; ?>>Active</option>
                    <option value="0" <?php echo $status === '0' ? 'selected' : ''; ?>>Inactive</option>
                </select>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <?php if ($search || $status !== ''): ?>
                <a href="customers.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </form>
            
            <!-- Customers Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-users"></i>
                        Customer List
                    </h3>
                    <span style="color: var(--text-muted); font-size: 14px;"><?php echo $totalCustomers; ?> total</span>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Contact</th>
                                <th>Orders</th>
                                <th>Total Spent</th>
                                <th>Joined</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td>
                                    <div class="product-cell">
                                        <div style="width: 44px; height: 44px; background: var(--primary-gradient); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; font-size: 18px; color: white; font-weight: 600;">
                                            <?php echo strtoupper(substr($customer['first_name'] ?? 'U', 0, 1)); ?>
                                        </div>
                                        <div class="product-info">
                                            <h4><?php echo htmlspecialchars(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')); ?></h4>
                                            <span>ID: #<?php echo $customer['id']; ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="product-info">
                                        <h4><?php echo htmlspecialchars($customer['email']); ?></h4>
                                        <span><?php echo htmlspecialchars($customer['phone'] ?? 'No phone'); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span style="background: var(--bg-tertiary); padding: 6px 14px; border-radius: var(--radius-full); font-size: 13px; font-weight: 600;">
                                        <?php echo $customer['total_orders']; ?>
                                    </span>
                                </td>
                                <td>
                                    <strong style="color: var(--accent-cyan);"><?php echo formatCurrency($customer['total_spent']); ?></strong>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($customer['created_at'])); ?></td>
                                <td>
                                    <?php if ($customer['is_active']): ?>
                                        <span class="stock-badge stock-high">Active</span>
                                    <?php else: ?>
                                        <span class="stock-badge stock-low">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="customer-view.php?id=<?php echo $customer['id']; ?>" class="action-btn" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <button type="submit" class="action-btn <?php echo $customer['is_active'] ? 'danger' : ''; ?>" 
                                                    title="<?php echo $customer['is_active'] ? 'Deactivate' : 'Activate'; ?>"
                                                    onclick="return confirm('Are you sure?')">
                                                <i class="fas fa-<?php echo $customer['is_active'] ? 'ban' : 'check'; ?>"></i>
                                            </button>
                                        </form>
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
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php else: ?>
                    <span class="disabled"><i class="fas fa-chevron-left"></i></span>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == $page): ?>
                        <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>">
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
    // Sidebar Toggle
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
