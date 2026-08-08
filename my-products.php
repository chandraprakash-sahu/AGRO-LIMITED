<?php
require_once 'config.php';
requireLogin('my-products.php');

$user_info = getUserInfo();
$user_id = $user_info['id'];
$message = '';
$error = '';

define('SELLER_UPLOAD_DIR', __DIR__ . '/admin/products/products-img/');

// --- Toggle a listing between visible ("active") and hidden ("inactive") ---
// A real delete is intentionally avoided: orders in order_tbl reference
// product_tbl by id, so removing a row that's ever been ordered would fail
// (or silently orphan order history). Hiding the listing is safer and is
// also reversible if the seller changes their mind.
if (isset($_GET['toggle']) && isset($_GET['csrf']) && verifyCsrfToken($_GET['csrf'], 'toggle_csrf')) {
    $product_id = intval($_GET['toggle']);
    $stmt = $pdo->prepare("SELECT status FROM product_tbl WHERE id = ? AND user_id = ?");
    $stmt->execute([$product_id, $user_id]);
    $row = $stmt->fetch();
    if ($row) {
        $new_status = $row['status'] == 'active' ? 'inactive' : 'active';
        $upd = $pdo->prepare("UPDATE product_tbl SET status = ? WHERE id = ? AND user_id = ?");
        $upd->execute([$new_status, $product_id, $user_id]);
        $message = $new_status == 'active' ? "Listing is visible again." : "Listing has been hidden from the shop.";
    } else {
        $error = "Listing not found.";
    }
}

// --- Edit an existing listing ---
$editing_product = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM product_tbl WHERE id = ? AND user_id = ?");
    $stmt->execute([intval($_GET['edit']), $user_id]);
    $editing_product = $stmt->fetch();
    if (!$editing_product) {
        $error = "That listing doesn't belong to you or no longer exists.";
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && ($_POST['action'] ?? '') == 'update') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = "Your session expired, please try again.";
    } else {
        $product_id = intval($_POST['product_id']);

        // Confirm this product really belongs to the logged-in user before touching it
        $owns = $pdo->prepare("SELECT * FROM product_tbl WHERE id = ? AND user_id = ?");
        $owns->execute([$product_id, $user_id]);
        $existing = $owns->fetch();

        if (!$existing) {
            $error = "That listing doesn't belong to you or no longer exists.";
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

            $image_name = $existing['image'];
            if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                $max_size = 2 * 1024 * 1024;
                $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                $image_info = @getimagesize($_FILES['image']['tmp_name']);

                if ($_FILES['image']['size'] > $max_size) {
                    $errors[] = "Image size must be less than 2MB.";
                } elseif ($image_info === false || !in_array($ext, $allowed_ext)) {
                    $errors[] = "Only real JPG, PNG, GIF, or WEBP images are allowed.";
                } else {
                    if (!is_dir(SELLER_UPLOAD_DIR)) {
                        mkdir(SELLER_UPLOAD_DIR, 0755, true);
                    }
                    $new_image_name = uniqid('seller_', true) . '.' . $ext;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], SELLER_UPLOAD_DIR . $new_image_name)) {
                        // Remove the old image file so uploads don't pile up
                        if ($image_name && file_exists(SELLER_UPLOAD_DIR . $image_name)) {
                            @unlink(SELLER_UPLOAD_DIR . $image_name);
                        }
                        $image_name = $new_image_name;
                    } else {
                        $errors[] = "Failed to save the new image.";
                    }
                }
            }

            if (empty($errors)) {
                // Any edit sends the listing back to "pending" so an admin
                // reviews the updated details before they go live again.
                $upd = $pdo->prepare("UPDATE product_tbl SET
                    category_id = ?, name = ?, price = ?, stock = ?, description = ?, `usage` = ?, image = ?, is_approved = 'pending'
                    WHERE id = ? AND user_id = ?");
                $upd->execute([$category_id, $name, $price, $stock, $description, $usage, $image_name, $product_id, $user_id]);
                $message = "Listing updated and sent back for review.";
                $editing_product = null;
            } else {
                $error = implode("<br>", $errors);
            }
        }
    }
}

// --- Fetch all of this user's listings ---
$stmt = $pdo->prepare("
    SELECT p.*, c.category_name
    FROM product_tbl p
    LEFT JOIN category_tbl c ON p.category_id = c.id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$user_id]);
$my_products = $stmt->fetchAll();

$page_title = "My Listings";
include 'header.php';
$csrf_token = generateCsrfToken();
$toggle_csrf = generateCsrfToken('toggle_csrf');
?>

