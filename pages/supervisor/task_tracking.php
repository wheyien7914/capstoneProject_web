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

// Handle supervisor remarks submission AND scheduling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_supervisor_remarks'])) {
        $tracking_id = intval($_POST['tracking_id']);
        $supervisor_remarks = $_POST['supervisor_remarks'] ?? '';
        
        $update_stmt = $conn->prepare("
            UPDATE student_task_tracking 
            SET supervisor_remarks = ?
            WHERE id = ?
        ");
        $update_stmt->bind_param('si', $supervisor_remarks, $tracking_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success_message'] = "Supervisor remarks saved successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to save supervisor remarks.";
        }
        $update_stmt->close();
    }
    
    if (isset($_POST['schedule_activity'])) {
        $tracking_id = intval($_POST['tracking_id']);
        $scheduled_date = $_POST['scheduled_date'] ?? '';
        
        $schedule_stmt = $conn->prepare("
            UPDATE student_task_tracking 
            SET scheduled_date = ?
            WHERE id = ?
        ");
        $schedule_stmt->bind_param('si', $scheduled_date, $tracking_id);
        
        if ($schedule_stmt->execute()) {
            $_SESSION['success_message'] = "Activity scheduled successfully! Student can now see and work on it.";
        } else {
            $_SESSION['error_message'] = "Failed to schedule activity.";
        }
        $schedule_stmt->close();
    }
    
    // Handle bulk scheduling for multiple students
    if (isset($_POST['bulk_schedule_students'])) {
        $student_ids = $_POST['student_ids'] ?? [];
        $sub_activity_id = intval($_POST['sub_activity_id'] ?? 0);
        $bulk_scheduled_date = $_POST['bulk_scheduled_date'] ?? '';
        
        if (!empty($student_ids) && $sub_activity_id > 0 && !empty($bulk_scheduled_date)) {
            $success_count = 0;
            $bulk_stmt = $conn->prepare("
                UPDATE student_task_tracking 
                SET scheduled_date = ?
                WHERE student_id = ? AND sub_activity_id = ?
            ");
            
            foreach ($student_ids as $student_id) {
                $student_id = intval($student_id);
                $bulk_stmt->bind_param('sii', $bulk_scheduled_date, $student_id, $sub_activity_id);
                if ($bulk_stmt->execute() && $bulk_stmt->affected_rows > 0) {
                    $success_count++;
                }
            }
            $bulk_stmt->close();
            
            if ($success_count > 0) {
                $_SESSION['success_message'] = "Successfully scheduled task for {$success_count} students!";
            } else {
                $_SESSION['error_message'] = "Failed to schedule tasks. Make sure students have this task assigned.";
            }
        } else {
            $_SESSION['error_message'] = "Please select at least one student, a task, and provide a date.";
        }
    }
    
    header('Location: task_tracking.php' . (isset($_GET['student_id']) ? '?student_id=' . $_GET['student_id'] : ''));
    exit();
}

// Get students assigned to this supervisor (with correct task counts from sub-activities)
$students_stmt = $conn->prepare("
    SELECT u.id, u.firstname, u.lastname, u.email,
           s.strand_name,
           ip.start_date, ip.end_date,
           COUNT(DISTINCT stt.id) as total_tasks,
           SUM(CASE WHEN stt.status = 'Completed' THEN 1 ELSE 0 END) as completed_tasks,
           SUM(CASE WHEN stt.status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_tasks,
           SUM(CASE WHEN stt.supervisor_remarks IS NOT NULL AND stt.supervisor_remarks != '' THEN 1 ELSE 0 END) as tasks_with_remarks
    FROM immersion_placements ip
    JOIN users u ON ip.student_id = u.id
    LEFT JOIN strands s ON u.strand_id = s.id
    LEFT JOIN student_task_tracking stt ON u.id = stt.student_id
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

// Get all available tasks/sub-activities from strands (for bulk scheduling)
$all_tasks_stmt = $conn->prepare("
    SELECT DISTINCT st.id as strand_task_id, st.task_number, st.task_title, st.competency, st.strand_id,
           tsa.id as sub_activity_id, tsa.sub_number, tsa.sub_activity,
           s.strand_name
    FROM strand_tasks st
    INNER JOIN task_sub_activities tsa ON st.id = tsa.strand_task_id
    INNER JOIN strands s ON st.strand_id = s.id
    WHERE st.is_active = 1
    AND EXISTS (
        SELECT 1 FROM users u
        JOIN immersion_placements ip ON u.id = ip.student_id
        WHERE ip.supervisor_id = ? AND u.strand_id = st.strand_id
    )
    ORDER BY s.strand_name, st.task_number, tsa.display_order
");
$all_tasks_stmt->bind_param('i', $supervisor_id);
$all_tasks_stmt->execute();
$all_tasks_result = $all_tasks_stmt->get_result();
$all_available_tasks = [];
while ($row = $all_tasks_result->fetch_assoc()) {
    $all_available_tasks[] = $row;
}
$all_tasks_stmt->close();

// Get selected student's tasks if student_id is provided
$selected_student = null;
$student_tasks = [];
if (isset($_GET['student_id'])) {
    $selected_student_id = intval($_GET['student_id']);
    
    // Get student info
    $student_info_stmt = $conn->prepare("
        SELECT u.id, u.firstname, u.lastname, u.email,
               s.strand_name,
               ip.start_date, ip.end_date
        FROM users u
        JOIN immersion_placements ip ON u.id = ip.student_id
        LEFT JOIN strands s ON u.strand_id = s.id
        WHERE u.id = ? AND ip.supervisor_id = ?
    ");
    $student_info_stmt->bind_param('ii', $selected_student_id, $supervisor_id);
    $student_info_stmt->execute();
    $selected_student = $student_info_stmt->get_result()->fetch_assoc();
    $student_info_stmt->close();
    
    if ($selected_student) {
        // Get student's tasks with sub-activities
        $tasks_stmt = $conn->prepare("
            SELECT st.task_number, st.task_title, st.competency,
                   tsa.id as sub_activity_id, tsa.sub_number, tsa.sub_activity,
                   stt.id as tracking_id, stt.time_allotment, stt.actual_schedule, 
                   stt.remarks, stt.supervisor_remarks, stt.status, stt.scheduled_date, stt.completion_date
            FROM strand_tasks st
            INNER JOIN task_sub_activities tsa ON st.id = tsa.strand_task_id
            INNER JOIN student_task_tracking stt ON tsa.id = stt.sub_activity_id
            WHERE stt.student_id = ? AND st.strand_id = (SELECT strand_id FROM users WHERE id = ?) AND st.is_active = 1
            ORDER BY st.task_number ASC, tsa.display_order ASC
        ");
        $tasks_stmt->bind_param('ii', $selected_student_id, $selected_student_id);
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
    <title>Task Tracking - Supervisor Portal</title>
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
        .bulk-actions-bar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            display: none;
        }
        .bulk-actions-bar.show {
            display: flex;
        }
        .task-checkbox {
            cursor: pointer;
            width: 18px;
            height: 18px;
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
            </h1>
            <div>
                <button type="button" class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#bulkScheduleStudentsModal">
                    <i class="bi bi-people-fill"></i> Schedule Task for Multiple Students
                </button>
                <a href="dashboard.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Info Box -->
        <div class="alert alert-info mb-4">
            <h6 class="alert-heading"><i class="bi bi-info-circle-fill"></i> How Task Tracking Works</h6>
            <ol class="mb-2">
                <li><strong>Adviser creates tasks</strong> for students in their strand (e.g., Dressmaking tasks for Dressmaking students)</li>
                <li><strong>You see all tasks</strong> for students assigned to you via immersion placement</li>
                <li><strong>Schedule activities</strong> by clicking "Manage" and setting a date for when student should perform it</li>
                <li><strong>Students see only</strong> activities you have scheduled (they can't see or work on unscheduled activities)</li>
                <li><strong>Review and provide feedback</strong> after students complete each activity</li>
            </ol>
            <p class="mb-0"><strong>Note:</strong> If you see no tasks, it means the adviser hasn't created tasks for the student's strand yet, OR no students are assigned to you.</p>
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

        <div class="row">
            <!-- Students List -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-people"></i> My Students</h5>
                    </div>
                    <div class="card-body" style="max-height: 700px; overflow-y: auto;">
                        <?php if (empty($students)): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> No students assigned to you yet.
                            </div>
                        <?php else: ?>
                            <?php foreach ($students as $student): ?>
                                <div class="card student-card mb-2 <?= ($selected_student && $selected_student['id'] == $student['id']) ? 'selected' : '' ?>" 
                                     onclick="window.location.href='task_tracking.php?student_id=<?= $student['id'] ?>'">
                                    <div class="card-body p-3">
                                        <h6 class="mb-1">
                                            <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?>
                                        </h6>
                                        <p class="text-muted small mb-2"><?= htmlspecialchars($student['strand_name'] ?? 'No strand') ?></p>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small>
                                                <span class="badge bg-success"><?= $student['completed_tasks'] ?></span> / 
                                                <span class="badge bg-secondary"><?= $student['total_tasks'] ?></span> tasks
                                            </small>
                                            <?php if ($student['tasks_with_remarks'] > 0): ?>
                                                <small>
                                                    <i class="bi bi-chat-square-text text-primary"></i> 
                                                    <?= $student['tasks_with_remarks'] ?> remarks
                                                </small>
                                            <?php endif; ?>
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
                                    <small><?= htmlspecialchars($selected_student['strand_name'] ?? 'No strand') ?></small>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($student_tasks)): ?>
                                        <div class="alert alert-info">
                                            <i class="bi bi-info-circle"></i> No tasks assigned to this student yet.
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
                                                    <?php $task_num = 1; foreach ($student_tasks as $task): ?>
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
                                                                    <span class="badge bg-secondary">Not Yet</span>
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
                                                                <button type="button" class="btn btn-sm btn-primary" 
                                                                        data-bs-toggle="modal" 
                                                                        data-bs-target="#taskModal<?= $task['tracking_id'] ?>">
                                                                    <i class="bi bi-eye"></i> Manage
                                                                </button>
                                                            </td>
                                                        </tr>

                                                        <!-- Task Details Modal -->
                                                        <div class="modal fade" id="taskModal<?= $task['tracking_id'] ?>" tabindex="-1">
                                                            <div class="modal-dialog modal-lg">
                                                                <div class="modal-content">
                                                                    <div class="modal-header bg-primary text-white">
                                                                        <h5 class="modal-title">Manage Activity: <?= htmlspecialchars($task['sub_number']) ?></h5>
                                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        <!-- Scheduling Section -->
                                                                        <div class="alert alert-info">
                                                                            <h6 class="fw-bold"><i class="bi bi-calendar-plus"></i> Schedule This Activity</h6>
                                                                            <p class="mb-2 small">Set a date for when the student should perform this activity. Once scheduled, the student will be able to see and work on it.</p>
                                                                            <form method="POST" action="" class="row g-2">
                                                                                <input type="hidden" name="schedule_activity" value="1">
                                                                                <input type="hidden" name="tracking_id" value="<?= $task['tracking_id'] ?>">
                                                                                <div class="col-md-8">
                                                                                    <input type="date" name="scheduled_date" class="form-control" 
                                                                                           value="<?= htmlspecialchars($task['scheduled_date'] ?? '') ?>" required>
                                                                                </div>
                                                                                <div class="col-md-4">
                                                                                    <button type="submit" class="btn btn-success w-100">
                                                                                        <i class="bi bi-calendar-check"></i> <?= $task['scheduled_date'] ? 'Update' : 'Schedule' ?>
                                                                                    </button>
                                                                                </div>
                                                                            </form>
                                                                        </div>

                                                                        <hr>

                                                                        <h6 class="fw-bold text-primary"><i class="bi bi-flag-fill"></i> Competency:</h6>
                                                                        <p class="ps-3"><?= htmlspecialchars($task['competency']) ?></p>

                                                                        <h6 class="fw-bold text-primary"><i class="bi bi-clipboard-check"></i> Activity:</h6>
                                                                        <p class="ps-3"><strong><?= htmlspecialchars($task['sub_number']) ?></strong> - <?= htmlspecialchars($task['sub_activity']) ?></p>

                                                                        <div class="row">
                                                                            <div class="col-md-6">
                                                                                <h6 class="fw-bold text-primary"><i class="bi bi-clock"></i> Time Allotment:</h6>
                                                                                <p class="ps-3"><?= htmlspecialchars($task['time_allotment'] ?: 'Not set') ?></p>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <h6 class="fw-bold text-primary"><i class="bi bi-calendar-event"></i> Actual Schedule:</h6>
                                                                                <p class="ps-3"><?= htmlspecialchars($task['actual_schedule'] ?: 'Not set') ?></p>
                                                                            </div>
                                                                        </div>

                                                                        <h6 class="fw-bold text-primary"><i class="bi bi-check-circle"></i> Status:</h6>
                                                                        <p class="ps-3">
                                                                            <span class="badge <?= $badge_class ?>"><?= $status ?></span>
                                                                        </p>

                                                                        <div class="alert alert-light border">
                                                                            <h6 class="fw-bold text-success"><i class="bi bi-person"></i> Student Remarks:</h6>
                                                                            <p class="mb-0"><?= nl2br(htmlspecialchars($task['remarks'] ?: 'No remarks yet')) ?></p>
                                                                        </div>

                                                                        <hr>

                                                                        <!-- Supervisor Feedback Form -->
                                                                        <?php if ($task['status'] === 'Completed'): ?>
                                                                            <div class="alert alert-success">
                                                                                <i class="bi bi-check-circle-fill"></i> Activity completed! You can now provide your feedback.
                                                                            </div>
                                                                        <?php endif; ?>

                                                                        <form method="POST" action="">
                                                                            <input type="hidden" name="save_supervisor_remarks" value="1">
                                                                            <input type="hidden" name="tracking_id" value="<?= $task['tracking_id'] ?>">
                                                                            
                                                                            <h6 class="fw-bold text-warning"><i class="bi bi-chat-square-text"></i> Your Supervisor Feedback:</h6>
                                                                            <textarea name="supervisor_remarks" class="form-control mb-3" rows="4" 
                                                                                      placeholder="Provide feedback on student's performance for this activity..."><?= htmlspecialchars($task['supervisor_remarks'] ?? '') ?></textarea>
                                                                            
                                                                            <button type="submit" class="btn btn-success">
                                                                                <i class="bi bi-save"></i> Save Feedback
                                                                            </button>
                                                                        </form>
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
                                            <strong>Tip:</strong> Review these activities to provide feedback on tasks in the "Task List" tab. 
                                            Use this information to evaluate student performance.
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
                            <h5 class="mt-3 text-muted">Select a student to view their tasks</h5>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Schedule for Multiple Students Modal -->
<div class="modal fade" id="bulkScheduleStudentsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="" id="bulkScheduleStudentsForm">
                <input type="hidden" name="bulk_schedule_students" value="1">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-people-fill"></i> Schedule Task for Multiple Students
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="bi bi-lightbulb"></i> 
                        <strong>How it works:</strong> Select multiple students and assign the same task/activity to all of them at once with the same scheduled date.
                    </div>
                    
                    <div class="row">
                        <!-- Students Selection -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">
                                <i class="bi bi-people"></i> Select Students
                            </label>
                            <div class="border rounded p-3" style="max-height: 300px; overflow-y: auto; background-color: #f8f9fa;">
                                <div class="form-check mb-2">
                                    <input type="checkbox" class="form-check-input" id="selectAllStudents">
                                    <label class="form-check-label fw-bold" for="selectAllStudents">
                                        Select All Students
                                    </label>
                                </div>
                                <hr>
                                <?php if (!empty($students)): ?>
                                    <?php foreach ($students as $student): ?>
                                        <div class="form-check mb-2">
                                            <input type="checkbox" class="form-check-input student-checkbox" 
                                                   name="student_ids[]" 
                                                   value="<?= $student['id'] ?>"
                                                   id="student_<?= $student['id'] ?>"
                                                   data-strand="<?= htmlspecialchars($student['strand_name'] ?? '') ?>">
                                            <label class="form-check-label" for="student_<?= $student['id'] ?>">
                                                <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?>
                                                <br><small class="text-muted"><?= htmlspecialchars($student['strand_name'] ?? 'No strand') ?></small>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted">No students available</p>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted">
                                <span id="selectedStudentsCount">0</span> student(s) selected
                            </small>
                        </div>
                        
                        <!-- Task Selection -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">
                                <i class="bi bi-clipboard-check"></i> Select Task/Activity
                            </label>
                            <select name="sub_activity_id" class="form-select" id="taskSelect" required>
                                <option value="">-- Choose a task --</option>
                                <?php 
                                $current_strand = '';
                                foreach ($all_available_tasks as $task): 
                                    if ($current_strand !== $task['strand_name']) {
                                        if ($current_strand !== '') echo '</optgroup>';
                                        echo '<optgroup label="' . htmlspecialchars($task['strand_name']) . '">';
                                        $current_strand = $task['strand_name'];
                                    }
                                ?>
                                    <option value="<?= $task['sub_activity_id'] ?>" 
                                            data-strand="<?= htmlspecialchars($task['strand_name']) ?>"
                                            data-competency="<?= htmlspecialchars($task['competency']) ?>">
                                        <?= htmlspecialchars($task['sub_number']) ?> - <?= htmlspecialchars($task['sub_activity']) ?>
                                    </option>
                                <?php 
                                endforeach; 
                                if ($current_strand !== '') echo '</optgroup>';
                                ?>
                            </select>
                            <small class="text-muted">Tasks are grouped by strand</small>
                            
                            <div id="taskDetails" class="mt-3 p-3 border rounded bg-light" style="display: none;">
                                <h6 class="fw-bold text-primary">Task Details:</h6>
                                <p class="mb-1"><strong>Competency:</strong></p>
                                <p id="taskCompetency" class="small"></p>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            <i class="bi bi-calendar-event"></i> Schedule Date
                        </label>
                        <input type="date" name="bulk_scheduled_date" class="form-control" 
                               id="bulkStudentsScheduleDate" required>
                        <div class="form-text">All selected students will get this task scheduled on this date</div>
                    </div>

                    <div class="alert alert-warning" id="strandWarning" style="display: none;">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>Note:</strong> Some selected students may not have this task in their strand. The task will only be scheduled for students who have it assigned.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-calendar-check"></i> Schedule for Selected Students
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Single Task Bulk Schedule Modal (removed - replaced with multiple students feature) -->

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Bulk Schedule for Multiple Students
    const selectAllStudents = document.getElementById('selectAllStudents');
    const studentCheckboxes = document.querySelectorAll('.student-checkbox');
    const selectedStudentsCount = document.getElementById('selectedStudentsCount');
    const taskSelect = document.getElementById('taskSelect');
    const taskDetails = document.getElementById('taskDetails');
    const taskCompetency = document.getElementById('taskCompetency');
    const strandWarning = document.getElementById('strandWarning');
    const bulkStudentsScheduleDate = document.getElementById('bulkStudentsScheduleDate');
    
    // Update selected students count
    function updateStudentCount() {
        const checkedBoxes = document.querySelectorAll('.student-checkbox:checked');
        selectedStudentsCount.textContent = checkedBoxes.length;
        
        // Update select all checkbox
        if (selectAllStudents) {
            selectAllStudents.checked = checkedBoxes.length === studentCheckboxes.length && checkedBoxes.length > 0;
        }
    }
    
    // Select all students
    if (selectAllStudents) {
        selectAllStudents.addEventListener('change', function() {
            studentCheckboxes.forEach(function(checkbox) {
                checkbox.checked = selectAllStudents.checked;
            });
            updateStudentCount();
        });
    }
    
    // Individual student checkbox
    studentCheckboxes.forEach(function(checkbox) {
        checkbox.addEventListener('change', updateStudentCount);
    });
    
    // Task selection - show details and check strand compatibility
    if (taskSelect) {
        taskSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            
            if (this.value) {
                const competency = selectedOption.dataset.competency;
                const taskStrand = selectedOption.dataset.strand;
                
                taskCompetency.textContent = competency;
                taskDetails.style.display = 'block';
                
                // Check if any selected students have different strand
                const selectedStudents = document.querySelectorAll('.student-checkbox:checked');
                let hasStrandMismatch = false;
                
                selectedStudents.forEach(function(student) {
                    const studentStrand = student.dataset.strand;
                    if (studentStrand !== taskStrand) {
                        hasStrandMismatch = true;
                    }
                });
                
                strandWarning.style.display = hasStrandMismatch ? 'block' : 'none';
            } else {
                taskDetails.style.display = 'none';
                strandWarning.style.display = 'none';
            }
        });
    }
    
    // Set minimum date to today
    if (bulkStudentsScheduleDate) {
        const today = new Date().toISOString().split('T')[0];
        bulkStudentsScheduleDate.setAttribute('min', today);
        bulkStudentsScheduleDate.value = today;
    }
    
    // Single task checkboxes (if still present for individual student view)
    const selectAllCheckbox = document.getElementById('selectAllTasks');
    const taskCheckboxes = document.querySelectorAll('.task-item-checkbox');
    const bulkActionsBar = document.getElementById('bulkActionsBar');
    const selectedCountSpan = document.getElementById('selectedCount');
    const bulkCountDisplay = document.getElementById('bulkCountDisplay');
    const selectedTasksList = document.getElementById('selectedTasksList');
    const bulkScheduleHiddenInputs = document.getElementById('bulkScheduleHiddenInputs');
    
    // Update bulk actions bar visibility and count
    function updateBulkActions() {
        if (!bulkActionsBar) return;
        
        const checkedBoxes = document.querySelectorAll('.task-item-checkbox:checked');
        const count = checkedBoxes.length;
        
        selectedCountSpan.textContent = count;
        bulkCountDisplay.textContent = count;
        
        if (count > 0) {
            bulkActionsBar.classList.add('show');
            
            // Update selected tasks list in modal
            selectedTasksList.innerHTML = '';
            bulkScheduleHiddenInputs.innerHTML = '';
            
            checkedBoxes.forEach(function(checkbox) {
                const taskNum = checkbox.dataset.taskNum;
                const row = checkbox.closest('tr');
                const competency = row.querySelector('td:nth-child(3)').textContent.trim();
                const subActivity = row.querySelector('td:nth-child(4) strong').textContent.trim();
                
                // Add to list display
                const li = document.createElement('li');
                li.innerHTML = `<small><strong>${subActivity}</strong> - ${competency.substring(0, 50)}...</small>`;
                selectedTasksList.appendChild(li);
                
                // Add hidden input for form submission
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'tracking_ids[]';
                input.value = checkbox.value;
                bulkScheduleHiddenInputs.appendChild(input);
            });
        } else {
            bulkActionsBar.classList.remove('show');
        }
        
        // Update select all checkbox state
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = count === taskCheckboxes.length && count > 0;
        }
    }
    
    // Select all functionality
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            taskCheckboxes.forEach(function(checkbox) {
                checkbox.checked = selectAllCheckbox.checked;
            });
            updateBulkActions();
        });
    }
    
    // Individual checkbox change
    taskCheckboxes.forEach(function(checkbox) {
        checkbox.addEventListener('change', updateBulkActions);
    });
    
    // Set minimum date to today for bulk schedule
    const bulkScheduleDate = document.getElementById('bulkScheduleDate');
    if (bulkScheduleDate) {
        const today = new Date().toISOString().split('T')[0];
        bulkScheduleDate.setAttribute('min', today);
        bulkScheduleDate.value = today;
    }
});
</script>
</body>
</html>
