<?php
require_once 'config.php';
checkAuth();

$page_title = "Admin Dashboard";

// Get counts for dashboard
$products_count = $pdo->query("SELECT COUNT(*) FROM product_tbl")->fetchColumn();
$categories_count = $pdo->query("SELECT COUNT(*) FROM category_tbl")->fetchColumn();
$orders_count = $pdo->query("SELECT COUNT(*) FROM order_tbl")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM order_tbl WHERE status = 'pending'")->fetchColumn();
$delivered_orders = $pdo->query("SELECT COUNT(*) FROM order_tbl WHERE status = 'delivered'")->fetchColumn();
$cancelled_orders = $pdo->query("SELECT COUNT(*) FROM order_tbl WHERE status = 'cancelled'")->fetchColumn();
$users_count = $pdo->query("SELECT COUNT(*) FROM users_tbl")->fetchColumn();
$contacts_count = $pdo->query("SELECT COUNT(*) FROM contact_tbl")->fetchColumn();
$unread_contacts = $pdo->query("SELECT COUNT(*) FROM contact_tbl WHERE status = 'unread'")->fetchColumn();
$low_stock = $pdo->query("SELECT COUNT(*) FROM product_tbl WHERE stock < 10 AND status = 'active'")->fetchColumn();
$pending_approval = $pdo->query("SELECT COUNT(*) FROM product_tbl WHERE is_approved = 'pending' AND user_id IS NOT NULL")->fetchColumn();

// Get monthly orders for chart
$monthly_orders = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%M') as month, COUNT(*) as total 
    FROM order_tbl 
    WHERE YEAR(created_at) = YEAR(CURDATE())
    GROUP BY MONTH(created_at)
    ORDER BY MONTH(created_at)
")->fetchAll();

