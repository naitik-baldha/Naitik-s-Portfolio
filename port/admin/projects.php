<?php
/**
 * Projects CRUD Management - Naitik S. Baldha Personal Portfolio
 * Handles publication of projects, custom tags, thumbnail uploading, and source code streaming.
 */

require_once 'includes/header.php';

$message = '';
$messageType = '';

$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Reusable Secure Upload Function (Supports Image and ZIP/RAR file archives)
function upload_project_asset($file, $targetDir, $type = 'image') {
    $maxSize = 8388608; // 8MB
    if ($file['size'] > $maxSize) {
        return ['status' => 'error', 'message' => 'Upload failed. File size exceeds 8MB.'];
    }
    
    $tmpName = $file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if ($type === 'image') {
        $allowedExts = ['jpg', 'jpeg', 'png'];
        $allowedMimes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];
    } else { // Code Archive
        $allowedExts = ['zip', 'rar', 'pdf'];
        $allowedMimes = [
            'zip' => 'application/zip',
            'x-zip' => 'application/x-zip-compressed',
            'rar' => 'application/vnd.rar',
            'x-rar' => 'application/x-rar-compressed',
            'pdf' => 'application/pdf'
        ];
    }
    
    // Validate Extension
    if (!in_array($ext, $allowedExts)) {
        return ['status' => 'error', 'message' => 'Extension not allowed.'];
    }
    
    // Check MIME
    $isValidMime = false;
    foreach ($allowedMimes as $allowedMime) {
        if ($mime === $allowedMime) {
            $isValidMime = true;
            break;
        }
    }
    if (!$isValidMime) {
        return ['status' => 'error', 'message' => 'MIME type mismatch. Real file signature invalid.'];
    }
    
    $hashedName = uniqid('proj_', true) . '_' . md5_file($tmpName) . '.' . $ext;
    
    $fullDir = __DIR__ . '/../' . $targetDir;
    if (!file_exists($fullDir)) {
        mkdir($fullDir, 0755, true);
    }
    
    $filePath = $targetDir . '/' . $hashedName;
    if (move_uploaded_file($tmpName, $fullDir . '/' . $hashedName)) {
        return ['status' => 'success', 'file_path' => $filePath];
    }
    
    return ['status' => 'error', 'message' => 'Failed to save upload on disk.'];
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $technologies = trim($_POST['technologies']);
    $github_link = trim($_POST['github_link']);
    $live_link = trim($_POST['live_link']);
    
    if (empty($name) || empty($description) || empty($technologies)) {
        $message = 'Project Name, Description, and Technologies are required.';
        $messageType = 'danger';
    } else {
        if ($action === 'add') {
            // Check Thumbnail Upload
            if (isset($_FILES['project_image']) && $_FILES['project_image']['error'] === UPLOAD_ERR_OK) {
                $imgRes = upload_project_asset($_FILES['project_image'], 'uploads/projects', 'image');
                if ($imgRes['status'] === 'success') {
                    $imagePath = $imgRes['file_path'];
                    $zipPath = null;
                    
                    // Optional Source code zip
                    if (isset($_FILES['source_code_file']) && $_FILES['source_code_file']['error'] === UPLOAD_ERR_OK) {
                        $zipRes = upload_project_asset($_FILES['source_code_file'], 'uploads/projects', 'archive');
                        if ($zipRes['status'] === 'success') {
                            $zipPath = $zipRes['file_path'];
                        }
                    }
                    
                    try {
                        $stmt = $pdo->prepare("INSERT INTO projects (name, description, technologies, image, github_link, live_link, source_code_file, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)");
                        $stmt->execute([$name, $description, $technologies, $imagePath, $github_link, $live_link, $zipPath]);
                        log_admin_activity('Add Project', 'Published project: ' . $name);
                        header("Location: projects.php?project_created=1");
                        exit;
                    } catch (PDOException $e) {
                        $message = 'DB Error: ' . $e->getMessage();
                        $messageType = 'danger';
                    }
                } else {
                    $message = 'Thumbnail error: ' . $imgRes['message'];
                    $messageType = 'danger';
                }
            } else {
                $message = 'A project thumbnail image is required.';
                $messageType = 'danger';
            }
        } elseif ($action === 'edit' && $id) {
            try {
                // Fetch Current paths
                $curr = $pdo->prepare("SELECT image, source_code_file FROM projects WHERE id = ?");
                $curr->execute([$id]);
                $project = $curr->fetch();
                
                $imagePath = $project['image'];
                $zipPath = $project['source_code_file'];
                
                // Handle new image upload
                if (isset($_FILES['project_image']) && $_FILES['project_image']['error'] === UPLOAD_ERR_OK) {
                    $imgRes = upload_project_asset($_FILES['project_image'], 'uploads/projects', 'image');
                    if ($imgRes['status'] === 'success') {
                        // Delete prior image
                        if ($imagePath && file_exists(__DIR__ . '/../' . $imagePath)) {
                            unlink(__DIR__ . '/../' . $imagePath);
                        }
                        $imagePath = $imgRes['file_path'];
                    } else {
                        $message = $imgRes['message'];
                        $messageType = 'danger';
                    }
                }
                
                // Handle new zip upload
                if ($messageType !== 'danger' && isset($_FILES['source_code_file']) && $_FILES['source_code_file']['error'] === UPLOAD_ERR_OK) {
                    $zipRes = upload_project_asset($_FILES['source_code_file'], 'uploads/projects', 'archive');
                    if ($zipRes['status'] === 'success') {
                        // Delete prior zip
                        if ($zipPath && file_exists(__DIR__ . '/../' . $zipPath)) {
                            unlink(__DIR__ . '/../' . $zipPath);
                        }
                        $zipPath = $zipRes['file_path'];
                    } else {
                        $message = $zipRes['message'];
                        $messageType = 'danger';
                    }
                }
                
                if ($messageType !== 'danger') {
                    $stmt = $pdo->prepare("UPDATE projects SET name = ?, description = ?, technologies = ?, image = ?, github_link = ?, live_link = ?, source_code_file = ? WHERE id = ?");
                    $stmt->execute([$name, $description, $technologies, $imagePath, $github_link, $live_link, $zipPath, $id]);
                    log_admin_activity('Edit Project', 'Updated project details: ' . $name);
                    header("Location: projects.php?project_updated=1");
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
        $curr = $pdo->prepare("SELECT name, image, source_code_file FROM projects WHERE id = ?");
        $curr->execute([$id]);
        $project = $curr->fetch();
        
        if ($project) {
            // Delete files on disk
            if ($project['image'] && file_exists(__DIR__ . '/../' . $project['image'])) {
                unlink(__DIR__ . '/../' . $project['image']);
            }
            if ($project['source_code_file'] && file_exists(__DIR__ . '/../' . $project['source_code_file'])) {
                unlink(__DIR__ . '/../' . $project['source_code_file']);
            }
            
            $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
            $stmt->execute([$id]);
            log_admin_activity('Delete Project', 'Removed project: ' . $project['name']);
            header("Location: projects.php");
            exit;
        }
    } catch (PDOException $e) {
        $message = 'DB Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Fetch single for editing
$editProj = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([$id]);
    $editProj = $stmt->fetch();
}

// Fetch all
try {
    $projects = $pdo->query("SELECT * FROM projects ORDER BY id DESC")->fetchAll();
} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Projects Management</h2>
        <p class="text-muted">Publish your projects, codebases, links, and code downloads.</p>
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
    <div class="col-xl-4">
        <div class="admin-card">
            <h5 class="fw-bold mb-4"><?php echo $editProj ? 'Edit Project' : 'Publish Project'; ?></h5>
            <form method="POST" action="projects.php?action=<?php echo $editProj ? 'edit&id=' . $editProj['id'] : 'add'; ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="admin-form-group">
                    <label class="admin-label">Project Name</label>
                    <input type="text" class="form-control" name="name" value="<?php echo $editProj ? htmlspecialchars($editProj['name']) : ''; ?>" required>
                </div>
                
                <div class="admin-form-group">
                    <label class="admin-label">Description</label>
                    <textarea class="form-control" name="description" rows="4" required><?php echo $editProj ? htmlspecialchars($editProj['description']) : ''; ?></textarea>
                </div>
                
                <div class="admin-form-group">
                    <label class="admin-label">Technologies Used</label>
                    <input type="text" class="form-control" name="technologies" value="<?php echo $editProj ? htmlspecialchars($editProj['technologies']) : ''; ?>" placeholder="e.g. PHP, MySQL, JavaScript" required>
                    <span class="small text-muted mt-1 d-block"><i class="fas fa-info-circle me-1"></i>Comma-separated tags</span>
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">Project Thumbnail Image</label>
                    <input type="file" class="form-control" name="project_image" accept=".jpg,.jpeg,.png" <?php echo $editProj ? '' : 'required'; ?>>
                    <?php if ($editProj && $editProj['image']): ?>
                        <div class="mt-2 small text-muted">Current: <a href="../<?php echo $editProj['image']; ?>" target="_blank">View Thumbnail</a></div>
                    <?php endif; ?>
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">GitHub Repository Link</label>
                    <input type="url" class="form-control" name="github_link" value="<?php echo $editProj ? htmlspecialchars($editProj['github_link']) : ''; ?>" placeholder="https://github.com/...">
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">Live Demo Link</label>
                    <input type="url" class="form-control" name="live_link" value="<?php echo $editProj ? htmlspecialchars($editProj['live_link']) : ''; ?>" placeholder="https://...">
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">Source Code Archive (ZIP/RAR)</label>
                    <input type="file" class="form-control" name="source_code_file" accept=".zip,.rar,.pdf">
                    <?php if ($editProj && $editProj['source_code_file']): ?>
                        <div class="mt-2 small text-muted">Current: <?php echo basename($editProj['source_code_file']); ?></div>
                    <?php endif; ?>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary px-4 py-2 w-100"><?php echo $editProj ? 'Save Project' : 'Publish'; ?></button>
                    <?php if ($editProj): ?>
                        <a href="projects.php" class="btn btn-secondary px-3 py-2">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Listings Card -->
    <div class="col-xl-8">
        <div class="admin-card">
            <h5 class="fw-bold mb-4">Published Projects</h5>
            
            <?php if (empty($projects)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-laptop-code fa-3x opacity-25 mb-3"></i>
                    <p class="m-0">No projects published yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Thumbnail</th>
                                <th>Name</th>
                                <th>Technologies</th>
                                <th>Downloads</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($projects as $proj): 
                                // Fetch project download count
                                $dwnCount = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE item_type = 'project_source' AND item_id = ?");
                                $dwnCount->execute([$proj['id']]);
                                $downloads = $dwnCount->fetchColumn();
                            ?>
                                <tr>
                                    <td>
                                        <img src="../<?php echo htmlspecialchars($proj['image']); ?>" style="width: 60px; height: 40px; object-fit: cover; border-radius: 4px;" alt="project">
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($proj['name']); ?></div>
                                        <span class="small text-muted"><?php echo substr(htmlspecialchars($proj['description']), 0, 45) . '...'; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-primary border"><?php echo htmlspecialchars($proj['technologies']); ?></span>
                                    </td>
                                    <td>
                                        <span class="small text-muted"><i class="fas fa-download me-1"></i><?php echo $downloads; ?></span>
                                    </td>
                                    <td>
                                        <a href="projects.php?action=edit&id=<?php echo $proj['id']; ?>" class="btn-action btn-action-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="projects.php?action=delete&id=<?php echo $proj['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn-action btn-action-delete confirm-delete" title="Delete">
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
