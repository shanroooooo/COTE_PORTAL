<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in and is a student
if (!isLoggedIn() || !hasRole('student')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Validate and sanitize inputs
$tutor_id = (int)($_GET['tutor_id'] ?? 0);
$date = sanitizeInput($_GET['date'] ?? '');

if ($tutor_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid tutor ID']);
    exit;
}

if (empty($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['success' => false, 'message' => 'Invalid date format. Use YYYY-MM-DD']);
    exit;
}

// Validate date is in the future
$selectedDate = new DateTime($date);
$today = new DateTime();
$today->setTime(0, 0, 0);

if ($selectedDate < $today) {
    echo json_encode(['success' => false, 'message' => 'Date must be today or in the future']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Verify tutor exists and is available
    $stmt = $conn->prepare("
        SELECT u.id, u.first_name, u.last_name, u.email, tp.hourly_rate, tp.is_available
        FROM users u 
        INNER JOIN tutor_profiles tp ON u.id = tp.user_id 
        WHERE u.id = ? 
        AND u.role = 'tutor' 
        AND u.is_active = TRUE 
        AND tp.verification_status = 'approved'
        AND tp.is_available = TRUE
    ");
    $stmt->execute([$tutor_id]);
    $tutor = $stmt->fetch();
    
    if (!$tutor) {
        echo json_encode(['success' => false, 'message' => 'Tutor not found or not available for booking']);
        exit;
    }
    
    // Get the day of the week
    $dayOfWeek = date('l', strtotime($date));
    
    // Get tutor's availability for the specific date
    $availability = getTutorAvailabilityForDate($tutor_id, $date);
    
    if (empty($availability)) {
        echo json_encode([
            'success' => true,
            'tutor' => [
                'id' => $tutor['id'],
                'name' => $tutor['first_name'] . ' ' . $tutor['last_name'],
                'hourly_rate' => $tutor['hourly_rate']
            ],
            'date' => $date,
            'day_of_week' => $dayOfWeek,
            'availability' => [],
            'message' => 'No availability slots found for this date',
            'debug' => [
                'tutor_id' => $tutor_id,
                'date' => $date,
                'day_of_week' => $dayOfWeek
            ]
        ]);
        exit;
    }
    
    // Get existing sessions for the date to check conflicts
    $stmt = $conn->prepare("
        SELECT start_time, end_time, status, student_id
        FROM sessions 
        WHERE tutor_id = ? 
        AND scheduled_date = ? 
        AND status IN ('confirmed', 'in_progress')
        ORDER BY start_time
    ");
    $stmt->execute([$tutor_id, $date]);
    $existing_sessions = $stmt->fetchAll();
    
    // Get pending session requests for the date
    $stmt = $conn->prepare("
        SELECT preferred_time, duration_minutes, student_id
        FROM session_requests 
        WHERE tutor_id = ? 
        AND preferred_date = ? 
        AND status = 'pending'
        ORDER BY preferred_time
    ");
    $stmt->execute([$tutor_id, $date]);
    $pending_requests = $stmt->fetchAll();
    
    // Process availability slots with better conflict detection
    $available_slots = [];
    foreach ($availability as $slot) {
        $slot_info = [
            'id' => uniqid('slot_'),
            'start_time' => $slot['start_time'],
            'end_time' => $slot['end_time'],
            'slot_name' => $slot['slot_name'] ?: 'Available Slot',
            'notes' => $slot['notes'] ?: '',
            'is_available' => true,
            'conflicts' => [],
            'duration_minutes' => getSlotDurationMinutes($slot['start_time'], $slot['end_time'])
        ];
        
        // Check for conflicts with existing sessions
        foreach ($existing_sessions as $session) {
            if (isTimeSlotConflicting($slot['start_time'], $slot['end_time'], $session['start_time'], $session['end_time'])) {
                $slot_info['is_available'] = false;
                $slot_info['conflicts'][] = [
                    'type' => 'confirmed_session',
                    'start_time' => $session['start_time'],
                    'end_time' => $session['end_time'],
                    'status' => $session['status'],
                    'message' => 'This time slot is already booked'
                ];
            }
        }
        
        // Check for conflicts with pending requests
        foreach ($pending_requests as $request) {
            $request_end = date('H:i:s', strtotime($request['preferred_time'] . " + {$request['duration_minutes']} minutes"));
            if (isTimeSlotConflicting($slot['start_time'], $slot['end_time'], $request['preferred_time'], $request_end)) {
                $slot_info['conflicts'][] = [
                    'type' => 'pending_request',
                    'start_time' => $request['preferred_time'],
                    'end_time' => $request_end,
                    'message' => 'This time slot has a pending request'
                ];
            }
        }
        
        // Only include slots that are at least 30 minutes long
        if ($slot_info['duration_minutes'] >= 30) {
            $available_slots[] = $slot_info;
        }
    }
    
    // Sort slots by start time
    usort($available_slots, function($a, $b) {
        return strcmp($a['start_time'], $b['start_time']);
    });
    
    echo json_encode([
        'success' => true,
        'tutor' => [
            'id' => $tutor['id'],
            'name' => $tutor['first_name'] . ' ' . $tutor['last_name'],
            'hourly_rate' => $tutor['hourly_rate']
        ],
        'date' => $date,
        'availability' => $available_slots,
        'total_slots' => count($available_slots),
        'available_slots' => count(array_filter($available_slots, function($slot) { return $slot['is_available']; }))
    ]);
    
} catch (Exception $e) {
    error_log("Error getting tutor availability: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to get tutor availability. Please try again.']);
}

// Helper function to check if two time slots conflict
function isTimeSlotConflicting($start1, $end1, $start2, $end2) {
    return ($start1 < $end2 && $end1 > $start2);
}

// Helper function to calculate slot duration in minutes
function getSlotDurationMinutes($startTime, $endTime) {
    $start = new DateTime($startTime);
    $end = new DateTime($endTime);
    $diff = $start->diff($end);
    return ($diff->h * 60) + $diff->i;
}
?>
