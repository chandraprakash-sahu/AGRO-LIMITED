<?php
// IMPORTANT: all redirect logic must run BEFORE header.php prints any HTML.
// This file used to include header.php first and then try to call header()
// afterwards, which PHP silently ignores once output has started - so a
// successful registration looked like it "did nothing" instead of redirecting.
require_once 'config.php';

if (isUserLoggedIn()) {
    header("Location: profile.php");
    exit();
}

$error = '';
$redirect_url = isset($_GET['redirect']) ? $_GET['redirect'] : '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $redirect = sanitize($_POST['redirect']);
    
    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = "All fields marked with * are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif (strlen($phone) < 10) {
        $error = "Please enter a valid phone number.";
    } else {
        $check_stmt = $pdo->prepare("SELECT id FROM users_tbl WHERE email = ?");
        $check_stmt->execute([$email]);
        
        if ($check_stmt->fetch()) {
            $error = "This email address is already registered.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users_tbl (name, email, phone, address, password) VALUES (?, ?, ?, ?, ?)");
            
            if ($stmt->execute([$name, $email, $phone, $address, $hashed_password])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_phone'] = $phone;

                header("Location: " . safeLocalRedirect($redirect, 'profile.php'));
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}

$page_title = "Register";
include 'header.php';
?>

<style>
    .register-wrapper {
        min-height: 80vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
        padding: 40px 20px;
    }
    
    .register-card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        max-width: 480px;
        width: 100%;
        padding: 40px;
    }
    
    .register-header {
        text-align: center;
        margin-bottom: 25px;
    }
    
    .register-header i {
        font-size: 3rem;
        color: #32CD32;
        margin-bottom: 10px;
    }
    
    .register-header h2 {
        font-size: 1.8rem;
        font-weight: 700;
        color: #333;
        margin: 0;
    }
    
    .register-header p {
        color: #888;
        font-size: 0.9rem;
        margin: 5px 0 0;
    }
    
    .form-control {
        border-radius: 10px;
        padding: 12px 15px;
        border: 2px solid #eef2f7;
        transition: all 0.3s;
        margin-bottom: 15px;
    }
    
    .form-control:focus {
        border-color: #32CD32;
        box-shadow: 0 0 0 3px rgba(50,205,50,0.1);
    }
    
    .btn-register {
        background: #32CD32;
        color: white;
        width: 100%;
        padding: 12px;
        border: none;
        border-radius: 10px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .btn-register:hover {
        background: #228B22;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(50,205,50,0.3);
    }
    
    .divider {
        display: flex;
        align-items: center;
        margin: 20px 0;
    }
    
    .divider::before,
    .divider::after {
        content: '';
        flex: 1;
        border-bottom: 1px solid #eef2f7;
    }
    
    .divider span {
        padding: 0 15px;
        color: #aaa;
        font-size: 0.85rem;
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
    
    .login-link {
        text-align: center;
        margin-top: 20px;
        font-size: 0.9rem;
        color: #666;
    }
    
    .login-link a {
        color: #32CD32;
        text-decoration: none;
        font-weight: 600;
    }
    
    .login-link a:hover {
        text-decoration: underline;
    }
</style>

<section class="register-wrapper">
    <div class="register-card">
        <div class="register-header">
            <i class="fas fa-user-plus"></i>
            <h2>Create Account</h2>
            <p>Join our agriculture community</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect_url); ?>">
            
            <div class="mb-3">
                <label class="form-label">Full Name *</label>
                <input type="text" class="form-control" name="name" placeholder="Enter your full name" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Email Address *</label>
                <input type="email" class="form-control" name="email" placeholder="Enter your email" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Phone Number *</label>
                <input type="tel" class="form-control" name="phone" placeholder="10-digit mobile number" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Address</label>
                <textarea class="form-control" name="address" rows="2" placeholder="Your delivery address"></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Password *</label>
                        <input type="password" class="form-control" name="password" placeholder="Min 6 characters" required minlength="6">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Confirm Password *</label>
                        <input type="password" class="form-control" name="confirm_password" placeholder="Re-enter password" required>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn-register">Create Account</button>
        </form>
        
        <div class="divider">
            <span>OR</span>
        </div>
        
        <a href="google-auth.php<?php echo $redirect_url ? '?redirect=' . urlencode($redirect_url) : ''; ?>" class="btn-google">
            <i class="fab fa-google"></i> Sign up with Google
        </a>
        
        <div class="login-link">
            Already have an account? <a href="login.php<?php echo $redirect_url ? '?redirect=' . urlencode($redirect_url) : ''; ?>">Login here</a>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>