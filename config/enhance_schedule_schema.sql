-- Enhanced schedule schema for multiple time slots per day
-- Run this after the main init.sql and update_schema.sql

-- First, remove the existing unique constraint that prevents multiple slots per day
ALTER TABLE tutor_schedule DROP INDEX unique_tutor_schedule;

-- Add slot_name column for better organization
ALTER TABLE tutor_schedule ADD COLUMN slot_name VARCHAR(100) DEFAULT NULL;

-- Add a new unique constraint that allows multiple slots per day but prevents duplicates
ALTER TABLE tutor_schedule ADD UNIQUE KEY unique_tutor_schedule_slot (tutor_id, day_of_week, start_time, end_time);

-- Add index for better performance on schedule queries
CREATE INDEX IF NOT EXISTS idx_tutor_schedule_day_time ON tutor_schedule(tutor_id, day_of_week, start_time);

-- Add a status column for time slots (active, inactive, break)
ALTER TABLE tutor_schedule ADD COLUMN slot_status ENUM('active', 'inactive', 'break') DEFAULT 'active';

-- Add a notes column for additional information
ALTER TABLE tutor_schedule ADD COLUMN notes TEXT DEFAULT NULL;

-- Add created_at and updated_at timestamps if not exist
ALTER TABLE tutor_schedule ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE tutor_schedule ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
