<?php
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';
requireStudent();

if (!isset($conn) || !$conn instanceof mysqli) { 
    $conn = getDBConnection(); 
}

$student_id = $_SESSION['user_id'];

// Get student information
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND user_role = 'student'");
$stmt->bind_param('i', $student_id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

// Get all weekly diary entries for this student
$diary_stmt = $conn->prepare("
    SELECT * FROM weekly_diary
    WHERE student_id = ?
    ORDER BY diary_date DESC, created_at DESC
");
$diary_stmt->bind_param('i', $student_id);
$diary_stmt->execute();
$diary_result = $diary_stmt->get_result();
$diaries = [];
while ($row = $diary_result->fetch_assoc()) {
    $diaries[] = $row;
}
$diary_stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_diary'])) {
        $diary_date = $_POST['diary_date'] ?? '';
        $activities = $_POST['activities_performed'] ?? '';
        $issues = $_POST['issues_problems'] ?? '';
        $resolutions = $_POST['resolutions_done'] ?? '';
        $status = 'draft';
        $prepared_by = $student['firstname'] . ' ' . $student['lastname'];
        
        // Check if entry exists for this date
        $check_stmt = $conn->prepare("SELECT id FROM weekly_diary WHERE student_id = ? AND diary_date = ?");
        $check_stmt->bind_param('is', $student_id, $diary_date);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $existing = $check_result->fetch_assoc();
        $check_stmt->close();
        
        if ($existing) {
            // Update existing entry
            $update_stmt = $conn->prepare("
                UPDATE weekly_diary 
                SET activities_performed = ?, issues_problems = ?, resolutions_done = ?, 
                    prepared_by = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $update_stmt->bind_param('ssssi', $activities, $issues, $resolutions, $prepared_by, $existing['id']);
            
            if ($update_stmt->execute()) {
                $_SESSION['success_message'] = "Diary entry for $diary_date updated successfully!";
            } else {
                $_SESSION['error_message'] = "Failed to update diary entry.";
            }
            $update_stmt->close();
        } else {
            // Insert new entry
            $insert_stmt = $conn->prepare("
                INSERT INTO weekly_diary 
                (student_id, diary_date, activities_performed, issues_problems, resolutions_done, 
                 status, prepared_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $insert_stmt->bind_param('issssss', $student_id, $diary_date, $activities, $issues, 
                                      $resolutions, $status, $prepared_by);
            
            if ($insert_stmt->execute()) {
                $_SESSION['success_message'] = "Diary entry for $diary_date created successfully!";
            } else {
                $_SESSION['error_message'] = "Failed to create diary entry.";
            }
            $insert_stmt->close();
        }
        
        header('Location: weekly_diary.php');
        exit();
    }
    
    // Handle delete action
    if (isset($_POST['delete_diary'])) {
        $diary_id = $_POST['diary_id'] ?? '';
        $diary_date = $_POST['diary_date'] ?? '';
        
        $delete_stmt = $conn->prepare("DELETE FROM weekly_diary WHERE id = ? AND student_id = ?");
        $delete_stmt->bind_param('ii', $diary_id, $student_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success_message'] = "Diary entry for $diary_date deleted successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to delete diary entry.";
        }
        $delete_stmt->close();
        
        header('Location: weekly_diary.php');
        exit();
    }
}

// Group diaries by week
$diaries_by_date = [];
foreach ($diaries as $diary) {
    $diaries_by_date[$diary['diary_date']] = $diary;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weekly Diary - Student Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <style>
        .table-hover tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.075);
        }
        .status-badge {
            font-size: 0.75rem;
        }
        .diary-table th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
        }
        .text-truncate-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .action-buttons .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            margin: 0 2px;
        }
        .btn-group-sm > .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h2">
                <i class="bi bi-journal-text"></i> Weekly Diary
            </h1>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <p class="text-muted mb-4">
            Document your daily experiences during work immersion. Add entries for each day of your immersion.
        </p>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?= $_SESSION['success_message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?= $_SESSION['error_message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Add New Entry Button -->
        <div class="mb-4">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDiaryModal">
                <i class="bi bi-plus-circle"></i> Add New Diary Entry
            </button>
        </div>

        <!-- Existing Diary Entries Table -->
        <?php if (empty($diaries)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No diary entries yet. Click "Add New Diary Entry" to start documenting your immersion experience.
            </div>
        <?php else: ?>
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-table"></i> Weekly Diary Entries
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover diary-table mb-0">
                            <thead>
                                <tr>
                                    <th width="12%" class="text-center">Date</th>
                                    <th width="25%">Activities Performed</th>
                                    <th width="20%">Issues/Problems</th>
                                    <th width="20%">Resolutions</th>
                                    <th width="8%" class="text-center">Status</th>
                                    <th width="15%" class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($diaries as $diary): ?>
                                    <tr>
                                        <td class="text-center">
                                            <strong><?= date('M j, Y', strtotime($diary['diary_date'])) ?></strong><br>
                                            <small class="text-muted"><?= date('l', strtotime($diary['diary_date'])) ?></small>
                                        </td>
                                        <td>
                                            <div class="text-truncate-3" title="<?= htmlspecialchars($diary['activities_performed'] ?: 'No activities recorded') ?>">
                                                <?= nl2br(htmlspecialchars($diary['activities_performed'] ?: 'No activities recorded')) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-truncate-3" title="<?= htmlspecialchars($diary['issues_problems'] ?: 'No issues recorded') ?>">
                                                <?= nl2br(htmlspecialchars($diary['issues_problems'] ?: 'No issues recorded')) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-truncate-3" title="<?= htmlspecialchars($diary['resolutions_done'] ?: 'No resolutions recorded') ?>">
                                                <?= nl2br(htmlspecialchars($diary['resolutions_done'] ?: 'No resolutions recorded')) ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <?php 
                                            $status_class = 'bg-secondary';
                                            if ($diary['status'] === 'submitted') $status_class = 'bg-warning text-dark';
                                            if ($diary['status'] === 'approved') $status_class = 'bg-success';
                                            ?>
                                            <span class="badge <?= $status_class ?> status-badge">
                                                <?= ucfirst($diary['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-center action-buttons">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-outline-primary" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#viewDiaryModal<?= $diary['id'] ?>"
                                                        title="View Entry">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-warning" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editDiaryModal<?= $diary['id'] ?>"
                                                        title="Edit Entry">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-danger" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#deleteDiaryModal<?= $diary['id'] ?>"
                                                        title="Delete Entry">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- View Diary Modal -->
                                    <div class="modal fade" id="viewDiaryModal<?= $diary['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title">
                                                        <i class="bi bi-eye"></i> View Diary Entry - <?= date('F j, Y', strtotime($diary['diary_date'])) ?>
                                                    </h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row mb-3">
                                                        <div class="col-md-6">
                                                            <strong>Date:</strong> <?= date('F j, Y (l)', strtotime($diary['diary_date'])) ?>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <strong>Status:</strong> 
                                                            <span class="badge <?= $status_class ?>">
                                                                <?= ucfirst($diary['status']) ?>
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <h6 class="fw-bold text-primary"><i class="bi bi-list-task"></i> Activities Performed:</h6>
                                                        <div class="border rounded p-3 bg-light">
                                                            <?= nl2br(htmlspecialchars($diary['activities_performed'] ?: 'No activities recorded')) ?>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <h6 class="fw-bold text-warning"><i class="bi bi-exclamation-triangle"></i> Issues/Problems Encountered:</h6>
                                                        <div class="border rounded p-3 bg-light">
                                                            <?= nl2br(htmlspecialchars($diary['issues_problems'] ?: 'No issues recorded')) ?>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <h6 class="fw-bold text-success"><i class="bi bi-check-circle"></i> Resolutions Done:</h6>
                                                        <div class="border rounded p-3 bg-light">
                                                            <?= nl2br(htmlspecialchars($diary['resolutions_done'] ?: 'No resolutions recorded')) ?>
                                                        </div>
                                                    </div>

                                                    <div class="row text-muted small">
                                                        <div class="col-md-6">
                                                            <strong>Prepared by:</strong> <?= htmlspecialchars($diary['prepared_by']) ?>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <strong>Checked by:</strong> <?= htmlspecialchars($diary['checked_by']) ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Edit Diary Modal -->
                                    <div class="modal fade" id="editDiaryModal<?= $diary['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <form method="POST" action="">
                                                    <input type="hidden" name="diary_date" value="<?= $diary['diary_date'] ?>">
                                                    <div class="modal-header bg-warning text-dark">
                                                        <h5 class="modal-title">
                                                            <i class="bi bi-pencil"></i> Edit Diary Entry - <?= date('F j, Y', strtotime($diary['diary_date'])) ?>
                                                        </h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">Date:</label>
                                                            <input type="date" class="form-control" value="<?= $diary['diary_date'] ?>" disabled>
                                                            <small class="text-muted">Date cannot be changed</small>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">Activities Performed:</label>
                                                            <textarea name="activities_performed" 
                                                                      class="form-control" 
                                                                      rows="4"
                                                                      placeholder="Describe the activities you performed on this day..."
                                                                      required><?= htmlspecialchars($diary['activities_performed']) ?></textarea>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">Issues/Problems Encountered:</label>
                                                            <textarea name="issues_problems" 
                                                                      class="form-control" 
                                                                      rows="3"
                                                                      placeholder="Describe any issues or problems you faced..."><?= htmlspecialchars($diary['issues_problems']) ?></textarea>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">Resolutions Done:</label>
                                                            <textarea name="resolutions_done" 
                                                                      class="form-control" 
                                                                      rows="3"
                                                                      placeholder="Describe how you resolved the issues..."><?= htmlspecialchars($diary['resolutions_done']) ?></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="save_diary" class="btn btn-warning">
                                                            <i class="bi bi-save"></i> Update Diary Entry
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Delete Diary Modal -->
                                    <div class="modal fade" id="deleteDiaryModal<?= $diary['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form method="POST" action="">
                                                    <input type="hidden" name="diary_id" value="<?= $diary['id'] ?>">
                                                    <input type="hidden" name="diary_date" value="<?= $diary['diary_date'] ?>">
                                                    <div class="modal-header bg-danger text-white">
                                                        <h5 class="modal-title">
                                                            <i class="bi bi-exclamation-triangle"></i> Confirm Delete
                                                        </h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="text-center mb-3">
                                                            <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size: 3rem;"></i>
                                                        </div>
                                                        <h6 class="text-center">Are you sure you want to delete this diary entry?</h6>
                                                        <p class="text-center text-muted">
                                                            <strong>Date:</strong> <?= date('F j, Y', strtotime($diary['diary_date'])) ?><br>
                                                            This action cannot be undone.
                                                        </p>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="delete_diary" class="btn btn-danger">
                                                            <i class="bi bi-trash"></i> Delete Entry
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-muted">
                    <small>Showing <?= count($diaries) ?> diary entries</small>
                </div>
            </div>
        <?php endif; ?>

        <!-- Add Diary Modal -->
        <div class="modal fade" id="addDiaryModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form method="POST" action="">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="bi bi-journal-plus"></i> New Diary Entry</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Date:</label>
                                <input type="date" name="diary_date" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Activities Performed:</label>
                                <textarea name="activities_performed" 
                                          class="form-control" 
                                          rows="4"
                                          placeholder="Describe the activities you performed on this day..."
                                          required></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Issues/Problems Encountered:</label>
                                <textarea name="issues_problems" 
                                          class="form-control" 
                                          rows="3"
                                          placeholder="Describe any issues or problems you faced..."></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Resolutions Done:</label>
                                <textarea name="resolutions_done" 
                                          class="form-control" 
                                          rows="3"
                                          placeholder="Describe how you resolved the issues..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="save_diary" class="btn btn-primary">
                                <i class="bi bi-save"></i> Save Diary Entry
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>