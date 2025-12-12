/**
 * Real-time Features JavaScript
 * Handles WebSocket connections and real-time updates
 */

class RealtimeManager {
    constructor() {
        this.ws = null;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 5;
        this.reconnectInterval = 5000;
        this.heartbeatInterval = null;
        this.isConnected = false;
        this.userId = null;
        this.userRole = null;
        this.sessionId = null;
        
        this.init();
    }

    init() {
        this.userId = this.getUserId();
        this.userRole = this.getUserRole();
        this.sessionId = this.getSessionId();
        
        if (this.userId) {
            this.connect();
            this.setupEventListeners();
        }
    }

    connect() {
        try {
            const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
            // Ratchet WebSocket server doesn't use /ws path by default
            const wsUrl = `${protocol}//${window.location.hostname}:8080`;
            
            console.log('Connecting to WebSocket:', wsUrl);
            this.ws = new WebSocket(wsUrl);
            
            this.ws.onopen = () => {
                console.log('WebSocket connected');
                this.isConnected = true;
                this.reconnectAttempts = 0;
                this.startHeartbeat();
                this.authenticate();
            };
            
            this.ws.onmessage = (event) => {
                this.handleMessage(event.data);
            };
            
            this.ws.onclose = () => {
                console.log('WebSocket disconnected');
                this.isConnected = false;
                this.stopHeartbeat();
                this.handleReconnect();
            };
            
            this.ws.onerror = (error) => {
                console.error('WebSocket error:', error);
            };
            
        } catch (error) {
            console.error('Failed to connect to WebSocket:', error);
            this.handleReconnect();
        }
    }

    authenticate() {
        if (this.ws && this.ws.readyState === WebSocket.OPEN) {
            const authMessage = {
                type: 'authenticate',
                user_id: this.userId,
                role: this.userRole,
                session_token: this.getSessionToken()
            };
            this.send(authMessage);
        }
    }

    handleMessage(data) {
        try {
            const message = JSON.parse(data);
            
            switch (message.type) {
                case 'notification':
                    this.handleNotification(message);
                    break;
                case 'chat_message':
                    this.handleChatMessage(message);
                    break;
                case 'typing_indicator':
                    this.handleTypingIndicator(message);
                    break;
                case 'session_update':
                    this.handleSessionUpdate(message);
                    break;
                case 'dashboard_update':
                    this.handleDashboardUpdate(message);
                    break;
                case 'activity_update':
                    this.handleActivityUpdate(message);
                    break;
                case 'read_receipt':
                    this.handleReadReceipt(message);
                    break;
                case 'presence_update':
                    this.handlePresenceUpdate(message);
                    break;
                case 'pong':
                    // Heartbeat response
                    break;
                default:
                    console.log('Unknown message type:', message.type);
            }
        } catch (error) {
            console.error('Error parsing WebSocket message:', error);
        }
    }

    handleNotification(message) {
        // Show notification toast
        this.showNotificationToast(message);
        
        // Update notification count
        this.updateNotificationCount();
        
        // Play notification sound
        this.playNotificationSound();
    }

    handleChatMessage(message) {
        // Add message to chat if chat is open
        if (this.isChatOpen()) {
            this.addChatMessage(message);
        }
        
        // Update chat indicator
        this.updateChatIndicator();
        
        // Show chat notification if not focused or if chat is not open
        if (!document.hasFocus() || !this.isChatOpen()) {
            this.showChatNotification(message);
        }
        
        // Play notification sound
        this.playNotificationSound();
    }
    
    showChatNotification(message) {
        // Show browser notification if permission granted
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification('New Message from ' + message.user_name, {
                body: message.message,
                icon: message.profile_image || '/assets/images/ctu-logo.png',
                tag: 'chat_' + message.session_id
            });
        }
        
