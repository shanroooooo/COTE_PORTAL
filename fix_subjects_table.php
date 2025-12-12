<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    // Start transaction
    $conn->beginTransaction();
    
    echo "<h2>Fixing subjects table...</h2>";
    
    // Create a backup of the current subjects data
    $backup = [];
    $stmt = $conn->query("SELECT * FROM subjects");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $backup[] = $row;
    }
    
    echo "<p>Backed up " . count($backup) . " records from subjects table.</p>";
    
    // Drop the existing subjects table
    $conn->exec("DROP TABLE IF EXISTS subjects");
    
    // Recreate the subjects table with the correct structure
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
    echo "<p>Created new subjects table with correct structure.</p>";
    
    // Restore the data if there was any
    if (!empty($backup)) {
        $insertStmt = $conn->prepare("INSERT INTO subjects (id, code, name, description, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?)");
        $count = 0;
        
        foreach ($backup as $row) {
            try {
                $insertStmt->execute([
                    $row['id'],
                    $row['code'] ?? null,
                    $row['name'],
                    $row['description'],
                    $row['is_active'] ?? 1,
                    $row['created_at']
                ]);
                $count++;
            } catch (Exception $e) {
                echo "<p>Warning: Could not restore subject '{$row['name']}': " . $e->getMessage() . "</p>";
            }
        }
        
        echo "<p>Restored $count records to subjects table.</p>";
    }
    
    // Commit the transaction
    $conn->commit();
    
    echo "<h3>✅ Subjects table has been fixed successfully!</h3>";
    echo "<p>You can now access the Academic Management section without errors.</p>";
    echo "<p><a href='admin/settings.php#academic'>Go to Academic Management</a></p>";
    
} catch (Exception $e) {
    // Rollback the transaction on error
    $conn->rollBack();
    
    echo "<h3>❌ Error fixing subjects table:</h3>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "<p>Please contact support with this error message.</p>";
}
?>
