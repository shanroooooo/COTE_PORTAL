<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? null;
$user_name = $_SESSION['name'] ?? '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_report'])) {
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    $reporter_name = $is_anonymous ? 'Anonymous' : ($_POST['reporter_name'] ?? $user_name);
    $subject_type = $_POST['subject_type'] ?? '';
    $subject_name = $_POST['subject_name'] ?? '';
    $incident_date = $_POST['incident_date'] ?? '';
    $category = $_POST['category'] ?? '';
    $severity = $_POST['severity'] ?? '';
    $description = $_POST['description'] ?? '';

    // Validation
    if (empty($subject_type) || empty($subject_name) || empty($incident_date) || empty($category) || empty($severity) || empty($description)) {
        $error = 'All fields are required.';
    } elseif (strlen($description) < 20) {
        $error = 'Description must be at least 20 characters.';
    } else {
        try {
            // Generate unique report ID
            $report_id = 'RPT-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 8));

            // Insert report
            $stmt = $conn->prepare("
                INSERT INTO reports (
                    report_id, reporter_id, reporter_name, is_anonymous,
                    subject_type, subject_name, incident_date, category,
                    severity, description, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted')
            ");
            
            $stmt->execute([
                $report_id,
                $user_id,
                $reporter_name,
                $is_anonymous,
                $subject_type,
                $subject_name,
                $incident_date,
                $category,
                $severity,
                $description
            ]);

            $report_pk = $conn->lastInsertId();

            // Handle file uploads
            $upload_dir = __DIR__ . '/uploads/reports';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            if (isset($_FILES['evidence']) && !empty($_FILES['evidence']['name'][0])) {
                $allowed_types = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'txt'];
                $max_size = 10 * 1024 * 1024; // 10MB

                foreach ($_FILES['evidence']['name'] as $key => $filename) {
                    if ($_FILES['evidence']['error'][$key] == 0) {
                        $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                        $file_size = $_FILES['evidence']['size'][$key];

                        if (!in_array($file_ext, $allowed_types)) {
                            $error = 'Invalid file type. Allowed: ' . implode(', ', $allowed_types);
                            continue;
                        }

                        if ($file_size > $max_size) {
                            $error = 'File size exceeds 10MB limit.';
                            continue;
                        }

                        $new_filename = $report_id . '_' . time() . '_' . basename($filename);
                        $file_path = $upload_dir . '/' . $new_filename;

                        if (move_uploaded_file($_FILES['evidence']['tmp_name'][$key], $file_path)) {
                            $stmt = $conn->prepare("
                                INSERT INTO report_evidence (report_id, file_name, file_path, file_size)
                                VALUES (?, ?, ?, ?)
                            ");
                            $stmt->execute([$report_pk, $filename, $new_filename, $file_size]);
                        }
                    }
                }
            }

            // Log status history
            $stmt = $conn->prepare("
                INSERT INTO report_status_history (report_id, old_status, new_status, reason)
                VALUES (?, NULL, 'submitted', 'Initial report submission')
            ");
            $stmt->execute([$report_pk]);

            $success = "Report submitted successfully! Your report ID is: <strong>$report_id</strong>";
        } catch (Exception $e) {
            $error = 'Error submitting report: ' . $e->getMessage();
        }
    }
}

// Get list of tutors/students for autocomplete
$tutors = [];
$students = [];
try {
    $stmt = $conn->prepare("SELECT id, name FROM users WHERE user_type = 'tutor' AND is_active = 1 ORDER BY name LIMIT 50");
    $stmt->execute();
    $tutors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT id, name FROM users WHERE user_type = 'student' AND is_active = 1 ORDER BY name LIMIT 50");
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $tutors = [];
    $students = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Report - CTU Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <style>
        body {
            background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            color: white;
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }

        .landing-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
        }

        .grid-overlay {
            position: absolute;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: drift 20s linear infinite;
        }

        @keyframes drift {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        /* Dashboard-like button style copied for consistency */
        .btn-modern-dashboard {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.25s ease;
            border: none;
            box-shadow: 0 6px 18px rgba(102,126,234,0.25);
        }
        .btn-modern-dashboard:hover { 
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102,126,234,0.4);
            color: white;
        }

        .report-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 30px;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
        }

        .form-section {
            margin-bottom: 30px;
        }

        .form-section h5 {
            border-bottom: 2px solid rgba(102, 126, 234, 0.5);
            padding-bottom: 10px;
            margin-bottom: 20px;
            color: white;
            font-weight: 600;
        }

        .form-label {
            color: white !important;
            font-weight: 500;
        }

        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: white !important;
            border-radius: 10px;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.1) !important;
            border-color: rgba(102, 126, 234, 0.5) !important;
            color: white !important;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25) !important;
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        select option {
            background: rgba(45, 45, 45, 0.95) !important;
            color: white !important;
        }

        .form-check-input {
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
        }

        .form-check-input:checked {
            background-color: #667eea !important;
            border-color: #667eea !important;
        }

        .form-check-label {
            color: white !important;
        }

        .form-check-label small {
            color: rgba(255, 255, 255, 0.7) !important;
        }

        .severity-badge {
            padding: 8px 12px;
            border-radius: 5px;
            font-weight: 500;
        }

        .severity-low { background-color: rgba(40, 167, 69, 0.3); color: #4ade80; }
        .severity-medium { background-color: rgba(255, 193, 7, 0.3); color: #fbbf24; }
        .severity-high { background-color: rgba(239, 68, 68, 0.3); color: #f87171; }
        .severity-critical { background-color: rgba(220, 38, 38, 0.4); color: #fca5a5; }

        .file-upload-box {
            border: 2px dashed rgba(102, 126, 234, 0.5);
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: rgba(255, 255, 255, 0.02);
        }

        .file-upload-box:hover {
            background-color: rgba(102, 126, 234, 0.1);
            border-color: rgba(102, 126, 234, 0.8);
        }

        .file-upload-box i {
            color: #667eea !important;
        }

        .file-upload-box p, .file-upload-box small {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .file-list {
            margin-top: 15px;
        }

        .file-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background-color: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 5px;
            margin-bottom: 8px;
            color: white;
        }

        .text-muted {
            color: rgba(255, 255, 255, 0.7) !important;
        }

        .text-danger {
            color: #f87171 !important;
        }

        .alert {
            border-radius: 8px;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.1) !important;
            border: 1px solid rgba(34, 197, 94, 0.3) !important;
            color: #86efac !important;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.1) !important;
            border: 1px solid rgba(239, 68, 68, 0.3) !important;
            color: #fca5a5 !important;
        }

        .alert-success i, .alert-danger i {
            margin-right: 0.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
            border: none !important;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4) !important;
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: white !important;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.15) !important;
            color: white !important;
        }

        .btn-close {
            filter: invert(1);
        }

        h1 {
            color: white !important;
        }

        .fa-exclamation-circle {
            color: #667eea !important;
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="landing-background">
        <div class="grid-overlay"></div>
    </div>

    <div class="report-container">
        <?php
        // Determine fallback dashboard URL based on user role
        $back_url = 'index.php';
        if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'tutor') {
            $back_url = 'tutor/dashboard.php';
        } elseif (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'student') {
            $back_url = 'student/dashboard.php';
        }
        ?>
        <div class="mb-3">
            <a href="#" onclick="history.back(); return false;" class="btn-modern-dashboard">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
        </div>

        <div style="text-align: center; margin-bottom: 30px;">
            <i class="fas fa-exclamation-circle" style="font-size: 48px; color: #6c5ce7;"></i>
            <h1 style="margin-top: 15px;">Report an Issue</h1>
            <p class="text-muted">Help us maintain a safe and professional environment</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <!-- Reporter Information -->
            <div class="form-section">
                <h5><i class="fas fa-user-circle"></i> Reporter Information</h5>
                
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="is_anonymous" name="is_anonymous">
                    <label class="form-check-label" for="is_anonymous">
                        <strong>Submit Anonymously</strong>
                        <small class="text-muted d-block">Your identity will be kept confidential</small>
                    </label>
                </div>

                <div class="mb-3" id="reporter_name_field" style="display: <?php echo $user_id ? 'none' : 'block'; ?>;">
                    <label for="reporter_name" class="form-label">Your Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="reporter_name" name="reporter_name" 
                           value="<?php echo htmlspecialchars($user_name); ?>" required>
                </div>
            </div>

            <!-- Report Subject -->
            <div class="form-section">
                <h5><i class="fas fa-target"></i> Report Subject</h5>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="subject_type" class="form-label">Report Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="subject_type" name="subject_type" required onchange="updateSubjectList()">
                            <option value="">-- Select Type --</option>
                            <option value="tutor">Tutor</option>
                            <option value="student">Student</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="subject_name" class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="subject_name" name="subject_name" 
                               placeholder="Enter name or select from list" required list="subject_list">
                        <datalist id="subject_list"></datalist>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="incident_date" class="form-label">Incident Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="incident_date" name="incident_date" required>
                    </div>
                </div>
            </div>

            <!-- Report Category -->
            <div class="form-section">
                <h5><i class="fas fa-list"></i> Report Category</h5>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                        <select class="form-select" id="category" name="category" required>
                            <option value="">-- Select Category --</option>
                            <option value="inappropriate_behavior">Inappropriate Behavior or Harassment</option>
                            <option value="poor_teaching">Poor Teaching Quality or Unprofessionalism</option>
                            <option value="attendance_issues">Attendance Issues or No-Shows</option>
                            <option value="ethical_violations">Ethical Violations</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="severity" class="form-label">Severity Level <span class="text-danger">*</span></label>
                        <select class="form-select" id="severity" name="severity" required onchange="updateSeverityBadge()">
                            <option value="">-- Select Severity --</option>
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="critical">Critical</option>
                        </select>
                        <div id="severity_preview" style="margin-top: 10px;"></div>
                    </div>
                </div>
            </div>

            <!-- Description -->
            <div class="form-section">
                <h5><i class="fas fa-file-alt"></i> Incident Description</h5>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Detailed Description <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="description" name="description" rows="6" 
                              placeholder="Please provide detailed information about the incident..." required></textarea>
                    <small class="form-text text-muted">Minimum 20 characters required</small>
                </div>
            </div>

            <!-- Evidence Upload -->
            <div class="form-section">
                <h5><i class="fas fa-paperclip"></i> Evidence (Optional)</h5>
                
                <div class="file-upload-box" onclick="document.getElementById('evidence').click();">
                    <i class="fas fa-cloud-upload-alt" style="font-size: 32px; color: #6c5ce7;"></i>
                    <p style="margin-top: 10px;"><strong>Click to upload or drag files here</strong></p>
                    <small class="text-muted">
                        Supported: JPG, PNG, PDF, DOC, DOCX, TXT (Max 10MB each)<br>
                        You can upload multiple files
                    </small>
                </div>

                <input type="file" id="evidence" name="evidence[]" multiple style="display: none;" 
                       accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.txt">
                
                <div class="file-list" id="file_list"></div>
            </div>

            <!-- Submit Button -->
            <div style="text-align: center; margin-top: 30px;">
                <button type="submit" name="submit_report" class="btn btn-primary btn-lg" style="background-color: #6c5ce7; border: none;">
                    <i class="fas fa-paper-plane"></i> Submit Report
                </button>
                <a href="index.php" class="btn btn-secondary btn-lg ms-2">Cancel</a>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const tutors = <?php echo json_encode($tutors); ?>;
        const students = <?php echo json_encode($students); ?>;

        document.getElementById('is_anonymous').addEventListener('change', function() {
            const field = document.getElementById('reporter_name_field');
            field.style.display = this.checked ? 'none' : 'block';
        });

        function updateSubjectList() {
            const type = document.getElementById('subject_type').value;
            const datalist = document.getElementById('subject_list');
            datalist.innerHTML = '';

            const subjects = type === 'tutor' ? tutors : students;
            subjects.forEach(person => {
                const option = document.createElement('option');
                option.value = person.name;
                datalist.appendChild(option);
            });
        }

        function updateSeverityBadge() {
            const severity = document.getElementById('severity').value;
            const preview = document.getElementById('severity_preview');
            
            if (!severity) {
                preview.innerHTML = '';
                return;
            }

            const badges = {
                'low': '<span class="severity-badge severity-low">Low Severity</span>',
                'medium': '<span class="severity-badge severity-medium">Medium Severity</span>',
                'high': '<span class="severity-badge severity-high">High Severity</span>',
                'critical': '<span class="severity-badge severity-critical">Critical Severity</span>'
            };
            preview.innerHTML = badges[severity];
        }

        // File upload handling
        const evidenceInput = document.getElementById('evidence');
        const fileList = document.getElementById('file_list');

        evidenceInput.addEventListener('change', updateFileList);

        function updateFileList() {
            fileList.innerHTML = '';
            const files = evidenceInput.files;

            if (files.length === 0) {
                fileList.innerHTML = '<p class="text-muted">No files selected</p>';
                return;
            }

            Array.from(files).forEach((file, index) => {
                const size = (file.size / 1024 / 1024).toFixed(2);
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item';
                fileItem.innerHTML = `
                    <div>
                        <i class="fas fa-file"></i>
                        <strong>${file.name}</strong>
                        <small class="text-muted d-block">${size} MB</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-danger" onclick="removeFile(${index})">
                        <i class="fas fa-trash"></i>
                    </button>
                `;
                fileList.appendChild(fileItem);
            });
        }

        function removeFile(index) {
            const dt = new DataTransfer();
            const files = evidenceInput.files;
            
            for (let i = 0; i < files.length; i++) {
                if (i !== index) {
                    dt.items.add(files[i]);
                }
            }
            
            evidenceInput.files = dt.files;
            updateFileList();
        }

        // Drag and drop
        const uploadBox = document.querySelector('.file-upload-box');
        uploadBox.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadBox.style.backgroundColor = '#e8f1ff';
        });

        uploadBox.addEventListener('dragleave', () => {
            uploadBox.style.backgroundColor = '';
        });

        uploadBox.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadBox.style.backgroundColor = '';
            evidenceInput.files = e.dataTransfer.files;
            updateFileList();
        });

        // Set max date to today
        document.getElementById('incident_date').max = new Date().toISOString().split('T')[0];
    </script>
</body>
</html>
