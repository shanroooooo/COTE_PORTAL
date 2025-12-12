<?php
require_once 'database.php';

function updateDatabaseStructure() {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Enable error mode to throw exceptions
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Check if security_question column exists
        $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'security_question'");
        if ($stmt->rowCount() == 0) {
            $conn->exec("ALTER TABLE users ADD COLUMN security_question VARCHAR(255) AFTER phone");
            echo "Added security_question column to users table.\n";
        } else {
            echo "security_question column already exists.\n";
        }
        
        // Check if security_answer column exists
        $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'security_answer'");
        if ($stmt->rowCount() == 0) {
            $conn->exec("ALTER TABLE users ADD COLUMN security_answer VARCHAR(255) AFTER security_question");
            echo "Added security_answer column to users table.\n";
        } else {
            echo "security_answer column already exists.\n";
        }
        
        echo "Database structure is up to date.\n";
        
    } catch (PDOException $e) {
        die("Error updating database: " . $e->getMessage());
    }
}

// Run the update
updateDatabaseStructure();

echo "\nTo verify the security question is working:";
echo "\n1. Register a new account with a security question and answer";
echo "\n2. Check the users table to see the saved data\n";
?>
