<?php
/**
 * Quick Test - Show what would happen with 5-minute grace period
 */

require_once 'config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    date_default_timezone_set('Asia/Manila');
    $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
    
    echo "<h2>Quick Auto-Complete Test (5-minute grace period)</h2>";
    echo "<p><strong>Current Time:</strong> " . $now->format('Y-m-d H:i:s T') . "</p>";
    
    // Check for sessions that would be auto-completed
    $stmt = $conn->prepare("
        SELECT id, title, scheduled_date, end_time, status,
               CONCAT(scheduled_date, ' ', end_time) as session_end_datetime
        FROM sessions 
        WHERE status = 'in_progress' 
        AND CONCAT(scheduled_date, ' ', end_time) < DATE_SUB(?, INTERVAL 5 MINUTE)
    ");
    $stmt->execute([$now->format('Y-m-d H:i:s')]);
    $sessions_to_complete = $stmt->fetchAll();
    
    if (empty($sessions_to_complete)) {
        echo "<p style='color: green; font-size: 18px;'>✅ <strong>No sessions need auto-completion right now.</strong></p>";
        echo "<p>This means either:</p>";
        echo "<ul>";
        echo "<li>No sessions are currently 'in_progress'</li>";
        echo "<li>All in_progress sessions are still within their 5-minute grace period</li>";
        echo "</ul>";
    } else {
        echo "<p style='color: red; font-size: 18px;'>⚠️ <strong>" . count($sessions_to_complete) . " sessions would be auto-completed RIGHT NOW:</strong></p>";
        echo "<ul>";
        foreach ($sessions_to_complete as $session) {
            echo "<li><strong>Session #{$session['id']}</strong>: {$session['title']} (Ended: {$session['session_end_datetime']})</li>";
        }
        echo "</ul>";
        echo "<p><strong>To actually complete them, click the button below:</strong></p>";
        echo "<button onclick='runAutoComplete()' style='background: #dc3545; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px;'>Complete These Sessions Now</button>";
    }
    
    // Show all in_progress sessions
    $stmt = $conn->prepare("
        SELECT id, title, scheduled_date, end_time, status,
               CONCAT(scheduled_date, ' ', end_time) as session_end_datetime
        FROM sessions 
        WHERE status = 'in_progress'
        ORDER BY scheduled_date, end_time
    ");
    $stmt->execute();
    $in_progress_sessions = $stmt->fetchAll();
    
    echo "<h3>All In-Progress Sessions:</h3>";
    
    if (empty($in_progress_sessions)) {
        echo "<p>No sessions are currently in progress.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-top: 10px;'>";
        echo "<tr style='background: #f8f9fa;'><th>ID</th><th>Title</th><th>End Time</th><th>Status</th><th>Auto-Complete In</th></tr>";
        
        foreach ($in_progress_sessions as $session) {
            $session_end = new DateTime($session['session_end_datetime'], new DateTimeZone('Asia/Manila'));
            $minutes_until_auto_complete = (($session_end->getTimestamp() + (5 * 60)) - $now->getTimestamp()) / 60;
            
            $would_auto_complete = $minutes_until_auto_complete <= 0;
            $status_color = $would_auto_complete ? 'red' : ($minutes_until_auto_complete <= 5 ? 'orange' : 'green');
            $status_text = $would_auto_complete ? 'NOW' : ($minutes_until_auto_complete <= 5 ? round($minutes_until_auto_complete, 1) . ' min' : 'Safe');
            
            echo "<tr>";
            echo "<td>{$session['id']}</td>";
            echo "<td>{$session['title']}</td>";
            echo "<td>{$session['session_end_datetime']}</td>";
            echo "<td>{$session['status']}</td>";
            echo "<td style='color: {$status_color}; font-weight: bold;'>{$status_text}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<script>
function runAutoComplete() {
    if (confirm('Are you sure you want to auto-complete the overdue sessions?')) {
        fetch('admin/api/run_auto_complete.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Auto-complete completed: ' + data.completed_count + ' sessions processed');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error running auto-complete');
        });
    }
}
</script>

<p><a href="admin/dashboard.php">← Back to Admin Dashboard</a></p>
