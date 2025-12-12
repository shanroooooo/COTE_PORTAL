<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in and is a student
if (!isLoggedIn() || !hasRole('student')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $session_id = (int)($_POST['session_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $feedback = sanitizeInput($_POST['feedback'] ?? '');
    
    // Validation
    if (empty($session_id) || $rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Invalid rating data']);
        exit;
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if session exists and belongs to student
        $stmt = $conn->prepare("
            SELECT id, status, tutor_id 
            FROM sessions 
            WHERE id = ? AND student_id = ? AND status = 'completed'
        ");
        $stmt->execute([$session_id, $user_id]);
        $session = $stmt->fetch();
        
        if (!$session) {
            echo json_encode(['success' => false, 'message' => 'Session not found or not completed']);
            exit;
        }
        
        // Check if already rated
        $stmt = $conn->prepare("
            SELECT id FROM session_ratings 
            WHERE session_id = ? AND student_id = ?
        ");
        $stmt->execute([$session_id, $user_id]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Session already rated']);
            exit;
        }
        
        // Insert rating
        $stmt = $conn->prepare("
            INSERT INTO session_ratings (session_id, student_id, tutor_id, rating, feedback) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$session_id, $user_id, $session['tutor_id'], $rating, $feedback]);
        
        // Update session with student rating
        $stmt = $conn->prepare("
            UPDATE sessions 
            SET student_rating = ?, student_feedback = ? 
            WHERE id = ?
        ");
        $stmt->execute([$rating, $feedback, $session_id]);
        
        // Send notification to tutor
        sendNotification(
            $session['tutor_id'],
            'New Session Rating',
            "You received a {$rating}-star rating for your recent session.",
            'info',
            $session_id,
            'session_rated'
        );
        
        // Log activity
        logActivity($user_id, 'session_rated', "Rated session ID: $session_id with $rating stars");
        
        echo json_encode([
            'success' => true,
            'message' => 'Rating submitted successfully'
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>

