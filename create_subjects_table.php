<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    // Create the subjects table
    $sql = "CREATE TABLE IF NOT EXISTS subjects (
        id INT PRIMARY KEY AUTO_INCREMENT,
        code VARCHAR(20) NOT NULL,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        category_id INT,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_subject_code (code),
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $conn->exec($sql);
    
    echo "<h3>✅ Subjects table has been created successfully!</h3>";
    echo "<p>You can now access the Academic Management section.</p>";
    echo "<p><a href='admin/settings.php#academic'>Go to Academic Management</a></p>";
    
} catch (Exception $e) {
    echo "<h3>❌ Error creating subjects table:</h3>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "<p>Please check if the 'categories' table exists and try again.</p>";
}
?>
