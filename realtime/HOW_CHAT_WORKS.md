# How Real-Time Chat Works

## 📋 Complete Message Flow

### When Student (Dave) sends a message to Tutor (Shan):

```
1. Student types message and clicks Send
   ↓
2. Message sent to API (api/realtime_chat.php)
   ↓
3. API saves message to database (chat_messages table)
   ↓
4. Chat Service sends notification to Tutor (Shan)
   ↓
5. WebSocket Server broadcasts message to session room
   ↓
6. Tutor (Shan) receives message in real-time
   ↓
7. Tutor gets notification (in notification center)
   ↓
8. Both users see the message in their chat windows
```

---

## 🔧 Setup Required

### 1. Start WebSocket Server (REQUIRED)

**Before using chat, you MUST start the server:**

```bash
# Double-click this file:
START_CHAT_SERVER.bat

# Or run manually:
php realtime/websocket_server.php
```

**Keep the server window open while using chat!**

### 2. Verify Connection

When you open the chat interface:
- ✅ **Green "Connected"** = Server is running, real-time works
- ❌ **Red "Disconnected"** = Server not running, start it!

---

## 📨 Notification Flow

### When a message is sent:

1. **Database Notification:**
   - Saved to `notifications` table
   - Shows in notification center
   - Appears in notification dropdown

2. **WebSocket Notification:**
   - Sent instantly via WebSocket
   - Shows as browser notification (if allowed)
   - Updates notification badge count

3. **Chat Message:**
   - Appears in chat window
   - Shows sender name and message
   - Timestamp displayed

---

## 🎯 What You Need to Do

### For Real-Time Chat to Work:

1. **Start the WebSocket Server:**
   ```
   Double-click: START_CHAT_SERVER.bat
   ```
   Keep this window open!

2. **Open Chat Interface:**
   - Go to a session
   - Click "Chat" button
   - Should show "Connected" (green)

3. **Send Messages:**
   - Type message
   - Click send
   - Message appears instantly for both users

---

## 🔍 Troubleshooting

### Problem: "Disconnected" Status

**Cause:** WebSocket server is not running

**Fix:**
1. Open `START_CHAT_SERVER.bat`
2. Wait for "Server started successfully!"
3. Refresh browser
4. Should now show "Connected"

### Problem: Messages Not Appearing

**Cause:** WebSocket connection failed

**Fix:**
1. Check server is running
2. Check browser console (F12) for errors
3. Verify port 8080 is not blocked
4. Try refreshing the page

### Problem: No Notifications

**Cause:** Notifications not enabled or server not running

**Fix:**
1. Start WebSocket server
2. Allow browser notifications
3. Check notification center

---

## ✅ Expected Behavior

### When Everything Works:

1. **Student sends message:**
   - ✅ Message appears in Student's chat immediately
   - ✅ Message appears in Tutor's chat (real-time)
   - ✅ Tutor gets notification
   - ✅ Notification badge updates

2. **Tutor sends message:**
   - ✅ Message appears in Tutor's chat immediately
   - ✅ Message appears in Student's chat (real-time)
   - ✅ Student gets notification
   - ✅ Notification badge updates

3. **Both users:**
   - ✅ See typing indicators
   - ✅ See read receipts
   - ✅ See presence status (online/offline)
   - ✅ Messages sync in real-time

---

## 🚀 Quick Test

1. **Start server:** `START_CHAT_SERVER.bat`
2. **Open two browsers:**
   - Browser 1: Login as Student
   - Browser 2: Login as Tutor
3. **Open chat in both**
4. **Send message from Student**
5. **Should see:**
   - Message in Student's chat ✅
   - Message in Tutor's chat ✅
   - Notification for Tutor ✅

---

## 📝 Important Notes

- **WebSocket server MUST be running** for real-time features
- Messages are saved even if server is down (fallback)
- Notifications work via database even without WebSocket
- Real-time delivery requires WebSocket connection
- Keep server window open while using chat

---

## 🎉 Success Indicators

✅ Green "Connected" status
✅ Messages appear instantly
✅ Notifications received
✅ Typing indicators work
✅ Read receipts appear
✅ Presence status updates

If all these work, your chat is 100% functional! 🎊





