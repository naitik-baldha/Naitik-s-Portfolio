<?php
/**
 * Future Projects CRUD Management - Naitik S. Baldha Personal Portfolio
 * Admin controls to add, update, or remove roadmap milestones.
 */

require_once 'includes/header.php';

$message = '';
$messageType = '';

$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Handle Forms
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $status = $_POST['status'] ?? 'Planned';
    
    if (empty($name) || empty($description) || !in_array($status, ['Planned', 'Research', 'In Progress'])) {
        $message = 'All fields are required and status must be valid.';
        $messageType = 'danger';
    } else {
        if ($action === 'add') {
            try {
                $stmt = $pdo->prepare("INSERT INTO future_projects (name, description, status, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)");
                $stmt->execute([$name, $description, $status]);
                log_admin_activity('Add Roadmap Item', 'Added roadmap item: ' . $name . ' (' . $status . ')');
                header("Location: future_projects.php?roadmap_created=1");
                exit;
            } catch (PDOException $e) {
                $message = 'DB Error: ' . $e->getMessage();
                $messageType = 'danger';
            }
        } elseif ($action === 'edit' && $id) {
            try {
                $stmt = $pdo->prepare("UPDATE future_projects SET name = ?, description = ?, status = ? WHERE id = ?");
                $stmt->execute([$name, $description, $status, $id]);
                log_admin_activity('Edit Roadmap Item', 'Updated roadmap item: ' . $name . ' (' . $status . ')');
                header("Location: future_projects.php?roadmap_created=1");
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
        $stmtName = $pdo->prepare("SELECT name FROM future_projects WHERE id = ?");
        $stmtName->execute([$id]);
        $nameVal = $stmtName->fetchColumn();
        
        $stmt = $pdo->prepare("DELETE FROM future_projects WHERE id = ?");
        $stmt->execute([$id]);
        if ($nameVal) {
            log_admin_activity('Delete Roadmap Item', 'Removed roadmap item: ' . $nameVal);
        }
        header("Location: future_projects.php");
        exit;
    } catch (PDOException $e) {
        $message = 'DB Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Edit Object
$editProj = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM future_projects WHERE id = ?");
    $stmt->execute([$id]);
    $editProj = $stmt->fetch();
}

// Fetch Listings
try {
    $future_projects = $pdo->query("SELECT * FROM future_projects ORDER BY id DESC")->fetchAll();
} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Future Projects Roadmap</h2>
        <p class="text-muted">Maintain ideas, planned initiatives, research items, and products in progress.</p>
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
            <h5 class="fw-bold mb-4"><?php echo $editProj ? 'Edit Roadmap Item' : 'Add Roadmap Item'; ?></h5>
            <form method="POST" action="future_projects.php?action=<?php echo $editProj ? 'edit&id=' . $editProj['id'] : 'add'; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="admin-form-group">
                    <label class="admin-label">Project Name</label>
                    <input type="text" class="form-control" name="name" value="<?php echo $editProj ? htmlspecialchars($editProj['name']) : ''; ?>" placeholder="e.g. Threat Intelligence Portal" required>
                </div>
                
                <div class="admin-form-group">
                    <label class="admin-label">Roadmap Status</label>
                    <select class="form-select form-control" name="status">
                        <option value="Planned" <?php echo ($editProj && $editProj['status'] === 'Planned') ? 'selected' : ''; ?>>Planned</option>
                        <option value="Research" <?php echo ($editProj && $editProj['status'] === 'Research') ? 'selected' : ''; ?>>Research</option>
                        <option value="In Progress" <?php echo ($editProj && $editProj['status'] === 'In Progress') ? 'selected' : ''; ?>>In Progress</option>
                    </select>
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">Roadmap Description</label>
                    <textarea class="form-control" name="description" rows="5" placeholder="Description of planned project..." required><?php echo $editProj ? htmlspecialchars($editProj['description']) : ''; ?></textarea>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary px-4 py-2 w-100"><?php echo $editProj ? 'Save Changes' : 'Publish'; ?></button>
                    <?php if ($editProj): ?>
                        <a href="future_projects.php" class="btn btn-secondary px-3 py-2">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- List Card -->
    <div class="col-lg-8">
        <div class="admin-card">
            <h5 class="fw-bold mb-4">Current Roadmap</h5>
            
            <?php if (empty($future_projects)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-map-signs fa-3x opacity-25 mb-3"></i>
                    <p class="m-0">No roadmap items listed yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Project Idea</th>
                                <th>Status</th>
                                <th>Created Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($future_projects as $proj): 
                                $badgeColor = 'bg-secondary';
                                if ($proj['status'] === 'Research') $badgeColor = 'bg-warning text-dark';
                                if ($proj['status'] === 'In Progress') $badgeColor = 'bg-primary';
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($proj['name']); ?></div>
                                        <span class="small text-muted"><?php echo substr(htmlspecialchars($proj['description']), 0, 45) . '...'; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $badgeColor; ?>"><?php echo htmlspecialchars($proj['status']); ?></span>
                                    </td>
                                    <td><?php echo date('Y-m-d', strtotime($proj['created_at'])); ?></td>
                                    <td>
                                        <a href="future_projects.php?action=edit&id=<?php echo $proj['id']; ?>" class="btn-action btn-action-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="future_projects.php?action=delete&id=<?php echo $proj['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn-action btn-action-delete confirm-delete" title="Delete">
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
