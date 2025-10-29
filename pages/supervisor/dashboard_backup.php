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

// Get supervisor information
$stmt = $conn->prepare("
    SELECT u.*, c.company_name, c.company_address, c.capacity as company_capacity 
    FROM users u 
    LEFT JOIN companies c ON u.id = c.supervisor_id 
    WHERE u.id = ?
");
$stmt->bind_param('i', $supervisor_id);
$stmt->execute();
$result = $stmt->get_result();
$supervisor = $result->fetch_assoc();
$stmt->close();

// Get students count
$students_stmt = $conn->prepare("
    SELECT COUNT(*) as total_students
    FROM immersion_placements ip
    WHERE ip.supervisor_id = ?
");
$students_stmt->bind_param('i', $supervisor_id);
$students_stmt->execute();
$students_result = $students_stmt->get_result();
$student_count = $students_result->fetch_assoc()['total_students'];
$students_stmt->close();

// Get pending attendance count
$pending_stmt = $conn->prepare("
    SELECT COUNT(*) as pending_count
    FROM student_attendance sa
    JOIN immersion_placements ip ON sa.student_id = ip.student_id
    WHERE ip.supervisor_id = ? AND sa.attendance_status = 'Pending'
");
$pending_stmt->bind_param('i', $supervisor_id);
$pending_stmt->execute();
$pending_result = $pending_stmt->get_result();
$pending_count = $pending_result->fetch_assoc()['pending_count'];
$pending_stmt->close();

// Get tasks with supervisor remarks count
$tasks_stmt = $conn->prepare("
    SELECT COUNT(*) as tasks_with_remarks
    FROM student_task_tracking stt
    JOIN immersion_placements ip ON stt.student_id = ip.student_id
    WHERE ip.supervisor_id = ? AND stt.supervisor_remarks IS NOT NULL AND stt.supervisor_remarks != ''
");
$tasks_stmt->bind_param('i', $supervisor_id);
$tasks_stmt->execute();
$tasks_result = $tasks_stmt->get_result();
$tasks_with_remarks = $tasks_result->fetch_assoc()['tasks_with_remarks'];
$tasks_stmt->close();

// Get working hours schedule
$working_hours_stmt = $conn->prepare("
    SELECT * FROM working_hours_schedule 
    WHERE supervisor_id = ? AND is_active = 1 
    LIMIT 1
");
$working_hours_stmt->bind_param('i', $supervisor_id);
$working_hours_stmt->execute();
$working_hours_result = $working_hours_stmt->get_result();
$working_hours = $working_hours_result->fetch_assoc();
$working_hours_stmt->close();

// Default working hours if not set
if (!$working_hours) {
    $working_hours = [
        'morning_in' => '08:00:00',
        'morning_out' => '11:00:00',
        'afternoon_in' => '13:00:00',
        'afternoon_out' => '16:00:00',
        'schedule_name' => 'Default Schedule'
    ];
}

// Format time to 12-hour format for display
function formatTime12Hour($time24) {
    if (!$time24) return 'N/A';
    $timestamp = strtotime($time24);
    return date('g:i A', $timestamp);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supervisor Dashboard</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <h1 class="h2 mb-4">Welcome, <?= htmlspecialchars($supervisor['firstname'] . ' ' . $supervisor['lastname']) ?>!</h1>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm text-center">
                    <div class="card-body">
                        <i class="bi bi-people text-primary" style="font-size: 3rem;"></i>
                        <h3 class="mt-3"><?= $student_count ?></h3>
                        <p class="text-muted mb-0">Total Students</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm text-center">
                    <div class="card-body">
                        <i class="bi bi-clock-history text-warning" style="font-size: 3rem;"></i>
                        <h3 class="mt-3"><?= $pending_count ?></h3>
                        <p class="text-muted mb-0">Pending Attendance</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm text-center">
                    <div class="card-body">
                        <i class="bi bi-chat-square-text text-success" style="font-size: 3rem;"></i>
                        <h3 class="mt-3"><?= $tasks_with_remarks ?></h3>
                        <p class="text-muted mb-0">Tasks with Feedback</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm text-center">
                    <div class="card-body">
                        <i class="bi bi-building text-info" style="font-size: 3rem;"></i>
                        <h3 class="mt-3 small"><?= htmlspecialchars($supervisor['company_name'] ?? 'N/A') ?></h3>
                        <p class="text-muted mb-0">Company</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Working Hours Card -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title mb-0"><i class="bi bi-clock"></i> Working Hours Schedule</h5>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#workingHoursModal">
                        <i class="bi bi-pencil"></i> Manage Hours
                    </button>
                </div>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-primary"><i class="bi bi-sunrise"></i> Morning Shift</h6>
                            <div class="d-flex justify-content-between">
                                <span>Start:</span>
                                <strong><?= formatTime12Hour($working_hours['morning_in']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>End:</span>
                                <strong><?= formatTime12Hour($working_hours['morning_out']) ?></strong>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-info"><i class="bi bi-sunset"></i> Afternoon Shift</h6>
                            <div class="d-flex justify-content-between">
                                <span>Start:</span>
                                <strong><?= formatTime12Hour($working_hours['afternoon_in']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>End:</span>
                                <strong><?= formatTime12Hour($working_hours['afternoon_out']) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="alert alert-info alert-sm mb-0">
                    <i class="bi bi-info-circle"></i> Students can clock in 1 hour before scheduled time
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row">
            <div class="col-md-3 mb-3">
                <a href="attendance_verification.php" class="text-decoration-none">
                    <div class="card shadow-sm h-100 border-warning">
                        <div class="card-body text-center">
                            <i class="bi bi-clipboard-check text-warning" style="font-size: 3rem;"></i>
                            <h5 class="card-title mt-3">Attendance Verification</h5>
                            <p class="text-muted small">Verify student attendance records</p>
                            <?php if ($pending_count > 0): ?>
                                <span class="badge bg-warning"><?= $pending_count ?> Pending</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-3 mb-3">
                <a href="student_verification.php" class="text-decoration-none">
                    <div class="card shadow-sm h-100 border-primary">
                        <div class="card-body text-center">
                            <i class="bi bi-calendar-check text-primary" style="font-size: 3rem;"></i>
                            <h5 class="card-title mt-3">Student Verification</h5>
                            <p class="text-muted small">Verify student hours and status</p>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-3 mb-3">
                <a href="task_tracking.php" class="text-decoration-none">
                    <div class="card shadow-sm h-100 border-success">
                        <div class="card-body text-center">
                            <i class="bi bi-list-check text-success" style="font-size: 3rem;"></i>
                            <h5 class="card-title mt-3">Task Tracking</h5>
                            <p class="text-muted small">View and provide feedback on student tasks</p>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-3 mb-3">
                <a href="performance_evaluation.php" class="text-decoration-none">
                    <div class="card shadow-sm h-100 border-info">
                        <div class="card-body text-center">
                            <i class="bi bi-clipboard-data text-info" style="font-size: 3rem;"></i>
                            <h5 class="card-title mt-3">Performance Evaluation</h5>
                            <p class="text-muted small">Evaluate student performance</p>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Company Information -->
        <?php if ($supervisor['company_name']): ?>
        <div class="card shadow-sm mt-4">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-building"></i> Company Information</h5>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Company Name:</strong><br><?= htmlspecialchars($supervisor['company_name']) ?></p>
                        <p><strong>Address:</strong><br><?= htmlspecialchars($supervisor['company_address'] ?? 'Not specified') ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Capacity:</strong><br><?= htmlspecialchars($supervisor['company_capacity'] ?? 'Not specified') ?> students</p>
                        <p><strong>Contact:</strong><br><?= htmlspecialchars($supervisor['contact_number']) ?></p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Working Hours Modal -->
<div class="modal fade" id="workingHoursModal" tabindex="-1" aria-labelledby="workingHoursModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="workingHoursModalLabel">
                    <i class="bi bi-clock"></i> Manage Working Hours
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="workingHoursForm">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Set the daily working hours schedule for your students. They can clock in 1 hour before the scheduled time.
                    </div>

                    <!-- Schedule Name -->
                    <div class="mb-4">
                        <label for="scheduleName" class="form-label">Schedule Name</label>
                        <input type="text" class="form-control" id="scheduleName" name="schedule_name" 
                               value="<?= htmlspecialchars($working_hours['schedule_name'] ?? 'Default Schedule') ?>" required>
                    </div>

                    <!-- Morning Shift -->
                    <div class="card mb-3">
                        <div class="card-body">
                            <h6 class="text-primary mb-3"><i class="bi bi-sunrise"></i> Morning Shift</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="morningIn" class="form-label">Start Time</label>
                                    <input type="time" class="form-control" id="morningIn" name="morning_in" 
                                           value="<?= substr($working_hours['morning_in'], 0, 5) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="morningOut" class="form-label">End Time</label>
                                    <input type="time" class="form-control" id="morningOut" name="morning_out" 
                                           value="<?= substr($working_hours['morning_out'], 0, 5) ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Afternoon Shift -->
                    <div class="card mb-3">
                        <div class="card-body">
                            <h6 class="text-info mb-3"><i class="bi bi-sunset"></i> Afternoon Shift</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="afternoonIn" class="form-label">Start Time</label>
                                    <input type="time" class="form-control" id="afternoonIn" name="afternoon_in" 
                                           value="<?= substr($working_hours['afternoon_in'], 0, 5) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="afternoonOut" class="form-label">End Time</label>
                                    <input type="time" class="form-control" id="afternoonOut" name="afternoon_out" 
                                           value="<?= substr($working_hours['afternoon_out'], 0, 5) ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="errorMessage" class="alert alert-danger d-none"></div>
                    <div id="successMessage" class="alert alert-success d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveButton">
                        <i class="bi bi-check-circle"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('workingHoursForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const saveButton = document.getElementById('saveButton');
    const errorMessage = document.getElementById('errorMessage');
    const successMessage = document.getElementById('successMessage');
    
    // Hide previous messages
    errorMessage.classList.add('d-none');
    successMessage.classList.add('d-none');
    
    // Validate times
    const morningIn = document.getElementById('morningIn').value;
    const morningOut = document.getElementById('morningOut').value;
    const afternoonIn = document.getElementById('afternoonIn').value;
    const afternoonOut = document.getElementById('afternoonOut').value;
    
    if (morningIn >= morningOut) {
        errorMessage.textContent = 'Morning start time must be before morning end time';
        errorMessage.classList.remove('d-none');
        return;
    }
    
    if (morningOut >= afternoonIn) {
        errorMessage.textContent = 'Morning end time must be before afternoon start time';
        errorMessage.classList.remove('d-none');
        return;
    }
    
    if (afternoonIn >= afternoonOut) {
        errorMessage.textContent = 'Afternoon start time must be before afternoon end time';
        errorMessage.classList.remove('d-none');
        return;
    }
    
    // Disable button and show loading
    saveButton.disabled = true;
    saveButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';
    
    try {
        const formData = new FormData(this);
        
        // Convert times to 24-hour format with seconds for database
        const data = {
            schedule_name: formData.get('schedule_name'),
            morning_in: morningIn + ':00',
            morning_out: morningOut + ':00',
            afternoon_in: afternoonIn + ':00',
            afternoon_out: afternoonOut + ':00'
        };
        
        const response = await fetch('save_working_hours.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            successMessage.textContent = 'Working hours updated successfully!';
            successMessage.classList.remove('d-none');
            
            // Reload page after 1 second
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            errorMessage.textContent = result.message || 'Failed to update working hours';
            errorMessage.classList.remove('d-none');
            saveButton.disabled = false;
            saveButton.innerHTML = '<i class="bi bi-check-circle"></i> Save Changes';
        }
    } catch (error) {
        console.error('Error:', error);
        errorMessage.textContent = 'An error occurred. Please try again.';
        errorMessage.classList.remove('d-none');
        saveButton.disabled = false;
        saveButton.innerHTML = '<i class="bi bi-check-circle"></i> Save Changes';
    }
});
</script>
</body>
</html>
