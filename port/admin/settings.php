<?php
/**
 * Global Website Settings Panel - Naitik S. Baldha Personal Portfolio
 * Allows the admin to customize metadata, layouts, assets, theme accents, and maintenance lockouts.
 */

require_once 'includes/header.php';

$message = '';
$messageType = '';

// Reusable secure upload for favicon
function upload_favicon_file($file, $targetDir) {
    $maxSize = 2097152; // 2MB
    if ($file['size'] > $maxSize) {
        return ['status' => 'error', 'message' => 'Favicon exceeds 2MB limit.'];
    }
    
    $tmpName = $file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    $allowedExts = ['ico', 'png', 'jpg', 'jpeg'];
    $allowedMimes = [
        'ico' => 'image/x-icon',
        'vnd' => 'image/vnd.microsoft.icon',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg'
    ];
    
    if (!in_array($ext, $allowedExts)) {
        return ['status' => 'error', 'message' => 'Invalid favicon extension.'];
    }
    
    $hashedName = 'favicon_' . uniqid() . '.' . $ext;
    
    $fullDir = __DIR__ . '/../' . $targetDir;
    if (!file_exists($fullDir)) {
        mkdir($fullDir, 0755, true);
    }
    
    $filePath = $targetDir . '/' . $hashedName;
    if (move_uploaded_file($tmpName, $fullDir . '/' . $hashedName)) {
        return ['status' => 'success', 'file_path' => $filePath];
    }
    
    return ['status' => 'error', 'message' => 'Failed to save favicon asset.'];
}

