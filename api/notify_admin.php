<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $type = $input['type'] ?? '';
    $message = $input['message'] ?? '';
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Get admin user
        $stmt = $conn->prepare("SELECT id FROM users WHERE role = 'admin' AND is_active = TRUE LIMIT 1");
        $stmt->execute();
        $admin = $stmt->fetch();
        
        if ($admin) {
            sendNotification(
                $admin['id'],
                'System Notification',
                $message,
                'info',
                null,
                $type
            );
            
            echo json_encode(['success' => true, 'message' => 'Admin notified']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No admin found']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
