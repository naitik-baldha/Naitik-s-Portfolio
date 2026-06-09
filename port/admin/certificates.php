<?php
/**
 * Certificates CRUD Management - Naitik S. Baldha Personal Portfolio
 * Allows the admin to publish, update, and remove certificates.
 */

require_once 'includes/header.php';

$message = '';
$messageType = '';

$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Reusable Secure Upload Function (for certificates)
function upload_certificate_image($file, $targetDir) {
    $maxSize = 8388608; // 8MB
    if ($file['size'] > $maxSize) {
        return ['status' => 'error', 'message' => 'File size exceeds 8MB.'];
    }
    
    $tmpName = $file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    $allowedExts = ['jpg', 'jpeg', 'png'];
    $allowedMimes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png'
    ];
    
    if (!in_array($ext, $allowedExts) || !isset($allowedMimes[$ext]) || $mime !== $allowedMimes[$ext]) {
        return ['status' => 'error', 'message' => 'Only JPG, JPEG, and PNG images are allowed.'];
    }
    
    $hashedName = uniqid('cert_', true) . '_' . md5_file($tmpName) . '.' . $ext;
    
    $fullDir = __DIR__ . '/../' . $targetDir;
    if (!file_exists($fullDir)) {
        mkdir($fullDir, 0755, true);
    }
    
    $filePath = $targetDir . '/' . $hashedName;
    if (move_uploaded_file($tmpName, $fullDir . '/' . $hashedName)) {
        return ['status' => 'success', 'file_path' => $filePath];
    }
    
    return ['status' => 'error', 'message' => 'Failed to save certificate image.'];
}

// Handle Forms
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $issuing_organization = trim($_POST['issuing_organization']);
    $issue_date = $_POST['issue_date'];
    
    if (empty($name) || empty($issuing_organization) || empty($issue_date)) {
        $message = 'Certificate Name, Issuing Organization, and Issue Date are required.';
        $messageType = 'danger';
    } else {
        if ($action === 'add') {
            if (isset($_FILES['certificate_image']) && $_FILES['certificate_image']['error'] === UPLOAD_ERR_OK) {
                $uploadRes = upload_certificate_image($_FILES['certificate_image'], 'uploads/certificates');
                if ($uploadRes['status'] === 'success') {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO certificates (name, issuing_organization, issue_date, image, created_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)");
                        $stmt->execute([$name, $issuing_organization, $issue_date, $uploadRes['file_path']]);
                        log_admin_activity('Add Certificate', 'Added certificate: ' . $name);
                        header("Location: certificates.php?cert_created=1");
                        exit;
                    } catch (PDOException $e) {
                        $message = 'DB Error: ' . $e->getMessage();
                        $messageType = 'danger';
                    }
                } else {
                    $message = $uploadRes['message'];
                    $messageType = 'danger';
                }
            } else {
                $message = 'Certificate image is required.';
                $messageType = 'danger';
            }
        } elseif ($action === 'edit' && $id) {
            try {
                $curr = $pdo->prepare("SELECT image FROM certificates WHERE id = ?");
                $curr->execute([$id]);
                $cert = $curr->fetch();
                $imagePath = $cert['image'] ?? '';
                
                if (isset($_FILES['certificate_image']) && $_FILES['certificate_image']['error'] === UPLOAD_ERR_OK) {
                    $uploadRes = upload_certificate_image($_FILES['certificate_image'], 'uploads/certificates');
                    if ($uploadRes['status'] === 'success') {
                        if ($imagePath && file_exists(__DIR__ . '/../' . $imagePath)) {
                            unlink(__DIR__ . '/../' . $imagePath);
                        }
                        $imagePath = $uploadRes['file_path'];
                    } else {
                        $message = $uploadRes['message'];
                        $messageType = 'danger';
                    }
                }
                
                if ($messageType !== 'danger') {
                    $stmt = $pdo->prepare("UPDATE certificates SET name = ?, issuing_organization = ?, issue_date = ?, image = ? WHERE id = ?");
                    $stmt->execute([$name, $issuing_organization, $issue_date, $imagePath, $id]);
                    log_admin_activity('Edit Certificate', 'Updated certificate: ' . $name);
                    header("Location: certificates.php?cert_updated=1");
                    exit;
                }
            } catch (PDOException $e) {
                $message = 'DB Error: ' . $e->getMessage();
                $messageType = 'danger';
            }
        }
    }
}

