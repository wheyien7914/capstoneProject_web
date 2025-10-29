<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<?php if (isset($_SESSION['user_role'])): ?>
    <?php $role = $_SESSION['user_role']; ?>
    
    
    <!-- Fixed Sidebar -->
    <nav class="sidebar" id="sidebar">
            <!-- Sidebar Header -->
            <div class="sidebar-header">
                <img src="/capstoneProject/assets/images/school_logos.png" alt="School Logo">
                <h5>School Portal</h5>
                <div class="user-role"><?= ucfirst($role) ?></div>
            </div>
            
            <!-- Navigation Menu -->
            <ul class="nav flex-column">
                <?php if ($role === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/admin/dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'manage_users.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/admin/manage_users.php">
                                <i class="bi bi-people me-2"></i>Manage Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'manage_strand.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/admin/manage_strand.php">
                                <i class="bi bi-book me-2"></i>Manage Strands
                            </a>
                        </li>


                        <!-- ✅ NEW LOGIN LOGS NAV ITEM -->
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'login_logs.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/admin/login_logs.php">
                                <i class="bi bi-shield-lock me-2"></i>Login Logs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/admin/profile.php">
                                <i class="bi bi-person-circle me-2"></i>Profile
                            </a>
                        </li>

                    <?php elseif ($role === 'adviser'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/adviser/dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'immersion_management.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/adviser/immersion_management.php">
                                <i class="bi bi-briefcase me-2"></i>Immersion Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'task_management.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/adviser/task_management.php">
                                <i class="bi bi-list-task me-2"></i>Task Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'view_students.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/adviser/view_students.php">
                                <i class="bi bi-people me-2"></i>Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'attendance_monitoring.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/adviser/attendance_monitoring.php">
                                <i class="bi bi-calendar-check me-2"></i>Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'performance_evaluation.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/adviser/performance_evaluation.php">
                                <i class="bi bi-clipboard-check me-2"></i>Monitor Performance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'company_management.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/adviser/company_management.php">
                                <i class="bi bi-buildings me-2"></i>Company Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/adviser/reports.php">
                                <i class="bi bi-graph-up me-2"></i>Reports
                            </a>
                        </li>
                                                <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/adviser/profile.php">
                                <i class="bi bi-person-circle me-2"></i>Profile
                            </a>
                        </li>

                    <?php elseif ($role === 'student'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/student/dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'task_tracking.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/student/task_tracking.php">
                                <i class="bi bi-list-check me-2"></i>Task Tracking
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'weekly_diary.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/student/weekly_diary.php">
                                <i class="bi bi-journal-text me-2"></i>Weekly Diary
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'attendance_history.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/student/attendance_history.php">
                                <i class="bi bi-calendar-check me-2"></i>Attendance History
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'portfolio_form.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/student/portfolio_form.php">
                                <i class="bi bi-pencil-square me-2"></i>Edit Portfolio
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'portfolio_view.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/student/portfolio_view.php">
                                <i class="bi bi-eye me-2"></i>View Portfolio
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/student/profile.php">
                                <i class="bi bi-person-circle me-2"></i>Profile
                            </a>
                        </li>

                    <?php elseif ($role === 'supervisor'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/supervisor/dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'attendance_verification.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/supervisor/attendance_verification.php">
                                <i class="bi bi-calendar-check me-2"></i>Attendance Verification
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'task_tracking.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/supervisor/task_tracking.php">
                                <i class="bi bi-clipboard-check me-2"></i>Task Tracking
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'performance_evaluation.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/supervisor/performance_evaluation.php">
                                <i class="bi bi-star me-2"></i>Performance Evaluation
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/supervisor/profile.php">
                                <i class="bi bi-person-circle me-2"></i>Profile
                            </a>
                        </li>
                    <?php endif; ?>

                    <li class="nav-item mt-3">
                        <a class="nav-link text-danger" href="/capstoneProject/auth/logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </a>
                    </li>
                </ul>
        </nav>

    <?php else: ?>
        <!-- Default navigation for unauthenticated users -->
        <nav class="navbar navbar-expand-lg navbar-light bg-light">
            <div class="container">
                <a class="navbar-brand" href="/capstoneProject/index.php">School Portal</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="/capstoneProject/index.php">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/capstoneProject/auth/login.php">Login</a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    <?php endif; ?>

    <script>
    // Hover-reveal sidebar logic for all pages
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        let sidebarTimeout;
        if (sidebar && mainContent) {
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
        }
    });
    </script>
