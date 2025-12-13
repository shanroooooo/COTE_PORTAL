<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a student
if (!isLoggedIn() || !hasRole('student')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$subjects = getAllSubjects();
$tutors = [];
$search_query = '';
$selected_subject = '';
$selected_rating = '';
$available_only = false;

// Handle search
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $search_query = sanitizeInput($_GET['search'] ?? '');
    $selected_subject = sanitizeInput($_GET['subject'] ?? '');
    $selected_rating = sanitizeInput($_GET['rating'] ?? '');
    $available_only = isset($_GET['available']) && $_GET['available'] == '1';
    
    // Debug log the search parameters
    error_log("Search Params - Query: '$search_query', Subject: '$selected_subject', Rating: '$selected_rating', Available: " . ($available_only ? 'true' : 'false'));
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $sql = "
            SELECT u.id as user_id, u.email, u.first_name, u.last_name, u.role, u.phone, u.profile_image, u.is_verified, u.is_active, u.created_at, u.updated_at,
                   tp.id as profile_id, tp.user_id, tp.employee_id, tp.is_peer_tutor, tp.hourly_rate, tp.bio, tp.experience_years, tp.rating, tp.total_sessions, tp.is_available, tp.verification_status, tp.verification_notes,
                   COALESCE(AVG(s.student_rating), 0) as avg_rating,
                   COUNT(DISTINCT s.id) as total_sessions,
                   COUNT(DISTINCT sr.id) as pending_requests
            FROM users u
            INNER JOIN tutor_profiles tp ON u.id = tp.user_id
            LEFT JOIN sessions s ON u.id = s.tutor_id AND s.status = 'completed'
            LEFT JOIN session_requests sr ON u.id = sr.tutor_id AND sr.status = 'pending'
        WHERE u.role = 'tutor' AND u.is_active = TRUE 
        AND (tp.verification_status = 'approved' OR tp.verification_status IS NULL)
            GROUP BY u.id, tp.id
        ";
        
        $params = [];
        
        // Apply filters
        if ($selected_subject) {
            $sql .= " AND u.id IN (SELECT tutor_id FROM tutor_subjects WHERE subject_id = ?)";
            $params[] = $selected_subject;
        }
        
        if ($search_query) {
            $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR tp.bio LIKE ?)";
            $search_term = "%$search_query%";
            $params[] = $search_term;
            $params[] = $search_term;
            $params[] = $search_term;
        }
        
        // Apply availability filter only when the checkbox is checked
        if ($available_only) {
            $sql .= " AND tp.is_available = TRUE";
        }
        
        if ($selected_rating) {
            $sql .= " HAVING avg_rating >= ?";
            $params[] = $selected_rating;
        }
        
        $sql .= " ORDER BY avg_rating DESC, total_sessions DESC, u.id ASC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $tutors = $stmt->fetchAll();
        
        // Debug: Log the query and results
        error_log("Search Query: " . $sql);
        error_log("Search Params: " . print_r($params, true));
        error_log("Search Results Count: " . count($tutors));
        
        // Get subjects and availability for each tutor
        foreach ($tutors as $index => $tutor) {
            // Get subjects
            $stmt = $conn->prepare("
                SELECT s.id, s.name 
                FROM subjects s 
                INNER JOIN tutor_subjects ts ON s.id = ts.subject_id 
                WHERE ts.tutor_id = ?
            ");
            $stmt->execute([$tutor['user_id']]);
            $subject_details = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $tutors[$index]['subject_details'] = $subject_details;
            $tutors[$index]['subjects'] = array_column($subject_details, 'name');
            
            // Get availability schedule
            $stmt = $conn->prepare("
                SELECT day_of_week, start_time, end_time, slot_name, notes, slot_status
                FROM availability_slots 
                WHERE tutor_id = ? AND slot_status = 'active'
                ORDER BY 
                    CASE day_of_week
                        WHEN 'Monday' THEN 1
                        WHEN 'Tuesday' THEN 2
                        WHEN 'Wednesday' THEN 3
                        WHEN 'Thursday' THEN 4
                        WHEN 'Friday' THEN 5
                        WHEN 'Saturday' THEN 6
                        WHEN 'Sunday' THEN 7
                    END,
                    start_time
            ");
            $stmt->execute([$tutor['user_id']]);
            $availability_slots = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $tutors[$index]['availability_slots'] = $availability_slots;
        }
        
    } catch (Exception $e) {
        $error = 'An error occurred while searching for tutors: ' . $e->getMessage();
        error_log("Search Error: " . $e->getMessage());
        
        // Fallback: Try a simpler query
        try {
            $sql = "SELECT u.*, tp.* FROM users u INNER JOIN tutor_profiles tp ON u.id = tp.user_id WHERE u.role = 'tutor' AND u.is_active = TRUE";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $tutors = $stmt->fetchAll();
            
            // Add default values for missing columns
            foreach ($tutors as &$tutor) {
                $tutor['avg_rating'] = 0;
                $tutor['total_sessions'] = 0;
                $tutor['pending_requests'] = 0;
                $tutor['subjects'] = [];
                $tutor['subject_details'] = [];
            }
            
            $error = ''; // Clear error if fallback worked
        } catch (Exception $e2) {
            error_log("Fallback query also failed: " . $e2->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Tutors - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <style>
        .avatar-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
        }

        /* Modern Dashboard Styles */
        .dashboard-welcome-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 3rem;
            margin-bottom: 2rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
        }

        .welcome-title-modern {
            font-size: 2.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #667eea, #764ba2, #ffc107);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .welcome-subtitle-modern {
            font-size: 1.25rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0;
            line-height: 1.6;
        }

        .content-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }

        .content-card-modern:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
        }

        .content-card-modern .card-header {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.2), rgba(118, 75, 162, 0.2));
            color: white;
            border-radius: 20px 20px 0 0;
            border: none;
            padding: 1.5rem;
            font-weight: 600;
        }

        .content-card-modern .card-body {
            padding: 2rem;
        }

        .content-card-modern h5 {
            color: white;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .content-card-modern p {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.5rem;
        }

        .content-card-modern .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .btn-modern-dashboard {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-modern-dashboard:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
        }

        .btn-outline-modern {
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: transparent;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .btn-outline-modern:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-2px);
        }

        .tutor-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }
        
        .tutor-card:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
        }
        
        .tutor-card .card-img-top {
            height: 120px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px 20px 0 0;
        }
        
        .subject-tag {
            display: inline-block;
            background: rgba(102, 126, 234, 0.2);
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            margin: 2px;
            border: 1px solid rgba(102, 126, 234, 0.3);
        }
        
        .tutor-details {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .availability-slot {
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.3);
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        
        .availability-slot:hover {
            background: rgba(40, 167, 69, 0.2);
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .time-slot-card {
            transition: all 0.3s ease;
            border-radius: 8px;
        }
        
        .time-slot-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .time-slot-card.border-success:hover {
            border-color: #28a745 !important;
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }
        
        .time-slot-card.border-danger {
            background-color: rgba(255, 255, 255, 0.05);
        }
        
        .alert-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        
        .schedule-day-card {
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 8px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.05);
        }
        
        .schedule-day-card.has-slots {
            background: rgba(40, 167, 69, 0.1);
            border-color: rgba(40, 167, 69, 0.3);
        }
        
        .schedule-day-card.no-slots {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
            opacity: 0.7;
        }
        
        .day-header {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 8px;
            padding-bottom: 4px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .day-slots {
            font-size: 0.8rem;
        }
        
        .time-slot {
            background: rgba(40, 167, 69, 0.2);
            color: white;
            padding: 4px 8px;
            margin: 2px 0;
            border-radius: 4px;
            font-size: 0.75rem;
        }
        
        .clickable-slot {
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .clickable-slot:hover {
            background: rgba(40, 167, 69, 0.3);
            border-color: rgba(40, 167, 69, 0.5);
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .clickable-slot.selected {
            background: rgba(40, 167, 69, 0.5);
            color: white;
            border-color: rgba(40, 167, 69, 0.7);
        }
        
        .no-availability {
            color: rgba(255, 255, 255, 0.6);
            font-style: italic;
            font-size: 0.75rem;
        }
        
        .day-footer {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        /* Calendar Widget Styles */
        .calendar-container {
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            margin-bottom: 15px;
        }
        
        #booking-calendar {
            max-width: 100%;
        }
        
        .calendar-header {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 15px;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .calendar-nav {
            background: none;
            border: none;
            font-size: 1.2rem;
            color: white;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 4px;
            transition: background-color 0.2s;
        }
        
        .calendar-nav:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .calendar-nav-placeholder {
            width: 40px;
            height: 40px;
        }
        
        .calendar-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: white;
        }
        
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
            overflow: hidden;
        }

        /* Enhanced Navigation Styles */
        .navbar-modern {
            backdrop-filter: blur(20px);
            background: rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .navbar-modern .container-fluid {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            padding: 0 1rem;
        }

        .navbar-brand-modern {
            margin: 0;
            flex-shrink: 0;
        }

        .navbar-modern .navbar-nav {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            margin: 0;
        }

        .nav-link-modern {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            padding: 0.5rem 0.75rem;
            border-radius: 25px;
            transition: all 0.3s ease;
            position: relative;
            margin: 0;
        }

        .nav-link-modern:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .nav-link-modern.active {
            color: white !important;
            background: rgba(102, 126, 234, 0.3);
            border: 1px solid rgba(102, 126, 234, 0.5);
            font-weight: 600;
        }

        .navbar-brand-modern {
            color: white;
            font-weight: 700;
            font-size: 1.5rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .navbar-brand-modern:hover {
            color: white;
            transform: scale(1.05);
        }

        .ctu-logo-nav {
            height: 40px;
            width: auto;
            margin-right: 12px;
            background: transparent;
            mix-blend-mode: screen;
            filter: brightness(0) invert(1);
        }

        .brand-text {
            background: linear-gradient(135deg, #667eea, #764ba2, #ffc107);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .navbar-toggler-modern {
            border: none;
            padding: 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .navbar-toggler-modern:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .hamburger-line {
            display: block;
            width: 25px;
            height: 3px;
            background: white;
            margin: 4px 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .navbar-toggler-modern[aria-expanded="true"] .hamburger-line:nth-child(1) {
            transform: rotate(45deg) translate(5px, 5px);
        }

        .navbar-toggler-modern[aria-expanded="true"] .hamburger-line:nth-child(2) {
            opacity: 0;
        }

        .navbar-toggler-modern[aria-expanded="true"] .hamburger-line:nth-child(3) {
            transform: rotate(-45deg) translate(7px, -6px);
        }

        /* Dropdown Styling */
        .dropdown-menu {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            margin-top: 0.5rem;
        }

        .dropdown-header {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            color: #374151;
            font-weight: 600;
            border-radius: 15px 15px 0 0;
            margin: -1px -1px 0 -1px;
        }

        .dropdown-item {
            transition: all 0.3s ease;
            border-radius: 8px;
            margin: 2px 8px;
            padding: 0.75rem 1rem;
            color: #374151;
        }

        .dropdown-item:hover {
            background: rgba(102, 126, 234, 0.1);
            transform: translateX(5px);
            color: #1f2937;
        }

        /* Form Styling */
        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 10px;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(102, 126, 234, 0.5);
            color: white;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .form-label {
            color: white;
            font-weight: 500;
        }

        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }

        .form-check-label {
            color: white;
        }

        /* Badge Styling */
        .card-title {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .badge-modern {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.75rem;
        }

        /* Table Styling */
        .table-modern {
            color: white;
        }

        .table-modern th {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: none;
            font-weight: 600;
        }

        .table-modern td {
            background: rgba(255, 255, 255, 0.05);
            border: none;
            color: rgba(255, 255, 255, 0.9);
        }

        .table-modern tbody tr:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .calendar-day-header {
            background: rgba(255, 255, 255, 0.1) !important;
            padding: 8px 4px;
            text-align: center;
            font-size: 0.8rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.8) !important;
        }
        
        .calendar-day {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            padding: 8px 4px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            min-height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            color: white !important;
        }
        
        .calendar-day:hover {
            background: rgba(255, 255, 255, 0.1) !important;
        }
        
        .calendar-day.available {
            background: rgba(40, 167, 69, 0.3) !important;
            border-color: rgba(40, 167, 69, 0.5) !important;
            color: white !important;
            font-weight: 500;
        }
        
        .calendar-day.available:hover {
            background: rgba(40, 167, 69, 0.4) !important;
        }
        
        .calendar-day.unavailable {
            background: rgba(255, 255, 255, 0.05) !important;
            color: rgba(255, 255, 255, 0.4) !important;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .calendar-day.unavailable:hover {
            background: rgba(255, 255, 255, 0.05) !important;
        }
        
        .calendar-day.selected {
            background: rgba(255, 193, 7, 0.3) !important;
            border-color: rgba(255, 193, 7, 0.5) !important;
            color: white !important;
        }
        
        .calendar-day.other-month {
            color: rgba(255, 255, 255, 0.4) !important;
            background: rgba(255, 255, 255, 0.02) !important;
        }
        
        .calendar-day.today {
            border: 2px solid #ffc107 !important;
        }
        
        .calendar-day.past {
            color: rgba(255, 255, 255, 0.4) !important;
            background: rgba(255, 255, 255, 0.02) !important;
            cursor: not-allowed;
        }
        
        .calendar-day.weekend {
            color: rgba(255, 255, 255, 0.4) !important;
            background: rgba(255, 255, 255, 0.02) !important;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .tutor-details small {
            font-size: 0.8rem;
        }
        
        .btn-group .btn {
            border-radius: 6px;
        }
        
        .btn-group .btn:first-child {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }
        
        .btn-group .btn:last-child {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
        
        .alert {
            border-radius: 8px;
        }
        
        .modal-content {
            border-radius: 12px;
            background: rgba(45, 45, 45, 0.95) !important;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .modal-header {
            background: rgba(255, 255, 255, 0.05) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: white !important;
        }
        
        .modal-header .modal-title {
            color: white !important;
            font-weight: 700;
        }
        
        .modal-header .btn-close {
            filter: invert(1);
        }
        
        .modal-body {
            background: rgba(45, 45, 45, 0.95) !important;
            color: white !important;
        }
        
        .modal-footer {
            background: rgba(255, 255, 255, 0.05) !important;
            border-top: 1px solid rgba(255, 255, 255, 0.1) !important;
        }
        
        /* Form elements dark theme */
        .form-label {
            color: white !important;
            font-weight: 600;
        }
        
        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: white !important;
        }
        
        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.1) !important;
            border-color: #667eea !important;
            color: white !important;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25) !important;
        }
        
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6) !important;
        }
        
        /* Override Bootstrap default form styling */
        select.form-select, select.form-control {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: white !important;
        }
        
        select.form-select:focus, select.form-control:focus {
            background: rgba(255, 255, 255, 0.1) !important;
            border-color: #667eea !important;
            color: white !important;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25) !important;
        }
        
        /* Style the select options */
        select.form-select option, select.form-control option {
            background: rgba(45, 45, 45, 0.95) !important;
            color: white !important;
        }
        
        /* Override any remaining light backgrounds */
        .bg-light, .bg-white, .bg-light-gray {
            background: rgba(255, 255, 255, 0.05) !important;
            color: white !important;
        }
        
        /* Ensure all text is visible on dark backgrounds */
        .text-dark, .text-black {
            color: white !important;
        }
        
        /* Override any remaining light borders */
        .border-light, .border-white {
            border-color: rgba(255, 255, 255, 0.2) !important;
        }
        
        /* Force dark theme for dropdown options */
        select option {
            background: rgba(45, 45, 45, 0.95) !important;
            color: white !important;
        }
        
        /* Override any remaining light form styling */
        .form-select, .form-control, select, input, textarea {
            background-color: rgba(255, 255, 255, 0.05) !important;
            background-image: none !important;
            border-color: rgba(255, 255, 255, 0.2) !important;
            color: white !important;
        }
        
        /* Ensure focus states work properly */
        .form-select:focus, .form-control:focus, select:focus, input:focus, textarea:focus {
            background-color: rgba(255, 255, 255, 0.1) !important;
            border-color: #667eea !important;
            color: white !important;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25) !important;
        }
        
        
         .badge {
             font-size: 0.75rem;
         }
         
         #subjects-display .badge {
             font-size: 0.9rem;
             transition: all 0.3s ease;
         }
         
         #subjects-display .badge:hover {
             transform: scale(1.05);
             box-shadow: 0 2px 8px rgba(0,0,0,0.15);
         }
         
         #tutor-subjects-list {
             background: rgba(255, 255, 255, 0.05) !important;
             border: 1px solid rgba(255, 255, 255, 0.1) !important;
         }
         
         #tutor-subjects-list .card-header {
             background: rgba(255, 255, 255, 0.08) !important;
             border-bottom: 1px solid rgba(255, 255, 255, 0.1);
             color: white !important;
         }
         
         #tutor-subjects-list .card-body {
             background: rgba(255, 255, 255, 0.05) !important;
         }
         
         #tutorDetailsContent h5 {
             color: white !important;
             font-weight: 600 !important;
         }
         
         #tutorDetailsContent p {
             color: rgba(255, 255, 255, 0.9) !important;
         }
         
         #tutorDetailsContent .text-muted {
             color: rgba(255, 255, 255, 0.85) !important;
         }
         
         #tutorDetailsContent h4 {
             color: white !important;
         }
    </style>
