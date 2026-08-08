<?php
require_once '../config.php';
checkAuth();

$page_title = "Add Category";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_name = sanitize($_POST['category_name']);
    $status = sanitize($_POST['status']);
    
    // Validation
    if (empty($category_name)) {
        $error = "Category name is required.";
    } else {
        // Check if category already exists
        $check = $pdo->prepare("SELECT id FROM category_tbl WHERE category_name = ?");
        $check->execute([$category_name]);
        
        if ($check->fetch()) {
            $error = "Category name already exists.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO category_tbl (category_name, status) VALUES (?, ?)");
            if ($stmt->execute([$category_name, $status])) {
                $_SESSION['success'] = "Category added successfully.";
                header("Location: view.php");
                exit();
            } else {
                $error = "Error adding category.";
            }
        }
    }
}

include '../header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-6 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Add New Category</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Category Name *</label>
                            <input type="text" class="form-control" name="category_name" required 
                                   value="<?php echo $_POST['category_name'] ?? ''; ?>">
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
                                <i class="fas fa-save me-2"></i>Save Category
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