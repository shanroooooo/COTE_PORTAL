<?php
// Start output buffering with a reasonable chunk size
if (ob_get_level() == 0) {
    ob_start('ob_gzhandler');
}

session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Check for CSV export
if (isset($_GET['export_csv']) && $_GET['export_csv'] == '1') {
    // Enable error reporting for debugging
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="report_' . date('Y-m-d') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Disable output buffering
    if (ob_get_level()) ob_end_clean();
    
    // Open output stream
    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel compatibility
    fputs($output, "\xEF\xBB\xBF");
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($output, ['Report Type', 'Metric', 'Value']);
    
    // Get date range from form
    $date_from = $_GET['date_from'] ?? date('Y-m-01');
    $date_to = $_GET['date_to'] ?? date('Y-m-t');
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Get overall statistics for CSV
        $stmt = $conn->prepare("
            SELECT 
                (SELECT COUNT(*) FROM users WHERE role = 'student' AND is_active = TRUE) as total_students,
                (SELECT COUNT(*) FROM users WHERE role = 'tutor' AND is_active = TRUE) as total_tutors,
                (SELECT COUNT(*) FROM users WHERE role = 'tutor' AND is_active = TRUE AND id IN (SELECT user_id FROM tutor_profiles WHERE verification_status = 'approved')) as verified_tutors,
                (SELECT COUNT(*) FROM sessions WHERE status = 'completed') as completed_sessions,
                (SELECT COUNT(*) FROM sessions WHERE scheduled_date >= ? AND scheduled_date <= ?) as period_sessions,
                (SELECT COUNT(*) FROM sessions WHERE status = 'completed' AND scheduled_date >= ? AND scheduled_date <= ?) as period_completed,
                (SELECT IFNULL(SUM(s.duration_minutes * tp.hourly_rate / 60), 0) FROM sessions s INNER JOIN tutor_profiles tp ON s.tutor_id = tp.user_id WHERE s.status = 'completed' AND s.scheduled_date >= ? AND s.scheduled_date <= ?) as total_earnings
        ");
        $stmt->execute([$date_from, $date_to, $date_from, $date_to, $date_from, $date_to]);
        $csv_stats = $stmt->fetch();
        
        // Add stats to CSV
        fputcsv($output, ['General', 'Total Students', $csv_stats['total_students']]);
        fputcsv($output, ['General', 'Total Tutors', $csv_stats['total_tutors']]);
        fputcsv($output, ['General', 'Verified Tutors', $csv_stats['verified_tutors']]);
        fputcsv($output, ['General', 'Total Completed Sessions', $csv_stats['completed_sessions']]);
        fputcsv($output, ['Period', 'Sessions', $csv_stats['period_sessions']]);
        fputcsv($output, ['Period', 'Completed Sessions', $csv_stats['period_completed']]);
        fputcsv($output, ['Period', 'Total Earnings', '₱' . number_format($csv_stats['total_earnings'], 2)]);
        
        // Add monthly trends
        fputcsv($output, []); // Empty row
        fputcsv($output, ['Monthly Trends', 'Month', 'Total', 'Completed', 'Cancelled']);
        
        $stmt = $conn->prepare("
            SELECT 
                DATE_FORMAT(scheduled_date, '%Y-%m') as month,
                COUNT(*) as total_sessions,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_sessions,
                COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_sessions
            FROM sessions 
            WHERE scheduled_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(scheduled_date, '%Y-%m')
            ORDER BY month DESC
        ");
        $stmt->execute();
        while ($row = $stmt->fetch()) {
            fputcsv($output, [
                'Monthly Trend',
                $row['month'],
                $row['total_sessions'],
                $row['completed_sessions'],
                $row['cancelled_sessions']
            ]);
        }
        
        // Add subject popularity
        fputcsv($output, []);
        fputcsv($output, ['Subject Popularity', 'Subject', 'Total Sessions', 'Completed', 'Avg Rating']);
        
        $stmt = $conn->prepare("
            SELECT 
                s.name as subject_name,
                COUNT(*) as session_count,
                COUNT(CASE WHEN se.status = 'completed' THEN 1 END) as completed_count,
                AVG(CASE WHEN se.status = 'completed' THEN se.student_rating END) as avg_rating
            FROM sessions se
            INNER JOIN subjects s ON se.subject_id = s.id
            WHERE se.scheduled_date >= ? AND se.scheduled_date <= ?
            GROUP BY s.id, s.name
            ORDER BY session_count DESC
            LIMIT 10
        ");
        $stmt->execute([$date_from, $date_to]);
        while ($row = $stmt->fetch()) {
            fputcsv($output, [
                'Subject',
                $row['subject_name'],
                $row['session_count'],
                $row['completed_count'],
                number_format($row['avg_rating'], 1)
            ]);
        }
        
        // Add top tutors
        fputcsv($output, []);
        fputcsv($output, ['Top Tutors', 'Tutor', 'Total Sessions', 'Completed', 'Avg Rating', 'Earnings']);
        
        $stmt = $conn->prepare("
            SELECT 
                CONCAT(u.first_name, ' ', u.last_name) as tutor_name,
                COUNT(*) as total_sessions,
                COUNT(CASE WHEN s.status = 'completed' THEN 1 END) as completed_sessions,
                IFNULL(AVG(CASE WHEN s.status = 'completed' THEN s.student_rating END), 0) as avg_rating,
                SUM(CASE WHEN s.status = 'completed' THEN s.duration_minutes * tp.hourly_rate / 60 ELSE 0 END) as total_earnings
            FROM sessions s
            INNER JOIN users u ON s.tutor_id = u.id
            INNER JOIN tutor_profiles tp ON s.tutor_id = tp.user_id
            WHERE s.scheduled_date >= ? AND s.scheduled_date <= ?
            GROUP BY u.id, u.first_name, u.last_name
            ORDER BY completed_sessions DESC, avg_rating DESC
            LIMIT 10
        ");
        $stmt->execute([$date_from, $date_to]);
        while ($row = $stmt->fetch()) {
            fputcsv($output, [
                'Top Tutor',
                $row['tutor_name'],
                $row['total_sessions'],
                $row['completed_sessions'],
                number_format($row['avg_rating'], 1),
                '₱' . number_format($row['total_earnings'], 2)
            ]);
        }
        
        fclose($output);
        exit();
        
    } catch (Exception $e) {
        // Log the error
        error_log('CSV Export Error: ' . $e->getMessage());
        
        // Output error message as CSV
        fputcsv($output, ['Error', 'An error occurred while generating the CSV. Please check the server logs for details.']);
        fclose($output);
        exit();
    }
}

// Get date range for normal page load
$date_from = $_GET['date_from'] ?? date('Y-m-01'); // First day of current month
$date_to = $_GET['date_to'] ?? date('Y-m-t'); // Last day of current month

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get overall statistics
    $stmt = $conn->prepare("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE role = 'student' AND is_active = TRUE) as total_students,
            (SELECT COUNT(*) FROM users WHERE role = 'tutor' AND is_active = TRUE) as total_tutors,
            (SELECT COUNT(*) FROM users WHERE role = 'tutor' AND is_active = TRUE AND id IN (SELECT user_id FROM tutor_profiles WHERE verification_status = 'approved')) as verified_tutors,
            (SELECT COUNT(*) FROM sessions WHERE status = 'completed') as completed_sessions,
            (SELECT COUNT(*) FROM sessions WHERE scheduled_date >= ? AND scheduled_date <= ?) as period_sessions,
            (SELECT COUNT(*) FROM sessions WHERE status = 'completed' AND scheduled_date >= ? AND scheduled_date <= ?) as period_completed,
            (SELECT SUM(s.duration_minutes * tp.hourly_rate / 60) FROM sessions s INNER JOIN tutor_profiles tp ON s.tutor_id = tp.user_id WHERE s.status = 'completed' AND s.scheduled_date >= ? AND s.scheduled_date <= ?) as total_earnings
    ");
    $stmt->execute([$date_from, $date_to, $date_from, $date_to, $date_from, $date_to]);
    $stats = $stmt->fetch();
    
    // Get monthly session trends
    $stmt = $conn->prepare("
        SELECT 
            DATE_FORMAT(scheduled_date, '%Y-%m') as month,
            COUNT(*) as total_sessions,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_sessions,
            COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_sessions
        FROM sessions 
        WHERE scheduled_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(scheduled_date, '%Y-%m')
        ORDER BY month DESC
    ");
    $stmt->execute();
    $monthly_trends = $stmt->fetchAll();
    
    // Get subject popularity
    $stmt = $conn->prepare("
        SELECT 
            s.name as subject_name,
            COUNT(*) as session_count,
            COUNT(CASE WHEN se.status = 'completed' THEN 1 END) as completed_count,
            AVG(CASE WHEN se.status = 'completed' THEN se.student_rating END) as avg_rating
        FROM sessions se
        INNER JOIN subjects s ON se.subject_id = s.id
        WHERE se.scheduled_date >= ? AND se.scheduled_date <= ?
        GROUP BY s.id, s.name
        ORDER BY session_count DESC
        LIMIT 10
    ");
    $stmt->execute([$date_from, $date_to]);
    $subject_stats = $stmt->fetchAll();
    
    // Get top tutors
    $stmt = $conn->prepare("
        SELECT 
            u.first_name, u.last_name,
            COUNT(*) as total_sessions,
            COUNT(CASE WHEN s.status = 'completed' THEN 1 END) as completed_sessions,
            IFNULL(AVG(CASE WHEN s.status = 'completed' THEN s.student_rating END), 0) as avg_rating,
            COALESCE(SUM(CASE WHEN s.status = 'completed' THEN s.duration_minutes * tp.hourly_rate / 60 END), 0) as total_earnings
        FROM sessions s
        INNER JOIN users u ON s.tutor_id = u.id
        INNER JOIN tutor_profiles tp ON s.tutor_id = tp.user_id
        WHERE s.scheduled_date >= ? AND s.scheduled_date <= ?
        GROUP BY u.id, u.first_name, u.last_name
        ORDER BY completed_sessions DESC, avg_rating DESC
        LIMIT 10
    ");
    $stmt->execute([$date_from, $date_to]);
    $top_tutors = $stmt->fetchAll();
    
    // Get recent activity
    $stmt = $conn->prepare("
        SELECT 
            'session' as type,
            s.title as description,
            s.created_at,
            u1.first_name as student_name,
            u2.first_name as tutor_name
        FROM sessions s
        INNER JOIN users u1 ON s.student_id = u1.id
        INNER JOIN users u2 ON s.tutor_id = u2.id
        WHERE s.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        UNION ALL
        SELECT 
            'registration' as type,
            CONCAT('New ', u.role, ' registered') as description,
            u.created_at,
            u.first_name as student_name,
            NULL as tutor_name
        FROM users u
        WHERE u.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY created_at DESC
        LIMIT 20
    ");
    $stmt->execute();
    $recent_activity = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = 'Unable to load report data.';
    $stats = [];
    $monthly_trends = [];
    $subject_stats = [];
    $top_tutors = [];
    $recent_activity = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Modern Dashboard Styles */
        body {
            background: #000000;
            min-height: 100vh;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: white;
        }

        .landing-body {
            background: #000000;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        .landing-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #000000;
            z-index: -2;
        }

        .landing-background::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            z-index: -1;
        }

        .landing-background::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(255, 255, 255, 0.08) 0%, transparent 50%);
            
        }

        .grid-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            z-index: -1;
            animation: gridMove 20s linear infinite;
        }

        @keyframes backgroundShift {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }

        @keyframes gridMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        /* Navigation */
        .navbar-modern {
            background: #000000 !important;
            border-bottom: 1px solid #333333 !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.5) !important;
            padding: 1rem 0;
        }

        /* Force dark navigation - override any other styles */
        .navbar-modern * {
            color: white !important;
        }

        .navbar-modern .navbar-brand-modern {
            color: white !important;
        }

        .navbar-modern .brand-text {
            color: white !important;
        }

        .navbar-brand-modern {
            color: white !important;
            font-weight: 800;
            font-size: 1.5rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .navbar-brand-modern:hover {
            color: rgba(255, 255, 255, 0.8) !important;
            transform: translateY(-2px);
        }

        .ctu-logo-nav {
            height: 40px;
            width: auto;
            margin-right: 12px;
        }

        .brand-text {
            background: linear-gradient(135deg, #ffffff, #cccccc, #999999);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
        }

        .navbar-toggler-modern {
            border: none;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 0.5rem;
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
            margin: 5px 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .nav-link-modern {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600;
            padding: 0.75rem 1rem !important;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: relative;
            margin: 0 0.25rem;
        }

        .nav-link-modern:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .nav-link-modern.active {
            color: white !important;
            background: rgba(255, 255, 255, 0.15);
            font-weight: 700;
        }

        .dropdown-menu {
            background: #2d2d2d;
            border: 1px solid #444444;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.6);
            padding: 0.5rem;
        }

        .dropdown-header {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 0.5rem 1rem;
            background: #333333;
            border-radius: 8px;
            margin-bottom: 0.25rem;
        }

        .dropdown-item {
            color: rgba(255, 255, 255, 0.9) !important;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .dropdown-item:hover {
            background: #444444 !important;
            color: white !important;
            transform: translateX(5px);
        }

        .dropdown-item.active {
            background: rgba(255, 255, 255, 0.2) !important;
            color: white !important;
        }

        /* Dashboard Container */
        .dashboard-container {
            padding-top: 100px;
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }

        /* Welcome Section */
        .dashboard-welcome-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
        }

        .dashboard-welcome-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
            z-index: -1;
        }

        .welcome-title-modern {
            background: linear-gradient(135deg, #ffffff, #cccccc, #999999);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }

        .welcome-subtitle-modern {
            color: rgba(255, 255, 255, 0.8);
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 0;
        }

        /* Content Cards */
        .content-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .content-card-modern:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-5px);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.4);
        }

        .content-card-modern .card-header {
            background: rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1.5rem;
        }

        .content-card-modern .card-header h5 {
            color: white;
            font-weight: 800;
            margin: 0;
            font-size: 1.3rem;
        }

        .content-card-modern .card-header h5 i {
            color: rgba(255, 255, 255, 0.9);
            margin-right: 0.75rem;
        }

        .content-card-modern .card-body {
            padding: 2rem;
        }

        /* Stats Cards */
        .stat-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card-modern:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-5px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }

        .stat-card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
            z-index: -1;
        }

        .stat-card-modern i {
            font-size: 2.5rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 1rem;
            display: block;
        }

        .stat-card-modern h3 {
            color: white;
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .stat-card-modern small {
            color: rgba(255, 255, 255, 0.8);
            font-weight: 600;
            font-size: 1rem;
        }

        /* Metric Cards */
        .metric-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin: 0 auto 1rem;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .metric-value {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            color: white;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .metric-label {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
            font-weight: 600;
        }

        /* Buttons */
        .btn-modern-dashboard {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.1));
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            font-weight: 700;
            padding: 0.875rem 1.5rem;
            border-radius: 12px;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .btn-modern-dashboard:hover {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.3), rgba(255, 255, 255, 0.2));
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }

        /* Form Controls */
        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 12px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
            box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.25);
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .form-label {
            color: white;
            font-weight: 700;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.75rem;
        }

        .form-label i {
            color: rgba(255, 255, 255, 0.9);
            margin-right: 0.5rem;
        }

        /* Breadcrumb */
        .breadcrumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 0.75rem 1rem;
            backdrop-filter: blur(10px);
        }

        .breadcrumb-item a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-weight: 600;
        }

        .breadcrumb-item.active {
            color: white;
            font-weight: 700;
        }

        .breadcrumb-item i {
            color: rgba(255, 255, 255, 0.8);
            margin-right: 0.25rem;
        }

        /* Timeline */
        .timeline {
            position: relative;
            padding: 15px 15px 5px 35px;
        }

        .timeline-item {
            position: relative;
            padding-bottom: 15px;
            margin-bottom: 15px;
            border-left: 2px solid #2d2d2d;
            padding-left: 25px;
            background: #1a1a1a;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .timeline-item:hover {
            background: #222;
            transform: translateX(5px);
        }

        .timeline-marker {
            position: absolute;
            left: -30px;
            top: 10px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 12px;
            border: 2px solid #1a1a1a;
            box-shadow: 0 0 0 2px rgba(255,255,255,0.1);
            background: rgba(0, 123, 255, 0.8) !important;
            border-color: rgba(0, 123, 255, 0.3) !important;
        }

        .timeline-marker.bg-success {
            background: rgba(40, 167, 69, 0.8) !important;
            border-color: rgba(40, 167, 69, 0.3) !important;
        }

        .timeline-content {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
            padding: 1rem 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .timeline-content:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateX(5px);
        }

        .timeline-content h6 {
            color: white;
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }

        .timeline-content p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
            font-weight: 500;
        }

        .timeline-content small {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.85rem;
            font-weight: 600;
        }

        /* Progress Bars */
        .progress {
            height: 8px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.1);
        }

        .progress-bar {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.3) 0%, rgba(255, 255, 255, 0.2) 100%);
            border-radius: 10px;
        }

        /* Table Styling */
        .table-responsive {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: rgba(255, 255, 255, 0.15);
            border: none;
            font-weight: 800;
            color: white;
            padding: 1.25rem;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        .table tbody tr {
            background: rgba(255, 255, 255, 0.03);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: scale(1.01);
        }

        .table tbody tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.05);
        }

        .table tbody td {
            padding: 1.25rem;
            vertical-align: middle;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 0.95rem;
            color: rgba(255, 255, 255, 0.95);
        }

        /* Badge Styling */
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.8rem;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .badge .fas {
            filter: drop-shadow(0 1px 1px rgba(0,0,0,0.3));
        }
        
        .badge.bg-warning {
            color: #000 !important;
        }
        
        .badge.bg-warning .fas {
            color: #000 !important;
        }

        .badge.bg-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 50%, #1d4ed8 100%) !important;
            color: white !important;
            border: 1px solid rgba(59, 130, 246, 0.3);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        /* Chart Container */
        .chart-container {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Enhanced Text Readability */
        body {
            color: white !important;
        }

        .dashboard-container {
            color: white !important;
        }

        .dashboard-container * {
            color: inherit;
        }

        h1, h2, h3, h4, h5, h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        p, span, div, a, button, label, small {
            color: white !important;
        }

        .text-muted, .text-secondary, .text-light {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600 !important;
        }

        .text-primary {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 700 !important;
        }

        .text-success {
            color: rgba(40, 167, 69, 0.9) !important;
            font-weight: 700 !important;
        }

        .text-info {
            color: rgba(23, 162, 184, 0.9) !important;
            font-weight: 700 !important;
        }

        .text-warning {
            color: rgba(255, 193, 7, 0.9) !important;
            font-weight: 700 !important;
        }

        strong {
            color: white !important;
            font-weight: 800 !important;
        }

        /* Star Ratings */
        .fa-star.text-warning {
            color: rgba(255, 193, 7, 0.9) !important;
        }

        .fa-star.text-muted {
            color: rgba(255, 255, 255, 0.4) !important;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard-container {
                padding-top: 80px;
            }
            
            .welcome-title-modern {
                font-size: 1.5rem;
            }
            
            .content-card-modern .card-body {
                padding: 1.5rem;
            }

            .table thead th,
            .table tbody td {
                padding: 0.75rem;
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body class="landing-body">
    <!-- Animated Background -->
    <div class="landing-background"></div>
    <div class="grid-overlay"></div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-modern fixed-top">
        <div class="container-fluid">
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
                    <li class="nav-item dropdown">
                        <a class="nav-link-modern dropdown-toggle" href="#" id="usersDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-users me-1"></i>Users
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="users.php"><i class="fas fa-users me-2"></i>Manage Users</a></li>
                            <li><a class="dropdown-item" href="view_availability.php"><i class="fas fa-calendar-alt me-2"></i>View Availability</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="tutor_verification.php">
                            <i class="fas fa-user-check me-1"></i>Verification
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="sessions.php">
                            <i class="fas fa-calendar-alt me-1"></i>Sessions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern active" href="reports.php">
                            <i class="fas fa-chart-bar me-1"></i>Reports
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link-modern dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider">
                            <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid dashboard-container">
        <!-- Welcome Section -->
        <div class="dashboard-welcome-modern">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a></li>
                    <li class="breadcrumb-item active">Reports & Analytics</li>
                </ol>
            </nav>
            
            <!-- Page Title -->
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="welcome-title-modern mb-2">
                        <i class="fas fa-chart-bar me-3"></i>Reports & Analytics
                    </h1>
                    <p class="welcome-subtitle-modern mb-0">Comprehensive insights into platform performance</p>
                </div>
                <div class="text-end">
                    <div class="stat-card-modern d-inline-block" style="width: auto; padding: 1.5rem;">
                        <h3 class="mb-1"><?php echo date('M Y'); ?></h3>
                        <small>Current Period</small>
                    </div>
                </div>
            </div>
        </div>
        <!-- Date Range Filter -->
        <div class="content-card-modern mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-calendar-alt me-2"></i>Report Period
                </h5>
            </div>
            <div class="card-body">
                <form method="GET" id="reportForm" class="row g-3">
                    <div class="col-md-4">
                        <label for="date_from" class="form-label"><i class="fas fa-calendar me-1"></i>From Date</label>
                        <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="date_to" class="form-label"><i class="fas fa-calendar me-1"></i>To Date</label>
                        <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-modern-dashboard">
                                <i class="fas fa-chart-line me-2"></i>Generate Report
                            </button>
                            <button type="button" onclick="exportToCSV()" class="btn btn-outline-light">
                                <i class="fas fa-file-csv me-2"></i>Export to CSV
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Key Metrics -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card-modern">
                    <i class="fas fa-users"></i>
                    <h3><?php echo $stats['total_students'] ?? 0; ?></h3>
                    <small>Total Students</small>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card-modern">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <h3><?php echo $stats['verified_tutors'] ?? 0; ?></h3>
                    <small>Verified Tutors</small>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card-modern">
                    <i class="fas fa-graduation-cap"></i>
                    <h3><?php echo $stats['period_completed'] ?? 0; ?></h3>
                    <small>Sessions Completed</small>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card-modern">
                    <i class="fas fa-peso-sign"></i>
                    <h3>₱<?php echo number_format($stats['total_earnings'] ?? 0, 2); ?></h3>
                    <small>Total Earnings</small>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Monthly Trends Chart -->
            <div class="col-lg-8 mb-4">
                <div class="content-card-modern">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-line me-2"></i>Monthly Session Trends
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="trendsChart" height="300"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Subject Popularity -->
            <div class="col-lg-4 mb-4">
                <div class="content-card-modern">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-book me-2"></i>Subject Popularity
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($subject_stats)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-book fa-3x mb-3"></i>
                                <h6>No data available</h6>
                            </div>
                        <?php else: ?>
                            <?php foreach ($subject_stats as $subject): ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h6 class="mb-0"><?php echo htmlspecialchars($subject['subject_name']); ?></h6>
                                        <span class="badge bg-primary"><?php echo $subject['session_count']; ?></span>
                                    </div>
                                    <div class="progress mb-1">
                                        <?php 
                                        $max_sessions = max(array_column($subject_stats, 'session_count'));
                                        $percentage = $max_sessions > 0 ? ($subject['session_count'] / $max_sessions) * 100 : 0;
                                        ?>
                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <small class="text-muted">
                                        <?php echo $subject['completed_count']; ?> completed • 
                                        Avg Rating: <?php echo $subject['avg_rating'] ? number_format($subject['avg_rating'], 1) : 'N/A'; ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Top Tutors -->
            <div class="col-lg-6 mb-4">
                <div class="content-card-modern">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-trophy me-2"></i>Top Tutors
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($top_tutors)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-trophy fa-3x mb-3 text-muted"></i>
                                <h6 class="text-muted">No data available</h6>
                            </div>
                        <?php else: ?>
                            <div class="timeline">
                                <?php foreach ($top_tutors as $tutor): 
                                    $rating = $tutor['avg_rating'] ?? 0;
                                    $ratingColor = $rating >= 4.5 ? 'success' : ($rating >= 3.5 ? 'primary' : 'warning');
                                ?>
                                <div class="timeline-item">
                                    <div class="timeline-marker bg-<?php echo $ratingColor; ?>">
                                        <i class="fas fa-user-tie text-white"></i>
                                    </div>
                                    <div class="timeline-content">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <h6 class="mb-0"><?php echo htmlspecialchars($tutor['first_name'] . ' ' . $tutor['last_name']); ?></h6>
                                            <div>
                                                <span class="badge bg-<?php echo $ratingColor; ?> bg-opacity-20 text-<?php echo $ratingColor; ?> me-2">
                                                    <?php echo number_format($rating, 1); ?> <i class="fas fa-star"></i>
                                                </span>
                                                <span class="badge bg-primary bg-opacity-20 text-primary">
                                                    ₱<?php echo number_format($tutor['total_earnings'] ?? 0, 2); ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between text-muted small">
                                            <span><?php echo $tutor['completed_sessions'] ?? 0; ?> completed sessions</span>
                                            <span><?php echo $tutor['total_sessions'] ?? 0; ?> total</span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="col-lg-6 mb-4">
                <div class="content-card-modern">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-history me-2"></i>Recent Activity
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_activity)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-history fa-3x mb-3"></i>
                                <h6>No recent activity</h6>
                            </div>
                        <?php else: ?>
                            <div class="timeline">
                                <?php foreach ($recent_activity as $activity): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-<?php echo $activity['type'] === 'session' ? 'primary' : 'success'; ?>"></div>
                                        <div class="timeline-content">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($activity['description']); ?></h6>
                                                    <?php if ($activity['type'] === 'session'): ?>
                                                        <p class="mb-1 text-muted">
                                                            <i class="fas fa-user me-1"></i>
                                                            <?php echo htmlspecialchars($activity['student_name']); ?>
                                                            <span class="mx-2">•</span>
                                                            <i class="fas fa-chalkboard-teacher me-1"></i>
                                                            <?php echo htmlspecialchars($activity['tutor_name']); ?>
                                                        </p>
                                                    <?php endif; ?>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo formatDate($activity['created_at'], 'M d, g:i A'); ?>
                                                </small>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>
    function exportToCSV() {
        // Get the form
        const form = document.getElementById('reportForm');
        
        // Create a hidden input for export_csv
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'export_csv';
        input.value = '1';
        
        // Add it to the form
        form.appendChild(input);
        
        // Open in new tab
        form.target = '_blank';
        
        // Submit the form
        form.submit();
        
        // Reset form
        form.removeChild(input);
        form.target = '';
    }
    </script>
    <script>
        // Modern UI Enhancements
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to cards
            const cards = document.querySelectorAll('.content-card-modern, .stat-card-modern');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add hover effects to buttons
            const buttons = document.querySelectorAll('.btn-modern-dashboard');
            buttons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px)';
                });
                button.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add active navigation state
            const currentPage = window.location.pathname.split('/').pop();
            const navLinks = document.querySelectorAll('.nav-link-modern');
            navLinks.forEach(link => {
                if (link.getAttribute('href') === currentPage) {
                    link.classList.add('active');
                }
            });

            // Mobile navigation improvements
            const navbarToggler = document.querySelector('.navbar-toggler-modern');
            const navbarCollapse = document.querySelector('.navbar-collapse');
            
            if (navbarToggler && navbarCollapse) {
                navbarToggler.addEventListener('click', function() {
                    navbarCollapse.classList.toggle('show');
                });
            }
        });

        // Monthly Trends Chart
        const trendsData = <?php echo json_encode($monthly_trends); ?>;
        const months = trendsData.map(item => {
            const date = new Date(item.month + '-01');
            return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
        }).reverse();
        
        const totalSessions = trendsData.map(item => item.total_sessions).reverse();
        const completedSessions = trendsData.map(item => item.completed_sessions).reverse();
        const cancelledSessions = trendsData.map(item => item.cancelled_sessions).reverse();
        
        const ctx = document.getElementById('trendsChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Total Sessions',
                    data: totalSessions,
                    borderColor: 'rgba(255, 255, 255, 0.8)',
                    backgroundColor: 'rgba(255, 255, 255, 0.1)',
                    tension: 0.1,
                    fill: true
                }, {
                    label: 'Completed',
                    data: completedSessions,
                    borderColor: 'rgba(40, 167, 69, 0.8)',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.1,
                    fill: true
                }, {
                    label: 'Cancelled',
                    data: cancelledSessions,
                    borderColor: 'rgba(220, 53, 69, 0.8)',
                    backgroundColor: 'rgba(220, 53, 69, 0.1)',
                    tension: 0.1,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: 'rgba(255, 255, 255, 0.9)',
                            font: {
                                size: 12,
                                weight: '600'
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.8)',
                            font: {
                                size: 11,
                                weight: '500'
                            }
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            color: 'rgba(255, 255, 255, 0.8)',
                            font: {
                                size: 11,
                                weight: '500'
                            }
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        }
                    }
                }
            }
        });
    </script>

</body>
</html>

