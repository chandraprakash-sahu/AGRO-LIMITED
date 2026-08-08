<?php
$page_title = "Search Products";
include 'header.php';

$search_query = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$products = [];

if (!empty($search_query)) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.category_name 
        FROM product_tbl p 
        LEFT JOIN category_tbl c ON p.category_id = c.id 
        WHERE p.status = 'active' AND p.is_approved = 'approved' AND (p.name LIKE ? OR p.description LIKE ? OR c.category_name LIKE ?)
        ORDER BY p.created_at DESC
    ");
    $search_term = "%$search_query%";
    $stmt->execute([$search_term, $search_term, $search_term]);
    $products = $stmt->fetchAll();
}
?>

<section class="py-5">
    <div class="container">
        <h1 class="section-title">Search Products</h1>
        
        <!-- Search Form -->
        <div class="row justify-content-center mb-5">
            <div class="col-lg-8">
                <form action="search.php" method="GET" class="search-box">
                    <div class="input-group">
                        <input type="text" class="form-control form-control-lg" name="q" 
                               value="<?php echo htmlspecialchars($search_query); ?>" 
                               placeholder="Search for products, categories..." required>
                        <button class="btn btn-primary btn-lg" type="submit">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Search Results -->
        <?php if (!empty($search_query)): ?>
            <div class="row">
                <div class="col-12">
                    <h3 class="mb-4">
                        Search Results for "<?php echo htmlspecialchars($search_query); ?>"
                        <small class="text-muted">(<?php echo count($products); ?> products found)</small>
                    </h3>

                    <?php if (count($products) > 0): ?>
                        <div class="row">
                            <?php foreach ($products as $product): ?>
                            <div class="col-6 col-md-6 col-lg-4 mb-4">
                                <div class="card product-card h-100">
                                    <?php if ($product['image']): ?>
                                    <img src="admin/products-img/<?php echo $product['image']; ?>" class="product-image" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php else: ?>
                                    <div class="product-image bg-light d-flex align-items-center justify-content-center">
                                        <i class="fas fa-pills fa-3x text-muted"></i>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                        <p class="text-muted"><?php echo htmlspecialchars($product['category_name']); ?></p>
                                        <p class="card-text"><?php echo substr($product['description'], 0, 100); ?>...</p>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="h5 text-primary mb-0">₹<?php echo number_format($product['price'], 2); ?></span>
                                            <span class="badge <?php echo $product['stock'] > 0 ? 'badge-instock' : 'badge-outstock'; ?>">
                                                <?php echo $product['stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="card-footer bg-transparent">
                                        <div class="d-grid gap-2">
                                            <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary">View Details</a>
                                            <?php if ($product['stock'] > 0): ?>
                                            <a href="order.php?id=<?php echo $product['id']; ?>" class="btn btn-primary">Order Now</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-search fa-3x text-muted mb-3"></i>
                            <h3>No Products Found</h3>
                            <p class="text-muted">No products found matching your search criteria.</p>
                            <a href="products.php" class="btn btn-primary">Browse All Products</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h3>Search Our Products</h3>
                <p class="text-muted">Enter a product name, category, or description to search.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'footer.php'; ?>