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
$verify_sql = "SELECT u.*, s.strand_name 
               FROM users u
               LEFT JOIN strands s ON u.strand_id = s.id
               LEFT JOIN immersion_placements p ON u.id = p.student_id
               WHERE u.id = ? AND p.adviser_id = ? AND u.user_role = 'student'";
$stmt = $conn->prepare($verify_sql);
$stmt->bind_param('ii', $student_id, $adviser_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Unauthorized access or student not found.");
}

// Get student's immersion portfolio data (which contains immersion proper activities)
$immersion_sql = "SELECT * FROM immersion_portfolio WHERE student_id = ? ORDER BY created_at DESC LIMIT 1";
$stmt = $conn->prepare($immersion_sql);
$stmt->bind_param('i', $student_id);
$stmt->execute();
$immersion_data = $stmt->get_result()->fetch_assoc();

// Parse the JSON data from immersion_portfolio table - ALL 5 ACTIVITIES
$activities_performed = [];
$daily_tasks = [];
$attachments = [];
$work_artifacts = [];
$personal_traits_1 = [];
$personal_traits_2 = [];

if ($immersion_data) {
    // Activity 1 & 2 data
    $activities_performed = json_decode($immersion_data['proper_activity_1_activities_performed'] ?? '[]', true) ?: [];
    $attachments = json_decode($immersion_data['proper_activity_1_attachments'] ?? '[]', true) ?: [];
    $daily_tasks = json_decode($immersion_data['proper_activity_2_daily_tasks'] ?? '[]', true) ?: [];
    
    // Activities 3, 4, 5 data
    $work_artifacts = json_decode($immersion_data['proper_activity_3_work_artifacts'] ?? '[]', true) ?: [];
    $personal_traits_1 = json_decode($immersion_data['proper_activity_4_personal_traits_1'] ?? '[]', true) ?: [];
    $personal_traits_2 = json_decode($immersion_data['proper_activity_5_personal_traits_2'] ?? '[]', true) ?: [];
}

