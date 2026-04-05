<?php
require_once '../config.php';

// Check if admin
if (!isAdmin()) {
    setFlashMessage('error', 'Access denied');
    redirect('../index.php');
}

// Handle stock update
if (isset($_POST['update_stock'])) {
    $productId = $_POST['product_id'];
    $newStock = $_POST['new_stock'];
    $restockNote = $_POST['restock_note'] ?? '';
    
    $stmt = $pdo->prepare("SELECT stock, name FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    $oldStock = $product['stock'];
    
    $stmt = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
    $stmt->execute([$newStock, $productId]);
    
    $stmt = $pdo->prepare("
        INSERT INTO inventory_logs (product_id, old_stock, new_stock, change_amount, note, updated_by, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$productId, $oldStock, $newStock, $newStock - $oldStock, $restockNote, $_SESSION['user_id']]);
    
    setFlashMessage('success', 'Stock updated for ' . $product['name']);
    redirect('inventory.php');
}

// Filter
$filter = $_GET['filter'] ?? '';
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

$query = "SELECT * FROM products WHERE 1=1";
$params = [];

if ($filter === 'low') {
    $query .= " AND stock < 10 AND stock > 0";
} elseif ($filter === 'out') {
    $query .= " AND stock = 0";
} elseif ($filter === 'in') {
    $query .= " AND stock >= 10";
}

if ($search) {
    $query .= " AND (name LIKE ? OR category LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category) {
    $query .= " AND category = ?";
    $params[] = $category;
}

$query .= " ORDER BY stock ASC, name ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

$stmt = $pdo->query("SELECT DISTINCT category FROM products ORDER BY category");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Stats
$stats = [];
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE stock < 10 AND stock > 0");
$stats['low_stock'] = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE stock = 0");
$stats['out_of_stock'] = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT SUM(stock * price) as value FROM products");
$stats['inventory_value'] = $stmt->fetch()['value'] ?? 0;

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - NeuroBit Labs Admin</title>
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
                        <li><a href="inventory.php" class="active">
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

        <!-- Sidebar Overlay (Mobile) -->
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

        <!-- Main Content -->
        <main class="admin-main">
            <!-- Mobile Header -->
            <div class="mobile-header">
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <span class="mobile-title">Inventory</span>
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
                    <h1>Inventory Management</h1>
                    <p>Track and manage your product stock levels</p>
                </div>
                <div class="header-actions">
                    <form method="POST" action="" style="display: inline;">
                        <input type="hidden" name="test_alert" value="1">
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-bell"></i> Test Alert
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Stats -->
            <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
                <div class="stat-card warning">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Low Stock Items</p>
                        <p class="stat-value"><?php echo $stats['low_stock']; ?></p>
                    </div>
                </div>
                <div class="stat-card danger">
                    <div class="stat-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Out of Stock</p>
                        <p class="stat-value"><?php echo $stats['out_of_stock']; ?></p>
                    </div>
                </div>
                <div class="stat-card success">
                    <div class="stat-icon">
                        <i class="fas fa-peso-sign"></i>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Inventory Value</p>
                        <p class="stat-value"><?php echo formatCurrency($stats['inventory_value']); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Quick Filters -->
            <div class="filter-cards">
                <a href="inventory.php" class="filter-card <?php echo $filter === '' ? 'active' : ''; ?>">
                    <i class="fas fa-boxes" style="color: var(--primary-light);"></i>
                    <span>All Products</span>
                </a>
                <a href="inventory.php?filter=low" class="filter-card <?php echo $filter === 'low' ? 'active' : ''; ?>">
                    <i class="fas fa-exclamation-triangle" style="color: var(--accent-yellow);"></i>
                    <span>Low Stock</span>
                </a>
                <a href="inventory.php?filter=out" class="filter-card <?php echo $filter === 'out' ? 'active' : ''; ?>">
                    <i class="fas fa-times-circle" style="color: var(--accent-red);"></i>
                    <span>Out of Stock</span>
                </a>
                <a href="inventory.php?filter=in" class="filter-card <?php echo $filter === 'in' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle" style="color: var(--accent-green);"></i>
                    <span>In Stock</span>
                </a>
            </div>
            
            <!-- Filter Bar -->
            <form method="GET" action="" class="filter-bar">
                <div class="search-input">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <select name="category" class="form-select" style="width: auto; min-width: 150px;">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="filter" value="<?php echo $filter; ?>">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <?php if ($search || $category): ?>
                <a href="inventory.php?filter=<?php echo $filter; ?>" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </form>
            
            <!-- Inventory Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-warehouse"></i>
                        Inventory List
                    </h3>
                    <span style="color: var(--text-muted); font-size: 14px;"><?php echo count($products); ?> products</span>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Value</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): 
                                $stockValue = $product['stock'] * $product['price'];
                                
                                if ($product['stock'] == 0) {
                                    $stockStatus = 'stock-low';
                                    $stockLabel = 'Out of Stock';
                                } elseif ($product['stock'] < 10) {
                                    $stockStatus = 'stock-medium';
                                    $stockLabel = 'Low Stock';
                                } else {
                                    $stockStatus = 'stock-high';
                                    $stockLabel = 'In Stock';
                                }
                            ?>
                            <tr>
                                <td>
                                    <div class="product-cell">
                                        <img src="../img/<?php echo htmlspecialchars($product['image']); ?>" alt="">
                                        <div class="product-info">
                                            <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                            <span><?php echo formatCurrency($product['price']); ?> each</span>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($product['category']); ?></td>
                                <td>
                                    <strong style="font-size: 18px; <?php echo $product['stock'] < 10 ? 'color: var(--accent-red);' : ''; ?>">
                                        <?php echo $product['stock']; ?>
                                    </strong>
                                </td>
                                <td>
                                    <span class="stock-badge <?php echo $stockStatus; ?>"><?php echo $stockLabel; ?></span>
                                </td>
                                <td><?php echo formatCurrency($stockValue); ?></td>
                                <td>
                                    <button class="action-btn" onclick="openStockModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['stock']; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Cards (shown on mobile only) -->
                <div class="mobile-table-cards">
                    <?php foreach ($products as $product): 
                        $stockValue = $product['stock'] * $product['price'];

                        if ($product['stock'] == 0) {
                            $stockStatus = 'stock-low';
                            $stockLabel = 'Out of Stock';
                        } elseif ($product['stock'] < 10) {
                            $stockStatus = 'stock-medium';
                            $stockLabel = 'Low Stock';
                        } else {
                            $stockStatus = 'stock-high';
                            $stockLabel = 'In Stock';
                        }
                    ?>
                    <div class="mobile-card">
                        <div class="mobile-card-header">
                            <img src="../img/<?php echo htmlspecialchars($product['image']); ?>" alt="">
                            <div class="mobile-card-title">
                                <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                <span><?php echo htmlspecialchars($product['category']); ?></span>
                            </div>
                        </div>
                        <div class="mobile-card-body">
                            <div class="mobile-card-item">
                                <label>Stock</label>
                                <span style="font-size: 18px; font-weight: 700; <?php echo $product['stock'] < 10 ? 'color: var(--accent-red);' : ''; ?>"><?php echo $product['stock']; ?></span>
                            </div>
                            <div class="mobile-card-item">
                                <label>Status</label>
                                <span class="stock-badge <?php echo $stockStatus; ?>"><?php echo $stockLabel; ?></span>
                            </div>
                            <div class="mobile-card-item">
                                <label>Price</label>
                                <span><?php echo formatCurrency($product['price']); ?></span>
                            </div>
                            <div class="mobile-card-item">
                                <label>Value</label>
                                <span><?php echo formatCurrency($stockValue); ?></span>
                            </div>
                        </div>
                        <div class="mobile-card-actions">
                            <button class="btn btn-primary btn-sm" onclick="openStockModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['stock']; ?>)">
                                <i class="fas fa-edit"></i> Update Stock
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Stock Update Modal -->
    <div class="modal-overlay" id="stockModal">
        <div class="modal">
            <div class="modal-header">
                <i class="fas fa-box"></i>
                <h3>Update Stock</h3>
            </div>
            <div class="modal-body">
                <p id="modalProductName" style="font-weight: 600; margin-bottom: 20px; color: var(--text-primary);"></p>
                <form method="POST" action="" id="stockForm">
                    <input type="hidden" name="product_id" id="modalProductId">
                    <div class="form-group">
                        <label>Current Stock</label>
                        <input type="number" id="modalCurrentStock" disabled style="background: var(--bg-tertiary); opacity: 0.7;">
                    </div>
                    <div class="form-group">
                        <label>New Stock Quantity</label>
                        <input type="number" name="new_stock" id="modalNewStock" required min="0">
                    </div>
                    <div class="form-group">
                        <label>Note (optional)</label>
                        <textarea name="restock_note" rows="2" placeholder="e.g., Restocked from supplier"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeStockModal()">Cancel</button>
                <button type="submit" form="stockForm" name="update_stock" class="btn btn-primary">Update Stock</button>
            </div>
        </div>
    </div>

    <script>
    // Sidebar Toggle
    document.getElementById('sidebarToggle')?.addEventListener('click', function() {
        document.getElementById('adminSidebar').classList.toggle('collapsed');
    });
    
    document.getElementById('mobileMenuToggle')?.addEventListener('click', function() {
        document.getElementById('adminSidebar').classList.toggle('mobile-open');
    });
    
    // Stock Modal
    function openStockModal(productId, productName, currentStock) {
        document.getElementById('modalProductId').value = productId;
        document.getElementById('modalProductName').textContent = productName;
        document.getElementById('modalCurrentStock').value = currentStock;
        document.getElementById('modalNewStock').value = currentStock;
        document.getElementById('stockModal').classList.add('active');
    }
    
    function closeStockModal() {
        document.getElementById('stockModal').classList.remove('active');
    }
    
    document.getElementById('stockModal').addEventListener('click', function(e) {
        if (e.target === this) closeStockModal();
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
