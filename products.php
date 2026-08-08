<?php
$page_title = "Products";
include 'header.php';

// Pagination setup
$products_per_page = 9;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $products_per_page;

// Build query based on category filter
$where_conditions = ["p.status = 'active'", "p.is_approved = 'approved'"];
$params = [];

if (isset($_GET['category']) && !empty($_GET['category'])) {
    $where_conditions[] = "p.category_id = ?";
    $params[] = $_GET['category'];
    $category_filter = $pdo->prepare("SELECT category_name FROM category_tbl WHERE id = ?");
    $category_filter->execute([$_GET['category']]);
    $category_name = $category_filter->fetch();
}

$where_clause = implode(" AND ", $where_conditions);

// Get total products count
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM product_tbl p WHERE $where_clause");
$count_stmt->execute($params);
$total_products = $count_stmt->fetchColumn();
$total_pages = ceil($total_products / $products_per_page);

// Get products with pagination
$products_stmt = $pdo->prepare("
    SELECT p.*, c.category_name 
    FROM product_tbl p 
    LEFT JOIN category_tbl c ON p.category_id = c.id 
    WHERE $where_clause 
    ORDER BY p.created_at DESC 
    LIMIT $offset, $products_per_page
");
$products_stmt->execute($params);
$products = $products_stmt->fetchAll();

// Get all categories for filter
$all_cats = $pdo->query("SELECT * FROM category_tbl WHERE status = 'active' ORDER BY category_name")->fetchAll();
?>

<style>
    /* Products Hero Section */
    .products-hero {
        background: linear-gradient(135deg, #32CD32 0%, #228B22 100%);
        padding: 50px 0;
        text-align: center;
        color: white;
    }
    
    .products-hero h1 {
        font-size: 2.2rem;
        font-weight: 700;
        margin-bottom: 10px;
    }
    
    .products-hero p {
        font-size: 1.1rem;
        opacity: 0.95;
    }
    
    /* Filter Section */
    .filter-section {
        background: white;
        border-radius: 12px;
        padding: 15px 20px;
        margin-bottom: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        border: 1px solid #eef2f7;
    }
    
    .filter-title {
        font-size: 0.9rem;
        font-weight: 600;
        margin-bottom: 10px;
        color: #333;
    }
    
    .filter-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    
    .filter-btn {
        background: #f8fafc;
        border: 1px solid #eef2f7;
        padding: 6px 16px;
        border-radius: 25px;
        text-decoration: none;
        color: #666;
        font-size: 0.8rem;
        transition: all 0.3s;
    }
    
    .filter-btn:hover,
    .filter-btn.active {
        background: #32CD32;
        color: white;
        border-color: #32CD32;
    }
    
    .results-count {
        text-align: center;
        color: #888;
        font-size: 0.9rem;
        margin-bottom: 25px;
    }
    
    /* Product Card */
    .product-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        transition: all 0.3s ease;
        height: 100%;
        border: 1px solid #eef2f7;
        display: flex;
        flex-direction: column;
        position: relative;
    }
    
    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(50,205,50,0.15);
        border-color: #32CD32;
    }
    
    .product-image {
        width: 100%;
        height: 200px;
        object-fit: cover;
    }
    
    .product-info {
        padding: 12px 15px;
        flex: 1;
    }
    
    .product-title {
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: 4px;
        color: #333;
    }
    
    .product-category {
        font-size: 0.7rem;
        color: #32CD32;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }
    
    .product-desc {
        font-size: 0.8rem;
        color: #666;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        margin-bottom: 10px;
        line-height: 1.4;
    }
    
    .product-price {
        font-size: 1.1rem;
        font-weight: 700;
        color: #32CD32;
    }
    
    .product-stock {
        font-size: 0.65rem;
        padding: 3px 10px;
        border-radius: 20px;
        background: #e8f5e9;
        color: #32CD32;
        font-weight: 600;
    }
    
    .product-stock.out {
        background: #fde8e8;
        color: #e74c3c;
    }
    
    .product-actions {
        padding: 10px 15px 15px;
        display: flex;
        gap: 8px;
        border-top: 1px solid #eef2f7;
    }
    
    .btn-details {
        flex: 1;
        background: transparent;
        border: 1px solid #32CD32;
        color: #32CD32;
        padding: 6px 12px;
        border-radius: 25px;
        font-size: 0.75rem;
        text-decoration: none;
        text-align: center;
        transition: all 0.3s;
        font-weight: 500;
    }
    
    .btn-details:hover {
        background: #32CD32;
        color: white;
    }
    
    .btn-order {
        flex: 1;
        background: #32CD32;
        border: none;
        color: white;
        padding: 6px 12px;
        border-radius: 25px;
        font-size: 0.75rem;
        text-decoration: none;
        text-align: center;
        transition: all 0.3s;
        font-weight: 500;
    }
    
    .btn-order:hover {
        background: #228B22;
        transform: translateY(-2px);
    }
    
    .btn-order:disabled {
        background: #ccc;
        cursor: not-allowed;
        transform: none;
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 50px 20px;
        background: white;
        border-radius: 12px;
        border: 1px solid #eef2f7;
    }
    
    .empty-state i {
        font-size: 3.5rem;
        color: #ccc;
        margin-bottom: 15px;
    }
    
    .empty-state h3 {
        color: #333;
        margin-bottom: 10px;
    }
    
    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        gap: 8px;
        margin-top: 30px;
        flex-wrap: wrap;
    }
    
    .page-link {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: white;
        color: #32CD32;
        text-decoration: none;
        transition: all 0.3s;
        border: 1px solid #eef2f7;
        font-weight: 500;
    }
    
    .page-link:hover,
    .page-link.active {
        background: #32CD32;
        color: white;
        border-color: #32CD32;
    }
    
    /* ===== MOBILE 2-COLUMN LAYOUT ===== */
    @media (max-width: 768px) {
        .products-grid {
            display: grid !important;
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 12px !important;
        }
        
        .products-grid .product-item {
            width: 100% !important;
            padding: 0 !important;
        }
        
        .product-image {
            height: 140px;
        }
        
        .product-info {
            padding: 8px 10px;
        }
        
        .product-title {
            font-size: 0.8rem;
        }
        
        .product-desc {
            font-size: 0.65rem;
            -webkit-line-clamp: 2;
        }
        
        .product-price {
            font-size: 0.9rem;
        }
        
        .product-stock {
            font-size: 0.55rem;
            padding: 2px 8px;
        }
        
        .product-actions {
            padding: 8px 10px 10px;
            flex-direction: column;
            gap: 5px;
        }
        
        .btn-details, .btn-order {
            font-size: 0.65rem;
            padding: 4px 10px;
        }
        
        .products-hero {
            padding: 35px 15px;
        }
        
        .products-hero h1 {
            font-size: 1.6rem;
        }
        
        .products-hero p {
            font-size: 0.9rem;
        }
        
        .filter-section {
            padding: 12px 15px;
        }
        
        .filter-btn {
            padding: 4px 12px;
            font-size: 0.7rem;
        }
        
        .results-count {
            font-size: 0.8rem;
        }
        
        .page-link {
            width: 35px;
            height: 35px;
            font-size: 0.85rem;
        }
    }
    
    @media (max-width: 480px) {
        .product-image {
            height: 120px;
        }
        
        .product-title {
            font-size: 0.7rem;
        }
        
        .product-desc {
            font-size: 0.6rem;
        }
        
        .product-price {
            font-size: 0.8rem;
        }
        
        .btn-details, .btn-order {
            font-size: 0.6rem;
            padding: 3px 8px;
        }
        
        .products-hero h1 {
            font-size: 1.3rem;
        }
    }
