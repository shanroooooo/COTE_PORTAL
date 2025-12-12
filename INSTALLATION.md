# CTU Tutoring Portal - Quick Installation Guide

## Prerequisites
- WAMP Server (Windows) or XAMPP (Cross-platform)
- Web browser (Chrome, Firefox, Safari, Edge)

## Installation Steps

### 1. Download and Setup
1. Download WAMP Server from https://www.wampserver.com/
2. Install WAMP Server on your system
3. Start WAMP Server (ensure Apache and MySQL are running)

### 2. Database Setup
1. Open your web browser and go to `http://localhost/phpmyadmin`
2. Click "New" to create a new database
3. Name the database: `ctu_tutoring_portal`
4. Click "Create"
5. Select the new database from the left sidebar
6. Click "Import" tab
7. Click "Choose File" and select `config/init.sql` from the project folder
8. Click "Go" to import the database structure and sample data

### 3. Project Setup
1. Copy the entire project folder to your WAMP www directory:
   - Windows: `C:\wamp64\www\DAMAYO\`
   - Make sure all files are in the DAMAYO folder

### 4. Configuration
1. Open `config/database.php` in a text editor
2. Verify these settings (should work with WAMP default):
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'ctu_tutoring_portal');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

### 5. Access the Application
1. Open your web browser
2. Navigate to: `http://localhost/DAMAYO`
3. You should see the CTU Tutoring Portal landing page

## Default Login Credentials

### Admin Account
- **Email**: admin@ctu.edu.ph
- **Password**: admin123

### Test Accounts
You can register new student and tutor accounts through the registration page.

## Quick Test

1. **Test Admin Login**:
   - Go to `http://localhost/htdocslogin.php`
   - Login with admin credentials
   - You should see the admin dashboard

2. **Test Registration**:
   - Go to `http://localhost/htdocsregister.php`
   - Register as a student
   - Complete the registration process

3. **Test Tutor Search**:
   - Login as a student
   - Go to "Find Tutors" section
   - Search for available tutors

## Troubleshooting

### Common Issues

**Database Connection Error**:
- Ensure MySQL is running in WAMP
- Check database name matches exactly: `ctu_tutoring_portal`
- Verify database was imported successfully

**Page Not Loading**:
- Ensure Apache is running in WAMP
- Check the URL: `http://localhost/DAMAYO` (not just localhost)
- Verify all files are in the correct directory

**Registration Not Working**:
- Check browser console for JavaScript errors
- Ensure all required fields are filled
- Verify database connection

**Session Issues**:
- Clear browser cookies and cache
- Check if PHP sessions are enabled
- Restart WAMP server

### File Permissions
- Ensure the web server has read access to all files
- Check that PHP can write to session directories

## Features Overview

### What's Included
✅ **Landing Page** - Modern hero section with CTU branding  
✅ **User Authentication** - Secure login/registration system  
✅ **Student Dashboard** - Session tracking and progress monitoring  
✅ **Tutor Dashboard** - Session management and earnings tracking  
✅ **Admin Dashboard** - User verification and system analytics  
✅ **Tutor Search** - Advanced filtering and booking system  
✅ **Session Management** - Complete booking workflow  
✅ **Profile Management** - Comprehensive user profiles  
✅ **Responsive Design** - Mobile-friendly interface  
✅ **Real-time Notifications** - Instant updates and alerts  

### User Roles
- **Students**: Search tutors, book sessions, track progress
- **Tutors**: Manage availability, respond to requests, track earnings
- **Admins**: Verify tutors, monitor platform, generate reports

## Next Steps

1. **Customize Branding**: Update colors and logos in `assets/css/style.css`
2. **Add Subjects**: Modify the subjects table in the database
3. **Configure Settings**: Update system settings in the admin panel
4. **Test All Features**: Thoroughly test each user role and functionality

## Support

For technical support or questions:
- Check the main README.md file for detailed documentation
- Review the code comments for implementation details
- Contact the development team for assistance

## Security Notes

- Change default admin password after first login
- Regularly backup the database
- Keep the system updated with security patches
- Monitor user activity through admin dashboard

---

**Congratulations!** Your CTU Tutoring Portal is now ready to use. Students can start booking sessions with verified tutors, and the platform is fully functional for academic support.