// Helper function to process image data
function processImageData($imageData) {
    if (empty($imageData)) return null;
    
    // Check if it's already a data URL
    if (strpos($imageData, 'data:image') === 0) {
        return $imageData;
    }
    
    // Check if it's base64 without the data URL prefix
    if (preg_match('/^\/9j\//', $imageData) || preg_match('/^iVBORw0KGgo/', $imageData)) {
        // Detect image type based on base64 signature
        $imageType = 'jpeg'; // default
        if (strpos($imageData, 'iVBORw0KGgo') === 0) {
            $imageType = 'png';
        }
        return 'data:image/' . $imageType . ';base64,' . $imageData;
    }
    
    // If it's a regular URL/path
    return $imageData;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Performance - <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?></title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .section-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 10px 10px 0 0;
            margin-bottom: 0;
        }
        
        .activity-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .activity-content {
            padding: 1.5rem;
        }
        
        .table-custom {
            border: 2px solid #dee2e6;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .table-custom thead {
            background: #6c757d;
            color: white;
        }
        
        .table-custom th {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
            padding: 1rem;
            border: none;
        }
        
        .table-custom td {
            padding: 1rem;
            vertical-align: middle;
            border-color: #e9ecef;
        }
        
        .table-custom tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .no-data {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }
        
        .no-data i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #dee2e6;
        }
        
        .badge-date {
            background: #e3f2fd;
            color: #1976d2;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .badge-time {
            background: #f3e5f5;
            color: #7b1fa2;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .activity-item {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            border-left: 4px solid #667eea;
        }
        
        .remarks-box {
            background: #fff3cd;
            padding: 0.75rem;
            border-radius: 6px;
            border: 1px solid #ffc107;
            color: #856404;
        }
        
        .task-card {
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            transition: transform 0.2s;
        }
        
        .task-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .info-label {
            font-weight: 600;
            color: #495057;
            margin-right: 0.5rem;
        }
        
        .attachment-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .attachment-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .attachment-item:hover {
            transform: scale(1.05);
        }
        
        .attachment-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }
        
        .print-button {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
        }
        
        @media print {
            .print-button {
                display: none;
            }
            
            .section-header {
                background: none !important;
                color: black !important;
                border-bottom: 2px solid #000;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid p-4">
        <!-- Back Button -->
        <div class="mb-4">
            <a href="view_students.php?view=<?= $student_id ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Student Performance
            </a>
        </div>
        
        <!-- Student Info Header -->
        <div class="mb-4">
            <h3 class="mb-1">
                <i class="bi bi-journal-text"></i> Daily Performance Report
            </h3>
            <h5 class="text-muted"><?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?></h5>
            <p class="text-muted mb-0"><?= htmlspecialchars($student['strand_name'] ?: 'No Strand') ?></p>
        </div>
        
        <!-- Activity 1: Report on Activities Performed -->
        <div class="activity-section">
            <div class="section-header">
                <h4 class="mb-0">
                    <i class="bi bi-clipboard-data"></i> 
                    Activity 1: Report on Activities Performed
                </h4>
                <p class="mb-0 mt-2 opacity-75">Daily activities and accomplishments in the workplace</p>
            </div>
            <div class="activity-content">
                <?php if (!empty($activities_performed)): ?>
                    <div class="table-responsive">
                        <table class="table table-custom table-hover">
                            <thead>
                                <tr>
                                    <th width="15%">Date</th>
                                    <th width="50%">Activities Done</th>
                                    <th width="35%">Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activities_performed as $activity): ?>
                                    <?php if (!empty($activity['date']) || !empty($activity['activitiesDone'])): ?>
                                        <tr>
                                            <td>
                                                <span class="badge-date">
                                                    <?= htmlspecialchars($activity['date'] ?: 'No date') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="activity-item">
                                                    <?= nl2br(htmlspecialchars($activity['activitiesDone'] ?: 'No activities recorded')) ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if (!empty($activity['remarks'])): ?>
                                                    <div class="remarks-box">
                                                        <?= nl2br(htmlspecialchars($activity['remarks'])) ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">No remarks</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (!empty($attachments)): ?>
                        <div class="mt-4">
                            <h5 class="mb-3">
                                <i class="bi bi-paperclip"></i> Attached Documents/Pictures
                            </h5>
                            <div class="attachment-grid">
                                <?php foreach ($attachments as $index => $attachment): ?>
                                    <?php $processedAttachment = processImageData($attachment); ?>
                                    <div class="attachment-item" onclick="viewImage('<?= htmlspecialchars($processedAttachment) ?>')">
                                        <img src="<?= htmlspecialchars($processedAttachment) ?>" alt="Attachment <?= $index + 1 ?>">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="no-data">
                        <i class="bi bi-inbox"></i>
                        <h5>No Activities Recorded Yet</h5>
                        <p>The student has not submitted any activity reports.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Activity 2: Daily Task Record -->
        <div class="activity-section">
            <div class="section-header">
                <h4 class="mb-0">
                    <i class="bi bi-journal-text"></i> 
                    Activity 2: Daily Task Record / Daily Journal
                </h4>
                <p class="mb-0 mt-2 opacity-75">Detailed log of daily tasks and time management</p>
            </div>
            <div class="activity-content">
                <?php if ($immersion_data): ?>
                    <!-- Basic Information -->
                    <div class="info-row">
                        <div>
                            <span class="info-label">Specialization:</span>
                            <span><?= htmlspecialchars($immersion_data['proper_activity_2_specialization'] ?: 'Not specified') ?></span>
                        </div>
                        <div>
                            <span class="info-label">Area:</span>
                            <span><?= htmlspecialchars($immersion_data['proper_activity_2_area'] ?: 'Not specified') ?></span>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <div>
                            <span class="info-label">Tracking Started:</span>
                            <span><?= htmlspecialchars($immersion_data['proper_activity_2_tracking_start'] ?: 'Not specified') ?></span>
                        </div>
                        <div>
                            <span class="info-label">Tracking Ended:</span>
                            <span><?= htmlspecialchars($immersion_data['proper_activity_2_tracking_end'] ?: 'Not specified') ?></span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($daily_tasks)): ?>
                    <h5 class="mb-3 mt-4">
                        <i class="bi bi-list-task"></i> Daily Tasks
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-custom table-hover">
                            <thead>
                                <tr>
                                    <th width="35%">Daily Task</th>
                                    <th width="15%">Start Time</th>
                                    <th width="15%">End Time</th>
                                    <th width="35%">Comments</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daily_tasks as $task): ?>
                                    <?php if (!empty($task['dailyTask'])): ?>
                                        <tr>
                                            <td>
                                                <div class="task-card">
                                                    <strong><?= nl2br(htmlspecialchars($task['dailyTask'])) ?></strong>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge-time">
                                                    <i class="bi bi-clock"></i> 
                                                    <?= htmlspecialchars($task['start'] ?: '--:--') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge-time">
                                                    <i class="bi bi-clock-fill"></i> 
                                                    <?= htmlspecialchars($task['end'] ?: '--:--') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if (!empty($task['comments'])): ?>
                                                    <div class="remarks-box">
                                                        <?= nl2br(htmlspecialchars($task['comments'])) ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">No comments</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <i class="bi bi-journal-x"></i>
                        <h5>No Daily Tasks Recorded</h5>
                        <p>The student has not submitted any daily task records.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Activity 3: Work Performance Artifacts -->
        <div class="activity-section">
            <div class="section-header">
                <h4 class="mb-0">
                    <i class="bi bi-trophy"></i> 
                    Activity 3: Work Performance Artifacts
                </h4>
                <p class="mb-0 mt-2 opacity-75">Photos and evidences of performed hands-on skills</p>
            </div>
            <div class="activity-content">
                <?php if (!empty($work_artifacts)): ?>
                    <div class="attachment-grid">
                        <?php foreach ($work_artifacts as $index => $artifact): ?>
                            <?php $processedArtifact = processImageData($artifact); ?>
                            <div class="attachment-item" onclick="viewImage('<?= htmlspecialchars($processedArtifact) ?>')">
                                <img src="<?= htmlspecialchars($processedArtifact) ?>" alt="Work Artifact <?= $index + 1 ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <i class="bi bi-image"></i>
                        <h5>No Work Artifacts Uploaded</h5>
                        <p>The student has not uploaded any work performance artifacts.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Activity 4: Personal Traits 1 -->
        <div class="activity-section">
            <div class="section-header">
                <h4 class="mb-0">
                    <i class="bi bi-person-badge"></i> 
                    Activity 4: Personal Traits 1
                </h4>
                <p class="mb-0 mt-2 opacity-75">Pleasing appearance, courtesy, conduct, industriousness, and reliability</p>
            </div>
            <div class="activity-content">
                <?php if (!empty($personal_traits_1)): ?>
                    <div class="attachment-grid">
                        <?php foreach ($personal_traits_1 as $index => $trait): ?>
                            <?php $processedTrait = processImageData($trait); ?>
                            <div class="attachment-item" onclick="viewImage('<?= htmlspecialchars($processedTrait) ?>')">
                                <img src="<?= htmlspecialchars($processedTrait) ?>" alt="Personal Trait 1 - <?= $index + 1 ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <i class="bi bi-person-check"></i>
                        <h5>No Personal Traits 1 Evidence</h5>
                        <p>The student has not uploaded evidence for personal traits 1.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Activity 5: Personal Traits 2 -->
        <div class="activity-section">
            <div class="section-header">
                <h4 class="mb-0">
                    <i class="bi bi-people"></i> 
                    Activity 5: Personal Traits 2
                </h4>
                <p class="mb-0 mt-2 opacity-75">Sociability, drive and leadership, mental maturity, and stress tolerance</p>
            </div>
            <div class="activity-content">
                <?php if (!empty($personal_traits_2)): ?>
                    <div class="attachment-grid">
                        <?php foreach ($personal_traits_2 as $index => $trait): ?>
                            <?php $processedTrait2 = processImageData($trait); ?>
                            <div class="attachment-item" onclick="viewImage('<?= htmlspecialchars($processedTrait2) ?>')">
                                <img src="<?= htmlspecialchars($processedTrait2) ?>" alt="Personal Trait 2 - <?= $index + 1 ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <i class="bi bi-people-fill"></i>
                        <h5>No Personal Traits 2 Evidence</h5>
                        <p>The student has not uploaded evidence for personal traits 2.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Performance Summary -->
        <div class="activity-section">
            <div class="section-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <h4 class="mb-0">
                    <i class="bi bi-graph-up"></i> 
                    Performance Summary
                </h4>
            </div>
            <div class="activity-content">
                <div class="row">
                    <div class="col-md-4">
                        <div class="text-center p-3">
                            <h2 class="text-primary"><?= count($activities_performed) ?></h2>
                            <p class="text-muted">Total Activities Reported</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center p-3">
                            <h2 class="text-success"><?= count($daily_tasks) ?></h2>
                            <p class="text-muted">Daily Tasks Logged</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center p-3">
                            <h2 class="text-info"><?= count($attachments) ?></h2>
                            <p class="text-muted">Documents Attached</p>
                        </div>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-md-4">
                        <div class="text-center p-3">
                            <h2 class="text-warning"><?= count($work_artifacts) ?></h2>
                            <p class="text-muted">Work Artifacts</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center p-3">
                            <h2 class="text-danger"><?= count($personal_traits_1) ?></h2>
                            <p class="text-muted">Personal Traits 1</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center p-3">
                            <h2 class="text-purple"><?= count($personal_traits_2) ?></h2>
                            <p class="text-muted">Personal Traits 2</p>
                        </div>
                    </div>
                </div>
                
                <?php if ($immersion_data && $immersion_data['updated_at']): ?>
                    <div class="text-center mt-3 text-muted">
                        <small>
                            <i class="bi bi-clock-history"></i> 
                            Last Updated: <?= date('F j, Y g:i A', strtotime($immersion_data['updated_at'])) ?>
                        </small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Print Button -->
    </div>
    
    <!-- Image Viewer Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">View Attachment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImage" src="" alt="Attachment" style="max-width: 100%; height: auto;">
                </div>
            </div>
        </div>
    </div>
    
    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewImage(src) {
            document.getElementById('modalImage').src = src;
            new bootstrap.Modal(document.getElementById('imageModal')).show();
        }
    </script>
</body>
</html>
