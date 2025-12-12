ALTER TABLE users ADD COLUMN accepted_terms_at TIMESTAMP NULL AFTER is_active;
ALTER TABLE users ADD COLUMN accepted_terms_version VARCHAR(50) DEFAULT '1.0' AFTER accepted_terms_at;
