# CTU Tutoring Portal

A comprehensive web-based tutoring platform that connects students with verified tutors for personalized learning experiences. Built with PHP, MySQL, Bootstrap 5, and modern web technologies.

## 🔑 Quick Test Access

**Test Accounts Ready to Use:**
- **Admin**: `admin@ctu.edu.ph` / `admin123`
- **Student**: `student@test.com` / `student123`  
- **Tutor**: `tutor@test.com` / `tutor123`

[Full Test Accounts Documentation →](#-test-accounts)

## 🚀 Features

### Student Features
- **User Registration & Profile Management**: Complete 2-step registration with role selection
- **Advanced Tutor Search**: Search tutors by subject, rating, availability, and keywords
- **Session Booking**: Book tutoring sessions with preferred tutors
- **Session Management**: View, track, and manage all sessions
- **Progress Tracking**: Monitor learning progress with detailed analytics
- **Rating System**: Rate and provide feedback for completed sessions

### Tutor Features
- **Tutor Registration & Verification**: Apply to become a tutor with verification process
- **Profile Management**: Create detailed profiles with subjects, rates, and availability
- **Session Requests**: Receive and respond to session requests from students
- **Session Management**: Start, complete, and manage tutoring sessions
- **Earnings Tracking**: Monitor income and financial performance
- **Availability Management**: Set weekly schedules and availability status

### Admin Features
- **User Management**: Manage all users (students, tutors, admins)
- **Tutor Verification**: Review and approve/reject tutor applications
- **Session Monitoring**: Oversee all sessions and platform activity
- **Analytics & Reports**: Comprehensive reporting and analytics dashboard
- **System Settings**: Configure platform settings and parameters

## 🛠️ Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **UI Framework**: Bootstrap 5.3
- **Icons**: Font Awesome 6.0
- **Charts**: Chart.js
- **Server**: Apache/Nginx (WAMP/XAMPP compatible)

## 📁 Project Structure

```
CTU-Tutoring-Portal/
├── admin/                          # Admin panel pages
│   ├── api/                        # Admin API endpoints
│   ├── dashboard.php               # Admin dashboard
│   ├── users.php                   # User management
│   ├── tutor_verification.php     # Tutor verification
│   ├── sessions.php                # Session management
│   └── reports.php                 # Analytics & reports
├── student/                        # Student panel pages
│   ├── api/                        # Student API endpoints
│   ├── dashboard.php               # Student dashboard
│   ├── search_tutors.php          # Tutor search
│   ├── my_sessions.php            # Session management
│   ├── progress.php                # Progress tracking
│   └── profile.php                 # Profile management
├── tutor/                          # Tutor panel pages
│   ├── api/                        # Tutor API endpoints
│   ├── dashboard.php               # Tutor dashboard
│   ├── session_requests.php       # Session requests
│   ├── my_sessions.php            # Session management
│   ├── earnings.php               # Earnings tracking
│   ├── availability.php           # Availability management
│   └── profile.php                 # Profile management
├── assets/                         # Static assets
│   ├── css/
│   │   └── style.css              # Custom styles
│   └── js/
│       └── main.js                # Main JavaScript
├── config/                         # Configuration files
│   ├── database.php               # Database connection
│   ├── init.sql                   # Main database schema
│   └── update_schema.sql          # Additional tables
├── includes/                       # Shared PHP files
│   └── functions.php              # Common functions
├── index.php                      # Landing page
├── login.php                      # Login page
├── register.php                   # Registration page
└── logout.php                     # Logout handler
```

## 🚀 Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- WAMP/XAMPP (recommended for local development)

### Setup Instructions

1. **Clone/Download the Project**
   ```bash
   git clone <repository-url>
   # or download and extract the ZIP file
   ```

2. **Database Setup**
   - Create a new MySQL database named `ctu_tutoring_portal`
   - Import the database schema:
     ```sql
     -- Run the main schema
     source config/init.sql
     
     -- Run additional tables
     source config/update_schema.sql
     ```

3. **Configuration**
   - Update `config/database.php` with your database credentials:
     ```php
     private $host = 'localhost';
     private $db_name = 'ctu_tutoring_portal';
     private $username = 'your_username';
     private $password = 'your_password';
     ```

4. **File Permissions**
   - Ensure the web server has read/write permissions to the project directory
   - Set appropriate permissions for upload directories (if any)

5. **Web Server Configuration**
   - Point your web server document root to the project directory
   - Ensure mod_rewrite is enabled (for clean URLs)
   - Configure virtual host if needed

6. **Access the Application**
   - Open your browser and navigate to `http://localhost/CTU-Tutoring-Portal`
   - The application should load successfully

## 🧪 Test Accounts

For testing purposes, the following accounts are pre-configured:

### Admin Account
- **Email**: `admin@ctu.edu.ph`
- **Password**: `password`
- **Role**: Administrator
- **Access**: Full admin panel, user management, tutor verification, reports

### Student Account
- **Email**: `student@test.com`
- **Password**: `student123`
- **Role**: Student
- **Profile**: 2nd Year Computer Science student
- **Access**: Search tutors, book sessions, track progress, rate sessions

### Tutor Account
- **Email**: `tutor@test.com`
- **Password**: `tutor123`
- **Role**: Tutor
- **Profile**: Computer Science tutor with 3 years experience
- **Status**: Pending verification, Available for sessions
- **Access**: Manage sessions, respond to requests, track earnings

### Creating Additional Test Accounts

To create more test accounts, you can:

1. **Use the Registration Form**: `http://localhost/htdocsregister.php`
2. **Run the Test Account Creator**: `http://localhost/htdocscreate_test_accounts.php`
3. **Use SQL Scripts**: Execute `create_test_accounts.sql` in phpMyAdmin

### Account Management

- **Reset Passwords**: Use `fix_login_system.php` to reset all test account passwords
- **Debug Login Issues**: Use `debug_login_issue.php` to diagnose authentication problems
- **Test Login Flow**: Use `test_login_simple.php` for isolated login testing

## 👥 User Roles

### Student
- Register and create profile
- Search for tutors
- Book tutoring sessions
- Track learning progress
- Rate completed sessions

### Tutor
- Apply for tutor position
- Create detailed profile
- Manage availability
- Respond to session requests
- Track earnings

### Admin
- Manage all users
- Verify tutor applications
- Monitor platform activity
- Generate reports
- Configure system settings

## 🔧 Configuration

### System Settings
The platform includes configurable settings in the `system_settings` table:
- Maximum session duration
- Minimum session duration
- Platform name and description
- Contact information
- Booking advance limits
- Cancellation policies

### Email Configuration
Update email settings in `includes/functions.php` for notification emails:
```php
// Email configuration
define('SMTP_HOST', 'your-smtp-host');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@domain.com');
define('SMTP_PASSWORD', 'your-email-password');
```

## 📊 Database Schema

### Core Tables
- `users` - User accounts and basic information
- `student_profiles` - Student-specific information
- `tutor_profiles` - Tutor-specific information and verification
- `subjects` - Available tutoring subjects
- `sessions` - Tutoring sessions
- `session_requests` - Session booking requests
- `session_ratings` - Student ratings for sessions
- `tutor_schedule` - Tutor availability schedules
- `notifications` - System notifications
- `activity_logs` - User activity tracking

## 🎨 Customization

### Styling
- Modify `assets/css/style.css` for custom styling
- Update CSS variables in `:root` for color scheme changes
- Add custom components and animations

### Functionality
- Extend `includes/functions.php` for additional features
- Add new API endpoints in respective `api/` directories
- Modify database schema as needed

## 🔒 Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- CSRF protection for forms
- Session management and validation
- Role-based access control

## 📱 Responsive Design

The platform is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones
- Various screen sizes and orientations

## 🚀 Performance Optimizations

- Database indexing for faster queries
- Optimized CSS and JavaScript
- Image optimization
- Caching strategies
- Lazy loading for large datasets

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **Permission Denied**
   - Check file permissions
   - Ensure web server has access to project files

3. **Page Not Found (404)**
   - Check web server configuration
   - Ensure mod_rewrite is enabled
   - Verify document root is correct

4. **Session Issues**
   - Check PHP session configuration
   - Ensure session directory is writable

### Debug Mode
Enable debug mode by setting `DEBUG = true` in `config/database.php` for detailed error messages.

## 📈 Future Enhancements

- Video conferencing integration
- Mobile app development
- Advanced analytics dashboard
- Payment gateway integration
- Multi-language support
- Advanced search filters
- Real-time notifications
- File sharing capabilities

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 📞 Support

For support and questions:
- Email: admin@ctu.edu.ph
- Documentation: [Link to documentation]
- Issues: [GitHub Issues Page]

## 🙏 Acknowledgments

- Bootstrap team for the excellent UI framework
- Font Awesome for the icon library
- Chart.js for data visualization
- PHP and MySQL communities for the robust backend technologies

---

**CTU Tutoring Portal** - Connecting students with quality tutors for better learning outcomes.