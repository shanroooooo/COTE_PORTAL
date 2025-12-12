<?php
// Script to reset admin password
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h2>Reset Admin Password</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get admin user
    $stmt = $conn->prepare("SELECT id, email FROM users WHERE email = 'admin@ctu.edu.ph' AND role = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if (!$admin) {
        echo "❌ Admin user not found<br>";
        exit;
    }
    
    echo "✅ Admin user found: " . $admin['email'] . "<br>";
    
    // Set new password
    $newPassword = 'admin123';
    $hashedPassword = hashPassword($newPassword);
    
    echo "🔐 New password hash: " . $hashedPassword . "<br>";
    
    // Update admin password
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $success = $stmt->execute([$hashedPassword, $admin['id']]);
    
    if ($success) {
        echo "✅ Admin password updated successfully<br>";
        
        // Test the new password
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$admin['id']]);
        $user = $stmt->fetch();
        
        $isValid = verifyPassword($newPassword, $user['password']);
        echo ($isValid ? "✅" : "❌") . " Password verification test: " . ($isValid ? "PASSED" : "FAILED") . "<br>";
        
        if ($isValid) {
            echo "<br>🎉 Admin login should now work with:<br>";
            echo "Email: admin@ctu.edu.ph<br>";
            echo "Password: admin123<br>";
        }
    } else {
        echo "❌ Failed to update admin password<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<br><a href='login.php'>← Back to Login</a>";
?>

