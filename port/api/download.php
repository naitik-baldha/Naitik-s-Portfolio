<?php
/**
 * Safe File Downloader & Tracker
 * Streams uploads, increments counters, and logs download events.
 */

$dbConfigPath = __DIR__ . '/../config/db.php';
if (!file_exists($dbConfigPath)) {
    die("Installer configuration missing.");
}

require_once $dbConfigPath;

$type = $_GET['type'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Helper to compute IP hash
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
    $ip = $_SERVER['HTTP_CLIENT_IP'];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
}
$salt = 'NaitikPortfolioSalt_2026';
$ip_hash = hash('sha256', $ip . date('Y-m-d') . $salt);

try {
    $filePath = '';
    $fileName = '';
    $logType = '';
    $itemIdLog = null;
    
    if ($type === 'resume') {
        $stmt = $pdo->query("SELECT resume_file FROM profile LIMIT 1");
        $res = $stmt->fetch();
        if ($res && !empty($res['resume_file'])) {
            $filePath = __DIR__ . '/../' . $res['resume_file'];
            $fileName = basename($res['resume_file']);
            $logType = 'resume';
        }
    } elseif ($type === 'resource' && $id) {
        $stmt = $pdo->prepare("SELECT file_path, name FROM resources WHERE id = ?");
        $stmt->execute([$id]);
        $res = $stmt->fetch();
        if ($res && !empty($res['file_path'])) {
            $filePath = __DIR__ . '/../' . $res['file_path'];
            $fileName = basename($res['file_path']);
            $logType = 'resource';
            $itemIdLog = $id;
            
            // Increment download counter
            $upd = $pdo->prepare("UPDATE resources SET download_count = download_count + 1 WHERE id = ?");
            $upd->execute([$id]);
        }
    } elseif ($type === 'project' && $id) {
        $stmt = $pdo->prepare("SELECT source_code_file, name FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $res = $stmt->fetch();
        if ($res && !empty($res['source_code_file'])) {
            $filePath = __DIR__ . '/../' . $res['source_code_file'];
            $fileName = basename($res['source_code_file']);
            $logType = 'project_source';
            $itemIdLog = $id;
        }
    }
    
    // Validate File Existence and Path safety to prevent Directory Traversal
    if (empty($filePath) || !file_exists($filePath) || is_dir($filePath)) {
        http_response_code(404);
        die("Error: File not found or request is invalid.");
    }
    
    // Resolve absolute path to check it stays within uploads directory for security
    $realUploadsDir = realpath(__DIR__ . '/../uploads/');
    $realFilePath = realpath($filePath);
    
    if ($realFilePath === false || strpos($realFilePath, $realUploadsDir) !== 0) {
        http_response_code(403);
        die("Error: Access denied.");
    }
    
    // Log download event
    $logStmt = $pdo->prepare("INSERT INTO downloads (item_type, item_id, ip_hash, downloaded_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)");
    $logStmt->execute([$logType, $itemIdLog, $ip_hash]);
    
    // Clean output buffer
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    // Serve File with Appropriate Headers
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . addslashes($fileName) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($realFilePath));
    
    readfile($realFilePath);
    exit;
    
} catch (PDOException $e) {
    http_response_code(500);
    die("Database error occurred.");
}
?>
