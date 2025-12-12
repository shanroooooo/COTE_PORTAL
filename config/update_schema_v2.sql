-- Add programs table
CREATE TABLE IF NOT EXISTS programs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_program_code (code)
);

-- Add categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_category_name (name)
);
    
-- Create or update subjects table
DROP TABLE IF EXISTS subjects;
CREATE TABLE subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    category_id INT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_subject_code (code),
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Insert default categories if they don't exist
INSERT IGNORE INTO categories (name, description) VALUES 
('Core', 'Core academic subjects'),
('Technology', 'Computer and technology related subjects'),
('Engineering', 'Engineering and applied sciences'),
('Mathematics', 'Advanced mathematics and statistics');

-- Insert default programs if they don't exist
INSERT IGNORE INTO programs (code, name, description) VALUES 
('BSIT', 'Bachelor of Science in Information Technology', 'Information Technology program'),
('BSHM', 'Bachelor of Science in Hospitality Management', 'Hospitality Management program'),
('BIT-AUTO', 'Bachelor of Industrial Technology Major in Automotive', 'Industrial Technology - Automotive program'),
('BIT-COMPTEC', 'Bachelor of Industrial Technology Major in Computer Technology', 'Industrial Technology - Computer Technology program'),
('BIT-ELEC', 'Bachelor of Industrial Technology Major in Electronics', 'Industrial Technology - Electronics program'),
('BSFI', 'Bachelor of Science in Food Industry', 'Food Industry program'),
('BSIE', 'Bachelor of Science in Industrial Education', 'Industrial Education program');

-- Update existing subjects to have a default category and active status
UPDATE subjects SET category_id = (SELECT id FROM categories WHERE name = 'Core' LIMIT 1), is_active = TRUE WHERE category_id IS NULL;

-- Create admin interface permissions
INSERT IGNORE INTO system_settings (setting_key, setting_value, description) VALUES 
('admin_program_management', 'enabled', 'Enable program management in admin panel'),
('admin_subject_management', 'enabled', 'Enable subject management in admin panel');

-- Add admin menu items for program and subject management
INSERT IGNORE INTO system_settings (setting_key, setting_value, description) VALUES 
('admin_menu_programs', 'Programs', 'Label for Programs in admin menu'),
('admin_menu_subjects', 'Subjects', 'Label for Subjects in admin menu');
