ALTER TABLE session_requests ADD COLUMN payment_method VARCHAR(50) DEFAULT 'gcash' AFTER status;
