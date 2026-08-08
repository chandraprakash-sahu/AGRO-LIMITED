<?php
require_once '../config.php';
checkAuth();

$page_title = "Orders";

// ----------------------------------------------------
// HANDLE STATUS UPDATE (before any HTML output)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $status = sanitize($_POST['status']);

    $stmt = $pdo->prepare("UPDATE order_tbl SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $order_id])) {
        $_SESSION['success'] = "Order status updated successfully.";
    } else {
        $_SESSION['error'] = "Error updating order status.";
    }
    header("Location: view.php");
    exit();
}

// Fetch orders with product info
$orders = $pdo->query("
    SELECT o.*, p.name AS product_name, p.price 
    FROM order_tbl o 
    LEFT JOIN product_tbl p ON o.product_id = p.id 
    ORDER BY o.created_at DESC
")->fetchAll();

include '../header.php';
?>

<div class="container-fluid py-4">

    <h4 class="mb-4">Orders Management</h4>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <?php if (count($orders) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Address</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Update</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($orders as $o): ?>
                                <tr>
                                    <td>#<?= $o['id']; ?></td>
                                    <td><?= htmlspecialchars($o['customer_name']); ?></td>
                                    <td><?= htmlspecialchars($o['product_name']); ?></td>
                                    <td><?= $o['quantity']; ?></td>
                                    <td>₹<?= number_format($o['price'] * $o['quantity'], 2); ?></td>
                                    <td><?= htmlspecialchars($o['phone']); ?></td>
                                    <td><?= htmlspecialchars($o['email'] ?? ''); ?></td>
                                    <td><?= htmlspecialchars($o['address']); ?></td>

                                    <td>
                                        <span class="badge badge-<?= strtolower($o['status']); ?>">
                                            <?= ucfirst($o['status']); ?>
                                        </span>
                                    </td>

                                    <td><?= date('M j, Y g:i A', strtotime($o['created_at'])); ?></td>

                                    <td>
                                        <button 
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#statusModal"
                                            data-id="<?= $o['id']; ?>"
                                            data-status="<?= $o['status']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>

            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                    <p>No orders found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- SINGLE GLOBAL MODAL (NO LAG, NO DUPLICATES) -->
<!-- ======================================================== -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Update Order Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="order_id" id="modal_order_id">

                    <div class="mb-3">
                        <label class="form-label">Select Status</label>
                        <select class="form-select" name="status" id="modal_status" required>
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="shipped">Shipped</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                </div>
            </form>

        </div>
    </div>
</div>

<script>
// Load order info into modal
document.addEventListener("click", function(e) {
    let btn = e.target.closest("[data-bs-target='#statusModal']");
    if (!btn) return;

    let orderId = btn.dataset.id;
    let status = btn.dataset.status;

    document.getElementById("modal_order_id").value = orderId;
    document.getElementById("modal_status").value = status;
});
</script>

<?php include '../footer.php'; ?>
