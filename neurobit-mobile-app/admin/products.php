<?php
require_once '../config.php';

// Check if admin
if (!isAdmin()) {
    setFlashMessage('error', 'Access denied');
    redirect('../index.php');
}

// Handle bulk delete
if (isset($_POST['bulk_delete'])) {
    $productIds = $_POST['product_ids'] ?? [];
    if (!empty($productIds)) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = $pdo->prepare("DELETE FROM products WHERE id IN ($placeholders)");
        $stmt->execute($productIds);
        setFlashMessage('success', count($productIds) . ' products deleted successfully');
    }
    redirect('products.php');
}

// Handle single delete
if (isset($_GET['delete'])) {
    $productId = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    setFlashMessage('success', 'Product deleted successfully');
    redirect('products.php');
}

// Search and filter
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$stockFilter = $_GET['stock'] ?? '';

// Build query
$query = "SELECT * FROM products WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category) {
    $query .= " AND category = ?";
    $params[] = $category;
}

if ($stockFilter === 'low') {
    $query .= " AND stock < 10 AND stock > 0";
} elseif ($stockFilter === 'out') {
    $query .= " AND stock = 0";
}

$query .= " ORDER BY id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories
$stmt = $pdo->query("SELECT DISTINCT category FROM products ORDER BY category");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Pagination
$page = $_GET['page'] ?? 1;
$perPage = 10;
$totalProducts = count($products);
$totalPages = ceil($totalProducts / $perPage);
$offset = ($page - 1) * $perPage;
$products = array_slice($products, $offset, $perPage);

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - NeuroBit Labs Admin</title>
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
                        <li><a href="products.php" class="active">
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
                <span class="mobile-title">Products</span>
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
                    <h1>Products</h1>
                    <p>Manage your product catalog</p>
                </div>
                <div class="header-actions">
                    <a href="product-add.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Product
                    </a>
                </div>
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
                <select name="stock" class="form-select" style="width: auto; min-width: 130px;">
                    <option value="">All Stock</option>
                    <option value="low" <?php echo $stockFilter === 'low' ? 'selected' : ''; ?>>Low Stock</option>
                    <option value="out" <?php echo $stockFilter === 'out' ? 'selected' : ''; ?>>Out of Stock</option>
                </select>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <?php if ($search || $category || $stockFilter): ?>
                <a href="products.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </form>
            
            <!-- Products Table -->
            <form method="POST" action="" id="bulkForm">
                <div class="card">
                    <div class="card-header">
                        <div style="display: flex; align-items: center; gap: 16px;">
                            <input type="checkbox" id="selectAll" style="width: 18px; height: 18px; cursor: pointer;">
                            <h3 class="card-title">
                                <i class="fas fa-box"></i>
                                Product List
                            </h3>
                        </div>
                        <div style="display: flex; align-items: center; gap: 16px;">
                            <span style="color: var(--text-muted); font-size: 14px;"><?php echo $totalProducts; ?> products</span>
                            <button type="submit" name="bulk_delete" class="btn btn-danger btn-sm" id="bulkDeleteBtn" style="display: none;" onclick="return confirm('Are you sure you want to delete selected products?')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width: 40px;"></th>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Featured</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): 
                                    $stockClass = $product['stock'] == 0 ? 'stock-low' : ($product['stock'] < 10 ? 'stock-medium' : 'stock-high');
                                    $stockLabel = $product['stock'] == 0 ? 'Out' : $product['stock'];
                                ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="product_ids[]" value="<?php echo $product['id']; ?>" class="product-checkbox" style="width: 18px; height: 18px; cursor: pointer;">
                                    </td>
                                    <td>
                                        <div class="product-cell">
                                            <img src="../img/<?php echo htmlspecialchars($product['image']); ?>" alt="">
                                            <div class="product-info">
                                                <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                                <span>ID: #<?php echo $product['id']; ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                                    <td><strong style="color: var(--accent-cyan);"><?php echo formatCurrency($product['price']); ?></strong></td>
                                    <td>
                                        <span class="stock-badge <?php echo $stockClass; ?>">
                                            <?php echo $stockLabel; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($product['featured']): ?>
                                            <i class="fas fa-star" style="color: var(--accent-yellow);"></i>
                                        <?php else: ?>
                                            <i class="fas fa-star" style="color: var(--text-muted); opacity: 0.3;"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="product-edit.php?id=<?php echo $product['id']; ?>" class="action-btn" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?delete=<?php echo $product['id']; ?>" class="action-btn danger" title="Delete" onclick="return confirm('Are you sure?')">
                                                <i class="fas fa-trash"></i>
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
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&stock=<?php echo $stockFilter; ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                        <?php else: ?>
                        <span class="disabled"><i class="fas fa-chevron-left"></i></span>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i == $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&stock=<?php echo $stockFilter; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&stock=<?php echo $stockFilter; ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <?php else: ?>
                        <span class="disabled"><i class="fas fa-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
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
    
    // Select All Checkbox
    document.getElementById('selectAll')?.addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.product-checkbox');
        checkboxes.forEach(cb => cb.checked = this.checked);
        updateBulkDeleteButton();
    });
    
    // Individual checkboxes
    document.querySelectorAll('.product-checkbox').forEach(cb => {
        cb.addEventListener('change', updateBulkDeleteButton);
    });
    
    function updateBulkDeleteButton() {
        const checked = document.querySelectorAll('.product-checkbox:checked');
        const btn = document.getElementById('bulkDeleteBtn');
        if (checked.length > 0) {
            btn.style.display = 'inline-flex';
            btn.innerHTML = `<i class="fas fa-trash"></i> Delete (${checked.length})`;
        } else {
            btn.style.display = 'none';
        }
    }
    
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
