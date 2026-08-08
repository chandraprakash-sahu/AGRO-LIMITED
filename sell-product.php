<?php
// All redirect-affecting logic runs before header.php prints any HTML.
require_once 'config.php';
requireLogin('sell-product.php');

$user_info = getUserInfo();
$error = '';
$success = false;

// Where uploaded images for user-submitted products are stored. This matches
// the folder the storefront (products.php / product-details.php) already
// looks in for product images, so a listing shows up correctly once approved.
define('SELLER_UPLOAD_DIR', __DIR__ . '/admin/products/products-img/');
define('SELLER_UPLOAD_WEB_PATH', 'admin/products/products-img/');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = "Your session expired, please try submitting the form again.";
    } else {
        $category_id = intval($_POST['category_id']);
        $name = sanitize($_POST['name']);
        $price = floatval($_POST['price']);
        $stock = intval($_POST['stock']);
        $description = sanitize($_POST['description']);
        $usage = sanitize($_POST['usage']);

        $errors = [];
        if (empty($name)) $errors[] = "Product name is required.";
        if ($category_id <= 0) $errors[] = "Please select a category.";
        if ($price <= 0) $errors[] = "Price must be greater than 0.";
        if ($stock < 0) $errors[] = "Stock cannot be negative.";

        // Make sure the chosen category actually exists and is active
        if ($category_id > 0) {
            $cat_check = $pdo->prepare("SELECT id FROM category_tbl WHERE id = ? AND status = 'active'");
            $cat_check->execute([$category_id]);
            if (!$cat_check->fetch()) {
                $errors[] = "Please select a valid category.";
            }
        }

        // --- Image upload: validated by actually inspecting the file, not just
        // trusting the browser-supplied MIME type/extension, which can be faked. ---
        $image_name = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] != UPLOAD_ERR_NO_FILE) {
            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $errors[] = "Image upload failed. Please try again.";
            } else {
                $max_size = 2 * 1024 * 1024; // 2MB
                $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $tmp_path = $_FILES['image']['tmp_name'];

                if ($_FILES['image']['size'] > $max_size) {
                    $errors[] = "Image size must be less than 2MB.";
                } else {
                    $image_info = @getimagesize($tmp_path);
                    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

                    if ($image_info === false || !in_array($ext, $allowed_ext)) {
                        $errors[] = "Only real JPG, PNG, GIF, or WEBP images are allowed.";
                    } else {
                        if (!is_dir(SELLER_UPLOAD_DIR)) {
                            mkdir(SELLER_UPLOAD_DIR, 0755, true);
                        }
                        $image_name = uniqid('seller_', true) . '.' . $ext;
                        if (!move_uploaded_file($tmp_path, SELLER_UPLOAD_DIR . $image_name)) {
                            $errors[] = "Failed to save the uploaded image. Please try again.";
                            $image_name = '';
                        }
                    }
                }
            }
        }

        if (empty($errors)) {
            // New seller listings always start as pending; an admin has to
            // approve them (see admin/user-products.php) before they appear
            // on the public storefront in products.php.
            $stmt = $pdo->prepare("INSERT INTO product_tbl
                (user_id, category_id, name, price, image, description, `usage`, stock, status, is_approved)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', 'pending')");

            if ($stmt->execute([$user_info['id'], $category_id, $name, $price, $image_name, $description, $usage, $stock])) {
                $success = true;
            } else {
                $error = "Something went wrong saving your product. Please try again.";
            }
        } else {
            $error = implode("<br>", $errors);
        }
    }
}

$page_title = "Sell a Product";
include 'header.php';
$csrf_token = generateCsrfToken();
?>

