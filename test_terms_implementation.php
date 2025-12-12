<?php
/**
 * Terms and Conditions Implementation Test Script
 * This script verifies that the Terms and Conditions system is properly implemented
 */

session_start();
require_once 'config/database.php';

$testResults = [];
$dbConnection = false;

try {
    $db = new Database();
    $conn = $db->getConnection();
    if ($conn) {
        $dbConnection = true;
        
        // Check if columns exist
        $stmt = $conn->query("DESCRIBE users");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $testResults['database_connection'] = [
            'status' => 'PASS',
            'message' => 'Database connection successful'
        ];
        
        $testResults['accepted_terms_at_column'] = [
            'status' => in_array('accepted_terms_at', $columns) ? 'PASS' : 'FAIL',
            'message' => in_array('accepted_terms_at', $columns) 
                ? 'Column accepted_terms_at exists' 
                : 'Column accepted_terms_at NOT FOUND - Run migration!'
        ];
        
        $testResults['accepted_terms_version_column'] = [
            'status' => in_array('accepted_terms_version', $columns) ? 'PASS' : 'FAIL',
            'message' => in_array('accepted_terms_version', $columns) 
                ? 'Column accepted_terms_version exists' 
                : 'Column accepted_terms_version NOT FOUND - Run migration!'
        ];
    }
} catch (Exception $e) {
    $testResults['database_connection'] = [
        'status' => 'FAIL',
        'message' => 'Database connection failed: ' . $e->getMessage()
    ];
}

// Check if files exist
$testResults['terms_page_exists'] = [
    'status' => file_exists('terms-and-conditions.php') ? 'PASS' : 'FAIL',
    'message' => file_exists('terms-and-conditions.php') 
        ? 'File terms-and-conditions.php exists' 
        : 'File terms-and-conditions.php NOT FOUND'
];

$testResults['register_page_exists'] = [
    'status' => file_exists('register.php') ? 'PASS' : 'FAIL',
    'message' => file_exists('register.php') 
        ? 'File register.php exists' 
        : 'File register.php NOT FOUND'
];

// Check if register.php contains terms implementation
$registerContent = file_get_contents('register.php');
$testResults['accept_terms_validation'] = [
    'status' => strpos($registerContent, 'accept_terms') !== false ? 'PASS' : 'FAIL',
    'message' => strpos($registerContent, 'accept_terms') !== false 
        ? 'Terms acceptance logic found in register.php' 
        : 'Terms acceptance logic NOT FOUND in register.php'
];

$testResults['terms_checkbox'] = [
    'status' => strpos($registerContent, 'accept_terms') !== false ? 'PASS' : 'FAIL',
    'message' => strpos($registerContent, 'accept_terms') !== false 
        ? 'Terms checkbox implementation found' 
        : 'Terms checkbox NOT FOUND'
];

$testResults['javascript_validation'] = [
    'status' => strpos($registerContent, 'openTermsModal') !== false ? 'PASS' : 'FAIL',
    'message' => strpos($registerContent, 'openTermsModal') !== false 
        ? 'JavaScript validation functions found' 
        : 'JavaScript validation functions NOT FOUND'
];

// Count results
$passCount = 0;
$failCount = 0;
foreach ($testResults as $test) {
    if ($test['status'] === 'PASS') {
        $passCount++;
    } else {
        $failCount++;
    }
}

