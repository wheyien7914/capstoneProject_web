<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
$conn = getDBConnection();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdviser();

// Get adviser information first
$adviser_id = $_SESSION['user_id'];
$adviser_info = $conn->query("SELECT * FROM users WHERE id = $adviser_id")->fetch_assoc();
$adviser_strand_id = $adviser_info['strand_id'] ?? null;

// Filter by date range
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'attendance';
$quick_filter = isset($_GET['quick_filter']) ? $_GET['quick_filter'] : '';

// Apply quick filter presets BEFORE default month logic
if ($quick_filter === 'this_month') {
    $date_from = date('Y-m-01');
    $date_to = date('Y-m-t');
} elseif ($quick_filter === 'last_month') {
    $date_from = date('Y-m-01', strtotime('first day of last month'));
    $date_to = date('Y-m-t', strtotime('last day of last month'));
} elseif ($quick_filter === 'this_quarter') {
    $currentMonth = (int)date('n');
    $quarterStartMonth = (int)(floor(($currentMonth - 1) / 3) * 3) + 1; // 1,4,7,10
    $date_from = date('Y-') . str_pad($quarterStartMonth,2,'0',STR_PAD_LEFT) . '-01';
    $date_to = date('Y-m-t', strtotime($date_from . ' +2 months'));
}

// Set default date range to current month only if still blank after quick filter
if (!$date_from && !$date_to) {
    $date_from = date('Y-m-01');
    $date_to = date('Y-m-t');
}

// Check if adviser has a strand assigned
if (!$adviser_strand_id) {
    $report = [];
    $total_students = 0;
    $total_days_sum = 0;
    $present_sum = 0;
    $absent_sum = 0;
    $late_sum = 0;
} else {
    // Build report query based on report type
    $additional_fields = "";
    $additional_joins = "";
    
    // Add fields based on report type
    if ($report_type === 'performance') {
        $additional_fields = ", 
            AVG(we.productivity_rating) as avg_productivity,
            AVG(we.cooperation_rating) as avg_cooperation,
            AVG(we.follow_instructions_rating) as avg_follow_instructions,
            AVG(we.quality_work_rating) as avg_quality_work,
            AVG((we.productivity_rating + we.cooperation_rating + we.follow_instructions_rating + we.quality_work_rating)/4) as overall_performance,
            (CASE WHEN ip.proper_activity_1_activities_performed IS NOT NULL AND ip.proper_activity_1_activities_performed != '[]' THEN 1 ELSE 0 END) as has_activity1,
            (CASE WHEN ip.proper_activity_2_daily_tasks IS NOT NULL AND ip.proper_activity_2_daily_tasks != '[]' THEN 1 ELSE 0 END) as has_activity2,
            COUNT(DISTINCT CASE WHEN st.status = 'completed' THEN st.id END) as completed_tasks,
            COUNT(DISTINCT st.id) as total_tasks";
        $additional_joins = " LEFT JOIN work_immersion_evaluations we ON u.id = we.student_id
            LEFT JOIN immersion_portfolio ip ON u.id = ip.student_id
                LEFT JOIN student_task_tracking st ON u.id = st.student_id";
        if ($date_from && $date_to) {
            $additional_joins .= " AND we.evaluation_date BETWEEN '$date_from' AND '$date_to'";
        }
    } elseif ($report_type === 'summary') {
        $additional_fields = ", 
            COUNT(DISTINCT wd.id) as diary_entries,
            (CASE WHEN ip.id IS NOT NULL THEN 1 ELSE 0 END) as has_portfolio,
            (CASE WHEN ip.proper_activity_1_activities_performed IS NOT NULL AND ip.proper_activity_1_activities_performed != '[]' THEN 1 ELSE 0 END) as has_activity1,
            (CASE WHEN ip.proper_activity_2_daily_tasks IS NOT NULL AND ip.proper_activity_2_daily_tasks != '[]' THEN 1 ELSE 0 END) as has_activity2";
        $additional_joins = " 
            LEFT JOIN weekly_diary wd ON u.id = wd.student_id AND wd.diary_date BETWEEN '$date_from' AND '$date_to'
            LEFT JOIN immersion_portfolio ip ON u.id = ip.student_id";
    }
    
    $sql = "SELECT u.id, u.student_id, u.firstname, u.lastname, s.strand_name,
            c.company_name, c.company_address,
            p.start_date, p.end_date, p.status as placement_status,
            COUNT(sa.id) AS total_days,
            SUM(sa.attendance_status='Present') AS present_days,
            SUM(sa.attendance_status='Absent') AS absent_days,
            SUM(sa.attendance_status='Late') AS late_days,
            SUM(sa.hours_worked) AS rendered_hours,
            s.target_hours" . $additional_fields . "
            FROM users u
            INNER JOIN immersion_placements p ON u.id = p.student_id
            LEFT JOIN strands s ON u.strand_id = s.id
            LEFT JOIN users sup ON p.supervisor_id = sup.id
            LEFT JOIN companies c ON sup.id = c.supervisor_id
            LEFT JOIN student_attendance sa ON u.id = sa.student_id" . $additional_joins;

    $where = " WHERE u.user_role = 'student' AND p.adviser_id = ?";
    $params = [$adviser_id];
    $types = 'i';

    if ($date_from && $date_to) {
        $where .= " AND (sa.record_date BETWEEN ? AND ? OR sa.record_date IS NULL)";
        $params[] = $date_from;
        $params[] = $date_to;
        $types .= 'ss';
    }

    $sql .= $where . " GROUP BY u.id, p.id ORDER BY u.lastname, u.firstname";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $report = $stmt->get_result();
}

