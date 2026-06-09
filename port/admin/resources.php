<?php
/**
 * Resources CRUD Management - Naitik S. Baldha Personal Portfolio
 * Handles uploading notes, PDFs, study guides, and tracking download counts.
 */

require_once 'includes/header.php';

$message = '';
$messageType = '';

$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Convert bytes to readable string
function format_file_size($bytes) {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        return $bytes . ' bytes';
    } elseif ($bytes == 1) {
        return '1 byte';
    } else {
        return '0 bytes';
    }
}

// Reusable Secure Upload Function (for resources)
function upload_resource_file($file, $targetDir) {
    $maxSize = 8388608; // 8MB
    if ($file['size'] > $maxSize) {
        return ['status' => 'error', 'message' => 'Upload failed. File size exceeds 8MB.'];
    }
    
    $tmpName = $file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Allowed extensions as per final plan
    $allowedExts = ['pdf', 'docx', 'jpg', 'jpeg', 'png'];
    $allowedMimes = [
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png'
    ];
    
    if (!in_array($ext, $allowedExts) || !isset($allowedMimes[$ext]) || $mime !== $allowedMimes[$ext]) {
        return ['status' => 'error', 'message' => 'Upload rejected. Only PDF, DOCX, JPG, JPEG, and PNG are allowed.'];
    }
    
    $hashedName = uniqid('res_', true) . '_' . md5_file($tmpName) . '.' . $ext;
    
    $fullDir = __DIR__ . '/../' . $targetDir;
    if (!file_exists($fullDir)) {
        mkdir($fullDir, 0755, true);
    }
    
    $filePath = $targetDir . '/' . $hashedName;
    if (move_uploaded_file($tmpName, $fullDir . '/' . $hashedName)) {
        return ['status' => 'success', 'file_path' => $filePath, 'file_size' => format_file_size($file['size'])];
    }
    
    return ['status' => 'error', 'message' => 'Failed to save resource file on disk.'];
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    
    if (empty($name)) {
        $message = 'Resource Name is required.';
        $messageType = 'danger';
    } else {
        if ($action === 'add') {
            if (isset($_FILES['resource_file']) && $_FILES['resource_file']['error'] === UPLOAD_ERR_OK) {
                $uploadRes = upload_resource_file($_FILES['resource_file'], 'uploads/resources');
                if ($uploadRes['status'] === 'success') {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO resources (name, file_path, file_size, download_count, upload_date) VALUES (?, ?, ?, 0, CURRENT_TIMESTAMP)");
                        $stmt->execute([$name, $uploadRes['file_path'], $uploadRes['file_size']]);
                        log_admin_activity('Add Resource', 'Uploaded resource: ' . $name);
                        header("Location: resources.php?resource_created=1");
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
                $message = 'A resource file must be selected for upload.';
                $messageType = 'danger';
            }
        } elseif ($action === 'edit' && $id) {
            try {
                // Fetch Current path
                $curr = $pdo->prepare("SELECT file_path, file_size FROM resources WHERE id = ?");
                $curr->execute([$id]);
                $resource = $curr->fetch();
                
                $filePath = $resource['file_path'];
                $fileSize = $resource['file_size'];
                
                if (isset($_FILES['resource_file']) && $_FILES['resource_file']['error'] === UPLOAD_ERR_OK) {
                    $uploadRes = upload_resource_file($_FILES['resource_file'], 'uploads/resources');
                    if ($uploadRes['status'] === 'success') {
                        // Delete prior file
                        if ($filePath && file_exists(__DIR__ . '/../' . $filePath)) {
                            unlink(__DIR__ . '/../' . $filePath);
                        }
                        $filePath = $uploadRes['file_path'];
                        $fileSize = $uploadRes['file_size'];
                    } else {
                        $message = $uploadRes['message'];
                        $messageType = 'danger';
                    }
                }
                
                if ($messageType !== 'danger') {
                    $stmt = $pdo->prepare("UPDATE resources SET name = ?, file_path = ?, file_size = ? WHERE id = ?");
                    $stmt->execute([$name, $filePath, $fileSize, $id]);
                    log_admin_activity('Edit Resource', 'Updated resource: ' . $name);
                    header("Location: resources.php?resource_updated=1");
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
        $curr = $pdo->prepare("SELECT name, file_path FROM resources WHERE id = ?");
        $curr->execute([$id]);
        $resource = $curr->fetch();
        
        if ($resource) {
            if ($resource['file_path'] && file_exists(__DIR__ . '/../' . $resource['file_path'])) {
                unlink(__DIR__ . '/../' . $resource['file_path']);
            }
            $stmt = $pdo->prepare("DELETE FROM resources WHERE id = ?");
            $stmt->execute([$id]);
            log_admin_activity('Delete Resource', 'Removed resource: ' . $resource['name']);
            header("Location: resources.php");
            exit;
        }
    } catch (PDOException $e) {
        $message = 'DB Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Edit Object
$editRes = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM resources WHERE id = ?");
    $stmt->execute([$id]);
    $editRes = $stmt->fetch();
}

// Fetch Listings
try {
    $resources = $pdo->query("SELECT * FROM resources ORDER BY id DESC")->fetchAll();
} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Resources Library</h2>
        <p class="text-muted">Upload and manage learning materials, security research notes, ebooks, and PDFs.</p>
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
            <h5 class="fw-bold mb-4"><?php echo $editRes ? 'Edit Resource' : 'Publish Resource'; ?></h5>
            <form method="POST" action="resources.php?action=<?php echo $editRes ? 'edit&id=' . $editRes['id'] : 'add'; ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="admin-form-group">
                    <label class="admin-label">Resource Name</label>
                    <input type="text" class="form-control" name="name" value="<?php echo $editRes ? htmlspecialchars($editRes['name']) : ''; ?>" placeholder="e.g. Introduction to Linux Security" required>
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">Resource Document File</label>
                    <input type="file" class="form-control" name="resource_file" accept=".pdf,.docx,.jpg,.jpeg,.png" <?php echo $editRes ? '' : 'required'; ?>>
                    <?php if ($editRes && $editRes['file_path']): ?>
                        <div class="mt-2 small text-muted">Current: <?php echo basename($editRes['file_path']); ?></div>
                    <?php endif; ?>
                </div>

                <p class="small text-muted mb-4"><i class="fas fa-info-circle me-1"></i>Accepts PDF, DOCX, JPG, JPEG, PNG (max 8MB)</p>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary px-4 py-2 w-100"><?php echo $editRes ? 'Save Resource' : 'Publish'; ?></button>
                    <?php if ($editRes): ?>
                        <a href="resources.php" class="btn btn-secondary px-3 py-2">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- List Card -->
    <div class="col-lg-8">
        <div class="admin-card">
            <h5 class="fw-bold mb-4">Uploaded Library Resources</h5>
            
            <?php if (empty($resources)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-folder-open fa-3x opacity-25 mb-3"></i>
                    <p class="m-0">No resources published yet. Use the form to upload a file.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>File Size</th>
                                <th>Downloads</th>
                                <th>Upload Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resources as $res): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($res['name']); ?></div>
                                        <span class="small text-muted"><?php echo basename(htmlspecialchars($res['file_path'])); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($res['file_size']); ?></td>
                                    <td>
                                        <span class="small text-muted"><i class="fas fa-download me-2"></i><?php echo $res['download_count']; ?></span>
                                    </td>
                                    <td class="small"><?php echo date('Y-m-d', strtotime($res['upload_date'])); ?></td>
                                    <td>
                                        <a href="resources.php?action=edit&id=<?php echo $res['id']; ?>" class="btn-action btn-action-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="resources.php?action=delete&id=<?php echo $res['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn-action btn-action-delete confirm-delete" title="Delete">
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
