// CTU Tutoring Portal - Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initializeComponents();
});

function initializeComponents() {
    // Initialize tooltips
    initializeTooltips();
    
    // Initialize modals
    initializeModals();
    
    // Initialize forms
    initializeForms();
    
    // Initialize notifications
    initializeNotifications();
    
    // Initialize calendar
    initializeCalendar();
    
    // Initialize search
    initializeSearch();
}

// Tooltip initialization
function initializeTooltips() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

// Modal initialization
function initializeModals() {
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
}

// Form initialization and validation
function initializeForms() {
    // Real-time form validation
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Password strength indicator
    const passwordInputs = document.querySelectorAll('input[type="password"]');
    passwordInputs.forEach(input => {
        input.addEventListener('input', function() {
            const strength = calculatePasswordStrength(this.value);
            updatePasswordStrengthIndicator(this, strength);
        });
    });

    // Phone number formatting
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function() {
            formatPhoneNumber(this);
        });
    });
}

// Password strength calculation
function calculatePasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;
    
    return strength;
}

// Update password strength indicator
function updatePasswordStrengthIndicator(input, strength) {
    let indicator = input.parentNode.querySelector('.password-strength');
    if (!indicator) {
        indicator = document.createElement('div');
        indicator.className = 'password-strength mt-1';
        input.parentNode.appendChild(indicator);
    }
    
    const strengthLabels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
    const strengthColors = ['danger', 'danger', 'warning', 'info', 'success'];
    
    indicator.innerHTML = `
        <div class="progress" style="height: 4px;">
            <div class="progress-bar bg-${strengthColors[strength - 1] || 'secondary'}" 
                 style="width: ${(strength / 5) * 100}%"></div>
        </div>
        <small class="text-${strengthColors[strength - 1] || 'muted'}">
            ${strengthLabels[strength - 1] || 'Enter password'}
        </small>
    `;
}

// Format phone number
function formatPhoneNumber(input) {
    let value = input.value.replace(/\D/g, '');
    
    if (value.startsWith('63')) {
        value = '+' + value;
    } else if (value.startsWith('0')) {
        value = '+63' + value.substring(1);
    }
    
    input.value = value;
}

// Notification system
function initializeNotifications() {
    // Mark notification as read when clicked
    const notificationItems = document.querySelectorAll('.notification-item');
    notificationItems.forEach(item => {
        item.addEventListener('click', function(e) {
            // Ignore clicks on delete buttons
            if (e.target.closest('.delete-notification-btn')) {
                return;
            }
            const notificationId = this.dataset.notificationId;
            if (notificationId && !this.classList.contains('read')) {
                markNotificationAsRead(notificationId);
                this.classList.remove('unread');
                this.classList.add('read');
            }
        });
    });

    // Delete notification buttons
    const deleteButtons = document.querySelectorAll('.delete-notification-btn');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            event.preventDefault();
            event.stopPropagation();
            const notificationId = this.dataset.notificationId;
            if (notificationId) {
                deleteNotification(notificationId, this.closest('.notification-item'));
            }
        });
    });

    // Real-time notification updates
    if (typeof EventSource !== 'undefined') {
        const eventSource = new EventSource('api/notifications.php');
        eventSource.onmessage = function(event) {
            const notification = JSON.parse(event.data);
            showNotification(notification);
        };
    }
}

// Mark notification as read
function markNotificationAsRead(notificationId) {
    fetch('api/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ notification_id: notificationId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update unread count in navbar if it exists
            const badge = document.querySelector('.notification-dropdown .badge');
            if (badge && data.unread_count !== undefined) {
                if (data.unread_count > 0) {
                    badge.textContent = data.unread_count;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            }
        }
    })
    .catch(error => {
        console.error('Error marking notification as read:', error);
    });
}

// Delete notification
function deleteNotification(notificationId, notificationElement = null) {
    fetch('api/delete_notification.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ notification_id: notificationId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (notificationElement) {
                notificationElement.remove();
            }
            updateNotificationCount();
        } else {
            console.error('Failed to delete notification:', data.message);
        }
    })
    .catch(error => {
        console.error('Error deleting notification:', error);
    });
}

