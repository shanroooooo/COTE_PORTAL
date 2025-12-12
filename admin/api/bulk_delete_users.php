<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['user_ids']) || !is_array($input['user_ids']) || empty($input['user_ids'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No users selected for deletion']);
    exit;
}

$user_ids = $input['user_ids'];

// Prevent admin from deleting themselves
$admin_id = $_SESSION['user_id'];
if (in_array($admin_id, $user_ids)) {
    http_response_code(400);
    echo json_encode(['error' => 'You cannot delete your own account']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Start transaction
    $conn->beginTransaction();
    
    $deleted_count = 0;
    $errors = [];
    
    foreach ($user_ids as $user_id) {
        try {
            // Check if user exists
            $stmt = $conn->prepare("SELECT id, email, first_name, last_name, role FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if (!$user) {
                $errors[] = "User ID $user_id not found";
                continue;
            }
            
            // Prevent deletion of other admins (optional safety check)
            if ($user['role'] === 'admin') {
                $errors[] = "Cannot delete admin user: {$user['email']}";
                continue;
            }
            
            // Delete all related records first (in correct order to avoid foreign key constraints)
            
            // 1. Delete tutor subjects
            $stmt = $conn->prepare("DELETE FROM tutor_subjects WHERE tutor_id = ?");
            $stmt->execute([$user_id]);
            
            // 2. Delete tutor profile
            $stmt = $conn->prepare("DELETE FROM tutor_profiles WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            // 3. Delete student profile
            $stmt = $conn->prepare("DELETE FROM student_profiles WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            // 4. Delete sessions where user is student
            $stmt = $conn->prepare("DELETE FROM sessions WHERE student_id = ?");
            $stmt->execute([$user_id]);
            
            // 5. Delete sessions where user is tutor
            $stmt = $conn->prepare("DELETE FROM sessions WHERE tutor_id = ?");
            $stmt->execute([$user_id]);
            
            // 6. Delete session requests
            $stmt = $conn->prepare("DELETE FROM session_requests WHERE student_id = ? OR tutor_id = ?");
            $stmt->execute([$user_id, $user_id]);
            
            // 7. Delete notifications
            $stmt = $conn->prepare("DELETE FROM notifications WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            // 8. Delete user (this will also cascade to any other foreign key references)
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            
            if ($stmt->rowCount() > 0) {
                $deleted_count++;
                
                // Log the deletion
                $log_message = "Deleted user: {$user['first_name']} {$user['last_name']} ({$user['email']}) - Role: {$user['role']}";
                $stmt = $conn->prepare("
                    INSERT INTO admin_logs (admin_id, action, details, created_at) 
                    VALUES (?, ?, ?, NOW())
                ");
                $stmt->execute([$admin_id, 'delete_user', $log_message]);
            }
            
        } catch (Exception $e) {
            $errors[] = "Failed to delete user ID $user_id: " . $e->getMessage();
        }
    }
    
    // Commit transaction
    $conn->commit();
    
    $response = [
        'success' => true,
        'message' => "Successfully deleted $deleted_count user(s)",
        'deleted_count' => $deleted_count
    ];
    
    if (!empty($errors)) {
        $response['warnings'] = $errors;
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    // Rollback transaction on error
    if ($conn->inTransaction()) {
        $conn->rollback();
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to delete users: ' . $e->getMessage()
    ]);
}
?>



