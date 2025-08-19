<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
$conn = getDBConnection();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdmin();

// Fetch strands for dropdown
$strand_result = $conn->query("SELECT id, strand_name FROM strands");

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user'])) {
        // ... [keep all your existing form processing code] ...
    }
}

// Fetch users (excluding students if needed)
$users = $conn->query("SELECT u.*, s.strand_name 
                       FROM users u 
                       LEFT JOIN strands s ON u.strand_id = s.id 
                       WHERE user_role != 'student' 
                       ORDER BY user_role, lastname");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Manage Users | School Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/admin.css">
</head>
<body class="d-flex flex-column min-vh-100">
    <?php include_once '../../includes/header.php'; ?>
    
    <div class="container-fluid flex-grow-1">
        <div class="row">
            <!-- Sidebar Navigation -->
            <?php include __DIR__ . '/../../includes/navbar.php'; ?>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Manage Users</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button class="btn btn-sm btn-outline-secondary">Export</button>
                        </div>
                    </div>
                </div>

                <?php if (!empty($alertMessage)): ?>
                <div class="alert alert-<?= $alertType ?> alert-dismissible fade show" role="alert">
                    <?= $alertMessage ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <!-- Add User Card -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <i class="bi bi-person-plus me-2"></i>Add New User
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">User Type</label>
                                        <select class="form-select" name="user_role" id="user_role" required onchange="toggleStrandField()">
                                            <option value="" disabled selected>Select user type</option>    
                                            <option value="admin">Admin</option>
                                            <option value="adviser">Adviser</option>
                                            <option value="supervisor">Supervisor</option>
                                            <option value="student">Student</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 d-none" id="student_id_field">
                                        <label class="form-label">Student ID</label>
                                        <input type="number" class="form-control" name="student_id">
                                    </div>
                                    <div class="mb-3 d-none" id="strand_field">
                                        <label class="form-label">Strand</label>
                                        <select class="form-select" name="strand_id">
                                            <option value="">-- Select Strand --</option>
                                            <?php while ($strand = $strand_result->fetch_assoc()): ?>
                                                <option value="<?= $strand['id'] ?>"><?= htmlspecialchars($strand['strand_name']) ?></option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">First Name</label>
                                        <input type="text" class="form-control" name="firstname" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" class="form-control" name="middlename" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" class="form-control" name="lastname" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Date of Birth</label>
                                        <div class="input-group mb-3">
                                            <input type="date" class="form-control" name="birth" id="birthDate" required>
                                            <input type="number" class="form-control" name="age" id="ageField" required min="10" max="100" readonly placeholder="Age">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Address</label>
                                        <input type="text" class="form-control" name="default_address" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Contact</label>
                                        <input type="text" class="form-control" name="contact" required>
                                    </div>
                                    <div class="card bg-light p-3 mb-3">
                                        <div class="mb-3">
                                            <label class="form-label">Username</label>
                                            <input type="text" class="form-control" name="username" readonly required autocomplete="off">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Default Password</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" name="password" id="generated_password" readonly autocomplete="off">
                                                <button type="button" class="btn btn-outline-secondary" onclick="copyPassword()">
                                                    <i class="bi bi-clipboard"></i> Copy
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" name="add_user" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i>Add User
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Bulk Upload Card -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <i class="bi bi-upload me-2"></i>Bulk Student Upload
                    </div>
                    <div class="card-body">
                        <p>Upload multiple student accounts using an Excel template</p>
                        <a href="/capstoneProject/pages/admin/bulk_upload_students.php" class="btn btn-light">
                            <i class="bi bi-file-earmark-excel me-2"></i>Upload Students
                        </a>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <i class="bi bi-people-fill me-2"></i>Existing Users
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Strand</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($user = $users->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($user['lastname']) ?>, <?= htmlspecialchars($user['firstname']) ?></td>
                                        <td><?= htmlspecialchars($user['username']) ?></td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                        <td><span class="badge bg-<?= 
                                            $user['user_role'] === 'admin' ? 'danger' : 
                                            ($user['user_role'] === 'adviser' ? 'primary' : 'warning') 
                                        ?>"><?= ucfirst($user['user_role']) ?></span></td>
                                        <td><?= htmlspecialchars($user['strand_name'] ?? '-') ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button class="btn btn-outline-primary" title="Edit">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <button class="btn btn-outline-danger" title="Deactivate">
                                                    <i class="bi bi-person-x"></i>
                                                </button>
                                                <button class="btn btn-outline-warning" title="Reset Password">
                                                    <i class="bi bi-key"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>

    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
    <script>
    // Keep all your existing JavaScript functions
    document.addEventListener('DOMContentLoaded', function () {
        const fnameInput = document.querySelector('input[name="firstname"]');
        const lnameInput = document.querySelector('input[name="lastname"]');

        function generateCredentials() {
            const fname = fnameInput.value.trim().toLowerCase();
            const lname = lnameInput.value.trim().toLowerCase();

            if (fname && lname) {
                const username = `${fname}.${lname}`;
                const randomNumber = Math.floor(Math.random() * 1000);
                const password = `${username}${randomNumber}`;

                document.querySelector('input[name="username"]').value = username;
                document.getElementById('generated_password').value = password;
            }
        }

        if (fnameInput && lnameInput) {
            fnameInput.addEventListener('input', generateCredentials);
            lnameInput.addEventListener('input', generateCredentials);
        }

        document.getElementById('birthDate').addEventListener('change', function () {
            const birthDate = new Date(this.value);
            const today = new Date();

            let age = today.getFullYear() - birthDate.getFullYear();
            const monthDiff = today.getMonth() - birthDate.getMonth();
            const dayDiff = today.getDate() - birthDate.getDate();

            if (monthDiff < 0 || (monthDiff === 0 && dayDiff < 0)) {
                age--;
            }

            if (!isNaN(age) && age >= 0) {
                document.getElementById('ageField').value = age;
            } else {
                document.getElementById('ageField').value = '';
            }
        });
    });

    function copyPassword() {
        const passwordInput = document.getElementById('generated_password');
        passwordInput.select();
        document.execCommand("copy");
        
        // Show tooltip feedback
        const tooltip = new bootstrap.Tooltip(passwordInput, {
            title: "Copied!",
            trigger: "manual"
        });
        tooltip.show();
        
        setTimeout(() => tooltip.hide(), 1000);
    }

    function toggleStrandField() {
        const role = document.getElementById('user_role').value;
        document.getElementById('strand_field').classList.toggle('d-none', !(role === 'student' || role === 'adviser'));
        document.getElementById('student_id_field').classList.toggle('d-none', role !== 'student');
    }
    </script>
</body>
</html>