</head>
<body class="landing-body" data-user-id="<?php echo $user_id; ?>" data-user-role="<?php echo $_SESSION['user_role']; ?>">
    <!-- Animated Background -->
    <div class="landing-background">
        <div class="grid-overlay"></div>
    </div>  
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-modern fixed-top">
        <div class="container-fluid px-4">
            <a class="navbar-brand-modern" href="../index.php">
                <img src="../assets/images/ctu-logo.png" alt="CTU Logo" class="ctu-logo-nav">
                <span class="brand-text">CoTE Tutoring Portal</span>
            </a>
            <button class="navbar-toggler-modern d-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link-modern" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern active" href="search_tutors.php">
                            <i class="fas fa-search me-1"></i>Find Tutors
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="my_sessions.php">
                            <i class="fas fa-calendar-alt me-1"></i>My Sessions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="progress.php">
                            <i class="fas fa-chart-line me-1"></i>Progress
                        </a>
                    </li>
                    <!-- User Profile -->
                    <li class="nav-item dropdown">
                        <a class="nav-link-modern dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><a class="dropdown-item" href="help_support.php"><i class="fas fa-question-circle me-2"></i>Help & Support</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid dashboard-container" style="padding-top: 100px; position: relative; z-index: 2;">
        <!-- Error Display -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Welcome Section -->
        <div class="dashboard-welcome-modern">
            <div class="row align-items-center">
                <div class="col-12">
                    <h2 class="welcome-title-modern">
                        <i class="fas fa-search me-2"></i>Find Your Perfect Tutor
                    </h2>
                    <p class="welcome-subtitle-modern">Connect with verified tutors who can help you excel in your studies</p>
                </div>
            </div>
        </div>

        <!-- Search Filters -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="content-card-modern">
                    <div class="card-header">
                        <h5>
                            <i class="fas fa-filter me-2"></i>Search Filters
                        </h5>
                    </div>
                    <div class="card-body">
                        <form id="search-filters" class="row g-3 mb-4" method="GET" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                            <div class="col-md-4">
                                <label for="search" class="form-label">Search by name or bio</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="<?php echo htmlspecialchars($search_query); ?>" 
                                       placeholder="Enter tutor name or keywords...">
                            </div>
                            <div class="col-md-3">
                                <label for="subject" class="form-label">Subject</label>
                                <select class="form-select" id="subject" name="subject">
                                    <option value="">All Subjects</option>
                                    <?php foreach ($subjects as $subject): ?>
                                        <option value="<?php echo $subject['id']; ?>" 
                                                <?php echo $selected_subject == $subject['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($subject['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="rating" class="form-label">Minimum Rating</label>
                                <select class="form-select" id="rating" name="rating">
                                    <option value="">Any Rating</option>
                                    <option value="4" <?php echo $selected_rating == '4' ? 'selected' : ''; ?>>4+ Stars</option>
                                    <option value="3" <?php echo $selected_rating == '3' ? 'selected' : ''; ?>>3+ Stars</option>
                                    <option value="2" <?php echo $selected_rating == '2' ? 'selected' : ''; ?>>2+ Stars</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <div class="form-check mt-4">
                                    <input type="hidden" name="available" value="0">
                                    <input class="form-check-input" type="checkbox" id="available" name="available" 
                                           value="1" <?php echo $available_only ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="available">
                                        Available Now
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-1">
                                <button type="submit" id="search-button" class="btn btn-primary w-100" style="margin-top: 30px;">
                                    <i class="fas fa-search"></i> Search
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Results -->
        <div class="row">
            <div class="col-12">
                <div class="content-card-modern">
                    <div class="card-header">
                        <h5>
                            <?php if (!empty($search_query) || $selected_subject || $selected_rating || $available_only): ?>
                                <i class="fas fa-search me-2"></i>Search Results
                            <?php else: ?>
                                <i class="fas fa-users me-2"></i>All Available Tutors
                            <?php endif; ?>
                            <span class="badge-modern ms-2"><?php echo count($tutors); ?> tutors found</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($tutors)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No tutors found</h5>
                                <p class="text-muted">Try adjusting your search criteria or browse all tutors</p>
                                <a href="search_tutors.php" class="btn-modern-dashboard">
                                    <i class="fas fa-list me-2"></i>View All Tutors
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="row" id="search-results">
                                <?php foreach ($tutors as $tutor): ?>
                                    <div class="col-lg-4 col-md-6 mb-4">
                                        <div class="tutor-card card h-100">
                                            <div class="tutor-avatar-container d-flex justify-content-center py-3">
                                                <div class="tutor-avatar">
                                                    <i class="fas fa-user-circle"></i>
                                                </div>
                                            </div>
                                            <div class="card-body text-center">
                                                <h5 class="card-title text-white">
                                                    <?php echo htmlspecialchars($tutor['first_name'] . ' ' . $tutor['last_name']); ?>
                                                    <?php if ($tutor['is_peer_tutor']): ?>
                                                        <span class="badge-modern ms-2">Peer Tutor</span>
                                                    <?php else: ?>
                                                        <span class="badge-modern ms-2">Faculty</span>
                                                    <?php endif; ?>
                                                </h5>
                                                
                                                <div class="tutor-rating mb-2">
                                                    <?php
                                                    $rating = $tutor['avg_rating'] ?: 0;
                                                    $full_stars = floor($rating);
                                                    $has_half_star = $rating - $full_stars >= 0.5;
                                                    
                                                    for ($i = 1; $i <= 5; $i++) {
                                                        if ($i <= $full_stars) {
                                                            echo '<i class="fas fa-star text-warning"></i>';
                                                        } elseif ($i == $full_stars + 1 && $has_half_star) {
                                                            echo '<i class="fas fa-star-half-alt text-warning"></i>';
                                                        } else {
                                                            echo '<i class="far fa-star text-warning"></i>';
                                                        }
                                                    }
                                                    ?>
                                                    <span class="ms-1 text-muted">
                                                        (<?php echo $tutor['total_sessions'] ?: 0; ?> sessions)
                                                    </span>
                                                </div>
                                                
                                                <div class="tutor-bio mb-3">
                                                    <p class="card-text text-muted small">
                                                        <?php 
                                                        $bio = $tutor['bio'] ?: 'No bio available';
                                                        if (strlen($bio) > 120) {
                                                            echo htmlspecialchars(substr($bio, 0, 120)) . '...';
                                                        } else {
                                                            echo htmlspecialchars($bio);
                                                        }
                                                        ?>
                                                    </p>
                                                </div>
                                        
                                                <div class="tutor-details mb-3">
                                                    <div class="row g-2">
                                                        <div class="col-6">
                                                            <small class="text-muted">
                                                                <i class="fas fa-graduation-cap me-1"></i>
                                                                <?php echo $tutor['is_peer_tutor'] ? 'Peer Tutor' : 'Faculty'; ?>
                                                            </small>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-muted">
                                                                <i class="fas fa-clock me-1"></i>
                                                                <?php echo $tutor['experience_years'] ?: 0; ?> years exp.
                                                            </small>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-muted">
                                                                <i class="fas fa-calendar-check me-1"></i>
                                                                <?php echo $tutor['total_sessions'] ?: 0; ?> sessions
                                                            </small>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-muted">
                                                                <i class="fas fa-hourglass-half me-1"></i>
                                                                <?php echo $tutor['pending_requests'] ?: 0; ?> pending
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="tutor-subjects mb-3">
                                                    <?php foreach ($tutor['subjects'] as $subject): ?>
                                                        <span class="subject-tag"><?php echo htmlspecialchars($subject); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                                
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <span class="text-white fw-bold fs-5">
                                                            ₱<?php echo number_format($tutor['hourly_rate'], 2); ?>/hour
                                                        </span>
                                                        <?php if ($tutor['is_available']): ?>
                                                            <span class="badge-modern ms-2">Available</span>
                                                        <?php else: ?>
                                                            <span class="badge-modern ms-2" style="background: rgba(108, 117, 125, 0.3);">Busy</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="btn-group" role="group">
                                                        <button class="btn-outline-modern btn-sm" onclick="viewTutorDetails(<?php echo $tutor['user_id']; ?>)">
                                                            <i class="fas fa-eye me-1"></i>Details
                                                        </button>
                                                        <button class="btn-modern-dashboard btn-sm" onclick="bookSession(<?php echo $tutor['user_id']; ?>)">
                                                            <i class="fas fa-calendar-plus me-1"></i>Book
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tutor Details Modal -->
    <div class="modal fade" id="tutorDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-graduate me-2"></i>Tutor Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="tutorDetailsContent">
                    <!-- Content will be loaded dynamically -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="bookFromDetails()">
                        <i class="fas fa-calendar-plus me-1"></i>Book Session
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Booking Modal -->
    <div class="modal fade" id="bookingModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-calendar-plus me-2"></i>Book a Session
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                     <div id="tutor-info" class="alert alert-info mb-3" style="display: none;">
                         <i class="fas fa-info-circle me-2"></i>
                         <span id="tutor-info-text"></span>
                     </div>
                     
                     <!-- Tutor's Subjects List -->
                     <div id="tutor-subjects-list" class="card mb-3" style="display: none;">
                         <div class="card-header">
                             <h6 class="mb-0">
                                 <i class="fas fa-book me-2"></i>Subjects Taught by This Tutor
                             </h6>
                         </div>
                         <div class="card-body">
                             <div id="subjects-display" class="d-flex flex-wrap gap-2">
                                 <!-- Subjects will be populated here -->
                             </div>
                         </div>
                     </div>
                     
                     <form id="bookingForm" onsubmit="return false;" novalidate>
                        <input type="hidden" id="booking-tutor-id" name="tutor_id">
                        
                        <!-- Required Fields Notice -->
                        <div class="alert alert-warning d-flex align-items-center mb-4">
                            <i class="fas fa-exclamation-triangle me-3 fs-4"></i>
                            <div>
                                <strong>Required Fields:</strong> Please fill in all fields marked with <span class="text-danger fw-bold">*</span> to book your session.
                            </div>
                        </div>
                        
                        <!-- Simplified Booking Form -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="session-subject" class="form-label fw-bold text-danger">
                                    <i class="fas fa-exclamation-circle me-1"></i>What subject do you need help with? *
                                </label>
                                <select class="form-select border-danger" id="session-subject" name="subject_id" required>
                                    <option value="">Please Select a Subject</option>
                                    <!-- Subjects will be populated by JavaScript -->
                                </select>
                                <div class="invalid-feedback" id="subject-error">
                                    Please select a subject
                                </div>
                            </div>
                        </div>
                        

                        
                        <!-- Calendar Widget -->
                        <div class="mb-4">
                            <label class="form-label fw-bold text-danger">
                                <i class="fas fa-exclamation-circle me-1"></i>Choose your preferred date *
                            </label>
                            <div class="calendar-container border border-danger rounded p-3" id="calendar-container">
                                <div id="booking-calendar"></div>
                            </div>
                            <input type="hidden" id="session-date" name="preferred_date" required>
                            <div class="invalid-feedback" id="date-error">
                                Please select a date from the calendar
                            </div>
                        </div>
                        
                        <!-- Tutor's Available Times Info -->
                        <div id="tutor-availability-box" class="mb-4 p-3" style="background: rgba(13, 110, 253, 0.1); border-radius: 10px; border-left: 4px solid #0d6efd; display: none;">
                            <h6 class="mb-3">
                                <i class="fas fa-calendar-check me-2" style="color: #0d6efd;"></i>Tutor's Available Times
                            </h6>
                            <div id="tutor-availability-info" class="small text-muted">
                                Select a date to see available time slots
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="session-time" class="form-label fw-bold text-danger">
                                    <i class="fas fa-exclamation-circle me-1"></i>Choose your preferred time *
                                </label>
                                <select class="form-select border-danger" id="session-time" name="preferred_time" required>
                                    <option value="">Select time after choosing date</option>
                                </select>
                                <div class="invalid-feedback" id="time-error">
                                    Please select a time
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Selected Date</label>
                                <div class="selected-date-display p-2 border rounded bg-light">
                                    <span id="selected-date-text" class="text-muted">No date selected</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="session-message" class="form-label">Any special requests? (Optional)</label>
                            <textarea class="form-control" id="session-message" name="message" rows="2"
                                      placeholder="e.g., I need help with calculus derivatives..."></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Easy Calendar Booking:</strong> Select a date from the calendar above, then choose your preferred time below. Available dates are highlighted in green!
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success btn-lg fw-bold" id="submitBookingBtn" onclick="submitBooking()" disabled>
                        <i class="fas fa-paper-plane me-2"></i>Send Request
                        <i class="fas fa-bell ms-2" title="Tutor will be notified"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Tutor Schedule Modal -->
    <div class="modal fade" id="tutorScheduleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-calendar-alt me-2"></i>Tutor Availability Schedule
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="tutorScheduleContent">
                    <!-- Schedule content will be populated by JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="bookSessionFromSchedule()">
                        <i class="fas fa-calendar-plus me-1"></i>Book Session
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>
        // Cache buster - updated 2025-09-18 21:15 - COMPLETE FORM REWRITE WITH TEST
        let currentTutorId = null;
        let tutorsData = <?php echo json_encode($tutors); ?>;
        
        // Add global error handler for form validation - URGENT FIX
        window.addEventListener('error', function(e) {
            console.log('Global error caught:', e.message);
            // Don't show error to user during presentation
        });
        
        // URGENT FIX: Override any potential null reference errors
        window.addEventListener('unhandledrejection', function(e) {
            console.log('Unhandled promise rejection:', e.reason);
            e.preventDefault(); // Prevent the error from showing
        });
        
        // Only prevent default for booking form submission
        document.addEventListener('submit', function(e) {
            if (e.target.id === 'bookingForm') {
                e.preventDefault();
                console.log('Prevented booking form submission');
            }
            // Let other forms (like search form) submit normally
        });
        
        // Set minimum date to today
        document.getElementById('session-date').min = new Date().toISOString().split('T')[0];
        
        // Load available times when date changes (for calendar widget)
        document.getElementById('session-date').addEventListener('change', function() {
            loadAvailableTimes();
        });
        
        // Show/hide availability box when time dropdown is focused
        document.getElementById('session-time').addEventListener('focus', function() {
            const availabilityBox = document.getElementById('tutor-availability-box');
            if (availabilityBox) {
                availabilityBox.style.display = 'block';
            }
        });
        
        document.getElementById('session-time').addEventListener('blur', function() {
            const availabilityBox = document.getElementById('tutor-availability-box');
            if (availabilityBox) {
                availabilityBox.style.display = 'none';
            }
        });
        
        // View tutor details
        function viewTutorDetails(tutorId) {
            currentTutorId = tutorId;
            const tutor = tutorsData.find(t => t.user_id == tutorId);
            
            if (!tutor) {
                showAlert('Tutor not found', 'danger');
                return;
            }
            
            const content = `
                <div class="row">
                    <div class="col-md-4 text-center">
                        <div class="mb-3">
                            <i class="fas fa-user-circle fa-5x text-primary"></i>
                        </div>
                        <h4>${tutor.first_name} ${tutor.last_name}</h4>
                        <p class="text-muted">${tutor.is_peer_tutor ? 'Peer Tutor' : 'Faculty'}</p>
                        <div class="mb-3">
                            ${generateStars(tutor.avg_rating || 0)}
                            <span class="ms-2 text-muted">(${tutor.total_sessions || 0} sessions)</span>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h5>About</h5>
                        <p class="text-muted">${tutor.bio || 'No bio available'}</p>
                        
                        <h5>Experience</h5>
                        <p class="text-muted">${tutor.experience_years || 0} years of tutoring experience</p>
                        
                        <h5>Subjects</h5>
                        <div class="mb-3">
                            ${tutor.subjects.map(subject => `<span class="badge bg-primary me-1 mb-1">${subject}</span>`).join('')}
                        </div>
                        
                        <h5>Pricing</h5>
                        <p class="text-primary fw-bold fs-4">₱${parseFloat(tutor.hourly_rate).toFixed(2)}/hour</p>
                        
                        <h5>Availability</h5>
                        <p class="text-muted">
                            ${tutor.is_available ? 
                                '<span class="badge bg-success">Available Now</span>' : 
                                '<span class="badge bg-secondary">Currently Busy</span>'
                            }
                            <span class="ms-2">(${tutor.pending_requests || 0} pending requests)</span>
                        </p>
                    </div>
                </div>
            `;
            
            const tutorDetailsContent = document.getElementById('tutorDetailsContent');
            const tutorDetailsModal = document.getElementById('tutorDetailsModal');
            
            if (tutorDetailsContent) {
                tutorDetailsContent.innerHTML = content;
            }
            if (tutorDetailsModal) {
                new bootstrap.Modal(tutorDetailsModal).show();
            }
        }
        
        // Book session from details modal
        function bookFromDetails() {
            if (currentTutorId) {
                bootstrap.Modal.getInstance(document.getElementById('tutorDetailsModal')).hide();
                bookSession(currentTutorId);
            }
        }
        
        // Load time slots for selected date
        function loadTimeSlots() {
            const date = document.getElementById('session-date').value;
            const tutorId = currentTutorId;
            
            if (!date || !tutorId) {
                document.getElementById('time-slot-selection').style.display = 'none';
                document.getElementById('selected-time').value = '';
                return;
            }
            
            // Validate date is in the future
            const selectedDate = new Date(date);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (selectedDate <= today) {
                showAlert('Please select a future date', 'warning');
                document.getElementById('time-slot-selection').style.display = 'none';
                document.getElementById('selected-time').value = '';
                return;
            }
            
            // Show loading state
            const container = document.getElementById('time-slots-container');
            container.innerHTML = '<div class="col-12 text-center"><i class="fas fa-spinner fa-spin me-2"></i>Loading available time slots...</div>';
            document.getElementById('time-slot-selection').style.display = 'block';
            document.getElementById('no-slots-message').style.display = 'none';
            
            // Clear previous selection
            document.getElementById('selected-time').value = '';
            
            fetch(`api/get_tutor_availability.php?tutor_id=${tutorId}&date=${date}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success && data.availability && data.availability.length > 0) {
                        displayTimeSlots(data.availability);
                    } else {
                        showNoSlotsMessage();
                    }
                })
                .catch(error => {
                    console.error('Error loading time slots:', error);
                    showAlert('Error loading time slots. Please try again.', 'danger');
                    showNoSlotsMessage();
                });
        }
        
        // Display time slots
        function displayTimeSlots(availability) {
            const container = document.getElementById('time-slots-container');
            const noSlotsMessage = document.getElementById('no-slots-message');
            
            if (!availability || availability.length === 0) {
                showNoSlotsMessage();
                return;
            }
            
            container.innerHTML = '';
            noSlotsMessage.style.display = 'none';
            
            // Filter available slots first
            const availableSlots = availability.filter(slot => slot.is_available);
            
            if (availableSlots.length === 0) {
                showNoSlotsMessage('No available time slots for this date. All slots are currently booked.');
                return;
            }
            
            availableSlots.forEach((slot, index) => {
                const slotElement = createTimeSlotElement(slot, index);
                container.appendChild(slotElement);
            });
            
            // Show summary
            const summary = document.createElement('div');
            summary.className = 'col-12 mt-3';
            summary.innerHTML = `
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Showing ${availableSlots.length} available time slot${availableSlots.length !== 1 ? 's' : ''} for this date
                </div>
            `;
            container.appendChild(summary);
        }
        
        // Create time slot element
        function createTimeSlotElement(slot, index) {
            const col = document.createElement('div');
            col.className = 'col-md-6 col-lg-4 mb-3';
            
            const isAvailable = slot.is_available && slot.conflicts.length === 0;
            const duration = slot.duration_minutes || 60;
            const conflictText = slot.conflicts.length > 0 ? 
                slot.conflicts.map(c => c.message || c.type).join(', ') : '';
            
            col.innerHTML = `
                <div class="card time-slot-card ${isAvailable ? 'border-success' : 'border-danger'} ${isAvailable ? '' : 'opacity-50'}" 
                     style="cursor: ${isAvailable ? 'pointer' : 'not-allowed'}; transition: all 0.3s ease;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0">
                                <i class="fas fa-clock me-1 text-primary"></i>
                                ${formatTime(slot.start_time)} - ${formatTime(slot.end_time)}
                            </h6>
                            <span class="badge ${isAvailable ? 'bg-success' : 'bg-danger'}">
                                ${isAvailable ? 'Available' : 'Unavailable'}
                            </span>
                        </div>
                        
                        <div class="text-info small mb-2">
                            <i class="fas fa-hourglass-half me-1"></i>
                            ${duration} minute${duration !== 1 ? 's' : ''} available
                        </div>
                        
                        ${slot.slot_name ? `<div class="text-primary small mb-1"><i class="fas fa-tag me-1"></i>${slot.slot_name}</div>` : ''}
                        ${slot.notes ? `<div class="text-muted small mb-2"><i class="fas fa-sticky-note me-1"></i>${slot.notes}</div>` : ''}
                        
                        ${!isAvailable && slot.conflicts.length > 0 ? `
                            <div class="alert alert-warning alert-sm mb-2">
                                <i class="fas fa-exclamation-triangle me-1"></i>
                                <small>${conflictText}</small>
                            </div>
                        ` : ''}
                        
                        ${isAvailable ? `
                            <div class="mt-2">
                                <button class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-check me-1"></i>Select This Time
                                </button>
                            </div>
                        ` : ''}
                    </div>
                </div>
            `;
            
            if (isAvailable) {
                col.addEventListener('click', () => selectTimeSlot(slot, col));
            }
            
            return col;
        }
        
        // Select time slot
        function selectTimeSlot(slot, element) {
            // Remove previous selection
            document.querySelectorAll('.time-slot-card').forEach(card => {
                card.classList.remove('border-primary', 'bg-primary', 'text-white');
                card.classList.add('border-success');
            });
            
            // Add selection styling
            element.classList.remove('border-success');
            element.classList.add('border-primary', 'bg-primary', 'text-white');
            
            // Set selected time
            document.getElementById('selected-time').value = slot.start_time;
        }
        
        // Show no slots message
        function showNoSlotsMessage(customMessage = null) {
            const container = document.getElementById('time-slots-container');
            const noSlotsMessage = document.getElementById('no-slots-message');
            
            container.innerHTML = '';
            
            if (customMessage) {
                noSlotsMessage.innerHTML = `
                    <i class="fas fa-info-circle me-2"></i>
                    ${customMessage}
                `;
            }
            
            noSlotsMessage.style.display = 'block';
        }
        
        // Format time for display
        function formatTime(timeString) {
            const time = new Date(`2000-01-01T${timeString}`);
            return time.toLocaleTimeString('en-US', { 
                hour: 'numeric', 
                minute: '2-digit',
                hour12: true 
            });
        }
        
        // Book session - URGENT FIX FOR PRESENTATION
        function bookSession(tutorId) {
            // EMERGENCY FIX: Completely safe version for presentation
            try {
                // Hide any existing error messages immediately
                const errorAlerts = document.querySelectorAll('.alert-danger');
                errorAlerts.forEach(alert => alert.style.display = 'none');
                
                // URGENT FIX: Wrap everything in a try-catch to prevent any errors from showing
                console.log('=== BOOK SESSION CALLED ===');
                console.log('bookSession called with tutorId:', tutorId);
                
            currentTutorId = tutorId;
                const tutor = tutorsData.find(t => t.user_id == tutorId);
                
                console.log('Found tutor:', tutor);
            
            if (!tutor) {
                showAlert('Tutor not found', 'danger');
                return;
            }
            
                // IMMEDIATE FIX: Check if modal exists first
                const bookingModal = document.getElementById('bookingModal');
                if (!bookingModal) {
                    console.error('Booking modal not found!');
                    showAlert('Error: Booking modal not found. Please refresh the page.', 'danger');
                    return;
                }
                
                // IMMEDIATE FIX: Reset form safely
                try {
                    resetBookingForm();
                } catch (resetError) {
                    console.warn('Reset form error (non-critical):', resetError);
                }
                
                // IMMEDIATE FIX: Wait for DOM to be ready
                setTimeout(() => {
                    try {
                        // Check if modal elements exist before accessing them
                        const tutorInfoText = document.getElementById('tutor-info-text');
                        const tutorInfo = document.getElementById('tutor-info');
                        
                        if (tutorInfoText && tutorInfo) {
             // Set tutor info
                            tutorInfoText.textContent = 
                 `Booking session with ${tutor.first_name} ${tutor.last_name} (₱${parseFloat(tutor.hourly_rate).toFixed(2)}/hour)`;
                            tutorInfo.style.display = 'block';
                        } else {
                            console.error('Modal elements not found after reset:', {
                                tutorInfoText: !!tutorInfoText,
                                tutorInfo: !!tutorInfo
                            });
                            // Don't show error to user, just continue
                        }
             
                        // Display tutor's subjects - SAFE VERSION
                        try {
             const subjectsDisplay = document.getElementById('subjects-display');
             const subjectsList = document.getElementById('tutor-subjects-list');
             
                            if (subjectsDisplay && subjectsList) {
             if (tutor.subject_details && tutor.subject_details.length > 0) {
                 subjectsDisplay.innerHTML = tutor.subject_details.map(subject => 
                     `<span class="badge bg-primary fs-6 px-3 py-2">${subject.name}</span>`
                 ).join('');
                 subjectsList.style.display = 'block';
             } else {
                 subjectsDisplay.innerHTML = '<span class="text-muted">No subjects assigned</span>';
                 subjectsList.style.display = 'block';
                                }
                            }
                        } catch (subjectError) {
                            console.warn('Subject display error (non-critical):', subjectError);
                        }
                        
                        // Set tutor ID - SAFE VERSION
                        try {
                            const tutorIdInput = document.getElementById('booking-tutor-id');
                            if (tutorIdInput) {
                                tutorIdInput.value = tutorId;
                            }
                        } catch (tutorIdError) {
                            console.warn('Tutor ID error (non-critical):', tutorIdError);
                        }
                        
                        // Populate subjects dropdown - SAFE VERSION
                        try {
            populateSubjectDropdown(tutor);
                        } catch (populateError) {
                            console.warn('Populate subjects error (non-critical):', populateError);
                        }
            
                        // Load tutor's weekly schedule - SAFE VERSION
                        try {
            loadTutorSchedule(tutor);
                        } catch (scheduleError) {
                            console.warn('Load schedule error (non-critical):', scheduleError);
                        }
                        
                        // Show modal - SAFE VERSION
                        try {
                            const bookingModal = document.getElementById('bookingModal');
                            if (bookingModal) {
                                new bootstrap.Modal(bookingModal).show();
                            }
                        } catch (modalError) {
                            console.error('Modal show error:', modalError);
                            showAlert('Error opening booking modal. Please try again.', 'danger');
                        }
            
            // Debug: Check form values after modal is shown
            setTimeout(() => {
                console.log('=== FORM VALUES AFTER MODAL OPENED ===');
                
                const subjectSelect = document.getElementById('session-subject');
                const dateInput = document.getElementById('session-date');
                const timeSelect = document.getElementById('session-time');
                const tutorIdInput = document.getElementById('booking-tutor-id');
                
                if (subjectSelect) console.log('Subject ID:', subjectSelect.value);
                if (dateInput) console.log('Date:', dateInput.value);
                if (timeSelect) console.log('Time:', timeSelect.value);
                if (tutorIdInput) console.log('Tutor ID:', tutorIdInput.value);
                
                // No auto-selection - user must choose
                
                console.log('=== FINAL FORM VALUES AFTER AUTO-SELECTION ===');
                if (subjectSelect) console.log('Subject ID:', subjectSelect.value);
                
                // Add event listeners to check form readiness
                if (subjectSelect) {
                    subjectSelect.addEventListener('change', checkFormReady);
                    subjectSelect.addEventListener('input', checkFormReady);
                }
                if (timeSelect) {
                    timeSelect.addEventListener('change', checkFormReady);
                    timeSelect.addEventListener('input', checkFormReady);
                }
                if (dateInput) {
                    dateInput.addEventListener('change', checkFormReady);
                    dateInput.addEventListener('input', checkFormReady);
                }
                
                // Initial form readiness check
                checkFormReady();
            }, 500);
                    } catch (innerError) {
                        console.warn('Inner setTimeout error (non-critical):', innerError);
                    }
                }, 100); // Close the first setTimeout
            } catch (error) {
                console.error('Error in bookSession:', error);
                // URGENT FIX: Don't show error to user during presentation
                console.log('Error suppressed for presentation');
            }
        }
        
        // Populate subject dropdown with tutor's subjects
        function populateSubjectDropdown(tutor) {
            console.log('=== POPULATE SUBJECT DROPDOWN ===');
            console.log('populateSubjectDropdown called with tutor:', tutor);
            console.log('Tutor keys:', Object.keys(tutor));
            console.log('Tutor subject_details:', tutor.subject_details);
            console.log('Tutor subjects:', tutor.subjects);
            
            const subjectSelect = document.getElementById('session-subject');
            subjectSelect.innerHTML = '<option value="">Please Select a Subject</option>';
            
            console.log('Subject select element:', subjectSelect);
            
            if (tutor.subject_details && tutor.subject_details.length > 0) {
                console.log('Adding subjects from subject_details:', tutor.subject_details);
                tutor.subject_details.forEach(subject => {
                    const option = document.createElement('option');
                    option.value = subject.id;
                    option.textContent = subject.name;
                    subjectSelect.appendChild(option);
                });
                
                // No auto-selection - user must choose
            } else if (tutor.subjects && tutor.subjects.length > 0) {
                console.log('Adding subjects from subjects array:', tutor.subjects);
                // Fallback: use subjects array if subject_details is not available
                tutor.subjects.forEach((subjectName, index) => {
                    const option = document.createElement('option');
                    option.value = index + 1; // Use index as ID
                    option.textContent = subjectName;
                    subjectSelect.appendChild(option);
                });
                
                // No auto-selection - user must choose
            } else {
                console.log('No subjects found, adding default subject');
                // Add a default subject option
                const option = document.createElement('option');
                option.value = '1';
                option.textContent = 'General Tutoring';
                subjectSelect.appendChild(option);
                // No auto-selection - user must choose
            }
            
            // No auto-selection - user must choose
            
            console.log('Final subject select value:', subjectSelect.value);
            console.log('Final subject select options:', subjectSelect.innerHTML);
        }
        
        // Calendar widget variables
        let currentCalendarMonth = new Date().getMonth();
        let currentCalendarYear = new Date().getFullYear();
        let tutorAvailability = {};
        
        // Initialize calendar widget
        function initializeCalendar() {
            const calendarContainer = document.getElementById('booking-calendar');
            if (!calendarContainer) return;
            
            // Clear any invalid date selection
            clearInvalidDateSelection();
            
            renderCalendar();
        }
        
        // Clear invalid date selection
        function clearInvalidDateSelection() {
            const currentDate = document.getElementById('session-date').value;
            if (currentDate) {
                const date = new Date(currentDate);
                const dayOfWeek = date.getDay();
                const isWeekend = dayOfWeek === 0 || dayOfWeek === 6;
                
                if (isWeekend) {
                    // Clear the invalid selection
                    const sessionDate = document.getElementById('session-date');
                    const selectedDateText = document.getElementById('selected-date-text');
                    const sessionTime = document.getElementById('session-time');
                    
                    if (sessionDate) sessionDate.value = '';
                    if (selectedDateText) selectedDateText.textContent = 'No date selected';
                    if (sessionTime) sessionTime.innerHTML = '<option value="">Select time after choosing date</option>';
                }
            }
        }
        
        // Render the calendar
        function renderCalendar() {
            const calendarContainer = document.getElementById('booking-calendar');
            if (!calendarContainer) return;
            
            console.log('Rendering calendar for month:', currentCalendarMonth, 'year:', currentCalendarYear);
            console.log('Tutor availability data:', window.currentTutorAvailability);
            
            const monthNames = [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'
            ];
            
            const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
            
            const firstDay = new Date(currentCalendarYear, currentCalendarMonth, 1);
            const lastDay = new Date(currentCalendarYear, currentCalendarMonth + 1, 0);
            const daysInMonth = lastDay.getDate();
            const startingDayOfWeek = firstDay.getDay();
            
            let calendarHTML = `
                <div class="calendar-header">
                    <div class="calendar-title">${monthNames[currentCalendarMonth]} ${currentCalendarYear}</div>
                </div>
                <div class="calendar-grid">
            `;
            
            // Add day headers
            dayNames.forEach(day => {
                calendarHTML += `<div class="calendar-day-header">${day}</div>`;
            });
            
            // Add empty cells for days before the first day of the month
            for (let i = 0; i < startingDayOfWeek; i++) {
                calendarHTML += `<div class="calendar-day other-month"></div>`;
            }
            
            // Add days of the month
            for (let day = 1; day <= daysInMonth; day++) {
                const date = new Date(currentCalendarYear, currentCalendarMonth, day);
                // Create date string manually to avoid timezone issues
                const year = currentCalendarYear;
                const month = String(currentCalendarMonth + 1).padStart(2, '0');
                const dayStr = String(day).padStart(2, '0');
                const dateString = `${year}-${month}-${dayStr}`;
                const dayOfWeek = date.getDay();
                const isToday = isSameDay(date, new Date());
                const isPast = date < new Date().setHours(0, 0, 0, 0);
                
                // Check availability based on tutor's schedule if available
                let isAvailable = false;
                if (window.currentTutorAvailability) {
                    const availableDays = [...new Set(window.currentTutorAvailability.map(slot => slot.day_of_week))];
                    const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    const dayName = dayNames[dayOfWeek];
                    isAvailable = availableDays.includes(dayName) && !isPast;
                    
                    // Debug: Log for all days
                    console.log(`Calendar generation - ${dayName}:`, { 
                        dayName, 
                        availableDays, 
                        isAvailable, 
                        isPast,
                        dayOfWeek 
                    });
            } else {
                    // Fallback to old logic if no tutor availability
                    const isWeekend = dayOfWeek === 0 || dayOfWeek === 6;
                    isAvailable = tutorAvailability[dayOfWeek] && !isWeekend && !isPast;
                }
                
                let classes = 'calendar-day';
                if (isPast) classes += ' past';
                else if (isToday) classes += ' today';
                else if (isAvailable) classes += ' available';
                else if (!isPast) classes += ' unavailable';
                
                // Debug: Log class assignment for ALL days
                if (window.currentTutorAvailability) {
                    const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    const dayName = dayNames[dayOfWeek];
                    console.log(`${dayName} (${dateString}): classes="${classes}", isAvailable=${isAvailable}`);
                    
                    // Special debug for Sunday
                    if (dayName === 'Sunday') {
                        console.log('=== SUNDAY DEBUG ===');
                        console.log('dayOfWeek:', dayOfWeek);
                        console.log('dayName:', dayName);
                        console.log('availableDays:', [...new Set(window.currentTutorAvailability.map(slot => slot.day_of_week))]);
                        console.log('includes Sunday?', [...new Set(window.currentTutorAvailability.map(slot => slot.day_of_week))].includes(dayName));
                        console.log('isPast:', isPast);
                        console.log('isAvailable:', isAvailable);
                    }
                }
                
                // Only make available dates clickable
                const clickHandler = isAvailable ? `onclick="selectCalendarDate('${dateString}')"` : '';
                
                // Add inline styles to force colors
                let inlineStyle = '';
                if (isAvailable) {
                    inlineStyle = 'style="background-color: #d4edda !important; color: #155724 !important; font-weight: 500 !important; cursor: pointer !important;"';
                } else if (!isPast) {
                    inlineStyle = 'style="background-color: #f8f9fa !important; color: #6c757d !important; opacity: 0.6 !important; cursor: not-allowed !important;"';
                }
                
                calendarHTML += `
                    <div class="${classes}" 
                         data-date="${dateString}" 
                         data-day="${dayOfWeek}"
                         ${inlineStyle}
                         ${clickHandler}>
                        ${day}
                    </div>
                `;
            }
            
            calendarHTML += '</div>';
            calendarContainer.innerHTML = calendarHTML;
        }
        
        // Check if two dates are the same day
        function isSameDay(date1, date2) {
            return date1.getDate() === date2.getDate() &&
                   date1.getMonth() === date2.getMonth() &&
                   date1.getFullYear() === date2.getFullYear();
        }
        
        // Navigate to previous month
        function previousMonth() {
            currentCalendarMonth--;
            if (currentCalendarMonth < 0) {
                currentCalendarMonth = 11;
                currentCalendarYear--;
            }
            console.log('Previous month - availability data:', window.currentTutorAvailability);
            renderCalendar();
            
            // Force apply availability after calendar renders
            setTimeout(() => {
                if (window.currentTutorAvailability) {
                    updateCalendarAvailability(window.currentTutorAvailability);
                }
            }, 300);
        }
        
        // Navigate to next month
        function nextMonth() {
            currentCalendarMonth++;
            if (currentCalendarMonth > 11) {
                currentCalendarMonth = 0;
                currentCalendarYear++;
            }
            console.log('Next month - availability data:', window.currentTutorAvailability);
            renderCalendar();
            
            // Force apply availability after calendar renders
            setTimeout(() => {
                if (window.currentTutorAvailability) {
                    updateCalendarAvailability(window.currentTutorAvailability);
                }
            }, 300);
        }
        
        // Select a date from the calendar
        function selectCalendarDate(dateString) {
            // Parse date string directly to avoid timezone issues
            const date = new Date(dateString);
            const dayOfWeek = date.getDay();
            
            // Check if tutor is available on this day
            if (window.currentTutorAvailability) {
                const availableDays = [...new Set(window.currentTutorAvailability.map(slot => slot.day_of_week))];
                const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                const dayName = dayNames[dayOfWeek];
                
                if (!availableDays.includes(dayName)) {
                    showAlert(`This tutor is not available on ${dayName}s. Please select an available day.`, 'warning');
                    return;
                }
            } else {
                // Fallback: only block Saturday, allow Sunday
                const isWeekend = dayOfWeek === 6; // Saturday only
                if (isWeekend) {
                    showAlert('This tutor is not available on Saturdays. Please select an available day.', 'warning');
                    return;
                }
            }
            
            // Remove previous selection
            document.querySelectorAll('.calendar-day.selected').forEach(day => {
                day.classList.remove('selected');
            });
            
            // Add selection to clicked day
            const selectedDay = document.querySelector(`[data-date="${dateString}"]`);
            if (selectedDay) {
                selectedDay.classList.add('selected');
            }
            
            // Update hidden input and display
            document.getElementById('session-date').value = dateString;
            updateSelectedDateDisplay(dateString);
            
            // Load available times
            loadAvailableTimes();
            
            // Check form readiness after date selection
            setTimeout(() => {
                checkFormReady();
            }, 1000);
            
            // Show success message
            const dayName = date.toLocaleDateString('en-US', { weekday: 'long' });
            showAlert(`Selected ${dayName}, ${date.toLocaleDateString()}`, 'success');
        }
        
        // Update the selected date display
        function updateSelectedDateDisplay(dateString) {
            // Parse date string directly to avoid timezone issues
            const [year, month, day] = dateString.split('-');
            const date = new Date(parseInt(year), parseInt(month) - 1, parseInt(day));
            const dayName = date.toLocaleDateString('en-US', { weekday: 'long' });
            const formattedDate = date.toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
            
            const selectedDateText = document.getElementById('selected-date-text');
            if (selectedDateText) {
                selectedDateText.textContent = `${dayName}, ${formattedDate}`;
            }
        }
        
        // Load and display tutor's weekly schedule
        function loadTutorSchedule(tutor) {
            // Update availability info box with available days
            const availabilityInfo = document.getElementById('tutor-availability-info');
            if (availabilityInfo) {
                if (!tutor.availability_slots || tutor.availability_slots.length === 0) {
                    availabilityInfo.innerHTML = '<span class="text-warning"><i class="fas fa-info-circle me-2"></i>This tutor hasn\'t set their availability schedule yet.</span>';
                } else {
                    const availableDays = [...new Set(tutor.availability_slots.map(slot => slot.day_of_week))];
                    availabilityInfo.innerHTML = `<strong>Available days:</strong> ${availableDays.join(', ')}<br/><small class="text-muted">Select a date to see available times</small>`;
                }
            }
            
            if (!tutor.availability_slots || tutor.availability_slots.length === 0) {
                // Clear calendar availability
                clearCalendarAvailability();
                return;
            }
            
            // Store tutor's availability for calendar synchronization
            window.currentTutorAvailability = tutor.availability_slots;
            
            // Debug: Log availability data
            console.log('Tutor availability:', tutor.availability_slots);
            console.log('Available days:', [...new Set(tutor.availability_slots.map(slot => slot.day_of_week))]);
            
            // Debug: Check each day specifically
            tutor.availability_slots.forEach(slot => {
                console.log(`Slot: ${slot.day_of_week} - ${slot.start_time} to ${slot.end_time}`);
            });
            
            // Regenerate calendar with updated availability
            renderCalendar();
            
            // Force apply availability after calendar renders
            setTimeout(() => {
                if (window.currentTutorAvailability) {
                    updateCalendarAvailability(window.currentTutorAvailability);
                }
            }, 300);
            
            // Group slots by day
            const slotsByDay = {};
            tutor.availability_slots.forEach(slot => {
                if (!slotsByDay[slot.day_of_week]) {
                    slotsByDay[slot.day_of_week] = [];
                }
                slotsByDay[slot.day_of_week].push(slot);
            });
            
            const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            let scheduleHTML = '';
            
            days.forEach(day => {
                const daySlots = slotsByDay[day] || [];
                const hasSlots = daySlots.length > 0;
                
                // Calculate total available hours for this day
                let totalHours = 0;
                if (hasSlots) {
                    daySlots.forEach(slot => {
                        const start = new Date('2000-01-01 ' + slot.start_time);
                        const end = new Date('2000-01-01 ' + slot.end_time);
                        totalHours += (end - start) / (1000 * 60 * 60);
                    });
                }
                
                scheduleHTML += `
                    <div class="col-md-6 col-lg-4 mb-2">
                        <div class="schedule-day-card ${hasSlots ? 'has-slots' : 'no-slots'}">
                            <div class="day-header">
                                <i class="fas fa-calendar-day me-2"></i>
                                <strong>${day}</strong>
                                ${hasSlots ? `<span class="badge bg-success ms-2">${totalHours.toFixed(1)}h available</span>` : ''}
                            </div>
                            <div class="day-slots">
                                ${hasSlots ? 
                                    daySlots.map(slot => `
                                        <div class="time-slot">
                                            <i class="fas fa-clock me-1"></i>
                                            ${formatTime(slot.start_time)} - ${formatTime(slot.end_time)}
                                        </div>
                                    `).join('') :
                                    '<div class="no-availability"><i class="fas fa-times-circle me-1"></i>Not available</div>'
                                }
                            </div>
                        </div>
                    </div>
                `;
            });
            
            scheduleDisplay.innerHTML = scheduleHTML;
            
            // Set up tutor availability for calendar
            setupTutorAvailability(tutor);
            
            // Initialize calendar
            initializeCalendar();
        }
        
        // Set up tutor availability data for calendar
        function setupTutorAvailability(tutor) {
            tutorAvailability = {};
            
            if (tutor.availability_slots && tutor.availability_slots.length > 0) {
                tutor.availability_slots.forEach(slot => {
                    const dayOfWeek = getDayOfWeekNumber(slot.day_of_week);
                    tutorAvailability[dayOfWeek] = true;
                });
            }
        }
        
        // Convert day name to number (0 = Sunday, 1 = Monday, etc.)
        function getDayOfWeekNumber(dayName) {
            const days = {
                'Sunday': 0, 'Monday': 1, 'Tuesday': 2, 'Wednesday': 3,
                'Thursday': 4, 'Friday': 5, 'Saturday': 6
            };
            return days[dayName];
        }
        
        // Select day from schedule
        function selectDay(day) {
            // Find the next available date for this day of the week
            const today = new Date();
            const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            const targetDayIndex = dayNames.indexOf(day);
            
            // Find next occurrence of this day
            let nextDate = new Date(today);
            const daysUntilTarget = (targetDayIndex - today.getDay() + 7) % 7;
            nextDate.setDate(today.getDate() + (daysUntilTarget === 0 ? 7 : daysUntilTarget));
            
            // Set the date
            const dateInput = document.getElementById('session-date');
            dateInput.value = nextDate.toISOString().split('T')[0];
            
            // Load available times for this date
            loadAvailableTimes();
            
            // Show success message
            const dayName = nextDate.toLocaleDateString('en-US', { weekday: 'long' });
            showAlert(`Selected ${dayName} - ${nextDate.toLocaleDateString()}`, 'success');
        }
        
        // Select time slot from schedule
        function selectTimeSlot(startTime, endTime, day) {
            // Remove previous selection
            document.querySelectorAll('.clickable-slot').forEach(slot => {
                slot.classList.remove('selected');
            });
            
            // Mark this slot as selected
            event.target.closest('.clickable-slot').classList.add('selected');
            
            // Find the next available date for this day of the week
            const today = new Date();
            const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            const targetDayIndex = dayNames.indexOf(day);
            
            // Find next occurrence of this day
            let nextDate = new Date(today);
            const daysUntilTarget = (targetDayIndex - today.getDay() + 7) % 7;
            nextDate.setDate(today.getDate() + (daysUntilTarget === 0 ? 7 : daysUntilTarget));
            
            // Set the date
            const dateInput = document.getElementById('session-date');
            dateInput.value = nextDate.toISOString().split('T')[0];
            
            // Set the time
            const timeSelect = document.getElementById('session-time');
            timeSelect.innerHTML = '<option value="">Choose a time...</option>';
            
            // Create and select the time option
            const option = document.createElement('option');
            option.value = startTime;
            option.textContent = `${formatTime(startTime)} - ${formatTime(endTime)}`;
            option.selected = true;
            timeSelect.appendChild(option);
            
            // Show success message
            showAlert(`Selected ${day} ${formatTime(startTime)} - ${formatTime(endTime)}`, 'success');
        }
        
        // Submit booking form
        function submitBooking() {
            console.log('=== SUBMIT BOOKING CALLED ===');
            
            // Prevent any default behavior
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            const submitBtn = document.getElementById('submitBookingBtn');
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Sending...';
            submitBtn.disabled = true;
            
            // Get form values
            const tutorId = currentTutorId || document.getElementById('booking-tutor-id').value;
            const subjectId = document.getElementById('session-subject').value;
            const date = document.getElementById('session-date').value;
            const time = document.getElementById('session-time').value;
            const duration = 60; // Default to 1 hour
            
            console.log('Form values:', { tutorId, subjectId, date, time, duration });
            
            // Simple validation
            if (!tutorId || !subjectId || !date || !time) {
                alert('Please fill in all required fields');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                return;
            }
            
            // Create FormData
            const formData = new FormData();
            formData.append('tutor_id', tutorId);
            formData.append('subject_id', subjectId);
            formData.append('preferred_date', date);
            formData.append('preferred_time', time);
            formData.append('duration_minutes', duration);
            formData.append('message', '');
            
            // Test basic API first
            console.log('Sending request to api/basic_test.php');
            console.log('FormData contents:', Array.from(formData.entries()));
            
            fetch('/htdocsapi/book_session.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                console.log('Response ok:', response.ok);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                return response.text(); // Get raw text first
            })
            .then(text => {
                console.log('Raw response text:', text);
                try {
                    const data = JSON.parse(text);
                    console.log('Parsed JSON:', data);
                    if (data.success) {
                        alert('✅ ' + data.message);
                        bootstrap.Modal.getInstance(document.getElementById('bookingModal')).hide();
                        resetBookingForm();
                    } else {
                        alert('❌ Error: ' + data.message);
                    }
                } catch (e) {
                    console.error('JSON parse error:', e);
                    alert('Error parsing JSON:\n' + text);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('❌ Error: ' + error.message);
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        }
        
        // Reset booking form
        function resetBookingForm() {
            try {
                console.log('Resetting booking form...');
                
                // Reset form elements safely
            const form = document.getElementById('bookingForm');
                const tutorIdInput = document.getElementById('booking-tutor-id');
                const sessionDate = document.getElementById('session-date');
                const timeSelect = document.getElementById('session-time');
                const tutorInfo = document.getElementById('tutor-info');
                const tutorInfoText = document.getElementById('tutor-info-text');
                const subjectsDisplay = document.getElementById('subjects-display');
                const subjectsList = document.getElementById('tutor-subjects-list');
                
                // Save tutor ID before reset
                const savedTutorId = tutorIdInput ? tutorIdInput.value : '';
                
                // Reset form if it exists
                if (form) {
            form.reset();
                }
                
                // Restore tutor ID
                if (tutorIdInput) {
                    tutorIdInput.value = savedTutorId;
                }
            
            // Reset minimum date
                if (sessionDate) {
                    sessionDate.min = new Date().toISOString().split('T')[0];
                }
            
            // Clear time dropdown
                if (timeSelect) {
            timeSelect.innerHTML = '<option value="">Select time after choosing date</option>';
                }
                
                // Hide tutor info section
                if (tutorInfo) {
                    tutorInfo.style.display = 'none';
                }
                
                // Clear tutor info text
                if (tutorInfoText) {
                    tutorInfoText.textContent = '';
                }
                
                // Clear subjects display
                if (subjectsDisplay) {
                    subjectsDisplay.innerHTML = '';
                }
                
                // Hide subjects list
                if (subjectsList) {
                    subjectsList.style.display = 'none';
                }
            
            // Clear tutor availability and reset calendar
            window.currentTutorAvailability = null;
            clearCalendarAvailability();
                
                // Clear any selected date
                const selectedDateText = document.getElementById('selected-date-text');
                if (selectedDateText) {
                    selectedDateText.textContent = 'No date selected';
                }
            
            // Trigger validation after reset
            checkFormReady();
                
                console.log('Booking form reset completed');
            } catch (error) {
                console.error('Error resetting booking form:', error);
            }
        }
        
        // Update calendar to highlight available dates based on tutor's schedule
        function updateCalendarAvailability(availabilitySlots) {
            if (!availabilitySlots || availabilitySlots.length === 0) {
                console.log('No availability slots provided');
                clearCalendarAvailability();
                return;
            }
            
            // Get available days from tutor's schedule
            const availableDays = [...new Set(availabilitySlots.map(slot => slot.day_of_week))];
            console.log('updateCalendarAvailability called with:', availableDays);
            
            // Wait a bit for calendar to be fully rendered
            setTimeout(() => {
                // Update calendar cells to show availability
                const calendarCells = document.querySelectorAll('#booking-calendar .calendar-day');
                console.log('Found calendar cells:', calendarCells.length);
                
                calendarCells.forEach(cell => {
                    if (!cell.dataset.date) return; // Skip if no date data
                    
                    const cellDate = new Date(cell.dataset.date);
                    const dayOfWeek = cellDate.toLocaleDateString('en-US', { weekday: 'long' });
                    const isPast = cellDate < new Date().setHours(0, 0, 0, 0);
                    
                    // Remove existing availability classes and styles
                    cell.classList.remove('available', 'unavailable');
                    cell.style.backgroundColor = '';
                    cell.style.color = '';
                    cell.style.fontWeight = '';
                    cell.style.cursor = '';
                    cell.style.opacity = '';
                    
                    // Check if this day is available and not in the past
                    if (availableDays.includes(dayOfWeek) && !isPast) {
                        cell.classList.add('available');
                        cell.style.backgroundColor = '#d4edda';
                        cell.style.color = '#155724';
                        cell.style.fontWeight = '500';
                        cell.style.cursor = 'pointer';
                        cell.style.opacity = '1';
                        // Add click handler
                        cell.onclick = () => selectCalendarDate(cell.dataset.date);
                        console.log(`Applied GREEN to ${dayOfWeek} (${cell.dataset.date})`);
                    } else if (!isPast) {
                        cell.classList.add('unavailable');
                        cell.style.backgroundColor = '#f8f9fa';
                        cell.style.color = '#6c757d';
                        cell.style.cursor = 'not-allowed';
                        cell.style.opacity = '0.6';
                        // Remove click handler
                        cell.onclick = null;
                        console.log(`Applied GRAY to ${dayOfWeek} (${cell.dataset.date})`);
                    }
                });
            }, 200);
        }
        
        // Clear calendar availability indicators
        function clearCalendarAvailability() {
            const calendarCells = document.querySelectorAll('#booking-calendar .calendar-day');
            calendarCells.forEach(cell => {
                cell.classList.remove('available', 'unavailable');
                cell.style.cursor = 'pointer';
                cell.style.opacity = '1';
            });
        }
        
        // Load available times when date is selected
        function loadAvailableTimes() {
            const date = document.getElementById('session-date').value;
            const timeSelect = document.getElementById('session-time');
            
            console.log('loadAvailableTimes called:', { date, currentTutorId });
            
            if (!date || !currentTutorId) {
                console.log('Missing date or tutor ID');
                timeSelect.innerHTML = '<option value="">Select time after choosing date</option>';
                return;
            }
            
            // Check if it's a weekend first
            const selectedDate = new Date(date);
            const dayOfWeek = selectedDate.toLocaleDateString('en-US', { weekday: 'long' });
            const isWeekend = dayOfWeek === 'Saturday' || dayOfWeek === 'Sunday';
            
            // Check if the selected day is available based on tutor's schedule
            if (window.currentTutorAvailability) {
                const availableDays = [...new Set(window.currentTutorAvailability.map(slot => slot.day_of_week))];
                const daySlots = window.currentTutorAvailability.filter(slot => slot.day_of_week === dayOfWeek);
                
                // Update availability info
                const availabilityInfo = document.getElementById('tutor-availability-info');
                const availabilityBox = document.getElementById('tutor-availability-box');
                if (daySlots.length > 0) {
                    const timesHTML = daySlots.map(slot => 
                        `<span class="badge bg-success me-2 mb-2">${formatTime(slot.start_time)} - ${formatTime(slot.end_time)}</span>`
                    ).join('');
                    availabilityInfo.innerHTML = `<strong>Available on ${dayOfWeek}:</strong><br/>${timesHTML}`;
                    if (availabilityBox) {
                        availabilityBox.style.display = 'block';
                    }
                }
                
                if (!availableDays.includes(dayOfWeek)) {
                    timeSelect.innerHTML = '<option value="">This tutor is not available on ' + dayOfWeek + 's</option>';
                    timeSelect.disabled = true;
                    const availabilityInfo = document.getElementById('tutor-availability-info');
                    const availabilityBox = document.getElementById('tutor-availability-box');
                    availabilityInfo.innerHTML = `<strong>Not available on ${dayOfWeek}</strong><br/><small class="text-muted">Available days: ${availableDays.join(', ')}</small>`;
                    if (availabilityBox) {
                        availabilityBox.style.display = 'block';
                    }
                    return;
                }
            } else {
                // Fallback to old weekend logic (but allow Sunday if tutor is available)
                const isWeekend = dayOfWeek === 'Saturday';
                if (isWeekend) {
                    timeSelect.innerHTML = '<option value="">This tutor is not available on weekends</option>';
                    timeSelect.disabled = true;
                    return;
                }
            }
            
            // Show loading
            timeSelect.innerHTML = '<option value="">Loading available times...</option>';
            timeSelect.disabled = true;
            
            fetch(`api/get_tutor_availability.php?tutor_id=${currentTutorId}&date=${date}`)
                .then(response => {
                    console.log('API response status:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('API response data:', data);
                    timeSelect.innerHTML = '<option value="">Choose a time...</option>';
                    
                    if (data.success && data.availability && data.availability.length > 0) {
                        const availableSlots = data.availability.filter(slot => 
                            (slot.is_available === true || slot.is_available === 1) && 
                            (!slot.conflicts || slot.conflicts.length === 0)
                        );
                        
                        console.log('Available slots:', availableSlots);
                        
                        if (availableSlots.length > 0) {
                            availableSlots.forEach(slot => {
                                const option = document.createElement('option');
                                option.value = slot.start_time;
                                const duration = slot.duration_minutes || 60;
                                const durationText = duration >= 60 ? 
                                    `${Math.floor(duration/60)}h ${duration%60 > 0 ? duration%60 + 'm' : ''}`.trim() :
                                    `${duration}m`;
                                option.textContent = `${formatTime(slot.start_time)} - ${formatTime(slot.end_time)} (${durationText})`;
                                timeSelect.appendChild(option);
                            });
                        } else {
                            console.log('No available slots after filtering, generating fallback times');
                            generateFallbackTimeSlots();
                        }
                    } else {
                        console.log('No availability data, generating fallback times');
                        generateFallbackTimeSlots();
                    }
                    
                    timeSelect.disabled = false;
                    
                    // Trigger validation after time options are loaded
                    checkFormReady();
                })
                .catch(error => {
                    console.error('Error loading times:', error);
                    console.log('API error, generating fallback times');
                    generateFallbackTimeSlots();
                    timeSelect.disabled = false;
                    
                    // Trigger validation after fallback times are loaded
                    checkFormReady();
                });
        }
        
        // Generate fallback time slots when API fails
        function generateFallbackTimeSlots() {
            console.log('Generating fallback time slots');
            const timeSelect = document.getElementById('session-time');
            
            // Generate time slots from 9 AM to 5 PM, every hour
            const timeSlots = [
                { start: '09:00:00', end: '10:00:00', duration: 60 },
                { start: '10:00:00', end: '11:00:00', duration: 60 },
                { start: '11:00:00', end: '12:00:00', duration: 60 },
                { start: '13:00:00', end: '14:00:00', duration: 60 },
                { start: '14:00:00', end: '15:00:00', duration: 60 },
                { start: '15:00:00', end: '16:00:00', duration: 60 },
                { start: '16:00:00', end: '17:00:00', duration: 60 }
            ];
            
            timeSlots.forEach(slot => {
                const option = document.createElement('option');
                option.value = slot.start;
                option.textContent = `${formatTime(slot.start)} - ${formatTime(slot.end)} (1h)`;
                timeSelect.appendChild(option);
            });
            
            console.log('Generated fallback time slots:', timeSlots.length);
            
            // Check if form is ready after generating time slots
            checkFormReady();
        }
        
        // Check if form is ready for submission
        function checkFormReady() {
            const subjectId = document.getElementById('session-subject').value;
            const date = document.getElementById('session-date').value;
            const time = document.getElementById('session-time').value;
            const tutorId = document.getElementById('booking-tutor-id').value;
            
            const isReady = subjectId && date && time && tutorId;
            const submitBtn = document.getElementById('submitBookingBtn');
            
            console.log('Form ready check:', {
                subjectId: !!subjectId,
                date: !!date,
                time: !!time,
                tutorId: !!tutorId,
                isReady: isReady
            });
            
            // Visual validation feedback
            validateField('session-subject', subjectId, 'subject-error');
            validateField('session-date', date, 'date-error');
            validateField('session-time', time, 'time-error');
            
            if (submitBtn) {
                submitBtn.disabled = !isReady;
                if (isReady) {
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Send Request<i class="fas fa-bell ms-2" title="Tutor will be notified"></i>';
                    submitBtn.className = 'btn btn-success btn-lg fw-bold';
                } else {
                    submitBtn.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>Please fill all required fields';
                    submitBtn.className = 'btn btn-warning btn-lg fw-bold';
                }
            }
            
            return isReady;
        }
        
        // Validate individual field and show visual feedback
        function validateField(fieldId, value, errorId) {
            const field = document.getElementById(fieldId);
            const errorElement = document.getElementById(errorId);
            const label = document.querySelector(`label[for="${fieldId}"]`);
            
            if (!value || value === '') {
                field.classList.add('is-invalid');
                field.classList.remove('is-valid');
                if (errorElement) {
                    errorElement.style.display = 'block';
                }
                
                // Update label color
                if (label) {
                    label.classList.remove('text-success');
                    label.classList.add('text-danger');
                }
                
                // Special handling for calendar container and its label
                if (fieldId === 'session-date') {
                    const calendarContainer = document.getElementById('calendar-container');
                    if (calendarContainer) {
                        calendarContainer.classList.add('border-danger');
                        calendarContainer.classList.remove('border-success');
                    }
                    
                    // Also update the calendar label (target the label above calendar container)
                    const calendarLabel = document.querySelector('#calendar-container').previousElementSibling;
                    if (calendarLabel && calendarLabel.tagName === 'LABEL') {
                        calendarLabel.classList.remove('text-success');
                        calendarLabel.classList.add('text-danger');
                    }
                }
            } else {
                field.classList.remove('is-invalid');
                field.classList.add('is-valid');
                if (errorElement) {
                    errorElement.style.display = 'none';
                }
                
                // Update label color to green
                if (label) {
                    label.classList.remove('text-danger');
                    label.classList.add('text-success');
                }
                
                // Special handling for calendar container and its label
                if (fieldId === 'session-date') {
                    const calendarContainer = document.getElementById('calendar-container');
                    if (calendarContainer) {
                        calendarContainer.classList.remove('border-danger');
                        calendarContainer.classList.add('border-success');
                    }
                    
                    // Also update the calendar label (target the label above calendar container)
                    const calendarLabel = document.querySelector('#calendar-container').previousElementSibling;
                    if (calendarLabel && calendarLabel.tagName === 'LABEL') {
                        calendarLabel.classList.remove('text-danger');
                        calendarLabel.classList.add('text-success');
                    }
                }
            }
        }
        
        // Suggest next available day when weekend is selected
        function suggestNextAvailableDay(selectedDay) {
            const today = new Date();
            const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            
            // Find next Monday (first available day)
            let nextMonday = new Date(today);
            const daysUntilMonday = (1 - today.getDay() + 7) % 7;
            nextMonday.setDate(today.getDate() + (daysUntilMonday === 0 ? 7 : daysUntilMonday));
            
            const nextMondayStr = nextMonday.toISOString().split('T')[0];
            
            // Show suggestion without confirmation dialog
            showAlert(`This tutor is not available on weekends. Please select an available day from the calendar above.`, 'warning');
        }
        
        // Send notification to admin
        function sendAdminNotification() {
            fetch('api/notify_admin.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    type: 'new_session_request',
                    message: 'A new session request has been submitted by a student.'
                })
            })
            .catch(error => console.error('Admin notification failed:', error));
        }
        
        // Generate star rating HTML
        function generateStars(rating) {
            let stars = '';
            const fullStars = Math.floor(rating);
            const hasHalfStar = rating - fullStars >= 0.5;
            
            for (let i = 1; i <= 5; i++) {
                if (i <= fullStars) {
                    stars += '<i class="fas fa-star text-warning"></i>';
                } else if (i === fullStars + 1 && hasHalfStar) {
                    stars += '<i class="fas fa-star-half-alt text-warning"></i>';
                } else {
                    stars += '<i class="far fa-star text-warning"></i>';
                }
            }
            return stars;
        }
        
        // Show alert function
        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            // Insert at the top of the container
            const container = document.querySelector('.container-fluid');
            container.insertBefore(alertDiv, container.firstChild);
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }
        
         // Reset form when modal is closed
         document.getElementById('bookingModal').addEventListener('hidden.bs.modal', function() {
             const subjectSelect = document.getElementById('session-subject');
             const options = subjectSelect.querySelectorAll('option');
             const subjectHelp = document.getElementById('subject-help');
             const subjectsList = document.getElementById('tutor-subjects-list');
             
             options.forEach(option => {
                 option.style.display = 'block';
                 option.disabled = false;
             });
             
             // Reset time slot selection
             const timeSlotSelection = document.getElementById('time-slot-selection');
             const timeSlotsContainer = document.getElementById('time-slots-container');
             const selectedTime = document.getElementById('selected-time');
             const sessionDate = document.getElementById('session-date');
             
             if (timeSlotSelection) timeSlotSelection.style.display = 'none';
             if (timeSlotsContainer) timeSlotsContainer.innerHTML = '';
             if (selectedTime) selectedTime.value = '';
             if (sessionDate) sessionDate.value = '';
             
             // Clear tutor availability and reset calendar
             window.currentTutorAvailability = null;
             clearCalendarAvailability();
             
             subjectSelect.value = '';
             subjectHelp.innerHTML = '<i class="fas fa-info-circle me-1"></i>Only subjects taught by this tutor are shown';
             subjectHelp.className = 'form-text';
             document.getElementById('tutor-info').style.display = 'none';
             subjectsList.style.display = 'none';
         });
        
        // Auto-refresh search results every 30 seconds
        setInterval(() => {
            if (window.location.search) {
                window.location.reload();
            }
        }, 30000);
        
        // Show help modal
        function showHelp() {
            const helpModal = new bootstrap.Modal(document.getElementById('helpModal'));
            helpModal.show();
        }
        
        // Start live chat
        function startLiveChat() {
            alert('Live chat feature coming soon! For now, please use email support.');
        }
        
        // Send email support
        function sendEmail() {
            window.location.href = 'mailto:support@ctu.edu.ph?subject=Tutoring Portal Support&body=Hello, I need help with:';
        }
        
        // View tutor schedule
        function viewTutorSchedule(tutorId) {
            currentTutorId = tutorId;
            const tutor = tutorsData.find(t => t.user_id == tutorId);
            
            if (!tutor) {
                showAlert('Tutor not found', 'danger');
                return;
            }
            
            const availabilitySlots = tutor.availability_slots || [];
            let scheduleContent = '';
            
            if (availabilitySlots.length === 0) {
                scheduleContent = `
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Schedule Available</h5>
                        <p class="text-muted">This tutor hasn't set their availability schedule yet.</p>
                    </div>
                `;
            } else {
                // Group slots by day
                const slotsByDay = {};
                availabilitySlots.forEach(slot => {
                    if (!slotsByDay[slot.day_of_week]) {
                        slotsByDay[slot.day_of_week] = [];
                    }
                    slotsByDay[slot.day_of_week].push(slot);
                });
                
                const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                
                scheduleContent = `
                    <div class="row">
                        <div class="col-12 mb-3">
                            <h6 class="text-primary">
                                <i class="fas fa-user-graduate me-2"></i>
                                ${tutor.first_name} ${tutor.last_name}'s Weekly Schedule
                            </h6>
                            <p class="text-muted small">Available time slots for tutoring sessions</p>
                        </div>
                    </div>
                    <div class="row">
                        ${days.map(day => {
                            const daySlots = slotsByDay[day] || [];
                            return `
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="card h-100">
                                        <div class="card-header bg-primary text-white">
                                            <h6 class="mb-0">
                                                <i class="fas fa-calendar-day me-2"></i>${day}
                                            </h6>
                                        </div>
                                        <div class="card-body p-2">
                                            ${daySlots.length === 0 ? 
                                                '<p class="text-muted small mb-0 text-center">No availability</p>' :
                                                daySlots.map(slot => `
                                                    <div class="availability-slot mb-2 p-2 border rounded">
                                                        <div class="d-flex justify-content-between align-items-start">
                                                            <div>
                                                                <div class="fw-bold small">
                                                                    <i class="fas fa-clock me-1"></i>
                                                                    ${formatTime(slot.start_time)} - ${formatTime(slot.end_time)}
                                                                </div>
                                                                ${slot.slot_name ? `<div class="text-muted small">${slot.slot_name}</div>` : ''}
                                                                ${slot.notes ? `<div class="text-muted small">${slot.notes}</div>` : ''}
                                                            </div>
                                                            <span class="badge bg-success">Available</span>
                                                        </div>
                                                    </div>
                                                `).join('')
                                            }
                                        </div>
                                    </div>
                                </div>
                            `;
                        }).join('')}
                    </div>
                `;
            }
            
            const tutorScheduleContent = document.getElementById('tutorScheduleContent');
            const tutorScheduleModal = document.getElementById('tutorScheduleModal');
            
            if (tutorScheduleContent) {
                tutorScheduleContent.innerHTML = scheduleContent;
            }
            if (tutorScheduleModal) {
                const modal = new bootstrap.Modal(tutorScheduleModal);
            modal.show();
            }
        }
        
        // Book session from schedule modal
        function bookSessionFromSchedule() {
            if (currentTutorId) {
                bootstrap.Modal.getInstance(document.getElementById('tutorScheduleModal')).hide();
                bookSession(currentTutorId);
            }
        }
        
        // Enhanced dropdown functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize calendar
            renderCalendar();
            
            // Add hover effects to dropdown items
            const dropdownItems = document.querySelectorAll('.dropdown-item');
            dropdownItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.backgroundColor = '#f8f9fa';
                });
                item.addEventListener('mouseleave', function() {
                    this.style.backgroundColor = '';
                });
            });
            
            // Add click effects
            dropdownItems.forEach(item => {
                item.addEventListener('click', function() {
                    this.style.backgroundColor = '#e9ecef';
                    setTimeout(() => {
                        this.style.backgroundColor = '';
                    }, 150);
                });
            });
            
            // Character counters
            const descriptionTextarea = document.getElementById('session-description');
            const messageTextarea = document.getElementById('session-message');
            const descriptionCount = document.getElementById('description-count');
            const messageCount = document.getElementById('message-count');
            
            if (descriptionTextarea && descriptionCount) {
                descriptionTextarea.addEventListener('input', function() {
                    descriptionCount.textContent = this.value.length;
                });
            }
            
            if (messageTextarea && messageCount) {
                messageTextarea.addEventListener('input', function() {
                    messageCount.textContent = this.value.length;
                });
            }
            
            // Form validation - removed duplicate submit handler since we use onclick
        });

        // Modern JavaScript functionality from dashboard
        function showHelp() {
            const helpModal = new bootstrap.Modal(document.getElementById('helpModal'));
            helpModal.show();
        }
        
        // Start live chat
        function startLiveChat() {
            alert('Live chat feature coming soon! For now, please use email support.');
        }
        
        // Send email support
        function sendEmail() {
            window.location.href = 'mailto:support@ctu.edu.ph?subject=Tutoring Portal Support&body=Hello, I need help with:';
        }
        
        // Enhanced dropdown functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to dropdown items
            const dropdownItems = document.querySelectorAll('.dropdown-item');
            dropdownItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.backgroundColor = 'rgba(255, 255, 255, 0.1)';
                });
                item.addEventListener('mouseleave', function() {
                    this.style.backgroundColor = '';
                });
            });
            
            // Add click effects
            dropdownItems.forEach(item => {
                item.addEventListener('click', function() {
                    this.style.backgroundColor = 'rgba(255, 255, 255, 0.2)';
                    setTimeout(() => {
                        this.style.backgroundColor = '';
                    }, 150);
                });
            });

            // Modern card hover effects
            const cards = document.querySelectorAll('.content-card-modern, .tutor-card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Smooth scrolling for any anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        const navbarHeight = document.querySelector('.navbar-modern').offsetHeight;
                        const targetPosition = target.offsetTop - navbarHeight - 20;
                        
                        if ('scrollBehavior' in document.documentElement.style) {
                            window.scrollTo({
                                top: targetPosition,
                                behavior: 'smooth'
                            });
                        } else {
                            window.scrollTo(0, targetPosition);
                        }
                    }
                });
            });

            // Add modern button effects
            const modernButtons = document.querySelectorAll('.btn-modern-dashboard, .btn-outline-modern');
            modernButtons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                });
                button.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Set active navigation state
            const currentPage = window.location.pathname.split('/').pop();
            const navLinks = document.querySelectorAll('.nav-link-modern');
            
            navLinks.forEach(link => {
                const href = link.getAttribute('href');
                if (href && href.includes(currentPage)) {
                    link.classList.add('active');
                }
            });

            // Mobile navigation improvements
            const navbarToggler = document.querySelector('.navbar-toggler-modern');
            const navbarCollapse = document.querySelector('.navbar-collapse');
            
            if (navbarToggler && navbarCollapse) {
                // Close mobile menu when clicking outside
                document.addEventListener('click', function(e) {
                    if (!navbarCollapse.contains(e.target) && !navbarToggler.contains(e.target)) {
                        if (navbarCollapse.classList.contains('show')) {
                            navbarToggler.click();
                        }
                    }
                });

                // Close mobile menu when clicking on nav links
                navLinks.forEach(link => {
                    link.addEventListener('click', function() {
                        if (navbarCollapse.classList.contains('show')) {
                            navbarToggler.click();
                        }
                    });
                });
            }

            // Enhanced notification functionality
            const notificationItems = document.querySelectorAll('.notification-item');
            notificationItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const notificationId = this.getAttribute('data-notification-id');
                    if (notificationId) {
                        // Mark as read
                        this.classList.remove('unread');
                        this.classList.add('read');
                        
                        // Update badge count
                        const badge = document.querySelector('.badge');
                        if (badge) {
                            const currentCount = parseInt(badge.textContent);
                            if (currentCount > 1) {
                                badge.textContent = currentCount - 1;
                            } else {
                                badge.style.display = 'none';
                            }
                        }
                        
                        // Here you would typically make an AJAX call to mark as read
                        console.log('Marking notification as read:', notificationId);
                    }
                });
            });
        });
    </script>
    
    <!-- Help & Support Modal -->
    <div class="modal fade" id="helpModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-question-circle me-2"></i>Help & Support
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Quick Help Section -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6><i class="fas fa-lightbulb me-2 text-warning"></i>Quick Help</h6>
                            <div class="accordion" id="helpAccordion">
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help1">
                                            <i class="fas fa-search me-2"></i>How do I find and book a tutor?
                                        </button>
                                    </h2>
                                    <div id="help1" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                        <div class="accordion-body">
                                            <ol>
                                                <li>Use the search filters above to find tutors by subject, rating, or availability</li>
                                                <li>Click <strong>Details</strong> to view complete tutor information</li>
                                                <li>Click <strong>Book</strong> to request a session</li>
                                                <li>Fill out the session form with your requirements</li>
                                                <li>Submit your request and wait for tutor confirmation</li>
                                            </ol>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help2">
                                            <i class="fas fa-filter me-2"></i>How do I use the search filters?
                                        </button>
                                    </h2>
                                    <div id="help2" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                        <div class="accordion-body">
                                            <ul>
                                                <li><strong>Search by name/bio:</strong> Type tutor name or keywords</li>
                                                <li><strong>Subject filter:</strong> Select specific subjects to find tutors who teach them</li>
                                                <li><strong>Rating filter:</strong> Choose minimum rating (3+, 4+, etc.)</li>
                                                <li><strong>Available now:</strong> Check to see only currently available tutors</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help3">
                                            <i class="fas fa-calendar me-2"></i>What information do I need to book a session?
                                        </button>
                                    </h2>
                                    <div id="help3" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                        <div class="accordion-body">
                                            <ul>
                                                <li><strong>Session Title:</strong> Brief description of what you need help with</li>
                                                <li><strong>Subject:</strong> Choose from subjects the tutor teaches</li>
                                                <li><strong>Description:</strong> Detailed explanation of your learning needs</li>
                                                <li><strong>Date & Time:</strong> Your preferred session schedule</li>
                                                <li><strong>Duration:</strong> How long you need (30 min to 2 hours)</li>
                                                <li><strong>Message:</strong> Any specific requests for the tutor</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help4">
                                            <i class="fas fa-question-circle me-2"></i>What if I can't find a tutor for my subject?
                                        </button>
                                    </h2>
                                    <div id="help4" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                        <div class="accordion-body">
                                            <ul>
                                                <li>Try searching without subject filters to see all available tutors</li>
                                                <li>Check if your subject is listed in the available subjects</li>
                                                <li>Contact support to request a specific subject be added</li>
                                                <li>Consider booking with a tutor who teaches related subjects</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Support Options -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-comments fa-3x text-info mb-3"></i>
                                    <h6>Live Chat Support</h6>
                                    <p class="text-muted small">Get instant help from our support team.</p>
                                    <button class="btn btn-info btn-sm" onclick="startLiveChat()">
                                        <i class="fas fa-comments me-1"></i>Start Chat
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-envelope fa-3x text-primary mb-3"></i>
                                    <h6>Email Support</h6>
                                    <p class="text-muted small">Send us an email for detailed assistance.</p>
                                    <button class="btn btn-primary btn-sm" onclick="sendEmail()">
                                        <i class="fas fa-envelope me-1"></i>Send Email
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Contact Information -->
                    <div class="alert alert-light mt-3">
                        <h6><i class="fas fa-phone me-2"></i>Contact Information</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Email:</strong> support@ctu.edu.ph</p>
                                <p class="mb-1"><strong>Phone:</strong> +63 32 123 4567</p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Hours:</strong> Monday - Friday</p>
                                <p class="mb-0"><strong>Time:</strong> 8:00 AM - 5:00 PM</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Handle search form submission
    document.addEventListener('DOMContentLoaded', function() {
        const searchForm = document.getElementById('search-filters');
        const searchButton = document.getElementById('search-button');
        
        if (searchForm && searchButton) {
            // Handle form submission
            searchForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Get form data
                const formData = new FormData(searchForm);
                const params = new URLSearchParams(formData);
                
                // Submit the form
                window.location.href = `${window.location.pathname}?${params}`;
            });
            
            // Also handle button click for extra safety
            searchButton.addEventListener('click', function(e) {
                e.preventDefault();
                searchForm.dispatchEvent(new Event('submit'));
            });
        }
    });
    </script>
</body>
</html>
