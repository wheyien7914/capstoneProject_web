    <?php
    require_once '../../includes/db.php';
    require_once '../../includes/auth_functions.php';
    require_once '../../includes/immersion_helpers.php';
    $conn = getDBConnection();

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    requireAdviser();

    $adviser_id = $_SESSION['user_id'];

    // Get adviser information first
    $adviser_info = $conn->query("SELECT * FROM users WHERE id = $adviser_id")->fetch_assoc();
    $adviser_strand_id = $adviser_info['strand_id'] ?? null;

    // Handle filter/search
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $attendance_filter = isset($_GET['attendance']) ? $_GET['attendance'] : '';

    // If viewing a student's performance, show detailed performance view
    if (isset($_GET['view'])):
        // Initialize attendance summary to avoid undefined key warnings
        $attendance_summary = [
            'Present' => 0,
            'Late' => 0,
            'Absent' => 0,
            'Pending' => 0
        ];
        $student_id = intval($_GET['view']);
        
        // Verify this student is assigned to this adviser through placement
        $student_check = $conn->prepare("
            SELECT u.*, s.strand_name, s.target_hours,
                p.start_date, p.end_date, p.status as placement_status,
                sup.firstname as supervisor_fname, sup.lastname as supervisor_lname,
                c.company_name
            FROM users u 
            LEFT JOIN strands s ON u.strand_id = s.id
            LEFT JOIN immersion_placements p ON u.id = p.student_id 
            LEFT JOIN users sup ON p.supervisor_id = sup.id
            LEFT JOIN companies c ON sup.id = c.supervisor_id
            WHERE u.id = ? AND u.user_role = 'student' AND p.adviser_id = ?
        ");
        $student_check->bind_param('ii', $student_id, $adviser_id);
        $student_check->execute();
        $student = $student_check->get_result()->fetch_assoc();
        
        if (!$student) {
            header("Location: view_students.php?error=not_assigned");
            exit();
        }
        
        // Get detailed performance data
        $hoursData = getStudentHours($conn, $student_id);
        $portfolioData = getPortfolioCompletion($conn, $student_id);
        $evaluationAvg = getEvaluationAverage($conn, $student_id);
        $assignmentsData = getAssignmentsProgress($conn, $student_id);
        
        // Get complete portfolio data for detailed status
        $portfolio_detail_sql = "SELECT * FROM immersion_portfolio WHERE student_id = ? ORDER BY created_at DESC LIMIT 1";
        $portfolio_stmt = $conn->prepare($portfolio_detail_sql);
        $portfolio_stmt->bind_param('i', $student_id);
        $portfolio_stmt->execute();
        $portfolio_detail = $portfolio_stmt->get_result()->fetch_assoc();
        
        // Parse daily performance records from portfolio (Activities Performed + Daily Tasks)
        $activities_performed = [];
        $daily_tasks = [];
        $daily_performance_records = [];
        
        if ($portfolio_detail) {
            // Activity 1: Activities Performed (date-based activities)
            if (!empty($portfolio_detail['proper_activity_1_activities_performed'])) {
                $activities_json = json_decode($portfolio_detail['proper_activity_1_activities_performed'], true);
                if ($activities_json && is_array($activities_json)) {
                    $activities_performed = $activities_json;
                }
            }
            
            // Activity 2: Daily Tasks (scheduled tasks)
            if (!empty($portfolio_detail['proper_activity_2_daily_tasks'])) {
                $tasks_json = json_decode($portfolio_detail['proper_activity_2_daily_tasks'], true);
                if ($tasks_json && is_array($tasks_json)) {
                    $daily_tasks = $tasks_json;
                }
            }
            
            // Combine and organize all daily performance records by date
            foreach ($activities_performed as $activity) {
                $date = $activity['date'] ?? null;
                if ($date) {
                    if (!isset($daily_performance_records[$date])) {
                        $daily_performance_records[$date] = [
                            'date' => $date,
                            'activities' => [],
                            'tasks' => [],
                            'attendance' => null
                        ];
                    }
                    $daily_performance_records[$date]['activities'][] = $activity;
                }
            }
            
            foreach ($daily_tasks as $task) {
                $date = $task['date'] ?? null;
                if ($date) {
                    if (!isset($daily_performance_records[$date])) {
                        $daily_performance_records[$date] = [
                            'date' => $date,
                            'activities' => [],
                            'tasks' => [],
                            'attendance' => null
                        ];
                    }
                    $daily_performance_records[$date]['tasks'][] = $task;
                }
            }
            
            // Sort by date descending
            krsort($daily_performance_records);
            
            // Get attendance records for matching
            foreach ($daily_performance_records as $date => &$record) {
                $att_check = $conn->prepare("SELECT * FROM student_attendance WHERE student_id = ? AND record_date = ?");
                $att_check->bind_param('is', $student_id, $date);
                $att_check->execute();
                $record['attendance'] = $att_check->get_result()->fetch_assoc();
            }
        }
        
        // Enhanced: Get ALL attendance dates and cross-reference with performance logs
        $all_attendance_sql = "SELECT record_date, attendance_status, hours_worked,
                               morning_time_in, morning_time_out, afternoon_time_in, afternoon_time_out
                               FROM student_attendance 
                               WHERE student_id = ? AND attendance_status IN ('Present', 'Late')
                               ORDER BY record_date DESC";
        $all_attendance_stmt = $conn->prepare($all_attendance_sql);
        $all_attendance_stmt->bind_param('i', $student_id);
        $all_attendance_stmt->execute();
        $all_attendance_result = $all_attendance_stmt->get_result();
        
        $attendance_performance_tracking = [];
        $missing_performance_dates = [];
        $complete_performance_dates = [];
        
        while ($att_row = $all_attendance_result->fetch_assoc()) {
            $att_date = $att_row['record_date'];
            $has_activity = false;
            $has_tasks = false;
            
            // Check if this attendance date has corresponding performance records
            if (isset($daily_performance_records[$att_date])) {
                $has_activity = !empty($daily_performance_records[$att_date]['activities']);
                $has_tasks = !empty($daily_performance_records[$att_date]['tasks']);
            }
            
            $is_complete = $has_activity || $has_tasks; // At least one type of performance log
            
            $attendance_performance_tracking[$att_date] = [
                'attendance' => $att_row,
                'has_activity' => $has_activity,
                'has_tasks' => $has_tasks,
                'is_complete' => $is_complete
            ];
            
            if ($is_complete) {
                $complete_performance_dates[] = $att_date;
            } else {
                $missing_performance_dates[] = $att_date;
            }
        }
        
        // Calculate performance compliance rate
        $total_attendance_days = count($attendance_performance_tracking);
        $completed_performance_days = count($complete_performance_dates);
        $performance_compliance_rate = $total_attendance_days > 0 
            ? round(($completed_performance_days / $total_attendance_days) * 100, 1) 
            : 0;
        
        // Calculate accurate portfolio completion using same logic as immersion_portfolio.php
        $portfolio_completion_accurate = 0;
        $completed_fields = 0;
        $total_fields = 40;
        
        if ($portfolio_detail) {
            // Student Information Sheet (21 fields)
            if (!empty($portfolio_detail['name'])) $completed_fields++;
            if (!empty($portfolio_detail['date_of_birth'])) $completed_fields++;
            if (!empty($portfolio_detail['parents_guardian_name'])) $completed_fields++;
            if (!empty($portfolio_detail['current_address'])) $completed_fields++;
            if (!empty($portfolio_detail['email_address'])) $completed_fields++;
            if (!empty($portfolio_detail['cellphone_number'])) $completed_fields++;
            if (!empty($portfolio_detail['religion'])) $completed_fields++;
            if (!empty($portfolio_detail['health_issues_allergies'])) $completed_fields++;
            if (!empty($portfolio_detail['hobbies_pastime'])) $completed_fields++;
            if (!empty($portfolio_detail['skills_talents'])) $completed_fields++;
            if (!empty($portfolio_detail['support_group_home_companions'])) $completed_fields++;
            if (!empty($portfolio_detail['favorites'])) $completed_fields++;
            if (!empty($portfolio_detail['one_word_describes_self'])) $completed_fields++;
            if (!empty($portfolio_detail['feel_about_school'])) $completed_fields++;
            if (!empty($portfolio_detail['memorable_subject_class'])) $completed_fields++;
            if (!empty($portfolio_detail['plans_after_shs'])) $completed_fields++;
            if (!empty($portfolio_detail['career_path'])) $completed_fields++;
            if (!empty($portfolio_detail['philosophy_life'])) $completed_fields++;
            if (!empty($portfolio_detail['dreams_ambitions'])) $completed_fields++;
            if (!empty($portfolio_detail['plan_achieve_goals'])) $completed_fields++;
            if (!empty($portfolio_detail['expectations_apprehensions_immersion'])) $completed_fields++;
            
            // Pre-Immersion (3 fields)
            if (!empty($portfolio_detail['pre_activity_1_immersion'])) $completed_fields++;
            if (!empty($portfolio_detail['pre_activity_2_dos_donts']) && $portfolio_detail['pre_activity_2_dos_donts'] != '[]') $completed_fields++;
            if (!empty($portfolio_detail['pre_activity_3_conflict_resolution'])) $completed_fields++;
            
            // Immersion Proper (10 fields)
            if (!empty($portfolio_detail['proper_activity_1_activities_performed']) && $portfolio_detail['proper_activity_1_activities_performed'] != '[]') $completed_fields++;
            if (!empty($portfolio_detail['proper_activity_1_attachments']) && $portfolio_detail['proper_activity_1_attachments'] != '[]') $completed_fields++;
            if (!empty($portfolio_detail['proper_activity_2_specialization'])) $completed_fields++;
            if (!empty($portfolio_detail['proper_activity_2_area'])) $completed_fields++;
            if (!empty($portfolio_detail['proper_activity_2_tracking_start'])) $completed_fields++;
            if (!empty($portfolio_detail['proper_activity_2_tracking_end'])) $completed_fields++;
            if (!empty($portfolio_detail['proper_activity_2_daily_tasks']) && $portfolio_detail['proper_activity_2_daily_tasks'] != '[]') $completed_fields++;
            if (!empty($portfolio_detail['proper_activity_3_work_artifacts']) && $portfolio_detail['proper_activity_3_work_artifacts'] != '[]') $completed_fields++;
            if (!empty($portfolio_detail['proper_activity_4_personal_traits_1']) && $portfolio_detail['proper_activity_4_personal_traits_1'] != '[]') $completed_fields++;
            if (!empty($portfolio_detail['proper_activity_5_personal_traits_2']) && $portfolio_detail['proper_activity_5_personal_traits_2'] != '[]') $completed_fields++;
            
            // Post-Immersion (6 fields)
            if (!empty($portfolio_detail['post_activity_1_collage']) && $portfolio_detail['post_activity_1_collage'] != '[]') $completed_fields++;
            if (!empty($portfolio_detail['post_activity_2_accomplishment_report'])) $completed_fields++;
            if (!empty($portfolio_detail['post_activity_3_highlights'])) $completed_fields++;
            if (!empty($portfolio_detail['post_activity_4_reflection'])) $completed_fields++;
            if (!empty($portfolio_detail['completion_certificate_path'])) $completed_fields++;
            if (!empty($portfolio_detail['photo_collage']) && $portfolio_detail['photo_collage'] != '[]') $completed_fields++;
            
            $portfolio_completion_accurate = round(($completed_fields / $total_fields) * 100, 1);
        }
        
        // Determine portfolio status
        $portfolio_status_text = '';
        $portfolio_status_color = 'secondary';
        if ($portfolio_completion_accurate >= 100) {
            $portfolio_status_text = 'Complete';
            $portfolio_status_color = 'success';
        } elseif ($portfolio_completion_accurate >= 80) {
            $portfolio_status_text = 'Almost Done';
            $portfolio_status_color = 'info';
        } elseif ($portfolio_completion_accurate >= 50) {
            $portfolio_status_text = 'In Progress';
            $portfolio_status_color = 'warning';
        } elseif ($portfolio_completion_accurate > 0) {
            $portfolio_status_text = 'Started';
            $portfolio_status_color = 'warning';
        } else {
            $portfolio_status_text = 'Not Started';
            $portfolio_status_color = 'secondary';
        }
        
        // Get attendance records with hours
        $attendance_records = $conn->prepare("
            SELECT *, hours_worked as hours_rendered
            FROM student_attendance 
            WHERE student_id = ? 
            ORDER BY record_date DESC
        ");
        $attendance_records->bind_param('i', $student_id);
        $attendance_records->execute();
        $records = $attendance_records->get_result();
        
        // Prepare chart data
        $daily_hours = [];
        $monthly_hours = [];
        $total_hours_earned = 0;
        
        $records_copy = $conn->prepare("
            SELECT record_date, attendance_status, COALESCE(hours_worked, 0) as hours_rendered
            FROM student_attendance 
            WHERE student_id = ? 
            ORDER BY record_date ASC
        ");
        $records_copy->bind_param('i', $student_id);
        $records_copy->execute();
        $chart_data = $records_copy->get_result();
        
        while ($rec = $chart_data->fetch_assoc()) {
            $attendance_summary[$rec['attendance_status']]++;
            $hours = floatval($rec['hours_rendered']);
            $total_hours_earned += $hours;
            
            // Daily hours for trend chart
            $daily_hours[] = [
                'date' => $rec['record_date'],
                'hours' => $hours
            ];
            
            // Monthly aggregation
            $month = date('Y-m', strtotime($rec['record_date']));
            if (!isset($monthly_hours[$month])) {
                $monthly_hours[$month] = 0;
            }
            $monthly_hours[$month] += $hours;
        }
        
        // Get evaluations for this student
        $evaluations = $conn->prepare("
            SELECT we.*, u.firstname as evaluator_fname, u.lastname as evaluator_lname
            FROM work_immersion_evaluations we
            LEFT JOIN users u ON we.evaluator_id = u.id
            WHERE we.student_id = ?
            ORDER BY we.evaluation_date DESC
        ");
        $evaluations->bind_param('i', $student_id);
        $evaluations->execute();
        $evaluation_records = $evaluations->get_result();
        
        // Calculate hours left
        $target_hours = floatval($student['target_hours'] ?? 80);
        $hours_left = max(0, $target_hours - $total_hours_earned);
        $progress_percent = $target_hours > 0 ? min(100, ($total_hours_earned / $target_hours) * 100) : 0;
        
        // Calculate attendance percentage safely
        $total_attendance_records = array_sum($attendance_summary);
        $attendance_percentage = $total_attendance_records > 0 ? 
            round((($attendance_summary['Present'] + $attendance_summary['Late']) / $total_attendance_records) * 100) : 0;
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <title>Student Performance | School Portal</title>
            <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
        <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <style>
            .metric-card {
                border-radius: 12px;
                border: 1px solid #e0e6ed;
                transition: all 0.3s ease;
            }
            .metric-card:hover {
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
                transform: translateY(-2px);
            }
            .progress-circle {
                width: 80px;
                height: 80px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: bold;
                color: white;
            }
            .chart-container {
                position: relative;
                height: 300px;
                margin-bottom: 2rem;
                max-width: 100%;
                overflow: hidden;
            }
            

            
            .row {
                margin-left: 0;
                margin-right: 0;
                max-width: 100%;
            }
            
            .col-md-3, .col-md-6 {
                padding-left: 0.5rem;
                padding-right: 0.5rem;
                max-width: 100%;
            }
            
            .table-responsive {
                max-width: 100%;
                overflow-x: auto;
            }
            
            .card {
                max-width: 100%;
                word-wrap: break-word;
                box-sizing: border-box;
            }
            
            .d-flex {
                flex-wrap: wrap;
            }
            
            /* Ensure all children fit within container */
            .content-wrapper > * {
                max-width: 100%;
                box-sizing: border-box;
            }
            
            /* Fix specific Bootstrap grid issues */
            .content-wrapper .container,
            .content-wrapper .container-fluid {
                max-width: 100%;
                padding-left: 0;
                padding-right: 0;
            }
        </style>
    </head>
    <body>
        <?php include __DIR__ . '/../../includes/header.php'; ?>
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <!-- dashboard-layout.css already included in <head> -->
        <div class="main-content" id="mainContent">
            <!-- Back link and header -->
                    <div class="d-flex align-items-center mb-4">
                        <a href="view_students.php" class="btn btn-outline-secondary me-3">
                            <i class="bi bi-arrow-left"></i> Back to Students
                        </a>
                        <div>
                            <h1 class="h3 mb-1">
                                <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?>
                            </h1>
                            <div class="text-muted">
                                <i class="bi bi-person-badge"></i> <?= htmlspecialchars($student['student_id']) ?> • 
                                <i class="bi bi-collection"></i> <?= htmlspecialchars($student['strand_name']) ?> • 
                                <i class="bi bi-building"></i> <?= htmlspecialchars($student['company_name'] ?: 'No company assigned') ?>
                            </div>
                        </div>
                    </div>

                    <!-- Key Metrics Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <div class="card metric-card p-3 text-center">
                                <div class="progress-circle bg-primary mx-auto mb-2">
                                    <?= round($progress_percent) ?>%
                                </div>
                                <h6 class="mb-1">Hours Progress</h6>
                                <div class="text-muted small">
                                    <?= round($total_hours_earned, 1) ?>h / <?= $target_hours ?>h
                                    <br><?= round($hours_left, 1) ?>h remaining
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card metric-card p-3 text-center">
                                <div class="progress-circle bg-<?= $portfolio_status_color ?> mx-auto mb-2">
                                    <?= round($portfolio_completion_accurate) ?>%
                                </div>
                                <h6 class="mb-1">Portfolio</h6>
                                <div class="text-muted small">
                                    <span class="badge bg-<?= $portfolio_status_color ?>">
                                        <i class="bi bi-folder-<?= $portfolio_completion_accurate >= 100 ? 'check' : ($portfolio_completion_accurate > 0 ? 'plus' : '') ?>"></i>
                                        <?= $portfolio_status_text ?>
                                    </span>
                                    <br>
                                    <small class="mt-1 d-block"><?= $completed_fields ?>/<?= $total_fields ?> fields</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card metric-card p-3 text-center">
                                <div class="progress-circle bg-warning mx-auto mb-2">
                                    <?= round($evaluationAvg ?: 0, 1) ?>
                                </div>
                                <h6 class="mb-1">Evaluation Avg</h6>
                                <div class="text-muted small">
                                    Out of 5.0 scale
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card metric-card p-3 text-center">
                                <div class="progress-circle bg-info mx-auto mb-2">
                                    <?= $attendance_percentage ?>%
                                </div>
                                <h6 class="mb-1">Attendance</h6>
                                <div class="text-muted small">
                                    <?= $attendance_summary['Present'] ?> present, <?= $attendance_summary['Absent'] ?> absent
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Section -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="bi bi-pie-chart"></i> Attendance Summary</h6>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <?php if ($total_attendance_records > 0): ?>
                                            <canvas id="attendanceChart"></canvas>
                                        <?php else: ?>
                                            <div class="d-flex align-items-center justify-content-center h-100 text-muted">
                                                <div class="text-center">
                                                    <i class="bi bi-calendar-x" style="font-size: 3rem;"></i>
                                                    <h6 class="mt-2">No Attendance Data</h6>
                                                    <p class="small">Student hasn't recorded any attendance yet.</p>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="bi bi-graph-up"></i> Daily Hours Trend</h6>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <?php if (count($daily_hours) > 0): ?>
                                            <canvas id="hoursChart"></canvas>
                                        <?php else: ?>
                                            <div class="d-flex align-items-center justify-content-center h-100 text-muted">
                                                <div class="text-center">
                                                    <i class="bi bi-clock-history" style="font-size: 3rem;"></i>
                                                    <h6 class="mt-2">No Hours Data</h6>
                                                    <p class="small">No working hours recorded yet.</p>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Placement Information -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="bi bi-building"></i> Placement Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <strong>Company:</strong><br>
                                    <?= htmlspecialchars($student['company_name'] ?: 'Not assigned') ?>
                                </div>
                                <div class="col-md-4">
                                    <strong>Supervisor:</strong><br>
                                    <?= htmlspecialchars(($student['supervisor_fname'] . ' ' . $student['supervisor_lname']) ?: 'Not assigned') ?>
                                </div>
                                <div class="col-md-4">
                                    <strong>Duration:</strong><br>
                                    <?= $student['start_date'] ? date('M j, Y', strtotime($student['start_date'])) : 'Not set' ?> - 
                                    <?= $student['end_date'] ? date('M j, Y', strtotime($student['end_date'])) : 'Not set' ?>
                                </div>
                            </div>
                            <div class="mt-3">
                                <span class="badge bg-<?= $student['placement_status'] === 'active' ? 'success' : ($student['placement_status'] === 'planned' ? 'warning' : 'secondary') ?>">
                                    <?= ucfirst($student['placement_status'] ?: 'No placement') ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Portfolio Status Details -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="bi bi-folder-check"></i> Portfolio Completion Status</h6>
                            <a href="immersion_portfolio.php?student_id=<?= $student_id ?>" class="btn btn-sm btn-primary">
                                <i class="bi bi-eye"></i> View Full Portfolio
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h6 class="text-muted">Overall Progress</h6>
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <span class="badge bg-<?= $portfolio_status_color ?> fs-5">
                                            <i class="bi bi-folder-<?= $portfolio_completion_accurate >= 100 ? 'check' : ($portfolio_completion_accurate > 0 ? 'plus' : '') ?>"></i>
                                            <?= $portfolio_status_text ?>
                                        </span>
                                        <span class="text-muted">DB Status: <strong><?= ucfirst($portfolio_detail['status'] ?? 'draft') ?></strong></span>
                                    </div>
                                    <div class="progress" style="height: 30px;">
                                        <div class="progress-bar bg-<?= $portfolio_completion_accurate >= 80 ? 'success' : ($portfolio_completion_accurate >= 50 ? 'warning' : 'info') ?>" 
                                             role="progressbar" 
                                             style="width: <?= $portfolio_completion_accurate ?>%">
                                            <strong><?= round($portfolio_completion_accurate, 1) ?>% Complete (<?= $completed_fields ?>/<?= $total_fields ?> fields)</strong>
                                        </div>
                                    </div>
                                    <small class="text-muted mt-2 d-block">
                                        <i class="bi bi-info-circle"></i> Based on 40 required fields across all sections
                                    </small>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted">Section Breakdown</h6>
                                    <div class="d-flex justify-content-around text-center">
                                        <div>
                                            <div class="text-primary fw-bold fs-4"><?php
                                                $student_info_count = 0;
                                                if ($portfolio_detail) {
                                                    $fields = ['name', 'date_of_birth', 'parents_guardian_name', 'current_address', 'email_address', 
                                                              'cellphone_number', 'religion', 'health_issues_allergies', 'hobbies_pastime', 'skills_talents',
                                                              'support_group_home_companions', 'favorites', 'one_word_describes_self', 'feel_about_school',
                                                              'memorable_subject_class', 'plans_after_shs', 'career_path', 'philosophy_life',
                                                              'dreams_ambitions', 'plan_achieve_goals', 'expectations_apprehensions_immersion'];
                                                    foreach ($fields as $f) {
                                                        if (!empty($portfolio_detail[$f])) $student_info_count++;
                                                    }
                                                }
                                                echo round(($student_info_count / 21) * 100);
                                            ?>%</div>
                                            <small class="text-muted">Student Info<br>(21 fields)</small>
                                        </div>
                                        <div>
                                            <div class="text-info fw-bold fs-4"><?php
                                                $pre_count = 0;
                                                if ($portfolio_detail) {
                                                    if (!empty($portfolio_detail['pre_activity_1_immersion'])) $pre_count++;
                                                    if (!empty($portfolio_detail['pre_activity_2_dos_donts']) && $portfolio_detail['pre_activity_2_dos_donts'] != '[]') $pre_count++;
                                                    if (!empty($portfolio_detail['pre_activity_3_conflict_resolution'])) $pre_count++;
                                                }
                                                echo round(($pre_count / 3) * 100);
                                            ?>%</div>
                                            <small class="text-muted">Pre-Immersion<br>(3 fields)</small>
                                        </div>
                                        <div>
                                            <div class="text-warning fw-bold fs-4"><?php
                                                $proper_count = 0;
                                                if ($portfolio_detail) {
                                                    if (!empty($portfolio_detail['proper_activity_1_activities_performed']) && $portfolio_detail['proper_activity_1_activities_performed'] != '[]') $proper_count++;
                                                    if (!empty($portfolio_detail['proper_activity_1_attachments']) && $portfolio_detail['proper_activity_1_attachments'] != '[]') $proper_count++;
                                                    if (!empty($portfolio_detail['proper_activity_2_specialization'])) $proper_count++;
                                                    if (!empty($portfolio_detail['proper_activity_2_area'])) $proper_count++;
                                                    if (!empty($portfolio_detail['proper_activity_2_tracking_start'])) $proper_count++;
                                                    if (!empty($portfolio_detail['proper_activity_2_tracking_end'])) $proper_count++;
                                                    if (!empty($portfolio_detail['proper_activity_2_daily_tasks']) && $portfolio_detail['proper_activity_2_daily_tasks'] != '[]') $proper_count++;
                                                    if (!empty($portfolio_detail['proper_activity_3_work_artifacts']) && $portfolio_detail['proper_activity_3_work_artifacts'] != '[]') $proper_count++;
                                                    if (!empty($portfolio_detail['proper_activity_4_personal_traits_1']) && $portfolio_detail['proper_activity_4_personal_traits_1'] != '[]') $proper_count++;
                                                    if (!empty($portfolio_detail['proper_activity_5_personal_traits_2']) && $portfolio_detail['proper_activity_5_personal_traits_2'] != '[]') $proper_count++;
                                                }
                                                echo round(($proper_count / 10) * 100);
                                            ?>%</div>
                                            <small class="text-muted">Immersion Proper<br>(10 fields)</small>
                                        </div>
                                        <div>
                                            <div class="text-success fw-bold fs-4"><?php
                                                $post_count = 0;
                                                if ($portfolio_detail) {
                                                    if (!empty($portfolio_detail['post_activity_1_collage']) && $portfolio_detail['post_activity_1_collage'] != '[]') $post_count++;
                                                    if (!empty($portfolio_detail['post_activity_2_accomplishment_report'])) $post_count++;
                                                    if (!empty($portfolio_detail['post_activity_3_highlights'])) $post_count++;
                                                    if (!empty($portfolio_detail['post_activity_4_reflection'])) $post_count++;
                                                    if (!empty($portfolio_detail['completion_certificate_path'])) $post_count++;
                                                    if (!empty($portfolio_detail['photo_collage']) && $portfolio_detail['photo_collage'] != '[]') $post_count++;
                                                }
                                                echo round(($post_count / 6) * 100);
                                            ?>%</div>
                                            <small class="text-muted">Post-Immersion<br>(6 fields)</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Daily Performance Logs -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0">
                                <i class="bi bi-journal-text"></i> Student Daily Performance Logs
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info mb-4">
                                <i class="bi bi-info-circle-fill"></i> 
                                This section displays the student's daily work immersion activities as logged in their 
                                <strong>Immersion Proper</strong> portfolio (Activity 1 and Activity 2).
                            </div>
                            
                            <!-- Activity 1: Report on Activities Performed -->
                            <?php if (!empty($activities_performed)): ?>
                            <div class="mb-5">
                                <h5 class="text-primary mb-3">
                                    <i class="bi bi-card-checklist"></i> Activity 1: Report on Activities Performed
                                </h5>
                                <p class="text-muted mb-3">State the immersion activities that the student has done and how they accomplished it.</p>
                                
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead class="table-primary">
                                            <tr>
                                                <th width="15%">Date</th>
                                                <th width="40%">Activity</th>
                                                <th width="45%">Remarks</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($activities_performed as $activity): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= date('M j, Y', strtotime($activity['date'])) ?></strong>
                                                    <br><small class="text-muted"><?= date('l', strtotime($activity['date'])) ?></small>
                                                </td>
                                                <td><?= nl2br(htmlspecialchars($activity['activitiesDone'] ?? $activity['activity'] ?? 'N/A')) ?></td>
                                                <td>
                                                    <small class="text-muted">
                                                        <?= nl2br(htmlspecialchars($activity['remarks'] ?? 'No remarks')) ?>
                                                    </small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="table-light">
                                                <td colspan="3" class="text-center">
                                                    <strong>Total Activities Logged: <?= count($activities_performed) ?></strong>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-warning mb-5">
                                <i class="bi bi-exclamation-triangle"></i> 
                                <strong>Activity 1:</strong> No activities performed have been logged yet.
                            </div>
                            <?php endif; ?>
                            
                            <!-- Activity 2: Daily Task Record / Daily Journal -->
                            <?php if (!empty($daily_tasks)): ?>
                            <div class="mb-4">
                                <h5 class="text-success mb-3">
                                    <i class="bi bi-clipboard-check"></i> Activity 2: Daily Task Record / Daily Journal
                                </h5>
                                <p class="text-muted mb-3">
                                    A daily task record that summarizes how the student spent their time during the immersion process.
                                </p>
                                
                                <?php if ($portfolio_detail && $portfolio_detail['proper_activity_2_specialization']): ?>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <p><strong>Specialization:</strong> <?= htmlspecialchars($portfolio_detail['proper_activity_2_specialization']) ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Area:</strong> <?= htmlspecialchars($portfolio_detail['proper_activity_2_area'] ?? 'N/A') ?></p>
                                    </div>
                                    <?php if ($portfolio_detail['proper_activity_2_tracking_start'] || $portfolio_detail['proper_activity_2_tracking_end']): ?>
                                    <div class="col-12">
                                        <p><strong>Tracking Period:</strong> 
                                            <?= $portfolio_detail['proper_activity_2_tracking_start'] ? date('M j, Y', strtotime($portfolio_detail['proper_activity_2_tracking_start'])) : 'N/A' ?> - 
                                            <?= $portfolio_detail['proper_activity_2_tracking_end'] === 'In Progress' ? 'In Progress' : ($portfolio_detail['proper_activity_2_tracking_end'] ? date('M j, Y', strtotime($portfolio_detail['proper_activity_2_tracking_end'])) : 'In Progress') ?>
                                        </p>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead class="table-success">
                                            <tr>
                                                <th width="40%">Daily Task</th>
                                                <th width="15%">Start Time</th>
                                                <th width="15%">End Time</th>
                                                <th width="30%">Comments</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($daily_tasks as $index => $task): ?>
                                            <tr>
                                                <td><?= nl2br(htmlspecialchars($task['dailyTask'] ?? $task['daily_task'] ?? $task['task'] ?? 'N/A')) ?></td>
                                                <td><small><?= htmlspecialchars($task['start'] ?? '--') ?></small></td>
                                                <td><small><?= htmlspecialchars($task['end'] ?? '--') ?></small></td>
                                                <td>
                                                    <small class="text-muted">
                                                        <?= nl2br(htmlspecialchars($task['comments'] ?? $task['remarks'] ?? 'No comments')) ?>
                                                    </small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="table-light">
                                                <td colspan="4" class="text-center">
                                                    <strong>Total Tasks Logged: <?= count($daily_tasks) ?></strong>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-warning mb-4">
                                <i class="bi bi-exclamation-triangle"></i> 
                                <strong>Activity 2:</strong> No daily tasks have been logged yet.
                            </div>
                            <?php endif; ?>
                            
                            <?php if (empty($activities_performed) && empty($daily_tasks)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-clipboard-x" style="font-size: 4rem; color: #6c757d;"></i>
                                <h5 class="mt-3">No Daily Performance Logs Yet</h5>
                                <p class="text-muted">
                                    The student hasn't submitted any daily performance records.<br>
                                    They should complete Activity 1 and Activity 2 in their Immersion Proper portfolio.
                                </p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Daily Performance Records (Old Complex View - Removed) -->
                    <?php if (false && !empty($daily_performance_records)): ?>
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="bi bi-calendar-check"></i> Daily Performance Records (Immersion Proper)</h6>
                            <span class="badge bg-primary"><?= count($daily_performance_records) ?> Days Recorded</span>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info mb-3">
                                <i class="bi bi-info-circle-fill"></i> <strong>Daily Performance Records:</strong> This shows all activities and tasks the student submitted for each day during their work immersion. 
                                These records are from their <strong>Immersion Proper</strong> portfolio section:
                                <ul class="mb-0 mt-2">
                                    <li><strong>Activity 1:</strong> Report on Activities Performed (what they did each day)</li>
                                    <li><strong>Activity 2:</strong> Daily Task Record/Journal (scheduled tasks and time tracking)</li>
                                </ul>
                            </div>
                            
                            <?php 
                            $total_days = count($daily_performance_records);
                            $days_with_attendance = 0;
                            $days_with_activities = 0;
                            $days_with_tasks = 0;
                            
                            foreach ($daily_performance_records as $record) {
                                if ($record['attendance']) $days_with_attendance++;
                                if (!empty($record['activities'])) $days_with_activities++;
                                if (!empty($record['tasks'])) $days_with_tasks++;
                            }
                            ?>
                            
                            <!-- Summary Stats -->
                            <div class="row mb-4">
                                <div class="col-md-3">
                                    <div class="card bg-light">
                                        <div class="card-body text-center">
                                            <h3 class="text-primary mb-0"><?= $total_days ?></h3>
                                            <small class="text-muted">Total Days</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-light">
                                        <div class="card-body text-center">
                                            <h3 class="text-success mb-0"><?= $days_with_activities ?></h3>
                                            <small class="text-muted">Days w/ Activities</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-light">
                                        <div class="card-body text-center">
                                            <h3 class="text-info mb-0"><?= $days_with_tasks ?></h3>
                                            <small class="text-muted">Days w/ Tasks</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-light">
                                        <div class="card-body text-center">
                                            <h3 class="text-warning mb-0"><?= $days_with_attendance ?></h3>
                                            <small class="text-muted">Days w/ Attendance</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Daily Records Timeline -->
                            <div class="timeline-container" style="max-height: 600px; overflow-y: auto;">
                                <?php foreach ($daily_performance_records as $date => $record): 
                                    $attendance = $record['attendance'];
                                    $has_activities = !empty($record['activities']);
                                    $has_tasks = !empty($record['tasks']);
                                    $has_attendance = $attendance !== null;
                                ?>
                                <div class="card mb-3 border-start border-4 border-<?= $has_attendance ? ($attendance['attendance_status'] === 'Present' ? 'success' : ($attendance['attendance_status'] === 'Late' ? 'warning' : 'danger')) : 'secondary' ?>">
                                    <div class="card-header bg-light">
                                        <div class="row align-items-center">
                                            <div class="col-md-6">
                                                <h6 class="mb-0">
                                                    <i class="bi bi-calendar-event"></i> 
                                                    <strong><?= date('l, F j, Y', strtotime($date)) ?></strong>
                                                </h6>
                                            </div>
                                            <div class="col-md-6 text-end">
                                                <?php if ($has_attendance): ?>
                                                    <span class="badge bg-<?= $attendance['attendance_status'] === 'Present' ? 'success' : ($attendance['attendance_status'] === 'Late' ? 'warning' : 'danger') ?>">
                                                        <i class="bi bi-<?= $attendance['attendance_status'] === 'Present' ? 'check-circle' : ($attendance['attendance_status'] === 'Late' ? 'clock' : 'x-circle') ?>"></i>
                                                        <?= $attendance['attendance_status'] ?>
                                                    </span>
                                                    <?php if ($attendance['hours_worked'] > 0): ?>
                                                        <span class="badge bg-info ms-1">
                                                            <i class="bi bi-clock-history"></i> 
                                                            <?= number_format($attendance['hours_worked'], 1) ?> hrs worked
                                                        </span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary"><i class="bi bi-exclamation-triangle"></i> No Attendance Record</span>
                                                <?php endif; ?>
                                                
                                                <?php if ($has_activities): ?>
                                                    <span class="badge bg-primary ms-1">
                                                        <i class="bi bi-list-check"></i> <?= count($record['activities']) ?> Activity(ies)
                                                    </span>
                                                <?php endif; ?>
                                                
                                                <?php if ($has_tasks): ?>
                                                    <span class="badge bg-success ms-1">
                                                        <i class="bi bi-clipboard-check"></i> <?= count($record['tasks']) ?> Task(s)
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <!-- Activities Performed -->
                                            <?php if ($has_activities): ?>
                                            <div class="col-md-<?= $has_tasks ? '6' : '12' ?>">
                                                <h6 class="text-primary mb-3">
                                                    <i class="bi bi-card-checklist"></i> Activities Performed
                                                </h6>
                                                <div class="table-responsive">
                                                    <table class="table table-sm table-bordered">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th width="35%">Activity</th>
                                                                <th width="65%">Remarks</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                        <?php foreach ($record['activities'] as $activity): ?>
                                                            <tr>
                                                                <td><?= htmlspecialchars($activity['activity'] ?? 'N/A') ?></td>
                                                                <td>
                                                                    <small class="text-muted">
                                                                        <?= htmlspecialchars($activity['remarks'] ?? 'No remarks') ?>
                                                                    </small>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <!-- Daily Tasks -->
                                            <?php if ($has_tasks): ?>
                                            <div class="col-md-<?= $has_activities ? '6' : '12' ?>">
                                                <h6 class="text-success mb-3">
                                                    <i class="bi bi-journal-text"></i> Daily Tasks/Schedule
                                                </h6>
                                                <div class="table-responsive">
                                                    <table class="table table-sm table-bordered">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th>Day</th>
                                                                <th>Task</th>
                                                                <th>Time</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                        <?php foreach ($record['tasks'] as $task): ?>
                                                            <tr>
                                                                <td><?= htmlspecialchars($task['day'] ?? 'N/A') ?></td>
                                                                <td>
                                                                    <?= htmlspecialchars($task['dailyTask'] ?? 'N/A') ?>
                                                                    <?php if (!empty($task['remarks'])): ?>
                                                                        <br><small class="text-muted">
                                                                            <i class="bi bi-chat-left-text"></i> <?= htmlspecialchars($task['remarks']) ?>
                                                                        </small>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td>
                                                                    <small>
                                                                        <?= htmlspecialchars($task['start'] ?? '--') ?> - 
                                                                        <?= htmlspecialchars($task['end'] ?? '--') ?>
                                                                    </small>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <!-- No Activities or Tasks -->
                                            <?php if (!$has_activities && !$has_tasks): ?>
                                            <div class="col-12">
                                                <div class="alert alert-warning mb-0">
                                                    <i class="bi bi-exclamation-circle"></i> No activities or tasks recorded for this date.
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Recent Attendance Records -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="bi bi-calendar-check"></i> Recent Attendance Records</h6>
                            <small class="text-muted">Last 10 records</small>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Morning Shift</th>
                                            <th>Afternoon Shift</th>
                                            <th>Status</th>
                                            <th>Hours</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php 
                                    $record_count = 0;
                                    while (($rec = $records->fetch_assoc()) && $record_count < 10): 
                                        $record_count++;
                                    ?>
                                        <tr>
                                            <td><?= date('M j, Y', strtotime($rec['record_date'])) ?></td>
                                            <td>
                                                <?php if ($rec['morning_time_in'] || $rec['morning_time_out']): ?>
                                                    <?= $rec['morning_time_in'] ? date('g:i A', strtotime($rec['morning_time_in'])) : '—' ?> - 
                                                    <?= $rec['morning_time_out'] ? date('g:i A', strtotime($rec['morning_time_out'])) : '—' ?>
                                                    <?php if ($rec['morning_status']): ?>
                                                        <br><small class="badge bg-<?= $rec['morning_status'] == 'Late' ? 'warning' : 'success' ?>"><?= $rec['morning_status'] ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($rec['afternoon_time_in'] || $rec['afternoon_time_out']): ?>
                                                    <?= $rec['afternoon_time_in'] ? date('g:i A', strtotime($rec['afternoon_time_in'])) : '—' ?> - 
                                                    <?= $rec['afternoon_time_out'] ? date('g:i A', strtotime($rec['afternoon_time_out'])) : '—' ?>
                                                    <?php if ($rec['afternoon_status']): ?>
                                                        <br><small class="badge bg-<?= $rec['afternoon_status'] == 'Late' ? 'warning' : 'success' ?>"><?= $rec['afternoon_status'] ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= 
                                                    $rec['attendance_status'] === 'Present' ? 'success' : 
                                                    ($rec['attendance_status'] === 'Late' ? 'warning' : 
                                                    ($rec['attendance_status'] === 'Absent' ? 'danger' : 'secondary')) 
                                                ?>">
                                                    <?= htmlspecialchars($rec['attendance_status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?= number_format($rec['hours_rendered'], 1) ?>h</strong>
                                            </td>
                                            <td><?= htmlspecialchars($rec['remarks'] ?: '—') ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                    <?php if ($record_count === 0): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                No attendance records found.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Evaluations -->
                    <?php if ($evaluation_records->num_rows > 0): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="bi bi-star"></i> Performance Evaluations</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Evaluator</th>
                                            <th>Total Score</th>
                                            <th>Grade</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php while ($eval = $evaluation_records->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= date('M j, Y', strtotime($eval['evaluation_date'])) ?></td>
                                            <td><?= htmlspecialchars(($eval['evaluator_fname'] . ' ' . $eval['evaluator_lname']) ?: 'Unknown') ?></td>
                                            <td><?= $eval['total_rating'] ?>/50</td>
                                            <td><strong><?= number_format($eval['grade_equivalent'], 1) ?>%</strong></td>
                                            <td>
                                                <span class="badge bg-<?= 
                                                    $eval['status'] === 'approved' ? 'success' : 
                                                    ($eval['status'] === 'submitted' ? 'warning' : 'secondary') 
                                                ?>">
                                                    <?= ucfirst($eval['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <script>
                    // Attendance Pie Chart - only create if canvas exists
                    const attendanceCanvas = document.getElementById('attendanceChart');
                    if (attendanceCanvas) {
                        new Chart(attendanceCanvas.getContext('2d'), {
                            type: 'doughnut',
                            data: {
                                labels: ['Present', 'Late', 'Absent', 'Pending'],
                                datasets: [{
                                    data: [
                                        <?= $attendance_summary['Present'] ?>, 
                                        <?= $attendance_summary['Late'] ?>, 
                                        <?= $attendance_summary['Absent'] ?>,
                                        <?= $attendance_summary['Pending'] ?>
                                    ],
                                    backgroundColor: ['#198754', '#ffc107', '#dc3545', '#6c757d'],
                                    borderWidth: 2,
                                    borderColor: '#fff'
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        position: 'bottom',
                                        labels: {
                                            padding: 20,
                                            usePointStyle: true
                                        }
                                    }
                                }
                            }
                        });
                    }

                    // Daily Hours Trend Chart - only create if canvas exists
                    const hoursCanvas = document.getElementById('hoursChart');
                    if (hoursCanvas) {
                        new Chart(hoursCanvas.getContext('2d'), {
                            type: 'line',
                            data: {
                                labels: <?= json_encode(array_column($daily_hours, 'date')) ?>,
                                datasets: [{
                                    label: 'Hours per Day',
                                    data: <?= json_encode(array_column($daily_hours, 'hours')) ?>,
                                    borderColor: '#0d6efd',
                                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                                    borderWidth: 3,
                                    fill: true,
                                    tension: 0.4,
                                    pointBackgroundColor: '#0d6efd',
                                    pointBorderColor: '#fff',
                                    pointBorderWidth: 2,
                                    pointRadius: 5
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: {
                                    intersect: false,
                                    mode: 'index'
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        title: {
                                            display: true,
                                            text: 'Hours'
                                        }
                                    },
                                    x: {
                                        title: {
                                            display: true,
                                            text: 'Date'
                                        }
                                    }
                                },
                                plugins: {
                                    legend: {
                                        display: false
                                    },
                                    tooltip: {
                                        callbacks: {
                                            label: function(context) {
                                                return 'Hours: ' + context.parsed.y.toFixed(1) + 'h';
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    }
                    </script>
        </div>
        <?php include '../../includes/footer.php'; ?>
        <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
    // End performance view
    exit;
    endif;

    // Check if adviser has a strand assigned
    if (!$adviser_strand_id) {
        $students = [];
    } else {
        // Fetch students assigned to this adviser through immersion placements
        $sql = "SELECT u.*, s.strand_name, s.target_hours,
            p.start_date, p.end_date, p.status as placement_status,
            c.company_name,
            -- Attendance rate calculation
            (SUM(CASE WHEN sa.attendance_status = 'Present' THEN 1 ELSE 0 END) / NULLIF(COUNT(sa.id),0)) * 100 AS attendance_rate,
            COUNT(sa.id) AS total_records,
            -- Hours rendered in decimal hours (use hours_worked if available, otherwise calculate)
            SUM(
                COALESCE(sa.hours_worked, 0)
            ) AS total_hours,
            -- Detailed Portfolio completion calculation
            (SELECT 
                CASE 
                    WHEN ip.id IS NULL THEN 0
                    ELSE (
                        -- Count non-empty fields for accurate completion
                        (
                            CASE WHEN ip.name IS NOT NULL AND ip.name != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.date_of_birth IS NOT NULL THEN 1 ELSE 0 END +
                            CASE WHEN ip.parents_guardian_name IS NOT NULL AND ip.parents_guardian_name != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.current_address IS NOT NULL AND ip.current_address != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.email_address IS NOT NULL AND ip.email_address != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.cellphone_number IS NOT NULL AND ip.cellphone_number != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.religion IS NOT NULL AND ip.religion != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.health_issues_allergies IS NOT NULL AND ip.health_issues_allergies != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.hobbies_pastime IS NOT NULL AND ip.hobbies_pastime != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.skills_talents IS NOT NULL AND ip.skills_talents != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.support_group_home_companions IS NOT NULL AND ip.support_group_home_companions != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.favorites IS NOT NULL AND ip.favorites != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.one_word_describes_self IS NOT NULL AND ip.one_word_describes_self != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.feel_about_school IS NOT NULL AND ip.feel_about_school != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.memorable_subject_class IS NOT NULL AND ip.memorable_subject_class != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.plans_after_shs IS NOT NULL AND ip.plans_after_shs != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.career_path IS NOT NULL AND ip.career_path != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.philosophy_life IS NOT NULL AND ip.philosophy_life != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.dreams_ambitions IS NOT NULL AND ip.dreams_ambitions != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.plan_achieve_goals IS NOT NULL AND ip.plan_achieve_goals != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.expectations_apprehensions_immersion IS NOT NULL AND ip.expectations_apprehensions_immersion != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.pre_activity_1_immersion IS NOT NULL AND ip.pre_activity_1_immersion != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.pre_activity_2_dos_donts IS NOT NULL AND ip.pre_activity_2_dos_donts != '[]' THEN 1 ELSE 0 END +
                            CASE WHEN ip.pre_activity_3_conflict_resolution IS NOT NULL AND ip.pre_activity_3_conflict_resolution != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.proper_activity_1_activities_performed IS NOT NULL AND ip.proper_activity_1_activities_performed != '[]' THEN 1 ELSE 0 END +
                            CASE WHEN ip.proper_activity_1_attachments IS NOT NULL AND ip.proper_activity_1_attachments != '[]' THEN 1 ELSE 0 END +
                            CASE WHEN ip.proper_activity_2_specialization IS NOT NULL AND ip.proper_activity_2_specialization != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.proper_activity_2_area IS NOT NULL AND ip.proper_activity_2_area != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.proper_activity_2_tracking_start IS NOT NULL THEN 1 ELSE 0 END +
                            CASE WHEN ip.proper_activity_2_tracking_end IS NOT NULL THEN 1 ELSE 0 END +
                            CASE WHEN ip.proper_activity_2_daily_tasks IS NOT NULL AND ip.proper_activity_2_daily_tasks != '[]' THEN 1 ELSE 0 END +
                            CASE WHEN ip.proper_activity_3_work_artifacts IS NOT NULL AND ip.proper_activity_3_work_artifacts != '[]' THEN 1 ELSE 0 END +
                            CASE WHEN ip.proper_activity_4_personal_traits_1 IS NOT NULL AND ip.proper_activity_4_personal_traits_1 != '[]' THEN 1 ELSE 0 END +
                            CASE WHEN ip.proper_activity_5_personal_traits_2 IS NOT NULL AND ip.proper_activity_5_personal_traits_2 != '[]' THEN 1 ELSE 0 END +
                            CASE WHEN ip.post_activity_1_collage IS NOT NULL AND ip.post_activity_1_collage != '[]' THEN 1 ELSE 0 END +
                            CASE WHEN ip.post_activity_2_accomplishment_report IS NOT NULL AND ip.post_activity_2_accomplishment_report != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.post_activity_3_highlights IS NOT NULL AND ip.post_activity_3_highlights != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.post_activity_4_reflection IS NOT NULL AND ip.post_activity_4_reflection != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.completion_certificate_path IS NOT NULL AND ip.completion_certificate_path != '' THEN 1 ELSE 0 END +
                            CASE WHEN ip.photo_collage IS NOT NULL AND ip.photo_collage != '[]' THEN 1 ELSE 0 END
                        ) * 100.0 / 40
                    )
                END
            FROM immersion_portfolio ip WHERE ip.student_id = u.id LIMIT 1) AS portfolio_completion,
            -- Get today's activity status
            (SELECT sa.attendance_status FROM student_attendance sa 
            WHERE sa.student_id = u.id AND sa.record_date = CURDATE() LIMIT 1) AS today_status,
            -- Get latest activity date
            (SELECT MAX(sa.record_date) FROM student_attendance sa WHERE sa.student_id = u.id) AS last_activity_date,
            -- Evaluation average: mean of the 10 current rubric ratings
            (SELECT ROUND(AVG((
                we.productivity_rating + we.cooperation_rating + we.follow_instructions_rating +
                we.get_along_people_rating + we.initiative_rating + we.attendance_rating +
                we.quality_work_rating + we.appearance_rating + we.dependability_rating + we.competencies_rating
            )/10),2)
            FROM work_immersion_evaluations we WHERE we.student_id = u.id) AS evaluation_average,
            -- Hours left calculation
            s.target_hours - SUM(COALESCE(sa.hours_worked, 0)) AS hours_left
            FROM users u
            INNER JOIN immersion_placements p ON u.id = p.student_id
            LEFT JOIN strands s ON u.strand_id = s.id
            LEFT JOIN users sup ON p.supervisor_id = sup.id
            LEFT JOIN companies c ON sup.id = c.supervisor_id
            LEFT JOIN student_attendance sa ON u.id = sa.student_id
            WHERE u.user_role = 'student' AND p.adviser_id = ?";

        $params = [$adviser_id];
        $types = 'i';

        if ($search) {
            $sql .= " AND (u.firstname LIKE ? OR u.lastname LIKE ? OR u.student_id LIKE ? OR c.company_name LIKE ?)";
            $search_param = "%$search%";
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
            $types .= 'ssss';
        }

        $sql .= " GROUP BY u.id, p.id";

        if ($attendance_filter) {
            if ($attendance_filter === 'good') {
                $sql .= " HAVING attendance_rate >= 90";
            } elseif ($attendance_filter === 'warning') {
                $sql .= " HAVING attendance_rate >= 75 AND attendance_rate < 90";
            } elseif ($attendance_filter === 'poor') {
                $sql .= " HAVING attendance_rate < 75";
            }
        }

        $sql .= " ORDER BY attendance_rate DESC, u.lastname, u.firstname";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $students = $stmt->get_result();
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <title>View Students | School Portal</title>
        <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
        <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    </head>
    <body>
        <?php include_once '../../includes/header.php'; ?>
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content" id="mainContent">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
                <h1 class="h2 mb-0">My Assigned Students</h1>
                <div class="text-muted small">
                    <i class="bi bi-people"></i> Students under your supervision
                </div>
            </div>
            
            <?php if (isset($_GET['error']) && $_GET['error'] === 'not_assigned'): ?>
            <div class="alert alert-warning alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i>
                <strong>Access Denied:</strong> This student is not assigned to you or does not exist.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if (!$adviser_strand_id): ?>
            <!-- No Strand Assigned Alert -->
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <strong>No Strand Assigned!</strong> You don't have a strand assigned yet. Please contact the administrator to get assigned to a strand so you can manage students.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <div class="text-center py-5">
                <div class="display-4 text-muted mb-3">
                    <i class="bi bi-person-x"></i>
                </div>
                <h3 class="text-muted">No Students to Display</h3>
                <p class="text-muted">Once you're assigned to a strand, you'll be able to view and manage your students here.</p>
            </div>
            <?php else: ?>
            
            <!-- Filter Section -->
            <div class="row mb-4">
                <form class="d-flex flex-wrap align-items-end" method="get" style="gap: 1rem;">
                    <div class="flex-grow-1">
                        <label class="form-label">Search Students</label>
                        <input type="text" name="search" class="form-control" placeholder="Search by name, student ID, or company..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div>
                        <label class="form-label">Attendance Filter</label>
                        <select name="attendance" class="form-select" onchange="this.form.submit()">
                            <option value="" <?= $attendance_filter == '' ? 'selected' : '' ?>>All Students</option>
                            <option value="good" <?= $attendance_filter == 'good' ? 'selected' : '' ?>>Good Attendance (90%+)</option>
                            <option value="warning" <?= $attendance_filter == 'warning' ? 'selected' : '' ?>>Needs Improvement (75-89%)</option>
                            <option value="poor" <?= $attendance_filter == 'poor' ? 'selected' : '' ?>>Poor Attendance (<75%)</option>
                        </select>
                    </div>
                    <div>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
                        <a href="view_students.php" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover" id="studentsTable">
                    <thead class="table-dark">
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Company</th>
                            <th>Today's Activity</th>
                            <th>Attendance</th>
                            <th>Hours Progress</th>
                            <th>Portfolio Completion</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($students && $students->num_rows > 0): ?>
                        <?php while ($student = $students->fetch_assoc()): 
                            $attendance_rate = round($student['attendance_rate'] ?? 0, 1);
                            $hours = round($student['total_hours'] ?? 0, 1);
                            $target_hours = $student['target_hours'] ?? 80;
                            $hours_left = max(0, round($target_hours - $hours, 1));
                            $hours_progress = $target_hours > 0 ? min(100, round(($hours / $target_hours) * 100, 1)) : 0;
                            $portfolio = round($student['portfolio_completion'] ?? 0, 1);
                            $evaluation = round($student['evaluation_average'] ?? 0, 2);
                            
                            $status_class = '';
                            $status_text = '';
                            
                            if ($attendance_rate >= 90) {
                                $status_class = 'success';
                                $status_text = 'Excellent';
                            } elseif ($attendance_rate >= 75) {
                                $status_class = 'warning';
                                $status_text = 'Good';
                            } else {
                                $status_class = 'danger';
                                $status_text = 'Needs Attention';
                            }
                        ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($student['student_id']) ?></strong>
                                </td>
                                <td>
                                    <div>
                                        <strong><?= htmlspecialchars($student['lastname']) ?>, <?= htmlspecialchars($student['firstname']) ?></strong>
                                    </div>
                                    <small class="text-muted"><?= htmlspecialchars($student['strand_name']) ?></small>
                                </td>
                                <td>
                                    <div><?= htmlspecialchars($student['company_name'] ?: 'Not assigned') ?></div>
                                    <small class="text-muted">
                                        <span class="badge bg-<?= $student['placement_status'] === 'active' ? 'success' : ($student['placement_status'] === 'planned' ? 'warning' : 'secondary') ?>">
                                            <?= ucfirst($student['placement_status'] ?: 'No placement') ?>
                                        </span>
                                    </small>
                                </td>
                                <td>
                                    <?php 
                                    $today_status = $student['today_status'] ?? null;
                                    $last_activity = $student['last_activity_date'] ?? null;
                                    ?>
                                    <?php if ($today_status): ?>
                                        <span class="badge bg-<?= 
                                            $today_status === 'Present' ? 'success' : 
                                            ($today_status === 'Late' ? 'warning' : 
                                            ($today_status === 'Absent' ? 'danger' : 'secondary')) 
                                        ?>">
                                            <i class="bi bi-circle-fill"></i> <?= $today_status ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">
                                            <i class="bi bi-circle"></i> No Record
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($last_activity): ?>
                                        <br><small class="text-muted">Last: <?= date('M d', strtotime($last_activity)) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1 me-2">
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-<?= $status_class ?>" 
                                                    style="width: <?= $attendance_rate ?>%">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="fw-bold" style="min-width: 50px;">
                                            <?= $attendance_rate ?>%
                                        </div>
                                    </div>
                                    <small class="text-muted"><?= (int)$student['total_records'] ?> records</small>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1 me-2">
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-primary" 
                                                    style="width: <?= $hours_progress ?>%">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="fw-bold" style="min-width: 60px;">
                                            <?= $hours ?>h
                                        </div>
                                    </div>
                                    <small class="text-muted"><?= $hours_left ?>h left</small>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1 me-2">
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar <?= $portfolio >= 80 ? 'bg-success' : ($portfolio >= 50 ? 'bg-warning' : 'bg-danger') ?>" 
                                                    style="width: <?= $portfolio ?>%">
                                                    <?= $portfolio ?>%
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <small class="text-muted">
                                        <?php 
                                        $portfolio_status = '';
                                        if ($portfolio >= 100) $portfolio_status = 'Complete';
                                        elseif ($portfolio >= 80) $portfolio_status = 'Almost Done';
                                        elseif ($portfolio >= 50) $portfolio_status = 'In Progress';
                                        elseif ($portfolio > 0) $portfolio_status = 'Started';
                                        else $portfolio_status = 'Not Started';
                                        ?>
                                        <i class="bi bi-folder-<?= $portfolio >= 100 ? 'check' : ($portfolio > 0 ? 'plus' : '') ?>"></i> <?= $portfolio_status ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="?view=<?= $student['id'] ?>" class="btn btn-sm btn-primary" title="View Performance">
                                            <i class="bi bi-graph-up"></i>
                                        </a>
                                        <button class="btn btn-sm btn-info" onclick="showDailyActivities(<?= $student['id'] ?>, '<?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?>')" title="Daily Activities">
                                            <i class="bi bi-calendar-week"></i>
                                        </button>
                                        <a href="immersion_portfolio.php?student_id=<?= $student['id'] ?>" class="btn btn-sm btn-success" title="View Portfolio">
                                            <i class="bi bi-folder"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4">
                                <div class="text-muted">
                                    <i class="bi bi-people" style="font-size: 2rem;"></i>
                                    <h5 class="mt-2">No Students Assigned</h5>
                                    <p>You don't have any students assigned to you yet.<br>
                                    Students are assigned through the Immersion Management system.</p>
                                    <a href="immersion_management.php" class="btn btn-outline-primary">
                                        <i class="bi bi-plus"></i> Manage Placements
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Summary Statistics -->
            <?php if ($students && $students->num_rows > 0): ?>
            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="card-title text-primary"><?= $students->num_rows ?></h5>
                            <p class="card-text">Assigned Students</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <?php
                            $students->data_seek(0);
                            $total_hours_all = 0; 
                            $count = 0;
                            while ($s = $students->fetch_assoc()) { 
                                $total_hours_all += ($s['total_hours'] ?? 0); 
                                $count++; 
                            }
                            $avg_hours = $count ? round($total_hours_all / $count, 1) : 0;
                            ?>
                            <h5 class="card-title text-success"><?= $avg_hours ?>h</h5>
                            <p class="card-text">Avg Hours Rendered</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <?php
                            $students->data_seek(0);
                            $avg_attendance = 0; 
                            $count = 0;
                            while ($s = $students->fetch_assoc()) { 
                                $avg_attendance += ($s['attendance_rate'] ?? 0); 
                                $count++; 
                            }
                            $avg_attendance = $count ? round($avg_attendance / $count, 1) : 0;
                            ?>
                            <h5 class="card-title text-warning"><?= $avg_attendance ?>%</h5>
                            <p class="card-text">Avg Attendance</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <?php
                            $students->data_seek(0);
                            $avg_eval = 0; 
                            $count = 0;
                            while ($s = $students->fetch_assoc()) { 
                                if ($s['evaluation_average']) {
                                    $avg_eval += $s['evaluation_average']; 
                                    $count++; 
                                }
                            }
                            $avg_eval = $count ? round($avg_eval / $count, 2) : 0;
                            ?>
                            <h5 class="card-title text-danger"><?= $avg_eval ?: '—' ?></h5>
                            <p class="card-text">Avg Evaluation</p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php endif; ?> <!-- End of adviser_strand_id check -->
        </div>
        
        <!-- Daily Activities Modal -->
        <div class="modal fade" id="dailyActivitiesModal" tabindex="-1">
                <div class="modal-dialog modal-xl">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="bi bi-calendar-week"></i> 
                                Daily Activities - <span id="studentName"></span>
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div id="activitiesLoading" class="text-center py-5">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="mt-2">Loading daily activities...</p>
                            </div>
                            <div id="activitiesContent" style="display: none;">
                                <!-- Nav tabs -->
                                <ul class="nav nav-tabs mb-3" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" data-bs-toggle="tab" href="#ganttChart">
                                            <i class="bi bi-bar-chart-steps"></i> Gantt Chart
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#calendarView">
                                            <i class="bi bi-calendar-month"></i> Calendar View
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#listView">
                                            <i class="bi bi-list-ul"></i> List View
                                        </a>
                                    </li>
                                </ul>
                                
                                <!-- Tab content -->
                                <div class="tab-content">
                                    <div class="tab-pane fade show active" id="ganttChart">
                                        <h6 class="mb-3">Daily Task Timeline</h6>
                                        <div class="gantt-container" id="ganttContainer">
                                            <!-- Gantt chart will be populated here -->
                                        </div>
                                    </div>
                                    
                                    <div class="tab-pane fade" id="calendarView">
                                        <h6 class="mb-3">Monthly Activity Calendar</h6>
                                        <div id="calendarContainer">
                                            <!-- Calendar will be populated here -->
                                        </div>
                                    </div>
                                    
                                    <div class="tab-pane fade" id="listView">
                                        <h6 class="mb-3">Recent Activities</h6>
                                        <div id="listContainer" style="max-height: 400px; overflow-y: auto;">
                                            <!-- List will be populated here -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <a id="viewFullReport" href="#" class="btn btn-primary">
                                <i class="bi bi-file-text"></i> View Full Report
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        
        <?php include '../../includes/footer.php'; ?>
            <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
            <script>
            // Function to show daily activities modal
            function showDailyActivities(studentId, studentName) {
                const modal = new bootstrap.Modal(document.getElementById('dailyActivitiesModal'));
                document.getElementById('studentName').textContent = studentName;
                document.getElementById('viewFullReport').href = 'daily_performance.php?student_id=' + studentId;
                
                // Show loading
                document.getElementById('activitiesLoading').style.display = 'block';
                document.getElementById('activitiesContent').style.display = 'none';
                
                modal.show();
                
                // Fetch student activities via AJAX
                fetch('get_student_activities.php?student_id=' + studentId)
                    .then(response => response.json())
                    .then(data => {
                        // Hide loading
                        document.getElementById('activitiesLoading').style.display = 'none';
                        document.getElementById('activitiesContent').style.display = 'block';
                        
                        // Populate Gantt chart
                        populateGanttChart(data.daily_tasks || []);
                        
                        // Populate Calendar
                        populateCalendar(data.attendance || []);
                        
                        // Populate List
                        populateActivityList(data.attendance || []);
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        document.getElementById('activitiesLoading').innerHTML = 
                            '<div class="alert alert-danger">Failed to load activities. Please try again.</div>';
                    });
            }
            
            function populateGanttChart(tasks) {
                const container = document.getElementById('ganttContainer');
                
                if (tasks.length === 0) {
                    container.innerHTML = '<div class="text-center text-muted py-4">No daily tasks recorded yet.</div>';
                    return;
                }
                
                const colors = ['#667eea', '#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6610f2'];
                let html = '';
                
                tasks.forEach((task, index) => {
                    if (!task.dailyTask) return;
                    
                    const startTime = parseTime(task.start || '08:00');
                    const endTime = parseTime(task.end || '17:00');
                    const dayStart = 8 * 60; // 8:00 AM in minutes
                    const dayEnd = 18 * 60; // 6:00 PM in minutes
                    
                    const leftPercent = ((startTime - dayStart) / (dayEnd - dayStart)) * 100;
                    const widthPercent = ((endTime - startTime) / (dayEnd - dayStart)) * 100;
                    
                    html += `
                        <div class="gantt-row">
                            <div class="gantt-label">
                                ${task.dailyTask.substring(0, 30)}${task.dailyTask.length > 30 ? '...' : ''}
                            </div>
                            <div class="gantt-bars">
                                <div class="gantt-bar" 
                                    style="left: ${Math.max(0, leftPercent)}%; 
                                            width: ${Math.max(5, widthPercent)}%; 
                                            background: ${colors[index % colors.length]};">
                                    ${formatTime(startTime)} - ${formatTime(endTime)}
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                // Add time scale
                html += `
                    <div class="time-scale">
                        <span>8:00 AM</span>
                        <span>10:00 AM</span>
                        <span>12:00 PM</span>
                        <span>2:00 PM</span>
                        <span>4:00 PM</span>
                        <span>6:00 PM</span>
                    </div>
                `;
                
                container.innerHTML = html;
            }
            
            function populateCalendar(attendance) {
                const container = document.getElementById('calendarContainer');
                const today = new Date();
                const currentMonth = today.getMonth();
                const currentYear = today.getFullYear();
                
                // Create attendance map
                const attendanceMap = {};
                attendance.forEach(record => {
                    attendanceMap[record.record_date] = record.attendance_status;
                });
                
                // Generate calendar
                const firstDay = new Date(currentYear, currentMonth, 1).getDay();
                const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
                
                let html = '<div class="table-responsive"><table class="table table-bordered">';
                html += '<thead><tr>';
                ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].forEach(day => {
                    html += `<th class="text-center">${day}</th>`;
                });
                html += '</tr></thead><tbody><tr>';
                
                // Add empty cells for days before month starts
                for (let i = 0; i < firstDay; i++) {
                    html += '<td></td>';
                }
                
                // Add days of month
                for (let day = 1; day <= daysInMonth; day++) {
                    const date = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                    const status = attendanceMap[date];
                    
                    let cellClass = '';
                    let badge = '';
                    
                    if (status === 'Present') {
                        cellClass = 'table-success';
                        badge = '<span class="badge bg-success">P</span>';
                    } else if (status === 'Late') {
                        cellClass = 'table-warning';
                        badge = '<span class="badge bg-warning">L</span>';
                    } else if (status === 'Absent') {
                        cellClass = 'table-danger';
                        badge = '<span class="badge bg-danger">A</span>';
                    }
                    
                    html += `<td class="${cellClass} text-center">`;
                    html += `<div>${day}</div>`;
                    if (badge) html += badge;
                    html += '</td>';
                    
                    // Start new row after Saturday
                    if ((firstDay + day) % 7 === 0 && day !== daysInMonth) {
                        html += '</tr><tr>';
                    }
                }
                
                html += '</tr></tbody></table></div>';
                
                // Add legend
                html += `
                    <div class="d-flex justify-content-center gap-3 mt-3">
                        <span><span class="badge bg-success">P</span> Present</span>
                        <span><span class="badge bg-warning">L</span> Late</span>
                        <span><span class="badge bg-danger">A</span> Absent</span>
                    </div>
                `;
                
                container.innerHTML = html;
            }
            
            function populateActivityList(attendance) {
                const container = document.getElementById('listContainer');
                
                if (attendance.length === 0) {
                    container.innerHTML = '<div class="text-center text-muted py-4">No attendance records yet.</div>';
                    return;
                }
                
                let html = '<div class="list-group">';
                
                attendance.slice(0, 10).forEach(record => {
                    const date = new Date(record.record_date);
                    const statusColor = record.attendance_status === 'Present' ? 'success' : 
                                    record.attendance_status === 'Late' ? 'warning' : 
                                    record.attendance_status === 'Absent' ? 'danger' : 'secondary';
                    
                    html += `
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">${date.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</h6>
                                    <p class="mb-1">
                                        ${record.hours_worked ? `Hours Worked: ${Number(record.hours_worked).toFixed(1)} hrs` : 'No hours recorded'}
                                    </p>
                                    ${record.remarks ? `<small class="text-muted">${record.remarks}</small>` : ''}
                                </div>
                                <span class="badge bg-${statusColor}">${record.attendance_status}</span>
                            </div>
                        </div>
                    `;
                });
                
                html += '</div>';
                container.innerHTML = html;
            }
            
            // Helper functions
            function parseTime(timeStr) {
                const [time, period] = timeStr.split(/(?=[ap]m)/i);
                let [hours, minutes] = time.split(':').map(Number);
                
                if (period && period.toLowerCase() === 'pm' && hours !== 12) {
                    hours += 12;
                } else if (period && period.toLowerCase() === 'am' && hours === 12) {
                    hours = 0;
                }
                
                return hours * 60 + (minutes || 0);
            }
            
            function formatTime(minutes) {
                const hours = Math.floor(minutes / 60);
                const mins = minutes % 60;
                const period = hours >= 12 ? 'PM' : 'AM';
                const displayHours = hours > 12 ? hours - 12 : (hours === 0 ? 12 : hours);
                return `${displayHours}:${String(mins).padStart(2, '0')} ${period}`;
            }
            </script>
        </body>
        </html>
