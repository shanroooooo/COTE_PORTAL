<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get the raw POST data
$input = json_decode(file_get_contents('php://input'), true);

// Fallback to form data if JSON parsing fails
if (json_last_error() !== JSON_ERROR_NONE) {
    $input = $_POST;
}

// Validate input
if (!isset($input['session_id']) || !isset($input['is_active'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

$session_id = (int)$input['session_id'];
$is_active = (bool)$input['is_active'];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Prepare and execute the update query
    $stmt = $conn->prepare("UPDATE sessions SET status = ?, updated_at = NOW() WHERE id = ?");
    $new_status = $is_active ? 'confirmed' : 'cancelled';
    $stmt->execute([$new_status, $session_id]);
    
    if ($stmt->rowCount() > 0) {
        // Update successful
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Session status updated successfully',
            'new_status' => $new_status
        ]);
    } else {
        // No rows affected - session not found or no change
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'No changes made or session not found',
            'session_id' => $session_id
        ]);
    }
    
} catch (PDOException $e) {
    // Database error
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'session_id' => $session_id
    ]);
} catch (Exception $e) {
    // Other errors
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage(),
        'session_id' => $session_id
    ]);
}
