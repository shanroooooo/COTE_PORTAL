<?php
/**
 * Real-time Chat Interface
 * Chat component for sessions
 */

session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    die('Unauthorized');
}

$user_id = $_SESSION['user_id'];
$session_id = (int)($_GET['session_id'] ?? 0);

if ($session_id <= 0) {
    die('Invalid session ID');
}

// Verify user has access to this session
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("
        SELECT s.*, u1.first_name as student_name, u1.last_name as student_last_name,
               u2.first_name as tutor_name, u2.last_name as tutor_last_name
        FROM sessions s
        INNER JOIN users u1 ON s.student_id = u1.id
        INNER JOIN users u2 ON s.tutor_id = u2.id
        WHERE s.id = ? AND (s.student_id = ? OR s.tutor_id = ?)
    ");
    $stmt->execute([$session_id, $user_id, $user_id]);
    $session = $stmt->fetch();
    
    if (!$session) {
        die('Access denied');
    }
} catch (Exception $e) {
    die('Database error');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - Session <?php echo $session_id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            height: 100vh;
            overflow: hidden;
            background: #000000;
            background-image: 
                radial-gradient(circle at 20% 50%, rgba(102, 126, 234, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(32, 201, 151, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 20%, rgba(118, 75, 162, 0.1) 0%, transparent 50%);
            color: white;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            position: relative;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.02) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.02) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: gridMove 20s linear infinite;
            pointer-events: none;
            z-index: 0;
        }
        
        @keyframes gridMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }
        
        .chat-wrapper {
            height: 100vh;
            display: flex;
            background: #000000;
            position: relative;
            z-index: 1;
        }
        
        /* Left Sidebar - Dark Theme */
        .chat-sidebar {
            width: 260px;
            background: rgba(26, 26, 26, 0.95);
            display: flex;
            flex-direction: column;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
        }
        
        .sidebar-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            box-shadow: 0 2px 10px rgba(102, 126, 234, 0.2);
        }
        
        .sidebar-header i {
            font-size: 1.15rem;
            opacity: 0.95;
        }
        
        .sidebar-header h5 {
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: 0.3px;
        }
        
        .sidebar-content {
            flex: 1;
            padding: 1.25rem;
            overflow-y: auto;
            background: transparent;
        }
        
        .participants-section {
            margin-bottom: 0;
        }
        
        .participants-list {
            list-style: none;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .participant-item {
            padding: 0.875rem;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.06);
            transition: all 0.2s ease;
        }
        
        .participant-item:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.1);
            transform: translateX(3px);
        }
        
        .participant-name {
            font-weight: 500;
            color: rgba(255, 255, 255, 0.95);
            margin-bottom: 0.3rem;
            font-size: 0.9rem;
            letter-spacing: 0.2px;
        }
        
        .participant-status {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.65);
        }
        
        .presence-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }
        
        .presence-dot.online {
            background: #20c997;
            box-shadow: 0 0 8px rgba(32, 201, 151, 0.6);
            animation: presencePulse 2s ease-in-out infinite;
        }
        
        @keyframes presencePulse {
            0%, 100% { 
                box-shadow: 0 0 8px rgba(32, 201, 151, 0.6);
                transform: scale(1);
            }
            50% { 
                box-shadow: 0 0 12px rgba(32, 201, 151, 0.8);
                transform: scale(1.1);
            }
        }
        
        .presence-dot.away {
            background: #ffc107;
            box-shadow: 0 0 8px rgba(255, 193, 7, 0.6);
        }
        
        .presence-dot.busy {
            background: #dc3545;
            box-shadow: 0 0 8px rgba(220, 53, 69, 0.6);
        }
        
        .presence-dot.offline {
            background: #6c757d;
        }
        
        /* Main Chat Area - Dark Theme */
        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #000000;
        }
        
        .chat-header {
            position: sticky;
            top: 0;
            padding: 1rem 1.5rem;
            background: rgba(26, 26, 26, 0.9);
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(12px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 2;
        }
        
        .chat-header .title {
            display: flex;
            align-items: center;
            gap: .5rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.95);
        }
        
        .chat-header .meta {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
        }
        
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 2rem 1.5rem;
            background: #000000;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            max-width: 960px;
            margin: 0;
            width: 100%;
        }
        
        .chat-message {
            margin-bottom: 0;
            padding: 0.75rem 1rem;
            border-radius: 16px;
            max-width: 65%;
            word-wrap: break-word;
            position: relative;
            animation: messageSlideIn 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            transition: all 0.2s ease;
            backdrop-filter: blur(10px);
        }
        
        @keyframes messageSlideIn {
            from {
                opacity: 0;
                transform: translateY(15px) scale(0.96);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .chat-message:hover {
            transform: translateY(-1px);
        }
        
        .chat-message.deleting {
            animation: messageDelete 0.35s cubic-bezier(0.55, 0.055, 0.675, 0.19) forwards;
        }
        
        @keyframes messageDelete {
            to {
                opacity: 0;
                transform: scale(0.85) translateX(30px);
                max-height: 0;
                margin-bottom: 0;
                padding: 0;
            }
        }
        
        .own-message {
            background: linear-gradient(135deg, #20c997 0%, #1db584 100%);
            color: white;
            margin-left: auto;
            border-bottom-right-radius: 6px;
            box-shadow: 0 2px 12px rgba(32, 201, 151, 0.25);
        }
        
        .own-message:hover {
            box-shadow: 0 4px 20px rgba(32, 201, 151, 0.35);
        }
        
        .other-message {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.95);
            margin-right: auto;
            border-bottom-left-radius: 6px;
        }
        
        .other-message:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.12);
        }
        
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.4rem;
            gap: 0.75rem;
        }
        
        .message-header-left {
            display: flex;
            align-items: baseline;
            gap: 0.5rem;
            flex: 1;
            min-width: 0;
        }
        
        .message-header strong {
            font-size: 0.85rem;
            font-weight: 600;
            letter-spacing: 0.3px;
            white-space: nowrap;
        }
        
        .own-message .message-header strong {
            color: rgba(255, 255, 255, 0.98);
        }
        
        .other-message .message-header strong {
            color: rgba(255, 255, 255, 0.95);
        }
        
        .message-header small {
            font-size: 0.7rem;
            opacity: 0.7;
            color: rgba(255, 255, 255, 0.65);
            font-weight: 400;
            white-space: nowrap;
        }
        
        .message-actions {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            opacity: 0;
            transition: opacity 0.25s ease;
            flex-shrink: 0;
        }
        
        .chat-message:hover .message-actions {
            opacity: 1;
        }
        
        .btn-delete-message {
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: rgba(255, 255, 255, 0.7);
            border-radius: 6px;
            padding: 0;
            font-size: 0.7rem;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            backdrop-filter: blur(10px);
        }
        
        .btn-delete-message:hover {
            background: rgba(220, 53, 69, 0.3);
            color: #ff6b7a;
            transform: scale(1.1);
        }
        
        .own-message .btn-delete-message {
            background: rgba(255, 255, 255, 0.15);
            color: rgba(255, 255, 255, 0.8);
        }
        
        .own-message .btn-delete-message:hover {
            background: rgba(255, 255, 255, 0.25);
            color: white;
        }
        
        .message-content {
            word-wrap: break-word;
            line-height: 1.6;
            font-size: 0.95rem;
            letter-spacing: 0.2px;
        }
        
        .own-message .message-content {
            color: rgba(255, 255, 255, 0.98);
        }
        
        .other-message .message-content {
            color: rgba(255, 255, 255, 0.92);
        }
        
        .read-indicator {
            font-size: 0.65rem;
            opacity: 0.75;
            margin-top: 0.35rem;
            text-align: right;
            color: rgba(255, 255, 255, 0.85);
            font-weight: 400;
        }
        
        .own-message .read-indicator {
            color: rgba(255, 255, 255, 0.85);
        }
        
        .chat-input-area {
            padding: 1.25rem 1.5rem;
            background: rgba(26, 26, 26, 0.8);
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
        }
        
        .chat-input-area .input-group {
            max-width: 960px;
            margin: 0 auto;
        }
        
        .input-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .input-group .btn {
            border: none;
            background: transparent;
            color: rgba(255, 255, 255, 0.6);
            padding: 0;
            cursor: pointer;
            transition: all 0.2s ease;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .input-group .btn:hover {
            color: #20c997;
            background: rgba(32, 201, 151, 0.1);
            transform: scale(1.05);
        }
        
        .input-group .form-control {
            flex: 1;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 0.7rem 1.25rem;
            font-size: 0.9rem;
            background: rgba(255, 255, 255, 0.03);
            color: rgba(255, 255, 255, 0.95);
            transition: all 0.2s ease;
        }
        
        .input-group .form-control::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }
        
        .input-group .form-control:focus {
            border-color: rgba(32, 201, 151, 0.4);
            background: rgba(255, 255, 255, 0.05);
            box-shadow: 0 0 0 3px rgba(32, 201, 151, 0.1);
            color: white;
            outline: none;
        }
        
        .input-group .btn-primary {
            background: linear-gradient(135deg, #20c997 0%, #1db584 100%);
            color: white;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            box-shadow: 0 2px 10px rgba(32, 201, 151, 0.3);
            position: relative;
            overflow: hidden;
            transition: all 0.25s ease;
            border: none;
            flex-shrink: 0;
        }
        
        .input-group .btn-primary::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.25);
            transform: translate(-50%, -50%);
            transition: width 0.5s, height 0.5s;
        }
        
        .input-group .btn-primary:hover {
            transform: scale(1.08);
            box-shadow: 0 4px 18px rgba(32, 201, 151, 0.4);
        }
        
        .input-group .btn-primary:active::before {
            width: 200px;
            height: 200px;
        }
        
        .input-group .btn-primary:active {
            transform: scale(0.96);
        }
        
        .typing-indicator {
            padding: 0.6rem 1rem;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 14px;
            margin-bottom: 0.75rem;
            display: none;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.65);
            max-width: fit-content;
            animation: typingIndicatorSlide 0.3s ease-out;
        }
        
        @keyframes typingIndicatorSlide {
            from {
                opacity: 0;
                transform: translateY(5px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .typing-dots {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-right: 0.5rem;
        }
        
        .typing-dots span {
            display: inline-block;
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            animation: typing 1.4s infinite ease-in-out;
        }
        
        .typing-dots span:nth-child(1) { animation-delay: -0.32s; }
        .typing-dots span:nth-child(2) { animation-delay: -0.16s; }
        
        @keyframes typing {
            0%, 80%, 100% { 
                transform: scale(0.8); 
                opacity: 0.4; 
            }
            40% { 
                transform: scale(1); 
                opacity: 1; 
            }
        }
        
        .file-message {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 0.75rem;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            margin-top: 0.4rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .own-message .file-message {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(255, 255, 255, 0.15);
        }
        
        .file-message i {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        .file-message a {
            color: inherit;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: opacity 0.2s ease;
        }
        
        .file-message a:hover {
            opacity: 0.8;
        }
        
        .file-message small {
            font-size: 0.75rem;
            opacity: 0.7;
            margin-left: auto;
        }
        
        .connection-status {
            position: fixed;
            top: 15px;
            right: 15px;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4);
        }
        
        .connection-status.connected {
            background: linear-gradient(135deg, #20c997 0%, #17a2b8 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(32, 201, 151, 0.4);
            animation: statusPulse 2s ease-in-out infinite;
        }
        
        @keyframes statusPulse {
            0%, 100% { box-shadow: 0 4px 15px rgba(32, 201, 151, 0.4); }
            50% { box-shadow: 0 4px 20px rgba(32, 201, 151, 0.6), 0 0 30px rgba(32, 201, 151, 0.3); }
        }
        
        .connection-status.disconnected {
            background: #dc3545;
            color: white;
        }
        
        .connection-status.connecting {
            background: #ffc107;
            color: #000;
        }
        
        /* File Upload Form */
        #file-upload-form {
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid #333333;
        }
        
        #file-upload-form .input-group {
            gap: 0.25rem;
        }
        
        #file-upload-form .form-control {
            border-radius: 8px;
            font-size: 0.875rem;
            background: rgba(255, 255, 255, 0.05);
            color: white;
            border: 1px solid #333333;
        }
        
        #file-upload-form .form-control:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: #20c997;
        }
        
        #file-upload-form .btn {
            border-radius: 8px;
            padding: 0.5rem 1rem;
        }
        
        #file-upload-form .btn-success {
            background: linear-gradient(135deg, #20c997 0%, #17a2b8 100%);
            border: none;
            color: white;
        }
        
        #file-upload-form .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
        }
        
        #file-upload-form .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.15);
        }
        
        /* Scrollbar Styling - Dark Theme */
        .chat-messages::-webkit-scrollbar,
        .sidebar-content::-webkit-scrollbar {
            width: 8px;
        }
        
        .chat-messages::-webkit-scrollbar-track,
        .sidebar-content::-webkit-scrollbar-track {
            background: #1a1a1a;
        }
        
        .chat-messages::-webkit-scrollbar-thumb,
        .sidebar-content::-webkit-scrollbar-thumb {
            background: #333333;
            border-radius: 4px;
        }
        
        .chat-messages::-webkit-scrollbar-thumb:hover,
        .sidebar-content::-webkit-scrollbar-thumb:hover {
            background: #444444;
        }
    </style>
