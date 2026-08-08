<?php
$page_title = "Home";
include 'header.php';

// Get featured products (latest 6 products)
$featured_products = $pdo->query("
    SELECT p.*, c.category_name 
    FROM product_tbl p 
    LEFT JOIN category_tbl c ON p.category_id = c.id 
    WHERE p.status = 'active' AND p.is_approved = 'approved'
    ORDER BY p.created_at DESC 
    LIMIT 6
")->fetchAll();

// Get all active categories
$all_categories = $pdo->query("SELECT * FROM category_tbl WHERE status = 'active' LIMIT 8")->fetchAll();

// Quick counts for the homepage stats strip
$stat_products = $pdo->query("SELECT COUNT(*) FROM product_tbl WHERE status = 'active' AND is_approved = 'approved'")->fetchColumn();
$stat_categories = $pdo->query("SELECT COUNT(*) FROM category_tbl WHERE status = 'active'")->fetchColumn();
$stat_customers = $pdo->query("SELECT COUNT(*) FROM users_tbl WHERE status = 'active'")->fetchColumn();
?>

<style>
    /* Hero Section */
    .hero-section {
        position: relative;
        background: linear-gradient(135deg, #2fa84f 0%, #1e7a37 55%, #145c29 100%);
        color: white;
        padding: 90px 0 100px;
        text-align: center;
        overflow: hidden;
        isolation: isolate;
    }

    .hero-section::before,
    .hero-section::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        background: rgba(255,255,255,0.08);
        z-index: -1;
    }
    .hero-section::before {
        width: 320px;
        height: 320px;
        top: -140px;
        left: -80px;
        animation: heroFloat 9s ease-in-out infinite;
    }
    .hero-section::after {
        width: 220px;
        height: 220px;
        bottom: -100px;
        right: -60px;
        animation: heroFloat 7s ease-in-out infinite reverse;
    }
    @keyframes heroFloat {
        0%, 100% { transform: translateY(0) scale(1); }
        50% { transform: translateY(-18px) scale(1.05); }
    }

    .hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255,255,255,0.15);
        border: 1px solid rgba(255,255,255,0.3);
        padding: 6px 18px;
        border-radius: 30px;
        font-size: 0.8rem;
        font-weight: 600;
        letter-spacing: 0.5px;
        margin-bottom: 18px;
        backdrop-filter: blur(4px);
    }

    .hero-section h1 {
        font-size: 2.6rem;
        font-weight: 800;
        margin-bottom: 15px;
        letter-spacing: -0.5px;
        text-shadow: 0 4px 20px rgba(0,0,0,0.15);
    }

    .hero-section h1 span {
        color: #eaffb0;
    }
    
    .hero-section p {
        font-size: 1.15rem;
        margin-bottom: 25px;
        opacity: 0.95;
        max-width: 600px;
        margin-left: auto;
        margin-right: auto;
    }
    
    .hero-buttons {
        display: flex;
        gap: 15px;
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .btn-hero-primary {
        background: white;
        color: #1e7a37;
        padding: 13px 32px;
        border-radius: 50px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }
    
    .btn-hero-primary:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.25);
        color: #1e7a37;
    }
    
    .btn-hero-secondary {
        background: transparent;
        color: white;
        padding: 13px 32px;
        border-radius: 50px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        border: 2px solid rgba(255,255,255,0.7);
        transition: all 0.3s;
    }
    
    .btn-hero-secondary:hover {
        background: white;
        color: #1e7a37;
        transform: translateY(-3px);
        border-color: white;
    }

    /* Stats strip */
    .stats-strip {
        background: white;
        border-radius: 18px;
        box-shadow: 0 15px 40px rgba(20,92,41,0.12);
        margin-top: -55px;
        position: relative;
        z-index: 2;
        padding: 25px 15px;
        display: flex;
        flex-wrap: wrap;
    }
    .stats-strip .stat-item {
        flex: 1;
        min-width: 140px;
        text-align: center;
        padding: 10px;
        border-right: 1px solid #eef2f7;
    }
    .stats-strip .stat-item:last-child { border-right: none; }
    .stats-strip .stat-item .num {
        font-size: 1.7rem;
        font-weight: 800;
        color: #1e7a37;
        line-height: 1.2;
    }
    .stats-strip .stat-item .label {
        font-size: 0.8rem;
        color: #8899aa;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    @media (max-width: 768px) {
        .stats-strip { margin-top: -35px; border-radius: 14px; }
        .stats-strip .stat-item { min-width: 44%; border-right: none; padding: 12px 5px; }
        .hero-section { padding: 55px 0 75px; }
        .hero-section h1 { font-size: 1.7rem; }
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
    
    /* Category Card */
    .category-card {
        background: white;
        padding: 20px 15px;
        border-radius: 12px;
        text-align: center;
        transition: all 0.3s ease;
        box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 130px;
        border: 1px solid #eef2f7;
    }
    
    .category-card i {
        font-size: 2.2rem;
        color: #32CD32;
        margin-bottom: 10px;
    }
    
    .category-card h4 {
        font-size: 0.95rem;
        color: #333;
        margin: 5px 0;
        font-weight: 600;
    }
    
    .category-card p {
        font-size: 0.7rem;
        color: #888;
        margin: 0;
    }
    
    .category-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(50,205,50,0.15);
        border-color: #32CD32;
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
    }
    
    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        border-color: #32CD32;
    }
    
    .product-image {
        width: 100%;
        height: 180px;
        object-fit: cover;
    }
    
    .product-info {
        padding: 12px;
    }
    
    .product-title {
        font-size: 0.95rem;
        font-weight: 600;
        margin-bottom: 4px;
        color: #333;
    }
    
    .product-category {
        font-size: 0.7rem;
        color: #888;
        margin-bottom: 6px;
    }
    
    .product-desc {
        font-size: 0.75rem;
        color: #666;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        margin-bottom: 8px;
        line-height: 1.3;
    }
    
    .product-price {
        font-size: 1rem;
        font-weight: 700;
        color: #32CD32;
    }
    
    .product-stock {
        font-size: 0.6rem;
        padding: 3px 8px;
        border-radius: 20px;
        background: #e8f5e9;
        color: #32CD32;
    }
    
    .product-stock.out {
        background: #fde8e8;
        color: #e74c3c;
    }
    
    .product-actions {
        padding: 8px 12px 12px;
        display: flex;
        gap: 8px;
    }
    
    .btn-details {
        flex: 1;
        background: transparent;
        border: 1px solid #32CD32;
        color: #32CD32;
        padding: 5px 10px;
        border-radius: 25px;
        font-size: 0.7rem;
        text-decoration: none;
        text-align: center;
        transition: all 0.3s;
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
        padding: 5px 10px;
        border-radius: 25px;
        font-size: 0.7rem;
        text-decoration: none;
        text-align: center;
        transition: all 0.3s;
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
    
    /* About Section */
    .about-section {
        padding: 50px 0;
        background: #f8fafc;
    }
    
    .about-icon {
        font-size: 2.5rem;
        color: #32CD32;
        margin-bottom: 10px;
        display: block;
    }
    
    /* ===== MOBILE 2-COLUMN LAYOUT ===== */
    @media (max-width: 768px) {
        /* Categories - 2 columns */
        .categories-grid {
            display: grid !important;
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 12px !important;
        }
        
        .categories-grid .category-item {
            width: 100% !important;
            padding: 0 !important;
        }
        
        .category-card {
            min-height: 110px;
            padding: 15px 10px;
        }
        
        .category-card i {
            font-size: 1.8rem;
        }
        
        .category-card h4 {
            font-size: 0.8rem;
        }
        
        /* Products - 2 columns */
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
            height: 130px;
        }
        
        .product-info {
            padding: 8px;
        }
        
        .product-title {
            font-size: 0.8rem;
        }
        
        .product-desc {
            font-size: 0.65rem;
            -webkit-line-clamp: 2;
        }
        
        .product-price {
            font-size: 0.85rem;
        }
        
        .product-actions {
            padding: 5px 8px 10px;
            flex-direction: column;
            gap: 5px;
        }
        
        .btn-details, .btn-order {
            font-size: 0.65rem;
            padding: 4px 8px;
        }
        
        .hero-section {
            padding: 40px 15px;
        }
        
        .hero-section h1 {
            font-size: 1.5rem;
        }
        
        .hero-section p {
            font-size: 0.9rem;
        }
        
        .hero-buttons a {
            padding: 10px 20px;
            font-size: 0.85rem;
        }
        
        .section-title {
            font-size: 1.3rem;
        }
        
        .about-section .row {
            flex-direction: column-reverse;
        }
    }
    
    @media (max-width: 480px) {
        .product-image {
            height: 110px;
        }
        
        .category-card {
            min-height: 100px;
            padding: 12px 8px;
        }
        
        .category-card i {
            font-size: 1.5rem;
        }
        
        .category-card h4 {
            font-size: 0.7rem;
        }
        
        .product-title {
            font-size: 0.7rem;
        }
        
        .product-price {
            font-size: 0.75rem;
        }
        
        .btn-details, .btn-order {
            font-size: 0.6rem;
        }
        
        .hero-section h1 {
            font-size: 1.2rem;
        }
    }
