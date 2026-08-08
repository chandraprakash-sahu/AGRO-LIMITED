<?php
require_once 'config.php';
checkAuth();

$page_title = "Settings";

// Get current settings
$settings = $pdo->query("SELECT * FROM settings_tbl LIMIT 1")->fetch();

if (!$settings) {
    // Insert default settings if not exists
    $pdo->query("INSERT INTO settings_tbl (shop_name, contact_phone, whatsapp, address) VALUES ('Agriculture Medicine Shop', '', '', '')");
    $settings = $pdo->query("SELECT * FROM settings_tbl LIMIT 1")->fetch();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $shop_name = sanitize($_POST['shop_name']);
    $contact_phone = sanitize($_POST['contact_phone']);
    $whatsapp = sanitize($_POST['whatsapp']);
    $address = sanitize($_POST['address']);
    
    // Handle logo upload
    $logo_name = $settings['logo'];
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (in_array($_FILES['logo']['type'], $allowed_types)) {
            if ($_FILES['logo']['size'] <= $max_size) {
                // Delete old logo
                if ($logo_name) {
                    $old_logo_path = '../' . UPLOAD_PATH . $logo_name;
                    if (file_exists($old_logo_path)) {
                        unlink($old_logo_path);
                    }
                }
                
                $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
                $logo_name = 'logo_' . uniqid() . '.' . $ext;
                $upload_path = '../' . UPLOAD_PATH . $logo_name;
                
                if (!move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)) {
                    $error = "Failed to upload logo.";
                }
            } else {
                $error = "Logo size must be less than 2MB.";
            }
        } else {
            $error = "Only JPG, PNG, and GIF images are allowed.";
        }
    }
    
    if (!isset($error)) {
        $stmt = $pdo->prepare("UPDATE settings_tbl SET shop_name = ?, contact_phone = ?, whatsapp = ?, address = ?, logo = ? WHERE id = ?");
        if ($stmt->execute([$shop_name, $contact_phone, $whatsapp, $address, $logo_name, $settings['id']])) {
            $_SESSION['success'] = "Settings updated successfully.";
            header("Location: settings.php");
            exit();
        } else {
            $error = "Error updating settings.";
        }
    }
}

include 'header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Shop Settings</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Shop Logo</label>
                            <?php if ($settings['logo']): ?>
                                <div class="mb-2">
                                    <img src="../<?php echo UPLOAD_PATH . $settings['logo']; ?>" 
                                         alt="Shop Logo" 
                                         class="settings-logo">
                                    <br>
                                    <small class="text-muted">Current logo</small>
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control" name="logo" accept="image/*">
                            <small class="text-muted">Max size: 2MB, Allowed: JPG, PNG, GIF</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Shop Name *</label>
                            <input type="text" class="form-control" name="shop_name" required 
                                   value="<?php echo htmlspecialchars($settings['shop_name']); ?>">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Contact Phone</label>
                                    <input type="text" class="form-control" name="contact_phone" 
                                           value="<?php echo htmlspecialchars($settings['contact_phone']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">WhatsApp Number</label>
                                    <input type="text" class="form-control" name="whatsapp" 
                                           value="<?php echo htmlspecialchars($settings['whatsapp']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Shop Address</label>
                            <textarea class="form-control" name="address" rows="3"><?php echo htmlspecialchars($settings['address']); ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Settings
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>