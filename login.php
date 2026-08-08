<?php
session_start();
require_once 'config.php';

// If already logged in, no need to log in again
if (isUserLoggedIn()) {
    header("Location: profile.php");
    exit();
}

$error = '';
$redirect_url = isset($_GET['redirect']) ? $_GET['redirect'] : '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $redirect = sanitize($_POST['redirect']);
    
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users_tbl WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Regenerate the session ID now that the user is authenticated, so a
            // session that existed before login (session fixation) can't be reused.
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_phone'] = $user['phone'];

            // Send the user back where they came from if that was provided and safe,
            // otherwise take them to their profile - not the homepage.
            header("Location: " . safeLocalRedirect($redirect, 'profile.php'));
            exit();
        } else {
            $error = "Invalid email or password.";
        }
    }
}

// If we're here, show the login form
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Agriculture Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="assets/css/scroll-animate.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            max-width: 420px;
            width: 100%;
            padding: 40px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header i {
            font-size: 3rem;
            color: #32CD32;
            margin-bottom: 10px;
        }
        .login-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #333;
        }
        .login-header p {
            color: #888;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #eef2f7;
            margin-bottom: 15px;
        }
        .form-control:focus {
            border-color: #32CD32;
            box-shadow: 0 0 0 3px rgba(50,205,50,0.1);
        }
        .btn-login {
            background: #32CD32;
            color: white;
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-login:hover {
            background: #228B22;
            transform: translateY(-2px);
        }
        .divider {
            display: flex;
            align-items: center;
            margin: 20px 0;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #eef2f7;
        }
        .divider span {
            padding: 0 15px;
            color: #aaa;
        }
        .btn-google {
            background: white;
            border: 2px solid #eef2f7;
            color: #333;
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-google:hover {
            border-color: #32CD32;
            background: #f8fafc;
        }
        .btn-google i {
            color: #DB4437;
        }
        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        .register-link a {
            color: #32CD32;
            text-decoration: none;
            font-weight: 600;
        }
        .alert {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .alert-danger {
            background: #fde8e8;
            color: #e74c3c;
            border: 1px solid #f5c6cb;
        }
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        .text-end {
            text-align: right;
        }
        .mb-3 {
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <i class="fas fa-seedling"></i>
            <h2>Welcome Back</h2>
            <p>Login to your account</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($redirect_url): ?>
            <div class="alert alert-info">Please login to continue.</div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect_url); ?>">
            
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" class="form-control" name="email" placeholder="Enter your email" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" class="form-control" name="password" placeholder="Enter your password" required>
            </div>
            
            <div class="text-end mb-3">
                <a href="forgot-password.php" style="color: #32CD32; text-decoration: none;">Forgot Password?</a>
            </div>
            
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt me-2"></i> Login
            </button>
        </form>
        
        <div class="divider">
            <span>OR</span>
        </div>
        
        <a href="google-auth.php<?php echo $redirect_url ? '?redirect=' . urlencode($redirect_url) : ''; ?>" class="btn-google">
            <i class="fab fa-google"></i> Continue with Google
        </a>
        
        <div class="register-link">
            Don't have an account? <a href="register.php<?php echo $redirect_url ? '?redirect=' . urlencode($redirect_url) : ''; ?>">Sign up now</a>
        </div>
    </div>
    <script src="assets/js/scroll-animate.js"></script>
</body>
</html>