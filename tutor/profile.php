<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a tutor
if (!isLoggedIn() || !hasRole('tutor')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user_profile = getUserProfile($user_id, 'tutor');
$error = '';
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = sanitizeInput($_POST['first_name'] ?? '');
    $last_name = sanitizeInput($_POST['last_name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $employee_id = sanitizeInput($_POST['employee_id'] ?? '');
    $bio = sanitizeInput($_POST['bio'] ?? '');
    $experience_years = (int)($_POST['experience_years'] ?? 0);
    $hourly_rate = (float)($_POST['hourly_rate'] ?? 0);
    
    if (empty($first_name) || empty($last_name)) {
        $error = 'Please fill in all required fields.';
    } else {
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            $conn->beginTransaction();
            
            // Update user information
            $stmt = $conn->prepare("
                UPDATE users 
                SET first_name = ?, last_name = ?, phone = ? 
                WHERE id = ?
            ");
            $stmt->execute([$first_name, $last_name, $phone, $user_id]);
            
            // Update tutor profile
            $stmt = $conn->prepare("
                UPDATE tutor_profiles 
                SET employee_id = ?, bio = ?, experience_years = ?, hourly_rate = ? 
                WHERE user_id = ?
            ");
            $stmt->execute([$employee_id, $bio, $experience_years, $hourly_rate, $user_id]);
            
            $conn->commit();
            
            // Update session data
            $_SESSION['user_name'] = $first_name . ' ' . $last_name;
            
            $success = 'Profile updated successfully!';
            
        } catch (Exception $e) {
            $conn->rollBack();
            $error = 'An error occurred while updating your profile.';
        }
    }
    
    // Refresh profile data
    $user_profile = getUserProfile($user_id, 'tutor');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php">
                <i class="fas fa-graduation-cap me-2"></i>
                CoTE Tutoring Portal
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="session_requests.php">
                            <i class="fas fa-calendar-check me-1"></i>Session Requests
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my_sessions.php">
                            <i class="fas fa-calendar-alt me-1"></i>My Sessions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="availability.php">
                            <i class="fas fa-clock me-1"></i>Availability
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="earnings.php">
                            <i class="fas fa-dollar-sign me-1"></i>Earnings
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($user_profile['first_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item active" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-user me-2"></i>Tutor Profile
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo htmlspecialchars($success); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="needs-validation" novalidate>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="first_name" class="form-label">First Name *</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?php echo htmlspecialchars($user_profile['first_name'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">Please provide your first name.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="last_name" class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?php echo htmlspecialchars($user_profile['last_name'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">Please provide your last name.</div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" 
                                           value="<?php echo htmlspecialchars($user_profile['email'] ?? ''); ?>" disabled>
                                    <div class="form-text">Email cannot be changed. Contact admin if needed.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo htmlspecialchars($user_profile['phone'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="employee_id" class="form-label">Employee ID</label>
                                    <input type="text" class="form-control" id="employee_id" name="employee_id" 
                                           value="<?php echo htmlspecialchars($user_profile['employee_id'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="experience_years" class="form-label">Years of Experience</label>
                                    <input type="number" class="form-control" id="experience_years" name="experience_years" 
                                           value="<?php echo htmlspecialchars($user_profile['experience_years'] ?? 0); ?>" min="0" max="50">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="hourly_rate" class="form-label">Hourly Rate (₱)</label>
                                    <input type="number" class="form-control" id="hourly_rate" name="hourly_rate" 
                                           value="<?php echo htmlspecialchars($user_profile['hourly_rate'] ?? 0); ?>" min="0" step="0.01">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="verification_status" class="form-label">Verification Status</label>
                                    <input type="text" class="form-control" id="verification_status" 
                                           value="<?php echo ucfirst(htmlspecialchars($user_profile['verification_status'] ?? 'pending')); ?>" disabled>
                                    <div class="form-text">Status is managed by administrators.</div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="bio" class="form-label">Bio</label>
                                <textarea class="form-control" id="bio" name="bio" rows="4" 
                                          placeholder="Tell students about your teaching experience, expertise, and approach..."><?php echo htmlspecialchars($user_profile['bio'] ?? ''); ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="rating" class="form-label">Current Rating</label>
                                    <input type="text" class="form-control" id="rating" 
                                           value="<?php echo number_format($user_profile['rating'] ?? 0, 1); ?>/5.0" disabled>
                                    <div class="form-text">Based on student feedback.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="total_sessions" class="form-label">Total Sessions</label>
                                    <input type="text" class="form-control" id="total_sessions" 
                                           value="<?php echo htmlspecialchars($user_profile['total_sessions'] ?? 0); ?>" disabled>
                                    <div class="form-text">Completed tutoring sessions.</div>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-2"></i>Update Profile
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>
