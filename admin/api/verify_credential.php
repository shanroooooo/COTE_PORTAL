<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$tutor_id = $input['tutor_id'] ?? null;
$verified = $input['verified'] ?? null;

if (!$tutor_id || $verified === null) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Update credential verification status
    $stmt = $conn->prepare("
        UPDATE tutor_profiles 
        SET credential_verified = ?, 
            credential_verified_at = ?, 
            credential_verified_by = ?
        WHERE user_id = ?
    ");
    
    $verified_at = $verified ? date('Y-m-d H:i:s') : null;
    $verified_by = $verified ? $_SESSION['user_id'] : null;
    
    $stmt->execute([$verified ? 1 : 0, $verified_at, $verified_by, $tutor_id]);
    
    echo json_encode([
        'success' => true, 
        'message' => $verified ? 'Credential verified successfully' : 'Credential verification removed'
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
