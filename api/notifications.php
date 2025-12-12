<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Set headers for Server-Sent Events
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Cache-Control');

// Check if user is logged in
if (!isLoggedIn()) {
    echo "data: {\"error\": \"Not authenticated\"}\n\n";
    exit;
}

$user_id = $_SESSION['user_id'];
$last_id = $_GET['last_id'] ?? 0;

// Function to send notification data
function sendNotification($data) {
    echo "data: " . json_encode($data) . "\n\n";
    ob_flush();
    flush();
}

// Send initial connection message
sendNotification([
    'type' => 'connected',
    'message' => 'Connected to notification stream',
    'timestamp' => time()
]);

// Keep connection alive and check for new notifications
$last_check = time();
$max_execution_time = 300; // 5 minutes max
$start_time = time();

while (true) {
    // Check execution time limit
    if (time() - $start_time > $max_execution_time) {
        sendNotification([
            'type' => 'timeout',
            'message' => 'Connection timeout. Please refresh.'
        ]);
        break;
    }
    
    // Check if client disconnected
    if (connection_aborted()) {
        break;
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Get new notifications since last check
        $stmt = $conn->prepare("
            SELECT id, title, message, type, is_read, created_at 
            FROM notifications 
            WHERE user_id = ? AND id > ? 
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $stmt->execute([$user_id, $last_id]);
        $notifications = $stmt->fetchAll();
        
        if (!empty($notifications)) {
            foreach ($notifications as $notification) {
                sendNotification([
                    'type' => 'notification',
                    'data' => $notification
                ]);
                $last_id = max($last_id, (int)$notification['id']);
            }
        }
        
        // Send heartbeat every 30 seconds
        if (time() - $last_check > 30) {
            sendNotification([
                'type' => 'heartbeat',
                'timestamp' => time()
            ]);
            $last_check = time();
        }
        
        // Flush output to ensure data is sent
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
        
        // Check every 2 seconds
        sleep(2);
        
    } catch (Exception $e) {
        error_log("SSE Notification error: " . $e->getMessage());
        sendNotification([
            'type' => 'error',
            'message' => 'Database error occurred'
        ]);
        // Wait a bit before retrying
        sleep(5);
    }
}
?>
