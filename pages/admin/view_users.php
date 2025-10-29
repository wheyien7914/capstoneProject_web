<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
$conn = getDBConnection();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdmin();

// Handle filter/search
$strand_filter = isset($_GET['strand_id']) ? intval($_GET['strand_id']) : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : ''; // No default role anymore
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// If viewing a student's performance, show only the chart and records
if (isset($_GET['view'])):
    $student_id = intval($_GET['view']);
    $student = $conn->query("SELECT * FROM users WHERE student_id = $student_id")->fetch_assoc();
    $records = $conn->query("SELECT * FROM student_performance_records WHERE student_id = $student_id ORDER BY record_date ASC");

    // Prepare chart data (attendance count per status)
    $labels = [];
    $scores = [];
    $attendance = ['Present' => 0, 'Absent' => 0, 'Late' => 0];
    while ($rec = $records->fetch_assoc()) {
        $labels[] = $rec['record_date'];
        $scores[] = strlen($rec['performance_notes']) ? 1 : 0;
        $attendance[$rec['attendance_status']]++;
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Student Performance | School Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="d-flex flex-column min-vh-100">
    <?php include_once '../../includes/header.php'; ?>
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="main-content" id="mainContent">
                <!-- FIXED link -->
                <a href="view_users.php" class="btn btn-secondary mb-3"><i class="bi bi-arrow-left"></i> Back to User List</a>
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Immersion Performance: <?= htmlspecialchars($student['lastname']) ?>, <?= htmlspecialchars($student['firstname']) ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <canvas id="attendanceChart" height="120"></canvas>
                            </div>
                            <div class="col-md-6">
                                <canvas id="performanceChart" height="120"></canvas>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Time In</th>
                                        <th>Time Out</th>
                                        <th>Activity</th>
                                        <th>Attendance</th>
                                        <th>Performance Notes</th>
                                        <th>Supervisor Feedback</th>
                                        <th>Portfolio</th>
                                        <th>Accomplishment Photo</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php
                                $records = $conn->query("SELECT * FROM student_performance_records WHERE student_id = $student_id ORDER BY record_date ASC");
                                if ($records->num_rows > 0):
                                    while ($rec = $records->fetch_assoc()):
                                ?>
                                    <tr>
                                        <td><?= htmlspecialchars($rec['record_date']) ?></td>
                                        <td><?= htmlspecialchars($rec['time_in']) ?></td>
                                        <td><?= htmlspecialchars($rec['time_out']) ?></td>
                                        <td><?= htmlspecialchars($rec['activity']) ?></td>
                                        <td><?= htmlspecialchars($rec['attendance_status']) ?></td>
                                        <td><?= htmlspecialchars($rec['performance_notes']) ?></td>
                                        <td><?= htmlspecialchars($rec['supervisor_feedback']) ?></td>
                                        <td>
                                            <?php if ($rec['portfolio_file']): ?>
                                                <a href="<?= htmlspecialchars($rec['portfolio_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Download</a>
                                            <?php else: ?>
                                                <span class="text-muted">None</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($rec['accomplishment_photo']): ?>
                                                <a href="<?= htmlspecialchars($rec['accomplishment_photo']) ?>" target="_blank" class="btn btn-sm btn-outline-success">View</a>
                                            <?php else: ?>
                                                <span class="text-muted">None</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($rec['remarks']) ?></td>
                                    </tr>
                                <?php
                                    endwhile;
                                else:
                                ?>
                                    <tr>
                                        <td colspan="10" class="text-center text-muted">No immersion records found.</td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <script>
                new Chart(document.getElementById('attendanceChart').getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Present', 'Absent', 'Late'],
                        datasets: [{
                            data: [<?= $attendance['Present'] ?>, <?= $attendance['Absent'] ?>, <?= $attendance['Late'] ?>],
                            backgroundColor: ['#198754', '#dc3545', '#ffc107']
                        }]
                    },
                    options: {
                        plugins: { legend: { position: 'bottom' } }
                    }
                });
                new Chart(document.getElementById('performanceChart').getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: <?= json_encode($labels) ?>,
                        datasets: [{
                            label: 'Performance Recorded',
                            data: <?= json_encode($scores) ?>,
                            backgroundColor: '#0d6efd'
                        }]
                    },
                    options: {
                        scales: { y: { beginAtZero: true, max: 1 } },
                        plugins: { legend: { display: false } }
                    }
                });
                </script>
            </main>
        </div>
    </div>
    <?php include '../../includes/footer.php'; ?>
    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
