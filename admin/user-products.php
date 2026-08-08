<?php
require_once 'config.php';
checkAuth();

$page_title = "User Products Management";
include 'header.php';

$selected_user = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : 'all';
$message = '';
$error = '';

// --- Handle approval/rejection ---
if (isset($_GET['approve']) && isset($_GET['for_user'])) {
    $product_id = intval($_GET['approve']);
    $owner_id = intval($_GET['for_user']);

    $stmt = $pdo->prepare("UPDATE product_tbl SET is_approved = 'approved', status = 'active' WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$product_id, $owner_id])) {
        $message = "Product approved successfully!";
    } else {
        $error = "Failed to approve product.";
    }
}

if (isset($_GET['reject']) && isset($_GET['for_user'])) {
    $product_id = intval($_GET['reject']);
    $owner_id = intval($_GET['for_user']);

    $stmt = $pdo->prepare("UPDATE product_tbl SET is_approved = 'rejected' WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$product_id, $owner_id])) {
        $message = "Product rejected.";
    } else {
        $error = "Failed to reject product.";
    }
}

// --- All sellers (users who have submitted at least one product), with a
// breakdown of how many of their listings are pending/approved/rejected ---
$sellers = $pdo->query("
    SELECT u.id, u.name, u.email, u.phone,
           COUNT(p.id) AS product_count,
           SUM(CASE WHEN p.is_approved = 'pending' THEN 1 ELSE 0 END) AS pending_count,
           SUM(CASE WHEN p.is_approved = 'approved' THEN 1 ELSE 0 END) AS approved_count,
           SUM(CASE WHEN p.is_approved = 'rejected' THEN 1 ELSE 0 END) AS rejected_count
    FROM users_tbl u
    JOIN product_tbl p ON u.id = p.user_id
    WHERE p.user_id IS NOT NULL
    GROUP BY u.id
    ORDER BY pending_count DESC, u.name
")->fetchAll();

// --- Products for every seller, grouped by user_id, with everything an admin
// needs to make a decision (description, usage, submitted date, etc.) ---
$where = ["p.user_id IS NOT NULL"];
$params = [];
if ($selected_user > 0) {
    $where[] = "p.user_id = ?";
    $params[] = $selected_user;
}
if (in_array($status_filter, ['pending', 'approved', 'rejected'])) {
    $where[] = "p.is_approved = ?";
    $params[] = $status_filter;
}
$sql = "
    SELECT p.*, c.category_name
    FROM product_tbl p
    LEFT JOIN category_tbl c ON p.category_id = c.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY p.user_id, p.created_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$all_products = $stmt->fetchAll();

// Group products by the seller who submitted them, so each user gets their own card
$products_by_user = [];
foreach ($all_products as $product) {
    $products_by_user[$product['user_id']][] = $product;
}
?>

<style>
    .seller-sidebar-card {
        background: white;
        border-radius: 12px;
        padding: 14px;
        margin-bottom: 12px;
        cursor: pointer;
        transition: all 0.25s;
        border: 2px solid transparent;
        text-decoration: none;
        display: block;
        color: inherit;
    }
    .seller-sidebar-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        color: inherit;
    }
    .seller-sidebar-card.active {
        border-color: #28a745;
        background: #f8fff9;
    }
    .seller-avatar-sm {
        width: 42px;
        height: 42px;
        background: linear-gradient(135deg, #28a745, #1e7e34);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
        flex-shrink: 0;
    }

    /* One card per seller in the main panel */
    .seller-section-card {
        background: white;
        border-radius: 14px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.06);
        margin-bottom: 25px;
        overflow: hidden;
    }
    .seller-section-header {
        background: linear-gradient(135deg, #2e8b3d, #1e7e34);
        color: white;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        justify-content: space-between;
    }
    .seller-section-header .seller-avatar-lg {
        width: 46px;
        height: 46px;
        background: rgba(255,255,255,0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1.1rem;
    }
    .seller-badge-row .badge { font-size: 0.72rem; }

    .seller-products-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        gap: 16px;
        padding: 20px;
    }

    .admin-product-card {
        border: 1px solid #eef2f7;
        border-radius: 12px;
        overflow: hidden;
        transition: all 0.25s;
    }
    .admin-product-card:hover {
        box-shadow: 0 6px 18px rgba(0,0,0,0.08);
        transform: translateY(-3px);
    }
    .admin-product-thumb {
        width: 100%;
        height: 140px;
        object-fit: cover;
        background: #f8fafc;
    }
    .admin-product-body { padding: 12px 14px; }
    .product-status {
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .status-pending { background: #fff3cd; color: #856404; }
    .status-approved { background: #d4edda; color: #155724; }
    .status-rejected { background: #f8d7da; color: #721c24; }

    .detail-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f1f3f5; font-size: 0.9rem; }
    .detail-row:last-child { border-bottom: none; }
    .detail-row .label { color: #8899aa; font-weight: 600; }
</style>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h4 class="mb-0"><i class="fas fa-users me-2 text-success"></i>User Products Management</h4>

        <form method="GET" class="d-flex gap-2">
            <?php if ($selected_user): ?><input type="hidden" name="user_id" value="<?php echo $selected_user; ?>"><?php endif; ?>
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Statuses</option>
                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending Only</option>
                <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved Only</option>
                <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected Only</option>
            </select>
        </form>
    </div>

    <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="row">
        <!-- Sellers List - Left Column -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="fas fa-users me-2"></i>Sellers</h6>
                    <?php if ($selected_user): ?>
                        <a href="?status=<?php echo $status_filter; ?>" class="text-white small">Show All</a>
                    <?php endif; ?>
                </div>
                <div class="card-body p-2">
                    <?php if (count($sellers) > 0): ?>
                        <?php foreach ($sellers as $seller): ?>
                            <a href="?user_id=<?php echo $seller['id']; ?>&status=<?php echo $status_filter; ?>"
                               class="seller-sidebar-card <?php echo ($selected_user == $seller['id']) ? 'active' : ''; ?>">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="seller-avatar-sm"><?php echo strtoupper(substr($seller['name'], 0, 1)); ?></div>
                                    <div style="min-width:0;">
                                        <div class="fw-semibold text-truncate"><?php echo htmlspecialchars($seller['name']); ?></div>
                                        <div class="small text-muted text-truncate"><?php echo htmlspecialchars($seller['email']); ?></div>
                                        <div class="small">
                                            <?php if ($seller['pending_count'] > 0): ?>
                                                <span class="badge bg-warning text-dark"><?php echo $seller['pending_count']; ?> pending</span>
                                            <?php endif; ?>
                                            <span class="text-muted"><?php echo $seller['product_count']; ?> total</span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-users fa-2x text-muted mb-2"></i>
                            <p class="mb-0">No users have added products yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Products - Right Column: one card per seller -->
        <div class="col-lg-9">
            <?php if (empty($products_by_user)): ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                        <h5>No products match this filter</h5>
                        <p class="text-muted">Try a different status filter, or select another seller.</p>
                    </div>
                </div>
            <?php endif; ?>

            <?php foreach ($sellers as $seller):
                if ($selected_user > 0 && $selected_user != $seller['id']) continue;
                if (empty($products_by_user[$seller['id']])) continue;
                $seller_products = $products_by_user[$seller['id']];
            ?>
            <div class="seller-section-card">
                <div class="seller-section-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="seller-avatar-lg"><?php echo strtoupper(substr($seller['name'], 0, 1)); ?></div>
                        <div>
                            <div class="fw-bold"><?php echo htmlspecialchars($seller['name']); ?></div>
                            <div class="small" style="opacity:0.9;">
                                <?php echo htmlspecialchars($seller['email']); ?>
                                <?php if (!empty($seller['phone'])): ?> &middot; <?php echo htmlspecialchars($seller['phone']); ?><?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="seller-badge-row">
                        <span class="badge bg-light text-dark"><?php echo count($seller_products); ?> shown</span>
                        <?php if ($seller['pending_count'] > 0): ?>
                            <span class="badge bg-warning text-dark"><?php echo $seller['pending_count']; ?> pending</span>
                        <?php endif; ?>
                        <span class="badge bg-success"><?php echo $seller['approved_count']; ?> approved</span>
                        <?php if ($seller['rejected_count'] > 0): ?>
                            <span class="badge bg-danger"><?php echo $seller['rejected_count']; ?> rejected</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="seller-products-grid">
                    <?php foreach ($seller_products as $product): ?>
                    <div class="admin-product-card">
                        <?php if ($product['image'] && file_exists('products/products-img/' . $product['image'])): ?>
                            <img src="products/products-img/<?php echo $product['image']; ?>" class="admin-product-thumb" alt="">
                        <?php else: ?>
                            <div class="admin-product-thumb d-flex align-items-center justify-content-center">
                                <i class="fas fa-pills fa-2x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        <div class="admin-product-body">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <strong class="text-truncate" title="<?php echo htmlspecialchars($product['name']); ?>"><?php echo htmlspecialchars($product['name']); ?></strong>
                                <span class="product-status status-<?php echo $product['is_approved']; ?>"><?php echo ucfirst($product['is_approved']); ?></span>
                            </div>
                            <div class="text-muted small mb-1"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></div>
                            <div class="mb-2">₹<?php echo number_format($product['price'], 2); ?> &middot; Stock: <?php echo (int)$product['stock']; ?></div>

                            <button type="button" class="btn btn-sm btn-outline-primary w-100 mb-2"
                                    data-bs-toggle="modal" data-bs-target="#productModal<?php echo $product['id']; ?>">
                                <i class="fas fa-eye me-1"></i>View Full Details
                            </button>

                            <?php if ($product['is_approved'] == 'pending'): ?>
                                <div class="d-flex gap-2">
                                    <a href="?approve=<?php echo $product['id']; ?>&for_user=<?php echo $seller['id']; ?>&user_id=<?php echo $selected_user; ?>&status=<?php echo $status_filter; ?>"
                                       class="btn btn-sm btn-success flex-fill" onclick="return confirm('Approve this product?')">
                                        <i class="fas fa-check"></i> Approve
                                    </a>
                                    <a href="?reject=<?php echo $product['id']; ?>&for_user=<?php echo $seller['id']; ?>&user_id=<?php echo $selected_user; ?>&status=<?php echo $status_filter; ?>"
                                       class="btn btn-sm btn-danger flex-fill" onclick="return confirm('Reject this product?')">
                                        <i class="fas fa-times"></i> Reject
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Full detail modal for this product -->
                    <div class="modal fade" id="productModal<?php echo $product['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-5 mb-3">
                                            <?php if ($product['image'] && file_exists('products/products-img/' . $product['image'])): ?>
                                                <img src="products/products-img/<?php echo $product['image']; ?>" class="img-fluid rounded" alt="">
                                            <?php else: ?>
                                                <div class="bg-light d-flex align-items-center justify-content-center rounded" style="height:220px;">
                                                    <i class="fas fa-pills fa-3x text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-7">
                                            <div class="detail-row"><span class="label">Product ID</span><span>#<?php echo $product['id']; ?></span></div>
                                            <div class="detail-row"><span class="label">Category</span><span><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></span></div>
                                            <div class="detail-row"><span class="label">Price</span><span>₹<?php echo number_format($product['price'], 2); ?></span></div>
                                            <div class="detail-row"><span class="label">Stock</span><span><?php echo (int)$product['stock']; ?> units</span></div>
                                            <div class="detail-row"><span class="label">Visibility</span><span><?php echo ucfirst($product['status']); ?></span></div>
                                            <div class="detail-row"><span class="label">Approval Status</span>
                                                <span class="product-status status-<?php echo $product['is_approved']; ?>"><?php echo ucfirst($product['is_approved']); ?></span>
                                            </div>
                                            <div class="detail-row"><span class="label">Submitted</span><span><?php echo date('d M Y, h:i A', strtotime($product['created_at'])); ?></span></div>
                                            <div class="detail-row"><span class="label">Seller</span><span><?php echo htmlspecialchars($seller['name']); ?></span></div>
                                            <div class="detail-row"><span class="label">Seller Contact</span><span><?php echo htmlspecialchars($seller['email']); ?><?php echo !empty($seller['phone']) ? ' / ' . htmlspecialchars($seller['phone']) : ''; ?></span></div>
                                        </div>
                                    </div>
                                    <hr>
                                    <h6>Description</h6>
                                    <p class="text-muted"><?php echo $product['description'] ? nl2br(htmlspecialchars($product['description'])) : '<em>No description provided.</em>'; ?></p>
                                    <h6>Usage Instructions</h6>
                                    <p class="text-muted"><?php echo $product['usage'] ? nl2br(htmlspecialchars($product['usage'])) : '<em>No usage instructions provided.</em>'; ?></p>
                                </div>
                                <?php if ($product['is_approved'] == 'pending'): ?>
                                <div class="modal-footer">
                                    <a href="?approve=<?php echo $product['id']; ?>&for_user=<?php echo $seller['id']; ?>&user_id=<?php echo $selected_user; ?>&status=<?php echo $status_filter; ?>"
                                       class="btn btn-success" onclick="return confirm('Approve this product?')">
                                        <i class="fas fa-check me-1"></i>Approve
                                    </a>
                                    <a href="?reject=<?php echo $product['id']; ?>&for_user=<?php echo $seller['id']; ?>&user_id=<?php echo $selected_user; ?>&status=<?php echo $status_filter; ?>"
                                       class="btn btn-danger" onclick="return confirm('Reject this product?')">
                                        <i class="fas fa-times me-1"></i>Reject
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
