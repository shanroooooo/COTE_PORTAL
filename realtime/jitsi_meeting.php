<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/jitsi_meet.php';

if (!isLoggedIn()) {
    redirect('../login.php');
    exit;
}

$session_id = (int)($_GET['session_id'] ?? 0);

if ($session_id <= 0) {
    http_response_code(400);
    die('Invalid session reference.');
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("
        SELECT s.*, 
               students.first_name AS student_first_name,
               students.last_name AS student_last_name,
               tutors.first_name AS tutor_first_name,
               tutors.last_name AS tutor_last_name
        FROM sessions s
        INNER JOIN users students ON s.student_id = students.id
        INNER JOIN users tutors ON s.tutor_id = tutors.id
        WHERE s.id = ?
    ");
    $stmt->execute([$session_id]);
    $session = $stmt->fetch();
    
    if (!$session) {
        http_response_code(404);
        die('Session not found.');
    }
    
    $user_id = $_SESSION['user_id'];
    $isAdmin = hasRole('admin');
    $isParticipant = ($session['student_id'] == $user_id) || ($session['tutor_id'] == $user_id);
    
    if (!$isParticipant && !$isAdmin) {
        http_response_code(403);
        die('You are not allowed to join this session.');
    }
    
    if (empty($session['meeting_link'])) {
        $meetingLink = generateMeetingLink();
        $update = $conn->prepare("UPDATE sessions SET meeting_link = ? WHERE id = ?");
        $update->execute([$meetingLink, $session_id]);
        $session['meeting_link'] = $meetingLink;
    }
    
    $jitsiSettings = getJitsiSettings();
    $user_profile = getUserProfile($user_id, $_SESSION['user_role']);
    $displayName = trim(($user_profile['first_name'] ?? '') . ' ' . ($user_profile['last_name'] ?? ''));
    if ($displayName === '') {
        $displayName = ucfirst($_SESSION['user_role']) . ' #' . $user_id;
    }
    
    $roomName = preg_replace('/[^A-Za-z0-9\-]/', '', $session['meeting_link']);
    $toolbarButtons = formatJitsiToolbarButtons($jitsiSettings['toolbar_buttons']);
    
} catch (Exception $e) {
    http_response_code(500);
    die('Failed to load session.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Meeting | CTU Tutoring Portal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
            background: #0f172a;
            color: white;
            font-family: 'Inter', sans-serif;
        }
        .meeting-wrapper {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        .meeting-header {
            padding: 1rem 2rem;
            background: linear-gradient(135deg, #00b4d8, #0077b6);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .meeting-header h1 {
            font-size: 1.25rem;
            margin: 0;
        }
        .meeting-meta {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        #jitsi-container {
            flex: 1;
            min-height: 0;
        }
        .meeting-footer {
            padding: 0.75rem 2rem;
            background: #0b1220;
            font-size: 0.85rem;
            color: rgba(255,255,255,0.7);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
    </style>
</head>
<body>
    <div class="meeting-wrapper">
        <div class="meeting-header">
            <h1>Session: <?php echo htmlspecialchars($session['title']); ?></h1>
            <div class="meeting-meta">
                Tutor: <?php echo htmlspecialchars($session['tutor_first_name'] . ' ' . $session['tutor_last_name']); ?> | 
                Student: <?php echo htmlspecialchars($session['student_first_name'] . ' ' . $session['student_last_name']); ?>
            </div>
        </div>
        <div id="jitsi-container"></div>
        <div class="meeting-footer">
            <span>Room: <?php echo htmlspecialchars($roomName); ?></span>
            <span>Powered by Jitsi Meet</span>
        </div>
    </div>
    
    <script src="https://meet.jit.si/external_api.js"></script>
    <script>
        const domain = "<?php echo htmlspecialchars($jitsiSettings['domain']); ?>";
        const options = {
            roomName: "<?php echo htmlspecialchars($roomName); ?>",
            parentNode: document.querySelector('#jitsi-container'),
            userInfo: {
                displayName: "<?php echo htmlspecialchars($displayName); ?>"
            },
            width: '100%',
            height: '100%',
            configOverwrite: {
                defaultLanguage: "<?php echo htmlspecialchars($jitsiSettings['default_language']); ?>",
                prejoinPageEnabled: <?php echo $jitsiSettings['prejoin_enabled'] ? 'true' : 'false'; ?>,
                disableDeepLinking: true
            },
            interfaceConfigOverwrite: {
                TOOLBAR_BUTTONS: <?php echo $toolbarButtons; ?>,
                SHOW_JITSI_WATERMARK: false,
                SHOW_BRAND_WATERMARK: false,
                SHOW_POWERED_BY: false
            }
        };
        
        try {
            const api = new JitsiMeetExternalAPI(domain, options);
            window.addEventListener('beforeunload', () => {
                api.dispose();
            });
        } catch (error) {
            const container = document.getElementById('jitsi-container');
            container.innerHTML = `
                <div class="p-5 text-center">
                    <h3>Unable to load meeting</h3>
                    <p class="text-muted">${error.message || 'Please check your internet connection and try again.'}</p>
                </div>
            `;
        }
    </script>
</body>
</html>

