/**
 * Simple Chat Polling System
 * Works on all PHP/Apache hosting without WebSocket
 * Uses AJAX polling to check for new messages every 2 seconds
 */

class SimpleChatPoller {
    constructor(sessionId, userId) {
        this.sessionId = sessionId;
        this.userId = userId;
        this.lastMessageId = 0;
        this.pollInterval = 2000;
        this.isPolling = false;
        this.messageCache = new Set();
        
        console.log('Chat Polling initialized for session:', sessionId);
        this.start();
    }

    start() {
        if (this.isPolling) return;
        this.isPolling = true;
        this.loadInitialMessages();
        setInterval(() => this.checkMessages(), this.pollInterval);
    }

    async loadInitialMessages() {
        try {
            const response = await fetch(
                `../api/realtime_chat.php?action=get_chat_history&session_id=${this.sessionId}&limit=50&offset=0`
            );
            const data = await response.json();
            
            if (data.success && data.messages) {
                data.messages.forEach(msg => {
                    this.messageCache.add(msg.id);
                    this.displayMessage(msg);
                    this.lastMessageId = Math.max(this.lastMessageId, msg.id);
                });
                this.scrollToBottom();
            }
        } catch (error) {
            console.error('Error loading initial messages:', error);
        }
    }

    async checkMessages() {
        try {
            const response = await fetch(
                `../api/realtime_chat.php?action=get_chat_history&session_id=${this.sessionId}&limit=50&offset=0`
            );
            const data = await response.json();
            
            if (data.success && data.messages) {
                data.messages.forEach(msg => {
                    if (!this.messageCache.has(msg.id)) {
                        this.messageCache.add(msg.id);
                        this.displayMessage(msg);
                        this.lastMessageId = Math.max(this.lastMessageId, msg.id);
                    }
                });
            }
        } catch (error) {
            console.error('Poll error:', error);
        }
    }

    displayMessage(message) {
        const chatBox = document.getElementById('chat-messages');
        if (!chatBox) return;

        const messageElement = document.getElementById(`message-${message.id}`);
        if (messageElement) return;

        const div = document.createElement('div');
        div.id = `message-${message.id}`;
        div.className = 'message mb-3 ' + (parseInt(message.sender_id) === parseInt(this.userId) ? 'sent' : 'received');
        
        const timestamp = new Date(message.created_at).toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit'
        });

        div.innerHTML = `
            <div class="message-header">
                <strong>${message.sender_name}</strong>
                <small class="text-muted ms-2">${timestamp}</small>
            </div>
            <div class="message-content">
                ${this.escapeHtml(message.content)}
            </div>
        `;

        chatBox.appendChild(div);
        this.scrollToBottom();
    }

    scrollToBottom() {
        const chatBox = document.getElementById('chat-messages');
        if (chatBox) {
            setTimeout(() => {
                chatBox.scrollTop = chatBox.scrollHeight;
            }, 0);
        }
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    async sendMessage(content) {
        if (!content.trim()) return false;

        try {
            const response = await fetch('../api/realtime_chat.php?action=send_message', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    session_id: this.sessionId,
                    content: content.trim()
                })
            });

            const data = await response.json();
            
            if (data.success) {
                return true;
            } else {
                console.error('Message send error:', data.message);
                return false;
            }
        } catch (error) {
            console.error('Error sending message:', error);
            return false;
        }
    }

    stop() {
        this.isPolling = false;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const sessionId = urlParams.get('session_id');
    const userIdElement = document.body.getAttribute('data-user-id');
    const userId = userIdElement || (document.querySelector('[data-user-id]')?.getAttribute('data-user-id'));

    if (sessionId && userId) {
        window.chatPoller = new SimpleChatPoller(sessionId, userId);

        const messageForm = document.getElementById('message-form');
        const messageInput = document.getElementById('message-input');

        if (messageForm) {
            messageForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const content = messageInput.value;
                
                if (await window.chatPoller.sendMessage(content)) {
                    messageInput.value = '';
                    messageInput.focus();
                } else {
                    alert('Failed to send message');
                }
            });
        }
    }
});
