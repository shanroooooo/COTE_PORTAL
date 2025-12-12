<?php
/**
 * Real-time Notification Service
 * Handles live notifications and updates
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

class RealtimeNotificationService {
    private $db;
    private $websocketServer;

    public function __construct($websocketServer = null) {
        $this->db = new Database();
        $this->websocketServer = $websocketServer;
    }

    /**
     * Send real-time notification to user
     */
    public function sendNotification($userId, $title, $message, $type = 'info', $data = []) {
        try {
            $conn = $this->db->getConnection();
            
            // Save notification to database
            $stmt = $conn->prepare("
                INSERT INTO notifications (user_id, title, message, type, related_id, related_type, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $relatedId = $data['related_id'] ?? null;
            $relatedType = $data['related_type'] ?? null;
            
            $stmt->execute([$userId, $title, $message, $type, $relatedId, $relatedType]);
            $notificationId = $conn->lastInsertId();

            // Send real-time notification via WebSocket
            if ($this->websocketServer) {
                $realtimeData = [
                    'type' => 'notification',
                    'notification_id' => $notificationId,
                    'title' => $title,
                    'message' => $message,
                    'type' => $type,
                    'timestamp' => time(),
                    'data' => $data
                ];
                
                $this->websocketServer->sendToUser($userId, json_encode($realtimeData));
            }

            return $notificationId;
        } catch (Exception $e) {
            error_log("Notification error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send session-related notification
     */
    public function sendSessionNotification($sessionId, $title, $message, $type = 'info') {
        try {
            $conn = $this->db->getConnection();
            
            // Get session participants
            $stmt = $conn->prepare("
                SELECT student_id, tutor_id, title as session_title
                FROM sessions 
                WHERE id = ?
            ");
            $stmt->execute([$sessionId]);
            $session = $stmt->fetch();

            if (!$session) {
                return false;
            }

            // Send to student
            $this->sendNotification(
                $session['student_id'],
                $title,
                $message,
                $type,
                ['related_id' => $sessionId, 'related_type' => 'session']
            );

            // Send to tutor
            $this->sendNotification(
                $session['tutor_id'],
                $title,
                $message,
                $type,
                ['related_id' => $sessionId, 'related_type' => 'session']
            );

            // Broadcast to session room
            if ($this->websocketServer) {
                $realtimeData = [
                    'type' => 'session_notification',
                    'session_id' => $sessionId,
                    'title' => $title,
                    'message' => $message,
                    'type' => $type,
                    'timestamp' => time()
                ];
                
                $this->websocketServer->broadcastToRoom("session_$sessionId", json_encode($realtimeData));
            }

            return true;
        } catch (Exception $e) {
            error_log("Session notification error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send system-wide notification
     */
    public function sendSystemNotification($title, $message, $type = 'info', $targetRoles = []) {
        try {
            $conn = $this->db->getConnection();
            
            if (empty($targetRoles)) {
                $targetRoles = ['student', 'tutor', 'admin'];
            }

            foreach ($targetRoles as $role) {
                // Get all active users with this role
                $stmt = $conn->prepare("
                    SELECT id FROM users 
                    WHERE role = ? AND is_active = TRUE
                ");
                $stmt->execute([$role]);
                $users = $stmt->fetchAll(PDO::FETCH_COLUMN);

                foreach ($users as $userId) {
                    $this->sendNotification($userId, $title, $message, $type);
                }
            }

            return true;
        } catch (Exception $e) {
            error_log("System notification error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send real-time session status update
     */
    public function sendSessionStatusUpdate($sessionId, $status, $updatedBy) {
        try {
            $conn = $this->db->getConnection();
            
            // Update session status
            $stmt = $conn->prepare("
                UPDATE sessions 
                SET status = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$status, $sessionId]);

            // Get session details
            $stmt = $conn->prepare("
                SELECT s.*, u1.first_name as student_name, u2.first_name as tutor_name
                FROM sessions s
                INNER JOIN users u1 ON s.student_id = u1.id
                INNER JOIN users u2 ON s.tutor_id = u2.id
                WHERE s.id = ?
            ");
            $stmt->execute([$sessionId]);
            $session = $stmt->fetch();

            if (!$session) {
                return false;
            }

            // Send notifications
            $statusMessages = [
                'pending' => 'Session request is pending approval',
                'confirmed' => 'Session has been confirmed',
                'in_progress' => 'Session is now in progress',
                'completed' => 'Session has been completed',
                'cancelled' => 'Session has been cancelled'
            ];

            $message = $statusMessages[$status] ?? 'Session status updated';
            
            $this->sendSessionNotification(
                $sessionId,
                'Session Status Update',
                $message,
                $status === 'completed' ? 'success' : 'info'
            );

            // Broadcast real-time update
            if ($this->websocketServer) {
                $realtimeData = [
                    'type' => 'session_status_update',
                    'session_id' => $sessionId,
                    'status' => $status,
                    'updated_by' => $updatedBy,
                    'timestamp' => time(),
                    'session' => $session
                ];
                
                $this->websocketServer->broadcastToRoom("session_$sessionId", json_encode($realtimeData));
            }

            return true;
        } catch (Exception $e) {
            error_log("Session status update error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send real-time tutor availability update
     */
    public function sendTutorAvailabilityUpdate($tutorId, $isAvailable) {
        try {
            $conn = $this->db->getConnection();
            
            // Update tutor availability
            $stmt = $conn->prepare("
                UPDATE tutor_profiles 
                SET is_available = ?, updated_at = NOW() 
                WHERE user_id = ?
            ");
            $stmt->execute([$isAvailable, $tutorId]);

            // Get tutor details
            $stmt = $conn->prepare("
                SELECT u.first_name, u.last_name, tp.hourly_rate
                FROM users u
                INNER JOIN tutor_profiles tp ON u.id = tp.user_id
                WHERE u.id = ?
            ");
            $stmt->execute([$tutorId]);
            $tutor = $stmt->fetch();

            if (!$tutor) {
                return false;
            }

            // Notify students about tutor availability
            $message = $isAvailable 
                ? "Tutor {$tutor['first_name']} {$tutor['last_name']} is now available for sessions"
                : "Tutor {$tutor['first_name']} {$tutor['last_name']} is no longer available";

            $this->sendSystemNotification(
                'Tutor Availability Update',
                $message,
                $isAvailable ? 'success' : 'warning',
                ['student']
            );

            // Broadcast real-time update
            if ($this->websocketServer) {
                $realtimeData = [
                    'type' => 'tutor_availability_update',
                    'tutor_id' => $tutorId,
                    'is_available' => $isAvailable,
                    'tutor_name' => $tutor['first_name'] . ' ' . $tutor['last_name'],
                    'timestamp' => time()
                ];
                
                $this->websocketServer->sendToRole('student', json_encode($realtimeData));
            }

            return true;
        } catch (Exception $e) {
            error_log("Tutor availability update error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send real-time dashboard update
     */
    public function sendDashboardUpdate($userId, $updateType, $data) {
        if ($this->websocketServer) {
            $realtimeData = [
                'type' => 'dashboard_update',
                'update_type' => $updateType,
                'data' => $data,
                'timestamp' => time()
            ];
            
            $this->websocketServer->sendToUser($userId, json_encode($realtimeData));
        }
    }

    /**
     * Send real-time activity feed update
     */
    public function sendActivityUpdate($activity) {
        if ($this->websocketServer) {
            $realtimeData = [
                'type' => 'activity_update',
                'activity' => $activity,
                'timestamp' => time()
            ];
            
            $this->websocketServer->broadcastToAll(json_encode($realtimeData));
        }
    }

    /**
     * Get unread notification count for user
     */
    public function getUnreadCount($userId) {
        try {
            $conn = $this->db->getConnection();
            
            $stmt = $conn->prepare("
                SELECT COUNT(*) as count 
                FROM notifications 
                WHERE user_id = ? AND (is_read = 0 OR is_read IS NULL)
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            return (int)($result['count'] ?? 0);
        } catch (Exception $e) {
            error_log("Get unread count error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId, $userId) {
        try {
            $conn = $this->db->getConnection();
            
            $stmt = $conn->prepare("
                UPDATE notifications 
                SET is_read = 1 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$notificationId, $userId]);
            
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Mark as read error: " . $e->getMessage());
            return false;
        }
    }
}







