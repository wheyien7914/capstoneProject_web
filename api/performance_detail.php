<?php
header('Content-Type: application/json');
require_once '../includes/db.php';
$conn = getDBConnection();
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
if(!$student_id){ echo json_encode(['success'=>false,'message'=>'Missing student_id']); exit; }

// Basic student info
$studentStmt = $conn->prepare("SELECT u.id,u.firstname,u.lastname,u.student_id,u.strand_id,s.strand_name FROM users u LEFT JOIN strands s ON u.strand_id=s.id WHERE u.id=? AND u.user_role='student' LIMIT 1");
$studentStmt->bind_param('i',$student_id);
if(!$studentStmt->execute()){ echo json_encode(['success'=>false,'message'=>'Student query failed']); exit; }
$studentRes = $studentStmt->get_result();
if(!$student = $studentRes->fetch_assoc()){ echo json_encode(['success'=>false,'message'=>'Student not found']); exit; }

// Hours (attendance + adjustments) and placement / target
$hoursSql = "SELECT 
  (SELECT COALESCE(SUM(CASE WHEN a.attendance_status IN ('Present','Late') AND a.time_in IS NOT NULL AND a.time_out IS NOT NULL THEN TIME_TO_SEC(TIMEDIFF(a.time_out,a.time_in))/3600 ELSE 0 END),0) FROM student_attendance a WHERE a.student_id=?) AS rendered_hours,
  (SELECT COALESCE(SUM(CASE WHEN aha.adjustment_type='add' THEN hours WHEN aha.adjustment_type='subtract' THEN -hours END),0) FROM immersion_hour_adjustments aha WHERE aha.student_id=?) AS adjustments,
  p.target_hours AS placement_target_hours,
  s.target_hours AS strand_target_hours,
  c.company_name AS company_name,
  p.start_date,p.end_date
  FROM users u
  LEFT JOIN immersion_placements p ON p.student_id = u.id
  LEFT JOIN companies c ON c.supervisor_id = p.supervisor_id
  LEFT JOIN strands s ON s.id = u.strand_id
  WHERE u.id=? LIMIT 1";
$hs = $conn->prepare($hoursSql);
$hs->bind_param('iii',$student_id,$student_id,$student_id);
$hs->execute();
$hours = $hs->get_result()->fetch_assoc();

$rendered = (float)($hours['rendered_hours'] ?? 0);
$adjust = (float)($hours['adjustments'] ?? 0);
$total_hours = $rendered + $adjust;
$target = (int)($hours['placement_target_hours'] ?? ($hours['strand_target_hours'] ?? 80));
if($target <= 0) $target = 80;
$remaining = max(0,$target - $total_hours);
$hours_pct = $target>0 ? round(min(100, ($total_hours/$target)*100),1) : 0;

// Attendance stats (days present, absent, late)
$attStats = $conn->prepare("SELECT 
    SUM(CASE WHEN attendance_status='Present' THEN 1 ELSE 0 END) AS present_days,
    SUM(CASE WHEN attendance_status='Late' THEN 1 ELSE 0 END) AS late_days,
    SUM(CASE WHEN attendance_status='Absent' THEN 1 ELSE 0 END) AS absent_days,
    COUNT(*) AS total_records
    FROM student_attendance WHERE student_id=?");
$attStats->bind_param('i',$student_id);
$attStats->execute();
$attendance = $attStats->get_result()->fetch_assoc();

// Recent evaluations (last 5)
$evalStmt = $conn->prepare("SELECT id,evaluation_date,grade_equivalent,total_rating FROM work_immersion_evaluations WHERE student_id=? ORDER BY evaluation_date DESC, id DESC LIMIT 5");
$evalStmt->bind_param('i',$student_id);
$evalStmt->execute();
$evals = [];
$resE = $evalStmt->get_result();
while($row=$resE->fetch_assoc()) $evals[] = $row;

// Portfolio status
$portStmt = $conn->prepare("SELECT status, completion_percentage FROM immersion_portfolio WHERE student_id=? LIMIT 1");
$portStmt->bind_param('i',$student_id);
$portStmt->execute();
$portfolio = $portStmt->get_result()->fetch_assoc();

$response = [
  'success'=>true,
  'student'=>$student,
  'hours'=>[
    'rendered_hours'=>$rendered,
    'adjustments'=>$adjust,
    'total_hours'=>$total_hours,
    'target_hours'=>$target,
    'remaining_hours'=>$remaining,
    'progress_percent'=>$hours_pct,
    'company_name'=>$hours['company_name'] ?? null,
    'start_date'=>$hours['start_date'] ?? null,
    'end_date'=>$hours['end_date'] ?? null
  ],
  'attendance'=>$attendance,
  'evaluations'=>$evals,
  'portfolio'=>$portfolio
];

echo json_encode($response);
