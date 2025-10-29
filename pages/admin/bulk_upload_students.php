<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_functions.php';
requireAdmin();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Pdf\Mpdf;

// ==========================
// TEMPLATE DOWNLOAD HANDLER
// ==========================
if (isset($_GET['download_template'])) {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Header row with all possible fields
    $headers = [
        "A1" => "User Role (student/adviser/supervisor)",
        "B1" => "Student ID (students only)",
        "C1" => "First Name",
        "D1" => "Middle Name",
        "E1" => "Last Name",
        "F1" => "Date of Birth (MM/DD/YYYY or YYYY-MM-DD)",
        "G1" => "Email",
        "H1" => "Contact Number",
        "I1" => "Address",
        "J1" => "Strand (students/advisers only)",
        "K1" => "Company Name (supervisors only)",
        "L1" => "Company Address (supervisors only)",
        "M1" => "Company Capacity (supervisors only)"
    ];

    foreach ($headers as $cell => $header) {
        $sheet->setCellValue($cell, $header);
    }

    // Auto-size columns
    foreach (range('A', 'M') as $columnID) {
        $sheet->getColumnDimension($columnID)->setAutoSize(true);
    }

    // Output as Excel
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="student_upload_template.xlsx"');
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
}

// ==========================
// EXISTING POST HANDLER
// ==========================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check for required PHP extensions only when uploading
    if (!extension_loaded('zip')) {
        $_SESSION['upload_result'] = [
            'success' => 0,
            'errors' => 1,
            'messages' => [
                'PHP Zip extension is not enabled. Please enable the zip extension in your XAMPP PHP configuration and restart Apache.',
                'Instructions: XAMPP Control Panel → Apache Config → PHP (php.ini) → Find ";extension=zip" → Remove semicolon → Restart Apache'
            ]
        ];
        header('Location: bulk_upload_students.php?result=error');
        exit();
    }
    if (isset($_FILES['student_file'])) {
        // Check file upload errors
        if ($_FILES['student_file']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['upload_result'] = [
                'success' => 0,
                'errors' => 1,
                'messages' => ['File upload failed. Please try again.']
            ];
            header('Location: bulk_upload_students.php?result=error');
            exit();
        }

        $file = $_FILES['student_file']['tmp_name'];
        
        // Validate file exists and is readable
        if (!file_exists($file) || !is_readable($file)) {
            $_SESSION['upload_result'] = [
                'success' => 0,
                'errors' => 1,
                'messages' => ['Uploaded file is not accessible. Please try again.']
            ];
            header('Location: bulk_upload_students.php?result=error');
            exit();
        }

        try {
            // Check if it's a valid Excel/CSV file
            $fileExtension = strtolower(pathinfo($_FILES['student_file']['name'], PATHINFO_EXTENSION));
            if (!in_array($fileExtension, ['xlsx', 'xls', 'csv'])) {
                throw new Exception('Invalid file format. Please upload .xlsx, .xls, or .csv files only.');
            }

            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

                array_shift($rows); // remove header

                $successCount = 0;
                $errorCount = 0;
                $errors = [];
                $generatedAccounts = []; // Store generated accounts

                $conn = getDBConnection();

                $strandCache = [];
                foreach ($rows as $rowIndex => $row) {
                    // Basic validation - check if row has data
                    if (empty($row) || count($row) < 7 || empty(trim($row[0] ?? ''))) {
                        continue; // Skip empty rows
                    }
                    
                    $user_role = strtolower(trim($row[0]));
                    
                    // Validate user role
                    if (!in_array($user_role, ['student', 'adviser', 'supervisor'])) {
                        $errorCount++;
                        $errors[] = "Invalid user role '{$user_role}' in row " . ($rowIndex + 2) . ". Must be: student, adviser, or supervisor";
                        continue;
                    }
                    
                    // Required fields for all roles (indices adjusted for new structure)
                    $student_id = ($user_role === 'student' && !empty($row[1])) ? trim($row[1]) : null;
                    $firstname = trim($row[2] ?? '');
                    $middlename = trim($row[3] ?? '');
                    $lastname = trim($row[4] ?? '');
                    $date_of_birth_raw = trim($row[5] ?? '');
                    $email = trim($row[6] ?? '');
                    $contact_number = trim($row[7] ?? 'N/A');
                    $address = trim($row[8] ?? 'N/A');
                    
                    // Conditional fields based on role
                    $strand_name = null;
                    $strand_id = null;
                    $company_name = null;
                    $company_address = null;
                    $company_capacity = null;
                    
                    // Validate required fields
                    if (empty($firstname) || empty($lastname) || empty($date_of_birth_raw) || empty($email)) {
                        $errorCount++;
                        $errors[] = "Missing required data (First Name, Last Name, Date of Birth, or Email) in row " . ($rowIndex + 2);
                        continue;
                    }
                    
                    // Process strand for students and advisers
                    if ($user_role === 'student' || $user_role === 'adviser') {
                        $strand_name = trim($row[9] ?? '');
                        
                        if (!empty($strand_name)) {
                            if (isset($strandCache[$strand_name])) {
                                $strand_id = $strandCache[$strand_name];
                            } else {
                                $strand_stmt = $conn->prepare("SELECT id FROM strands WHERE strand_name = ?");
                                $strand_stmt->bind_param("s", $strand_name);
                                $strand_stmt->execute();
                                $strand_result = $strand_stmt->get_result();

                                if ($strand_result->num_rows > 0) {
                                    $strand_id = $strand_result->fetch_assoc()['id'];
                                    $strandCache[$strand_name] = $strand_id;
                                } else {
                                    $errorCount++;
                                    $errors[] = "Invalid strand '{$strand_name}' in row " . ($rowIndex + 2);
                                    continue;
                                }
                                $strand_stmt->close();
                            }
                        }
                    }
                    
                    // Process company info for supervisors
                    if ($user_role === 'supervisor') {
                        $company_name = trim($row[10] ?? '');
                        $company_address = trim($row[11] ?? '');
                        $company_capacity = !empty($row[12]) ? (int)$row[12] : null;
                        
                        if (empty($company_name)) {
                            $errorCount++;
                            $errors[] = "Missing company name for supervisor in row " . ($rowIndex + 2);
                            continue;
                        }
                    }

                    // Convert date format - accept both MM/DD/YYYY and YYYY-MM-DD
                    $date_of_birth = $date_of_birth_raw;
                    
                    if (strpos($date_of_birth_raw, '/') !== false) {
                        $date_parts = explode('/', $date_of_birth_raw);
                        if (count($date_parts) === 3) {
                            if (strlen($date_parts[2]) === 4) {
                                $month = str_pad($date_parts[0], 2, '0', STR_PAD_LEFT);
                                $day = str_pad($date_parts[1], 2, '0', STR_PAD_LEFT);
                                $year = $date_parts[2];
                                $date_of_birth = $year . '-' . $month . '-' . $day;
                            }
                        }
                    }
                    
                    // Validate date format
                    $date_obj = DateTime::createFromFormat('Y-m-d', $date_of_birth);
                    if (!$date_obj) {
                        $errorCount++;
                        $errors[] = "Invalid date format '{$date_of_birth_raw}' in row " . ($rowIndex + 2) . ". Use MM/DD/YYYY or YYYY-MM-DD format.";
                        continue;
                    }

                    // Check if user already exists (by email, username, or student_id)
                    $duplicate_check = false;
                    
                    // Check by email (always unique)
                    $dup_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                    $dup_stmt->bind_param("s", $email);
                    $dup_stmt->execute();
                    if ($dup_stmt->get_result()->num_rows > 0) {
                        $duplicate_check = true;
                    }
                    $dup_stmt->close();
                    
                    // Check by student_id if provided (for students)
                    if (!$duplicate_check && $student_id !== null) {
                        $dup_stmt = $conn->prepare("SELECT id FROM users WHERE student_id = ?");
                        $dup_stmt->bind_param("i", $student_id);
                        $dup_stmt->execute();
                        if ($dup_stmt->get_result()->num_rows > 0) {
                            $duplicate_check = true;
                        }
                        $dup_stmt->close();
                    }
                    
                    // Skip this record if it already exists (no error, just skip silently)
                    if ($duplicate_check) {
                        continue; // Skip to next record
                    }

                    // Generate username: firstname.lastname (NO random numbers)
                    $username = strtolower($firstname) . '.' . strtolower($lastname);
                    
                    // Check if username already exists and make it unique if needed
                    $check_username = $username;
                    $username_counter = 1;
                    $username_exists = true;
                    
                    while ($username_exists) {
                        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
                        $check_stmt->bind_param("s", $check_username);
                        $check_stmt->execute();
                        $check_result = $check_stmt->get_result();
                        
                        if ($check_result->num_rows === 0) {
                            $username_exists = false;
                            $username = $check_username;
                        } else {
                            $check_username = strtolower($firstname) . '.' . strtolower($lastname) . $username_counter;
                            $username_counter++;
                        }
                        $check_stmt->close();
                    }

                    // Generate password: firstname.lastname (same as username)
                    $raw_password = strtolower($firstname) . '.' . strtolower($lastname);
                    $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

                    // Calculate age
                    $dob = new DateTime($date_of_birth);
                    $today = new DateTime();
                    $age = $today->diff($dob)->y;

                    // Prepare INSERT statement based on role
                    $stmt = $conn->prepare("INSERT INTO users 
                    (student_id, username, password, email, user_role, firstname, middlename, lastname, date_of_birth, age, contact_number, address, strand_id, temp_password) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                    if (!$stmt) {
                        $errorCount++;
                        $errors[] = "Database prepare failed for row " . ($rowIndex + 2) . ": " . $conn->error;
                        continue;
                    }

                    $stmt->bind_param("issssssssissis", 
                        $student_id, $username, $hashed_password, $email, $user_role,
                        $firstname, $middlename, $lastname, $date_of_birth, $age, 
                        $contact_number, $address, $strand_id, $raw_password);

                    if ($stmt->execute()) {
                        $user_id = $conn->insert_id;
                        
                        // Insert company data for supervisors
                        if ($user_role === 'supervisor' && $company_name) {
                            $companyStmt = $conn->prepare("INSERT INTO companies (company_name, company_address, capacity, supervisor_id) VALUES (?, ?, ?, ?)");
                            if ($companyStmt) {
                                $companyStmt->bind_param("ssii", $company_name, $company_address, $company_capacity, $user_id);
                                $companyStmt->execute();
                                $companyStmt->close();
                            }
                        }
                        
                        $successCount++;
                        
                        // Store generated account info
                        $accountInfo = [
                            'user_role' => ucfirst($user_role),
                            'username' => $username,
                            'password' => $raw_password,
                            'firstname' => $firstname,
                            'lastname' => $lastname,
                            'email' => $email
                        ];
                        
                        // Add conditional fields to account info
                        if ($user_role === 'student') {
                            $accountInfo['student_id'] = $student_id;
                            $accountInfo['strand'] = $strand_name ?? 'N/A';
                        } elseif ($user_role === 'adviser') {
                            $accountInfo['strand'] = $strand_name ?? 'N/A';
                        } elseif ($user_role === 'supervisor') {
                            $accountInfo['company'] = $company_name;
                        }
                        
                        $generatedAccounts[] = $accountInfo;
                    } else {
                        $errorCount++;
                        $errors[] = "Failed to insert {$user_role} (row " . ($rowIndex + 2) . "): " . $stmt->error;
                    }
                    $stmt->close();
                }

                $_SESSION['upload_result'] = [
                    'success' => $successCount,
                    'errors' => $errorCount,
                    'messages' => $errors
                ];
                
                // Store the generated accounts for PDF/download
                if ($successCount > 0) {
                    $_SESSION['generated_accounts'] = [
                        'accounts' => $generatedAccounts,
                        'timestamp' => date('Y-m-d H:i:s')
                    ];
                }

                header("Location: bulk_upload_students.php?result=1");
                exit();

            } catch (Exception $e) {
                // Handle all types of errors including ZipArchive issues
                $error_message = $e->getMessage();
                
                // Provide specific help for common issues
                if (strpos($error_message, 'ZipArchive') !== false) {
                    $error_message = "PHP Zip extension is not available. Please enable the zip extension in php.ini and restart Apache.";
                } elseif (strpos($error_message, 'File does not exist') !== false) {
                    $error_message = "The uploaded file could not be found. Please try uploading again.";
                } elseif (strpos($error_message, 'Invalid file format') !== false) {
                    $error_message = $error_message; // Use our custom message
                } else {
                    $error_message = "Error processing file: " . $error_message;
                }
                
                $_SESSION['upload_result'] = [
                    'success' => 0,
                    'errors' => 1,
                    'messages' => [$error_message]
                ];
                header("Location: bulk_upload_students.php?result=error");
                exit();
            }
                
        // Store the generated accounts for PDF/download
        $_SESSION['generated_accounts'] = [
            'accounts' => $generatedAccounts, // You'll need to collect these during processing
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    elseif (isset($_POST['download_accounts'])) {
        // Generate PDF with account information
        $accounts = $_SESSION['generated_accounts']['accounts'] ?? [];
        
        if (empty($accounts)) {
            $_SESSION['upload_error'] = "No accounts to download. Please upload students first.";
            header("Location: bulk_upload_students.php?error=1");
            exit();
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set headers
        $sheet->setCellValue('A1', 'Student ID');
        $sheet->setCellValue('B1', 'Username');
        $sheet->setCellValue('C1', 'Password');
        $sheet->setCellValue('D1', 'Strand');
        
        // Add data
        $row = 2;
        foreach ($accounts as $account) {
            $sheet->setCellValue('A'.$row, $account['student_id']);
            $sheet->setCellValue('B'.$row, $account['username']);
            $sheet->setCellValue('C'.$row, $account['password']);
            $sheet->setCellValue('D'.$row, $account['strand']);
            $row++;
        }
        
        // Create PDF
        $writer = new Mpdf($spreadsheet);
        
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment;filename="student_accounts_'.date('YmdHis').'.pdf"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit();
    }
    elseif (isset($_POST['send_emails'])) {
        // Email sending functionality
        $accounts = $_SESSION['generated_accounts']['accounts'] ?? [];
        
        if (empty($accounts)) {
            $_SESSION['upload_error'] = "No accounts to email. Please upload students first.";
            header("Location: bulk_upload_students.php?error=1");
            exit();
        }
        
        require __DIR__ . '/../../includes/mailer.php';
        
        $successCount = 0;
        $errorCount = 0;
        $errors = [];
        
        foreach ($accounts as $account) {
            try {
                $to = $account['email'];
                $subject = "Your Student Account Credentials";
                
                $message = "
                <html>
                <head>
                    <title>Your Student Account</title>
                </head>
                <body>
                    <h2>Welcome to Our School Portal</h2>
                    <p>Here are your login credentials:</p>
                    <table border='1'>
                        <tr><th>Student ID</th><td>{$account['student_id']}</td></tr>
                        <tr><th>Username</th><td>{$account['username']}</td></tr>
                        <tr><th>Password</th><td>{$account['password']}</td></tr>
                        <tr><th>Strand</th><td>{$account['strand']}</td></tr>
                    </table>
                    <p><strong>Important:</strong> You must change your password after first login.</p>
                    <p>Login at: <a href='".SITE_URL."'>".SITE_URL."</a></p>
                </body>
                </html>
                ";
                
                // Send email using your mailer function
                if (sendEmail($to, $subject, $message)) {
                    $successCount++;
                } else {
                    $errorCount++;
                    $errors[] = "Failed to send email to {$account['email']}";
                }
            } catch (Exception $e) {
                $errorCount++;
                $errors[] = "Error sending to {$account['email']}: " . $e->getMessage();
            }
        }
        
        $_SESSION['email_result'] = [
            'success' => $successCount,
            'errors' => $errorCount,
            'messages' => $errors
        ];
        
        header("Location: bulk_upload_students.php?email=1");
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Bulk Upload Users</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .error-details {
            max-height: 200px;
            overflow-y: auto;
        }
        .account-table {
            font-size: 0.9rem;
        }
        .account-table th {
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <div class="main-content" id="mainContent">
        <!-- Main Content -->
        <main>
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Bulk Upload Users (Students, Advisers, Supervisors)</h1>
            </div>

                <!-- Display upload results -->
                <?php if (isset($_GET['result'])): ?>
                    <div class="alert alert-<?= $_SESSION['upload_result']['success'] > 0 ? 'success' : 'info' ?>">
                        <h5><i class="bi bi-<?= $_SESSION['upload_result']['success'] > 0 ? 'check-circle' : 'info-circle' ?>"></i> Upload Results</h5>
                        
                        <?php if ($_SESSION['upload_result']['success'] > 0): ?>
                            <p class="mb-1"><i class="bi bi-check-circle-fill text-success"></i> <strong><?= $_SESSION['upload_result']['success'] ?></strong> new user(s) successfully added to the system!</p>
                        <?php else: ?>
                            <p class="mb-1"><i class="bi bi-info-circle-fill"></i> No new users were added from this file.</p>
                        <?php endif; ?>
                        
                        <?php if ($_SESSION['upload_result']['errors'] > 0): ?>
                            <p class="mb-1 text-warning"><i class="bi bi-exclamation-triangle"></i> <strong><?= $_SESSION['upload_result']['errors'] ?></strong> row(s) had issues and were skipped.</p>
                            <button class="btn btn-sm btn-outline-warning" type="button" data-bs-toggle="collapse" data-bs-target="#errorDetails">
                                <i class="bi bi-list-ul"></i> View Details
                            </button>
                            <div class="collapse mt-2 error-details" id="errorDetails">
                                <?php foreach ($_SESSION['upload_result']['messages'] as $error): ?>
                                    <div class="text-muted small"><i class="bi bi-dash"></i> <?= htmlspecialchars($error) ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($_SESSION['upload_result']['success'] == 0 && $_SESSION['upload_result']['errors'] == 0): ?>
                            <div class="alert alert-info mt-3 mb-0">
                                <i class="bi bi-info-circle"></i> <strong>Tip:</strong> All users in this file already exist in the system. Try uploading a file with new users.
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php unset($_SESSION['upload_result']); ?>
                <?php endif; ?>
                
                <!-- Display email results -->
                <?php if (isset($_GET['email'])): ?>
                    <div class="alert alert-<?= $_SESSION['email_result']['errors'] > 0 ? 'warning' : 'success' ?>">
                        <h5><i class="bi bi-envelope"></i> Email Results</h5>
                        <p>Emails sent successfully: <strong><?= $_SESSION['email_result']['success'] ?></strong></p>
                        <p>Failed to send: <strong><?= $_SESSION['email_result']['errors'] ?></strong></p>
                        
                        <?php if ($_SESSION['email_result']['errors'] > 0): ?>
                            <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#emailErrorDetails">
                                <i class="bi bi-exclamation-triangle"></i> Show Error Details
                            </button>
                            <div class="collapse mt-2 error-details" id="emailErrorDetails">
                                <?php foreach ($_SESSION['email_result']['messages'] as $error): ?>
                                    <div class="text-danger"><?= htmlspecialchars($error) ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php unset($_SESSION['email_result']); ?>
                <?php endif; ?>
                
                <!-- Display errors -->
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-octagon"></i> <?= htmlspecialchars($_SESSION['upload_error'] ?? 'An error occurred') ?>
                    </div>
                    <?php unset($_SESSION['upload_error']); ?>
                <?php endif; ?>
                
                <!-- Upload Form -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <i class="bi bi-upload"></i> Upload User Data (Students, Advisers, Supervisors)
                    </div>
                    <div class="card-body">
                        <form method="post" enctype="multipart/form-data" onsubmit="return validateFile()">
                            <div class="mb-3">
                                <label class="form-label">Excel File (Students, Advisers, Supervisors)</label>
                                <input type="file" class="form-control" name="student_file" id="student_file" accept=".xlsx,.xls,.csv" required>
                                <small class="text-muted">
                                    Upload students, advisers, or supervisors in one file.<br>
                                    Required columns: User Role, First Name, Last Name, Date of Birth, Email (see template for all fields)<br>
                                    <strong>Note:</strong> Username and password will be automatically generated as "firstname.lastname"
                                </small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-upload"></i> Upload Users
                            </button>
                                <a href="bulk_upload_students.php?download_template=1" class="btn btn-outline-secondary ms-2">
                                    <i class="bi bi-download"></i> Download Template
                                </a>
                        </form>
                    </div>
                </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function validateFile() {
            const fileInput = document.getElementById('student_file');
            const filePath = fileInput.value;
            const allowedExtensions = /(\.xlsx|\.xls|\.csv)$/i;
            
            if (!allowedExtensions.exec(filePath)) {
                alert('Please upload file having extensions .xlsx, .xls, or .csv only');
                fileInput.value = '';
                return false;
            }
            return true;
        }
    </script>
</body>
</html>