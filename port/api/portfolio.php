<?php
/**
 * Dynamic AJAX Portfolio API
 * Fetches Projects, Certificates, and Resources based on search criteria and page index.
 */

header('Content-Type: application/json');

$dbConfigPath = __DIR__ . '/../config/db.php';
if (!file_exists($dbConfigPath)) {
    echo json_encode(['items' => [], 'total_pages' => 0, 'current_page' => 1]);
    exit;
}

require_once $dbConfigPath;

$action = $_GET['action'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = $_GET['search'] ?? '';

if ($page < 1) $page = 1;

// Define pagination limits
$limit = 6;
if ($action === 'resources') {
    $limit = 4; // Display in 2 columns
} elseif ($action === 'blogs') {
    $limit = 3; // Display in 3 columns
}

$offset = ($page - 1) * $limit;

try {
    $items = [];
    $total_records = 0;
    
    if ($action === 'projects') {
        if (!empty($search)) {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE name LIKE :s OR description LIKE :s OR technologies LIKE :s");
            $countStmt->execute([':s' => "%$search%"]);
            $total_records = $countStmt->fetchColumn();
            
            $dataStmt = $pdo->prepare("SELECT * FROM projects WHERE name LIKE :s OR description LIKE :s OR technologies LIKE :s ORDER BY id DESC LIMIT :limit OFFSET :offset");
            $dataStmt->bindValue(':s', "%$search%", PDO::PARAM_STR);
        } else {
            $total_records = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
            $dataStmt = $pdo->prepare("SELECT * FROM projects ORDER BY id DESC LIMIT :limit OFFSET :offset");
        }
    } elseif ($action === 'certificates') {
        if (!empty($search)) {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM certificates WHERE name LIKE :s OR issuing_organization LIKE :s");
            $countStmt->execute([':s' => "%$search%"]);
            $total_records = $countStmt->fetchColumn();
            
            $dataStmt = $pdo->prepare("SELECT * FROM certificates WHERE name LIKE :s OR issuing_organization LIKE :s ORDER BY id DESC LIMIT :limit OFFSET :offset");
            $dataStmt->bindValue(':s', "%$search%", PDO::PARAM_STR);
        } else {
            $total_records = $pdo->query("SELECT COUNT(*) FROM certificates")->fetchColumn();
            $dataStmt = $pdo->prepare("SELECT * FROM certificates ORDER BY id DESC LIMIT :limit OFFSET :offset");
        }
    } elseif ($action === 'resources') {
        if (!empty($search)) {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM resources WHERE name LIKE :s");
            $countStmt->execute([':s' => "%$search%"]);
            $total_records = $countStmt->fetchColumn();
            
            $dataStmt = $pdo->prepare("SELECT * FROM resources WHERE name LIKE :s ORDER BY id DESC LIMIT :limit OFFSET :offset");
            $dataStmt->bindValue(':s', "%$search%", PDO::PARAM_STR);
        } else {
            $total_records = $pdo->query("SELECT COUNT(*) FROM resources")->fetchColumn();
            $dataStmt = $pdo->prepare("SELECT * FROM resources ORDER BY id DESC LIMIT :limit OFFSET :offset");
        }
    } elseif ($action === 'blogs') {
        if (!empty($search)) {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM blogs WHERE status = 'Published' AND (title LIKE :s OR content LIKE :s)");
            $countStmt->execute([':s' => "%$search%"]);
            $total_records = $countStmt->fetchColumn();
            
            $dataStmt = $pdo->prepare("SELECT * FROM blogs WHERE status = 'Published' AND (title LIKE :s OR content LIKE :s) ORDER BY id DESC LIMIT :limit OFFSET :offset");
            $dataStmt->bindValue(':s', "%$search%", PDO::PARAM_STR);
        } else {
            $total_records = $pdo->query("SELECT COUNT(*) FROM blogs WHERE status = 'Published'")->fetchColumn();
            $dataStmt = $pdo->prepare("SELECT * FROM blogs WHERE status = 'Published' ORDER BY id DESC LIMIT :limit OFFSET :offset");
        }
    } else {
        echo json_encode(['error' => 'Invalid action']);
        exit;
    }
    
    // Bind variables for LIMIT and OFFSET securely (since limit/offset require integers in PDO)
    $dataStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $dataStmt->execute();
    
    $rawItems = $dataStmt->fetchAll();
    
    // Clean and sanitize string values for XSS protection
    foreach ($rawItems as $item) {
        $cleanItem = [];
        foreach ($item as $key => $val) {
            if ($key === 'upload_date' || $key === 'created_at') {
                $cleanItem[$key] = date('Y-m-d', strtotime($val));
            } else {
                $cleanItem[$key] = $val !== null ? htmlspecialchars($val) : '';
            }
        }
        $items[] = $cleanItem;
    }
    
    $total_pages = ceil($total_records / $limit);
    
    echo json_encode([
        'items' => $items,
        'total_pages' => (int)$total_pages,
        'current_page' => $page
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'items' => [],
        'total_pages' => 0,
        'current_page' => $page,
        'error' => $e->getMessage()
    ]);
}
?>