</style>

<!-- Products Hero Section -->
<section class="products-hero">
    <div class="container">
        <h1><?php echo isset($category_name) ? htmlspecialchars($category_name['category_name']) : 'All Products'; ?></h1>
        <p>Discover high-quality agriculture products for better farming</p>
    </div>
</section>

<?php if (isUserLoggedIn()): ?>
<section style="padding: 20px 0 0;">
    <div class="container">
        <div class="reveal-3d" style="background: linear-gradient(135deg, #e8f5e9, #c8e6c9); border-radius: 16px; padding: 20px 25px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 15px;">
            <div>
                <strong style="color:#1a2a3a;"><i class="fas fa-store me-2" style="color:#228B22;"></i>Have something to sell?</strong>
                <div style="color:#4a5a6a; font-size:0.9rem;">List your own product and reach every buyer on this site.</div>
            </div>
            <a href="sell-product.php" class="btn btn-success" style="border-radius: 25px;">
                <i class="fas fa-plus me-2"></i>Sell a Product
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<section style="padding: 30px 0 50px;">
    <div class="container">
        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-title">
                <i class="fas fa-filter me-2"></i> Filter by Category
            </div>
            <div class="filter-buttons">
                <a href="products.php" class="filter-btn <?php echo !isset($_GET['category']) ? 'active' : ''; ?>">All</a>
                <?php foreach ($all_cats as $cat): ?>
                <a href="products.php?category=<?php echo $cat['id']; ?>" 
                   class="filter-btn <?php echo (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat['category_name']); ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Results Count -->
        <div class="results-count">
            Showing <?php echo count($products); ?> of <?php echo $total_products; ?> products
        </div>
        
        <!-- Products Grid -->
        <div class="products-grid" style="display: flex; flex-wrap: wrap; margin: 0 -10px;">
            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $product): ?>
                <div class="product-item reveal-3d" style="width: 33.333%; padding: 0 10px; margin-bottom: 20px;">
                    <div class="product-card">
                        <?php if ($product['image'] && file_exists('admin/products/products-img/' . $product['image'])): ?>
                            <img src="admin/products/products-img/<?php echo $product['image']; ?>" class="product-image" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <div class="product-image" style="background: #f8f9fa; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-pills" style="font-size: 2.5rem; color: #ccc;"></i>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($product['user_id'])): ?>
                            <span style="position:absolute; top:10px; left:10px; background:#228B22; color:#fff; font-size:0.7rem; padding:3px 10px; border-radius:20px;">
                                <i class="fas fa-user me-1"></i>Seller listing
                            </span>
                        <?php endif; ?>
                        
                        <div class="product-info">
                            <h5 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                            <p class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></p>
                            <p class="product-desc"><?php echo substr($product['description'], 0, 60); ?>...</p>
                            
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="product-price">₹<?php echo number_format($product['price'], 2); ?></span>
                                <span class="product-stock <?php echo $product['stock'] <= 0 ? 'out' : ''; ?>">
                                    <?php echo $product['stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="product-actions">
                            <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn-details">
                                <i class="fas fa-eye me-1"></i> Details
                            </a>
                            <?php if ($product['stock'] > 0): ?>
                                <?php if (isUserLoggedIn()): ?>
                                    <a href="order.php?id=<?php echo $product['id']; ?>" class="btn-order">
                                        <i class="fas fa-shopping-cart me-1"></i> Order
                                    </a>
                                <?php else: ?>
                                    <a href="login.php?redirect=order.php?id=<?php echo $product['id']; ?>" class="btn-order">
                                        <i class="fas fa-sign-in-alt me-1"></i> Login
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <button class="btn-order" disabled>Out of Stock</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h3>No Products Found</h3>
                        <p>Sorry, no products available in this category.</p>
                        <a href="products.php" class="btn btn-success" style="border-radius: 50px; padding: 10px 30px; text-decoration: none; display: inline-block; margin-top: 15px;">
                            View All Products
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($current_page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page - 1])); ?>" class="page-link">
                    <i class="fas fa-chevron-left"></i>
                </a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                   class="page-link <?php echo $i == $current_page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            
            <?php if ($current_page < $total_pages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page + 1])); ?>" class="page-link">
                    <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'footer.php'; ?>