<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    // Start transaction
    $conn->beginTransaction();
    
    echo "<h2>Setting up database tables...</h2>";
    
    // 1. Create categories table
    $conn->exec("DROP TABLE IF EXISTS categories");
    $sql = "CREATE TABLE categories (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_category_name (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $conn->exec($sql);
    echo "<p>✅ Created 'categories' table</p>";
    
    // 2. Create subjects table
    $conn->exec("DROP TABLE IF EXISTS subjects");
    $sql = "CREATE TABLE subjects (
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
    echo "<p>✅ Created 'subjects' table</p>";
    
    // 3. Create programs table
    $conn->exec("DROP TABLE IF EXISTS programs");
    $sql = "CREATE TABLE programs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        code VARCHAR(20) NOT NULL,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_program_code (code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $conn->exec($sql);
    echo "<p>✅ Created 'programs' table</p>";
    
    // 4. Insert default categories
    $categories = [
        ['Core', 'Core academic subjects'],
        ['Technology', 'Computer and technology related subjects'],
        ['Engineering', 'Engineering and applied sciences'],
        ['Mathematics', 'Advanced mathematics and statistics']
    ];
    
    $stmt = $conn->prepare("INSERT IGNORE INTO categories (name, description) VALUES (?, ?)");
    foreach ($categories as $category) {
        $stmt->execute($category);
    }
    echo "<p>✅ Added default categories</p>";
    
    // 5. Insert default programs
    $programs = [
        ['BSIT', 'Bachelor of Science in Information Technology', 'Information Technology program'],
        ['BSHM', 'Bachelor of Science in Hospitality Management', 'Hospitality Management program'],
        ['BSBA', 'Bachelor of Science in Business Administration', 'Business Administration program']
    ];
    
    $stmt = $conn->prepare("INSERT IGNORE INTO programs (code, name, description) VALUES (?, ?, ?)");
    foreach ($programs as $program) {
        $stmt->execute($program);
    }
    echo "<p>✅ Added default programs</p>";
    
    // Commit the transaction
    $conn->commit();
    
    echo "<h3>✅ Database setup completed successfully!</h3>";
    echo "<p>You can now access the Academic Management section.</p>";
    echo "<p><a href='admin/settings.php#academic' class='btn btn-primary'>Go to Academic Management</a></p>";
    
} catch (Exception $e) {
    // Rollback the transaction on error
    $conn->rollBack();
    
    echo "<h3>❌ Error setting up database:</h3>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "<p>Please check your database connection and try again.</p>";
}
?>
