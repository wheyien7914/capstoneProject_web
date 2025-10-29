<?php
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';
requireStudent();

if (!isset($conn) || !$conn instanceof mysqli) { 
    $conn = getDBConnection(); 
}

$student_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Create upload directory if it doesn't exist
$upload_dir = __DIR__ . '/../../uploads/portfolio/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Handle file uploads
function handleFileUpload($file, $upload_dir, $prefix = '') {
    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file['type'], $allowed_types)) {
            return ['error' => 'Invalid file type. Only JPG, PNG, PDF, DOC, DOCX allowed.'];
        }
        
        if ($file['size'] > $max_size) {
            return ['error' => 'File too large. Maximum size is 5MB.'];
        }
        
        // Create directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $prefix . uniqid() . '_' . time() . '.' . $ext;
        $filepath = $upload_dir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // Return relative path from uploads/portfolio/
            $relative_path = str_replace(__DIR__ . '/../../uploads/portfolio/', '', $filepath);
            return ['success' => $relative_path];
        }
    }
    return ['error' => 'Upload failed'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_section'])) {
    $section = $_POST['save_section'];
    
    // Check if portfolio exists
    $check_stmt = $conn->prepare("SELECT id FROM immersion_portfolio WHERE student_id = ?");
    $check_stmt->bind_param('i', $student_id);
    $check_stmt->execute();
    $exists = $check_stmt->get_result()->fetch_assoc();
    $check_stmt->close();
    
    if ($section === 'student_info') {
        // Handle profile picture upload
        $profile_picture = $portfolio['profile_picture'] ?? '';
        if (!empty($_FILES['profile_picture']['name'])) {
            $result = handleFileUpload($_FILES['profile_picture'], $upload_dir . 'profile/', 'profile_');
            if (isset($result['success'])) {
                $profile_picture = $result['success'];
            }
        }
        
        $fields = [
            'profile_picture' => $profile_picture,
            'name' => $_POST['name'] ?? '',
            'date_of_birth' => $_POST['date_of_birth'] ?? null,
            'parents_guardian_name' => $_POST['parents_guardian_name'] ?? '',
            'current_address' => $_POST['current_address'] ?? '',
            'email_address' => $_POST['email_address'] ?? '',
            'cellphone_number' => $_POST['cellphone_number'] ?? '',
            'religion' => $_POST['religion'] ?? '',
            'health_issues_allergies' => $_POST['health_issues_allergies'] ?? '',
            'hobbies_pastime' => $_POST['hobbies_pastime'] ?? '',
            'skills_talents' => $_POST['skills_talents'] ?? '',
            'support_group_home_companions' => $_POST['support_group_home_companions'] ?? '',
            'favorites' => $_POST['favorites'] ?? '',
            'one_word_describes_self' => $_POST['one_word_describes_self'] ?? '',
            'feel_about_school' => $_POST['feel_about_school'] ?? '',
            'memorable_subject_class' => $_POST['memorable_subject_class'] ?? '',
            'plans_after_shs' => $_POST['plans_after_shs'] ?? '',
            'career_path' => $_POST['career_path'] ?? '',
            'philosophy_life' => $_POST['philosophy_life'] ?? '',
            'dreams_ambitions' => $_POST['dreams_ambitions'] ?? '',
            'plan_achieve_goals' => $_POST['plan_achieve_goals'] ?? '',
            'expectations_apprehensions_immersion' => $_POST['expectations_apprehensions_immersion'] ?? ''
        ];
        
        if ($exists) {
            $sql = "UPDATE immersion_portfolio SET " . 
                   implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields))) .
                   " WHERE student_id = ?";
            $stmt = $conn->prepare($sql);
            $types = str_repeat('s', count($fields)) . 'i';
            $params = array_merge(array_values($fields), [$student_id]);
            $stmt->bind_param($types, ...$params);
        } else {
            $sql = "INSERT INTO immersion_portfolio (student_id, " . 
                   implode(', ', array_keys($fields)) . ") VALUES (?, " . 
                   implode(', ', array_fill(0, count($fields), '?')) . ")";
            $stmt = $conn->prepare($sql);
            $types = 'i' . str_repeat('s', count($fields));
            $params = array_merge([$student_id], array_values($fields));
            $stmt->bind_param($types, ...$params);
        }
        
        if ($stmt->execute()) {
            $message = 'Student information saved successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error saving data: ' . $conn->error;
            $message_type = 'danger';
        }
        $stmt->close();
    }
    
    elseif ($section === 'pre_immersion') {
        $fields = [
            'pre_activity_1_immersion' => $_POST['pre_activity_1_immersion'] ?? '',
            'pre_activity_2_dos_donts' => $_POST['pre_activity_2_dos_donts'] ?? '',
            'pre_activity_3_conflict_resolution' => $_POST['pre_activity_3_conflict_resolution'] ?? ''
        ];
        
        if ($exists) {
            $sql = "UPDATE immersion_portfolio SET " . 
                   implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields))) .
                   " WHERE student_id = ?";
            $stmt = $conn->prepare($sql);
            $params = array_merge(array_values($fields), [$student_id]);
            $stmt->bind_param('sssi', ...$params);
        } else {
            $sql = "INSERT INTO immersion_portfolio (student_id, " . 
                   implode(', ', array_keys($fields)) . ") VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $params = array_merge([$student_id], array_values($fields));
            $stmt->bind_param('isss', ...$params);
        }
        
        if ($stmt->execute()) {
            $message = 'Pre-immersion activities saved successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error saving data: ' . $conn->error;
            $message_type = 'danger';
        }
        $stmt->close();
    }
    
    elseif ($section === 'immersion_proper') {
        // Re-fetch current data from database to get latest file arrays
        $fetch_stmt = $conn->prepare("SELECT * FROM immersion_portfolio WHERE student_id = ?");
        $fetch_stmt->bind_param('i', $student_id);
        $fetch_stmt->execute();
        $current_data = $fetch_stmt->get_result()->fetch_assoc();
        $fetch_stmt->close();
        
        // Handle file uploads for Activity 1 attachments
        $existing_attachments = [];
        if ($current_data && !empty($current_data['proper_activity_1_attachments'])) {
            $existing_attachments = json_decode($current_data['proper_activity_1_attachments'], true) ?: [];
        }
        
        if (!empty($_FILES['activity_attachments']['name'][0])) {
            foreach ($_FILES['activity_attachments']['name'] as $key => $name) {
                if ($_FILES['activity_attachments']['error'][$key] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $_FILES['activity_attachments']['name'][$key],
                        'type' => $_FILES['activity_attachments']['type'][$key],
                        'tmp_name' => $_FILES['activity_attachments']['tmp_name'][$key],
                        'error' => $_FILES['activity_attachments']['error'][$key],
                        'size' => $_FILES['activity_attachments']['size'][$key]
                    ];
                    $result = handleFileUpload($file, $upload_dir . 'attachments/', 'activity_');
                    if (isset($result['success'])) {
                        $existing_attachments[] = $result['success'];
                    }
                }
            }
        }
        
        // Handle file uploads for Activity 3 - Work Artifacts
        $existing_artifacts = [];
        if ($current_data && !empty($current_data['proper_activity_3_work_artifacts'])) {
            $existing_artifacts = json_decode($current_data['proper_activity_3_work_artifacts'], true) ?: [];
        }
        
        if (!empty($_FILES['work_artifacts']['name'][0])) {
            foreach ($_FILES['work_artifacts']['name'] as $key => $name) {
                if ($_FILES['work_artifacts']['error'][$key] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $_FILES['work_artifacts']['name'][$key],
                        'type' => $_FILES['work_artifacts']['type'][$key],
                        'tmp_name' => $_FILES['work_artifacts']['tmp_name'][$key],
                        'error' => $_FILES['work_artifacts']['error'][$key],
                        'size' => $_FILES['work_artifacts']['size'][$key]
                    ];
                    $result = handleFileUpload($file, $upload_dir . 'artifacts/', 'artifact_');
                    if (isset($result['success'])) {
                        $existing_artifacts[] = $result['success'];
                    }
                }
            }
        }
        
        // Handle file uploads for Activity 4 - Personal Traits 1
        $existing_traits1 = [];
        if ($current_data && !empty($current_data['proper_activity_4_personal_traits_1'])) {
            $existing_traits1 = json_decode($current_data['proper_activity_4_personal_traits_1'], true) ?: [];
        }
        
        if (!empty($_FILES['personal_traits_1']['name'][0])) {
            foreach ($_FILES['personal_traits_1']['name'] as $key => $name) {
                if ($_FILES['personal_traits_1']['error'][$key] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $_FILES['personal_traits_1']['name'][$key],
                        'type' => $_FILES['personal_traits_1']['type'][$key],
                        'tmp_name' => $_FILES['personal_traits_1']['tmp_name'][$key],
                        'error' => $_FILES['personal_traits_1']['error'][$key],
                        'size' => $_FILES['personal_traits_1']['size'][$key]
                    ];
                    $result = handleFileUpload($file, $upload_dir . 'traits/', 'trait1_');
                    if (isset($result['success'])) {
                        $existing_traits1[] = $result['success'];
                    }
                }
            }
        }
        
        // Handle file uploads for Activity 5 - Personal Traits 2
        $existing_traits2 = [];
        if ($current_data && !empty($current_data['proper_activity_5_personal_traits_2'])) {
            $existing_traits2 = json_decode($current_data['proper_activity_5_personal_traits_2'], true) ?: [];
        }
        
        if (!empty($_FILES['personal_traits_2']['name'][0])) {
            foreach ($_FILES['personal_traits_2']['name'] as $key => $name) {
                if ($_FILES['personal_traits_2']['error'][$key] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $_FILES['personal_traits_2']['name'][$key],
                        'type' => $_FILES['personal_traits_2']['type'][$key],
                        'tmp_name' => $_FILES['personal_traits_2']['tmp_name'][$key],
                        'error' => $_FILES['personal_traits_2']['error'][$key],
                        'size' => $_FILES['personal_traits_2']['size'][$key]
                    ];
                    $result = handleFileUpload($file, $upload_dir . 'traits/', 'trait2_');
                    if (isset($result['success'])) {
                        $existing_traits2[] = $result['success'];
                    }
                }
            }
        }
        
        $fields = [
            'proper_activity_1_activities_performed' => $_POST['proper_activity_1_activities_performed'] ?? '',
            'proper_activity_1_attachments' => json_encode($existing_attachments),
            'proper_activity_2_specialization' => $_POST['proper_activity_2_specialization'] ?? '',
            'proper_activity_2_area' => $_POST['proper_activity_2_area'] ?? '',
            'proper_activity_2_tracking_start' => $_POST['proper_activity_2_tracking_start'] ?? null,
            'proper_activity_2_tracking_end' => $_POST['proper_activity_2_tracking_end'] ?? null,
            'proper_activity_2_daily_tasks' => $_POST['proper_activity_2_daily_tasks'] ?? '',
            'proper_activity_3_work_artifacts' => json_encode($existing_artifacts),
            'proper_activity_4_personal_traits_1' => json_encode($existing_traits1),
            'proper_activity_5_personal_traits_2' => json_encode($existing_traits2)
        ];
        
        if ($exists) {
            $sql = "UPDATE immersion_portfolio SET " . 
                   implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields))) .
                   " WHERE student_id = ?";
            $stmt = $conn->prepare($sql);
            $params = array_merge(array_values($fields), [$student_id]);
            $stmt->bind_param('ssssssssssi', ...$params);
        } else {
            $sql = "INSERT INTO immersion_portfolio (student_id, " . 
                   implode(', ', array_keys($fields)) . ") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $params = array_merge([$student_id], array_values($fields));
            $stmt->bind_param('issssssssss', ...$params);
        }
        
        if ($stmt->execute()) {
            $message = 'Immersion proper activities saved successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error saving data: ' . $conn->error;
            $message_type = 'danger';
        }
        $stmt->close();
    }
    
    elseif ($section === 'post_immersion') {
        // Re-fetch current data from database to get latest file arrays
        $fetch_stmt = $conn->prepare("SELECT * FROM immersion_portfolio WHERE student_id = ?");
        $fetch_stmt->bind_param('i', $student_id);
        $fetch_stmt->execute();
        $current_data = $fetch_stmt->get_result()->fetch_assoc();
        $fetch_stmt->close();
        
        // Handle collage photos upload
        $existing_collage = [];
        if ($current_data && !empty($current_data['post_activity_1_collage'])) {
            $existing_collage = json_decode($current_data['post_activity_1_collage'], true) ?: [];
        }
        
        if (!empty($_FILES['collage_photos']['name'][0])) {
            foreach ($_FILES['collage_photos']['name'] as $key => $name) {
                if ($_FILES['collage_photos']['error'][$key] === UPLOAD_ERR_OK && count($existing_collage) < 10) {
                    $file = [
                        'name' => $_FILES['collage_photos']['name'][$key],
                        'type' => $_FILES['collage_photos']['type'][$key],
                        'tmp_name' => $_FILES['collage_photos']['tmp_name'][$key],
                        'error' => $_FILES['collage_photos']['error'][$key],
                        'size' => $_FILES['collage_photos']['size'][$key]
                    ];
                    $result = handleFileUpload($file, $upload_dir . 'collage/', 'collage_');
                    if (isset($result['success'])) {
                        $existing_collage[] = $result['success'];
                    }
                }
            }
        }
        
        // Handle completion certificate upload
        $certificate_path = $current_data['completion_certificate_path'] ?? '';
        if (!empty($_FILES['completion_certificate']['name'])) {
            $result = handleFileUpload($_FILES['completion_certificate'], $upload_dir . 'certificates/', 'cert_');
            if (isset($result['success'])) {
                $certificate_path = $result['success'];
            }
        }
        
        $fields = [
            'post_activity_1_collage' => json_encode($existing_collage),
            'post_activity_2_accomplishment_report' => $_POST['post_activity_2_accomplishment_report'] ?? '',
            'post_activity_3_highlights' => $_POST['post_activity_3_highlights'] ?? '',
            'post_activity_4_reflection' => $_POST['post_activity_4_reflection'] ?? '',
            'completion_certificate_path' => $certificate_path
        ];
        
        if ($exists) {
            $sql = "UPDATE immersion_portfolio SET " . 
                   implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields))) .
                   " WHERE student_id = ?";
            $stmt = $conn->prepare($sql);
            $params = array_merge(array_values($fields), [$student_id]);
            $stmt->bind_param('sssss' . 'i', ...$params);
        } else {
            $sql = "INSERT INTO immersion_portfolio (student_id, " . 
                   implode(', ', array_keys($fields)) . ") VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $params = array_merge([$student_id], array_values($fields));
            $stmt->bind_param('isssss', ...$params);
        }
        
        if ($stmt->execute()) {
            $message = 'Post-immersion activities saved successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error saving data: ' . $conn->error;
            $message_type = 'danger';
        }
        $stmt->close();
    }
}

