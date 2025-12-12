<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    http_response_code(403);
    exit('Unauthorized access');
}

// Get session ID from URL
$session_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$session_id) {
    http_response_code(400);
    exit('No session ID provided');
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
        http_response_code(404);
        exit('Session not found');
    }
    
    // Format date and time
    $date = new DateTime($session['scheduled_date'] . ' ' . $session['start_time']);
    $formatted_date = $date->format('F j, Y \a\t g:i A');
    
    // Calculate duration
    $start = new DateTime($session['start_time']);
    $end = new DateTime($session['end_time']);
    $duration = $start->diff($end);
    $formatted_duration = $duration->h . 'h ' . $duration->i . 'm';
    
    // Determine status class
    $status_class = match(strtolower($session['status'])) {
        'confirmed', 'active' => 'bg-primary',
        'completed' => 'bg-success',
        'cancelled' => 'bg-danger',
        default => 'bg-secondary'
    };
    
} catch (Exception $e) {
    http_response_code(500);
    exit('Error loading session details');
}
?>

<div class="modal-dialog modal-lg">
    <div class="modal-content bg-dark text-white">
        <div class="modal-header border-secondary">
            <h5 class="modal-title">
                <i class="fas fa-calendar-alt me-2"></i>Session Details
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <div class="row mb-4">
                <div class="col-md-8">
                    <h4 class="mb-3"><?php echo htmlspecialchars($session['subject_name']); ?></h4>
                    <div class="d-flex align-items-center mb-3">
                        <span class="badge <?php echo $status_class; ?> me-2">
                            <?php echo ucfirst($session['status']); ?>
                        </span>
                        <span class="text-muted">
                            <i class="far fa-calendar me-1"></i> <?php echo $formatted_date; ?>
                        </span>
                    </div>
                    
                    <div class="card bg-dark border-secondary mb-3">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-uppercase text-muted small mb-3">Tutor</h6>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3">
                                            <i class="fas fa-chalkboard-teacher text-primary"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($session['tutor_first_name'] . ' ' . $session['tutor_last_name']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($session['tutor_email']); ?></small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mt-3 mt-md-0">
                                    <h6 class="text-uppercase text-muted small mb-3">Student</h6>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-info bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3">
                                            <i class="fas fa-user-graduate text-info"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($session['student_first_name'] . ' ' . $session['student_last_name']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($session['student_email']); ?></small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!empty($session['notes'])): ?>
                    <div class="card bg-dark border-secondary mb-3">
                        <div class="card-header bg-dark border-secondary">
                            <h6 class="mb-0">Notes</h6>
                        </div>
                        <div class="card-body">
                            <?php echo nl2br(htmlspecialchars($session['notes'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-4">
                    <div class="card bg-dark border-secondary mb-3">
                        <div class="card-header bg-dark border-secondary">
                            <h6 class="mb-0">Session Details</h6>
                        </div>
                        <div class="list-group list-group-flush">
                            <div class="list-group-item bg-dark text-white border-secondary">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Duration:</span>
                                    <span><?php echo $formatted_duration; ?></span>
                                </div>
                            </div>
                            <div class="list-group-item bg-dark text-white border-secondary">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Subject Code:</span>
                                    <span><?php echo htmlspecialchars($session['subject_code']); ?></span>
                                </div>
                            </div>
                            <div class="list-group-item bg-dark text-white border-secondary">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Created:</span>
                                    <span><?php echo date('M j, Y', strtotime($session['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!empty($session['meeting_link'])): ?>
                    <div class="d-grid gap-2">
                        <a href="<?php echo htmlspecialchars($session['meeting_link']); ?>" target="_blank" class="btn btn-primary">
                            <i class="fas fa-video me-1"></i> Join Meeting
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <div class="d-grid gap-2 mt-2">
                        <a href="view_session.php?id=<?php echo $session_id; ?>" class="btn btn-outline-primary">
                            <i class="fas fa-external-link-alt me-1"></i> Open Full Details
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer border-secondary">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            <?php if (strtolower($session['status']) === 'confirmed' || strtolower($session['status']) === 'active'): ?>
                <a href="start_session.php?id=<?php echo $session_id; ?>" class="btn btn-success">
                    <i class="fas fa-play me-1"></i> Start Session
                </a>
            <?php endif; ?>
            
            <?php if (strtolower($session['status']) !== 'cancelled'): ?>
                <button type="button" class="btn btn-outline-danger" data-bs-dismiss="modal" 
                    onclick="if(confirm('Are you sure you want to cancel this session?')) { 
                        document.querySelector(`#sessionToggle<?php echo $session_id; ?>`).click(); 
                    }">
                    <i class="fas fa-times me-1"></i> Cancel Session
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.avatar-sm {
    width: 36px;
    height: 36px;
    font-size: 1rem;
}
</style>
