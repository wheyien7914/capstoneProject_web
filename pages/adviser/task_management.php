<?php 
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdviser();

$conn = getDBConnection();
$adviser_id = $_SESSION['user_id'];

// Get adviser information and strand
$adviser_info = $conn->query("SELECT *, strand_id FROM users WHERE id = $adviser_id")->fetch_assoc();
$adviser_strand_id = $adviser_info['strand_id'] ?? null;

if (!$adviser_strand_id) {
    $_SESSION['error'] = "You need to have a strand assigned to manage tasks.";
    header('Location: dashboard.php');
    exit;
}

// Get strand information
$strand_info = $conn->query("SELECT * FROM strands WHERE id = $adviser_strand_id")->fetch_assoc();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_task':
                $task_number = $conn->real_escape_string($_POST['task_number']);
                $task_title = $conn->real_escape_string($_POST['task_title']);
                $competency = $conn->real_escape_string($_POST['competency']);
                
                // Insert main task
                $query = "INSERT INTO strand_tasks (strand_id, task_number, task_title, competency, task_activity) 
                         VALUES ($adviser_strand_id, '$task_number', '$task_title', '$competency', '$task_title')";
                
                if ($conn->query($query)) {
                    $new_task_id = $conn->insert_id;
                    
                    // Insert sub-activities
                    if (isset($_POST['sub_activities']) && is_array($_POST['sub_activities'])) {
                        $display_order = 1;
                        foreach ($_POST['sub_activities'] as $sub_activity) {
                            if (!empty(trim($sub_activity['number'])) && !empty(trim($sub_activity['description']))) {
                                $sub_number = $conn->real_escape_string($sub_activity['number']);
                                $sub_desc = $conn->real_escape_string($sub_activity['description']);
                                
                                $sub_query = "INSERT INTO task_sub_activities (strand_task_id, sub_number, sub_activity, display_order) 
                                             VALUES ($new_task_id, '$sub_number', '$sub_desc', $display_order)";
                                $conn->query($sub_query);
                                $display_order++;
                            }
                        }
                    }
                    
                    // Auto-create tracking records for all students in this strand for each sub-activity
                    $sub_activities_result = $conn->query("SELECT id FROM task_sub_activities WHERE strand_task_id = $new_task_id");
                    while ($sub_row = $sub_activities_result->fetch_assoc()) {
                        $sub_id = $sub_row['id'];
                        $auto_create_query = "INSERT IGNORE INTO student_task_tracking (student_id, strand_task_id, sub_activity_id, status, created_at)
                                             SELECT u.id, $new_task_id, $sub_id, 'Not Started', NOW()
                                             FROM users u
                                             WHERE u.user_role = 'student' AND u.strand_id = $adviser_strand_id";
                        $conn->query($auto_create_query);
                    }
                    
                    $_SESSION['success'] = "Task with sub-activities added successfully and assigned to all students!";
                } else {
                    $_SESSION['error'] = "Error adding task: " . $conn->error;
                }
                break;
                
            case 'edit_task':
                $task_id = (int)$_POST['task_id'];
                $task_number = $conn->real_escape_string($_POST['task_number']);
                $task_title = $conn->real_escape_string($_POST['task_title']);
                $competency = $conn->real_escape_string($_POST['competency']);
                
                $query = "UPDATE strand_tasks 
                         SET task_number = '$task_number', task_title = '$task_title', competency = '$competency', updated_at = NOW()
                         WHERE id = $task_id AND strand_id = $adviser_strand_id";
                
                if ($conn->query($query)) {
                    // Delete existing sub-activities
                    $conn->query("DELETE FROM task_sub_activities WHERE strand_task_id = $task_id");
                    
                    // Insert updated sub-activities
                    if (isset($_POST['sub_activities']) && is_array($_POST['sub_activities'])) {
                        $display_order = 1;
                        foreach ($_POST['sub_activities'] as $sub_activity) {
                            if (!empty(trim($sub_activity['number'])) && !empty(trim($sub_activity['description']))) {
                                $sub_number = $conn->real_escape_string($sub_activity['number']);
                                $sub_desc = $conn->real_escape_string($sub_activity['description']);
                                
                                $sub_query = "INSERT INTO task_sub_activities (strand_task_id, sub_number, sub_activity, display_order) 
                                             VALUES ($task_id, '$sub_number', '$sub_desc', $display_order)";
                                if ($conn->query($sub_query)) {
                                    $new_sub_id = $conn->insert_id;
                                    // Create tracking records for new sub-activities
                                    $auto_create = "INSERT IGNORE INTO student_task_tracking (student_id, strand_task_id, sub_activity_id, status)
                                                   SELECT u.id, $task_id, $new_sub_id, 'Not Started'
                                                   FROM users u
                                                   WHERE u.user_role = 'student' AND u.strand_id = $adviser_strand_id";
                                    $conn->query($auto_create);
                                }
                                $display_order++;
                            }
                        }
                    }
                    
                    $_SESSION['success'] = "Task updated successfully!";
                } else {
                    $_SESSION['error'] = "Error updating task: " . $conn->error;
                }
                break;
                
            case 'delete_task':
                $task_id = (int)$_POST['task_id'];
                
                // Check if any students have progress on this task
                $check_usage = $conn->query("SELECT COUNT(*) as count FROM student_task_tracking WHERE strand_task_id = $task_id AND status != 'Not Started'");
                $progress_count = $check_usage->fetch_assoc()['count'];
                
                if ($progress_count > 0) {
                    $_SESSION['error'] = "Cannot delete task. $progress_count student(s) have already started working on it.";
                } else {
                    // Delete will cascade to sub_activities and student_task_tracking
                    $query = "DELETE FROM strand_tasks WHERE id = $task_id AND strand_id = $adviser_strand_id";
                    if ($conn->query($query)) {
                        $_SESSION['success'] = "Task deleted successfully!";
                    } else {
                        $_SESSION['error'] = "Error deleting task: " . $conn->error;
                    }
                }
                break;
                
            case 'toggle_active':
                $task_id = (int)$_POST['task_id'];
                $is_active = (int)$_POST['is_active'];
                
                $query = "UPDATE strand_tasks SET is_active = $is_active WHERE id = $task_id AND strand_id = $adviser_strand_id";
                
                if ($conn->query($query)) {
                    if ($is_active == 1) {
                        // Ensure all students have tracking records for all sub-activities
                        $sub_activities = $conn->query("SELECT id FROM task_sub_activities WHERE strand_task_id = $task_id");
                        while ($sub = $sub_activities->fetch_assoc()) {
                            $sub_id = $sub['id'];
                            $auto_create = "INSERT IGNORE INTO student_task_tracking (student_id, strand_task_id, sub_activity_id, status)
                                           SELECT u.id, $task_id, $sub_id, 'Not Started'
                                           FROM users u
                                           WHERE u.user_role = 'student' AND u.strand_id = $adviser_strand_id";
                            $conn->query($auto_create);
                        }
                    }
                    
                    $_SESSION['success'] = "Task status updated successfully!";
                } else {
                    $_SESSION['error'] = "Error updating task status: " . $conn->error;
                }
                break;
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get tasks with sub-activities for this strand
$tasks_query = "SELECT st.* FROM strand_tasks st 
                WHERE st.strand_id = $adviser_strand_id 
                ORDER BY st.task_number ASC, st.id ASC";