// Process Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $updatedKeys = [];
    
    // 1. Text Config Key list
    $allowedKeys = [
        'site_title',
        'site_logo',
        'logo_display_type',
        'show_header',
        'footer_text',
        'contact_email',
        'contact_phone',
        'contact_location',
        'seo_meta_title',
        'seo_meta_description',
        'google_analytics_code',
        'maintenance_mode',
        'theme_primary_color',
        'custom_header_scripts',
        'custom_footer_scripts'
    ];
    
    try {
        $stmtUpdate = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        
        foreach ($allowedKeys as $key) {
            $value = $_POST[$key] ?? '';
            // For checkboxes or toggles
            if ($key === 'maintenance_mode') {
                $value = isset($_POST['maintenance_mode']) ? '1' : '0';
            }
            
            $stmtUpdate->execute([$key, $value, $value]);
            $updatedKeys[] = $key;
        }
        
        // 2. Favicon File Upload
        if (isset($_FILES['site_favicon']) && $_FILES['site_favicon']['error'] === UPLOAD_ERR_OK) {
            $favRes = upload_favicon_file($_FILES['site_favicon'], 'uploads');
            if ($favRes['status'] === 'success') {
                // Fetch previous to delete
                $prevFav = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'site_favicon'")->fetchColumn();
                if ($prevFav && file_exists(__DIR__ . '/../' . $prevFav)) {
                    unlink(__DIR__ . '/../' . $prevFav);
                }
                
                $stmtUpdate->execute(['site_favicon', $favRes['file_path'], $favRes['file_path']]);
                $updatedKeys[] = 'site_favicon';
            } else {
                $message = 'Favicon Warning: ' . $favRes['message'];
                $messageType = 'warning';
            }
        }
        
        // 3. Logo Image File Upload
        if (isset($_FILES['site_logo_image']) && $_FILES['site_logo_image']['error'] === UPLOAD_ERR_OK) {
            $logoRes = upload_favicon_file($_FILES['site_logo_image'], 'uploads');
            if ($logoRes['status'] === 'success') {
                // Fetch previous to delete
                $prevLogo = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'site_logo_image'")->fetchColumn();
                if ($prevLogo && file_exists(__DIR__ . '/../' . $prevLogo)) {
                    unlink(__DIR__ . '/../' . $prevLogo);
                }
                
                $stmtUpdate->execute(['site_logo_image', $logoRes['file_path'], $logoRes['file_path']]);
                $updatedKeys[] = 'site_logo_image';
            } else {
                $message = 'Logo Warning: ' . $logoRes['message'];
                $messageType = 'warning';
            }
        }
        
        if (empty($message)) {
            log_admin_activity('Update Settings', 'Global website configurations updated');
            header("Location: settings.php?settings_saved=1");
            exit;
        } else {
            log_admin_activity('Update Settings', 'Settings updated with warnings: ' . $message);
        }
        
    } catch (PDOException $e) {
        $message = 'Database save error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Fetch settings
try {
    $settingsQuery = $pdo->query("SELECT setting_key, setting_value FROM settings");
    $dbSettings = [];
    while ($row = $settingsQuery->fetch()) {
        $dbSettings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Website Settings Panel</h2>
        <p class="text-muted">Configure SEO, logos, custom styles, color pickers, and maintain offline modes.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show rounded-4 p-3 mb-4" role="alert">
        <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<form method="POST" action="" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
    <div class="row g-4">
        <!-- Left Column: Settings Blocks -->
        <div class="col-lg-8">
            <!-- Website Brand Details -->
            <div class="admin-card">
                <h5 class="fw-bold mb-4"><i class="fas fa-sliders-h text-primary me-2"></i>Website Branding</h5>
                <div class="row">
                    <div class="col-md-4 admin-form-group">
                        <label class="admin-label">Website Name</label>
                        <input type="text" class="form-control" name="site_title" value="<?php echo htmlspecialchars($dbSettings['site_title'] ?? "Naitik's Portfolio"); ?>" required>
                    </div>
                    <div class="col-md-4 admin-form-group">
                        <label class="admin-label">Logo Text / Graphic</label>
                        <input type="text" class="form-control" name="site_logo" value="<?php echo htmlspecialchars($dbSettings['site_logo'] ?? "[N]"); ?>" required>
                    </div>
                    <div class="col-md-4 admin-form-group">
                        <label class="admin-label">Logo Display Type</label>
                        <select class="form-select form-control" name="logo_display_type">
                            <option value="text" <?php echo ($dbSettings['logo_display_type'] ?? 'text') === 'text' ? 'selected' : ''; ?>>Text Logo Only</option>
                            <option value="image" <?php echo ($dbSettings['logo_display_type'] ?? 'text') === 'image' ? 'selected' : ''; ?>>Image Logo Only</option>
                            <option value="both" <?php echo ($dbSettings['logo_display_type'] ?? 'text') === 'both' ? 'selected' : ''; ?>>Both (Image & Text)</option>
                        </select>
                    </div>
                </div>
                
                <div class="row align-items-center mt-2">
                    <div class="col-md-8 admin-form-group">
                        <label class="admin-label">Upload Logo Image</label>
                        <input type="file" class="form-control" name="site_logo_image" accept=".png,.jpg,.jpeg,.gif,.svg">
                        <span class="small text-muted mt-1 d-block">Supports PNG, JPG, JPEG, GIF, SVG (max 2MB)</span>
                    </div>
                    <div class="col-md-4 text-center">
                        <?php if (!empty($dbSettings['site_logo_image'])): ?>
                            <img src="../<?php echo htmlspecialchars($dbSettings['site_logo_image']); ?>" class="img-thumbnail" style="max-height: 48px; object-fit: contain;" alt="logo">
                            <div class="small text-muted mt-1">Current Logo Image</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row align-items-center mt-2">
                    <div class="col-md-8 admin-form-group">
                        <label class="admin-label">Upload Favicon Asset</label>
                        <input type="file" class="form-control" name="site_favicon" accept=".ico,.png,.jpg,.jpeg">
                        <span class="small text-muted mt-1 d-block">Supports .ico, .png, .jpg (max 2MB)</span>
                    </div>
                    <div class="col-md-4 text-center">
                        <?php if (!empty($dbSettings['site_favicon'])): ?>
                            <img src="../<?php echo htmlspecialchars($dbSettings['site_favicon']); ?>" class="img-thumbnail" style="max-height: 48px;" alt="favicon">
                            <div class="small text-muted mt-1">Current Favicon</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Contact Information -->
            <div class="admin-card">
                <h5 class="fw-bold mb-4"><i class="fas fa-id-card text-primary me-2"></i>Contact Details</h5>
                <div class="row">
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">Email Address</label>
                        <input type="email" class="form-control" name="contact_email" value="<?php echo htmlspecialchars($dbSettings['contact_email'] ?? 'naitik@example.com'); ?>" required>
                    </div>
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">Phone Number</label>
                        <input type="text" class="form-control" name="contact_phone" value="<?php echo htmlspecialchars($dbSettings['contact_phone'] ?? ''); ?>" placeholder="+91 XXXXX XXXXX">
                    </div>
                </div>
                <div class="admin-form-group mb-0">
                    <label class="admin-label">Display Location</label>
                    <input type="text" class="form-control" name="contact_location" value="<?php echo htmlspecialchars($dbSettings['contact_location'] ?? 'Surat, Gujarat, India'); ?>">
                </div>
            </div>

            <!-- SEO Configuration -->
            <div class="admin-card">
                <h5 class="fw-bold mb-4"><i class="fas fa-search text-primary me-2"></i>SEO & Metadata</h5>
                <div class="admin-form-group">
                    <label class="admin-label">SEO Meta Title Override</label>
                    <input type="text" class="form-control" name="seo_meta_title" value="<?php echo htmlspecialchars($dbSettings['seo_meta_title'] ?? ''); ?>" placeholder="Title for Google results">
                </div>
                <div class="admin-form-group mb-0">
                    <label class="admin-label">SEO Meta Description</label>
                    <textarea class="form-control" name="seo_meta_description" rows="3" placeholder="Website description for search result cards..."><?php echo htmlspecialchars($dbSettings['seo_meta_description'] ?? ''); ?></textarea>
                </div>
            </div>

            <!-- Custom Scripts Section -->
            <div class="admin-card">
                <h5 class="fw-bold mb-4"><i class="fas fa-code text-primary me-2"></i>Custom Scripts & Analytics Injection</h5>
                <div class="admin-form-group">
                    <label class="admin-label">Google Analytics Code / Header Embeds</label>
                    <textarea class="form-control text-monospace" name="google_analytics_code" rows="3" style="font-family: monospace; font-size: 0.85rem;" placeholder="Paste Google Analytics <script> block here"><?php echo htmlspecialchars($dbSettings['google_analytics_code'] ?? ''); ?></textarea>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Additional Header Scripts (Inside &lt;head&gt;)</label>
                    <textarea class="form-control text-monospace" name="custom_header_scripts" rows="3" style="font-family: monospace; font-size: 0.85rem;" placeholder="e.g. Custom styles or meta verification tags"><?php echo htmlspecialchars($dbSettings['custom_header_scripts'] ?? ''); ?></textarea>
                </div>
                <div class="admin-form-group mb-0">
                    <label class="admin-label">Additional Footer Scripts (Before &lt;/body&gt;)</label>
                    <textarea class="form-control text-monospace" name="custom_footer_scripts" rows="3" style="font-family: monospace; font-size: 0.85rem;" placeholder="e.g. Custom marketing pixels or tracking scripts"><?php echo htmlspecialchars($dbSettings['custom_footer_scripts'] ?? ''); ?></textarea>
                </div>
            </div>
        </div>

        <!-- Right Column: Settings Sidecards -->
        <div class="col-lg-4">
            <!-- Theme & Custom Accent color -->
            <div class="admin-card">
                <h5 class="fw-bold mb-4"><i class="fas fa-palette text-primary me-2"></i>Appearance Accent</h5>
                <div class="admin-form-group">
                    <label class="admin-label">Theme Color Accent</label>
                    <div class="d-flex align-items-center gap-3">
                        <input type="color" class="form-control-color border rounded-3" name="theme_primary_color" value="<?php echo htmlspecialchars($dbSettings['theme_primary_color'] ?? '#3b82f6'); ?>" style="width: 60px; height: 50px;">
                        <div>
                            <span class="small text-muted d-block">Select color swatch. Default primary is `#3b82f6` (Indigo Blue).</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Operations Mode -->
            <div class="admin-card">
                <h5 class="fw-bold mb-4"><i class="fas fa-power-off text-primary me-2"></i>Maintenance Settings</h5>
                <div class="form-check form-switch admin-form-group d-flex align-items-center justify-content-between p-0">
                    <div>
                        <label class="admin-label m-0 d-block" style="cursor: pointer;" for="maintenanceSwitch">Maintenance Lockout</label>
                        <span class="small text-muted">Block public page visitors with a holding card. Logged-in admins will retain access.</span>
                    </div>
                    <input class="form-check-input ms-3" type="checkbox" role="switch" id="maintenanceSwitch" name="maintenance_mode" <?php echo ($dbSettings['maintenance_mode'] ?? '0') === '1' ? 'checked' : ''; ?> style="width: 48px; height: 24px;">
                </div>
            </div>

            <!-- Header Configuration -->
            <div class="admin-card">
                <h5 class="fw-bold mb-4"><i class="fas fa-eye text-primary me-2"></i>Header Visibility</h5>
                <div class="admin-form-group mb-0">
                    <label class="admin-label">Show Header Navigation</label>
                    <select class="form-select form-control" name="show_header">
                        <option value="1" <?php echo ($dbSettings['show_header'] ?? '1') === '1' ? 'selected' : ''; ?>>Show Header</option>
                        <option value="0" <?php echo ($dbSettings['show_header'] ?? '1') === '0' ? 'selected' : ''; ?>>Hide Header</option>
                    </select>
                </div>
            </div>

            <!-- Footers details -->
            <div class="admin-card">
                <h5 class="fw-bold mb-4"><i class="far fa-copyright text-primary me-2"></i>Footer Metadata</h5>
                <div class="admin-form-group mb-0">
                    <label class="admin-label">Footer Copyright Text</label>
                    <input type="text" class="form-control" name="footer_text" value="<?php echo htmlspecialchars($dbSettings['footer_text'] ?? '© 2026 Naitik S. Baldha. All Rights Reserved.'); ?>" required>
                </div>
            </div>

            <!-- Save Card -->
            <div class="admin-card bg-primary-light border-0">
                <h5 class="fw-bold text-primary mb-3">Publish Updates</h5>
                <p class="small text-muted mb-4">Clicking the save button writes changes to the MySQL settings directory and logs the admin session.</p>
                <button type="submit" class="btn btn-primary w-100 py-3"><i class="fas fa-save me-2"></i>Save Configuration</button>
            </div>
        </div>
    </div>
</form>

<?php
require_once 'includes/footer.php';
?>
