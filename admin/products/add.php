<?php
require_once '../config.php';
checkAuth();

$page_title = "Add Product";

// Get categories for dropdown
$categories = $pdo->query("SELECT * FROM category_tbl WHERE status = 'active' ORDER BY category_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_id = intval($_POST['category_id']);
    $name = sanitize($_POST['name']);
    $price = floatval($_POST['price']);
    $description = sanitize($_POST['description']);
    $usage = sanitize($_POST['usage']);
    $stock = intval($_POST['stock']);
    $status = sanitize($_POST['status']);
    
    // Validation
    $errors = [];
    if (empty($name)) $errors[] = "Product name is required.";
    if ($category_id <= 0) $errors[] = "Please select a category.";
    if ($price <= 0) $errors[] = "Price must be greater than 0.";
    if ($stock < 0) $errors[] = "Stock cannot be negative.";
    
    // Handle image upload
    $image_name = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (in_array($_FILES['image']['type'], $allowed_types)) {
            if ($_FILES['image']['size'] <= $max_size) {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $image_name = uniqid() . '_' . time() . '.' . $ext; // Unique filename
                $upload_path = UPLOAD_PATH . $image_name;
                
                // Create folder if doesn't exist
                if (!is_dir(UPLOAD_PATH)) {
                    mkdir(UPLOAD_PATH, 0755, true);
                }
                
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $errors[] = "Failed to upload image. Check folder permissions.";
                }
            } else {
                $errors[] = "Image size must be less than 2MB.";
            }
        } else {
            $errors[] = "Only JPG, PNG, and GIF images are allowed.";
        }
    }
    
    if (empty($errors)) {
        // Products added directly by the admin are trusted and go live immediately -
        // only products submitted by customers through sell-product.php need review.
        // (Previously this column was never set, so it silently fell back to the
        // table's 'pending' default and admin-added products never appeared in the shop.)
        $stmt = $pdo->prepare("INSERT INTO product_tbl (category_id, name, price, image, description, `usage`, stock, status, is_approved) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'approved')");
        if ($stmt->execute([$category_id, $name, $price, $image_name, $description, $usage, $stock, $status])) {
            $_SESSION['success'] = "Product added successfully.";
            header("Location: view.php");
            exit();
        } else {
            $error = "Error adding product.";
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

include '../header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Add New Product</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Product Name *</label>
                                    <input type="text" class="form-control" name="name" required 
                                           value="<?php echo $_POST['name'] ?? ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Category *</label>
                                    <select class="form-select" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                <?php echo ($_POST['category_id'] ?? '') == $category['id'] ? 'selected' : ''; ?>>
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
                                    <input type="number" class="form-control" name="price" step="0.01" min="0" required 
                                           value="<?php echo $_POST['price'] ?? ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Stock Quantity *</label>
                                    <input type="number" class="form-control" name="stock" min="0" required 
                                           value="<?php echo $_POST['stock'] ?? 0; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Product Image</label>
                            <input type="file" class="form-control" name="image" accept="image/*">
                            <small class="text-muted">Max size: 2MB, Allowed: JPG, PNG, GIF</small>
                            <small class="text-info">Images will be saved in: <?php echo UPLOAD_PATH; ?></small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Enter product description..."><?php echo $_POST['description'] ?? ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Usage Instructions</label>
                            <textarea class="form-control" name="usage" rows="3" placeholder="Enter usage instructions..."><?php echo $_POST['usage'] ?? ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="active" selected>Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Product
                            </button>
                            <a href="view.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../footer.php'; ?>