// Get existing portfolio data
$portfolio_stmt = $conn->prepare("SELECT * FROM immersion_portfolio WHERE student_id = ?");
$portfolio_stmt->bind_param('i', $student_id);
$portfolio_stmt->execute();
$portfolio_result = $portfolio_stmt->get_result();
$portfolio = $portfolio_result->fetch_assoc();
$portfolio_stmt->close();

// Get student info
$student_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$student_stmt->bind_param('i', $student_id);
$student_stmt->execute();
$student_result = $student_stmt->get_result();
$student = $student_result->fetch_assoc();
$student_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfolio Form</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <style>
        .nav-pills .nav-link {
            border-radius: 0;
            border-left: 3px solid transparent;
        }
        .nav-pills .nav-link.active {
            background-color: #0d6efd;
            border-left-color: #0a58ca;
        }
        .form-section {
            display: none;
        }
        .form-section.active {
            display: block;
        }
        .activity-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            background: #f8f9fa;
        }
    </style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h2 mb-0"><i class="bi bi-journal-text"></i> Work Immersion Portfolio</h1>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?= $message_type ?> alert-dismissible fade show">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row">
            <!-- Navigation Pills -->
            <div class="col-md-3">
                <div class="card shadow-sm sticky-top" style="top: 20px;">
                    <div class="card-body">
                        <h6 class="card-title">Portfolio Sections</h6>
                        <div class="nav flex-column nav-pills" role="tablist">
                            <button class="nav-link active" data-section="student_info" type="button">
                                <i class="bi bi-person-circle"></i> Student Information
                            </button>
                            <button class="nav-link" data-section="pre_immersion" type="button">
                                <i class="bi bi-clipboard-check"></i> Pre-Immersion
                            </button>
                            <button class="nav-link" data-section="immersion_proper" type="button">
                                <i class="bi bi-briefcase"></i> Immersion Proper
                            </button>
                            <button class="nav-link" data-section="post_immersion" type="button">
                                <i class="bi bi-check2-circle"></i> Post-Immersion
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Content -->
            <div class="col-md-9">
                <!-- Student Information Section -->
                <div class="form-section active" id="student_info">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-person-circle"></i> Student Information Sheet</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="save_section" value="student_info">
                                
                                <!-- Name and 2x2 Picture Row -->
                                <div class="row mb-4">
                                    <div class="col-md-9">
                                        <div class="mb-2 d-flex align-items-center">
                                            <label class="fw-bold mb-0" style="min-width: 200px;">Name: <span class="text-danger">*</span></label>
                                            <input type="text" name="name" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                                   value="<?= htmlspecialchars($portfolio['name'] ?? $student['firstname'] . ' ' . $student['lastname']) ?>" 
                                                   placeholder="_________________________________________________________" required>
                                        </div>
                                        <div class="mb-2 d-flex align-items-center">
                                            <label class="fw-bold mb-0" style="min-width: 200px;">Date of Birth:</label>
                                            <input type="date" name="date_of_birth" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                                   value="<?= htmlspecialchars($portfolio['date_of_birth'] ?? '') ?>">
                                        </div>
                                        <div class="mb-2 d-flex align-items-center">
                                            <label class="fw-bold mb-0" style="min-width: 200px;">Parent's/Guardian's Name:</label>
                                            <input type="text" name="parents_guardian_name" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                                   value="<?= htmlspecialchars($portfolio['parents_guardian_name'] ?? '') ?>" 
                                                   placeholder="_________________________________">
                                        </div>
                                                                        <!-- Remaining Fields - Inline Layout -->
                                        <div class="mb-2 d-flex align-items-center">
                                            <label class="fw-bold mb-0" style="min-width: 200px;">Current Address:</label>
                                            <input type="text" name="current_address" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                                value="<?= htmlspecialchars($portfolio['current_address'] ?? '') ?>" 
                                                placeholder="____________________________________________">
                                        </div>

                                        <div class="mb-2 d-flex align-items-center">
                                            <label class="fw-bold mb-0" style="min-width: 200px;">E-mail Address:</label>
                                            <input type="email" name="email_address" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                                value="<?= htmlspecialchars($portfolio['email_address'] ?? $student['email']) ?>" 
                                                placeholder="_____________________________________________">
                                        </div>
                                        <div class="mb-2 d-flex align-items-center">
                                            <label class="fw-bold mb-0" style="min-width: 200px;">Active cellphone number:</label>
                                            <input type="text" name="cellphone_number" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                                value="<?= htmlspecialchars($portfolio['cellphone_number'] ?? '') ?>" 
                                                placeholder="">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <!-- 2x2 Picture Upload (Right Side) -->
                                        <div class="text-center">
                                            <div class="border border-2 border-dark" style="width: 120px; height: 150px; margin: 0 auto; display: flex; align-items: center; justify-content: center; background-color: #f9f9f9; position: relative; overflow: hidden;">
                                                <?php if (!empty($portfolio['profile_picture'])): ?>
                                                    <img src="/capstoneProject/uploads/portfolio/<?= htmlspecialchars($portfolio['profile_picture']) ?>" 
                                                         id="profile_preview"
                                                         style="width: 100%; height: 100%; object-fit: cover;" 
                                                         alt="2x2 Photo">
                                                <?php else: ?>
                                                    <div id="profile_preview" class="text-center">
                                                        <div style="font-size: 40px;">👤</div>
                                                        <small class="text-muted">2x2 Photo</small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <input type="file" 
                                                   class="form-control form-control-sm mt-2" 
                                                   name="profile_picture" 
                                                   accept="image/jpeg,image/png,image/jpg"
                                                   onchange="previewProfilePicture(this)">
                                            <?php if (!empty($portfolio['profile_picture'])): ?>
                                            <button type="button" class="btn btn-sm btn-danger mt-2" 
                                                    onclick="removeAttachment('<?= htmlspecialchars($portfolio['profile_picture']) ?>', 'profile')">
                                                <i class="bi bi-trash"></i> Remove
                                            </button>
                                            <?php endif; ?>
                                            <small class="text-muted d-block mt-1">Max 5MB</small>
                                        </div>
                                    </div>
                                </div>
                                

                                <div class="mb-2 d-flex align-items-center">
                                    <label class="fw-bold mb-0" style="min-width: 200px;">Religion:</label>
                                    <input type="text" name="religion" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                           value="<?= htmlspecialchars($portfolio['religion'] ?? '') ?>" 
                                           placeholder="______________________________________________________________________________________________">
                                </div>

                                <div class="mb-2 d-flex align-items-center">
                                    <label class="fw-bold mb-0" style="min-width: 200px;">Health issues/allergies:</label>
                                    <input type="text" name="health_issues_allergies" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                           value="<?= htmlspecialchars($portfolio['health_issues_allergies'] ?? '') ?>" 
                                           placeholder="_____________________________________________________________________________">
                                </div>

                                <div class="mb-2 d-flex align-items-center">
                                    <label class="fw-bold mb-0" style="min-width: 200px;">Hobbies/ Past Time activities:</label>
                                    <input type="text" name="hobbies_pastime" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                           value="<?= htmlspecialchars($portfolio['hobbies_pastime'] ?? '') ?>" 
                                           placeholder="______________________________________________________________________">
                                </div>

                                <div class="mb-2 d-flex align-items-center">
                                    <label class="fw-bold mb-0" style="min-width: 200px;">Skills/ Talents:</label>
                                    <input type="text" name="skills_talents" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                           value="<?= htmlspecialchars($portfolio['skills_talents'] ?? '') ?>" 
                                           placeholder="_______________________________________________________________________________________">
                                </div>

                                <div class="mb-2 d-flex align-items-center">
                                    <label class="fw-bold mb-0" style="min-width: 200px;">Support group/ home companions:</label>
                                    <input type="text" name="support_group_home_companions" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                           value="<?= htmlspecialchars($portfolio['support_group_home_companions'] ?? '') ?>" 
                                           placeholder="________________________________________________________________">
                                </div>

                                <div class="mb-2 d-flex align-items-center">
                                    <label class="fw-bold mb-0" style="min-width: 200px;">Favorites:</label>
                                    <input type="text" name="favorites" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                           value="<?= htmlspecialchars($portfolio['favorites'] ?? '') ?>" 
                                           placeholder="_____________________________________________________________________________________________">
                                </div>

                                <div class="mb-4 d-flex align-items-center">
                                    <label class="fw-bold mb-0" style="min-width: 200px;">One word or object that describes yourself:</label>
                                    <input type="text" name="one_word_describes_self" class="form-control border-0 border-bottom border-dark rounded-0 flex-grow-1" 
                                           value="<?= htmlspecialchars($portfolio['one_word_describes_self'] ?? '') ?>" 
                                           placeholder="_______________________________________________________">
                                </div>

                                    <div class="col-12">
                                        <label class="form-label">Support Group/Home Companions</label>
                                        <input type="text" name="support_group_home_companions" class="form-control" 
                                               value="<?= htmlspecialchars($portfolio['support_group_home_companions'] ?? '') ?>">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Favorites</label>
                                        <input type="text" name="favorites" class="form-control" 
                                               value="<?= htmlspecialchars($portfolio['favorites'] ?? '') ?>">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">One Word or Object That Describes Yourself</label>
                                        <input type="text" name="one_word_describes_self" class="form-control" 
                                               value="<?= htmlspecialchars($portfolio['one_word_describes_self'] ?? '') ?>">
                                    </div>

                                    <div class="col-12 mt-4">
                                        <h6 class="text-primary">Reflection Questions</h6>
                                        <hr>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">How do you feel about the school?</label>
                                        <textarea name="feel_about_school" class="form-control" rows="3"><?= htmlspecialchars($portfolio['feel_about_school'] ?? '') ?></textarea>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">What are your memorable subject/class? Why?</label>
                                        <textarea name="memorable_subject_class" class="form-control" rows="3"><?= htmlspecialchars($portfolio['memorable_subject_class'] ?? '') ?></textarea>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">What are your plans after Senior High School?</label>
                                        <textarea name="plans_after_shs" class="form-control" rows="3"><?= htmlspecialchars($portfolio['plans_after_shs'] ?? '') ?></textarea>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">What is your career path?</label>
                                        <textarea name="career_path" class="form-control" rows="3"><?= htmlspecialchars($portfolio['career_path'] ?? '') ?></textarea>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">What is your philosophy in life?</label>
                                        <textarea name="philosophy_life" class="form-control" rows="3"><?= htmlspecialchars($portfolio['philosophy_life'] ?? '') ?></textarea>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">What are your dreams and ambitions?</label>
                                        <textarea name="dreams_ambitions" class="form-control" rows="3"><?= htmlspecialchars($portfolio['dreams_ambitions'] ?? '') ?></textarea>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">How do you plan to achieve your ambitions and goals in life?</label>
                                        <textarea name="plan_achieve_goals" class="form-control" rows="3"><?= htmlspecialchars($portfolio['plan_achieve_goals'] ?? '') ?></textarea>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">What are your expectations and apprehensions for immersion?</label>
                                        <textarea name="expectations_apprehensions_immersion" class="form-control" rows="3"><?= htmlspecialchars($portfolio['expectations_apprehensions_immersion'] ?? '') ?></textarea>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save"></i> Save Student Information
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

