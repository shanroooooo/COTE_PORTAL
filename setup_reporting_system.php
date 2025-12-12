<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    // Create reports table
    $conn->exec("CREATE TABLE IF NOT EXISTS reports (
        id INT PRIMARY KEY AUTO_INCREMENT,
        report_id VARCHAR(50) UNIQUE NOT NULL,
        reporter_id INT,
        reporter_name VARCHAR(255) NOT NULL,
        is_anonymous BOOLEAN DEFAULT 0,
        subject_type ENUM('tutor', 'student') NOT NULL,
        subject_id INT,
        subject_name VARCHAR(255) NOT NULL,
        incident_date DATE NOT NULL,
        category ENUM('inappropriate_behavior', 'poor_teaching', 'attendance_issues', 'ethical_violations') NOT NULL,
        severity ENUM('low', 'medium', 'high', 'critical') NOT NULL,
        description LONGTEXT NOT NULL,
        status ENUM('submitted', 'under_review', 'resolved') DEFAULT 'submitted',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        admin_notes LONGTEXT,
        resolved_by INT,
        resolved_at DATETIME,
        INDEX idx_status (status),
        INDEX idx_category (category),
        INDEX idx_severity (severity),
        INDEX idx_subject (subject_type, subject_id),
        INDEX idx_created (created_at)
    )");
    echo "✓ Created reports table<br>";
} catch (Exception $e) {
    echo "✗ Error creating reports table: " . $e->getMessage() . "<br>";
}

try {
    // Create report evidence table
    $conn->exec("CREATE TABLE IF NOT EXISTS report_evidence (
        id INT PRIMARY KEY AUTO_INCREMENT,
        report_id INT NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(500) NOT NULL,
        file_size INT,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
        INDEX idx_report (report_id)
    )");
    echo "✓ Created report_evidence table<br>";
} catch (Exception $e) {
    echo "✗ Error creating report_evidence table: " . $e->getMessage() . "<br>";
}

try {
    // Create status history table
    $conn->exec("CREATE TABLE IF NOT EXISTS report_status_history (
        id INT PRIMARY KEY AUTO_INCREMENT,
        report_id INT NOT NULL,
        old_status VARCHAR(50),
        new_status VARCHAR(50) NOT NULL,
        changed_by INT,
        changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        reason VARCHAR(500),
        FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
        INDEX idx_report (report_id)
    )");
    echo "✓ Created report_status_history table<br>";
} catch (Exception $e) {
    echo "✗ Error creating report_status_history table: " . $e->getMessage() . "<br>";
}

// Create uploads directory for evidence
$upload_dir = __DIR__ . '/../uploads/reports';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
    echo "✓ Created uploads/reports directory<br>";
} else {
    echo "✓ uploads/reports directory already exists<br>";
}

echo "<h3 style='color: green; margin-top: 20px;'>✓ Reporting System Setup Complete!</h3>";
echo "<p><a href='../index.php'>Back to Home</a></p>";
?>
