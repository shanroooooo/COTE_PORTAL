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
    $target_user_id = (int)($input['user_id'] ?? 0);
    $is_active = (bool)($input['is_active'] ?? false);
    
    if (empty($target_user_id)) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit;
    }
    
    // Prevent admin from deactivating themselves
    if ($target_user_id == $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Cannot modify your own account status']);
        exit;
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if target user exists
        $stmt = $conn->prepare("SELECT id, first_name, last_name, is_active FROM users WHERE id = ?");
        $stmt->execute([$target_user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }
        
        // Update user status
        $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        $stmt->execute([$is_active, $target_user_id]);
        
        // If deactivating a tutor, also set them as unavailable
        if (!$is_active) {
            $stmt = $conn->prepare("UPDATE tutor_profiles SET is_available = FALSE WHERE user_id = ?");
            $stmt->execute([$target_user_id]);
        }
        
        // Send notification to user
        $action = $is_active ? 'activated' : 'deactivated';
        sendNotification(
            $target_user_id,
            'Account Status Changed',
            "Your account has been {$action} by an administrator.",
            $is_active ? 'success' : 'warning',
            $target_user_id,
            'account_status_changed'
        );
        
        // Log activity
        logActivity($_SESSION['user_id'], 'user_status_changed', "Changed user ID: $target_user_id to " . ($is_active ? 'active' : 'inactive'));
        
        echo json_encode([
            'success' => true,
            'message' => "User " . ($is_active ? 'activated' : 'deactivated') . " successfully"
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>

