<?php
// Redirect to enhanced availability management
header('Location: availability_enhanced.php');
exit;

$user_id = $_SESSION['user_id'];
$user_profile = getUserProfile($user_id, 'tutor');

// Handle availability updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_availability') {
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            $stmt = $conn->prepare("UPDATE tutor_profiles SET is_available = ? WHERE user_id = ?");
            $stmt->execute([$is_available, $user_id]);
            
            $success = $is_available ? 'You are now available for sessions' : 'You are now unavailable for sessions';
            
        } catch (Exception $e) {
            $error = 'Failed to update availability. Please try again.';
        }
    }
    
    if ($action === 'update_schedule') {
        $schedule_data = $_POST['schedule'] ?? [];
        
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            // Clear existing schedule
            $stmt = $conn->prepare("DELETE FROM tutor_schedule WHERE tutor_id = ?");
            $stmt->execute([$user_id]);
            
            // Insert new schedule with multiple slots per day
            foreach ($schedule_data as $day => $slots) {
                if (is_array($slots)) {
                    foreach ($slots as $slot) {
                        if (!empty($slot['start_time']) && !empty($slot['end_time'])) {
                            // Validate time slot
                            if ($slot['start_time'] < $slot['end_time']) {
                                $stmt = $conn->prepare("
                                    INSERT INTO tutor_schedule (tutor_id, day_of_week, start_time, end_time, slot_name, notes, slot_status) 
                                    VALUES (?, ?, ?, ?, ?, ?, 'active')
                                ");
                                $stmt->execute([
                                    $user_id, 
                                    $day, 
                                    $slot['start_time'], 
                                    $slot['end_time'],
                                    $slot['slot_name'] ?? null,
                                    $slot['notes'] ?? null
                                ]);
                            }
                        }
                    }
                }
            }
            
            $success = 'Schedule updated successfully';
            
        } catch (Exception $e) {
            $error = 'Failed to update schedule. Please try again.';
        }
    }
}

// Get current schedule using the new function
try {
    $schedule_by_day = getTutorSchedule($user_id);
    $schedule = [];
    foreach ($schedule_by_day as $day => $slots) {
        foreach ($slots as $slot) {
            $schedule[] = $slot;
        }
    }
} catch (Exception $e) {
    $error = 'Unable to load schedule data.';
    $schedule_by_day = [];
    $schedule = [];
}

