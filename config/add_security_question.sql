-- Add security question fields to users table
ALTER TABLE users 
ADD COLUMN security_question VARCHAR(255) AFTER phone,
ADD COLUMN security_answer VARCHAR(255) AFTER security_question;