<style>
    .listing-card {
        background: white;
        border-radius: 14px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.06);
        overflow: hidden;
        margin-bottom: 20px;
        display: flex;
        flex-wrap: wrap;
    }
    .listing-thumb {
        width: 140px;
        height: 140px;
        object-fit: cover;
        flex-shrink: 0;
        background: #f8fafc;
    }
    .listing-body { padding: 16px 20px; flex: 1; min-width: 220px; }
    .listing-status {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .status-pending { background: #fff3cd; color: #856404; }
    .status-approved { background: #d4edda; color: #155724; }
    .status-rejected { background: #f8d7da; color: #721c24; }
    .status-hidden { background: #e2e3e5; color: #383d41; }
</style>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 reveal-fade">
        <h3 class="mb-0"><i class="fas fa-boxes me-2" style="color:#32CD32;"></i>My Listings</h3>
        <a href="sell-product.php" class="btn btn-success" style="border-radius: 25px;">
            <i class="fas fa-plus me-2"></i>List a New Product
        </a>
    </div>

    <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>

    <?php if ($editing_product): ?>
        <div class="listing-card reveal-fade" style="display:block; padding: 25px;">
            <h5 class="mb-3">Edit Listing: <?php echo htmlspecialchars($editing_product['name']); ?></h5>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="product_id" value="<?php echo $editing_product['id']; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="form-label">Product Name *</label>
                        <input type="text" class="form-control" name="name" required
                               value="<?php echo htmlspecialchars($editing_product['name']); ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Category *</label>
                        <select class="form-select" name="category_id" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"
                                    <?php echo ($editing_product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Price (₹) *</label>
                        <input type="number" class="form-control" name="price" step="0.01" min="0.01" required
                               value="<?php echo htmlspecialchars($editing_product['price']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Stock *</label>
                        <input type="number" class="form-control" name="stock" min="0" required
                               value="<?php echo htmlspecialchars($editing_product['stock']); ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Replace Image (optional)</label>
                    <input type="file" class="form-control" name="image" accept="image/*">
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($editing_product['description']); ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Usage Instructions</label>
                    <textarea class="form-control" name="usage" rows="3"><?php echo htmlspecialchars($editing_product['usage']); ?></textarea>
                </div>

                <div class="alert alert-warning py-2 small">
                    <i class="fas fa-info-circle me-1"></i> Saving changes sends this listing back to "pending" for a quick admin recheck.
                </div>

                <button type="submit" class="btn btn-success"><i class="fas fa-save me-2"></i>Save Changes</button>
                <a href="my-products.php" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    <?php endif; ?>

    <?php if (count($my_products) === 0): ?>
        <div class="text-center py-5 reveal-fade">
            <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
            <h5>You haven't listed any products yet</h5>
            <p class="text-muted">Start selling to reach every customer in the shop.</p>
            <a href="sell-product.php" class="btn btn-success">List Your First Product</a>
        </div>
    <?php else: ?>
        <?php foreach ($my_products as $p): ?>
            <div class="listing-card reveal-3d">
                <?php if ($p['image'] && file_exists('admin/products/products-img/' . $p['image'])): ?>
                    <img src="admin/products/products-img/<?php echo $p['image']; ?>" class="listing-thumb" alt="">
                <?php else: ?>
                    <div class="listing-thumb d-flex align-items-center justify-content-center">
                        <i class="fas fa-pills fa-2x text-muted"></i>
                    </div>
                <?php endif; ?>
                <div class="listing-body">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <h5 class="mb-1"><?php echo htmlspecialchars($p['name']); ?></h5>
                        <div>
                            <?php if ($p['status'] != 'active'): ?>
                                <span class="listing-status status-hidden">Hidden</span>
                            <?php elseif ($p['is_approved'] == 'approved'): ?>
                                <span class="listing-status status-approved">Live</span>
                            <?php elseif ($p['is_approved'] == 'rejected'): ?>
                                <span class="listing-status status-rejected">Rejected</span>
                            <?php else: ?>
                                <span class="listing-status status-pending">Pending Review</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <p class="text-muted mb-1"><?php echo htmlspecialchars($p['category_name'] ?? ''); ?></p>
                    <p class="mb-2">₹<?php echo number_format($p['price'], 2); ?> &middot; Stock: <?php echo (int)$p['stock']; ?></p>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="my-products.php?edit=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-success">
                            <i class="fas fa-edit me-1"></i>Edit
                        </a>
                        <a href="my-products.php?toggle=<?php echo $p['id']; ?>&csrf=<?php echo urlencode($toggle_csrf); ?>"
                           class="btn btn-sm btn-outline-secondary"
                           onclick="return confirm('<?php echo $p['status'] == 'active' ? 'Hide this listing from the shop?' : 'Make this listing visible again?'; ?>')">
                            <?php if ($p['status'] == 'active'): ?>
                                <i class="fas fa-eye-slash me-1"></i>Hide
                            <?php else: ?>
                                <i class="fas fa-eye me-1"></i>Unhide
                            <?php endif; ?>
                        </a>
                        <?php if ($p['is_approved'] == 'approved' && $p['status'] == 'active'): ?>
                            <a href="product-details.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye me-1"></i>View Live
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
