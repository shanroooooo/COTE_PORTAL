<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    // Add reset_token column if it doesn't exist
    $conn->exec("ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) NULL");
    echo "✓ Added reset_token column<br>";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate') !== false) {
        echo "✓ reset_token column already exists<br>";
    } else {
        echo "✗ Error adding reset_token: " . $e->getMessage() . "<br>";
    }
}

try {
    // Add reset_expires column if it doesn't exist
    $conn->exec("ALTER TABLE users ADD COLUMN reset_expires DATETIME NULL");
    echo "✓ Added reset_expires column<br>";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate') !== false) {
        echo "✓ reset_expires column already exists<br>";
    } else {
        echo "✗ Error adding reset_expires: " . $e->getMessage() . "<br>";
    }
}

echo "<h3>Done!</h3>";
?>
