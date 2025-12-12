<?php
require_once 'config/database.php';

// Set content type to HTML with UTF-8
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - CTU Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4e73df;
            --success-color: #1cc88a;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --dark-color: #5a5c69;
        }
        body {
            background-color: #f8f9fc;
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            padding: 2rem 0;
        }
        .setup-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 0.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            padding: 2rem;
        }
        .header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e3e6f0;
        }
        .header h1 {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .header p {
            color: var(--dark-color);
            margin-bottom: 0;
        }
        .status-card {
            background: #f8f9fc;
            border-left: 0.25rem solid #4e73df;
            margin-bottom: 1rem;
            border-radius: 0.35rem;
            padding: 1rem 1.5rem;
            transition: all 0.3s ease;
        }
        .status-card.success {
            border-left-color: var(--success-color);
            background-color: #f0f8f5;
        }
        .status-card.warning {
            border-left-color: var(--warning-color);
            background-color: #fffbf2;
        }
        .status-card.danger {
            border-left-color: var(--danger-color);
            background-color: #fdf4f4;
        }
        .status-icon {
            font-size: 1.5rem;
            margin-right: 1rem;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        .status-icon.success {
            background-color: var(--success-color);
        }
        .status-icon.warning {
            background-color: var(--warning-color);
        }
        .status-icon.danger {
            background-color: var(--danger-color);
        }
        .status-icon.info {
            background-color: var(--primary-color);
        }
        .status-text {
            display: flex;
            align-items: center;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        .status-details {
            padding-left: 4rem;
            color: #6c757d;
            font-size: 0.9rem;
        }
        .btn-finish {
            background-color: var(--success-color);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
            margin-top: 1.5rem;
            width: 100%;
            max-width: 300px;
        }
        .btn-finish:hover {
            background-color: #169b6b;
        }
        .progress {
            height: 0.5rem;
            margin: 1.5rem 0;
        }
        .hidden {
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="setup-container">
            <div class="header">
                <h1><i class="fas fa-database"></i> Database Setup</h1>
                <p>Setting up the required database tables for CTU Tutoring Portal</p>
            </div>
            
            <div class="progress">
                <div id="setupProgress" class="progress-bar bg-primary progress-bar-striped progress-bar-animated" 
                     role="progressbar" style="width: 0%"></div>
            </div>
            
            <div id="setupResults">
                <!-- Results will be shown here -->
            </div>
            
            <div class="text-center mt-4">
                <a href="admin/settings.php#academic" id="finishBtn" 
                   class="btn btn-success btn-finish hidden">
                    <i class="fas fa-check-circle me-2"></i> Go to Academic Management
                </a>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
        const steps = [
            { 
                id: 'categories', 
                name: 'Creating Categories Table',
                endpoint: 'setup_tables_ajax.php?step=categories'
            },
            { 
                id: 'programs', 
                name: 'Creating Programs Table',
                endpoint: 'setup_tables_ajax.php?step=programs'
            },
            { 
                id: 'subjects', 
                name: 'Creating Subjects Table',
                endpoint: 'setup_tables_ajax.php?step=subjects'
            },
            { 
                id: 'sample_data', 
                name: 'Adding Sample Data',
                endpoint: 'setup_tables_ajax.php?step=sample_data'
            }
        ];
        
        let currentStep = 0;
        const totalSteps = steps.length;
        
        function runNextStep() {
            if (currentStep >= totalSteps) {
                // All steps completed
                $('#finishBtn').removeClass('hidden');
                return;
            }
            
            const step = steps[currentStep];
            updateProgress((currentStep / totalSteps) * 100);
            
            // Show current step in UI
            addStatusMessage(step.name, 'info', 'Processing...');
            
            // Execute step via AJAX
            $.ajax({
                url: step.endpoint,
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        addStatusMessage(step.name, 'success', response.message);
                    } else {
                        addStatusMessage(step.name, 'danger', response.message || 'An error occurred');
                    }
                    currentStep++;
                    runNextStep();
                },
                error: function(xhr) {
                    const errorMsg = xhr.responseJSON?.message || 'Connection error';
                    addStatusMessage(step.name, 'danger', errorMsg);
                    currentStep++;
                    runNextStep();
                }
            });
        }
        
        function addStatusMessage(title, type, message) {
            const icon = {
                'success': 'check-circle',
                'warning': 'exclamation-triangle',
                'danger': 'times-circle',
                'info': 'info-circle'
            }[type] || 'info-circle';
            
            const statusCard = `
                <div class="status-card ${type}">
                    <div class="status-text">
                        <span class="status-icon ${type}">
                            <i class="fas fa-${icon}"></i>
                        </span>
                        ${title}
                    </div>
                    <div class="status-details">
                        ${message}
                    </div>
                </div>
            `;
            
            $('#setupResults').append(statusCard);
            $('html, body').animate({
                scrollTop: $(document).height()
            }, 500);
        }
        
        function updateProgress(percent) {
            $('#setupProgress').css('width', percent + '%').attr('aria-valuenow', percent);
        }
        
        // Start the setup process
        runNextStep();
    });
    </script>
</body>
</html>
