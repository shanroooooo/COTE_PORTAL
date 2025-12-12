# Quick Start Guide - Real-Time Chat

## 🚀 To Enable Real-Time Chat

### Step 1: Start the WebSocket Server

**Option A: Double-click the file**
```
realtime/START_WEBSOCKET.bat
```

**Option B: Command Line**
```bash
php realtime/websocket_server.php
```

**Option C: Use the startup script**
```bash
start_realtime.bat
```

### Step 2: Verify Server is Running

You should see:
```
========================================
CTU Tutoring Portal - WebSocket Server
========================================
Starting server on 0.0.0.0:8080
Press Ctrl+C to stop the server
========================================

Server started successfully!
WebSocket URL: ws://0.0.0.0:8080
Waiting for connections...
```

### Step 3: Open Chat Interface

1. Login to your account
2. Go to a session
3. Click "Chat" button
4. You should see "Connected" status (green)

---

## ✅ What Happens When You Chat

1. **You send a message** → Saved to database
2. **WebSocket broadcasts** → Other user receives instantly
3. **Notification sent** → Other user gets notification
4. **Both see the message** → Real-time update

---

## 🔧 Troubleshooting

### "Disconnected" Status

**Problem:** WebSocket server is not running

**Solution:**
1. Open `realtime/START_WEBSOCKET.bat`
2. Keep the window open
3. Refresh your browser

### Messages Not Appearing

**Problem:** WebSocket connection failed

**Solution:**
1. Check if server is running (see Step 1)
2. Check browser console for errors
3. Verify port 8080 is not blocked by firewall

### Notifications Not Showing

**Problem:** Browser notifications blocked

**Solution:**
1. Allow notifications in browser settings
2. Check notification permissions

---

## 📝 Testing

1. **Open two browser windows:**
   - Window 1: Login as Student (Dave)
   - Window 2: Login as Tutor (Shan)

2. **Open chat in both windows**

3. **Send a message from Student:**
   - Message appears in Student's chat
   - Message appears in Tutor's chat (real-time)
   - Tutor gets notification

4. **Send a message from Tutor:**
   - Message appears in Tutor's chat
   - Message appears in Student's chat (real-time)
   - Student gets notification

---

## 🎯 Expected Behavior

✅ **Connected** (Green) = Real-time chat working
❌ **Disconnected** (Red) = Server not running

When connected:
- Messages appear instantly
- Typing indicators work
- Notifications are sent
- Read receipts work
- Presence status updates

---

## 💡 Tips

- Keep the WebSocket server window open while using chat
- If disconnected, just start the server and refresh browser
- Messages are saved even if WebSocket is down (fallback to HTTP)
- Notifications work even if chat window is closed





