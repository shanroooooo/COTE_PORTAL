<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a tutor
if (!isLoggedIn() || !hasRole('tutor')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Get tutor profile
$tutor_profile = getUserProfile($user_id, 'tutor');
if (!$tutor_profile) {
    redirect('dashboard.php');
}

// Get current availability
$current_availability = [];
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("
        SELECT * FROM availability_slots 
        WHERE tutor_id = ? 
        ORDER BY day_of_week, start_time
    ");
    $stmt->execute([$user_id]);
    $current_availability = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Error fetching availability: " . $e->getMessage());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_slot') {
        $day_of_week = sanitizeInput($_POST['day_of_week']);
        $start_time = sanitizeInput($_POST['start_time']);
        $end_time = sanitizeInput($_POST['end_time']);
        $slot_name = sanitizeInput($_POST['slot_name']);
        $notes = sanitizeInput($_POST['notes']);
        
        try {
            $stmt = $conn->prepare("
                INSERT INTO availability_slots (tutor_id, day_of_week, start_time, end_time, slot_name, notes, slot_status, is_recurring) 
                VALUES (?, ?, ?, ?, ?, ?, 'active', 1)
            ");
            $stmt->execute([$user_id, $day_of_week, $start_time, $end_time, $slot_name, $notes]);
            
            $_SESSION['success_message'] = 'Availability slot added successfully!';
            header('Location: availability_manager.php');
            exit;
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Failed to add availability slot.';
        }
    }
    
    if ($action === 'update_slot') {
        $slot_id = (int)$_POST['slot_id'];
        $start_time = sanitizeInput($_POST['start_time']);
        $end_time = sanitizeInput($_POST['end_time']);
        $slot_name = sanitizeInput($_POST['slot_name']);
        $notes = sanitizeInput($_POST['notes']);
        $slot_status = sanitizeInput($_POST['slot_status']);
        
        try {
            $stmt = $conn->prepare("
                UPDATE availability_slots 
                SET start_time = ?, end_time = ?, slot_name = ?, notes = ?, slot_status = ?, updated_at = NOW()
                WHERE id = ? AND tutor_id = ?
            ");
            $stmt->execute([$start_time, $end_time, $slot_name, $notes, $slot_status, $slot_id, $user_id]);
            
            $_SESSION['success_message'] = 'Availability slot updated successfully!';
            header('Location: availability_manager.php');
            exit;
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Failed to update availability slot.';
        }
    }
    
    if ($action === 'delete_slot') {
        $slot_id = (int)$_POST['slot_id'];
        
        try {
            $stmt = $conn->prepare("DELETE FROM availability_slots WHERE id = ? AND tutor_id = ?");
            $stmt->execute([$slot_id, $user_id]);
            
            $_SESSION['success_message'] = 'Availability slot deleted successfully!';
            header('Location: availability_manager.php');
            exit;
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Failed to delete availability slot.';
        }
    }
    
    if ($action === 'toggle_availability') {
        $is_available = (int)$_POST['is_available'];
        
        try {
            $stmt = $conn->prepare("UPDATE tutor_profiles SET is_available = ? WHERE user_id = ?");
            $stmt->execute([$is_available, $user_id]);
            
            $_SESSION['success_message'] = $is_available ? 'You are now available for bookings!' : 'You are now unavailable for bookings.';
            header('Location: availability_manager.php');
            exit;
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Failed to update availability status.';
        }
    }
}

// Get unread notification count
$unread_count = getUnreadNotificationCount($user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Availability Manager - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .availability-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        
        .availability-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .slot-item {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 10px;
            margin: 5px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .slot-item.active {
            background: #d4edda;
            border-color: #c3e6cb;
        }
        
        .slot-item.inactive {
            background: #f8d7da;
            border-color: #f5c6cb;
        }
        
        .time-display {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            color: #495057;
        }
        
        .status-badge {
            font-size: 0.8rem;
            padding: 4px 8px;
            border-radius: 12px;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .quick-actions {
            background: #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .availability-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: #28a745;
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-graduation-cap me-2"></i>CoTE Tutoring Portal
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
                        <a class="nav-link active" href="availability_manager.php">
                            <i class="fas fa-calendar-alt me-1"></i>Availability
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="sessions.php">
                            <i class="fas fa-video me-1"></i>Sessions
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle position-relative" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread_count > 0): ?>
                                <span class="badge bg-danger position-absolute top-0 start-100 translate-middle"><?php echo $unread_count; ?></span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="../notifications.php">View all notifications</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($tutor_profile['first_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                            <li><a class="dropdown-item" href="../logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Page Header -->
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="fas fa-calendar-alt me-2"></i>Availability Manager</h2>
                <p class="text-muted">Manage your availability schedule and booking preferences</p>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $_SESSION['error_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="availability-toggle">
                        <label class="form-label mb-0 me-3">Overall Availability:</label>
                        <label class="toggle-switch">
                            <input type="checkbox" id="availabilityToggle" <?php echo $tutor_profile['is_available'] ? 'checked' : ''; ?>>
                            <span class="slider"></span>
                        </label>
                        <span id="availabilityStatus" class="ms-2 fw-bold">
                            <?php echo $tutor_profile['is_available'] ? 'Available' : 'Unavailable'; ?>
                        </span>
                    </div>
                </div>
                <div class="col-md-6 text-md-end">
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSlotModal">
                        <i class="fas fa-plus me-1"></i>Add Time Slot
                    </button>
                </div>
            </div>
        </div>

        <!-- Weekly Schedule -->
        <div class="row">
            <div class="col-12">
                <h4>Weekly Schedule</h4>
                <p class="text-muted">Your current availability for each day of the week</p>
            </div>
        </div>

        <div class="row" id="weeklySchedule">
            <?php
            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            foreach ($days as $day):
                $daySlots = array_filter($current_availability, function($slot) use ($day) {
                    return $slot['day_of_week'] === $day;
                });
            ?>
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="availability-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0"><?php echo $day; ?></h5>
                            <button class="btn btn-sm btn-outline-primary" onclick="addSlotForDay('<?php echo $day; ?>')">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        
                        <?php if (empty($daySlots)): ?>
                            <div class="text-muted text-center py-3">
                                <i class="fas fa-calendar-times fa-2x mb-2"></i>
                                <p class="mb-0">No availability set</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($daySlots as $slot): ?>
                                <div class="slot-item <?php echo $slot['slot_status'] === 'active' ? 'active' : 'inactive'; ?>">
                                    <div>
                                        <div class="time-display">
                                            <?php echo date('g:i A', strtotime($slot['start_time'])); ?> - 
                                            <?php echo date('g:i A', strtotime($slot['end_time'])); ?>
                                        </div>
                                        <?php if ($slot['slot_name']): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($slot['slot_name']); ?></small>
                                        <?php endif; ?>
                                        <?php if ($slot['notes']): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($slot['notes']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="status-badge status-<?php echo $slot['slot_status'] === 'active' ? 'active' : 'inactive'; ?>">
                                            <?php echo ucfirst($slot['slot_status']); ?>
                                        </span>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary" onclick="editSlot(<?php echo $slot['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-outline-danger" onclick="deleteSlot(<?php echo $slot['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Add Slot Modal -->
    <div class="modal fade" id="addSlotModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Availability Slot</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_slot">
                        
                        <div class="mb-3">
                            <label for="day_of_week" class="form-label">Day of Week *</label>
                            <select class="form-select" name="day_of_week" required>
                                <option value="">Select day...</option>
                                <option value="Monday">Monday</option>
                                <option value="Tuesday">Tuesday</option>
                                <option value="Wednesday">Wednesday</option>
                                <option value="Thursday">Thursday</option>
                                <option value="Friday">Friday</option>
                                <option value="Saturday">Saturday</option>
                                <option value="Sunday">Sunday</option>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <label for="start_time" class="form-label">Start Time *</label>
                                <input type="time" class="form-control" name="start_time" required>
                            </div>
                            <div class="col-md-6">
                                <label for="end_time" class="form-label">End Time *</label>
                                <input type="time" class="form-control" name="end_time" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="slot_name" class="form-label">Slot Name</label>
                            <input type="text" class="form-control" name="slot_name" placeholder="e.g., Morning Session, Afternoon Hours">
                        </div>
                        
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="2" placeholder="Any additional notes about this time slot"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Slot</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Slot Modal -->
    <div class="modal fade" id="editSlotModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Availability Slot</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editSlotForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_slot">
                        <input type="hidden" name="slot_id" id="edit_slot_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Day of Week</label>
                            <input type="text" class="form-control" id="edit_day_of_week" readonly>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <label for="edit_start_time" class="form-label">Start Time *</label>
                                <input type="time" class="form-control" name="start_time" id="edit_start_time" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_end_time" class="form-label">End Time *</label>
                                <input type="time" class="form-control" name="end_time" id="edit_end_time" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_slot_name" class="form-label">Slot Name</label>
                            <input type="text" class="form-control" name="slot_name" id="edit_slot_name">
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_notes" class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" id="edit_notes" rows="2"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_slot_status" class="form-label">Status</label>
                            <select class="form-select" name="slot_status" id="edit_slot_status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Slot</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle availability
        document.getElementById('availabilityToggle').addEventListener('change', function() {
            const isAvailable = this.checked ? 1 : 0;
            const statusText = document.getElementById('availabilityStatus');
            
            fetch('api/toggle_availability.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ is_available: isAvailable })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    statusText.textContent = isAvailable ? 'Available' : 'Unavailable';
                    statusText.className = isAvailable ? 'ms-2 fw-bold text-success' : 'ms-2 fw-bold text-danger';
                } else {
                    this.checked = !this.checked; // Revert on error
                    alert('Failed to update availability status');
                }
            })
            .catch(error => {
                this.checked = !this.checked; // Revert on error
                alert('Error updating availability status');
            });
        });
        
        // Add slot for specific day
        function addSlotForDay(day) {
            document.querySelector('select[name="day_of_week"]').value = day;
            new bootstrap.Modal(document.getElementById('addSlotModal')).show();
        }
        
        // Edit slot
        function editSlot(slotId) {
            // This would typically fetch slot data via AJAX
            // For now, we'll show the modal
            new bootstrap.Modal(document.getElementById('editSlotModal')).show();
        }
        
        // Delete slot
        function deleteSlot(slotId) {
            if (confirm('Are you sure you want to delete this availability slot?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_slot">
                    <input type="hidden" name="slot_id" value="${slotId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
