<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
$conn = getDBConnection();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireSupervisor();

$supervisor_id = $_SESSION['user_id'];
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

// Get supervisor information
$supervisor_info = $conn->query("SELECT * FROM users WHERE id = $supervisor_id")->fetch_assoc();

// Handle evaluation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action']==='evaluate') {
    $fields = [
        'productivity' => 'Productivity',
        'cooperation' => 'Cooperation',
        'follow_instructions' => 'Ability to follow Instructions',
        'get_along_people' => 'Ability to get along with people',
        'initiative' => 'Initiative',
        'attendance' => 'Attendance',
        'quality_work' => 'Quality of Work',
        'appearance' => 'Appearance',
        'dependability' => 'Dependability',
        'competencies' => 'Competencies'
    ];
    $ratings = []; $remarks = []; $valid = $student_id>0;
    foreach ($fields as $key => $label) {
        $r = isset($_POST[$key.'_rating']) ? (int)$_POST[$key.'_rating'] : 0;
        $rm = trim($_POST[$key.'_remarks'] ?? '');
        if ($r < 1 || $r > 5) { $valid = false; $error_message = 'All indicators must have a rating (1-5).'; break; }
        $ratings[$key] = $r;
        $remarks[$key] = $rm ?: null;
    }
    $major_strengths = trim($_POST['major_strengths'] ?? '');
    $areas_improvement = trim($_POST['areas_improvement'] ?? '');
    $recommendations = trim($_POST['recommendations'] ?? '');
    $other_comments = trim($_POST['other_comments'] ?? '');
    if ($valid && (!$major_strengths || !$areas_improvement || !$recommendations)) {
        $valid = false; $error_message = 'Please complete Part II narrative fields.';
    }
    if ($valid) {
        $today = date('Y-m-d');
        $student_info_sql = "SELECT u.*, s.strand_name, c.company_name, c.company_address 
                             FROM users u 
                             INNER JOIN immersion_placements p ON u.id = p.student_id 
                             LEFT JOIN strands s ON u.strand_id = s.id 
                             LEFT JOIN companies c ON p.supervisor_id = c.supervisor_id
                             WHERE u.id = ? AND p.supervisor_id = ?";
        $stmt_info = $conn->prepare($student_info_sql);
        $stmt_info->bind_param('ii', $student_id, $supervisor_id);
        $stmt_info->execute();
        $student_data = $stmt_info->get_result()->fetch_assoc();
        
        $strandName = $student_data['strand_name'] ?: 'N/A';
        $track = 'TECHNICAL VOCATIONAL LIVELIHOOD';
        $coop = $student_data['company_name'] ?: 'No company assigned';
        $addr = $student_data['company_address'] ?: 'Address not specified';
        $teacher = $supervisor_info['firstname'].' '.$supervisor_info['lastname'];
        $sqlInsert = "INSERT INTO work_immersion_evaluations (
            student_id, evaluator_id, evaluation_date, strand, track, cooperating_institution, institution_address, work_immersion_teacher,
            productivity_rating, productivity_remarks, cooperation_rating, cooperation_remarks,
            follow_instructions_rating, follow_instructions_remarks, get_along_people_rating, get_along_people_remarks,
            initiative_rating, initiative_remarks, attendance_rating, attendance_remarks,
            quality_work_rating, quality_work_remarks, appearance_rating, appearance_remarks,
            dependability_rating, dependability_remarks, competencies_rating, competencies_remarks,
            major_strengths, areas_improvement, recommendations, other_comments
        ) VALUES (?,?,?,?,?,?,?,?, ?,?, ?,?, ?,?, ?,?, ?,?, ?,?, ?,?, ?,?, ?,?, ?,?, ?,?,?,?)";
        $stmtIns = $conn->prepare($sqlInsert);
        $typesIns = 'iissssss' . str_repeat('is',10) . 'ssss';
        $params = [
            $student_id, $supervisor_id, $today, $strandName, $track, $coop, $addr, $teacher,
            $ratings['productivity'], $remarks['productivity'], $ratings['cooperation'], $remarks['cooperation'],
            $ratings['follow_instructions'], $remarks['follow_instructions'], $ratings['get_along_people'], $remarks['get_along_people'],
            $ratings['initiative'], $remarks['initiative'], $ratings['attendance'], $remarks['attendance'],
            $ratings['quality_work'], $remarks['quality_work'], $ratings['appearance'], $remarks['appearance'],
            $ratings['dependability'], $remarks['dependability'], $ratings['competencies'], $remarks['competencies'],
            $major_strengths, $areas_improvement, $recommendations, $other_comments
        ];
        $stmtIns->bind_param($typesIns, ...$params);
        if ($stmtIns->execute()) {
            $success_message = 'Performance evaluation saved successfully!';
        } else {
            $error_message = 'Database insert failed.';
        }
    }
}

