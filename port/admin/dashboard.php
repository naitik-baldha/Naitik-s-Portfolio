<?php
/**
 * Admin Dashboard - Naitik S. Baldha Personal Portfolio
 * Main management dashboard showing system stats and recent messages.
 */

require_once 'includes/header.php';

try {
    // Fetch statistics
    $total_visitors = $pdo->query("SELECT COUNT(*) FROM visitors")->fetchColumn();
    $total_views = $pdo->query("SELECT COUNT(*) FROM analytics")->fetchColumn();
    $total_downloads = $pdo->query("SELECT COUNT(*) FROM downloads")->fetchColumn();
    $total_skills = $pdo->query("SELECT COUNT(*) FROM skills")->fetchColumn();
    $total_projects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
    $total_certificates = $pdo->query("SELECT COUNT(*) FROM certificates")->fetchColumn();
    $total_messages = $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
    $unread_messages = $pdo->query("SELECT COUNT(*) FROM messages WHERE is_read = 0")->fetchColumn();
    
    // Fetch recent messages (limit 5)
    $recent_messages = $pdo->query("SELECT * FROM messages ORDER BY id DESC LIMIT 5")->fetchAll();
    
    // Fetch profile status
    $profile_info = $pdo->query("SELECT name, location, course FROM profile LIMIT 1")->fetch();

} catch (PDOException $e) {
    die("Database Query Error: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Hello, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</h2>
        <p class="text-muted">Welcome to your portfolio administration control panel.</p>
    </div>
</div>

<!-- Stats Counter Grid -->
<div class="row g-4 mb-5">
    <div class="col-6 col-lg-3">
        <div class="admin-card stat-card h-100">
            <div class="stat-icon"><i class="fas fa-eye"></i></div>
            <div class="stat-value"><?php echo $total_visitors; ?></div>
            <div class="stat-label">Unique Visitors</div>
            <div class="text-muted small mt-1">Pageviews: <?php echo $total_views; ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="admin-card stat-card h-100">
            <div class="stat-icon" style="background-color: #fef3c7; color: #d97706;"><i class="fas fa-arrow-alt-circle-down"></i></div>
            <div class="stat-value"><?php echo $total_downloads; ?></div>
            <div class="stat-label">Downloads Tracked</div>
            <div class="text-muted small mt-1">Files & Resumes</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="admin-card stat-card h-100">
            <div class="stat-icon" style="background-color: #dbeafe; color: #2563eb;"><i class="fas fa-envelope"></i></div>
            <div class="stat-value"><?php echo $total_messages; ?></div>
            <div class="stat-label">Inbox Messages</div>
            <div class="text-danger small mt-1 fw-bold"><?php echo $unread_messages; ?> unread messages</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="admin-card stat-card h-100">
            <div class="stat-icon" style="background-color: #d1fae5; color: #059669;"><i class="fas fa-laptop-code"></i></div>
            <div class="stat-value"><?php echo $total_projects; ?></div>
            <div class="stat-label">Projects Published</div>
            <div class="text-muted small mt-1">Skills: <?php echo $total_skills; ?> | Certs: <?php echo $total_certificates; ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Messages Table -->
    <div class="col-xl-8">
        <div class="admin-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold m-0" style="color: #1e293b;">Recent Messages</h4>
                <a href="messages.php" class="btn btn-sm btn-outline-primary rounded-pill px-3">View All</a>
            </div>
            
            <?php if (empty($recent_messages)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="far fa-envelope-open fa-3x opacity-25 mb-3"></i>
                    <p class="m-0">Your inbox is clean! No messages received yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Sender</th>
                                <th>Subject</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_messages as $msg): ?>
                                <tr>
                                    <td>
                                        <?php if ($msg['is_read']): ?>
                                            <span class="badge bg-light text-muted border">Read</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">New</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold" style="color: #1e293b;"><?php echo htmlspecialchars($msg['name']); ?></div>
                                        <span class="small text-muted"><?php echo htmlspecialchars($msg['email']); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($msg['subject']); ?></td>
                                    <td class="small"><?php echo date('Y-m-d H:i', strtotime($msg['created_at'])); ?></td>
                                    <td>
                                        <a href="messages.php?action=view&id=<?php echo $msg['id']; ?>" class="btn-action btn-action-view" title="Read Message">
                                            <i class="far fa-eye"></i>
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

    <!-- Quick Profile Card -->
    <div class="col-xl-4">
        <div class="admin-card h-100">
            <h4 class="fw-bold mb-4" style="color: #1e293b;">Profile Summary</h4>
            <div class="text-center mb-4">
                <div class="bg-primary-light text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                    <i class="fas fa-user-shield fa-2x"></i>
                </div>
                <h5 class="fw-bold m-0"><?php echo htmlspecialchars($profile_info['name'] ?? 'Naitik S. Baldha'); ?></h5>
                <span class="text-muted small"><?php echo htmlspecialchars($profile_info['course'] ?? 'Integrated M.Sc. IT'); ?></span>
            </div>
            
            <div class="border-top pt-3">
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Location:</span>
                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($profile_info['location'] ?? 'Surat, Gujarat'); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3 small">
                    <span class="text-muted">Active Session:</span>
                    <span class="fw-semibold text-success">Secure SSL Session</span>
                </div>
                <a href="profile.php" class="btn btn-primary w-100 py-2 mt-2"><i class="fas fa-user-edit me-2"></i>Edit Profile Info</a>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
