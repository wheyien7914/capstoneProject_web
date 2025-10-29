<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdviser();

$conn = getDBConnection();
$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($task_id > 0) {
    // Get task data
    $task_query = "SELECT * FROM strand_tasks WHERE id = $task_id";
    $task = $conn->query($task_query)->fetch_assoc();
    
    if ($task) {
        // Get sub-activities
        $sub_query = "SELECT * FROM task_sub_activities WHERE strand_task_id = $task_id ORDER BY display_order ASC";
        $sub_result = $conn->query($sub_query);
        
        $sub_activities = [];
        while ($sub = $sub_result->fetch_assoc()) {
            $sub_activities[] = $sub;
        }
        
        $task['sub_activities'] = $sub_activities;
        
        header('Content-Type: application/json');
        echo json_encode($task);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Task not found']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid task ID']);
}
?>
