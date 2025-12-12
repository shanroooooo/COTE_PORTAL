<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: /login.php');
    exit();
}

$page_title = 'Manage Subjects';

// Handle subject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                // Add new subject
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $category_id = (int)$_POST['category_id'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($name) || empty($category_id)) {
                    $_SESSION['error'] = 'Name and category are required';
                } else {
                    try {
                        $db = new Database();
                        $conn = $db->getConnection();
                        
                        $stmt = $conn->prepare("INSERT INTO subjects (name, description, category_id, is_active) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$name, $description, $category_id, $is_active]);
                        
                        $_SESSION['success'] = 'Subject added successfully';
                        header('Location: index.php');
                        exit();
                    } catch (PDOException $e) {
                        if ($e->getCode() == 23000) {
                            $_SESSION['error'] = 'A subject with this name already exists';
                        } else {
                            $_SESSION['error'] = 'Error adding subject: ' . $e->getMessage();
                        }
                    }
                }
                break;
                
            case 'update':
                // Update existing subject
                $id = (int)$_POST['id'];
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $category_id = (int)$_POST['category_id'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($name) || empty($category_id)) {
                    $_SESSION['error'] = 'Name and category are required';
                } else {
                    try {
                        $db = new Database();
                        $conn = $db->getConnection();
                        
                        $stmt = $conn->prepare("UPDATE subjects SET name = ?, description = ?, category_id = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$name, $description, $category_id, $is_active, $id]);
                        
                        $_SESSION['success'] = 'Subject updated successfully';
                        header('Location: index.php');
                        exit();
                    } catch (PDOException $e) {
                        if ($e->getCode() == 23000) {
                            $_SESSION['error'] = 'A subject with this name already exists';
                        } else {
                            $_SESSION['error'] = 'Error updating subject: ' . $e->getMessage();
                        }
                    }
                }
                break;
                
            case 'delete':
                // Delete subject
                $id = (int)$_POST['id'];
                
                try {
                    $db = new Database();
                    $conn = $db->getConnection();
                    
                    // Check if subject is in use
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tutor_subjects WHERE subject_id = ?");
                    $stmt->execute([$id]);
                    $result = $stmt->fetch();
                    
                    if ($result['count'] > 0) {
                        $_SESSION['error'] = 'Cannot delete subject: It is assigned to one or more tutors';
                    } else {
                        $stmt = $conn->prepare("DELETE FROM subjects WHERE id = ?");
                        $stmt->execute([$id]);
                        
                        if ($stmt->rowCount() > 0) {
                            $_SESSION['success'] = 'Subject deleted successfully';
                        } else {
                            $_SESSION['error'] = 'Subject not found or already deleted';
                        }
                    }
                    
                    header('Location: index.php');
                    exit();
                } catch (PDOException $e) {
                    $_SESSION['error'] = 'Error deleting subject: ' . $e->getMessage();
                    header('Location: index.php');
                    exit();
                }
                break;
        }
    }
}

// Get all subjects with category names
$subjects = [];
$categories = [];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get subjects with category names
    $stmt = $conn->query("
        SELECT s.*, c.name as category_name 
        FROM subjects s 
        LEFT JOIN categories c ON s.category_id = c.id 
        ORDER BY c.name, s.name
    ");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all categories for dropdowns
    $stmt = $conn->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $_SESSION['error'] = 'Error loading data: ' . $e->getMessage();
}

// Include header
include '../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Manage Subjects</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
        <i class="fas fa-plus me-1"></i> Add Subject
    </button>
</div>

<?php if (empty($subjects)): ?>
    <div class="alert alert-info">
        No subjects found. Add your first subject using the button above.
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subjects as $subject): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($subject['name']); ?></td>
                                <td><?php echo htmlspecialchars($subject['category_name'] ?? 'Uncategorized'); ?></td>
                                <td><?php echo htmlspecialchars($subject['description'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $subject['is_active'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $subject['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary me-1 edit-subject" 
                                            data-id="<?php echo $subject['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($subject['name']); ?>"
                                            data-description="<?php echo htmlspecialchars($subject['description'] ?? ''); ?>"
                                            data-category-id="<?php echo $subject['category_id']; ?>"
                                            data-is-active="<?php echo $subject['is_active']; ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this subject? This action cannot be undone.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $subject['id']; ?>">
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

<!-- Add Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1" aria-labelledby="addSubjectModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title" id="addSubjectModalLabel">Add New Subject</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Subject Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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
                    <button type="submit" class="btn btn-primary">Save Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Subject Modal -->
<div class="modal fade" id="editSubjectModal" tabindex="-1" aria-labelledby="editSubjectModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_subject_id">
                <div class="modal-header">
                    <h5 class="modal-title" id="editSubjectModalLabel">Edit Subject</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Subject Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_category_id" class="form-label">Category <span class="text-danger">*</span></label>
                        <select class="form-select" id="edit_category_id" name="category_id" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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
                    <button type="submit" class="btn btn-primary">Update Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Handle edit subject button click
document.addEventListener('DOMContentLoaded', function() {
    const editButtons = document.querySelectorAll('.edit-subject');
    const editModal = new bootstrap.Modal(document.getElementById('editSubjectModal'));
    
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            const name = this.dataset.name;
            const description = this.dataset.description || '';
            const categoryId = this.dataset.categoryId;
            const isActive = this.dataset.isActive === '1';
            
            document.getElementById('edit_subject_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_category_id').value = categoryId;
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
        },
        columnDefs: [
            { orderable: false, targets: -1 } // Disable sorting on actions column
        ]
    });
});
</script>

<?php
// Include footer
include '../includes/admin_footer.php';
?>
