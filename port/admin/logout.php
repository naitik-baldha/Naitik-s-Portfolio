<?php
/**
 * Admin Secure Logout
 * Destroys administrative sessions, records the activity audit trail, and redirects.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbConfigPath = __DIR__ . '/../config/db.php';
if (file_exists($dbConfigPath) && isset($_SESSION['admin_id'])) {
    require_once $dbConfigPath;
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $stmt = $pdo->prepare("INSERT INTO activity_logs (admin_id, action, details, ip_address) VALUES (?, 'Logout', 'Administrator logged out successfully', ?)");
        $stmt->execute([$_SESSION['admin_id'], $ip]);
    } catch (Exception $e) {
        // Fail silently
    }
}

// Clear all session data
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

$redirect = $_GET['redirect'] ?? 'login';
if ($redirect === 'home') {
    header('Location: ../index.php');
} else {
    header('Location: login.php?logged_out=1');
}
exit;

?>
