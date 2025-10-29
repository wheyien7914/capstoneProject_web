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

// Handle verification action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_attendance'])) {
    $attendance_id = intval($_POST['attendance_id']);
    $new_status = $_POST['status'];
    $remarks = $_POST['remarks'] ?? '';
    
    $update_stmt = $conn->prepare("
        UPDATE student_attendance 
        SET attendance_status = ?, remarks = ?, verified_by = ?, verified_at = NOW()
        WHERE id = ?
    ");
    $update_stmt->bind_param('ssii', $new_status, $remarks, $supervisor_id, $attendance_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_message'] = "Attendance verified successfully!";
    } else {
        $_SESSION['error_message'] = "Failed to verify attendance.";
    }
    $update_stmt->close();
    
    header('Location: student_verification.php');
    exit();
}

// Get students assigned to this supervisor with their attendance
$students_stmt = $conn->prepare("
    SELECT u.id, u.firstname, u.lastname, u.email, u.contact_number,
           s.strand_name,
           ip.start_date, ip.end_date,
           COUNT(DISTINCT sa.id) as total_attendance,
           SUM(CASE WHEN sa.attendance_status = 'Present' THEN 1 ELSE 0 END) as present_count,
           SUM(CASE WHEN sa.supervisor_verification = 'Pending' THEN 1 ELSE 0 END) as pending_count,
           SUM(CASE WHEN sa.attendance_status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
           SUM(sa.hours_worked) as total_hours
    FROM immersion_placements ip
    JOIN users u ON ip.student_id = u.id
    LEFT JOIN strands s ON u.strand_id = s.id
    LEFT JOIN student_attendance sa ON u.id = sa.student_id
    WHERE ip.supervisor_id = ?
    GROUP BY u.id
    ORDER BY u.lastname, u.firstname
");
$students_stmt->bind_param('i', $supervisor_id);
$students_stmt->execute();
$students_result = $students_stmt->get_result();
$students = [];
while ($row = $students_result->fetch_assoc()) {
    $students[] = $row;
}
$students_stmt->close();

// Get pending attendance records for verification
$pending_stmt = $conn->prepare("
    SELECT sa.*, u.firstname, u.lastname, u.id as student_id
    FROM student_attendance sa
    JOIN immersion_placements ip ON sa.student_id = ip.student_id
    JOIN users u ON sa.student_id = u.id
    WHERE ip.supervisor_id = ? 
      AND sa.supervisor_verification = 'Pending'
    ORDER BY sa.record_date DESC, sa.created_at DESC
");
$pending_stmt->bind_param('i', $supervisor_id);
$pending_stmt->execute();
$pending_result = $pending_stmt->get_result();
$pending_records = [];
while ($row = $pending_result->fetch_assoc()) {
    $pending_records[] = $row;
}
$pending_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Verification - Supervisor Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <style>
        .student-card {
            transition: all 0.3s ease;
        }
        .student-card:hover {
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important;
            transform: translateY(-2px);
        }
        .badge-pending { background-color: #ffc107; color: #000; }
        .badge-present { background-color: #198754; }
        .badge-absent { background-color: #dc3545; }
    </style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h2">
                <i class="bi bi-calendar-check"></i> Student Verification
            </h1>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?= $_SESSION['success_message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?= $_SESSION['error_message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Pending Attendance Verification -->
        <?php if (!empty($pending_records)): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0">
                    <i class="bi bi-exclamation-circle"></i> Pending Attendance Verification
                    <span class="badge bg-dark float-end"><?= count($pending_records) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info mb-3">
                    <i class="bi bi-info-circle"></i> 
                    <strong>Note:</strong> These are attendance records where students have clocked out and are ready for your verification.
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Date</th>
                                <th>Morning Shift</th>
                                <th>Afternoon Shift</th>
                                <th>Hours</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_records as $record): ?>
                                <tr>
                                    <td><?= htmlspecialchars($record['firstname'] . ' ' . $record['lastname']) ?></td>
                                    <td><?= date('M j, Y', strtotime($record['record_date'])) ?></td>
                                    <td>
                                        <?php if ($record['morning_time_in'] || $record['morning_time_out']): ?>
                                            <?= $record['morning_time_in'] ? date('g:i A', strtotime($record['morning_time_in'])) : '-' ?> - 
                                            <?= $record['morning_time_out'] ? date('g:i A', strtotime($record['morning_time_out'])) : '-' ?>
                                            <br><small class="badge bg-<?= $record['morning_status'] == 'Late' ? 'warning' : 'success' ?>"><?= $record['morning_status'] ?? '-' ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($record['afternoon_time_in'] || $record['afternoon_time_out']): ?>
                                            <?= $record['afternoon_time_in'] ? date('g:i A', strtotime($record['afternoon_time_in'])) : '-' ?> - 
                                            <?= $record['afternoon_time_out'] ? date('g:i A', strtotime($record['afternoon_time_out'])) : '-' ?>
                                            <br><small class="badge bg-<?= $record['afternoon_status'] == 'Late' ? 'warning' : 'success' ?>"><?= $record['afternoon_status'] ?? '-' ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= number_format($record['hours_worked'], 2) ?> hrs</td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-primary" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#verifyModal<?= $record['id'] ?>">
                                            <i class="bi bi-check-circle"></i> Verify
                                        </button>

                                        <!-- Verification Modal -->
                                        <div class="modal fade" id="verifyModal<?= $record['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form method="POST" action="">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Verify Attendance</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <input type="hidden" name="attendance_id" value="<?= $record['id'] ?>">
                                                            
                                                            <p><strong>Student:</strong> <?= htmlspecialchars($record['firstname'] . ' ' . $record['lastname']) ?></p>
                                                            <p><strong>Date:</strong> <?= date('F j, Y', strtotime($record['record_date'])) ?></p>
                                                            <p><strong>Hours:</strong> <?= number_format($record['hours_worked'], 2) ?> hours</p>

                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Status:</label>
                                                                <select name="status" class="form-select" required>
                                                                    <option value="Present">Present</option>
                                                                    <option value="Absent">Absent</option>
                                                                    <option value="Late">Late</option>
                                                                </select>
                                                            </div>

                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Remarks (Optional):</label>
                                                                <textarea name="remarks" class="form-control" rows="3"><?= htmlspecialchars($record['remarks'] ?? '') ?></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" name="verify_attendance" class="btn btn-success">
                                                                <i class="bi bi-check-circle"></i> Verify
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="alert alert-success mb-4">
            <i class="bi bi-check-circle"></i> 
            <strong>All Caught Up!</strong> No pending attendance verifications at the moment. Records will appear here when students clock out.
        </div>
        <?php endif; ?>

        <!-- Students Overview -->
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-people"></i> My Students - Attendance History</h5>
            </div>
            <div class="card-body">
                <?php if (empty($students)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> No students assigned to you yet.
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($students as $student): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card student-card border-start border-primary border-4">
                                    <div class="card-body">
                                        <h5 class="card-title">
                                            <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?>
                                        </h5>
                                        <p class="text-muted small mb-3">
                                            <i class="bi bi-mortarboard"></i> <?= htmlspecialchars($student['strand_name'] ?? 'No strand') ?>
                                        </p>
                                        
                                        <div class="mb-3">
                                            <h6 class="text-muted mb-2">Attendance Summary</h6>
                                            <div class="row g-2">
                                                <div class="col-4">
                                                    <div class="text-center p-2 bg-light rounded">
                                                        <div class="fs-5 fw-bold text-success"><?= $student['present_count'] ?></div>
                                                        <small class="text-muted">Present</small>
                                                    </div>
                                                </div>
                                                <div class="col-4">
                                                    <div class="text-center p-2 bg-light rounded">
                                                        <div class="fs-5 fw-bold text-danger"><?= $student['absent_count'] ?></div>
                                                        <small class="text-muted">Absent</small>
                                                    </div>
                                                </div>
                                                <div class="col-4">
                                                    <div class="text-center p-2 bg-light rounded">
                                                        <div class="fs-5 fw-bold text-primary"><?= $student['total_attendance'] ?></div>
                                                        <small class="text-muted">Total Days</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <p class="mb-1">
                                                <i class="bi bi-clock-history text-primary"></i> 
                                                <strong>Total Hours:</strong> 
                                                <span class="text-primary fw-bold"><?= number_format($student['total_hours'] ?? 0, 2) ?> hrs</span>
                                            </p>
                                            <p class="mb-0 small text-muted">
                                                <i class="bi bi-calendar-range"></i>
                                                <?= $student['start_date'] ? date('M j', strtotime($student['start_date'])) : 'N/A' ?> - 
                                                <?= $student['end_date'] ? date('M j, Y', strtotime($student['end_date'])) : 'N/A' ?>
                                            </p>
                                        </div>

                                        <?php if ($student['pending_count'] > 0): ?>
                                        <div class="alert alert-warning py-2 mb-2">
                                            <i class="bi bi-exclamation-triangle"></i> 
                                            <small><strong><?= $student['pending_count'] ?></strong> record(s) awaiting verification above</small>
                                        </div>
                                        <?php endif; ?>

                                        <div class="mt-2">
                                            <a href="student_attendance_details.php?student_id=<?= $student['id'] ?>" class="btn btn-sm btn-outline-primary w-100">
                                                <i class="bi bi-eye"></i> View Attendance History
                                            </a>
                                        </div>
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

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
