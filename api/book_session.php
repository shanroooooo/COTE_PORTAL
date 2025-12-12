<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in and is a student
if (!isLoggedIn() || !hasRole('student')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$student_id = $_SESSION['user_id'];

// Get and validate form data
$tutor_id = (int)($_POST['tutor_id'] ?? 0);
$subject_id = (int)($_POST['subject_id'] ?? 0);
$preferred_date = sanitizeInput($_POST['preferred_date'] ?? '');
$preferred_time = sanitizeInput($_POST['preferred_time'] ?? '');
$duration_minutes = (int)($_POST['duration_minutes'] ?? 60);
$title = sanitizeInput($_POST['title'] ?? '');
$message = sanitizeInput($_POST['message'] ?? '');

// Debug: Log received data
error_log("API received: tutor_id=$tutor_id, subject_id=$subject_id, preferred_date=$preferred_date, preferred_time=$preferred_time, duration_minutes=$duration_minutes");

// Debug: Log all POST data
error_log("All POST data: " . print_r($_POST, true));

// Debug: Log raw input
$raw_input = file_get_contents('php://input');
error_log("Raw input: " . $raw_input);

// Validation
if ($tutor_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid tutor selection']);
    exit;
}

if ($subject_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Please select a subject']);
    exit;
}

if (empty($preferred_date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $preferred_date)) {
    echo json_encode(['success' => false, 'message' => 'Please select a valid date']);
    exit;
}

if (empty($preferred_time)) {
    echo json_encode(['success' => false, 'message' => 'Please select a time']);
    exit;
}

// Validate date is in the future
$selectedDate = new DateTime($preferred_date);
$today = new DateTime();
$today->setTime(0, 0, 0);

if ($selectedDate < $today) {
    echo json_encode(['success' => false, 'message' => 'Please select today or a future date']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Verify tutor exists and is available
    $stmt = $conn->prepare("
        SELECT u.id, u.first_name, u.last_name, u.email, tp.is_available, tp.verification_status
        FROM users u 
        INNER JOIN tutor_profiles tp ON u.id = tp.user_id 
        WHERE u.id = ? 
        AND u.role = 'tutor' 
        AND u.is_active = TRUE 
        AND tp.verification_status = 'approved'
    ");
    $stmt->execute([$tutor_id]);
    $tutor = $stmt->fetch();
    
    if (!$tutor) {
        echo json_encode(['success' => false, 'message' => 'Tutor not found or not available']);
        exit;
    }
    
    if (!$tutor['is_available']) {
        echo json_encode(['success' => false, 'message' => 'Tutor is currently unavailable for bookings']);
        exit;
    }
    
    // Check if tutor is available on the selected day
    $dayOfWeek = date('l', strtotime($preferred_date));
    $availability = getTutorAvailabilityForDate($tutor_id, $preferred_date);
    
    if (empty($availability)) {
        echo json_encode(['success' => false, 'message' => 'Tutor is not available on this day']);
        exit;
    }
    
    // Check if the selected time slot is available
    $isTimeAvailable = false;
    foreach ($availability as $slot) {
        if ($preferred_time >= $slot['start_time'] && $preferred_time < $slot['end_time']) {
            $isTimeAvailable = true;
            break;
        }
    }
    
    if (!$isTimeAvailable) {
        echo json_encode(['success' => false, 'message' => 'Selected time is not available']);
        exit;
    }
    
    // Check for conflicts with existing sessions
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count
        FROM sessions 
        WHERE tutor_id = ? 
        AND scheduled_date = ? 
        AND (
            (start_time <= ? AND end_time > ?) OR
            (start_time < ? AND end_time >= ?) OR
            (start_time >= ? AND end_time <= ?)
        )
        AND status IN ('confirmed', 'in_progress')
    ");
    $end_time = date('H:i:s', strtotime($preferred_time . " + {$duration_minutes} minutes"));
    $stmt->execute([
        $tutor_id, 
        $preferred_date, 
        $preferred_time, $preferred_time,
        $end_time, $end_time,
        $preferred_time, $end_time
    ]);
    $conflict_count = $stmt->fetch()['count'];
    
    if ($conflict_count > 0) {
        echo json_encode(['success' => false, 'message' => 'This time slot is already booked']);
        exit;
    }
    
    // Check for conflicts with pending requests
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count
        FROM session_requests 
        WHERE tutor_id = ? 
        AND preferred_date = ? 
        AND (
            (preferred_time <= ? AND DATE_ADD(preferred_time, INTERVAL duration_minutes MINUTE) > ?) OR
            (preferred_time < ? AND DATE_ADD(preferred_time, INTERVAL duration_minutes MINUTE) >= ?) OR
            (preferred_time >= ? AND DATE_ADD(preferred_time, INTERVAL duration_minutes MINUTE) <= ?)
        )
        AND status = 'pending'
    ");
    $stmt->execute([
        $tutor_id, 
        $preferred_date, 
        $preferred_time, $preferred_time,
        $end_time, $end_time,
        $preferred_time, $end_time
    ]);
    $pending_conflict_count = $stmt->fetch()['count'];
    
    if ($pending_conflict_count > 0) {
        echo json_encode(['success' => false, 'message' => 'This time slot has a pending request']);
        exit;
    }
    
    // Create session request
    $stmt = $conn->prepare("
        INSERT INTO session_requests (
            student_id, tutor_id, subject_id, preferred_date, preferred_time, 
            duration_minutes, message, status, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    $result = $stmt->execute([
        $student_id, $tutor_id, $subject_id, $preferred_date, $preferred_time,
        $duration_minutes, $message
    ]);
    
    if ($result) {
        $request_id = $conn->lastInsertId();
        
        // Send notification to tutor
        sendNotification(
            $tutor_id,
            'New Session Request',
            "You have a new session request from " . ($_SESSION['first_name'] ?? 'Student') . " " . ($_SESSION['last_name'] ?? '') . " for " . $preferred_date . " at " . $preferred_time,
            'info',
            $request_id,
            'session_request'
        );
        
        // Log activity
        logActivity($student_id, 'session_requested', "Session request sent to tutor ID: $tutor_id");
        
        echo json_encode([
            'success' => true, 
            'message' => 'Session request sent successfully! The tutor has been notified.',
            'request_id' => $request_id
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create session request']);
    }
    
} catch (Exception $e) {
    error_log("Error booking session: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while processing your request']);
}
?>
