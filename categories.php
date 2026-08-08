<?php
$page_title = "Categories";
include 'header.php';

// Get all active categories with product count
$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) as product_count 
    FROM category_tbl c 
    LEFT JOIN product_tbl p ON c.id = p.category_id AND p.status = 'active' AND p.is_approved = 'approved' 
    WHERE c.status = 'active' 
    GROUP BY c.id 
    ORDER BY c.category_name
")->fetchAll();

// Get total products count
$total_products = $pdo->query("SELECT COUNT(*) FROM product_tbl WHERE status = 'active' AND is_approved = 'approved'")->fetchColumn();
?>

<style>
    /* Categories Hero Section */
    .categories-hero {
        background: linear-gradient(135deg, #32CD32 0%, #228B22 100%);
        padding: 50px 0;
        text-align: center;
        color: white;
    }
    
    .categories-hero h1 {
        font-size: 2.2rem;
        font-weight: 700;
        margin-bottom: 10px;
    }
    
    .categories-hero p {
        font-size: 1.1rem;
        opacity: 0.95;
    }
    
    .section-title {
        color: #32CD32;
        text-align: center;
        margin-bottom: 35px;
        font-weight: 700;
        font-size: 1.8rem;
        position: relative;
    }
    
    .section-title::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 50%;
        transform: translateX(-50%);
        width: 60px;
        height: 3px;
        background: #32CD32;
        border-radius: 2px;
    }
    
    /* Stats Section */
    .stats-section {
        margin-top: -25px;
        margin-bottom: 40px;
        position: relative;
        z-index: 2;
    }
    
    .stats-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        transition: all 0.3s;
        height: 100%;
        border: 1px solid #eef2f7;
    }
    
    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(50,205,50,0.15);
        border-color: #32CD32;
    }
    
    .stats-card i {
        font-size: 2rem;
        color: #32CD32;
        margin-bottom: 10px;
    }
    
    .stats-card h3 {
        font-size: 1.8rem;
        font-weight: 700;
        color: #333;
        margin-bottom: 5px;
    }
    
    .stats-card p {
        color: #888;
        margin: 0;
        font-size: 0.9rem;
    }
    
    /* Category Card */
    .category-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        transition: all 0.3s;
        text-decoration: none;
        display: block;
        height: 100%;
        border: 1px solid #eef2f7;
    }
    
    .category-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(50,205,50,0.15);
        border-color: #32CD32;
    }
    
    .category-image {
        background: linear-gradient(135deg, #f8fafc, #eef2f7);
        padding: 30px 0;
        text-align: center;
    }
    
    .category-image i {
        font-size: 3.5rem;
        color: #32CD32;
        transition: transform 0.3s;
    }
    
    .category-card:hover .category-image i {
        transform: scale(1.1);
    }
    
    .category-info {
        padding: 15px;
        text-align: center;
    }
    
    .category-name {
        font-size: 1.1rem;
        font-weight: 600;
        color: #333;
        margin-bottom: 5px;
    }
    
    .category-desc {
        font-size: 0.8rem;
        color: #888;
        margin-bottom: 10px;
    }
    
    .product-count {
        display: inline-block;
        background: #e8f5e9;
        color: #32CD32;
        padding: 3px 12px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
    }
    
    .featured-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        background: linear-gradient(135deg, #32CD32, #228B22);
        color: white;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 0.6rem;
        font-weight: 600;
        z-index: 2;
    }
    
    /* Call to Action */
    .cta-section {
        padding: 50px 0;
        background: linear-gradient(135deg, #f8fafc, #eef2f7);
        text-align: center;
    }
    
    .cta-section h2 {
        color: #32CD32;
        margin-bottom: 15px;
        font-weight: 700;
    }
    
    .cta-section p {
        color: #666;
        margin-bottom: 25px;
        font-size: 1.1rem;
    }
    
    .btn-contact {
        background: #32CD32;
        color: white;
        padding: 12px 35px;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-block;
    }
    
    .btn-contact:hover {
        background: #228B22;
        transform: translateY(-2px);
        color: white;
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
    
    .empty-state p {
        color: #888;
    }
    
    /* ===== MOBILE 2-COLUMN LAYOUT ===== */
    @media (max-width: 768px) {
        .categories-grid {
            display: grid !important;
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 12px !important;
        }
        
        .categories-grid .category-item {
            width: 100% !important;
            padding: 0 !important;
        }
        
        .category-image i {
            font-size: 2.5rem;
        }
        
        .category-image {
            padding: 20px 0;
        }
        
        .category-name {
            font-size: 0.9rem;
        }
        
        .category-desc {
            font-size: 0.7rem;
        }
        
        .categories-hero {
            padding: 35px 15px;
        }
        
        .categories-hero h1 {
            font-size: 1.6rem;
        }
        
        .categories-hero p {
            font-size: 0.9rem;
        }
        
        .section-title {
            font-size: 1.3rem;
        }
        
        .stats-card h3 {
            font-size: 1.4rem;
        }
        
        .stats-card i {
            font-size: 1.5rem;
        }
        
        .cta-section h2 {
            font-size: 1.3rem;
        }
        
        .cta-section p {
            font-size: 0.9rem;
        }
    }
    
    @media (max-width: 480px) {
        .category-image i {
            font-size: 2rem;
        }
        
        .category-image {
            padding: 15px 0;
        }
        
        .category-name {
            font-size: 0.8rem;
        }
        
        .category-desc {
            font-size: 0.65rem;
        }
        
        .product-count {
            font-size: 0.6rem;
            padding: 2px 8px;
        }
        
        .categories-hero h1 {
            font-size: 1.3rem;
        }
        
        .stats-card h3 {
            font-size: 1.2rem;
        }
    }
</style>

<!-- Categories Hero Section -->
<section class="categories-hero">
    <div class="container">
        <h1>Product Categories</h1>
        <p>Browse our wide range of agriculture products by category</p>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-section">
    <div class="container">
        <div class="row">
            <div class="col-md-4 col-4 mb-3">
                <div class="stats-card">
                    <i class="fas fa-tags"></i>
                    <h3><?php echo count($categories); ?></h3>
                    <p>Categories</p>
                </div>
            </div>
            <div class="col-md-4 col-4 mb-3">
                <div class="stats-card">
                    <i class="fas fa-pills"></i>
                    <h3><?php echo $total_products; ?></h3>
                    <p>Products</p>
                </div>
            </div>
            <div class="col-md-4 col-4 mb-3">
                <div class="stats-card">
                    <i class="fas fa-star"></i>
                    <h3>100%</h3>
                    <p>Satisfaction</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Grid Section -->
<section style="padding: 0 0 50px 0;">
    <div class="container">
        <h2 class="section-title">All Categories</h2>
        
        <div class="categories-grid" style="display: flex; flex-wrap: wrap; margin: 0 -10px;">
            <?php if (count($categories) > 0): ?>
                <?php foreach ($categories as $index => $category): ?>
                <div class="category-item" style="width: 25%; padding: 0 10px; margin-bottom: 20px; position: relative;">
                    <a href="products.php?category=<?php echo $category['id']; ?>" class="category-card">
                        <?php if ($index < 3): ?>
                            <div class="featured-badge">
                                <i class="fas fa-star me-1"></i> Featured
                            </div>
                        <?php endif; ?>
                        
                        <div class="category-image">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        
                        <div class="category-info">
                            <h3 class="category-name"><?php echo htmlspecialchars($category['category_name']); ?></h3>
                            <p class="category-desc">Premium quality products</p>
                            <span class="product-count">
                                <i class="fas fa-box me-1"></i> <?php echo $category['product_count']; ?> Products
                            </span>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="empty-state">
                        <i class="fas fa-tags"></i>
                        <h3>No Categories Found</h3>
                        <p>Sorry, no product categories are available at the moment.</p>
                        <a href="products.php" class="btn btn-success" style="border-radius: 50px; padding: 10px 30px; text-decoration: none; display: inline-block; margin-top: 15px;">
                            Browse Products
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Call to Action Section -->
<section class="cta-section">
    <div class="container">
        <h2>Can't Find What You're Looking For?</h2>
        <p>Contact our experts for personalized recommendations</p>
        <a href="contact.php" class="btn-contact">
            <i class="fas fa-headset me-2"></i> Contact Support
        </a>
    </div>
</section>

<?php include 'footer.php'; ?>