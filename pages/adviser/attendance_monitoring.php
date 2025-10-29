<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
$conn = getDBConnection();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdviser();

$adviser_id = $_SESSION['user_id'];

// Get adviser information first
$adviser_info = $conn->query("SELECT * FROM users WHERE id = $adviser_id")->fetch_assoc();
$adviser_strand_id = $adviser_info['strand_id'] ?? null;

// Handle filters
$date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$student_filter = isset($_GET['student']) ? $_GET['student'] : '';

// Check if adviser has a strand assigned
if (!$adviser_strand_id) {
    $attendance_records = [];
    $stats = ['total_students' => 0, 'present_count' => 0, 'absent_count' => 0, 'late_count' => 0, 'pending_count' => 0];
} else {
    // Get attendance records for students assigned to this adviser through immersion placements
    $sql = "SELECT sa.*, u.firstname, u.lastname, u.student_id, u.contact_number,
        s.strand_name, p.status as placement_status,
        sup.firstname as supervisor_fname, sup.lastname as supervisor_lname, c.company_name,
        sa.hours_worked AS hours_rendered
        FROM student_attendance sa
        INNER JOIN users u ON sa.student_id = u.id
        INNER JOIN immersion_placements p ON u.id = p.student_id
        LEFT JOIN strands s ON u.strand_id = s.id
        LEFT JOIN users sup ON p.supervisor_id = sup.id
        LEFT JOIN companies c ON sup.id = c.supervisor_id
        WHERE p.adviser_id = ? AND sa.record_date = ?";

    $params = [$adviser_id, $date_filter];
    $types = 'is';

    if ($status_filter) {
        $sql .= " AND sa.attendance_status = ?";
        $params[] = $status_filter;
        $types .= 's';
    }

    if ($student_filter) {
        $sql .= " AND (u.firstname LIKE ? OR u.lastname LIKE ? OR u.student_id LIKE ? OR c.company_name LIKE ?)";
        $search_param = "%$student_filter%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= 'ssss';
    }

    $sql .= " ORDER BY sa.created_at ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $attendance_records = $stmt->get_result();

    // Get attendance statistics for assigned students
    $stats_sql = "SELECT 
        COUNT(*) as total_students,
        SUM(CASE WHEN sa.attendance_status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN sa.attendance_status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN sa.attendance_status = 'Late' THEN 1 ELSE 0 END) as late_count,
        SUM(CASE WHEN sa.attendance_status = 'Pending' THEN 1 ELSE 0 END) as pending_count
        FROM student_attendance sa
        INNER JOIN users u ON sa.student_id = u.id
        INNER JOIN immersion_placements p ON u.id = p.student_id
        WHERE p.adviser_id = ? AND sa.record_date = ?";

    $stats_stmt = $conn->prepare($stats_sql);
    $stats_stmt->bind_param('is', $adviser_id, $date_filter);
    $stats_stmt->execute();
    $stats = $stats_stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Monitoring | School Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <style>
        .attendance-card {
            transition: transform 0.2s;
        }
        .attendance-card:hover {
            transform: translateY(-2px);
        }
        .status-present { border-left: 4px solid #198754; }
        .status-absent { border-left: 4px solid #dc3545; }
        .status-late { border-left: 4px solid #ffc107; }
        .status-pending { border-left: 4px solid #6c757d; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="main-content" id="mainContent">
        <main>
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
                    <h1 class="h2 mb-0">Attendance Monitoring</h1>
                </div>

                <?php if (!$adviser_strand_id): ?>
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <strong>No Strand Assigned!</strong> You don't have a strand assigned yet.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filter Attendance</h5>
                    </div>
                    <div class="card-body">
                        <form method="get" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($date_filter) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="">All Status</option>
                                    <option value="Present" <?= $status_filter === 'Present' ? 'selected' : '' ?>>Present</option>
                                    <option value="Absent" <?= $status_filter === 'Absent' ? 'selected' : '' ?>>Absent</option>
                                    <option value="Late" <?= $status_filter === 'Late' ? 'selected' : '' ?>>Late</option>
                                    <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Search Student</label>
                                <input type="text" name="student" class="form-control" placeholder="Search by name, ID, or company" value="<?= htmlspecialchars($student_filter) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-search"></i> Filter
                                    </button>
                                    <a href="attendance_monitoring.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-repeat"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card attendance-card status-present">
                            <div class="card-body text-center">
                                <i class="bi bi-check-circle-fill text-success fs-1"></i>
                                <h3 class="mt-2"><?= $stats['present_count'] ?? 0 ?></h3>
                                <p class="text-muted mb-0">Present</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card attendance-card status-absent">
                            <div class="card-body text-center">
                                <i class="bi bi-x-circle-fill text-danger fs-1"></i>
                                <h3 class="mt-2"><?= $stats['absent_count'] ?? 0 ?></h3>
                                <p class="text-muted mb-0">Absent</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card attendance-card status-late">
                            <div class="card-body text-center">
                                <i class="bi bi-clock-fill text-warning fs-1"></i>
                                <h3 class="mt-2"><?= $stats['late_count'] ?? 0 ?></h3>
                                <p class="text-muted mb-0">Late</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card attendance-card status-pending">
                            <div class="card-body text-center">
                                <i class="bi bi-hourglass-split text-secondary fs-1"></i>
                                <h3 class="mt-2"><?= $stats['pending_count'] ?? 0 ?></h3>
                                <p class="text-muted mb-0">Pending</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Attendance Records -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Attendance Records - <?= date('F j, Y', strtotime($date_filter)) ?></h5>
                        <span class="badge bg-primary"><?= $stats['total_students'] ?? 0 ?> Students</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Student Info</th>
                                        <th>Company/Placement</th>
                                        <th>Clock In/Out Times</th>
                                        <th>Status</th>
                                        <th>Hours</th>
                                        <th>Remarks</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if ($attendance_records && $attendance_records->num_rows > 0): ?>
                                    <?php while ($record = $attendance_records->fetch_assoc()): ?>
                                        <tr class="status-<?= strtolower($record['attendance_status']) ?>">
                                            <td>
                                                <div>
                                                    <strong><?= htmlspecialchars($record['firstname'] . ' ' . $record['lastname']) ?></strong>
                                                    <br><small class="text-muted">ID: <?= htmlspecialchars($record['student_id']) ?></small>
                                                    <br><small class="text-info"><?= htmlspecialchars($record['strand_name'] ?: 'No strand') ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?= htmlspecialchars($record['company_name'] ?: 'No company assigned') ?></strong>
                                                    <br><small class="text-muted">
                                                        <span class="badge bg-<?= $record['placement_status'] === 'active' ? 'success' : ($record['placement_status'] === 'planned' ? 'warning' : 'secondary') ?>">
                                                            <?= ucfirst($record['placement_status'] ?: 'No placement') ?>
                                                        </span>
                                                    </small>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($record['supervisor_verification'] === 'Absent'): ?>
                                                    <div class="text-center text-muted">
                                                        <i class="bi bi-x-circle"></i>
                                                        <br><small>Marked Absent</small>
                                                    </div>
                                                <?php else: ?>
                                                    <?php if ($record['morning_time_in'] || $record['morning_time_out']): ?>
                                                        <div class="mb-2">
                                                            <small class="text-muted d-block"><strong>Morning:</strong></small>
                                                            <small>
                                                                In: <?= $record['morning_time_in'] ? '<strong>' . date('g:i A', strtotime($record['morning_time_in'])) . '</strong>' : '<span class="text-muted">—</span>' ?>
                                                                <br>Out: <?= $record['morning_time_out'] ? '<strong>' . date('g:i A', strtotime($record['morning_time_out'])) . '</strong>' : '<span class="text-muted">—</span>' ?>
                                                                <?php if ($record['morning_status']): ?>
                                                                    <br><span class="badge bg-<?= $record['morning_status'] == 'Late' ? 'warning text-dark' : 'success' ?>"><?= $record['morning_status'] ?></span>
                                                                <?php endif; ?>
                                                            </small>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($record['afternoon_time_in'] || $record['afternoon_time_out']): ?>
                                                        <div>
                                                            <small class="text-muted d-block"><strong>Afternoon:</strong></small>
                                                            <small>
                                                                In: <?= $record['afternoon_time_in'] ? '<strong>' . date('g:i A', strtotime($record['afternoon_time_in'])) . '</strong>' : '<span class="text-muted">—</span>' ?>
                                                                <br>Out: <?= $record['afternoon_time_out'] ? '<strong>' . date('g:i A', strtotime($record['afternoon_time_out'])) . '</strong>' : '<span class="text-muted">—</span>' ?>
                                                                <?php if ($record['afternoon_status']): ?>
                                                                    <br><span class="badge bg-<?= $record['afternoon_status'] == 'Late' ? 'warning text-dark' : 'success' ?>"><?= $record['afternoon_status'] ?></span>
                                                                <?php endif; ?>
                                                            </small>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!$record['morning_time_in'] && !$record['afternoon_time_in']): ?>
                                                        <span class="text-muted">No clock-in data</span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                $verif_status = $record['supervisor_verification'] ?? 'Pending';
                                                $verif_color = $verif_status === 'Present' ? 'success' : ($verif_status === 'Absent' ? 'danger' : 'warning text-dark');
                                                ?>
                                                <span class="badge bg-<?= $verif_color ?>">
                                                    <?= htmlspecialchars($verif_status) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?= number_format($record['hours_rendered'], 2) ?></strong> hrs
                                            </td>
                                            <td><?= htmlspecialchars($record['remarks'] ?? '—') ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="viewDetails(<?= $record['id'] ?>)">
                                                    <i class="bi bi-eye"></i> View
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                            <?php if (!$adviser_strand_id): ?>
                                                <h5>No Strand Assigned</h5>
                                                <p>You don't have a strand assigned yet. Contact the administrator to get assigned to a strand and manage students.</p>
                                            <?php else: ?>
                                                <h5>No Attendance Records Found</h5>
                                                <p>No attendance records found for the selected date and filters. Try adjusting your search criteria.</p>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
        </main>
    </div>

    <!-- Detail Modal -->
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Attendance Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalContent">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>
    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
    <script>
        async function viewDetails(recordId) {
            const modal = new bootstrap.Modal(document.getElementById('detailModal'));
            const modalContent = document.getElementById('modalContent');
            
            modal.show();
            
            try {
                const response = await fetch(`get_attendance_detail.php?id=${recordId}`);
                const data = await response.json();
                
                if (data.error) {
                    modalContent.innerHTML = `<div class="alert alert-danger">${data.error}</div>`;
                    return;
                }
                
                const record = data.record;
                const isAbsent = record.supervisor_verification === 'Absent';
                
                modalContent.innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Student Information</h6>
                            <p><strong>Name:</strong> ${record.firstname} ${record.lastname}</p>
                            <p><strong>Student ID:</strong> ${record.student_id}</p>
                            <p><strong>Contact:</strong> ${record.contact_number || '—'}</p>
                            <p><strong>Strand:</strong> ${record.strand_name || '—'}</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Placement Information</h6>
                            <p><strong>Company:</strong> ${record.company_name || '—'}</p>
                            <p><strong>Supervisor:</strong> ${record.supervisor_fname || ''} ${record.supervisor_lname || ''}</p>
                            <p><strong>Date:</strong> ${new Date(record.record_date).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })}</p>
                        </div>
                    </div>
                    <hr>
                    ${isAbsent ? `
                        <div class="alert alert-danger">
                            <i class="bi bi-x-circle"></i> <strong>Marked Absent by Supervisor</strong>
                            <p class="mb-0 mt-2">This student was marked as absent. All time records have been removed.</p>
                        </div>
                    ` : `
                        <h6 class="text-muted mb-3">Time Records</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <strong>Morning Shift</strong>
                                    </div>
                                    <div class="card-body">
                                        ${record.morning_time_in || record.morning_time_out ? `
                                            <p><strong>Time In:</strong> ${record.morning_time_in ? new Date('2000-01-01 ' + record.morning_time_in).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }) : '—'}</p>
                                            <p><strong>Time Out:</strong> ${record.morning_time_out ? new Date('2000-01-01 ' + record.morning_time_out).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }) : '—'}</p>
                                            <p class="mb-0"><strong>Status:</strong> <span class="badge bg-${record.morning_status === 'Late' ? 'warning text-dark' : 'success'}">${record.morning_status || '—'}</span></p>
                                        ` : '<p class="text-muted mb-0">No morning shift data</p>'}
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <strong>Afternoon Shift</strong>
                                    </div>
                                    <div class="card-body">
                                        ${record.afternoon_time_in || record.afternoon_time_out ? `
                                            <p><strong>Time In:</strong> ${record.afternoon_time_in ? new Date('2000-01-01 ' + record.afternoon_time_in).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }) : '—'}</p>
                                            <p><strong>Time Out:</strong> ${record.afternoon_time_out ? new Date('2000-01-01 ' + record.afternoon_time_out).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }) : '—'}</p>
                                            <p class="mb-0"><strong>Status:</strong> <span class="badge bg-${record.afternoon_status === 'Late' ? 'warning text-dark' : 'success'}">${record.afternoon_status || '—'}</span></p>
                                        ` : '<p class="text-muted mb-0">No afternoon shift data</p>'}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `}
                    <hr>
                    <div class="row">
                        <div class="col-md-4">
                            <p><strong>Hours Worked:</strong> ${parseFloat(record.hours_worked || 0).toFixed(2)} hrs</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>Overall Status:</strong> <span class="badge bg-${record.attendance_status === 'Present' ? 'success' : (record.attendance_status === 'Late' ? 'warning text-dark' : 'danger')}">${record.attendance_status}</span></p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>Verification:</strong> <span class="badge bg-${record.supervisor_verification === 'Present' ? 'success' : (record.supervisor_verification === 'Absent' ? 'danger' : 'warning text-dark')}">${record.supervisor_verification || 'Pending'}</span></p>
                        </div>
                    </div>
                    ${record.remarks ? `
                        <div class="alert alert-info">
                            <strong>Remarks:</strong> ${record.remarks}
                        </div>
                    ` : ''}
                    ${record.verified_at ? `
                        <small class="text-muted">Verified on ${new Date(record.verified_at).toLocaleString()}</small>
                    ` : ''}
                `;
            } catch (error) {
                modalContent.innerHTML = `<div class="alert alert-danger">Failed to load details: ${error.message}</div>`;
            }
        }
    </script>
</body>
</html>
