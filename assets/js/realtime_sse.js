/**
 * Real-time Chat using Server-Sent Events (SSE)
 * No WebSocket server needed - works with standard PHP/Apache
 */

class RealtimeChatSSE {
    constructor(sessionId, userId) {
        this.sessionId = sessionId;
        this.userId = userId;
        this.eventSource = null;
        this.lastMessageId = 0;
        this.isConnected = false;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 10;
        this.reconnectDelay = 3000;
        this.pollingFallback = null;
        this.usePolling = false;
    }

    connect() {
        // Check if browser supports EventSource (SSE)
        if (typeof EventSource === 'undefined') {
            console.log('SSE not supported, using polling fallback');
            this.usePolling = true;
            this.startPolling();
            return;
        }

        try {
            const url = `../api/realtime_stream.php?session_id=${this.sessionId}&last_id=${this.lastMessageId}`;
            this.eventSource = new EventSource(url);

            this.eventSource.onopen = () => {
                console.log('SSE connection opened');
                this.isConnected = true;
                this.reconnectAttempts = 0;
                this.updateConnectionStatus('connected');
            };

            this.eventSource.onmessage = (event) => {
                try {
                    const data = JSON.parse(event.data);
                    this.handleMessage(data);
                } catch (error) {
                    console.error('Error parsing SSE message:', error);
                }
            };

            this.eventSource.onerror = (error) => {
                console.error('SSE connection error:', error);
                this.isConnected = false;
                this.updateConnectionStatus('disconnected');
                
                // Try to reconnect
                if (this.reconnectAttempts < this.maxReconnectAttempts) {
                    this.reconnectAttempts++;
                    setTimeout(() => {
                        this.reconnect();
                    }, this.reconnectDelay);
                } else {
                    // Fallback to polling if SSE fails
                    console.log('SSE failed, falling back to polling');
                    this.usePolling = true;
                    this.startPolling();
                }
            };

        } catch (error) {
            console.error('Failed to create SSE connection:', error);
            this.usePolling = true;
            this.startPolling();
        }
    }

    reconnect() {
        if (this.eventSource) {
            this.eventSource.close();
        }
        this.connect();
    }

    startPolling() {
        // Polling fallback for browsers that don't support SSE
        if (this.pollingFallback) {
            clearInterval(this.pollingFallback);
        }

        this.pollingFallback = setInterval(() => {
            this.checkForNewMessages();
        }, 2000); // Poll every 2 seconds

        this.updateConnectionStatus('connected');
        console.log('Using polling fallback for real-time updates');
    }

    async checkForNewMessages() {
        try {
            const response = await fetch(
                `../api/realtime_chat.php?action=get_chat_history&session_id=${this.sessionId}&limit=10&offset=0`
            );
            const data = await response.json();
            
            if (data.success && data.messages && data.messages.length > 0) {
                // Get the latest message ID
                const latestMessage = data.messages[data.messages.length - 1];
                if (latestMessage.id > this.lastMessageId) {
                    // Trigger message event for new messages
                    data.messages.forEach(msg => {
                        if (msg.id > this.lastMessageId) {
                            this.handleMessage({
                                type: 'chat_message',
                                message_id: msg.id,
                                session_id: this.sessionId,
                                user_id: msg.user_id,
                                user_name: msg.user_name,
                                user_role: msg.user_role,
                                profile_image: msg.profile_image,
                                message: msg.message,
                                message_type: msg.message_type,
                                file_name: msg.file_name,
                                file_path: msg.file_path,
                                file_size: msg.file_size,
                                timestamp: msg.timestamp,
                                formatted_time: msg.formatted_time
                            });
                            this.lastMessageId = Math.max(this.lastMessageId, msg.id);
                        }
                    });
                }
            }
        } catch (error) {
            console.error('Error polling for messages:', error);
        }
    }

    handleMessage(data) {
        // Update last message ID
        if (data.message_id && data.message_id > this.lastMessageId) {
            this.lastMessageId = data.message_id;
        }

        // Dispatch custom event for different message types
        switch (data.type) {
            case 'chat_message':
                window.dispatchEvent(new CustomEvent('chatMessage', { detail: data }));
                break;
            case 'read_receipt':
                window.dispatchEvent(new CustomEvent('readReceipt', { detail: data }));
                break;
            case 'typing_indicator':
                window.dispatchEvent(new CustomEvent('typingIndicator', { detail: data }));
                break;
            case 'connected':
                console.log('SSE stream connected');
                break;
            case 'heartbeat':
                // Keep connection alive
                break;
            default:
                console.log('Unknown message type:', data.type);
        }
    }

    updateConnectionStatus(status) {
        const statusEl = document.getElementById('connection-status');
        if (!statusEl) return;

        statusEl.className = `connection-status ${status}`;
        switch (status) {
            case 'connected':
                statusEl.innerHTML = '<i class="fas fa-wifi me-1"></i> Connected';
                break;
            case 'disconnected':
                statusEl.innerHTML = '<i class="fas fa-wifi-slash me-1"></i> Disconnected';
                break;
            case 'connecting':
                statusEl.innerHTML = '<i class="fas fa-circle-notch fa-spin me-1"></i> Connecting...';
                break;
        }
    }

    disconnect() {
        if (this.eventSource) {
            this.eventSource.close();
            this.eventSource = null;
        }
        if (this.pollingFallback) {
            clearInterval(this.pollingFallback);
            this.pollingFallback = null;
        }
        this.isConnected = false;
        this.updateConnectionStatus('disconnected');
    }

    setLastMessageId(messageId) {
        this.lastMessageId = messageId;
    }
}

// Export for global use
window.RealtimeChatSSE = RealtimeChatSSE;




