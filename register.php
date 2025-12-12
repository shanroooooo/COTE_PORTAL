<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = $_SESSION['user_role'];
    switch ($role) {
        case 'student':
            redirect('student/dashboard.php');
        case 'tutor':
            redirect('tutor/dashboard.php');
        case 'admin':
            redirect('admin/dashboard.php');
    }
}

$error = '';
$success = '';
$step = 1;
$role = $_GET['role'] ?? '';


// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $step = (int)($_POST['step'] ?? 1);
        
        if ($step === 1) {
            // Basic information
            $email = sanitizeInput($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            $first_name = sanitizeInput($_POST['first_name'] ?? '');
            $last_name = sanitizeInput($_POST['last_name'] ?? '');
            $phone = sanitizeInput($_POST['phone'] ?? '');
            $security_question = sanitizeInput($_POST['security_question'] ?? '');
            $security_answer = sanitizeInput($_POST['security_answer'] ?? '');
            $role = sanitizeInput($_POST['role'] ?? '');
            $accept_terms = isset($_POST['accept_terms']) ? 1 : 0;
            
            // Validation
            
            // Enhanced validation
            $requiredFields = [
                'Email' => $email,
                'Password' => $password,
                'First Name' => $first_name,
                'Last Name' => $last_name,
                'Role' => $role,
                'Security Question' => $security_question,
                'Security Answer' => $security_answer
            ];
            
            $missingFields = [];
            foreach ($requiredFields as $field => $value) {
                if (empty(trim($value))) {
                    $missingFields[] = $field;
                }
            }
            
            if (!empty($missingFields)) {
                $error = 'Please fill in all required fields: ' . implode(', ', $missingFields);
            } elseif (!isValidEmail($email)) {
                $error = 'Please enter a valid email address.';
            } elseif (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters long.';
            } elseif ($password !== $confirm_password) {
                $error = 'Passwords do not match.';
            } elseif (!in_array($role, ['student', 'tutor'])) {
                $error = 'Please select a valid role.';
            } elseif (!$accept_terms) {
                $error = 'You must accept the Terms and Conditions to proceed.';
            } else {
                try {
                    $db = new Database();
                    $conn = $db->getConnection();
                    
                    // Check if email already exists
                    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                    $stmt->execute([$email]);
                    $existing = $stmt->fetch();
                    
                    if ($existing) {
                        $error = 'Email address is already registered.';
                    } else {
                        // Store basic info in session for step 2
                        $_SESSION['reg_data'] = [
                            'email' => $email,
                            'password' => $password,
                            'first_name' => $first_name,
                            'last_name' => $last_name,
                            'phone' => $phone,
                            'security_question' => $security_question,
                            'security_answer' => password_hash($security_answer, PASSWORD_DEFAULT),
                            'role' => $role,
                            'accept_terms' => $accept_terms
                        ];
                        $step = 2;
                    }
                } catch (Exception $e) {
                    $error = 'An error occurred. Please try again.';
                }
            }
        } elseif ($step === 2) {
            // Role-specific information
            $reg_data = $_SESSION['reg_data'] ?? [];
            if (empty($reg_data)) {
                $error = 'Session expired. Please start over.';
                $step = 1;
            } else {
                try {
                    $db = new Database();
                    $conn = $db->getConnection();
                    
                    // Start transaction
                    $conn->beginTransaction();
                    
                    // Create user
                    // Prepare the SQL query with all fields
                    $sql = "
                        INSERT INTO users (
                            email, 
                            password, 
                            first_name, 
                            last_name, 
                            phone, 
                            security_question, 
                            security_answer, 
                            role, 
                            is_verified, 
                            is_active,
                            accepted_terms_at,
                            created_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
                    
                    $stmt = $conn->prepare($sql);
                    $is_verified = ($reg_data['role'] === 'student') ? true : false;
                    $stmt->execute([
                        $reg_data['email'],
                        hashPassword($reg_data['password']),
                        $reg_data['first_name'],
                        $reg_data['last_name'],
                        $reg_data['phone'],
                        $reg_data['security_question'],
                        $reg_data['security_answer'],
                        $reg_data['role'],
                        $is_verified ? 1 : 0,
                        1
                    ]);
                    
                    $user_id = $conn->lastInsertId();
                    
                    // Create role-specific profile
                    if ($reg_data['role'] === 'student') {
                        $student_id = sanitizeInput($_POST['student_id'] ?? '');
                        $year_level = sanitizeInput($_POST['year_level'] ?? '');
                        $course = sanitizeInput($_POST['course'] ?? '');
                        $bio = sanitizeInput($_POST['bio'] ?? '');
                        $learning_goals = sanitizeInput($_POST['learning_goals'] ?? '');
                        
                        $stmt = $conn->prepare("
                            INSERT INTO student_profiles (user_id, student_id, year_level, course, bio, learning_goals) 
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$user_id, $student_id, $year_level, $course, $bio, $learning_goals]);
                    } else {
                        $employee_id = sanitizeInput($_POST['employee_id'] ?? '');
                        $is_peer_tutor = isset($_POST['is_peer_tutor']) ? 1 : 0;
                        $hourly_rate = (float)($_POST['hourly_rate'] ?? 0);
                        $bio = sanitizeInput($_POST['bio'] ?? '');
                        $experience_years = (int)($_POST['experience_years'] ?? 0);
                        $subjects = $_POST['subjects'] ?? [];
                        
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
                                } else {
                                    // Debug: Log the failure
                                    error_log("Failed to move uploaded file: " . $_FILES['credential_photo']['tmp_name'] . " to " . $file_path);
                                }
                            } else {
                                // Debug: Log invalid extension
                                error_log("Invalid file extension: " . $file_extension);
                            }
                        } else {
                            // Debug: Log upload error
                            if (isset($_FILES['credential_photo'])) {
                                error_log("File upload error: " . $_FILES['credential_photo']['error']);
                            } else {
                                error_log("No credential file uploaded");
                            }
                        }
                        
                        $stmt = $conn->prepare("
                            INSERT INTO tutor_profiles (user_id, employee_id, is_peer_tutor, hourly_rate, bio, experience_years, credential_file) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$user_id, $employee_id, $is_peer_tutor, $hourly_rate, $bio, $experience_years, $credential_file]);
                        
                        // Add tutor subjects
                        if (!empty($subjects)) {
                            $stmt = $conn->prepare("
                                INSERT INTO tutor_subjects (tutor_id, subject_id, proficiency_level) 
                                VALUES (?, ?, ?)
                            ");
                            foreach ($subjects as $subject_id) {
                                $stmt->execute([$user_id, $subject_id, 'Intermediate']);
                            }
                        }
                    }
                    
                    $conn->commit();
                    
                    // Clear registration data
                    unset($_SESSION['reg_data']);
                    
                    // Redirect to login page after successful registration
                    $_SESSION['registration_success'] = 'Registration successful! You can now log in.';
                    header('Location: login.php');
                    exit();
                    
                } catch (Exception $e) {
                    $conn->rollBack();
                    $error = 'An error occurred during registration. Please try again.';
                    // Debug: Uncomment the line below to see the actual error
                    $error = 'Error: ' . $e->getMessage();
                }
            }
        }
}

