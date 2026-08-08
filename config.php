<?php
session_start();

// Database configuration
define('DB_HOST', '');
define('DB_USER', '');
define('DB_PASS', '');
define('DB_NAME', '');

// Base URL
define('BASE_URL', '');
define('UPLOAD_PATH', 'uploads/products/');




// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Get shop settings
$settings = $pdo->query("SELECT * FROM settings_tbl LIMIT 1")->fetch();

// Sanitize input data
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Get categories for navigation
$categories = $pdo->query("SELECT * FROM category_tbl WHERE status = 'active' ORDER BY category_name")->fetchAll();

// User authentication functions
function isUserLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserInfo() {
    if (isUserLoggedIn()) {
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email'],
            'phone' => $_SESSION['user_phone'] ?? ''
        ];
    }
    return null;
}

// Only allow redirecting to a local page like "products.php" or "profile.php#orders" -
// never to an external URL, which stops the redirect/state parameters from being
// abused to bounce a logged-in user off to a phishing site.
function safeLocalRedirect($path, $default = 'index.php') {
    $path = trim((string)$path);
    if ($path === '' || preg_match('#^https?://#i', $path) || substr($path, 0, 2) === '//' || substr($path, 0, 1) === '\\') {
        return $default;
    }
    return $path;
}

// Send a logged-out user to the login page and bring them back afterwards
function requireLogin($redirectTo = null) {
    if (!isUserLoggedIn()) {
        $target = $redirectTo ?? basename($_SERVER['PHP_SELF']);
        header("Location: login.php?redirect=" . urlencode($target));
        exit();
    }
}

// --- Generic CSRF token helpers (used by forms and by the Google login flow) ---
function generateCsrfToken($key = 'csrf_token') {
    if (empty($_SESSION[$key])) {
        $_SESSION[$key] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$key];
}

function verifyCsrfToken($token, $key = 'csrf_token') {
    if (empty($_SESSION[$key]) || empty($token)) {
        return false;
    }
    $valid = hash_equals($_SESSION[$key], $token);
    // one-time use
    unset($_SESSION[$key]);
    return $valid;
}
?>