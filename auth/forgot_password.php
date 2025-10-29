<?php
session_start();
require_once '../includes/db.php';
require_once '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$conn = getDBConnection();
$error = '';
$success = '';

// Handle session reset request
if (isset($_GET['reset_session'])) {
    session_unset();
    session_destroy();
    session_start();
    header('Location: forgot_password.php');
    exit();
}

$step = isset($_SESSION['reset_step']) ? $_SESSION['reset_step'] : 'email';

// Handle email submission (Step 1)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_otp'])) {
    $email = trim($_POST['email']);
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } else {
        // Check if email exists in database
        $stmt = $conn->prepare("SELECT id, username, firstname, lastname, email FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Generate 6-digit OTP
            $otp = sprintf("%06d", random_int(0, 999999));
            $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes')); // OTP expires in 10 minutes
            
            // Store OTP in session (in production, store in database)
            $_SESSION['reset_otp'] = $otp;
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_user_id'] = $user['id'];
            $_SESSION['reset_otp_expiry'] = $otp_expiry;
            $_SESSION['reset_step'] = 'otp';
            
            // Send OTP email
            if (sendOTPEmail($email, $user['firstname'], $otp)) {
                $step = 'otp';
                $success = "OTP has been sent to your email address. Please check your inbox.";
            } else {
                $error = "Failed to send OTP. Please try again.";
            }
        } else {
            $error = "No account found with this email address.";
        }
    }
}

// Handle OTP verification (Step 2)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {
    $step = 'otp'; // Ensure we stay on OTP step during processing
    
    $entered_otp = trim($_POST['otp']);
    $stored_otp = isset($_SESSION['reset_otp']) ? $_SESSION['reset_otp'] : '';
    $otp_expiry = isset($_SESSION['reset_otp_expiry']) ? $_SESSION['reset_otp_expiry'] : '';
    
    if (empty($entered_otp)) {
        $error = "Please enter the OTP";
    } elseif (empty($stored_otp)) {
        $error = "OTP session expired. Please request a new code.";
        $_SESSION['reset_step'] = 'email';
        $step = 'email';
    } elseif (date('Y-m-d H:i:s') > $otp_expiry) {
        $error = "OTP has expired. Please request a new one.";
        unset($_SESSION['reset_otp'], $_SESSION['reset_otp_expiry']);
        $_SESSION['reset_step'] = 'email';
        $step = 'email';
    } elseif ($entered_otp !== $stored_otp) {
        $error = "Invalid OTP. Please try again.";
        // Stay on OTP step for retry
    } else {
        // OTP verified successfully - generate temporary password
        $user_id = $_SESSION['reset_user_id'];
        $temp_password = generateSecurePassword();
        $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
        
        // Update password in database
        $update_stmt = $conn->prepare("UPDATE users SET password = ?, temp_password = ? WHERE id = ?");
        $update_stmt->bind_param("ssi", $hashed_password, $temp_password, $user_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['temp_password'] = $temp_password;
            $_SESSION['reset_step'] = 'success';
            $step = 'success';
            
            // Clear OTP session data
            unset($_SESSION['reset_otp'], $_SESSION['reset_otp_expiry'], $_SESSION['reset_user_id']);
        } else {
            $error = "Failed to reset password. Please try again.";
        }
    }
}

// Handle resend OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_otp'])) {
    $step = 'otp'; // Ensure we stay on OTP step
    $email = isset($_SESSION['reset_email']) ? $_SESSION['reset_email'] : '';
    
    // Get user info
    $stmt = $conn->prepare("SELECT firstname FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    // Generate new OTP
    $otp = sprintf("%06d", random_int(0, 999999));
    $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    
    $_SESSION['reset_otp'] = $otp;
    $_SESSION['reset_otp_expiry'] = $otp_expiry;
    
    if (sendOTPEmail($email, $user['firstname'], $otp)) {
        $success = "New OTP has been sent to your email.";
    } else {
        $error = "Failed to resend OTP. Please try again.";
    }
}

// Function to generate secure password
function generateSecurePassword($length = 12) {
    $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $password;
}

