<?php
/**
 * Education CRUD Management - Naitik S. Baldha Personal Portfolio
 * Allows the admin to publish, update, and remove educational items.
 */

require_once 'includes/header.php';

$message = '';
$messageType = '';

$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Handle Forms
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $degree = trim($_POST['degree']);
    $institution = trim($_POST['institution']);
    $duration = trim($_POST['duration']);
    $score = trim($_POST['score']);
    
    if (empty($degree) || empty($institution) || empty($duration)) {
        $message = 'Degree, Institution, and Duration are required.';
        $messageType = 'danger';
    } else {
        if ($action === 'add') {
            try {
                $stmt = $pdo->prepare("INSERT INTO education (degree, institution, duration, score, created_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)");
                $stmt->execute([$degree, $institution, $duration, $score]);
                log_admin_activity('Add Education', 'Added education: ' . $degree . ' at ' . $institution);
                header("Location: education.php?edu_created=1");
                exit;
            } catch (PDOException $e) {
                $message = 'DB Error: ' . $e->getMessage();
                $messageType = 'danger';
            }
        } elseif ($action === 'edit' && $id) {
            try {
                $stmt = $pdo->prepare("UPDATE education SET degree = ?, institution = ?, duration = ?, score = ? WHERE id = ?");
                $stmt->execute([$degree, $institution, $duration, $score, $id]);
                log_admin_activity('Edit Education', 'Updated education: ' . $degree . ' at ' . $institution);
                header("Location: education.php?edu_updated=1");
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
        $stmtName = $pdo->prepare("SELECT degree, institution FROM education WHERE id = ?");
        $stmtName->execute([$id]);
        $edu = $stmtName->fetch();
        
        $stmt = $pdo->prepare("DELETE FROM education WHERE id = ?");
        $stmt->execute([$id]);
        if ($edu) {
            log_admin_activity('Delete Education', 'Removed education: ' . $edu['degree'] . ' at ' . $edu['institution']);
        }
        header("Location: education.php");
        exit;
    } catch (PDOException $e) {
        $message = 'DB Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Edit Object
$editEdu = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM education WHERE id = ?");
    $stmt->execute([$id]);
    $editEdu = $stmt->fetch();
}

// Fetch Listings
try {
    $educationList = $pdo->query("SELECT * FROM education ORDER BY id DESC")->fetchAll();
} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Education Management</h2>
        <p class="text-muted">Maintain your degrees, certificates, schools, and academic records.</p>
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
            <h5 class="fw-bold mb-4"><?php echo $editEdu ? 'Edit Education Entry' : 'Add Education Entry'; ?></h5>
            <form method="POST" action="education.php?action=<?php echo $editEdu ? 'edit&id=' . $editEdu['id'] : 'add'; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="admin-form-group">
                    <label class="admin-label">Degree / Course</label>
                    <input type="text" class="form-control" name="degree" value="<?php echo $editEdu ? htmlspecialchars($editEdu['degree']) : ''; ?>" placeholder="e.g. Integrated M.Sc. IT" required>
                </div>
                
                <div class="admin-form-group">
                    <label class="admin-label">Institution / School</label>
                    <input type="text" class="form-control" name="institution" value="<?php echo $editEdu ? htmlspecialchars($editEdu['institution']) : ''; ?>" placeholder="e.g. SSASIT, Surat" required>
                </div>
                
                <div class="admin-form-group">
                    <label class="admin-label">Duration Text</label>
                    <input type="text" class="form-control" name="duration" value="<?php echo $editEdu ? htmlspecialchars($editEdu['duration']) : ''; ?>" placeholder="e.g. 2021 - 2026 or 2022" required>
                </div>

                <div class="admin-form-group">
                    <label class="admin-label">Score / CGPA (Optional)</label>
                    <input type="text" class="form-control" name="score" value="<?php echo $editEdu ? htmlspecialchars($editEdu['score']) : ''; ?>" placeholder="e.g. 8.5 CGPA or 90%">
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary px-4 py-2 w-100"><?php echo $editEdu ? 'Save Changes' : 'Save'; ?></button>
                    <?php if ($editEdu): ?>
                        <a href="education.php" class="btn btn-secondary px-3 py-2">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- List Card -->
    <div class="col-lg-8">
        <div class="admin-card">
            <h5 class="fw-bold mb-4">Education History</h5>
            
            <?php if (empty($educationList)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-graduation-cap fa-3x opacity-25 mb-3"></i>
                    <p class="m-0">No education entries registered yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Degree</th>
                                <th>Institution</th>
                                <th>Duration</th>
                                <th>Score</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($educationList as $edu): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($edu['degree']); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($edu['institution']); ?></td>
                                    <td><?php echo htmlspecialchars($edu['duration']); ?></td>
                                    <td><?php echo htmlspecialchars($edu['score'] ?: 'N/A'); ?></td>
                                    <td>
                                        <a href="education.php?action=edit&id=<?php echo $edu['id']; ?>" class="btn-action btn-action-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="education.php?action=delete&id=<?php echo $edu['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" class="btn-action btn-action-delete confirm-delete" title="Delete">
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
