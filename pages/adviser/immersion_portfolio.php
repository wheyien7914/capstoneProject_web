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

// Get student's complete immersion portfolio data
$portfolio_sql = "SELECT * FROM immersion_portfolio WHERE student_id = ? ORDER BY created_at DESC LIMIT 1";
$stmt = $conn->prepare($portfolio_sql);
$stmt->bind_param('i', $student_id);
$stmt->execute();
$portfolio = $stmt->get_result()->fetch_assoc();

// Calculate accurate completion percentage
$completion_percentage = 0;
if ($portfolio) {
    $completion_percentage = calculatePortfolioCompletion($portfolio);
    // Update the database with calculated percentage
    $update_sql = "UPDATE immersion_portfolio SET completion_percentage = ? WHERE student_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param('di', $completion_percentage, $student_id);
    $update_stmt->execute();
    $update_stmt->close();
    
    // Update portfolio array with calculated percentage
    $portfolio['completion_percentage'] = $completion_percentage;
}

// Parse JSON data for pre-immersion and post-immersion
$dos_donts = [];
$post_collage = [];
$photo_collage = [];
$profilePhoto = null;

if ($portfolio) {
    $dos_donts = json_decode($portfolio['pre_activity_2_dos_donts'] ?? '[]', true) ?: [];
    $post_collage = json_decode($portfolio['post_activity_1_collage'] ?? '[]', true) ?: [];
    $photo_collage = json_decode($portfolio['photo_collage'] ?? '[]', true) ?: [];
    
    // Extract profile photo - prioritize proper_activity_1_attachments as it contains the actual images
    if (!empty($portfolio['proper_activity_1_attachments'])) {
        $attachments = json_decode($portfolio['proper_activity_1_attachments'], true);
        if (!empty($attachments) && isset($attachments[0])) {
            // The first attachment is the profile photo
            $profilePhoto = $attachments[0];
            if (!strpos($profilePhoto, 'data:image') === 0) {
                $profilePhoto = 'data:image/jpeg;base64,' . $profilePhoto;
            }
        }
    }
    
    // If no profile photo yet, try photo_collage
    if (!$profilePhoto && !empty($photo_collage)) {
        // photo_collage might be a single base64 string or array
        if (is_array($photo_collage) && isset($photo_collage[0])) {
            $profilePhoto = processImageData($photo_collage[0]);
        } elseif (is_string($photo_collage[0])) {
            $profilePhoto = processImageData($photo_collage[0]);
        }
    }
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

// Function to calculate accurate portfolio completion percentage
function calculatePortfolioCompletion($portfolio) {
    if (!$portfolio) return 0;
    
    $completedFields = 0;
    $totalFields = 40; // Total portfolio fields to check
    
    // Student Information Sheet (21 fields)
    if (!empty($portfolio['name'])) $completedFields++;
    if (!empty($portfolio['date_of_birth'])) $completedFields++;
    if (!empty($portfolio['parents_guardian_name'])) $completedFields++;
    if (!empty($portfolio['current_address'])) $completedFields++;
    if (!empty($portfolio['email_address'])) $completedFields++;
    if (!empty($portfolio['cellphone_number'])) $completedFields++;
    if (!empty($portfolio['religion'])) $completedFields++;
    if (!empty($portfolio['health_issues_allergies'])) $completedFields++;
    if (!empty($portfolio['hobbies_pastime'])) $completedFields++;
    if (!empty($portfolio['skills_talents'])) $completedFields++;
    if (!empty($portfolio['support_group_home_companions'])) $completedFields++;
    if (!empty($portfolio['favorites'])) $completedFields++;
    if (!empty($portfolio['one_word_describes_self'])) $completedFields++;
    if (!empty($portfolio['feel_about_school'])) $completedFields++;
    if (!empty($portfolio['memorable_subject_class'])) $completedFields++;
    if (!empty($portfolio['plans_after_shs'])) $completedFields++;
    if (!empty($portfolio['career_path'])) $completedFields++;
    if (!empty($portfolio['philosophy_life'])) $completedFields++;
    if (!empty($portfolio['dreams_ambitions'])) $completedFields++;
    if (!empty($portfolio['plan_achieve_goals'])) $completedFields++;
    if (!empty($portfolio['expectations_apprehensions_immersion'])) $completedFields++;
    
    // Pre-Immersion Activities (3 fields)
    if (!empty($portfolio['pre_activity_1_immersion'])) $completedFields++;
    if (!empty($portfolio['pre_activity_2_dos_donts']) && $portfolio['pre_activity_2_dos_donts'] != '[]') $completedFields++;
    if (!empty($portfolio['pre_activity_3_conflict_resolution'])) $completedFields++;
    
    // Immersion Proper Activities (10 fields)
    if (!empty($portfolio['proper_activity_1_activities_performed']) && $portfolio['proper_activity_1_activities_performed'] != '[]') $completedFields++;
    if (!empty($portfolio['proper_activity_1_attachments']) && $portfolio['proper_activity_1_attachments'] != '[]') $completedFields++;
    if (!empty($portfolio['proper_activity_2_specialization'])) $completedFields++;
    if (!empty($portfolio['proper_activity_2_area'])) $completedFields++;
    if (!empty($portfolio['proper_activity_2_tracking_start'])) $completedFields++;
    if (!empty($portfolio['proper_activity_2_tracking_end'])) $completedFields++;
    if (!empty($portfolio['proper_activity_2_daily_tasks']) && $portfolio['proper_activity_2_daily_tasks'] != '[]') $completedFields++;
    if (!empty($portfolio['proper_activity_3_work_artifacts']) && $portfolio['proper_activity_3_work_artifacts'] != '[]') $completedFields++;
    if (!empty($portfolio['proper_activity_4_personal_traits_1']) && $portfolio['proper_activity_4_personal_traits_1'] != '[]') $completedFields++;
    if (!empty($portfolio['proper_activity_5_personal_traits_2']) && $portfolio['proper_activity_5_personal_traits_2'] != '[]') $completedFields++;
    
    // Post-Immersion Activities (6 fields)
    if (!empty($portfolio['post_activity_1_collage']) && $portfolio['post_activity_1_collage'] != '[]') $completedFields++;
    if (!empty($portfolio['post_activity_2_accomplishment_report'])) $completedFields++;
    if (!empty($portfolio['post_activity_3_highlights'])) $completedFields++;
    if (!empty($portfolio['post_activity_4_reflection'])) $completedFields++;
    if (!empty($portfolio['completion_certificate_path'])) $completedFields++;
    if (!empty($portfolio['photo_collage']) && $portfolio['photo_collage'] != '[]') $completedFields++;
    
    // Calculate percentage
    return round(($completedFields / $totalFields) * 100, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Immersion Portfolio - <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?></title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Times New Roman', serif;
        }
        
        .portfolio-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        /* Portfolio Template Styling */
        .portfolio-template {
            font-family: 'Times New Roman', serif;
            line-height: 1.6;
            color: #333;
        }
        
        .portfolio-section {
            margin-bottom: 40px;
            page-break-inside: avoid;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .section-title {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 30px;
            text-transform: uppercase;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        
        .section-description {
            font-style: italic;
            margin-bottom: 20px;
            text-align: justify;
        }
        
        .student-info-header {
            display: flex;
            align-items: flex-start;
            margin-bottom: 30px;
        }
        
        .student-info-form {
            margin-bottom: 30px;
            flex-grow: 1;
        }
        
        .student-photo-section {
            margin-left: 30px;
            flex-shrink: 0;
        }
        
        .student-photo-frame {
            width: 120px;
            height: 150px;
            border: 2px solid #333;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f9f9f9;
        }
        
        .student-photo-2x2 {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .student-photo-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #666;
            font-size: 14px;
        }
        
        .student-photo-placeholder i {
            font-size: 40px;
            margin-bottom: 5px;
        }
        
        .form-line {
            margin-bottom: 15px;
            display: flex;
            align-items: baseline;
            flex-wrap: wrap;
        }
        
        .field-label {
            font-weight: bold;
            margin-right: 10px;
            min-width: 200px;
        }
        
        .field-underline {
            border-bottom: 1px solid #333;
            flex: 1;
            min-height: 20px;
            padding: 2px 5px;
            margin-right: 20px;
        }
        
        .text-area-section {
            margin-bottom: 25px;
        }
        
        .question {
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .answer-area {
            border: 1px solid #ccc;
            min-height: 80px;
            padding: 10px;
            background-color: #f9f9f9;
            border-radius: 4px;
            white-space: pre-wrap;
        }
        
        .activity-section {
            margin-bottom: 30px;
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 8px;
        }
        
        .activity-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #2c5aa0;
        }
        
        .activity-description {
            font-style: italic;
            margin-bottom: 15px;
            color: #666;
        }
        
        .dos-donts-table .table {
            margin-top: 15px;
        }
        
        .dos-donts-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            text-align: center;
        }
        
        .attachments-area {
            border: 1px dashed #ccc;
            padding: 20px;
            min-height: 100px;
            background-color: #fafafa;
            border-radius: 4px;
        }
        
        .attachment-item {
            padding: 5px 10px;
            margin: 5px 0;
            background-color: #e9ecef;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .portfolio-image {
            max-width: 200px;
            max-height: 200px;
            border: 1px solid #ccc;
            margin: 5px;
            border-radius: 4px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .portfolio-image:hover {
            transform: scale(1.05);
        }
        
        .no-image, .no-images {
            color: #666;
            font-style: italic;
            text-align: center;
            padding: 20px;
        }
        
        .attachments-section h6 {
            font-weight: bold;
            margin-bottom: 10px;
            color: #2c5aa0;
        }
        
        .signatures {
            margin-top: 30px;
        }
        
        .signature-line {
            border-bottom: 1px solid #333;
            width: 200px;
            height: 20px;
            margin-bottom: 5px;
        }
        
        .table-bordered {
            border: 2px solid #333;
        }
        
        .table-bordered th,
        .table-bordered td {
            border: 1px solid #333;
            padding: 8px;
            vertical-align: top;
        }
        
        .table-bordered th {
            background-color: #f8f9fa;
            font-weight: bold;
            text-align: center;
        }
        
        .ml-3 {
            margin-left: 20px;
        }
        
        .lightbox {
            display: none;
            position: fixed;
            z-index: 9999;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            align-items: center;
            justify-content: center;
        }
        
        .lightbox.active {
            display: flex;
        }
        
        .lightbox img {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
        }
        
        .lightbox-close {
            position: absolute;
            top: 20px;
            right: 40px;
            color: white;
            font-size: 2rem;
            cursor: pointer;
            z-index: 10000;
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
            
            .portfolio-header {
                background: none !important;
                color: black !important;
                border: 2px solid #000;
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
        
        <!-- Portfolio Header -->
        <div class="portfolio-header">
            <h2 class="mb-3">
                <i class="bi bi-folder-fill"></i> Complete Immersion Portfolio
            </h2>
            <h4><?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?></h4>
            <p class="mb-0"><?= htmlspecialchars($student['strand_name'] ?: 'No Strand Assigned') ?></p>
        </div>
        
        <?php if ($portfolio): ?>
        <div class="portfolio-template">
            <!-- STUDENT INFORMATION SHEET -->
            <div class="portfolio-section">
                <h3 class="section-title text-center fw-bold mb-4">STUDENT INFORMATION SHEET</h3>
                <div class="student-info-header d-flex justify-content-between align-items-start mb-4">
                    <div class="student-info-form flex-grow-1">
                    <div class="row">
                        <!-- Left side: Student Information -->
                        <div class="col-md-9">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <strong>Name:</strong> <?= htmlspecialchars($portfolio['name'] ?: $student['firstname'] . ' ' . $student['lastname']) ?>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <strong>Date of Birth:</strong> <?= htmlspecialchars($portfolio['date_of_birth'] ?: 'Not provided') ?>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <strong>Parent's/Guardian's Name:</strong> <?= htmlspecialchars($portfolio['parents_guardian_name'] ?: 'Not provided') ?>
                                </div>
                        <div class="col-md-6 mb-3">
                            <strong>Current Address:</strong> <?= htmlspecialchars($portfolio['current_address'] ?: 'Not provided') ?>
                        </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Cellphone Number:</strong> <?= htmlspecialchars($portfolio['cellphone_number'] ?: 'Not provided') ?>
                                </div>
                                
                            </div>
                        </div>
                        
                        <!-- Right side: 2x2 Picture -->
                        <div class="col-md-3 text-center">
                            <div class="mb-2">
                                <small class="text-muted">2x2 Picture</small>
                            </div>
                            <?php 
                            // Use the profile photo we extracted earlier
                            $profile_pic = $profilePhoto;
                            
                            // Fallback to users table if no profile photo in portfolio
                            if (!$profile_pic && !empty($student['profile_picture']) && $student['profile_picture'] !== 'default.png') {
                                $profile_pic = '/capstoneProject/assets/uploads/profile/' . $student['profile_picture'];
                            }
                            ?>
                            <?php if ($profile_pic): ?>
                                <img src="<?= htmlspecialchars($profile_pic) ?>" 
                                     alt="Student Photo" 
                                     class="img-thumbnail"
                                     style="width: 150px; height: 150px; object-fit: cover;">
                            <?php else: ?>
                                <div class="border rounded d-flex align-items-center justify-content-center bg-light" 
                                     style="width: 150px; height: 150px; margin: 0 auto;">
                                    <i class="bi bi-person-fill text-muted" style="font-size: 4rem;"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Continue with other information -->
                    <div class="row">

                        <div class="col-md-6 mb-3">
                            <strong>Religion:</strong> <?= htmlspecialchars($portfolio['religion'] ?: 'Not provided') ?>
                        </div>

                        <div class="col-md-12 mb-3">
                            <strong>Health Issues/Allergies:</strong> <?= htmlspecialchars($portfolio['health_issues_allergies'] ?: 'None reported') ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>Hobbies/Past Time:</strong> <?= htmlspecialchars($portfolio['hobbies_pastime'] ?: 'Not provided') ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>Skills/Talents:</strong> <?= htmlspecialchars($portfolio['skills_talents'] ?: 'Not provided') ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>Support Group/Home Companions:</strong> <?= htmlspecialchars($portfolio['support_group_home_companions'] ?: 'Not provided') ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>Favorites:</strong> <?= htmlspecialchars($portfolio['favorites'] ?: 'Not provided') ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>One Word That Describes Yourself:</strong> <?= htmlspecialchars($portfolio['one_word_describes_self'] ?: 'Not provided') ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>How do you feel about the school?</strong><br>
                            <?= nl2br(htmlspecialchars($portfolio['feel_about_school'] ?: 'Not provided')) ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>Memorable Subject/Class:</strong> <?= htmlspecialchars($portfolio['memorable_subject_class'] ?: 'Not provided') ?><br>
                            <?php if (!empty($portfolio['memorable_subject_why'])): ?>
                                <strong>Why?</strong> <?= nl2br(htmlspecialchars($portfolio['memorable_subject_why'])) ?>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>Plans After Senior High School:</strong><br>
                            <?= nl2br(htmlspecialchars($portfolio['plans_after_shs'] ?: 'Not provided')) ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>Career Path:</strong><br>
                            <?= nl2br(htmlspecialchars($portfolio['career_path'] ?: 'Not provided')) ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>Philosophy in Life:</strong><br>
                            <?= nl2br(htmlspecialchars($portfolio['philosophy_life'] ?: 'Not provided')) ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>Dreams and Ambitions:</strong><br>
                            <?= nl2br(htmlspecialchars($portfolio['dreams_ambitions'] ?: 'Not provided')) ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>How do you plan to achieve your goals?</strong><br>
                            <?= nl2br(htmlspecialchars($portfolio['plan_achieve_goals'] ?: 'Not provided')) ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>Expectations and Apprehensions for Immersion:</strong><br>
                            <?= nl2br(htmlspecialchars($portfolio['expectations_apprehensions_immersion'] ?: 'Not provided')) ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="no-portfolio">
                        <i class="bi bi-person-x"></i>
                        <h5>No Student Information Available</h5>
                        <p>The student has not filled out their information sheet yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- PRE-IMMERSION SECTION -->
        <div class="portfolio-section">
            <div class="section-header">
                <h3 class="section-title">
                    <i class="bi bi-clipboard-check"></i> Pre-Immersion
                </h3>
            </div>
            <div class="p-4">
                <?php if ($portfolio): ?>
                    <!-- Activity 1: The Immersion -->
                    <div class="mb-4">
                        <h5 class="text-primary">Activity 1: The Immersion</h5>
                        <p class="text-muted">Are you prepared to be immersed? What should you possess to become a good immersee?</p>
                        <div class="p-3 bg-light rounded">
                            <?= nl2br(htmlspecialchars($portfolio['pre_activity_1_immersion'] ?: 'Not answered yet')) ?>
                        </div>
                    </div>
                    
                    <!-- Activity 2: Do's and Don'ts -->
                    <div class="mb-4">
                        <h5 class="text-primary">Activity 2: Do's and Don'ts</h5>
                        <?php if (!empty($dos_donts)): ?>
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Do's</h6>
                                    <ul class="list-group">
                                        <?php 
                                        $dosCount = 1;
                                        foreach ($dos_donts as $item): 
                                            // Handle structure: {"id":"1","dos":"haha","donts":"bahaha"}
                                            if (isset($item['dos']) && !empty($item['dos'])):
                                        ?>
                                            <li class="list-group-item"><?= $dosCount++ . ') ' . htmlspecialchars($item['dos']) ?></li>
                                        <?php 
                                            endif;
                                        endforeach; 
                                        ?>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>Don'ts</h6>
                                    <ul class="list-group">
                                        <?php 
                                        $dontsCount = 1;
                                        foreach ($dos_donts as $item): 
                                            // Handle structure: {"id":"1","dos":"haha","donts":"bahaha"}
                                            if (isset($item['donts']) && !empty($item['donts'])):
                                        ?>
                                            <li class="list-group-item"><?= $dontsCount++ . ') ' . htmlspecialchars($item['donts']) ?></li>
                                        <?php 
                                            endif;
                                        endforeach; 
                                        ?>
                                    </ul>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No Do's and Don'ts listed yet.</p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Activity 3: Conflict Resolution -->
                    <div class="mb-4">
                        <h5 class="text-primary">Activity 3: Conflict Resolution</h5>
                        <p class="text-muted">How did you handle disagreement and conflict? How would you rate your skills in handling differences of opinion?</p>
                        <div class="p-3 bg-light rounded">
                            <?= nl2br(htmlspecialchars($portfolio['pre_activity_3_conflict_resolution'] ?: 'Not answered yet')) ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="no-portfolio">
                        <i class="bi bi-clipboard-x"></i>
                        <h5>No Pre-Immersion Data</h5>
                        <p>The student has not completed pre-immersion activities yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- POST-IMMERSION SECTION -->
        <div class="portfolio-section">
            <div class="section-header">
                <h3 class="section-title">
                    <i class="bi bi-award"></i> Post-Immersion
                </h3>
            </div>
            <div class="p-4">
                <?php if ($portfolio): ?>
                    <!-- Activity 1: Immersion Collage -->
                    <div class="mb-4">
                        <h5 class="text-primary">Activity 1: Immersion Collage</h5>
                        <?php if (!empty($post_collage)): ?>
                            <div class="portfolio-grid">
                                <?php 
                                // Handle post_activity_1_collage structure from database
                                if (is_array($post_collage)) {
                                    foreach ($post_collage as $index => $image) {
                                        $imageData = null;
                                        
                                        // Check if it's an object with id and uri
                                        if (is_array($image) && isset($image['uri'])) {
                                            $uri = $image['uri'];
                                            // Skip file:// URIs as they're local to React Native
                                            if (strpos($uri, 'file://') !== 0) {
                                                $imageData = $uri;
                                            }
                                        } else {
                                            // Direct base64 string
                                            $imageData = $image;
                                        }
                                        
                                        if ($imageData) {
                                            $processedImage = processImageData($imageData);
                                            if ($processedImage) {
                                ?>
                                        <div class="portfolio-item" onclick="openLightbox('<?= htmlspecialchars($processedImage) ?>')">
                                            <img src="<?= htmlspecialchars($processedImage) ?>" alt="Collage <?= $index + 1 ?>">
                                            <div class="portfolio-item-overlay">
                                                <h6>Collage Image #<?= $index + 1 ?></h6>
                                                <small>Click to view full size</small>
                                            </div>
                                        </div>
                                <?php 
                                            }
                                        }
                                    }
                                }
                                ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No immersion collage uploaded yet.</p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Activity 2: Accomplishment Report -->
                    <div class="mb-4">
                        <h5 class="text-primary">Activity 2: Accomplishment Report</h5>
                        <div class="p-3 bg-light rounded">
                            <?= nl2br(htmlspecialchars($portfolio['post_activity_2_accomplishment_report'] ?: 'Not completed yet')) ?>
                        </div>
                    </div>
                    
                    <!-- Activity 3: Immersion Highlights -->
                    <div class="mb-4">
                        <h5 class="text-primary">Activity 3: Immersion Highlights</h5>
                        <div class="p-3 bg-light rounded">
                            <?= nl2br(htmlspecialchars($portfolio['post_activity_3_highlights'] ?: 'Not completed yet')) ?>
                        </div>
                    </div>
                    
                    <!-- Activity 4: Immersion Reflection -->
                    <div class="mb-4">
                        <h5 class="text-primary">Activity 4: Immersion Reflection</h5>
                        <p class="text-muted">How did the experience change me as a person, and how will it help me in the future?</p>
                        <div class="p-3 bg-light rounded">
                            <?= nl2br(htmlspecialchars($portfolio['post_activity_4_reflection'] ?: 'Not completed yet')) ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="no-portfolio">
                        <i class="bi bi-trophy"></i>
                        <h5>No Post-Immersion Data</h5>
                        <p>The student has not completed post-immersion activities yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- COMPLETION CERTIFICATE -->
        <div class="portfolio-section">
            <div class="section-header">
                <h3 class="section-title">
                    <i class="bi bi-patch-check"></i> Completion Certificate
                </h3>
            </div>
            <div class="p-4 text-center">
                <?php if ($portfolio && $portfolio['completion_certificate_path']): ?>
                    <img src="<?= htmlspecialchars($portfolio['completion_certificate_path']) ?>" 
                         alt="Completion Certificate" 
                         class="img-fluid" 
                         style="max-width: 600px; cursor: pointer;"
                         onclick="openLightbox('<?= htmlspecialchars($portfolio['completion_certificate_path']) ?>')">
                <?php else: ?>
                    <div class="no-portfolio">
                        <i class="bi bi-file-earmark-x"></i>
                        <h5>No Completion Certificate</h5>
                        <p>The completion certificate has not been uploaded yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- PHOTO COLLAGE OF SENIOR HIGH SCHOOL IMMERSION EXPERIENCE -->
        <div class="portfolio-section">
            <div class="section-header">
                <h3 class="section-title">
                    <i class="bi bi-images"></i> Photo Collage of Senior High School Immersion Experience
                </h3>
            </div>
            <div class="p-4">
                <?php if (!empty($photo_collage)): ?>
                    <div class="portfolio-grid">
                        <?php 
                        // photo_collage is stored as a JSON array of base64 strings
                        if (is_array($photo_collage)) {
                            foreach ($photo_collage as $index => $photo) {
                                $processedPhoto = processImageData($photo);
                                if ($processedPhoto) {
                        ?>
                            <div class="portfolio-item" onclick="openLightbox('<?= htmlspecialchars($processedPhoto) ?>')">
                                <img src="<?= htmlspecialchars($processedPhoto) ?>" alt="Experience Photo <?= $index + 1 ?>">
                                <div class="portfolio-item-overlay">
                                    <h6>Experience Photo #<?= $index + 1 ?></h6>
                                    <small>Click to view full size</small>
                                </div>
                            </div>
                        <?php 
                                }
                            }
                        } elseif (is_string($photo_collage)) {
                            // Single base64 string
                            $processedPhoto = processImageData($photo_collage);
                            if ($processedPhoto) {
                        ?>
                            <div class="portfolio-item" onclick="openLightbox('<?= htmlspecialchars($processedPhoto) ?>')">
                                <img src="<?= htmlspecialchars($processedPhoto) ?>" alt="Experience Photo">
                                <div class="portfolio-item-overlay">
                                    <h6>Experience Photo</h6>
                                    <small>Click to view full size</small>
                                </div>
                            </div>
                        <?php 
                            }
                        }
                        ?>
                    </div>
                <?php else: ?>
                    <div class="no-portfolio">
                        <i class="bi bi-camera"></i>
                        <h5>No Photo Collage</h5>
                        <p>The student has not uploaded their immersion experience photos yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        
        <!-- PORTFOLIO SUMMARY -->
        <div class="portfolio-section">
            <div class="section-header">
                <h3 class="section-title">
                    <i class="bi bi-clipboard-check"></i> Portfolio Summary
                </h3>
            </div>
            <div class="p-4">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted mb-3">Portfolio Status</h6>
                        <?php 
                        $percentage = $portfolio['completion_percentage'] ?? 0;
                        $status = $portfolio['status'] ?? 'draft';
                        
                        // Determine status text based on percentage
                        $portfolio_status = '';
                        $status_color = 'secondary';
                        if ($percentage >= 100) {
                            $portfolio_status = 'Complete';
                            $status_color = 'success';
                        } elseif ($percentage >= 80) {
                            $portfolio_status = 'Almost Done';
                            $status_color = 'info';
                        } elseif ($percentage >= 50) {
                            $portfolio_status = 'In Progress';
                            $status_color = 'warning';
                        } elseif ($percentage > 0) {
                            $portfolio_status = 'Started';
                            $status_color = 'warning';
                        } else {
                            $portfolio_status = 'Not Started';
                            $status_color = 'secondary';
                        }
                        ?>
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge bg-<?= $status_color ?> fs-6">
                                <i class="bi bi-folder-<?= $percentage >= 100 ? 'check' : ($percentage > 0 ? 'plus' : '') ?>"></i>
                                <?= $portfolio_status ?>
                            </span>
                            <span class="text-muted">Database Status: <strong><?= ucfirst($status) ?></strong></span>
                        </div>
                        
                        <div class="mt-3">
                            <div class="progress" style="height: 25px;">
                                <div class="progress-bar bg-<?= $percentage >= 80 ? 'success' : ($percentage >= 50 ? 'warning' : 'info') ?>" 
                                     role="progressbar" 
                                     style="width: <?= $percentage ?>%"
                                     aria-valuenow="<?= $percentage ?>" 
                                     aria-valuemin="0" aria-valuemax="100">
                                    <?= round($percentage, 1) ?>% Complete (<?= round($percentage * 0.4) ?>/40 fields)
                                </div>
                            </div>
                            <small class="text-muted mt-1 d-block">
                                <i class="bi bi-info-circle"></i> 
                                Portfolio completion is calculated based on 40 required fields across all sections
                            </small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted mb-3">Submission Timeline</h6>
                        <?php if ($portfolio): ?>
                            <p class="mb-1">
                                <i class="bi bi-clock"></i> 
                                <strong>First Submitted:</strong> 
                                <?= date('F j, Y', strtotime($portfolio['created_at'])) ?>
                            </p>
                            <p class="mb-1">
                                <i class="bi bi-clock-history"></i> 
                                <strong>Last Updated:</strong> 
                                <?= date('F j, Y g:i A', strtotime($portfolio['updated_at'])) ?>
                            </p>
                        <?php else: ?>
                            <p class="text-muted">No submission data available</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Print Button -->
    </div>
    
    <!-- Lightbox for Image Viewing -->
    <div class="lightbox" id="lightbox" onclick="closeLightbox()">
        <span class="lightbox-close">&times;</span>
        <img id="lightboxImage" src="" alt="Full size image">
    </div>
    
    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function openLightbox(imageSrc) {
            document.getElementById('lightboxImage').src = imageSrc;
            document.getElementById('lightbox').classList.add('active');
        }
        
        function closeLightbox() {
            document.getElementById('lightbox').classList.remove('active');
        }
        
        // Keyboard navigation for lightbox
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeLightbox();
            }
        });
    </script>
</body>
</html>
