@echo off
REM Quick Start Script for WebSocket Server
REM Double-click this file to start the chat server

echo ========================================
echo CTU Tutoring Portal - Chat Server
echo ========================================
echo.

REM Check if PHP is available
php --version >nul 2>&1
if errorlevel 1 (
    echo ERROR: PHP is not installed or not in PATH
    echo Please install PHP or add it to your PATH
    pause
    exit /b 1
)

REM Check if vendor directory exists
if not exist "vendor" (
    echo Installing dependencies...
    composer install
    echo.
)

REM Check if port 8080 is in use
netstat -an | find "8080" >nul 2>&1
if not errorlevel 1 (
    echo WARNING: Port 8080 is already in use!
    echo The WebSocket server may already be running.
    echo.
    echo To stop existing server:
    echo 1. Find the process: netstat -ano ^| findstr :8080
    echo 2. Kill the process: taskkill /PID [process_id] /F
    echo.
    set /p continue="Continue anyway? (y/N): "
    if /i not "%continue%"=="y" (
        exit /b 1
    )
)

echo Starting WebSocket Server...
echo.
echo IMPORTANT: Keep this window open while using chat!
echo Press Ctrl+C to stop the server
echo.
echo ========================================
echo.

REM Change to project directory
cd /d "%~dp0.."

REM Start the server
php realtime/websocket_server.php

pause