<!-- PRE-IMMERSION SECTION -->
<div class="form-section" id="pre_immersion">
    <div class="card shadow-sm">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0"><i class="bi bi-clipboard-check"></i> Pre-Immersion Activities</h5>
        </div>
        <div class="card-body">
            <form method="POST" id="preImmersionForm">
                <input type="hidden" name="save_section" value="pre_immersion">
                
                <div class="activity-card">
                    <h6 class="text-success mb-3">Activity 1: The Immersion</h6>
                    <p class="text-muted small">
                        Immersion is on your way. Are you prepared to be immersed? Do you have potential, character, talents, and skills to take up the vigor of being an immersee? What should you possess to become a good immersee? How will you prepare for immersion?
                    </p>
                    <textarea name="pre_activity_1_immersion" class="form-control" rows="5"><?= htmlspecialchars($portfolio['pre_activity_1_immersion'] ?? '') ?></textarea>
                </div>

                <div class="activity-card">
                    <h6 class="text-success mb-3">Activity 2: Do's and Don'ts</h6>
                    <p class="text-muted small">List the Do's and Don'ts employed in the place of your immersion.</p>
                    
                    <div id="dosdonts-container">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th width="45%">Do's</th>
                                    <th width="45%">Don'ts</th>
                                    <th width="10%"></th>
                                </tr>
                            </thead>
                            <tbody id="dosdonts-rows">
                                <?php
                                $dosdonts = [];
                                if (!empty($portfolio['pre_activity_2_dos_donts'])) {
                                    $dosdonts = json_decode($portfolio['pre_activity_2_dos_donts'], true) ?: [];
                                }
                                if (empty($dosdonts)) {
                                    $dosdonts = [['dos' => '', 'donts' => '']];
                                }
                                foreach ($dosdonts as $index => $item):
                                ?>
                                <tr>
                                    <td><textarea class="form-control" name="dos[]" rows="2"><?= htmlspecialchars($item['dos'] ?? '') ?></textarea></td>
                                    <td><textarea class="form-control" name="donts[]" rows="2"><?= htmlspecialchars($item['donts'] ?? '') ?></textarea></td>
                                    <td><button type="button" class="btn btn-sm btn-danger remove-row" onclick="removeRow(this)"><i class="bi bi-trash"></i></button></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addDosDontsRow()">
                            <i class="bi bi-plus"></i> Add Row
                        </button>
                    </div>
                    <input type="hidden" name="pre_activity_2_dos_donts" id="dosdonts_json">
                </div>

                <div class="activity-card">
                    <h6 class="text-success mb-3">Activity 3: Conflict Resolution</h6>
                    <p class="text-muted small">
                        Did you ever experience disagreement and conflict with classmate? How did you handle the situation? How would you rate your skills in handling differences of opinion? Please give an example that illustrates that skill.
                    </p>
                    <textarea name="pre_activity_3_conflict_resolution" class="form-control" rows="5"><?= htmlspecialchars($portfolio['pre_activity_3_conflict_resolution'] ?? '') ?></textarea>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-save"></i> Save Pre-Immersion
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- IMMERSION PROPER SECTION -->
<div class="form-section" id="immersion_proper">
    <div class="card shadow-sm">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0">
                <i class="bi bi-briefcase"></i> Immersion Proper Activities
            </h5>
            <p class="mb-0 mt-2 small">
                <i class="bi bi-info-circle-fill"></i> 
                <strong>Activities 1 & 2 are REQUIRED DAILY</strong> - Activities 3-5 are optional documentation
            </p>
        </div>
        <div class="card-body">
            <!-- Daily Requirement Alert -->
            <div class="alert alert-info mb-4" role="alert">
                <h6 class="alert-heading">
                    <i class="bi bi-clipboard-check-fill"></i> Daily Completion Requirements:
                </h6>
                <ul class="mb-0">
                    <li><strong>Activity 1 & 2</strong>: <span class="badge bg-danger">REQUIRED DAILY</span> - Must be filled out every workday</li>
                    <li><strong>Activities 3, 4, 5</strong>: <span class="badge bg-secondary">OPTIONAL</span> - Upload documents and photos when available</li>
                </ul>
            </div>

            <form method="POST" id="immersionProperForm" enctype="multipart/form-data">
                <input type="hidden" name="save_section" value="immersion_proper">
                
                <div class="activity-card border-danger" style="border-width: 2px;">
                    <h6 class="text-danger mb-2">
                        <span class="badge bg-danger">REQUIRED DAILY</span> 
                        Activity 1: Activities Performed
                    </h6>
                    <p class="text-muted small">List all activities you performed during your immersion TODAY.</p>
                    
                    <div id="activities-container">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th width="20%">Date</th>
                                    <th width="50%">Activities Done</th>
                                    <th width="25%">Remarks</th>
                                    <th width="5%"></th>
                                </tr>
                            </thead>
                            <tbody id="activities-rows">
                                <?php
                                $activities = [];
                                if (!empty($portfolio['proper_activity_1_activities_performed'])) {
                                    $activities = json_decode($portfolio['proper_activity_1_activities_performed'], true) ?: [];
                                }
                                if (empty($activities)) {
                                    $activities = [['date' => '', 'activities_done' => '', 'remarks' => '']];
                                }
                                foreach ($activities as $index => $item):
                                ?>
                                <tr>
                                    <td><input type="date" class="form-control" name="activity_date[]" value="<?= htmlspecialchars($item['date'] ?? '') ?>"></td>
                                    <td><textarea class="form-control" name="activity_done[]" rows="2"><?= htmlspecialchars($item['activities_done'] ?? '') ?></textarea></td>
                                    <td><input type="text" class="form-control" name="activity_remarks[]" value="<?= htmlspecialchars($item['remarks'] ?? '') ?>"></td>
                                    <td><button type="button" class="btn btn-sm btn-danger" onclick="removeActivityRow(this)"><i class="bi bi-trash"></i></button></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addActivityRow()">
                            <i class="bi bi-plus"></i> Add Row
                        </button>
                    </div>
                    <input type="hidden" name="proper_activity_1_activities_performed" id="activities_json">
                    
                    <h6 class="text-warning mt-4 mb-3">Attachments/Documents</h6>
                    <?php
                    $attachments = [];
                    if (!empty($portfolio['proper_activity_1_attachments'])) {
                        $attachments = json_decode($portfolio['proper_activity_1_attachments'], true) ?: [];
                    }
                    if (!empty($attachments)):
                    ?>
                    <div class="mt-2 mb-3">
                        <h6 class="small">Current Attachments (<?= count($attachments) ?>):</h6>
                        <div class="row g-2">
                            <?php foreach ($attachments as $file): 
                                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                                $is_image = in_array($ext, ['jpg', 'jpeg', 'png']);
                            ?>
                            <div class="col-md-3">
                                <?php if ($is_image): ?>
                                <div class="position-relative">
                                    <a href="/capstoneProject/uploads/portfolio/<?= htmlspecialchars($file) ?>" target="_blank">
                                        <img src="/capstoneProject/uploads/portfolio/<?= htmlspecialchars($file) ?>" class="img-fluid rounded shadow-sm" alt="Attachment" style="height: 200px; object-fit: cover; width: 100%;">
                                    </a>
                                    <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1" onclick="removeAttachment('<?= htmlspecialchars($file) ?>', 'activity')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                                <?php else: ?>
                                <div class="card">
                                    <div class="card-body text-center">
                                        <a href="/capstoneProject/uploads/portfolio/<?= htmlspecialchars($file) ?>" target="_blank" class="text-decoration-none">
                                            <i class="bi bi-file-earmark-pdf fs-1 text-danger"></i>
                                            <p class="small mb-0 text-truncate"><?= basename($file) ?></p>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-danger mt-2" onclick="removeAttachment('<?= htmlspecialchars($file) ?>', 'activity')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <p class="text-muted small">Add more documents, photos, or certificates (PDF, DOC, DOCX, JPG, PNG - Max 5MB each). Hold Ctrl/Cmd to select multiple files.</p>
                    <input type="file" name="activity_attachments[]" id="activity_attachments" class="form-control mb-2" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" onchange="previewFiles(this, 'activity_preview')">
                    <div id="activity_preview" class="row g-2 mt-2"></div>
                </div>

                <div class="activity-card border-danger" style="border-width: 2px;">
                    <h6 class="text-danger mb-2">
                        <span class="badge bg-danger">REQUIRED DAILY</span> 
                        Activity 2: Task Tracking Sheet
                    </h6>
                    <p class="text-muted small">Record all tasks you performed today with their time duration.</p>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Specialization</label>
                            <input type="text" name="proper_activity_2_specialization" class="form-control" 
                                   value="<?= htmlspecialchars($portfolio['proper_activity_2_specialization'] ?? '') ?>" 
                                   placeholder="e.g., Dressmaking, SMAW, etc.">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Area</label>
                            <input type="text" name="proper_activity_2_area" class="form-control" 
                                   value="<?= htmlspecialchars($portfolio['proper_activity_2_area'] ?? '') ?>" 
                                   placeholder="e.g., Production, Workshop, etc.">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tracking Start Date</label>
                            <input type="date" name="proper_activity_2_tracking_start" class="form-control" 
                                   value="<?= htmlspecialchars($portfolio['proper_activity_2_tracking_start'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tracking End Date</label>
                            <input type="date" name="proper_activity_2_tracking_end" class="form-control" 
                                   value="<?= htmlspecialchars($portfolio['proper_activity_2_tracking_end'] ?? '') ?>">
                        </div>
                    </div>

                    <p class="text-muted small">Daily Tasks Performed:</p>
                    <div id="dailytasks-container">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th width="35%">Daily Task</th>
                                    <th width="15%">Start</th>
                                    <th width="15%">End</th>
                                    <th width="30%">Comments</th>
                                    <th width="5%"></th>
                                </tr>
                            </thead>
                            <tbody id="dailytasks-rows">
                                <?php
                                $dailytasks = [];
                                if (!empty($portfolio['proper_activity_2_daily_tasks'])) {
                                    $dailytasks = json_decode($portfolio['proper_activity_2_daily_tasks'], true) ?: [];
                                }
                                if (empty($dailytasks)) {
                                    $dailytasks = [['daily_task' => '', 'start' => '', 'end' => '', 'comments' => '']];
                                }
                                foreach ($dailytasks as $index => $item):
                                ?>
                                <tr>
                                    <td><input type="text" class="form-control" name="daily_task[]" value="<?= htmlspecialchars($item['daily_task'] ?? '') ?>"></td>
                                    <td><input type="time" class="form-control" name="task_start[]" value="<?= htmlspecialchars($item['start'] ?? '') ?>"></td>
                                    <td><input type="time" class="form-control" name="task_end[]" value="<?= htmlspecialchars($item['end'] ?? '') ?>"></td>
                                    <td><input type="text" class="form-control" name="task_comments[]" value="<?= htmlspecialchars($item['comments'] ?? '') ?>"></td>
                                    <td><button type="button" class="btn btn-sm btn-danger" onclick="removeDailyTaskRow(this)"><i class="bi bi-trash"></i></button></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addDailyTaskRow()">
                            <i class="bi bi-plus"></i> Add Row
                        </button>
                    </div>
                    <input type="hidden" name="proper_activity_2_daily_tasks" id="dailytasks_json">
                </div>

                <div class="activity-card">
                    <h6 class="text-secondary mb-2">
                        <span class="badge bg-secondary">OPTIONAL - Documentation</span> 
                        Activity 3: Work Performance Artefacts
                    </h6>
                    <p class="text-muted small">
                        Upload photos of certificates received, hands-on skills you have undertaken, and other work performance artefacts that showcase your achievements during the immersion.
                    </p>
                    
                    <?php
                    $artifacts = [];
                    if (!empty($portfolio['proper_activity_3_work_artifacts'])) {
                        $artifacts = json_decode($portfolio['proper_activity_3_work_artifacts'], true) ?: [];
                    }
                    if (!empty($artifacts)):
                    ?>
                    <div class="mt-2 mb-3">
                        <h6 class="small">Current Work Artifacts (<?= count($artifacts) ?>):</h6>
                        <div class="row g-2">
                            <?php foreach ($artifacts as $artifact): ?>
                            <div class="col-md-3">
                                <div class="position-relative">
                                    <img src="/capstoneProject/uploads/portfolio/<?= htmlspecialchars($artifact) ?>" class="img-fluid rounded" alt="Work Artifact" style="height: 200px; object-fit: cover; width: 100%;">
                                    <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1" onclick="removeAttachment('<?= htmlspecialchars($artifact) ?>', 'artifacts')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <p class="text-muted small">Add more photos (JPG, PNG - Max 5MB each). Hold Ctrl/Cmd to select multiple files.</p>
                    <input type="file" name="work_artifacts[]" id="work_artifacts" class="form-control mb-2" multiple accept=".jpg,.jpeg,.png" onchange="previewFiles(this, 'artifacts_preview')">
                    <div id="artifacts_preview" class="row g-2 mt-2"></div>
                </div>

                <div class="activity-card">
                    <h6 class="text-secondary mb-2">
                        <span class="badge bg-secondary">OPTIONAL - Documentation</span> 
                        Activity 4: Personal Traits 1
                    </h6>
                    <p class="text-muted small">
                        Upload photos/evidence demonstrating the following personal traits:<br>
                        <strong>1. Pleasing Appearance:</strong> Professional grooming and attire<br>
                        <strong>2. Courtesy and Tact:</strong> Respectful interactions with others<br>
                        <strong>3. Conduct:</strong> Professional behavior and ethics<br>
                        <strong>4. Industriousness:</strong> Diligence and hard work<br>
                        <strong>5. Reliability:</strong> Dependability and punctuality
                    </p>
                    
                    <?php
                    $traits1 = [];
                    if (!empty($portfolio['proper_activity_4_personal_traits_1'])) {
                        $traits1 = json_decode($portfolio['proper_activity_4_personal_traits_1'], true) ?: [];
                    }
                    if (!empty($traits1)):
                    ?>
                    <div class="mt-2 mb-3">
                        <h6 class="small">Current Personal Traits 1 Evidence (<?= count($traits1) ?>):</h6>
                        <div class="row g-2">
                            <?php foreach ($traits1 as $trait): ?>
                            <div class="col-md-3">
                                <div class="position-relative">
                                    <img src="/capstoneProject/uploads/portfolio/<?= htmlspecialchars($trait) ?>" class="img-fluid rounded" alt="Personal Trait" style="height: 200px; object-fit: cover; width: 100%;">
                                    <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1" onclick="removeAttachment('<?= htmlspecialchars($trait) ?>', 'traits1')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <p class="text-muted small">Add more evidence photos (JPG, PNG - Max 5MB each). Hold Ctrl/Cmd to select multiple files.</p>
                    <input type="file" name="personal_traits_1[]" id="personal_traits_1" class="form-control mb-2" multiple accept=".jpg,.jpeg,.png" onchange="previewFiles(this, 'traits1_preview')">
                    <div id="traits1_preview" class="row g-2 mt-2"></div>
                </div>

                <div class="activity-card">
                    <h6 class="text-secondary mb-2">
                        <span class="badge bg-secondary">OPTIONAL - Documentation</span> 
                        Activity 5: Personal Traits 2
                    </h6>
                    <p class="text-muted small">
                        Upload photos/evidence demonstrating the following personal traits:<br>
                        <strong>1. Sociability:</strong> Ability to work well with others and build relationships<br>
                        <strong>2. Drive and Leadership:</strong> Initiative, motivation, and leadership qualities<br>
                        <strong>3. Mental Maturity:</strong> Sound judgment and emotional intelligence<br>
                        <strong>4. Stress Tolerance:</strong> Composure under pressure and challenging situations
                    </p>
                    
                    <?php
                    $traits2 = [];
                    if (!empty($portfolio['proper_activity_5_personal_traits_2'])) {
                        $traits2 = json_decode($portfolio['proper_activity_5_personal_traits_2'], true) ?: [];
                    }
                    if (!empty($traits2)):
                    ?>
                    <div class="mt-2 mb-3">
                        <h6 class="small">Current Personal Traits 2 Evidence (<?= count($traits2) ?>):</h6>
                        <div class="row g-2">
                            <?php foreach ($traits2 as $trait): ?>
                            <div class="col-md-3">
                                <div class="position-relative">
                                    <img src="/capstoneProject/uploads/portfolio/<?= htmlspecialchars($trait) ?>" class="img-fluid rounded" alt="Personal Trait" style="height: 200px; object-fit: cover; width: 100%;">
                                    <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1" onclick="removeAttachment('<?= htmlspecialchars($trait) ?>', 'traits2')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <p class="text-muted small">Add more evidence photos (JPG, PNG - Max 5MB each). Hold Ctrl/Cmd to select multiple files.</p>
                    <input type="file" name="personal_traits_2[]" id="personal_traits_2" class="form-control mb-2" multiple accept=".jpg,.jpeg,.png" onchange="previewFiles(this, 'traits2_preview')">
                    <div id="traits2_preview" class="row g-2 mt-2"></div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-save"></i> Save Immersion Proper
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- POST-IMMERSION SECTION -->
<div class="form-section" id="post_immersion">
    <div class="card shadow-sm">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0"><i class="bi bi-check2-circle"></i> Post-Immersion Activities</h5>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="save_section" value="post_immersion">
                
                <div class="activity-card">
                    <h6 class="text-info mb-3">Activity 1: Photo Collage</h6>
                    <?php
                    $collage = [];
                    if (!empty($portfolio['post_activity_1_collage'])) {
                        $collage = json_decode($portfolio['post_activity_1_collage'], true) ?: [];
                    }
                    if (!empty($collage)):
                    ?>
                    <div class="mt-2 mb-3">
                        <h6 class="small">Current Photos (<?= count($collage) ?>/10):</h6>
                        <div class="row g-2">
                            <?php foreach ($collage as $photo): ?>
                            <div class="col-md-3">
                                <div class="position-relative">
                                    <img src="/capstoneProject/uploads/portfolio/<?= htmlspecialchars($photo) ?>" class="img-fluid rounded" alt="Collage Photo" style="height: 200px; object-fit: cover; width: 100%;">
                                    <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1" onclick="removeAttachment('<?= htmlspecialchars($photo) ?>', 'collage')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (count($collage) < 10): ?>
                    <p class="text-muted small">Add more photos from your immersion experience (JPG, PNG - Max 5MB each, up to 10 total). Hold Ctrl/Cmd to select multiple files.</p>
                    <input type="file" name="collage_photos[]" id="collage_photos" class="form-control mb-2" multiple accept=".jpg,.jpeg,.png" onchange="previewFiles(this, 'collage_preview')">
                    <div id="collage_preview" class="row g-2 mt-2"></div>
                    <?php else: ?>
                    <p class="text-warning small"><i class="bi bi-info-circle"></i> Maximum of 10 photos reached. Remove some photos to add new ones.</p>
                    <?php endif; ?>
                </div>

                <div class="activity-card">
                    <h6 class="text-info mb-3">Activity 2: Accomplishment Report</h6>
                    <p class="text-muted small">
                        Write a comprehensive report of your accomplishments during the immersion period. Include specific tasks completed, skills learned, and contributions made.
                    </p>
                    <textarea name="post_activity_2_accomplishment_report" class="form-control" rows="6"><?= htmlspecialchars($portfolio['post_activity_2_accomplishment_report'] ?? '') ?></textarea>
                </div>

                <div class="activity-card">
                    <h6 class="text-info mb-3">Activity 3: Immersion Highlights</h6>
                    <p class="text-muted small">
                        Share the most memorable and significant moments of your work immersion experience. What made these moments special?
                    </p>
                    <textarea name="post_activity_3_highlights" class="form-control" rows="6"><?= htmlspecialchars($portfolio['post_activity_3_highlights'] ?? '') ?></textarea>
                </div>

                <div class="activity-card">
                    <h6 class="text-info mb-3">Activity 4: Reflection</h6>
                    <p class="text-muted small">
                        Reflect on your overall immersion experience. How did this experience help you grow personally and professionally? What insights did you gain about your chosen career path?
                    </p>
                    <textarea name="post_activity_4_reflection" class="form-control" rows="6"><?= htmlspecialchars($portfolio['post_activity_4_reflection'] ?? '') ?></textarea>
                </div>

                <div class="activity-card">
                    <h6 class="text-info mb-3">Completion Certificate</h6>
                    <p class="text-muted small">Upload your work immersion completion certificate (PDF, JPG, PNG - Max 5MB)</p>
                    <input type="file" name="completion_certificate" class="form-control mb-2" accept=".pdf,.jpg,.jpeg,.png">
                    
                    <?php if (!empty($portfolio['completion_certificate_path'])): ?>
                    <div class="mt-2">
                        <a href="/capstoneProject/uploads/portfolio/<?= htmlspecialchars($portfolio['completion_certificate_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-file-earmark-pdf"></i> View Current Certificate
                        </a>
                        <button type="button" class="btn btn-sm btn-danger" onclick="removeAttachment('<?= htmlspecialchars($portfolio['completion_certificate_path']) ?>', 'certificate')">
                            <i class="bi bi-trash"></i> Remove
                        </button>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-info">
                        <i class="bi bi-save"></i> Save Post-Immersion
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
                
            </div>
        </div>
    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
