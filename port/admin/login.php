<?php
/**
 * Admin Secure Login Page
 * Implements security sessions, password verification, and login rate limiting.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbConfigPath = __DIR__ . '/../config/db.php';
if (!file_exists($dbConfigPath)) {
    header('Location: ../install.php');
    exit;
}

require_once $dbConfigPath;

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// Initialize lockout states
$max_attempts = 5;
$failed_attempts = 0;
$lockout_active = false;

try {
    // Delete expired attempts (older than 15 minutes)
    $pdo->exec("DELETE FROM login_attempts WHERE attempt_time < NOW() - INTERVAL 15 MINUTE");
    
    // Count failed attempts for current IP
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address = ?");
    $stmtCount->execute([$ip]);
    $failed_attempts = (int)$stmtCount->fetchColumn();
} catch (PDOException $e) {
    // Fail silently, assume no limits
}

if ($failed_attempts >= $max_attempts) {
    $lockout_active = true;
    
    // Fetch earliest attempt within 15 minutes to calculate remaining lock time
    try {
        $stmtTime = $pdo->prepare("SELECT MIN(attempt_time) FROM login_attempts WHERE ip_address = ?");
        $stmtTime->execute([$ip]);
        $earliest_time = strtotime($stmtTime->fetchColumn() ?? '');
        $timeLeft = 900 - (time() - $earliest_time);
        if ($timeLeft > 0) {
            $error = 'Too many failed attempts. This IP is temporarily locked out. Please try again in ' . ceil($timeLeft / 60) . ' minutes.';
        } else {
            // Clean up expired lockout
            $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute([$ip]);
            $failed_attempts = 0;
            $lockout_active = false;
        }
    } catch (PDOException $e) {
        $error = 'Temporarily locked out due to multiple failed login attempts.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$lockout_active) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Both username and password are required.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? OR email = ? LIMIT 1");
            $stmt->execute([$username, $username]);
            $admin = $stmt->fetch();
            
            if ($admin && password_verify($password, $admin['password'])) {
                // Clear attempts on success
                $stmtClear = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
                $stmtClear->execute([$ip]);
                
                // Log successful action
                $stmtLog = $pdo->prepare("INSERT INTO activity_logs (admin_id, action, details, ip_address) VALUES (?, 'Login', 'Administrator login successful', ?)");
                $stmtLog->execute([$admin['id'], $ip]);
                
                // Login Success
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['last_activity'] = time();
                
                header('Location: dashboard.php?login_success=1');
                exit;
            } else {
                // Log failed attempt in DB
                $stmtFail = $pdo->prepare("INSERT INTO login_attempts (ip_address) VALUES (?)");
                $stmtFail->execute([$ip]);
                $failed_attempts++;
                
                // Log audit trail
                $stmtLogAudit = $pdo->prepare("INSERT INTO activity_logs (admin_id, action, details, ip_address) VALUES (NULL, 'Failed Login', ?, ?)");
                $stmtLogAudit->execute(["Failed login attempt for user: " . substr($username, 0, 50), $ip]);
                
                $remaining = $max_attempts - $failed_attempts;
                if ($remaining <= 0) {
                    $error = 'Too many failed attempts. Lockout activated for 15 minutes.';
                } else {
                    $error = 'Invalid username or password. (' . $remaining . ' attempts remaining before lockout)';
                }
            }
        } catch (PDOException $e) {
            $error = 'An error occurred during authentication.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Naitik Portfolio</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-login-body">
    <div class="login-card">
        <div class="login-header">
            <div class="login-logo"><span>[N]</span> Portfolio</div>
            <p class="text-muted small">Enter credentials to access the admin dashboard</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger rounded-4 p-3 mb-4 small" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['timeout'])): ?>
            <div class="alert alert-warning rounded-4 p-3 mb-4 small" role="alert">
                <i class="fas fa-info-circle me-2"></i>
                Your session has expired due to 30 minutes of inactivity.
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-4">
                <label class="form-label text-muted small fw-bold text-uppercase">Username or Email</label>
                <input type="text" class="form-control rounded-3 py-3" name="username" placeholder="Username or email" required <?php echo $failed_attempts >= $max_attempts ? 'disabled' : ''; ?>>
            </div>
            
            <div class="mb-4">
                <label class="form-label text-muted small fw-bold text-uppercase">Password</label>
                <input type="password" class="form-control rounded-3 py-3" name="password" placeholder="Password" required <?php echo $failed_attempts >= $max_attempts ? 'disabled' : ''; ?>>
            </div>
            
            <button type="submit" class="btn btn-primary w-100 py-3 text-uppercase letter-spacing-1 fw-bold mt-2" <?php echo $failed_attempts >= $max_attempts ? 'disabled' : ''; ?> id="login-submit-btn">
                <i class="fas fa-sign-in-alt me-2"></i>Sign In
            </button>
            
            <div id="login-loader" class="text-center mt-3 d-none">
                <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
                <span class="small text-muted ms-2">Verifying credentials...</span>
            </div>
            
            <div class="text-center mt-4">
                <a href="../index.php" class="text-muted small text-decoration-none"><i class="fas fa-arrow-left me-1"></i>Back to Website</a>
            </div>
        </form>
    </div>
</body>
</html>
