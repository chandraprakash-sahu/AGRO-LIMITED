<?php
require_once 'config.php';
checkAuth();

$page_title = "Change Password & Username";

$success = false;
$error = '';
$show_form = true;

// Get current admin details
$stmt = $pdo->prepare("SELECT * FROM admin_tbl WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'];
    $new_username = sanitize($_POST['new_username']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    $errors = [];
    
    // Check if username is changed and valid
    if (!empty($new_username) && $new_username != $admin['username']) {
        // Check if username already exists
        $check_username = $pdo->prepare("SELECT id FROM admin_tbl WHERE username = ? AND id != ?");
        $check_username->execute([$new_username, $_SESSION['admin_id']]);
        if ($check_username->fetch()) {
            $errors[] = "Username already exists. Please choose a different username.";
        } elseif (strlen($new_username) < 3) {
            $errors[] = "Username must be at least 3 characters long.";
        }
    }
    
    // Check if password is being changed
    $password_changed = false;
    if (!empty($new_password)) {
        if ($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $errors[] = "New password must be at least 6 characters long.";
        } else {
            // Verify current password
            if (!password_verify($current_password, $admin['password'])) {
                $errors[] = "Current password is incorrect.";
            } else {
                $password_changed = true;
            }
        }
    } else {
        // If only username change, verify current password
        if (!empty($new_username) && $new_username != $admin['username']) {
            if (empty($current_password)) {
                $errors[] = "Current password is required to change username.";
            } elseif (!password_verify($current_password, $admin['password'])) {
                $errors[] = "Current password is incorrect.";
            }
        }
    }
    
    if (empty($errors)) {
        // Update username if changed
        if (!empty($new_username) && $new_username != $admin['username']) {
            $update_username = $pdo->prepare("UPDATE admin_tbl SET username = ? WHERE id = ?");
            $update_username->execute([$new_username, $_SESSION['admin_id']]);
            $_SESSION['admin_username'] = $new_username;
        }
        
        // Update password if changed
        if ($password_changed) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_password = $pdo->prepare("UPDATE admin_tbl SET password = ? WHERE id = ?");
            $update_password->execute([$hashed_password, $_SESSION['admin_id']]);
        }
        
        $success = true;
        $show_form = false;
        
        // Refresh admin data
        $stmt = $pdo->prepare("SELECT * FROM admin_tbl WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();
    } else {
        $error = implode("<br>", $errors);
    }
}

include 'header.php';
?>

<style>
    .password-card {
        background: white;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        overflow: hidden;
    }
    
    .password-header {
        background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
        padding: 25px;
        text-align: center;
        color: white;
    }
    
    .password-header i {
        font-size: 3rem;
        margin-bottom: 10px;
    }
    
    .password-header h3 {
        margin: 0;
        font-weight: 600;
    }
    
    .password-body {
        padding: 30px;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        font-weight: 600;
        margin-bottom: 8px;
        color: #333;
    }
    
    .input-group-custom {
        position: relative;
    }
    
    .input-group-custom i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #28a745;
        z-index: 1;
    }
    
    .form-control-custom {
        width: 100%;
        padding: 12px 15px 12px 45px;
        border: 2px solid #e9ecef;
        border-radius: 10px;
        font-size: 1rem;
        transition: all 0.3s;
    }
    
    .form-control-custom:focus {
        border-color: #28a745;
        box-shadow: 0 0 0 3px rgba(40,167,69,0.1);
        outline: none;
    }
    
    .toggle-password {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        color: #999;
        z-index: 1;
    }
    
    .toggle-password:hover {
        color: #28a745;
    }
    
    .btn-update {
        background: linear-gradient(135deg, #28a745, #1e7e34);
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
    
    .btn-update:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(40,167,69,0.3);
    }
    
    .info-box {
        background: #e8f5e9;
        border-left: 4px solid #28a745;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 25px;
    }
    
    .info-box i {
        color: #28a745;
        margin-right: 10px;
    }
    
    .password-strength {
        margin-top: 8px;
    }
    
    .strength-bar {
        height: 4px;
        border-radius: 2px;
        transition: all 0.3s;
        background: #e9ecef;
    }
    
    .strength-bar.weak {
        width: 33%;
        background: #dc3545;
    }
    
    .strength-bar.medium {
        width: 66%;
        background: #ffc107;
    }
    
    .strength-bar.strong {
        width: 100%;
        background: #28a745;
    }
    
    .strength-text {
        font-size: 0.75rem;
        margin-top: 5px;
    }
    
    .strength-text.weak { color: #dc3545; }
    .strength-text.medium { color: #ffc107; }
    .strength-text.strong { color: #28a745; }
    
    @media (max-width: 768px) {
        .password-body {
            padding: 20px;
        }
    }
</style>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="password-card">
                <div class="password-header">
                    <i class="fas fa-key"></i>
                    <h3>Security Settings</h3>
                    <p class="mb-0">Change your username and password</p>
                </div>
                <div class="password-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Updated Successfully!</strong>
                            <p class="mb-0 mt-2">Your changes have been saved.</p>
                            <hr>
                            <a href="index.php" class="btn btn-success btn-sm">Back to Dashboard</a>
                        </div>
                    <?php else: ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            <strong>Current Account Information</strong><br>
                            <span>Username: <strong><?php echo htmlspecialchars($admin['username']); ?></strong></span><br>
                            <span>Email: <strong><?php echo htmlspecialchars($admin['email']); ?></strong></span>
                        </div>
                        
                        <form method="POST" action="" id="changeForm">
                            <!-- Username Field -->
                            <div class="form-group">
                                <label><i class="fas fa-user me-2 text-success"></i>New Username</label>
                                <div class="input-group-custom">
                                    <i class="fas fa-user"></i>
                                    <input type="text" name="new_username" class="form-control-custom" 
                                           placeholder="Enter new username (leave blank to keep current)"
                                           value="<?php echo htmlspecialchars($admin['username']); ?>">
                                </div>
                                <small class="text-muted">Minimum 3 characters. Leave blank to keep current username.</small>
                            </div>
                            
                            <!-- Current Password (Required for changes) -->
                            <div class="form-group">
                                <label><i class="fas fa-lock me-2 text-danger"></i>Current Password *</label>
                                <div class="input-group-custom">
                                    <i class="fas fa-key"></i>
                                    <input type="password" name="current_password" id="currentPassword" class="form-control-custom" 
                                           placeholder="Enter your current password" required>
                                    <i class="fas fa-eye toggle-password" onclick="togglePassword('currentPassword')"></i>
                                </div>
                                <small class="text-muted">Required to save any changes</small>
                            </div>
                            
                            <hr>
                            
                            <!-- New Password -->
                            <div class="form-group">
                                <label><i class="fas fa-lock me-2 text-success"></i>New Password</label>
                                <div class="input-group-custom">
                                    <i class="fas fa-key"></i>
                                    <input type="password" name="new_password" id="newPassword" class="form-control-custom" 
                                           placeholder="Enter new password (leave blank to keep current)">
                                    <i class="fas fa-eye toggle-password" onclick="togglePassword('newPassword')"></i>
                                </div>
                                <div class="password-strength">
                                    <div class="strength-bar" id="strengthBar"></div>
                                    <div class="strength-text" id="strengthText"></div>
                                </div>
                                <small class="text-muted">Minimum 6 characters. Leave blank to keep current password.</small>
                            </div>
                            
                            <!-- Confirm Password -->
                            <div class="form-group">
                                <label><i class="fas fa-check-circle me-2 text-success"></i>Confirm New Password</label>
                                <div class="input-group-custom">
                                    <i class="fas fa-check"></i>
                                    <input type="password" name="confirm_password" id="confirmPassword" class="form-control-custom" 
                                           placeholder="Re-enter new password">
                                    <i class="fas fa-eye toggle-password" onclick="togglePassword('confirmPassword')"></i>
                                </div>
                                <div id="matchMessage" class="small mt-1"></div>
                            </div>
                            
                            <button type="submit" class="btn-update" id="submitBtn">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </form>
                        
                        <div class="alert alert-warning mt-4 small">
                            <i class="fas fa-shield-alt me-2"></i>
                            <strong>Security Tips:</strong>
                            <ul class="mb-0 mt-2">
                                <li>Use a strong password with letters, numbers, and special characters</li>
                                <li>Don't share your login credentials with anyone</li>
                                <li>Change your password regularly for better security</li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
    field.setAttribute('type', type);
}

// Password strength checker
const newPassword = document.getElementById('newPassword');
const strengthBar = document.getElementById('strengthBar');
const strengthText = document.getElementById('strengthText');

if (newPassword) {
    newPassword.addEventListener('input', function() {
        const password = this.value;
        
        if (password.length === 0) {
            strengthBar.className = 'strength-bar';
            strengthText.innerHTML = '';
            return;
        }
        
        let strength = 0;
        if (password.length >= 6) strength += 25;
        if (password.length >= 8) strength += 15;
        if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 25;
        if (password.match(/\d/)) strength += 20;
        if (password.match(/[^a-zA-Z\d]/)) strength += 15;
        
        if (strength < 50) {
            strengthBar.className = 'strength-bar weak';
            strengthText.innerHTML = 'Weak password';
            strengthText.className = 'strength-text weak';
        } else if (strength < 75) {
            strengthBar.className = 'strength-bar medium';
            strengthText.innerHTML = 'Medium password';
            strengthText.className = 'strength-text medium';
        } else {
            strengthBar.className = 'strength-bar strong';
            strengthText.innerHTML = 'Strong password!';
            strengthText.className = 'strength-text strong';
        }
    });
}

// Password match checker
const confirmPassword = document.getElementById('confirmPassword');
const matchMessage = document.getElementById('matchMessage');

if (confirmPassword) {
    confirmPassword.addEventListener('input', function() {
        const password = newPassword.value;
        const confirm = this.value;
        
        if (confirm.length === 0) {
            matchMessage.innerHTML = '';
            matchMessage.className = '';
        } else if (password === confirm) {
            matchMessage.innerHTML = '<i class="fas fa-check-circle text-success"></i> Passwords match!';
            matchMessage.className = 'text-success';
        } else {
            matchMessage.innerHTML = '<i class="fas fa-times-circle text-danger"></i> Passwords do not match!';
            matchMessage.className = 'text-danger';
        }
    });
}

// Form validation
const form = document.getElementById('changeForm');
const submitBtn = document.getElementById('submitBtn');

if (form) {
    form.addEventListener('submit', function(e) {
        const currentPass = document.getElementById('currentPassword').value;
        const newPass = newPassword.value;
        const confirmPass = confirmPassword.value;
        const newUsername = document.querySelector('input[name="new_username"]').value.trim();
        
        // Get current username from the info box
        const currentUsername = '<?php echo $admin['username']; ?>';
        
        // Check if any change is being made
        const isUsernameChanging = (newUsername !== '' && newUsername !== currentUsername);
        const isPasswordChanging = (newPass !== '');
        
        if (!isUsernameChanging && !isPasswordChanging) {
            e.preventDefault();
            alert('No changes detected. Please enter new username or password to update.');
            return false;
        }
        
        if (currentPass === '') {
            e.preventDefault();
            alert('Current password is required to save changes.');
            document.getElementById('currentPassword').focus();
            return false;
        }
        
        if (isPasswordChanging && newPass !== confirmPass) {
            e.preventDefault();
            alert('New passwords do not match!');
            confirmPassword.focus();
            return false;
        }
        
        if (isPasswordChanging && newPass.length < 6) {
            e.preventDefault();
            alert('New password must be at least 6 characters long!');
            newPassword.focus();
            return false;
        }
        
        // Show loading state
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving Changes...';
        submitBtn.disabled = true;
        
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 5000);
    });
}
</script>

<?php include 'footer.php'; ?>