<script>
// Section navigation
document.querySelectorAll('[data-section]').forEach(btn => {
    btn.addEventListener('click', function() {
        const section = this.dataset.section;
        
        // Update nav
        document.querySelectorAll('[data-section]').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        // Update content
        document.querySelectorAll('.form-section').forEach(s => s.classList.remove('active'));
        document.getElementById(section).classList.add('active');
        
        // Scroll to top
        window.scrollTo(0, 0);
    });
});

// Do's and Don'ts functions
function addDosDontsRow() {
    const tbody = document.getElementById('dosdonts-rows');
    const row = document.createElement('tr');
    row.innerHTML = `
        <td><textarea class="form-control" name="dos[]" rows="2"></textarea></td>
        <td><textarea class="form-control" name="donts[]" rows="2"></textarea></td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this)"><i class="bi bi-trash"></i></button></td>
    `;
    tbody.appendChild(row);
}

function removeRow(btn) {
    btn.closest('tr').remove();
}

// Convert Do's and Don'ts to JSON before submit
document.getElementById('preImmersionForm')?.addEventListener('submit', function(e) {
    const dos = Array.from(document.querySelectorAll('textarea[name="dos[]"]')).map(t => t.value);
    const donts = Array.from(document.querySelectorAll('textarea[name="donts[]"]')).map(t => t.value);
    
    const data = dos.map((d, i) => ({
        id: (i + 1).toString(),
        dos: d,
        donts: donts[i] || ''
    }));
    
    document.getElementById('dosdonts_json').value = JSON.stringify(data);
});

