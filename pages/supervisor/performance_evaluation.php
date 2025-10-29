<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
$conn = getDBConnection();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require supervisor role
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'supervisor') {
    header('Location: /capstoneProject/auth/login.php');
    exit;
}

$supervisor_id = $_SESSION['user_id'];

// Get supervisor information
$supervisor_info = $conn->query("SELECT * FROM users WHERE id = $supervisor_id")->fetch_assoc();

// Handle filters
$student_filter = isset($_GET['student']) ? $_GET['student'] : '';
$evaluation_filter = isset($_GET['evaluation']) ? $_GET['evaluation'] : '';

// Fetch students assigned to this supervisor through immersion placements
$sql = "SELECT u.*, s.strand_name, s.target_hours,
    p.start_date, p.end_date, p.status as placement_status,
    c.company_name, c.company_address,
    -- Attendance rate calculation
    (SUM(CASE WHEN sa.attendance_status = 'Present' THEN 1 ELSE 0 END) / NULLIF(COUNT(sa.id),0)) * 100 AS attendance_rate,
    COUNT(sa.id) AS total_days,
    -- Performance score from evaluations
    (SELECT ROUND(AVG(we.grade_equivalent),2) FROM work_immersion_evaluations we WHERE we.student_id = u.id) AS performance_score,
    (SELECT MAX(we.evaluation_date) FROM work_immersion_evaluations we WHERE we.student_id = u.id) AS last_evaluation_date,
    -- Hours rendered from attendance (use hours_worked column)
    SUM(sa.hours_worked) AS rendered_hours
    FROM users u
    INNER JOIN immersion_placements p ON u.id = p.student_id
    LEFT JOIN strands s ON u.strand_id = s.id
    LEFT JOIN companies c ON p.supervisor_id = c.supervisor_id
    LEFT JOIN student_attendance sa ON u.id = sa.student_id
    WHERE u.user_role = 'student' AND p.supervisor_id = ?";

$params = [$supervisor_id];
$types = 'i';

if ($student_filter) {
    $sql .= " AND (u.firstname LIKE ? OR u.lastname LIKE ? OR u.student_id LIKE ? OR c.company_name LIKE ?)";
    $search_param = "%$student_filter%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ssss';
}

$sql .= " GROUP BY u.id, p.id";

if ($evaluation_filter) {
    if ($evaluation_filter === 'excellent') {
        $sql .= " HAVING performance_score >= 90";
    } elseif ($evaluation_filter === 'good') {
        $sql .= " HAVING performance_score >= 75 AND performance_score < 90";
    } elseif ($evaluation_filter === 'needs_improvement') {
        $sql .= " HAVING performance_score < 75";
    }
}

$sql .= " ORDER BY performance_score DESC, attendance_rate DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$students = $stmt->get_result();

