@echo off
REM CTU Tutoring Portal - Real-time System Startup Script for Windows

echo Starting CTU Tutoring Portal Real-time System...

REM Check if PHP is installed
php --version >nul 2>&1
if errorlevel 1 (
    echo Error: PHP is not installed or not in PATH
    pause
    exit /b 1
)

REM Check if Composer is installed
composer --version >nul 2>&1
if errorlevel 1 (
    echo Error: Composer is not installed or not in PATH
    echo Please install Composer: https://getcomposer.org/download/
    pause
    exit /b 1
)

REM Install dependencies
echo Installing dependencies...
composer install --no-dev --optimize-autoloader

REM Check if database is accessible
echo Checking database connection...
php -r "require_once 'config/database.php'; try { $db = new Database(); $conn = $db->getConnection(); echo 'Database connection successful\n'; } catch (Exception $e) { echo 'Database connection failed: ' . $e->getMessage() . '\n'; exit(1); }"

REM Create upload directories
echo Creating upload directories...
if not exist "uploads" mkdir uploads
if not exist "uploads\chat" mkdir uploads\chat
if not exist "uploads\sessions" mkdir uploads\sessions
if not exist "logs" mkdir logs

REM Check if WebSocket port is available
netstat -an | find "8080" >nul 2>&1
if not errorlevel 1 (
    echo Warning: Port 8080 is already in use. Please stop the existing service or change the port.
    echo To stop existing service: netstat -ano | findstr :8080
    set /p continue="Continue anyway? (y/N): "
    if /i not "%continue%"=="y" (
        exit /b 1
    )
)

REM Start WebSocket server
echo Starting WebSocket server on port 8080...
echo Press Ctrl+C to stop the server
echo.

REM Start the WebSocket server
php realtime/websocket_server.php

pause






























