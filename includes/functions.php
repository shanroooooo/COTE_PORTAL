<?php
// Core utility functions for the tutoring portal

// Sanitize input data
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Generate secure password hash
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Generate CSRF token
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check user role
function hasRole($role) {
    return isLoggedIn() && $_SESSION['user_role'] === $role;
}

// Redirect function
function redirect($url) {
    // Handle relative URLs
    if (!preg_match('/^https?:\/\//', $url)) {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $path = dirname($_SERVER['PHP_SELF']);
        $url = $protocol . '://' . $host . $path . '/' . ltrim($url, '/');
    }
    header("Location: $url");
    exit();
}

// Format date for display
function formatDate($date, $format = 'M d, Y') {
    if (empty($date) || $date === null) {
        return 'N/A';
    }
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return 'N/A';
    }
    return date($format, $timestamp);
}

// Format time for display
function formatTime($time, $format = 'g:i A') {
    if (empty($time) || $time === null) {
        return 'N/A';
    }
    $timestamp = strtotime($time);
    if ($timestamp === false) {
        return 'N/A';
    }
    return date($format, $timestamp);
}

// Format currency
function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

// Generate random string
function generateRandomString($length = 10) {
    return substr(str_shuffle(str_repeat($x='0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length/strlen($x)) )),1,$length);
}

// Send notification
function sendNotification($userId, $title, $message, $type = 'info', $relatedId = null, $relatedType = null) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Validate type to match database ENUM
        $validTypes = ['info', 'success', 'warning', 'danger', 'error'];
        if (!in_array($type, $validTypes)) {
            $type = 'info'; // Default to info if invalid
        }
        // Map 'error' to 'danger' for database compatibility
        if ($type === 'error') {
            $type = 'danger';
        }
        
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, related_id, related_type, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        return $stmt->execute([$userId, $title, $message, $type, $relatedId, $relatedType]);
    } catch (Exception $e) {
        error_log("Notification error: " . $e->getMessage());
        return false;
    }
}

// Get user notifications
function getUserNotifications($userId, $limit = 10) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Handle unlimited notifications (when limit is 0 or null)
        if ($limit === null || $limit === 0) {
            $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$userId]);
        } else {
            // Cast limit to int to ensure proper binding
            $limit = (int)$limit;
            $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
            $stmt->bindValue(1, $userId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
        }
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Debug: Log if we have notifications but result is empty
        if (empty($result)) {
            // Check if notifications actually exist for this user
            $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ?");
            $checkStmt->execute([$userId]);
            $checkResult = $checkStmt->fetch(PDO::FETCH_ASSOC);
            if ($checkResult['count'] > 0) {
                error_log("Warning: getUserNotifications returned empty but count is {$checkResult['count']} for user_id: $userId");
            }
        }
        
        return $result;
    } catch (Exception $e) {
        error_log("Error getting notifications for user $userId: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        return [];
    }
}

// Get unread notification count
function getUnreadNotificationCount($userId) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Use 0 instead of FALSE for better MySQL compatibility
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND (is_read = 0 OR is_read IS NULL)");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return (int)$result['count'];
    } catch (Exception $e) {
        error_log("Error getting unread count: " . $e->getMessage());
        return 0;
    }
}

// Mark notification as read
function markNotificationAsRead($notificationId, $userId) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Use 1 instead of TRUE for better MySQL compatibility
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        return $stmt->execute([$notificationId, $userId]);
    } catch (Exception $e) {
        error_log("Error marking notification as read: " . $e->getMessage());
        return false;
    }
}

// Delete notification
function deleteNotification($notificationId, $userId) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Delete notification only if it belongs to the user
        $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
        $stmt->execute([$notificationId, $userId]);
        
        // Return true if a row was deleted
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        error_log("Error deleting notification: " . $e->getMessage());
        return false;
    }
}

// Get user by ID
function getUserById($userId) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return false;
    }
}

