<?php
// Check if GD extension is available for image generation
$gdAvailable = extension_loaded('gd') && function_exists('gd_info');
if (!$gdAvailable) {
    // Don't die, just note that avatars won't be generated
    error_log("GD library is not available. Profile pictures will not be automatically generated.");
}

require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
require_once '../../includes/alerts.php';
require_once '../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$conn = getDBConnection();

// Enable mysqli exception mode for better error handling
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Function to generate default profile picture
function generateDefaultAvatar($firstName, $lastName, $userId) {
    $width = 200;
    $height = 200;
    
    // Create image
    $image = imagecreatetruecolor($width, $height);
    
    if (!$image) {
        error_log("Failed to create image for user $userId");
        return 'default.png';
    }
    
    // Background colors (light pastel shades)
    $bgColors = [
        imagecolorallocate($image, 225, 190, 231), // Light purple
        imagecolorallocate($image, 187, 222, 251), // Light blue
        imagecolorallocate($image, 255, 204, 188), // Light orange
        imagecolorallocate($image, 197, 225, 165), // Light green
        imagecolorallocate($image, 255, 224, 178), // Light yellow
    ];
    
    // Text color (dark gray)
    $textColor = imagecolorallocate($image, 55, 65, 81);
    
    // Fill background with a random color from our palette
    $bgColor = $bgColors[array_rand($bgColors)];
    imagefill($image, 0, 0, $bgColor);
    
    // Get initials
    $initials = strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
    
    // Use a larger font size for better visibility
    $font = 5; // Default GD font (1-5)
    
    // Calculate text position (centered)
    $textWidth = imagefontwidth($font) * strlen($initials);
    $textHeight = imagefontheight($font);
    
    $x = ($width - $textWidth) / 2;
    $y = ($height - $textHeight) / 2 + $textHeight;
    
    // Add text to image
    imagestring($image, $font, $x, $y, $initials, $textColor);
    
    // Create avatars directory if it doesn't exist
    $avatarDir = '../../uploads/avatars/';
    if (!file_exists($avatarDir)) {
        if (!mkdir($avatarDir, 0755, true)) {
            error_log("Failed to create avatar directory: $avatarDir");
            imagedestroy($image);
            return 'default.png';
        }
    }
    
    // Generate filename
    $filename = 'avatar_' . $userId . '_' . time() . '.png';
    $filepath = $avatarDir . $filename;
    
    // Save image
    if (!imagepng($image, $filepath)) {
        error_log("Failed to save avatar for user $userId");
        imagedestroy($image);
        return 'default.png';
    }
    
    imagedestroy($image);
    return $filename;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdmin();

// Fetch strands for dropdown
$strand_result = $conn->query("SELECT id, strand_name FROM strands");

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user'])) {
        try {
            $student_id = !empty($_POST['student_id']) ? $_POST['student_id'] : null;
            $username = trim($_POST['username']);
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $email = trim($_POST['email']);
            $user_role = $_POST['user_role'];
            $firstname = trim($_POST['firstname']);
            $middlename = trim($_POST['middlename']);
            $lastname = trim($_POST['lastname']);
            $date_of_birth = $_POST['birth'];
            $age = (int)$_POST['age'];
            $contact_number = trim($_POST['contact']);
            $address = trim($_POST['default_address']);
            $strand_id = !empty($_POST['strand_id']) ? $_POST['strand_id'] : null;
            
            // Company fields for supervisors
            $company_name = ($user_role === 'supervisor' && !empty($_POST['company_name'])) ? trim($_POST['company_name']) : null;
            $company_address = ($user_role === 'supervisor' && !empty($_POST['company_address'])) ? trim($_POST['company_address']) : null;
            $company_capacity = ($user_role === 'supervisor' && !empty($_POST['company_capacity'])) ? (int)$_POST['company_capacity'] : null;
            
            // Set default avatar initially
            $avatarFilename = 'default.png';
            
            // Insert query - no company fields in users table
            $sql = "INSERT INTO users (student_id, username, password, email, user_role, firstname, middlename, lastname, date_of_birth, age, contact_number, address, strand_id, profile_picture) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            
            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt, 
                    "issssssssissis", // Removed company field types
                    $student_id, $username, $password, $email, $user_role, 
                    $firstname, $middlename, $lastname, $date_of_birth, 
                    $age, $contact_number, $address, $strand_id, $avatarFilename
                );
                
                mysqli_stmt_execute($stmt);
                
                // Get the ID of the newly inserted user
                $newUserId = mysqli_insert_id($conn);
                
                // Generate default avatar if GD is available
                if ($gdAvailable) {
                    $avatarFilename = generateDefaultAvatar($firstname, $lastname, $newUserId);
                    
                    // Update user record with avatar filename
                    $updateSql = "UPDATE users SET profile_picture = ? WHERE id = ?";
                    $updateStmt = mysqli_prepare($conn, $updateSql);
                    if ($updateStmt) {
                        mysqli_stmt_bind_param($updateStmt, "si", $avatarFilename, $newUserId);
                        mysqli_stmt_execute($updateStmt);
                        mysqli_stmt_close($updateStmt);
                    }
                }
                
                // Insert company data for supervisors
                if ($user_role === 'supervisor' && $company_name) {
                    $companySql = "INSERT INTO companies (company_name, company_address, capacity, supervisor_id) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), company_address = VALUES(company_address), capacity = VALUES(capacity)";
                    $companyStmt = mysqli_prepare($conn, $companySql);
                    if ($companyStmt) {
                        mysqli_stmt_bind_param($companyStmt, "ssii", $company_name, $company_address, $company_capacity, $newUserId);
                        mysqli_stmt_execute($companyStmt);
                        mysqli_stmt_close($companyStmt);
                    }
                }
                
                mysqli_stmt_close($stmt);
                setAlert('success', "User '{$firstname} {$lastname}' added successfully!");
            } else {
                throw new Exception("Failed to prepare SQL statement");
            }
        } catch (mysqli_sql_exception $e) {
            // Handle specific database errors
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                if (strpos($e->getMessage(), 'student_id') !== false) {
                    setAlert('danger', "Error: Student ID already exists. Please use a different Student ID.");
                } elseif (strpos($e->getMessage(), 'username') !== false) {
                    setAlert('danger', "Error: Username already exists. Please choose a different username.");
                } elseif (strpos($e->getMessage(), 'email') !== false) {
                    setAlert('danger', "Error: Email already exists. Please use a different email address.");
                } else {
                    setAlert('danger', "Error: Duplicate entry. Please check your input.");
                }
            } else {
                setAlert('danger', "Database error: " . $e->getMessage());
            }
            error_log("Add user error: " . $e->getMessage());
        } catch (Exception $e) {
            setAlert('danger', "Error adding user: " . $e->getMessage());
            error_log("Add user error: " . $e->getMessage());
        }
    }
    
    // Handle update user
    if (isset($_POST['update_user'])) {
        try {
            $id = $_POST['user_id'];
            $student_id = !empty($_POST['student_id']) ? $_POST['student_id'] : null;
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $user_role = $_POST['user_role'];
            $firstname = trim($_POST['firstname']);
            $middlename = trim($_POST['middlename']);
            $lastname = trim($_POST['lastname']);
            $date_of_birth = $_POST['birth'];
            $age = (int)$_POST['age'];
            $contact_number = trim($_POST['contact']);
            $address = trim($_POST['default_address']);
            $strand_id = !empty($_POST['strand_id']) ? $_POST['strand_id'] : null;
            
            // Company fields for supervisors - will be stored in separate companies table
            $company_name = ($user_role === 'supervisor' && !empty($_POST['company_name'])) ? trim($_POST['company_name']) : null;
            $company_address = ($user_role === 'supervisor' && !empty($_POST['company_address'])) ? trim($_POST['company_address']) : null;
            $company_capacity = ($user_role === 'supervisor' && !empty($_POST['company_capacity'])) ? (int)$_POST['company_capacity'] : null;
            
            // Check if password is being updated
            $password_update = "";
            $params = [];
            $types = "";
            
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $password_update = ", password = ?";
                $params[] = $password;
                $types .= "s";
            }
            
            $sql = "UPDATE users SET 
                    student_id = ?, username = ?, email = ?, user_role = ?, 
                    firstname = ?, middlename = ?, lastname = ?, date_of_birth = ?, 
                    age = ?, contact_number = ?, address = ?, strand_id = ?
                    $password_update 
                    WHERE id = ?";
            
            $types = "issssssssissi" . $types . "i";
            $params = array_merge([
                $student_id, $username, $email, $user_role, 
                $firstname, $middlename, $lastname, $date_of_birth, 
                $age, $contact_number, $address, $strand_id, $id
            ], $params);
            
            $stmt = mysqli_prepare($conn, $sql);
            
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, $types, ...$params);
                mysqli_stmt_execute($stmt);
                
                // Update company data for supervisors
                if ($user_role === 'supervisor') {
                    if ($company_name) {
                        // Insert or update company
                        $companySql = "INSERT INTO companies (company_name, company_address, capacity, supervisor_id) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), company_address = VALUES(company_address), capacity = VALUES(capacity)";
                        $companyStmt = mysqli_prepare($conn, $companySql);
                        if ($companyStmt) {
                            mysqli_stmt_bind_param($companyStmt, "ssii", $company_name, $company_address, $company_capacity, $id);
                            mysqli_stmt_execute($companyStmt);
                            mysqli_stmt_close($companyStmt);
                        }
                    } else {
                        // Remove company if no name provided
                        $deleteCompanySql = "DELETE FROM companies WHERE supervisor_id = ?";
                        $deleteStmt = mysqli_prepare($conn, $deleteCompanySql);
                        if ($deleteStmt) {
                            mysqli_stmt_bind_param($deleteStmt, "i", $id);
                            mysqli_stmt_execute($deleteStmt);
                            mysqli_stmt_close($deleteStmt);
                        }
                    }
                }
                
                mysqli_stmt_close($stmt);
                setAlert('success', "User '{$firstname} {$lastname}' updated successfully!");
            } else {
                throw new Exception("Failed to prepare SQL statement");
            }
        } catch (mysqli_sql_exception $e) {
            // Handle specific database errors
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                if (strpos($e->getMessage(), 'student_id') !== false) {
                    setAlert('danger', "Error: Student ID already exists. Please use a different Student ID.");
                } elseif (strpos($e->getMessage(), 'username') !== false) {
                    setAlert('danger', "Error: Username already exists. Please choose a different username.");
                } elseif (strpos($e->getMessage(), 'email') !== false) {
                    setAlert('danger', "Error: Email already exists. Please use a different email address.");
                } else {
                    setAlert('danger', "Error: Duplicate entry. Please check your input.");
                }
            } else {
                setAlert('danger', "Database error: " . $e->getMessage());
            }
            error_log("Update user error: " . $e->getMessage());
        } catch (Exception $e) {
            setAlert('danger', "Error updating user: " . $e->getMessage());
            error_log("Update user error: " . $e->getMessage());
        }
    }
    
    // Handle delete user
    if (isset($_POST['delete_user'])) {
        $id = $_POST['user_id'];
        
        // Start transaction to handle foreign key constraints
        mysqli_begin_transaction($conn);
        
        try {
            // Delete related records first to avoid foreign key constraint errors
            
            // 1. Delete immersion_placements (as student, supervisor, or adviser)
            $stmt1 = mysqli_prepare($conn, "DELETE FROM immersion_placements WHERE student_id = ? OR supervisor_id = ? OR adviser_id = ?");
            mysqli_stmt_bind_param($stmt1, "iii", $id, $id, $id);
            mysqli_stmt_execute($stmt1);
            mysqli_stmt_close($stmt1);
            
            // 2. Delete work_immersion_evaluations
            $stmt2 = mysqli_prepare($conn, "DELETE FROM work_immersion_evaluations WHERE student_id = ? OR evaluator_id = ?");
            mysqli_stmt_bind_param($stmt2, "ii", $id, $id);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
            
            // 3. Delete immersion_portfolio
            $stmt3 = mysqli_prepare($conn, "DELETE FROM immersion_portfolio WHERE student_id = ?");
            mysqli_stmt_bind_param($stmt3, "i", $id);
            mysqli_stmt_execute($stmt3);
            mysqli_stmt_close($stmt3);
            
            // 4. Delete student_attendance
            $stmt4 = mysqli_prepare($conn, "DELETE FROM student_attendance WHERE student_id = ?");
            mysqli_stmt_bind_param($stmt4, "i", $id);
            mysqli_stmt_execute($stmt4);
            mysqli_stmt_close($stmt4);
            
            // 5. Finally delete the user
            $stmt5 = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
            mysqli_stmt_bind_param($stmt5, "i", $id);
            mysqli_stmt_execute($stmt5);
            mysqli_stmt_close($stmt5);
            
            // Commit the transaction
            mysqli_commit($conn);
            
            setAlert('success', "User and all related records deleted successfully!");
        } catch (Exception $e) {
            // Rollback on error
            mysqli_rollback($conn);
            setAlert('danger', "Error deleting user: " . $e->getMessage());
        }
    }
    
    // Handle inline update
    if (isset($_POST['inline_update'])) {
        $id = $_POST['id'];
        $field = $_POST['field'];
        $value = $_POST['value'];
        
        // Validate field to prevent SQL injection
        $allowed_fields = ['username', 'email', 'user_role', 'firstname', 'middlename', 'lastname', 'contact_number', 'address'];
        
        if (in_array($field, $allowed_fields)) {
            $sql = "UPDATE users SET $field = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "si", $value, $id);
                
                if (mysqli_stmt_execute($stmt)) {
                    echo json_encode(['success' => true]);
                    exit;
                } else {
                    echo json_encode(['success' => false, 'error' => mysqli_error($conn)]);
                    exit;
                }
                
                mysqli_stmt_close($stmt);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid field']);
            exit;
        }
    }
    
    // Handle reset password
    if (isset($_POST['reset_password'])) {
        $id = $_POST['user_id'];
        $new_password = $_POST['new_password'];
        
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET password = ?, temp_password = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssi", $hashed_password, $new_password, $id);
            
            if (mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => true, 'message' => 'Password reset successfully!']);
                exit;
            } else {
                echo json_encode(['success' => false, 'error' => mysqli_error($conn)]);
                exit;
            }
            
            mysqli_stmt_close($stmt);
        } else {
            echo json_encode(['success' => false, 'error' => 'Database error']);
            exit;
        }
    }
}

