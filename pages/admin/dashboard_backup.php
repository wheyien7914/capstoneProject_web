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
        
        // Recent attendance entries (last 7 days)
        $result = $conn->query("SELECT COUNT(*) as total FROM student_attendance 
                            WHERE record_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
        $stats['recent_entries'] = $result->fetch_assoc()['total'];
        
        // Total immersion placements (all time)
        $result = $conn->query("SELECT COUNT(*) as total FROM immersion_placements");
        $stats['total_placements'] = $result->fetch_assoc()['total'];
        
        // Today's attendance
        $result = $conn->query("SELECT COUNT(*) as total FROM student_attendance WHERE record_date = CURDATE()");
        $stats['today_attendance'] = $result->fetch_assoc()['total'];
        
    } catch (Exception $e) {
        // If there's an error, set default values
        $stats = [
            'total_students' => 0,
            'total_advisers' => 0,
            'total_supervisors' => 0,
            'active_students' => 0,
            'total_strands' => 0,
            'recent_entries' => 0,
            'total_placements' => 0,
            'today_attendance' => 0
        ];
    }

    // Close the connection
    $conn->close();
    ?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Dashboard | School Portal</title>
        <<link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
        <style>
            .stat-card {
                transition: transform 0.2s;
            }
            .stat-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            }
            .dashboard-icon {
                font-size: 2.5rem;
                opacity: 0.8;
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Admin Dashboard</h1>
                        <div class="btn-toolbar mb-2 mb-md-0">
                            <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle">
                                <i class="bi bi-calendar"></i> <?php echo date('F Y'); ?>
                            </button>
                            </button>
                        </div>
                    </div>

                    <!-- Quick Stats Section -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card bg-light border-0">
                                <div class="card-body py-4">
                                    <h5 class="card-title mb-4">Quick Stats</h5>
                                    <div class="row">
                                        <div class="col-md-2 col-6 mb-3">
                                            <div class="card stat-card bg-white border-0 text-center h-100">
                                                <div class="card-body">
                                                    <i class="bi bi-people-fill dashboard-icon text-primary"></i>
                                                    <h3 class="mt-2"><?php echo $stats['total_students']; ?></h3>
                                                    <p class="text-muted mb-0">Total Students</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-2 col-6 mb-3">
                                            <div class="card stat-card bg-white border-0 text-center h-100">
                                                <div class="card-body">
                                                    <i class="bi bi-person-badge dashboard-icon text-success"></i>
                                                    <h3 class="mt-2"><?php echo $stats['total_advisers']; ?></h3>
                                                    <p class="text-muted mb-0">Advisers</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-2 col-6 mb-3">
                                            <div class="card stat-card bg-white border-0 text-center h-100">
                                                <div class="card-body">
                                                    <i class="bi bi-person-check dashboard-icon text-info"></i>
                                                    <h3 class="mt-2"><?php echo $stats['total_supervisors']; ?></h3>
                                                    <p class="text-muted mb-0">Supervisors</p>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-2 col-6 mb-3">
                                            <div class="card stat-card bg-white border-0 text-center h-100">
                                                <div class="card-body">
                                                    <i class="bi bi-activity dashboard-icon text-warning"></i>
                                                    <h3 class="mt-2"><?php echo $stats['active_students']; ?></h3>
                                                    <p class="text-muted mb-0">Active Immersions</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-2 col-6 mb-3">
                                            <div class="card stat-card bg-white border-0 text-center h-100">
                                                <div class="card-body">
                                                    <i class="bi bi-journals dashboard-icon text-danger"></i>
                                                    <h3 class="mt-2"><?php echo $stats['total_strands']; ?></h3>
                                                    <p class="text-muted mb-0">Strands</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-2 col-6 mb-3">
                                            <div class="card stat-card bg-white border-0 text-center h-100">
                                                <div class="card-body">
                                                    <i class="bi bi-clock-history dashboard-icon text-secondary"></i>
                                                    <h3 class="mt-2"><?php echo $stats['recent_entries']; ?></h3>
                                                    <p class="text-muted mb-0">Recent Attendance</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Additional Stats Row -->
                                    <div class="row mt-3">
                                        <div class="col-md-3 col-6 mb-3">
                                            <div class="card stat-card bg-white border-0 text-center h-100">
                                                <div class="card-body">
                                                    <i class="bi bi-building dashboard-icon text-primary"></i>
                                                    <h3 class="mt-2"><?php echo $stats['total_placements']; ?></h3>
                                                    <p class="text-muted mb-0">Total Placements</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-6 mb-3">
                                            <div class="card stat-card bg-white border-0 text-center h-100">
                                                <div class="card-body">
                                                    <i class="bi bi-calendar-check dashboard-icon text-success"></i>
                                                    <h3 class="mt-2"><?php echo $stats['today_attendance']; ?></h3>
                                                    <p class="text-muted mb-0">Today's Attendance</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-6 mb-3">
                                            <div class="card stat-card bg-white border-0 text-center h-100">
                                                <div class="card-body">
                                                    <i class="bi bi-percent dashboard-icon text-info"></i>
                                                    <?php 
                                                    $attendance_rate = $stats['total_students'] > 0 ? round(($stats['today_attendance'] / $stats['total_students']) * 100, 1) : 0;
                                                    ?>
                                                    <h3 class="mt-2"><?php echo $attendance_rate; ?>%</h3>
                                                    <p class="text-muted mb-0">Today's Rate</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-6 mb-3">
                                            <div class="card stat-card bg-white border-0 text-center h-100">
                                                <div class="card-body">
                                                    <i class="bi bi-graph-up dashboard-icon text-warning"></i>
                                                    <?php 
                                                    $placement_rate = $stats['total_students'] > 0 ? round(($stats['active_students'] / $stats['total_students']) * 100, 1) : 0;
                                                    ?>
                                                    <h3 class="mt-2"><?php echo $placement_rate; ?>%</h3>
                                                    <p class="text-muted mb-0">Placement Rate</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dashboard Cards -->
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="card card-hover h-100">
                                <div class="card-body text-center">
                                    <i class="bi bi-people-fill display-4 text-primary mb-3"></i>
                                    <h5 class="card-title">Manage Users</h5>
                                    <p class="card-text">Create and manage all system users</p>
                                    <a href="/capstoneProject/pages/admin/manage_users.php" class="btn btn-primary stretched-link">Go to Users</a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card card-hover h-100">
                                <div class="card-body text-center">
                                    <i class="bi bi-book display-4 text-info mb-3"></i>
                                    <h5 class="card-title">Immersion Strands</h5>
                                    <p class="card-text">Create and Manage Immersion strands</p>
                                    <a href="/capstoneProject/pages/admin/manage_strand.php" class="btn btn-info stretched-link">Manage Immersion</a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card card-hover h-100">
                                <div class="card-body text-center">
                                    <i class="bi bi-shield-lock display-4 text-success mb-3"></i>
                                    <h5 class="card-title">Logs</h5>
                                    <p class="card-text">Show Login Logs</p>
                                    <a href="/capstoneProject/pages/admin/login_logs.php" class="btn btn-success stretched-link">View Reports</a>
                                </div>
                            </div>
                        </div>

                        <!-- Additional Cards -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Strand Distribution</h5>
                                    <a href="/capstoneProject/pages/admin/manage_strand.php" class="text-white"><i class="bi bi-arrow-right"></i></a>
                                </div>
                                <div class="card-body">
                                    <?php
                                    // Get student count per strand
                                    $conn = getDBConnection();
                                    try {
                                        $result = $conn->query("
                                            SELECT s.strand_name, COUNT(u.id) as student_count 
                                            FROM strands s 
                                            LEFT JOIN users u ON s.id = u.strand_id AND u.user_role = 'student' 
                                            GROUP BY s.id
                                            ORDER BY student_count DESC
                                        ");
                                        
                                        if ($result && $result->num_rows > 0) {
                                            while($strand = $result->fetch_assoc()) {
                                                $percentage = $stats['total_students'] > 0 
                                                    ? round(($strand['student_count'] / $stats['total_students']) * 100, 1) 
                                                    : 0;
                                                echo '
                                                <div class="mb-3">
                                                    <div class="d-flex justify-content-between">
                                                        <span>' . htmlspecialchars($strand['strand_name']) . '</span>
                                                        <span>' . $strand['student_count'] . ' students (' . $percentage . '%)</span>
                                                    </div>
                                                    <div class="progress" style="height: 8px;">
                                                        <div class="progress-bar" role="progressbar" style="width: ' . $percentage . '%;" 
                                                            aria-valuenow="' . $percentage . '" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                </div>';
                                            }
                                        } else {
                                            echo '<p class="text-muted">No strand data available</p>';
                                        }
                                    } catch (Exception $e) {
                                        echo '<p class="text-muted">Error loading strand data</p>';
                                    }
                                    $conn->close();
                                    ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card">
                               <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Recent Activity</h5>
                                    <a href="/capstoneProject/pages/admin/reports.php" class="text-white"><i class="bi bi-arrow-right"></i></a>
                                </div> 
                                <div class="card-body">
                                    <?php
                                    // Get recent logbook entries
                                    $conn = getDBConnection();
                                    try {
                                        $result = $conn->query("
                                            SELECT spr.record_date, u.firstname, u.lastname, spr.activity 
                                            FROM student_performance_records spr 
                                            JOIN users u ON spr.student_id = u.student_id 
                                            ORDER BY spr.record_date DESC, spr.recorded_at DESC 
                                            LIMIT 5
                                        ");
                                        
                                        if ($result && $result->num_rows > 0) {
                                            echo '<ul class="list-group list-group-flush">';
                                            while($activity = $result->fetch_assoc()) {
                                                $timeElapsed = time() - strtotime($activity['record_date']);
                                                $daysAgo = floor($timeElapsed / (60 * 60 * 24));
                                                
                                                if ($daysAgo == 0) {
                                                    $timeText = "Today";
                                                } else if ($daysAgo == 1) {
                                                    $timeText = "Yesterday";
                                                } else {
                                                    $timeText = $daysAgo . " days ago";
                                                }
                                                
                                                echo '
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <strong>' . htmlspecialchars($activity['firstname'] . ' ' . $activity['lastname']) . '</strong>
                                                        <br><small class="text-muted">' . htmlspecialchars($activity['activity']) . '</small>
                                                    </div>
                                                    <span class="badge bg-primary rounded-pill">' . $timeText . '</span>
                                                </li>';
                                            }
                                            echo '</ul>';
                                        } else {
                                            echo '<p class="text-muted">No recent activity</p>';
                                        }
                                    } catch (Exception $e) {
                                        echo '<p class="text-muted">Error loading recent activity</p>';
                                    }
                                    $conn->close();
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
            </main>
        </div>

        <?php include '../../includes/footer.php'; ?>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
        // Hover-reveal sidebar logic
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        let sidebarTimeout;
        // Show sidebar when mouse is at left edge
        document.body.addEventListener('mousemove', function(e) {
            if (e.clientX <= 10) {
                sidebar.classList.add('open');
                mainContent.classList.add('open');
            }
        });
        // Hide sidebar when mouse leaves sidebar
        sidebar.addEventListener('mouseleave', function() {
            sidebarTimeout = setTimeout(() => {
                sidebar.classList.remove('open');
                mainContent.classList.remove('open');
            }, 200);
        });
        sidebar.addEventListener('mouseenter', function() {
            if (sidebarTimeout) clearTimeout(sidebarTimeout);
        });
        </script>
        <script>
        // Sidebar toggle logic
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const mainContent = document.getElementById('mainContent');
        function openSidebar() {
            sidebar.classList.add('show');
            mainContent.classList.add('sidebar-open');
        }
        function closeSidebar() {
            sidebar.classList.remove('show');
            mainContent.classList.remove('sidebar-open');
        }
        sidebarToggle.addEventListener('click', function() {
            if (sidebar.classList.contains('show')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
        // Optional: close sidebar when clicking outside (desktop and mobile)
        document.addEventListener('click', function(e) {
            if (
                sidebar.classList.contains('show') &&
                !sidebar.contains(e.target) &&
                !sidebarToggle.contains(e.target)
            ) {
                closeSidebar();
            }
        });
        </script>
    </body>
    </html>