// Get user profile by role
function getUserProfile($userId, $role) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        switch ($role) {
            case 'student':
                $stmt = $conn->prepare("
                    SELECT u.*, sp.* 
                    FROM users u 
                    LEFT JOIN student_profiles sp ON u.id = sp.user_id 
                    WHERE u.id = ?
                ");
                break;
            case 'tutor':
                $stmt = $conn->prepare("
                    SELECT u.*, tp.* 
                    FROM users u 
                    LEFT JOIN tutor_profiles tp ON u.id = tp.user_id 
                    WHERE u.id = ?
                ");
                break;
            default:
                return getUserById($userId);
        }
        
        $stmt->execute([$userId]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return false;
    }
}

// Get all subjects
function getAllSubjects($activeOnly = true) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $sql = "SELECT * FROM subjects";
        if ($activeOnly) {
            $sql .= " WHERE is_active = TRUE";
        }
        $sql .= " ORDER BY name";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Get tutor subjects
function getTutorSubjects($tutorId) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("
            SELECT s.*, ts.proficiency_level, ts.years_experience 
            FROM subjects s 
            INNER JOIN tutor_subjects ts ON s.id = ts.subject_id 
            WHERE ts.tutor_id = ? AND s.is_active = TRUE
            ORDER BY s.name
        ");
        $stmt->execute([$tutorId]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Get available tutors for subject
function getAvailableTutors($subjectId, $limit = 10) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("
            SELECT DISTINCT u.*, tp.*, 
                   AVG(s.student_rating) as avg_rating,
                   COUNT(s.id) as total_sessions
            FROM users u
            INNER JOIN tutor_profiles tp ON u.id = tp.user_id
            INNER JOIN tutor_subjects ts ON u.id = ts.tutor_id
            LEFT JOIN sessions s ON u.id = s.tutor_id AND s.status = 'completed'
            WHERE ts.subject_id = ? 
            AND u.role = 'tutor' 
            AND u.is_active = TRUE 
            AND tp.is_available = TRUE
            AND tp.verification_status = 'approved'
            GROUP BY u.id
            ORDER BY avg_rating DESC, total_sessions DESC
            LIMIT ?
        ");
        $stmt->execute([$subjectId, $limit]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Get tutor schedule with multiple time slots
function getTutorSchedule($tutorId) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("
            SELECT day_of_week, start_time, end_time, slot_name, slot_status, notes
            FROM tutor_schedule 
            WHERE tutor_id = ? AND slot_status = 'active'
            ORDER BY day_of_week, start_time
        ");
        $stmt->execute([$tutorId]);
        $schedule = $stmt->fetchAll();
        
        // Organize schedule by day
        $schedule_by_day = [];
        foreach ($schedule as $slot) {
            $schedule_by_day[$slot['day_of_week']][] = $slot;
        }
        
        return $schedule_by_day;
    } catch (Exception $e) {
        return [];
    }
}

// Get tutor availability for a specific date
function getTutorAvailabilityForDate($tutorId, $date) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Get the day of the week name
        $dayOfWeek = date('l', strtotime($date)); // Returns full day name like 'Monday'
        
        $stmt = $conn->prepare("
            SELECT start_time, end_time, slot_name, notes, slot_status
            FROM availability_slots 
            WHERE tutor_id = ? 
            AND day_of_week = ? 
            AND slot_status = 'active'
            ORDER BY start_time
        ");
        $stmt->execute([$tutorId, $dayOfWeek]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error getting tutor availability: " . $e->getMessage());
        return [];
    }
}

// Get user sessions
function getUserSessions($userId, $role, $status = null, $limit = 20) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
    
    $sql = "
        SELECT s.*, 
               u1.first_name as student_first_name, u1.last_name as student_last_name,
               u2.first_name as tutor_first_name, u2.last_name as tutor_last_name,
               sub.name as subject_name
        FROM sessions s
        INNER JOIN users u1 ON s.student_id = u1.id
        INNER JOIN users u2 ON s.tutor_id = u2.id
        INNER JOIN subjects sub ON s.subject_id = sub.id
        WHERE ";
    
    if ($role === 'student') {
        $sql .= "s.student_id = ?";
    } else {
        $sql .= "s.tutor_id = ?";
    }
    
    if ($status) {
        if (is_array($status)) {
            // Handle array of statuses
            $placeholders = str_repeat('?,', count($status) - 1) . '?';
            $sql .= " AND s.status IN ($placeholders)";
        } else {
            // Handle single status
            $sql .= " AND s.status = ?";
        }
    }
    
    $sql .= " ORDER BY s.scheduled_date DESC, s.start_time DESC LIMIT ?";
    
    $stmt = $conn->prepare($sql);
    $params = [$userId];
    if ($status) {
        if (is_array($status)) {
            $params = array_merge($params, $status);
        } else {
            $params[] = $status;
        }
    }
    $params[] = $limit;
    
    $stmt->execute($params);
    return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Get upcoming sessions for user
function getUpcomingSessions($userId, $role, $limit = 20) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
    
    $sql = "
        SELECT s.*, 
               u1.first_name as student_first_name, u1.last_name as student_last_name,
               u2.first_name as tutor_first_name, u2.last_name as tutor_last_name,
               sub.name as subject_name
        FROM sessions s
        INNER JOIN users u1 ON s.student_id = u1.id
        INNER JOIN users u2 ON s.tutor_id = u2.id
        INNER JOIN subjects sub ON s.subject_id = sub.id
        WHERE ";
    
    if ($role === 'student') {
        $sql .= "s.student_id = ?";
    } else {
        $sql .= "s.tutor_id = ?";
    }
    
    // Only future sessions with confirmed or pending status
    $sql .= " AND s.scheduled_date >= CURDATE() AND s.status IN ('confirmed', 'pending')";
    
    $sql .= " ORDER BY s.scheduled_date ASC, s.start_time ASC LIMIT ?";
    
    $stmt = $conn->prepare($sql);
    $params = [$userId, $limit];
    
    $stmt->execute($params);
    return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Calculate tutor earnings
function calculateTutorEarnings($tutorId, $startDate = null, $endDate = null) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
    
    $sql = "
        SELECT 
            COUNT(*) as total_sessions,
            SUM(s.duration_minutes) as total_minutes,
            SUM(s.duration_minutes * tp.hourly_rate / 60) as total_earnings
        FROM sessions s
        INNER JOIN tutor_profiles tp ON s.tutor_id = tp.user_id
        WHERE s.tutor_id = ? AND s.status = 'completed'
    ";
    
    $params = [$tutorId];
    
    if ($startDate) {
        $sql .= " AND s.scheduled_date >= ?";
        $params[] = $startDate;
    }
    
    if ($endDate) {
        $sql .= " AND s.scheduled_date <= ?";
        $params[] = $endDate;
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch();
    } catch (Exception $e) {
        return false;
    }
}

// Check if tutor is available on a specific day (more flexible)
function isTutorAvailableOnDay($tutorId, $date) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Get day of week name (Monday, Tuesday, etc.)
        $dayOfWeek = date('l', strtotime($date));
        
        // Check if tutor has any availability on this day
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count
            FROM availability_slots 
            WHERE tutor_id = ? 
            AND day_of_week = ?
            AND slot_status = 'active'
        ");
        $stmt->execute([$tutorId, $dayOfWeek]);
        $result = $stmt->fetch();
        
        return $result['count'] > 0;
    } catch (Exception $e) {
        error_log("Error checking tutor availability for day: " . $e->getMessage());
        return false;
    }
}

// Get tutor's available time slots for a specific day
function getTutorAvailableTimeSlots($tutorId, $date) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Get day of week name (Monday, Tuesday, etc.)
        $dayOfWeek = date('l', strtotime($date));
        
        // Get all available slots for this day
        $stmt = $conn->prepare("
            SELECT start_time, end_time, slot_name, notes
            FROM availability_slots 
            WHERE tutor_id = ? 
            AND day_of_week = ?
            AND slot_status = 'active'
            ORDER BY start_time
        ");
        $stmt->execute([$tutorId, $dayOfWeek]);
        $slots = $stmt->fetchAll();
        
        // Get existing sessions for conflict detection
        $stmt = $conn->prepare("
            SELECT start_time, end_time
            FROM sessions 
            WHERE tutor_id = ? 
            AND scheduled_date = ? 
            AND status IN ('confirmed', 'in_progress')
            ORDER BY start_time
        ");
        $stmt->execute([$tutorId, $date]);
        $existing_sessions = $stmt->fetchAll();
        
        // Get pending requests for conflict detection
        $stmt = $conn->prepare("
            SELECT preferred_time, duration_minutes
            FROM session_requests 
            WHERE tutor_id = ? 
            AND preferred_date = ? 
            AND status = 'pending'
            ORDER BY preferred_time
        ");
        $stmt->execute([$tutorId, $date]);
        $pending_requests = $stmt->fetchAll();
        
        // Process slots and remove conflicts
        $available_slots = [];
        foreach ($slots as $slot) {
            $slot_start = $slot['start_time'];
            $slot_end = $slot['end_time'];
            
            // Check for conflicts with existing sessions
            $has_conflict = false;
            foreach ($existing_sessions as $session) {
                if (isTimeSlotConflicting($slot_start, $slot_end, $session['start_time'], $session['end_time'])) {
                    $has_conflict = true;
                    break;
                }
            }
            
            // Check for conflicts with pending requests
            if (!$has_conflict) {
                foreach ($pending_requests as $request) {
                    $request_end = date('H:i:s', strtotime($request['preferred_time'] . " + {$request['duration_minutes']} minutes"));
                    if (isTimeSlotConflicting($slot_start, $slot_end, $request['preferred_time'], $request_end)) {
                        $has_conflict = true;
                        break;
                    }
                }
            }
            
            if (!$has_conflict) {
                $available_slots[] = [
                    'start_time' => $slot_start,
                    'end_time' => $slot_end,
                    'slot_name' => $slot['slot_name'],
                    'notes' => $slot['notes'],
                    'duration_minutes' => getSlotDurationMinutes($slot_start, $slot_end)
                ];
            }
        }
        
        return $available_slots;
    } catch (Exception $e) {
        error_log("Error getting tutor available time slots: " . $e->getMessage());
        return [];
    }
}

// Check if time slot is available
function isTimeSlotAvailable($tutorId, $date, $startTime, $endTime, $excludeRequestId = null) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Get day of week name (Monday, Tuesday, etc.)
        $dayOfWeek = date('l', strtotime($date));
        
        // Check if tutor has availability on this day and time
        // The requested time slot should be completely within an available slot
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count
            FROM availability_slots 
            WHERE tutor_id = ? 
            AND day_of_week = ?
            AND start_time <= ? 
            AND end_time >= ?
            AND slot_status = 'active'
        ");
        $stmt->execute([$tutorId, $dayOfWeek, $startTime, $endTime]);
        $schedule_result = $stmt->fetch();
        
        error_log("Availability Check - Schedule:");
        error_log("- Day of Week: " . $dayOfWeek);
        error_log("- Start Time: " . $startTime);
        error_log("- End Time: " . $endTime);
        error_log("- Available Slots Count: " . $schedule_result['count']);
        
        if ($schedule_result['count'] == 0) {
            error_log("Availability Check - FAILED: No availability slots found");
            return false; // Tutor not available on this day/time
        }
        
        // Check for existing sessions that would conflict
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count
            FROM sessions 
            WHERE tutor_id = ? 
            AND scheduled_date = ? 
            AND status IN ('confirmed', 'in_progress')
            AND (
                (start_time < ? AND end_time > ?) OR
                (start_time < ? AND end_time > ?) OR
                (start_time >= ? AND end_time <= ?)
            )
        ");
        
        $stmt->execute([$tutorId, $date, $endTime, $startTime, $endTime, $startTime, $startTime, $endTime]);
        $session_result = $stmt->fetch();
        
        error_log("Availability Check - Sessions:");
        error_log("- Date: " . $date);
        error_log("- Conflicting Sessions Count: " . $session_result['count']);
        
        // Only check for conflicts with confirmed sessions, not pending requests
        // Pending requests don't block availability - tutors can choose which to accept
        $isAvailable = $session_result['count'] == 0;
        error_log("Availability Check - Final Result: " . ($isAvailable ? 'AVAILABLE' : 'NOT AVAILABLE'));
        
        return $isAvailable;
    } catch (Exception $e) {
        error_log("Error checking time slot availability: " . $e->getMessage());
        return false;
    }
}

