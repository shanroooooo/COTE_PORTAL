<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

// Check subjects table structure
try {
    $stmt = $conn->query("SHOW CREATE TABLE subjects");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<h2>Subjects Table Structure:</h2>";
    echo "<pre>" . htmlspecialchars($result['Create Table']) . "</pre>";
} catch (PDOException $e) {
    echo "Error checking subjects table: " . $e->getMessage() . "<br>";
}

// List all tables in the database
try {
    $stmt = $conn->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<h2>All Tables in Database:</h2>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
} catch (PDOException $e) {
    echo "Error listing tables: " . $e->getMessage() . "<br>";
}

// Check if category_id exists in subjects table
try {
    $stmt = $conn->query("SHOW COLUMNS FROM subjects LIKE 'category_id'");
    $column = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<h2>Category ID Column:</h2>";
    if ($column) {
        echo "<pre>" . print_r($column, true) . "</pre>";
    } else {
        echo "category_id column does not exist in subjects table.";
    }
} catch (PDOException $e) {
    echo "Error checking category_id column: " . $e->getMessage() . "<br>";
}
?>
