<?php
require_once '../config.php';
checkAuth();

$page_title = "Edit Category";

if (!isset($_GET['id'])) {
    header("Location: view.php");
    exit();
}

$id = intval($_GET['id']);

// Get category data
$stmt = $pdo->prepare("SELECT * FROM category_tbl WHERE id = ?");
$stmt->execute([$id]);
$category = $stmt->fetch();

if (!$category) {
    header("Location: view.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_name = sanitize($_POST['category_name']);
    $status = sanitize($_POST['status']);
    
    if (empty($category_name)) {
        $error = "Category name is required.";
    } else {
        // Check if category already exists (excluding current)
        $check = $pdo->prepare("SELECT id FROM category_tbl WHERE category_name = ? AND id != ?");
        $check->execute([$category_name, $id]);
        
        if ($check->fetch()) {
            $error = "Category name already exists.";
        } else {
            $stmt = $pdo->prepare("UPDATE category_tbl SET category_name = ?, status = ? WHERE id = ?");
            if ($stmt->execute([$category_name, $status, $id])) {
                $_SESSION['success'] = "Category updated successfully.";
                header("Location: view.php");
                exit();
            } else {
                $error = "Error updating category.";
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
                    <h5 class="mb-0">Edit Category</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Category Name *</label>
                            <input type="text" class="form-control" name="category_name" required 
                                   value="<?php echo htmlspecialchars($category['category_name']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="active" <?php echo $category['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $category['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Category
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