        // Also show in-page notification
        this.showNotificationToast({
            type: 'info',
            title: 'New Message',
            message: message.user_name + ': ' + (message.message.length > 50 ? message.message.substring(0, 50) + '...' : message.message)
        });
    }

    handleTypingIndicator(message) {
        if (this.isChatOpen()) {
            this.updateTypingIndicator(message);
        }
    }

    handleSessionUpdate(message) {
        // Update session status in UI
        this.updateSessionStatus(message);
        
        // Show session notification
        this.showSessionNotification(message);
        
        // Refresh session list if visible
        if (this.isSessionListVisible()) {
            this.refreshSessionList();
        }
    }

    handleDashboardUpdate(message) {
        // Update dashboard stats
        this.updateDashboardStats(message.data);
        
        // Show update notification
        this.showUpdateNotification(message);
    }

    handleActivityUpdate(message) {
        // Add to activity feed
        this.addActivityItem(message.activity);
    }
    
    handleReadReceipt(message) {
        // Update read receipt indicators
        if (typeof this.handleReadReceipt === 'function') {
            this.handleReadReceipt(message);
        }
        
        // Trigger custom event
        window.dispatchEvent(new CustomEvent('readReceipt', { detail: message }));
    }
    
    handlePresenceUpdate(message) {
        // Update user presence
        if (typeof this.handlePresenceUpdate === 'function') {
            this.handlePresenceUpdate(message);
        }
        
        // Trigger custom event
        window.dispatchEvent(new CustomEvent('presenceUpdate', { detail: message }));
    }

    send(message) {
        if (this.ws && this.ws.readyState === WebSocket.OPEN) {
            this.ws.send(JSON.stringify(message));
        }
    }

    joinSession(sessionId) {
        this.sessionId = sessionId;
        this.send({
            type: 'join_session',
            session_id: sessionId
        });
    }

    leaveSession(sessionId) {
        this.send({
            type: 'leave_session',
            session_id: sessionId
        });
    }

    sendChatMessage(sessionId, message, messageType = 'text') {
        this.send({
            type: 'chat_message',
            session_id: sessionId,
            message: message,
            message_type: messageType
        });
    }

    sendTypingIndicator(sessionId, isTyping) {
        this.send({
            type: 'typing_indicator',
            session_id: sessionId,
            is_typing: isTyping
        });
    }

    startHeartbeat() {
        this.heartbeatInterval = setInterval(() => {
            if (this.isConnected) {
                this.send({ type: 'ping' });
            }
        }, 30000); // 30 seconds
    }

    stopHeartbeat() {
        if (this.heartbeatInterval) {
            clearInterval(this.heartbeatInterval);
            this.heartbeatInterval = null;
        }
    }

    handleReconnect() {
        if (this.reconnectAttempts < this.maxReconnectAttempts) {
            this.reconnectAttempts++;
            console.log(`Attempting to reconnect... (${this.reconnectAttempts}/${this.maxReconnectAttempts})`);
            
            setTimeout(() => {
                this.connect();
            }, this.reconnectInterval);
        } else {
            console.error('Max reconnection attempts reached');
            this.showConnectionError();
        }
    }

    // UI Update Methods
    showNotificationToast(notification) {
        const toastContainer = this.getToastContainer();
        
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-white bg-${notification.type} border-0`;
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    <strong>${notification.title}</strong><br>
                    ${notification.message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;
        
        toastContainer.appendChild(toast);
        
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
        
        // Remove toast after it's hidden
        toast.addEventListener('hidden.bs.toast', () => {
            toast.remove();
        });
    }

    updateNotificationCount() {
        // Update notification badge
        const badge = document.querySelector('.badge.bg-danger');
        if (badge) {
            const currentCount = parseInt(badge.textContent) || 0;
            badge.textContent = currentCount + 1;
            badge.style.display = 'inline';
        }
    }

    addChatMessage(message) {
        const chatContainer = document.getElementById('chat-messages');
        if (!chatContainer) return;

        const messageElement = document.createElement('div');
        messageElement.className = `chat-message ${message.user_id == this.userId ? 'own-message' : 'other-message'}`;
        messageElement.innerHTML = `
            <div class="message-header">
                <strong>${message.user_name}</strong>
                <small class="text-muted">${message.formatted_time}</small>
            </div>
            <div class="message-content">
                ${this.formatMessageContent(message)}
            </div>
        `;
        
        chatContainer.appendChild(messageElement);
        chatContainer.scrollTop = chatContainer.scrollHeight;
    }

    formatMessageContent(message) {
        if (message.message_type === 'file') {
            return `
                <div class="file-message">
                    <i class="fas fa-file me-2"></i>
                    <a href="${message.file_path}" target="_blank">${message.file_name}</a>
                    <small class="text-muted">(${this.formatFileSize(message.file_size)})</small>
                </div>
            `;
        }
        return message.message;
    }

    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    updateTypingIndicator(message) {
        const typingContainer = document.getElementById('typing-indicator');
        if (!typingContainer) return;

        if (message.is_typing) {
            typingContainer.innerHTML = `
                <div class="typing-indicator">
                    <span class="typing-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </span>
                    ${message.user_name} is typing...
                </div>
            `;
            typingContainer.style.display = 'block';
        } else {
            typingContainer.style.display = 'none';
        }
    }

    updateSessionStatus(message) {
        // Update session status in the UI
        const sessionElement = document.querySelector(`[data-session-id="${message.session_id}"]`);
        if (sessionElement) {
            const statusBadge = sessionElement.querySelector('.badge');
            if (statusBadge) {
                statusBadge.className = `badge badge-${message.status}`;
                statusBadge.textContent = message.status.charAt(0).toUpperCase() + message.status.slice(1);
            }
        }
    }

    updateDashboardStats(data) {
        // Update dashboard statistics
        Object.keys(data).forEach(key => {
            const element = document.querySelector(`[data-stat="${key}"]`);
            if (element) {
                element.textContent = data[key];
            }
        });
    }

    addActivityItem(activity) {
        const activityFeed = document.querySelector('.activity-feed');
        if (!activityFeed) return;

        const activityElement = document.createElement('div');
        activityElement.className = 'activity-item';
        activityElement.innerHTML = `
            <div class="activity-icon bg-${activity.color}">
                <i class="${activity.icon}"></i>
            </div>
            <div class="activity-content">
                <h6 class="mb-1">${activity.title}</h6>
                <p class="text-muted mb-1">${activity.description}</p>
                <small class="text-muted">${this.formatTimeAgo(activity.timestamp)}</small>
            </div>
        `;
        
        activityFeed.insertBefore(activityElement, activityFeed.firstChild);
        
        // Remove oldest activity if more than 10
        const items = activityFeed.querySelectorAll('.activity-item');
        if (items.length > 10) {
            activityFeed.removeChild(items[items.length - 1]);
        }
    }

    // Utility Methods
    getUserId() {
        return document.body.dataset.userId || null;
    }

    getUserRole() {
        return document.body.dataset.userRole || null;
    }

    getSessionId() {
        return document.body.dataset.sessionId || null;
    }

    getSessionToken() {
        // Try to get from data attribute first
        if (document.body.dataset.sessionToken) {
            return document.body.dataset.sessionToken;
        }
        // Fallback: generate a simple token from user ID and timestamp
        if (this.userId) {
            return 'token_' + this.userId + '_' + Date.now();
        }
        return null;
    }

    getToastContainer() {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.className = 'toast-container position-fixed top-0 end-0 p-3';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }
        return container;
    }

    isChatOpen() {
        return document.getElementById('chat-messages') !== null;
    }

    isSessionListVisible() {
        return document.querySelector('.session-list') !== null;
    }

    formatTimeAgo(timestamp) {
        const now = new Date();
        const time = new Date(timestamp * 1000);
        const diffInSeconds = Math.floor((now - time) / 1000);
        
        if (diffInSeconds < 60) {
            return 'Just now';
        } else if (diffInSeconds < 3600) {
            const minutes = Math.floor(diffInSeconds / 60);
            return `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
        } else if (diffInSeconds < 86400) {
            const hours = Math.floor(diffInSeconds / 3600);
            return `${hours} hour${hours > 1 ? 's' : ''} ago`;
        } else {
            const days = Math.floor(diffInSeconds / 86400);
            return `${days} day${days > 1 ? 's' : ''} ago`;
        }
    }

    playNotificationSound() {
        // Play notification sound
        const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBzqBzvLZiTYIG2m98OScTgwOUarm7blmGgU6k9n1unEiBS13yO/eizEIHWq+8+OWT');
        audio.play().catch(e => console.log('Could not play notification sound:', e));
    }

    showConnectionError() {
        const alert = document.createElement('div');
        alert.className = 'alert alert-warning alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x';
        alert.style.zIndex = '9999';
        alert.innerHTML = `
            <i class="fas fa-wifi me-2"></i>
            Connection lost. Please refresh the page to reconnect.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(alert);
    }

    setupEventListeners() {
        // Handle page visibility change
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.send({ type: 'user_away' });
            } else {
                this.send({ type: 'user_back' });
            }
        });

        // Handle beforeunload
        window.addEventListener('beforeunload', () => {
            if (this.ws) {
                this.ws.close();
            }
        });
    }

    disconnect() {
        if (this.ws) {
            this.ws.close();
        }
        this.stopHeartbeat();
    }
}

// Initialize real-time manager when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.realtimeManager = new RealtimeManager();
});

// Export for global use
window.RealtimeManager = RealtimeManager;






























