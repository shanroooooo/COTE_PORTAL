# 🚀 How to Start the Chat Server - Simple Guide

## 📍 Where is the file?
**Location:** `C:\wamp64\www\DAMAYO\START_CHAT_SERVER.bat`

---

## ✅ Step-by-Step Instructions

### **STEP 1: Open the Folder**
1. Press **Windows Key + E** (opens File Explorer)
2. In the address bar, type: `C:\wamp64\www\DAMAYO`
3. Press **Enter**
4. You should see files including `START_CHAT_SERVER.bat`

### **STEP 2: Run the File**
1. **Find** `START_CHAT_SERVER.bat` in the list
2. **Double-click** it (left mouse button, twice quickly)
3. A **black command window** will appear

### **STEP 3: Wait for Success**
The window will show messages. Wait until you see:

```
Server started successfully!
WebSocket URL: ws://0.0.0.0:8080
Waiting for connections...
```

**✅ If you see this → Server is running!**

### **STEP 4: Keep Window Open**
- **DO NOT CLOSE** the black window
- You can minimize it (click the _ button)
- But **keep it running** while using chat

---

## 🎯 Visual Guide

```
┌─────────────────────────────────────────┐
│  File Explorer                           │
├─────────────────────────────────────────┤
│  📁 DAMAYO                               │
│     📄 START_CHAT_SERVER.bat  ← CLICK   │
│     📄 index.php                         │
│     📄 login.php                         │
│     ...                                  │
└─────────────────────────────────────────┘
           ↓ (Double-click)
┌─────────────────────────────────────────┐
│  Black Command Window                    │
├─────────────────────────────────────────┤
│  ======================================== │
│    CTU TUTORING PORTAL - CHAT SERVER    │
│  ======================================== │
│                                           │
│  [INFO] Starting WebSocket server...     │
│                                           │
│  Server started successfully! ✅         │
│  Waiting for connections...              │
│                                           │
│  ← KEEP THIS WINDOW OPEN!                │
└─────────────────────────────────────────┘
```

---

## ⚠️ Common Issues

### Issue 1: "PHP is not recognized"
**What it means:** Windows can't find PHP

**Fix:**
1. Right-click the **WAMP icon** in taskbar (bottom right)
2. Click **Tools**
3. Click **Add PHP to Windows PATH**
4. Close the batch file window
5. Double-click `START_CHAT_SERVER.bat` again

### Issue 2: "Port 8080 is already in use"
**What it means:** Server might already be running

**Fix:**
1. Check if you have another black window open with the server
2. If YES → Use that one, don't start another
3. If NO → Type `y` and press Enter to continue anyway

### Issue 3: Window Opens Then Closes Immediately
**What it means:** There's an error

**Fix:**
1. Right-click `START_CHAT_SERVER.bat`
2. Select **Edit** (opens in Notepad)
3. Add this line at the very end (before the last line):
   ```
   pause
   ```
4. Save the file
5. Run it again - now you'll see the error message

### Issue 4: "composer not found"
**What it means:** Composer (PHP package manager) is not installed

**Fix:**
1. Download Composer from: https://getcomposer.org/download/
2. Install it
3. Restart your computer
4. Try running the batch file again

---

## 🧪 Test if It's Working

### Quick Test:
1. Open browser
2. Go to: `http://localhost/DAMAYO`
3. Login
4. Open a chat
5. Look for connection status:
   - **🟢 Green "Connected"** = Working! ✅
   - **🔴 Red "Disconnected"** = Not working ❌

---

## 📝 What Each Step Does

| Step | What Happens |
|------|--------------|
| **1. Double-click** | Opens command window |
| **2. Checks PHP** | Verifies PHP is installed |
| **3. Checks Dependencies** | Installs Ratchet if needed |
| **4. Checks Port** | Makes sure port 8080 is free |
| **5. Starts Server** | Launches WebSocket server |
| **6. Waits** | Listens for connections |

---

## 💡 Pro Tips

### Tip 1: Create Desktop Shortcut
1. Right-click `START_CHAT_SERVER.bat`
2. Select **Create shortcut**
3. Drag shortcut to Desktop
4. Double-click from Desktop anytime!

### Tip 2: Pin to Taskbar
1. Right-click `START_CHAT_SERVER.bat`
2. Select **Pin to taskbar**
3. Click icon in taskbar to start server

### Tip 3: Check if Running
- Look for black window with "Waiting for connections..."
- Or check chat interface for "Connected" status

---

## 🎯 Success Indicators

You'll know it's working when:

✅ Black window shows "Server started successfully!"
✅ Window stays open (doesn't close)
✅ Chat interface shows "Connected" (green)
✅ Messages appear in real-time
✅ Notifications are received

---

## 🛑 To Stop the Server

1. Click on the black command window
2. Press **Ctrl + C** (hold Ctrl, press C)
3. Window closes
4. Server stops

---

## 📞 Still Having Issues?

1. **Check WAMP is running:**
   - Look for green W icon in taskbar
   - If red/orange, click it → Start All Services

2. **Check PHP:**
   - Open Command Prompt
   - Type: `php --version`
   - Should show PHP version

3. **Check Composer:**
   - Open Command Prompt
   - Type: `composer --version`
   - Should show Composer version

4. **Check Port:**
   - Open Command Prompt
   - Type: `netstat -an | findstr :8080`
   - If shows LISTENING, port is in use

---

## ✅ Final Checklist

Before starting:
- [ ] WAMP is running (green icon)
- [ ] You're in the correct folder (C:\wamp64\www\DAMAYO)
- [ ] You found START_CHAT_SERVER.bat

After starting:
- [ ] Black window opened
- [ ] See "Server started successfully!"
- [ ] Window is still open
- [ ] Chat shows "Connected" (green)

**If all checked → You're ready to chat! 🎉**





