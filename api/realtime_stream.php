<?php
/**
 * Server-Sent Events (SSE) Stream for Real-time Chat
 * No WebSocket server needed - works with standard PHP/Apache
 */

session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    exit;
}

$user_id = $_SESSION['user_id'];
$session_id = (int)($_GET['session_id'] ?? 0);

if ($session_id <= 0) {
    http_response_code(400);
    exit;
}

// Verify user has access to this session
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("
        SELECT 1 FROM sessions 
        WHERE id = ? AND (student_id = ? OR tutor_id = ?)
    ");
    $stmt->execute([$session_id, $user_id, $user_id]);
    
    if (!$stmt->fetch()) {
        http_response_code(403);
        exit;
    }
} catch (Exception $e) {
    http_response_code(500);
    exit;
}

// IMPORTANT: release the PHP session lock so other requests (like send_message)
// are not blocked while this long-running SSE script is active.
// Without this, every POST to api/realtime_chat.php would wait indefinitely.
session_write_close();

// Set headers for SSE
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // Disable nginx buffering

// Prevent output buffering
if (ob_get_level()) {
    ob_end_clean();
}

// Send initial connection message
echo "data: " . json_encode(['type' => 'connected', 'message' => 'Stream connected']) . "\n\n";
flush();

// Track last message ID to only send new messages
$last_message_id = (int)($_GET['last_id'] ?? 0);
$last_activity = time();
$last_typing_check = 0;

// Keep connection alive and check for new messages
while (true) {
    // Check if client is still connected (every 5 seconds)
    if (connection_aborted()) {
        break;
    }
    
    try {
        // Get new messages since last check
        $stmt = $conn->prepare("
            SELECT cm.*, u.first_name, u.last_name, u.role, u.profile_image
            FROM chat_messages cm
            INNER JOIN users u ON cm.user_id = u.id
            WHERE cm.session_id = ? 
            AND cm.id > ?
            ORDER BY cm.created_at ASC
            LIMIT 10
        ");
        $stmt->execute([$session_id, $last_message_id]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($messages as $msg) {
            $last_message_id = max($last_message_id, $msg['id']);
            
            // Format message
            $messageData = [
                'type' => 'chat_message',
                'message_id' => $msg['id'],
                'session_id' => $session_id,
                'user_id' => $msg['user_id'],
                'user_name' => $msg['first_name'] . ' ' . $msg['last_name'],
                'user_role' => $msg['role'],
                'profile_image' => $msg['profile_image'],
                'message' => $msg['message'],
                'message_type' => $msg['message_type'],
                'file_name' => $msg['file_name'],
                'file_path' => $msg['file_path'],
                'file_size' => $msg['file_size'],
                'timestamp' => strtotime($msg['created_at']),
                'formatted_time' => date('H:i', strtotime($msg['created_at']))
            ];
            
            // Send message via SSE
            echo "data: " . json_encode($messageData) . "\n\n";
            flush();
            
            // Mark message as read if it's from another user
            if ($msg['user_id'] != $user_id && !$msg['is_read']) {
                $updateStmt = $conn->prepare("
                    UPDATE chat_messages 
                    SET is_read = TRUE 
                    WHERE id = ?
                ");
                $updateStmt->execute([$msg['id']]);
                
                // Send read receipt
                $readReceipt = [
                    'type' => 'read_receipt',
                    'session_id' => $session_id,
                    'user_id' => $user_id,
                    'message_id' => $msg['id'],
                    'timestamp' => time()
                ];
                echo "data: " . json_encode($readReceipt) . "\n\n";
                flush();
            }
        }
        
        // Check for typing indicators (every 2 seconds to reduce DB load)
        if (time() - $last_typing_check >= 2) {
            try {
                // Check if typing_indicators table exists, if not create it
                $tableCheck = $conn->query("SHOW TABLES LIKE 'typing_indicators'");
                if ($tableCheck && $tableCheck->fetch()) {
                    $stmt = $conn->prepare("
                        SELECT ti.*, u.first_name, u.last_name, u.role
                        FROM typing_indicators ti
                        INNER JOIN users u ON ti.user_id = u.id
                        WHERE ti.session_id = ? 
                        AND ti.user_id != ?
                        AND ti.is_typing = 1
                        AND ti.updated_at > DATE_SUB(NOW(), INTERVAL 5 SECOND)
                    ");
                    $stmt->execute([$session_id, $user_id]);
                    $typingUser = $stmt->fetch();
                    
                    if ($typingUser) {
                        $typingData = [
                            'type' => 'typing_indicator',
                            'session_id' => $session_id,
                            'user_id' => $typingUser['user_id'],
                            'user_name' => $typingUser['first_name'] . ' ' . $typingUser['last_name'],
                            'user_role' => $typingUser['role'],
                            'is_typing' => true,
                            'timestamp' => time()
                        ];
                        echo "data: " . json_encode($typingData) . "\n\n";
                        flush();
                    }
                }
            } catch (Exception $e) {
                // Table might not exist, ignore
            }
            $last_typing_check = time();
        }
        
        // Send heartbeat every 30 seconds to keep connection alive
        if (time() - $last_activity >= 30) {
            echo "data: " . json_encode(['type' => 'heartbeat', 'timestamp' => time()]) . "\n\n";
            flush();
            $last_activity = time();
        }
        
    } catch (Exception $e) {
        error_log("SSE Stream Error: " . $e->getMessage());
        echo "data: " . json_encode(['type' => 'error', 'message' => 'Stream error']) . "\n\n";
        flush();
    }
    
    // Sleep for 1 second before checking again
    sleep(1);
}

