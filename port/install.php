<?php
/**
 * Installation Wizard for Naitik S. Baldha Personal Portfolio Website
 * Sets up 14 database tables, default admin, directory layout, and creates config/db.php.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$lockFile = __DIR__ . '/config/install.lock';
if (file_exists($lockFile)) {
    die('
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
        <title>Installation Locked - Naitik Portfolio</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
        <style>
            body {
                font-family: "Plus Jakarta Sans", sans-serif;
                background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .card {
                background: rgba(255, 255, 255, 0.85);
                backdrop-filter: blur(15px);
                border: 1px solid rgba(255, 255, 255, 0.6);
                border-radius: 20px;
                box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05);
            }
        </style>
    </head>
    <body>
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-6 text-center">
                    <div class="card p-5">
                        <div class="text-danger mb-4">
                            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-shield-lock" viewBox="0 0 16 16">
                              <path d="M5.338 1.59a61 61 0 0 0-2.837.856.481.481 0 0 0-.328.39c-.554 4.117.722 7.22 2.766 9.29 1.006 1.019 2.2 1.843 3.551 2.41a2 2 0 0 0 1.62 0c1.352-.567 2.545-1.39 3.551-2.41 2.044-2.07 3.32-5.173 2.766-9.29a.48.48 0 0 0-.328-.39 61 61 0 0 0-2.837-.856 2.2 2.2 0 0 0-1.603 0L8 1.913l-.424-.322a2.2 2.2 0 0 0-1.602 0zM7 6a1 1 0 0 1 2 0v1h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1h1zm1 3a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1"/>
                            </svg>
                        </div>
                        <h2 class="fw-bold mb-3" style="color: #1e293b;">Installation Locked</h2>
                        <p class="text-muted">The installation wizard has already run successfully. For security reasons, it is locked. To re-run the installation, delete the <code>config/install.lock</code> file.</p>
                        <a href="index.php" class="btn btn-primary px-4 py-2 mt-3 rounded-pill" style="background: linear-gradient(135deg, #3b82f6, #1d4ed8); border: none;">Go to Portfolio</a>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    ');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = trim($_POST['db_host']);
    $db_name = trim($_POST['db_name']);
    $db_user = trim($_POST['db_user']);
    $db_pass = $_POST['db_pass'];
    
    $admin_user = trim($_POST['admin_user']);
    $admin_email = trim($_POST['admin_email']);
    $admin_pass = $_POST['admin_pass'];
    
    if (empty($db_host) || empty($db_name) || empty($db_user) || empty($admin_user) || empty($admin_email) || empty($admin_pass)) {
        $error = 'All fields except Database Password are required.';
    } elseif (!filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($admin_pass) < 6) {
        $error = 'Administrator password must be at least 6 characters long.';
    } else {
        try {
            // Attempt Connection
            $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create Database if it doesn't exist
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$db_name`");
            
            // Create Folders
            $dirs = [
                'config',
                'uploads/profile',
                'uploads/resume',
                'uploads/projects',
                'uploads/certificates',
                'uploads/resources'
            ];
            foreach ($dirs as $dir) {
                if (!file_exists(__DIR__ . '/' . $dir)) {
                    mkdir(__DIR__ . '/' . $dir, 0755, true);
                }
            }
            
            // Define SQL Schema
            $queries = [
                "CREATE TABLE IF NOT EXISTS admins (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    username VARCHAR(50) NOT NULL UNIQUE,
                    email VARCHAR(100) NOT NULL UNIQUE,
                    password VARCHAR(255) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS profile (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(100) NOT NULL,
                    location VARCHAR(150) NOT NULL,
                    institute VARCHAR(255) NOT NULL,
                    university VARCHAR(255) NOT NULL,
                    course VARCHAR(150) NOT NULL,
                    status VARCHAR(100) NOT NULL,
                    slogan VARCHAR(255) NOT NULL,
                    logo VARCHAR(50) DEFAULT '[N]',
                    portfolio_name VARCHAR(100) DEFAULT \"Naitik's Portfolio\",
                    subtitle VARCHAR(255) DEFAULT \"Student • Developer • Cyber Security Learner\",
                    bio TEXT NULL,
                    profile_image VARCHAR(255) NULL,
                    resume_file VARCHAR(255) NULL,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS skills (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(100) NOT NULL,
                    icon VARCHAR(100) NOT NULL,
                    level INT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS projects (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(150) NOT NULL,
                    description TEXT NOT NULL,
                    technologies VARCHAR(255) NOT NULL,
                    image VARCHAR(255) NOT NULL,
                    github_link VARCHAR(255) NULL,
                    live_link VARCHAR(255) NULL,
                    source_code_file VARCHAR(255) NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS certificates (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(150) NOT NULL,
                    issuing_organization VARCHAR(150) NOT NULL,
                    issue_date DATE NOT NULL,
                    image VARCHAR(255) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS experiences (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    position VARCHAR(150) NOT NULL,
                    organization VARCHAR(150) NOT NULL,
                    duration VARCHAR(100) NOT NULL,
                    description TEXT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS future_projects (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(150) NOT NULL,
                    description TEXT NOT NULL,
                    status ENUM('Planned', 'Research', 'In Progress') NOT NULL DEFAULT 'Planned',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS resources (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    file_path VARCHAR(255) NOT NULL,
                    file_size VARCHAR(50) NOT NULL,
                    download_count INT DEFAULT 0,
                    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS social_links (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    platform_name VARCHAR(100) NOT NULL,
                    url VARCHAR(255) NOT NULL,
                    icon VARCHAR(100) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS messages (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(100) NOT NULL,
                    email VARCHAR(150) NOT NULL,
                    subject VARCHAR(150) NOT NULL,
                    message TEXT NOT NULL,
                    is_read TINYINT(1) DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS visitors (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    ip_hash VARCHAR(64) NOT NULL,
                    device_type VARCHAR(50) NOT NULL,
                    browser VARCHAR(50) NOT NULL,
                    os VARCHAR(50) NOT NULL,
                    first_visit TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    last_visit TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS downloads (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    item_type VARCHAR(50) NOT NULL,
                    item_id INT DEFAULT NULL,
                    ip_hash VARCHAR(64) NOT NULL,
                    downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS analytics (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    visitor_id INT NOT NULL,
                    page_url VARCHAR(255) NOT NULL,
                    referrer VARCHAR(255) DEFAULT NULL,
                    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
                
                "CREATE TABLE IF NOT EXISTS settings (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    setting_key VARCHAR(50) NOT NULL UNIQUE,
                    setting_value TEXT NULL,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

                "CREATE TABLE IF NOT EXISTS login_attempts (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    ip_address VARCHAR(45) NOT NULL,
                    attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

                "CREATE TABLE IF NOT EXISTS activity_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    admin_id INT NULL,
                    action VARCHAR(255) NOT NULL,
                    details TEXT NULL,
                    ip_address VARCHAR(45) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

                "CREATE TABLE IF NOT EXISTS education (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    degree VARCHAR(150) NOT NULL,
                    institution VARCHAR(150) NOT NULL,
                    duration VARCHAR(100) NOT NULL,
                    score VARCHAR(100) NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

                "CREATE TABLE IF NOT EXISTS blogs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(255) NOT NULL,
                    content TEXT NOT NULL,
                    image VARCHAR(255) NULL,
                    author VARCHAR(100) NOT NULL,
                    status VARCHAR(50) NOT NULL DEFAULT 'Published',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"
            ];
            
            // Execute Schemas
            foreach ($queries as $q) {
                $pdo->exec($q);
            }
            
            // Insert Default Profile Data
            $profileCount = $pdo->query("SELECT COUNT(*) FROM profile")->fetchColumn();
            if ($profileCount == 0) {
                $stmt = $pdo->prepare("INSERT INTO profile (name, location, institute, university, course, status, slogan, logo, portfolio_name, subtitle) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    'Naitik S. Baldha',
                    'Surat, Gujarat, India',
                    'Shree Swami Atmanand Saraswati Institute of Technology (SSASIT)',
                    'Gujarat Technological University (GTU)',
                    'Integrated M.Sc. IT',
                    'FY Completed',
                    '⚡ Building real projects & learning everyday',
                    '[N]',
                    "Naitik's Portfolio",
                    'Student • Developer • Cyber Security Learner'
                ]);
            }
            
            // Insert default settings
            $settingsList = [
                'site_title' => "Naitik's Portfolio",
                'site_description' => "Naitik S. Baldha - Student, Developer & Cyber Security Learner. Surat, Gujarat.",
                'site_keywords' => "Naitik S. Baldha, SSASIT, GTU, Integrated M.Sc. IT, Surat Developer, Portfolio",
                'footer_text' => "© 2026 Naitik S. Baldha. All Rights Reserved.",
                'contact_email' => $admin_email,
                'about_intro' => "I am Naitik S. Baldha, a developer and cyber security learner studying Integrated M.Sc. IT. I build functional web systems and focus on cyber security topics."
            ];
            
            $stmtSet = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
            foreach ($settingsList as $key => $val) {
                $stmtSet->execute([$key, $val]);
            }
            
            // Clear prior admins to start clean
            $pdo->exec("TRUNCATE TABLE admins");
            
            // Insert Admin
            $hashed_password = password_hash($admin_pass, PASSWORD_BCRYPT);
            $stmtAdmin = $pdo->prepare("INSERT INTO admins (username, email, password) VALUES (?, ?, ?)");
            $stmtAdmin->execute([$admin_user, $admin_email, $hashed_password]);
            
            // Write config/db.php
            $dbConfigContent = "<?php\n"
                             . "// Database Configuration File\n"
                             . "define('DB_HOST', '" . addslashes($db_host) . "');\n"
                             . "define('DB_NAME', '" . addslashes($db_name) . "');\n"
                             . "define('DB_USER', '" . addslashes($db_user) . "');\n"
                             . "define('DB_PASS', '" . addslashes($db_pass) . "');\n\n"
                             . "try {\n"
                             . "    \$pdo = new PDO(\"mysql:host=\" . DB_HOST . \";dbname=\" . DB_NAME . \";charset=utf8mb4\", DB_USER, DB_PASS);\n"
                             . "    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);\n"
                             . "    \$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);\n"
                             . "} catch (PDOException \$e) {\n"
                             . "    die(\"Database connection failed: \" . \$e->getMessage());\n"
                             . "}\n";
            
            file_put_contents(__DIR__ . '/config/db.php', $dbConfigContent);
            
            // Create lock file
            file_put_contents($lockFile, date('Y-m-d H:i:s'));
            
            $success = 'Installation completed successfully! You will be redirected shortly.';
            
            // Auto redirect
            header("refresh:3;url=index.php");
            
        } catch (PDOException $e) {
            $error = 'Database Connection Failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installer - Naitik Portfolio</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 0;
        }
        .installer-container {
            width: 100%;
            max-width: 650px;
        }
        .card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }
        .card-header {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: #ffffff;
            border: none;
            padding: 30px;
            text-align: center;
        }
        .form-control {
            border-radius: 12px;
            padding: 12px 16px;
            border: 1px solid #cbd5e1;
            font-size: 0.95rem;
            background-color: rgba(255, 255, 255, 0.5);
            transition: all 0.2s ease;
        }
        .form-control:focus {
            background-color: #ffffff;
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
        }
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border: none;
            padding: 14px;
            font-weight: 600;
            border-radius: 12px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(59, 130, 246, 0.3);
        }
        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 20px;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 8px;
        }
    </style>
</head>
<body>
    <div class="installer-container container">
        <div class="card">
            <div class="card-header">
                <h3 class="fw-bold m-0">Naitik Portfolio Installer</h3>
                <p class="m-0 mt-2 opacity-75">Setup database configuration & admin credentials</p>
            </div>
            <div class="card-body p-4 p-md-5">
                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-4 p-3 mb-4" role="alert">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-exclamation-triangle-fill me-2" viewBox="0 0 16 16">
                          <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5m.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>
                        </svg>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success rounded-4 p-3 mb-4" role="alert">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-check-circle-fill me-2" viewBox="0 0 16 16">
                          <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
                        </svg>
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <!-- Database Config Section -->
                    <div class="mb-4">
                        <h5 class="section-title">1. Database Configuration</h5>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-semibold">Database Host</label>
                            <input type="text" class="form-control" name="db_host" value="<?php echo isset($_POST['db_host']) ? htmlspecialchars($_POST['db_host']) : 'localhost'; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-semibold">Database Name</label>
                            <input type="text" class="form-control" name="db_name" placeholder="naitik_portfolio" value="<?php echo isset($_POST['db_name']) ? htmlspecialchars($_POST['db_name']) : ''; ?>" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Database User</label>
                                <input type="text" class="form-control" name="db_user" value="<?php echo isset($_POST['db_user']) ? htmlspecialchars($_POST['db_user']) : 'root'; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Database Password</label>
                                <input type="password" class="form-control" name="db_pass" value="<?php echo isset($_POST['db_pass']) ? htmlspecialchars($_POST['db_pass']) : ''; ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Administrator Config Section -->
                    <div class="mb-5">
                        <h5 class="section-title">2. Administrator Setup</h5>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-semibold">Admin Username</label>
                            <input type="text" class="form-control" name="admin_user" placeholder="admin" value="<?php echo isset($_POST['admin_user']) ? htmlspecialchars($_POST['admin_user']) : ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-semibold">Admin Email</label>
                            <input type="email" class="form-control" name="admin_email" placeholder="naitik@example.com" value="<?php echo isset($_POST['admin_email']) ? htmlspecialchars($_POST['admin_email']) : ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-semibold">Admin Password</label>
                            <input type="password" class="form-control" name="admin_pass" placeholder="At least 6 characters" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-3 text-uppercase letter-spacing-1">Initialize Portfolio Website</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
