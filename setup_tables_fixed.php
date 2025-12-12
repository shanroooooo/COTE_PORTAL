<?php
require_once 'config/database.php';

echo "<h2>Setting up database tables...</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Set PDO to throw exceptions on error
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 1. Create categories table
    try {
        $sql = "CREATE TABLE IF NOT EXISTS categories (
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
    } catch (PDOException $e) {
        echo "<p>⚠️ Categories table: " . $e->getMessage() . "</p>";
    }
    
    // 2. Create programs table
    try {
        $sql = "CREATE TABLE IF NOT EXISTS programs (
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
    } catch (PDOException $e) {
        echo "<p>⚠️ Programs table: " . $e->getMessage() . "</p>";
    }
    
    // 3. Create subjects table (with foreign key to categories)
    try {
        // First, drop the table if it exists to avoid conflicts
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
    } catch (PDOException $e) {
        echo "<p>⚠️ Subjects table: " . $e->getMessage() . "</p>";
    }
    
    // 4. Insert default categories if they don't exist
    try {
        $categories = [
            ['Core', 'Core academic subjects'],
            ['Technology', 'Computer and technology related subjects'],
            ['Engineering', 'Engineering and applied sciences'],
            ['Mathematics', 'Advanced mathematics and statistics']
        ];
        
        $stmt = $conn->prepare("INSERT IGNORE INTO categories (name, description) VALUES (?, ?)");
        $count = 0;
        foreach ($categories as $category) {
            $stmt->execute($category);
            $count += $stmt->rowCount();
        }
        echo "<p>✅ Added $count default categories</p>";
    } catch (PDOException $e) {
        echo "<p>⚠️ Adding categories: " . $e->getMessage() . "</p>";
    }
    
    // 5. Insert default programs if they don't exist
    try {
        $programs = [
            ['BSIT', 'Bachelor of Science in Information Technology', 'Information Technology program'],
            ['BSHM', 'Bachelor of Science in Hospitality Management', 'Hospitality Management program'],
            ['BSBA', 'Bachelor of Science in Business Administration', 'Business Administration program']
        ];
        
        $stmt = $conn->prepare("INSERT IGNORE INTO programs (code, name, description) VALUES (?, ?, ?)");
        $count = 0;
        foreach ($programs as $program) {
            $stmt->execute($program);
            $count += $stmt->rowCount();
        }
        echo "<p>✅ Added $count default programs</p>";
    } catch (PDOException $e) {
        echo "<p>⚠️ Adding programs: " . $e->getMessage() . "</p>";
    }
    
    echo "<h3>✅ Database setup completed successfully!</h3>";
    echo "<p>You can now access the Academic Management section.</p>";
    echo "<p><a href='admin/settings.php#academic' class='btn btn-primary'>Go to Academic Management</a></p>";
    
} catch (PDOException $e) {
    echo "<h3>❌ Database Error:</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Please check your database connection settings in config/database.php</p>";
}
?>