// Calculate summary statistics
$total_students = 0;
$total_days_sum = 0;
$present_sum = 0;
$absent_sum = 0;
$late_sum = 0;

if ($report && $report->num_rows > 0) {
    $total_students = $report->num_rows;
    $report->data_seek(0);
    while ($row = $report->fetch_assoc()) {
        $total_days_sum += $row['total_days'];
        $present_sum += $row['present_days'];
        $absent_sum += $row['absent_days'];
        $late_sum += $row['late_days'];
    }
    $report->data_seek(0); // Reset pointer
}

// Get strand information for title
$strand_info = null;
if ($adviser_strand_id) {
    $strand_info = $conn->query("SELECT * FROM strands WHERE id = $adviser_strand_id")->fetch_assoc();
}

// Export to CSV
if (isset($_GET['download']) && $_GET['download'] == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename=immersion_report_' . $report_type . '.csv');
    
    // Dynamic headers based on report type
    if ($report_type === 'performance') {
        echo "Student ID,Name,Strand,Company,Placement Status,Total Days,Present,Absent,Late,Attendance Rate,Rendered Hours,Productivity,Cooperation,Follow Instructions,Quality Work,Overall Performance,Activity 1 Submitted,Activity 2 Submitted,Completed Tasks,Total Tasks,Task Completion Rate\n";
    } elseif ($report_type === 'summary') {
        echo "Student ID,Name,Strand,Company,Placement Status,Total Days,Present,Absent,Late,Attendance Rate,Rendered Hours,Diary Entries,Has Portfolio,Activity 1 Submitted,Activity 2 Submitted\n";
    } else {
        echo "Student ID,Name,Strand,Company,Placement Status,Total Days,Present,Absent,Late,Attendance Rate,Rendered Hours\n";
    }
    
    if ($report && $report->num_rows > 0) {
        $report->data_seek(0);
        while ($row = $report->fetch_assoc()) {
            $attendance_rate = $row['total_days'] > 0 ? round(($row['present_days'] / $row['total_days']) * 100, 2) : 0;
            $rendered_hours = round($row['rendered_hours'] ?? 0, 2);
            
            $basic_data = "\"{$row['student_id']}\",\"{$row['lastname']}, {$row['firstname']}\",\"{$row['strand_name']}\",\"{$row['company_name']}\",\"{$row['placement_status']}\",{$row['total_days']},{$row['present_days']},{$row['absent_days']},{$row['late_days']},{$attendance_rate}%,{$rendered_hours}";
            
            if ($report_type === 'performance') {
                $productivity = round($row['avg_productivity'] ?? 0, 1);
                $cooperation = round($row['avg_cooperation'] ?? 0, 1);
                $follow_instructions = round($row['avg_follow_instructions'] ?? 0, 1);
                $quality_work = round($row['avg_quality_work'] ?? 0, 1);
                $overall = round($row['overall_performance'] ?? 0, 1);
                $activity1 = $row['has_activity1'] ? 'Yes' : 'No';
                $activity2 = $row['has_activity2'] ? 'Yes' : 'No';
                $completed_tasks = $row['completed_tasks'] ?? 0;
                $total_tasks = $row['total_tasks'] ?? 0;
                $task_rate = $total_tasks > 0 ? round(($completed_tasks / $total_tasks) * 100, 1) : 0;
                echo $basic_data . ",{$productivity},{$cooperation},{$follow_instructions},{$quality_work},{$overall},{$activity1},{$activity2},{$completed_tasks},{$total_tasks},{$task_rate}%\n";
            } elseif ($report_type === 'summary') {
                $diary_entries = $row['diary_entries'] ?? 0;
                $has_portfolio = $row['has_portfolio'] ? 'Yes' : 'No';
                $activity1 = $row['has_activity1'] ? 'Yes' : 'No';
                $activity2 = $row['has_activity2'] ? 'Yes' : 'No';
                echo $basic_data . ",{$diary_entries},{$has_portfolio},{$activity1},{$activity2}\n";
            } else {
                echo $basic_data . "\n";
            }
        }
    }
    exit;
}

