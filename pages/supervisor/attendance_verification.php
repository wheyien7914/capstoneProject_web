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

// Get pending attendance records
$pending_stmt = $conn->prepare("
    SELECT 
        sa.id, sa.student_id, sa.record_date,
        sa.morning_time_in, sa.morning_time_out, sa.morning_status,
        sa.afternoon_time_in, sa.afternoon_time_out, sa.afternoon_status,
        sa.supervisor_verification, sa.is_verified,
        u.firstname, u.lastname, u.student_id as student_number,
        c.company_name
    FROM student_attendance sa
    JOIN users u ON sa.student_id = u.id
    LEFT JOIN immersion_placements ip ON sa.student_id = ip.student_id AND ip.status = 'active'
    LEFT JOIN companies c ON ip.supervisor_id = c.supervisor_id
    WHERE ip.supervisor_id = ? 
        AND sa.supervisor_verification = 'Pending'
        AND sa.is_verified = 0
    ORDER BY sa.record_date DESC, sa.id DESC
");
$pending_stmt->bind_param('i', $supervisor_id);
$pending_stmt->execute();
$pending_result = $pending_stmt->get_result();
$pending_records = $pending_result->fetch_all(MYSQLI_ASSOC);
$pending_stmt->close();

// Get all students with their attendance summary for the table view
$students_stmt = $conn->prepare("
    SELECT u.id, u.firstname, u.lastname, u.student_id as student_number,
           s.strand_name,
           COUNT(DISTINCT sa.id) as total_attendance,
           SUM(CASE WHEN sa.attendance_status = 'Present' THEN 1 ELSE 0 END) as present_count,
           SUM(CASE WHEN sa.supervisor_verification = 'Pending' THEN 1 ELSE 0 END) as pending_count,
           SUM(CASE WHEN sa.attendance_status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
           SUM(CASE WHEN sa.attendance_status = 'Late' THEN 1 ELSE 0 END) as late_count,
           SUM(sa.hours_worked) as total_hours
    FROM immersion_placements ip
    JOIN users u ON ip.student_id = u.id
    LEFT JOIN strands s ON u.strand_id = s.id
    LEFT JOIN student_attendance sa ON u.id = sa.student_id
    WHERE ip.supervisor_id = ? AND ip.status = 'active'
    GROUP BY u.id
    ORDER BY u.lastname, u.firstname
");
$students_stmt->bind_param('i', $supervisor_id);
$students_stmt->execute();
$students_result = $students_stmt->get_result();
$students = $students_result->fetch_all(MYSQLI_ASSOC);
$students_stmt->close();

// Function to format time
function formatTime($time) {
    if (!$time) return '--:--';
    return substr($time, 0, 5); // HH:MM
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Verification</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <style>
        .time-badge {
            font-size: 0.85rem;
            padding: 0.35rem 0.65rem;
        }
        .shift-card {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 10px;
        }
        .verification-card {
            transition: all 0.3s ease;
        }
        .verification-card:hover {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }
        .nav-pills .nav-link {
            border-radius: 50px;
            padding: 10px 25px;
            font-weight: 500;
        }
        .nav-pills .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .table-hover tbody tr:hover {
            background-color: rgba(102, 126, 234, 0.1);
        }
    </style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h2 mb-0">Attendance Management</h1>
                <p class="text-muted">Verify attendance records and view student history</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <!-- Navigation Pills -->
        <ul class="nav nav-pills mb-4 justify-content-center" id="attendanceTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="pending-tab" data-bs-toggle="pill" data-bs-target="#pending-verification" type="button" role="tab">
                    <i class="bi bi-clock-history"></i> Pending Verification
                    <?php if (count($pending_records) > 0): ?>
                        <span class="badge bg-danger ms-2"><?= count($pending_records) ?></span>
                    <?php endif; ?>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="students-tab" data-bs-toggle="pill" data-bs-target="#students-list" type="button" role="tab">
                    <i class="bi bi-people"></i> Students Attendance History
                </button>
            </li>
        </ul>

        <div class="tab-content" id="attendanceTabContent">
            <!-- Pending Verification Tab -->
            <div class="tab-pane fade show active" id="pending-verification" role="tabpanel">
                <?php if (empty($pending_records)): ?>
                    <div class="card shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-check-circle text-success" style="font-size: 4rem;"></i>
                            <h3 class="mt-3">All Caught Up!</h3>
                            <p class="text-muted">No pending attendance verifications at this time.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Mark Present:</strong> Confirms student's time records and counts toward their hours.<br>
                        <strong>Mark Absent:</strong> Rejects the student's claims and deletes all time records for that day.
                    </div>

                    <div class="row">
                        <?php foreach ($pending_records as $record): ?>
                            <?php
                                $hasMorningData = !empty($record['morning_time_in']) || !empty($record['morning_time_out']);
                                $hasAfternoonData = !empty($record['afternoon_time_in']) || !empty($record['afternoon_time_out']);
                                $hasAnyData = $hasMorningData || $hasAfternoonData;
                                $studentName = htmlspecialchars($record['firstname'] . ' ' . $record['lastname']);
                                $formattedDate = date('M d, Y', strtotime($record['record_date']));
                            ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card verification-card shadow-sm h-100">
                                    <div class="card-header bg-primary text-white">
                                        <h5 class="mb-0"><?= $studentName ?></h5>
                                        <small><?= htmlspecialchars($record['student_number']) ?></small>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <small class="text-muted">
                                                <i class="bi bi-calendar"></i> <?= $formattedDate ?>
                                            </small>
                                            <?php if (!empty($record['company_name'])): ?>
                                                <br><small class="text-primary">
                                                    <i class="bi bi-building"></i> <?= htmlspecialchars($record['company_name']) ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($hasAnyData): ?>
                                            <!-- Morning Shift -->
                                            <?php if ($hasMorningData): ?>
                                                <div class="shift-card">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <strong class="text-primary">
                                                            <i class="bi bi-sunrise"></i> Morning Shift
                                                        </strong>
                                                        <?php if ($record['morning_status']): ?>
                                                            <span class="badge time-badge <?= $record['morning_status'] === 'Late' ? 'bg-warning' : 'bg-success' ?>">
                                                                <?= htmlspecialchars($record['morning_status']) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="d-flex justify-content-between small">
                                                        <span>In: <strong><?= formatTime($record['morning_time_in']) ?></strong></span>
                                                        <span>Out: <strong><?= formatTime($record['morning_time_out']) ?></strong></span>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Afternoon Shift -->
                                            <?php if ($hasAfternoonData): ?>
                                                <div class="shift-card">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <strong class="text-info">
                                                            <i class="bi bi-sunset"></i> Afternoon Shift
                                                        </strong>
                                                        <?php if ($record['afternoon_status']): ?>
                                                            <span class="badge time-badge <?= $record['afternoon_status'] === 'Late' ? 'bg-warning' : 'bg-success' ?>">
                                                                <?= htmlspecialchars($record['afternoon_status']) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="d-flex justify-content-between small">
                                                        <span>In: <strong><?= formatTime($record['afternoon_time_in']) ?></strong></span>
                                                        <span>Out: <strong><?= formatTime($record['afternoon_time_out']) ?></strong></span>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="alert alert-warning">
                                                <i class="bi bi-exclamation-triangle"></i> No time records submitted
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-footer bg-white">
                                        <div class="d-grid gap-2">
                                            <button class="btn btn-danger" 
                                                    onclick="verifyAttendance(<?= $record['id'] ?>, 'Absent', '<?= $studentName ?>')">
                                                <i class="bi bi-x-circle"></i> Mark Absent
                                            </button>
                                            <button class="btn btn-success" 
                                                    onclick="verifyAttendance(<?= $record['id'] ?>, 'Present', '<?= $studentName ?>')"
                                                    <?= !$hasAnyData ? 'disabled' : '' ?>>
                                                <i class="bi bi-check-circle"></i> Mark Present
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Students Attendance History Tab -->
            <div class="tab-pane fade" id="students-list" role="tabpanel">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-people"></i> My Students - Attendance Overview</h5>
                            <div class="d-flex align-items-center">
                                <input type="text" 
                                       id="studentSearchInput" 
                                       class="form-control form-control-sm" 
                                       placeholder="Search students..."
                                       style="width: 250px;">
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($students)): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> No students assigned to you yet.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle" id="studentsTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Student Name</th>
                                            <th>Student ID</th>
                                            <th>Strand</th>
                                            <th class="text-center">Total Days</th>
                                            <th class="text-center">Present</th>
                                            <th class="text-center">Late</th>
                                            <th class="text-center">Absent</th>
                                            <th class="text-center">Pending</th>
                                            <th class="text-center">Total Hours</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $index => $student): ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?></strong>
                                                </td>
                                                <td><?= htmlspecialchars($student['student_number']) ?></td>
                                                <td>
                                                    <span class="badge bg-info"><?= htmlspecialchars($student['strand_name'] ?? 'N/A') ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-secondary"><?= $student['total_attendance'] ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-success"><?= $student['present_count'] ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-warning text-dark"><?= $student['late_count'] ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-danger"><?= $student['absent_count'] ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($student['pending_count'] > 0): ?>
                                                        <span class="badge bg-warning text-dark">
                                                            <i class="bi bi-exclamation-circle"></i> <?= $student['pending_count'] ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <strong class="text-primary"><?= number_format($student['total_hours'] ?? 0, 1) ?> hrs</strong>
                                                </td>
                                                <td class="text-center">
                                                    <a href="student_attendance_details.php?student_id=<?= $student['id'] ?>" 
                                                       class="btn btn-sm btn-outline-primary"
                                                       title="View Attendance History">
                                                        <i class="bi bi-eye"></i> View History
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- No results message (hidden by default) -->
                            <div id="noResultsMessage" class="alert alert-warning text-center" style="display: none;">
                                <i class="bi bi-search"></i> No students found matching your search.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
<script>
// Search functionality for students table
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('studentSearchInput');
    const studentsTable = document.getElementById('studentsTable');
    const noResultsMessage = document.getElementById('noResultsMessage');
    
    if (searchInput && studentsTable) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const tableRows = studentsTable.querySelectorAll('tbody tr');
            let visibleCount = 0;
            
            tableRows.forEach(function(row) {
                const studentName = row.cells[1].textContent.toLowerCase();
                const studentId = row.cells[2].textContent.toLowerCase();
                const strand = row.cells[3].textContent.toLowerCase();
                
                // Search in name, student ID, and strand
                if (studentName.includes(searchTerm) || 
                    studentId.includes(searchTerm) || 
                    strand.includes(searchTerm)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Show/hide no results message
            if (noResultsMessage) {
                if (visibleCount === 0 && searchTerm !== '') {
                    noResultsMessage.style.display = 'block';
                    studentsTable.style.display = 'none';
                } else {
                    noResultsMessage.style.display = 'none';
                    studentsTable.style.display = 'table';
                }
            }
        });
        
        // Clear search on tab change
        const studentTab = document.getElementById('students-tab');
        if (studentTab) {
            studentTab.addEventListener('click', function() {
                searchInput.value = '';
                const event = new Event('keyup');
                searchInput.dispatchEvent(event);
            });
        }
    }
});

async function verifyAttendance(recordId, status, studentName) {
    const message = status === 'Absent' 
        ? `Mark ${studentName} as ABSENT?\n\nThis will DELETE all time records for this day and mark the student absent.`
        : `Mark ${studentName} as PRESENT?\n\nThis will confirm their time records as valid.`;
    
    if (!confirm(message)) {
        return;
    }
    
    try {
        const response = await fetch('verify_attendance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                record_id: recordId,
                verification_status: status,
                remarks: status === 'Absent' ? 'Not present at workplace' : 'Verified present'
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert(result.message || `Attendance marked as ${status}`);
            window.location.reload();
        } else {
            alert('Error: ' + (result.message || 'Failed to verify attendance'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    }
}
</script>
</body>
</html>
