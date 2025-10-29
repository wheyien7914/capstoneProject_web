<?php
header('Content-Type: application/json');
require_once '../includes/db.php';
$conn = getDBConnection();

$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

if(!$student_id){ 
    echo json_encode(['success'=>false,'message'=>'Missing student_id']); 
    exit; 
}

$stmt = $conn->prepare("SELECT id, firstname, middlename, lastname, profile_picture FROM users WHERE id = ? AND user_role = 'student' LIMIT 1");
$stmt->bind_param('i', $student_id);

if($stmt->execute()){
    $res = $stmt->get_result();
    if($row = $res->fetch_assoc()){
        echo json_encode(['success'=>true,'student'=>$row]);
    } else {
        echo json_encode(['success'=>false,'message'=>'Student not found']);
    }
} else {
    echo json_encode(['success'=>false,'message'=>'Query failed']);
}
?>