// Validate email format
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validate phone number (Philippines format)
function isValidPhone($phone) {
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    return preg_match('/^(\+63|0)?[0-9]{10}$/', $phone);
}

// Get system setting
function getSystemSetting($key, $default = null) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch();
    
    return $result ? $result['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

// Log activity
function logActivity($userId, $action, $details = null) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("
            INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        return $stmt->execute([$userId, $action, $details, $ipAddress, $userAgent]);
    } catch (Exception $e) {
        return false;
    }
}

// Generate meeting room name for Jitsi
function generateMeetingLink() {
    $prefix = preg_replace('/[^A-Za-z0-9\-]/', '', getSystemSetting('jitsi_room_prefix', 'CTU-TUTORING-'));
    
    try {
        $token = strtoupper(bin2hex(random_bytes(4)));
    } catch (Exception $e) {
        $token = strtoupper(substr(md5(uniqid('', true)), 0, 8));
    }
    
    return $prefix . $token;
}

// Format session duration
function formatDuration($minutes) {
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;
    
    if ($hours > 0) {
        return $hours . 'h ' . $mins . 'm';
    }
    return $mins . 'm';
}

// Get dashboard stats for user
function getDashboardStats($userId, $role) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        switch ($role) {
            case 'student':
                $stmt = $conn->prepare("
                    SELECT 
                        COUNT(*) as total_sessions,
                        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_sessions,
                        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_sessions,
                        COUNT(CASE WHEN scheduled_date >= CURDATE() AND status IN ('confirmed', 'pending') THEN 1 END) as upcoming_sessions
                    FROM sessions 
                    WHERE student_id = ?
                ");
                break;
            case 'tutor':
                $stmt = $conn->prepare("
                    SELECT 
                        COUNT(*) as total_sessions,
                        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_sessions,
                        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_sessions,
                        COUNT(CASE WHEN scheduled_date >= CURDATE() AND status IN ('confirmed', 'pending') THEN 1 END) as upcoming_sessions
                    FROM sessions 
                    WHERE tutor_id = ?
                ");
                break;
            case 'admin':
                $stmt = $conn->prepare("
                    SELECT 
                        (SELECT COUNT(*) FROM users WHERE role = 'student' AND is_active = TRUE) as total_students,
                        (SELECT COUNT(*) FROM users WHERE role = 'tutor' AND is_active = TRUE) as total_tutors,
                        (SELECT COUNT(*) FROM sessions WHERE status = 'completed') as completed_sessions,
                        (SELECT COUNT(*) FROM sessions WHERE scheduled_date >= CURDATE()) as upcoming_sessions
                ");
                break;
            default:
                return [];
        }
        
        $stmt->execute($role === 'admin' ? [] : [$userId]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Format time as "time ago" (e.g., "2 hours ago", "3 days ago")
 */
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) {
        return 'just now';
    } elseif ($time < 3600) {
        $minutes = floor($time / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($time < 86400) {
        $hours = floor($time / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($time < 2592000) {
        $days = floor($time / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } elseif ($time < 31536000) {
        $months = floor($time / 2592000);
        return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    } else {
        $years = floor($time / 31536000);
        return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
    }
}

// Check if tutor is available at specific time using new availability system
function isTutorAvailableAtTime($tutor_id, $date, $start_time, $end_time) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Get day of week
        $day_of_week = date('l', strtotime($date));
        
        // Check if tutor has availability enabled
        $stmt = $conn->prepare("
            SELECT is_available 
            FROM tutor_profiles 
            WHERE user_id = ?
        ");
        $stmt->execute([$tutor_id]);
        $profile = $stmt->fetch();
        
        if (!$profile || !$profile['is_available']) {
            return false;
        }
        
        // Check if there's an availability slot for this day and time
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM availability_slots 
            WHERE tutor_id = ? 
            AND day_of_week = ? 
            AND slot_status = 'active'
            AND start_time <= ? 
            AND end_time >= ?
        ");
        $stmt->execute([$tutor_id, $day_of_week, $start_time, $end_time]);
        $result = $stmt->fetch();
        
        if ($result['count'] == 0) {
            return false;
        }
        
        // Check for exceptions (unavailable times)
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM availability_exceptions 
            WHERE tutor_id = ? 
            AND exception_date = ? 
            AND exception_type = 'unavailable'
            AND start_time <= ? 
            AND end_time >= ?
        ");
        $stmt->execute([$tutor_id, $date, $start_time, $end_time]);
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            return false;
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error checking tutor availability: " . $e->getMessage());
        return false;
    }
}

// Get tutor availability slots
function getTutorAvailabilitySlots($tutor_id, $date = null) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        if ($date) {
            $day_of_week = date('l', strtotime($date));
            $stmt = $conn->prepare("
                SELECT * FROM availability_slots 
                WHERE tutor_id = ? 
                AND day_of_week = ? 
                AND slot_status = 'active'
                ORDER BY start_time
            ");
            $stmt->execute([$tutor_id, $day_of_week]);
        } else {
            $stmt = $conn->prepare("
                SELECT * FROM availability_slots 
                WHERE tutor_id = ? 
                AND slot_status = 'active'
                ORDER BY 
                    CASE day_of_week 
                        WHEN 'Monday' THEN 1 
                        WHEN 'Tuesday' THEN 2 
                        WHEN 'Wednesday' THEN 3 
                        WHEN 'Thursday' THEN 4 
                        WHEN 'Friday' THEN 5 
                        WHEN 'Saturday' THEN 6 
                        WHEN 'Sunday' THEN 7 
                    END, start_time
            ");
            $stmt->execute([$tutor_id]);
        }
        
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error getting tutor availability slots: " . $e->getMessage());
        return [];
    }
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