</style>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <span class="hero-badge"><i class="fas fa-leaf"></i> Trusted by farmers nationwide</span>
        <h1>Quality <span>Agriculture</span> Medicines,<br>Delivered to Your Farm</h1>
        <p>Your trusted partner for high-quality pesticides, fertilizers, and growth promoters — plus a marketplace where fellow farmers sell what works for them.</p>
        <div class="hero-buttons">
            <a href="products.php" class="btn-hero-primary">
                <i class="fas fa-shopping-cart"></i> Shop Now
            </a>
            <a href="categories.php" class="btn-hero-secondary">
                <i class="fas fa-tags"></i> Browse Categories
            </a>
        </div>
    </div>
</section>

<div class="container">
    <div class="stats-strip reveal-fade">
        <div class="stat-item">
            <div class="num"><?php echo (int)$stat_products; ?>+</div>
            <div class="label">Products</div>
        </div>
        <div class="stat-item">
            <div class="num"><?php echo (int)$stat_categories; ?></div>
            <div class="label">Categories</div>
        </div>
        <div class="stat-item">
            <div class="num"><?php echo (int)$stat_customers; ?>+</div>
            <div class="label">Happy Customers</div>
        </div>
        <div class="stat-item">
            <div class="num">24/7</div>
            <div class="label">Support</div>
        </div>
    </div>
