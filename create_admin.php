<?php
// Script to create an admin user
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h2>Create Admin User</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Check if admin already exists
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
    $stmt->execute();
    $result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        echo "✅ Admin user already exists<br>";
        
        // Show existing admin
        $stmt = $conn->prepare("SELECT id, email, first_name, last_name, is_active FROM users WHERE role = 'admin'");
        $stmt->execute();
        $admins = $stmt->fetchAll();
        
        foreach ($admins as $admin) {
            echo "&nbsp;&nbsp;- {$admin['first_name']} {$admin['last_name']} ({$admin['email']}) - Active: " . ($admin['is_active'] ? 'Yes' : 'No') . "<br>";
        }
    } else {
        // Create admin user
        $email = 'admin@ctu.edu.ph';
        $password = 'admin123';
        $firstName = 'System';
        $lastName = 'Administrator';
        
        $hashedPassword = hashPassword($password);
        
        $stmt = $conn->prepare("
            INSERT INTO users (email, password, first_name, last_name, role, is_active, created_at) 
            VALUES (?, ?, ?, ?, 'admin', TRUE, NOW())
        ");
        
        $success = $stmt->execute([$email, $hashedPassword, $firstName, $lastName]);
        
        if ($success) {
            echo "✅ Admin user created successfully<br>";
            echo "&nbsp;&nbsp;- Email: {$email}<br>";
            echo "&nbsp;&nbsp;- Password: {$password}<br>";
            echo "&nbsp;&nbsp;- Name: {$firstName} {$lastName}<br>";
        } else {
            echo "❌ Failed to create admin user<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<br><a href='test_login.php'>Test Login</a> | <a href='login.php'>Go to Login</a>";
?>

