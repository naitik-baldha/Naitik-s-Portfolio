<?php
/**
 * Contact Form API Handler
 * Handles validation, honeypot spam filter, math captcha verification, and DB inserts.
 */

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbConfigPath = __DIR__ . '/../config/db.php';
if (!file_exists($dbConfigPath)) {
    echo json_encode(['status' => 'error', 'message' => 'Database configuration is missing.']);
    exit;
}

require_once $dbConfigPath;

// Generate next captcha values for refresh
$n1 = rand(1, 9);
$n2 = rand(1, 9);
$nextSum = $n1 + $n2;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

// 1. Honeypot check (Spam bots usually fill all visible and invisible input fields)
if (!empty($_POST['website'])) {
    // Silently ignore or return success to trick spam bots
    echo json_encode([
        'status' => 'success',
        'message' => 'Thank you for your message!',
        'new_captcha' => ['n1' => $n1, 'n2' => $n2]
    ]);
    $_SESSION['math_captcha_sum'] = $nextSum;
    exit;
}

// 2. Validate Inputs
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');
$captcha = isset($_POST['captcha']) ? (int)$_POST['captcha'] : 0;

if (empty($name) || empty($email) || empty($subject) || empty($message)) {
    echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
    exit;
}

// 3. Captcha check
$expectedSum = isset($_SESSION['math_captcha_sum']) ? (int)$_SESSION['math_captcha_sum'] : null;
if ($expectedSum === null || $captcha !== $expectedSum) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Incorrect security answer. Please try again.',
        'new_captcha' => ['n1' => $n1, 'n2' => $n2]
    ]);
    // Regenerate to prevent brute forcing single captcha
    $_SESSION['math_captcha_sum'] = $nextSum;
    exit;
}

try {
    // 4. Save to Database
    $stmt = $pdo->prepare("INSERT INTO messages (name, email, subject, message, is_read, created_at) VALUES (?, ?, ?, ?, 0, CURRENT_TIMESTAMP)");
    $stmt->execute([$name, $email, $subject, $message]);
    
    // Reset Captcha for next submission
    $_SESSION['math_captcha_sum'] = $nextSum;
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Thank you! Your message has been received.',
        'new_captcha' => ['n1' => $n1, 'n2' => $n2]
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to store message. Please try again later.',
        'new_captcha' => ['n1' => $n1, 'n2' => $n2]
    ]);
}
?>
