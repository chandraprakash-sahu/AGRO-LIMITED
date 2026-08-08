<?php
require_once 'config.php';
checkAuth();

// ----------------------------------------------------
// PROCESS REQUESTS BEFORE ANY HTML OUTPUT
// ----------------------------------------------------

// Delete message
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM contact_tbl WHERE id = ?");
    if ($stmt->execute([$id])) {
        $_SESSION['success'] = "Message deleted successfully.";
    } else {
        $_SESSION['error'] = "Failed to delete message.";
    }
    header("Location: contact.php");
    exit();
}

// Mark message as read
if (isset($_GET['mark_read'])) {
    $id = intval($_GET['mark_read']);
    $stmt = $pdo->prepare("UPDATE contact_tbl SET status='read' WHERE id=?");
    if ($stmt->execute([$id])) {
        $_SESSION['success'] = "Message marked as read.";
    } else {
        $_SESSION['error'] = "Failed to update status.";
    }
    header("Location: contact.php");
    exit();
}

$page_title = "Contact Messages";
include 'header.php';

// Fetch all messages
$stmt = $pdo->query("SELECT * FROM contact_tbl ORDER BY created_at DESC");
$messages = $stmt->fetchAll();

// Count unread
$unread_count = $pdo->query("SELECT COUNT(*) FROM contact_tbl WHERE status='unread'")->fetchColumn();
?>

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4>Contact Messages</h4>
            <p class="text-muted mb-0">Manage customer inquiries</p>
        </div>
        <?php if ($unread_count > 0): ?>
            <span class="badge bg-danger">
                <i class="fas fa-envelope"></i> <?php echo $unread_count; ?> Unread
            </span>
        <?php endif; ?>
    </div>

    <!-- Alerts -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">

            <?php if (count($messages) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($messages as $msg): ?>
                                <tr class="<?php echo $msg['status'] == 'unread' ? 'table-warning' : ''; ?>">
                                    <td><?php echo $msg['id']; ?></td>

                                    <td><strong><?php echo htmlspecialchars($msg['username']); ?></strong></td>

                                    <td>
                                        <a href="tel:<?php echo $msg['phone_no']; ?>">
                                            <?php echo htmlspecialchars($msg['phone_no']); ?>
                                        </a>
                                    </td>

                                    <td>
                                        <?php if (!empty($msg['email'])): ?>
                                            <a href="mailto:<?php echo $msg['email']; ?>">
                                                <?php echo htmlspecialchars($msg['email']); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">No email</span>
                                        <?php endif; ?>
                                    </td>

                                    <td><?php echo htmlspecialchars($msg['topic']); ?></td>

                                    <td>
                                        <span title="<?php echo htmlspecialchars($msg['msg']); ?>">
                                            <?php echo strlen($msg['msg']) > 50 ? substr($msg['msg'], 0, 50).'...' : htmlspecialchars($msg['msg']); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge <?php echo $msg['status']=='unread'?'bg-warning':'bg-success'; ?>">
                                            <?php echo ucfirst($msg['status']); ?>
                                        </span>
                                    </td>

                                    <td><?php echo date("M j, Y g:i A", strtotime($msg['created_at'])); ?></td>

                                    <td>
                                        <div class="btn-group">
                                            <!-- View Button -->
                                            <button 
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#viewModal"
                                                data-id="<?php echo $msg['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($msg['username']); ?>"
                                                data-phone="<?php echo htmlspecialchars($msg['phone_no']); ?>"
                                                data-email="<?php echo htmlspecialchars($msg['email']); ?>"
                                                data-topic="<?php echo htmlspecialchars($msg['topic']); ?>"
                                                data-msg="<?php echo htmlspecialchars($msg['msg']); ?>"
                                                data-date="<?php echo date("M j, Y g:i A", strtotime($msg['created_at'])); ?>"
                                                data-status="<?php echo $msg['status']; ?>"
                                            >
                                                <i class="fas fa-eye"></i>
                                            </button>

                                            <!-- Mark Read -->
                                            <?php if ($msg['status']=='unread'): ?>
                                                <a href="contact.php?mark_read=<?php echo $msg['id']; ?>"
                                                    class="btn btn-sm btn-outline-success">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            <?php endif; ?>

                                            <!-- Delete -->
                                            <a href="contact.php?delete=<?php echo $msg['id']; ?>"
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Delete this message?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>

                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-envelope fa-3x text-muted mb-3"></i>
                    <h3>No Contact Messages</h3>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>


<!-- ===================================================== -->
<!-- SINGLE GLOBAL MODAL (no lag) -->
<!-- ===================================================== -->

<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Message Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <p><strong>Name:</strong> <span id="m_name"></span></p>

                <p><strong>Phone:</strong> 
                    <a id="m_phone" href=""></a>
                </p>

                <p><strong>Email:</strong> 
                    <a id="m_email" href=""></a>
                </p>

                <p><strong>Date:</strong> <span id="m_date"></span></p>

                <p><strong>Subject:</strong> <span id="m_topic"></span></p>

                <div class="card mt-3">
                    <div class="card-body" id="m_msg"></div>
                </div>

            </div>

            <div class="modal-footer">

                <a id="m_mark_read" href="" class="btn btn-success d-none">
                    <i class="fas fa-check"></i> Mark as Read
                </a>

                <a id="m_whatsapp" href="" class="btn btn-success" target="_blank">
                    <i class="fab fa-whatsapp"></i> WhatsApp Reply
                </a>

                <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>

            </div>

        </div>
    </div>
</div>


<script>
// Load message into modal
document.addEventListener("click", function(e) {
    let btn = e.target.closest("[data-bs-target='#viewModal']");
    if (!btn) return;

    document.getElementById("m_name").innerText = btn.dataset.name;
    document.getElementById("m_phone").innerText = btn.dataset.phone;
    document.getElementById("m_phone").href = "tel:" + btn.dataset.phone;

    if (btn.dataset.email) {
        document.getElementById("m_email").innerText = btn.dataset.email;
        document.getElementById("m_email").href = "mailto:" + btn.dataset.email;
    } else {
        document.getElementById("m_email").innerText = "No email";
        document.getElementById("m_email").href = "#";
    }

    document.getElementById("m_date").innerText = btn.dataset.date;
    document.getElementById("m_topic").innerText = btn.dataset.topic;
    document.getElementById("m_msg").innerText = btn.dataset.msg;

    // Mark as read button
    let markBtn = document.getElementById("m_mark_read");
    if (btn.dataset.status === "unread") {
        markBtn.classList.remove("d-none");
        markBtn.href = "contact.php?mark_read=" + btn.dataset.id;
    } else {
        markBtn.classList.add("d-none");
    }

    // WhatsApp link
    document.getElementById("m_whatsapp").href =
        "https://wa.me/" + btn.dataset.phone + "?text=" +
        encodeURIComponent("Hi " + btn.dataset.name + ", regarding your inquiry: " + btn.dataset.topic);
});
</script>

<?php include 'footer.php'; ?>
