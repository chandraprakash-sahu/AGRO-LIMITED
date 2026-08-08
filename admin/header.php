<?php
if (!isset($page_title)) {
    $page_title = "Admin Panel";
}

$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

/* ===== ADMIN BASE URL FIX ===== */
$admin_url = '/admin/'; // Change agriculture_shop to your project folder name

// Get counts for badges
$unread_contacts = $pdo->query("SELECT COUNT(*) FROM contact_tbl WHERE status = 'unread'")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM order_tbl WHERE status = 'pending'")->fetchColumn();
$low_stock = $pdo->query("SELECT COUNT(*) FROM product_tbl WHERE stock < 10 AND status = 'active'")->fetchColumn();
$pending_approval = $pdo->query("SELECT COUNT(*) FROM product_tbl WHERE is_approved = 'pending' AND user_id IS NOT NULL")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Agriculture Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Sidebar Styles */
        .sidebar {
            background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 280px;
            z-index: 1000;
            transition: all 0.3s ease;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-header h4 {
            color: white;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .sidebar-header small {
            color: rgba(255,255,255,0.7);
            font-size: 0.8rem;
        }
        
        .sidebar .nav {
            padding: 0 15px;
        }
        
        .sidebar .nav-item {
            margin-bottom: 5px;
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.85);
            padding: 12px 18px;
            border-radius: 12px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }
        
        .sidebar .nav-link i {
            width: 22px;
            font-size: 1.1rem;
            text-align: center;
        }
        
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.15);
            color: white;
            transform: translateX(5px);
        }
        
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .sidebar .badge {
            margin-left: auto;
            background: #ffc107;
            color: #856404;
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .sidebar .badge-danger {
            background: #dc3545;
            color: white;
        }
        
        .sidebar .badge-info {
            background: #17a2b8;
            color: white;
        }
        
        /* Logout button at bottom of nav */
        .nav-logout {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .nav-logout .nav-link {
            color: #ff6b6b !important;
        }
        
        .nav-logout .nav-link:hover {
            background: rgba(220,53,69,0.2);
            color: #ff6b6b !important;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 0;
            min-height: 100vh;
            background-color: #f5f5f5;
        }
        
        .top-navbar {
            background: white;
            padding: 15px 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
            margin: 0;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #28a745, #1e7e34);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #28a745;
            cursor: pointer;
        }
        
        .content-area {
            padding: 25px;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                left: -280px;
            }
            .sidebar.active {
                left: 0;
            }
            .main-content {
                margin-left: 0;
            }
            .menu-toggle {
                display: block;
            }
            .overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0,0,0,0.5);
                z-index: 999;
                display: none;
            }
            .overlay.active {
                display: block;
            }
        }
    </style>
</head>
<body>
    <div class="overlay" id="sidebarOverlay"></div>
    
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-seedling fa-2x text-white mb-2"></i>
            <h4>Agriculture Shop</h4>
            <small>Admin Panel</small>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'index.php' && $current_dir == 'admin') ? 'active' : ''; ?>"
                   href="<?php echo $admin_url; ?>index.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'view.php' && $current_dir == 'categories') ? 'active' : ''; ?>"
                   href="<?php echo $admin_url; ?>categories/view.php">
                    <i class="fas fa-tags"></i>
                    <span>Categories</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo ($current_dir == 'products') ? 'active' : ''; ?>"
                   href="<?php echo $admin_url; ?>products/view.php">
                    <i class="fas fa-pills"></i>
                    <span>Products</span>
                    <?php if ($low_stock > 0): ?>
                        <span class="badge badge-danger">
                            <?php echo $low_stock; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo ($current_dir == 'orders') ? 'active' : ''; ?>"
                   href="<?php echo $admin_url; ?>orders/view.php">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Orders</span>
                    <?php if ($pending_orders > 0): ?>
                        <span class="badge">
                            <?php echo $pending_orders; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo ($current_dir == 'contacts') ? 'active' : ''; ?>"
                   href="<?php echo $admin_url; ?>contacts/view.php">
                    <i class="fas fa-envelope"></i>
                    <span>Contact Messages</span>
                    <?php if ($unread_contacts > 0): ?>
                        <span class="badge badge-danger">
                            <?php echo $unread_contacts; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'user-products.php') ? 'active' : ''; ?>"
                   href="<?php echo $admin_url; ?>user-products.php">
                    <i class="fas fa-users"></i>
                    <span>User Products</span>
                    <?php if ($pending_approval > 0): ?>
                        <span class="badge badge-info">
                            <?php echo $pending_approval; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'settings.php') ? 'active' : ''; ?>"
                   href="<?php echo $admin_url; ?>settings.php">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </li>
			 <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == '.php') ? 'active' : ''; ?>"
                   href="<?php echo $admin_url; ?>logout.php">
                    <i class="fas fa-sign-out-alt col-red"></i>
                    <span>Logout</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'change-password.php') ? 'active' : ''; ?>"
                   href="<?php echo $admin_url; ?>change-password.php">
                    <i class="fas fa-key"></i>
                    <span>Change Password</span>
                </a>
            </li>

            <!-- LOGOUT BUTTON - NOW INSIDE MAIN NAVIGATION -->
            
        </ul>
    </div>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            <h4 class="page-title"><?php echo $page_title; ?></h4>
            <div class="user-info">
                <span class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['admin_username'] ?? 'Admin', 0, 1)); ?>
                </span>
                <span><?php echo $_SESSION['admin_username'] ?? 'Admin'; ?></span>
            </div>
        </div>
        
        <div class="content-area">