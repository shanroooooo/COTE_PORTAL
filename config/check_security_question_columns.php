<?php
require_once 'database.php';

function checkAndAddSecurityQuestionColumns() {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if columns exist
        $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'security_question'");
        $securityQuestionColumnExists = $stmt->rowCount() > 0;
        
        $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'security_answer'");
        $securityAnswerColumnExists = $stmt->rowCount() > 0;
        
        if (!$securityQuestionColumnExists || !$securityAnswerColumnExists) {
            // Add missing columns
            if (!$securityQuestionColumnExists) {
                $conn->exec("ALTER TABLE users ADD COLUMN security_question VARCHAR(255) AFTER phone");
                echo "Added security_question column to users table.\n";
            }
            
            if (!$securityAnswerColumnExists) {
                $conn->exec("ALTER TABLE users ADD COLUMN security_answer VARCHAR(255) AFTER security_question");
                echo "Added security_answer column to users table.\n";
            }
            
            echo "Database structure updated successfully.\n";
        } else {
            echo "Security question columns already exist in the users table.\n";
        }
        
        // Test the registration data handling
        testRegistrationData();
        
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}

function testRegistrationData() {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Get the most recently registered user
        $stmt = $conn->query("SELECT id, email, first_name, security_question FROM users ORDER BY created_at DESC LIMIT 1");
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            echo "\nMost recent user registration:\n";
            echo "- ID: " . $user['id'] . "\n";
            echo "- Name: " . $user['first_name'] . "\n";
            echo "- Email: " . $user['email'] . "\n";
            
            if (isset($user['security_question'])) {
                echo "- Security Question: " . $user['security_question'] . "\n";
                
                // Check if security_answer is hashed
                $stmt = $conn->prepare("SELECT security_answer FROM users WHERE id = ?");
                $stmt->execute([$user['id']]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result) {
                    $isHashed = password_verify('test', $result['security_answer']) || 
                               (strlen($result['security_answer']) === 60 && preg_match('/^\$2[ayb]\$.{56}$/', $result['security_answer']));
                    
                    echo "- Security Answer: " . ($isHashed ? "[HASHED]" : $result['security_answer']) . "\n";
                    
                    if (!$isHashed && !empty($result['security_answer'])) {
                        echo "WARNING: Security answer is not hashed! Please update the registration process.\n";
                    }
                }
            } else {
                echo "- Security Question: Not set\n";
            }
        } else {
            echo "No users found in the database.\n";
        }
        
    } catch (PDOException $e) {
        echo "Error testing registration data: " . $e->getMessage() . "\n";
    }
}

// Run the check
checkAndAddSecurityQuestionColumns();

echo "\nTo verify the security question is being saved:";
echo "\n1. Register a new account with a security question and answer";
echo "\n2. Run this script again to verify the data was saved correctly\n";
?>
