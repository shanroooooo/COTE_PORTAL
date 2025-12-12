# WebSocket Server Setup Guide

## Overview
The WebSocket server enables real-time chat functionality for the CTU Tutoring Portal. It handles:
- Real-time message delivery
- Typing indicators
- User presence tracking
- Session room management

## Prerequisites

1. **PHP 7.4+** with extensions:
   - `sockets`
   - `mbstring`
   - `openssl` (optional, for WSS)

2. **Composer** installed

3. **Database** connection configured in `config/database.php`

## Installation

1. **Install dependencies:**
   ```bash
   composer install
   ```
   
   This will install:
   - `cboden/ratchet` - WebSocket library
   - `react/socket` - Socket handling
   - `react/http` - HTTP server
   - `react/event-loop` - Event loop

2. **Verify installation:**
   ```bash
   php -m | grep sockets
   php -m | grep mbstring
   ```

## Starting the Server

### Windows (WAMP):
```bash
start_realtime.bat
```

### Linux/Mac:
```bash
chmod +x start_realtime.sh
./start_realtime.sh
```

### Manual Start:
```bash
php realtime/websocket_server.php
```

Or using Composer:
```bash
composer start-websocket
```

## Configuration

The server runs on **port 8080** by default.

To change the port, edit `realtime/websocket_server.php`:
```php
$port = 8080; // Change to your desired port
```

## How It Works

### Message Flow:

1. **Via WebSocket (Direct):**
   - Client connects to WebSocket server
   - Client sends message via WebSocket
   - Server saves to database and broadcasts to room

2. **Via HTTP API (Fallback):**
   - Client sends message via HTTP API (`api/realtime_chat.php`)
   - API saves message to database
   - WebSocket server polls database every second for new messages
   - Server broadcasts to connected clients in the session room

### Room Management:

- Each session has a room: `session_{session_id}`
- Users join rooms when they open a chat
- Messages are broadcasted to all users in the room

### Authentication:

- Users authenticate with `user_id`, `role`, and `session_token`
- Server verifies user exists and is active
- Unauthenticated connections are rejected

## Testing

1. **Start the server:**
   ```bash
   php realtime/websocket_server.php
   ```

2. **Open browser console** and check:
   ```javascript
   // Should see: "WebSocket connected"
   ```

3. **Send a test message** from the chat interface

4. **Check server logs** for:
   - Connection messages
   - Authentication messages
   - Message broadcasts

## Troubleshooting

### Port Already in Use:
```
Error: Port 8080 is already in use
```
**Solution:** 
- Find and stop the process: `netstat -ano | findstr :8080` (Windows)
- Or change the port in `websocket_server.php`

### Ratchet Not Installed:
```
Class 'Ratchet\Server\IoServer' not found
```
**Solution:**
```bash
composer require cboden/ratchet
```

### Sockets Extension Missing:
```
Call to undefined function socket_create()
```
**Solution:**
- Enable `extension=sockets` in `php.ini`
- Restart web server

### Database Connection Failed:
```
Connection error: ...
```
**Solution:**
- Check `config/database.php` settings
- Ensure MySQL is running
- Verify database exists

## Security Notes

1. **Authentication:** All connections must authenticate
2. **Access Control:** Users can only join sessions they're part of
3. **Input Validation:** All messages are validated before broadcasting
4. **Rate Limiting:** Consider adding rate limiting for production

## Production Deployment

1. **Use a process manager:**
   - **PM2** (Node.js): `pm2 start php realtime/websocket_server.php`
   - **Supervisor** (Linux): Configure as a service
   - **Windows Service:** Use NSSM or similar

2. **Enable SSL/WSS:**
   - Use reverse proxy (Nginx/Apache) with SSL
   - Configure WSS in frontend: `wss://yourdomain.com:8080`

3. **Monitor:**
   - Log connections and errors
   - Monitor memory usage
   - Set up alerts for server crashes

## Architecture

```
┌─────────────┐         ┌──────────────┐         ┌─────────────┐
│   Browser   │────────▶│  WebSocket  │────────▶│  Database   │
│  (Client)   │◀────────│   Server    │◀────────│             │
└─────────────┘         └──────────────┘         └─────────────┘
                              ▲
                              │
                              │ HTTP API
                              │ (Fallback)
                              │
                        ┌─────┴─────┐
                        │   API     │
                        │ Endpoint  │
                        └───────────┘
```

## Next Steps

After implementing the WebSocket server:
1. ✅ Test real-time message delivery
2. ✅ Add presence/status features  
3. ✅ Implement read receipts
4. ✅ Add connection state indicators
5. ✅ Optimize for production

