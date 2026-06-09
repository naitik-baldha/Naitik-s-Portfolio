<?php
/**
 * Blogs CRUD Management - Naitik S. Baldha Personal Portfolio
 * Allows the admin to write, edit, publish, and delete blog posts/articles.
 */

require_once 'includes/header.php';

$message = '';
$messageType = '';

$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Reusable Secure Upload Function (for blog post images)
function upload_blog_image($file, $targetDir) {
    $maxSize = 8388608; // 8MB
    if ($file['size'] > $maxSize) {
        return ['status' => 'error', 'message' => 'Image size exceeds 8MB.'];
    }
    
    $tmpName = $file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];
    $allowedMimes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif'
    ];
    
    if (!in_array($ext, $allowedExts) || !isset($allowedMimes[$ext]) || $mime !== $allowedMimes[$ext]) {
        return ['status' => 'error', 'message' => 'Only JPG, JPEG, PNG, and GIF images are allowed.'];
    }
    
    $hashedName = uniqid('blog_', true) . '_' . md5_file($tmpName) . '.' . $ext;
    
    $fullDir = __DIR__ . '/../' . $targetDir;
    if (!file_exists($fullDir)) {
        mkdir($fullDir, 0755, true);
    }
    
    $filePath = $targetDir . '/' . $hashedName;
    if (move_uploaded_file($tmpName, $fullDir . '/' . $hashedName)) {
        return ['status' => 'success', 'file_path' => $filePath];
    }
    
    return ['status' => 'error', 'message' => 'Failed to save blog image.'];
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $status = $_POST['status'] ?? 'Published';
    $author = $_SESSION['admin_username'] ?? 'Naitik S. Baldha';
    
    if (empty($title) || empty($content)) {
        $message = 'Title and Content are required.';
        $messageType = 'danger';
    } else {
        if ($action === 'add') {
            $imagePath = null;
            if (isset($_FILES['blog_image']) && $_FILES['blog_image']['error'] === UPLOAD_ERR_OK) {
                $uploadRes = upload_blog_image($_FILES['blog_image'], 'uploads/blogs');
                if ($uploadRes['status'] === 'success') {
                    $imagePath = $uploadRes['file_path'];
                } else {
                    $message = $uploadRes['message'];
                    $messageType = 'danger';
                }
            }
            
            if ($messageType !== 'danger') {
                try {
                    $stmt = $pdo->prepare("INSERT INTO blogs (title, content, image, author, status, created_at) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)");
                    $stmt->execute([$title, $content, $imagePath, $author, $status]);
                    log_admin_activity('Add Blog Post', 'Published article: ' . $title);
                    header("Location: blogs.php?blog_created=1");
                    exit;
                } catch (PDOException $e) {
                    $message = 'DB Error: ' . $e->getMessage();
                    $messageType = 'danger';
                }
            }
        } elseif ($action === 'edit' && $id) {
            try {
                $curr = $pdo->prepare("SELECT image FROM blogs WHERE id = ?");
                $curr->execute([$id]);
                $blog = $curr->fetch();
                $imagePath = $blog['image'] ?? null;
                
                if (isset($_FILES['blog_image']) && $_FILES['blog_image']['error'] === UPLOAD_ERR_OK) {
                    $uploadRes = upload_blog_image($_FILES['blog_image'], 'uploads/blogs');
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
                    $stmt = $pdo->prepare("UPDATE blogs SET title = ?, content = ?, image = ?, status = ? WHERE id = ?");
                    $stmt->execute([$title, $content, $imagePath, $status, $id]);
                    log_admin_activity('Edit Blog Post', 'Updated article details: ' . $title);
                    header("Location: blogs.php?blog_updated=1");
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
        $curr = $pdo->prepare("SELECT title, image FROM blogs WHERE id = ?");
        $curr->execute([$id]);
        $blog = $curr->fetch();
        
        if ($blog) {
            if ($blog['image'] && file_exists(__DIR__ . '/../' . $blog['image'])) {
                unlink(__DIR__ . '/../' . $blog['image']);
            }
            $stmt = $pdo->prepare("DELETE FROM blogs WHERE id = ?");
            $stmt->execute([$id]);
            log_admin_activity('Delete Blog Post', 'Removed article: ' . $blog['title']);
            header("Location: blogs.php");
            exit;
        }
    } catch (PDOException $e) {
        $message = 'DB Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Edit Object
$editBlog = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM blogs WHERE id = ?");
    $stmt->execute([$id]);
    $editBlog = $stmt->fetch();
}

// Fetch Listings
try {
    $blogsList = $pdo->query("SELECT * FROM blogs ORDER BY id DESC")->fetchAll();
} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Blog Posts Management</h2>
        <p class="text-muted">Publish articles, updates, guides, and tech tutorials on your portfolio website.</p>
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
    <div class="col-12 col-xl-5">
        <div class="admin-card">
            <h5 class="fw-bold mb-4"><?php echo $editBlog ? 'Edit Blog Post' : 'Publish New Article'; ?></h5>
            <form method="POST" action="blogs.php?action=<?php echo $editBlog ? 'edit&id=' . $editBlog['id'] : 'add'; ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="admin-form-group">
                    <label class="admin-label">Article Title</label>
                    <input type="text" class="form-control" name="title" value="<?php echo $editBlog ? htmlspecialchars($editBlog['title']) : ''; ?>" placeholder="e.g. Setting Up a Home Lab for Security" required>
                </div>
                
                <div class="row">
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">Publishing Status</label>
                        <select class="form-select form-control" name="status">
                            <option value="Published" <?php echo ($editBlog && $editBlog['status'] === 'Published') ? 'selected' : ''; ?>>Published</option>
                            <option value="Draft" <?php echo ($editBlog && $editBlog['status'] === 'Draft') ? 'selected' : ''; ?>>Draft</option>
                        </select>
                    </div>
                    <div class="col-md-6 admin-form-group">
                        <label class="admin-label">Article Thumbnail (Optional)</label>
                        <input type="file" class="form-control" name="blog_image" accept=".jpg,.jpeg,.png,.gif">
                    </div>
                </div>
                
                <?php if ($editBlog && $editBlog['image']): ?>
                    <div class="mb-3">
                        <span class="small text-muted d-block mb-1">Current Image:</span>
                        <img src="../<?php echo htmlspecialchars($editBlog['image']); ?>" class="img-thumbnail" style="max-height: 100px; object-fit: cover;" alt="Thumbnail">
                    </div>
                <?php endif; ?>

                <div class="admin-form-group">
                    <label class="admin-label">Article Content</label>
                    <textarea class="form-control" name="content" rows="12" placeholder="Write article content here..." required><?php echo $editBlog ? htmlspecialchars($editBlog['content']) : ''; ?></textarea>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary px-4 py-2 w-100"><?php echo $editBlog ? 'Save Changes' : 'Publish Article'; ?></button>
                    <?php if ($editBlog): ?>
                        <a href="blogs.php" class="btn btn-secondary px-3 py-2">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- List Card -->
    <div class="col-12 col-xl-7">
        <div class="admin-card">
            <h5 class="fw-bold mb-4">Published Articles</h5>
            
            <?php if (empty($blogsList)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-blog fa-3x opacity-25 mb-3"></i>
                    <p class="m-0">No articles published yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($blogsList as $blog): ?>
                                <tr>
                                    <td>
                                        <?php if ($blog['image']): ?>
                                            <img src="../<?php echo htmlspecialchars($blog['image']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;" alt="blog">
                                        <?php else: ?>
                                            <div class="bg-light d-flex align-items-center justify-content-center border rounded" style="width: 50px; height: 50px;">
                                                <i class="fas fa-image text-muted opacity-50"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark text-truncate" style="max-width: 200px;"><?php echo htmlspecialchars($blog['title']); ?></div>
                                        <span class="small text-muted">By: <?php echo htmlspecialchars($blog['author']); ?></span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $blog['status'] === 'Published' ? 'bg-success' : 'bg-secondary'; ?>">
                                            <?php echo htmlspecialchars($blog['status']); ?>
                                        </span>
                                    </td>
                                    <td class="small"><?php echo date('Y-m-d', strtotime($blog['created_at'])); ?></td>
                                    <td>
                                        <a href="blogs.php?action=edit&id=<?php echo $blog['id']; ?>" class="btn-action btn-action-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="blogs.php?action=delete&id=<?php echo $blog['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn-action btn-action-delete confirm-delete" title="Delete">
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
