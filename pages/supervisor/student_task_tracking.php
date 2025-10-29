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

// Verify student is assigned to this supervisor
$verify_stmt = $conn->prepare("SELECT 1 FROM immersion_placements WHERE student_id = ? AND supervisor_id = ?");
$verify_stmt->bind_param('ii', $student_id, $supervisor_id);
$verify_stmt->execute();
$verify_result = $verify_stmt->get_result();
$verify_stmt->close();

if (!$verify_result->fetch_assoc()) {
    die("Student not found or not assigned to you.");
}

// Get student info
$student_info_stmt = $conn->prepare("
    SELECT u.id, u.firstname, u.lastname, u.email,
           s.strand_name,
           ip.start_date, ip.end_date
    FROM users u
    LEFT JOIN strands s ON u.strand_id = s.id
    LEFT JOIN immersion_placements ip ON u.id = ip.student_id
    WHERE u.id = ? AND ip.supervisor_id = ?
");
$student_info_stmt->bind_param('ii', $student_id, $supervisor_id);
$student_info_stmt->execute();
$selected_student = $student_info_stmt->get_result()->fetch_assoc();
$student_info_stmt->close();

// Get student's tasks with sub-activities
$student_tasks = [];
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
$tasks_stmt->bind_param('ii', $student_id, $student_id);
$tasks_stmt->execute();
$tasks_result = $tasks_stmt->get_result();
while ($row = $tasks_result->fetch_assoc()) {
    $student_tasks[] = $row;
}
$tasks_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Tracking</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
            padding: 20px;
        }
        .task-row:hover {
            background-color: #f8f9fa;
        }
        .badge-not-started { background-color: #6c757d; }
        .badge-in-progress { background-color: #0dcaf0; color: #000; }
        .badge-completed { background-color: #198754; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <!-- Info Box -->
        <div class="alert alert-info mb-4">
            <h6 class="alert-heading">
                <i class="bi bi-info-circle-fill"></i> Supervisor Task Monitoring
            </h6>
            <p class="mb-0 small">
                <strong>Monitor:</strong> Task progress, completion status, and student remarks for 
                <strong><?= htmlspecialchars($selected_student['firstname'] . ' ' . $selected_student['lastname']) ?></strong>
            </p>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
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
                                <i class="bi bi-clock-history"></i> In Progress (<?= count($active_tasks) ?>)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="completed-tasks-tab" data-bs-toggle="pill" data-bs-target="#completed-tasks" type="button">
                                <i class="bi bi-check-circle"></i> Completed (<?= count($completed_tasks) ?>)
                            </button>
                        </li>
                    </ul>
                    
                    <div class="tab-content">
                        <!-- Active/In Progress Tasks -->
                        <div class="tab-pane fade show active" id="active-tasks" role="tabpanel">
                            <?php if (empty($active_tasks)): ?>
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle-fill"></i> All tasks have been completed and reviewed!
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
                                                        <button type="button" class="btn btn-sm btn-info" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#taskModal<?= $task['tracking_id'] ?>">
                                                            <i class="bi bi-eye"></i> View Details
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
                                                            <i class="bi bi-eye"></i> View Details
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
                    
                    <!-- Modals for all tasks -->
                    <?php foreach ($student_tasks as $task): 
                        $status = $task['status'] ?? 'Not Started';
                        $badge_class = 'badge-not-started';
                        if ($status == 'In Progress') $badge_class = 'badge-in-progress';
                        if ($status == 'Completed') $badge_class = 'badge-completed';
                    ?>
                        <!-- Task Details Modal -->
                        <div class="modal fade" id="taskModal<?= $task['tracking_id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header bg-info text-white">
                                        <h5 class="modal-title">
                                            <i class="bi bi-clipboard-check"></i> Activity: <?= htmlspecialchars($task['sub_number']) ?>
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
                                                        <span class="badge bg-secondary">Not scheduled</span>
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
                                                <p class="ps-3"><?= htmlspecialchars($task['time_allotment'] ?: 'Not set') ?></p>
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
                                        <?php else: ?>
                                            <div class="alert alert-secondary">
                                                <i class="bi bi-info-circle"></i> No student remarks yet.
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($task['supervisor_remarks']): ?>
                                            <div class="alert alert-success">
                                                <h6 class="fw-bold"><i class="bi bi-chat-square-text"></i> Your Supervisor Feedback:</h6>
                                                <p class="mb-0"><?= nl2br(htmlspecialchars($task['supervisor_remarks'])) ?></p>
                                            </div>
                                        <?php else: ?>
                                            <div class="alert alert-warning">
                                                <i class="bi bi-info-circle"></i> You haven't provided feedback for this task yet. You can add feedback in the Task Tracking page.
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
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
