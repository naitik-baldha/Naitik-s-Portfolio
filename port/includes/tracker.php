<?php
/**
 * Visitor Tracking System
 * Tracks device, OS, browser, unique/returning visitors, and page views.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to parse User Agent
function parse_user_agent($ua) {
    $device = 'Other';
    $os = 'Other';
    $browser = 'Other';

    // 1. Detect OS
    if (preg_match('/windows|win32/i', $ua)) {
        $os = 'Windows';
    } elseif (preg_match('/android/i', $ua)) {
        $os = 'Android';
    } elseif (preg_match('/iphone|ipad|ipod/i', $ua)) {
        $os = 'iOS';
    } elseif (preg_match('/macintosh|mac os x/i', $ua)) {
        $os = 'macOS';
    } elseif (preg_match('/linux/i', $ua)) {
        $os = 'Linux';
    }

    // 2. Detect Device Type
    if (preg_match('/smart-tv|smarttv|googletv|appletv|hbbtv|nettv|webos|vizio|roku/i', $ua)) {
        $device = 'Smart TV';
    } elseif (preg_match('/ipad/i', $ua) || (preg_match('/android/i', $ua) && !preg_match('/mobile/i', $ua))) {
        $device = 'Tablet';
    } elseif (preg_match('/mobile|iphone|ipod|windows phone|blackberry|iemobile/i', $ua)) {
        $device = 'Mobile';
    } elseif (preg_match('/windows|macintosh|linux/i', $ua)) {
        // Differentiate Desktop and Laptop
        // Since both have Desktop OS, we can check for laptop specific strings or default.
        // A common way on shared web hosting is checking if battery API info is sent, 
        // or checking for specific laptop-like user agents, or defaulting to Desktop/Laptop.
        // Let's refine: if it's standard computer, check screen dimension clues or battery clues.
        // For pure UA, laptops and desktops are identical. We can designate Windows NT/Macintosh as "Desktop"
        // and if it's a known portable OS name like ChromeOS we label Laptop, or let's classify as "Laptop" 
        // if user agent doesn't indicate a large workstation, or we can look at device width via JS.
        // Let's default standard PCs to 'Desktop' and we can let JS override/update if it's a laptop,
        // or we can use standard Laptop/Desktop heuristics. Let's make "Desktop" the default PC, 
        // and we can also check for common laptop environments like Chromebooks ('CrOS') -> Laptop.
        if (preg_match('/cros/i', $ua)) {
            $device = 'Laptop';
        } else {
            $device = 'Desktop'; // Will be further refined if JS reports screen characteristics
        }
    }

    // 3. Detect Browser
    if (preg_match('/opera|opr/i', $ua)) {
        $browser = 'Opera';
    } elseif (preg_match('/edge|edg/i', $ua)) {
        $browser = 'Edge';
    } elseif (preg_match('/chrome/i', $ua)) {
        $browser = 'Chrome';
    } elseif (preg_match('/safari/i', $ua) && !preg_match('/chrome/i', $ua)) {
        $browser = 'Safari';
    } elseif (preg_match('/firefox/i', $ua)) {
        $browser = 'Firefox';
    }

    return [
        'device' => $device,
        'os' => $os,
        'browser' => $browser
    ];
}

// Check database file exists
$dbFile = __DIR__ . '/../config/db.php';
if (!file_exists($dbFile)) {
    return; // Don't run tracker if not installed
}

require_once $dbFile;

try {
    // Get IP Address safely
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    }
    
    // Hash IP with daily salt for privacy
    $salt = 'NaitikPortfolioSalt_2026';
    $ip_hash = hash('sha256', $ip . date('Y-m-d') . $salt);
    
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $parsedUA = parse_user_agent($ua);
    
    // Check if JS sent a laptop override
    if (isset($_SESSION['device_override'])) {
        $parsedUA['device'] = $_SESSION['device_override'];
    }
    
    // Check if visitor already exists for today
    $stmt = $pdo->prepare("SELECT id FROM visitors WHERE ip_hash = ? AND DATE(first_visit) = CURDATE() LIMIT 1");
    $stmt->execute([$ip_hash]);
    $visitor = $stmt->fetch();
    
    if ($visitor) {
        $visitor_id = $visitor['id'];
        // Update last visit
        $updateStmt = $pdo->prepare("UPDATE visitors SET last_visit = CURRENT_TIMESTAMP WHERE id = ?");
        $updateStmt->execute([$visitor_id]);
    } else {
        // New unique visitor today
        $insertStmt = $pdo->prepare("INSERT INTO visitors (ip_hash, device_type, browser, os, first_visit, last_visit) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)");
        $insertStmt->execute([
            $ip_hash,
            $parsedUA['device'],
            $parsedUA['browser'],
            $parsedUA['os']
        ]);
        $visitor_id = $pdo->lastInsertId();
    }
    
    // Log Page View in analytics table
    $page_url = $_SERVER['REQUEST_URI'] ?? '/';
    $referrer = $_SERVER['HTTP_REFERER'] ?? null;
    
    // Ignore direct AJAX calls to counters or download API in visitor logs to avoid bloated counts
    if (strpos($page_url, 'api/live_counters.php') === false && strpos($page_url, 'api/contact.php') === false) {
        $logStmt = $pdo->prepare("INSERT INTO analytics (visitor_id, page_url, referrer, viewed_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)");
        $logStmt->execute([$visitor_id, $page_url, $referrer]);
    }
    
    // Store visitor ID in session for reference
    $_SESSION['visitor_id'] = $visitor_id;
    
} catch (PDOException $e) {
    // Fail silently in production
}
?>