</div>

<!-- Categories Section -->
<section style="padding: 50px 0; background: #f8fafc;">
    <div class="container">
        <h2 class="section-title">Product Categories</h2>
        
        <div class="categories-grid" style="display: flex; flex-wrap: wrap; margin: 0 -10px;">
            <?php if (count($all_categories) > 0): ?>
                <?php
                $cat_colors = ['#32CD32', '#2196F3', '#FF9800', '#9C27B0', '#E91E63', '#00BCD4', '#795548', '#607D8B'];
                $cat_icons = ['fa-seedling', 'fa-tint', 'fa-bug', 'fa-leaf', 'fa-flask', 'fa-tractor', 'fa-tags', 'fa-sun'];
                foreach ($all_categories as $i => $category):
                    $accent = $cat_colors[$i % count($cat_colors)];
                    $icon = $cat_icons[$i % count($cat_icons)];
                ?>
                <div class="category-item" style="width: 25%; padding: 0 10px; margin-bottom: 20px;">
                    <a href="products.php?category=<?php echo $category['id']; ?>" style="text-decoration: none;">
                        <div class="category-card">
                            <i class="fas <?php echo $icon; ?>" style="color: <?php echo $accent; ?>;"></i>
                            <h4><?php echo htmlspecialchars($category['category_name']); ?></h4>
                            <p>Explore</p>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="width: 100%; text-align: center;">No categories available.</div>
            <?php endif; ?>
        </div>
        
        <div style="text-align: center; margin-top: 20px;">
            <a href="categories.php" class="btn btn-success" style="border-radius: 50px; padding: 10px 30px;">View All Categories</a>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section style="padding: 50px 0;">
    <div class="container">
        <h2 class="section-title">Featured Products</h2>
        
        <div class="products-grid" style="display: flex; flex-wrap: wrap; margin: 0 -10px;">
            <?php if (count($featured_products) > 0): ?>
                <?php foreach ($featured_products as $product): ?>
                <div class="product-item" style="width: 33.333%; padding: 0 10px; margin-bottom: 20px;">
                    <div class="product-card">
                        <?php if ($product['image'] && file_exists('admin/products/products-img/' . $product['image'])): ?>
                            <img src="admin/products/products-img/<?php echo $product['image']; ?>" class="product-image" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <div class="product-image" style="background: #f8f9fa; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-pills" style="font-size: 2.5rem; color: #ccc;"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="product-info">
                            <h5 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                            <p class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></p>
                            <p class="product-desc"><?php echo substr($product['description'], 0, 50); ?>...</p>
                            
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="product-price">₹<?php echo number_format($product['price'], 2); ?></span>
                                <span class="product-stock <?php echo $product['stock'] <= 0 ? 'out' : ''; ?>">
                                    <?php echo $product['stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="product-actions">
                            <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn-details">
                                <i class="fas fa-eye"></i> Details
                            </a>
                            <?php if ($product['stock'] > 0): ?>
                                <?php if (isUserLoggedIn()): ?>
                                    <a href="order.php?id=<?php echo $product['id']; ?>" class="btn-order">
                                        <i class="fas fa-shopping-cart"></i> Order
                                    </a>
                                <?php else: ?>
                                    <a href="login.php?redirect=order.php?id=<?php echo $product['id']; ?>" class="btn-order">
                                        <i class="fas fa-sign-in-alt"></i> Login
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
                <div style="width: 100%; text-align: center; padding: 40px;">
                    <h3>No Products Available</h3>
                    <p>Please check back later for new products.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div style="text-align: center; margin-top: 20px;">
            <a href="products.php" class="btn btn-success" style="border-radius: 50px; padding: 10px 30px;">View All Products</a>
        </div>
    </div>
</section>

<?php if (isUserLoggedIn()): ?>
<section style="padding: 0 0 10px;">
    <div class="container">
        <div class="reveal-3d" style="background: linear-gradient(135deg, #e8f5e9, #c8e6c9); border-radius: 16px; padding: 22px 25px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 15px;">
            <div>
                <strong style="color:#1a2a3a;"><i class="fas fa-store me-2" style="color:#228B22;"></i>Got something to sell?</strong>
                <div style="color:#4a5a6a; font-size:0.9rem;">List your own agriculture product and reach every customer here.</div>
            </div>
            <a href="sell-product.php" class="btn btn-success" style="border-radius: 25px;">
                <i class="fas fa-plus me-2"></i>Sell a Product
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- About Section -->
<section class="about-section">
    <div class="container">
        <div style="display: flex; flex-wrap: wrap; align-items: center;">
            <div style="width: 50%; padding-right: 30px;" class="reveal-fade">
                <h2 style="color: #32CD32; margin-bottom: 20px; font-weight: 700;">About Our Shop</h2>
                <p style="font-size: 1.1rem; margin-bottom: 15px;">We are committed to providing farmers with high-quality agriculture medicines that ensure healthy crops and better yields.</p>
                <p style="color: #666;">With years of experience in the agriculture industry, we understand the challenges farmers face and provide effective solutions.</p>
                <a href="about.php" class="btn btn-success" style="border-radius: 50px; padding: 10px 30px; margin-top: 15px;">Learn More</a>
            </div>
            <div style="width: 50%; display: flex; flex-wrap: wrap;">
                <div class="stats-card" style="width: 44%; margin: 3%; text-align: center; padding: 20px 10px; background: white; border-radius: 14px; box-shadow: 0 4px 16px rgba(0,0,0,0.06);">
                    <i class="fas fa-award about-icon"></i>
                    <h4 style="font-size: 1rem;">Quality Products</h4>
                    <p style="font-size: 0.8rem; color: #666;">Certified and tested</p>
                </div>
                <div class="stats-card" style="width: 44%; margin: 3%; text-align: center; padding: 20px 10px; background: white; border-radius: 14px; box-shadow: 0 4px 16px rgba(0,0,0,0.06);">
                    <i class="fas fa-shipping-fast about-icon"></i>
                    <h4 style="font-size: 1rem;">Fast Delivery</h4>
                    <p style="font-size: 0.8rem; color: #666;">Quick shipping</p>
                </div>
                <div class="stats-card" style="width: 44%; margin: 3%; text-align: center; padding: 20px 10px; background: white; border-radius: 14px; box-shadow: 0 4px 16px rgba(0,0,0,0.06);">
                    <i class="fas fa-headset about-icon"></i>
                    <h4 style="font-size: 1rem;">24/7 Support</h4>
                    <p style="font-size: 0.8rem; color: #666;">Expert guidance</p>
                </div>
                <div class="stats-card" style="width: 44%; margin: 3%; text-align: center; padding: 20px 10px; background: white; border-radius: 14px; box-shadow: 0 4px 16px rgba(0,0,0,0.06);">
                    <i class="fas fa-hand-holding-usd about-icon"></i>
                    <h4 style="font-size: 1rem;">Best Price</h4>
                    <p style="font-size: 0.8rem; color: #666;">Competitive pricing</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>