</head>
<body data-user-id="<?php echo $user_id; ?>" data-user-role="<?php echo $_SESSION['user_role']; ?>" data-session-id="<?php echo $session_id; ?>" data-session-token="<?php echo session_id(); ?>" data-other-user-id="<?php echo $session['student_id'] == $user_id ? $session['tutor_id'] : $session['student_id']; ?>">
    <!-- Connection Status Indicator -->
    <div id="connection-status" class="connection-status connecting">
        <i class="fas fa-circle-notch fa-spin me-1"></i>
        Connecting...
    </div>
    
    <div class="chat-wrapper">
        <!-- Left Sidebar -->
        <div class="chat-sidebar">
            <div class="sidebar-header">
                <i class="fas fa-comments"></i>
                <h5>Session Chat</h5>
            </div>
            <div class="sidebar-content">
                <div class="participants-section">
                    <ul class="participants-list">
                        <li class="participant-item">
                            <div class="participant-name">
                                <?php 
                                $currentUserName = ($session['student_id'] == $user_id) 
                                    ? htmlspecialchars($session['student_name'] . ' ' . $session['student_last_name'])
                                    : htmlspecialchars($session['tutor_name'] . ' ' . $session['tutor_last_name']);
                                echo $currentUserName;
                                ?>
                            </div>
                            <div class="participant-status">
                                <span>You</span>
                            </div>
                        </li>
                        <li class="participant-item">
                            <div class="participant-name">
                                <?php 
                                $otherUserName = ($session['student_id'] == $user_id) 
                                    ? htmlspecialchars($session['tutor_name'] . ' ' . $session['tutor_last_name'])
                                    : htmlspecialchars($session['student_name'] . ' ' . $session['student_last_name']);
                                echo $otherUserName;
                                ?>
                            </div>
                            <div class="participant-status">
                                <!-- Status indicator removed -->
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Main Chat Area -->
        <div class="chat-main">
            <div class="chat-header">
                <div class="title"><i class="fas fa-comments"></i> Session <?php echo $session_id; ?></div>
                <div class="meta">
                    <span class="badge bg-secondary">You: <?php echo ($session['student_id'] == $user_id) ? htmlspecialchars($session['student_name'].' '.$session['student_last_name']) : htmlspecialchars($session['tutor_name'].' '.$session['tutor_last_name']); ?></span>
                    <span class="badge bg-dark">With: <?php echo ($session['student_id'] == $user_id) ? htmlspecialchars($session['tutor_name'].' '.$session['tutor_last_name']) : htmlspecialchars($session['student_name'].' '.$session['student_last_name']); ?></span>
                </div>
            </div>
            <!-- Chat Messages -->
            <div class="chat-messages" id="chat-messages">
                <!-- Messages will be loaded here -->
            </div>
            
            <!-- Chat Input -->
            <div class="chat-input-area">
                <!-- Typing Indicator -->
                <div class="typing-indicator" id="typing-indicator">
                    <!-- Typing indicator will appear here -->
                </div>
                <form id="chat-form">
                    <div class="input-group">
                        <button type="button" class="btn" onclick="toggleFileUpload()" title="Attach file">
                            <i class="fas fa-paperclip"></i>
                        </button>
                        <input type="text" class="form-control" id="message-input" placeholder="Type your message..." autocomplete="off">
                        <button type="submit" class="btn btn-primary" title="Send message">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </form>
                
                <!-- File Upload Form (Hidden) -->
                <form id="file-upload-form" style="display: none;" enctype="multipart/form-data">
                    <div class="input-group">
                        <input 
                            type="file" 
                            class="form-control" 
                            id="file-input" 
                            accept="
                                image/*,
                                application/pdf,
                                text/plain,
                                application/msword,
                                application/vnd.openxmlformats-officedocument.wordprocessingml.document
                            ">
                        <button type="button" class="btn btn-success" onclick="uploadFile()">
                            <i class="fas fa-upload"></i> Upload
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="cancelFileUpload()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/realtime_sse.js"></script>
    <script>
        // Update presence status
        function updatePresenceStatus() {
            const otherUserId = document.body.dataset.otherUserId;
            if (!otherUserId) return;

            fetch(`../api/realtime_chat.php?action=get_user_presence&user_ids[]=${otherUserId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.presences && data.presences[otherUserId]) {
                        const presence = data.presences[otherUserId];
                        const statusElement = document.getElementById('presence-indicator');
                        const statusText = document.getElementById('presence-text');
                        
                        if (statusElement && statusText) {
                            if (presence.status === 'online') {
                                statusElement.className = 'presence-dot online';
                                statusElement.title = 'Online';
                            } else {
                                statusElement.className = 'presence-dot offline';
                                statusElement.title = 'Offline';
                            }
                        }
                    }
                })
                .catch(error => console.error('Error updating presence:', error));
        }

        // Update presence status every 30 seconds
        setInterval(updatePresenceStatus, 30000);

        // Initial update
        document.addEventListener('DOMContentLoaded', function() {
            updatePresenceStatus();
            
            // Also update presence when the window gains focus
            window.addEventListener('focus', updatePresenceStatus);
        });
        let typingTimeout;
        let isTyping = false;
        let chatSSE = null;
        
        // Initialize chat with SSE
        document.addEventListener('DOMContentLoaded', function() {
            loadChatHistory();
            setupChatEventListeners();
            
            // Initialize SSE connection after chat history loads
            setTimeout(() => {
                initializeSSE();
            }, 500);
        });
        
        function initializeSSE() {
            // Get the last message ID from the chat history
            const chatMessages = document.getElementById('chat-messages');
            const lastMessage = chatMessages.querySelector('.chat-message:last-child');
            let lastMessageId = 0;
            
            if (lastMessage) {
                lastMessageId = parseInt(lastMessage.dataset.messageId) || 0;
            }
            
            // Create SSE connection
            chatSSE = new RealtimeChatSSE(<?php echo $session_id; ?>, <?php echo $user_id; ?>);
            chatSSE.setLastMessageId(lastMessageId);
            chatSSE.connect();
            
            // Listen for chat messages
            window.addEventListener('chatMessage', function(event) {
                const message = event.detail;
                if (message.session_id == <?php echo $session_id; ?>) {
                    addChatMessage(message);
                }
            });
            
            // Listen for read receipts
            window.addEventListener('readReceipt', function(event) {
                const receipt = event.detail;
                if (receipt.session_id == <?php echo $session_id; ?>) {
                    updateReadReceipt(receipt);
                }
            });
            
            // Listen for typing indicators
            window.addEventListener('typingIndicator', function(event) {
                const indicator = event.detail;
                if (indicator.session_id == <?php echo $session_id; ?>) {
                    updateTypingIndicator(indicator);
                }
            });
        }
        
        function setupChatEventListeners() {
            const messageInput = document.getElementById('message-input');
            const chatForm = document.getElementById('chat-form');
            
            if (!messageInput || !chatForm) {
                console.error('Chat form elements not found');
                return;
            }
            
            // Send message on form submit (single handler)
            chatForm.addEventListener('submit', function(e) {
                e.preventDefault();
                console.log('Form submitted, calling sendMessage');
                sendMessage();
            });
            
            // Handle typing indicator
            messageInput.addEventListener('input', function() {
                if (!isTyping) {
                    isTyping = true;
                    sendTypingIndicator(true);
                }
                
                clearTimeout(typingTimeout);
                typingTimeout = setTimeout(() => {
                    isTyping = false;
                    sendTypingIndicator(false);
                }, 1000);
            });
            
            // Handle Enter key
            messageInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    console.log('Enter key pressed, calling sendMessage');
                    sendMessage();
                }
            });
        }
        
        function loadChatHistory() {
            fetch(`../api/realtime_chat.php?action=get_chat_history&session_id=<?php echo $session_id; ?>`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const chatMessages = document.getElementById('chat-messages');
                        chatMessages.innerHTML = '';
                        
                        data.messages.forEach(message => {
                            addChatMessage(message);
                        });
                        
                        scrollToBottom();
                    }
                })
                .catch(error => {
                    console.error('Error loading chat history:', error);
                });
        }
        
        function isRealtimeConnected() {
            return chatSSE && chatSSE.isConnected;
        }
        
        // Make sendMessage globally accessible
        window.sendMessage = function sendMessage() {
            console.log('sendMessage function called');
            const messageInput = document.getElementById('message-input');
            
            if (!messageInput) {
                console.error('Message input element not found');
                alert('Chat input not found. Please refresh the page.');
                return;
            }
            
            const message = messageInput.value.trim();
            console.log('Message to send:', message);
            
            if (!message) {
                console.log('Empty message, not sending');
                return;
            }
            
            // Disable input while sending
            messageInput.disabled = true;
            const submitButton = document.querySelector('#chat-form button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
            }
            
            const sessionId = <?php echo $session_id; ?>;
            console.log('Sending message to API:', {
                action: 'send_message',
                session_id: sessionId,
                message: message
            });
            
            fetch('../api/realtime_chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'send_message',
                    session_id: sessionId,
                    message: message,
                    message_type: 'text'
                })
            })
            .then(response => {
                console.log('Response received:', response.status, response.statusText);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                messageInput.disabled = false;
                if (submitButton) {
                    submitButton.disabled = false;
                }
                
                if (data.success) {
                    messageInput.value = '';
                    
                    // Add message immediately to show it was sent
                    if (data.realtime_data) {
                        addChatMessage(data.realtime_data);
                    } else {
                        // If no realtime_data, reload history
                        setTimeout(() => {
                            loadChatHistory();
                        }, 300);
                    }
                    
                    // If SSE isn't connected, reload history as fallback
                    if (!isRealtimeConnected()) {
                        setTimeout(() => {
                            loadChatHistory();
                        }, 500);
                    }
                } else {
                    console.error('Error sending message:', data.message);
                    alert(data.message || 'Failed to send message. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error sending message:', error);
                messageInput.disabled = false;
                if (submitButton) {
                    submitButton.disabled = false;
                }
                alert('Unable to send message right now. Please check your connection and try again.\n\nError: ' + error.message);
            });
        };
        
        function sendTypingIndicator(typing) {
            fetch('../api/realtime_chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'send_typing_indicator',
                    session_id: <?php echo $session_id; ?>,
                    is_typing: typing
                })
            });
        }
        
        function addChatMessage(message) {
            const chatMessages = document.getElementById('chat-messages');
            
            // Check if message already exists (prevent duplicates)
            const existingMessage = chatMessages.querySelector(`[data-message-id="${message.message_id || message.id}"]`);
            if (existingMessage) {
                return; // Message already displayed
            }
            
            const messageElement = document.createElement('div');
            
            const isOwnMessage = message.user_id == <?php echo $user_id; ?>;
            messageElement.className = `chat-message ${isOwnMessage ? 'own-message' : 'other-message'}`;
            
            let messageContent = message.message;
            if (message.message_type === 'file') {
                messageContent = `
                    <div class="file-message">
                        <i class="fas fa-file me-2"></i>
                        <a href="${message.file_path}" target="_blank">${message.file_name}</a>
                        <small class="text-muted">(${formatFileSize(message.file_size)})</small>
                    </div>
                `;
            }
            
            const messageId = message.message_id || message.id;
            messageElement.setAttribute('data-message-id', messageId);
            messageElement.innerHTML = `
                <div class="message-header">
                    <div class="message-header-left">
                        <strong>${message.user_name}</strong>
                        <small>${message.formatted_time || (message.timestamp ? new Date(message.timestamp * 1000).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) : '')}</small>
                    </div>
                    ${isOwnMessage ? `
                        <div class="message-actions">
                            <button class="btn-delete-message" onclick="deleteMessage(${messageId})" title="Delete message">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    ` : ''}
                </div>
                <div class="message-content">
                    ${messageContent}
                </div>
                ${isOwnMessage ? '<div class="read-indicator" id="read-indicator-' + (message.message_id || message.id) + '"></div>' : ''}
            `;
            
            chatMessages.appendChild(messageElement);
            scrollToBottom();
            
            // Mark messages as read when new message arrives
            if (!isOwnMessage) {
                markMessagesAsRead();
            }
        }
        
        function scrollToBottom() {
            const chatMessages = document.getElementById('chat-messages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
        
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
        
        // Delete message function
        window.deleteMessage = function deleteMessage(messageId) {
            if (!confirm('Are you sure you want to delete this message?')) {
                return;
            }
            
            const messageElement = document.querySelector(`[data-message-id="${messageId}"]`);
            if (!messageElement) {
                return;
            }
            
            // Add deleting class for animation
            messageElement.classList.add('deleting');
            
            fetch('../api/realtime_chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'delete_message',
                    message_id: messageId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Wait for animation to complete, then remove element
                    setTimeout(() => {
                        if (messageElement && messageElement.parentNode) {
                            messageElement.parentNode.removeChild(messageElement);
                        }
                    }, 300);
                } else {
                    // Remove deleting class on error
                    messageElement.classList.remove('deleting');
                    alert(data.message || 'Failed to delete message');
                }
            })
            .catch(error => {
                console.error('Error deleting message:', error);
                messageElement.classList.remove('deleting');
                alert('Failed to delete message. Please try again.');
            });
        };
        
        function toggleFileUpload() {
            const fileUploadForm = document.getElementById('file-upload-form');
            const messageInput = document.getElementById('message-input');
            
            if (fileUploadForm.style.display === 'none') {
                fileUploadForm.style.display = 'block';
                messageInput.style.display = 'none';
            } else {
                fileUploadForm.style.display = 'none';
                messageInput.style.display = 'block';
            }
        }
        
        function uploadFile() {
            const fileInput = document.getElementById('file-input');
            const file = fileInput.files[0];
            
            if (!file) {
                alert('Please select a file');
                return;
            }
            
            const formData = new FormData();
            formData.append('file', file);
            formData.append('action', 'upload_file');
            formData.append('session_id', <?php echo $session_id; ?>);
            
            fetch('../api/realtime_chat.php', {
                method: 'POST',
                body: formData
            })
            .then(async response => {
                const text = await response.text();
                console.log('Upload response raw:', text);
                try {
                    return JSON.parse(text);
                } catch (e) {
                    throw new Error('Invalid JSON response: ' + text);
                }
            })
            .then(data => {
                if (data.success) {
                    // File message will be added via SSE/history reload
                    cancelFileUpload();
                } else {
                    alert('Error uploading file: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error uploading file:', error);
                alert('Error uploading file: ' + error.message);
            });
        }
        
        function cancelFileUpload() {
            const fileUploadForm = document.getElementById('file-upload-form');
            const messageInput = document.getElementById('message-input');
            const fileInput = document.getElementById('file-input');
            
            fileUploadForm.style.display = 'none';
            messageInput.style.display = 'block';
            fileInput.value = '';
        }
        
        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen();
            } else {
                document.exitFullscreen();
            }
        }
        
        function closeChat() {
            // Disconnect SSE before closing
            if (chatSSE) {
                chatSSE.disconnect();
            }
            
            if (window.opener) {
                window.close();
            } else {
                window.history.back();
            }
        }
        
        // Mark messages as read when chat is opened
        function markMessagesAsRead() {
            fetch('../api/realtime_chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'mark_messages_as_read',
                    session_id: <?php echo $session_id; ?>
                })
            }).catch(error => {
                console.error('Error marking messages as read:', error);
            });
        }
        
        // Update read receipt indicator
        function updateReadReceipt(receipt) {
            const chatMessages = document.getElementById('chat-messages');
            const messageElement = chatMessages.querySelector(`[data-message-id="${receipt.message_id}"]`);
            
            if (messageElement && receipt.user_id != <?php echo $user_id; ?>) {
                // Add or update read indicator
                let readIndicator = messageElement.querySelector('.read-indicator');
                if (!readIndicator) {
                    readIndicator = document.createElement('div');
                    readIndicator.className = 'read-indicator';
                    messageElement.appendChild(readIndicator);
                }
                readIndicator.innerHTML = '<i class="fas fa-check-double"></i> Read';
            }
        }
        
        // Update user presence status
        function updateUserPresence(message) {
            const presenceIndicator = document.getElementById('presence-indicator');
            const presenceText = document.getElementById('presence-text');
            const otherUserId = <?php echo $session['student_id'] == $user_id ? $session['tutor_id'] : $session['student_id']; ?>;
            
            // Only update if it's the other user's presence
            if (message.user_id == otherUserId && presenceIndicator) {
                const status = message.status || 'offline';
                presenceIndicator.className = `presence-dot ${status}`;
                presenceIndicator.title = `User is ${status}`;
                
                if (presenceText) {
                    const statusText = status.charAt(0).toUpperCase() + status.slice(1);
                    presenceText.textContent = statusText;
                }
            }
        }
        
        // Listen for presence updates
        window.addEventListener('presenceUpdate', function(event) {
            const presence = event.detail;
            updateUserPresence(presence);
        });
        
        // Load user presence
        function loadUserPresence() {
            const otherUserId = <?php echo $session['student_id'] == $user_id ? $session['tutor_id'] : $session['student_id']; ?>;
            
            fetch(`../api/realtime_chat.php?action=get_user_presence&user_ids=["${otherUserId}"]`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.presences && data.presences[otherUserId]) {
                        updateUserPresence({
                            user_id: otherUserId,
                            status: data.presences[otherUserId].status
                        });
                    } else {
                        // Default to offline if not found
                        updateUserPresence({
                            user_id: otherUserId,
                            status: 'offline'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading presence:', error);
                    // Default to offline on error
                    updateUserPresence({
                        user_id: otherUserId,
                        status: 'offline'
                    });
                });
        }
        
        // Mark messages as read on load and periodically
        document.addEventListener('DOMContentLoaded', function() {
            markMessagesAsRead();
            loadUserPresence();
            
            // Mark as read every 5 seconds when chat is visible
            setInterval(() => {
                if (!document.hidden) {
                    markMessagesAsRead();
                }
            }, 5000);
        });
        
        function updateTypingIndicator(message) {
            const typingIndicator = document.getElementById('typing-indicator');
            
            if (message.is_typing) {
                typingIndicator.innerHTML = `
                    <span class="typing-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </span>
                    ${message.user_name} is typing...
                `;
                typingIndicator.style.display = 'block';
            } else {
                typingIndicator.style.display = 'none';
            }
        }
    </script>
</body>
</html>


