// Show notification toast
function showNotification(notification) {
    // Handle both direct notification objects and SSE data format
    let notifData = notification;
    if (notification.data) {
        notifData = notification.data;
    }
    
    // Skip heartbeat and other non-notification messages
    if (notification.type === 'heartbeat' || notification.type === 'connected' || notification.type === 'timeout') {
        return;
    }
    
    // Only show actual notifications
    if (notification.type !== 'notification' && !notifData.title) {
        return;
    }
    
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    
    // Map notification types to Bootstrap toast classes
    const typeMap = {
        'info': 'info',
        'success': 'success',
        'warning': 'warning',
        'danger': 'danger',
        'error': 'danger'
    };
    const toastType = typeMap[notifData.type] || 'info';
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${toastType} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                <strong>${notifData.title || 'Notification'}</strong><br>
                ${notifData.message || ''}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    const bsToast = new bootstrap.Toast(toast, {
        autohide: true,
        delay: 5000
    });
    bsToast.show();
    
    // Remove toast element after it's hidden
    toast.addEventListener('hidden.bs.toast', function() {
        toast.remove();
    });
    
    // Update notification count if notification is unread
    if (notifData.is_read === 0 || notifData.is_read === false) {
        updateNotificationCount();
    }
}

// Update notification count in navbar
function updateNotificationCount() {
    fetch('api/get_notification_count.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const badge = document.querySelector('.notification-dropdown .badge');
                if (badge) {
                    if (data.unread_count > 0) {
                        badge.textContent = data.unread_count;
                        badge.style.display = 'inline-block';
                    } else {
                        badge.style.display = 'none';
                    }
                }
            }
        })
        .catch(error => console.error('Error updating notification count:', error));
}

// Create toast container
function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container position-fixed top-0 end-0 p-3';
    container.style.zIndex = '9999';
    document.body.appendChild(container);
    return container;
}

// Calendar initialization
function initializeCalendar() {
    const calendarElement = document.getElementById('calendar');
    if (calendarElement) {
        // Initialize calendar with current month
        renderCalendar(new Date());
        
        // Add event listeners for navigation
        const prevBtn = document.getElementById('prev-month');
        const nextBtn = document.getElementById('next-month');
        
        if (prevBtn) {
            prevBtn.addEventListener('click', function() {
                const currentDate = new Date(calendarElement.dataset.currentDate);
                currentDate.setMonth(currentDate.getMonth() - 1);
                renderCalendar(currentDate);
            });
        }
        
        if (nextBtn) {
            nextBtn.addEventListener('click', function() {
                const currentDate = new Date(calendarElement.dataset.currentDate);
                currentDate.setMonth(currentDate.getMonth() + 1);
                renderCalendar(currentDate);
            });
        }
    }
}

// Render calendar
function renderCalendar(date) {
    const calendarElement = document.getElementById('calendar');
    if (!calendarElement) return;
    
    const year = date.getFullYear();
    const month = date.getMonth();
    
    // Update calendar title
    const monthNames = ['January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'];
    const titleElement = document.getElementById('calendar-title');
    if (titleElement) {
        titleElement.textContent = `${monthNames[month]} ${year}`;
    }
    
    // Store current date
    calendarElement.dataset.currentDate = date.toISOString();
    
    // Generate calendar grid
    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const startDate = new Date(firstDay);
    startDate.setDate(startDate.getDate() - firstDay.getDay());
    
    let calendarHTML = '<div class="row">';
    
    // Day headers
    const dayHeaders = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    dayHeaders.forEach(day => {
        calendarHTML += `<div class="col text-center fw-bold text-muted py-2">${day}</div>`;
    });
    calendarHTML += '</div>';
    
    // Calendar days
    const currentDate = new Date();
    for (let week = 0; week < 6; week++) {
        calendarHTML += '<div class="row">';
        for (let day = 0; day < 7; day++) {
            const cellDate = new Date(startDate);
            cellDate.setDate(startDate.getDate() + (week * 7) + day);
            
            const isCurrentMonth = cellDate.getMonth() === month;
            const isToday = cellDate.toDateString() === currentDate.toDateString();
            
            let cellClass = 'col calendar-day';
            if (!isCurrentMonth) cellClass += ' text-muted';
            if (isToday) cellClass += ' today';
            
            calendarHTML += `
                <div class="${cellClass}" data-date="${cellDate.toISOString().split('T')[0]}">
                    <div class="fw-bold">${cellDate.getDate()}</div>
                    <div class="sessions-list"></div>
                </div>
            `;
        }
        calendarHTML += '</div>';
    }
    
    calendarElement.innerHTML = calendarHTML;
    
    // Load sessions for the month
    loadSessionsForMonth(year, month + 1);
}

