<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
$conn = getDBConnection();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdviser();

header('Content-Type: application/json');

$adviser_id = $_SESSION['user_id'];
$record_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$record_id) {
    echo json_encode(['error' => 'Invalid record ID']);
    exit;
}

// Get attendance record with student and placement information
$sql = "SELECT sa.*, 
        u.firstname, u.lastname, u.student_id, u.contact_number,
        s.strand_name,
        sup.firstname as supervisor_fname, sup.lastname as supervisor_lname,
        c.company_name,
        p.status as placement_status
        FROM student_attendance sa
        INNER JOIN users u ON sa.student_id = u.id
        INNER JOIN immersion_placements p ON u.id = p.student_id
        LEFT JOIN strands s ON u.strand_id = s.id
        LEFT JOIN users sup ON p.supervisor_id = sup.id
        LEFT JOIN companies c ON sup.id = c.supervisor_id
        WHERE sa.id = ? AND p.adviser_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $record_id, $adviser_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['error' => 'Record not found or access denied']);
    exit;
}

$record = $result->fetch_assoc();

echo json_encode([
    'success' => true,
    'record' => $record
]);
