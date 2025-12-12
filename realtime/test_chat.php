<?php
/**
 * Chat System Test Script
 * Tests the real-time chat functionality
 * 
 * Run: php realtime/test_chat.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/chat_service.php';

echo "========================================\n";
echo "CTU Tutoring Portal - Chat System Test\n";
echo "========================================\n\n";

$db = new Database();
$conn = $db->getConnection();

// Test 1: Check database connection
echo "Test 1: Database Connection\n";
try {
    $stmt = $conn->query("SELECT 1");
    echo "✓ Database connection successful\n\n";
} catch (Exception $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n\n";
    exit(1);
}

// Test 2: Check chat_messages table
echo "Test 2: Chat Messages Table\n";
try {
    $stmt = $conn->query("SHOW TABLES LIKE 'chat_messages'");
    if ($stmt->fetch()) {
        echo "✓ chat_messages table exists\n";
        
        // Check structure
        $stmt = $conn->query("DESCRIBE chat_messages");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $required = ['id', 'session_id', 'user_id', 'message', 'message_type', 'is_read', 'created_at'];
        $missing = array_diff($required, $columns);
        
        if (empty($missing)) {
            echo "✓ All required columns present\n\n";
        } else {
            echo "✗ Missing columns: " . implode(', ', $missing) . "\n\n";
        }
    } else {
        echo "✗ chat_messages table does not exist\n";
        echo "  Run: mysql -u root -p ctu_tutoring_portal < realtime/chat_schema.sql\n\n";
    }
} catch (Exception $e) {
    echo "✗ Error checking table: " . $e->getMessage() . "\n\n";
}

// Test 3: Check user_presence table
echo "Test 3: User Presence Table\n";
try {
    $stmt = $conn->query("SHOW TABLES LIKE 'user_presence'");
    if ($stmt->fetch()) {
        echo "✓ user_presence table exists\n\n";
    } else {
        echo "⚠ user_presence table does not exist (optional)\n";
        echo "  Run: mysql -u root -p ctu_tutoring_portal < realtime/chat_schema.sql\n\n";
    }
} catch (Exception $e) {
    echo "⚠ Error checking table: " . $e->getMessage() . "\n\n";
}

// Test 4: Test Chat Service
echo "Test 4: Chat Service\n";
try {
    $chatService = new RealtimeChatService();
    echo "✓ Chat service initialized\n";
    
    // Check if we can get a test session
    $stmt = $conn->query("SELECT id FROM sessions LIMIT 1");
    $testSession = $stmt->fetch();
    
    if ($testSession) {
        echo "✓ Test session found (ID: {$testSession['id']})\n\n";
    } else {
        echo "⚠ No sessions found for testing\n\n";
    }
} catch (Exception $e) {
    echo "✗ Chat service error: " . $e->getMessage() . "\n\n";
}

// Test 5: Check WebSocket server dependencies
echo "Test 5: WebSocket Server Dependencies\n";
$dependencies = [
    'Ratchet\\Server\\IoServer' => 'cboden/ratchet',
    'React\\EventLoop\\Loop' => 'react/event-loop'
];

$allInstalled = true;
foreach ($dependencies as $class => $package) {
    if (class_exists($class) || interface_exists($class)) {
        echo "✓ {$package} installed\n";
    } else {
        echo "✗ {$package} not installed\n";
        echo "  Run: composer require {$package}\n";
        $allInstalled = false;
    }
}

if ($allInstalled) {
    echo "\n✓ All dependencies installed\n\n";
} else {
    echo "\n⚠ Some dependencies missing\n\n";
}

// Test 6: Check PHP extensions
echo "Test 6: PHP Extensions\n";
$extensions = ['sockets', 'mbstring', 'pdo', 'pdo_mysql'];
$allLoaded = true;

foreach ($extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "✓ {$ext} extension loaded\n";
    } else {
        echo "✗ {$ext} extension not loaded\n";
        $allLoaded = false;
    }
}

if ($allLoaded) {
    echo "\n✓ All required extensions loaded\n\n";
} else {
    echo "\n⚠ Some extensions missing\n";
    echo "  Enable them in php.ini and restart web server\n\n";
}

// Test 7: Check upload directory
echo "Test 7: Upload Directory\n";
$uploadDir = __DIR__ . '/../uploads/chat';
if (is_dir($uploadDir)) {
    echo "✓ Upload directory exists\n";
    if (is_writable($uploadDir)) {
        echo "✓ Upload directory is writable\n\n";
    } else {
        echo "✗ Upload directory is not writable\n";
        echo "  Run: chmod 755 {$uploadDir}\n\n";
    }
} else {
    echo "⚠ Upload directory does not exist\n";
    if (mkdir($uploadDir, 0755, true)) {
        echo "✓ Created upload directory\n\n";
    } else {
        echo "✗ Failed to create upload directory\n\n";
    }
}

// Test 8: Port availability
echo "Test 8: Port 8080 Availability\n";
$port = 8080;
$connection = @fsockopen('localhost', $port, $errno, $errstr, 1);
if ($connection) {
    echo "⚠ Port {$port} is already in use\n";
    echo "  WebSocket server may already be running\n";
    fclose($connection);
} else {
    echo "✓ Port {$port} is available\n";
}
echo "\n";

// Summary
echo "========================================\n";
echo "Test Summary\n";
echo "========================================\n";
echo "If all tests passed, you can start the WebSocket server:\n";
echo "  php realtime/websocket_server.php\n";
echo "\n";
echo "Or use the startup script:\n";
echo "  start_realtime.bat (Windows)\n";
echo "  ./start_realtime.sh (Linux/Mac)\n";
echo "========================================\n";





