<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Get user profile for display
$user_profile = getUserProfile($user_id, $user_role);
$user_name = ($user_profile['first_name'] ?? '') . ' ' . ($user_profile['last_name'] ?? '');

// Get all notifications for the user (unlimited)
$notifications = getUserNotifications($user_id, null);

// Handle mark as read action
if (isset($_POST['action']) && $_POST['action'] === 'mark_read' && isset($_POST['notification_id'])) {
    $notification_id = (int)$_POST['notification_id'];
    markNotificationAsRead($notification_id, $user_id);
    header('Location: notifications.php');
    exit;
}

// Handle mark all as read action
if (isset($_POST['action']) && $_POST['action'] === 'mark_all_read') {
    $db = new Database();
    $conn = $db->getConnection();
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$user_id]);
    header('Location: notifications.php');
    exit;
}

// Handle delete all notifications action
if (isset($_POST['action']) && $_POST['action'] === 'delete_all_notifications') {
    $db = new Database();
    $conn = $db->getConnection();
    $stmt = $conn->prepare("DELETE FROM notifications WHERE user_id = ?");
    if ($stmt->execute([$user_id])) {
        $_SESSION['success_message'] = 'All notifications deleted successfully.';
    } else {
        $_SESSION['error_message'] = 'Failed to delete notifications.';
    }
    header('Location: notifications.php');
    exit;
}

// Handle delete notification action
if (isset($_POST['action']) && $_POST['action'] === 'delete_notification' && isset($_POST['notification_id'])) {
    $notification_id = (int)$_POST['notification_id'];
    if (deleteNotification($notification_id, $user_id)) {
        $_SESSION['success_message'] = 'Notification deleted successfully.';
    } else {
        $_SESSION['error_message'] = 'Failed to delete notification.';
    }
    header('Location: notifications.php');
    exit;
}

