<?php
/**
 * Skills Management CRUD - Naitik S. Baldha Personal Portfolio
 * Allows the admin to view, create, update, and delete skills.
 */

require_once 'includes/header.php';

$message = '';
$messageType = '';

// Handle CRUD Operations
$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $icon = trim($_POST['icon'] ?? 'fas fa-code');
    $level = isset($_POST['level']) ? (int)$_POST['level'] : 0;
    
    if (empty($name) || $level < 0 || $level > 100) {
        $message = 'Valid skill name and level (0-100) are required.';
        $messageType = 'danger';
    } else {
        if ($action === 'add') {
            try {
                $stmt = $pdo->prepare("INSERT INTO skills (name, icon, level, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)");
                $stmt->execute([$name, $icon, $level]);
                log_admin_activity('Add Skill', 'Added technical skill: ' . $name);
                header("Location: skills.php?skill_created=1");
                exit;
            } catch (PDOException $e) {
                $message = 'Database error: ' . $e->getMessage();
                $messageType = 'danger';
            }
        } elseif ($action === 'edit' && $id) {
            try {
                $stmt = $pdo->prepare("UPDATE skills SET name = ?, icon = ?, level = ? WHERE id = ?");
                $stmt->execute([$name, $icon, $level, $id]);
                log_admin_activity('Edit Skill', 'Updated technical skill: ' . $name);
                header("Location: skills.php?skill_updated=1");
                exit;
            } catch (PDOException $e) {
                $message = 'Database error: ' . $e->getMessage();
                $messageType = 'danger';
            }
        }
    }
}

// Handle Delete Action
if ($action === 'delete' && $id) {
    try {
        $stmtName = $pdo->prepare("SELECT name FROM skills WHERE id = ?");
        $stmtName->execute([$id]);
        $sName = $stmtName->fetchColumn();
        
        $stmt = $pdo->prepare("DELETE FROM skills WHERE id = ?");
        $stmt->execute([$id]);
        log_admin_activity('Delete Skill', 'Removed technical skill: ' . ($sName ?: $id));
        header("Location: skills.php");
        exit;
    } catch (PDOException $e) {
        $message = 'Database error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Fetch single skill for editing
$editSkill = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM skills WHERE id = ?");
    $stmt->execute([$id]);
    $editSkill = $stmt->fetch();
}

// Fetch all skills
try {
    $skills = $pdo->query("SELECT * FROM skills ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Skills Management</h2>
        <p class="text-muted">Manage the technologies, tools, and levels displayed in the skills section.</p>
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
    <!-- Form Panel (Add / Edit) -->
    <div class="col-lg-4">
        <div class="admin-card">
            <h5 class="fw-bold mb-4"><?php echo $editSkill ? 'Edit Skill' : 'Add New Skill'; ?></h5>
            <form method="POST" action="skills.php?action=<?php echo $editSkill ? 'edit&id=' . $editSkill['id'] : 'add'; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="admin-form-group">
                    <label class="admin-label">Skill Name</label>
                    <input type="text" class="form-control" name="name" value="<?php echo $editSkill ? htmlspecialchars($editSkill['name']) : ''; ?>" placeholder="e.g. JavaScript" required>
                </div>
                
                <div class="admin-form-group">
                    <label class="admin-label">FontAwesome Icon Class</label>
                    <input type="text" class="form-control" name="icon" value="<?php echo $editSkill ? htmlspecialchars($editSkill['icon']) : 'fab fa-js'; ?>" placeholder="e.g. fab fa-js or fas fa-shield-alt" required>
                    <span class="small text-muted mt-1 d-block"><i class="fas fa-info-circle me-1"></i>Supports all FontAwesome v6 classes</span>
                </div>
                
                <div class="admin-form-group">
                    <label class="admin-label">Skill Level (%)</label>
                    <input type="number" class="form-control" name="level" value="<?php echo $editSkill ? (int)$editSkill['level'] : '80'; ?>" min="0" max="100" required>
                </div>
                
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary px-4 py-2 w-100"><?php echo $editSkill ? 'Save Changes' : 'Add Skill'; ?></button>
                    <?php if ($editSkill): ?>
                        <a href="skills.php" class="btn btn-secondary px-3 py-2">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Listings Panel -->
    <div class="col-lg-8">
        <div class="admin-card">
            <h5 class="fw-bold mb-4">Current Skills</h5>
            <?php if (empty($skills)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-tools fa-3x opacity-25 mb-3"></i>
                    <p class="m-0">No skills added yet. Use the form to add one.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Icon</th>
                                <th>Name</th>
                                <th>Level</th>
                                <th>Progress</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($skills as $skill): ?>
                                <tr>
                                    <td>
                                        <div class="bg-primary-light text-primary rounded p-2 text-center" style="width: 38px; height: 38px;">
                                            <i class="<?php echo htmlspecialchars($skill['icon']); ?>"></i>
                                        </div>
                                    </td>
                                    <td class="fw-bold text-dark"><?php echo htmlspecialchars($skill['name']); ?></td>
                                    <td><?php echo $skill['level']; ?>%</td>
                                    <td style="width: 40%;">
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar" style="width: <?php echo $skill['level']; ?>%; background: var(--primary-gradient);"></div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="skills.php?action=edit&id=<?php echo $skill['id']; ?>" class="btn-action btn-action-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="skills.php?action=delete&id=<?php echo $skill['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn-action btn-action-delete confirm-delete" title="Delete">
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
