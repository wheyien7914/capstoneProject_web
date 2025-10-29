<?php
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';
requireStudent();

header('Content-Type: application/json');

if (!isset($conn) || !$conn instanceof mysqli) { 
    $conn = getDBConnection(); 
}

$student_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_file'], $_POST['file_type'])) {
    $filename = basename($_POST['remove_file']);
    $file_type = $_POST['file_type'];
    
    // Get current portfolio
    $stmt = $conn->prepare("SELECT * FROM immersion_portfolio WHERE student_id = ?");
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $portfolio = $result->fetch_assoc();
    $stmt->close();
    
    if (!$portfolio) {
        echo json_encode(['success' => false, 'message' => 'Portfolio not found']);
        exit;
    }
    
    $field_to_update = '';
    $new_value = '';
    $file_path = '';
    
    switch ($file_type) {
        case 'profile':
            $new_value = '';
            $field_to_update = 'profile_picture';
            $file_path = __DIR__ . '/../../uploads/portfolio/profile/' . $filename;
            break;
            
        case 'activity':
            $attachments = json_decode($portfolio['proper_activity_1_attachments'] ?? '[]', true);
            $attachments = array_filter($attachments, fn($f) => basename($f) !== $filename);
            $new_value = json_encode(array_values($attachments));
            $field_to_update = 'proper_activity_1_attachments';
            $file_path = __DIR__ . '/../../uploads/portfolio/attachments/' . $filename;
            break;
            
        case 'artifacts':
            $artifacts = json_decode($portfolio['proper_activity_3_work_artifacts'] ?? '[]', true);
            $artifacts = array_filter($artifacts, fn($f) => basename($f) !== $filename);
            $new_value = json_encode(array_values($artifacts));
            $field_to_update = 'proper_activity_3_work_artifacts';
            $file_path = __DIR__ . '/../../uploads/portfolio/artifacts/' . $filename;
            break;
            
        case 'traits1':
            $traits1 = json_decode($portfolio['proper_activity_4_personal_traits_1'] ?? '[]', true);
            $traits1 = array_filter($traits1, fn($f) => basename($f) !== $filename);
            $new_value = json_encode(array_values($traits1));
            $field_to_update = 'proper_activity_4_personal_traits_1';
            $file_path = __DIR__ . '/../../uploads/portfolio/traits/' . $filename;
            break;
            
        case 'traits2':
            $traits2 = json_decode($portfolio['proper_activity_5_personal_traits_2'] ?? '[]', true);
            $traits2 = array_filter($traits2, fn($f) => basename($f) !== $filename);
            $new_value = json_encode(array_values($traits2));
            $field_to_update = 'proper_activity_5_personal_traits_2';
            $file_path = __DIR__ . '/../../uploads/portfolio/traits/' . $filename;
            break;
            
        case 'collage':
            $collage = json_decode($portfolio['post_activity_1_collage'] ?? '[]', true);
            $collage = array_filter($collage, fn($f) => basename($f) !== $filename);
            $new_value = json_encode(array_values($collage));
            $field_to_update = 'post_activity_1_collage';
            $file_path = __DIR__ . '/../../uploads/portfolio/collage/' . $filename;
            break;
            
        case 'certificate':
            $new_value = '';
            $field_to_update = 'completion_certificate_path';
            $file_path = __DIR__ . '/../../uploads/portfolio/certificates/' . $filename;
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid file type']);
            exit;
    }
    
    // Delete file from server
    if (file_exists($file_path)) {
        unlink($file_path);
    }
    
    // Update database
    $update_stmt = $conn->prepare("UPDATE immersion_portfolio SET $field_to_update = ? WHERE student_id = ?");
    $update_stmt->bind_param('si', $new_value, $student_id);
    
    if ($update_stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database update failed']);
    }
    $update_stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
