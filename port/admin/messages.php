<?php
/**
 * Messages Inbox Manager - Naitik S. Baldha Personal Portfolio
 * Allows reading, deleting, and marking messages read/unread.
 */

require_once 'includes/header.php';

$message = '';
$messageType = '';

$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Handle Mark Read / Unread / Delete
if ($id) {
    if ($action === 'mark_read') {
        try {
            $stmtName = $pdo->prepare("SELECT name FROM messages WHERE id = ?");
            $stmtName->execute([$id]);
            $sender = $stmtName->fetchColumn();
            
            $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
            $stmt->execute([$id]);
            log_admin_activity('Mark Message Read', 'Marked message from ' . ($sender ?: $id) . ' as read');
            header("Location: messages.php");
            exit;
        } catch (PDOException $e) {
            $message = 'DB Error: ' . $e->getMessage();
            $messageType = 'danger';
        }
    } elseif ($action === 'mark_unread') {
        try {
            $stmtName = $pdo->prepare("SELECT name FROM messages WHERE id = ?");
            $stmtName->execute([$id]);
            $sender = $stmtName->fetchColumn();
            
            $stmt = $pdo->prepare("UPDATE messages SET is_read = 0 WHERE id = ?");
            $stmt->execute([$id]);
            log_admin_activity('Mark Message Unread', 'Marked message from ' . ($sender ?: $id) . ' as unread');
            header("Location: messages.php");
            exit;
        } catch (PDOException $e) {
            $message = 'DB Error: ' . $e->getMessage();
            $messageType = 'danger';
        }
    } elseif ($action === 'delete') {
        try {
            $stmtName = $pdo->prepare("SELECT name FROM messages WHERE id = ?");
            $stmtName->execute([$id]);
            $sender = $stmtName->fetchColumn();
            
            $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
            $stmt->execute([$id]);
            log_admin_activity('Delete Message', 'Removed message from ' . ($sender ?: $id));
            header("Location: messages.php");
            exit;
        } catch (PDOException $e) {
            $message = 'DB Error: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// Fetch single message detail
$readMsg = null;
if ($action === 'view' && $id) {
    try {
        $stmtName = $pdo->prepare("SELECT name FROM messages WHERE id = ?");
        $stmtName->execute([$id]);
        $sender = $stmtName->fetchColumn();
        
        // Automatically mark as read when viewed
        $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?")->execute([$id]);
        log_admin_activity('View Message', 'Opened message from ' . ($sender ?: $id));
        
        $stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ?");
        $stmt->execute([$id]);
        $readMsg = $stmt->fetch();
    } catch (PDOException $e) {
        die("Error fetching message.");
    }
}

// Fetch all messages
try {
    $messages = $pdo->query("SELECT * FROM messages ORDER BY id DESC")->fetchAll();
} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Contact Form Inbox</h2>
        <p class="text-muted">Read and manage messages received from your portfolio contact page.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show rounded-4 p-3 mb-4" role="alert">
        <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Read Message Details panel -->
    <?php if ($readMsg): ?>
        <div class="col-12">
            <div class="admin-card border-primary-light">
                <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
                    <div>
                        <h4 class="fw-bold mb-1" style="color: #1e293b;"><?php echo htmlspecialchars($readMsg['subject']); ?></h4>
                        <span class="text-muted small">From: <strong><?php echo htmlspecialchars($readMsg['name']); ?></strong> (<?php echo htmlspecialchars($readMsg['email']); ?>)</span>
                    </div>
                    <div class="text-end">
                        <span class="small text-muted d-block"><i class="far fa-clock me-1"></i><?php echo date('Y-m-d H:i:s', strtotime($readMsg['created_at'])); ?></span>
                        <div class="mt-2">
                            <a href="messages.php?action=mark_unread&id=<?php echo $readMsg['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn btn-sm btn-outline-secondary me-1">Mark Unread</a>
                            <a href="messages.php?action=delete&id=<?php echo $readMsg['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn btn-sm btn-danger confirm-delete">Delete</a>
                            <a href="messages.php" class="btn btn-sm btn-light border ms-1">Close Reader</a>
                        </div>
                    </div>
                </div>
                <div class="p-3 bg-light rounded-4 text-dark" style="white-space: pre-wrap; line-height: 1.7; min-height: 150px; font-size: 0.98rem;"><?php echo htmlspecialchars($readMsg['message']); ?></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Message Lists -->
    <div class="col-12">
        <div class="admin-card">
            <h5 class="fw-bold mb-4">Inbox Messages</h5>
            
            <?php if (empty($messages)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="far fa-envelope-open fa-4x opacity-25 mb-3"></i>
                    <p class="m-0">Your inbox is empty.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Sender</th>
                                <th>Subject</th>
                                <th>Snippet</th>
                                <th>Received Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $msg): ?>
                                <tr class="<?php echo $msg['is_read'] ? '' : 'table-light fw-bold'; ?>">
                                    <td>
                                        <?php if ($msg['is_read']): ?>
                                            <span class="badge bg-light text-muted border">Read</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">New</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="text-dark"><?php echo htmlspecialchars($msg['name']); ?></div>
                                        <span class="small text-muted"><?php echo htmlspecialchars($msg['email']); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($msg['subject']); ?></td>
                                    <td class="small text-muted" style="max-width: 250px;">
                                        <div class="text-truncate"><?php echo htmlspecialchars($msg['message']); ?></div>
                                    </td>
                                    <td class="small"><?php echo date('Y-m-d H:i', strtotime($msg['created_at'])); ?></td>
                                    <td>
                                        <a href="messages.php?action=view&id=<?php echo $msg['id']; ?>" class="btn-action btn-action-view" title="Read Message">
                                            <i class="far fa-eye"></i>
                                        </a>
                                        <?php if ($msg['is_read']): ?>
                                            <a href="messages.php?action=mark_unread&id=<?php echo $msg['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn-action" title="Mark Unread">
                                                <i class="fas fa-envelope-open"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="messages.php?action=mark_read&id=<?php echo $msg['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn-action btn-action-edit" title="Mark Read">
                                                <i class="fas fa-envelope"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="messages.php?action=delete&id=<?php echo $msg['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn-action btn-action-delete confirm-delete" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
