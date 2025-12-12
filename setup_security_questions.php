<?php
require_once 'config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Hashed answer "fluffy" using password_hash
    $answer_hash = password_hash('fluffy', PASSWORD_DEFAULT);
    
    // Step 1: Insert or update test users with security questions
    $test_users = [
        [
            'email' => 'student@test.com',
            'password' => password_hash('student123', PASSWORD_DEFAULT),
            'first_name' => 'Test',
            'last_name' => 'Student',
            'role' => 'student'
        ],
        [
            'email' => 'tutor@test.com',
            'password' => password_hash('tutor123', PASSWORD_DEFAULT),
            'first_name' => 'Test',
            'last_name' => 'Tutor',
            'role' => 'tutor'
        ]
    ];
    
    foreach ($test_users as $user) {
        // Check if user exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$user['email']]);
        $existing = $check->fetch();
        
        if (!$existing) {
            // Insert new user
            $stmt = $conn->prepare("
            INSERT INTO users (email, password, first_name, last_name, role, security_question, security_answer, is_verified, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, TRUE, TRUE)
            ");
            $stmt->execute([
                $user['email'],
                $user['password'],
                $user['first_name'],
                $user['last_name'],
                $user['role'],
                'What was your first pet\'s name?',
                $answer_hash
            ]);
            echo "✅ Created user: " . $user['email'] . "<br>";
        } else {
            // Update existing user with security question
            $update = $conn->prepare("
                UPDATE users 
                SET security_question = ?, security_answer = ?
                WHERE email = ?
            ");
            $update->execute([
                'What was your first pet\'s name?',
                $answer_hash,
                $user['email']
            ]);
            echo "✅ Updated user: " . $user['email'] . "<br>";
        }
    }
    
    // Also update admin
    $admin_update = $conn->prepare("
        UPDATE users 
        SET security_question = ?, security_answer = ?
                WHERE email = 'admin@ctu.edu.ph'
    ");
    $admin_update->execute([
        'What was your first pet\'s name?',
        $answer_hash
    ]);
    echo "✅ Updated admin user<br><br>";
    
    echo "<strong style='color: green; font-size: 16px;'>Setup Complete! ✅</strong><br><br>";
    echo "<strong>Test Credentials:</strong><br>";
    echo "Email: <code>student@test.com</code> | Password: <code>student123</code><br>";
    echo "Email: <code>tutor@test.com</code> | Password: <code>tutor123</code><br>";
    echo "Email: <code>admin@ctu.edu.ph</code> | Password: <code>admin123</code><br><br>";
    echo "<strong>Security Question Answer for all:</strong> <code>fluffy</code><br><br>";
    echo "<a href='forgot-password.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Forgot Password</a>";
    
} catch (PDOException $e) {
    echo "❌ Error: " . htmlspecialchars($e->getMessage());
}
?>