<style>
    .sell-hero {
        background: linear-gradient(135deg, #32CD32 0%, #228B22 100%);
        border-radius: 18px;
        padding: 40px 30px;
        color: white;
        margin-bottom: 30px;
        text-align: center;
    }
    .sell-hero h1 { font-weight: 700; font-size: 1.9rem; margin-bottom: 8px; }
    .sell-hero p { opacity: 0.95; margin: 0; }

    .sell-form-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.06);
        padding: 30px;
    }

    .sell-form-card .form-label { font-weight: 600; color: #333; }
    .sell-form-card .form-control,
    .sell-form-card .form-select {
        border-radius: 10px;
        border: 2px solid #eef2f7;
        padding: 10px 14px;
    }
    .sell-form-card .form-control:focus,
    .sell-form-card .form-select:focus {
        border-color: #32CD32;
        box-shadow: 0 0 0 3px rgba(50,205,50,0.1);
    }

    .btn-list-product {
        background: #32CD32;
        border: none;
        color: white;
        font-weight: 600;
        padding: 12px 30px;
        border-radius: 10px;
        transition: all 0.3s;
    }
    .btn-list-product:hover { background: #228B22; transform: translateY(-2px); color: white; }

    .info-steps {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 25px;
    }
    .info-step {
        flex: 1;
        min-width: 200px;
        background: #f8fafc;
        border-radius: 12px;
        padding: 18px;
        text-align: center;
    }
    .info-step i { font-size: 1.6rem; color: #32CD32; margin-bottom: 8px; }
    .info-step h6 { font-weight: 700; margin-bottom: 4px; }
    .info-step p { font-size: 0.85rem; color: #6c7a8a; margin: 0; }
</style>

<section class="reveal-fade sell-hero">
    <h1><i class="fas fa-store me-2"></i>Sell Your Product</h1>
    <p>List your own agriculture products and reach every buyer on <?php echo htmlspecialchars($settings['shop_name']); ?>.</p>
</section>

<div class="container" style="max-width: 900px;">

    <div class="info-steps">
        <div class="info-step reveal-3d">
            <i class="fas fa-file-signature"></i>
            <h6>1. Submit</h6>
            <p>Fill in your product details below.</p>
        </div>
        <div class="info-step reveal-3d">
            <i class="fas fa-user-check"></i>
            <h6>2. Get Approved</h6>
            <p>Our team reviews every new listing before it goes live.</p>
        </div>
        <div class="info-step reveal-3d">
            <i class="fas fa-shopping-cart"></i>
            <h6>3. Start Selling</h6>
            <p>Once approved, any customer can find and buy it.</p>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success reveal-fade">
            <i class="fas fa-check-circle me-2"></i>
            Your product has been submitted! It will appear in the shop as soon as it's approved.
            You can track its status any time on <a href="my-products.php">My Listings</a>.
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="sell-form-card reveal-fade">
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label class="form-label">Product Name *</label>
                        <input type="text" class="form-control" name="name" required
                               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Category *</label>
                        <select class="form-select" name="category_id" required>
                            <option value="">Select</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"
                                    <?php echo (($_POST['category_id'] ?? '') == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Price (₹) *</label>
                        <input type="number" class="form-control" name="price" step="0.01" min="0.01" required
                               value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Stock Quantity *</label>
                        <input type="number" class="form-control" name="stock" min="0" required
                               value="<?php echo htmlspecialchars($_POST['stock'] ?? '1'); ?>">
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Product Image</label>
                <input type="file" class="form-control" name="image" accept="image/*">
                <small class="text-muted">Max size 2MB. JPG, PNG, GIF, or WEBP.</small>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3"
                          placeholder="Describe your product..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Usage Instructions</label>
                <textarea class="form-control" name="usage" rows="3"
                          placeholder="How should buyers use this product?"><?php echo htmlspecialchars($_POST['usage'] ?? ''); ?></textarea>
            </div>

            <button type="submit" class="btn-list-product">
                <i class="fas fa-paper-plane me-2"></i>Submit for Approval
            </button>
            <a href="my-products.php" class="btn btn-outline-secondary" style="border-radius: 10px; padding: 12px 25px;">
                View My Listings
            </a>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
