<?php
require_once '../../config.php';
checkAuth();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_reply'])) {
    $message_id = intval($_POST['message_id']);
    $customer_name = $_POST['customer_name'];
    $customer_phone = $_POST['customer_phone'];
    $customer_email = $_POST['customer_email'];
    $reply_method = $_POST['reply_method'];
    $reply_message = $_POST['reply_message'];
    
    // Redirect based on reply method
    switch ($reply_method) {
        case 'whatsapp':
            $whatsapp_number = preg_replace('/[^0-9]/', '', $customer_phone);
            $whatsapp_url = "https://wa.me/" . $whatsapp_number . "?text=" . urlencode("Hello " . $customer_name . ",\n\n" . $reply_message . "\n\n- Agriculture Shop Team");
            header("Location: " . $whatsapp_url);
            break;
            
        case 'sms':
            $sms_url = "sms:" . $customer_phone . "?body=" . urlencode($reply_message);
            header("Location: " . $sms_url);
            break;
            
        case 'email':
            $email_subject = "Reply to your enquiry - Agriculture Shop";
            $email_body = "Hello " . $customer_name . ",\n\n" . $reply_message . "\n\nThanks,\nAgriculture Shop Team";
            $email_url = "mailto:" . $customer_email . "?subject=" . urlencode($email_subject) . "&body=" . urlencode($email_body);
            header("Location: " . $email_url);
            break;
            
        case 'call':
            header("Location: tel:" . $customer_phone);
            break;
    }
    
    // Log the reply in database (optional)
    $log = $pdo->prepare("INSERT INTO reply_logs (message_id, reply_method, reply_message, replied_by) VALUES (?, ?, ?, ?)");
    $log->execute([$message_id, $reply_method, $reply_message, $_SESSION['admin_id']]);
    
    $_SESSION['success'] = "Reply initiated via " . ucfirst($reply_method);
    header("Location: view.php");
    exit();
} else {
    header("Location: view.php");
    exit();
}
?>