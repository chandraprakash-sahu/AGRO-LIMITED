<?php
// Logic runs before header.php prints any HTML so header() redirects work.
require_once 'config.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$product_id = intval($_GET['id']);

// Get product details - only ever show products that are both visible
// (status = active) AND have actually been approved. Without the is_approved
// check here, a product an admin just rejected (or a seller's listing still
// awaiting review) stayed fully viewable - and orderable - to anyone who had
// or guessed its link, even though it no longer appeared in the main shop.
$stmt = $pdo->prepare("
    SELECT p.*, c.category_name 
    FROM product_tbl p 
    LEFT JOIN category_tbl c ON p.category_id = c.id 
    WHERE p.id = ? AND p.status = 'active' AND p.is_approved = 'approved'
");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: products.php");
    exit();
}

// Get related products
$related_stmt = $pdo->prepare("
    SELECT p.*, c.category_name 
    FROM product_tbl p 
    LEFT JOIN category_tbl c ON p.category_id = c.id 
    WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' AND p.is_approved = 'approved'
    ORDER BY p.created_at DESC 
    LIMIT 4
");
$related_stmt->execute([$product['category_id'], $product_id]);
$related_products = $related_stmt->fetchAll();

// Image path
$image_path = 'admin/products/products-img/';
$has_image = !empty($product['image']) && file_exists($image_path . $product['image']);

$page_title = "Product Details";
include 'header.php';
?>

<style>
    .product-details-wrapper {
        background: #f8f9fa;
        padding: 30px 0 60px;
    }
    
    .product-gallery {
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        position: sticky;
        top: 100px;
    }
    
    .product-main-image {
        width: 100%;
        height: 450px;
        object-fit: cover;
        transition: transform 0.5s ease;
    }
    
    .product-main-image:hover {
        transform: scale(1.02);
    }
    
    .product-placeholder {
        width: 100%;
        height: 450px;
        background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        color: #ccc;
    }
    
    .product-placeholder i {
        font-size: 5rem;
        margin-bottom: 15px;
    }
    
    .product-placeholder p {
        color: #999;
        font-size: 1rem;
    }
    
    .product-info-card {
        background: white;
        border-radius: 20px;
        padding: 40px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
    }
    
    .product-badge {
        display: inline-block;
        background: rgba(40,167,69,0.1);
        color: #28a745;
        padding: 5px 15px;
        border-radius: 25px;
        font-size: 0.8rem;
        font-weight: 600;
        margin-bottom: 15px;
    }
    
    .product-title {
        font-size: 2.2rem;
        font-weight: 700;
        color: #333;
        margin-bottom: 10px;
    }
    
    .product-rating {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
    }
    
    .stars {
        color: #ffc107;
        font-size: 1.1rem;
    }
    
    .rating-text {
        color: #666;
        font-size: 0.9rem;
    }
    
    .price-section {
        background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        padding: 20px;
        border-radius: 15px;
        margin-bottom: 25px;
    }
    
    .current-price {
        font-size: 2.5rem;
        font-weight: 800;
        color: #28a745;
    }
    
    .original-price {
        font-size: 1.3rem;
        color: #999;
        text-decoration: line-through;
        margin-left: 15px;
    }
    
    .discount-badge {
        background: #dc3545;
        color: white;
        padding: 3px 12px;
        border-radius: 25px;
        font-size: 0.8rem;
        font-weight: 600;
        margin-left: 15px;
    }
    
    .product-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        margin-bottom: 25px;
    }
    
    .meta-item {
        background: #f8f9fa;
        padding: 12px 15px;
        border-radius: 10px;
    }
    
    .meta-item .label {
        font-size: 0.75rem;
        color: #999;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .meta-item .value {
        font-weight: 600;
        color: #333;
        margin-top: 3px;
    }
    
    .meta-item .value.in-stock {
        color: #28a745;
    }
    
    .meta-item .value.out-stock {
        color: #dc3545;
    }
    
    .action-buttons {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        margin: 25px 0;
    }
    
    .btn-add-cart {
        flex: 1;
        background: linear-gradient(135deg, #28a745, #1e7e34);
        color: white;
        padding: 15px 30px;
        border: none;
        border-radius: 12px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
        text-align: center;
        min-width: 200px;
    }
    
    .btn-add-cart:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(40,167,69,0.3);
        color: white;
    }
    
    .btn-add-cart:disabled {
        background: #6c757d;
        cursor: not-allowed;
        transform: none;
    }
    
    .btn-wishlist {
        background: white;
        border: 2px solid #e9ecef;
        padding: 15px 25px;
        border-radius: 12px;
        font-size: 1.1rem;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .btn-wishlist:hover {
        border-color: #dc3545;
        color: #dc3545;
        transform: translateY(-2px);
    }
    
    .btn-whatsapp {
        width: 100%;
        background: #25D366;
        color: white;
        padding: 15px 30px;
        border: none;
        border-radius: 12px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
        text-align: center;
        display: block;
    }
    
    .btn-whatsapp:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(37,211,102,0.3);
        color: white;
    }
    
    .product-description {
        margin-top: 25px;
        padding-top: 25px;
        border-top: 1px solid #e9ecef;
    }
    
    .product-description h4 {
        font-weight: 600;
        margin-bottom: 15px;
        color: #333;
    }
    
    .product-description p {
        color: #666;
        line-height: 1.8;
    }
    
    .product-usage {
        margin-top: 20px;
        padding: 20px;
        background: #f8f9fa;
        border-radius: 15px;
        border-left: 4px solid #28a745;
    }
    
    .product-usage h4 {
        font-weight: 600;
        margin-bottom: 10px;
        color: #333;
    }
    
    .product-usage p {
        color: #666;
        line-height: 1.8;
        margin: 0;
    }
    
    .trust-badges {
        display: flex;
        gap: 15px;
        font-size: 0.85rem;
        color: #666;
        margin-top: 20px;
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .trust-badges span i {
        color: #28a745;
        margin-right: 5px;
    }
    
    /* Related Products */
    .related-section {
        margin-top: 60px;
    }
    
    .related-title {
        font-size: 1.8rem;
        font-weight: 700;
        color: #333;
        margin-bottom: 30px;
        text-align: center;
        position: relative;
    }
    
    .related-title:after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 50%;
        transform: translateX(-50%);
        width: 60px;
        height: 3px;
        background: #28a745;
        border-radius: 2px;
    }
    
    .related-card {
        background: white;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        transition: all 0.3s;
        height: 100%;
    }
    
    .related-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    
    .related-img {
        width: 100%;
        height: 180px;
        object-fit: cover;
    }
    
    .related-info {
        padding: 15px;
    }
    
    .related-info h6 {
        font-weight: 600;
        margin-bottom: 5px;
        color: #333;
    }
    
    .related-info .price {
        font-weight: 700;
        color: #28a745;
    }
    
    /* Mobile Responsive */
    @media (max-width: 992px) {
        .product-main-image {
            height: 350px;
        }
        
        .product-info-card {
            padding: 25px;
            margin-top: 30px;
        }
        
        .product-title {
            font-size: 1.8rem;
        }
        
        .current-price {
            font-size: 2rem;
        }
    }
    
    @media (max-width: 768px) {
        .product-gallery {
            position: relative;
            top: 0;
        }
        
        .product-main-image {
            height: 280px;
        }
        
        .product-title {
            font-size: 1.5rem;
        }
        
        .product-info-card {
            padding: 20px;
        }
        
        .product-meta {
            grid-template-columns: 1fr 1fr;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .btn-add-cart {
            min-width: unset;
        }
        
        .current-price {
            font-size: 1.8rem;
        }
        
        .related-card {
            margin-bottom: 20px;
        }
    }
    
    @media (max-width: 480px) {
        .product-main-image {
            height: 200px;
        }
        
        .product-meta {
            grid-template-columns: 1fr;
        }
        
        .product-title {
            font-size: 1.2rem;
        }
        
        .price-section {
            padding: 15px;
        }
        
        .current-price {
            font-size: 1.5rem;
        }
    }
</style>

<section class="product-details-wrapper">
    <div class="container">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" style="margin-bottom: 30px;">
            <ol class="breadcrumb" style="background: transparent; padding: 0;">
                <li class="breadcrumb-item"><a href="index.php" style="color: #28a745; text-decoration: none;">Home</a></li>
                <li class="breadcrumb-item"><a href="categories.php" style="color: #28a745; text-decoration: none;">Categories</a></li>
                <li class="breadcrumb-item"><a href="products.php?category=<?php echo $product['category_id']; ?>" style="color: #28a745; text-decoration: none;"><?php echo htmlspecialchars($product['category_name']); ?></a></li>
                <li class="breadcrumb-item active" style="color: #666;"><?php echo htmlspecialchars($product['name']); ?></li>
            </ol>
        </nav>
        
        <div class="row">
            <!-- Product Gallery -->
            <div class="col-lg-6">
                <div class="product-gallery">
                    <?php if ($has_image): ?>
                        <img src="<?php echo $image_path . $product['image']; ?>" class="product-main-image" id="mainImage" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <?php else: ?>
                        <div class="product-placeholder">
                            <i class="fas fa-pills"></i>
                            <p>No Image Available</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Product Info -->
            <div class="col-lg-6">
                <div class="product-info-card">
                    <span class="product-badge">
                        <i class="fas fa-tag me-1"></i> <?php echo htmlspecialchars($product['category_name']); ?>
                    </span>
                    
                    <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                    
                    <div class="product-rating">
                        <span class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </span>
                        <span class="rating-text">(4.5) 120 Reviews</span>
                    </div>
                    
                    <div class="price-section">
                        <span class="current-price">₹<?php echo number_format($product['price'], 2); ?></span>
                        <?php if ($product['price'] > 500): ?>
                            <span class="original-price">₹<?php echo number_format($product['price'] * 1.2, 2); ?></span>
                            <span class="discount-badge">20% OFF</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-meta">
                        <div class="meta-item">
                            <div class="label">Availability</div>
                            <div class="value <?php echo $product['stock'] > 0 ? 'in-stock' : 'out-stock'; ?>">
                                <i class="fas <?php echo $product['stock'] > 0 ? 'fa-check-circle' : 'fa-times-circle'; ?> me-1"></i>
                                <?php echo $product['stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                            </div>
                        </div>
                        <div class="meta-item">
                            <div class="label">Stock Quantity</div>
                            <div class="value"><?php echo $product['stock']; ?> units</div>
                        </div>
                        <div class="meta-item">
                            <div class="label">Category</div>
                            <div class="value"><?php echo htmlspecialchars($product['category_name']); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="label">Product ID</div>
                            <div class="value">#<?php echo $product['id']; ?></div>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <?php if ($product['stock'] > 0): ?>
                            <?php if (isUserLoggedIn()): ?>
                                <a href="order.php?id=<?php echo $product['id']; ?>" class="btn-add-cart">
                                    <i class="fas fa-shopping-cart me-2"></i> Order Now
                                </a>
                            <?php else: ?>
                                <a href="login.php?redirect=order.php?id=<?php echo $product['id']; ?>" class="btn-add-cart">
                                    <i class="fas fa-sign-in-alt me-2"></i> Login to Order
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <button class="btn-add-cart" disabled>
                                <i class="fas fa-times-circle me-2"></i> Out of Stock
                            </button>
                        <?php endif; ?>
                        
                        <button class="btn-wishlist" onclick="addToWishlist(<?php echo $product['id']; ?>)">
                            <i class="far fa-heart"></i>
                        </button>
                    </div>
                    
                    <a href="https://wa.me/<?php echo $settings['whatsapp']; ?>?text=Hi, I'm interested in <?php echo urlencode($product['name']); ?> (Product ID: <?php echo $product['id']; ?>)" 
                       class="btn-whatsapp" target="_blank">
                        <i class="fab fa-whatsapp me-2"></i> Enquire on WhatsApp
                    </a>
                    
                    <div class="trust-badges">
                        <span><i class="fas fa-shield-alt"></i> Quality Guaranteed</span>
                        <span><i class="fas fa-truck"></i> Free Delivery</span>
                        <span><i class="fas fa-undo"></i> 7 Days Return</span>
                    </div>
                    
                    <?php if (!empty($product['description'])): ?>
                    <div class="product-description">
                        <h4><i class="fas fa-info-circle me-2" style="color: #28a745;"></i>Description</h4>
                        <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($product['usage'])): ?>
                    <div class="product-usage">
                        <h4><i class="fas fa-book me-2" style="color: #28a745;"></i>Usage Instructions</h4>
                        <p><?php echo nl2br(htmlspecialchars($product['usage'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if (count($related_products) > 0): ?>
        <div class="related-section">
            <h3 class="related-title">You May Also Like</h3>
            <div class="row">
                <?php foreach ($related_products as $related): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="related-card">
                        <?php 
                        $related_has_image = !empty($related['image']) && file_exists($image_path . $related['image']);
                        if ($related_has_image): 
                        ?>
                            <img src="<?php echo $image_path . $related['image']; ?>" class="related-img" alt="<?php echo htmlspecialchars($related['name']); ?>">
                        <?php else: ?>
                            <div class="related-img bg-light d-flex align-items-center justify-content-center">
                                <i class="fas fa-pills" style="font-size: 2rem; color: #ccc;"></i>
                            </div>
                        <?php endif; ?>
                        <div class="related-info">
                            <h6><?php echo htmlspecialchars($related['name']); ?></h6>
                            <p style="font-size: 0.8rem; color: #666; margin-bottom: 5px;"><?php echo htmlspecialchars($related['category_name']); ?></p>
                            <span class="price">₹<?php echo number_format($related['price'], 2); ?></span>
                            <a href="product-details.php?id=<?php echo $related['id']; ?>" class="btn btn-outline-primary btn-sm w-100 mt-2" style="border-radius: 25px;">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
function addToWishlist(productId) {
    <?php if (isUserLoggedIn()): ?>
        alert('Product ' + productId + ' added to wishlist!');
    <?php else: ?>
        window.location.href = 'login.php?redirect=product-details.php?id=' + productId;
    <?php endif; ?>
}
</script>

<?php include 'footer.php'; ?>