<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Portal Navigation</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/admin.css">
</head>
<body>
    <?php if (isset($_SESSION['user_role'])): ?>
        <?php $role = $_SESSION['user_role']; ?>
        
        <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
            <div class="position-sticky pt-3">
                <div class="text-center mb-4">
                    <img src="/capstoneProject/assets/images/school_logo.png" alt="School Logo" width="80" class="rounded-circle">
                    <h5 class="text-white mt-2">School Portal</h5>
                </div>
                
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
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'manage_users.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/admin/phpinfo.php">
                                <i class="bi bi-people me-2"></i>info
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'manage_strand.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/admin/manage_strand.php">
                                <i class="bi bi-book me-2"></i>Manage Strands
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'view_students.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/admin/view_students.php">
                                <i class="bi bi-person-lines-fill me-2"></i>View Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/admin/reports.php">
                                <i class="bi bi-graph-up me-2"></i>Reports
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
                                <i class="bi bi-speedometer2 me-2"></i>Adviser Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'students.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/adviser/students.php">
                                <i class="bi bi-people-fill me-2"></i>My Students
                            </a>
                        </li>

                    <?php elseif ($role === 'student'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/student/dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i>Student Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'logbook.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/student/logbook.php">
                                <i class="bi bi-journal-text me-2"></i>My Logbook
                            </a>
                        </li>

                    <?php elseif ($role === 'supervisor'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/supervisor/dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i>Supervisor Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'interns.php' ? 'active' : '' ?>" 
                               href="/capstoneProject/pages/supervisor/interns.php">
                                <i class="bi bi-people-fill me-2"></i>View Interns
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- Common Logout for all roles -->
                    <li class="nav-item mt-3">
                        <a class="nav-link text-danger" href="/capstoneProject/auth/logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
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

    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>