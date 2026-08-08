<?php
// IMPORTANT: all validation/redirect logic must run BEFORE header.php prints
// any HTML. This page used to include header.php first and only then try to
// redirect to thank-you.php after a successful order - since PHP can't send
// a Location header once output has started, that redirect was silently
// failing and the page just stopped rendering after the shared header/nav.
require_once 'config.php';

$product_id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['product_id']) ? intval($_POST['product_id']) : 0);
$product = null;

// Get product details if product ID is provided
if ($product_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM product_tbl WHERE id = ? AND status = 'active' AND is_approved = 'approved'");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
}

// Pre-fill the customer's details from their account so they don't have to
// retype them every time. Anything they've already typed in this submission
// (e.g. after a validation error) still takes priority.
$logged_in_user = getUserInfo();
$default_name = $logged_in_user['name'] ?? '';
$default_phone = $logged_in_user['phone'] ?? '';
$default_email = $logged_in_user['email'] ?? '';
$default_address = '';
if ($logged_in_user) {
    $addr_stmt = $pdo->prepare("SELECT address FROM users_tbl WHERE id = ?");
    $addr_stmt->execute([$logged_in_user['id']]);
    $default_address = $addr_stmt->fetchColumn() ?: '';
}

$success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_name = sanitize($_POST['customer_name']);
    $phone = sanitize($_POST['phone']);
    // Logged-in users order under their account email no matter what the form
    // posted (the field is readonly for them client-side, but we don't trust
    // that alone) - this is the identifier "My Orders" matches against later,
    // so it has to actually be their account email.
    $email = $logged_in_user ? $logged_in_user['email'] : sanitize($_POST['email'] ?? '');
    $address = sanitize($_POST['address']);
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    $message = sanitize($_POST['message']);

    // Validation
    if (empty($customer_name)) {
        $errors[] = "Customer name is required.";
    }
    if (empty($phone)) {
        $errors[] = "Phone number is required.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "A valid email address is required.";
    }
    if (empty($address)) {
        $errors[] = "Address is required.";
    }
    if ($product_id <= 0) {
        $errors[] = "Please select a product.";
    }
    if ($quantity <= 0) {
        $errors[] = "Quantity must be greater than 0.";
    }

    if (empty($errors)) {
        // Get current product details including price and stock. is_approved is
        // checked again here (not just when the page first loaded) because a
        // seller's product could be pending/rejected between page load and
        // submission, or someone could POST straight to this page with an id
        // they found elsewhere.
        $product_check = $pdo->prepare("SELECT price, stock FROM product_tbl WHERE id = ? AND status = 'active' AND is_approved = 'approved'");
        $product_check->execute([$product_id]);
        $product_data = $product_check->fetch();

        if (!$product_data) {
            $errors[] = "Product not found.";
        } elseif ($product_data['stock'] < $quantity) {
            $errors[] = "Sorry, only {$product_data['stock']} units are available in stock.";
        } else {
            // Calculate values
            $unit_price = $product_data['price'];
            $total_amount = $unit_price * $quantity;
            $stock_before = $product_data['stock'];
            $stock_after = $stock_before - $quantity;

            // Start transaction
            $pdo->beginTransaction();

            try {
                // Insert order into database WITH ALL FIELDS
                $stmt = $pdo->prepare("INSERT INTO order_tbl
                    (customer_name, phone, email, address, product_id, unit_price, quantity, total_amount, stock_before, stock_after, msg)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                if ($stmt->execute([
                    $customer_name,
                    $phone,
                    $email,
                    $address,
                    $product_id,
                    $unit_price,
                    $quantity,
                    $total_amount,
                    $stock_before,
                    $stock_after,
                    $message
                ])) {
                    $order_id = $pdo->lastInsertId();

                    // Update product stock
                    $update_stock = $pdo->prepare("UPDATE product_tbl SET stock = stock - ? WHERE id = ?");
                    $update_stock->execute([$quantity, $product_id]);

                    // Commit transaction
                    $pdo->commit();

                    // Redirect to thank you page - this now runs before any HTML
                    // has been printed, so the redirect actually happens.
                    header("Location: thank-you.php?order_id=" . $order_id);
                    exit();
                } else {
                    throw new Exception("Failed to place order.");
                }
            } catch (Exception $e) {
                // Rollback transaction on error
                $pdo->rollBack();
                $errors[] = "Failed to place order. Please try again.";
            }
        }
    }
}

