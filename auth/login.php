<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Include database connection
require_once '../includes/db.php';
require_once '../includes/auth_functions.php';
$conn = getDBConnection();
 
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    // Validate inputs
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password";
    } else {
        // Check user credentials
        $stmt = $conn->prepare("SELECT id, username, password, user_role, firstname, middlename, lastname, profile_picture, is_active FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password and account status
            if (password_verify($password, $user['password'])) {
                if ($user['is_active']) {
                    // Successful login - set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_role'] = $user['user_role'];
                    $_SESSION['full_name'] = $user['firstname'] . ' ' . $user['lastname'];
                    $_SESSION['last_login'] = time();

                    // Also store the full user array for header use
                    $_SESSION['user'] = [
                        'user_role' => $user['user_role'],
                        'firstname' => $user['firstname'],
                        'middlename' => $user['middlename'] ?? '',
                        'lastname' => $user['lastname'],
                        'profile_picture' => $user['profile_picture'] ?? 'default.png',
                    ];

                    // Update last login in database
                    $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $update_stmt->bind_param("i", $user['id']);
                    $update_stmt->execute();
                    
                    // Log successful login
                    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                    // Convert IPv6 localhost to IPv4 for consistency
                    if ($ip_address === '::1') {
                        $ip_address = '127.0.0.1';
                    }
                    $log_stmt = $conn->prepare("INSERT INTO login_logs (user_id, login_time, status, ip_address) VALUES (?, NOW(), 'success', ?)");
                    $log_stmt->bind_param("is", $user['id'], $ip_address);
                    $log_stmt->execute();
                    $log_stmt->close();
                    
                    // Redirect based on role
                    redirectBasedOnRole();
                } else {
                    $error = "Your account has been deactivated. Please contact the administrator.";
                }
            } else {
                // Log failed login attempt
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                // Convert IPv6 localhost to IPv4 for consistency
                if ($ip_address === '::1') {
                    $ip_address = '127.0.0.1';
                }
                if ($result->num_rows === 1) {
                    $log_stmt = $conn->prepare("INSERT INTO login_logs (user_id, login_time, status, ip_address) VALUES (?, NOW(), 'failed', ?)");
                    $log_stmt->bind_param("is", $user['id'], $ip_address);
                    $log_stmt->execute();
                    $log_stmt->close();
                }
                $error = "Invalid username or password";
            }
        } else {
            $error = "Invalid username or password";
        }
    }
}

function redirectBasedOnRole() {
    $base_url = "http://" . $_SERVER['HTTP_HOST'] . "/capstoneProject/";
    
    switch ($_SESSION['user_role']) {
        case 'admin':
            header("Location: " . $base_url . "pages/admin/dashboard.php");
            break;
        case 'adviser':
            header("Location: " . $base_url . "pages/adviser/dashboard.php");
            break;
        case 'supervisor':
            header("Location: " . $base_url . "pages/supervisor/dashboard.php");
            break;
        case 'student':
            header("Location: " . $base_url . "pages/student/dashboard.php");
            break;
        default:
            header("Location: " . $base_url . "index.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Capstone Management System</title>
    <link rel="stylesheet" href="/capstoneProject/assets/css/login.css">
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="/capstoneProject/assets/icons/bootstrap-icons.css" rel="stylesheet">

</head>
<body class="login-body">
    <div class="login-wrapper">
        <div class="login-left">
            <div class="display-text">
                <h1>Can-asujan National High School</h1>
                <p>Excellence in Education</p>
            </div>
        </div>
        <div class="login-cont">
            <div class="logo text-center mb-4">
                <img src="../assets/images/school_logos.png" alt="School Logo" class="img-fluid" style="max-height: 80px;">
                <h2 class="mt-3">Welcome Back</h2>
                <p class="text-muted">Please login to continue</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="mb-3">
                    <input type="text" class="form-control" name="username" placeholder="Enter Username" required 
                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>

                <div class="mb-3">
                    <input type="password" class="form-control" name="password" placeholder="Enter Password" required>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" name="login" class="btn btn-primary btn-lg">Login</button>
                </div>

                <div class="text-center">
                    <a href="forgot_password.php" class="text-muteds">Forgot password?</a>
                </div>
            </form>

            <div class="login-footer text-center mt-4">
                <p class="text-muted">© <?php echo date('Y'); ?> Immersion Monitoring System. All rights reserved.</p>
            </div>
        </div>
    </div>

    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>