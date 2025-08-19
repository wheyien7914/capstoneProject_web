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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['student_file'])) {
            $file = $_FILES['student_file']['tmp_name'];

            try {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
                $worksheet = $spreadsheet->getActiveSheet();
                $rows = $worksheet->toArray();

                array_shift($rows); // remove header

                $successCount = 0;
                $errorCount = 0;
                $errors = [];

                $conn = getDBConnection();

                $strandCache = [];
                foreach ($rows as $row) {
                    if (count($row) < 7 || empty($row[0]) || empty($row[1]) || empty($row[3]) || empty($row[4]) || empty($row[5]) || empty($row[6])) {
                        $errorCount++;
                        $errors[] = "Missing required data in row: " . implode(', ', $row);
                        continue;
                    }

                    $strand_name = trim($row[6]);
                    if (isset($strandCache[$strand_name])) {
                        $strand_id = $strandCache[$strand_name];
                    } else {
                        $strand_stmt = $conn->prepare("SELECT id FROM strands WHERE strand_name = ?");
                        $strand_stmt->bind_param("s", $strand_name);
                        $strand_stmt->execute();
                        $strand_result = $strand_stmt->get_result();

                        if ($strand_result->num_rows === 0) {
                            $errorCount++;
                            $errors[] = "Invalid strand '{$strand_name}' in row: " . implode(', ', $row);
                            continue;
                        }

                        $strand_id = $strand_result->fetch_assoc()['id'];
                        $strandCache[$strand_name] = $strand_id; // cache it
                    }

                    $student_id = $row[0];
                    $firstname = strtolower(trim($row[1]));
                    $middlename = trim($row[2]);
                    $lastname = strtolower(trim($row[3]));
                    $date_of_birth = trim($row[4]);
                    $email = trim($row[5]);

                    // Generate unique username
                    $base_username = $firstname . '.' . $lastname;
                    $random_suffix = rand(1000, 9999);
                    $username = $base_username . $random_suffix;

                    // Generate default password
                    $raw_password = "#" . $base_username;
                    $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

                    // Calculate age
                    $dob = new DateTime($date_of_birth);
                    $today = new DateTime();
                    $age = $today->diff($dob)->y;

                    // Default values
                    $default_contact = 'N/A';
                    $default_address = 'N/A';

                    $stmt = $conn->prepare("INSERT INTO users 
                    (student_id, username, password, email, user_role, firstname, middlename, lastname, date_of_birth, age, contact_number, address, strand_id) 
                    VALUES (?, ?, ?, ?, 'student', ?, ?, ?, ?, ?, ?, ?, ?)");

                    if (!$stmt) {
                        $errorCount++;
                        $errors[] = "Prepare failed: " . $conn->error;
                        continue;
                    }

                    $stmt->bind_param("isssssssiisi", 
                    $student_id, $username, $hashed_password, $email, 
                    $firstname, $middlename, $lastname, $date_of_birth, $age, 
                    $default_contact, $default_address, $strand_id);

                    if ($stmt->execute()) {
                        $successCount++;
                    } else {
                        $errorCount++;
                        $errors[] = "Failed to insert student {$student_id}: " . $stmt->error;
                    }
                }

                $_SESSION['upload_result'] = [
                    'success' => $successCount,
                    'errors' => $errorCount,
                    'messages' => $errors
                ];

                header("Location: bulk_upload_students.php?result=1");
                exit();

            } catch (Exception $e) {
                $_SESSION['upload_error'] = "Error processing file: " . $e->getMessage();
                header("Location: bulk_upload_students.php?error=1");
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
    <title>Bulk Upload Students</title>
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

    <div class="container-fluid flex-grow-1">
        <div class="row">
            <!-- Sidebar Navigation -->
            <?php include __DIR__ . '/../../includes/navbar.php'; ?>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Bulk Upload Students</h1>
                </div>

                <!-- Display upload results -->
                <?php if (isset($_GET['result'])): ?>
                    <div class="alert alert-<?= $_SESSION['upload_result']['errors'] > 0 ? 'warning' : 'success' ?>">
                        <h5><i class="bi bi-upload"></i> Upload Results</h5>
                        <p>Successful uploads: <strong><?= $_SESSION['upload_result']['success'] ?></strong></p>
                        <p>Errors: <strong><?= $_SESSION['upload_result']['errors'] ?></strong></p>
                        
                        <?php if ($_SESSION['upload_result']['errors'] > 0): ?>
                            <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#errorDetails">
                                <i class="bi bi-exclamation-triangle"></i> Show Error Details
                            </button>
                            <div class="collapse mt-2 error-details" id="errorDetails">
                                <?php foreach ($_SESSION['upload_result']['messages'] as $error): ?>
                                    <div class="text-danger"><?= htmlspecialchars($error) ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($_SESSION['upload_result']['success'] > 0): ?>
                            <div class="mt-3">
                                <form method="post" class="d-inline">
                                    <button type="submit" name="download_accounts" class="btn btn-primary">
                                        <i class="bi bi-download"></i> Download Account Details (PDF)
                                    </button>
                                </form>
                                
                                <form method="post" class="d-inline ms-2">
                                    <button type="submit" name="send_emails" class="btn btn-success">
                                        <i class="bi bi-envelope"></i> Send Emails to Students
                                    </button>
                                </form>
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
                        <i class="bi bi-upload"></i> Upload Student Data
                    </div>
                    <div class="card-body">
                        <form method="post" enctype="multipart/form-data" onsubmit="return validateFile()">
                            <div class="mb-3">
                                <label class="form-label">Excel File</label>
                                <input type="file" class="form-control" name="student_file" id="student_file" accept=".xlsx,.xls,.csv" required>
                                <small class="text-muted">
                                    Required columns: Student ID, First Name, Middle Name, Last Name, Date of Birth, Email, Strand
                                </small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-upload"></i> Upload Students
                            </button>
                            <a href="/capstoneProject/assets/sample_students.xlsx" class="btn btn-outline-secondary ms-2">
                                <i class="bi bi-download"></i> Download Sample
                            </a>
                        </form>
                    </div>
                </div>
                
                <!-- Generated Accounts Table (visible after upload) -->
                <?php if (!empty($_SESSION['generated_accounts'])): ?>
                <div class="card shadow-sm">
                    <div class="card-header bg-info text-white">
                        <i class="bi bi-people-fill"></i> Generated Student Accounts
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover account-table">
                                <thead>
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Password</th>
                                        <th>Strand</th>
                                        <th>Email</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($_SESSION['generated_accounts']['accounts'] as $account): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($account['student_id']) ?></td>
                                        <td><?= htmlspecialchars($account['lastname']) ?>, <?= htmlspecialchars($account['firstname']) ?></td>
                                        <td><?= htmlspecialchars($account['username']) ?></td>
                                        <td><?= htmlspecialchars($account['password']) ?></td>
                                        <td><?= htmlspecialchars($account['strand']) ?></td>
                                        <td><?= htmlspecialchars($account['email']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-3">
                            <form method="post" class="d-inline">
                                <button type="submit" name="download_accounts" class="btn btn-primary">
                                    <i class="bi bi-download"></i> Download as PDF
                                </button>
                            </form>
                            
                            <form method="post" class="d-inline ms-2">
                                <button type="submit" name="send_emails" class="btn btn-success">
                                    <i class="bi bi-envelope"></i> Send Emails to All Students
                                </button>
                            </form>
                            
                            <div class="alert alert-warning mt-3">
                                <i class="bi bi-exclamation-triangle"></i> <strong>Important:</strong> 
                                Please instruct students to change their password and update their profile information after first login.
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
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