// Activities Performed functions
function addActivityRow() {
    const tbody = document.getElementById('activities-rows');
    const row = document.createElement('tr');
    row.innerHTML = `
        <td><input type="date" class="form-control" name="activity_date[]"></td>
        <td><textarea class="form-control" name="activity_done[]" rows="2"></textarea></td>
        <td><input type="text" class="form-control" name="activity_remarks[]"></td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="removeActivityRow(this)"><i class="bi bi-trash"></i></button></td>
    `;
    tbody.appendChild(row);
}

function removeActivityRow(btn) {
    btn.closest('tr').remove();
}

// Daily Tasks functions
function addDailyTaskRow() {
    const tbody = document.getElementById('dailytasks-rows');
    const row = document.createElement('tr');
    row.innerHTML = `
        <td><input type="text" class="form-control" name="daily_task[]"></td>
        <td><input type="time" class="form-control" name="task_start[]"></td>
        <td><input type="time" class="form-control" name="task_end[]"></td>
        <td><input type="text" class="form-control" name="task_comments[]"></td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="removeDailyTaskRow(this)"><i class="bi bi-trash"></i></button></td>
    `;
    tbody.appendChild(row);
}

function removeDailyTaskRow(btn) {
    btn.closest('tr').remove();
}

// Convert Activities to JSON before submit
document.getElementById('immersionProperForm')?.addEventListener('submit', function(e) {
    // Activities Performed
    const dates = Array.from(document.querySelectorAll('input[name="activity_date[]"]')).map(t => t.value);
    const activities = Array.from(document.querySelectorAll('textarea[name="activity_done[]"]')).map(t => t.value);
    const remarks = Array.from(document.querySelectorAll('input[name="activity_remarks[]"]')).map(t => t.value);
    
    const activitiesData = dates.map((d, i) => ({
        id: (i + 1).toString(),
        date: d,
        activities_done: activities[i] || '',
        remarks: remarks[i] || ''
    }));
    
    document.getElementById('activities_json').value = JSON.stringify(activitiesData);
    
    // Daily Tasks
    const tasks = Array.from(document.querySelectorAll('input[name="daily_task[]"]')).map(t => t.value);
    const starts = Array.from(document.querySelectorAll('input[name="task_start[]"]')).map(t => t.value);
    const ends = Array.from(document.querySelectorAll('input[name="task_end[]"]')).map(t => t.value);
    const comments = Array.from(document.querySelectorAll('input[name="task_comments[]"]')).map(t => t.value);
    
    const tasksData = tasks.map((t, i) => ({
        id: (i + 1).toString(),
        daily_task: t,
        start: starts[i] || '',
        end: ends[i] || '',
        comments: comments[i] || ''
    }));
    
    document.getElementById('dailytasks_json').value = JSON.stringify(tasksData);
});

