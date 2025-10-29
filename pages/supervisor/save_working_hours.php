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
$required_fields = ['schedule_name', 'morning_in', 'morning_out', 'afternoon_in', 'afternoon_out'];
foreach ($required_fields as $field) {
    if (!isset($data[$field]) || empty($data[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit;
    }
}

// Validate time format (HH:MM:SS)
$time_pattern = '/^([01]?[0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/';
$time_fields = ['morning_in', 'morning_out', 'afternoon_in', 'afternoon_out'];
foreach ($time_fields as $field) {
    if (!preg_match($time_pattern, $data[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Invalid time format for $field"]);
        exit;
    }
}

// Check if schedule exists for this supervisor
$check_stmt = $conn->prepare("
    SELECT id FROM working_hours_schedule 
    WHERE supervisor_id = ? AND is_active = 1
");
$check_stmt->bind_param('i', $supervisor_id);
$check_stmt->execute();
$result = $check_stmt->get_result();
$existing = $result->fetch_assoc();
$check_stmt->close();

try {
    if ($existing) {
        // Update existing schedule
        $update_stmt = $conn->prepare("
            UPDATE working_hours_schedule 
            SET schedule_name = ?,
                morning_in = ?,
                morning_out = ?,
                afternoon_in = ?,
                afternoon_out = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE supervisor_id = ? AND is_active = 1
        ");
        
        $update_stmt->bind_param(
            'sssssi',
            $data['schedule_name'],
            $data['morning_in'],
            $data['morning_out'],
            $data['afternoon_in'],
            $data['afternoon_out'],
            $supervisor_id
        );
        
        if ($update_stmt->execute()) {
            $update_stmt->close();
            echo json_encode([
                'success' => true,
                'message' => 'Working hours updated successfully'
            ]);
        } else {
            throw new Exception('Failed to update working hours');
        }
    } else {
        // Insert new schedule
        $insert_stmt = $conn->prepare("
            INSERT INTO working_hours_schedule 
            (supervisor_id, schedule_name, morning_in, morning_out, afternoon_in, afternoon_out, is_active)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        
        $insert_stmt->bind_param(
            'isssss',
            $supervisor_id,
            $data['schedule_name'],
            $data['morning_in'],
            $data['morning_out'],
            $data['afternoon_in'],
            $data['afternoon_out']
        );
        
        if ($insert_stmt->execute()) {
            $insert_stmt->close();
            echo json_encode([
                'success' => true,
                'message' => 'Working hours created successfully'
            ]);
        } else {
            throw new Exception('Failed to create working hours');
        }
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
