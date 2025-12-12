# Terms and Conditions - Implementation Checklist

Complete this checklist to ensure the Terms and Conditions system is properly set up.

## Pre-Installation Review

- [ ] Read `TERMS_AND_CONDITIONS_SETUP.txt` for quick overview
- [ ] Read `TERMS_IMPLEMENTATION_GUIDE.md` for detailed instructions
- [ ] Backup your database (recommended)
- [ ] Note current date/time for reference

## Step 1: Database Migration

### Prerequisites
- [ ] Have phpMyAdmin access or MySQL CLI access
- [ ] Know your database name: `ctu_tutoring_portal`
- [ ] Have admin/root credentials

### Execution
- [ ] Log into phpMyAdmin
- [ ] Select `ctu_tutoring_portal` database
- [ ] Navigate to SQL tab
- [ ] Copy and execute the migration SQL:
  ```sql
  ALTER TABLE users ADD COLUMN accepted_terms_at TIMESTAMP NULL AFTER is_active;
  ALTER TABLE users ADD COLUMN accepted_terms_version VARCHAR(50) DEFAULT '1.0' AFTER accepted_terms_at;
  ```
- [ ] Verify execution was successful (no errors)

### Verification
- [ ] Check table structure: `DESCRIBE users;`
- [ ] Confirm both new columns exist:
  - [ ] `accepted_terms_at` (TIMESTAMP NULL)
  - [ ] `accepted_terms_version` (VARCHAR 50, default '1.0')

## Step 2: Verify File Installation

### Check File Existence
- [ ] `terms-and-conditions.php` exists in project root
- [ ] `config/add_terms_acceptance.sql` exists (reference file)
- [ ] `register.php` has been modified
- [ ] `TERMS_IMPLEMENTATION_GUIDE.md` exists
- [ ] `TERMS_AND_CONDITIONS_SETUP.txt` exists
- [ ] `test_terms_implementation.php` exists
- [ ] `IMPLEMENTATION_CHECKLIST.md` exists (this file)

### Check File Permissions
- [ ] `terms-and-conditions.php` is readable by web server
- [ ] `register.php` is readable/writable by web server
- [ ] All PHP files are executable

## Step 3: Automated Testing

### Run Test Script
1. [ ] Open browser and navigate to: `http://localhost/htdocstest_terms_implementation.php`
2. [ ] Review test results
3. [ ] All tests should show "PASS" status:
   - [ ] Database connection: PASS
   - [ ] accepted_terms_at column: PASS
   - [ ] accepted_terms_version column: PASS
   - [ ] terms-and-conditions.php exists: PASS
   - [ ] register.php exists: PASS
   - [ ] accept_terms validation: PASS
   - [ ] terms checkbox: PASS
   - [ ] javascript validation: PASS

### If Any Tests Fail
- [ ] Review error messages carefully
- [ ] Check troubleshooting section in `TERMS_IMPLEMENTATION_GUIDE.md`
- [ ] Run database migration again if column tests fail
- [ ] Verify file permissions if file tests fail
- [ ] Check browser cache if JavaScript tests fail

## Step 4: Manual Testing - Student Registration

### Navigate to Registration
1. [ ] Open `http://localhost/htdocsregister.php`
2. [ ] Click "Student" role option

### Step 1 Form Testing
1. [ ] Fill in basic information (name, email, password, etc.)
2. [ ] Scroll to bottom to find Terms and Conditions section
3. [ ] Verify checkbox is visible with label:
   - [ ] Checkbox displays correctly
   - [ ] Label text is readable
   - [ ] "Terms and Conditions" link works
4. [ ] Try clicking "Continue" WITHOUT checking the checkbox
   - [ ] Should see error message: "You must accept the Terms and Conditions to proceed."
5. [ ] Click "view full details" link
   - [ ] Terms page opens in new tab
   - [ ] All 12 sections are visible
   - [ ] Page displays correctly
   - [ ] Close the tab
6. [ ] Check the Terms and Conditions checkbox
7. [ ] Verify checkbox is now checked
8. [ ] Click "Continue" button
   - [ ] Should proceed to Step 2 without error
9. [ ] Complete Step 2 form (Student specific)
10. [ ] Click "Register" button
    - [ ] Should show success message
    - [ ] Should redirect to login page

### Database Verification
1. [ ] Open phpMyAdmin
2. [ ] Navigate to `ctu_tutoring_portal` database → `users` table
3. [ ] Find the newly created student user
4. [ ] Verify these columns are populated:
    - [ ] `accepted_terms_at` = recent timestamp
    - [ ] `accepted_terms_version` = '1.0'

## Step 5: Manual Testing - Tutor Registration

### Navigate to Registration
1. [ ] Open `http://localhost/htdocsregister.php`
2. [ ] Click "Tutor" role option

### Step 1 Form Testing
1. [ ] Fill in basic information
2. [ ] Verify Terms and Conditions checkbox is visible
3. [ ] Test checkbox validation:
   - [ ] Try submitting WITHOUT checkbox
   - [ ] Should show error message
