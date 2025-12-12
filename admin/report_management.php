<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

$db = new Database();
$conn = $db->getConnection();

$admin_id = $_SESSION['user_id'];
$sort_by = $_GET['sort'] ?? 'created_at';
$sort_order = $_GET['order'] ?? 'DESC';
$search = $_GET['search'] ?? '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $report_id = $_POST['report_id'];
    $new_status = $_POST['new_status'];
    $admin_notes = $_POST['admin_notes'] ?? '';

    try {
        // Get current status
        $stmt = $conn->prepare("SELECT status FROM reports WHERE id = ?");
        $stmt->execute([$report_id]);
        $current = $stmt->fetch();
        $old_status = $current['status'];

        // Update report
        $stmt = $conn->prepare("
            UPDATE reports 
            SET status = ?, admin_notes = ?, resolved_by = ?, resolved_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$new_status, $admin_notes, $admin_id, $report_id]);

        // Log status change
        $stmt = $conn->prepare("
            INSERT INTO report_status_history (report_id, old_status, new_status, changed_by, reason)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$report_id, $old_status, $new_status, $admin_id, $admin_notes]);

        $_SESSION['success'] = 'Report status updated successfully.';
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error updating report: ' . $e->getMessage();
    }

    header('Location: report_management.php');
    exit;
}

// Build query
$where = [];
$params = [];

if ($search) {
    $where[] = "(subject_name LIKE ? OR reporter_name LIKE ? OR report_id LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";
$valid_sorts = ['created_at', 'severity', 'status', 'subject_name'];
$sort_by = in_array($sort_by, $valid_sorts) ? $sort_by : 'created_at';
$sort_order = in_array($sort_order, ['ASC', 'DESC']) ? $sort_order : 'DESC';

try {
    $query = "SELECT * FROM reports $where_clause ORDER BY $sort_by $sort_order LIMIT 100";
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get stats
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted,
            SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) as under_review,
            SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
        FROM reports
    ");
    $stmt->execute();
    $stats = $stmt->fetch();
} catch (Exception $e) {
    $reports = [];
    $stats = ['total' => 0, 'submitted' => 0, 'under_review' => 0, 'resolved' => 0];
}

$severity_colors = [
    'low' => '#28a745',
    'medium' => '#ffc107',
    'high' => '#fd7e14',
    'critical' => '#dc3545'
];

$status_colors = [
    'submitted' => '#0dcaf0',
    'under_review' => '#ffc107',
    'resolved' => '#198754'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reports - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: #000000;
            color: white;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        .landing-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: #000000;
        }

        .landing-background::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            z-index: -1;
        }

        .landing-background::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(102, 126, 234, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(118, 75, 162, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(255, 255, 255, 0.05) 0%, transparent 50%);
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-20px) rotate(1deg); }
            66% { transform: translateY(10px) rotate(-1deg); }
        }

        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 40px;
            box-shadow: 0 10px 40px rgba(102, 126, 234, 0.3);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: shimmer 15s linear infinite;
        }

        @keyframes shimmer {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        .dashboard-header h1 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .dashboard-header p {
            font-size: 1.1rem;
            opacity: 0.95;
            position: relative;
            z-index: 1;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 20px;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .stat-card:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(102, 126, 234, 0.3);
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 36px;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            color: rgba(255, 255, 255, 0.7);
            margin-top: 10px;
            font-size: 0.95rem;
            font-weight: 500;
        }

        .report-table {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        .report-table table {
            color: white !important;
            margin-bottom: 0;
            background: transparent !important;
        }

        .report-table table,
        .report-table tbody,
        .report-table thead,
        .report-table tr,
        .report-table td,
        .report-table th {
            background: transparent !important;
            color: white !important;
        }

        .report-table thead {
            background: rgba(102, 126, 234, 0.15) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
        }

        .report-table th {
            color: rgba(255, 255, 255, 0.95) !important;
            font-weight: 700 !important;
            padding: 1.25rem !important;
            background: rgba(102, 126, 234, 0.15) !important;
        }

        .report-table td {
            padding: 1.25rem !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;
            color: rgba(255, 255, 255, 0.85) !important;
            background: transparent !important;
        }

        .report-table tbody tr {
            background: transparent !important;
        }

        .report-table tbody tr:hover {
            background-color: rgba(102, 126, 234, 0.1) !important;
        }

        .badge-severity {
            padding: 8px 12px;
            border-radius: 8px;
            font-weight: 600;
            color: white;
            font-size: 0.85rem;
        }

        .badge-status {
            padding: 8px 12px;
            border-radius: 8px;
            font-weight: 600;
            color: white;
            font-size: 0.85rem;
        }

        .filter-panel {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            margin-bottom: 30px;
        }

        .filter-panel input,
        .filter-panel select {
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: white !important;
            border-radius: 10px;
            padding: 0.75rem 1rem !important;
            transition: all 0.3s ease;
        }

        .filter-panel input:focus,
        .filter-panel select:focus {
            background: rgba(255, 255, 255, 0.15) !important;
            border-color: rgba(102, 126, 234, 0.5) !important;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1) !important;
            color: white !important;
        }

        .filter-panel input::placeholder {
            color: rgba(255, 255, 255, 0.5) !important;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
            border: none !important;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
            border: none !important;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(16, 185, 129, 0.3);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(16, 185, 129, 0.4);
        }

        .btn-sm {
            font-weight: 600;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            transition: all 0.3s ease;
        }

        .btn-info {
            background: rgba(59, 130, 246, 0.8) !important;
            border: 1px solid rgba(59, 130, 246, 0.3) !important;
            color: white !important;
        }

        .btn-info:hover {
            background: rgba(59, 130, 246, 1) !important;
            transform: translateY(-2px);
        }

        .modal-content {
            background: rgba(30, 30, 30, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
        }

        .modal-header {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .modal-title {
            font-weight: 700;
            color: white;
        }

        .modal-body {
            color: rgba(255, 255, 255, 0.9);
        }

        .form-control,
        .form-select {
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: white !important;
            border-radius: 10px;
        }

        .form-control:focus,
        .form-select:focus {
            background: rgba(255, 255, 255, 0.15) !important;
            border-color: rgba(102, 126, 234, 0.5) !important;
            color: white !important;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1) !important;
        }

        .form-label {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 600;
        }

        .container-fluid {
            padding-top: 40px;
            padding-bottom: 40px;
            position: relative;
            z-index: 2;
        }

        .modal-large {
            max-width: 900px;
        }

        .list-group-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.9);
        }

        .list-group-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        small {
            color: rgba(255, 255, 255, 0.6);
        }

        .text-muted {
            color: rgba(255, 255, 255, 0.5) !important;
        }
    </style>