// Get all products for dropdown
$all_products = $pdo->query("SELECT * FROM product_tbl WHERE status = 'active' AND is_approved = 'approved' AND stock > 0 ORDER BY name")->fetchAll();

$page_title = "Place Order";
include 'header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card reveal-fade">
                    <div class="card-header bg-primary text-white">
                        <h3 class="mb-0">
                            <i class="fas fa-shopping-cart me-2"></i>
                            Place Order / Enquiry
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if ($logged_in_user): ?>
                            <div class="alert alert-light border small mb-3">
                                <i class="fas fa-user-check me-1 text-success"></i>
                                We've filled in your name, email, phone, and address from your <a href="profile.php">profile</a> - name, phone, and address are editable below.
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo $error; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if ($product): ?>
                            <div class="alert alert-info">
                                <h5>Ordering: <?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="mb-1">Price: ₹<span id="productPrice"><?php echo number_format($product['price'], 2); ?></span></p>
                                <p class="mb-0">Available Stock: <span id="currentStock"><?php echo $product['stock']; ?></span> units</p>
                            </div>
                            <?php endif; ?>

                            <form method="POST" action="" id="orderForm">
                                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>" id="productId">
                                <input type="hidden" id="basePrice" value="<?php echo $product ? $product['price'] : 0; ?>">
                                <input type="hidden" id="baseStock" value="<?php echo $product ? $product['stock'] : 0; ?>">
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Customer Name *</label>
                                            <input type="text" class="form-control" name="customer_name" required 
                                                   value="<?php echo htmlspecialchars($_POST['customer_name'] ?? $default_name); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Phone Number *</label>
                                            <input type="tel" class="form-control" name="phone" required 
                                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? $default_phone); ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Email Address *</label>
                                            <?php if ($logged_in_user): ?>
                                                <input type="email" class="form-control" value="<?php echo htmlspecialchars($default_email); ?>" readonly>
                                                <input type="hidden" name="email" value="<?php echo htmlspecialchars($default_email); ?>">
                                                <small class="text-muted">This is what we use to show this order under "My Orders" on your profile.</small>
                                            <?php else: ?>
                                                <input type="email" class="form-control" name="email" required
                                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                                                <small class="text-muted"><a href="login.php?redirect=order.php<?php echo $product_id ? '?id=' . $product_id : ''; ?>">Log in</a> to track this order under your profile.</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Delivery Address *</label>
                                    <textarea class="form-control" name="address" rows="3" required><?php echo htmlspecialchars($_POST['address'] ?? $default_address); ?></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Quantity *</label>
                                            <div class="input-group">
                                                <button type="button" class="btn btn-outline-secondary" id="decreaseQty">
                                                    <i class="fas fa-minus"></i>
                                                </button>
                                                <input type="number" class="form-control text-center" name="quantity" min="1" 
                                                       value="<?php echo $_POST['quantity'] ?? 1; ?>" required 
                                                       id="quantityInput" max="<?php echo $product ? $product['stock'] : ''; ?>">
                                                <button type="button" class="btn btn-outline-secondary" id="increaseQty">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </div>
                                            <small class="text-muted" id="stockInfo">
                                                Max available: <?php echo $product ? $product['stock'] : 'N/A'; ?> units
                                            </small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Product</label>
                                            <?php if ($product): ?>
                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($product['name']); ?>" readonly>
                                                <input type="hidden" name="unit_price" value="<?php echo $product['price']; ?>">
                                            <?php else: ?>
                                                <select class="form-control" name="product_id" required id="productSelect">
                                                    <option value="">Select Product</option>
                                                    <?php foreach ($all_products as $prod): ?>
                                                        <option value="<?php echo $prod['id']; ?>" 
                                                                data-price="<?php echo $prod['price']; ?>"
                                                                data-stock="<?php echo $prod['stock']; ?>"
                                                                <?php echo ($product_id == $prod['id']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($prod['name']); ?> - ₹<?php echo number_format($prod['price'], 2); ?> (Stock: <?php echo $prod['stock']; ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Price Calculation Display -->
                                <div class="card bg-light mb-4">
                                    <div class="card-body">
                                        <div class="row text-center">
                                            <div class="col-md-4">
                                                <h6 class="text-muted mb-1">Unit Price</h6>
                                                <h4 class="text-primary" id="unitPriceDisplay">₹0.00</h4>
                                            </div>
                                            <div class="col-md-4">
                                                <h6 class="text-muted mb-1">Quantity</h6>
                                                <h4 class="text-info" id="quantityDisplay">0</h4>
                                            </div>
                                            <div class="col-md-4">
                                                <h6 class="text-muted mb-1">Total Amount</h6>
                                                <h4 class="text-success" id="totalPriceDisplay">₹0.00</h4>
                                            </div>
                                        </div>
                                        <div class="text-center mt-2">
                                            <small class="text-muted" id="remainingStock">
                                                After this order: <span id="remainingStockCount"><?php echo $product ? $product['stock'] - ($_POST['quantity'] ?? 1) : 0; ?></span> units will remain in stock
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Additional Message (Optional)</label>
                                    <textarea class="form-control" name="message" rows="3" placeholder="Any special instructions or questions..."><?php echo $_POST['message'] ?? ''; ?></textarea>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-paper-plane me-2"></i>Place Order - <span id="submitTotal">₹0.00</span>
                                    </button>
                                </div>
                            </form>

                            <div class="text-center mt-3">
                                <p class="text-muted">Or contact us directly:</p>
                                <div class="d-flex justify-content-center gap-3">
                                    <a href="tel:<?php echo $settings['contact_phone']; ?>" class="btn btn-outline-primary">
                                        <i class="fas fa-phone me-2"></i>Call Now
                                    </a>
                                    <a href="https://wa.me/<?php echo $settings['whatsapp']; ?>?text=Hi, I want to place an order for <?php echo $product ? urlencode($product['name']) : ''; ?>" 
                                       class="btn btn-success" target="_blank">
                                        <i class="fab fa-whatsapp me-2"></i>WhatsApp
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const quantityInput = document.getElementById('quantityInput');
    const productSelect = document.getElementById('productSelect');
    const unitPriceDisplay = document.getElementById('unitPriceDisplay');
    const quantityDisplay = document.getElementById('quantityDisplay');
    const totalPriceDisplay = document.getElementById('totalPriceDisplay');
    const submitTotal = document.getElementById('submitTotal');
    const basePriceInput = document.getElementById('basePrice');
    const baseStockInput = document.getElementById('baseStock');
    const currentStockElement = document.getElementById('currentStock');
    const stockInfoElement = document.getElementById('stockInfo');
    const remainingStockElement = document.getElementById('remainingStockCount');
    const decreaseBtn = document.getElementById('decreaseQty');
    const increaseBtn = document.getElementById('increaseQty');
    
    let currentPrice = <?php echo $product ? $product['price'] : 0; ?>;
    let currentStock = <?php echo $product ? $product['stock'] : 0; ?>;
    let currentQuantity = <?php echo $_POST['quantity'] ?? 1; ?>;

    // Initialize display
    updatePriceDisplay();
    updateStockInfo();

    // Quantity change event
    if (quantityInput) {
        quantityInput.addEventListener('input', function() {
            currentQuantity = parseInt(this.value) || 0;
            validateQuantity();
            updatePriceDisplay();
            updateStockInfo();
        });

        quantityInput.addEventListener('change', function() {
            validateQuantity();
            updatePriceDisplay();
            updateStockInfo();
        });
    }

    // Plus/Minus buttons
    if (decreaseBtn) {
        decreaseBtn.addEventListener('click', function() {
            if (currentQuantity > 1) {
                currentQuantity--;
                quantityInput.value = currentQuantity;
                validateQuantity();
                updatePriceDisplay();
                updateStockInfo();
            }
        });
    }

    if (increaseBtn) {
        increaseBtn.addEventListener('click', function() {
            if (currentQuantity < currentStock) {
                currentQuantity++;
                quantityInput.value = currentQuantity;
                validateQuantity();
                updatePriceDisplay();
                updateStockInfo();
            } else {
                showAlert(`Maximum ${currentStock} units available.`, 'warning');
            }
        });
    }

    // Product selection change event (for dropdown)
    if (productSelect) {
        productSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                currentPrice = parseFloat(selectedOption.getAttribute('data-price'));
                currentStock = parseInt(selectedOption.getAttribute('data-stock'));
                
                // Update quantity max limit and reset to 1 if needed
                if (quantityInput) {
                    quantityInput.max = currentStock;
                    
                    // Reset quantity if it exceeds new stock
                    if (currentQuantity > currentStock) {
                        currentQuantity = 1;
                        quantityInput.value = 1;
                    }
                    
                    updateStockInfo();
                }
                
                updatePriceDisplay();
            } else {
                currentPrice = 0;
                currentStock = 0;
                updatePriceDisplay();
                updateStockInfo();
            }
        });
    }

    function validateQuantity() {
        if (currentQuantity < 1) {
            currentQuantity = 1;
            quantityInput.value = 1;
        }
        
        if (currentQuantity > currentStock) {
            currentQuantity = currentStock;
            quantityInput.value = currentStock;
            showAlert(`Quantity adjusted to maximum available stock: ${currentStock} units`, 'info');
        }
    }

    function updatePriceDisplay() {
        const totalPrice = currentPrice * currentQuantity;
        
        // Update displays
        unitPriceDisplay.textContent = `₹${currentPrice.toFixed(2)}`;
        quantityDisplay.textContent = currentQuantity;
        totalPriceDisplay.textContent = `₹${totalPrice.toFixed(2)}`;
        submitTotal.textContent = `₹${totalPrice.toFixed(2)}`;
        
        // Update product price in alert if exists
        const productPriceElement = document.getElementById('productPrice');
        if (productPriceElement) {
            productPriceElement.textContent = currentPrice.toFixed(2);
        }
    }

    function updateStockInfo() {
        const remainingStock = currentStock - currentQuantity;
        
        // Update stock information
        if (stockInfoElement) {
            stockInfoElement.textContent = `Max available: ${currentStock} units`;
        }
        
        if (currentStockElement) {
            currentStockElement.textContent = currentStock;
        }
        
        if (remainingStockElement) {
            remainingStockElement.textContent = remainingStock;
            
            // Color code based on remaining stock
            if (remainingStock <= 0) {
                remainingStockElement.className = 'text-danger fw-bold';
            } else if (remainingStock <= 5) {
                remainingStockElement.className = 'text-warning fw-bold';
            } else {
                remainingStockElement.className = 'text-success';
            }
        }
        
        // Update input max attribute
        if (quantityInput) {
            quantityInput.max = currentStock;
        }
        
        // Enable/disable buttons based on stock
        if (increaseBtn) {
            increaseBtn.disabled = currentQuantity >= currentStock;
        }
        if (decreaseBtn) {
            decreaseBtn.disabled = currentQuantity <= 1;
        }
    }

    function showAlert(message, type = 'info') {
        // Remove existing alerts
        const existingAlert = document.querySelector('.dynamic-alert');
        if (existingAlert) {
            existingAlert.remove();
        }
        
        // Create new alert
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show dynamic-alert mt-3`;
        alert.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        // Insert after form
        const form = document.getElementById('orderForm');
        form.parentNode.insertBefore(alert, form.nextSibling);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (alert.parentNode) {
                alert.remove();
            }
        }, 5000);
    }

    // Form validation
    const orderForm = document.getElementById('orderForm');
    if (orderForm) {
        orderForm.addEventListener('submit', function(e) {
            if (currentQuantity > currentStock) {
                e.preventDefault();
                showAlert(`Sorry, only ${currentStock} units are available in stock.`, 'danger');
                quantityInput.focus();
                return false;
            }
            
            if (currentQuantity < 1) {
                e.preventDefault();
                showAlert('Quantity must be at least 1.', 'danger');
                quantityInput.focus();
                return false;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            submitBtn.disabled = true;
            
            // Re-enable after 5 seconds if form doesn't submit
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 5000);
        });
    }
});
</script>

<?php include 'footer.php'; ?>