$days = [
    1 => 'Monday',
    2 => 'Tuesday', 
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Availability - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php">
                <i class="fas fa-graduation-cap me-2"></i>
                CoTE Tutoring Portal
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="session_requests.php">
                            <i class="fas fa-inbox me-1"></i>Session Requests
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my_sessions.php">
                            <i class="fas fa-calendar-alt me-1"></i>My Sessions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="earnings.php">
                            <i class="fas fa-dollar-sign me-1"></i>Earnings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="availability.php">
                            <i class="fas fa-clock me-1"></i>Availability
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($user_profile['first_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="bg-primary text-white rounded-3 p-4">
                    <h2 class="mb-2">
                        <i class="fas fa-clock me-2"></i>Availability Management
                    </h2>
                    <p class="mb-0 opacity-75">Set your availability and schedule for tutoring sessions</p>
                </div>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Current Status -->
            <div class="col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-power-off me-2"></i>Current Status
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <div class="display-4 mb-3">
                                <i class="fas fa-circle text-<?php echo $user_profile['is_available'] ? 'success' : 'danger'; ?>"></i>
                            </div>
                            <h4 class="text-<?php echo $user_profile['is_available'] ? 'success' : 'danger'; ?>">
                                <?php echo $user_profile['is_available'] ? 'Available' : 'Unavailable'; ?>
                            </h4>
                            <p class="text-muted">
                                <?php echo $user_profile['is_available'] 
                                    ? 'You are currently accepting session requests' 
                                    : 'You are not accepting session requests'; ?>
                            </p>
                        </div>
                        
                        <form method="POST">
                            <input type="hidden" name="action" value="update_availability">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="is_available" name="is_available" 
                                       <?php echo $user_profile['is_available'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_available">
                                    <strong>Available for sessions</strong>
                                </label>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-save me-1"></i>Update Status
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Weekly Schedule -->
            <div class="col-lg-8 mb-4">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-week me-2"></i>Weekly Schedule
                        </h5>
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="addAllDays()">
                                <i class="fas fa-plus me-1"></i>Add All Days
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearAllSlots()">
                                <i class="fas fa-trash me-1"></i>Clear All
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="scheduleForm">
                            <input type="hidden" name="action" value="update_schedule">
                            
                            <div class="row">
                                <?php foreach ($days as $day_num => $day_name): ?>
                                    <div class="col-md-6 mb-4">
                                        <div class="card day-schedule" data-day="<?php echo $day_num; ?>">
                                            <div class="card-header d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0"><?php echo $day_name; ?></h6>
                                                <button type="button" class="btn btn-outline-success btn-sm add-slot-btn" onclick="addTimeSlot(<?php echo $day_num; ?>)">
                                                    <i class="fas fa-plus me-1"></i>Add Slot
                                                </button>
                                            </div>
                                            <div class="card-body">
                                                <div class="time-slots" id="slots-<?php echo $day_num; ?>">
                                                    <?php if (isset($schedule_by_day[$day_num]) && !empty($schedule_by_day[$day_num])): ?>
                                                        <?php foreach ($schedule_by_day[$day_num] as $index => $slot): ?>
                                                            <div class="time-slot-card mb-3 p-3 border rounded">
                                                                <div class="row g-2">
                                                                    <div class="col-4">
                                                                        <label class="form-label small">Start Time</label>
                                                                        <input type="time" class="form-control form-control-sm" 
                                                                               name="schedule[<?php echo $day_num; ?>][<?php echo $index; ?>][start_time]"
                                                                               value="<?php echo $slot['start_time']; ?>" required>
                                                                    </div>
                                                                    <div class="col-4">
                                                                        <label class="form-label small">End Time</label>
                                                                        <input type="time" class="form-control form-control-sm" 
                                                                               name="schedule[<?php echo $day_num; ?>][<?php echo $index; ?>][end_time]"
                                                                               value="<?php echo $slot['end_time']; ?>" required>
                                                                    </div>
                                                                    <div class="col-4">
                                                                        <label class="form-label small">Slot Name</label>
                                                                        <input type="text" class="form-control form-control-sm" 
                                                                               name="schedule[<?php echo $day_num; ?>][<?php echo $index; ?>][slot_name]"
                                                                               value="<?php echo htmlspecialchars($slot['slot_name'] ?? ''); ?>"
                                                                               placeholder="e.g., Morning">
                                                                    </div>
                                                                    <div class="col-12">
                                                                        <label class="form-label small">Notes (Optional)</label>
                                                                        <input type="text" class="form-control form-control-sm" 
                                                                               name="schedule[<?php echo $day_num; ?>][<?php echo $index; ?>][notes]"
                                                                               value="<?php echo htmlspecialchars($slot['notes'] ?? ''); ?>"
                                                                               placeholder="e.g., Break time, Special focus">
                                                                    </div>
                                                                    <div class="col-12 text-end">
                                                                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeTimeSlot(this)">
                                                                            <i class="fas fa-trash me-1"></i>Remove
                                                                        </button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <div class="text-center text-muted py-3">
                                                            <i class="fas fa-clock me-1"></i>
                                                            No time slots set
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-save me-2"></i>Save Schedule
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Current Schedule Display -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-alt me-2"></i>Current Schedule
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($schedule)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h6 class="text-muted">No schedule set</h6>
                                <p class="text-muted">Set your weekly availability schedule above</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($days as $day_num => $day_name): ?>
                                    <div class="col-md-6 col-lg-4 mb-3">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0"><?php echo $day_name; ?></h6>
                                            </div>
                                            <div class="card-body">
                                                <?php if (isset($schedule_by_day[$day_num]) && !empty($schedule_by_day[$day_num])): ?>
                                                    <?php foreach ($schedule_by_day[$day_num] as $slot): ?>
                                                        <div class="time-slot-display mb-3 p-2 bg-light rounded">
                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                <span class="fw-bold">
                                                                    <i class="fas fa-clock me-1"></i>
                                                                    <?php echo formatTime($slot['start_time']); ?> - 
                                                                    <?php echo formatTime($slot['end_time']); ?>
                                                                </span>
                                                                <span class="badge bg-success">Available</span>
                                                            </div>
                                                            <?php if (!empty($slot['slot_name'])): ?>
                                                                <div class="text-primary small">
                                                                    <i class="fas fa-tag me-1"></i>
                                                                    <?php echo htmlspecialchars($slot['slot_name']); ?>
                                                                </div>
                                                            <?php endif; ?>
                                                            <?php if (!empty($slot['notes'])): ?>
                                                                <div class="text-muted small">
                                                                    <i class="fas fa-sticky-note me-1"></i>
                                                                    <?php echo htmlspecialchars($slot['notes']); ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <div class="text-center text-muted py-3">
                                                        <i class="fas fa-times-circle me-1"></i>
                                                        Not available
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tips -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="alert alert-info">
                    <h6><i class="fas fa-lightbulb me-2"></i>Tips for Setting Your Availability</h6>
                    <ul class="mb-0">
                        <li>Set realistic time slots when you're most productive and available</li>
                        <li>Consider your timezone and peak study hours for students</li>
                        <li>Leave some buffer time between sessions for breaks</li>
                        <li>Update your availability regularly to reflect your current schedule</li>
                        <li>Students can only book sessions during your available time slots</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        let slotCounters = {};
        
        // Initialize slot counters for each day
        document.addEventListener('DOMContentLoaded', function() {
            for (let day = 1; day <= 7; day++) {
                const slots = document.querySelectorAll(`#slots-${day} .time-slot-card`);
                slotCounters[day] = slots.length;
            }
        });
        
        // Add time slot to a specific day
        function addTimeSlot(day) {
            const container = document.getElementById(`slots-${day}`);
            const slotIndex = slotCounters[day] || 0;
            
            const slotHtml = `
                <div class="time-slot-card mb-3 p-3 border rounded">
                    <div class="row g-2">
                        <div class="col-4">
                            <label class="form-label small">Start Time</label>
                            <input type="time" class="form-control form-control-sm" 
                                   name="schedule[${day}][${slotIndex}][start_time]" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small">End Time</label>
                            <input type="time" class="form-control form-control-sm" 
                                   name="schedule[${day}][${slotIndex}][end_time]" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small">Slot Name</label>
                            <input type="text" class="form-control form-control-sm" 
                                   name="schedule[${day}][${slotIndex}][slot_name]"
                                   placeholder="e.g., Morning">
                        </div>
                        <div class="col-12">
                            <label class="form-label small">Notes (Optional)</label>
                            <input type="text" class="form-control form-control-sm" 
                                   name="schedule[${day}][${slotIndex}][notes]"
                                   placeholder="e.g., Break time, Special focus">
                        </div>
                        <div class="col-12 text-end">
                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeTimeSlot(this)">
                                <i class="fas fa-trash me-1"></i>Remove
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            // Remove "No time slots set" message if it exists
            const noSlotsMsg = container.querySelector('.text-center.text-muted');
            if (noSlotsMsg) {
                noSlotsMsg.remove();
            }
            
            container.insertAdjacentHTML('beforeend', slotHtml);
            slotCounters[day] = (slotCounters[day] || 0) + 1;
        }
        
        // Remove time slot
        function removeTimeSlot(button) {
            const slotCard = button.closest('.time-slot-card');
            const dayContainer = slotCard.closest('.day-schedule');
            const day = dayContainer.dataset.day;
            const slotsContainer = document.getElementById(`slots-${day}`);
            
            slotCard.remove();
            
            // If no slots left, show "No time slots set" message
            if (slotsContainer.children.length === 0) {
                slotsContainer.innerHTML = `
                    <div class="text-center text-muted py-3">
                        <i class="fas fa-clock me-1"></i>
                        No time slots set
                    </div>
                `;
            }
        }
        
        // Add time slots to all days
        function addAllDays() {
            for (let day = 1; day <= 7; day++) {
                addTimeSlot(day);
            }
        }
        
        // Clear all time slots
        function clearAllSlots() {
            if (confirm('Are you sure you want to clear all time slots?')) {
                for (let day = 1; day <= 7; day++) {
                    const container = document.getElementById(`slots-${day}`);
                    container.innerHTML = `
                        <div class="text-center text-muted py-3">
                            <i class="fas fa-clock me-1"></i>
                            No time slots set
                        </div>
                    `;
                    slotCounters[day] = 0;
                }
            }
        }
        
        // Form validation
        document.getElementById('scheduleForm').addEventListener('submit', function(e) {
            let hasValidSchedule = false;
            let hasErrors = false;
            
            // Check each day's time slots
            for (let day = 1; day <= 7; day++) {
                const slots = document.querySelectorAll(`#slots-${day} .time-slot-card`);
                
                slots.forEach((slot, index) => {
                    const startTime = slot.querySelector('input[name*="[start_time]"]').value;
                    const endTime = slot.querySelector('input[name*="[end_time]"]').value;
                    
                    if (startTime && endTime) {
                        if (startTime >= endTime) {
                            alert(`End time must be after start time for ${getDayName(day)} slot ${index + 1}.`);
                            e.preventDefault();
                            hasErrors = true;
                            return;
                        }
                        hasValidSchedule = true;
                    }
                });
            }
            
            if (!hasValidSchedule && !hasErrors) {
                if (!confirm('No schedule has been set. Are you sure you want to clear your availability?')) {
                    e.preventDefault();
                }
            }
        });
        
        // Helper function to get day name
        function getDayName(dayNum) {
            const days = {
                1: 'Monday',
                2: 'Tuesday',
                3: 'Wednesday',
                4: 'Thursday',
                5: 'Friday',
                6: 'Saturday',
                7: 'Sunday'
            };
            return days[dayNum] || 'Day';
        }
        
        // Auto-validate time slots as user types
        document.addEventListener('input', function(e) {
            if (e.target.type === 'time' && e.target.name.includes('start_time')) {
                const slotCard = e.target.closest('.time-slot-card');
                const endTimeInput = slotCard.querySelector('input[name*="[end_time]"]');
                const startTime = e.target.value;
                const endTime = endTimeInput.value;
                
                if (startTime && endTime && startTime >= endTime) {
                    e.target.classList.add('is-invalid');
                    endTimeInput.classList.add('is-invalid');
                } else {
                    e.target.classList.remove('is-invalid');
                    endTimeInput.classList.remove('is-invalid');
                }
            }
            
            if (e.target.type === 'time' && e.target.name.includes('end_time')) {
                const slotCard = e.target.closest('.time-slot-card');
                const startTimeInput = slotCard.querySelector('input[name*="[start_time]"]');
                const startTime = startTimeInput.value;
                const endTime = e.target.value;
                
                if (startTime && endTime && startTime >= endTime) {
                    e.target.classList.add('is-invalid');
                    startTimeInput.classList.add('is-invalid');
                } else {
                    e.target.classList.remove('is-invalid');
                    startTimeInput.classList.remove('is-invalid');
                }
            }
        });
    </script>
</body>
</html>

