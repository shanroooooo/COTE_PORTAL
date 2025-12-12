<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    $stmt = $conn->prepare("SELECT id, email, first_name, security_question, security_answer FROM users LIMIT 10");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>All Users in Database:</h2>";
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Email</th><th>Name</th><th>Security Question</th><th>Has Answer</th></tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td>" . htmlspecialchars($user['first_name']) . "</td>";
        echo "<td>" . htmlspecialchars($user['security_question'] ?? 'NOT SET') . "</td>";
        echo "<td>" . (!empty($user['security_answer']) ? '✅ YES' : '❌ NO') . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    echo "<h3>Summary:</h3>";
    echo "<p>Total users: " . count($users) . "</p>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
