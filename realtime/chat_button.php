<?php
/**
 * Real-time Chat Button Component
 * Displays chat button for sessions
 */

$session_id = $session_id ?? 0;
$user_id = $user_id ?? 0;
$user_role = $user_role ?? '';

if ($session_id <= 0 || $user_id <= 0) {
    return;
}
?>

<!-- Real-time Chat Button -->
<div class="realtime-chat-container">
    <button class="btn btn-primary btn-sm" onclick="openChat(<?php echo $session_id; ?>)" 
            data-bs-toggle="tooltip" title="Open Chat">
        <i class="fas fa-comments me-1"></i>
        Chat
        <span class="badge bg-danger ms-1" id="chat-badge-<?php echo $session_id; ?>" style="display: none;">0</span>
    </button>
    
    <!-- Chat Status Indicator -->
    <div class="chat-status-indicator" id="chat-status-<?php echo $session_id; ?>" style="display: none;">
        <div class="status-dot online"></div>
        <span class="status-text">Online</span>
    </div>
</div>

<style>
.realtime-chat-container {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.chat-status-indicator {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.75rem;
    color: #28a745;
}

.status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #28a745;
    animation: pulse 2s infinite;
}

.status-dot.offline {
    background: #6c757d;
    animation: none;
}

.status-dot.away {
    background: #ffc107;
    animation: none;
}

@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(40, 167, 69, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(40, 167, 69, 0);
    }
}
</style>

<script>
function openChat(sessionId) {
    // Open chat in new window
    const chatWindow = window.open(
        `../realtime/chat_interface.php?session_id=${sessionId}`,
        `chat_${sessionId}`,
        'width=800,height=600,scrollbars=yes,resizable=yes'
    );
    
    // Focus the window
    if (chatWindow) {
        chatWindow.focus();
    }
}

// Update chat badge count
function updateChatBadge(sessionId, count) {
    const badge = document.getElementById(`chat-badge-${sessionId}`);
    if (badge) {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'inline';
        } else {
            badge.style.display = 'none';
        }
    }
}

// Update chat status
function updateChatStatus(sessionId, status) {
    const statusIndicator = document.getElementById(`chat-status-${sessionId}`);
    const statusDot = statusIndicator?.querySelector('.status-dot');
    const statusText = statusIndicator?.querySelector('.status-text');
    
    if (statusIndicator && statusDot && statusText) {
        statusIndicator.style.display = 'flex';
        
        switch (status) {
            case 'online':
                statusDot.className = 'status-dot online';
                statusText.textContent = 'Online';
                break;
            case 'away':
                statusDot.className = 'status-dot away';
                statusText.textContent = 'Away';
                break;
            case 'offline':
                statusDot.className = 'status-dot offline';
                statusText.textContent = 'Offline';
                break;
        }
    }
}

// Initialize chat features for this session
document.addEventListener('DOMContentLoaded', function() {
    // Check if realtime manager is available
    if (window.realtimeManager) {
        // Join session room
        window.realtimeManager.joinSession(<?php echo $session_id; ?>);
        
        // Override chat message handler for this session
        const originalHandleChatMessage = window.realtimeManager.handleChatMessage;
        window.realtimeManager.handleChatMessage = function(message) {
            if (message.session_id == <?php echo $session_id; ?>) {
                updateChatBadge(<?php echo $session_id; ?>, 1);
            }
            originalHandleChatMessage.call(this, message);
        };
    }
    
    // Load initial chat status
    loadChatStatus(<?php echo $session_id; ?>);
});

function loadChatStatus(sessionId) {
    // This would typically load from an API
    // For now, we'll simulate online status
    updateChatStatus(sessionId, 'online');
}
</script>






























