# Real-time Chat using Server-Sent Events (SSE)

## Overview

The chat system now uses **Server-Sent Events (SSE)** instead of WebSocket, which means:
- ✅ **No separate server process needed** - works with standard PHP/Apache
- ✅ **No batch files to run** - everything works automatically
- ✅ **Real-time updates** - messages appear instantly
- ✅ **Automatic fallback** - uses polling if SSE isn't supported

## How It Works

1. **Sending Messages**: Messages are sent via standard HTTP POST to `api/realtime_chat.php`
2. **Receiving Messages**: The chat interface connects to `api/realtime_stream.php` via SSE
3. **Real-time Updates**: New messages are streamed to all connected clients automatically
4. **Typing Indicators**: Stored in database and checked every 2 seconds
5. **Read Receipts**: Automatically sent when messages are viewed

## Files

- `api/realtime_stream.php` - SSE endpoint that streams new messages
- `assets/js/realtime_sse.js` - JavaScript client for SSE connection
- `realtime/chat_interface.php` - Chat UI (updated to use SSE)
- `api/realtime_chat.php` - HTTP API for sending messages and managing chat

## Usage

Simply open the chat interface:
```
http://localhost/htdocsrealtime/chat_interface.php?session_id=6
```

The chat will automatically:
- Connect via SSE (or fallback to polling)
- Show connection status
- Display new messages in real-time
- Show typing indicators
- Mark messages as read

## Features

- ✅ Real-time message delivery
- ✅ Typing indicators
- ✅ Read receipts
- ✅ Automatic reconnection
- ✅ Polling fallback for older browsers
- ✅ Connection status indicator

## No Configuration Needed!

Unlike WebSocket, SSE works out of the box with your existing PHP/Apache setup. Just open the chat and start messaging!




