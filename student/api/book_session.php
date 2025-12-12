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
    $tutor_id = (int)($_POST['tutor_id'] ?? 0);
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    $preferred_date = $_POST['preferred_date'] ?? '';
    $preferred_time = $_POST['preferred_time'] ?? '';
    $duration_minutes = (int)($_POST['duration_minutes'] ?? 60);
    $message = sanitizeInput($_POST['message'] ?? '');
    
    // Validation
    if (empty($tutor_id) || empty($title) || empty($subject_id) || empty($preferred_date) || empty($preferred_time)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        exit;
    }
    
    // Validate date (must be in the future)
    $preferred_datetime = new DateTime($preferred_date . ' ' . $preferred_time);
    $now = new DateTime();
    if ($preferred_datetime <= $now) {
        echo json_encode(['success' => false, 'message' => 'Session must be scheduled for a future date and time']);
        exit;
    }
    
    // Validate duration
    $max_duration = (int)getSystemSetting('max_session_duration', 120);
    $min_duration = (int)getSystemSetting('min_session_duration', 30);
    
    if ($duration_minutes < $min_duration || $duration_minutes > $max_duration) {
        echo json_encode(['success' => false, 'message' => "Duration must be between $min_duration and $max_duration minutes"]);
        exit;
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if tutor exists and is available
        $stmt = $conn->prepare("
            SELECT u.*, tp.* 
            FROM users u 
            INNER JOIN tutor_profiles tp ON u.id = tp.user_id 
            WHERE u.id = ? AND u.role = 'tutor' AND u.is_active = TRUE AND tp.verification_status = 'approved'
        ");
        $stmt->execute([$tutor_id]);
        $tutor = $stmt->fetch();
        
        if (!$tutor) {
            echo json_encode(['success' => false, 'message' => 'Tutor not found or not available']);
            exit;
        }
        
        // Check if tutor teaches the selected subject
        $stmt = $conn->prepare("
            SELECT s.name 
            FROM subjects s
            INNER JOIN tutor_subjects ts ON s.id = ts.subject_id 
            WHERE ts.tutor_id = ? AND ts.subject_id = ?
        ");
        $stmt->execute([$tutor_id, $subject_id]);
        $subject_info = $stmt->fetch();
        
        if (!$subject_info) {
            // Get tutor's subjects for better error message
            $stmt = $conn->prepare("
                SELECT s.name 
                FROM subjects s
                INNER JOIN tutor_subjects ts ON s.id = ts.subject_id 
                WHERE ts.tutor_id = ?
            ");
            $stmt->execute([$tutor_id]);
            $tutor_subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $subjects_list = implode(', ', $tutor_subjects);
            echo json_encode([
                'success' => false, 
                'message' => 'This tutor does not teach the selected subject. Available subjects: ' . $subjects_list
            ]);
            exit;
        }
        
        // Check if tutor is available on this day
        if (!isTutorAvailableOnDay($tutor_id, $preferred_date)) {
            $dayOfWeek = date('l', strtotime($preferred_date));
            echo json_encode([
                'success' => false, 
                'message' => "This tutor is not available on $dayOfWeek. Please choose a different day."
            ]);
            exit;
        }
        
        // Check if the specific time slot is available
        $end_time = date('H:i:s', strtotime($preferred_time . " + $duration_minutes minutes"));
        
        // Get available time slots for this day
        $available_slots = getTutorAvailableTimeSlots($tutor_id, $preferred_date);
        
        // Check if the requested time fits within any available slot
        $time_fits = false;
        foreach ($available_slots as $slot) {
            if ($preferred_time >= $slot['start_time'] && $end_time <= $slot['end_time']) {
                $time_fits = true;
                break;
            }
        }
        
        if (!$time_fits) {
            $dayOfWeek = date('l', strtotime($preferred_date));
            $available_times = [];
            foreach ($available_slots as $slot) {
                $available_times[] = date('g:i A', strtotime($slot['start_time'])) . ' - ' . date('g:i A', strtotime($slot['end_time']));
            }
            
            echo json_encode([
                'success' => false, 
                'message' => "The requested time is not available on $dayOfWeek. Available times: " . implode(', ', $available_times)
            ]);
            exit;
        }
        
        // Create session request
        $stmt = $conn->prepare("
            INSERT INTO session_requests (student_id, tutor_id, subject_id, preferred_date, preferred_time, duration_minutes, message, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([$user_id, $tutor_id, $subject_id, $preferred_date, $preferred_time, $duration_minutes, $message]);
        
        $request_id = $conn->lastInsertId();
        
        // Send notification to tutor
        sendNotification(
            $tutor_id,
            'New Session Request',
            "You have received a new session request from " . $_SESSION['user_name'] . " for " . $title . " on " . date('M d, Y', strtotime($preferred_date)) . " at " . date('g:i A', strtotime($preferred_time)),
            'info',
            $request_id,
            'session_request'
        );
        
        // Send notification to admin
        $admin_stmt = $conn->prepare("SELECT id FROM users WHERE role = 'admin' AND is_active = TRUE LIMIT 1");
        $admin_stmt->execute();
        $admin = $admin_stmt->fetch();
        
        if ($admin) {
            sendNotification(
                $admin['id'],
                'New Session Request',
                "A new session request has been submitted by " . $_SESSION['user_name'] . " to tutor " . $tutor['first_name'] . " " . $tutor['last_name'] . " for " . $title,
                'warning',
                $request_id,
                'admin_session_request'
            );
        }
        
        // Log activity
        logActivity($user_id, 'session_request_created', "Requested session with tutor ID: $tutor_id");
        
        echo json_encode([
            'success' => true, 
            'message' => 'Session request sent successfully! The tutor will review your request and respond soon.',
            'request_id' => $request_id
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
