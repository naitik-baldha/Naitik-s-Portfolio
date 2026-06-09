<?php
/**
 * Live Counters API Endpoint
 * Returns JSON object containing current counts for skills, projects, certificates, downloads, and visitors.
 */

header('Content-Type: application/json');

$dbConfigPath = __DIR__ . '/../config/db.php';
if (!file_exists($dbConfigPath)) {
    echo json_encode([
        'total_visitors' => 0,
        'desktop_visitors' => 0,
        'mobile_visitors' => 0,
        'tablet_visitors' => 0,
        'total_downloads' => 0,
        'total_skills' => 0,
        'total_projects' => 0,
        'total_certificates' => 0,
        'total_experiences' => 0,
        'last_update' => date('H:i:s')
    ]);
    exit;
}

require_once $dbConfigPath;

try {
    // 1. Total unique visitors
    $total_visitors = $pdo->query("SELECT COUNT(*) FROM visitors")->fetchColumn();
    
    // 2. Device breakdowns
    $desktop_visitors = $pdo->query("SELECT COUNT(*) FROM visitors WHERE device_type = 'Desktop'")->fetchColumn();
    $laptop_visitors = $pdo->query("SELECT COUNT(*) FROM visitors WHERE device_type = 'Laptop'")->fetchColumn();
    // Sum desktop + laptop as desktop visitors for the simple footer widgets if requested, or combine them
    $desktop_combined = $desktop_visitors + $laptop_visitors;
    
    $mobile_visitors = $pdo->query("SELECT COUNT(*) FROM visitors WHERE device_type = 'Mobile'")->fetchColumn();
    $tablet_visitors = $pdo->query("SELECT COUNT(*) FROM visitors WHERE device_type = 'Tablet'")->fetchColumn();
    
    // 3. Downloads
    $total_downloads = $pdo->query("SELECT COUNT(*) FROM downloads")->fetchColumn();
    
    // 4. Counts of entities
    $total_skills = $pdo->query("SELECT COUNT(*) FROM skills")->fetchColumn();
    $total_projects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
    $total_certificates = $pdo->query("SELECT COUNT(*) FROM certificates")->fetchColumn();
    $total_experiences = $pdo->query("SELECT COUNT(*) FROM experiences")->fetchColumn();
    
    echo json_encode([
        'total_visitors' => (int)$total_visitors,
        'desktop_visitors' => (int)$desktop_combined,
        'mobile_visitors' => (int)$mobile_visitors,
        'tablet_visitors' => (int)$tablet_visitors,
        'total_downloads' => (int)$total_downloads,
        'total_skills' => (int)$total_skills,
        'total_projects' => (int)$total_projects,
        'total_certificates' => (int)$total_certificates,
        'total_experiences' => (int)$total_experiences,
        'last_update' => date('H:i:s')
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database query failed']);
}
?>
