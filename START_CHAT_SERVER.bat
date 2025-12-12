@echo off
setlocal ENABLEDELAYEDEXPANSION
title CTU Chat Server
color 0A
cls
echo.
echo ========================================
echo   CTU TUTORING PORTAL - CHAT SERVER
echo ========================================
echo.
echo This will start the real-time chat server.
echo KEEP THIS WINDOW OPEN while using chat!
echo.
echo Press Ctrl+C to stop the server
echo.
echo ========================================
echo.

cd /d "%~dp0"

REM Check if PHP is available
echo [STEP 1/4] Checking PHP installation...
set "PHP_EXE=php"
php --version >nul 2>&1
if errorlevel 1 (
    echo [INFO] PHP not in PATH, checking WAMP installation...
    set "PHP_EXE="
    set "PHP_EXE_FOUND="

if exist "C:\wamp64\bin\php" (
    for /f "delims=" %%P in ('dir /b /ad /o-n "C:\wamp64\bin\php"') do (
        if not defined PHP_EXE (
            if exist "C:\wamp64\bin\php\%%P\php.exe" (
                set "PHP_EXE=C:\wamp64\bin\php\%%P\php.exe"
            )
        )
    )
)

    if not defined PHP_EXE (
        echo.
        echo [ERROR] PHP is not installed or not in PATH
        echo.
        echo SOLUTION:
        echo 1. Make sure WAMP is running (green icon in taskbar)
        echo 2. Right-click WAMP icon ^> Tools ^> Add PHP to Windows PATH
        echo 3. Or install PHP manually
        echo.
        pause
        exit /b 1
    )

    "%PHP_EXE%" --version >nul 2>&1
    if errorlevel 1 (
        echo.
        echo [ERROR] Found PHP but it's not working
        echo.
        pause
        exit /b 1
    )
)
"%PHP_EXE%" --version
echo [OK] PHP is installed and working
echo.

REM Check if dependencies are installed
echo [STEP 2/4] Checking dependencies...
if not exist "vendor\cboden\ratchet" (
    echo [INFO] Dependencies not found. Installing...
    echo This may take a few minutes...
    
    REM Try composer in PATH first, then check common locations
    set COMPOSER_CMD=composer
    composer --version >nul 2>&1
    if errorlevel 1 (
        if exist "C:\ProgramData\ComposerSetup\bin\composer.bat" (
            set COMPOSER_CMD=C:\ProgramData\ComposerSetup\bin\composer.bat
        ) else if exist "%LOCALAPPDATA%\Programs\Composer\composer.bat" (
            set COMPOSER_CMD=%LOCALAPPDATA%\Programs\Composer\composer.bat
        )
    )
    
    "%COMPOSER_CMD%" install
    if errorlevel 1 (
        echo.
        echo [ERROR] Failed to install dependencies
        echo.
        echo SOLUTION:
        echo 1. Make sure Composer is installed: https://getcomposer.org/download/
        echo 2. Or run manually: composer require cboden/ratchet
        echo.
        pause
        exit /b 1
    )
    echo [OK] Dependencies installed
) else (
    echo [OK] Dependencies are installed
)
echo.

REM Check port
echo [STEP 3/4] Checking port 8080...
netstat -an | find "8080" >nul 2>&1
if not errorlevel 1 (
    echo [WARNING] Port 8080 is already in use!
    echo The server may already be running.
    echo.
    echo Do you want to continue anyway?
    echo (If server is already running, you can use that one instead)
    echo.
    set /p continue="Continue anyway? (y/N): "
    if /i not "%continue%"=="y" (
        echo.
        echo [INFO] Exiting. If server is already running, you can use it.
        echo.
        pause
        exit /b 1
    )
)
echo [OK] Port 8080 is available
echo.

echo [STEP 4/4] Starting WebSocket server...
echo.
echo ========================================
echo   SERVER STARTING...
echo ========================================
echo.
echo IMPORTANT: Keep this window open!
echo.
echo ========================================
echo.

"%PHP_EXE%" realtime\websocket_server.php

if errorlevel 1 (
    echo.
    echo ========================================
    echo [ERROR] Server failed to start!
    echo ========================================
    echo.
    echo Common issues and solutions:
    echo.
    echo 1. Port 8080 is in use
    echo    SOLUTION: Close other applications using port 8080
    echo              Or type 'y' when asked to continue
    echo.
    echo 2. Dependencies missing
    echo    SOLUTION: Run: composer install
    echo              Or: composer require cboden/ratchet
    echo.
    echo 3. PHP extensions missing
    echo    SOLUTION: Enable 'sockets' and 'mbstring' in php.ini
    echo              Location: C:\wamp64\bin\php\php[version]\php.ini
    echo.
    echo 4. Database connection failed
    echo    SOLUTION: Make sure MySQL is running in WAMP
    echo              Check config/database.php settings
    echo.
    echo ========================================
    echo.
    pause
)