// ==========================
// BULK EMAIL CREDENTIALS HANDLER
// ==========================
if (isset($_POST['send_credentials'])) {
    $selected_users = $_POST['selected_users'] ?? [];
    
    if (empty($selected_users)) {
        $_SESSION['email_result'] = [
            'success' => 0,
            'errors' => 1,
            'messages' => ['No users selected for email sending.']
        ];
        header('Location: manage_users.php?email=error');
        exit();
    }
    
    // Load email configuration
    $config_file = __DIR__ . '/email_config.php';
    if (!file_exists($config_file)) {
        $_SESSION['email_result'] = [
            'success' => 0,
            'errors' => 1,
            'messages' => [
                'Email configuration file not found. Please copy email_config_template.php to email_config.php and configure your email settings.',
                'Instructions: 1) Copy email_config_template.php to email_config.php, 2) Update Gmail credentials in the new file.'
            ]
        ];
        header('Location: manage_users.php?email=error');
        exit();
    }
    
    $email_config = require $config_file;
    
    if (!$email_config['enable_email_sending']) {
        $_SESSION['email_result'] = [
            'success' => 0,
            'errors' => 1,
            'messages' => ['Email sending is currently disabled in configuration.']
        ];
        header('Location: manage_users.php?email=error');
        exit();
    }
    
    $success_count = 0;
    $error_count = 0;
    $error_messages = [];
    
    foreach ($selected_users as $user_id) {
        try {
            // Fetch user details
            $user_query = "SELECT id, username, email, firstname, lastname, user_role, 
                          created_at, temp_password FROM users WHERE id = ?";
            $stmt = $conn->prepare($user_query);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            
            if (!$user) {
                $error_count++;
                $error_messages[] = "User with ID $user_id not found.";
                continue;
            }
            
            if (empty($user['email'])) {
                $error_count++;
                $error_messages[] = "User " . $user['firstname'] . " " . $user['lastname'] . " has no email address.";
                continue;
            }
            
            // Generate temporary password if not exists
            $temp_password = $user['temp_password'] ?? strtolower($user['firstname']) . '.' . strtolower($user['lastname']);
            
            // Update user with temporary password if not already set
            if (!$user['temp_password']) {
                $hashed_temp = password_hash($temp_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password = ?, temp_password = ? WHERE id = ?");
                $update_stmt->bind_param('ssi', $hashed_temp, $temp_password, $user_id);
                $update_stmt->execute();
            }
            
            // Create PHPMailer instance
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
            $mail->addAddress($user['email'], $user['firstname'] . ' ' . $user['lastname']);
            
            // Content
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8'; // Fix character encoding for emojis
            $mail->Subject = $email_config['subject'];
            
            // Embed school logo as attachment
            $logo_path = '../../assets/images/school_logo.png';
            if (file_exists($logo_path)) {
                $mail->addEmbeddedImage($logo_path, 'school_logo', 'school_logo.png');
                $logo_src = 'cid:school_logo';
            } else {
                // Fallback if logo doesn't exist
                $logo_src = '';
            }
            
            // Create email template
            $email_body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background-color: #007bff; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                    .school-logo { width: 60px; height: 60px; margin-bottom: 10px; border-radius: 50%; border: 3px solid white; }
                    .content { background-color: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                    .credentials { background-color: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #007bff; }
                    .button { display: inline-block; background-color: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; margin: 10px 0; }
                    .warning { background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 15px 0; }
                    .footer { text-align: center; margin-top: 30px; color: #666; font-size: 14px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>" . 
                        ($logo_src ? "<img src='$logo_src' alt='School Logo' class='school-logo'>" : "<div style='font-size: 48px; margin-bottom: 10px;'>🎓</div>") . 
                        "<h1>Welcome to " . htmlspecialchars($email_config['school_name']) . "</h1>
                        <p>Your account has been created successfully!</p>
                    </div>
                    
                    <div class='content'>
                        <h2>Hello " . htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) . ",</h2>
                        
                        <p>Your account for the School Portal has been created. Below are your login credentials:</p>
                        
                        <div class='credentials'>
                            <h3>📋 Your Login Details</h3>
                            <p><strong>Username:</strong> " . htmlspecialchars($user['username']) . "</p>
                            <p><strong>Temporary Password:</strong> " . htmlspecialchars($temp_password) . "</p>
                            <p><strong>Account Type:</strong> " . ucfirst($user['user_role']) . "</p>
                        </div>
                        
                        <div class='warning'>
                            <h4>🔒 Important Security Notice</h4>
                            <p><strong>You MUST change your password immediately after your first login.</strong></p>
                            <p>This temporary password is only for initial access. For your security, please create a strong, unique password.</p>
                        </div>
                        
                        <h3>📝 Next Steps:</h3>
                        <ol>
                            <li>Visit the school portal website</li>
                            <li>Login with the credentials above</li>
                            <li><strong>Change your password immediately</strong></li>
                            <li>Complete your profile information</li>
                            <li>Upload a profile picture</li>
                        </ol>
                        
                        <p><a href='" . htmlspecialchars($email_config['portal_url']) . "' class='button'>🚀 Access Portal Now</a></p>
                        
                        <h3>📞 Need Help?</h3>
                        <p>If you encounter any issues or have questions, please contact the school administration.</p>
                        
                        <div class='footer'>
                            <p>This is an automated message. Please do not reply to this email.</p>
                            <p>© " . date('Y') . " " . htmlspecialchars($email_config['school_name']) . "</p>
                        </div>
                    </div>
                </div>
            </body>
            </html>";
            
            $mail->Body = $email_body;
            $mail->AltBody = "Welcome to " . $email_config['school_name'] . "!\n\n" .
                            "Your login credentials:\n" .
                            "Username: " . $user['username'] . "\n" .
                            "Temporary Password: " . $temp_password . "\n\n" .
                            "IMPORTANT: Please change your password immediately after login.\n\n" .
                            "Visit: " . $email_config['portal_url'] . "\n\n" .
                            "Contact administration if you need help.";
            
            $mail->send();
            $success_count++;
            
            // Clear the object for next iteration
            $mail->clearAddresses();
            $mail->clearAttachments();
            
        } catch (Exception $e) {
            $error_count++;
            $error_messages[] = "Failed to send email to " . ($user['email'] ?? 'unknown') . ": " . $e->getMessage();
        }
    }
    
    $_SESSION['email_result'] = [
        'success' => $success_count,
        'errors' => $error_count,
        'messages' => $error_messages
    ];
    
    header('Location: manage_users.php?email=sent');
    exit();
}

// Fetch all users including students and company information
$users = $conn->query("SELECT u.*, s.strand_name, c.company_name, c.company_address, c.capacity as company_capacity
                       FROM users u 
                       LEFT JOIN strands s ON u.strand_id = s.id 
                       LEFT JOIN companies c ON u.id = c.supervisor_id
                       ORDER BY user_role, lastname");

// Fetch user for editing
$edit_user = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $result = $conn->query("SELECT u.*, c.company_name, c.company_address, c.capacity as company_capacity 
                           FROM users u 
                           LEFT JOIN companies c ON u.id = c.supervisor_id 
                           WHERE u.id = $edit_id");
    $edit_user = $result->fetch_assoc();
}

// Reset strand result pointer for form dropdown
$strand_result->data_seek(0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Manage Users | School Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
     <style>
        .editable:hover {
            background-color: #f8f9fa;
            cursor: pointer;
        }
        .editing {
            background-color: #e9ecef;
        }
        .action-buttons {
            white-space: nowrap;
        }
        .stats-card {
            border-left: 4px solid;
        }
        .stats-card.primary {
            border-left-color: #007bff;
        }
        .stats-card.success {
            border-left-color: #28a745;
        }
        .stats-card.warning {
            border-left-color: #ffc107;
        }
        .stats-card.info {
            border-left-color: #17a2b8;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="main-content" id="mainContent">
        <!-- Main Content -->
        <main>
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">User Management</h1>
                </div>

                <!-- Stats Overview -->
                <div class="row mb-4">
                    <?php
                    // Fetch user statistics from database
                    $total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
                    
                    // Check if status column exists before using it
                    $status_check = $conn->query("SHOW COLUMNS FROM users LIKE 'status'");
                    if ($status_check->num_rows > 0) {
                        $active_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'")->fetch_assoc()['count'];
                        $pending_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'pending'")->fetch_assoc()['count'];
                    } else {
                        // If no status column, assume all users are active and none are pending
                        $active_users = $total_users;
                        $pending_users = 0;
                    }
                    
                    // Check if created_at column exists before using it
                    $created_check = $conn->query("SHOW COLUMNS FROM users LIKE 'created_at'");
                    if ($created_check->num_rows > 0) {
                        $new_users_monthly = $conn->query("
                            SELECT COUNT(*) as count 
                            FROM users 
                            WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) 
                            AND YEAR(created_at) = YEAR(CURRENT_DATE())
                        ")->fetch_assoc()['count'];
                    } else {
                        // If no created_at column, show 0 for new monthly users
                        $new_users_monthly = 0;
                    }
                    ?>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card primary h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            Total Users</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_users ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-people-fill fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card success h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            Active Users</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $active_users ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-person-check fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card warning h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            Pending</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $pending_users ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-clock-history fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card info h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                            New Users (Monthly)</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $new_users_monthly ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-person-plus fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Navigation Pills -->
                <div class="row mb-4">
                    <div class="col-12">
                        <ul class="nav nav-pills mb-3 justify-content-center" id="pills-tab" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?= !isset($_GET['edit']) ? 'active' : '' ?>" id="pills-add-user-tab" data-bs-toggle="pill" data-bs-target="#pills-add-user" type="button" role="tab" aria-controls="pills-add-user" aria-selected="true">
                                    <i class="bi bi-person-plus me-1"></i> <?= isset($_GET['edit']) ? 'Edit User' : 'Add User' ?>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="pills-bulk-tab" data-bs-toggle="pill" data-bs-target="#pills-bulk" type="button" role="tab" aria-controls="pills-bulk" aria-selected="false">
                                    <i class="bi bi-upload me-1"></i> Bulk Upload
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?= isset($_GET['edit']) ? 'active' : '' ?>" id="pills-users-tab" data-bs-toggle="pill" data-bs-target="#pills-users" type="button" role="tab" aria-controls="pills-users" aria-selected="false">
                                    <i class="bi bi-people-fill me-1"></i> Users Table
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>

                <?php displayAlert(); ?>

                <!-- Email Results Display -->
                <?php if (isset($_GET['email']) && isset($_SESSION['email_result'])): ?>
                <div class="alert alert-<?= $_SESSION['email_result']['errors'] > 0 ? 'warning' : 'success' ?> alert-dismissible fade show" role="alert">
                    <h5><i class="bi bi-envelope"></i> Email Delivery Results</h5>
                    <p><strong>Successfully sent:</strong> <?= $_SESSION['email_result']['success'] ?> emails</p>
                    <p><strong>Failed to send:</strong> <?= $_SESSION['email_result']['errors'] ?> emails</p>
                    
                    <?php if ($_SESSION['email_result']['errors'] > 0): ?>
                        <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#emailErrorDetails">
                            <i class="bi bi-exclamation-triangle"></i> Show Error Details
                        </button>
                        <div class="collapse mt-2" id="emailErrorDetails">
                            <?php foreach ($_SESSION['email_result']['messages'] as $error): ?>
                                <div class="text-danger small"><i class="bi bi-x-circle"></i> <?= htmlspecialchars($error) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php 
                unset($_SESSION['email_result']); 
                endif; 
                ?>

                <div class="tab-content" id="pills-tabContent">
                    <!-- Add/Edit User Card -->
                    <div class="tab-pane fade <?= !isset($_GET['edit']) ? 'show active' : '' ?>" id="pills-add-user" role="tabpanel" aria-labelledby="pills-add-user-tab">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="bi bi-person-plus me-2"></i><?= isset($_GET['edit']) ? 'Edit User' : 'Add New User' ?>
                                </div>
                                <button class="btn btn-sm btn-light" onclick="resetForm()">
                                    <i class="bi bi-arrow-repeat me-1"></i> Reset Form
                                </button>
                            </div>
                            <div class="card-body">
                                <form method="post" id="userForm">
                                    <?php if (isset($_GET['edit'])): ?>
                                        <input type="hidden" name="user_id" value="<?= $edit_user['id'] ?>">
                                    <?php endif; ?>
                                    
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">User Type <span class="text-danger">*</span></label>
                                                <select class="form-select" name="user_role" id="user_role" required onchange="toggleStrandField()">
                                                    <option value="" disabled <?= !isset($_GET['edit']) ? 'selected' : '' ?>>Select user type</option>    
                                                    <option value="admin" <?= (isset($_GET['edit']) && $edit_user['user_role'] == 'admin') ? 'selected' : '' ?>>Admin</option>
                                                    <option value="adviser" <?= (isset($_GET['edit']) && $edit_user['user_role'] == 'adviser') ? 'selected' : '' ?>>Adviser</option>
                                                    <option value="supervisor" <?= (isset($_GET['edit']) && $edit_user['user_role'] == 'supervisor') ? 'selected' : '' ?>>Supervisor</option>
                                                    <option value="student" <?= (isset($_GET['edit']) && $edit_user['user_role'] == 'student') ? 'selected' : '' ?>>Student</option>
                                                </select>
                                            </div>
                                            <div class="mb-3 d-none" id="student_id_field">
                                                <label class="form-label">Student ID</label>
                                                <input type="number" class="form-control" name="student_id" value="<?= isset($_GET['edit']) ? $edit_user['student_id'] : '' ?>">
                                            </div>
                                            <div class="mb-3 d-none" id="strand_field">
                                                <label class="form-label">Strand</label>
                                                <select class="form-select" name="strand_id">
                                                    <option value="">-- Select Strand --</option>
                                                    <?php while ($strand = $strand_result->fetch_assoc()): ?>
                                                        <option value="<?= $strand['id'] ?>" <?= (isset($_GET['edit']) && $edit_user['strand_id'] == $strand['id']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($strand['strand_name']) ?>
                                                        </option>
                                                    <?php endwhile; ?>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">First Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="firstname" value="<?= isset($_GET['edit']) ? $edit_user['firstname'] : '' ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Middle Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="middlename" value="<?= isset($_GET['edit']) ? $edit_user['middlename'] : '' ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="lastname" value="<?= isset($_GET['edit']) ? $edit_user['lastname'] : '' ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                                <input type="email" class="form-control" name="email" value="<?= isset($_GET['edit']) ? $edit_user['email'] : '' ?>" required>
                                                <div class="form-text" id="email-message"></div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                                                <div class="input-group mb-3">
                                                    <input type="date" class="form-control" name="birth" id="birthDate" value="<?= isset($_GET['edit']) ? $edit_user['date_of_birth'] : '' ?>" required>
                                                    <input type="number" class="form-control" name="age" id="ageField" value="<?= isset($_GET['edit']) ? $edit_user['age'] : '' ?>" required min="10" max="100" readonly placeholder="Age">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Address <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="default_address" value="<?= isset($_GET['edit']) ? $edit_user['address'] : '' ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Contact <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="contact" value="<?= isset($_GET['edit']) ? $edit_user['contact_number'] : '' ?>" required>
                                            </div>
                                            <div class="card bg-light p-3 mb-3">
                                                <h6 class="mb-3 text-dark">Account Credentials</h6>
                                                <div class="mb-3">
                                                    <label class="form-label">Username <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" name="username" value="<?= isset($_GET['edit']) ? $edit_user['username'] : '' ?>" <?= !isset($_GET['edit']) ? 'readonly' : '' ?> required autocomplete="off">
                                                    <div class="form-text" id="username-message"></div>
                                                </div>
                                                <div class="mb-3 password-field">
                                                    <label class="form-label"><?= isset($_GET['edit']) ? 'New Password' : 'Default Password' ?> <?= !isset($_GET['edit']) ? '<span class="text-danger">*</span>' : '' ?></label>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" name="password" id="generated_password" <?= !isset($_GET['edit']) ? 'readonly' : '' ?> autocomplete="off">
                                                        <button type="button" class="btn btn-outline-secondary" onclick="copyPassword()">
                                                            <i class="bi bi-clipboard"></i> Copy
                                                        </button>
                                                    </div>
                                                    <span class="password-toggle" onclick="togglePasswordVisibility()">
                                                        <i class="bi bi-eye"></i>
                                                    </span>
                                                    <?php if (isset($_GET['edit'])): ?>
                                                        <div class="form-text">Leave blank to keep current password</div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Company Information for Supervisors -->
                                    <div class="d-none" id="company_fields">
                                        <div class="card bg-info bg-opacity-10 p-3 mb-3">
                                            <h6 class="mb-3 text-info">Company Information</h6>
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label">Company Name <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" name="company_name" value="<?= isset($_GET['edit']) ? $edit_user['company_name'] : '' ?>" placeholder="e.g., JANDJE GENERAL MERCHANDISE">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Company Capacity</label>
                                                    <input type="number" class="form-control" name="company_capacity" value="<?= isset($_GET['edit']) ? $edit_user['company_capacity'] : '' ?>" min="1" placeholder="Max students">
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label">Company Address <span class="text-danger">*</span></label>
                                                    <textarea class="form-control" name="company_address" rows="2" placeholder="e.g., TAWOG, VALLADOLID, CARCAR CITY, CEBU"><?= isset($_GET['edit']) ? $edit_user['company_address'] : '' ?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <?php if (isset($_GET['edit'])): ?>
                                        <button type="submit" name="update_user" class="btn btn-primary">
                                            <i class="bi bi-save me-2"></i>Update User
                                        </button>
                                        <a href="?cancel" class="btn btn-outline-secondary ms-2">
                                            <i class="bi bi-x-circle me-2"></i>Cancel
                                        </a>
                                    <?php else: ?>
                                        <button type="submit" name="add_user" class="btn btn-primary">
                                            <i class="bi bi-save me-2"></i>Add User
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Bulk Upload Card -->
                    <div class="tab-pane fade" id="pills-bulk" role="tabpanel" aria-labelledby="pills-bulk-tab">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-success text-white">
                                <i class="bi bi-upload me-2"></i>Bulk User Upload
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12 text-center">
                                        <i class="bi bi-file-earmark-spreadsheet" style="font-size: 4rem; color: #28a745;"></i>
                                        <h5 class="mt-3 mb-3">Upload Multiple Users (Students, Advisers, Supervisors)</h5>
                                        <p class="text-muted mb-4">Click the button below to access the bulk upload page where you can download the template and upload user data.</p>
                                        <a href="/capstoneProject/pages/admin/bulk_upload_students.php" class="btn btn-success btn-lg">
                                            <i class="bi bi-box-arrow-up-right me-2"></i>Go to Bulk Upload Page
                                        </a>
                                        
                                        <div class="card bg-light mt-4">
                                            <div class="card-body text-start">
                                                <h6 class="card-title"><i class="bi bi-info-circle me-2"></i>What you can do:</h6>
                                                <ul class="small mb-0">
                                                    <li>Download the Excel template with all required fields</li>
                                                    <li>Upload students, advisers, and supervisors in one file</li>
                                                    <li>Automatic username and password generation (firstname.lastname)</li>
                                                    <li>Support for both date formats: MM/DD/YYYY or YYYY-MM-DD</li>
                                                    <li>Duplicate detection - safely upload the same file multiple times</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Users Table -->
                    <div class="tab-pane fade <?= isset($_GET['edit']) ? 'show active' : '' ?>" id="pills-users" role="tabpanel" aria-labelledby="pills-users-tab">
                        <div class="card shadow-sm">
                            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="bi bi-people-fill me-2"></i>Existing Users
                                </div>
                                <div class="d-flex">
                                    <input type="text" class="form-control form-control-sm me-2" placeholder="Search users..." id="searchInput">
                                    <button class="btn btn-sm btn-light">
                                        <i class="bi bi-filter"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <!-- Bulk Actions -->
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="selectAllUsers()">
                                            <i class="bi bi-check-all"></i> Select All
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearSelection()">
                                            <i class="bi bi-x-circle"></i> Clear Selection
                                        </button>
                                    </div>
                                    <div>
                                        <button type="button" class="btn btn-success btn-sm" onclick="sendCredentialsToSelected()" id="sendCredentialsBtn" disabled>
                                            <i class="bi bi-envelope"></i> Send Credentials to Selected
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover" id="usersTable">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>
                                                    <input type="checkbox" id="selectAllCheckbox" onchange="toggleAllUsers(this)">
                                                </th>
                                                <th>Name</th>
                                                <th>Username</th>
                                                <th>Email</th>
                                                <th>Role</th>
                                                <th>Strand</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            // Reset users result pointer
                                            $users->data_seek(0);
                                            while ($user = $users->fetch_assoc()): 
                                            ?>
                                            <tr>
                                                <td>
                                                    <input type="checkbox" class="user-checkbox" value="<?= $user['id'] ?>" 
                                                           data-email="<?= htmlspecialchars($user['email']) ?>"
                                                           onchange="updateSendButton()">
                                                </td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <?php 
                                                            $avatarPath = '/capstoneProject/uploads/avatars/' . $user['profile_picture'];
                                                            $avatarFile = '../../uploads/avatars/' . $user['profile_picture'];
                                                            $hasProfilePicture = !empty($user['profile_picture']) && 
                                                                               $user['profile_picture'] !== 'default.png' && 
                                                                               file_exists($avatarFile);
                                                            ?>
                                                            <?php if ($hasProfilePicture): ?>
                                                                <img src="<?= $avatarPath ?>" 
                                                                    alt="Profile Picture" class="rounded-circle me-2" width="36" height="36" 
                                                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                                                                <div class="rounded-circle me-2 d-none bg-secondary text-white d-flex align-items-center justify-content-center" 
                                                                     style="width: 36px; height: 36px; font-size: 18px;">
                                                                    <i class="bi bi-person-fill"></i>
                                                                </div>
                                                            <?php else: ?>
                                                                <div class="rounded-circle me-2 bg-secondary text-white d-flex align-items-center justify-content-center" 
                                                                     style="width: 36px; height: 36px; font-size: 18px;">
                                                                    <i class="bi bi-person-fill"></i>
                                                                </div>
                                                            <?php endif; ?>
                                                            <div>
                                                                <div class="fw-bold"><?= htmlspecialchars($user['lastname']) ?>, <?= htmlspecialchars($user['firstname']) ?></div>
                                                                <small class="text-muted">ID: <?= $user['id'] ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                <td class="editable" data-field="username" data-id="<?= $user['id'] ?>"><?= htmlspecialchars($user['username']) ?></td>
                                                <td class="editable" data-field="email" data-id="<?= $user['id'] ?>"><?= htmlspecialchars($user['email']) ?></td>
                                                <td>
                                                    <span class="badge bg-<?= 
                                                        $user['user_role'] === 'admin' ? 'danger' : 
                                                        ($user['user_role'] === 'adviser' ? 'primary' : 'warning') 
                                                    ?>"><?= ucfirst($user['user_role']) ?></span>
                                                </td>
                                                <td><?= htmlspecialchars($user['strand_name'] ?? '-') ?></td>
                                                <td>
                                                    <span class="badge bg-success">Active</span>
                                                </td>
                                                <td class="action-buttons">
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <a href="?edit=<?= $user['id'] ?>" class="btn btn-outline-primary" title="Edit" data-bs-toggle="tooltip">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </a>
                                                        <button class="btn btn-outline-info" title="View Details" data-bs-toggle="tooltip" 
                                                                onclick="viewUserDetails(<?= htmlspecialchars(json_encode($user)) ?>)">
                                                            <i class="bi bi-eye"></i>
                                                        </button>
                                                        <button class="btn btn-outline-warning" title="Reset Password" data-bs-toggle="tooltip" 
                                                                onclick="resetPassword(<?= $user['id'] ?>, '<?= htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) ?>')">
                                                            <i class="bi bi-key"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-outline-danger" title="Delete" data-bs-toggle="tooltip"
                                                                onclick="confirmDeleteUser(<?= $user['id'] ?>, '<?= htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) ?>')">
                                                            <i class="bi bi-trash"></i>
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
                    </div>
                </div>
        </main>
    </div>

    <!-- View User Details Modal -->
    <div class="modal fade" id="viewUserModal" tabindex="-1" aria-labelledby="viewUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="viewUserModalLabel">
                        <i class="bi bi-person-circle me-2"></i>User Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row" id="userDetailsContent">
                        <!-- User details will be populated here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
        
        // Initialize form based on edit mode
        <?php if (isset($_GET['edit']) && $edit_user): ?>
            toggleStrandField();
            document.getElementById('generated_password').value = '';
        <?php else: ?>
            const fnameInput = document.querySelector('input[name="firstname"]');
            const lnameInput = document.querySelector('input[name="lastname"]');
            const usernameInput = document.querySelector('input[name="username"]');
            const emailInput = document.querySelector('input[name="email"]');

            function showMessage(input, message, type) {
                let msgElem;
                if (input.name === "username") {
                    msgElem = document.getElementById("username-message");
                } else if (input.name === "email") {
                    msgElem = document.getElementById("email-message");
                } else {
                    msgElem = input.nextElementSibling;
                    if (!msgElem || !msgElem.classList.contains('form-text')) {
                        msgElem = document.createElement('div');
                        msgElem.className = 'form-text';
                        input.parentNode.appendChild(msgElem);
                    }
                }
                msgElem.textContent = message;
                msgElem.style.color = type === 'error' ? 'red' : 'green';
            }

            function checkField(type, value, input) {
                if (!value) {
                    showMessage(input, '', ''); // Clear message if empty
                    return;
                }
                fetch(`/capstoneProject/api/check_user.php?type=${type}&value=${encodeURIComponent(value)}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.exists) {
                            showMessage(input, `${type.charAt(0).toUpperCase() + type.slice(1)} already exists.`, 'error');
                        } else {
                            showMessage(input, `${type.charAt(0).toUpperCase() + type.slice(1)} is available.`, 'success');
                        }
                    });
            }

            function generateCredentials() {
                const fname = fnameInput.value.trim().toLowerCase();
                const lname = lnameInput.value.trim().toLowerCase();

                if (fname && lname) {
                    const username = `${fname}.${lname}`;
                    usernameInput.value = username;
                    document.getElementById('generated_password').value = username;
                    setTimeout(() => {
                        checkField('username', username, usernameInput);
                    }, 100); // slight delay to ensure DOM update
                } else {
                    showMessage(usernameInput, '', ''); // Clear message if fields are empty
                    usernameInput.value = '';
                    document.getElementById('generated_password').value = '';
                }
            }

            if (fnameInput && lnameInput) {
                fnameInput.addEventListener('input', generateCredentials);
                lnameInput.addEventListener('input', generateCredentials);
            }

            if (emailInput) {
                emailInput.addEventListener('input', function () {
                    checkField('email', emailInput.value.trim(), emailInput);
                });
            }
        <?php endif; ?>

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
        
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                const searchText = this.value.toLowerCase();
                const rows = document.querySelectorAll('#usersTable tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    if (text.includes(searchText)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }
        
        // Inline editing functionality
        const editableCells = document.querySelectorAll('.editable');
        editableCells.forEach(cell => {
            cell.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const field = this.getAttribute('data-field');
                const currentValue = this.textContent.trim();
                
                // Create input field
                const input = document.createElement('input');
                input.type = 'text';
                input.value = currentValue;
                input.className = 'form-control form-control-sm';
                
                // Replace cell content with input
                this.innerHTML = '';
                this.appendChild(input);
                this.classList.add('editing');
                input.focus();
                
                // Handle input submission
                const handleSubmit = function() {
                    const newValue = input.value.trim();
                    
                    if (newValue !== currentValue) {
                        // Send AJAX request to update the value
                        fetch('', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `inline_update=true&id=${id}&field=${field}&value=${encodeURIComponent(newValue)}`
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                cell.textContent = newValue;
                            } else {
                                alert('Error updating: ' + data.error);
                                cell.textContent = currentValue;
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            cell.textContent = currentValue;
                        });
                    } else {
                        cell.textContent = currentValue;
                    }
                    
                    cell.classList.remove('editing');
                };
                
                // Handle Enter key
                input.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        handleSubmit();
                    } else if (e.key === 'Escape') {
                        cell.textContent = currentValue;
                        cell.classList.remove('editing');
                    }
                });
                
                // Handle focus loss
                input.addEventListener('blur', handleSubmit);
            });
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
        document.getElementById('company_fields').classList.toggle('d-none', role !== 'supervisor');
        
        // Make company fields required/optional based on role
        const companyFields = document.querySelectorAll('#company_fields input[required], #company_fields textarea[required]');
        companyFields.forEach(field => {
            if (role === 'supervisor') {
                field.setAttribute('required', 'required');
            } else {
                field.removeAttribute('required');
            }
        });
    }
    
    function togglePasswordVisibility() {
        const passwordInput = document.getElementById('generated_password');
        const toggleIcon = document.querySelector('.password-toggle i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleIcon.classList.remove('bi-eye');
            toggleIcon.classList.add('bi-eye-slash');
        } else {
            passwordInput.type = 'text'; // Keep it as text since it's generated
            toggleIcon.classList.remove('bi-eye-slash');
            toggleIcon.classList.add('bi-eye');
        }
    }
    
    function resetForm() {
        document.getElementById('userForm').reset();
        document.getElementById('strand_field').classList.add('d-none');
        document.getElementById('student_id_field').classList.add('d-none');
        document.getElementById('company_fields').classList.add('d-none');
        document.getElementById('username-message').textContent = '';
        document.getElementById('email-message').textContent = '';
    }
    
    function resetPassword(userId, userName) {
        const newPassword = prompt(`Enter new password for ${userName}:`);
        if (newPassword !== null && newPassword !== "") {
            if (newPassword.length < 6) {
                alert("Password must be at least 6 characters long!");
                return;
            }
            
            // Send AJAX request to reset password
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `reset_password=true&user_id=${userId}&new_password=${encodeURIComponent(newPassword)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message || "Password reset successfully!");
                } else {
                    alert("Error resetting password: " + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert("Error resetting password: " + error.message);
            });
        }
    }
    
    function viewUserDetails(user) {
        const avatarPath = user.profile_picture && user.profile_picture !== 'default.png' 
            ? `/capstoneProject/uploads/avatars/${user.profile_picture}` 
            : '/capstoneProject/assets/images/default-avatar.png';
        
        const html = `
            <div class="col-md-4 text-center mb-3">
                <img src="${avatarPath}" class="rounded-circle mb-3" width="150" height="150" 
                     onerror="this.src='/capstoneProject/assets/images/default-avatar.png'">
                <h5>${user.firstname} ${user.middlename} ${user.lastname}</h5>
                <span class="badge bg-${
                    user.user_role === 'admin' ? 'danger' : 
                    (user.user_role === 'adviser' ? 'primary' : 
                    (user.user_role === 'supervisor' ? 'info' : 'warning'))
                }">${user.user_role.charAt(0).toUpperCase() + user.user_role.slice(1)}</span>
            </div>
            <div class="col-md-8">
                <table class="table table-bordered">
                    <tr>
                        <th width="40%">User ID</th>
                        <td>${user.id}</td>
                    </tr>
                    ${user.student_id ? `
                    <tr>
                        <th>Student ID</th>
                        <td>${user.student_id}</td>
                    </tr>` : ''}
                    <tr>
                        <th>Username</th>
                        <td>${user.username}</td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td><a href="mailto:${user.email}">${user.email}</a></td>
                    </tr>
                    <tr>
                        <th>Date of Birth</th>
                        <td>${user.date_of_birth || 'N/A'} (Age: ${user.age || 'N/A'})</td>
                    </tr>
                    <tr>
                        <th>Contact Number</th>
                        <td>${user.contact_number || 'N/A'}</td>
                    </tr>
                    <tr>
                        <th>Address</th>
                        <td>${user.address || 'N/A'}</td>
                    </tr>
                    ${user.strand_name ? `
                    <tr>
                        <th>Strand</th>
                        <td>${user.strand_name}</td>
                    </tr>` : ''}
                    ${user.company_name ? `
                    <tr>
                        <th>Company Name</th>
                        <td>${user.company_name}</td>
                    </tr>
                    <tr>
                        <th>Company Address</th>
                        <td>${user.company_address || 'N/A'}</td>
                    </tr>
                    <tr>
                        <th>Company Capacity</th>
                        <td>${user.company_capacity || 'N/A'} students</td>
                    </tr>` : ''}
                    ${user.created_at ? `
                    <tr>
                        <th>Account Created</th>
                        <td>${new Date(user.created_at).toLocaleDateString()}</td>
                    </tr>` : ''}
                </table>
            </div>
        `;
        
        document.getElementById('userDetailsContent').innerHTML = html;
        const modal = new bootstrap.Modal(document.getElementById('viewUserModal'));
        modal.show();
    }
    
    function confirmDeleteUser(userId, userName) {
        if (confirm(`⚠️ WARNING: Are you sure you want to delete ${userName}?\n\nThis will permanently delete:\n- User account\n- All immersion placements\n- All evaluations\n- All portfolio data\n- All attendance records\n\nThis action CANNOT be undone!`)) {
            // Create a form and submit
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const userIdInput = document.createElement('input');
            userIdInput.type = 'hidden';
            userIdInput.name = 'user_id';
            userIdInput.value = userId;
            form.appendChild(userIdInput);
            
            const deleteInput = document.createElement('input');
            deleteInput.type = 'hidden';
            deleteInput.name = 'delete_user';
            deleteInput.value = '1';
            form.appendChild(deleteInput);
            
            document.body.appendChild(form);
            form.submit();
        }
    }

    // ==========================
    // BULK EMAIL FUNCTIONS
    // ==========================
    
    function toggleAllUsers(checkbox) {
        const userCheckboxes = document.querySelectorAll('.user-checkbox');
        userCheckboxes.forEach(cb => {
            cb.checked = checkbox.checked;
        });
        updateSendButton();
    }
    
    function selectAllUsers() {
        const selectAllCheckbox = document.getElementById('selectAllCheckbox');
        const userCheckboxes = document.querySelectorAll('.user-checkbox');
        
        selectAllCheckbox.checked = true;
        userCheckboxes.forEach(cb => {
            cb.checked = true;
        });
        updateSendButton();
    }
    
    function clearSelection() {
        const selectAllCheckbox = document.getElementById('selectAllCheckbox');
        const userCheckboxes = document.querySelectorAll('.user-checkbox');
        
        selectAllCheckbox.checked = false;
        userCheckboxes.forEach(cb => {
            cb.checked = false;
        });
        updateSendButton();
    }
    
    function updateSendButton() {
        const checkedBoxes = document.querySelectorAll('.user-checkbox:checked');
        const sendButton = document.getElementById('sendCredentialsBtn');
        
        if (checkedBoxes.length > 0) {
            sendButton.disabled = false;
            sendButton.innerHTML = `<i class="bi bi-envelope"></i> Send Credentials to ${checkedBoxes.length} User(s)`;
        } else {
            sendButton.disabled = true;
            sendButton.innerHTML = '<i class="bi bi-envelope"></i> Send Credentials to Selected';
        }
        
        // Update select all checkbox state
        const allCheckboxes = document.querySelectorAll('.user-checkbox');
        const selectAllCheckbox = document.getElementById('selectAllCheckbox');
        
        if (checkedBoxes.length === 0) {
            selectAllCheckbox.indeterminate = false;
            selectAllCheckbox.checked = false;
        } else if (checkedBoxes.length === allCheckboxes.length) {
            selectAllCheckbox.indeterminate = false;
            selectAllCheckbox.checked = true;
        } else {
            selectAllCheckbox.indeterminate = true;
        }
    }
    
    function sendCredentialsToSelected() {
        const checkedBoxes = document.querySelectorAll('.user-checkbox:checked');
        
        if (checkedBoxes.length === 0) {
            alert('Please select at least one user to send credentials to.');
            return;
        }
        
        // Get selected user emails for confirmation
        const emails = Array.from(checkedBoxes).map(cb => cb.dataset.email);
        const emailList = emails.slice(0, 3).join(', ') + (emails.length > 3 ? ` and ${emails.length - 3} more` : '');
        
        if (confirm(`Are you sure you want to send login credentials to ${checkedBoxes.length} user(s)?\n\nEmails will be sent to: ${emailList}\n\nThis will include their username and temporary password.`)) {
            // Create and submit form
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            // Add action input
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'send_credentials';
            actionInput.value = '1';
            form.appendChild(actionInput);
            
            // Add selected user IDs
            checkedBoxes.forEach(checkbox => {
                const userInput = document.createElement('input');
                userInput.type = 'hidden';
                userInput.name = 'selected_users[]';
                userInput.value = checkbox.value;
                form.appendChild(userInput);
            });
            
            document.body.appendChild(form);
            
            // Show loading state
            const sendButton = document.getElementById('sendCredentialsBtn');
            const originalText = sendButton.innerHTML;
            sendButton.disabled = true;
            sendButton.innerHTML = '<i class="bi bi-hourglass-split"></i> Sending Emails...';
            
            form.submit();
        }
    }
    
    // Initialize checkbox states on page load
    document.addEventListener('DOMContentLoaded', function() {
        updateSendButton();
    });
    
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Hover-reveal sidebar logic
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    let sidebarTimeout;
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
    </script>
</body>
</html>