</head>
<body>
    <div class="landing-background"></div>

    <div class="container-fluid mt-4">
        <!-- Back Button -->
        <div style="margin-bottom: 20px;">
            <a href="dashboard.php" class="btn btn-primary" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; font-weight: 600; border-radius: 10px; padding: 0.75rem 1.5rem; box-shadow: 0 5px 20px rgba(102, 126, 234, 0.3); transition: all 0.3s ease;">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>

        <!-- Header -->
        <div class="dashboard-header">
            <h1><i class="fas fa-shield-alt"></i> Report Management System</h1>
            <p class="mb-0">Monitor and manage all submitted reports</p>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total Reports</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number" style="color: #0dcaf0;"><?php echo $stats['submitted']; ?></div>
                    <div class="stat-label">Submitted</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number" style="color: #ffc107;"><?php echo $stats['under_review']; ?></div>
                    <div class="stat-label">Under Review</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number" style="color: #198754;"><?php echo $stats['resolved']; ?></div>
                    <div class="stat-label">Resolved</div>
                </div>
            </div>
        </div>

        <!-- Search -->
        <div class="filter-panel">
            <form method="GET" class="row g-2">
                <div class="col-md-6">
                    <input type="text" name="search" class="form-control" placeholder="Search by name or report ID" 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-6">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Search</button>
                </div>
            </form>
        </div>

        <!-- Reports Table -->
        <div class="report-table">
            <table class="table table-hover mb-0">
                <thead style="background-color: #f8f9fa;">
                    <tr>
                        <th style="width: 12%;">Report ID</th>
                        <th style="width: 15%;">Subject</th>
                        <th style="width: 12%;">Category</th>
                        <th style="width: 10%;">Severity</th>
                        <th style="width: 10%;">Status</th>
                        <th style="width: 15%;">Incident Date</th>
                        <th style="width: 10%;">Submitted</th>
                        <th style="width: 16%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($reports) > 0): ?>
                        <?php foreach ($reports as $report): ?>
                            <tr class="report-row">
                                <td><strong><?php echo htmlspecialchars($report['report_id']); ?></strong></td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($report['subject_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo ucfirst($report['subject_type']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                        $categories = [
                                            'inappropriate_behavior' => 'Inappropriate Behavior',
                                            'poor_teaching' => 'Poor Teaching',
                                            'attendance_issues' => 'Attendance Issues',
                                            'ethical_violations' => 'Ethical Violations'
                                        ];
                                        echo $categories[$report['category']] ?? $report['category'];
                                    ?>
                                </td>
                                <td>
                                    <span class="badge-severity" style="background-color: <?php echo $severity_colors[$report['severity']]; ?>">
                                        <?php echo ucfirst($report['severity']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-status" style="background-color: <?php echo $status_colors[$report['status']]; ?>">
                                        <?php echo ucwords(str_replace('_', ' ', $report['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($report['incident_date'])); ?></td>
                                <td><small><?php echo date('M d, Y', strtotime($report['created_at'])); ?></small></td>
                                <td>
                                    <button class="btn btn-sm btn-info" data-bs-toggle="modal" 
                                            data-bs-target="#reportModal<?php echo $report['id']; ?>">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                </td>
                            </tr>

                            <!-- Report Detail Modal -->
                            <div class="modal fade" id="reportModal<?php echo $report['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-large">
                                    <div class="modal-content">
                                        <div class="modal-header bg-light">
                                            <h5 class="modal-title">Report Details - <?php echo htmlspecialchars($report['report_id']); ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <h6><strong>Reported Person</strong></h6>
                                                    <p><?php echo htmlspecialchars($report['subject_name']); ?> (<?php echo ucfirst($report['subject_type']); ?>)</p>
                                                </div>
                                                <div class="col-md-6">
                                                    <h6><strong>Reporter</strong></h6>
                                                    <p><?php echo htmlspecialchars($report['reporter_name']); ?>
                                                        <?php echo $report['is_anonymous'] ? '<span class="badge bg-secondary">Anonymous</span>' : ''; ?>
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <h6><strong>Incident Date</strong></h6>
                                                    <p><?php echo date('F d, Y', strtotime($report['incident_date'])); ?></p>
                                                </div>
                                                <div class="col-md-6">
                                                    <h6><strong>Submitted</strong></h6>
                                                    <p><?php echo date('F d, Y \a\t h:i A', strtotime($report['created_at'])); ?></p>
                                                </div>
                                            </div>

                                            <div class="row mb-3">
                                                <div class="col-md-4">
                                                    <h6><strong>Category</strong></h6>
                                                    <p><?php echo $categories[$report['category']] ?? $report['category']; ?></p>
                                                </div>
                                                <div class="col-md-4">
                                                    <h6><strong>Severity</strong></h6>
                                                    <p><span class="badge-severity" style="background-color: <?php echo $severity_colors[$report['severity']]; ?>">
                                                        <?php echo ucfirst($report['severity']); ?>
                                                    </span></p>
                                                </div>
                                                <div class="col-md-4">
                                                    <h6><strong>Status</strong></h6>
                                                    <p><span class="badge-status" style="background-color: <?php echo $status_colors[$report['status']]; ?>">
                                                        <?php echo ucwords(str_replace('_', ' ', $report['status'])); ?>
                                                    </span></p>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <h6><strong>Description</strong></h6>
                                                <div style="background-color: #f8f9fa; padding: 15px; border-radius: 5px;">
                                                    <?php echo nl2br(htmlspecialchars($report['description'])); ?>
                                                </div>
                                            </div>

                                            <?php if (!empty($report['admin_notes'])): ?>
                                                <div class="mb-3">
                                                    <h6><strong>Admin Notes</strong></h6>
                                                    <div style="background-color: #fff3cd; padding: 15px; border-radius: 5px;">
                                                        <?php echo nl2br(htmlspecialchars($report['admin_notes'])); ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Evidence -->
                                            <?php 
                                                try {
                                                    $stmt = $conn->prepare("SELECT * FROM report_evidence WHERE report_id = ?");
                                                    $stmt->execute([$report['id']]);
                                                    $evidence = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                    
                                                    if (count($evidence) > 0):
                                            ?>
                                                <div class="mb-3">
                                                    <h6><strong>Evidence</strong></h6>
                                                    <div class="list-group">
                                                        <?php foreach ($evidence as $file): ?>
                                                            <a href="../uploads/reports/<?php echo urlencode($file['file_path']); ?>" 
                                                               target="_blank" class="list-group-item list-group-item-action">
                                                                <i class="fas fa-file"></i> <?php echo htmlspecialchars($file['file_name']); ?>
                                                                <small class="text-muted d-block">
                                                                    <?php echo date('M d, Y', strtotime($file['uploaded_at'])); ?> 
                                                                    • <?php echo round($file['file_size'] / 1024 / 1024, 2); ?> MB
                                                                </small>
                                                            </a>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php 
                                                    endif;
                                                } catch (Exception $e) {}
                                            ?>

                                            <!-- Status Update Form -->
                                            <form method="POST" class="mt-4">
                                                <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                                <div class="mb-3">
                                                    <label class="form-label"><strong>Update Status</strong></label>
                                                    <select name="new_status" class="form-select" required>
                                                        <option value="<?php echo $report['status']; ?>" selected>
                                                            <?php echo ucwords(str_replace('_', ' ', $report['status'])); ?> (Current)
                                                        </option>
                                                        <option value="submitted">Submitted</option>
                                                        <option value="under_review">Under Review</option>
                                                        <option value="resolved">Resolved</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Admin Notes</label>
                                                    <textarea name="admin_notes" class="form-control" rows="3" 
                                                              placeholder="Add notes about this report..."></textarea>
                                                </div>
                                                <button type="submit" name="update_status" class="btn btn-success w-100">
                                                    <i class="fas fa-save"></i> Update Report
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="fas fa-inbox" style="font-size: 32px; color: #ccc;"></i>
                                <p class="mt-2 text-muted">No reports found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
