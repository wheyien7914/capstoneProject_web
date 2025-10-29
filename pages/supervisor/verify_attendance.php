<?php
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require supervisor role
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'supervisor') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!isset($conn) || !$conn instanceof mysqli) { 
    $conn = getDBConnection(); 
}

$supervisor_id = $_SESSION['user_id'];

// Get JSON input
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit;
}

// Validate required fields
if (!isset($data['record_id']) || !isset($data['verification_status'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$record_id = intval($data['record_id']);
$verification_status = $data['verification_status'];
$remarks = $data['remarks'] ?? null;

// Validate verification status
if (!in_array($verification_status, ['Present', 'Absent'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid verification status']);
    exit;
}

try {
    // Verify the record belongs to a student under this supervisor
    $verify_stmt = $conn->prepare("
        SELECT sa.id 
        FROM student_attendance sa
        JOIN immersion_placements ip ON sa.student_id = ip.student_id
        WHERE sa.id = ? AND ip.supervisor_id = ? AND ip.status = 'active'
    ");
    $verify_stmt->bind_param('ii', $record_id, $supervisor_id);
    $verify_stmt->execute();
    $verify_result = $verify_stmt->get_result();
    
    if ($verify_result->num_rows === 0) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Record not found or access denied']);
        exit;
    }
    $verify_stmt->close();
    
    // Update the attendance record
    if ($verification_status === 'Absent') {
        // Mark absent and nullify all time records
        $update_stmt = $conn->prepare("
            UPDATE student_attendance 
            SET 
                supervisor_verification = ?,
                is_verified = 1,
                verified_by = ?,
                verified_at = NOW(),
                remarks = ?,
                attendance_status = 'Absent',
                morning_time_in = NULL,
                morning_time_out = NULL,
                morning_status = NULL,
                afternoon_time_in = NULL,
                afternoon_time_out = NULL,
                afternoon_status = NULL,
                hours_worked = 0
            WHERE id = ?
        ");
        
        $update_stmt->bind_param('sisi', $verification_status, $supervisor_id, $remarks, $record_id);
    } else {
        // Mark present and calculate final status based on shift statuses
        $update_stmt = $conn->prepare("
            UPDATE student_attendance 
            SET 
                supervisor_verification = ?,
                is_verified = 1,
                verified_by = ?,
                verified_at = NOW(),
                remarks = ?,
                attendance_status = CASE
                    WHEN morning_status = 'Late' OR afternoon_status = 'Late' THEN 'Late'
                    ELSE 'Present'
                END
            WHERE id = ?
        ");
        
        $update_stmt->bind_param('sisi', $verification_status, $supervisor_id, $remarks, $record_id);
    }
    
    if ($update_stmt->execute()) {
        if ($update_stmt->affected_rows > 0) {
            $update_stmt->close();
            echo json_encode([
                'success' => true,
                'message' => "Attendance marked as $verification_status"
            ]);
        } else {
            $update_stmt->close();
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Record not found']);
        }
    } else {
        throw new Exception('Failed to update attendance record');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>
