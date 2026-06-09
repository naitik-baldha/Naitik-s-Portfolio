<?php
/**
 * Online Platforms Management CRUD - Naitik S. Baldha Personal Portfolio
 * Allows administration of platform cards, links, and icons.
 */

require_once 'includes/header.php';

$message = '';
$messageType = '';

$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Handle Forms
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $platform_name = trim($_POST['platform_name']);
    $url = trim($_POST['url']);
    $icon = trim($_POST['icon'] ?? 'fas fa-link');
    
    if (empty($platform_name) || empty($url)) {
        $message = 'Platform Name and URL are required.';
        $messageType = 'danger';
    } elseif (!filter_var($url, FILTER_VALIDATE_URL)) {
        $message = 'Please enter a valid URL (including https://).';
        $messageType = 'danger';
    } else {
        if ($action === 'add') {
            try {
                $stmt = $pdo->prepare("INSERT INTO social_links (platform_name, url, icon, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)");
                $stmt->execute([$platform_name, $url, $icon]);
                log_admin_activity('Add Platform Link', 'Added platform link: ' . $platform_name);
                header("Location: social_links.php?link_created=1");
                exit;
            } catch (PDOException $e) {
                $message = 'DB Error: ' . $e->getMessage();
                $messageType = 'danger';
            }
        } elseif ($action === 'edit' && $id) {
            try {
                $stmt = $pdo->prepare("UPDATE social_links SET platform_name = ?, url = ?, icon = ? WHERE id = ?");
                $stmt->execute([$platform_name, $url, $icon, $id]);
                log_admin_activity('Edit Platform Link', 'Updated platform link: ' . $platform_name);
                header("Location: social_links.php?link_updated=1");
                exit;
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
        $stmtName = $pdo->prepare("SELECT platform_name FROM social_links WHERE id = ?");
        $stmtName->execute([$id]);
        $platform_name_val = $stmtName->fetchColumn();
        
        $stmt = $pdo->prepare("DELETE FROM social_links WHERE id = ?");
        $stmt->execute([$id]);
        if ($platform_name_val) {
            log_admin_activity('Delete Platform Link', 'Removed platform link: ' . $platform_name_val);
        }
        header("Location: social_links.php");
        exit;
    } catch (PDOException $e) {
        $message = 'DB Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Edit Object
$editLink = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM social_links WHERE id = ?");
    $stmt->execute([$id]);
    $editLink = $stmt->fetch();
}

// Fetch Listings
try {
    $social_links = $pdo->query("SELECT * FROM social_links ORDER BY platform_name ASC")->fetchAll();
} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Online Platforms Management</h2>
        <p class="text-muted">Manage the cybersecurity platforms and social media cards links shown in the user panel.</p>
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
            <h5 class="fw-bold mb-4"><?php echo $editLink ? 'Edit Platform Link' : 'Add Platform Link'; ?></h5>
            <form method="POST" action="social_links.php?action=<?php echo $editLink ? 'edit&id=' . $editLink['id'] : 'add'; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="admin-form-group">
                    <label class="admin-label">Platform Name</label>
                    <input type="text" class="form-control" name="platform_name" value="<?php echo $editLink ? htmlspecialchars($editLink['platform_name']) : ''; ?>" placeholder="e.g. TryHackMe or GitHub" required>
                </div>
                
                <div class="admin-form-group">
                    <label class="admin-label">Profile / Portal URL</label>
                    <input type="url" class="form-control" name="url" value="<?php echo $editLink ? htmlspecialchars($editLink['url']) : ''; ?>" placeholder="https://..." required>
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">FontAwesome Icon Class</label>
                    <input type="text" class="form-control" name="icon" value="<?php echo $editLink ? htmlspecialchars($editLink['icon']) : 'fab fa-github'; ?>" placeholder="e.g. fab fa-github or fas fa-terminal" required>
                    <span class="small text-muted mt-1 d-block"><i class="fas fa-info-circle me-1"></i>Classes like: fab fa-github, fab fa-linkedin, fas fa-shield-alt, fas fa-globe</span>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary px-4 py-2 w-100"><?php echo $editLink ? 'Save Changes' : 'Save'; ?></button>
                    <?php if ($editLink): ?>
                        <a href="social_links.php" class="btn btn-secondary px-3 py-2">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- List Card -->
    <div class="col-lg-8">
        <div class="admin-card">
            <h5 class="fw-bold mb-4">Published Platform Links</h5>
            
            <?php if (empty($social_links)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-link fa-3x opacity-25 mb-3"></i>
                    <p class="m-0">No online platform links published yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Icon</th>
                                <th>Platform Name</th>
                                <th>URL Link</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($social_links as $link): ?>
                                <tr>
                                    <td>
                                        <div class="bg-primary-light text-primary rounded p-2 text-center" style="width: 38px; height: 38px;">
                                            <i class="<?php echo htmlspecialchars($link['icon']); ?>"></i>
                                        </div>
                                    </td>
                                    <td class="fw-bold text-dark"><?php echo htmlspecialchars($link['platform_name']); ?></td>
                                    <td>
                                        <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" class="small text-truncate d-inline-block" style="max-width: 300px;"><?php echo htmlspecialchars($link['url']); ?></a>
                                    </td>
                                    <td>
                                        <a href="social_links.php?action=edit&id=<?php echo $link['id']; ?>" class="btn-action btn-action-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="social_links.php?action=delete&id=<?php echo $link['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn-action btn-action-delete confirm-delete" title="Delete">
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
