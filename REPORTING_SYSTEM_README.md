# CTU Tutoring Portal - Reporting System

## Overview
A comprehensive reporting system for tutors and students to report inappropriate behavior, poor teaching quality, attendance issues, and ethical violations. The system includes anonymous reporting, severity levels, status tracking, and an admin dashboard for managing reports.

## Features Implemented

### 1. Report Submission Form (`submit_report.php`)
- **Report Types**: Tutor or Student
- **Report Categories**:
  - Inappropriate behavior or harassment
  - Poor teaching quality or unprofessionalism
  - Attendance issues or no-shows
  - Ethical violations

- **Form Fields**:
  - Reporter name (with anonymous option)
  - Subject of report (tutor/student name with autocomplete)
  - Incident date
  - Category selection
  - Severity level (Low, Medium, High, Critical)
  - Detailed description (minimum 20 characters)
  - Evidence file uploads (optional, up to 10MB each)

- **Features**:
  - File drag-and-drop upload
  - Multiple file support
  - File type validation (JPG, PNG, PDF, DOC, DOCX, TXT)
  - Anonymous reporting with identity protection
  - Auto-generated unique report ID (format: RPT-YYYYMMDD-XXXXX)
  - Severity level preview with color-coded badges

### 2. User Report Dashboard (`my_reports.php`)
- View all submitted reports with status tracking
- Filter and search reports
- See admin notes and responses
- Track report status in real-time:
  - **Submitted**: Initial submission
  - **Under Review**: Admin is investigating
  - **Resolved**: Case has been closed

- Features:
  - Color-coded severity and status badges
  - Report metadata (date, category, type)
  - Full report details in modal view
  - Admin response notes

### 3. Admin Report Management Dashboard (`admin/report_management.php`)
- Centralized report management interface
- **Statistics Dashboard**:
  - Total reports
  - Reports by status (Submitted, Under Review, Resolved)
  - Real-time metrics

- **Advanced Filtering**:
  - Search by report ID, subject name, or reporter name
  - Filter by status
  - Filter by category
  - Filter by severity level
  - Sorting options

- **Report Management**:
  - View detailed report information
  - Update report status
  - Add admin notes
  - View evidence files
  - Track report history
  - See who resolved the report

- **Report Details Modal**:
  - Reported person and reporter info
  - Full incident description
  - Category and severity
  - Status history
  - Attached evidence files
  - Admin notes section
  - Status update form

### 4. Database Schema

#### `reports` Table
```sql
- id (INT PRIMARY KEY)
- report_id (VARCHAR UNIQUE) - Auto-generated report ID
- reporter_id (INT) - User who submitted the report
- reporter_name (VARCHAR)
- is_anonymous (BOOLEAN)
- subject_type (ENUM: tutor, student)
- subject_id (INT)
- subject_name (VARCHAR)
- incident_date (DATE)
- category (ENUM: inappropriate_behavior, poor_teaching, attendance_issues, ethical_violations)
- severity (ENUM: low, medium, high, critical)
- description (LONGTEXT)
- status (ENUM: submitted, under_review, resolved) - Default: submitted
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
- admin_notes (LONGTEXT)
- resolved_by (INT)
- resolved_at (DATETIME)
- Indexes: status, category, severity, subject, created_at
```

#### `report_evidence` Table
```sql
- id (INT PRIMARY KEY)
- report_id (INT FOREIGN KEY)
- file_name (VARCHAR)
- file_path (VARCHAR)
- file_size (INT)
- uploaded_at (TIMESTAMP)
```

#### `report_status_history` Table
```sql
- id (INT PRIMARY KEY)
- report_id (INT FOREIGN KEY)
- old_status (VARCHAR)
- new_status (VARCHAR)
- changed_by (INT)
- changed_at (TIMESTAMP)
- reason (VARCHAR)
```

## Setup Instructions

### 1. Initialize Database
Visit the setup script to create all required tables:
```
http://localhost/htdocssetup_reporting_system.php
```

This will:
- Create the `reports` table
- Create the `report_evidence` table
- Create the `report_status_history` table
- Create the `uploads/reports` directory

### 2. Access Points

**For Students/Tutors:**
- Submit Report: `/submit_report.php`
- View My Reports: `/my_reports.php`

**For Admins:**
- Report Management: `/admin/report_management.php`

## Usage

### Submitting a Report
1. Navigate to `/submit_report.php`
2. Choose to report anonymously or with your name
3. Select report type (Tutor or Student)
4. Enter the name of the person being reported
5. Set the incident date (must be today or earlier)
6. Choose the category and severity level
7. Write a detailed description (minimum 20 characters)
8. Optionally attach evidence files (drag-and-drop or click)
9. Click "Submit Report"
10. Receive confirmation with unique report ID

### Tracking Reports
1. Go to `/my_reports.php`
2. View all your submitted reports
3. Check status: Submitted → Under Review → Resolved
4. Read admin notes and responses
5. Click "View Full Details" for complete information

### Managing Reports (Admin)
1. Navigate to `/admin/report_management.php`
2. View dashboard statistics
3. Use filters to find specific reports
4. Click "View" to open report details
5. Read full incident description and evidence
6. Update status (Submitted → Under Review → Resolved)
7. Add admin notes (visible to reporter)
8. Changes are automatically logged with timestamp and admin ID

## Security Features

- **Anonymous Reporting**: Full identity protection when enabled
- **File Validation**: Only allowed file types can be uploaded
- **File Size Limits**: Maximum 10MB per file
- **SQL Injection Prevention**: Prepared statements used throughout
- **Session Security**: Admin-only access to management dashboard
- **Audit Trail**: All status changes logged with admin info
- **XSS Protection**: All user input properly escaped

## Severity Levels

- **Low**: Minor issues, no immediate action needed
- **Medium**: Moderate concerns requiring investigation
- **High**: Serious issues affecting user experience
- **Critical**: Emergency situations requiring immediate action

## Report Categories

- **Inappropriate Behavior**: Harassment, bullying, unprofessional conduct
- **Poor Teaching**: Low quality instruction, unprofessionalism
- **Attendance Issues**: No-shows, unreliable behavior
- **Ethical Violations**: Dishonesty, rule violations

## File Structure

```
htdocs
├── submit_report.php              # Report submission form
├── my_reports.php                 # User report dashboard
├── setup_reporting_system.php      # Database initialization
├── admin/
│   └── report_management.php       # Admin dashboard
├── uploads/
│   └── reports/                    # Evidence file storage
└── config/
    └── create_reporting_system.sql # SQL schema (reference)
```

## Future Enhancements

- Email notifications for new reports
- Report export to PDF
- Bulk report operations
- Advanced analytics and charts
- Report escalation workflows
- Automated actions based on severity
- Integration with disciplinary system

## Support

For questions or issues with the reporting system, contact the administrator.
