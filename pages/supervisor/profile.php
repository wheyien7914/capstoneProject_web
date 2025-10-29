    <?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
require_once '../../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireSupervisor();

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();

// Fetch user info
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
$update_message = '';

// Fetch strands for dropdown (advisers can be assigned to strands)
$strands = [];
$strand_result = $conn->query("SELECT id, strand_name FROM strands ORDER BY strand_name");
while ($strand = $strand_result->fetch_assoc()) {
    $strands[] = $strand;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // AJAX: Send Email OTP for email change verification
    if (isset($_POST['send_email_otp'])) {
        header('Content-Type: application/json');
        $response = ['ok' => false, 'message' => ''];
        $new_email = trim($_POST['new_email'] ?? '');
        if (empty($new_email) || !filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $response['message'] = 'Please enter a valid email address.';
            echo json_encode($response); exit;
        }
        // Check email availability (exclude current user)
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->bind_param("si", $new_email, $user_id);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $check->close();
            $response['message'] = 'This email is already in use.';
            echo json_encode($response); exit;
        }
        $check->close();
        // Generate OTP in session
        $otp = strval(random_int(100000, 999999));
        $_SESSION['email_otp'] = [
            'email' => $new_email,
            'code' => $otp,
            'expires_at' => time() + 300
        ];
        // Load email config from admin path (shared config)
        $config = include __DIR__ . '/../admin/email_config.php';
        try {
            $mailer = new PHPMailer(true);
            $mailer->isSMTP();
            $mailer->Host = $config['smtp_host'];
            $mailer->SMTPAuth = true;
            $mailer->Username = $config['smtp_username'];
            $mailer->Password = $config['smtp_password'];
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mailer->Port = (int)$config['smtp_port'];
            $mailer->setFrom($config['from_email'], $config['from_name']);
            $mailer->addAddress($new_email);
            $mailer->isHTML(true);
            $mailer->Subject = 'Email Verification Code';
            $mailer->Body = '<p>Your verification code is: <strong>' . htmlspecialchars($otp) . '</strong></p><p>This code will expire in 5 minutes.</p>';
            if (!empty($config['enable_email_sending'])) {
                $mailer->send();
            }
            $response['ok'] = true;
            $response['message'] = 'OTP sent to ' . $new_email;
        } catch (Exception $e) {
            $response['message'] = 'Failed to send OTP. Please try again.';
        }
        echo json_encode($response); exit;
    }

    // AJAX: Verify Email OTP
    if (isset($_POST['verify_email_otp'])) {
        header('Content-Type: application/json');
        $response = ['ok' => false, 'message' => ''];
        $new_email = trim($_POST['new_email'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $otpData = $_SESSION['email_otp'] ?? null;
        if (!$otpData) {
            $response['message'] = 'No OTP session found. Please request a new code.';
            echo json_encode($response); exit;
        }
        if (time() > ($otpData['expires_at'] ?? 0)) {
            unset($_SESSION['email_otp']);
            $response['message'] = 'OTP expired. Please request a new code.';
            echo json_encode($response); exit;
        }
        if (strcasecmp($otpData['email'] ?? '', $new_email) !== 0) {
            $response['message'] = 'Email mismatch. Please request a new code.';
            echo json_encode($response); exit;
        }
        if (($otpData['code'] ?? '') !== $code) {
            $response['message'] = 'Invalid code. Please try again.';
            echo json_encode($response); exit;
        }
        $_SESSION['email_otp_verified'] = $new_email;
        unset($_SESSION['email_otp']);
        $response['ok'] = true;
        $response['message'] = 'Email verified.';
        echo json_encode($response); exit;
    }

    // Update profile details
    if (isset($_POST['update_profile'])) {
        $username = trim($_POST['username']);
        $firstname = trim($_POST['firstname']);
        $middlename = trim($_POST['middlename']);
        $lastname = trim($_POST['lastname']);
        $email = trim($_POST['email']);
        $contact_number = trim($_POST['contact_number'] ?? '');
        $address = trim($_POST['address']);
        $date_of_birth = $_POST['date_of_birth'];
        // Age recompute only if DOB changed; otherwise keep DB value
        $age = $user['age'] ?? null;
        if (!empty($date_of_birth) && (!isset($user['date_of_birth']) || $date_of_birth !== $user['date_of_birth'])) {
            try {
                $dob = new DateTime($date_of_birth);
                $today = new DateTime();
                $age = (int)$dob->diff($today)->y;
            } catch (Exception $e) {
                $update_message = "❌ Invalid date of birth format.";
            }
        }
        $strand_id = !empty($_POST['strand_id']) ? intval($_POST['strand_id']) : null;

        // Check if username already exists (excluding current user)
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check->bind_param("si", $username, $user_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $update_message = "❌ Username already exists.";
            $check->close();
        } else {
            $check->close();

            // If email changed, enforce uniqueness and OTP verification
            if (strcasecmp($user['email'] ?? '', $email) !== 0) {
                $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $checkEmail->bind_param("si", $email, $user_id);
                $checkEmail->execute();
                $checkEmail->store_result();
                if ($checkEmail->num_rows > 0) {
                    $update_message = "❌ Email address is already taken.";
                    $checkEmail->close();
                    goto SKIP_UPDATE;
                }
                $checkEmail->close();
                if (!isset($_SESSION['email_otp_verified']) || strcasecmp($_SESSION['email_otp_verified'], $email) !== 0) {
                    $update_message = "❌ Please verify your new email via OTP before saving.";
                    goto SKIP_UPDATE;
                }
            }

            $stmt = $conn->prepare("UPDATE users SET username = ?, firstname = ?, middlename = ?, lastname = ?, email = ?, contact_number = ?, address = ?, date_of_birth = ?, age = ?, strand_id = ? WHERE id = ?");
            $stmt->bind_param("ssssssssiis", $username, $firstname, $middlename, $lastname, $email, $contact_number, $address, $date_of_birth, $age, $strand_id, $user_id);
            
            if ($stmt->execute()) {
                $update_message = "✅ Profile updated successfully.";
                if (isset($_SESSION['email_otp_verified']) && strcasecmp($_SESSION['email_otp_verified'], $email) === 0) {
                    unset($_SESSION['email_otp_verified']);
                }
                $stmt2 = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $stmt2->bind_param("i", $user_id);
                $stmt2->execute();
                $user = $stmt2->get_result()->fetch_assoc();
                $stmt2->close();
            } else {
                $update_message = "❌ Error updating profile: " . $stmt->error;
            }
            $stmt->close();
            SKIP_UPDATE:
        }

    // Change password
    } elseif (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

        // Server-side password strength validation
        $isStrong = function ($pwd) {
            if (strlen($pwd) < 8) return false;
            if (!preg_match('/[A-Z]/', $pwd)) return false;
            if (!preg_match('/[a-z]/', $pwd)) return false;
            if (!preg_match('/[0-9]/', $pwd)) return false;
            if (!preg_match('/[^A-Za-z0-9]/', $pwd)) return false;
            return true;
        };

        if (!password_verify($current, $user['password'])) {
            $update_message = "❌ Current password is incorrect.";
        } elseif ($new !== $confirm) {
            $update_message = "❌ New password and confirmation do not match.";
        } elseif (!$isStrong($new)) {
            $update_message = "❌ Password is too weak. Use 8+ chars with upper, lower, number, and symbol.";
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
                $stmt3 = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $stmt3->bind_param("i", $user_id);
                $stmt3->execute();
                $user = $stmt3->get_result()->fetch_assoc();
                $stmt3->close();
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
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
</head>
<body>
    <?php include_once '../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="main-content" id="mainContent">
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
                                <?php
                                $profilePicturePath = '/capstoneProject/assets/uploads/profile/' . ($user['profile_picture'] ?? 'default.png');
                                $profilePictureFile = __DIR__ . '/../../assets/uploads/profile/' . ($user['profile_picture'] ?? 'default.png');
                                $hasProfilePicture = !empty($user['profile_picture']) && 
                                                   $user['profile_picture'] !== 'default.png' && 
                                                   file_exists($profilePictureFile);
                                ?>
                                <?php if ($hasProfilePicture): ?>
                                    <img src="<?= $profilePicturePath ?>" 
                                         alt="Profile Picture" class="rounded-circle border mb-3" width="150" height="150"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                                    <div class="rounded-circle border mb-3 d-none bg-secondary text-white d-flex align-items-center justify-content-center mx-auto" 
                                         style="width: 150px; height: 150px; font-size: 60px;">
                                        <i class="bi bi-person-fill"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="rounded-circle border mb-3 bg-secondary text-white d-flex align-items-center justify-content-center mx-auto" 
                                         style="width: 150px; height: 150px; font-size: 60px;">
                                        <i class="bi bi-person-fill"></i>
                                    </div>
                                <?php endif; ?>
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
                                <div class="mb-0">
                                    <label class="form-label">User Role</label>
                                    <input type="text" class="form-control" value="<?= ucfirst($user['user_role'] ?? '') ?>" readonly>
                                </div>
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
                                            <div class="input-group">
                                                <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" class="form-control" required>
                                                <button type="button" class="btn btn-outline-secondary" id="sendOtpBtn">Send OTP</button>
                                            </div>
                                            <div class="mt-2 d-none" id="otpArea">
                                                <div class="input-group">
                                                    <input type="text" class="form-control" id="otpCode" placeholder="Enter OTP code">
                                                    <button type="button" class="btn btn-outline-success" id="verifyOtpBtn">Verify</button>
                                                </div>
                                                <small class="text-muted" id="otpHelp">A 6-digit code was sent to your new email.</small>
                                            </div>
                                            <div class="mt-1" id="otpStatus" style="display:none"></div>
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
                                            <label class="form-label">Assigned Strand</label>
                                            <select name="strand_id" class="form-select">
                                                <option value="">No Strand Assigned</option>
                                                <?php foreach ($strands as $strand): ?>
                                                    <option value="<?= $strand['id'] ?>" <?= ($user['strand_id'] == $strand['id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($strand['strand_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Date of Birth</label>
                                            <input type="date" name="date_of_birth" value="<?= $user['date_of_birth'] ?? '' ?>" class="form-control" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Age</label>
                                            <input type="number" name="age" value="<?= isset($user['age']) ? intval($user['age']) : '' ?>" class="form-control" min="1" max="100" required readonly>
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
                                            <input type="password" name="new_password" class="form-control" required id="newPassword">
                                            <div class="progress mt-2" style="height: 6px;">
                                                <div id="pwdStrengthBar" class="progress-bar" role="progressbar" style="width: 0%"></div>
                                            </div>
                                            <small id="pwdHelp" class="form-text text-muted">Use 8+ chars with upper, lower, number, and symbol.</small>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Confirm Password</label>
                                            <input type="password" name="confirm_password" class="form-control" required id="confirmPassword">
                                            <small id="confirmHelp" class="form-text"></small>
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
    </div>

    <?php include '../../includes/footer.php'; ?>

    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            const dobInput = document.querySelector('input[name="date_of_birth"]');
            const ageInput = document.querySelector('input[name="age"]');
            const emailInput = document.querySelector('input[name="email"]');
            const sendOtpBtn = document.getElementById('sendOtpBtn');
            const otpArea = document.getElementById('otpArea');
            const otpCode = document.getElementById('otpCode');
            const verifyOtpBtn = document.getElementById('verifyOtpBtn');
            const otpStatus = document.getElementById('otpStatus');
            const newPassword = document.getElementById('newPassword');
            const confirmPassword = document.getElementById('confirmPassword');
            const pwdBar = document.getElementById('pwdStrengthBar');
            const confirmHelp = document.getElementById('confirmHelp');

            function computeAgeFromDob(value) {
                const birthDate = new Date(value);
                if (isNaN(birthDate.getTime())) return '';
                const today = new Date();
                let age = today.getFullYear() - birthDate.getFullYear();
                const monthDiff = today.getMonth() - birthDate.getMonth();
                if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
                    age--;
                }
                if (age < 0 || age > 120) return '';
                return age;
            }

            if (dobInput && ageInput) {
                dobInput.addEventListener('change', function() {
                    const age = computeAgeFromDob(this.value);
                    ageInput.value = age;
                });
                ageInput.addEventListener('keydown', function(e) { e.preventDefault(); });
                ageInput.addEventListener('paste', function(e) { e.preventDefault(); });
            }

            function setOtpStatus(message, isSuccess) {
                if (!otpStatus) return;
                otpStatus.style.display = 'block';
                otpStatus.className = isSuccess ? 'text-success' : 'text-danger';
                otpStatus.textContent = message;
            }

            if (sendOtpBtn && emailInput) {
                sendOtpBtn.addEventListener('click', async function() {
                    const newEmail = emailInput.value.trim();
                    setOtpStatus('', true);
                    if (!newEmail) return setOtpStatus('Enter an email first.', false);
                    try {
                        const formData = new FormData();
                        formData.append('send_email_otp', '1');
                        formData.append('new_email', newEmail);
                        const res = await fetch('', { method: 'POST', body: formData });
                        const data = await res.json();
                        if (data.ok) {
                            otpArea.classList.remove('d-none');
                            setOtpStatus('OTP sent. Check your inbox/spam.', true);
                        } else {
                            setOtpStatus(data.message || 'Failed to send OTP.', false);
                        }
                    } catch (e) {
                        setOtpStatus('Network error while sending OTP.', false);
                    }
                });
            }

            if (verifyOtpBtn && emailInput && otpCode) {
                verifyOtpBtn.addEventListener('click', async function() {
                    const code = otpCode.value.trim();
                    const newEmail = emailInput.value.trim();
                    if (!code) return setOtpStatus('Enter the OTP code.', false);
                    try {
                        const formData = new FormData();
                        formData.append('verify_email_otp', '1');
                        formData.append('new_email', newEmail);
                        formData.append('code', code);
                        const res = await fetch('', { method: 'POST', body: formData });
                        const data = await res.json();
                        if (data.ok) {
                            setOtpStatus('Email verified.', true);
                            otpArea.classList.add('d-none');
                        } else {
                            setOtpStatus(data.message || 'Invalid OTP.', false);
                        }
                    } catch (e) {
                        setOtpStatus('Network error while verifying OTP.', false);
                    }
                });
            }

            function strengthScore(pwd) {
                let score = 0;
                if (pwd.length >= 8) score += 25;
                if (/[A-Z]/.test(pwd)) score += 20;
                if (/[a-z]/.test(pwd)) score += 20;
                if (/[0-9]/.test(pwd)) score += 20;
                if (/[^A-Za-z0-9]/.test(pwd)) score += 15;
                return Math.min(score, 100);
            }
            function barClass(score) {
                if (score < 40) return 'bg-danger';
                if (score < 70) return 'bg-warning';
                return 'bg-success';
            }
            if (newPassword && pwdBar) {
                newPassword.addEventListener('input', function() {
                    const s = strengthScore(this.value);
                    pwdBar.style.width = s + '%';
                    pwdBar.className = 'progress-bar ' + barClass(s);
                });
            }
            if (newPassword && confirmPassword && confirmHelp) {
                function validateMatch() {
                    if (!confirmPassword.value) { confirmHelp.textContent = ''; return; }
                    if (newPassword.value === confirmPassword.value) {
                        confirmHelp.textContent = 'Passwords match';
                        confirmHelp.className = 'form-text text-success';
                    } else {
                        confirmHelp.textContent = 'Passwords do not match';
                        confirmHelp.className = 'form-text text-danger';
                    }
                }
                newPassword.addEventListener('input', validateMatch);
                confirmPassword.addEventListener('input', validateMatch);
            }
        })();
    </script>
</body>
</html>