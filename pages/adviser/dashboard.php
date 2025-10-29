<?php 
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
require_once '../../includes/immersion_helpers.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdviser();

$conn = getDBConnection();
$adviser_id = $_SESSION['user_id'];

// Check if this is first login (profile not updated yet)
$adviser_info = $conn->query("SELECT *, last_login FROM users WHERE id = $adviser_id")->fetch_assoc();
$is_first_login = empty($adviser_info['last_login']) || 
                  ($adviser_info['contact_number'] === 'N/A' && $adviser_info['address'] === 'N/A');

// Get adviser information
$adviser_strand_id = $adviser_info['strand_id'] ?? null;

// Get strand information if adviser has a strand assigned
$strand_info = null;
if ($adviser_strand_id) {
    $strand_info = $conn->query("SELECT * FROM strands WHERE id = $adviser_strand_id")->fetch_assoc();
}

// Get count of students that need placement
$students_needing_placement = 0;
if ($adviser_strand_id) {
    $result = $conn->query("SELECT COUNT(*) as total FROM users u 
                           LEFT JOIN immersion_placements ip ON u.id = ip.student_id 
                           WHERE u.user_role = 'student' AND u.strand_id = $adviser_strand_id 
                           AND ip.id IS NULL");
    $students_needing_placement = $result->fetch_assoc()['total'];
}

// Get statistics for adviser's students
$stats = [];

try {
    if ($adviser_strand_id) {
        // Total students in adviser's strand
        $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE user_role = 'student' AND strand_id = $adviser_strand_id");
        $stats['total_students'] = $result->fetch_assoc()['total'];
        
        // Active students (with attendance in last 7 days)
        $result = $conn->query("SELECT COUNT(DISTINCT sa.student_id) as total 
                               FROM student_attendance sa 
                               JOIN users u ON sa.student_id = u.id
                               WHERE u.strand_id = $adviser_strand_id 
                               AND sa.record_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
        $stats['active_students'] = $result->fetch_assoc()['total'];
        
        // Students with good attendance (≥90%)
        $result = $conn->query("SELECT COUNT(*) as total FROM (
            SELECT u.id, 
                   COUNT(CASE WHEN sa.attendance_status = 'Present' THEN 1 END) as present_days,
                   COUNT(sa.id) as total_days,
                   (COUNT(CASE WHEN sa.attendance_status = 'Present' THEN 1 END) / COUNT(sa.id) * 100) as attendance_rate
            FROM users u 
            LEFT JOIN student_attendance sa ON u.id = sa.student_id 
            WHERE u.user_role = 'student' AND u.strand_id = $adviser_strand_id
            GROUP BY u.id
            HAVING total_days > 0 AND attendance_rate >= 90
        ) as good_attendance");
        $stats['good_attendance'] = $result->fetch_assoc()['total'];
        
        // Students needing attention (<75% attendance)
        $result = $conn->query("SELECT COUNT(*) as total FROM (
            SELECT u.id, 
                   COUNT(CASE WHEN sa.attendance_status = 'Present' THEN 1 END) as present_days,
                   COUNT(sa.id) as total_days,
                   (COUNT(CASE WHEN sa.attendance_status = 'Present' THEN 1 END) / COUNT(sa.id) * 100) as attendance_rate
            FROM users u 
            LEFT JOIN student_attendance sa ON u.id = sa.student_id 
            WHERE u.user_role = 'student' AND u.strand_id = $adviser_strand_id
            GROUP BY u.id
            HAVING total_days > 0 AND attendance_rate < 75
        ) as poor_attendance");
        $stats['poor_attendance'] = $result->fetch_assoc()['total'];
        
        // Total hours worked (sum of all hours_worked)
        $result = $conn->query("SELECT COALESCE(SUM(sa.hours_worked), 0) AS total_hours 
                               FROM student_attendance sa 
                               JOIN users u ON sa.student_id = u.id 
                               WHERE u.strand_id = $adviser_strand_id");
        $stats['total_hours'] = round($result->fetch_assoc()['total_hours'] ?? 0, 1);

        // Average evaluation grade (from grade_equivalent column)
        $result = $conn->query("SELECT COALESCE(AVG(we.grade_equivalent), 0) AS avg_eval 
                               FROM work_immersion_evaluations we 
                               JOIN users u ON we.student_id = u.id 
                               WHERE u.strand_id = $adviser_strand_id 
                               AND we.status = 'approved'");
        $stats['avg_evaluation'] = round($result->fetch_assoc()['avg_eval'] ?? 0, 2);

        // Portfolio completion percentage (using completion_percentage column)
        $result = $conn->query("SELECT COALESCE(AVG(ip.completion_percentage), 0) AS avg_portfolio 
                               FROM immersion_portfolio ip 
                               JOIN users u ON ip.student_id = u.id 
                               WHERE u.strand_id = $adviser_strand_id");
        $stats['avg_portfolio'] = round($result->fetch_assoc()['avg_portfolio'] ?? 0, 1);

        // Task completion rate (from student_task_tracking)
        $result = $conn->query("SELECT COUNT(*) as total_tasks,
                               COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_tasks
                               FROM student_task_tracking stt
                               JOIN users u ON stt.student_id = u.id
                               WHERE u.strand_id = $adviser_strand_id");
        $task_data = $result->fetch_assoc();
        $stats['avg_assignments'] = $task_data['total_tasks'] > 0 
            ? round(($task_data['completed_tasks'] / $task_data['total_tasks']) * 100, 1) 
            : 0;

        // Recent activity count (last 7 days)
        $result = $conn->query("SELECT COUNT(*) as total 
                               FROM student_attendance sa 
                               JOIN users u ON sa.student_id = u.id 
                               WHERE u.strand_id = $adviser_strand_id 
                               AND sa.record_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
        $stats['recent_activity'] = $result->fetch_assoc()['total'];
    } else {
        // No strand assigned - show empty stats
        $stats = [
            'total_students' => 0,
            'active_students' => 0,
            'good_attendance' => 0,
            'poor_attendance' => 0,
            'recent_activity' => 0
        ];
        $recent_activities = [];
        $problem_students = [];
    }
    
} catch (Exception $e) {
    $stats = [
        'total_students' => 0,
        'active_students' => 0,
        'good_attendance' => 0,
        'poor_attendance' => 0,
        'recent_activity' => 0
    ];
    $recent_activities = [];
    $problem_students = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adviser Dashboard | School Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>
    <style>
        .welcome-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            border-left: 4px solid;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        }
        .stat-card.primary { border-color: #007bff; }
        .stat-card.success { border-color: #28a745; }
        .stat-card.warning { border-color: #ffc107; }
        .stat-card.danger { border-color: #dc3545; }
        .stat-card.info { border-color: #17a2b8; }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }
        .chart-container {
            position: relative;
            height: 300px;
        }
        .progress-thin {
            height: 8px;
        }
        .metric-badge {
            font-size: 0.85rem;
            padding: 0.35rem 0.65rem;
        }
    </style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content" id="mainContent">
            <!-- First Login Welcome Modal -->
            <?php if ($is_first_login): ?>
            <div class="modal fade" id="welcomeModal" tabindex="-1" aria-labelledby="welcomeModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title" id="welcomeModalLabel">
                                <i class="bi bi-hand-wave me-2"></i>Welcome to Your Dashboard!
                            </h5>
                        </div>
                        <div class="modal-body">
                            <div class="text-center mb-4">
                                <i class="bi bi-person-circle" style="font-size: 5rem; color: #667eea;"></i>
                                <h4 class="mt-3">Hello, <?= htmlspecialchars($adviser_info['firstname']) ?>!</h4>
                                <p class="text-muted">Let's get you started with a few important steps</p>
                            </div>
                            
                            <div class="alert alert-warning">
                                <i class="bi bi-shield-lock-fill me-2"></i>
                                <strong>Important Security Notice:</strong> This appears to be your first login. Please complete the following steps for security and proper setup.
                            </div>
                            
                            <div class="card mb-3 border-primary">
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <span class="badge bg-primary rounded-circle me-2">1</span>
                                        Update Your Profile
                                    </h5>
                                    <p class="card-text mb-2">
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Change your temporary password to a secure one<br>
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Update your contact information and address<br>
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Add a profile picture (optional)
                                    </p>
                                    <a href="/capstoneProject/pages/adviser/profile.php" class="btn btn-primary btn-sm">
                                        <i class="bi bi-person-fill-gear me-1"></i>Go to Profile
                                    </a>
                                </div>
                            </div>
                            
                            <div class="card mb-3 border-success">
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <span class="badge bg-success rounded-circle me-2">2</span>
                                        Manage Student Placements
                                    </h5>
                                    <p class="card-text mb-2">
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Assign students to supervisors/companies<br>
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Set immersion start and end dates<br>
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Track placement status
                                    </p>
                                    <a href="/capstoneProject/pages/adviser/immersion_management.php" class="btn btn-success btn-sm">
                                        <i class="bi bi-building me-1"></i>Go to Immersion Management
                                    </a>
                                </div>
                            </div>
                            
                            <div class="card border-info">
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <span class="badge bg-info rounded-circle me-2">3</span>
                                        Monitor Student Progress
                                    </h5>
                                    <p class="card-text mb-2">
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        View student attendance and performance<br>
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Review portfolio submissions<br>
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Generate reports
                                    </p>
                                    <a href="/capstoneProject/pages/adviser/view_students.php" class="btn btn-info btn-sm">
                                        <i class="bi bi-people me-1"></i>View Students
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary" data-bs-dismiss="modal">
                                <i class="bi bi-check-circle me-1"></i>Got it, let's start!
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Welcome Section -->
            <div class="welcome-section shadow">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="h3 mb-2">
                            <i class="bi bi-sun me-2"></i>Good <?= date('H') < 12 ? 'Morning' : (date('H') < 18 ? 'Afternoon' : 'Evening') ?>, <?= htmlspecialchars($adviser_info['firstname']) ?>!
                        </h1>
                        <?php if ($adviser_strand_id && $strand_info): ?>
                            <p class="mb-0 opacity-90">
                                <i class="bi bi-mortarboard me-2"></i>
                                <?= htmlspecialchars($strand_info['strand_name']) ?> • <?= $stats['total_students'] ?> Students • <?= number_format($stats['total_hours']) ?> Total Hours Rendered
                            </p>
                        <?php else: ?>
                            <p class="mb-0">
                                <i class="bi bi-exclamation-circle me-2"></i>
                                No strand assigned yet. Please contact the administrator.
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="text-white">
                            <h4 class="mb-1"><?= date('l') ?></h4>
                            <p class="mb-0 opacity-90"><?= date('F j, Y') ?></p>
                            <small class="opacity-75"><?= date('g:i A') ?></small>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!$adviser_strand_id): ?>
            <!-- No Strand Assigned Alert -->
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <strong>No Strand Assigned!</strong> You don't have a strand assigned yet. Please contact the administrator to get assigned to a strand.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>

            <?php if ($students_needing_placement > 0 && $adviser_strand_id): ?>
            <!-- Placement Alert -->
            <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <strong>Action Needed!</strong> <?= $students_needing_placement ?> student(s) need placement assignment.
                <a href="/capstoneProject/pages/adviser/immersion_management.php" class="alert-link">Manage Placements →</a>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($adviser_strand_id): ?>
            <!-- Key Metrics Cards -->
            <div class="row g-4 mb-4">
                <!-- Total Students -->
                <div class="col-md-3 col-sm-6">
                    <div class="card stat-card primary shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <p class="text-muted mb-1 small">Total Students</p>
                                    <h2 class="mb-0"><?= $stats['total_students'] ?? 0 ?></h2>
                                </div>
                                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                                    <i class="bi bi-people-fill"></i>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="metric-badge badge bg-primary bg-opacity-10 text-primary">
                                    <i class="bi bi-arrow-up"></i> Active in strand
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Attendance Rate -->
                <div class="col-md-3 col-sm-6">
                    <div class="card stat-card success shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <p class="text-muted mb-1 small">Good Attendance</p>
                                    <h2 class="mb-0"><?= $stats['good_attendance'] ?? 0 ?></h2>
                                    <small class="text-muted">≥90% rate</small>
                                </div>
                                <div class="stat-icon bg-success bg-opacity-10 text-success">
                                    <i class="bi bi-check-circle-fill"></i>
                                </div>
                            </div>
                            <div class="progress progress-thin">
                                <div class="progress-bar bg-success" style="width: <?= $stats['total_students'] > 0 ? round(($stats['good_attendance'] / $stats['total_students']) * 100) : 0 ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Needs Attention -->
                <div class="col-md-3 col-sm-6">
                    <div class="card stat-card warning shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <p class="text-muted mb-1 small">Needs Attention</p>
                                    <h2 class="mb-0"><?= $stats['poor_attendance'] ?? 0 ?></h2>
                                    <small class="text-muted"><75% rate</small>
                                </div>
                                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                                    <i class="bi bi-exclamation-triangle-fill"></i>
                                </div>
                            </div>
                            <?php if ($stats['poor_attendance'] > 0): ?>
                            <a href="/capstoneProject/pages/adviser/view_students.php" class="btn btn-sm btn-warning w-100">
                                <i class="bi bi-eye me-1"></i>View Students
                            </a>
                            <?php else: ?>
                            <span class="metric-badge badge bg-success bg-opacity-10 text-success w-100 text-center">
                                <i class="bi bi-check-circle me-1"></i>All on track
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Total Hours -->
                <div class="col-md-3 col-sm-6">
                    <div class="card stat-card info shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <p class="text-muted mb-1 small">Total Hours Rendered</p>
                                    <h2 class="mb-0"><?= number_format($stats['total_hours'] ?? 0, 1) ?></h2>
                                    <small class="text-muted">hrs</small>
                                </div>
                                <div class="stat-icon bg-info bg-opacity-10 text-info">
                                    <i class="bi bi-clock-fill"></i>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="metric-badge badge bg-info bg-opacity-10 text-info">
                                    Target: <?= $strand_info['target_hours'] ?? 0 ?> hrs/student
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row g-4 mb-4">
                <!-- Attendance Overview Chart -->
                <div class="col-lg-8">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-white border-bottom">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="bi bi-bar-chart-fill text-primary me-2"></i>Student Performance Overview
                                </h5>
                                <a href="/capstoneProject/pages/adviser/view_students.php" class="btn btn-sm btn-outline-primary">
                                    View Details <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="attendanceChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Breakdown -->
                <div class="col-lg-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-0">
                                <i class="bi bi-pie-chart-fill text-success me-2"></i>Attendance Distribution
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="performanceChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Metrics -->
            <div class="row g-4 mb-4">
                <!-- Average Metrics -->
                <div class="col-lg-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-0">
                                <i class="bi bi-graph-up text-info me-2"></i>Average Metrics
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-4">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Evaluation Grade</span>
                                    <strong><?= number_format($stats['avg_evaluation'] ?? 0, 2) ?></strong>
                                </div>
                                <div class="progress progress-thin">
                                    <div class="progress-bar bg-info" style="width: <?= ($stats['avg_evaluation'] ?? 0) * 10 ?>%"></div>
                                </div>
                            </div>
                            <div class="mb-4">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Portfolio Completion</span>
                                    <strong><?= number_format($stats['avg_portfolio'] ?? 0, 1) ?>%</strong>
                                </div>
                                <div class="progress progress-thin">
                                    <div class="progress-bar bg-success" style="width: <?= $stats['avg_portfolio'] ?? 0 ?>%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Task Completion</span>
                                    <strong><?= number_format($stats['avg_assignments'] ?? 0, 1) ?>%</strong>
                                </div>
                                <div class="progress progress-thin">
                                    <div class="progress-bar bg-warning" style="width: <?= $stats['avg_assignments'] ?? 0 ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="col-lg-8">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-0">
                                <i class="bi bi-lightning-fill text-warning me-2"></i>Quick Actions
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <a href="/capstoneProject/pages/adviser/immersion_management.php" class="btn btn-outline-primary w-100 py-3 text-start">
                                        <i class="bi bi-building-check me-2 fs-4"></i>
                                        <div class="d-inline-block">
                                            <div class="fw-bold">Manage Placements</div>
                                            <small class="text-muted">Assign students to supervisors</small>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-md-6">
                                    <a href="/capstoneProject/pages/adviser/task_management.php" class="btn btn-outline-success w-100 py-3 text-start">
                                        <i class="bi bi-list-task me-2 fs-4"></i>
                                        <div class="d-inline-block">
                                            <div class="fw-bold">Manage Tasks</div>
                                            <small class="text-muted">Define strand activities</small>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-md-6">
                                    <a href="/capstoneProject/pages/adviser/view_students.php" class="btn btn-outline-info w-100 py-3 text-start">
                                        <i class="bi bi-people me-2 fs-4"></i>
                                        <div class="d-inline-block">
                                            <div class="fw-bold">View Students</div>
                                            <small class="text-muted">Monitor progress & attendance</small>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-md-6">
                                    <a href="/capstoneProject/pages/adviser/reports.php" class="btn btn-outline-secondary w-100 py-3 text-start">
                                        <i class="bi bi-file-earmark-bar-graph me-2 fs-4"></i>
                                        <div class="d-inline-block">
                                            <div class="fw-bold">Generate Reports</div>
                                            <small class="text-muted">Export performance data</small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php else: ?>
            <!-- No Strand Assigned Message -->
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-inbox" style="font-size: 4rem; color: #6c757d;"></i>
                    <h4 class="mt-3">No Strand Assigned</h4>
                    <p class="text-muted">You don't have a strand assigned yet. Please contact the administrator to get started.</p>
                </div>
            </div>
            <?php endif; ?>

        </div>

    <?php include '../../includes/footer.php'; ?>
    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
    
    <?php if ($is_first_login): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var welcomeModal = new bootstrap.Modal(document.getElementById('welcomeModal'));
            welcomeModal.show();
        });
    </script>
    <?php endif; ?>

    <?php if ($adviser_strand_id): ?>
    <script>
        // Attendance Overview Bar Chart
        const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
        const attendanceChart = new Chart(attendanceCtx, {
            type: 'bar',
            data: {
                labels: ['Total Students', 'Good Attendance', 'Needs Attention', 'Active This Week'],
                datasets: [{
                    label: 'Student Count',
                    data: [
                        <?= $stats['total_students'] ?? 0 ?>,
                        <?= $stats['good_attendance'] ?? 0 ?>,
                        <?= $stats['poor_attendance'] ?? 0 ?>,
                        <?= $stats['active_students'] ?? 0 ?>
                    ],
                    backgroundColor: [
                        'rgba(0, 123, 255, 0.8)',
                        'rgba(40, 167, 69, 0.8)',
                        'rgba(255, 193, 7, 0.8)',
                        'rgba(23, 162, 184, 0.8)'
                    ],
                    borderColor: [
                        'rgb(0, 123, 255)',
                        'rgb(40, 167, 69)',
                        'rgb(255, 193, 7)',
                        'rgb(23, 162, 184)'
                    ],
                    borderWidth: 2,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        },
                        grid: {
                            drawBorder: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Performance Pie Chart
        const performanceCtx = document.getElementById('performanceChart').getContext('2d');
        const performanceChart = new Chart(performanceCtx, {
            type: 'doughnut',
            data: {
                labels: ['Good (≥90%)', 'Average (75-89%)', 'Poor (<75%)'],
                datasets: [{
                    data: [
                        <?= $stats['good_attendance'] ?? 0 ?>,
                        <?= max(0, ($stats['total_students'] ?? 0) - ($stats['good_attendance'] ?? 0) - ($stats['poor_attendance'] ?? 0)) ?>,
                        <?= $stats['poor_attendance'] ?? 0 ?>
                    ],
                    backgroundColor: [
                        'rgba(40, 167, 69, 0.8)',
                        'rgba(255, 193, 7, 0.8)',
                        'rgba(220, 53, 69, 0.8)'
                    ],
                    borderColor: [
                        'rgb(40, 167, 69)',
                        'rgb(255, 193, 7)',
                        'rgb(220, 53, 69)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            font: {
                                size: 11
                            }
                        }
                    }
                },
                cutout: '60%'
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>