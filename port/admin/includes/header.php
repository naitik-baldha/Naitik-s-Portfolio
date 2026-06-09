<?php
ob_start();
/**
 * Admin Panel Header Include
 * Verifies sessions, manages side navigation links, and handles assets.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Global CSRF Protection for POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        http_response_code(403);
        die("Error: CSRF token validation failed. Please refresh the page and try again.");
    }
}

// Global CSRF Protection for state-changing GET requests
$action = $_GET['action'] ?? '';
$stateChangingActions = ['delete', 'mark_read', 'mark_unread', 'delete_image', 'delete_resume', 'delete_hero_bg'];
if (in_array($action, $stateChangingActions)) {
    if (!isset($_GET['csrf_token']) || $_GET['csrf_token'] !== $_SESSION['csrf_token']) {
        http_response_code(403);
        die("Error: CSRF token validation failed. Please refresh the page and try again.");
    }
}


$dbConfigPath = __DIR__ . '/../../config/db.php';
if (!file_exists($dbConfigPath)) {
    header('Location: ../install.php');
    exit;
}

require_once $dbConfigPath;

// Session Inactivity Timeout (30 Minutes = 1800s)
$timeout_duration = 1800;
if (isset($_SESSION['admin_id'])) {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $stmtTimeout = $pdo->prepare("INSERT INTO activity_logs (admin_id, action, details, ip_address) VALUES (?, 'Timeout', 'Session expired due to 30 mins inactivity', ?)");
            $stmtTimeout->execute([$_SESSION['admin_id'], $ip]);
        } catch (Exception $e) {}
        
        $_SESSION = [];
        session_destroy();
        header('Location: login.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

// Authentication check
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Administrative activity logging utility
function log_admin_activity($action, $details = null) {
    global $pdo;
    $admin_id = $_SESSION['admin_id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$admin_id, $action, $details, $ip]);
    } catch (PDOException $e) {}
}

// Fetch current page filename to mark links active
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Naitik Portfolio</title>
    
    <!-- Premium Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- CDNs -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Admin Styling (Inherits main tokens) -->
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

    <div class="admin-wrapper">
        <!-- Sidebar Navigation -->
        <aside class="admin-sidebar">
            <div class="sidebar-header d-flex justify-content-between align-items-center">
                <a href="dashboard.php" class="sidebar-logo text-decoration-none">
                    <span>N</span>aitik Admin
                </a>
            </div>
            
            <ul class="sidebar-menu">
                <li class="sidebar-item">
                    <a href="dashboard.php" class="sidebar-link <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i>Dashboard
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="profile.php" class="sidebar-link <?php echo $currentPage === 'profile.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user-circle"></i>Profile
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="skills.php" class="sidebar-link <?php echo $currentPage === 'skills.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tools"></i>Skills
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="projects.php" class="sidebar-link <?php echo $currentPage === 'projects.php' ? 'active' : ''; ?>">
                        <i class="fas fa-laptop-code"></i>Projects
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="certificates.php" class="sidebar-link <?php echo $currentPage === 'certificates.php' ? 'active' : ''; ?>">
                        <i class="fas fa-certificate"></i>Certificates
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="experiences.php" class="sidebar-link <?php echo $currentPage === 'experiences.php' ? 'active' : ''; ?>">
                        <i class="fas fa-briefcase"></i>Experience
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="education.php" class="sidebar-link <?php echo $currentPage === 'education.php' ? 'active' : ''; ?>">
                        <i class="fas fa-graduation-cap"></i>Education
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="future_projects.php" class="sidebar-link <?php echo $currentPage === 'future_projects.php' ? 'active' : ''; ?>">
                        <i class="fas fa-map-signs"></i>Roadmap
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="blogs.php" class="sidebar-link <?php echo $currentPage === 'blogs.php' ? 'active' : ''; ?>">
                        <i class="fas fa-blog"></i>Blogs
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="resources.php" class="sidebar-link <?php echo $currentPage === 'resources.php' ? 'active' : ''; ?>">
                        <i class="fas fa-folder-open"></i>Resources
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="social_links.php" class="sidebar-link <?php echo $currentPage === 'social_links.php' ? 'active' : ''; ?>">
                        <i class="fas fa-link"></i>Platforms
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="messages.php" class="sidebar-link <?php echo $currentPage === 'messages.php' ? 'active' : ''; ?>">
                        <i class="fas fa-envelope"></i>Messages
                        <?php
                        // Show unread message count
                        try {
                            $unreads = $pdo->query("SELECT COUNT(*) FROM messages WHERE is_read = 0")->fetchColumn();
                            if ($unreads > 0) {
                                echo '<span class="badge rounded-pill bg-danger ms-auto">' . $unreads . '</span>';
                            }
                        } catch (PDOException $e) {}
                        ?>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="analytics.php" class="sidebar-link <?php echo $currentPage === 'analytics.php' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar"></i>Analytics
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="settings.php" class="sidebar-link <?php echo $currentPage === 'settings.php' ? 'active' : ''; ?>">
                        <i class="fas fa-sliders-h"></i>Settings
                    </a>
                </li>
                <li class="sidebar-item mt-4 border-top pt-3">
                    <a href="logout.php?redirect=home" class="sidebar-link">
                        <i class="fas fa-external-link-alt"></i>View Website
                    </a>
                </li>

                <li class="sidebar-item">
                    <a href="logout.php" class="sidebar-link text-danger">
                        <i class="fas fa-sign-out-alt"></i>Logout
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Main Content Area -->
        <main class="admin-content">
            <header class="d-flex justify-content-between align-items-center mb-4 d-lg-none">
                <button id="sidebar-toggle" class="btn btn-outline-primary rounded-3">
                    <i class="fas fa-bars"></i> Menu
                </button>
                <a href="dashboard.php" class="sidebar-logo text-decoration-none">
                    <span>N</span>aitik Admin
                </a>
            </header>
