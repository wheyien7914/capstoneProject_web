<?php 
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require supervisor role
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'supervisor') {
    header('Location: /capstoneProject/auth/login.php');
    exit;
}

$conn = getDBConnection();
$supervisor_id = $_SESSION['user_id'];

// Get supervisor information with company details
$supervisor_info = $conn->query("SELECT u.*, c.company_name, c.company_address, c.capacity as company_capacity 
                                 FROM users u 
                                 LEFT JOIN companies c ON u.id = c.supervisor_id 
                                 WHERE u.id = $supervisor_id")->fetch_assoc();

// Get students assigned to this supervisor
$students_query = "SELECT u.*, s.strand_name, ip.start_date, ip.end_date,
                          CONCAT(u.firstname, ' ', u.lastname) as full_name
                   FROM users u
                   JOIN immersion_placements ip ON u.id = ip.student_id
                   LEFT JOIN strands s ON u.strand_id = s.id
                   WHERE ip.supervisor_id = $supervisor_id AND u.user_role = 'student'
                   ORDER BY u.lastname, u.firstname";
$students_result = $conn->query($students_query);

// Get task summary for each student
$task_summaries = [];
if ($students_result->num_rows > 0) {
    $student_ids = [];
    while ($student = $students_result->fetch_assoc()) {
        $student_ids[] = $student['id'];
    }
    $students_result->data_seek(0); // Reset pointer
    
    if (!empty($student_ids)) {
        $ids_str = implode(',', $student_ids);
        $task_summary_query = "SELECT 
            stt.student_id,
            COUNT(st.id) as total_tasks,
            SUM(CASE WHEN stt.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
            SUM(CASE WHEN stt.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_tasks,
            SUM(CASE WHEN stt.status = 'not_started' OR stt.status IS NULL THEN 1 ELSE 0 END) as not_started_tasks
            FROM strand_tasks st
            LEFT JOIN student_task_tracking stt ON st.id = stt.strand_task_id AND stt.student_id IN ($ids_str)
            JOIN users u ON stt.student_id = u.id OR u.id IN ($ids_str)
            WHERE st.strand_id IN (SELECT DISTINCT strand_id FROM users WHERE id IN ($ids_str)) AND st.is_active = 1
            GROUP BY stt.student_id";
        $task_summary_result = $conn->query($task_summary_query);
        
        while ($summary = $task_summary_result->fetch_assoc()) {
            $task_summaries[$summary['student_id']] = $summary;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Task Monitoring | Supervisor Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <style>
        .task-progress-bar {
            height: 20px;
            background-color: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
        }
        .progress-segment {
            height: 100%;
            float: left;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: bold;
            color: white;
            text-shadow: 1px 1px 1px rgba(0,0,0,0.5);
        }
        .progress-completed { background-color: #28a745; }
        .progress-in-progress { background-color: #ffc107; }
        .progress-not-started { background-color: #6c757d; }
        
        .student-card {
            transition: transform 0.2s;
            border-left: 4px solid #007bff;
        }
        .student-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .task-list {
            max-height: 400px;
            overflow-y: auto;
        }
        .task-item {
            border-left: 3px solid #dee2e6;
            padding: 10px;
            margin-bottom: 8px;
            background-color: #f8f9fa;
        }
        .task-item.completed { border-left-color: #28a745; }
        .task-item.in-progress { border-left-color: #ffc107; }
        .task-item.not-started { border-left-color: #6c757d; }
    </style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Student Task Monitoring</h1>
            <p class="text-muted">Monitor work immersion tasks for students at <strong><?= htmlspecialchars($supervisor_info['company_name']) ?></strong></p>
        </div>
        <div class="text-end">
            <span class="badge bg-primary"><?= $students_result->num_rows ?> Students</span>
        </div>
    </div>

    <?php if ($students_result->num_rows > 0): ?>
        <!-- Students Grid -->
        <div class="row g-4">
            <?php while ($student = $students_result->fetch_assoc()): ?>
                <?php 
                $student_id = $student['id'];
                $task_summary = $task_summaries[$student_id] ?? ['total_tasks' => 0, 'completed_tasks' => 0, 'in_progress_tasks' => 0, 'not_started_tasks' => 0];
                $total_tasks = $task_summary['total_tasks'];
                $completed = $task_summary['completed_tasks'];
                $in_progress = $task_summary['in_progress_tasks'];
                $not_started = $task_summary['not_started_tasks'];
                
                $completion_percentage = $total_tasks > 0 ? round(($completed / $total_tasks) * 100) : 0;
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card student-card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><?= htmlspecialchars($student['full_name']) ?></h6>
                            <span class="badge bg-info"><?= htmlspecialchars($student['strand_name']) ?></span>
                        </div>
                        <div class="card-body">
                            <!-- Student Info -->
                            <div class="mb-3">
                                <small class="text-muted">Student ID: <?= htmlspecialchars($student['student_id']) ?></small><br>
                                <small class="text-muted">Duration: <?= date('M d', strtotime($student['start_date'])) ?> - <?= date('M d, Y', strtotime($student['end_date'])) ?></small>
                            </div>
                            
                            <!-- Progress Overview -->
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small">Overall Progress</span>
                                    <span class="badge bg-<?= $completion_percentage >= 80 ? 'success' : ($completion_percentage >= 50 ? 'warning' : 'secondary') ?>">
                                        <?= $completion_percentage ?>%
                                    </span>
                                </div>
                                
                                <?php if ($total_tasks > 0): ?>
                                    <div class="task-progress-bar">
                                        <?php if ($completed > 0): ?>
                                            <div class="progress-segment progress-completed" style="width: <?= ($completed / $total_tasks) * 100 ?>%">
                                                <?= $completed ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($in_progress > 0): ?>
                                            <div class="progress-segment progress-in-progress" style="width: <?= ($in_progress / $total_tasks) * 100 ?>%">
                                                <?= $in_progress ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($not_started > 0): ?>
                                            <div class="progress-segment progress-not-started" style="width: <?= ($not_started / $total_tasks) * 100 ?>%">
                                                <?= $not_started ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="row mt-2">
                                        <div class="col-4 text-center">
                                            <small class="text-success"><i class="bi bi-check-circle"></i> <?= $completed ?></small>
                                        </div>
                                        <div class="col-4 text-center">
                                            <small class="text-warning"><i class="bi bi-clock"></i> <?= $in_progress ?></small>
                                        </div>
                                        <div class="col-4 text-center">
                                            <small class="text-secondary"><i class="bi bi-circle"></i> <?= $not_started ?></small>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted">
                                        <i class="bi bi-info-circle"></i> No tasks assigned yet
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Action Button -->
                            <button class="btn btn-primary btn-sm w-100" onclick="viewStudentTasks(<?= $student_id ?>, '<?= addslashes($student['full_name']) ?>')">
                                <i class="bi bi-list-task me-1"></i>View Tasks Details
                            </button>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <!-- No Students -->
        <div class="text-center py-5">
            <i class="bi bi-people text-muted" style="font-size: 4rem;"></i>
            <h4 class="text-muted mt-3">No Students Assigned</h4>
            <p class="text-muted">You don't have any students assigned for work immersion yet.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Student Tasks Modal -->
<div class="modal fade" id="studentTasksModal" tabindex="-1" aria-labelledby="studentTasksModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="studentTasksModalLabel">
                    <i class="bi bi-list-task me-2"></i>Task Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="tasksContent">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
<script>
function viewStudentTasks(studentId, studentName) {
    document.getElementById('studentTasksModalLabel').innerHTML = 
        '<i class="bi bi-list-task me-2"></i>Tasks for ' + studentName;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('studentTasksModal'));
    modal.show();
    
    // Load tasks via AJAX
    fetch(`/capstoneProject/api/get_student_tasks.php?student_id=${studentId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayStudentTasks(data.data);
            } else {
                document.getElementById('tasksContent').innerHTML = 
                    '<div class="alert alert-warning">Error loading tasks: ' + data.message + '</div>';
            }
        })
        .catch(error => {
            document.getElementById('tasksContent').innerHTML = 
                '<div class="alert alert-danger">Error loading tasks. Please try again.</div>';
        });
}

function displayStudentTasks(data) {
    const { studentInfo, tasks } = data;
    
    let html = `
        <!-- Student Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">Student Information</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless">
                            <tr><td><strong>Name:</strong></td><td>${studentInfo.name}</td></tr>
                            <tr><td><strong>Grade & Section:</strong></td><td>${studentInfo.grade_section}</td></tr>
                            <tr><td><strong>School:</strong></td><td>${studentInfo.school}</td></tr>
                            <tr><td><strong>Strand:</strong></td><td>${studentInfo.strand}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless">
                            <tr><td><strong>Immersion Site:</strong></td><td>${studentInfo.immersion_site}</td></tr>
                            <tr><td><strong>Track:</strong></td><td>${studentInfo.track}</td></tr>
                            <tr><td><strong>Duration:</strong></td><td>${studentInfo.duration}</td></tr>
                            <tr><td><strong>Teacher:</strong></td><td>${studentInfo.teacher}</td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Tasks List -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Work Immersion Tasks</h6>
            </div>
            <div class="card-body">
                <div class="task-list">
    `;
    
    if (tasks.length > 0) {
        tasks.forEach((task, index) => {
            const statusClass = task.status.replace('_', '-');
            const statusIcon = task.status === 'completed' ? 'check-circle-fill' : 
                             task.status === 'in_progress' ? 'clock-fill' : 'circle';
            const statusText = task.status === 'not_started' ? 'Not Started' :
                             task.status === 'in_progress' ? 'In Progress' : 'Completed';
            
            html += `
                <div class="task-item ${statusClass}">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <h6 class="mb-1">${task.competency}</h6>
                            <div class="task-activities mb-2" style="white-space: pre-line; font-size: 0.9em;">
                                ${task.task_activity}
                            </div>
                            ${task.time_allotment ? `<small class="text-muted"><strong>Time Allotment:</strong> ${task.time_allotment}</small><br>` : ''}
                            ${task.actual_schedule ? `<small class="text-muted"><strong>Schedule:</strong> ${task.actual_schedule}</small><br>` : ''}
                            ${task.remarks ? `<small class="text-muted"><strong>Remarks:</strong> ${task.remarks}</small>` : ''}
                        </div>
                        <div class="text-end">
                            <span class="badge bg-${statusClass === 'completed' ? 'success' : statusClass === 'in-progress' ? 'warning' : 'secondary'}">
                                <i class="bi bi-${statusIcon} me-1"></i>${statusText}
                            </span>
                        </div>
                    </div>
                </div>
            `;
        });
    } else {
        html += '<div class="text-center text-muted">No tasks available for this student.</div>';
    }
    
    html += `
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('tasksContent').innerHTML = html;
}
</script>
</body>
</html>