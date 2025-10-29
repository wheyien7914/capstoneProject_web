    <?php
    // /pages/admin/dashboard.php

    require_once '../../includes/db.php';
    require_once '../../includes/auth_functions.php';

    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Verify admin access
    requireAdmin();

    // Fetch statistics from database
    $stats = [];
    $conn = getDBConnection(); // Get the MySQLi connection

try {
    // Total students
    $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE user_role = 'student'");
    $stats['total_students'] = $result->fetch_assoc()['total'];
    
    // Total teachers/advisers
    $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE user_role = 'adviser'");
    $stats['total_advisers'] = $result->fetch_assoc()['total'];
    
    // Total supervisors
    $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE user_role = 'supervisor'");
    $stats['total_supervisors'] = $result->fetch_assoc()['total'];
    
    // Students currently on active immersion placements
    $result = $conn->query("SELECT COUNT(DISTINCT student_id) as total FROM immersion_placements 
                        WHERE status = 'active'");
    $stats['active_students'] = $result->fetch_assoc()['total'];
    
    // Total strands
    $result = $conn->query("SELECT COUNT(*) as total FROM strands");
    $stats['total_strands'] = $result->fetch_assoc()['total'];
    
    // Total companies
    $result = $conn->query("SELECT COUNT(*) as total FROM companies");
    $stats['total_companies'] = $result->fetch_assoc()['total'];
    
    // Today's attendance
    $result = $conn->query("SELECT COUNT(*) as total FROM student_attendance WHERE record_date = CURDATE()");
    $stats['today_attendance'] = $result->fetch_assoc()['total'];
    
    // Total hours logged
    $result = $conn->query("SELECT COALESCE(SUM(hours_worked), 0) as total FROM student_attendance");
    $stats['total_hours'] = $result->fetch_assoc()['total'];
    
    // Attendance rate calculation
    $stats['attendance_rate'] = $stats['active_students'] > 0 
        ? round(($stats['today_attendance'] / $stats['active_students']) * 100, 1) 
        : 0;
    
    // Placement rate
    $stats['placement_rate'] = $stats['total_students'] > 0 
        ? round(($stats['active_students'] / $stats['total_students']) * 100, 1) 
        : 0;
    
    // Get attendance trend (last 7 days)
    $result = $conn->query("
        SELECT 
            record_date,
            COUNT(DISTINCT student_id) as student_count,
            SUM(CASE WHEN attendance_status = 'Present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN attendance_status = 'Late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN attendance_status = 'Absent' THEN 1 ELSE 0 END) as absent
        FROM student_attendance 
        WHERE record_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY record_date
        ORDER BY record_date ASC
    ");
    $attendance_trend = [];
    while ($row = $result->fetch_assoc()) {
        $attendance_trend[] = $row;
    }
    
    // Get user role distribution
    $result = $conn->query("
        SELECT user_role, COUNT(*) as count
        FROM users
        WHERE user_role IN ('student', 'adviser', 'supervisor')
        GROUP BY user_role
    ");
    $user_distribution = [];
    while ($row = $result->fetch_assoc()) {
        $user_distribution[] = $row;
    }
    
    // Get strand distribution
    $result = $conn->query("
        SELECT s.strand_name, COUNT(u.id) as student_count 
        FROM strands s 
        LEFT JOIN users u ON s.id = u.strand_id AND u.user_role = 'student' 
        GROUP BY s.id, s.strand_name
        ORDER BY student_count DESC
    ");
    $strand_distribution = [];
    while ($row = $result->fetch_assoc()) {
        $strand_distribution[] = $row;
    }
    
} catch (Exception $e) {
    // If there's an error, set default values
    $stats = [
        'total_students' => 0,
        'total_advisers' => 0,
        'total_supervisors' => 0,
        'active_students' => 0,
        'total_strands' => 0,
        'total_companies' => 0,
        'today_attendance' => 0,
        'total_hours' => 0,
        'attendance_rate' => 0,
        'placement_rate' => 0
    ];
    $attendance_trend = [];
    $user_distribution = [];
    $strand_distribution = [];
}    // Close the connection
    $conn->close();
    ?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Dashboard | School Portal</title>
        <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
        <style>
            .welcome-section {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 2rem;
                border-radius: 15px;
                margin-bottom: 2rem;
                box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            }
            
            .metric-card {
                background: white;
                border-radius: 12px;
                padding: 1.5rem;
                box-shadow: 0 2px 10px rgba(0,0,0,0.08);
                transition: all 0.3s ease;
                border-left: 4px solid;
                height: 100%;
            }
            
            .metric-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            }
            
            .metric-card.blue { border-left-color: #667eea; }
            .metric-card.green { border-left-color: #28a745; }
            .metric-card.yellow { border-left-color: #ffc107; }
            .metric-card.cyan { border-left-color: #17a2b8; }
            .metric-card.purple { border-left-color: #6f42c1; }
            .metric-card.orange { border-left-color: #fd7e14; }
            
            .metric-value {
                font-size: 2rem;
                font-weight: bold;
                line-height: 1;
                margin: 0.5rem 0;
            }
            
            .metric-label {
                color: #6c757d;
                font-size: 0.85rem;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            
            .stat-icon {
                width: 45px;
                height: 45px;
                border-radius: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.3rem;
                margin-bottom: 0.5rem;
            }
            
            .stat-icon.blue { background: rgba(102, 126, 234, 0.1); color: #667eea; }
            .stat-icon.green { background: rgba(40, 167, 69, 0.1); color: #28a745; }
            .stat-icon.yellow { background: rgba(255, 193, 7, 0.1); color: #ffc107; }
            .stat-icon.cyan { background: rgba(23, 162, 184, 0.1); color: #17a2b8; }
            .stat-icon.purple { background: rgba(111, 66, 193, 0.1); color: #6f42c1; }
            .stat-icon.orange { background: rgba(253, 126, 20, 0.1); color: #fd7e14; }
            
            .chart-container {
                position: relative;
                height: 300px;
                margin-top: 1rem;
            }
            
            .quick-action-btn {
                padding: 0.6rem 1.2rem;
                border-radius: 8px;
                font-size: 0.9rem;
                transition: all 0.3s ease;
            }
            
            .quick-action-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            }
        </style>
    </head>
    <body>
        <?php include __DIR__ . '/../../includes/header.php'; ?>
        <!-- Sidebar auto-reveals on mouse hover, no toggle icon needed -->
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content" id="mainContent">
            <!-- Main Content -->
            <main>
                <!-- Welcome Section -->
                <div class="welcome-section">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-2"><i class="bi bi-shield-check"></i> Admin Dashboard</h2>
                            <p class="mb-0">System Overview & Management</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <h4 class="mb-0"><i class="bi bi-calendar-event"></i> <?php echo date('l'); ?></h4>
                            <p class="mb-0"><?php echo date('F j, Y'); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Key Metrics Row -->
                <div class="row g-3 mb-4">
                    <div class="col-md-2">
                        <div class="metric-card blue">
                            <div class="stat-icon blue">
                                <i class="bi bi-people"></i>
                            </div>
                            <div class="metric-value" style="color: #667eea;"><?php echo $stats['total_students']; ?></div>
                            <div class="metric-label">Total Students</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="metric-card green">
                            <div class="stat-icon green">
                                <i class="bi bi-person-badge"></i>
                            </div>
                            <div class="metric-value" style="color: #28a745;"><?php echo $stats['total_advisers']; ?></div>
                            <div class="metric-label">Advisers</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="metric-card cyan">
                            <div class="stat-icon cyan">
                                <i class="bi bi-person-check"></i>
                            </div>
                            <div class="metric-value" style="color: #17a2b8;"><?php echo $stats['total_supervisors']; ?></div>
                            <div class="metric-label">Supervisors</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="metric-card yellow">
                            <div class="stat-icon yellow">
                                <i class="bi bi-activity"></i>
                            </div>
                            <div class="metric-value" style="color: #ffc107;"><?php echo $stats['active_students']; ?></div>
                            <div class="metric-label">Active Immersions</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="metric-card purple">
                            <div class="stat-icon purple">
                                <i class="bi bi-journals"></i>
                            </div>
                            <div class="metric-value" style="color: #6f42c1;"><?php echo $stats['total_strands']; ?></div>
                            <div class="metric-label">Strands</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="metric-card orange">
                            <div class="stat-icon orange">
                                <i class="bi bi-building"></i>
                            </div>
                            <div class="metric-value" style="color: #fd7e14;"><?php echo $stats['total_companies']; ?></div>
                            <div class="metric-label">Companies</div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row g-4 mb-4">
                    <!-- Attendance Trend -->
                    <div class="col-md-8">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-graph-up text-primary"></i> Attendance Trend (Last 7 Days)</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="attendanceChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- User Distribution -->
                    <div class="col-md-4">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-pie-chart text-success"></i> User Distribution</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="userChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards Row -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="card shadow-sm">
                            <div class="card-body text-center">
                                <i class="bi bi-calendar-check text-success" style="font-size: 2rem;"></i>
                                <h3 class="mt-2"><?php echo $stats['today_attendance']; ?></h3>
                                <p class="text-muted mb-0">Today's Attendance</p>
                                <small class="text-success"><?php echo $stats['attendance_rate']; ?>% rate</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm">
                            <div class="card-body text-center">
                                <i class="bi bi-graph-up text-warning" style="font-size: 2rem;"></i>
                                <h3 class="mt-2"><?php echo $stats['placement_rate']; ?>%</h3>
                                <p class="text-muted mb-0">Placement Rate</p>
                                <small class="text-muted"><?php echo $stats['active_students']; ?> of <?php echo $stats['total_students']; ?> placed</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm">
                            <div class="card-body text-center">
                                <i class="bi bi-clock-history text-info" style="font-size: 2rem;"></i>
                                <h3 class="mt-2"><?php echo number_format($stats['total_hours'], 0); ?></h3>
                                <p class="text-muted mb-0">Total Hours Logged</p>
                                <small class="text-muted">All students combined</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm">
                            <div class="card-body text-center">
                                <i class="bi bi-people text-primary" style="font-size: 2rem;"></i>
                                <h3 class="mt-2"><?php echo $stats['total_students'] + $stats['total_advisers'] + $stats['total_supervisors']; ?></h3>
                                <p class="text-muted mb-0">Total Users</p>
                                <small class="text-muted">Across all roles</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-lightning text-warning"></i> Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <a href="/capstoneProject/pages/admin/manage_users.php" class="btn btn-primary quick-action-btn w-100">
                                            <i class="bi bi-people"></i> Manage Users
                                        </a>
                                    </div>
                                    <div class="col-md-4">
                                        <a href="/capstoneProject/pages/admin/manage_strand.php" class="btn btn-info quick-action-btn w-100">
                                            <i class="bi bi-book"></i> Manage Strands
                                        </a>
                                    </div>
                                    <div class="col-md-4">
                                        <a href="/capstoneProject/pages/admin/login_logs.php" class="btn btn-success quick-action-btn w-100">
                                            <i class="bi bi-shield-lock"></i> View Logs
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Strand Distribution -->
                <div class="row g-4 mb-4">
                    <div class="col-md-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="bi bi-bar-chart text-primary"></i> Strand Distribution</h5>
                                <a href="/capstoneProject/pages/admin/manage_strand.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php foreach ($strand_distribution as $strand): 
                                    $percentage = $stats['total_students'] > 0 
                                        ? round(($strand['student_count'] / $stats['total_students']) * 100, 1) 
                                        : 0;
                                ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="fw-bold"><?php echo htmlspecialchars($strand['strand_name']); ?></span>
                                        <span class="text-muted"><?php echo $strand['student_count']; ?> students (<?php echo $percentage; ?>%)</span>
                                    </div>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $percentage; ?>%;" 
                                            aria-valuenow="<?php echo $percentage; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                
                                <?php if (empty($strand_distribution)): ?>
                                <p class="text-muted text-center mb-0">No strand data available</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dashboard Cards (Legacy Navigation) -->
                    <div class="row g-4">
                    </div>
            </main>
        </div>

        <?php include '../../includes/footer.php'; ?>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            // Attendance Trend Chart
            const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
            const attendanceData = <?php echo json_encode($attendance_trend); ?>;
            
            const attendanceLabels = attendanceData.map(a => {
                const date = new Date(a.record_date);
                return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            });
            
            const presentData = attendanceData.map(a => parseInt(a.present) || 0);
            const lateData = attendanceData.map(a => parseInt(a.late) || 0);
            const absentData = attendanceData.map(a => parseInt(a.absent) || 0);
            
            new Chart(attendanceCtx, {
                type: 'line',
                data: {
                    labels: attendanceLabels,
                    datasets: [
                        {
                            label: 'Present',
                            data: presentData,
                            backgroundColor: 'rgba(40, 167, 69, 0.2)',
                            borderColor: 'rgba(40, 167, 69, 1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Late',
                            data: lateData,
                            backgroundColor: 'rgba(255, 193, 7, 0.2)',
                            borderColor: 'rgba(255, 193, 7, 1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Absent',
                            data: absentData,
                            backgroundColor: 'rgba(220, 53, 69, 0.2)',
                            borderColor: 'rgba(220, 53, 69, 1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            },
                            title: {
                                display: true,
                                text: 'Number of Students'
                            }
                        }
                    }
                }
            });

            // User Distribution Chart
            const userCtx = document.getElementById('userChart').getContext('2d');
            new Chart(userCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Students', 'Advisers', 'Supervisors'],
                    datasets: [{
                        data: [
                            <?php echo $stats['total_students']; ?>,
                            <?php echo $stats['total_advisers']; ?>,
                            <?php echo $stats['total_supervisors']; ?>
                        ],
                        backgroundColor: [
                            'rgba(102, 126, 234, 0.8)',
                            'rgba(40, 167, 69, 0.8)',
                            'rgba(23, 162, 184, 0.8)'
                        ],
                        borderColor: [
                            'rgba(102, 126, 234, 1)',
                            'rgba(40, 167, 69, 1)',
                            'rgba(23, 162, 184, 1)'
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    cutout: '60%'
                }
            });
        </script>
    </body>
    </html>
