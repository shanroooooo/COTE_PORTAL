<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !hasRole('student')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $session_id = (int)($data['session_id'] ?? 0);
    $payment_method = sanitizeInput($data['payment_method'] ?? 'gcash');
    
    if (empty($session_id)) {
        echo json_encode(['success' => false, 'message' => 'Invalid session ID']);
        exit;
    }
    
    if (!in_array($payment_method, ['gcash', 'bank'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid payment method']);
        exit;
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("
            UPDATE session_requests 
            SET payment_method = ? 
            WHERE id = ? AND student_id = ?
        ");
        $stmt->execute([$payment_method, $session_id, $user_id]);
        
        if ($stmt->rowCount() > 0) {
            logActivity($user_id, 'payment_method_updated', "Updated payment method to $payment_method for session request ID: $session_id");
            
            echo json_encode([
                'success' => true,
                'message' => 'Payment method updated successfully'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Session not found or already processed']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
