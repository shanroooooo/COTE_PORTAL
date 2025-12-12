<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $session_id = (int)($input['session_id'] ?? 0);
    
    if (empty($session_id)) {
        echo json_encode(['success' => false, 'message' => 'Invalid session ID']);
        exit;
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if session exists
        $stmt = $conn->prepare("
            SELECT id, status, student_id, tutor_id, title 
            FROM sessions 
            WHERE id = ? AND status IN ('pending', 'confirmed')
        ");
        $stmt->execute([$session_id]);
        $session = $stmt->fetch();
        
        if (!$session) {
            echo json_encode(['success' => false, 'message' => 'Session not found or cannot be cancelled']);
            exit;
        }
        
        // Update session status
        $stmt = $conn->prepare("UPDATE sessions SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$session_id]);
        
        // Send notifications to both student and tutor
        sendNotification(
            $session['student_id'],
            'Session Cancelled by Admin',
            "Your session '{$session['title']}' has been cancelled by an administrator.",
            'warning',
            $session_id,
            'session_cancelled_admin'
        );
        
        sendNotification(
            $session['tutor_id'],
            'Session Cancelled by Admin',
            "Your session '{$session['title']}' has been cancelled by an administrator.",
            'warning',
            $session_id,
            'session_cancelled_admin'
        );
        
        // Log activity
        logActivity($_SESSION['user_id'], 'session_cancelled_admin', "Cancelled session ID: $session_id");
        
        echo json_encode([
            'success' => true,
            'message' => 'Session cancelled successfully'
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>