$tasks_result = $conn->query($tasks_query);

// Get student count
$student_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_role = 'student' AND strand_id = $adviser_strand_id")->fetch_assoc()['count'];

// Get total assignments count
$assignments_count = $conn->query("SELECT COUNT(*) as count FROM student_task_tracking stt 
                                  JOIN strand_tasks st ON stt.strand_task_id = st.id 
                                  WHERE st.strand_id = $adviser_strand_id")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Management | School Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <style>
        .task-card {
            transition: all 0.3s ease;
        }
        .task-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important;
        }
        .sub-activity-item {
            background: #f8f9fa;
            border-left: 3px solid #0d6efd;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            border-radius: 0.25rem;
        }
        .sub-activity-number {
            font-weight: bold;
            color: #0d6efd;
            min-width: 50px;
            display: inline-block;
        }
    </style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Task Management</h1>
                <p class="text-muted">Manage work immersion tasks and activities for <strong><?= htmlspecialchars($strand_info['strand_name']) ?></strong> strand</p>
            </div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTaskModal">
                <i class="bi bi-plus-circle me-2"></i>Add New Task
            </button>
        </div>

        <!-- Alerts -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- Info Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <i class="bi bi-list-task text-primary" style="font-size: 2.5rem;"></i>
                        <h3 class="mt-2 mb-0"><?= $tasks_result->num_rows ?></h3>
                        <p class="text-muted mb-0">Total Tasks</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <i class="bi bi-people text-success" style="font-size: 2.5rem;"></i>
                        <h3 class="mt-2 mb-0"><?= $student_count ?></h3>
                        <p class="text-muted mb-0">Students in Strand</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <i class="bi bi-mortarboard text-info" style="font-size: 2.5rem;"></i>
                        <h3 class="mt-2 mb-0"><?= htmlspecialchars($strand_info['strand_name']) ?></h3>
                        <p class="text-muted mb-0">Your Strand</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <i class="bi bi-check-circle text-warning" style="font-size: 2.5rem;"></i>
                        <h3 class="mt-2 mb-0"><?= $assignments_count ?></h3>
                        <p class="text-muted mb-0">Activity Assignments</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Template Info -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">
                    <i class="bi bi-info-circle text-primary me-2"></i>About Work Immersion Task Template
                </h5>
            </div>
            <div class="card-body">
                <p class="mb-2"><strong>ANNEX C:</strong> Prescribed template for the list of Tasks/Activities to be done during Work Immersion</p>
                <p class="text-muted mb-2">
                    Each task can have multiple sub-activities (e.g., 1.1, 1.2, 1.3) that students complete individually. 
                    Supervisors will schedule each sub-activity and students track their progress on each one.
                </p>
                <div class="alert alert-info mt-3 mb-0">
                    <i class="bi bi-lightbulb me-2"></i>
                    <strong>Example:</strong> Task "1. Garment Construction" can have sub-activities like:
                    <ul class="mb-0 mt-2">
                        <li><strong>1.1</strong> Plan garment design</li>
                        <li><strong>1.2</strong> Take client's body measurement</li>
                        <li><strong>1.3</strong> Draft basic/block pattern</li>
                        <li><strong>1.4</strong> Cut pattern</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Tasks List -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom">
                <h5 class="mb-0">
                    <i class="bi bi-list-check me-2"></i>Task List
                </h5>
            </div>
            <div class="card-body">
                <?php if ($tasks_result->num_rows === 0): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 4rem; color: #dee2e6;"></i>
                        <h5 class="text-muted mt-3">No tasks created yet</h5>
                        <p class="text-muted">Click "Add New Task" to create your first task with sub-activities</p>
                        <div class="alert alert-warning text-start mt-4 mx-auto" style="max-width: 600px;">
                            <h6><i class="bi bi-lightbulb"></i> What happens when you create tasks:</h6>
                            <ul class="mb-0">
                                <li>Tasks are created for <strong><?= htmlspecialchars($strand_info['strand_name']) ?></strong> strand</li>
                                <li>All students in this strand get these tasks automatically</li>
                                <li>Supervisors of these students will see the tasks</li>
                                <li>Supervisors schedule when students perform each activity</li>
                            </ul>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php 
                        $tasks_result->data_seek(0); // Reset pointer
                        while ($task = $tasks_result->fetch_assoc()): 
                            // Get sub-activities for this task
                            $sub_query = "SELECT * FROM task_sub_activities WHERE strand_task_id = {$task['id']} ORDER BY display_order ASC";
                            $sub_result = $conn->query($sub_query);
                            
                            // Get completion stats
                            $stats_query = "SELECT 
                                           COUNT(*) as total_assignments,
                                           SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed_count
                                           FROM student_task_tracking 
                                           WHERE strand_task_id = {$task['id']}";
                            $stats = $conn->query($stats_query)->fetch_assoc();
                        ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card task-card shadow-sm h-100">
                                    <div class="card-header bg-primary text-white">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0">
                                                <i class="bi bi-flag-fill me-2"></i>Task <?= htmlspecialchars($task['task_number']) ?>
                                            </h6>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" 
                                                       <?= $task['is_active'] ? 'checked' : '' ?>
                                                       onchange="toggleTask(<?= $task['id'] ?>, this.checked)">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <h6 class="card-title"><?= htmlspecialchars($task['task_title']) ?></h6>
                                        <p class="card-text text-muted small">
                                            <strong>Competency:</strong><br>
                                            <?= htmlspecialchars($task['competency']) ?>
                                        </p>
                                        
                                        <hr>
                                        
                                        <h6 class="small fw-bold mb-2">Sub-Activities:</h6>
                                        <?php if ($sub_result->num_rows > 0): ?>
                                            <?php while ($sub = $sub_result->fetch_assoc()): ?>
                                                <div class="sub-activity-item">
                                                    <span class="sub-activity-number"><?= htmlspecialchars($sub['sub_number']) ?></span>
                                                    <span><?= htmlspecialchars($sub['sub_activity']) ?></span>
                                                </div>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <p class="text-muted small mb-0">No sub-activities defined</p>
                                        <?php endif; ?>
                                        
                                        <hr>
                                        
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <small class="text-muted">Progress:</small>
                                            <small class="fw-bold"><?= $stats['completed_count'] ?> / <?= $stats['total_assignments'] ?></small>
                                        </div>
                                        <?php 
                                        $progress = $stats['total_assignments'] > 0 
                                            ? round(($stats['completed_count'] / $stats['total_assignments']) * 100) 
                                            : 0;
                                        ?>
                                        <div class="progress mb-3" style="height: 8px;">
                                            <div class="progress-bar bg-success" style="width: <?= $progress ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-white">
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-outline-primary flex-fill" 
                                                    onclick="editTask(<?= $task['id'] ?>)">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger" 
                                                    onclick="deleteTask(<?= $task['id'] ?>)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Task Modal -->
