<?php
// /pages/admin/login_logs.php

require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verify admin access
requireAdmin();

$conn = getDBConnection();

// Handle search
$search = isset($_GET['search']) ? trim($_GET['search']) : "";

// Base SQL
$sql = "SELECT login_logs.id, users.username, users.user_role, 
               login_logs.login_time, login_logs.status, login_logs.ip_address
        FROM login_logs
        INNER JOIN users ON login_logs.user_id = users.id";

if (!empty($search)) {
    $sql .= " WHERE users.username LIKE ? OR login_logs.status LIKE ?";
    $stmt = $conn->prepare($sql . " ORDER BY login_logs.login_time DESC");
    $param = "%" . $search . "%";
    $stmt->bind_param("ss", $param, $param);
} else {
    $stmt = $conn->prepare($sql . " ORDER BY login_logs.login_time DESC");
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Logs | Admin Panel</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
     <style>
        .status-success { color: green; font-weight: bold; }
        .status-failed { color: red; font-weight: bold; }
        .table-container {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
        }
    </style>
</head>
<body>
        <?php include __DIR__ . '/../../includes/header.php'; ?>
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content" id="mainContent">

    <div class="content-wrapper">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center 
                    pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Login Logs</h1>
        </div>

        <!-- Search Box -->
        <form method="GET" class="mb-3 d-flex">
            <input type="text" name="search" class="form-control me-2"
                   placeholder="Search by username or status..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Search
                    </button>
                </form>

                <!-- Logs Table -->
                <div class="table-container shadow-sm">
                    <table class="table table-striped table-bordered align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Login Time</th>
                                <th>Status</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                                        <td><?php echo ucfirst($row['user_role']); ?></td>
                                        <td><?php echo $row['login_time']; ?></td>
                                        <td class="status-<?php echo $row['status']; ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </td>
                                        <td><?php echo $row['ip_address']; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No login logs found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
    </div>

    <?php include '../../includes/footer.php'; ?>

    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
