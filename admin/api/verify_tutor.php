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
    $tutor_id = (int)($input['user_id'] ?? 0);
    $status = $input['status'] ?? '';
    
    if (empty($tutor_id) || !in_array($status, ['approved', 'rejected'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if tutor exists
        $stmt = $conn->prepare("
            SELECT u.id, u.first_name, u.last_name, u.email, u.role, tp.verification_status, tp.is_available
            FROM users u
            LEFT JOIN tutor_profiles tp ON u.id = tp.user_id
            WHERE u.id = ? AND u.role = 'tutor'
        ");
        $stmt->execute([$tutor_id]);
        $tutor = $stmt->fetch();
        
        if (!$tutor) {
            echo json_encode(['success' => false, 'message' => 'Tutor not found with ID: ' . $tutor_id]);
            exit;
        }
        
        // Check if tutor profile exists
        if (!$tutor['verification_status']) {
            // Create tutor profile if it doesn't exist
            $stmt = $conn->prepare("
                INSERT INTO tutor_profiles (user_id, verification_status, is_available, hourly_rate, experience_years, bio, is_peer_tutor) 
                VALUES (?, 'pending', TRUE, 0.00, 0, '', TRUE)
            ");
            $stmt->execute([$tutor_id]);
        }
        
        // Update verification status and availability in one query
        $is_available = ($status === 'approved') ? 1 : 0;
        $stmt = $conn->prepare("
            UPDATE tutor_profiles 
            SET verification_status = ?, is_available = ?, updated_at = NOW() 
            WHERE user_id = ?
        ");
        $stmt->execute([$status, $is_available, $tutor_id]);
        
        // Send notification to tutor
        $message = $status === 'approved' 
            ? "Congratulations! Your tutor application has been approved. You can now start accepting session requests."
            : "Your tutor application has been reviewed and unfortunately not approved at this time. Please contact support for more information.";
        
        sendNotification(
            $tutor_id,
            'Tutor Verification ' . ucfirst($status),
            $message,
            $status === 'approved' ? 'success' : 'warning',
            $tutor_id,
            'tutor_verification_' . $status
        );
        
        // Log activity
        if (function_exists('logActivity')) {
            logActivity($_SESSION['user_id'], 'tutor_verification_' . $status, "Tutor ID: $tutor_id");
        }
        
        echo json_encode([
            'success' => true,
            'message' => "Tutor {$status} successfully",
            'tutor_name' => $tutor['first_name'] . ' ' . $tutor['last_name']
        ]);
        
    } catch (Exception $e) {
        error_log("Verification error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>

