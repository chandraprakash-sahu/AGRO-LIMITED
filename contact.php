<?php
$page_title = "Contact Us";
include 'header.php';

$success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_name = sanitize($_POST['customer_name']);
    $phone = sanitize($_POST['phone']);
    $email = sanitize($_POST['email']);
    $subject = sanitize($_POST['subject']);
    $message_content = sanitize($_POST['message']); // Renamed to avoid conflict

    // Validation
    if (empty($customer_name)) {
        $errors[] = "Name is required.";
    }
    if (empty($phone)) {
        $errors[] = "Phone number is required.";
    }
    if (empty($message_content)) {
        $errors[] = "Message is required.";
    }

    if (empty($errors)) {
        // Insert as general enquiry in order_tbl - FIXED: Used backticks around message
        $stmt = $pdo->prepare("INSERT INTO contact_tbl (username, phone_no,email ,topic,msg) VALUES (?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$customer_name, $phone, $email,$subject, $message_content])) {
            $success = true;
        } else {
            $errors[] = "Failed to send message. Please try again.";
        }
    }
}
?>

<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <h1 class="section-title">Contact Us</h1>
                <p class="lead">Get in touch with us for any queries or support</p>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <h4>Message Sent Successfully!</h4>
                        <p>Thank you for contacting us. We will get back to you shortly.</p>
                        <a href="index.php" class="btn btn-primary">Back to Home</a>
                    </div>
                <?php else: ?>
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Your Name *</label>
                                            <input type="text" class="form-control" name="customer_name" required 
                                                   value="<?php echo $_POST['customer_name'] ?? ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Phone Number *</label>
                                            <input type="tel" class="form-control" name="phone" required 
                                                   value="<?php echo $_POST['phone'] ?? ''; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Email Address</label>
                                            <input type="email" class="form-control" name="email" 
                                                   value="<?php echo $_POST['email'] ?? ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Subject</label>
                                            <input type="text" class="form-control" name="subject" 
                                                   value="<?php echo $_POST['subject'] ?? ''; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Message *</label>
                                    <textarea class="form-control" name="message" rows="5" required placeholder="Tell us how we can help you..."><?php echo $_POST['message'] ?? ''; ?></textarea>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-paper-plane me-2"></i>Send Message
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h4 class="mb-4">Contact Information</h4>
                        
                        <div class="mb-4">
                            <h6><i class="fas fa-map-marker-alt text-primary me-2"></i>Address</h6>
                            <p class="text-muted"><?php echo $settings['address']; ?></p>
                        </div>

                        <div class="mb-4">
                            <h6><i class="fas fa-phone text-primary me-2"></i>Phone</h6>
                            <p class="text-muted"><?php echo $settings['contact_phone']; ?></p>
                        </div>

                        <div class="mb-4">
                            <h6><i class="fab fa-whatsapp text-success me-2"></i>WhatsApp</h6>
                            <p class="text-muted"><?php echo $settings['whatsapp']; ?></p>
                        </div>

                        <div class="mb-4">
                            <h6><i class="fas fa-clock text-primary me-2"></i>Business Hours</h6>
                            <p class="text-muted mb-1">Monday - Saturday: 9:00 AM - 7:00 PM</p>
                            <p class="text-muted">Sunday: 10:00 AM - 5:00 PM</p>
                        </div>

                        <div class="d-grid gap-2">
                            <a href="tel:<?php echo $settings['contact_phone']; ?>" class="btn btn-outline-primary">
                                <i class="fas fa-phone me-2"></i>Call Now
                            </a>
                            <a href="https://wa.me/<?php echo $settings['whatsapp']; ?>?text=Hi, I have a question" 
                               class="btn btn-success" target="_blank">
                                <i class="fab fa-whatsapp me-2"></i>WhatsApp Message
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>