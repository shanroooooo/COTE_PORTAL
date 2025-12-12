-- Add credential field to tutor_profiles table
-- Run this SQL script to add credential upload functionality

USE ctu_tutoring_portal;

-- Add credential fields to tutor_profiles table
ALTER TABLE tutor_profiles 
ADD COLUMN credential_file VARCHAR(255) NULL AFTER verification_notes,
ADD COLUMN credential_verified BOOLEAN DEFAULT FALSE AFTER credential_file,
ADD COLUMN credential_verified_at TIMESTAMP NULL AFTER credential_verified,
ADD COLUMN credential_verified_by INT NULL AFTER credential_verified_at;

-- Add foreign key for credential verifier (admin who verified)
ALTER TABLE tutor_profiles 
ADD FOREIGN KEY (credential_verified_by) REFERENCES users(id) ON DELETE SET NULL;

-- Create credentials directory if it doesn't exist
-- Note: You'll need to create the 'uploads/credentials' directory manually in your project root
