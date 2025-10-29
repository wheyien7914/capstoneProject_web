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

// Get supervisor information
$stmt = $conn->prepare("
    SELECT u.*, c.company_name, c.company_address, c.capacity as company_capacity 
    FROM users u 
    LEFT JOIN companies c ON u.id = c.supervisor_id 
    WHERE u.id = ?
");
$stmt->bind_param('i', $supervisor_id);
$stmt->execute();
$result = $stmt->get_result();
$supervisor = $result->fetch_assoc();
$stmt->close();

// Get students count
$students_stmt = $conn->prepare("
    SELECT COUNT(*) as total_students
    FROM immersion_placements ip
    WHERE ip.supervisor_id = ? AND ip.status = 'active'
");
$students_stmt->bind_param('i', $supervisor_id);
$students_stmt->execute();
$students_result = $students_stmt->get_result();
$student_count = $students_result->fetch_assoc()['total_students'];
$students_stmt->close();

// Get attendance statistics
$attendance_stats = [];
$attendance_query = $conn->prepare("
    SELECT 
        COUNT(*) as total_records,
        SUM(CASE WHEN sa.attendance_status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN sa.attendance_status = 'Late' THEN 1 ELSE 0 END) as late_count,
        SUM(CASE WHEN sa.attendance_status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN sa.supervisor_verification = 'Pending' THEN 1 ELSE 0 END) as pending_count,
        COALESCE(SUM(sa.hours_worked), 0) as total_hours
    FROM student_attendance sa
    JOIN immersion_placements ip ON sa.student_id = ip.student_id
    WHERE ip.supervisor_id = ?
");
$attendance_query->bind_param('i', $supervisor_id);
$attendance_query->execute();
$attendance_result = $attendance_query->get_result();
$attendance_stats = $attendance_result->fetch_assoc();
$attendance_query->close();

// Calculate attendance rate
$attendance_rate = 0;
if ($attendance_stats['total_records'] > 0) {
    $attendance_rate = round(($attendance_stats['present_count'] / $attendance_stats['total_records']) * 100, 1);
}

// Get task statistics
$task_stats = [];
$task_query = $conn->prepare("
    SELECT 
        COUNT(*) as total_tasks,
        SUM(CASE WHEN stt.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
        SUM(CASE WHEN stt.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_tasks,
        SUM(CASE WHEN stt.supervisor_remarks IS NOT NULL AND stt.supervisor_remarks != '' THEN 1 ELSE 0 END) as tasks_with_remarks
    FROM student_task_tracking stt
    JOIN immersion_placements ip ON stt.student_id = ip.student_id
    WHERE ip.supervisor_id = ?
");
$task_query->bind_param('i', $supervisor_id);
$task_query->execute();
$task_result = $task_query->get_result();
$task_stats = $task_result->fetch_assoc();
$task_query->close();

// Calculate task completion rate
$task_completion_rate = 0;
if ($task_stats['total_tasks'] > 0) {
    $task_completion_rate = round(($task_stats['completed_tasks'] / $task_stats['total_tasks']) * 100, 1);
}

// Get evaluation statistics
$evaluation_query = $conn->prepare("
    SELECT 
        COUNT(*) as total_evaluations,
        COALESCE(AVG(we.grade_equivalent), 0) as average_grade,
        SUM(CASE WHEN we.status = 'submitted' THEN 1 ELSE 0 END) as pending_evaluations
    FROM work_immersion_evaluations we
    JOIN immersion_placements ip ON we.student_id = ip.student_id
    WHERE ip.supervisor_id = ?
");
$evaluation_query->bind_param('i', $supervisor_id);
$evaluation_query->execute();
$evaluation_result = $evaluation_query->get_result();
$evaluation_stats = $evaluation_result->fetch_assoc();
$evaluation_query->close();

// Get recent attendance (last 7 days)
$recent_attendance_query = $conn->prepare("
    SELECT 
        sa.record_date,
        COUNT(DISTINCT sa.student_id) as student_count,
        SUM(CASE WHEN sa.attendance_status = 'Present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN sa.attendance_status = 'Late' THEN 1 ELSE 0 END) as late,
        SUM(CASE WHEN sa.attendance_status = 'Absent' THEN 1 ELSE 0 END) as absent
    FROM student_attendance sa
    JOIN immersion_placements ip ON sa.student_id = ip.student_id
    WHERE ip.supervisor_id = ? 
    AND sa.record_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY sa.record_date
    ORDER BY sa.record_date ASC
");
$recent_attendance_query->bind_param('i', $supervisor_id);
$recent_attendance_query->execute();
$recent_attendance_result = $recent_attendance_query->get_result();
$recent_attendance = [];
while ($row = $recent_attendance_result->fetch_assoc()) {
    $recent_attendance[] = $row;
}
$recent_attendance_query->close();

// Get pending attendance count (for backward compatibility)
$pending_count = $attendance_stats['pending_count'];

// Get working hours schedule
$working_hours_stmt = $conn->prepare("
    SELECT * FROM working_hours_schedule 
    WHERE supervisor_id = ? AND is_active = 1 
    LIMIT 1
");
$working_hours_stmt->bind_param('i', $supervisor_id);
$working_hours_stmt->execute();
$working_hours_result = $working_hours_stmt->get_result();
$working_hours = $working_hours_result->fetch_assoc();
$working_hours_stmt->close();

// Default working hours if not set
if (!$working_hours) {
    $working_hours = [
        'morning_in' => '08:00:00',
        'morning_out' => '11:00:00',
        'afternoon_in' => '13:00:00',
        'afternoon_out' => '16:00:00',
        'schedule_name' => 'Default Schedule'
    ];
}

// Format time to 12-hour format for display
function formatTime12Hour($time24) {
    if (!$time24) return 'N/A';
    $timestamp = strtotime($time24);
    return date('g:i A', $timestamp);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supervisor Dashboard</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .welcome-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .metric-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border-left: 4px solid;
            height: 100%;
        }
        
        .metric-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .metric-card.students { border-left-color: #667eea; }
        .metric-card.pending { border-left-color: #ffc107; }
        .metric-card.hours { border-left-color: #28a745; }
        .metric-card.tasks { border-left-color: #17a2b8; }
        
        .metric-value {
            font-size: 2.5rem;
            font-weight: bold;
            line-height: 1;
            margin: 0.5rem 0;
        }
        
        .metric-label {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .stat-icon.blue { background: rgba(102, 126, 234, 0.1); color: #667eea; }
        .stat-icon.yellow { background: rgba(255, 193, 7, 0.1); color: #ffc107; }
        .stat-icon.green { background: rgba(40, 167, 69, 0.1); color: #28a745; }
        .stat-icon.cyan { background: rgba(23, 162, 184, 0.1); color: #17a2b8; }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin-top: 1rem;
        }
        
        .progress-bar-custom {
            height: 8px;
            border-radius: 10px;
        }
        
        .quick-action-btn {
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
    </style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-2"><i class="bi bi-person-badge"></i> Welcome, <?php echo htmlspecialchars($supervisor['firstname'] . ' ' . $supervisor['lastname']); ?>!</h2>
                    <p class="mb-1"><i class="bi bi-building"></i> <?php echo htmlspecialchars($supervisor['company_name'] ?? 'No Company Assigned'); ?></p>
                    <?php if ($supervisor['company_address']): ?>
                    <p class="mb-0"><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($supervisor['company_address']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="col-md-4 text-md-end">
                    <h4 class="mb-0"><i class="bi bi-calendar-event"></i> <?php echo date('l'); ?></h4>
                    <p class="mb-0"><?php echo date('F j, Y'); ?></p>
                </div>
            </div>
        </div>

        <!-- Key Metrics Row -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="metric-card students">
                    <div class="stat-icon blue">
                        <i class="bi bi-people"></i>
                    </div>
                    <div class="metric-value" style="color: #667eea;"><?php echo $student_count; ?></div>
                    <div class="metric-label">Active Students</div>
                    <small class="text-muted">Under your supervision</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card pending">
                    <div class="stat-icon yellow">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div class="metric-value" style="color: #ffc107;"><?php echo $pending_count; ?></div>
                    <div class="metric-label">Pending Verification</div>
                    <small class="text-muted">Attendance records to review</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card hours">
                    <div class="stat-icon green">
                        <i class="bi bi-clock"></i>
                    </div>
                    <div class="metric-value" style="color: #28a745;"><?php echo number_format($attendance_stats['total_hours'], 1); ?></div>
                    <div class="metric-label">Total Hours</div>
                    <small class="text-muted">Logged by all students</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card tasks">
                    <div class="stat-icon cyan">
                        <i class="bi bi-list-check"></i>
                    </div>
                    <div class="metric-value" style="color: #17a2b8;"><?php echo $task_completion_rate; ?>%</div>
                    <div class="metric-label">Task Completion</div>
                    <small class="text-muted"><?php echo $task_stats['completed_tasks']; ?> of <?php echo $task_stats['total_tasks']; ?> tasks done</small>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-4 mb-4">
            <!-- Attendance Trend -->
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-graph-up text-primary"></i> Attendance Trend (Last 7 Days)</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="attendanceChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Task Status Breakdown -->
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-pie-chart text-warning"></i> Task Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="taskChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics & Working Hours Row -->
        <div class="row g-4 mb-4">
            <!-- Performance Overview -->
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-bar-chart text-success"></i> Performance Overview</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Attendance Rate</label>
                            <div class="progress progress-bar-custom mb-2">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $attendance_rate; ?>%" aria-valuenow="<?php echo $attendance_rate; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <small class="text-muted"><?php echo $attendance_rate; ?>% - <?php echo $attendance_stats['present_count']; ?> present out of <?php echo $attendance_stats['total_records']; ?> records</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Task Completion Rate</label>
                            <div class="progress progress-bar-custom mb-2">
                                <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $task_completion_rate; ?>%" aria-valuenow="<?php echo $task_completion_rate; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <small class="text-muted"><?php echo $task_completion_rate; ?>% - <?php echo $task_stats['completed_tasks']; ?> of <?php echo $task_stats['total_tasks']; ?> tasks completed</small>
                        </div>

                        <?php if ($evaluation_stats['total_evaluations'] > 0): ?>
                        <hr>
                        <div class="mb-0">
                            <label class="form-label fw-bold">Average Evaluation Grade</label>
                            <div class="d-flex align-items-center">
                                <div class="fs-4 fw-bold text-primary me-3"><?php echo number_format($evaluation_stats['average_grade'], 2); ?>%</div>
                                <div>
                                    <small class="text-muted"><?php echo $evaluation_stats['total_evaluations']; ?> evaluations submitted</small>
                                    <?php if ($evaluation_stats['pending_evaluations'] > 0): ?>
                                    <br><span class="badge bg-warning"><?php echo $evaluation_stats['pending_evaluations']; ?> Pending Review</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Working Hours Schedule -->
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-clock text-info"></i> Working Hours</h5>
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#workingHoursModal">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <h6 class="text-primary"><i class="bi bi-sunrise"></i> Morning Shift</h6>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Start:</span>
                                    <strong><?php echo formatTime12Hour($working_hours['morning_in']); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>End:</span>
                                    <strong><?php echo formatTime12Hour($working_hours['morning_out']); ?></strong>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6 class="text-info"><i class="bi bi-sunset"></i> Afternoon Shift</h6>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Start:</span>
                                    <strong><?php echo formatTime12Hour($working_hours['afternoon_in']); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>End:</span>
                                    <strong><?php echo formatTime12Hour($working_hours['afternoon_out']); ?></strong>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-info alert-sm mb-0">
                            <i class="bi bi-info-circle"></i> Students can clock in 1 hour before scheduled time
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-lightning text-warning"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <a href="attendance_verification.php" class="btn btn-warning quick-action-btn w-100">
                                    <i class="bi bi-clipboard-check"></i> Verify Attendance
                                    <?php if ($pending_count > 0): ?>
                                    <span class="badge bg-danger ms-2"><?php echo $pending_count; ?></span>
                                    <?php endif; ?>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="student_verification.php" class="btn btn-primary quick-action-btn w-100">
                                    <i class="bi bi-calendar-check"></i> Student Verification
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="task_tracking.php" class="btn btn-success quick-action-btn w-100">
                                    <i class="bi bi-list-check"></i> Task Tracking
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="performance_evaluation.php" class="btn btn-info quick-action-btn w-100">
                                    <i class="bi bi-clipboard-data"></i> Evaluations
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Working Hours Modal -->
<div class="modal fade" id="workingHoursModal" tabindex="-1" aria-labelledby="workingHoursModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="workingHoursModalLabel">
                    <i class="bi bi-clock"></i> Manage Working Hours
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="workingHoursForm">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Set the daily working hours schedule for your students. They can clock in 1 hour before the scheduled time.
                    </div>

                    <!-- Schedule Name -->
                    <div class="mb-4">
                        <label for="scheduleName" class="form-label">Schedule Name</label>
                        <input type="text" class="form-control" id="scheduleName" name="schedule_name" 
                               value="<?= htmlspecialchars($working_hours['schedule_name'] ?? 'Default Schedule') ?>" required>
                    </div>

                    <!-- Morning Shift -->
                    <div class="card mb-3">
                        <div class="card-body">
                            <h6 class="text-primary mb-3"><i class="bi bi-sunrise"></i> Morning Shift</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="morningIn" class="form-label">Start Time</label>
                                    <input type="time" class="form-control" id="morningIn" name="morning_in" 
                                           value="<?= substr($working_hours['morning_in'], 0, 5) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="morningOut" class="form-label">End Time</label>
                                    <input type="time" class="form-control" id="morningOut" name="morning_out" 
                                           value="<?= substr($working_hours['morning_out'], 0, 5) ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Afternoon Shift -->
                    <div class="card mb-3">
                        <div class="card-body">
                            <h6 class="text-info mb-3"><i class="bi bi-sunset"></i> Afternoon Shift</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="afternoonIn" class="form-label">Start Time</label>
                                    <input type="time" class="form-control" id="afternoonIn" name="afternoon_in" 
                                           value="<?= substr($working_hours['afternoon_in'], 0, 5) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="afternoonOut" class="form-label">End Time</label>
                                    <input type="time" class="form-control" id="afternoonOut" name="afternoon_out" 
                                           value="<?= substr($working_hours['afternoon_out'], 0, 5) ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="errorMessage" class="alert alert-danger d-none"></div>
                    <div id="successMessage" class="alert alert-success d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveButton">
                        <i class="bi bi-check-circle"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
<script>
    // Attendance Trend Chart
    const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
    const attendanceData = <?php echo json_encode($recent_attendance); ?>;
    
    const attendanceLabels = attendanceData.map(a => {
        const date = new Date(a.record_date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    
    const presentData = attendanceData.map(a => parseInt(a.present) || 0);
    const lateData = attendanceData.map(a => parseInt(a.late) || 0);
    const absentData = attendanceData.map(a => parseInt(a.absent) || 0);
    
    new Chart(attendanceCtx, {
        type: 'bar',
        data: {
            labels: attendanceLabels,
            datasets: [
                {
                    label: 'Present',
                    data: presentData,
                    backgroundColor: 'rgba(40, 167, 69, 0.8)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 2,
                    borderRadius: 5
                },
                {
                    label: 'Late',
                    data: lateData,
                    backgroundColor: 'rgba(255, 193, 7, 0.8)',
                    borderColor: 'rgba(255, 193, 7, 1)',
                    borderWidth: 2,
                    borderRadius: 5
                },
                {
                    label: 'Absent',
                    data: absentData,
                    backgroundColor: 'rgba(220, 53, 69, 0.8)',
                    borderColor: 'rgba(220, 53, 69, 1)',
                    borderWidth: 2,
                    borderRadius: 5
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                },
                tooltip: {
                    mode: 'index',
                    intersect: false
                }
            },
            scales: {
                x: {
                    stacked: false
                },
                y: {
                    stacked: false,
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    },
                    title: {
                        display: true,
                        text: 'Number of Students'
                    }
                }
            }
        }
    });

    // Task Status Chart
    const taskCtx = document.getElementById('taskChart').getContext('2d');
    new Chart(taskCtx, {
        type: 'doughnut',
        data: {
            labels: ['Completed', 'In Progress', 'Pending'],
            datasets: [{
                data: [
                    <?php echo $task_stats['completed_tasks']; ?>,
                    <?php echo $task_stats['in_progress_tasks']; ?>,
                    <?php echo $task_stats['total_tasks'] - $task_stats['completed_tasks'] - $task_stats['in_progress_tasks']; ?>
                ],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(255, 193, 7, 0.8)',
                    'rgba(23, 162, 184, 0.8)'
                ],
                borderColor: [
                    'rgba(40, 167, 69, 1)',
                    'rgba(255, 193, 7, 1)',
                    'rgba(23, 162, 184, 1)'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            },
            cutout: '60%'
        }
    });
</script>
<script>
document.getElementById('workingHoursForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const saveButton = document.getElementById('saveButton');
    const errorMessage = document.getElementById('errorMessage');
    const successMessage = document.getElementById('successMessage');
    
    // Hide previous messages
    errorMessage.classList.add('d-none');
    successMessage.classList.add('d-none');
    
    // Validate times
    const morningIn = document.getElementById('morningIn').value;
    const morningOut = document.getElementById('morningOut').value;
    const afternoonIn = document.getElementById('afternoonIn').value;
    const afternoonOut = document.getElementById('afternoonOut').value;
    
    if (morningIn >= morningOut) {
        errorMessage.textContent = 'Morning start time must be before morning end time';
        errorMessage.classList.remove('d-none');
        return;
    }
    
    if (morningOut >= afternoonIn) {
        errorMessage.textContent = 'Morning end time must be before afternoon start time';
        errorMessage.classList.remove('d-none');
        return;
    }
    
    if (afternoonIn >= afternoonOut) {
        errorMessage.textContent = 'Afternoon start time must be before afternoon end time';
        errorMessage.classList.remove('d-none');
        return;
    }
    
    // Disable button and show loading
    saveButton.disabled = true;
    saveButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';
    
    try {
        const formData = new FormData(this);
        
        // Convert times to 24-hour format with seconds for database
        const data = {
            schedule_name: formData.get('schedule_name'),
            morning_in: morningIn + ':00',
            morning_out: morningOut + ':00',
            afternoon_in: afternoonIn + ':00',
            afternoon_out: afternoonOut + ':00'
        };
        
        const response = await fetch('save_working_hours.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            successMessage.textContent = 'Working hours updated successfully!';
            successMessage.classList.remove('d-none');
            
            // Reload page after 1 second
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            errorMessage.textContent = result.message || 'Failed to update working hours';
            errorMessage.classList.remove('d-none');
            saveButton.disabled = false;
            saveButton.innerHTML = '<i class="bi bi-check-circle"></i> Save Changes';
        }
    } catch (error) {
        console.error('Error:', error);
        errorMessage.textContent = 'An error occurred. Please try again.';
        errorMessage.classList.remove('d-none');
        saveButton.disabled = false;
        saveButton.innerHTML = '<i class="bi bi-check-circle"></i> Save Changes';
    }
});
</script>
</body>
</html>