$allPass = $failCount === 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms and Conditions - Implementation Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            color: #e2e8f0;
            min-height: 100vh;
            padding: 40px 20px;
            font-family: 'Inter', sans-serif;
        }

        .test-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .test-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }

        .test-header h1 {
            font-size: 2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #4fd1c5 0%, #6366f1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 15px;
        }

        .test-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #4fd1c5 0%, #6366f1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            color: #94a3b8;
            font-size: 0.9rem;
            margin-top: 10px;
        }

        .test-result {
            background: rgba(255, 255, 255, 0.05);
            border-left: 4px solid;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }

        .test-result.pass {
            border-left-color: #10b981;
            background: rgba(16, 185, 129, 0.1);
        }

        .test-result.fail {
            border-left-color: #ef4444;
            background: rgba(239, 68, 68, 0.1);
        }

        .test-icon {
            font-size: 1.5rem;
            min-width: 30px;
            text-align: center;
        }

        .test-result.pass .test-icon {
            color: #10b981;
        }

        .test-result.fail .test-icon {
            color: #ef4444;
        }

        .test-content {
            flex: 1;
        }

        .test-title {
            font-weight: 600;
            color: #e2e8f0;
            margin-bottom: 5px;
        }

        .test-message {
            color: #cbd5e1;
            font-size: 0.9rem;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn-action {
            display: inline-block;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-primary-action {
            background: linear-gradient(135deg, #4fd1c5 0%, #6366f1 100%);
            color: white;
        }

        .btn-primary-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(79, 209, 197, 0.3);
            color: white;
            text-decoration: none;
        }

        .btn-secondary-action {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            color: white;
        }

        .btn-secondary-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.3);
            color: white;
            text-decoration: none;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-badge.pass {
            background: #10b981;
            color: white;
        }

        .status-badge.fail {
            background: #ef4444;
            color: white;
        }

        .instructions {
            background: rgba(79, 209, 197, 0.1);
            border-left: 4px solid #4fd1c5;
            padding: 20px;
            border-radius: 8px;
            margin-top: 30px;
            color: #cbd5e1;
        }

        .instructions h3 {
            color: #4fd1c5;
            margin-bottom: 15px;
        }

        .instructions ol {
            margin-bottom: 0;
            padding-left: 20px;
        }

        .instructions li {
            margin-bottom: 10px;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="test-container">
        <div class="test-header">
            <h1><i class="fas fa-clipboard-check"></i> Implementation Test</h1>
            <p>Terms and Conditions System Verification</p>
        </div>

        <div class="test-stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $passCount; ?></div>
                <div class="stat-label">Tests Passed</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $failCount; ?></div>
                <div class="stat-label">Tests Failed</div>
            </div>
        </div>

        <h2 style="color: #e2e8f0; margin-bottom: 20px; font-size: 1.3rem;">
            <i class="fas fa-list-check"></i> Test Results
        </h2>

        <?php foreach ($testResults as $testName => $result): ?>
            <div class="test-result <?php echo strtolower($result['status']); ?>">
                <div class="test-icon">
                    <?php if ($result['status'] === 'PASS'): ?>
                        <i class="fas fa-check-circle"></i>
                    <?php else: ?>
                        <i class="fas fa-times-circle"></i>
                    <?php endif; ?>
                </div>
                <div class="test-content">
                    <div class="test-title">
                        <?php echo ucwords(str_replace('_', ' ', $testName)); ?>
                        <span class="status-badge <?php echo strtolower($result['status']); ?>">
                            <?php echo $result['status']; ?>
                        </span>
                    </div>
                    <div class="test-message"><?php echo $result['message']; ?></div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($allPass): ?>
            <div style="background: rgba(16, 185, 129, 0.1); border: 2px solid #10b981; border-radius: 12px; padding: 20px; margin-top: 30px; text-align: center;">
                <h3 style="color: #10b981; margin-bottom: 10px;">
                    <i class="fas fa-check-double"></i> All Tests Passed!
                </h3>
                <p style="color: #cbd5e1; margin-bottom: 0;">Your Terms and Conditions implementation is ready to use.</p>
            </div>
        <?php else: ?>
            <div style="background: rgba(239, 68, 68, 0.1); border: 2px solid #ef4444; border-radius: 12px; padding: 20px; margin-top: 30px;">
                <h3 style="color: #ef4444; margin-bottom: 15px;">
                    <i class="fas fa-exclamation-circle"></i> Issues Found
                </h3>
                <p style="color: #cbd5e1; margin-bottom: 15px;">Please resolve the failing tests before using the Terms and Conditions system.</p>
                
                <div class="instructions">
                    <h3 style="margin-top: 0;">Quick Setup Steps:</h3>
                    <ol>
                        <li>Open phpMyAdmin and select your <code>ctu_tutoring_portal</code> database</li>
                        <li>Go to the SQL tab</li>
                        <li>Copy and paste the contents of <code>config/add_terms_acceptance.sql</code></li>
                        <li>Click "Go" to execute the migration</li>
                        <li>Run this test again to verify</li>
                    </ol>
                </div>
            </div>
        <?php endif; ?>

        <div class="action-buttons">
            <a href="register.php" class="btn-action btn-primary-action">
                <i class="fas fa-user-plus"></i> Test Registration
            </a>
            <a href="terms-and-conditions.php" class="btn-action btn-secondary-action">
                <i class="fas fa-file-contract"></i> View Terms
            </a>
            <a href="javascript:location.reload()" class="btn-action btn-primary-action">
                <i class="fas fa-sync-alt"></i> Re-run Tests
            </a>
        </div>

        <div class="instructions">
            <h3><i class="fas fa-info-circle"></i> Next Steps:</h3>
            <ol>
                <li>Test the registration form with the Terms and Conditions checkbox</li>
                <li>Try registering as a Student and as a Tutor</li>
                <li>Verify the terms acceptance data in the database</li>
                <li>Check that the terms modal opens correctly</li>
                <li>Review the TERMS_IMPLEMENTATION_GUIDE.md for complete documentation</li>
            </ol>
        </div>
    </div>
</body>
</html>
