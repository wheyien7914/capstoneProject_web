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
                                  LEFT JOIN companies c ON ip.company_id = c.id
                                  LEFT JOIN users supervisor ON ip.supervisor_id = supervisor.id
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
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <h1 class="h2 mb-4">Welcome, <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?>!</h1>
        
        <div class="row">
            <!-- Portfolio Card -->
            <div class="col-md-6">
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-journal-text"></i> Work Immersion Portfolio</h5>
                        <p class="text-muted">Complete your portfolio to track your immersion experience</p>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Portfolio Completion</span>
                                <span class="fw-bold"><?= $completion_percentage ?>%</span>
                            </div>
                            <div class="progress" style="height: 25px;">
                                <div class="progress-bar <?= $completion_percentage < 50 ? 'bg-danger' : ($completion_percentage < 100 ? 'bg-warning' : 'bg-success') ?>" 
                                     role="progressbar" 
                                     style="width: <?= $completion_percentage ?>%"
                                     aria-valuenow="<?= $completion_percentage ?>" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100">
                                    <?= $completion_percentage ?>%
                                </div>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <a href="portfolio_form.php" class="btn btn-primary">
                                <i class="bi bi-pencil-square"></i> Edit Portfolio
                            </a>
                            <?php if ($portfolio): ?>
                            <a href="portfolio_view.php" class="btn btn-outline-primary">
                                <i class="bi bi-eye"></i> View Portfolio
                            </a>
                            <a href="export_to_word.php" class="btn btn-outline-success" target="_blank">
                                <i class="bi bi-file-earmark-word"></i> Export to Word
                            </a>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($portfolio): ?>
                        <div class="alert alert-info mt-3 small" role="alert">
                            <i class="bi bi-info-circle"></i> <strong>Tip:</strong> Export to Word to get an editable document with your complete portfolio including your 2x2 photo!
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Info Card -->
            <div class="col-md-6">
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-person-circle"></i> My Information</h5>
                        <hr>
                        <p class="mb-2"><strong>Student ID:</strong><br><?= htmlspecialchars($student['username']) ?></p>
                        <p class="mb-2"><strong>Email:</strong><br><?= htmlspecialchars($student['email']) ?></p>
                        <p class="mb-2"><strong>Section:</strong><br><?= htmlspecialchars($student['section'] ?? 'Not assigned') ?></p>
                        <p class="mb-0"><strong>Track/Strand:</strong><br><?= htmlspecialchars($student['strand'] ?? 'Not assigned') ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Task Alert (REQUIRED) - Only show if not completed today -->
        <?php if (!$completed_today): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-danger shadow-sm border-danger" role="alert" style="border-width: 2px;">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <i class="bi bi-exclamation-triangle-fill" style="font-size: 2.5rem;"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h5 class="alert-heading mb-2">
                                <i class="bi bi-calendar-check-fill"></i> DAILY TASK REQUIRED
                            </h5>
                            <p class="mb-2">
                                You <strong>MUST</strong> complete your <strong>Immersion Proper Daily Activities</strong> every day during your work immersion period. 
                                Activities 1 & 2 are <span class="badge bg-danger">REQUIRED DAILY</span>
                            </p>
                            <a href="portfolio_form.php#immersion_proper" class="btn btn-danger btn-lg">
                                <i class="bi bi-clipboard-check-fill"></i> Complete Daily Task Now
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-success shadow-sm border-success" role="alert" style="border-width: 2px;">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <i class="bi bi-check-circle-fill" style="font-size: 2.5rem;"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="alert-heading mb-1">
                                <i class="bi bi-calendar-check-fill"></i> Daily Task Completed for Today!
                            </h6>
                            <p class="mb-0 small">
                                Great job! You've completed your daily activities for <?= date('F d, Y') ?>. 
                                <a href="portfolio_form.php#immersion_proper" class="alert-link">View/Edit</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quick Access Cards -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <a href="task_tracking.php" class="text-decoration-none">
                    <div class="card shadow-sm h-100 border-primary">
                        <div class="card-body text-center">
                            <i class="bi bi-list-check text-primary" style="font-size: 3rem;"></i>
                            <h5 class="card-title mt-3">Task Tracking</h5>
                            <p class="text-muted small">Track your scheduled tasks from supervisor</p>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-4 mb-3">
                <a href="weekly_diary.php" class="text-decoration-none">
                    <div class="card shadow-sm h-100 border-success">
                        <div class="card-body text-center">
                            <i class="bi bi-journal-text text-success" style="font-size: 3rem;"></i>
                            <h5 class="card-title mt-3">Weekly Diary</h5>
                            <p class="text-muted small">Document your weekly experiences</p>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-4 mb-3">
                <a href="attendance_history.php" class="text-decoration-none">
                    <div class="card shadow-sm h-100 border-info">
                        <div class="card-body text-center">
                            <i class="bi bi-calendar-check text-info" style="font-size: 3rem;"></i>
                            <h5 class="card-title mt-3">Attendance History</h5>
                            <p class="text-muted small">View your attendance records</p>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Portfolio Sections Status -->
        <?php if ($portfolio): ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-4"><i class="bi bi-list-check"></i> Portfolio Sections</h5>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="card <?= !empty($portfolio['name']) ? 'border-success' : 'border-warning' ?>">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="bi bi-<?= !empty($portfolio['name']) ? 'check-circle-fill text-success' : 'exclamation-circle text-warning' ?>"></i>
                                    Student Information
                                </h6>
                                <small class="text-muted">Personal details and background</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 mb-3">
                        <div class="card <?= !empty($portfolio['pre_activity_1_immersion']) ? 'border-success' : 'border-warning' ?>">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="bi bi-<?= !empty($portfolio['pre_activity_1_immersion']) ? 'check-circle-fill text-success' : 'exclamation-circle text-warning' ?>"></i>
                                    Pre-Immersion
                                </h6>
                                <small class="text-muted">Preparation activities</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 mb-3">
                        <div class="card <?= !empty($portfolio['proper_activity_1_activities_performed']) ? 'border-success' : 'border-warning' ?>">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="bi bi-<?= !empty($portfolio['proper_activity_1_activities_performed']) ? 'check-circle-fill text-success' : 'exclamation-circle text-warning' ?>"></i>
                                    Immersion Proper
                                </h6>
                                <small class="text-muted">Daily activities and tasks</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 mb-3">
                        <div class="card <?= !empty($portfolio['post_activity_2_accomplishment_report']) ? 'border-success' : 'border-warning' ?>">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="bi bi-<?= !empty($portfolio['post_activity_2_accomplishment_report']) ? 'check-circle-fill text-success' : 'exclamation-circle text-warning' ?>"></i>
                                    Post-Immersion
                                </h6>
                                <small class="text-muted">Reflections and highlights</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