// Handle attachment removal
function removeAttachment(filename, type) {
    if (!confirm('Are you sure you want to remove this file?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('remove_file', filename);
    formData.append('file_type', type);
    
    fetch('remove_attachment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Failed to remove file');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to remove file');
    });
}

// Preview profile picture before upload
function previewProfilePicture(input) {
    const preview = document.getElementById('profile_preview');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;" alt="Preview">`;
        };
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Preview multiple files before upload
function previewFiles(input, previewId) {
    const previewContainer = document.getElementById(previewId);
    previewContainer.innerHTML = ''; // Clear previous previews
    
    if (input.files && input.files.length > 0) {
        const fileCount = input.files.length;
        const label = document.createElement('div');
        label.className = 'col-12 mb-2';
        label.innerHTML = `<small class="text-success"><i class="bi bi-check-circle"></i> ${fileCount} file(s) selected</small>`;
        previewContainer.appendChild(label);
        
        Array.from(input.files).forEach((file, index) => {
            const col = document.createElement('div');
            col.className = 'col-md-3';
            
            const card = document.createElement('div');
            card.className = 'card shadow-sm';
            card.style.height = '200px';
            
            // Check if it's an image
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    card.innerHTML = `
                        <img src="${e.target.result}" class="card-img-top" style="height: 150px; object-fit: cover;" alt="Preview">
                        <div class="card-body p-2">
                            <small class="text-truncate d-block">${file.name}</small>
                            <small class="text-muted">${(file.size / 1024 / 1024).toFixed(2)} MB</small>
                        </div>
                    `;
                };
                reader.readAsDataURL(file);
            } else {
                // For non-image files (PDF, DOC, etc.)
                const extension = file.name.split('.').pop().toUpperCase();
                card.innerHTML = `
                    <div class="card-body d-flex flex-column align-items-center justify-content-center">
                        <i class="bi bi-file-earmark-${extension === 'PDF' ? 'pdf' : 'text'} fs-1 text-primary"></i>
                        <small class="text-truncate w-100 text-center mt-2">${file.name}</small>
                        <small class="text-muted">${(file.size / 1024 / 1024).toFixed(2)} MB</small>
                    </div>
                `;
            }
            
            col.appendChild(card);
            previewContainer.appendChild(col);
        });
    }
}

// Auto-navigate to Immersion Proper section if URL has #immersion_proper
window.addEventListener('DOMContentLoaded', function() {
    if (window.location.hash === '#immersion_proper') {
        // Click the Immersion Proper tab
        const immersionProperBtn = document.querySelector('[data-section="immersion_proper"]');
        if (immersionProperBtn) {
            immersionProperBtn.click();
            
            // Scroll to the section after a short delay
            setTimeout(() => {
                const section = document.getElementById('immersion_proper');
                if (section) {
                    section.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }, 100);
        }
    }
});
</script>
</body>
</html>
