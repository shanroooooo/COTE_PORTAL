# Step-by-Step: Starting the Chat Server

## 🎯 Goal
Start the WebSocket server so real-time chat works between students and tutors.

---

## 📋 Prerequisites Check

### Step 1: Verify WAMP is Running
1. Look at your Windows taskbar (bottom right)
2. Find the WAMP icon (green W icon)
3. **If it's GREEN** ✅ → WAMP is running, continue to Step 2
4. **If it's RED or ORANGE** ❌ → Click it and select "Start All Services"

### Step 2: Verify PHP is Available
1. Press `Windows Key + R`
2. Type: `cmd` and press Enter
3. In the black window, type: `php --version`
4. Press Enter
5. **If you see PHP version** ✅ → Continue to Step 3
6. **If you see "not recognized"** ❌ → See Troubleshooting below

---

## 🚀 Starting the Server (3 Easy Steps)

### Step 1: Navigate to Your Project Folder
1. Open **File Explorer** (Windows Key + E)
2. Go to: `C:\wamp64\www\DAMAYO`
3. You should see the file: `START_CHAT_SERVER.bat`

### Step 2: Double-Click the Batch File
1. **Double-click** `START_CHAT_SERVER.bat`
2. A **black command window** will open
3. Wait for it to load...

### Step 3: Wait for Success Message
You should see:
```
========================================
  CTU TUTORING PORTAL - CHAT SERVER
========================================

[INFO] Starting WebSocket server on port 8080...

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

**✅ If you see "Server started successfully!" → You're done!**

**❌ If you see errors → See Troubleshooting below**

---

## ✅ Verification

### Check 1: Server Window is Open
- The black command window should still be open
- **DO NOT CLOSE IT** - Keep it open while using chat!

### Check 2: Server is Listening
- You should see "Waiting for connections..." at the bottom
- No error messages should appear

### Check 3: Test in Browser
1. Open your browser
2. Go to: `http://localhost/DAMAYO`
3. Login to your account
4. Open a chat
5. Look for connection status:
   - **🟢 Green "Connected"** = Server is working!
   - **🔴 Red "Disconnected"** = Server not running (go back to Step 2)

---

## 🔧 Troubleshooting

### Problem 1: "PHP is not recognized"

**Solution:**
1. WAMP should add PHP to PATH automatically
2. If not, add it manually:
   - Right-click "This PC" → Properties
   - Click "Advanced system settings"
   - Click "Environment Variables"
   - Under "System variables", find "Path"
   - Click "Edit"
   - Click "New"
   - Add: `C:\wamp64\bin\php\php8.2.0` (or your PHP version)
   - Click OK on all windows
   - Restart command prompt

### Problem 2: "Port 8080 is already in use"

**Solution:**
1. The server might already be running
2. Check if you have another black window open with the server
3. If yes, use that one
4. If no, close the program using port 8080:
   - Press `Windows Key + R`
   - Type: `cmd` and press Enter
   - Type: `netstat -ano | findstr :8080`
   - Note the PID number (last column)
   - Type: `taskkill /PID [PID_NUMBER] /F`
   - Replace [PID_NUMBER] with the actual number
   - Try starting server again

### Problem 3: "Dependencies missing" or "composer install"

**Solution:**
1. The script will try to install automatically
2. If it fails, do it manually:
   - Open command prompt in project folder
   - Type: `composer install`
   - Press Enter
   - Wait for installation
   - Try starting server again

### Problem 4: "Ratchet not found"

**Solution:**
1. Open command prompt in project folder
2. Type: `composer require cboden/ratchet`
3. Press Enter
4. Wait for installation
5. Try starting server again

### Problem 5: Server starts but closes immediately

**Solution:**
1. Check the error message in the window
2. Common causes:
   - Port 8080 in use → See Problem 2
   - PHP extensions missing → Enable `sockets` and `mbstring` in php.ini
   - Database connection failed → Check WAMP MySQL is running

---

## 📝 What to Do After Starting

### ✅ Keep Server Running
- **DO NOT CLOSE** the black command window
- Minimize it if needed, but keep it running
- The server must stay open for chat to work

### ✅ Test Chat
1. Open browser: `http://localhost/DAMAYO`
2. Login
3. Go to a session
4. Click "Chat"
5. Should show "Connected" (green)

### ✅ Stop Server (When Done)
1. Click on the black command window
2. Press `Ctrl + C`
3. Window will close
4. Chat will stop working until you start it again

---

## 🎯 Quick Reference

**To Start:**
1. Double-click `START_CHAT_SERVER.bat`
2. Wait for "Server started successfully!"
3. Keep window open

**To Stop:**
1. Click on server window
2. Press `Ctrl + C`

**To Check if Running:**
- Look for black window with server output
- Or check chat interface for "Connected" status

---

## 💡 Pro Tips

1. **Create Desktop Shortcut:**
   - Right-click `START_CHAT_SERVER.bat`
   - Select "Create shortcut"
   - Drag shortcut to desktop
   - Double-click from desktop to start

2. **Auto-Start on Windows Boot:**
   - Press `Windows Key + R`
   - Type: `shell:startup`
   - Copy `START_CHAT_SERVER.bat` to that folder
   - Server will start automatically when Windows boots

3. **Check Server Status:**
   - Open browser
   - Go to chat interface
   - Look at connection status indicator
   - Green = Working, Red = Not running

---

## ✅ Success Checklist

- [ ] WAMP is running (green icon)
- [ ] PHP is in PATH (php --version works)
- [ ] Double-clicked START_CHAT_SERVER.bat
- [ ] See "Server started successfully!" message
- [ ] Black window stays open
- [ ] Chat shows "Connected" (green) in browser
- [ ] Can send and receive messages

If all checked ✅, your chat server is working perfectly! 🎉





