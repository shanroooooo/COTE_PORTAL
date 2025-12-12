-- Add payment details columns to tutor_profiles table
-- This allows tutors to set their own GCash and Bank account information

ALTER TABLE tutor_profiles
ADD COLUMN gcash_number VARCHAR(20) NULL AFTER verification_notes,
ADD COLUMN gcash_account_name VARCHAR(255) NULL AFTER gcash_number,
ADD COLUMN bank_name VARCHAR(100) NULL AFTER gcash_account_name,
ADD COLUMN bank_account_name VARCHAR(255) NULL AFTER bank_name,
ADD COLUMN bank_account_number VARCHAR(50) NULL AFTER bank_account_name,
ADD COLUMN swift_code VARCHAR(20) NULL AFTER bank_account_number;
