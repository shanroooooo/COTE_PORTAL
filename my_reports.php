<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db = new Database();
$conn = $db->getConnection();

$user_id = $_SESSION['user_id'];

try {
    $stmt = $conn->prepare("SELECT * FROM reports WHERE reporter_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $reports = [];
}

$status_colors = [
    'submitted' => '#0dcaf0',
    'under_review' => '#ffc107',
    'resolved' => '#198754'
];

$severity_colors = [
    'low' => '#28a745',
    'medium' => '#ffc107',
    'high' => '#fd7e14',
    'critical' => '#dc3545'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reports - CTU Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .reports-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 20px;
        }
        .report-card {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        .report-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        .report-id {
            font-weight: bold;
            color: #6c5ce7;
            font-size: 18px;
        }
        .badge-severity {
            padding: 8px 12px;
            border-radius: 5px;
            font-weight: 500;
            color: white;
        }
        .badge-status {
            padding: 6px 10px;
            border-radius: 4px;
            font-weight: 500;
            color: white;
        }
        .report-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 10px;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }
        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        .meta-label {
            color: #666;
            font-weight: 500;
        }
        .meta-value {
            color: #333;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        .empty-state i {
            font-size: 64px;
            color: #ccc;
            margin-bottom: 20px;
        }
    </style>
</head>
<body style="background-color: #f5f5f5;">

    <div class="reports-container">
        <div style="margin-bottom: 20px; display:flex; align-items:center; justify-content:space-between; gap:12px;">
            <div>
                <style>
                    /* Local dashboard-like back button style */
                    .btn-modern-dashboard { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 0.5rem 1rem; border-radius: 50px; font-weight: 600; border: none; box-shadow: 0 6px 18px rgba(102,126,234,0.25); text-decoration: none; }
                    .btn-modern-dashboard:hover { transform: translateY(-2px); }
                </style>
                <a href="#" onclick="history.back(); return false;" class="btn-modern-dashboard">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            </div>
            <div style="text-align:right;">
                <h1 style="margin:0;"><i class="fas fa-list"></i> My Reports</h1>
                <p class="text-muted" style="margin:0;">View and track all your submitted reports</p>
            </div>
        </div>

        <?php if (count($reports) > 0): ?>
            <?php foreach ($reports as $report): ?>
                <div class="report-card">
                    <div class="report-header">
                        <div>
                            <div class="report-id"><?php echo htmlspecialchars($report['report_id']); ?></div>
                            <small class="text-muted">
                                <?php echo $report['is_anonymous'] ? '🔒 Anonymous Report' : 'Your Report'; ?>
                            </small>
                        </div>
                        <div style="text-align: right;">
                            <span class="badge-severity" style="background-color: <?php echo $severity_colors[$report['severity']]; ?>">
                                <?php echo ucfirst($report['severity']); ?>
                            </span>
                            <span class="badge-status" style="background-color: <?php echo $status_colors[$report['status']]; ?>; margin-left: 8px;">
                                <?php echo ucwords(str_replace('_', ' ', $report['status'])); ?>
                            </span>
                        </div>
                    </div>

                    <div style="margin: 15px 0;">
                        <strong><?php echo htmlspecialchars($report['subject_name']); ?></strong>
                        <small class="text-muted d-block">
                            Reported <?php echo ucfirst($report['subject_type']); ?>
                        </small>
                    </div>

                    <p style="margin-bottom: 15px; color: #333;">
                        <?php echo htmlspecialchars(substr($report['description'], 0, 150)) . (strlen($report['description']) > 150 ? '...' : ''); ?>
                    </p>

                    <div class="report-meta">
                        <div class="meta-item">
                            <span class="meta-label"><i class="fas fa-calendar"></i> Incident Date:</span>
                            <span class="meta-value"><?php echo date('M d, Y', strtotime($report['incident_date'])); ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label"><i class="fas fa-folder"></i> Category:</span>
                            <span class="meta-value">
                                <?php 
                                    $categories = [
                                        'inappropriate_behavior' => 'Inappropriate Behavior',
                                        'poor_teaching' => 'Poor Teaching',
                                        'attendance_issues' => 'Attendance Issues',
                                        'ethical_violations' => 'Ethical Violations'
                                    ];
                                    echo $categories[$report['category']] ?? $report['category'];
                                ?>
                            </span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label"><i class="fas fa-clock"></i> Submitted:</span>
                            <span class="meta-value"><?php echo date('M d, Y', strtotime($report['created_at'])); ?></span>
                        </div>
                    </div>

                    <?php if (!empty($report['admin_notes'])): ?>
                        <div style="background-color: #fff3cd; padding: 12px; border-radius: 5px; margin-top: 15px;">
                            <strong>Admin Notes:</strong><br>
                            <?php echo nl2br(htmlspecialchars($report['admin_notes'])); ?>
                        </div>
                    <?php endif; ?>

                    <button class="btn btn-sm btn-outline-primary mt-3" data-bs-toggle="modal" 
                            data-bs-target="#reportDetail<?php echo $report['id']; ?>">
                        <i class="fas fa-eye"></i> View Full Details
                    </button>
                </div>

                <!-- Detail Modal -->
                <div class="modal fade" id="reportDetail<?php echo $report['id']; ?>" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><?php echo htmlspecialchars($report['report_id']); ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Reported Person:</strong><br>
                                        <?php echo htmlspecialchars($report['subject_name']); ?> (<?php echo ucfirst($report['subject_type']); ?>)
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Status:</strong><br>
                                        <span class="badge-status" style="background-color: <?php echo $status_colors[$report['status']]; ?>">
                                            <?php echo ucwords(str_replace('_', ' ', $report['status'])); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Incident Date:</strong><br>
                                        <?php echo date('F d, Y', strtotime($report['incident_date'])); ?>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Severity:</strong><br>
                                        <span class="badge-severity" style="background-color: <?php echo $severity_colors[$report['severity']]; ?>">
                                            <?php echo ucfirst($report['severity']); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <strong>Category:</strong><br>
                                    <?php echo $categories[$report['category']] ?? $report['category']; ?>
                                </div>

                                <div class="mb-3">
                                    <strong>Your Description:</strong><br>
                                    <div style="background-color: #f8f9fa; padding: 12px; border-radius: 5px;">
                                        <?php echo nl2br(htmlspecialchars($report['description'])); ?>
                                    </div>
                                </div>

                                <?php if (!empty($report['admin_notes'])): ?>
                                    <div class="mb-3">
                                        <strong>Admin Response:</strong><br>
                                        <div style="background-color: #fff3cd; padding: 12px; border-radius: 5px;">
                                            <?php echo nl2br(htmlspecialchars($report['admin_notes'])); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>No Reports Yet</h3>
                <p class="text-muted mb-4">You haven't submitted any reports yet.</p>
                <a href="submit_report.php" class="btn btn-primary">
                    <i class="fas fa-plus-circle"></i> Submit Your First Report
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
