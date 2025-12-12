<?php
// Check what's actually in the database
require_once 'config/database.php';

echo "<h2>Database Reality Check</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "✅ Database connected<br><br>";
    
    // Check users
    $stmt = $conn->query("SELECT id, first_name, last_name, role FROM users ORDER BY id");
    $users = $stmt->fetchAll();
    echo "<h3>Users in database:</h3>";
    if (empty($users)) {
        echo "❌ NO USERS FOUND!<br>";
    } else {
        foreach ($users as $user) {
            echo "ID: {$user['id']}, Name: {$user['first_name']} {$user['last_name']}, Role: {$user['role']}<br>";
        }
    }
    
    // Check subjects
    $stmt = $conn->query("SELECT id, name FROM subjects ORDER BY id");
    $subjects = $stmt->fetchAll();
    echo "<br><h3>Subjects in database:</h3>";
    if (empty($subjects)) {
        echo "❌ NO SUBJECTS FOUND!<br>";
    } else {
        foreach ($subjects as $subject) {
            echo "ID: {$subject['id']}, Name: {$subject['name']}<br>";
        }
    }
    
    // Check if we have any tutors
    $stmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'tutor'");
    $tutorCount = $stmt->fetch()['count'];
    echo "<br><h3>Tutor Count: $tutorCount</h3>";
    
    // Check if we have any subjects
    $stmt = $conn->query("SELECT COUNT(*) as count FROM subjects");
    $subjectCount = $stmt->fetch()['count'];
    echo "<h3>Subject Count: $subjectCount</h3>";
    
    if ($tutorCount == 0) {
        echo "<br>❌ <strong>PROBLEM FOUND:</strong> No tutors in database!<br>";
        echo "The API is looking for tutor_id = 1, but there are no tutors.<br>";
    }
    
    if ($subjectCount == 0) {
        echo "<br>❌ <strong>PROBLEM FOUND:</strong> No subjects in database!<br>";
        echo "The API is looking for subject_id = 1, but there are no subjects.<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage();
}
?>
