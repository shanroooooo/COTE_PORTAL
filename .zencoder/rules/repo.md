---
description: Repository Information Overview
alwaysApply: true
---

# CTU Tutoring Portal Information

## Summary
A comprehensive web-based tutoring platform connecting students with verified tutors for personalized learning experiences. Built with PHP, MySQL, and Bootstrap 5, featuring real-time chat, session management, and role-based access for students, tutors, and administrators.

## Structure
The project follows a role-based directory structure with separate panels for each user type:
- **admin/** - Admin panel with user management, tutor verification, sessions, reports
- **student/** - Student dashboard, tutor search, session management, progress tracking
- **tutor/** - Tutor dashboard, session requests, availability management, earnings tracking
- **api/** - Global API endpoints for notifications, chat, real-time updates
- **realtime/** - WebSocket server, chat service, session manager, SSE implementation
- **config/** - Database configuration and SQL schema files
- **includes/** - Shared PHP functions and utilities
- **assets/** - CSS, JavaScript, and images

## Language & Runtime
**Language**: PHP  
**Version**: PHP 7.4+  
**Database**: MySQL 5.7+  
**Build System**: Composer  
**Package Manager**: Composer

## Dependencies
**Main Dependencies**:
- `cboden/ratchet` ^0.4 - WebSocket server
- `react/socket` ^1.12 - Socket library
- `react/http` ^1.7 - HTTP server
- `react/event-loop` ^1.3 - Event loop implementation

**Frontend Libraries**:
- Bootstrap 5.3 - UI framework
- Font Awesome 6.0 - Icons
- Chart.js - Data visualization
- Jitsi Meet - Video conferencing (optional)

## Build & Installation
```bash
# Install dependencies
composer install

# Start WebSocket server (separate process)
composer run start-websocket
# or directly:
php realtime/websocket_server.php

# Database setup
# Import schema files in order:
# 1. config/init.sql (main schema)
# 2. config/update_schema.sql (additional tables)
# 3. config/create_reporting_system.sql (reports)
# 4. realtime/chat_schema.sql (chat tables)
```

## Main Files & Resources

**Configuration Files**:
- `config/database.php` - PDO database connection with credentials (DB_HOST, DB_NAME, DB_USER, DB_PASS)
- `includes/functions.php` - Shared utilities: auth, sanitization, CSRF protection, notifications

**Entry Points**:
- `index.php` - Landing/home page (requires session and database includes)
- `login.php` - Authentication page
- `register.php` - User registration with 2-step process
- `logout.php` - Session termination

**API Endpoints**:
- **Global**: `/api/book_session.php`, `/api/notifications.php`, `/api/realtime_chat.php`
- **Admin**: `/admin/api/verify_tutor.php`, `/admin/api/get_live_activities.php`, `/admin/api/live_updates.php`
- **Student**: `/student/api/book_session.php`, `/student/api/cancel_session.php`, `/student/api/rate_session.php`
- **Tutor**: `/tutor/api/start_session.php`, `/tutor/api/complete_session.php`, `/tutor/api/respond_to_request.php`

**Real-time Services**:
- `realtime/websocket_server.php` - WebSocket server (requires Node.js-like async)
- `realtime/chat_service.php` - Chat message handling
- `realtime/session_manager.php` - Session real-time updates
- `realtime/notification_service.php` - Notification broadcasting

## Database Schema
**Core Tables**: users, student_profiles, tutor_profiles, subjects, sessions, session_requests, session_ratings, tutor_schedule, notifications, activity_logs, chat_messages (realtime/chat_schema.sql)

## Testing
**Test Files**:
- `realtime/test_chat.php` - Chat functionality testing
- `quick_test_auto.php` - Automated testing utility
- Pre-configured test accounts: admin@ctu.edu.ph, student@test.com, tutor@test.com

**Security Features**: Password hashing, SQL injection prevention (prepared statements), XSS protection (input sanitization), CSRF protection, session management, role-based access control

## Server Requirements
- Apache/Nginx with mod_rewrite enabled
- WAMP/XAMPP (recommended for local development)
- File upload directory permissions for credentials and chat uploads
