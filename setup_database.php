<?php
// Database setup script for CTU Tutoring Portal
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h2>CTU Tutoring Portal - Database Setup</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    if (!$conn) {
        echo "❌ Database connection failed. Please check your database configuration.<br>";
        exit;
    }
    
    echo "✅ Database connection successful<br>";
    
    // Check if database exists and has tables
    $stmt = $conn->prepare("SHOW TABLES LIKE 'users'");
    $stmt->execute();
    $tableExists = $stmt->fetch();
    
    if (!$tableExists) {
        echo "❌ Database tables not found. Please run the SQL schema first.<br>";
        echo "Go to phpMyAdmin and run the SQL from config/init_fixed.sql<br>";
        exit;
    }
    
    echo "✅ Database tables found<br>";
    
    // Check for existing users
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users");
    $stmt->execute();
    $result = $stmt->fetch();
    $userCount = $result['count'];
    
    echo "📊 Current users in database: {$userCount}<br><br>";
    
    // Create test student accounts if they don't exist
    $testStudents = [
        [
            'email' => 'student@test.com',
            'password' => 'student123',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'role' => 'student'
        ],
        [
            'email' => 'jane.student@test.com',
            'password' => 'student123',
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'role' => 'student'
        ],
        [
            'email' => 'mike.student@test.com',
            'password' => 'student123',
            'first_name' => 'Mike',
            'last_name' => 'Johnson',
            'role' => 'student'
        ]
    ];
    
    $createdStudents = 0;
    $existingStudents = 0;
    
    foreach ($testStudents as $student) {
        // Check if student already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$student['email']]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            echo "👤 Student {$student['email']} already exists<br>";
            $existingStudents++;
        } else {
            // Create student
            $hashedPassword = hashPassword($student['password']);
            
            $stmt = $conn->prepare("
                INSERT INTO users (email, password, first_name, last_name, role, is_verified, is_active, created_at) 
                VALUES (?, ?, ?, ?, ?, TRUE, TRUE, NOW())
            ");
            
            $success = $stmt->execute([
                $student['email'],
                $hashedPassword,
                $student['first_name'],
                $student['last_name'],
                $student['role']
            ]);
            
            if ($success) {
                echo "✅ Created student: {$student['email']} (Password: {$student['password']})<br>";
                $createdStudents++;
                
                // Create student profile
                $userId = $conn->lastInsertId();
                $stmt = $conn->prepare("
                    INSERT INTO student_profiles (user_id, student_id, year_level, course, bio) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                
                $studentId = 'STU' . str_pad($userId, 4, '0', STR_PAD_LEFT);
                $yearLevels = ['1st Year', '2nd Year', '3rd Year', '4th Year'];
                $courses = ['Computer Science', 'Information Technology', 'Computer Engineering'];
                
                $stmt->execute([
                    $userId,
                    $studentId,
                    $yearLevels[array_rand($yearLevels)],
                    $courses[array_rand($courses)],
                    'I am a student looking for tutoring help.'
                ]);
                
                echo "&nbsp;&nbsp;📋 Student profile created<br>";
            } else {
                echo "❌ Failed to create student: {$student['email']}<br>";
            }
        }
    }
    
    // Create test tutor accounts
    $testTutors = [
        [
            'email' => 'tutor@test.com',
            'password' => 'tutor123',
            'first_name' => 'Dr. Sarah',
            'last_name' => 'Wilson',
            'role' => 'tutor'
        ],
        [
            'email' => 'prof.tutor@test.com',
            'password' => 'tutor123',
            'first_name' => 'Prof. Mark',
            'last_name' => 'Davis',
            'role' => 'tutor'
        ]
    ];
    
    $createdTutors = 0;
    
    foreach ($testTutors as $tutor) {
        // Check if tutor already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$tutor['email']]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            echo "👨‍🏫 Tutor {$tutor['email']} already exists<br>";
        } else {
            // Create tutor
            $hashedPassword = hashPassword($tutor['password']);
            
            $stmt = $conn->prepare("
                INSERT INTO users (email, password, first_name, last_name, role, is_verified, is_active, created_at) 
                VALUES (?, ?, ?, ?, ?, TRUE, TRUE, NOW())
            ");
            
            $success = $stmt->execute([
                $tutor['email'],
                $hashedPassword,
                $tutor['first_name'],
                $tutor['last_name'],
                $tutor['role']
            ]);
            
            if ($success) {
                echo "✅ Created tutor: {$tutor['email']} (Password: {$tutor['password']})<br>";
                $createdTutors++;
                
                // Create tutor profile
                $userId = $conn->lastInsertId();
                $stmt = $conn->prepare("
                    INSERT INTO tutor_profiles (user_id, employee_id, is_peer_tutor, hourly_rate, bio, experience_years, is_available, verification_status) 
                    VALUES (?, ?, ?, ?, ?, ?, TRUE, 'approved')
                ");
                
                $employeeId = 'TUT' . str_pad($userId, 4, '0', STR_PAD_LEFT);
                
                $stmt->execute([
                    $userId,
                    $employeeId,
                    false, // Not a peer tutor
                    50.00,
                    'Experienced tutor with years of teaching experience.',
                    rand(2, 10)
                ]);
                
                echo "&nbsp;&nbsp;📋 Tutor profile created<br>";
            } else {
                echo "❌ Failed to create tutor: {$tutor['email']}<br>";
            }
        }
    }
    
    echo "<br><h3>Setup Summary:</h3>";
    echo "✅ Students created: {$createdStudents}<br>";
    echo "👤 Existing students: {$existingStudents}<br>";
    echo "✅ Tutors created: {$createdTutors}<br>";
    
    echo "<br><h3>Test Accounts:</h3>";
    echo "<strong>Students:</strong><br>";
    echo "• student@test.com / student123<br>";
    echo "• jane.student@test.com / student123<br>";
    echo "• mike.student@test.com / student123<br><br>";
    
    echo "<strong>Tutors:</strong><br>";
    echo "• tutor@test.com / tutor123<br>";
    echo "• prof.tutor@test.com / tutor123<br><br>";
    
    echo "<strong>Admin:</strong><br>";
    echo "• admin@ctu.edu.ph / admin123<br><br>";
    
    echo "<a href='login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "<br>Please make sure:<br>";
    echo "1. WAMP is running<br>";
    echo "2. MySQL service is started<br>";
    echo "3. Database 'ctu_tutoring_portal' exists<br>";
    echo "4. Tables are created (run config/init_fixed.sql in phpMyAdmin)<br>";
}
?>