// Get student information
$student_sql = "SELECT u.*, s.strand_name, c.company_name, c.company_address,
                p.start_date, p.end_date, p.status as placement_status
                FROM users u
                LEFT JOIN strands s ON u.strand_id = s.id
                LEFT JOIN immersion_placements p ON u.id = p.student_id
                LEFT JOIN companies c ON p.supervisor_id = c.supervisor_id
                WHERE u.id = ? AND u.user_role = 'student' AND p.supervisor_id = ?";
$stmt = $conn->prepare($student_sql);
$stmt->bind_param('ii', $student_id, $supervisor_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    header('Location: performance_evaluation.php');
    exit();
}

// Get active tab
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'daily_performance';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?> - Performance</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
            padding: 0;
            margin: 0;
            display: flex;
            height: 100vh;
            overflow: hidden;
        }
        
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .sidebar-header h5 {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .sidebar-nav {
            flex: 1;
            padding: 1.5rem 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .sidebar-nav .nav-link {
            color: white;
            background-color: rgba(255,255,255,0.1);
            border: none;
            font-weight: 500;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
        }
        
        .sidebar-nav .nav-link:hover {
            background-color: rgba(255,255,255,0.2);
            transform: translateX(5px);
        }
        
        .sidebar-nav .nav-link.active {
            background-color: white;
            color: #764ba2;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        
        .sidebar-nav .nav-link i {
            font-size: 1.2rem;
        }
        
        .sidebar-actions {
            padding: 1rem;
            border-top: 1px solid rgba(255,255,255,0.2);
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .sidebar-actions .btn {
            width: 100%;
            font-weight: 500;
            padding: 0.65rem;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .main-container {
            margin-left: 280px;
            flex: 1;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
        }
        
        .performance-content {
            flex: 1;
            background: white;
            overflow: hidden;
        }
        
        .performance-content iframe {
            width: 100%;
            height: 100%;
            border: none;
            display: block;
        }
        
        .evaluation-form-container {
            height: 100%;
            overflow-y: auto;
            padding: 2rem;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                height: auto;
            }
            
            .main-container {
                margin-left: 0;
                height: auto;
            }
            
            .performance-content iframe {
                height: calc(100vh - 350px);
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h5>
                <i class="bi bi-person-circle" style="font-size: 1.5rem;"></i>
                <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?>
            </h5>
        </div>
        
        <div class="sidebar-nav">
            <a class="nav-link <?= $active_tab === 'daily_performance' ? 'active' : '' ?>" 
               href="?student_id=<?= $student_id ?>&tab=daily_performance">
                <i class="bi bi-calendar-day"></i>
                <span>Daily Performance</span>
            </a>
            <a class="nav-link <?= $active_tab === 'task_tracking' ? 'active' : '' ?>" 
               href="?student_id=<?= $student_id ?>&tab=task_tracking">
                <i class="bi bi-list-check"></i>
                <span>Task Tracking</span>
            </a>
            <a class="nav-link <?= $active_tab === 'evaluation' ? 'active' : '' ?>" 
               href="?student_id=<?= $student_id ?>&tab=evaluation">
                <i class="bi bi-star-fill"></i>
                <span>Evaluate Student</span>
            </a>
        </div>
        
        <div class="sidebar-actions">
            <a href="performance_evaluation.php" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
        </div>
    </div>
    
    <!-- Main Content Area -->
    <div class="main-container">
        <div class="performance-content">
            <?php if ($active_tab === 'daily_performance'): ?>
                <iframe src="daily_performance.php?student_id=<?= $student_id ?>" 
                        title="Daily Performance">
                </iframe>
            <?php elseif ($active_tab === 'task_tracking'): ?>
                <iframe src="student_task_tracking.php?student_id=<?= $student_id ?>" 
                        title="Task Tracking">
                </iframe>
            <?php elseif ($active_tab === 'evaluation'): ?>
                <!-- Evaluation Form Content -->
                <div class="evaluation-form-container">
                    <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <?= htmlspecialchars($success_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?= htmlspecialchars($error_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <h4 class="mb-4 text-primary">SENIOR HIGH SCHOOL WORK IMMERSION Performance Evaluation Form</h4>
                    
                    <form method="post">
                        <input type="hidden" name="action" value="evaluate">
                        
                        <!-- Student Information Header -->
                        <div class="card mb-4">
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Name of the Student:</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?>" readonly>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-bold">Strand:</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($student['strand_name'] ?: 'N/A') ?>" readonly>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-bold">Track:</label>
                                        <input type="text" class="form-control" value="TECHNICAL VOCATIONAL LIVELIHOOD" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Name of the Cooperating Institution:</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($student['company_name'] ?: 'No company assigned') ?>" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Address:</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($student['company_address'] ?: 'Address not specified') ?>" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Work Immersion Supervisor:</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($supervisor_info['firstname'] . ' ' . $supervisor_info['lastname']) ?>" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Evaluation Date:</label>
                                        <input type="text" class="form-control" value="<?= date('F j, Y') ?>" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PART I - Performance Indicators -->
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0 fw-bold">PART I.</h6>
                                <small class="text-muted">Instructions: This evaluation form is to be accomplished by the immediate supervisor. Check the rating that describes the work immersion student most accurately. Get the sum of the value for all the responses and record in the total section.</small>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width:15%">Performance Indicators</th>
                                                <th style="width:50%">Descriptors</th>
                                                <th style="width:10%">Rating</th>
                                                <th style="width:25%">Remarks</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $indicators = [
                                                'productivity' => ['1. Fails to do an adequate job.', '2. Does just enough to get by.', '3. Maintains constant level of performance', '4. Very Industrious', '5. Superior work production record'],
                                                'cooperation' => ['1. Uncooperative, antagonistic.', '2. Cooperates reluctantly', '3. Cooperates willingly when asked', '4. Cooperates eagerly and cheerfully', '5. Always cooperates eagerly and cheerfully'],
                                                'follow_instructions' => ['1. Unable to follow instructions', '2. Needs repeated detailed instructions', '3. Follows most instruction without difficulty', '4. Follows all instruction without difficulty', '5. Uses initiative in interpreting and following instructions.'],
                                                'get_along_people' => ['1. Frequently rude and unfriendly', '2. Has some difficulty working with others.', '3. Usually gets along well with others', '4. Is courteous and tactful with other people', '5. Exceptionally well accepted by peers and supervisors'],
                                                'initiative' => ['1. Always attempts to avoid work', '2. Sometimes attempts to avoid work', '3. Does assigned job willingly', '4. Does more than assigned jobs willingly', '5. Shows resourcefulness in going beyond the assigned jobs'],
                                                'attendance' => ['1. Always comes to workplace late', '2. Sometimes comes to the workplace late', '3. Late for only 3 times', '4. Late for only 2 times', '5. Never late'],
                                                'quality_work' => ['1. Does almost no acceptable work', '2. Does less than required amount of satisfactory work', '3. Does normal amount of acceptable work', '4. Does more than the required amount of neat, accurate work', '5. Shows special attitude for doing neat, accurate beyond required amount'],
                                                'appearance' => ['1. Untidy or inappropriately groomed', '2. Sometimes neglectful of appearance', '3. Satisfactory appearance', '4. Careful about personal appearance', '5. Exceptionally neat and appropriately well-groomed'],
                                                'dependability' => ['1. Unreliable', '2. Sometimes fails in obligation', '3. Meets obligations under supervision', '4. Meets obligation under very little supervision', '5. Meets obligation without supervision'],
                                                'competencies' => ['1. Can hardly identify tools and equipment', '2. Has difficulty manipulating tools and equipment', '3. Can properly handle supplies, tools and equipment', '4. Shows competencies in proper use of tools and equipment in the assigned task', '5. Has expertise in manipulating tools and equipment in the performance of a certain operation']
                                            ];
                                            $indicator_labels = [
                                                'productivity' => '1. Productivity', 'cooperation' => '2. Cooperation', 'follow_instructions' => '3. Ability to follow Instructions',
                                                'get_along_people' => '4. Ability to get along with people', 'initiative' => '5. Initiative', 'attendance' => '6. Attendance',
                                                'quality_work' => '7. Quality of Work', 'appearance' => '8. Appearance', 'dependability' => '9. Dependability', 'competencies' => '10. Competencies'
                                            ];
                                            foreach ($indicators as $key => $descriptors):
                                                $first = true;
                                                foreach ($descriptors as $idx => $descriptor):
                                            ?>
                                            <tr>
                                                <?php if ($first): ?>
                                                <td rowspan="5" class="fw-bold text-center align-middle"><?= $indicator_labels[$key] ?></td>
                                                <?php $first = false; endif; ?>
                                                <td><?= $descriptor ?></td>
                                                <td class="text-center"><input type="radio" name="<?= $key ?>_rating" value="<?= ($idx + 1) ?>" <?= $idx == 0 ? 'required' : '' ?> onchange="updateTotalRating()"></td>
                                                <?php if ($idx == 0): ?>
                                                <td rowspan="5"><textarea name="<?= $key ?>_remarks" rows="5" class="form-control" placeholder="Optional remarks"></textarea></td>
                                                <?php endif; ?>
                                            </tr>
                                            <?php endforeach; endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- Total Rating Display -->
                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h6 class="fw-bold">Total Rating</h6>
                                                <h4 id="totalRating" class="text-primary">0 / 50</h4>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h6 class="fw-bold">Grade Equivalent</h6>
                                                <h4 id="gradeEquivalent" class="text-success">0%</h4>
                                                <small class="text-muted">(Total Rating / 50) × 100</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PART II - Narrative Evaluation -->
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0 fw-bold">PART II - Narrative Evaluation</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Major Strengths of the Student *</label>
                                    <textarea name="major_strengths" class="form-control" rows="3" required placeholder="Describe the student's key strengths and positive qualities demonstrated during the work immersion..."></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Areas Needing Improvement *</label>
                                    <textarea name="areas_improvement" class="form-control" rows="3" required placeholder="Identify specific areas where the student can improve their performance..."></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Recommendations (courses, activities, skills, program) *</label>
                                    <textarea name="recommendations" class="form-control" rows="3" required placeholder="Provide specific recommendations for courses, activities, or skills development..."></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Other Comments / Commendations</label>
                                    <textarea name="other_comments" class="form-control" rows="3" placeholder="Additional comments, commendations, or observations (optional)..."></textarea>
                                </div>
                                <p class="text-muted small mb-0"><i class="bi bi-info-circle"></i> Fields marked with * are required.</p>
                            </div>
                        </div>
                        
                        <div class="text-end mb-4">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-check-circle"></i> Save Evaluation
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateTotalRating() {
            const ratings = [
                'productivity_rating', 'cooperation_rating', 'follow_instructions_rating',
                'get_along_people_rating', 'initiative_rating', 'attendance_rating',
                'quality_work_rating', 'appearance_rating', 'dependability_rating', 'competencies_rating'
            ];
            
            let total = 0;
            ratings.forEach(rating => {
                const checkedRadio = document.querySelector(`input[name="${rating}"]:checked`);
                if (checkedRadio) {
                    total += parseInt(checkedRadio.value);
                }
            });
            
            const gradeEquivalent = total > 0 ? Math.round((total / 50) * 100) : 0;
            
            document.getElementById('totalRating').textContent = `${total} / 50`;
            document.getElementById('gradeEquivalent').textContent = `${gradeEquivalent}%`;
            
            const gradeElement = document.getElementById('gradeEquivalent');
            gradeElement.className = gradeEquivalent >= 90 ? 'text-success' : 
                                    gradeEquivalent >= 75 ? 'text-info' : 
                                    gradeEquivalent >= 50 ? 'text-warning' : 'text-danger';
        }
    </script>
</body>
</html>
