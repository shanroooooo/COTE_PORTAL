<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in and is a tutor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tutor') {
    header('Location: login.php');
    exit;
}

$message = '';
$message_type = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['credential_photo'])) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $user_id = $_SESSION['user_id'];
        
        // Handle credential upload
        $credential_file = null;
        if (isset($_FILES['credential_photo']) && $_FILES['credential_photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/credentials/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['credential_photo']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $file_name = 'credential_' . $user_id . '_' . time() . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['credential_photo']['tmp_name'], $file_path)) {
                    $credential_file = $file_path;
                    
                    // Update the tutor profile with the credential file
                    $stmt = $conn->prepare("UPDATE tutor_profiles SET credential_file = ? WHERE user_id = ?");
                    $stmt->execute([$credential_file, $user_id]);
                    
                    $message = 'Credential uploaded successfully! It will be reviewed by admin for verification.';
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

// Get current credential status
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("
        SELECT tp.credential_file, tp.credential_verified 
        FROM tutor_profiles tp 
        WHERE tp.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $profile = $stmt->fetch();
} catch (Exception $e) {
    $profile = ['credential_file' => null, 'credential_verified' => false];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Teaching Credential - CTU Tutoring</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .upload-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
        }
        .upload-area {
            border: 2px dashed #007bff;
            border-radius: 15px;
            padding: 40px;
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
        .file-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="upload-container p-5">
                    <div class="text-center mb-4">
                        <h2 class="text-primary">
                            <i class="fas fa-certificate me-2"></i>
                            Upload Teaching Credential
                        </h2>
                        <p class="text-muted">Upload your teaching certificate or diploma for verification</p>
                    </div>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                            <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                            <?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($profile['credential_file']): ?>
                        <div class="file-info">
                            <h5 class="text-success">
                                <i class="fas fa-file-image me-2"></i>
                                Current Credential
                            </h5>
                            <p class="mb-2">File: <?php echo basename($profile['credential_file']); ?></p>
                            <p class="mb-3">
                                Status: 
                                <span class="badge bg-<?php echo $profile['credential_verified'] ? 'success' : 'warning'; ?>">
                                    <?php echo $profile['credential_verified'] ? 'Verified' : 'Pending Review'; ?>
                                </span>
                            </p>
                            <a href="<?php echo htmlspecialchars($profile['credential_file']); ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-eye me-1"></i>View Current Credential
                            </a>
                        </div>
                        <hr>
                        <h5 class="text-muted">Upload New Credential</h5>
                        <p class="text-muted small">Uploading a new credential will replace the current one.</p>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" id="uploadForm">
                        <div class="upload-area" id="uploadArea">
                            <div class="upload-content">
                                <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>
                                <h5>Click to browse or drag and drop your credential</h5>
                                <p class="text-muted">Accepted formats: JPG, PNG, PDF (Max: 2MB)</p>
                                <input type="file" id="credential_photo" name="credential_photo" 
                                       accept="image/*,.pdf" class="d-none" required>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary btn-lg w-100" id="submitBtn" disabled>
                                <i class="fas fa-upload me-2"></i>Upload Credential
                            </button>
                        </div>
                    </form>

                    <div class="mt-4 text-center">
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('credential_photo');
        const submitBtn = document.getElementById('submitBtn');

        // Click to browse
        uploadArea.addEventListener('click', () => fileInput.click());

        // File selection
        fileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                const file = this.files[0];
                const fileSize = (file.size / 1024 / 1024).toFixed(2);
                
                uploadArea.innerHTML = `
                    <div class="upload-content">
                        <i class="fas fa-file-image fa-3x text-success mb-3"></i>
                        <h5>${file.name}</h5>
                        <p class="text-muted">Size: ${fileSize} MB</p>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetUpload()">
                            <i class="fas fa-times me-1"></i>Remove
                        </button>
                    </div>
                `;
                submitBtn.disabled = false;
            }
        });

        // Drag and drop
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                fileInput.dispatchEvent(new Event('change'));
            }
        });

        function resetUpload() {
            fileInput.value = '';
            uploadArea.innerHTML = `
                <div class="upload-content">
                    <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>
                    <h5>Click to browse or drag and drop your credential</h5>
                    <p class="text-muted">Accepted formats: JPG, PNG, PDF (Max: 2MB)</p>
                </div>
            `;
            submitBtn.disabled = true;
        }
    </script>
</body>
</html>
