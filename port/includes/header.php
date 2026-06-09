<?php
/**
 * User Panel Header Include
 * Dynamic metadata loading, database state checks, and navigation layout.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbConfigPath = __DIR__ . '/../config/db.php';
if (!file_exists($dbConfigPath)) {
    header('Location: install.php');
    exit;
}

require_once $dbConfigPath;

// Fetch Profile Details
try {
    $profileQuery = $pdo->query("SELECT * FROM profile LIMIT 1");
    $profile = $profileQuery->fetch();
    
    // Fetch Settings
    $settingsQuery = $pdo->query("SELECT setting_key, setting_value FROM settings");
    $settings = [];
    while ($row = $settingsQuery->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    // Fetch counts for conditional navbar links
    $has_education = $pdo->query("SELECT COUNT(*) FROM education")->fetchColumn() > 0;
    $has_blogs = $pdo->query("SELECT COUNT(*) FROM blogs WHERE status = 'Published'")->fetchColumn() > 0;
} catch (PDOException $e) {
    $has_education = false;
    $has_blogs = false;
    die("Database Error. Please run the installer or check connection settings.");
}

// Maintenance Mode check
if (isset($settings['maintenance_mode']) && $settings['maintenance_mode'] === '1') {
    if (!isset($_SESSION['admin_id'])) {
        die('
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
            <title>Under Maintenance - ' . htmlspecialchars($settings['site_title'] ?? "Naitik's Portfolio") . '</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
            <style>
                body { font-family: "Plus Jakarta Sans", sans-serif; background: linear-gradient(135deg, #f8fafc 0%, #cbd5e1 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; text-align: center; }
                .card { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.6); border-radius: 24px; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.05); padding: 50px; max-width: 500px; }
            </style>
        </head>
        <body>
            <div class="card">
                <div class="text-warning mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-tools" viewBox="0 0 16 16">
                      <path d="M1 0 0 1l2.2 3.081a1 1 0 0 0 .815.419h.07a1 1 0 0 1 .708.293l2.675 2.675-2.617 2.654A3.003 3.003 0 0 0 3 13a3 3 0 1 0 5.878-.851l2.654-2.617.968.968a3.97 3.97 0 0 0 .261.272l1.39 1.39a1 1 0 0 0 1.414 0l.008-.008a1 1 0 0 0 0-1.414l-1.386-1.386a2.962 2.962 0 0 0-.273-.262l-.968-.968 2.617-2.654A3.003 3.003 0 0 0 13 3a3 3 0 1 0-5.878.851L4.468 6.468 1.793 3.793a1 1 0 0 1-.293-.708v-.071a1 1 0 0 0-.419-.814L1 0Zm8 10a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z"/>
                    </svg>
                </div>
                <h2 class="fw-bold mb-3" style="color: #1e293b;">Under Maintenance</h2>
                <p class="text-muted mb-0">We are currently updating our website. Please check back shortly!</p>
            </div>
        </body>
        </html>
        ');
    }
}

// Fallback values for safety
$site_title = htmlspecialchars($settings['site_title'] ?? "Naitik's Portfolio");
$site_desc = htmlspecialchars($settings['site_description'] ?? "Personal Portfolio for Naitik S. Baldha");
$site_keys = htmlspecialchars($settings['site_keywords'] ?? "Naitik S. Baldha, Portfolio, Student, Developer");
$logo_text = htmlspecialchars($profile['logo'] ?? '[N]');
$port_name = htmlspecialchars($profile['portfolio_name'] ?? "Naitik's Portfolio");
$profile_subtitle = htmlspecialchars($profile['subtitle'] ?? "Student • Developer • Cyber Security Learner");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $site_title; ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo $site_desc; ?>">
    <meta name="keywords" content="<?php echo $site_keys; ?>">
    <meta name="author" content="<?php echo htmlspecialchars($profile['name'] ?? 'Naitik S. Baldha'); ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo $site_title; ?>">
    <meta property="og:description" content="<?php echo $site_desc; ?>">
    <meta property="og:image" content="<?php echo !empty($profile['profile_image']) ? htmlspecialchars($profile['profile_image']) : 'assets/img/default-profile.png'; ?>">
    
    <!-- Premium Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- CSS CDNs -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    
    <!-- Custom Style Sheet -->
    <link rel="stylesheet" href="assets/css/style.css">

    <!-- Custom Favicon -->
    <?php if (!empty($settings['site_favicon'])): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($settings['site_favicon']); ?>">
    <?php endif; ?>

    <!-- Dynamic Theme Accent Colors override -->
    <?php if (!empty($settings['theme_primary_color'])): 
        $primaryColor = $settings['theme_primary_color'];
    ?>
    <style>
    :root {
        --color-primary: <?php echo $primaryColor; ?> !important;
        --color-primary-dark: <?php echo $primaryColor; ?>e0 !important;
        --color-primary-light: <?php echo $primaryColor; ?>10 !important;
        --primary-gradient: linear-gradient(135deg, <?php echo $primaryColor; ?> 0%, <?php echo $primaryColor; ?>cc 100%) !important;
        --primary-gradient-hover: linear-gradient(135deg, <?php echo $primaryColor; ?>cc 0%, <?php echo $primaryColor; ?>aa 100%) !important;
        --accent-gradient: linear-gradient(135deg, <?php echo $primaryColor; ?> 0%, <?php echo $primaryColor; ?>ee 100%) !important;
    }
    </style>
    <?php endif; ?>

    <!-- Google Analytics embed -->
    <?php if (!empty($settings['google_analytics_code'])) echo $settings['google_analytics_code']; ?>

    <!-- Custom Head Scripts Injection -->
    <?php if (!empty($settings['custom_header_scripts'])) echo $settings['custom_header_scripts']; ?>
</head>
<body>

    <div id="startup-loader">
        <div class="loader-logo d-flex align-items-center justify-content-center flex-column">
            <?php 
            $logo_display_type = $settings['logo_display_type'] ?? 'text';
            $site_logo_image = $settings['site_logo_image'] ?? '';
            if (($logo_display_type === 'image' || $logo_display_type === 'both') && !empty($site_logo_image)): ?>
                <img src="<?php echo htmlspecialchars($site_logo_image); ?>" alt="Logo" class="mb-2" style="max-height: 60px; object-fit: contain;">
            <?php endif; ?>
            <?php if ($logo_display_type === 'text' || $logo_display_type === 'both' || empty($site_logo_image)): ?>
                <div><?php echo $logo_text; ?></div>
            <?php endif; ?>
        </div>
        <div class="loader-progress-bar">
            <div class="loader-progress-line"></div>
        </div>
    </div>

    <!-- Sticky Navbar -->
    <?php if (($settings['show_header'] ?? '1') === '1'): ?>
    <nav class="navbar navbar-expand-lg navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand navbar-brand-custom d-flex align-items-center" href="#home">
                <?php if (($logo_display_type === 'image' || $logo_display_type === 'both') && !empty($site_logo_image)): ?>
                    <img src="<?php echo htmlspecialchars($site_logo_image); ?>" alt="Logo" class="site-logo-img me-2" style="max-height: 32px; object-fit: contain;">
                <?php endif; ?>
                <?php if ($logo_display_type === 'text' || $logo_display_type === 'both' || empty($site_logo_image)): ?>
                    <span><?php echo htmlspecialchars(substr($logo_text, 0, 1)); ?></span><?php echo htmlspecialchars(substr($logo_text, 1)); ?>
                <?php endif; ?>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom active" href="#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#skills">Skills</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#interests">Interests</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#projects">Projects</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#certificates">Certificates</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#experience">Experience</a>
                    </li>
                    <?php if ($has_education): ?>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#education">Education</a>
                    </li>
                    <?php endif; ?>
                    <?php if ($has_blogs): ?>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#blogs">Blogs</a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#platforms">Platforms</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#future-projects">Roadmap</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#contact">Contact</a>
                    </li>
                    <?php if (isset($_SESSION['admin_id'])): ?>
                    <li class="nav-item ms-lg-3 mt-3 mt-lg-0">
                        <a href="admin/dashboard.php" class="btn btn-sm btn-primary-custom rounded-pill px-4"><i class="fas fa-cog me-1"></i>Dashboard</a>
                    </li>
                    <?php else: ?>
                    <li class="nav-item ms-lg-3 mt-3 mt-lg-0">
                        <a href="admin/login.php" class="btn btn-sm btn-outline-primary rounded-pill px-4"><i class="fas fa-sign-in-alt me-1"></i>Admin Login</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <?php endif; ?>
