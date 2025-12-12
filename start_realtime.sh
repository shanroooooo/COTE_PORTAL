#!/bin/bash

# CTU Tutoring Portal - Real-time System Startup Script

echo "Starting CTU Tutoring Portal Real-time System..."

# Check if PHP is installed
if ! command -v php &> /dev/null; then
    echo "Error: PHP is not installed or not in PATH"
    exit 1
fi

# Check if Composer is installed
if ! command -v composer &> /dev/null; then
    echo "Error: Composer is not installed or not in PATH"
    echo "Please install Composer: https://getcomposer.org/download/"
    exit 1
fi

# Install dependencies
echo "Installing dependencies..."
composer install --no-dev --optimize-autoloader

# Check if database is accessible
echo "Checking database connection..."
php -r "
require_once 'config/database.php';
try {
    \$db = new Database();
    \$conn = \$db->getConnection();
    echo 'Database connection successful\n';
} catch (Exception \$e) {
    echo 'Database connection failed: ' . \$e->getMessage() . '\n';
    exit(1);
}
"

# Create upload directories
echo "Creating upload directories..."
mkdir -p uploads/chat
mkdir -p uploads/sessions
mkdir -p logs

# Set permissions
chmod 755 uploads/
chmod 755 uploads/chat/
chmod 755 uploads/sessions/
chmod 755 logs/

# Check if WebSocket port is available
if lsof -Pi :8080 -sTCP:LISTEN -t >/dev/null; then
    echo "Warning: Port 8080 is already in use. Please stop the existing service or change the port."
    echo "To stop existing service: kill \$(lsof -t -i:8080)"
    read -p "Continue anyway? (y/N): " -n 1 -r
    echo
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        exit 1
    fi
fi

# Start WebSocket server
echo "Starting WebSocket server on port 8080..."
echo "Press Ctrl+C to stop the server"
echo ""

# Start the WebSocket server
php realtime/websocket_server.php






























