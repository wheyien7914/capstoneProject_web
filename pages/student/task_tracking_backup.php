<?php
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';
requireStudent();

if (!isset($conn) || !$conn instanceof mysqli) { 
    $conn = getDBConnection(); 
}

$student_id = $_SESSION['user_id'];

// Get student information with strand
$stmt = $conn->prepare("
    SELECT u.*, s.strand_name, s.id as strand_id
    FROM users u
    LEFT JOIN strands s ON u.strand_id = s.id
    WHERE u.id = ? AND u.user_role = 'student'
");
$stmt->bind_param('i', $student_id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

// Get placement information
$placement_stmt = $conn->prepare("
    SELECT ip.*, c.company_name,
           CONCAT(sup.firstname, ' ', sup.lastname) as supervisor_name,
           sup.contact_number as supervisor_contact,
           CONCAT(adv.firstname, ' ', adv.lastname) as adviser_name,
           adv.contact_number as adviser_contact
    FROM immersion_placements ip
    LEFT JOIN companies c ON ip.supervisor_id = c.supervisor_id
    LEFT JOIN users sup ON ip.supervisor_id = sup.id
    LEFT JOIN users adv ON ip.adviser_id = adv.id
    WHERE ip.student_id = ?
");
$placement_stmt->bind_param('i', $student_id);
$placement_stmt->execute();
$placement_result = $placement_stmt->get_result();
$placement = $placement_result->fetch_assoc();
$placement_stmt->close();

// Get tasks for this student's strand
$tasks_stmt = $conn->prepare("
    SELECT st.*, stt.id as tracking_id, stt.time_allotment, stt.actual_schedule, 
           stt.remarks, stt.supervisor_remarks, stt.status, stt.completion_date
    FROM strand_tasks st
    LEFT JOIN student_task_tracking stt ON st.id = stt.strand_task_id AND stt.student_id = ?
    WHERE st.strand_id = ? AND st.is_active = 1
    ORDER BY st.id ASC
");
$tasks_stmt->bind_param('ii', $student_id, $student['strand_id']);
$tasks_stmt->execute();
$tasks_result = $tasks_stmt->get_result();
$tasks = [];
while ($row = $tasks_result->fetch_assoc()) {
    $tasks[] = $row;
}
$tasks_stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_tasks'])) {
    $success_count = 0;
    $error_count = 0;
    
    foreach ($_POST['tasks'] as $strand_task_id => $task_data) {
        $time_allotment = $task_data['time_allotment'] ?? '';
        $actual_schedule = $task_data['actual_schedule'] ?? '';
        $remarks = $task_data['remarks'] ?? '';
        $status = $task_data['status'] ?? 'not_started';
        
        // Insert or update tracking record
        $update_stmt = $conn->prepare("
            INSERT INTO student_task_tracking 
            (student_id, strand_task_id, time_allotment, actual_schedule, remarks, status, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
            time_allotment = VALUES(time_allotment),
            actual_schedule = VALUES(actual_schedule),
            remarks = VALUES(remarks),
            status = VALUES(status),
            updated_at = NOW()
        ");
        $update_stmt->bind_param('iissss', $student_id, $strand_task_id, $time_allotment, $actual_schedule, $remarks, $status);
        
        if ($update_stmt->execute()) {
            $success_count++;
        } else {
            $error_count++;
        }
        $update_stmt->close();
    }
    
    if ($success_count > 0) {
        $_SESSION['success_message'] = "Task tracking saved successfully! ($success_count tasks updated)";
    }
    if ($error_count > 0) {
        $_SESSION['error_message'] = "Some tasks failed to save. ($error_count errors)";
    }
    
    header('Location: task_tracking.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Tracking - Student Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <style>
        .task-card {
            border-left: 4px solid #0d6efd;
            margin-bottom: 1.5rem;
        }
        .task-card.completed {
            border-left-color: #198754;
            background-color: #f8f9fa;
        }
        .task-card.in-progress {
            border-left-color: #ffc107;
        }
        .status-badge {
            font-size: 0.875rem;
            padding: 0.35rem 0.65rem;
        }
        .student-info-section {
            background-color: #f8f9fa;
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .info-row {
            display: flex;
            padding: 0.5rem 0;
            border-bottom: 1px solid #dee2e6;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            width: 200px;
            color: #495057;
        }
        .info-value {
            flex: 1;
            color: #212529;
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
                <i class="bi bi-list-check"></i> ANNEX C - Task Tracking
            </h1>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <p class="text-muted mb-4">
            Prescribed template for the list of Tasks/Activities to be done during Work Immersion
        </p>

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

        <!-- Student Information -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title mb-3"><i class="bi bi-person-badge"></i> Student Information</h5>
                <div class="student-info-section">
                    <div class="info-row">
                        <div class="info-label">Name of Student:</div>
                        <div class="info-value"><?= htmlspecialchars($student['firstname'] . ' ' . $student['middlename'] . ' ' . $student['lastname']) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">School:</div>
                        <div class="info-value">Can-asujan National High School</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Immersion Site:</div>
                        <div class="info-value"><?= htmlspecialchars($placement['company_name'] ?? 'Not assigned') ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Track:</div>
                        <div class="info-value">Technical Vocational Livelihood (TVL)</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Strand/Specialization:</div>
                        <div class="info-value"><?= htmlspecialchars($student['strand_name'] ?? 'Not assigned') ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Duration:</div>
                        <div class="info-value">
                            <?php if ($placement): ?>
                                <?= date('F j, Y', strtotime($placement['start_date'])) ?> to <?= date('F j, Y', strtotime($placement['end_date'])) ?>
                            <?php else: ?>
                                Not assigned
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Supervisor:</div>
                        <div class="info-value">
                            <?= htmlspecialchars($placement['supervisor_name'] ?? 'Not assigned') ?>
                            <?php if ($placement['supervisor_contact']): ?>
                                <small class="text-muted">(<?= htmlspecialchars($placement['supervisor_contact']) ?>)</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Work Immersion Teacher:</div>
                        <div class="info-value">
                            <?= htmlspecialchars($placement['adviser_name'] ?? 'Not assigned') ?>
                            <?php if ($placement['adviser_contact']): ?>
                                <small class="text-muted">(<?= htmlspecialchars($placement['adviser_contact']) ?>)</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tasks Form -->
        <?php if (empty($tasks)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No tasks have been assigned for your strand yet. Please contact your adviser.
            </div>
        <?php else: ?>
            <form method="POST" action="">
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="card-title mb-4"><i class="bi bi-card-checklist"></i> List of Tasks/Activities</h5>
                        
                        <?php foreach ($tasks as $index => $task): ?>
                            <div class="card task-card <?= $task['status'] === 'completed' ? 'completed' : ($task['status'] === 'in_progress' ? 'in-progress' : '') ?>">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <h6 class="mb-0">
                                            <span class="badge bg-primary"><?= $index + 1 ?></span>
                                            Task #<?= $index + 1 ?>
                                        </h6>
                                        <select name="tasks[<?= $task['id'] ?>][status]" class="form-select form-select-sm w-auto">
                                            <option value="not_started" <?= ($task['status'] ?? 'not_started') === 'not_started' ? 'selected' : '' ?>>Not Started</option>
                                            <option value="in_progress" <?= ($task['status'] ?? '') === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                            <option value="completed" <?= ($task['status'] ?? '') === 'completed' ? 'selected' : '' ?>>Completed</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Competency:</label>
                                        <div class="bg-light p-2 rounded"><?= htmlspecialchars($task['competency']) ?></div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Task/Activity:</label>
                                        <div class="bg-light p-2 rounded"><?= htmlspecialchars($task['task_activity']) ?></div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">Time Allotment:</label>
                                            <input type="text" 
                                                   name="tasks[<?= $task['id'] ?>][time_allotment]" 
                                                   class="form-control" 
                                                   value="<?= htmlspecialchars($task['time_allotment'] ?? '') ?>"
                                                   placeholder="e.g., 2 hours, 30 minutes">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">Actual Schedule:</label>
                                            <input type="text" 
                                                   name="tasks[<?= $task['id'] ?>][actual_schedule]" 
                                                   class="form-control" 
                                                   value="<?= htmlspecialchars($task['actual_schedule'] ?? '') ?>"
                                                   placeholder="e.g., March 15, 2024 - 9:00 AM">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-bold">My Remarks/Notes:</label>
                                        <textarea name="tasks[<?= $task['id'] ?>][remarks]" 
                                                  class="form-control" 
                                                  rows="3"
                                                  placeholder="Enter your notes, observations, challenges, or learnings about this task..."><?= htmlspecialchars($task['remarks'] ?? '') ?></textarea>
                                    </div>

                                    <?php if (!empty($task['supervisor_remarks'])): ?>
                                        <div class="alert alert-info mb-0">
                                            <label class="form-label fw-bold mb-2">
                                                <i class="bi bi-chat-square-text"></i> Supervisor's Feedback:
                                            </label>
                                            <div><?= nl2br(htmlspecialchars($task['supervisor_remarks'])) ?></div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            <strong>Note:</strong> Students shall not be given other activities outside of those previously agreed upon, which are anchored on the stated competencies.
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" name="save_tasks" class="btn btn-primary btn-lg">
                                <i class="bi bi-save"></i> Save Task Tracking
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
