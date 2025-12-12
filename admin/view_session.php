<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

// Get session ID from URL
$session_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$session_id) {
    $_SESSION['error'] = 'No session ID provided';
    redirect('sessions.php');
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get session details
    $stmt = $conn->prepare("
        SELECT 
            s.*, 
            st.first_name as student_first_name, 
            st.last_name as student_last_name,
            st.email as student_email,
            t.first_name as tutor_first_name, 
            t.last_name as tutor_last_name,
            t.email as tutor_email,
            sub.name as subject_name,
            sub.code as subject_code
        FROM sessions s
        INNER JOIN users st ON s.student_id = st.id
        INNER JOIN users t ON s.tutor_id = t.id
        INNER JOIN subjects sub ON s.subject_id = sub.id
        WHERE s.id = ?
    ");
    
    $stmt->execute([$session_id]);
    $session = $stmt->fetch();
    
    if (!$session) {
        $_SESSION['error'] = 'Session not found';
        redirect('sessions.php');
    }
    
} catch (Exception $e) {
    $_SESSION['error'] = 'Error loading session details';
    redirect('sessions.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Details - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background: #000000;
            min-height: 100vh;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: white;
        }
        .content-card {
            background: rgba(30, 30, 30, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .info-label {
            color: #aaa;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        .info-value {
            font-size: 1.1rem;
            margin-bottom: 1rem;
        }
        .status-badge {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            text-transform: capitalize;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">
                <a href="sessions.php" class="text-decoration-none text-white">
                    <i class="fas fa-arrow-left me-2"></i> Session Details
                </a>
            </h1>
            <div>
                <a href="edit_session.php?id=<?php echo $session_id; ?>" class="btn btn-primary me-2">
                    <i class="fas fa-edit me-1"></i> Edit Session
                </a>
                <a href="sessions.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Sessions
                </a>
            </div>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                    echo $_SESSION['success']; 
                    unset($_SESSION['success']); 
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                    echo $_SESSION['error']; 
                    unset($_SESSION['error']); 
                ?>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-8">
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="h4 mb-0">
                            <?php echo htmlspecialchars($session['title'] ?? 'Session #' . $session['id']); ?>
                        </h2>
                        <span class="badge <?php 
                            echo match(strtolower($session['status'])) {
                                'confirmed', 'active' => 'bg-primary',
                                'completed' => 'bg-success',
                                'cancelled' => 'bg-danger',
                                default => 'bg-secondary'
                            };
                        ?> status-badge">
                            <?php echo ucfirst($session['status']); ?>
                        </span>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="info-label">Subject</div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($session['subject_name']); ?>
                                    <small class="text-muted d-block"><?php echo htmlspecialchars($session['subject_code']); ?></small>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="info-label">Date & Time</div>
                                <div class="info-value">
                                    <?php 
                                        $date = new DateTime($session['scheduled_date'] . ' ' . $session['start_time']);
                                        echo $date->format('F j, Y \a\t g:i A');
                                    ?>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="info-label">Duration</div>
                                <div class="info-value">
                                    <?php 
                                        $start = new DateTime($session['start_time']);
                                        $end = new DateTime($session['end_time']);
                                        $duration = $start->diff($end);
                                        echo $duration->h . 'h ' . $duration->i . 'm';
                                    ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="info-label">Tutor</div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($session['tutor_first_name'] . ' ' . $session['tutor_last_name']); ?>
                                    <small class="text-muted d-block"><?php echo htmlspecialchars($session['tutor_email']); ?></small>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="info-label">Student</div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($session['student_first_name'] . ' ' . $session['student_last_name']); ?>
                                    <small class="text-muted d-block"><?php echo htmlspecialchars($session['student_email']); ?></small>
                                </div>
                            </div>
                            
                            <?php if (!empty($session['meeting_link'])): ?>
                            <div class="mb-3">
                                <div class="info-label">Meeting Link</div>
                                <div class="info-value">
                                    <a href="<?php echo htmlspecialchars($session['meeting_link']); ?>" target="_blank" class="text-primary">
                                        Join Meeting <i class="fas fa-external-link-alt ms-1"></i>
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($session['notes'])): ?>
                    <div class="mt-4">
                        <div class="info-label">Notes</div>
                        <div class="p-3 bg-dark rounded">
                            <?php echo nl2br(htmlspecialchars($session['notes'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="content-card">
                    <h3 class="h5 mb-4">Actions</h3>
                    
                    <?php if (strtolower($session['status']) === 'confirmed' || strtolower($session['status']) === 'active'): ?>
                        <a href="start_session.php?id=<?php echo $session_id; ?>" class="btn btn-success w-100 mb-2">
                            <i class="fas fa-play me-1"></i> Start Session
                        </a>
                    <?php endif; ?>
                    
                    <?php if (strtolower($session['status']) === 'active'): ?>
                        <a href="end_session.php?id=<?php echo $session_id; ?>" class="btn btn-warning w-100 mb-2">
                            <i class="fas fa-stop me-1"></i> End Session
                        </a>
                    <?php endif; ?>
                    
                    <?php if (strtolower($session['status']) !== 'cancelled'): ?>
                        <button type="button" class="btn btn-danger w-100 mb-2" data-bs-toggle="modal" data-bs-target="#cancelModal">
                            <i class="fas fa-times me-1"></i> Cancel Session
                        </button>
                    <?php endif; ?>
                    
                    <a href="edit_session.php?id=<?php echo $session_id; ?>" class="btn btn-outline-primary w-100 mb-2">
                        <i class="fas fa-edit me-1"></i> Edit Session
                    </a>
                    
                    <div class="dropdown mt-3">
                        <button class="btn btn-outline-secondary w-100 dropdown-toggle" type="button" id="moreActions" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-ellipsis-h me-1"></i> More Actions
                        </button>
                        <ul class="dropdown-menu w-100" aria-labelledby="moreActions">
                            <li><a class="dropdown-item" href="#"><i class="fas fa-file-export me-2"></i> Export Details</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-envelope me-2"></i> Send Reminder</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                <i class="fas fa-trash-alt me-2"></i> Delete Session
                            </a></li>
                        </ul>
                    </div>
                </div>
                
                <div class="content-card mt-4">
                    <h3 class="h5 mb-4">Session History</h3>
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="timeline-marker"></div>
                            <div class="timeline-content">
                                <p class="mb-0">Session created</p>
                                <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($session['created_at'])); ?></small>
                            </div>
                        </div>
                        
                        <?php if ($session['status'] === 'cancelled' && !empty($session['cancelled_at'])): ?>
                        <div class="timeline-item">
                            <div class="timeline-marker bg-danger"></div>
                            <div class="timeline-content">
                                <p class="mb-0">Session cancelled</p>
                                <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($session['cancelled_at'])); ?></small>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Cancel Session Modal -->
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title">Cancel Session</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to cancel this session?</p>
                    <form id="cancelForm" action="update_session_status.php" method="POST">
                        <input type="hidden" name="session_id" value="<?php echo $session_id; ?>">
                        <input type="hidden" name="status" value="cancelled">
                        <div class="mb-3">
                            <label for="cancelReason" class="form-label">Reason for cancellation</label>
                            <textarea class="form-control bg-dark text-white" id="cancelReason" name="reason" rows="3" required></textarea>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="notifyStudent" name="notify_student" checked>
                            <label class="form-check-label" for="notifyStudent">
                                Notify student via email
                            </label>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" form="cancelForm" class="btn btn-danger">Confirm Cancellation</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Session Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title">Delete Session</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to permanently delete this session? This action cannot be undone.</p>
                    <form id="deleteForm" action="delete_session.php" method="POST">
                        <input type="hidden" name="session_id" value="<?php echo $session_id; ?>">
                    </form>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="deleteForm" class="btn btn-danger">Delete Permanently</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    </script>
</body>
</html>
