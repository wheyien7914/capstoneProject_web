<?php
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require supervisor role
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'supervisor') {
    header('Location: /capstoneProject/auth/login.php');
    exit;
}

if (!isset($conn) || !$conn instanceof mysqli) { 
    $conn = getDBConnection(); 
}

$supervisor_id = $_SESSION['user_id'];
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

if (!$student_id) {
    $_SESSION['error_message'] = "Invalid student ID.";
    header('Location: student_verification.php');
    exit;
}

// Verify this student is assigned to this supervisor
$verify_stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM immersion_placements 
    WHERE supervisor_id = ? AND student_id = ?
");
$verify_stmt->bind_param('ii', $supervisor_id, $student_id);
$verify_stmt->execute();
$verify_result = $verify_stmt->get_result();
$verify_row = $verify_result->fetch_assoc();
$verify_stmt->close();

if ($verify_row['count'] == 0) {
    $_SESSION['error_message'] = "You don't have access to this student's records.";
    header('Location: student_verification.php');
    exit;
}

// Get student information
$student_stmt = $conn->prepare("
    SELECT u.id, u.firstname, u.lastname, u.email, u.student_id,
           s.strand_name, s.target_hours,
           ip.start_date, ip.end_date
    FROM users u
    LEFT JOIN strands s ON u.strand_id = s.id
    LEFT JOIN immersion_placements ip ON u.id = ip.student_id
    WHERE u.id = ? AND ip.supervisor_id = ?
");
$student_stmt->bind_param('ii', $student_id, $supervisor_id);
$student_stmt->execute();
$student_result = $student_stmt->get_result();
$student = $student_result->fetch_assoc();
$student_stmt->close();

if (!$student) {
    $_SESSION['error_message'] = "Student not found.";
    header('Location: student_verification.php');
    exit;
}

// Get attendance records with statistics
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_records,
        SUM(CASE WHEN attendance_status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN attendance_status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN attendance_status = 'Late' THEN 1 ELSE 0 END) as late_count,
        SUM(CASE WHEN attendance_status = 'Pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(hours_worked) as total_hours
    FROM student_attendance
    WHERE student_id = ?
");
$stats_stmt->bind_param('i', $student_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();
$stats_stmt->close();

// Get all attendance records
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

// Calculate completion percentage
$target_hours = $student['target_hours'] ?? 400;
$completion_percentage = $target_hours > 0 ? min(100, ($stats['total_hours'] / $target_hours) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Attendance History - Supervisor Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <style>
        .stat-card {
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important;
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 0.25rem;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status-present { background-color: #d1e7dd; color: #0f5132; }
        .status-absent { background-color: #f8d7da; color: #842029; }
        .status-late { background-color: #fff3cd; color: #664d03; }
        .status-pending { background-color: #cfe2ff; color: #084298; }
    </style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h2">
                    <i class="bi bi-calendar-check"></i> Attendance History
                </h1>
                <p class="text-muted mb-0">
                    <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?>
                    <span class="badge bg-secondary"><?= htmlspecialchars($student['strand_name'] ?? 'No strand') ?></span>
                </p>
            </div>
            <a href="student_verification.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Verification
            </a>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stat-card shadow-sm border-start border-success border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1 small">Present Days</p>
                                <h3 class="mb-0 text-success"><?= $stats['present_count'] ?></h3>
                            </div>
                            <i class="bi bi-check-circle fs-1 text-success opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card shadow-sm border-start border-danger border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1 small">Absent Days</p>
                                <h3 class="mb-0 text-danger"><?= $stats['absent_count'] ?></h3>
                            </div>
                            <i class="bi bi-x-circle fs-1 text-danger opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card shadow-sm border-start border-warning border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1 small">Late Days</p>
                                <h3 class="mb-0 text-warning"><?= $stats['late_count'] ?></h3>
                            </div>
                            <i class="bi bi-clock-history fs-1 text-warning opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card shadow-sm border-start border-primary border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1 small">Total Hours</p>
                                <h3 class="mb-0 text-primary"><?= number_format($stats['total_hours'], 2) ?></h3>
                                <small class="text-muted">of <?= $target_hours ?> hrs</small>
                            </div>
                            <i class="bi bi-hourglass-split fs-1 text-primary opacity-50"></i>
                        </div>
                        <div class="progress mt-2" style="height: 5px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $completion_percentage ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($stats['pending_count'] > 0): ?>
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            <strong><?= $stats['pending_count'] ?></strong> attendance record(s) are still pending verification.
            <a href="student_verification.php" class="alert-link">Go to verification page</a>
        </div>
        <?php endif; ?>

        <!-- Attendance Records Table -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-list-ul"></i> Attendance Records</h5>
            </div>
            <div class="card-body">
                <?php if (empty($attendance_records)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> No attendance records found for this student.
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
                                    <th>Verified By</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance_records as $record): ?>
                                    <tr>
                                        <td>
                                            <strong><?= date('M j, Y', strtotime($record['record_date'])) ?></strong>
                                            <br>
                                            <small class="text-muted"><?= date('l', strtotime($record['record_date'])) ?></small>
                                        </td>
                                        <td>
                                            <?php if ($record['morning_time_in'] || $record['morning_time_out']): ?>
                                                <i class="bi bi-box-arrow-in-right text-success"></i>
                                                <?= $record['morning_time_in'] ? date('g:i A', strtotime($record['morning_time_in'])) : '-' ?>
                                                <br>
                                                <i class="bi bi-box-arrow-right text-danger"></i>
                                                <?= $record['morning_time_out'] ? date('g:i A', strtotime($record['morning_time_out'])) : '-' ?>
                                                <?php if ($record['morning_status']): ?>
                                                    <br><small class="badge bg-<?= $record['morning_status'] == 'Late' ? 'warning' : 'success' ?>"><?= $record['morning_status'] ?></small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">No morning shift</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['afternoon_time_in'] || $record['afternoon_time_out']): ?>
                                                <i class="bi bi-box-arrow-in-right text-success"></i>
                                                <?= $record['afternoon_time_in'] ? date('g:i A', strtotime($record['afternoon_time_in'])) : '-' ?>
                                                <br>
                                                <i class="bi bi-box-arrow-right text-danger"></i>
                                                <?= $record['afternoon_time_out'] ? date('g:i A', strtotime($record['afternoon_time_out'])) : '-' ?>
                                                <?php if ($record['afternoon_status']): ?>
                                                    <br><small class="badge bg-<?= $record['afternoon_status'] == 'Late' ? 'warning' : 'success' ?>"><?= $record['afternoon_status'] ?></small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">No afternoon shift</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?= number_format($record['hours_worked'], 2) ?></strong> hrs
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?= strtolower($record['attendance_status']) ?>">
                                                <?= htmlspecialchars($record['attendance_status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($record['verified_by_name']): ?>
                                                <i class="bi bi-person-check text-success"></i>
                                                <?= htmlspecialchars($record['verified_by_name']) ?>
                                                <br>
                                                <small class="text-muted">
                                                    <?= $record['verified_at'] ? date('M j, g:i A', strtotime($record['verified_at'])) : '' ?>
                                                </small>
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

        <!-- Summary Information -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="bi bi-info-circle"></i> Immersion Details</h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-2"><strong>Student ID:</strong> <?= htmlspecialchars($student['student_id'] ?? 'N/A') ?></p>
                        <p class="mb-2"><strong>Email:</strong> <?= htmlspecialchars($student['email']) ?></p>
                        <p class="mb-2"><strong>Strand:</strong> <?= htmlspecialchars($student['strand_name'] ?? 'No strand') ?></p>
                        <p class="mb-2">
                            <strong>Duration:</strong> 
                            <?= $student['start_date'] ? date('M j, Y', strtotime($student['start_date'])) : 'N/A' ?> - 
                            <?= $student['end_date'] ? date('M j, Y', strtotime($student['end_date'])) : 'N/A' ?>
                        </p>
                        <p class="mb-0"><strong>Target Hours:</strong> <?= $target_hours ?> hours</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="bi bi-graph-up"></i> Progress Overview</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Hours Completion</span>
                                <span class="fw-bold"><?= number_format($completion_percentage, 1) ?>%</span>
                            </div>
                            <div class="progress" style="height: 20px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: <?= $completion_percentage ?>%">
                                    <?= number_format($stats['total_hours'], 1) ?> / <?= $target_hours ?> hrs
                                </div>
                            </div>
                        </div>
                        <p class="mb-2">
                            <strong>Attendance Rate:</strong> 
                            <?php 
                            $total_days = $stats['present_count'] + $stats['absent_count'] + $stats['late_count'];
                            $attendance_rate = $total_days > 0 ? (($stats['present_count'] + $stats['late_count']) / $total_days) * 100 : 0;
                            ?>
                            <span class="badge bg-<?= $attendance_rate >= 90 ? 'success' : ($attendance_rate >= 75 ? 'warning' : 'danger') ?>">
                                <?= number_format($attendance_rate, 1) ?>%
                            </span>
                        </p>
                        <p class="mb-0">
                            <strong>Total Records:</strong> <?= $stats['total_records'] ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
