<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in and is a tutor
if (!isLoggedIn() || !hasRole('tutor')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $request_id = (int)($input['request_id'] ?? 0);
    
    if (empty($request_id)) {
        echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
        exit;
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Start transaction
        $conn->beginTransaction();
        
        // Check if request exists and belongs to this tutor
        $stmt = $conn->prepare("
            SELECT sr.*, u.first_name, u.last_name, s.name as subject_name
            FROM session_requests sr
            INNER JOIN users u ON sr.student_id = u.id
            INNER JOIN subjects s ON sr.subject_id = s.id
            WHERE sr.id = ? AND sr.tutor_id = ? AND sr.status IN ('accepted', 'rejected')
        ");
        $stmt->execute([$request_id, $user_id]);
        $request = $stmt->fetch();
        
        if (!$request) {
            $conn->rollBack();
            echo json_encode(['success' => false, 'message' => 'Request not found or cannot be deleted']);
            exit;
        }
        
        // Delete the session request
        $stmt = $conn->prepare("DELETE FROM session_requests WHERE id = ?");
        $stmt->execute([$request_id]);
        
        // If it was an accepted request, also delete the associated session
        if ($request['status'] === 'accepted') {
            $stmt = $conn->prepare("DELETE FROM sessions WHERE student_id = ? AND tutor_id = ? AND scheduled_date = ? AND start_time = ?");
            $stmt->execute([
                $request['student_id'],
                $user_id,
                $request['preferred_date'],
                $request['preferred_time']
            ]);
        }
        
        // Log activity
        logActivity($user_id, 'delete_session_request', "Deleted session request ID: $request_id");
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Session request deleted successfully'
        ]);
        
    } catch (Exception $e) {
        $conn->rollBack();
        error_log("Delete Request Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred while deleting the request']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
