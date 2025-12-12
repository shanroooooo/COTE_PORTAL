# Multiple Time Slots Integration

This document describes the enhanced multiple time slots feature integrated into the DAMAYO tutoring platform.

## Overview

The system has been upgraded from supporting only one time slot per day to supporting unlimited time slots per day for tutors. This allows for more flexible scheduling and better utilization of tutor availability.

## Features Added

### 1. Database Schema Enhancements

**New Columns in `tutor_schedule` table:**
- `slot_name` (VARCHAR 100) - Optional name for the time slot (e.g., "Morning Session")
- `notes` (TEXT) - Additional notes about the time slot
- `slot_status` (ENUM) - Status: 'active', 'inactive', 'break'
- `created_at` (TIMESTAMP) - When the slot was created
- `updated_at` (TIMESTAMP) - When the slot was last updated

**Schema Changes:**
- Removed unique constraint that prevented multiple slots per day
- Added new unique constraint for preventing exact duplicate slots
- Added performance indexes for better query speed

### 2. Enhanced Tutor Availability Management

**New Features:**
- **Dynamic Time Slot Addition**: Add unlimited time slots per day
- **Slot Management**: Each slot can have a name and notes
- **Visual Interface**: Card-based layout for easy slot management
- **Bulk Operations**: Add slots to all days or clear all slots
- **Real-time Validation**: Prevents overlapping time slots
- **Slot Organization**: Drag-and-drop interface for reordering

**UI Improvements:**
- Add/Remove buttons for each day
- Time slot cards with start/end time, name, and notes
- Visual feedback for invalid time ranges
- Bulk action buttons (Add All Days, Clear All)

### 3. Enhanced Student Booking Experience

**New Features:**
- **Visual Time Slot Selection**: Click-to-select available time slots
- **Real-time Availability**: Shows conflicts and availability status
- **Smart Filtering**: Only shows slots when tutor is available
- **Conflict Detection**: Highlights unavailable slots with reasons
- **Responsive Design**: Works on all device sizes

**Booking Process:**
1. Student selects a tutor
2. Student chooses a date
3. System loads available time slots for that date
4. Student clicks on desired time slot
5. Student completes booking form
6. System validates slot availability before submission

### 4. API Enhancements

**New Endpoint:**
- `student/api/get_tutor_availability.php` - Returns available time slots for a specific tutor and date

**Enhanced Functions:**
- `getTutorSchedule($tutorId)` - Gets all time slots for a tutor
- `getTutorAvailabilityForDate($tutorId, $date)` - Gets availability for specific date
- `isTimeSlotAvailable()` - Enhanced validation against weekly schedule

## Installation Instructions

### 1. Database Setup

Run the schema enhancement script:
```sql
-- Execute this file
source config/enhance_schedule_schema.sql
```

### 2. File Updates

The following files have been updated:
- `tutor/availability.php` - Enhanced with multiple slot management
- `student/search_tutors.php` - Enhanced with time slot selection
- `includes/functions.php` - Added new helper functions
- `student/api/get_tutor_availability.php` - New API endpoint

### 3. Testing

Run the test script to verify integration:
```bash
php test_multiple_slots.php
```

## Usage Guide

### For Tutors

1. **Setting Up Multiple Time Slots:**
   - Go to Tutor Dashboard → Availability
   - Click "Add Slot" for any day
   - Fill in start time, end time, slot name, and notes
   - Add as many slots as needed per day
   - Use "Add All Days" for quick setup

2. **Managing Time Slots:**
   - Edit existing slots by modifying the form fields
   - Remove slots using the "Remove" button
   - Use "Clear All" to remove all slots at once
   - Time slots are automatically validated for conflicts

### For Students

1. **Booking Sessions:**
   - Search for tutors on the Find Tutors page
   - Click "Book" on a tutor
   - Select a date from the calendar
   - Choose from available time slots displayed
   - Complete the booking form
   - Submit the request

2. **Understanding Time Slots:**
   - Green slots are available for booking
   - Red slots are unavailable (with conflict reasons)
   - Hover over slots to see additional details
   - Slot names and notes help identify the right time

## Technical Details

### Database Queries

**Getting tutor schedule:**
```sql
SELECT day_of_week, start_time, end_time, slot_name, notes, slot_status
FROM tutor_schedule 
WHERE tutor_id = ? AND slot_status = 'active'
ORDER BY day_of_week, start_time
```

**Checking availability:**
```sql
SELECT COUNT(*) as count
FROM tutor_schedule 
WHERE tutor_id = ? 
AND day_of_week = ?
AND start_time <= ? 
AND end_time >= ?
AND slot_status = 'active'
```

### JavaScript Functions

**Key Functions:**
- `addTimeSlot(day)` - Adds a new time slot to a specific day
- `removeTimeSlot(button)` - Removes a time slot
- `loadTimeSlots()` - Loads available slots for selected date
- `selectTimeSlot(slot, element)` - Handles slot selection
- `displayTimeSlots(availability)` - Renders time slot cards

### API Response Format

```json
{
  "success": true,
  "tutor": {
    "id": 123,
    "name": "John Doe",
    "hourly_rate": "500.00"
  },
  "date": "2024-01-15",
  "availability": [
    {
      "start_time": "09:00:00",
      "end_time": "12:00:00",
      "slot_name": "Morning Session",
      "notes": "Focus on mathematics",
      "is_available": true,
      "conflicts": []
    }
  ]
}
```

## Benefits

### For Tutors
- **Flexible Scheduling**: Set multiple time slots per day
- **Better Organization**: Name and categorize time slots
- **Improved Efficiency**: Bulk operations for quick setup
- **Clear Overview**: Visual representation of weekly schedule

### For Students
- **Better Availability**: More booking options
- **Clear Information**: See exactly when tutors are available
- **Reduced Conflicts**: Real-time availability checking
- **Improved UX**: Visual slot selection interface

### For the Platform
- **Higher Utilization**: Better use of tutor time
- **Reduced Conflicts**: Smart conflict detection
- **Scalable Design**: Supports unlimited slots per day
- **Future-Ready**: Easy to add more features

## Troubleshooting

### Common Issues

1. **Time slots not showing:**
   - Check if database schema is updated
   - Verify tutor has active time slots
   - Check browser console for JavaScript errors

2. **Booking conflicts:**
   - Ensure time slot validation is working
   - Check for overlapping sessions
   - Verify slot status is 'active'

3. **API errors:**
   - Check file permissions
   - Verify database connection
   - Check error logs

### Debug Mode

Enable debug mode by adding to the top of PHP files:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Future Enhancements

### Planned Features
- **Recurring Schedules**: Set up repeating weekly patterns
- **Holiday Management**: Mark specific dates as unavailable
- **Time Zone Support**: Handle different time zones
- **Mobile App**: Native mobile interface
- **Analytics**: Usage statistics and optimization suggestions

### Integration Opportunities
- **Calendar Sync**: Google Calendar, Outlook integration
- **Notification System**: Real-time updates
- **Payment Integration**: Per-slot pricing
- **Video Conferencing**: Direct meeting links

## Support

For technical support or questions about the multiple time slots feature:
1. Check this documentation first
2. Run the test script to verify installation
3. Check browser console for JavaScript errors
4. Review server error logs
5. Contact the development team

---

**Version:** 1.0  
**Last Updated:** January 2024  
**Compatibility:** PHP 7.4+, MySQL 5.7+, Bootstrap 5.3