<div class="modal fade" id="addTaskModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add New Task</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_task">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Task Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="task_number" placeholder="e.g., 1" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Task Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="task_title" placeholder="e.g., Garment Construction" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Competency <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="competency" rows="2" placeholder="e.g., LO 1. Construct Simple Garments" required></textarea>
                    </div>
                    
                    <hr>
                    
                    <div class="mb-3">
                        <label class="form-label">Sub-Activities <span class="text-danger">*</span></label>
                        <p class="text-muted small">Add individual activities that students will perform and track separately</p>
                        
                        <div id="subActivitiesContainer">
                            <div class="row mb-2 sub-activity-row">
                                <div class="col-md-3">
                                    <input type="text" class="form-control" name="sub_activities[0][number]" placeholder="1.1" required>
                                </div>
                                <div class="col-md-8">
                                    <input type="text" class="form-control" name="sub_activities[0][description]" placeholder="Plan garment design" required>
                                </div>
                                <div class="col-md-1">
                                    <button type="button" class="btn btn-sm btn-danger" onclick="removeSubActivity(this)" disabled>
                                        <i class="bi bi-x"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addSubActivity()">
                            <i class="bi bi-plus"></i> Add Another Sub-Activity
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Save Task
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Task Modal -->
<div class="modal fade" id="editTaskModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Task</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="" id="editTaskForm">
                <input type="hidden" name="action" value="edit_task">
                <input type="hidden" name="task_id" id="edit_task_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Task Number</label>
                        <input type="text" class="form-control" name="task_number" id="edit_task_number" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Task Title</label>
                        <input type="text" class="form-control" name="task_title" id="edit_task_title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Competency</label>
                        <textarea class="form-control" name="competency" id="edit_competency" rows="2" required></textarea>
                    </div>
                    
                    <hr>
                    
                    <div class="mb-3">
                        <label class="form-label">Sub-Activities</label>
                        <div id="editSubActivitiesContainer"></div>
                        <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addEditSubActivity()">
                            <i class="bi bi-plus"></i> Add Sub-Activity
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-save"></i> Update Task
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
<script>
let subActivityCounter = 1;

