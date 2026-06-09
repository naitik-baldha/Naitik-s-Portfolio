<?php
/**
 * Experience CRUD Management - Naitik S. Baldha Personal Portfolio
 * Allows administration of timeline positions, organization history, and duties.
 */

require_once 'includes/header.php';

$message = '';
$messageType = '';

$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Handle Forms
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $position = trim($_POST['position']);
    $organization = trim($_POST['organization']);
    $duration = trim($_POST['duration']);
    $description = trim($_POST['description']);
    
    if (empty($position) || empty($organization) || empty($duration) || empty($description)) {
        $message = 'All fields are required.';
        $messageType = 'danger';
    } else {
        if ($action === 'add') {
            try {
                $stmt = $pdo->prepare("INSERT INTO experiences (position, organization, duration, description, created_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)");
                $stmt->execute([$position, $organization, $duration, $description]);
                log_admin_activity('Add Experience', 'Added timeline experience: ' . $position . ' at ' . $organization);
                header("Location: experiences.php?exp_created=1");
                exit;
            } catch (PDOException $e) {
                $message = 'DB Error: ' . $e->getMessage();
                $messageType = 'danger';
            }
        } elseif ($action === 'edit' && $id) {
            try {
                $stmt = $pdo->prepare("UPDATE experiences SET position = ?, organization = ?, duration = ?, description = ? WHERE id = ?");
                $stmt->execute([$position, $organization, $duration, $description, $id]);
                log_admin_activity('Edit Experience', 'Updated timeline experience: ' . $position . ' at ' . $organization);
                header("Location: experiences.php?exp_created=1");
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
        $stmtName = $pdo->prepare("SELECT position, organization FROM experiences WHERE id = ?");
        $stmtName->execute([$id]);
        $exp = $stmtName->fetch();
        
        $stmt = $pdo->prepare("DELETE FROM experiences WHERE id = ?");
        $stmt->execute([$id]);
        if ($exp) {
            log_admin_activity('Delete Experience', 'Removed timeline experience: ' . $exp['position'] . ' at ' . $exp['organization']);
        }
        header("Location: experiences.php");
        exit;
    } catch (PDOException $e) {
        $message = 'DB Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Edit Object
$editExp = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM experiences WHERE id = ?");
    $stmt->execute([$id]);
    $editExp = $stmt->fetch();
}

// Fetch Listings
try {
    $experiences = $pdo->query("SELECT * FROM experiences ORDER BY id DESC")->fetchAll();
} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Experience Timeline Management</h2>
        <p class="text-muted">Maintain professional work experiences, internships, and educational achievements.</p>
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
            <h5 class="fw-bold mb-4"><?php echo $editExp ? 'Edit Experience' : 'Add Experience'; ?></h5>
            <form method="POST" action="experiences.php?action=<?php echo $editExp ? 'edit&id=' . $editExp['id'] : 'add'; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="admin-form-group">
                    <label class="admin-label">Position / Title</label>
                    <input type="text" class="form-control" name="position" value="<?php echo $editExp ? htmlspecialchars($editExp['position']) : ''; ?>" placeholder="e.g. Cyber Security Intern" required>
                </div>
                
                <div class="admin-form-group">
                    <label class="admin-label">Organization / Company</label>
                    <input type="text" class="form-control" name="organization" value="<?php echo $editExp ? htmlspecialchars($editExp['organization']) : ''; ?>" placeholder="e.g. SSASIT" required>
                </div>
                
                <div class="admin-form-group">
                    <label class="admin-label">Duration Text</label>
                    <input type="text" class="form-control" name="duration" value="<?php echo $editExp ? htmlspecialchars($editExp['duration']) : ''; ?>" placeholder="e.g. Jun 2025 - Present or FY 2026" required>
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">Description / Responsibilities</label>
                    <textarea class="form-control" name="description" rows="5" placeholder="Key responsibilities and achievements..." required><?php echo $editExp ? htmlspecialchars($editExp['description']) : ''; ?></textarea>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary px-4 py-2 w-100"><?php echo $editExp ? 'Save Timeline' : 'Save'; ?></button>
                    <?php if ($editExp): ?>
                        <a href="experiences.php" class="btn btn-secondary px-3 py-2">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- List Card -->
    <div class="col-lg-8">
        <div class="admin-card">
            <h5 class="fw-bold mb-4">Timeline History</h5>
            
            <?php if (empty($experiences)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-briefcase fa-3x opacity-25 mb-3"></i>
                    <p class="m-0">No experiences registered in the timeline yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Position</th>
                                <th>Organization</th>
                                <th>Duration</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($experiences as $exp): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($exp['position']); ?></div>
                                        <span class="small text-muted"><?php echo substr(htmlspecialchars($exp['description']), 0, 45) . '...'; ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($exp['organization']); ?></td>
                                    <td><?php echo htmlspecialchars($exp['duration']); ?></td>
                                    <td>
                                        <a href="experiences.php?action=edit&id=<?php echo $exp['id']; ?>" class="btn-action btn-action-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="experiences.php?action=delete&id=<?php echo $exp['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn-action btn-action-delete confirm-delete" title="Delete">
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