// Load sessions for a specific month
function loadSessionsForMonth(year, month) {
    fetch(`api/sessions.php?year=${year}&month=${month}`)
        .then(response => response.json())
        .then(sessions => {
            sessions.forEach(session => {
                const dayElement = document.querySelector(`[data-date="${session.date}"]`);
                if (dayElement) {
                    const sessionsList = dayElement.querySelector('.sessions-list');
                    const sessionElement = document.createElement('div');
                    sessionElement.className = `session-indicator bg-${getSessionStatusColor(session.status)}`;
                    sessionElement.textContent = session.title;
                    sessionsList.appendChild(sessionElement);
                }
            });
        })
        .catch(error => console.error('Error loading sessions:', error));
}

// Get session status color
function getSessionStatusColor(status) {
    const colors = {
        'pending': 'warning',
        'confirmed': 'info',
        'in_progress': 'primary',
        'completed': 'success',
        'cancelled': 'danger',
        'no_show': 'secondary'
    };
    return colors[status] || 'secondary';
}

// Search functionality
function initializeSearch() {
    const searchInput = document.getElementById('tutor-search');
    const filtersForm = document.getElementById('search-filters');
    
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                performSearch();
            }, 300);
        });
    }
    
    if (filtersForm) {
        filtersForm.addEventListener('change', function() {
            performSearch();
        });
    }
}

// Perform search
function performSearch() {
    const searchInput = document.getElementById('tutor-search');
    const subjectFilter = document.getElementById('subject-filter');
    const ratingFilter = document.getElementById('rating-filter');
    const availabilityFilter = document.getElementById('availability-filter');
    
    const searchParams = new URLSearchParams();
    
    if (searchInput && searchInput.value) {
        searchParams.append('search', searchInput.value);
    }
    if (subjectFilter && subjectFilter.value) {
        searchParams.append('subject', subjectFilter.value);
    }
    if (ratingFilter && ratingFilter.value) {
        searchParams.append('rating', ratingFilter.value);
    }
    if (availabilityFilter && availabilityFilter.checked) {
        searchParams.append('available', '1');
    }
    
    fetch(`api/search_tutors.php?${searchParams.toString()}`)
        .then(response => response.json())
        .then(tutors => {
            displaySearchResults(tutors);
        })
        .catch(error => console.error('Error searching tutors:', error));
}

