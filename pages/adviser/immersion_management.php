<?php
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';
requireAdviser();
if (!isset($conn) || !$conn instanceof mysqli) { $conn = getDBConnection(); }

$adviser_id = $_SESSION['user_id'];
$messages = ['success'=>null,'error'=>null];

// Get adviser's strand information
$adviser_strand = null;
$adviser_strand_name = '';
$strand_target_hours = 80; // default

$adviser_query = $conn->prepare("SELECT strand_id FROM users WHERE id = ?");
$adviser_query->bind_param('i', $adviser_id);
$adviser_query->execute();
$adviser_result = $adviser_query->get_result()->fetch_assoc();
if ($adviser_result && $adviser_result['strand_id']) {
    $adviser_strand = (int)$adviser_result['strand_id'];
    
    // Get strand details
    $strand_query = $conn->prepare("SELECT strand_name, target_hours FROM strands WHERE id = ?");
    $strand_query->bind_param('i', $adviser_strand);
    $strand_query->execute();
    $strand_result = $strand_query->get_result()->fetch_assoc();
    if ($strand_result) {
        $adviser_strand_name = $strand_result['strand_name'];
        $strand_target_hours = (int)$strand_result['target_hours'];
    }
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'update_strand_hours') {
        $new_hours = (int)($_POST['target_hours'] ?? 80);
        $student_ids = $_POST['selected_students'] ?? [];
        
        if ($adviser_strand && $new_hours > 0) {
            // Update strand target hours
            $stmt = $conn->prepare("UPDATE strands SET target_hours = ? WHERE id = ?");
            $stmt->bind_param('ii', $new_hours, $adviser_strand);
            
            if ($stmt->execute()) {
                $strand_target_hours = $new_hours;
                $messages['success'] = "Strand target hours updated to {$new_hours} hours.";
                
                // Apply to selected students if any
                if (!empty($student_ids)) {
                    $success_count = 0;
                    foreach ($student_ids as $student_id) {
                        // Update existing placements or prepare for future placements
                        $update_stmt = $conn->prepare("
                            UPDATE immersion_placements p 
                            JOIN users u ON p.student_id = u.id 
                            SET p.end_date = DATE_ADD(p.start_date, INTERVAL CEILING(? / 8) DAY)
                            WHERE u.id = ? AND u.strand_id = ? AND p.start_date IS NOT NULL
                        ");
                        $update_stmt->bind_param('iii', $new_hours, $student_id, $adviser_strand);
                        if ($update_stmt->execute()) {
                            $success_count++;
                        }
                        $update_stmt->close();
                    }
                    if ($success_count > 0) {
                        $messages['success'] .= " Applied to {$success_count} student placement(s).";
                    }
                }
            } else {
                $messages['error'] = 'Failed to update strand hours.';
            }
            $stmt->close();
        }
    }
    
    if ($action === 'bulk_placement') {
        $student_ids = $_POST['student_ids'] ?? [];
        $supervisor_id = (int)($_POST['supervisor_id'] ?? 0);
        $start_date = $_POST['start_date'] ?? '';
        $notes = trim($_POST['notes'] ?? '');
        
        // Debug information (remove in production)
        error_log("Debug bulk_placement: " . json_encode([
            'adviser_id' => $adviser_id,
            'adviser_strand' => $adviser_strand,
            'student_ids' => $student_ids,
            'supervisor_id' => $supervisor_id,
            'start_date' => $start_date,
            'student_ids_count' => count($student_ids)
        ]));
        
        if (!empty($student_ids) && $supervisor_id > 0 && $start_date && $adviser_strand) {
            $success_count = 0;
            $error_count = 0;
            $skipped_count = 0;
            
            foreach ($student_ids as $student_id) {
                // SECURITY CHECK: Verify student belongs to adviser's strand
                $student_query = $conn->prepare("SELECT u.strand_id, s.target_hours FROM users u LEFT JOIN strands s ON u.strand_id = s.id WHERE u.id = ? AND u.user_role = 'student'");
                $student_query->bind_param('i', $student_id);
                $student_query->execute();
                $student_result = $student_query->get_result()->fetch_assoc();
                
                // Skip if student doesn't exist or doesn't belong to this adviser's strand
                if (!$student_result || (int)$student_result['strand_id'] !== $adviser_strand) {
                    error_log("SECURITY: Skipped student $student_id - doesn't belong to adviser's strand (Adviser strand: $adviser_strand, Student strand: " . ($student_result['strand_id'] ?? 'NULL') . ")");
                    $skipped_count++;
                    continue;
                }
                
                $target_hours = $student_result['target_hours'] ?? 80;
                
                // Calculate end date (assuming 8 hours per working day)
                $working_days = ceil($target_hours / 8);
                $end_date = date('Y-m-d', strtotime($start_date . " + $working_days weekdays"));
                
                // Check if placement already exists
                $check = $conn->prepare("SELECT id FROM immersion_placements WHERE student_id = ?");
                $check->bind_param('i', $student_id);
                $check->execute();
                $exists = $check->get_result()->num_rows > 0;
                $check->close();
                
                if ($exists) {
                    // Update existing placement
                    $stmt = $conn->prepare("UPDATE immersion_placements SET supervisor_id=?, adviser_id=?, start_date=?, end_date=?, notes=?, updated_by=?, status='active' WHERE student_id=?");
                    $stmt->bind_param('iisssii', $supervisor_id, $adviser_id, $start_date, $end_date, $notes, $adviser_id, $student_id);
                } else {
                    // Create new placement
                    $stmt = $conn->prepare("INSERT INTO immersion_placements (student_id, supervisor_id, adviser_id, start_date, end_date, notes, created_by, updated_by, status) VALUES (?,?,?,?,?,?,?,?,'active')");
                    $stmt->bind_param('iissssii', $student_id, $supervisor_id, $adviser_id, $start_date, $end_date, $notes, $adviser_id, $adviser_id);
                }
                
                if ($stmt->execute()) {
                    $success_count++;
                } else {
                    $error_count++;
                }
                $stmt->close();
            }
            
            if ($success_count > 0) {
                $messages['success'] = "Successfully placed $success_count student(s) with auto-calculated end dates.";
                if ($error_count > 0) {
                    $messages['success'] .= " $error_count placement(s) failed.";
                }
                if ($skipped_count > 0) {
                    $messages['success'] .= " $skipped_count student(s) skipped (not in your strand).";
                }
            } else {
                if ($skipped_count > 0) {
                    $messages['error'] = "All placements skipped. Students do not belong to your strand.";
                } else {
                    $messages['error'] = "All placements failed.";
                }
            }
        } else {
            $messages['error'] = 'Please select students, supervisor, and set start date.';
        }
    }
    
    if ($action === 'update_placement') {
        $placement_id = (int)($_POST['placement_id'] ?? 0);
        $supervisor_id = (int)($_POST['supervisor_id'] ?? 0);
        $start_date = $_POST['start_date'] ?? '';
        $status = $_POST['status'] ?? 'active';
        $notes = trim($_POST['notes'] ?? '');
        
        if ($placement_id > 0 && $supervisor_id > 0 && $start_date && $adviser_strand) {
            // SECURITY CHECK: Verify placement belongs to adviser's strand
            $student_query = $conn->prepare("
                SELECT u.strand_id, s.target_hours 
                FROM immersion_placements p 
                JOIN users u ON p.student_id = u.id 
                LEFT JOIN strands s ON u.strand_id = s.id 
                WHERE p.id = ? AND u.strand_id = ?
            ");
            $student_query->bind_param('ii', $placement_id, $adviser_strand);
            $student_query->execute();
            $student_result = $student_query->get_result()->fetch_assoc();
            
            if (!$student_result) {
                $messages['error'] = 'Placement not found or does not belong to your strand.';
            } else {
                $target_hours = $student_result['target_hours'] ?? 80;
            
                // Calculate end date (assuming 8 hours per working day)
                $working_days = ceil($target_hours / 8);
                $end_date = date('Y-m-d', strtotime($start_date . " + $working_days weekdays"));
                
                $stmt = $conn->prepare("UPDATE immersion_placements SET supervisor_id=?, start_date=?, end_date=?, status=?, notes=?, updated_by=? WHERE id=?");
                $stmt->bind_param('issssii', $supervisor_id, $start_date, $end_date, $status, $notes, $adviser_id, $placement_id);
                $messages['success'] = $stmt->execute() ? 'Placement updated with auto-calculated end date.' : 'Update failed.';
                $stmt->close();
            }
        }
    }
    
    if ($action === 'remove_placement') {
        $placement_id = (int)($_POST['placement_id'] ?? 0);
        if ($placement_id > 0 && $adviser_strand) {
            // SECURITY CHECK: Verify placement belongs to adviser's strand before deleting
            $check_stmt = $conn->prepare("
                SELECT p.id 
                FROM immersion_placements p 
                JOIN users u ON p.student_id = u.id 
                WHERE p.id = ? AND u.strand_id = ?
            ");
            $check_stmt->bind_param('ii', $placement_id, $adviser_strand);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $stmt = $conn->prepare("DELETE FROM immersion_placements WHERE id=?");
                $stmt->bind_param('i', $placement_id);
                $messages['success'] = $stmt->execute() ? 'Placement removed.' : 'Remove failed.';
                $stmt->close();
            } else {
                $messages['error'] = 'Placement not found or does not belong to your strand.';
            }
            $check_stmt->close();
        }
    }
}

// Fetch all students in adviser's strand (both placed and unplaced)
$all_students = [];
if ($adviser_strand) {
    $students_query = $conn->query("
        SELECT u.id, u.student_id, u.firstname, u.lastname, 
               s.strand_name, s.target_hours,
               p.id as placement_id, p.start_date, p.end_date, p.status as placement_status,
               sup.firstname as supervisor_fname, sup.lastname as supervisor_lname, 
               c.company_name, c.company_address
        FROM users u 
        LEFT JOIN strands s ON u.strand_id = s.id
        LEFT JOIN immersion_placements p ON u.id = p.student_id
        LEFT JOIN users sup ON p.supervisor_id = sup.id
        LEFT JOIN companies c ON sup.id = c.supervisor_id
        WHERE u.user_role = 'student' AND u.strand_id = {$adviser_strand}
        ORDER BY u.lastname, u.firstname
    ");
    $all_students = $students_query->fetch_all(MYSQLI_ASSOC);
}

// Separate placed and unplaced students
$placed_students = array_filter($all_students, function($s) { return !empty($s['placement_id']); });
$unplaced_students = array_filter($all_students, function($s) { return empty($s['placement_id']); });

// Fetch supervisors with their companies
$supervisors = $conn->query("
    SELECT u.id, CONCAT(u.firstname, ' ', u.lastname) as name, c.company_name, c.company_address, c.capacity as company_capacity
    FROM users u
    LEFT JOIN companies c ON u.id = c.supervisor_id 
    WHERE u.user_role = 'supervisor' AND u.is_active = 1
    ORDER BY c.company_name
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Immersion Management | Adviser</title>
<link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
.placement-card { border-left: 4px solid #007bff; }
.strand-section { background: #f8f9fa; border-radius: 8px; }
.supervisor-info { font-size: 0.9em; color: #6c757d; }
.bulk-actions { background: #e3f2fd; border-radius: 8px; }
.target-hours { font-weight: bold; color: #28a745; }
.hours-management { background: #f1f8ff; border: 1px solid #b3d9ff; border-radius: 8px; }

/* Fix modal positioning to prevent header overlap */
.modal {
  z-index: 9999 !important;
}
.modal-backdrop {
  z-index: 9998 !important;
}
.modal-dialog {
  margin-top: 5rem;
  max-height: calc(100vh - 6rem);
}
.modal-content {
  max-height: calc(100vh - 6rem);
  display: flex;
  flex-direction: column;
}
.modal-body {
  max-height: calc(100vh - 18rem);
  overflow-y: auto;
  flex: 1 1 auto;
}
.modal-footer {
  flex-shrink: 0;
}

@media (max-width: 768px) {
  .modal-dialog {
    margin-top: 4rem;
    max-height: calc(100vh - 5rem);
  }
  .modal-content {
    max-height: calc(100vh - 5rem);
  }
  .modal-body {
    max-height: calc(100vh - 10rem);
  }
}
</style>
</head>
<body>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>
<link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
<div class="main-content" id="mainContent">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h2 mb-0">
      Immersion Management
      <?php if ($adviser_strand_name): ?>
        <small class="text-muted">- <?= htmlspecialchars($adviser_strand_name) ?> Strand</small>
      <?php endif; ?>
    </h1>
  </div>
      
      <?php if (!$adviser_strand): ?>
        <div class="alert alert-warning">
          <i class="bi bi-exclamation-triangle"></i>
          <strong>No strand assigned:</strong> Contact admin to assign you to a strand for full functionality.
        </div>
      <?php else: ?>
      
      <?php if ($messages['success']): ?><div class="alert alert-success"><?= htmlspecialchars($messages['success']) ?></div><?php endif; ?>
      <?php if ($messages['error']): ?><div class="alert alert-danger"><?= htmlspecialchars($messages['error']) ?></div><?php endif; ?>

      <!-- 1. IMMERSION HOURS MANAGEMENT (First Priority) -->
      <div class="card mb-4">
        <div class="card-header bg-primary text-white">
          <i class="bi bi-clock-fill"></i> Immersion Hours Management
        </div>
        <div class="card-body hours-management p-4">
          <form method="post">
            <input type="hidden" name="action" value="update_strand_hours">
            <div class="row align-items-end g-3">
              <div class="col-md-3">
                <label class="form-label fw-bold">Target Hours for <?= htmlspecialchars($adviser_strand_name) ?></label>
                <div class="input-group">
                  <input type="number" class="form-control" name="target_hours" value="<?= $strand_target_hours ?>" min="1" max="1000" required>
                  <span class="input-group-text">hrs</span>
                </div>
                <small class="text-muted">This sets the requirement for all students in this strand</small>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold">Apply to Selected Students (Optional)</label>
                <div class="border rounded p-2" style="max-height: 120px; overflow-y: auto;">
                  <?php if (!empty($all_students)): ?>
                    <?php foreach ($all_students as $student): ?>
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="selected_students[]" value="<?= $student['id'] ?>" id="hours_student_<?= $student['id'] ?>">
                      <label class="form-check-label small" for="hours_student_<?= $student['id'] ?>">
                        <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?>
                        <?php if ($student['placement_id']): ?>
                          <span class="badge bg-success">Placed</span>
                        <?php else: ?>
                          <span class="badge bg-warning">Unplaced</span>
                        <?php endif; ?>
                      </label>
                    </div>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <small class="text-muted">No students found in your strand</small>
                  <?php endif; ?>
                </div>
                <small class="text-muted">Check students to recalculate their placement end dates</small>
              </div>
              <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                  <i class="bi bi-save"></i> Update Hours
                </button>
                <small class="text-muted d-block mt-1">
                  Current: <strong><?= $strand_target_hours ?> hours</strong><br>
                  ≈ <?= ceil($strand_target_hours / 8) ?> working days
                </small>
              </div>
            </div>
          </form>
        </div>
      </div>

      <!-- 2. BULK PLACEMENT (Second Priority) -->
      <div class="card mb-4">
        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
          <span><i class="bi bi-people-fill"></i> Bulk Student Placement</span>
          <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#bulkPlacementModal">
            <i class="bi bi-plus-circle"></i> New Bulk Placement
          </button>
        </div>
        <div class="card-body">
          <?php if (!empty($unplaced_students)): ?>
            <h6 class="mb-3">Unplaced Students in <?= htmlspecialchars($adviser_strand_name) ?> Strand</h6>
            <div class="row">
              <?php foreach ($unplaced_students as $student): ?>
              <div class="col-md-4 mb-2">
                <div class="card card-body">
                  <div class="form-check">
                    <input class="form-check-input student-checkbox" type="checkbox" value="<?= $student['id'] ?>" id="student_<?= $student['id'] ?>">
                    <label class="form-check-label" for="student_<?= $student['id'] ?>">
                      <strong><?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?></strong><br>
                      <small class="text-muted">ID: <?= htmlspecialchars($student['student_id']) ?></small><br>
                      <small class="text-success"><?= $student['target_hours'] ?? $strand_target_hours ?> hours required</small>
                    </label>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
            <div class="mt-3">
              <button type="button" class="btn btn-outline-primary btn-sm" onclick="selectAll()">Select All</button>
              <button type="button" class="btn btn-outline-secondary btn-sm" onclick="selectNone()">Select None</button>
              <span id="selectedCount" class="ms-3"><strong>0 students selected</strong></span>
            </div>
          <?php else: ?>
            <div class="text-center py-4">
              <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
              <h5 class="mt-2">All Students Placed!</h5>
              <p class="text-muted">All students in your strand have been assigned to supervisors.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- 3. CURRENT PLACEMENTS (Overview) -->
      <div class="card mb-4">
        <div class="card-header bg-info text-white">
          <i class="bi bi-list-check"></i> Current Placements Overview
        </div>
        <div class="card-body">
          <?php if (!empty($placed_students)): ?>
            <div class="table-responsive">
              <table class="table table-sm">
                <thead>
                  <tr>
                    <th>Student</th>
                    <th>Supervisor & Company</th>
                    <th>Duration</th>
                    <th>Target Hours</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($placed_students as $p): ?>
                  <tr>
                    <td>
                      <strong><?= htmlspecialchars($p['firstname'] . ' ' . $p['lastname']) ?></strong><br>
                      <small class="text-muted"><?= htmlspecialchars($p['student_id']) ?></small>
                    </td>
                    <td>
                      <strong><?= htmlspecialchars(($p['supervisor_fname'] ?? '') . ' ' . ($p['supervisor_lname'] ?? '')) ?></strong><br>
                      <small class="text-muted"><?= htmlspecialchars($p['company_name'] ?? 'No Company') ?></small>
                    </td>
                    <td>
                      <?= htmlspecialchars($p['start_date'] ?? 'Not set') ?> to<br>
                      <?= htmlspecialchars($p['end_date'] ?? 'Not set') ?>
                    </td>
                    <td><span class="target-hours"><?= (int)($p['target_hours'] ?? $strand_target_hours) ?> hrs</span></td>
                    <td>
                      <span class="badge bg-<?= $p['placement_status']=='active'?'success':($p['placement_status']=='completed'?'primary':'secondary') ?>">
                        <?= htmlspecialchars(ucfirst($p['placement_status'] ?? 'active')) ?>
                      </span>
                    </td>
                    <td>
                      <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-primary" onclick="editPlacement(<?= htmlspecialchars(json_encode($p)) ?>)">
                          <i class="bi bi-pencil"></i>
                        </button>
                        <form method="post" class="d-inline" onsubmit="return confirm('Remove this placement?')">
                          <input type="hidden" name="action" value="remove_placement">
                          <input type="hidden" name="placement_id" value="<?= $p['placement_id'] ?>">
                          <button class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="text-center text-muted">No placements yet.</p>
          <?php endif; ?>
        </div>
      </div>

      <?php endif; ?>
</div>

<!-- Bulk Placement Modal -->
<div class="modal fade" id="bulkPlacementModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="post" id="bulkPlacementForm">
        <input type="hidden" name="action" value="bulk_placement">
        <div class="modal-header">
          <h5 class="modal-title">Bulk Student Placement</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label">Select Supervisor & Company</label>
              <select class="form-select" name="supervisor_id" required>
                <option value="">Choose supervisor...</option>
                <?php if ($supervisors): $supervisors->data_seek(0); while ($sup = $supervisors->fetch_assoc()): ?>
                <option value="<?= $sup['id'] ?>">
                  <?= htmlspecialchars($sup['name']) ?> - <?= htmlspecialchars($sup['company_name']) ?>
                  (Capacity: <?= (int)$sup['company_capacity'] ?>)
                </option>
                <?php endwhile; endif; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Start Date</label>
              <input type="date" class="form-control" name="start_date" id="start_date" required onchange="calculateEndDate()">
              <small class="text-muted">End date auto-calculated</small>
            </div>
            <div class="col-12">
              <label class="form-label">Auto-Calculated End Date</label>
              <input type="text" class="form-control" id="end_date_display" readonly placeholder="Select start date first">
              <small class="text-muted">Based on <?= $strand_target_hours ?> hours (≈ <?= ceil($strand_target_hours / 8) ?> working days)</small>
            </div>
            <div class="col-12">
              <label class="form-label">Notes</label>
              <textarea class="form-control" name="notes" rows="2" placeholder="Optional notes for this placement..."></textarea>
            </div>
            <div class="col-12">
              <div class="bulk-actions p-3">
                <h6>Selected Students:</h6>
                <div id="selectedStudentsInfo" class="text-muted">No students selected yet</div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary" onclick="return validateBulkPlacement()">Place Selected Students</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Placement Modal -->
<div class="modal fade" id="editPlacementModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" id="editPlacementForm">
        <input type="hidden" name="action" value="update_placement">
        <input type="hidden" name="placement_id" id="edit_placement_id">
        <div class="modal-header">
          <h5 class="modal-title">Edit Placement</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Supervisor</label>
              <select class="form-select" name="supervisor_id" id="edit_supervisor_id" required>
                <?php if ($supervisors): $supervisors->data_seek(0); while ($sup = $supervisors->fetch_assoc()): ?>
                <option value="<?= $sup['id'] ?>">
                  <?= htmlspecialchars($sup['name']) ?> - <?= htmlspecialchars($sup['company_name']) ?>
                </option>
                <?php endwhile; endif; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Start Date</label>
              <input type="date" class="form-control" name="start_date" id="edit_start_date" required onchange="calculateEditEndDate()">
            </div>
            <div class="col-md-6">
              <label class="form-label">Auto-Calculated End Date</label>
              <input type="text" class="form-control" id="edit_end_date_display" readonly>
              <small class="text-muted">Based on target hours</small>
            </div>
            <div class="col-12">
              <label class="form-label">Status</label>
              <select class="form-select" name="status" id="edit_status">
                <option value="planned">Planned</option>
                <option value="active">Active</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Notes</label>
              <textarea class="form-control" name="notes" id="edit_notes" rows="2"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Update Placement</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
<script>
const strandTargetHours = <?= $strand_target_hours ?>;

function calculateWorkingDays(startDate, workingDays) {
  let current = new Date(startDate);
  let addedDays = 0;
  
  while (addedDays < workingDays) {
    current.setDate(current.getDate() + 1);
    // Skip weekends (Saturday = 6, Sunday = 0)
    if (current.getDay() !== 0 && current.getDay() !== 6) {
      addedDays++;
    }
  }
  
  return current.toISOString().split('T')[0];
}

function calculateEndDate() {
  const startDate = document.getElementById('start_date').value;
  
  if (!startDate) {
    document.getElementById('end_date_display').value = '';
    return;
  }
  
  const workingDays = Math.ceil(strandTargetHours / 8);
  const endDate = calculateWorkingDays(startDate, workingDays);
  
  document.getElementById('end_date_display').value = endDate + ` (${workingDays} working days)`;
}

function calculateEditEndDate() {
  const startDate = document.getElementById('edit_start_date').value;
  if (!startDate) {
    document.getElementById('edit_end_date_display').value = '';
    return;
  }
  
  const workingDays = Math.ceil(strandTargetHours / 8);
  const endDate = calculateWorkingDays(startDate, workingDays);
  
  document.getElementById('edit_end_date_display').value = endDate + ` (${workingDays} working days)`;
}

function updateSelectedCount() {
  const checked = document.querySelectorAll('.student-checkbox:checked').length;
  document.getElementById('selectedCount').innerHTML = `<strong>${checked} students selected</strong>`;
  
  // Update selected students info for modal
  const checkedStudents = document.querySelectorAll('.student-checkbox:checked');
  if (checkedStudents.length > 0) {
    let studentNames = [];
    checkedStudents.forEach(cb => {
      const label = cb.nextElementSibling.querySelector('strong').textContent;
      studentNames.push(label);
    });
    document.getElementById('selectedStudentsInfo').innerHTML = 
      studentNames.join(', ') + ` (${checkedStudents.length} students)`;
  } else {
    document.getElementById('selectedStudentsInfo').innerHTML = 'No students selected yet';
  }
}

function selectAll() {
  document.querySelectorAll('.student-checkbox').forEach(cb => cb.checked = true);
  updateSelectedCount();
}

function selectNone() {
  document.querySelectorAll('.student-checkbox').forEach(cb => cb.checked = false);
  updateSelectedCount();
}

function editPlacement(placement) {
  document.getElementById('edit_placement_id').value = placement.placement_id;
  document.getElementById('edit_supervisor_id').value = placement.supervisor_id || '';
  document.getElementById('edit_start_date').value = placement.start_date || '';
  document.getElementById('edit_status').value = placement.placement_status || 'active';
  document.getElementById('edit_notes').value = placement.notes || '';
  calculateEditEndDate();
  new bootstrap.Modal(document.getElementById('editPlacementModal')).show();
}

function validateBulkPlacement() {
  const selectedStudents = document.querySelectorAll('.student-checkbox:checked');
  const supervisorSelect = document.querySelector('#bulkPlacementForm select[name="supervisor_id"]');
  const startDateInput = document.querySelector('#bulkPlacementForm input[name="start_date"]');
  
  console.log('Validation check:', {
    selectedStudentsCount: selectedStudents.length,
    supervisorValue: supervisorSelect.value,
    startDateValue: startDateInput.value
  });
  
  if (selectedStudents.length === 0) {
    alert('Please select at least one student.');
    return false;
  }
  
  if (!supervisorSelect.value) {
    alert('Please select a supervisor.');
    return false;
  }
  
  if (!startDateInput.value) {
    alert('Please select a start date.');
    return false;
  }
  
  // Log the form data that will be sent
  const formData = new FormData(document.getElementById('bulkPlacementForm'));
  console.log('Form data being submitted:');
  for (let [key, value] of formData.entries()) {
    console.log(key, value);
  }
  
  return true;
}

// Update selected count when checkboxes change
document.addEventListener('change', function(e) {
  if (e.target.classList.contains('student-checkbox')) {
    updateSelectedCount();
    updateHiddenInputs();
  }
});

// Initialize
updateSelectedCount();

// Ensure hidden inputs are created when modal opens
document.getElementById('bulkPlacementModal').addEventListener('show.bs.modal', function() {
  // Trigger the change event to ensure hidden inputs are properly set
  updateHiddenInputs();
});

function updateHiddenInputs() {
  const checkedBoxes = document.querySelectorAll('.student-checkbox:checked');
  const bulkForm = document.getElementById('bulkPlacementForm');
  const existingInputs = bulkForm.querySelectorAll('input[name="student_ids[]"]');
  existingInputs.forEach(input => input.remove());
  
  checkedBoxes.forEach(cb => {
    const hiddenInput = document.createElement('input');
    hiddenInput.type = 'hidden';
    hiddenInput.name = 'student_ids[]';
    hiddenInput.value = cb.value;
    bulkForm.appendChild(hiddenInput);
  });
}
</script>
</body>
</html>
