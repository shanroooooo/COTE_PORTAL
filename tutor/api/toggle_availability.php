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

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get current availability status
    $stmt = $conn->prepare("SELECT is_available FROM tutor_profiles WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result) {
        // If no profile exists, create one
        $stmt = $conn->prepare("
            INSERT INTO tutor_profiles (user_id, is_available) 
            VALUES (?, 1)
            ON DUPLICATE KEY UPDATE is_available = NOT is_available
        ");
        $stmt->execute([$user_id]);
        $available = true; // Default to available for new profiles
    } else {
        // Toggle the current availability
        $available = !$result['is_available'];
        $stmt = $conn->prepare("UPDATE tutor_profiles SET is_available = ? WHERE user_id = ?");
        $stmt->execute([$available ? 1 : 0, $user_id]);
    }
    
    // Log the action
    logActivity($user_id, 'tutor_availability_toggle', 'Tutor ' . ($available ? 'set as available' : 'set as unavailable'));
    
    echo json_encode([
        'success' => true,
        'available' => $available,
        'message' => 'Availability updated successfully!'
    ]);
    
} catch (Exception $e) {
    error_log('Error in toggle_availability.php: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update availability. Please try again.'
    ]);
}
?>
