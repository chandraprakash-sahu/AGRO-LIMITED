<?php
require_once 'config.php';
if (!isset($page_title)) {
    $page_title = "Agriculture Medicine Shop";
}

// Get current page for active highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title . ' - ' . $settings['shop_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/scroll-animate.css" rel="stylesheet">
    <style>
        /* Global Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f2f5;
            overflow-x: hidden;
        }
        
        /* Top Navigation Bar */
        .top-navbar {
            background: #ffffff;
            padding: 12px 20px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.06);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid #32CD32;
        }
        .btn-google {
    background: white;
    border: 2px solid #eef2f7;
    color: #333;
    width: 100%;
    padding: 12px;
    border-radius: 10px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    text-decoration: none;
}

.btn-google:hover {
    border-color: #32CD32;
    background: #f8fafc;
    transform: translateY(-2px);
}

.btn-google i {
    font-size: 1.2rem;
    color: #DB4437;
}
        
        .top-navbar .brand {
            font-size: 1.3rem;
            font-weight: 700;
            color: #32CD32;
            text-decoration: none;
        }
        
        .top-navbar .brand i {
            margin-right: 8px;
            color: #32CD32;
        }
        
        .top-navbar .menu-toggle {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #32CD32;
            cursor: pointer;
            padding: 5px 10px;
        }
        
        .top-navbar .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .top-navbar .user-avatar {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, #32CD32, #228B22);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .top-navbar .user-name {
            font-weight: 500;
            color: #333;
            display: none;
        }
        
        /* Sidebar - Hidden by default */
        .sidebar {
            position: fixed;
            top: 0;
            left: -280px;
            width: 280px;
            height: 100vh;
            background: #ffffff;
            z-index: 1001;
            transition: all 0.3s ease;
            box-shadow: 2px 0 20px rgba(0,0,0,0.08);
            overflow-y: auto;
            border-right: 2px solid #32CD32;
        }
        
        .sidebar.active {
            left: 0;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid #eef2f7;
            background: #f8fafc;
        }
        
        .sidebar-header .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: #32CD32;
        }
        
        .sidebar-header .logo i {
            margin-right: 8px;
            color: #32CD32;
        }
        
        .sidebar-header .subtitle {
            color: #8899aa;
            font-size: 0.8rem;
            margin-top: 5px;
        }
        
        .sidebar .user-profile {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid #eef2f7;
            background: #f8fafc;
        }
        
        .sidebar .user-profile .avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #32CD32, #228B22);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
        }
        
        .sidebar .user-profile .name {
            color: #1a2a3a;
            font-weight: 600;
            font-size: 1rem;
        }
        
        .sidebar .user-profile .email {
            color: #8899aa;
            font-size: 0.8rem;
        }
        
        .sidebar .nav {
            padding: 10px 15px;
        }
        
        .sidebar .nav-item {
            margin-bottom: 3px;
        }
        
        .sidebar .nav-link {
            color: #4a5a6a;
            padding: 12px 18px;
            border-radius: 10px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            font-weight: 500;
        }
        
        .sidebar .nav-link i {
            width: 22px;
            font-size: 1.1rem;
            text-align: center;
            color: #32CD32;
        }
        
        .sidebar .nav-link:hover {
            background: #e8f5e9;
            color: #228B22;
            transform: translateX(5px);
        }
        
        .sidebar .nav-link.active {
            background: linear-gradient(135deg, #32CD32, #228B22);
            color: #ffffff;
            font-weight: 600;
        }
        
        .sidebar .nav-link.active i {
            color: #ffffff;
        }
        
        .sidebar .nav-link .badge {
            margin-left: auto;
            background: #32CD32;
            color: white;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.7rem;
        }
        
        .sidebar .nav-divider {
            height: 1px;
            background: #eef2f7;
            margin: 10px 0;
        }
        
        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid #eef2f7;
            margin-top: auto;
            background: #f8fafc;
        }
        
        .sidebar-footer .nav-link {
            color: #4a5a6a;
            padding: 10px 18px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .sidebar-footer .nav-link:hover {
            background: #fde8e8;
            color: #e74c3c;
        }
        
        .sidebar-footer .nav-link i {
            width: 22px;
            text-align: center;
            color: #e74c3c;
        }
        
        .sidebar-footer .nav-link.logout {
            color: #e74c3c;
        }
        
        .sidebar-footer .nav-link.logout:hover {
            background: #fde8e8;
        }
        
        /* Sidebar Overlay - Fixed */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            display: none;
            cursor: pointer;
        }
        
        .sidebar-overlay.active {
            display: block;
        }
        
        /* Main Content - Full width */
        .main-content {
            margin-top: 70px;
            padding: 20px;
            min-height: calc(100vh - 70px);
            width: 100%;
        }
        
        /* Buttons */
        .btn-success {
            background: #32CD32;
            border-color: #32CD32;
        }
        
        .btn-success:hover {
            background: #228B22;
            border-color: #228B22;
        }
        
        .btn-outline-success {
            color: #32CD32;
            border-color: #32CD32;
        }
        
        .btn-outline-success:hover {
            background: #32CD32;
            border-color: #32CD32;
            color: white;
        }
        
        /* Footer - Full width */
        .footer {
            width: 100%;
        }
        
        /* Responsive */
        @media (min-width: 768px) {
            .top-navbar .user-name {
                display: inline;
            }
            
            .sidebar {
                left: -280px;
            }
            
            .sidebar.active {
                left: 0;
            }
        }
        
        @media (max-width: 767px) {
            .top-navbar .brand {
                font-size: 1.1rem;
            }
            
            .main-content {
                padding: 15px;
                margin-top: 65px;
            }
            
            .sidebar .user-profile .avatar {
                width: 50px;
                height: 50px;
                font-size: 1.2rem;
            }
        }
        
        @media (max-width: 480px) {
            .top-navbar .brand {
                font-size: 0.9rem;
            }
            
            .top-navbar .user-info .user-name {
                display: none;
            }
            
            .sidebar {
                width: 280px;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <i class="fas fa-seedling"></i>
            <?php echo $settings['shop_name']; ?>
        </div>
        <div class="subtitle">Customer Dashboard</div>
    </div>
    
    <?php if (isUserLoggedIn()): ?>
    <div class="user-profile">
        <div class="avatar">
            <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
        </div>
        <div class="name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
        <div class="email"><?php echo $_SESSION['user_email']; ?></div>
    </div>
    <?php endif; ?>
    
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>" href="index.php">
                <i class="fas fa-home"></i> Home
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'categories.php') ? 'active' : ''; ?>" href="categories.php">
                <i class="fas fa-tags"></i> Categories
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'products.php') ? 'active' : ''; ?>" href="products.php">
                <i class="fas fa-pills"></i> Products
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'about.php') ? 'active' : ''; ?>" href="about.php">
                <i class="fas fa-info-circle"></i> About Us
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'contact.php') ? 'active' : ''; ?>" href="contact.php">
                <i class="fas fa-phone"></i> Contact Us
            </a>
        </li>
        
        <div class="nav-divider"></div>
        
        <?php if (isUserLoggedIn()): ?>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>" href="profile.php">
                <i class="fas fa-user"></i> My Profile
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'order.php') ? 'active' : ''; ?>" href="profile.php#orders">
                <i class="fas fa-shopping-bag"></i> My Orders
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'sell-product.php') ? 'active' : ''; ?>" href="sell-product.php">
                <i class="fas fa-store"></i> Sell a Product
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'my-products.php') ? 'active' : ''; ?>" href="my-products.php">
                <i class="fas fa-boxes"></i> My Listings
            </a>
        </li>
        <?php else: ?>
        <li class="nav-item">
            <a class="nav-link" href="login.php">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="register.php">
                <i class="fas fa-user-plus"></i> Register
            </a>
        </li>
        <?php endif; ?>
    </ul>
    
    <div class="sidebar-footer">
        <?php if (isUserLoggedIn()): ?>
            <a href="logout.php" class="nav-link logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Top Navigation Bar -->
<nav class="top-navbar">
    <div class="d-flex align-items-center gap-3">
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
        <a href="index.php" class="brand">
            <i class="fas fa-seedling"></i>
            <?php echo $settings['shop_name']; ?>
        </a>
    </div>
    
    <div class="user-info">
        <?php if (isUserLoggedIn()): ?>
            <span class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
            </div>
        <?php else: ?>
            <a href="login.php" class="btn btn-sm btn-outline-success" style="border-radius: 25px;">Login</a>
            <a href="register.php" class="btn btn-sm btn-success" style="border-radius: 25px;">Register</a>
        <?php endif; ?>
    </div>
</nav>

<!-- Main Content Start -->
<div class="main-content">