// Excel (XLSX) detailed export for adviser's strand
if (isset($_GET['download']) && $_GET['download'] == 'excel') {
    // Attempt to include composer autoloader if classes not already loaded
    if (!class_exists('PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
        $autoloadPath = realpath(__DIR__ . '/../../vendor/autoload.php');
        if ($autoloadPath && file_exists($autoloadPath)) {
            require_once $autoloadPath;
        }
    }
    if (!class_exists('PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
        header('Content-Type: text/plain');
        echo "PhpSpreadsheet not installed. Run 'composer require phpoffice/phpspreadsheet'."; exit;
    }

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle(ucfirst($report_type) . ' Report');

    // Dynamic headers based on report type
    if ($report_type === 'performance') {
        $headers = [
            'A1'=>'Student ID','B1'=>'Name','C1'=>'Strand','D1'=>'Present Days','E1'=>'Late Days','F1'=>'Absent Days','G1'=>'Total Attendance Records','H1'=>'Attendance Rate %',
            'I1'=>'Rendered Hours','J1'=>'Target Hours','K1'=>'Remaining Hours','L1'=>'Company','M1'=>'Company Address','N1'=>'Placement Status','O1'=>'Start Date','P1'=>'End Date',
            'Q1'=>'Productivity Avg','R1'=>'Cooperation Avg','S1'=>'Follow Instructions Avg','T1'=>'Quality Work Avg','U1'=>'Overall Performance','V1'=>'Activity 1 Submitted','W1'=>'Activity 2 Submitted','X1'=>'Absent Dates'
        ];
        $lastCol = 'X';
    } elseif ($report_type === 'summary') {
        $headers = [
            'A1'=>'Student ID','B1'=>'Name','C1'=>'Strand','D1'=>'Present Days','E1'=>'Late Days','F1'=>'Absent Days','G1'=>'Total Attendance Records','H1'=>'Attendance Rate %',
            'I1'=>'Rendered Hours','J1'=>'Target Hours','K1'=>'Remaining Hours','L1'=>'Company','M1'=>'Company Address','N1'=>'Placement Status','O1'=>'Start Date','P1'=>'End Date',
            'Q1'=>'Diary Entries','R1'=>'Has Portfolio','S1'=>'Activity 1 Submitted','T1'=>'Activity 2 Submitted','U1'=>'Absent Dates'
        ];
        $lastCol = 'U';
    } else { // attendance
        $headers = [
            'A1'=>'Student ID','B1'=>'Name','C1'=>'Strand','D1'=>'Present Days','E1'=>'Late Days','F1'=>'Absent Days','G1'=>'Total Attendance Records','H1'=>'Attendance Rate %',
            'I1'=>'Rendered Hours','J1'=>'Target Hours','K1'=>'Remaining Hours','L1'=>'Company','M1'=>'Company Address','N1'=>'Placement Status','O1'=>'Start Date','P1'=>'End Date','Q1'=>'Absent Dates'
        ];
        $lastCol = 'Q';
    }
    
    foreach($headers as $cell=>$text){ $sheet->setCellValue($cell,$text); }
    $sheet->getStyle('A1:' . $lastCol . '1')->getFont()->setBold(true);
    $sheet->freezePane('A2');

    // Rebuild student list for assigned students only with report-specific fields
    $studentSql = "SELECT u.id, u.student_id, u.firstname, u.lastname, s.strand_name, s.target_hours,
        c.company_name, c.company_address, p.start_date, p.end_date, p.status as placement_status";
    
    if ($report_type === 'performance') {
        $studentSql .= ", AVG(we.productivity_rating) as avg_productivity, AVG(we.cooperation_rating) as avg_cooperation, 
                          AVG(we.follow_instructions_rating) as avg_follow_instructions, AVG(we.quality_work_rating) as avg_quality_work,
                          AVG((we.productivity_rating + we.cooperation_rating + we.follow_instructions_rating + we.quality_work_rating)/4) as overall_performance,
                          (CASE WHEN ip.proper_activity_1_activities_performed IS NOT NULL AND ip.proper_activity_1_activities_performed != '[]' THEN 1 ELSE 0 END) as has_activity1,
                          (CASE WHEN ip.proper_activity_2_daily_tasks IS NOT NULL AND ip.proper_activity_2_daily_tasks != '[]' THEN 1 ELSE 0 END) as has_activity2,
                          COUNT(DISTINCT CASE WHEN st.status = 'completed' THEN st.id END) as completed_tasks,
                          COUNT(DISTINCT st.id) as total_tasks";
    } elseif ($report_type === 'summary') {
        $studentSql .= ", COUNT(DISTINCT wd.id) as diary_entries, (CASE WHEN ip.id IS NOT NULL THEN 1 ELSE 0 END) as has_portfolio,
                          (CASE WHEN ip.proper_activity_1_activities_performed IS NOT NULL AND ip.proper_activity_1_activities_performed != '[]' THEN 1 ELSE 0 END) as has_activity1,
                          (CASE WHEN ip.proper_activity_2_daily_tasks IS NOT NULL AND ip.proper_activity_2_daily_tasks != '[]' THEN 1 ELSE 0 END) as has_activity2";
    }
    
    $studentSql .= " FROM users u
        INNER JOIN immersion_placements p ON u.id = p.student_id
        LEFT JOIN strands s ON u.strand_id = s.id
        LEFT JOIN users sup ON p.supervisor_id = sup.id
        LEFT JOIN companies c ON sup.id = c.supervisor_id";
        
    if ($report_type === 'performance') {
        $studentSql .= " LEFT JOIN work_immersion_evaluations we ON u.id = we.student_id
                         LEFT JOIN immersion_portfolio ip ON u.id = ip.student_id
                         LEFT JOIN student_tasks st ON u.id = st.student_id";
        if ($date_from && $date_to) {
            $studentSql .= " AND we.evaluation_date BETWEEN '$date_from' AND '$date_to'";
        }
    } elseif ($report_type === 'summary') {
        $studentSql .= " LEFT JOIN weekly_diary wd ON u.id = wd.student_id AND wd.diary_date BETWEEN '$date_from' AND '$date_to'
                         LEFT JOIN immersion_portfolio ip ON u.id = ip.student_id";
    }
    
    $studentSql .= " WHERE u.user_role='student' AND p.adviser_id=? GROUP BY u.id, p.id ORDER BY u.lastname, u.firstname";
    
    $stuStmt = $conn->prepare($studentSql);
    $stuStmt->bind_param('i', $adviser_id);
    $stuStmt->execute();
    $stuRes = $stuStmt->get_result();

    $rowNum = 2; // start after header
    // Prepared statements for metrics
    $attStmt = $conn->prepare("SELECT 
        SUM(attendance_status='Present') AS present_days,
        SUM(attendance_status='Late') AS late_days,
        SUM(attendance_status='Absent') AS absent_days,
        COUNT(*) AS total_days,
        SUM(hours_worked) AS rendered_hours
        FROM student_attendance
        WHERE student_id=? AND record_date BETWEEN ? AND ?");
    $absDatesStmt = $conn->prepare("SELECT record_date FROM student_attendance WHERE student_id=? AND attendance_status='Absent' AND record_date BETWEEN ? AND ? ORDER BY record_date ASC");

    while($stu = $stuRes->fetch_assoc()){
        $sid = (int)$stu['id'];
        // Attendance metrics
        $attStmt->bind_param('iss',$sid,$date_from,$date_to); $attStmt->execute(); $attData = $attStmt->get_result()->fetch_assoc();
        $present = (int)($attData['present_days']??0); $late=(int)($attData['late_days']??0); $absent=(int)($attData['absent_days']??0); $totalDays=(int)($attData['total_days']??0);
        $renderedHours = (float)($attData['rendered_hours']??0);
        // Target hours
        $target = (int)($stu['target_hours'] ?? 80);
        if ($target <= 0) $target = 80;
        $remaining = max(0,$target - $renderedHours);
        $attendanceRate = $totalDays>0 ? round(($present / $totalDays) * 100,2) : 0;
        // Absent dates list
        $absDatesStmt->bind_param('iss',$sid,$date_from,$date_to); $absDatesStmt->execute(); $absRows=$absDatesStmt->get_result();
        $absDates=[]; while($ar=$absRows->fetch_assoc()){ $absDates[]=$ar['record_date']; }
        $absDatesStr = implode(', ',$absDates);

        $sheet->setCellValue('A'.$rowNum, $stu['student_id']);
        $sheet->setCellValue('B'.$rowNum, $stu['lastname'].', '.$stu['firstname']);
        $sheet->setCellValue('C'.$rowNum, $stu['strand_name']);
        $sheet->setCellValue('D'.$rowNum, $present);
        $sheet->setCellValue('E'.$rowNum, $late);
        $sheet->setCellValue('F'.$rowNum, $absent);
        $sheet->setCellValue('G'.$rowNum, $totalDays);
        $sheet->setCellValue('H'.$rowNum, $attendanceRate);
        $sheet->setCellValue('I'.$rowNum, round($renderedHours,2));
        $sheet->setCellValue('J'.$rowNum, $target);
        $sheet->setCellValue('K'.$rowNum, round($remaining,2));
        $sheet->setCellValue('L'.$rowNum, $stu['company_name']);
        $sheet->setCellValue('M'.$rowNum, $stu['company_address']);
        $sheet->setCellValue('N'.$rowNum, $stu['placement_status']);
        $sheet->setCellValue('O'.$rowNum, $stu['start_date']);
        $sheet->setCellValue('P'.$rowNum, $stu['end_date']);
        
        if ($report_type === 'performance') {
            $sheet->setCellValue('Q'.$rowNum, round($stu['avg_productivity'] ?? 0, 1));
            $sheet->setCellValue('R'.$rowNum, round($stu['avg_cooperation'] ?? 0, 1));
            $sheet->setCellValue('S'.$rowNum, round($stu['avg_follow_instructions'] ?? 0, 1));
            $sheet->setCellValue('T'.$rowNum, round($stu['avg_quality_work'] ?? 0, 1));
            $sheet->setCellValue('U'.$rowNum, round($stu['overall_performance'] ?? 0, 1));
            $sheet->setCellValue('V'.$rowNum, $stu['has_activity1'] ? 'Yes' : 'No');
            $sheet->setCellValue('W'.$rowNum, $stu['has_activity2'] ? 'Yes' : 'No');
            $completed_tasks = $stu['completed_tasks'] ?? 0;
            $total_tasks = $stu['total_tasks'] ?? 0;
            $task_completion_rate = $total_tasks > 0 ? round(($completed_tasks / $total_tasks) * 100, 1) : 0;
            $sheet->setCellValue('X'.$rowNum, $completed_tasks);
            $sheet->setCellValue('Y'.$rowNum, $total_tasks);
            $sheet->setCellValue('Z'.$rowNum, $task_completion_rate);
            $sheet->setCellValue('AA'.$rowNum, $absDatesStr);
        } elseif ($report_type === 'summary') {
            $sheet->setCellValue('Q'.$rowNum, $stu['diary_entries'] ?? 0);
            $sheet->setCellValue('R'.$rowNum, $stu['has_portfolio'] ? 'Yes' : 'No');
            $sheet->setCellValue('S'.$rowNum, $stu['has_activity1'] ? 'Yes' : 'No');
            $sheet->setCellValue('T'.$rowNum, $stu['has_activity2'] ? 'Yes' : 'No');
            $sheet->setCellValue('U'.$rowNum, $absDatesStr);
        } else { // attendance
            $sheet->setCellValue('Q'.$rowNum, $absDatesStr);
        }
        $rowNum++;
    }

    // Auto-size columns based on report type
    if ($report_type === 'performance') {
        foreach(range('A','Z') as $col){ $sheet->getColumnDimension($col)->setAutoSize(true); }
        $sheet->getColumnDimension('AA')->setAutoSize(true);
    } elseif ($report_type === 'summary') {
        foreach(range('A','U') as $col){ $sheet->getColumnDimension($col)->setAutoSize(true); }
    } else {
        foreach(range('A','Q') as $col){ $sheet->getColumnDimension($col)->setAutoSize(true); }
    }

    // Output file
    $filename = 'adviser_'.$report_type.'_report_'.($adviser_info['firstname'].'_'.$adviser_info['lastname']).'_'.date('Ymd_His').'.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="'.preg_replace('/\s+/', '_', $filename).'"');
    header('Cache-Control: max-age=0');
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Immersion Reports | School Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .stats-card {
            border-left: 4px solid;
            transition: transform 0.2s;
        }
        .stats-card:hover {
            transform: translateY(-3px);
        }
        .attendance-good {
            background-color: #d4edda !important;
        }
        .attendance-warning {
            background-color: #fff3cd !important;
        }
        .attendance-poor {
            background-color: #f8d7da !important;
        }
        .progress {
            height: 8px;
        }
        .help-icon {
            cursor: pointer;
            color: #6c757d;
        }
        .filter-section {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include_once '../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <div class="main-content" id="mainContent">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h2 mb-0"><?= ucfirst($report_type) ?> Report - <?= htmlspecialchars($strand_info['strand_name'] ?? 'Your Strand') ?></h1>
                <p class="text-muted mb-0">
                    <?php if ($report_type === 'performance'): ?>
                        Performance evaluation metrics and skills assessment for your students
                    <?php elseif ($report_type === 'summary'): ?>
                        Comprehensive overview including attendance, diary entries, and portfolio items
                    <?php else: ?>
                        Attendance tracking and time monitoring for your students
                    <?php endif; ?>
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="?<?= http_build_query(array_merge($_GET, ['download' => 'csv'])) ?>" class="btn btn-success">
                    <i class="bi bi-filetype-csv"></i> Export CSV
                </a>
                <a href="?<?= http_build_query(array_merge($_GET, ['download' => 'excel'])) ?>" class="btn btn-primary">
                    <i class="bi bi-file-earmark-excel"></i> Export Excel
                </a>
            </div>
        </div>
                
                <?php if (!$adviser_strand_id): ?>
                <!-- No Strand Assigned Alert -->
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <strong>No Strand Assigned!</strong> You don't have a strand assigned yet. Please contact the administrator to get assigned to a strand so you can generate reports.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <!-- Summary Statistics -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card border-primary h-100">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            Total Students</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_students ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-people-fill fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card border-success h-100">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            Present Days</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $present_sum ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-check-circle-fill fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card border-warning h-100">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            Late Days</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $late_sum ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-clock-history fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card border-danger h-100">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                            Absent Days</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $absent_sum ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-x-circle-fill fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter Section -->
                <div class="filter-section mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filter Report</h5>
                        <small class="text-muted">Customize your report parameters</small>
                    </div>
                    <form method="get">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Report Type</label>
                                <select name="report_type" class="form-select">
                                    <option value="attendance" <?= $report_type == 'attendance' ? 'selected' : '' ?>>Attendance Report</option>
                                    <option value="performance" <?= $report_type == 'performance' ? 'selected' : '' ?>>Performance Report</option>
                                    <option value="summary" <?= $report_type == 'summary' ? 'selected' : '' ?>>Summary Report</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">
                                    Date From 
                                    <i class="bi bi-question-circle help-icon" data-bs-toggle="tooltip" 
                                       title="Start date for the report period. Shows records from this date onwards."></i>
                                </label>
                                <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($date_from) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">
                                    Date To 
                                    <i class="bi bi-question-circle help-icon" data-bs-toggle="tooltip" 
                                       title="End date for the report period. Shows records up to this date."></i>
                                </label>
                                <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($date_to) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Quick Filters</label>
                                <div class="d-flex gap-2">
                                    <button type="submit" name="quick_filter" value="this_month" class="btn btn-outline-primary btn-sm">This Month</button>
                                    <button type="submit" name="quick_filter" value="last_month" class="btn btn-outline-primary btn-sm">Last Month</button>
                                    <button type="submit" name="quick_filter" value="this_quarter" class="btn btn-outline-primary btn-sm">This Quarter</button>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="d-flex gap-2 align-items-center">
                                            <button class="btn btn-primary" type="submit" id="generateBtn">
                                                <span class="btn-text"><i class="bi bi-search"></i> Generate Report</span>
                                                <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                            </button>
                                    <a href="?" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-repeat"></i> Reset Filters
                                    </a>
                                            <small id="genStatus" class="text-muted ms-2 d-none">Loading...</small>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Charts Section -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Attendance Distribution</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="attendanceChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Performance Trends</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="performanceChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Report Information with Data Status -->
                <div class="alert alert-info mb-4">
                    <div class="d-flex">
                        <div class="me-3">
                            <i class="bi bi-info-circle-fill fs-4"></i>
                        </div>
                        <div>
                            <h6 class="alert-heading">About This Report</h6>
                            <?php if ($report_type === 'performance'): ?>
                                <p class="mb-1">This report shows student performance evaluation ratings from work immersion supervisors.</p>
                                <?php 
                                $perf_count = $conn->query("SELECT COUNT(*) as count FROM work_immersion_evaluations")->fetch_assoc();
                                if ($perf_count['count'] == 0): ?>
                                    <div class="alert alert-warning mt-2 mb-1">
                                        <i class="bi bi-exclamation-triangle"></i> <strong>No Performance Evaluations Found</strong><br>
                                        Performance evaluations haven't been submitted yet. This report will show the same data as the attendance report until evaluations are completed.
                                    </div>
                                <?php endif; ?>
                                <small class="mb-0">• <strong>Ratings</strong>: Productivity, Cooperation, Following Instructions, Quality of Work (1-5 scale)</small><br>
                                <small class="mb-0">• <strong>Overall Performance</strong>: Average of all rating categories</small>
                            <?php elseif ($report_type === 'summary'): ?>
                                <p class="mb-1">Comprehensive overview combining attendance, diary entries, and portfolio completion status.</p>
                                <?php 
                                $diary_count = $conn->query("SELECT COUNT(*) as count FROM weekly_diary")->fetch_assoc();
                                $portfolio_count = $conn->query("SELECT COUNT(*) as count FROM immersion_portfolio")->fetch_assoc();
                                if ($diary_count['count'] == 0 || $portfolio_count['count'] == 0): ?>
                                    <div class="alert alert-warning mt-2 mb-1">
                                        <i class="bi bi-exclamation-triangle"></i> <strong>Limited Additional Data</strong><br>
                                        <?php if ($diary_count['count'] == 0): ?>• Weekly diary entries haven't been submitted yet<br><?php endif; ?>
                                        <?php if ($portfolio_count['count'] == 0): ?>• Student portfolios haven't been created yet<br><?php endif; ?>
                                        Some columns will show zero values until students complete these requirements.
                                    </div>
                                <?php endif; ?>
                                <small class="mb-0">• <strong>Diary Entries</strong>: Weekly reflection and activity reports</small><br>
                                <small class="mb-0">• <strong>Portfolio Status</strong>: Whether student has completed their portfolio</small>
                            <?php else: ?>
                                <p class="mb-1">This report shows student immersion attendance records. Use the filters above to customize the report period.</p>
                                <small class="mb-0">• <strong>Present</strong>: Student attended on time</small><br>
                                <small class="mb-0">• <strong>Late</strong>: Student arrived after scheduled time</small><br>
                                <small class="mb-0">• <strong>Absent</strong>: Student did not attend</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Results Table -->
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-table"></i> <?= ucfirst($report_type) ?> Results
                                <?php if ($report_type === 'performance'): ?>
                                    <?php $perf_check = $conn->query("SELECT COUNT(*) as count FROM work_immersion_evaluations")->fetch_assoc(); ?>
                                    <?php if ($perf_check['count'] == 0): ?><small class="text-warning ms-2">(No evaluations data)</small><?php endif; ?>
                                <?php elseif ($report_type === 'summary'): ?>
                                    <?php 
                                    $diary_check = $conn->query("SELECT COUNT(*) as count FROM weekly_diary")->fetch_assoc();
                                    $portfolio_check = $conn->query("SELECT COUNT(*) as count FROM immersion_portfolio")->fetch_assoc();
                                    ?>
                                    <?php if ($diary_check['count'] == 0 || $portfolio_check['count'] == 0): ?>
                                        <small class="text-warning ms-2">(Limited additional data)</small>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </span>
                            <span class="badge bg-light text-dark"><?= $total_students ?> students found</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <th>Strand</th>
                                        <th>Company</th>
                                        <th>Status</th>
                                        <th>Total Days</th>
                                        <th>Present</th>
                                        <th>Absent</th>
                                        <th>Late</th>
                                        <th>Hours</th>
                                        <th>Attendance Rate</th>
                                        <?php if ($report_type === 'performance'): ?>
                                            <th>Productivity</th>
                                            <th>Cooperation</th>
                                            <th>Follow Instructions</th>
                                            <th>Quality Work</th>
                                            <th>Overall Score</th>
                                            <th>Activity 1</th>
                                            <th>Activity 2</th>
                                            <th>Completed Tasks</th>
                                            <th>Total Tasks</th>
                                            <th>Task Completion</th>
                                        <?php elseif ($report_type === 'summary'): ?>
                                            <th>Total Tasks</th>
                                            <th>Task Completion</th>
                                        <?php elseif ($report_type === 'summary'): ?>
                                            <th>Diary Entries</th>
                                            <th>Has Portfolio</th>
                                            <th>Activity 1</th>
                                            <th>Activity 2</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if ($report && $report->num_rows > 0): ?>
                                    <?php while ($row = $report->fetch_assoc()): 
                                        $attendance_rate = $row['total_days'] > 0 ? round(($row['present_days'] / $row['total_days']) * 100, 2) : 0;
                                        $rendered_hours = round($row['rendered_hours'] ?? 0, 1);
                                        $row_class = '';
                                        if ($attendance_rate >= 90) {
                                            $row_class = 'attendance-good';
                                        } elseif ($attendance_rate >= 75) {
                                            $row_class = 'attendance-warning';
                                        } else {
                                            $row_class = 'attendance-poor';
                                        }
                                    ?>
                                        <tr class="<?= $row_class ?>">
                                            <td><?= htmlspecialchars($row['student_id']) ?></td>
                                            <td><?= htmlspecialchars($row['lastname']) ?>, <?= htmlspecialchars($row['firstname']) ?></td>
                                            <td><?= htmlspecialchars($row['strand_name']) ?></td>
                                            <td>
                                                <div>
                                                    <strong><?= htmlspecialchars($row['company_name'] ?: 'No company') ?></strong>
                                                    <?php if ($row['company_address']): ?>
                                                        <br><small class="text-muted"><?= htmlspecialchars($row['company_address']) ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $row['placement_status'] === 'active' ? 'success' : ($row['placement_status'] === 'planned' ? 'warning' : 'secondary') ?>">
                                                    <?= ucfirst($row['placement_status'] ?: 'none') ?>
                                                </span>
                                            </td>
                                            <td><?= $row['total_days'] ?></td>
                                            <td class="text-success fw-bold"><?= $row['present_days'] ?></td>
                                            <td class="text-danger"><?= $row['absent_days'] ?></td>
                                            <td class="text-warning"><?= $row['late_days'] ?></td>
                                            <td class="text-info fw-bold"><?= $rendered_hours ?>h</td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="flex-grow-1 me-2">
                                                        <div class="progress">
                                                            <div class="progress-bar 
                                                                <?= $attendance_rate >= 90 ? 'bg-success' : ($attendance_rate >= 75 ? 'bg-warning' : 'bg-danger') ?>" 
                                                                role="progressbar" 
                                                                style="width: <?= $attendance_rate ?>%"
                                                                aria-valuenow="<?= $attendance_rate ?>" 
                                                                aria-valuemin="0" 
                                                                aria-valuemax="100">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="fw-bold" style="min-width: 50px;">
                                                        <?= $attendance_rate ?>%
                                                    </div>
                                                </div>
                                            </td>
                                            <?php if ($report_type === 'performance'): ?>
                                                <td class="text-center">
                                                    <span class="badge bg-<?= ($row['avg_productivity'] ?? 0) >= 4 ? 'success' : (($row['avg_productivity'] ?? 0) >= 3 ? 'warning' : 'danger') ?>">
                                                        <?= round($row['avg_productivity'] ?? 0, 1) ?>/5
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-<?= ($row['avg_cooperation'] ?? 0) >= 4 ? 'success' : (($row['avg_cooperation'] ?? 0) >= 3 ? 'warning' : 'danger') ?>">
                                                        <?= round($row['avg_cooperation'] ?? 0, 1) ?>/5
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-<?= ($row['avg_follow_instructions'] ?? 0) >= 4 ? 'success' : (($row['avg_follow_instructions'] ?? 0) >= 3 ? 'warning' : 'danger') ?>">
                                                        <?= round($row['avg_follow_instructions'] ?? 0, 1) ?>/5
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-<?= ($row['avg_quality_work'] ?? 0) >= 4 ? 'success' : (($row['avg_quality_work'] ?? 0) >= 3 ? 'warning' : 'danger') ?>">
                                                        <?= round($row['avg_quality_work'] ?? 0, 1) ?>/5
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <strong class="text-<?= ($row['overall_performance'] ?? 0) >= 4 ? 'success' : (($row['overall_performance'] ?? 0) >= 3 ? 'warning' : 'danger') ?>">
                                                        <?= round($row['overall_performance'] ?? 0, 1) ?>/5
                                                    </strong>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-<?= $row['has_activity1'] ? 'success' : 'secondary' ?>">
                                                        <i class="bi bi-<?= $row['has_activity1'] ? 'check-circle' : 'x-circle' ?>"></i>
                                                        <?= $row['has_activity1'] ? 'Submitted' : 'Not Submitted' ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-<?= $row['has_activity2'] ? 'success' : 'secondary' ?>">
                                                        <i class="bi bi-<?= $row['has_activity2'] ? 'check-circle' : 'x-circle' ?>"></i>
                                                        <?= $row['has_activity2'] ? 'Submitted' : 'Not Submitted' ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <strong class="text-success"><?= $row['completed_tasks'] ?? 0 ?></strong>
                                                </td>
                                                <td class="text-center">
                                                    <strong><?= $row['total_tasks'] ?? 0 ?></strong>
                                                </td>
                                                <td class="text-center">
                                                    <?php 
                                                    $task_comp_rate = ($row['total_tasks'] ?? 0) > 0 ? round(($row['completed_tasks'] / $row['total_tasks']) * 100, 1) : 0;
                                                    ?>
                                                    <span class="badge bg-<?= $task_comp_rate >= 80 ? 'success' : ($task_comp_rate >= 50 ? 'warning text-dark' : 'danger') ?>">
                                                        <?= $task_comp_rate ?>%
                                                    </span>
                                                </td>
                                            <?php elseif ($report_type === 'summary'): ?>
                                                <td class="text-center">
                                                    <span class="badge bg-info"><?= $row['diary_entries'] ?? 0 ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-<?= $row['has_portfolio'] ? 'success' : 'secondary' ?>">
                                                        <?= $row['has_portfolio'] ? 'Yes' : 'No' ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-<?= $row['has_activity1'] ? 'success' : 'secondary' ?>">
                                                        <i class="bi bi-<?= $row['has_activity1'] ? 'check-circle' : 'x-circle' ?>"></i>
                                                        <?= $row['has_activity1'] ? 'Submitted' : 'Not Submitted' ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-<?= $row['has_activity2'] ? 'success' : 'secondary' ?>">
                                                        <i class="bi bi-<?= $row['has_activity2'] ? 'check-circle' : 'x-circle' ?>"></i>
                                                        <?= $row['has_activity2'] ? 'Submitted' : 'Not Submitted' ?>
                                                    </span>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="<?= $report_type === 'performance' ? '21' : ($report_type === 'summary' ? '15' : '11') ?>" class="text-center text-muted py-4">
                                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                            <?php if (!$adviser_strand_id): ?>
                                                <h5>No Strand Assigned</h5>
                                                <p>You don't have a strand assigned yet. Contact the administrator to get assigned to a strand and manage students.</p>
                                            <?php else: ?>
                                                <h5>No Student Records Found</h5>
                                                <p>No students are assigned to you for the selected date range.</p>
                                                <?php if ($date_from || $date_to): ?>
                                                    <div class="mt-2">
                                                        <a href="?" class="btn btn-sm btn-outline-primary">
                                                            Clear filters and try again
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Legend -->
                <div class="mt-3">
                    <div class="row">
                        <div class="col-md-4">
                            <span class="badge bg-success me-2">■</span> Good Attendance (90%+)
                        </div>
                        <div class="col-md-4">
                            <span class="badge bg-warning me-2">■</span> Needs Improvement (75-89%)
                        </div>
                        <div class="col-md-4">
                            <span class="badge bg-danger me-2">■</span> Poor Attendance (<75%)
                        </div>
                    </div>
                </div>
    </div>
    <?php include '../../includes/footer.php'; ?>
    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Generate report button feedback
            const genBtn = document.getElementById('generateBtn');
            if(genBtn){
                genBtn.closest('form').addEventListener('submit', function(){
                    genBtn.disabled = true;
                    genBtn.querySelector('.btn-text').classList.add('d-none');
                    genBtn.querySelector('.spinner-border').classList.remove('d-none');
                    const status = document.getElementById('genStatus');
                    if(status){ status.classList.remove('d-none'); status.textContent='Generating...'; }
                });
            }
            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            });

            // Set default dates if not set
            const dateFrom = document.querySelector('input[name="date_from"]');
            const dateTo = document.querySelector('input[name="date_to"]');
            
            if (dateFrom && !dateFrom.value) {
                dateFrom.value = '<?= date('Y-m-01') ?>';
            }
            if (dateTo && !dateTo.value) {
                dateTo.value = '<?= date('Y-m-t') ?>';
            }

            // Attendance Distribution Chart
            const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
            new Chart(attendanceCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Present', 'Absent', 'Late'],
                    datasets: [{
                        data: [<?= $present_sum ?>, <?= $absent_sum ?>, <?= $late_sum ?>],
                        backgroundColor: ['#198754', '#dc3545', '#ffc107'],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Performance Trends Chart
            const performanceCtx = document.getElementById('performanceChart').getContext('2d');
            <?php
            // Get performance data for the last 7 days
            $performance_data = $conn->query("
                SELECT DATE(record_date) as date, 
                       COUNT(*) as total_records,
                       SUM(CASE WHEN attendance_status = 'Present' THEN 1 ELSE 0 END) as present_count
                FROM student_attendance sa
                JOIN users u ON sa.student_id = u.id
                WHERE u.strand_id = $adviser_strand_id 
                AND sa.record_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                GROUP BY DATE(record_date)
                ORDER BY date ASC
            ");
            
            $dates = [];
            $performance_rates = [];
            while ($row = $performance_data->fetch_assoc()) {
                $dates[] = $row['date'];
                $rate = $row['total_records'] > 0 ? round(($row['present_count'] / $row['total_records']) * 100, 1) : 0;
                $performance_rates[] = $rate;
            }
            ?>
            
            new Chart(performanceCtx, {
                type: 'line',
                data: {
                    labels: <?= json_encode($dates) ?>,
                    datasets: [{
                        label: 'Attendance Rate (%)',
                        data: <?= json_encode($performance_rates) ?>,
                        borderColor: '#198754',
                        backgroundColor: 'rgba(25, 135, 84, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: function(value) {
                                    return value + '%';
                                }
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>