// Get recent orders
$recent_orders = $pdo->query("
    SELECT o.*, p.name as product_name 
    FROM order_tbl o 
    LEFT JOIN product_tbl p ON o.product_id = p.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
")->fetchAll();

// Get recent contacts
$recent_contacts = $pdo->query("
    SELECT * FROM contact_tbl 
    ORDER BY created_at DESC 
    LIMIT 5
")->fetchAll();

// Get top selling products
$top_products = $pdo->query("
    SELECT p.name, SUM(o.quantity) as total_sold 
    FROM order_tbl o 
    JOIN product_tbl p ON o.product_id = p.id 
    WHERE o.status = 'delivered'
    GROUP BY o.product_id 
    ORDER BY total_sold DESC 
    LIMIT 5
")->fetchAll();

include 'header.php';
?>

<style>
    /* Dashboard Styles */
    .stat-card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        transition: all 0.3s ease;
        height: 100%;
        position: relative;
        overflow: hidden;
        margin-bottom: 20px;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    }
    
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #28a745, #1e7e34);
    }
    
    .stat-icon {
        width: 55px;
        height: 55px;
        background: rgba(40,167,69,0.1);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 15px;
    }
    
    .stat-icon i {
        font-size: 24px;
        color: #28a745;
    }
    
    .stat-info h3 {
        font-size: 28px;
        font-weight: 700;
        margin: 0;
        color: #333;
    }
    
    .stat-info p {
        margin: 5px 0 0;
        color: #666;
        font-size: 14px;
    }
    
    .stat-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 20px;
    }
    
    .badge-warning {
        background: #ffc107;
        color: #856404;
    }
    
    .badge-danger {
        background: #dc3545;
        color: white;
    }
    
    .badge-info {
        background: #17a2b8;
        color: white;
    }
    
    /* Welcome Section */
    .welcome-section {
        background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
        border-radius: 15px;
        padding: 30px;
        color: white;
        margin-bottom: 30px;
    }
    
    /* Chart Container */
    .chart-container {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        margin-bottom: 30px;
    }
    
    .chart-title {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 20px;
        color: #333;
        border-left: 4px solid #28a745;
        padding-left: 12px;
    }
    
    /* Table Container */
    .table-container {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        margin-bottom: 30px;
    }
    
    .table-title {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 20px;
        color: #333;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
    }
    
    .badge-pending { background: #ffc107; color: #856404; padding: 4px 10px; border-radius: 20px; font-size: 12px; }
    .badge-confirmed { background: #17a2b8; color: white; padding: 4px 10px; border-radius: 20px; font-size: 12px; }
    .badge-shipped { background: #28a745; color: white; padding: 4px 10px; border-radius: 20px; font-size: 12px; }
    .badge-delivered { background: #28a745; color: white; padding: 4px 10px; border-radius: 20px; font-size: 12px; }
    .badge-cancelled { background: #dc3545; color: white; padding: 4px 10px; border-radius: 20px; font-size: 12px; }
    
    /* 2-Column Layout for Mobile */
    .stats-row {
        display: flex;
        flex-wrap: wrap;
        margin: 0 -10px;
    }
    
    .stats-row .col {
        flex: 0 0 50%;
        max-width: 50%;
        padding: 0 10px;
    }
    
    /* Responsive */
    @media (max-width: 992px) {
        .stats-row .col-lg-3 {
            flex: 0 0 50%;
            max-width: 50%;
        }
    }
    
    @media (max-width: 768px) {
        .stat-card {
            margin-bottom: 15px;
            padding: 15px;
        }
        
        .stat-icon {
            width: 45px;
            height: 45px;
        }
        
        .stat-icon i {
            font-size: 20px;
        }
        
        .stat-info h3 {
            font-size: 20px;
        }
        
        .stat-info p {
            font-size: 12px;
        }
        
        .welcome-section {
            text-align: center;
            padding: 20px;
        }
        
        .welcome-section h2 {
            font-size: 1.3rem;
        }
        
        .table-title {
            flex-direction: column;
            gap: 10px;
        }
        
        .chart-container, .table-container {
            padding: 15px;
        }
        
        .chart-title {
            font-size: 16px;
        }
    }
    
    @media (max-width: 576px) {
        .stat-card {
            padding: 12px;
        }
        
        .stat-icon {
            width: 40px;
            height: 40px;
        }
        
        .stat-icon i {
            font-size: 18px;
        }
        
        .stat-info h3 {
            font-size: 18px;
        }
        
        .stat-badge {
            font-size: 9px;
            padding: 2px 6px;
        }
    }
</style>

<div class="container-fluid py-4">
    <!-- Welcome Section -->
    <div class="welcome-section">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2>Welcome back, <?php echo $_SESSION['admin_username']; ?>!</h2>
                <p>Here's what's happening with your store today.</p>
            </div>
            <div class="col-md-4 text-md-end">
                <i class="fas fa-calendar-alt me-2"></i> <?php echo date('l, F j, Y'); ?>
                <br>
                <i class="fas fa-clock me-2"></i> <?php echo date('h:i A'); ?>
            </div>
        </div>
    </div>

    <!-- Statistics Cards - 2 Columns on Mobile -->
    <div class="row">
        <!-- Row 1 -->
        <div class="col-xl-3 col-md-6 col-sm-6 col-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-pills"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $products_count; ?></h3>
                    <p>Total Products</p>
                </div>
                <?php if ($low_stock > 0): ?>
                    <div class="stat-badge badge-danger">
                        <i class="fas fa-exclamation-triangle me-1"></i> <?php echo $low_stock; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 col-sm-6 col-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-tags"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $categories_count; ?></h3>
                    <p>Categories</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 col-sm-6 col-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $orders_count; ?></h3>
                    <p>Total Orders</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 col-sm-6 col-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $pending_orders; ?></h3>
                    <p>Pending Orders</p>
                </div>
                <?php if ($pending_orders > 0): ?>
                    <div class="stat-badge badge-warning">
                        <i class="fas fa-arrow-up me-1"></i>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Row 2 -->
        <div class="col-xl-3 col-md-6 col-sm-6 col-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $delivered_orders; ?></h3>
                    <p>Delivered</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 col-sm-6 col-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $cancelled_orders; ?></h3>
                    <p>Cancelled</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 col-sm-6 col-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $users_count; ?></h3>
                    <p>Users</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 col-sm-6 col-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $contacts_count; ?></h3>
                    <p>Messages</p>
                </div>
                <?php if ($unread_contacts > 0): ?>
                    <div class="stat-badge badge-info">
                        <i class="fas fa-envelope me-1"></i> <?php echo $unread_contacts; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Charts and Top Products Row -->
    <div class="row">
        <!-- Monthly Orders Chart -->
        <div class="col-lg-7 mb-4">
            <div class="chart-container">
                <div class="chart-title">
                    <i class="fas fa-chart-line me-2 text-success"></i>
                    Monthly Orders (<?php echo date('Y'); ?>)
                </div>
                <canvas id="ordersChart" style="height: 300px; width: 100%;"></canvas>
            </div>
        </div>
        
        <!-- Top Selling Products -->
        <div class="col-lg-5 mb-4">
            <div class="table-container">
                <div class="table-title">
                    <span><i class="fas fa-trophy me-2 text-warning"></i> Top Selling</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr><th>Product</th><th>Sold</th></tr>
                        </thead>
                        <tbody>
                            <?php if (count($top_products) > 0): ?>
                                <?php foreach ($top_products as $product): ?>
                                <tr><td><?php echo htmlspecialchars(substr($product['name'], 0, 20)); ?><?php echo strlen($product['name']) > 20 ? '...' : ''; ?></td><td><span class="badge bg-success"><?php echo $product['total_sold']; ?></span></td></tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="2" class="text-center">No data</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders and Messages Row -->
    <div class="row">
        <!-- Recent Orders -->
        <div class="col-lg-7 mb-4">
            <div class="table-container">
                <div class="table-title">
                    <span><i class="fas fa-shopping-cart me-2 text-primary"></i> Recent Orders</span>
                    <a href="orders/view.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr><th>ID</th><th>Customer</th><th>Product</th><th>Status</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php if (count($recent_orders) > 0): ?>
                                <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo htmlspecialchars(substr($order['customer_name'], 0, 12)); ?></td>
                                    <td><?php echo htmlspecialchars(substr($order['product_name'] ?? 'N/A', 0, 15)); ?></td>
                                    <td><span class="badge-<?php echo $order['status']; ?>"><?php echo ucfirst(substr($order['status'], 0, 5)); ?></span></td>
                                    <td><?php echo date('M j', strtotime($order['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center">No orders found</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Recent Contact Messages -->
        <div class="col-lg-5 mb-4">
            <div class="table-container">
                <div class="table-title">
                    <span><i class="fas fa-envelope me-2 text-info"></i> Recent Messages</span>
                    <a href="contacts/view.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Name</th><th>Subject</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php if (count($recent_contacts) > 0): ?>
                                <?php foreach ($recent_contacts as $contact): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(substr($contact['username'], 0, 12)); ?></td>
                                    <td><?php echo substr(htmlspecialchars($contact['topic']), 0, 12); ?></td>
                                    <td><span class="badge <?php echo $contact['status'] == 'unread' ? 'bg-warning' : 'bg-success'; ?>" style="color: white;"><?php echo ucfirst(substr($contact['status'], 0, 4)); ?></span></td>
                                    <td><?php echo date('M j', strtotime($contact['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center">No messages</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Monthly Orders Chart
const ctx = document.getElementById('ordersChart').getContext('2d');
const ordersChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        datasets: [{
            label: 'Orders',
            data: [
                <?php
                $monthly_data = array_fill(0, 12, 0);
                foreach ($monthly_orders as $order) {
                    $month_index = date('n', strtotime($order['month']));
                    $monthly_data[$month_index - 1] = $order['total'];
                }
                echo implode(',', $monthly_data);
                ?>
            ],
            borderColor: '#28a745',
            backgroundColor: 'rgba(40,167,69,0.1)',
            borderWidth: 3,
            tension: 0.4,
            fill: true,
            pointBackgroundColor: '#28a745',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#fff',
                titleColor: '#333',
                bodyColor: '#666',
                borderColor: '#28a745',
                borderWidth: 1,
                callbacks: { label: function(context) { return 'Orders: ' + context.raw; } }
            }
        },
        scales: {
            y: { beginAtZero: true, grid: { color: '#e9ecef' }, ticks: { stepSize: 1, precision: 0 } },
            x: { grid: { display: false } }
        }
    }
});
</script>

<?php include 'footer.php'; ?>