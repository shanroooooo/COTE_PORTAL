<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: /login.php');
    exit();
}

$page_title = 'Manage Programs';

// Handle program actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                // Add new program
                $code = trim($_POST['code']);
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($code) || empty($name)) {
                    $_SESSION['error'] = 'Code and name are required';
                } else {
                    try {
                        $db = new Database();
                        $conn = $db->getConnection();
                        
                        $stmt = $conn->prepare("INSERT INTO programs (code, name, description, is_active) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$code, $name, $description, $is_active]);
                        
                        $_SESSION['success'] = 'Program added successfully';
                        header('Location: index.php');
                        exit();
                    } catch (PDOException $e) {
                        if ($e->getCode() == 23000) {
                            $_SESSION['error'] = 'A program with this code already exists';
                        } else {
                            $_SESSION['error'] = 'Error adding program: ' . $e->getMessage();
                        }
                    }
                }
                break;
                
            case 'update':
                // Update existing program
                $id = (int)$_POST['id'];
                $code = trim($_POST['code']);
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($code) || empty($name)) {
                    $_SESSION['error'] = 'Code and name are required';
                } else {
                    try {
                        $db = new Database();
                        $conn = $db->getConnection();
                        
                        $stmt = $conn->prepare("UPDATE programs SET code = ?, name = ?, description = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$code, $name, $description, $is_active, $id]);
                        
                        $_SESSION['success'] = 'Program updated successfully';
                        header('Location: index.php');
                        exit();
                    } catch (PDOException $e) {
                        if ($e->getCode() == 23000) {
                            $_SESSION['error'] = 'A program with this code already exists';
                        } else {
                            $_SESSION['error'] = 'Error updating program: ' . $e->getMessage();
                        }
                    }
                }
                break;
                
            case 'delete':
                // Delete program
                $id = (int)$_POST['id'];
                
                try {
                    $db = new Database();
                    $conn = $db->getConnection();
                    
                    // Check if program is in use
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE program_id = ?");
                    $stmt->execute([$id]);
                    $result = $stmt->fetch();
                    
                    if ($result['count'] > 0) {
                        $_SESSION['error'] = 'Cannot delete program: It is assigned to one or more users';
                    } else {
                        $stmt = $conn->prepare("DELETE FROM programs WHERE id = ?");
                        $stmt->execute([$id]);
                        
                        if ($stmt->rowCount() > 0) {
                            $_SESSION['success'] = 'Program deleted successfully';
                        } else {
                            $_SESSION['error'] = 'Program not found or already deleted';
                        }
                    }
                    
                    header('Location: index.php');
                    exit();
                } catch (PDOException $e) {
                    $_SESSION['error'] = 'Error deleting program: ' . $e->getMessage();
                    header('Location: index.php');
                    exit();
                }
                break;
        }
    }
}

// Get all programs
$programs = [];
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->query("SELECT * FROM programs ORDER BY code");
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = 'Error loading programs: ' . $e->getMessage();
}

// Include header
include '../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Manage Programs</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProgramModal">
        <i class="fas fa-plus me-1"></i> Add Program
    </button>
</div>

<?php if (empty($programs)): ?>
    <div class="alert alert-info">
        No programs found. Add your first program using the button above.
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($programs as $program): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($program['code']); ?></td>
                                <td><?php echo htmlspecialchars($program['name']); ?></td>
                                <td><?php echo htmlspecialchars($program['description'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $program['is_active'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $program['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary me-1 edit-program" 
                                            data-id="<?php echo $program['id']; ?>"
                                            data-code="<?php echo htmlspecialchars($program['code']); ?>"
                                            data-name="<?php echo htmlspecialchars($program['name']); ?>"
                                            data-description="<?php echo htmlspecialchars($program['description'] ?? ''); ?>"
                                            data-is-active="<?php echo $program['is_active']; ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this program? This action cannot be undone.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $program['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash-alt"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Add Program Modal -->
<div class="modal fade" id="addProgramModal" tabindex="-1" aria-labelledby="addProgramModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title" id="addProgramModalLabel">Add New Program</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="code" class="form-label">Program Code <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="code" name="code" required>
                    </div>
                    <div class="mb-3">
                        <label for="name" class="form-label">Program Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Program</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Program Modal -->
<div class="modal fade" id="editProgramModal" tabindex="-1" aria-labelledby="editProgramModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_program_id">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProgramModalLabel">Edit Program</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_code" class="form-label">Program Code <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_code" name="code" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Program Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_description" class="form-label">Description</label>
                        <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active" value="1">
                        <label class="form-check-label" for="edit_is_active">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Program</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Handle edit program button click
document.addEventListener('DOMContentLoaded', function() {
    const editButtons = document.querySelectorAll('.edit-program');
    const editModal = new bootstrap.Modal(document.getElementById('editProgramModal'));
    
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            const code = this.dataset.code;
            const name = this.dataset.name;
            const description = this.dataset.description;
            const isActive = this.dataset.isActive === '1';
            
            document.getElementById('edit_program_id').value = id;
            document.getElementById('edit_code').value = code;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_description').value = description || '';
            document.getElementById('edit_is_active').checked = isActive;
            
            editModal.show();
        });
    });
    
    // Initialize DataTable with responsive and search
    $('.datatable').DataTable({
        responsive: true,
        pageLength: 10,
        order: [[0, 'asc']],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search...",
        }
    });
});
</script>

<?php
// Include footer
include '../includes/admin_footer.php';
?>