// End performance view
exit;
endif;

// Fetch strands for filter dropdown (again, for student list)
$strands = $conn->query("SELECT id, strand_name FROM strands");

// Fetch users for the list based on role filter
$sql = "SELECT u.*, s.strand_name, adv.firstname AS adviser_fname, adv.lastname AS adviser_lname
        FROM users u
        LEFT JOIN strands s ON u.strand_id = s.id
        LEFT JOIN users adv ON adv.strand_id = u.strand_id AND adv.user_role = 'adviser'
        WHERE 1=1"; // Always true

$params = [];
$types = '';

if ($role_filter) {
    $sql .= " AND u.user_role = ?";
    $params[] = $role_filter;
    $types .= 's';
}
if ($strand_filter) {
    $sql .= " AND u.strand_id = ?";
    $params[] = $strand_filter;
    $types .= 'i';
}
if ($search) {
    $sql .= " AND (u.firstname LIKE ? OR u.lastname LIKE ? OR u.student_id LIKE ? OR u.id LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ssss';
}
$sql .= " ORDER BY s.strand_name, u.lastname, u.firstname";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>View Users | School Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/manage_users.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="d-flex flex-column min-vh-100">
    <?php include_once '../../includes/header.php'; ?>
    <div class="container-fluid flex-grow-1">
        <div class="row">
            <?php include __DIR__ . '/../../includes/navbar.php'; ?>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
                    <h1 class="h2 mb-0">User List</h1>
                </div>
                <div class="row mb-4">
                    <form class="d-flex flex-wrap align-items-end" method="get" style="gap: 1rem;">
                        <div>
                            <label class="form-label">User Role</label>
                            <select name="role" class="form-select" onchange="this.form.submit()">
                                <option value="" <?= $role_filter == '' ? 'selected' : '' ?>>All Roles</option>
                                <option value="student" <?= $role_filter == 'student' ? 'selected' : '' ?>>Students</option>
                                <option value="adviser" <?= $role_filter == 'adviser' ? 'selected' : '' ?>>Advisers</option>
                                <option value="supervisor" <?= $role_filter == 'supervisor' ? 'selected' : '' ?>>Supervisors</option>
                                <option value="admin" <?= $role_filter == 'admin' ? 'selected' : '' ?>>Admins</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Strand</label>
                            <select name="strand_id" class="form-select" onchange="this.form.submit()">
                                <option value="">All Strands</option>
                                <?php
                                $strands->data_seek(0);
                                while ($strand = $strands->fetch_assoc()): ?>
                                    <option value="<?= $strand['id'] ?>" <?= $strand_filter == $strand['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($strand['strand_name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="flex-grow-1">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" class="form-control" placeholder="Search by name or ID..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div>
                            <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
                            <!-- FIXED reset link -->
                            <a href="view_users.php" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="usersTable">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Strand</th>
                                <th>Adviser</th>
                                <th>Email</th>
                                <th>Contact</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($users->num_rows > 0): ?>
                            <?php while ($user = $users->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($user['student_id'] ?? $user['id']) ?></td>
                                    <td><?= htmlspecialchars($user['lastname']) ?>, <?= htmlspecialchars($user['firstname']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $user['user_role'] === 'admin' ? 'danger' : 
                                            ($user['user_role'] === 'adviser' ? 'primary' : 
                                            ($user['user_role'] === 'supervisor' ? 'warning' : 'secondary')) 
                                        ?>">
                                            <?= ucfirst($user['user_role']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($user['strand_name'] ?? '-') ?></td>
                                    <td>
                                        <?= $user['adviser_fname'] ? htmlspecialchars($user['adviser_lname'] . ', ' . $user['adviser_fname']) : '<span class="text-muted">None</span>' ?>
                                    </td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td><?= htmlspecialchars($user['contact_number']) ?></td>
                                    <td>
                                        <?php if ($user['user_role'] === 'student'): ?>
                                            <a href="?view=<?= $user['student_id'] ?>" class="btn btn-sm btn-info"><i class="bi bi-bar-chart"></i> View Performance</a>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">No users found.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
    <?php include '../../includes/footer.php'; ?>
    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
