<?php
/**
 * Real-time Session Manager
 * Handles live session updates and management
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/notification_service.php';

class RealtimeSessionManager {
    private $db;
    private $notificationService;

    public function __construct() {
        $this->db = new Database();
        $this->notificationService = new RealtimeNotificationService();
    }

    /**
     * Start a session
     */
    public function startSession($sessionId, $userId) {
        try {
            $conn = $this->db->getConnection();
            
            // Verify user has permission to start this session
            $stmt = $conn->prepare("
                SELECT s.*, u.role
                FROM sessions s
                INNER JOIN users u ON (s.student_id = u.id OR s.tutor_id = u.id)
                WHERE s.id = ? AND u.id = ? AND s.status = 'confirmed'
            ");
            $stmt->execute([$sessionId, $userId]);
            $session = $stmt->fetch();

            if (!$session) {
                return ['success' => false, 'message' => 'Session not found or access denied'];
            }

            // Check if session can be started (within 15 minutes of scheduled time)
            $scheduledTime = strtotime($session['scheduled_date'] . ' ' . $session['start_time']);
            $currentTime = time();
            $timeDiff = $scheduledTime - $currentTime;

            if ($timeDiff > 900) { // 15 minutes
                return ['success' => false, 'message' => 'Session cannot be started more than 15 minutes early'];
            }

            if ($timeDiff < -3600) { // 1 hour late
                return ['success' => false, 'message' => 'Session is too late to start'];
            }

            // Update session status
            $stmt = $conn->prepare("
                UPDATE sessions 
                SET status = 'in_progress', 
                    actual_start_time = NOW(),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$sessionId]);

            // Log activity
            logActivity($userId, 'session_started', "Session $sessionId started");

            // Send real-time notifications
            $this->notificationService->sendSessionNotification(
                $sessionId,
                'Session Started',
                'The tutoring session has begun',
                'success'
            );

            return [
                'success' => true,
                'message' => 'Session started successfully',
                'session_id' => $sessionId,
                'status' => 'in_progress'
            ];

        } catch (Exception $e) {
            error_log("Start session error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to start session'];
        }
    }

    /**
     * Complete a session
     */
    public function completeSession($sessionId, $userId, $notes = '') {
        try {
            $conn = $this->db->getConnection();
            
            // Verify user has permission to complete this session
            $stmt = $conn->prepare("
                SELECT s.*, u.role
                FROM sessions s
                INNER JOIN users u ON (s.student_id = u.id OR s.tutor_id = u.id)
                WHERE s.id = ? AND u.id = ? AND s.status = 'in_progress'
            ");
            $stmt->execute([$sessionId, $userId]);
            $session = $stmt->fetch();

            if (!$session) {
                return ['success' => false, 'message' => 'Session not found or not in progress'];
            }

            // Calculate actual duration
            $actualDuration = $this->calculateActualDuration($sessionId);

            // Update session status
            $stmt = $conn->prepare("
                UPDATE sessions 
                SET status = 'completed', 
                    actual_end_time = NOW(),
                    actual_duration_minutes = ?,
                    session_notes = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$actualDuration, $notes, $sessionId]);

            // Log activity
            logActivity($userId, 'session_completed', "Session $sessionId completed");

            // Send real-time notifications
            $this->notificationService->sendSessionNotification(
                $sessionId,
                'Session Completed',
                'The tutoring session has been completed',
                'success'
            );

            return [
                'success' => true,
                'message' => 'Session completed successfully',
                'session_id' => $sessionId,
                'status' => 'completed',
                'actual_duration' => $actualDuration
            ];

        } catch (Exception $e) {
            error_log("Complete session error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to complete session'];
        }
    }

    /**
     * Cancel a session
     */
    public function cancelSession($sessionId, $userId, $reason = '') {
        try {
            $conn = $this->db->getConnection();
            
            // Verify user has permission to cancel this session
            $stmt = $conn->prepare("
                SELECT s.*, u.role
                FROM sessions s
                INNER JOIN users u ON (s.student_id = u.id OR s.tutor_id = u.id)
                WHERE s.id = ? AND u.id = ? AND s.status IN ('pending', 'confirmed')
            ");
            $stmt->execute([$sessionId, $userId]);
            $session = $stmt->fetch();

            if (!$session) {
                return ['success' => false, 'message' => 'Session not found or cannot be cancelled'];
            }

            // Check cancellation policy (2 hours before session)
            $scheduledTime = strtotime($session['scheduled_date'] . ' ' . $session['start_time']);
            $currentTime = time();
            $timeDiff = $scheduledTime - $currentTime;

            if ($timeDiff < 7200) { // 2 hours
                return ['success' => false, 'message' => 'Session cannot be cancelled less than 2 hours before start time'];
            }

            // Update session status
            $stmt = $conn->prepare("
                UPDATE sessions 
                SET status = 'cancelled', 
                    cancellation_reason = ?,
                    cancelled_by = ?,
                    cancelled_at = NOW(),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$reason, $userId, $sessionId]);

            // Log activity
            logActivity($userId, 'session_cancelled', "Session $sessionId cancelled: $reason");

            // Send real-time notifications
            $this->notificationService->sendSessionNotification(
                $sessionId,
                'Session Cancelled',
                'The tutoring session has been cancelled',
                'warning'
            );

            return [
                'success' => true,
                'message' => 'Session cancelled successfully',
                'session_id' => $sessionId,
                'status' => 'cancelled'
            ];

        } catch (Exception $e) {
            error_log("Cancel session error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to cancel session'];
        }
    }

    /**
     * Update session status
     */
    public function updateSessionStatus($sessionId, $status, $userId, $notes = '') {
        try {
            $conn = $this->db->getConnection();
            
            // Verify user has permission to update this session
            $stmt = $conn->prepare("
                SELECT s.*, u.role
                FROM sessions s
                INNER JOIN users u ON (s.student_id = u.id OR s.tutor_id = u.id)
                WHERE s.id = ? AND u.id = ?
            ");
            $stmt->execute([$sessionId, $userId]);
            $session = $stmt->fetch();

            if (!$session) {
                return ['success' => false, 'message' => 'Session not found or access denied'];
            }

            // Update session status
            $stmt = $conn->prepare("
                UPDATE sessions 
                SET status = ?, 
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$status, $sessionId]);

            // Log activity
            logActivity($userId, 'session_status_updated', "Session $sessionId status changed to $status");

            // Send real-time notifications
            $this->notificationService->sendSessionStatusUpdate($sessionId, $status, $userId);

            return [
                'success' => true,
                'message' => 'Session status updated successfully',
                'session_id' => $sessionId,
                'status' => $status
            ];

        } catch (Exception $e) {
            error_log("Update session status error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update session status'];
        }
    }

    /**
     * Get session details
     */
    public function getSessionDetails($sessionId, $userId) {
        try {
            $conn = $this->db->getConnection();
            
            $stmt = $conn->prepare("
                SELECT s.*, 
                       u1.first_name as student_first_name, u1.last_name as student_last_name,
                       u2.first_name as tutor_first_name, u2.last_name as tutor_last_name,
                       sub.name as subject_name
                FROM sessions s
                INNER JOIN users u1 ON s.student_id = u1.id
                INNER JOIN users u2 ON s.tutor_id = u2.id
                INNER JOIN subjects sub ON s.subject_id = sub.id
                WHERE s.id = ? AND (s.student_id = ? OR s.tutor_id = ?)
            ");
            $stmt->execute([$sessionId, $userId, $userId]);
            $session = $stmt->fetch();

            if (!$session) {
                return ['success' => false, 'message' => 'Session not found or access denied'];
            }

            return [
                'success' => true,
                'session' => $session
            ];

        } catch (Exception $e) {
            error_log("Get session details error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get session details'];
        }
    }

    /**
     * Get active sessions for user
     */
    public function getActiveSessions($userId) {
        try {
            $conn = $this->db->getConnection();
            
            $stmt = $conn->prepare("
                SELECT s.*, 
                       u1.first_name as student_first_name, u1.last_name as student_last_name,
                       u2.first_name as tutor_first_name, u2.last_name as tutor_last_name,
                       sub.name as subject_name
                FROM sessions s
                INNER JOIN users u1 ON s.student_id = u1.id
                INNER JOIN users u2 ON s.tutor_id = u2.id
                INNER JOIN subjects sub ON s.subject_id = sub.id
                WHERE (s.student_id = ? OR s.tutor_id = ?) 
                AND s.status IN ('confirmed', 'in_progress')
                AND s.scheduled_date >= CURDATE()
                ORDER BY s.scheduled_date ASC, s.start_time ASC
            ");
            $stmt->execute([$userId, $userId]);
            $sessions = $stmt->fetchAll();

            return [
                'success' => true,
                'sessions' => $sessions
            ];

        } catch (Exception $e) {
            error_log("Get active sessions error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get active sessions'];
        }
    }

    /**
     * Calculate actual session duration
     */
    private function calculateActualDuration($sessionId) {
        try {
            $conn = $this->db->getConnection();
            
            $stmt = $conn->prepare("
                SELECT actual_start_time, actual_end_time
                FROM sessions 
                WHERE id = ?
            ");
            $stmt->execute([$sessionId]);
            $session = $stmt->fetch();

            if (!$session || !$session['actual_start_time'] || !$session['actual_end_time']) {
                return 0;
            }

            $startTime = strtotime($session['actual_start_time']);
            $endTime = strtotime($session['actual_end_time']);
            
            return max(0, round(($endTime - $startTime) / 60)); // Duration in minutes

        } catch (Exception $e) {
            error_log("Calculate duration error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Send session reminder
     */
    public function sendSessionReminder($sessionId) {
        try {
            $conn = $this->db->getConnection();
            
            // Get session details
            $stmt = $conn->prepare("
                SELECT s.*, 
                       u1.first_name as student_first_name, u1.last_name as student_last_name,
                       u2.first_name as tutor_first_name, u2.last_name as tutor_last_name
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

            // Send reminder to student
            $this->notificationService->sendNotification(
                $session['student_id'],
                'Session Reminder',
                "Your session with {$session['tutor_first_name']} {$session['tutor_last_name']} is scheduled for " . 
                date('M d, Y g:i A', strtotime($session['scheduled_date'] . ' ' . $session['start_time'])),
                'info',
                ['related_id' => $sessionId, 'related_type' => 'session']
            );

            // Send reminder to tutor
            $this->notificationService->sendNotification(
                $session['tutor_id'],
                'Session Reminder',
                "Your session with {$session['student_first_name']} {$session['student_last_name']} is scheduled for " . 
                date('M d, Y g:i A', strtotime($session['scheduled_date'] . ' ' . $session['start_time'])),
                'info',
                ['related_id' => $sessionId, 'related_type' => 'session']
            );

            return true;

        } catch (Exception $e) {
            error_log("Send session reminder error: " . $e->getMessage());
            return false;
        }
    }
}






























