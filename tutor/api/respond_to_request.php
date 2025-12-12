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
    $action = $input['action'] ?? '';
    
    if (empty($request_id) || !in_array($action, ['accepted', 'rejected'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid request parameters']);
        exit;
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Start transaction
        $conn->beginTransaction();
        
        // Get session request details
        $stmt = $conn->prepare("
            SELECT sr.*, u.first_name, u.last_name, u.email, s.name as subject_name
            FROM session_requests sr
            INNER JOIN users u ON sr.student_id = u.id
            INNER JOIN subjects s ON sr.subject_id = s.id
            WHERE sr.id = ? AND sr.tutor_id = ? AND sr.status = 'pending'
        ");
        $stmt->execute([$request_id, $user_id]);
        $request = $stmt->fetch();
        
        if (!$request) {
            $conn->rollBack();
            echo json_encode(['success' => false, 'message' => 'Session request not found or already processed']);
            exit;
        }
        
        if ($action === 'accepted') {
        // Check if time slot is still available
        $end_time = date('H:i:s', strtotime($request['preferred_time'] . " + {$request['duration_minutes']} minutes"));
        
        if (!isTimeSlotAvailable($user_id, $request['preferred_date'], $request['preferred_time'], $end_time)) {
            $conn->rollBack();
            echo json_encode(['success' => false, 'message' => 'This time slot is no longer available. Please check your availability settings.']);
            exit;
        }
            
            // Create session
            $stmt = $conn->prepare("
                INSERT INTO sessions (student_id, tutor_id, subject_id, title, description, scheduled_date, start_time, end_time, duration_minutes, status, meeting_link) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', ?)
            ");
            
            $title = "Session with " . $request['first_name'] . " " . $request['last_name'];
            $description = $request['message'] ?: "Tutoring session in " . $request['subject_name'];
            $end_time = date('H:i:s', strtotime($request['preferred_time'] . " + {$request['duration_minutes']} minutes"));
            $meeting_link = generateMeetingLink();
            
            $stmt->execute([
                $request['student_id'],
                $user_id,
                $request['subject_id'],
                $title,
                $description,
                $request['preferred_date'],
                $request['preferred_time'],
                $end_time,
                $request['duration_minutes'],
                $meeting_link
            ]);
            
            $session_id = $conn->lastInsertId();
            
            // Update request status
            $stmt = $conn->prepare("UPDATE session_requests SET status = 'accepted' WHERE id = ?");
            $stmt->execute([$request_id]);
            
            // Send notification to student
            sendNotification(
                $request['student_id'],
                'Session Confirmed',
                "Your session request has been accepted by " . $_SESSION['user_name'] . ". Session scheduled for " . formatDate($request['preferred_date']) . " at " . formatTime($request['preferred_time']) . ".",
                'success',
                $session_id,
                'session_confirmed'
            );
            
            $message = 'Session request accepted and scheduled successfully';
            
        } else {
            // Reject request
            $stmt = $conn->prepare("UPDATE session_requests SET status = 'rejected' WHERE id = ?");
            $stmt->execute([$request_id]);
            
            // Send notification to student
            sendNotification(
                $request['student_id'],
                'Session Request Declined',
                "Your session request has been declined by " . $_SESSION['user_name'] . ". Please try booking with another tutor.",
                'warning',
                $request_id,
                'session_declined'
            );
            
            $message = 'Session request declined';
        }
        
        $conn->commit();
        
        // Log activity
        logActivity($user_id, 'session_request_' . $action, "Session request ID: $request_id");
        
        echo json_encode([
            'success' => true,
            'message' => $message
        ]);
        
    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
