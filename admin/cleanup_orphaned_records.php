<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cleanup'])) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Start transaction
        $conn->beginTransaction();
        
        // Find and delete orphaned records
        $deleted_counts = [];
        
        // 1. Delete orphaned tutor_profiles
        $stmt = $conn->prepare("
            DELETE tp FROM tutor_profiles tp
            LEFT JOIN users u ON tp.user_id = u.id
            WHERE u.id IS NULL
        ");
        $stmt->execute();
        $deleted_counts['tutor_profiles'] = $stmt->rowCount();
        
        // 2. Delete orphaned tutor_subjects
        $stmt = $conn->prepare("
            DELETE ts FROM tutor_subjects ts
            LEFT JOIN users u ON ts.tutor_id = u.id
            WHERE u.id IS NULL
        ");
        $stmt->execute();
        $deleted_counts['tutor_subjects'] = $stmt->rowCount();
        
        // 3. Delete orphaned student_profiles
        $stmt = $conn->prepare("
            DELETE sp FROM student_profiles sp
            LEFT JOIN users u ON sp.user_id = u.id
            WHERE u.id IS NULL
        ");
        $stmt->execute();
        $deleted_counts['student_profiles'] = $stmt->rowCount();
        
        // 4. Delete orphaned sessions
        $stmt = $conn->prepare("
            DELETE s FROM sessions s
            LEFT JOIN users u1 ON s.student_id = u1.id
            LEFT JOIN users u2 ON s.tutor_id = u2.id
            WHERE u1.id IS NULL OR u2.id IS NULL
        ");
        $stmt->execute();
        $deleted_counts['sessions'] = $stmt->rowCount();
        
        // 5. Delete orphaned session_requests
        $stmt = $conn->prepare("
            DELETE sr FROM session_requests sr
            LEFT JOIN users u1 ON sr.student_id = u1.id
            LEFT JOIN users u2 ON sr.tutor_id = u2.id
            WHERE u1.id IS NULL OR u2.id IS NULL
        ");
        $stmt->execute();
        $deleted_counts['session_requests'] = $stmt->rowCount();
        
        // 6. Delete orphaned notifications
        $stmt = $conn->prepare("
            DELETE n FROM notifications n
            LEFT JOIN users u ON n.user_id = u.id
            WHERE u.id IS NULL
        ");
        $stmt->execute();
        $deleted_counts['notifications'] = $stmt->rowCount();
        
        // Commit transaction
        $conn->commit();
        
        $total_deleted = array_sum($deleted_counts);
        $message = "Cleanup completed! Deleted $total_deleted orphaned records: " . 
                  "Tutor Profiles: {$deleted_counts['tutor_profiles']}, " .
                  "Tutor Subjects: {$deleted_counts['tutor_subjects']}, " .
                  "Student Profiles: {$deleted_counts['student_profiles']}, " .
                  "Sessions: {$deleted_counts['sessions']}, " .
                  "Session Requests: {$deleted_counts['session_requests']}, " .
                  "Notifications: {$deleted_counts['notifications']}";
        $message_type = 'success';
        
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollback();
        }
        $message = 'Cleanup failed: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get current orphaned record counts
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $orphaned_counts = [];
    
    // Count orphaned records
    $tables = [
        'tutor_profiles' => 'LEFT JOIN users u ON tp.user_id = u.id WHERE u.id IS NULL',
        'tutor_subjects' => 'LEFT JOIN users u ON ts.tutor_id = u.id WHERE u.id IS NULL',
        'student_profiles' => 'LEFT JOIN users u ON sp.user_id = u.id WHERE u.id IS NULL',
        'sessions' => 'LEFT JOIN users u1 ON s.student_id = u1.id LEFT JOIN users u2 ON s.tutor_id = u2.id WHERE u1.id IS NULL OR u2.id IS NULL',
        'session_requests' => 'LEFT JOIN users u1 ON sr.student_id = u1.id LEFT JOIN users u2 ON sr.tutor_id = u2.id WHERE u1.id IS NULL OR u2.id IS NULL',
        'notifications' => 'LEFT JOIN users u ON n.user_id = u.id WHERE u.id IS NULL'
    ];
    
    foreach ($tables as $table => $join_condition) {
        $stmt = $conn->query("SELECT COUNT(*) as count FROM $table $join_condition");
        $orphaned_counts[$table] = $stmt->fetch()['count'];
    }
    
} catch (Exception $e) {
    $orphaned_counts = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cleanup Orphaned Records - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="fas fa-broom me-2"></i>
                            Cleanup Orphaned Records
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                                <?php echo htmlspecialchars($message); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>What are orphaned records?</strong><br>
                            Orphaned records are database entries that reference deleted users. For example, if you delete a tutor from the users table, their tutor_profiles record might still exist, causing count discrepancies and other issues.
                        </div>
                        
                        <h5>Current Orphaned Records:</h5>
                        <div class="row">
                            <?php foreach ($orphaned_counts as $table => $count): ?>
                            <div class="col-md-6 mb-2">
                                <div class="d-flex justify-content-between align-items-center p-2 border rounded">
                                    <span><?php echo ucwords(str_replace('_', ' ', $table)); ?></span>
                                    <span class="badge bg-<?php echo $count > 0 ? 'danger' : 'success'; ?>">
                                        <?php echo $count; ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if (array_sum($orphaned_counts) > 0): ?>
                        <div class="mt-4">
                            <form method="POST">
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Warning:</strong> This action will permanently delete all orphaned records. This cannot be undone.
                                </div>
                                <button type="submit" name="cleanup" class="btn btn-danger" 
                                        onclick="return confirm('Are you sure you want to delete all orphaned records? This action cannot be undone.')">
                                    <i class="fas fa-broom me-2"></i>
                                    Cleanup Orphaned Records
                                </button>
                            </form>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-success mt-4">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Great!</strong> No orphaned records found. Your database is clean.
                        </div>
                        <?php endif; ?>
                        
                        <div class="mt-4">
                            <a href="dashboard.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
