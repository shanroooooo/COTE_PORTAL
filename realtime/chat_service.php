<?php
/**
 * Real-time Chat Service
 * Handles live chat between students and tutors
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

class RealtimeChatService {
    private $db;

    public function __construct() {
        $this->db = new Database();
        $this->ensureChatSchema();
    }

    /**
     * Ensure chat tables exist (for deployments where realtime schema wasn't imported)
     */
    private function ensureChatSchema() {
        try {
            $conn = $this->db->getConnection();
            
            // Check if table already exists
            $stmt = $conn->query("SHOW TABLES LIKE 'chat_messages'");
            if ($stmt && $stmt->fetch()) {
                return;
            }
            
            $createSql = "
                CREATE TABLE chat_messages (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    session_id INT NOT NULL,
                    user_id INT NOT NULL,
                    message TEXT NOT NULL,
                    message_type ENUM('text', 'file', 'image', 'system') DEFAULT 'text',
                    file_name VARCHAR(255),
                    file_path VARCHAR(500),
                    file_size INT,
                    is_read BOOLEAN DEFAULT FALSE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_session_created (session_id, created_at),
                    INDEX idx_user_unread (user_id, is_read)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";
            
            try {
                $conn->exec($createSql);
                
                // Add foreign keys separately to avoid engine mismatch issues
                $conn->exec("
                    ALTER TABLE chat_messages 
                    ADD CONSTRAINT fk_chat_session 
                        FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE,
                    ADD CONSTRAINT fk_chat_user 
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
                ");
            } catch (Exception $primaryException) {
                // If FK creation fails (e.g., referenced tables use MyISAM), retry without constraints
                if (stripos($primaryException->getMessage(), 'foreign key') !== false) {
                    error_log('Chat schema FK creation failed, creating table without constraints: ' . $primaryException->getMessage());
                    $conn->exec("DROP TABLE IF EXISTS chat_messages");
                    $conn->exec("
                        CREATE TABLE chat_messages (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            session_id INT NOT NULL,
                            user_id INT NOT NULL,
                            message TEXT NOT NULL,
                            message_type ENUM('text', 'file', 'image', 'system') DEFAULT 'text',
                            file_name VARCHAR(255),
                            file_path VARCHAR(500),
                            file_size INT,
                            is_read BOOLEAN DEFAULT FALSE,
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            INDEX idx_session_created (session_id, created_at),
                            INDEX idx_user_unread (user_id, is_read)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");
                } else {
                    throw $primaryException;
                }
            }
        } catch (Exception $e) {
            error_log('Failed to ensure chat schema: ' . $e->getMessage());
        }
    }

    /**
     * Send chat message
     */
    public function sendMessage($sessionId, $userId, $message, $messageType = 'text') {
        try {
            $conn = $this->db->getConnection();
            
            // Verify user has access to this session
            $stmt = $conn->prepare("
                SELECT s.*, u.role, u.first_name, u.last_name
                FROM sessions s
                INNER JOIN users u ON (s.student_id = u.id OR s.tutor_id = u.id)
                WHERE s.id = ? AND u.id = ?
            ");
            $stmt->execute([$sessionId, $userId]);
            $session = $stmt->fetch();

            if (!$session) {
                return ['success' => false, 'message' => 'Access denied'];
            }

            // Save message to database
            $stmt = $conn->prepare("
                INSERT INTO chat_messages (session_id, user_id, message, message_type, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$sessionId, $userId, $message, $messageType]);
            $messageId = $conn->lastInsertId();

            // Get user details
            $stmt = $conn->prepare("
                SELECT first_name, last_name, role, profile_image
                FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            // Prepare real-time message
            $realtimeMessage = [
                'type' => 'chat_message',
                'message_id' => $messageId,
                'session_id' => $sessionId,
                'user_id' => $userId,
                'user_name' => $user['first_name'] . ' ' . $user['last_name'],
                'user_role' => $user['role'],
                'profile_image' => $user['profile_image'],
                'message' => $message,
                'message_type' => $messageType,
                'timestamp' => time(),
                'formatted_time' => date('H:i', time())
            ];

            // Send notification to the other user in the session
            try {
                $stmt = $conn->prepare("
                    SELECT student_id, tutor_id 
                    FROM sessions 
                    WHERE id = ?
                ");
                $stmt->execute([$sessionId]);
                $session = $stmt->fetch();
                
                if ($session) {
                    // Determine who to notify (the other person in the session)
                    $recipientId = ($session['student_id'] == $userId) ? $session['tutor_id'] : $session['student_id'];
                    
                    // Get recipient name for notification
                    $stmt = $conn->prepare("
                        SELECT first_name, last_name 
                        FROM users 
                        WHERE id = ?
                    ");
                    $stmt->execute([$recipientId]);
                    $recipient = $stmt->fetch();
                    
                    if ($recipient) {
                        $senderName = $user['first_name'] . ' ' . $user['last_name'];
                        $notificationTitle = 'New Message';
                        $notificationMessage = $senderName . ': ' . (strlen($message) > 50 ? substr($message, 0, 50) . '...' : $message);
                        
                        // Send notification
                        sendNotification(
                            $recipientId,
                            $notificationTitle,
                            $notificationMessage,
                            'info',
                            $sessionId,
                            'chat_message'
                        );
                    }
                }
            } catch (Exception $e) {
                error_log("Notification error: " . $e->getMessage());
                // Don't fail message sending if notification fails
            }

            return [
                'success' => true,
                'message_id' => $messageId,
                'realtime_data' => $realtimeMessage
            ];

        } catch (Exception $e) {
            error_log("Chat message error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to send message. ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get chat history for a session
     */
    public function getChatHistory($sessionId, $userId, $limit = 50, $offset = 0) {
        try {
            $conn = $this->db->getConnection();
            
            // Verify user has access to this session
            $stmt = $conn->prepare("
                SELECT 1 FROM sessions 
                WHERE id = ? AND (student_id = ? OR tutor_id = ?)
            ");
            $stmt->execute([$sessionId, $userId, $userId]);
            
            if (!$stmt->fetch()) {
                return ['success' => false, 'message' => 'Access denied'];
            }

            // Get chat messages
            $stmt = $conn->prepare("
                SELECT cm.*, u.first_name, u.last_name, u.role, u.profile_image
                FROM chat_messages cm
                INNER JOIN users u ON cm.user_id = u.id
                WHERE cm.session_id = ?
                ORDER BY cm.created_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$sessionId, $limit, $offset]);
            $messages = $stmt->fetchAll();

            // Format messages
            $formattedMessages = array_map(function($msg) {
                return [
                    'id' => $msg['id'],
                    'user_id' => $msg['user_id'],
                    'user_name' => $msg['first_name'] . ' ' . $msg['last_name'],
                    'user_role' => $msg['role'],
                    'profile_image' => $msg['profile_image'],
                    'message' => $msg['message'],
                    'message_type' => $msg['message_type'],
                    'timestamp' => strtotime($msg['created_at']),
                    'formatted_time' => date('H:i', strtotime($msg['created_at'])),
                    'formatted_date' => date('M d, Y', strtotime($msg['created_at']))
                ];
            }, $messages);

            return [
                'success' => true,
                'messages' => array_reverse($formattedMessages)
            ];

        } catch (Exception $e) {
            error_log("Get chat history error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to load chat history'];
        }
    }

    /**
     * Send typing indicator
     */
    public function sendTypingIndicator($sessionId, $userId, $isTyping) {
        try {
            $conn = $this->db->getConnection();
            
            // Verify user has access to this session
            $stmt = $conn->prepare("
                SELECT 1 FROM sessions 
                WHERE id = ? AND (student_id = ? OR tutor_id = ?)
            ");
            $stmt->execute([$sessionId, $userId, $userId]);
            
            if (!$stmt->fetch()) {
                return false;
            }

            // Get user details
            $stmt = $conn->prepare("
                SELECT first_name, last_name, role
                FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if (!$user) {
                return false;
            }

            // Typing indicators are handled client-side via polling or can be stored in a separate table
            // For now, we'll just return success
            // In a full implementation, you could store typing status in a database table
            
            return true;

        } catch (Exception $e) {
            error_log("Typing indicator error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send file message
     */
    public function sendFileMessage($sessionId, $userId, $fileName, $filePath, $fileSize) {
        try {
            $conn = $this->db->getConnection();
            
            // Verify user has access to this session
            $stmt = $conn->prepare("
                SELECT 1 FROM sessions 
                WHERE id = ? AND (student_id = ? OR tutor_id = ?)
            ");
            $stmt->execute([$sessionId, $userId, $userId]);
            
            if (!$stmt->fetch()) {
                return ['success' => false, 'message' => 'Access denied'];
            }

            // Save file message to database
            $stmt = $conn->prepare("
                INSERT INTO chat_messages (session_id, user_id, message, message_type, file_name, file_path, file_size, created_at) 
                VALUES (?, ?, ?, 'file', ?, ?, ?, NOW())
            ");
            $stmt->execute([$sessionId, $userId, $fileName, $fileName, $filePath, $fileSize]);
            $messageId = $conn->lastInsertId();

            // Get user details
            $stmt = $conn->prepare("
                SELECT first_name, last_name, role, profile_image
                FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            // Prepare real-time message
            $realtimeMessage = [
                'type' => 'chat_message',
                'message_id' => $messageId,
                'session_id' => $sessionId,
                'user_id' => $userId,
                'user_name' => $user['first_name'] . ' ' . $user['last_name'],
                'user_role' => $user['role'],
                'profile_image' => $user['profile_image'],
                'message' => $fileName,
                'message_type' => 'file',
                'file_name' => $fileName,
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'timestamp' => time(),
                'formatted_time' => date('H:i', time())
            ];

            return [
                'success' => true,
                'message_id' => $messageId,
                'realtime_data' => $realtimeMessage
            ];

        } catch (Exception $e) {
            error_log("File message error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to send file'];
        }
    }

    /**
     * Mark messages as read
     */
    public function markMessagesAsRead($sessionId, $userId) {
        try {
            $conn = $this->db->getConnection();
            
            // Mark all messages in this session as read for this user
            $stmt = $conn->prepare("
                UPDATE chat_messages 
                SET is_read = TRUE 
                WHERE session_id = ? AND user_id != ? AND is_read = FALSE
            ");
            $stmt->execute([$sessionId, $userId]);
            
            // Get user details for broadcast
            $stmt = $conn->prepare("
                SELECT first_name, last_name, role
                FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            // Read receipts are handled via SSE stream automatically
            return true;

        } catch (Exception $e) {
            error_log("Mark messages as read error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get read status for messages
     */
    public function getMessageReadStatus($sessionId, $messageIds = []) {
        try {
            $conn = $this->db->getConnection();
            
            if (empty($messageIds)) {
                // Get all unread message IDs for this session
                $stmt = $conn->prepare("
                    SELECT id, is_read 
                    FROM chat_messages 
                    WHERE session_id = ?
                    ORDER BY created_at DESC
                    LIMIT 100
                ");
                $stmt->execute([$sessionId]);
            } else {
                $placeholders = str_repeat('?,', count($messageIds) - 1) . '?';
                $stmt = $conn->prepare("
                    SELECT id, is_read 
                    FROM chat_messages 
                    WHERE session_id = ? AND id IN ($placeholders)
                ");
                $stmt->execute(array_merge([$sessionId], $messageIds));
            }
            
            $statuses = [];
            while ($row = $stmt->fetch()) {
                $statuses[$row['id']] = (bool)$row['is_read'];
            }
            
            return $statuses;
        } catch (Exception $e) {
            error_log("Get read status error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get unread message count for user
     */
    public function getUnreadCount($userId) {
        try {
            $conn = $this->db->getConnection();
            
            $stmt = $conn->prepare("
                SELECT COUNT(*) as count
                FROM chat_messages cm
                INNER JOIN sessions s ON cm.session_id = s.id
                WHERE (s.student_id = ? OR s.tutor_id = ?) 
                AND cm.user_id != ? 
                AND cm.is_read = FALSE
            ");
            $stmt->execute([$userId, $userId, $userId]);
            $result = $stmt->fetch();
            
            return $result['count'] ?? 0;

        } catch (Exception $e) {
            error_log("Get unread count error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Delete a message (only by the sender)
     */
    public function deleteMessage($messageId, $userId) {
        try {
            $conn = $this->db->getConnection();
            
            // Verify message exists and belongs to the user
            $stmt = $conn->prepare("
                SELECT cm.*, s.student_id, s.tutor_id
                FROM chat_messages cm
                INNER JOIN sessions s ON cm.session_id = s.id
                WHERE cm.id = ? AND cm.user_id = ?
            ");
            $stmt->execute([$messageId, $userId]);
            $message = $stmt->fetch();
            
            if (!$message) {
                return ['success' => false, 'message' => 'Message not found or access denied'];
            }

            // Verify user has access to this session
            if ($message['student_id'] != $userId && $message['tutor_id'] != $userId) {
                return ['success' => false, 'message' => 'Access denied'];
            }

            // Delete associated file if it exists
            if ($message['message_type'] === 'file' && !empty($message['file_path'])) {
                $filePath = '../' . $message['file_path'];
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
            }

            // Delete the message
            $stmt = $conn->prepare("DELETE FROM chat_messages WHERE id = ? AND user_id = ?");
            $stmt->execute([$messageId, $userId]);
            
            if ($stmt->rowCount() > 0) {
                return [
                    'success' => true,
                    'message' => 'Message deleted successfully',
                    'message_id' => $messageId,
                    'session_id' => $message['session_id']
                ];
            } else {
                return ['success' => false, 'message' => 'Failed to delete message'];
            }

        } catch (Exception $e) {
            error_log("Delete message error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete message: ' . $e->getMessage()];
        }
    }
}


























