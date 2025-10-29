<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

// If it's a preflight OPTIONS request, send OK response
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Only POST method is allowed']);
    exit();
}

// Include database connection
require_once('../includes/db.php');

try {
    // Get the JSON POST data
    $jsonData = file_get_contents('php://input');
    $data = json_decode($jsonData);

    // Validate required fields
    if (!isset($data->username) || !isset($data->password)) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
        exit();
    }

    // Get database connection
    $conn = getDBConnection();

    // Prepare SQL statement to check user credentials
    $stmt = $conn->prepare("
        SELECT id, student_id, username, password, email, user_role, 
               firstname, middlename, lastname, strand_id, is_active
        FROM users 
        WHERE username = ? AND is_active = 1
    ");
    
    $stmt->bind_param("s", $data->username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // Verify user exists and password is correct
    if ($user && password_verify($data->password, $user['password'])) {
        // Update last login time
        $updateStmt = $conn->prepare("
            UPDATE users 
            SET last_login = CURRENT_TIMESTAMP 
            WHERE id = ?
        ");
        $updateStmt->bind_param("i", $user['id']);
        $updateStmt->execute();

        // Get strand name if user has strand_id
        $strandName = null;
        if ($user['strand_id']) {
            $strandStmt = $conn->prepare("SELECT strand_name FROM strands WHERE id = ?");
            $strandStmt->bind_param("i", $user['strand_id']);
            $strandStmt->execute();
            $strandResult = $strandStmt->get_result();
            $strand = $strandResult->fetch_assoc();
            $strandName = $strand ? $strand['strand_name'] : null;
            $strandStmt->close();
        }

        // Remove sensitive data before sending response
        unset($user['password']);
        $user['strand_name'] = $strandName;

        // Try to log successful login attempt, but don't fail if table doesn't exist
        try {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            // Convert IPv6 localhost to IPv4 for consistency
            if ($ip_address === '::1') {
                $ip_address = '127.0.0.1';
            }
            $logStmt = $conn->prepare("
                INSERT INTO login_logs (user_id, login_time, status, ip_address)
                VALUES (?, CURRENT_TIMESTAMP, 'success', ?)
            ");
            $logStmt->bind_param("is", $user['id'], $ip_address);
            $logStmt->execute();
            $logStmt->close();
        } catch (Exception $e) {
            // Silently continue if logging fails - it's not critical for login
            error_log("Failed to log successful login: " . $e->getMessage());
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'Login successful',
            'user' => $user
        ]);
    } else {
        // Try to log failed login attempt if user exists
        if ($user) {
            try {
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                // Convert IPv6 localhost to IPv4 for consistency
                if ($ip_address === '::1') {
                    $ip_address = '127.0.0.1';
                }
                $logStmt = $conn->prepare("
                    INSERT INTO login_logs (user_id, login_time, status, ip_address)
                    VALUES (?, CURRENT_TIMESTAMP, 'failed', ?)
                ");
                $logStmt->bind_param("is", $user['id'], $ip_address);
                $logStmt->execute();
                $logStmt->close();
            } catch (Exception $e) {
                // Silently continue if logging fails - it's not critical for login
                error_log("Failed to log failed login: " . $e->getMessage());
            }
        }

        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid credentials or inactive account'
        ]);
    }

    // Close statements and connection
    $stmt->close();
    if (isset($updateStmt)) $updateStmt->close();
    $conn->close();

} catch (Exception $e) {
    error_log("Login Error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'debug' => [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
}
?>
