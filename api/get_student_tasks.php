<?php
require_once '../includes/db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is a supervisor
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'supervisor') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$conn = getDBConnection();
$supervisor_id = $_SESSION['user_id'];
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

if (!$student_id) {
    echo json_encode(['success' => false, 'message' => 'Student ID is required']);
    exit;
}

try {
    // Verify this student is assigned to this supervisor
    $verify_query = "SELECT COUNT(*) as count FROM immersion_placements 
                     WHERE student_id = $student_id AND supervisor_id = $supervisor_id";
    $verify_result = $conn->query($verify_query);
    $is_authorized = $verify_result->fetch_assoc()['count'] > 0;
    
    if (!$is_authorized) {
        echo json_encode(['success' => false, 'message' => 'Student not assigned to you']);
        exit;
    }
    
    // Get student information including immersion details
    $student_info_query = "SELECT 
        CONCAT(u.firstname, ' ', u.lastname) as name,
        '' as grade_section,
        'Can-asujan National High School' as school,
        c.company_name as immersion_site,
        'TECHNICAL VOCATIONAL LIVELIHOOD' as track,
        s.strand_name as strand,
        CONCAT(DATE_FORMAT(ip.start_date, '%M %d, %Y'), ' to ', DATE_FORMAT(ip.end_date, '%M %d, %Y')) as duration,
        CONCAT(sup.firstname, ' ', sup.lastname) as focal_person,
        sup.contact_number as focal_person_contact,
        CONCAT(adv.firstname, ' ', adv.lastname) as teacher,
        adv.contact_number as teacher_contact
        FROM users u
        LEFT JOIN strands s ON u.strand_id = s.id
        LEFT JOIN immersion_placements ip ON u.id = ip.student_id
        LEFT JOIN companies c ON ip.supervisor_id = c.supervisor_id
        LEFT JOIN users sup ON ip.supervisor_id = sup.id
        LEFT JOIN users adv ON ip.adviser_id = adv.id
        WHERE u.id = $student_id";
    
    $student_info_result = $conn->query($student_info_query);
    $student_info = $student_info_result->fetch_assoc();
    
    // Get student's strand tasks and progress
    $tasks_query = "SELECT 
        st.competency,
        st.task_activity,
        COALESCE(stt.time_allotment, '') as time_allotment,
        COALESCE(stt.actual_schedule, '') as actual_schedule,
        COALESCE(stt.remarks, '') as remarks,
        COALESCE(stt.status, 'not_started') as status
        FROM strand_tasks st
        LEFT JOIN student_task_tracking stt ON st.id = stt.strand_task_id AND stt.student_id = $student_id
        WHERE st.strand_id = (SELECT strand_id FROM users WHERE id = $student_id) 
        AND st.is_active = 1
        ORDER BY st.id ASC";
    
    $tasks_result = $conn->query($tasks_query);
    $tasks = [];
    
    while ($task = $tasks_result->fetch_assoc()) {
        $tasks[] = $task;
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'studentInfo' => $student_info ?: [
                'name' => '',
                'grade_section' => '',
                'school' => 'Can-asujan National High School',
                'immersion_site' => '',
                'track' => 'TECHNICAL VOCATIONAL LIVELIHOOD',
                'strand' => '',
                'duration' => '',
                'focal_person' => '',
                'focal_contact' => '',
                'teacher' => 'BEA A. GANTUANGKO',
                'teacher_contact' => ''
            ],
            'tasks' => $tasks
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>