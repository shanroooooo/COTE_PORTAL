<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$db = new Database();
$conn = $db->getConnection();

$step = 1;
$error = '';
$success = '';
$email = '';
$question = '';

// Check if we should go back to step 1
if (isset($_GET['back'])) {
    session_destroy();
    session_start();
    $step = 1;
}

// Handle Step 1: Email Verification
if (isset($_POST['action']) && $_POST['action'] == 'step1_verify') {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = 'Email is required.';
        $step = 1;
    } else {
        try {
            $stmt = $conn->prepare("SELECT id, security_question, security_answer FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && !empty($user['security_answer'])) {
                // Save to session and move to step 2
                $_SESSION['step'] = 2;
                $_SESSION['temp_email'] = $email;
                $_SESSION['temp_user_id'] = $user['id'];
                $_SESSION['temp_question'] = $user['security_question'] ?? 'What was your first pet\'s name?';
                $_SESSION['temp_answer'] = $user['security_answer'];
                
                $step = 2;
                $question = $_SESSION['temp_question'];
            } else {
                $error = 'Email not found or security question not set.';
                $step = 1;
            }
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
            $step = 1;
        }
    }
}

// Handle Step 2: Verify Security Answer
if (isset($_POST['action']) && $_POST['action'] == 'step2_verify') {
    $answer = trim($_POST['answer']);
    
    if (!isset($_SESSION['temp_email'])) {
        $error = 'Session expired. Start over.';
        $step = 1;
    } elseif (empty($answer)) {
        $error = 'Please enter an answer.';
        $step = 2;
        $question = $_SESSION['temp_question'];
    } else {
        if (password_verify($answer, $_SESSION['temp_answer'])) {
            // Answer is correct, move to step 3
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 3600);
            
            try {
                $stmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
                $stmt->execute([$token, $expires, $_SESSION['temp_user_id']]);
                
                $_SESSION['step'] = 3;
                $_SESSION['reset_token'] = $token;
                $step = 3;
            } catch (Exception $e) {
                $error = 'Error: ' . $e->getMessage();
                $step = 2;
                $question = $_SESSION['temp_question'];
            }
        } else {
            $error = 'Incorrect answer. Try again.';
            $step = 2;
            $question = $_SESSION['temp_question'];
        }
    }
}

// Handle Step 3: Reset Password
if (isset($_POST['action']) && $_POST['action'] == 'step3_reset') {
    $new_pass = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';
    
    if (!isset($_SESSION['temp_email']) || !isset($_SESSION['reset_token'])) {
        $error = 'Session expired. Start over.';
        $step = 1;
    } elseif (empty($new_pass) || empty($confirm_pass)) {
        $error = 'Both password fields are required.';
        $step = 3;
    } elseif ($new_pass !== $confirm_pass) {
        $error = 'Passwords do not match.';
        $step = 3;
    } elseif (strlen($new_pass) < 6) {
        $error = 'Password must be at least 6 characters.';
        $step = 3;
    } else {
        try {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
            $stmt->execute([$hashed, $_SESSION['temp_user_id']]);
            
            session_destroy();
            header('Location: forgot-password.php?success=1');
            exit;
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
            $step = 3;
        }
    }
}

// NOW get current step from session (after POST processing)
if (isset($_SESSION['step'])) {
    $step = $_SESSION['step'];
    $email = $_SESSION['temp_email'] ?? '';
    $question = $_SESSION['temp_question'] ?? '';
}

// Check for success
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $step = 4;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - CTU Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .security-question {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            font-weight: 500;
        }
    </style>