4. [ ] Test modal link:
   - [ ] Click "view full details"
   - [ ] Modal window opens with terms
   - [ ] Can scroll through all content
   - [ ] Can close modal
5. [ ] Check the checkbox
6. [ ] Click "Continue"
7. [ ] Complete Step 2 form (Tutor specific)
   - [ ] Fill in hourly rate
   - [ ] Fill in experience years
   - [ ] Select subjects
   - [ ] Upload credential photo (optional)
8. [ ] Click "Register"
   - [ ] Should show success message
   - [ ] Should redirect to login page

### Database Verification
1. [ ] Check newly created tutor user
2. [ ] Verify `accepted_terms_at` and `accepted_terms_version` are populated

## Step 6: Test All Features

### Test Terms Page
- [ ] Visit `http://localhost/htdocsterms-and-conditions.php`
- [ ] Verify all 12 sections display:
  - [ ] 1. Introduction
  - [ ] 2. User Accounts
  - [ ] 3. Membership Policy
  - [ ] 4. Fees and Earnings
  - [ ] 5. Conduct and Behavior
  - [ ] 6. Session Rules
  - [ ] 7. Assessments and File Sharing
  - [ ] 8. Reporting Violations
  - [ ] 9. Prohibited Activities
  - [ ] 10. Privacy and Data Protection
  - [ ] 11. Administrative Rights
  - [ ] 12. Acceptance
- [ ] Verify page styling (colors, fonts, layout)
- [ ] Test responsiveness on different screen sizes

### Test Form Validation
- [ ] JavaScript validation works (alerts appear)
- [ ] Server-side validation works (PHP validation)
- [ ] Error messages are clear and helpful
- [ ] Form can be retried after validation failure

### Test Browser Compatibility
- [ ] Test in Chrome
- [ ] Test in Firefox
- [ ] Test in Safari (if available)
- [ ] Test on mobile browser

## Step 7: Security Review

### Data Protection
- [ ] Verify passwords are hashed (not stored in plaintext)
- [ ] Confirm CSRF tokens are validated
- [ ] Check input sanitization is applied
- [ ] Verify SQL injection prevention (prepared statements)

### Privacy
- [ ] Terms mention data protection
- [ ] User data is kept confidential
- [ ] No sensitive data in logs/error messages

### Compliance
- [ ] Terms cover all required policies
- [ ] Users must explicitly accept before registration
- [ ] Acceptance is recorded with timestamp
- [ ] Terms version is tracked

## Step 8: Documentation Review

- [ ] Read through `TERMS_IMPLEMENTATION_GUIDE.md`
- [ ] Understand how to customize terms text
- [ ] Know how to update terms version
- [ ] Understand troubleshooting procedures
- [ ] Know how to query terms acceptance data

## Step 9: Final Checks

### System Status
- [ ] No error messages in browser console
- [ ] No error messages in PHP logs
- [ ] All tests in test_terms_implementation.php pass
- [ ] Registration works for both students and tutors
- [ ] Database correctly stores acceptance data

### Performance
- [ ] Registration page loads quickly
- [ ] Terms page loads quickly
- [ ] No noticeable slowdowns
- [ ] Modal opens without lag

### User Experience
- [ ] Clear error messages guide users
- [ ] Terms are easy to read and understand
- [ ] Checkbox is obviously required
- [ ] Registration process is smooth

## Step 10: Deployment Preparation

### Before Going Live
- [ ] All tests pass
- [ ] Manual testing completed successfully
- [ ] Documentation has been reviewed
- [ ] Team is aware of new feature
- [ ] Support staff trained on new system

### Go Live Checklist
- [ ] Database backup created
- [ ] Migration applied to production
- [ ] Files deployed to production server
- [ ] Test registration on production
- [ ] Monitor error logs for issues
- [ ] Send notification to users about T&C

## Post-Implementation

### Monitoring
- [ ] Monitor registration completion rates
- [ ] Check for any registration errors
- [ ] Review browser console for issues
- [ ] Monitor server logs for errors

### Maintenance
- [ ] Keep track of terms acceptance data
- [ ] Plan for future terms updates if needed
- [ ] Monitor for any compliance issues
- [ ] Update terms version when policies change

### User Support
- [ ] Be ready for user questions about terms
- [ ] Have clear answers about what terms mean
- [ ] Provide links to full documentation
- [ ] Handle any special cases appropriately

## Troubleshooting Notes

Document any issues encountered and how they were resolved:

```
Issue: ____________________________________
Cause: ____________________________________
Solution: ____________________________________
Date Resolved: ____________________________________
```

## Sign-Off

Implementation completed by: ______________________
Date: ______________________
Verified by: ______________________
Date: ______________________

## Contact Information

For issues or questions:
- Email: admin@ctu.edu.ph
- Development Team: [Contact info]

---

**Status**: ✓ Complete / ⚠️ In Progress / ✗ Not Started

**Last Updated**: December 2024
