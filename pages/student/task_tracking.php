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

// Get tasks with sub-activities for this student (ONLY SCHEDULED ONES)
$tasks_stmt = $conn->prepare("
    SELECT st.task_number, st.task_title, st.competency,
           tsa.id as sub_activity_id, tsa.sub_number, tsa.sub_activity,
           stt.id as tracking_id, stt.time_allotment, stt.actual_schedule, 
           stt.remarks, stt.supervisor_remarks, stt.status, stt.scheduled_date, stt.completion_date
    FROM strand_tasks st
    INNER JOIN task_sub_activities tsa ON st.id = tsa.strand_task_id
    INNER JOIN student_task_tracking stt ON tsa.id = stt.sub_activity_id AND stt.student_id = ?
    WHERE st.strand_id = ? AND st.is_active = 1 AND stt.scheduled_date IS NOT NULL
    ORDER BY stt.scheduled_date ASC, st.task_number ASC, tsa.display_order ASC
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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_activity'])) {
    $tracking_id = (int)$_POST['tracking_id'];
    $time_allotment = $_POST['time_allotment'] ?? '';
    $actual_schedule = $_POST['actual_schedule'] ?? '';
    $remarks = $_POST['remarks'] ?? '';
    $status = $_POST['status'] ?? 'Not Started';
    
    // Update tracking record
    $update_stmt = $conn->prepare("
        UPDATE student_task_tracking 
        SET time_allotment = ?, 
            actual_schedule = ?, 
            remarks = ?, 
            status = ?,
            completion_date = CASE WHEN ? = 'Completed' AND completion_date IS NULL THEN CURDATE() ELSE completion_date END,
            updated_at = NOW()
        WHERE id = ? AND student_id = ?
    ");
    $update_stmt->bind_param('sssssii', $time_allotment, $actual_schedule, $remarks, $status, $status, $tracking_id, $student_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_message'] = "Activity tracking saved successfully!";
    } else {
        $_SESSION['error_message'] = "Failed to save activity: " . $conn->error;
    }
    $update_stmt->close();
    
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
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i> Your supervisor has not scheduled any activities for you yet. Please wait for your supervisor to assign activities.
            </div>
        <?php else: ?>
            <!-- Table View -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="card-title mb-4"><i class="bi bi-card-checklist"></i> Scheduled Activities</h5>
                    <p class="text-muted">Complete each activity as scheduled by your supervisor. You can only see and work on activities that have been scheduled for you.</p>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th width="20%">Competencies</th>
                                    <th width="25%">Tasks/Activities</th>
                                    <th width="12%">Scheduled Date</th>
                                    <th width="12%">Time Allotment</th>
                                    <th width="13%">Actual Schedule</th>
                                    <th width="10%">Status</th>
                                    <th width="8%">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tasks as $task): ?>
                                    <tr class="<?= $task['status'] === 'Completed' ? 'table-success' : ($task['status'] === 'In Progress' ? 'table-warning' : '') ?>">
                                        <td><?= htmlspecialchars($task['competency']) ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($task['sub_number']) ?></strong> 
                                            <?= htmlspecialchars($task['sub_activity']) ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?= date('M d, Y', strtotime($task['scheduled_date'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($task['time_allotment'] ?: '-') ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($task['actual_schedule'] ?: '-') ?>
                                        </td>
                                        <td>
                                            <?php
                                            $badge_class = 'secondary';
                                            if ($task['status'] === 'Completed') $badge_class = 'success';
                                            elseif ($task['status'] === 'In Progress') $badge_class = 'warning';
                                            ?>
                                            <span class="badge bg-<?= $badge_class ?>"><?= $task['status'] ?></span>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-primary" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#activityModal<?= $task['tracking_id'] ?>">
                                                <i class="bi bi-pencil"></i> Update
                                            </button>
                                        </td>
                                    </tr>

                                    <!-- Activity Update Modal -->
                                    <div class="modal fade" id="activityModal<?= $task['tracking_id'] ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title">Update Activity Progress</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="">
                                                    <input type="hidden" name="save_activity" value="1">
                                                    <input type="hidden" name="tracking_id" value="<?= $task['tracking_id'] ?>">
                                                    
                                                    <div class="modal-body">
                                                        <div class="alert alert-info">
                                                            <strong>Task:</strong> <?= htmlspecialchars($task['sub_number']) ?> - <?= htmlspecialchars($task['sub_activity']) ?><br>
                                                            <strong>Scheduled for:</strong> <?= date('F j, Y', strtotime($task['scheduled_date'])) ?>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">Competency:</label>
                                                            <div class="bg-light p-2 rounded"><?= htmlspecialchars($task['competency']) ?></div>
                                                        </div>

                                                        <div class="row mb-3">
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-bold">Time Allotment <span class="text-danger">*</span></label>
                                                                <input type="text" 
                                                                       name="time_allotment" 
                                                                       class="form-control" 
                                                                       value="<?= htmlspecialchars($task['time_allotment'] ?? '') ?>"
                                                                       placeholder="e.g., 2 hours, 30 minutes"
                                                                       required>
                                                                <small class="text-muted">How long did it take you to complete this activity?</small>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-bold">Actual Schedule <span class="text-danger">*</span></label>
                                                                <input type="date" 
                                                                       name="actual_schedule" 
                                                                       class="form-control" 
                                                                       value="<?= htmlspecialchars($task['actual_schedule'] ?? '') ?>"
                                                                       required>
                                                                <small class="text-muted">When did you actually perform this?</small>
                                                            </div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                                                            <select name="status" class="form-select" required>
                                                                <option value="Not Started" <?= $task['status'] === 'Not Started' ? 'selected' : '' ?>>Not Started</option>
                                                                <option value="In Progress" <?= $task['status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                                                <option value="Completed" <?= $task['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                                            </select>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">My Remarks/Notes:</label>
                                                            <textarea name="remarks" 
                                                                      class="form-control" 
                                                                      rows="4"
                                                                      placeholder="Enter your notes, observations, challenges, or learnings about this activity..."><?= htmlspecialchars($task['remarks'] ?? '') ?></textarea>
                                                        </div>

                                                        <?php if (!empty($task['supervisor_remarks'])): ?>
                                                            <div class="alert alert-success">
                                                                <label class="form-label fw-bold mb-2">
                                                                    <i class="bi bi-chat-square-text"></i> Supervisor's Feedback:
                                                                </label>
                                                                <div><?= nl2br(htmlspecialchars($task['supervisor_remarks'])) ?></div>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary">
                                                            <i class="bi bi-save"></i> Save Progress
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="alert alert-warning mt-3">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>Note:</strong> You can only see activities that your supervisor has scheduled. Complete each activity before your supervisor schedules the next one.
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