</head>
<body class="login-body">
    <div class="login-background">
        <div class="grid-overlay"></div>
    </div>

    <div class="login-container">
        <div class="back-to-home">
            <a href="index.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>
        
        <div class="login-modal">
            <div class="login-header">
                <div class="logo-container">
                    <img src="assets/images/ctu-logo.png" alt="CTU Logo" class="ctu-logo">
                </div>
                <h1 class="login-title">
                    <?php 
                    if ($step == 1) echo 'Forgot Password';
                    elseif ($step == 2) echo 'Security Question';
                    elseif ($step == 3) echo 'Reset Password';
                    else echo 'Success';
                    ?>
                </h1>
                <p class="login-subtitle">
                    <?php 
                    if ($step == 1) echo 'Enter your email to reset your password';
                    elseif ($step == 2) echo 'Answer your security question';
                    elseif ($step == 3) echo 'Enter your new password';
                    else echo 'Password reset successfully';
                    ?>
                </p>
            </div>

            <div class="login-body-content">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- STEP 1: Email -->
                <?php if ($step == 1): ?>
                    <form method="POST" class="login-form">
                        <input type="hidden" name="action" value="step1_verify">
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <div class="input-container">
                                <div class="input-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <input type="email" class="form-input" id="email" name="email" placeholder="your.email@example.com" required autofocus value="<?php echo htmlspecialchars($email); ?>">
                            </div>
                        </div>
                        <button type="submit" class="login-btn">
                            <span>Continue</span>
                        </button>
                    </form>

                <!-- STEP 2: Security Answer -->
                <?php elseif ($step == 2): ?>
                    <form method="POST" class="login-form">
                        <input type="hidden" name="action" value="step2_verify">
                        <div class="form-group">
                            <label class="form-label">Security Question</label>
                            <div class="security-question">
                                <i class="fas fa-lock me-2"></i><?php echo htmlspecialchars($question); ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="answer" class="form-label">Your Answer</label>
                            <div class="input-container">
                                <div class="input-icon">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <input type="text" class="form-input" id="answer" name="answer" placeholder="Enter your answer" required autofocus>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="forgot-password.php?back=1" class="btn btn-outline-secondary flex-grow-1">
                                <i class="fas fa-arrow-left"></i> Back
                            </a>
                            <button type="submit" class="login-btn flex-grow-1">
                                <span>Verify Answer</span>
                            </button>
                        </div>
                    </form>

                <!-- STEP 3: New Password -->
                <?php elseif ($step == 3): ?>
                    <form method="POST" class="login-form">
                        <input type="hidden" name="action" value="step3_reset">
                        <div class="form-group">
                            <label for="new_password" class="form-label">New Password</label>
                            <div class="input-container">
                                <div class="input-icon">
                                    <i class="fas fa-lock"></i>
                                </div>
                                <input type="password" class="form-input" id="new_password" name="new_password" placeholder="Enter new password" required>
                            </div>
                            <small class="form-text text-muted">At least 6 characters</small>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <div class="input-container">
                                <div class="input-icon">
                                    <i class="fas fa-lock"></i>
                                </div>
                                <input type="password" class="form-input" id="confirm_password" name="confirm_password" placeholder="Confirm password" required>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="forgot-password.php?back=1" class="btn btn-outline-secondary flex-grow-1">
                                <i class="fas fa-arrow-left"></i> Back
                            </a>
                            <button type="submit" class="login-btn flex-grow-1">
                                <span>Reset Password</span>
                            </button>
                        </div>
                    </form>

                <!-- STEP 4: Success -->
                <?php elseif ($step == 4): ?>
                    <div class="text-center">
                        <div style="font-size: 64px; color: #28a745; margin-bottom: 20px;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 style="margin-bottom: 15px;">Password Reset Successful!</h3>
                        <p style="margin-bottom: 30px; color: #666;">Your password has been updated. You can now sign in with your new password.</p>
                        <a href="login.php" class="login-btn" style="display: inline-block; text-decoration: none;">
                            <span>Go to Login</span>
                        </a>
                    </div>
                <?php endif; ?>

                <div class="login-footer">
                    <p class="signup-text">
                        Remember your password? <a href="login.php" class="signup-link">Sign In</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
        $('form').on('submit', function() {
            const $btn = $(this).find('button[type="submit"]');
            $btn.find('.btn-text').hide();
            $btn.find('.btn-loader').show();
            $btn.prop('disabled', true);
        });
    });
    </script>
</body>
</html>
