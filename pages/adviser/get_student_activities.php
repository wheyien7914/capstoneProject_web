<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
$conn = getDBConnection();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdviser();

$adviser_id = $_SESSION['user_id'];
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

// Verify that this student is assigned to this adviser
$verify_sql = "SELECT COUNT(*) as count FROM immersion_placements 
               WHERE student_id = ? AND adviser_id = ?";
$stmt = $conn->prepare($verify_sql);
$stmt->bind_param('ii', $student_id, $adviser_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if ($result['count'] == 0) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

// Get attendance records
$attendance_sql = "SELECT record_date, attendance_status, hours_worked, remarks,
                   morning_time_in, morning_time_out, morning_status,
                   afternoon_time_in, afternoon_time_out, afternoon_status
                   FROM student_attendance 
                   WHERE student_id = ? 
                   ORDER BY record_date DESC 
                   LIMIT 30";
$stmt = $conn->prepare($attendance_sql);
$stmt->bind_param('i', $student_id);
$stmt->execute();
$attendance = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get daily tasks from portfolio
$tasks_sql = "SELECT proper_activity_2_daily_tasks 
              FROM immersion_portfolio 
              WHERE student_id = ? 
              LIMIT 1";
$stmt = $conn->prepare($tasks_sql);
$stmt->bind_param('i', $student_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

$daily_tasks = [];
if ($result && !empty($result['proper_activity_2_daily_tasks'])) {
    $tasks_decoded = json_decode($result['proper_activity_2_daily_tasks'], true);
    // Database stores flat JSON array, not wrapped in 'rows'
    if ($tasks_decoded && is_array($tasks_decoded)) {
        $daily_tasks = $tasks_decoded;
    }
}

// Get weekly diary entries
$diary_sql = "SELECT diary_date, activities_performed, issues_problems, resolutions_done, status 
              FROM weekly_diary 
              WHERE student_id = ? 
              ORDER BY diary_date DESC 
              LIMIT 5";
$stmt = $conn->prepare($diary_sql);
$stmt->bind_param('i', $student_id);
$stmt->execute();
$diary = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'attendance' => $attendance,
    'daily_tasks' => $daily_tasks,
    'weekly_diary' => $diary
]);
?>