// Handle Delete
if ($action === 'delete' && $id) {
    try {
        $curr = $pdo->prepare("SELECT name, image FROM certificates WHERE id = ?");
        $curr->execute([$id]);
        $cert = $curr->fetch();
        
        if ($cert) {
            if ($cert['image'] && file_exists(__DIR__ . '/../' . $cert['image'])) {
                unlink(__DIR__ . '/../' . $cert['image']);
            }
            $stmt = $pdo->prepare("DELETE FROM certificates WHERE id = ?");
            $stmt->execute([$id]);
            log_admin_activity('Delete Certificate', 'Removed certificate: ' . $cert['name']);
            header("Location: certificates.php");
            exit;
        }
    } catch (PDOException $e) {
        $message = 'DB Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Edit Object
$editCert = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM certificates WHERE id = ?");
    $stmt->execute([$id]);
    $editCert = $stmt->fetch();
}

// Fetch Listings
try {
    $certificates = $pdo->query("SELECT * FROM certificates ORDER BY issue_date DESC")->fetchAll();
} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Certificates Management</h2>
        <p class="text-muted">Manage your credentials, academic degrees, and professional certifications.</p>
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
    <!-- Form Card -->
    <div class="col-lg-4">
        <div class="admin-card">
            <h5 class="fw-bold mb-4"><?php echo $editCert ? 'Edit Certificate' : 'Add Certificate'; ?></h5>
            <form method="POST" action="certificates.php?action=<?php echo $editCert ? 'edit&id=' . $editCert['id'] : 'add'; ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="admin-form-group">
                    <label class="admin-label">Certificate Name</label>
                    <input type="text" class="form-control" name="name" value="<?php echo $editCert ? htmlspecialchars($editCert['name']) : ''; ?>" placeholder="e.g. Certified Ethical Hacker" required>
                </div>
                
                <div class="admin-form-group">
                    <label class="admin-label">Issuing Organization</label>
                    <input type="text" class="form-control" name="issuing_organization" value="<?php echo $editCert ? htmlspecialchars($editCert['issuing_organization']) : ''; ?>" placeholder="e.g. EC-Council" required>
                </div>
                
                <div class="admin-form-group">
                    <label class="admin-label">Issue Date</label>
                    <input type="date" class="form-control" name="issue_date" value="<?php echo $editCert ? $editCert['issue_date'] : ''; ?>" required>
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">Certificate Verification Image</label>
                    <input type="file" class="form-control" name="certificate_image" accept=".jpg,.jpeg,.png" <?php echo $editCert ? '' : 'required'; ?>>
                    <?php if ($editCert && $editCert['image']): ?>
                        <div class="mt-2 small text-muted">Current: <a href="../<?php echo $editCert['image']; ?>" target="_blank">View Certificate</a></div>
                    <?php endif; ?>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary px-4 py-2 w-100"><?php echo $editCert ? 'Save Certificate' : 'Save'; ?></button>
                    <?php if ($editCert): ?>
                        <a href="certificates.php" class="btn btn-secondary px-3 py-2">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- List Card -->
    <div class="col-lg-8">
        <div class="admin-card">
            <h5 class="fw-bold mb-4">Published Certificates</h5>
            
            <?php if (empty($certificates)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-certificate fa-3x opacity-25 mb-3"></i>
                    <p class="m-0">No certificates uploaded yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Certificate</th>
                                <th>Name</th>
                                <th>Issuer</th>
                                <th>Issue Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($certificates as $cert): ?>
                                <tr>
                                    <td>
                                        <img src="../<?php echo htmlspecialchars($cert['image']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;" alt="cert">
                                    </td>
                                    <td class="fw-bold text-dark"><?php echo htmlspecialchars($cert['name']); ?></td>
                                    <td><?php echo htmlspecialchars($cert['issuing_organization']); ?></td>
                                    <td><?php echo $cert['issue_date']; ?></td>
                                    <td>
                                        <a href="certificates.php?action=edit&id=<?php echo $cert['id']; ?>" class="btn-action btn-action-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="certificates.php?action=delete&id=<?php echo $cert['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn-action btn-action-delete confirm-delete" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
