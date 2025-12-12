# Terms and Conditions Implementation Guide

This guide explains how to implement the Terms and Conditions system in your CTU Tutoring Portal.

## Overview

The Terms and Conditions system has been integrated into both student and tutor registration forms. Users must accept the terms before creating an account.

## Files Added/Modified

### New Files Created

1. **`terms-and-conditions.php`** - Standalone page displaying the full Terms and Conditions
2. **`config/add_terms_acceptance.sql`** - Database migration script

### Files Modified

1. **`register.php`** - Registration form updated to include:
   - Terms acceptance checkbox
   - Modal link to view full terms
   - Server-side validation
   - Client-side JavaScript validation

## Installation Steps

### 1. Update Database Schema

Run the SQL migration to add the necessary columns to the `users` table:

```sql
-- In phpMyAdmin or MySQL command line, execute:
ALTER TABLE users ADD COLUMN accepted_terms_at TIMESTAMP NULL AFTER is_active;
ALTER TABLE users ADD COLUMN accepted_terms_version VARCHAR(50) DEFAULT '1.0' AFTER accepted_terms_at;
```

**Or**, use the provided SQL file:
1. Open phpMyAdmin
2. Select your `ctu_tutoring_portal` database
3. Go to the SQL tab
4. Copy and paste the contents of `config/add_terms_acceptance.sql`
5. Click "Go" to execute

### 2. Verify Files

Ensure these files exist in your project root:
- `terms-and-conditions.php` - Terms page
- `register.php` - Updated registration form

## Features

### Registration Form Changes

#### Step 1: Basic Information
- New checkbox: "I have read and agree to the Terms and Conditions"
- Links to:
  - View full terms in a new tab
  - Open terms in a modal for quick review
- Server-side validation to prevent registration without acceptance
- Client-side JavaScript validation for better UX

### Terms and Conditions Page

**Location**: `terms-and-conditions.php`

Features:
- Full version of all 12 sections of Terms and Conditions
- Beautiful, responsive design with dark theme
- Sections include:
  1. Introduction
  2. User Accounts
  3. Membership Policy (Tutors Only)
  4. Fees and Earnings (Tutors)
  5. Conduct and Behavior
  6. Session Rules
  7. Assessments and File Sharing
  8. Reporting Violations
  9. Prohibited Activities
  10. Privacy and Data Protection
  11. Administrative Rights
  12. Acceptance

### Database Tracking

New columns added to `users` table:
- **`accepted_terms_at`** (TIMESTAMP) - Records when user accepted terms
- **`accepted_terms_version`** (VARCHAR) - Tracks which version of terms was accepted (for future updates)

## How It Works

### Registration Flow

1. **Step 1 - Basic Information**
   - User fills in personal details
   - User MUST check the "I agree to Terms and Conditions" checkbox
   - User can click link to view full terms in new tab or modal
   - On Submit:
     - JavaScript validates checkbox is checked
     - PHP validates checkbox is checked on server
     - If validation passes, session data is saved and user proceeds to Step 2

2. **Step 2 - Role-Specific Information**
   - User completes role-specific details
   - On Submit:
     - Account is created in database
     - `accepted_terms_at` column is set to current timestamp
     - User is redirected to login page

### Validation

**Client-Side (JavaScript)**:
- Prevents form submission if checkbox not checked
- Shows alert with message

**Server-Side (PHP)**:
- Validates checkbox in `$_POST`
- Returns error message if not checked
- Prevents account creation if validation fails

## Customization

### Updating Terms and Conditions

To update the terms text:

1. Edit `terms-and-conditions.php`
2. Update the content in the appropriate section
3. Optionally increment the version number in the page footer
4. Update the version number in the SQL: `ALTER TABLE users MODIFY accepted_terms_version VARCHAR(50) DEFAULT '2.0';`

### Styling

The terms page uses inline CSS for styling. To customize:
1. Edit the `<style>` section in `terms-and-conditions.php`
2. Modify colors, fonts, spacing as needed
3. The page uses the same color scheme as the rest of the portal (#4fd1c5 primary color)

### Email Notification (Optional)

To send users a copy of accepted terms:

Add to `includes/functions.php`:

```php
function sendTermsAcceptanceEmail($userId, $userEmail, $userName) {
    $subject = "CTU Tutoring Portal - Terms and Conditions Acceptance Confirmation";
    $message = "Dear $userName,\n\n";
    $message .= "Thank you for accepting our Terms and Conditions. Your account has been successfully created.\n\n";
    $message .= "If you did not accept these terms, please contact us immediately at admin@ctu.edu.ph\n\n";
    $message .= "Best regards,\nCTU Tutoring Portal Team";
    
    // Use your email configuration here
    // mail($userEmail, $subject, $message, $headers);
}
```

## Testing

### Test the Registration Flow

1. Go to `register.php`
2. Select "Student" or "Tutor" role
3. Try submitting without checking the terms checkbox
   - Should see error: "You must accept the Terms and Conditions to proceed."
4. Click "view full details" link
   - Should open terms in a modal window
5. Check the checkbox
6. Complete registration
7. Verify in database that `accepted_terms_at` is populated

### Database Verification

```sql
SELECT id, email, role, accepted_terms_at, accepted_terms_version 
FROM users 
WHERE email = 'newuser@example.com';
```

Should show:
- `accepted_terms_at` = current date/time
- `accepted_terms_version` = '1.0'

## Troubleshooting

### Issue: Column not found error on registration

**Solution**: Run the SQL migration script to add the columns to the users table

### Issue: Terms checkbox validation not working

**Solution**: 
- Clear browser cache
- Verify `register.php` modifications were applied correctly
- Check browser console for JavaScript errors

### Issue: Terms modal not opening

**Solution**:
- Verify `terms-and-conditions.php` file exists in project root
- Check browser popup blocker settings
- Test in a different browser

## Maintenance

### Tracking Term Acceptance

View who accepted terms and when:

```sql
-- All users who accepted terms
SELECT id, email, first_name, last_name, role, accepted_terms_at 
FROM users 
WHERE accepted_terms_at IS NOT NULL 
ORDER BY accepted_terms_at DESC;

-- Users who haven't accepted terms (if applicable)
SELECT id, email, first_name, last_name, role 
FROM users 
WHERE accepted_terms_at IS NULL;
```

### Version Management

If you update Terms and Conditions:

1. Update `terms-and-conditions.php`
2. Update version in database:
   ```sql
   ALTER TABLE users MODIFY accepted_terms_version VARCHAR(50) DEFAULT '2.0';
   ```
3. Consider adding logic to require existing users to re-accept updated terms

## Security Considerations

- Terms acceptance data is stored in database with timestamp
- Provides legal proof of user acceptance
- Server-side validation ensures acceptance is mandatory
- Client-side validation improves user experience

## Support

For issues or questions about the Terms and Conditions implementation:
- Email: admin@ctu.edu.ph
- Contact the development team

---

**Last Updated**: December 2024  
**Version**: 1.0
