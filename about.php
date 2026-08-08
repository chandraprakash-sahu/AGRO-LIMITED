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
    /* Categories Page Exclusive Design */
    .categories-hero {
        background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
        padding: 60px 0;
        text-align: center;
        color: white;
        position: relative;
        overflow: hidden;
    }
    
    .categories-hero::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="rgba(255,255,255,0.1)" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,165.3C1248,149,1344,107,1392,85.3L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
        background-size: cover;
    }
    
    .categories-hero h1 {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 15px;
        animation: fadeInDown 0.6s ease;
    }
    
    .categories-hero p {
        font-size: 1.1rem;
        opacity: 0.95;
        animation: fadeInUp 0.6s ease;
    }
    
    @keyframes fadeInDown {
        from {
            opacity: 0;
            transform: translateY(-30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    /* Stats Section */
    .stats-section {
        background: white;
        margin-top: -30px;
        margin-bottom: 50px;
        position: relative;
        z-index: 2;
    }
    
    .stats-card {
        background: white;
        border-radius: 20px;
        padding: 25px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        transition: all 0.3s;
    }
    
    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 40px rgba(40,167,69,0.15);
    }
    
    .stats-card i {
        font-size: 2.5rem;
        color: #28a745;
        margin-bottom: 10px;
    }
    
    .stats-card h3 {
        font-size: 2rem;
        font-weight: 800;
        color: #333;
        margin-bottom: 5px;
    }
    
    .stats-card p {
        color: #666;
        margin: 0;
    }
    
    /* Category Card Design */
    .category-card {
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        position: relative;
        height: 100%;
        text-decoration: none;
        display: block;
    }
    
    .category-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(40,167,69,0.2);
    }
    
    .category-image {
        position: relative;
        overflow: hidden;
        height: 200px;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .category-image i {
        font-size: 5rem;
        color: #28a745;
        transition: transform 0.5s ease;
    }
    
    .category-card:hover .category-image i {
        transform: scale(1.1);
    }
    
    .category-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, rgba(40,167,69,0.9), rgba(30,126,52,0.9));
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .category-card:hover .category-overlay {
        opacity: 1;
    }
    
    .explore-btn {
        background: white;
        color: #28a745;
        padding: 12px 25px;
        border-radius: 50px;
        font-weight: 600;
        font-size: 0.9rem;
        transform: translateY(20px);
        transition: transform 0.3s ease;
    }
    
    .category-card:hover .explore-btn {
        transform: translateY(0);
    }
    
    .category-info {
        padding: 20px;
        text-align: center;
    }
    
    .category-name {
        font-size: 1.2rem;
        font-weight: 700;
        color: #333;
        margin-bottom: 8px;
    }
    
    .category-desc {
        font-size: 0.8rem;
        color: #666;
        margin-bottom: 12px;
    }
    
    .product-count {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: rgba(40,167,69,0.1);
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.7rem;
        color: #28a745;
    }
    
    /* Featured Categories Section */
    .featured-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        background: linear-gradient(135deg, #ffc107, #ff9800);
        color: white;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
        z-index: 2;
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 20px;
    }
    
    .empty-state i {
        font-size: 4rem;
        color: #ccc;
        margin-bottom: 20px;
    }
    
    .empty-state h3 {
        font-size: 1.5rem;
        color: #333;
        margin-bottom: 10px;
    }
    
    /* Responsive */
    @media (max-width: 992px) {
        .category-image {
            height: 180px;
        }
        
        .category-image i {
            font-size: 4rem;
        }
    }
    
    @media (max-width: 768px) {
        .categories-hero {
            padding: 40px 20px;
        }
        
        .categories-hero h1 {
            font-size: 1.8rem;
        }
        
        .stats-card {
            margin-bottom: 15px;
        }
        
        .stats-card h3 {
            font-size: 1.5rem;
        }
        
        .category-image {
            height: 150px;
        }
        
        .category-image i {
            font-size: 3rem;
        }
        
        .category-name {
            font-size: 1rem;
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
            <div class="col-md-4 mb-3">
                <div class="stats-card">
                    <i class="fas fa-tags"></i>
                    <h3><?php echo count($categories); ?></h3>
                    <p>Product Categories</p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stats-card">
                    <i class="fas fa-pills"></i>
                    <h3><?php echo $total_products; ?></h3>
                    <p>Total Products</p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stats-card">
                    <i class="fas fa-users"></i>
                    <p>Trusted by thousands of farmers</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Grid Section -->
<section style="padding: 0 0 60px 0;">
    <div class="container">
        <div class="row">
            <?php if (count($categories) > 0): ?>
                <?php foreach ($categories as $index => $category): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <a href="products.php?category=<?php echo $category['id']; ?>" class="category-card">
                        <?php if ($index < 3): ?>
                            <div class="featured-badge">
                                <i class="fas fa-star me-1"></i> Featured
                            </div>
                        <?php endif; ?>
                        
                        <div class="category-image">
                            <?php 
                            // Different icons for different categories
                            $icons = ['fas fa-seedling', 'fas fa-tractor', 'fas fa-leaf', 'fas fa-apple-alt', 'fas fa-carrot', 'fas fa-wheat', 'fas fa-tree', 'fas fa-flask'];
                            $icon = $icons[$index % count($icons)];
                            ?>
                            <i class="<?php echo $icon; ?>"></i>
                            <div class="category-overlay">
                                <div class="explore-btn">
                                    <i class="fas fa-arrow-right me-1"></i> Explore Now
                                </div>
                            </div>
                        </div>
                        
                        <div class="category-info">
                            <h3 class="category-name"><?php echo htmlspecialchars($category['category_name']); ?></h3>
                            <p class="category-desc">High-quality products for better yield</p>
                            <span class="product-count">
                                <i class="fas fa-pills"></i> <?php echo $category['product_count']; ?> Products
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
                        <a href="products.php" class="btn-order" style="display: inline-block; padding: 12px 30px; background: #28a745; color: white; border-radius: 50px; text-decoration: none;">
                            Browse Products
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Call to Action Section -->
<section style="padding: 60px 0; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
    <div class="container text-center">
        <h2 style="color: #28a745; margin-bottom: 20px; font-weight: 700;">Can't Find What You're Looking For?</h2>
        <p style="color: #666; margin-bottom: 30px; font-size: 1.1rem;">Contact our experts for personalized recommendations</p>
        <a href="contact.php" style="background: linear-gradient(135deg, #28a745, #1e7e34); color: white; padding: 12px 35px; border-radius: 50px; text-decoration: none; font-weight: 600; transition: all 0.3s;">
            <i class="fas fa-headset me-2"></i> Contact Support
        </a>
    </div>
</section>

<style>
    @media (max-width: 768px) {
        .stats-section .col-md-4 {
            margin-bottom: 15px;
        }
        
        .call-to-action h2 {
            font-size: 1.3rem;
        }
    }
</style>

<?php include 'footer.php'; ?>