<?php 
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';

// Start session if not already started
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
                $competency = $conn->real_escape_string($_POST['competency']);
                $task_activity = $conn->real_escape_string($_POST['task_activity']);
                
                $query = "INSERT INTO strand_tasks (strand_id, competency, task_activity) 
                         VALUES ($adviser_strand_id, '$competency', '$task_activity')";
                
                if ($conn->query($query)) {
                    $new_task_id = $conn->insert_id;
                    
                    // Auto-create tracking records for all students in this strand
                    $auto_create_query = "INSERT IGNORE INTO student_task_tracking (student_id, strand_task_id, status, created_at)
                                         SELECT u.id, $new_task_id, 'not_started', NOW()
                                         FROM users u
                                         WHERE u.user_role = 'student' AND u.strand_id = $adviser_strand_id";
                    $conn->query($auto_create_query); // Execute but don't check for errors (students might be added later)
                    
                    $_SESSION['success'] = "Task added successfully and assigned to all students in this strand!";
                } else {
                    $_SESSION['error'] = "Error adding task: " . $conn->error;
                }
                break;
                
            case 'edit_task':
                $task_id = (int)$_POST['task_id'];
                $competency = $conn->real_escape_string($_POST['competency']);
                $task_activity = $conn->real_escape_string($_POST['task_activity']);
                
                $query = "UPDATE strand_tasks 
                         SET competency = '$competency', task_activity = '$task_activity', updated_at = NOW()
                         WHERE id = $task_id AND strand_id = $adviser_strand_id";
                
                if ($conn->query($query)) {
                    $_SESSION['success'] = "Task updated successfully!";
                } else {
                    $_SESSION['error'] = "Error updating task: " . $conn->error;
                }
                break;
                
            case 'delete_task':
                $task_id = (int)$_POST['task_id'];
                
                // First check if any students are using this task
                $check_usage = $conn->query("SELECT COUNT(*) as count FROM student_task_tracking WHERE strand_task_id = $task_id");
                $usage_count = $check_usage->fetch_assoc()['count'];
                
                if ($usage_count > 0) {
                    $_SESSION['error'] = "Cannot delete task. It is currently assigned to $usage_count student(s).";
                } else {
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
                    // If activating a task, ensure all students have tracking records
                    if ($is_active == 1) {
                        $auto_create_query = "INSERT IGNORE INTO student_task_tracking (student_id, strand_task_id, status, created_at)
                                             SELECT u.id, $task_id, 'not_started', NOW()
                                             FROM users u
                                             WHERE u.user_role = 'student' AND u.strand_id = $adviser_strand_id";
                        $conn->query($auto_create_query);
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

// Get tasks for this strand
$tasks_query = "SELECT st.* 
                FROM strand_tasks st 
                WHERE st.strand_id = $adviser_strand_id 
                ORDER BY st.id ASC";
$tasks_result = $conn->query($tasks_query);

// Get count of students using each task
$task_usage_query = "SELECT strand_task_id, COUNT(*) as usage_count 
                     FROM student_task_tracking stt 
                     JOIN strand_tasks st ON stt.strand_task_id = st.id 
                     WHERE st.strand_id = $adviser_strand_id 
                     GROUP BY strand_task_id";
$task_usage_result = $conn->query($task_usage_query);
$task_usage = [];
while ($row = $task_usage_result->fetch_assoc()) {
    $task_usage[$row['strand_task_id']] = $row['usage_count'];
}

// Get student count for this strand
$student_count_query = "SELECT COUNT(*) as count FROM users WHERE user_role = 'student' AND strand_id = $adviser_strand_id";
$student_count = $conn->query($student_count_query)->fetch_assoc()['count'];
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
            transition: transform 0.2s;
            border-left: 4px solid #007bff;
        }
        .task-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .task-activity {
            white-space: pre-line;
            line-height: 1.6;
        }
        .competency-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .task-status-active {
            border-left-color: #28a745;
        }
        .task-status-inactive {
            border-left-color: #dc3545;
            opacity: 0.7;
        }
        .usage-badge {
            font-size: 0.8rem;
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
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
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
                        <h3 class="mt-2 mb-0"><?= array_sum($task_usage) ?></h3>
                        <p class="text-muted mb-0">Task Assignments</p>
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
                <p class="text-muted mb-0">
                    This template helps organize and track student activities during their work immersion period. 
                    Tasks are specific to your strand and will be used by students to track their progress during the immersion program.
                </p>
                <div class="alert alert-warning mt-3 mb-0">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <strong>Important:</strong> Students shall not be given other activities outside of those previously agreed upon, which are anchored on the stated competencies.
                </div>
            </div>
        </div>

        <!-- Tasks List -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom">
                <h5 class="mb-0">
                    <i class="bi bi-list-check text-primary me-2"></i>List of Tasks/Activities
                </h5>
            </div>
            <div class="card-body">
                <?php if ($tasks_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th width="25%">Competencies</th>
                                    <th width="45%">Tasks/Activities</th>
                                    <th width="10%">Status</th>
                                    <th width="10%">Usage</th>
                                    <th width="10%">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $tasks_result->data_seek(0); // Reset pointer ?>
                                <?php while ($task = $tasks_result->fetch_assoc()): ?>
                                    <tr class="<?= $task['is_active'] ? 'task-status-active' : 'task-status-inactive' ?>">
                                        <td>
                                            <strong><?= htmlspecialchars($task['competency']) ?></strong>
                                        </td>
                                        <td>
                                            <div class="task-activity"><?= htmlspecialchars($task['task_activity']) ?></div>
                                        </td>
                                        <td>
                                            <?php if ($task['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info usage-badge">
                                                <?= $task_usage[$task['id']] ?? 0 ?> students
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-outline-primary" 
                                                        onclick="editTask(<?= $task['id'] ?>, '<?= addslashes($task['competency']) ?>', '<?= addslashes($task['task_activity']) ?>')">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-<?= $task['is_active'] ? 'warning' : 'success' ?>" 
                                                        onclick="toggleTaskStatus(<?= $task['id'] ?>, <?= $task['is_active'] ? 0 : 1 ?>)">
                                                    <i class="bi bi-<?= $task['is_active'] ? 'pause' : 'play' ?>"></i>
                                                </button>
                                                <?php if (($task_usage[$task['id']] ?? 0) == 0): ?>
                                                    <button type="button" class="btn btn-outline-danger" 
                                                            onclick="deleteTask(<?= $task['id'] ?>)">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-list-task text-muted" style="font-size: 4rem;"></i>
                        <h4 class="text-muted mt-3">No Tasks Available</h4>
                        <p class="text-muted">Start by adding tasks for your strand's work immersion program.</p>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTaskModal">
                            <i class="bi bi-plus-circle me-2"></i>Add First Task
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Task Modal -->
<div class="modal fade" id="addTaskModal" tabindex="-1" aria-labelledby="addTaskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="addTaskModalLabel">
                        <i class="bi bi-plus-circle me-2"></i>Add New Task
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_task">
                    
                    <div class="mb-3">
                        <label for="competency" class="form-label">Competency <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="competency" name="competency" required
                               placeholder="e.g., Draft and cut pattern">
                        <div class="form-text">Enter the main competency or skill area</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="task_activity" class="form-label">Tasks/Activities <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="task_activity" name="task_activity" rows="6" required
                                  placeholder="e.g., 1.1. Plan garment design&#10;1.2. Take client's body measurement&#10;1.3. Draft basic/ block pattern&#10;1.4. Cut pattern"></textarea>
                        <div class="form-text">Enter the specific tasks and activities. Use new lines to separate each task.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i>Add Task
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Task Modal -->
<div class="modal fade" id="editTaskModal" tabindex="-1" aria-labelledby="editTaskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="editTaskModalLabel">
                        <i class="bi bi-pencil me-2"></i>Edit Task
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit_task">
                    <input type="hidden" name="task_id" id="edit_task_id">
                    
                    <div class="mb-3">
                        <label for="edit_competency" class="form-label">Competency <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_competency" name="competency" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_task_activity" class="form-label">Tasks/Activities <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="edit_task_activity" name="task_activity" rows="6" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i>Update Task
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden forms for actions -->
<form id="toggleStatusForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="toggle_active">
    <input type="hidden" name="task_id" id="toggle_task_id">
    <input type="hidden" name="is_active" id="toggle_is_active">
</form>

<form id="deleteTaskForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete_task">
    <input type="hidden" name="task_id" id="delete_task_id">
</form>

<?php include '../../includes/footer.php'; ?>
<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
<script>
function editTask(taskId, competency, taskActivity) {
    document.getElementById('edit_task_id').value = taskId;
    document.getElementById('edit_competency').value = competency;
    document.getElementById('edit_task_activity').value = taskActivity;
    
    var editModal = new bootstrap.Modal(document.getElementById('editTaskModal'));
    editModal.show();
}

function toggleTaskStatus(taskId, newStatus) {
    var action = newStatus ? 'activate' : 'deactivate';
    if (confirm('Are you sure you want to ' + action + ' this task?')) {
        document.getElementById('toggle_task_id').value = taskId;
        document.getElementById('toggle_is_active').value = newStatus;
        document.getElementById('toggleStatusForm').submit();
    }
}

function deleteTask(taskId) {
    if (confirm('Are you sure you want to delete this task? This action cannot be undone.')) {
        document.getElementById('delete_task_id').value = taskId;
        document.getElementById('deleteTaskForm').submit();
    }
}
</script>
</body>
</html>