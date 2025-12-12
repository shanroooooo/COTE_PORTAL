-- Additional tables for complete functionality
-- Run this after the main init.sql

-- Session ratings table
CREATE TABLE IF NOT EXISTS session_ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    student_id INT NOT NULL,
    tutor_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    feedback TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (tutor_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_session_rating (session_id, student_id)
);

-- Tutor schedule table
CREATE TABLE IF NOT EXISTS tutor_schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tutor_id INT NOT NULL,
    day_of_week TINYINT NOT NULL CHECK (day_of_week >= 1 AND day_of_week <= 7),
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tutor_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_tutor_schedule (tutor_id, day_of_week, start_time)
);

-- System settings table
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Activity logs table
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_action (user_id, action),
    INDEX idx_created_at (created_at)
);

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    related_id INT,
    related_type VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_unread (user_id, is_read),
    INDEX idx_created_at (created_at)
);

-- Update sessions table to include student rating and feedback
-- Check if columns don't exist before adding them
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'sessions' 
     AND TABLE_SCHEMA = DATABASE() 
     AND COLUMN_NAME = 'student_rating') = 0,
    'ALTER TABLE sessions ADD COLUMN student_rating TINYINT CHECK (student_rating >= 1 AND student_rating <= 5)',
    'SELECT "student_rating column already exists"'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'sessions' 
     AND TABLE_SCHEMA = DATABASE() 
     AND COLUMN_NAME = 'student_feedback') = 0,
    'ALTER TABLE sessions ADD COLUMN student_feedback TEXT',
    'SELECT "student_feedback column already exists"'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update tutor_profiles table to include verification status
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'tutor_profiles' 
     AND TABLE_SCHEMA = DATABASE() 
     AND COLUMN_NAME = 'verification_status') = 0,
    'ALTER TABLE tutor_profiles ADD COLUMN verification_status ENUM(\'pending\', \'approved\', \'rejected\') DEFAULT \'pending\'',
    'SELECT "verification_status column already exists"'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_NAME = 'tutor_profiles' 
     AND TABLE_SCHEMA = DATABASE() 
     AND COLUMN_NAME = 'is_available') = 0,
    'ALTER TABLE tutor_profiles ADD COLUMN is_available BOOLEAN DEFAULT TRUE',
    'SELECT "is_available column already exists"'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Insert default system settings
INSERT IGNORE INTO system_settings (setting_key, setting_value, description) VALUES
('max_session_duration', '120', 'Maximum session duration in minutes'),
('min_session_duration', '30', 'Minimum session duration in minutes'),
('platform_name', 'CTU Tutoring Portal', 'Platform name'),
('platform_description', 'Connect students with verified tutors for personalized learning', 'Platform description'),
('contact_email', 'admin@ctu.edu.ph', 'Platform contact email'),
('max_booking_advance_days', '30', 'Maximum days in advance for booking sessions'),
('cancellation_hours_limit', '2', 'Hours before session start time when cancellation is not allowed');

-- Insert sample subjects if they don't exist
INSERT IGNORE INTO subjects (name, description, is_active) VALUES
('Mathematics', 'Algebra, Calculus, Statistics, and other mathematical subjects', TRUE),
('Physics', 'Mechanics, Thermodynamics, Electromagnetism, and other physics topics', TRUE),
('Chemistry', 'Organic, Inorganic, Physical Chemistry, and laboratory work', TRUE),
('Biology', 'Cell Biology, Genetics, Ecology, and other life sciences', TRUE),
('English', 'Literature, Grammar, Writing, and Communication skills', TRUE),
('History', 'World History, Philippine History, and Social Studies', TRUE),
('Computer Science', 'Programming, Data Structures, Algorithms, and Software Engineering', TRUE),
('Engineering', 'Civil, Electrical, Mechanical, and other engineering disciplines', TRUE),
('Business', 'Accounting, Economics, Management, and Entrepreneurship', TRUE),
('Psychology', 'General Psychology, Developmental Psychology, and Research Methods', TRUE);

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_sessions_student_date ON sessions(student_id, scheduled_date);
CREATE INDEX IF NOT EXISTS idx_sessions_tutor_date ON sessions(tutor_id, scheduled_date);
CREATE INDEX IF NOT EXISTS idx_sessions_status ON sessions(status);
CREATE INDEX IF NOT EXISTS idx_session_requests_tutor_status ON session_requests(tutor_id, status);
CREATE INDEX IF NOT EXISTS idx_session_requests_student_status ON session_requests(student_id, status);
CREATE INDEX IF NOT EXISTS idx_users_role_active ON users(role, is_active);
CREATE INDEX IF NOT EXISTS idx_tutor_profiles_verification ON tutor_profiles(verification_status);
CREATE INDEX IF NOT EXISTS idx_tutor_profiles_available ON tutor_profiles(is_available);
CREATE INDEX IF NOT EXISTS idx_notifications_user_read ON notifications(user_id, is_read);
CREATE INDEX IF NOT EXISTS idx_activity_logs_user_action ON activity_logs(user_id, action);