// Function to send OTP email
function sendOTPEmail($email, $name, $otp) {
    try {
        // Load email config
        $email_config_path = '../pages/admin/email_config.php';
        if (!file_exists($email_config_path)) {
            return false;
        }
        $email_config = require $email_config_path;
        
        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = $email_config['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $email_config['smtp_username'];
        $mail->Password = $email_config['smtp_password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $email_config['smtp_port'];
        
        // Recipients
        $mail->setFrom($email_config['from_email'], $email_config['from_name']);
        $mail->addAddress($email, $name);
        
        // Content
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = 'Password Reset OTP - ' . $email_config['school_name'];
        
        $mail->Body = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #007bff; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background-color: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                .otp-box { background-color: white; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: center; border: 2px solid #007bff; }
                .otp-code { font-size: 32px; font-weight: bold; color: #007bff; letter-spacing: 5px; }
                .warning { background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 15px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <div style='font-size: 48px; margin-bottom: 10px;'>🔐</div>
                    <h1>Password Reset Request</h1>
                    <p>Verification code for your account</p>
                </div>
                
                <div class='content'>
                    <h2>Hello " . htmlspecialchars($name) . ",</h2>
                    
                    <p>You requested to reset your password. Please use the following verification code:</p>
                    
                    <div class='otp-box'>
                        <p style='margin: 0; font-size: 14px; color: #666;'>Your OTP Code</p>
                        <div class='otp-code'>" . $otp . "</div>
                        <p style='margin: 0; font-size: 12px; color: #666;'>Valid for 10 minutes</p>
                    </div>
                    
                    <div class='warning'>
                        <h4>🔒 Security Notice</h4>
                        <p><strong>Do not share this code with anyone.</strong></p>
                        <p>This code will expire in 10 minutes for your security.</p>
                        <p>If you didn't request this password reset, please ignore this email.</p>
                    </div>
                    
                    <p>After entering the OTP, you will receive a temporary password that you must change immediately after logging in.</p>
                    
                    <div style='text-align: center; margin-top: 30px; color: #666; font-size: 14px;'>
                        <p>This is an automated message. Please do not reply to this email.</p>
                        <p>© " . date('Y') . " " . htmlspecialchars($email_config['school_name']) . "</p>
                    </div>
                </div>
            </div>
        </body>
        </html>";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Failed to send OTP email: " . $e->getMessage());
        return false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Capstone Management System</title>
    <link rel="stylesheet" href="/capstoneProject/assets/css/login.css">
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="/capstoneProject/assets/icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        .password-reset-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            background: white;
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            background: #dee2e6;
            color: #6c757d;
            font-weight: bold;
        }
        .step.active {
            background: #007bff;
            color: white;
        }
        .step.completed {
            background: #28a745;
            color: white;
        }
        .otp-input {
            font-size: 24px;
            text-align: center;
            letter-spacing: 5px;
            font-weight: bold;
        }
        .temp-password-box {
            background: #f8f9fa;
            border: 2px solid #28a745;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin: 20px 0;
        }
        .temp-password {
            font-size: 24px;
            font-weight: bold;
            color: #28a745;
            letter-spacing: 2px;
            margin: 10px 0;
        }
    </style>
</head>
<body class="login-body">
    <div class="password-reset-container">
        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step <?php echo $step === 'email' ? 'active' : ($step === 'otp' || $step === 'success' ? 'completed' : ''); ?>">1</div>
            <div class="step <?php echo $step === 'otp' ? 'active' : ($step === 'success' ? 'completed' : ''); ?>">2</div>
            <div class="step <?php echo $step === 'success' ? 'active' : ''; ?>">3</div>
        </div>

        <div class="logo text-center mb-4">
            <img src="../assets/images/school_logos.png" alt="School Logo" class="img-fluid" style="max-height: 80px;">
            <h2 class="mt-3">
                <?php 
                switch($step) {
                    case 'email': echo 'Password Recovery'; break;
                    case 'otp': echo 'Verify Email'; break;
                    case 'success': echo 'Password Reset'; break;
                }
                ?>
            </h2>
            <p class="text-muted">
                <?php 
                switch($step) {
                    case 'email': echo 'Enter your email address to receive verification code'; break;
                    case 'otp': echo 'Enter the 6-digit code sent to your email'; break;
                    case 'success': echo 'Your password has been reset successfully'; break;
                }
                ?>
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if ($step === 'email'): ?>
            <!-- Step 1: Email Input -->
            <form method="POST" action="forgot_password.php">
                <div class="mb-3">
                    <label for="email" class="form-label">
                        <i class="bi bi-envelope"></i>Email Address
                    </label>
                    <input type="email" class="form-control" id="email" name="email" 
                           placeholder="Enter your registered email address" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    <div class="form-text">We'll send a verification code to this email address.</div>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" name="send_otp" class="btn btn-primary btn-lg">
                        <i class="bi bi-send"></i> Send Verification Code
                    </button>
                </div>

                <div class="text-center">
                    <a href="login.php" class="text-muted">
                        <i class="bi bi-arrow-left"></i> Back to Login
                    </a>
                </div>
            </form>

        <?php elseif ($step === 'otp'): ?>
            <!-- Step 2: OTP Verification -->
            <form method="POST" action="forgot_password.php">
                <div class="mb-3">
                    <label for="otp" class="form-label">
                        <i class="bi bi-shield-check"></i> Verification Code
                    </label>
                    <input type="text" class="form-control otp-input" id="otp" name="otp" 
                           placeholder="000000" maxlength="6" required autocomplete="off">
                    <div class="form-text">Check your email for the 6-digit verification code.</div>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" name="verify_otp" class="btn btn-success btn-lg">
                        <i class="bi bi-check-circle"></i> Verify Code
                    </button>
                </div>

                <div class="text-center">
                    <button type="submit" name="resend_otp" class="btn btn-link btn-sm">
                        <i class="bi bi-arrow-clockwise"></i> Resend Code
                    </button>
                    <br>
                    <a href="?reset_session=1" class="text-muted btn-sm">
                        <i class="bi bi-arrow-left"></i> Use Different Email
                    </a>
                </div>
            </form>

        <?php elseif ($step === 'success'): ?>
            <!-- Step 3: Success with Temporary Password -->
            <div class="text-center">
                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill" style="font-size: 48px;"></i>
                    <h4 class="mt-3">Password Reset Successful!</h4>
                </div>

                <div class="temp-password-box">
                    <h5><i class="bi bi-key"></i> Your Temporary Password</h5>
                    <div class="temp-password"><?php echo htmlspecialchars($_SESSION['temp_password']); ?></div>
                    <small class="text-muted">Copy this password and keep it secure</small>
                </div>

                <div class="alert alert-warning">
                    <h6><i class="bi bi-exclamation-triangle"></i> Important Instructions:</h6>
                    <ul class="text-start mb-0">
                        <li>Use this temporary password to log in</li>
                        <li><strong>You MUST change your password immediately after login</strong></li>
                        <li>This password is for one-time use only</li>
                        <li>Do not share this password with anyone</li>
                    </ul>
                </div>

                <div class="d-grid mb-3">
                    <a href="login.php" class="btn btn-primary btn-lg">
                        <i class="bi bi-box-arrow-in-right"></i> Go to Login
                    </a>
                </div>

                <div class="text-center">
                    <small class="text-muted">
                        Having trouble? <a href="need_help.php">Contact Support</a>
                    </small>
                </div>
            </div>
            <?php 
            // Clear the temporary password from session after displaying
            unset($_SESSION['temp_password'], $_SESSION['reset_step']); 
            ?>
        <?php endif; ?>
    </div>

    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-focus OTP input and format
        document.addEventListener('DOMContentLoaded', function() {
            const otpInput = document.getElementById('otp');
            if (otpInput) {
                otpInput.focus();
                
                // Only allow numbers
                otpInput.addEventListener('input', function(e) {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }
        });
    </script>
</body>
</html>