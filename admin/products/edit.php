<?php
require_once '../config.php';
checkAuth();

$page_title = "Edit Product";

if (!isset($_GET['id'])) {
    header("Location: view.php");
    exit();
}

$id = intval($_GET['id']);

// Get product data
$stmt = $pdo->prepare("SELECT * FROM product_tbl WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: view.php");
    exit();
}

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
    $image_name = $product['image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (in_array($_FILES['image']['type'], $allowed_types)) {
            if ($_FILES['image']['size'] <= $max_size) {
                // Delete old image
                if ($image_name) {
                    $old_image_path = UPLOAD_PATH . $image_name; // FIXED: Removed '../'
                    if (file_exists($old_image_path)) {
                        unlink($old_image_path);
                    }
                }
                
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $image_name = uniqid() . '_' . time() . '.' . $ext;
                $upload_path = UPLOAD_PATH . $image_name; // FIXED: Removed '../'
                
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
        $stmt = $pdo->prepare("UPDATE product_tbl SET category_id = ?, name = ?, price = ?, image = ?, description = ?, `usage` = ?, stock = ?, status = ? WHERE id = ?");
        if ($stmt->execute([$category_id, $name, $price, $image_name, $description, $usage, $stock, $status, $id])) {
            $_SESSION['success'] = "Product updated successfully.";
            header("Location: view.php");
            exit();
        } else {
            $error = "Error updating product.";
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
                    <h5 class="mb-0">Edit Product</h5>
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
                                           value="<?php echo htmlspecialchars($product['name']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Category *</label>
                                    <select class="form-select" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                <?php echo $product['category_id'] == $category['id'] ? 'selected' : ''; ?>>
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
                                           value="<?php echo $product['price']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Stock Quantity *</label>
                                    <input type="number" class="form-control" name="stock" min="0" required 
                                           value="<?php echo $product['stock']; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Product Image</label>
                            <?php if ($product['image']): ?>
                                <div class="mb-2">
                                    <img src="<?php echo UPLOAD_PATH . $product['image']; ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                         class="product-image" 
                                         style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px;">
                                    <br>
                                    <small class="text-muted">Current image</small>
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control" name="image" accept="image/*" id="productImage">
                            <small class="text-muted">Max size: 2MB, Allowed: JPG, PNG, GIF. Leave empty to keep current image.</small>
                            <div id="imagePreview" class="mt-2" style="display: none;">
                                <img id="previewImg" src="#" alt="Preview" style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px;">
                                <br>
                                <small class="text-success">New image preview</small>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Enter product description..."><?php echo htmlspecialchars($product['description']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Usage Instructions</label>
                            <textarea class="form-control" name="usage" rows="3" placeholder="Enter usage instructions..."><?php echo htmlspecialchars($product['usage']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="active" <?php echo $product['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $product['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Product
                            </button>
                            <a href="view.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const imageInput = document.getElementById('productImage');
    const imagePreview = document.getElementById('imagePreview');
    const previewImg = document.getElementById('previewImg');
    
    if (imageInput) {
        imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    imagePreview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            } else {
                imagePreview.style.display = 'none';
                previewImg.src = '#';
            }
        });
    }
});
</script>

<?php include '../footer.php'; ?>