// Display search results
function displaySearchResults(tutors) {
    const resultsContainer = document.getElementById('search-results');
    if (!resultsContainer) return;
    
    if (tutors.length === 0) {
        resultsContainer.innerHTML = `
            <div class="text-center py-5">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No tutors found</h5>
                <p class="text-muted">Try adjusting your search criteria</p>
            </div>
        `;
        return;
    }
    
    let resultsHTML = '<div class="row">';
    tutors.forEach(tutor => {
        resultsHTML += `
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="tutor-card card h-100">
                    <div class="card-img-top d-flex align-items-center justify-content-center">
                        <i class="fas fa-user-circle fa-4x"></i>
                    </div>
                    <div class="card-body">
                        <h5 class="card-title">${tutor.first_name} ${tutor.last_name}</h5>
                        <div class="tutor-rating mb-2">
                            ${generateStarRating(tutor.avg_rating || 0)}
                            <span class="ms-1">(${tutor.total_sessions || 0} sessions)</span>
                        </div>
                        <p class="card-text text-muted small">${tutor.bio || 'No bio available'}</p>
                        <div class="tutor-subjects mb-3">
                            ${tutor.subjects ? tutor.subjects.map(subject => 
                                `<span class="subject-tag">${subject}</span>`
                            ).join('') : ''}
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-primary fw-bold">₱${tutor.hourly_rate || 0}/hour</span>
                            <button class="btn btn-primary btn-sm" onclick="bookSession(${tutor.id})">
                                Book Session
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    resultsHTML += '</div>';
    
    resultsContainer.innerHTML = resultsHTML;
}

// Generate star rating HTML
function generateStarRating(rating) {
    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 >= 0.5;
    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    
    let starsHTML = '';
    
    // Full stars
    for (let i = 0; i < fullStars; i++) {
        starsHTML += '<i class="fas fa-star"></i>';
    }
    
    // Half star
    if (hasHalfStar) {
        starsHTML += '<i class="fas fa-star-half-alt"></i>';
    }
    
    // Empty stars
    for (let i = 0; i < emptyStars; i++) {
        starsHTML += '<i class="far fa-star"></i>';
    }
    
    return starsHTML;
}

// Book session function
function bookSession(tutorId) {
    // This would open a booking modal or redirect to booking page
    const bookingModal = new bootstrap.Modal(document.getElementById('bookingModal'));
    document.getElementById('booking-tutor-id').value = tutorId;
    bookingModal.show();
}

// Utility functions
function showAlert(message, type = 'info') {
    const alertContainer = document.getElementById('alert-container') || createAlertContainer();
    
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    alertContainer.appendChild(alert);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    }, 5000);
}

function createAlertContainer() {
    const container = document.createElement('div');
    container.id = 'alert-container';
    container.className = 'position-fixed top-0 start-50 translate-middle-x p-3';
    container.style.zIndex = '9999';
    document.body.appendChild(container);
    return container;
}

// AJAX helper function
function makeRequest(url, options = {}) {
    const defaultOptions = {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    const finalOptions = { ...defaultOptions, ...options };
    
    return fetch(url, finalOptions)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        });
}

// Format date for display
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

// Format time for display
function formatTime(timeString) {
    const time = new Date(`2000-01-01T${timeString}`);
    return time.toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
    });
}

// Debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Enhanced UI interactions
function initializeEnhancedUI() {
    // Smooth scrolling is handled in index.php to avoid conflicts

    // Add loading states to buttons (only for AJAX forms, not regular forms)
    document.querySelectorAll('button[type="submit"][data-ajax="true"]').forEach(button => {
        button.addEventListener('click', function(e) {
            if (this.form && this.form.checkValidity()) {
                this.classList.add('loading');
                this.disabled = true;
                const originalText = this.innerHTML;
                this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
                
                // Re-enable after 3 seconds (adjust based on your needs)
                setTimeout(() => {
                    this.classList.remove('loading');
                    this.disabled = false;
                    this.innerHTML = originalText;
                }, 3000);
            }
        });
    });

    // Enhanced table interactions
    document.querySelectorAll('.table-hover tbody tr').forEach(row => {
        row.addEventListener('click', function() {
            // Remove active class from other rows
            document.querySelectorAll('.table-hover tbody tr').forEach(r => r.classList.remove('table-active'));
            // Add active class to clicked row
            this.classList.add('table-active');
        });
    });

    // Auto-save form data
    document.querySelectorAll('form[data-autosave]').forEach(form => {
        const formId = form.dataset.autosave;
        const inputs = form.querySelectorAll('input, select, textarea');
        
        // Load saved data
        const savedData = localStorage.getItem(`form_${formId}`);
        if (savedData) {
            try {
                const data = JSON.parse(savedData);
                Object.keys(data).forEach(key => {
                    const input = form.querySelector(`[name="${key}"]`);
                    if (input) {
                        input.value = data[key];
                    }
                });
            } catch (e) {
                console.warn('Could not load saved form data:', e);
            }
        }
        
        // Save data on input change
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                const formData = new FormData(form);
                const data = {};
                for (let [key, value] of formData.entries()) {
                    data[key] = value;
                }
                localStorage.setItem(`form_${formId}`, JSON.stringify(data));
            });
        });
        
        // Clear saved data on successful submit
        form.addEventListener('submit', function() {
            localStorage.removeItem(`form_${formId}`);
        });
    });
}

// Enhanced search with filters
function initializeAdvancedSearch() {
    const searchForm = document.getElementById('advanced-search');
    if (!searchForm) return;
    
    const searchInput = searchForm.querySelector('input[name="search"]');
    const filters = searchForm.querySelectorAll('select, input[type="checkbox"]');
    
    // Debounced search
    const debouncedSearch = debounce(() => {
        performAdvancedSearch();
    }, 300);
    
    if (searchInput) {
        searchInput.addEventListener('input', debouncedSearch);
    }
    
    filters.forEach(filter => {
        filter.addEventListener('change', debouncedSearch);
    });
}

function performAdvancedSearch() {
    const searchForm = document.getElementById('advanced-search');
    if (!searchForm) return;
    
    const formData = new FormData(searchForm);
    const params = new URLSearchParams();
    
    for (let [key, value] of formData.entries()) {
        if (value) {
            params.append(key, value);
        }
    }
    
    // Show loading state
    const resultsContainer = document.getElementById('search-results');
    if (resultsContainer) {
        resultsContainer.innerHTML = `
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Searching...</span>
                </div>
                <p class="mt-2 text-muted">Searching...</p>
            </div>
        `;
    }
    
    fetch(`api/advanced_search.php?${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            displayAdvancedSearchResults(data);
        })
        .catch(error => {
            console.error('Search error:', error);
            if (resultsContainer) {
                resultsContainer.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        An error occurred while searching. Please try again.
                    </div>
                `;
            }
        });
}

function displayAdvancedSearchResults(data) {
    const resultsContainer = document.getElementById('search-results');
    if (!resultsContainer) return;
    
    if (data.results && data.results.length === 0) {
        resultsContainer.innerHTML = `
            <div class="text-center py-5">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No results found</h5>
                <p class="text-muted">Try adjusting your search criteria</p>
            </div>
        `;
        return;
    }
    
    // Display results based on type
    if (data.type === 'tutors') {
        displayTutorResults(data.results);
    } else if (data.type === 'sessions') {
        displaySessionResults(data.results);
    }
}

function displayTutorResults(tutors) {
    const resultsContainer = document.getElementById('search-results');
    if (!resultsContainer) return;
    
    let resultsHTML = '<div class="row">';
    tutors.forEach(tutor => {
        resultsHTML += `
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="tutor-card card h-100">
                    <div class="card-img-top d-flex align-items-center justify-content-center">
                        <i class="fas fa-user-circle fa-4x"></i>
                    </div>
                    <div class="card-body">
                        <h5 class="card-title">${tutor.first_name} ${tutor.last_name}</h5>
                        <div class="tutor-rating mb-2">
                            ${generateStarRating(tutor.avg_rating || 0)}
                            <span class="ms-1">(${tutor.total_sessions || 0} sessions)</span>
                        </div>
                        <p class="card-text text-muted small">${tutor.bio || 'No bio available'}</p>
                        <div class="tutor-subjects mb-3">
                            ${tutor.subjects ? tutor.subjects.map(subject => 
                                `<span class="subject-tag">${subject}</span>`
                            ).join('') : ''}
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-primary fw-bold">₱${tutor.hourly_rate || 0}/hour</span>
                            <button class="btn btn-primary btn-sm" onclick="bookSession(${tutor.id})">
                                Book Session
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    resultsHTML += '</div>';
    
    resultsContainer.innerHTML = resultsHTML;
}

function displaySessionResults(sessions) {
    const resultsContainer = document.getElementById('search-results');
    if (!resultsContainer) return;
    
    let resultsHTML = '<div class="table-responsive"><table class="table table-hover">';
    resultsHTML += `
        <thead>
            <tr>
                <th>Session</th>
                <th>Student</th>
                <th>Tutor</th>
                <th>Date & Time</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
    `;
    
    sessions.forEach(session => {
        resultsHTML += `
            <tr>
                <td>
                    <h6 class="mb-1">${session.title}</h6>
                    <small class="text-muted">${session.description || ''}</small>
                </td>
                <td>${session.student_name}</td>
                <td>${session.tutor_name}</td>
                <td>
                    <div>
                        <i class="fas fa-calendar me-1"></i>
                        ${formatDate(session.scheduled_date)}
                        <br>
                        <i class="fas fa-clock me-1"></i>
                        ${formatTime(session.start_time)} - ${formatTime(session.end_time)}
                    </div>
                </td>
                <td>
                    <span class="badge badge-${session.status}">
                        ${session.status.charAt(0).toUpperCase() + session.status.slice(1)}
                    </span>
                </td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-primary" onclick="viewSession(${session.id})">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
    
    resultsHTML += '</tbody></table></div>';
    resultsContainer.innerHTML = resultsHTML;
}

// Enhanced data visualization
function initializeDataVisualization() {
    // Initialize any charts or graphs
    const chartElements = document.querySelectorAll('[data-chart]');
    chartElements.forEach(element => {
        const chartType = element.dataset.chart;
        const chartData = JSON.parse(element.dataset.data || '{}');
        
        switch (chartType) {
            case 'line':
                createLineChart(element, chartData);
                break;
            case 'bar':
                createBarChart(element, chartData);
                break;
            case 'pie':
                createPieChart(element, chartData);
                break;
        }
    });
}

function createLineChart(element, data) {
    // This would integrate with Chart.js or another charting library
    console.log('Creating line chart:', data);
}

function createBarChart(element, data) {
    // This would integrate with Chart.js or another charting library
    console.log('Creating bar chart:', data);
}

function createPieChart(element, data) {
    // This would integrate with Chart.js or another charting library
    console.log('Creating pie chart:', data);
}

// Enhanced form validation
function initializeFormValidation() {
    // Real-time validation for all forms
    document.querySelectorAll('form').forEach(form => {
        const inputs = form.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            // Add validation on blur
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            // Add validation on input for immediate feedback
            input.addEventListener('input', function() {
                if (this.classList.contains('is-invalid')) {
                    validateField(this);
                }
            });
        });
    });
}

function validateField(field) {
    const value = field.value.trim();
    const fieldType = field.type;
    const isRequired = field.hasAttribute('required');
    
    let isValid = true;
    let errorMessage = '';
    
    // Required field validation
    if (isRequired && !value) {
        isValid = false;
        errorMessage = 'This field is required.';
    }
    
    // Email validation
    if (fieldType === 'email' && value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            isValid = false;
            errorMessage = 'Please enter a valid email address.';
        }
    }
    
    // Phone validation
    if (fieldType === 'tel' && value) {
        const phoneRegex = /^[\+]?[0-9\s\-\(\)]{10,}$/;
        if (!phoneRegex.test(value)) {
            isValid = false;
            errorMessage = 'Please enter a valid phone number.';
        }
    }
    
    // Password validation
    if (fieldType === 'password' && value) {
        if (value.length < 8) {
            isValid = false;
            errorMessage = 'Password must be at least 8 characters long.';
        }
    }
    
    // Update field appearance
    if (isValid) {
        field.classList.remove('is-invalid');
        field.classList.add('is-valid');
        removeFieldError(field);
    } else {
        field.classList.remove('is-valid');
        field.classList.add('is-invalid');
        showFieldError(field, errorMessage);
    }
    
    return isValid;
}

function showFieldError(field, message) {
    removeFieldError(field);
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'invalid-feedback';
    errorDiv.textContent = message;
    
    field.parentNode.appendChild(errorDiv);
}

function removeFieldError(field) {
    const existingError = field.parentNode.querySelector('.invalid-feedback');
    if (existingError) {
        existingError.remove();
    }
}

// Enhanced accessibility
function initializeAccessibility() {
    // Add keyboard navigation for custom components
    document.querySelectorAll('[role="button"]').forEach(button => {
        button.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.click();
            }
        });
    });
    
    // Add ARIA labels to interactive elements
    document.querySelectorAll('.btn').forEach(btn => {
        if (!btn.getAttribute('aria-label') && !btn.textContent.trim()) {
            btn.setAttribute('aria-label', 'Button');
        }
    });
    
    // Enhance focus management
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Tab') {
            document.body.classList.add('keyboard-navigation');
        }
    });
    
    document.addEventListener('mousedown', function() {
        document.body.classList.remove('keyboard-navigation');
    });
}

// Initialize enhanced components
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initializeComponents();
    initializeEnhancedUI();
    initializeAdvancedSearch();
    initializeDataVisualization();
    initializeFormValidation();
    initializeAccessibility();
});

// Export functions for global use
window.showAlert = showAlert;
window.bookSession = bookSession;
window.formatDate = formatDate;
window.formatTime = formatTime;
window.validateField = validateField;
window.performAdvancedSearch = performAdvancedSearch;