function addSubActivity() {
    const container = document.getElementById('subActivitiesContainer');
    const newRow = document.createElement('div');
    newRow.className = 'row mb-2 sub-activity-row';
    newRow.innerHTML = `
        <div class="col-md-3">
            <input type="text" class="form-control" name="sub_activities[${subActivityCounter}][number]" placeholder="1.${subActivityCounter + 1}" required>
        </div>
        <div class="col-md-8">
            <input type="text" class="form-control" name="sub_activities[${subActivityCounter}][description]" placeholder="Activity description" required>
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-sm btn-danger" onclick="removeSubActivity(this)">
                <i class="bi bi-x"></i>
            </button>
        </div>
    `;
    container.appendChild(newRow);
    subActivityCounter++;
}

function removeSubActivity(button) {
    button.closest('.sub-activity-row').remove();
}

let editSubActivityCounter = 0;

function addEditSubActivity() {
    const container = document.getElementById('editSubActivitiesContainer');
    const newRow = document.createElement('div');
    newRow.className = 'row mb-2 sub-activity-row';
    newRow.innerHTML = `
        <div class="col-md-3">
            <input type="text" class="form-control" name="sub_activities[${editSubActivityCounter}][number]" placeholder="1.${editSubActivityCounter + 1}" required>
        </div>
        <div class="col-md-8">
            <input type="text" class="form-control" name="sub_activities[${editSubActivityCounter}][description]" placeholder="Activity description" required>
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-sm btn-danger" onclick="removeSubActivity(this)">
                <i class="bi bi-x"></i>
            </button>
        </div>
    `;
    container.appendChild(newRow);
    editSubActivityCounter++;
}

