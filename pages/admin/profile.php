<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdmin();

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();

// Fetch user info
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
$update_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Update profile details
    if (isset($_POST['update_profile'])) {
        $username = $_POST['username'];
        $firstname = $_POST['firstname'];
        $middlename = $_POST['middlename'];
        $lastname = $_POST['lastname'];
        $email = $_POST['email'];
        $contact_number = $_POST['contact_number'] ?? ''; // Handle potential undefined
        $address = $_POST['address'];

        // Check if username already exists (excluding current user)
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check->bind_param("si", $username, $user_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $update_message = "❌ Username already exists.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET username = ?, firstname = ?, middlename = ?, lastname = ?, email = ?, contact_number = ?, address = ? WHERE id = ?");
            $stmt->bind_param("sssssssi", $username, $firstname, $middlename, $lastname, $email, $contact_number, $address, $user_id);
            
            if ($stmt->execute()) {
                $update_message = "✅ Profile updated successfully.";
                $user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
            } else {
                $update_message = "❌ Error updating profile: " . $stmt->error;
            }
        }

    // Change password
    } elseif (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

        if (!password_verify($current, $user['password'])) {
            $update_message = "❌ Current password is incorrect.";
        } elseif ($new !== $confirm) {
            $update_message = "❌ New password and confirmation do not match.";
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed, $user_id);
            $stmt->execute();
            $update_message = "✅ Password changed successfully.";
        }

    // Upload profile picture
    } elseif (isset($_POST['upload_picture']) && isset($_FILES['profile_picture'])) {
        $target_dir = "../../assets/uploads/profile/";
        $file = $_FILES['profile_picture'];
        $filename = basename($file["name"]);
        $target_file = $target_dir . $filename;
        $fileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        if (in_array($fileType, ['jpg', 'jpeg', 'png', 'gif'])) {
            if (move_uploaded_file($file["tmp_name"], $target_file)) {
                $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
                $stmt->bind_param("si", $filename, $user_id);
                $stmt->execute();
                $update_message = "✅ Profile picture updated.";
                $user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
            } else {
                $update_message = "❌ Error uploading file.";
            }
        } else {
            $update_message = "❌ Only JPG, JPEG, PNG, and GIF allowed.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile | School Portal</title>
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
                    <h1 class="h2">My Profile</h1>
                </div>

                <?php if ($update_message): ?>
                <div class="alert alert-<?= strpos($update_message, '✅') !== false ? 'success' : 'danger' ?> alert-dismissible fade show">
                    <?= $update_message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-4">
                        <!-- Profile Picture Card -->
                        <div class="card mb-4">
                            <div class="card-header bg-primary text-white">
                                <i class="bi bi-person-circle me-2"></i>Profile Picture
                            </div>
                            <div class="card-body text-center">
                                <img src="/capstoneProject/assets/uploads/profile/<?= htmlspecialchars($user['profile_picture'] ?? 'default.png') ?>" 
                                     alt="Profile Picture" class="rounded-circle border mb-3" width="150" height="150">
                                <form method="POST" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <input type="file" name="profile_picture" class="form-control" accept="image/*" required>
                                    </div>
                                    <button type="submit" name="upload_picture" class="btn btn-primary w-100">
                                        <i class="bi bi-upload me-2"></i>Upload Picture
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Account Info Card -->
                        <div class="card mb-4">
                            <div class="card-header bg-info text-white">
                                <i class="bi bi-person-badge me-2"></i>Account Information
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">User Role</label>
                                    <input type="text" class="form-control" value="<?= ucfirst($user['user_role'] ?? '') ?>" readonly>
                                </div>
                                <?php if (!empty($user['student_id'])): ?>
                                <div class="mb-3">
                                    <label class="form-label">Student ID</label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($user['student_id']) ?>" readonly>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <!-- Profile Information Card -->
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <i class="bi bi-person-lines-fill me-2"></i>Profile Information
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="update_profile">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Username</label>
                                            <input type="text" name="username" value="<?= htmlspecialchars($user['username'] ?? '') ?>" class="form-control" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Email Address</label>
                                            <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" class="form-control" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">First Name</label>
                                            <input type="text" name="firstname" value="<?= htmlspecialchars($user['firstname'] ?? '') ?>" class="form-control" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Middle Name</label>
                                            <input type="text" name="middlename" value="<?= htmlspecialchars($user['middlename'] ?? '') ?>" class="form-control" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Last Name</label>
                                            <input type="text" name="lastname" value="<?= htmlspecialchars($user['lastname'] ?? '') ?>" class="form-control" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Contact Number</label>
                                            <input type="text" name="contact_number" value="<?= htmlspecialchars($user['contact_number'] ?? '') ?>" class="form-control">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Date of Birth</label>
                                            <input type="date" class="form-control" value="<?= !empty($user['date_of_birth']) ? date('F j, Y', strtotime($user['date_of_birth'])) : '' ?>" readonly>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Address</label>
                                            <textarea name="address" class="form-control" rows="2" required><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-success">
                                                <i class="bi bi-save me-2"></i>Update Profile
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Change Password Card -->
                        <div class="card">
                            <div class="card-header bg-warning text-dark">
                                <i class="bi bi-key me-2"></i>Change Password
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="change_password">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Current Password</label>
                                            <input type="password" name="current_password" class="form-control" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">New Password</label>
                                            <input type="password" name="new_password" class="form-control" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Confirm Password</label>
                                            <input type="password" name="confirm_password" class="form-control" required>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-warning">
                                                <i class="bi bi-arrow-repeat me-2"></i>Change Password
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>

    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>