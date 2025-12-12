<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$message_type = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['credential_photo']) && isset($_POST['tutor_id'])) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $tutor_id = (int)$_POST['tutor_id'];
        
        // Verify tutor exists
        $stmt = $conn->prepare("
            SELECT u.id, u.first_name, u.last_name, u.email 
            FROM users u 
            JOIN tutor_profiles tp ON u.id = tp.user_id 
            WHERE u.id = ? AND u.role = 'tutor'
        ");
        $stmt->execute([$tutor_id]);
        $tutor = $stmt->fetch();
        
        if (!$tutor) {
            throw new Exception('Tutor not found!');
        }
        
        // Handle credential upload
        if (isset($_FILES['credential_photo']) && $_FILES['credential_photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/credentials/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['credential_photo']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $file_name = 'credential_' . $tutor_id . '_' . time() . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['credential_photo']['tmp_name'], $file_path)) {
                    // Update the tutor profile with the credential file
                    $stmt = $conn->prepare("UPDATE tutor_profiles SET credential_file = ?, credential_verified = 0 WHERE user_id = ?");
                    $stmt->execute([$file_path, $tutor_id]);
                    
                    $message = "Credential uploaded successfully for " . $tutor['first_name'] . " " . $tutor['last_name'] . "!";
                    $message_type = 'success';
                } else {
                    $message = 'Failed to upload file. Please try again.';
                    $message_type = 'danger';
                }
            } else {
                $message = 'Invalid file format. Please upload JPG, PNG, or PDF files only.';
                $message_type = 'danger';
            }
        } else {
            $error_messages = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize (2MB)',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
            ];
            $error_code = $_FILES['credential_photo']['error'] ?? UPLOAD_ERR_NO_FILE;
            $message = 'Upload error: ' . ($error_messages[$error_code] ?? 'Unknown error');
            $message_type = 'danger';
        }
    } catch (Exception $e) {
        $message = 'An error occurred: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get all tutors without credentials
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->query("
        SELECT u.id, u.first_name, u.last_name, u.email, u.created_at, tp.credential_file
        FROM users u 
        JOIN tutor_profiles tp ON u.id = tp.user_id 
        WHERE u.role = 'tutor'
        ORDER BY u.created_at DESC
    ");
    $tutors = $stmt->fetchAll();
} catch (Exception $e) {
    $tutors = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Tutor Credentials - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .admin-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
        }
        .tutor-card {
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        .tutor-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .upload-area {
            border: 2px dashed #007bff;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .upload-area:hover {
            border-color: #0056b3;
            background-color: rgba(0, 123, 255, 0.05);
        }
        .upload-area.dragover {
            border-color: #28a745;
            background-color: rgba(40, 167, 69, 0.1);
        }
        .credential-status {
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="admin-container p-5">
                    <div class="text-center mb-4">
                        <h2 class="text-primary">
                            <i class="fas fa-upload me-2"></i>
                            Upload Tutor Credentials
                        </h2>
                        <p class="text-muted">Upload credential photos for tutors who registered without them</p>
                    </div>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                            <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                            <?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <?php foreach ($tutors as $tutor): ?>
                        <div class="col-md-6 mb-4">
                            <div class="tutor-card">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                                        <?php echo strtoupper(substr($tutor['first_name'], 0, 1) . substr($tutor['last_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <h5 class="mb-1"><?php echo htmlspecialchars($tutor['first_name'] . ' ' . $tutor['last_name']); ?></h5>
                                        <small class="text-muted"><?php echo htmlspecialchars($tutor['email']); ?></small>
                                    </div>
                                </div>
                                
                                <div class="credential-status mb-3">
                                    <?php if ($tutor['credential_file']): ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-check me-1"></i>Credential Uploaded
                                        </span>
                                        <br><small class="text-muted">File: <?php echo basename($tutor['credential_file']); ?></small>
                                    <?php else: ?>
                                        <span class="badge bg-warning">
                                            <i class="fas fa-exclamation-triangle me-1"></i>No Credential
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <?php if (!$tutor['credential_file']): ?>
                                <form method="POST" enctype="multipart/form-data" class="upload-form">
                                    <input type="hidden" name="tutor_id" value="<?php echo $tutor['id']; ?>">
                                    
                                    <div class="upload-area" data-tutor-id="<?php echo $tutor['id']; ?>">
                                        <div class="upload-content">
                                            <i class="fas fa-cloud-upload-alt fa-2x text-primary mb-2"></i>
                                            <h6>Upload Credential for <?php echo htmlspecialchars($tutor['first_name']); ?></h6>
                                            <p class="text-muted small mb-0">Click to browse or drag and drop</p>
                                            <p class="text-muted small">JPG, PNG, PDF (Max: 5MB)</p>
                                            <input type="file" name="credential_photo" 
                                                   accept="image/*,.pdf" class="d-none" required>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary btn-sm w-100 mt-2" disabled>
                                        <i class="fas fa-upload me-1"></i>Upload Credential
                                    </button>
                                </form>
                                <?php else: ?>
                                <div class="text-center">
                                    <a href="<?php echo htmlspecialchars($tutor['credential_file']); ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-eye me-1"></i>View Credential
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="text-center mt-4">
                        <a href="tutor_verification.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Tutor Verification
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle file upload for each tutor
        document.querySelectorAll('.upload-area').forEach(area => {
            const fileInput = area.querySelector('input[type="file"]');
            const form = area.closest('form');
            const submitBtn = form.querySelector('button[type="submit"]');
            
            // Click to browse
            area.addEventListener('click', () => fileInput.click());
            
            // File selection
            fileInput.addEventListener('change', function() {
                if (this.files.length > 0) {
                    const file = this.files[0];
                    const fileSize = (file.size / 1024 / 1024).toFixed(2);
                    
                    area.innerHTML = `
                        <div class="upload-content">
                            <i class="fas fa-file-image fa-2x text-success mb-2"></i>
                            <h6>${file.name}</h6>
                            <p class="text-muted small">Size: ${fileSize} MB</p>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetUpload(this)">
                                <i class="fas fa-times me-1"></i>Remove
                            </button>
                        </div>
                    `;
                    submitBtn.disabled = false;
                }
            });
            
            // Drag and drop
            area.addEventListener('dragover', (e) => {
                e.preventDefault();
                area.classList.add('dragover');
            });
            
            area.addEventListener('dragleave', () => {
                area.classList.remove('dragover');
            });
            
            area.addEventListener('drop', (e) => {
                e.preventDefault();
                area.classList.remove('dragover');
                
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    fileInput.files = files;
                    fileInput.dispatchEvent(new Event('change'));
                }
            });
        });
        
        function resetUpload(button) {
            const area = button.closest('.upload-area');
            const fileInput = area.querySelector('input[type="file"]');
            const form = area.closest('form');
            const submitBtn = form.querySelector('button[type="submit"]');
            
            fileInput.value = '';
            area.innerHTML = `
                <div class="upload-content">
                    <i class="fas fa-cloud-upload-alt fa-2x text-primary mb-2"></i>
                    <h6>Upload Credential</h6>
                    <p class="text-muted small mb-0">Click to browse or drag and drop</p>
                    <p class="text-muted small">JPG, PNG, PDF (Max: 5MB)</p>
                </div>
            `;
            submitBtn.disabled = true;
        }
    </script>
</body>
</html>
