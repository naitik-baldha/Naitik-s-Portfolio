<?php
/**
 * Profile Management - Naitik S. Baldha Personal Portfolio
 * Allows the admin to edit personal information, slogan, biography, resume, and profile image.
 */

require_once 'includes/header.php';

$message = '';
$messageType = '';

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($action)) {
    if ($action === 'delete_image') {
        try {
            $currImg = $pdo->query("SELECT profile_image FROM profile WHERE id = 1")->fetchColumn();
            if ($currImg && file_exists(__DIR__ . '/../' . $currImg)) {
                unlink(__DIR__ . '/../' . $currImg);
            }
            $pdo->query("UPDATE profile SET profile_image = NULL WHERE id = 1");
            log_admin_activity('Delete Profile Photo', 'Removed profile photo');
            header("Location: profile.php?profile_updated=1");
            exit;
        } catch (PDOException $e) {
            $message = 'Database update failed: ' . $e->getMessage();
            $messageType = 'danger';
        }
    } elseif ($action === 'delete_resume') {
        try {
            $currRes = $pdo->query("SELECT resume_file FROM profile WHERE id = 1")->fetchColumn();
            if ($currRes && file_exists(__DIR__ . '/../' . $currRes)) {
                unlink(__DIR__ . '/../' . $currRes);
            }
            $pdo->query("UPDATE profile SET resume_file = NULL WHERE id = 1");
            $pdo->query("DELETE FROM settings WHERE setting_key = 'resume_uploaded_at'");
            log_admin_activity('Delete Resume', 'Removed curriculum vitae document');
            header("Location: profile.php?profile_updated=1");
            exit;
        } catch (PDOException $e) {
            $message = 'Database update failed: ' . $e->getMessage();
            $messageType = 'danger';
        }
    } elseif ($action === 'delete_hero_bg') {
        try {
            $prevBg = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'hero_bg_image'")->fetchColumn();
            if ($prevBg && file_exists(__DIR__ . '/../' . $prevBg)) {
                unlink(__DIR__ . '/../' . $prevBg);
            }
            $pdo->query("DELETE FROM settings WHERE setting_key = 'hero_bg_image'");
            log_admin_activity('Delete Hero Background', 'Removed hero background image');
            header("Location: profile.php?profile_updated=1");
            exit;
        } catch (PDOException $e) {
            $message = 'Database update failed: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// Handle Profile Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        // Text Fields
        $name = trim($_POST['name']);
        $location = trim($_POST['location']);
        $institute = trim($_POST['institute']);
        $university = trim($_POST['university']);
        $course = trim($_POST['course']);
        $status = trim($_POST['status']);
        $slogan = trim($_POST['slogan']);
        $logo = trim($_POST['logo']);
        $portfolio_name = trim($_POST['portfolio_name']);
        $subtitle = trim($_POST['subtitle']);
        $bio = trim($_POST['bio']);
        $profile_image_shape = $_POST['profile_image_shape'] ?? 'circle';
        
        if (empty($name) || empty($location) || empty($institute) || empty($university) || empty($course) || empty($status) || empty($slogan)) {
            $message = 'All profile fields are required.';
            $messageType = 'danger';
        } else {
            try {
                // Update profile table
                $stmt = $pdo->prepare("UPDATE profile SET name = ?, location = ?, institute = ?, university = ?, course = ?, status = ?, slogan = ?, logo = ?, portfolio_name = ?, subtitle = ?, bio = ? WHERE id = 1");
                $stmt->execute([$name, $location, $institute, $university, $course, $status, $slogan, $logo, $portfolio_name, $subtitle, $bio]);
                
                // Update profile shape setting
                $shapeStmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('profile_image_shape', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $shapeStmt->execute([$profile_image_shape, $profile_image_shape]);
                
                log_admin_activity('Update Profile', 'Updated personal profile fields');
                header("Location: profile.php?profile_updated=1");
                exit;
            } catch (PDOException $e) {
                $message = 'Database update failed: ' . $e->getMessage();
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'upload_image') {
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $res = secure_upload($_FILES['profile_image'], 'uploads/profile', ['jpg', 'jpeg', 'png']);
            if ($res['status'] === 'success') {
                try {
                    // Fetch current image to delete it and save space
                    $currImg = $pdo->query("SELECT profile_image FROM profile WHERE id = 1")->fetchColumn();
                    if ($currImg && file_exists(__DIR__ . '/../' . $currImg)) {
                        unlink(__DIR__ . '/../' . $currImg);
                    }
                    
                    $stmt = $pdo->prepare("UPDATE profile SET profile_image = ? WHERE id = 1");
                    $stmt->execute([$res['file_path']]);
                    
                    log_admin_activity('Upload Profile Photo', 'Uploaded new profile photo');
                    header("Location: profile.php?profile_updated=1");
                    exit;
                } catch (PDOException $e) {
                    $message = 'Database update failed: ' . $e->getMessage();
                    $messageType = 'danger';
                }
            } else {
                $message = $res['message'];
                $messageType = 'danger';
            }
        } else {
            $message = 'Please select a valid image file.';
            $messageType = 'danger';
        }
    } elseif ($action === 'upload_resume') {
        if (isset($_FILES['resume_file']) && $_FILES['resume_file']['error'] === UPLOAD_ERR_OK) {
            $res = secure_upload($_FILES['resume_file'], 'uploads/resume', ['pdf', 'docx']);
            if ($res['status'] === 'success') {
                try {
                    // Delete prior resume
                    $currRes = $pdo->query("SELECT resume_file FROM profile WHERE id = 1")->fetchColumn();
                    if ($currRes && file_exists(__DIR__ . '/../' . $currRes)) {
                        unlink(__DIR__ . '/../' . $currRes);
                    }
                    
                    $stmt = $pdo->prepare("UPDATE profile SET resume_file = ? WHERE id = 1");
                    $stmt->execute([$res['file_path']]);
                    
                    // Track upload date in settings table
                    $uploadTime = date('Y-m-d H:i:s');
                    $settStmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('resume_uploaded_at', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                    $settStmt->execute([$uploadTime, $uploadTime]);
                    
                    log_admin_activity('Upload Resume', 'Uploaded new curriculum vitae document');
                    header("Location: profile.php?profile_updated=1");
                    exit;
                } catch (PDOException $e) {
                    $message = 'Database update failed: ' . $e->getMessage();
                    $messageType = 'danger';
                }
            } else {
                $message = $res['message'];
                $messageType = 'danger';
            }
        } else {
            $message = 'Please select a valid document file.';
            $messageType = 'danger';
        }
    } elseif ($action === 'upload_hero_bg') {
        if (isset($_FILES['hero_bg_image']) && $_FILES['hero_bg_image']['error'] === UPLOAD_ERR_OK) {
            $res = secure_upload($_FILES['hero_bg_image'], 'uploads/profile', ['jpg', 'jpeg', 'png']);
            if ($res['status'] === 'success') {
                try {
                    $prevBg = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'hero_bg_image'")->fetchColumn();
                    if ($prevBg && file_exists(__DIR__ . '/../' . $prevBg)) {
                        unlink(__DIR__ . '/../' . $prevBg);
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('hero_bg_image', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                    $stmt->execute([$res['file_path'], $res['file_path']]);
                    
                    log_admin_activity('Upload Hero Background', 'Uploaded new hero section background image');
                    header("Location: profile.php?profile_updated=1");
                    exit;
                } catch (PDOException $e) {
                    $message = 'Database update failed: ' . $e->getMessage();
                    $messageType = 'danger';
                }
            } else {
                $message = $res['message'];
                $messageType = 'danger';
            }
        } else {
            $message = 'Please select a valid image file.';
            $messageType = 'danger';
        }
    } elseif ($action === 'change_credentials') {
        $new_username = trim($_POST['new_username'] ?? '');
        $new_email = trim($_POST['new_email'] ?? '');
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $current_password = $_POST['current_password'] ?? '';
        
        if (empty($new_username) || empty($new_email) || empty($current_password)) {
            $message = 'Username, email, and current password are required.';
            $messageType = 'danger';
        } else {
            try {
                // Fetch the current admin details to verify password
                $admin_id = $_SESSION['admin_id'];
                $stmtAdmin = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
                $stmtAdmin->execute([$admin_id]);
                $admin = $stmtAdmin->fetch();
                
                if (!$admin || !password_verify($current_password, $admin['password'])) {
                    $message = 'Credentials update failed: Current password is incorrect.';
                    $messageType = 'danger';
                    log_admin_activity('Change Credentials Attempt', 'Failed current password verification');
                } else {
                    $update_password = false;
                    if (!empty($new_password)) {
                        if ($new_password !== $confirm_password) {
                            $message = 'New password confirmation does not match.';
                            $messageType = 'danger';
                        } else {
                            $update_password = true;
                            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                        }
                    }
                    
                    if ($messageType !== 'danger') {
                        if ($update_password) {
                            $stmt = $pdo->prepare("UPDATE admins SET username = ?, email = ?, password = ? WHERE id = ?");
                            $stmt->execute([$new_username, $new_email, $hashed_password, $admin_id]);
                        } else {
                            $stmt = $pdo->prepare("UPDATE admins SET username = ?, email = ? WHERE id = ?");
                            $stmt->execute([$new_username, $new_email, $admin_id]);
                        }
                        
                        // Update session variables
                        $_SESSION['admin_username'] = $new_username;
                        $_SESSION['admin_email'] = $new_email;
                        
                        log_admin_activity('Change Credentials', 'Successfully updated admin username/email' . ($update_password ? ' and password' : ''));
                        header("Location: profile.php?profile_updated=1");
                        exit;
                    }
                }
            } catch (PDOException $e) {
                $message = 'Database update failed: ' . $e->getMessage();
                $messageType = 'danger';
            }
        }
    }
}

// Fetch Profile
try {
    $profile = $pdo->query("SELECT * FROM profile WHERE id = 1 LIMIT 1")->fetch();
    $profile_image_shape = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'profile_image_shape'")->fetchColumn() ?: 'circle';
} catch (PDOException $e) {
    die("Error fetching profile details.");
}

// Secure file upload validator function
function secure_upload($file, $targetDir, $allowedExts, $maxSize = 8388608) {
    if ($file['size'] > $maxSize) {
        return ['status' => 'error', 'message' => 'Upload failed. File size exceeds 8MB.'];
    }
    
    $tmpName = $file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    $allowedMimes = [
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png'
    ];
    
    if (!in_array($ext, $allowedExts) || !isset($allowedMimes[$ext]) || $mime !== $allowedMimes[$ext]) {
        return ['status' => 'error', 'message' => 'Upload rejected. Invalid file type or MIME signature.'];
    }
    
    // Hash file name
    $hashedName = uniqid('file_', true) . '_' . md5_file($tmpName) . '.' . $ext;
    
    $fullDir = __DIR__ . '/../' . $targetDir;
    if (!file_exists($fullDir)) {
        mkdir($fullDir, 0755, true);
    }
    
    $filePath = $targetDir . '/' . $hashedName;
    if (move_uploaded_file($tmpName, $fullDir . '/' . $hashedName)) {
        return ['status' => 'success', 'file_path' => $filePath];
    }
    
    return ['status' => 'error', 'message' => 'Failed to save file. Check directory permissions.'];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Profile Management</h2>
        <p class="text-muted">Maintain details displayed in the hero section and biography.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show rounded-4 p-3 mb-4" role="alert">
        <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Left Column: Uploads -->
    <div class="col-lg-4">
        <!-- Profile Image Card -->
        <div class="admin-card text-center mb-4">
            <h5 class="fw-bold mb-4">Profile Image</h5>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="action" value="upload_image">
                <div class="admin-avatar-upload">
                    <div class="admin-avatar-preview">
                        <?php if (!empty($profile['profile_image'])): ?>
                            <img src="../<?php echo htmlspecialchars($profile['profile_image']); ?>" id="avatar-preview-img" alt="Avatar">
                        <?php else: ?>
                            <img src="../assets/img/default-profile.png" id="avatar-preview-img" alt="Avatar">
                        <?php endif; ?>
                    </div>
                    <label for="avatar-input" class="admin-avatar-edit-btn">
                        <i class="fas fa-camera"></i>
                    </label>
                    <input type="file" id="avatar-input" name="profile_image" accept=".jpg,.jpeg,.png" style="display: none;" required>
                </div>
                <p class="small text-muted mb-4">Accepts JPG, JPEG, PNG (max 8MB)</p>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="submit" class="btn btn-sm btn-primary px-4 py-2">Update Photo</button>
                    <?php if (!empty($profile['profile_image'])): ?>
                        <a href="profile.php?action=delete_image&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn btn-sm btn-danger px-3 py-2 confirm-delete" title="Delete Photo"><i class="fas fa-trash-alt"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Resume Upload Card -->
        <div class="admin-card text-center mb-4">
            <h5 class="fw-bold mb-4">Curriculum Vitae (CV)</h5>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="action" value="upload_resume">
                <div class="mb-3 text-start">
                    <label class="form-label text-muted small fw-bold">Select Document</label>
                    <input type="file" class="form-control" name="resume_file" accept=".pdf,.docx" required>
                </div>
                
                <?php if (!empty($profile['resume_file'])): 
                    $resume_uploaded_at = '';
                    try {
                        $resume_uploaded_at = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'resume_uploaded_at'")->fetchColumn();
                        if (empty($resume_uploaded_at) && file_exists(__DIR__ . '/../' . $profile['resume_file'])) {
                            $resume_uploaded_at = date('Y-m-d H:i:s', filemtime(__DIR__ . '/../' . $profile['resume_file']));
                        }
                    } catch (Exception $e) {}
                    $resume_downloads = 0;
                    try {
                        $resume_downloads = $pdo->query("SELECT COUNT(*) FROM downloads WHERE item_type = 'resume'")->fetchColumn();
                    } catch (Exception $e) {}
                ?>
                    <div class="alert alert-light border rounded-3 p-2 small text-start d-flex align-items-center mb-2">
                        <i class="far fa-file-pdf text-danger fa-lg me-2"></i>
                        <div class="text-truncate flex-grow-1"><?php echo basename($profile['resume_file']); ?></div>
                        <a href="../api/download.php?type=resume" class="text-primary ms-2" title="Download"><i class="fas fa-download"></i></a>
                    </div>
                    <div class="small text-muted text-start mb-3">
                        <div><strong>Uploaded At:</strong> <?php echo $resume_uploaded_at ? date('Y-m-d H:i', strtotime($resume_uploaded_at)) : 'N/A'; ?></div>
                        <div><strong>Total Downloads:</strong> <?php echo $resume_downloads; ?> times</div>
                    </div>
                <?php else: ?>
                    <p class="small text-muted mb-4"><i class="fas fa-info-circle me-1"></i>No resume uploaded yet.</p>
                <?php endif; ?>
                
                <p class="small text-muted mb-3">Accepts PDF, DOCX (max 8MB)</p>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100 py-2">Upload Resume</button>
                    <?php if (!empty($profile['resume_file'])): ?>
                        <a href="profile.php?action=delete_resume&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn btn-sm btn-danger px-3 py-2 confirm-delete" title="Delete Resume"><i class="fas fa-trash-alt"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Hero Background Image Card -->
        <div class="admin-card text-center">
            <h5 class="fw-bold mb-4">Hero Background</h5>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="action" value="upload_hero_bg">
                <div class="mb-3 text-start">
                    <label class="form-label text-muted small fw-bold">Select Background Image</label>
                    <input type="file" class="form-control" name="hero_bg_image" accept=".jpg,.jpeg,.png" required>
                </div>
                
                <?php 
                $hero_bg = '';
                try {
                    $hero_bg = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'hero_bg_image'")->fetchColumn();
                } catch (Exception $e) {}
                if (!empty($hero_bg)): ?>
                    <div class="alert alert-light border rounded-3 p-2 small text-start d-flex align-items-center mb-4">
                        <i class="far fa-image text-primary fa-lg me-2"></i>
                        <div class="text-truncate flex-grow-1"><a href="../<?php echo htmlspecialchars($hero_bg); ?>" target="_blank">View Current Background</a></div>
                    </div>
                <?php else: ?>
                    <p class="small text-muted mb-4"><i class="fas fa-info-circle me-1"></i>Using default clean white bg.</p>
                <?php endif; ?>
                
                <p class="small text-muted mb-3">Accepts JPG, JPEG, PNG (max 8MB)</p>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100 py-2">Upload Background</button>
                    <?php if (!empty($hero_bg)): ?>
                        <a href="profile.php?action=delete_hero_bg&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn btn-sm btn-danger px-3 py-2 confirm-delete" title="Delete Background"><i class="fas fa-trash-alt"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column: Profile Info Form -->
    <div class="col-lg-8">
        <div class="admin-card">
            <h5 class="fw-bold mb-4">Profile Details</h5>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="row">
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">Full Name</label>
                        <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($profile['name']); ?>" required>
                    </div>
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">Location</label>
                        <input type="text" class="form-control" name="location" value="<?php echo htmlspecialchars($profile['location']); ?>" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">Institute Name</label>
                        <input type="text" class="form-control" name="institute" value="<?php echo htmlspecialchars($profile['institute']); ?>" required>
                    </div>
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">University Name</label>
                        <input type="text" class="form-control" name="university" value="<?php echo htmlspecialchars($profile['university']); ?>" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">Course Title</label>
                        <input type="text" class="form-control" name="course" value="<?php echo htmlspecialchars($profile['course']); ?>" required>
                    </div>
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">Education Status</label>
                        <input type="text" class="form-control" name="status" value="<?php echo htmlspecialchars($profile['status']); ?>" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 admin-form-group">
                        <label class="admin-label">Logo Icon Text</label>
                        <input type="text" class="form-control" name="logo" value="<?php echo htmlspecialchars($profile['logo']); ?>" required>
                    </div>
                    <div class="col-md-4 admin-form-group">
                        <label class="admin-label">Portfolio Title</label>
                        <input type="text" class="form-control" name="portfolio_name" value="<?php echo htmlspecialchars($profile['portfolio_name']); ?>" required>
                    </div>
                    <div class="col-md-4 admin-form-group">
                        <label class="admin-label">Subtitle Text</label>
                        <input type="text" class="form-control" name="subtitle" value="<?php echo htmlspecialchars($profile['subtitle']); ?>" required>
                    </div>
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">Hero Slogan / Headline</label>
                    <input type="text" class="form-control" name="slogan" value="<?php echo htmlspecialchars($profile['slogan']); ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">Profile Image Rendering Shape</label>
                        <select class="form-select form-control" name="profile_image_shape">
                            <option value="circle" <?php echo $profile_image_shape === 'circle' ? 'selected' : ''; ?>>Circle</option>
                            <option value="square" <?php echo $profile_image_shape === 'square' ? 'selected' : ''; ?>>Rounded Square</option>
                            <option value="hexagon" <?php echo $profile_image_shape === 'hexagon' ? 'selected' : ''; ?>>Hexagon Shape</option>
                            <option value="frame" <?php echo $profile_image_shape === 'frame' ? 'selected' : ''; ?>>Glass Border Frame</option>
                        </select>
                    </div>
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">Biography / Introduction Text</label>
                    <textarea class="form-control" name="bio" rows="6" required><?php echo htmlspecialchars($profile['bio']); ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary px-5 py-3">Save Profile Details</button>
            </form>
        </div>

        <!-- Change Admin Credentials Card -->
        <div class="admin-card mt-4">
            <h5 class="fw-bold mb-4"><i class="fas fa-lock text-danger me-2"></i>Change Admin Credentials (Sensitive Action)</h5>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="action" value="change_credentials">
                
                <div class="admin-form-group">
                    <label class="admin-label">New Username</label>
                    <input type="text" class="form-control" name="new_username" value="<?php echo htmlspecialchars($_SESSION['admin_username'] ?? ''); ?>" required>
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">New Email Address</label>
                    <input type="email" class="form-control" name="new_email" value="<?php echo htmlspecialchars($_SESSION['admin_email'] ?? ''); ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">New Password (leave blank to keep current)</label>
                        <input type="password" class="form-control" name="new_password" placeholder="New password">
                    </div>
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">Confirm New Password</label>
                        <input type="password" class="form-control" name="confirm_password" placeholder="Confirm password">
                    </div>
                </div>

                <hr class="my-4">

                <div class="admin-form-group">
                    <label class="admin-label text-danger">Verify Current Password (Required to make changes)</label>
                    <input type="password" class="form-control border-danger-light" name="current_password" placeholder="Enter current password to authorize changes" required>
                </div>

                <button type="submit" class="btn btn-danger px-4 py-2">Update Credentials</button>
            </form>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
