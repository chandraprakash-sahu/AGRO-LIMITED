<?php
$page_title = "Thank You";
include 'header.php';

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$order = null;
if ($order_id > 0) {
    $stmt = $pdo->prepare("
        SELECT o.*, p.name AS product_name
        FROM order_tbl o
        LEFT JOIN product_tbl p ON o.product_id = p.id
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
}
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 text-center">
                <div class="card reveal-fade">
                    <div class="card-body py-5">
                        <i class="fas fa-check-circle fa-5x text-success mb-4"></i>
                        <h1 class="text-success mb-3">Thank You!</h1>
                        <h4 class="mb-4">Your Order Has Been Received</h4>
                        
                        <?php if ($order): ?>
                        <div class="alert alert-info text-start">
                            <strong>Order ID: #<?php echo $order['id']; ?></strong>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between"><span>Product</span><strong><?php echo htmlspecialchars($order['product_name'] ?? 'N/A'); ?></strong></div>
                            <div class="d-flex justify-content-between"><span>Quantity</span><strong><?php echo (int)$order['quantity']; ?></strong></div>
                            <div class="d-flex justify-content-between"><span>Total</span><strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong></div>
                            <p class="mb-0 mt-2">We will contact you shortly to confirm your order details.</p>
                        </div>
                        <?php elseif ($order_id > 0): ?>
                        <div class="alert alert-info">
                            <strong>Order ID: #<?php echo $order_id; ?></strong>
                            <p class="mb-0 mt-2">We will contact you shortly to confirm your order details.</p>
                        </div>
                        <?php endif; ?>
                        
                        <p class="lead mb-4">We appreciate your business and will process your order as soon as possible. Our team will contact you within 24 hours.</p>
                        
                        <div class="d-flex justify-content-center gap-3 flex-wrap">
                            <a href="index.php" class="btn btn-primary">
                                <i class="fas fa-home me-2"></i>Back to Home
                            </a>
                            <a href="products.php" class="btn btn-outline-primary">
                                <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                            </a>
                            <a href="https://wa.me/<?php echo $settings['whatsapp']; ?>?text=Hi, I just placed order #<?php echo $order_id; ?>" 
                               class="btn btn-success" target="_blank">
                                <i class="fab fa-whatsapp me-2"></i>Contact on WhatsApp
                            </a>
                        </div>
                        
                        <div class="mt-4">
                            <small class="text-muted">
                                For any queries, call us at <strong><?php echo $settings['contact_phone']; ?></strong>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>