// Collect data for chart
$student_rows = [];
if ($students && $students->num_rows > 0) {
    while($row = $students->fetch_assoc()) { 
        $student_rows[] = $row; 
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Evaluation | Supervisor Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .evaluation-card {
            transition: transform 0.2s;
        }
        .evaluation-card:hover {
            transform: translateY(-2px);
        }
        .performance-excellent { border-left: 4px solid #198754; }
        .performance-good { border-left: 4px solid #0dcaf0; }
        .performance-warning { border-left: 4px solid #ffc107; }
        .performance-poor { border-left: 4px solid #dc3545; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <div class="main-content" id="mainContent">
        <main>
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
                <h1 class="h2 mb-0">Performance Evaluation & Monitoring</h1>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-funnel"></i> Filter Students</h5>
                </div>
                <div class="card-body">
                    <form method="get" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Search Student</label>
                            <input type="text" name="student" class="form-control" placeholder="Search by name, ID, or company" value="<?= htmlspecialchars($student_filter) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Performance Level</label>
                            <select name="evaluation" class="form-select">
                                <option value="">All Levels</option>
                                <option value="excellent" <?= $evaluation_filter === 'excellent' ? 'selected' : '' ?>>Excellent (90%+)</option>
                                <option value="good" <?= $evaluation_filter === 'good' ? 'selected' : '' ?>>Good (75-89%)</option>
                                <option value="needs_improvement" <?= $evaluation_filter === 'needs_improvement' ? 'selected' : '' ?>>Needs Improvement (<75%)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i> Filter
                                </button>
                                <a href="performance_evaluation.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-repeat"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Performance Overview Chart -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Performance Overview</h5>
                    <small class="text-muted">Average scores & hours progress</small>
                </div>
                <div class="card-body">
                    <canvas id="performanceChart" height="140"></canvas>
                    <small class="text-muted d-block mt-2">Bars show performance (blue) & hours progress (teal %). Line shows attendance rate.</small>
                </div>
            </div>

            <!-- Student Performance Cards -->
            <div class="row">
                <?php if (count($student_rows) > 0): ?>
                    <?php foreach ($student_rows as $student): 
                        $performance_score = round($student['performance_score'] ?? 0, 1);
                        $attendance_rate = round($student['attendance_rate'] ?? 0, 1);
                        $rendered_hours = (float)($student['rendered_hours'] ?? 0);
                        $target_hours = (int)($student['target_hours'] ?? 80);
                        if ($target_hours <= 0) { $target_hours = 80; }
                        $remaining_hours = max(0, $target_hours - $rendered_hours);
                        $hours_pct = $target_hours > 0 ? min(100, round(($rendered_hours / $target_hours) * 100, 1)) : 0;
                        
                        $performance_class = '';
                        $performance_text = '';
                        
                        if ($performance_score >= 90) {
                            $performance_class = 'performance-excellent';
                            $performance_text = 'Excellent';
                        } elseif ($performance_score >= 75) {
                            $performance_class = 'performance-good';
                            $performance_text = 'Good';
                        } elseif ($performance_score >= 50) {
                            $performance_class = 'performance-warning';
                            $performance_text = 'Needs Improvement';
                        } else {
                            $performance_class = 'performance-poor';
                            $performance_text = 'Poor';
                        }
                    ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card evaluation-card <?= $performance_class ?>">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h5 class="card-title mb-1"><?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?></h5>
                                            <p class="text-muted mb-0 small">
                                                ID: <?= htmlspecialchars($student['student_id']) ?><br>
                                                <?= htmlspecialchars($student['strand_name']) ?>
                                            </p>
                                        </div>
                                        <span class="badge bg-<?= 
                                            $performance_score >= 90 ? 'success' : 
                                            ($performance_score >= 75 ? 'info' : 
                                            ($performance_score >= 50 ? 'warning' : 'danger')) 
                                        ?>">
                                            <?= $performance_text ?>
                                        </span>
                                    </div>
                                    
                                    <!-- Company Information -->
                                    <div class="mb-3">
                                        <div class="small text-muted">
                                            <i class="bi bi-building"></i> <?= htmlspecialchars($student['company_name'] ?: 'No company assigned') ?>
                                        </div>
                                        <div class="small text-muted">
                                            <span class="badge bg-<?= $student['placement_status'] === 'active' ? 'success' : ($student['placement_status'] === 'planned' ? 'warning' : 'secondary') ?>">
                                                <?= ucfirst($student['placement_status'] ?: 'No placement') ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="row text-center mb-3">
                                        <div class="col-4">
                                            <div class="border-end">
                                                <h6 class="text-primary"><?= $performance_score ?>%</h6>
                                                <small class="text-muted">Performance</small>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="border-end">
                                                <h6 class="text-success"><?= $attendance_rate ?>%</h6>
                                                <small class="text-muted">Attendance</small>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <h6 class="text-info"><?= $hours_pct ?>%</h6>
                                            <small class="text-muted">Hours</small>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-2">
                                        <div class="progress" style="height:6px;">
                                            <div class="progress-bar bg-info" role="progressbar" style="width: <?= $hours_pct ?>%" aria-valuenow="<?= $hours_pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                        <div class="d-flex justify-content-between small text-muted mt-1">
                                            <span><?= number_format($rendered_hours, 1) ?>h of <?= $target_hours ?>h</span>
                                            <span><?= number_format($remaining_hours, 1) ?>h left</span>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-2 small text-muted">
                                        Total Days: <?= $student['total_days'] ?>
                                        <?php if (!empty($student['last_evaluation_date'])): ?>
                                            <br>Last Eval: <?= date('M j, Y', strtotime($student['last_evaluation_date'])) ?>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="d-grid">
                                            <a href="student_performance.php?student_id=<?= $student['id'] ?>&tab=daily_performance" class="btn btn-primary">
                                                <i class="bi bi-graph-up"></i> View Performance
                                            </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="bi bi-inbox fs-1 text-muted d-block mb-3"></i>
                            <h5 class="text-muted">No students found</h5>
                            <p class="text-muted">No students assigned to you yet or try adjusting your search filters.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        // Performance Chart
        const ctx = document.getElementById('performanceChart');
        if (ctx) {
            const studentData = <?= json_encode(array_map(function($s) {
                return [
                    'name' => substr($s['firstname'] . ' ' . $s['lastname'], 0, 15),
                    'performance' => round($s['performance_score'] ?? 0, 1),
                    'attendance' => round($s['attendance_rate'] ?? 0, 1),
                    'hours_pct' => ($s['target_hours'] ?? 80) > 0 ? min(100, round((($s['rendered_hours'] ?? 0) / ($s['target_hours'] ?? 80)) * 100, 1)) : 0
                ];
            }, $student_rows)) ?>;

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: studentData.map(s => s.name),
                    datasets: [
                        {
                            label: 'Performance Score (%)',
                            data: studentData.map(s => s.performance),
                            backgroundColor: 'rgba(13, 110, 253, 0.6)',
                            borderColor: 'rgba(13, 110, 253, 1)',
                            borderWidth: 1,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Hours Progress (%)',
                            data: studentData.map(s => s.hours_pct),
                            backgroundColor: 'rgba(13, 202, 240, 0.6)',
                            borderColor: 'rgba(13, 202, 240, 1)',
                            borderWidth: 1,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Attendance Rate (%)',
                            data: studentData.map(s => s.attendance),
                            type: 'line',
                            borderColor: 'rgba(25, 135, 84, 1)',
                            backgroundColor: 'rgba(25, 135, 84, 0.1)',
                            borderWidth: 2,
                            yAxisID: 'y'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: function(value) {
                                    return value + '%';
                                }
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.parsed.y + '%';
                                }
                            }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>