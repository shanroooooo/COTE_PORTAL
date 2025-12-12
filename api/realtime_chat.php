<?php
/**
 * Real-time Chat API
 * Handles chat message requests
 */

session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../realtime/chat_service.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$chatService = new RealtimeChatService();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'get_chat_history':
            $session_id = (int)($_GET['session_id'] ?? 0);
            $limit = (int)($_GET['limit'] ?? 50);
            $offset = (int)($_GET['offset'] ?? 0);
            
            if ($session_id > 0) {
                $result = $chatService->getChatHistory($session_id, $user_id, $limit, $offset);
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid session ID']);
            }
            break;
            
        case 'get_unread_count':
            $count = $chatService->getUnreadCount($user_id);
            echo json_encode(['success' => true, 'count' => $count]);
            break;
            
        case 'get_read_status':
            $session_id = (int)($_GET['session_id'] ?? 0);
            $message_ids = $_GET['message_ids'] ?? [];
            
            if ($session_id > 0) {
                if (is_string($message_ids)) {
                    $message_ids = json_decode($message_ids, true) ?? [];
                }
                $statuses = $chatService->getMessageReadStatus($session_id, $message_ids);
                echo json_encode(['success' => true, 'read_status' => $statuses]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid session ID']);
            }
            break;
            
        case 'get_user_presence':
            $user_ids = $_GET['user_ids'] ?? [];
            if (is_string($user_ids)) {
                $user_ids = json_decode($user_ids, true) ?? [];
            }
            
            try {
                $db = new Database();
                $conn = $db->getConnection();
                
                if (empty($user_ids)) {
                    echo json_encode(['success' => false, 'message' => 'No user IDs provided']);
                    break;
                }
                
                $placeholders = str_repeat('?,', count($user_ids) - 1) . '?';
                $stmt = $conn->prepare("
                    SELECT user_id, status, last_seen 
                    FROM user_presence 
                    WHERE user_id IN ($placeholders)
                ");
                $stmt->execute($user_ids);
                $presences = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $result = [];
                foreach ($presences as $presence) {
                    $result[$presence['user_id']] = [
                        'status' => $presence['status'],
                        'last_seen' => $presence['last_seen']
                    ];
                }
                
                echo json_encode(['success' => true, 'presences' => $result]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Failed to get presence']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Support both JSON (fetch) and multipart/form-data (file upload) payloads
    $contentType = $_SERVER['CONTENT_TYPE'] ?? ($_SERVER['HTTP_CONTENT_TYPE'] ?? '');
    $rawBody = file_get_contents('php://input');
    $input = json_decode($rawBody, true);

    if (strpos($contentType, 'multipart/form-data') !== false) {
        // File uploads use multipart/form-data, action comes from $_POST
        $action = $_POST['action'] ?? '';
    } else {
        // JSON payload (send_message, typing, etc.)
        $action = $input['action'] ?? '';
    }
    
    switch ($action) {
        case 'send_message':
            $session_id = (int)($input['session_id'] ?? 0);
            $message = $input['message'] ?? '';
            $message_type = $input['message_type'] ?? 'text';
            
            if ($session_id > 0 && !empty($message)) {
                $result = $chatService->sendMessage($session_id, $user_id, $message, $message_type);
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            }
            break;
            
        case 'send_typing_indicator':
            $session_id = (int)($input['session_id'] ?? 0);
            $is_typing = (bool)($input['is_typing'] ?? false);
            
            if ($session_id > 0) {
                // Store typing indicator in database
                try {
                    $db = new Database();
                    $conn = $db->getConnection();
                    
                    // Create typing_indicators table if it doesn't exist
                    $conn->exec("
                        CREATE TABLE IF NOT EXISTS typing_indicators (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            session_id INT NOT NULL,
                            user_id INT NOT NULL,
                            is_typing BOOLEAN DEFAULT FALSE,
                            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            UNIQUE KEY unique_session_user (session_id, user_id),
                            INDEX idx_session_typing (session_id, is_typing, updated_at)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                    ");
                    
                    // Insert or update typing indicator
                    $stmt = $conn->prepare("
                        INSERT INTO typing_indicators (session_id, user_id, is_typing, updated_at)
                        VALUES (?, ?, ?, NOW())
                        ON DUPLICATE KEY UPDATE 
                            is_typing = VALUES(is_typing),
                            updated_at = NOW()
                    ");
                    $stmt->execute([$session_id, $user_id, $is_typing ? 1 : 0]);
                    
                    // Clean up old typing indicators (older than 10 seconds)
                    $conn->exec("
                        DELETE FROM typing_indicators 
                        WHERE updated_at < DATE_SUB(NOW(), INTERVAL 10 SECOND)
                    ");
                    
                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    error_log("Typing indicator error: " . $e->getMessage());
                    echo json_encode(['success' => false, 'message' => 'Failed to update typing indicator']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid session ID']);
            }
            break;
            
        case 'mark_messages_as_read':
            $session_id = (int)($input['session_id'] ?? 0);
            
            if ($session_id > 0) {
                $success = $chatService->markMessagesAsRead($session_id, $user_id);
                echo json_encode(['success' => $success]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid session ID']);
            }
            break;
            
        case 'delete_message':
            $message_id = (int)($input['message_id'] ?? 0);
            
            if ($message_id > 0) {
                $result = $chatService->deleteMessage($message_id, $user_id);
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid message ID']);
            }
            break;
            
        case 'upload_file':
            // For file uploads, data comes from $_POST/$_FILES, not JSON
            $session_id = isset($input['session_id'])
                ? (int)$input['session_id']
                : (int)($_POST['session_id'] ?? 0);
            
            if ($session_id > 0 && isset($_FILES['file'])) {
                $file = $_FILES['file'];
                
                // Check for PHP upload errors first
                if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
                    $errorCode = $file['error'] ?? -1;
                    $errorMessages = [
                        UPLOAD_ERR_INI_SIZE   => 'The uploaded file exceeds the upload_max_filesize directive in    php.ini.',
                        UPLOAD_ERR_FORM_SIZE  => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form.',
                        UPLOAD_ERR_PARTIAL    => 'The uploaded file was only partially uploaded.',
                        UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
                        UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on the server.',
                        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
                        UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the file upload.',
                    ];
                    $msg = $errorMessages[$errorCode] ?? ('Unknown upload error (code '.$errorCode.')');
                    echo json_encode(['success' => false, 'message' => $msg]);
                    exit;
                }
                
                // Validate file
                $maxSize = 10 * 1024 * 1024; // 10MB
                // Allow images, PDF, text, and Word documents (by extension only for reliability)
                $allowedExtensions = ['jpg','jpeg','png','gif','pdf','txt','doc','docx'];
                
                if ($file['size'] > $maxSize) {
                    echo json_encode(['success' => false, 'message' => 'File too large']);
                    exit;
                }
                
                $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                
                if (!in_array($extension, $allowedExtensions)) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'File type not allowed (.'.$extension.')'
                    ]);
                    exit;
                }
                
                // Upload file
                $uploadDir = '../uploads/chat/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $safeName = preg_replace('/[^A-Za-z0-9_\.-]/', '_', $file['name']);
                $fileName = uniqid() . '_' . $safeName;
                $filePath = $uploadDir . $fileName;
                
                $tmpPath = $file['tmp_name'] ?? '';
                if (!$tmpPath) {
                    echo json_encode(['success' => false, 'message' => 'Temporary upload file is missing.']);
                    exit;
                }
                
                $moved = move_uploaded_file($tmpPath, $filePath);
                if (!$moved) {
                    // Fallback to copy in case move_uploaded_file fails in some environments
                    $moved = @copy($tmpPath, $filePath);
                }
                
                if ($moved) {
                    $result = $chatService->sendFileMessage(
                        $session_id, 
                        $user_id, 
                        $file['name'], 
                        $filePath, 
                        $file['size']
                    );
                    echo json_encode($result);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to upload file (could not move to destination).']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>






























