-- Real-time Chat System Database Schema
-- Run this after the main init.sql

-- Chat messages table
CREATE TABLE IF NOT EXISTS chat_messages (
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
    FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_session_created (session_id, created_at),
    INDEX idx_user_unread (user_id, is_read)
);

-- Real-time sessions table (for tracking active sessions)
CREATE TABLE IF NOT EXISTS realtime_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    websocket_id VARCHAR(100),
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_active (user_id, is_active),
    INDEX idx_token (session_token)
);

-- User presence table
CREATE TABLE IF NOT EXISTS user_presence (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    status ENUM('online', 'away', 'busy', 'offline') DEFAULT 'offline',
    last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    current_session_id INT,
    device_info TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (current_session_id) REFERENCES sessions(id) ON DELETE SET NULL,
    UNIQUE KEY unique_user_presence (user_id),
    INDEX idx_status (status),
    INDEX idx_last_seen (last_seen)
);

-- Real-time events log
CREATE TABLE IF NOT EXISTS realtime_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50) NOT NULL,
    user_id INT,
    session_id INT,
    event_data JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE SET NULL,
    INDEX idx_event_type (event_type),
    INDEX idx_created_at (created_at)
);

-- Update sessions table to include real-time features
ALTER TABLE sessions ADD COLUMN IF NOT EXISTS realtime_enabled BOOLEAN DEFAULT TRUE;
ALTER TABLE sessions ADD COLUMN IF NOT EXISTS chat_enabled BOOLEAN DEFAULT TRUE;
ALTER TABLE sessions ADD COLUMN IF NOT EXISTS last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Update notifications table for real-time features
ALTER TABLE notifications ADD COLUMN IF NOT EXISTS realtime_sent BOOLEAN DEFAULT FALSE;
ALTER TABLE notifications ADD COLUMN IF NOT EXISTS push_sent BOOLEAN DEFAULT FALSE;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_chat_messages_session_user ON chat_messages(session_id, user_id);
CREATE INDEX IF NOT EXISTS idx_chat_messages_unread ON chat_messages(is_read, created_at);
CREATE INDEX IF NOT EXISTS idx_realtime_sessions_active ON realtime_sessions(is_active, last_activity);
CREATE INDEX IF NOT EXISTS idx_user_presence_status ON user_presence(status, last_seen);
CREATE INDEX IF NOT EXISTS idx_realtime_events_type_time ON realtime_events(event_type, created_at);

-- Insert default system settings for real-time features
INSERT IGNORE INTO system_settings (setting_key, setting_value, description) VALUES
('realtime_enabled', 'true', 'Enable real-time features'),
('websocket_port', '8080', 'WebSocket server port'),
('chat_enabled', 'true', 'Enable chat functionality'),
('typing_indicator_timeout', '3000', 'Typing indicator timeout in milliseconds'),
('message_retention_days', '30', 'Number of days to keep chat messages'),
('max_file_size', '10485760', 'Maximum file size for chat uploads (10MB)'),
('realtime_heartbeat_interval', '30000', 'Heartbeat interval in milliseconds'),
('max_connections_per_user', '3', 'Maximum WebSocket connections per user');






