// Get unread count for navbar
$unread_count = getUnreadNotificationCount($user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - CTU Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-graduation-cap me-2"></i>
                CTU Tutoring Portal
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle position-relative" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread_count > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?php echo $unread_count; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end notification-dropdown" style="width: 300px; padding: 0;">
                            <li><h6 class="dropdown-header">Notifications</h6></li>
                            <li>
                                <div class="notification-dropdown-container">
                                    <?php if (empty($notifications)): ?>
                                        <div class="px-3 py-2 text-muted text-center">No notifications</div>
                                    <?php else: ?>
                                        <?php foreach ($notifications as $notification): ?>
                                            <div class="dropdown-item notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>" 
                                                 data-notification-id="<?php echo $notification['id']; ?>">
                                                <div class="d-flex align-items-start">
                                                    <div class="flex-shrink-0">
                                                        <i class="fas fa-<?php echo $notification['type'] === 'session' ? 'calendar' : 'info-circle'; ?> text-primary"></i>
                                                    </div>
                                                    <div class="flex-grow-1 ms-2 me-2">
                                                        <div class="fw-bold"><?php echo htmlspecialchars($notification['title']); ?></div>
                                                        <div class="text-muted small"><?php echo htmlspecialchars($notification['message']); ?></div>
                                                        <div class="text-muted small"><?php echo timeAgo($notification['created_at']); ?></div>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-link text-danger delete-notification-btn" 
                                                            data-notification-id="<?php echo $notification['id']; ?>" title="Delete notification">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider" style="margin: 0;"></li>
                            <li><a class="dropdown-item text-center" href="notifications.php">View all notifications</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i>
                            <?php echo htmlspecialchars(trim($user_name) ?: 'User'); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo $user_role; ?>/profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="<?php echo $user_role; ?>/settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_SESSION['success_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($_SESSION['error_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="d-flex align-items-center">
                        <a href="<?php echo $user_role; ?>/dashboard.php" class="btn btn-outline-secondary btn-sm me-3" title="Back to Dashboard">
                            <i class="fas fa-arrow-left me-1"></i> Back
                        </a>
                        <h2 class="mb-0"><i class="fas fa-bell me-2"></i>Notifications</h2>
                    </div>
                    <?php if (!empty($notifications)): ?>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="markAllAsRead()">
                                <i class="fas fa-check-double me-1"></i> Mark All as Read
                            </button>
                            
                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteAllNotifications()">
                                <i class="fas fa-trash-alt me-1"></i> Delete All
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (empty($notifications)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No notifications yet</h4>
                        <p class="text-muted">You'll see important updates and alerts here when they arrive.</p>
                        <a href="<?php echo $user_role; ?>/dashboard.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body p-0" style="position: relative;">
                                    <div class="notification-list-container" id="notificationScrollContainer">
                                        <?php foreach ($notifications as $notification): ?>
                                            <div class="notification-item border-bottom <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>" 
                                                 data-notification-id="<?php echo $notification['id']; ?>">
                                                <div class="p-3">
                                                    <div class="d-flex">
                                                        <div class="flex-shrink-0 me-3">
                                                            <div class="notification-icon">
                                                                <i class="fas fa-<?php echo $notification['type'] === 'session' ? 'calendar' : 'info-circle'; ?> text-primary fa-lg"></i>
                                                            </div>
                                                        </div>
                                                        <div class="flex-grow-1">
                                                            <div class="d-flex justify-content-between align-items-start">
                                                                <div>
                                                                    <h6 class="mb-1 <?php echo $notification['is_read'] ? '' : 'fw-bold'; ?>">
                                                                        <?php echo htmlspecialchars($notification['title']); ?>
                                                                    </h6>
                                                                    <p class="mb-1 text-muted">
                                                                        <?php echo htmlspecialchars($notification['message']); ?>
                                                                    </p>
                                                                    <small class="text-muted">
                                                                        <i class="fas fa-clock me-1"></i>
                                                                        <?php echo timeAgo($notification['created_at']); ?>
                                                                    </small>
                                                                </div>
                                                                <div class="dropdown">
                                                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown">
                                                                        <i class="fas fa-ellipsis-v"></i>
                                                                    </button>
                                                                    <ul class="dropdown-menu">
                                                                        <?php if (!$notification['is_read']): ?>
                                                                            <li>
                                                                                <form method="POST" class="d-inline">
                                                                                    <input type="hidden" name="action" value="mark_read">
                                                                                    <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                                                    <button type="submit" class="dropdown-item">
                                                                                        <i class="fas fa-check me-2"></i>Mark as Read
                                                                                    </button>
                                                                                </form>
                                                                            </li>
                                                                        <?php endif; ?>
                                                                        <li>
                                                                            <a href="#" class="dropdown-item text-danger" 
                                                                               onclick="event.preventDefault(); deleteNotification(this, <?php echo $notification['id']; ?>);">
                                                                                <i class="fas fa-trash me-2"></i>Delete
                                                                            </a>
                                                                        </li>
                                                                    </ul>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Handle mark all as read
        function markAllAsRead() {
            Swal.fire({
                title: 'Mark all as read?',
                text: 'This will mark all notifications as read.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, mark all as read'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'mark_all_read');
                    
                    fetch('notifications.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        if (response.redirected) {
                            window.location.href = response.url;
                        } else {
                            // Update UI
                            document.querySelectorAll('.notification-item.unread').forEach(item => {
                                item.classList.remove('unread');
                                item.classList.add('read');
                            });
                            Swal.fire('Success', 'All notifications marked as read', 'success');
                        }
                    })
                    .catch(error => {
                        console.error('Error marking all as read:', error);
                        Swal.fire('Error', 'Failed to mark all as read. Please try again.', 'error');
                    });
                }
            });
        }

        // Handle delete all notifications
        function deleteAllNotifications() {
            Swal.fire({
                title: 'Delete all notifications?',
                text: 'This action cannot be undone!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete all!',
                dangerMode: true
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'delete_all_notifications');
                    
                    fetch('notifications.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        if (response.redirected) {
                            window.location.href = response.url;
                        } else {
                            // Update UI
                            document.querySelectorAll('.notification-item').forEach(item => {
                                item.style.opacity = '0';
                                setTimeout(() => item.remove(), 300);
                            });
                            Swal.fire('Deleted!', 'All notifications have been deleted.', 'success');
                        }
                    })
                    .catch(error => {
                        console.error('Error deleting all notifications:', error);
                        Swal.fire('Error', 'Failed to delete all notifications. Please try again.', 'error');
                    });
                }
            });
        }

        // Handle mark as read action
        function markAsRead(button, notificationId) {
            const notificationItem = button.closest('.notification-item');
            const formData = new FormData();
            formData.append('action', 'mark_read');
            formData.append('notification_id', notificationId);

            fetch('notifications.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.redirected) {
                    window.location.href = response.url;
                } else {
                    // Update UI immediately
                    notificationItem.classList.remove('unread');
                    notificationItem.classList.add('read');
                    button.disabled = true;
                    button.innerHTML = '<i class="fas fa-check"></i> Read';
                }
            })
            .catch(error => {
                console.error('Error marking as read:', error);
                Swal.fire('Error', 'Failed to mark as read. Please try again.', 'error');
                button.disabled = false;
            });
        }

        // Handle delete notification
        function deleteNotification(button, notificationId) {
            Swal.fire({
                title: 'Are you sure?',
                text: 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    const notificationItem = button.closest('.notification-item');
                    const formData = new FormData();
                    formData.append('action', 'delete_notification');
                    formData.append('notification_id', notificationId);

                    fetch('notifications.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        if (response.redirected) {
                            window.location.href = response.url;
                        } else {
                            // Remove the notification item from UI
                            notificationItem.style.opacity = '0';
                            setTimeout(() => {
                                notificationItem.remove();
                                // Show success message
                                Swal.fire('Deleted!', 'The notification has been deleted.', 'success');
                            }, 300);
                        }
                    })
                    .catch(error => {
                        console.error('Error deleting notification:', error);
                        Swal.fire('Error', 'Failed to delete notification. Please try again.', 'error');
                    });
                }
            });
        }

        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
</body>
</html>
