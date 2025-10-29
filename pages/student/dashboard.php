<?php
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';
requireStudent();

if (!isset($conn) || !$conn instanceof mysqli) { 
    $conn = getDBConnection(); 
}

$student_id = $_SESSION['user_id'];

// Get student information with strand details
$stmt = $conn->prepare("SELECT u.*, s.strand_name, s.target_hours 
                        FROM users u 
                        LEFT JOIN strands s ON u.strand_id = s.id 
                        WHERE u.id = ? AND u.user_role = 'student'");
$stmt->bind_param('i', $student_id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

// Get immersion placement details
$placement_stmt = $conn->prepare("SELECT ip.*, c.company_name, c.company_address,
                                  CONCAT(supervisor.firstname, ' ', supervisor.lastname) as supervisor_name,
                                  CONCAT(adviser.firstname, ' ', adviser.lastname) as adviser_name
                                  FROM immersion_placements ip
                                  LEFT JOIN users supervisor ON ip.supervisor_id = supervisor.id
                                  LEFT JOIN companies c ON ip.supervisor_id = c.supervisor_id
                                  LEFT JOIN users adviser ON ip.adviser_id = adviser.id
                                  WHERE ip.student_id = ?");
$placement_stmt->bind_param('i', $student_id);
$placement_stmt->execute();
$placement_result = $placement_stmt->get_result();
$placement = $placement_result->fetch_assoc();
$placement_stmt->close();

// Get attendance statistics
$attendance_stats = [];
$attendance_query = $conn->prepare("SELECT 
    COUNT(*) as total_days,
    SUM(CASE WHEN attendance_status = 'Present' THEN 1 ELSE 0 END) as present_days,
    SUM(CASE WHEN attendance_status = 'Late' THEN 1 ELSE 0 END) as late_days,
    SUM(CASE WHEN attendance_status = 'Absent' THEN 1 ELSE 0 END) as absent_days,
    COALESCE(SUM(hours_worked), 0) as total_hours
    FROM student_attendance 
    WHERE student_id = ?");
$attendance_query->bind_param('i', $student_id);
$attendance_query->execute();
$attendance_result = $attendance_query->get_result();
$attendance_stats = $attendance_result->fetch_assoc();
$attendance_query->close();

// Calculate attendance rate
$attendance_rate = 0;
if ($attendance_stats['total_days'] > 0) {
    $attendance_rate = round(($attendance_stats['present_days'] / $attendance_stats['total_days']) * 100, 1);
}

// Get task completion statistics
$task_stats = [];
$task_query = $conn->prepare("SELECT 
    COUNT(*) as total_tasks,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_tasks,
    SUM(CASE WHEN status = 'scheduled' THEN 1 ELSE 0 END) as scheduled_tasks
    FROM student_task_tracking 
    WHERE student_id = ?");
$task_query->bind_param('i', $student_id);
$task_query->execute();
$task_result = $task_query->get_result();
$task_stats = $task_result->fetch_assoc();
$task_query->close();

// Calculate task completion rate
$task_completion_rate = 0;
if ($task_stats['total_tasks'] > 0) {
    $task_completion_rate = round(($task_stats['completed_tasks'] / $task_stats['total_tasks']) * 100, 1);
}

// Get evaluation if exists
$evaluation_query = $conn->prepare("SELECT grade_equivalent, status, created_at 
                                    FROM work_immersion_evaluations 
                                    WHERE student_id = ? 
                                    ORDER BY created_at DESC 
                                    LIMIT 1");
$evaluation_query->bind_param('i', $student_id);
$evaluation_query->execute();
$evaluation_result = $evaluation_query->get_result();
$evaluation = $evaluation_result->fetch_assoc();
$evaluation_query->close();

// Get portfolio completion status
$portfolio_stmt = $conn->prepare("SELECT * FROM immersion_portfolio WHERE student_id = ?");
$portfolio_stmt->bind_param('i', $student_id);
$portfolio_stmt->execute();
$portfolio_result = $portfolio_stmt->get_result();
$portfolio = $portfolio_result->fetch_assoc();
$portfolio_stmt->close();

// Get portfolio completion percentage (from database column)
$portfolio_completion = $portfolio ? ($portfolio['completion_percentage'] ?? 0) : 0;

// Get recent attendance (last 7 days)
$recent_attendance_query = $conn->prepare("SELECT record_date, attendance_status, hours_worked, morning_status, afternoon_status
                                          FROM student_attendance 
                                          WHERE student_id = ? 
                                          ORDER BY record_date DESC 
                                          LIMIT 7");
$recent_attendance_query->bind_param('i', $student_id);
$recent_attendance_query->execute();
$recent_attendance_result = $recent_attendance_query->get_result();
$recent_attendance = [];
while ($row = $recent_attendance_result->fetch_assoc()) {
    $recent_attendance[] = $row;
}
$recent_attendance_query->close();

// Calculate hours progress
$target_hours = $student['target_hours'] ?? 80;
$hours_progress = $target_hours > 0 ? min(round(($attendance_stats['total_hours'] / $target_hours) * 100, 1), 100) : 0;

// Check if Activities 1 & 2 are completed today
$completed_today = false;
if ($portfolio && !empty($portfolio['proper_activity_1_activities_performed'])) {
    $activities = json_decode($portfolio['proper_activity_1_activities_performed'], true);
    if ($activities && is_array($activities)) {
        $today = date('Y-m-d');
        foreach ($activities as $activity) {
            if (isset($activity['date']) && $activity['date'] === $today) {
                $completed_today = true;
                break;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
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
        
        .metric-card.attendance { border-left-color: #667eea; }
        .metric-card.hours { border-left-color: #28a745; }
        .metric-card.tasks { border-left-color: #ffc107; }
        .metric-card.portfolio { border-left-color: #17a2b8; }
        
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
        .stat-icon.green { background: rgba(40, 167, 69, 0.1); color: #28a745; }
        .stat-icon.yellow { background: rgba(255, 193, 7, 0.1); color: #ffc107; }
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
        
        .alert-card {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            border-radius: 8px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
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
                    <h2 class="mb-2"><i class="bi bi-person-circle"></i> Welcome, <?php echo htmlspecialchars($student['firstname'] . ' ' . $student['lastname']); ?>!</h2>
                    <p class="mb-1"><i class="bi bi-mortarboard-fill"></i> <?php echo htmlspecialchars($student['strand_name'] ?? 'No Strand Assigned'); ?></p>
                    <p class="mb-0"><i class="bi bi-building"></i> <?php echo $placement ? htmlspecialchars($placement['company_name']) : 'No placement assigned yet'; ?></p>
                </div>
                <div class="col-md-4 text-md-end">
                    <h4 class="mb-0"><i class="bi bi-calendar-event"></i> <?php echo date('l'); ?></h4>
                    <p class="mb-0"><?php echo date('F j, Y'); ?></p>
                </div>
            </div>
        </div>

        <!-- Daily Task Alert -->
        <?php if (!$completed_today): ?>
        <div class="alert-card">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill text-warning fs-3 me-3"></i>
                <div>
                    <h6 class="mb-1 fw-bold">Daily Activities Required</h6>
                    <p class="mb-0">Please complete your Activities 1 & 2 for today in your portfolio.</p>
                </div>
                <a href="portfolio_form.php" class="btn btn-warning btn-sm ms-auto">Complete Now</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Key Metrics Row -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="metric-card attendance">
                    <div class="stat-icon blue">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <div class="metric-value" style="color: #667eea;"><?php echo $attendance_rate; ?>%</div>
                    <div class="metric-label">Attendance Rate</div>
                    <small class="text-muted"><?php echo $attendance_stats['present_days']; ?> of <?php echo $attendance_stats['total_days']; ?> days present</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card hours">
                    <div class="stat-icon green">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div class="metric-value" style="color: #28a745;"><?php echo number_format($attendance_stats['total_hours'], 1); ?></div>
                    <div class="metric-label">Hours Worked</div>
                    <small class="text-muted">Target: <?php echo $target_hours; ?> hours (<?php echo $hours_progress; ?>%)</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card tasks">
                    <div class="stat-icon yellow">
                        <i class="bi bi-list-check"></i>
                    </div>
                    <div class="metric-value" style="color: #ffc107;"><?php echo $task_stats['completed_tasks']; ?>/<?php echo $task_stats['total_tasks']; ?></div>
                    <div class="metric-label">Tasks Completed</div>
                    <small class="text-muted"><?php echo $task_completion_rate; ?>% completion rate</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card portfolio">
                    <div class="stat-icon cyan">
                        <i class="bi bi-folder-check"></i>
                    </div>
                    <div class="metric-value" style="color: #17a2b8;"><?php echo round($portfolio_completion); ?>%</div>
                    <div class="metric-label">Portfolio Complete</div>
                    <small class="text-muted">
                        <?php 
                        if ($portfolio && $portfolio['status']) {
                            echo ucfirst(str_replace('_', ' ', $portfolio['status']));
                        } else {
                            echo 'Not started';
                        }
                        ?>
                    </small>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-4 mb-4">
            <!-- Attendance Trend -->
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-graph-up text-primary"></i> Recent Attendance (Last 7 Days)</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="attendanceChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Task Completion Breakdown -->
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-pie-chart text-warning"></i> Task Status Breakdown</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="taskChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Progress Bars Row -->
        <div class="row g-4 mb-4">
            <div class="col-md-12">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-bar-chart text-success"></i> Progress Overview</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Hours Progress</label>
                                <div class="progress progress-bar-custom mb-2">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $hours_progress; ?>%" aria-valuenow="<?php echo $hours_progress; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <small class="text-muted"><?php echo number_format($attendance_stats['total_hours'], 1); ?> / <?php echo $target_hours; ?> hours (<?php echo $hours_progress; ?>%)</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Task Completion</label>
                                <div class="progress progress-bar-custom mb-2">
                                    <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo $task_completion_rate; ?>%" aria-valuenow="<?php echo $task_completion_rate; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <small class="text-muted"><?php echo $task_stats['completed_tasks']; ?> / <?php echo $task_stats['total_tasks']; ?> tasks (<?php echo $task_completion_rate; ?>%)</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Portfolio Completion</label>
                                <div class="progress progress-bar-custom mb-2">
                                    <div class="progress-bar bg-info" role="progressbar" style="width: <?php echo $portfolio_completion; ?>%" aria-valuenow="<?php echo $portfolio_completion; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <small class="text-muted"><?php echo round($portfolio_completion); ?>% complete</small>
                            </div>
                        </div>
                        
                        <?php if ($evaluation): ?>
                        <hr>
                        <div class="row mt-3">
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Latest Evaluation</label>
                                <div class="d-flex align-items-center">
                                    <div class="fs-4 fw-bold text-primary me-3"><?php echo number_format($evaluation['grade_equivalent'], 2); ?>%</div>
                                    <div>
                                        <span class="badge bg-<?php echo $evaluation['status'] == 'approved' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($evaluation['status']); ?>
                                        </span>
                                        <small class="text-muted d-block">Evaluated on <?php echo date('M j, Y', strtotime($evaluation['created_at'])); ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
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
                            <div class="col-md-2">
                                <a href="task_tracking.php" class="btn btn-warning quick-action-btn w-100">
                                    <i class="bi bi-list-task"></i> Tasks
                                </a>
                            </div>
                            <div class="col-md-2">
                                <a href="weekly_diary.php" class="btn btn-info quick-action-btn w-100">
                                    <i class="bi bi-journal-text"></i> Diary
                                </a>
                            </div>
                            <div class="col-md-2">
                                <a href="attendance_history.php" class="btn btn-primary quick-action-btn w-100">
                                    <i class="bi bi-calendar3"></i> Attendance
                                </a>
                            </div>
                            <div class="col-md-2">
                                <a href="portfolio_form.php" class="btn btn-success quick-action-btn w-100">
                                    <i class="bi bi-pencil-square"></i> Edit Portfolio
                                </a>
                            </div>
                            <div class="col-md-2">
                                <a href="portfolio_view.php" class="btn btn-secondary quick-action-btn w-100">
                                    <i class="bi bi-eye"></i> View Portfolio
                                </a>
                            </div>
                            <div class="col-md-2">
                                <a href="export_to_word.php" class="btn btn-outline-success quick-action-btn w-100" target="_blank">
                                    <i class="bi bi-file-earmark-word"></i> Export
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Attendance Trend Chart
    const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
    const attendanceData = <?php echo json_encode(array_reverse($recent_attendance)); ?>;
    
    const attendanceLabels = attendanceData.map(a => {
        const date = new Date(a.record_date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    
    const hoursData = attendanceData.map(a => parseFloat(a.hours_worked) || 0);
    const statusColors = attendanceData.map(a => {
        if (a.attendance_status === 'Present') return 'rgba(40, 167, 69, 0.8)';
        if (a.attendance_status === 'Late') return 'rgba(255, 193, 7, 0.8)';
        return 'rgba(220, 53, 69, 0.8)';
    });
    
    new Chart(attendanceCtx, {
        type: 'bar',
        data: {
            labels: attendanceLabels,
            datasets: [{
                label: 'Hours Worked',
                data: hoursData,
                backgroundColor: statusColors,
                borderColor: statusColors.map(c => c.replace('0.8', '1')),
                borderWidth: 2,
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        afterLabel: function(context) {
                            const index = context.dataIndex;
                            return 'Status: ' + attendanceData[index].attendance_status;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Hours'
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
            labels: ['Completed', 'In Progress', 'Scheduled'],
            datasets: [{
                data: [
                    <?php echo $task_stats['completed_tasks']; ?>,
                    <?php echo $task_stats['in_progress_tasks']; ?>,
                    <?php echo $task_stats['scheduled_tasks']; ?>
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

<?php include '../../includes/footer.php'; ?>
</body>
</html>

