<?php
// All redirect-affecting logic runs before header.php prints any HTML -
// this is what actually makes the "please log in" redirect below work.
require_once 'config.php';

if (!isUserLoggedIn()) {
    header("Location: login.php?redirect=profile.php");
    exit();
}

$user_info = getUserInfo();
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);

    if (empty($name)) {
        $error = "Name is required.";
    } else {
        $stmt = $pdo->prepare("UPDATE users_tbl SET name = ?, phone = ?, address = ? WHERE id = ?");
        if ($stmt->execute([$name, $phone, $address, $_SESSION['user_id']])) {
            $_SESSION['user_name'] = $name;
            $_SESSION['user_phone'] = $phone;
            // Redirect after a successful save so refreshing the page never
            // re-submits the form, and so the updated info is re-read fresh.
            header("Location: profile.php?updated=1");
            exit();
        } else {
            $error = "Failed to update profile. Please try again.";
        }
    }
}
if (isset($_GET['updated'])) {
    $success = true;
}

// Always read the freshest copy of the user's record (address, avatar, join date, etc.)
$user_stmt = $pdo->prepare("SELECT * FROM users_tbl WHERE id = ?");
$user_stmt->execute([$_SESSION['user_id']]);
$user_row = $user_stmt->fetch();

// Get user orders. Email is the primary match key now (see
// add_email_to_order_tbl.sql) because it's the one thing tied to the actual
// account - phone numbers get changed, and two people can share a name.
// Orders placed before that migration have email = NULL, so those still
// fall back to the old name/phone match just for those older rows.
try {
    $orders_stmt = $pdo->prepare("
        SELECT o.*, p.name as product_name, p.price 
        FROM order_tbl o 
        LEFT JOIN product_tbl p ON o.product_id = p.id 
        WHERE (o.email IS NOT NULL AND o.email = ?)
           OR (o.email IS NULL AND (o.customer_name = ? OR o.phone = ?))
        ORDER BY o.created_at DESC
    ");
    $orders_stmt->execute([$user_info['email'], $user_info['name'], $user_info['phone']]);
    $user_orders = $orders_stmt->fetchAll();
} catch (PDOException $e) {
    // The email column hasn't been added yet (add_email_to_order_tbl.sql
    // hasn't been run against this database) - fall back so the page still
    // works rather than showing a fatal error.
    $orders_stmt = $pdo->prepare("
        SELECT o.*, p.name as product_name, p.price 
        FROM order_tbl o 
        LEFT JOIN product_tbl p ON o.product_id = p.id 
        WHERE o.customer_name = ? OR o.phone = ?
        ORDER BY o.created_at DESC
    ");
    $orders_stmt->execute([$user_info['name'], $user_info['phone']]);
    $user_orders = $orders_stmt->fetchAll();
}

// Quick seller snapshot for the sidebar
$seller_stmt = $pdo->prepare("
    SELECT COUNT(*) AS total,
           SUM(CASE WHEN is_approved = 'pending' THEN 1 ELSE 0 END) AS pending,
           SUM(CASE WHEN is_approved = 'approved' AND status = 'active' THEN 1 ELSE 0 END) AS live
    FROM product_tbl WHERE user_id = ?
");
$seller_stmt->execute([$_SESSION['user_id']]);
$seller_stats = $seller_stmt->fetch();

$page_title = "My Profile";
include 'header.php';
?>

<style>
    .profile-hero {
        background: linear-gradient(135deg, #2fa84f 0%, #1e7a37 100%);
        border-radius: 20px;
        color: white;
        padding: 35px 30px;
        display: flex;
        align-items: center;
        gap: 22px;
        flex-wrap: wrap;
        margin-bottom: 25px;
        box-shadow: 0 15px 40px rgba(20,92,41,0.18);
    }
    .profile-hero-avatar {
        width: 84px;
        height: 84px;
        border-radius: 50%;
        background: rgba(255,255,255,0.18);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        font-weight: 700;
        flex-shrink: 0;
        overflow: hidden;
        border: 3px solid rgba(255,255,255,0.4);
    }
    .profile-hero-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .profile-hero h2 { font-weight: 700; margin-bottom: 2px; }
    .profile-hero .meta { opacity: 0.9; font-size: 0.92rem; }
    .profile-hero .meta i { width: 18px; }

    .profile-nav-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.06);
        overflow: hidden;
        margin-bottom: 20px;
    }
    .profile-nav-card .list-group-item {
        border: none;
        border-bottom: 1px solid #f1f3f5;
        padding: 13px 18px;
        font-weight: 500;
        transition: background 0.2s;
    }
    .profile-nav-card .list-group-item:last-child { border-bottom: none; }
    .profile-nav-card .list-group-item.active {
        background: #eafbea;
        color: #1e7a37;
        font-weight: 700;
    }
    .profile-nav-card .list-group-item:hover { background: #f8fafc; }

    .seller-snapshot {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.06);
        padding: 18px 20px;
        margin-bottom: 20px;
    }
    .seller-snapshot .num { font-size: 1.4rem; font-weight: 800; color: #1e7a37; }
    .seller-snapshot .lbl { font-size: 0.75rem; color: #8899aa; text-transform: uppercase; font-weight: 600; }

    .info-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.06);
        border: none;
        margin-bottom: 25px;
        overflow: hidden;
    }
    .info-card .card-header {
        background: white;
        border-bottom: 1px solid #f1f3f5;
        padding: 18px 22px;
        font-weight: 700;
    }
    .info-card .card-body { padding: 22px; }
    .info-card .form-control {
        border-radius: 10px;
        border: 2px solid #eef2f7;
        padding: 10px 14px;
    }
    .info-card .form-control:focus {
        border-color: #32CD32;
        box-shadow: 0 0 0 3px rgba(50,205,50,0.1);
    }

    .badge-order { padding: 5px 12px; border-radius: 20px; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; }
    .badge-order.pending { background: #fff3cd; color: #856404; }
    .badge-order.confirmed { background: #cfe2ff; color: #084298; }
    .badge-order.shipped { background: #d1ecf1; color: #0c5460; }
    .badge-order.delivered { background: #d4edda; color: #155724; }
    .badge-order.cancelled { background: #f8d7da; color: #721c24; }
</style>

<section class="py-4">
    <div class="container">

        <div class="profile-hero reveal-fade">
            <div class="profile-hero-avatar">
                <?php if (!empty($user_row['google_avatar'])): ?>
                    <img src="<?php echo htmlspecialchars($user_row['google_avatar']); ?>" alt="">
                <?php else: ?>
                    <?php echo strtoupper(substr($user_info['name'], 0, 1)); ?>
                <?php endif; ?>
            </div>
            <div>
                <h2><?php echo htmlspecialchars($user_info['name']); ?></h2>
                <div class="meta"><i class="fas fa-envelope me-1"></i> <?php echo htmlspecialchars($user_info['email']); ?></div>
                <?php if (!empty($user_info['phone'])): ?>
                    <div class="meta"><i class="fas fa-phone me-1"></i> <?php echo htmlspecialchars($user_info['phone']); ?></div>
                <?php endif; ?>
                <?php if (!empty($user_row['created_at'])): ?>
                    <div class="meta"><i class="fas fa-calendar me-1"></i> Member since <?php echo date('F Y', strtotime($user_row['created_at'])); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-4">
                <div class="profile-nav-card reveal-3d">
                    <div class="list-group list-group-flush">
                        <a href="profile.php" class="list-group-item list-group-item-action active">
                            <i class="fas fa-user me-2"></i>My Profile
                        </a>
                        <a href="#orders" class="list-group-item list-group-item-action">
                            <i class="fas fa-shopping-bag me-2"></i>My Orders
                            <?php if (count($user_orders) > 0): ?>
                                <span class="badge bg-success float-end"><?php echo count($user_orders); ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="sell-product.php" class="list-group-item list-group-item-action">
                            <i class="fas fa-store me-2"></i>Sell a Product
                        </a>
                        <a href="my-products.php" class="list-group-item list-group-item-action">
                            <i class="fas fa-boxes me-2"></i>My Listings
                        </a>
                        <a href="logout.php" class="list-group-item list-group-item-action text-danger">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </div>
                </div>

                <?php if ($seller_stats && $seller_stats['total'] > 0): ?>
                <div class="seller-snapshot reveal-3d">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong><i class="fas fa-store me-1" style="color:#32CD32;"></i>Selling Snapshot</strong>
                        <a href="my-products.php" class="small">Manage &rarr;</a>
                    </div>
                    <div class="d-flex text-center">
                        <div class="flex-fill">
                            <div class="num"><?php echo (int)$seller_stats['total']; ?></div>
                            <div class="lbl">Listings</div>
                        </div>
                        <div class="flex-fill">
                            <div class="num"><?php echo (int)$seller_stats['live']; ?></div>
                            <div class="lbl">Live</div>
                        </div>
                        <div class="flex-fill">
                            <div class="num"><?php echo (int)$seller_stats['pending']; ?></div>
                            <div class="lbl">Pending</div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="seller-snapshot reveal-3d text-center">
                    <i class="fas fa-store text-muted mb-2" style="font-size:1.5rem;"></i>
                    <p class="small text-muted mb-2">You haven't listed any products yet.</p>
                    <a href="sell-product.php" class="btn btn-sm btn-success">Start Selling</a>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-8">
                <!-- Profile Form -->
                <div class="info-card reveal-fade">
                    <div class="card-header">Profile Information</div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <div class="alert alert-success">Profile updated successfully!</div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control" name="name" 
                                               value="<?php echo htmlspecialchars($user_info['name']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($user_info['email']); ?>" disabled>
                                        <small class="text-muted">Email cannot be changed</small>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" name="phone" 
                                       value="<?php echo htmlspecialchars($user_info['phone']); ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea class="form-control" name="address" rows="3"><?php echo htmlspecialchars($user_row['address'] ?? ''); ?></textarea>
                                <small class="text-muted">Used to pre-fill delivery address when you place an order.</small>
                            </div>

                            <button type="submit" class="btn btn-success"><i class="fas fa-save me-1"></i>Update Profile</button>
                        </form>
                    </div>
                </div>

                <!-- Orders Section -->
                <div class="info-card reveal-fade" id="orders">
                    <div class="card-header">My Orders</div>
                    <div class="card-body">
                        <?php if (count($user_orders) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Order</th>
                                            <th>Product</th>
                                            <th>Qty</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($user_orders as $order): ?>
                                        <tr>
                                            <td>#<?php echo $order['id']; ?></td>
                                            <td><?php echo htmlspecialchars($order['product_name'] ?? 'General Enquiry'); ?></td>
                                            <td><?php echo (int)$order['quantity']; ?></td>
                                            <td>₹<?php echo number_format($order['total_amount'] ?? (($order['price'] ?? 0) * $order['quantity']), 2); ?></td>
                                            <td>
                                                <span class="badge-order <?php echo strtolower($order['status']); ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                                <h5>No Orders Yet</h5>
                                <p class="text-muted">You haven't placed any orders yet.</p>
                                <a href="products.php" class="btn btn-success">Start Shopping</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
