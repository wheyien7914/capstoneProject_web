<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
$conn = getDBConnection();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdviser();

$adviser_id = $_SESSION['user_id'];
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

// Get student information
$student_sql = "SELECT u.*, s.strand_name, c.company_name, c.company_address,
                p.start_date, p.end_date, p.status as placement_status
                FROM users u
                LEFT JOIN strands s ON u.strand_id = s.id
                LEFT JOIN immersion_placements p ON u.id = p.student_id
                LEFT JOIN users sup ON p.supervisor_id = sup.id
                LEFT JOIN companies c ON sup.id = c.supervisor_id
                WHERE u.id = ? AND u.user_role = 'student' AND p.adviser_id = ?";
$stmt = $conn->prepare($student_sql);
$stmt->bind_param('ii', $student_id, $adviser_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    header('Location: performance_evaluation.php');
    exit();
}

// Get active tab
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'daily_performance';
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?> - Performance</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
            padding: 0;
            margin: 0;
            display: flex;
            height: 100vh;
            overflow: hidden;
        }
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            z-index: 1000;
        }
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        .sidebar-header h5 {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .sidebar-nav {
            flex: 1;
            padding: 1.5rem 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .sidebar-nav .nav-link {
            color: white;
            background-color: rgba(255,255,255,0.1);
            border: none;
            font-weight: 500;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
        }
        .sidebar-nav .nav-link:hover {
            background-color: rgba(255,255,255,0.2);
            transform: translateX(5px);
        }
        .sidebar-nav .nav-link.active {
            background-color: white;
            color: #764ba2;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .sidebar-nav .nav-link i {
            font-size: 1.2rem;
        }
        .sidebar-actions {
            padding: 1rem;
            border-top: 1px solid rgba(255,255,255,0.2);
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .sidebar-actions .btn {
            width: 100%;
            font-weight: 500;
            padding: 0.65rem;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .main-container {
            margin-left: 280px;
            flex: 1;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
        }
        .performance-content {
            flex: 1;
            background: white;
            overflow: hidden;
        }
        .performance-content iframe {
            width: 100%;
            height: 100%;
            border: none;
            display: block;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                height: auto;
            }
            .main-container {
                margin-left: 0;
                height: auto;
            }
            .performance-content iframe {
                height: calc(100vh - 350px);
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h5>
                <i class="bi bi-person-circle" style="font-size: 1.5rem;"></i>
                <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?>
            </h5>
        </div>
        <div class="sidebar-nav">
            <a class="nav-link <?= $active_tab === 'daily_performance' ? 'active' : '' ?>" 
               href="?student_id=<?= $student_id ?>&tab=daily_performance">
                <i class="bi bi-calendar-day"></i>
                <span>Daily Performance</span>
            </a>
            <a class="nav-link <?= $active_tab === 'task_tracking' ? 'active' : '' ?>" 
               href="?student_id=<?= $student_id ?>&tab=task_tracking">
                <i class="bi bi-list-check"></i>
                <span>Task Tracking</span>
            </a>
            <a class="nav-link <?= $active_tab === 'immersion_portfolio' ? 'active' : '' ?>" 
               href="?student_id=<?= $student_id ?>&tab=immersion_portfolio">
                <i class="bi bi-folder-fill"></i>
                <span>Immersion Portfolio</span>
            </a>
        </div>
        <div class="sidebar-actions">
            <a href="performance_evaluation.php" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
        </div>
    </div>
    <!-- Main Content Area -->
    <div class="main-container">
        <div class="performance-content">
            <?php if ($active_tab === 'daily_performance'): ?>
                <iframe src="daily_performance.php?student_id=<?= $student_id ?>" 
                        title="Daily Performance"></iframe>
            <?php elseif ($active_tab === 'task_tracking'): ?>
                <iframe src="student_task_tracking.php?student_id=<?= $student_id ?>" 
                        title="Task Tracking"></iframe>
            <?php elseif ($active_tab === 'immersion_portfolio'): ?>
                <iframe src="immersion_portfolio.php?student_id=<?= $student_id ?>" 
                        title="Immersion Portfolio"></iframe>
            <?php endif; ?>
        </div>
    </div>
    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