function editTask(taskId) {
    // Fetch task data via AJAX
    fetch(`get_task.php?id=${taskId}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_task_id').value = data.id;
            document.getElementById('edit_task_number').value = data.task_number;
            document.getElementById('edit_task_title').value = data.task_title;
            document.getElementById('edit_competency').value = data.competency;
            
            // Load sub-activities
            const container = document.getElementById('editSubActivitiesContainer');
            container.innerHTML = '';
            editSubActivityCounter = 0;
            
            data.sub_activities.forEach((sub, index) => {
                const newRow = document.createElement('div');
                newRow.className = 'row mb-2 sub-activity-row';
                newRow.innerHTML = `
                    <div class="col-md-3">
                        <input type="text" class="form-control" name="sub_activities[${index}][number]" value="${sub.sub_number}" required>
                    </div>
                    <div class="col-md-8">
                        <input type="text" class="form-control" name="sub_activities[${index}][description]" value="${sub.sub_activity}" required>
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-sm btn-danger" onclick="removeSubActivity(this)" ${index === 0 ? 'disabled' : ''}>
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                `;
                container.appendChild(newRow);
                editSubActivityCounter++;
            });
            
            new bootstrap.Modal(document.getElementById('editTaskModal')).show();
        });
}

function deleteTask(taskId) {
    if (confirm('Are you sure you want to delete this task? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_task">
            <input type="hidden" name="task_id" value="${taskId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function toggleTask(taskId, isActive) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="toggle_active">
        <input type="hidden" name="task_id" value="${taskId}">
        <input type="hidden" name="is_active" value="${isActive ? 1 : 0}">
    `;
    document.body.appendChild(form);
    form.submit();
}
</script>
</body>
</html>
