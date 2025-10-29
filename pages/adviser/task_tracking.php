<?php
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require adviser role
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'adviser') {
    header('Location: /capstoneProject/auth/login.php');
    exit;
}

if (!isset($conn) || !$conn instanceof mysqli) { 
    $conn = getDBConnection(); 
}

$adviser_id = $_SESSION['user_id'];

// Get adviser's strand
$adviser_stmt = $conn->prepare("SELECT strand_id FROM users WHERE id = ?");
$adviser_stmt->bind_param('i', $adviser_id);
$adviser_stmt->execute();
$adviser_result = $adviser_stmt->get_result();
$adviser_data = $adviser_result->fetch_assoc();
$adviser_strand_id = $adviser_data['strand_id'] ?? null;
$adviser_stmt->close();

if (!$adviser_strand_id) {
    die("You are not assigned to any strand.");
}

// Get students in adviser's strand (with correct task counts from sub-activities)
$students_stmt = $conn->prepare("
    SELECT u.id, u.firstname, u.lastname, u.email,
           s.strand_name,
           sup.firstname as supervisor_firstname,
           sup.lastname as supervisor_lastname,
           ip.start_date, ip.end_date,
           COUNT(DISTINCT stt.id) as total_tasks,
           SUM(CASE WHEN stt.status = 'Completed' THEN 1 ELSE 0 END) as completed_tasks,
           SUM(CASE WHEN stt.status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_tasks,
           SUM(CASE WHEN stt.supervisor_remarks IS NOT NULL AND stt.supervisor_remarks != '' THEN 1 ELSE 0 END) as tasks_with_remarks,
           SUM(CASE WHEN stt.scheduled_date IS NOT NULL THEN 1 ELSE 0 END) as scheduled_tasks
    FROM users u
    LEFT JOIN strands s ON u.strand_id = s.id
    LEFT JOIN immersion_placements ip ON u.id = ip.student_id
    LEFT JOIN users sup ON ip.supervisor_id = sup.id
    LEFT JOIN student_task_tracking stt ON u.id = stt.student_id
    WHERE u.user_role = 'student' AND u.strand_id = ?
    GROUP BY u.id
    ORDER BY u.lastname, u.firstname
");
$students_stmt->bind_param('i', $adviser_strand_id);
$students_stmt->execute();
$students_result = $students_stmt->get_result();
$students = [];
while ($row = $students_result->fetch_assoc()) {
    $students[] = $row;
}
$students_stmt->close();

// Get selected student's tasks if student_id is provided
$selected_student = null;
$student_tasks = [];
if (isset($_GET['student_id'])) {
    $selected_student_id = intval($_GET['student_id']);
    
    // Verify student belongs to this adviser's strand
    $verify_stmt = $conn->prepare("SELECT strand_id FROM users WHERE id = ? AND user_role = 'student'");
    $verify_stmt->bind_param('i', $selected_student_id);
    $verify_stmt->execute();
    $verify_result = $verify_stmt->get_result();
    $verify_data = $verify_result->fetch_assoc();
    $verify_stmt->close();
    
    if ($verify_data && $verify_data['strand_id'] == $adviser_strand_id) {
        // Get student info
        $student_info_stmt = $conn->prepare("
            SELECT u.id, u.firstname, u.lastname, u.email,
                   s.strand_name,
                   sup.firstname as supervisor_firstname,
                   sup.lastname as supervisor_lastname,
                   ip.start_date, ip.end_date
            FROM users u
            LEFT JOIN strands s ON u.strand_id = s.id
            LEFT JOIN immersion_placements ip ON u.id = ip.student_id
            LEFT JOIN users sup ON ip.supervisor_id = sup.id
            WHERE u.id = ?
        ");
        $student_info_stmt->bind_param('i', $selected_student_id);
        $student_info_stmt->execute();
        $selected_student = $student_info_stmt->get_result()->fetch_assoc();
        $student_info_stmt->close();
        
        // Get student's tasks with sub-activities
        $tasks_stmt = $conn->prepare("
            SELECT st.task_number, st.task_title, st.competency,
                   tsa.id as sub_activity_id, tsa.sub_number, tsa.sub_activity,
                   stt.id as tracking_id, stt.time_allotment, stt.actual_schedule, 
                   stt.remarks, stt.supervisor_remarks, stt.status, stt.scheduled_date, stt.completion_date
            FROM strand_tasks st
            INNER JOIN task_sub_activities tsa ON st.id = tsa.strand_task_id
            INNER JOIN student_task_tracking stt ON tsa.id = stt.sub_activity_id
            WHERE stt.student_id = ? AND st.strand_id = ? AND st.is_active = 1
            ORDER BY st.task_number ASC, tsa.display_order ASC
        ");
        $tasks_stmt->bind_param('ii', $selected_student_id, $adviser_strand_id);
        $tasks_stmt->execute();
        $tasks_result = $tasks_stmt->get_result();
        while ($row = $tasks_result->fetch_assoc()) {
            $student_tasks[] = $row;
        }
        $tasks_stmt->close();
        
        // Get student's daily activities from immersion portfolio
        $activities_stmt = $conn->prepare("
            SELECT proper_activity_1_activities_performed, proper_activity_2_daily_tasks,
                   updated_at
            FROM immersion_portfolio 
            WHERE student_id = ? 
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $activities_stmt->bind_param('i', $selected_student_id);
        $activities_stmt->execute();
        $activities_result = $activities_stmt->get_result();
        $portfolio_data = $activities_result->fetch_assoc();
        $activities_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Tracking - Adviser Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <style>
        .student-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .student-card:hover {
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important;
            transform: translateY(-2px);
        }
        .student-card.selected {
            border-color: #0d6efd !important;
            background-color: #f8f9fa;
        }
        .task-row:hover {
            background-color: #f8f9fa;
        }
        .badge-not-started { background-color: #6c757d; }
        .badge-in-progress { background-color: #0dcaf0; color: #000; }
        .badge-completed { background-color: #198754; }
        .read-only-badge {
            background-color: #dc3545;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h2">
                <i class="bi bi-clipboard-check"></i> Task Tracking 
                <span class="read-only-badge"><i class="bi bi-eye"></i> VIEW ONLY</span>
            </h1>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <!-- Info Box -->
        <div class="alert alert-info mb-4">
            <h6 class="alert-heading"><i class="bi bi-info-circle-fill"></i> Adviser View - Read Only</h6>
            <p class="mb-0 small">
                <strong>As an adviser, you can view:</strong>
            </p>
            <ul class="mb-0 small">
                <li><strong>Task List:</strong> See which activities supervisors have scheduled for students</li>
                <li><strong>Daily Activities:</strong> Monitor student's day-to-day work performance</li>
                <li><strong>Progress & Feedback:</strong> Track completion rates and supervisor remarks</li>
                <li><strong>Note:</strong> Only supervisors can schedule activities and provide feedback</li>
            </ul>
        </div>

        <div class="row">
            <!-- Students List -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-people"></i> Students in Your Strand</h5>
                    </div>
                    <div class="card-body" style="max-height: 700px; overflow-y: auto;">
                        <?php if (empty($students)): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> No students found in your strand.
                            </div>
                        <?php else: ?>
                            <?php foreach ($students as $student): ?>
                                <div class="card student-card mb-2 <?= ($selected_student && $selected_student['id'] == $student['id']) ? 'selected' : '' ?>" 
                                     onclick="window.location.href='task_tracking.php?student_id=<?= $student['id'] ?>'">
                                    <div class="card-body p-3">
                                        <h6 class="mb-1">
                                            <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?>
                                        </h6>
                                        <p class="text-muted small mb-2">
                                            <?= htmlspecialchars($student['strand_name'] ?? 'No strand') ?>
                                            <?php if ($student['supervisor_firstname']): ?>
                                                <br><i class="bi bi-person-badge"></i> Supervisor: <?= htmlspecialchars($student['supervisor_firstname'] . ' ' . $student['supervisor_lastname']) ?>
                                            <?php endif; ?>
                                        </p>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small>
                                                <span class="badge bg-info"><?= $student['scheduled_tasks'] ?? 0 ?></span> scheduled / 
                                                <span class="badge bg-success"><?= $student['completed_tasks'] ?></span> / 
                                                <span class="badge bg-secondary"><?= $student['total_tasks'] ?></span> tasks
                                            </small>
                                        </div>

                                        <?php 
                                        $completion_percent = $student['total_tasks'] > 0 
                                            ? round(($student['completed_tasks'] / $student['total_tasks']) * 100) 
                                            : 0;
                                        ?>
                                        <div class="progress mt-2" style="height: 5px;">
                                            <div class="progress-bar bg-success" style="width: <?= $completion_percent ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Task Details -->
            <div class="col-md-8">
                <?php if ($selected_student): ?>
                    <!-- Navigation Tabs -->
                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tasks-tab" data-bs-toggle="tab" data-bs-target="#tasks" type="button">
                                <i class="bi bi-list-check"></i> Task List
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="activities-tab" data-bs-toggle="tab" data-bs-target="#activities" type="button">
                                <i class="bi bi-calendar-day"></i> Daily Activities
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Tasks Tab -->
                        <div class="tab-pane fade show active" id="tasks" role="tabpanel">
                            <div class="card shadow-sm">
                                <div class="card-header bg-secondary text-white">
                                    <h5 class="mb-0">
                                        <i class="bi bi-person-badge"></i> 
                                        <?= htmlspecialchars($selected_student['firstname'] . ' ' . $selected_student['lastname']) ?>
                                    </h5>
                                    <small><?= htmlspecialchars($selected_student['strand_name'] ?? 'No strand') ?>
                                    <?php if ($selected_student['supervisor_firstname']): ?>
                                         | Supervisor: <?= htmlspecialchars($selected_student['supervisor_firstname'] . ' ' . $selected_student['supervisor_lastname']) ?>
                                    <?php endif; ?>
                                    </small>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($student_tasks)): ?>
                                        <div class="alert alert-info">
                                            <i class="bi bi-info-circle"></i> No tasks assigned to this student yet. You need to create tasks in Task Management.
                                        </div>
                                    <?php else: ?>
                                        <?php
                                        // Separate active and completed tasks
                                        $active_tasks = [];
                                        $completed_tasks = [];
                                        foreach ($student_tasks as $task) {
                                            $status = strtolower(str_replace(' ', '_', $task['status'] ?? 'not_started'));
                                            $has_supervisor_remarks = !empty($task['supervisor_remarks']);
                                            
                                            // Task is completed if status is 'completed' AND has supervisor remarks
                                            if ($status === 'completed' && $has_supervisor_remarks) {
                                                $completed_tasks[] = $task;
                                            } else {
                                                $active_tasks[] = $task;
                                            }
                                        }
                                        ?>
                                        
                                        <!-- Sub-tabs for Active/Completed -->
                                        <ul class="nav nav-pills mb-3" role="tablist">
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link active" id="active-tasks-tab" data-bs-toggle="pill" data-bs-target="#active-tasks" type="button">
                                                    <i class="bi bi-clock-history"></i> Active (<?= count($active_tasks) ?>)
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link" id="completed-tasks-tab" data-bs-toggle="pill" data-bs-target="#completed-tasks" type="button">
                                                    <i class="bi bi-check-circle"></i> Completed (<?= count($completed_tasks) ?>)
                                                </button>
                                            </li>
                                        </ul>
                                        
                                        <div class="tab-content">
                                            <!-- Active Tasks -->
                                            <div class="tab-pane fade show active" id="active-tasks" role="tabpanel">
                                                <?php if (empty($active_tasks)): ?>
                                                    <div class="alert alert-info">
                                                        <i class="bi bi-info-circle"></i> No active tasks. All tasks have been completed and reviewed.
                                                    </div>
                                                <?php else: ?>
                                                    <div class="table-responsive">
                                                        <table class="table table-hover">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th style="width: 5%">#</th>
                                                                    <th style="width: 25%">Competency</th>
                                                                    <th style="width: 25%">Sub-Activity</th>
                                                                    <th style="width: 12%">Scheduled</th>
                                                                    <th style="width: 13%">Status</th>
                                                                    <th style="width: 20%">Actions</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php $task_num = 1; foreach ($active_tasks as $task): ?>
                                                                    <tr class="task-row <?= $task['scheduled_date'] ? 'table-info' : '' ?>">
                                                                        <td><?= $task_num++ ?></td>
                                                                        <td><?= htmlspecialchars($task['competency']) ?></td>
                                                                        <td>
                                                                            <strong><?= htmlspecialchars($task['sub_number']) ?></strong><br>
                                                                            <small><?= htmlspecialchars($task['sub_activity']) ?></small>
                                                                        </td>
                                                                        <td>
                                                                            <?php if ($task['scheduled_date']): ?>
                                                                                <span class="badge bg-info">
                                                                                    <?= date('M d', strtotime($task['scheduled_date'])) ?>
                                                                                </span>
                                                                            <?php else: ?>
                                                                                <span class="badge bg-secondary">Not Scheduled</span>
                                                                            <?php endif; ?>
                                                                        </td>
                                                                        <td>
                                                                            <?php
                                                                            $status = $task['status'] ?? 'Not Started';
                                                                            $badge_class = 'badge-not-started';
                                                                            if ($status == 'In Progress') $badge_class = 'badge-in-progress';
                                                                            if ($status == 'Completed') $badge_class = 'badge-completed';
                                                                            ?>
                                                                            <span class="badge <?= $badge_class ?>"><?= $status ?></span>
                                                                        </td>
                                                                        <td>
                                                                            <button type="button" class="btn btn-sm btn-info" 
                                                                                    data-bs-toggle="modal" 
                                                                                    data-bs-target="#taskModal<?= $task['tracking_id'] ?>">
                                                                                <i class="bi bi-eye"></i> View
                                                                            </button>
                                                                        </td>
                                                                    </tr>
                                                                <?php endforeach; ?>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Completed Tasks -->
                                            <div class="tab-pane fade" id="completed-tasks" role="tabpanel">
                                                <?php if (empty($completed_tasks)): ?>
                                                    <div class="alert alert-info">
                                                        <i class="bi bi-info-circle"></i> No completed tasks with supervisor feedback yet.
                                                    </div>
                                                <?php else: ?>
                                                    <div class="table-responsive">
                                                        <table class="table table-hover">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th style="width: 5%">#</th>
                                                                    <th style="width: 25%">Competency</th>
                                                                    <th style="width: 25%">Sub-Activity</th>
                                                                    <th style="width: 12%">Completed</th>
                                                                    <th style="width: 13%">Status</th>
                                                                    <th style="width: 20%">Actions</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php $task_num = 1; foreach ($completed_tasks as $task): ?>
                                                                    <tr class="task-row table-success">
                                                                        <td><?= $task_num++ ?></td>
                                                                        <td><?= htmlspecialchars($task['competency']) ?></td>
                                                                        <td>
                                                                            <strong><?= htmlspecialchars($task['sub_number']) ?></strong><br>
                                                                            <small><?= htmlspecialchars($task['sub_activity']) ?></small>
                                                                        </td>
                                                                        <td>
                                                                            <?php if ($task['completion_date']): ?>
                                                                                <span class="badge bg-success">
                                                                                    <?= date('M d', strtotime($task['completion_date'])) ?>
                                                                                </span>
                                                                            <?php else: ?>
                                                                                <span class="badge bg-secondary">-</span>
                                                                            <?php endif; ?>
                                                                        </td>
                                                                        <td>
                                                                            <span class="badge badge-completed">
                                                                                <i class="bi bi-check-circle"></i> Completed
                                                                            </span>
                                                                        </td>
                                                                        <td>
                                                                            <button type="button" class="btn btn-sm btn-success" 
                                                                                    data-bs-toggle="modal" 
                                                                                    data-bs-target="#taskModal<?= $task['tracking_id'] ?>">
                                                                                <i class="bi bi-eye"></i> View
                                                                            </button>
                                                                        </td>
                                                                    </tr>
                                                                <?php endforeach; ?>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Modals for all tasks (both active and completed) -->
                                        <?php foreach ($student_tasks as $task): 
                                            $status = $task['status'] ?? 'Not Started';
                                            $badge_class = 'badge-not-started';
                                            if ($status == 'In Progress') $badge_class = 'badge-in-progress';
                                            if ($status == 'Completed') $badge_class = 'badge-completed';
                                        ?>
                                                        <!-- Task Details Modal (READ ONLY) -->
                                                        <div class="modal fade" id="taskModal<?= $task['tracking_id'] ?>" tabindex="-1">
                                                            <div class="modal-dialog modal-lg">
                                                                <div class="modal-content">
                                                                    <div class="modal-header bg-info text-white">
                                                                        <h5 class="modal-title">
                                                                            <i class="bi bi-eye"></i> View Activity: <?= htmlspecialchars($task['sub_number']) ?>
                                                                            <span class="badge bg-danger ms-2">READ ONLY</span>
                                                                        </h5>
                                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        <h6 class="fw-bold text-primary"><i class="bi bi-flag-fill"></i> Competency:</h6>
                                                                        <p class="ps-3"><?= htmlspecialchars($task['competency']) ?></p>

                                                                        <h6 class="fw-bold text-primary"><i class="bi bi-clipboard-check"></i> Activity:</h6>
                                                                        <p class="ps-3"><strong><?= htmlspecialchars($task['sub_number']) ?></strong> - <?= htmlspecialchars($task['sub_activity']) ?></p>

                                                                        <div class="row">
                                                                            <div class="col-md-6">
                                                                                <h6 class="fw-bold text-primary"><i class="bi bi-calendar-check"></i> Scheduled Date:</h6>
                                                                                <p class="ps-3">
                                                                                    <?php if ($task['scheduled_date']): ?>
                                                                                        <span class="badge bg-info"><?= date('M d, Y', strtotime($task['scheduled_date'])) ?></span>
                                                                                    <?php else: ?>
                                                                                        <span class="badge bg-secondary">Not scheduled by supervisor yet</span>
                                                                                    <?php endif; ?>
                                                                                </p>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <h6 class="fw-bold text-primary"><i class="bi bi-check-circle"></i> Status:</h6>
                                                                                <p class="ps-3">
                                                                                    <span class="badge <?= $badge_class ?>"><?= $status ?></span>
                                                                                </p>
                                                                            </div>
                                                                        </div>

                                                                        <div class="row">
                                                                            <div class="col-md-6">
                                                                                <h6 class="fw-bold text-primary"><i class="bi bi-clock"></i> Time Allotment:</h6>
                                                                                <p class="ps-3"><?= htmlspecialchars($task['time_allotment'] ?: 'Not set by student') ?></p>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <h6 class="fw-bold text-primary"><i class="bi bi-calendar-event"></i> Actual Schedule:</h6>
                                                                                <p class="ps-3"><?= $task['actual_schedule'] ? date('M d, Y', strtotime($task['actual_schedule'])) : 'Not completed yet' ?></p>
                                                                            </div>
                                                                        </div>

                                                                        <?php if ($task['remarks']): ?>
                                                                            <div class="alert alert-light border">
                                                                                <h6 class="fw-bold text-success"><i class="bi bi-person"></i> Student Remarks:</h6>
                                                                                <p class="mb-0"><?= nl2br(htmlspecialchars($task['remarks'])) ?></p>
                                                                            </div>
                                                                        <?php endif; ?>

                                                                        <?php if ($task['supervisor_remarks']): ?>
                                                                            <div class="alert alert-warning">
                                                                                <h6 class="fw-bold"><i class="bi bi-chat-square-text"></i> Supervisor Feedback:</h6>
                                                                                <p class="mb-0"><?= nl2br(htmlspecialchars($task['supervisor_remarks'])) ?></p>
                                                                            </div>
                                                                        <?php else: ?>
                                                                            <div class="alert alert-secondary">
                                                                                <i class="bi bi-info-circle"></i> No supervisor feedback yet.
                                                                            </div>
                                                                        <?php endif; ?>

                                                                        <?php if ($task['completion_date']): ?>
                                                                            <div class="text-muted small mt-3">
                                                                                <i class="bi bi-calendar-check"></i> 
                                                                                Completed on: <?= date('M d, Y g:i A', strtotime($task['completion_date'])) ?>
                                                                            </div>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Daily Activities Tab -->
                        <div class="tab-pane fade" id="activities" role="tabpanel">
                            <div class="card shadow-sm">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0">
                                        <i class="bi bi-calendar-day"></i> Daily Activities Report
                                    </h5>
                                    <small>Student's day-to-day work performance</small>
                                </div>
                                <div class="card-body">
                                    <?php 
                                    $activities_performed = [];
                                    $daily_tasks = [];
                                    
                                    if ($portfolio_data) {
                                        $activities_performed = json_decode($portfolio_data['proper_activity_1_activities_performed'] ?? '[]', true) ?: [];
                                        $daily_tasks = json_decode($portfolio_data['proper_activity_2_daily_tasks'] ?? '[]', true) ?: [];
                                    }
                                    ?>
                                    
                                    <?php if (empty($activities_performed) && empty($daily_tasks)): ?>
                                        <div class="alert alert-warning">
                                            <i class="bi bi-exclamation-triangle"></i> Student has not submitted any daily activities yet.
                                        </div>
                                    <?php else: ?>
                                        <!-- Activity 1: Activities Performed -->
                                        <?php if (!empty($activities_performed)): ?>
                                            <h5 class="mb-3"><i class="bi bi-clipboard-data"></i> Activities Performed</h5>
                                            <div class="table-responsive mb-4">
                                                <table class="table table-bordered table-hover">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th width="15%">Date</th>
                                                            <th width="50%">Activities Done</th>
                                                            <th width="35%">Student Remarks</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($activities_performed as $activity): ?>
                                                            <?php if (!empty($activity['date']) || !empty($activity['activities_done'])): ?>
                                                                <tr>
                                                                    <td>
                                                                        <span class="badge bg-primary">
                                                                            <?= htmlspecialchars($activity['date'] ?: 'No date') ?>
                                                                        </span>
                                                                    </td>
                                                                    <td>
                                                                        <div class="p-2 bg-light rounded">
                                                                            <?= nl2br(htmlspecialchars($activity['activities_done'] ?: 'No activities recorded')) ?>
                                                                        </div>
                                                                    </td>
                                                                    <td>
                                                                        <?php if (!empty($activity['remarks'])): ?>
                                                                            <div class="alert alert-warning mb-0">
                                                                                <?= nl2br(htmlspecialchars($activity['remarks'])) ?>
                                                                            </div>
                                                                        <?php else: ?>
                                                                            <span class="text-muted">No remarks</span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                </tr>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Activity 2: Daily Tasks -->
                                        <?php if (!empty($daily_tasks)): ?>
                                            <h5 class="mb-3"><i class="bi bi-journal-text"></i> Daily Task Journal</h5>
                                            <div class="table-responsive">
                                                <table class="table table-bordered table-hover">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th width="40%">Daily Task</th>
                                                            <th width="15%">Start Time</th>
                                                            <th width="15%">End Time</th>
                                                            <th width="30%">Comments</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($daily_tasks as $task): ?>
                                                            <?php if (!empty($task['daily_task'])): ?>
                                                                <tr>
                                                                    <td>
                                                                        <strong><?= nl2br(htmlspecialchars($task['daily_task'])) ?></strong>
                                                                    </td>
                                                                    <td>
                                                                        <span class="badge bg-success">
                                                                            <i class="bi bi-clock"></i> 
                                                                            <?= htmlspecialchars($task['start'] ?: '--:--') ?>
                                                                        </span>
                                                                    </td>
                                                                    <td>
                                                                        <span class="badge bg-danger">
                                                                            <i class="bi bi-clock-fill"></i> 
                                                                            <?= htmlspecialchars($task['end'] ?: '--:--') ?>
                                                                        </span>
                                                                    </td>
                                                                    <td>
                                                                        <?php if (!empty($task['comments'])): ?>
                                                                            <div class="alert alert-info mb-0">
                                                                                <?= nl2br(htmlspecialchars($task['comments'])) ?>
                                                                            </div>
                                                                        <?php else: ?>
                                                                            <span class="text-muted">No comments</span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                </tr>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($portfolio_data && $portfolio_data['updated_at']): ?>
                                            <div class="text-end mt-3 text-muted">
                                                <small>
                                                    <i class="bi bi-clock-history"></i> 
                                                    Last Updated: <?= date('F j, Y g:i A', strtotime($portfolio_data['updated_at'])) ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>

                                        <div class="alert alert-success mt-3">
                                            <i class="bi bi-lightbulb"></i> 
                                            <strong>Tip:</strong> Review these activities to monitor student progress. 
                                            Supervisors provide feedback on tasks in the "Task List" tab.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-person-plus" style="font-size: 4rem; color: #ccc;"></i>
                            <h5 class="mt-3 text-muted">Select a student to view their tasks and daily activities</h5>
                            <p class="text-muted">Click on a student card on the left to see their progress</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
