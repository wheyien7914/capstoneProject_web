<?php
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';
requireStudent();

if (!isset($conn) || !$conn instanceof mysqli) { 
    $conn = getDBConnection(); 
}

$student_id = $_SESSION['user_id'];

// Get student information
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND user_role = 'student'");
$stmt->bind_param('i', $student_id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

// Get all attendance records for this student
$attendance_stmt = $conn->prepare("
    SELECT sa.*, 
           CONCAT(v.firstname, ' ', v.lastname) as verified_by_name
    FROM student_attendance sa
    LEFT JOIN users v ON sa.verified_by = v.id
    WHERE sa.student_id = ?
    ORDER BY sa.record_date DESC, sa.created_at DESC
");
$attendance_stmt->bind_param('i', $student_id);
$attendance_stmt->execute();
$attendance_result = $attendance_stmt->get_result();
$attendance_records = [];
while ($row = $attendance_result->fetch_assoc()) {
    $attendance_records[] = $row;
}
$attendance_stmt->close();

// Calculate statistics
$total_records = count($attendance_records);
$present_count = 0;
$absent_count = 0;
$late_count = 0;
$pending_count = 0;
$total_hours = 0;

foreach ($attendance_records as $record) {
    switch ($record['attendance_status']) {
        case 'Present':
            $present_count++;
            break;
        case 'Absent':
            $absent_count++;
            break;
        case 'Late':
            $late_count++;
            break;
        case 'Pending':
            $pending_count++;
            break;
    }
    $total_hours += floatval($record['hours_worked'] ?? 0);
}

$attendance_rate = $total_records > 0 ? round((($present_count + $late_count) / $total_records) * 100, 2) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance History - Student Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <style>
        .stats-card {
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            text-align: center;
        }
        .stats-card h3 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        .stats-card p {
            margin: 0;
            color: #6c757d;
        }
        .badge-present { background-color: #198754; }
        .badge-absent { background-color: #dc3545; }
        .badge-late { background-color: #ffc107; color: #000; }
        .badge-pending { background-color: #6c757d; }
    </style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h2">
                <i class="bi bi-calendar-check"></i> Attendance History
            </h1>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card bg-light">
                    <h3 class="text-primary"><?= $total_records ?></h3>
                    <p>Total Records</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background-color: #d1e7dd;">
                    <h3 class="text-success"><?= $present_count ?></h3>
                    <p>Present</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background-color: #fff3cd;">
                    <h3 style="color: #856404;"><?= $late_count ?></h3>
                    <p>Late</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background-color: #f8d7da;">
                    <h3 class="text-danger"><?= $absent_count ?></h3>
                    <p>Absent</p>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h5 class="card-title">Attendance Rate</h5>
                        <h2 class="display-4 <?= $attendance_rate >= 90 ? 'text-success' : ($attendance_rate >= 75 ? 'text-warning' : 'text-danger') ?>">
                            <?= $attendance_rate ?>%
                        </h2>
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar <?= $attendance_rate >= 90 ? 'bg-success' : ($attendance_rate >= 75 ? 'bg-warning' : 'bg-danger') ?>" 
                                 role="progressbar" 
                                 style="width: <?= $attendance_rate ?>%">
                                <?= $attendance_rate ?>%
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h5 class="card-title">Total Hours Worked</h5>
                        <h2 class="display-4 text-primary"><?= number_format($total_hours, 2) ?></h2>
                        <p class="text-muted mb-0">Hours completed</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Records Table -->
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-4">
                    <i class="bi bi-list-ul"></i> Attendance Records
                </h5>

                <?php if (empty($attendance_records)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> No attendance records found. Your attendance will appear here once recorded.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Morning Shift</th>
                                    <th>Afternoon Shift</th>
                                    <th>Hours Worked</th>
                                    <th>Status</th>
                                    <th>Supervisor Verification</th>
                                    <th>Verified By</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance_records as $record): ?>
                                    <tr>
                                        <td><?= date('F j, Y', strtotime($record['record_date'])) ?></td>
                                        <td>
                                            <?php if ($record['morning_time_in'] || $record['morning_time_out']): ?>
                                                In: <?= $record['morning_time_in'] ? date('g:i A', strtotime($record['morning_time_in'])) : '-' ?><br>
                                                Out: <?= $record['morning_time_out'] ? date('g:i A', strtotime($record['morning_time_out'])) : '-' ?>
                                                <?php if ($record['morning_status']): ?>
                                                    <br><span class="badge badge-<?= $record['morning_status'] == 'Late' ? 'warning' : 'success' ?>"><?= $record['morning_status'] ?></span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['afternoon_time_in'] || $record['afternoon_time_out']): ?>
                                                In: <?= $record['afternoon_time_in'] ? date('g:i A', strtotime($record['afternoon_time_in'])) : '-' ?><br>
                                                Out: <?= $record['afternoon_time_out'] ? date('g:i A', strtotime($record['afternoon_time_out'])) : '-' ?>
                                                <?php if ($record['afternoon_status']): ?>
                                                    <br><span class="badge badge-<?= $record['afternoon_status'] == 'Late' ? 'warning' : 'success' ?>"><?= $record['afternoon_status'] ?></span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['hours_worked'] > 0): ?>
                                                <strong><?= number_format($record['hours_worked'], 2) ?> hrs</strong>
                                            <?php else: ?>
                                                <span class="text-muted">0.00 hrs</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?= strtolower($record['attendance_status']) ?>">
                                                <?= htmlspecialchars($record['attendance_status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?= $record['supervisor_verification'] == 'Present' ? 'success' : ($record['supervisor_verification'] == 'Absent' ? 'danger' : 'warning') ?>">
                                                <?= htmlspecialchars($record['supervisor_verification'] ?? 'Pending') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($record['verified_by_name']): ?>
                                                <small><?= htmlspecialchars($record['verified_by_name']) ?></small>
                                                <br><small class="text-muted"><?= date('M j, g:i A', strtotime($record['verified_at'])) ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">Not verified</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['remarks']): ?>
                                                <small><?= htmlspecialchars($record['remarks']) ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