// Get active programs from database
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Fetch active programs
    $stmt = $conn->query("SELECT * FROM programs WHERE is_active = 1 ORDER BY name");
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Handle AJAX request for program subjects
    if (isset($_GET['get_subjects']) && isset($_GET['program_id'])) {
        header('Content-Type: application/json');
        
        try {
            $program_id = (int)$_GET['program_id'];
            
            // Log the program ID we're looking up
            error_log("Fetching subjects for program ID: " . $program_id);
            
            // First, verify the program exists
            $program_check = $conn->prepare("SELECT id, name FROM programs WHERE id = :program_id AND is_active = 1");
            $program_check->bindParam(':program_id', $program_id, PDO::PARAM_INT);
            
            if (!$program_check->execute()) {
                $error = $program_check->errorInfo();
                throw new Exception("Program check query failed: " . ($error[2] ?? 'Unknown error'));
            }
            
            $program = $program_check->fetch(PDO::FETCH_ASSOC);
            if (!$program) {
                throw new Exception("Program not found or inactive");
            }
            
            error_log("Found program: " . $program['name']);
            
            // Get subjects for the program
            $query = "SELECT s.id, s.name, s.category_id 
                     FROM subjects s
                     INNER JOIN program_subjects ps ON s.id = ps.subject_id 
                     WHERE s.is_active = 1 AND ps.program_id = :program_id
                     ORDER BY s.name";
            
            error_log("Executing query: " . str_replace("\n", " ", $query));
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':program_id', $program_id, PDO::PARAM_INT);
            
            if (!$stmt->execute()) {
                $error = $stmt->errorInfo();
                throw new Exception("Query execution failed: " . ($error[2] ?? 'Unknown error'));
            }
            
            $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("Found " . count($subjects) . " subjects for program ID $program_id");
            
            // Organize by category for the dropdown
            $organized = [];
            foreach ($subjects as $subject) {
                $category = !empty($subject['category_id']) ? 'Category ' . $subject['category_id'] : 'Other';
                if (!isset($organized[$category])) {
                    $organized[$category] = [];
                }
                $organized[$category][] = [
                    'id' => $subject['id'],
                    'name' => $subject['name']
                ];
            }
            
            // If no categories were found, put everything in 'General'
            if (empty($organized)) {
                $organized['General'] = array_map(function($subject) {
                    return [
                        'id' => $subject['id'],
                        'name' => $subject['name']
                    ];
                }, $subjects);
            }
            
            // Log the organized data (first few items)
            error_log("Organized subjects data: " . print_r($organized, true));
            
            echo json_encode([
                'success' => true, 
                'subjects' => $organized,
                'count' => count($subjects),
                'program' => $program['name']
            ]);
            exit();
            
        } catch (Exception $e) {
            $error_msg = 'Failed to load subjects: ' . $e->getMessage();
            error_log($error_msg);
            error_log("Stack trace: " . $e->getTraceAsString());
            
            http_response_code(500);
            echo json_encode([
                'success' => false, 
                'error' => 'Unable to load subjects. Please try again.',
                'debug' => [
                    'message' => $e->getMessage(),
                    'program_id' => $program_id ?? 'not set',
                    'trace' => $e->getTraceAsString()
                ]
            ]);
            exit();
        }
    }
    
    // Initial page load - no subjects loaded yet
    $subjects = [];
    
    // Debug: Log the organized subjects
    error_log("Organized subjects: " . print_r($subjects, true));
    
} catch (Exception $e) {
    $error = 'Unable to load program and subject data. Please try again later.';
    error_log('Database error: ' . $e->getMessage());
    $programs = [];
    $subjects = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - CTU Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="login-body">
    <!-- Animated Background -->
    <div class="login-background">
        <!-- Animated Grid -->
        <div class="grid-overlay"></div>
    </div>

    <!-- Main Registration Container -->
    <div class="login-container">
        <!-- Back to Home Link -->
        <div class="back-to-home">
            <a href="index.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                Back to Home
            </a>
        </div>
        
        <div class="registration-modal">
            <!-- Modal Header -->
            <div class="modal-header-enhanced">
                <div class="header-background">
                    <div class="header-gradient"></div>
                    <div class="header-particles"></div>
                </div>
                <div class="logo-container-enhanced">
                    <div class="logo-glow"></div>
                    <img src="assets/images/ctu-logo.png" alt="CTU Logo" class="ctu-logo-enhanced">
                    <div class="logo-ring"></div>
                </div>
                <h1 class="modal-title-enhanced">
                    <span class="title-main">Join Our Community</span>
                    <span class="title-sub">Create your account to get started</span>
                </h1>
                <div class="header-decoration">
                    <div class="decoration-line"></div>
                    <div class="decoration-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <div class="decoration-line"></div>
                </div>
                        </div>

            <!-- Modal Body -->
            <div class="modal-body-enhanced">

                <!-- Enhanced Progress Steps -->
                <div class="progress-container-enhanced">
                    <div class="progress-track">
                        <div class="progress-fill" style="width: <?php echo $step >= 2 ? '100%' : '50%'; ?>"></div>
                                    </div>
                    <div class="steps-container">
                        <div class="step-item-enhanced <?php echo $step >= 1 ? 'active' : ''; ?> <?php echo $step > 1 ? 'completed' : ''; ?>">
                            <div class="step-circle-enhanced">
                                <div class="step-inner">
                                    <span class="step-number">1</span>
                                    <div class="step-check">
                                        <i class="fas fa-check"></i>
                                </div>
                                </div>
                                <div class="step-pulse"></div>
                                    </div>
                            <div class="step-label-enhanced">
                                <span class="step-title">Basic Info</span>
                                <span class="step-desc">Personal details</span>
                            </div>
                        </div>
                        <div class="step-item-enhanced <?php echo $step >= 2 ? 'active' : ''; ?>">
                            <div class="step-circle-enhanced">
                                <div class="step-inner">
                                    <span class="step-number">2</span>
                                    <div class="step-check">
                                        <i class="fas fa-check"></i>
                                    </div>
                                </div>
                                <div class="step-pulse"></div>
                            </div>
                            <div class="step-label-enhanced">
                                <span class="step-title">Profile Details</span>
                                <span class="step-desc">Role-specific info</span>
                            </div>
                                </div>
                            </div>
                        </div>

                <!-- Enhanced Alert Messages -->
                        <?php if ($error): ?>
                    <div class="alert-enhanced alert-danger-enhanced">
                        <div class="alert-background"></div>
                        <div class="alert-content-enhanced">
                            <div class="alert-icon-enhanced">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="alert-text">
                                <span class="alert-title">Error</span>
                                <span class="alert-message"><?php echo htmlspecialchars($error); ?></span>
                            </div>
                            <div class="alert-close">
                                <i class="fas fa-times"></i>
                            </div>
                        </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                    <div class="alert-enhanced alert-success-enhanced">
                        <div class="alert-background"></div>
                        <div class="alert-content-enhanced">
                            <div class="alert-icon-enhanced">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="alert-text">
                                <span class="alert-title">Success</span>
                                <span class="alert-message"><?php echo htmlspecialchars($success); ?></span>
                            </div>
                            <div class="alert-close">
                                <i class="fas fa-times"></i>
                            </div>
                        </div>
                            </div>
                        <?php endif; ?>

                <!-- Registration Form -->
                <form method="POST" id="registrationForm" class="login-form" enctype="multipart/form-data">
                            <input type="hidden" name="step" value="<?php echo $step; ?>">

                            <?php if ($step === 1): ?>
                                <!-- Step 1: Basic Information -->
                                <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="first_name" class="form-label">First Name</label>
                                    <div class="input-container">
                                        <div class="input-icon">
                                            <i class="fas fa-user"></i>
                                    </div>
                                        <input type="text" class="form-input" id="first_name" name="first_name" 
                                               value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" 
                                               placeholder="Enter your first name" required>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="last_name" class="form-label">Last Name</label>
                                    <div class="input-container">
                                        <div class="input-icon">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <input type="text" class="form-input" id="last_name" name="last_name" 
                                               value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" 
                                               placeholder="Enter your last name" required>
                                    </div>
                                </div>
                                    </div>
                                </div>

                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <div class="input-container">
                                <div class="input-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <input type="email" class="form-input" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                                       placeholder="Enter your email" required>
                            </div>
                                </div>

                        <div class="form-group">
                                    <label for="phone" class="form-label">Phone Number</label>
                            <div class="input-container">
                                <div class="input-icon">
                                    <i class="fas fa-phone"></i>
                                </div>
                                <input type="tel" class="form-input" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" 
                                       placeholder="Enter your phone number">
                            </div>
                                </div>

                                <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="input-container">
                                        <div class="input-icon">
                                            <i class="fas fa-lock"></i>
                                        </div>
                                        <input type="password" class="form-input" id="password" name="password" 
                                               placeholder="Enter your password" required>
                                        <button class="input-toggle" type="button" id="togglePassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="mt-2" id="passwordStrengthContainer" style="display: none;">
                                        <div class="password-strength-header">
                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                <small class="password-strength-text">Strength</small>
                                                <span id="passwordStrength" class="password-strength-badge">Very Weak</span>
                                            </div>
                                        </div>
                                        <div id="passwordRequirements" class="password-requirements">
                                            <small class="text-muted">Requirements</small>
                                            <ul class="password-requirements-list">
                                                <li id="req-length" class="requirement-item">
                                                    <i class="fas fa-times"></i>
                                                    <span>8+ chars</span>
                                                </li>
                                                <li id="req-lowercase" class="requirement-item">
                                                    <i class="fas fa-times"></i>
                                                    <span>Lowercase</span>
                                                </li>
                                                <li id="req-uppercase" class="requirement-item">
                                                    <i class="fas fa-times"></i>
                                                    <span>Uppercase</span>
                                                </li>
                                                <li id="req-number" class="requirement-item">
                                                    <i class="fas fa-times"></i>
                                                    <span>Number</span>
                                                </li>
                                                <li id="req-special" class="requirement-item">
                                                    <i class="fas fa-times"></i>
                                                    <span>Special</span>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                                        <div class="col-md-6">
                                <div class="form-group">
                                    <label for="confirm_password" class="form-label">Confirm Password</label>
                                    <div class="input-container">
                                        <div class="input-icon">
                                            <i class="fas fa-lock"></i>
                                        </div>
                                        <input type="password" class="form-input" id="confirm_password" name="confirm_password" 
                                               placeholder="Confirm your password" required>
                                        <button class="input-toggle" type="button" id="toggleConfirmPassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Security Question Section -->
                        <div class="security-section" style="margin: 2rem 0; padding: 1.5rem; background: rgba(255, 255, 255, 0.05); border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.1);">
                            <h5 style="color: #fff; margin-bottom: 1.5rem; font-weight: 600; font-size: 1.2rem;">
                                <i class="fas fa-shield-alt" style="margin-right: 8px; color: #4fd1c5;"></i>
                                Security Information
                            </h5>
                            
                            <div class="form-group" style="margin-bottom: 1.5rem;">
                                <label for="security_question" class="form-label" style="color: #e2e8f0; font-weight: 500; margin-bottom: 0.5rem; display: block;">Security Question</label>
                                <div class="input-container">
                                    <div class="input-icon">
                                        <i class="fas fa-question-circle"></i>
                                    </div>
                                    <select id="security_question" name="security_question" class="form-control" required 
                                            style="padding-left: 3rem; background-color: rgba(255, 255, 255, 0.05); border: 1px solid rgba(213, 201, 201, 0.1); color: #0c0b0bff;">
                                        <option value="">Select a security question</option>
                                        <option value="What was the name of your first pet?" <?php echo (isset($_POST['security_question']) && $_POST['security_question'] === 'What was the name of your first pet?') ? 'selected' : ''; ?>>What was the name of your first pet?</option>
                                        <option value="What is your mother's maiden name?" <?php echo (isset($_POST['security_question']) && $_POST['security_question'] === 'What is your mother\'s maiden name?') ? 'selected' : ''; ?>>What is your mother's maiden name?</option>
                                        <option value="In what city were you born?" <?php echo (isset($_POST['security_question']) && $_POST['security_question'] === 'In what city were you born?') ? 'selected' : ''; ?>>In what city were you born?</option>
                                        <option value="What is the name of your favorite teacher?" <?php echo (isset($_POST['security_question']) && $_POST['security_question'] === 'What is the name of your favorite teacher?') ? 'selected' : ''; ?>>What is the name of your favorite teacher?</option>
                                        <option value="What was your first car's model?" <?php echo (isset($_POST['security_question']) && $_POST['security_question'] === 'What was your first car\'s model?') ? 'selected' : ''; ?>>What was your first car's model?</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="security_answer" class="form-label" style="color: #e2e8f0; font-weight: 500; margin-bottom: 0.5rem; display: block;">Your Answer</label>
                                <div class="input-container">
                                    <div class="input-icon">
                                        <i class="fas fa-key"></i>
                                    </div>
                                    <input type="text" 
                                           id="security_answer" 
                                           name="security_answer" 
                                           class="form-control" 
                                           placeholder="Enter your answer" 
                                           value="<?php echo htmlspecialchars($_POST['security_answer'] ?? ''); ?>" 
                                           required
                                           style="padding-left: 3rem; background-color: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); color: #fff;">
                                </div>
                                <small class="text-muted" style="color: #94a3b8 !important; font-size: 0.85rem; margin-top: 0.5rem; display: block;">
                                    <i class="fas fa-info-circle"></i> This will be used for account recovery if you forget your password.
                                </small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">I want to register as</label>
                            <div class="role-selection">
                                <div class="role-option">
                                    <input type="radio" name="role" id="role_student" value="student" 
                                           <?php echo ($role === 'student' || ($_POST['role'] ?? '') === 'student') ? 'checked' : ''; ?> required>
                                    <label for="role_student" class="role-label">
                                        <div class="role-icon">
                                            <i class="fas fa-user-graduate"></i>
                                        </div>
                                        <div class="role-content">
                                            <h5>Student</h5>
                                            <p>Get personalized tutoring support</p>
                                        </div>
                                                </label>
                                            </div>
                                <div class="role-option">
                                    <input type="radio" name="role" id="role_tutor" value="tutor" 
                                           <?php echo ($role === 'tutor' || ($_POST['role'] ?? '') === 'tutor') ? 'checked' : ''; ?> required>
                                    <label for="role_tutor" class="role-label">
                                        <div class="role-icon">
                                            <i class="fas fa-chalkboard-teacher"></i>
                                        </div>
                                        <div class="role-content">
                                            <h5>Tutor</h5>
                                            <p>Share your knowledge and earn</p>
                                        </div>
                                    </label>
                                </div>
                                    </div>
                                </div>

                        <!-- Terms and Conditions Checkbox -->
                        <div class="form-group" style="margin: 1.5rem 0;">
                            <div class="terms-checkbox-container" style="display: flex; align-items: flex-start; gap: 12px; padding: 15px; background: rgba(79, 209, 197, 0.1); border-radius: 10px; border: 1px solid rgba(79, 209, 197, 0.3);">
                                <input type="checkbox" id="accept_terms" name="accept_terms" value="1" 
                                       style="margin-top: 2px; cursor: pointer; width: 20px; height: 20px; accent-color: #4fd1c5;">
                                <label for="accept_terms" style="color: #cbd5e1; margin: 0; cursor: pointer; font-size: 0.95rem; line-height: 1.6;">
                                    I have read and agree to the <a href="terms-and-conditions.php" target="_blank" style="color: #4fd1c5; text-decoration: none; font-weight: 600; hover: text-decoration: underline;">Terms and Conditions</a> and <a href="#" onclick="openTermsModal(); return false;" style="color: #4fd1c5; text-decoration: none; font-weight: 600;">view full details</a>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="login-btn">
                            <span class="btn-text">Continue</span>
                            <div class="btn-loader">
                                <i class="fas fa-spinner fa-spin"></i>
                                </div>
                        </button>

                            <?php elseif ($step === 2): ?>
                                <!-- Step 2: Role-specific Information -->
                                <?php 
                                $reg_data = $_SESSION['reg_data'] ?? [];
                                $user_role = $reg_data['role'] ?? '';
                                ?>

                                <?php if ($user_role === 'student'): ?>
                                    <!-- Student Profile -->
                            <div class="form-group">
                                        <label for="student_id" class="form-label">Student ID</label>
                                <div class="input-container">
                                    <div class="input-icon">
                                        <i class="fas fa-id-card"></i>
                                    </div>
                                    <input type="text" class="form-input" id="student_id" name="student_id" 
                                           value="<?php echo htmlspecialchars($_POST['student_id'] ?? ''); ?>" 
                                           placeholder="Enter your student ID">
                                </div>
                                    </div>

                                    <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                            <label for="year_level" class="form-label">Year Level</label>
                                        <div class="input-container">
                                            <div class="input-icon">
                                                <i class="fas fa-graduation-cap"></i>
                                            </div>
                                            <select class="form-input" id="year_level" name="year_level">
                                                <option value="">Select Year Level</option>
                                                <option value="1st Year" <?php echo ($_POST['year_level'] ?? '') === '1st Year' ? 'selected' : ''; ?>>1st Year</option>
                                                <option value="2nd Year" <?php echo ($_POST['year_level'] ?? '') === '2nd Year' ? 'selected' : ''; ?>>2nd Year</option>
                                                <option value="3rd Year" <?php echo ($_POST['year_level'] ?? '') === '3rd Year' ? 'selected' : ''; ?>>3rd Year</option>
                                                <option value="4th Year" <?php echo ($_POST['year_level'] ?? '') === '4th Year' ? 'selected' : ''; ?>>4th Year</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                            <label for="course" class="form-label">Course</label>
                                        <div class="input-container">
                                            <div class="input-icon">
                                                <i class="fas fa-book"></i>
                                            </div>
                                            <select class="form-input" id="course" name="course">
                                                <option value="">Select Course</option>
                                                <option value="BSIT" <?php echo ($_POST['course'] ?? '') === 'BSIT' ? 'selected' : ''; ?>>Bachelor of Science in Information Technology</option>
                                                <option value="BSHM" <?php echo ($_POST['course'] ?? '') === 'BSHM' ? 'selected' : ''; ?>>Bachelor of Science in Hospitality Management</option>
                                                <option value="BSF" <?php echo ($_POST['course'] ?? '') === 'BSF' ? 'selected' : ''; ?>>Bachelor of Science in Fisheries</option>
                                                <option value="BSIE" <?php echo ($_POST['course'] ?? '') === 'BSIE' ? 'selected' : ''; ?>>Bachelor of Science in Industrial Engineering</option>
                                                <option value="BIT-ELEC" <?php echo ($_POST['course'] ?? '') === 'BIT-ELEC' ? 'selected' : ''; ?>>Bachelor of Industrial Technology major in Electronics</option>
                                                <option value="BIT-AUTO" <?php echo ($_POST['course'] ?? '') === 'BIT-AUTO' ? 'selected' : ''; ?>>Bachelor of Industrial Technology major in Automotive Technology</option>
                                                <option value="BIT-COMP" <?php echo ($_POST['course'] ?? '') === 'BIT-COMP' ? 'selected' : ''; ?>>Bachelor in Industrial Technology major in Computer Technology</option>
                                            </select>
                                        </div>
                                    </div>
                                        </div>
                                    </div>

                            <div class="form-group">
                                        <label for="bio" class="form-label">Bio</label>
                                <div class="input-container">
                                    <div class="input-icon">
                                        <i class="fas fa-user-circle"></i>
                                    </div>
                                    <textarea class="form-input" id="bio" name="bio" rows="3" 
                                              placeholder="Tell us about yourself"><?php echo htmlspecialchars($_POST['bio'] ?? ''); ?></textarea>
                                </div>
                                    </div>

                            <div class="form-group">
                                        <label for="learning_goals" class="form-label">Learning Goals</label>
                                <div class="input-container">
                                    <div class="input-icon">
                                        <i class="fas fa-target"></i>
                                    </div>
                                    <textarea class="form-input" id="learning_goals" name="learning_goals" rows="3" 
                                              placeholder="What do you want to achieve?"><?php echo htmlspecialchars($_POST['learning_goals'] ?? ''); ?></textarea>
                                </div>
                                    </div>

                                <?php else: ?>
                                    <!-- Tutor Profile -->
                            <div class="form-group">
                                        <label for="employee_id" class="form-label">Employee ID (if faculty)</label>
                                <div class="input-container">
                                    <div class="input-icon">
                                        <i class="fas fa-id-badge"></i>
                                    </div>
                                    <input type="text" class="form-input" id="employee_id" name="employee_id" 
                                           value="<?php echo htmlspecialchars($_POST['employee_id'] ?? ''); ?>" 
                                           placeholder="Enter your employee ID">
                                </div>
                                    </div>


                                    <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                            <label for="hourly_rate" class="form-label">Hourly Rate (₱)</label>
                                        <div class="input-container">
                                            <div class="input-icon">
                                                <i class="fas fa-dollar-sign"></i>
                                        </div>
                                            <input type="number" class="form-input" id="hourly_rate" name="hourly_rate" 
                                                   value="<?php echo htmlspecialchars($_POST['hourly_rate'] ?? '50'); ?>" 
                                                   min="0" step="0.01" placeholder="50.00">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                            <label for="experience_years" class="form-label">Years of Experience</label>
                                        <div class="input-container">
                                            <div class="input-icon">
                                                <i class="fas fa-calendar-alt"></i>
                                            </div>
                                            <input type="number" class="form-input" id="experience_years" name="experience_years" 
                                                   value="<?php echo htmlspecialchars($_POST['experience_years'] ?? '0'); ?>" 
                                                   min="0" placeholder="0">
                                        </div>
                                    </div>
                                        </div>
                                    </div>

                            <div class="form-group">
                                        <label for="bio" class="form-label">Bio</label>
                                <div class="input-container">
                                    <div class="input-icon">
                                        <i class="fas fa-user-circle"></i>
                                    </div>
                                    <textarea class="form-input" id="bio" name="bio" rows="3" 
                                              placeholder="Tell us about your teaching experience"><?php echo htmlspecialchars($_POST['bio'] ?? ''); ?></textarea>
                                </div>
                                    </div>

                            <div class="form-group">
                                <label for="program" class="form-label">Program</label>
                                <div class="input-container">
                                    <div class="input-icon">
                                        <i class="fas fa-graduation-cap"></i>
                                    </div>
                                    <select class="form-select" id="program" name="program" required>
                                        <option value="" disabled selected>Select your program</option>
                                        <?php foreach ($programs as $program): ?>
                                            <option value="<?php echo htmlspecialchars($program['id']); ?>" 
                                                <?php echo (isset($_POST['program']) && $_POST['program'] == $program['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($program['code'] . ' - ' . $program['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <?php if (empty($programs)): ?>
                                            <option value="" disabled>No programs available. Please contact support.</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="subjects" class="form-label">Subjects I can teach</label>
                                <div class="input-container">
                                    <div class="input-icon">
                                        <i class="fas fa-book"></i>
                                    </div>
                                    <select class="form-select" id="subjects" name="subjects[]" multiple required>
                                        <?php if (!empty($subjects)): ?>
                                            <?php foreach ($subjects as $category => $categorySubjects): ?>
                                                <optgroup label="<?php echo htmlspecialchars($category); ?>">
                                                    <?php foreach ($categorySubjects as $id => $name): ?>
                                                        <option value="<?php echo htmlspecialchars($id); ?>"
                                                            <?php echo (isset($_POST['subjects']) && in_array($id, $_POST['subjects'])) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($name); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="" disabled>No subjects available. Please contact support.</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                                    </div>

                            <div class="form-group">
                                <label for="credential_photo" class="form-label">Teaching Credentials (Photo)</label>
                                <div class="credential-upload-container">
                                    <div class="credential-upload-area" id="credentialUploadArea">
                                        <div class="upload-content" id="uploadContent">
                                            <div class="upload-icon">
                                                <i class="fas fa-cloud-upload-alt"></i>
                                            </div>
                                            <div class="upload-text">
                                                <span class="upload-title">Upload your teaching credentials</span>
                                                <span class="upload-subtitle">Click to browse or drag and drop your certificate/diploma</span>
                                            </div>
                                        </div>
                                        <div class="upload-preview" id="uploadPreview" style="display: none;">
                                            <img id="previewImage" src="" alt="Credential Preview">
                                            <div class="preview-overlay">
                                                <div class="preview-actions">
                                                    <button type="button" class="btn-change" onclick="changeCredential()">
                                                        <i class="fas fa-edit"></i> Change
                                                    </button>
                                                    <button type="button" class="btn-remove" onclick="removeCredential()">
                                                        <i class="fas fa-trash"></i> Remove
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <input type="file" id="credential_photo" name="credential_photo" 
                                               accept="image/*" class="credential-file-input" required>
                                    </div>
                                    <div class="credential-info">
                                        <i class="fas fa-info-circle"></i>
                                        <span>Accepted formats: JPG, PNG, PDF. Max size: 5MB. This will be reviewed by admin for verification.</span>
                                    </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                        <div class="form-actions">
                            <a href="register.php" class="btn-back">
                                <i class="fas fa-arrow-left"></i>
                                Back
                            </a>
                            <button type="submit" class="login-btn">
                                <span class="btn-text">Complete Registration</span>
                                <div class="btn-loader">
                                    <i class="fas fa-spinner fa-spin"></i>
                                </div>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </form>

                <!-- Footer Links -->
                <div class="login-footer">
                    <p class="signup-text">
                                Already have an account? 
                        <a href="login.php" class="signup-link">Sign in here</a>
                            </p>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Prevent any other scripts from modifying the course dropdown
    document.addEventListener('DOMContentLoaded', function() {
        const courseSelect = document.getElementById('course');
        if (courseSelect) {
            // Lock the select to prevent modifications
            Object.defineProperty(courseSelect, 'innerHTML', {
                set: function() {},
                get: function() { return this._innerHTML || ''; }
            });
            
            // Store the original add method
            const originalAdd = courseSelect.add;
            courseSelect.add = function() {
                // Only allow adding options if the select is empty (initial load)
                if (courseSelect.options.length <= 1) {
                    return originalAdd.apply(this, arguments);
                }
            };
        }
    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Force update course dropdown on page load
    document.addEventListener('DOMContentLoaded', function() {
        const courseSelect = document.getElementById('course');
        if (courseSelect) {
            // Clear existing options
            courseSelect.innerHTML = '';
            
            // Add default option
            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.textContent = 'Select Course';
            courseSelect.appendChild(defaultOption);
            
            // Add new programs
            const programs = [
                {value: 'BSIT', text: 'Bachelor of Science in Information Technology'},
                {value: 'BSHM', text: 'Bachelor of Science in Hospitality Management'},
                {value: 'BSF', text: 'Bachelor of Science in Fisheries'},
                {value: 'BSIE', text: 'Bachelor of Science in Industrial Engineering'},
                {value: 'BIT-ELEC', text: 'Bachelor of Industrial Technology major in Electronics'},
                {value: 'BIT-AUTO', text: 'Bachelor of Industrial Technology major in Automotive Technology'},
                {value: 'BIT-COMP', text: 'Bachelor in Industrial Technology major in Computer Technology'}
            ];
            
            programs.forEach(program => {
                const option = document.createElement('option');
                option.value = program.value;
                option.textContent = program.text;
                courseSelect.appendChild(option);
            });
        }
    });
    </script>
    <script>
        
        // Setup when page loads
        document.addEventListener('DOMContentLoaded', function() {
            setupUpload();
            setupPasswordStrength();
            setupPasswordToggle();
        });
        
        function setupUpload() {
            console.log('Setting up upload...');
            const uploadArea = document.getElementById('credentialUploadArea');
            const fileInput = document.getElementById('credential_photo');
            
            console.log('Upload area found:', !!uploadArea);
            console.log('File input found:', !!fileInput);
            
            if (uploadArea && fileInput) {
                console.log('Adding click listener to upload area...');
                
                // Make the file input clickable by making it cover the upload area
                fileInput.style.position = 'absolute';
                fileInput.style.top = '0';
                fileInput.style.left = '0';
                fileInput.style.width = '100%';
                fileInput.style.height = '100%';
                fileInput.style.opacity = '0';
                fileInput.style.cursor = 'pointer';
                fileInput.style.zIndex = '10';
                
                // Handle file selection
                fileInput.addEventListener('change', function(e) {
                    console.log('File input changed, files:', e.target.files.length);
                    if (e.target.files.length > 0) {
                        handleFileSelect(e.target.files[0]);
                    }
                });
                
                console.log('Upload setup complete!');
            } else {
                console.error('Upload area or file input not found!');
            }
        }
        
        function handleFileSelect(file) {
            // Validate file type
            if (!file.type.startsWith('image/')) {
                alert('Please select an image file (JPG, PNG, etc.)');
                return;
            }
            
            // Validate file size (5MB max)
            if (file.size > 5 * 1024 * 1024) {
                alert('File size must be less than 5MB');
                return;
            }
            
            // Show preview
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewImage = document.getElementById('previewImage');
                const uploadPreview = document.getElementById('uploadPreview');
                const uploadContent = document.getElementById('uploadContent');
                const uploadArea = document.getElementById('credentialUploadArea');
                
                if (previewImage && uploadPreview && uploadContent && uploadArea) {
                    previewImage.src = e.target.result;
                    uploadPreview.style.display = 'block';
                    uploadContent.style.display = 'none';
                    uploadArea.classList.add('has-preview');
                }
            };
            reader.readAsDataURL(file);
        }
        
        function changeCredential() {
            document.getElementById('credential_photo').click();
        }
        
        function removeCredential() {
            const fileInput = document.getElementById('credential_photo');
            const uploadPreview = document.getElementById('uploadPreview');
            const uploadContent = document.getElementById('uploadContent');
            const uploadArea = document.getElementById('credentialUploadArea');
            
            fileInput.value = '';
            uploadPreview.style.display = 'none';
            uploadContent.style.display = 'flex';
            uploadArea.classList.remove('has-preview');
        }
        
        // Password Strength Functionality
        function setupPasswordStrength() {
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const strengthContainer = document.getElementById('passwordStrengthContainer');
            const strengthBadge = document.getElementById('passwordStrength');
            
            if (!passwordInput || !strengthContainer || !strengthBadge) return;
            
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                
                if (password.length > 0) {
                    strengthContainer.style.display = 'block';
                    const strength = calculatePasswordStrength(password);
                    updatePasswordStrengthDisplay(strength, strengthBadge);
                } else {
                    strengthContainer.style.display = 'none';
                }
            });

            // Also show on focus for better UX
            passwordInput.addEventListener('focus', function() {
                if (this.value.length > 0) {
                    strengthContainer.style.display = 'block';
                }
            });
            
            // Real-time password confirmation validation
            if (confirmPasswordInput) {
                confirmPasswordInput.addEventListener('input', function() {
                    validatePasswordConfirmation();
                });
                
                passwordInput.addEventListener('input', function() {
                    validatePasswordConfirmation();
                });
            }
        }
        
        function calculatePasswordStrength(password) {
            let score = 0;
            let feedback = [];
            
            // Length check
            if (password.length >= 8) {
                score += 1;
            } else {
                feedback.push('At least 8 characters');
            }
            
            if (password.length >= 12) {
                score += 1;
            }
            
            // Character variety checks
            if (/[a-z]/.test(password)) {
                score += 1;
            } else {
                feedback.push('Lowercase letter');
            }
            
            if (/[A-Z]/.test(password)) {
                score += 1;
            } else {
                feedback.push('Uppercase letter');
            }
            
            if (/[0-9]/.test(password)) {
                score += 1;
            } else {
                feedback.push('Number');
            }
            
            if (/[^A-Za-z0-9]/.test(password)) {
                score += 1;
            } else {
                feedback.push('Special character');
            }
            
            // Common patterns check
            if (/(.)\1{2,}/.test(password)) {
                score -= 1; // Penalty for repeated characters
            }
            
            if (/(123|abc|qwe|asd|zxc)/i.test(password)) {
                score -= 1; // Penalty for common sequences
            }
            
            // Determine strength level
            if (score <= 2) {
                return { level: 'Very Weak', color: '#dc3545', score: score, feedback: feedback };
            } else if (score <= 3) {
                return { level: 'Weak', color: '#fd7e14', score: score, feedback: feedback };
            } else if (score <= 4) {
                return { level: 'Fair', color: '#ffc107', score: score, feedback: feedback };
            } else if (score <= 5) {
                return { level: 'Good', color: '#20c997', score: score, feedback: feedback };
            } else {
                return { level: 'Strong', color: '#28a745', score: score, feedback: feedback };
            }
        }
        
        function updatePasswordStrengthDisplay(strength, strengthBadge) {
            strengthBadge.textContent = strength.level;
            strengthBadge.setAttribute('data-level', strength.level);
            strengthBadge.style.color = 'white';
            
            // Add visual progress bar effect
            const progress = (strength.score / 6) * 100;
            strengthBadge.style.background = `linear-gradient(90deg, ${strength.color} ${progress}%, rgba(255,255,255,0.2) ${progress}%)`;
            
            // Add feedback tooltip
            if (strength.feedback.length > 0) {
                strengthBadge.title = 'Missing: ' + strength.feedback.join(', ');
            } else {
                strengthBadge.title = 'Password meets all requirements!';
            }
            
            // Update password requirements checklist
            updatePasswordRequirements(strength);
        }
        
        function updatePasswordRequirements(strength) {
            const requirements = {
                'req-length': strength.feedback.includes('At least 8 characters') ? false : true,
                'req-lowercase': strength.feedback.includes('Lowercase letter') ? false : true,
                'req-uppercase': strength.feedback.includes('Uppercase letter') ? false : true,
                'req-number': strength.feedback.includes('Number') ? false : true,
                'req-special': strength.feedback.includes('Special character') ? false : true
            };
            
            Object.keys(requirements).forEach(reqId => {
                const reqElement = document.getElementById(reqId);
                if (reqElement) {
                    const isValid = requirements[reqId];
                    reqElement.className = `requirement-item ${isValid ? 'valid' : 'invalid'}`;
                }
            });
        }
        
        function validatePasswordConfirmation() {
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            
            if (!passwordInput || !confirmPasswordInput) return;
            
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            
            if (confirmPassword.length > 0) {
                if (password === confirmPassword) {
                    confirmPasswordInput.style.borderColor = '#28a745';
                    confirmPasswordInput.style.boxShadow = '0 0 0 0.2rem rgba(40, 167, 69, 0.25)';
                } else {
                    confirmPasswordInput.style.borderColor = '#dc3545';
                    confirmPasswordInput.style.boxShadow = '0 0 0 0.2rem rgba(220, 53, 69, 0.25)';
                }
            } else {
                confirmPasswordInput.style.borderColor = '';
                confirmPasswordInput.style.boxShadow = '';
            }
        }
        
        // Password Toggle Functionality
        function setupPasswordToggle() {
            const togglePassword = document.getElementById('togglePassword');
            const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            
            if (togglePassword && passwordInput) {
                togglePassword.addEventListener('click', function() {
                    togglePasswordVisibility(passwordInput, togglePassword);
                });
            }
            
            if (toggleConfirmPassword && confirmPasswordInput) {
                toggleConfirmPassword.addEventListener('click', function() {
                    togglePasswordVisibility(confirmPasswordInput, toggleConfirmPassword);
                });
            }
        }
        
        function togglePasswordVisibility(input, toggleButton) {
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            
            const icon = toggleButton.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'fas fa-eye-slash' : 'fas fa-eye';
            }
        }
    </script>
    
    <style>
        /* Form Inputs and Icons */
        .input-container {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #4a5568; /* Darker gray for better contrast */
            z-index: 2;
            pointer-events: none;
            width: 20px;
            text-align: center;
        }

        .form-input, .form-select, .form-control {
            width: 100%;
            padding: 12px 20px 12px 50px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            color: #2d3748; /* Darker text for better readability */
            font-size: 0.95rem;
            transition: all 0.3s ease;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            font-weight: 400;
        }
        
        /* Placeholder text color */
        .form-input::placeholder,
        .form-select:not([multiple]) option:disabled {
            color: #a0aec0; /* Lighter gray for placeholder text */
            font-weight: 400;
        }

        /* For select dropdowns, add padding for the custom arrow */
        .form-select {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%234a5568' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 12px;
            padding-right: 40px; /* Extra padding for the arrow */
        }

        /* For multi-select dropdowns */
        select[multiple].form-select {
            padding: 8px 15px;
            height: auto;
            min-height: 100px;
            background-image: none;
            pointer-events: auto;
            z-index: 10;
        }

        /* Remove default focus outline and add custom focus style */
        .form-input:focus, .form-select:focus, .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.3);
            background: #ffffff;
        }

        /* For the password toggle button */
        .input-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: rgba(255, 255, 255, 0.6);
            cursor: pointer;
            z-index: 3;
            padding: 5px;
            border-radius: 4px;
            transition: all 0.2s ease;
        }

        .input-toggle:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }

        /* For form groups with icons */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2d3748; /* Darker color for better contrast */
            font-weight: 600; /* Slightly bolder for better readability */
            font-size: 0.95rem;
            letter-spacing: 0.01em;
        }
        
        /* For required field indicators */
        .form-label.required::after {
            content: ' *';
            color: #e53e3e; /* Red color for required indicator */
        }

        /* For the password strength indicator */
        .password-strength {
            margin-top: 0.5rem;
            font-size: 0.85rem;
        }

        /* For the password requirements list */
        .password-requirements {
            margin-top: 0.5rem;
            padding: 0.75rem;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .password-requirements small {
            display: block;
            margin-bottom: 0.5rem;
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.8rem;
        }

        .password-requirements-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
        }

        .requirement-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.7);
        }

        .requirement-item i {
            font-size: 0.7rem;
        }

        .requirement-item.valid {
            color: #4ade80;
        }

        .requirement-item.invalid {
            color: rgba(255, 255, 255, 0.5);
        }

        /* Enhanced Registration Modal */
        .registration-modal {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(30px);
            border-radius: 32px;
            box-shadow: 
                0 32px 64px rgba(0, 0, 0, 0.4),
                0 0 0 1px rgba(255, 255, 255, 0.15),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            width: 100%;
            max-width: 700px;
            overflow: visible;
            animation: modalSlideUp 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
        }

        @keyframes modalSlideUp {
            from {
                opacity: 0;
                transform: translateY(50px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Enhanced Modal Header */
        .modal-header-enhanced {
            position: relative;
            padding: 3rem 3rem 2rem;
            background: linear-gradient(135deg, 
                rgba(102, 126, 234, 0.15) 0%, 
                rgba(118, 75, 162, 0.15) 50%, 
                rgba(255, 193, 7, 0.1) 100%);
            overflow: hidden;
        }

        .header-background {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 0;
        }

        .header-gradient {
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            animation: headerRotate 20s linear infinite;
        }

        @keyframes headerRotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .header-particles {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(2px 2px at 20px 30px, rgba(255, 255, 255, 0.3), transparent),
                radial-gradient(2px 2px at 40px 70px, rgba(255, 255, 255, 0.2), transparent),
                radial-gradient(1px 1px at 90px 40px, rgba(255, 255, 255, 0.4), transparent),
                radial-gradient(1px 1px at 130px 80px, rgba(255, 255, 255, 0.3), transparent);
            background-repeat: repeat;
            background-size: 150px 100px;
            animation: particlesFloat 15s linear infinite;
        }

        @keyframes particlesFloat {
            0% { transform: translateY(0px); }
            100% { transform: translateY(-100px); }
        }

        .logo-container-enhanced {
            position: relative;
            margin: 0 auto 2rem;
            z-index: 1;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .logo-glow {
            position: absolute;
            top: -20px;
            left: -20px;
            right: -20px;
            bottom: -20px;
            background: linear-gradient(45deg, #667eea, #764ba2, #ffc107, #667eea);
            border-radius: 50%;
            opacity: 0.3;
            animation: logoGlowPulse 3s ease-in-out infinite;
            z-index: -1;
        }

        @keyframes logoGlowPulse {
            0%, 100% { opacity: 0.3; transform: scale(1); }
            50% { opacity: 0.6; transform: scale(1.1); }
        }

        .ctu-logo-enhanced {
            width: 120px;
            height: 120px;
            object-fit: contain;
            background: transparent !important;
            border: none !important;
            border-radius: 50%;
            position: relative;
            z-index: 2;
            transition: all 0.3s ease;
        }

        .ctu-logo-enhanced:hover {
            transform: scale(1.05) rotate(5deg);
        }

        .logo-ring {
            position: absolute;
            top: -10px;
            left: -10px;
            right: -10px;
            bottom: -10px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            animation: logoRingRotate 10s linear infinite;
        }

        @keyframes logoRingRotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .modal-title-enhanced {
            text-align: center;
            margin-bottom: 1.5rem;
            z-index: 1;
            position: relative;
        }

        .title-main {
            display: block;
            font-size: 2.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #667eea, #764ba2, #ffc107, #667eea);
            background-size: 300% 300%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: titleGradientShift 4s ease infinite;
        }

        @keyframes titleGradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .title-sub {
            display: block;
            font-size: 1.125rem;
            color: rgba(255, 255, 255, 0.8);
            font-weight: 400;
        }

        .header-decoration {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            z-index: 1;
            position: relative;
        }

        .decoration-line {
            width: 60px;
            height: 2px;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
        }

        .decoration-dots {
            display: flex;
            gap: 0.5rem;
        }

        .decoration-dots span {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            animation: dotsPulse 2s ease-in-out infinite;
        }

        .decoration-dots span:nth-child(2) {
            animation-delay: 0.2s;
        }

        .decoration-dots span:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes dotsPulse {
            0%, 100% { opacity: 0.6; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.2); }
        }

        /* Enhanced Modal Body */
        .modal-body-enhanced {
            padding: 2rem 3rem 3rem;
            position: relative;
            overflow: visible;
        }

        /* Enhanced Progress Container */
        .progress-container-enhanced {
            margin-bottom: 3rem;
            position: relative;
        }

        .progress-track {
            height: 4px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2, #ffc107);
            border-radius: 2px;
            transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .progress-fill::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            animation: progressShine 2s ease-in-out infinite;
        }

        @keyframes progressShine {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .steps-container {
            display: flex;
            justify-content: space-between;
            position: relative;
        }

        .step-item-enhanced {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            flex: 1;
        }

        .step-circle-enhanced {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            border: 3px solid rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .step-item-enhanced.active .step-circle-enhanced {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-color: #667eea;
            box-shadow: 
                0 8px 25px rgba(102, 126, 234, 0.4),
                0 0 0 4px rgba(102, 126, 234, 0.1);
            transform: scale(1.1);
        }

        .step-item-enhanced.completed .step-circle-enhanced {
            background: linear-gradient(135deg, #4ade80, #22c55e);
            border-color: #4ade80;
            box-shadow: 0 8px 25px rgba(74, 222, 128, 0.4);
        }

        .step-inner {
            position: relative;
            z-index: 2;
        }

        .step-number {
            color: white;
            font-weight: 700;
            font-size: 1.25rem;
            transition: all 0.3s ease;
        }

        .step-check {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 1.25rem;
            opacity: 0;
            transition: all 0.3s ease;
        }

        .step-item-enhanced.completed .step-number {
            opacity: 0;
        }

        .step-item-enhanced.completed .step-check {
            opacity: 1;
        }

        .step-pulse {
            position: absolute;
            top: -5px;
            left: -5px;
            right: -5px;
            bottom: -5px;
            border-radius: 50%;
            border: 2px solid rgba(102, 126, 234, 0.3);
            opacity: 0;
            animation: stepPulse 2s ease-in-out infinite;
        }

        .step-item-enhanced.active .step-pulse {
            opacity: 1;
        }

        @keyframes stepPulse {
            0% {
                transform: scale(1);
                opacity: 0.7;
            }
            100% {
                transform: scale(1.4);
                opacity: 0;
            }
        }

        .step-label-enhanced {
            text-align: center;
        }

        .step-title {
            display: block;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 0.25rem;
        }

        .step-desc {
            display: block;
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.875rem;
        }

        /* Enhanced Alerts */
        .alert-enhanced {
            position: relative;
            margin-bottom: 2rem;
            border-radius: 16px;
            overflow: hidden;
            animation: alertSlideIn 0.5s ease-out;
        }

        @keyframes alertSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-background {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 0;
        }

        .alert-danger-enhanced .alert-background {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.05));
        }

        .alert-success-enhanced .alert-background {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1), rgba(22, 163, 74, 0.05));
        }

        .alert-content-enhanced {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            padding: 1.5rem;
            backdrop-filter: blur(10px);
        }

        .alert-icon-enhanced {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1.25rem;
        }

        .alert-danger-enhanced .alert-icon-enhanced {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
        }

        .alert-success-enhanced .alert-icon-enhanced {
            background: rgba(34, 197, 94, 0.2);
            color: #22c55e;
        }

        .alert-text {
            flex: 1;
        }

        .alert-title {
            display: block;
            font-weight: 700;
            font-size: 1rem;
            margin-bottom: 0.25rem;
        }

        .alert-danger-enhanced .alert-title {
            color: #ef4444;
        }

        .alert-success-enhanced .alert-title {
            color: #22c55e;
        }

        .alert-message {
            display: block;
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.875rem;
        }

        .alert-close {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: rgba(255, 255, 255, 0.7);
        }

        .alert-close:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        /* Enhanced Role Selection */
        .role-selection {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .role-option {
            position: relative;
        }

        .role-option input[type="radio"] {
            display: none;
        }

        .role-label {
            display: flex;
            align-items: center;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(15px);
            position: relative;
            overflow: hidden;
        }

        .role-label::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.6s ease;
        }

        .role-label:hover::before {
            left: 100%;
        }

        .role-option input[type="radio"]:checked + .role-label {
            background: rgba(102, 126, 234, 0.15);
            border-color: #667eea;
            box-shadow: 
                0 8px 25px rgba(102, 126, 234, 0.3),
                0 0 0 1px rgba(102, 126, 234, 0.2);
            transform: translateY(-2px);
        }

        .role-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1.5rem;
            color: white;
            font-size: 1.5rem;
            transition: all 0.3s ease;
            position: relative;
            z-index: 1;
        }

        .role-option input[type="radio"]:checked + .role-label .role-icon {
            transform: scale(1.1);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .role-content h5 {
            color: white;
            margin: 0 0 0.5rem 0;
            font-weight: 700;
            font-size: 1.125rem;
            position: relative;
            z-index: 1;
        }

        .role-content p {
            color: rgba(255, 255, 255, 0.7);
            margin: 0;
            font-size: 0.875rem;
            position: relative;
            z-index: 1;
        }

        /* Enhanced Form Actions */
        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 3rem;
            gap: 2rem;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-weight: 600;
            padding: 1rem 2rem;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            border-radius: 50px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .btn-back::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.6s ease;
        }

        .btn-back:hover::before {
            left: 100%;
        }

        .btn-back:hover {
            color: white;
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        /* Enhanced Subjects Grid */
        .subjects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.25rem;
            margin-top: 1.5rem;
            padding: 0.5rem;
        }

        .subject-checkbox {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .subject-checkbox input[type="checkbox"] {
            display: none;
        }

        .subject-label {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            color: rgba(255, 255, 255, 0.8);
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-align: center;
            font-weight: 600;
            position: relative;
            overflow: hidden;
            min-height: 60px;
            width: 100%;
            box-sizing: border-box;
        }

        .subject-label::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.6s ease;
        }

        .subject-label:hover::before {
            left: 100%;
        }

        .subject-checkbox input[type="checkbox"]:checked + .subject-label {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.2), rgba(102, 126, 234, 0.1));
            border-color: #667eea;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .subject-checkbox input[type="checkbox"]:checked + .subject-label::after {
            content: '✓';
            position: absolute;
            top: 8px;
            right: 8px;
            background: #667eea;
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }

        /* Credential Upload Styles */
        .credential-upload-container {
            margin-top: 1rem;
            position: relative;
        }

        .credential-upload-area {
            border: 2px dashed rgba(255, 255, 255, 0.3);
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.02);
            position: relative;
            overflow: hidden;
        }

        .credential-upload-area:hover {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
            transform: translateY(-2px);
        }

        .credential-upload-area.dragover {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.1);
            transform: scale(1.02);
        }

        .upload-icon {
            font-size: 3rem;
            color: rgba(255, 255, 255, 0.6);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .credential-upload-area:hover .upload-icon {
            color: #667eea;
            transform: scale(1.1);
        }

        .upload-text {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .upload-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.9);
        }

        .upload-subtitle {
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.6);
        }

        .credential-file-input {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0.1;
            cursor: pointer;
            z-index: 10;
        }

        .upload-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .upload-preview {
            position: relative;
            width: 100%;
            height: 200px;
            border-radius: 16px;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.05);
        }

        .upload-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 16px;
        }

        .preview-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: all 0.3s ease;
            border-radius: 16px;
        }

        .upload-preview:hover .preview-overlay {
            opacity: 1;
        }

        .preview-actions {
            display: flex;
            gap: 0.75rem;
            justify-content: center;
        }

        .btn-change, .btn-remove {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-change {
            background: rgba(102, 126, 234, 0.2);
            color: #667eea;
            border: 1px solid #667eea;
        }

        .btn-change:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
        }

        .btn-remove {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border: 1px solid #ef4444;
        }

        .btn-remove:hover {
            background: #ef4444;
            color: white;
            transform: translateY(-2px);
        }

        .credential-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
            padding: 0.75rem;
            background: rgba(59, 130, 246, 0.1);
            border: 1px solid rgba(59, 130, 246, 0.3);
            border-radius: 8px;
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.8);
        }

        .credential-info i {
            color: #3b82f6;
            font-size: 1rem;
        }

        /* Upload Notice Styles */
        .upload-notice {
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 10;
            animation: slideDown 0.3s ease;
        }

        .notice-content {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-size: 0.875rem;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(10px);
        }

        .notice-success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .notice-error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .notice-content i {
            font-size: 1rem;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }

        /* Enhanced Upload Area with Preview */
        .credential-upload-area.has-preview {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(5, 150, 105, 0.05));
            border-color: #10b981;
        }

        .credential-upload-area.has-preview .upload-icon {
            color: #10b981;
        }

        .credential-upload-area.has-preview .upload-title {
            color: #10b981;
        }

        /* Minimal Password Strength */
        .password-strength-text {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.85rem;
            font-weight: 500;
        }

        .password-strength-badge {
            font-weight: 600;
            font-size: 0.75rem;
            padding: 0.4rem 0.8rem;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            cursor: help;
        }

        /* Minimal password strength levels */
        .password-strength-badge[data-level="Very Weak"] {
            background: #dc3545;
            color: white;
        }

        .password-strength-badge[data-level="Weak"] {
            background: #fd7e14;
            color: white;
        }

        .password-strength-badge[data-level="Fair"] {
            background: #ffc107;
            color: #333;
        }

        .password-strength-badge[data-level="Good"] {
            background: #20c997;
            color: white;
        }

        .password-strength-badge[data-level="Strong"] {
            background: #28a745;
            color: white;
        }

        /* Password input validation states */
        .form-input:valid {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }

        .form-input:invalid {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }

        /* Password toggle button enhancement */
        .input-toggle {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: rgba(255, 255, 255, 0.7);
            transition: all 0.3s ease;
            border-radius: 8px;
            padding: 0.5rem;
        }

        .input-toggle:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            transform: scale(1.05);
        }

        .input-toggle:active {
            transform: scale(0.95);
        }

        /* Minimal Password Requirements */
        .password-requirements {
            margin-top: 0.75rem;
            padding: 0.75rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .password-requirements small {
            color: rgba(255, 255, 255, 0.7) !important;
            font-size: 0.8rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        .password-requirements-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
        }

        .requirement-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
            transition: all 0.2s ease;
            padding: 0.25rem 0;
        }

        .requirement-item i {
            width: 14px;
            height: 14px;
            text-align: center;
            font-size: 0.7rem;
        }

        .requirement-item.valid i {
            color: #28a745;
        }

        .requirement-item.valid i::before {
            content: '\f00c';
        }

        .requirement-item.valid span {
            color: rgba(255, 255, 255, 0.6);
            text-decoration: line-through;
        }

        .requirement-item.invalid i {
            color: #dc3545;
        }

        .requirement-item.invalid span {
            color: rgba(255, 255, 255, 0.8);
        }

        /* Minimal Password Strength Container */
        #passwordStrengthContainer {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .password-strength-header {
            margin-bottom: 0.75rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .registration-modal {
                max-width: 100%;
                border-radius: 24px;
            }
            
            .modal-header-enhanced {
                padding: 2rem 2rem 1.5rem;
            }
            
            .modal-body-enhanced {
                padding: 1.5rem 2rem 2rem;
            }
            
            .title-main {
                font-size: 2rem;
            }
            
            .ctu-logo-enhanced {
                width: 100px;
                height: 100px;
            }
            
            .role-selection {
                grid-template-columns: 1fr;
            }
            
            .subjects-grid {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
                gap: 1rem;
            }
            
            .btn-back {
                order: 2;
            }
            
            /* Minimal mobile password requirements */
            .password-requirements-list {
                grid-template-columns: 1fr;
                gap: 0.25rem;
            }
            
            .requirement-item {
                font-size: 0.75rem;
                padding: 0.2rem 0;
            }
            
            .password-strength-badge {
                font-size: 0.7rem;
                padding: 0.3rem 0.6rem;
            }
        }

        @media (max-width: 480px) {
            .modal-header-enhanced {
                padding: 1.5rem 1rem 1rem;
            }
            
            .modal-body-enhanced {
                padding: 1rem;
            }
            
            .title-main {
                font-size: 1.75rem;
            }
            
            .ctu-logo-enhanced {
                width: 80px;
                height: 80px;
            }
        }
    </style>
    <script>
    // Handle program selection change
    document.addEventListener('DOMContentLoaded', function() {
        const programSelect = document.querySelector('select[name="program"]');
        const subjectSelect = document.getElementById('subjects');
        
        if (!programSelect || !subjectSelect) {
            console.error('Required form elements not found');
            return;
        }
        
        // Initial load - disable subjects until a program is selected
        subjectSelect.disabled = true;
        subjectSelect.innerHTML = '<option value="" disabled selected>Please select a program first</option>';
        
        // Function to show error in subject select
        function showError(message) {
            subjectSelect.innerHTML = `<option value="" disabled>${message}</option>`;
            console.error(message);
        }
        
        // Function to update subjects dropdown
        function updateSubjectsDropdown(subjectsByCategory) {
            let html = '';
            
            if (!subjectsByCategory || Object.keys(subjectsByCategory).length === 0) {
                html = '<option value="" disabled>No subjects available for this program</option>';
            } else {
                // Add an empty default option
                html = '<option value="" disabled selected></option>';
                
                for (const [category, subjects] of Object.entries(subjectsByCategory)) {
                    if (!Array.isArray(subjects)) continue;
                    
                    html += `<optgroup label="${category || 'General'}">`;
                    subjects.forEach(subject => {
                        const isSelected = subjectSelect.querySelector(`option[value="${subject.id}"]:checked`) !== null;
                        html += `<option value="${subject.id}" ${isSelected ? 'selected' : ''}>${subject.name}</option>`;
                    });
                    html += '</optgroup>';
                }
            }
            
            subjectSelect.innerHTML = html;
            subjectSelect.disabled = false;
            
            // Dispatch change event to notify any listeners
            subjectSelect.dispatchEvent(new Event('change'));
        }
        
        // Handle program selection change
        programSelect.addEventListener('change', function() {
            const programId = this.value;
            
            if (!programId) {
                // Disable and clear subjects if no program selected
                subjectSelect.disabled = true;
                subjectSelect.innerHTML = '<option value="" disabled>Please select a program first</option>';
                return;
            }
            
            // Enable and show loading state
            subjectSelect.disabled = false;
            subjectSelect.innerHTML = '<option value="" disabled>Loading subjects...</option>';
            
            console.log(`Fetching subjects for program ID: ${programId}`);
            
            // Fetch subjects for the selected program with timeout
            const fetchTimeout = setTimeout(() => {
                showError('Request timeout. Please try again.');
            }, 10000); // 10 seconds timeout
            
            fetch(`register.php?get_subjects=1&program_id=${programId}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                cache: 'no-cache'
            })
            .then(response => {
                clearTimeout(fetchTimeout);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('Received data:', data);
                if (data && data.success === true) {
                    updateSubjectsDropdown(data.subjects);
                } else {
                    const errorMsg = data && data.error ? data.error : 'Invalid response format';
                    throw new Error(errorMsg);
                }
            })
            .catch(error => {
                console.error('Error loading subjects:', error);
                showError('Error loading subjects. Please try again.');
                
                // Log detailed error to console
                if (error instanceof Error) {
                    console.error('Error details:', {
                        message: error.message,
                        stack: error.stack
                    });
                }
            });
        });
        
        // Trigger change event if a program is already selected (form validation error)
        if (programSelect.value) {
            programSelect.dispatchEvent(new Event('change'));
        }
    });

    // Terms and Conditions modal handler
    function openTermsModal() {
        const modal = window.open('terms-and-conditions.php?modal=1', 'TermsAndConditions', 'width=900,height=700,scrollbars=yes');
        
        // Check if user accepted terms (optional, for enhanced UX)
        if (modal && !modal.closed) {
            document.addEventListener('termsAccepted', function(e) {
                if (e.detail.accepted) {
                    const acceptCheckbox = document.getElementById('accept_terms');
                    acceptCheckbox.checked = true;
                    modal.close();
                }
            });
        }
    }

    // Validate terms checkbox before form submission
    document.getElementById('registrationForm').addEventListener('submit', function(e) {
        const acceptCheckbox = document.getElementById('accept_terms');
        if (!acceptCheckbox.checked) {
            e.preventDefault();
            alert('Please read and accept the Terms and Conditions to proceed.');
            acceptCheckbox.focus();
        }
    });
    </script>
</body>
</html>
