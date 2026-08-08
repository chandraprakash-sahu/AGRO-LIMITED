<?php
require_once '../config.php';  // This goes up 2 levels to admin folder
checkAuth();

$page_title = "Contact Messages";

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM contact_tbl WHERE id = ?");
    if ($stmt->execute([$id])) {
        $_SESSION['success'] = "Message deleted successfully.";
    } else {
        $_SESSION['error'] = "Failed to delete message.";
    }
    header("Location: view.php");
    exit();
}

// Handle mark as read
if (isset($_GET['mark_read'])) {
    $id = intval($_GET['mark_read']);
    $stmt = $pdo->prepare("UPDATE contact_tbl SET status = 'read' WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['success'] = "Message marked as read.";
    header("Location: view.php");
    exit();
}

// Handle mark as unread
if (isset($_GET['mark_unread'])) {
    $id = intval($_GET['mark_unread']);
    $stmt = $pdo->prepare("UPDATE contact_tbl SET status = 'unread' WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['success'] = "Message marked as unread.";
    header("Location: view.php");
    exit();
}

// Get all contact messages
$messages = $pdo->query("SELECT * FROM contact_tbl ORDER BY created_at DESC")->fetchAll();

// Get counts
$total_messages = $pdo->query("SELECT COUNT(*) FROM contact_tbl")->fetchColumn();
$unread_count = $pdo->query("SELECT COUNT(*) FROM contact_tbl WHERE status = 'unread'")->fetchColumn();
$read_count = $pdo->query("SELECT COUNT(*) FROM contact_tbl WHERE status = 'read'")->fetchColumn();

include '../header.php';  // This goes up 2 levels to admin folder
?>

<style>
    .stats-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: all 0.3s;
        height: 100%;
    }
    
    .stats-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }
    
    .stats-card i {
        font-size: 2rem;
        margin-bottom: 10px;
    }
    
    .stats-card h3 {
        font-size: 2rem;
        font-weight: 700;
        margin: 0;
    }
    
    .stats-card .text-primary { color: #28a745 !important; }
    .stats-card .text-warning { color: #ffc107 !important; }
    .stats-card .text-success { color: #28a745 !important; }
    
    .message-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: all 0.3s;
        border-left: 4px solid #28a745;
    }
    
    .message-card.unread {
        background: #fff9e6;
        border-left-color: #ffc107;
    }
    
    .message-card:hover {
        transform: translateX(5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .message-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 1px solid #e9ecef;
    }
    
    .message-sender h5 {
        margin: 0;
        font-weight: 600;
    }
    
    .message-sender small {
        color: #6c757d;
    }
    
    .message-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    
    .message-body {
        margin-bottom: 15px;
    }
    
    .message-body p {
        margin: 0;
        line-height: 1.6;
        color: #333;
    }
    
    .message-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        padding-top: 10px;
        border-top: 1px solid #e9ecef;
        font-size: 0.85rem;
        color: #6c757d;
    }
    
    .reply-section {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 15px;
        margin-top: 15px;
        display: none;
    }
    
    .reply-section.show {
        display: block;
    }
    
    .badge-status {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
    }
    
    .badge-unread {
        background: #ffc107;
        color: #856404;
    }
    
    .badge-read {
        background: #28a745;
        color: white;
    }
    
    @media (max-width: 768px) {
        .message-header {
            flex-direction: column;
            gap: 10px;
            align-items: flex-start;
        }
        
        .message-actions {
            width: 100%;
            justify-content: flex-start;
        }
        
        .message-footer {
            flex-direction: column;
            gap: 10px;
            align-items: flex-start;
        }
    }
</style>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="fas fa-envelope me-2 text-success"></i>Contact Messages</h4>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="stats-card">
                <i class="fas fa-envelope text-primary"></i>
                <h3><?php echo $total_messages; ?></h3>
                <p class="text-muted mb-0">Total Messages</p>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stats-card">
                <i class="fas fa-clock text-warning"></i>
                <h3><?php echo $unread_count; ?></h3>
                <p class="text-muted mb-0">Unread Messages</p>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stats-card">
                <i class="fas fa-check-circle text-success"></i>
                <h3><?php echo $read_count; ?></h3>
                <p class="text-muted mb-0">Read Messages</p>
            </div>
        </div>
    </div>
    
    <!-- Messages List -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="fas fa-list me-2"></i>All Messages</h5>
        </div>
        <div class="card-body">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <?php if (count($messages) > 0): ?>
                <?php foreach ($messages as $msg): ?>
                <div class="message-card <?php echo $msg['status'] == 'unread' ? 'unread' : ''; ?>" id="message-<?php echo $msg['id']; ?>">
                    <div class="message-header">
                        <div class="message-sender">
                            <h5>
                                <?php echo htmlspecialchars($msg['username']); ?>
                                <?php if ($msg['status'] == 'unread'): ?>
                                    <span class="badge-status badge-unread ms-2">New</span>
                                <?php endif; ?>
                            </h5>
                            <small>
                                <i class="fas fa-phone me-1"></i> <?php echo $msg['phone_no']; ?>
                                <?php if (!empty($msg['email'])): ?>
                                    | <i class="fas fa-envelope me-1"></i> <?php echo $msg['email']; ?>
                                <?php endif; ?>
                            </small>
                        </div>
                        <div class="message-actions">
                            <?php if ($msg['status'] == 'unread'): ?>
                                <a href="?mark_read=<?php echo $msg['id']; ?>" class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-check"></i> Mark Read
                                </a>
                            <?php else: ?>
                                <a href="?mark_unread=<?php echo $msg['id']; ?>" class="btn btn-sm btn-outline-warning">
                                    <i class="fas fa-undo"></i> Mark Unread
                                </a>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-outline-primary" onclick="showReplyForm(<?php echo $msg['id']; ?>)">
                                <i class="fas fa-reply"></i> Reply
                            </button>
                            <a href="?delete=<?php echo $msg['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this message?')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                    
                    <div class="message-body">
                        <strong><i class="fas fa-tag me-1"></i> Subject:</strong> <?php echo htmlspecialchars($msg['topic']); ?>
                        <hr>
                        <p><?php echo nl2br(htmlspecialchars($msg['msg'])); ?></p>
                    </div>
                    
                    <div class="message-footer">
                        <span><i class="fas fa-calendar-alt me-1"></i> <?php echo date('F j, Y g:i A', strtotime($msg['created_at'])); ?></span>
                    </div>
                    
                    <!-- Reply Section -->
                    <div class="reply-section" id="reply-<?php echo $msg['id']; ?>">
                        <h6><i class="fas fa-reply-all me-2"></i>Reply to <?php echo htmlspecialchars($msg['username']); ?></h6>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $msg['phone_no']); ?>?text=Hello <?php echo urlencode($msg['username']); ?>, thank you for contacting us. We will get back to you shortly." target="_blank" class="btn btn-success w-100">
                                    <i class="fab fa-whatsapp me-2"></i>Reply via WhatsApp
                                </a>
                            </div>
                            <div class="col-md-6 mb-2">
                                <a href="tel:<?php echo $msg['phone_no']; ?>" class="btn btn-info w-100">
                                    <i class="fas fa-phone me-2"></i>Call Customer
                                </a>
                            </div>
                            <?php if (!empty($msg['email'])): ?>
                            <div class="col-md-12 mb-2">
                                <a href="mailto:<?php echo $msg['email']; ?>?subject=Reply to your enquiry&body=Hello <?php echo urlencode($msg['username']); ?>,%0D%0A%0D%0AThank you for contacting us.%0D%0A%0D%0AWe will get back to you shortly.%0D%0A%0D%0ARegards,%0D%0AAgriculture Shop Team" class="btn btn-primary w-100">
                                    <i class="fas fa-envelope me-2"></i>Reply via Email
                                </a>
                            </div>
                            <?php endif; ?>
                            <div class="col-12 mt-2">
                                <button class="btn btn-secondary w-100" onclick="hideReplyForm(<?php echo $msg['id']; ?>)">Cancel</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5>No Messages Found</h5>
                    <p class="text-muted">No contact messages have been received yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function showReplyForm(messageId) {
    // Hide all reply forms
    document.querySelectorAll('.reply-section').forEach(section => {
        section.classList.remove('show');
    });
    
    // Show selected reply form
    const replyForm = document.getElementById('reply-' + messageId);
    if (replyForm) {
        replyForm.classList.add('show');
        replyForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

function hideReplyForm(messageId) {
    const replyForm = document.getElementById('reply-' + messageId);
    if (replyForm) {
        replyForm.classList.remove('show');
    }
}
</script>

<?php include '../footer.php'; ?>